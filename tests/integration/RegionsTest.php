<?php

namespace WebVTT\Tests\Integration;

use PHPUnit\Framework\Attributes\DataProvider;

class RegionsTest extends WebVttTestCase {

	#[DataProvider( 'regionsDataProvider' )]
	public function testRegions( $inputFile, $expectedOutput, $type = self::COMPLIANT ): void {
		$this->parserTest( $inputFile, $expectedOutput, $type );
	}

	public static function regionsDataProvider(): array {
		return [
			[ 'regions/good-region.vtt', 'regions/good-region.json', self::COMPLIANT ],
			[ 'regions/good-region-with-whitespace.vtt', 'regions/good-region.json', self::COMPLIANT ],
			[ 'regions/bad-region-after-header.vtt', 'regions/bad-region.json', self::COMPLIANT ],
			[ 'regions/incorrect-setting-delimiter.vtt', 'regions/bad-region.json', self::COMPLIANT ],
			[ 'regions/space-before-setting-delimiter.vtt', 'regions/bad-region.json', self::RECOVERABLE ],
			[ 'regions/space-after-setting-delimiter.vtt', 'regions/bad-region.json', self::COMPLIANT ],
			[ 'regions/multiple-settings.vtt', 'regions/good-region-multiple-settings.json', self::COMPLIANT ],
			[ 'regions/multiple-settings-one-line.vtt', 'regions/good-region-multiple-settings.json', self::COMPLIANT ],
			[
				'regions/multiple-settings-tab-separation.vtt',
				'regions/good-region-multiple-settings.json',
				self::COMPLIANT,
			],
			[
				'regions/multiple-settings-multiple-separators.vtt',
				'regions/good-region-multiple-settings.json',
				self::COMPLIANT,
			],
			[ 'regions/region-after-cue.vtt', 'regions/region-after-cue.json', self::RECOVERABLE ],
		];
	}

	#[DataProvider( 'regionIdDataProvider' )]
	public function testRegionIds( $inputFile, $expectedOutput, $type = self::COMPLIANT ): void {
		$this->parserTest( $inputFile, $expectedOutput, $type );
	}

	public static function regionIdDataProvider(): array {
		return [
			[ 'regions/id/arrows.vtt', 'regions/id/arrows.json', self::COMPLIANT ],
			[ 'regions/id/correct.vtt', 'regions/id/correct.json', self::COMPLIANT ],
			[ 'regions/id/no-value.vtt', 'regions/id/bad-id.json', self::COMPLIANT ],
			[ 'regions/id/space-in-id.vtt', 'regions/id/bad-id.json', self::RECOVERABLE ],
		];
	}

	#[DataProvider( 'regionLinesDataProvider' )]
	public function testRegionLines( $inputFile, $expectedOutput, $type = self::COMPLIANT ): void {
		$this->parserTest( $inputFile, $expectedOutput, $type );
	}

	public static function regionLinesDataProvider(): array {
		return [
			[ 'regions/lines/correct.vtt', 'regions/lines/correct.json', self::COMPLIANT ],
			[ 'regions/lines/decimal-value.vtt', 'regions/lines/bad-line.json', self::RECOVERABLE ],
			[ 'regions/lines/letter-in-value.vtt', 'regions/lines/bad-line.json', self::RECOVERABLE ],
		];
	}

	#[DataProvider( 'regionAnchorsDataProvider' )]
	public function testRegionAnchors( $inputFile, $expectedOutput, $type = self::COMPLIANT ): void {
		$this->parserTest( $inputFile, $expectedOutput, $type );
	}

	public static function regionAnchorsDataProvider(): array {
		return [
			[ 'regions/regionanchor/correct.vtt', 'regions/regionanchor/correct.json', self::COMPLIANT ],
			[
				'regions/regionanchor/letter-in-value.vtt',
				'regions/regionanchor/bad-regionanchor.json',
				self::RECOVERABLE,
			],
			[
				'regions/regionanchor/negative-percent.vtt',
				'regions/regionanchor/bad-regionanchor.json',
				self::RECOVERABLE,
			],
			[ 'regions/regionanchor/no-comma.vtt', 'regions/regionanchor/bad-regionanchor.json', self::RECOVERABLE ],
			[ 'regions/regionanchor/no-percent.vtt', 'regions/regionanchor/bad-regionanchor.json', self::RECOVERABLE ],
			[
				'regions/regionanchor/percent-at-front.vtt',
				'regions/regionanchor/bad-regionanchor.json',
				self::RECOVERABLE,
			],
			[
				'regions/regionanchor/percent-over.vtt',
				'regions/regionanchor/bad-regionanchor.json',
				self::RECOVERABLE,
			],
			[ 'regions/regionanchor/two-periods.vtt', 'regions/regionanchor/bad-regionanchor.json', self::RECOVERABLE ],
			[
				'regions/regionanchor/space-after-delimiter.vtt',
				'regions/regionanchor/bad-regionanchor.json',
				self::RECOVERABLE,
			],
			[
				'regions/regionanchor/space-before-delimiter.vtt',
				'regions/regionanchor/bad-regionanchor.json',
				self::RECOVERABLE,
			],
		];
	}

	#[DataProvider( 'regionScrollDataProvider' )]
	public function testRegionScroll( $inputFile, $expectedOutput, $type = self::COMPLIANT ): void {
		$this->parserTest( $inputFile, $expectedOutput, $type );
	}

	public static function regionScrollDataProvider(): array {
		return [
			[ 'regions/scroll/correct.vtt', 'regions/scroll/correct.json', self::COMPLIANT ],
			[ 'regions/scroll/bogus-value.vtt', 'regions/scroll/bad-scroll.json', self::RECOVERABLE ],
			[ 'regions/scroll/empty-value.vtt', 'regions/scroll/bad-scroll.json', self::RECOVERABLE ],
		];
	}

	#[DataProvider( 'regionViewportAnchorDataProvider' )]
	public function testRegionViewportAnchor( $inputFile, $expectedOutput, $type = self::COMPLIANT ): void {
		$this->parserTest( $inputFile, $expectedOutput, $type );
	}

	public static function regionViewportAnchorDataProvider(): array {
		return [
			[ 'regions/viewportanchor/correct.vtt', 'regions/viewportanchor/correct.json', self::COMPLIANT ],
			[
				'regions/viewportanchor/letter-in-value.vtt',
				'regions/viewportanchor/bad-viewportanchor.json',
				self::RECOVERABLE,
			],
			[
				'regions/viewportanchor/negative-percent.vtt',
				'regions/viewportanchor/bad-viewportanchor.json',
				self::RECOVERABLE,
			],
			[
				'regions/viewportanchor/no-comma.vtt',
				'regions/viewportanchor/bad-viewportanchor.json',
				self::RECOVERABLE,
			],
			[
				'regions/viewportanchor/no-percent.vtt',
				'regions/viewportanchor/bad-viewportanchor.json',
				self::RECOVERABLE,
			],
			[
				'regions/viewportanchor/percent-at-front.vtt',
				'regions/viewportanchor/bad-viewportanchor.json',
				self::RECOVERABLE,
			],
			[
				'regions/viewportanchor/percent-over.vtt',
				'regions/viewportanchor/bad-viewportanchor.json',
				self::RECOVERABLE,
			],
			[
				'regions/viewportanchor/space-after-delimiter.vtt',
				'regions/viewportanchor/bad-viewportanchor.json',
				self::RECOVERABLE,
			],
			[
				'regions/viewportanchor/space-before-delimiter.vtt',
				'regions/viewportanchor/bad-viewportanchor.json',
				self::RECOVERABLE,
			],
			[
				'regions/viewportanchor/two-periods.vtt',
				'regions/viewportanchor/bad-viewportanchor.json',
				self::RECOVERABLE,
			],
		];
	}

	#[DataProvider( 'regionWidthDataProvider' )]
	public function testRegionWidth( $inputFile, $expectedOutput, $type = self::COMPLIANT ): void {
		$this->parserTest( $inputFile, $expectedOutput, $type );
	}

	public static function regionWidthDataProvider(): array {
		return [
			[ 'regions/width/correct.vtt', 'regions/width/correct.json', self::COMPLIANT ],
			[ 'regions/width/letter-in-value.vtt', 'regions/width/bad-width.json', self::RECOVERABLE ],
			[ 'regions/width/negative-percent.vtt', 'regions/width/bad-width.json', self::RECOVERABLE ],
			[ 'regions/width/no-percentage.vtt', 'regions/width/bad-width.json', self::RECOVERABLE ],
			[ 'regions/width/percent-over.vtt', 'regions/width/bad-width.json', self::RECOVERABLE ],
			[ 'regions/width/percentage-at-front.vtt', 'regions/width/bad-width.json', self::RECOVERABLE ],
			[ 'regions/width/two-periods.vtt', 'regions/width/bad-width.json', self::RECOVERABLE ],
		];
	}
}
