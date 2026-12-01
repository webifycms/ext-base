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

use Webify\Base\Application\Service\ConfigInterface;
use Webify\Base\Infrastructure\Contract\Theme\ThemeInterface;
use Webify\Base\Infrastructure\Exception\{InvalidThemeLayoutException, ThemeException};
use Webify\Base\Infrastructure\Service\Theme\Config;

use function dirname;
use function file_exists;
use function file_get_contents;
use function glob;
use function is_array;
use function is_dir;
use function is_string;
use function json_decode;

/**
 * Builds a theme from a configured value.
 *
 * A configured value is a theme **id** or a **directory path** — never a class
 * name. The id is located under the configured themes path by reading each
 * candidate `theme.json` and matching its `id`; the chosen theme's manifest is
 * the single source of theme truth, read and validated exactly once, and the
 * generic {@see Theme} is constructed from it.
 *
 * The manifest declares the layouts the theme offers; {@see Theme} builds them.
 * Nothing about a configured theme is PHP anymore — understanding a theme
 * means reading its manifest, and the factory never branches on shape.
 */
final class ThemeFactory
{
	/**
	 * The id → root map, built once per factory from every theme under the
	 * configured themes path. Themes nobody configured are indexed by their
	 * `id` only and never validated — a broken unconfigured theme must not
	 * break boot.
	 *
	 * @var null|array<string, string>
	 */
	private ?array $themeIndex = null;

	public function __construct(
		private ConfigInterface $config,
		private ThemeManifestValidator $manifestValidator = new ThemeManifestValidator()
	) {}

	/**
	 * Builds a theme for the given configured value.
	 *
	 * @param string $value a theme id or a theme directory path
	 *
	 * @throws ThemeException              when no theme matches the configured
	 *                                     value, or when the manifest cannot be read
	 * @throws InvalidThemeLayoutException when the manifest's layouts are unusable
	 */
	public function fromConfig(string $value): ThemeInterface
	{
		$root = $this->resolveRoot($value);

		return new Theme(new Config($this->readManifest($root)), $root);
	}

	/**
	 * Resolves the configured value to the theme's root directory.
	 *
	 * A directory path resolves directly; anything else is treated as a theme
	 * id and located under the configured themes path.
	 *
	 * @throws ThemeException when no theme with the given id exists
	 */
	private function resolveRoot(string $value): string
	{
		if (is_dir($value)) {
			return $value;
		}

		$root = $this->themeIndex()[$value] ?? null;

		if (null === $root) {
			throw ThemeException::configuredThemeNotFound($value);
		}

		return $root;
	}

	/**
	 * Builds — once — the id → root map of every theme under the themes path.
	 *
	 * @return array<string, string>
	 */
	private function themeIndex(): array
	{
		if (null !== $this->themeIndex) {
			return $this->themeIndex;
		}

		$pattern   = $this->config->themesPath . DIRECTORY_SEPARATOR . '*' . DIRECTORY_SEPARATOR . Theme::MANIFEST_FILE;
		$manifests = false === ($found = glob($pattern)) ? [] : $found;
		$index     = [];

		foreach ($manifests as $manifest) {
			$decoded = json_decode((string) file_get_contents($manifest), true);
			$id      = is_array($decoded) ? ($decoded['id'] ?? null) : null;

			if (is_string($id) && '' !== $id) {
				$index[$id] = dirname($manifest);
			}
		}

		return $this->themeIndex = $index;
	}

	/**
	 * Reads and validates the `theme.json` manifest of a resolved theme root.
	 *
	 * @return array<string, mixed> the parsed manifest data
	 *
	 * @throws ThemeException              when the file is missing or contains invalid JSON
	 * @throws InvalidThemeLayoutException when the manifest's layouts do not describe usable layouts
	 */
	private function readManifest(string $root): array
	{
		$path = $root . DIRECTORY_SEPARATOR . Theme::MANIFEST_FILE;

		if (!file_exists($path)) {
			throw ThemeException::manifestNotFound($path);
		}

		/** @var array<string, mixed> $decoded */
		$decoded = json_decode((string) file_get_contents($path), true);

		if (!is_array($decoded)) {
			throw ThemeException::invalidManifest($path);
		}

		return $this->manifestValidator->validate($decoded, $path, $root);
	}
}
