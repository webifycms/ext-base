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

namespace Webify\Base\Infrastructure\Service\Signal;

use Webify\Base\Infrastructure\Contract\Signal\StopSignalInterface;

use function function_exists;

/**
 * Remembers that Ctrl+C, or a request to end the process, was pressed.
 *
 * The press itself kills nothing: the work in progress reads this and decides
 * when it is safe to stop, which is what keeps a half-copied folder from being
 * left behind.
 */
final class StopSignal implements StopSignalInterface
{
	/**
	 * Turns on at the first press and stays on, so a second press cannot undo
	 * it.
	 */
	private bool $requested = false;

	/**
	 * {@inheritDoc}
	 */
	public function listen(): void
	{
		// Some PHP builds have no signal support at all. There is nothing to
		// listen for then, so the work keeps going until the process is ended.
		if (!function_exists('pcntl_signal') || !function_exists('pcntl_async_signals')) {
			return;
		}

		pcntl_async_signals(true);

		$stop = function (): void {
			$this->requested = true;
		};

		pcntl_signal(SIGINT, $stop);
		pcntl_signal(SIGTERM, $stop);
	}

	/**
	 * {@inheritDoc}
	 */
	public function requested(): bool
	{
		return $this->requested;
	}
}
