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

namespace Webify\Base\Infrastructure\Contract\Bootstrap;

use function in_array;

/**
 * Says which entry point is starting the application.
 *
 * Some bootstrappers only belong to one entry point: commands are not needed
 * on a web request, and routes are not needed for a command.
 */
enum BootstrapContext: string
{
	case Http    = 'http';
	case Console = 'console';

	/**
	 * Chooses the context from how PHP was started.
	 *
	 * The command line and PHPDBG run commands, so they use the console list;
	 * every other server interface answers web requests.
	 */
	public static function fromSapi(): self
	{
		return in_array(PHP_SAPI, ['cli', 'phpdbg'], true) ? self::Console : self::Http;
	}

	/**
	 * Whether this is a web request.
	 */
	public function isHttp(): bool
	{
		return self::Http === $this;
	}

	/**
	 * Whether this is a console run.
	 */
	public function isConsole(): bool
	{
		return self::Console === $this;
	}
}
