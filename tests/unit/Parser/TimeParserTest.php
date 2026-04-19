<?php

namespace WebVTT\Tests\Unit\Parser;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use WebVTT\Parser\Exceptions\BadTimeStampException;
use WebVTT\Parser\TimeParser;

class TimeParserTest extends TestCase {

	/**
	 * Data provider for parse tests.
	 *
	 * Provides test cases with valid and invalid WebVTT timestamp inputs.
	 *
	 * @return array
	 */
	public static function parseTimeProvider(): array {
		return [
			// Valid timestamps
			[ "01:02:03.456", 3723.456 ],
			[ "1:02:03.456", 3723.456 ],
			[ "100:02:03.456", 360123.456 ],
			[ "00:02:03.456", 123.456 ],
			[ "02:03.456", 123.456 ],
			// Invalid timestamps
			[ "InvalidFormat", BadTimeStampException::class ],
			[ "01:02:03,456", BadTimeStampException::class ],
			[ "01:02", BadTimeStampException::class ],
			[ "01:02:03", BadTimeStampException::class ],
			[ "01:02:03:456", BadTimeStampException::class ],
			[ "01:02:003.456", BadTimeStampException::class ],
			[ "01:002:03.456", BadTimeStampException::class ],
			[ "01:02:03.0", BadTimeStampException::class ],
			[ "01:02:03.60000", BadTimeStampException::class ],
		];
	}

	#[DataProvider( 'parseTimeProvider' )]
	public function testParse( string $timestamp, $expected ): void {
		$parser = new TimeParser( true );

		if ( is_string( $expected ) && class_exists( $expected ) ) {
			$this->expectException( $expected );
			$parser->parse( $timestamp );
		} else {
			$result = $parser->parse( $timestamp );
			$this->assertEquals( $expected, $result );
		}
	}

	public function testNonStrictParse(): void {
		$parser = new TimeParser( false );
		$warnings = [];
		$reportValidationIssue = static function ( $message ) use ( &$warnings ) {
			$warnings[] = $message;
		};

		// Non-strict mode should allow some invalid formats with warnings
		$result = $parser->parse( "120:00.000", $reportValidationIssue );
		$this->assertEquals( 120 * 3600, $result );
		$this->assertNotEmpty( $warnings );
	}
}
