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

namespace Webify\Base\Infrastructure\Service\Html;

use Dom\{Element, HTMLDocument};
use Webify\Base\Contract\Html\{HtmlSanitizerInterface, SafeHtml};
use Webify\Base\Infrastructure\Service\Template\Binding\BoundUrlGuard;

use function explode;
use function implode;
use function in_array;
use function is_string;
use function iterator_to_array;
use function preg_split;
use function str_contains;
use function str_starts_with;
use function strtolower;
use function trim;

/**
 * Removes active markup from a string before it is trusted as HTML.
 *
 * The caller does not have to know which tags or attributes are dangerous.
 *
 * 1. Reads the string as HTML and removes whole elements that can run code,
 *    load another document, or change where relative addresses point.
 * 2. Removes attributes that run code, add styling, or look like an engine
 *    binding, including namespaced names.
 * 3. Removes addresses the browser could follow as code. Image sets are
 *    checked one candidate at a time, because one bad candidate is enough.
 * 4. Returns the remaining body markup as a trusted value.
 */
final readonly class HtmlSanitizer implements HtmlSanitizerInterface
{
	/**
	 * Whole elements that have no safe place in a page written from data.
	 */
	private const string UNSAFE_ELEMENTS = 'applet, base, embed, form, frame, frameset, iframe, math, '
		. 'noembed, noframes, noscript, object, plaintext, script, style, svg, template, xmp';

	/**
	 * Attributes that can run code, restyle the page or start a new document.
	 *
	 * @var list<string>
	 */
	private const array FORBIDDEN_ATTRIBUTES = [
		'background', 'dynsrc', 'formaction', 'http-equiv', 'lowsrc', 'nonce', 'srcdoc', 'style',
	];

	/**
	 * Attributes that hold one address each.
	 *
	 * @var list<string>
	 */
	private const array URL_ATTRIBUTES = [
		'action', 'background', 'cite', 'data', 'href', 'longdesc', 'poster', 'src',
	];

	/**
	 * Attributes that hold a comma-separated list of addresses.
	 *
	 * @var list<string>
	 */
	private const array SET_ATTRIBUTES = ['imagesrcset', 'srcset'];

	public function sanitize(string $html): SafeHtml
	{
		$document = HTMLDocument::createFromString($html, LIBXML_NOERROR);

		foreach (iterator_to_array($document->querySelectorAll(self::UNSAFE_ELEMENTS)) as $element) {
			$element->parentNode?->removeChild($element);
		}

		foreach (iterator_to_array($document->querySelectorAll('*')) as $element) {
			if (!$element instanceof Element) {
				continue;
			}

			foreach ($element->getAttributeNames() as $name) {
				if (!is_string($name)) {
					continue;
				}

				$this->cleanAttribute($element, $name);
			}
		}

		$body = $document->body;

		if (null === $body) {
			return SafeHtml::fromString('');
		}

		return SafeHtml::fromString($body->innerHTML);
	}

	/**
	 * Removes or cleans one attribute on an element that survived the first sweep.
	 */
	private function cleanAttribute(Element $element, string $name): void
	{
		$lower = strtolower($name);

		if (str_starts_with($lower, 'on')
			|| str_starts_with($lower, 'data-webify-')
			|| str_contains($lower, ':')
			|| in_array($lower, self::FORBIDDEN_ATTRIBUTES, true)
		) {
			$element->removeAttribute($name);

			return;
		}

		if (in_array($lower, self::URL_ATTRIBUTES, true)) {
			$checked = BoundUrlGuard::check($element->getAttribute($name) ?? '', $lower);

			if (!$checked['safe']) {
				$element->removeAttribute($name);

				return;
			}

			$element->setAttribute($name, $checked['value']);

			return;
		}

		if (in_array($lower, self::SET_ATTRIBUTES, true)) {
			$this->cleanAddressSet($element, $name);
		}
	}

	/**
	 * Keeps only image-set candidates whose addresses are safe to follow.
	 *
	 * A single unsafe candidate is enough to remove the whole set, because a
	 * browser may choose that candidate instead of the safe ones.
	 */
	private function cleanAddressSet(Element $element, string $name): void
	{
		$value   = $element->getAttribute($name) ?? '';
		$cleaned = [];

		foreach (explode(',', $value) as $candidate) {
			$parts = preg_split('/\s+/', trim($candidate), 2);

			if (false === $parts || [] === $parts || '' === $parts[0]) {
				continue;
			}

			$checked = BoundUrlGuard::check($parts[0], 'src');

			if (!$checked['safe']) {
				$element->removeAttribute($name);

				return;
			}

			$parts[0]  = $checked['value'];
			$cleaned[] = implode(' ', $parts);
		}

		$element->setAttribute($name, implode(', ', $cleaned));
	}
}
