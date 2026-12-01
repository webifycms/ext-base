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

namespace Webify\Base\Test\Unit\Infrastructure\Theme;

use PHPUnit\Framework\Attributes\{CoversClass, CoversMethod, Test, UsesClass};
use PHPUnit\Framework\TestCase;
use Webify\Base\Infrastructure\Exception\{InvalidThemeLayoutException, ThemeException};
use Webify\Base\Infrastructure\Theme\ThemeManifestValidator;

use function array_diff;
use function file_put_contents;
use function is_dir;
use function mkdir;
use function rmdir;
use function scandir;
use function sys_get_temp_dir;
use function uniqid;
use function unlink;

/**
 * ThemeManifestValidatorTest tests the functionality of the ThemeManifestValidator class.
 *
 * @internal
 */
#[CoversClass(ThemeManifestValidator::class)]
#[CoversMethod(ThemeManifestValidator::class, 'validate')]
#[UsesClass(ThemeException::class)]
#[UsesClass(InvalidThemeLayoutException::class)]
final class ThemeManifestValidatorTest extends TestCase
{
	/**
	 * Temporary theme root.
	 */
	private string $root;

	/**
	 * {@inheritdoc}
	 */
	protected function setUp(): void
	{
		$this->root = sys_get_temp_dir() . '/webify_theme_validator_' . uniqid('', true);

		mkdir($this->root . '/templates/layouts', 0o755, true);

		$this->writeLayout('default.html', '<main data-webify-region="content"></main>');
		$this->writeLayout(
			'admin.html',
			'<title data-webify-region="document-head"></title>'
			. '<main data-webify-region="content"></main>'
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function tearDown(): void
	{
		$this->removeDirectory($this->root);
	}

	/**
	 * Test that a manifest with an id and name validates.
	 */
	#[Test]
	public function testValidateAcceptsValidManifest(): void
	{
		$data = ['id' => 'mytheme', 'name' => 'My Theme'];

		self::assertSame($data, $this->validator()->validate($data, '/path/to/theme.json', $this->root));
	}

	/**
	 * Test that layouts validate when every entry is complete.
	 */
	#[Test]
	public function testValidateAcceptsLayouts(): void
	{
		$data = $this->manifest([
			'layouts' => [
				[
					'identifier' => 'default',
					'label'      => 'Default',
					'file'       => 'layouts/default.html',
					'regions'    => ['content'],
					'default'    => true,
				],
				[
					'identifier'    => 'admin',
					'file'          => 'layouts/admin.html',
					'regions'       => ['content'],
					'templateTypes' => ['dashboard'],
				],
			],
		]);

		self::assertSame($data, $this->validator()->validate($data, '/path/to/theme.json', $this->root));
	}

	/**
	 * Test that a manifest without an id is invalid.
	 */
	#[Test]
	public function testValidateThrowsWhenIdMissing(): void
	{
		$this->expectException(ThemeException::class);
		$this->expectExceptionMessageIsOrContains('Invalid manifest data from');

		$this->validator()->validate(['name' => 'My Theme'], '/path/to/theme.json', $this->root);
	}

	/**
	 * Test that a manifest with an empty id is invalid.
	 */
	#[Test]
	public function testValidateThrowsWhenIdEmpty(): void
	{
		$this->expectException(ThemeException::class);
		$this->expectExceptionMessageIsOrContains('Invalid manifest data from');

		$this->validator()->validate(['id' => '', 'name' => 'My Theme'], '/path/to/theme.json', $this->root);
	}

	/**
	 * Test that a manifest with a non-string id is invalid.
	 */
	#[Test]
	public function testValidateThrowsWhenIdNotString(): void
	{
		$this->expectException(ThemeException::class);
		$this->expectExceptionMessageIsOrContains('Invalid manifest data from');

		$this->validator()->validate(['id' => 42, 'name' => 'My Theme'], '/path/to/theme.json', $this->root);
	}

	/**
	 * Test that a manifest without a name is invalid.
	 */
	#[Test]
	public function testValidateThrowsWhenNameMissing(): void
	{
		$this->expectException(ThemeException::class);
		$this->expectExceptionMessageIsOrContains('Invalid manifest data from');

		$this->validator()->validate(['id' => 'mytheme'], '/path/to/theme.json', $this->root);
	}

	/**
	 * Test that a manifest with an empty name is invalid.
	 */
	#[Test]
	public function testValidateThrowsWhenNameEmpty(): void
	{
		$this->expectException(ThemeException::class);
		$this->expectExceptionMessageIsOrContains('Invalid manifest data from');

		$this->validator()->validate(['id' => 'mytheme', 'name' => ''], '/path/to/theme.json', $this->root);
	}

	/**
	 * Test that a manifest with a non-string name is invalid.
	 */
	#[Test]
	public function testValidateThrowsWhenNameNotString(): void
	{
		$this->expectException(ThemeException::class);
		$this->expectExceptionMessageIsOrContains('Invalid manifest data from');

		$this->validator()->validate(['id' => 'mytheme', 'name' => false], '/path/to/theme.json', $this->root);
	}

	/**
	 * Test that `layouts` that is not a list is refused.
	 */
	#[Test]
	public function testValidateThrowsWhenLayoutsIsNotAList(): void
	{
		$this->expectException(InvalidThemeLayoutException::class);

		$this->validator()->validate($this->manifest(['layouts' => ['one' => []]]), '/path/to/theme.json', $this->root);
	}

	/**
	 * Test that a layout entry that is not an object is refused.
	 */
	#[Test]
	public function testValidateThrowsWhenLayoutEntryIsNotAnObject(): void
	{
		$this->expectException(InvalidThemeLayoutException::class);

		$this->validator()->validate(
			$this->manifest(['layouts' => ['not an object']]),
			'/path/to/theme.json',
			$this->root
		);
	}

	/**
	 * Test that an entry without an identifier is refused.
	 */
	#[Test]
	public function testValidateThrowsWhenIdentifierMissing(): void
	{
		$this->expectException(InvalidThemeLayoutException::class);

		$this->validator()->validate($this->manifest(['layouts' => [
			['file' => 'layouts/default.html', 'regions' => ['content'], 'default' => true],
		]]), '/path/to/theme.json', $this->root);
	}

	/**
	 * Test that an identifier that is not a slug is refused.
	 */
	#[Test]
	public function testValidateThrowsWhenIdentifierIsNotASlug(): void
	{
		$this->expectException(InvalidThemeLayoutException::class);

		$this->validator()->validate($this->manifest(['layouts' => [
			[
				'identifier' => 'Not A Slug',
				'file'       => 'layouts/default.html',
				'regions'    => ['content'],
				'default'    => true,
			],
		]]), '/path/to/theme.json', $this->root);
	}

	/**
	 * Test that two entries with the same identifier are refused.
	 */
	#[Test]
	public function testValidateThrowsOnDuplicateIdentifier(): void
	{
		$this->expectException(InvalidThemeLayoutException::class);
		$this->expectExceptionMessageIsOrContains('declared more than once');

		$this->validator()->validate($this->manifest(['layouts' => [
			['identifier' => 'default', 'file' => 'layouts/default.html', 'regions' => ['content'], 'default' => true],
			['identifier' => 'default', 'file' => 'layouts/admin.html', 'regions' => ['content']],
		]]), '/path/to/theme.json', $this->root);
	}

	/**
	 * Test that a missing layout file is refused.
	 */
	#[Test]
	public function testValidateThrowsWhenLayoutFileIsMissing(): void
	{
		$this->expectException(InvalidThemeLayoutException::class);

		$this->validator()->validate($this->manifest(['layouts' => [
			['identifier' => 'default', 'file' => 'layouts/nope.html', 'regions' => ['content'], 'default' => true],
		]]), '/path/to/theme.json', $this->root);
	}

	/**
	 * Test that a layout file outside the templates folder is refused.
	 */
	#[Test]
	public function testValidateThrowsWhenLayoutFileEscapesTemplates(): void
	{
		$this->expectException(InvalidThemeLayoutException::class);

		$this->validator()->validate($this->manifest(['layouts' => [
			['identifier' => 'default', 'file' => '../theme.json', 'regions' => ['content'], 'default' => true],
		]]), '/path/to/theme.json', $this->root);
	}

	/**
	 * Test that a layout file with another suffix is refused.
	 */
	#[Test]
	public function testValidateThrowsWhenLayoutFileIsNotHtml(): void
	{
		$this->expectException(InvalidThemeLayoutException::class);

		$this->validator()->validate($this->manifest(['layouts' => [
			['identifier' => 'default', 'file' => 'layouts/default.php', 'regions' => ['content'], 'default' => true],
		]]), '/path/to/theme.json', $this->root);
	}

	/**
	 * Test that an entry without regions is refused.
	 */
	#[Test]
	public function testValidateThrowsWhenRegionsAreMissing(): void
	{
		$this->expectException(InvalidThemeLayoutException::class);

		$this->validator()->validate($this->manifest(['layouts' => [
			['identifier' => 'default', 'file' => 'layouts/default.html', 'default' => true],
		]]), '/path/to/theme.json', $this->root);
	}

	/**
	 * Test that an empty regions list is refused.
	 */
	#[Test]
	public function testValidateThrowsWhenRegionsAreEmpty(): void
	{
		$this->expectException(InvalidThemeLayoutException::class);

		$this->validator()->validate($this->manifest(['layouts' => [
			['identifier' => 'default', 'file' => 'layouts/default.html', 'regions' => [], 'default' => true],
		]]), '/path/to/theme.json', $this->root);
	}

	/**
	 * Test that a region name that is not text is refused.
	 */
	#[Test]
	public function testValidateThrowsWhenRegionIsNotText(): void
	{
		$this->expectException(InvalidThemeLayoutException::class);

		$this->validator()->validate($this->manifest(['layouts' => [
			[
				'identifier' => 'default',
				'file'       => 'layouts/default.html',
				'regions'    => ['content', 42],
				'default'    => true,
			],
		]]), '/path/to/theme.json', $this->root);
	}

	/**
	 * Test that a malformed `templateTypes` list is refused.
	 */
	#[Test]
	public function testValidateThrowsWhenTemplateTypesAreNotAList(): void
	{
		$this->expectException(InvalidThemeLayoutException::class);

		$this->validator()->validate($this->manifest(['layouts' => [
			[
				'identifier'    => 'default',
				'file'          => 'layouts/default.html',
				'regions'       => ['content'],
				'templateTypes' => 'dashboard',
				'default'       => true,
			],
		]]), '/path/to/theme.json', $this->root);
	}

	/**
	 * Test that a layout may name the values its shared markup needs.
	 */
	#[Test]
	public function testValidateAcceptsRequiredDataPaths(): void
	{
		$data = $this->manifest(['layouts' => [
			[
				'identifier'   => 'default',
				'file'         => 'layouts/default.html',
				'regions'      => ['content'],
				'requiredData' => ['year', 'site.name'],
				'default'      => true,
			],
		]]);

		self::assertSame($data, $this->validator()->validate($data, '/path/to/theme.json', $this->root));
	}

	/**
	 * Test that `requiredData` must be a list, because the guard reads it as
	 * plain paths rather than guessing which keys matter.
	 */
	#[Test]
	public function testValidateThrowsWhenRequiredDataIsNotAList(): void
	{
		$this->expectException(InvalidThemeLayoutException::class);
		$this->expectExceptionMessageIsOrContains('must be a list of paths');

		$this->validator()->validate($this->manifest(['layouts' => [
			[
				'identifier'   => 'default',
				'file'         => 'layouts/default.html',
				'regions'      => ['content'],
				'requiredData' => ['year' => true],
				'default'      => true,
			],
		]]), '/path/to/theme.json', $this->root);
	}

	/**
	 * Test that every required data path is text.
	 */
	#[Test]
	public function testValidateThrowsWhenARequiredDataPathIsNotText(): void
	{
		$this->expectException(InvalidThemeLayoutException::class);
		$this->expectExceptionMessageIsOrContains('not text');

		$this->validator()->validate($this->manifest(['layouts' => [
			[
				'identifier'   => 'default',
				'file'         => 'layouts/default.html',
				'regions'      => ['content'],
				'requiredData' => [42],
				'default'      => true,
			],
		]]), '/path/to/theme.json', $this->root);
	}

	/**
	 * Test that a required path follows the same grammar as a binding path, so
	 * the render-time guard can read it without a second parser.
	 */
	#[Test]
	public function testValidateThrowsWhenARequiredDataPathIsMalformed(): void
	{
		$this->expectException(InvalidThemeLayoutException::class);
		$this->expectExceptionMessageIsOrContains('not a valid data path');

		$this->validator()->validate($this->manifest(['layouts' => [
			[
				'identifier'   => 'default',
				'file'         => 'layouts/default.html',
				'regions'      => ['content'],
				'requiredData' => ['site[year]'],
				'default'      => true,
			],
		]]), '/path/to/theme.json', $this->root);
	}

	/**
	 * Test that a repeated required path is refused rather than reported twice.
	 */
	#[Test]
	public function testValidateThrowsWhenARequiredDataPathIsRepeated(): void
	{
		$this->expectException(InvalidThemeLayoutException::class);
		$this->expectExceptionMessageIsOrContains('twice');

		$this->validator()->validate($this->manifest(['layouts' => [
			[
				'identifier'   => 'default',
				'file'         => 'layouts/default.html',
				'regions'      => ['content'],
				'requiredData' => ['year', 'year'],
				'default'      => true,
			],
		]]), '/path/to/theme.json', $this->root);
	}

	/**
	 * Test that a `default` flag that is not a boolean is refused.
	 */
	#[Test]
	public function testValidateThrowsWhenDefaultIsNotBoolean(): void
	{
		$this->expectException(InvalidThemeLayoutException::class);

		$this->validator()->validate($this->manifest(['layouts' => [
			['identifier' => 'default', 'file' => 'layouts/default.html', 'regions' => ['content'], 'default' => 'yes'],
		]]), '/path/to/theme.json', $this->root);
	}

	/**
	 * Test that a layouts list without a default is refused.
	 */
	#[Test]
	public function testValidateThrowsWhenNoLayoutIsDefault(): void
	{
		$this->expectException(InvalidThemeLayoutException::class);
		$this->expectExceptionMessageIsOrContains('exactly one layout must be the default');

		$this->validator()->validate($this->manifest(['layouts' => [
			['identifier' => 'default', 'file' => 'layouts/default.html', 'regions' => ['content']],
		]]), '/path/to/theme.json', $this->root);
	}

	/**
	 * Test that two defaults are refused.
	 */
	#[Test]
	public function testValidateThrowsWhenTwoLayoutsAreDefault(): void
	{
		$this->expectException(InvalidThemeLayoutException::class);
		$this->expectExceptionMessageIsOrContains('exactly one layout must be the default');

		$this->validator()->validate($this->manifest(['layouts' => [
			['identifier' => 'default', 'file' => 'layouts/default.html', 'regions' => ['content'], 'default' => true],
			['identifier' => 'admin', 'file' => 'layouts/admin.html', 'regions' => ['content'], 'default' => true],
		]]), '/path/to/theme.json', $this->root);
	}

	/**
	 * Test that a region marked in the layout file but not declared in the
	 * manifest is refused.
	 */
	#[Test]
	public function testValidateThrowsWhenTheFileMarksAnUndeclaredRegion(): void
	{
		$this->writeLayout(
			'extra.html',
			'<main data-webify-region="content"></main>'
			. '<aside data-webify-region="aside"></aside>'
		);

		$this->expectException(InvalidThemeLayoutException::class);
		$this->expectExceptionMessageIsOrContains('aside');

		$this->validator()->validate($this->manifest(['layouts' => [
			['identifier' => 'extra', 'file' => 'layouts/extra.html', 'regions' => ['content'], 'default' => true],
		]]), '/path/to/theme.json', $this->root);
	}

	/**
	 * Test that a region declared in the manifest but missing from the file is
	 * refused, because a page would fill a hole that does not exist.
	 */
	#[Test]
	public function testValidateThrowsWhenTheFileDoesNotMarkADeclaredRegion(): void
	{
		$this->expectException(InvalidThemeLayoutException::class);
		$this->expectExceptionMessageIsOrContains('aside');

		$this->validator()->validate($this->manifest(['layouts' => [
			[
				'identifier' => 'extra',
				'file'       => 'layouts/default.html',
				'regions'    => ['content', 'aside'],
				'default'    => true,
			],
		]]), '/path/to/theme.json', $this->root);
	}

	/**
	 * Test that the reserved head region needs no declaration.
	 */
	#[Test]
	public function testValidateAcceptsTheReservedHeadRegion(): void
	{
		$data = $this->manifest(['layouts' => [
			['identifier' => 'admin', 'file' => 'layouts/admin.html', 'regions' => ['content'], 'default' => true],
		]]);

		self::assertSame($data, $this->validator()->validate($data, '/path/to/theme.json', $this->root));
	}

	/**
	 * A manifest with the required identity fields.
	 *
	 * @param array<string, mixed> $extra
	 *
	 * @return array<string, mixed>
	 */
	private function manifest(array $extra = []): array
	{
		return ['id' => 'mytheme', 'name' => 'My Theme'] + $extra;
	}

	/**
	 * Writes a layout file under the theme's templates folder.
	 */
	private function writeLayout(string $file, string $contents): void
	{
		file_put_contents($this->root . '/templates/layouts/' . $file, $contents);
	}

	/**
	 * Creates a theme manifest validator instance.
	 */
	private function validator(): ThemeManifestValidator
	{
		return new ThemeManifestValidator();
	}

	/**
	 * Recursively remove a directory and its contents.
	 */
	private function removeDirectory(string $path): void
	{
		if (!is_dir($path)) {
			return;
		}

		$scandir = scandir($path);
		$items   = array_diff(false === $scandir ? [] : $scandir, ['.', '..']);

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
