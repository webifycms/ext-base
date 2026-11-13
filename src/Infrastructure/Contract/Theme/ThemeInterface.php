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
use Webify\Base\Infrastructure\Contract\Provider\{AssetsInterface, ServiceInterface};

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
	 * The layout the theme wraps its pages in.
	 *
	 * The value is a layout name read from the `layout` key of the theme's
	 * `theme.json`: usually plain (`main` → `templates/layouts/main.php`),
	 * though a name with a folder in it is allowed, and it is always found
	 * inside the theme only. Return `null` when the theme has no layout, and
	 * the rendered view is left unwrapped.
	 */
	public function getLayout(): ?string;

	/**
	 * The theme's own provider of services, or null when it has none.
	 */
	public function getProvider(): ?ServiceInterface;

	/**
	 * The theme's own source of files, when it needs one.
	 *
	 * @return null|AssetsInterface if not assets to publish, you can return null
	 */
	public function getAssetsProvider(): ?AssetsInterface;
}
