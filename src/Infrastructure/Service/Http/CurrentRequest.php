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

namespace Webify\Base\Infrastructure\Service\Http;

use Psr\Http\Message\ServerRequestInterface;
use Webify\Base\Infrastructure\Contract\Http\{CurrentRequestInterface, CurrentRequestWriterInterface};

/**
 * Holds the request being handled, so services can read it.
 *
 * It is deliberately changeable and not readonly: storing the request is the
 * one seam through which it reaches the services that read it. Everything
 * after it depends on the read-only contract; only the capture middleware is
 * given the separate writer contract below.
 *
 * The value describes the request, not the whole process, and it is replaced on
 * every request by the capture middleware. A worker that renders several
 * documents — a mailer working through a queue — therefore always sees the
 * request in front of it, not whichever one happened to come first.
 */
final class CurrentRequest implements CurrentRequestInterface, CurrentRequestWriterInterface
{
	/**
	 * The request being handled, or null when no request is being handled.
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
	 * {@inheritDoc}
	 */
	public function set(ServerRequestInterface $request): void
	{
		$this->request = $request;
	}
}
