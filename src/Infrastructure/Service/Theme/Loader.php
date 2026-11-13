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

namespace Webify\Base\Infrastructure\Service\Theme;

use DI\{Container, ContainerBuilder};
use Webify\Base\Infrastructure\Contract\Theme\{ResolverInterface, ThemeInterface};
use Webify\Base\Infrastructure\Service\Application;

/**
 * Adds the themes' services to the container.
 *
 * The default theme's provider is registered first, because it supplies the
 * fallback behaviour. When the theme in use is a different one, its provider
 * is registered afterwards, so its own bindings win — the container keeps the
 * last binding registered for a name.
 *
 * The theme in use and the resolver are also bound, so services can ask for
 * the resolver and get the fallback right, instead of taking a single theme
 * directly.
 */
final readonly class Loader
{
	public function __construct(
		private ResolverInterface $resolver
	) {}

	/**
	 * Registers the default theme's services and, when the site uses a
	 * different one, the theme in use as well.
	 *
	 * @param ContainerBuilder<Container> $builder
	 */
	public function load(Application $app, ContainerBuilder $builder): void
	{
		$default = $this->resolver->default();
		$active  = $this->resolver->active();

		$this->registerTheme($app, $builder, $default);

		if ($active->getId() !== $default->getId()) {
			$this->registerTheme($app, $builder, $active);
		}

		$builder->addDefinitions([
			ResolverInterface::class      => $this->resolver,
			ThemeInterface::class         => $active,
		]);
	}

	/**
	 * Registers a theme's provider and the services it declares, when it has
	 * one.
	 *
	 * @param ContainerBuilder<Container> $builder
	 */
	private function registerTheme(Application $app, ContainerBuilder $builder, ThemeInterface $theme): void
	{
		$provider = $theme->getProvider();

		if (null === $provider) {
			return;
		}

		$app->registerProvider($provider);
		$builder->addDefinitions($provider->getDefinitions());
	}
}
