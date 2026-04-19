<?php

namespace WebVTT\Tests\Integration;

use PHPUnit\Framework\Attributes\DataProvider;

class StylesheetsTest extends WebVttTestCase {

	#[DataProvider( 'stylesheetsDataProvider' )]
	public function testStylesheets( $inputFile, $expectedOutput ): void {
		$this->parserTest( $inputFile, $expectedOutput );
	}

	public static function stylesheetsDataProvider(): array {
		return [
			[ 'stylesheets/stylesheet.vtt', 'stylesheets/stylesheet.json' ],
		];
	}
}
