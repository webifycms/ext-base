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

use Dom\{Element, HTMLDocument, HTMLElement, Node};
use PHPUnit\Framework\Attributes\{CoversClass, Test, UsesClass};
use PHPUnit\Framework\TestCase;
use Webify\Base\Infrastructure\Exception\TemplateNotFoundException;
use Webify\Base\Infrastructure\Service\Template\{DocumentParser, NodeOrigin};

use function array_diff;
use function array_map;
use function file_put_contents;
use function is_dir;
use function iterator_to_array;
use function mkdir;
use function rmdir;
use function scandir;
use function sys_get_temp_dir;
use function uniqid;
use function unlink;

/**
 * Proves how files and pieces of markup become documents the walker can read.
 *
 * @internal
 */
#[CoversClass(DocumentParser::class)]
#[UsesClass(TemplateNotFoundException::class)]
final class DocumentParserTest extends TestCase
{
	/**
	 * Temporary folder holding the files read by the tests.
	 */
	private string $dir;

	/**
	 * The parser under test.
	 */
	private DocumentParser $parser;

	/**
	 * {@inheritdoc}
	 */
	protected function setUp(): void
	{
		$this->dir = sys_get_temp_dir() . '/webify_document_parser_' . uniqid('', true);

		mkdir($this->dir, 0o755, true);

		$this->parser = new DocumentParser();
	}

	/**
	 * {@inheritdoc}
	 */
	protected function tearDown(): void
	{
		$this->removeDirectory($this->dir);
	}

	/**
	 * Test that a whole file keeps its head and body where the author wrote
	 * them, and the title keeps its line number.
	 */
	#[Test]
	public function testDocumentKeepsTheHeadAndTheBody(): void
	{
		$file = $this->write(
			'page.html',
			"<!DOCTYPE html>\n<html><head><title>A page</title></head><body>"
			. '<p>Body</p></body></html>'
		);

		$document = $this->parser->document($file);

		self::assertSame('A page', $document->title);
		self::assertSame('Body', $document->body?->textContent);
		self::assertSame(2, NodeOrigin::lineOf($this->node($document->querySelector('title'))));
	}

	/**
	 * Test that a file that is not there is reported as a missing view.
	 */
	#[Test]
	public function testDocumentRefusesAMissingFile(): void
	{
		$this->expectException(TemplateNotFoundException::class);

		$this->parser->document($this->dir . '/missing.html');
	}

	/**
	 * Test that a fragment is read as a document, so a leading `<title>`
	 * lands in the head where an author expects it.
	 */
	#[Test]
	public function testFragmentPutsHeadTagsInTheHead(): void
	{
		$document   = HTMLDocument::createFromString(
			'<!DOCTYPE html><html><head></head><body><main></main></body></html>',
			LIBXML_NOERROR
		);
		$context    = $document->querySelector('main');
		$fragment   = $this->parser->fragment('<title>Page</title><p>Body</p>', $this->node($context), 'fragment');

		self::assertSame('Page', $fragment->title);
		self::assertSame('Body', $fragment->body?->textContent);
	}

	/**
	 * Test that a fragment destined for a table row is read inside a row, so
	 * the parser does not drop the very tags the author wrote.
	 */
	#[Test]
	public function testFragmentKeepsTagsInAPositionalContext(): void
	{
		$document = HTMLDocument::createFromString(
			'<!DOCTYPE html><html><head></head><body><table><tbody><tr><td></td></tr></tbody></table></body></html>',
			LIBXML_NOERROR
		);
		$row      = $document->querySelector('tr');
		$fragment = $this->parser->fragment('<td>One</td><td>Two</td>', $this->node($row), 'row');

		self::assertSame('One', $fragment->querySelector('td')?->textContent);

		$cells = $fragment->querySelectorAll('td');

		self::assertCount(2, $cells);
		self::assertSame(['TD', 'TD'], array_map(
			static fn (Node $node): string => $node->nodeName,
			iterator_to_array($cells, false)
		));
	}

	/**
	 * Test that a file is read in the position of the element it will fill.
	 */
	#[Test]
	public function testFragmentFileKeepsAPositionalContext(): void
	{
		$file     = $this->write('row.html', '<td>From a file</td>');
		$document = HTMLDocument::createFromString(
			'<!DOCTYPE html><html><head></head><body><table><tbody><tr></tr></tbody></table></body></html>',
			LIBXML_NOERROR
		);
		$row      = $document->querySelector('tr');
		$fragment = $this->parser->fragmentFile($file, $this->node($row));

		self::assertSame('From a file', $fragment->querySelector('td')?->textContent);
	}

	/**
	 * Test that a missing fragment file is reported as a missing view.
	 */
	#[Test]
	public function testFragmentFileRefusesAMissingFile(): void
	{
		$document = HTMLDocument::createFromString(
			'<!DOCTYPE html><html><head></head><body><main></main></body></html>',
			LIBXML_NOERROR
		);
		$this->expectException(TemplateNotFoundException::class);

		$this->parser->fragmentFile($this->dir . '/missing.html', $this->node($document->querySelector('main')));
	}

	/**
	 * Test that the nodes for a body destination are the fragment's body
	 * nodes, and nothing from the head.
	 */
	#[Test]
	public function testNodesForABodyDestinationAreTheBodyNodes(): void
	{
		$document = $this->document();
		$main     = $document->querySelector('main');

		self::assertNotNull($main);

		$fragment = $this->parser->fragment('<title>Page</title><p>Body</p>', $main, 'fragment');

		$nodes = $this->parser->nodesFor($fragment, $main);

		self::assertCount(1, $nodes);
		self::assertSame('P', $nodes[0]->nodeName);
	}

	/**
	 * Test that a head destination receives the fragment's head nodes.
	 */
	#[Test]
	public function testNodesForAHeadDestinationAreTheHeadNodes(): void
	{
		$fragment = $this->parser->fragment(
			'<title>Page</title><meta name="description" content="Body">',
			$this->node($this->document()->head),
			'fragment'
		);

		$nodes = $this->parser->nodesFor($fragment, $this->node($this->document()->head));

		self::assertSame(['TITLE', 'META'], array_map(
			static fn (Node $node): string => $node->nodeName,
			$nodes
		));
	}

	/**
	 * Test that a template carrier receives both halves, because an include on
	 * a carrier may supply a head tag or a body tag.
	 */
	#[Test]
	public function testNodesForATemplateCarrierIncludeBothHalves(): void
	{
		$document = $this->document();
		$template = $document->createElement('template');
		$this->node($document->body)->appendChild($template);

		$fragment = $this->parser->fragment('<title>Page</title><p>Body</p>', $template, 'fragment');

		$nodes = $this->parser->nodesFor($fragment, $template);

		self::assertSame(['TITLE', 'P'], array_map(
			static fn (Node $node): string => $node->nodeName,
			$nodes
		));
	}

	/**
	 * Test that the parser recognises the elements whose contents it must read
	 * in their own position.
	 */
	#[Test]
	public function testIsPositionalRecognisesTableAndListContexts(): void
	{
		$document = HTMLDocument::createFromString(
			'<!DOCTYPE html><html><head></head><body>'
			. '<table><tbody><tr></tr></tbody></table><dl></dl><p></p></body></html>',
			LIBXML_NOERROR
		);

		self::assertTrue($this->parser->isPositional($this->node($document->querySelector('tr'))));
		self::assertTrue($this->parser->isPositional($this->node($document->querySelector('dl'))));
		self::assertFalse($this->parser->isPositional($this->node($document->querySelector('p'))));
	}

	/**
	 * Test that copying a node into another document keeps what a
	 * `<template>` holds, including a template nested in the first one's
	 * contents: the parser's own copy leaves a template empty behind, and an
	 * empty template is the one Alpine cannot repeat from.
	 */
	#[Test]
	public function testImportNodeKeepsTemplateContents(): void
	{
		$source   = HTMLDocument::createFromString(
			'<body><div><template x-for="app in apps"><a href="#" x-text="app.name"></a>'
			. '<template x-if="app.badge"><b x-text="app.badge"></b></template></template></div></body>',
			LIBXML_NOERROR
		);
		$copy     = $this->parser->importNode($this->document(), $this->node($source->querySelector('div')));
		$template = $copy instanceof Element ? $copy->querySelector('template') : null;

		self::assertInstanceOf(HTMLElement::class, $template);
		self::assertStringContainsString('<a href="#" x-text="app.name">', $template->innerHTML);
		self::assertStringContainsString(
			'<template x-if="app.badge"><b x-text="app.badge"></b></template>',
			$template->innerHTML
		);
	}

	/**
	 * Test that a template copied on its own — the root of the copy, not a
	 * descendant — also keeps its contents.
	 */
	#[Test]
	public function testImportNodeKeepsTheContentsOfARootTemplate(): void
	{
		$source   = HTMLDocument::createFromString(
			'<body><template x-if="shown"><b>Yes</b></template></body>',
			LIBXML_NOERROR
		);
		$template = $this->parser->importNode($this->document(), $this->node($source->querySelector('template')));

		self::assertSame('<b>Yes</b>', $template instanceof HTMLElement ? $template->innerHTML : null);
	}

	/**
	 * Test that cloning within one document keeps template contents too,
	 * because a repeated element is cloned rather than imported.
	 */
	#[Test]
	public function testCloneNodeKeepsTemplateContents(): void
	{
		$document = HTMLDocument::createFromString(
			'<body><div><template x-for="label in labels"><span x-text="label"></span></template></div></body>',
			LIBXML_NOERROR
		);
		$clone    = $this->parser->cloneNode($this->node($document->querySelector('div')));

		self::assertStringContainsString(
			'<template x-for="label in labels"><span x-text="label"></span></template>',
			$document->saveHtml($clone)
		);
	}

	/**
	 * A small document with a body destination.
	 */
	private function document(): HTMLDocument
	{
		return HTMLDocument::createFromString(
			'<!DOCTYPE html><html><head><title>Shell</title></head><body><main></main></body></html>',
			LIBXML_NOERROR
		);
	}

	/**
	 * Asserts an element was found and returns its node.
	 */
	private function node(?Node $node): Node
	{
		self::assertNotNull($node);

		return $node;
	}

	/**
	 * Writes a file inside the temporary folder and returns its path.
	 */
	private function write(string $name, string $contents): string
	{
		$path = $this->dir . '/' . $name;

		file_put_contents($path, $contents);

		return $path;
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
