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
 * Raised when a theme's layout list does not describe something usable.
 *
 * A layout is a contract between the theme and the pages that fill it, so a
 * broken entry is reported while the theme is built rather than as a page
 * that silently loses its content. The message names the manifest so the
 * person fixing it knows which file to open.
 */
final class InvalidThemeLayoutException extends RuntimeException implements TranslatableExceptionInterface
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
	 * A layout declares a region the file never marks.
	 *
	 * A fill sent to that name would be collected and then disappear, so the
	 * manifest and the document must name the same holes.
	 *
	 * @param string $manifest   the manifest file
	 * @param string $identifier the layout
	 * @param string $region     the region listed in the manifest but not marked
	 */
	public static function unmarkedRegion(string $manifest, string $identifier, string $region): self
	{
		return new self(
			new ExceptionTranslation(
				'base.layout',
				'unmarked_region',
				['manifest' => $manifest, 'identifier' => $identifier, 'region' => $region]
			),
			sprintf(
				'%s: layout "%s" declares the region "%s", but its file does not mark it.',
				$manifest,
				$identifier,
				$region
			)
		);
	}

	/**
	 * A layout entry is missing something or holds the wrong kind of value.
	 *
	 * @param string $manifest the manifest file that holds the entry
	 * @param string $problem  what is wrong with the entry
	 */
	public static function invalidEntry(string $manifest, string $problem): self
	{
		return new self(
			new ExceptionTranslation(
				'base.layout',
				'invalid_entry',
				['manifest' => $manifest, 'problem' => $problem]
			),
			sprintf('%s: %s', $manifest, $problem)
		);
	}

	/**
	 * Two layout entries use the same name.
	 *
	 * @param string $manifest   the manifest file
	 * @param string $identifier the name used twice
	 */
	public static function duplicateIdentifier(string $manifest, string $identifier): self
	{
		return new self(
			new ExceptionTranslation(
				'base.layout',
				'duplicate_identifier',
				['manifest' => $manifest, 'identifier' => $identifier]
			),
			sprintf('%s: layout "%s" is declared more than once.', $manifest, $identifier)
		);
	}

	/**
	 * A layout names a file that is not in the theme's templates folder.
	 *
	 * @param string $manifest   the manifest file
	 * @param string $identifier the layout that names it
	 * @param string $file       the file that could not be found
	 */
	public static function missingFile(string $manifest, string $identifier, string $file): self
	{
		return new self(
			new ExceptionTranslation(
				'base.layout',
				'missing_file',
				['manifest' => $manifest, 'identifier' => $identifier, 'file' => $file]
			),
			sprintf('%s: layout "%s" points at "%s", which does not exist.', $manifest, $identifier, $file)
		);
	}

	/**
	 * A layout points outside the theme's templates folder.
	 *
	 * @param string $manifest   the manifest file
	 * @param string $identifier the layout that points out
	 * @param string $file       the file path that was refused
	 */
	public static function fileOutsideTemplates(string $manifest, string $identifier, string $file): self
	{
		return new self(
			new ExceptionTranslation(
				'base.layout',
				'file_outside_templates',
				['manifest' => $manifest, 'identifier' => $identifier, 'file' => $file]
			),
			sprintf(
				'%s: layout "%s" points at "%s", which is outside the theme\'s templates folder.',
				$manifest,
				$identifier,
				$file
			)
		);
	}

	/**
	 * The manifest has layouts but no default, or more than one.
	 *
	 * @param string $manifest the manifest file
	 * @param int    $defaults how many entries are marked as the default
	 */
	public static function wrongDefaultCount(string $manifest, int $defaults): self
	{
		return new self(
			new ExceptionTranslation(
				'base.layout',
				'wrong_default_count',
				['manifest' => $manifest, 'defaults' => $defaults]
			),
			sprintf('%s: exactly one layout must be the default; %d are marked.', $manifest, $defaults)
		);
	}

	/**
	 * A layout marks a region its manifest entry does not list.
	 *
	 * @param string $manifest   the manifest file
	 * @param string $identifier the layout
	 * @param string $region     the region marked in the file but not listed
	 */
	public static function undeclaredRegion(string $manifest, string $identifier, string $region): self
	{
		return new self(
			new ExceptionTranslation(
				'base.layout',
				'undeclared_region',
				['manifest' => $manifest, 'identifier' => $identifier, 'region' => $region]
			),
			sprintf(
				'%s: layout "%s" marks the region "%s", which its "regions" list does not declare.',
				$manifest,
				$identifier,
				$region
			)
		);
	}
}
