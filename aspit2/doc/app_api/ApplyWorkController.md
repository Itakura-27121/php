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
        + minuteIntervalWorkF:  10 (number) - 出勤時間まるめ分
        + minuteIntervalWorkT:  30 (number) - 退勤時間まるめ分
        + minuteIntervalRest:  15 (number) - 休憩時間まるめ分
        + workTypeWorkList (array[object], fixed-type) - 種別が出勤の勤務区分リスト
            + (object)
                + workTypeCode: 0 (number) - 勤務区分
                + workTypeName: `通常` (string) - 勤務区分名称
                + workTypeAbbr: `通常` (string) - 勤務区分略称
        + workTypeHolidayList (array[object], fixed-type) - 種別が休暇の勤務区分リスト
            + (object)
                + workTypeCode: 4 (number) - 勤務区分
                + workTypeName: `代替休暇・無断欠勤` (string) - 勤務区分名称
                + workTypeAbbr: `代・無` (string) - 勤務区分略称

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
                + editable: true (boolean) - 編集可否（勤怠締済の場合false）
                + applyStatus: 0 (number) - 申請ステータス（0:未申請、1:申請済）
                + approvalStatus: 0 (number) - 承認ステータス（0:未承認、1:承認、2:却下）
                + workState: 0 (number) - 勤務状況（0:出勤、1:休暇）
                + workTypeCode: 0 (number) - 勤務区分
                + workTypeName: `通常` (number) - 勤務区分名称
                + workTypeAbbr: `通常` (number) - 勤務区分略称
                + workTimeF: `10:00` (string) - 出勤時刻
                + workTimeT: `18:00` (string) - 退勤時刻
                + rest1TimeF: `12:00` (string) - 休憩1開始時刻
                + rest1TimeT: `13:00` (string) - 休憩1終了時刻
                + rest2TimeF: ` ` (string) - 休憩2開始時刻
                + rest2TimeT: ` ` (string) - 休憩2終了時刻
                + rest3TimeF: ` ` (string) - 休憩3開始時刻
                + rest3TimeT: ` ` (string) - 休憩3終了時刻
                + reason: `理由参肆伍陸質捌玖拾壱弐参肆伍` (string) - 理由
                + rejectReason: `理由参肆伍陸質捌玖拾壱弐参肆伍` (string) - 却下理由
                + ouen (array[object], fixed-type) - 応援申請データのリスト
                    + (object)
                        + tenpoCode: 1234 (number) - 応援先店舗CD
                        + tenpoName: `店舗名称伍陸質捌玖拾壱弐参肆伍` (string) - 応援先店舗名称
                        + bushoCode: 1234 (number) - 応援先部署CD
                        + bushoName: `部署名称伍陸質捌玖拾壱弐参肆伍` (string) - 応援先部署名称
                        + ouenTimeF: `15:00` (string) - 応援開始時刻
                        + ouenTimeT: `18:00` (string) - 応援終了時刻
                        + sourceOuenTimeF: `15:00` (string) - 実績応援開始時刻

### メモ

- 勤怠申請一覧画面で使用。
- 未来日と一定以上過去の日付のデータは取得不可。
- 週の開始日は日曜日固定。



## 応援先リスト取得 [GET /apply-work/ouen-saki-list]

勤怠申請入力画面で使用する応援先店舗と部署のリストを取得する。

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

- 勤怠申請入力画面の初期処理で使用。



## 勤怠申請 [POST /apply-work/apply]

勤怠申請の送信処理。

+ Request (application/json)
    + Headers
        + Authorization: Bearer access_token - アクセストークン
    + Attributes
        + targetDate: `2021/08/17` (number) - 対象日付
        + workState: 0 (string) - 勤務状況（0:出勤、1:休暇）
        + workTypeCode: 0 (string) - 勤務区分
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
                + sourceOuenTimeF: `15:00` (string) - 実績応援開始時刻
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
        + data (object) - 取消後データ
          + targetDate: `2021/08/17` (number) - 対象日付
          + editable: true (boolean) - 編集可否（勤怠締済の場合false）
          + applyStatus: 0 (number) - 申請ステータス（0:未申請、1:申請済）
          + approvalStatus: 0 (number) - 承認ステータス（0:未承認、1:承認、2:却下）
          + workState: 0 (number) - 勤務状況（0:出勤、1:休暇）
          + workTypeCode: 0 (number) - 勤務区分
          + workTypeName: `通常` (number) - 勤務区分名称
          + workTypeAbbr: `通常` (number) - 勤務区分略称
          + workTimeF: `10:00` (string) - 出勤時刻
          + workTimeT: `18:00` (string) - 退勤時刻
          + rest1TimeF: `12:00` (string) - 休憩1開始時刻
          + rest1TimeT: `13:00` (string) - 休憩1終了時刻
          + rest2TimeF: ` ` (string) - 休憩2開始時刻
          + rest2TimeT: ` ` (string) - 休憩2終了時刻
          + rest3TimeF: ` ` (string) - 休憩3開始時刻
          + rest3TimeT: ` ` (string) - 休憩3終了時刻
          + reason: `理由参肆伍陸質捌玖拾壱弐参肆伍` (string) - 理由
          + rejectReason: `理由参肆伍陸質捌玖拾壱弐参肆伍` (string) - 却下理由
          + ouen (array[object], fixed-type) - 応援申請データのリスト
            + (object)
              + tenpoCode: 1234 (number) - 応援先店舗CD
              + tenpoName: `店舗名称伍陸質捌玖拾壱弐参肆伍` (string) - 応援先店舗名称
              + bushoCode: 1234 (number) - 応援先部署CD
              + bushoName: `部署名称伍陸質捌玖拾壱弐参肆伍` (string) - 応援先部署名称
              + ouenTimeF: `15:00` (string) - 応援開始時刻
              + ouenTimeT: `18:00` (string) - 応援終了時刻
              + sourceOuenTimeF: `15:00` (string) - 実績応援開始時刻

### メモ

- 勤怠申請入力画面で使用。
