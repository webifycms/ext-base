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

namespace Webify\Base\Test\Unit\Infrastructure\Provider;

use PHPUnit\Framework\Attributes\{CoversClass, CoversMethod, Test};
use PHPUnit\Framework\TestCase;
use Webify\Base\Infrastructure\Provider\AssetsDirectory;

/**
 * DirectoryProviderTest tests the conventional directory-backed assets provider.
 *
 * @internal
 */
#[CoversClass(AssetsDirectory::class)]
#[CoversMethod(AssetsDirectory::class, 'getId')]
#[CoversMethod(AssetsDirectory::class, 'getDirectory')]
final class AssetsDirectoryTest extends TestCase
{
	/**
	 * Test that the id is the owner id handed in, unmodified: it is both what
	 * an asset name pins against and the sole input to the published directory
	 * name.
	 */
	#[Test]
	public function testGetIdReturnsTheOwnerId(): void
	{
		$provider = new AssetsDirectory('webifycms-admin', '/srv/ext/assets');

		self::assertSame('webifycms-admin', $provider->getId());
	}

	/**
	 * Test that the directory is the absolute path handed in, unmodified — the
	 * kernel derives no subdirectory of its own, the caller names it.
	 */
	#[Test]
	public function testGetDirectoryReturnsTheGivenDirectory(): void
	{
		$provider = new AssetsDirectory('canvas', '/srv/themes/canvas/assets');

		self::assertSame('/srv/themes/canvas/assets', $provider->getDirectory());
	}

	/**
	 * Test that identity and directory are pure functions of the arguments:
	 * two instances over the same owner share one published directory.
	 */
	#[Test]
	public function testIdentityIsDeterministic(): void
	{
		$first  = new AssetsDirectory('app', '/srv/app/assets');
		$second = new AssetsDirectory('app', '/srv/app/assets');

		self::assertSame($first->getId(), $second->getId());
		self::assertSame($first->getDirectory(), $second->getDirectory());
	}
}
