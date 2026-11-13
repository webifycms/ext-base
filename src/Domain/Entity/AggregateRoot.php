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

namespace Webify\Base\Domain\Entity;

use Webify\Base\Domain\Event\DomainEventInterface;

/**
 * The starting point for the main records a package owns, such as a user or an
 * order.
 *
 * A record writes down what happened to it as it changes, for example "a user
 * was registered". The notes are kept on the record until something outside it
 * collects them, which is how the rest of the system learns about the change.
 */
abstract class AggregateRoot
{
	/**
	 * The notes about what has happened, in the order they happened.
	 *
	 * @var DomainEventInterface[]
	 */
	private array $domainEvents = [];

	/**
	 * Returns the notes about what has happened, without clearing them.
	 *
	 * @return DomainEventInterface[]
	 */
	public function getDomainEvents(): array
	{
		return $this->domainEvents;
	}

	/**
	 * Hands back the notes about what has happened and then forgets them.
	 *
	 * Emptying the list is what stops the same note being passed on twice when
	 * the record is saved again later.
	 *
	 * @return DomainEventInterface[]
	 */
	public function releaseDomainEvents(): array
	{
		$events               = $this->domainEvents;
		$this->domainEvents   = [];

		return $events;
	}

	/**
	 * Writes down that something happened on this record.
	 */
	protected function recordDomainEvent(DomainEventInterface $event): void
	{
		$this->domainEvents[] = $event;
	}
}
