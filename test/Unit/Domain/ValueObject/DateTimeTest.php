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

namespace Webify\Base\Test\Unit\Domain\ValueObject;

use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\Attributes\{CoversClass, CoversMethod, Test};
use PHPUnit\Framework\TestCase;
use Webify\Base\Domain\Exception\DateTimeException;
use Webify\Base\Domain\ValueObject\DateTime;

/**
 * Checks that a date and time can be built, moved between time zones, compared
 * with another one, and written out.
 *
 * @internal
 */
#[CoversClass(DateTime::class)]
#[CoversMethod(DateTime::class, 'now')]
#[CoversMethod(DateTime::class, 'fromNative')]
#[CoversMethod(DateTime::class, 'fromString')]
#[CoversMethod(DateTime::class, 'fromTimestamp')]
#[CoversMethod(DateTime::class, 'toNative')]
#[CoversMethod(DateTime::class, 'toTimezone')]
#[CoversMethod(DateTime::class, 'toFormat')]
#[CoversMethod(DateTime::class, 'defaultFormat')]
#[CoversMethod(DateTime::class, 'equals')]
#[CoversMethod(DateTime::class, 'isBefore')]
#[CoversMethod(DateTime::class, 'isAfter')]
final class DateTimeTest extends TestCase
{
	#[Test]
	public function testNowFactoryMethod(): void
	{
		$dateTime = DateTime::now();

		self::assertInstanceOf(DateTime::class, $dateTime);
		self::assertInstanceOf(DateTimeImmutable::class, $dateTime->toNative());
		self::assertSame('UTC', $dateTime->toNative()->getTimezone()->getName());
	}

	#[Test]
	public function testFromNativeFactoryMethod(): void
	{
		$nativeDatetime = new DateTimeImmutable('2024-01-15 10:30:00', new DateTimeZone('UTC'));
		$dateTime       = DateTime::fromNative($nativeDatetime);

		self::assertInstanceOf(DateTime::class, $dateTime);
		self::assertSame($nativeDatetime, $dateTime->toNative());
	}

	#[Test]
	public function testFromStringWithDefaultTimezone(): void
	{
		$dateString = '2024-01-15 10:30:00';
		$dateTime   = DateTime::fromString($dateString);

		self::assertInstanceOf(DateTime::class, $dateTime);
		self::assertSame('UTC', $dateTime->toNative()->getTimezone()->getName());
		self::assertSame('2024-01-15 10:30:00', $dateTime->defaultFormat());
	}

	#[Test]
	public function testFromStringWithCustomTimezone(): void
	{
		$dateString = '2024-01-15 10:30:00';
		$timezone   = 'Asia/Colombo';
		$dateTime   = DateTime::fromString($dateString, $timezone);

		self::assertInstanceOf(DateTime::class, $dateTime);
		self::assertSame($timezone, $dateTime->toNative()->getTimezone()->getName());
	}

	#[Test]
	public function testFromTimestampFactoryMethod(): void
	{
		$timestamp = 1705316400; // 2024-01-15 10:00:00 UTC
		$dateTime  = DateTime::fromTimestamp($timestamp);

		self::assertInstanceOf(DateTime::class, $dateTime);
		self::assertSame($timestamp, $dateTime->toNative()->getTimestamp());
	}

	#[Test]
	public function testToNativeConversion(): void
	{
		$nativeDatetime = new DateTimeImmutable('2024-01-15 10:30:00', new DateTimeZone('UTC'));
		$dateTime       = DateTime::fromNative($nativeDatetime);

		self::assertSame($nativeDatetime, $dateTime->toNative());
	}

	#[Test]
	public function testToTimezoneConversion(): void
	{
		$dateTime          = DateTime::fromString('2024-01-15 10:30:00', 'UTC');
		$convertedDateTime = $dateTime->toTimezone('Asia/Colombo');

		self::assertInstanceOf(DateTime::class, $convertedDateTime);
		self::assertSame('Asia/Colombo', $convertedDateTime->toNative()->getTimezone()->getName());
		// The same moment, written in another time zone.
		self::assertSame(
			$dateTime->toNative()->getTimestamp(),
			$convertedDateTime->toNative()->getTimestamp()
		);
	}

	#[Test]
	public function testDefaultFormat(): void
	{
		$dateTime  = DateTime::fromString('2024-01-15 10:30:45');
		$formatted = $dateTime->defaultFormat();

		self::assertSame('2024-01-15 10:30:45', $formatted);
	}

	#[Test]
	public function testToFormatWithCustomFormat(): void
	{
		$dateTime  = DateTime::fromString('2024-01-15 10:30:45');
		$formatted = $dateTime->toFormat('Y-m-d');

		self::assertSame('2024-01-15', $formatted);
	}

	#[Test]
	public function testToFormatWithCustomFormatAndTimezone(): void
	{
		$format          = 'Y-m-d H:i:s';
		$dateTimeString  = '2024-01-15 10:30:45';
		$phpDateTime     = new DateTimeImmutable($dateTimeString, new DateTimeZone('UTC'));
		$dateTime        = DateTime::fromString($dateTimeString, 'UTC');
		$phpAsiaDateTime = $phpDateTime->setTimezone(new DateTimeZone('Asia/Colombo'));

		self::assertSame(
			$phpAsiaDateTime->format($format),
			$dateTime->toFormat($format, 'Asia/Colombo')
		);
	}

	#[Test]
	public function testToFormatWithComplexPattern(): void
	{
		$dateTime  = DateTime::fromString('2024-01-15 10:30:45');
		$formatted = $dateTime->toFormat('l jS \o\f F Y');

		// The month is written out in full.
		self::assertStringContainsString('January', $formatted);
	}

	#[Test]
	public function testEqualsWithSameInstance(): void
	{
		$dateTime = DateTime::fromString('2024-01-15 10:30:00');

		self::assertTrue($dateTime->equals($dateTime));
	}

	#[Test]
	public function testEqualsWithDifferentDateTimes(): void
	{
		$dateTime1 = DateTime::fromString('2024-01-15 10:30:00');
		$dateTime2 = DateTime::fromString('2024-01-16 10:30:00');

		self::assertFalse($dateTime1->equals($dateTime2));
	}

	#[Test]
	public function testEqualsWithSameNativeInstance(): void
	{
		$nativeDatetime = new DateTimeImmutable('2024-01-15 10:30:00', new DateTimeZone('UTC'));
		$dateTime1      = DateTime::fromNative($nativeDatetime);
		$dateTime2      = DateTime::fromNative($nativeDatetime);

		self::assertTrue($dateTime1->equals($dateTime2));
	}

	#[Test]
	public function testIsBeforeWithEarlierDateTime(): void
	{
		$dateTime1 = DateTime::fromString('2024-01-15 10:30:00');
		$dateTime2 = DateTime::fromString('2024-01-16 10:30:00');

		self::assertTrue($dateTime1->isBefore($dateTime2));
		self::assertFalse($dateTime2->isBefore($dateTime1));
	}

	#[Test]
	public function testIsBeforeWithEqualDateTimes(): void
	{
		$dateTime1 = DateTime::fromString('2024-01-15 10:30:00');
		$dateTime2 = DateTime::fromString('2024-01-15 10:30:00');

		self::assertFalse($dateTime1->isBefore($dateTime2));
	}

	#[Test]
	public function testIsAfterWithLaterDateTime(): void
	{
		$dateTime1 = DateTime::fromString('2024-01-16 10:30:00');
		$dateTime2 = DateTime::fromString('2024-01-15 10:30:00');

		self::assertTrue($dateTime1->isAfter($dateTime2));
		self::assertFalse($dateTime2->isAfter($dateTime1));
	}

	#[Test]
	public function testIsAfterWithEqualDateTimes(): void
	{
		$dateTime1 = DateTime::fromString('2024-01-15 10:30:00');
		$dateTime2 = DateTime::fromString('2024-01-15 10:30:00');

		self::assertFalse($dateTime1->isAfter($dateTime2));
	}

	#[Test]
	public function testImmutabilityOfToTimezone(): void
	{
		$dateTime          = DateTime::fromString('2024-01-15 10:30:00', 'UTC');
		$convertedDateTime = $dateTime->toTimezone('Asia/Colombo');

		self::assertNotSame($dateTime, $convertedDateTime);
		self::assertSame('UTC', $dateTime->toNative()->getTimezone()->getName());
	}

	#[Test]
	public function testDateTimeValueObjectIsImmutable(): void
	{
		$dateTime = DateTime::now();

		self::assertInstanceOf(DateTimeImmutable::class, $dateTime->toNative());
	}

	#[Test]
	public function testFromTimestampWithEpoch(): void
	{
		$dateTime = DateTime::fromTimestamp(0);

		self::assertSame(0, $dateTime->toNative()->getTimestamp());
		self::assertSame('1970-01-01 00:00:00', $dateTime->defaultFormat());
	}

	#[Test]
	public function testFromTimestampWithNegativeValue(): void
	{
		$timestamp = -86400; // One day before the clock started.
		$dateTime  = DateTime::fromTimestamp($timestamp);

		self::assertSame($timestamp, $dateTime->toNative()->getTimestamp());
	}

	#[Test]
	public function testDateTimeComparisonChain(): void
	{
		$dateTime1 = DateTime::fromString('2024-01-15 10:00:00');
		$dateTime2 = DateTime::fromString('2024-01-16 10:00:00');
		$dateTime3 = DateTime::fromString('2024-01-17 10:00:00');

		self::assertTrue($dateTime1->isBefore($dateTime2));
		self::assertTrue($dateTime2->isBefore($dateTime3));
		self::assertTrue($dateTime1->isBefore($dateTime3));

		self::assertTrue($dateTime3->isAfter($dateTime2));
		self::assertTrue($dateTime2->isAfter($dateTime1));
		self::assertTrue($dateTime3->isAfter($dateTime1));
	}

	#[Test]
	public function testToTimezoneWithVariousTimezones(): void
	{
		$dateTime  = DateTime::fromString('2024-01-15 10:30:00', 'UTC');
		$timezones = ['Asia/Colombo', 'Africa/Harare', 'Europe/Amsterdam', 'Australia/Sydney'];

		foreach ($timezones as $timezone) {
			$converted = $dateTime->toTimezone($timezone);

			self::assertSame($timezone, $converted->toNative()->getTimezone()->getName());
			// The same moment, written in another time zone.
			self::assertSame(
				$dateTime->toNative()->getTimestamp(),
				$converted->toNative()->getTimestamp()
			);
		}
	}

	#[Test]
	public function testFromStringThrowsExceptionForInvalidDatetime(): void
	{
		$this->expectException(DateTimeException::class);

		DateTime::fromString('invalid-date-string');
	}

	#[Test]
	public function testFromStringThrowsExceptionForInvalidTimezone(): void
	{
		$this->expectException(DateTimeException::class);

		DateTime::fromString('2024-01-15 10:30:00', 'Invalid/Timezone');
	}

	#[Test]
	public function testToTimezoneThrowsExceptionForInvalidTimezone(): void
	{
		$this->expectException(DateTimeException::class);

		$dateTime = DateTime::fromString('2024-01-15 10:30:00');
		$dateTime->toTimezone('Invalid/Timezone');
	}

	#[Test]
	public function testToFormatThrowsExceptionForInvalidTimezone(): void
	{
		$this->expectException(DateTimeException::class);

		$dateTime = DateTime::fromString('2024-01-15 10:30:00');
		$dateTime->toFormat('Y-m-d', 'Invalid/Timezone');
	}

	#[Test]
	public function testFromStringWithInvalidDatetime1(): void
	{
		$this->expectException(DateTimeException::class);

		DateTime::fromString('not-a-date');
	}

	#[Test]
	public function testFromStringWithInvalidDatetime2(): void
	{
		$this->expectException(DateTimeException::class);

		DateTime::fromString('2024-13-45');
	}
}
