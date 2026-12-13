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

use Dom\{Element, HTMLDocument, Node};
use Psr\Log\LoggerInterface;
use Webify\Base\Infrastructure\Environment\Environment;
use Webify\Base\Infrastructure\Exception\TemplateBindingException;
use Webify\Base\Infrastructure\ValueObject\ResolvedLayout;

use function in_array;
use function iterator_to_array;
use function sprintf;
use function strtolower;

/**
 * Moves the pieces a template marked into the holes its layout offers.
 *
 * A layout is a complete document with named regions; a template fills them by
 * marking elements with `data-webify-fill`. The filled element moves with its
 * whole subtree, and the layout's own children in that region are preview
 * content and disappear. A template that fills nothing at all fills `content`
 * with its ordinary top-level markup, so the common page needs no wrapper.
 *
 * `document-head` is the one region that replaces rather than fills: the
 * layout marks its own title, and a template that supplies a title, meta tags
 * or a stylesheet link replaces it, so those nodes land directly in the head
 * with no wrapper element around them.
 */
final readonly class RegionComposer
{
	/**
	 * The region that replaces an element in the head instead of filling a container.
	 */
	private const string HEAD_REGION = 'document-head';

	/**
	 * The region a template's ordinary markup falls into when it names none.
	 */
	private const string CONTENT_REGION = 'content';

	public function __construct(
		private Environment $environment,
		private DocumentParser $parser,
		private LoggerInterface $logger,
	) {}

	/**
	 * Fills the layout's regions from the template.
	 *
	 * @param HTMLDocument $document     the layout
	 * @param HTMLDocument $fragment     the template
	 * @param string       $templatePath the template's path, for error messages
	 */
	public function compose(
		HTMLDocument $document,
		HTMLDocument $fragment,
		ResolvedLayout $layout,
		string $templatePath,
		NodeOrigin $origin,
	): void {
		$fills         = $this->collectFills($fragment, $origin);
		$layoutName    = $layout->identifier->toNative();

		$fills = $this->keepDeclaredRegions($fills, $layout, $templatePath);

		$contentRegion = $document->querySelector('[data-webify-region="' . self::CONTENT_REGION . '"]');

		if ([] === ($fills[self::CONTENT_REGION] ?? []) && null !== $contentRegion) {
			$fills[self::CONTENT_REGION] = $this->contentNodes($fragment);
		}

		if ([] === ($fills[self::CONTENT_REGION] ?? []) && null === $contentRegion
			&& $this->environment->isDebugEnabled()) {
			throw TemplateBindingException::noContentRegion($layoutName, $templatePath);
		}

		foreach (iterator_to_array($document->querySelectorAll('[data-webify-region]')) as $region) {
			$name = $region->getAttribute('data-webify-region') ?? '';

			if (self::HEAD_REGION === $name) {
				$this->fillHead($document, $region, $fills[$name] ?? [], $origin);

				continue;
			}

			$this->fillRegion($document, $region, $fills[$name] ?? [], $origin);
		}
	}

	/**
	 * Reads the template's top-level filled elements, grouped by region.
	 *
	 * A fill carries its whole subtree. A fill written inside another element
	 * would either move that wrapper's other children too, or move the same
	 * markup a second time. Those markers are refused while developing and
	 * ignored in production, where the element stays where the author wrote it.
	 *
	 * @return array<string, list<Node>>
	 */
	private function collectFills(HTMLDocument $fragment, NodeOrigin $origin): array
	{
		$fills = [];

		foreach ($fragment->querySelectorAll('[data-webify-fill]') as $element) {
			$name = $element->getAttribute('data-webify-fill') ?? '';

			if ($this->isTopLevelFill($element)) {
				$fills[$name][] = $element;

				continue;
			}

			$this->ignoreFill($element, $name, $origin);
		}

		return $fills;
	}

	/**
	 * Checks that the element is a direct child of the document's head or body.
	 */
	private function isTopLevelFill(Element $element): bool
	{
		$parent = $element->parentNode;

		if (!$parent instanceof Element) {
			return false;
		}

		return in_array(strtolower($parent->nodeName), ['head', 'body'], true);
	}

	/**
	 * Refuses a fill that cannot be moved on its own.
	 *
	 * @param string $region the region the marker named
	 */
	private function ignoreFill(Element $element, string $region, NodeOrigin $origin): void
	{
		[$file, $line] = $this->where($element, $origin);

		if ($this->environment->isDebugEnabled()) {
			throw $this->isInsideFill($element)
				? TemplateBindingException::nestedFill($region, $file, $line)
				: TemplateBindingException::nonTopLevelFill($region, $file, $line);
		}

		$this->logger->warning(sprintf(
			'A fill of "%s" in %s on line %d was ignored because it is not at the top level of the page.',
			$region,
			$file,
			$line
		));
	}

	/**
	 * Checks whether an ancestor already carries the whole subtree elsewhere.
	 */
	private function isInsideFill(Element $element): bool
	{
		$parent = $element->parentNode;

		while (null !== $parent) {
			if ($parent instanceof Element && $parent->hasAttribute('data-webify-fill')) {
				return true;
			}

			$parent = $parent->parentNode;
		}

		return false;
	}

	/**
	 * Drops fills that name a region the layout does not offer.
	 *
	 * In production a stale template must not take a page down, so the
	 * elements are dropped and the miss is logged. While developing the miss is
	 * reported, because a renamed region would otherwise lose content quietly.
	 *
	 * @param array<string, list<Node>> $fills
	 *
	 * @return array<string, list<Node>>
	 */
	private function keepDeclaredRegions(
		array $fills,
		ResolvedLayout $layout,
		string $templatePath,
	): array {
		$layoutName = $layout->identifier->toNative();

		foreach ($fills as $name => $nodes) {
			if (self::HEAD_REGION === $name || in_array($name, $layout->regions, true)) {
				continue;
			}

			if ($this->environment->isDebugEnabled()) {
				throw TemplateBindingException::undeclaredRegion($name, $layoutName, $templatePath);
			}

			$this->logger->warning(
				sprintf(
					'Layout "%s" has no region "%s"; %s fills it, so the content was dropped.',
					$layoutName,
					$name,
					$templatePath
				)
			);

			unset($fills[$name]);
		}

		return $fills;
	}

	/**
	 * Replaces the layout's head element with the template's own metadata.
	 *
	 * @param list<Node> $nodes
	 */
	private function fillHead(HTMLDocument $document, Element $region, array $nodes, NodeOrigin $origin): void
	{
		if ([] === $nodes) {
			return;
		}

		$imported = [];

		foreach ($nodes as $node) {
			$copy       = $this->parser->importNode($document, $node);
			$imported[] = $copy;
			$origin->copy($node, $copy);
		}

		$region->replaceWith(...$imported);
	}

	/**
	 * Empties a region's preview content and appends the template's fills.
	 *
	 * @param list<Node> $nodes
	 */
	private function fillRegion(HTMLDocument $document, Element $region, array $nodes, NodeOrigin $origin): void
	{
		foreach (iterator_to_array($region->childNodes) as $child) {
			$region->removeChild($child);
		}

		foreach ($nodes as $node) {
			$copy = $this->parser->importNode($document, $node);
			$region->appendChild($copy);
			$origin->copy($node, $copy);
		}
	}

	/**
	 * The template's top-level nodes that do not fill a region themselves.
	 *
	 * @return list<Node>
	 */
	private function contentNodes(HTMLDocument $fragment): array
	{
		$body = $fragment->body;

		if (null === $body) {
			return [];
		}

		$nodes = [];

		foreach ($body->childNodes as $child) {
			if ($child instanceof Element && $child->hasAttribute('data-webify-fill')) {
				continue;
			}

			$nodes[] = $child;
		}

		return $nodes;
	}

	/**
	 * The file and line a node came from, falling back to its own line when the
	 * origin was not recorded.
	 *
	 * @return array{0: string, 1: int}
	 */
	private function where(Node $node, NodeOrigin $origin): array
	{
		$known = $origin->origin($node);

		return null === $known
			? ['(unknown file)', NodeOrigin::lineOf($node)]
			: [$known['file'], $known['line']];
	}
}
