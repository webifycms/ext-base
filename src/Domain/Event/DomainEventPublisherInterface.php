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

/**
 * Hands notes about what happened on to everything that is listening for them.
 */
interface DomainEventPublisherInterface
{
	/**
	 * Passes one or more notes on to whatever is listening.
	 *
	 * @param DomainEventInterface ...$events The domain events to publish.
	 */
	public function publish(DomainEventInterface ...$events): void;
}
