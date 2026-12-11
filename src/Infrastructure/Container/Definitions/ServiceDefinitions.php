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

use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\Cache\Adapter\{FilesystemAdapter, NullAdapter};
use Symfony\Component\Filesystem\Filesystem;
use Webify\Base\Application\Assets\{ProviderQueryInterface, PublishAssetsAction, PublisherInterface};
use Webify\Base\Application\Service\ConfigInterface;
use Webify\Base\Contract\Html\HtmlSanitizerInterface;
use Webify\Base\Infrastructure\Contract\Assets\{
	ImportMapInterface,
	OwnerRegistryInterface,
	PipelineInterface,
	WatcherInterface,
};
use Webify\Base\Infrastructure\Contract\Container\DefinitionsInterface;
use Webify\Base\Infrastructure\Contract\Extension\ExtensionRegistryInterface;
use Webify\Base\Infrastructure\Contract\File\WatcherInterface as FileWatcherInterface;
use Webify\Base\Infrastructure\Contract\Signal\StopSignalInterface;
use Webify\Base\Infrastructure\Contract\Template\{
	DocumentInjectorInterface,
	LayoutResolverInterface,
	RendererInterface,
	ResolverInterface as TemplateResolverInterface,
};
use Webify\Base\Infrastructure\Contract\Theme\ResolverInterface as ThemeResolverInterface;
use Webify\Base\Infrastructure\Contract\Url\{BaseInterface, CurrentInterface, GeneratorInterface};
use Webify\Base\Infrastructure\Contract\View\ViewInterface;
use Webify\Base\Infrastructure\Environment\Environment;
use Webify\Base\Infrastructure\Service\Assets\{
	CompositeDocumentInjector,
	ImportMap,
	ImportMapDocumentInjector,
	NativeModulePipeline,
	OwnerRegistry,
	Publisher,
	Watcher as AssetsWatcher,
};
use Webify\Base\Infrastructure\Service\File\Watcher as FileWatcher;
use Webify\Base\Infrastructure\Service\Html\HtmlSanitizer;
use Webify\Base\Infrastructure\Service\Signal\StopSignal;
use Webify\Base\Infrastructure\Service\Template\{HtmlRenderer, LayoutResolver, Resolver as TemplateResolver};
use Webify\Base\Infrastructure\Service\View\View;

use function DI\{autowire, factory, get};

/**
 * The definitions for uncategorized services.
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
			ProviderQueryInterface::class                       => get(OwnerRegistryInterface::class),
			WatcherInterface::class                             => autowire(AssetsWatcher::class)
				->constructor(
					get(ConfigInterface::class),
					get(ProviderQueryInterface::class),
					get(PublishAssetsAction::class),
					get(FileWatcherInterface::class)
				),
			FileWatcherInterface::class                         => autowire(FileWatcher::class)
				->constructor(get(StopSignalInterface::class)),
			StopSignalInterface::class                          => autowire(StopSignal::class),
			CacheItemPoolInterface::class                       => factory(
				static function (ConfigInterface $config, Environment $environment): CacheItemPoolInterface {
					if (!$environment->isProduction()) {
						return new NullAdapter();
					}

					return new FilesystemAdapter(
						'assets',
						0,
						$config->cachePath . '/' . ConfigInterface::ASSET_HASH_CACHE_DIR
					);
				}
			),
			PipelineInterface::class                            => autowire(NativeModulePipeline::class)
				->constructor(
					get(ConfigInterface::class),
					get(BaseInterface::class),
					get(CacheItemPoolInterface::class)
				),
			TemplateResolverInterface::class                    => autowire(TemplateResolver::class)
				->constructor(
					get(ConfigInterface::class),
					get(ThemeResolverInterface::class),
					get(ExtensionRegistryInterface::class),
					get(OwnerRegistryInterface::class)
				),
			LayoutResolverInterface::class                      => autowire(LayoutResolver::class),
			HtmlSanitizerInterface::class                       => autowire(HtmlSanitizer::class),
			RendererInterface::class                            => autowire(HtmlRenderer::class),
			DocumentInjectorInterface::class                    => factory(
				static function (ImportMapDocumentInjector $injector): CompositeDocumentInjector {
					return new CompositeDocumentInjector($injector);
				}
			),
			ViewInterface::class                                => autowire(View::class)
				->constructor(
					get(GeneratorInterface::class),
					get(PipelineInterface::class),
					get(RendererInterface::class),
					get(OwnerRegistryInterface::class),
					get(CurrentInterface::class)
				),
		];
	}
}
