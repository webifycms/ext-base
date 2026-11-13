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

namespace Webify\Base\Domain\Contract\Authentication;

/**
 * The details about a user that signing in needs.
 *
 * Only the facts a sign-in check actually uses are kept here, so the code that
 * checks a password does not have to carry the whole user record around.
 */
final readonly class UserCredentials
{
	/**
	 * @param string $id                 the identifier of the user
	 * @param string $email              the email address of the user
	 * @param string $displayName        the display name of the user
	 * @param string $passwordHash       the hashed password of the user
	 * @param string $status             the status of the user
	 * @param bool   $isTwoFactorEnabled whether two-factor authentication is enabled for the user
	 */
	public function __construct(
		public string $id,
		public string $email,
		public string $displayName,
		public string $passwordHash,
		public string $status,
		public bool $isTwoFactorEnabled
	) {}
}
