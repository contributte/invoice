<?php declare(strict_types = 1);

namespace Contributte\Invoice\SvgPdf\Element;

use Contributte\Invoice\SvgPdf\Color;
use Contributte\Invoice\SvgPdf\PdfDocument;

final readonly class PolygonElement implements SvgElement
{

	/**
	 * @param list<float> $points
	 */
	public function __construct(
		public array $points,
		public ?Color $fill = null,
		public ?Color $stroke = null,
	)
	{
	}

	public function render(PdfDocument $pdf): void
	{
		$pdf->polygon(
			$this->points,
			$this->stroke,
			$this->fill,
		);
	}

}
