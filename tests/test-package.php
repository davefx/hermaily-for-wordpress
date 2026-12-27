<?php
/**
 * Tests for what goes into the plugin package.
 *
 * @package Hermaily
 */

/**
 * .distignore decides what build-zip.sh and the WordPress.org deploy leave out.
 */
class Test_Package extends WP_UnitTestCase {

	/**
	 * The user manual and its screenshot environment never ship with the plugin.
	 */
	public function test_the_manual_is_left_out_of_the_package() {
		$rules = array_map( 'trim', file( dirname( __DIR__ ) . '/.distignore' ) );

		$this->assertContains( '/docs', $rules );
	}
}
