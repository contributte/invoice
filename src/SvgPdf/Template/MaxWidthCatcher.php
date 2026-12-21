<?php declare(strict_types = 1);

namespace Contributte\Invoice\SvgPdf\Template;

use Contributte\Invoice\SvgPdf\Element\TextElement;
use Contributte\Invoice\SvgPdf\SvgPdfRenderer;
use LogicException;

final class MaxWidthCatcher
{

	private string $content = '';

	public function __construct(
		private readonly SvgPdfRenderer $renderer,
		private readonly float $documentWidth,
	)
	{
	}

	public function start(): void
	{
		ob_start();
	}

	public function endAndGetContent(): string
	{
		$content = ob_get_clean();
		if ($content === false) {
			throw new LogicException('Output buffering was not started.');
		}

		$this->content = $content;

		return $this->content;
	}

	public function getWidth(bool $wrapDocument = false): float
	{
		$content = $wrapDocument
			? sprintf('<svg xmlns="http://www.w3.org/2000/svg">%s</svg>', $this->content)
			: $this->content;

		$document = $this->renderer->createDocument($this->documentWidth);
		$maxWidth = 0.0;

		foreach ($this->renderer->parseElements($content) as $element) {
			if ($element instanceof TextElement) {
				$maxWidth = max($maxWidth, $element->measureWidth($document));
			}
		}

		return $maxWidth;
	}

}
