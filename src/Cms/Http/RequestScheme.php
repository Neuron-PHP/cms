<?php

namespace Neuron\Cms\Http;

/**
 * Works out whether the visitor used HTTPS.
 *
 * On most hosts a proxy or load balancer handles HTTPS and passes the request
 * on over plain HTTP, saying what the visitor used in X-Forwarded-Proto. PHP
 * does not read that header, so $_SERVER['HTTPS'] is left unset.
 *
 * @package Neuron\Cms\Http
 */
final class RequestScheme
{
	/**
	 * @param array<string, mixed> $server Usually $_SERVER.
	 * @param bool $trustForwarded Whether X-Forwarded-Proto may be believed.
	 */
	public static function isHttps( array $server, bool $trustForwarded = true ): bool
	{
		$https = strtolower( (string)( $server['HTTPS'] ?? '' ) );

		if( $https !== '' && $https !== 'off' )
		{
			return true;
		}

		if( !$trustForwarded )
		{
			return false;
		}

		// With several proxies the first value is the visitor's.
		$forwarded = explode( ',', (string)( $server['HTTP_X_FORWARDED_PROTO'] ?? '' ) );

		return strtolower( trim( $forwarded[0] ) ) === 'https';
	}
}
