<?php

namespace Neuron\Cms\Container\Factories;

use Neuron\Cms\Auth\PasswordHasher;
use Neuron\Cms\Auth\SessionManager;
use Neuron\Cms\Config\AuthConfig;
use Neuron\Cms\Repositories\DatabaseRememberTokenRepository;
use Neuron\Cms\Repositories\DatabaseUserRepository;
use Neuron\Cms\Services\Auth\Authentication;
use Neuron\Data\Settings\SettingManager;
use Psr\Container\ContainerInterface;

/**
 * Factory for the Authentication service in the YAML-defined container.
 *
 * Builds it the same way as CmsServiceProvider: with the remember-me token
 * repository (without it, "Remember me" is ignored and a sign-in lasts only
 * as long as the session) and with auth.remember and auth.throttle applied.
 *
 * @package Neuron\Cms\Container\Factories
 */
class AuthenticationFactory
{
	public function __invoke( ContainerInterface $container ): Authentication
	{
		$settings = $container->get( SettingManager::class );
		$settings = $settings instanceof SettingManager ? $settings : null;

		$authentication = new Authentication(
			$container->get( DatabaseUserRepository::class ),
			$container->get( SessionManager::class ),
			$container->get( PasswordHasher::class ),
			$settings !== null ? new DatabaseRememberTokenRepository( $settings ) : null
		);

		AuthConfig::configureRemember( $authentication, $settings );
		AuthConfig::configureThrottle( $authentication, $settings );

		return $authentication;
	}
}
