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
 * Looks up the stored details of a user by their email address.
 *
 * Signing in needs the user's email address, password and second-step
 * setting, and nothing else. Keeping the lookup to those few details means
 * the code that checks a password does not have to know how user accounts are
 * stored.
 */
interface UserCredentialsLookupInterface
{
	/**
	 * Returns the stored details of the user with that email address, or null
	 * when no user has it.
	 *
	 * @param string $email the email address to search for
	 *
	 * @return null|UserCredentials returns the UserCredential object if found, or null if no match is found
	 */
	public function findByEmail(string $email): ?UserCredentials;
}
