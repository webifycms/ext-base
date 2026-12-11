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
use Webify\Base\Infrastructure\Environment\Environment;
use Webify\Base\Infrastructure\Presentation\Console\Command\WarmCache;
use Webify\Base\Infrastructure\Service\Config;

use function array_diff;
use function file_get_contents;
use function file_put_contents;
use function is_dir;
use function json_encode;
use function mkdir;
use function rmdir;
use function scandir;
use function sys_get_temp_dir;
use function uniqid;
use function unlink;

/**
 * Proves the warm command replaces an old compiled container with a fresh one.
 *
 * @internal
 */
#[CoversClass(WarmCache::class)]
final class WarmCacheCommandTest extends TestCase
{
	/**
	 * Temporary site holding a runtime folder and one theme.
	 */
	private string $root;

	/**
	 * {@inheritdoc}
	 */
	protected function setUp(): void
	{
		$this->root = sys_get_temp_dir() . '/webify_warm_command_' . uniqid('', true);

		mkdir($this->root . '/runtime/cache', 0o755, true);
		mkdir($this->root . '/themes/fixture/templates/layouts', 0o755, true);

		file_put_contents($this->root . '/runtime/cache/CompiledContainer.php', '<?php // stale');
		$this->writeTheme();
	}

	/**
	 * {@inheritdoc}
	 */
	protected function tearDown(): void
	{
		$this->removeDirectory($this->root);
	}

	/**
	 * Test that the old file is replaced and the command reports the work.
	 */
	#[Test]
	public function testItRebuildsTheCompiledContainer(): void
	{
		$compiled = $this->root . '/runtime/cache/CompiledContainer.php';
		$config   = new Config([
			'basePath'    => $this->root,
			'runtimePath' => $this->root . '/runtime',
			'environment' => 'production',
			'themes'      => ['default' => 'fixture'],
		]);
		$output = new BufferedOutput();
		$cmd    = new WarmCache($config, Environment::prepare($config), new Filesystem());

		$status = $cmd($output);

		self::assertSame(Command::SUCCESS, $status);
		self::assertStringContainsString('Warmed the compiled container.', $output->fetch());
		self::assertFileExists($compiled);
		self::assertStringNotContainsString('stale', (string) file_get_contents($compiled));
	}

	/**
	 * Writes the smallest theme that lets the kernel build a container.
	 */
	private function writeTheme(): void
	{
		$manifest = [
			'id'      => 'fixture',
			'name'    => 'Fixture',
			'layouts' => [[
				'identifier' => 'default',
				'label'      => 'Default',
				'file'       => 'layouts/default.html',
				'regions'    => ['content'],
				'default'    => true,
			]],
		];

		file_put_contents(
			$this->root . '/themes/fixture/theme.json',
			json_encode($manifest, \JSON_THROW_ON_ERROR)
		);
		file_put_contents(
			$this->root . '/themes/fixture/templates/layouts/default.html',
			'<!DOCTYPE html><html><body><main data-webify-region="content"></main></body></html>'
		);
	}

	/**
	 * Recursively removes the temporary site.
	 */
	private function removeDirectory(string $path): void
	{
		if (!is_dir($path)) {
			return;
		}

		$items = array_diff((array) scandir($path), ['.', '..']);

		foreach ($items as $item) {
			$itemPath = $path . '/' . $item;

			if (is_dir($itemPath)) {
				$this->removeDirectory($itemPath);
			} else {
				unlink($itemPath);
			}
		}

		rmdir($path);
	}
}
