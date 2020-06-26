<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Item;

//インポート
use App\Common\Utility\DateTimeUtility;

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

    //region 明細画面表示用ロジック

    /** 明細のセルの上側 */
    const UPPER_SIDE = 1;
    /** 明細のセルの下側 */
    const LOWER_SIDE = 2;

    /**
     * 日別セル用の色クラスの取得処理。
     *
     * @param array $date 年月日情報
     * @return string 色クラス
     */
    public static function getCellColorClass(array $date): string
    {
        return $date['祝祭日フラグ'] ? 'cell-holiday' : 'cell-weekday-' . $date['曜日'];
    }

    /**
     * 明細のセルの表示情報取得処理。
     *
     * @param string $pattern    表示パターン
     * @param int    $side       UPPER_SIDE or LOWER_SIDE
     * @param array  $detailList 明細の詳細情報リスト
     * @param string $keyPrefix  セル特定用キーのプレフィックス
     * @param array  $date       年月日情報
     * @return array [コンテンツテキスト, セルのCSS用class]
     */
    public static function getCellContents(string $pattern, int $side, array $detailList, string $keyPrefix, array $date): array
    {
        $key = $keyPrefix . $date['年月日'];
        $text = '';
        $colorClass = Tmrc00Define::getCellColorClass($date);
        if (array_key_exists($key, $detailList)) {
            $detailData = $detailList[$key];
            if ($pattern === Tmrc00Define::PATTERN_SHIME) {
                //締情報の場合、上段は発注締時間の時、下段は発注締時間の分(※ただし、30以外は非表示)
                switch ($side) {
                    case Tmrc00Define::UPPER_SIDE:
                        $text = $detailData['発注締時間'] ? (int)substr($detailData['発注締時間'], 0, 2) : '';
                        break;
                    case Tmrc00Define::LOWER_SIDE:
                        $text = $detailData['発注締時間'] ? substr($detailData['発注締時間'], -2) : '';
                        $text = $text === '30' ? $text : '';
                        break;
                }
                if ($detailData['発注締時間設定臨時フラグ']) {
                    //締時間臨時設定がある場合、背景色を変更
                    $colorClass = 'cell-setting-change';
                }
            } else {
                if ($detailData['配送休日フラグ']) {
                    if ($detailData['配送設定臨時フラグ']) {
                        if ($side === Tmrc00Define::LOWER_SIDE) {
                            $text = '休';
                        }
                        $colorClass = 'cell-delivery-holiday';
                    }
                } else {
                    switch ($pattern) {
                        case Tmrc00Define::PATTERN_HAISOU_SHIME:
                            //配送・締情報の場合、上段は発注日、下段は発注締時間
                            switch ($side) {
                                case Tmrc00Define::UPPER_SIDE:
                                    $text = date_create_immutable($detailData['発注日'])->format(DateTimeUtility::FORMAT_DAY);
                                    break;
                                case Tmrc00Define::LOWER_SIDE:
                                    $text = ((int)substr($detailData['発注締時間'], 0, 2)) . substr($detailData['発注締時間'], -2);
                                    break;
                            }
                            break;
                        case Tmrc00Define::PATTERN_HAISOU:
                            //配送情報の場合、上段は発注日の月、下段は発注日の日
                            switch ($side) {
                                case Tmrc00Define::UPPER_SIDE:
                                    $text = date_create_immutable($detailData['発注日'])->format(DateTimeUtility::FORMAT_MONTH);
                                    break;
                                case Tmrc00Define::LOWER_SIDE:
                                    $text = date_create_immutable($detailData['発注日'])->format(DateTimeUtility::FORMAT_DAY);
                                    break;
                            }
                            break;
                    }
                    if ($detailData['配送設定臨時フラグ']) {
                        //配送臨時設定がある場合、発注日の背景色を変更
                        if ($pattern !== Tmrc00Define::PATTERN_HAISOU_SHIME || $side !== Tmrc00Define::LOWER_SIDE) {
                            $colorClass = 'cell-setting-change';
                        }
                    }
                    if ($detailData['発注締時間設定臨時フラグ']) {
                        //締時間臨時設定がある場合、発注締時間の背景色を変更
                        if ($pattern === Tmrc00Define::PATTERN_HAISOU_SHIME && $side === Tmrc00Define::LOWER_SIDE) {
                            $colorClass = 'cell-setting-change';
                        }
                    }
                    if ($detailData['例外締処理フラグ']) {
                        //先行で締処理が行われる設定がある場合、発注日の背景色を変更
                        if ($pattern !== Tmrc00Define::PATTERN_HAISOU_SHIME || $side !== Tmrc00Define::LOWER_SIDE) {
                            $colorClass = 'cell-irregular-shime';
                        }
                    }
                    if (substr($date['年月日'], 0, 7) === date_create_immutable($detailData['発注日'])->format('Y/m')) {
                        if ($pattern === Tmrc00Define::PATTERN_HAISOU && $side === Tmrc00Define::UPPER_SIDE) {
                            //年月が同じ場合、発注日の月を非表示
                            $text = '';
                        }
                    } else {
                        //年月が異なる場合、発注日の色を変更
                        if ($pattern !== Tmrc00Define::PATTERN_HAISOU_SHIME || $side !== Tmrc00Define::LOWER_SIDE) {
                            $colorClass .= ' cell-different-month';
                        }
                    }
                }
            }
        }

        return [$text, $colorClass];
    }

    //endregion
}
