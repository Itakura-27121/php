<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum\Food\Kintai;

use App\Common\Enum\BaseEnumTrait;

/**
 * [M_社員].[交通費区分]取りうる値を取得するためのクラス。
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * @category Enum
 */
final class TrafficCostKubun
{

    /** 月単位*/
    const MONTH = "0";
    /** 日単位*/
    const DAY = "1";
    /** 日単位(上限あり)*/
    const DAY_EXISTS_LIMIT = "2";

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
            self::MONTH            => '月単位',
            self::DAY              => '日単位',
            self::DAY_EXISTS_LIMIT => '日単位(上限あり)',
        ];
    }

    //getValueList()とgetTextList()とgetReverseList()を追加
    use BaseEnumTrait;
}
