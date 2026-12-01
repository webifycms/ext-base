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
use Webify\Base\Domain\Exception\SecureTokenGenerationFailedException;
use Webify\Base\Domain\ValueObject\SecureToken;
use Webify\Base\Test\Unit\Domain\ValueObject\Example\ExampleSecureToken;

/**
 * Checks that a secret string is accepted only when it is long enough to be
 * safe to hand out.
 *
 * @internal
 */
#[CoversClass(SecureToken::class)]
#[CoversMethod(SecureToken::class, 'fromString')]
#[CoversMethod(SecureToken::class, 'generate')]
#[CoversMethod(SecureToken::class, 'toNative')]
#[CoversMethod(SecureToken::class, 'equals')]
#[CoversMethod(SecureToken::class, '__toString')]
#[UsesClass(ExampleSecureToken::class)]
#[UsesClass(SecureTokenGenerationFailedException::class)]
final class SecureTokenTest extends TestCase
{
	#[Test]
	public function testCreateValidSecureToken(): void
	{
		self::assertInstanceOf(
			SecureToken::class,
			$this->createConcreteSecureToken(
				'0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef'
			)
		);
	}

	#[Test]
	public function testInvalidShortTokenThrowsException(): void
	{
		$this->expectException(InvalidArgumentException::class);
		$this->createConcreteSecureToken('too-short');
	}

	#[Test]
	public function testGenerateProducesLongEnoughToken(): void
	{
		$token = ExampleSecureToken::generate();

		self::assertGreaterThanOrEqual(64, strlen($token->toNative()));
	}

	#[Test]
	public function testGeneratedTokenIsHex(): void
	{
		$token = ExampleSecureToken::generate();

		self::assertMatchesRegularExpression('/^[a-f0-9]+$/', $token->toNative());
	}

	#[Test]
	public function testGenerateProducesUniqueTokens(): void
	{
		$token1 = ExampleSecureToken::generate();
		$token2 = ExampleSecureToken::generate();

		self::assertNotSame($token1->toNative(), $token2->toNative());
	}

	#[Test]
	public function testFromStringFactoryMethod(): void
	{
		$value = '0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef';
		$token = $this->createConcreteSecureTokenFromString($value);

		self::assertSame($value, $token->toNative());
	}

	#[Test]
	public function testToStringConversion(): void
	{
		$value = '0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef';
		$token = $this->createConcreteSecureToken($value);

		self::assertSame($value, (string) $token);
	}

	#[Test]
	public function testToNativeMethod(): void
	{
		$value = '0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef';
		$token = $this->createConcreteSecureToken($value);

		self::assertSame($value, $token->toNative());
	}

	#[Test]
	public function testEqualsWithSameValues(): void
	{
		$value  = '0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef';
		$token1 = $this->createConcreteSecureToken($value);
		$token2 = $this->createConcreteSecureToken($value);

		self::assertTrue($token1->equals($token2));
	}

	#[Test]
	public function testEqualsWithDifferentValues(): void
	{
		$token1 = $this->createConcreteSecureToken(
			'0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef'
		);
		$token2 = $this->createConcreteSecureToken(
			'0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdee'
		);

		self::assertFalse($token1->equals($token2));
	}

	#[Test]
	public function testFromStringReturnsCorrectType(): void
	{
		$token = ExampleSecureToken::fromString(
			'0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef'
		);

		self::assertInstanceOf(ExampleSecureToken::class, $token);
	}

	#[Test]
	public function testGenerateReturnsCorrectType(): void
	{
		$token = ExampleSecureToken::generate();

		self::assertInstanceOf(ExampleSecureToken::class, $token);
	}

	/**
	 * Builds the kind of secret string the tests use, so that one can be made
	 * from a string.
	 */
	private function createConcreteSecureToken(string $value): ExampleSecureToken
	{
		return new ExampleSecureToken($value);
	}

	/**
	 * Builds the kind of secret string the tests use through its string form.
	 */
	private function createConcreteSecureTokenFromString(string $value): ExampleSecureToken
	{
		return ExampleSecureToken::fromString($value);
	}
}
