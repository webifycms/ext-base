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

use Webify\Base\Contract\KeyValueReaderInterface;

/**
 * What the visitor sent in order to sign in.
 */
interface CredentialsInterface extends KeyValueReaderInterface
{
	/**
	 * Returns the name of the sign-in method being used, such as `password` or
	 * `magic-link`.
	 *
	 * The sign-in service looks the method up by this name.
	 */
	public function getStrategyIdentifier(): string;

	/**
	 * Returns the values the visitor sent, such as an email address and a
	 * password or a one-time code.
	 *
	 * Which values are needed depends on the sign-in method:
	 *
	 * 1. Signing in with an email address and a password needs the email
	 *    address and the password.
	 * 2. Signing in with a second step, such as a code sent by text message,
	 *    needs that code.
	 *
	 * @return array<string, mixed>
	 */
	public function getPayload(): array;
}
