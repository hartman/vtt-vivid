<?php

namespace WebVTT\Tests\Integration;

use PHPUnit\Framework\Attributes\DataProvider;

class FileLayoutTests extends WebVttTestCase {
	/**
	 * @param string $inputFile
	 * @param string $expectedOutput
	 * @param string $type
	 */
	#[DataProvider( 'fileLayoutProvider' )]
	public function testFileLayout( $inputFile, $expectedOutput, $type = self::COMPLIANT ) {
		$this->parserTest( $inputFile, $expectedOutput, $type );
	}

	public static function fileLayoutProvider(): array {
		return [
			[ 'file-layout/blank-file-with-bom.vtt', 'file-layout/no-output.json', self::RECOVERABLE ],
			[ 'file-layout/blank-file.vtt', 'file-layout/no-output.json', self::RECOVERABLE ],
			[ 'file-layout/bom-garbage-data.vtt', 'file-layout/no-output.json', self::RECOVERABLE ],
			[ 'file-layout/bom-tab-webvtt.vtt', 'file-layout/no-output.json', self::RECOVERABLE ],
			[ 'file-layout/cue-spacing.vtt', 'file-layout/cue-spacing.json', self::COMPLIANT ],
			[ 'file-layout/garbage-signature.vtt', 'file-layout/no-output.json', self::RECOVERABLE ],
			[ 'file-layout/header-no-new-line.vtt', 'file-layout/no-output.json', self::COMPLIANT ],
			[ 'file-layout/many-comments.vtt', 'file-layout/many-comments.json', self::COMPLIANT ],
			[ 'file-layout/newline-before-webvtt.vtt', 'file-layout/no-output.json', self::RECOVERABLE ],
			[
				'file-layout/no-space-cue-times-cue-settings.vtt',
				'file-layout/no-space-cue-times-cue-settings.json',
				self::RECOVERABLE,
			],
			[ 'file-layout/tab-after-bom-before-header.vtt', 'file-layout/no-output.json', self::RECOVERABLE ],
			[ 'file-layout/webvtt-no-bom.vtt', 'file-layout/with-data.json', self::COMPLIANT ],
			[ 'file-layout/webvtt-space.vtt', 'file-layout/with-data.json', self::COMPLIANT ],
			[ 'file-layout/webvtt-tab.vtt', 'file-layout/with-data.json', self::COMPLIANT ],
			[ 'file-layout/webvtt-with-bom.vtt', 'file-layout/with-data.json', self::COMPLIANT ],
			[ 'file-layout/bad-double-webvtt.vtt', 'file-layout/no-output.json', self::RECOVERABLE ],
		];
	}
}
