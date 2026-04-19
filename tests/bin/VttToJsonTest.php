<?php

namespace WebVTT\Tests\Bin;

class VttToJsonTest extends BinTestCase {

	public function testBasicConversion() {
		$vtt = "WEBVTT\n\nSTYLE\n::cue { color: red; }\n\nNOTE\nMy note\n\n00:00:01.000 --> 00:00:04.000\nHello json";
		$vttPath = $this->createVttFile( 'test.vtt', $vtt );
		$jsonPath = $this->tempDir . '/test.json';

		$result = $this->runBin( 'vtt-to-json', [ $vttPath, $jsonPath ] );

		$this->assertSame( 0, $result['returnCode'] );
		$this->assertStringContainsString( "Generated $jsonPath", $result['output'] );
		$this->assertFileExists( $jsonPath );

		$content = file_get_contents( $jsonPath );
		$data = json_decode( $content, true );
		$this->assertIsArray( $data );
		$this->assertArrayHasKey( 'cues', $data );
		$this->assertArrayHasKey( 'stylesheets', $data );
		$this->assertArrayHasKey( 'notes', $data );
		$this->assertArrayHasKey( 'regions', $data );

		$this->assertCount( 1, $data['cues'] );
		$this->assertEquals( 'Hello json', $data['cues'][0]['text'] );
		$this->assertSame( 1, $data['cues'][0]['startTime'] );
		$this->assertEquals( 4, $data['cues'][0]['endTime'] );

		$this->assertCount( 1, $data['stylesheets'] );
		$this->assertEquals( '::cue { color: red; }', $data['stylesheets'][0] );

		$this->assertCount( 1, $data['notes'] );
		$this->assertEquals( 'My note', $data['notes'][0] );
	}

	public function testPrettyOption() {
		$vtt = "WEBVTT\n\n00:00:01.000 --> 00:00:04.000\nPretty print";
		$vttPath = $this->createVttFile( 'test.vtt', $vtt );
		$jsonPath = $this->tempDir . '/test.json';

		$result = $this->runBin( 'vtt-to-json', [ $vttPath, $jsonPath, '--pretty' ] );

		$this->assertSame( 0, $result['returnCode'] );
		$this->assertFileExists( $jsonPath );

		$content = file_get_contents( $jsonPath );
		$this->assertStringContainsString( "    \"cues\": [", $content );
	}

	public function testMissingInputFile() {
		$result = $this->runBin( 'vtt-to-json', [ 'non-existent.vtt' ] );

		$this->assertSame( 1, $result['returnCode'] );
		$this->assertStringContainsString( "Error: Input file not found", $result['output'] );
	}

	public function testUsageHelp() {
		$result = $this->runBin( 'vtt-to-json', [] );

		$this->assertSame( 1, $result['returnCode'] );
		$this->assertStringContainsString( "Usage: vtt-to-json", $result['output'] );
	}
}
