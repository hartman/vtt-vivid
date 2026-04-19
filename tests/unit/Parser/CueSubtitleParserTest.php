<?php

namespace WebVTT\Tests\Unit\Parser;

use PHPUnit\Framework\TestCase;
use WebVTT\Parser\CueSubtitleParser;
use WebVTT\Validation\CallbackValidationReporter;

class CueSubtitleParserTest extends TestCase {
	public function testValidateWithPlainText(): void {
		$validator = new CueSubtitleParser();
		$this->assertTrue( $validator->validate( "Simple text" ) );
	}

	public function testValidateWithAllowedTags(): void {
		$validator = new CueSubtitleParser();
		$this->assertTrue( $validator->validate( "<b>Bold</b> <i>Italic</i> <u>Underline</u>" ) );
		$this->assertTrue( $validator->validate( "<c.red>Class</c> <v Speaker>Voice</v> <lang en>Lang</lang>" ) );
		$this->assertTrue( $validator->validate( "<ruby>Ruby<rt>RT</rt></ruby>" ) );
	}

	public function testValidateWithTimestamp(): void {
		$validator = new CueSubtitleParser();
		$this->assertTrue( $validator->validate( "Text <00:00:01.000> more text" ) );
	}

	public function testValidateWithUnauthorizedTag(): void {
		$warnings = [];
		$validator = new CueSubtitleParser( new CallbackValidationReporter( static function ( $message ) use ( &$warnings ) {
			$warnings[] = $message;
		} ) );

		$this->assertFalse( $validator->validate( "Text with <script>alert(1)</script> tag" ) );
		$this->assertCount( 2, $warnings );
		$this->assertEquals( "Unauthorized tag in cue text: <script>", $warnings[0] );
		$this->assertEquals( "Unauthorized closing tag in cue text: </script>", $warnings[1] );
	}

	public function testValidateWithClosingTags(): void {
		$validator = new CueSubtitleParser();
		$this->assertTrue( $validator->validate( "<b></b><i></i><u></u><c></c><v Speaker></v><lang en></lang><ruby><rt></rt></ruby>" ) );
	}

	public function testValidateWithNestedTags(): void {
		$validator = new CueSubtitleParser();
		$this->assertTrue( $validator->validate( "<v Speaker><b><i>Nested</i></b></v>" ) );
	}

	public function testValidateWithInvalidAnnotations(): void {
		$warnings = [];
		$validator = new CueSubtitleParser( new CallbackValidationReporter( static function ( $message ) use ( &$warnings ) {
			$warnings[] = $message;
		} ) );

		// <c> with space instead of dot
		// The validator now reports "Invalid annotation for tag <c>: class="red""
		$this->assertFalse( $validator->validate( "<c class=\"red\">Text</c>" ) );
		$this->assertContains( "Invalid annotation for tag <c>: class=\"red\"", $warnings );
		$warnings = [];

		// <v> with dots (should be interpreted as classes if they follow 'v', but <v> expects voice name after space)
		// Actually <v.class Speaker> is valid in some interpretations but let's check spec.
		// Spec says: "A WebVTT cue voice span consists of ... start tag 'v' that requires an annotation; the annotation represents the name of the voice."
		// It doesn't explicitly say it CANNOT have classes, but usually it's <v Speaker>.

		// Let's test <lang> without language tag
		$this->assertFalse( $validator->validate( "<lang>Text</lang>" ) );
		$this->assertContains( "Missing language annotation for tag <lang>", $warnings );
		$warnings = [];

		// Invalid class name (e.g. starting with something not allowed? Spec says "immediately follow the period")
		$this->assertFalse( $validator->validate( "<c.>Text</c>" ) );
		$this->assertContains( "Invalid class name in tag <c.>", $warnings );
		$warnings = [];

		// Valid class and annotation
		$this->assertTrue( $validator->validate( "<v.class1.class2 Speaker Name>Text</v>" ) );
		$this->assertTrue( $validator->validate( "<lang en-US.someclass>Text</lang>" ) );
	}

	public function testValidateColorClasses(): void {
		$warnings = [];
		$validator = new CueSubtitleParser( new CallbackValidationReporter( static function ( $message ) use ( &$warnings ) {
			$warnings[] = $message;
		} ) );

		// Valid color classes
		$this->assertTrue( $validator->validate( "<c.red>Red</c>" ) );
		$this->assertTrue( $validator->validate( "<c.lime>Lime</c>" ) );
		$this->assertTrue( $validator->validate( "<c.bg_blue>Blue Background</c>" ) );
		$this->assertTrue( $validator->validate( "<c.red.bg_yellow>Red on Yellow</c>" ) );

		// Invalid color classes
		$this->assertFalse( $validator->validate( "<c.green>Green should be lime</c>" ) );
		$this->assertContains( "Unrecognized color class 'green' in tag <c.green>. Did you mean 'lime'?", $warnings );
		$warnings = [];

		$this->assertFalse( $validator->validate( "<c.bg_purple>Purple BG is not standard</c>" ) );
		$this->assertContains( "Unrecognized background color class 'bg_purple' in tag <c.bg_purple>", $warnings );
		$warnings = [];

		// Mixing standard and non-standard
		$this->assertFalse( $validator->validate( "<c.red.maroon>Red and Maroon</c>" ) );
		$this->assertContains( "Unrecognized color class 'maroon' in tag <c.red.maroon>. Did you mean 'one of the 8 standard colors'?", $warnings );
	}

	public function testValidateWithUnclosedVoiceTag(): void {
		$warnings = [];
		$validator = new CueSubtitleParser( new CallbackValidationReporter( static function ( $message ) use ( &$warnings ) {
			$warnings[] = $message;
		} ) );

		// Unclosed <v> tag (should be valid per spec)
		$this->assertTrue( $validator->validate( "<v Speaker>Text" ) );
		$this->assertEmpty( $warnings );
	}
}
