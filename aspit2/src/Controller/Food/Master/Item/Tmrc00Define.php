<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Item;

/**
 * 「配送確認カレンダ」画面の定義情報管理用アイテムクラス。
 *
 * インスタンス化はしない。
 *
 * @category Item
 * @version  Rev 20.5.27  No.134 配送確認カレンダー画面のタブレット対応（s-1057） 新規作成 by 吉村
 */
class Tmrc00Define
{
    //region 表示パターン
    /** 配送・締情報 */
    const PATTERN_HAISOU_SHIME = '1';
    /** 配送情報 */
    const PATTERN_HAISOU = '2';
    /** 締情報 */
    const PATTERN_SHIME = '3';

    /**
     * 「値 => テキスト」の検索条件一覧の返却。
     *
     * @return array 「値 => テキスト」の検索条件一覧。
     */
    public static function getPatternList(): array
    {
        return [
            Tmrc00Define::PATTERN_HAISOU_SHIME => '配送・締情報',
            Tmrc00Define::PATTERN_HAISOU       => '配送情報',
            Tmrc00Define::PATTERN_SHIME        => '締情報',
        ];
    }
    //endregion

    //region 表示単位
    /** 店舗単位 */
    const PAGE_UNIT_TENPO = '1';
    /** 仕入先単位 */
    const PAGE_UNIT_SHIIRE = '2';

    /**
     * 「値 => テキスト」の検索条件一覧の返却。
     *
     * @return array 「値 => テキスト」の検索条件一覧。
     */
    public static function getPageUnitList(): array
    {
        return [
            Tmrc00Define::PAGE_UNIT_TENPO  => '店舗単位',
            Tmrc00Define::PAGE_UNIT_SHIIRE => '仕入先単位',
        ];
    }
    //endregion

}
