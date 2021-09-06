# Group 勤務予定・実績確認画面関連

勤務予定・実績確認画面で呼ばれるＡＰＩ群



## シフト・実績データリスト取得 [GET /work-info]

当月の勤務予定・実績データのリストを取得する。

+ Request (application/json)
    + Headers
      Authorization: Bearer access_token - アクセストークン

+ Response 200 (application/json)
    + Attributes
        + result: true (boolean) - 処理成否
        + message:  ` ` (string) - 結果メッセージ
        + employeeName:  `テスト１` (string) - 従業員名
        + targetMonth:  `2019年10月度` (string) - 対象期間
        + workDay:  `15日` (string) - 勤務日数
        + workHour:  `105時間` (string) - 勤務時間
        + actualSalary:  `104,000円` (string) - 概算給与（実績のみ）
        + plannedSalary:  `105,000円` (string) - 概算給与（予定含む）
        + workDataList (array[object], fixed-type) - シフト・休暇申請データのリスト
          + (object)
              + targetDate: `10/1` (string) - 対象日付
              + workType: `通常` (string) - 勤務区分
              + anotherTenpoFlg: true (boolean) - 他店舗フラグ
              + changeShiftFlg: false (boolean) - 変更フラグ
              + shiftTenpoTime (object) - シフト勤務先店舗・時間
                  + tenpo: `勤務先店舗名称` (string) - 店舗名称
                  + time: `10:00～18:00` (string) - 開始終了時間
              + shiftOuenTenpoTime (array[object], fixed-type) - シフト応援先店舗・時間
                  + (object)
                      + tenpo: `応援先店舗名称` (string) - 店舗名称
                      + time: `13:00～14:00` (string) - 開始終了時間
              + shiftBreak (array) - シフト予定休憩時間
                  + `12:00～13:00`
                  + `14:00～15:00`
              + shiftHour: `7.25時間` (string) - シフト予定時間合計
              + shiftSalary: `7,250円` (string) - シフト予定概算給与
              + workTenpoTime (object) - 勤務実績勤務先店舗・時間
                  + tenpo: `勤務先店舗名称` (string) - 店舗名称
                  + time: `10:00～18:00` (string) - 開始終了時間
              + workOuenTenpoTime (array[object], fixed-type) - 勤務実績応援先店舗・時間
                  + (object)
                      + tenpo: `応援先店舗名称` (string) - 店舗名称
                      + time: `13:00～14:00` (string) - 開始終了時間
              + workBreak (array) - 勤務実績予定休憩時間
                  + `12:00～13:00`
                  + `14:00～15:00`
              + workHour: `7.25時間` (string) - 勤務実績時間合計
              + workSalary: `7,250円` (string) - 勤務実績概算給与

### メモ

- 勤務予定・実績確認画面で使用。
- 概算給与を非表示にする場合、''（空文字）にする。
- 他店舗フラグは、シフトが他店舗の場合にtrue。他はfalse。
- 変更フラグは、申請内容とシフトの内容に差異がある場合、または申請していない日にシフトが組まれた場合にtrue。他はfalse。
- 応援や休憩はデータ件数分のリスト。
