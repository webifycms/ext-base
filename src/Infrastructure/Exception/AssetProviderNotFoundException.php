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
 * Raised when an asset is asked for but no owner can be found to serve it.
 */
final class AssetProviderNotFoundException extends RuntimeException implements TranslatableExceptionInterface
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
	 * The name is pinned to an owner this installation does not have.
	 */
	public static function unknownOwner(string $id): self
	{
		return new self(
			new ExceptionTranslation(
				'base.asset_provider',
				'unknown_owner',
				['id' => $id]
			),
			sprintf(
				'No asset owner with id "%s" is registered in this installation.',
				$id
			)
		);
	}

	/**
	 * The application never registered its own source of files.
	 *
	 * The application is the first step of the ladder, so without it there is
	 * no ladder to climb. Every way of starting the site has to register it —
	 * check that the provider responsible for it ran.
	 */
	public static function applicationOwnerNotRegistered(): self
	{
		return new self(
			new ExceptionTranslation(
				'base.asset_provider',
				'application_owner_missing',
				[]
			),
			'The application asset provider was never registered with the owner '
			. 'registry. Every boot path must register it — check that the bootstrap '
			. 'service provider responsible for it ran.'
		);
	}
}
