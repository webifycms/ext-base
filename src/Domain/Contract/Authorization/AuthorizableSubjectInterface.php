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
 * Someone whose access is being checked, usually a signed-in user.
 */
interface AuthorizableSubjectInterface
{
	/**
	 * Returns the identifier of the person or account being checked.
	 */
	public function subjectId(): string;

	/**
	 * Returns the extra facts known about the subject, such as the team they
	 * belong to, or null when there are none.
	 *
	 * @return null|array<string, string> an associative array of attributes, or null if no attributes are available
	 */
	public function attributes(): ?array;

	/**
	 * Returns the identifier of the site the subject belongs to, or null when
	 * it is not set.
	 *
	 * @return null|string the tenant identifier or null if not available
	 */
	public function tenantId(): ?string;
}
