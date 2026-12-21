<?php declare(strict_types = 1);

namespace Contributte\Invoice\SvgPdf\Element;

use Contributte\Invoice\SvgPdf\PdfDocument;

interface SvgElement
{

	public function render(PdfDocument $pdf): void;

}
