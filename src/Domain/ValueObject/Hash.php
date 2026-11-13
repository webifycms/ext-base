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

use Webify\Base\Domain\Exception\InvalidHashException;

/**
 * A short code made from some text, used to name folders and to compare things
 * without storing them in full.
 *
 * The same text always produces the same code, which is what lets a published
 * folder keep its name while the files inside it change.
 */
final readonly class Hash
{
	/**
	 * The default maximum allowed length of the generated hash.
	 */
	private const int DEFAULT_MAX_LENGTH = 6;

	/**
	 * An empty code is refused, because it would stand for nothing.
	 *
	 * @throws InvalidHashException if the hash is not valid
	 */
	private function __construct(private string $value)
	{
		if (!$this->isValid()) {
			throw InvalidHashException::forInvalidHash();
		}
	}

	public function __toString(): string
	{
		return $this->value;
	}

	/**
	 * Produces a short code from the given text, the same way every time.
	 *
	 * The text is put through the named checksum — a short fingerprint of the
	 * text — and the result is cut down to the requested length.
	 *
	 * @param string $algorithm the hash algorithm identifier (e.g. "crc32", "sha256")
	 * @param string $value     the value to be hashed
	 * @param int    $length    the maximum length of the hash, defauts to 6
	 */
	public static function generate(string $algorithm, string $value, int $length = self::DEFAULT_MAX_LENGTH): self
	{
		return new self(
			substr(hash($algorithm, $value), 0, $length)
		);
	}

	/**
	 * The short code that names the folder a set of files is published into.
	 *
	 * It is the crc32 checksum of the owner's name, cut down to six
	 * characters. Every published folder in the site is named this way, so
	 * there is one rule for it rather than one per owner. The folder keeps its
	 * name when the files inside it change; noticing that the contents changed
	 * is the job of the code that copies the files.
	 *
	 * @param string $value the provider's identity string
	 */
	public static function identity(string $value): self
	{
		return self::generate('crc32', $value);
	}

	public static function fromString(string $value): self
	{
		return new self($value);
	}

	/**
	 * Tells whether the two codes are the same.
	 */
	public function equals(self $other): bool
	{
		return $this->toNative() === $other->toNative();
	}

	public function toNative(): string
	{
		return $this->value;
	}

	/**
	 * Tells whether the code stands for something.
	 */
	private function isValid(): bool
	{
		return '' !== $this->value;
	}
}
