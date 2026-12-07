<?php
/**
 * Appearance → Customize: every theme setting, with a live preview.
 *
 *   Colors (core section)      Brand, top bar and footer colors.
 *   Fonts                      Khmer body / heading fonts, Latin font.
 *   Theme Options (panel)
 *     Homepage sections        Ticker and video block toggles, freshness windows.
 *     Category blocks          Each category's accent color and homepage position (term meta).
 *     Articles                 Author byline.
 *     Footer & contact         About text, email, phone numbers, address, copyright line.
 *     Social links             Footer icons.
 *
 * Logo, site icon, title and tagline are core's Site Identity section. Theme
 * values are sub-keys of the single option `sbek_site_settings`
 * (inc/settings.php); category values use Sbek_Customize_Term_Meta_Setting.
 *
 * @package sbek
 */

defined( 'ABSPATH' ) || exit;

/**
 * Customizer setting ID for a key of the theme option.
 */
function sbek_customize_id( string $key ): string {
	return SBEK_SETTINGS_OPTION . '[' . $key . ']';
}

/**
 * Register a theme-option setting and its control.
 *
 * @param WP_Customize_Manager $wp_customize Customizer.
 * @param string               $key          Key in sbek_site_settings.
 * @param callable             $sanitize     Sanitize callback.
 * @param array<string,mixed>  $control      Control arguments; `class` picks a control class.
 * @param array<string,mixed>  $extra        Extra setting arguments.
 */
function sbek_customize_add( WP_Customize_Manager $wp_customize, string $key, callable $sanitize, array $control, array $extra = array() ): void {
	$wp_customize->add_setting(
		sbek_customize_id( $key ),
		array_merge(
			array(
				'type'              => 'option',
				'capability'        => 'edit_theme_options',
				'default'           => sbek_site_settings_defaults()[ $key ],
				'transport'         => 'refresh',
				'sanitize_callback' => $sanitize,
			),
			$extra
		)
	);

	// Built only now: a control looks its setting up when it is constructed.
	$class = $control['class'] ?? '';
	unset( $control['class'] );

	if ( $class ) {
		$wp_customize->add_control( new $class( $wp_customize, sbek_customize_id( $key ), $control ) );
	} else {
		$wp_customize->add_control( sbek_customize_id( $key ), $control );
	}
}

/**
 * Sanitize a Customizer checkbox to 1 / 0.
 *
 * @param mixed $value Submitted value.
 */
function sbek_customize_sanitize_toggle( $value ): int {
	return (int) rest_sanitize_boolean( $value );
}

/**
 * Sanitize a hex color, falling back to the setting's default.
 *
 * @param mixed                $value   Submitted value.
 * @param WP_Customize_Setting $setting Setting.
 */
function sbek_customize_sanitize_color( $value, $setting ): string {
	return sbek_normalize_hex( (string) $value ) ?: (string) $setting->default;
}

/**
 * Footer email: empty, or a valid address.
 *
 * @param WP_Error $validity Validity object.
 * @param mixed    $value    Submitted value.
 */
function sbek_customize_validate_email( WP_Error $validity, $value ): WP_Error {
	$value = trim( (string) $value );

	if ( '' !== $value && ! is_email( sanitize_email( $value ) ) ) {
		$validity->add( 'invalid_email', __( 'Enter a valid email address, or leave the field empty.', 'sbek' ) );
	}

	return $validity;
}

/**
 * Social links: every filled-in URL must be http(s).
 *
 * @param WP_Error $validity Validity object.
 * @param mixed    $value    Submitted rows.
 */
function sbek_customize_validate_socials( WP_Error $validity, $value ): WP_Error {
	foreach ( (array) $value as $row ) {
		$url = trim( (string) ( ( (array) $row )['url'] ?? '' ) );

		if ( '' !== $url && '' === esc_url_raw( $url, array( 'http', 'https' ) ) ) {
			/* translators: %s: submitted URL. */
			$validity->add( 'invalid_url', sprintf( __( '“%s” is not a valid http(s) address.', 'sbek' ), $url ) );
		}
	}

	return $validity;
}

function sbek_customize_register( WP_Customize_Manager $wp_customize ): void {
	require_once SBEK_DIR . '/inc/customizer/class-sbek-customize-repeater-control.php';
	require_once SBEK_DIR . '/inc/customizer/class-sbek-customize-term-meta-setting.php';

	// ── Colors (core section, also holds the background color) ──────────────
	$colors = array(
		'color_brand'  => array( __( 'Brand color', 'sbek' ), __( 'Menu bar, buttons, ticker label, links and accents. The darker hover shade is derived from it.', 'sbek' ) ),
		'color_top'    => array( __( 'Top bar', 'sbek' ), __( 'Logo bar on desktop and the menu bar on mobile.', 'sbek' ) ),
		'color_footer' => array( __( 'Footer', 'sbek' ), __( 'Footer background.', 'sbek' ) ),
	);
	$priority = 1;
	foreach ( $colors as $key => list( $label, $description ) ) {
		sbek_customize_add(
			$wp_customize,
			$key,
			'sbek_customize_sanitize_color',
			array(
				'class'       => WP_Customize_Color_Control::class,
				'label'       => $label,
				'description' => $description,
				'section'     => 'colors',
				'priority'    => $priority++,
			)
		);
	}

	// ── Fonts ───────────────────────────────────────────────────────────────
	$wp_customize->add_section(
		'sbek_fonts',
		array(
			'title'       => __( 'Fonts', 'sbek' ),
			'description' => __( 'Khmer fonts are hosted on this site (no Google requests); visitors only download the fonts you pick. Latin text (English, numbers) uses the Latin font.', 'sbek' ),
			'priority'    => 41,
		)
	);

	$font_choices = array(
		'body'    => array(),
		'heading' => array(),
	);
	foreach ( sbek_font_choices() as $slug => $font ) {
		foreach ( $font['roles'] as $role ) {
			$font_choices[ $role ][ $slug ] = $font['label'] . ' — ' . $font['note'];
		}
	}
	$fonts = array(
		'font_body'    => array( 'body', __( 'Khmer body text', 'sbek' ), $font_choices['body'] ),
		'font_heading' => array( 'heading', __( 'Khmer headings & menu', 'sbek' ), $font_choices['heading'] ),
		'font_latin'   => array( 'latin', __( 'Latin text', 'sbek' ), wp_list_pluck( sbek_latin_font_choices(), 'label' ) ),
	);
	foreach ( $fonts as $key => list( $role, $label, $choices ) ) {
		sbek_customize_add(
			$wp_customize,
			$key,
			static fn( $value ): string => sbek_sanitize_font( (string) $value, $role ),
			array(
				'type'    => 'select',
				'label'   => $label,
				'section' => 'sbek_fonts',
				'choices' => $choices,
			)
		);
	}

	// ── Theme Options panel ─────────────────────────────────────────────────
	$wp_customize->add_panel(
		'sbek_options',
		array(
			'title'       => __( 'Theme Options', 'sbek' ),
			'description' => __( 'Homepage sections, category blocks, articles, footer details and social links.', 'sbek' ),
			'priority'    => 130,
		)
	);

	// Homepage sections.
	$wp_customize->add_section(
		'sbek_homepage',
		array(
			'title'       => __( 'Homepage sections', 'sbek' ),
			'description' => __( 'Turn sections on or off. The hero grid always shows sticky posts (then the latest).', 'sbek' ),
			'panel'       => 'sbek_options',
		)
	);

	$toggles = array(
		'show_ticker' => array( 'sbek_homepage', __( 'Breaking-news ticker', 'sbek' ), __( 'Scrolling bar under the menu, on every page, with posts marked "Breaking news".', 'sbek' ) ),
		'show_video'  => array( 'sbek_homepage', __( 'Video block', 'sbek' ), __( 'Homepage block listing posts in the "Video" post format.', 'sbek' ) ),
	);

	$freshness = array(
		'breaking_hours' => array( __( 'Breaking news shows for (hours)', 'sbek' ), __( 'A post marked "Breaking news" leaves the ticker this many hours after it was published. 0 means no limit.', 'sbek' ) ),
		'popular_days'   => array( __( 'Popular articles from the last (days)', 'sbek' ), __( 'Only posts published in this window are ranked by their trending score. 0 means no limit.', 'sbek' ) ),
	);

	// Articles.
	$wp_customize->add_section(
		'sbek_articles',
		array(
			'title'       => __( 'Articles', 'sbek' ),
			'description' => __( 'What appears around the story itself.', 'sbek' ),
			'panel'       => 'sbek_options',
			'priority'    => 30,
		)
	);
	$toggles['show_byline'] = array( 'sbek_articles', __( 'Author byline', 'sbek' ), __( 'Show "By: <author>" under the article, linking to the author\'s archive. Turn off if posts are published from a shared account.', 'sbek' ) );

	foreach ( $toggles as $key => list( $section, $label, $description ) ) {
		sbek_customize_add(
			$wp_customize,
			$key,
			'sbek_customize_sanitize_toggle',
			array(
				'type'        => 'checkbox',
				'label'       => $label,
				'description' => $description,
				'section'     => $section,
			)
		);
	}

	$limits = sbek_freshness_limits();
	foreach ( $freshness as $key => list( $label, $description ) ) {
		sbek_customize_add(
			$wp_customize,
			$key,
			static fn( $value ): int => min( $limits[ $key ], absint( $value ) ),
			array(
				'type'        => 'number',
				'label'       => $label,
				'description' => $description,
				'section'     => 'sbek_homepage',
				'input_attrs' => array(
					'min'  => 0,
					'max'  => $limits[ $key ],
					'step' => 1,
				),
			)
		);
	}

	sbek_customize_register_categories( $wp_customize );

	// Footer & contact.
	$wp_customize->add_section(
		'sbek_footer',
		array(
			'title'       => __( 'Footer & contact', 'sbek' ),
			'description' => __( 'Details shown in the footer.', 'sbek' ),
			'panel'       => 'sbek_options',
			'priority'    => 40,
		)
	);

	sbek_customize_add(
		$wp_customize,
		'description',
		'sanitize_textarea_field',
		array(
			'type'        => 'textarea',
			'label'       => __( 'Description', 'sbek' ),
			'description' => __( 'Short description in the footer\'s "About us" column.', 'sbek' ),
			'section'     => 'sbek_footer',
		)
	);
	sbek_customize_add(
		$wp_customize,
		'email',
		'sanitize_email',
		array(
			'type'        => 'email',
			'label'       => __( 'Contact email', 'sbek' ),
			'section'     => 'sbek_footer',
			'input_attrs' => array( 'placeholder' => 'newsroom@example.com' ),
		),
		array( 'validate_callback' => 'sbek_customize_validate_email' )
	);
	sbek_customize_add(
		$wp_customize,
		'phones',
		'sbek_sanitize_phone_rows',
		array(
			'class'     => Sbek_Customize_Repeater_Control::class,
			'label'     => __( 'Phone numbers', 'sbek' ),
			'section'   => 'sbek_footer',
			'add_label' => __( 'Add a phone number', 'sbek' ),
			'fields'    => array(
				'label'  => array(
					'label'       => __( 'Label', 'sbek' ),
					'type'        => 'text',
					'placeholder' => __( 'Label (e.g. Newsroom)', 'sbek' ),
				),
				'number' => array(
					'label'       => __( 'Phone number', 'sbek' ),
					'type'        => 'tel',
					'placeholder' => '+855 12 345 678',
				),
			),
		)
	);
	sbek_customize_add(
		$wp_customize,
		'address',
		'sanitize_textarea_field',
		array(
			'type'        => 'textarea',
			'label'       => __( 'Address', 'sbek' ),
			'description' => __( 'Postal address for the footer.', 'sbek' ),
			'section'     => 'sbek_footer',
		)
	);
	sbek_customize_add(
		$wp_customize,
		'copyright',
		'sanitize_text_field',
		array(
			'type'        => 'text',
			'label'       => __( 'Copyright line', 'sbek' ),
			'description' => __( 'Leave empty for the default. You can use {year} and {site}.', 'sbek' ),
			'section'     => 'sbek_footer',
			'input_attrs' => array( 'placeholder' => '© {year} {site}. All rights reserved.' ),
		)
	);

	// Social links.
	$wp_customize->add_section(
		'sbek_social',
		array(
			'title'       => __( 'Social links', 'sbek' ),
			'description' => __( 'Icons in the footer. Known platforms (Facebook, Instagram, YouTube, TikTok, Telegram, X, LinkedIn, WhatsApp) get their own icon.', 'sbek' ),
			'panel'       => 'sbek_options',
			'priority'    => 50,
		)
	);
	sbek_customize_add(
		$wp_customize,
		'socials',
		'sbek_sanitize_social_rows',
		array(
			'class'     => Sbek_Customize_Repeater_Control::class,
			'label'     => __( 'Social profiles', 'sbek' ),
			'section'   => 'sbek_social',
			'add_label' => __( 'Add a social link', 'sbek' ),
			'fields'    => array(
				'platform' => array(
					'label'       => __( 'Platform', 'sbek' ),
					'type'        => 'text',
					'placeholder' => __( 'Platform (e.g. Facebook)', 'sbek' ),
					'list'        => 'sbek-social-platforms',
				),
				'url'      => array(
					'label'       => __( 'Profile URL', 'sbek' ),
					'type'        => 'url',
					'placeholder' => 'https://facebook.com/yourpage',
				),
			),
			'datalists' => array(
				'sbek-social-platforms' => array( 'Facebook', 'Instagram', 'YouTube', 'TikTok', 'Telegram', 'X', 'LinkedIn', 'WhatsApp' ),
			),
		),
		array( 'validate_callback' => 'sbek_customize_validate_socials' )
	);
}
add_action( 'customize_register', 'sbek_customize_register' );

/**
 * Category blocks: one color and one homepage position per category.
 */
function sbek_customize_register_categories( WP_Customize_Manager $wp_customize ): void {
	$categories = get_terms(
		array(
			'taxonomy'   => 'category',
			'hide_empty' => false,
			'exclude'    => array( (int) get_option( 'default_category' ) ),
		)
	);
	$categories = is_wp_error( $categories ) ? array() : $categories;

	// Homepage blocks first, in their order; the rest alphabetically.
	usort(
		$categories,
		static function ( WP_Term $a, WP_Term $b ): int {
			$oa = (int) get_term_meta( $a->term_id, 'sbek_home_order', true ) ?: PHP_INT_MAX;
			$ob = (int) get_term_meta( $b->term_id, 'sbek_home_order', true ) ?: PHP_INT_MAX;

			return $oa <=> $ob ?: strcmp( $a->name, $b->name );
		}
	);

	$on_home = wp_list_pluck( sbek_get_home_categories(), 'name' );
	/* translators: %s: comma-separated category names. */
	$on_home_text = $on_home ? sprintf( __( 'On the homepage now: %s.', 'sbek' ), implode( ', ', $on_home ) ) : '';

	// Section descriptions are printed as HTML: every part is escaped here.
	$paragraphs = array_filter(
		array(
			sprintf(
				/* translators: %d: maximum number of homepage blocks. */
				__( 'Each category\'s accent color (badges, headers, arrows) and its homepage position. Positions 1, 2, 3… show categories as blocks in that order, up to %d; categories without posts are skipped. Clear a color to follow the brand color.', 'sbek' ),
				SBEK_HOME_BLOCK_LIMIT
			),
			$on_home_text,
			$categories ? '' : __( 'No categories yet. Add them under Posts → Categories.', 'sbek' ),
		)
	);

	$wp_customize->add_section(
		'sbek_categories',
		array(
			'title'       => __( 'Category blocks', 'sbek' ),
			'description' => '<p>' . implode( '</p><p>', array_map( 'esc_html', $paragraphs ) ) . '</p>',
			'panel'       => 'sbek_options',
			'priority'    => 20,
		)
	);

	$priority = 1;
	foreach ( $categories as $category ) {
		$color_id = 'sbek_term_meta[' . $category->term_id . '][sbek_color]';
		$order_id = 'sbek_term_meta[' . $category->term_id . '][sbek_home_order]';

		$wp_customize->add_setting(
			new Sbek_Customize_Term_Meta_Setting(
				$wp_customize,
				$color_id,
				array(
					'capability'        => 'manage_categories',
					'default'           => '',
					'sanitize_callback' => static fn( $value ): string => (string) sanitize_hex_color( (string) $value ),
				)
			)
		);
		$wp_customize->add_setting(
			new Sbek_Customize_Term_Meta_Setting(
				$wp_customize,
				$order_id,
				array(
					'capability'        => 'manage_categories',
					'default'           => 0,
					'sanitize_callback' => 'absint',
				)
			)
		);

		$wp_customize->add_control(
			new WP_Customize_Color_Control(
				$wp_customize,
				$color_id,
				array(
					'label'       => $category->name,
					'description' => sprintf(
						/* translators: %s: number of posts. */
						_n( '%s post', '%s posts', $category->count, 'sbek' ),
						number_format_i18n( $category->count )
					),
					'section'     => 'sbek_categories',
					'priority'    => $priority++,
				)
			)
		);
		$wp_customize->add_control(
			$order_id,
			array(
				'type'        => 'number',
				/* translators: %s: category name. */
				'label'       => sprintf( __( 'Homepage position for %s', 'sbek' ), $category->name ),
				'section'     => 'sbek_categories',
				'priority'    => $priority++,
				'input_attrs' => array(
					'min'         => 0,
					'step'        => 1,
					'placeholder' => '—',
				),
			)
		);
	}
}

/**
 * Repeater control script and styles.
 */
function sbek_customize_controls_assets(): void {
	wp_enqueue_style( 'sbek-customize-controls', SBEK_URI . '/assets/css/customize-controls.css', array(), sbek_asset_version( 'assets/css/customize-controls.css' ) );
	wp_enqueue_script( 'sbek-customize-controls', SBEK_URI . '/assets/js/customize-controls.js', array( 'customize-controls' ), sbek_asset_version( 'assets/js/customize-controls.js' ), true );
}
add_action( 'customize_controls_enqueue_scripts', 'sbek_customize_controls_assets' );
