/* jshint unused: false */

/**
 * メッセージ定義JavaScriptファイル。
 *
 * @version 18.2.16.164431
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
var CODE_CONFIRM_DESELECT = 1010;
var CODE_PROCESSING = 1011;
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
var CODE_UNIMPLEMENTED_ERROR = 2998;
var CODE_UNEXPECTED_ERROR = 2999;
var CODE_FOOD_DISABLED_BY_USE_SOFT_MERIT = 4001;
var CODE_FOOD_HACCHU_DATE_OVER = 4002;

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
        message = "登録します。よろしいですか？";
        break;
    case 1005:
        message = "更新します。よろしいですか？";
        break;
    case 1006:
        message = "削除します。よろしいですか？";
        break;
    case 1007:
        message = "%1$sを終了します。よろしいですか？";
        break;
    case 1008:
        message = "検索条件をリセットします。よろしいですか？";
        break;
    case 1009:
        message = "入力内容が破棄されますが、よろしいですか？";
        break;
    case 1010:
        message = "選択を解除します。よろしいですか？";
        break;
    case 1011:
        message = "処理中です。";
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
        message = "%1$sの入力内容に誤りがあります。";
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
        message = "%1$sには%2$s以内で入力してください。";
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
        message = "%1$sの範囲指定に誤りがあります。";
        break;
    case 2032:
        message = "%1$sの設定に誤りがあります。";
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
    case 2998:
        message = "未実装です。";
        break;
    case 2999:
        message = "想定外のエラーが発生しました。";
        break;
    case 4001:
        message = "発注基本マスタでソフトメリットを使用する設定となっています。本画面は利用できません。";
        break;
    case 4002:
        message = "日付を跨いでの発注入力はできません。\n検索からやり直してください。";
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
