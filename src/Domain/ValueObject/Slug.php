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
 * The short lowercase name a record is known by, such as `acme-admin`.
 *
 * A slug may only contain lowercase letters, numbers and single hyphens, and
 * may not start or end with a hyphen. The rule is applied here so that every
 * slug in the system looks the same and can safely be used in a web address.
 */
abstract readonly class Slug
{
	/**
	 * The pattern a slug has to match:
	 * - Must be lowercase.
	 * - Must contain only letters, numbers, and hyphens.
	 * - Must not start or end with a hyphen.
	 * - Must not contain consecutive hyphens.
	 */
	private const string PATTERN_FORMAT = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

	/**
	 * The slug is only built through the factory method, so that every slug
	 * goes through the same check.
	 */
	final public function __construct(private string $value)
	{
		if (!$this->isValid()) {
			$this->throwException($this->value);
		}
	}

	public function __toString(): string
	{
		return $this->value;
	}

	public static function fromString(string $value): static
	{
		return new static($value);
	}

	public function toNative(): string
	{
		return $this->value;
	}

	/**
	 * Tells whether the two slugs are the same.
	 *
	 * @param Slug $other the instance to compare with the current object
	 *
	 * @return bool true if both instances are considered equal, false otherwise
	 */
	public function equals(self $other): bool
	{
		return $this->toNative() === $other->toNative();
	}

	/**
	 * Raises the error the subclass chose for a slug that breaks the rule.
	 */
	abstract protected function throwException(string $value): never;

	/**
	 * Tells whether the value matches the pattern a slug has to follow.
	 */
	private function isValid(): bool
	{
		return (bool) preg_match(self::PATTERN_FORMAT, $this->value);
	}
}
