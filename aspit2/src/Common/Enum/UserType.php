<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum;

/**
 * [M_ユーザ].[利用者区分]について、取りうる値を取得するためのクラス。
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * @category Enum
 */
final class UserType
{
    /** 管理者 */
    const ASPIT = '1';
    /** 仕入先 */
    const SHIIRE = '2';
    /** 本部 */
    const HONBU = '3';
    /** 店舗 */
    const TENPO = '4';
    /** SVR */
    const SVR = '5';
    /** メーカー */
    const MAKER = '6';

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
            self::ASPIT  => '管理者',
            self::SHIIRE => '仕入先',
            self::HONBU  => '本部',
            self::TENPO  => '店舗',
            self::SVR    => 'SVR',
            self::MAKER  => 'メーカー',
        ];
    }

    //getValueList()とgetTextList()を追加
    use BaseEnumTrait;
}
