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

namespace Webify\Base\Domain\ValueObject;

/**
 * An email address, checked before it is stored.
 *
 * The address is put into lower case and its surrounding spaces are removed,
 * so that `Jane@Example.com` and `jane@example.com` count as the same
 * address. It also has to be a valid address and no longer than 254
 * characters, which is the longest an email address may be.
 */
abstract readonly class Email
{
	/**
	 * The max length of the email address is 254 characters (RFC 5321 limit).
	 */
	private const int MAX_LENGTH = 254;

	/**
	 * The address is only built through the factory method, so that every
	 * address goes through the same checks.
	 */
	final private function __construct(private string $value)
	{
		if (!$this->isValid()) {
			$this->throwException($this->value);
		}

		// The subclass may add rules of its own, such as refusing disposable addresses.
		$this->validateDomainRules($this->value);
	}

	public function __toString(): string
	{
		return $this->value;
	}

	public static function fromString(string $value): static
	{
		return new static(mb_strtolower(trim($value)));
	}

	public function toNative(): string
	{
		return $this->value;
	}

	/**
	 * Tells whether the two addresses are the same once both have been put
	 * into lower case.
	 */
	public function equals(Email $other): bool
	{
		return $this->toNative() === $other->toNative();
	}

	/**
	 * A subclass can add rules of its own here, such as refusing disposable
	 * addresses. When an address breaks one of them, the method has to stop
	 * and report the problem.
	 */
	abstract protected function validateDomainRules(string $value): void;

	/**
	 * Raises the error the subclass chose for an address that breaks the rule.
	 */
	abstract protected function throwException(string $value): never;

	/**
	 * Tells whether the address is a usable email address.
	 */
	private function isValid(): bool
	{
		if ('' === $this->value) {
			return false;
		}

		if (mb_strlen($this->value) > self::MAX_LENGTH) {
			return false;
		}

		if (filter_var($this->value, FILTER_VALIDATE_EMAIL) === false) {
			return false;
		}

		return true;
	}
}
