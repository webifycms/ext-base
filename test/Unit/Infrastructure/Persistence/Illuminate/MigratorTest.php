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

namespace Webify\Base\Test\Unit\Infrastructure\Persistence\Illuminate;

use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Database\Migrations\MigrationRepositoryInterface;
use Illuminate\Filesystem\Filesystem as IlluminateFilesystem;
use LogicException;
use PHPUnit\Framework\Attributes\{CoversClass, Test};
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use Symfony\Component\Filesystem\Filesystem;
use Webify\Base\Infrastructure\Persistence\Illuminate\{ConnectionRegistryInterface, Migration, Migrator};

use function sprintf;
use function uniqid;

/**
 * @internal
 */
#[CoversClass(Migrator::class)]
final class MigratorTest extends TestCase
{
	/**
	 * Temporary folder holding a migration file for the test.
	 */
	private string $root;

	/**
	 * {@inheritdoc}
	 */
	protected function setUp(): void
	{
		$this->root = sys_get_temp_dir() . '/webify_migrator_' . uniqid('', true);
		mkdir($this->root, 0o755, true);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function tearDown(): void
	{
		new Filesystem()->remove($this->root);
	}

	/**
	 * Migrations loaded from a file receive the registry before they run.
	 */
	#[Test]
	public function testResolvedMigrationReceivesTheConnectionRegistry(): void
	{
		$file = $this->root . '/2026_01_01_000000_create_test_table.php';
		file_put_contents($file, sprintf(
			"<?php return new \\%s();\n",
			MigrationForMigrator::class,
		));

		$registry = self::createStub(ConnectionRegistryInterface::class);
		$migrator = new Migrator(
			self::createStub(MigrationRepositoryInterface::class),
			self::createStub(ConnectionResolverInterface::class),
			new IlluminateFilesystem(),
		);
		$migrator->setConnectionRegistry($registry);

		$method    = new ReflectionMethod(Migrator::class, 'resolvePath');
		$migration = $method->invoke($migrator, $file);

		self::assertInstanceOf(MigrationForMigrator::class, $migration);
		self::assertTrue($migration->hasRegistry());
	}

	/**
	 * A migration without an injected registry cannot reach any connection.
	 */
	#[Test]
	public function testMigrationWithoutRegistryRejectsConnectionAccess(): void
	{
		$migration = new MigrationForMigrator();

		self::assertFalse($migration->hasRegistry());
	}
}

/**
 * Exposes whether the migration received its connection registry.
 */
final class MigrationForMigrator extends Migration
{
	public function up(): void {}

	public function down(): void {}

	public function hasRegistry(): bool
	{
		try {
			$this->connections();

			return true;
		} catch (LogicException) {
			return false;
		}
	}
}
