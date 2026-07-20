<?php

namespace WebVTT\Tests\Unit\DOM;

use PHPUnit\Framework\TestCase;
use WebVTT\DOM\Enums\Scroll;
use WebVTT\DOM\VttRegion;
use WebVTT\Validation\CallbackValidationReporter;

class VttRegionTest extends TestCase {

	public function testValidationWarnings() {
		$warnings = [];
		$region = new VttRegion();
		$region->setReporter( new CallbackValidationReporter( static function ( $message ) use ( &$warnings ) {
			$warnings[] = $message;
		} ) );

		$region->setId( "bad --> id" );
		$this->assertCount( 1, $warnings );
		$this->assertStringContainsString( "substring \"-->\"", $warnings[0] );

		$warnings = [];
		$region->setWidth( 101 );
		$this->assertCount( 1, $warnings );
		$this->assertEquals( 100, $region->getWidth() );

		$warnings = [];
		$region->setLines( -1 );
		$this->assertCount( 1, $warnings );
		$this->assertEquals( 3, $region->getLines() );

		$warnings = [];
		$region->setRegionAnchorX( 101 );
		$this->assertCount( 1, $warnings );
		$this->assertSame( 0.0, $region->getRegionAnchorX() );

		$warnings = [];
		try {
			// Test invalid value
			$region->setScroll( 'invalid' );
			$this->fail( "Expected TypeError for string 'invalid' on setScroll" );
		} catch ( \TypeError $e ) {
			// Expected
		}
		$this->assertCount( 0, $warnings );

		// Test valid enum value
		$region->setScroll( Scroll::NONE );
		$this->assertCount( 0, $warnings );
		$this->assertSame( Scroll::NONE, $region->getScroll() );
	}

	public function testToVtt() {
		$region = new VttRegion();
		$region->setId( "test-region" );
		$region->setWidth( 50 );
		$region->setLines( 5 );
		$region->setScroll( Scroll::UP );

		$vtt = $region->toVtt();
		$this->assertStringContainsString( "REGION", $vtt );
		$this->assertStringContainsString( "id:test-region", $vtt );
		$this->assertStringContainsString( "width:50%", $vtt );
		$this->assertStringContainsString( "lines:5", $vtt );
		$this->assertStringContainsString( "scroll:up", $vtt );
	}
}
