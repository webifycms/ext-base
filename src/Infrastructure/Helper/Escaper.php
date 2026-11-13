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

namespace Webify\Base\Infrastructure\Helper;

use Webify\Base\Contract\EscaperInterface;

/**
 * The escaper used when the application does not choose one.
 *
 * It replaces the characters that mean something in HTML with the text that
 * stands for them instead, covering both kinds of quote, and reads the text
 * as UTF-8.
 */
final readonly class Escaper implements EscaperInterface
{
	/**
	 * {@inheritDoc}
	 */
	public function escape(string $string): string
	{
		return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
	}
}
