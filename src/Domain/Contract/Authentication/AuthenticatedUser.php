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

use DateTimeImmutable;

/**
 * The visitor who has just proved who they are.
 *
 * Alongside the user's details it carries the two tokens that let the visitor
 * stay signed in without typing their password again.
 */
final readonly class AuthenticatedUser
{
	public function __construct(
		public string $id,
		public string $email,
		public string $displayName,
		public DateTimeImmutable $authenticatedAt,
		public string $accessToken,
		public string $refreshToken
	) {}
}
