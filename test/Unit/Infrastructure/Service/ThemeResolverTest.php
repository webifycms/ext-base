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

namespace Webify\Base\Test\Unit\Infrastructure\Service;

use PHPUnit\Framework\Attributes\{CoversClass, CoversMethod, Test, UsesClass};
use PHPUnit\Framework\TestCase;
use Webify\Base\Domain\ValueObject\TemplatePath;
use Webify\Base\Infrastructure\Exception\ThemeException;
use Webify\Base\Infrastructure\Service\{Config, ThemeConfig, ThemeResolver};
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
 * ThemeResolverTest tests the functionality of the ThemeResolver service.
 *
 * @internal
 */
#[CoversClass(ThemeResolver::class)]
#[CoversMethod(ThemeResolver::class, 'active')]
#[CoversMethod(ThemeResolver::class, 'default')]
#[CoversMethod(ThemeResolver::class, 'themes')]
#[UsesClass(Config::class)]
#[UsesClass(Theme::class)]
#[UsesClass(ThemeConfig::class)]
#[UsesClass(ThemeFactory::class)]
#[UsesClass(ThemeException::class)]
#[UsesClass(ThemeManifestValidator::class)]
#[UsesClass(TemplatePath::class)]
final class ThemeResolverTest extends TestCase
{
	/**
	 * The path of the example default theme fixture manifest.
	 */
	private const string DEFAULT_FIXTURE = __DIR__ . '/../Theme/Example/Default';

	/**
	 * The path of the example active theme fixture manifest.
	 */
	private const string ACTIVE_FIXTURE = __DIR__ . '/../Theme/Example/Active';

	/**
	 * Temporary directory used to host manifest driven themes.
	 */
	private string $tempDir;

	/**
	 * {@inheritdoc}
	 */
	protected function setUp(): void
	{
		$this->tempDir = sys_get_temp_dir() . '/webify_theme_resolver_' . uniqid('', true);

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
	 * Test that the default theme is resolved from the configured directory path.
	 */
	#[Test]
	public function testDefaultResolvesConfiguredTheme(): void
	{
		$resolver = $this->createResolver([
			'themes' => [
				'default' => self::DEFAULT_FIXTURE,
				'active'  => self::ACTIVE_FIXTURE,
			],
		]);

		$theme = $resolver->default();

		self::assertInstanceOf(Theme::class, $theme);
		self::assertSame('example-default', $theme->getId());
		self::assertSame('Example Default Theme', $theme->getName());
		self::assertSame('1.0.0', $theme->getVersion());
	}

	/**
	 * Test that the active theme is resolved from the configured directory path.
	 */
	#[Test]
	public function testActiveResolvesConfiguredTheme(): void
	{
		$resolver = $this->createResolver([
			'themes' => [
				'default' => self::DEFAULT_FIXTURE,
				'active'  => self::ACTIVE_FIXTURE,
			],
		]);

		$theme = $resolver->active();

		self::assertInstanceOf(Theme::class, $theme);
		self::assertSame('example-active', $theme->getId());
		self::assertSame('Example Active Theme', $theme->getName());
		self::assertSame('2.0.0', $theme->getVersion());
	}

	/**
	 * Test that active falls back to the default theme when no active is configured.
	 */
	#[Test]
	public function testActiveFallsBackToDefault(): void
	{
		$resolver = $this->createResolver([
			'themes' => ['default' => self::DEFAULT_FIXTURE],
		]);

		self::assertSame('example-default', $resolver->active()->getId());
	}

	/**
	 * Test that active falls back to the default when the configured value is empty.
	 */
	#[Test]
	public function testActiveFallsBackWhenConfiguredValueIsEmpty(): void
	{
		$resolver = $this->createResolver([
			'themes' => [
				'default' => self::DEFAULT_FIXTURE,
				'active'  => '',
			],
		]);

		self::assertSame('example-default', $resolver->active()->getId());
	}

	/**
	 * Test that active falls back to the default when the configured value is not a string.
	 */
	#[Test]
	public function testActiveFallsBackWhenConfiguredValueIsNotString(): void
	{
		$resolver = $this->createResolver([
			'themes' => [
				'default' => self::DEFAULT_FIXTURE,
				'active'  => 42,
			],
		]);

		self::assertSame('example-default', $resolver->active()->getId());
	}

	/**
	 * Test that default throws when the theme configuration is absent.
	 */
	#[Test]
	public function testDefaultThrowsWhenNotConfigured(): void
	{
		$resolver = $this->createResolver([]);

		$this->expectException(ThemeException::class);
		$this->expectExceptionMessageIsOrContains('No default theme is configured in the application config.');

		$resolver->default();
	}

	/**
	 * Test that default throws when the configured value is empty.
	 */
	#[Test]
	public function testDefaultThrowsWhenConfiguredValueIsEmpty(): void
	{
		$resolver = $this->createResolver(['themes' => ['default' => '']]);

		$this->expectException(ThemeException::class);

		$resolver->default();
	}

	/**
	 * Test that default throws when the configured value is not a string.
	 */
	#[Test]
	public function testDefaultThrowsWhenConfiguredValueIsNotString(): void
	{
		$resolver = $this->createResolver(['themes' => ['default' => 42]]);

		$this->expectException(ThemeException::class);

		$resolver->default();
	}

	/**
	 * Test that the same default theme instance is returned on repeated calls.
	 */
	#[Test]
	public function testDefaultIsMemoized(): void
	{
		$resolver = $this->createResolver([
			'themes' => ['default' => self::DEFAULT_FIXTURE],
		]);

		self::assertSame($resolver->default(), $resolver->default());
	}

	/**
	 * Test that the same active theme instance is returned on repeated calls.
	 */
	#[Test]
	public function testActiveIsMemoized(): void
	{
		$resolver = $this->createResolver([
			'themes' => [
				'default' => self::DEFAULT_FIXTURE,
				'active'  => self::ACTIVE_FIXTURE,
			],
		]);

		self::assertSame($resolver->active(), $resolver->active());
	}

	/**
	 * Test that themes returns the active first and the default last.
	 */
	#[Test]
	public function testThemesReturnsActiveAndDefault(): void
	{
		$resolver = $this->createResolver([
			'themes' => [
				'default' => self::DEFAULT_FIXTURE,
				'active'  => self::ACTIVE_FIXTURE,
			],
		]);

		$themes = $resolver->themes();

		self::assertCount(2, $themes);
		self::assertSame('example-active', $themes[0]->getId());
		self::assertSame('example-default', $themes[1]->getId());
	}

	/**
	 * Test that themes returns a single entry when the active falls back to the default.
	 */
	#[Test]
	public function testThemesReturnsSingleWhenActiveSameAsDefault(): void
	{
		$resolver = $this->createResolver([
			'themes' => ['default' => self::DEFAULT_FIXTURE],
		]);

		$themes = $resolver->themes();

		self::assertCount(1, $themes);
		self::assertSame('example-default', $themes[0]->getId());
	}

	/**
	 * Test that a manifest theme id is resolved under the configured themes path.
	 */
	#[Test]
	public function testDefaultResolvesManifestThemeById(): void
	{
		$this->createManifestTheme('mytheme', [
			'id'      => 'mytheme',
			'name'    => 'My Theme',
			'version' => '1.2.3',
		]);

		$resolver = $this->createResolver([
			'basePath'  => $this->tempDir,
			'themes'    => ['default' => 'mytheme'],
		]);

		$theme = $resolver->default();

		self::assertInstanceOf(Theme::class, $theme);
		self::assertSame('mytheme', $theme->getId());
		self::assertSame('My Theme', $theme->getName());
		self::assertSame('1.2.3', $theme->getVersion());
		self::assertSame($this->tempDir . '/themes/mytheme', $theme->getRootPath());
	}

	/**
	 * Test that a manifest theme directory path is resolved directly.
	 */
	#[Test]
	public function testDefaultResolvesManifestThemeByPath(): void
	{
		$themeDir = $this->createManifestTheme('path-theme', [
			'id'      => 'path-theme',
			'name'    => 'Path Theme',
			'version' => '2.0.0',
		]);

		$resolver = $this->createResolver([
			'basePath'  => $this->tempDir,
			'themes'    => ['default' => $themeDir],
		]);

		$theme = $resolver->default();

		self::assertInstanceOf(Theme::class, $theme);
		self::assertSame('path-theme', $theme->getId());
		self::assertSame($themeDir, $theme->getRootPath());
	}

	/**
	 * Creates a theme resolver backed by a real config instance.
	 *
	 * @param array<string, mixed> $config the config data
	 */
	private function createResolver(array $config): ThemeResolver
	{
		return new ThemeResolver(new Config($config), new ThemeFactory(new Config($config)));
	}

	/**
	 * Writes a manifest driven theme under the temporary themes directory.
	 *
	 * @param array<string, mixed> $data the manifest data
	 */
	private function createManifestTheme(string $id, array $data): string
	{
		$dir = $this->tempDir . '/themes/' . $id;

		mkdir($dir, 0o755, true);

		file_put_contents($dir . '/theme.json', (string) json_encode($data, JSON_UNESCAPED_SLASHES));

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
