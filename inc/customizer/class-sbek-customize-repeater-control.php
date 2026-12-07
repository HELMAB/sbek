<?php
/**
 * Customizer control for a list of rows (footer phone numbers, social links).
 *
 * The setting holds an array of rows ( [ [ key => value, … ], … ] ); the rows
 * are drawn and edited by assets/js/customize-controls.js (add, remove,
 * reorder), which writes the whole list back to the setting on every change.
 * Saving runs the setting's own sanitize callback, which drops empty rows.
 *
 * @package sbek
 */

defined( 'ABSPATH' ) || exit;

class Sbek_Customize_Repeater_Control extends WP_Customize_Control {

	/**
	 * Control type (matches wp.customize.controlConstructor.sbek_repeater).
	 *
	 * @var string
	 */
	public $type = 'sbek_repeater';

	/**
	 * Columns of a row: key => [ label, type (text|tel|url), placeholder, list? ].
	 *
	 * @var array<string,array{label:string,type:string,placeholder:string,list?:string}>
	 */
	public $fields = array();

	/**
	 * Suggestions for an input with `list` (datalist id => values).
	 *
	 * @var array<string,string[]>
	 */
	public $datalists = array();

	/**
	 * Label of the "add a row" button.
	 *
	 * @var string
	 */
	public $add_label = '';

	public function to_json() {
		parent::to_json();

		$this->json['fields'] = $this->fields;
		$this->json['l10n']   = array(
			'moveUp'   => __( 'Move up', 'sbek' ),
			'moveDown' => __( 'Move down', 'sbek' ),
			'remove'   => __( 'Remove', 'sbek' ),
			/* translators: 1: field label, 2: row number. */
			'rowLabel' => __( '%1$s, row %2$d', 'sbek' ),
		);
	}

	protected function render_content() {
		if ( $this->label ) {
			echo '<span class="customize-control-title">' . esc_html( $this->label ) . '</span>';
		}
		if ( $this->description ) {
			echo '<span class="description customize-control-description">' . esc_html( $this->description ) . '</span>';
		}
		?>
		<div class="sbek-repeater" data-sbek-rows></div>
		<button type="button" class="button sbek-repeater__add" data-sbek-add><?php echo esc_html( $this->add_label ? $this->add_label : __( 'Add', 'sbek' ) ); ?></button>
		<?php foreach ( $this->datalists as $list_id => $values ) : ?>
			<datalist id="<?php echo esc_attr( $list_id ); ?>">
				<?php foreach ( $values as $value ) : ?>
					<option value="<?php echo esc_attr( $value ); ?>"></option>
				<?php endforeach; ?>
			</datalist>
			<?php
		endforeach;
	}
}
