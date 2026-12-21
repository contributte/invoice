<?php declare(strict_types = 1);

namespace Contributte\Invoice\SvgPdf;

use InvalidArgumentException;

final class PdfDocument
{

	private FpdfCanvas $pdf;

	private Color $defaultTextColor;

	private bool $greyscale = false;

	private float $limitHeight = 0.0;

	private float $adjustHeight = 0.0;

	private float $scale = 1.0;

	public function __construct(
		private readonly string $defaultFontFamily,
		?Color $defaultTextColor = null,
	)
	{
		$this->pdf = new FpdfCanvas('P', 'pt', 'A4');
		$this->pdf->AddPage('P', 'A4');
		$this->pdf->SetAutoPageBreak(false);

		$this->defaultTextColor = $defaultTextColor ?? Color::black();
		$this->updateLimitHeight();
	}

	public function getPageWidth(): float
	{
		return (float) $this->pdf->GetPageWidth();
	}

	public function setScale(float $scale): void
	{
		$this->scale = $scale;
	}

	public function setGreyscale(bool $greyscale): self
	{
		$this->greyscale = $greyscale;

		return $this;
	}

	public function addFont(string $family, string $file, string $style = ''): self
	{
		$pos = strrpos($file, '/');
		if ($pos === false) {
			throw new InvalidArgumentException(sprintf('Font file "%s" must be an absolute path.', $file));
		}

		$dir = substr($file, 0, $pos + 1);
		$filename = substr($file, $pos + 1);

		$this->pdf->AddFont($family, $style, $filename, $dir);

		return $this;
	}

	public function rect(
		float $x,
		float $y,
		float $width,
		float $height,
		?Color $stroke = null,
		?Color $fill = null,
	): void
	{
		$x = $this->scale($x);
		$y = $this->scale($y);
		$width = $this->scale($width);
		$height = $this->scale($height);
		$y = $this->adjustY($y, $height);

		$mode = $this->applyShapeColors($stroke, $fill);
		$this->pdf->Rect($x, $y, $width, $height, $mode);
	}

	/**
	 * @param list<float> $points
	 */
	public function polygon(array $points, ?Color $stroke = null, ?Color $fill = null): void
	{
		$scaled = [];
		foreach ($points as $i => $point) {
			$value = $this->scale($point);
			if ($i % 2 === 1) {
				$value = $this->adjustY($value);
			}

			$scaled[] = $value;
		}

		$mode = $this->applyShapeColors($stroke, $fill);
		$this->pdf->polygon($scaled, $mode);
	}

	public function image(string $file, float $x, float $y, float $width, float $height): void
	{
		$x = $this->scale($x);
		$y = $this->adjustY($this->scale($y));
		$width = $this->scale($width);
		$height = $this->scale($height);

		$this->pdf->Image($file, $x, $y, $width, $height);
	}

	public function textWidth(
		string $text,
		float $fontSize = 0.0,
		?string $fontFamily = null,
		string $fontStyle = 'normal',
	): float
	{
		$this->pdf->SetFont(
			$fontFamily ?? $this->defaultFontFamily,
			$fontStyle === 'normal' ? '' : $fontStyle,
			$this->scale($fontSize),
		);

		return (float) $this->pdf->GetStringWidth($this->encodeText($text));
	}

	public function text(
		float $x,
		float $y,
		string $text,
		?Color $color = null,
		string $align = 'start',
		?string $fontFamily = null,
		string $fontStyle = 'normal',
		float $fontSize = 0.0,
		?float $width = null,
		?float $lineHeight = null,
		int $border = 0,
	): void
	{
		$x = $this->scale($x);
		$y = $this->adjustY($this->scale($y));
		$fontSize = $this->scale($fontSize);
		$width = $width !== null ? $this->scale($width) : null;
		$lineHeight = $lineHeight !== null ? $this->scale($lineHeight) : null;

		$encoded = $this->encodeText($text);
		$color ??= $this->defaultTextColor;

		if ($this->greyscale) {
			$color = $color->greyscale();
		}

		$this->pdf->SetFont(
			$fontFamily ?? $this->defaultFontFamily,
			$fontStyle === 'normal' ? '' : $fontStyle,
			$fontSize,
		);
		$this->pdf->SetTextColor($color->red, $color->green, $color->blue);

		if ($width === null) {
			$adjust = match ($align) {
				'middle' => -((float) $this->pdf->GetStringWidth($encoded) / 2),
				'end' => -(float) $this->pdf->GetStringWidth($encoded),
				default => 0.0,
			};

			$this->pdf->Text($x + $adjust, $y, $encoded);
		} else {
			$cellAlign = match ($align) {
				'middle' => 'C',
				'end' => 'R',
				default => 'L',
			};

			$resolvedLineHeight = ($lineHeight !== null && $lineHeight > 0.0) ? $lineHeight : $fontSize + 2.0;
			$this->pdf->SetXY($x, $y);
			$this->pdf->MultiCell($width, $resolvedLineHeight, $encoded, $border, $cellAlign);
		}
	}

	public function toString(): string
	{
		return (string) $this->pdf->Output('S', isUTF8: true);
	}

	private function applyShapeColors(?Color $stroke, ?Color $fill): string
	{
		if ($this->greyscale) {
			$stroke = $stroke?->greyscale();
			$fill = $fill?->greyscale();
		}

		if ($stroke !== null) {
			$this->pdf->SetDrawColor($stroke->red, $stroke->green, $stroke->blue);
		}

		if ($fill !== null) {
			$this->pdf->SetFillColor($fill->red, $fill->green, $fill->blue);
		}

		return match (true) {
			$stroke !== null && $fill !== null => 'FD',
			$fill !== null => 'F',
			default => '',
		};
	}

	private function encodeText(string $text): string
	{
		$converted = iconv('UTF-8', 'CP1250//TRANSLIT', $text);

		return $converted !== false ? $converted : $text;
	}

	private function updateLimitHeight(): void
	{
		$this->adjustHeight = $this->limitHeight;
		$this->limitHeight = $this->pdf->PageNo() * ((float) $this->pdf->GetPageHeight() - $this->pdf->getTopMargin());
	}

	private function adjustY(float $y, float $additional = 0.0): float
	{
		if (($y + $additional) > $this->limitHeight) {
			$this->pdf->AddPage('P', 'A4');
			$this->updateLimitHeight();
		}

		if ($this->pdf->PageNo() > 1) {
			$y -= $this->adjustHeight;
		}

		return $y;
	}

	private function scale(float $value): float
	{
		if ($this->scale === 1.0) {
			return $value;
		}

		return $value / $this->scale;
	}

}
