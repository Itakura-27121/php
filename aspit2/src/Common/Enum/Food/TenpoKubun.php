<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum\Food;

use App\Common\Enum\BaseEnumTrait;

/**
 * 店舗区分について、取りうる値を取得するためのクラス。
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * @category Enum
 */
final class TenpoKubun
{
    /** 店舗 */
    const TENPO = '0';
    /** 店舗+本部 */
    const TENPO_HONBU = '1';
    /** 店舗+配送 */
    const TENPO_HAISOU = '2';
    /** 本部+配送 */
    const HONBU_HAISOU = '3';
    /** 配送 */
    const HAISOU = '4';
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
            self::TENPO        => '値指定',
            self::TENPO_HONBU  => '店舗+本部',
            self::TENPO_HAISOU => '店舗+配送',
            self::HONBU_HAISOU => '本部+配送',
            self::HAISOU       => '配送',
            self::ALL          => '全て',
        ];
    }

    //getValueList()とgetTextList()を追加
    use BaseEnumTrait;
}
