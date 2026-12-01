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

namespace Webify\Base\Contract;

/**
 * Turns text that came from somewhere else into markup that is safe to put
 * inside an HTML page.
 *
 * Every part of the site can use this, so templates, helpers and extensions
 * all escape text the same way without having to know where the escaping
 * comes from.
 */
interface EscaperInterface
{
	/**
	 * Escapes a string for safe embedding into HTML.
	 *
	 * @param string $string the raw string to escape
	 */
	public function escape(string $string): string;
}
