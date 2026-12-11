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

namespace Webify\Base\Test\Unit\Infrastructure\Service\Example;

use Psr\Container\ContainerInterface;

/**
 * A bootstrapper that belongs to both web requests and commands, and counts
 * how many times it was run.
 */
final class ExampleSharedCountingBootstrapper implements
	ExampleConsoleBootstrapperCounter,
	ExampleHttpBootstrapperCounter
{
	/**
	 * The number of times this bootstrapper has been run.
	 */
	private int $calls = 0;

	/**
	 * {@inheritDoc}
	 */
	public function bootstrap(ContainerInterface $container): void
	{
		++$this->calls;
	}

	/**
	 * Returns how many times this bootstrapper has been run.
	 */
	public function calls(): int
	{
		return $this->calls;
	}
}
