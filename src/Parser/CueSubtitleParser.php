<?php

namespace WebVTT\Parser;

use WebVTT\Validation\ValidationReporter;
use WebVTT\Validation\ValidatorTrait;

/**
 * Validates WebVTT cue text for allowed tags and annotations.
 *
 * Compliance notes (2026-04-19):
 * - This parser supports the basic tag and annotation rules for WebVTT cue text, including:
 *   - <c>, <i>, <b>, <u>, <ruby>, <rt>, <v>, <lang> tags and timestamps.
 *   - Class names on tags, annotation requirements, and tag nesting/closure.
 * - Partial/missing features:
 *   - HTML character references (e.g., &amp;) are not explicitly handled.
 *   - No explicit check for forbidden characters in text spans.
 *   - Ruby structure is not strictly enforced.
 *   - <lang> annotation is not validated as a BCP 47 language tag.
 *   - Line terminators and some edge cases are not explicitly handled.
 *
 * See the WebVTT specification for details:
 * https://www.w3.org/TR/webvtt1/#webvtt-cue-text-parsing-rules
 */
class CueSubtitleParser {
	use ValidatorTrait;

	/**
	 * @param ValidationReporter|null $reporter Validation reporter.
	 */
	public function __construct( ?ValidationReporter $reporter = null ) {
		$this->setReporter( $reporter );
	}

	private const ALLOWED_TAGS = [
		'c', 'i', 'b', 'u', 'ruby', 'rt', 'v', 'lang'
	];

	private const RECOGNIZED_COLORS = [
		'white', 'lime', 'cyan', 'red', 'yellow', 'magenta', 'blue', 'black'
	];

	/**
	 * Validates the provided cue text.
	 *
	 * @param string $input The cue text to validate.
	 * @return bool True if valid, false otherwise (though currently it mostly reports warnings).
	 */
	public function validate( string $input ): bool {
		$valid = true;
		$tagStack = [];

		// WebVTT cue text parsing is more about components than just tags.
		// We need to find all '<' and handle them.
		$offset = 0;
		while ( ( $pos = strpos( $input, '<', $offset ) ) !== false ) {
			$offset = $pos + 1;
			$endPos = strpos( $input, '>', $offset );

			if ( $endPos === false ) {
				$this->reportWarning( "Unclosed tag starting at position $pos" );
				$valid = false;
				continue;
			}

			$tagContent = substr( $input, $offset, $endPos - $offset );
			$offset = $endPos + 1;

			if ( str_starts_with( $tagContent, '/' ) ) {
				$tagName = substr( $tagContent, 1 );
				if ( !$this->validateClosingTag( $tagName, $tagStack ) ) {
					$valid = false;
				}
			} elseif ( $this->isTimestamp( $tagContent ) ) {
				// Timestamps are valid and don't affect stack
			} else {
				if ( !$this->validateOpeningTag( $tagContent, $tagStack ) ) {
					$valid = false;
				}
			}
		}

		// Check for unclosed tags in stack
		if ( !empty( $tagStack ) ) {
			// Allow a single unclosed <v> tag (voice end tag omission per spec)
			if ( count( $tagStack ) === 1 && $tagStack[0] === 'v' ) {
				// Valid, do not warn
			} else {
				foreach ( array_reverse( $tagStack ) as $unclosedTag ) {
					$this->reportWarning( "Unclosed tag: <$unclosedTag>" );
				}
				$valid = false;
			}
		}

		return $valid;
	}

	/**
	 * @param string $tagContent
	 * @return bool
	 */
	private function isTimestamp( string $tagContent ): bool {
		return (bool)preg_match( '/^(?:\d{2,}:)?[0-5]\d:[0-5]\d\.\d{3}$/', $tagContent );
	}

	/**
	 * @param string $tagContent
	 * @param array &$tagStack
	 * @return bool
	 */
	private function validateOpeningTag( string $tagContent, array &$tagStack ): bool {
		// Format: tag[.class1.class2...][ annotation]
		$tagParts = [];
		if ( preg_match( '/^([a-z0-9]+)((?:\.[^\s\.]*)*)(?:\s+(.+))?$/', $tagContent, $tagParts ) ) {
			$tagName = $tagParts[1];
			$classes = $tagParts[2] ?? '';
			$annotation = $tagParts[3] ?? '';

			if ( !in_array( $tagName, self::ALLOWED_TAGS ) ) {
				$this->reportWarning( "Unauthorized tag in cue text: <$tagContent>" );
				return false;
			}

			// Validate classes
			if ( !empty( $classes ) ) {
				$classList = explode( '.', ltrim( $classes, '.' ) );
				foreach ( $classList as $class ) {
					if ( empty( $class ) ) {
						$this->reportWarning( "Invalid class name in tag <$tagContent>" );
						return false;
					}

					if ( !$this->validateClass( $class, $tagContent ) ) {
						return false;
					}
				}
			}

			// Validate specific tag requirements
			if ( $tagName === 'v' && empty( $annotation ) ) {
				$this->reportWarning( "Missing voice name for tag <$tagContent>" );
				return false;
			}

			if ( $tagName === 'lang' && empty( $annotation ) ) {
				$this->reportWarning( "Missing language annotation for tag <$tagContent>" );
				return false;
			}

			if ( in_array( $tagName, [ 'c', 'i', 'b', 'u', 'ruby', 'rt' ] ) && !empty( $annotation ) ) {
				$this->reportWarning( "Invalid annotation for tag <$tagName>: $annotation" );
				return false;
			}

			$tagStack[] = $tagName;
			return true;
		}

		$this->reportWarning( "Malformed tag in cue text: <$tagContent>" );
		return false;
	}

	/**
	 * @param string $tagName
	 * @param array &$tagStack
	 * @return bool
	 */
	private function validateClosingTag( string $tagName, array &$tagStack ): bool {
		if ( !in_array( $tagName, self::ALLOWED_TAGS ) ) {
			$this->reportWarning( "Unauthorized closing tag in cue text: </$tagName>" );
			return false;
		}

		if ( empty( $tagStack ) ) {
			$this->reportWarning( "Unexpected closing tag </$tagName> (stack is empty)" );
			return false;
		}

		$expectedTag = array_pop( $tagStack );
		if ( $expectedTag !== $tagName ) {
			$this->reportWarning( "Mismatched closing tag </$tagName>, expected </$expectedTag>" );
			return false;
		}

		return true;
	}

	/**
	 * @param string $class
	 * @param string $tagContent
	 * @return bool
	 */
	private function validateClass( string $class, string $tagContent ): bool {
		// Validate color classes
		if ( str_starts_with( $class, 'bg_' ) ) {
			$colorName = substr( $class, 3 );
			if ( !in_array( $colorName, self::RECOGNIZED_COLORS ) ) {
				$this->reportWarning( "Unrecognized background color class '$class' in tag <$tagContent>" );
				return false;
			}
		} elseif ( in_array( $class, self::RECOGNIZED_COLORS ) ) {
			// Always allowed standard color classes
		} elseif ( preg_match( '/^(?:green|grey|gray|silver|maroon|olive|teal|navy|purple|fuchsia)$/i', $class ) ) {
			$this->reportWarning( "Unrecognized color class '$class' in tag <$tagContent>. Did you mean '" . ( $class === 'green' ? 'lime' : 'one of the 8 standard colors' ) . "'?" );
			return false;
		}
		return true;
	}

	/**
	 * Reports a validation warning.
	 *
	 * @param string $message
	 */
	protected function reportWarning( string $message ): void {
		if ( $this->reporter ) {
			$this->reporter->report( $message );
		}
	}
}
