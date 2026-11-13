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
use Webify\Base\Infrastructure\Contract\Extension\{ExtensionInterface, ExtensionRegistryInterface};
use Webify\Base\Infrastructure\Contract\Template\ResolverInterface;
use Webify\Base\Infrastructure\Contract\Theme\{ResolverInterface as ThemeResolverInterface, ThemeInterface};
use Webify\Base\Infrastructure\Exception\TemplateNotFoundException;
use Webify\Base\Infrastructure\Service\Config;
use Webify\Base\Infrastructure\Service\Template\Resolver;
use Webify\Base\Infrastructure\ValueObject\TemplateSource;

/**
 * Proves the standard template resolution — which file a
 * template path names, and which source supplied it.
 *
 * @internal
 */
#[CoversClass(Resolver::class)]
#[CoversMethod(Resolver::class, 'sources')]
#[CoversMethod(Resolver::class, 'resolveView')]
#[CoversMethod(Resolver::class, 'resolveLayout')]
#[CoversMethod(Resolver::class, 'resolveThemeLayout')]
#[UsesClass(Config::class)]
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
	 * application, the effective themes active first, then the configured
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
			$this->createTheme($active, null, 'active'),
			$this->createTheme($default, null, 'default'),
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

		$this->write($app . '/page.php', '<?php echo "app";');
		$this->write($theme . '/page.php', '<?php echo "theme";');

		$resolver = $this->createResolver(
			appPath: $app,
			themes: [$this->createTheme($theme, null)]
		);
		$view = $resolver->resolveView('page', '.php');

		self::assertSame($app . '/page.php', $view->file);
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

		$this->write($theme . '/page.php', '<?php echo "theme";');
		$this->write($ext . '/page.php', '<?php echo "extension";');

		$resolver = $this->createResolver(
			themes: [$this->createTheme($theme, null)],
			extensions: [$this->createExtension($ext)]
		);
		$view = $resolver->resolveView('page', '.php');

		self::assertSame($theme . '/page.php', $view->file);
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

		$this->write($one . '/page.php', '<?php echo "one";');
		$this->write($two . '/page.php', '<?php echo "two";');

		$resolver = $this->createResolver(extensions: [
			$this->createExtension($one),
			$this->createExtension($two),
		]);
		$view = $resolver->resolveView('page', '.php');

		self::assertSame($one . '/page.php', $view->file);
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

		$this->write($app . '/page.php', '<?php echo "page";');

		$resolver = $this->createResolver(appPath: $app);

		self::assertSame(
			$resolver->resolveView('page', '.php')->file,
			$resolver->resolveView('/page', '.php')->file
		);
	}

	/**
	 * Test that the suffix is an ordinary argument: no source ships a `.php`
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
	 * Test that a view no source supplies throws `forView`, naming it.
	 */
	#[Test]
	public function testAViewMissThrowsForView(): void
	{
		$resolver = $this->createResolver();

		try {
			$resolver->resolveView('nonexistent', '.php');
			self::fail('Expected the missing view to be reported.');
		} catch (TemplateNotFoundException $exception) {
			self::assertStringContainsString('nonexistent', $exception->getMessage());
		}
	}

	/**
	 * Test that the theme's declared layout resolves inside the theme only:
	 * the application ships a same-path `layouts/main.php`, and the theme's
	 * own file is the one returned.
	 */
	#[Test]
	public function testTheThemeLayoutResolvesInsideTheThemeOnly(): void
	{
		$app   = $this->makeDir('app');
		$theme = $this->makeDir('theme');

		$this->write($theme . '/layouts/main.php', '<main>THEME</main>');
		$this->write($app . '/layouts/main.php', '<main>APP</main>');

		$resolver = $this->createResolver(
			appPath: $app,
			themes: [$this->createTheme($theme, 'main')]
		);

		self::assertSame($theme . '/layouts/main.php', $resolver->resolveThemeLayout('.php'));
	}

	/**
	 * Test that a theme declaring no layout resolves to null — the caller
	 * renders the view bare.
	 */
	#[Test]
	public function testAThemeDeclaringNoLayoutResolvesToNull(): void
	{
		$theme = $this->makeDir('theme');

		$this->write($theme . '/layouts/main.php', '<main>THEME</main>');

		$resolver = $this->createResolver(
			themes: [$this->createTheme($theme, null)]
		);

		self::assertNull($resolver->resolveThemeLayout('.php'));
	}

	/**
	 * Test that a theme declaring a layout it does not ship throws hard,
	 * naming the theme and the layout it claimed.
	 */
	#[Test]
	public function testAThemeLayoutThatIsNotShippedThrowsNamingTheTheme(): void
	{
		$theme = $this->makeDir('theme');

		$this->write($theme . '/page.php', '<?php echo "Body";');

		$resolver = $this->createResolver(
			themes: [$this->createTheme($theme, 'main', id: 'canvas')]
		);

		try {
			$resolver->resolveThemeLayout('.php');
			self::fail('Expected the missing theme layout to be reported.');
		} catch (TemplateNotFoundException $exception) {
			self::assertStringContainsString('canvas', $exception->getMessage());
			self::assertStringContainsString('main', $exception->getMessage());
		}
	}

	/**
	 * Test that a named layout resolves in the view's owner first: both the
	 * application (the view's owner) and the theme ship `layouts/error.php`,
	 * and the owner's file is returned.
	 */
	#[Test]
	public function testANamedLayoutResolvesInTheOwnerFirst(): void
	{
		$app   = $this->makeDir('app');
		$theme = $this->makeDir('theme');

		$this->write($app . '/error.php', '<?php echo "Body";');
		$this->write($app . '/layouts/error.php', '[APP]');
		$this->write($theme . '/layouts/error.php', '[THEME]');

		$resolver = $this->createResolver(
			appPath: $app,
			themes: [$this->createTheme($theme, null)]
		);

		$owner = $resolver->resolveView('error', '.php')->source;

		self::assertSame(
			$app . '/layouts/error.php',
			$resolver->resolveLayout('error', $owner, '.php')
		);
	}

	/**
	 * Test that a named layout falls back to the active theme when the owner
	 * does not ship it.
	 */
	#[Test]
	public function testANamedLayoutFallsBackToTheTheme(): void
	{
		$app   = $this->makeDir('app');
		$theme = $this->makeDir('theme');

		$this->write($app . '/error.php', '<?php echo "Body";');
		$this->write($theme . '/layouts/error.php', '[THEME]');

		$resolver = $this->createResolver(
			appPath: $app,
			themes: [$this->createTheme($theme, null)]
		);

		$owner = $resolver->resolveView('error', '.php')->source;

		self::assertSame(
			$theme . '/layouts/error.php',
			$resolver->resolveLayout('error', $owner, '.php')
		);
	}

	/**
	 * Test that a namespaced layout name resolves its explicit path: a name
	 * with a `/` is used verbatim from the templates root.
	 */
	#[Test]
	public function testANamespacedLayoutResolvesItsExplicitPath(): void
	{
		$theme = $this->makeDir('theme');
		$this->write($theme . '/admin/layouts/main.php', '<main>layout</main>');

		$ext = $this->makeDir('ext');
		$this->write($ext . '/dashboard.php', '<?php echo "Body";');

		$resolver = $this->createResolver(
			themes: [$this->createTheme($theme, null)],
			extensions: [$this->createExtension($ext)]
		);

		$owner = $resolver->resolveView('dashboard', '.php')->source;

		self::assertSame(
			$theme . '/admin/layouts/main.php',
			$resolver->resolveLayout('admin/layouts/main', $owner, '.php')
		);
	}

	/**
	 * Test that a named layout miss throws `forLayout`, naming the layout and
	 * every root searched.
	 */
	#[Test]
	public function testANamedLayoutMissThrowsNamingTheSearchedRoots(): void
	{
		$app   = $this->makeDir('app');
		$theme = $this->makeDir('theme');

		// The app owns the view, so the candidates are the app (owner) and the
		// theme chain, and the report should name both roots.
		$this->write($app . '/page.php', '<?php echo "Body";');

		$resolver = $this->createResolver(
			appPath: $app,
			themes: [$this->createTheme($theme, null)]
		);

		$owner = $resolver->resolveView('page', '.php')->source;

		try {
			$resolver->resolveLayout('missing-layout', $owner, '.php');
			self::fail('Expected the missing named layout to be reported.');
		} catch (TemplateNotFoundException $exception) {
			self::assertStringContainsString('missing-layout', $exception->getMessage());
			self::assertStringContainsString($app, $exception->getMessage());
			self::assertStringContainsString($theme, $exception->getMessage());
		}
	}

	/**
	 * Test that a namespaced layout name cannot address a view path: a name
	 * with a `/` but no `layouts/` segment is refused rather than resolved
	 * verbatim to a view.
	 */
	#[Test]
	public function testANamespacedLayoutNameCannotAddressAViewPath(): void
	{
		$app = $this->makeDir('app');
		$this->write($app . '/admin/dashboard.php', '<?php echo "A VIEW";');

		$resolver = $this->createResolver(appPath: $app);
		$owner    = $resolver->sources()[0];

		try {
			$resolver->resolveLayout('admin/dashboard', $owner, '.php');
			self::fail('Expected a namespaced layout name without a layouts/ folder to be refused.');
		} catch (TemplateNotFoundException $exception) {
			self::assertStringContainsString('admin/dashboard', $exception->getMessage());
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
			$registry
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
	private function createTheme(
		string $templatesPath,
		?string $layout,
		string $id = 'canvas'
	): ThemeInterface {
		$theme = self::createStub(ThemeInterface::class);

		$theme->method('getId')->willReturn($id);
		$theme->method('getTemplatePath')->willReturn(TemplatePath::fromString($templatesPath));
		$theme->method('getLayout')->willReturn($layout);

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
