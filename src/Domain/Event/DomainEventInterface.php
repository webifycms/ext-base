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

namespace Webify\Base\Domain\Event;

use DateTimeImmutable;

/**
 * A note that something happened, for example that a user was registered.
 *
 * Each note says when it happened and what kind of note it is, so that the
 * parts of the system that care can pick out the ones they understand.
 */
interface DomainEventInterface
{
	/**
	 * Returns the date and time the event happened.
	 */
	public function occurredOn(): DateTimeImmutable;

	/**
	 * Returns the name of the event, which is what tells one kind of note from
	 * another.
	 */
	public function eventName(): string;
}
