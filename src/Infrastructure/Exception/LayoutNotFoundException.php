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

namespace Webify\Base\Infrastructure\Exception;

use RuntimeException;
use Webify\Base\Contract\Exception\TranslatableExceptionInterface;
use Webify\Base\Contract\Translation\ExceptionTranslation;

use function sprintf;

/**
 * Raised when a page asks for a layout that cannot be shown.
 *
 * A theme with no layouts cannot hold a page at all; that is loud everywhere.
 * A name the theme does not offer is only loud while developing, because in
 * production a stored choice going stale must not take the page down.
 */
final class LayoutNotFoundException extends RuntimeException implements TranslatableExceptionInterface
{
	/**
	 * Private so that every instance is made by a factory method below, which
	 * attaches the translation key the error page needs.
	 *
	 * @param ExceptionTranslation $translation the translation object for this exception
	 * @param string               $message     the exception message (optional)
	 */
	private function __construct(
		public readonly ExceptionTranslation $translation,
		string $message = ''
	) {
		parent::__construct($message);
	}

	/**
	 * The theme offers no layouts, so it cannot hold a page.
	 *
	 * @param string $themeId the theme that has no layouts
	 */
	public static function noLayouts(string $themeId): self
	{
		return new self(
			new ExceptionTranslation(
				'base.layout',
				'no_layouts',
				['theme' => $themeId]
			),
			sprintf('Theme "%s" declares no layouts, so it cannot hold a page.', $themeId)
		);
	}

	/**
	 * The theme's layouts define no default, so a page has nothing to fall back to.
	 *
	 * @param string $themeId the theme without a default layout
	 */
	public static function noDefault(string $themeId): self
	{
		return new self(
			new ExceptionTranslation(
				'base.layout',
				'no_default_layout',
				['theme' => $themeId]
			),
			sprintf('Theme "%s" declares layouts but none of them is the default.', $themeId)
		);
	}

	/**
	 * The theme offers no layout with the requested name.
	 *
	 * @param string $identifier the name that was requested
	 * @param string $themeId    the theme that was asked for it
	 */
	public static function unknownIdentifier(string $identifier, string $themeId): self
	{
		return new self(
			new ExceptionTranslation(
				'base.layout',
				'unknown_layout',
				['identifier' => $identifier, 'theme' => $themeId]
			),
			sprintf('Theme "%s" offers no layout named "%s".', $themeId, $identifier)
		);
	}

	/**
	 * The manifest points at a file that is not in the theme.
	 *
	 * @param string $identifier the layout whose file is missing
	 * @param string $themeId    the theme that declared it
	 * @param string $file       the file path the manifest gave
	 */
	public static function missingFile(string $identifier, string $themeId, string $file): self
	{
		return new self(
			new ExceptionTranslation(
				'base.layout',
				'missing_file',
				['identifier' => $identifier, 'theme' => $themeId, 'file' => $file]
			),
			sprintf(
				'Theme "%s" layout "%s" points at "%s", which does not exist.',
				$themeId,
				$identifier,
				$file
			)
		);
	}
}
