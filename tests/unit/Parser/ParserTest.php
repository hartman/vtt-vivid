<?php

namespace WebVTT\Tests\Unit\Parser;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use WebVTT\Parser\Parser;
use WebVTT\Parser\ParserState;

class ParserTest extends TestCase {

	public function test__construct() {
		$parser = new Parser();
		$this->assertInstanceOf( Parser::class, $parser );
	}

	#[DataProvider( 'headerProvider' )]
	public function testParseHeader( $vtt, $valid ): void {
		$parser = new Parser();
		$parser->setStrict( true );
		if ( !$valid && $vtt !== "" && $vtt !== "WEBVTT" && $vtt !== "WEB" ) {
			$this->expectException( \Exception::class );
		}
		$parser->parse( $vtt );
		$this->assertEquals( $valid, $parser->state === ParserState::HEADER );
	}

	public static function headerProvider() {
		return [
			[ "\xEF\xBB\xBFWEBVTT\n", true ],
			[ "WEBVTT\n", true ],
			[ "WEBVTT\r\n", true ],
			[ "WEBVTT    \r\n", true ],
			[ "WEBVTT  a comment  \r\n", true ],
			[ "", false ],
			[ "WEBVTT", false ],
			[ "WEB", false ],
			[ "WEBVTTnope  \r\n", false ],
		];
	}

	public function testStyleBlockIsFlushedWithoutTrailingBlankLine() {
		// A STYLE block that's the last thing in the file, with no trailing
		// blank line, must still be emitted on flush() like cue/note/region
		// blocks already are; otherwise it's silently dropped.
		$parser = new Parser();
		$stylesheets = [];
		$parser->onStylesheet( static function ( $style ) use ( &$stylesheets ) {
			$stylesheets[] = $style;
		} );

		$parser->parse( "WEBVTT\n\nSTYLE\n::cue { color: red; }\n" );
		$parser->flush();

		$this->assertCount( 1, $stylesheets );
		$this->assertSame( '::cue { color: red; }', $stylesheets[0]->getStyle() );
	}

	public function testNoteBlockSwallowsAdjacentNonBlankLine() {
		// Per spec, a NOTE block consumes lines until a blank line (or EOF).
		// A cue identifier placed directly after a NOTE line, with no blank
		// line in between, must be swallowed into the note rather than parsed
		// as the following cue's id. Firefox terminates the NOTE one line
		// early instead; Chrome, Safari, and Safari TP all get this right.
		$parser = new Parser();
		$cues = [];
		$parser->onCue( static function ( $cue ) use ( &$cues ) {
			$cues[] = $cue;
		} );

		$parser->parse(
			"WEBVTT\n\n" .
			"NOTE this one-liner form should also be ignored\n" .
			"short-timestamp\n" .
			"00:00:00.000 --> 00:00:01.000\n" .
			"Text\n"
		);
		$parser->flush();

		$this->assertCount( 1, $cues );
		$this->assertSame( '', $cues[0]->getId() );
	}
}
