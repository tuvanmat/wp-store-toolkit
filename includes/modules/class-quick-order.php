<?php
/**
 * Quick Order Popup module.
 *
 * Renders a "Quick Order" button that opens a popup with an order
 * form, so customers can order without leaving the page. Each
 * distinct form used on the page gets its own popup, rendered in
 * the footer; buttons open the popup of their own form. Assets are
 * only loaded on pages where a button actually renders.
 *
 * Ported from the standalone "Quick Order Popup" plugin, rewritten
 * to the toolkit's standards: the global state array is gone (the
 * module keeps its own instance state), the form id, popup heading
 * and button text are settings instead of hardcoded values, the
 * form is rendered through a configurable shortcode template
 * (WPForms by default, Contact Form 7 or Fluent Forms instead),
 * and the shortcode is available under its legacy name as well as
 * a new toolkit name.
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
	 * Default form shortcode template.
	 *
	 * %d is replaced with the form id. The default renders a
	 * WPForms form; site owners can switch to another form plugin
	 * by changing the template in the settings.
	 *
	 * @var string
	 */
	const DEFAULT_FORM_SHORTCODE = '[wpforms id="%d" title="false" description="false"]';

	/**
	 * Module id.
	 *
	 * @var string
	 */
	protected $id = 'quick-order';

	/**
	 * Returns the translated module title.
	 *
	 * Translated lazily here rather than stored in a property, so the
	 * string is looked up after the text domain has loaded.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Quick Order Popup', 'wp-store-toolkit' );
	}

	/**
	 * Returns the translated module description.
	 *
	 * @return string
	 */
	public function get_description() {
		return __( 'A "Quick Order" button that opens a popup with an order form (WPForms, Contact Form 7 or Fluent Forms). Hidden in Flatsome Quick View, the admin and AJAX requests.', 'wp-store-toolkit' );
	}

	/**
	 * Popups queued for the footer, keyed by form signature.
	 *
	 * Each entry holds the popup id, the form id and the form
	 * shortcode template it renders. Buttons sharing the same form
	 * signature reuse one popup; a different form gets its own.
	 *
	 * @var array
	 */
	private $popups = array();

	/**
	 * Counter for unique popup ids on the current page.
	 *
	 * @var int
	 */
	private $popup_count = 0;

	/**
	 * Hooks the module into WordPress.
	 */
	public function init() {
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );
		add_shortcode( self::LEGACY_SHORTCODE, array( $this, 'render_shortcode' ) );
		add_shortcode( self::SHORTCODE, array( $this, 'render_shortcode' ) );
		add_action( 'wp_footer', array( $this, 'render_popup_in_footer' ) );
		add_action( 'woocommerce_after_add_to_cart_button', array( $this, 'render_auto_injected_button' ) );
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
			'wpst_quick_order_form_shortcode',
			__( 'Form shortcode', 'wp-store-toolkit' ),
			array( $this, 'render_form_shortcode_field' ),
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

		add_settings_field(
			'wpst_quick_order_auto_inject',
			__( 'Auto-inject button', 'wp-store-toolkit' ),
			array( $this, 'render_auto_inject_field' ),
			WPST_Settings::PAGE_SLUG,
			'wpst_quick_order_section'
		);
	}

	/**
	 * Prints the Quick Order section intro.
	 */
	public function render_section() {
		echo '<p>' . esc_html__( 'Order form and texts for the Quick Order popup. The button is added with the [wpst_quick_order] shortcode (the legacy [dathangnhanh] shortcode still works), or automatically after the add-to-cart button when auto-inject is enabled. Each form used on a page gets its own popup.', 'wp-store-toolkit' ) . '</p>';
	}

	/**
	 * Prints the order form ID field.
	 */
	public function render_form_id_field() {
		printf(
			'<input type="number" min="0" step="1" name="%1$s[module_settings][%2$s][form_id]" value="%3$d" class="small-text" />',
			esc_attr( WPST_Settings::OPTION_NAME ),
			esc_attr( $this->id ),
			absint( $this->get_form_id() )
		);
		echo '<p class="description">' . esc_html__( 'ID of the order form shown in the popup. Required: without a form ID the shortcode renders nothing.', 'wp-store-toolkit' ) . '</p>';
	}

	/**
	 * Prints the form shortcode template field.
	 */
	public function render_form_shortcode_field() {
		printf(
			'<input type="text" name="%1$s[module_settings][%2$s][form_shortcode]" value="%3$s" class="regular-text" />',
			esc_attr( WPST_Settings::OPTION_NAME ),
			esc_attr( $this->id ),
			esc_attr( $this->get_form_shortcode() )
		);
		/* translators: The %d tokens are literal examples shown to the admin; keep them exactly as they are. */
		echo '<p class="description">' . esc_html__( 'Shortcode used to render the order form. %d is replaced with the form ID. The default renders a WPForms form; for Contact Form 7 use [contact-form-7 id="%d" title="Order form"], for Fluent Forms use [fluentform id="%d"].', 'wp-store-toolkit' ) . '</p>'; // phpcs:ignore WordPress.WP.I18n.UnorderedPlaceholdersText -- Literal %d examples, not sprintf placeholders.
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
	 * Prints the auto-inject checkbox.
	 */
	public function render_auto_inject_field() {
		printf(
			'<label><input type="checkbox" name="%1$s[module_settings][%2$s][auto_inject]" value="1" %3$s /> %4$s</label>',
			esc_attr( WPST_Settings::OPTION_NAME ),
			esc_attr( $this->id ),
			checked( $this->is_auto_inject_enabled(), true, false ),
			esc_html__( 'Add the button after the add-to-cart button', 'wp-store-toolkit' )
		);
		echo '<p class="description">' . esc_html__( 'When enabled, the button is added automatically on single product pages, right after the add-to-cart button. The shortcode still works on its own when this is off.', 'wp-store-toolkit' ) . '</p>';
	}

	/**
	 * Registers the module's front-end assets.
	 *
	 * Assets are only registered here. They are enqueued from
	 * render_shortcode() when a button actually renders, so pages
	 * without a Quick Order button load no popup CSS or JavaScript.
	 */
	public function register_assets() {
		wp_register_style(
			'wpst-quick-order',
			WPST_PLUGIN_URL . 'assets/css/quick-order.css',
			array(),
			WPST_VERSION
		);

		wp_register_script(
			'wpst-quick-order',
			WPST_PLUGIN_URL . 'assets/js/quick-order.js',
			array(),
			WPST_VERSION,
			true
		);
	}

	/**
	 * Renders the Quick Order button after the add-to-cart button.
	 *
	 * Hooked to woocommerce_after_add_to_cart_button, so it only
	 * runs on single product pages when WooCommerce is active. The
	 * button is the same one the shortcode renders, with the
	 * configured form and texts; the shortcode's own guards (admin,
	 * Flatsome Quick View, AJAX, missing form id) still apply.
	 * Disabled by default — the site owner turns it on in the
	 * settings.
	 */
	public function render_auto_injected_button() {
		if ( ! $this->is_auto_inject_enabled() ) {
			return;
		}

		if ( function_exists( 'is_product' ) && ! is_product() ) {
			return;
		}

		echo $this->render_shortcode( array(), '', self::SHORTCODE ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- render_shortcode() escapes its own output.
	}

	/**
	 * Renders the Quick Order button.
	 *
	 * The shortcode only renders a button; the popup itself is
	 * printed in the footer. The button is suppressed in the
	 * admin, in Flatsome Quick View (?ux_qv) and in AJAX requests,
	 * where a popup would make no sense.
	 *
	 * Shortcode attributes: form_id (falls back to the configured
	 * form ID), form_shortcode (falls back to the configured
	 * template) and button_text (falls back to the configured
	 * text). Each distinct form gets its own popup; buttons for
	 * the same form share one.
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
				'form_id'        => $this->get_form_id(),
				'form_shortcode' => $this->get_form_shortcode(),
				'button_text'    => $this->get_text( 'button_text', __( 'Quick Order', 'wp-store-toolkit' ) ),
			),
			$atts,
			'' !== $tag ? $tag : self::SHORTCODE
		);

		$form_id = absint( $atts['form_id'] );

		if ( 0 === $form_id ) {
			return '';
		}

		$form_shortcode = $this->sanitize_form_shortcode( $atts['form_shortcode'] );
		$signature      = $form_shortcode . '|' . $form_id;

		// Queue one popup per distinct form; buttons for the same
		// form share it.
		if ( ! isset( $this->popups[ $signature ] ) ) {
			++$this->popup_count;
			$this->popups[ $signature ] = array(
				'id'             => 'wpst-quick-order-popup-' . $this->popup_count,
				'form_id'        => $form_id,
				'form_shortcode' => $form_shortcode,
			);
		}

		$popup_id = $this->popups[ $signature ]['id'];

		// Load the popup assets only because a button rendered.
		wp_enqueue_style( 'wpst-quick-order' );
		wp_enqueue_script( 'wpst-quick-order' );

		ob_start();
		?>
		<div class="wpst-quick-order-button-container">
			<button type="button" class="wpst-quick-order-open single_add_to_cart_button button alt" data-popup-id="<?php echo esc_attr( $popup_id ); ?>" aria-expanded="false" aria-controls="<?php echo esc_attr( $popup_id ); ?>">
				<?php echo esc_html( $atts['button_text'] ); ?>
			</button>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Renders one popup per distinct form in the footer.
	 *
	 * Nothing is printed when no shortcode was used on the page,
	 * so pages without a button carry no popup markup. Each popup
	 * is an accessible dialog (role="dialog", aria-modal): the
	 * close control is a real button, the heading labels the
	 * dialog, and the script moves focus in on open and back to
	 * the trigger on close.
	 */
	public function render_popup_in_footer() {
		if ( empty( $this->popups ) ) {
			return;
		}

		$heading = $this->get_text( 'heading', __( 'Quick Order', 'wp-store-toolkit' ) );

		foreach ( $this->popups as $popup ) {
			?>
			<div id="<?php echo esc_attr( $popup['id'] ); ?>" class="wpst-quick-order-popup" role="dialog" aria-modal="true" aria-labelledby="<?php echo esc_attr( $popup['id'] ); ?>-heading">
				<div class="wpst-quick-order-popup-content">
					<button type="button" class="wpst-quick-order-popup-close" aria-label="<?php esc_attr_e( 'Close', 'wp-store-toolkit' ); ?>">&times;</button>
					<div class="wpst-quick-order-form-inner">
						<p class="wpst-quick-order-heading" id="<?php echo esc_attr( $popup['id'] ); ?>-heading"><?php echo esc_html( $heading ); ?></p>
						<div class="wpst-quick-order-form">
							<?php echo do_shortcode( str_replace( '%d', (string) $popup['form_id'], $popup['form_shortcode'] ) ); ?>
						</div>
					</div>
				</div>
			</div>
			<?php
		}
	}

	/**
	 * Whether the button is auto-injected after the add-to-cart
	 * button on single product pages. Off by default.
	 *
	 * @return bool
	 */
	private function is_auto_inject_enabled() {
		return '1' === (string) $this->get_module_setting( 'auto_inject', '0' );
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
	 * Returns the configured form shortcode template.
	 *
	 * The template must contain %d, which is replaced with the
	 * form id when the popup renders. A missing, empty or
	 * placeholder-less value falls back to the WPForms default.
	 *
	 * @return string
	 */
	private function get_form_shortcode() {
		return $this->sanitize_form_shortcode( $this->get_module_setting( 'form_shortcode', self::DEFAULT_FORM_SHORTCODE ) );
	}

	/**
	 * Validates a form shortcode template.
	 *
	 * Anything that is not a non-empty string containing the %d
	 * placeholder falls back to the WPForms default, so a typo in
	 * the settings or in a shortcode attribute can never render a
	 * form without an id.
	 *
	 * @param mixed $template Candidate template.
	 * @return string
	 */
	private function sanitize_form_shortcode( $template ) {
		if ( ! is_string( $template ) ) {
			return self::DEFAULT_FORM_SHORTCODE;
		}

		$template = trim( $template );

		if ( '' === $template || false === strpos( $template, '%d' ) ) {
			return self::DEFAULT_FORM_SHORTCODE;
		}

		return $template;
	}

	/**
	 * Returns a configured text, falling back to the default when
	 * the stored value is empty.
	 *
	 * @param string $key     Setting key.
	 * @param string $default_value Default text.
	 * @return string
	 */
	private function get_text( $key, $default_value ) {
		$value = $this->get_module_setting( $key, $default_value );

		if ( ! is_string( $value ) ) {
			return $default_value;
		}

		$value = trim( $value );

		return '' !== $value ? $value : $default_value;
	}
}
