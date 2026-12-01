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
 * One way a visitor can sign in.
 *
 * The CMS has its own ways of signing in — a password, a code sent by text
 * message, a link sent by email — and other packages can add more. Every one
 * of them is written as a class that follows this contract, so the sign-in
 * service can treat them all the same way.
 *
 * A sign-in method only starts the sign-in; it does not finish it.
 *
 * A package that adds its own way to sign in registers it through its
 * service provider.
 */
interface StrategyInterface
{
	/**
	 * Returns the name of this sign-in method, such as `password` or
	 * `magic-link`.
	 *
	 * The name is used in two places: to find the method in the list of
	 * registered methods, and to say which method the visitor asked for.
	 */
	public function getIdentifier(): string;

	/**
	 * Tells whether this sign-in method is the one that can handle what the
	 * visitor sent.
	 */
	public function isSupported(CredentialsInterface $credentials): bool;

	/**
	 * Starts signing the user in with what the visitor sent, for example by
	 * sending them a code.
	 *
	 * @param CredentialsInterface $requestCredentials the credentials used for authentication request
	 */
	public function initiate(
		CredentialsInterface $requestCredentials,
		UserCredentials $userCredentials
	): void;
}
