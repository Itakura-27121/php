<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum\Food\Juchu;

use App\Common\Enum\BaseEnumTrait;

/**
 * 発注区分（[M_仕入先].[発注区分]や[M_仕入先営業所].[発注区分]）について、取りうる値を取得するためのクラス。
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * @category Enum
 */
final class HacchuKubun
{
    /** WEB(DAT) */
    const WEB_DAT = '0';
    /** FTP */
    const FTP = '1';
    /** WEB */
    const WEB = '2';
    /** SVR */
    const FAX = '3';
    /** 未参加 */
    const NO_USE = '4';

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
            self::WEB_DAT => 'WEB(DAT)',
            self::FTP     => 'FTP',
            self::WEB     => 'WEB',
            self::FAX     => 'FAX',
            self::NO_USE  => '未参加',
        ];
    }

    //getValueList()とgetTextList()とgetReverseList()を追加
    use BaseEnumTrait;
}
