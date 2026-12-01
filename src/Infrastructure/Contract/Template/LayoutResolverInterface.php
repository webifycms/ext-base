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

namespace Webify\Base\Infrastructure\Contract\Template;

use Webify\Base\Infrastructure\Exception\LayoutNotFoundException;
use Webify\Base\Infrastructure\ValueObject\ResolvedLayout;

/**
 * Chooses the layout a page is placed in.
 *
 * Only the theme in use can supply a layout, because a layout is the theme's
 * identity rather than a page: no application file and no extension may stand
 * in for it. When a page names a layout the theme no longer offers, the theme's
 * default is used and the miss is logged, so a stored choice going stale never
 * takes a public page down.
 */
interface LayoutResolverInterface
{
	/**
	 * Picks the layout for a page, or null when the page supplies its own document.
	 *
	 * `Auto` uses the theme's default. Text is the identifier the page asked for.
	 *
	 * @throws LayoutNotFoundException when the theme offers no layouts at all
	 */
	public function resolve(LayoutSelection|string $selection): ?ResolvedLayout;
}
