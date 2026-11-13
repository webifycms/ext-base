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

namespace Webify\Base\Domain\Contract\Authorization;

/**
 * Something a user may or may not be allowed to do something to, such as a
 * document or a page.
 */
interface AuthorizableResourceInterface
{
	/**
	 * Returns the scope as text.
	 *
	 * The scope says how broad the access is, so that a rule can be written
	 * for a whole group of resources at once.
	 */
	public function resourceScope(): string;

	/**
	 * Returns the kind of resource as text, such as `document`.
	 *
	 * Rules are written against the kind rather than against one single
	 * resource.
	 */
	public function resourceType(): string;

	/**
	 * Returns the identifier of this particular resource.
	 */
	public function resourceId(): string;

	/**
	 * Returns the identifier of the user or package that owns the resource, or
	 * null when it has no owner.
	 *
	 * @return null|string the owner ID of the resource, or null if not available
	 */
	public function ownerId(): ?string;

	/**
	 * Returns the identifier of the site the resource belongs to, or null when
	 * it is not set.
	 *
	 * A site is one of several separate sites sharing the same installation.
	 *
	 * @return null|string the tenant ID or null if not set
	 */
	public function tenantId(): ?string;
}
