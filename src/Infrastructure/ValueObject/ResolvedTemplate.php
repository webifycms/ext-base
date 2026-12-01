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
 * Finding a file answers more than one question, so the answer is one object.
 * The source says who supplied the file and whose `assets/…` references it can
 * resolve. The file is what gets read. The relative path is the same file
 * named the way the author asked for it, which is what an error message should
 * show — an absolute path from the server tells the reader nothing.
 */
final readonly class ResolvedTemplate
{
	/**
	 * @param TemplateSource $source       the source that supplied the file
	 * @param string         $file         the absolute path, engine suffix appended
	 * @param string         $relativePath the path as the author wrote it, suffix included
	 */
	public function __construct(
		public TemplateSource $source,
		public string $file,
		public string $relativePath,
	) {}
}
