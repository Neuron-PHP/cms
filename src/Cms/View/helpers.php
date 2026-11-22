<?php

/**
 * View helper functions for Neuron CMS.
 *
 * Provides convenient view-related functionality including Gravatar support.
 *
 * @package Neuron\Cms\View
 */

if (!function_exists('gravatar_url')) {
	/**
	 * Generate a Gravatar URL for the given email address
	 *
	 * @param string $email Email address
	 * @param int $size Image size in pixels (default: 80)
	 * @param string $default Default image type (mp, identicon, monsterid, wavatar, retro, robohash, blank)
	 * @return string Gravatar URL
	 *
	 * @example
	 * gravatar_url('user@example.com', 128, 'identicon')
	 */
	function gravatar_url(string $email, int $size = 80, string $default = 'mp'): string
	{
		$hash = md5(strtolower(trim($email)));
		return "https://www.gravatar.com/avatar/{$hash}?s={$size}&d={$default}";
	}
}

if (!function_exists('gravatar')) {
	/**
	 * Generate a complete Gravatar image tag
	 *
	 * @param string $email Email address
	 * @param int $size Image size in pixels (default: 80)
	 * @param string $default Default image type (mp, identicon, monsterid, wavatar, retro, robohash, blank)
	 * @param string $class Additional CSS classes to add to the img tag
	 * @return string Complete HTML img tag
	 *
	 * @example
	 * gravatar('user@example.com', 32, 'mp', 'rounded-circle')
	 */
	function gravatar(string $email, int $size = 80, string $default = 'mp', string $class = ''): string
	{
		$url = gravatar_url($email, $size, $default);
		$classes = $class ? ' ' . htmlspecialchars($class) : '';

		return sprintf(
			'<img src="%s" width="%d" height="%d" alt="Profile Picture" class="gravatar%s">',
			htmlspecialchars($url),
			$size,
			$size,
			$classes
		);
	}
}

if (!function_exists('route_path')) {
	/**
	 * Generate a relative URL path for a named route
	 *
	 * @param string $routeName The name of the route
	 * @param array<string, mixed> $parameters Route parameters
	 * @return string Relative URL path
	 *
	 * @example
	 * route_path('blog_post', ['slug' => 'my-post']) // Returns: /blog/post/my-post
	 * route_path('admin_dashboard') // Returns: /admin/dashboard
	 */
	function route_path(string $routeName, array $parameters = []): string
	{
		$app = \Neuron\Patterns\Registry::getInstance()->get('App');
		if (!$app) {
			return '';
		}

		$urlHelper = new \Neuron\Mvc\Helpers\UrlHelper($app->getRouter());
		return $urlHelper->routePath($routeName, $parameters) ?? '';
	}
}

if (!function_exists('media_library_path')) {
	/**
	 * Relative URL for the media library at a folder (and optional tag).
	 *
	 * The library root omits the folder query so "All" and parent links
	 * leave a subfolder instead of reloading the current URL.
	 *
	 * @param string $rootFolder Configured library root
	 * @param string $folder Requested folder (root or a descendant)
	 * @param string $tag Optional tag filter
	 * @return string Relative URL path
	 */
	function media_library_path( string $rootFolder, string $folder = '', string $tag = '' ): string
	{
		$params = [];

		if( $folder !== '' && $folder !== $rootFolder )
		{
			$params['folder'] = $folder;
		}

		if( $tag !== '' )
		{
			$params['tag'] = $tag;
		}

		$base = route_path( 'admin_media' );

		if( $base === '' )
		{
			$base = '/admin/media';
		}

		return $params === [] ? $base : $base . '?' . http_build_query( $params );
	}
}

if (!function_exists('route_url')) {
	/**
	 * Generate an absolute URL for a named route
	 *
	 * @param string $routeName The name of the route
	 * @param array<string, mixed> $parameters Route parameters
	 * @return string Absolute URL
	 *
	 * @example
	 * route_url('blog_post', ['slug' => 'my-post']) // Returns: https://example.com/blog/post/my-post
	 * route_url('admin_dashboard') // Returns: https://example.com/admin/dashboard
	 */
	function route_url(string $routeName, array $parameters = []): string
	{
		$app = \Neuron\Patterns\Registry::getInstance()->get('App');
		if (!$app) {
			return '';
		}

		$urlHelper = new \Neuron\Mvc\Helpers\UrlHelper($app->getRouter());
		return $urlHelper->routeUrl($routeName, $parameters) ?? '';
	}
}

if (!function_exists('format_user_datetime')) {
	/**
	 * Format a DateTimeImmutable object in the authenticated user's timezone
	 *
	 * Converts a DateTime from UTC to the user's preferred timezone and formats it.
	 * Falls back to system timezone if no user is authenticated or user has no timezone set.
	 *
	 * @param \DateTimeImmutable|null $dateTime DateTime to format (assumed to be in UTC)
	 * @param string $format Date format string (default: 'Y-m-d H:i')
	 * @return string Formatted date/time string, or 'N/A' if dateTime is null
	 *
	 * @example
	 * format_user_datetime($post->getCreatedAt()) // Returns: 2024-11-10 15:30
	 * format_user_datetime($post->getCreatedAt(), 'F j, Y g:i A') // Returns: November 10, 2024 3:30 PM
	 */
	function format_user_datetime(?\DateTimeImmutable $dateTime, string $format = 'Y-m-d H:i'): string
	{
		if ($dateTime === null) {
			return 'N/A';
		}

		// Get authenticated user's timezone
		$user = \Neuron\Patterns\Registry::getInstance()->get('Auth.User');
		$userTimezone = $user ? $user->getTimezone() : null;

		// Fall back to system timezone if user timezone not available
		if (!$userTimezone) {
			$settings = \Neuron\Patterns\Registry::getInstance()->get('Settings');
			$userTimezone = $settings ? $settings->get('system', 'timezone') : null;
		}

		// Ensure we have a valid timezone string (PHP 8.4+ doesn't accept null)
		if (!$userTimezone) {
			$userTimezone = date_default_timezone_get();
		}

		try {
			// Convert to user's timezone
			$timezone = new \DateTimeZone($userTimezone);
			$localDateTime = $dateTime->setTimezone($timezone);
			return $localDateTime->format($format);
		} catch (\Exception $e) {
			// If timezone conversion fails, return original format
			return $dateTime->format($format);
		}
	}
}

if (!function_exists('format_user_date')) {
	/**
	 * Format a DateTimeImmutable object as a date (no time) in the authenticated user's timezone
	 *
	 * Convenience wrapper around format_user_datetime for date-only display.
	 *
	 * @param \DateTimeImmutable|null $dateTime DateTime to format (assumed to be in UTC)
	 * @param string $format Date format string (default: 'Y-m-d')
	 * @return string Formatted date string, or 'N/A' if dateTime is null
	 *
	 * @example
	 * format_user_date($post->getCreatedAt()) // Returns: 2024-11-10
	 * format_user_date($post->getCreatedAt(), 'F j, Y') // Returns: November 10, 2024
	 */
	function format_user_date(?\DateTimeImmutable $dateTime, string $format = 'Y-m-d'): string
	{
		return format_user_datetime($dateTime, $format);
	}
}

if (!function_exists('get_timezones')) {
	/**
	 * Get a list of all available timezones grouped by region
	 *
	 * Returns an associative array with regions as keys and arrays of timezones as values.
	 * Useful for populating timezone dropdown selects.
	 *
	 * @return array<string, array<string>> Grouped timezones
	 *
	 * @example
	 * $timezones = get_timezones();
	 * // Returns: ['America' => ['America/New_York', 'America/Chicago', ...], ...]
	 */
	function get_timezones(): array
	{
		$timezones = \DateTimeZone::listIdentifiers();
		$grouped = [];

		foreach ($timezones as $timezone) {
			$parts = explode('/', $timezone, 2);
			if (count($parts) === 2) {
				$region = $parts[0];
				if (!isset($grouped[$region])) {
					$grouped[$region] = [];
				}
				$grouped[$region][] = $timezone;
			}
		}

		return $grouped;
	}
}

if (!function_exists('group_timezones_for_select')) {
	/**
	 * Prepare timezones for select dropdown with selection state
	 *
	 * Groups timezones by region and returns a structured array ready for rendering
	 * in a select dropdown. Each timezone includes value, label, and selected state.
	 *
	 * @param array<int, string> $timezones List of timezone identifiers
	 * @param string|null $currentTimezone Currently selected timezone
	 * @return array<string, array<array{value: string, label: string, selected: bool}>> Grouped timezones
	 *
	 * @example
	 * $grouped = group_timezones_for_select($timezones, 'America/New_York');
	 * // Returns:
	 * // [
	 * //   'America' => [
	 * //     ['value' => 'America/New_York', 'label' => 'America/New_York', 'selected' => true],
	 * //     ['value' => 'America/Chicago', 'label' => 'America/Chicago', 'selected' => false],
	 * //   ],
	 * //   'Other' => [...]
	 * // ]
	 */
	function group_timezones_for_select(array $timezones, ?string $currentTimezone = null): array
	{
		$grouped = ['Other' => []];

		// Group timezones by region
		foreach ($timezones as $timezone) {
			$parts = explode('/', $timezone, 2);
			if (count($parts) === 2) {
				$region = $parts[0];
				if (!isset($grouped[$region])) {
					$grouped[$region] = [];
				}
				$grouped[$region][] = [
					'value' => $timezone,
					'label' => $timezone,
					'selected' => $timezone === $currentTimezone
				];
			} else {
				$grouped['Other'][] = [
					'value' => $timezone,
					'label' => $timezone,
					'selected' => $timezone === $currentTimezone
				];
			}
		}

		return $grouped;
	}
}

if( !function_exists( 'cms_menu' ) )
{
	/**
	 * Nested navigation items for a published menu location.
	 *
	 * @return array<int, array{label: string, href: string, target: string, children: array}>
	 */
	function cms_menu( string $location ): array
	{
		$app = \Neuron\Patterns\Registry::getInstance()->get( 'App' );

		if( !$app || !method_exists( $app, 'getContainer' ) )
		{
			return [];
		}

		try
		{
			$service = $app->getContainer()->get( \Neuron\Cms\Services\Menu\MenuService::class );

			return $service instanceof \Neuron\Cms\Services\Menu\MenuService
				? $service->forLocation( $location )
				: [];
		}
		catch( \Throwable )
		{
			return [];
		}
	}
}

if( !function_exists( 'cms_absolute_url' ) )
{
	/**
	 * Absolute site URL for a named route (used for canonical and Open Graph).
	 *
	 * @param array<string, mixed> $parameters
	 */
	function cms_absolute_url( string $routeName, array $parameters = [] ): string
	{
		$settings = \Neuron\Patterns\Registry::getInstance()->get( \Neuron\Core\Registry\RegistryKeys::SETTINGS )
			?? \Neuron\Patterns\Registry::getInstance()->get( 'Settings' );
		$base = is_object( $settings ) && method_exists( $settings, 'get' )
			? rtrim( (string) ( $settings->get( 'site', 'url' ) ?? '' ), '/' )
			: '';
		$path = route_path( $routeName, $parameters );

		if( $base === '' )
		{
			return $path;
		}

		if( $path === '' || $path === '/' )
		{
			return $base . '/';
		}

		return $base . ( str_starts_with( $path, '/' ) ? $path : '/' . $path );
	}
}

if( !function_exists( 'cms_breadcrumbs' ) )
{
	/**
	 * Render a Bootstrap breadcrumb trail.
	 *
	 * @param array<int, array{label: string, url: ?string}> $items
	 */
	function cms_breadcrumbs( array $items ): string
	{
		$settings = \Neuron\Patterns\Registry::getInstance()->get( \Neuron\Core\Registry\RegistryKeys::SETTINGS )
			?? \Neuron\Patterns\Registry::getInstance()->get( 'Settings' );

		if( !$settings instanceof \Neuron\Data\Settings\SettingManager )
		{
			return '';
		}

		return ( new \Neuron\Cms\Services\Breadcrumb\BreadcrumbService( $settings ) )->render( $items );
	}
}

if( !function_exists( 'cms_breadcrumb_json_ld' ) )
{
	/**
	 * JSON-LD BreadcrumbList for the current trail.
	 *
	 * @param array<int, array{label: string, url: ?string}> $items
	 */
	function cms_breadcrumb_json_ld( array $items, string $canonical = '' ): string
	{
		$settings = \Neuron\Patterns\Registry::getInstance()->get( \Neuron\Core\Registry\RegistryKeys::SETTINGS )
			?? \Neuron\Patterns\Registry::getInstance()->get( 'Settings' );

		if( !$settings instanceof \Neuron\Data\Settings\SettingManager )
		{
			return '';
		}

		return ( new \Neuron\Cms\Services\Breadcrumb\BreadcrumbService( $settings ) )
			->jsonLd( $items, $canonical );
	}
}

if( !function_exists( 'cms_view_path' ) )
{
	/**
	 * Absolute path of a view file, preferring the site copy over the package.
	 *
	 * Published views are copied into the site while the views they include
	 * are not, so includes must resolve through the view roots rather than
	 * relative to the including file.
	 *
	 * @param string $relative Path relative to a view root, e.g. 'partials/navigation.php'
	 *
	 * @example
	 * include cms_view_path( 'partials/navigation.php' );
	 */
	function cms_view_path( string $relative ): string
	{
		if( class_exists( \Neuron\Mvc\Views\ViewLocator::class ) )
		{
			$located = ( new \Neuron\Mvc\Views\ViewLocator() )->locate( $relative );

			if( $located !== null )
			{
				return $located;
			}
		}

		return dirname( __DIR__, 3 ) . '/resources/views/' . ltrim( $relative, '/' );
	}
}

if( !function_exists( 'cms_feature' ) )
{
	/**
	 * Whether an optional CMS area (blog, calendar, store, ...) is switched
	 * on under `features` in neuron.yaml. Missing keys count as on.
	 *
	 * @param string $feature One of the Neuron\Cms\Features\Features constants
	 *
	 * @example
	 * <?php if( cms_feature( 'blog' ) ): ?> ... <?php endif; ?>
	 */
	function cms_feature( string $feature ): bool
	{
		return \Neuron\Cms\Features\Features::current()->isEnabled( $feature );
	}
}

if( !function_exists( 'member_navigation' ) )
{
	/**
	 * The member shell navigation registry.
	 *
	 * @example
	 * <?php foreach( member_navigation()->items() as $item ): ?> ... <?php endforeach; ?>
	 */
	function member_navigation(): \Neuron\Cms\Navigation\MemberNavigation
	{
		return \Neuron\Cms\Navigation\MemberNavigation::instance();
	}
}

if( !function_exists( 'member_home' ) )
{
	/**
	 * URL of the member shell home page.
	 *
	 * Uses `member.home` from settings (a URL or route name) and falls back
	 * to the stock member dashboard.
	 */
	function member_home(): string
	{
		$settings = \Neuron\Patterns\Registry::getInstance()->get( \Neuron\Core\Registry\RegistryKeys::SETTINGS );
		$home = '';

		if( $settings instanceof \Neuron\Data\Settings\SettingManager )
		{
			try
			{
				$home = trim( (string)( $settings->get( 'member', 'home' ) ?? '' ) );
			}
			catch( \Throwable )
			{
				$home = '';
			}
		}

		if( $home === '' )
		{
			$path = route_path( 'member_dashboard' );
			return $path !== '' ? $path : '/member/dashboard';
		}

		if( str_starts_with( $home, '/' ) || str_contains( $home, '://' ) )
		{
			return $home;
		}

		$path = route_path( $home );
		return $path !== '' ? $path : '/';
	}
}

if( !function_exists( 'member_flash' ) )
{
	/**
	 * Pull all pending flash messages for display, clearing them.
	 *
	 * Called by the member layout so flash messages render once, in one
	 * place. Message values may be strings or lists of strings.
	 *
	 * @return array<int, array{type: string, message: string}>
	 */
	function member_flash(): array
	{
		$app = \Neuron\Patterns\Registry::getInstance()->get( 'App' );
		$session = null;

		if( $app && method_exists( $app, 'getContainer' ) )
		{
			try
			{
				$container = $app->getContainer();

				if( $container->has( \Neuron\Cms\Auth\SessionManager::class ) )
				{
					$session = $container->get( \Neuron\Cms\Auth\SessionManager::class );
				}
			}
			catch( \Throwable )
			{
				$session = null;
			}
		}

		$session ??= new \Neuron\Cms\Auth\SessionManager(
			\Neuron\Cms\Config\AuthConfig::sessionConfig( \Neuron\Cms\Config\AuthConfig::currentSettings() )
		);

		if( isset( $_SESSION['_flash'] ) && !is_array( $_SESSION['_flash'] ) )
		{
			// A legacy plain-string flash under the flash key.
			$pending = [ 'info' => (string)$_SESSION['_flash'] ];
			unset( $_SESSION['_flash'] );
		}
		else
		{
			$pending = $session->getAllFlash();
		}

		$messages = [];

		foreach( $pending as $type => $value )
		{
			foreach( (array)$value as $message )
			{
				if( is_scalar( $message ) && (string)$message !== '' )
				{
					$messages[] = [ 'type' => (string)$type, 'message' => (string)$message ];
				}
			}
		}

		return $messages;
	}
}

if( !function_exists( 'member_header_slot' ) )
{
	/**
	 * Absolute path of the site's member header partial, or null.
	 *
	 * Sites add a widget to the right of the member navigation (for example
	 * an account or organization switcher) by providing
	 * resources/views/partials/member-header-end.php.
	 */
	function member_header_slot(): ?string
	{
		return ( new \Neuron\Mvc\Views\ViewLocator() )->locate( 'partials/member-header-end.php' );
	}
}

if( !function_exists( 'user_color_scheme' ) )
{
	/**
	 * The signed-in user's colour scheme preference: 'system', 'light' or
	 * 'dark'. 'system' when nobody is signed in.
	 */
	function user_color_scheme(): string
	{
		$user = \Neuron\Patterns\Registry::getInstance()->get( 'Auth.User' );

		if( $user instanceof \Neuron\Cms\Models\User )
		{
			return $user->getColorScheme();
		}

		return \Neuron\Cms\Enums\ColorScheme::SYSTEM->value;
	}
}

if( !function_exists( 'color_scheme_attributes' ) )
{
	/**
	 * Attributes for the <html> tag that apply the user's colour scheme.
	 *
	 * For 'light' or 'dark' this sets data-theme (for a site's own CSS) and
	 * data-bs-theme (for Bootstrap 5.3). For 'system' it returns nothing:
	 * site CSS follows prefers-color-scheme, and color_scheme_script() sets
	 * data-bs-theme for Bootstrap.
	 *
	 * A site's CSS can then define dark colours once for both cases:
	 *
	 *   [data-theme="dark"] { ... }
	 *   @media (prefers-color-scheme: dark) { :root:not([data-theme="light"]) { ... } }
	 *
	 * @example
	 * <html lang="en"<?= color_scheme_attributes() ?>>
	 */
	function color_scheme_attributes(): string
	{
		$scheme = user_color_scheme();

		if( $scheme === \Neuron\Cms\Enums\ColorScheme::SYSTEM->value )
		{
			return '';
		}

		$value = htmlspecialchars( $scheme );

		return " data-theme=\"{$value}\" data-bs-theme=\"{$value}\"";
	}
}

if( !function_exists( 'color_scheme_script' ) )
{
	/**
	 * An inline script that makes Bootstrap follow the operating system's
	 * colour scheme when the user has chosen 'system', including when it
	 * changes while the page is open.
	 *
	 * Place it in <head>, before the stylesheets, so the page never flashes
	 * in the wrong scheme. It does nothing when color_scheme_attributes() has
	 * already set an explicit scheme. Only needed for Bootstrap: plain CSS can
	 * use the prefers-color-scheme media query directly.
	 */
	function color_scheme_script(): string
	{
		return '<script>(function(){var r=document.documentElement;'
			. 'if(r.hasAttribute("data-theme"))return;'
			. 'var m=window.matchMedia("(prefers-color-scheme: dark)");'
			. 'var s=function(){r.setAttribute("data-bs-theme",m.matches?"dark":"light");};'
			. 's();m.addEventListener("change",s);})();</script>';
	}
}
