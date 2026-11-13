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
use Throwable;
use Webify\Base\Contract\Exception\TranslatableExceptionInterface;
use Webify\Base\Contract\Translation\ExceptionTranslation;

/**
 * Thrown when a date, a time or a time zone cannot be read.
 */
final class DateTimeException extends InvalidArgumentException implements TranslatableExceptionInterface
{
	/**
	 * The exception is only built through the `for…()` methods below, so that it
	 * always carries the wording the message needs.
	 *
	 * @param ExceptionTranslation $translation the translation object for this exception
	 * @param string               $message     the exception message (optional)
	 * @param int                  $code        the exception code (optional)
	 * @param null|Throwable       $previous    the previous throwable used for the exception chaining (optional)
	 */
	private function __construct(
		public readonly ExceptionTranslation $translation,
		string $message = '',
		int $code = 0,
		?Throwable $previous = null
	) {
		parent::__construct($message, $code, $previous);
	}

	/**
	 * Builds the exception for the case where the date and time of the moment
	 * could not be read.
	 *
	 * @param int            $code     the exception code (optional)
	 * @param null|Throwable $previous the previous throwable used for the exception chaining (optional
	 *
	 * @return static a new instance of `DateTimeException`
	 */
	public static function forDefault(int $code = 0, ?Throwable $previous = null): DateTimeException
	{
		return new self(
			new ExceptionTranslation(
				'base.datetime',
				'default',
				[]
			),
			'Failed to create DateTime object with current date and time.',
			$code,
			$previous
		);
	}

	/**
	 * Builds the exception for a date and time that cannot be read, such as
	 * `2026-13-45`.
	 *
	 * @param string         $value    the invalid date and time string
	 * @param int            $code     the exception code (optional)
	 * @param null|Throwable $previous the previous throwable used for the exception chaining (optional)
	 *
	 * @return DateTimeException a new instance of DateTimeException
	 */
	public static function forInvalidDatetime(
		string $value,
		int $code = 0,
		?Throwable $previous = null
	): DateTimeException {
		return new self(
			new ExceptionTranslation(
				'base.datetime',
				'invalid_datetime',
				['value' => $value]
			),
			sprintf(
				'Failed to create DateTime object due to invalid datetime "%s"',
				$value
			),
			$code,
			$previous
		);
	}

	/**
	 * Builds the exception for a time zone name that is not recognised.
	 *
	 * @param string         $value    the invalid date and time string
	 * @param int            $code     the exception code (optional)
	 * @param null|Throwable $previous the previous throwable used for the exception chaining (optional)
	 *
	 * @return DateTimeException a new instance of DateTimeException
	 */
	public static function forInvalidTimezone(
		string $value,
		int $code = 0,
		?Throwable $previous = null
	): DateTimeException {
		return new self(
			new ExceptionTranslation(
				'base.datetime',
				'invalid_timezone',
				['value' => $value]
			),
			sprintf(
				'Failed to create DateTime object due to invalid timezone "%s"',
				$value
			),
			$code,
			$previous
		);
	}
}
