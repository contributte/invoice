<?php declare(strict_types = 1);

namespace Contributte\Invoice\SvgPdf;

use Contributte\Invoice\SvgPdf\Element\SvgElement;
use LogicException;

final class SvgPdfRenderer
{

	/** @var list<array{string, string, string}> */
	private array $fonts = [];

	private bool $greyscale = false;

	private ?string $imagePath = null;

	private SvgParser $parser;

	public function __construct(?SvgParser $parser = null)
	{
		$this->parser = $parser ?? new SvgParser();
	}

	public function enableGreyscale(bool $greyscale = true): self
	{
		$this->greyscale = $greyscale;

		return $this;
	}

	public function addFont(string $family, string $file, string $style = ''): self
	{
		$this->fonts[] = [$family, $file, $style];

		return $this;
	}

	public function setImagePath(?string $imagePath): self
	{
		$this->imagePath = $imagePath;

		return $this;
	}

	public function render(string $svg): string
	{
		return $this->toPdf($svg)->toString();
	}

	public function toPdf(string $svg): PdfDocument
	{
		$parsed = $this->parser->parseDocument($svg, $this->imagePath);
		$pdf = $this->createDocument($parsed['width']);

		foreach ($parsed['elements'] as $element) {
			$element->render($pdf);
		}

		return $pdf;
	}

	/**
	 * @return list<SvgElement>
	 */
	public function parseElements(string $svg): array
	{
		return $this->parser->parseElements($svg, $this->imagePath);
	}

	public function createDocument(float $documentWidth): PdfDocument
	{
		if ($this->fonts === []) {
			throw new LogicException('At least one font must be registered before rendering.');
		}

		$pdf = new PdfDocument($this->fonts[0][0]);
		$pdf->setGreyscale($this->greyscale);

		foreach ($this->fonts as [$family, $file, $style]) {
			$pdf->addFont($family, $file, $style);
		}

		$pdf->setScale($documentWidth / $pdf->getPageWidth());

		return $pdf;
	}

}
