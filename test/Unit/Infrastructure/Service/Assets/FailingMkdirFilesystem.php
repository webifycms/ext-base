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

namespace Webify\Base\Test\Unit\Infrastructure\Service\Assets;

use Symfony\Component\Filesystem\Exception\IOException;
use Symfony\Component\Filesystem\Filesystem;

/**
 * A Filesystem subclass that always fails on mkdir.
 *
 * @internal
 */
final class FailingMkdirFilesystem extends Filesystem
{
	/**
	 * {@inheritDoc}
	 *
	 * @param iterable<mixed>|string $dirs the directories to create
	 * @param int                    $mode the permission mode
	 */
	public function mkdir(iterable|string $dirs, int $mode = 0o777): void
	{
		throw new IOException('mkdir failed');
	}
}
