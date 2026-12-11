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

namespace Webify\Base\Test\Unit\Infrastructure\Provider;

use PHPUnit\Framework\Attributes\{CoversClass, CoversMethod, Test};
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Application as ConsoleApplication;
use Webify\Base\Application\Assets\{ProviderQueryInterface, PublisherInterface};
use Webify\Base\Domain\Event\DomainEventPublisherInterface;
use Webify\Base\Infrastructure\Contract\Provider\ServiceInterface;
use Webify\Base\Infrastructure\Provider\Service;

/**
 * The kernel's base provider hands the container every definition group.
 *
 * @internal
 */
#[CoversClass(Service::class)]
#[CoversMethod(Service::class, 'getDefinitions')]
final class ServiceTest extends TestCase
{
	/**
	 * The provider fits the contract.
	 */
	#[Test]
	public function testImplementsInterfaces(): void
	{
		self::assertInstanceOf(ServiceInterface::class, new Service());
	}

	/**
	 * Test that getDefinitions merges every definition group.
	 */
	#[Test]
	public function testGetDefinitionsMergesEveryGroup(): void
	{
		$definitions = new Service()->getDefinitions();

		self::assertIsArray($definitions);
		self::assertArrayHasKey(RequestFactoryInterface::class, $definitions);
		self::assertArrayHasKey(ConsoleApplication::class, $definitions);
		self::assertArrayHasKey(DomainEventPublisherInterface::class, $definitions);
		self::assertArrayHasKey(LoggerInterface::class, $definitions);
		self::assertArrayHasKey(PublisherInterface::class, $definitions);
		self::assertArrayHasKey(ProviderQueryInterface::class, $definitions);
	}
}
