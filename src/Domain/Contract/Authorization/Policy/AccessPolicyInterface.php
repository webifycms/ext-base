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

namespace Webify\Base\Domain\Contract\Authorization\Policy;

use Webify\Base\Domain\Contract\Authorization\{AuthorizableResourceInterface, AuthorizableSubjectInterface};

/**
 * Decides whether a user is allowed to do something to a resource.
 */
interface AccessPolicyInterface
{
	/**
	 * Tells whether the subject is allowed to perform the action on the
	 * resource. Returns true when they are and false when they are not.
	 *
	 * @param string                        $action   the action being checked for authorization
	 * @param AuthorizableSubjectInterface  $subject  the subject whose authorization is being evaluated
	 * @param AuthorizableResourceInterface $resource the resource for which access is being checked
	 *
	 * @return bool returns true if the subject is authorized to access the resource, false otherwise
	 */
	public function isAllowed(
		string $action,
		AuthorizableSubjectInterface $subject,
		AuthorizableResourceInterface $resource
	): bool;
}
