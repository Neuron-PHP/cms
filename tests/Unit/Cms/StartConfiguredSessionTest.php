<?php

namespace Tests\Cms;

use Neuron\Patterns\Container\IContainer;
use PHPUnit\Framework\TestCase;

use function Neuron\Cms\startConfiguredSession;

/**
 * The CMS opens the session for a web request with the configured settings,
 * and never from the command line.
 */
class StartConfiguredSessionTest extends TestCase
{
	public function testNoSessionIsOpenedFromTheCommandLine(): void
	{
		$container = $this->createMock( IContainer::class );
		$container->expects( $this->never() )->method( 'get' );

		// The session manager is never asked for, so no session is opened.
		startConfiguredSession( $container );
	}
}
