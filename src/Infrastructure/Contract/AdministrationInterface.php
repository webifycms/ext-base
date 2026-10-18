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
 * Contract for administration.
 */
interface AdministrationInterface
{
	/**
	 * Default administration path when it is not configured.
	 */
	public const string DEFAULT_PATH = 'administration';

	/**
	 * Whether the request being handled is served by the administration's routes.
	 *
	 * The answer comes from which route matched, not from where the request
	 * pointed, so a path that merely begins with the administration path
	 * (`/administrator`, `/admin-tools`) does not count and a request no route
	 * matched reports false rather than guessing. Null from the group scope —
	 * nothing matched, or a process that is not dispatching — reads as false.
	 */
	public function isAdministration(): bool;

	/**
	 * Returns the route group prefix with a leading slash (e.g. `/administration`).
	 */
	public function getPathPrefix(): string;

	/**
	 * The administration path, normalized and without surrounding slashes.
	 *
	 * This is the value that feeds the route group the administration's routes
	 * are registered in, so it is also the prefix `isAdministration()` compares
	 * a group scope against.
	 */
	public function getPath(): string;

	/**
	 * Returns administration URL.
	 *
	 * @param UrlType $type relative or absolute, default relative
	 */
	public function getUrl(UrlType $type = UrlType::Relative): string;
}
