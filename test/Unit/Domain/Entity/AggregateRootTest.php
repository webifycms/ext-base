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

namespace Webify\Base\Test\Unit\Domain\Entity;

use PHPUnit\Framework\Attributes\{CoversClass, CoversMethod, Test};
use PHPUnit\Framework\TestCase;
use Webify\Base\Domain\Entity\AggregateRoot;
use Webify\Base\Domain\Event\DomainEventInterface;
use Webify\Base\Test\Unit\Domain\Entity\Fixture\TestableAggregateRoot;

/**
 * Checks that a record keeps the notes about what happened to it, and hands
 * them over only once.
 *
 * @internal
 */
#[CoversClass(AggregateRoot::class)]
#[CoversMethod(AggregateRoot::class, 'recordDomainEvent')]
#[CoversMethod(AggregateRoot::class, 'getDomainEvents')]
#[CoversMethod(AggregateRoot::class, 'releaseDomainEvents')]
final class AggregateRootTest extends TestCase
{
	#[Test]
	public function testRecordEvents(): void
	{
		$aggregateRoot = new TestableAggregateRoot();

		$event1 = self::createStub(DomainEventInterface::class);
		$event2 = self::createStub(DomainEventInterface::class);

		$aggregateRoot->recordDomainEvent($event1);
		$aggregateRoot->recordDomainEvent($event2);

		$events = $aggregateRoot->getDomainEvents();

		self::assertCount(2, $events);
		self::assertSame($event1, $events[0]);
		self::assertSame($event2, $events[1]);
	}

	#[Test]
	public function testReleaseEvents(): void
	{
		$aggregateRoot = new TestableAggregateRoot();

		$event1 = self::createStub(DomainEventInterface::class);
		$event2 = self::createStub(DomainEventInterface::class);

		$aggregateRoot->recordDomainEvent($event1);
		$aggregateRoot->recordDomainEvent($event2);

		$events = $aggregateRoot->releaseDomainEvents();

		self::assertCount(2, $events);
		self::assertSame($event1, $events[0]);
		self::assertSame($event2, $events[1]);

		// The notes are gone once they have been handed over.
		self::assertEmpty($aggregateRoot->getDomainEvents());
	}

	#[Test]
	public function testReleaseEventsReturnsEmptyArrayWhenNoEventsRecorded(): void
	{
		$aggregateRoot = new TestableAggregateRoot();
		$events        = $aggregateRoot->releaseDomainEvents();

		self::assertEmpty($events);
	}
}
