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

namespace Webify\Base\Contract\Html;

/**
 * Cleans markup that came from someone the site does not control.
 *
 * A caller uses this before putting a value into `data-webify-html`, so the
 * raw-HTML wrapper is only reached with markup that cannot run code or add a
 * template instruction.
 */
interface HtmlSanitizerInterface
{
	/**
	 * Returns the cleaned markup as a value a template may print as HTML.
	 */
	public function sanitize(string $html): SafeHtml;
}
