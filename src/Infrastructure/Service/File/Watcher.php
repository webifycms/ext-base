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

namespace Webify\Base\Infrastructure\Service\File;

use FilesystemIterator;
use RecursiveCallbackFilterIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use Webify\Base\Infrastructure\Contract\File\WatcherInterface;
use Webify\Base\Infrastructure\Contract\Signal\StopSignalInterface;

use function clearstatcache;
use function is_dir;
use function usleep;

/**
 * Notices a file changing by comparing the folders before and after a short
 * wait.
 *
 * A file counts as changed when its size or its edit time moved, which is
 * enough to notice an edit, a new file or a removed one without keeping a copy
 * of the folders. The wait keeps the tool from re-reading everything in a tight
 * loop, which on a large folder would use more of the machine than the work it
 * is watching.
 */
final readonly class Watcher implements WatcherInterface
{
	/**
	 * How long to wait between two looks at the folders. 700 ms answers an
	 * edit quickly without reading the folders thousands of times a second.
	 */
	private const int POLL_INTERVAL_MICROSECONDS = 700000;

	public function __construct(
		private StopSignalInterface $stopSignal,
		private int $pollIntervalMicroseconds = self::POLL_INTERVAL_MICROSECONDS,
	) {}

	/**
	 * {@inheritDoc}
	 */
	public function watch(array $directories, callable $onChange, ?callable $isWatched = null): void
	{
		$this->stopSignal->listen();

		$state = $this->snapshot($directories, $isWatched);

		while (!$this->stopSignal->requested()) {
			$this->wait();

			$newState = $this->snapshot($directories, $isWatched);

			if ($newState === $state) {
				continue;
			}

			$state = $newState;

			$onChange();
		}
	}

	/**
	 * Waits before looking at the folders again.
	 */
	private function wait(): void
	{
		usleep($this->pollIntervalMicroseconds);

		// Sizes and edit times read a moment ago are remembered by PHP, and the
		// remembered values would hide exactly the change being looked for.
		clearstatcache();
	}

	/**
	 * Reads every watched file's size and edit time, keyed by its full path.
	 *
	 * Only files are recorded; a folder is always walked into, because the
	 * question is which files are inside it, not whether it exists.
	 *
	 * @param list<string>                     $directories
	 * @param null|callable(SplFileInfo): bool $isWatched
	 *
	 * @return array<string, array{mtime: int, size: int}>
	 */
	private function snapshot(array $directories, ?callable $isWatched): array
	{
		$state = [];

		foreach ($directories as $directory) {
			if (!is_dir($directory)) {
				continue;
			}

			$iterator = new RecursiveIteratorIterator(
				new RecursiveCallbackFilterIterator(
					new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
					static function (SplFileInfo $entry) use ($isWatched): bool {
						if (!$entry->isFile()) {
							return true;
						}

						return null === $isWatched || $isWatched($entry);
					}
				),
				RecursiveIteratorIterator::SELF_FIRST
			);

			foreach ($iterator as $file) {
				/** @var SplFileInfo $file */
				if (!$file->isFile()) {
					continue;
				}

				$path = $file->getRealPath();

				if (false === $path) {
					continue;
				}

				$mtime = $file->getMTime();
				$size  = $file->getSize();

				if (false === $mtime || false === $size) {
					continue;
				}

				$state[$path] = ['mtime' => $mtime, 'size' => $size];
			}
		}

		return $state;
	}
}
