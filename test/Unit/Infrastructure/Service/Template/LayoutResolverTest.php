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

use PHPUnit\Framework\Attributes\{CoversClass, Test, UsesClass};
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Webify\Base\Domain\ValueObject\TemplatePath;
use Webify\Base\Infrastructure\Contract\Template\LayoutSelection;
use Webify\Base\Infrastructure\Contract\Theme\{ResolverInterface as ThemeResolverInterface, ThemeInterface};
use Webify\Base\Infrastructure\Environment\Environment;
use Webify\Base\Infrastructure\Exception\LayoutNotFoundException;
use Webify\Base\Infrastructure\Service\Config;
use Webify\Base\Infrastructure\Service\Template\LayoutResolver;
use Webify\Base\Infrastructure\ValueObject\{LayoutDefinition, LayoutIdentifier, ResolvedLayout, TemplateSource};

use function array_diff;
use function file_put_contents;
use function is_dir;
use function mkdir;
use function rmdir;
use function scandir;
use function sys_get_temp_dir;
use function uniqid;
use function unlink;

/**
 * Proves which layout a page is placed in, and what happens when the one it
 * asks for is gone.
 *
 * @internal
 */
#[CoversClass(LayoutResolver::class)]
#[UsesClass(LayoutDefinition::class)]
#[UsesClass(LayoutIdentifier::class)]
#[UsesClass(ResolvedLayout::class)]
#[UsesClass(TemplateSource::class)]
#[UsesClass(Environment::class)]
#[UsesClass(Config::class)]
#[UsesClass(LayoutNotFoundException::class)]
final class LayoutResolverTest extends TestCase
{
	/**
	 * Temporary theme folder.
	 */
	private string $templates;

	/**
	 * {@inheritdoc}
	 */
	protected function setUp(): void
	{
		$this->templates = sys_get_temp_dir() . '/webify_layouts_' . uniqid('', true) . '/templates';

		mkdir($this->templates . '/layouts', 0o755, true);

		file_put_contents($this->templates . '/layouts/default.html', '<main data-webify-region="content"></main>');
		file_put_contents($this->templates . '/layouts/admin.html', '<main data-webify-region="content"></main>');
	}

	/**
	 * {@inheritdoc}
	 */
	protected function tearDown(): void
	{
		$this->removeDirectory($this->templates . '/..');
	}

	/**
	 * Test that a page asking to be its own document is not wrapped, and the
	 * theme is never consulted.
	 */
	#[Test]
	public function testNoneReturnsNoLayout(): void
	{
		/** @var MockObject&ThemeResolverInterface $themes */
		$themes = $this->createMock(ThemeResolverInterface::class);
		$themes->expects(self::never())->method('active');

		$resolver = new LayoutResolver($themes, $this->environment(), self::createStub(LoggerInterface::class));

		self::assertNull($resolver->resolve(LayoutSelection::None));
	}

	/**
	 * Test that the automatic choice is the layout the manifest marks as the
	 * default.
	 */
	#[Test]
	public function testAutoChoosesTheDefaultLayout(): void
	{
		$resolver = $this->createResolver($this->theme([
			$this->definition('default', 'layouts/default.html', true),
			$this->definition('admin', 'layouts/admin.html'),
		]));

		$layout = $resolver->resolve(LayoutSelection::Auto);

		self::assertInstanceOf(ResolvedLayout::class, $layout);
		self::assertSame('default', $layout->identifier->toNative());
		self::assertSame($this->templates . '/layouts/default.html', $layout->file);
		self::assertSame(['content'], $layout->regions);
	}

	/**
	 * Test that a named layout is the one the theme offers under that name.
	 */
	#[Test]
	public function testANamedLayoutIsResolved(): void
	{
		$resolver = $this->createResolver($this->theme([
			$this->definition('default', 'layouts/default.html', true),
			$this->definition('admin', 'layouts/admin.html'),
		]));

		self::assertSame(
			$this->templates . '/layouts/admin.html',
			$resolver->resolve('admin')?->file
		);
	}

	/**
	 * Test that a name the theme no longer offers is reported while
	 * developing, because a renamed layout would otherwise lose the page's
	 * content quietly.
	 */
	#[Test]
	public function testAnUnknownLayoutIsReportedWhileDeveloping(): void
	{
		$resolver = $this->createResolver($this->theme([
			$this->definition('default', 'layouts/default.html', true),
		]), debug: true);

		$this->expectException(LayoutNotFoundException::class);
		$this->expectExceptionMessageIsOrContains('gone');

		$resolver->resolve('gone');
	}

	/**
	 * Test that a stored name that can no longer match anything is treated the
	 * same way, instead of being used to build a file path.
	 */
	#[Test]
	public function testAMalformedNameIsReportedWhileDeveloping(): void
	{
		$resolver = $this->createResolver($this->theme([
			$this->definition('default', 'layouts/default.html', true),
		]), debug: true);

		$this->expectException(LayoutNotFoundException::class);

		$resolver->resolve('Not A Layout');
	}

	/**
	 * Test that a stale name does not take a public page down: production
	 * falls back to the default and logs the miss.
	 */
	#[Test]
	public function testAnUnknownLayoutFallsBackAndLogsInProduction(): void
	{
		/** @var LoggerInterface&MockObject $logger */
		$logger = $this->createMock(LoggerInterface::class);
		$logger->expects(self::once())
			->method('warning')
			->with(self::stringContains('gone'))
		;

		$resolver = $this->createResolver($this->theme([
			$this->definition('default', 'layouts/default.html', true),
		]), debug: false, logger: $logger);

		self::assertSame('default', $resolver->resolve('gone')?->identifier->toNative());
	}

	/**
	 * Test that a theme offering no layout at all is refused, because there is
	 * nothing to fall back to.
	 */
	#[Test]
	public function testAThemeWithNoLayoutsIsRefused(): void
	{
		$resolver = $this->createResolver($this->theme([]));

		$this->expectException(LayoutNotFoundException::class);

		$resolver->resolve(LayoutSelection::Auto);
	}

	/**
	 * Test that a manifest with layouts but no default is refused rather than
	 * silently picking the first one.
	 */
	#[Test]
	public function testAThemeWithNoDefaultIsRefused(): void
	{
		$resolver = $this->createResolver($this->theme([
			$this->definition('admin', 'layouts/admin.html'),
		]));

		$this->expectException(LayoutNotFoundException::class);

		$resolver->resolve(LayoutSelection::Auto);
	}

	/**
	 * Test that a manifest pointing at a file that is not there is reported.
	 */
	#[Test]
	public function testAMissingLayoutFileIsReported(): void
	{
		$resolver = $this->createResolver($this->theme([
			$this->definition('default', 'layouts/gone.html', true),
		]));

		$this->expectException(LayoutNotFoundException::class);
		$this->expectExceptionMessageIsOrContains('layouts/gone.html');

		$resolver->resolve(LayoutSelection::Auto);
	}

	/**
	 * Builds a resolver over the given theme.
	 */
	private function createResolver(
		ThemeInterface $theme,
		bool $debug = false,
		?LoggerInterface $logger = null,
	): LayoutResolver {
		$themes = self::createStub(ThemeResolverInterface::class);

		$themes->method('active')->willReturn($theme);

		return new LayoutResolver(
			$themes,
			$this->environment($debug),
			$logger ?? self::createStub(LoggerInterface::class)
		);
	}

	/**
	 * Builds the environment the resolver reads.
	 */
	private function environment(bool $debug = false): Environment
	{
		return Environment::prepare(new Config([
			'environment' => $debug ? 'development' : 'production',
			'debug'       => $debug,
		]));
	}

	/**
	 * Builds a theme whose templates folder is the temporary one.
	 *
	 * @param list<LayoutDefinition> $layouts
	 */
	private function theme(array $layouts): ThemeInterface
	{
		$theme = self::createStub(ThemeInterface::class);

		$theme->method('getId')->willReturn('canvas');
		$theme->method('getTemplatePath')->willReturn(TemplatePath::fromString($this->templates));
		$theme->method('getLayouts')->willReturn($layouts);

		return $theme;
	}

	/**
	 * Builds one manifest style layout definition.
	 */
	private function definition(string $identifier, string $file, bool $isDefault = false): LayoutDefinition
	{
		return new LayoutDefinition(
			LayoutIdentifier::fromString($identifier),
			$identifier,
			$file,
			['content'],
			[],
			$isDefault
		);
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
