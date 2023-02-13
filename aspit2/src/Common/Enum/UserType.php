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
 * @version  Rev 17.7.20  No.17_034 PHP共通処理 新規作成 by 吉村
 * @version  Rev 23.2.13  V2A9-458 請求システムID発行・紐付け機能の開発（s-1203） by 吉村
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
    /** 請求のみ利用 */
    const SEIKYU_ONLY = '7';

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
            self::ASPIT       => '管理者',
            self::SHIIRE      => '仕入先',
            self::HONBU       => '本部',
            self::TENPO       => '店舗',
            self::SVR         => 'SVR',
            self::MAKER       => 'メーカー',
            self::SEIKYU_ONLY => '請求のみ利用',
        ];
    }

    //getValueList()とgetTextList()を追加
    use BaseEnumTrait;
}
