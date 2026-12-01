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

use Faker\{Factory, Generator};
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\{CoversClass, CoversMethod, Test};
use PHPUnit\Framework\TestCase;
use Webify\Base\Domain\ValueObject\Email;
use Webify\Base\Test\Unit\Domain\ValueObject\Example\ExampleEmail;

/**
 * Checks that an email address is accepted only when it is one that could
 * really be used.
 *
 * @internal
 */
#[CoversClass(Email::class)]
#[CoversMethod(Email::class, 'fromString')]
#[CoversMethod(Email::class, 'toNative')]
final class EmailTest extends TestCase
{
	/**
	 * Makes up email addresses that look like the real thing.
	 */
	private Generator $faker;

	/**
	 * {@inheritDoc}
	 */
	protected function setUp(): void
	{
		$this->faker = Factory::create();
	}

	#[Test]
	public function testFromStringCreatesInstance(): void
	{
		$email = ExampleEmail::fromString($this->faker->email());

		self::assertInstanceOf(ExampleEmail::class, $email);
	}

	#[Test]
	public function testFromStringConvertsToLowercase(): void
	{
		$email = ExampleEmail::fromString('TEST@EXAMPLE.COM');

		self::assertSame('test@example.com', $email->toNative());
	}

	#[Test]
	public function testFromStringTrimsWhitespace(): void
	{
		$email = ExampleEmail::fromString('  test@example.com  ');

		self::assertSame('test@example.com', $email->toNative());
	}

	#[Test]
	public function testToNativeReturnsEmailString(): void
	{
		$email = ExampleEmail::fromString($emailString = $this->faker->email());

		self::assertSame($emailString, $email->toNative());
	}

	#[Test]
	public function testToStringMagicMethod(): void
	{
		$email = ExampleEmail::fromString($emailString = $this->faker->email());

		self::assertSame($emailString, (string) $email);
	}

	#[Test]
	public function testValidEmailWithCommonDomain(): void
	{
		$email = ExampleEmail::fromString($emailString = $this->faker->email());

		self::assertSame($emailString, $email->toNative());
	}

	#[Test]
	public function testValidEmailWithSubdomain(): void
	{
		$email = ExampleEmail::fromString('user@mail.example.com');

		self::assertSame('user@mail.example.com', $email->toNative());
	}

	#[Test]
	public function testValidEmailWithPlusAddressing(): void
	{
		$email = ExampleEmail::fromString('user+tag@example.com');

		self::assertSame('user+tag@example.com', $email->toNative());
	}

	#[Test]
	public function testValidEmailWithDotInLocalPart(): void
	{
		$email = ExampleEmail::fromString('first.last@example.com');

		self::assertSame('first.last@example.com', $email->toNative());
	}

	#[Test]
	public function testFromStringThrowsForEmptyValue(): void
	{
		$this->expectException(InvalidArgumentException::class);

		ExampleEmail::fromString('');
	}

	#[Test]
	public function testFromStringThrowsForWhitespaceOnly(): void
	{
		$this->expectException(InvalidArgumentException::class);

		ExampleEmail::fromString('   ');
	}

	#[Test]
	public function testFromStringThrowsForInvalidEmailFormat(): void
	{
		$this->expectException(InvalidArgumentException::class);

		ExampleEmail::fromString('not-an-email');
	}

	#[Test]
	public function testFromStringThrowsForMissingAtSymbol(): void
	{
		$this->expectException(InvalidArgumentException::class);

		ExampleEmail::fromString('example.com');
	}

	#[Test]
	public function testFromStringThrowsForMissingLocalPart(): void
	{
		$this->expectException(InvalidArgumentException::class);

		ExampleEmail::fromString('@example.com');
	}

	#[Test]
	public function testFromStringThrowsForMissingDomain(): void
	{
		$this->expectException(InvalidArgumentException::class);

		ExampleEmail::fromString('test@');
	}

	#[Test]
	public function testFromStringThrowsForEmailExceedingMaxLength(): void
	{
		$this->expectException(InvalidArgumentException::class);

		$longLocalPart = str_repeat('a', 250);
		ExampleEmail::fromString($longLocalPart . '@example.com');
	}

	#[Test]
	public function testBlockedDomainTempmail(): void
	{
		$this->expectException(InvalidArgumentException::class);
		$this->expectExceptionMessageIsOrContains('Disposable email addresses are not allowed.');

		ExampleEmail::fromString('test@tempmail.com');
	}

	#[Test]
	public function testBlockedDomainMailinator(): void
	{
		$this->expectException(InvalidArgumentException::class);
		$this->expectExceptionMessageIsOrContains('Disposable email addresses are not allowed.');

		ExampleEmail::fromString('test@mailinator.com');
	}

	#[Test]
	public function testBlockedDomainGuerrillamail(): void
	{
		$this->expectException(InvalidArgumentException::class);
		$this->expectExceptionMessageIsOrContains('Disposable email addresses are not allowed.');

		ExampleEmail::fromString('test@guerrillamail.com');
	}

	#[Test]
	public function testEmailValueObjectEquality(): void
	{
		$emailString = $this->faker->email();
		$email1      = ExampleEmail::fromString($emailString);
		$email2      = ExampleEmail::fromString($emailString);

		self::assertSame($email1->toNative(), $email2->toNative());
	}
}
