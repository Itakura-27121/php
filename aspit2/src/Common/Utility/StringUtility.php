<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Utility;

//インポート
use DateTime;

/**
 * 文字列操作関連のユーティリティクラス、というかコード例。
 *
 * @category Utility
 * @version  Rev 17.7.20  No.17_034 PHP共通処理 新規作成 by 吉村
 * @version  Rev 21.1.27  【保守対応】No.225 タイムレコーダーが起動しない by 松尾
 */
class StringUtility
{
    /** フォーマット用文字列（yyyy/MM/dd）。 */
    const DATE = 'Y/m/d';
    /** フォーマット用文字列（YYYY/MM/DD HH:MM:SS）。 */
    const DATE_TIME = 'Y/m/d H:i:s';
    /** フォーマット用文字列（yyyy年MM月dd日）。 */
    const DATE_JP = 'Y年m月d日';
    /** フォーマット用文字列（yyyy/MM/dd hh:mm:ss）。 */
    const DATE_TIME_JP = 'Y年m月d日 H時i分s秒';

    /** 曜日配列 */
    const DAY_OF_THE_WEEK_JP = array( "(日)", "(月)", "(火)", "(水)", "(木)", "(金)", "(土)" );
    /** フォーマット用文字列（HH:MM:SS）。 */
    const TIME_HMS = ' H:i:s';
    /** フォーマット用文字列（hh時mm分SS秒）。 */
    const TIME_HMS_JP = ' H時i分s秒';
    /** フォーマット用文字列（HH:MM）。 */
    const TIME_HM = ' H:i';
    /** フォーマット用文字列（hh時mm分）。 */
    const TIME_HM_JP = ' H時i分';

    /**
     * 入力されたDateTime入力日付を"YYYY/MM/DD"形式文字列で取得する
     *
     * @param DateTime $dateTime 入力日付
     * @return string
     */
    public static function formatDate(DateTime $dateTime): string
    {
        return $dateTime->format(self::DATE);
    }
    /**
     * 入力されたDateTime入力日付を"YYYY/MM/DD HH:MM:SS"形式文字列で取得する
     *
     * @param DateTime $dateTime 入力日付
     * @return string
     */
    public static function formatDateTime(DateTime $dateTime): string
    {
        return $dateTime->format(self::DATE_TIME);
    }

    /**
     * 入力された日付文字列を"YYYY年MM月DD日(W)"形式文字列で取得する
     *
     * @param string $dateTimeString 入力日付
     * @return string
     * @throws \Exception
     */
    public static function formatYMDWjp(string $dateTimeString): string
    {
        $dateTime = new DateTime($dateTimeString);
        return $dateTime->format(self::DATE_JP)
            .self::DAY_OF_THE_WEEK_JP[$dateTime->format('w')];
    }

    /**
     * 入力された日付文字列を"YYYY年MM月DD日(W) hh時mm分"形式文字列で取得する
     *
     * @param string $dateTimeString 入力日付
     * @return string
     * @throws \Exception
     */
    public static function formatYMDWHMjp(string $dateTimeString): string
    {
        $dateTime = new DateTime($dateTimeString);
        return $dateTime->format(self::DATE_JP)
            .self::DAY_OF_THE_WEEK_JP[$dateTime->format('w')]
            .$dateTime->format(self::TIME_HM_JP);
    }

    /**
     * 入力された日付文字列を"YYYY年MM月DD日(W) hh時mm分ss秒"形式文字列で取得する
     *
     * @param string $dateTimeString 入力日付
     * @return string
     * @throws \Exception
     */
    public static function formatYMDWHMSjp(string $dateTimeString): string
    {
        $dateTime = new DateTime($dateTimeString);
        return $dateTime->format(self::DATE_JP)
            .self::DAY_OF_THE_WEEK_JP[$dateTime->format('w')]
            .$dateTime->format(self::TIME_HMS_JP);
    }

    /**
     * XML用文字列を作成（ & < > をそれぞれ ＆ ＜ ＞ に変換する）
     * \aspit\food\common_t\localapp\common_vbs.asp の cfMakeStringForXml() を移植
     *
     * @param string $value 変換する文字列
     * @return string 変換後文字列
     */
    public static function makeStringForXml(string $value): string
    {
        $value = str_replace('&', '＆', $value);
        $value = str_replace('<', '＜', $value);
        $value = str_replace('>', '＞', $value);
        return $value;
    }
}
