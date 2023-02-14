<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum\Food\Seikyu;

use App\Common\Enum\BaseEnumTrait;

/**
 * オン／オフについて、取りうる値を取得するためのクラス。
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * @category Enum
 */
final class OnOff
{
    /** オフ */
    const OFF = 0;
    /** オン */
    const ON = 1;

    /**
     * 「値 => テキスト」の一覧の返却。
     *
     * リストなどでHelperに渡す目的で使用可能。
     *
     * @return array 「値 => テキスト」の一覧。
     */
    public static function getList(): array
    {
        return [
            self::OFF => '無し',
            self::ON  => '有り',
        ];
    }

    //getValueList()とgetTextList()を追加
    use BaseEnumTrait;
}
