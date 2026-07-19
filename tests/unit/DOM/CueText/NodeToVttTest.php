<?php

namespace WebVTT\Tests\Unit\DOM\CueText;

use PHPUnit\Framework\TestCase;
use WebVTT\DOM\CueText\TextNode;
use WebVTT\Parser\CueTextParser;

class NodeToVttTest extends TestCase {

	/**
	 * Serialize by imploding the nodes, which exercises Node::__toString.
	 */
	private function roundTrip( string $text ): string {
		return implode( '', ( new CueTextParser() )->parse( $text ) );
	}

	public function testPlainText() {
		$this->assertSame( 'just text', $this->roundTrip( 'just text' ) );
	}

	public function testTagsClassesAndAnnotationRoundTrip() {
		$text = '<v.loud.first Bob Smith>hi <b>there</b></v>';
		$this->assertSame( $text, $this->roundTrip( $text ) );
	}

	public function testNestedTagsRoundTrip() {
		$text = '<b>bold <i>both</i></b>';
		$this->assertSame( $text, $this->roundTrip( $text ) );
	}

	public function testTimestampIsNormalizedToFullForm() {
		// A short timestamp is canonicalized to hh:mm:ss.mmm.
		$this->assertSame( 'a <00:00:08.500>b', $this->roundTrip( 'a <00:08.500>b' ) );
	}

	public function testStructuralCharactersAreEscaped() {
		$this->assertSame( 'a &amp; b &lt;c', $this->roundTrip( 'a &amp; b &lt;c' ) );
	}

	public function testBareGreaterThanIsNotEscapedInText() {
		$this->assertSame( 'a > b', $this->roundTrip( 'a > b' ) );
	}

	public function testUnknownTagsAreDropped() {
		$this->assertSame( 'a b c', $this->roundTrip( 'a <span>b</span> c' ) );
	}

	public function testUtf8RoundTrips() {
		$text = '<v 山田さん>café ☕ 🎬</v>';
		$this->assertSame( $text, $this->roundTrip( $text ) );
	}

	public function testToStringAliasesToVtt() {
		$node = new TextNode( 'a & b' );
		$this->assertSame( $node->toVtt(), (string)$node );
		$this->assertSame( 'a &amp; b', (string)$node );
	}
}
