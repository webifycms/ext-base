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
 * The location of a template file inside the template folders.
 *
 * The path is kept as it was given, with no cleaning or checking, because the
 * kernel decides later which folder the file is looked up in. Storing the value
 * untouched keeps that decision in one place.
 */
final readonly class TemplatePath
{
	private function __construct(private string $value) {}

	public function __toString(): string
	{
		return $this->value;
	}

	public static function fromString(string $value): self
	{
		return new self($value);
	}

	public function toNative(): string
	{
		return $this->value;
	}
}
