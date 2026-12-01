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

use ArrayAccess;
use Traversable;

use function array_key_exists;
use function array_values;
use function get_object_vars;
use function is_array;
use function is_bool;
use function is_float;
use function is_int;
use function is_object;
use function is_string;
use function iterator_to_array;

/**
 * Reads a value out of the data a page was given, and decides what counts as
 * present and as true.
 *
 * It reads arrays, ArrayAccess collections and public properties, and nothing
 * else: no getters, no magic and no service calls. That restriction is the
 * point — a template can only show what the page already passed it, so what a
 * page displays is decided in one place, in PHP, and a change to a class's
 * internals cannot quietly change a page.
 */
final readonly class ValueReader
{
	/**
	 * Reads a path, or reports that it is absent.
	 *
	 * @param array<string, mixed> $scope the values in scope
	 *
	 * @return array{found: bool, value: mixed}
	 */
	public function read(array $scope, PathExpression $path): array
	{
		$current = $scope;

		foreach ($path->segments as $segment) {
			[$found, $current] = $this->step($current, $segment);

			if (!$found) {
				return ['found' => false, 'value' => null];
			}
		}

		return ['found' => true, 'value' => $current];
	}

	/**
	 * Tells whether a value counts as true.
	 *
	 * The rule is the one authors expect from HTML and PHP both: an empty list,
	 * an empty string, the string "0", zero and null are false, and everything
	 * else is true. It is written here so every attribute agrees.
	 */
	public function isTruthy(mixed $value): bool
	{
		return match (true) {
			null === $value               => false,
			is_bool($value)               => $value,
			is_int($value)                => 0 !== $value,
			is_float($value)              => 0.0 !== $value,
			is_string($value)             => '' !== $value && '0' !== $value,
			is_array($value)              => [] !== $value,
			$value instanceof Traversable => $this->hasFirst($value),
			default                       => true,
		};
	}

	/**
	 * The items to repeat over, or null when the value cannot be walked.
	 *
	 * Keys are discarded so the renderer always sees a list. A page may pass a
	 * map such as `['draft' => $post]`; without this a named key would be used
	 * as a position and stop the repeat.
	 *
	 * @return null|iterable<mixed>
	 */
	public function items(mixed $value): ?iterable
	{
		return match (true) {
			is_array($value)              => array_values($value),
			$value instanceof Traversable => $this->copy($value),
			default                       => null,
		};
	}

	/**
	 * Looks one name up in the value in hand.
	 *
	 * @return array{0: bool, 1: mixed} whether the name was found, and its value
	 */
	private function step(mixed $current, string $segment): array
	{
		if (is_array($current)) {
			return array_key_exists($segment, $current)
				? [true, $current[$segment]]
				: [false, null];
		}

		if ($current instanceof ArrayAccess) {
			return $current->offsetExists($segment)
				? [true, $current->offsetGet($segment)]
				: [false, null];
		}

		if (is_object($current)) {
			$properties = get_object_vars($current);

			return array_key_exists($segment, $properties)
				? [true, $properties[$segment]]
				: [false, null];
		}

		return [false, null];
	}

	/**
	 * Tells whether a collection has an item, stopping as soon as one is seen.
	 *
	 * A condition only needs to know that something is there, so a large or
	 * slow collection is not read to the end just to answer true.
	 *
	 * @param Traversable<mixed> $value
	 */
	private function hasFirst(Traversable $value): bool
	{
		foreach ($value as $item) {
			return true;
		}

		return false;
	}

	/**
	 * A stable copy of a collection, so it can be counted and walked twice.
	 *
	 * @param Traversable<mixed> $value
	 *
	 * @return list<mixed>
	 */
	private function copy(Traversable $value): array
	{
		return iterator_to_array($value, false);
	}
}
