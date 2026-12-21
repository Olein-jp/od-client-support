<?php
/**
 * Plugin Name: OD Client Support
 * Description: オレインデザインが納品したサイト向けのサポートプラグイン。
 * Version: 1.1.1
 * Requires at least: 7.2
 * Requires PHP: 8.3
 * Author: Koji Kuno
 * Author URI: https://olein-design.com
 * License: GPL-2.0-or-later
 * Text Domain: od-client-support
 * Update URI: https://github.com/Olein-jp/od-client-support
 *
 * @package OD_Client_Support
 */

declare( strict_types=1 );

namespace OleinDesign\ClientSupport;

use OleinDesign\ClientSupport\Vendor\Inc2734\WP_GitHub_Plugin_Updater\Bootstrap;
use WP_Debug_Data;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 各導線が使う共通設定を現在のロケールで取得する。
 *
 * @return array 共通設定。導線で出力するときは各値を出力先に合わせてエスケープする。
 */
function get_support_settings(): array {
	$settings = require __DIR__ . '/config/support.php';

	foreach ( array( 'provider', 'copy', 'topics' ) as $section ) {
		$settings[ $section ] = array_filter(
			array_map( 'trim', $settings[ $section ] ),
			static fn( string $value ): bool => '' !== $value
		);
	}

	foreach ( $settings['links'] as $key => $link ) {
		$label = trim( $link['label'] );
		$url   = trim( $link['url'] );

		$is_web_url = preg_match( '~^https?://~i', $url ) && filter_var( $url, FILTER_VALIDATE_URL );
		$is_email   = in_array( $key, array( 'contact', 'email' ), true ) && 0 === stripos( $url, 'mailto:' ) && is_email( substr( $url, 7 ) );
		if ( '' === $label || ( ! $is_web_url && ! $is_email ) ) {
			unset( $settings['links'][ $key ] );
			continue;
		}

		$settings['links'][ $key ] = array(
			'label' => $label,
			'url'   => $url,
		);
	}

	$image_directory = __DIR__ . '/assets/images/';
	foreach ( $settings['images'] as $key => $filename ) {
		$filename = trim( $filename );
		$path     = $image_directory . $filename;
		if ( ! preg_match( '/^[a-z0-9][a-z0-9._-]*\.(?:png|jpe?g|gif|webp|avif)$/iD', $filename )
			|| realpath( $path ) !== $path
			|| ! is_readable( $path )
			|| ! is_file( $path ) ) {
			unset( $settings['images'][ $key ] );
			continue;
		}

		$mime = wp_get_image_mime( $path );
		if ( ! $mime || wp_check_filetype( $filename )['type'] !== $mime ) {
			unset( $settings['images'][ $key ] );
			continue;
		}

		$settings['images'][ $key ] = plugin_dir_url( __FILE__ ) . 'assets/images/' . rawurlencode( $filename );
	}

	return $settings;
}

/**
 * 現在の利用者が問い合わせ導線を利用できるか確認する。
 *
 * @return bool サイトの運用担当者に該当するか。
 */
function can_view_support(): bool {
	return is_user_logged_in() && current_user_can( 'edit_others_posts' );
}

/**
 * サイト管理画面で指定した問い合わせ導線を表示できるか確認する。
 *
 * @param string $surface 共通設定の表示フラグ名.
 * @return bool 問い合わせ導線を表示できるか。
 */
function should_display_support( string $surface ): bool {
	if ( ! is_blog_admin() || ! can_view_support() ) {
		return false;
	}

	$settings = get_support_settings();
	return true === ( $settings['visibility'][ $surface ] ?? false );
}

/**
 * サイトダッシュボードで診断の操作を提供できるか確認する。
 *
 * @return bool 診断の操作を表示できるか。
 */
function should_display_site_info(): bool {
	return 'dashboard' === get_current_screen()?->id
		&& should_display_support( 'dashboard' )
		&& current_user_can( 'view_site_health_checks' );
}

/**
 * サイトダッシュボードで権限に応じたアセットを読み込む。
 *
 * @param string $hook_suffix 管理画面のフック名.
 */
function enqueue_dashboard_assets( string $hook_suffix ): void {
	if ( 'index.php' !== $hook_suffix || 'dashboard' !== get_current_screen()?->id || ! should_display_support( 'dashboard' ) ) {
		return;
	}

	wp_enqueue_style(
		'od-client-support-dashboard',
		plugins_url( 'assets/dashboard-widget.css', __FILE__ ),
		array(),
		(string) filemtime( __DIR__ . '/assets/dashboard-widget.css' )
	);

	if ( ! current_user_can( 'view_site_health_checks' ) ) {
		return;
	}

	wp_enqueue_script(
		'od-client-support-site-info',
		plugins_url( 'assets/site-info.js', __FILE__ ),
		array(),
		(string) filemtime( __DIR__ . '/assets/site-info.js' ),
		true
	);
}

add_action( 'admin_enqueue_scripts', __NAMESPACE__ . '\enqueue_dashboard_assets' );

/**
 * サイト管理画面の管理バーに表示するサポート項目の配色を追加する。
 */
function enqueue_admin_bar_style(): void {
	if ( ! should_display_support( 'admin_bar' ) || ! is_admin_bar_showing() ) {
		return;
	}

	$css = <<<'CSS'
#wpadminbar #wp-admin-bar-od-client-support > .ab-item {
	background: #faa500;
	border-radius: 0;
	color: #01273e;
	font-weight: 600;
}
#wpadminbar #wp-admin-bar-od-client-support:hover > .ab-item,
#wpadminbar #wp-admin-bar-od-client-support.hover > .ab-item,
#wpadminbar #wp-admin-bar-od-client-support > .ab-item:focus {
	background: #e09400;
	border-radius: 0;
	color: #01273e;
}
#wpadminbar #wp-admin-bar-od-client-support .ab-sub-wrapper {
	background: #01273e;
}
#wpadminbar #wp-admin-bar-od-client-support .ab-submenu .ab-item {
	color: #fff;
}
#wpadminbar #wp-admin-bar-od-client-support .ab-submenu .ab-item:hover,
#wpadminbar #wp-admin-bar-od-client-support .ab-submenu .ab-item:focus {
	background: #0d4d68;
	color: #faa500;
}
CSS;

	wp_add_inline_style( 'admin-bar', $css );
}

add_action( 'admin_enqueue_scripts', __NAMESPACE__ . '\enqueue_admin_bar_style' );

/**
 * サイトダッシュボードに相談窓口を登録する。
 */
function register_support_dashboard_widget(): void {
	global $wp_meta_boxes;

	if ( ! should_display_support( 'dashboard' ) ) {
		return;
	}

	$settings      = get_support_settings();
	$default_order = false === get_user_option( 'meta-box-order_dashboard' );

	wp_add_dashboard_widget(
		'od_client_support',
		esc_html( $settings['copy']['dashboard_title'] ?? __( 'サポート', 'od-client-support' ) ),
		static function () use ( $settings ): void {
			render_support_dashboard_widget( $settings );
		},
		null,
		null,
		'side',
		$default_order ? 'high' : 'core'
	);

	if ( $default_order ) {
		// 優先度が同じウィジェットの順序を保ちながら、2列目の先頭に置く.
		$boxes = &$wp_meta_boxes['dashboard']['side']['high'];
		$boxes = array( 'od_client_support' => $boxes['od_client_support'] ) + $boxes;
	}
}

/**
 * 共通設定を使って相談窓口を表示する。
 *
 * @param array $settings 共通設定.
 */
function render_support_dashboard_widget( array $settings ): void {
	$provider     = $settings['provider'];
	$copy         = $settings['copy'];
	$images       = $settings['images'];
	$details      = array(
		'hours'         => array(
			'label' => __( '受付時間', 'od-client-support' ),
			'icon'  => 'dashicons-clock',
		),
		'response_time' => array(
			'label' => __( '返信目安', 'od-client-support' ),
			'icon'  => 'dashicons-email-alt',
		),
	);
	$has_identity = isset( $images['logo'] ) || isset( $provider['name'] ) || isset( $provider['contact'] ) || isset( $copy['tagline'] );
	?>
	<div class="od-client-support-card">
		<?php if ( $has_identity || isset( $images['portrait'] ) ) : ?>
			<div class="od-client-support-profile">
				<?php if ( isset( $images['portrait'] ) ) : ?>
					<img class="od-client-support-portrait" src="<?php echo esc_url( $images['portrait'] ); ?>" alt="" width="64" height="64">
				<?php endif; ?>
				<?php if ( $has_identity ) : ?>
					<div class="od-client-support-provider">
						<?php if ( isset( $images['logo'] ) ) : ?>
							<img class="od-client-support-logo" src="<?php echo esc_url( $images['logo'] ); ?>" alt="<?php echo esc_attr( $provider['name'] ?? __( 'オレインデザイン', 'od-client-support' ) ); ?>" width="144">
						<?php elseif ( isset( $provider['name'] ) ) : ?>
							<p class="od-client-support-provider-name"><?php echo esc_html( $provider['name'] ); ?></p>
						<?php endif; ?>
						<?php if ( isset( $provider['contact'] ) ) : ?>
							<p class="od-client-support-contact-name">
								<?php
								/* translators: %s: 担当者名。 */
								echo esc_html( sprintf( __( '担当：%s', 'od-client-support' ), $provider['contact'] ) );
								?>
							</p>
						<?php endif; ?>
						<?php if ( isset( $copy['tagline'] ) ) : ?>
							<p class="od-client-support-tagline"><?php echo esc_html( $copy['tagline'] ); ?></p>
						<?php endif; ?>
					</div>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<?php if ( array_intersect_key( $provider, $details ) ) : ?>
			<dl class="od-client-support-details">
				<?php foreach ( $details as $key => $detail ) : ?>
					<?php if ( isset( $provider[ $key ] ) ) : ?>
						<div class="od-client-support-detail-row">
							<dt class="od-client-support-detail-term">
								<span class="dashicons <?php echo esc_attr( $detail['icon'] ); ?>" aria-hidden="true"></span>
								<span class="screen-reader-text"><?php echo esc_html( $detail['label'] ); ?></span>
							</dt>
							<dd class="od-client-support-detail-desc"><?php echo esc_html( $provider[ $key ] ); ?></dd>
						</div>
					<?php endif; ?>
				<?php endforeach; ?>
			</dl>
		<?php endif; ?>

		<?php if ( ! empty( $settings['topics'] ) ) : ?>
			<?php if ( isset( $copy['topics_heading'] ) ) : ?>
				<p class="od-client-support-section-label" id="od-client-support-topics-heading"><?php echo esc_html( $copy['topics_heading'] ); ?></p>
			<?php endif; ?>
			<ul class="od-client-support-topics" role="list"<?php echo isset( $copy['topics_heading'] ) ? ' aria-labelledby="od-client-support-topics-heading"' : ' aria-label="' . esc_attr__( '相談例', 'od-client-support' ) . '"'; ?>>
				<?php foreach ( $settings['topics'] as $topic ) : ?>
					<li>
						<span class="dashicons dashicons-yes" aria-hidden="true"></span>
						<span><?php echo esc_html( $topic ); ?></span>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>

		<?php if ( isset( $settings['links']['contact'] ) ) : ?>
			<?php
			$contact     = $settings['links']['contact'];
			$is_web_link = 1 === preg_match( '~^https?://~i', $contact['url'] );
			?>
			<a class="button button-primary od-client-support-cta" href="<?php echo esc_url( $contact['url'], array( 'http', 'https', 'mailto' ) ); ?>"<?php echo $is_web_link ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>>
				<span class="dashicons dashicons-email" aria-hidden="true"></span>
				<span><?php echo esc_html( $contact['label'] ); ?></span>
			</a>
		<?php endif; ?>
		<?php if ( isset( $copy['fees'] ) ) : ?>
			<p class="od-client-support-fees"><?php echo esc_html( $copy['fees'] ); ?></p>
		<?php endif; ?>

		<?php
		if ( should_display_site_info() ) {
			render_site_info_controls( $copy );
		}
		?>
	</div>
	<?php
}

add_action( 'wp_dashboard_setup', __NAMESPACE__ . '\register_support_dashboard_widget' );

/**
 * 診断のコピー操作を表示する。
 *
 * @param array $copy 共通設定の文言.
 */
function render_site_info_controls( array $copy ): void {
	?>
	<div class="od-client-support-site-info-wrap">
		<div id="od-client-support-site-info"
			data-endpoint="<?php echo esc_url( admin_url( 'admin-ajax.php', 'relative' ) ); ?>"
			data-action="<?php echo esc_attr( SITE_INFO_ACTION ); ?>"
			data-nonce="<?php echo esc_attr( wp_create_nonce( SITE_INFO_ACTION ) ); ?>"
			data-loading="<?php echo esc_attr( $copy['diagnostics_loading'] ); ?>"
			data-fetch-error="<?php echo esc_attr( $copy['diagnostics_fetch_error'] ); ?>"
			data-copied="<?php echo esc_attr( $copy['diagnostics_copied'] ); ?>"
			data-copy-error="<?php echo esc_attr( $copy['diagnostics_copy_error'] ); ?>"
			data-copy-unavailable="<?php echo esc_attr( $copy['diagnostics_copy_unavailable'] ); ?>">
			<?php if ( isset( $copy['diagnostics_heading'] ) ) : ?>
				<p class="od-client-support-diag-heading">
					<span class="dashicons dashicons-admin-page" aria-hidden="true"></span>
					<span><?php echo esc_html( $copy['diagnostics_heading'] ); ?></span>
				</p>
			<?php endif; ?>
			<p class="od-client-support-diag-desc"><?php echo esc_html( $copy['diagnostics'] ); ?></p>
			<p class="od-client-support-diag-actions"><button type="button" class="button" data-site-info-copy><?php echo esc_html( $copy['diagnostics_copy'] ); ?></button></p>
			<p class="od-client-support-diag-status" role="status"></p>
			<?php if ( isset( $copy['diagnostics_note'] ) ) : ?>
				<p class="od-client-support-diag-note"><?php echo esc_html( $copy['diagnostics_note'] ); ?></p>
			<?php endif; ?>
		</div>
	</div>
	<?php
}

/**
 * サイト管理画面の既存フッターに相談案内を追記する。
 *
 * @param string $text 既存のフッター HTML.
 * @return string 相談案内を反映したフッター HTML.
 */
function append_support_footer( string $text ): string {
	if ( str_contains( $text, 'id="od-client-support-footer"' ) || ! should_display_support( 'footer' ) ) {
		return $text;
	}

	$settings = get_support_settings();
	$name     = $settings['provider']['name'] ?? '';
	$message  = $settings['copy']['footer_message'] ?? '';
	$url      = esc_url( $settings['links']['contact']['url'] ?? '', array( 'http', 'https', 'mailto' ) );
	if ( '' === $name || '' === $message || '' === $url ) {
		return $text;
	}

	$link = sprintf( '<a href="%s">%s</a>', $url, esc_html( $name ) );
	return $text . ' <span id="od-client-support-footer">' . sprintf( esc_html( $message ), $link ) . '</span>';
}

add_filter( 'admin_footer_text', __NAMESPACE__ . '\append_support_footer', 20 );

/**
 * サイト管理画面の管理バーにサポートメニューを登録する。
 *
 * @param \WP_Admin_Bar $admin_bar 管理バー.
 */
function register_support_admin_bar_menu( \WP_Admin_Bar $admin_bar ): void {
	if ( ! should_display_support( 'admin_bar' ) || ! is_admin_bar_showing() ) {
		return;
	}

	$settings       = get_support_settings();
	$parent         = 'od-client-support';
	$contact_raw    = $settings['links']['contact']['url'] ?? '';
	$contact        = esc_url( $contact_raw, array( 'http', 'https', 'mailto' ) );
	$is_web_contact = 1 === preg_match( '~^https?://~i', $contact_raw );
	$external_meta  = array(
		'target' => '_blank',
		'rel'    => 'noopener noreferrer',
	);
	$urls           = array( '' );
	$children       = array();

	foreach ( $settings['links'] as $key => $link ) {
		$raw_url = $link['url'];
		$url     = esc_url( $raw_url, array( 'http', 'https', 'mailto' ) );
		if ( in_array( $url, $urls, true ) ) {
			continue;
		}

		$child = array(
			'id'     => $parent . '-' . $key,
			'parent' => $parent,
			'title'  => esc_html( $link['label'] ),
			'href'   => $url,
		);
		if ( 1 === preg_match( '~^https?://~i', $raw_url ) ) {
			$child['meta'] = $external_meta;
		}

		$children[] = $child;
		$urls[]     = $url;
	}

	if ( '' === $contact && empty( $children ) ) {
		return;
	}

	$parent_node = array(
		'id'     => $parent,
		'parent' => 'top-secondary',
		'title'  => esc_html( $settings['copy']['admin_bar_title'] ?? __( '困った時には…', 'od-client-support' ) ),
		'href'   => $contact,
	);
	if ( $is_web_contact ) {
		$parent_node['meta'] = $external_meta;
	}

	$admin_bar->add_node( $parent_node );

	foreach ( $children as $child ) {
		$admin_bar->add_node( $child );
	}
}

add_action( 'admin_bar_menu', __NAMESPACE__ . '\register_support_admin_bar_menu', 100 );

const SITE_INFO_ACTION = 'od_client_support_get_site_info';

/**
 * 診断用 AJAX リクエストで標準の更新チェックを省く。
 */
function skip_site_info_update_checks(): void {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput -- 固定値と比較し、収集前にハンドラーで nonce を検証する。
	if ( ! wp_doing_ajax() || SITE_INFO_ACTION !== ( $_REQUEST['action'] ?? '' ) ) {
		return;
	}

	remove_action( 'admin_init', '_maybe_update_core' );
	remove_action( 'admin_init', '_maybe_update_plugins' );
	remove_action( 'admin_init', '_maybe_update_themes' );
}

add_action( 'admin_init', __NAMESPACE__ . '\skip_site_info_update_checks', 0 );

/**
 * 収集中の WordPress HTTP API による通信を止める。
 *
 * @param mixed  $response 先行フィルターの応答.
 * @param array  $args HTTP リクエスト引数.
 * @param string $url リクエスト先.
 * @return array|WP_Error 通信を行わずに返す応答。
 */
function block_site_info_http( $response, array $args, string $url ): array|WP_Error {
	if ( 'https://wordpress.org' === $url ) {
		// Core の失敗時の名前解決も避ける。整形前に到達性の項目を除外する.
		return array();
	}

	return new WP_Error( 'od_client_support_offline', __( '診断の収集中は外部通信を行いません。', 'od-client-support' ) );
}

/**
 * 認証済み AJAX POST にサイトヘルスの共有用テキストを返す。
 */
function send_site_info(): void {
	nocache_headers();

	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- 固定の HTTP メソッド名との完全一致のみを判定する。
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
		header( 'Allow: POST' );
		wp_send_json_error( __( 'サイト情報の取得には POST が必要です。', 'od-client-support' ), 405 );
	}

	if ( ! current_user_can( 'view_site_health_checks' )
		|| ! isset( $_POST['_ajax_nonce'] )
		|| ! is_string( $_POST['_ajax_nonce'] )
		|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_ajax_nonce'] ) ), SITE_INFO_ACTION ) ) {
		wp_send_json_error( __( 'サイト情報を取得する権限がありません。', 'od-client-support' ), 403 );
	}

	try {
		require_once ABSPATH . 'wp-admin/includes/class-wp-debug-data.php';
		require_once ABSPATH . 'wp-admin/includes/class-wp-site-health.php';

		$http_filter = __NAMESPACE__ . '\block_site_info_http';
		add_filter( 'pre_http_request', $http_filter, PHP_INT_MAX, 3 );
		try {
			$info = WP_Debug_Data::debug_data();
		} finally {
			remove_filter( 'pre_http_request', $http_filter, PHP_INT_MAX );
		}

		unset( $info['wp-core']['fields']['dotorg_communication'] );
		$text = format_site_info( $info );
	} catch ( \Throwable $error ) {
		wp_send_json_error( __( 'サイト情報を取得できませんでした。', 'od-client-support' ), 500 );
	}

	wp_send_json_success( $text );
}

add_action( 'wp_ajax_' . SITE_INFO_ACTION, __NAMESPACE__ . '\send_site_info' );

/**
 * Core の共有形式で整形し、既知の認証情報を除く。
 *
 * @param array $info Core が収集した診断情報.
 * @return string 共有用の診断テキスト。
 */
function format_site_info( array $info ): string {
	$credential_constants = array(
		'DB_PASSWORD',
		'AUTH_KEY',
		'SECURE_AUTH_KEY',
		'LOGGED_IN_KEY',
		'NONCE_KEY',
		'AUTH_SALT',
		'SECURE_AUTH_SALT',
		'LOGGED_IN_SALT',
		'NONCE_SALT',
		'FTP_PASS',
	);
	$redactions           = array();
	foreach ( $credential_constants as $name ) {
		if ( defined( $name ) && is_string( constant( $name ) ) && '' !== constant( $name ) ) {
			$redactions[ constant( $name ) ] = '[redacted]';
		}
	}

	foreach ( $info as $section => $details ) {
		if ( ! empty( $details['private'] ) ) {
			unset( $info[ $section ] );
			continue;
		}

		foreach ( $details['fields'] ?? array() as $key => $field ) {
			if ( ! empty( $field['private'] ) || in_array( strtoupper( (string) $key ), $credential_constants, true ) ) {
				unset( $info[ $section ]['fields'][ $key ] );
			}
		}
	}

	return strtr( WP_Debug_Data::format( $info, 'debug' ), $redactions );
}

add_action(
	'init',
	static function (): void {
		$autoload = __DIR__ . '/vendor-scoped/autoload.php';
		if ( is_readable( $autoload ) ) {
			require_once $autoload;
			add_filter(
				'inc2734_github_plugin_updater_zip_url_Olein-jp/od-client-support', // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores -- 更新ライブラリのフック名。
				static function ( $url, $owner, $repository, $tag ) {
					// 実行時依存を含む配布アセットに限定する.
					if ( ! is_string( $tag ) || ! preg_match( '/^[0-9]+\.[0-9]+\.[0-9]+$/D', $tag ) ) {
						return false;
					}

					return "https://github.com/Olein-jp/od-client-support/releases/download/{$tag}/od-client-support.zip";
				},
				10,
				4
			);
			new Bootstrap( plugin_basename( __FILE__ ), 'Olein-jp', 'od-client-support' );
		}
	}
);
