<?php

namespace NextAcfRawForm\Tests\Integration;

use WP_UnitTestCase;

/**
 * Tests for next_acf_raw_form_can_output_unfiltered().
 */
class UnfilteredOutputTest extends WP_UnitTestCase {

	/**
	 * Returns a user ID that has (or lacks) the unfiltered_html capability.
	 *
	 * @param bool $trusted Whether the user must have unfiltered_html.
	 * @return int User ID.
	 */
	private function make_user( $trusted ) {
		$user_id = self::factory()->user->create( array( 'role' => 'contributor' ) );
		if ( $trusted ) {
			get_userdata( $user_id )->add_cap( 'unfiltered_html' );
		}
		return $user_id;
	}

	/**
	 * Creates a post with the given author and last editor.
	 *
	 * @param int $author    Post author ID.
	 * @param int $edit_last Last editor ID (0 for none).
	 * @return int Post ID.
	 */
	private function make_post( $author, $edit_last = 0 ) {
		$post_id = self::factory()->post->create( array( 'post_author' => $author ) );
		if ( $edit_last ) {
			update_post_meta( $post_id, '_edit_last', $edit_last );
		}
		return $post_id;
	}

	public function test_post_by_trusted_author_is_raw(): void {
		$post_id = $this->make_post( $this->make_user( true ) );
		$this->assertTrue( next_acf_raw_form_can_output_unfiltered( $post_id, 'application_form' ) );
	}

	public function test_post_by_contributor_is_sanitized(): void {
		$post_id = $this->make_post( $this->make_user( false ) );
		$this->assertFalse( next_acf_raw_form_can_output_unfiltered( $post_id, 'application_form' ) );
	}

	public function test_post_last_edited_by_untrusted_user_is_sanitized(): void {
		$post_id = $this->make_post( $this->make_user( true ), $this->make_user( false ) );
		$this->assertFalse( next_acf_raw_form_can_output_unfiltered( $post_id, 'application_form' ) );
	}

	public function test_missing_post_is_sanitized(): void {
		$this->assertFalse( next_acf_raw_form_can_output_unfiltered( PHP_INT_MAX, 'application_form' ) );
	}

	public function test_user_object_depends_on_that_user(): void {
		$this->assertTrue( next_acf_raw_form_can_output_unfiltered( 'user_' . $this->make_user( true ), 'application_form' ) );
		$this->assertFalse( next_acf_raw_form_can_output_unfiltered( 'user_' . $this->make_user( false ), 'application_form' ) );
	}

	public function test_term_and_options_are_raw(): void {
		$this->assertTrue( next_acf_raw_form_can_output_unfiltered( 'term_3', 'application_form' ) );
		$this->assertTrue( next_acf_raw_form_can_output_unfiltered( 'options', 'application_form' ) );
	}

	public function test_filter_can_override(): void {
		add_filter( 'next_acf_raw_form_allow_unfiltered_output', '__return_true' );
		$post_id = $this->make_post( $this->make_user( false ) );
		$this->assertTrue( next_acf_raw_form_can_output_unfiltered( $post_id, 'application_form' ) );
	}
}
