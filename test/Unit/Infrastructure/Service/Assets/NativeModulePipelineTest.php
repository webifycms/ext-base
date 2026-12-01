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

use PHPUnit\Framework\Attributes\{CoversClass, Test, UsesClass};
use PHPUnit\Framework\TestCase;
use Psr\Cache\CacheItemPoolInterface;
use RuntimeException;
use Symfony\Component\Cache\Adapter\FilesystemAdapter;
use Webify\Base\Application\Service\ConfigInterface;
use Webify\Base\Domain\ValueObject\Hash;
use Webify\Base\Infrastructure\Contract\Assets\PipelineInterface;
use Webify\Base\Infrastructure\Contract\Provider\AssetsInterface;
use Webify\Base\Infrastructure\Contract\Url\{BaseInterface, Scheme};
use Webify\Base\Infrastructure\Exception\{AssetNotFoundException, InvalidAssetNameException};
use Webify\Base\Infrastructure\Service\Assets\NativeModulePipeline;
use Webify\Base\Infrastructure\Service\Config;
use Webify\Base\Infrastructure\ValueObject\Assets\Owner;

use function dirname;
use function substr;

/**
 * NativeModulePipelineTest tests the functionality of the NativeModulePipeline service.
 *
 * @internal
 */
#[CoversClass(NativeModulePipeline::class)]
#[UsesClass(Owner::class)]
#[UsesClass(AssetNotFoundException::class)]
#[UsesClass(Config::class)]
#[UsesClass(Hash::class)]
#[UsesClass(InvalidAssetNameException::class)]
final class NativeModulePipelineTest extends TestCase
{
	/**
	 * Temporary directory isolating the test filesystem activity.
	 */
	private string $tempDir;

	/**
	 * The public path (web root) standing in for `public/assets/`.
	 */
	private string $publicPath;

	/**
	 * The test configuration instance.
	 */
	private ConfigInterface $config;

	/**
	 * {@inheritdoc}
	 */
	protected function setUp(): void
	{
		$this->tempDir    = sys_get_temp_dir() . '/webify_pipeline_test_' . uniqid('', true);
		$this->publicPath = $this->tempDir . '/public';

		mkdir($this->publicPath, 0o755, true);

		$this->config = new Config([
			'basePath'    => $this->tempDir,
			'publicPath'  => $this->publicPath,
			'runtimePath' => $this->tempDir . '/runtime',
			'configPath'  => $this->tempDir . '/config',
		]);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function tearDown(): void
	{
		$this->removeDirectory($this->tempDir);
	}

	/**
	 * Test that the pipeline implements the asset-pipeline contract.
	 */
	#[Test]
	public function testImplementsPipelineInterface(): void
	{
		self::assertInstanceOf(PipelineInterface::class, $this->createPipeline());
	}

	/**
	 * Test that has() answers true for a published file and false for a miss.
	 */
	#[Test]
	public function testHasAnswersForPublishedAndMissingFiles(): void
	{
		$this->publishFile('js/app.js', '// app');

		$pipeline = $this->createPipeline();

		self::assertTrue($pipeline->has($this->createProvider(), 'js/app.js'));
		self::assertFalse($pipeline->has($this->createProvider(), 'js/missing.js'));
	}

	/**
	 * Test that a negative existence probe is memoized too: the ladder mostly
	 * misses, so a miss must not re-stat the filesystem on every rung.
	 */
	#[Test]
	public function testHasMemoizesNegativeResults(): void
	{
		$provider = $this->createProvider();
		$pipeline = $this->createPipeline();

		self::assertFalse($pipeline->has($provider, 'js/late.js'));

		// The file appears after the probe: this instance keeps answering from
		// its memo, a fresh one sees the file.
		$this->publishFile('js/late.js', '// late');

		self::assertFalse($pipeline->has($provider, 'js/late.js'));
		self::assertTrue($this->createPipeline()->has($provider, 'js/late.js'));
	}

	/**
	 * Test that has() answers for the bare path even when the caller appended
	 * a query string or fragment.
	 */
	#[Test]
	public function testHasStripsTheSuffix(): void
	{
		$this->publishFile('js/app.js', '// app');

		self::assertTrue($this->createPipeline()->has($this->createProvider(), 'js/app.js?foo=1#bar'));
	}

	/**
	 * Test that a path climbing out of the published directory is refused at
	 * the pipeline's own boundary rather than probed, so a caller that hands
	 * this pipeline a raw string cannot make it read outside `public/assets/`.
	 */
	#[Test]
	public function testHasRefusesAnEscapingPath(): void
	{
		$this->expectException(InvalidAssetNameException::class);

		$this->createPipeline()->has($this->createProvider(), '../../composer.json');
	}

	/**
	 * Test that url() refuses an escaping path for the same reason as has():
	 * the pipeline validates what it is handed instead of trusting a caller.
	 */
	#[Test]
	public function testUrlRefusesAnEscapingPath(): void
	{
		$this->expectException(InvalidAssetNameException::class);

		$this->createPipeline()->url($this->createProvider(), '../secret.css');
	}

	/**
	 * Test that entrypoint() refuses an escaping path before it can render a
	 * tag pointing outside the published directory.
	 */
	#[Test]
	public function testEntrypointRefusesAnEscapingPath(): void
	{
		$this->expectException(InvalidAssetNameException::class);

		$this->createPipeline()->entrypoint($this->createProvider(), '../secret.js');
	}

	/**
	 * Test that url() builds the documented URL: base, assets directory, the
	 * owner's published directory and the path, carrying the first ten
	 * characters of the file's sha256 as the version.
	 */
	#[Test]
	public function testUrlBuildsTheDocumentedFormat(): void
	{
		$contents = 'console.log("hello");';
		$this->publishFile('js/app.js', $contents);

		$url = $this->createPipeline()->url($this->createProvider(), 'js/app.js');

		self::assertSame(
			'http://localhost/assets/' . $this->publishedDirectory('app')
			. '/js/app.js?v=' . substr(hash('sha256', $contents), 0, 10),
			$url
		);
	}

	/**
	 * Test that an unchanged file yields the same URL on every call and from
	 * a fresh pipeline instance — a stable URL is what lets a browser cache
	 * the revision.
	 */
	#[Test]
	public function testUrlHashIsStableForUnchangedContent(): void
	{
		$this->publishFile('js/app.js', '// app');

		$first  = $this->createPipeline()->url($this->createProvider(), 'js/app.js');
		$second = $this->createPipeline()->url($this->createProvider(), 'js/app.js');

		self::assertSame($first, $second);
	}

	/**
	 * Test that changing the file's content changes its URL: the version
	 * tracks the published bytes, not the path.
	 */
	#[Test]
	public function testUrlHashChangesWhenTheContentChanges(): void
	{
		$file = $this->publishFile('js/app.js', '// version 1');

		$oldUrl = $this->createPipeline()->url($this->createProvider(), 'js/app.js');

		file_put_contents($file, '// version 2');

		$newUrl = $this->createPipeline()->url($this->createProvider(), 'js/app.js');

		self::assertNotSame($oldUrl, $newUrl);
		self::assertStringEndsWith(
			'?v=' . substr(hash('sha256', '// version 2'), 0, 10),
			$newUrl
		);
	}

	/**
	 * Test that a caller's own query string keeps its parameters after the
	 * version, in the position every cache-busting URL uses.
	 */
	#[Test]
	public function testVersionSuffixMergesAQueryString(): void
	{
		$this->publishFile('js/app.js', '// app');

		$url = $this->createPipeline()->url($this->createProvider(), 'js/app.js?foo=1');

		self::assertStringEndsWith('/js/app.js?v=' . $this->digest('// app') . '&foo=1', $url);
	}

	/**
	 * Test that a fragment lands after the version, where a fragment belongs.
	 */
	#[Test]
	public function testVersionSuffixPrecedesAFragment(): void
	{
		$this->publishFile('js/app.js', '// app');

		$url = $this->createPipeline()->url($this->createProvider(), 'js/app.js#anchor');

		self::assertStringEndsWith('/js/app.js?v=' . $this->digest('// app') . '#anchor', $url);
	}

	/**
	 * Test that a URL for a file the owner does not publish is loud, naming
	 * the path and the owner, not a constructible URL that 404s later.
	 */
	#[Test]
	public function testUrlForAMissingFileThrows(): void
	{
		try {
			$this->createPipeline()->url($this->createProvider(), 'js/missing.js');
			self::fail('Expected the missing published file to be refused.');
		} catch (AssetNotFoundException $exception) {
			self::assertSame('not_found_in_owner', $exception->translation->key);
			self::assertStringContainsString('js/missing.js', $exception->getMessage());
			self::assertStringContainsString('owner "app"', $exception->getMessage());
		}
	}

	/**
	 * Test that a stylesheet entry point resolves to a stylesheet link.
	 */
	#[Test]
	public function testEntrypointRendersAStylesheetLink(): void
	{
		$this->publishFile('css/app.css', 'body {}');

		$tags = $this->createPipeline()->entrypoint($this->createProvider(), 'css/app.css');

		self::assertSame(
			'<link rel="stylesheet" href="http://localhost/assets/' . $this->publishedDirectory('app')
			. '/css/app.css?v=' . $this->digest('body {}') . '">',
			$tags
		);
	}

	/**
	 * Test that a module entry point resolves to a module script tag.
	 */
	#[Test]
	public function testEntrypointRendersAModuleScriptTag(): void
	{
		$this->publishFile('js/app.js', '// app');

		$tags = $this->createPipeline()->entrypoint($this->createProvider(), 'js/app.js');

		self::assertSame(
			'<script type="module" src="http://localhost/assets/' . $this->publishedDirectory('app')
			. '/js/app.js?v=' . $this->digest('// app') . '"></script>',
			$tags
		);
	}

	/**
	 * Test that an entry point that is neither a stylesheet nor a module is
	 * refused: there is no tag to build and guessing one would ship a
	 * resource the browser cannot load as a module.
	 */
	#[Test]
	public function testEntrypointRefusesOtherKinds(): void
	{
		$this->publishFile('img/logo.png', 'not-really-an-image');

		$this->expectException(RuntimeException::class);
		$this->expectExceptionMessageMatches('/neither a stylesheet nor a module/');

		$this->createPipeline()->entrypoint($this->createProvider(), 'img/logo.png');
	}

	/**
	 * Test that with a hash cache the digest is persisted, keyed per file and
	 * carrying the signature it was computed from.
	 */
	#[Test]
	public function testHashIsSavedToTheCachePool(): void
	{
		$file   = $this->publishFile('js/app.js', '// app');
		$pool   = new FilesystemAdapter('', 0, $this->tempDir . '/cache');
		$stream = $this->createPipeline($pool);

		$stream->url($this->createProvider(), 'js/app.js');

		$item = $pool->getItem($this->cacheKey($file));

		self::assertTrue($item->isHit());

		$cached = $item->get();

		self::assertIsArray($cached);

		$mtime = filemtime($file);
		$size  = filesize($file);

		self::assertNotFalse($mtime);
		self::assertNotFalse($size);
		self::assertSame($mtime, $cached['mtime']);
		self::assertSame($size, $cached['size']);
		self::assertSame($this->digest('// app'), $cached['hash']);
	}

	/**
	 * Test that a cached hash is served while the file's signature (mtime and
	 * size) is unchanged — even though the bytes on disk differ — which is
	 * what keeps a normal production request from reading and hashing the file.
	 */
	#[Test]
	public function testCachedHashIsServedWhileTheSignatureMatches(): void
	{
		$file      = $this->publishFile('js/app.js', '// version 1');
		$pool      = new FilesystemAdapter('', 0, $this->tempDir . '/cache');
		$oldMtime  = filemtime($file);

		self::assertNotFalse($oldMtime);

		$oldUrl = $this->createPipeline($pool)->url($this->createProvider(), 'js/app.js');

		// Same length, restored mtime: the signature still describes the file
		// the cache entry was built from, so the pool stays authoritative.
		file_put_contents($file, '// version 2');
		touch($file, $oldMtime);
		clearstatcache();

		$cachedUrl = $this->createPipeline($pool)->url($this->createProvider(), 'js/app.js');

		self::assertSame($oldUrl, $cachedUrl);
		self::assertStringEndsWith('?v=' . $this->digest('// version 1'), $cachedUrl);

		// The moment the signature changes, the fresh digest is computed and
		// the pool entry is replaced.
		$laterMtime = filemtime($file);

		self::assertNotFalse($laterMtime);

		touch($file, $laterMtime + 10);
		clearstatcache();

		$freshUrl = $this->createPipeline($pool)->url($this->createProvider(), 'js/app.js');

		self::assertNotSame($oldUrl, $freshUrl);
		self::assertStringEndsWith('?v=' . $this->digest('// version 2'), $freshUrl);
	}

	/**
	 * A pipeline under test, optionally over a persistent hash cache.
	 */
	private function createPipeline(?CacheItemPoolInterface $hashCache = null): NativeModulePipeline
	{
		return new NativeModulePipeline($this->config, $this->createBaseUrl(), $hashCache);
	}

	/**
	 * A base-URL stub standing in for the configured site URL.
	 */
	private function createBaseUrl(): BaseInterface
	{
		return new readonly class implements BaseInterface {
			/**
			 * {@inheritDoc}
			 */
			public function toNative(Scheme|string|null $scheme = null): string
			{
				return 'http://localhost';
			}

			/**
			 * {@inheritDoc}
			 */
			public function toOrigin(Scheme|string|null $scheme = null): string
			{
				return 'http://localhost';
			}

			/**
			 * {@inheritDoc}
			 */
			public function hasScheme(): bool
			{
				return true;
			}

			/**
			 * {@inheritDoc}
			 */
			public function getScheme(): string
			{
				return 'http';
			}

			/**
			 * {@inheritDoc}
			 */
			public function getHost(): string
			{
				return 'localhost';
			}

			/**
			 * {@inheritDoc}
			 */
			public function getPathPrefix(): string
			{
				return '';
			}
		};
	}

	/**
	 * An assets-provider stub for the owner the fixtures publish under.
	 */
	private function createProvider(): AssetsInterface
	{
		$provider = self::createStub(AssetsInterface::class);
		$provider->method('getId')->willReturn('app');
		$provider->method('getDirectory')->willReturn($this->tempDir . '/source');

		return $provider;
	}

	/**
	 * Writes a published file where the pipeline looks for it, returning its
	 * absolute path.
	 */
	private function publishFile(string $path, string $contents): string
	{
		$directory = $this->publicPath . '/assets/' . $this->publishedDirectory('app') . '/' . dirname($path);

		if (!is_dir($directory)) {
			mkdir($directory, 0o755, true);
		}

		$file = $this->publicPath . '/assets/' . $this->publishedDirectory('app') . '/' . $path;

		file_put_contents($file, $contents);

		return $file;
	}

	/**
	 * The published directory name for the fixture owner.
	 */
	private function publishedDirectory(string $id): string
	{
		return Hash::identity($id)->toNative();
	}

	/**
	 * The digest the pipeline computes for the given file contents.
	 */
	private function digest(string $contents): string
	{
		return substr(hash('sha256', $contents), 0, 10);
	}

	/**
	 * The cache key the pipeline derives for a published file.
	 */
	private function cacheKey(string $file): string
	{
		return 'asset.hash.' . sha1($file);
	}

	/**
	 * Recursively removes a directory and its contents.
	 */
	private function removeDirectory(string $directory): void
	{
		if (!is_dir($directory)) {
			return;
		}

		$items = scandir($directory);

		if (false === $items) {
			return;
		}

		foreach ($items as $item) {
			if ('.' === $item || '..' === $item) {
				continue;
			}

			$path = $directory . '/' . $item;

			if (is_dir($path)) {
				$this->removeDirectory($path);
			} else {
				unlink($path);
			}
		}

		rmdir($directory);
	}
}
