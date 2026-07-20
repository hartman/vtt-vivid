<?php

namespace WebVTT\Tests\Unit\DOM;

use PHPUnit\Framework\TestCase;
use WebVTT\DOM\CueText\ElementNode;
use WebVTT\DOM\CueText\TextNode;
use WebVTT\DOM\Enums\CueTag;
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
			// Simulate invalid value
			$cue->setVertical( 'invalid' );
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

	public function testGetContentNodes() {
		$cue = new VttCue( 0, 10, 'Hello <b>world</b>' );
		$nodes = $cue->getContentNodes();

		$this->assertCount( 2, $nodes );
		$this->assertInstanceOf( TextNode::class, $nodes[0] );
		$this->assertSame( 'Hello ', $nodes[0]->getValue() );
		$this->assertInstanceOf( ElementNode::class, $nodes[1] );
		$this->assertSame( CueTag::BOLD, $nodes[1]->getTag() );

		// Cached until the text changes.
		$this->assertSame( $nodes, $cue->getContentNodes() );

		$cue->setText( 'plain' );
		$reparsed = $cue->getContentNodes();
		$this->assertCount( 1, $reparsed );
		$this->assertSame( 'plain', $reparsed[0]->getValue() );
	}

	public function testToCueTextSerializesTreeWhileGetTextKeepsOriginal() {
		// getText() is verbatim; toCueText() is canonical (unknown tag dropped).
		$cue = new VttCue( 0, 10, 'hi <unknown>x</unknown> <b>bold</b>' );
		$this->assertSame( 'hi <unknown>x</unknown> <b>bold</b>', $cue->getText() );
		$this->assertSame( 'hi x <b>bold</b>', $cue->toCueText() );
	}

	public function testSetContentNodesSerializesToTextAndCaches() {
		$bold = new ElementNode( CueTag::BOLD );
		$bold->appendChild( new TextNode( 'world' ) );
		$nodes = [ new TextNode( 'Hello ' ), $bold ];

		$cue = new VttCue( 0, 10, '' );
		$cue->setContentNodes( $nodes );

		// text is kept consistent with the tree, and the tree is returned as-is.
		$this->assertSame( 'Hello <b>world</b>', $cue->getText() );
		$this->assertSame( $nodes, $cue->getContentNodes() );
	}

	public function testToStringAliasesToVtt() {
		$cue = new VttCue( 1, 2, 'hi' );
		$this->assertInstanceOf( \Stringable::class, $cue );
		$this->assertSame( $cue->toVtt(), (string)$cue );
	}
}
