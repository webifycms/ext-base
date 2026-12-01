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

namespace Webify\Base\Infrastructure\Service\Url;

use InvalidArgumentException;
use Psr\Http\Message\{UriFactoryInterface, UriInterface};
use Webify\Base\Infrastructure\Contract\Http\CurrentRequestInterface;
use Webify\Base\Infrastructure\Contract\Url\{BaseInterface, CurrentInterface, Scheme, Type};
use Webify\Base\Infrastructure\Exception\CurrentUrlUnavailableException;

use function strtolower;

/**
 * The addresses of the request being handled and of the page that led to it.
 *
 * Both read the request instead of being given it, which is what makes them
 * easy to use from a template. It is also why this is kept apart from
 * {@see Generator}: in a process where no request is being handled — a
 * mailer, for instance — it has nothing to say, and pretending otherwise is how
 * a mail ends up with a link to whichever address an earlier job happened to
 * visit.
 */
final readonly class Current implements CurrentInterface
{
	public function __construct(
		private CurrentRequestInterface $currentRequest,
		private BaseInterface $baseUrl,
		private UriFactoryInterface $uriFactory
	) {}

	/**
	 * {@inheritDoc}
	 */
	public function current(Type $type = Type::Relative, bool $withQuery = true): string
	{
		return $this->build($this->requestTarget($this->requireRequestUri(), $withQuery), $type);
	}

	/**
	 * {@inheritDoc}
	 */
	public function previous(Type $type = Type::Relative): ?string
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
			// A broken header is not worth reporting: whoever sent the request
			// controls it, and there is nothing to act on behind it. The PSR-7
			// error extends the standard one, so this catches both.
			return null;
		}

		// Whoever sent the request chose this header, so it is only used when
		// it names this exact site. Another host, protocol or port is not
		// somewhere this site should offer a way back to, and handing it over
		// would let the caller send the visitor off to another site.
		if (!$this->isSameOrigin($refererUri, $request->getUri())) {
			return null;
		}

		return $this->build($this->requestTarget($refererUri), $type);
	}

	/**
	 * The address of the request being handled.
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
	 * The part of the address that names what was asked for: the path, and
	 * the query string when it is wanted.
	 */
	private function requestTarget(UriInterface $uri, bool $withQuery = true): string
	{
		$path  = '/' . ltrim($uri->getPath(), '/');
		$query = $withQuery ? $uri->getQuery() : '';

		return $path . ('' !== $query ? '?' . $query : '');
	}

	/**
	 * Whether the two addresses name the same protocol, host and port.
	 *
	 * The protocols are compared as plain text, never through `Url\Scheme`. A
	 * protocol arrives from the network and may be anything at all; putting
	 * every unrecognized one and the same bucket would make a referring page on
	 * a protocol this site never serves compare equal to the request's.
	 *
	 * @see Scheme for why the enum covers only configured schemes
	 */
	private function isSameOrigin(UriInterface $candidate, UriInterface $current): bool
	{
		return strtolower($candidate->getScheme()) === strtolower($current->getScheme())
			&& strtolower($candidate->getHost()) === strtolower($current->getHost())
			&& $this->effectivePort($candidate) === $this->effectivePort($current);
	}

	/**
	 * The port the address points at, falling back to the protocol's default
	 * so that a written-out port and a left-out one compare equal.
	 *
	 * A protocol with no known default gives null, which matches only another
	 * null — the honest answer when nothing implies a port.
	 */
	private function effectivePort(UriInterface $uri): ?int
	{
		if (null !== $uri->getPort()) {
			return $uri->getPort();
		}

		// Only a protocol this site could serve reaches this point. The lookup
		// is allowed to come up empty, unlike the comparison above.
		return Scheme::tryFrom(strtolower($uri->getScheme()))?->defaultPort();
	}

	/**
	 * The address of the given path, in the shape asked for.
	 */
	private function build(string $path, Type $type): string
	{
		return match ($type) {
			Type::Relative    => $path,
			// The site itself, not the base address in full: the path came from
			// the visitor already carrying the subfolder the site sits in, so
			// using the base address's own path here would repeat it.
			Type::Absolute    => $this->baseUrl->toOrigin() . $path,
			Type::NetworkPath => $this->baseUrl->toOrigin('') . $path
		};
	}
}
