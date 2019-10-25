<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum;

/**
 * RecompileOptionについて、取りうる値を取得するためのクラス。
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * @category Enum
 * @version  Rev 17.7.20  No.17_034 PHP共通処理 新規作成 by 吉村
 */
final class RecompileOption
{
    /** RECOMPILEなし */
    const NONE = 1;
    /** RECOMPILE要否を解析 */
    const ANALYZE = 2;
    /** RECOMPILEあり */
    const FORCE = 3;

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
            self::NONE    => 'RECOMPILEなし',
            self::ANALYZE => 'RECOMPILE要否を解析',
            self::FORCE   => 'RECOMPILEあり',
        ];
    }

    //getValueList()とgetTextList()を追加
    use BaseEnumTrait;
}
