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

namespace Webify\Base\Infrastructure\Contract\Extension;

use Webify\Base\Domain\ValueObject\TemplatePath;
use Webify\Base\Infrastructure\Contract\Bootstrap\{ConsoleBootstrapperInterface, HttpBootstrapperInterface};
use Webify\Base\Infrastructure\Contract\Provider\{AssetsInterface, ServiceInterface};

/**
 * The details of an extension: what it is and what it adds.
 */
interface ExtensionInterface
{
	/**
	 * The extension's unique identifier.
	 */
	public function getId(): string;

	/**
	 * The extension's short name.
	 *
	 * Note: Don't rely on slug for uniqueness, instead use the `getId()`
	 */
	public function getSlug(): string;

	/**
	 * The extension's display name.
	 */
	public function getName(): string;

	/**
	 * The extension's bootstrappers, if nothing it can be empty.
	 *
	 * An entry may be a class name instead of an object. The application then
	 * builds it only when the entry point that is starting needs it, so a
	 * bootstrapper for commands costs a web request nothing.
	 *
	 * @return array<ConsoleBootstrapperInterface|HttpBootstrapperInterface|string>
	 */
	public function getBootstrappers(): array;

	/**
	 * The providers this extension contributes, if nothing it can be empty.
	 *
	 * @return ServiceInterface[]
	 */
	public function getProviders(): array;

	/**
	 * The extension's version.
	 */
	public function getVersion(): string;

	/**
	 * The folder holding the extension's templates.
	 */
	public function getTemplatePath(): TemplatePath;

	/**
	 * The absolute path of the extension's root folder.
	 *
	 * The `assets` folder inside it (`<root>/assets`) is published with no PHP
	 * involved, so an extension ships files simply by shipping them. The root
	 * is what locates that folder.
	 */
	public function getRootPath(): string;

	/**
	 * The extension's own source of files, when it needs one.
	 *
	 * This is an exception, not the usual way to ship files: the `assets` folder
	 * inside the extension's root is found and published for every extension
	 * without it. Return `null` for that ordinary case, and a provider only for
	 * something unusual — a folder outside `assets`, or generated files
	 * published from somewhere else.
	 *
	 * @return null|AssetsInterface null to publish the conventional `assets` directory (if any)
	 */
	public function getAssetsProvider(): ?AssetsInterface;
}
