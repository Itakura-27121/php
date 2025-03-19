<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Utility;

//インポート
use DateTimeImmutable;
use DateTimeInterface;

/**
 * 日付操作関連のユーティリティクラス、というかコード例。
 *
 * @category Utility
 * @version  Rev 17.7.20  No.17_034 PHP共通処理 新規作成 by 吉村
 * @version  Rev 18.4.3   No.17_001 勤怠大改修PJ（s-682） compareTime()、convertHourToHHMM()を追加 by 吉村
 * @version  Rev 18.6.1   月度判定不具合対応・modifySameDay()を追加 by 吉村
 * @version  Rev 18.7.23  compareTime()の結果値修正、コメント修正 by 力久
 * @version  Rev 18.9.13  DATE_TIME_MSを追加 by 吉村
 * @version  Rev 19.2.13  MIN_YEAR、MAX_YEARを追加 by 吉村
 * @version  Rev 20.6.11  No.134 配送確認カレンダー画面のタブレット対応（s-1057） 定数にFORMAT_YEAR, FORMAT_MONTH, FORMAT_DAYを追加 by 吉村
 * @version  Rev 25.3.5   V2A9-1094 勤怠打刻の反映処理改修の件（s-1357） isDuplicateTime()を追加 by 吉村
 */
class DateTimeUtility
{
    //region 定数
    /** 取り扱う年の下限 */
    const MIN_YEAR = '1900';
    /** 取り扱う年の上限 */
    const MAX_YEAR = '2999';
    /** フォーマット用文字列（yyyy/MM/dd）。 */
    const DATE = 'Y/m/d';
    /** フォーマット用文字列（yyyy/MM/dd HH:mm:ss）。 */
    const DATE_TIME = 'Y/m/d H:i:s';
    /** フォーマット用文字列（yyyy/MM/dd HH:mm:ss.FFFFFF）。 */
    const DATE_TIME_MS = 'Y/m/d H:i:s.u';
    /** フォーマット用文字列（yyyy年MM月dd日）。 */
    const DATE_JP = 'Y年m月d日';
    /** フォーマット用文字列（yyyy年MM月dd日 HH時mm分ss秒）。 */
    const DATE_TIME_JP = 'Y年m月d日 H時i分s秒';

    /** フォーマット用文字列（yyyyMMddHHmmssFFFFFF）。 */
    const /** @noinspection SpellCheckingInspection */
        TIME_STRING_FORMAT = 'YmdHisu';

    /** フォーマット用文字列（yyyy・４桁年）。 */
    const FORMAT_YEAR = 'Y';
    /** フォーマット用文字列（M・１～２桁月）。 */
    const FORMAT_MONTH = 'n';
    /** フォーマット用文字列（d・１～２桁日）。 */
    const FORMAT_DAY = 'j';

    /** 日本語の曜日名（長） */
    const WEEKDAYS = ["日曜日", "月曜日", "火曜日", "水曜日", "木曜日", "金曜日", "土曜日"];
    /** 日本語の曜日名（短） */
    const WEEKDAYS_SHORT = ["日", "月", "火", "水", "木", "金", "土"];
    //endregion

    //region 書式文字列取得サンプル
    /**
     * 入力されたDateTime入力日付を"YYYY/MM/DD"形式文字列で取得する
     *
     * @param DateTimeInterface $dateTime 入力日付
     * @return string
     */
    public static function formatDate(DateTimeInterface $dateTime): string
    {
        return $dateTime->format(self::DATE);
    }

    /**
     * 入力されたDateTime入力日付を"YYYY/MM/DD HH:MM:SS"形式文字列で取得する
     *
     * @param DateTimeInterface $dateTime 入力日付
     * @return string
     */
    public static function formatDateTime(DateTimeInterface $dateTime): string
    {
        return $dateTime->format(self::DATE_TIME);
    }

    /**
     * 入力されたDateTime入力日付を"YYYY/MM/DD HH:MM:SS.FFF"形式文字列で取得する
     *
     * @param DateTimeInterface $dateTime 入力日付
     * @return string
     */
    public static function formatDateTimeMSec(DateTimeInterface $dateTime): string
    {
        return $dateTime->format(self::DATE_TIME_MS);
    }
    //endregion

    //region 曜日関連関数
    /**
     * 入力されたDateTime入力日付から「日曜日:'1' ～ 土曜日:'7'」の数値文字列を返却します。
     *
     * ※VBScriptやSQLServerとの互換用の数値。
     *
     * @param DateTimeInterface $dateTime 入力日付
     * @return string 「日曜日:'1' ～ 土曜日:'7'」の数値文字列
     */
    public static function getWeekdayNumber(DateTimeInterface $dateTime): string
    {
        return strval((int)($dateTime->format('w')) + 1);
    }

    /**
     * 入力された「日曜日:'1' ～ 土曜日:'7'」の数値文字列から曜日略称「'日' ～ '土'」の文字列を返却します。
     *
     * @param string $weekdayNumber 「日曜日:'1' ～ 土曜日:'7'」の数値文字列
     * @return string 曜日略称「'日' ～ '土'」
     */
    public static function getWeekdayAbbrByWeekdayNumber(string $weekdayNumber): string
    {
        return self::WEEKDAYS_SHORT[$weekdayNumber - 1];
    }

    /**
     * 入力されたDateTime入力日付から曜日略称「'日' ～ '土'」の文字列を返却します。
     *
     * @param DateTimeInterface $dateTime 入力日付
     * @return string 曜日略称「'日' ～ '土'」
     */
    public static function getWeekdayAbbr(DateTimeInterface $dateTime): string
    {
        return self::WEEKDAYS_SHORT[$dateTime->format('w')];
    }

    /**
     * 入力されたDateTime入力日付から曜日名称「'日曜日' ～ '土曜日'」の文字列を返却します。
     *
     * @param DateTimeInterface $dateTime 入力日付
     * @return string 曜日名称「'日曜日' ～ '土曜日'」
     */
    public static function getWeekdayName(DateTimeInterface $dateTime): string
    {
        return self::WEEKDAYS[$dateTime->format('w')];
    }
    //endregion

    //region 日時操作ユーティリティ
    /**
     * 前月同日・翌月同日・前年同日・翌年同日などを求めるためのユーティリティ関数。
     * ただし、月末日以降になる場合は繰り越さずに月末日付となる。
     *
     * @param string $time   日付/時刻 文字列。例：'today'、'2018/06/01'など。
     * @param string $modify 年月操作用の文字列。'-1 month'、'+1 year' など。日を操作した場合、正しい結果は保証されません。
     * @return DateTimeImmutable 操作後の日付オブジェクト。同日が月末日以降になる場合は繰り越さずに月末日付となる。
     */
    public static function modifySameDay(string $time, string $modify): DateTimeImmutable
    {
        $baseDate = date_create_immutable($time);
        $modified = $baseDate->modify($modify);
        if ($baseDate->format('d') === $modified->format('d')) {
            return $modified;
        } else {
            return $modified->modify('last day of -1 month');
        }
    }
    //endregion

    //region ASPIT固有機能向け日時処理
    /**
     * 切替時刻を加味して、二つの時刻文字列を比較する。
     *
     * @param string $time1      時刻１(hh:mm)
     * @param string $time2      時刻２(hh:mm)
     * @param string $switchTime 切替時刻(hh:mm)
     * @return int 比較結果。「$time1 ＜ $time2」ならば-1、「$time1 ＝ $time2」ならば0、「$time1 ＞ $time2」ならば1
     */
    public static function compareTime(string $time1, string $time2, string $switchTime = ''): int
    {
        //2001/01/01基準の日時にする
        $dateTime1 = date_create_immutable('2001/01/01 ' . $time1);
        $dateTime2 = date_create_immutable('2001/01/01 ' . $time2);
        $switchDateTime = date_create_immutable('2001/01/01 ' . $switchTime);
        //切替時刻前の場合は01:00＝＞25:00のような扱いをする必要があるので24時間加算
        if ($dateTime1 < $switchDateTime) {
            $dateTime1 = $dateTime1->modify('+24 hour');
        }
        if ($dateTime2 < $switchDateTime) {
            $dateTime2 = $dateTime2->modify('+24 hour');
        }
        //比較する
        if ($dateTime1 == $dateTime2) {
            return 0;
        } else {
            $b = $dateTime1 < $dateTime2;
            return $b ? -1 : 1;
        }
    }

    /**
     * 入力されたDateTime入力日付が第何曜日(1～5)かを取得する。
     *
     * ※[M_配送休日設定].[第何曜日] or [M_配送部門用配送休日設定].[第何曜日] 向け。
     * 01～07日 => '1'
     * 08～14日 => '2'
     * 15～21日 => '3'
     * 22～28日 => '4'
     * 29～31日 => '5'
     *
     * @param DateTimeInterface $dateTime 入力日付
     * @return string 第何曜日(1～5)
     */
    public static function getMonthWeekNumber(DateTimeInterface $dateTime): string
    {
        return strval(floor((((int)($dateTime->format('d'))) + 6) / 7));
    }


    /**
     * 時間(hour)表示（10進小数）を時分表示（HH:mm）に変換する。
     *
     * 0.991666…時間を超えると四捨五入で1hourに繰り上がることに注意。
     *
     * @param string $hourValue 時間(hour)表示（10進小数）
     * @return string 時分表示（HH:mm）文字列
     */
    public static function convertHourValueToHHMM(string $hourValue): string
    {
        if (!$hourValue) {
            return '0:00';
        } else {
            $hourValue100000 = bcmul($hourValue, '100000');
            $tempValue100000 = bcmod($hourValue100000, '100000');
            $hour = bcdiv(bcsub($hourValue100000, $tempValue100000), '100000');
            $minuteValue = round(floatval(bcmul(bcdiv($tempValue100000, '1000', 3), '0.6', 3)));
            if ($minuteValue < 60) {
                return $hour . ':' . str_pad(strval($minuteValue), 2, '0', STR_PAD_LEFT);
            } else {
                return bcadd($hour, '1') . ':' . str_pad(bcsub(strval($minuteValue), '60'), 2, '0', STR_PAD_LEFT);
            }
        }
    }


    /**
     * 時間の重複チェック処理。
     *
     * \vbs_kintai_data_update_time\cfKintaiDataUpdate_Time_AutoRestSet_CheckJufukuより移植
     *
     * @param string $from1 時間1開始時刻（hh:mm形式）
     * @param string $to1   時間1終了時刻（hh:mm形式）
     * @param string $from2 時間2開始時刻（hh:mm形式）
     * @param string $to2   時間2終了時刻（hh:mm形式）
     * @return bool true:重複あり、false:重複なし
     */
    public static function isDuplicateTime(string $from1, string $to1, string $from2, string $to2): bool
    {

        if ($from1 < $to1) {
            // 1の時間が通常
            if ($from2 < $to2) {
                // 2の時間も、通常の場合
                if (($from1 <= $from2 && $from2 < $to1) ||
                    ($from1 < $to2 && $to2 <= $to1) ||
                    ($from2 <= $from1 && $to1 <= $to2)
                ) {
                    // 重複あり
                    return true;
                }
            } else {
                // 2の時間のみ、日跨ぎの場合
                if (($from1 <= $from2 && $from2 < $to1) ||
                    ($from1 < $to2 && $to2 <= $to1) ||
                    ($from2 <= $from1 || $to1 <= $to2)
                ) {
                    // 重複あり
                    return true;
                }
            }
        } else {
            // 1の時間が日跨ぎ
            if ($from2 < $to2) {
                // 2の時間も、通常の場合
                if (($from1 < $to2 && $to2 <= "23:59") ||
                    ("00:00" <= $from2 && $from2 < $to1) ||
                    ($to2 === "00:00")
                ) {
                    // 重複あり
                    return true;
                }
            } else {
                // 2の時間のみ、日跨ぎの場合
                // 重複あり
                return true;
            }
        }
        return false;
    }
    //endregion
}
