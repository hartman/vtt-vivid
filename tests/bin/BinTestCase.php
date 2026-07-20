<?php

namespace WebVTT\Tests\Bin;

use PHPUnit\Framework\TestCase;

abstract class BinTestCase extends TestCase {
	protected string $tempDir;

	protected function setUp(): void {
		$this->tempDir = sys_get_temp_dir() . '/webvtt_tests_' . uniqid();
		if ( !is_dir( $this->tempDir ) ) {
			mkdir( $this->tempDir, 0777, true );
		}
	}

	protected function tearDown(): void {
		$this->removeDirectory( $this->tempDir );
	}

	private function removeDirectory( string $dir ): void {
		if ( !is_dir( $dir ) ) {
			return;
		}
		$files = array_diff( scandir( $dir ), [ '.', '..' ] );
		foreach ( $files as $file ) {
			$path = "$dir/$file";
			is_dir( $path ) ? $this->removeDirectory( $path ) : unlink( $path );
		}
		rmdir( $dir );
	}

	protected function runBin( string $bin, array $args = [] ): array {
		$binPath = realpath( __DIR__ . '/../../bin/' . $bin );
		// phpcs:ignore MediaWiki.Usage.ForbiddenFunctions.escapeshellarg
		$cmd = PHP_BINARY . ' ' . escapeshellarg( $binPath ) . ' '
			. implode( ' ', array_map( 'escapeshellarg', $args ) );
		// phpcs:ignore MediaWiki.Usage.ForbiddenFunctions.exec
		exec( "$cmd 2>&1", $output, $returnCode );
		return [
			'output' => implode( "\n", $output ),
			'returnCode' => $returnCode,
		];
	}

	protected function createVttFile( string $filename, string $content ): string {
		$path = $this->tempDir . '/' . $filename;
		file_put_contents( $path, $content );
		return $path;
	}
}
