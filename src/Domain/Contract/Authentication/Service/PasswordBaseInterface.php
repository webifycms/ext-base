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

namespace Webify\Base\Domain\Contract\Authentication\Service;

use Webify\Base\Domain\Contract\Authentication\{AuthenticatedUser, CredentialsInterface};

/**
 * Signs a visitor in with an email address and a password.
 *
 * When the account has a second step switched on, the password is checked but
 * no user is returned: a code is sent out instead, and the sign-in is
 * finished with {@see ChallengeBasedInterface::complete()}.
 */
interface PasswordBaseInterface
{
	/**
	 * Checks the email address and password and, when the account has no
	 * second step, returns the signed-in visitor.
	 *
	 * @param CredentialsInterface $request the credentials used for authentication request
	 */
	public function authenticate(CredentialsInterface $request): ?AuthenticatedUser;
}
