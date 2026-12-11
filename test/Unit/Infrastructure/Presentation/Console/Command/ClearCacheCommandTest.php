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

use PHPUnit\Framework\Attributes\{CoversClass, Test};
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Filesystem\Filesystem;
use Webify\Base\Application\Service\ConfigInterface;
use Webify\Base\Infrastructure\Container\PhpDiBuilder;
use Webify\Base\Infrastructure\Presentation\Console\Command\ClearCache;
use Webify\Base\Infrastructure\Service\Config;

/**
 * Proves the clear command removes the saved work that can keep an old site
 * running after a deployment.
 *
 * @internal
 */
#[CoversClass(ClearCache::class)]
final class ClearCacheCommandTest extends TestCase
{
	/**
	 * Temporary runtime folder for the command.
	 */
	private string $root;

	/**
	 * {@inheritdoc}
	 */
	protected function setUp(): void
	{
		$this->root = sys_get_temp_dir() . '/webify_cache_command_' . uniqid('', true);

		mkdir($this->root . '/cache/' . ConfigInterface::ASSET_HASH_CACHE_DIR, 0o755, true);
		file_put_contents($this->root . '/cache/' . PhpDiBuilder::COMPILED_CONTAINER, '<?php // stale');
		file_put_contents($this->root . '/cache/' . ConfigInterface::ROUTE_CACHE_FILE, 'stale');
		file_put_contents($this->root . '/cache/' . ConfigInterface::ASSET_HASH_CACHE_DIR . '/hash', 'stale');
	}

	/**
	 * {@inheritdoc}
	 */
	protected function tearDown(): void
	{
		new Filesystem()->remove($this->root);
	}

	/**
	 * Test that the command removes every saved item and reports the count.
	 */
	#[Test]
	public function testItRemovesEveryCachedFileAndReportsTheCount(): void
	{
		$output  = new BufferedOutput();
		$command = new ClearCache(new Config(['runtimePath' => $this->root]), new Filesystem());

		$status = $command($output);

		self::assertSame(Command::SUCCESS, $status);
		self::assertStringContainsString('Removed 3 cached item(s).', $output->fetch());
		self::assertFileDoesNotExist($this->root . '/cache/' . PhpDiBuilder::COMPILED_CONTAINER);
		self::assertFileDoesNotExist($this->root . '/cache/' . ConfigInterface::ROUTE_CACHE_FILE);
		self::assertDirectoryDoesNotExist($this->root . '/cache/' . ConfigInterface::ASSET_HASH_CACHE_DIR);
	}
}
