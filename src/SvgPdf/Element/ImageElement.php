<?php declare(strict_types = 1);

namespace Contributte\Invoice\SvgPdf\Element;

use Contributte\Invoice\SvgPdf\PdfDocument;

final readonly class ImageElement implements SvgElement
{

	public function __construct(
		public string $src,
		public float $x,
		public float $y,
		public float $width,
		public float $height,
	)
	{
	}

	public function render(PdfDocument $pdf): void
	{
		$pdf->image($this->src, $this->x, $this->y, $this->width, $this->height);
	}

}
