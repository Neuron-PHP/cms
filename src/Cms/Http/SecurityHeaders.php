<?php

namespace Neuron\Cms\Http;

use Neuron\Data\Settings\SettingManager;

/**
 * The security headers for a response, from the `security` settings.
 *
 * They are sent at boot when security.send_headers is on, so that redirects
 * and error pages carry them too; a route filter would miss those. A
 * controller or initializer that runs later can still replace one.
 *
 * @package Neuron\Cms\Http
 */
final class SecurityHeaders
{
	public const DEFAULT_HSTS_MAX_AGE = 31536000;

	/**
	 * What the CMS's own pages need: inline scripts and styles, jsDelivr
	 * (Bootstrap, the editor), Google Fonts (imported by the themes), embedded
	 * posts and videos, and Stripe checkout. Browsers apply form-action to
	 * where a form's response redirects as well, so checkout must be listed.
	 *
	 * @var array<string, array<int, string>>
	 */
	private const POLICY = [
		'default-src'     => [ "'self'" ],
		'script-src'      => [ "'self'", "'unsafe-inline'", 'https://cdn.jsdelivr.net', 'https://www.instagram.com' ],
		'style-src'       => [ "'self'", "'unsafe-inline'", 'https://cdn.jsdelivr.net', 'https://fonts.googleapis.com' ],
		'font-src'        => [ "'self'", 'data:', 'https://cdn.jsdelivr.net', 'https://fonts.gstatic.com' ],
		'img-src'         => [ "'self'", 'data:', 'https:' ],
		'connect-src'     => [ "'self'" ],
		'frame-src'       => [ "'self'", 'https:' ],
		'object-src'      => [ "'none'" ],
		'base-uri'        => [ "'self'" ],
		'form-action'     => [ "'self'", 'https://checkout.stripe.com' ],
		'frame-ancestors' => [ "'none'" ],
	];

	/** Setting in the `security` section => the header it replaces. */
	private const REPLACEMENTS = [
		'content_security_policy' => 'Content-Security-Policy',
		'frame_options'           => 'X-Frame-Options',
		'referrer_policy'         => 'Referrer-Policy',
		'permissions_policy'      => 'Permissions-Policy',
	];

	/**
	 * Has the site switched the headers on? They are off by default because a
	 * content security policy can stop a site's own scripts or embeds.
	 */
	public static function isEnabled( ?SettingManager $settings ): bool
	{
		return filter_var( $settings?->get( 'security', 'send_headers' ), FILTER_VALIDATE_BOOLEAN );
	}

	/**
	 * @return array<string, string> Header name => value.
	 */
	public static function fromSettings( ?SettingManager $settings, bool $https ): array
	{
		$sources = $settings?->get( 'security', 'csp_sources' );

		$headers = [
			'Content-Security-Policy' => self::policy( is_array( $sources ) ? $sources : [] ),
			'X-Frame-Options'         => 'DENY',
			'X-Content-Type-Options'  => 'nosniff',
			'Referrer-Policy'         => 'strict-origin-when-cross-origin',
			'Permissions-Policy'      => 'geolocation=(), microphone=(), camera=(), payment=()',
		];

		foreach( self::REPLACEMENTS as $name => $header )
		{
			$value = $settings?->get( 'security', $name );

			if( is_string( $value ) && trim( $value ) !== '' )
			{
				$headers[ $header ] = trim( $value );
			}
		}

		$maxAge = $settings?->get( 'security', 'hsts_max_age' );
		$maxAge = is_numeric( $maxAge ) ? (int)$maxAge : self::DEFAULT_HSTS_MAX_AGE;

		// Subdomains are left out: they may belong to something else.
		if( $https && $maxAge > 0 )
		{
			$headers['Strict-Transport-Security'] = "max-age={$maxAge}";
		}

		return $headers;
	}

	/**
	 * The default policy with a site's own sources added to it.
	 *
	 * @param array<string, string|array<int, string>> $sources Directive => sources to allow as well.
	 */
	public static function policy( array $sources = [] ): string
	{
		$policy = self::POLICY;

		foreach( $sources as $directive => $extra )
		{
			$directive = strtolower( trim( (string)$directive ) );
			$extra     = is_array( $extra ) ? $extra : ( preg_split( '/\s+/', trim( (string)$extra ) ) ?: [] );
			$extra     = array_filter( array_map( static fn( mixed $source ): string => trim( (string)$source ), $extra ) );

			if( $extra === [] )
			{
				continue;
			}

			// 'none' only means anything on its own.
			$current = array_diff( $policy[ $directive ] ?? $policy['default-src'], [ "'none'" ] );
			$policy[ $directive ] = array_values( array_unique( [ ...$current, ...$extra ] ) );
		}

		return implode( '; ', array_map(
			static fn( string $directive, array $allowed ): string => $directive . ' ' . implode( ' ', $allowed ),
			array_keys( $policy ),
			$policy
		) );
	}
}
