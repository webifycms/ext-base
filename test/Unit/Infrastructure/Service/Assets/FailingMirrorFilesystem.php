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
 * A Filesystem subclass that always fails on mirror.
 *
 * @internal
 */
final class FailingMirrorFilesystem extends Filesystem
{
	/**
	 * {@inheritDoc}
	 *
	 * @param mixed        $iterator the iterator
	 * @param array<mixed> $options  the mirror options
	 */
	public function mirror(string $originDir, string $targetDir, mixed $iterator = null, array $options = []): void
	{
		throw new IOException('mirror failed');
	}
}
