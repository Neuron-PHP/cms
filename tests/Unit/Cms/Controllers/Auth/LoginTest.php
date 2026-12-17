<?php

namespace Tests\Cms\Controllers\Auth;

use Neuron\Cms\Controllers\Auth\Login;
use Neuron\Core\Registry\RegistryKeys;
use Neuron\Cms\Services\Auth\IAuthenticationService;
use Neuron\Cms\Auth\SessionManager;
use Neuron\Data\Settings\SettingManager;
use Neuron\Dto\Dto;
use Neuron\Mvc\IMvcApplication;
use Neuron\Routing\Router;
use Neuron\Mvc\Requests\Request;
use Neuron\Patterns\Container\IContainer;
use Neuron\Patterns\Registry;
use PHPUnit\Framework\TestCase;

class LoginTest extends TestCase
{
	private Login $controller;
	private IAuthenticationService $mockAuth;
	private IMvcApplication $mockApp;
	private SessionManager $mockSession;
	private IContainer $mockContainer;
	private Request $mockRequest;

	protected function setUp(): void
	{
		parent::setUp();

		// Create mocks
		$this->mockAuth = $this->createMock( IAuthenticationService::class );
		$this->mockApp = $this->createMock( IMvcApplication::class );
		$this->mockSession = $this->createMock( SessionManager::class );
		$this->mockContainer = $this->createMock( IContainer::class );
		$this->mockRequest = $this->createMock( Request::class );

		// Setup mock settings for Registry
		$mockSettings = $this->createMock( SettingManager::class );
		$mockSettings->method( 'get' )->willReturn( 'Test Site' );
		Registry::getInstance()->set( RegistryKeys::SETTINGS, $mockSettings );

		// Setup container to return mocks
		$this->mockContainer
			->method( 'get' )
			->willReturnCallback( function( $class ) {
				if( $class === IAuthenticationService::class ) return $this->mockAuth;
				if( $class === SessionManager::class ) return $this->mockSession;
				return null;
			});

		$this->mockApp
			->method( 'getContainer' )
			->willReturn( $this->mockContainer );

		// Create controller with dependency injection
		$this->controller = new Login( $this->mockApp, $this->mockAuth, $mockSettings, $this->mockSession );
	}

	public function testConstructorWithDependencies(): void
	{
		$mockSettingManager = Registry::getInstance()->get( RegistryKeys::SETTINGS );
		$mockSessionManager = $this->createMock( \Neuron\Cms\Auth\SessionManager::class );

		$controller = new Login( $this->mockApp, $this->mockAuth, $mockSettingManager, $mockSessionManager );
		$this->assertInstanceOf( Login::class, $controller );
	}

	public function testConstructorThrowsExceptionWithoutAuthenticationService(): void
	{
		$this->expectException( \TypeError::class );

		$mockSettingManager = Registry::getInstance()->get( RegistryKeys::SETTINGS );
		$mockSessionManager = $this->createMock( \Neuron\Cms\Auth\SessionManager::class );

		new Login( $this->mockApp, null, $mockSettingManager, $mockSessionManager );
	}

	public function testIsValidRedirectUrlAcceptsValidRelativeUrls(): void
	{
		// Use reflection to test private method
		$reflection = new \ReflectionClass( $this->controller );
		$method = $reflection->getMethod( 'isValidRedirectUrl' );

		$this->assertTrue( $method->invoke( $this->controller, '/dashboard' ) );
		$this->assertTrue( $method->invoke( $this->controller, '/admin/users' ) );
		$this->assertTrue( $method->invoke( $this->controller, '/path/to/page' ) );
	}

	public function testIsValidRedirectUrlRejectsEmptyUrls(): void
	{
		$reflection = new \ReflectionClass( $this->controller );
		$method = $reflection->getMethod( 'isValidRedirectUrl' );

		$this->assertFalse( $method->invoke( $this->controller, '' ) );
	}

	public function testIsValidRedirectUrlRejectsAbsoluteUrls(): void
	{
		$reflection = new \ReflectionClass( $this->controller );
		$method = $reflection->getMethod( 'isValidRedirectUrl' );

		$this->assertFalse( $method->invoke( $this->controller, 'https://evil.com' ) );
		$this->assertFalse( $method->invoke( $this->controller, 'http://evil.com' ) );
	}

	public function testIsValidRedirectUrlRejectsProtocolRelativeUrls(): void
	{
		$reflection = new \ReflectionClass( $this->controller );
		$method = $reflection->getMethod( 'isValidRedirectUrl' );

		$this->assertFalse( $method->invoke( $this->controller, '//evil.com' ) );
		$this->assertFalse( $method->invoke( $this->controller, '//evil.com/path' ) );
	}

	public function testIsValidRedirectUrlRejectsMaliciousPatterns(): void
	{
		$reflection = new \ReflectionClass( $this->controller );
		$method = $reflection->getMethod( 'isValidRedirectUrl' );

		// Reject URLs with @ symbol (phishing protection)
		$this->assertFalse( $method->invoke( $this->controller, '/path@evil.com' ) );
		$this->assertFalse( $method->invoke( $this->controller, '/@evil.com' ) );

		// Reject URLs with backslashes (filter bypass protection)
		$this->assertFalse( $method->invoke( $this->controller, '/\\evil.com' ) );
		$this->assertFalse( $method->invoke( $this->controller, '/path\\evil' ) );
	}

	public function testIsValidRedirectUrlRejectsRelativeUrlsNotStartingWithSlash(): void
	{
		$reflection = new \ReflectionClass( $this->controller );
		$method = $reflection->getMethod( 'isValidRedirectUrl' );

		$this->assertFalse( $method->invoke( $this->controller, 'dashboard' ) );
		$this->assertFalse( $method->invoke( $this->controller, 'admin/users' ) );
	}

	private function loginWithMemberHome( ?string $home ): Login
	{
		require_once __DIR__ . '/../../../../../src/Cms/View/helpers.php';

		$source = new \Neuron\Data\Settings\Source\Memory();
		$source->set( 'site', 'name', 'Test Site' );

		if( $home !== null )
		{
			$source->set( 'member', 'home', $home );
		}

		$settings = new SettingManager( $source );
		Registry::getInstance()->set( RegistryKeys::SETTINGS, $settings );

		return new Login( $this->mockApp, $this->mockAuth, $settings, $this->mockSession );
	}

	public function testDefaultRedirectIsAdminDashboardWithoutMemberHome(): void
	{
		$login = $this->loginWithMemberHome( null );
		$method = ( new \ReflectionClass( $login ) )->getMethod( 'defaultRedirectUrl' );

		$this->assertSame( '/admin/dashboard', $method->invoke( $login ) );
	}

	public function testDefaultRedirectIsConfiguredMemberHome(): void
	{
		$login = $this->loginWithMemberHome( '/dashboard' );
		$method = ( new \ReflectionClass( $login ) )->getMethod( 'defaultRedirectUrl' );

		$this->assertSame( '/dashboard', $method->invoke( $login ) );
	}

	public function testDefaultRedirectIgnoresOffsiteMemberHome(): void
	{
		$login = $this->loginWithMemberHome( 'https://evil.example/' );
		$method = ( new \ReflectionClass( $login ) )->getMethod( 'defaultRedirectUrl' );

		$this->assertSame( '/admin/dashboard', $method->invoke( $login ) );
	}

	private function loginUrl( Login $login, ?string $redirectUrl ): string
	{
		return ( new \ReflectionClass( $login ) )->getMethod( 'loginUrl' )->invoke( $login, $redirectUrl );
	}

	public function testFailedLoginKeepsTheReturnAddress(): void
	{
		$login = $this->loginWithMemberHome( '/dashboard' );

		$this->assertSame(
			'/login?redirect=%2Foauth%2Fapprove%3Frequest%3Dabc%26x%3D1',
			$this->loginUrl( $login, '/oauth/approve?request=abc&x=1' )
		);
	}

	public function testFailedLoginOmitsTheDefaultReturnAddress(): void
	{
		$login = $this->loginWithMemberHome( '/dashboard' );

		$this->assertSame( '/login', $this->loginUrl( $login, null ) );
		$this->assertSame( '/login', $this->loginUrl( $login, '' ) );
		$this->assertSame( '/login', $this->loginUrl( $login, '/dashboard' ) );
	}

	public function testFailedLoginDropsUnsafeReturnAddresses(): void
	{
		$login = $this->loginWithMemberHome( '/dashboard' );

		$this->assertSame( '/login', $this->loginUrl( $login, 'https://evil.example/' ) );
		$this->assertSame( '/login', $this->loginUrl( $login, '//evil.example' ) );
	}

	private function loginRequest( array $fields ): ?Dto
	{
		$request = $this->createStub( Request::class );
		$request->method( 'post' )->willReturnCallback(
			fn( string $name, mixed $default = null ) => $fields[ $name ] ?? $default
		);

		return ( new \ReflectionClass( $this->controller ) )->getMethod( 'loginRequest' )->invoke( $this->controller, $request );
	}

	public function testLoginRequestReturnsTheSubmittedFields(): void
	{
		$dto = $this->loginRequest( [ 'username' => 'scott', 'password' => 'secret' ] );

		$this->assertSame( 'scott', $dto?->username );
		$this->assertSame( 'secret', $dto?->password );
	}

	public function testLoginRequestRefusesMissingFieldsWithoutAnError(): void
	{
		$this->assertNull( $this->loginRequest( [] ) );
		$this->assertNull( $this->loginRequest( [ 'username' => 'scott', 'password' => '' ] ) );
		$this->assertNull( $this->loginRequest( [ 'username' => '', 'password' => 'secret' ] ) );
	}
}
