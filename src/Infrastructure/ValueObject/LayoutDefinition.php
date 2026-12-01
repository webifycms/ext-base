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
 * One layout as the theme's manifest describes it.
 *
 * It is the manifest entry in the form the renderer works with: which name a
 * page asks for, which file holds the document, which regions it offers and
 * whether it is the theme's default. Keeping the file here means a render
 * never has to read the manifest again.
 */
final readonly class LayoutDefinition
{
	/**
	 * @param string       $label         the name shown to people choosing a layout
	 * @param string       $file          the file path relative to the theme's templates folder
	 * @param list<string> $regions       the regions this layout offers, apart from the reserved head
	 * @param list<string> $templateTypes the page types this layout is meant for, when the manifest says
	 * @param bool         $isDefault     whether this is the layout used when a page does not choose one
	 * @param list<string> $requiredData  paths the layout and its partials need from the page
	 */
	public function __construct(
		public LayoutIdentifier $identifier,
		public string $label,
		public string $file,
		public array $regions,
		public array $templateTypes,
		public bool $isDefault,
		public array $requiredData = [],
	) {}
}
