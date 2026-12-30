<?php

namespace NextAcfRawForm\Tests\Unit;

use Brain\Monkey\Functions;
use Yoast\WPTestUtils\BrainMonkey\TestCase;

/**
 * Tests for next_acf_raw_form_can_output_unfiltered().
 */
class UnfilteredOutputTest extends TestCase {

	/**
	 * Users that have the unfiltered_html capability.
	 *
	 * @var int[]
	 */
	private $trusted_users = array( 1 );

	protected function set_up() {
		parent::set_up();

		if ( ! defined( 'ABSPATH' ) ) {
			define( 'ABSPATH', __DIR__ . '/' );
		}
		Functions\when( 'register_block_type' )->justReturn( true );
		require_once dirname( __DIR__, 3 ) . '/next-acf-raw-form.php';

		Functions\when( 'user_can' )->alias(
			function ( $user_id, $capability ) {
				return 'unfiltered_html' === $capability && in_array( (int) $user_id, $this->trusted_users, true );
			}
		);
	}

	/**
	 * Mocks a post with the given author and last editor.
	 *
	 * @param int $author    Post author ID.
	 * @param int $edit_last Last editor ID (0 for none).
	 */
	private function mock_post( $author, $edit_last ) {
		Functions\when( 'get_post' )->justReturn(
			(object) array(
				'ID'          => 10,
				'post_author' => (string) $author,
			)
		);
		Functions\when( 'get_post_meta' )->justReturn( $edit_last ? (string) $edit_last : '' );
	}

	public function test_post_by_trusted_author_is_raw(): void {
		$this->mock_post( 1, 0 );
		$this->assertTrue( next_acf_raw_form_can_output_unfiltered( 10, 'application_form' ) );
	}

	public function test_post_by_contributor_is_sanitized(): void {
		$this->mock_post( 5, 0 );
		$this->assertFalse( next_acf_raw_form_can_output_unfiltered( 10, 'application_form' ) );
	}

	public function test_post_last_edited_by_untrusted_user_is_sanitized(): void {
		$this->mock_post( 1, 5 );
		$this->assertFalse( next_acf_raw_form_can_output_unfiltered( 10, 'application_form' ) );
	}

	public function test_missing_post_is_sanitized(): void {
		Functions\when( 'get_post' )->justReturn( null );
		$this->assertFalse( next_acf_raw_form_can_output_unfiltered( 99, 'application_form' ) );
	}

	public function test_user_object_depends_on_that_user(): void {
		$this->assertTrue( next_acf_raw_form_can_output_unfiltered( 'user_1', 'application_form' ) );
		$this->assertFalse( next_acf_raw_form_can_output_unfiltered( 'user_5', 'application_form' ) );
	}

	public function test_term_and_options_are_raw(): void {
		$this->assertTrue( next_acf_raw_form_can_output_unfiltered( 'term_3', 'application_form' ) );
		$this->assertTrue( next_acf_raw_form_can_output_unfiltered( 'options', 'application_form' ) );
	}
}
