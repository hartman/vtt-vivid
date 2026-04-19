<?php

namespace WebVTT\Tests\Unit\Parser;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use WebVTT\Parser\Settings;

/**
 * Class SettingsTest
 *
 * This class contains the tests for the `percent` method of the `Settings` class.
 * The `percent` method validates and sets a percentage value for a given key.
 */
class SettingsTest extends TestCase {
	private Settings $settings;

	protected function setUp(): void {
		$this->settings = new Settings();
	}

	#[Test]
	public function testSetsValidPercentageValues(): void {
		$result = $this->settings->percent( 'opacity', '85.5%' );
		$this->assertTrue( $result );
		$this->assertSame( 85.5, $this->settings->get( 'opacity' ) );
	}

	#[Test]
	public function testSetsValidWholeNumberPercentage(): void {
		$result = $this->settings->percent( 'opacity', '50%' );
		$this->assertTrue( $result );
		$this->assertSame( 50.0, $this->settings->get( 'opacity' ) );
	}

	#[Test]
	public function testRejectsPercentBelowZero(): void {
		$result = $this->settings->percent( 'opacity', '-5%' );
		$this->assertFalse( $result );
		$this->assertNull( $this->settings->get( 'opacity' ) );
	}

	#[Test]
	public function testRejectsPercentAboveHundred(): void {
		$result = $this->settings->percent( 'opacity', '105%' );
		$this->assertFalse( $result );
		$this->assertNull( $this->settings->get( 'opacity' ) );
	}

	#[Test]
	public function testRejectsNonPercentageStrings(): void {
		$result = $this->settings->percent( 'opacity', 'not-a-percent' );
		$this->assertFalse( $result );
		$this->assertNull( $this->settings->get( 'opacity' ) );
	}

	#[Test]
	public function testRejectsEmptyStrings(): void {
		$result = $this->settings->percent( 'opacity', '' );
		$this->assertFalse( $result );
		$this->assertNull( $this->settings->get( 'opacity' ) );
	}

	#[Test]
	public function testRejectsValuesWithoutPercentSign(): void {
		$result = $this->settings->percent( 'opacity', '50' );
		$this->assertFalse( $result );
		$this->assertNull( $this->settings->get( 'opacity' ) );
	}

	#[Test]
	public function testRejectsNullValues(): void {
		$result = $this->settings->percent( 'opacity', null );
		$this->assertFalse( $result );
		$this->assertNull( $this->settings->get( 'opacity' ) );
	}

	#[Test]
	public function testRejectsNonStringValues(): void {
		$result = $this->settings->percent( 'opacity', 75 );
		$this->assertFalse( $result );
		$this->assertNull( $this->settings->get( 'opacity' ) );
	}
}
