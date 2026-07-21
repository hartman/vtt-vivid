<?php

namespace WebVTT\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WebVTT\DOM\Enums\Align;
use WebVTT\DOM\VttCue;
use WebVTT\DOM\VttFile;
use WebVTT\DOM\VttNote;
use WebVTT\DOM\VttRegion;
use WebVTT\DOM\VttStyle;
use WebVTT\VttReader;
use WebVTT\VttWriter;

class VttFileWriterTest extends TestCase {

	public function testGetContentBasic() {
		$vttFile = new VttFile();
		$cue = new VttCue( 0, 10, "Hello world" );
		$vttFile->addBlock( $cue );

		$writer = new VttWriter( $vttFile );
		$content = $writer->getContent();

		$this->assertStringContainsString( "WEBVTT", $content );
		$this->assertStringContainsString( "00:00:00.000 --> 00:00:10.000", $content );
		$this->assertStringContainsString( "Hello world", $content );
	}

	public function testGetContentComplex() {
		$vttFile = new VttFile();

		$note = new VttNote( "This is a note" );
		$vttFile->addBlock( $note );

		$region = new VttRegion();
		$region->setId( "reg1" );
		$region->setWidth( 50 );
		$vttFile->addBlock( $region );

		$style = new VttStyle( "::cue { color: red; }" );
		$vttFile->addBlock( $style );

		$cue = new VttCue( 1.5, 5.25, "Cue text" );
		$cue->setId( "cue1" );
		$cue->setAlign( Align::LEFT );
		$vttFile->addBlock( $cue );

		$writer = new VttWriter( $vttFile );
		$content = $writer->getContent();

		$this->assertStringContainsString( "NOTE This is a note", $content );
		$this->assertStringContainsString( "REGION", $content );
		$this->assertStringContainsString( "id:reg1", $content );
		$this->assertStringContainsString( "width:50%", $content );
		$this->assertStringContainsString( "STYLE", $content );
		$this->assertStringContainsString( "::cue { color: red; }", $content );
		$this->assertStringContainsString( "cue1", $content );
		$this->assertStringContainsString( "00:00:01.500 --> 00:00:05.250 align:left", $content );
		$this->assertStringContainsString( "Cue text", $content );
	}

	public function testStyleEscaping() {
		$vttFile = new VttFile();
		$style = new VttStyle( "::cue { content: '-->'; }" );
		$vttFile->addBlock( $style );

		$writer = new VttWriter( $vttFile );
		$content = $writer->getContent();

		$this->assertStringContainsString( "::cue { content: '--\>'; }", $content );
	}

	public function testPercentageLinePositionRetainsPercentSignOnWrite() {
		// `line:90%` (snapToLines=false) is a percentage position, which is
		// semantically distinct from `line:90` (a line number). The percent
		// sign must survive a read/write round-trip or the setting silently
		// changes meaning.
		$reader = VttReader::fromString(
			"WEBVTT\n\n00:00:01.000 --> 00:00:04.000 line:90%\nHello\n"
		);
		$reader->parse();
		$cue = $reader->getVTTFile()->getCues()[0];
		$this->assertFalse( $cue->getSnapToLines() );

		$content = ( new VttWriter( $reader->getVTTFile() ) )->getContent();

		$this->assertStringContainsString( 'line:90%', $content );
	}

	public function testUnsetPositionAlignIsNotWrittenOnWrite() {
		// When `position` is set without an explicit alignment, the parser
		// resolves positionAlign from `align` (per the spec's "auto"
		// resolution) rather than leaving it as PositionAlign::AUTO. The
		// writer must recognise that implied value and omit it, or every
		// `position:N%` cue gains a spurious explicit alignment on write.
		$reader = VttReader::fromString(
			"WEBVTT\n\n00:00:01.000 --> 00:00:04.000 position:80%\nHello\n"
		);
		$reader->parse();
		$cue = $reader->getVTTFile()->getCues()[0];
		$this->assertSame( Align::CENTER, $cue->getAlign() );

		$content = ( new VttWriter( $reader->getVTTFile() ) )->getContent();

		$this->assertStringContainsString( 'position:80%', $content );
		$this->assertStringNotContainsString( 'position:80%,center', $content );
	}

	public function testWebvttHeaderDescriptionRoundTripsOnWrite() {
		// The optional free-text after "WEBVTT" on the signature line is legal
		// per the grammar and is sometimes used as a human-readable file
		// description; it must survive a read/write round-trip rather than
		// being silently discarded.
		$reader = VttReader::fromString(
			"WEBVTT - Advanced Features Demo\n\n00:00:01.000 --> 00:00:04.000\nHello\n"
		);
		$reader->parse();
		$this->assertSame( '- Advanced Features Demo', $reader->getVTTFile()->getDescription() );

		$content = ( new VttWriter( $reader->getVTTFile() ) )->getContent();

		$this->assertStringContainsString( "WEBVTT - Advanced Features Demo\n", $content );
	}

	public function testWebvttHeaderDescriptionIsOmittedWhenAbsent() {
		$vttFile = new VttFile();
		$vttFile->addBlock( new VttCue( 0, 10, "Hello world" ) );

		$content = ( new VttWriter( $vttFile ) )->getContent();

		$this->assertStringStartsWith( "WEBVTT\n", $content );
	}

	public function testCueTextBlankLineIsCollapsedOnWrite() {
		$vttFile = new VttFile();
		// A blank line inside cue text would terminate the cue block and orphan
		// the remaining text; WebVTT has no escape for a literal blank line, so
		// it's collapsed to a single line break on write instead of corrupting
		// the file.
		$vttFile->addBlock( new VttCue( 0, 5, "first line\n\nsecond line" ) );

		$content = ( new VttWriter( $vttFile ) )->getContent();

		$reader = VttReader::fromString( $content );
		$reader->parse();
		$cues = $reader->getVTTFile()->getCues();

		$this->assertCount( 1, $cues );
		$this->assertSame( "first line\nsecond line", $cues[0]->getText() );
	}

	public function testCueTextArrowIsEscapedOnWrite() {
		$vttFile = new VttFile();
		// Per the WebVTT cue text loop, any line containing "-->" ends the cue,
		// regardless of what precedes it, so it must be escaped the same way as
		// in VttStyle to avoid truncating the cue and orphaning later lines.
		$vttFile->addBlock( new VttCue( 0, 5, "line one\n5 --> 10 points\nline three" ) );

		$content = ( new VttWriter( $vttFile ) )->getContent();

		$reader = VttReader::fromString( $content );
		$reader->parse();
		$cues = $reader->getVTTFile()->getCues();

		$this->assertCount( 1, $cues );
		$this->assertSame( "line one\n5 --\\> 10 points\nline three", $cues[0]->getText() );
	}

	public function testArrowInCueTextEndsCueRegardlessOfLeadingDigit() {
		// Per the WebVTT spec's cue text loop, any line containing "-->" ends
		// the current cue, not just ones starting with a digit. This is about
		// hand-authored (or otherwise non-escaped) content read directly, as
		// opposed to content produced by VttWriter, which always escapes it.
		$vtt = "WEBVTT\n\n00:00:00.000 --> 00:00:05.000\n"
			. "Alice: What's the score?\nBob: score: 3 --> 5, we're winning!\n";

		$reader = VttReader::fromString( $vtt );
		$reader->parse();
		$cues = $reader->getVTTFile()->getCues();

		$this->assertCount( 1, $cues );
		$this->assertSame( "Alice: What's the score?", $cues[0]->getText() );
	}

	public function testCueTextLeadingBlankLineIsTrimmedOnWrite() {
		// A leading line break in cue text abuts the line break already written
		// after the timing line, forming a blank line that ends the cue before
		// any text is collected, orphaning what follows.
		$vttFile = new VttFile();
		$vttFile->addBlock( new VttCue( 0, 5, "\nsecond line" ) );

		$content = ( new VttWriter( $vttFile ) )->getContent();

		$reader = VttReader::fromString( $content );
		$reader->parse();
		$cues = $reader->getVTTFile()->getCues();

		$this->assertCount( 1, $cues );
		$this->assertSame( "second line", $cues[0]->getText() );
	}

	public function testCueIdentifierIsSanitizedOnWrite() {
		// A cue identifier is a single line per the WebVTT grammar and must not
		// contain "-->"; either would be misread as the start of the cue's
		// timing line and silently drop the whole cue on re-parse.
		$vttFile = new VttFile();
		$cue = new VttCue( 0, 5, "Hello" );
		$cue->setId( "intro --> scene" );
		$vttFile->addBlock( $cue );

		$content = ( new VttWriter( $vttFile ) )->getContent();

		$reader = VttReader::fromString( $content );
		$reader->parse();
		$cues = $reader->getVTTFile()->getCues();

		$this->assertCount( 1, $cues );
		$this->assertSame( "intro --\\> scene", $cues[0]->getId() );
		$this->assertSame( "Hello", $cues[0]->getText() );
	}

	public function testCueIdentifierLineBreakIsReplacedOnWrite() {
		$vttFile = new VttFile();
		$cue = new VttCue( 0, 5, "Hello" );
		$cue->setId( "line1\nline2" );
		$vttFile->addBlock( $cue );

		$content = ( new VttWriter( $vttFile ) )->getContent();

		$reader = VttReader::fromString( $content );
		$reader->parse();
		$cues = $reader->getVTTFile()->getCues();

		$this->assertCount( 1, $cues );
		$this->assertSame( "line1 line2", $cues[0]->getId() );
	}

	public function testNoteLeadingBlankLineIsTrimmedOnWrite() {
		// A leading line break becomes a blank line once concatenated with the
		// "NOTE" header, which ends the block instantly and drops the rest of
		// the content.
		$vttFile = new VttFile();
		$vttFile->addBlock( new VttNote( "\nactual text" ) );

		$content = ( new VttWriter( $vttFile ) )->getContent();

		$reader = VttReader::fromString( $content );
		$reader->parse();
		$notes = $reader->getVTTFile()->getNotes();

		$this->assertCount( 1, $notes );
		$this->assertSame( "actual text", $notes[0]->getNote() );
	}

	public function testStyleLeadingBlankLineIsTrimmedOnWrite() {
		// Same hazard as NOTE, but against the "STYLE" header. A trailing block
		// is added so the STYLE block is followed by its required blank-line
		// separator rather than the end of the file.
		$vttFile = new VttFile();
		$vttFile->addBlock( new VttStyle( "\n::cue { color: red; }" ) );
		$vttFile->addBlock( new VttNote( "trailing block" ) );

		$content = ( new VttWriter( $vttFile ) )->getContent();

		$reader = VttReader::fromString( $content );
		$reader->parse();
		$styles = $reader->getVTTFile()->getStylesheets();

		$this->assertCount( 1, $styles );
		$this->assertSame( "::cue { color: red; }", $styles[0]->getStyle() );
	}

	public function testRegionIdentifierIsSanitizedOnWrite() {
		// A region identifier must not contain "-->" per the WebVTT grammar.
		$vttFile = new VttFile();
		$region = new VttRegion();
		$region->setId( "reg-->1" );
		$vttFile->addBlock( $region );

		$content = ( new VttWriter( $vttFile ) )->getContent();

		$reader = VttReader::fromString( $content );
		$reader->parse();
		$regions = $reader->getVTTFile()->getRegions();

		$this->assertCount( 1, $regions );
		$this->assertSame( "reg--\\>1", $regions[0]->getId() );
	}
}
