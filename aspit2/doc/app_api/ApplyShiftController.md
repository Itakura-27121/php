# Group シフト・休暇申請画面関連

シフト・休暇申請一覧画面やシフト・休暇申請入力画面で呼ばれるＡＰＩ群



## マスタデータ群取得 [GET /apply-shift/masters]

シフト・休暇申請画面で使用するマスタデータ群を取得する。

+ Request (application/json)
    + Headers
        + Authorization: Bearer access_token - アクセストークン

+ Response 200 (application/json)
    + Attributes
        + result: true (boolean) - 処理成否
        + message:  ` ` (string) - 結果メッセージ
        + enableApplyShift: true (boolean) - シフト申請使用可否
        + enableApplyRest: true (boolean) - 休暇申請使用可否
        + shiftStartTime: `04:00` (string) - シフト開始時間
        + workTypeWorkList (array[object], fixed-type) - 勤務区分（出勤）のリスト
            + (object)
                + workTypeCode: 0 (number) - 勤務区分
                + workTypeName: `通常` (string) - 勤務区分名称
                + workTypeAbbr: `通常` (string) - 勤務区分略称
        + workTypeHolidayList (array[object], fixed-type) - 勤務区分（休暇）のリスト
            + (object)
                + workTypeCode: 2 (number) - 勤務区分
                + workTypeName: `公休` (string) - 勤務区分名称
                + workTypeAbbr: `公休` (string) - 勤務区分略称
        + shiftPatternList (array[object], fixed-type) - シフトパターンのリスト
            + (object)
                + patternName: `公休` (string) - 勤務区分名称
                + workTimeF: `10:00` (string) - 出勤時刻
                + workTimeT: `18:00` (string) - 退勤時刻
                + rest1TimeF: `12:00` (string) - 休憩1開始時刻
                + rest1TimeT: `13:00` (string) - 休憩1終了時刻
                + rest2TimeF: ` ` (string) - 休憩2開始時刻
                + rest2TimeT: ` ` (string) - 休憩2終了時刻
                + rest3TimeF: ` ` (string) - 休憩3開始時刻
                + rest3TimeT: ` ` (string) - 休憩3終了時刻

### メモ

- シフト・休暇申請一覧画面で使用。



## シフト・休暇申請データリスト取得 [GET /apply-shift/list?baseDate={baseDate}]

基準日を含む未来５週間分のシフト・休暇申請データのリストを取得する。

+ Parameters
    + baseDate: `2021/08/17` (string, optional) - 基準日（デフォルトはシステム日付）

+ Request (application/json)
    + Headers
        + Authorization: Bearer access_token - アクセストークン

+ Response 200 (application/json)
    + Attributes
        + result: true (boolean) - 処理成否
        + message:  ` ` (string) - 結果メッセージ
        + list (array[object], fixed-type) - シフト・休暇申請データのリスト
            + (object)
                + targetDate: `2021/08/17` (number) - 対象日付
                + editable: true (boolean) - 編集可否（シフト申請期限を過ぎた場合false）
                + shiftType: 0 (number) - シフト希望（0:おまかせ、1:出勤、2:休暇）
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

### メモ

- シフト・休暇申請一覧画面で使用。
- システム日以前と一定以上未来の日付のデータは取得不可。
- 週の開始日は日曜日固定。



## シフト・休暇申請 [POST /apply-shift/apply]

シフト・休暇申請の送信処理。

+ Request (application/json)
    + Headers
        + Authorization: Bearer access_token - アクセストークン
    + Attributes
        + targetDate: `2021/08/17` (number) - 対象日付
        + shiftType: 0 (number) - シフト希望（0:おまかせ、1:出勤、2:休暇）
        + workTypeCode: 0 (number) - 勤務区分
        + workTimeF: `10:00` (string) - 出勤時刻
        + workTimeT: `18:00` (string) - 退勤時刻
        + rest1TimeF: `12:00` (string) - 休憩1開始時刻
        + rest1TimeT: `13:00` (string) - 休憩1終了時刻
        + rest2TimeF: ` ` (string) - 休憩2開始時刻
        + rest2TimeT: ` ` (string) - 休憩2終了時刻
        + rest3TimeF: ` ` (string) - 休憩3開始時刻
        + rest3TimeT: ` ` (string) - 休憩3終了時刻
        + reason: `理由参肆伍陸質捌玖拾壱弐参肆伍` (string) - 理由

+ Response 200 (application/json)
    + Attributes
        + result: true (boolean) - 処理成否
        + message: ` ` (string) - 結果メッセージ

### メモ

- シフト・休暇申請入力画面で使用。
