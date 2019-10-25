<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum\Food\Kintai;

use App\Common\Enum\BaseEnumTrait;

/**
 * [M_勤怠基本勤務区分設定].[種別]取りうる値を取得するためのクラス。
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * @category Enum
 */
final class WorkKubunType
{

    /** 出勤 */
    const WORK = "0";
    /** 休暇 */
    const REST = "1";
    /** 休日 */
    const HOLIDAY = "2";
    /** 有給 */
    const GAINFUL = "3";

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
            self::WORK     => '出勤',
            self::REST => '休暇',
            self::HOLIDAY            => '休日',
        ];
    }

    //getValueList()とgetTextList()とgetReverseList()を追加
    use BaseEnumTrait;
}
