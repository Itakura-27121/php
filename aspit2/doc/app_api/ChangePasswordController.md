# Group パスワード変更処理用

パスワード変更画面で呼ばれる

## パスワード変更 [POST /change-password/change]

パスワード変更の送信処理。

+ Request (application/json)
    + Attributes
        + firstPassword: `password` (string, required) - パスワード
        + secondPassword: `password` (string, required) - パスワード（確認）

+ Response 200 (application/json)
    + Attributes
        + result: true (boolean) - 処理成否
        + message: ` ` (string) - 結果メッセージ
