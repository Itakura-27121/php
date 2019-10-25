<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum\Food\Master;

use App\Common\Enum\BaseEnumTrait;

/**
 * 諸口区分の定数クラス。
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * @version  Rev 18.12.12 No.18_041  食材マスタ関連機能改修 新規作成 by 松尾
 * @category Enum
 */
final class ShokuchiKubun
{

    /* 一般 */
    Const NORMAL = "0";
    /* 諸口 */
    Const SHOKUCHI = "1";

    /**
     * 「値 => テキスト」の一覧の返却（食材マスタ画面用）。
     *
     * 食材マスタのセレクトボックス用。
     *
     * @return array 「値 => テキスト」の一覧。
     */
    public static function getListForShokuzaiMaster(): array
    {
        return [
            self::NORMAL   => "",
            self::SHOKUCHI => "諸口",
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
            self::NORMAL   => "一般",
            self::SHOKUCHI => "諸口",
        ];
    }

    //getValueList()とgetTextList()とgetReverseList()を追加
    use BaseEnumTrait;
}
