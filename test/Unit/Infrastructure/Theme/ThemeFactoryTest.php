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
use Webify\Base\Infrastructure\Exception\ThemeException;
use Webify\Base\Infrastructure\Service\Config;
use Webify\Base\Infrastructure\Service\Theme\Config as ThemeConfig;
use Webify\Base\Infrastructure\Theme\{Theme, ThemeFactory, ThemeManifestValidator};

use function file_put_contents;
use function is_dir;
use function json_encode;
use function mkdir;
use function rmdir;
use function scandir;
use function sys_get_temp_dir;
use function uniqid;
use function unlink;

/**
 * ThemeFactoryTest tests the functionality of the ThemeFactory class.
 *
 * @internal
 */
#[CoversClass(ThemeFactory::class)]
#[CoversMethod(ThemeFactory::class, 'fromConfig')]
#[UsesClass(Theme::class)]
#[UsesClass(ThemeConfig::class)]
#[UsesClass(ThemeException::class)]
#[UsesClass(ThemeManifestValidator::class)]
#[UsesClass(Config::class)]
final class ThemeFactoryTest extends TestCase
{
	/**
	 * Temporary directory acting as the application base path.
	 */
	private string $tempDir;

	/**
	 * {@inheritdoc}
	 */
	protected function setUp(): void
	{
		$this->tempDir = sys_get_temp_dir() . '/webify_theme_factory_' . uniqid('', true);

		mkdir($this->tempDir, 0o755, true);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function tearDown(): void
	{
		$this->removeDirectory($this->tempDir);
	}

	/**
	 * Test that fromConfig resolves an existing theme directory path.
	 */
	#[Test]
	public function testFromConfigResolvesDirectoryPath(): void
	{
		$themeDir = $this->createTheme('mytheme');

		$theme = $this->createFactory()->fromConfig($themeDir);

		self::assertInstanceOf(Theme::class, $theme);
		self::assertSame('mytheme', $theme->getId());
		self::assertSame($themeDir, $theme->getRootPath());
	}

	/**
	 * Test that fromConfig resolves a theme id under the configured themes path.
	 */
	#[Test]
	public function testFromConfigResolvesThemeId(): void
	{
		$themeDir = $this->createTheme('mytheme');

		$theme = $this->createFactory()->fromConfig('mytheme');

		self::assertInstanceOf(Theme::class, $theme);
		self::assertSame('mytheme', $theme->getId());
		self::assertSame($themeDir, $theme->getRootPath());
	}

	/**
	 * Test that the id is matched from the manifest, not the directory name —
	 * a theme directory need not carry its id.
	 */
	#[Test]
	public function testFromConfigResolvesIdWhenDirectoryNameDiffers(): void
	{
		$themeDir = $this->createTheme('alpha', 'theme-alpha');

		$theme = $this->createFactory()->fromConfig('alpha');

		self::assertInstanceOf(Theme::class, $theme);
		self::assertSame('alpha', $theme->getId());
		self::assertSame($themeDir, $theme->getRootPath());
	}

	/**
	 * Test that an id no theme declares is rejected.
	 */
	#[Test]
	public function testFromConfigThrowsForUnknownId(): void
	{
		$this->expectException(ThemeException::class);
		$this->expectExceptionMessageIsOrContains('Theme nope not found');

		$this->createFactory()->fromConfig('nope');
	}

	/**
	 * Test that there is no class branch left: a fully qualified class name
	 * is simply an unknown id.
	 */
	#[Test]
	public function testFromConfigNeverInterpretsAValueAsAClassName(): void
	{
		$this->expectException(ThemeException::class);
		$this->expectExceptionMessageIsOrContains('Theme ' . self::class . ' not found');

		$this->createFactory()->fromConfig(self::class);
	}

	/**
	 * Test that a broken manifest in a theme nobody configured is skipped by
	 * the id index instead of breaking boot.
	 */
	#[Test]
	public function testFromConfigIgnoresBrokenUnconfiguredManifests(): void
	{
		$broken = $this->tempDir . '/themes/broken';

		mkdir($broken, 0o755, true);
		file_put_contents($broken . '/theme.json', '{not json');

		$themeDir = $this->createTheme('valid', 'theme-valid');

		$theme = $this->createFactory()->fromConfig('valid');

		self::assertSame($themeDir, $theme->getRootPath());
	}

	/**
	 * Test that fromConfig throws when the theme manifest is missing.
	 */
	#[Test]
	public function testFromConfigThrowsWhenManifestMissing(): void
	{
		$dir = $this->tempDir . '/themes/nomanifest';

		mkdir($dir, 0o755, true);

		$this->expectException(ThemeException::class);
		$this->expectExceptionMessageIsOrContains('Unable to read theme manifest from');

		$this->createFactory()->fromConfig($dir);
	}

	/**
	 * Test that fromConfig throws when the manifest lacks an id.
	 */
	#[Test]
	public function testFromConfigThrowsWhenManifestIdMissing(): void
	{
		$dir = $this->tempDir . '/themes/noid';

		mkdir($dir, 0o755, true);
		file_put_contents($dir . '/theme.json', (string) json_encode(['name' => 'No Id Theme']));

		$this->expectException(ThemeException::class);
		$this->expectExceptionMessageIsOrContains('Invalid manifest data from');

		$this->createFactory()->fromConfig($dir);
	}

	/**
	 * Test that fromConfig throws when the manifest lacks a name.
	 */
	#[Test]
	public function testFromConfigThrowsWhenManifestNameMissing(): void
	{
		$dir = $this->tempDir . '/themes/noname';

		mkdir($dir, 0o755, true);
		file_put_contents($dir . '/theme.json', (string) json_encode(['id' => 'noname']));

		$this->expectException(ThemeException::class);
		$this->expectExceptionMessageIsOrContains('Invalid manifest data from');

		$this->createFactory()->fromConfig($dir);
	}

	/**
	 * Test that fromConfig throws when the manifest declares a `serviceProvider`
	 * that is not a non-empty string.
	 */
	#[Test]
	public function testFromConfigThrowsWhenServiceProviderIsNotAString(): void
	{
		$dir = $this->tempDir . '/themes/badprovider';

		mkdir($dir, 0o755, true);
		file_put_contents($dir . '/theme.json', (string) json_encode([
			'id'              => 'badprovider',
			'name'            => 'Bad Provider Theme',
			'serviceProvider' => 42,
		]));

		$this->expectException(ThemeException::class);
		$this->expectExceptionMessageIsOrContains('Invalid manifest data from');

		$this->createFactory()->fromConfig($dir);
	}

	/**
	 * Create a real config instance backed by the temporary base path.
	 */
	private function createConfig(): Config
	{
		return new Config([
			'basePath'    => $this->tempDir,
			'runtimePath' => $this->tempDir . '/runtime',
			'configPath'  => $this->tempDir . '/config',
		]);
	}

	/**
	 * Create a theme factory backed by a real config instance.
	 */
	private function createFactory(): ThemeFactory
	{
		return new ThemeFactory($this->createConfig());
	}

	/**
	 * Writes a manifest driven theme under the temporary themes directory.
	 *
	 * @param string      $id        the manifest id to declare
	 * @param null|string $directory the directory name, when it differs from the id
	 */
	private function createTheme(string $id, ?string $directory = null): string
	{
		$dir = $this->tempDir . '/themes/' . ($directory ?? $id);

		mkdir($dir, 0o755, true);

		file_put_contents($dir . '/theme.json', (string) json_encode([
			'id'      => $id,
			'name'    => 'Example Theme',
			'version' => '1.0.0',
		], JSON_UNESCAPED_SLASHES));

		return $dir;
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
