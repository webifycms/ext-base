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

namespace Webify\Base\Test\Architecture;

use Exception;
use PHPat\Selector\Selector;
use PHPat\Test\Builder\Rule;
use PHPat\Test\PHPat;
use Webify\Base\Infrastructure\Container\Definitions\Http;
use Webify\Base\Infrastructure\Contract\Assets\WatcherInterface;
use Webify\Base\Infrastructure\Contract\Bootstrap\HttpBootstrapperInterface;
use Webify\Base\Infrastructure\Contract\File\WatcherInterface as FileWatcherInterface;
use Webify\Base\Infrastructure\Contract\Signal\StopSignalInterface;
use Webify\Base\Infrastructure\Service\Assets\Watcher as AssetsWatcher;
use Webify\Base\Infrastructure\Service\File\Watcher as FileWatcher;
use Webify\Base\Infrastructure\Service\Http\CurrentRequest;
use Webify\Base\Infrastructure\Service\Signal\StopSignal;

/**
 * Checks that the code in this package only reaches in one direction.
 *
 * The folders under `src/` are arranged so that the ones holding the rules of
 * the business (`src/Domain`) never mention the ones holding the outer edges
 * (`src/Application` and `src/Infrastructure`), and the shared pieces in
 * `src/Contract` are the only ones every other folder may use. A folder on the
 * outside may lean on a folder on the inside, but never the other way round,
 * which is what keeps the rules of the business true no matter what the
 * outside world is replaced with.
 *
 * @internal
 */
final class ArchitectureSpec
{
	/**
	 * Checks that nothing in `src/Domain` mentions `src/Application` or
	 * `src/Infrastructure`.
	 */
	public function testDomainDoesNotDependOnApplicationOrInfrastructure(): Rule
	{
		return PHPat::rule()
			->classes(Selector::inNamespace('Webify\Base\Domain'))
			->shouldNot()
			->dependOn()
			->classes(
				Selector::inNamespace('Webify\Base\Application'),
				Selector::inNamespace('Webify\Base\Infrastructure'),
			)
			->because('Domain is the innermost layer and must not depend on outer layers')
		;
	}

	/**
	 * Checks that nothing in `src/Contract` mentions `src/Application` or
	 * `src/Infrastructure`, so that the shared pieces stay usable from
	 * everywhere.
	 */
	public function testContractDoesNotDependOnApplicationOrInfrastructure(): Rule
	{
		return PHPat::rule()
			->classes(Selector::inNamespace('Webify\Base\Contract'))
			->shouldNot()
			->dependOn()
			->classes(
				Selector::inNamespace('Webify\Base\Application'),
				Selector::inNamespace('Webify\Base\Infrastructure'),
			)
			->because('Contract must not depend on outer layers')
		;
	}

	/**
	 * Checks that nothing in `src/Application` mentions `src/Infrastructure`, so
	 * that the middle of the system is not tied to the outer edges.
	 */
	public function testApplicationDoesNotDependOnInfrastructure(): Rule
	{
		return PHPat::rule()
			->classes(Selector::inNamespace('Webify\Base\Application'))
			->shouldNot()
			->dependOn()
			->classes(Selector::inNamespace('Webify\Base\Infrastructure'))
			->because('Application should not depend on Infrastructure details')
		;
	}

	/**
	 * Checks that only the composition root names the mutable request holder.
	 *
	 * Recording a request is the one write that has to stay in the capture
	 * middleware. Anywhere else, naming the concrete holder would let a class
	 * replace the request being handled, which is exactly what the read-only
	 * contract exists to prevent. The tests are left out because they build the
	 * holder directly.
	 */
	public function testOnlyTheCompositionRootNamesTheMutableRequestHolder(): Rule
	{
		return PHPat::rule()
			->classes(Selector::all())
			->excluding(
				Selector::inNamespace('Webify\Base\Test'),
				Selector::classname(Http::class),
			)
			->shouldNot()
			->dependOn()
			->classes(Selector::classname(CurrentRequest::class))
			->because('Only the composition root may name the mutable current-request holder')
		;
	}

	/**
	 * Checks that nothing answering a web request builds the watch chain.
	 *
	 * Both watchers wait for someone to ask them to stop, so a page that
	 * reached one would hang until the visitor closed it. Watching is work for
	 * the console: the folders are only ever read by the command that is meant
	 * to stay open.
	 */
	public function testWebRequestsDoNotDependOnTheWatchers(): Rule
	{
		return PHPat::rule()
			->classes(
				Selector::inNamespace('Webify\Base\Infrastructure\Presentation\Http'),
				Selector::inNamespace('Webify\Base\Infrastructure\Kernel\Http'),
				Selector::implements(HttpBootstrapperInterface::class),
			)
			->excluding(Selector::inNamespace('Webify\Base\Test'))
			->shouldNot()
			->dependOn()
			->classes(
				Selector::classname(WatcherInterface::class),
				Selector::classname(FileWatcherInterface::class),
				Selector::classname(StopSignalInterface::class),
				Selector::classname(AssetsWatcher::class),
				Selector::classname(FileWatcher::class),
				Selector::classname(StopSignal::class),
			)
			->because('A watcher waits to be stopped, so a web request must never build one')
		;
	}

	/**
	 * Checks that only the outer layer touches PHP's HTML parser.
	 *
	 * The parser and the node types it returns belong to the machinery that
	 * builds a page. Letting a rule of the business or a shared contract name
	 * them would tie that code to one parser and make a different engine, or a
	 * test double, impossible to put in its place.
	 */
	public function testOnlyInfrastructureUsesTheDomExtension(): Rule
	{
		return PHPat::rule()
			->classes(Selector::all())
			->excluding(
				Selector::inNamespace('Webify\Base\Infrastructure'),
				Selector::inNamespace('Webify\Base\Test'),
			)
			->shouldNot()
			->dependOn()
			->classes(Selector::inNamespace('Dom'))
			->because('Only Infrastructure may depend on the DOM parser')
		;
	}

	/**
	 * Checks that the rules of the business never name the template or asset
	 * machinery.
	 *
	 * Pages and files are an outer concern. A domain class that read a template
	 * or an asset path would have to change whenever the delivery layer does,
	 * even though the business rule itself has not changed.
	 */
	public function testDomainDoesNotDependOnTemplateOrAssetInfrastructure(): Rule
	{
		return PHPat::rule()
			->classes(Selector::inNamespace('Webify\Base\Domain'))
			->shouldNot()
			->dependOn()
			->classes(
				Selector::inNamespace('Webify\Base\Infrastructure\Service\Template'),
				Selector::inNamespace('Webify\Base\Infrastructure\Service\Assets'),
				Selector::inNamespace('Webify\Base\Infrastructure\Contract\Template'),
				Selector::inNamespace('Webify\Base\Infrastructure\Contract\Assets'),
				Selector::inNamespace('Webify\Base\Infrastructure\Contract\View'),
			)
			->because('Domain must not depend on template or asset infrastructure')
		;
	}

	/**
	 * Checks that every error raised in `src/Domain` is an ordinary PHP
	 * exception, so that one catch can handle them all.
	 */
	/**
	 * Checks that the rules of the business never name the database library.
	 *
	 * A domain class that knew how a database connection is built could not be
	 * reused with another store, and would pull the library into every place
	 * that uses the rule.
	 */
	public function testDomainDoesNotDependOnTheDatabaseLibrary(): Rule
	{
		return PHPat::rule()
			->classes(Selector::inNamespace('Webify\Base\Domain'))
			->shouldNot()
			->dependOn()
			->classes(
				Selector::inNamespace('Illuminate\Database'),
				Selector::inNamespace('Illuminate\Filesystem'),
			)
			->because('Domain must not depend on database library classes')
		;
	}

	public function testDomainExceptionsExtendException(): Rule
	{
		return PHPat::rule()
			->classes(Selector::inNamespace('Webify\Base\Domain\Exception'))
			->should()
			->extend()
			->classes(Selector::classname(Exception::class))
			->because('All domain exceptions must extend \Exception to ensure consistent error handling')
		;
	}

	/**
	 * Checks that every error raised in `src/Infrastructure` is an ordinary PHP
	 * exception, so that one catch can handle them all.
	 */
	public function testInfrastructureExceptionsExtendException(): Rule
	{
		return PHPat::rule()
			->classes(Selector::inNamespace('Webify\Base\Infrastructure\Exception'))
			->should()
			->extend()
			->classes(Selector::classname(Exception::class))
			->because('All infrastructure exceptions must extend \Exception')
		;
	}
}
