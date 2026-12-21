<?php declare(strict_types = 1);

namespace Contributte\Invoice\SvgPdf\Element;

use Contributte\Invoice\SvgPdf\Color;
use Contributte\Invoice\SvgPdf\PdfDocument;

final readonly class TextElement implements SvgElement
{

	public function __construct(
		public float $x,
		public float $y,
		public float $fontSize,
		public string $text,
		public ?Color $color = null,
		public string $textAnchor = 'start',
		public string $fontWeight = 'normal',
		public ?float $width = null,
		public ?float $lineHeight = null,
		public int $border = 0,
	)
	{
	}

	public function render(PdfDocument $pdf): void
	{
		$pdf->text(
			$this->x,
			$this->y,
			$this->text,
			$this->color,
			$this->textAnchor,
			null,
			$this->fontWeight,
			$this->fontSize,
			$this->width,
			$this->lineHeight,
			$this->border,
		);
	}

	public function measureWidth(PdfDocument $pdf): float
	{
		return $pdf->textWidth(
			$this->text,
			$this->fontSize,
			null,
			$this->fontWeight,
		);
	}

}
