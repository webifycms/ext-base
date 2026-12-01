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

namespace Webify\Base\Infrastructure\Service\Template\Binding;

use InvalidArgumentException;

use function count;
use function explode;
use function implode;
use function in_array;
use function preg_match;
use function preg_split;
use function sprintf;
use function trim;

/**
 * The only kind of expression a template may use: a dotted path.
 *
 * One form, checked once, means a template cannot smuggle logic into a page:
 * there are no operators, calls or fallbacks to read, and no second syntax to
 * learn. The message explains what was written and what was expected.
 */
final readonly class PathExpression
{
	/**
	 * One name in a dotted path, such as `post` in `post.title`.
	 */
	private const string SEGMENT = '/^[A-Za-z_][A-Za-z0-9_]*$/';

	/**
	 * The words a repeat may not use as its item name, because the loop
	 * object already carries them.
	 */
	private const array RESERVED = ['loop'];

	/**
	 * @param list<string> $segments the names making up the path
	 */
	private function __construct(
		public array $segments
	) {}

	/**
	 * The path written back as text, for error messages.
	 */
	public function __toString(): string
	{
		return $this->toNative();
	}

	/**
	 * Reads a dotted path such as `post.title`.
	 *
	 * @throws InvalidArgumentException when the text is not one or more names joined by dots
	 */
	public static function parse(string $value): self
	{
		/** @var array<string, self> $parsed */
		static $parsed = [];

		$trimmed = trim($value);

		if ('' === $trimmed) {
			throw new InvalidArgumentException('the expression is empty');
		}

		if (isset($parsed[$trimmed])) {
			return $parsed[$trimmed];
		}

		$segments = explode('.', $trimmed);

		foreach ($segments as $segment) {
			if (1 !== preg_match(self::SEGMENT, $segment)) {
				throw new InvalidArgumentException(sprintf(
					'"%s" is not a name; use letters, numbers and underscores, joined by dots',
					$segment
				));
			}
		}

		return $parsed[$trimmed] = new self($segments);
	}

	/**
	 * Reads a repeat such as `post in posts`.
	 *
	 * @throws InvalidArgumentException when the text is not `<name> in <path>`
	 */
	public static function parseRepeat(string $value): RepeatExpression
	{
		/** @var array<string, RepeatExpression> $parsed */
		static $parsed = [];

		$written = trim($value);
		$key     = preg_replace('/\s+/', ' ', $written) ?? $written;

		if (isset($parsed[$key])) {
			return $parsed[$key];
		}

		$parts = preg_split('/\s+in\s+/', $key);

		if (false === $parts || 2 !== count($parts)) {
			throw new InvalidArgumentException('a repeat must be written as "<name> in <path>"');
		}

		[$item, $collection] = $parts;
		$item                = trim($item);

		if (1 !== preg_match(self::SEGMENT, $item)) {
			throw new InvalidArgumentException(sprintf('"%s" is not a valid item name', $item));
		}

		if (in_array($item, self::RESERVED, true)) {
			throw new InvalidArgumentException(sprintf('"%s" is reserved and cannot be an item name', $item));
		}

		return $parsed[$key] = new RepeatExpression($item, self::parse($collection));
	}

	/**
	 * The path written back as text, for error messages.
	 */
	public function toNative(): string
	{
		return implode('.', $this->segments);
	}
}
