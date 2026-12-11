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

namespace Webify\Base\Infrastructure\Contract\Signal;

/**
 * Tells work that is meant to keep running, such as a tool that watches files,
 * when the process it runs in has been asked to end.
 *
 * It says nothing about where the request came from: on a console that is
 * Ctrl+C, and anywhere else it is whatever the process is sent. The work asks
 * this instead of ending on the spot, so something half done — a file being
 * copied, for example — can still be finished first.
 */
interface StopSignalInterface
{
	/**
	 * Starts listening for Ctrl+C and for a request to end the process.
	 *
	 * Nothing is set up when the system cannot deliver signals; the job then
	 * simply ends when the process is ended for it, possibly in the middle of
	 * its work.
	 */
	public function listen(): void;

	/**
	 * Whether someone has asked for the job to stop.
	 */
	public function requested(): bool;
}
