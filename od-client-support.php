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
