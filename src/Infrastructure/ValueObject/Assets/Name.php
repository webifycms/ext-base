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

use Webify\Base\Infrastructure\Exception\InvalidAssetNameException;

use function explode;
use function ltrim;
use function str_contains;

/**
 * A parsed asset name as written by a template.
 *
 * Two shapes are accepted:
 *
 * - `css/app.css` — an unpinned name, resolved against the asset ladder
 *   (application → active theme → default theme → extensions), first owner
 *   with a published file at the path wins.
 * - `canvas:css/app.css` — pinned to one owner by id; the ladder is skipped
 *   entirely and an unknown id is an error rather than a silent fallback.
 *
 * The first `:` separates the pin, so an unpinned name cannot itself contain a
 * colon: the text before it would be read as an owner id. A leading `/` is
 * stripped as noise (the same tolerance the template sources show), while `..`
 * segments, backslashes and NUL are refused so a resolved asset cannot climb
 * out of the published directory it was looked up in.
 */
final readonly class Name
{
	/**
	 * @param string     $raw   the name exactly as written
	 * @param null|Owner $owner the pinned owner, null when unpinned
	 * @param string     $path  the validated path, leading `/` stripped
	 */
	private function __construct(
		private string $raw,
		private ?Owner $owner,
		private string $path
	) {}

	/**
	 * Parses an asset name written by a template.
	 *
	 * @throws InvalidAssetNameException when the name is empty, pins an
	 *                                   invalid owner, or resolves to a path
	 *                                   that is empty or not relative
	 */
	public static function fromString(string $name): self
	{
		if ('' === $name) {
			throw InvalidAssetNameException::emptyName();
		}

		$owner = null;
		$path  = $name;

		if (str_contains($name, ':')) {
			[$prefix, $path] = explode(':', $name, 2);

			if ('' === $prefix) {
				throw InvalidAssetNameException::emptyOwner($name);
			}

			$owner = Owner::fromString($prefix);
		}

		$path = ltrim($path, '/');

		if ('' === $path) {
			throw InvalidAssetNameException::missingPath($name);
		}

		if (self::isEscaping($path)) {
			throw InvalidAssetNameException::pathNotRelative($name);
		}

		return new self($name, $owner, $path);
	}

	/**
	 * Parses a bare asset path — the shape a pipeline receives.
	 *
	 * A pipeline is handed an owner and a path and never a pin, so this skips
	 * the `owner:` split and applies only the path rules: a leading `/` is
	 * stripped as noise, while an empty path, `..` segments, backslashes and NUL
	 * are refused. It exists so a pipeline can refuse an escaping path at its
	 * own boundary rather than trusting that every caller already parsed one.
	 *
	 * @throws InvalidAssetNameException when the path is empty or not relative
	 */
	public static function fromPath(string $path): self
	{
		$normalized = ltrim($path, '/');

		if ('' === $normalized) {
			throw InvalidAssetNameException::missingPath($path);
		}

		if (self::isEscaping($normalized)) {
			throw InvalidAssetNameException::pathNotRelative($path);
		}

		return new self($path, null, $normalized);
	}

	/**
	 * The pinned owner, null when the name resolves against the ladder.
	 */
	public function pinnedOwner(): ?Owner
	{
		return $this->owner;
	}

	/**
	 * The validated asset path relative to the owner's published directory.
	 */
	public function path(): string
	{
		return $this->path;
	}

	/**
	 * The name exactly as written.
	 */
	public function toNative(): string
	{
		return $this->raw;
	}

	/**
	 * Whether the path could climb out of the published directory or carry
	 * bytes no URL path should: any `..` segment (in either separator
	 * position), a backslash, or NUL.
	 */
	private static function isEscaping(string $path): bool
	{
		if (str_contains($path, '\\') || str_contains($path, "\0")) {
			return true;
		}

		foreach (explode('/', $path) as $segment) {
			if ('..' === $segment) {
				return true;
			}
		}

		return false;
	}
}
