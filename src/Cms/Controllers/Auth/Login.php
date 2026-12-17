<?php

namespace Neuron\Cms\Controllers\Auth;

use Neuron\Cms\Auth\SessionManager;
use Neuron\Cms\Controllers\Content;
use Neuron\Cms\Enums\FlashMessageType;
use Neuron\Cms\Services\Auth\IAuthenticationService;
use Neuron\Core\Exceptions\NotFound;
use Neuron\Core\Exceptions\Validation;
use Neuron\Data\Settings\SettingManager;
use Neuron\Dto\Dto;
use Neuron\Mvc\IMvcApplication;
use Neuron\Mvc\Responses\HttpResponseStatus;
use Neuron\Mvc\Requests\Request;
use Neuron\Routing\Attributes\Get;
use Neuron\Routing\Attributes\Post;

/**
 * Login controller.
 *
 * Handles user authentication (login/logout).
 *
 * @package Neuron\Cms\Controllers\Auth
 */
class Login extends Content
{
	private IAuthenticationService $_authentication;

	/**
	 * @param IMvcApplication $app
	 * @param IAuthenticationService $authentication
	 * @param SettingManager $settings
	 * @param SessionManager $sessionManager
	 * @throws \Exception
	 */
	public function __construct(
		IMvcApplication $app,
		IAuthenticationService $authentication,
		SettingManager $settings,
		SessionManager $sessionManager
	)
	{
		parent::__construct( $app, $settings, $sessionManager );

		$this->_authentication = $authentication;
	}

	/**
	 * Show login form
	 *
	 * @param Request $request
	 * @return string
	 * @throws NotFound
	 */
	#[Get('/login', name: 'login')]
	public function showLoginForm( Request $request ): string
	{
		// If already logged in, redirect to the dashboard
		if( $this->_authentication->check() )
		{
			$this->redirectToUrl( $this->defaultRedirectUrl() );
		}

		$this->initializeCsrfToken();

		// Get redirect parameter from URL or default to the member home / admin dashboard
		$defaultRedirect = $this->defaultRedirectUrl();
		$requestedRedirect = $request->get( 'redirect', $defaultRedirect ) ?? $defaultRedirect;

		// Validate and use requested redirect, fallback to default if invalid
		$redirectUrl = $this->isValidRedirectUrl( $requestedRedirect )
			? $requestedRedirect
			: $defaultRedirect;

		return $this->view()
			->title( 'Login' )
			->description( 'Login to ' . $this->getName() )
			->withCsrfToken()
			->with( FlashMessageType::ERROR->viewKey(), $this->getSessionManager()->getFlash( FlashMessageType::ERROR->value ) )
			->with( FlashMessageType::SUCCESS->viewKey(), $this->getSessionManager()->getFlash( FlashMessageType::SUCCESS->value ) )
			->with( 'RedirectUrl', $redirectUrl )
			->render( 'login', 'auth' );
	}

	/**
	 * Process login
	 *
	 * @param Request $request
	 * @return never
	 */
	#[Post('/login', name: 'login_post', filters: ['csrf'])]
	public function login( Request $request ): never
	{
		$dto = $this->loginRequest( $request );

		if( $dto === null
			|| !$this->_authentication->attempt( $dto->username, $dto->password, $dto->remember ?? false ) )
		{
			$redirectUrl = $request->post( 'redirect_url' );

			$this->redirectToUrl(
				$this->loginUrl( is_string( $redirectUrl ) ? $redirectUrl : null ),
				[ FlashMessageType::ERROR->value, 'Invalid username or password.' ]
			);
		}

		// Successful login - redirect to intended URL or dashboard
		$defaultRedirect = $this->defaultRedirectUrl();
		$requestedRedirect = $dto->redirect_url ?? $defaultRedirect;

		// Validate and use requested redirect, fallback to default if invalid
		$redirectUrl = $this->isValidRedirectUrl( $requestedRedirect )
			? $requestedRedirect
			: $defaultRedirect;

		$this->redirectToUrl( $redirectUrl, [ FlashMessageType::SUCCESS->value, 'Welcome back!' ] );
	}

	/**
	 * Process logout
	 * @param Request $request
	 * @return never
	 */
	#[Post('/logout', name: 'logout', filters: ['auth', 'csrf'])]
	public function logout( Request $request ): never
	{
		$this->_authentication->logout();
		$this->redirect( 'home', [], [FlashMessageType::SUCCESS->value, 'You have been logged out successfully.'] );
	}

	/**
	 * The submitted login form, or null when a field fails its basic checks,
	 * such as an empty password.
	 *
	 * @param Request $request
	 * @return Dto|null
	 */
	private function loginRequest( Request $request ): ?Dto
	{
		$dto = $this->createDto( 'auth/login-request.yaml' );

		try
		{
			// Setting a field to a value it does not accept throws
			$this->mapRequestToDto( $dto, $request );
		}
		catch( Validation )
		{
			return null;
		}

		return $dto->validate() ? $dto : null;
	}

	/**
	 * The login page address for another attempt, keeping where the user was
	 * headed so a mistyped password does not lose it.
	 *
	 * @param string|null $redirectUrl The requested return address
	 * @return string
	 */
	private function loginUrl( ?string $redirectUrl ): string
	{
		$url = $this->urlFor( 'login', [], '/login' ) ?? '/login';

		if( $redirectUrl === null
			|| !$this->isValidRedirectUrl( $redirectUrl )
			|| $redirectUrl === $this->defaultRedirectUrl() )
		{
			return $url;
		}

		return $url . '?redirect=' . urlencode( $redirectUrl );
	}

	/**
	 * Where to send a user after login when no redirect was requested:
	 * the configured member home (`member.home`), else the admin dashboard.
	 */
	private function defaultRedirectUrl(): string
	{
		$memberHome = $this->configuredMemberHome();

		if( $memberHome !== null && $this->isValidRedirectUrl( $memberHome ) )
		{
			return $memberHome;
		}

		return $this->urlFor( 'admin_dashboard', [], '/admin/dashboard' ) ?? '/admin/dashboard';
	}

	/**
	 * Validate if a redirect URL is safe to use.
	 * Only allows relative URLs (starting with /) to prevent open redirect vulnerabilities.
	 *
	 * @param string $url The URL to validate
	 * @return bool True if the URL is safe, false otherwise
	 */
	private function isValidRedirectUrl( string $url ): bool
	{
		// Empty URLs are not valid
		if( $url === '' )
		{
			return false;
		}

		// Only allow relative URLs that start with /
		if( $url[0] !== '/' )
		{
			return false;
		}

		// Prevent protocol-relative URLs (//example.com)
		if( strlen( $url ) > 1 && $url[1] === '/' )
		{
			return false;
		}

		// Check for malicious patterns
		// Prevent URLs with @ symbol (could be used for phishing: /path@evil.com)
		// Prevent URLs with backslashes (could bypass filters: /\evil.com)
		if( str_contains( $url, '@' ) || str_contains( $url, '\\' ) )
		{
			return false;
		}

		return true;
	}
}
