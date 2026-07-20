<?php

namespace WebVTT\Tests\Unit\Parser;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use WebVTT\Parser\OptionsParser;

class OptionsParserTest extends TestCase {

	#[DataProvider( 'parseOptionsProvider' )]
	public function testParseOptions(
		string $input,
		string $keyValueDelim,
		?string $groupDelim,
		array $expected
	): void {
		$result = [];

		$optionsParser = new OptionsParser();
		$optionsParser->parse( $input, static function ( $key, $value ) use ( &$result ) {
			$result[ $key ] = $value;
		}, $keyValueDelim, $groupDelim );

		$this->assertEquals( $expected, $result );
	}

	public static function parseOptionsProvider() {
		return [
			// Test when input has valid key-value pairs separated by the provided delimiters
			[ "key1:value1,key2:value2", ":", "/,/", [ "key1" => "value1", "key2" => "value2" ] ],
			// Test when input is empty
			[ "", ":", "/,/", [] ],
			// Test when groupDelim is missing but key-value pairs are still separated
			[ "key1:value1", ":", null, [ "key1" => "value1" ] ],
			// Invalid input without key-value separator
			[ "invalidPair", ":", "/,/", [] ],
			// Multiple groups but one lacks valid key-value
			[ "key1:value1,invalidPair", ":", "/,/", [ "key1" => "value1" ] ],
			// Complex input with multiple delimiters included
			[
				"key1:value1,key2:value2,key3:value3",
				":",
				"/,/",
				[ "key1" => "value1", "key2" => "value2", "key3" => "value3" ]
			]
		];
	}

}
