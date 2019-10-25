<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum;

/**
 * 表示件数について、よくあるパターンにおける値の一覧を取得するためのクラス。
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * @category Enum
 * @version  Rev 17.7.20  No.17_034 PHP共通処理 新規作成 by 吉村
 * @version  Rev 18.4.6   No.18_009 分類別仕入実績スマホ対応 getListWithAll()を追加 by 吉村
 * @version  Rev 19.5.23  No.18_015 軽減税率対応(s-57) 実用されていなかったのでgetListWithAll()を廃止マーク、getLimitedList()を追加 by 吉村
 */
final class PageLimit
{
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
            '5'   => '5',
            '10'  => '10',
            '15'  => '15',
            '20'  => '20',
            '25'  => '25',
            '50'  => '50',
            '100' => '100',
        ];
    }

    /**
     * 「値 => テキスト」の一覧の返却。
     *
     * スマートフォン版での使用を想定。
     *
     * @return array 「値 => テキスト」の一覧。
     */
    public static function getLimitedList(): array
    {
        return [
            '5'   => '5',
            '10'  => '10',
            '15'  => '15',
            '20'  => '20',
            '25'  => '25',
        ];
    }

    /**
     * 「値 => テキスト」の一覧の返却。
     *
     * スマートフォン版で無限スクロールを想定する<select>の作成用。
     *
     * @return array 「値 => テキスト」の一覧。
     * @deprecated getLimitedList()を使用してください。
     */
    public static function getListWithAll(): array
    {
        return [
            '5'   => '5',
            '10'  => '10',
            '15'  => '15',
            '20'  => '20',
            '25'  => '25',
            '50'  => '50',
            '100' => '100',
            'all' => '全件',
        ];
    }

    //getValueList()とgetTextList()を追加
    use BaseEnumTrait;
}
