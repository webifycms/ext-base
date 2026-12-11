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

namespace Webify\Base\Infrastructure\Contract\File;

use SplFileInfo;

/**
 * Reports when files inside the folders it is given are added, edited or
 * removed.
 *
 * It knows nothing about what the files are for: it reads the folders again
 * after a short wait and says that something changed, leaving the decision of
 * what to do about it to whoever asked.
 */
interface WatcherInterface
{
	/**
	 * Calls `$onChange` every time a watched file changes, until the process is
	 * asked to stop.
	 *
	 * @param list<string>                     $directories the folders to watch
	 * @param callable(): void                 $onChange    what to do when a change is found
	 * @param null|callable(SplFileInfo): bool $isWatched   which files count as a change;
	 *                                                      every file counts when nothing is given
	 */
	public function watch(array $directories, callable $onChange, ?callable $isWatched = null): void;
}
