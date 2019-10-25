<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum\Food;

//インポート
use App\Common\Enum\BaseEnumTrait;


/**
 * 帳票出力の「出力形式(日付)」について、取りうる値を取得するためのクラス。
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * @category Enum
 */
final class FormatOfDate
{
    /** 無し */
    const NONE = '0';
    /** yyyy/mm/dd */
    const YYYY_MM_DD = '1';
    /** yy/mm/dd */
    const YY_MM_DD = '2';
    /** yyyy年mm月dd日(規定値) */
    const YYYY_MM_DD_JP = '3';
    /** yy年mm月dd日 */
    const YY_MM_DD_JP = '4';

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
            self::NONE          => '無し',
            self::YYYY_MM_DD    => 'yyyy/mm/dd',
            self::YY_MM_DD      => 'yy/mm/dd',
            self::YYYY_MM_DD_JP => 'yyyy年mm月dd日',
            self::YY_MM_DD_JP   => 'yy年mm月dd日',
        ];
    }

    //getValueList()とgetTextList()とgetReverseList()を追加
    use BaseEnumTrait;
}
