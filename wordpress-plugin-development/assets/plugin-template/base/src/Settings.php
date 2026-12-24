<?php
/**
 * Settings: one option, one sanitizer, one screen.
 *
 * @package __NS__
 */

namespace __NS__;

defined( 'ABSPATH' ) || exit;

/**
 * Settings screen on the Settings API: options.php checks the nonce and the capability.
 */
final class Settings {

	const OPTION     = '__PREFIX___settings';
	const PAGE       = '__SLUG__';
	const CAPABILITY = '__CAPABILITY__';

	/**
	 * Adds the hooks.
	 */
	public static function register(): void {
		add_action( 'admin_init', array( self::class, 'register_settings' ) );
		add_action( 'admin_menu', array( self::class, 'add_page' ) );
		add_filter( 'option_page_capability_' . self::PAGE, array( self::class, 'capability' ) );
	}

	/**
	 * Default values, and the list of allowed keys.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults(): array {
		return array(
			'enabled'     => true,
			'message'     => '',
			'delete_data' => false,
		);
	}

	/**
	 * All settings, with defaults for missing keys.
	 *
	 * @return array<string, mixed>
	 */
	public static function all(): array {
		$saved = get_option( self::OPTION, array() );
		return array_merge( self::defaults(), is_array( $saved ) ? $saved : array() );
	}

	/**
	 * One setting.
	 *
	 * @param string $key Setting name.
	 * @return mixed
	 */
	public static function get( string $key ) {
		return self::all()[ $key ] ?? null;
	}

	/**
	 * Capability needed to see and save the settings.
	 */
	public static function capability(): string {
		return self::CAPABILITY;
	}

	/**
	 * Registers the option and its fields.
	 */
	public static function register_settings(): void {
		register_setting(
			self::PAGE,
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( self::class, 'sanitize' ),
				'default'           => self::defaults(),
			)
		);
		add_settings_section( 'general', '', '__return_null', self::PAGE );

		$fields = array(
			'enabled'     => __( 'Enable', '__SLUG__' ),
			'message'     => __( 'Message', '__SLUG__' ),
			'delete_data' => __( 'Delete all data when the plugin is deleted', '__SLUG__' ),
		);
		foreach ( $fields as $key => $label ) {
			add_settings_field(
				$key,
				$label,
				array( self::class, 'render_field' ),
				self::PAGE,
				'general',
				array(
					'key'       => $key,
					'label_for' => '__PREFIX__-' . $key,
				)
			);
		}
	}

	/**
	 * Builds the saved value from known keys only.
	 *
	 * @param mixed $input Submitted value.
	 * @return array<string, mixed>
	 */
	public static function sanitize( $input ): array {
		$input = is_array( $input ) ? $input : array();
		return array(
			'enabled'     => ! empty( $input['enabled'] ),
			'message'     => sanitize_text_field( is_string( $input['message'] ?? null ) ? $input['message'] : '' ),
			'delete_data' => ! empty( $input['delete_data'] ),
		);
	}

	/**
	 * Adds the screen.
	 */
	public static function add_page(): void {
		add_options_page( '__NAME__', '__NAME__', self::CAPABILITY, self::PAGE, array( self::class, 'render_page' ) );
	}

	/**
	 * Prints one field.
	 *
	 * @param array{key: string, label_for: string} $args Field arguments.
	 */
	public static function render_field( array $args ): void {
		$name  = self::OPTION . '[' . $args['key'] . ']';
		$value = self::get( $args['key'] );
		if ( is_bool( $value ) ) {
			printf( '<input type="checkbox" id="%s" name="%s" value="1" %s>', esc_attr( $args['label_for'] ), esc_attr( $name ), checked( $value, true, false ) );
			return;
		}
		printf( '<input type="text" class="regular-text" id="%s" name="%s" value="%s">', esc_attr( $args['label_for'] ), esc_attr( $name ), esc_attr( (string) $value ) );
	}

	/**
	 * Prints the screen.
	 */
	public static function render_page(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
			<form action="options.php" method="post">
				<?php
				settings_fields( self::PAGE );
				do_settings_sections( self::PAGE );
				submit_button();
				?>
			</form>
//#if smartwp
			<?php \SmartWP_Update_Client::panel( '__SLUG__' ); ?>
//#endif
		</div>
		<?php
	}
}
