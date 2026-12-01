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
 * Finds a value inside a nested array by its dotted path.
 *
 * The path is written the way it is in configuration files, for example
 * `database.host`, and the helper walks down through the nested arrays until
 * it reaches the value.
 */
trait ArraySearchHelper
{
	/**
	 * Finds the value at the given key or dotted path.
	 *
	 * 1. If the path names a key that exists in the array, its value is
	 *    returned straight away.
	 * 2. Otherwise, if the path contains dots, each part stands for one level
	 *    of nesting: the first part has to name a key whose value is an array,
	 *    and the rest of the path is looked up inside that array.
	 * 3. If any step of that walk fails, the default value is returned.
	 *
	 * The array is accepted with any kind of key, not only text keys, because
	 * the helper walks into nested arrays whose keys are not known in advance.
	 *
	 * @param string                  $path    the array key or dot-notation path to search for
	 *                                         (e.g., 'user', 'user.name')
	 * @param array<array-key, mixed> $array   the array to search in
	 * @param null|mixed              $default the default value to return if the key is not found
	 *
	 * @return mixed the value found at the specified key or path, or the default value if not found
	 */
	public function search(string $path, array $array, mixed $default = null): mixed
	{
		if (array_key_exists($path, $array)) {
			return $array[$path];
		}

		if (!str_contains($path, '.')) {
			return $default;
		}

		$segments = explode('.', $path);

		if (!array_key_exists($segments[0], $array)) {
			return $default;
		}

		if (!is_array($array[$segments[0]])) {
			return $default;
		}

		$firstKey = (string) array_shift($segments);
		$subArray = $array[$firstKey];

		if (!is_array($subArray)) {
			return $default;
		}

		return $this->search(implode('.', $segments), $subArray, $default);
	}
}
