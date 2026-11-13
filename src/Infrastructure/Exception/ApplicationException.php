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

/**
 * Raised when a folder the application needs is missing or unusable.
 */
final class ApplicationException extends RuntimeException implements TranslatableExceptionInterface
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
		string $message = '',
	) {
		parent::__construct($message);
	}

	/**
	 * The site's base folder is not set in the settings.
	 */
	public static function publicPathNotDefined(): self
	{
		return new self(
			new ExceptionTranslation(
				'base.config',
				'base_path_not_defined'
			),
			'Application base path not defined in the configurations.'
		);
	}

	/**
	 * The folder for files written while the site runs is not set in the
	 * settings.
	 */
	public static function runtimePathNotDefined(): self
	{
		return new self(
			new ExceptionTranslation(
				'base.config',
				'runtime_path_not_defined'
			),
			'Application runtime path not defined in the configurations.'
		);
	}

	/**
	 * The folder for files written while the site runs cannot be written to.
	 */
	public static function runtimePathIsNotWritable(string $path): self
	{
		return new self(
			new ExceptionTranslation(
				'base.config',
				'runtime_path_is_not_writable',
				['path' => $path]
			),
			sprintf('Application runtime path "%s" is not writable.', $path)
		);
	}

	/**
	 * The folders for files written while the site runs could not be created.
	 */
	public static function unableToCreateRuntimePaths(): self
	{
		return new self(
			new ExceptionTranslation(
				'base.config',
				'failed_to_create_runtime_paths'
			),
			'Failed to create application runtime paths.'
		);
	}

	/**
	 * A container entry holds something other than the kernel the application
	 * expects.
	 *
	 * @param string $id       the container entry the kernel is resolved from
	 * @param string $expected the contract the kernel has to implement
	 */
	public static function invalidKernel(string $id, string $expected): self
	{
		return new self(
			new ExceptionTranslation(
				'base.config',
				'invalid_kernel',
				['id' => $id, 'expected' => $expected]
			),
			sprintf('Container entry "%s" is not a %s.', $id, $expected)
		);
	}
}
