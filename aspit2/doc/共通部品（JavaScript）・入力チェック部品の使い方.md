#入力チェック部品の使い方

判定や処理を行って、alertや、フォーカス移動など画面に反映する関数と、
判定や処理のみの関数が用意されるが、基本的に前者を使用する。

以下にシチュエーション別のコード例を示す。

## 文字列のチェック

ケース１）入力コード

    //入力CD：必須・1以上の数字4桁
    var $inputCode = $("#inputCode");
    if (!aspit.validateNotEmpty($inputCode, "入力コード")) {
        return false;
    }
    if (!aspit.validateNumericCode1($inputCode, "入力コード", 4)) {
        return false;
    }
    
    return true;


ケース２）入力名称（※CSVに使うのでカンマＮＧ）

    //入力名称：必須・カンマ不可・全角で50文字まで
    var $inputName = $("#inputName");
    if (!aspit.validateNotEmpty($inputName, "入力コード", {"removeComma":true})) {
        return false;
    }
    if (!aspit.validateMaxLength($inputName, "入力名称", 100)) {
        return false;
    }
    //OK
    return true;


ケース３）検索条件の食材コード

    //食材CD：食材コード13桁
    var $shokuzaiCode = $("#shokuzaiCode");
    if (!aspit.validateStringCode($shokuzaiCode, "食材コード", 13)) {
        return false;
    }
    //OK
    return true;


ケース４）ダウンロードファイル名

    //ダウンロードファイル名：ファイル名・全角で100文字まで
    var $dlFileName = $("#dlFileName");
    if (!aspit.validateFileName($dlFileName, "ダウンロードファイル名", 200)) {
        return false;
    }
    //OK
    return true;


## 数値文字列のチェック

ケース５）金額

    //金額：０以上の整数１３桁
    var $kingaku = $("#kingaku");
    if (!aspit.validateNumeric($kingaku, "金額", 13, 0, 0)) {
        return false;
    }
    //OK
    return true;

ケース６）倍率

    //倍率：必須・１以上の整数３桁小数２桁
    var $rate = $("#rate");
    if (!aspit.validateNotEmpty($rate, "倍率")) {
        return false;
    }
    if (!aspit.validateNumeric($rate, "倍率", 3, 2, 1)) {
        return false;
    }
    //OK
    return true;


##日付文字列

ケース７）誕生日

    //誕生日：未来日不可
    if (!aspit.validateDateByPrefix("birthday", "誕生日", false, true)) {
        return false;
    }
    //OK
    return true;

ケース８）開始日～終了日

    //期間（開始）～期間（終了）：必須
    if (!aspit.validateDateByPrefix("dateFrom", "期間（開始）", true)) {
        return false;
    }
    if (!aspit.validateDateByPrefix("dateTo", "期間（終了）", true)) {
        return false;
    }
    if (!aspit.validateCompareDateByPrefix("dateFrom", "dateTo", "期間")) {
        return false;
    }
    //OK
    return true;

##時刻文字列

ケース９）出勤時刻・退勤時刻

    //出勤時刻：切上げ
    var roundUnit_F = $("#roundUnit_F").val();
    var $workTime_F = $("#workTime_F");
    if (!aspit.validateTime($workTime_F, "出勤時刻", roundUnit_F, 0)) {
        return false;
    }
    //退勤時刻：切捨て
    var roundUnit_T = $("#roundUnit_T").val();
    var $workTime_T = $("#workTime_T");
    if (!aspit.validateTime($workTime_T, "退勤時刻", roundUnit_T, 1)) {
        return false;
    }
    //OK
    return true;

