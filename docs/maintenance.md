# 保守・配布計画

OD Client Support（スラッグ `od-client-support`）のプラグインルートはリポジトリルート。メイン PHP は `od-client-support.php`。配布先は公開リポジトリの `Olein-jp/od-client-support`。

## 正本と互換性

[要件と完了条件](requirements.md) を仕様の正本、[検証計画](testing.md) を検証の正本とする。共通表示の変更はリポジトリ側で行い、版を上げて配布する。独自の設定保存や DB 移行は想定せず、バージョン間では安定したウィジェット ID と WordPress 標準の表示・配置設定を維持する。診断には対象 Core の整形処理を用い、private 項目の扱いと追加の外部通信がないことを再確認する。他プラグインとの共存では更新ライブラリのオートロードを確認する。

## 共通設定の変更

事業者情報、案内文、リンク、画像、表示フラグは [config/support.php](../config/support.php) で編集する。`visibility` の `dashboard`、`footer`、`admin_bar` はそれぞれ `false` で無効にできる。リンクには HTTP/HTTPS の絶対 URL を指定する。問い合わせ先では、単一のメールアドレスを `mailto:` で指定できる。

画像は利用許可を確認した PNG、JPEG、GIF、WebP、AVIF を `assets/images/` に同梱し、設定にファイル名を記入する。素材が未提供の場合は空欄にする。

## 実行環境

リポジトリのルートで実行する。Docker と Docker Compose v2、Node.js 22.13 以上、npm、PHP 8.3 以上、Composer 2、rsync が必要。ZIP の作成時は zip と unzip も使う。初期構成では WordPress 公式配布の 7.2 と PHP 8.3 を指定する。PHP の下限は既存の OD Admin Manual と揃え、実運用サイトの PHP 版は配布前に照合する。wp-env はこのリポジトリをプラグインとしてマウントし、専用 DB と `WP_DEBUG` が有効なサイトを http://localhost:8896/ に用意する。wp-env が同時に作るテストサイトのポートは 8897。

```sh
npm ci
composer install
composer run build-runtime
composer run lint:php
composer run lint
npm run env:start
npm run env:cli -- core version
npm run env:cli -- eval 'echo PHP_VERSION, PHP_EOL;'
npm run env:cli -- plugin get od-client-support --fields=name,status,version
npm run env:stop
```

依存を変更したら `composer run build-runtime` を再実行する。共通設定と問い合わせ導線の権限は WordPress 上で検証できる。各導線の受け入れ確認は [検証計画](testing.md) に従う。

サイト情報のコピーは、HTTPS などの保護された環境で、非同期データを受け取る `ClipboardItem` に対応したブラウザーを使って確認する。

## 版管理と配布

- 初回運用版は `1.0.0`。初回公開時の更新検証には、Issue #6 時点の `0.0.0` で作成した ZIP を旧版として使った。ライセンスは更新ライブラリと揃えて GPL-2.0-or-later を採用する。
- 更新ライブラリの採用版は Composer のロックで固定する。PHP-Scoper で更新ライブラリと Parsedown をプラグイン固有の名前空間に変換し、生成物を `vendor-scoped/` に置く。
- ローカルでは `bash scripts/package-release.sh 1.0.1` で `dist/od-client-support.zip` を生成できる。ZIP の中身は `od-client-support/` 以下にメイン PHP、削除処理、共通設定、ダッシュボード用 CSS、診断操作用 JavaScript、同梱画像、README、変更履歴、ライセンス、実行時依存を含む。機能のファイルを追加したら、梱包スクリプトの同梱対象と配布 ZIP を確認する。
- 更新ライブラリを変更したら、削除時に消去するプラグイン単位のキャッシュキーを `uninstall.php` と照合する。
- [必須検証](testing.md) と公開承認を完了した版は、プラグインヘッダーと同じ `x.y.z` のタグを GitHub へ push する。`v` 接頭辞は付けない。GitHub Actions が PHP と ZIP を検査し、そのタグの GitHub Release に `od-client-support.zip` を添付して公開する。
- WordPress は GitHub の最新の公開 Release を取得し、より新しい版があれば「ダッシュボード → 更新」とプラグイン一覧に表示する。初回の手動インストールにも同じ ZIP を使う。配布後は検証用サイトで更新通知、取得、更新後の動作を確認する。

別途依頼された互換性検証では、使用可能なら `wp-plugin-maintenance` の実行記録に実測版、必須テスト ID と証拠を渡す。
