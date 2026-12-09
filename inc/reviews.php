<?php
/**
 * Product reviews with photos (up to 4 images, 4 MB each, JPG/PNG/WebP).
 * Photos are attached to the product and removed when their review is deleted or marked as spam
 * (not on trash, so a trashed review can be restored with its photos).
 *
 * @package MDHL
 */

defined( 'ABSPATH' ) || exit;

const MDHL_REVIEW_MAX_PHOTOS = 4;
const MDHL_REVIEW_MAX_BYTES  = 4 * MB_IN_BYTES;

/**
 * File field added to the review form. main.js switches the form to multipart encoding.
 */
add_filter(
	'woocommerce_product_review_comment_form_args',
	function ( $args ) {
		$args['comment_field'] .= sprintf(
			'<p class="comment-form-photos"><label for="mdhl-review-photos">%1$s %2$s</label><input id="mdhl-review-photos" type="file" name="mdhl_review_photos[]" accept="image/jpeg,image/png,image/webp" multiple data-max="%3$d"><small>%4$s</small></p>',
			mdhl_get_icon( 'camera', 18 ),
			esc_html__( 'Add photos (optional)', 'mdhl' ),
			MDHL_REVIEW_MAX_PHOTOS,
			/* translators: %d: max number of photos */
			esc_html( sprintf( __( 'Up to %d photos, JPG/PNG/WebP, 4 MB each.', 'mdhl' ), MDHL_REVIEW_MAX_PHOTOS ) )
		);
		return $args;
	}
);

add_action(
	'comment_post',
	function ( $comment_id, $approved ) {
		if ( 'spam' === $approved || empty( $_FILES['mdhl_review_photos']['name'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$comment = get_comment( $comment_id );
		if ( ! $comment || 'product' !== get_post_type( $comment->comment_post_ID ) || 'review' !== $comment->comment_type ) {
			return;
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$files   = $_FILES['mdhl_review_photos']; // phpcs:ignore WordPress.Security.NonceVerification,WordPress.Security.ValidatedSanitizedInput
		$allowed = array( 'jpg|jpeg|jpe' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp' );
		$saved   = array();
		$count   = min( count( (array) $files['name'] ), MDHL_REVIEW_MAX_PHOTOS );

		for ( $i = 0; $i < $count; $i++ ) {
			if ( UPLOAD_ERR_OK !== (int) $files['error'][ $i ] || (int) $files['size'][ $i ] > MDHL_REVIEW_MAX_BYTES ) {
				continue;
			}
			$check = wp_check_filetype_and_ext( $files['tmp_name'][ $i ], $files['name'][ $i ], $allowed );
			if ( empty( $check['type'] ) || ! @getimagesize( $files['tmp_name'][ $i ] ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
				continue;
			}
			$file = array(
				'name'     => sanitize_file_name( 'review-' . $comment_id . '-' . ( $i + 1 ) . '.' . $check['ext'] ),
				'type'     => $check['type'],
				'tmp_name' => $files['tmp_name'][ $i ],
				'error'    => 0,
				'size'     => (int) $files['size'][ $i ],
			);
			$id = media_handle_sideload( $file, (int) $comment->comment_post_ID, '', array( 'post_title' => __( 'Customer review photo', 'mdhl' ) ) );
			if ( ! is_wp_error( $id ) ) {
				update_post_meta( $id, '_mdhl_review_photo', (int) $comment_id );
				$saved[] = (int) $id;
			}
		}
		if ( $saved ) {
			update_comment_meta( $comment_id, 'mdhl_review_photos', $saved );
		}
	},
	10,
	2
);

/**
 * Photo thumbnails under each review.
 */
add_action(
	'woocommerce_review_after_comment_text',
	function ( $comment ) {
		$ids = (array) get_comment_meta( $comment->comment_ID, 'mdhl_review_photos', true );
		$ids = array_filter( array_map( 'absint', $ids ) );
		if ( ! $ids ) {
			return;
		}
		echo '<div class="review-photos">';
		foreach ( $ids as $id ) {
			$full = wp_get_attachment_image_url( $id, 'large' );
			if ( $full ) {
				printf( '<a href="%1$s" target="_blank" rel="noopener">%2$s</a>', esc_url( $full ), wp_get_attachment_image( $id, 'thumbnail', false, array( 'loading' => 'lazy', 'alt' => __( 'Customer photo', 'mdhl' ) ) ) );
			}
		}
		echo '</div>';
	}
);

function mdhl_delete_review_photos( $comment_id ) {
	$ids = (array) get_comment_meta( $comment_id, 'mdhl_review_photos', true );
	foreach ( array_filter( array_map( 'absint', $ids ) ) as $id ) {
		if ( (int) get_post_meta( $id, '_mdhl_review_photo', true ) === (int) $comment_id ) {
			wp_delete_attachment( $id, true );
		}
	}
	delete_comment_meta( $comment_id, 'mdhl_review_photos' );
}
add_action( 'delete_comment', 'mdhl_delete_review_photos' );
add_action( 'spam_comment', 'mdhl_delete_review_photos' );
