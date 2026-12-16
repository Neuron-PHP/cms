<?php

namespace Tests\Unit\Http;

use Neuron\Cms\Http\RequestScheme;
use Neuron\Data\Settings\SettingManager;
use Neuron\Data\Settings\Source\Memory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use function Neuron\Cms\recognizeForwardedHttps;

class RequestSchemeTest extends TestCase
{
	/** @var array<string, mixed> */
	private array $_server;

	protected function setUp(): void
	{
		$this->_server = $_SERVER;
		unset( $_SERVER['HTTPS'], $_SERVER['HTTP_X_FORWARDED_PROTO'] );
	}

	protected function tearDown(): void
	{
		$_SERVER = $this->_server;
	}

	/**
	 * @return array<string, array{array<string, string>, bool}>
	 */
	public static function requests(): array
	{
		return [
			'direct'            => [ [ 'HTTPS' => 'on' ], true ],
			'iis says off'      => [ [ 'HTTPS' => 'off' ], false ],
			'plain'             => [ [], false ],
			'proxy'             => [ [ 'HTTP_X_FORWARDED_PROTO' => 'https' ], true ],
			'proxy, upper case' => [ [ 'HTTPS' => 'off', 'HTTP_X_FORWARDED_PROTO' => 'HTTPS' ], true ],
			'two proxies'       => [ [ 'HTTP_X_FORWARDED_PROTO' => 'https, http' ], true ],
			'visitor on http'   => [ [ 'HTTP_X_FORWARDED_PROTO' => 'http, https' ], false ],
		];
	}

	#[DataProvider( 'requests' )]
	public function testRecognizesHttps( array $server, bool $expected ): void
	{
		$this->assertSame( $expected, RequestScheme::isHttps( $server ) );
	}

	public function testAnUntrustedHeaderIsIgnored(): void
	{
		$this->assertFalse( RequestScheme::isHttps( [ 'HTTP_X_FORWARDED_PROTO' => 'https' ], false ) );
		$this->assertTrue( RequestScheme::isHttps( [ 'HTTPS' => 'on' ], false ) );
	}

	public function testBootMarksTheRequestSecureUnlessTold(): void
	{
		$_SERVER['HTTP_X_FORWARDED_PROTO'] = 'https';
		$source = new Memory();
		$source->set( 'security', 'trust_forwarded_proto', false );

		recognizeForwardedHttps( new SettingManager( $source ) );
		$this->assertArrayNotHasKey( 'HTTPS', $_SERVER );

		recognizeForwardedHttps( new SettingManager( new Memory() ) );
		$this->assertSame( 'on', $_SERVER['HTTPS'] );
	}

	public function testAPlainRequestIsLeftAlone(): void
	{
		recognizeForwardedHttps( null );
		$this->assertArrayNotHasKey( 'HTTPS', $_SERVER );
	}
}
