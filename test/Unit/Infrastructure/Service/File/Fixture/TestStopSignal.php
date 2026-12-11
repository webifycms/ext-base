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

namespace Webify\Base\Test\Unit\Infrastructure\Service\File\Fixture;

use Closure;
use Webify\Base\Infrastructure\Contract\Signal\StopSignalInterface;

/**
 * Stands in for Ctrl+C so a watch can be tested without waiting for a person.
 *
 * A watch reads the folders once before it starts, so a test that wants a
 * change to be noticed has to make it after that first read and before the
 * next one; that is what the work given here does.
 */
final class TestStopSignal implements StopSignalInterface
{
	private int $checks = 0;

	/**
	 * @param int                  $stopsAt          the check that answers "stop", counted from one
	 * @param null|Closure(): void $beforeFirstCheck the change to make once the
	 *                                               folders have been read for the first time
	 */
	public function __construct(
		private readonly int $stopsAt,
		private readonly ?Closure $beforeFirstCheck = null,
	) {}

	/**
	 * Nothing to listen for: the test decides when to stop.
	 */
	public function listen(): void {}

	/**
	 * {@inheritDoc}
	 */
	public function requested(): bool
	{
		++$this->checks;

		if (1 === $this->checks && null !== $this->beforeFirstCheck) {
			($this->beforeFirstCheck)();
		}

		return $this->checks >= $this->stopsAt;
	}
}
