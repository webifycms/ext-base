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

namespace Webify\Base\Infrastructure\Contract\Theme;

/**
 * The themes this site uses, read from the settings.
 *
 * Services should ask for the themes through this contract rather than
 * taking a single theme directly, because one theme cannot say whether it is
 * the one in use or the one kept as a fallback.
 */
interface ResolverInterface
{
	/**
	 * The theme in use, falling back to the default theme when the site does
	 * not choose one.
	 */
	public function active(): ThemeInterface;

	/**
	 * The theme kept as the fallback.
	 */
	public function default(): ThemeInterface;

	/**
	 * The themes to look through, in order: the one in use first, then the
	 * default one as its fallback, so the theme in use can override it. When
	 * both are the same theme it appears once.
	 *
	 * @return list<ThemeInterface>
	 */
	public function themes(): array;
}
