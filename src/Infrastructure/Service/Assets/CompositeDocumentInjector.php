<?php

/**
 * The file is part of the "webifycms/ext-base", WebifyCMS extension package.
 *
 * @see https://webifycms.com/extension/base
 *
 * @copyright Copyright (c) 2023 - Present WebifyCMS
 * @license https://webifycms.com/license
 * @author Mohammed Shifreen <mshifreen@gmail.com>
 */
declare(strict_types=1);

namespace Webify\Base\Infrastructure\Service\Assets;

use Dom\HTMLDocument;
use Webify\Base\Infrastructure\Contract\Template\DocumentInjectorInterface;

use function array_values;

/**
 * Runs the kernel's document injectors in order.
 *
 * The list is closed on purpose: the import map is the only one. Keeping it
 * closed is what stops one package from writing into another package's page
 * through the renderer, while still letting the kernel add what every page
 * needs.
 */
final readonly class CompositeDocumentInjector implements DocumentInjectorInterface
{
	/**
	 * The injectors, in the order they run.
	 *
	 * @var list<DocumentInjectorInterface>
	 */
	private array $injectors;

	/**
	 * @param DocumentInjectorInterface ...$injectors the injectors, in the order they run
	 */
	public function __construct(
		DocumentInjectorInterface ...$injectors
	) {
		$this->injectors = array_values($injectors);
	}

	/**
	 * {@inheritDoc}
	 */
	public function inject(HTMLDocument $document): void
	{
		foreach ($this->injectors as $injector) {
			$injector->inject($document);
		}
	}
}
