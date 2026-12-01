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

use Webify\Base\Domain\ValueObject\TemplatePath;
use Webify\Base\Infrastructure\Contract\Provider\AssetsInterface;
use Webify\Base\Infrastructure\ValueObject\LayoutDefinition;

/**
 * A theme: the name, the layout and the files it brings with it.
 */
interface ThemeInterface
{
	/**
	 * The theme's id.
	 */
	public function getId(): string;

	/**
	 * The theme's display name.
	 */
	public function getName(): string;

	/**
	 * The theme's version.
	 */
	public function getVersion(): string;

	/**
	 * The theme's settings, read from its `theme.json`.
	 */
	public function getConfig(): ConfigInterface;

	/**
	 * The absolute path of the theme's root folder.
	 */
	public function getRootPath(): string;

	/**
	 * The folder holding the theme's templates.
	 */
	public function getTemplatePath(): TemplatePath;

	/**
	 * The layouts the theme offers, as its manifest declares them.
	 *
	 * A layout is a complete document with named regions, and the theme is the
	 * only place one may come from: it is the theme's identity, not a page.
	 * Exactly one entry is marked as the default, unless the theme offers no
	 * layouts at all — a theme that cannot hold a fragment says so by returning
	 * an empty list.
	 *
	 * @return list<LayoutDefinition>
	 */
	public function getLayouts(): array;

	/**
	 * The theme's own source of files, when it needs one.
	 *
	 * @return null|AssetsInterface if not assets to publish, you can return null
	 */
	public function getAssetsProvider(): ?AssetsInterface;
}
