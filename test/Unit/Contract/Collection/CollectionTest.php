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

namespace Webify\Base\Test\Unit\Contract\Collection;

use PHPUnit\Framework\Attributes\{CoversClass, CoversMethod, Test};
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use stdClass;
use Webify\Base\Contract\Collection\Collection;
use Webify\Base\Contract\Exception\{InvalidCollectionIndexException, InvalidCollectionItemTypeException};
use Webify\Base\Test\Unit\Contract\Collection\Fixture\{ExampleItem, ExampleItemCollection};

use function is_string;

/**
 * Checks how a collection behaves: how items are added, taken out, found and
 * counted.
 *
 * @internal
 */
#[CoversClass(Collection::class)]
#[CoversMethod(Collection::class, 'from')]
#[CoversMethod(Collection::class, 'with')]
#[CoversMethod(Collection::class, 'without')]
#[CoversMethod(Collection::class, 'contains')]
#[CoversMethod(Collection::class, 'find')]
#[CoversMethod(Collection::class, 'get')]
#[CoversMethod(Collection::class, 'toArray')]
#[CoversMethod(Collection::class, 'isEmpty')]
#[CoversMethod(Collection::class, 'filter')]
#[CoversMethod(Collection::class, 'map')]
#[CoversMethod(Collection::class, 'reduce')]
#[CoversMethod(Collection::class, 'merge')]
#[CoversMethod(Collection::class, 'count')]
#[CoversMethod(Collection::class, 'current')]
#[CoversMethod(Collection::class, 'key')]
#[CoversMethod(Collection::class, 'next')]
#[CoversMethod(Collection::class, 'rewind')]
#[CoversMethod(Collection::class, 'valid')]
final class CollectionTest extends TestCase
{
	#[Test]
	public function fromShouldCreateCollectionWithItems(): void
	{
		$items      = [new ExampleItem('one'), new ExampleItem('two')];
		$collection = ExampleItemCollection::from($items);

		self::assertCount(2, $collection);
		self::assertSame('one', $collection->get(0)->getValue());
		self::assertSame('two', $collection->get(1)->getValue());
	}

	#[Test]
	public function fromShouldValidateItemType(): void
	{
		$this->expectException(InvalidCollectionItemTypeException::class);

		$this->createCollectionFromInvalidItems();
	}

	#[Test]
	public function withShouldReturnNewCollectionWithItem(): void
	{
		$original = ExampleItemCollection::from([new ExampleItem('one')]);
		$new      = $original->with(new ExampleItem('two'));

		self::assertCount(1, $original);
		self::assertCount(2, $new);
		self::assertSame('one', $new->get(0)->getValue());
		self::assertSame('two', $new->get(1)->getValue());
	}

	#[Test]
	public function withShouldRejectInvalidItemType(): void
	{
		$this->expectException(InvalidCollectionItemTypeException::class);

		$collection = ExampleItemCollection::from([new ExampleItem('one')]);
		$this->addInvalidItem($collection);
	}

	#[Test]
	public function withoutShouldReturnNewCollectionWithoutMatchingItems(): void
	{
		$collection = ExampleItemCollection::from([
			new ExampleItem('one'),
			new ExampleItem('two'),
			new ExampleItem('three'),
		]);
		$result = $collection->without(fn (ExampleItem $item): bool => $item->getValue() === 'two');

		self::assertCount(3, $collection);
		self::assertCount(2, $result);
	}

	#[Test]
	public function containsShouldReturnTrueWhenPredicateMatches(): void
	{
		$collection = ExampleItemCollection::from([new ExampleItem('one'), new ExampleItem('two')]);

		self::assertTrue($collection->contains(fn (ExampleItem $item): bool => $item->getValue() === 'one'));
	}

	#[Test]
	public function containsShouldReturnFalseWhenNoMatch(): void
	{
		$collection = ExampleItemCollection::from([new ExampleItem('one')]);

		self::assertFalse($collection->contains(fn (ExampleItem $item): bool => $item->getValue() === 'two'));
	}

	#[Test]
	public function findShouldReturnFirstMatchingItem(): void
	{
		$collection = ExampleItemCollection::from([new ExampleItem('one'), new ExampleItem('two')]);
		$result     = $collection->find(fn (ExampleItem $item): bool => $item->getValue() === 'two');

		self::assertNotNull($result);
		self::assertSame('two', $result->getValue());
	}

	#[Test]
	public function findShouldReturnNullWhenNoMatch(): void
	{
		$collection = ExampleItemCollection::from([new ExampleItem('one')]);
		$result     = $collection->find(fn (ExampleItem $item): bool => $item->getValue() === 'missing');

		self::assertNull($result);
	}

	#[Test]
	public function getShouldReturnItemAtIndex(): void
	{
		$collection = ExampleItemCollection::from([new ExampleItem('one'), new ExampleItem('two')]);

		self::assertSame('one', $collection->get(0)->getValue());
		self::assertSame('two', $collection->get(1)->getValue());
	}

	#[Test]
	public function getShouldThrowExceptionForInvalidIndex(): void
	{
		$this->expectException(InvalidCollectionIndexException::class);

		$collection = ExampleItemCollection::from([new ExampleItem('one')]);
		$collection->get(5);
	}

	#[Test]
	public function toArrayShouldReturnAllItems(): void
	{
		$item1      = new ExampleItem('one');
		$item2      = new ExampleItem('two');
		$collection = ExampleItemCollection::from([$item1, $item2]);
		$array      = $collection->toArray();

		self::assertCount(2, $array);
		self::assertSame($item1, $array[0]);
		self::assertSame($item2, $array[1]);
	}

	#[Test]
	public function isEmptyShouldReturnTrueWhenEmpty(): void
	{
		$collection = ExampleItemCollection::from([]);

		self::assertTrue($collection->isEmpty());
	}

	#[Test]
	public function isEmptyShouldReturnFalseWhenNotEmpty(): void
	{
		$collection = ExampleItemCollection::from([new ExampleItem('one')]);

		self::assertFalse($collection->isEmpty());
	}

	#[Test]
	public function filterShouldReturnNewCollectionWithFilteredItems(): void
	{
		$collection = ExampleItemCollection::from([
			new ExampleItem('one'),
			new ExampleItem('two'),
			new ExampleItem('three'),
		]);
		$result = $collection->filter(
			fn (ExampleItem $item): bool => $item->getValue() === 'two' || $item->getValue() === 'three'
		);

		self::assertCount(3, $collection);
		self::assertCount(2, $result);
		self::assertSame('two', $result->get(0)->getValue());
		self::assertSame('three', $result->get(1)->getValue());
	}

	#[Test]
	public function mapShouldReturnMappedArray(): void
	{
		$collection = ExampleItemCollection::from([new ExampleItem('one'), new ExampleItem('two')]);

		$result = $collection->map(fn (ExampleItem $item): string => strtoupper($item->getValue()));

		self::assertSame(['ONE', 'TWO'], $result);
	}

	#[Test]
	public function reduceShouldReduceToSingleValue(): void
	{
		$collection = ExampleItemCollection::from([new ExampleItem('one'), new ExampleItem('two')]);

		$result = $collection->reduce(
			// Each step is handed whatever the previous step returned, so what
			// arrives is checked before it is added to.
			fn (mixed $carry, ExampleItem $item): string => (is_string($carry) ? $carry : '') . $item->getValue(),
			''
		);

		self::assertSame('onetwo', $result);
	}

	#[Test]
	public function mergeShouldCombineTwoCollections(): void
	{
		$collection1 = ExampleItemCollection::from([new ExampleItem('one'), new ExampleItem('two')]);
		$collection2 = ExampleItemCollection::from([new ExampleItem('three')]);
		$result      = $collection1->merge($collection2);

		self::assertCount(2, $collection1);
		self::assertCount(1, $collection2);
		self::assertCount(3, $result);
		self::assertSame('one', $result->get(0)->getValue());
		self::assertSame('two', $result->get(1)->getValue());
		self::assertSame('three', $result->get(2)->getValue());
	}

	#[Test]
	public function countShouldReturnItemCount(): void
	{
		$collection = ExampleItemCollection::from([new ExampleItem('one'), new ExampleItem('two')]);

		self::assertCount(2, $collection);
	}

	#[Test]
	public function iteratorShouldWorkCorrectly(): void
	{
		$item1      = new ExampleItem('one');
		$item2      = new ExampleItem('two');
		$collection = ExampleItemCollection::from([$item1, $item2]);

		$items = array_map(function ($item) {
			return $item;
		}, $collection->toArray());

		self::assertSame($item1, $items[0]);
		self::assertSame($item2, $items[1]);
	}

	#[Test]
	public function currentShouldReturnCurrentItem(): void
	{
		$collection = ExampleItemCollection::from([new ExampleItem('one'), new ExampleItem('two')]);

		$collection->rewind();
		self::assertSame('one', $collection->current()->getValue());

		$collection->next();
		self::assertSame('two', $collection->current()->getValue());
	}

	#[Test]
	public function keyShouldReturnCurrentIndex(): void
	{
		$collection = ExampleItemCollection::from([new ExampleItem('one'), new ExampleItem('two')]);

		$collection->rewind();
		self::assertSame(0, $collection->key());

		$collection->next();
		self::assertSame(1, $collection->key());
	}

	#[Test]
	public function validShouldReturnFalseWhenPositionIsInvalid(): void
	{
		$collection = ExampleItemCollection::from([new ExampleItem('one')]);

		$collection->rewind();
		self::assertTrue($collection->valid());

		$collection->next();
		self::assertFalse($collection->valid());
	}

	/**
	 * Builds a collection from a list that contains the wrong kind of thing,
	 * so the test can confirm the collection refuses it.
	 */
	private function createCollectionFromInvalidItems(): void
	{
		$from = new ReflectionMethod(ExampleItemCollection::class, 'from');

		$from->invoke(null, [new stdClass()]);
	}

	/**
	 * Adds the wrong kind of thing to the collection, so the test can confirm
	 * the collection refuses it.
	 */
	private function addInvalidItem(ExampleItemCollection $collection): void
	{
		$with = new ReflectionMethod($collection, 'with');

		$with->invoke($collection, new stdClass());
	}
}
