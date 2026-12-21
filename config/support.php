<?php
/**
 * 問い合わせ導線の共通設定。
 *
 * @package OD_Client_Support
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'provider'   => array(
		'name'          => __( 'Olein Design（オレインデザイン）', 'od-client-support' ),
		'contact'       => __( '久野 晃司', 'od-client-support' ),
		'hours'         => __( '平日9:00〜15:00（コアタイム）', 'od-client-support' ),
		'response_time' => __( '原則2営業日以内に返信します。繁忙時はお時間をいただく場合があります。', 'od-client-support' ),
	),
	'copy'       => array(
		'dashboard_title'              => __( 'ホームページのご相談・サポート', 'od-client-support' ),
		'tagline'                      => __( 'お気軽にご相談ください', 'od-client-support' ),
		'topics_heading'               => __( 'よくあるご相談内容', 'od-client-support' ),
		/* translators: %s: 事業者名。 */
		'footer_message'               => __( 'ホームページのご相談は %s まで。', 'od-client-support' ),
		'admin_bar_title'              => __( '困った時には…', 'od-client-support' ),
		'fees'                         => __( '保守契約がなくてもご相談いただけます。有償作業が必要な場合は事前にご案内します。', 'od-client-support' ),
		'diagnostics_heading'          => __( 'サイト情報の共有（任意）', 'od-client-support' ),
		'diagnostics'                  => __( 'サイトの状況をいち早く伝えたい場合は、下のボタンでサイト情報をコピーし、お問い合わせ内容に添えてお送りください。', 'od-client-support' ),
		'diagnostics_copy'             => __( 'サイト情報をクリップボードにコピーする', 'od-client-support' ),
		'diagnostics_note'             => __( '「ツール > サイトヘルス」から取得できる情報のみをコピーしています。個人情報は一切含みません。', 'od-client-support' ),
		'diagnostics_loading'          => __( 'サイト情報を取得しています。', 'od-client-support' ),
		'diagnostics_fetch_error'      => __( 'サイト情報を取得できませんでした。もう一度お試しください。', 'od-client-support' ),
		'diagnostics_copied'           => __( 'サイト情報をコピーしました。', 'od-client-support' ),
		'diagnostics_copy_error'       => __( 'サイト情報をコピーできませんでした。ブラウザーの設定を確認して、もう一度お試しください。', 'od-client-support' ),
		'diagnostics_copy_unavailable' => __( 'この画面ではクリップボードにコピーできません。HTTPS で開き、対応するブラウザーでお試しください。', 'od-client-support' ),
	),
	'topics'     => array(
		__( '文章・画像・ページの変更', 'od-client-support' ),
		__( 'WordPress の操作', 'od-client-support' ),
		__( '不具合の相談', 'od-client-support' ),
		__( '改善・機能追加', 'od-client-support' ),
		__( '更新・保守', 'od-client-support' ),
	),
	'links'      => array(
		'maintenance' => array(
			'label' => __( '保守・運用支援サービス', 'od-client-support' ),
			'url'   => 'https://olein-design.com/service/maintain',
		),
		// 問い合わせ先には、確認済みのメールアドレスを mailto: で指定できる.
		'contact'     => array(
			'label' => __( 'お問い合わせ', 'od-client-support' ),
			'url'   => 'https://olein-design.com/contact',
		),
		'email'       => array(
			'label' => __( '直接メールを送信', 'od-client-support' ),
			'url'   => 'mailto:info@olein-design.com',
		),
		'website'     => array(
			'label' => __( 'オレインデザイン公式サイト', 'od-client-support' ),
			'url'   => 'https://olein-design.com/',
		),
	),
	'images'     => array(
		// 利用許可を得て assets/images/ に同梱した画像のファイル名を設定する.
		'logo'     => 'olein-design-logo.png',
		'portrait' => 'olein-design-photo.jpg',
	),
	'visibility' => array(
		'dashboard' => true,
		'footer'    => true,
		'admin_bar' => true,
	),
);
