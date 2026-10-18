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

namespace Webify\Base\Infrastructure\Service;

use Psr\Http\Message\ServerRequestInterface;
use Webify\Base\Infrastructure\Contract\CurrentRequestInterface;

/**
 * Implementation for the current request holder.
 *
 * Mutable, and deliberately not readonly: it is the one seam through which the
 * request in flight reaches the services that read it. Everything downstream of
 * it depends on the interface and never sees `set()`.
 *
 * This is the same reasoning {@see View}
 * follows for its layout: the value describes the request, not the process. In a
 * worker that renders several documents — a mailer working through a queue — it
 * is reset by the capture middleware on every request rather than left describing
 * whichever one happened to be first.
 */
final class CurrentRequest implements CurrentRequestInterface
{
	/**
	 * The request currently being handled.
	 */
	private ?ServerRequestInterface $request = null;

	/**
	 * {@inheritDoc}
	 */
	public function current(): ?ServerRequestInterface
	{
		return $this->request;
	}

	/**
	 * Records the request being handled.
	 *
	 * Called once per request by the capture middleware, before anything else in
	 * the pipeline runs.
	 */
	public function set(ServerRequestInterface $request): void
	{
		$this->request = $request;
	}
}
