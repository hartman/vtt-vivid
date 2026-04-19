<?php

namespace WebVTT\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WebVTT\DOM\Enums\Align;
use WebVTT\DOM\VttCue;
use WebVTT\DOM\VttFile;
use WebVTT\DOM\VttNote;
use WebVTT\DOM\VttRegion;
use WebVTT\DOM\VttStyle;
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
}
