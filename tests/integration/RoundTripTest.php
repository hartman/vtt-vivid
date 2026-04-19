<?php

namespace WebVTT\Tests\Integration;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use WebVTT\VttReader;
use WebVTT\VttWriter;

class RoundTripTest extends TestCase {

	#[DataProvider( 'vttFileProvider' )]
	public function testRoundTrip( string $vttFile ) {
		$reader = VttReader::fromFile( $vttFile );
		$reader->parse();
		$originalVttFile = $reader->getVTTFile();

		$writer = new VttWriter( $originalVttFile );
		$outputVtt = $writer->getContent();

		// Parse again from string directly
		$reader2 = VttReader::fromString( $outputVtt );
		$reader2->parse();
		$roundTripVttFile = $reader2->getVTTFile();

		// Compare JSON serializations
		$this->assertEquals(
			json_encode( $originalVttFile, JSON_PRETTY_PRINT ),
			json_encode( $roundTripVttFile, JSON_PRETTY_PRINT ),
			"Round-trip failed for file: $vttFile"
		);
	}

	public static function vttFileProvider(): array {
		$dataDir = __DIR__ . '/data';
		$files = [
			$dataDir . '/file-layout/cue-spacing.vtt',
			$dataDir . '/file-layout/many-comments.vtt',
			$dataDir . '/file-layout/webvtt-no-bom.vtt',
			$dataDir . '/regions/regions.vtt',
			$dataDir . '/stylesheets/stylesheets.vtt',
		];

		$result = [];
		foreach ( $files as $file ) {
			if ( file_exists( $file ) ) {
				$result[] = [ $file ];
			}
		}
		return $result;
	}
}
