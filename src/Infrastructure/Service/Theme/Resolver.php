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

use Webify\Base\Application\Service\ConfigInterface;
use Webify\Base\Infrastructure\Contract\Theme\{ResolverInterface, ThemeInterface};
use Webify\Base\Infrastructure\Exception\ThemeException;
use Webify\Base\Infrastructure\Theme\ThemeFactory;

/**
 * Turns the theme names in the settings into the themes themselves.
 *
 * The `themes` setting is a map of theme ids (or folder paths):
 *
 * ```php
 * 'themes' => [
 *     'default' => 'canvas',    // always present — a theme id (or a path)
 *     'active'  => 'other-id',  // optional — falls back to `default`
 * ],
 * ```
 *
 * This is the one place that turns those names into {@see ThemeInterface}
 * objects, and it is what services should ask for instead of taking a single
 * theme directly, since one theme cannot say whether it is the one in use or
 * the one kept as a fallback. A theme is built at most once, and then kept for
 * as long as the application runs.
 */
final class Resolver implements ResolverInterface
{
	/**
	 * The themes already built, so none is built twice.
	 *
	 * @var array<string, ThemeInterface>
	 */
	private array $cache = [];

	public function __construct(
		private readonly ConfigInterface $config,
		private readonly ThemeFactory $factory
	) {}

	/**
	 * The theme in use, falling back to the default theme when the site does
	 * not choose one.
	 *
	 * @throws ThemeException when neither `default` nor `active` is set
	 */
	public function active(): ThemeInterface
	{
		return $this->resolve('active') ?? $this->default();
	}

	/**
	 * The theme kept as the fallback.
	 *
	 * @throws ThemeException when `default` is not set
	 */
	public function default(): ThemeInterface
	{
		$theme = $this->resolve('default');

		if (null === $theme) {
			throw ThemeException::missingDefault();
		}

		return $theme;
	}

	/**
	 * The themes to look through, in order: the one in use first, then the
	 * default one as its fallback, so the theme in use can override it. When
	 * both are the same theme it appears once.
	 *
	 * @return list<ThemeInterface>
	 */
	public function themes(): array
	{
		$default = $this->default();
		$active  = $this->active();

		if ($active->getId() === $default->getId()) {
			return [$active];
		}

		return [$active, $default];
	}

	/**
	 * The theme named under the given key in the settings, built once and kept.
	 */
	private function resolve(string $key): ?ThemeInterface
	{
		if (array_key_exists($key, $this->cache)) {
			return $this->cache[$key];
		}

		/** @var array<string, string> $themes */
		$themes = $this->config->get('themes', []);
		$value  = $themes[$key] ?? null;

		if (!is_string($value) || '' === $value) {
			return null;
		}

		return $this->cache[$key] = $this->build($value);
	}

	/**
	 * Builds the theme named by the given value, through
	 * {@see ThemeFactory::fromConfig()}.
	 */
	private function build(string $value): ThemeInterface
	{
		return $this->factory->fromConfig($value);
	}
}
