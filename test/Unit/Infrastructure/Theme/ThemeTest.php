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

namespace Webify\Base\Test\Unit\Infrastructure\Theme;

use PHPUnit\Framework\Attributes\{CoversClass, CoversMethod, Test, UsesClass};
use PHPUnit\Framework\TestCase;
use Webify\Base\Domain\ValueObject\{Hash, TemplatePath};
use Webify\Base\Infrastructure\Exception\ThemeException;
use Webify\Base\Infrastructure\Service\{ThemeAssetsProvider, ThemeConfig};
use Webify\Base\Infrastructure\Theme\Theme;
use Webify\Base\Test\Unit\Infrastructure\Theme\Example\Active\ExampleActiveServiceProvider;

use function is_dir;
use function mkdir;
use function rmdir;
use function scandir;
use function sys_get_temp_dir;
use function uniqid;
use function unlink;

/**
 * ThemeTest tests the functionality of the Theme class.
 *
 * @internal
 */
#[CoversClass(Theme::class)]
#[CoversMethod(Theme::class, 'getId')]
#[CoversMethod(Theme::class, 'getName')]
#[CoversMethod(Theme::class, 'getVersion')]
#[CoversMethod(Theme::class, 'getConfig')]
#[CoversMethod(Theme::class, 'getRootPath')]
#[CoversMethod(Theme::class, 'getTemplatePath')]
#[CoversMethod(Theme::class, 'getLayout')]
#[CoversMethod(Theme::class, 'getProvider')]
#[CoversMethod(Theme::class, 'getAssetsProvider')]
#[UsesClass(ThemeConfig::class)]
#[UsesClass(ThemeAssetsProvider::class)]
#[UsesClass(ThemeException::class)]
#[UsesClass(TemplatePath::class)]
#[UsesClass(Hash::class)]
#[UsesClass(ExampleActiveServiceProvider::class)]
final class ThemeTest extends TestCase
{
	/**
	 * Temporary directory hosting the theme root.
	 */
	private string $tempDir;

	/**
	 * The theme root path.
	 */
	private string $rootPath;

	/**
	 * The theme under test.
	 */
	private Theme $theme;

	/**
	 * {@inheritdoc}
	 */
	protected function setUp(): void
	{
		$this->tempDir  = sys_get_temp_dir() . '/webify_theme_' . uniqid('', true);
		$this->rootPath = $this->tempDir . '/theme';

		mkdir($this->rootPath, 0o755, true);

		$this->theme = new Theme(
			new ThemeConfig([
				'id'      => 'mytheme',
				'name'    => 'My Theme',
				'version' => '1.2.3',
				'layout'  => 'main',
			]),
			$this->rootPath
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function tearDown(): void
	{
		$this->removeDirectory($this->tempDir);
	}

	/**
	 * Test that the theme identity is exposed.
	 */
	#[Test]
	public function testGetIdNameAndVersion(): void
	{
		self::assertSame('mytheme', $this->theme->getId());
		self::assertSame('My Theme', $this->theme->getName());
		self::assertSame('1.2.3', $this->theme->getVersion());
	}

	/**
	 * Test that a missing name defaults to the theme id.
	 */
	#[Test]
	public function testGetNameDefaultsToId(): void
	{
		$theme = $this->createTheme(['id' => 'mytheme']);

		self::assertSame('mytheme', $theme->getName());
	}

	/**
	 * Test that a missing version defaults to 0.0.0.
	 */
	#[Test]
	public function testGetVersionDefaultsToZeroZeroZero(): void
	{
		$theme = $this->createTheme(['id' => 'mytheme']);

		self::assertSame('0.0.0', $theme->getVersion());
	}

	/**
	 * Test that the config view exposes the raw manifest data.
	 */
	#[Test]
	public function testGetConfig(): void
	{
		$config = $this->theme->getConfig();

		self::assertInstanceOf(ThemeConfig::class, $config);
		self::assertSame('My Theme', $config->get('name'));
	}

	/**
	 * Test that the template path points at the templates directory under the root.
	 */
	#[Test]
	public function testGetTemplatePath(): void
	{
		self::assertSame($this->rootPath . '/templates', $this->theme->getTemplatePath()->toNative());
	}

	/**
	 * Test that the layout is read from the manifest.
	 */
	#[Test]
	public function testGetLayoutReadsTheManifest(): void
	{
		self::assertSame('main', $this->theme->getLayout());
	}

	/**
	 * Test that a theme without a declared layout returns null.
	 */
	#[Test]
	public function testGetLayoutIsNullWhenNotDeclared(): void
	{
		$theme = $this->createTheme(['id' => 'mytheme']);

		self::assertNull($theme->getLayout());
	}

	/**
	 * Test that a non-string layout value is ignored.
	 */
	#[Test]
	public function testGetLayoutIgnoresNonStringValues(): void
	{
		$theme = $this->createTheme(['id' => 'mytheme', 'layout' => 123]);

		self::assertNull($theme->getLayout());
	}

	/**
	 * Test that a theme without a declared `serviceProvider` has none.
	 */
	#[Test]
	public function testGetProviderIsNull(): void
	{
		self::assertNull($this->theme->getProvider());
	}

	/**
	 * Test that the provider declared in the manifest is built and registered.
	 */
	#[Test]
	public function testGetProviderBuildsDeclaredProvider(): void
	{
		$theme = $this->createTheme([
			'id'              => 'mytheme',
			'serviceProvider' => ExampleActiveServiceProvider::class,
		]);

		$provider = $theme->getProvider();

		self::assertInstanceOf(ExampleActiveServiceProvider::class, $provider);
		self::assertSame(['active.definition' => 'active-value'], $provider->getDefinitions());
	}

	/**
	 * Test that a theme declaring a provider that does not implement the
	 * provider contract cannot even be built — it fails loudly instead of
	 * degrading into a providerless theme.
	 */
	#[Test]
	public function testDeclaringANonProviderClassThrows(): void
	{
		$this->expectException(ThemeException::class);
		$this->expectExceptionMessageIsOrContains('must implement');

		$this->createTheme([
			'id'              => 'mytheme',
			'serviceProvider' => ThemeConfig::class,
		]);
	}

	/**
	 * Test that a theme declaring a provider class that does not exist cannot
	 * be built.
	 */
	#[Test]
	public function testDeclaringAnUnknownProviderClassThrows(): void
	{
		$this->expectException(ThemeException::class);
		$this->expectExceptionMessageIsOrContains('must implement');

		$this->createTheme([
			'id'              => 'mytheme',
			'serviceProvider' => 'Webify\Base\Test\No\Such\Provider',
		]);
	}

	/**
	 * Test that both contributed services are the same instance on every
	 * call — a pipeline identifies its own assets provider by object
	 * identity, so rebuilding it per call would make it unrecognizable.
	 */
	#[Test]
	public function testContributedServiceIdentitiesAreStable(): void
	{
		$theme = $this->createTheme([
			'id'              => 'mytheme',
			'serviceProvider' => ExampleActiveServiceProvider::class,
			'vite'            => ['devServerUrl' => 'http://localhost:5173'],
		]);

		self::assertSame($theme->getProvider(), $theme->getProvider());
		self::assertSame($theme->getAssetsProvider(), $theme->getAssetsProvider());
	}

	/**
	 * Test that no assets provider is returned when the manifest declares no
	 * `vite` section — even when a dist directory happens to exist.
	 */
	#[Test]
	public function testGetAssetsProviderIsNullWithoutViteSection(): void
	{
		mkdir($this->rootPath . '/dist', 0o755, true);

		self::assertNull($this->theme->getAssetsProvider());
	}

	/**
	 * Test that an assets provider is built whenever the manifest declares a
	 * `vite` section — with no dist existence check, so a theme that declares
	 * assets but was never built fails loudly at resolution time.
	 */
	#[Test]
	public function testGetAssetsProviderWhenViteSectionDeclared(): void
	{
		$theme = $this->createTheme([
			'id'    => 'mytheme',
			'vite'  => ['devServerUrl' => 'http://localhost:5173'],
		]);

		self::assertInstanceOf(ThemeAssetsProvider::class, $theme->getAssetsProvider());
	}

	/**
	 * Creates a theme from the given manifest data.
	 *
	 * @param array<string, mixed> $data the theme manifest data
	 */
	private function createTheme(array $data): Theme
	{
		return new Theme(new ThemeConfig($data), $this->rootPath);
	}

	/**
	 * Recursively remove a directory and its contents.
	 */
	private function removeDirectory(string $path): void
	{
		if (!is_dir($path)) {
			return;
		}

		$scandir = scandir($path);
		$items   = array_diff(false === $scandir ? [] : $scandir, ['.', '..']);

		foreach ($items as $item) {
			$itemPath = $path . '/' . $item;

			if (is_dir($itemPath)) {
				$this->removeDirectory($itemPath);
			} else {
				unlink($itemPath);
			}
		}

		rmdir($path);
	}
}
