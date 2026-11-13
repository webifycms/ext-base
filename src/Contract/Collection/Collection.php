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

namespace Webify\Base\Contract\Collection;

use Countable;
use Iterator;
use Webify\Base\Contract\Exception\{InvalidCollectionIndexException, InvalidCollectionItemTypeException};

/**
 * A list of objects that only accepts one kind of item.
 *
 * A subclass names the kind of item it holds by implementing {@see type()}.
 * Every item is checked against that name when it is added, so the list can
 * never hold something it was not meant to hold.
 *
 * Example of a subclass:
 *
 *   final class SampleCollection extends Collection
 *   {
 *       protected function type(): string
 *       {
 *           return Sample::class;
 *       }
 *   }
 *
 * @template T of object
 *
 * @implements Iterator<int, T>
 *
 * @phpstan-consistent-constructor
 */
abstract class Collection implements Countable, Iterator
{
	/**
	 * The items in the list, in the order they were added.
	 *
	 * @var array<int, T>
	 */
	private array $items = [];

	/**
	 * How far through the list the current walk has got. This is what lets the
	 * collection be used in a foreach loop.
	 */
	private int $position = 0;

	/**
	 * Builds a collection from a plain array.
	 *
	 * Each item is checked against the kind of item this collection accepts,
	 * so a wrong one is refused straight away.
	 *
	 * @param array<int, T> $items
	 */
	final public static function from(array $items): static
	{
		/** @var static<T> $collection */
		$collection = new static();

		foreach ($items as $item) {
			$collection->add($item);
		}

		return $collection;
	}

	/**
	 * Returns a copy of the collection with one more item at the end.
	 *
	 * The collection it was called on is left as it was.
	 *
	 * @param T $item
	 */
	final public function with(mixed $item): static
	{
		$clone = clone $this;
		$clone->add($item);

		return $clone;
	}

	/**
	 * Returns a copy of the collection with every item the test rejects taken
	 * out.
	 *
	 * The collection it was called on is left as it was.
	 *
	 * @param callable(T): bool $callable
	 */
	final public function without(callable $callable): static
	{
		return static::from(
			array_values(
				array_filter($this->items, static fn (mixed $item): bool => !$callable($item))
			)
		);
	}

	/**
	 * Tells whether at least one item in the collection passes the test.
	 *
	 * @param callable(T): bool $callable
	 */
	final public function contains(callable $callable): bool
	{
		foreach ($this->items as $item) {
			if ($callable($item)) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Returns the first item that passes the test, or null when no item does.
	 *
	 * @param callable(T): bool $callable
	 *
	 * @return null|T
	 */
	final public function find(callable $callable): mixed
	{
		return array_find($this->items, $callable);
	}

	/**
	 * Returns the item at the given position, counting from zero.
	 *
	 * Reading a position that is not in the list is an error, so it stops and
	 * reports the problem rather than quietly returning nothing.
	 *
	 * @return T
	 *
	 * @throws InvalidCollectionIndexException
	 */
	final public function get(int $index): mixed
	{
		if (!array_key_exists($index, $this->items)) {
			throw InvalidCollectionIndexException::forMissingIndex(static::class, $index);
		}

		return $this->items[$index];
	}

	/**
	 * Returns the items as a plain array, in the order they were added.
	 *
	 * @return array<int, T>
	 */
	final public function toArray(): array
	{
		return $this->items;
	}

	final public function isEmpty(): bool
	{
		return [] === $this->items;
	}

	/**
	 * Returns a new collection holding only the items that pass the test.
	 *
	 * @param callable(T): bool $callable
	 */
	final public function filter(callable $callable): static
	{
		return static::from(
			array_values(
				array_filter($this->items, $callable)
			)
		);
	}

	/**
	 * Runs the given function on every item and returns the results as a plain
	 * array.
	 *
	 * The results may be of a different kind than the items, which is why the
	 * returned array is not typed as the items.
	 *
	 * @param callable(T): mixed $callback
	 *
	 * @return array<int, mixed>
	 */
	final public function map(callable $callback): array
	{
		return array_map($callback, $this->items);
	}

	/**
	 * Folds the items into a single value by running the given function over
	 * them one after another.
	 *
	 * @param callable(mixed, T): mixed $callback
	 */
	final public function reduce(callable $callback, mixed $initial = null): mixed
	{
		return array_reduce($this->items, $callback, $initial);
	}

	/**
	 * Returns a new collection holding the items of this collection followed by
	 * the items of the other one.
	 *
	 * @param static $other
	 */
	final public function merge(self $other): static
	{
		return static::from(array_merge($this->items, $other->items));
	}

	/**
	 * Returns how many items the collection holds.
	 */
	final public function count(): int
	{
		return count($this->items);
	}

	/**
	 * Returns the item the walk is currently on.
	 *
	 * @return T
	 */
	final public function current(): mixed
	{
		return $this->items[$this->position];
	}

	/**
	 * Returns the position of the item the walk is currently on, counting from
	 * zero.
	 */
	final public function key(): int
	{
		return $this->position;
	}

	/**
	 * Moves the walk on to the next item.
	 */
	final public function next(): void
	{
		++$this->position;
	}

	/**
	 * Moves the walk back to the first item.
	 */
	final public function rewind(): void
	{
		$this->position = 0;
	}

	/**
	 * Tells whether the walk is still on an item, or has run past the end.
	 */
	final public function valid(): bool
	{
		return array_key_exists($this->position, $this->items);
	}

	/**
	 * Returns the name of the class or interface that every item in this
	 * collection must be.
	 *
	 * A subclass has to provide this; it is what makes the collection accept
	 * one kind of item only.
	 *
	 * @return class-string<T>
	 */
	abstract protected function type(): string;

	/**
	 * Checks the item against the accepted kind and, if it fits, adds it to the
	 * end of the list.
	 *
	 * Only building a collection and copying one change the list in place.
	 *
	 * @param T $item
	 *
	 * @throws InvalidCollectionItemTypeException
	 */
	private function add(mixed $item): void
	{
		$type = $this->type();

		if (!$item instanceof $type) {
			throw InvalidCollectionItemTypeException::forInvalidItemType(
				static::class,
				$type,
				get_debug_type($item)
			);
		}

		$this->items[] = $item;
	}
}
