# Group 勤怠申請画面関連

勤怠申請一覧画面や勤怠申請入力画面で呼ばれるＡＰＩ群



## マスタデータ群取得 [GET /apply-work/masters]

勤怠申請画面で使用するマスタデータ群を取得する。

+ Request (application/json)
    + Headers
        + Authorization: Bearer access_token - アクセストークン

+ Response 200 (application/json)
    + Attributes
        + result: true (boolean) - 処理成否
        + message:  ` ` (string) - 結果メッセージ
        + tenpoList (array[object], fixed-type) - 応援先店舗のリスト
            + (object)
                + tenpoCode: 1234 (number) - 店舗CD
                + tenpoName: `店舗名称伍陸質捌玖拾壱弐参肆伍` (string) - 店舗名称
        + bushoList (array[object], fixed-type) - 応援先部署のリスト
            + (object)
                + tenpoCode: 1234 (number) - 店舗CD
                + bushoCode: 1234 (number) - 部署CD
                + bushoName: `部署名称伍陸質捌玖拾壱弐参肆伍` (string) - 部署名称

### メモ

- 勤怠申請一覧画面で使用。



## 勤怠申請データリスト取得 [GET /apply-work/list?baseDate={baseDate}]

基準日を含む過去５週間分の勤怠申請データのリストを取得する。

+ Parameters
    + baseDate: `2021/08/17` (string, optional) - 基準日（デフォルトはシステム日付）

+ Request (application/json)
    + Headers
        + Authorization: Bearer access_token - アクセストークン

+ Response 200 (application/json)
    + Attributes
        + result: true (boolean) - 処理成否
        + message:  ` ` (string) - 結果メッセージ
        + list (array[object], fixed-type) - 勤怠申請データのリスト
            + (object)
                + targetDate: `2021/08/17` (number) - 対象日付
                + applyStatus: 0 (number) - 申請ステータス
                + workTypeCode: 0 (number) - 出勤区分
                + workTypeName: `出勤` (number) - 出勤区分名称
                + tenpoCode: 1234 (number) - 店舗CD
                + tenpoName: `店舗名称伍陸質捌玖拾壱弐参肆伍` (string) - 店舗名称
                + bushoCode: 1234 (number) - 部署CD
                + bushoName: `部署名称伍陸質捌玖拾壱弐参肆伍` (string) - 部署名称
                + workTimeF: `10:00` (string) - 出勤時刻
                + workTimeT: `18:00` (string) - 退勤時刻
                + rest1TimeF: `12:00` (string) - 休憩1開始時刻
                + rest1TimeT: `13:00` (string) - 休憩1終了時刻
                + rest2TimeF: ` ` (string) - 休憩2開始時刻
                + rest2TimeT: ` ` (string) - 休憩2終了時刻
                + rest3TimeF: ` ` (string) - 休憩3開始時刻
                + rest3TimeT: ` ` (string) - 休憩3終了時刻
                + reason: `理由参肆伍陸質捌玖拾壱弐参肆伍` (string) - 理由
                + ouen (array[object], fixed-type) - 応援申請データのリスト
                    + (object)
                        + tenpoCode: 1234 (number) - 応援先店舗CD
                        + tenpoName: `店舗名称伍陸質捌玖拾壱弐参肆伍` (string) - 応援先店舗名称
                        + bushoCode: 1234 (number) - 応援先部署CD
                        + bushoName: `部署名称伍陸質捌玖拾壱弐参肆伍` (string) - 応援先部署名称
                        + ouenTimeF: `15:00` (string) - 応援開始時刻
                        + ouenTimeT: `18:00` (string) - 応援終了時刻

### メモ

- 勤怠申請一覧画面で使用。
- 未来日と一定以上過去の日付のデータは取得不可。
- 週の開始日は日曜日固定。



## 勤怠申請 [POST /apply-work/apply]

勤怠申請の送信処理。

+ Request (application/json)
    + Headers
        + Authorization: Bearer access_token - アクセストークン
    + Attributes
        + targetDate: `2021/08/17` (number) - 対象日付
        + workTimeF: `10:00` (string) - 出勤時刻
        + workTimeT: `18:00` (string) - 退勤時刻
        + rest1TimeF: `12:00` (string) - 休憩1開始時刻
        + rest1TimeT: `13:00` (string) - 休憩1終了時刻
        + rest2TimeF: ` ` (string) - 休憩2開始時刻
        + rest2TimeT: ` ` (string) - 休憩2終了時刻
        + rest3TimeF: ` ` (string) - 休憩3開始時刻
        + rest3TimeT: ` ` (string) - 休憩3終了時刻
        + reason: `理由参肆伍陸質捌玖拾壱弐参肆伍` (string) - 理由
        + ouen (array[object], fixed-type) - 応援申請データのリスト
            + (object)
                + tenpoCode: 1234 (number) - 応援先店舗CD
                + bushoCode: 1234 (number) - 応援先部署CD
                + ouenTimeF: `15:00` (string) - 応援開始時刻
                + ouenTimeT: `18:00` (string) - 応援終了時刻

+ Response 200 (application/json)
    + Attributes
        + result: true (boolean) - 処理成否
        + message: ` ` (string) - 結果メッセージ

### メモ

- 勤怠申請入力画面で使用。



## 勤怠申請取消 [POST /apply-work/cancel]

勤怠申請取消の送信処理。

+ Request (application/json)
    + Headers
        + Authorization: Bearer access_token - アクセストークン
    + Attributes
        + targetDate: `2021/08/17` (number) - 対象日付

+ Response 200 (application/json)
    + Attributes
        + result: true (boolean) - 処理成否
        + message: ` ` (string) - 結果メッセージ

### メモ

- 勤怠申請入力画面で使用。
