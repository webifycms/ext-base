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
use Webify\Base\Infrastructure\Contract\Template\ResolverInterface;
use Webify\Base\Infrastructure\Exception\{TemplateBindingException, TemplateNotFoundException};
use Webify\Base\Infrastructure\Service\Assets\AssetReferenceRewriter;

use function count;
use function iterator_to_array;
use function preg_match;
use function str_contains;
use function str_ends_with;
use function str_starts_with;
use function strtoupper;

/**
 * Inserts the partials a page asks for.
 *
 * A partial is shared markup, not a page: a header, a sprite or the admin
 * sidebar. It is looked for through the same sources as a page, so the
 * application can override a theme's partial, but its name always lives under
 * `partials/`, which keeps a partial from addressing a page by accident.
 *
 * Each partial is read in the position it will occupy, so a row partial keeps
 * its `<tr>` inside a table, and its `assets/…` references are rewritten
 * against the package that wrote the partial — a theme's sidebar still finds
 * the theme's files when an extension's page includes it.
 *
 * A partial that includes itself would never finish, so the path of every
 * partial already being inserted is kept, and an include that closes that
 * circle is named as an error rather than allowed to hang the request.
 */
final readonly class PartialIncluder
{
	/**
	 * How deeply partials may include one another.
	 */
	private const int MAX_DEPTH = 16;

	/**
	 * The folder partials live in, under any template source.
	 */
	private const string FOLDER = 'partials/';

	/**
	 * The characters a partial name may contain.
	 */
	private const string NAME_PATTERN = '/^[A-Za-z0-9_-]+(?:\/[A-Za-z0-9_-]+)*$/';

	/**
	 * The suffix every template file carries.
	 */
	private const string SUFFIX = '.html';

	public function __construct(
		private ResolverInterface $resolver,
		private DocumentParser $parser,
		private AssetReferenceRewriter $rewriter,
	) {}

	/**
	 * Replaces every include in the document with the partial it names.
	 *
	 * Nested includes are handled before the partial is inserted, so the nodes
	 * that arrive in the page are already complete. That matters for the
	 * asset rewrite too: the partial's own package must be known while its
	 * nodes still belong to it.
	 *
	 * @param array<string, true> $stack the partial files currently being inserted
	 */
	public function includeInto(HTMLDocument $document, NodeOrigin $origin, array $stack = []): void
	{
		foreach (iterator_to_array($document->querySelectorAll('[data-webify-include]')) as $element) {
			if (!$element instanceof Element || null === $element->parentNode) {
				continue;
			}

			$name = $element->getAttribute('data-webify-include') ?? '';

			$this->insert($document, $element, $name, $origin, $stack);
		}
	}

	/**
	 * Inserts one partial.
	 *
	 * @param array<string, true> $stack
	 */
	private function insert(
		HTMLDocument $document,
		Element $element,
		string $name,
		NodeOrigin $origin,
		array $stack,
	): void {
		$this->assertValidName($name);

		$context = $element->parentNode;

		if (null === $context) {
			return;
		}

		try {
			$partial = $this->resolver->resolveView(self::FOLDER . $name, self::SUFFIX);
		} catch (TemplateNotFoundException) {
			throw TemplateNotFoundException::forPartial($name);
		}

		if (isset($stack[$partial->file])) {
			throw TemplateBindingException::includeCycle($name);
		}

		if (count($stack) >= self::MAX_DEPTH) {
			throw TemplateBindingException::includeTooDeep($name, self::MAX_DEPTH);
		}

		$context  = $element->parentNode;
		$fragment = $this->parser->isPositional($context)
			? $this->parser->fragmentFile($partial->file, $context)
			: $this->parser->document($partial->file);

		$this->rewriter->rewrite($fragment, $partial->source);

		if (null !== $fragment->documentElement) {
			$origin->remember($fragment->documentElement, $partial->file);
		}

		$this->includeInto($fragment, $origin, $stack + [$partial->file => true]);

		$nodes = $this->parser->nodesFor($fragment, $element);

		if ('TEMPLATE' === strtoupper($element->nodeName)) {
			$imported = $this->importAll($document, $nodes, $origin);

			$element->replaceWith(...$imported);

			return;
		}

		foreach (iterator_to_array($element->childNodes) as $child) {
			$element->removeChild($child);
		}

		foreach ($this->importAll($document, $nodes, $origin) as $node) {
			$element->appendChild($node);
		}
	}

	/**
	 * Copies nodes into the document, carrying their recorded origins.
	 *
	 * @param list<Node> $nodes
	 *
	 * @return list<Node>
	 */
	private function importAll(HTMLDocument $document, array $nodes, NodeOrigin $origin): array
	{
		$imported = [];

		foreach ($nodes as $node) {
			$copy = $this->parser->importNode($document, $node);
			$origin->copy($node, $copy);
			$imported[] = $copy;
		}

		return $imported;
	}

	/**
	 * Refuses a name that could leave the partials folder.
	 *
	 * A partial name is a path under `partials/`, so a leading slash, a `..`
	 * segment, a query string or an `.html` suffix would either address
	 * something else or repeat the suffix. The name is checked here so every
	 * include is treated the same way, whichever file wrote it.
	 */
	private function assertValidName(string $name): void
	{
		if ('' === $name
			|| str_starts_with($name, '/')
			|| str_contains($name, '..')
			|| str_ends_with($name, '.html')
			|| str_contains($name, '?')
			|| str_contains($name, '#')
			|| 1 !== preg_match(self::NAME_PATTERN, $name)) {
			throw TemplateBindingException::invalidPartialName($name);
		}
	}
}
