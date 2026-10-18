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

use function implode;
use function sprintf;

/**
 * Exception thrown for when view file is not found.
 */
final class TemplateNotFoundException extends RuntimeException implements TranslatableExceptionInterface
{
	/**
	 * Private constructor enforces the use of the factory methods to initiate this exception.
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
	 * Factory method to initiate when the view file is not found.
	 *
	 * @param string $view the given view which is not found
	 */
	public static function forView(string $view): self
	{
		return new self(
			new ExceptionTranslation(
				'base.view',
				'view_not_found',
				['view' => $view]
			),
			sprintf('View %s not found', $view)
		);
	}

	/**
	 * Factory method for when the active theme declares a layout it does not ship.
	 *
	 * A theme's declared layout is its own chrome, resolved inside the theme only,
	 * so a miss cannot fall back to another source: it is a hard error, and the
	 * theme that made the claim is named because no other source was ever a
	 * candidate.
	 *
	 * @param string $layout  the layout name the theme declared
	 * @param string $themeId the id of the theme that declared it
	 */
	public static function forThemeLayout(string $layout, string $themeId): self
	{
		return new self(
			new ExceptionTranslation(
				'base.view',
				'theme_layout_not_found',
				['layout' => $layout, 'theme' => $themeId]
			),
			sprintf(
				'Theme "%s" declares layout "%s" but ships no file for it.',
				$themeId,
				$layout
			)
		);
	}

	/**
	 * Factory method for when a named layout is not found in any of its candidate sources.
	 *
	 * A named layout is owner-scoped chrome, resolved against the view's owner and then
	 * the theme chain, so a miss names the layout and every root that was consulted —
	 * there is no single directory to blame the way {@see self::forFragment()} can.
	 *
	 * @param string       $layout  the layout name that was requested
	 * @param list<string> $sources the template roots that were searched, in order
	 */
	public static function forLayout(string $layout, array $sources): self
	{
		$searched = [] === $sources ? '(no sources)' : implode(', ', $sources);

		return new self(
			new ExceptionTranslation(
				'base.view',
				'layout_not_found',
				['layout' => $layout, 'sources' => $searched]
			),
			sprintf('Layout "%s" not found in any of: %s', $layout, $searched)
		);
	}

	/**
	 * Factory method for when a layout name cannot address a layout at all.
	 *
	 * Layouts live in the fixed `layouts/` folder, so a bare name maps inside it and a
	 * namespaced name must include that folder. Anything else would let a layout name
	 * address a view path, which the fixed folder exists to prevent.
	 *
	 * @param string $name the layout name that was refused
	 */
	public static function forInvalidLayoutName(string $name): self
	{
		return new self(
			new ExceptionTranslation(
				'base.view',
				'invalid_layout_name',
				['layout' => $name]
			),
			sprintf(
				'Layout name "%s" is not valid: a top-level name is bare ("main") and a '
				. 'namespaced name must include the fixed "layouts/" folder (e.g. '
				. '"admin/layouts/main"), so that a layout name can never collide with a view path.',
				$name
			)
		);
	}

	/**
	 * Factory method to initiate when a fragment is not found beside the template that
	 * asked for it.
	 *
	 * The directory is named because, with a fragment resolved purely relatively, a
	 * miss is nearly always a question about *which* directory was searched rather
	 * than about the name. {@see self::forView()} has nowhere to put that answer.
	 *
	 * @param string $path      the fragment path that was looked for
	 * @param string $directory the directory of the including template, which is the
	 *                          only place the fragment was looked for
	 */
	public static function forFragment(string $path, string $directory): self
	{
		return new self(
			new ExceptionTranslation(
				'base.view',
				'fragment_not_found',
				['path' => $path, 'directory' => $directory]
			),
			sprintf('Fragment %s not found in %s', $path, $directory)
		);
	}

	/**
	 * Factory method for when a fragment path is not relative to its includer.
	 *
	 * A fragment is resolved inside one directory, so a `..` segment or a leading `/`
	 * is not a longer path to the same place: it is a request to leave the context
	 * that owns the fragment, which is exactly what a fragment may not do.
	 *
	 * @param string $templatePath the fragment path that was refused
	 */
	public static function forFragmentPathNotRelative(string $templatePath): self
	{
		return new self(
			new ExceptionTranslation(
				'base.view',
				'fragment_path_not_relative',
				['path' => $templatePath]
			),
			sprintf(
				'Fragment path %s is not relative: a fragment is resolved inside the directory '
				. 'of the template that asks for it, so a ".." segment or a leading "/" is refused.',
				$templatePath
			)
		);
	}
}
