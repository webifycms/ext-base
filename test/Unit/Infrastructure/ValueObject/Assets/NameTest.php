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
use Webify\Base\Infrastructure\Exception\InvalidAssetNameException;
use Webify\Base\Infrastructure\ValueObject\Assets\{Name, Owner};

/**
 * AssetNameTest tests the functionality of the Name value object.
 *
 * @internal
 */
#[CoversClass(Name::class)]
#[UsesClass(Owner::class)]
#[UsesClass(InvalidAssetNameException::class)]
final class NameTest extends TestCase
{
	/**
	 * Test that a plain path parses unpinned, ready to resolve against the
	 * asset ladder.
	 */
	#[Test]
	public function testAPlainPathIsUnpinned(): void
	{
		$name = Name::fromString('css/app.css');

		self::assertNull($name->pinnedOwner());
		self::assertSame('css/app.css', $name->path());
	}

	/**
	 * Test that the first colon pins the name to the owner it names.
	 */
	#[Test]
	public function testAColonPinsTheOwner(): void
	{
		$name  = Name::fromString('canvas:css/app.css');
		$owner = $name->pinnedOwner();

		self::assertNotNull($owner);
		self::assertSame('canvas', $owner->toNative());
		self::assertSame('css/app.css', $name->path());
	}

	/**
	 * Test that only the first colon separates the pin, so the path part
	 * cannot smuggle in a second owner.
	 */
	#[Test]
	public function testOnlyTheFirstColonSeparatesThePin(): void
	{
		$name  = Name::fromString('canvas:css/app.css:extra');
		$owner = $name->pinnedOwner();

		self::assertNotNull($owner);
		self::assertSame('canvas', $owner->toNative());
		self::assertSame('css/app.css:extra', $name->path());
	}

	/**
	 * Test that a leading slash is stripped as noise — `'/css/app.css'` and
	 * `'css/app.css'` are the same asset.
	 */
	#[Test]
	public function testALeadingSlashIsStripped(): void
	{
		self::assertSame('css/app.css', Name::fromString('/css/app.css')->path());
		self::assertSame('css/app.css', Name::fromString('canvas:/css/app.css')->path());
	}

	/**
	 * Test that toNative returns the name exactly as written.
	 */
	#[Test]
	public function testToNativeReturnsTheRawInput(): void
	{
		self::assertSame('/css/app.css', Name::fromString('/css/app.css')->toNative());
		self::assertSame('canvas:/css/app.css', Name::fromString('canvas:/css/app.css')->toNative());
	}

	/**
	 * Test that malformed names are refused with the exception factory that
	 * names the exact problem.
	 */
	#[Test]
	#[DataProvider('malformedNameProvider')]
	public function testMalformedNamesAreRefused(
		string $name,
		string $expectedKey
	): void {
		try {
			Name::fromString($name);
			self::fail(sprintf('Expected "%s" to be refused.', $name));
		} catch (InvalidAssetNameException $exception) {
			self::assertSame($expectedKey, $exception->translation->key);
		}
	}

	/**
	 * Malformed names, each mapped to the translation key of the factory that
	 * must refuse it.
	 *
	 * @return array<string, array{string, string}>
	 */
	public static function malformedNameProvider(): array
	{
		return [
			'empty name'       => ['', 'empty_name'],
			'colon first'      => [':css/app.css', 'empty_owner'],
			'owner only'       => ['canvas:', 'missing_path'],
			'slash only'       => ['/', 'missing_path'],
			'dot dot segment'  => ['../secret', 'path_not_relative'],
			'dot dot prefixed' => ['../x', 'path_not_relative'],
			'dot dot nested'   => ['a/../b', 'path_not_relative'],
			'dot dot trailing' => ['a/..', 'path_not_relative'],
			'backslash'        => ['a\b', 'path_not_relative'],
			'nul'              => ["a\0b", 'path_not_relative'],
			'invalid pin id'   => ['a b:css/app.css', 'invalid_owner_id'],
		];
	}
}
