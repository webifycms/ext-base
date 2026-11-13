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

use Webify\Base\Infrastructure\Contract\Assets\PipelineInterface;

/**
 * One place a page or a layout may come from.
 *
 * A source is a templates folder and nothing else: the resolver walks an
 * ordered list of sources and lets the first one holding the file decide what
 * is shown. It deliberately carries no owner for files, because files do not
 * follow the template — they are looked for separately, in the application, the
 * active theme, the default theme and the extensions
 * ({@see PipelineInterface}), where the first owner that publishes the
 * file wins.
 */
final readonly class TemplateSource
{
	/**
	 * @param string $path the templates path, without a trailing slash
	 */
	public function __construct(
		public string $path,
	) {}
}
