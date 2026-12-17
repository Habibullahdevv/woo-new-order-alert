<?php
/**
 * Plugin Name:       Woo New Order Alert
 * Plugin URI:        https://habibullahio.framer.website/
 * Description:       Popup, sound and desktop alerts for new WooCommerce orders from your WordPress dashboard.
 * Version:           1.3.1
 * Author:            Habibullah
 * Author URI:        https://x.com/habibullah__dev
 * Website:           https://habibullahio.framer.website/
 * Requires Plugins:  woocommerce
 * License:           GPL-2.0-or-later
 * Text Domain:       woo-new-order-alert
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WONA_VERSION', '1.3.1' );
define( 'WONA_FILE', __FILE__ );
define( 'WONA_DIR', plugin_dir_path( __FILE__ ) );
define( 'WONA_URL', plugin_dir_url( __FILE__ ) );

require_once WONA_DIR . 'includes/class-settings.php';
require_once WONA_DIR . 'includes/class-endpoint.php';

final class WONA_Plugin {

	/** @var WONA_Plugin|null */
	private static $instance = null;

	/** @var WONA_Settings */
	public $settings;

	/** @var WONA_Endpoint */
	public $endpoint;

	public static function instance() {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		$this->settings = new WONA_Settings();
		$this->endpoint = new WONA_Endpoint();

		add_action( 'plugins_loaded', array( $this, 'load_textdomain' ) );
		add_action( 'admin_menu', array( $this->settings, 'add_menu_page' ) );
		add_action( 'admin_init', array( $this->settings, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_action( 'admin_notices', array( $this, 'dependency_notice' ) );

		add_action( 'wp_ajax_wona_get_state', array( $this->endpoint, 'get_state' ) );
		add_action( 'wp_ajax_wona_check_orders', array( $this->endpoint, 'check_orders' ) );

		register_activation_hook( WONA_FILE, array( $this, 'activate' ) );
	}

	public function load_textdomain() {
		load_plugin_textdomain( 'woo-new-order-alert', false, dirname( plugin_basename( WONA_FILE ) ) . '/languages' );
	}

	public function activate() {
		$existing = get_option( WONA_Settings::OPTION_KEY, array() );
		if ( ! is_array( $existing ) ) {
			$existing = array();
		}
		update_option( WONA_Settings::OPTION_KEY, wp_parse_args( $existing, $this->settings->get_defaults() ) );
	}

	public function dependency_notice() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			echo '<div class="notice notice-error"><p><strong>' . esc_html__( 'Woo New Order Alert', 'woo-new-order-alert' ) . '</strong>: ' . esc_html__( 'WooCommerce must be active for order notifications to work.', 'woo-new-order-alert' ) . '</p></div>';
		}
	}

	/** Version assets by file time so an update never serves stale JS/CSS. */
	private function asset_version( $relative_path ) {
		$absolute = WONA_DIR . ltrim( $relative_path, '/' );
		return file_exists( $absolute ) ? WONA_VERSION . '.' . filemtime( $absolute ) : WONA_VERSION;
	}

	public function enqueue_admin_assets( $hook_suffix ) {
		$options = $this->settings->get_options();

		wp_enqueue_style(
			'wona-font',
			'https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap',
			array(),
			null
		);

		// Popup, sound and polling on admin screens for shop managers / admins.
		if ( current_user_can( 'manage_woocommerce' ) && ! empty( $options['enabled'] ) ) {
			wp_enqueue_style( 'wona-public', WONA_URL . 'assets/css/public.css', array(), $this->asset_version( 'assets/css/public.css' ) );
			wp_enqueue_script( 'wona-public', WONA_URL . 'assets/js/public.js', array(), $this->asset_version( 'assets/js/public.js' ), true );
			wp_localize_script(
				'wona-public',
				'wonaData',
				array(
					'ajaxUrl'        => admin_url( 'admin-ajax.php' ),
					'nonce'          => wp_create_nonce( 'wona_ajax_nonce' ),
					'interval'       => 5000,
					'popupDuration'  => 10000,
					'soundEnabled'   => ! empty( $options['sound_enabled'] ) ? 1 : 0,
					'soundUrl'       => $this->settings->get_sound_url( $options ),
					'volume'         => isset( $options['volume'] ) ? (int) $options['volume'] : 70,
					'desktopEnabled' => ! empty( $options['desktop_enabled'] ) ? 1 : 0,
					'siteIcon'       => get_site_icon_url( 64 ),
					'strings'        => array(
						'desktopTitle' => __( 'New WooCommerce order', 'woo-new-order-alert' ),
						'desktopBody'  => __( 'Order %1$s from %2$s · %3$s', 'woo-new-order-alert' ),
						'desktopHint'  => __( 'Allow desktop alerts in WooCommerce Order Notifications.', 'woo-new-order-alert' ),
						'desktopInsecure' => __( 'Desktop notifications require HTTPS (or localhost).', 'woo-new-order-alert' ),
					),
				)
			);
		}

		// Settings page only.
		if ( 'woocommerce_page_woo-new-order-alert' === $hook_suffix ) {
			wp_enqueue_media();
			wp_enqueue_style( 'wona-admin', WONA_URL . 'assets/css/admin.css', array(), $this->asset_version( 'assets/css/admin.css' ) );
			wp_enqueue_script( 'wona-admin', WONA_URL . 'assets/js/admin.js', array( 'jquery' ), $this->asset_version( 'assets/js/admin.js' ), true );
			wp_localize_script(
				'wona-admin',
				'wonaAdminData',
				array(
					'pluginVersion'    => WONA_VERSION,
					'defaultSoundUrl'  => $this->settings->get_sound_url( array( 'sound_selection' => 'default' ) ),
					'soundUrls'        => $this->settings->get_sound_urls(),
					'mediaTitle'       => __( 'Choose a notification sound (MP3 or WAV)', 'woo-new-order-alert' ),
					'mediaButton'      => __( 'Use this sound', 'woo-new-order-alert' ),
					'badType'          => __( 'Please choose an MP3 or WAV file.', 'woo-new-order-alert' ),
					'playing'          => __( 'Playing test sound…', 'woo-new-order-alert' ),
					'played'           => __( 'Sound played successfully.', 'woo-new-order-alert' ),
					'playFailed'       => __( 'Sound could not be played. Check the file and your browser audio settings.', 'woo-new-order-alert' ),
					'playTest'         => __( 'Play sound', 'woo-new-order-alert' ),
					'playingShort'     => __( 'Playing…', 'woo-new-order-alert' ),
					'customSelected'   => __( 'Custom sound selected. Play sound to preview it.', 'woo-new-order-alert' ),
					'customRemoved'    => __( 'Custom sound removed. The default chime will be used.', 'woo-new-order-alert' ),
					'mediaMissing'     => __( 'Media library is not available.', 'woo-new-order-alert' ),
					'previewMissing'   => __( 'Enable notifications, save settings, then reload to preview the popup.', 'woo-new-order-alert' ),
					'defaultName'      => __( 'No custom sound selected', 'woo-new-order-alert' ),
					'previewSound'     => __( 'Preview', 'woo-new-order-alert' ),
					'desktopUnsupported' => __( 'This browser does not support desktop notifications.', 'woo-new-order-alert' ),
					'desktopGranted'   => __( 'Desktop notifications are allowed.', 'woo-new-order-alert' ),
					'desktopDenied'    => __( 'Permission was denied. Allow notifications in your browser settings.', 'woo-new-order-alert' ),
					'desktopOff'       => __( 'Desktop notifications are off.', 'woo-new-order-alert' ),
					'desktopOffTip'    => __( 'Turn on the toggle and allow browser permission to enable desktop alerts.', 'woo-new-order-alert' ),
					'desktopOnTip'     => __( 'Desktop alerts are on. A system notification will also appear for each new order.', 'woo-new-order-alert' ),
					'allowDesktop'     => __( 'Allow in browser', 'woo-new-order-alert' ),
					'soundPreviewTip'  => __( 'Previewing', 'woo-new-order-alert' ),
					'desktopTitle'     => __( 'New WooCommerce order', 'woo-new-order-alert' ),
					'desktopTestBody'  => __( 'Order #1288 from Ayesha Khan · $249.00', 'woo-new-order-alert' ),
					'desktopTestSent'  => __( 'Test desktop notification sent.', 'woo-new-order-alert' ),
					'desktopTestFailed' => __( 'The browser blocked the test notification. Check notification permission for this site.', 'woo-new-order-alert' ),
					'desktopInsecure'  => __( 'Desktop notifications require HTTPS (or localhost). Open this dashboard on a secure site to use them.', 'woo-new-order-alert' ),
					'desktopRequesting' => __( 'Requesting browser permission…', 'woo-new-order-alert' ),
					'on'               => __( 'On', 'woo-new-order-alert' ),
					'off'              => __( 'Off', 'woo-new-order-alert' ),
					'siteIcon'         => get_site_icon_url( 64 ),
				)
			);
		}
	}
}

WONA_Plugin::instance();
