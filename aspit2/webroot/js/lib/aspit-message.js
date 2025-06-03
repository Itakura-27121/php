/* jshint unused: false */

/**
 * メッセージ定義JavaScriptファイル。
 *
 * @version 25.6.3.181353
 */

var CODE_SUCCESSFUL = 0;
var CODE_INSERT_SUCCESSFUL = 1001;
var CODE_UPDATE_SUCCESSFUL = 1002;
var CODE_DELETE_SUCCESSFUL = 1003;
var CODE_CONFIRM_INSERT = 1004;
var CODE_CONFIRM_UPDATE = 1005;
var CODE_CONFIRM_DELETE = 1006;
var CODE_CONFIRM_EXIT = 1007;
var CODE_CONFIRM_RESET = 1008;
var CODE_CONFIRM_DISCARD_INPUT = 1009;
var CODE_CONFIRM_DISCARD_INPUT_SEARCH = 1010;
var CODE_CONFIRM_DISCARD_INPUT_EXIT = 1011;
var CODE_CONFIRM_DESELECT = 1012;
var CODE_PROCESSING = 1013;
var CODE_SAVE_SUCCESSFUL = 1014;
var CODE_CONFIRM_DISCARD_CONFIGULATION = 1015;
var CODE_DB_ERROR = 2001;
var CODE_SQL_TIMEOUT = 2002;
var CODE_SQL_DEADLOCK = 2003;
var CODE_SQL_DUPLICATE_KEY = 2004;
var CODE_NO_RECORD = 2005;
var CODE_INSERTED = 2006;
var CODE_UPDATED = 2007;
var CODE_DELETED = 2008;
var CODE_MASTER_IS_NOT_REGISTERED = 2009;
var CODE_VALIDATE_SELECTION_REQUIRED = 2010;
var CODE_VALIDATE_INPUT_REQUIRED = 2011;
var CODE_VALIDATE_ILLEGAL_COMMA = 2012;
var CODE_VALIDATE_ILLEGAL_BRACKET = 2013;
var CODE_VALIDATE_ILLEGAL_CHARACTER = 2014;
var CODE_VALIDATE_NOT_HANKAKU = 2015;
var CODE_VALIDATE_NOT_A_NUMBER = 2016;
var CODE_VALIDATE_NOT_A_FILE = 2017;
var CODE_VALIDATE_NOT_A_DATE = 2018;
var CODE_VALIDATE_NOT_A_TIME = 2019;
var CODE_VALIDATE_INVALID_FORMAT = 2020;
var CODE_VALIDATE_ILLEGAL_MINUS = 2021;
var CODE_VALIDATE_ILLEGAL_DECIMAL = 2022;
var CODE_VALIDATE_ILLEGAL_FUTURE = 2023;
var CODE_VALIDATE_OUT_OF_MAX_LINES = 2024;
var CODE_VALIDATE_OUT_OF_MAX_LENGTH = 2025;
var CODE_VALIDATE_OUT_OF_MAX_DIGIT = 2026;
var CODE_VALIDATE_OUT_OF_DEC_DIGIT = 2027;
var CODE_VALIDATE_OUT_OF_MAX_VALUE = 2028;
var CODE_VALIDATE_OUT_OF_MIN_VALUE = 2029;
var CODE_VALIDATE_OUT_OF_YEAR_RANGE = 2030;
var CODE_VALIDATE_REVERSE = 2031;
var CODE_VALIDATE_REVERSE_DATE = 2032;
var CODE_SOCKET_ERROR = 2033;
var CODE_DOWNLOAD_FAILED = 2034;
var CODE_PDF_FAILED = 2035;
var CODE_PREVIEW_FAILED = 2036;
var CODE_REPORT_SERVER_ERROR = 2037;
var CODE_COMMAND_ERROR = 2038;
var CODE_SEARCHED_RECORD_LIMIT_OVER = 2039;
var CODE_INVALID_ARGUMENT = 2040;
var CODE_INSERT_NO_RECORD = 2041;
var CODE_UPDATE_NO_RECORD = 2042;
var CODE_VALIDATE_ILLEGAL_PAST_DATE = 2043;
var CODE_NO_RECORD_OUTPUT_HISTORY = 2044;
var CODE_INPUT_DISABLED_TENPO_USER = 2045;
var CODE_INPUT_DISABLED_DATA_FIXED = 2046;
var CODE_INSERT_FAILED = 2047;
var CODE_UPDATE_FAILED = 2048;
var CODE_DELETE_FAILED = 2049;
var CODE_VALIDATE_RANGE_DATE = 2050;
var CODE_EXECUTE_TARGET_LIMIT_OVER = 2051;
var CODE_MEISAI_KINGAKU_LIMIT_OVER = 2052;
var CODE_AUTHENTICATION_ERROR = 2053;
var CODE_AUTHORIZATION_ERROR = 2054;
var CODE_TOO_MANY_REQUESTS = 2055;
var CODE_UNIMPLEMENTED_ERROR = 2998;
var CODE_UNEXPECTED_ERROR = 2999;
var CODE_FOOD_CONFIRM_CLEAR_TRAFFIC_COST = 3001;
var CODE_FOOD_NOTICE_TRAFFIC_COST_MODIFIED = 3002;
var CODE_FOOD_CONFIRM_LOAD_TRAFFIC_COST = 3003;
var CODE_FOOD_CONFIRM_CANCEL_DELETE_SHOKUZAI = 3004;
var CODE_FOOD_CANCEL_DELETE_SHOKUZAI = 3005;
var CODE_FOOD_DISABLED_BY_USE_SOFT_MERIT = 4001;
var CODE_FOOD_HACCHU_DATE_OVER = 4002;
var CODE_FOOD_INPUT_ONLY_PA = 4003;
var CODE_FOOD_DISABLED_SELF_OUEN = 4004;
var CODE_FOOD_VALIDATE_ILLEGAL_OUEN = 4005;
var CODE_FOOD_VALIDATE_OVERLAP_OUEN = 4006;
var CODE_FOOD_VALIDATE_OVERLAP_OUEN_WORK = 4007;
var CODE_FOOD_VALIDATE_INPUT_KINTAI_FIXED = 4008;
var CODE_FOOD_REDISPLAY_FAILED_GOTO_MENU = 4009;
var CODE_FOOD_REDISPLAY_FAILED_CLOSE = 4010;
var CODE_FOOD_NOT_ALLOWED_CHANGE_OWNER_OVER = 4011;
var CODE_FOOD_DISABLED_DATE_BEFORE_SHIME_DATE = 4012;
var CODE_FOOD_NO_COLUMN_REQUEST_HELP_DESK = 4013;
var CODE_FOOD_NO_HACCHU_BUNRUI_USE_SHIIRESAKI = 4014;
var CODE_FOOD_NOT_UPDATED_HACCHU_SHIME_TIME_OVER = 4015;
var CODE_FOOD_NOT_UPDATED_DATA_FIXED = 4016;
var CODE_FOOD_UPDATE_FAILED_HACCHU_DATA = 4017;
var CODE_FOOD_VALIDATE_OUT_OF_REFER_LIMIT = 4018;
var CODE_FOOD_REQUIRED_BUTTON_FOR_EDIT = 4019;
var CODE_FOOD_REQUIRED_SELECT_COLUMNS_FOR_FIXED = 4020;
var CODE_FOOD_FIXED_ITEM_CAN_NOT_RELEASE = 4021;
var CODE_FOOD_VALIDATE_SELECTION_REQUIRED_DELETE_SHOKUZAI = 4022;
var CODE_FOOD_DISABLED_TO_APPROVE_OUEN_UPDATED = 4023;
var CODE_FOOD_DISABLED_TO_APPROVE_NOT_SHAIN = 4024;
var CODE_FOOD_DISABLED_TO_APPROVE_CALCLATING = 4025;
var CODE_FOOD_VALIDATE_COMBINATION_OF_BUMON_AND_HACCHU_BUNRUI = 4026;
var CODE_APP_AUTHENTICATION_ERROR = 5001;
var CODE_APP_UNDER_MAINTENANCE = 5002;
var CODE_APP_INVALID_PASSWORD = 5003;
var CODE_APP_BIRTHDAY_UNKNOWN = 5004;
var CODE_APP_SERVER_ERROR = 5005;
var CODE_APP_FAILED_APPLY_KINTAI_FIXED = 5006;
var CODE_APP_FAILED_CANCEL_ALREADY_CONFIRMED = 5007;
var CODE_APP_FAILED_APPLY_SHIFT_LIMIT_OVER = 5008;

/**
 * メッセージの取得処理。
 *
 * @param code             メッセージのコード。
 * @param arguments[1以降] 置換用のパラメータ。
 * @return {string} 取得メッセージ。
 */
function getAspitMessage(code)
{
    var message = "";
    switch (code) {
    case 0:
        message = "処理が終了しました。";
        break;
    case 1001:
        message = "登録が終了しました。";
        break;
    case 1002:
        message = "更新が終了しました。";
        break;
    case 1003:
        message = "削除が終了しました。";
        break;
    case 1004:
        message = "登録してよろしいですか？";
        break;
    case 1005:
        message = "更新してよろしいですか？";
        break;
    case 1006:
        message = "削除してよろしいですか？";
        break;
    case 1007:
        message = "%1$sを終了してよろしいですか？";
        break;
    case 1008:
        message = "検索条件をリセットしてよろしいですか？";
        break;
    case 1009:
        message = "入力内容が破棄されますが、よろしいですか？";
        break;
    case 1010:
        message = "入力途中のデータが存在します。\n新たに検索実行するとそのデータがクリアされますがよろしいですか？";
        break;
    case 1011:
        message = "入力途中のデータが存在します。\n%1$sを終了してよろしいですか？";
        break;
    case 1012:
        message = "選択を解除してよろしいですか？";
        break;
    case 1013:
        message = "処理中です。";
        break;
    case 1014:
        message = "保存が終了しました。";
        break;
    case 1015:
        message = "設定が全て解除されますがよろしいですか？";
        break;
    case 2001:
        message = "データの取得に失敗しました。\n再度実行してください。\n問題が解決しない場合は、お手数ですがアスピットまでお問い合わせください。";
        break;
    case 2002:
        message = "現在アクセスが集中しているか、処理に時間がかかっている可能性があります。\n大変申し訳ありませんが、 しばらく時間をあけてから再度実行してください。\n※検索条件がある場合は項目を絞り込んでから再度実行してください。";
        break;
    case 2003:
        message = "現在アクセスが集中しているか、処理に時間がかかっている可能性があります。\n大変申し訳ありませんが、 しばらく時間をあけてから再度実行してください。\n※検索条件がある場合は項目を絞り込んでから再度実行してください。";
        break;
    case 2004:
        message = "データの取得に失敗しました。\n再度実行してください。\n問題が解決しない場合は、お手数ですがアスピットまでお問い合わせください。";
        break;
    case 2005:
        message = "検索データはありませんでした。";
        break;
    case 2006:
        message = "%1$sコード「%2$s」は登録済みです。";
        break;
    case 2007:
        message = "他ユーザからの更新があったため更新できませんでした。\n検索処理から再度行ってください。";
        break;
    case 2008:
        message = "%1$sコード「%2$s」は、他のユーザによりデータが削除されています。";
        break;
    case 2009:
        message = "%1$sマスタが登録されていません。";
        break;
    case 2010:
        message = "%1$sを選択してください。";
        break;
    case 2011:
        message = "%1$sを入力してください。";
        break;
    case 2012:
        message = "%1$sに半角カンマは使用できません。";
        break;
    case 2013:
        message = "%1$sに中括弧は使用できません。";
        break;
    case 2014:
        message = "%1$sに不正な文字が使用されています。";
        break;
    case 2015:
        message = "%1$sには半角で入力してください。\n※全角英数字、全角スペースとなっていないかご確認ください。";
        break;
    case 2016:
        message = "%1$sに正しい数値を入力してください。";
        break;
    case 2017:
        message = "%1$sに指定されたファイル名は使用できません。別の名前を指定してください。";
        break;
    case 2018:
        message = "%1$sに正しい日付を入力してください。";
        break;
    case 2019:
        message = "%1$sに正しい時刻を入力してください。";
        break;
    case 2020:
        message = "%1$sの入力が不正です。もう一度確認して下さい。";
        break;
    case 2021:
        message = "%1$sにマイナスは入力できません。";
        break;
    case 2022:
        message = "%1$sに小数は入力できません。";
        break;
    case 2023:
        message = "%1$sに未来日は入力できません。";
        break;
    case 2024:
        message = "%1$sには%2$s行以内で入力してください。";
        break;
    case 2025:
        message = "%1$sには%2$s以内で入力してください";
        break;
    case 2026:
        message = "%1$sに規定以上の数値を入力しています。";
        break;
    case 2027:
        message = "%1$sの小数部分は%2$s桁以内です。";
        break;
    case 2028:
        message = "%1$sに%2$s以下の数値を入力してください。";
        break;
    case 2029:
        message = "%1$sに%2$s以上の数値を入力してください。";
        break;
    case 2030:
        message = "%1$sには%2$s年～%3$s年を入力してください。";
        break;
    case 2031:
        message = "%1$sの範囲指定が誤っています。";
        break;
    case 2032:
        message = "%1$sの日付の範囲指定が誤っています。";
        break;
    case 2033:
        message = "内部の通信処理でエラーが発生しました。\n再度実行してください。\n問題が解決しない場合は、お手数ですがアスピットまでお問い合わせください。";
        break;
    case 2034:
        message = "ファイルダウンロードに失敗しました。";
        break;
    case 2035:
        message = "帳票出力に失敗しました。";
        break;
    case 2036:
        message = "プレビューに失敗しました。";
        break;
    case 2037:
        message = "エラー: ReportServer() の実行に失敗しました。 レポートを作成できません。\n詳細は、サーバーのアプリケーションイベントログを確認してください。";
        break;
    case 2038:
        message = "内部のデータ処理でエラーが発生しました。\n再度実行してください。\n問題が解決しない場合は、お手数ですがアスピットまでお問い合わせください。";
        break;
    case 2039:
        message = "表示件数が、%1$s件を超えました。\n条件を絞って検索からやり直してください。";
        break;
    case 2040:
        message = "引数の値が不正です。値＝「%1$s」。";
        break;
    case 2041:
        message = "登録対象のデータがありませんでした。";
        break;
    case 2042:
        message = "更新対象のデータがありませんでした。";
        break;
    case 2043:
        message = "%1$sに過去日は入力できません。";
        break;
    case 2044:
        message = "出力履歴はありません。";
        break;
    case 2045:
        message = "店舗では入力できません。";
        break;
    case 2046:
        message = "%1$sは締済です。データは入力できません。";
        break;
    case 2047:
        message = "登録に失敗しました。";
        break;
    case 2048:
        message = "更新に失敗しました。";
        break;
    case 2049:
        message = "削除に失敗しました。";
        break;
    case 2050:
        message = "%1$sは%2$s以内で入力してください。";
        break;
    case 2051:
        message = "処理対象件数が、%1$s件を超えました。\n条件を絞って処理対象件数を減らしてからやり直してください。";
        break;
    case 2052:
        message = "明細金額の制限を越えています。";
        break;
    case 2053:
        message = "認証エラーです。";
        break;
    case 2054:
        message = "認可エラーです。";
        break;
    case 2055:
        message = "リクエストでレート制限を超過したため、一時的にリクエストを制限しています。";
        break;
    case 2998:
        message = "未実装です。";
        break;
    case 2999:
        message = "想定外のエラーが発生しました。";
        break;
    case 3001:
        message = "自店交通費をクリアしてもよろしいですか？";
        break;
    case 3002:
        message = "自店交通費が上限値を超えた為、入力値とは異なる交通費で更新されています。";
        break;
    case 3003:
        message = "自店交通費をマスタからセットしますか？";
        break;
    case 3004:
        message = "指定の食材の削除予定を解除します。\nよろしいですか？";
        break;
    case 3005:
        message = "食材の削除予定を解除しました。";
        break;
    case 4001:
        message = "発注基本マスタでソフトメリットを使用する設定となっています。本画面は利用できません。";
        break;
    case 4002:
        message = "日付を跨いでの発注入力はできません。\n検索からやり直してください。";
        break;
    case 4003:
        message = "従業員にPA選択時のみ入力できます。";
        break;
    case 4004:
        message = "所属店舗・所属部署への応援入力はできません。";
        break;
    case 4005:
        message = "正しい応援情報を入力してください。";
        break;
    case 4006:
        message = "応援時間が重複しています。";
        break;
    case 4007:
        message = "出勤時間「%1$s」 と退勤時間「%2$s」 の間で、他応援時間帯と重複しない時間を入力してください。";
        break;
    case 4008:
        message = "%1$sは勤怠締日「%2$s」以前のデータは入力できません。";
        break;
    case 4009:
        message = "再表示操作により画面の表示に必要なデータの取得に失敗しました。メニュー画面に移動します。";
        break;
    case 4010:
        message = "再表示操作により画面の表示に必要なデータの取得に失敗しました。画面を閉じます。";
        break;
    case 4011:
        message = "オーナー企業を跨った店舗の異動はできません。";
        break;
    case 4012:
        message = "%1$sは締日以前の日付には設定できません。";
        break;
    case 4013:
        message = "表示可能な項目が存在しません。\nヘルプデスクにご連絡ください。";
        break;
    case 4014:
        message = "仕入先で使用可能な発注分類が存在しない為、%1$sは行えません。";
        break;
    case 4015:
        message = "締時間を跨いで入力した以下条件の発注データは更新できませんでした。";
        break;
    case 4016:
        message = "以下条件のデータは一部の食材が既に締められていたため更新できませんでした。\n検索処理から再度行ってください。";
        break;
    case 4017:
        message = "以下条件の発注データの更新処理に失敗しました。\n検索処理から再度行ってください。";
        break;
    case 4018:
        message = "参照期間外です。";
        break;
    case 4019:
        message = "%1$sボタンを押した後、編集を行ってください。";
        break;
    case 4020:
        message = "食材情報を画面で一覧表示する際に、スクロールで固定する見出しの列を指定してください。\n指定可能な項目は最大で%1$sまでです。";
        break;
    case 4021:
        message = "固定項目として選択されている為、解除できません。";
        break;
    case 4022:
        message = "対象が選択されていません。\n検索結果より、削除予定を解除する食材を選択してください。\n（複数選択可）";
        break;
    case 4023:
        message = "勤怠申請以降に応援情報が更新されているため承認できません。\n必要な場合は、勤怠申請からやりなおしてください。";
        break;
    case 4024:
        message = "従業員が入社前、または退社後の実績のため承認できません。";
        break;
    case 4025:
        message = "人件費計算処理中のため承認できません。\nしばらく経ってから再度承認してください。";
        break;
    case 4026:
        message = "選択した部門で該当の発注分類は選択できません。\n発注条件設定からやり直してください。";
        break;
    case 5001:
        message = "認証エラーです。";
        break;
    case 5002:
        message = "メンテナンス中のため、ログオンできません。\nメンテナンスの終了までお待ちください。";
        break;
    case 5003:
        message = "企業コードまたは従業員コードまたはパスワードの入力内容が不正です。\nパスワードが不明の場合は、お手数ですが店舗までお問合せの上、パスワードの初期化を依頼してください。";
        break;
    case 5004:
        message = "生年月日が設定されていないためログオンできません。\n店舗に問い合わせてください。";
        break;
    case 5005:
        message = "サーバ処理エラーが発生しました。\nしばらく時間をあけてから再度実行してください。\n問題が解決しない場合は、お手数ですが店舗までお問い合わせください。";
        break;
    case 5006:
        message = "勤怠締済のため、申請できません。";
        break;
    case 5007:
        message = "この申請は既に承認、または却下されています。";
        break;
    case 5008:
        message = "%1$sのシフト申請は期限日「%2$s」を過ぎているため、申請できません。";
        break;
    }
    //パラメータ置換処理
    if (arguments.length > 1) {
        for (var idx = 1; idx < arguments.length; idx++) {
            message = message.replace("%" + idx + "$s", arguments[idx]);
        }
    }
    return message;
}
