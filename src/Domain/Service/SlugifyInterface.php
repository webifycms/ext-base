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

namespace Webify\Base\Domain\Service;

/**
 * Turns a piece of text into the short lowercase name that may be used in a
 * web address.
 */
interface SlugifyInterface
{
	/**
	 * Turns the given text into a short lowercase name by lowering its letters,
	 * dropping the characters that have no place in a web address, and putting
	 * hyphens where the spaces were.
	 *
	 * @param string $text the input string to be converted into a slug
	 *
	 * @return string the slugified version of the input string
	 */
	public function slugify(string $text): string;
}
