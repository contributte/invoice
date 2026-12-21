<?php declare(strict_types = 1);

namespace Contributte\Invoice\SvgPdf;

use InvalidArgumentException;
use Stringable;

final readonly class Color implements Stringable
{

	public function __construct(
		public int $red,
		public int $green,
		public int $blue,
	)
	{
	}

	public static function black(): self
	{
		return new self(0, 0, 0);
	}

	public static function white(): self
	{
		return new self(255, 255, 255);
	}

	public static function fromString(string $color): self
	{
		if (preg_match('/^#([0-9A-Fa-f]{3}|[0-9A-Fa-f]{6})$/', trim($color), $matches) === 1) {
			$hex = $matches[1];
			if (strlen($hex) === 3) {
				$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
			}

			return new self(
				(int) hexdec(substr($hex, 0, 2)),
				(int) hexdec(substr($hex, 2, 2)),
				(int) hexdec(substr($hex, 4, 2)),
			);
		}

		if (preg_match('/^rgb\(\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})\s*\)$/', trim($color), $matches) === 1) {
			return new self(
				self::clamp((int) $matches[1]),
				self::clamp((int) $matches[2]),
				self::clamp((int) $matches[3]),
			);
		}

		throw new InvalidArgumentException(sprintf('Color "%s" is not valid. Only hex and rgb colors are supported.', $color));
	}

	public function greyscale(): self
	{
		$level = self::clamp((int) (0.3 * $this->red + 0.59 * $this->green + 0.11 * $this->blue));

		return new self($level, $level, $level);
	}

	public function lighten(int $percentage): self
	{
		return $this->adjustBrightness(-max(0, min(100, $percentage)));
	}

	public function darken(int $percentage): self
	{
		return $this->adjustBrightness(max(0, min(100, $percentage)));
	}

	private static function clamp(int $channel): int
	{
		return max(0, min(255, $channel));
	}

	private function adjustBrightness(int $percentage): self
	{
		$factor = round($percentage / 100, 2);

		return new self(
			self::clamp((int) ($this->red - ($this->red * $factor))),
			self::clamp((int) ($this->green - ($this->green * $factor))),
			self::clamp((int) ($this->blue - ($this->blue * $factor))),
		);
	}

	public function __toString(): string
	{
		return sprintf('#%02x%02x%02x', $this->red, $this->green, $this->blue);
	}

}
