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

use Dom\{Element, Node};
use WeakMap;

use function iterator_to_array;

/**
 * Remembers which file each node came from while a page is being assembled.
 *
 * A finished page is made of nodes from a layout, a template and several
 * partials, and the parser only reports a line number. Two files can have a
 * mistake on the same line, so without this the error would name the wrong
 * file. The map lasts only as long as the render that filled it.
 */
final class NodeOrigin
{
	/**
	 * @var WeakMap<Node, array{file: string, line: int}>
	 */
	private WeakMap $origins;

	public function __construct()
	{
		$this->origins = new WeakMap();
	}

	/**
	 * The line an author would count to, for a node the parser has read.
	 *
	 * The HTML parser counts from zero while an editor counts from one, so
	 * every reported line goes through here. Reading the raw number would put
	 * every mistake one line above where it really is.
	 */
	public static function lineOf(Node $node): int
	{
		return $node->getLineNo() + 1;
	}

	/**
	 * Remembers the file an element and the elements under it came from.
	 *
	 * Text between tags carries no attributes and cannot cause a binding
	 * mistake, so it is left out of the map to keep a large page cheap to read.
	 */
	public function remember(Node $root, string $file): void
	{
		if (!$root instanceof Element) {
			return;
		}

		$this->origins[$root] = ['file' => $file, 'line' => self::lineOf($root)];

		foreach (iterator_to_array($root->childNodes) as $child) {
			$this->remember($child, $file);
		}
	}

	/**
	 * Carries the remembered origins over to a copied tree.
	 *
	 * Copying happens when a filled element moves into a layout and when a
	 * repeated element is cloned, so the copy is where a mistake later shows
	 * up; the copy has to answer for the original's file.
	 */
	public function copy(Node $from, Node $to): void
	{
		if (!$from instanceof Element || !$to instanceof Element) {
			return;
		}

		$this->origins[$to] = $this->origins[$from] ?? [
			'file' => '',
			'line' => self::lineOf($from),
		];

		$fromChildren = iterator_to_array($from->childNodes);
		$toChildren   = iterator_to_array($to->childNodes);

		foreach ($fromChildren as $index => $child) {
			if (isset($toChildren[$index])) {
				$this->copy($child, $toChildren[$index]);
			}
		}
	}

	/**
	 * The file and line a node came from, when it is known.
	 *
	 * @return null|array{file: string, line: int}
	 */
	public function origin(Node $node): ?array
	{
		return $this->origins[$node] ?? null;
	}

	/**
	 * The file a node came from, when it is known.
	 */
	public function fileOf(Node $node): ?string
	{
		$origin = $this->origin($node);

		return null === $origin || '' === $origin['file'] ? null : $origin['file'];
	}
}
