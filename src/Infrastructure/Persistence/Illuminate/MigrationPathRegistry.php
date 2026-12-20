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

namespace Webify\Base\Infrastructure\Persistence\Illuminate;

/**
 * Keeps the list of folders where migration files can be found.
 *
 * Extensions add their own folders so the migration runner can run migrations
 * from every enabled extension in one pass.
 */
final class MigrationPathRegistry
{
	/**
	 * @param list<string> $paths folders that contain migration files
	 */
	public function __construct(
		private array $paths = [],
	) {}

	/**
	 * Adds a folder that contains migration files.
	 */
	public function add(string $path): void
	{
		if (!in_array($path, $this->paths, true)) {
			$this->paths[] = $path;
		}
	}

	/**
	 * Returns every registered migration folder.
	 *
	 * @return list<string>
	 */
	public function all(): array
	{
		return $this->paths;
	}
}
