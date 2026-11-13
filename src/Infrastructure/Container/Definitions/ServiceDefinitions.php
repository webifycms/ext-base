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

namespace Webify\Base\Infrastructure\Container\Definitions;

use Symfony\Component\Filesystem\Filesystem;
use Webify\Base\Application\Service\ConfigInterface;
use Webify\Base\Infrastructure\Contract\Assets\{
	ImportMapInterface,
	OwnerRegistryInterface,
	PipelineInterface,
	PublisherInterface,
};
use Webify\Base\Infrastructure\Contract\Container\DefinitionsInterface;
use Webify\Base\Infrastructure\Contract\Extension\ExtensionRegistryInterface;
use Webify\Base\Infrastructure\Contract\Template\{RendererInterface, ResolverInterface as TemplateResolverInterface};
use Webify\Base\Infrastructure\Contract\Theme\ResolverInterface as ThemeResolverInterface;
use Webify\Base\Infrastructure\Contract\Url\{CurrentInterface, GeneratorInterface};
use Webify\Base\Infrastructure\Contract\View\ViewInterface;
use Webify\Base\Infrastructure\Service\Assets\{ImportMap, NativeModulePipeline, OwnerRegistry, Publisher};
use Webify\Base\Infrastructure\Service\Template\Resolver as TemplateResolver;
use Webify\Base\Infrastructure\Service\View\View;

use function DI\{autowire, get};

/**
 * The definitions for themes, templates and assets.
 */
final class ServiceDefinitions implements DefinitionsInterface
{
	/**
	 * {@inheritDoc}
	 */
	public static function getDefinitions(): array
	{
		return [
			ImportMapInterface::class                           => autowire(ImportMap::class)
				->constructor(
					get(OwnerRegistryInterface::class),
					get(PipelineInterface::class)
				),
			OwnerRegistryInterface::class                       => autowire(OwnerRegistry::class)
				->constructor(
					get(ThemeResolverInterface::class),
					get(ExtensionRegistryInterface::class)
				),
			PublisherInterface::class                           => autowire(Publisher::class)
				->constructor(get(ConfigInterface::class), get(Filesystem::class)),
			PipelineInterface::class                            => autowire(NativeModulePipeline::class),
			TemplateResolverInterface::class                    => autowire(TemplateResolver::class)
				->constructor(
					get(ConfigInterface::class),
					get(ThemeResolverInterface::class),
					get(ExtensionRegistryInterface::class)
				),
			ViewInterface::class                                => autowire(View::class)
				->constructor(
					get(GeneratorInterface::class),
					get(PipelineInterface::class),
					get(RendererInterface::class),
					get(OwnerRegistryInterface::class),
					get(ImportMapInterface::class),
					get(CurrentInterface::class)
				),
		];
	}
}
