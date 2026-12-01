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

namespace Webify\Base\Test\Unit\Infrastructure\Container\Example;

use Webify\Base\Infrastructure\Contract\Provider\ServiceInterface;

/**
 * Counts how often the builder asks this provider for its definitions.
 *
 * @internal
 */
final class CountingService implements ServiceInterface
{
	public static int $calls = 0;

	/**
	 * {@inheritDoc}
	 */
	public function getDefinitions(): array
	{
		++self::$calls;

		return ['counted.key' => 'counted.value'];
	}
}
