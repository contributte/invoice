<?php declare(strict_types = 1);

namespace Contributte\Invoice\Templates;

use Contributte\Invoice\Data\IOrder;
use Contributte\Invoice\SvgPdf\Color;
use Contributte\Invoice\SvgPdf\SvgPdfRenderer;
use Contributte\Invoice\Templates\Template\ParaisoTemplateObject;
use Contributte\Invoice\Templates\Translator\ITranslator;
use Contributte\Invoice\Templates\Translator\ParaisoTemplateTranslator;

class ParaisoTemplate extends Template
{

	/** @var Color[] */
	public array $colors = [];

	private ITranslator $translator;

	public function __construct(?ITranslator $translator = null)
	{
		$renderer = new SvgPdfRenderer();
		$renderer->addFont('Montserrat', __DIR__ . '/../../assets/font/Montserrat-Regular.json')
			->addFont('Montserrat', __DIR__ . '/../../assets/font/Montserrat-Bold.json', 'bold');

		$this->colors = [
			'text' => Color::fromString('#141618'),
			'lightText' => Color::fromString('#858788'),
			'primary' => Color::fromString('#d92b11'),
			'totalDue' => Color::fromString('#6e7072'),
		];

		$this->translator = $translator ?? new ParaisoTemplateTranslator();

		parent::__construct($renderer);
	}

	/**
	 * @internal
	 */
	public function createTemplateObject(IOrder $order): ParaisoTemplateObject
	{
		return new ParaisoTemplateObject($order, $this->translator);
	}

	protected function getTemplate(): string
	{
		return __DIR__ . '/templates/paraiso.phtml';
	}

}
