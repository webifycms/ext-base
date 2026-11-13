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

namespace Webify\Base\Domain\Contract\Authorization\Guard;

use Webify\Base\Domain\Contract\Authorization\{AuthorizableResourceInterface, AuthorizableSubjectInterface};
use Webify\Base\Domain\Exception\AccessDeniedException;

/**
 * Checks whether a user is allowed to do something, and stops the request when
 * they are not.
 *
 * Callers do not have to work out for themselves what is allowed: they say
 * what is being done and to what, and the check either passes or the request
 * is stopped.
 */
interface AccessGuardInterface
{
	/**
	 * Checks whether the subject is allowed to perform the action on the
	 * resource, and stops the request if they are not.
	 *
	 * @param string                        $action   the action being performed
	 * @param AuthorizableSubjectInterface  $subject  the subject performing the action
	 * @param AuthorizableResourceInterface $resource the resource being accessed
	 *
	 * @throws AccessDeniedException if access is denied
	 */
	public function guard(
		string $action,
		AuthorizableSubjectInterface $subject,
		AuthorizableResourceInterface $resource
	): void;
}
