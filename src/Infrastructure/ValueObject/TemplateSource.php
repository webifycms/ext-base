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

namespace Webify\Base\Infrastructure\ValueObject;

use Webify\Base\Infrastructure\Contract\Provider\AssetsInterface;

/**
 * One place a page or a layout may come from.
 *
 * A source is a templates folder and the package that owns its files. The
 * resolver walks an ordered list of sources and lets the first one holding the
 * file decide what is shown. The owner travels with the folder because a
 * template's `assets/…` reference means "a file of the package that wrote
 * this template", and a file only knows that once its source is known.
 */
final readonly class TemplateSource
{
	/**
	 * @param string               $path   the templates path, without a trailing slash
	 * @param null|AssetsInterface $assets the package that ships this source's files,
	 *                                     or null when it ships none
	 */
	public function __construct(
		public string $path,
		public ?AssetsInterface $assets = null,
	) {}
}
