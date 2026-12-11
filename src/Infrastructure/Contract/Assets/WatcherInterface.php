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

namespace Webify\Base\Infrastructure\Contract\Assets;

use Webify\Base\Application\Assets\PublishAssetsResult;

/**
 * Keeps republishing the site's files while they are being edited.
 *
 * Meant for a development machine: a change is found by reading the folders
 * again after a short wait, so nothing has to be installed to watch files and
 * nothing happens while the site answers a request.
 */
interface WatcherInterface
{
	/**
	 * The folders to watch: every source that publishes files, then any folder
	 * given by hand, leaving out the ones that are not there.
	 *
	 * @param array<string> $directories
	 *
	 * @return list<string>
	 */
	public function roots(array $directories = []): array;

	/**
	 * Republishes after every change until the process is asked to stop.
	 *
	 * Each pass is reported, so the caller can say what happened without this
	 * having to know where the words end up. A failed pass does not end the
	 * watch: the reason is reported and the next change is still picked up,
	 * because one bad file must not leave the person editing without the tool
	 * that would tell them about it.
	 *
	 * @param list<string>                        $roots
	 * @param callable(PublishAssetsResult): void $onPublished
	 * @param callable(string): void              $onFailed
	 */
	public function watch(array $roots, callable $onPublished, callable $onFailed): void;
}
