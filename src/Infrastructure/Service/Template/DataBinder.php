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
use InvalidArgumentException;
use Psr\Log\LoggerInterface;
use Stringable;
use Traversable;
use Webify\Base\Contract\Html\SafeHtml;
use Webify\Base\Infrastructure\Environment\Environment;
use Webify\Base\Infrastructure\Exception\TemplateBindingException;
use Webify\Base\Infrastructure\Service\Template\Binding\{BoundUrlGuard, PathExpression, ValueReader};

use function array_merge;
use function count;
use function in_array;
use function is_float;
use function is_int;
use function is_string;
use function iterator_to_array;
use function sprintf;
use function str_contains;
use function str_starts_with;
use function strlen;
use function strtolower;
use function substr;
use function trim;

/**
 * Applies the `data-webify-*` attributes to a parsed page.
 *
 * It walks the page once, in document order, and at each element runs the
 * passes in their fixed order: a condition decides whether the element stays,
 * a repeat turns it into one copy per item, and only then are text and
 * attributes written. Doing it element by element, rather than sweeping the
 * whole document once per attribute, is what lets a repeated item's own values
 * be read inside the repeat.
 *
 * Every value comes from the data the page was given; a template never calls
 * PHP. A mistake is loud while developing and quiet in production, except for
 * mistakes that would hide themselves: raw HTML that is not marked as trusted,
 * a partial that cannot be found, and an address the browser could act on.
 */
final readonly class DataBinder
{
	/**
	 * The attributes the engine understands, apart from the `attr-` family.
	 */
	private const array ATTRIBUTES = [
		'data-webify-text',
		'data-webify-html',
		'data-webify-each',
		'data-webify-if',
		'data-webify-unless',
		'data-webify-include',
		'data-webify-region',
		'data-webify-fill',
		'data-webify-preview',
	];

	/**
	 * The prefix every engine attribute starts with.
	 */
	private const string PREFIX = 'data-webify-';

	/**
	 * The prefix that marks an attribute to write.
	 */
	private const string ATTRIBUTE_PREFIX = 'data-webify-attr-';

	/**
	 * Attributes that can run code or change the page on their own.
	 *
	 * @var list<string>
	 */
	private const array FORBIDDEN_ATTRIBUTES = [
		'srcdoc',
		'style',
		'formaction',
		'http-equiv',
	];

	/**
	 * Attribute families whose values are inert in this template language.
	 *
	 * @var list<string>
	 */
	private const array ALLOWED_PREFIXES = ['aria-', 'data-'];

	/**
	 * The inert HTML and SVG attributes a page may write from its data.
	 *
	 * @var list<string>
	 */
	private const array ALLOWED_ATTRIBUTES = [
		'abbr', 'alt', 'autocomplete', 'checked', 'class', 'cols', 'colspan',
		'content', 'cx', 'cy', 'd', 'datetime', 'decoding', 'dir', 'disabled',
		'download', 'fill', 'for', 'height', 'href', 'hreflang', 'id', 'inputmode',
		'lang', 'loading', 'max', 'maxlength', 'min', 'minlength', 'name', 'offset',
		'pattern', 'placeholder', 'points', 'poster', 'preserveaspectratio', 'r',
		'readonly', 'rel', 'required', 'role', 'rows', 'rowspan', 'rx', 'ry',
		'selected', 'size', 'src', 'stop-color', 'stroke', 'stroke-linecap',
		'stroke-linejoin', 'stroke-width', 'tabindex', 'target', 'title', 'transform',
		'type', 'value', 'viewbox', 'width', 'x', 'x1', 'x2', 'xmlns', 'y', 'y1', 'y2',
	];

	/**
	 * Attributes whose values are addresses a browser may follow.
	 *
	 * @var list<string>
	 */
	private const array URL_ATTRIBUTES = ['href', 'src', 'poster'];

	/**
	 * Elements that keep their contents as text instead of page markup.
	 *
	 * @var list<string>
	 */
	private const array RAW_TEXT_ELEMENTS = [
		'iframe', 'noembed', 'noframes', 'noscript', 'plaintext', 'script', 'style', 'xmp',
	];

	public function __construct(
		private Environment $environment,
		private DocumentParser $parser,
		private ValueReader $reader,
		private LoggerInterface $logger,
	) {}

	/**
	 * Applies every attribute to the page.
	 *
	 * @param array<string, mixed> $data the values the page was given
	 */
	public function bind(HTMLDocument $document, array $data, NodeOrigin $origin): void
	{
		$root = $document->documentElement;

		if (null !== $root) {
			$this->bindNode($root, $data, $origin);
		}
	}

	/**
	 * Removes preview content and every trace of the attribute language.
	 *
	 * Both jobs walk the same finished page. Doing them together means a large
	 * document is traversed once here, not once for previews and once again for
	 * attributes.
	 */
	public function cleanup(HTMLDocument $document): void
	{
		foreach (iterator_to_array($document->querySelectorAll('*')) as $element) {
			if ($element->hasAttribute('data-webify-preview')) {
				$element->parentNode?->removeChild($element);

				continue;
			}

			foreach ($this->attributeNames($element) as $name) {
				if (str_starts_with($name, self::PREFIX)) {
					$element->removeAttribute($name);
				}
			}
		}
	}

	/**
	 * Processes one node and everything beneath it.
	 *
	 * @param array<string, mixed> $scope the values visible here
	 */
	private function bindNode(Node $node, array $scope, NodeOrigin $origin): void
	{
		if (!$node instanceof Element) {
			$this->bindChildren($node, $scope, $origin);

			return;
		}

		$tag = strtolower($node->nodeName);

		if (in_array($tag, self::RAW_TEXT_ELEMENTS, true)) {
			$this->refuseBindingsInRawText($node, $origin);

			return;
		}

		if ('template' === $tag) {
			$this->refuseBindingsOnTemplate($node, $origin);

			return;
		}

		$this->refuseUnknownAttributes($node, $origin);

		if (!$this->passesConditions($node, $scope, $origin)) {
			$node->parentNode?->removeChild($node);

			return;
		}

		if ($node->hasAttribute('data-webify-each')) {
			$this->expandRepeat($node, $scope, $origin);

			return;
		}

		$this->applyContent($node, $scope, $origin);
		$this->applyAttributes($node, $scope, $origin);
		$this->bindChildren($node, $scope, $origin);
	}

	/**
	 * Processes the children that are still attached to the node.
	 *
	 * @param array<string, mixed> $scope the values visible here
	 */
	private function bindChildren(Node $node, array $scope, NodeOrigin $origin): void
	{
		foreach (iterator_to_array($node->childNodes) as $child) {
			if ($child->parentNode === $node) {
				$this->bindNode($child, $scope, $origin);
			}
		}
	}

	/**
	 * Keeps or removes an element according to its conditions.
	 *
	 * Both attributes on one element is a mistake: it asks for two answers and
	 * only one can be acted on, so it is reported while developing instead of
	 * silently favouring one.
	 *
	 * @param array<string, mixed> $scope the values visible here
	 */
	private function passesConditions(Element $element, array $scope, NodeOrigin $origin): bool
	{
		$hasIf     = $element->hasAttribute('data-webify-if');
		$hasUnless = $element->hasAttribute('data-webify-unless');

		[$file, $line] = $this->where($element, $origin);

		if ($hasIf && $hasUnless) {
			if ($this->environment->isDebugEnabled()) {
				throw TemplateBindingException::conflictingConditions($file, $line);
			}

			$hasUnless = false;
		}

		if ($hasIf) {
			$result = $this->readPath($element, 'data-webify-if', $scope, $origin);

			return !$result['ok'] || $this->reader->isTruthy($result['value']);
		}

		if ($hasUnless) {
			$result = $this->readPath($element, 'data-webify-unless', $scope, $origin);

			return !$result['ok'] || !$this->reader->isTruthy($result['value']);
		}

		return true;
	}

	/**
	 * Turns a repeated element into one copy per item.
	 *
	 * The copies are inserted before the original and processed in their own
	 * scope, so each one sees its item and the `loop` values. A condition on
	 * the same element was already answered above, against the collection
	 * rather than its items, as the documented order requires.
	 *
	 * @param array<string, mixed> $scope the values visible here
	 */
	private function expandRepeat(Element $element, array $scope, NodeOrigin $origin): void
	{
		[$file, $line] = $this->where($element, $origin);
		$raw           = $element->getAttribute('data-webify-each') ?? '';

		try {
			$repeat = PathExpression::parseRepeat($raw);
		} catch (InvalidArgumentException $exception) {
			if ($this->environment->isDebugEnabled()) {
				throw TemplateBindingException::malformedExpression(
					'data-webify-each',
					$raw,
					$file,
					$line,
					$exception->getMessage()
				);
			}

			$this->bindChildren($element, $scope, $origin);

			return;
		}

		$result = $this->readPath($element, 'data-webify-each', $scope, $origin, $repeat->collection->toNative());

		if (!$result['ok']) {
			$this->bindChildren($element, $scope, $origin);

			return;
		}

		$items = $this->reader->items($result['value']);

		if (null === $items) {
			if ($this->environment->isDebugEnabled()) {
				throw TemplateBindingException::notRepeatable(
					$repeat->collection->toNative(),
					$file,
					$line
				);
			}

			$element->parentNode?->removeChild($element);

			return;
		}

		$parent = $element->parentNode;

		if (null === $parent) {
			return;
		}

		/** @var list<mixed> $list */
		$list    = $items instanceof Traversable ? iterator_to_array($items, false) : $items;
		$total   = count($list);
		$clones  = [];

		foreach ($list as $index => $item) {
			$clone = $this->parser->cloneNode($element);

			if (!$clone instanceof Element) {
				continue;
			}

			$clone->removeAttribute('data-webify-each');
			$clone->removeAttribute('data-webify-if');
			$clone->removeAttribute('data-webify-unless');

			$parent->insertBefore($clone, $element);
			$origin->copy($element, $clone);

			$clones[] = [$clone, $index, $item];
		}

		$parent->removeChild($element);

		foreach ($clones as [$clone, $index, $item]) {
			$itemScope = array_merge($scope, [
				$repeat->itemName => $item,
				'loop'            => [
					'position' => $index + 1,
					'isFirst'  => 0 === $index,
					'isLast'   => $total - 1 === $index,
				],
			]);

			$this->bindNode($clone, $itemScope, $origin);
		}
	}

	/**
	 * Writes an element's text or trusted markup.
	 *
	 * @param array<string, mixed> $scope the values visible here
	 */
	private function applyContent(Element $element, array $scope, NodeOrigin $origin): void
	{
		$hasText = $element->hasAttribute('data-webify-text');
		$hasHtml = $element->hasAttribute('data-webify-html');

		if (!$hasText && !$hasHtml) {
			return;
		}

		[$file, $line] = $this->where($element, $origin);

		if ($hasText && $hasHtml) {
			if ($this->environment->isDebugEnabled()) {
				throw TemplateBindingException::conflictingContent($file, $line);
			}

			$hasHtml = false;
		}

		if ($hasText) {
			$result = $this->readPath($element, 'data-webify-text', $scope, $origin);

			// In production a malformed expression means "ignore this
			// attribute", so the text the author wrote stays as it is.
			if (!$result['ok']) {
				return;
			}

			$value = $this->toText($result['value'], $result['path'], $file, $line);

			$this->clearChildren($element);
			$element->textContent = $value;

			return;
		}

		$result = $this->readPath($element, 'data-webify-html', $scope, $origin);

		if (!$result['ok']) {
			return;
		}

		$value = $result['value'];

		if (null !== $value && !$value instanceof SafeHtml) {
			throw TemplateBindingException::untrustedHtml($file, $line);
		}

		$this->clearChildren($element);

		if ($value instanceof SafeHtml) {
			$fragment = $this->parser->fragment($value->toNative(), $element, $file);
			$document = $element->ownerDocument;

			if (null === $document) {
				return;
			}

			foreach ($this->parser->nodesFor($fragment, $element) as $child) {
				$element->appendChild($this->parser->importNode($document, $child));
			}
		}
	}

	/**
	 * Writes every `data-webify-attr-*` attribute on an element.
	 *
	 * @param array<string, mixed> $scope the values visible here
	 */
	private function applyAttributes(Element $element, array $scope, NodeOrigin $origin): void
	{
		[$file, $line] = $this->where($element, $origin);

		foreach ($this->attributeNames($element) as $name) {
			if (!str_starts_with($name, self::ATTRIBUTE_PREFIX)) {
				continue;
			}

			$target = substr($name, strlen(self::ATTRIBUTE_PREFIX));

			if ('' === $target) {
				if ($this->environment->isDebugEnabled()) {
					throw TemplateBindingException::unknownAttribute($name, $file, $line);
				}

				continue;
			}

			$lowerTarget = strtolower($target);

			if ($this->isForbiddenBoundAttribute($lowerTarget) || $this->isMetaRefreshContent($element, $lowerTarget)) {
				if ($this->environment->isDebugEnabled()) {
					throw TemplateBindingException::forbiddenBoundAttribute($target, $name, $file, $line);
				}

				$this->logger->warning(sprintf(
					'%s in %s on line %d tried to write "%s"; the value was ignored.',
					$name,
					$file,
					$line,
					$target
				));

				continue;
			}

			if (!$this->isSupportedBoundAttribute($lowerTarget)) {
				if ($this->environment->isDebugEnabled()) {
					throw TemplateBindingException::unsupportedBoundAttribute($target, $name, $file, $line);
				}

				$this->logger->warning(sprintf(
					'%s in %s on line %d tried to write "%s"; the value was ignored.',
					$name,
					$file,
					$line,
					$target
				));

				continue;
			}

			$result = $this->readPath($element, $name, $scope, $origin);

			if (!$result['ok']) {
				continue;
			}

			$value = $this->toAttribute($result['value'], $result['path'], $file, $line);

			if (null === $value) {
				$element->removeAttribute($target);

				continue;
			}

			if (in_array($lowerTarget, self::URL_ATTRIBUTES, true)) {
				$checked = BoundUrlGuard::check($value, $lowerTarget);

				if (!$checked['safe']) {
					if ($this->environment->isDebugEnabled()) {
						throw TemplateBindingException::unsafeBoundUrl($target, $checked['value'], $name, $file, $line);
					}

					$this->logger->warning(sprintf(
						'%s in %s on line %d tried to write "%s" into "%s"; the value was ignored.',
						$name,
						$file,
						$line,
						$checked['value'],
						$target
					));

					continue;
				}

				$value = $checked['value'];
			}

			$element->setAttribute($target, $value);
		}
	}

	/**
	 * Checks names that can run code or write another engine attribute.
	 *
	 * Escaping the value does not make an event handler safe, because the
	 * browser reads it as code. A name with a colon or the engine's own prefix
	 * would let a template write outside the small set of page attributes.
	 */
	private function isForbiddenBoundAttribute(string $name): bool
	{
		return str_starts_with($name, 'on')
			|| str_contains($name, ':')
			|| str_starts_with($name, self::PREFIX)
			|| in_array($name, self::FORBIDDEN_ATTRIBUTES, true);
	}

	/**
	 * Refuses the content of a refresh header, which can move the page on its own.
	 *
	 * The header name cannot be bound, but a page can write it in static markup
	 * and then use data to supply the address and delay.
	 */
	private function isMetaRefreshContent(Element $element, string $target): bool
	{
		if ('content' !== $target || 'meta' !== strtolower($element->nodeName)) {
			return false;
		}

		return 'refresh' === trim(strtolower($element->getAttribute('http-equiv') ?? ''));
	}

	/**
	 * Checks that the name is one this template language knows how to write.
	 *
	 * The list keeps responsive image sets out of v1: their values cannot be
	 * rewritten as asset references after binding, so allowing them here would
	 * produce a link to a source file that was never published.
	 */
	private function isSupportedBoundAttribute(string $name): bool
	{
		if (in_array($name, self::ALLOWED_ATTRIBUTES, true)) {
			return true;
		}

		foreach (self::ALLOWED_PREFIXES as $prefix) {
			if (str_starts_with($name, $prefix)) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Reads one attribute's expression from the values in scope.
	 *
	 * A malformed expression and a missing value are both mistakes worth
	 * stopping for while developing. In production the first means "ignore the
	 * attribute" and the second means "the value is empty", which is the
	 * difference between the two flags this returns.
	 *
	 * @param array<string, mixed> $scope the values visible here
	 *
	 * @return array{ok: bool, value: mixed, path: string} `ok` is false when the attribute was ignored
	 */
	private function readPath(
		Element $element,
		string $attribute,
		array $scope,
		NodeOrigin $origin,
		?string $expression = null
	): array {
		[$file, $line] = $this->where($element, $origin);
		$raw           = $expression ?? $element->getAttribute($attribute) ?? '';

		try {
			$path = PathExpression::parse($raw);
		} catch (InvalidArgumentException $exception) {
			if ($this->environment->isDebugEnabled()) {
				throw TemplateBindingException::malformedExpression(
					$attribute,
					$raw,
					$file,
					$line,
					$exception->getMessage()
				);
			}

			return ['ok' => false, 'value' => null, 'path' => $raw];
		}

		$read = $this->reader->read($scope, $path);

		if (!$read['found']) {
			if ($this->environment->isDebugEnabled()) {
				throw TemplateBindingException::missingValue($path->toNative(), $file, $line);
			}

			return ['ok' => true, 'value' => null, 'path' => $path->toNative()];
		}

		return ['ok' => true, 'value' => $read['value'], 'path' => $path->toNative()];
	}

	/**
	 * Refuses an attribute the engine does not know.
	 *
	 * The whole prefix is the engine's own, so a name that looks like one of
	 * ours but is not is nearly always a typo. Reporting it turns a page that
	 * quietly ignored an instruction into a named mistake.
	 */
	private function refuseUnknownAttributes(Element $element, NodeOrigin $origin): void
	{
		[$file, $line] = $this->where($element, $origin);

		foreach ($this->attributeNames($element) as $name) {
			if (!str_starts_with($name, self::PREFIX) || str_starts_with($name, self::ATTRIBUTE_PREFIX)) {
				continue;
			}

			if (in_array($name, self::ATTRIBUTES, true)) {
				continue;
			}

			if ($this->environment->isDebugEnabled()) {
				throw TemplateBindingException::unknownAttribute($name, $file, $line);
			}
		}
	}

	/**
	 * Refuses bindings on a `<template>` carrier.
	 *
	 * The parser hides a template's contents, so a binding there could never
	 * run. Only an include is allowed, because it replaces the carrier itself.
	 */
	private function refuseBindingsOnTemplate(Element $element, NodeOrigin $origin): void
	{
		if (!$this->environment->isDebugEnabled()) {
			return;
		}

		[$file, $line] = $this->where($element, $origin);

		foreach ($this->attributeNames($element) as $name) {
			if (!str_starts_with($name, self::PREFIX) || 'data-webify-include' === $name) {
				continue;
			}

			throw TemplateBindingException::bindingInsideTemplate($file, $line);
		}
	}

	/**
	 * Refuses bindings on a raw-text element or anything inside it.
	 *
	 * A browser keeps these element's contents as text, so a binding there
	 * would either be ignored or have to break that rule to run.
	 */
	private function refuseBindingsInRawText(Element $element, NodeOrigin $origin, ?string $container = null): void
	{
		$container ??= strtolower($element->nodeName);
		$hasBinding = false;

		foreach ($this->attributeNames($element) as $name) {
			if (str_starts_with($name, self::PREFIX)) {
				$hasBinding = true;

				break;
			}
		}

		if ($hasBinding) {
			[$file, $line] = $this->where($element, $origin);

			if ($this->environment->isDebugEnabled()) {
				throw TemplateBindingException::bindingInsideRawTextElement($container, $file, $line);
			}

			$this->logger->warning(sprintf(
				'A binding on or inside <%s> in %s on line %d was ignored; its content is not page markup.',
				$container,
				$file,
				$line
			));
		}

		foreach ($element->childNodes as $child) {
			if ($child instanceof Element) {
				$this->refuseBindingsInRawText($child, $origin, $container);
			}
		}
	}

	/**
	 * Turns a value into the text a page shows.
	 */
	private function toText(mixed $value, string $path, string $file, int $line): string
	{
		if (null === $value || false === $value) {
			return '';
		}

		if (true === $value) {
			return '1';
		}

		if (is_string($value) || is_int($value) || is_float($value) || $value instanceof Stringable) {
			return (string) $value;
		}

		if ($this->environment->isDebugEnabled()) {
			throw TemplateBindingException::unprintableValue($path, $file, $line);
		}

		return '';
	}

	/**
	 * Turns a value into an attribute value, or null when it should be removed.
	 */
	private function toAttribute(mixed $value, string $path, string $file, int $line): ?string
	{
		if (null === $value || false === $value) {
			return null;
		}

		if (true === $value) {
			return '';
		}

		if (is_string($value) || is_int($value) || is_float($value) || $value instanceof Stringable) {
			return (string) $value;
		}

		if ($this->environment->isDebugEnabled()) {
			throw TemplateBindingException::unprintableValue($path, $file, $line);
		}

		return null;
	}

	/**
	 * Removes every child of an element.
	 */
	private function clearChildren(Element $element): void
	{
		foreach (iterator_to_array($element->childNodes) as $child) {
			$element->removeChild($child);
		}
	}

	/**
	 * The names of an element's attributes.
	 *
	 * The DOM reports them as a plain array, so they are narrowed to text here
	 * once instead of every loop having to check again.
	 *
	 * @return list<string>
	 */
	private function attributeNames(Element $element): array
	{
		$names = [];

		foreach ($element->getAttributeNames() as $name) {
			if (is_string($name)) {
				$names[] = $name;
			}
		}

		return $names;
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
