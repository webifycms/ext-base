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

namespace Webify\Base\Contract\Exception;

use Webify\Base\Contract\Translation\ExceptionTranslation;

/**
 * Marks an error whose message can be written in the visitor's own language.
 */
interface TranslatableExceptionInterface
{
	/**
	 * The text to show for this error: which wording to look up, and the values
	 * to fill into it.
	 */
	public ExceptionTranslation $translation {
		get;
	}
}
