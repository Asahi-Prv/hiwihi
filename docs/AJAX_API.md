# AJAX API リファレンス

`/ajax/*` はすべて JSON を返す POST 専用エンドポイントです。
HTML 断片を含むレスポンスがあるため、呼び出し側は文字列として DOM に挿入します（`.text()` ではなく `.html()`、ただし API 側でエスケープ済み）。

## 共通仕様

| 項目 | 内容 |
|---|---|
| メソッド | POST のみ（それ以外は 405） |
| 認証 | ログイン必須（未ログインは 401） |
| CSRF | ヘッダー `X-CSRF-Token` か POST の `_token` が必要（不一致は 419） |
| リクエスト | `application/x-www-form-urlencoded` または `multipart/form-data` |
| レスポンス | `application/json; charset=UTF-8`、`Cache-Control: no-store` |
| 拡張子 | なしを推奨（`/ajax/postTweet`）。`.php` 付きも有効 |

`js/common.js` が jQuery の `$.ajaxSetup` で CSRF と `X-Requested-With` を自動付与します。

### 成功レスポンス

```json
{
  "ok": true,
  "message": "ツイートしました。",
  "data": {}
}
```

### エラーレスポンス

```json
{
  "ok": false,
  "message": "ツイートは140文字以内で入力してください。",
  "errors": {
    "tweet": ["ツイートは140文字以内で入力してください。"]
  }
}
```

`message` はトースト表示に、`errors` は項目別表示に使います。`errors` はバリデーション 422 のときだけ含まれます。

### ステータスコード

| コード | 意味 |
|---|---|
| 200 | 成功 |
| 400 | 不正なリクエスト（アップロード検証など） |
| 401 | 未ログイン（フロントは `/login` へ遷移） |
| 403 | 所有者違い（編集・削除） |
| 404 | 対象ツイート / ユーザーなし |
| 405 | POST 以外 |
| 419 | CSRF 不一致・セッション切れ |
| 422 | 入力バリデーション / 画像制約 |
| 500 | サーバー内部エラー |

## エンドポイント一覧

| エンドポイント | 用途 | 主な入力 | 主な `data` |
|---|---|---|---|
| `/ajax/postTweet` | 投稿・リプライ | `tweet`, `reply_to` | `id`, `html` |
| `/ajax/editTweet` | 本文編集 | `id`, `text` | `id`, `text` |
| `/ajax/deleteTweet` | 論理削除 | `id` | `id` |
| `/ajax/toggleFavorite` | ふぁぼトグル | `id` | `id`, `active`, `count` |
| `/ajax/toggleRetweet` | RT トグル | `id` | `id`, `active`, `count` |
| `/ajax/follow` | フォロートグル | `user_id` | `user_id`, `active`, `followers`, `following` |
| `/ajax/showMoreTweet` | 追加読み込み | `limit`, `offset`, `user_id`, `filter` | `html`, `hasMore`, `count`, `nextOffset` |
| `/ajax/profileEdit` | 名前・bio 更新 | `userName`, `userBio` | `name`, `bio` |
| `/ajax/uploadImg` | アイコン更新 | `img`（multipart） | `url`, `filename` |

## 各エンドポイントの詳細

### POST `/ajax/postTweet`

| フィールド | 型 | 必須 | 説明 |
|---|---|---|---|
| `tweet` | string | ○ | 本文。1〜140 文字 |
| `reply_to` | int | - | 返信先ツイート ID。0 / 省略で通常投稿 |

返り値の `html` は `renderTweet()` の HTML です。`reply_to` 指定時は `reply` コンテキストで返ります。

### POST `/ajax/editTweet`

| フィールド | 型 | 必須 | 説明 |
|---|---|---|---|
| `id` | int | ○ | 自分のツイート ID |
| `text` | string | ○ | 新しい本文 |

他人のツイートは 403、存在しない ID は 404。

### POST `/ajax/deleteTweet`

| フィールド | 型 | 必須 | 説明 |
|---|---|---|---|
| `id` | int | ○ | 自分のツイート ID |

`delete_flag=1` にする論理削除です。返信・ふぁぼ・RT 行は物理削除しません。

### POST `/ajax/toggleFavorite` / `/ajax/toggleRetweet`

| フィールド | 型 | 必須 | 説明 |
|---|---|---|---|
| `id` | int | ○ | 対象ツイート ID |

すでに登録済みなら解除、未登録なら登録します。`active` が操作後の状態です。
同時リクエストで重複 INSERT になっても、UNIQUE キー例外を握りつぶして現在値を返します。

### POST `/ajax/follow`

| フィールド | 型 | 必須 | 説明 |
|---|---|---|---|
| `user_id` | int | ○ | フォロー相手の内部 ID |

自分自身は 422。存在しないユーザーは 404。`followers` / `following` は更新後の件数です。

### POST `/ajax/showMoreTweet`

| フィールド | 型 | 既定 | 説明 |
|---|---|---|---|
| `limit` | int | 10 | 1〜50 に丸め |
| `offset` | int | 0 | 0 以上 |
| `user_id` | int | 0 | 0 超ならプロフィールタイムライン |
| `filter` | string | `all` | `following` のときフォロー中限定 |

`user_id` 指定時は `filter` を無視します。`hasMore` が `false` になったらボタンを消してください。

### POST `/ajax/profileEdit`

| フィールド | 型 | 必須 | 説明 |
|---|---|---|---|
| `userName` | string | ○ | 1〜50 文字 |
| `userBio` | string | - | 0〜160 文字 |

成功後に `Auth::refresh()` でセッション内キャッシュを無効化します。

### POST `/ajax/uploadImg`

`multipart/form-data` で `img` を送ります。

| 制約 | 値 |
|---|---|
| サイズ | 5MB 以下 |
| MIME | `image/jpeg` / `image/png` / `image/gif` / `image/webp` |
| 解像度 | 8,000 x 8,000 以下、総画素 4,000 万以下 |
| 保存名 | `random_bytes(16)` の hex + 正規拡張子 |

成功時は古いアイコン（ランダム名のみ）を削除します。`url` は `uploads/<filename>` の相対 URL です。

## 呼び出し例

```js
$.post('ajax/postTweet', { tweet: 'ﾋｳｨｯﾋﾋｰ' })
  .done(function (res) {
    if (res.ok) {
      $('.tweetList').prepend(res.data.html);
      showToast(res.message, 'success');
    }
  });
```

`js/common.js` の `ajaxError` が 401 なら `/login` へ、それ以外は `message` をトースト表示します。個別のエラーハンドリングが必要な場合だけ `.fail()` を追加してください。
