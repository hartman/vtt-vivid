<?php

namespace WebVTT\Tests\Integration;

use PHPUnit\Framework\TestCase;
use WebVTT\Parser\Exceptions\ParsingException;
use WebVTT\Parser\Parser;
use WebVTT\VttReader;

class ValidationWarningTest extends TestCase {
	public function testUnknownCueSettingWarning(): void {
		$vtt = "WEBVTT\n\n00:00:00.000 --> 00:00:01.000 unknown:setting\nCue text";

		$reader = VttReader::fromString( $vtt );
		$reader->parse();

		$this->assertCount( 1, $reader->errors );
		$this->assertStringContainsString( "Unknown cue setting: 'unknown'", $reader->errors[0] );
	}

	public function testInvalidTimestampInNonStrictBlocksWarning(): void {
		$vtt = "WEBVTT\n\n00:00:00.00 --> 00:00:01.00\nCue text";

		// We need to set strict = false on the parser used by VttFileReader
		// But VttFileReader creates its own parser.
		// For this test we can use Parser directly.

		$warnings = [];
		$parser = new Parser();
		$parser->setStrict( false );
		$parser->onValidationWarning( static function ( $warning ) use ( &$warnings ) {
			$warnings[] = $warning;
		} );

		$parser->parse( $vtt );
		$parser->flush();

		$this->assertCount( 2, $warnings );
		$this->assertStringContainsString( "Invalid timestamp format: '00:00:00.00'", $warnings[0] );
		$this->assertStringContainsString( "Invalid timestamp format: '00:00:01.00'", $warnings[1] );
	}

	public function testStyleAfterCueWarning(): void {
		$vtt = "WEBVTT\n\n00:00:00.000 --> 00:00:01.000\nCue text\n\nSTYLE\n::cue { color: red; }";

		$warnings = [];
		$parser = new Parser();
		$parser->onValidationWarning( static function ( $warning ) use ( &$warnings ) {
			$warnings[] = $warning;
		} );

		$parser->parse( $vtt );
		$parser->flush();

		$this->assertCount( 1, $warnings );
		$this->assertStringContainsString( 'Style blocks must precede first cue', $warnings[0] );
	}

	public function testInvalidCueSettingsWarning(): void {
		$vtt = "WEBVTT\n\n00:00:00.000 --> 00:00:01.000 vertical:invalid align:bad\nCue text";

		$warnings = [];
		$parser = new Parser();
		$parser->onValidationWarning( static function ( $warning ) use ( &$warnings ) {
			$warnings[] = $warning;
		} );

		$parser->parse( $vtt );
		$parser->flush();

		$this->assertCount( 2, $warnings );
		$this->assertStringContainsString( "Invalid vertical setting: 'invalid'", $warnings[0] );
		$this->assertStringContainsString( "Invalid alignment setting: 'bad'", $warnings[1] );
	}

	public function testInvalidRegionSettingsWarning(): void {
		$vtt = "WEBVTT\n\nREGION\nid:reg1 width:200% scroll:down\n\n00:00:00.000 --> 00:00:01.000\nCue text";

		$warnings = [];
		$parser = new Parser();
		$parser->onValidationWarning( static function ( $warning ) use ( &$warnings ) {
			$warnings[] = $warning;
		} );

		$parser->parse( $vtt );
		$parser->flush();

		$this->assertCount( 2, $warnings );
		$this->assertStringContainsString( "Invalid region width: '200%'", $warnings[0] );
		$this->assertStringContainsString( "Invalid scroll value: 'down'", $warnings[1] );
	}

	public function testDeprecatedAlignmentWarnings(): void {
		$vtt = "WEBVTT\n\n00:00:00.000 --> 00:00:01.000 align:left position:50%,start\nCue text";

		$warnings = [];
		$parser = new Parser();
		$parser->onValidationWarning( static function ( $warning ) use ( &$warnings ) {
			$warnings[] = $warning;
		} );

		$parser->parse( $vtt );
		$parser->flush();

		$this->assertCount( 2, $warnings );
		$this->assertStringContainsString( "Deprecated alignment keyword used: 'left'", $warnings[0] );
		$this->assertStringContainsString( "Deprecated position alignment keyword used: 'start'", $warnings[1] );
	}

	public function testUnauthorizedCueTextTagWarning(): void {
		$vtt = "WEBVTT\n\n00:00:00.000 --> 00:00:01.000\n"
			. "Text with <script>alert(1)</script> and <div.red>styled div</div>";

		$warnings = [];
		$parser = new Parser();
		$parser->onValidationWarning( static function ( $warning ) use ( &$warnings ) {
			$warnings[] = $warning;
		} );

		// The cue text is validated eagerly at parse time; no need to touch the tree.
		$parser->parse( $vtt );
		$parser->flush();

		$this->assertGreaterThanOrEqual( 2, count( $warnings ) );
		$this->assertStringContainsString( "Unauthorized tag in cue text: <script>", implode( ' ', $warnings ) );
		$this->assertStringContainsString( "Unauthorized tag in cue text: <div.red>", implode( ' ', $warnings ) );
	}

	public function testUnauthorizedCueTextTagThrowsInStrictMode(): void {
		$vtt = "WEBVTT\n\n00:00:00.000 --> 00:00:01.000\nText with <script>alert(1)</script>";

		$parser = new Parser();
		$parser->setStrict( true );

		$this->expectException( ParsingException::class );
		$this->expectExceptionMessage( 'Unauthorized tag in cue text: <script>' );

		$parser->parse( $vtt );
		$parser->flush();
	}
}
