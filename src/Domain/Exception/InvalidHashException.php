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
 * Thrown when a short code made from some text is empty, because an empty code
 * would stand for nothing.
 */
final class InvalidHashException extends InvalidArgumentException implements TranslatableExceptionInterface
{
	/**
	 * The exception is only built through {@see forInvalidHash()}, so that it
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
	 * Builds the exception for an empty short code.
	 */
	public static function forInvalidHash(): self
	{
		return new self(
			new ExceptionTranslation(
				'base.hash',
				'invalid_hash'
			),
			'Hash is invalid.'
		);
	}
}
