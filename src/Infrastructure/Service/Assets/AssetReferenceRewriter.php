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

namespace Webify\Base\Infrastructure\Service\Assets;

use Dom\HTMLDocument;
use Webify\Base\Infrastructure\Contract\Assets\PipelineInterface;
use Webify\Base\Infrastructure\Exception\AssetNotFoundException;
use Webify\Base\Infrastructure\ValueObject\TemplateSource;

use function preg_replace_callback;
use function str_contains;
use function str_starts_with;
use function substr;

/**
 * Turns the asset references a template author wrote into published addresses.
 *
 * A theme's stylesheet lives in the theme's own folder, but the browser is
 * only given the copy the publish command made under `public/assets/`. So a
 * reference starting with `assets/` means "a file of the package that wrote
 * this template" and is replaced with that package's published address, cache
 * marker included. Nothing else is touched: an address that already points
 * somewhere keeps its meaning.
 *
 * Rewriting happens per file, before composition, so a node that later moves
 * from a template into a layout still points at the package that wrote it.
 */
final readonly class AssetReferenceRewriter
{
	/**
	 * The attributes that can name a file to fetch.
	 */
	private const array REFERENCE_ATTRIBUTES = ['src', 'href', 'poster'];

	/**
	 * The attributes that hold a list of file candidates and their descriptors.
	 */
	private const array SET_ATTRIBUTES = ['srcset', 'imagesrcset'];

	/**
	 * The prefix that marks a reference as the writing package's own file.
	 */
	private const string PREFIX = 'assets/';

	/**
	 * Finds only elements that carry a reference this rewriter understands.
	 *
	 * A page has far more elements than references, so looking only at these
	 * attributes keeps a large theme cheap to render.
	 */
	private const string SELECTOR = '[src^="assets/"], [href^="assets/"], [poster^="assets/"], '
		. '[srcset*="assets/"], [imagesrcset*="assets/"]';

	/**
	 * Finds a candidate at the start of a set or just after a comma.
	 *
	 * Replacing only the address leaves the author's commas, spaces and size
	 * descriptors exactly as they were written.
	 */
	private const string SET_CANDIDATE = '~(?:^\s*|,\s*)\Kassets/[^\s,]+~';

	public function __construct(
		private PipelineInterface $pipeline
	) {}

	/**
	 * Rewrites every `assets/…` reference in the document, in place.
	 *
	 * @throws AssetNotFoundException when a reference names a file the source's package does not publish
	 */
	public function rewrite(HTMLDocument $document, TemplateSource $source): void
	{
		foreach ($document->querySelectorAll(self::SELECTOR) as $element) {
			foreach (self::REFERENCE_ATTRIBUTES as $attribute) {
				$value = $element->getAttribute($attribute);

				if (null === $value || !str_starts_with($value, self::PREFIX)) {
					continue;
				}

				$element->setAttribute($attribute, $this->address($value, $source));
			}

			foreach (self::SET_ATTRIBUTES as $attribute) {
				$value = $element->getAttribute($attribute);

				if (null === $value || !str_contains($value, self::PREFIX)) {
					continue;
				}

				$element->setAttribute($attribute, $this->rewriteSet($value, $source));
			}
		}
	}

	/**
	 * Rewrites the `assets/…` candidate addresses in one responsive image set.
	 *
	 * A candidate keeps its own size descriptor, and a candidate that already
	 * points somewhere else keeps its meaning. A missing asset fails here just
	 * as it does for a plain `src`.
	 */
	private function rewriteSet(string $value, TemplateSource $source): string
	{
		return (string) preg_replace_callback(
			self::SET_CANDIDATE,
			fn (array $matches): string => $this->address($matches[0], $source),
			$value
		);
	}

	/**
	 * The published address of one reference.
	 *
	 * The whole reference after the prefix is handed to the pipeline, query
	 * string and fragment included: the pipeline owns the cache marker and
	 * knows how to keep the author's own `?query` and `#fragment` alongside
	 * it. Splitting them here would append them a second time.
	 *
	 * @throws AssetNotFoundException when the source ships no files, or does not ship the named one
	 */
	private function address(string $reference, TemplateSource $source): string
	{
		$assets = $source->assets;

		if (null === $assets) {
			throw AssetNotFoundException::missingFromOwner($reference, 'a package without an assets folder');
		}

		$path = substr($reference, 7);

		if (!$this->pipeline->has($assets, $path)) {
			throw AssetNotFoundException::missingFromOwner($path, $assets->getId());
		}

		return $this->pipeline->url($assets, $path);
	}
}
