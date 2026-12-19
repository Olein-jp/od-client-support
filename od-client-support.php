<?php
/**
 * Plugin Name: OD Client Support
 * Description: オレインデザインが納品したサイト向けのサポートプラグイン。
 * Version: 0.0.0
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
		$is_email   = 'contact' === $key && 0 === stripos( $url, 'mailto:' ) && is_email( substr( $url, 7 ) );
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
 * サイトダッシュボードに相談窓口を登録する。
 */
function register_support_dashboard_widget(): void {
	if ( ! should_display_support( 'dashboard' ) ) {
		return;
	}

	$settings = get_support_settings();

	wp_add_dashboard_widget(
		'od_client_support',
		esc_html( $settings['copy']['dashboard_title'] ?? __( 'サポート', 'od-client-support' ) ),
		static function () use ( $settings ): void {
			render_support_dashboard_widget( $settings );
		}
	);
}

/**
 * 共通設定を使って相談窓口を表示する。
 *
 * @param array $settings 共通設定.
 */
function render_support_dashboard_widget( array $settings ): void {
	foreach ( $settings['images'] as $url ) {
		?>
		<img src="<?php echo esc_url( $url ); ?>" alt="" width="64">
		<?php
	}

	foreach ( $settings['provider'] as $value ) {
		?>
		<p><?php echo esc_html( $value ); ?></p>
		<?php
	}

	if ( ! empty( $settings['topics'] ) ) {
		?>
		<ul class="ul-disc">
			<?php foreach ( $settings['topics'] as $topic ) : ?>
				<li><?php echo esc_html( $topic ); ?></li>
			<?php endforeach; ?>
		</ul>
		<?php
	}

	if ( isset( $settings['copy']['fees'] ) ) {
		?>
		<p><?php echo esc_html( $settings['copy']['fees'] ); ?></p>
		<?php
	}

	if ( isset( $settings['links']['contact'] ) ) {
		$contact = $settings['links']['contact'];
		?>
		<p><a class="button button-primary" href="<?php echo esc_url( $contact['url'], array( 'http', 'https', 'mailto' ) ); ?>"><?php echo esc_html( $contact['label'] ); ?></a></p>
		<?php
	}
}

add_action( 'wp_dashboard_setup', __NAMESPACE__ . '\register_support_dashboard_widget' );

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

	$settings = get_support_settings();
	$parent   = 'od-client-support';
	$contact  = esc_url( $settings['links']['contact']['url'] ?? '', array( 'http', 'https', 'mailto' ) );
	$urls     = array( '', $contact );
	$children = array();

	foreach ( $settings['links'] as $key => $link ) {
		$url = esc_url( $link['url'], array( 'http', 'https' ) );
		if ( in_array( $url, $urls, true ) ) {
			continue;
		}

		$children[] = array(
			'id'     => $parent . '-' . $key,
			'parent' => $parent,
			'title'  => esc_html( $link['label'] ),
			'href'   => $url,
		);
		$urls[]     = $url;
	}

	if ( '' === $contact && empty( $children ) ) {
		return;
	}

	$admin_bar->add_node(
		array(
			'id'    => $parent,
			'title' => esc_html( $settings['copy']['admin_bar_title'] ?? __( 'サポート', 'od-client-support' ) ),
			'href'  => $contact,
		)
	);

	foreach ( $children as $child ) {
		$admin_bar->add_node( $child );
	}
}

add_action( 'admin_bar_menu', __NAMESPACE__ . '\register_support_admin_bar_menu' );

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
