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

use PHPUnit\Framework\Attributes\{CoversClass, Test, UsesClass};
use PHPUnit\Framework\TestCase;
use Webify\Base\Domain\ValueObject\{Hash, TemplatePath};
use Webify\Base\Infrastructure\Exception\ThemeException;
use Webify\Base\Infrastructure\Provider\AssetsDirectory;
use Webify\Base\Infrastructure\Service\Theme\Config as ThemeConfig;
use Webify\Base\Infrastructure\Theme\Theme;
use Webify\Base\Infrastructure\ValueObject\{LayoutDefinition, LayoutIdentifier};

use function array_diff;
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
#[UsesClass(ThemeConfig::class)]
#[UsesClass(AssetsDirectory::class)]
#[UsesClass(ThemeException::class)]
#[UsesClass(TemplatePath::class)]
#[UsesClass(LayoutDefinition::class)]
#[UsesClass(LayoutIdentifier::class)]
#[UsesClass(Hash::class)]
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
				'layouts' => [
					[
						'identifier' => 'default',
						'label'      => 'Default',
						'file'       => 'layouts/default.html',
						'regions'    => ['content'],
						'default'    => true,
					],
					[
						'identifier'    => 'admin',
						'label'         => 'Administration',
						'file'          => 'layouts/admin.html',
						'regions'       => ['content', 'aside'],
						'templateTypes' => ['dashboard'],
					],
				],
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
	 * Test that the layouts are read from the manifest, in order.
	 */
	#[Test]
	public function testGetLayoutsReadsTheManifest(): void
	{
		$layouts = $this->theme->getLayouts();

		self::assertCount(2, $layouts);
		self::assertSame('default', $layouts[0]->identifier->toNative());
		self::assertSame('Default', $layouts[0]->label);
		self::assertSame('layouts/default.html', $layouts[0]->file);
		self::assertSame(['content'], $layouts[0]->regions);
		self::assertSame([], $layouts[0]->templateTypes);
		self::assertTrue($layouts[0]->isDefault);

		self::assertSame('admin', $layouts[1]->identifier->toNative());
		self::assertSame(['content', 'aside'], $layouts[1]->regions);
		self::assertSame(['dashboard'], $layouts[1]->templateTypes);
		self::assertFalse($layouts[1]->isDefault);
	}

	/**
	 * Test that a theme without layouts offers none.
	 */
	#[Test]
	public function testGetLayoutsIsEmptyWhenNotDeclared(): void
	{
		$theme = $this->createTheme(['id' => 'mytheme']);

		self::assertSame([], $theme->getLayouts());
	}

	/**
	 * Test that an entry that cannot name a layout is skipped, so a hand-made
	 * config cannot break the whole theme.
	 */
	#[Test]
	public function testGetLayoutsSkipsUnusableEntries(): void
	{
		$theme = $this->createTheme([
			'id'      => 'mytheme',
			'layouts' => [
				[
					'identifier' => 'Not A Slug',
					'file'       => 'layouts/bad.html',
					'regions'    => ['content'],
					'default'    => true,
				],
				[
					'identifier' => 'default',
					'file'       => 'layouts/default.html',
					'regions'    => ['content'],
					'default'    => true,
				],
			],
		]);

		$layouts = $theme->getLayouts();

		self::assertCount(1, $layouts);
		self::assertSame('default', $layouts[0]->identifier->toNative());
	}

	/**
	 * Test that the same assets provider is returned on every call — a
	 * pipeline identifies its own assets provider by object identity, so
	 * rebuilding it per call would make it unrecognizable.
	 */
	#[Test]
	public function testContributedServiceIdentitiesAreStable(): void
	{
		mkdir($this->rootPath . '/assets', 0o755, true);

		$theme = $this->createTheme(['id' => 'mytheme']);

		self::assertSame($theme->getAssetsProvider(), $theme->getAssetsProvider());
	}

	/**
	 * Test that no assets provider is returned when the theme ships no
	 * `assets` directory — even when an unrelated `dist` directory happens to
	 * exist.
	 */
	#[Test]
	public function testGetAssetsProviderIsNullWithoutAssetsDirectory(): void
	{
		mkdir($this->rootPath . '/dist', 0o755, true);

		self::assertNull($this->theme->getAssetsProvider());
	}

	/**
	 * Test that an assets provider is built whenever the theme root holds an
	 * `assets` directory — the directory itself is the declaration, no
	 * manifest key is read.
	 */
	#[Test]
	public function testGetAssetsProviderWhenAssetsDirectoryExists(): void
	{
		mkdir($this->rootPath . '/assets', 0o755, true);

		$theme    = $this->createTheme(['id' => 'mytheme']);
		$provider = $theme->getAssetsProvider();

		self::assertInstanceOf(AssetsDirectory::class, $provider);
		self::assertSame('mytheme', $provider->getId());
		self::assertSame($this->rootPath . '/assets', $provider->getDirectory());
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
