<?php
/**
 * Dismissible notice for a new Gravity Forms minor or major release.
 *
 * @package Gravity_Forms\Gravity_Forms\About
 */

namespace Gravity_Forms\Gravity_Forms\About;

/**
 * Renders and dismisses the new-features notice.
 *
 * The notice is shown on Gravity Forms admin screens other than the form editor,
 * the About page, the add-ons browser, and the Help page.
 * Dismissing it stores the current major.minor version. Patch and hotfix
 * releases keep that value, so the notice stays hidden until the next minor
 * or major version. A new installation does not see it until a later upgrade.
 *
 * @since 3.3.0
 */
class GF_New_Features_Notice extends GF_About_Page {

	const DISMISSED_META_KEY = 'gf_dismissed_new_features';
	const AJAX_ACTION        = 'gf_dismiss_new_features';

	/**
	 * Whether the installed version should show the notice given the version the user dismissed.
	 *
	 * @since 3.3.0
	 *
	 * @param string $dismissed Dismissed major.minor version. Empty when the user has not dismissed it.
	 *
	 * @return bool
	 */
	public function is_new_release( $dismissed ) {
		if ( $dismissed === '' || $dismissed === false || $dismissed === null ) {
			return true;
		}

		return version_compare( \GFCommon::get_major_minor_version(), (string) $dismissed, '>' );
	}

	/**
	 * Whether the notice should render on this request.
	 *
	 * @since 3.3.0
	 *
	 * @return bool
	 */
	public function should_display() {
		if ( ! is_admin() || wp_doing_ajax() ) {
			return false;
		}

		if ( \GFForms::get_page() === 'form_editor' ) {
			return false;
		}

		if ( \GFForms::get_page_query_arg() === 'gf_about' ) {
			return false;
		}

		if ( \GFForms::get_page() === 'addons' || \GFForms::get_page_query_arg() === 'gf_help' ) {
			return false;
		}

		if ( get_option( 'gform_pending_installation' ) || $this->installed_on_current_release() ) {
			return false;
		}

		if ( ! \GFCommon::current_user_can_any( \GFCommon::all_caps() ) ) {
			return false;
		}

		$dismissed = get_user_meta( get_current_user_id(), self::DISMISSED_META_KEY, true );

		return $this->is_new_release( $dismissed );
	}

	/**
	 * Whether this site was first installed on the current major.minor release.
	 *
	 * Fresh installs store that version in rg_form_original_version. The notice
	 * waits until a later minor or major upgrade.
	 *
	 * @since 3.3.0
	 *
	 * @return bool
	 */
	private function installed_on_current_release() {
		$original = get_option( 'rg_form_original_version' );

		if ( ! is_string( $original ) || $original === '' ) {
			return false;
		}

		return \GFCommon::get_major_minor_version( $original ) === \GFCommon::get_major_minor_version();
	}

	/**
	 * Store the current major.minor version as dismissed for this user.
	 *
	 * @since 3.3.0
	 *
	 * @return void
	 */
	public function dismiss() {
		update_user_meta( get_current_user_id(), self::DISMISSED_META_KEY, \GFCommon::get_major_minor_version() );
	}

	/**
	 * Ajax handler for the dismiss button.
	 *
	 * @since 3.3.0
	 *
	 * @return void
	 */
	public function ajax_dismiss() {
		check_ajax_referer( self::AJAX_ACTION, 'nonce' );

		if ( ! \GFCommon::current_user_can_any( \GFCommon::all_caps() ) ) {
			wp_send_json_error( null, 403 );
		}

		$this->dismiss();

		wp_send_json_success();
	}

	/**
	 * Output the notice when it should be shown.
	 *
	 * @since 3.3.0
	 *
	 * @return void
	 */
	public function render() {
		if ( ! $this->should_display() ) {
			return;
		}

		$version = \GFCommon::get_major_minor_version();
		$nonce   = wp_create_nonce( self::AJAX_ACTION );
		?>
		<div class="gform-settings__wrapper gform-settings__wrapper--full gform-new-features-slot">
			<section class="gform-new-features" aria-labelledby="gform-new-features-title">
				<div class="gform-new-features__hero">
					<button type="button" class="gform-new-features__dismiss" data-js="gform-new-features-dismiss" data-ajax-action="<?php echo esc_attr( self::AJAX_ACTION ); ?>" data-nonce="<?php echo esc_attr( $nonce ); ?>">
						<span class="gform-icon gform-icon--x-simple" aria-hidden="true"></span>
						<?php esc_html_e( 'Dismiss', 'gravityforms' ); ?>
					</button>
					<div class="gform-new-features__intro">
						<h2 id="gform-new-features-title" class="gform-new-features__title"><?php esc_html_e( 'What\'s New in Gravity Forms', 'gravityforms' ); ?></h2>
						<?php
						echo $this->link( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
							admin_url( 'admin.php?page=gf_about' ),
							sprintf(
								/* translators: %s: the current Gravity Forms major.minor version. */
								esc_html__( 'Learn more about Gravity Forms %s', 'gravityforms' ),
								esc_html( $version )
							),
							'gform-new-features__learn-more',
							false
						);
						?>
					</div>
				</div>
				<ul class="gform-new-features__features">
					<?php foreach ( $this->get_features() as $feature ) : ?>
						<li class="gform-new-features__feature">
							<span class="gform-new-features__icon">
								<span class="<?php echo esc_attr( $feature['icon'] ); ?>" aria-hidden="true"></span>
							</span>
							<div class="gform-new-features__feature-copy">
								<h3 class="gform-new-features__feature-title"><?php echo esc_html( $feature['title'] ); ?></h3>
								<p class="gform-new-features__feature-description"><?php echo esc_html( $feature['description'] ); ?></p>
								<?php
								// phpcs:disable WordPress.Security.EscapeOutput -- these values are sanitized within the link() method
								echo $this->link(
									$feature['url'],
									$feature['link_text'],
									'gform-new-features__link'
								);
								// phpcs:enable WordPress.Security.EscapeOutput
								?>
							</div>
						</li>
					<?php endforeach; ?>
				</ul>
			</section>
		</div>
		<?php
	}

	/**
	 * Features shown in the dismissible notice.
	 *
	 * @since 3.3.0
	 *
	 * @return array
	 */
	private function get_features() {
		return array(
			array(
				'title'       => __( 'Meet the new Slider field', 'gravityforms' ),
				'description' => __( 'Give visitors a quick, visual way to pick a number, perfect for ratings, budgets, and quantities. Works with calculations and conditional logic.', 'gravityforms' ),
				'url'         => 'https://docs.gravityforms.com/slider-field/',
				'link_text'   => __( 'Learn more', 'gravityforms' ),
				'icon'        => 'gform-icon gform-icon--slider',
			),
			array(
				'title'       => __( 'Say hello to the About page', 'gravityforms' ),
				'description' => __( 'Everything about your version of Gravity Forms in one place. See what\'s new, catch up on release notes, and find docs and helpful resources.', 'gravityforms' ),
				'url'         => admin_url( 'admin.php?page=gf_about' ),
				'link_text'   => __( 'View the About page', 'gravityforms' ),
				'icon'        => 'gform-icon gform-icon--consent',
			),
			array(
				'title'       => __( 'Connect with WordPress.com MCP', 'gravityforms' ),
				'description' => __( 'An easier way to bring AI to your forms. Manage Gravity Forms and the rest of your site through one connection, on WordPress.com or sites running Jetpack.', 'gravityforms' ),
				'url'         => 'https://docs.gravityforms.com/gravity-forms-mcp-server-overview/',
				'link_text'   => __( 'Read the documentation', 'gravityforms' ),
				'icon'        => 'gform-icon gform-icon--html-code',
			),
		);
	}
}
