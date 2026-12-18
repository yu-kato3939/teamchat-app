# データの設計

根拠は `docs/spec.md`・`mockup/`・このフォルダの文書です。
`F-xx` は [features.md](features.md)、`SC-xx` は [screens.md](screens.md)、`Q-xx` / `A-xx` は [questions.md](questions.md) の番号です。
**「未決（Q-xx）」と書いた所は、まだ決まっていません。**決まったら、この文書を先に直します。

## ER図

```mermaid
erDiagram
  users ||--o{ channels : "作成する"
  users ||--o{ channel_user : "所属する"
  channels ||--o{ channel_user : "メンバーを持つ"
  channels ||--o{ messages : "持つ"
  users ||--o{ messages : "投稿する"
  messages |o--o{ messages : "返信が付く"

  users {
    bigint id PK
    varchar name "表示名"
    varchar email UK
    varchar password
  }
  channels {
    bigint id PK
    varchar name UK
    varchar description "任意"
    varchar visibility "public か private"
    bigint created_by FK "作成者"
  }
  channel_user {
    bigint channel_id PK, FK
    bigint user_id PK, FK
    timestamp created_at "追加した日時"
  }
  messages {
    bigint id PK
    bigint channel_id FK
    bigint user_id FK "投稿者"
    bigint parent_id FK "返信のとき元のメッセージ"
    varchar body "削除後も残す"
    timestamp edited_at "直した日時"
    timestamp deleted_at "削除した日時"
  }
```

- メッセージと返信は同じ `messages` に入れます。`parent_id` が空なら「チャンネルのメッセージ」、値があれば「返信」です。返信は1段まで（A-08）。
- **`channel_user` の行は、公開・プライベートのどちらでも、チャンネルの作成と同時に作成者の分を作ります**（F-06、spec 3-2）。公開チャンネルの行は作成者の1行だけです。メンバーの追加・削除の操作がないので、増えも減りもしません（spec 3-3）。
- **公開チャンネルの行は、「見られるか」の判定に使いません。**公開は全員が見られるためです。判定は「公開なら全員 → プライベートなら自分の行」の順で、行を使うのはプライベートだけです（[permissions-api.md](permissions-api.md#そのチャンネルを見られるの決め方)）。

## テーブル定義書

列の型は MySQL 8.4 のものです。`created_at` と `updated_at` は、特に書かない限り、どのテーブルにも付けます。

### users（アカウント）

| 列 | 型 | 空 | キー・制約 | 内容 | 根拠・補足 |
|:--|:--|:--|:--|:--|:--|
| id | bigint unsigned | 不可 | PK | | |
| name | varchar(30) | 不可 | | 表示名 | spec 5-1。重複は許す（Q-12 の想定） |
| email | varchar(255) | 不可 | UNIQUE | メールアドレス。ログインに使う | spec 3-1。上限は spec にない。255 は Laravel 標準の長さ。超えたときの扱いは未決（Q-41） |
| password | varchar(255) | 不可 | | ハッシュにした値 | spec 3-1 |

標準のマイグレーションにある `email_verified_at` と `remember_token` は、この設計では使いません（メールの確認もログイン保持も仕様にない）。残すか外すかは実装で決めます。

### channels（チャンネル）

| 列 | 型 | 空 | キー・制約 | 内容 | 根拠・補足 |
|:--|:--|:--|:--|:--|:--|
| id | bigint unsigned | 不可 | PK | | |
| name | varchar(50) | 不可 | UNIQUE | チャンネル名 | spec 5-1。同じ名前は作れない（A-03）。公開・プライベートをまたいで一意。「同じ名前」の判定は未決（Q-40） |
| description | varchar(200) | 可 | | 説明 | spec 5-1。任意（channel-new.html の「説明」は必須の印がない） |
| visibility | varchar(10) | 不可 | | `public` または `private` | spec 3-2。作ったあとは変えない（channel-edit.html） |
| created_by | bigint unsigned | 不可 | FK → users.id | 作成者 | spec 3-2。交代しない（A-04） |

一覧とサイドバーは作成が古い順に並べる想定で、`created_at` を使います（未決 Q-09）。

### channel_user（チャンネルのメンバー）

| 列 | 型 | 空 | キー・制約 | 内容 | 根拠・補足 |
|:--|:--|:--|:--|:--|:--|
| channel_id | bigint unsigned | 不可 | PK（1つ目）、FK → channels.id、削除時は連鎖して消す | | |
| user_id | bigint unsigned | 不可 | PK（2つ目）、FK → users.id | | |
| created_at | timestamp | 不可 | | 追加した日時。作成者の行は、チャンネルの作成日時 | `updated_at` は付けない。追加より前のメッセージを読めるか（Q-03）の答えしだいで、プライベートの見られる範囲の判定に使う。公開では使わない |

- テーブル名は、Laravel が `belongsToMany` で既定で探す名前（モデル名を単数形にしてアルファベット順につなぐ）に合わせています。`updated_at` を付けないので、`withTimestamps()` は使わず、追加日時は `withPivot('created_at')` などで扱います。
- チャンネルを作ると、作成者の行を同時に作ります（公開・プライベートとも。F-06、spec 3-2）。作成者の行は外せません（A-04）。作成者は `channels.created_by` でも分かります。公開チャンネルの行は、上のとおり判定に使いません。
- メンバーを外すと行を消します。その人の書いたメッセージは `messages.user_id` で残ります（Q-04 の想定。未決）。

### messages（メッセージと返信）

| 列 | 型 | 空 | キー・制約 | 内容 | 根拠・補足 |
|:--|:--|:--|:--|:--|:--|
| id | bigint unsigned | 不可 | PK | | |
| channel_id | bigint unsigned | 不可 | FK → channels.id、削除時は連鎖して消す | 属するチャンネル | **返信にも持たせる。**親が削除済みでも、検索や権限の確認でチャンネルを引けるようにするため |
| user_id | bigint unsigned | 不可 | FK → users.id | 投稿者 | spec 3-4 |
| parent_id | bigint unsigned | 可 | FK → messages.id、削除時は連鎖して消す | 返信のとき、元のメッセージ | spec 3-5。返信は1段まで（A-08） |
| body | varchar(1000) | 不可 | | 本文 | spec 5-1。**削除したあとも消さない** |
| edited_at | timestamp | 可 | | 直した日時 | 値があれば「編集済み」を出す（spec 3-4）。日時は画面に出さない。`updated_at` は削除でも変わるため、別の列にした。本文が変わらない保存で入れるかは未決（Q-20） |
| deleted_at | timestamp | 可 | | 削除した日時 | 値があれば「このメッセージは削除されました」を出す（spec 3-4） |

- 返信の `parent_id` が指す行は、`parent_id` が空の行です（A-08）。返信の `channel_id` は、元のメッセージと同じです。この2つはDBの制約にせず、アプリで守ります。
- 返信の件数は列に持たず、`parent_id` が同じ行を数えて出します。削除済みの返信も数えます（下記）。
- 索引は、`(channel_id, created_at)` と `parent_id` に置きます。検索は本文の部分一致（Q-24 の想定）で、索引が効かないため、本文には置きません。

### 設計の対象外

Laravel 標準の `password_reset_tokens`・`failed_jobs`・`personal_access_tokens` は、今回の設計の対象外です。セッションの置き場所（`.env.example` はファイル）も、ログインの仕組みと合わせて実装で決めます（spec 3-1「お任せします」）。

## 削除されたメッセージの持ち方

### 採用した案（2026-12-18 決定）

**行を残し、`deleted_at` で削除日時を管理し、本文も残す。**

- 本文を消す案は、あとから復元できません。本文を別テーブルに退避する案は、実装が複雑になります。
- 復元できる余地を残しつつ、シンプルに管理できる方法として選びました。
- **受け入れた点:** 本文がDBに残るので、検索や公開APIから削除済みの本文が漏れる恐れがあります。画面からは消えても、DBには残ります。そのため、取得の経路ごとに扱いを決め、テストで確かめます。

### 取得経路ごとの扱い

| 経路 | 削除済みの行 | 根拠・補足 |
|:--|:--|:--|
| チャンネルのメッセージ一覧 | 取得する。本文の代わりに「このメッセージは削除されました」と表示 | F-12, F-15, spec 3-4。投稿者名と日時は残す |
| スレッドの返信元・返信一覧 | 取得する | F-16, A-06。返信元が削除済みでも、スレッドを開いて返信を続けられる |
| 返信件数の集計 | 数に含める | F-18。元のメッセージが削除されても件数を残す（design-guide §4）。削除された返信も数える（Q-19 決定） |
| 検索 | 除外する | F-19, A-10。Q-23 の「削除されたものを出さない」を決定 |
| 公開API | 除外する | F-21, A-11 |

- 「削除済みの行」は、`deleted_at` に値がある行です。削除されていない返信は、元のメッセージが削除済みでも、この表では除外されません。
- そのため、削除された元のメッセージに付いた返信を、公開APIでどう返すかは未決のままです（questions.md「回答を受けて出てきた点」、Q-28）。検索に返信を含めるかも未決です（Q-23）。

### 表にない経路

| 経路 | 扱い |
|:--|:--|
| 削除済みのメッセージへの編集・削除 | 未決（Q-39）。できない想定で、返事は 404（[permissions-api.md](permissions-api.md#判定の順番と失敗したときの返事画面)） |
| 削除済みのメッセージへの返信 | 返信が付いていれば続けられる（A-06）。返信が0件のときは未決（Q-17） |
| チャンネルの削除 | 削除済みも含め、メッセージと返信の行をすべて物理的に消す（A-02、channel-edit.html「元に戻せません」）。確認の件数に削除済みを含めるかは未決（Q-13） |
| 復元 | データ上は `deleted_at` を空にすれば戻せる。画面の復元操作は features.md にないので作らない。要否は Q-16 に残す |

### 実装の決まり

- **どの経路も、削除済みを含めるか除外するかを、取得の処理に明示する。**Laravel の SoftDeletes の既定の除外動作には任せない。
- 画面・検索・公開APIの3つは、**それぞれ独立したテスト**で、削除済みの本文が出ないことを確かめる。観点は `acceptance.md` に書く。
- 初期データ（F-22、spec 5-4）には、`deleted_at` が入ったメッセージを含める。上のテストの前提になる。

## CRUD表

C=作成、R=読む、U=更新、D=削除。見られるかどうかの確認で読むテーブルも R に含めます。判定のしかたは `permissions-api.md` で決めます。

| 機能 | users | channels | channel_user | messages |
|:--|:--|:--|:--|:--|
| F-01 アカウント登録 | C | | | |
| F-02 ログイン | R | | | |
| F-03 ログアウト | （テーブルは使わない） | | | |
| F-04 チャンネル一覧 | R（作成者の名前） | R | R | |
| F-05 サイドバー | | R | R | |
| F-06 チャンネル作成 | | C | C（作成者。公開・プライベートとも） | |
| F-07 チャンネル編集 | | U（name, description） | | |
| F-08 チャンネル削除 | | D | D（連鎖） | R（件数）、D（連鎖。削除済みも含む） |
| F-09 メンバー一覧 | R | R | R | |
| F-10 メンバー追加 | R（探す） | R | C | |
| F-11 メンバーを外す | | R | D | |
| F-12 メッセージ一覧 | R（投稿者の名前） | R | R | R（削除済みを含む） |
| F-13 メッセージ投稿 | | R | R | C |
| F-14 メッセージ編集 | | R | R | U（body, edited_at） |
| F-15 メッセージ削除 | | R | R | U（deleted_at） |
| F-16 スレッド表示 | R（投稿者の名前） | R | R | R（削除済みを含む） |
| F-17 返信投稿 | | R | R | C |
| F-18 返信件数の表示 | | R | R | R（削除済みを含めて数える） |
| F-19 メッセージ検索 | R（投稿者の名前） | R | R | R（削除済みを除く） |
| F-20 公開チャンネル一覧API | | R（公開のみ） | | |
| F-21 メッセージ一覧API | R（表示名だけ） | R（公開のみ） | | R（削除済みを除く） |
| F-22 初期データ投入 | C | C | C（公開の作成者の行と、プライベートのメンバーを含む） | C（返信・編集済み・削除済みを含む） |

F-15 は行を消さず `deleted_at` を入れるため、D ではなく U と書いています。
