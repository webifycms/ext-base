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

namespace Webify\Base\Contract\Html;

use Stringable;

/**
 * A piece of markup that is trusted enough to be written into a page as-is.
 *
 * Everything a template prints is escaped. This wrapper is the one exception:
 * wrapping a string in it is the explicit statement "this is markup, not
 * text". Markup that came from a visitor must first go through
 * `HtmlSanitizerInterface`; markup the site produced itself may be wrapped
 * directly. The wrapper lives in the shared kernel because a page's data is
 * assembled outside the template layer and must be able to say this without
 * reaching into it.
 */
final readonly class SafeHtml implements Stringable
{
	/**
	 * @param string $value the trusted markup
	 */
	private function __construct(
		private string $value
	) {}

	public function __toString(): string
	{
		return $this->value;
	}

	/**
	 * Wraps markup the caller produced or cleaned with the sanitizer.
	 */
	public static function fromString(string $value): self
	{
		return new self($value);
	}

	/**
	 * The markup itself, unchanged.
	 */
	public function toNative(): string
	{
		return $this->value;
	}
}
