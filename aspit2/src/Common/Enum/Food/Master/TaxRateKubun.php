<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum\Food\Master;

use App\Common\Enum\BaseEnumTrait;

/**
 * 消費税率区分の定数クラス。
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * @version  Rev 18.12.12 No.18_041  食材マスタ関連機能改修 新規作成 by 松尾
 * @category Enum
 */
final class TaxRateKubun
{
    /* 軽減税率 */
    Const REDUCED = "0";
    /* 標準税率 */
    Const STANDARD = "1";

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
            self::REDUCED  => "軽減税率",
            self::STANDARD => "標準税率",
        ];
    }

    //getValueList()とgetTextList()とgetReverseList()を追加
    use BaseEnumTrait;
}
