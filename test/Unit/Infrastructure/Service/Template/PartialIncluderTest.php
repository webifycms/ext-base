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

use Dom\HTMLDocument;
use PHPUnit\Framework\Attributes\{CoversClass, Test, UsesClass};
use PHPUnit\Framework\TestCase;
use Webify\Base\Infrastructure\Contract\Assets\PipelineInterface;
use Webify\Base\Infrastructure\Contract\Provider\AssetsInterface;
use Webify\Base\Infrastructure\Contract\Template\ResolverInterface;
use Webify\Base\Infrastructure\Exception\{AssetNotFoundException, TemplateBindingException, TemplateNotFoundException};
use Webify\Base\Infrastructure\Service\Assets\AssetReferenceRewriter;
use Webify\Base\Infrastructure\Service\Template\{DocumentParser, NodeOrigin, PartialIncluder};
use Webify\Base\Infrastructure\ValueObject\{ResolvedTemplate, TemplateSource};

use function array_diff;
use function file_exists;
use function file_put_contents;
use function is_dir;
use function mkdir;
use function rmdir;
use function scandir;
use function sprintf;
use function sys_get_temp_dir;
use function uniqid;
use function unlink;

/**
 * Proves how shared pieces of markup are inserted into a page.
 *
 * @internal
 */
#[CoversClass(PartialIncluder::class)]
#[UsesClass(DocumentParser::class)]
#[UsesClass(NodeOrigin::class)]
#[UsesClass(AssetReferenceRewriter::class)]
#[UsesClass(ResolvedTemplate::class)]
#[UsesClass(TemplateSource::class)]
#[UsesClass(TemplateNotFoundException::class)]
#[UsesClass(TemplateBindingException::class)]
#[UsesClass(AssetNotFoundException::class)]
final class PartialIncluderTest extends TestCase
{
	/**
	 * Temporary templates folder.
	 */
	private string $dir;

	/**
	 * Assets provider the templates belong to.
	 */
	private AssetsInterface $assets;

	/**
	 * {@inheritdoc}
	 */
	protected function setUp(): void
	{
		$this->dir    = sys_get_temp_dir() . '/webify_partials_' . uniqid('', true);
		$this->assets = self::createStub(AssetsInterface::class);

		mkdir($this->dir . '/partials', 0o755, true);

		$this->assets->method('getId')->willReturn('canvas');
	}

	/**
	 * {@inheritdoc}
	 */
	protected function tearDown(): void
	{
		$this->removeDirectory($this->dir);
	}

	/**
	 * Test that an include is replaced by the partial's markup.
	 */
	#[Test]
	public function testAnIncludeIsReplacedByItsPartial(): void
	{
		$this->write('partials/nav.html', '<nav>Menu</nav>');

		$document = $this->include('<header data-webify-include="nav"></header>');

		$header = $document->querySelector('header');

		self::assertNotNull($header);
		self::assertSame('<nav>Menu</nav>', $header->innerHTML);
		self::assertSame('nav', $header->getAttribute('data-webify-include'));
	}

	/**
	 * Test that a partial's own include is inserted before it is, so the page
	 * receives complete nodes.
	 */
	#[Test]
	public function testNestedIncludesAreResolved(): void
	{
		$this->write('partials/outer.html', '<div><span data-webify-include="inner"></span></div>');
		$this->write('partials/inner.html', '<b>Inner</b>');

		$document = $this->include('<section data-webify-include="outer"></section>');

		self::assertSame(
			'<div><span data-webify-include="inner"><b>Inner</b></span></div>',
			$document->querySelector('section')?->innerHTML
		);
	}

	/**
	 * Test that a partial destined for a table keeps its row tags, because it
	 * is read in the position it will occupy.
	 */
	#[Test]
	public function testAPartialKeepsTagsInAPositionalContext(): void
	{
		$this->write('partials/row.html', '<td>One</td><td>Two</td>');

		$document = HTMLDocument::createFromString(
			'<!DOCTYPE html><html><head></head><body><table><tbody>'
			. '<tr data-webify-include="row"></tr></tbody></table></body></html>',
			LIBXML_NOERROR
		);

		$this->includer()->includeInto($document, new NodeOrigin());

		self::assertSame(2, $document->querySelectorAll('tbody td')->length);
	}

	/**
	 * Test that a template carrier is replaced by the partial's nodes, so an
	 * include can supply a head tag without a wrapper element.
	 */
	#[Test]
	public function testATemplateCarrierIsReplacedByThePartial(): void
	{
		$this->write('partials/meta.html', '<meta name="robots" content="noindex">');

		$document = $this->include('<template data-webify-include="meta"></template>');

		self::assertSame('noindex', $document->querySelector('meta[name="robots"]')?->getAttribute('content'));
		self::assertNull($document->querySelector('template'));
	}

	/**
	 * Test that a partial that is not there is reported as a missing partial
	 * naming the name the author wrote.
	 */
	#[Test]
	public function testAMissingPartialIsReported(): void
	{
		$this->expectException(TemplateNotFoundException::class);
		$this->expectExceptionMessageIsOrContains('gone');

		$this->include('<header data-webify-include="gone"></header>');
	}

	/**
	 * Test that a partial including itself is refused instead of hanging the
	 * request.
	 */
	#[Test]
	public function testAnIncludeCycleIsRefused(): void
	{
		$this->write('partials/one.html', '<div data-webify-include="two"></div>');
		$this->write('partials/two.html', '<div data-webify-include="one"></div>');

		$this->expectException(TemplateBindingException::class);
		$this->expectExceptionMessageIsOrContains('one');

		$this->include('<section data-webify-include="one"></section>');
	}

	/**
	 * Test that partials may not include one another without limit.
	 */
	#[Test]
	public function testIncludesDeeperThanTheLimitAreRefused(): void
	{
		// A chain of 18 partials, each including the next: deep enough to pass
		// the limit of 16 and be named as an error.
		for ($index = 0; 18 > $index; ++$index) {
			$this->write(
				sprintf('partials/level%d.html', $index),
				sprintf('<div data-webify-include="level%d"></div>', $index + 1)
			);
		}

		$this->expectException(TemplateBindingException::class);
		$this->expectExceptionMessageIsOrContains('16');

		$this->include('<section data-webify-include="level0"></section>');
	}

	/**
	 * Test that a name that would leave the partials folder is refused rather
	 * than resolved.
	 */
	#[Test]
	public function testANameThatClimbsIsRefused(): void
	{
		$this->expectException(TemplateBindingException::class);

		$this->include('<section data-webify-include="../secret"></section>');
	}

	/**
	 * Test that a name with a leading slash is refused: it addresses something
	 * else than a partial.
	 */
	#[Test]
	public function testALeadingSlashIsRefused(): void
	{
		$this->expectException(TemplateBindingException::class);

		$this->include('<section data-webify-include="/nav"></section>');
	}

	/**
	 * Test that the suffix is refused, because the includer appends it.
	 */
	#[Test]
	public function testAnHtmlSuffixIsRefused(): void
	{
		$this->expectException(TemplateBindingException::class);

		$this->include('<section data-webify-include="nav.html"></section>');
	}

	/**
	 * Test that a partial's `assets/…` reference is rewritten against the
	 * package that wrote the partial, not the page it lands in.
	 */
	#[Test]
	public function testAPartialsAssetsAreRewrittenAgainstItsOwnPackage(): void
	{
		$this->write('partials/logo.html', '<img src="assets/img/logo.png" alt="">');

		$document = $this->include('<div data-webify-include="logo"></div>');

		self::assertSame('/assets/canvas/img/logo.png', $document->querySelector('img')?->getAttribute('src'));
	}

	/**
	 * Inserts the includes of the given body markup and returns the document.
	 */
	private function include(string $markup): HTMLDocument
	{
		$document = HTMLDocument::createFromString(
			'<!DOCTYPE html><html><head></head><body>' . $markup . '</body></html>',
			LIBXML_NOERROR
		);

		$this->includer()->includeInto($document, new NodeOrigin());

		return $document;
	}

	/**
	 * The includer under test, reading partials from the temporary folder.
	 */
	private function includer(): PartialIncluder
	{
		$resolver = self::createStub(ResolverInterface::class);
		$resolver->method('resolveView')->willReturnCallback(
			function (string $path, string $suffix): ResolvedTemplate {
				$relative = $path . $suffix;
				$file     = $this->dir . '/' . $relative;

				if (!file_exists($file)) {
					throw TemplateNotFoundException::forView($path);
				}

				return new ResolvedTemplate(
					new TemplateSource($this->dir, $this->assets),
					$file,
					$relative
				);
			}
		);

		$pipeline = self::createStub(PipelineInterface::class);
		$pipeline->method('has')->willReturn(true);
		$pipeline->method('url')->willReturnCallback(
			static fn (AssetsInterface $provider, string $path): string => '/assets/canvas/' . $path
		);

		return new PartialIncluder(
			$resolver,
			new DocumentParser(),
			new AssetReferenceRewriter($pipeline)
		);
	}

	/**
	 * Writes a file inside the temporary folder.
	 */
	private function write(string $name, string $contents): void
	{
		file_put_contents($this->dir . '/' . $name, $contents);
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
