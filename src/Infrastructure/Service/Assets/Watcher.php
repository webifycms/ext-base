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

use SplFileInfo;
use Throwable;
use Webify\Base\Application\Assets\{ProviderQueryInterface, PublishAssetsAction};
use Webify\Base\Application\Service\ConfigInterface;
use Webify\Base\Infrastructure\Contract\Assets\WatcherInterface;
use Webify\Base\Infrastructure\Contract\File\WatcherInterface as FileWatcherInterface;

use function array_unique;
use function array_values;
use function in_array;
use function is_dir;
use function is_string;
use function ltrim;
use function realpath;
use function rtrim;
use function str_starts_with;
use function strtolower;

/**
 * Republishes the site's files whenever one of the files it publishes is
 * edited.
 *
 * The work of noticing the edit belongs to the file watcher; what is left here
 * is everything that is about assets: which folders the publisher copies from,
 * which files it would copy, and what to do when one of them changes.
 *
 * It never finishes on its own, so it is only ever built by the console
 * command. Putting it on the path a request takes would hang the page it is
 * answering.
 */
final readonly class Watcher implements WatcherInterface
{
	/**
	 * Files the publisher never copies, so editing them cannot change what a
	 * visitor is served and must not cause a republish.
	 *
	 * @var list<string>
	 */
	private const array IGNORED_EXTENSIONS = [
		'php',
		'phtml',
		'phar',
		'cgi',
		'pl',
		'py',
		'sh',
		'bash',
		'zsh',
		'fish',
		'rb',
		'perl',
		'tcl',
		'awk',
	];

	public function __construct(
		private ConfigInterface $config,
		private ProviderQueryInterface $providers,
		private PublishAssetsAction $publishAssets,
		private FileWatcherInterface $files,
	) {}

	/**
	 * {@inheritDoc}
	 */
	public function roots(array $directories = []): array
	{
		$roots = [];

		// The publisher's own list of sources is the one truth about what an
		// edit can change, so extensions are watched too and no source is
		// guessed at.
		foreach ($this->providers->all() as $provider) {
			$root = $this->existingDirectory($provider->getDirectory());

			if (null !== $root) {
				$roots[] = $root;
			}
		}

		foreach ($directories as $directory) {
			if (!is_string($directory) || '' === $directory) {
				continue;
			}

			$root = $this->existingDirectory($this->absolutePath($directory));

			if (null !== $root) {
				$roots[] = $root;
			}
		}

		// The same folder can be named twice — by a source and by hand, or
		// once through a shortcut — and reading it twice only costs time.
		return array_values(array_unique($roots));
	}

	/**
	 * {@inheritDoc}
	 */
	public function watch(array $roots, callable $onPublished, callable $onFailed): void
	{
		$this->files->watch(
			$roots,
			function () use ($onPublished, $onFailed): void {
				try {
					$onPublished(($this->publishAssets)());
				} catch (Throwable $exception) {
					$onFailed($exception->getMessage());
				}
			},
			$this->isCopiedByPublisher(...)
		);
	}

	/**
	 * Whether the publisher would copy this file, and so whether editing it can
	 * change what a visitor is served.
	 *
	 * The import map is read from where it lives every time a page is built, so
	 * it never needs republishing. Dotfiles carry editor and version-control
	 * settings, and a file with a script extension must not be copied because a
	 * web server could run it.
	 */
	private function isCopiedByPublisher(SplFileInfo $file): bool
	{
		$filename = $file->getFilename();

		if (ImportMap::IMPORTS_FILE === $filename) {
			return false;
		}

		if (str_starts_with($filename, '.')) {
			return false;
		}

		return !in_array(strtolower($file->getExtension()), self::IGNORED_EXTENSIONS, true);
	}

	/**
	 * Turns a path given by hand into one that can be read from disk: an
	 * absolute path is used as it is, and a relative one starts from the
	 * application's folder.
	 */
	private function absolutePath(string $path): string
	{
		if (str_starts_with($path, '/') || (isset($path[1]) && ':' === $path[1])) {
			return $path;
		}

		return rtrim($this->config->basePath, '/\\') . DIRECTORY_SEPARATOR . ltrim($path, '/\\');
	}

	/**
	 * The folder a path really names, or null when there is no such folder.
	 *
	 * The answer is made absolute and followed through shortcuts, so the same
	 * folder reached in two ways is one entry, and the paths shown to the
	 * person watching are the ones edited.
	 */
	private function existingDirectory(string $path): ?string
	{
		$resolved = realpath($path);

		if (false === $resolved || !is_dir($resolved)) {
			return null;
		}

		return $resolved;
	}
}
