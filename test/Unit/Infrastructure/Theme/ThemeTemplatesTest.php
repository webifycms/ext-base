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

use PHPUnit\Framework\Attributes\{CoversNothing, Test};
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use Webify\Base\Infrastructure\Service\Config;
use Webify\Base\Infrastructure\Service\Template\DocumentParser;
use Webify\Base\Infrastructure\Theme\ThemeFactory;

use function count;
use function sprintf;
use function str_ends_with;

/**
 * Checks a theme's files against the promises its manifest makes.
 *
 * Building the fixture through the kernel means it obeys the same manifest
 * rules as a real theme; the remaining checks cover the files the kernel does
 * not need to read.
 *
 * @internal
 */
#[CoversNothing]
final class ThemeTemplatesTest extends TestCase
{
	/**
	 * The sample theme's root folder.
	 */
	private string $root;

	/**
	 * {@inheritdoc}
	 */
	protected function setUp(): void
	{
		$this->root = __DIR__ . '/Fixture/CanvasTheme';
	}

	/**
	 * Test that the sample manifest passes the check a real theme receives.
	 */
	#[Test]
	public function testTheFixtureManifestIsValid(): void
	{
		$theme = new ThemeFactory(new Config(['basePath' => $this->root]))->fromConfig($this->root);

		self::assertSame('canvas-fixture', $theme->getId());
		self::assertSame(2, count($theme->getLayouts()));
	}

	/**
	 * Test that every template and partial parses as HTML.
	 *
	 * A broken file is otherwise discovered only when its page is requested.
	 */
	#[Test]
	public function testEveryTemplateParses(): void
	{
		$parser = new DocumentParser();
		$files  = $this->templateFiles();

		self::assertNotEmpty($files);

		foreach ($files as $file) {
			$document = $parser->document($file);

			self::assertNotNull($document->documentElement, sprintf('"%s" did not parse as a document.', $file));
		}
	}

	/**
	 * Test that the templates folder holds no PHP.
	 *
	 * A theme's pages are data; a PHP file here would mean theme PHP is still
	 * half in place.
	 */
	#[Test]
	public function testTemplatesContainNoPhpFiles(): void
	{
		foreach ($this->templateFiles() as $file) {
			self::assertFalse(str_ends_with($file, '.php'), sprintf('"%s" is a PHP file.', $file));
		}
	}

	/**
	 * Every HTML file under the sample theme's templates folder, as absolute paths.
	 *
	 * @return list<string>
	 */
	private function templateFiles(): array
	{
		$directory = new RecursiveDirectoryIterator($this->root . '/templates');
		$files     = new RecursiveIteratorIterator($directory);
		$paths     = [];

		foreach ($files as $file) {
			// The iterator also yields `.` and `..`; only real files belong in
			// the list, or the parser is asked to read a folder.
			if ($file instanceof SplFileInfo && $file->isFile()) {
				$paths[] = $file->getPathname();
			}
		}

		return $paths;
	}
}
