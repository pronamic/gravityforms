<?php
/**
 * Service provider for the About page and new-features notice.
 *
 * @package Gravity_Forms\Gravity_Forms\About
 */

namespace Gravity_Forms\Gravity_Forms\About;

use Gravity_Forms\Gravity_Forms\GF_Service_Container;
use Gravity_Forms\Gravity_Forms\GF_Service_Provider;

/**
 * Registers the About page and the dismissible new-features notice.
 *
 * @since 3.3.0
 */
class GF_About_Service_Provider extends GF_Service_Provider {

	const ABOUT_PAGE = 'about_page';
	const NOTICE     = 'new_features_notice';

	/**
	 * Register services.
	 *
	 * @since 3.3.0
	 *
	 * @param GF_Service_Container $container Service container.
	 *
	 * @return void
	 */
	public function register( GF_Service_Container $container ) {
		require_once plugin_dir_path( __FILE__ ) . 'class-gf-about-page.php';
		require_once plugin_dir_path( __FILE__ ) . 'class-gf-new-features-notice.php';

		$container->add(
			self::ABOUT_PAGE,
			function () {
				return new GF_About_Page();
			}
		);

		$container->add(
			self::NOTICE,
			function () {
				return new GF_New_Features_Notice();
			}
		);
	}

	/**
	 * Register hooks.
	 *
	 * @since 3.3.0
	 *
	 * @param GF_Service_Container $container Service container.
	 *
	 * @return void
	 */
	public function init( GF_Service_Container $container ) {
		add_action(
			'gform_admin_header',
			function () use ( $container ) {
				$notice = $container->get( self::NOTICE );
				if ( $notice->should_display() ) {
					wp_enqueue_script( 'gform_gravityforms_admin' );
					$notice->render();
				}
			}
		);

		add_action(
			'wp_ajax_' . GF_New_Features_Notice::AJAX_ACTION,
			function () use ( $container ) {
				$container->get( self::NOTICE )->ajax_dismiss();
			}
		);

		add_filter(
			'admin_body_class',
			function ( $classes ) use ( $container ) {
				return $container->get( self::ABOUT_PAGE )->body_class( $classes );
			}
		);

		add_filter(
			'gform_system_status_menu',
			function ( $subviews ) use ( $container ) {
				return $container->get( self::ABOUT_PAGE )->system_status_link( $subviews );
			}
		);
	}

}
