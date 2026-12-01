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

namespace Webify\Base\Test\Unit\Infrastructure\ValueObject\Assets;

use PHPUnit\Framework\Attributes\{CoversClass, DataProvider, Test, UsesClass};
use PHPUnit\Framework\TestCase;
use Webify\Base\Domain\ValueObject\Hash;
use Webify\Base\Infrastructure\Exception\InvalidAssetNameException;
use Webify\Base\Infrastructure\ValueObject\Assets\Owner;

/**
 * AssetOwnerTest tests the functionality of the Owner value object.
 *
 * @internal
 */
#[CoversClass(Owner::class)]
#[UsesClass(Hash::class)]
#[UsesClass(InvalidAssetNameException::class)]
final class OwnerTest extends TestCase
{
	/**
	 * Test that slug-shaped ids are accepted: the application, a theme and an
	 * extension id as they appear in configuration.
	 */
	#[Test]
	#[DataProvider('validIdProvider')]
	public function testValidIdsAreAccepted(string $id): void
	{
		$owner = Owner::fromString($id);

		self::assertSame($id, $owner->toNative());
		self::assertSame($id, (string) $owner);
	}

	/**
	 * Valid owner ids: letters, digits, dots, underscores and hyphens.
	 *
	 * @return array<string, array{string}>
	 */
	public static function validIdProvider(): array
	{
		return [
			'app'            => ['app'],
			'canvas'         => ['canvas'],
			'ext-admin'      => ['ext-admin'],
			'vendor.name_01' => ['vendor.name_01'],
			'9lives'         => ['9lives'],
		];
	}

	/**
	 * Test that ids outside the charset are refused with the specific
	 * owner-id exception rather than silently mangled.
	 */
	#[Test]
	#[DataProvider('invalidIdProvider')]
	public function testInvalidIdsAreRefused(string $id): void
	{
		$this->expectException(InvalidAssetNameException::class);
		$this->expectExceptionMessageMatches('/Asset owner id/');

		Owner::fromString($id);
	}

	/**
	 * Ids no owner may carry: empty, whitespace, the pin separator, path
	 * separators and NUL.
	 *
	 * @return array<string, array{string}>
	 */
	public static function invalidIdProvider(): array
	{
		return [
			'empty'      => [''],
			'space'      => ['a b'],
			'colon'      => ['a:b'],
			'slash'      => ['a/b'],
			'backslash'  => ['a\b'],
			'nul'        => ["a\0b"],
			'unicode'    => ['café'],
		];
	}

	/**
	 * Test that the published directory is the identity hash of the id alone:
	 * crc32, six hex chars, in exactly one place.
	 */
	#[Test]
	public function testDirectoryIsTheIdentityHashOfTheId(): void
	{
		$owner = Owner::fromString('canvas');

		self::assertSame(Hash::identity('canvas')->toNative(), $owner->directory());
		self::assertMatchesRegularExpression('/^[0-9a-f]{6}$/', $owner->directory());
	}

	/**
	 * Test that the directory is deterministic and stable across instances.
	 */
	#[Test]
	public function testDirectoryIsDeterministic(): void
	{
		self::assertSame(
			Owner::fromString('canvas')->directory(),
			Owner::fromString('canvas')->directory()
		);
	}

	/**
	 * Test that the directory depends on the id alone — two owners with the
	 * same id share a directory, whatever else distinguishes them.
	 */
	#[Test]
	public function testDirectoryDependsOnTheIdAlone(): void
	{
		self::assertSame(
			Owner::fromString('app')->directory(),
			Owner::fromString('app')->directory()
		);
		self::assertNotSame(
			Owner::fromString('app')->directory(),
			Owner::fromString('canvas')->directory()
		);
	}

	/**
	 * Test that equality compares the id.
	 */
	#[Test]
	public function testEqualsComparesTheId(): void
	{
		self::assertTrue(Owner::fromString('canvas')->equals(Owner::fromString('canvas')));
		self::assertFalse(Owner::fromString('canvas')->equals(Owner::fromString('app')));
	}
}
