<?php
/**
 * Quick Order Popup module.
 *
 * Renders a "Quick Order" button that opens a popup with an order
 * form, so customers can order without leaving the page. The popup
 * is rendered once in the footer when the shortcode is used on the
 * page.
 *
 * Ported from the standalone "Quick Order Popup" plugin, rewritten
 * to the toolkit's standards: the global state array is gone (the
 * module keeps its own instance state), the form id, popup heading
 * and button text are settings instead of hardcoded values, and the
 * shortcode is available under its legacy name as well as a new
 * toolkit name.
 *
 * @package WPStoreToolkit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Quick Order Popup module.
 */
class WPST_Quick_Order extends WPST_Module {

	/**
	 * Legacy shortcode, kept for existing content.
	 *
	 * @var string
	 */
	const LEGACY_SHORTCODE = 'dathangnhanh';

	/**
	 * Toolkit shortcode.
	 *
	 * @var string
	 */
	const SHORTCODE = 'wpst_quick_order';

	/**
	 * Id of the single popup rendered in the footer.
	 *
	 * @var string
	 */
	const POPUP_ID = 'wpst-quick-order-popup';

	/**
	 * Module id.
	 *
	 * @var string
	 */
	protected $id = 'quick-order';

	/**
	 * Module title.
	 *
	 * @var string
	 */
	protected $title = 'Quick Order Popup';

	/**
	 * Module description.
	 *
	 * @var string
	 */
	protected $description = 'A "Quick Order" button that opens a popup with an order form (WPForms). Hidden in Flatsome Quick View, the admin and AJAX requests.';

	/**
	 * Whether the shortcode was used on the current page.
	 *
	 * The footer popup is only rendered when a button was printed.
	 *
	 * @var bool
	 */
	private $shortcode_used = false;

	/**
	 * Form id resolved from the first shortcode on the page.
	 *
	 * All buttons on a page open the same popup, so the first
	 * shortcode's form id wins; later shortcodes reuse it.
	 *
	 * @var int
	 */
	private $form_id = 0;

	/**
	 * Hooks the module into WordPress.
	 */
	public function init() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_shortcode( self::LEGACY_SHORTCODE, array( $this, 'render_shortcode' ) );
		add_shortcode( self::SHORTCODE, array( $this, 'render_shortcode' ) );
		add_action( 'wp_footer', array( $this, 'render_popup_in_footer' ) );
	}

	/**
	 * Registers the module's settings fields.
	 */
	public function register_settings() {
		add_settings_section(
			'wpst_quick_order_section',
			__( 'Quick Order Popup', 'wp-store-toolkit' ),
			array( $this, 'render_section' ),
			WPST_Settings::PAGE_SLUG
		);

		add_settings_field(
			'wpst_quick_order_form_id',
			__( 'Order form ID', 'wp-store-toolkit' ),
			array( $this, 'render_form_id_field' ),
			WPST_Settings::PAGE_SLUG,
			'wpst_quick_order_section'
		);

		add_settings_field(
			'wpst_quick_order_heading',
			__( 'Popup heading', 'wp-store-toolkit' ),
			array( $this, 'render_heading_field' ),
			WPST_Settings::PAGE_SLUG,
			'wpst_quick_order_section'
		);

		add_settings_field(
			'wpst_quick_order_button_text',
			__( 'Button text', 'wp-store-toolkit' ),
			array( $this, 'render_button_text_field' ),
			WPST_Settings::PAGE_SLUG,
			'wpst_quick_order_section'
		);
	}

	/**
	 * Prints the Quick Order section intro.
	 */
	public function render_section() {
		echo '<p>' . esc_html__( 'Order form and texts for the Quick Order popup. The button is added with the [wpst_quick_order] shortcode (the legacy [dathangnhanh] shortcode still works).', 'wp-store-toolkit' ) . '</p>';
	}

	/**
	 * Prints the order form ID field.
	 */
	public function render_form_id_field() {
		printf(
			'<input type="number" min="0" step="1" name="%1$s[module_settings][%2$s][form_id]" value="%3$d" class="small-text" />',
			esc_attr( WPST_Settings::OPTION_NAME ),
			esc_attr( $this->id ),
			$this->get_form_id()
		);
		echo '<p class="description">' . esc_html__( 'ID of the WPForms order form shown in the popup. Required: without a form ID the shortcode renders nothing.', 'wp-store-toolkit' ) . '</p>';
	}

	/**
	 * Prints the popup heading field.
	 */
	public function render_heading_field() {
		printf(
			'<input type="text" name="%1$s[module_settings][%2$s][heading]" value="%3$s" class="regular-text" />',
			esc_attr( WPST_Settings::OPTION_NAME ),
			esc_attr( $this->id ),
			esc_attr( $this->get_text( 'heading', __( 'Quick Order', 'wp-store-toolkit' ) ) )
		);
		echo '<p class="description">' . esc_html__( 'Heading shown at the top of the popup.', 'wp-store-toolkit' ) . '</p>';
	}

	/**
	 * Prints the button text field.
	 */
	public function render_button_text_field() {
		printf(
			'<input type="text" name="%1$s[module_settings][%2$s][button_text]" value="%3$s" class="regular-text" />',
			esc_attr( WPST_Settings::OPTION_NAME ),
			esc_attr( $this->id ),
			esc_attr( $this->get_text( 'button_text', __( 'Quick Order', 'wp-store-toolkit' ) ) )
		);
		echo '<p class="description">' . esc_html__( 'Default text of the button. It can be overridden per shortcode with the button_text attribute.', 'wp-store-toolkit' ) . '</p>';
	}

	/**
	 * Enqueues the module's front-end assets.
	 */
	public function enqueue_assets() {
		if ( ! is_singular() ) {
			return;
		}

		wp_enqueue_style(
			'wpst-quick-order',
			WPST_PLUGIN_URL . 'assets/css/quick-order.css',
			array(),
			WPST_VERSION
		);

		wp_enqueue_script(
			'wpst-quick-order',
			WPST_PLUGIN_URL . 'assets/js/quick-order.js',
			array(),
			WPST_VERSION,
			true
		);
	}

	/**
	 * Renders the Quick Order button.
	 *
	 * The shortcode only renders a button; the popup itself is
	 * printed once in the footer. The button is suppressed in the
	 * admin, in Flatsome Quick View (?ux_qv) and in AJAX requests,
	 * where a popup would make no sense.
	 *
	 * Shortcode attributes: form_id (falls back to the configured
	 * form ID) and button_text (falls back to the configured text).
	 *
	 * @param array  $atts    Shortcode attributes.
	 * @param string $content Shortcode content (unused).
	 * @param string $tag     Shortcode tag used.
	 * @return string
	 */
	public function render_shortcode( $atts, $content = '', $tag = '' ) {
		if ( is_admin() || isset( $_GET['ux_qv'] ) || ( defined( 'DOING_AJAX' ) && DOING_AJAX ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only presence check for the Flatsome Quick View flag.
			return '';
		}

		$atts = shortcode_atts(
			array(
				'form_id'     => $this->get_form_id(),
				'button_text' => $this->get_text( 'button_text', __( 'Quick Order', 'wp-store-toolkit' ) ),
			),
			$atts,
			'' !== $tag ? $tag : self::SHORTCODE
		);

		$form_id = absint( $atts['form_id'] );

		if ( 0 === $form_id ) {
			return '';
		}

		// The first shortcode on the page decides which form the
		// shared popup shows; later buttons reuse it.
		if ( ! $this->shortcode_used ) {
			$this->form_id = $form_id;
		}

		$this->shortcode_used = true;

		ob_start();
		?>
		<div class="wpst-quick-order-button-container">
			<button class="wpst-quick-order-open single_add_to_cart_button button alt" data-popup-id="<?php echo esc_attr( self::POPUP_ID ); ?>">
				<?php echo esc_html( $atts['button_text'] ); ?>
			</button>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Renders the single shared popup in the footer.
	 *
	 * Nothing is printed when the shortcode was not used on the
	 * page, so pages without a button carry no popup markup.
	 */
	public function render_popup_in_footer() {
		if ( ! $this->shortcode_used || 0 === $this->form_id ) {
			return;
		}
		?>
		<div id="<?php echo esc_attr( self::POPUP_ID ); ?>" class="wpst-quick-order-popup">
			<div class="wpst-quick-order-popup-content">
				<span class="wpst-quick-order-popup-close">&times;</span>
				<div class="wpst-quick-order-form-inner">
					<p class="wpst-quick-order-heading"><?php echo esc_html( $this->get_text( 'heading', __( 'Quick Order', 'wp-store-toolkit' ) ) ); ?></p>
					<div class="wpforms-container">
						<?php echo do_shortcode( '[wpforms id="' . esc_attr( $this->form_id ) . '" title="false" description="false"]' ); ?>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Returns the configured order form ID, or 0 when none is set.
	 *
	 * @return int
	 */
	private function get_form_id() {
		return absint( $this->get_module_setting( 'form_id', 0 ) );
	}

	/**
	 * Returns a configured text, falling back to the default when
	 * the stored value is empty.
	 *
	 * @param string $key     Setting key.
	 * @param string $default Default text.
	 * @return string
	 */
	private function get_text( $key, $default ) {
		$value = $this->get_module_setting( $key, $default );

		if ( ! is_string( $value ) ) {
			return $default;
		}

		$value = trim( $value );

		return '' !== $value ? $value : $default;
	}
}
