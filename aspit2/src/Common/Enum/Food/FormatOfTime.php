<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum\Food;

//インポート
use App\Common\Enum\BaseEnumTrait;


/**
 * 帳票出力の「出力形式(時間)」について、取りうる値を取得するためのクラス。
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * @category Enum
 */
final class FormatOfTime
{
    /** 無し */
    const NONE = '0';
    /** hh24:mm(規定値) */
    const HH24_MM = '1';
    /** AM/PM hh:mm */
    const AM_PM_HH_MM = '2';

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
            self::NONE        => '無し',
            self::HH24_MM     => 'hh24:mm',
            self::AM_PM_HH_MM => 'AM/PM hh:mm',
        ];
    }

    //getValueList()とgetTextList()とgetReverseList()を追加
    use BaseEnumTrait;
}
