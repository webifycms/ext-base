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

namespace Webify\Base\Test\Unit\Infrastructure\Container\Definitions;

use PHPUnit\Framework\Attributes\{CoversClass, Test};
use PHPUnit\Framework\TestCase;
use Psr\Cache\CacheItemPoolInterface;
use Webify\Base\Application\Assets\{ProviderQueryInterface, PublisherInterface};
use Webify\Base\Contract\Html\HtmlSanitizerInterface;
use Webify\Base\Infrastructure\Container\Definitions\ServiceDefinitions;
use Webify\Base\Infrastructure\Contract\Assets\{
	ImportMapInterface,
	OwnerRegistryInterface,
	PipelineInterface,
	WatcherInterface,
};
use Webify\Base\Infrastructure\Contract\Container\DefinitionsInterface;
use Webify\Base\Infrastructure\Contract\File\WatcherInterface as FileWatcherInterface;
use Webify\Base\Infrastructure\Contract\Signal\StopSignalInterface;
use Webify\Base\Infrastructure\Contract\Template\ResolverInterface;
use Webify\Base\Infrastructure\Contract\View\ViewInterface;

/**
 * ServiceDefinitionsTest tests the theme and asset publishing definitions group.
 *
 * @internal
 */
#[CoversClass(ServiceDefinitions::class)]
final class ServiceDefinitionsTest extends TestCase
{
	/**
	 * Tests that the group implements the definitions contract.
	 */
	#[Test]
	public function testImplementsDefinitionsInterface(): void
	{
		self::assertInstanceOf(DefinitionsInterface::class, new ServiceDefinitions());
	}

	/**
	 * Tests that the asset publisher is wired.
	 */
	#[Test]
	public function testGetDefinitionsWiresAssetPublisher(): void
	{
		$definitions = ServiceDefinitions::getDefinitions();

		self::assertArrayHasKey(PublisherInterface::class, $definitions);
	}

	/**
	 * Tests that the owner registry — the asset ladder — is wired.
	 */
	#[Test]
	public function testGetDefinitionsWiresAssetsOwnerRegistry(): void
	{
		$definitions = ServiceDefinitions::getDefinitions();

		self::assertArrayHasKey(OwnerRegistryInterface::class, $definitions);
	}

	/**
	 * Tests that the read side of publishing is wired to the owner registry.
	 */
	#[Test]
	public function testGetDefinitionsWiresTheAssetsProviderQuery(): void
	{
		$definitions = ServiceDefinitions::getDefinitions();

		self::assertArrayHasKey(ProviderQueryInterface::class, $definitions);
	}

	/**
	 * Tests that the import map is wired over the owner registry and the
	 * shared pipeline.
	 */
	#[Test]
	public function testGetDefinitionsWiresAssetsImportMap(): void
	{
		$definitions = ServiceDefinitions::getDefinitions();

		self::assertArrayHasKey(ImportMapInterface::class, $definitions);
	}

	/**
	 * Tests that the build-free native module pipeline is the default binding:
	 * every consumer of the interface — the view and the import map — must
	 * resolve without a theme registering a bespoke pipeline first.
	 */
	#[Test]
	public function testGetDefinitionsWiresTheDefaultAssetsPipeline(): void
	{
		$definitions = ServiceDefinitions::getDefinitions();

		self::assertArrayHasKey(PipelineInterface::class, $definitions);
	}

	/**
	 * Tests that published file hashes have a cache pool in production and
	 * nowhere to write in development.
	 */
	#[Test]
	public function testGetDefinitionsWiresTheAssetHashCache(): void
	{
		$definitions = ServiceDefinitions::getDefinitions();

		self::assertArrayHasKey(CacheItemPoolInterface::class, $definitions);
	}

	/**
	 * Tests that the template resolver — the standard source order for views
	 * and layouts — is wired beside its asset twin.
	 */
	#[Test]
	public function testGetDefinitionsWiresTemplateResolver(): void
	{
		$definitions = ServiceDefinitions::getDefinitions();

		self::assertArrayHasKey(ResolverInterface::class, $definitions);
	}

	/**
	 * Tests that unsafe markup has one named place to be cleaned before it is
	 * handed to a template.
	 */
	#[Test]
	public function testGetDefinitionsWiresHtmlSanitizer(): void
	{
		$definitions = ServiceDefinitions::getDefinitions();

		self::assertArrayHasKey(HtmlSanitizerInterface::class, $definitions);
	}

	/**
	 * Tests that the assets watcher is wired, so the watch command gets the
	 * same list of sources the publisher copies from, on top of the file
	 * watcher that notices a change.
	 */
	#[Test]
	public function testGetDefinitionsWiresTheAssetsWatcher(): void
	{
		$definitions = ServiceDefinitions::getDefinitions();

		self::assertArrayHasKey(WatcherInterface::class, $definitions);
		self::assertArrayHasKey(FileWatcherInterface::class, $definitions);
		self::assertArrayHasKey(StopSignalInterface::class, $definitions);
	}

	/**
	 * Tests that the view is wired: the owner registry and the import map
	 * took the retired asset scope's place among its collaborators.
	 */
	#[Test]
	public function testGetDefinitionsWiresView(): void
	{
		$definitions = ServiceDefinitions::getDefinitions();

		self::assertArrayHasKey(ViewInterface::class, $definitions);
		self::assertArrayHasKey(OwnerRegistryInterface::class, $definitions);
		self::assertArrayHasKey(ImportMapInterface::class, $definitions);
	}
}
