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

namespace Webify\Base\Test\Unit\Infrastructure\Service\Assets;

use PHPUnit\Framework\Attributes\{CoversClass, DataProvider, Test, UsesClass};
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Webify\Base\Infrastructure\Contract\Assets\{
	OwnerRegistryInterface,
	PipelineInterface,
};
use Webify\Base\Infrastructure\Contract\Provider\AssetsInterface;
use Webify\Base\Infrastructure\Exception\{
	AssetNotFoundException,
	InvalidAssetImportsException,
	InvalidAssetNameException,
};
use Webify\Base\Infrastructure\Service\Assets\ImportMap;
use Webify\Base\Infrastructure\ValueObject\Assets\{Name, Owner};

use function file_put_contents;
use function is_dir;
use function mkdir;
use function scandir;
use function uniqid;

/**
 * ImportMapTest tests the functionality of the ImportMap service.
 *
 * @internal
 */
#[CoversClass(ImportMap::class)]
#[UsesClass(Name::class)]
#[UsesClass(Owner::class)]
#[UsesClass(AssetNotFoundException::class)]
#[UsesClass(InvalidAssetImportsException::class)]
#[UsesClass(InvalidAssetNameException::class)]
final class ImportMapTest extends TestCase
{
	/**
	 * Temporary directory holding the owners' source directories.
	 */
	private string $tempDir;

	/**
	 * {@inheritdoc}
	 */
	protected function setUp(): void
	{
		$this->tempDir = sys_get_temp_dir() . '/webify_import_map_test_' . uniqid('', true);

		mkdir($this->tempDir, 0o755, true);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function tearDown(): void
	{
		$this->removeDirectory($this->tempDir);
	}

	/**
	 * Test that an empty string is rendered when no owner declares imports —
	 * neither by having no `assets.php` at all nor by declaring an empty one.
	 */
	#[Test]
	public function testRendersNothingWhenNothingIsDeclared(): void
	{
		$bare  = $this->createProvider('app', $this->createOwnerDirectory(null));
		$empty = $this->createProvider('canvas', $this->createOwnerDirectory('<?php return [];'));

		/** @var MockObject&PipelineInterface $pipeline */
		$pipeline = $this->createMock(PipelineInterface::class);

		$pipeline->expects(self::never())->method('has');
		$pipeline->expects(self::never())->method('url');

		$importMap = $this->createImportMap([$bare, $empty], $pipeline);

		self::assertSame('', $importMap->render());
	}

	/**
	 * Test that a declared import renders with its target resolved through
	 * the pipeline into a full, versioned URL.
	 */
	#[Test]
	public function testDeclaredImportsRenderWithResolvedUrls(): void
	{
		$owner = $this->createProvider(
			'canvas',
			$this->createOwnerDirectory(
				'<?php return ["imports" => ["alpinejs" => "vendor/alpine.esm.js"]];'
			)
		);

		/** @var MockObject&PipelineInterface $pipeline */
		$pipeline = $this->createMock(PipelineInterface::class);

		$pipeline->expects(self::once())
			->method('has')
			->with($owner, 'vendor/alpine.esm.js')
			->willReturn(true)
		;
		$pipeline->expects(self::once())
			->method('url')
			->with($owner, 'vendor/alpine.esm.js')
			->willReturn('http://localhost/assets/deadbeef/vendor/alpine.esm.js?v=1234567890')
		;

		$importMap = $this->createImportMap([$owner], $pipeline);

		self::assertSame(
			'<script type="importmap">{"imports":{"alpinejs":'
			. '"http:\/\/localhost\/assets\/deadbeef\/vendor\/alpine.esm.js?v=1234567890"}}</script>',
			$importMap->render()
		);
	}

	/**
	 * Test that a specifier two owners both declare resolves to the
	 * higher-priority owner's target, while specifiers only the later owner
	 * declares are still included.
	 *
	 * The target always resolves against the owner that declared it, never
	 * against whoever else is on the ladder.
	 */
	#[Test]
	public function testFirstDeclarationWinsAndLaterOnlySpecifiersAreIncluded(): void
	{
		$app = $this->createProvider(
			'app',
			$this->createOwnerDirectory(
				'<?php return ["imports" => ["a" => "a1.js", "shared" => "app.js"]];'
			)
		);
		$canvas = $this->createProvider(
			'canvas',
			$this->createOwnerDirectory(
				'<?php return ["imports" => ["shared" => "theme.js", "b" => "theme-b.js"]];'
			)
		);

		$resolved = [];
		$pipeline = self::createStub(PipelineInterface::class);

		$pipeline->method('has')->willReturn(true);
		$pipeline->method('url')->willReturnCallback(
			static function (AssetsInterface $provider, string $target) use (&$resolved): string {
				$resolved[] = [$provider->getId(), $target];

				return 'http://localhost/assets/' . $provider->getId() . '/' . $target;
			}
		);

		$importMap = $this->createImportMap([$app, $canvas], $pipeline);

		// Sorted keys: a, b, shared. `shared` kept the app's target — the
		// first declaration wins — and `theme.js` was never resolved.
		self::assertSame(
			'<script type="importmap">{"imports":{'
			. '"a":"http:\/\/localhost\/assets\/app\/a1.js",'
			. '"b":"http:\/\/localhost\/assets\/canvas\/theme-b.js",'
			. '"shared":"http:\/\/localhost\/assets\/app\/app.js"'
			. '}}</script>',
			$importMap->render()
		);
		self::assertSame(
			[
				['app', 'a1.js'],
				['app', 'app.js'],
				['canvas', 'theme-b.js'],
			],
			$resolved
		);
	}

	/**
	 * Test that a specifier carrying script-breaking characters is escaped
	 * out of the output, so a declaration can never end the import-map script
	 * element early.
	 */
	#[Test]
	public function testEscapingKeepsScriptBreakingCharactersOutOfTheOutput(): void
	{
		$owner = $this->createProvider(
			'app',
			$this->createOwnerDirectory(
				'<?php return ["imports" => [
									"</script><script>alert(1)</script>" => "x.js", "a&b" => "y.js"]
								];'
			)
		);

		$pipeline = self::createStub(PipelineInterface::class);

		$pipeline->method('has')->willReturn(true);
		$pipeline->method('url')->willReturnCallback(
			static fn (
				AssetsInterface $provider,
				string $target
			): string => 'http://localhost/assets/app/' . $target
		);

		$importMap = $this->createImportMap([$owner], $pipeline);
		$rendered  = $importMap->render();

		self::assertStringNotContainsString('<script>alert', $rendered);
		self::assertStringContainsString('\u003Cscript\u003Ealert(1)\u003C\/script\u003E', $rendered);
		self::assertStringContainsString('a\u0026b', $rendered);
	}

	/**
	 * Test that a file not holding the documented shape is refused with the
	 * file-level shape error, whichever part of the shape is wrong.
	 */
	#[Test]
	#[DataProvider('malformedFileProvider')]
	public function testMalformedFilesAreRefused(string $contents): void
	{
		$owner = $this->createProvider('app', $this->createOwnerDirectory($contents));

		/** @var MockObject&PipelineInterface $pipeline */
		$pipeline = $this->createMock(PipelineInterface::class);

		$pipeline->expects(self::never())->method('has');
		$pipeline->expects(self::never())->method('url');

		$importMap = $this->createImportMap([$owner], $pipeline);

		try {
			$importMap->render();
			self::fail('Expected the malformed imports file to be refused.');
		} catch (InvalidAssetImportsException $exception) {
			self::assertSame('invalid_shape', $exception->translation->key);
		}
	}

	/**
	 * Malformed `assets.php` contents, each missing a different part of the
	 * documented shape.
	 *
	 * @return array<string, array{string}>
	 */
	public static function malformedFileProvider(): array
	{
		return [
			'not an array'          => ['<?php return "nope";'],
			'imports not an array'  => ['<?php return ["imports" => "nope"];'],
			'integer specifier'     => ['<?php return ["imports" => [0 => "x.js"]];'],
			'empty specifier'       => ['<?php return ["imports" => ["" => "x.js"]];'],
			'non-string target'     => ['<?php return ["imports" => ["a" => 42]];'],
			'empty target'          => ['<?php return ["imports" => ["a" => ""]];'],
			'pinned target'         => ['<?php return ["imports" => ["a" => "other:x.js"]];'],
			'escaping target'       => ['<?php return ["imports" => ["a" => "../x.js"]];'],
			'slash-only target'     => ['<?php return ["imports" => ["a" => "/"]];'],
		];
	}

	/**
	 * Test that a declaration that cannot be JSON-encoded fails with the
	 * encoding error naming the file, not a broken map in the page.
	 */
	#[Test]
	public function testNonUtf8TargetFailsEncoding(): void
	{
		$owner = $this->createProvider(
			'app',
			$this->createOwnerDirectory('<?php return ["imports" => ["bad" => "\xFF.js"]];')
		);

		/** @var MockObject&PipelineInterface $pipeline */
		$pipeline = $this->createMock(PipelineInterface::class);

		$pipeline->expects(self::never())->method('has');
		$pipeline->expects(self::never())->method('url');

		$importMap = $this->createImportMap([$owner], $pipeline);

		try {
			$importMap->render();
			self::fail('Expected the non-UTF-8 declaration to be refused.');
		} catch (InvalidAssetImportsException $exception) {
			self::assertSame('encoding_failed', $exception->translation->key);
		}
	}

	/**
	 * Test that a declared target that was never published fails loudly with
	 * the owner and the target named, instead of shipping a broken specifier.
	 */
	#[Test]
	public function testDeclaredButUnpublishedTargetThrows(): void
	{
		$owner = $this->createProvider(
			'canvas',
			$this->createOwnerDirectory(
				'<?php return ["imports" => ["alpinejs" => "vendor/alpine.esm.js"]];'
			)
		);

		/** @var MockObject&PipelineInterface $pipeline */
		$pipeline = $this->createMock(PipelineInterface::class);

		$pipeline->expects(self::once())
			->method('has')
			->with($owner, 'vendor/alpine.esm.js')
			->willReturn(false)
		;
		$pipeline->expects(self::never())->method('url');

		$importMap = $this->createImportMap([$owner], $pipeline);

		try {
			$importMap->render();
			self::fail('Expected the unpublished target to be refused.');
		} catch (AssetNotFoundException $exception) {
			self::assertSame('not_found_in_owner', $exception->translation->key);
			self::assertStringContainsString('vendor/alpine.esm.js', $exception->getMessage());
			self::assertStringContainsString('owner "canvas"', $exception->getMessage());
		}
	}

	/**
	 * Test that the map is built once: a second render re-queries nothing.
	 */
	#[Test]
	public function testRenderingIsMemoized(): void
	{
		$owner = $this->createProvider(
			'canvas',
			$this->createOwnerDirectory(
				'<?php return ["imports" => ["alpinejs" => "vendor/alpine.esm.js"]];'
			)
		);

		/** @var MockObject&OwnerRegistryInterface $owners */
		$owners = $this->createMock(OwnerRegistryInterface::class);

		$owners->expects(self::once())
			->method('ladder')
			->willReturn([$owner])
		;

		/** @var MockObject&PipelineInterface $pipeline */
		$pipeline = $this->createMock(PipelineInterface::class);

		$pipeline->expects(self::once())
			->method('has')
			->with($owner, 'vendor/alpine.esm.js')
			->willReturn(true)
		;
		$pipeline->expects(self::once())
			->method('url')
			->with($owner, 'vendor/alpine.esm.js')
			->willReturn('http://localhost/assets/deadbeef/vendor/alpine.esm.js?v=1234567890')
		;

		$importMap = new ImportMap($owners, $pipeline);
		$first     = $importMap->render();

		self::assertSame($first, $importMap->render());
	}

	/**
	 * The import map under test, over a ladder of stub owners and the given
	 * pipeline.
	 *
	 * @param list<AssetsInterface> $ladder
	 */
	private function createImportMap(array $ladder, PipelineInterface $pipeline): ImportMap
	{
		$owners = self::createStub(OwnerRegistryInterface::class);

		$owners->method('ladder')->willReturn($ladder);

		return new ImportMap($owners, $pipeline);
	}

	/**
	 * An owner-directory fixture, optionally carrying an `assets.php`.
	 */
	private function createOwnerDirectory(?string $assetsPhpContents): string
	{
		$directory = $this->tempDir . '/owner_' . uniqid('', true);

		mkdir($directory, 0o755, true);

		if (null !== $assetsPhpContents) {
			file_put_contents($directory . '/assets.php', $assetsPhpContents);
		}

		return $directory;
	}

	/**
	 * An assets-provider stub with the given id and source directory.
	 */
	private function createProvider(string $id, string $directory): AssetsInterface
	{
		$provider = self::createStub(AssetsInterface::class);

		$provider->method('getId')->willReturn($id);
		$provider->method('getDirectory')->willReturn($directory);

		return $provider;
	}

	/**
	 * Recursively removes a directory and its contents.
	 */
	private function removeDirectory(string $directory): void
	{
		if (!is_dir($directory)) {
			return;
		}

		$items = scandir($directory);

		if (false === $items) {
			return;
		}

		foreach ($items as $item) {
			if ('.' === $item || '..' === $item) {
				continue;
			}

			$path = $directory . '/' . $item;

			if (is_dir($path)) {
				$this->removeDirectory($path);
			} else {
				unlink($path);
			}
		}

		rmdir($directory);
	}
}
