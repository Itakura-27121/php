<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum\Food\Kintai;

use App\Common\Enum\BaseEnumTrait;

/**
 * [B_ﾀｲﾑﾚｺｰﾀﾞｰF2018].[打刻区分]取りうる値を取得するためのクラス。
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * @category Enum
 */
final class DakokuKubun
{

    /** 出勤 */
    Const IN = "1";
    /** 退勤 */
    Const OUT = "2";
    /** 入店 */
    Const STORE_IN = "3";
    /** 出店 */
    Const STORE_OUT = "4";
    /** 休憩開始 */
    Const REST_START = "5";
    /** 休憩終了 */
    Const REST_END = "6";
    /** 休憩(分数指定) */
    Const REST_MINUTE = "7";
    /** カウント1 */
    Const COUNT1 = "8";
    /** カウント2 */
    Const COUNT2 = "9";
    /** カウント3 */
    Const COUNT3 = "10";
    /** 部署移動 */
    Const BUSHO = "11";

    /**
     * 「値 => テキスト」の一覧の返却。
     *
     * ラジオボタンなどでHelperに渡す目的で使用可能。
     *
     * @return array 「値 => テキスト」の一覧。
     */
    public static function getList(): array
    {
        return [
            self::IN          => "出勤",
            self::OUT         => "退勤",
            self::STORE_IN    => "入店",
            self::STORE_OUT   => "退店",
            self::REST_START  => "休憩開始",
            self::REST_END    => "休憩終了",
            self::REST_MINUTE => "休憩支援",
            self::COUNT1      => "カウント1",
            self::COUNT2      => "カウント2",
            self::COUNT3      => "カウント3",
            self::BUSHO       => "部署移動",
        ];
    }

    //getValueList()とgetTextList()とgetReverseList()を追加
    use BaseEnumTrait;
}
