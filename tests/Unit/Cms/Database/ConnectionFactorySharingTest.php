<?php

namespace Tests\Unit\Cms\Database;

use Neuron\Cms\Database\ConnectionFactory;
use Neuron\Data\Settings\SettingManager;
use Neuron\Data\Settings\Source\Memory;
use PHPUnit\Framework\TestCase;

/**
 * createFromSettings() hands every caller the same connection, so a request
 * holds one however many repositories it builds.
 */
class ConnectionFactorySharingTest extends TestCase
{
	private array $files = [];

	protected function setUp(): void
	{
		ConnectionFactory::reset();
	}

	protected function tearDown(): void
	{
		ConnectionFactory::reset();

		foreach( $this->files as $file )
		{
			@unlink( $file );
		}
	}

	private function settings( string $name ): SettingManager
	{
		$source = new Memory();
		$source->set( 'database', 'adapter', 'sqlite' );
		$source->set( 'database', 'name', $name );

		return new SettingManager( $source );
	}

	private function file(): string
	{
		return $this->files[] = tempnam( sys_get_temp_dir(), 'cms_shared_' );
	}

	public function testTheSameSettingsGetTheSameConnection(): void
	{
		$name = $this->file();

		$this->assertSame(
			ConnectionFactory::createFromSettings( $this->settings( $name ) ),
			ConnectionFactory::createFromSettings( $this->settings( $name ) )
		);
	}

	public function testAnotherDatabaseGetsAnotherConnection(): void
	{
		$this->assertNotSame(
			ConnectionFactory::createFromSettings( $this->settings( $this->file() ) ),
			ConnectionFactory::createFromSettings( $this->settings( $this->file() ) )
		);
	}

	public function testAnInMemoryDatabaseIsNeverShared(): void
	{
		$first = ConnectionFactory::createFromSettings( $this->settings( ':memory:' ) );
		$first->exec( 'CREATE TABLE only_here ( id INTEGER )' );
		$second = ConnectionFactory::createFromSettings( $this->settings( ':memory:' ) );

		$this->assertNotSame( $first, $second );
		$this->assertSame( [], $second->query( "SELECT name FROM sqlite_master WHERE name = 'only_here'" )->fetchAll() );
	}

	public function testResetOpensANewConnectionNextTime(): void
	{
		$name  = $this->file();
		$first = ConnectionFactory::createFromSettings( $this->settings( $name ) );

		ConnectionFactory::reset();

		$this->assertNotSame( $first, ConnectionFactory::createFromSettings( $this->settings( $name ) ) );
	}

	public function testCreateFromConfigAlwaysOpensAConnectionOfItsOwn(): void
	{
		$name = $this->file();

		$this->assertNotSame(
			ConnectionFactory::createFromSettings( $this->settings( $name ) ),
			ConnectionFactory::createFromConfig( [ 'adapter' => 'sqlite', 'name' => $name ] )
		);
	}

	public function testAnUnusedConnectionIsCheckedAndKeptWhenItStillWorks(): void
	{
		$name  = $this->file();
		$first = ConnectionFactory::createFromSettings( $this->settings( $name ) );

		// As if it was last used a minute ago.
		$shared = new \ReflectionProperty( ConnectionFactory::class, '_shared' );
		$shared->setValue( null, array_map( static fn( array $s ): array => [ 'pdo' => $s['pdo'], 'used' => time() - 60 ], $shared->getValue() ) );

		$this->assertSame( $first, ConnectionFactory::createFromSettings( $this->settings( $name ) ) );
	}
}
