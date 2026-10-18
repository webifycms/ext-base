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

namespace Webify\Base\Infrastructure\Service;

use Webify\Base\Application\Service\ConfigInterface;
use Webify\Base\Infrastructure\Contract\{BaseUrlInterface, UrlScheme};
use Webify\Base\Infrastructure\Exception\BaseUrlConfigurationException;

use function is_string;
use function parse_url;
use function sprintf;
use function str_contains;
use function str_starts_with;
use function trim;

/**
 * The implementation for the base URL.
 *
 * Parses a loosely specified base URL configuration value into its structured
 * parts, so scheme/host/port/path ambiguity is resolved once, at boot,
 * rather than reparsed on every URL generation call.
 *
 * Accepts any of:
 *  ''                           -> not configured
 *  'example.com'                -> host only, no scheme
 *  'example.com:8080'           -> host with port
 *  '//example.com'              -> explicit protocol-relative
 *  'https://example.com'        -> full, with scheme
 *  'https://example.com/blog'   -> full, with a subdirectory prefix
 */
final readonly class BaseUrl implements BaseUrlInterface
{
	/**
	 * Private constructor enforces the use of the factory method.
	 *
	 * The scheme is held as a plain string rather than a `UrlScheme`, because it is
	 * an observation of what was configured rather than a choice from a closed set.
	 * The two are treated differently on purpose — see {@see self::fromConfig()}.
	 */
	private function __construct(
		private ?string $scheme,
		private string $host,
		private ?int $port,
		private string $path
	) {}

	/**
	 * Factory method to initialize this from the config.
	 *
	 * The scheme is decided by two sources, and they are deliberately not treated
	 * alike. `defaultUrlScheme` is a *setting* drawn from a closed set — an
	 * installation either serves HTTP or serves HTTPS — so an unusable value there is
	 * corrected to the default, because there is no third possibility to prefer.
	 * A scheme written into `baseUrl` is an *observation*: it states where the site
	 * lives. Correcting `htttps://example.com` to `https://example.com` would render
	 * a plausible URL on a protocol nobody asked for, which is much harder to notice
	 * than an obviously broken one, so it is reported exactly as written.
	 *
	 * @throws BaseUrlConfigurationException if the configurred base URL is not valid
	 */
	public static function fromConfig(ConfigInterface $config): self
	{
		// A configured base URL is expected to be a string. Anything else is
		// treated as absent rather than cast into one: a number or a boolean
		// states no host for a URL to point at.
		$configured = $config->get('baseUrl');
		$baseUrl    = is_string($configured) ? $configured : '';
		$normalized = trim($baseUrl);
		// parse_url() only extracts the host correctly when a scheme or a
		// leading "//" is present, so normalize bare host values first.
		if ('' === $normalized) {
			return new self(null, '', null, '');
		}

		if (!str_contains($normalized, '://') && !str_starts_with($normalized, '//')) {
			$normalized = '//' . $normalized;
		}

		$parts = parse_url($normalized);

		if (false === $parts || !isset($parts['host']) || '' === $parts['host']) {
			throw BaseUrlConfigurationException::forInvalid($baseUrl);
		}

		$configured = $parts['scheme'] ?? null;

		// A scheme written into the base URL wins; the default only stands in for a
		// base URL given as a bare host.
		$scheme = is_string($configured) && '' !== $configured
			? $configured
			: UrlScheme::fromConfig($config->get('defaultUrlScheme'))->value;

		return new self(
			$scheme,
			$parts['host'],
			$parts['port'] ?? null,
			rtrim($parts['path'] ?? '', '/')
		);
	}

	/**
	 * {@inheritdoc}
	 *
	 * @throws BaseUrlConfigurationException if base URL is not configurred
	 */
	public function toNative(string|UrlScheme|null $scheme = null): string
	{
		if ('' === $this->host) {
			throw BaseUrlConfigurationException::notConfigured();
		}

		return $this->format($this->affectiveScheme($scheme), withPrefix: true);
	}

	/**
	 * {@inheritdoc}
	 *
	 * @throws BaseUrlConfigurationException if base URL is not configurred
	 */
	public function toOrigin(string|UrlScheme|null $scheme = null): string
	{
		if ('' === $this->host) {
			throw BaseUrlConfigurationException::notConfigured();
		}

		return $this->format($this->affectiveScheme($scheme), withPrefix: false);
	}

	/**
	 * {@inheritdoc}
	 */
	public function hasScheme(): bool
	{
		return null !== $this->scheme;
	}

	/**
	 * {@inheritdoc}
	 */
	public function getScheme(): ?string
	{
		return $this->scheme;
	}

	/**
	 * {@inheritdoc}
	 */
	public function getHost(): string
	{
		return $this->host;
	}

	/**
	 * {@inheritdoc}
	 */
	public function getPathPrefix(): string
	{
		return $this->path;
	}

	/**
	 * Resolves the caller's scheme argument to the string that will be rendered.
	 *
	 * `null` defers to the configured scheme. An empty string is preserved verbatim,
	 * because it is the caller's way of asking for a protocol-relative result and must
	 * not collapse into the configured scheme on the way through.
	 *
	 * @param null|string|UrlScheme $scheme the requested scheme, if any
	 */
	private function affectiveScheme(string|UrlScheme|null $scheme): string
	{
		if (null === $scheme) {
			return $this->scheme ?? '';
		}

		if ($scheme instanceof UrlScheme) {
			return $scheme->value;
		}

		return $scheme;
	}

	/**
	 * Renders the authority under the given scheme, with or without the prefix.
	 *
	 * @param null|string $affectiveScheme the scheme to render under; empty yields
	 *                                     a protocol-relative value
	 */
	private function format(?string $affectiveScheme, bool $withPrefix): string
	{
		$url    = null !== $this->port ? sprintf('%s:%s', $this->host, $this->port) : $this->host;
		$prefix = $withPrefix ? $this->path : '';

		// An empty (or null) effective scheme yields a protocol-relative URL,
		// while a concrete base URL must not end with a trailing slash so that
		// consumers can safely append a "/path" segment.
		return '' === (string) $affectiveScheme
			? sprintf('//%s%s', $url, $prefix)
			: sprintf('%s://%s%s', $affectiveScheme, $url, $prefix);
	}
}
