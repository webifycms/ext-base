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

namespace Webify\Base\Infrastructure\Provider;

use Webify\Base\Infrastructure\Contract\Provider\AssetsInterface;
use Webify\Base\Infrastructure\ValueObject\Assets\Owner;

/**
 * Publishes the files of one folder, by convention `<owner-root>/assets`.
 *
 * Every owner on the ladder uses one of these: the generic theme gets one when
 * its `assets/` folder exists, and an extension gets one the same way — so
 * shipping files needs no PHP at all.
 *
 * The published folder is named after the owner's id alone
 * ({@see Owner}) — never its name or version — so it stays put across
 * upgrades. Noticing that the contents changed is the publisher's job, not
 * this provider's.
 *
 * It says nothing about how those files were produced. An owner may commit
 * hand-written files or the output of a build; the kernel only cares that the
 * files are published and can be linked to.
 */
final readonly class AssetsDirectory implements AssetsInterface
{
	/**
	 * @param string $id        the owner's stable id — `app`, a theme id (`canvas`),
	 *                          an extension id (`webifycms-admin`)
	 * @param string $directory the absolute path to the directory whose contents
	 *                          are published
	 */
	public function __construct(
		private string $id,
		private string $directory
	) {}

	/**
	 * {@inheritDoc}
	 */
	public function getId(): string
	{
		return $this->id;
	}

	/**
	 * {@inheritDoc}
	 */
	public function getDirectory(): string
	{
		return $this->directory;
	}
}
