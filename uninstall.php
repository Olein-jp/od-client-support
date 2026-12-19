<?php
/**
 * 削除時に更新ライブラリのキャッシュを消去する。
 *
 * @package OD_Client_Support
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$plugin_file = plugin_basename( __DIR__ . '/od-client-support.php' );

// 更新ライブラリ 3.1.20 のプラグイン単位のキャッシュに限定する.
foreach ( array(
	'wp_github_plugin_updater_',
	'wp_github_plugin_updater_repository_data_',
	'wp_github_plugin_updater_repository_contributors_data_',
) as $prefix ) {
	delete_transient( $prefix . $plugin_file );
}
