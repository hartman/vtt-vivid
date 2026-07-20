<?php

namespace WebVTT\Tests\Integration;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use WebVTT\VttReader;

class ParsingErrorTest extends TestCase {
	#[DataProvider( 'parsingErrorProvider' )]
	public function testParsingError( array $testInfo ): void {
		$filePath = realpath( __DIR__ . '/' . $testInfo['file'] );
		$reader = VttReader::fromFile( $filePath );
		$reader->parse();

		$this->assertGreaterThanOrEqual( 1, count( $reader->errors ), 'Should have at least one error/warning.' );

		$error = $reader->errors[0];
		if ( is_object( $error ) ) {
			$this->assertEquals(
				$testInfo['name'], get_class( $error ), 'Error\'s name should be \'' . $testInfo['name'] . '\'.'
			);
			$this->assertEquals(
				$testInfo['code'], $error->getCode(), 'Error\'s code should be \'' . $testInfo['code'] . '\'.'
			);
		} else {
			// It might be a validation warning string now if it happened before a hard error
			$this->assertIsString( $error );
		}
	}

	public static function parsingErrorProvider(): array {
		return [
			[
				[
					'file' => 'data/file-layout/blank-file.vtt',
					'name' => 'WebVTT\Parser\Exceptions\BadSignatureException',
					'code' => 0,
				]
			],
			[
				[
					'file' => 'data/cue-times/fraction-digits.vtt',
					'name' => 'WebVTT\Parser\Exceptions\BadTimeStampException',
					'code' => 1,
				]
			]
		];
	}
}
