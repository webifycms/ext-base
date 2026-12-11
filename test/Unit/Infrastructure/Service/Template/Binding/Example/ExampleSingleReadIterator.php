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

namespace Webify\Base\Test\Unit\Infrastructure\Service\Template\Binding\Example;

use Iterator;

/**
 * A small list that remembers how many of its items were read.
 *
 * This lets a test prove that checking whether a list has any items stops at
 * the first one, instead of reading the whole list.
 *
 * @implements Iterator<int, string>
 */
final class ExampleSingleReadIterator implements Iterator
{
	/**
	 * How many items have been read from this list.
	 */
	public int $reads = 0;

	/**
	 * The position of the item the iterator is currently pointing at.
	 */
	private int $position = 0;

	/**
	 * Returns the current item and counts the read.
	 */
	public function current(): mixed
	{
		++$this->reads;

		return 'item';
	}

	/**
	 * Returns the position of the current item.
	 */
	public function key(): mixed
	{
		return $this->position;
	}

	/**
	 * Moves to the next item.
	 */
	public function next(): void
	{
		++$this->position;
	}

	/**
	 * Starts again at the first item.
	 */
	public function rewind(): void
	{
		$this->position = 0;
	}

	/**
	 * Reports whether the current position points at a real item.
	 */
	public function valid(): bool
	{
		return 2 > $this->position;
	}
}
