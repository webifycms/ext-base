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

use Random\RandomException;
use Webify\Base\Domain\Exception\SecureTokenGenerationFailedException;

/**
 * A secret string handed to a client, such as an access token.
 *
 * The string is produced from the computer's own random source, so it cannot
 * be guessed and cannot be worked out from an earlier one. It has to be at
 * least 64 characters long, and a shorter one is refused, so a weak token can
 * never be stored or handed out.
 */
abstract readonly class SecureToken
{
	/**
	 * Minimum length of the access token.
	 */
	protected const int MIN_LENGTH = 64;

	/**
	 * The length of the access token.
	 */
	protected const int LENGTH = 64;

	/**
	 * The token is only built through the factory method, so that every token
	 * goes through the same check.
	 */
	final public function __construct(
		private string $value
	) {
		if (!$this->isValid()) {
			$this->throwException($this->value);
		}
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
	 * Tells whether the two tokens are the same.
	 */
	public function equals(self $other): bool
	{
		return $this->toNative() === $other->toNative();
	}

	/**
	 * Creates a new random token of 64 characters made up of the digits 0-9
	 * and the letters a-f.
	 *
	 * @throws SecureTokenGenerationFailedException if the random bytes generation fails
	 */
	public static function generate(): static
	{
		try {
			return new static(bin2hex(random_bytes(self::LENGTH / 2)));
		} catch (RandomException $exception) {
			throw SecureTokenGenerationFailedException::create($exception);
		}
	}

	public static function fromString(string $value): static
	{
		return new static($value);
	}

	/**
	 * Raises the error the subclass chose for a token that breaks the rule.
	 */
	abstract protected function throwException(string $value): never;

	/**
	 * Tells whether the token is long enough to be safe to use.
	 *
	 * @return bool returns true if the value is valid, otherwise false
	 */
	private function isValid(): bool
	{
		if (strlen($this->value) < self::MIN_LENGTH) {
			return false;
		}

		return true;
	}
}
