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

namespace Webify\Base\Infrastructure\Contract;

use function is_string;
use function strtolower;

/**
 * The wire protocol a configured base URL is served over.
 *
 * This enumerates the schemes an *installation* is configured to speak, which is a
 * closed set — an application either serves HTTP or serves HTTPS. It is deliberately
 * not "every URI scheme that exists": the IANA registry has hundreds, and PSR-7
 * requires `UriInterface` to accept whatever a client sends.
 *
 * That distinction is load-bearing. A scheme read off a request or a header is
 * arbitrary and must be compared as a string, because collapsing an unknown value
 * onto a single bucket would make two different unknown schemes compare equal — which
 * in `CurrentUrl`'s referer check would mean treating an off-origin referer as
 * on-origin. Only a *configured* scheme may come through here.
 *
 * Protocol-relative output is absent on purpose: it is a shape of URL, not a scheme,
 * and {@see UrlType::NetworkPath} already expresses that choice.
 *
 * @see UrlType
 */
enum UrlScheme: string
{
	/**
	 * "http" — plaintext.
	 */
	case Http = 'http';

	/**
	 * "https" — TLS.
	 */
	case Https = 'https';

	/**
	 * Resolve a configured scheme, falling back when it is absent or unrecognized.
	 *
	 * A misspelt scheme in config is corrected rather than allowed to reach a URL as
	 * `htttps://…`, which would render but resolve nowhere.
	 */
	public static function fromConfig(mixed $value, self $default = self::Https): self
	{
		if (!is_string($value)) {
			return $default;
		}

		return self::tryFrom(strtolower($value)) ?? $default;
	}

	/**
	 * The port assumed when a URI names this scheme but no port.
	 */
	public function defaultPort(): int
	{
		return match ($this) {
			self::Http  => 80,
			self::Https => 443,
		};
	}

	/**
	 * Whether this scheme transports over TLS.
	 */
	public function isSecure(): bool
	{
		return self::Https === $this;
	}
}
