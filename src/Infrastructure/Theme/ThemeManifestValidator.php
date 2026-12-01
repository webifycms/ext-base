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

namespace Webify\Base\Infrastructure\Theme;

use Dom\HTMLDocument;
use InvalidArgumentException;
use Webify\Base\Infrastructure\Exception\{
	InvalidLayoutIdentifierException,
	InvalidThemeLayoutException,
	ThemeException,
};
use Webify\Base\Infrastructure\Service\Template\Binding\PathExpression;
use Webify\Base\Infrastructure\ValueObject\LayoutIdentifier;

use function array_is_list;
use function array_key_exists;
use function file_exists;
use function in_array;
use function is_array;
use function is_bool;
use function is_file;
use function is_string;
use function rtrim;
use function sprintf;
use function str_contains;
use function str_ends_with;
use function str_starts_with;

/**
 * Validates a theme manifest (`theme.json`) payload.
 *
 * A manifest is considered valid when it declares an `id` and a `name`, each a
 * non-empty string, and — when it offers layouts — describes each one fully.
 * A layout is a contract between the theme and the pages that fill it, so a
 * broken entry is caught here, while the theme is being built, rather than
 * showing up as a page that quietly loses its content.
 *
 * The layout file itself is read, because the manifest and the document must
 * name the same holes. A region marked in only one of them would either receive
 * nothing or lose the content a page sends to it.
 */
final class ThemeManifestValidator
{
	/**
	 * The region that replaces the layout's own title and needs no listing.
	 */
	private const string HEAD_REGION = 'document-head';

	/**
	 * The suffix every layout file carries.
	 */
	private const string SUFFIX = '.html';

	/**
	 * Validates the given theme manifest data.
	 *
	 * @param array<string, mixed> $data the raw `theme.json` data
	 * @param string               $path the manifest file, named in every error
	 * @param string               $root the theme root, used to find layout files
	 *
	 * @return array<string, mixed> the validated manifest data
	 *
	 * @throws ThemeException              when the manifest lacks a valid `id` or `name`
	 * @throws InvalidThemeLayoutException when a layout entry is malformed or its file disagrees with it
	 */
	public function validate(array $data, string $path, string $root): array
	{
		if ($this->isMissingRequiredField($data, 'id') || $this->isMissingRequiredField($data, 'name')) {
			throw ThemeException::invalidManifest($path);
		}

		if (array_key_exists('layouts', $data)) {
			$this->validateLayouts($data['layouts'], $path, $root);
		}

		return $data;
	}

	/**
	 * Checks the layout list as a whole and each entry in it.
	 *
	 * @throws InvalidThemeLayoutException when the list or an entry is unusable
	 */
	private function validateLayouts(mixed $layouts, string $path, string $root): void
	{
		if (!is_array($layouts) || !array_is_list($layouts)) {
			throw InvalidThemeLayoutException::invalidEntry(
				$path,
				'"layouts" must be a list of layout entries.'
			);
		}

		$identifiers = [];
		$defaults    = 0;
		$templates   = rtrim($root, '/') . '/templates';

		foreach ($layouts as $index => $entry) {
			$position = sprintf('layout entry #%d', $index + 1);

			if (!is_array($entry)) {
				throw InvalidThemeLayoutException::invalidEntry($path, $position . ' must be an object.');
			}

			$identifier = $this->identifier($entry, $path, $position);

			if (in_array($identifier, $identifiers, true)) {
				throw InvalidThemeLayoutException::duplicateIdentifier($path, $identifier);
			}

			$identifiers[] = $identifier;
			$file          = $this->file($entry, $path, $identifier, $templates);
			$regions       = $this->regions($entry, $path, $identifier);

			$this->templateTypes($entry, $path, $identifier);
			$this->requiredData($entry, $path, $identifier);
			$this->defaultFlag($entry, $path, $identifier, $defaults);
			$this->checkRegions($file, $regions, $path, $identifier);
		}

		if ([] !== $layouts && 1 !== $defaults) {
			throw InvalidThemeLayoutException::wrongDefaultCount($path, $defaults);
		}
	}

	/**
	 * The entry's identifier, as text, after checking it is a valid slug.
	 *
	 * @param array<mixed> $entry
	 */
	private function identifier(array $entry, string $path, string $position): string
	{
		$identifier = $entry['identifier'] ?? null;

		if (!is_string($identifier) || '' === $identifier) {
			throw InvalidThemeLayoutException::invalidEntry(
				$path,
				$position . ' needs an "identifier" naming the layout.'
			);
		}

		try {
			LayoutIdentifier::fromString($identifier);
		} catch (InvalidLayoutIdentifierException $exception) {
			throw InvalidThemeLayoutException::invalidEntry($path, $position . ': ' . $exception->getMessage());
		}

		return $identifier;
	}

	/**
	 * The entry's layout file, checked to be a real file inside `templates/`.
	 *
	 * The path is refused before it is resolved, so a manifest cannot point at
	 * a file outside the theme — not even one the server happens to hold.
	 *
	 * @param array<mixed> $entry
	 */
	private function file(array $entry, string $path, string $identifier, string $templates): string
	{
		$file = $entry['file'] ?? null;

		if (!is_string($file) || '' === $file) {
			throw InvalidThemeLayoutException::invalidEntry(
				$path,
				sprintf('layout "%s" needs a "file" pointing at its document.', $identifier)
			);
		}

		if (
			str_starts_with($file, '/')
			|| str_starts_with($file, '\\')
			|| str_contains($file, '..')
			|| str_contains($file, '\\')
		) {
			throw InvalidThemeLayoutException::fileOutsideTemplates($path, $identifier, $file);
		}

		if (!str_ends_with($file, self::SUFFIX)) {
			throw InvalidThemeLayoutException::invalidEntry(
				$path,
				sprintf('layout "%s" names "%s"; layout files end with "%s".', $identifier, $file, self::SUFFIX)
			);
		}

		$absolute = $templates . '/' . $file;

		if (!file_exists($absolute) || !is_file($absolute)) {
			throw InvalidThemeLayoutException::missingFile($path, $identifier, $file);
		}

		return $absolute;
	}

	/**
	 * The entry's region names, checked to be a non-empty list of names.
	 *
	 * @param array<mixed> $entry
	 *
	 * @return list<string>
	 */
	private function regions(array $entry, string $path, string $identifier): array
	{
		$regions = $entry['regions'] ?? null;

		if (!is_array($regions) || !array_is_list($regions) || [] === $regions) {
			throw InvalidThemeLayoutException::invalidEntry(
				$path,
				sprintf('layout "%s" needs a non-empty "regions" list.', $identifier)
			);
		}

		$names = [];

		foreach ($regions as $region) {
			if (!is_string($region) || '' === $region) {
				throw InvalidThemeLayoutException::invalidEntry(
					$path,
					sprintf('layout "%s" has a region name that is not text.', $identifier)
				);
			}

			if (!in_array($region, $names, true)) {
				$names[] = $region;
			}
		}

		return $names;
	}

	/**
	 * Checks the optional template types, when the manifest declares them.
	 *
	 * @param array<mixed> $entry
	 */
	private function templateTypes(array $entry, string $path, string $identifier): void
	{
		if (!array_key_exists('templateTypes', $entry)) {
			return;
		}

		$types = $entry['templateTypes'];

		if (!is_array($types) || !array_is_list($types)) {
			throw InvalidThemeLayoutException::invalidEntry(
				$path,
				sprintf('layout "%s": "templateTypes" must be a list of names.', $identifier)
			);
		}

		foreach ($types as $type) {
			if (!is_string($type) || '' === $type) {
				throw InvalidThemeLayoutException::invalidEntry(
					$path,
					sprintf('layout "%s" has a template type that is not text.', $identifier)
				);
			}
		}
	}

	/**
	 * Checks the optional list of values the layout and its partials need.
	 *
	 * Each entry uses the same path form as a binding, so the guard that reads
	 * a page's data can look it up without a second parser. A duplicate would
	 * only report the same missing value twice.
	 *
	 * @param array<mixed> $entry
	 */
	private function requiredData(array $entry, string $path, string $identifier): void
	{
		if (!array_key_exists('requiredData', $entry)) {
			return;
		}

		$paths = $entry['requiredData'];

		if (!is_array($paths) || !array_is_list($paths)) {
			throw InvalidThemeLayoutException::invalidEntry(
				$path,
				sprintf('layout "%s": "requiredData" must be a list of paths.', $identifier)
			);
		}

		$seen = [];

		foreach ($paths as $value) {
			if (!is_string($value) || '' === $value) {
				throw InvalidThemeLayoutException::invalidEntry(
					$path,
					sprintf('layout "%s" has a required data path that is not text.', $identifier)
				);
			}

			try {
				PathExpression::parse($value);
			} catch (InvalidArgumentException) {
				throw InvalidThemeLayoutException::invalidEntry(
					$path,
					sprintf('layout "%s": "%s" is not a valid data path.', $identifier, $value)
				);
			}

			if (in_array($value, $seen, true)) {
				throw InvalidThemeLayoutException::invalidEntry(
					$path,
					sprintf('layout "%s" lists the required path "%s" twice.', $identifier, $value)
				);
			}

			$seen[] = $value;
		}
	}

	/**
	 * Counts the default entry, refusing a flag that is not a boolean.
	 *
	 * @param array<mixed> $entry
	 */
	private function defaultFlag(array $entry, string $path, string $identifier, int &$defaults): void
	{
		if (!array_key_exists('default', $entry)) {
			return;
		}

		if (!is_bool($entry['default'])) {
			throw InvalidThemeLayoutException::invalidEntry(
				$path,
				sprintf('layout "%s": "default" must be true or false.', $identifier)
			);
		}

		if ($entry['default']) {
			++$defaults;
		}
	}

	/**
	 * Checks that the manifest and the layout file name the same regions.
	 *
	 * `document-head` is exempt on both sides: it is the layout's own title and
	 * needs no declaration. A name in either list alone would leave a page with
	 * nowhere to put its markup.
	 *
	 * @param list<string> $declared
	 */
	private function checkRegions(string $file, array $declared, string $path, string $identifier): void
	{
		$document = HTMLDocument::createFromFile($file, LIBXML_NOERROR);
		$marked   = [];

		foreach ($document->querySelectorAll('[data-webify-region]') as $element) {
			$region = $element->getAttribute('data-webify-region');

			if (null === $region || '' === $region || self::HEAD_REGION === $region) {
				continue;
			}

			$marked[] = $region;

			if (!in_array($region, $declared, true)) {
				throw InvalidThemeLayoutException::undeclaredRegion($path, $identifier, $region);
			}
		}

		foreach ($declared as $region) {
			if (!in_array($region, $marked, true)) {
				throw InvalidThemeLayoutException::unmarkedRegion($path, $identifier, $region);
			}
		}
	}

	/**
	 * Determines whether the given manifest field is absent, not a string, or
	 * an empty string.
	 *
	 * @param array<string, mixed> $data  the manifest data
	 * @param string               $field the field name to check
	 */
	private function isMissingRequiredField(array $data, string $field): bool
	{
		$value = $data[$field] ?? null;

		return !is_string($value) || '' === $value;
	}
}
