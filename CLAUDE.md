# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## このリポジトリについて

社内向けチャットアプリ「チームチャットアプリ」の開発用リポジトリです（Laravel 10 / MySQL 8.4 / Sail。Tutorial 16「総仕上げ」のテンプレートから作成）。
仕様書とモックアップを読んで `docs/design/` に設計書を作り、その設計書に沿って実装します。設計書一式が提出物の中心です。いまは機能のコードがなく、`app/` `routes/` `resources/` は素のLaravelのままです。
仕様書・設計書・画面の文言はすべて日本語です。

**実装と設計書が食い違ったら、コードではなく設計書を先に直します。**

## コマンド

PHP・Composer・Node はホストではなく **Sail のコンテナ内**で動かします。`.env` の `DB_HOST=mysql` はコンテナの中でしか引けないため、ホストの `php artisan` は DB に繋がりません。

```bash
./vendor/bin/sail up -d                  # 起動（mysql が Up (healthy) になるまで約30秒待つ）
./vendor/bin/sail artisan migrate
./vendor/bin/sail artisan migrate:fresh --seed   # DB を作り直す（DatabaseSeeder はまだ空なので、今は初期データは入らない）
./vendor/bin/sail artisan db:seed        # 初期データ（F-22）。初回の migrate には --seed を付けない
./vendor/bin/sail test                   # 全テスト
./vendor/bin/sail artisan test --filter=テスト名   # 1つだけ（クラス名・メソッド名で絞る）
./vendor/bin/sail artisan test tests/Feature/ExampleTest.php   # ファイル単位
./vendor/bin/sail pint                   # 整形（pint.json はなく、Laravel の既定ルール）
./vendor/bin/sail npm run dev            # Vite（build は npm run build）
./vendor/bin/sail stop                   # 止める（データは残る）。down -v で DB ごと消す
```

- 80番・3306番ポートを使う別のアプリ（`post-app-practice` など）が動いていると `sail up` が失敗します。先に止めてください。
- 初回の `migrate` で `Connection refused` が出たら MySQL の起動待ちです。少し待って、同じコマンドをもう一度打ちます。
- テストは SQLite ではなく Sail の MySQL の `testing` データベースに繋ぎます（`phpunit.xml` は `DB_DATABASE=testing` だけを上書き。`testing` は MySQL コンテナの初回起動時に自動で作られる）。コンテナを起動してから実行します。

## 設計書の扱い

- `docs/spec.md` は**クライアントの要求そのもので、変えません**。書かれていないことに気づいたら、自分で埋めずに `docs/design/questions.md` の確認事項に足します。
- `docs/design/README.md` が7ファイルの役割と書く量の決まりを定めています。1ファイルに違う種類を混ぜない・図はMermaid・クラス図は作らない（LaravelのMVCに乗る）。
- **「未決（Q-xx）」「想定」と書かれた所はまだ決まっていません。**実装前に questions.md で状態を確かめ、決まっていない動きを黙って決めないでください。「決定」と書かれたものは理由つきで確定済みです。
- テストは acceptance.md の T-n-nn を元にします（網羅はテストコードの仕事）。

## 決めごとの在りか

中身はここに写しません。知りたいことから、在りかを引いてください。設計書は番号（`F-xx` `SC-xx` `Q-xx` など）で相互に参照し合っています。

| 知りたいこと | 在りか |
|:--|:--|
| クライアントの要求の原文（機能は3、スコープ外は4、文字数の上限は5-1、初期データは5-4） | `docs/spec.md` |
| 作る機能と、作らないもの（`F-xx`） | `docs/design/features.md` |
| まだ決まっていないこと、クライアントの回答、自分で決めたことと理由（`Q-xx` `A-xx`） | `docs/design/questions.md` |
| ログイン方式・JavaScript・ロケールなど、実装側に任された判断 | `docs/design/questions.md` の「任されているので質問しないもの」 |
| 画面の一覧・遷移・項目、入力チェックとエラー文（`SC-xx`） | `docs/design/screens.md` |
| テーブルと列、削除したメッセージの持ち方、CRUD表 | `docs/design/data.md` |
| 誰が何をできるか、「見られる」の判定、404 と 403 の使い分け、ルーティング、公開APIの形 | `docs/design/permissions-api.md` |
| メッセージの状態遷移、例外方針、同時に起きることの扱い | `docs/design/behavior.md` |
| 受け入れ条件（`AC-n-n`）、テスト観点（`T-n-nn`）、初期データの3人の立場 | `docs/design/acceptance.md` |
| 色・字・余白・状態の見せ方、画面の見本 | `mockup/design-guide.md`、`mockup/styles.css`、`mockup/*.html` |
| 設計書7ファイルの役割と、書く量の決まり | `docs/design/README.md` |
| 環境の起動・片づけ | `README.md` |

## 設計の要点（複数の設計書をまたぐ決まり）

**「そのチャンネルを見られる」の判定は1つだけ**（permissions-api.md）。公開なら全員、プライベートなら `channel_user` に自分の行がある人。
- 一覧・サイドバー・検索・チャンネル名の重複検査は、`Channel` モデルの `visibleTo` スコープ（公開である **または** 自分の行がある）を**取得クエリの条件に入れて**使います。取得してから消す作りにはしません。
- `channel_user` には公開・プライベートのどちらにも作成者の行を作りますが（チャンネル作成は1つのトランザクション）、**公開の判定には使いません**。使うと作成者以外が公開チャンネルを見られなくなります。
- 1件の操作は `ChannelPolicy` / `MessagePolicy` でサーバー側が判定します。ボタンの非表示は見た目だけです。

**失敗の返事の順番は固定**です: ログイン → 見られるか（404）→ 操作の対象がまだあるか（404）→ 権限（403）→ ルール（403）。**404 は理由によらず同じ画面・同じ文**にし、理由を渡しません（`abort(404, '理由')` は不可）。見えないプライベートチャンネルの存在を隠すためです（A-01）。入力エラーは例外にせず、同じ画面へ戻して欄の下に1文出します。

**メッセージの削除は行を消さない**（data.md）。`messages.deleted_at` に日時を入れ、本文も残します。Laravel の `SoftDeletes` の自動除外には任せず、取得のたびに含めるか除くかを書きます。
- 含める: チャンネルのメッセージ一覧、スレッド、返信件数（削除された返信も数える）
- 除く: 検索、公開API
- 画面・検索・公開APIの3つは、削除済みの本文が出ないことを**それぞれ独立したテスト**で確かめます。
- メッセージと返信は同じ `messages` テーブル。`parent_id` があれば返信（1段まで）。返信にも `channel_id` を持たせます。編集済みは `edited_at`（`updated_at` は削除でも変わるので使わない）。

**チャンネル名の重複は「その人に見えるチャンネル」の中だけ**で禁じます。`name` に UNIQUE は付けません（見えない相手との同名を弾くと存在が漏れるため）。公開どうしだけ、生成列 `public_name` の UNIQUE で止める想定で、MySQL 8.4 で動くかは実装で確かめます。

**メンバー追加は候補を返さない。**入力文字列をサーバーでメールアドレス完全一致 → 表示名完全一致の順に探します。`user_id` は受け取らず、部分一致の GET も作りません。

**公開API**（`routes/api.php`、`/api` 配下）: 認証なし・セッションなし・GET だけ・公開チャンネルだけ。返す項目は **API リソースで許可した項目だけ**を書き出し、モデルをそのまま JSON にしません。エラーは `Accept` ヘッダがなくても必ず JSON。プライベートのIDと存在しないIDは、ステータスも中身も同じ 404 にします。

**ログインは Laravel 標準のセッション認証**（Sanctum は使わない）。

## 素のLaravelから変える予定の箇所

設計書が決めているので、実装で触れるときは次に合わせます。
- `routes/api.php` の `auth:sanctum` の `GET /api/user` は消す。
- `RouteServiceProvider::HOME`（`/home`）は `/channels` に変える。`/` はログイン済みならチャンネル一覧、未ログインならログイン画面へ。
- `config/app.php` の `timezone` は `Asia/Tokyo`（既定は UTC）。`locale` は `en` のままで `lang/` もまだない。画面のエラー文は設計書（screens.md「入力チェックとエラーメッセージ」）の日本語に合わせる。
- 運用は `APP_DEBUG=false`（`true` だと 404 の画面にモデル名が出て、理由が見分けられてしまう）。
- 標準の `users.email_verified_at` / `remember_token` は使わない想定（残すか外すかは実装で決める）。

## 画面（UI）

- 見た目は `mockup/` が正です（`index.html` から全10画面）。合わせるのは並び・項目・言葉づかい・状態の見せ方で、ピクセル一致は不要です。`※` で始まる灰色の文はモックの注記なので画面に出しません。
- 色・字・余白・状態（エラー・空・編集中・削除済みなど）は `mockup/design-guide.md` と `mockup/styles.css` の CSS 変数に従います。Webフォント・外部CDN・画像は使いません。画面の最小幅は 1280px で、レスポンシブ対応はしません。
- 画面に出すアプリ名は「チームチャットアプリ」で統一します。入力エラー文は1文・句点なしです。
- 入力チェックのメッセージは日本語です（文言は screens.md の「入力チェックとエラーメッセージ」）。新しい入力項目を足したら、そのメッセージも日本語で書きます。
- モックに JavaScript がないのは見本だからです。アプリ側で JS を使うのは、文字数表示の追随・送信ボタンの二重押し防止など、設計書が必要としている所です。

## 作業の進め方

- 最後に結果を報告します。何件通ったか、直した箇所、回していないテストがあればその理由を書きます。失敗が残るなら「通った」と言わず、そのまま書きます。
- `claude -w` で作る作業用の場所（`.claude/worktrees/`）には `vendor` がありません（`.gitignore` で除外されているため）。そこではテストは書くだけにして実行せず、本体のフォルダでブランチを受け取って回します。

## Git

ブランチはイシュー1件につき1本切り、プルリクエストで受け取ります。イシューは実装単位（acceptance.md の「実装単位」1〜7。docs/design/README.md では「実装単位（Issue）」と呼んでいる）に対応します。

コミットメッセージは日本語で、1行目に要約、本文に箇条書きの変更点を書く流れです（`git log` を参照）。設計書の変更は、どの設計書のどの番号（Q-xx など）を変えたかを本文に書いています。

## プルリクエストの本文

本文には、テストの実行結果と、受け入れ条件それぞれの判定を載せ、最後に `Closes #<イシュー番号>` を入れます。型は次のとおりです。

```markdown
## テスト結果
- コマンド: `./vendor/bin/sail test`
- 結果: <通過 N 件／失敗 N 件>
- 回していないテストがあれば、その理由

## 受け入れ条件の判定
| 受け入れ条件 | 判定 | 根拠（対応するテスト名、または手で確認した内容） |
|:--|:--:|:--|
| AC-n-1 | ○ | |
| AC-n-2 | × | |

Closes #<イシュー番号>
```

- 受け入れ条件は、acceptance.md のそのイシュー（実装単位）の AC を1行ずつ挙げます。判定は ○（満たす）／×（満たさない）／未確認 のどれかです。根拠のない条件は、空欄にせず「未確認」と書きます。
- 失敗が残るなら、テスト結果の欄にそのまま書きます。「通った」とは言いません。
- イシュー番号は、イシューから取ります。分からないときは推測せず、確認します。
