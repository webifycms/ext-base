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

namespace Webify\Base\Domain\ValueObject;

use DateInvalidTimeZoneException;
use DateMalformedStringException;
use DateTimeImmutable;
use DateTimeZone;
use Webify\Base\Domain\Exception\DateTimeException;

/**
 * A moment in time, together with the rules for reading and writing it.
 *
 * The value itself never changes: asking for the same moment in another
 * timezone or in another written form gives back a new object and leaves this
 * one as it was.
 */
final readonly class DateTime
{
	/**
	 * The timezone used when none is given.
	 */
	private const string DEFAULT_TIMEZONE = 'UTC';

	/**
	 * How a date and time are written when no other way is asked for.
	 */
	private const string DEFAULT_FORMAT = 'Y-m-d H:i:s';

	/**
	 * The moment is only built through the factory methods, so that every date
	 * and time is created the same way.
	 */
	private function __construct(
		private DateTimeImmutable $value
	) {}

	/**
	 * Returns the current date and time, in UTC.
	 *
	 * @throws DateTimeException if unable to create DateTime object with the current datetime and default timezone
	 */
	public static function now(): static
	{
		try {
			return new self(
				new DateTimeImmutable(
					'now',
					new DateTimeZone(self::DEFAULT_TIMEZONE)
				)
			);
		} catch (DateInvalidTimeZoneException|DateMalformedStringException $throwable) {
			throw DateTimeException::forDefault(previous: $throwable);
		}
	}

	/**
	 * Wraps a date and time that was created elsewhere.
	 */
	public static function fromNative(DateTimeImmutable $value): static
	{
		return new self($value);
	}

	/**
	 * Reads a date and time written as text, such as `2024-01-01 12:00:00`.
	 *
	 * Without a timezone the time is read as UTC.
	 *
	 * @param string      $datetime The date and time string (e.g., '2024-01-01 12:00:00').
	 * @param null|string $timezone Optional timezone (e.g., 'Asia/Colombo'). Defaults to UTC if not provided.
	 *
	 * @return static a new instance of DateTime
	 *
	 * @throws DateTimeException if the provided date and time string is invalid or if the timezone is invalid
	 */
	public static function fromString(string $datetime, ?string $timezone = null): static
	{
		try {
			$timezone ??= self::DEFAULT_TIMEZONE;

			return new self(
				new DateTimeImmutable(
					$datetime,
					new DateTimeZone($timezone)
				)
			);
		} catch (DateInvalidTimeZoneException $throwable) {
			$exception = DateTimeException::forInvalidTimezone(value: $timezone, previous: $throwable);
		} catch (DateMalformedStringException $throwable) {
			$exception = DateTimeException::forInvalidDatetime(value: $datetime, previous: $throwable);
		}

		throw $exception;
	}

	/**
	 * Builds a date and time from the number of seconds since 1 January 1970.
	 *
	 * @param int $timestamp the Unix timestamp (number of seconds since January 1, 1970)
	 *
	 * @return static a new instance of DateTime
	 */
	public static function fromTimestamp(int $timestamp): static
	{
		return new self(
			new DateTimeImmutable()->setTimestamp($timestamp)
		);
	}

	/**
	 * Returns the date and time itself, for handing to code that works with
	 * dates directly.
	 *
	 * @return DateTimeImmutable the native DateTimeImmutable instance
	 */
	public function toNative(): DateTimeImmutable
	{
		return $this->value;
	}

	/**
	 * Returns the same moment written in a different timezone.
	 *
	 * The moment itself does not change — only the hour and minute shown do —
	 * so the value this was called on is left untouched.
	 *
	 * @param string $timezone the target timezone (e.g., 'Asia/Colombo')
	 *
	 * @return self a new DateTime instance with the converted timezone
	 */
	public function toTimezone(string $timezone): self
	{
		try {
			return new self(
				$this->value->setTimezone(new DateTimeZone($timezone))
			);
		} catch (DateInvalidTimeZoneException $throwable) {
			throw DateTimeException::forInvalidTimezone(value: $timezone, previous: $throwable);
		}
	}

	/**
	 * Writes the date and time as text in the given style, such as `Y-m-d` for
	 * `2024-01-01`.
	 *
	 * Without a timezone, the date and time is written in the timezone it is
	 * already in.
	 *
	 * @param string      $format   The format string (e.g., 'l jS \o\f F Y h:i:s A').
	 * @param null|string $timezone The timezone to format the date and time in (e.g., 'Asia/Colombo').
	 *                              Defaults to the current timezone if not provided.
	 *
	 * @return string the formatted date and time string (e.g., 'Wednesday 19th of October 2022 08:40:48 AM')
	 */
	public function toFormat(string $format, ?string $timezone = null): string
	{
		try {
			$value = null !== $timezone
				? $this->value->setTimezone(new DateTimeZone($timezone))
				: $this->value;

			return $value->format($format);
		} catch (DateInvalidTimeZoneException $throwable) {
			throw DateTimeException::forInvalidTimezone(value: $timezone, previous: $throwable);
		}
	}

	/**
	 * Writes the date and time in the standard style, `2024-01-01 12:00:00`.
	 *
	 * @return string the formatted date and time string in the default format `Y-m-d H:i:s`
	 */
	public function defaultFormat(): string
	{
		return $this->value->format(self::DEFAULT_FORMAT);
	}

	/**
	 * Tells whether the two moments are the same.
	 *
	 * @param DateTime $other the other DateTime object to compare with
	 *
	 * @return bool true if both DateTime objects represent the same date and time, false otherwise
	 */
	public function equals(DateTime $other): bool
	{
		return $this->toNative() === $other->toNative();
	}

	/**
	 * Tells whether this moment comes before the other one.
	 *
	 * @param DateTime $other the other DateTime object to compare with
	 *
	 * @return bool true if this DateTime is before the other, false otherwise
	 */
	public function isBefore(DateTime $other): bool
	{
		return $this->toNative() < $other->toNative();
	}

	/**
	 * Tells whether this moment comes after the other one.
	 *
	 * @param DateTime $other the other DateTime object to compare with
	 *
	 * @return bool true if this DateTime is after the other, false otherwise
	 */
	public function isAfter(DateTime $other): bool
	{
		return $this->toNative() > $other->toNative();
	}
}
