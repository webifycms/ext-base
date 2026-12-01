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

namespace Webify\Base\Test\Unit\Domain\ValueObject\Example;

use InvalidArgumentException;
use Webify\Base\Domain\ValueObject\Email;

/**
 * An email address for the tests to use.
 *
 * The real class leaves the wording of the error to the subclass, so this one
 * supplies its own.
 */
final readonly class ExampleEmail extends Email
{
	/**
	 * {@inheritDoc}
	 *
	 * The three providers named below are throwaway addresses, and refusing
	 * them is the rule the tests check.
	 */
	protected function validateDomainRules(string $value): void
	{
		[, $domain]     = explode('@', $value);
		$blockedDomains = ['tempmail.com', 'mailinator.com', 'guerrillamail.com'];

		if (in_array($domain, $blockedDomains, true)) {
			throw new InvalidArgumentException(
				'Disposable email addresses are not allowed.'
			);
		}
	}

	/**
	 * {@inheritDoc}
	 */
	protected function throwException(string $value): never
	{
		throw new InvalidArgumentException('Invalid email: ' . $value);
	}
}
