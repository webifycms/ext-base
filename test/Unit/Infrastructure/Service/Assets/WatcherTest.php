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

namespace Webify\Base\Test\Unit\Infrastructure\Service\Assets;

use PHPUnit\Framework\Attributes\{CoversClass, DataProvider, Test, UsesClass};
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Webify\Base\Application\Assets\{
	ProviderInterface,
	ProviderQueryInterface,
	PublishAssetsAction,
	PublishAssetsResult,
	PublisherInterface,
};
use Webify\Base\Infrastructure\Service\Assets\Watcher;
use Webify\Base\Infrastructure\Service\Config;
use Webify\Base\Infrastructure\Service\File\Watcher as FileWatcher;
use Webify\Base\Test\Unit\Infrastructure\Service\File\Fixture\TestStopSignal;

use function count;
use function file_put_contents;
use function is_dir;
use function mkdir;
use function realpath;
use function rmdir;
use function scandir;
use function sys_get_temp_dir;
use function uniqid;
use function unlink;

/**
 * Proves that watching assets finds the folders the site publishes from,
 * republishes once per edit, ignores files the publisher would never copy, and
 * keeps going after a failed pass.
 *
 * @internal
 */
#[CoversClass(Watcher::class)]
#[UsesClass(Config::class)]
#[UsesClass(FileWatcher::class)]
#[UsesClass(PublishAssetsAction::class)]
#[UsesClass(PublishAssetsResult::class)]
#[UsesClass(TestStopSignal::class)]
final class WatcherTest extends TestCase
{
	/**
	 * A temporary site, thrown away after each test.
	 */
	private string $tempDir;

	/**
	 * One source of files, like the application's own `assets` folder.
	 */
	private string $sourceDir;

	/**
	 * A folder named only on the command line.
	 */
	private string $extraDir;

	/**
	 * {@inheritdoc}
	 */
	protected function setUp(): void
	{
		$this->tempDir   = sys_get_temp_dir() . '/webify_watcher_test_' . uniqid('', true);
		$this->sourceDir = $this->tempDir . '/assets';
		$this->extraDir  = $this->tempDir . '/extra';

		mkdir($this->sourceDir, 0o755, true);
		mkdir($this->extraDir, 0o755, true);

		file_put_contents($this->sourceDir . '/app.css', 'body { margin: 0; }');
		file_put_contents($this->extraDir . '/extra.css', 'p { margin: 0; }');
	}

	/**
	 * {@inheritdoc}
	 */
	protected function tearDown(): void
	{
		$this->removeDirectory($this->tempDir);
	}

	/**
	 * Test that the folders to watch are the ones the publisher copies from,
	 * followed by the ones named by hand, with nothing named twice.
	 */
	#[Test]
	public function testRootsListEverySourceAndNamedFolderOnce(): void
	{
		$roots = $this->watcher()->roots([
			$this->sourceDir . '/',
			'extra',
			$this->tempDir . '/not-there',
		]);

		self::assertSame([realpath($this->sourceDir), realpath($this->extraDir)], $roots);
	}

	/**
	 * Test that a source which ships no folders is left out instead of being
	 * watched as a folder that does not exist.
	 */
	#[Test]
	public function testRootsLeaveOutFoldersThatAreNotThere(): void
	{
		$missing = $this->tempDir . '/missing';
		$roots   = $this->watcher($this->provider('gone', $missing))->roots();

		self::assertSame([], $roots);
	}

	/**
	 * Test that a watch asked to stop before its first look publishes nothing,
	 * so the command can end without a stray copy.
	 */
	#[Test]
	public function testWatchStopsStraightAwayWithoutPublishing(): void
	{
		$publisher = self::createMock(PublisherInterface::class);
		$publisher->expects(self::never())->method('publish');

		$published = [];
		$failed    = [];

		$this->watcher(publisher: $publisher, stopSignal: new TestStopSignal(1))->watch(
			[$this->sourceDir],
			static function (PublishAssetsResult $result) use (&$published): void {
				$published[] = count($result->published);
			},
			static function (string $reason) use (&$failed): void {
				$failed[] = $reason;
			}
		);

		self::assertSame([], $published);
		self::assertSame([], $failed);
	}

	/**
	 * Test that editing a file republishes once and reports what was
	 * published, which is the whole point of the command.
	 */
	#[Test]
	public function testWatchRepublishesAndReportsTheChange(): void
	{
		$published = [];

		$signal = new TestStopSignal(
			2,
			function (): void {
				file_put_contents($this->sourceDir . '/app.css', 'body { margin: 1px; }');
			}
		);

		$this->watcher(stopSignal: $signal)->watch(
			[$this->sourceDir],
			static function (PublishAssetsResult $result) use (&$published): void {
				$published[] = count($result->published);
			},
			static fn (string $reason) => null,
		);

		self::assertSame([1], $published);
	}

	/**
	 * Test that a failed pass is reported and the watch keeps going, because a
	 * mistyped file must not stop the tool that would report it.
	 */
	#[Test]
	public function testWatchReportsAFailedPassAndKeepsWatching(): void
	{
		$publisher = self::createStub(PublisherInterface::class);
		$publisher->method('publish')->willThrowException(new RuntimeException('disk full'));

		$failed = [];

		$signal = new TestStopSignal(
			3,
			function (): void {
				file_put_contents($this->sourceDir . '/app.css', 'body { margin: 2px; }');
			}
		);

		$this->watcher(publisher: $publisher, stopSignal: $signal)->watch(
			[$this->sourceDir],
			static fn (PublishAssetsResult $result) => null,
			static function (string $reason) use (&$failed): void {
				$failed[] = $reason;
			}
		);

		self::assertSame(['disk full'], $failed);
	}

	/**
	 * Test that editing a file the publisher never copies does not republish,
	 * so a script, a dotfile or the import map cannot cost a copy that changes
	 * nothing a visitor sees.
	 *
	 * @param string $filename a file the publisher leaves out
	 */
	#[Test]
	#[DataProvider('filesThePublisherIgnores')]
	public function testEditingAFileThePublisherIgnoresDoesNotRepublish(string $filename): void
	{
		$publisher = self::createMock(PublisherInterface::class);
		$publisher->expects(self::never())->method('publish');

		$signal = new TestStopSignal(
			2,
			function () use ($filename): void {
				file_put_contents($this->sourceDir . '/' . $filename, 'changed');
			}
		);

		$published = [];

		$this->watcher(publisher: $publisher, stopSignal: $signal)->watch(
			[$this->sourceDir],
			static function (PublishAssetsResult $result) use (&$published): void {
				$published[] = count($result->published);
			},
			static fn (string $reason) => null,
		);

		self::assertSame([], $published);
	}

	/**
	 * The files the publisher deliberately leaves out of the web root.
	 *
	 * @return iterable<string, array{string}>
	 */
	public static function filesThePublisherIgnores(): iterable
	{
		yield 'a script' => ['script.php'];

		yield 'the import map' => ['imports.json'];

		yield 'a dotfile' => ['.env'];
	}

	/**
	 * Builds the watcher under test.
	 *
	 * The wait between looks is dropped to zero so a test never spends real
	 * time waiting; everything else is the code that runs on a real site.
	 */
	private function watcher(
		?ProviderInterface $provider = null,
		?PublisherInterface $publisher = null,
		?TestStopSignal $stopSignal = null,
	): Watcher {
		$providers = self::createStub(ProviderQueryInterface::class);
		$providers->method('all')->willReturn([$provider ?? $this->provider('app', $this->sourceDir)]);

		return new Watcher(
			new Config(['basePath' => $this->tempDir]),
			$providers,
			new PublishAssetsAction($providers, $publisher ?? self::createStub(PublisherInterface::class)),
			new FileWatcher($stopSignal ?? new TestStopSignal(1), 0)
		);
	}

	/**
	 * Creates a source of files for the given id and folder.
	 */
	private function provider(string $id, string $directory): ProviderInterface
	{
		return new readonly class($id, $directory) implements ProviderInterface {
			/**
			 * The constructor.
			 */
			public function __construct(
				private string $id,
				private string $directory
			) {}

			/**
			 * {@inheritDoc}
			 */
			public function getId(): string
			{
				return $this->id;
			}

			/**
			 * {@inheritDoc}
			 */
			public function getDirectory(): string
			{
				return $this->directory;
			}
		};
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
