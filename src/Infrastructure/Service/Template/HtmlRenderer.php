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

use Dom\HTMLDocument;
use Webify\Base\Infrastructure\Contract\Template\{
	DocumentInjectorInterface,
	LayoutResolverInterface,
	LayoutSelection,
	RendererInterface,
	ResolverInterface,
};
use Webify\Base\Infrastructure\Service\Assets\AssetReferenceRewriter;

/**
 * Renders a page from plain HTML files.
 *
 * A page is one file: the template. When a layout is used, the theme's
 * complete document is read first and the template is moved into the regions
 * it fills. Both files are parsed, not executed, so a theme is data and files
 * and nothing in it can run on the server.
 *
 * The steps are fixed, and the order matters (§5.5 of the plan): rewriting a
 * file's asset references happens before any of its nodes move, because a node
 * belongs to the package that wrote it and not to the page it ends up on;
 * includes happen before binding, so a partial reads the page's data; the
 * layout's declared data is checked before any of it is read; and the kernel's
 * injectors run last, on the finished document.
 */
final readonly class HtmlRenderer implements RendererInterface
{
	/**
	 * The suffix every theme file carries.
	 */
	private const string SUFFIX = '.html';

	public function __construct(
		private ResolverInterface $resolver,
		private LayoutResolverInterface $layouts,
		private DocumentParser $parser,
		private AssetReferenceRewriter $rewriter,
		private RegionComposer $composer,
		private PartialIncluder $includer,
		private LayoutDataGuard $layoutData,
		private DataBinder $binder,
		private DocumentInjectorInterface $injectors,
	) {}

	/**
	 * {@inheritDoc}
	 */
	public function render(
		string $templatePath,
		array $data = [],
		LayoutSelection|string $layout = LayoutSelection::Auto,
	): string {
		$template = $this->resolver->resolveView($templatePath, self::SUFFIX);
		$chosen   = $this->layouts->resolve($layout);
		$origin   = new NodeOrigin();

		if (null === $chosen) {
			$document = $this->parser->document($template->file);
			$this->remember($document, $template->file, $origin);
			$this->rewriter->rewrite($document, $template->source);
			$this->includer->includeInto($document, $origin);

			return $this->finish($document, $data, $origin);
		}

		$this->layoutData->check($chosen, $data, $template->relativePath);

		$document = $this->parser->document($chosen->file);
		$this->remember($document, $chosen->file, $origin);

		$fragment = $this->parser->document($template->file);
		$this->remember($fragment, $template->file, $origin);

		// Before anything moves: a node's `assets/…` means the package that
		// wrote it, and after composition the two are no longer the same.
		$this->rewriter->rewrite($document, $chosen->source);
		$this->rewriter->rewrite($fragment, $template->source);

		$this->composer->compose($document, $fragment, $chosen, $template->relativePath, $origin);
		$this->includer->includeInto($document, $origin);

		return $this->finish($document, $data, $origin);
	}

	/**
	 * Runs the passes that turn the composed document into the page's output.
	 *
	 * @param array<string, mixed> $data
	 */
	private function finish(HTMLDocument $document, array $data, NodeOrigin $origin): string
	{
		$this->binder->bind($document, $data, $origin);
		$this->binder->cleanup($document);
		$this->injectors->inject($document);

		return $document->saveHtml();
	}

	/**
	 * Records which file every node came from, for later error messages.
	 */
	private function remember(HTMLDocument $document, string $file, NodeOrigin $origin): void
	{
		if (null !== $document->documentElement) {
			$origin->remember($document->documentElement, $file);
		}
	}
}
