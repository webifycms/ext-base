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
 * Raised when an asset name matches no published file.
 *
 * Loud on purpose: a miss is a typo in the name, a file that was never
 * published, or an owner that does not ship it — every one of which should
 * fail while the page is being built, naming the file that was asked for,
 * rather than hand over an address the visitor only finds missing.
 */
final class AssetNotFoundException extends RuntimeException implements TranslatableExceptionInterface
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
	 * No owner publishes a file with that name.
	 */
	public static function unresolvedInLadder(string $name): self
	{
		return new self(
			new ExceptionTranslation(
				'base.asset',
				'not_found_in_ladder',
				['name' => $name]
			),
			sprintf(
				'No published file matches "%s" in any asset owner '
				. '(application, active theme, default theme, extensions). '
				. 'Check the path, or pin the owner explicitly as "owner:path".',
				$name
			)
		);
	}

	/**
	 * The owner the name is pinned to does not publish a file with that name.
	 */
	public static function missingFromOwner(string $name, string $ownerId): self
	{
		return new self(
			new ExceptionTranslation(
				'base.asset',
				'not_found_in_owner',
				['name' => $name, 'owner' => $ownerId]
			),
			sprintf(
				'Asset "%s" does not exist in the published directory of owner "%s".',
				$name,
				$ownerId
			)
		);
	}
}
