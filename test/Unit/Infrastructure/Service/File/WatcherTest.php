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

namespace Webify\Base\Test\Unit\Infrastructure\Service\File;

use PHPUnit\Framework\Attributes\{CoversClass, Test, UsesClass};
use PHPUnit\Framework\TestCase;
use SplFileInfo;
use Webify\Base\Infrastructure\Service\File\Watcher;
use Webify\Base\Test\Unit\Infrastructure\Service\File\Fixture\TestStopSignal;

use function file_put_contents;
use function is_dir;
use function mkdir;
use function rmdir;
use function scandir;
use function sys_get_temp_dir;
use function uniqid;
use function unlink;

/**
 * Proves the file watcher notices an edit, ignores the files it is told to
 * ignore, and stops when it is asked to — knowing nothing about what the files
 * are for.
 *
 * @internal
 */
#[CoversClass(Watcher::class)]
#[UsesClass(TestStopSignal::class)]
final class WatcherTest extends TestCase
{
	/**
	 * A folder to watch, thrown away after each test.
	 */
	private string $directory;

	/**
	 * {@inheritdoc}
	 */
	protected function setUp(): void
	{
		$this->directory = sys_get_temp_dir() . '/webify_file_watcher_test_' . uniqid('', true);

		mkdir($this->directory, 0o755, true);
		file_put_contents($this->directory . '/app.css', 'body { margin: 0; }');
	}

	/**
	 * {@inheritdoc}
	 */
	protected function tearDown(): void
	{
		$this->removeDirectory($this->directory);
	}

	/**
	 * Test that a new file is reported as a change, which is the whole job.
	 */
	#[Test]
	public function testCallsBackWhenAFileAppears(): void
	{
		$changes = 0;

		$signal = new TestStopSignal(
			2,
			function (): void {
				file_put_contents($this->directory . '/added.css', 'body { margin: 1px; }');
			}
		);

		$this->watcher($signal)->watch(
			[$this->directory],
			static function () use (&$changes): void {
				++$changes;
			}
		);

		self::assertSame(1, $changes);
	}

	/**
	 * Test that a file the caller does not care about is not reported, so the
	 * work following a change is not done for files it cannot affect.
	 */
	#[Test]
	public function testLeavesOutFilesTheCallerRefuses(): void
	{
		$changes = 0;

		$signal = new TestStopSignal(
			2,
			function (): void {
				file_put_contents($this->directory . '/script.php', '<?php echo "x";');
			}
		);

		$this->watcher($signal)->watch(
			[$this->directory],
			static function () use (&$changes): void {
				++$changes;
			},
			static fn (SplFileInfo $file): bool => 'php' !== $file->getExtension()
		);

		self::assertSame(0, $changes);
	}

	/**
	 * Test that a watch asked to stop before its first look reports nothing, so
	 * the work after a change is never started for a watch that is ending.
	 */
	#[Test]
	public function testStopsWithoutCallingBackWhenAskedStraightAway(): void
	{
		$changes = 0;

		$this->watcher(new TestStopSignal(1))->watch(
			[$this->directory],
			static function () use (&$changes): void {
				++$changes;
			}
		);

		self::assertSame(0, $changes);
	}

	/**
	 * Builds the watcher under test, waiting no time between looks so a test
	 * never spends real time waiting.
	 */
	private function watcher(TestStopSignal $signal): Watcher
	{
		return new Watcher($signal, 0);
	}

	/**
	 * Deletes a folder and everything in it, so the test leaves nothing behind.
	 */
	private function removeDirectory(string $directory): void
	{
		if (!is_dir($directory)) {
			return;
		}

		$entries = scandir($directory);

		foreach (false === $entries ? [] : $entries as $entry) {
			if ('.' === $entry || '..' === $entry) {
				continue;
			}

			$path = $directory . '/' . $entry;

			if (is_dir($path)) {
				$this->removeDirectory($path);

				continue;
			}

			unlink($path);
		}

		rmdir($directory);
	}
}
