<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum\Food\Fcseikyu;

use App\Common\Enum\BaseEnumTrait;

/**
 * FC請求用の明細区分の定数クラス。
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * @version  Rev 23.6.26  V2A9-72 FC請求の適格請求書対応（s-1017） 新規作成 by 吉村
 * @category Enum
 */
final class SeikyuMeisaiKubun
{
    /* 0:通常 */
    const NORMAL = "0";
    /* 1:値引 */
    const DISCOUNT = "1";
    /* 2:端数 */
    const FRACTION = "2";
    /* 3:控除 */
    const DEDUCTION = "3";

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
            self::NORMAL    => "通常",
            self::DISCOUNT  => "値引",
            self::FRACTION  => "端数",
            self::DEDUCTION => "控除",
        ];
    }

    //getValueList()とgetTextList()とgetReverseList()を追加
    use BaseEnumTrait;
}
