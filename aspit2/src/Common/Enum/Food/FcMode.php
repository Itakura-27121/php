<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum\Food;;

use App\Common\Enum\BaseEnumTrait;

/**
 * FCModeについて、取りうる値を取得するためのクラス。
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * @category Enum
 */
final class FcMode
{
    /** 通常 */
    const NORMAL = '0';
    /** FCジー */
    const FC_SEE = '1';
    /** FCザー */
    const FC_SER = '2';
    /** SVR */
    const SVR = '3';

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
            self::NORMAL => '通常',
            self::FC_SEE => 'FCジー（franchisee）',
            self::FC_SER => 'FCザー（franchiser）',
            self::SVR    => 'SVR（supervisor）',
        ];
    }

    //getValueList()とgetTextList()を追加
    use BaseEnumTrait;
}
