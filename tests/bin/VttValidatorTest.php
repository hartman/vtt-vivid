<?php

namespace WebVTT\Tests\Bin;

class VttValidatorTest extends BinTestCase {

	public function testValidFile() {
		$vtt = "WEBVTT

00:00:01.000 --> 00:00:04.000
Valid cue";
		$vttPath = $this->createVttFile( 'valid.vtt', $vtt );

		$result = $this->runBin( 'vtt-validator', [ $vttPath ] );

		$this->assertSame( 0, $result['returnCode'] );
		$this->assertStringContainsString( "No validation issues found.", $result['output'] );
	}

	public function testInvalidSignature() {
		$vtt = "INVALID SIGNATURE

00:00:01.000 --> 00:00:04.000
Cue";
		$vttPath = $this->createVttFile( 'invalid.vtt', $vtt );

		$result = $this->runBin( 'vtt-validator', [ $vttPath ] );

		$this->assertSame( 1, $result['returnCode'] );
		$this->assertStringContainsString( "Validation issues found:", $result['output'] );
		$this->assertStringContainsString( "Invalid WebVTT signature", $result['output'] );
	}

	public function testValidationWarnings() {
		$vtt = "WEBVTT

00:00:01.000 --> 00:00:04.000
Cue

STYLE
::cue { color: red; }";
		$vttPath = $this->createVttFile( 'warning.vtt', $vtt );

		$result = $this->runBin( 'vtt-validator', [ $vttPath ] );

		$this->assertSame( 1, $result['returnCode'] );
		$this->assertStringContainsString( "Validation issues found:", $result['output'] );
		$this->assertStringContainsString( "Style blocks must precede first cue", $result['output'] );
	}

	public function testConversionToFile() {
		$vtt = "WEBVTT

00:00:01.000 --> 00:00:04.000
Valid cue";
		$vttPath = $this->createVttFile( 'valid.vtt', $vtt );
		$outputPath = $this->tempDir . '/converted.vtt';

		$result = $this->runBin( 'vtt-validator', [ $vttPath, $outputPath ] );

		$this->assertSame( 0, $result['returnCode'] );
		$this->assertFileExists( $outputPath );
		$this->assertStringContainsString( "Converted VTT saved to", $result['output'] );

		$content = file_get_contents( $outputPath );
		$this->assertStringContainsString( "WEBVTT", $content );
		$this->assertStringContainsString( "00:00:01.000 --> 00:00:04.000", $content );
	}

	public function testSubtitlesValidation() {
		$vtt = "WEBVTT

00:00:01.000 --> 00:00:04.000
<b>Valid</b> cue

00:00:05.000 --> 00:00:08.000
<invalid>Invalid</invalid> cue";
		$vttPath = $this->createVttFile( 'subtitles.vtt', $vtt );

		$result = $this->runBin( 'vtt-validator', [ '--subtitles', $vttPath ] );

		$this->assertSame( 1, $result['returnCode'] );
		$this->assertStringContainsString( "Validation warnings for cue starting at 5s:", $result['output'] );
		$this->assertStringContainsString( "Unauthorized tag in cue text: <invalid>", $result['output'] );
		$this->assertStringNotContainsString( "Validation warnings for cue starting at 1s:", $result['output'] );
	}
}
