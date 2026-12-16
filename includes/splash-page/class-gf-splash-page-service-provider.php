<?php
/**
 * No-op splash page provider.
 *
 * The splash page has been removed. Previous releases require this file from
 * gravityforms.php while registering services. An existing install can still
 * execute that file after this directory is removed, so the class remains as
 * an empty provider.
 *
 * @since 3.3.0
 * @package Gravity_Forms\Gravity_Forms\Splash_Page
 */

namespace Gravity_Forms\Gravity_Forms\Splash_Page;

use Gravity_Forms\Gravity_Forms\GF_Service_Container;
use Gravity_Forms\Gravity_Forms\GF_Service_Provider;

/**
 * Satisfies the old splash page service registration without rendering it.
 *
 * @since 3.3.0
 */
class GF_Splash_Page_Service_Provider extends GF_Service_Provider {

	/**
	 * Register nothing. The splash page is gone.
	 *
	 * @since 3.3.0
	 *
	 * @param GF_Service_Container $container Service container.
	 *
	 * @return void
	 */
	public function register( GF_Service_Container $container ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found
	}

}
