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

namespace Webify\Base\Test\Unit\Infrastructure\Presentation\Console\Command;

use PHPUnit\Framework\Attributes\{CoversClass, Test};
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\BufferedOutput;
use Webify\Base\Infrastructure\Presentation\Console\Command\ValidateTheme;
use Webify\Base\Infrastructure\Service\Config;
use Webify\Base\Infrastructure\Theme\ThemeFactory;

use function array_diff;
use function file_put_contents;
use function is_dir;
use function json_encode;
use function mkdir;
use function rmdir;
use function scandir;
use function sys_get_temp_dir;
use function uniqid;
use function unlink;

/**
 * Proves the validation command reports both a usable theme and the problems
 * the kernel finds, with an exit code a script can trust.
 *
 * @internal
 */
#[CoversClass(ValidateTheme::class)]
final class ValidateThemeCommandTest extends TestCase
{
	/**
	 * Temporary site holding one theme.
	 */
	private string $root;

	/**
	 * {@inheritdoc}
	 */
	protected function setUp(): void
	{
		$this->root = sys_get_temp_dir() . '/webify_theme_command_' . uniqid('', true);

		mkdir($this->root . '/themes/fixture/templates/layouts', 0o755, true);

		$this->writeManifest(['content']);
		$this->writeLayout('<main data-webify-region="content"></main>');
	}

	/**
	 * {@inheritdoc}
	 */
	protected function tearDown(): void
	{
		$this->removeDirectory($this->root);
	}

	/**
	 * Test that a theme id finds the manifest and reports the theme that was
	 * checked, not just a bare success message.
	 */
	#[Test]
	public function testValidThemeIdIsReported(): void
	{
		$output = new BufferedOutput();

		$status = $this->command()('fixture', $output);

		$text = $output->fetch();

		self::assertSame(Command::SUCCESS, $status);
		self::assertStringContainsString('Fixture', $text);
		self::assertStringContainsString('Checked 1 layout(s).', $text);
	}

	/**
	 * Test that a directory can be validated without being installed under the
	 * site's themes folder.
	 */
	#[Test]
	public function testValidThemeDirectoryIsReported(): void
	{
		$output = new BufferedOutput();

		$status = $this->command()($this->root . '/themes/fixture', $output);

		self::assertSame(Command::SUCCESS, $status);
		self::assertStringContainsString('Fixture', $output->fetch());
	}

	/**
	 * Test that a manifest missing its name fails the command instead of
	 * printing a success message about a theme the kernel refused to build.
	 */
	#[Test]
	public function testInvalidManifestFailsTheCommand(): void
	{
		$this->writeManifest(['content'], false);
		$output = new BufferedOutput();

		$status = $this->command()('fixture', $output);

		self::assertSame(Command::FAILURE, $status);
		self::assertStringContainsString('Invalid manifest data', $output->fetch());
	}

	/**
	 * Test that a region marked in only one place fails validation here, before
	 * a page can silently lose the content it sends there.
	 */
	#[Test]
	public function testRegionMismatchFailsTheCommand(): void
	{
		$this->writeManifest(['content', 'aside']);
		$output = new BufferedOutput();

		$status = $this->command()('fixture', $output);

		self::assertSame(Command::FAILURE, $status);
		self::assertStringContainsString('aside', $output->fetch());
	}

	/**
	 * The command using a factory rooted at the temporary site.
	 */
	private function command(): ValidateTheme
	{
		return new ValidateTheme(new ThemeFactory(new Config(['basePath' => $this->root])));
	}

	/**
	 * Writes the fixture's manifest.
	 *
	 * @param list<string> $regions
	 */
	private function writeManifest(array $regions, bool $withName = true): void
	{
		$manifest = [
			'id'      => 'fixture',
			'layouts' => [[
				'identifier' => 'default',
				'label'      => 'Default',
				'file'       => 'layouts/default.html',
				'regions'    => $regions,
				'default'    => true,
			]],
		];

		if ($withName) {
			$manifest = ['id' => 'fixture', 'name' => 'Fixture'] + $manifest;
		}

		file_put_contents(
			$this->root . '/themes/fixture/theme.json',
			json_encode($manifest, \JSON_THROW_ON_ERROR)
		);
	}

	/**
	 * Writes the fixture's layout file.
	 */
	private function writeLayout(string $body): void
	{
		file_put_contents(
			$this->root . '/themes/fixture/templates/layouts/default.html',
			'<!DOCTYPE html><html><head><title>Fixture</title></head><body>' . $body . '</body></html>'
		);
	}

	/**
	 * Recursively removes the temporary site.
	 */
	private function removeDirectory(string $path): void
	{
		if (!is_dir($path)) {
			return;
		}

		$items = array_diff((array) scandir($path), ['.', '..']);

		foreach ($items as $item) {
			$itemPath = $path . '/' . $item;

			if (is_dir($itemPath)) {
				$this->removeDirectory($itemPath);
			} else {
				unlink($itemPath);
			}
		}

		rmdir($path);
	}
}
