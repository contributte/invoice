<?php declare(strict_types = 1);

namespace Contributte\Invoice\SvgPdf;

use FPDF;

final class FpdfCanvas extends FPDF
{

	public function getTopMargin(): float
	{
		return $this->tMargin;
	}

	/**
	 * @param list<float> $points
	 */
	public function polygon(array $points, string $style = 'D'): void
	{
		$op = match ($style) {
			'F' => 'f',
			'FD', 'DF' => 'b',
			default => 's',
		};

		$height = $this->h;
		$scale = $this->k;
		$count = count($points);
		$buffer = '';

		for ($i = 0; $i + 1 < $count; $i += 2) {
			$buffer .= sprintf('%.2F %.2F', $points[$i] * $scale, ($height - $points[$i + 1]) * $scale);
			$buffer .= $i === 0 ? ' m ' : ' l ';
		}

		$this->_out($buffer . $op);
	}

}
