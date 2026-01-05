# PHP Lightweight Analytics

A privacy-focused, lightweight web analytics tool running on PHP/MySQL.
Designed for 2026, offering core analytics features with minimal setup.

## Features

*   **Privacy First**: No cookies required (optional). IP anonymization provided.
*   **Lightweight**: Minimal frontend overhead using 1x1 pixel tracking.
*   **Detailed Metrics**: Pageviews, Unique Visitors, Sessions, Referrers (Source/Medium), Device Width.
*   **Event Tracking**: Custom events with Category, Label, and Value.
*   **Campaign Tracking**: Automatically parses `utm_source`, `gclid`, and other ad parameters.
*   **Self-Hosted**: Full ownership of your data.

## Requirements

*   PHP 8.0+ (PDO required, APCu optional but recommended)
*   MySQL 5.7+ or MariaDB 10.2+
*   Web Server (Apache/Nginx)

## Installation

1.  **Upload Files**: Upload all files to your web server (e.g., `/analytics/`).
2.  **Database Config**: Edit `config.php` with your database credentials.
3.  **Installer**: Access `/analytics/install.php` in your browser.
    *   Set an **Admin Password** and run the installation.
    *   **Delete `install.php` after installation!**
4.  **Tracking Code**: Add the script to your website.

```html
<script src="https://your-domain.com/analytics/analytics.js" async defer></script>
```

## Usage

### Dashboard
Access `/analytics/dashboard.php` and login with your Admin Password.

### Cron Job
This tool aggregates data periodically to reduce database load. Set up a cron job to run every hour.

```bash
php /path/to/analytics/cron_aggregate.php
```

### Event Tracking
Send custom events using the global `trackEvent` function.

```javascript
trackEvent('purchase', {
  category: 'Checkout',
  label: 'Premium Plan',
  value: 99.00
});
```

## Security

*   **Allowed Domains**: Edit `ALLOWED_DOMAINS` in `config.php` to restrict CORS if needed.
*   **Directory Protection**: It is recommended to restrict access to `cron_aggregate.php` and `db_schema.sql` via web server config (e.g., .htaccess).

## License

MIT License

---

# PHP Lightweight Analytics (日本語)

プライバシー重視、軽量なPHP/MySQL製ウェブ解析ツールです。
手軽に設置でき、Google Analyticsのような複雑さを避けたい小〜中規模サイトに最適です。

## 機能

*   **プライバシー重視**: クッキー不要（オプション）。IPアドレス匿名化に対応。
*   **軽量**: フロントエンドへの負荷は最小限。1x1ピクセル方式を採用。
*   **詳細な指標**: PV, UU, セッション, リファラ（流入元・メディア）, 画面幅。
*   **イベント計測**: カテゴリ、ラベル、値を含むカスタムイベント。
*   **キャンペーン計測**: UTMパラメータや `gclid` などの広告IDを自動解析。
*   **セルフホスト**: データは全て自分のサーバーに保存されます。

## 動作環境

*   PHP 8.0以上 (PDO必須, APCu推奨)
*   MySQL 5.7以上 または MariaDB 10.2以上
*   Webサーバー (Apache/Nginx)

## インストール手順

1.  **ファイルのアップロード**: 全てのファイルをWebサーバーの適当なディレクトリ（例: `/analytics/`）にアップロードします。
2.  **データベース設定**: `config.php` を編集し、データベース接続情報を設定します。
3.  **インストーラー実行**: ブラウザで `/analytics/install.php` にアクセスします。
    *   管理者パスワードを設定し、インストールを実行してください。
    *   **インストール後は必ず `install.php` を削除してください！**
4.  **計測タグの設置**: 計測タグをあなたのウェブサイトに追加します。

```html
<script src="https://your-domain.com/analytics/analytics.js" async defer></script>
```

## 使い方

### 管理画面
`/analytics/dashboard.php` にアクセスし、設定したパスワードでログインしてください。

### 集計ジョブ (Cron)
負荷軽減のため、データは定期的に集計されます。1時間に1回程度、以下のコマンドを実行してください。

```bash
php /path/to/analytics/cron_aggregate.php
```

### イベントトラッキング
`trackEvent` 関数を使ってカスタムイベントを送信できます。

```javascript
trackEvent('purchase', {
  category: 'Checkout',
  label: 'Premium Plan',
  value: 99.00
});
```

## セキュリティ

*   **ドメイン制限**: 必要に応じて `config.php` の `ALLOWED_DOMAINS` を設定し、他サイトからの送信を制限できます。
*   **ディレクトリ保護**: `cron_aggregate.php` や `db_schema.sql` へのWebアクセスは禁止することを推奨します（`.htaccess`などが利用可能であれば設定してください）。

## ライセンス

MIT License
