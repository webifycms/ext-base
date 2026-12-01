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
 * Where a record sits inside the site, written as a path such as `blog/my-post`.
 *
 * The path is made of lowercase words joined by single hyphens and separated
 * by single slashes. It deliberately carries no host name and no leading
 * slash, so the same path can be dropped into any address, and the part that
 * turns it into a full address is decided in one place further out.
 *
 * @phpstan-consistent-constructor
 */
abstract readonly class ResourcePath
{
	/**
	 * The pattern a resource path has to match:
	 * - Must be lowercase.
	 * - Segments separated by a single forward slash.
	 * - Each segment contains only letters, numbers, and hyphens (same rules as Slug).
	 * - Must not start or end with a slash.
	 * - Must not contain consecutive slashes or consecutive hyphens within a segment.
	 */
	private const string FORMAT = '/^[a-z0-9]+(?:-[a-z0-9]+)*(?:\/[a-z0-9]+(?:-[a-z0-9]+)*)*$/';

	/**
	 * The path is only built through the factory method, so that every path
	 * goes through the same check.
	 */
	protected function __construct(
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

	public static function fromString(string $value): static
	{
		return new static($value);
	}

	public function toNative(): string
	{
		return $this->value;
	}

	/**
	 * Returns the individual segments of the path, e.g. "blog/my-post" -> ['blog', 'my-post'].
	 *
	 * @return string[]
	 */
	public function segments(): array
	{
		return explode('/', $this->value);
	}

	/**
	 * Returns the last segment of the path, e.g. "blog/my-post" -> "my-post".
	 */
	public function leaf(): string
	{
		$segments = $this->segments();

		return $segments[count($segments) - 1];
	}

	/**
	 * Tells whether the two paths are the same.
	 *
	 * @param ResourcePath $other the instance to compare with the current object
	 *
	 * @return bool true if both instances are considered equal, false otherwise
	 */
	public function equals(self $other): bool
	{
		return $this->toNative() === $other->toNative();
	}

	/**
	 * Raises the error the subclass chose for a path that breaks the rule.
	 */
	abstract protected function throwException(string $value): never;

	/**
	 * Tells whether the value matches the pattern a resource path has to follow.
	 */
	private function isValid(): bool
	{
		return (bool) preg_match(self::FORMAT, $this->value);
	}
}
