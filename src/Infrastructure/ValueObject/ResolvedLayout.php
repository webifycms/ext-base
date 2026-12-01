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
 * The layout chosen for one page, with the file it was found in.
 *
 * The lookup already knows where the theme keeps the file and which package
 * the file belongs to, so both travel with the choice. The source is what
 * lets the layout's own `assets/…` references be turned into the theme's
 * published addresses before anything moves. The manifest's required data
 * travels too, so a render can check it before the page is bound.
 */
final readonly class ResolvedLayout
{
	/**
	 * @param string         $file         the absolute path of the layout file
	 * @param list<string>   $regions      the regions this layout offers, apart from the reserved head
	 * @param TemplateSource $source       the theme this layout belongs to, for rewriting its asset references
	 * @param list<string>   $requiredData paths the layout and its partials need from the page
	 */
	public function __construct(
		public LayoutIdentifier $identifier,
		public string $file,
		public array $regions,
		public TemplateSource $source,
		public array $requiredData = [],
	) {}
}
