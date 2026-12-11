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

use JsonException;
use Webify\Base\Infrastructure\Contract\Assets\{ImportMapInterface,
	OwnerRegistryInterface,
	PipelineInterface,
};
use Webify\Base\Infrastructure\Contract\Provider\AssetsInterface;
use Webify\Base\Infrastructure\Exception\{AssetNotFoundException,
	InvalidAssetImportsException,
	InvalidAssetNameException,};
use Webify\Base\Infrastructure\ValueObject\Assets\Name;

use function file_get_contents;
use function is_array;
use function is_file;
use function is_string;
use function json_decode;
use function json_encode;
use function ksort;
use function rtrim;

/**
 * The import map, built by combining the `imports.json` files of every owner.
 *
 * Each owner may put a list of bare names and where they point in a file
 * called `imports.json` inside its assets source folder. That file is read
 * from the source folder, not from `public/assets/`, and it is never copied
 * into the published webroot.
 *
 * The owners are asked in the same order as files are looked for: the first
 * owner to declare a bare name wins, so the application can replace one an
 * extension declared, and a theme can replace one the default theme declared.
 * Each target is looked up against the owner that declared it (it is a path
 * relative to that owner's published folder), and checked through the same
 * pipeline as other files. If a declared target was never published, this
 * fails loudly rather than giving out a broken name.
 */
final class ImportMap implements ImportMapInterface
{
	/**
	 * The name of the file that holds declarations, inside an owner's source
	 * assets folder. This file is read from source, not from the served folder,
	 * and the publisher must keep it out of the webroot.
	 */
	public const string IMPORTS_FILE = 'imports.json';

	/**
	 * The built map, kept for the rest of this request.
	 */
	private ?string $rendered = null;

	public function __construct(
		private readonly OwnerRegistryInterface $owners,
		private readonly PipelineInterface $pipeline
	) {}

	/**
	 * {@inheritDoc}
	 */
	public function render(): string
	{
		return $this->rendered ??= $this->build();
	}

	/**
	 * Builds the merged map as JSON, or an empty string when nothing is declared.
	 *
	 * Only the JSON is built here. The injector makes the script element, so a
	 * page does not have to parse the map back out of HTML before adding it.
	 *
	 * @throws AssetNotFoundException       when a declared target is not published
	 * @throws InvalidAssetImportsException when a declaration file is malformed
	 */
	private function build(): string
	{
		/** @var array<string, array{AssetsInterface, string}> $imports */
		$imports = [];

		foreach ($this->owners->ladder() as $owner) {
			foreach ($this->readImports($owner) as $specifier => $target) {
				// The first owner to declare a name wins.
				$imports[$specifier] ??= [$owner, $target];
			}
		}

		if ([] === $imports) {
			return '';
		}

		$resolved = [];

		foreach ($imports as $specifier => [$owner, $target]) {
			if (!$this->pipeline->has($owner, $target)) {
				throw AssetNotFoundException::missingFromOwner($target, $owner->getId());
			}

			$resolved[$specifier] = $this->pipeline->url($owner, $target);
		}

		ksort($resolved);

		return json_encode(
			['imports' => $resolved],
			\JSON_HEX_TAG | \JSON_HEX_AMP | \JSON_THROW_ON_ERROR
		);
	}

	/**
	 * Reads and checks one owner's declarations.
	 *
	 * @return array<string, string> the names and the paths they point to, relative to the owner's published folder
	 *
	 * @throws InvalidAssetImportsException when the file does not hold the expected shape
	 */
	private function readImports(AssetsInterface $owner): array
	{
		$file = rtrim($owner->getDirectory(), '/') . '/' . self::IMPORTS_FILE;

		if (!is_file($file)) {
			return [];
		}

		$contents = file_get_contents($file);

		if (false === $contents) {
			throw InvalidAssetImportsException::invalidShape($file);
		}

		try {
			$data = json_decode($contents, true, 512, \JSON_THROW_ON_ERROR);
		} catch (JsonException) {
			throw InvalidAssetImportsException::invalidShape($file);
		}

		if (!is_array($data)) {
			throw InvalidAssetImportsException::invalidShape($file);
		}

		$imports = $data['imports'] ?? [];

		if (!is_array($imports)) {
			throw InvalidAssetImportsException::invalidShape($file);
		}

		$validated = [];

		foreach ($imports as $specifier => $target) {
			if (!is_string($specifier) || '' === $specifier || !is_string($target) || '' === $target) {
				throw InvalidAssetImportsException::invalidShape($file);
			}

			// A target must be a path relative to the owner's published folder,
			// not pinned to another owner and not able to climb out of it. The
			// reason is folded into the "wrong shape" error so the author knows
			// which file to fix.
			try {
				$name = Name::fromString($target);
			} catch (InvalidAssetNameException) {
				throw InvalidAssetImportsException::invalidShape($file);
			}

			if (null !== $name->pinnedOwner()) {
				throw InvalidAssetImportsException::invalidShape($file);
			}

			$validated[$specifier] = $name->path();
		}

		// Checked per file so a failure to turn the map into text names the
		// file that caused it.
		if (false === json_encode($validated)) {
			throw InvalidAssetImportsException::encodingFailed($file);
		}

		return $validated;
	}
}
