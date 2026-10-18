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

use InvalidArgumentException;
use Psr\Http\Message\{UriFactoryInterface, UriInterface};
use Webify\Base\Infrastructure\Contract\{
	BaseUrlInterface,
	CurrentRequestInterface,
	CurrentUrlInterface,
	UrlScheme,
	UrlType,
};
use Webify\Base\Infrastructure\Exception\CurrentUrlUnavailableException;

use function strtolower;

/**
 * Implementation for the URLs of the request being handled.
 *
 * Both methods read the request rather than being given it. That is what makes
 * them convenient from a template, and it is also why the service is worth keeping
 * separate from {@see UrlGenerator}: this one has nothing to say in a process where
 * no request is in flight, and pretending otherwise is how a mailer ends up
 * rendering a link to whichever URL a previous job happened to visit.
 */
final readonly class CurrentUrl implements CurrentUrlInterface
{
	/**
	 * The constructor.
	 */
	public function __construct(
		private CurrentRequestInterface $currentRequest,
		private BaseUrlInterface $baseUrl,
		private UriFactoryInterface $uriFactory
	) {}

	/**
	 * {@inheritDoc}
	 */
	public function current(UrlType $type = UrlType::Relative, bool $withQuery = true): string
	{
		return $this->build($this->requestTarget($this->requireRequestUri(), $withQuery), $type);
	}

	/**
	 * {@inheritDoc}
	 */
	public function previous(UrlType $type = UrlType::Relative): ?string
	{
		$request = $this->currentRequest->current();

		if (null === $request) {
			return null;
		}

		$referer = $request->getHeaderLine('Referer');

		if ('' === $referer) {
			return null;
		}

		try {
			$refererUri = $this->uriFactory->createUri($referer);
		} catch (InvalidArgumentException) {
			// A malformed header is not worth reporting: the sender controls it, and
			// there is nothing actionable behind it. PSR-7's own
			// InvalidArgumentException extends the SPL one, so this catches both.
			return null;
		}

		// The header is chosen by whoever sent the request, so it is only honoured
		// when it names this exact origin. A different host, scheme or port is not
		// somewhere this application should be offering a way back to, and returning
		// it would leave the caller free to redirect straight off-site.
		if (!$this->isSameOrigin($refererUri, $request->getUri())) {
			return null;
		}

		return $this->build($this->requestTarget($refererUri), $type);
	}

	/**
	 * Returns the URI of the request being handled.
	 *
	 * @throws CurrentUrlUnavailableException if there is no request being handled
	 */
	private function requireRequestUri(): UriInterface
	{
		$request = $this->currentRequest->current();

		if (null === $request) {
			throw CurrentUrlUnavailableException::withoutRequest();
		}

		return $request->getUri();
	}

	/**
	 * Builds the request target — path plus optional query — for the given URI.
	 */
	private function requestTarget(UriInterface $uri, bool $withQuery = true): string
	{
		$path  = '/' . ltrim($uri->getPath(), '/');
		$query = $withQuery ? $uri->getQuery() : '';

		return $path . ('' !== $query ? '?' . $query : '');
	}

	/**
	 * Whether the two URIs name the same scheme, host and port.
	 *
	 * The scheme comparison is plain string equality, never `UrlScheme`. It arrived on
	 * the wire and may be any scheme at all; mapping it onto a two-case enum would
	 * make every unrecognised scheme collapse to the same value, so a referer on a
	 * scheme this application never serves would compare equal to the request's.
	 *
	 * @see UrlScheme for why the enum covers only configured schemes
	 */
	private function isSameOrigin(UriInterface $candidate, UriInterface $current): bool
	{
		return strtolower($candidate->getScheme()) === strtolower($current->getScheme())
			&& strtolower($candidate->getHost()) === strtolower($current->getHost())
			&& $this->effectivePort($candidate) === $this->effectivePort($current);
	}

	/**
	 * The port the URI addresses, falling back to the scheme's default so that an
	 * implicit and an explicit port compare equal.
	 *
	 * A scheme with no known default yields null, which compares equal only to
	 * another null — the honest answer when nothing implies a port.
	 */
	private function effectivePort(UriInterface $uri): ?int
	{
		if (null !== $uri->getPort()) {
			return $uri->getPort();
		}

		// Reached only for a scheme this application could serve. The lookup is
		// deliberately allowed to miss, unlike the comparison above.
		return UrlScheme::tryFrom(strtolower($uri->getScheme()))?->defaultPort();
	}

	/**
	 * Build the URL for the given request target and type.
	 */
	private function build(string $path, UrlType $type): string
	{
		return match ($type) {
			UrlType::Relative    => $path,
			// The origin, not the base URL in full: the path arrived from the client
			// already carrying the subdirectory the application is mounted under, so
			// using the base URL's own path here would repeat it.
			UrlType::Absolute    => $this->baseUrl->toOrigin() . $path,
			UrlType::NetworkPath => $this->baseUrl->toOrigin('') . $path
		};
	}
}
