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

namespace Webify\Base\Infrastructure\Contract\Url;

use function is_string;
use function strtolower;

/**
 * The protocol a configured site address is served over.
 *
 * This lists the protocols an installation is set up to speak, which is a
 * closed set — a site either serves HTTP or serves HTTPS. It is deliberately
 * not "every protocol that exists": there are hundreds of them, and a request
 * may arrive with any of them.
 *
 * That difference matters. A protocol read off a request or a header is
 * arbitrary and must be compared as plain text, because putting every unknown
 * value in the same bucket would make two different unknown protocols compare
 * equal — and in the check for a referring page, that would treat another
 * site's address as one of ours. Only a *configured* protocol may come
 * through here.
 *
 * An address with no protocol at all is deliberately absent: that is a shape
 * of address, not a protocol, and {@see Type::NetworkPath} already says so.
 *
 * @see ConnectionType
 */
enum Scheme: string
{
	/**
	 * Plain HTTP, with no encryption.
	 */
	case Http = 'http';

	/**
	 * HTTP over an encrypted connection.
	 */
	case Https = 'https';

	/**
	 * The configured protocol, falling back when it is missing or unrecognised.
	 *
	 * A misspelt protocol in the settings is corrected rather than allowed
	 * into an address as `htttps://…`, which would look right and lead
	 * nowhere.
	 */
	public static function fromConfig(mixed $value, self $default = self::Https): self
	{
		if (!is_string($value)) {
			return $default;
		}

		return self::tryFrom(strtolower($value)) ?? $default;
	}

	/**
	 * The port used when an address names this protocol but no port.
	 */
	public function defaultPort(): int
	{
		return match ($this) {
			self::Http  => 80,
			self::Https => 443,
		};
	}

	/**
	 * Whether this protocol is encrypted.
	 */
	public function isSecure(): bool
	{
		return self::Https === $this;
	}
}
