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
     * 「値 => テキスト」の表示パターン一覧の返却。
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

    /**
     * 表示パターン名称の取得処理。
     *
     * @param string $pattern 表示パターン
     * @return string 表示パターン名称
     */
    public static function getPatternName(string $pattern): string
    {
        return Tmrc00Define::getPatternList()[$pattern];
    }

    /**
     * 表示パターン名称の取得処理。
     *
     * @param string $pattern 表示パターン
     * @return string 表示パターン名称
     */
    public static function getColHeaderNameByPattern(string $pattern): string
    {
        switch ($pattern) {
            case Tmrc00Define::PATTERN_HAISOU_SHIME:
                return '発注日・締時間';
            case Tmrc00Define::PATTERN_HAISOU:
                return '発注日';
            case Tmrc00Define::PATTERN_SHIME:
                return '締時間';
        }
        return '';
    }

    /**
     * 表示パターン名称の取得処理。
     *
     * @param string $pattern 表示パターン
     * @return string 表示パターン名称
     */
    public static function getSettingChangeNameByPattern(string $pattern): string
    {
        switch ($pattern) {
            case Tmrc00Define::PATTERN_HAISOU_SHIME:
                return '配送、締時間変更';
            case Tmrc00Define::PATTERN_HAISOU:
                return '配送変更';
            case Tmrc00Define::PATTERN_SHIME:
                return '締時間変更';
        }
        return '';
    }

    /**
     * 表示パターン名称の取得処理。
     *
     * @param string $pattern 表示パターン
     * @return string 表示パターン名称
     */
    public static function getDateNameByPattern(string $pattern): string
    {
        switch ($pattern) {
            case Tmrc00Define::PATTERN_HAISOU:
            case Tmrc00Define::PATTERN_HAISOU_SHIME:
                return '納品日';
            case Tmrc00Define::PATTERN_SHIME:
                return '受注日';
        }
        return '';
    }
    //endregion

    //region 表示単位
    /** 店舗単位 */
    const PAGE_UNIT_TENPO = '1';
    /** 仕入先単位 */
    const PAGE_UNIT_SHIIRE = '2';

    /**
     * 「値 => テキスト」の表示単位一覧の返却。
     *
     * @return array 「値 => テキスト」の表示単位一覧。
     */
    public static function getPageUnitList(): array
    {
        return [
            Tmrc00Define::PAGE_UNIT_TENPO  => '店舗単位',
            Tmrc00Define::PAGE_UNIT_SHIIRE => '仕入先単位',
        ];
    }

    /**
     * 表示単位名称の取得処理。
     *
     * @param string $pageUnit 表示単位
     * @return string 表示単位名称
     */
    public static function getPageUnitName(string $pageUnit): string
    {
        return Tmrc00Define::getPageUnitList()[$pageUnit];
    }
    //endregion

    //region 実行区分
    /** ワーク作成 */
    const CREATE_WORK = 1;
    /** 帳票作成 */
    const CREATE_PDF = 2;
    /** ワーク帳票作成 */
    const CREATE_WORK_AND_PDF = 3;
    //endregion

}
