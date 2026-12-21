<?php declare(strict_types = 1);

namespace Tests\Cases;

use Contributte\Invoice\Preview\PreviewFactory;
use Contributte\Invoice\SvgPdf\Color;
use Contributte\Invoice\SvgPdf\Element\PolygonElement;
use Contributte\Invoice\SvgPdf\Element\RectElement;
use Contributte\Invoice\SvgPdf\Element\TextElement;
use Contributte\Invoice\SvgPdf\SvgParser;
use Contributte\Invoice\SvgPdf\Template\PositionMultiplier;
use Contributte\Invoice\Templates\ParaisoTemplate;
use Contributte\Invoice\Templates\TuroisoTemplate;
use Contributte\Tester\Toolkit;
use InvalidArgumentException;
use Tester\Assert;

require_once __DIR__ . '/../bootstrap.php';

Toolkit::test(static function (): void {
	$hex = Color::fromString('#d92b11');
	Assert::same(217, $hex->red);
	Assert::same(43, $hex->green);
	Assert::same(17, $hex->blue);
	Assert::same('#d92b11', (string) $hex);

	$shortHex = Color::fromString('#abc');
	Assert::same(170, $shortHex->red);
	Assert::same(187, $shortHex->green);
	Assert::same(204, $shortHex->blue);

	$rgb = Color::fromString('rgb(10, 20, 30)');
	Assert::same(10, $rgb->red);
	Assert::same(20, $rgb->green);
	Assert::same(30, $rgb->blue);

	$grey = $hex->greyscale();
	Assert::same($grey->red, $grey->green);
	Assert::same($grey->green, $grey->blue);

	$darker = $hex->darken(50);
	Assert::true($darker->red < $hex->red);

	$lighter = $hex->lighten(50);
	Assert::true($lighter->red > $hex->red);

	Assert::exception(
		static fn (): Color => Color::fromString('not-a-color'),
		InvalidArgumentException::class,
	);
});

Toolkit::test(static function (): void {
	$y = new PositionMultiplier(100, 20);
	Assert::same('100', (string) $y);
	Assert::same('120', (string) $y);
	Assert::same(140, $y->current());

	$copy = $y->copy();
	Assert::same(100, $copy->current());

	$manual = new PositionMultiplier(10, 5, false);
	Assert::same(10, $manual->current());
	Assert::same(15, $manual->increment());
	Assert::same(15, $manual->postIncrement());
	Assert::same(20, $manual->current());
});

Toolkit::test(static function (): void {
	$svg = <<<'SVG'
<?xml version="1.0" encoding="UTF-8"?>
<svg xmlns="http://www.w3.org/2000/svg" width="595.28" height="841.89">
	<!-- comment -->
	<style>* { font-family: Montserrat; }</style>
	<rect x="0" y="10" width="100" height="20" fill="#ff0000" />
	<polygon points="0,0 10,0 10,10" fill="#00ff00" />
	<switch>
		<foreignObject x="0" y="0" width="100" height="20" requiredFeatures="http://www.w3.org/TR/SVG11/feature#Extensibility">
			<p>Ignored</p>
		</foreignObject>
		<text x="5" y="15" font-size="12" fill="#000000" text-anchor="middle">Hello&nbsp;World</text>
	</switch>
</svg>
SVG;

	$parsed = (new SvgParser())->parseDocument($svg);
	Assert::same(595.28, $parsed['width']);
	Assert::count(3, $parsed['elements']);
	Assert::type(RectElement::class, $parsed['elements'][0]);
	Assert::type(PolygonElement::class, $parsed['elements'][1]);
	Assert::type(TextElement::class, $parsed['elements'][2]);
	Assert::same('Hello World', $parsed['elements'][2]->text);
});

Toolkit::test(static function (): void {
	$czechOrder = PreviewFactory::createCzechOrder(25);

	$paraiso = new ParaisoTemplate();
	$paraiso->getRenderer()->enableGreyscale();
	$pdf = $paraiso->renderToPdf($czechOrder);
	Assert::true(str_starts_with($pdf, '%PDF-'));
	Assert::true(strlen($pdf) > 1000);

	$turoiso = new TuroisoTemplate();
	$pdfTuroiso = $turoiso->renderToPdf($czechOrder);
	Assert::true(str_starts_with($pdfTuroiso, '%PDF-'));
	Assert::true(strlen($pdfTuroiso) > 1000);
});
