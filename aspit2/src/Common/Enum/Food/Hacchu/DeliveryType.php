<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum\Food\Hacchu;

use App\Common\Enum\BaseEnumTrait;

/**
 * 配送種類（仕入先配送 or 配送部門配送）について、取りうる値を取得するためのクラス。
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * @category Enum
 */
final class DeliveryType
{
    /** 仕入先配送 */
    const SHIIRESAKI = '1';
    /** 配送部門配送 */
    const DELIVERY_BUMON = '2';
    /** 全て */
    const ALL = '9';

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
            self::SHIIRESAKI     => '仕入先',
            self::DELIVERY_BUMON => '配送店舗',
            self::ALL            => '全て',
        ];
    }

    //getValueList()とgetTextList()とgetReverseList()を追加
    use BaseEnumTrait;
}
