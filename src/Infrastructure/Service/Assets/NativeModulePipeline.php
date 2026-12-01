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

namespace Webify\Base\Infrastructure\Service\Assets;

use Psr\Cache\CacheItemPoolInterface;
use RuntimeException;
use Webify\Base\Application\Service\ConfigInterface;
use Webify\Base\Infrastructure\Contract\Assets\PipelineInterface;
use Webify\Base\Infrastructure\Contract\Provider\AssetsInterface;
use Webify\Base\Infrastructure\Contract\Url\BaseInterface;
use Webify\Base\Infrastructure\Exception\{AssetNotFoundException, InvalidAssetNameException};
use Webify\Base\Infrastructure\Service\View\View;
use Webify\Base\Infrastructure\ValueObject\Assets\{Name, Owner};

use function file_get_contents;
use function filemtime;
use function filesize;
use function hash;
use function is_array;
use function is_file;
use function is_string;
use function ltrim;
use function sha1;
use function sprintf;
use function str_ends_with;
use function str_starts_with;
use function strcspn;
use function substr;

/**
 * The native ES module asset pipeline.
 *
 * The build-free default: a provider's source directory is published verbatim
 * into `public/assets/<owner directory>/` and every file is served from there
 * as it lies. Cache busting is per file — the URL carries `?v=<content hash>`,
 * so changing a file changes its URL without moving a directory, and the
 * published directory is named from the owner's stable id (never a version),
 * so it survives upgrades.
 *
 * Nothing here imports a module or rewrites a specifier: nested `import`
 * statements are the browser's business and an import map (see
 * {@see ImportMap}) is what maps bare specifiers to files. A stale
 * nested module is an accepted limitation of serving sources instead of a
 * bundle.
 *
 * Provider is supplied per call, so one instance resolves every owner's files
 * through the same logic, and the ladder itself lives in the caller
 * ({@see View}) so this class stays a pure "provider + path → URL" function.
 */
final class NativeModulePipeline implements PipelineInterface
{
	/**
	 * The algorithm used to fingerprint a published file's contents.
	 */
	private const string HASH_ALGORITHM = 'sha256';

	/**
	 * How much of the content hash goes in the URL.
	 */
	private const int HASH_LENGTH = 10;

	/**
	 * The published directory names, memoized per owner id.
	 *
	 * @var array<string, string>
	 */
	private array $directories = [];

	/**
	 * The file existence probes, memoized per owner and path — negative
	 * results included, since ladder probing mostly misses.
	 *
	 * @var array<string, bool>
	 */
	private array $existence = [];

	/**
	 * The content hashes, memoized per published file for this request.
	 *
	 * @var array<string, string>
	 */
	private array $hashes = [];

	/**
	 * @param null|CacheItemPoolInterface $hashCache the persistent hash cache,
	 *                                               omitted in development so no
	 *                                               hashing is persisted
	 */
	public function __construct(
		private readonly ConfigInterface $config,
		private readonly BaseInterface $baseUrl,
		private readonly ?CacheItemPoolInterface $hashCache = null
	) {}

	/**
	 * {@inheritDoc}
	 */
	public function has(AssetsInterface $provider, string $entry): bool
	{
		$path = $this->barePath($entry);

		return $this->existence[$provider->getId() . "\0" . $path]
			??= is_file($this->publishedPath($provider, $path));
	}

	/**
	 * {@inheritDoc}
	 *
	 * @throws AssetNotFoundException when the provider does not publish the file
	 */
	public function url(AssetsInterface $provider, string $entry): string
	{
		[, $suffix] = $this->splitSuffix($entry);
		$barePath   = $this->barePath($entry);
		$file       = $this->publishedPath($provider, $barePath);

		$exists = $this->existence[$provider->getId() . "\0" . $barePath] ??= is_file($file);

		if (!$exists) {
			throw AssetNotFoundException::missingFromOwner($entry, $provider->getId());
		}

		$url = $this->baseUrl->toNative()
			. '/' . ConfigInterface::ASSETS_DIR
			. '/' . $this->directory($provider)
			. '/' . $barePath;

		return $url . $this->versionSuffix($suffix, $this->hash($file));
	}

	/**
	 * {@inheritDoc}
	 *
	 * A native module entry point is one file and one tag: a stylesheet is a
	 * `<link>`, a module is a `<script type="module">`. There is no bundle to
	 * derive CSS from and no chunk graph to preload, so anything that is
	 * neither is a programmer error rather than an asset to guess at.
	 *
	 * @throws RuntimeException when the entry point is not a stylesheet or a module
	 */
	public function entrypoint(AssetsInterface $provider, string $entry): string
	{
		$path = $this->barePath($entry);
		$url  = $this->url($provider, $entry);

		if (str_ends_with($path, '.css')) {
			return sprintf('<link rel="stylesheet" href="%s">', $url);
		}

		if (str_ends_with($path, '.js')) {
			return sprintf('<script type="module" src="%s"></script>', $url);
		}

		throw new RuntimeException(sprintf(
			'Entry point "%s" is neither a stylesheet nor a module; native module '
			. 'entry points resolve only .css and .js files.',
			$entry
		));
	}

	/**
	 * Splits a trailing query string or fragment off a path.
	 *
	 * @return array{string, string} the bare path and the trailing `?query`/`#fragment`
	 */
	private function splitSuffix(string $entry): array
	{
		$offset = strcspn($entry, '?#');

		return [substr($entry, 0, $offset), substr($entry, $offset)];
	}

	/**
	 * The bare path of an entry, with any trailing query or fragment removed.
	 *
	 * Every entry this pipeline sees passes through here, so an empty path or
	 * one that climbs out of the published directory is refused at this
	 * boundary rather than trusted to a caller.
	 *
	 * @throws InvalidAssetNameException when the path is empty or not relative
	 */
	private function barePath(string $entry): string
	{
		[$path] = $this->splitSuffix($entry);

		return Name::fromPath($path)->path();
	}

	/**
	 * Combines the caller's own suffix with the version query.
	 *
	 * A provided query keeps its parameters (`?v=<hash>&foo=1`); a fragment is
	 * appended after the version (`?v=<hash>#anchor`).
	 */
	private function versionSuffix(string $suffix, string $hash): string
	{
		if ('' === $suffix) {
			return '?v=' . $hash;
		}

		if (str_starts_with($suffix, '?')) {
			return '?v=' . $hash . '&' . substr($suffix, 1);
		}

		return '?v=' . $hash . $suffix;
	}

	/**
	 * The published directory name of the provider.
	 */
	private function directory(AssetsInterface $provider): string
	{
		return $this->directories[$provider->getId()]
			??= Owner::fromString($provider->getId())->directory();
	}

	/**
	 * The absolute path a provider's asset is published at.
	 */
	private function publishedPath(AssetsInterface $provider, string $path): string
	{
		return $this->config->publicPath
			. '/' . ConfigInterface::ASSETS_DIR
			. '/' . $this->directory($provider)
			. '/' . ltrim($path, '/');
	}

	/**
	 * The content hash of a published file, memoized per request and, in
	 * production, persisted so a normal request hashes nothing.
	 */
	private function hash(string $file): string
	{
		return $this->hashes[$file] ??= $this->resolveHash($file);
	}

	/**
	 * Resolves a file's content hash, consulting the persistent cache when one
	 * is configured and its entry still describes the file on disk.
	 */
	private function resolveHash(string $file): string
	{
		if (null === $this->hashCache) {
			return $this->digest($file);
		}

		$mtime = filemtime($file);
		$size  = filesize($file);

		if (false === $mtime || false === $size) {
			return $this->digest($file);
		}

		$item   = $this->hashCache->getItem($this->cacheKey($file));
		$cached = $item->isHit() ? $item->get() : null;

		if (
			is_array($cached)
			&& ($cached['mtime'] ?? null) === $mtime
			&& ($cached['size'] ?? null) === $size
			&& is_string($cached['hash'] ?? null)
		) {
			return $cached['hash'];
		}

		$hash = $this->digest($file);

		$item->set(['mtime' => $mtime, 'size' => $size, 'hash' => $hash]);
		$this->hashCache->save($item);

		return $hash;
	}

	/**
	 * A deterministic cache key for a published file.
	 *
	 * Hashed because a filesystem path contains characters PSR-6 reserves.
	 */
	private function cacheKey(string $file): string
	{
		return 'asset.hash.' . sha1($file);
	}

	/**
	 * The content digest of a file: the first characters of its sha256.
	 *
	 * A file that cannot be read hashes as the empty string rather than
	 * throwing — `url()` has already established it exists, and a read failure
	 * at this point (a race, a permission change) must not take the page down.
	 */
	private function digest(string $file): string
	{
		$contents = file_get_contents($file);

		return substr(
			hash(self::HASH_ALGORITHM, false !== $contents ? $contents : ''),
			0,
			self::HASH_LENGTH
		);
	}
}
