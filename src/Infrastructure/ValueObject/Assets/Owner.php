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

namespace Webify\Base\Infrastructure\ValueObject\Assets;

use Webify\Base\Domain\ValueObject\Hash;
use Webify\Base\Infrastructure\Exception\InvalidAssetNameException;

use function preg_match;

/**
 * An asset owner — the stable identity of the source that ships an asset.
 *
 * An owner id is the logical name of a publishing source: `app`, a theme id
 * (`canvas`), an extension id (`ext-admin`). It is what an asset name pins
 * against (`canvas:css/app.css`) and the *only* input to the published
 * directory name: `directory()` is the single place in the codebase that turns
 * an owner into `public/assets/<directory>/`.
 *
 * The directory is deliberately a hash of the id alone — never of a name or
 * version — so it stays put across upgrades: editing assets or bumping a
 * version reconciles the same directory (the publisher's digest notices the
 * change), instead of leaving an orphaned directory behind on every release.
 * The hash is opaque, so URLs never advertise which theme or extension
 * produced them.
 */
final readonly class Owner
{
	/**
	 * The owner id charset: slug-like, and specifically free of `:` (the asset
	 * name pin separator), path separators and whitespace.
	 */
	private const string ID_PATTERN = '/^[A-Za-z0-9._-]+$/';

	/**
	 * The hash object, built once — the directory is the owner's identity.
	 */
	private Hash $hash;

	/**
	 * @throws InvalidAssetNameException if the id is not a valid owner id
	 */
	private function __construct(private string $id)
	{
		if (1 !== preg_match(self::ID_PATTERN, $id)) {
			throw InvalidAssetNameException::invalidOwnerId($id);
		}

		$this->hash = Hash::identity($id);
	}

	/**
	 * String representation — the owner id itself.
	 */
	public function __toString(): string
	{
		return $this->id;
	}

	/**
	 * Creates an owner from its stable id.
	 *
	 * @throws InvalidAssetNameException if the id is not a valid owner id
	 */
	public static function fromString(string $id): self
	{
		return new self($id);
	}

	/**
	 * The published directory name for this owner.
	 *
	 * The one hashing policy in the asset system: crc32 of the id, six hex
	 * chars (see {@see Hash::identity()}).
	 */
	public function directory(): string
	{
		return $this->hash->toNative();
	}

	/**
	 * The owner id.
	 */
	public function toNative(): string
	{
		return $this->id;
	}

	/**
	 * Equality check against another owner.
	 */
	public function equals(self $other): bool
	{
		return $this->id === $other->id;
	}
}
