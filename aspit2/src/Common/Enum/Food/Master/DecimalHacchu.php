<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum\Food\Master;

use App\Common\Enum\BaseEnumTrait;

/**
 * 小数発注の定数クラス。
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * @version  Rev 18.12.12 No.18_041  食材マスタ関連機能改修 新規作成 by 松尾
 * @category Enum
 */
final class DecimalHacchu
{
    //region 標準の区分
    /* 不可 */
    Const DISABLE = "0";
    /* 可 */
    Const ENABLE = "1";
    //endregion

    //region 食材マスタ用
    /* する */
    Const DECIMAL = "1";
    /* しない */
    Const INTEGER = "0";
    //endregion

    /**
     * 「値 => テキスト」の一覧の返却（食材マスタ画面用）。
     *
     * 食材マスタのラジオボタン用。
     *
     * @return array 「値 => テキスト」の一覧。
     */
    public static function getListForShokuzaiMaster(): array
    {
        return [
            self::INTEGER => "しない",
            self::DECIMAL => "する",
        ];
    }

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
            self::DISABLE => "不可",
            self::ENABLE  => "可",
        ];
    }

    //getValueList()とgetTextList()とgetReverseList()を追加
    use BaseEnumTrait;
}
