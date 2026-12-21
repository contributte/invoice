<?php declare(strict_types = 1);

namespace Contributte\Invoice\SvgPdf;

use Contributte\Invoice\SvgPdf\Element\ImageElement;
use Contributte\Invoice\SvgPdf\Element\PolygonElement;
use Contributte\Invoice\SvgPdf\Element\RectElement;
use Contributte\Invoice\SvgPdf\Element\SvgElement;
use Contributte\Invoice\SvgPdf\Element\TextElement;
use LogicException;
use SimpleXMLElement;

final class SvgParser
{

	/**
	 * @return array{width: float, elements: list<SvgElement>}
	 */
	public function parseDocument(string $svg, ?string $imagePath = null): array
	{
		$document = $this->loadXml($svg);

		return [
			'width' => $this->requireFloat($document, 'width'),
			'elements' => $this->collectElements($document, $imagePath),
		];
	}

	/**
	 * @return list<SvgElement>
	 */
	public function parseElements(string $svg, ?string $imagePath = null): array
	{
		return $this->collectElements($this->loadXml($svg), $imagePath);
	}

	private function loadXml(string $content): SimpleXMLElement
	{
		$document = simplexml_load_string($this->purgeXml($content));
		if ($document === false) {
			throw new LogicException('Failed to parse SVG document.');
		}

		return $document;
	}

	private function purgeXml(string $content): string
	{
		$content = preg_replace('#<!--.*?-->#s', '', $content) ?? $content;
		$content = preg_replace('#<style>.*?</style>#s', '', $content) ?? $content;

		return str_replace('&nbsp;', ' ', $content);
	}

	/**
	 * @return list<SvgElement>
	 */
	private function collectElements(SimpleXMLElement $node, ?string $imagePath): array
	{
		$elements = [];

		foreach ($node->children() as $child) {
			if (isset($child['requiredFeatures'])) {
				continue;
			}

			$name = strtolower($child->getName());
			if ($name === 'switch') {
				array_push($elements, ...$this->collectElements($child, $imagePath));

				continue;
			}

			$elements[] = match ($name) {
				'text' => $this->parseText($child),
				'rect' => $this->parseRect($child),
				'polygon' => $this->parsePolygon($child),
				'image' => $this->parseImage($child, $imagePath),
				default => throw new LogicException(sprintf('SVG element "%s" is not supported.', $name)),
			};
		}

		return $elements;
	}

	private function parseText(SimpleXMLElement $element): TextElement
	{
		return new TextElement(
			x: $this->requireFloat($element, 'x'),
			y: $this->requireFloat($element, 'y'),
			fontSize: $this->requireFloat($element, 'font-size'),
			text: (string) $element,
			color: $this->attrColor($element, 'fill'),
			textAnchor: $this->attrString($element, 'text-anchor') ?? 'start',
			fontWeight: $this->attrString($element, 'font-weight') ?? 'normal',
			width: $this->attrFloat($element, 'data-pdf-width'),
			lineHeight: $this->attrFloat($element, 'data-pdf-lineHeight'),
			border: $this->attrInt($element, 'data-pdf-border') ?? 0,
		);
	}

	private function parseRect(SimpleXMLElement $element): RectElement
	{
		return new RectElement(
			x: $this->requireFloat($element, 'x'),
			y: $this->requireFloat($element, 'y'),
			width: $this->requireFloat($element, 'width'),
			height: $this->requireFloat($element, 'height'),
			fill: $this->attrColor($element, 'fill'),
			stroke: $this->attrColor($element, 'stroke'),
		);
	}

	private function parsePolygon(SimpleXMLElement $element): PolygonElement
	{
		$rawPoints = $this->requireString($element, 'points');
		$parts = preg_split('/[\s,]+/', trim($rawPoints), -1, PREG_SPLIT_NO_EMPTY);
		$points = $parts !== false ? array_map(static fn (string $v): float => (float) $v, $parts) : [];

		return new PolygonElement(
			points: $points,
			fill: $this->attrColor($element, 'fill'),
			stroke: $this->attrColor($element, 'stroke'),
		);
	}

	private function parseImage(SimpleXMLElement $element, ?string $imagePath): ImageElement
	{
		if ($imagePath === null || $imagePath === '') {
			throw new LogicException('Image path must be set for <image> elements.');
		}

		$href = $this->requireString($element, 'href');
		$src = rtrim($imagePath, '/') . '/' . ltrim($href, './');

		if (!file_exists($src)) {
			throw new LogicException(sprintf('Image "%s" does not exist.', $src));
		}

		return new ImageElement(
			src: $src,
			x: $this->attrFloat($element, 'x') ?? 0.0,
			y: $this->attrFloat($element, 'y') ?? 0.0,
			width: $this->attrFloat($element, 'width') ?? 0.0,
			height: $this->attrFloat($element, 'height') ?? 0.0,
		);
	}

	private function attrString(SimpleXMLElement $element, string $name): ?string
	{
		$attrs = $element->attributes();
		if ($attrs === null || !isset($attrs[$name])) {
			return null;
		}

		return (string) $attrs[$name];
	}

	private function requireString(SimpleXMLElement $element, string $name): string
	{
		$value = $this->attrString($element, $name);
		if ($value === null) {
			throw new LogicException(sprintf('Element <%s> must have attribute "%s".', $element->getName(), $name));
		}

		return $value;
	}

	private function attrFloat(SimpleXMLElement $element, string $name): ?float
	{
		$value = $this->attrString($element, $name);

		return $value !== null ? (float) $value : null;
	}

	private function requireFloat(SimpleXMLElement $element, string $name): float
	{
		return (float) $this->requireString($element, $name);
	}

	private function attrInt(SimpleXMLElement $element, string $name): ?int
	{
		$value = $this->attrString($element, $name);

		return $value !== null ? (int) $value : null;
	}

	private function attrColor(SimpleXMLElement $element, string $name): ?Color
	{
		$value = $this->attrString($element, $name);

		return $value !== null && $value !== '' ? Color::fromString($value) : null;
	}

}
