<?php
/**
 * The theme's settings: one option, `sbek_site_settings` (WordPress.org
 * allows a theme a single option), edited in Appearance → Customize
 * (inc/customizer.php) and read with sbek_site_setting().
 *
 *   Design     color_brand, color_top, color_footer, font_body, font_heading,
 *              font_latin (validated again on output by sbek_design()).
 *   Homepage   show_ticker, show_video, breaking_hours, popular_days.
 *   Articles   show_byline.
 *   Footer     description, email, phones[], address, copyright.
 *   Social     socials[].
 *
 * The Customizer saves the whole array through update_option(), so the
 * sanitizer registered here runs on every save — and on update_option()
 * calls from anywhere else (WP-CLI, the companion plugin's demo importer).
 *
 * @package sbek
 */

defined( 'ABSPATH' ) || exit;

const SBEK_SETTINGS_OPTION = 'sbek_site_settings';

/**
 * Default shape of the settings array.
 *
 * @return array<string,mixed>
 */
function sbek_site_settings_defaults(): array {
	return array(
		// Design.
		'color_brand'    => SBEK_BRAND_COLOR,
		'color_top'      => SBEK_TOPBAR_COLOR,
		'color_footer'   => SBEK_FOOTER_COLOR,
		'font_body'      => 'battambang',
		'font_heading'   => 'koulen',
		'font_latin'     => 'arial',
		// Homepage and articles.
		'show_ticker'    => 1,
		'show_video'     => 1,
		'show_byline'    => 1,
		'breaking_hours' => 48,
		'popular_days'   => 7,
		// Contact & footer.
		'description'    => '',
		'email'          => '',
		'phones'         => array(),
		'address'        => '',
		'copyright'      => '',
		// Social.
		'socials'        => array(),
	);
}

function sbek_register_site_settings(): void {
	register_setting(
		'sbek_theme_options',
		SBEK_SETTINGS_OPTION,
		array(
			'type'              => 'array',
			'sanitize_callback' => 'sbek_sanitize_site_settings',
			'default'           => sbek_site_settings_defaults(),
			'show_in_rest'      => false,
		)
	);
}
// On `init` (not admin_init) so the sanitizer also runs for update_option()
// calls made outside wp-admin (WP-CLI, the demo importer, the Customizer).
add_action( 'init', 'sbek_register_site_settings' );

/**
 * Upper limits of the freshness windows (0 = no limit).
 *
 * @return array<string,int> setting key => maximum.
 */
function sbek_freshness_limits(): array {
	return array(
		'breaking_hours' => 720,
		'popular_days'   => 365,
	);
}

/**
 * Sanitize the whole settings array before it is stored. Expects unslashed
 * input. Keys that are absent keep their default.
 *
 * @param mixed $input Raw value.
 * @return array<string,mixed>
 */
function sbek_sanitize_site_settings( $input ): array {
	$input = is_array( $input ) ? $input : array();
	$clean = sbek_site_settings_defaults();

	$clean['copyright'] = sanitize_text_field( (string) ( $input['copyright'] ?? '' ) );

	foreach ( array( 'description', 'address' ) as $key ) {
		$clean[ $key ] = sanitize_textarea_field( (string) ( $input[ $key ] ?? '' ) );
	}

	// Design: hex colors only; fonts only from the whitelist for their role.
	foreach ( array( 'color_brand', 'color_top', 'color_footer' ) as $key ) {
		$clean[ $key ] = sbek_normalize_hex( (string) ( $input[ $key ] ?? '' ) ) ?: $clean[ $key ];
	}

	foreach ( array( 'font_body' => 'body', 'font_heading' => 'heading' ) as $key => $role ) {
		$clean[ $key ] = sbek_sanitize_font( (string) ( $input[ $key ] ?? '' ), $role );
	}
	$clean['font_latin'] = sbek_sanitize_font( (string) ( $input['font_latin'] ?? '' ), 'latin' );

	// Toggles: a missing key (e.g. a partial update from code) keeps the default "on".
	foreach ( array( 'show_ticker', 'show_video', 'show_byline' ) as $key ) {
		$clean[ $key ] = array_key_exists( $key, $input ) ? (int) (bool) $input[ $key ] : 1;
	}

	// Time windows (0 = no limit); a missing key keeps the default.
	foreach ( sbek_freshness_limits() as $key => $max ) {
		if ( array_key_exists( $key, $input ) && '' !== trim( (string) $input[ $key ] ) ) {
			$clean[ $key ] = min( $max, absint( $input[ $key ] ) );
		}
	}

	$email          = sanitize_email( (string) ( $input['email'] ?? '' ) );
	$clean['email'] = is_email( $email ) ? $email : '';

	$clean['phones']  = sbek_sanitize_phone_rows( $input['phones'] ?? array() );
	$clean['socials'] = sbek_sanitize_social_rows( $input['socials'] ?? array() );

	return $clean;
}

/**
 * A font slug from the whitelist for its role, else the role's default.
 *
 * @param string $slug Submitted slug.
 * @param string $role body | heading | latin.
 */
function sbek_sanitize_font( string $slug, string $role ): string {
	$slug = sanitize_key( $slug );

	if ( 'latin' === $role ) {
		return isset( sbek_latin_font_choices()[ $slug ] ) ? $slug : 'arial';
	}

	$fonts = sbek_font_choices();

	if ( isset( $fonts[ $slug ] ) && in_array( $role, $fonts[ $slug ]['roles'], true ) ) {
		return $slug;
	}

	return 'heading' === $role ? 'koulen' : 'battambang';
}

/**
 * Footer phone numbers: rows of { label, number }; rows without a number are dropped.
 *
 * @param mixed $rows Submitted rows.
 * @return array<int,array{label:string,number:string}>
 */
function sbek_sanitize_phone_rows( $rows ): array {
	$clean = array();

	foreach ( (array) $rows as $row ) {
		$row    = (array) $row;
		$number = sanitize_text_field( (string) ( $row['number'] ?? '' ) );

		if ( '' !== $number ) {
			$clean[] = array(
				'label'  => sanitize_text_field( (string) ( $row['label'] ?? '' ) ),
				'number' => $number,
			);
		}
	}

	return $clean;
}

/**
 * Social links: rows of { platform, url }; rows without a valid http(s) URL are dropped.
 *
 * @param mixed $rows Submitted rows.
 * @return array<int,array{platform:string,url:string}>
 */
function sbek_sanitize_social_rows( $rows ): array {
	$clean = array();

	foreach ( (array) $rows as $row ) {
		$row = (array) $row;
		$url = esc_url_raw( trim( (string) ( $row['url'] ?? '' ) ), array( 'http', 'https' ) );

		if ( '' !== $url ) {
			$clean[] = array(
				'platform' => sanitize_text_field( (string) ( $row['platform'] ?? '' ) ),
				'url'      => $url,
			);
		}
	}

	return $clean;
}

/**
 * Read a site setting (or the whole array when $key is null).
 *
 * @param string|null $key     Setting key.
 * @param mixed       $default Fallback when unset.
 * @return mixed
 */
function sbek_site_setting( ?string $key = null, $default = null ) {
	$settings = wp_parse_args( (array) get_option( SBEK_SETTINGS_OPTION, array() ), sbek_site_settings_defaults() );

	if ( null === $key ) {
		return $settings;
	}

	return $settings[ $key ] ?? $default;
}

/**
 * Whether a homepage/article section is switched on in the Customizer.
 *
 * @param string $section ticker | video | byline.
 */
function sbek_section_enabled( string $section ): bool {
	return (bool) sbek_site_setting( 'show_' . $section, 1 );
}

/**
 * Footer copyright line for the current language. `{year}` and `{site}` are
 * replaced; empty falls back to the translated default.
 */
function sbek_copyright_text(): string {
	$custom = trim( sbek_site_text( 'copyright' ) );

	if ( '' === $custom ) {
		/* translators: 1: year, 2: site name. */
		return sprintf( __( '© %1$s %2$s. All rights reserved.', 'sbek' ), wp_date( 'Y' ), get_bloginfo( 'name' ) );
	}

	return strtr(
		$custom,
		array(
			'{year}' => wp_date( 'Y' ),
			'{site}' => get_bloginfo( 'name' ),
		)
	);
}
