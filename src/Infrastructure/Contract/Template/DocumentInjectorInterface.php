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

namespace Webify\Base\Infrastructure\Contract\Template;

use Dom\HTMLDocument;

/**
 * Adds something to a finished page just before it is written out.
 *
 * The list of injectors is closed on purpose — the import map is the only
 * one — so a template file never has to carry markup that the kernel owns,
 * and an extension cannot insert itself into another package's page.
 */
interface DocumentInjectorInterface
{
	/**
	 * Adds what this injector contributes to the page.
	 */
	public function inject(HTMLDocument $document): void;
}
