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
use Webify\Base\Application\Assets\PublishAssetsResult;
use Webify\Base\Infrastructure\Contract\Assets\WatcherInterface;
use Webify\Base\Infrastructure\Environment\Environment;
use Webify\Base\Infrastructure\Presentation\Console\Command\WatchAssets;
use Webify\Base\Infrastructure\Service\Config;

/**
 * Proves the watch command says what it is watching and what each pass did,
 * leaving the watching itself to the watcher.
 *
 * @internal
 */
#[CoversClass(WatchAssets::class)]
#[UsesClass(Config::class)]
#[UsesClass(Environment::class)]
#[UsesClass(PublishAssetsResult::class)]
final class WatchAssetsCommandTest extends TestCase
{
	/**
	 * Test that a production site is refused: watching edits only makes sense
	 * while developing, and a running site has no one to republish for.
	 */
	#[Test]
	public function testProductionSiteIsRefused(): void
	{
		$output = new BufferedOutput();

		$status = $this->command('production')($output, ['/tmp/assets']);

		self::assertSame(Command::FAILURE, $status);
		self::assertStringContainsString(
			'assets:watch can only run in the development environment.',
			$output->fetch()
		);
	}

	/**
	 * Test that a site with nothing to watch reports success and stops, so a
	 * script sees a clean answer rather than a watch that never reacts.
	 */
	#[Test]
	public function testSiteWithoutAssetDirectoriesStops(): void
	{
		$output = new BufferedOutput();

		$status = $this->command('development')($output);

		self::assertSame(Command::SUCCESS, $status);
		self::assertStringContainsString('No asset directories to watch were found.', $output->fetch());
	}

	/**
	 * Test that the folders being watched and each pass are reported, so the
	 * person editing knows the tool is working without reading the source.
	 */
	#[Test]
	public function testReportsTheFoldersAndEveryPass(): void
	{
		$watcher = self::createStub(WatcherInterface::class);
		$watcher->method('roots')->willReturn(['/tmp/app-assets', '/tmp/canvas-assets']);
		$watcher->method('watch')->willReturnCallback(
			static function (array $roots, callable $onPublished, callable $onFailed): void {
				$onPublished(new PublishAssetsResult([['label' => 'App', 'id' => 'app']]));
				$onFailed('disk full');
			}
		);

		$output = new BufferedOutput();

		$status = (new WatchAssets(
			Environment::prepare(new Config(['environment' => 'development'])),
			$watcher
		))($output);

		$written = $output->fetch();

		self::assertSame(Command::SUCCESS, $status);
		self::assertStringContainsString('Watching asset directories:', $written);
		self::assertStringContainsString('  - /tmp/app-assets', $written);
		self::assertStringContainsString('  - /tmp/canvas-assets', $written);
		self::assertStringContainsString('published 1 asset provider(s).', $written);
		self::assertStringContainsString('Publish failed: disk full', $written);
		self::assertStringContainsString('[assets:watch] Stopped.', $written);
	}

	/**
	 * Builds the command against a watcher that finds the given folders.
	 *
	 * @param list<string> $roots
	 */
	private function command(string $environment, array $roots = []): WatchAssets
	{
		$watcher = self::createStub(WatcherInterface::class);
		$watcher->method('roots')->willReturn($roots);

		return new WatchAssets(
			Environment::prepare(new Config(['environment' => $environment])),
			$watcher
		);
	}
}
