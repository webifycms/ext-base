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

namespace Webify\Base\Infrastructure\Service\Template;

use Psr\Log\LoggerInterface;
use Webify\Base\Infrastructure\Contract\Template\{LayoutResolverInterface, LayoutSelection};
use Webify\Base\Infrastructure\Contract\Theme\{ResolverInterface as ThemeResolverInterface, ThemeInterface};
use Webify\Base\Infrastructure\Environment\Environment;
use Webify\Base\Infrastructure\Exception\{InvalidLayoutIdentifierException, LayoutNotFoundException};
use Webify\Base\Infrastructure\ValueObject\{LayoutDefinition, LayoutIdentifier, ResolvedLayout, TemplateSource};

use function file_exists;
use function rtrim;
use function sprintf;

/**
 * Chooses the layout a page is placed in.
 *
 * Only the active theme can supply a layout: a layout is the theme's identity,
 * not a page, so no application file and no extension may stand in for it. The
 * theme's manifest lists what it offers and which one is the default.
 *
 * A page may name a layout, but a name is stored data and can outlive the
 * theme that offered it. While developing that miss is reported; in production
 * the default is used and the miss is logged, because a stale name must not
 * take a public page down.
 */
final readonly class LayoutResolver implements LayoutResolverInterface
{
	public function __construct(
		private ThemeResolverInterface $themes,
		private Environment $environment,
		private LoggerInterface $logger,
	) {}

	/**
	 * {@inheritDoc}
	 */
	public function resolve(LayoutSelection|string $selection): ?ResolvedLayout
	{
		if (LayoutSelection::None === $selection) {
			return null;
		}

		$theme   = $this->themes->active();
		$layouts = $theme->getLayouts();

		if ([] === $layouts) {
			throw LayoutNotFoundException::noLayouts($theme->getId());
		}

		$default = $this->defaultOf($layouts, $theme);

		if (LayoutSelection::Auto === $selection) {
			return $this->toResolved($theme, $default);
		}

		$wanted = $this->identifier($selection);

		if (null !== $wanted) {
			foreach ($layouts as $definition) {
				if ($definition->identifier->equals($wanted)) {
					return $this->toResolved($theme, $definition);
				}
			}
		}

		if ($this->environment->isDebugEnabled()) {
			throw LayoutNotFoundException::unknownIdentifier($selection, $theme->getId());
		}

		$this->logger->warning(sprintf(
			'Layout "%s" is not offered by theme "%s"; the default layout was used instead.',
			$selection,
			$theme->getId()
		));

		return $this->toResolved($theme, $default);
	}

	/**
	 * The layout the manifest marks as the default.
	 *
	 * A manifest with layouts but no default is a broken manifest; the theme
	 * build refuses it, so this is a second, clearer refusal for a theme built
	 * another way.
	 *
	 * @param list<LayoutDefinition> $layouts
	 */
	private function defaultOf(array $layouts, ThemeInterface $theme): LayoutDefinition
	{
		foreach ($layouts as $definition) {
			if ($definition->isDefault) {
				return $definition;
			}
		}

		throw LayoutNotFoundException::noDefault($theme->getId());
	}

	/**
	 * Reads a requested name, or null when the text cannot name a layout.
	 *
	 * A stored name that is not even a slug cannot match anything, so it is
	 * treated exactly like a name the theme no longer offers.
	 */
	private function identifier(string $value): ?LayoutIdentifier
	{
		try {
			return LayoutIdentifier::fromString($value);
		} catch (InvalidLayoutIdentifierException) {
			return null;
		}
	}

	/**
	 * Turns a manifest entry into the file the renderer reads.
	 *
	 * The source is the theme, so the layout's own `assets/…` references are
	 * rewritten against the theme's published folder even after its nodes move.
	 *
	 * @throws LayoutNotFoundException when the manifest points at a file that is not there
	 */
	private function toResolved(ThemeInterface $theme, LayoutDefinition $definition): ResolvedLayout
	{
		$root = rtrim($theme->getTemplatePath()->toNative(), '/');
		$file = $root . '/' . $definition->file;

		if (!file_exists($file)) {
			throw LayoutNotFoundException::missingFile(
				$definition->identifier->toNative(),
				$theme->getId(),
				$definition->file
			);
		}

		return new ResolvedLayout(
			$definition->identifier,
			$file,
			$definition->regions,
			new TemplateSource($root, $theme->getAssetsProvider()),
			$definition->requiredData,
		);
	}
}
