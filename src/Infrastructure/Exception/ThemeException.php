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

namespace Webify\Base\Infrastructure\Exception;

use RuntimeException;
use Webify\Base\Contract\Exception\TranslatableExceptionInterface;
use Webify\Base\Contract\Translation\ExceptionTranslation;
use Webify\Base\Infrastructure\Contract\Provider\ServiceInterface;

/**
 * Raised when a theme cannot be read or does not make sense.
 */
final class ThemeException extends RuntimeException implements TranslatableExceptionInterface
{
	/**
	 * Private so that every instance is made by one of the factory methods
	 * below, which attach the translation key the error page needs.
	 *
	 * @param ExceptionTranslation $translation the translation object for this exception
	 * @param string               $message     the exception message (optional)
	 */
	private function __construct(
		public readonly ExceptionTranslation $translation,
		string $message = ''
	) {
		parent::__construct($message);
	}

	/**
	 * The settings name a theme this installation does not have.
	 *
	 * @param string $themeId the theme ID which is not found
	 */
	public static function configuredThemeNotFound(string $themeId): self
	{
		return new self(
			new ExceptionTranslation(
				'base.theme',
				'configred_theme_not_found',
				['themeId' => $themeId]
			),
			sprintf('Theme %s not found', $themeId)
		);
	}

	/**
	 * The settings do not name a default theme.
	 */
	public static function missingDefault(): self
	{
		return new self(
			new ExceptionTranslation(
				'base.theme',
				'missing_default_theme'
			),
			'No default theme is configured in the application config.'
		);
	}

	/**
	 * The theme's manifest names a provider that is not a provider.
	 *
	 * @param string $class the declared provider class name
	 */
	public static function invalidServiceProvider(string $class): self
	{
		return new self(
			new ExceptionTranslation(
				'base.theme',
				'invalid_service_provider',
				['class' => $class]
			),
			sprintf(
				'Theme service provider "%s" must implement %s.',
				$class,
				ServiceInterface::class
			)
		);
	}

	/**
	 * The theme's `theme.json` is missing or cannot be read.
	 *
	 * @param string $path the path to the invalid `theme.json` file
	 */
	public static function manifestNotFound(string $path): self
	{
		return new self(
			new ExceptionTranslation(
				'base.theme',
				'theme_manifest',
				['path' => $path]
			),
			sprintf('Unable to read theme manifest from "%s"', $path)
		);
	}

	/**
	 * The theme's `theme.json` does not hold what a theme needs.
	 *
	 * @param string $path the path to the invalid `theme.json` file
	 */
	public static function invalidManifest(string $path): self
	{
		return new self(
			new ExceptionTranslation(
				'base.theme',
				'invalid_theme_manifest',
				['path' => $path]
			),
			sprintf('Invalid manifest data from "%s"', $path)
		);
	}
}
