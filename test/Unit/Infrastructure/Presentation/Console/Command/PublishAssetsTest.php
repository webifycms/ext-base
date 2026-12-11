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

namespace Webify\Base\Test\Unit\Infrastructure\Presentation\Console\Command;

use PHPUnit\Framework\Attributes\{CoversClass, Test, UsesClass};
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\BufferedOutput;
use Webify\Base\Application\Assets\{
	ProviderInterface,
	ProviderQueryInterface,
	PublishAssetsAction,
	PublishAssetsResult,
	PublisherInterface,
};
use Webify\Base\Infrastructure\Presentation\Console\Command\PublishAssets;

/**
 * PublishAssetsTest tests the assets:publish console command.
 *
 * @internal
 */
#[CoversClass(PublishAssets::class)]
#[UsesClass(PublishAssetsAction::class)]
#[UsesClass(PublishAssetsResult::class)]
final class PublishAssetsTest extends TestCase
{
	/**
	 * Test that the command reports every published provider and succeeds.
	 */
	#[Test]
	public function testInvokePublishesAndReportsEveryProvider(): void
	{
		$first  = $this->createProvider('app');
		$second = $this->createProvider('canvas');

		$output = new BufferedOutput();

		self::assertSame(
			Command::SUCCESS,
			($this->createCommand([$first, $second]))($output)
		);

		$written = $output->fetch();

		self::assertStringContainsString($first::class, $written);
		self::assertStringContainsString('id: app', $written);
		self::assertStringContainsString($second::class, $written);
		self::assertStringContainsString('id: canvas', $written);
		self::assertStringContainsString('Published 2 asset provider(s).', $written);
	}

	/**
	 * Test that having nothing to publish is not an error.
	 */
	#[Test]
	public function testInvokeSucceedsWithNothingToPublish(): void
	{
		$output = new BufferedOutput();

		self::assertSame(
			Command::SUCCESS,
			($this->createCommand([]))($output)
		);
		self::assertStringContainsString('Published 0 asset provider(s).', $output->fetch());
	}

	/**
	 * Creates the command with a query handing it the given providers.
	 *
	 * @param list<ProviderInterface> $providers
	 */
	private function createCommand(array $providers): PublishAssets
	{
		$query = self::createStub(ProviderQueryInterface::class);
		$query->method('all')->willReturn($providers);

		return new PublishAssets(
			new PublishAssetsAction($query, self::createStub(PublisherInterface::class))
		);
	}

	/**
	 * Creates a source stub reporting the given owner id.
	 */
	private function createProvider(string $id): ProviderInterface
	{
		$provider = self::createStub(ProviderInterface::class);
		$provider->method('getId')->willReturn($id);

		return $provider;
	}
}
