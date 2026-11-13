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
 * Raised when a template file cannot be found.
 */
final class TemplateNotFoundException extends RuntimeException implements TranslatableExceptionInterface
{
	/**
	 * Private so that every instance is made by one of the factory methods
	 * below, which attach the translation key the error page needs.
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
	 * The named page does not exist.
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
	 * The active theme declares a layout it does not ship.
	 *
	 * A theme's own layout is found inside that theme only, so a miss cannot
	 * fall back to another place: it is a clear failure, and the theme is
	 * named because no other place was ever a candidate.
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
	 * The named layout is not in any of the places that were checked.
	 *
	 * A named layout is found in the view's own owner and then in the theme
	 * chain, so a miss names the layout and every folder that was searched —
	 * there is no single folder to point at, the way
	 * {@see self::forFragment()} can.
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
	 * The name given cannot name a layout.
	 *
	 * Layouts live in the fixed `layouts/` folder, so a plain name maps inside
	 * it and a name with a folder in it has to include it. Anything else would
	 * let a layout name point at an ordinary page, which is what the fixed
	 * folder exists to prevent.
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
	 * The fragment was not found next to the template that asked for it.
	 *
	 * The folder is named because, with a fragment found only by its relative
	 * path, a miss is nearly always a question about *which* folder was
	 * searched rather than about the name. {@see self::forView()} has nowhere
	 * to put that answer.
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
	 * The fragment path was not relative to the template asking for it.
	 *
	 * A fragment is found inside one folder, so a `..` segment or a leading `/`
	 * is not a longer way to the same place: it is a request to leave the
	 * place that owns the fragment, which is exactly what a fragment may not
	 * do.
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
