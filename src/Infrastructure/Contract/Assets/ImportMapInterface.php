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

namespace Webify\Base\Infrastructure\Contract\Assets;

/**
 * The list of module names a page may import, rendered into the document.
 *
 * Every source of files may name the files it provides in an optional
 * `imports.json` (e.g. `{ "imports": { "alpinejs": "vendor/alpine.esm.js" } }`).
 * The names are merged in priority order — the application over the active theme
 * over the default theme over the extensions — so a higher-priority source can
 * point a name at a different file. The renderer puts the result into one
 * `<script type="importmap">` before any module script.
 */
interface ImportMapInterface
{
	/**
	 * The import map as JSON, or an empty string when nothing was declared.
	 */
	public function render(): string;
}
