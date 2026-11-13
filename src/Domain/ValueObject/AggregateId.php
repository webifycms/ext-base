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
 * The identifier of a single record, such as a user or a post.
 *
 * The identifier is a ULID — a 26-character code built from the moment the
 * record was created plus a random part, which makes it unique and makes
 * records sort in the order they were created. Because the code is fixed at
 * 26 characters and may only use certain letters, a wrong identifier is
 * refused rather than stored.
 */
abstract readonly class AggregateId
{
	/**
	 * The pattern an identifier has to match:
	 * - Must be exactly 26 characters.
	 * - First character must be 0-7 (to prevent overflow).
	 * - Uses Base32 (excludes I, L, O, U to avoid ambiguity and accidental profanity).
	 */
	private const string REGEX_PATTERN = '/^[0-7][0-9A-HJKMNP-TV-Z]{25}$/i';

	/**
	 * The identifier as plain text, always in capital letters.
	 */
	private string $value;

	/**
	 * The identifier is only built through the factory method, so that every
	 * identifier goes through the same check.
	 */
	final public function __construct(
		string $value
	) {
		if (!$this->isValid($value)) {
			$this->throwException($value);
		}

		$this->value = strtoupper($value);
	}

	public function __toString(): string
	{
		return $this->value;
	}

	public function toNative(): string
	{
		return $this->value;
	}

	/**
	 * Tells whether the two identifiers point at the same record.
	 */
	public function equals(AggregateId $other): bool
	{
		return $this->toNative() === $other->toNative();
	}

	public static function fromString(string $value): static
	{
		return new static($value);
	}

	/**
	 * Raises the error the subclass chose for an identifier that breaks the
	 * rule.
	 */
	abstract protected function throwException(string $value): never;

	/**
	 * Tells whether the value matches the pattern an identifier has to follow.
	 */
	private function isValid(string $value): bool
	{
		return preg_match(self::REGEX_PATTERN, $value) === 1;
	}
}
