<?php

namespace WebVTT\Tests\Unit\Parser;

use PHPUnit\Framework\TestCase;
use WebVTT\DOM\Enums\Align;
use WebVTT\DOM\Enums\Direction;
use WebVTT\DOM\Enums\LineAlign;
use WebVTT\DOM\Enums\PositionAlign;
use WebVTT\DOM\VttCue;
use WebVTT\DOM\VttRegion;
use WebVTT\Parser\Settings;
use WebVTT\Parser\SettingsParser;
use WebVTT\Validation\CallbackValidationReporter;

class SettingsParserTest extends TestCase {

	public function testParseCueSettings(): void {
		$cue = new VttCue( 0, 10, "Text" );
		$parser = new SettingsParser();

		$parser->parseCueSettings( "vertical:rl line:50% position:40% size:30% align:start", $cue );

		$this->assertEquals( Direction::RL, $cue->getVertical() );
		$this->assertEquals( 50.0, $cue->getLine() );
		$this->assertFalse( $cue->getSnapToLines() );
		$this->assertEquals( 40.0, $cue->getPosition() );
		$this->assertEquals( 30.0, $cue->getSize() );
		$this->assertEquals( Align::START, $cue->getAlign() );
	}

	public function testParseRegionSettingsList(): void {
		$settings = new Settings();
		$parser = new SettingsParser();

		$parser->parseRegionSettingsList(
			"id:myregion width:50% lines:3 regionanchor:0%,100% viewportanchor:10%,90% scroll:up", $settings
		);

		$this->assertEquals( 'myregion', $settings->get( 'id' ) );
		$this->assertEquals( 50.0, $settings->get( 'width' ) );
		$this->assertEquals( 3, $settings->get( 'lines' ) );
		$this->assertSame( 0.0, $settings->get( 'regionanchorX' ) );
		$this->assertEquals( 100.0, $settings->get( 'regionanchorY' ) );
		$this->assertEquals( 10.0, $settings->get( 'viewportanchorX' ) );
		$this->assertEquals( 90.0, $settings->get( 'viewportanchorY' ) );
	}

	public function testRegionIsDroppedWhenLineSettingIsAlsoPresent(): void {
		// Per spec, a region setting is ignored (the cue renders on its own)
		// if the cue also carries a 'vertical', 'line', or 'size' setting.
		$region = new VttRegion();
		$region->setId( 'r1' );
		$cue = new VttCue( 0, 10, "Text" );
		$parser = new SettingsParser( [ $region ] );

		$parser->parseCueSettings( "region:r1 line:20%", $cue );

		$this->assertNull( $cue->getRegion() );
	}

	public function testRegionIsKeptWhenNoIncompatibleSettingIsPresent(): void {
		$region = new VttRegion();
		$region->setId( 'r1' );
		$cue = new VttCue( 0, 10, "Text" );
		$parser = new SettingsParser( [ $region ] );

		$parser->parseCueSettings( "region:r1", $cue );

		$this->assertSame( $region, $cue->getRegion() );
	}

	public function testCommaSuffixedPositionAlignIsParsed(): void {
		// Chrome discards the whole 'position' setting (falling back to 'auto')
		// when it's given the comma-suffixed alignment form; Firefox, Safari,
		// and Safari TP all parse both parts. Vivid must match the latter.
		$cue = new VttCue( 0, 10, "Text" );
		$parser = new SettingsParser();

		$parser->parseCueSettings( "position:10%,line-left", $cue );

		$this->assertEquals( 10.0, $cue->getPosition() );
		$this->assertEquals( PositionAlign::LINE_LEFT, $cue->getPositionAlign() );
	}

	public function testCommaSuffixedLineAlignIsParsed(): void {
		// Same Chrome-vs-everyone-else gap as position/positionAlign, but for
		// line/lineAlign ('line:50%,end').
		$cue = new VttCue( 0, 10, "Text" );
		$parser = new SettingsParser();

		$parser->parseCueSettings( "line:50%,end", $cue );

		$this->assertEquals( 50.0, $cue->getLine() );
		$this->assertEquals( LineAlign::END, $cue->getLineAlign() );
	}

	public function testCueSettingsValidationWarning(): void {
		$cue = new VttCue( 0, 10, "Text" );
		$warnings = [];
		$reportValidationIssue = static function ( $message ) use ( &$warnings ) {
			$warnings[] = $message;
		};
		$parser = new SettingsParser( [], new CallbackValidationReporter( $reportValidationIssue ) );

		$parser->parseCueSettings( "vertical:invalid align:left", $cue );

		$this->assertCount( 2, $warnings );
		$this->assertStringContainsString( "Invalid vertical setting", $warnings[0] );
		$this->assertStringContainsString( "Deprecated alignment keyword used", $warnings[1] );
	}
}
