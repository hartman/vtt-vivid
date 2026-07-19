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

	/**
	 * The fractional part is a decimal of a second, so it must scale by its
	 * digit count rather than being read as a raw millisecond integer. A
	 * fraction with more than three digits used to become a huge ms value
	 * (".12345" -> 12345 ms) instead of truncating to 123 ms.
	 *
	 * @return array
	 */
	public static function nonStrictFractionProvider(): array {
		return [
			[ "00:00.5", 0.5 ],
			[ "00:00.05", 0.05 ],
			[ "00:00.123", 0.123 ],
			[ "00:00.12345", 0.123 ],
			[ "01:02.75", 62.75 ],
		];
	}

	#[DataProvider( 'nonStrictFractionProvider' )]
	public function testNonStrictFraction( string $timestamp, float $expected ): void {
		$parser = new TimeParser( false );
		$this->assertEqualsWithDelta( $expected, $parser->parse( $timestamp ), 0.0005 );
	}
}
