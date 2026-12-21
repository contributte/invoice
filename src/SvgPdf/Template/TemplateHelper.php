<?php declare(strict_types = 1);

namespace Contributte\Invoice\SvgPdf\Template;

use Contributte\Invoice\SvgPdf\Color;
use Contributte\Invoice\SvgPdf\SvgPdfRenderer;

final class TemplateHelper
{

	public static function createMaxWidthCatcher(SvgPdfRenderer $renderer, float $documentWidth): MaxWidthCatcher
	{
		return new MaxWidthCatcher($renderer, $documentWidth);
	}

	public static function escape(string|int|float|null $value): string
	{
		$string = (string) $value;

		return $string !== '' ? htmlspecialchars($string, ENT_QUOTES) : '';
	}

	public static function multiplier(int $base, int $step, bool $auto = true): PositionMultiplier
	{
		return new PositionMultiplier($base, $step, $auto);
	}

	public static function color(string $color): Color
	{
		return Color::fromString($color);
	}

}
