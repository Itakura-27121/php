# Group 開始処理＆ログオン処理用

この２つのAPIはアクセストークンを必要としない

## バージョン検証 [POST /app/version]

バージョン検証を要求する。APPのバージョンでのAPI使用可否を返却

+ Request (application/json)
    + Attributes
        + version: `1.0.0` (string, required) - アプリバージョン

+ Response 200 (application/json)
    + Attributes
        + result: true (boolean) - 処理成否
        + message: ` ` (string) - 結果メッセージ

+ Response 403 (application/json)
    + Attributes
        + result: false (boolean) - 処理成否
        + message: `新しいバージョンがあります\nストアからアップデートを行ってください` (string) - メッセージ

### メモ

- アプリバージョン >= Aspitモバイルアプリの許容最低バージョン の場合：200・処理ＯＫ
- アプリバージョン < Aspitモバイルアプリの許容最低バージョン の場合：403・処理ＮＧ＆アップデートへ誘導
- メンテナンス中の場合：503・処理ＮＧ＆メンテナンス中を返却（どう実装？）

## ログオン要求 [POST /app/logon]

ログオンを要求する。成功時にアクセストークンを返却

+ Request (application/json)
    + Attributes
        + kigyoCode: 12345678 (number, required) - 企業コード
        + employeeCode: 12345678 (number, required) - 従業員コード
        + password: `password` (string, required) - パスワード
        + fcmToken: `fQinELaCQeKvCcMyFRXU0V:APA91bElg2Sgi5F5lzlAYhmq64XXXvNdc2C_Iv7Zaq4METs9sfjB94U17PFCHocObI-EOOPBdjQW1LEmFE_Kc7pTQRVRxdKFrgDnyvmDscKeQVWWqiEgSG0M35zYLVpR38y4dEEVV-4s` (string, required) - FCMトークン

+ Response 200 (application/json)
    + Attributes
        + result: true (boolean) - 処理成否
        + message: ` ` (string) - 結果メッセージ
        + requirePassword: false (boolean) - パスワード変更要否
        + token: `[abcdefghijklmnopqrstuvwxyz1234567890!"#$%&()=~|`{+*}<>?_,.]` (string) - アクセストークン(平文)

### メモ

- 正しい企業コード・従業員コード・パスワードの場合：200・処理ＯＫ
- 正しい企業コード・従業員コードと生年月日の場合：200・処理ＯＫ＆パスワード変更必要
- いずれかが正しくない場合：200・処理ＮＧ
