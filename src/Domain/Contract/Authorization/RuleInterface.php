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
 * An extra condition that has to be met before access is granted.
 *
 * A role says what a user may do. A rule asks the further question "even
 * though the role allows this, is it still the right thing to allow here?" —
 * for example, only during working hours, or only for records the user
 * created.
 *
 * Every rule that applies has to agree: if one of them says no, access is
 * refused.
 */
interface RuleInterface
{
	/**
	 * Tells whether this rule applies to the resource at all.
	 *
	 * A rule about working hours, for instance, has nothing to say about a
	 * product photo.
	 */
	public function supports(AuthorizableResourceInterface $resource): bool;

	/**
	 * Tells whether the rule's extra condition is met for this subject and
	 * this resource.
	 *
	 * @param AuthorizableSubjectInterface  $subject  the subject being evaluated
	 * @param AuthorizableResourceInterface $resource the resource being checked for satisfaction
	 *
	 * @return bool true if the subject is satisfied with the resource, otherwise false
	 */
	public function isSatisfied(AuthorizableSubjectInterface $subject, AuthorizableResourceInterface $resource): bool;
}
