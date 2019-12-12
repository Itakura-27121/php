<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum\Food\Safety;

use App\Common\Enum\BaseEnumTrait;

/**
 * ﾏｽﾀ識別CD（[M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD]や[L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_商品情報_ﾃﾞｰﾀ種別詳細].[ﾃﾞｰﾀ種別]）について、
 * 取りうる値を取得するためのクラス。
 *
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * @category Enum
 * @version  Rev 19.12.10 No.19_040  食の安心項目アップロード(s-980) 新規作成 by 川村
 */
final class MasterKeyCode
{
    /** 商品情報 */
    const SHOHIN = '0';
    /** ITF情報 */
    const ITF = '1';
    /** 内訳情報 */
    const UCHIWAKE = '2';
    /** 画像情報 */
    const IMAGE = '3';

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
            self::SHOHIN   => '商品情報',
            self::ITF      => 'ITF情報',
            self::UCHIWAKE => '内訳情報',
            self::IMAGE    => '画像情報',
        ];
    }

    //getValueList()とgetTextList()とgetReverseList()を追加
    use BaseEnumTrait;
}
