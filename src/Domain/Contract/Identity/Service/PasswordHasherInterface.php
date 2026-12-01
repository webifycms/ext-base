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

namespace Webify\Base\Domain\Contract\Identity\Service;

/**
 * Turns a password into a form that is safe to store, and checks a password
 * against that form again.
 */
interface PasswordHasherInterface
{
	/**
	 * Turns a plain password into a scrambled version that is safe to store.
	 *
	 * @param string $password the password to hash
	 *
	 * @return string the resulting hashed string
	 */
	public function hash(string $password): string;

	/**
	 * Checks a plain password against a stored scrambled version.
	 *
	 * @param string $password the plaintext password to verify
	 * @param string $hash     the hash representing the hashed password
	 *
	 * @return bool returns true if the password matches the hash, false otherwise
	 */
	public function verify(string $password, string $hash): bool;
}
