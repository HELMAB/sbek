<?php
/**
 * Customizer setting stored in category term meta (`sbek_color`,
 * `sbek_home_order`), so the category blocks can be arranged with a live
 * preview. Setting IDs look like `sbek_term_meta[12][sbek_color]`.
 *
 * Empty values (no color = follow the brand color, position 0 = not on the
 * homepage) delete the meta, like the category screen does.
 *
 * @package sbek
 */

defined( 'ABSPATH' ) || exit;

class Sbek_Customize_Term_Meta_Setting extends WP_Customize_Setting {

	/**
	 * Setting type.
	 *
	 * @var string
	 */
	public $type = 'sbek_term_meta';

	/**
	 * Category term ID.
	 *
	 * @var int
	 */
	public $term_id = 0;

	/**
	 * Term meta key.
	 *
	 * @var string
	 */
	public $meta_key = ''; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- not a query.

	/**
	 * @param WP_Customize_Manager $manager Customizer instance.
	 * @param string               $id      sbek_term_meta[{term_id}][{meta key}].
	 * @param array<string,mixed>  $args    Setting arguments.
	 */
	public function __construct( $manager, $id, $args = array() ) {
		parent::__construct( $manager, $id, $args );

		$this->term_id  = absint( $this->id_data['keys'][0] ?? 0 );
		$this->meta_key = (string) ( $this->id_data['keys'][1] ?? '' );

		if ( ! $this->term_id || ! in_array( $this->meta_key, array( 'sbek_color', 'sbek_home_order' ), true ) ) {
			throw new InvalidArgumentException( 'Invalid term meta setting ID.' );
		}
	}

	/**
	 * Stored value ('' or a hex color; 0 or a position).
	 *
	 * @return string|int
	 */
	public function value() {
		$value = get_term_meta( $this->term_id, $this->meta_key, true );

		return 'sbek_home_order' === $this->meta_key ? absint( $value ) : (string) $value;
	}

	/**
	 * Show the unsaved value in the preview.
	 */
	public function preview() {
		if ( $this->is_previewed ) {
			return true;
		}

		$value = $this->post_value();
		if ( null === $value ) {
			return false;
		}

		$this->is_previewed = true;

		add_filter(
			'get_term_metadata',
			function ( $check, $object_id, $meta_key ) use ( $value ) {
				if ( (int) $object_id === $this->term_id && $meta_key === $this->meta_key ) {
					return array( $value );
				}

				return $check;
			},
			10,
			3
		);

		return true;
	}

	/**
	 * Save the value (registered term-meta sanitizers apply).
	 *
	 * @param string|int $value Sanitized value.
	 * @return bool
	 */
	protected function update( $value ) {
		if ( '' === $value || 0 === $value || '0' === $value || null === $value ) {
			delete_term_meta( $this->term_id, $this->meta_key );
		} else {
			update_term_meta( $this->term_id, $this->meta_key, $value );
		}

		return true;
	}
}
