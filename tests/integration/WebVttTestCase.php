<?php

namespace WebVTT\Tests\Integration;

use PHPUnit\Framework\TestCase;
use WebVTT\VttReader;

class WebVttTestCase extends TestCase {
	// Strictly follows modern spec, should have no warnings.
	public const COMPLIANT = 'compliant';
	// Invalid but parser handles gracefully (robustness test), should have warnings.
	public const RECOVERABLE = 'recoverable';
	// Parser should reject/throw error.
	public const FATAL = 'fatal';

	/**
	 * @param string $inputFile
	 * @param string $fileWithExpectedOutput
	 * @param string $type One of the COMPLIANT, RECOVERABLE, or FATAL constants.
	 * @param bool $strict Whether to run in strict mode.
	 * @return void
	 * @throws \JsonException
	 */
	public function parserTest(
		string $inputFile,
		string $fileWithExpectedOutput,
		string $type = self::COMPLIANT,
		bool $strict = false
	): void {
		$testcaseName = basename( $inputFile );
		$inputPath = realpath( __DIR__ . '/data/' . $inputFile );
		$reader = VttReader::fromFile( $inputPath );
		$reader->setStrict( $strict );
		try {
			$reader->parse();
		} catch ( \Exception $e ) {
			if ( $strict ) {
				// In strict mode, exceptions are expected for fatal issues
				if ( !in_array( $e, $reader->errors, true ) ) {
					$reader->errors[] = $e;
				}
			} else {
				throw $e;
			}
		}

		$expectedOutputPath = realpath( __DIR__ . '/data/' . $fileWithExpectedOutput );
		$expectedData = json_decode(
			// phpcs:ignore Generic.PHP.NoSilencedErrors.Discouraged
			@file_get_contents( $expectedOutputPath ),
			true,
			20,
			JSON_THROW_ON_ERROR
		);

		$this->assertEquals(
			$expectedData,
			json_decode( json_encode( $reader->getVTTFile() ), true, 20, JSON_THROW_ON_ERROR ),
			"JSON data mismatch for $testcaseName"
		);

		if ( $type === self::COMPLIANT ) {
			$this->assertCount( 0, $reader->errors, "Compliant test $testcaseName should have no errors/warnings." );
		} elseif ( $type === self::RECOVERABLE ) {
			$this->assertGreaterThan(
				0, count( $reader->errors ), "Recoverable test $testcaseName should have at least one warning."
			);
		}

		// If we have a -proc file, compare that as well
		$expectedProcOutput = str_replace( '.json', '-proc.json', $fileWithExpectedOutput );
		$expectedOutputPath = realpath( __DIR__ . '/data/' . $expectedProcOutput );
		if ( !file_exists( $expectedOutputPath ) ) {
			return;
		}
// Temp disabled because processing is not yet implemented
//
//		$expectedData = json_decode(
//			@file_get_contents( $expectedOutputPath ),
//			true,
//			20,
//			JSON_THROW_ON_ERROR
//		);
//
//		$this->assertEquals(
//			$expectedData,
//			json_decode( json_encode( $reader ), true, 20, JSON_THROW_ON_ERROR),
//			$testcaseName
//		);
	}
}
