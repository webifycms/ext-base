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

namespace Webify\Base\Infrastructure\Service\Template;

use Dom\{Document, Element, HTMLDocument, HTMLElement, Node};
use Webify\Base\Infrastructure\Exception\TemplateNotFoundException;

use function file_exists;
use function file_get_contents;
use function in_array;
use function iterator_to_array;
use function strtoupper;

/**
 * Turns files and pieces of markup into documents the renderer can walk.
 *
 * Three things make this more than a wrapper around the parser. A piece of
 * markup has to be read in the place it will be inserted — inside a table row,
 * a list or the head — or the parser drops the very tags the author wrote. A
 * `<template>` hides its contents from the walker, so wherever the contents
 * matter the caller is handed the elements on either side of the template
 * instead. And the parser's own copying drops a template's contents, so
 * copies made here put them back; a client-side template (Alpine's `x-for`,
 * say) that arrived empty would have nothing to repeat, and repeating
 * nothing is exactly the `<template>` the browser then chokes on.
 */
final readonly class DocumentParser
{
	/**
	 * The elements whose contents the parser reads in a position of their own.
	 *
	 * Inside these, a bare `<tr>`, `<td>` or `<option>` is kept only when the
	 * parser knows what it is inside; read on its own, it would be thrown away.
	 */
	private const array POSITIONAL = [
		'TABLE', 'THEAD', 'TBODY', 'TFOOT', 'TR', 'TD', 'TH',
		'COLGROUP', 'SELECT', 'OPTGROUP', 'OPTION', 'DL',
	];

	/**
	 * Whether markup destined for this node must be read in the node's own
	 * position rather than as an ordinary body fragment.
	 */
	public function isPositional(Node $context): bool
	{
		return in_array($this->contextTag($context), self::POSITIONAL, true);
	}

	/**
	 * Reads a whole file as a document.
	 *
	 * A complete document is read as it is, so its `<head>` and `<body>` land
	 * where the author wrote them and the title's line number survives.
	 *
	 * @throws TemplateNotFoundException when the file cannot be read
	 */
	public function document(string $file): HTMLDocument
	{
		if (!file_exists($file)) {
			throw TemplateNotFoundException::forView($file);
		}

		return HTMLDocument::createFromFile($file, LIBXML_NOERROR);
	}

	/**
	 * Reads a file as a fragment in the position of the given element.
	 *
	 * @param Node $context the element the markup is destined for
	 *
	 * @throws TemplateNotFoundException when the file cannot be read
	 */
	public function fragmentFile(string $file, Node $context): HTMLDocument
	{
		if (!file_exists($file)) {
			throw TemplateNotFoundException::forView($file);
		}

		return $this->fragment((string) file_get_contents($file), $context, $file);
	}

	/**
	 * Reads a piece of markup as a small document of its own.
	 *
	 * The context is the element the markup will be inserted into. When that
	 * element is a `<template>`, the template's parent is used instead, because
	 * the parser does not expose what is inside a template.
	 *
	 * The result holds the parsed nodes in its `<head>` or `<body>`, ready to
	 * be read by the caller.
	 *
	 * @param Node   $context the element the markup is destined for
	 * @param string $file    the file the markup came from, for error messages
	 */
	public function fragment(string $html, Node $context, string $file): HTMLDocument
	{
		$tag = $this->contextTag($context);

		if (in_array($tag, self::POSITIONAL, true)) {
			return $this->positionalFragment($html, $tag);
		}

		// Read as a document, so a partial that starts with `<title>` or
		// `<meta>` lands in the head exactly as an author expects.
		return HTMLDocument::createFromString($html, LIBXML_NOERROR);
	}

	/**
	 * The nodes of a parsed fragment that belong in the destination.
	 *
	 * A normal element in the body receives the fragment's body nodes; an
	 * element in the head, or a `<template>` that stands in the head, receives
	 * its head nodes. An include on a `<template>` may supply either, so both
	 * are returned in document order.
	 *
	 * @return list<Node>
	 */
	public function nodesFor(HTMLDocument $fragment, Node $destination): array
	{
		$head = $fragment->head;
		$body = $fragment->body;

		if (null === $head || null === $body) {
			return [];
		}

		$tag = $this->contextTag($destination);

		if ('TEMPLATE' === strtoupper($destination->nodeName)) {
			return [
				...iterator_to_array($head->childNodes, false),
				...iterator_to_array($body->childNodes, false),
			];
		}

		$container = in_array($tag, ['HEAD', 'HTML'], true) ? $head : $body;

		return iterator_to_array($container->childNodes, false);
	}

	/**
	 * Copies a node into another document, template contents included.
	 *
	 * @param Node $node the node to copy
	 */
	public function importNode(Document $document, Node $node): Node
	{
		$copy = $document->importNode($node, true);
		$this->restoreTemplateContents($node, $copy);

		return $copy;
	}

	/**
	 * Copies a node within its own document, template contents included.
	 */
	public function cloneNode(Node $node): Node
	{
		$copy = $node->cloneNode(true);
		$this->restoreTemplateContents($node, $copy);

		return $copy;
	}

	/**
	 * Puts back the contents a copy lost.
	 *
	 * The parser keeps a template's contents apart from its children, and a
	 * deep copy takes the element but leaves them behind: the copy serialises
	 * as an empty `<template>`, which is not the same element at all once a
	 * browser reads it — `x-for` goes to repeat its first child and there is
	 * none, so Alpine dies on a null node. Restoring through `innerHTML`
	 * re-reads the source's contents in the copy's own place, nested
	 * templates included, because a template inside a template arrives as
	 * part of the outer one's markup.
	 */
	private function restoreTemplateContents(Node $source, Node $copy): void
	{
		$sources = $this->templatesOf($source);

		foreach ($this->templatesOf($copy) as $index => $template) {
			if (isset($sources[$index])) {
				$template->innerHTML = $sources[$index]->innerHTML;
			}
		}
	}

	/**
	 * The template elements a copy can carry contents for, in document order.
	 *
	 * The root itself counts when it is a template, since a query looks only
	 * beneath it. A template inside another template's contents is not listed
	 * separately: it rides along in the outer template's markup.
	 *
	 * @return list<HTMLElement>
	 */
	private function templatesOf(Node $root): array
	{
		if (!$root instanceof Element) {
			return [];
		}

		$templates = [];

		if ($root instanceof HTMLElement && 'TEMPLATE' === strtoupper($root->nodeName)) {
			$templates[] = $root;
		}

		foreach (iterator_to_array($root->querySelectorAll('template')) as $template) {
			if ($template instanceof HTMLElement) {
				$templates[] = $template;
			}
		}

		return $templates;
	}

	/**
	 * Reads markup in the position of the given element, without a document
	 * around it.
	 */
	private function positionalFragment(string $html, string $tag): HTMLDocument
	{
		$fragment = HTMLDocument::createFromString(
			'<!DOCTYPE html><html><head></head><body></body></html>',
			LIBXML_NOERROR
		);

		$body = $fragment->body;

		if (null === $body) {
			return $fragment;
		}

		$container = $fragment->createElement($tag);
		$body->appendChild($container);
		$container->innerHTML = $html;

		// The children are moved out, so the caller sees them in the body and
		// does not have to know which wrapper was used to read them.
		foreach (iterator_to_array($container->childNodes, false) as $child) {
			$body->appendChild($child);
		}

		$body->removeChild($container);

		return $fragment;
	}

	/**
	 * The name of the element whose position decides how markup is read.
	 */
	private function contextTag(Node $context): string
	{
		if ('TEMPLATE' !== strtoupper($context->nodeName)) {
			return strtoupper($context->nodeName);
		}

		$parent = $context->parentNode;

		return null === $parent ? 'BODY' : strtoupper($parent->nodeName);
	}
}
