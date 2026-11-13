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

namespace Webify\Base\Infrastructure\Service\Theme;

use Webify\Base\Contract\ArraySearchHelper;
use Webify\Base\Infrastructure\Contract\Theme\ConfigInterface;

/**
 * A read-only view over the settings a theme declares in its `theme.json`.
 *
 * It is the one used by themes that are described entirely by their manifest
 * and have no settings class of their own.
 */
final class Config implements ConfigInterface
{
	use ArraySearchHelper;

	/**
	 * The marker standing in for a value that is present but null.
	 *
	 * The search helper cannot tell "not found" from "found, and it is null",
	 * so the null case is marked with this text and looked for afterwards.
	 */
	private const string NULL_VALUE = 'null';

	/**
	 * The values already looked up, so a key is searched for only once.
	 *
	 * @var array<string, mixed>
	 */
	private array $cache = [];

	/**
	 * @param array<string, mixed> $data the theme manifest data
	 */
	public function __construct(
		private readonly array $data = []
	) {}

	/**
	 * {@inheritDoc}
	 */
	public function has(int|string $key): bool
	{
		if (array_key_exists($key, $this->cache)) {
			return true;
		}

		$found = $this->search((string) $key, $this->data, self::NULL_VALUE);

		if (self::NULL_VALUE !== $found) {
			$this->cache[(string) $key] = $found;

			return true;
		}

		return false;
	}

	/**
	 * {@inheritDoc}
	 */
	public function get(int|string $key, mixed $default = null): mixed
	{
		if ($this->has($key)) {
			return $this->cache[(string) $key];
		}

		return $default;
	}
}
