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

/**
 * The contract for base URL.
 */
interface BaseUrlInterface
{
	/**
	 * Get the native string value of the base URL.
	 *
	 * The scheme may be given as a {@see UrlScheme}, as a bare string for a scheme
	 * this application does not model as a case, or as `''` to request a
	 * protocol-relative result. `null` means "whatever this URL was configured with".
	 */
	public function toNative(string|UrlScheme|null $scheme = null): string;

	/**
	 * Get the native string value of the base URL's origin: scheme, host and port,
	 * without the path prefix.
	 *
	 * Needed by anything holding a path that already contains the prefix — a path
	 * taken from the incoming request, rather than one generated from a route.
	 *
	 * @see self::toNative() for the meaning of `$scheme`
	 */
	public function toOrigin(string|UrlScheme|null $scheme = null): string;

	/**
	 * Check weather has scheme.
	 */
	public function hasScheme(): bool;

	/**
	 * Returns the scheme as a native string value, or null when unconfigured.
	 */
	public function getScheme(): ?string;

	/**
	 * Returns the host.
	 */
	public function getHost(): string;

	/**
	 * Returns the path prefix.
	 */
	public function getPathPrefix(): string;
}
