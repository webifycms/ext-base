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

namespace Webify\Base\Infrastructure\Service;

use Webify\Base\Application\Service\ConfigInterface;
use Webify\Base\Contract\ArraySearchHelper;

use function is_string;

/**
 * Gives the application its settings.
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
	 * {@inheritdoc}
	 */
	public string $basePath {
		get => $this->basePath;
	}

	/**
	 * {@inheritdoc}
	 */
	public string $runtimePath {
		get => $this->runtimePath;
	}

	/**
	 * {@inheritdoc}
	 */
	public string $configPath {
		get => $this->configPath;
	}

	/**
	 * {@inheritdoc}
	 */
	public string $cachePath {
		get => $this->cachePath;
	}

	/**
	 * {@inheritdoc}
	 */
	public string $logPath {
		get => $this->logPath;
	}

	/**
	 * {@inheritdoc}
	 */
	public string $extensionsPath {
		get => $this->extensionsPath;
	}

	/**
	 * {@inheritdoc}
	 */
	public string $themesPath {
		get => $this->themesPath;
	}

	/**
	 * {@inheritdoc}
	 */
	public string $publicPath {
		get => $this->publicPath;
	}

	/**
	 * {@inheritdoc}
	 */
	public string $baseUrl {
		get => $this->baseUrl;
	}

	/**
	 * The values already looked up, so a key is searched for only once.
	 *
	 * @var array<string, mixed>
	 */
	private array $cache = [];

	/**
	 * @param array<string, mixed> $config the configuration list
	 */
	public function __construct(
		private readonly array $config
	) {
		$this->basePath       = rtrim(
			$this->stringSetting('basePath', dirname(__DIR__, 3)),
			'/'
		);
		$this->configPath     = rtrim(
			$this->stringSetting('configPath', $this->basePath . DIRECTORY_SEPARATOR . self::CONFIG_DIR),
			'/'
		);
		$this->publicPath     = rtrim(
			$this->stringSetting('publicPath', $this->basePath . DIRECTORY_SEPARATOR . self::PUBLIC_DIR),
			'/'
		);
		$this->baseUrl        = rtrim($this->stringSetting('baseUrl', ''), '/');
		$this->runtimePath    = rtrim(
			$this->stringSetting('runtimePath', $this->basePath . DIRECTORY_SEPARATOR . self::RUNTIME_DIR),
			'/'
		);
		// Where the extensions and themes live is not a setting: those folders
		// always sit in the same place under the site's base folder.
		$this->extensionsPath = $this->basePath . DIRECTORY_SEPARATOR . self::EXTENSIONS_DIR;
		$this->themesPath     = $this->basePath . DIRECTORY_SEPARATOR . self::THEMES_DIR;
		// The cache and log folders sit inside the runtime folder and are not
		// settings either.
		$this->cachePath      = $this->runtimePath . DIRECTORY_SEPARATOR . self::CACHE_DIR;
		$this->logPath        = $this->runtimePath . DIRECTORY_SEPARATOR . self::LOG_DIR;
	}

	/**
	 * {@inheritDoc}
	 */
	public function with(array $config): ConfigInterface
	{
		return new self(array_merge($this->config, $config));
	}

	/**
	 * {@inheritDoc}
	 */
	public function has(int|string $key): bool
	{
		if (array_key_exists($key, $this->cache)) {
			return true;
		}

		$found = $this->search((string) $key, $this->config, self::NULL_VALUE);

		if (self::NULL_VALUE !== $found) {
			// Kept, so the same key is not searched for again.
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

	/**
	 * Reads a setting that has to be texted.
	 *
	 * A setting may be present and still hold something else — a path written
	 * as a number, say. Such a value is dropped in favour of the default
	 * rather than turned into text: casting would produce a believable-looking
	 * path that exists nowhere, while the default is known to be right.
	 */
	private function stringSetting(string $key, string $default): string
	{
		$value = $this->get($key);

		return is_string($value) ? $value : $default;
	}
}
