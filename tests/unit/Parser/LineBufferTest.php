<?php

namespace WebVTT\Tests\Unit\Parser;

use PHPUnit\Framework\TestCase;
use WebVTT\Parser\LineBuffer;

class LineBufferTest extends TestCase {

	/**
	 * Feed the buffer chunk by chunk and return every line it yields, plus any
	 * unterminated remainder.
	 *
	 * @param string[] $chunks
	 * @return string[]
	 */
	private function collect( array $chunks ): array {
		$buffer = new LineBuffer();
		$lines = [];
		foreach ( $chunks as $chunk ) {
			$buffer->append( $chunk );
			while ( $buffer->hasCompleteLine() ) {
				$lines[] = $buffer->collectNextLine();
			}
		}
		if ( !$buffer->isEmpty() ) {
			$lines[] = $buffer->getBuffer();
		}
		return $lines;
	}

	public function testRecognizedLineTerminators() {
		$this->assertSame( [ 'a', 'b', 'c' ], $this->collect( [ "a\nb\nc" ] ) );
		$this->assertSame( [ 'a', 'b', 'c' ], $this->collect( [ "a\rb\rc" ] ) );
		$this->assertSame( [ 'a', 'b', 'c' ], $this->collect( [ "a\r\nb\r\nc" ] ) );
		$this->assertSame( [ 'a', 'b', 'c', 'd' ], $this->collect( [ "a\r\nb\nc\rd" ] ) );
	}

	public function testBlankLinesArePreserved() {
		$this->assertSame( [ 'a', '', 'b' ], $this->collect( [ "a\n\nb" ] ) );
	}

	public function testCrlfSplitAcrossChunksIsOneTerminator() {
		// The CRLF pair straddles the append boundary; it must still count as a
		// single terminator rather than producing a spurious blank line.
		$this->assertSame( [ 'a', 'b' ], $this->collect( [ "a\r", "\nb\n" ] ) );
	}

	public function testTrailingCrIsHeldUntilResolved() {
		$buffer = new LineBuffer();
		$buffer->append( "a\r" );
		// A lone trailing CR might be the first half of a CRLF pair, so no
		// complete line is available yet.
		$this->assertFalse( $buffer->hasCompleteLine() );
		// A following non-LF byte resolves the CR as a terminator of its own.
		$buffer->append( 'b' );
		$this->assertTrue( $buffer->hasCompleteLine() );
		$this->assertSame( 'a', $buffer->collectNextLine() );
	}
}
