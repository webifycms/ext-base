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

/**
 * The address the site is reached at.
 */
interface BaseInterface
{
	/**
	 * The base address as text.
	 *
	 * The scheme may be given as a {@see Scheme}, as plain text for a scheme
	 * the application does not know about, or as `''` for an address with no
	 * scheme at all. `null` means "use the scheme this address was configured
	 * with".
	 */
	public function toNative(Scheme|string|null $scheme = null): string;

	/**
	 * The base address without the folder the site lives in: scheme, host and
	 * port only.
	 *
	 * Needed by anything holding a path that already includes that folder — a
	 * path taken from the incoming request rather than one built from a route.
	 *
	 * @see self::toNative() for the meaning of `$scheme`
	 */
	public function toOrigin(Scheme|string|null $scheme = null): string;

	/**
	 * Whether the address includes a scheme.
	 */
	public function hasScheme(): bool;

	/**
	 * The scheme as text, or null when the address has none.
	 */
	public function getScheme(): ?string;

	/**
	 * The host name of the address.
	 */
	public function getHost(): string;

	/**
	 * The folder the site lives in, if any.
	 */
	public function getPathPrefix(): string;
}
