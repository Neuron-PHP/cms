<?php

namespace Neuron\Cms\Database;

use Neuron\Data\Database\ConnectionFactory as DataConnectionFactory;
use Neuron\Data\Settings\SettingManager;
use PDO;
use Exception;

/**
 * Factory for creating PDO database connections.
 *
 * Thin CMS-facing wrapper over {@see \Neuron\Data\Database\ConnectionFactory},
 * which owns URL parsing, DSN construction and per-adapter initialisation so
 * that the CMS, the job queue and any other component build connections
 * identically. This class remains for backwards compatibility and for the
 * settings-aware entry point.
 *
 * @package Neuron\Cms\Database
 */
class ConnectionFactory
{
	/** Seconds a shared connection may sit unused before it is checked. */
	private const CHECK_AFTER = 30;

	/** @var array<string, array{pdo: PDO, used: int}> Shared connections by configuration. */
	private static array $_shared = [];

	/**
	 * The process's connection for the database in the settings.
	 *
	 * Every caller with the same database configuration gets the same PDO, so
	 * a request holds one connection however many repositories it builds;
	 * before, each call opened another and a handful of simultaneous requests
	 * could use up the server's connection limit. A connection left unused
	 * for a while (a long-running worker) is checked first and replaced if the
	 * server has closed it. An in-memory SQLite database is never shared: each
	 * one is a database of its own. Use {@see createFromConfig()} for a
	 * connection of your own, and {@see reset()} to drop the shared ones.
	 *
	 * @param SettingManager $settings
	 * @return PDO
	 * @throws Exception if database configuration is missing or adapter is unsupported
	 */
	public static function createFromSettings( SettingManager $settings ): PDO
	{
		$config = $settings->getSection( 'database' );

		if( !$config )
		{
			throw new Exception( 'Database configuration not found in settings' );
		}

		try
		{
			$resolved = DataConnectionFactory::normalize( $config );
		}
		catch( \InvalidArgumentException $e )
		{
			throw new Exception( $e->getMessage(), 0, $e );
		}

		if( ( $resolved['adapter'] ?? '' ) === 'sqlite' && str_contains( (string)( $resolved['name'] ?? '' ), ':memory:' ) )
		{
			return self::createFromConfig( $config );
		}

		ksort( $resolved );
		$key    = hash( 'sha256', serialize( $resolved ) );
		$shared = self::$_shared[ $key ] ?? null;
		$now    = time();

		if( $shared !== null && ( $now - $shared['used'] < self::CHECK_AFTER || self::isAlive( $shared['pdo'] ) ) )
		{
			self::$_shared[ $key ]['used'] = $now;

			return $shared['pdo'];
		}

		$pdo = self::createFromConfig( $config );
		self::$_shared[ $key ] = [ 'pdo' => $pdo, 'used' => $now ];

		return $pdo;
	}

	/**
	 * Forget the shared connections, so the next call opens a new one. Those
	 * already handed out stay open for as long as something holds them.
	 */
	public static function reset(): void
	{
		self::$_shared = [];
	}

	/**
	 * A connection in the middle of a transaction is taken as alive: checking
	 * it could not help, and replacing it would split the transaction.
	 */
	private static function isAlive( PDO $pdo ): bool
	{
		try
		{
			return $pdo->inTransaction() || $pdo->query( 'SELECT 1' ) !== false;
		}
		catch( \PDOException )
		{
			return false;
		}
	}

	/**
	 * Create a PDO connection from configuration array
	 *
	 * Supports both URL-based configuration and individual parameters.
	 * If 'url' is provided, it will be parsed and merged with individual parameters.
	 * Individual parameters take precedence over URL-parsed values.
	 *
	 * @param array $config Database configuration
	 * @return PDO
	 * @throws Exception if adapter is unsupported or configuration is invalid
	 */
	public static function createFromConfig( array $config ): PDO
	{
		try
		{
			return DataConnectionFactory::createFromConfig( $config );
		}
		catch( \InvalidArgumentException $e )
		{
			throw new Exception( $e->getMessage(), 0, $e );
		}
	}

	/**
	 * Parse a database URL into configuration array
	 *
	 * @param string $url Database URL
	 * @return array Parsed configuration
	 * @throws Exception if URL is malformed
	 * @see \Neuron\Data\Database\ConnectionFactory::parseUrl()
	 */
	private static function parseUrl( string $url ): array
	{
		try
		{
			return DataConnectionFactory::parseUrl( $url );
		}
		catch( \InvalidArgumentException $e )
		{
			throw new Exception( $e->getMessage(), 0, $e );
		}
	}
}
