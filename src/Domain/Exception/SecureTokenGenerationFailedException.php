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

use RuntimeException;
use Throwable;
use Webify\Base\Contract\Exception\TranslatableExceptionInterface;
use Webify\Base\Contract\Translation\ExceptionTranslation;

/**
 * Thrown when a secret string, such as an access token, could not be produced.
 */
final class SecureTokenGenerationFailedException extends RuntimeException implements TranslatableExceptionInterface
{
	/**
	 * The exception is only built through {@see create()}, so that it always
	 * carries the wording the message needs.
	 *
	 * @param ExceptionTranslation $translation the translation object for this exception
	 * @param string               $message     the exception message (optional)
	 * @param Throwable            $previous    the previous throwable used for the exception chaining (optional)
	 */
	private function __construct(
		public readonly Throwable $previous,
		public readonly ExceptionTranslation $translation,
		string $message = '',
	) {
		parent::__construct($message, 0, $previous);
	}

	/**
	 * Builds the exception for a failed attempt, keeping the original failure so
	 * that the reason for it is not lost.
	 */
	public static function create(Throwable $throwable): SecureTokenGenerationFailedException
	{
		return new self(
			$throwable,
			new ExceptionTranslation(
				'user.base',
				'secure_token_generation_failed',
			),
			'Unable to generate secure token.',
		);
	}
}
