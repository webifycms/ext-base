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

namespace Webify\Base\Test\Unit\Infrastructure\Service\Assets;

use PHPUnit\Framework\Attributes\{CoversClass, Test};
use PHPUnit\Framework\TestCase;
use Webify\Base\Application\Assets\ProviderQueryInterface;
use Webify\Base\Infrastructure\Contract\Assets\OwnerRegistryInterface;
use Webify\Base\Infrastructure\Contract\Extension\{ExtensionInterface, ExtensionRegistryInterface};
use Webify\Base\Infrastructure\Contract\Provider\AssetsInterface;
use Webify\Base\Infrastructure\Contract\Theme\{ResolverInterface, ThemeInterface};
use Webify\Base\Infrastructure\Exception\AssetProviderNotFoundException;
use Webify\Base\Infrastructure\Provider\AssetsDirectory;
use Webify\Base\Infrastructure\Service\Assets\OwnerRegistry;

use function is_dir;
use function mkdir;
use function rmdir;
use function sys_get_temp_dir;
use function uniqid;

/**
 * OwnerRegistryTest tests the functionality of the OwnerRegistry service.
 *
 * @internal
 */
#[CoversClass(OwnerRegistry::class)]
final class OwnerRegistryTest extends TestCase
{
	/**
	 * Test that the registry implements the owner-registry contract.
	 */
	#[Test]
	public function testImplementsOwnerRegistryInterface(): void
	{
		$registry = $this->createRegistry(
			self::createStub(ResolverInterface::class),
			self::createStub(ExtensionRegistryInterface::class)
		);

		self::assertInstanceOf(OwnerRegistryInterface::class, $registry);
		self::assertInstanceOf(ProviderQueryInterface::class, $registry);
	}

	/**
	 * Test that the ladder runs application → active theme → default theme →
	 * extensions, the view override order.
	 */
	#[Test]
	public function testLadderRunsInResolutionOrder(): void
	{
		$app      = $this->createProvider('app');
		$active   = $this->createProvider('canvas');
		$fallback = $this->createProvider('canvas-default');
		$ext      = $this->createProvider('ext-admin');
		$registry = $this->createRegistry(
			$this->createThemeResolver([$this->createTheme($active), $this->createTheme($fallback)]),
			$this->createExtensionRegistry([$this->createExtension($ext)])
		);

		$registry->setApplicationProvider($app);

		self::assertSame([$app, $active, $fallback, $ext], $registry->ladder());
		self::assertSame($registry->ladder(), $registry->all());
	}

	/**
	 * Test that sources without an assets provider are skipped: an owner is
	 * dropped only when it has nothing to publish.
	 */
	#[Test]
	public function testSourcesWithoutAProviderAreSkipped(): void
	{
		$app      = $this->createProvider('app');
		$active   = $this->createProvider('canvas');
		$ext      = $this->createProvider('ext-admin');
		$registry = $this->createRegistry(
			$this->createThemeResolver([
				$this->createTheme($active),
				$this->createTheme(null),
			]),
			$this->createExtensionRegistry([
				$this->createExtension(null),
				$this->createExtension($ext),
			])
		);

		$registry->setApplicationProvider($app);

		self::assertSame([$app, $active, $ext], $registry->ladder());
	}

	/**
	 * Test that when the resolver reports one theme (active and default are
	 * the same), its provider appears exactly once — deduplication is the
	 * resolver's contract and the registry repeats what it is told.
	 */
	#[Test]
	public function testASingleThemeAppearsOnceOnTheLadder(): void
	{
		$theme    = $this->createProvider('canvas');
		$registry = $this->createRegistry(
			$this->createThemeResolver([$this->createTheme($theme)]),
			$this->createExtensionRegistry([])
		);

		$registry->setApplicationProvider($this->createProvider('app'));

		self::assertSame([$theme], array_slice($registry->ladder(), 1));
	}

	/**
	 * Test that byId returns the first ladder owner carrying the id, so a
	 * collision resolves by priority exactly like the ladder itself.
	 */
	#[Test]
	public function testByIdReturnsTheFirstOwnerWithTheId(): void
	{
		$app      = $this->createProvider('shared');
		$ext      = $this->createProvider('shared');
		$registry = $this->createRegistry(
			$this->createThemeResolver([]),
			$this->createExtensionRegistry([$this->createExtension($ext)])
		);

		$registry->setApplicationProvider($app);

		self::assertSame($app, $registry->byId('shared'));
	}

	/**
	 * Test that an extension shipping no provider but holding a conventional
	 * `assets` directory is on the ladder with a directory-backed provider —
	 * shipping assets needs no PHP.
	 */
	#[Test]
	public function testExtensionWithAConventionalAssetsDirectoryIsOnTheLadder(): void
	{
		$root = sys_get_temp_dir() . '/webify_ext_' . uniqid('', true);

		mkdir($root . '/assets', 0o755, true);

		try {
			$registry = $this->createRegistry(
				$this->createThemeResolver([]),
				$this->createExtensionRegistry([$this->createExtension(null, $root)])
			);

			$registry->setApplicationProvider($this->createProvider('app'));

			$ladder = $registry->ladder();
			$owner  = $ladder[1] ?? null;

			self::assertInstanceOf(AssetsDirectory::class, $owner);
			self::assertSame('ext-admin', $owner->getId());
			self::assertSame($root . '/assets', $owner->getDirectory());
		} finally {
			rmdir($root . '/assets');
			rmdir($root);
		}
	}

	/**
	 * Test that an extension with neither a provider nor an `assets`
	 * directory is absent from the ladder: the publisher never sees a source
	 * it cannot copy.
	 */
	#[Test]
	public function testExtensionWithoutProviderOrAssetsDirectoryIsSkipped(): void
	{
		$root = sys_get_temp_dir() . '/webify_ext_' . uniqid('', true);

		mkdir($root, 0o755, true);

		try {
			$registry = $this->createRegistry(
				$this->createThemeResolver([]),
				$this->createExtensionRegistry([$this->createExtension(null, $root)])
			);

			$registry->setApplicationProvider($this->createProvider('app'));

			self::assertCount(1, $registry->ladder());
		} finally {
			self::assertTrue(is_dir($root));
			rmdir($root);
		}
	}

	/**
	 * Test that an unknown id is a null, not an error — the caller decides
	 * what an unknown pinned owner means.
	 */
	#[Test]
	public function testByIdReturnsNullForAnUnknownId(): void
	{
		$registry = $this->createRegistry(
			$this->createThemeResolver([]),
			$this->createExtensionRegistry([])
		);

		$registry->setApplicationProvider($this->createProvider('app'));

		self::assertNull($registry->byId('ghost'));
	}

	/**
	 * Test that the ladder is built once and memoized: repeated ladder() and
	 * byId() calls touch the theme resolver and the extension registry no
	 * further.
	 */
	#[Test]
	public function testLadderIsMemoized(): void
	{
		$themeResolver = $this->createMock(ResolverInterface::class);

		$themeResolver->expects(self::once())
			->method('themes')
			->willReturn([$this->createTheme($this->createProvider('canvas'))])
		;

		$extensionRegistry = $this->createMock(ExtensionRegistryInterface::class);

		$extensionRegistry->expects(self::once())
			->method('all')
			->willReturn([$this->createExtension($this->createProvider('ext-admin'))])
		;

		$registry = $this->createRegistry($themeResolver, $extensionRegistry);

		$registry->setApplicationProvider($this->createProvider('app'));
		$registry->ladder();
		$registry->ladder();
		$registry->byId('canvas');
		$registry->byId('ext-admin');
	}

	/**
	 * Test that registering the application provider invalidates the
	 * memoized ladder and id map, so the new first rung is picked up.
	 */
	#[Test]
	public function testSetApplicationProviderInvalidatesTheLadder(): void
	{
		$old      = $this->createProvider('app');
		$new      = $this->createProvider('app');
		$registry = $this->createRegistry(
			$this->createThemeResolver([]),
			$this->createExtensionRegistry([])
		);

		$registry->setApplicationProvider($old);

		self::assertSame($old, $registry->ladder()[0]);
		self::assertSame($old, $registry->byId('app'));

		$registry->setApplicationProvider($new);

		self::assertSame($new, $registry->ladder()[0]);
		self::assertSame($new, $registry->byId('app'));
	}

	/**
	 * Test that resolving before the application provider was registered
	 * fails loudly: without the first rung there is no ladder at all.
	 */
	#[Test]
	public function testLadderBeforeRegistrationThrows(): void
	{
		$registry = $this->createRegistry(
			$this->createThemeResolver([]),
			$this->createExtensionRegistry([])
		);

		try {
			$registry->ladder();
			self::fail('Expected the missing application provider to be refused.');
		} catch (AssetProviderNotFoundException $exception) {
			self::assertSame('application_owner_missing', $exception->translation->key);
		}
	}

	/**
	 * A registry under test over the given collaborators.
	 */
	private function createRegistry(
		ResolverInterface $themeResolver,
		ExtensionRegistryInterface $extensionRegistry
	): OwnerRegistry {
		return new OwnerRegistry($themeResolver, $extensionRegistry);
	}

	/**
	 * A theme-resolver stub reporting the given themes in order.
	 *
	 * @param list<ThemeInterface> $themes
	 */
	private function createThemeResolver(array $themes): ResolverInterface
	{
		$resolver = self::createStub(ResolverInterface::class);

		$resolver->method('themes')->willReturn($themes);

		return $resolver;
	}

	/**
	 * An extension-registry stub reporting the given extensions in order.
	 *
	 * @param list<ExtensionInterface> $extensions
	 */
	private function createExtensionRegistry(array $extensions): ExtensionRegistryInterface
	{
		$registry = self::createStub(ExtensionRegistryInterface::class);

		$registry->method('all')->willReturn($extensions);

		return $registry;
	}

	/**
	 * A theme stub carrying the given assets' provider.
	 */
	private function createTheme(?AssetsInterface $provider): ThemeInterface
	{
		$theme = self::createStub(ThemeInterface::class);

		$theme->method('getAssetsProvider')->willReturn($provider);

		return $theme;
	}

	/**
	 * An extension stub carrying the given assets provider and root path.
	 *
	 * The root defaults to a path holding no `assets` directory, so the
	 * conventional provider stays out of the way unless a test asks for it.
	 */
	private function createExtension(
		?AssetsInterface $provider,
		?string $rootPath = null
	): ExtensionInterface {
		$extension = self::createStub(ExtensionInterface::class);

		$extension->method('getAssetsProvider')
			->willReturn($provider)
		;
		$extension->method('getRootPath')
			->willReturn($rootPath ?? sys_get_temp_dir() . '/webify_no_assets')
		;
		$extension->method('getId')
			->willReturn('ext-admin')
		;

		return $extension;
	}

	/**
	 * An assets-provider stub with the given id.
	 */
	private function createProvider(string $id): AssetsInterface
	{
		$provider = self::createStub(AssetsInterface::class);

		$provider->method('getId')->willReturn($id);

		return $provider;
	}
}
