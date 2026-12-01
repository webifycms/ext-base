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
 * Raised when an asset name or an owner id is not written correctly.
 *
 * The name is read while a page is being built, so a broken one fails at once
 * and names the offender instead of quietly resolving to something else — a
 * name that is neither a path nor pinned to an owner is always a mistake.
 */
final class InvalidAssetNameException extends RuntimeException implements TranslatableExceptionInterface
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
	 * The asset name is empty.
	 */
	public static function emptyName(): self
	{
		return new self(
			new ExceptionTranslation(
				'base.asset_name',
				'empty_name',
				[]
			),
			'The asset name must not be empty.'
		);
	}

	/**
	 * The name has a `:` but no owner id before it.
	 */
	public static function emptyOwner(string $name): self
	{
		return new self(
			new ExceptionTranslation(
				'base.asset_name',
				'empty_owner',
				['name' => $name]
			),
			sprintf('Asset name "%s" has a ":" separator but no owner id before it.', $name)
		);
	}

	/**
	 * The name has no path after the owner, or is only a slash.
	 */
	public static function missingPath(string $name): self
	{
		return new self(
			new ExceptionTranslation(
				'base.asset_name',
				'missing_path',
				['name' => $name]
			),
			sprintf('Asset name "%s" resolves to an empty path.', $name)
		);
	}

	/**
	 * The path in the name would climb out of the published folder.
	 */
	public static function pathNotRelative(string $name): self
	{
		return new self(
			new ExceptionTranslation(
				'base.asset_name',
				'path_not_relative',
				['name' => $name]
			),
			sprintf(
				'Asset name "%s" is not a relative path: ".." segments, '
				. 'backslashes and NUL are not allowed.',
				$name
			)
		);
	}

	/**
	 * The owner id uses characters that are not allowed.
	 */
	public static function invalidOwnerId(string $id): self
	{
		return new self(
			new ExceptionTranslation(
				'base.asset_name',
				'invalid_owner_id',
				['id' => $id]
			),
			sprintf(
				'Asset owner id "%s" is invalid: ids contain only letters, '
				. 'digits, dots, underscores and hyphens.',
				$id
			)
		);
	}
}
