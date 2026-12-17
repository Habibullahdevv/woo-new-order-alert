<?php
/**
 * Admin settings page: WooCommerce -> Order Notifications.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WONA_Settings {

	const OPTION_KEY = 'wona_options';
	const GROUP      = 'wona_settings_group';
	const PAGE       = 'woo-new-order-alert';

	public function get_defaults() {
		return array(
			'enabled'          => 'yes',
			'check_interval'   => 5,
			'popup_duration'   => 10,
			'sound_enabled'    => 'yes',
			'sound_selection'  => 'default',
			'custom_sound_url' => '',
			'custom_sound_id'  => 0,
			'volume'           => 70,
			'desktop_enabled'  => 'no',
		);
	}

	public function get_options() {
		$saved = get_option( self::OPTION_KEY, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return wp_parse_args( $saved, $this->get_defaults() );
	}

	public function get_sound_urls() {
		$files = array( 'default', 'bell', 'ding', 'pop', 'alert', 'pulse' );
		$urls  = array();
		foreach ( $files as $file ) {
			$urls[ $file ] = WONA_URL . 'assets/sounds/' . $file . '.wav';
		}
		return $urls;
	}

	public function get_sound_label( $selection ) {
		$labels = array(
			'default' => __( 'Chime', 'woo-new-order-alert' ),
			'bell'    => __( 'Bell', 'woo-new-order-alert' ),
			'ding'    => __( 'Ding', 'woo-new-order-alert' ),
			'pop'     => __( 'Pop', 'woo-new-order-alert' ),
			'alert'   => __( 'Alert', 'woo-new-order-alert' ),
			'pulse'   => __( 'Pulse', 'woo-new-order-alert' ),
		);
		return isset( $labels[ $selection ] ) ? $labels[ $selection ] : __( 'Chime', 'woo-new-order-alert' );
	}

	public function get_sound_url( $options = null ) {
		if ( null === $options ) {
			$options = $this->get_options();
		}
		if ( 'custom' === $options['sound_selection'] && ! empty( $options['custom_sound_url'] ) ) {
			return $options['custom_sound_url'];
		}

		$urls = $this->get_sound_urls();
		$key  = isset( $options['sound_selection'] ) ? $options['sound_selection'] : 'default';
		return isset( $urls[ $key ] ) ? $urls[ $key ] : $urls['default'];
	}

	public function add_menu_page() {
		add_submenu_page(
			'woocommerce',
			__( 'Order Notifications', 'woo-new-order-alert' ),
			__( 'Order Notifications', 'woo-new-order-alert' ),
			'manage_woocommerce',
			self::PAGE,
			array( $this, 'render_page' )
		);
	}

	public function register_settings() {
		register_setting( self::GROUP, self::OPTION_KEY, array( $this, 'sanitize' ) );
	}

	public function sanitize( $input ) {
		$input = is_array( $input ) ? $input : array();
		$out   = $this->get_defaults();

		$out['enabled']         = ! empty( $input['enabled'] ) ? 'yes' : 'no';
		$out['sound_enabled']   = ! empty( $input['sound_enabled'] ) ? 'yes' : 'no';
		$out['desktop_enabled'] = ! empty( $input['desktop_enabled'] ) ? 'yes' : 'no';

		$selection              = isset( $input['sound_selection'] ) ? sanitize_key( $input['sound_selection'] ) : 'default';
		$allowed                = array( 'default', 'bell', 'ding', 'pop', 'alert', 'pulse', 'custom' );
		$out['sound_selection'] = in_array( $selection, $allowed, true ) ? $selection : 'default';

		$url = isset( $input['custom_sound_url'] ) ? esc_url_raw( $input['custom_sound_url'] ) : '';
		if ( $url && preg_match( '/\.(mp3|wav)$/i', (string) wp_parse_url( $url, PHP_URL_PATH ) ) ) {
			$out['custom_sound_url'] = $url;
			$out['custom_sound_id']  = isset( $input['custom_sound_id'] ) ? absint( $input['custom_sound_id'] ) : 0;
		}

		$volume        = isset( $input['volume'] ) ? absint( $input['volume'] ) : 70;
		$out['volume'] = max( 0, min( 100, $volume ) );

		// Fixed by specification; stored for clarity and future filters.
		$out['check_interval'] = 5;
		$out['popup_duration'] = 10;

		return $out;
	}

	/** Small inline SVG set. All paths are hard-coded; no user input is involved. */
	private function icon( $name ) {
		$paths = array(
			'bell'   => '<path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/><path d="M10 21h4"/>',
			'check'  => '<path d="M20 6 9 17l-5-5"/>',
			'upload' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="M17 8l-5-5-5 5"/><path d="M12 3v12"/>',
			'music'  => '<path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/>',
			'play'   => '<path d="m9 18 6-6-6-6"/>',
			'eye'    => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>',
			'clock'  => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
			'volume' => '<path d="M11 5 6 9H3v6h3l5 4V5Z"/><path d="M15.5 8.5a5 5 0 0 1 0 7"/><path d="M19 5a9 9 0 0 1 0 14"/>',
			'info'   => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5"/><path d="M12 8h.01"/>',
			'pin'    => '<path d="M12 21s7-6 7-11a7 7 0 1 0-14 0c0 5 7 11 7 11Z"/><circle cx="12" cy="10" r="2.5"/>',
			'click'  => '<rect x="5" y="2" width="14" height="20" rx="7"/><path d="M12 2v8"/>',
			'trash'  => '<path d="M4 7h16"/><path d="M10 11v6M14 11v6"/><path d="M6 7l1 13h10l1-13"/>',
			'desktop' => '<rect x="3" y="4" width="18" height="13" rx="2"/><path d="M8 21h8"/><path d="M12 17v4"/>',
			'external' => '<path d="M7 17 17 7"/><path d="M8 7h9v9"/>',
		);

		$path = isset( $paths[ $name ] ) ? $paths[ $name ] : '';

		return '<svg class="wona-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $path . '</svg>';
	}

	public function render_page() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to change these settings.', 'woo-new-order-alert' ) );
		}

		$options    = $this->get_options();
		$custom     = 'custom' === $options['sound_selection'];
		$file_label = $options['custom_sound_url'] ? basename( (string) wp_parse_url( $options['custom_sound_url'], PHP_URL_PATH ) ) : '';
		?>
		<div class="wrap wona-wrap">

			<?php if ( isset( $_GET['settings-updated'] ) && $_GET['settings-updated'] ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Notification settings saved.', 'woo-new-order-alert' ); ?></p></div>
			<?php endif; ?>

			<header class="wona-header">
				<div class="wona-header__brand">
					<div class="wona-logo"><?php echo $this->icon( 'bell' ); ?></div>
					<div class="wona-header__copy">
						<span class="wona-eyebrow"><?php esc_html_e( 'WooCommerce add-on', 'woo-new-order-alert' ); ?></span>
						<h1><?php esc_html_e( 'Order Notifications', 'woo-new-order-alert' ); ?></h1>
						<p><?php esc_html_e( 'Hear and see every new order inside your WooCommerce dashboard.', 'woo-new-order-alert' ); ?></p>
					</div>
				</div>
				<div class="wona-header__meta">
					<span class="wona-live"><i></i><?php esc_html_e( 'System live', 'woo-new-order-alert' ); ?></span>
					<span class="wona-version">v<?php echo esc_html( WONA_VERSION ); ?></span>
				</div>
			</header>

			<form method="post" action="options.php">
				<?php settings_fields( self::GROUP ); ?>

				<div class="wona-layout">
					<aside class="wona-side">
						<section class="wona-overview">
							<h2><?php esc_html_e( 'At a glance', 'woo-new-order-alert' ); ?></h2>
							<div class="wona-overview__rows">
								<div class="wona-glance"><span><?php esc_html_e( 'Checks every', 'woo-new-order-alert' ); ?></span><strong>5 <?php esc_html_e( 'sec', 'woo-new-order-alert' ); ?></strong></div>
								<div class="wona-glance"><span><?php esc_html_e( 'Popup stays', 'woo-new-order-alert' ); ?></span><strong>10 <?php esc_html_e( 'sec', 'woo-new-order-alert' ); ?></strong></div>
								<div class="wona-glance"><span><?php esc_html_e( 'Position', 'woo-new-order-alert' ); ?></span><strong><?php esc_html_e( 'Bottom-left', 'woo-new-order-alert' ); ?></strong></div>
								<div class="wona-glance"><span><?php esc_html_e( 'Desktop alerts', 'woo-new-order-alert' ); ?></span><strong id="wona-desktop-glance" class="<?php echo 'yes' === $options['desktop_enabled'] ? 'wona-glance__on' : 'wona-glance__off'; ?>"><?php echo esc_html( 'yes' === $options['desktop_enabled'] ? __( 'On', 'woo-new-order-alert' ) : __( 'Off', 'woo-new-order-alert' ) ); ?></strong></div>
							</div>
							<div class="wona-overview__foot"><i></i><?php esc_html_e( 'Runs while this tab is open', 'woo-new-order-alert' ); ?></div>
						</section>

						<section class="wona-guide">
							<h2><?php esc_html_e( 'Quick guide', 'woo-new-order-alert' ); ?></h2>
							<ol>
								<li><span>1</span><?php esc_html_e( 'Keep a dashboard tab open.', 'woo-new-order-alert' ); ?></li>
								<li><span>2</span><?php esc_html_e( 'Click once in the dashboard to allow browser audio.', 'woo-new-order-alert' ); ?></li>
								<li><span>3</span><?php esc_html_e( 'Each new order gets its own popup and sound.', 'woo-new-order-alert' ); ?></li>
								<li><span>4</span><?php esc_html_e( 'Allow desktop alerts here if you want system notifications too.', 'woo-new-order-alert' ); ?></li>
							</ol>
						</section>
					</aside>

					<main class="wona-main">
						<section class="wona-panel">
							<div class="wona-panel__head">
								<div>
									<h2><?php esc_html_e( 'Delivery', 'woo-new-order-alert' ); ?></h2>
									<p><?php esc_html_e( 'When alerts appear and how long they stay.', 'woo-new-order-alert' ); ?></p>
								</div>
								<span class="wona-panel__index">01</span>
							</div>

							<div class="wona-field">
								<div class="wona-field__copy">
									<strong><?php esc_html_e( 'Enable notifications', 'woo-new-order-alert' ); ?></strong>
									<span><?php esc_html_e( 'Master switch for all in-site alerts.', 'woo-new-order-alert' ); ?></span>
								</div>
								<label class="wona-switch">
									<input type="checkbox" name="wona_options[enabled]" value="yes" <?php checked( $options['enabled'], 'yes' ); ?>>
									<span class="wona-switch__track"><span class="wona-switch__thumb"></span></span>
									<span class="wona-switch__text"><?php echo esc_html( 'yes' === $options['enabled'] ? __( 'On', 'woo-new-order-alert' ) : __( 'Off', 'woo-new-order-alert' ) ); ?></span>
								</label>
							</div>

							<div class="wona-field">
								<div class="wona-field__copy">
									<strong><?php esc_html_e( 'Check interval', 'woo-new-order-alert' ); ?></strong>
									<span><?php esc_html_e( 'Fixed by the plugin specification.', 'woo-new-order-alert' ); ?></span>
								</div>
								<span class="wona-locked-field"><?php echo $this->icon( 'clock' ); ?>5 <?php esc_html_e( 'seconds', 'woo-new-order-alert' ); ?></span>
							</div>

							<div class="wona-field">
								<div class="wona-field__copy">
									<strong><?php esc_html_e( 'Popup duration', 'woo-new-order-alert' ); ?></strong>
									<span><?php esc_html_e( 'Each alert closes automatically after this time.', 'woo-new-order-alert' ); ?></span>
								</div>
								<span class="wona-locked-field"><?php echo $this->icon( 'clock' ); ?>10 <?php esc_html_e( 'seconds', 'woo-new-order-alert' ); ?></span>
							</div>

							<div class="wona-field wona-field--desktop">
								<div class="wona-field__copy">
									<strong><?php esc_html_e( 'Desktop notifications', 'woo-new-order-alert' ); ?></strong>
									<span id="wona-desktop-status"><?php echo esc_html( 'yes' === $options['desktop_enabled'] ? __( 'Desktop alerts are on. A system notification will also appear for each new order.', 'woo-new-order-alert' ) : __( 'Turn on the toggle and allow browser permission to enable desktop alerts.', 'woo-new-order-alert' ) ); ?></span>
								</div>
								<div class="wona-desktop-actions">
									<button type="button" class="wona-allow" id="wona-desktop-allow">
										<span class="wona-btn__icon"><?php echo $this->icon( 'desktop' ); ?></span>
										<?php esc_html_e( 'Allow in browser', 'woo-new-order-alert' ); ?>
									</button>
									<button type="button" class="wona-allow wona-allow--test" id="wona-desktop-test">
										<span class="wona-btn__icon"><?php echo $this->icon( 'bell' ); ?></span>
										<?php esc_html_e( 'Send test', 'woo-new-order-alert' ); ?>
									</button>
									<label class="wona-switch">
										<input type="checkbox" name="wona_options[desktop_enabled]" id="wona-desktop-toggle" value="yes" <?php checked( $options['desktop_enabled'], 'yes' ); ?>>
										<span class="wona-switch__track"><span class="wona-switch__thumb"></span></span>
										<span class="wona-switch__text"><?php echo esc_html( 'yes' === $options['desktop_enabled'] ? __( 'On', 'woo-new-order-alert' ) : __( 'Off', 'woo-new-order-alert' ) ); ?></span>
									</label>
								</div>
							</div>
						</section>

						<section class="wona-panel">
							<div class="wona-panel__head">
								<div>
									<h2><?php esc_html_e( 'Sound', 'woo-new-order-alert' ); ?></h2>
									<p><?php esc_html_e( 'Choose the alert tone and how loud it plays.', 'woo-new-order-alert' ); ?></p>
								</div>
								<span class="wona-panel__index">02</span>
							</div>

							<div class="wona-field">
								<div class="wona-field__copy">
									<strong><?php esc_html_e( 'Sound notifications', 'woo-new-order-alert' ); ?></strong>
									<span><?php esc_html_e( 'Play a sound once for every new order.', 'woo-new-order-alert' ); ?></span>
								</div>
								<label class="wona-switch">
									<input type="checkbox" name="wona_options[sound_enabled]" value="yes" <?php checked( $options['sound_enabled'], 'yes' ); ?>>
									<span class="wona-switch__track"><span class="wona-switch__thumb"></span></span>
									<span class="wona-switch__text"><?php echo esc_html( 'yes' === $options['sound_enabled'] ? __( 'On', 'woo-new-order-alert' ) : __( 'Off', 'woo-new-order-alert' ) ); ?></span>
								</label>
							</div>

							<div class="wona-field wona-field--stack">
								<div class="wona-field__copy">
									<strong><?php esc_html_e( 'Alert source', 'woo-new-order-alert' ); ?></strong>
									<span><?php esc_html_e( 'Choose an included tone or upload your own MP3 or WAV.', 'woo-new-order-alert' ); ?></span>
								</div>

								<div class="wona-sources">
									<?php
									$sounds = array(
										'default' => array( __( 'Chime', 'woo-new-order-alert' ), __( 'Classic and clear', 'woo-new-order-alert' ) ),
										'bell'    => array( __( 'Bell', 'woo-new-order-alert' ), __( 'Soft two tone', 'woo-new-order-alert' ) ),
										'ding'    => array( __( 'Ding', 'woo-new-order-alert' ), __( 'Short and bright', 'woo-new-order-alert' ) ),
										'pop'     => array( __( 'Pop', 'woo-new-order-alert' ), __( 'Quick and playful', 'woo-new-order-alert' ) ),
										'alert'   => array( __( 'Alert', 'woo-new-order-alert' ), __( 'Three short tones', 'woo-new-order-alert' ) ),
										'pulse'   => array( __( 'Pulse', 'woo-new-order-alert' ), __( 'Low and steady', 'woo-new-order-alert' ) ),
									);

									foreach ( $sounds as $key => $info ) :
										?>
										<div class="wona-source" data-sound="<?php echo esc_attr( $key ); ?>">
											<label class="wona-source__main">
												<input type="radio" name="wona_options[sound_selection]" value="<?php echo esc_attr( $key ); ?>" <?php checked( $options['sound_selection'], $key ); ?>>
												<span class="wona-source__icon"><?php echo $this->icon( 'music' ); ?></span>
												<span class="wona-source__copy">
													<strong><?php echo esc_html( $info[0] ); ?></strong>
													<small><?php echo esc_html( $info[1] ); ?></small>
												</span>
												<span class="wona-source__check"><?php echo $this->icon( 'check' ); ?></span>
											</label>
											<button type="button" class="wona-sound-preview" data-preview="<?php echo esc_attr( $key ); ?>" data-label="<?php echo esc_attr( $info[0] ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Preview %s', 'woo-new-order-alert' ), $info[0] ) ); ?>"><?php echo $this->icon( 'play' ); ?></button>
										</div>
									<?php endforeach; ?>

									<div class="wona-source wona-source--custom" data-sound="custom">
										<label class="wona-source__main">
											<input type="radio" name="wona_options[sound_selection]" value="custom" <?php checked( $options['sound_selection'], 'custom' ); ?>>
											<span class="wona-source__icon"><?php echo $this->icon( 'upload' ); ?></span>
											<span class="wona-source__copy">
												<strong><?php esc_html_e( 'Custom file', 'woo-new-order-alert' ); ?></strong>
												<small><?php esc_html_e( 'Upload your own MP3 or WAV', 'woo-new-order-alert' ); ?></small>
											</span>
											<span class="wona-source__check"><?php echo $this->icon( 'check' ); ?></span>
										</label>
										<button type="button" class="wona-sound-preview" data-preview="custom" data-label="<?php echo esc_attr__( 'Custom file', 'woo-new-order-alert' ); ?>" aria-label="<?php echo esc_attr__( 'Preview custom sound', 'woo-new-order-alert' ); ?>"><?php echo $this->icon( 'play' ); ?></button>
									</div>
								</div>

								<div class="wona-upload" id="wona-custom-row" <?php echo $custom ? '' : 'hidden'; ?>>
									<input type="hidden" name="wona_options[custom_sound_url]" id="wona_custom_sound_url" value="<?php echo esc_attr( $options['custom_sound_url'] ); ?>">
									<input type="hidden" name="wona_options[custom_sound_id]" id="wona_custom_sound_id" value="<?php echo esc_attr( (int) $options['custom_sound_id'] ); ?>">
									<span class="wona-upload__icon"><?php echo $this->icon( 'music' ); ?></span>
									<span class="wona-upload__name" id="wona-sound-name"><?php echo esc_html( $file_label ); ?></span>
									<button type="button" class="wona-upload__btn" id="wona-upload-btn"><?php esc_html_e( 'Choose file', 'woo-new-order-alert' ); ?></button>
									<button type="button" class="wona-upload__remove" id="wona-remove-btn" aria-label="<?php esc_attr_e( 'Remove custom sound', 'woo-new-order-alert' ); ?>"><?php echo $this->icon( 'trash' ); ?></button>
								</div>
							</div>

							<div class="wona-field">
								<div class="wona-field__copy">
									<strong><?php esc_html_e( 'Volume', 'woo-new-order-alert' ); ?></strong>
									<span><?php esc_html_e( '0% is silent, 100% is full volume.', 'woo-new-order-alert' ); ?></span>
								</div>
								<div class="wona-volume">
									<span class="wona-volume__icon"><?php echo $this->icon( 'volume' ); ?></span>
									<input type="range" name="wona_options[volume]" id="wona_volume" min="0" max="100" step="1" value="<?php echo esc_attr( (int) $options['volume'] ); ?>" style="--wona-volume: <?php echo (int) $options['volume']; ?>%;" aria-label="<?php esc_attr_e( 'Volume', 'woo-new-order-alert' ); ?>">
									<span class="wona-volume__value" id="wona-volume-value"><?php echo (int) $options['volume']; ?>%</span>
								</div>
							</div>

							<div class="wona-field wona-field--preview">
								<div class="wona-field__copy">
									<strong><?php esc_html_e( 'Try it now', 'woo-new-order-alert' ); ?></strong>
									<span id="wona-test-status"><?php esc_html_e( 'Preview the sound and the popup before saving.', 'woo-new-order-alert' ); ?></span>
								</div>
								<div class="wona-preview-actions">
									<button type="button" class="wona-btn wona-btn--primary" id="wona-test-sound">
										<span class="wona-btn__icon"><?php echo $this->icon( 'play' ); ?></span>
										<span class="wona-test__label"><?php esc_html_e( 'Play sound', 'woo-new-order-alert' ); ?></span>
									</button>
									<button type="button" class="wona-btn wona-btn--ghost" id="wona-preview-popup">
										<span class="wona-btn__icon"><?php echo $this->icon( 'eye' ); ?></span>
										<?php esc_html_e( 'Preview popup', 'woo-new-order-alert' ); ?>
									</button>
								</div>
							</div>
						</section>

						<section class="wona-note">
							<span class="wona-note__icon"><?php echo $this->icon( 'info' ); ?></span>
							<div>
								<strong><?php esc_html_e( 'A note about browser audio', 'woo-new-order-alert' ); ?></strong>
								<p><?php esc_html_e( 'Browsers may throttle background tabs or block autoplay. Your first click or key press in the dashboard unlocks sound; playback failures are handled quietly.', 'woo-new-order-alert' ); ?></p>
							</div>
						</section>

						<div class="wona-submit">
							<span><?php esc_html_e( 'Settings apply to this WordPress dashboard.', 'woo-new-order-alert' ); ?></span>
							<?php submit_button( __( 'Save changes', 'woo-new-order-alert' ), 'wona-save', 'submit', false ); ?>
						</div>
					</main>
				</div>
			</form>

			<footer class="wona-footer">
				<span><?php esc_html_e( 'Woo New Order Alert', 'woo-new-order-alert' ); ?> · v<?php echo esc_html( WONA_VERSION ); ?></span>
				<span class="wona-footer__credit">
					<?php esc_html_e( 'Built by', 'woo-new-order-alert' ); ?>
					<a href="https://x.com/habibullah__dev" target="_blank" rel="noopener noreferrer">Habibullah</a>
					<span class="wona-footer__dot" aria-hidden="true"></span>
					<a href="https://habibullahio.framer.website/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Website', 'woo-new-order-alert' ); ?></a>
				</span>
			</footer>
		</div>
		<?php
	}
}
