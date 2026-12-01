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

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\{CoversClass, Test};
use PHPUnit\Framework\TestCase;
use Webify\Base\Infrastructure\Service\Template\Binding\{PathExpression, RepeatExpression};

/**
 * Proves the one expression form a template may use.
 *
 * @internal
 */
#[CoversClass(PathExpression::class)]
#[CoversClass(RepeatExpression::class)]
final class PathExpressionTest extends TestCase
{
	/**
	 * Test that a dotted path is read into its names, in order.
	 */
	#[Test]
	public function testParseReadsADottedPath(): void
	{
		$path = PathExpression::parse('post.author.name');

		self::assertSame(['post', 'author', 'name'], $path->segments);
		self::assertSame('post.author.name', $path->toNative());
		self::assertSame('post.author.name', (string) $path);
	}

	/**
	 * Test that surrounding spaces are tolerated, so a path written across two
	 * lines still works.
	 */
	#[Test]
	public function testParseTrimsWhitespace(): void
	{
		self::assertSame(['post'], PathExpression::parse('  post  ')->segments);
	}

	/**
	 * Test that an expression written again reuses the checked result.
	 */
	#[Test]
	public function testParseMemoizesPaths(): void
	{
		self::assertSame(PathExpression::parse('memoized.path'), PathExpression::parse(' memoized.path '));
	}

	/**
	 * Test that an empty expression is refused.
	 */
	#[Test]
	public function testParseRefusesAnEmptyExpression(): void
	{
		$this->expectException(InvalidArgumentException::class);

		PathExpression::parse('   ');
	}

	/**
	 * Test that an expression with an operator is refused: the language has no
	 * operators, so `a || b` must not be read as a longer name.
	 */
	#[Test]
	public function testParseRefusesAnOperator(): void
	{
		$this->expectException(InvalidArgumentException::class);
		$this->expectExceptionMessageIsOrContains('is not a name');

		PathExpression::parse('post || title');
	}

	/**
	 * Test that a name starting with a digit is refused.
	 */
	#[Test]
	public function testParseRefusesANameStartingWithADigit(): void
	{
		$this->expectException(InvalidArgumentException::class);

		PathExpression::parse('post.1title');
	}

	/**
	 * Test that a repeat is read into its item name and the list it walks.
	 */
	#[Test]
	public function testParseRepeatReadsTheItemAndTheCollection(): void
	{
		$repeat = PathExpression::parseRepeat('article in articles.newest');

		self::assertSame('article', $repeat->itemName);
		self::assertSame('articles.newest', $repeat->collection->toNative());
	}

	/**
	 * Test that a repeat written again reuses the checked result.
	 */
	#[Test]
	public function testParseRepeatMemoizesRepeats(): void
	{
		self::assertSame(
			PathExpression::parseRepeat('item in memoized.items'),
			PathExpression::parseRepeat('  item  in  memoized.items  ')
		);
	}

	/**
	 * Test that a repeat written without `in` is refused.
	 */
	#[Test]
	public function testParseRepeatRefusesAMissingIn(): void
	{
		$this->expectException(InvalidArgumentException::class);
		$this->expectExceptionMessageIsOrContains('<name> in <path>');

		PathExpression::parseRepeat('articles');
	}

	/**
	 * Test that `loop` cannot name an item, because the loop values already do.
	 */
	#[Test]
	public function testParseRepeatRefusesTheReservedItemName(): void
	{
		$this->expectException(InvalidArgumentException::class);
		$this->expectExceptionMessageIsOrContains('reserved');

		PathExpression::parseRepeat('loop in articles');
	}

	/**
	 * Test that an item name that is not a name is refused.
	 */
	#[Test]
	public function testParseRepeatRefusesAnInvalidItemName(): void
	{
		$this->expectException(InvalidArgumentException::class);

		PathExpression::parseRepeat('1article in articles');
	}
}
