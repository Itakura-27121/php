<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum\Food\Master;

use App\Common\Enum\BaseEnumTrait;

/**
 * 温度帯の定数クラス。
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * @version  Rev 18.12.12 No.18_041  食材マスタ関連機能改修 新規作成 by 松尾
 * @category Enum
 */
final class TemperatureZone
{

    /* 選択無し */
    Const NO_SELECT = "0";
    /* 常温 */
    Const NORMAL = "1";
    /* 冷蔵 */
    Const REFRIGERATE = "2";
    /* 冷凍 */
    Const FREEZE = "3";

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
            self::NO_SELECT   => "選択無し",
            self::NORMAL      => "常温",
            self::REFRIGERATE => "冷蔵",
            self::FREEZE      => "冷凍",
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
            self::NO_SELECT   => "",
            self::NORMAL      => "常温",
            self::REFRIGERATE => "冷蔵",
            self::FREEZE      => "冷凍",
        ];
    }

    //getValueList()とgetTextList()とgetReverseList()を追加
    use BaseEnumTrait;
}
