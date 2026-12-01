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

namespace Webify\Base\Test\Unit\Infrastructure\Service\Template\Binding;

use ArrayIterator;
use ArrayObject;
use Iterator;
use PHPUnit\Framework\Attributes\{CoversClass, Test};
use PHPUnit\Framework\TestCase;
use Webify\Base\Infrastructure\Service\Template\Binding\{PathExpression, ValueReader};

/**
 * Proves how a template reads the values a page passed it.
 *
 * @internal
 */
#[CoversClass(ValueReader::class)]
final class ValueReaderTest extends TestCase
{
	/**
	 * The reader under test.
	 */
	private ValueReader $reader;

	/**
	 * {@inheritdoc}
	 */
	protected function setUp(): void
	{
		$this->reader = new ValueReader();
	}

	/**
	 * Test that a path walks nested arrays.
	 */
	#[Test]
	public function testReadWalksNestedArrays(): void
	{
		$result = $this->reader->read(
			['post' => ['author' => ['name' => 'Ada']]],
			PathExpression::parse('post.author.name')
		);

		self::assertSame(['found' => true, 'value' => 'Ada'], $result);
	}

	/**
	 * Test that a key that is present but null is still found, so a template
	 * can print an empty value instead of reporting a missing one.
	 */
	#[Test]
	public function testReadFindsANullValue(): void
	{
		$result = $this->reader->read(['title' => null], PathExpression::parse('title'));

		self::assertSame(['found' => true, 'value' => null], $result);
	}

	/**
	 * Test that a missing key is reported rather than silently null.
	 */
	#[Test]
	public function testReadReportsAMissingKey(): void
	{
		self::assertSame(
			['found' => false, 'value' => null],
			$this->reader->read(['post' => []], PathExpression::parse('post.title'))
		);
	}

	/**
	 * Test that reading through a value that cannot be walked stops at once.
	 */
	#[Test]
	public function testReadStopsAtAScalar(): void
	{
		self::assertSame(
			['found' => false, 'value' => null],
			$this->reader->read(['title' => 'a string'], PathExpression::parse('title.length'))
		);
	}

	/**
	 * Test that an ArrayAccess collection is read by key.
	 */
	#[Test]
	public function testReadWalksAnArrayAccessCollection(): void
	{
		$result = $this->reader->read(
			['post' => new ArrayObject(['title' => 'Hello'])],
			PathExpression::parse('post.title')
		);

		self::assertSame(['found' => true, 'value' => 'Hello'], $result);
	}

	/**
	 * Test that a public property is read, so a read model can be passed as it
	 * is instead of being turned into an array first.
	 */
	#[Test]
	public function testReadWalksPublicProperties(): void
	{
		$post   = new class {
			/**
			 * @var string the title the page shows
			 */
			public string $title = 'Hello';
		};
		$result = $this->reader->read(['post' => $post], PathExpression::parse('post.title'));

		self::assertSame(['found' => true, 'value' => 'Hello'], $result);
	}

	/**
	 * Test that the truthiness rule matches what an author expects.
	 */
	#[Test]
	public function testIsTruthyFollowsTheDocumentedRule(): void
	{
		self::assertFalse($this->reader->isTruthy(null));
		self::assertFalse($this->reader->isTruthy(false));
		self::assertFalse($this->reader->isTruthy(0));
		self::assertFalse($this->reader->isTruthy(0.0));
		self::assertFalse($this->reader->isTruthy(''));
		self::assertFalse($this->reader->isTruthy('0'));
		self::assertFalse($this->reader->isTruthy([]));

		self::assertTrue($this->reader->isTruthy(true));
		self::assertTrue($this->reader->isTruthy(1));
		self::assertTrue($this->reader->isTruthy('0.0'));
		self::assertTrue($this->reader->isTruthy(['one']));
		self::assertTrue($this->reader->isTruthy(new ArrayObject(['one'])));
		self::assertFalse($this->reader->isTruthy(new ArrayObject()));
	}

	/**
	 * Test that a condition stops reading a collection once it finds an item.
	 */
	#[Test]
	public function testIsTruthyStopsAtTheFirstItem(): void
	{
		$items = new class implements Iterator {
			public int $reads = 0;

			private int $position = 0;

			public function current(): mixed
			{
				++$this->reads;

				return 'item';
			}

			public function key(): mixed
			{
				return $this->position;
			}

			public function next(): void
			{
				++$this->position;
			}

			public function rewind(): void
			{
				$this->position = 0;
			}

			public function valid(): bool
			{
				return 2 > $this->position;
			}
		};

		self::assertTrue($this->reader->isTruthy($items));
		self::assertSame(1, $items->reads);
	}

	/**
	 * Test that only a list or a collection can be repeated over.
	 */
	#[Test]
	public function testItemsReturnsTheItemsOfAList(): void
	{
		self::assertSame(['a', 'b'], $this->reader->items(['a', 'b']));
		self::assertNull($this->reader->items('a string'));
		self::assertNull($this->reader->items(null));
	}

	/**
	 * Test that a map becomes a list, so a named key cannot be mistaken for a
	 * repeat position.
	 */
	#[Test]
	public function testItemsDiscardsArrayKeys(): void
	{
		self::assertSame(['first', 'second'], $this->reader->items([
			'first'  => 'first',
			'second' => 'second',
		]));
	}

	/**
	 * Test that a collection is copied, so it can be counted and walked twice
	 * even when it can only be walked once.
	 */
	#[Test]
	public function testItemsCopiesATraversable(): void
	{
		self::assertSame(['a', 'b'], $this->reader->items(new ArrayIterator(['a', 'b'])));
	}
}
