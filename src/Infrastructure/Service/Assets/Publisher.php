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

use FilesystemIterator;
use RecursiveCallbackFilterIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use Symfony\Component\Filesystem\Exception\IOException;
use Symfony\Component\Filesystem\Filesystem;
use Webify\Base\Application\Service\ConfigInterface;
use Webify\Base\Infrastructure\Contract\Assets\PublisherInterface;
use Webify\Base\Infrastructure\Contract\Provider\AssetsInterface;
use Webify\Base\Infrastructure\Exception\AssetPublishException;
use Webify\Base\Infrastructure\ValueObject\Assets\Owner;

use function file_get_contents;
use function hash;
use function implode;
use function in_array;
use function is_dir;
use function is_file;
use function rtrim;
use function sort;
use function str_starts_with;
use function strtolower;

/**
 * Asset publisher service.
 *
 * Publishes the assets declared by an {@see AssetsInterface} into the
 * public webroot under `public/assets/<directory>/`, the directory named by
 * the owner's id (see {@see Owner}). The provider supplies its stable id,
 * so republishing an unchanged source tree is a no-op.
 *
 * To never serve stale or partial assets, the source directory is fingerprinted
 * on every publish call. An existing target directory is only trusted when it
 * carries a completion marker matching the current fingerprint; a missing,
 * partial or stale target is reconciled by mirroring the source on top of it
 * (pruning files that no longer exist in the source).
 *
 * Nothing executable is deliberately written into the webroot, where a visitor
 * on a PHP-enabled host could request it: an owner's `assets.php` declares its
 * import map and is never mirrored, files with an executable extension
 * (`.php`, `.phtml`, `.phar`, `.cgi`, `.sh`, `.py`, …) are skipped, and
 * dotfiles (source-control metadata, editor settings, `.env`) stay out of the
 * published tree. A dot-*directory* is not excluded, because only a *file* can
 * be executed by a web server: an owner is free to ship a legitimate asset
 * inside a dot-prefixed directory.
 */
final class Publisher implements PublisherInterface
{
	/**
	 * Name of the marker file written after a full mirror completed.
	 */
	private const string COMPLETION_MARKER = '.webify-assets-completed';

	/**
	 * Hashing algorithm used to fingerprint the source directory contents.
	 */
	private const string DIGEST_ALGO = 'sha256';

	/**
	 * Extensions whose files are never mirrored into the webroot.
	 *
	 * A PHP-enabled host executes `.php` and friends when they are requested, so
	 * publishing one would turn an asset tree into a remote execution surface.
	 * The list errs on the side of refusing: an extension that legitimately
	 * serves a file with one of these extensions can rename it.
	 *
	 * @var list<string>
	 */
	private const array EXECUTABLE_EXTENSIONS = [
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

	/**
	 * The set of owner ids that have been published during this request.
	 *
	 * Used to avoid redundant copy operations when {@see publish()} is called
	 * multiple times for the same provider.
	 *
	 * @var array<string, true>
	 */
	private array $written = [];

	public function __construct(
		private readonly ConfigInterface $config,
		private readonly Filesystem $filesystem
	) {}

	/**
	 * {@inheritDoc}
	 */
	public function publish(AssetsInterface $provider): void
	{
		$key = $provider->getId();

		if (isset($this->written[$key])) {
			return;
		}

		$sourcePath = rtrim($provider->getDirectory(), '/');

		if (!is_dir($sourcePath)) {
			throw AssetPublishException::sourceNotFound($sourcePath);
		}

		$targetPath = $this->resolveTargetPath(Owner::fromString($key)->directory());
		$digest     = $this->digest($sourcePath);

		if ($this->isUpToDate($targetPath, $digest)) {
			$this->written[$key] = true;

			return;
		}

		try {
			$this->filesystem->mkdir($targetPath);
		} catch (IOException $exception) {
			throw AssetPublishException::targetNotWritable($targetPath, $exception);
		}

		$this->deleteFiles($sourcePath, $targetPath);

		// The mirror's prune only deletes target files whose origin is gone,
		// so a marker-less target carrying an imports file from an earlier
		// publish survives the mirror — remove it explicitly. At the root is
		// the only level the import map ever reads, and the only level ever
		// shipped.
		$importsPath = $targetPath . DIRECTORY_SEPARATOR . ImportMap::IMPORTS_FILE;

		if (is_file($importsPath)) {
			try {
				$this->filesystem->remove($importsPath);
			} catch (IOException $exception) {
				throw AssetPublishException::targetNotWritable($importsPath, $exception);
			}
		}

		try {
			$this->filesystem->dumpFile(
				$targetPath . DIRECTORY_SEPARATOR . self::COMPLETION_MARKER,
				$digest
			);
		} catch (IOException $exception) {
			throw AssetPublishException::targetNotWritable(
				$targetPath . DIRECTORY_SEPARATOR . self::COMPLETION_MARKER,
				$exception
			);
		}

		$this->written[$key] = true;
	}

	/**
	 * Returns the absolute filesystem path for a published owner directory.
	 */
	private function resolveTargetPath(string $directory): string
	{
		return $this->config->publicPath
			. DIRECTORY_SEPARATOR
			. ConfigInterface::ASSETS_DIR
			. DIRECTORY_SEPARATOR
			. $directory;
	}

	/**
	 * Checks whether the target already holds a full mirror of the given source digest.
	 *
	 * The completion marker guarantees the target was fully mirrored in an
	 * earlier publish; without it, a pre-existing directory could be a partial
	 * mirror from an interrupted deploy and is never trusted.
	 */
	private function isUpToDate(string $targetPath, string $digest): bool
	{
		if (!is_dir($targetPath)) {
			return false;
		}

		$markerPath = $targetPath . DIRECTORY_SEPARATOR . self::COMPLETION_MARKER;

		if (!is_file($markerPath)) {
			return false;
		}

		return (string) file_get_contents($markerPath) === $digest;
	}

	/**
	 * Builds a deterministic content digest of every file under the source directory.
	 *
	 * Relative paths are included and the entries sorted, so renames, removals,
	 * additions and content changes all produce a different digest.
	 */
	private function digest(string $sourcePath): string
	{
		$files = [];

		$iterator = new RecursiveIteratorIterator(
			new RecursiveDirectoryIterator($sourcePath, FilesystemIterator::SKIP_DOTS)
		);

		foreach ($iterator as $file) {
			/** @var SplFileInfo $file */
			if ($file->isFile()) {
				$files[] = $iterator->getSubPathname() . ':' . (string) file_get_contents($file->getPathname());
			}
		}

		sort($files);

		return hash(self::DIGEST_ALGO, implode('|', $files));
	}

	/**
	 * Prunes files that no longer exist in the source and `override` refreshes existing ones,
	 * so a stale or partial target is fully reconciled with the source. The filtered iterator copies
	 * the source while excluding the imports file and anything unsafe to
	 * serve (dotfiles and executable extensions); directories are
	 * visited self-first so they exist before their contents.
	 *
	 * @throws AssetPublishException
	 */
	private function deleteFiles(string $sourcePath, string $targetPath): void
	{
		try {
			$this->filesystem->mirror(
				$sourcePath,
				$targetPath,
				new RecursiveIteratorIterator(
					new RecursiveCallbackFilterIterator(
						new RecursiveDirectoryIterator($sourcePath, FilesystemIterator::SKIP_DOTS),
						static function (SplFileInfo $entry): bool {
							if (!$entry->isFile()) {
								return true;
							}

							$filename = $entry->getFilename();

							// Never mirror the imports declaration file.
							if (ImportMap::IMPORTS_FILE === $filename) {
								return false;
							}

							// Exclude dotfiles.
							if (str_starts_with($filename, '.')) {
								return false;
							}

							// Exclude common executable/script extensions from
							// being published into the webroot.
							return !in_array(
								strtolower($entry->getExtension()),
								self::EXECUTABLE_EXTENSIONS,
								true
							);
						}
					),
					RecursiveIteratorIterator::SELF_FIRST
				),
				['delete' => true, 'override' => true]
			);
		} catch (IOException $exception) {
			throw AssetPublishException::copyFailed($sourcePath, $targetPath, $exception);
		}
	}
}
