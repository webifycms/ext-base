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
 * Reads values that are stored under a name, such as a setting or a piece of
 * configuration.
 */
interface KeyValueReaderInterface
{
	/**
	 * Tells whether anything is stored under the given name.
	 *
	 * @param int|string $key the key to check for
	 */
	public function has(int|string $key): bool;

	/**
	 * Returns what is stored under the given name, or the default when there
	 * is nothing there.
	 *
	 * @param int|string $key     the key to retrieve the data for
	 * @param null|mixed $default the default value to return if the key is not found
	 */
	public function get(int|string $key, mixed $default = null): mixed;
}
