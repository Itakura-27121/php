<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum\Food\Master;

use App\Common\Enum\BaseEnumTrait;

/**
 * 単価適用区分の定数クラス。
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * @version  Rev 18.12.12 No.18_041  食材マスタ関連機能改修 新規作成 by 松尾
 * @category Enum
 */
final class TankaKubun
{

    /* ＵＰ率 */
    Const UP_RATE = "0";
    /* ＵＰ金額 */
    Const UP_VALUE = "1";
    /* 固定金額 */
    Const FIX_VALUE = "2";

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
            self::UP_RATE   => "UP率(％)",
            self::UP_VALUE  => "UP金額",
            self::FIX_VALUE => "固定金額",
        ];
    }

    //getValueList()とgetTextList()とgetReverseList()を追加
    use BaseEnumTrait;
}
