# Group ユーザ情報取得用

開始処理とＴＯＰ画面で呼ばれる

## アクセスユーザデータ取得 [GET /my-info]

アプリでアクセスユーザに必要な情報を取得する

+ Request (application/json)
    + Headers
        + Authorization: Bearer access_token - アクセストークン

+ Response 200 (application/json)
    + Attributes
        + result: true (boolean) - 処理成否
        + message:  ` ` (string) - 結果メッセージ
        + kigyoName: `企業名称伍陸質捌玖拾壱弐参肆伍` (string) - 企業名称
        + tenpoName: `店舗名称伍陸質捌玖拾壱弐参肆伍` (string) - 店舗名称
        + employeeName: `従業員名称陸質捌玖拾壱弐参肆伍` (string) - 従業員名称
        + enableApplyWork: true (boolean) - 勤怠申請使用要否
        + enableApplyShift: true (boolean) - シフト申請使用可否
        + enableApplyRest: true (boolean) - 休暇申請使用可否
        + shiftLimitMessage: `5月度シフト申請締め切り：2021/04/20` - シフト申請締め切りメッセージ
        + applyWorkSubTitle: `打刻忘れが2件あります` - 勤怠申請サブタイトル
        + applyShiftSubTitle: `5月度のシフト申請をしてください` - シフト申請サブタイトル
        + workSubTitle: `次回は4/12(火)の11時よりA店で勤務予定です` - 勤務予定サブタイトル
        + beforeMonthRange: `前月度（2021/03/01～2021/03/31）` - 前月度期間
        + beforeMonthDetails (array) - 前月度詳細
            + `勤務日数：16日`
            + `勤務時間：105時間`
            + `概算給与：126,000円`
        + currentMonthRange: `当月度（2021/04/01～2021/04/30）` - 当月度期間
        + currentMonthDetails (array) -当月度詳細
            + `勤務日数：8日`
            + `勤務時間：52.5時間`
            + `概算給与：63,000円`

### メモ

- 主にTOP画面で必要な情報を片っ端から返却する


## ログオン確認用 [GET /my-info/check]

開始処理でのログオン確認用

+ Request (application/json)
    + Headers
        + Authorization: Bearer access_token - アクセストークン

+ Response 200 (application/json)
    + Attributes
        + result: true (boolean) - 処理成否
        + message:  ` ` (string) - 結果メッセージ

### メモ

- アクセストークンの認証が通るかどうかの確認のみ


## Fcmトークン更新 [POST /my-info/fcm-token]

新しいFCMトークンの取得時に呼び出される

+ Request (application/json)
    + Headers
        + Authorization: Bearer access_token - アクセストークン
    + Attributes
        + fcmToken: `fQinELaCQeKvCcMyFRXU0V:APA91bElg2Sgi5F5lzlAYhmq64XXXvNdc2C_Iv7Zaq4METs9sfjB94U17PFCHocObI-EOOPBdjQW1LEmFE_Kc7pTQRVRxdKFrgDnyvmDscKeQVWWqiEgSG0M35zYLVpR38y4dEEVV-4s` (string, required) - FCMトークン

+ Response 200 (application/json)
    + Attributes
        + result: true (boolean) - 処理成否
        + message:  ` ` (string) - 結果メッセージ


## ログオフ要求 [POST /my-info/logoff]

ログオフ要求時に呼び出される

+ Request (application/json)
    + Headers
        + Authorization: Bearer access_token - アクセストークン

+ Response 200 (application/json)
    + Attributes
        + result: true (boolean) - 処理成否
        + message:  ` ` (string) - 結果メッセージ

### メモ

- サーバに登録したアクセストークンを削除
- 結果としてFCMトークンも削除するため、PUSH通知が飛ばなくなる
