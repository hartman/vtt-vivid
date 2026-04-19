<?php

namespace WebVTT\Parser;

/**
 * Manages an internal buffer for line-based processing of WebVTT data.
 */
class LineBuffer {
	private const LINE_ENDING = '/(\r\n|\n|\r)/';
	private string $buffer = '';
	private bool $alreadyCollectedLine = false;
	private int $lineNumber = 0;

	/**
	 * Append data to the internal buffer
	 *
	 * @param string $data The data to append
	 */
	public function append( string $data ): void {
		$this->buffer .= $data;
	}

	/**
	 * Check if the buffer has a complete line
	 *
	 * @return bool True if the buffer contains a line ending
	 */
	public function hasCompleteLine(): bool {
		return preg_match( self::LINE_ENDING, $this->buffer ) > 0;
	}

	/**
	 * Collect the next line from the buffer
	 *
	 * @return string The next line from the buffer
	 */
	public function collectNextLine(): string {
		$pos = 0;
		while ( $pos < strlen( $this->buffer ) && $this->buffer[$pos] !== "\r" && $this->buffer[$pos] !== "\n" ) {
			++$pos;
		}
		$line = substr( $this->buffer, 0, $pos );

		if ( $pos < strlen( $this->buffer ) ) {
			if ( $this->buffer[$pos] === "\r" ) {
				++$pos;
			}
			if ( $pos < strlen( $this->buffer ) && $this->buffer[$pos] === "\n" ) {
				++$pos;
			}
		}

		$this->buffer = substr( $this->buffer, $pos );
		$this->lineNumber++;
		return $line;
	}

	/**
	 * Get the current line number
	 *
	 * @return int The current line number
	 */
	public function getLineNumber(): int {
		return $this->lineNumber;
	}

	/**
	 * Check if the buffer is empty
	 *
	 * @return bool True if the buffer is empty
	 */
	public function isEmpty(): bool {
		return empty( $this->buffer );
	}

	/**
	 * Get the current buffer content
	 *
	 * @return string The current buffer content
	 */
	public function getBuffer(): string {
		return $this->buffer;
	}

	/**
	 * Set the already collected line flag
	 *
	 * @param bool $value The flag value
	 */
	public function setAlreadyCollectedLine( bool $value ): void {
		$this->alreadyCollectedLine = $value;
	}

	/**
	 * Get the already collected line flag
	 *
	 * @return bool The flag value
	 */
	public function alreadyCollectedLine(): bool {
		return $this->alreadyCollectedLine;
	}
}
