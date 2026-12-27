# 一品献立ログ (kondate-app)

「今日何作ろう？」を解決する、調理履歴管理Webアプリケーション（PWA対応）です。

- **公開URL**: https://kondate-app-891c.onrender.com
- **テスト用アカウント**: 画面の「新規登録（Register）」より任意のメールアドレス（架空可）ですぐにお試しいただけます。

---

## 1. 開発背景・解決したい課題

日々の自炊において、レパートリーの中から**「最近作っていない料理」がわからなくなり、毎回献立に悩む課題**を解決するために開発しました。

**「しばらく作っていない料理の自動サジェスト」**と**「現在の季節に合った料理の絞り込み」**を実装し、スーパーでの買い物や調理前の意思決定をスムーズにします。

---

## 2. 主な機能

* **しばらく作っていない順の自動ソート**
  * 一度も作っていない料理を最上位に表示し、それ以降は「最終調理日が古い順」に自動で並び替えます。
* **ワンタップ調理記録 ＆ 日付指定記録・取り消し**
  * 料理の調理日を指定して登録します。
* **複数季節の設定と自動フィルタリング**
  * 料理ごとに「春（3〜5月）・夏（6〜8月）・秋（9〜11月）・冬（12〜2月）」を複数選択可能（例：鍋は秋・冬、未選択時は通年扱い）。
  * 一覧画面では現在の季節に合う料理のみをサジェストし、必要に応じて全季節表示への切り替えも可能です。
* **前後1週間の縦型カレンダー表示**
  * 直近1週間の自炊の振り返りと、向こう1週間の献立計画を一覧で確認できます。このカレンダーで料理記録・計画の取り消しもできます。
* **料理の登録・編集・削除**
  * 料理名・カテゴリ・参考レシピURL・作り方メモの管理が可能です。
* **スマホPWA対応**
  * `manifest.json` を実装しており、スマートフォンの「ホーム画面に追加」からネイティブアプリのように起動できます。

---

## 3. 使用技術と選定の考え方

* **バックエンド / フロントエンド**: PHP 8.5 / Laravel 13 / Blade / Tailwind CSS
* **データベース**: MySQL（ローカル開発） / PostgreSQL（本番環境）/ SQLite（CIテスト）
* **インフラ / デプロイ**: Docker (Laravel Sail / 本番用Dockerfile) / Render
* **テスト / CI**: PHPUnit / GitHub Actions

### 選定の考え方
* **完走と全工程の体験を最優先**: 実務経験のあるLaravelの標準スタックを採用し、画面実装だけでなく「DB設計・自動テスト・CI/CD・本番公開」までの一連の開発プロセスを一人でやり切ることを重視しました。
* **DBの使い分け**: 開発はLaravel標準のMySQL、本番はRenderのマネージドPostgreSQL、自動テスト（PHPUnit / GitHub Actions）は高速化のためにインメモリのSQLiteと使い分けています。3種類のRDBMSで動くように、特定のDBに依存しない標準的なEloquent/SQLで実装することを意識しました。
* **インフラの再現性と汎用性**: 個人開発として低コスト（無料枠）で本番公開できるRenderを選び、ローカル開発から本番環境までDockerベースで統一することで、他言語（ASP.NET Core等）でも応用できるコンテナデプロイの仕組みを習得しました。


---

## 4. データベース設計（ER図）

```mermaid
erDiagram
    users ||--o{ dishes : "has many"
    dishes ||--o{ cooking_logs : "has many"

    users {
        bigint id PK
        string name
        string email
        string password
        timestamp created_at
        timestamp updated_at
    }

    dishes {
        bigint id PK
        bigint user_id FK
        string name "料理名"
        string category "カテゴリ"
        text recipe_url "参考レシピURL"
        text memo "作り方メモ"
        boolean is_spring "春フラグ"
        boolean is_summer "夏フラグ"
        boolean is_autumn "秋フラグ"
        boolean is_winter "冬フラグ"
        timestamp created_at
        timestamp updated_at
    }

    cooking_logs {
        bigint id PK
        bigint dish_id FK
        date cooked_at "調理日"
        string note "一言メモ"
        timestamp created_at
        timestamp updated_at
    }
```

---

## 5. CI/CD パイプラインと品質担保

* **自動テスト（Unit / Feature）**
  * モデル単体の経過日数計算・季節判定ロジックを検証する **Unitテスト** と、画面操作〜DB永続化・認可制御・ソート順を一貫して検証する **Featureテスト** を実装しています。
* **安全な自動デプロイ（GitHub Actions × Render）**
  * GitHubへの `push` / Pull Request 時に GitHub Actions 上で `php artisan test` を自動実行します。
  * Render 側では **「After CI Checks Pass（CI通過後のみデプロイ）」** を有効化しており、テストに失敗したコードが本番環境へ反映されるのを防ぐ構成としています。

---

## 6. ローカル環境でのセットアップ手順

```bash
# 1. リポジトリのクローン
git clone https://github.com
cd kondate-app

# 2. 環境変数ファイルのコピー
cp .env.example .env

# 3. Dockerコンテナ（Laravel Sail）の起動
./vendor/bin/sail up -d

# 4. 依存パッケージのインストールとビルド
./vendor/bin/sail composer install
./vendor/bin/sail npm install
./vendor/bin/sail npm run build

# 5. アプリケーションキー生成とマイグレーション
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate

# 6. テストの実行
./vendor/bin/sail artisan test
```
