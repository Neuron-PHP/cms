<?php

namespace Tests\Unit\Http;

use Neuron\Cms\Http\SecurityHeaders;
use Neuron\Data\Settings\SettingManager;
use Neuron\Data\Settings\Source\Memory;
use PHPUnit\Framework\TestCase;

class SecurityHeadersTest extends TestCase
{
	/**
	 * @param array<string, mixed> $security
	 */
	private function settings( array $security ): SettingManager
	{
		$source = new Memory();

		foreach( $security as $name => $value )
		{
			$source->set( 'security', $name, $value );
		}

		return new SettingManager( $source );
	}

	public function testHeadersAreOffUntilASiteSwitchesThemOn(): void
	{
		$this->assertFalse( SecurityHeaders::isEnabled( null ) );
		$this->assertFalse( SecurityHeaders::isEnabled( $this->settings( [] ) ) );
		// Every scaffolded config already has this placeholder.
		$this->assertFalse( SecurityHeaders::isEnabled( $this->settings( [ 'enabled' => true ] ) ) );
		$this->assertTrue( SecurityHeaders::isEnabled( $this->settings( [ 'send_headers' => true ] ) ) );
		$this->assertFalse( SecurityHeaders::isEnabled( $this->settings( [ 'send_headers' => 'false' ] ) ) );
	}

	public function testDefaults(): void
	{
		$headers = SecurityHeaders::fromSettings( null, false );

		$this->assertSame( 'DENY', $headers['X-Frame-Options'] );
		$this->assertSame( 'nosniff', $headers['X-Content-Type-Options'] );
		$this->assertStringContainsString( "frame-ancestors 'none'", $headers['Content-Security-Policy'] );
		$this->assertMatchesRegularExpression( '~script-src [^;]*https://cdn\.jsdelivr\.net~', $headers['Content-Security-Policy'] );
		$this->assertMatchesRegularExpression( '~form-action [^;]*https://checkout\.stripe\.com~', $headers['Content-Security-Policy'] );
	}

	public function testHstsIsForHttpsAndCanBeTurnedOff(): void
	{
		$hsts = fn( array $security, bool $https ): ?string => SecurityHeaders::fromSettings( $this->settings( $security ), $https )['Strict-Transport-Security'] ?? null;

		$this->assertNull( $hsts( [], false ) );
		$this->assertSame( 'max-age=31536000', $hsts( [], true ) );
		$this->assertSame( 'max-age=300', $hsts( [ 'hsts_max_age' => 300 ], true ) );
		$this->assertNull( $hsts( [ 'hsts_max_age' => 0 ], true ) );
	}

	public function testASiteAddsItsOwnSources(): void
	{
		$policy = SecurityHeaders::fromSettings( $this->settings( [ 'csp_sources' => [
			'script-src'      => 'https://a.test  https://b.test',
			'form-action'     => [ 'https://pay.test', "'self'" ],
			'frame-ancestors' => 'https://partner.test',
			'media-src'       => 'https://video.test',
			'img-src'         => '',
		] ] ), false )['Content-Security-Policy'];

		$this->assertMatchesRegularExpression( '~script-src [^;]*https://cdn\.jsdelivr\.net [^;]*https://a\.test https://b\.test;~', $policy );
		$this->assertStringContainsString( "form-action 'self' https://checkout.stripe.com https://pay.test;", $policy );
		$this->assertStringContainsString( 'frame-ancestors https://partner.test', $policy );
		$this->assertStringContainsString( "media-src 'self' https://video.test", $policy );
		$this->assertStringContainsString( "img-src 'self' data: https:;", $policy );
	}

	public function testASettingReplacesAHeaderAndABlankOneDoesNot(): void
	{
		$headers = SecurityHeaders::fromSettings( $this->settings( [
			'content_security_policy' => "default-src 'self'",
			'frame_options'           => 'SAMEORIGIN',
			'referrer_policy'         => '',
		] ), false );

		$this->assertSame( "default-src 'self'", $headers['Content-Security-Policy'] );
		$this->assertSame( 'SAMEORIGIN', $headers['X-Frame-Options'] );
		$this->assertSame( 'strict-origin-when-cross-origin', $headers['Referrer-Policy'] );
	}
}
