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

namespace Webify\Base\Test\Unit\Domain\ValueObject;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\{CoversClass, CoversMethod, Test};
use PHPUnit\Framework\TestCase;
use Webify\Base\Domain\ValueObject\Slug;
use Webify\Base\Test\Unit\Domain\ValueObject\Example\ExampleSlug;

/**
 * Checks that a short name is accepted only when it follows the rule for such
 * names.
 *
 * @internal
 */
#[CoversClass(Slug::class)]
#[CoversMethod(Slug::class, 'fromString')]
#[CoversMethod(Slug::class, 'toNative')]
#[CoversMethod(Slug::class, 'equals')]
#[CoversMethod(Slug::class, '__toString')]
final class SlugTest extends TestCase
{
	#[Test]
	public function testCreateValidSlugFromString(): void
	{
		$slug = ExampleSlug::fromString('test-slug');

		self::assertInstanceOf(Slug::class, $slug);
		self::assertSame('test-slug', $slug->toNative());
	}

	#[Test]
	public function testUppercaseSlugThrowsException(): void
	{
		$this->expectException(InvalidArgumentException::class);
		ExampleSlug::fromString('Test-Slug');
	}

	#[Test]
	public function testSlugStartingWithHyphenThrowsException(): void
	{
		$this->expectException(InvalidArgumentException::class);
		ExampleSlug::fromString('-test');
	}

	#[Test]
	public function testSlugEndingWithHyphenThrowsException(): void
	{
		$this->expectException(InvalidArgumentException::class);
		ExampleSlug::fromString('test-');
	}

	#[Test]
	public function testSlugWithConsecutiveHyphensThrowsException(): void
	{
		$this->expectException(InvalidArgumentException::class);
		ExampleSlug::fromString('test--slug');
	}

	#[Test]
	public function testEqualsReturnsTrueForSameValues(): void
	{
		$slug1 = ExampleSlug::fromString('admin');
		$slug2 = ExampleSlug::fromString('admin');

		self::assertTrue($slug1->equals($slug2));
	}

	#[Test]
	public function testEqualsReturnsFalseForDifferentValues(): void
	{
		$slug1 = ExampleSlug::fromString('admin');
		$slug2 = ExampleSlug::fromString('editor');

		self::assertFalse($slug1->equals($slug2));
	}

	#[Test]
	public function testToStringReturnsStringValue(): void
	{
		$slug = ExampleSlug::fromString('test-slug');

		self::assertSame('test-slug', (string) $slug);
	}
}
