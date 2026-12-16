<?php
/**
 * Static About page.
 *
 * @package Gravity_Forms\Gravity_Forms\About
 */

namespace Gravity_Forms\Gravity_Forms\About;

/**
 * Renders the About page.
 *
 * @since 3.3.0
 */
class GF_About_Page {

	/**
	 * Whether the current request is the About page.
	 *
	 * @since 3.3.0
	 *
	 * @return bool
	 */
	public function is_about_page() {
		return \GFForms::get_page_query_arg() === 'gf_about';
	}

	/**
	 * Add a body class on the About page.
	 *
	 * @since 3.3.0
	 *
	 * @param string $classes Admin body classes.
	 *
	 * @return string
	 */
	public function body_class( $classes ) {
		if ( $this->is_about_page() ) {
			$classes .= ' gform-about-page';
		}

		return $classes;
	}

	/**
	 * Add an About link to the System Status navigation.
	 *
	 * The link opens the standalone About page, so it is not a System Status subview.
	 *
	 * @since 3.3.0
	 *
	 * @param array $subviews System Status menu items.
	 *
	 * @return array
	 */
	public function system_status_link( $subviews ) {
		$subviews[15] = array(
			'name'  => 'about',
			'label' => esc_html__( 'About', 'gravityforms' ),
			'url'   => admin_url( 'admin.php?page=gf_about' ),
		);

		return $subviews;
	}

	/**
	 * Output the About page.
	 *
	 * The dismissible notice is not shown here. This page is the place the notice links to.
	 *
	 * @since 3.3.0
	 *
	 * @return void
	 */
	public function render() {
		wp_print_styles( array( 'gform_admin', 'gform_settings', 'gform_admin_icons' ) );

		$version = \GFCommon::get_major_minor_version();

		\GFCommon::gf_root_wrapper_open();
		?>
		<article class="gform-about">
			<header class="gform-about__hero">
				<div class="gform-about__hero-inner">
					<div class="gform-about__bar">
						<img class="gform-about__logo" src="<?php echo esc_url( \GFCommon::get_base_url() . '/images/logos/gravity-logo-white.svg' ); ?>" alt="<?php esc_attr_e( 'Gravity Forms', 'gravityforms' ); ?>" width="260" height="33" />
						<p class="gform-about__version">
							<?php
							echo esc_html(
								sprintf(
									/* translators: %s: version number. */
									__( 'Version %s', 'gravityforms' ),
									$version
								)
							);
							?>
						</p>
					</div>
					<div class="gform-about__hero-copy">
						<h1 class="gform-about__title">
							<?php
							echo esc_html(
								sprintf(
									/* translators: %s: the current Gravity Forms major.minor version. */
									__( 'Gravity Forms %s', 'gravityforms' ),
									$version
								)
							);
							?>
						</h1>
						<?php
						// phpcs:disable WordPress.Security.EscapeOutput -- these values are sanitized within the link() method
						echo $this->link(
							$this->get_release_url(),
							sprintf(
								/* translators: %s: the current Gravity Forms major.minor version. */
								__( 'Learn more about Gravity Forms %s', 'gravityforms' ),
								$version
							),
							'gform-about__learn-more'
						);
						// phpcs:enable WordPress.Security.EscapeOutput
						?>
					</div>
				</div>
			</header>

			<div class="gform-about__main">
				<?php
				//$this->render_maintenance();
				$this->render_intro();
				$this->render_highlights();
				$this->render_developer_features();
				$this->render_explore();
				$this->render_resources();
				$this->render_products();
				?>
			</div>
		</article>
		<?php
		\GFCommon::gf_root_wrapper_close();
	}

	/**
	 * Maintenance and security summary.
	 *
	 * @since 3.3.0
	 *
	 * @return void
	 */
	private function render_maintenance() {
		$maintenance = $this->get_maintenance();
		?>
		<section class="gform-about__maintenance">
			<h2><?php echo esc_html( $maintenance['title'] ); ?></h2>
			<hr class="gform-about__divider" />
			<ul class="gform-about__maintenance-items">
				<?php foreach ( $maintenance['items'] as $item ) : ?>
					<li>
						<h3>
							<?php
							echo esc_html(
								sprintf(
									/* translators: %s: Gravity Forms version. */
									__( 'Version %s', 'gravityforms' ),
									$item['version']
								)
							);
							?>
						</h3>
						<p class="gform-about__maintenance-summary">
							<span><?php echo esc_html( $item['summary'] ); ?></span>
							<?php
							// phpcs:disable WordPress.Security.EscapeOutput -- these values are sanitized within the link() method
							echo $this->link(
								$this->get_patch_release_url( $item['version'] ),
								__( 'Release notes', 'gravityforms' ),
								'gform-about__release-link'
							);
							// phpcs:enable WordPress.Security.EscapeOutput
							?>
						</p>
					</li>
				<?php endforeach; ?>
			</ul>
		</section>
		<?php
	}

	/**
	 * "What's new" introduction.
	 *
	 * @since 3.3.0
	 *
	 * @return void
	 */
	private function render_intro() {
		?>
		<header class="gform-about__intro">
			<h2>
				<?php
				echo esc_html(
					sprintf(
						/* translators: %s: the current Gravity Forms major.minor version. */
						__( 'What’s new in %s', 'gravityforms' ),
						\GFCommon::get_major_minor_version()
					)
				);
				?>
			</h2>
			<p><?php esc_html_e( 'A brand new Slider field for your forms, plus important work behind the scenes.', 'gravityforms' ); ?></p>
		</header>
		<?php
	}

	/**
	 * Feature highlights with screenshots.
	 *
	 * @since 3.3.0
	 *
	 * @return void
	 */
	private function render_highlights() {
		?>
		<div class="gform-about__highlights">
			<?php foreach ( $this->get_features() as $feature ) : ?>
				<section class="gform-about__highlight<?php echo ! empty( $feature['reverse'] ) ? ' gform-about__highlight--reverse' : ''; ?>">
					<div class="gform-about__media">
						<img class="gform-about__shot" src="<?php echo esc_url( $this->asset_url( $feature['image'] ) ); ?>" alt="<?php echo esc_attr( $feature['image_alt'] ); ?>" />
					</div>
					<div class="gform-about__highlight-copy">
						<h3><?php echo esc_html( $feature['title'] ); ?></h3>
						<p><?php echo esc_html( $feature['description'] ); ?></p>
						<?php
						// phpcs:disable WordPress.Security.EscapeOutput -- these values are sanitized within the link() method
						echo $this->link(
							$feature['url'],
							__( 'Read More', 'gravityforms' ),
							'gform-about__button'
						);
						// phpcs:enable WordPress.Security.EscapeOutput
						?>
					</div>
				</section>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * Smaller developer highlights.
	 *
	 * @since 3.3.0
	 *
	 * @return void
	 */
	private function render_developer_features() {
		$developer = $this->get_developer_features();
		?>
		<section class="gform-about__developer">
			<h2><?php echo esc_html( $developer['title'] ); ?></h2>
			<ul>
				<?php foreach ( $developer['items'] as $item ) : ?>
					<li>
						<span class="gform-about__icon">
							<?php echo $this->icon( $item['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</span>
						<div>
							<h3><?php echo esc_html( $item['title'] ); ?></h3>
							<p><?php echo esc_html( $item['description'] ); ?></p>
						</div>
					</li>
				<?php endforeach; ?>
			</ul>
		</section>
		<?php
	}

	/**
	 * Explore call to action for the release documentation.
	 *
	 * @since 3.3.0
	 *
	 * @return void
	 */
	private function render_explore() {
		$explore = $this->get_explore();
		?>
		<section class="gform-about__explore">
			<span class="gform-about__explore-icon">
				<?php echo $this->icon( $explore['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</span>
			<div class="gform-about__explore-copy">
				<h2><?php echo esc_html( $explore['title'] ); ?></h2>
				<div class="gform-about__explore-details">
					<p><?php echo esc_html( $explore['description'] ); ?></p>
					<?php
					// phpcs:disable WordPress.Security.EscapeOutput -- these values are sanitized within the link() method
					echo $this->link(
						$explore['url'],
						$explore['link_label'],
						'gform-about__text-link'
					);
					// phpcs:enable WordPress.Security.EscapeOutput
					?>
				</div>
			</div>
		</section>
		<?php
	}

	/**
	 * Documentation and changelog links.
	 *
	 * @since 3.3.0
	 *
	 * @return void
	 */
	private function render_resources() {
		$resources = $this->get_resources();
		?>
		<section class="gform-about__resources">
			<h2><?php echo esc_html( $resources['title'] ); ?></h2>
			<ul>
				<?php foreach ( $resources['items'] as $item ) : ?>
					<li>
						<span class="gform-about__icon">
							<?php echo $this->icon( $item['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</span>
						<div>
							<h3><?php echo esc_html( $item['title'] ); ?></h3>
							<p><?php echo esc_html( $item['description'] ); ?></p>
							<?php
							// phpcs:disable WordPress.Security.EscapeOutput -- these values are sanitized within the link() method
							echo $this->link(
								$item['url'],
								$item['link_label'],
								'gform-about__text-link'
							);
							// phpcs:enable WordPress.Security.EscapeOutput
							?>
						</div>
					</li>
				<?php endforeach; ?>
			</ul>
		</section>
		<?php
	}

	/**
	 * Related product cards.
	 *
	 * @since 3.3.0
	 *
	 * @return void
	 */
	private function render_products() {
		?>
		<ul class="gform-about__products">
			<?php foreach ( $this->get_products() as $product ) : ?>
				<li class="gform-about__product">
					<img src="<?php echo esc_url( $this->asset_url( $product['image'] ) ); ?>" alt="<?php echo esc_attr( $product['image_alt'] ); ?>" />
					<div class="gform-about__product-copy">
						<h2><?php echo esc_html( $product['title'] ); ?></h2>
						<p><?php echo esc_html( $product['description'] ); ?></p>
						<?php
						// phpcs:disable WordPress.Security.EscapeOutput -- these values are sanitized within the link() method
						echo $this->link(
							$product['url'],
							$product['link_label'],
							'gform-about__text-link'
						);
						// phpcs:enable WordPress.Security.EscapeOutput
						?>
					</div>
				</li>
			<?php endforeach; ?>
		</ul>
		<?php
	}

	/**
	 * Link markup. External links open in a new tab and include the external-link icon.
	 *
	 * @since 3.3.0
	 *
	 * @param string $url      Destination URL.
	 * @param string $label    Visible link text.
	 * @param string $class    CSS class.
	 * @param bool   $external Whether the link opens in a new tab.
	 *
	 * @return string
	 */
	protected function link( $url, $label, $class, $external = true ) {
		$external_markup = '';

		if ( $external ) {
			$external_markup = sprintf(
				'<span class="screen-reader-text"> %1$s</span><span class="gform-icon gform-icon--external-link" aria-hidden="true"></span>',
				esc_html__( '(opens in a new tab)', 'gravityforms' )
			);
		}

		return sprintf(
			'<a class="%1$s" href="%2$s"%3$s>%4$s%5$s</a>',
			esc_attr( $class ),
			esc_url( $url ),
			$external_markup ? ' target="_blank" rel="noopener noreferrer"' : '',
			esc_html( $label ),
			$external_markup
		);
	}

	/**
	 * URL for the current major or minor release's key-features documentation.
	 *
	 * @since 3.3.0
	 *
	 * @return string
	 */
	private function get_release_url() {
		$version_slug = str_replace( '.', '-', \GFCommon::get_major_minor_version() );

		return "https://docs.gravityforms.com/gravity-forms-{$version_slug}-key-features/";
	}

	/**
	 * URL for a patch release announcement.
	 *
	 * @since 3.3.0
	 *
	 * @param string $version Patch version, for example "3.1.1".
	 *
	 * @return string
	 */
	private function get_patch_release_url( $version ) {
		$version_slug = str_replace( '.', '-', $version );

		return "https://www.gravityforms.com/blog/gravity-forms-{$version_slug}/";
	}

	/**
	 * URL for a file in images/about.
	 *
	 * @since 3.3.0
	 *
	 * @param string $file File name.
	 *
	 * @return string
	 */
	private function asset_url( $file ) {
		return \GFCommon::get_base_url() . '/images/about/' . ltrim( $file, '/' );
	}

	/**
	 * Icon font markup.
	 *
	 * @since 3.3.0
	 *
	 * @param string $class Icon classes, for example "gform-icon gform-icon--international".
	 *
	 * @return string
	 */
	private function icon( $class ) {
		$class = preg_replace( '/[^a-z0-9 _-]/', '', (string) $class );

		if ( $class === '' ) {
			return '';
		}

		return sprintf( '<span class="%s" aria-hidden="true"></span>', esc_attr( $class ) );
	}

	/**
	 * Feature highlights shown on the About page.
	 *
	 * @since 3.3.0
	 *
	 * @return array
	 */
	private function get_features() {
		$version = \GFCommon::get_major_minor_version();

		return array(
			array(
				'title'       => __( 'Introducing the Slider field', 'gravityforms' ),
				'description' => __( 'Your forms just got more interactive. With the new Slider field, visitors drag to choose a value, providing a more engaging experience and instant visual feedback. Set your range and step size, and use it with calculations and conditional logic. Ideal for survey ratings, quote request budgets, and quantities on order or booking forms.
', 'gravityforms' ),
				'url'         => $this->get_release_url(),
				'image'       => 'slider.png',
				'image_alt'   => __( 'Slider Field in Gravity Forms 3.3', 'gravityforms' ),
			),
			array(
				'title'       => __( 'Manage forms through WordPress.com MCP', 'gravityforms' ),
				'description' => __( 'With WordPress.com MCP, your AI agent can build forms and search entries alongside the rest of your site, through one connection. It\'s available for sites hosted on WordPress.com and self-hosted sites running Jetpack. Select WordPress.com in your MCP settings, then choose which tools your agent can use. Ideal for agencies managing forms across multiple sites.', 'gravityforms' ),
				'url'         => $this->get_release_url(),
				'image'       => 'mcp.png',
				'image_alt'   => __( 'MCP in Gravity Forms 3.3', 'gravityforms' ),
				'reverse'     => true,
			),
		);
	}

	/**
	 * Maintenance releases shown on the About page.
	 *
	 * @since 3.3.0
	 *
	 * @return array
	 */
	private function get_maintenance() {
		return array(
			'title' => __( 'Maintenance and Security Releases', 'gravityforms' ),
			'items' => array(
				array(
					'version' => '3.2.3',
					'summary' => __( 'Summary of fixed and security improvements.', 'gravityforms' ),
				),
				array(
					'version' => '3.2.2',
					'summary' => __( 'Summary of fixed and security improvements.', 'gravityforms' ),
				),
				array(
					'version' => '3.2.1',
					'summary' => __( 'Summary of fixed and security improvements.', 'gravityforms' ),
				),
			),
		);
	}

	/**
	 * Smaller developer highlights shown on the About page.
	 *
	 * @since 3.3.0
	 *
	 * @return array
	 */
	private function get_developer_features() {
		return array(
			'title' => __( 'Security and Developer Updates', 'gravityforms' ),
			'items' => array(
				array(
					'title'       => __( 'Merge tags, rebuilt behind the scenes', 'gravityforms' ),
					'description' => __( 'We\'ve rewritten the JavaScript behind merge tags to use our new fields API, in preparation for upcoming conditional logic updates. Nothing changes for your existing forms, but if you build custom fields or add-ons, we recommend testing them with this release.', 'gravityforms' ),
					'icon'        => 'gform-icon gform-icon--sparkle',
				),
				array(
					'title'       => __( 'Security enhancements', 'gravityforms' ),
					'description' => __( 'Gravity Forms 3.3 includes a number of security enhancements, so we recommend updating as soon as you can. If you think you\'ve found a security issue, please tell us directly. Every report helps us fix issues quickly and keep every site protected.', 'gravityforms' ),
					'icon'        => 'gform-icon gform-icon--html-code',
				),
			),
		);
	}

	/**
	 * Explore call to action shown on the About page.
	 *
	 * @since 3.3.0
	 *
	 * @return array
	 */
	private function get_explore() {
		$version = \GFCommon::get_major_minor_version();

		return array(
			'title'       => sprintf(
				/* translators: %s: version number. */
				__( 'Explore Gravity Forms %s', 'gravityforms' ),
				$version
			),
			'description' => __( 'Discover the key features, improvements, and upgrade guidance included in this release.', 'gravityforms' ),
			'url'         => $this->get_release_url(),
			'link_label'  => __( 'View release documentation', 'gravityforms' ),
			'icon'        => 'gform-common-icon gform-common-icon--document-text',
		);
	}

	/**
	 * Documentation links shown on the About page.
	 *
	 * @since 3.3.0
	 *
	 * @return array
	 */
	private function get_resources() {
		$version = \GFCommon::get_major_minor_version();

		return array(
			'title' => __( 'Additional Resources', 'gravityforms' ),
			'items' => array(
				array(
					'title'       => __( 'Release Documentation', 'gravityforms' ),
					'description' => sprintf(
						/* translators: %s: the current Gravity Forms major.minor version. */
						__( 'Explore Gravity Forms %s release documentation, including key features, accessibility improvements, international phone fields, and upgrade guidance.', 'gravityforms' ),
						$version
					),
					'url'         => $this->get_release_url(),
					'link_label'  => __( 'View documentation', 'gravityforms' ),
					'icon'        => 'gform-common-icon gform-common-icon--document-text',
				),
				array(
					'title'       => __( 'Release Notes & Changelog', 'gravityforms' ),
					'description' => __( 'Review the complete list of changes, including new features, bug fixes, and security improvements.', 'gravityforms' ),
					'url'         => 'https://docs.gravityforms.com/gravityforms-change-log/',
					'link_label'  => __( 'View changelog', 'gravityforms' ),
					'icon'        => 'gform-common-icon gform-common-icon--document-text',
				),
			),
		);
	}

	/**
	 * Related product cards shown on the About page.
	 *
	 * @since 3.3.0
	 *
	 * @return array
	 */
	private function get_products() {
		return array(
			array(
				'title'       => __( 'Gravity Flow', 'gravityforms' ),
				'description' => __( 'Streamline business processes with automated workflows, approvals, and task management.', 'gravityforms' ),
				'url'         => 'https://www.gravityforms.com/gravity-flow/?utm_campaign=58856248-gravity-forms-help-page&utm_source=gravity-forms-plugin&utm_medium=wp-admin&utm_content=gravity-flow',
				'link_label'  => __( 'View Gravity Flow', 'gravityforms' ),
				'image'       => 'product-flow.png',
				'image_alt'   => __( 'Gravity Flow', 'gravityforms' ),
			),
			array(
				'title'       => __( 'Gravity SMTP', 'gravityforms' ),
				'description' => __( 'Improve email deliverability with reliable sending, tracking, and email management tools.', 'gravityforms' ),
				'url'         => 'https://www.gravityforms.com/gravity-smtp/?utm_campaign=58856248-gravity-forms-help-page&utm_source=gravity-forms-plugin&utm_medium=wp-admin&utm_content=gravity-smtp',
				'link_label'  => __( 'View Gravity SMTP', 'gravityforms' ),
				'image'       => 'product-smtp.png',
				'image_alt'   => __( 'Gravity SMTP', 'gravityforms' ),
			),
			array(
				'title'       => __( 'Gravity Labs', 'gravityforms' ),
				'description' => __( 'Explore experimental add-ons, integrations, and new ways to extend Gravity Forms.', 'gravityforms' ),
				'url'         => 'https://labs.gravity.com/?utm_campaign=58856248-gravity-forms-help-page&utm_source=gravity-forms-plugin&utm_medium=wp-admin&utm_content=gravity-labs',
				'link_label'  => __( 'View Gravity Labs', 'gravityforms' ),
				'image'       => 'product-labs.png',
				'image_alt'   => __( 'Gravity Labs', 'gravityforms' ),
			),
		);
	}

}
