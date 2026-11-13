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
 * Thrown when a value that should be a record identifier is not a ULID — the
 * 26-character code built from a creation time and a random part.
 */
final class InvalidUlidException extends InvalidArgumentException implements TranslatableExceptionInterface
{
	/**
	 * The exception is only built through {@see forInvalid()}, so that it always
	 * carries the wording the message needs.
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
	 * Builds the exception for a value that is not a ULID, naming the value that
	 * was given.
	 *
	 * @param string $ulid the ULID string that was deemed invalid
	 */
	public static function forInvalid(string $ulid): InvalidUlidException
	{
		return new self(
			new ExceptionTranslation(
				'base.ulid',
				'invalid_ulid',
				['ulid' => $ulid]
			),
			sprintf('Invalid ULID "%s" given for normalization', $ulid)
		);
	}
}
