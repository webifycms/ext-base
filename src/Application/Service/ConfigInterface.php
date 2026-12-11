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

namespace Webify\Base\Application\Service;

use Webify\Base\Contract\KeyValueReaderInterface;

/**
 * Holds the settings of a running site.
 *
 * A configuration is read through the key-value reader it inherits, so the rest
 * of the code can ask for a setting by name without knowing where the settings
 * came from.
 */
interface ConfigInterface extends KeyValueReaderInterface
{
	/**
	 * The folder names the application uses by default.
	 */
	public const string CONFIG_DIR           = 'config';
	public const string PUBLIC_DIR           = 'public';
	public const string ASSETS_DIR           = 'assets';
	public const string RUNTIME_DIR          = 'runtime';
	public const string EXTENSIONS_DIR       = 'extensions';
	public const string THEMES_DIR           = 'themes';
	public const string CACHE_DIR            = 'cache';
	public const string ASSET_HASH_CACHE_DIR = 'asset-hashes';
	public const string ROUTE_CACHE_FILE     = 'routes.cache';
	public const string LOG_DIR              = 'log';

	/**
	 * The folder the whole site lives in.
	 *
	 * @var string the base path of the application and support getter
	 */
	public string $basePath { get; }

	/**
	 * The folder the site writes working files to, such as logs and saved pages.
	 *
	 * @var string the runtime path of the application and support getter
	 */
	public string $runtimePath { get; }

	/**
	 * The folder the site's settings files live in.
	 *
	 * @var string the config path of the application and support getter
	 */
	public string $configPath { get; }

	/**
	 * The folder cached pages and other saved results are written to.
	 *
	 * @var string the cache path of the application and support getter
	 */
	public string $cachePath { get; }

	/**
	 * The folder log files are written to.
	 *
	 * @var string the log path of the application and support getter
	 */
	public string $logPath { get; }

	/**
	 * The folder the installed extensions live in.
	 *
	 * @var string the extensions installed path and support getter
	 */
	public string $extensionsPath { get; }

	/**
	 * The folder the installed themes live in.
	 *
	 * @var string the themes installed path and support getter
	 */
	public string $themesPath { get; }

	/**
	 * The folder the web server shows to visitors — the web root.
	 *
	 * @var string the public path which is the web root
	 */
	public string $publicPath { get; }

	/**
	 * The address the site is reached at, such as `https://example.com`.
	 *
	 * @var string the base URL of the application and support getter
	 */
	public string $baseUrl { get; }

	/**
	 * Returns a copy of this configuration with the given settings merged in.
	 *
	 * The original is left untouched, so a caller can add settings for one
	 * piece of work without changing the settings for everybody else.
	 *
	 * @param array<string, mixed> $config the configuration to merge
	 *
	 * @return ConfigInterface a new instance with the merged configuration
	 */
	public function with(array $config): ConfigInterface;
}
