<?php

namespace WebVTT\Tests\Integration;

use PHPUnit\Framework\Attributes\DataProvider;

class CueSettingsTest extends WebVttTestCase {

	#[DataProvider( 'alignCueSettingsDataProvider' )]
	public function testAlignCueSetting( $inputFile, $expectedOutput, $type = self::COMPLIANT ): void {
		$this->parserTest( $inputFile, $expectedOutput, $type );
	}

	/**
	 * @return array
	 */
	public static function alignCueSettingsDataProvider(): array {
		return [
			[ 'cue-settings/align/bad-align.vtt', 'cue-settings/align/bad-align.json', self::RECOVERABLE ],
			[ 'cue-settings/align/bad-delimiter.vtt', 'cue-settings/align/bad-align.json', self::COMPLIANT ],
			[ 'cue-settings/align/bogus-value.vtt', 'cue-settings/align/bad-align.json', self::RECOVERABLE ],
			[ 'cue-settings/align/capital-keyword.vtt', 'cue-settings/align/bad-align.json', self::RECOVERABLE ],
			[ 'cue-settings/align/keyword-end.vtt', 'cue-settings/align/keyword-end.json', self::COMPLIANT ],
			[ 'cue-settings/align/keyword-left.vtt', 'cue-settings/align/keyword-left.json', self::RECOVERABLE ],
			[ 'cue-settings/align/keyword-middle.vtt', 'cue-settings/align/keyword-middle.json', self::RECOVERABLE ],
			[ 'cue-settings/align/keyword-center.vtt', 'cue-settings/align/keyword-center.json', self::COMPLIANT ],
			[ 'cue-settings/align/keyword-right.vtt', 'cue-settings/align/keyword-right.json', self::RECOVERABLE ],
			[ 'cue-settings/align/keyword-start.vtt', 'cue-settings/align/keyword-start.json', self::COMPLIANT ],
			[ 'cue-settings/align/no-value.vtt', 'cue-settings/align/bad-align.json', self::RECOVERABLE ],
			[ 'cue-settings/align/space-after-delimiter.vtt', 'cue-settings/align/bad-align.json', self::RECOVERABLE ],
			[ 'cue-settings/align/space-before-delimiter.vtt', 'cue-settings/align/bad-align.json', self::RECOVERABLE ],
		];
	}

	#[DataProvider( 'lineCueSettingsDataProvider' )]
	public function testLineCueSettings( $inputFile, $expectedOutput, $type = self::COMPLIANT ): void {
		$this->parserTest( $inputFile, $expectedOutput, $type );
	}

	/**
	 * @return array
	 */
	public static function lineCueSettingsDataProvider(): array {
		return [
			[ 'cue-settings/line/bad-delimiter.vtt', 'cue-settings/line/bad-line.json', self::COMPLIANT ],
			[ 'cue-settings/line/bad-line-align.vtt', 'cue-settings/line/bad-line-align.json', self::RECOVERABLE ],
			[ 'cue-settings/line/bad-line.vtt', 'cue-settings/line/bad-line.json', self::RECOVERABLE ],
			[ 'cue-settings/line/bogus-value.vtt', 'cue-settings/line/bad-line.json', self::RECOVERABLE ],
			[ 'cue-settings/line/dash-in-value.vtt', 'cue-settings/line/bad-line.json', self::RECOVERABLE ],
			[ 'cue-settings/line/decimal-percent.vtt', 'cue-settings/line/decimal-percent.json', self::COMPLIANT ],
			[ 'cue-settings/line/integer-value.vtt', 'cue-settings/line/integer-value.json', self::COMPLIANT ],
			[
				'cue-settings/line/large-integer-value.vtt',
				'cue-settings/line/large-integer-value.json',
				self::COMPLIANT,
			],
			[ 'cue-settings/line/line-end-align.vtt', 'cue-settings/line/line-end-align.json', self::COMPLIANT ],
			[ 'cue-settings/line/line-start-align.vtt', 'cue-settings/line/line-start-align.json', self::COMPLIANT ],
			[
				'cue-settings/line/negative-integer-value.vtt',
				'cue-settings/line/negative-integer-value.json',
				self::COMPLIANT,
			],
			[ 'cue-settings/line/negative-percent-value.vtt', 'cue-settings/line/bad-line.json', self::RECOVERABLE ],
			[ 'cue-settings/line/negative-zeros.vtt', 'cue-settings/line/negative-zeros.json', self::COMPLIANT ],
			[ 'cue-settings/line/no-value.vtt', 'cue-settings/line/bad-line.json', self::RECOVERABLE ],
			[ 'cue-settings/line/percent-in-value.vtt', 'cue-settings/line/bad-line.json', self::RECOVERABLE ],
			[ 'cue-settings/line/percent-over.vtt', 'cue-settings/line/bad-line.json', self::RECOVERABLE ],
			[ 'cue-settings/line/percent-value.vtt', 'cue-settings/line/percent-value.json', self::COMPLIANT ],
			[ 'cue-settings/line/space-after-delimiter.vtt', 'cue-settings/line/bad-line.json', self::RECOVERABLE ],
			[ 'cue-settings/line/space-before-delimiter.vtt', 'cue-settings/line/bad-line.json', self::RECOVERABLE ],
		];
	}

	#[DataProvider( 'positionCueSettingsDataProvider' )]
	public function testPositionCueSettings( $inputFile, $expectedOutput, $type = self::COMPLIANT ): void {
		$this->parserTest( $inputFile, $expectedOutput, $type );
	}

	/**
	 * @return array
	 */
	public static function positionCueSettingsDataProvider(): array {
		return [
			[ 'cue-settings/position/bad-delimiter.vtt', 'cue-settings/position/bad-position.json', self::COMPLIANT ],
			[
				'cue-settings/position/bad-position-align.vtt',
				'cue-settings/position/bad-position-align.json',
				self::RECOVERABLE,
			],
			[ 'cue-settings/position/bad-position.vtt', 'cue-settings/position/bad-position.json', self::RECOVERABLE ],
			[ 'cue-settings/position/bad-value.vtt', 'cue-settings/position/bad-position.json', self::RECOVERABLE ],
			[ 'cue-settings/position/bogus-value.vtt', 'cue-settings/position/bad-position.json', self::RECOVERABLE ],
			[
				'cue-settings/position/decimal-percent.vtt',
				'cue-settings/position/decimal-percent.json',
				self::COMPLIANT,
			],
			[ 'cue-settings/position/integer-value.vtt', 'cue-settings/position/bad-position.json', self::RECOVERABLE ],
			[
				'cue-settings/position/just-percent-value.vtt',
				'cue-settings/position/bad-position.json',
				self::RECOVERABLE,
			],
			[
				'cue-settings/position/negative-percent-value.vtt',
				'cue-settings/position/bad-position.json',
				self::RECOVERABLE,
			],
			[ 'cue-settings/position/percent-over.vtt', 'cue-settings/position/bad-position.json', self::RECOVERABLE ],
			[ 'cue-settings/position/percent-value.vtt', 'cue-settings/position/percent-value.json', self::COMPLIANT ],
			[
				'cue-settings/position/position-end-align.vtt',
				'cue-settings/position/position-end-align.json',
				self::RECOVERABLE,
			],
			[
				'cue-settings/position/position-start-align.vtt',
				'cue-settings/position/position-start-align.json',
				self::RECOVERABLE,
			],
			[
				'cue-settings/position/space-after-delimiter.vtt',
				'cue-settings/position/bad-position.json',
				self::RECOVERABLE,
			],
			[
				'cue-settings/position/space-before-delimiter.vtt',
				'cue-settings/position/bad-position.json',
				self::RECOVERABLE,
			],
		];
	}

	#[DataProvider( 'regionCueSettingsDataProvider' )]
	public function testRegionCueSettings( $inputFile, $expectedOutput, $type = self::COMPLIANT ): void {
		$this->parserTest( $inputFile, $expectedOutput, $type );
	}

	public static function regionCueSettingsDataProvider(): array {
		return [
			[ 'cue-settings/region/bad-delimiter.vtt', 'cue-settings/region/bad-region.json', self::COMPLIANT ],
			[ 'cue-settings/region/bad-region.vtt', 'cue-settings/region/bad-region.json', self::RECOVERABLE ],
			[ 'cue-settings/region/no-value.vtt', 'cue-settings/region/bad-region.json', self::COMPLIANT ],
			// X not spec compliant
			[ 'cue-settings/region/region-arrows.vtt', 'cue-settings/region/region-arrows.json', self::COMPLIANT ],
			[ 'cue-settings/region/valid.vtt', 'cue-settings/region/valid.json', self::COMPLIANT ],
		];
	}

	#[DataProvider( 'sizeCueSettingsDataProvider' )]
	public function testSizeCueSettings( $inputFile, $expectedOutput, $type = self::COMPLIANT ): void {
		$this->parserTest( $inputFile, $expectedOutput, $type );
	}

	public static function sizeCueSettingsDataProvider(): array {
		return [
			[ 'cue-settings/size/bad-delimiter.vtt', 'cue-settings/size/bad-size.json', self::COMPLIANT ],
			[ 'cue-settings/size/bad-size.vtt', 'cue-settings/size/bad-size.json', self::RECOVERABLE ],
			[ 'cue-settings/size/bogus-value.vtt', 'cue-settings/size/bad-size.json', self::RECOVERABLE ],
			// X
			[ 'cue-settings/size/decimal-percent.vtt', 'cue-settings/size/decimal-percent.json', self::COMPLIANT ],
			[ 'cue-settings/size/integer-value.vtt', 'cue-settings/size/bad-size.json', self::RECOVERABLE ],
			[ 'cue-settings/size/just-percent-value.vtt', 'cue-settings/size/bad-size.json', self::RECOVERABLE ],
			[ 'cue-settings/size/negative-percent-value.vtt', 'cue-settings/size/bad-size.json', self::RECOVERABLE ],
			[ 'cue-settings/size/no-value.vtt', 'cue-settings/size/bad-size.json', self::RECOVERABLE ],
			[ 'cue-settings/size/percent-before-value.vtt', 'cue-settings/size/bad-size.json', self::RECOVERABLE ],
			[ 'cue-settings/size/percent-over.vtt', 'cue-settings/size/bad-size.json', self::RECOVERABLE ],
			[ 'cue-settings/size/percent-value.vtt', 'cue-settings/size/percent-value.json', self::COMPLIANT ],
			[ 'cue-settings/size/space-after-delimiter.vtt', 'cue-settings/size/bad-size.json', self::RECOVERABLE ],
			[ 'cue-settings/size/space-before-delimiter.vtt', 'cue-settings/size/bad-size.json', self::RECOVERABLE ],
		];
	}

	#[DataProvider( 'verticalCueSettingsDataProvider' )]
	public function testVerticalCueSettings( $inputFile, $expectedOutput, $type = self::COMPLIANT ): void {
		$this->parserTest( $inputFile, $expectedOutput, $type );
	}

	public static function verticalCueSettingsDataProvider(): array {
		return [
			[ 'cue-settings/vertical/bogus-value.vtt', 'cue-settings/vertical/bad-vertical.json', self::RECOVERABLE ],
			[
				'cue-settings/vertical/capital-keyword.vtt',
				'cue-settings/vertical/bad-vertical.json',
				self::RECOVERABLE,
			],
			// TODO: Turn back on in https://github.com/mozilla/vtt.js/issues/243
			[
				'cue-settings/vertical/correct-lr-keyword.vtt',
				'cue-settings/vertical/correct-lr-keyword.json',
				self::COMPLIANT,
			],
			// TODO: Turn back on in https://github.com/mozilla/vtt.js/issues/243
			[
				'cue-settings/vertical/correct-rl-keyword.vtt',
				'cue-settings/vertical/correct-rl-keyword.json',
				self::COMPLIANT,
			],
			[
				'cue-settings/vertical/incorrect-delimiter.vtt',
				'cue-settings/vertical/bad-vertical.json',
				self::COMPLIANT,
			],
			[
				'cue-settings/vertical/incorrect-keyword.vtt',
				'cue-settings/vertical/bad-vertical.json',
				self::RECOVERABLE,
			],
			[ 'cue-settings/vertical/no-value.vtt', 'cue-settings/vertical/bad-vertical.json', self::RECOVERABLE ],
			[
				'cue-settings/vertical/space-after-delimiter.vtt',
				'cue-settings/vertical/bad-vertical.json',
				self::RECOVERABLE,
			],
			[
				'cue-settings/vertical/space-before-delimiter.vtt',
				'cue-settings/vertical/bad-vertical.json',
				self::RECOVERABLE,
			],
		];
	}
}
