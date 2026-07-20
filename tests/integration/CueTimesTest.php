<?php

namespace WebVTT\Tests\Integration;

use PHPUnit\Framework\Attributes\DataProvider;

class CueTimesTest extends WebVttTestCase {

	#[DataProvider( 'cueTimesDataProvider' )]
	public function testCueTimes( $inputFile, $expectedOutput, $type = self::COMPLIANT, $strict = false ): void {
		$this->parserTest( $inputFile, $expectedOutput, $type, $strict );
	}

	public static function cueTimesDataProvider(): array {
		return [
			[ 'cue-times/fraction-digits.vtt', 'cue-times/fraction-digits.json', self::RECOVERABLE, true ],
			[ 'cue-times/fractions.vtt', 'cue-times/fractions.json', self::COMPLIANT ],
			[ 'cue-times/incorrect-delimiter.vtt', 'cue-times/incorrect-delimiter.json', self::RECOVERABLE ],
			[ 'cue-times/left-tab.vtt', 'cue-times/with-data.json', self::COMPLIANT, false ],
			[ 'cue-times/max-spot-digits.vtt', 'cue-times/max-spot-digits.json', self::RECOVERABLE, false ],
			[ 'cue-times/max-spots-over-sixty.vtt', 'cue-times/max-spots-over-sixty.json', self::RECOVERABLE ],
			[ 'cue-times/max-time-spots.vtt', 'cue-times/max-time-spots.json', self::COMPLIANT ],
			[ 'cue-times/min-mid-digits.vtt', 'cue-times/min-mid-digits.json', self::RECOVERABLE, true ],
			[ 'cue-times/min-top-digits.vtt', 'cue-times/min-top-digits.json', self::RECOVERABLE, false ],
			[
				'cue-times/minimum-spots-over-sixty.vtt',
				'cue-times/minimum-spots-over-sixty.json',
				self::RECOVERABLE,
				false,
			],
			[ 'cue-times/minimum-time-spots.vtt', 'cue-times/minimum-time-spots.json', self::COMPLIANT ],
			[ 'cue-times/mismatched-time-spots.vtt', 'cue-times/mismatched-time-spots.json', self::COMPLIANT ],
			[ 'cue-times/missing-separator.vtt', 'cue-times/bad-data.json', self::RECOVERABLE ],
			[ 'cue-times/missing-spaces-between-separator.vtt', 'cue-times/with-data.json', self::RECOVERABLE, false ],
			[ 'cue-times/separator-extra-space.vtt', 'cue-times/with-data.json', self::COMPLIANT, false ],
			[ 'cue-times/separator-tab.vtt', 'cue-times/with-data.json', self::COMPLIANT, false ],
			[ 'cue-times/space-left-tab-right.vtt', 'cue-times/with-data.json', self::COMPLIANT, false ],
			[ 'cue-times/space-right-tab-left.vtt', 'cue-times/with-data.json', self::COMPLIANT, false ],
			[ 'cue-times/spaces-tabs-on-both-sides.vtt', 'cue-times/with-data.json', self::COMPLIANT, false ],
			[ 'cue-times/tab-right.vtt', 'cue-times/with-data.json', self::COMPLIANT, false ],
		];
	}
}
