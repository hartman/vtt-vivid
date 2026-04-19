<?php

namespace WebVTT\Tests\Unit\DOM;

use PHPUnit\Framework\TestCase;
use WebVTT\DOM\Enums\Direction;
use WebVTT\DOM\VttCue;
use WebVTT\Validation\CallbackValidationReporter;

class VttCueTest extends TestCase {

	public function testValidationWarnings() {
		$warnings = [];
		$cue = new VttCue( 0, 10, 'Hello' );
		$cue->setReporter( new CallbackValidationReporter( static function ( $message ) use ( &$warnings ) {
			$warnings[] = $message;
		} ) );

		// Debug output to verify reporter state
		$this->assertNotNull( $cue->getReporter(), 'Reporter should not be null after being set.' );

		$cue->setId( 'bad --> id' );
		$this->assertCount( 1, $warnings );
		$this->assertStringContainsString( "substring \"-->\"", $warnings[0] );

		$warnings = [];
		$cue->setId( "bad \0 id" );
		$this->assertCount( 1, $warnings );
		$this->assertStringContainsString( 'null character', $warnings[0] );

		$warnings = [];
		$cue->setId( "bad \n id" );
		$this->assertCount( 1, $warnings );
		$this->assertStringContainsString( 'line breaks', $warnings[0] );

		$warnings = [];
		$cue->setText( "bad \0 text" );
		$this->assertCount( 1, $warnings );
		$this->assertStringContainsString( 'null character', $warnings[0] );

		$warnings = [];
		$cue->setText( 'bad --> text' );
		$this->assertCount( 1, $warnings );
		$this->assertStringContainsString( "substring \"-->\"", $warnings[0] );

		$warnings = [];
		$cue->setStartTime( -1 );
		$this->assertCount( 1, $warnings );
		$this->assertSame( 0.0, $cue->getStartTime() );

		$warnings = [];
		$cue->setEndTime( -1 );
		$this->assertCount( 1, $warnings );
		$this->assertSame( 0.0, $cue->getEndTime() );

		$warnings = [];
		try {
			/** @noinspection PhpParamsInspection */
			$cue->setVertical( 'invalid' ); // Simulate invalid value
			$this->fail( "Expected TypeError for invalid value on setVertical" );
		} catch ( \TypeError $e ) {
			// Expected
		}
		$this->assertCount( 0, $warnings );
		$this->assertSame( Direction::HORIZONTAL, $cue->getVertical() );

		$warnings = [];
		$cue->setLine( 'invalid' );
		$this->assertCount( 1, $warnings );
		$this->assertEquals( VttCue::LINE_AUTO, $cue->getLine() );

		$warnings = [];
		$cue->setPosition( 101 );
		$this->assertCount( 1, $warnings );
		$this->assertEquals( VttCue::POSITION_AUTO, $cue->getPosition() );

		$warnings = [];
		$cue->setSize( -1 );
		$this->assertCount( 1, $warnings );
		$this->assertEquals( 100, $cue->getSize() );
	}

	public function testLineAllowsNegative() {
		$cue = new VttCue( 0, 10, 'Text' );
		$cue->setLine( -5 );
		$this->assertEquals( -5.0, $cue->getLine() );
	}
}
