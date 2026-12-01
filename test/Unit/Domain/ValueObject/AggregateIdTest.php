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

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\{CoversClass, CoversMethod, Test, UsesClass};
use PHPUnit\Framework\TestCase;
use Webify\Base\Domain\ValueObject\AggregateId;
use Webify\Base\Test\Unit\Domain\ValueObject\Example\ExampleAggregateId;

/**
 * Checks that a record identifier is accepted only in the one form it is
 * allowed to take.
 *
 * @internal
 */
#[CoversClass(AggregateId::class)]
#[CoversMethod(AggregateId::class, '__construct')]
#[CoversMethod(AggregateId::class, '__toString')]
#[CoversMethod(AggregateId::class, 'toNative')]
#[CoversMethod(AggregateId::class, 'equals')]
#[CoversMethod(AggregateId::class, 'fromString')]
#[UsesClass(ExampleAggregateId::class)]
final class AggregateIdTest extends TestCase
{
	#[Test]
	public function testCreateValidAggregateId(): void
	{
		self::assertInstanceOf(
			AggregateId::class,
			$this->createConcreteAggregateId('01ARZ3NDEKTSV4RRFFQ69G5FAV')
		);
	}

	#[Test]
	public function testInvalidAggregateIdThrowsException(): void
	{
		$this->expectException(InvalidArgumentException::class);
		$this->createConcreteAggregateId('invalid-id-format');
	}

	#[Test]
	public function testInvalidFirstCharacterThrowsException(): void
	{
		$this->expectException(InvalidArgumentException::class);
		$this->createConcreteAggregateId('81ARZ3NDEKTSV4RRFFQ69G5FAV');
	}

	#[Test]
	public function testToStringConversion(): void
	{
		$value       = '01ARZ3NDEKTSV4RRFFQ69G5FAV';
		$aggregateId = $this->createConcreteAggregateId($value);

		self::assertSame($value, (string) $aggregateId);
	}

	#[Test]
	public function testToNativeMethod(): void
	{
		$value       = '01ARZ3NDEKTSV4RRFFQ69G5FAV';
		$aggregateId = $this->createConcreteAggregateId($value);

		self::assertSame($value, $aggregateId->toNative());
	}

	#[Test]
	public function testEqualsWithEqualIds(): void
	{
		$value        = '01ARZ3NDEKTSV4RRFFQ69G5FAV';
		$aggregateId1 = $this->createConcreteAggregateId($value);
		$aggregateId2 = $this->createConcreteAggregateId($value);

		self::assertTrue($aggregateId1->equals($aggregateId2));
	}

	#[Test]
	public function testEqualsWithDifferentIds(): void
	{
		$aggregateId1 = $this->createConcreteAggregateId('01ARZ3NDEKTSV4RRFFQ69G5FAV');
		$aggregateId2 = $this->createConcreteAggregateId('01ARZ3NDEKTSV4RRFFQ69G5FAW');

		self::assertFalse($aggregateId1->equals($aggregateId2));
	}

	#[Test]
	public function testFromStringFactoryMethod(): void
	{
		$value       = '01ARZ3NDEKTSV4RRFFQ69G5FAV';
		$aggregateId = $this->createConcreteAggregateIdFromString($value);

		self::assertSame($value, $aggregateId->toNative());
	}

	#[Test]
	public function testFromStringConvertsToUppercase(): void
	{
		$lowercaseValue = '01arz3ndektsv4rrffq69g5fav';
		$expectedValue  = '01ARZ3NDEKTSV4RRFFQ69G5FAV';
		$aggregateId    = $this->createConcreteAggregateIdFromString($lowercaseValue);

		self::assertSame($expectedValue, $aggregateId->toNative());
	}

	#[Test]
	public function testFromStringWithMixedCaseConvertsToUppercase(): void
	{
		$mixedCaseValue = '01ArZ3nDeKtSv4RrFfQ69g5FaV';
		$expectedValue  = '01ARZ3NDEKTSV4RRFFQ69G5FAV';
		$aggregateId    = $this->createConcreteAggregateIdFromString($mixedCaseValue);

		self::assertSame($expectedValue, $aggregateId->toNative());
	}

	/**
	 * Builds the kind of identifier the tests use, so that one can be made
	 * from a string.
	 */
	private function createConcreteAggregateId(string $value): AggregateId
	{
		return new ExampleAggregateId($value);
	}

	/**
	 * Builds the kind of identifier the tests use through its string form.
	 */
	private function createConcreteAggregateIdFromString(string $value): AggregateId
	{
		return ExampleAggregateId::fromString($value);
	}
}
