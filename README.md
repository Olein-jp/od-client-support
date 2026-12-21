# OD Client Support

オレインデザインが納品した WordPress サイトの管理画面に、ホームページの相談窓口とサイト情報のコピー機能を追加します。

## インストールと利用方法

1. WordPress 7.2 以上、PHP 8.3 以上のシングルサイトに、配布 ZIP の `od-client-support.zip` を「プラグイン → 新規プラグインを追加 → プラグインのアップロード」からインストールして有効化します。インストール先に Composer は不要です。
2. ダッシュボードの「ホームページのご相談・サポート」、管理画面フッター、管理バーの「困った時には…」から問い合わせ先を開けます。ダッシュボードでは担当者と受付時間、相談例、費用について案内します。配置が未保存の場合、ウィジェットは2列目（サイドカラム）の先頭に表示されます。表示・折りたたみ・配置は WordPress 標準の設定で変更できます。
3. 診断権限がある利用者は「サイト情報をクリップボードにコピーする」を押します。「サイト情報をコピーしました。」と表示されたら、問い合わせフォームやメールに貼り付けられます。同じボタンで何度でもコピーできます。コピーには HTTPS などの保護された環境と、対応するブラウザーが必要です。

問い合わせ導線には `edit_others_posts`、診断には問い合わせ導線の権限に加えて `view_site_health_checks` が必要です。標準ロールでは管理者は両方を利用でき、編集者は問い合わせ導線を利用できます。公開ページとマルチサイトのネットワーク管理画面には機能を追加しません。

診断テキストには WordPress の「サイトヘルス → 情報」を基に、WordPress・PHP の版、有効なプラグインやテーマ、サーバー環境などの共有用項目が含まれます。非公開として指定された項目を除外し、検出した既知の認証情報を伏せます。取得とコピーは管理画面内で完結します。貼り付けた内容を送信前に確認し、問い合わせに必要な部分を共有してください。

## 設定

事業者情報、相談例、文言、リンク、画像のファイル名は [config/support.php](config/support.php) で管理します。`visibility` の `dashboard`、`footer`、`admin_bar` を個別に `false` にすると、対応する導線を無効にできます。リンクには HTTP/HTTPS の絶対 URL を使い、問い合わせ先には `mailto:` も指定できます。画像は利用許可を確認して `assets/images/` の直下に置きます。

更新でプラグインのファイルが入れ替わるため、設定を変更する場合はリポジトリで編集し、配布 ZIP を作り直します。

プラグインを削除すると、このプラグインの更新キャッシュが消去されます。ウィジェットの表示・配置など、WordPress 標準の利用者設定は保持されます。

## 開発・検証・配布

```sh
npm ci
composer install
composer run build-runtime
npm run env:start
composer run lint:php
composer run lint
node --check assets/site-info.js
bash scripts/package-release.sh 1.1.1
npm run env:stop
```

ZIP は `dist/od-client-support.zip` に生成されます。コマンドにはメイン PHP のヘッダーと同じ版を指定します。隔離した WordPress で [検証計画](https://github.com/Olein-jp/od-client-support/blob/main/docs/testing.md) に従い、クリーンインストールと旧版からの更新を確認します。

必須検証と公開承認が揃った版は、ヘッダーと同じ `x.y.z` タグを push すると、GitHub Actions が同じ版の Release に ZIP を添付します。既存サイトでは WordPress 標準の更新画面から更新できます。環境の要件と確認手順は [保守・配布計画](https://github.com/Olein-jp/od-client-support/blob/main/docs/maintenance.md) を参照してください。
