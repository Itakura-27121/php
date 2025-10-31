<?php
/**
 * グローバル定数・グローバル関数の定義ファイル
 *
 * 履歴コメント
 * ・number_format_trim_zero()を修正。小数点以下0桁にすると整数部末尾0が消えるバグの対応。（Rev 24.6.13）
 *
 * @version  Rev 17.7.20  No.17_034 PHP共通処理 新規作成 by 吉村
 * @version  Rev 24.6.13  V2A9-98 食の安心情報サービス　リニューアル（s-1162） by 川村
 * @version  Rev 25.2.12  V2A9-1158 勤怠シフトアプリの申請機能強化_フェーズ２（s-1176）
 * @version  Rev 25.10.30 V2A9-1262 勤怠シフトアプリのAndroid16対応および16KBページサイズ対応 (s-1443) by 川村
 */

//グローバル定数設定
/**
 * 標準のアップロードファイルサイズ最大値（単位：MB）
 */
const UPLOAD_FILE_SIZE_MAX_MB = 15;
/**
 * holidays-aspit.jsのリビジョン
 */
const HOLIDAYS_ASPIT_JS_REVISION = '21.7.14';
/**
 * Aspitモバイルアプリの許容最低バージョン
 * （このバージョン未満ならばアプリ更新を促す）
 */
const ASPIT_APP_ALLOWABLE_VERSION = '1.0.14';

//グローバル関数設定
if (!function_exists('lfToBr')) {
    /**
     * 文字列「\n」を文字列「<br>」に変換する。
     *
     * @param string|null $value 変換元文字列。
     * @return string 変換後文字列。
     */
    function lfToBr(?string $value): string
    {
        if (is_null($value)) {
            return '';
        }
        return str_replace("\n", '<br>', $value);
    }
}
if (!function_exists('strContains')) {
    /**
     * 文字列に特定の文字列が含まれているか否かを返す。
     *
     * http://php.net/manual/ja/function.strstr.php および、
     * http://php.net/manual/ja/function.strpos.php を参照。
     *
     * @param string $target 判定される文字列。
     * @param string $value  探したい文字列。
     * @return bool target文字列に特定のvalue文字列が含まれているか否か。
     */
    function strContains(string $target, string $value): bool
    {
        return (strpos($target, $value) !== FALSE);
    }
}
if (!function_exists('number_format_trim_zero')) {
    /**
     * number_format()に追加で、小数部末尾の0を消す。
     *
     * 整数の場合小数点も消す。
     * 区切り文字は","、小数点は"."固定。
     *
     * @param mixed $number   フォーマットする数値。
     * @param int   $decimals 小数点以下の桁数。
     * @param bool  $separate カンマ区切りする場合true
     * @return string number をフォーマットした結果。
     */
    function number_format_trim_zero($number, int $decimals, bool $separate = FALSE): string
    {
        if ($decimals > 0) {
            return preg_replace("/\.?0+$/", "", number_format($number, $decimals, ".", ($separate ? "," : "")));
        } else {
            return number_format($number, $decimals, ".", ($separate ? "," : ""));
        }
    }
}
if (!function_exists('get_holidays_aspit_js')) {
    /**
     * リビジョン付きのholidays-aspit.jsの相対パス取得処理。
     *
     * @return string リビジョン付きのholidays-aspit.jsの相対パス。
     */
    function get_holidays_aspit_js_lib(): string
    {
        return 'lib/holidays-aspit.js?Rev=' . HOLIDAYS_ASPIT_JS_REVISION;
    }
}

