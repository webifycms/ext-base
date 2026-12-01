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
use Webify\Base\Infrastructure\Contract\Assets\ImportMapInterface;
use Webify\Base\Infrastructure\Contract\Template\DocumentInjectorInterface;

/**
 * Adds the import map to a finished page.
 *
 * The map is the list of names a module may import and the files they point
 * at — `import Alpine from 'alpinejs'` needs it before the module runs. It is
 * the kernel's to write: no template author has to remember it, and no
 * package can put a different one into another package's page.
 *
 * It goes first in `<head>`, before any `script type="module"` the layout
 * wrote, and it is skipped when a page already carries one or when no package
 * declared a name. The element is made directly from the map's JSON: parsing a
 * second HTML fragment just to add one tag would cost time on every page.
 */
final readonly class ImportMapDocumentInjector implements DocumentInjectorInterface
{
	public function __construct(
		private ImportMapInterface $importMap,
	) {}

	/**
	 * {@inheritDoc}
	 */
	public function inject(HTMLDocument $document): void
	{
		if (null !== $document->querySelector('script[type="importmap"]')) {
			return;
		}

		$map = $this->importMap->render();

		if ('' === $map) {
			return;
		}

		$head = $document->head;

		if (null === $head) {
			return;
		}

		$script = $document->createElement('script');
		$script->setAttribute('type', 'importmap');
		$script->textContent = $map;

		$head->insertBefore($script, $head->firstChild);
	}
}
