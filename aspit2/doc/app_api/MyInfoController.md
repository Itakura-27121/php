# Group ユーザ情報取得用

開始処理とＴＯＰ画面で呼ばれる

## アクセスユーザデータ取得 [GET /my-info]

アプリでアクセスユーザに必要な情報を取得する


+ Response 200 (application/json)
    + Attributes
        + result: true (boolean) - 処理成否
        + message: `` (string) - 結果メッセージ
        + kigyoName: `` (string) - 企業名称
        + tenpoName: `` (string) - 店舗名称
        + employeeName: `` (string) - 従業員名称

### メモ

- 主にTOP画面で必要な情報を片っ端から返却する
