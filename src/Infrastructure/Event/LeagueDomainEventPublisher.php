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

namespace Webify\Base\Infrastructure\Event;

use Psr\EventDispatcher\EventDispatcherInterface;
use Webify\Base\Domain\Event\{DomainEventInterface, DomainEventPublisherInterface};

/**
 * Hands domain events to the event dispatcher, so every listener registered
 * for them is called.
 */
final readonly class LeagueDomainEventPublisher implements DomainEventPublisherInterface
{
	public function __construct(
		private EventDispatcherInterface $dispatcher
	) {}

	/**
	 * {@inheritDoc}
	 */
	public function publish(DomainEventInterface ...$events): void
	{
		foreach ($events as $event) {
			$this->dispatcher->dispatch($event);
		}
	}
}
