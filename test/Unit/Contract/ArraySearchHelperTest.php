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

namespace Webify\Base\Test\Unit\Contract;

use PHPUnit\Framework\Attributes\{CoversClass, CoversMethod, Test};
use PHPUnit\Framework\TestCase;
use Webify\Base\Contract\ArraySearchHelper;
use Webify\Base\Test\Unit\Contract\Fixture\ExampleArraySearchSubject;

/**
 * Checks that a value can be found inside a nested array by its dotted path.
 *
 * @internal
 */
#[CoversClass(ArraySearchHelper::class)]
#[CoversMethod(ArraySearchHelper::class, 'search')]
final class ArraySearchHelperTest extends TestCase
{
	/**
	 * The class that carries the piece of shared code being checked.
	 */
	private ExampleArraySearchSubject $helper;

	/**
	 * {@inheritDoc}
	 */
	protected function setUp(): void
	{
		$this->helper = new ExampleArraySearchSubject();
	}

	#[Test]
	public function testSearchWithSimpleKey(): void
	{
		$array = ['name' => 'John', 'age' => 30];

		self::assertSame('John', $this->helper->search('name', $array));
		self::assertSame(30, $this->helper->search('age', $array));
	}

	#[Test]
	public function testSearchWithDotNotation(): void
	{
		$array = [
			'database' => [
				'host' => 'localhost',
				'port' => 3306,
			],
			'app'      => [
				'name'  => 'WebifyCMS',
				'debug' => true,
			],
		];

		self::assertSame('localhost', $this->helper->search('database.host', $array));
		self::assertSame(3306, $this->helper->search('database.port', $array));
		self::assertSame('WebifyCMS', $this->helper->search('app.name', $array));
		self::assertTrue($this->helper->search('app.debug', $array));
	}

	#[Test]
	public function testSearchWithNonExistentKey(): void
	{
		$array = ['name' => 'John'];

		self::assertNull($this->helper->search('age', $array));
	}

	#[Test]
	public function testSearchWithNonExistentNestedKey(): void
	{
		$array = [
			'database' => [
				'host' => 'localhost',
			],
		];

		self::assertNull($this->helper->search('database.password', $array));
	}

	#[Test]
	public function testSearchWithDefaultValue(): void
	{
		$array = ['name' => 'John'];

		self::assertSame('default', $this->helper->search('age', $array, 'default'));
	}

	#[Test]
	public function testSearchWithEmptyPath(): void
	{
		$array = ['name' => 'John'];

		self::assertNull($this->helper->search('', $array));
	}

	#[Test]
	public function testSearchWithDeeplyNestedArray(): void
	{
		$array = [
			'a' => [
				'b' => [
					'c' => [
						'd' => 'deep-value',
					],
				],
			],
		];

		self::assertSame('deep-value', $this->helper->search('a.b.c.d', $array));
	}

	#[Test]
	public function testSearchWithPartialPathReturnsNull(): void
	{
		$array = [
			'a' => [
				'b' => 'value',
			],
		];

		self::assertNull($this->helper->search('a.b.c', $array));
	}

	#[Test]
	public function testSearchWhenIntermediateIsNotArray(): void
	{
		$array = [
			'a' => 'scalar',
			'b' => [
				'c' => 'value',
			],
		];

		self::assertNull($this->helper->search('a.b', $array));
		self::assertSame('value', $this->helper->search('b.c', $array));
	}

	#[Test]
	public function testSearchWithNumericKeys(): void
	{
		$array = [
			'0' => 'first',
			'1' => 'second',
		];

		self::assertSame('first', $this->helper->search('0', $array));
		self::assertSame('second', $this->helper->search('1', $array));
	}
}
