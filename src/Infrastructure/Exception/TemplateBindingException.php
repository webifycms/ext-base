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

namespace Webify\Base\Infrastructure\Exception;

use RuntimeException;
use Webify\Base\Contract\Exception\TranslatableExceptionInterface;
use Webify\Base\Contract\Translation\ExceptionTranslation;

use function sprintf;

/**
 * Raised when a page's markup asks for something the renderer cannot do.
 *
 * The message always names the file and the line it came from, because a page
 * is assembled from a layout, a template and several partials: without the
 * origin a mistake in a partial reads as a mistake on the page that included
 * it.
 */
final class TemplateBindingException extends RuntimeException implements TranslatableExceptionInterface
{
	/**
	 * Private so that every instance is made by a factory method below, which
	 * attaches the translation key the error page needs.
	 *
	 * @param ExceptionTranslation $translation the translation object for this exception
	 * @param string               $message     the exception message (optional)
	 */
	private function __construct(
		public readonly ExceptionTranslation $translation,
		string $message = ''
	) {
		parent::__construct($message);
	}

	/**
	 * An expression is not in the one form the renderer reads.
	 *
	 * @param string $attribute the attribute holding the expression
	 * @param string $value     the expression as written
	 * @param string $file      the file the expression came from
	 * @param int    $line      the line the expression came from
	 * @param string $reason    what the expression should have looked like
	 */
	public static function malformedExpression(
		string $attribute,
		string $value,
		string $file,
		int $line,
		string $reason
	): self {
		return new self(
			new ExceptionTranslation(
				'base.template',
				'malformed_expression',
				['attribute' => $attribute, 'value' => $value, 'file' => $file, 'line' => $line]
			),
			sprintf(
				'%s="%s" in %s on line %d is not valid: %s',
				$attribute,
				$value,
				$file,
				$line,
				$reason
			)
		);
	}

	/**
	 * A value a page reads does not exist in the data it was given.
	 *
	 * @param string $path the path that was read
	 * @param string $file the file that read it
	 * @param int    $line the line that read it
	 */
	public static function missingValue(string $path, string $file, int $line): self
	{
		return new self(
			new ExceptionTranslation(
				'base.template',
				'missing_value',
				['path' => $path, 'file' => $file, 'line' => $line]
			),
			sprintf('No value for "%s" in %s on line %d', $path, $file, $line)
		);
	}

	/**
	 * A layout's declared data was not supplied to the page.
	 *
	 * The layout is shared chrome, so the requirement names the layout and the
	 * page that forgot it, not just the path a partial happened to read.
	 *
	 * @param string $path   the declared path
	 * @param string $layout the layout that needs it
	 * @param string $file   the page being rendered
	 */
	public static function missingRequiredLayoutData(string $path, string $layout, string $file): self
	{
		return new self(
			new ExceptionTranslation(
				'base.template',
				'missing_required_layout_data',
				['path' => $path, 'layout' => $layout, 'file' => $file]
			),
			sprintf(
				'Layout "%s" needs "%s", but %s did not pass it.',
				$layout,
				$path,
				$file
			)
		);
	}

	/**
	 * Raw HTML was asked for with a value that is not marked as trusted.
	 *
	 * A plain string is refused rather than escaped or trusted, because either
	 * choice would hide the mistake: the author meant markup and got text, or
	 * visitor content would be written into the page unescaped.
	 *
	 * @param string $file the file that asked for the markup
	 * @param int    $line the line that asked for it
	 */
	public static function untrustedHtml(string $file, int $line): self
	{
		return new self(
			new ExceptionTranslation(
				'base.template',
				'untrusted_html',
				['file' => $file, 'line' => $line]
			),
			sprintf(
				'Raw HTML in %s on line %d must be a %s value; a plain string is refused.',
				$file,
				$line,
				'Webify\Base\Contract\Html\SafeHtml'
			)
		);
	}

	/**
	 * A repeat was given something that cannot be walked.
	 *
	 * @param string $path the path that was read
	 * @param string $file the file that repeated it
	 * @param int    $line the line that repeated it
	 */
	public static function notRepeatable(string $path, string $file, int $line): self
	{
		return new self(
			new ExceptionTranslation(
				'base.template',
				'not_repeatable',
				['path' => $path, 'file' => $file, 'line' => $line]
			),
			sprintf(
				'"%s" in %s on line %d is not a list or a collection, so it cannot be repeated.',
				$path,
				$file,
				$line
			)
		);
	}

	/**
	 * An attribute starting with the engine's prefix is not one the engine knows.
	 *
	 * The name is treated as the engine's own so a typo is reported instead of
	 * silently ignored; the cost is that the prefix must stay distinctive.
	 *
	 * @param string $attribute the attribute that was found
	 * @param string $file      the file it was found in
	 * @param int    $line      the line it was found on
	 */
	public static function unknownAttribute(string $attribute, string $file, int $line): self
	{
		return new self(
			new ExceptionTranslation(
				'base.template',
				'unknown_attribute',
				['attribute' => $attribute, 'file' => $file, 'line' => $line]
			),
			sprintf('Unknown template attribute "%s" in %s on line %d', $attribute, $file, $line)
		);
	}

	/**
	 * A template tried to write an attribute that can run code or change the
	 * page without the author seeing it in the markup.
	 *
	 * @param string $target    the attribute that was refused
	 * @param string $attribute the template attribute that asked for it
	 * @param string $file      the file it was found in
	 * @param int    $line      the line it was found on
	 */
	public static function forbiddenBoundAttribute(string $target, string $attribute, string $file, int $line): self
	{
		return new self(
			new ExceptionTranslation(
				'base.template',
				'forbidden_bound_attribute',
				['target' => $target, 'attribute' => $attribute, 'file' => $file, 'line' => $line]
			),
			sprintf(
				'%s in %s on line %d cannot write "%s"; that attribute can run code or change the page.',
				$attribute,
				$file,
				$line,
				$target
			)
		);
	}

	/**
	 * A template tried to write an address the browser could use as code.
	 *
	 * @param string $target    the attribute that would have received the address
	 * @param string $url       the address that was refused
	 * @param string $attribute the template attribute that asked for it
	 * @param string $file      the file it was found in
	 * @param int    $line      the line it was found on
	 */
	public static function unsafeBoundUrl(
		string $target,
		string $url,
		string $attribute,
		string $file,
		int $line
	): self {
		return new self(
			new ExceptionTranslation(
				'base.template',
				'unsafe_bound_url',
				['target' => $target, 'url' => $url, 'attribute' => $attribute, 'file' => $file, 'line' => $line]
			),
			sprintf(
				'%s in %s on line %d tried to write "%s" into "%s"; that address is not allowed.',
				$attribute,
				$file,
				$line,
				$url,
				$target
			)
		);
	}

	/**
	 * A binding was written where the browser keeps markup as plain text.
	 *
	 * A script, style or similar element treats its contents as text, so the
	 * renderer cannot change them without breaking that rule.
	 *
	 * @param string $element the element holding the binding
	 * @param string $file    the file it was found in
	 * @param int    $line    the line it was found on
	 */
	public static function bindingInsideRawTextElement(string $element, string $file, int $line): self
	{
		return new self(
			new ExceptionTranslation(
				'base.template',
				'binding_inside_raw_text_element',
				['element' => $element, 'file' => $file, 'line' => $line]
			),
			sprintf(
				'Bindings cannot be used on or inside <%s> in %s on line %d; its content is not page markup.',
				$element,
				$file,
				$line
			)
		);
	}

	/**
	 * A template tried to write an attribute outside the small set this
	 * template language supports.
	 *
	 * @param string $target    the attribute that was refused
	 * @param string $attribute the template attribute that asked for it
	 * @param string $file      the file it was found in
	 * @param int    $line      the line it was found on
	 */
	public static function unsupportedBoundAttribute(string $target, string $attribute, string $file, int $line): self
	{
		return new self(
			new ExceptionTranslation(
				'base.template',
				'unsupported_bound_attribute',
				['target' => $target, 'attribute' => $attribute, 'file' => $file, 'line' => $line]
			),
			sprintf(
				'%s in %s on line %d cannot write "%s"; that attribute is not in the template language.',
				$attribute,
				$file,
				$line,
				$target
			)
		);
	}

	/**
	 * A partial includes itself, directly or through another partial.
	 *
	 * @param string $partial the partial that closed the circle
	 */
	public static function includeCycle(string $partial): self
	{
		return new self(
			new ExceptionTranslation(
				'base.template',
				'include_cycle',
				['partial' => $partial]
			),
			sprintf('Partial "%s" includes itself.', $partial)
		);
	}

	/**
	 * Partials are nested deeper than the renderer allows.
	 *
	 * @param string $partial the partial that went too deep
	 * @param int    $limit   the deepest nesting the renderer allows
	 */
	public static function includeTooDeep(string $partial, int $limit): self
	{
		return new self(
			new ExceptionTranslation(
				'base.template',
				'include_too_deep',
				['partial' => $partial, 'limit' => $limit]
			),
			sprintf('Partial "%s" is nested deeper than %d levels.', $partial, $limit)
		);
	}

	/**
	 * A partial name is not one the renderer accepts.
	 *
	 * The name is used as a path under `partials/`, so a leading slash, a `..`
	 * segment or an `.html` suffix would leave the folder the name belongs to.
	 *
	 * @param string $partial the name that was refused
	 */
	public static function invalidPartialName(string $partial): self
	{
		return new self(
			new ExceptionTranslation(
				'base.template',
				'invalid_partial_name',
				['partial' => $partial]
			),
			sprintf(
				'Partial name "%s" is not valid: use letters, numbers, "-", "_" and "/", '
				. 'without a leading "/", ".." or a ".html" suffix.',
				$partial
			)
		);
	}

	/**
	 * A value asked to be written as text cannot be turned into text.
	 *
	 * Lists, maps and objects without a string form have no sensible text. The
	 * mistake is reported instead of writing "Array", which would look like a
	 * page working.
	 *
	 * @param string $path the path that was read
	 * @param string $file the file that read it
	 * @param int    $line the line that read it
	 */
	public static function unprintableValue(string $path, string $file, int $line): self
	{
		return new self(
			new ExceptionTranslation(
				'base.template',
				'unprintable_value',
				['path' => $path, 'file' => $file, 'line' => $line]
			),
			sprintf(
				'"%s" in %s on line %d cannot be written as text; give it a text field or a value with a string form.',
				$path,
				$file,
				$line
			)
		);
	}

	/**
	 * A template asked for a partial that does not exist.
	 *
	 * @param string $partial the name that was asked for
	 */
	public static function missingPartial(string $partial): self
	{
		return new self(
			new ExceptionTranslation(
				'base.template',
				'missing_partial',
				['partial' => $partial]
			),
			sprintf('No partial named "%s" exists.', $partial)
		);
	}

	/**
	 * A binding was written inside a `<template>` element.
	 *
	 * The parser hides a template's contents, so the binding would never run.
	 * Refusing it turns "the page quietly ignored this" into a named mistake.
	 *
	 * @param string $file the file it was found in
	 * @param int    $line the line it was found on
	 */
	public static function bindingInsideTemplate(string $file, int $line): self
	{
		return new self(
			new ExceptionTranslation(
				'base.template',
				'binding_inside_template',
				['file' => $file, 'line' => $line]
			),
			sprintf(
				'Bindings cannot be used inside a <template> element (%s on line %d); '
				. 'only an include is allowed there.',
				$file,
				$line
			)
		);
	}

	/**
	 * A template puts both "keep when true" and "keep when false" on one element.
	 *
	 * @param string $file the file it was found in
	 * @param int    $line the line it was found on
	 */
	public static function conflictingConditions(string $file, int $line): self
	{
		return new self(
			new ExceptionTranslation(
				'base.template',
				'conflicting_conditions',
				['file' => $file, 'line' => $line]
			),
			sprintf('An element in %s on line %d has both "if" and "unless".', $file, $line)
		);
	}

	/**
	 * A template puts both kinds of content binding on one element.
	 *
	 * @param string $file the file it was found in
	 * @param int    $line the line it was found on
	 */
	public static function conflictingContent(string $file, int $line): self
	{
		return new self(
			new ExceptionTranslation(
				'base.template',
				'conflicting_content',
				['file' => $file, 'line' => $line]
			),
			sprintf('An element in %s on line %d has both "text" and "html".', $file, $line)
		);
	}

	/**
	 * A fill sits inside another fill and would be moved twice.
	 *
	 * The outer element already carries the whole subtree into its region, so
	 * the inner fill would copy the same markup a second time.
	 *
	 * @param string $region the region the inner fill named
	 * @param string $file   the file the inner fill came from
	 * @param int    $line   the line the inner fill came from
	 */
	public static function nestedFill(string $region, string $file, int $line): self
	{
		return new self(
			new ExceptionTranslation(
				'base.template',
				'nested_fill',
				['region' => $region, 'file' => $file, 'line' => $line]
			),
			sprintf(
				'A fill of "%s" in %s on line %d is inside another fill; move it out so it is placed once.',
				$region,
				$file,
				$line
			)
		);
	}

	/**
	 * A fill sits inside an ordinary element instead of at the page's top level.
	 *
	 * Moving it out would leave an empty wrapper in the page, or move the same
	 * markup twice if the wrapper is also filled.
	 *
	 * @param string $region the region the fill named
	 * @param string $file   the file the fill came from
	 * @param int    $line   the line the fill came from
	 */
	public static function nonTopLevelFill(string $region, string $file, int $line): self
	{
		return new self(
			new ExceptionTranslation(
				'base.template',
				'non_top_level_fill',
				['region' => $region, 'file' => $file, 'line' => $line]
			),
			sprintf(
				'A fill of "%s" in %s on line %d is inside another element; move it to the top level of the page.',
				$region,
				$file,
				$line
			)
		);
	}

	/**
	 * A template fills a region the layout does not offer.
	 *
	 * The element is dropped in production; in development the mistake is
	 * reported because a renamed region would otherwise silently lose content.
	 *
	 * @param string $region the region that was filled
	 * @param string $layout the layout that does not offer it
	 * @param string $file   the template that filled it
	 */
	public static function undeclaredRegion(string $region, string $layout, string $file): self
	{
		return new self(
			new ExceptionTranslation(
				'base.template',
				'undeclared_region',
				['region' => $region, 'layout' => $layout, 'file' => $file]
			),
			sprintf(
				'Layout "%s" has no region "%s", so %s cannot fill it.',
				$layout,
				$region,
				$file
			)
		);
	}

	/**
	 * A page fills nothing and the layout has no place to put its content.
	 *
	 * @param string $layout the layout without a content region
	 * @param string $file   the template that had nowhere to go
	 */
	public static function noContentRegion(string $layout, string $file): self
	{
		return new self(
			new ExceptionTranslation(
				'base.template',
				'no_content_region',
				['layout' => $layout, 'file' => $file]
			),
			sprintf(
				'Layout "%s" has no "content" region, so the page %s has nowhere to appear.',
				$layout,
				$file
			)
		);
	}
}
