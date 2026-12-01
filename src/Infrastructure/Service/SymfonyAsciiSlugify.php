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

namespace Webify\Base\Infrastructure\Service;

use Symfony\Component\String\Slugger\AsciiSlugger;
use Webify\Base\Domain\Service\SlugifyInterface;

/**
 * Turns a piece of text into a short name that is safe to put in a web
 * address.
 */
final readonly class SymfonyAsciiSlugify implements SlugifyInterface
{
	public function __construct(
		private AsciiSlugger $slugger
	) {}

	/**
	 * {@inheritDoc}
	 */
	public function slugify(string $text): string
	{
		return $this->slugger->slug($text)->toString();
	}
}
