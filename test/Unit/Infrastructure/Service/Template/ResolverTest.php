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

namespace Webify\Base\Test\Unit\Infrastructure\Service\Template;

use PHPUnit\Framework\Attributes\{CoversClass, CoversMethod, Test, UsesClass};
use PHPUnit\Framework\MockObject\Exception;
use PHPUnit\Framework\TestCase;
use Webify\Base\Domain\ValueObject\TemplatePath;
use Webify\Base\Infrastructure\Contract\Assets\OwnerRegistryInterface;
use Webify\Base\Infrastructure\Contract\Extension\{ExtensionInterface, ExtensionRegistryInterface};
use Webify\Base\Infrastructure\Contract\Template\ResolverInterface;
use Webify\Base\Infrastructure\Contract\Theme\{ResolverInterface as ThemeResolverInterface, ThemeInterface};
use Webify\Base\Infrastructure\Exception\TemplateNotFoundException;
use Webify\Base\Infrastructure\Service\Config;
use Webify\Base\Infrastructure\Service\Template\Resolver;
use Webify\Base\Infrastructure\ValueObject\TemplateSource;

use function array_diff;
use function array_map;
use function dirname;
use function file_put_contents;
use function is_dir;
use function mkdir;
use function rmdir;
use function scandir;
use function sys_get_temp_dir;
use function uniqid;
use function unlink;

/**
 * Proves the standard template resolution — which file a template path names,
 * and which source supplied it.
 *
 * @internal
 */
#[CoversClass(Resolver::class)]
#[CoversMethod(Resolver::class, 'sources')]
#[CoversMethod(Resolver::class, 'resolveView')]
#[UsesClass(Config::class)]
#[UsesClass(TemplateSource::class)]
final class ResolverTest extends TestCase
{
	/**
	 * @var string Temporary directory
	 */
	private string $tempDir;

	/**
	 * {@inheritDoc}
	 */
	protected function setUp(): void
	{
		$this->tempDir = sys_get_temp_dir() . '/ext_base_resolver_test_' . uniqid('', true);

		if (!mkdir($this->tempDir, 0o755, true)) {
			self::fail('Failed to create temporary directory.');
		}
	}

	/**
	 * {@inheritDoc}
	 */
	protected function tearDown(): void
	{
		$this->removeDirectory($this->tempDir);
	}

	/**
	 * Test that the sources are the configured set, highest priority first:
	 * application, the active theme, the default theme, then the configured
	 * extensions in configuration order.
	 */
	#[Test]
	public function testSourcesAreInResolutionOrder(): void
	{
		$app      = $this->makeDir('app');
		$active   = $this->makeDir('active');
		$default  = $this->makeDir('default');
		$one      = $this->makeDir('one');
		$two      = $this->makeDir('two');
		$resolver = $this->createResolver(appPath: $app, themes: [
			$this->createTheme($active, 'active'),
			$this->createTheme($default, 'default'),
		], extensions: [
			$this->createExtension($one),
			$this->createExtension($two),
		]);
		$paths = array_map(
			static fn (TemplateSource $source): string => $source->path,
			$resolver->sources()
		);

		self::assertSame([$app, $active, $default, $one, $two], $paths);
	}

	/**
	 * Test that the application wins a same-path collision over the theme: its
	 * file is the one supplied, and its source is the one recorded.
	 */
	#[Test]
	public function testTheApplicationWinsOverTheTheme(): void
	{
		$app   = $this->makeDir('app');
		$theme = $this->makeDir('theme');

		$this->write($app . '/page.html', 'app');
		$this->write($theme . '/page.html', 'theme');

		$resolver = $this->createResolver(
			appPath: $app,
			themes: [$this->createTheme($theme)]
		);
		$view = $resolver->resolveView('page', '.html');

		self::assertSame($app . '/page.html', $view->file);
		self::assertSame($app, $view->source->path);
	}

	/**
	 * Test that the theme wins a same-path collision over an extension.
	 */
	#[Test]
	public function testTheThemeWinsOverAnExtension(): void
	{
		$theme = $this->makeDir('theme');
		$ext   = $this->makeDir('ext');

		$this->write($theme . '/page.html', 'theme');
		$this->write($ext . '/page.html', 'extension');

		$resolver = $this->createResolver(
			themes: [$this->createTheme($theme)],
			extensions: [$this->createExtension($ext)]
		);
		$view = $resolver->resolveView('page', '.html');

		self::assertSame($theme . '/page.html', $view->file);
		self::assertSame($theme, $view->source->path);
	}

	/**
	 * Test that two extensions shipping the same path resolve by configuration
	 * order — the first configured extension wins.
	 */
	#[Test]
	public function testExtensionOrderDecidesACollision(): void
	{
		$one = $this->makeDir('one');
		$two = $this->makeDir('two');

		$this->write($one . '/page.html', 'one');
		$this->write($two . '/page.html', 'two');

		$resolver = $this->createResolver(extensions: [
			$this->createExtension($one),
			$this->createExtension($two),
		]);
		$view = $resolver->resolveView('page', '.html');

		self::assertSame($one . '/page.html', $view->file);
		self::assertSame($one, $view->source->path);
	}

	/**
	 * Test that a leading `/` is stripped rather than changing resolution:
	 * `'/page'` and `'page'` are the same request.
	 */
	#[Test]
	public function testALeadingSlashIsStripped(): void
	{
		$app = $this->makeDir('app');

		$this->write($app . '/page.html', 'page');

		$resolver = $this->createResolver(appPath: $app);

		self::assertSame(
			$resolver->resolveView('page', '.html')->file,
			$resolver->resolveView('/page', '.html')->file
		);
	}

	/**
	 * Test that the suffix is an ordinary argument: no source ships a `.twig`
	 * file, and the same lookup finds the file the suffix names.
	 */
	#[Test]
	public function testTheSuffixIsJustAnArgument(): void
	{
		$app = $this->makeDir('app');

		$this->write($app . '/page.twig', 'a twig page');

		$resolver = $this->createResolver(appPath: $app);

		self::assertSame($app . '/page.twig', $resolver->resolveView('page', '.twig')->file);
	}

	/**
	 * Test that the relative path travels with the answer, so an error can
	 * show the path the author wrote rather than a server location.
	 */
	#[Test]
	public function testTheRelativePathIsThePathTheAuthorWrote(): void
	{
		$app = $this->makeDir('app');

		$this->write($app . '/admin/page.html', 'page');

		$resolver = $this->createResolver(appPath: $app);
		$view     = $resolver->resolveView('/admin/page', '.html');

		self::assertSame('admin/page.html', $view->relativePath);
	}

	/**
	 * Test that a view no source supplies throws `forView`, naming it.
	 */
	#[Test]
	public function testAViewMissThrowsForView(): void
	{
		$resolver = $this->createResolver();

		try {
			$resolver->resolveView('nonexistent', '.html');
			self::fail('Expected the missing view to be reported.');
		} catch (TemplateNotFoundException $exception) {
			self::assertStringContainsString('nonexistent', $exception->getMessage());
		}
	}

	/**
	 * Creates a resolver over the given sources.
	 *
	 * @param null|string              $appPath    the application templates path
	 * @param list<ThemeInterface>     $themes     the effective themes, active first
	 * @param list<ExtensionInterface> $extensions the configured extensions, in order
	 *
	 * @throws Exception
	 */
	private function createResolver(
		?string $appPath = null,
		array $themes = [],
		array $extensions = [],
	): ResolverInterface {
		$themeResolver = self::createStub(ThemeResolverInterface::class);

		$themeResolver->method('themes')->willReturn($themes);
		$themeResolver->method('active')
			->willReturn($themes[0] ?? self::createStub(ThemeInterface::class))
		;

		$registry = self::createStub(ExtensionRegistryInterface::class);
		$registry->method('all')->willReturn($extensions);

		return new Resolver(
			new Config(['templates' => ['path' => $appPath ?? ($this->tempDir . '/app-templates')]]),
			$themeResolver,
			$registry,
			self::createStub(OwnerRegistryInterface::class)
		);
	}

	/**
	 * Creates a directory under the temporary directory.
	 */
	private function makeDir(string $name): string
	{
		$path = $this->tempDir . '/' . $name;

		if (!is_dir($path) && !mkdir($path, 0o755, true)) {
			self::fail('Failed to create directory ' . $path);
		}

		return $path;
	}

	/**
	 * Writes a file, creating its parent directory when it does not exist yet.
	 */
	private function write(string $path, string $contents): void
	{
		$directory = dirname($path);

		if (!is_dir($directory) && !mkdir($directory, 0o755, true)) {
			self::fail('Failed to create directory ' . $directory);
		}

		file_put_contents($path, $contents);
	}

	/**
	 * Creates a theme stub whose templates resolve from the given directory.
	 */
	private function createTheme(string $templatesPath, string $id = 'canvas'): ThemeInterface
	{
		$theme = self::createStub(ThemeInterface::class);

		$theme->method('getId')->willReturn($id);
		$theme->method('getTemplatePath')->willReturn(TemplatePath::fromString($templatesPath));

		return $theme;
	}

	/**
	 * Creates an extension stub whose templates resolve from the given directory.
	 */
	private function createExtension(string $templatesPath): ExtensionInterface
	{
		$extension = self::createStub(ExtensionInterface::class);

		$extension->method('getId')->willReturn('test-extension');
		$extension->method('getTemplatePath')->willReturn(TemplatePath::fromString($templatesPath));

		return $extension;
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
