<?php declare(strict_types = 1);

namespace Contributte\Invoice\Templates;

use Contributte\Invoice\Data\IOrder;
use Contributte\Invoice\SvgPdf\Color;
use Contributte\Invoice\SvgPdf\SvgPdfRenderer;
use Contributte\Invoice\Templates\Template\TemplateObject;
use Contributte\Invoice\Templates\Template\TuroisoTemplateObject;
use Contributte\Invoice\Templates\Translator\ITranslator;
use Contributte\Invoice\Templates\Translator\TuroisoTemplateTranslator;

class TuroisoTemplate extends Template
{

	/** @var Color[] */
	public array $colors = [];

	private ITranslator $translator;

	public function __construct(?ITranslator $translator = null)
	{
		$renderer = new SvgPdfRenderer();
		$renderer->addFont('Montserrat', __DIR__ . '/../../assets/font/Montserrat-Regular.json')
			->addFont('Montserrat', __DIR__ . '/../../assets/font/Montserrat-Bold.json', 'bold');

		$this->translator = $translator ?? new TuroisoTemplateTranslator();

		parent::__construct($renderer);
	}

	protected function getTemplate(): string
	{
		return __DIR__ . '/templates/turoiso.phtml';
	}

	protected function createTemplateObject(IOrder $order): TemplateObject
	{
		return new TuroisoTemplateObject($order, $this->translator);
	}

}
