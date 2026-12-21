<?php declare(strict_types = 1);

namespace Contributte\Invoice\SvgPdf\Element;

use Contributte\Invoice\SvgPdf\Color;
use Contributte\Invoice\SvgPdf\PdfDocument;

final readonly class RectElement implements SvgElement
{

	public function __construct(
		public float $x,
		public float $y,
		public float $width,
		public float $height,
		public ?Color $fill = null,
		public ?Color $stroke = null,
	)
	{
	}

	public function render(PdfDocument $pdf): void
	{
		$pdf->rect(
			$this->x,
			$this->y,
			$this->width,
			$this->height,
			$this->stroke,
			$this->fill,
		);
	}

}
