<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum\Food\Fcseikyu;

use App\Common\Enum\BaseEnumTrait;

/**
 * FC請求用の消費税率区分の定数クラス。
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * @version  Rev 23.6.26  V2A9-72 FC請求の適格請求書対応（s-1017） 新規作成 by 吉村
 * @category Enum
 */
final class TaxRateKubun
{
    /* 1:標準税率 */
    const STANDARD = \App\Common\Enum\Food\Master\TaxRateKubun::STANDARD;
    /* 0:軽減税率 */
    const REDUCED = \App\Common\Enum\Food\Master\TaxRateKubun::REDUCED;
    /* 2:非課税 */
    const TAX_EXEMPT = "2";
    /* 3:不課税 */
    const TAX_FREE = "3";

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
            self::STANDARD   => "標準税率",
            self::REDUCED    => "軽減税率",
            self::TAX_EXEMPT => "非課税",
            self::TAX_FREE   => "不課税",
        ];
    }

    //getValueList()とgetTextList()とgetReverseList()を追加
    use BaseEnumTrait;
}
