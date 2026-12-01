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
use Throwable;
use Webify\Base\Contract\Exception\TranslatableExceptionInterface;
use Webify\Base\Contract\Translation\ExceptionTranslation;

/**
 * Raised when files cannot be copied into the place they are served from.
 */
final class AssetPublishException extends RuntimeException implements TranslatableExceptionInterface
{
	/**
	 * Private so that every instance is made by one of the factory methods
	 * below, which attach the translation key the error page needs.
	 *
	 * @param ExceptionTranslation $translation the translation object for this exception
	 * @param string               $message     the exception message (optional)
	 * @param null|Throwable       $previous    the previous exception (optional)
	 */
	private function __construct(
		public readonly ExceptionTranslation $translation,
		string $message = '',
		?Throwable $previous = null
	) {
		parent::__construct($message, 0, $previous);
	}

	/**
	 * The folder holding the files to publish does not exist.
	 */
	public static function sourceNotFound(string $path): self
	{
		return new self(
			new ExceptionTranslation(
				'base.asset_publish',
				'source_not_found',
				['path' => $path]
			),
			sprintf('Asset source directory "%s" does not exist.', $path)
		);
	}

	/**
	 * The folder to publish into cannot be written to.
	 */
	public static function targetNotWritable(string $path, ?Throwable $previous = null): self
	{
		return new self(
			new ExceptionTranslation(
				'base.asset_publish',
				'target_not_writable',
				['path' => $path]
			),
			sprintf('Asset target directory "%s" is not writable.', $path),
			$previous
		);
	}

	/**
	 * A file could not be copied into the place it is served from.
	 */
	public static function copyFailed(string $source, string $target, ?Throwable $previous = null): self
	{
		return new self(
			new ExceptionTranslation(
				'base.asset_publish',
				'copy_failed',
				['source' => $source, 'target' => $target]
			),
			sprintf('Failed to copy asset from "%s" to "%s".', $source, $target),
			$previous
		);
	}
}
