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
 * Signs a visitor in without a password, using a second step such as a code
 * sent by text message or a link sent by email.
 *
 * Signing in happens in two halves:
 *
 * 1. {@see initiate()} starts the sign-in and sends the visitor their code or
 *    link.
 * 2. {@see complete()} takes the code or link the visitor sends back and
 *    finishes the sign-in.
 *
 * Every kind of second step finishes here, no matter how it was started, so
 * this service does not need to know the details of any one of them. Adding a
 * new kind of second step means adding a class elsewhere, not changing
 * anything here.
 */
interface ChallengeBasedInterface
{
	/**
	 * Starts signing in without a password and sends the visitor the code or
	 * link they will need to finish.
	 *
	 * @param CredentialsInterface $credentials the credentials used for authentication request
	 */
	public function initiate(CredentialsInterface $credentials): void;

	/**
	 * Finishes signing in using the code or link the visitor sent back, and
	 * returns the signed-in visitor.
	 *
	 * @param CredentialsInterface $credentials the credentials used for authentication request
	 */
	public function complete(CredentialsInterface $credentials): AuthenticatedUser;
}
