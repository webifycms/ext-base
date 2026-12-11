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

use function sprintf;

/**
 * Raised when an owner's `imports.json` does not have the expected shape.
 *
 * The file is written by hand and read while the page is being built, so a
 * broken one fails loudly and names the file, rather than quietly producing
 * an import map that is missing entries.
 */
final class InvalidAssetImportsException extends RuntimeException implements TranslatableExceptionInterface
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
	 * The file does not have the expected shape.
	 */
	public static function invalidShape(string $file): self
	{
		return new self(
			new ExceptionTranslation(
				'base.asset_imports',
				'invalid_shape',
				['file' => $file]
			),
			sprintf(
				'Asset imports file "%s" must be valid JSON with an optional '
				. '"imports" object mapping bare specifiers to relative paths.',
				$file
			)
		);
	}

	/**
	 * The import map built from the file could not be turned into text.
	 */
	public static function encodingFailed(string $file): self
	{
		return new self(
			new ExceptionTranslation(
				'base.asset_imports',
				'encoding_failed',
				['file' => $file]
			),
			sprintf(
				'The import map built from "%s" could not be JSON-encoded; '
				. 'every specifier and target must be valid UTF-8.',
				$file
			)
		);
	}
}
