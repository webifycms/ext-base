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

namespace Webify\Base\Domain\Exception;

use InvalidArgumentException;
use Webify\Base\Contract\Exception\TranslatableExceptionInterface;
use Webify\Base\Contract\Translation\ExceptionTranslation;

/**
 * Thrown when the file a theme keeps about itself is incomplete, or points at a
 * templates folder that is not there.
 */
final class InvalidThemeManifestException extends InvalidArgumentException implements TranslatableExceptionInterface
{
	/**
	 * The exception is only built through the `for…()` methods below, so that it
	 * always carries the wording the message needs.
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
	 * Builds the exception for a theme that does not say what it is called.
	 */
	public static function forEmptyName(): InvalidThemeManifestException
	{
		return new self(
			new ExceptionTranslation(
				'base.theme_manifest',
				'theme_name'
			),
			'Theme name is not defined.'
		);
	}

	/**
	 * Builds the exception for a theme that does not say which version it is.
	 */
	public static function forEmptyVersion(): InvalidThemeManifestException
	{
		return new self(
			new ExceptionTranslation(
				'base.theme_manifest',
				'theme_version'
			),
			'Theme version is not defined.'
		);
	}

	/**
	 * Builds the exception for a templates folder that is not there, naming the
	 * path that was given.
	 */
	public static function forInvalidTemplatePath(string $path): InvalidThemeManifestException
	{
		return new self(
			new ExceptionTranslation(
				'base.theme_manifest',
				'template_path',
				['path' => $path]
			),
			sprintf('Template path "%s" is not a valid directory.', $path)
		);
	}
}
