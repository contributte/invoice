<?php declare(strict_types = 1);

namespace Contributte\Invoice\SvgPdf\Template;

use Stringable;

final class PositionMultiplier implements Stringable
{

	private int $multiplier = 0;

	private int $additional = 0;

	public function __construct(
		private readonly int $base,
		private readonly int $step,
		private readonly bool $auto = true,
	)
	{
	}

	public function additional(int $plus): int
	{
		$this->additional += $plus;

		return $this->get();
	}

	public function current(): int
	{
		return $this->getValue();
	}

	public function get(): int
	{
		return $this->auto ? $this->postIncrement() : $this->getValue();
	}

	public function increment(): int
	{
		$this->multiplier++;

		return $this->getValue();
	}

	public function postIncrement(): int
	{
		$value = $this->getValue();
		$this->multiplier++;

		return $value;
	}

	public function copy(): self
	{
		return new self($this->base, $this->step, $this->auto);
	}

	public function centerPosition(int $adjustment = 0): int
	{
		return (int) ($adjustment + $this->base + ($this->getCalculated() / 2));
	}

	private function getValue(): int
	{
		return $this->base + $this->getCalculated();
	}

	private function getCalculated(): int
	{
		return ($this->step * $this->multiplier) + $this->additional;
	}

	public function __toString(): string
	{
		return (string) $this->get();
	}

}
