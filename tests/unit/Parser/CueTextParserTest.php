<?php

namespace WebVTT\Tests\Unit\Parser;

use PHPUnit\Framework\TestCase;
use WebVTT\DOM\CueText\AnnotatedElementNode;
use WebVTT\DOM\CueText\Node;
use WebVTT\DOM\CueText\ElementNode;
use WebVTT\DOM\CueText\TextNode;
use WebVTT\DOM\CueText\TimestampNode;
use WebVTT\DOM\Enums\CueTag;
use WebVTT\Parser\CueTextParser;
use WebVTT\Validation\CallbackValidationReporter;

class CueTextParserTest extends TestCase {

	private function parse( string $text ): array {
		return ( new CueTextParser() )->parse( $text );
	}

	/**
	 * Flatten the text content of a node tree.
	 *
	 * @param Node[] $nodes
	 * @return string
	 */
	private function flatten( array $nodes ): string {
		$out = '';
		foreach ( $nodes as $node ) {
			if ( $node instanceof TextNode ) {
				$out .= $node->getValue();
			} elseif ( $node instanceof ElementNode ) {
				$out .= $this->flatten( $node->getChildren() );
			}
		}
		return $out;
	}

	public function testPlainText() {
		$nodes = $this->parse( 'just text' );
		$this->assertCount( 1, $nodes );
		$this->assertInstanceOf( TextNode::class, $nodes[0] );
		$this->assertSame( 'just text', $nodes[0]->getValue() );
	}

	public function testEntityUnescaping() {
		$nodes = $this->parse( 'a &amp; b &lt;c&gt; &nbsp;' );
		$this->assertSame( "a & b <c> \u{00A0}", $this->flatten( $nodes ) );
	}

	public function testBoldAndItalic() {
		$nodes = $this->parse( 'Hello <b>bold</b> and <i>it</i>' );
		$this->assertInstanceOf( TextNode::class, $nodes[0] );
		$this->assertInstanceOf( ElementNode::class, $nodes[1] );
		$this->assertSame( CueTag::BOLD, $nodes[1]->getTag() );
		$this->assertSame( 'bold', $this->flatten( $nodes[1]->getChildren() ) );
		$this->assertSame( CueTag::ITALIC, $nodes[3]->getTag() );
	}

	public function testNesting() {
		$nodes = $this->parse( '<b>bold <i>both</i></b>' );
		$this->assertCount( 1, $nodes );
		$b = $nodes[0];
		$this->assertSame( CueTag::BOLD, $b->getTag() );
		$children = $b->getChildren();
		$this->assertInstanceOf( TextNode::class, $children[0] );
		$this->assertInstanceOf( ElementNode::class, $children[1] );
		$this->assertSame( CueTag::ITALIC, $children[1]->getTag() );
		$this->assertSame( 'both', $this->flatten( $children[1]->getChildren() ) );
	}

	public function testVoiceWithClassAndAnnotation() {
		$nodes = $this->parse( '<v.loud.first Bob Smith>hi</v>' );
		$this->assertCount( 1, $nodes );
		$v = $nodes[0];
		$this->assertInstanceOf( AnnotatedElementNode::class, $v );
		$this->assertSame( CueTag::VOICE, $v->getTag() );
		$this->assertSame( [ 'loud', 'first' ], $v->getClasses() );
		$this->assertSame( 'Bob Smith', $v->getAnnotation() );
		$this->assertSame( 'hi', $this->flatten( $v->getChildren() ) );
	}

	public function testLanguageTag() {
		$nodes = $this->parse( '<lang en>hello</lang>' );
		$this->assertInstanceOf( AnnotatedElementNode::class, $nodes[0] );
		$this->assertSame( CueTag::LANGUAGE, $nodes[0]->getTag() );
		$this->assertSame( 'en', $nodes[0]->getAnnotation() );
	}

	public function testFormattingTagsAreNotAnnotated() {
		$nodes = $this->parse( '<b>x</b>' );
		$this->assertInstanceOf( ElementNode::class, $nodes[0] );
		$this->assertNotInstanceOf( AnnotatedElementNode::class, $nodes[0] );
	}

	public function testTimestamp() {
		$nodes = $this->parse( 'a <00:00:08.500>b' );
		$this->assertInstanceOf( TimestampNode::class, $nodes[1] );
		$this->assertSame( 8.5, $nodes[1]->getTime() );
		$this->assertSame( 'a b', $this->flatten( $nodes ) );
	}

	public function testInvalidTimestampIsIgnored() {
		$nodes = $this->parse( 'a <1>b' );
		$this->assertSame( 'a b', $this->flatten( $nodes ) );
		foreach ( $nodes as $node ) {
			$this->assertNotInstanceOf( TimestampNode::class, $node );
		}
	}

	public function testUnknownTagIsIgnoredButContentKept() {
		$nodes = $this->parse( 'a <span>b</span> c' );
		$this->assertSame( 'a b c', $this->flatten( $nodes ) );
		foreach ( $nodes as $node ) {
			$this->assertNotInstanceOf( ElementNode::class, $node );
		}
	}

	/**
	 * Collects the warnings emitted while parsing.
	 *
	 * @param string $text
	 * @return string[]
	 */
	private function warningsFor( string $text ): array {
		$warnings = [];
		$reporter = new CallbackValidationReporter( static function ( $w ) use ( &$warnings ) {
			$warnings[] = $w;
		} );
		( new CueTextParser( $reporter ) )->parse( $text );
		return $warnings;
	}

	public function testUnknownTagReportsWarning() {
		// The unknown start tag and its matching end tag are both reported.
		$warnings = $this->warningsFor( 'a <span>b</span>' );
		$this->assertContains( 'Unauthorized tag in cue text: <span>', $warnings );
		$this->assertContains( 'Unauthorized closing tag in cue text: </span>', $warnings );
	}

	public function testMissingVoiceAndLanguageAnnotationsReportWarnings() {
		$this->assertContains(
			'Missing voice name for tag <v>',
			$this->warningsFor( '<v>Text</v>' )
		);
		$this->assertContains(
			'Missing language annotation for tag <lang>',
			$this->warningsFor( '<lang>Text</lang>' )
		);
	}

	public function testUnclosedTagReportsWarning() {
		$this->assertContains( 'Unclosed tag: <b>', $this->warningsFor( '<b>bold' ) );
	}

	public function testUnclosedTrailingVoiceIsAllowed() {
		$this->assertSame( [], $this->warningsFor( '<v Bob>hello there' ) );
	}

	public function testMismatchedAndUnexpectedClosingTagsReportWarnings() {
		$this->assertContains(
			'Mismatched closing tag </i>, expected </b>',
			$this->warningsFor( '<b>bold</i>' )
		);
		$this->assertContains(
			'Unexpected closing tag </b> (stack is empty)',
			$this->warningsFor( 'plain</b>' )
		);
	}

	public function testUnrecognizedColorClassSuggestsStandardColor() {
		$this->assertContains(
			"Unrecognized color class 'green' in tag <c.green>. Did you mean 'lime'?",
			$this->warningsFor( '<c.green>x</c>' )
		);
		$this->assertContains(
			"Unrecognized color class 'teal' in tag <c.teal>. Did you mean 'one of the 8 standard colors'?",
			$this->warningsFor( '<c.teal>x</c>' )
		);
	}

	public function testRecognizedColorClassesPassSilently() {
		$this->assertSame( [], $this->warningsFor( '<c.lime>x</c>' ) );
		$this->assertSame( [], $this->warningsFor( '<c.bg_red>x</c>' ) );
	}

	public function testUnrecognizedBackgroundColorClassReportsWarning() {
		$this->assertContains(
			"Unrecognized background color class 'bg_green' in tag <c.bg_green>",
			$this->warningsFor( '<c.bg_green>x</c>' )
		);
	}

	public function testDeepNestingIsCappedAndSerializable() {
		$depth = 5000;
		$text = str_repeat( '<c>', $depth ) . 'x' . str_repeat( '</c>', $depth );
		$warnings = $this->warningsFor( $text );
		$this->assertContains(
			'Cue text nesting is too deep; tags beyond 100 levels are ignored',
			$warnings
		);
		// The depth warning must be reported exactly once, not once per dropped tag.
		$depthWarnings = array_filter(
			$warnings,
			static fn ( $w ) => str_starts_with( $w, 'Cue text nesting is too deep' )
		);
		$this->assertCount( 1, $depthWarnings );

		// The capped tree must be shallow enough for recursive consumers to walk.
		$nodes = $this->parse( $text );
		$this->assertSame( 'x', $this->flatten( $nodes ) );
		$this->assertIsString( implode( '', $nodes ) );
	}

	public function testUtf8PassesThroughUnchanged() {
		// Multibyte text, including a 4-byte emoji, must survive byte-based scanning intact.
		$text = 'café ☕ 🎬 end';
		$nodes = $this->parse( $text );
		$this->assertSame( $text, $this->flatten( $nodes ) );
	}

	public function testMultibyteInsideAndAroundTags() {
		$nodes = $this->parse( '<b>café</b> ☕' );
		$this->assertSame( CueTag::BOLD, $nodes[0]->getTag() );
		$this->assertSame( 'café', $this->flatten( $nodes[0]->getChildren() ) );
		$this->assertSame( ' ☕', $nodes[1]->getValue() );
	}

	public function testMultibyteAnnotation() {
		$nodes = $this->parse( '<v 山田さん>こんにちは</v>' );
		$this->assertSame( CueTag::VOICE, $nodes[0]->getTag() );
		$this->assertSame( '山田さん', $nodes[0]->getAnnotation() );
		$this->assertSame( 'こんにちは', $this->flatten( $nodes[0]->getChildren() ) );
	}

	public function testNumericAndUnknownEntitiesStayLiteral() {
		// WebVTT defines only six escapes; numeric refs and other HTML entities are not decoded.
		$nodes = $this->parse( 'num &#233; and &copy; and &amp end' );
		$this->assertSame( 'num &#233; and &copy; and &amp end', $this->flatten( $nodes ) );
	}

	public function testUnbalancedEndTagIsIgnored() {
		$nodes = $this->parse( 'a</b> <i>b</i>' );
		$this->assertSame( 'a b', $this->flatten( $nodes ) );
		$elements = array_values( array_filter( $nodes, static fn ( $n ) => $n instanceof ElementNode ) );
		$this->assertCount( 1, $elements );
		$this->assertSame( CueTag::ITALIC, $elements[0]->getTag() );
	}

	public function testUnclosedVoiceRunsToEnd() {
		$nodes = $this->parse( '<v Bob>hello there' );
		$this->assertCount( 1, $nodes );
		$this->assertSame( CueTag::VOICE, $nodes[0]->getTag() );
		$this->assertSame( 'hello there', $this->flatten( $nodes[0]->getChildren() ) );
	}
}
