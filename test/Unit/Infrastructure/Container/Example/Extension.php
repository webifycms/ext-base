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

namespace Webify\Base\Test\Unit\Infrastructure\Container\Example;

use Webify\Base\Domain\ValueObject\TemplatePath;
use Webify\Base\Infrastructure\Contract\Extension\ExtensionInterface;
use Webify\Base\Infrastructure\Contract\Provider\AssetsProviderInterface;

/**
 * Example extension class for testing purposes.
 *
 * @internal
 */
final class ExampleExtension implements ExtensionInterface
{
	/**
	 * {@inheritDoc}
	 */
	public function getId(): string
	{
		return 'example';
	}

	/**
	 * {@inheritDoc}
	 */
	public function getName(): string
	{
		return 'Example Extension';
	}

	/**
	 * {@inheritdoc}
	 *
	 * Providers are given as instances rather than class names, because the
	 * container builder hands each one straight to `addDefinitions()`.
	 */
	public function getProviders(): array
	{
		return [
			new ExampleExtensionServiceProvider(),
		];
	}

	/**
	 * {@inheritdoc}
	 */
	public function getVersion(): string
	{
		return '1.0.0';
	}

	/**
	 * {@inheritdoc}
	 */
	public function getSlug(): string
	{
		return 'example-extension';
	}

	/**
	 * {@inheritdoc}
	 */
	public function getTemplatePath(): TemplatePath
	{
		return TemplatePath::fromString(__DIR__ . '/../templates');
	}

	/**
	 * {@inheritdoc}
	 */
	public function getRootPath(): string
	{
		return __DIR__ . '/..';
	}

	/**
	 * {@inheritdoc}
	 */
	public function getAssetsProvider(): ?AssetsProviderInterface
	{
		return null;
	}

	/**
	 * {@inheritDoc}
	 */
	public function getBootstrappers(): array
	{
		// TODO: Implement getBootstrappers() method.
	}
}
