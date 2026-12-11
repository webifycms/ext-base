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

namespace Webify\Base\Test\Unit\Application\Assets;

use PHPUnit\Framework\Attributes\{CoversClass, Test, UsesClass};
use PHPUnit\Framework\TestCase;
use Webify\Base\Application\Assets\{
	ProviderInterface,
	ProviderQueryInterface,
	PublishAssetsAction,
	PublishAssetsResult,
	PublisherInterface,
};

/**
 * Proves every source the query reports is published, in order, and appears in
 * the report with its id.
 *
 * @internal
 */
#[CoversClass(PublishAssetsAction::class)]
#[UsesClass(PublishAssetsResult::class)]
final class PublishAssetsActionTest extends TestCase
{
	/**
	 * Test that the sources are published in query order and reported with their ids.
	 */
	#[Test]
	public function testPublishesEveryProviderInOrderAndReportsIt(): void
	{
		$first  = $this->createProvider('app');
		$second = $this->createProvider('canvas');

		$query = self::createStub(ProviderQueryInterface::class);
		$query->method('all')->willReturn([$first, $second]);

		$published = [];

		$publisher = self::createMock(PublisherInterface::class);
		$publisher->expects(self::exactly(2))
			->method('publish')
			->willReturnCallback(static function (ProviderInterface $provider) use (&$published): void {
				$published[] = $provider;
			})
		;

		$result = (new PublishAssetsAction($query, $publisher))();

		self::assertSame([$first, $second], $published);
		self::assertSame(
			[
				['label' => $first::class, 'id' => 'app'],
				['label' => $second::class, 'id' => 'canvas'],
			],
			$result->published
		);
	}

	/**
	 * Test that no sources is an ordinary empty run, not a failure.
	 */
	#[Test]
	public function testPublishesNothingWhenNoProviderIsReturned(): void
	{
		$query = self::createStub(ProviderQueryInterface::class);
		$query->method('all')->willReturn([]);

		$publisher = self::createMock(PublisherInterface::class);
		$publisher->expects(self::never())->method('publish');

		$result = (new PublishAssetsAction($query, $publisher))();

		self::assertSame([], $result->published);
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
