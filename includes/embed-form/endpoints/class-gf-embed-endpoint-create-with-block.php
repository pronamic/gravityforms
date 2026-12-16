<?php

namespace Gravity_Forms\Gravity_Forms\Embed_Form\Endpoints;

use Gravity_Forms\Gravity_Forms\Embed_Form\Config\GF_Embed_Config;

/**
 * AJAX Endpoint for creating a new post with a specific block already added.
 *
 * @since   2.6
 *
 * @package Gravity_Forms\Gravity_Forms\Embed_Form\Endpoints
 */
class GF_Embed_Endpoint_Create_With_Block {

	// Strings
	const ACTION_NAME = 'gf_embed_create_post_with_block';

	// Request Params
	const PARAM_FORM_ID    = 'form_id';
	const PARAM_POST_TYPE  = 'post_type';
	const PARAM_POST_TITLE = 'post_title';

	/**
	 * Handle the AJAX request.
	 *
	 * @since 2.6
	 * @since 3.3.0 Added post type validation and a capability check for the requested post type.
	 *
	 * @return void
	 */
	public function handle() {
		check_ajax_referer( self::ACTION_NAME );

		$post_type  = sanitize_key( rgpost( self::PARAM_POST_TYPE ) );
		$form_id    = rgpost( self::PARAM_FORM_ID );
		$post_title = sanitize_text_field( rgpost( self::PARAM_POST_TITLE ) );

		if ( empty( $post_type ) || empty( $form_id ) ) {
			wp_send_json_error( 'Request must include a post_type and form_id.', 400 );
		}

		$post_type_object = $this->get_allowed_post_type_object( $post_type );

		if ( ! $post_type_object ) {
			wp_send_json_error( 'The post_type is not supported.', 400 );
		}

		if ( ! current_user_can( $post_type_object->cap->create_posts ) ) {
			wp_send_json_error( 'You do not have permission to create this type of post.', 403 );
		}

		$post_data = array(
			'post_title'   => $post_title,
			'post_type'    => $post_type,
			'post_content' => $this->get_content_for_form( $form_id ),
		);

		$new_id = wp_insert_post( $post_data );

		wp_send_json_success( array( 'ID' => $new_id ) );
	}

	/**
	 * Get the post type object for the requested post type if it is one the Embed UI offers.
	 *
	 * @since 3.3.0
	 *
	 * @param string $post_type The requested post type.
	 *
	 * @return \WP_Post_Type|null The post type object, or null if the post type is not registered or not offered by the Embed UI.
	 */
	private function get_allowed_post_type_object( $post_type ) {
		$allowed_types = wp_list_pluck( (array) GF_Embed_Config::get_available_post_types(), 'slug' );

		if ( ! in_array( $post_type, $allowed_types, true ) ) {
			return null;
		}

		$post_type_object = get_post_type_object( $post_type );

		if ( ! $post_type_object || empty( $post_type_object->cap->create_posts ) ) {
			return null;
		}

		return $post_type_object;
	}

	/**
	 * Get the properly-formatted comment string for the block we're inserting.
	 *
	 * @since 2.6
	 *
	 * @param $form_id
	 *
	 * @return string
	 */
	private function get_content_for_form( $form_id ) {
		$attrs = array(
			'formId' => $form_id
		);

		return get_comment_delimited_block_content( 'gravityforms/form', $attrs, '' );
	}

}