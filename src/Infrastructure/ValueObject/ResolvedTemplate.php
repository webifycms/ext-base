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

/**
 * A template path turned into a real file: where it came from and where it is.
 *
 * Finding a file answers two questions at once, so the answer is one object.
 * The source says who supplied the file — it is where the search for a named
 * layout starts, and it is named when the search fails. The file is what gets
 * included. Carrying both means neither has to be worked out again: there is
 * no second lookup and no path joined twice between finding a template and
 * showing it.
 */
final readonly class ResolvedTemplate
{
	/**
	 * @param TemplateSource $source the source that supplied the file
	 * @param string         $file   the absolute path, engine suffix appended
	 */
	public function __construct(
		public TemplateSource $source,
		public string $file,
	) {}
}
