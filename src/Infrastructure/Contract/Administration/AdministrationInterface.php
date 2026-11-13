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

namespace Webify\Base\Infrastructure\Contract\Administration;

use Webify\Base\Infrastructure\Contract\Url\Type;

/**
 * The administration area of the site.
 */
interface AdministrationInterface
{
	/**
	 * The administration path used when the site does not configure one.
	 */
	public const string DEFAULT_PATH = 'administration';

	/**
	 * Whether the request being handled is served by the administration.
	 *
	 * The check compares the request's host and path against the configured
	 * administration address. When the administration uses a dedicated host,
	 * the host must match; when it uses a path only, the request may come
	 * from any host that serves the application. A route prefix match keeps
	 * `/administrator` and `/admin-tools` from being treated as the
	 * administration.
	 */
	public function isAdministration(): bool;

	/**
	 * The route group prefix, with a leading slash (for example `/administration`).
	 */
	public function getPathPrefix(): string;

	/**
	 * The administration path, without slashes at the front or the back.
	 *
	 * This is the value the administration's routes are grouped under, and the
	 * one `isAdministration()` compares a route's prefix against.
	 */
	public function getPath(): string;

	/**
	 * The address of the administration area.
	 *
	 * When the administration uses a dedicated host and a relative URL is
	 * requested, the path-based address is returned because a relative URL
	 * cannot name a different host.
	 *
	 * @param Type $type relative or absolute, default relative
	 */
	public function getUrl(Type $type = Type::Relative): string;
}
