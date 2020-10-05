<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Hacchu\Item;

//インポート


/**
 * 「入荷予定／発注実績一覧」画面の定義情報管理用アイテムクラス。
 *
 * インスタンス化はしない。
 *
 * @category Item
 * @version  Rev 20.6.15  No.129 入荷予定／発注実績一覧画面の数量金額一覧表示（s-1059） 新規作成 by 吉村
 */
class Thr190Define
{
    //region 出力区分
    /** 発注実績 */
    const DATA_KUBUN_HACCHU_RESULT = '1';
    /** 納品予定 */
    const DATA_KUBUN_NOUHIN_YOTEI = '2';

    /**
     * 「値 => テキスト」の表示パターン一覧の返却。
     *
     * @return array 「値 => テキスト」の検索条件一覧。
     */
    public static function getDataKubunList(): array
    {
        return [
            Thr190Define::DATA_KUBUN_HACCHU_RESULT => '発注実績',
            Thr190Define::DATA_KUBUN_NOUHIN_YOTEI  => '納品予定',
        ];
    }

    /**
     * 出力区分名称の取得処理。
     *
     * @param string $dataKubun 出力区分
     * @return string 出力区分名称
     */
    public static function getDataKubunName(string $dataKubun): string
    {
        return Thr190Define::getDataKubunList()[$dataKubun];
    }
    //endregion

    //region 表示単位
    /** 発注単位 */
    const UNIT_KUBUN_HACCHU = '1';
    /** 単価(在庫)単位 */
    const UNIT_KUBUN_TANKA = '2';

    /**
     * 「値 => テキスト」の表示単位一覧の返却。
     *
     * @return array 「値 => テキスト」の表示単位一覧。
     */
    public static function getUnitKubunList(): array
    {
        return [
            Thr190Define::UNIT_KUBUN_HACCHU => '発注単位',
            Thr190Define::UNIT_KUBUN_TANKA  => '単価(在庫)単位',
        ];
    }

    /**
     * 表示単位名称の取得処理。
     *
     * @param string $unitKubun 表示単位
     * @return string 表示単位名称
     */
    public static function getUnitKubunName(string $unitKubun): string
    {
        switch ($unitKubun) {
            case Thr190Define::UNIT_KUBUN_HACCHU:
                return '発注単位';
            case Thr190Define::UNIT_KUBUN_TANKA:
                return '単価単位';
        }
        return Thr190Define::getUnitKubunList()[$unitKubun];
    }
    //endregion

    //region 非表示・表示
    /** 非表示 */
    const SHOW_KUBUN_HIDE = '0';
    /** 表示 */
    const SHOW_KUBUN_SHOW = '1';

    /**
     * 「値 => テキスト」の非表示・表示一覧の返却。
     *
     * @return array 「値 => テキスト」の非表示・表示一覧。
     */
    public static function getShowKubunList(): array
    {
        return [
            Thr190Define::SHOW_KUBUN_HIDE => '非表示',
            Thr190Define::SHOW_KUBUN_SHOW => '表示',
        ];
    }

    /**
     * 非表示・表示名称の取得処理。
     *
     * @param string $unitKubun 食材コード表示
     * @return string 食材コード表示名称
     */
    public static function getShowKubunName(string $unitKubun): string
    {
        return Thr190Define::getShowKubunList()[$unitKubun];
    }
    //endregion

    //region 表示内容
    /** 数量 */
    const MEISAI_DATA_KUBUN_QUANTITY = '1';
    /** 金額 */
    const MEISAI_DATA_KUBUN_KINGAKU = '2';
    /** 数量／金額 */
    const MEISAI_DATA_KUBUN_QUANTITY_KINGAKU = '3';

    /**
     * 「値 => テキスト」の表示内容一覧の返却。
     *
     * @return array 「値 => テキスト」の表示単位一覧。
     */
    public static function getMeisaiDataKubunList(): array
    {
        return [
            Thr190Define::MEISAI_DATA_KUBUN_QUANTITY         => '数量',
            Thr190Define::MEISAI_DATA_KUBUN_KINGAKU          => '金額',
            Thr190Define::MEISAI_DATA_KUBUN_QUANTITY_KINGAKU => '数量／金額',
        ];
    }

    /**
     * 表示内容名称の取得処理。
     *
     * @param string $unitKubun 表示内容
     * @return string 表示内容名称
     */
    public static function getMeisaiDataKubunName(string $unitKubun): string
    {
        return Thr190Define::getMeisaiDataKubunList()[$unitKubun];
    }
    //endregion

    //region 表示順
    /** 科目コード、食材コード */
    const SORT_ORDER_KAMOKU_SHOKUZAI = '11';
    /** 科目コード、仕入先コード、食材コード */
    const SORT_ORDER_KAMOKU_SHIIRESAKI_SHOKUZAI = '12';
    /** 科目コード、仕入先コード、大分類コード、食材コード */
    const SORT_ORDER_KAMOKU_SHIIRESAKI_DAIBUNRUI_SHOKUZAI = '13';
    /** 科目コード、仕入先コード、大分類コード、中分類コード、食材コード */
    const SORT_ORDER_KAMOKU_SHIIRESAKI_DAIBUNRUI_CHUBUNRUI_SHOKUZAI = '14';
    /** 仕入先コード、食材コード */
    const SORT_ORDER_SHIIRESAKI_SHOKUZAI = '21';
    /** 仕入先コード、大分類コード、食材コード */
    const SORT_ORDER_SHIIRESAKI_DAIBUNRUI_SHOKUZAI = '22';
    /** 仕入先コード、大分類コード、中分類コード、食材コード */
    const SORT_ORDER_SHIIRESAKI_DAIBUNRUI_CHUBUNRUI_SHOKUZAI = '23';
    /** 店舗コード、食材コード */
    const SORT_ORDER_TENPO_SHOKUZAI = '31';
    /** 店舗コード、大分類コード、食材コード */
    const SORT_ORDER_TENPO_DAIBUNRUI_SHOKUZAI = '32';
    /** 店舗コード、大分類コード、中分類コード、食材コード */
    const SORT_ORDER_TENPO_DAIBUNRUI_CHUBUNRUI_SHOKUZAI = '33';
    /** 店舗コード、仕入先コード */
    const SORT_ORDER_TENPO_SHIIRESAKI = '34';
    /** 仕入先コード、店舗コード */
    const SORT_ORDER_SHIIRESAKI_TENPO = '41';
    /** 食材コード、店舗コード */
    const SORT_ORDER_SHOKUZAI_TENPO = '42';
    /** 仕入先コード */
    const SORT_ORDER_SHIIRESAKI = '51';
    /** 食材コード */
    const SORT_ORDER_SHOKUZAI = '52';
    /** 大分類コード、食材コード */
    const SORT_ORDER_DAIBUNRUI_SHOKUZAI = '53';
    /** 大分類コード、中分類コード、食材コード */
    const SORT_ORDER_DAIBUNRUI_CHUBUNRUI_SHOKUZAI = '54';


    /**
     * 「値 => テキスト」の表示順の返却。
     *
     * @return array 「値 => テキスト」の表示順一覧。
     */
    private static function getSortOrderAllList(): array
    {
        return [
            Thr190Define::SORT_ORDER_KAMOKU_SHOKUZAI                                => '科目コード、食材コード',
            Thr190Define::SORT_ORDER_KAMOKU_SHIIRESAKI_SHOKUZAI                     => '科目コード、仕入先コード、食材コード',
            Thr190Define::SORT_ORDER_KAMOKU_SHIIRESAKI_DAIBUNRUI_SHOKUZAI           => '科目コード、仕入先コード、大分類コード、食材コード',
            Thr190Define::SORT_ORDER_KAMOKU_SHIIRESAKI_DAIBUNRUI_CHUBUNRUI_SHOKUZAI => '科目コード、仕入先コード、大分類コード、中分類コード、食材コード',
            Thr190Define::SORT_ORDER_SHIIRESAKI_SHOKUZAI                            => '仕入先コード、食材コード',
            Thr190Define::SORT_ORDER_SHIIRESAKI_DAIBUNRUI_SHOKUZAI                  => '仕入先コード、大分類コード、食材コード',
            Thr190Define::SORT_ORDER_SHIIRESAKI_DAIBUNRUI_CHUBUNRUI_SHOKUZAI        => '仕入先コード、大分類コード、中分類コード、食材コード',
            Thr190Define::SORT_ORDER_TENPO_SHOKUZAI                                 => '店舗コード、食材コード',
            Thr190Define::SORT_ORDER_TENPO_DAIBUNRUI_SHOKUZAI                       => '店舗コード、大分類コード、食材コード',
            Thr190Define::SORT_ORDER_TENPO_DAIBUNRUI_CHUBUNRUI_SHOKUZAI             => '店舗コード、大分類コード、中分類コード、食材コード',
            Thr190Define::SORT_ORDER_TENPO_SHIIRESAKI                               => '店舗コード、仕入先コード',
            Thr190Define::SORT_ORDER_SHIIRESAKI_TENPO                               => '仕入先コード、店舗コード',
            Thr190Define::SORT_ORDER_SHOKUZAI_TENPO                                 => '食材コード、店舗コード',
            Thr190Define::SORT_ORDER_SHIIRESAKI                                     => '仕入先コード',
            Thr190Define::SORT_ORDER_SHOKUZAI                                       => '食材コード',
            Thr190Define::SORT_ORDER_DAIBUNRUI_SHOKUZAI                             => '大分類コード、食材コード',
            Thr190Define::SORT_ORDER_DAIBUNRUI_CHUBUNRUI_SHOKUZAI                   => '大分類コード、中分類コード、食材コード',
        ];
    }

    /**
     * 「値 => テキスト」の表示順一覧の返却。
     *
     * @param bool $hideKingaku  入荷予定金額非表示区分
     * @param bool $isSmartphone スマートフォンの場合true
     * @return array 「値 => テキスト」の表示順一覧。
     */
    public static function getSortOrderList(bool $hideKingaku, bool $isSmartphone = false): array
    {
        if ($isSmartphone) {
            if ($hideKingaku) {
                return array_filter(Thr190Define::getSortOrderAllList(), function ($key) {
                    switch ($key) {
                        case Thr190Define::SORT_ORDER_KAMOKU_SHOKUZAI:
                        case Thr190Define::SORT_ORDER_SHIIRESAKI_SHOKUZAI:
                        case Thr190Define::SORT_ORDER_TENPO_SHOKUZAI:
                        case Thr190Define::SORT_ORDER_SHOKUZAI_TENPO:
                        case Thr190Define::SORT_ORDER_SHOKUZAI:
                            return true;
                        default:
                            return false;
                    }
                }, ARRAY_FILTER_USE_KEY);
            } else {
                return array_filter(Thr190Define::getSortOrderAllList(), function ($key) {
                    switch ($key) {
                        case Thr190Define::SORT_ORDER_KAMOKU_SHOKUZAI:
                        case Thr190Define::SORT_ORDER_SHIIRESAKI_SHOKUZAI:
                        case Thr190Define::SORT_ORDER_TENPO_SHOKUZAI:
                        case Thr190Define::SORT_ORDER_SHIIRESAKI_TENPO:
                        case Thr190Define::SORT_ORDER_SHOKUZAI_TENPO:
                        case Thr190Define::SORT_ORDER_SHIIRESAKI:
                        case Thr190Define::SORT_ORDER_SHOKUZAI:
                            return true;
                        default:
                            return false;
                    }
                }, ARRAY_FILTER_USE_KEY);
            }
        } else {
            if ($hideKingaku) {
                return array_filter(Thr190Define::getSortOrderAllList(), function ($key) {
                    switch ($key) {
                        case Thr190Define::SORT_ORDER_TENPO_SHIIRESAKI:
                        case Thr190Define::SORT_ORDER_SHIIRESAKI_TENPO:
                        case Thr190Define::SORT_ORDER_SHIIRESAKI:
                            return false;
                        default:
                            return true;
                    }
                }, ARRAY_FILTER_USE_KEY);
            } else {
                return Thr190Define::getSortOrderAllList();
            }
        }
    }


    /**
     * 「値 => テキスト」の表示順一覧の返却（※発注コメント表示の場合）。
     *
     * @param bool $isSmartphone スマートフォンの場合true
     * @return array 「値 => テキスト」の表示順一覧。
     */
    public static function getSortOrderListHacchuComment(bool $isSmartphone = false): array
    {
        if ($isSmartphone) {
            return array_filter(Thr190Define::getSortOrderAllList(), function ($key) {
                switch ($key) {
                    case Thr190Define::SORT_ORDER_SHIIRESAKI_SHOKUZAI:
                        return true;
                    default:
                        return false;
                }
            }, ARRAY_FILTER_USE_KEY);
        } else {
            return array_filter(Thr190Define::getSortOrderAllList(), function ($key) {
                switch ($key) {
                    case Thr190Define::SORT_ORDER_SHIIRESAKI_SHOKUZAI:
                    case Thr190Define::SORT_ORDER_SHIIRESAKI_DAIBUNRUI_SHOKUZAI:
                    case Thr190Define::SORT_ORDER_SHIIRESAKI_DAIBUNRUI_CHUBUNRUI_SHOKUZAI:
                        return true;
                    default:
                        return false;
                }
            }, ARRAY_FILTER_USE_KEY);
        }
    }

    /**
     * 「食材コード」を含まない表示順値一覧の返却
     *
     * @return array 食材を含まない表示順値一覧
     */
    public static function getSortOrderListExcludeShokuzai(): array
    {
        return [
            Thr190Define::SORT_ORDER_TENPO_SHIIRESAKI,
            Thr190Define::SORT_ORDER_SHIIRESAKI_TENPO,
            Thr190Define::SORT_ORDER_SHIIRESAKI,
        ];
    }

    /**
     * 表示順名称の取得処理。
     *
     * @param string $sortOrder 表示順
     * @return string 表示順名称
     */
    public static function getSortOrderName(string $sortOrder): string
    {
        return Thr190Define::getSortOrderAllList()[$sortOrder];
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


    //region レコード種別
    /** 発注コメント */
    const RECORD_TYPE_COMMENT = '-1';
    /** 明細行 */
    const RECORD_TYPE_MEISAI = '0';
    /** 合計行 */
    const RECORD_TYPE_SUMMARY = '1';
    //endregion

    //region 明細画面表示用ロジック
    /**
     * 企業単位で改ページするか否かを返却する。
     *
     * @param string $sortOrder 表示順
     * @return bool 企業単位で改ページするか否か
     */
    public static function hasPageBreak_Kigyo(string $sortOrder): bool
    {
        switch ($sortOrder) {
            case Thr190Define::SORT_ORDER_KAMOKU_SHOKUZAI:
            case Thr190Define::SORT_ORDER_KAMOKU_SHIIRESAKI_SHOKUZAI:
            case Thr190Define::SORT_ORDER_KAMOKU_SHIIRESAKI_DAIBUNRUI_SHOKUZAI:
            case Thr190Define::SORT_ORDER_KAMOKU_SHIIRESAKI_DAIBUNRUI_CHUBUNRUI_SHOKUZAI:
            case Thr190Define::SORT_ORDER_SHIIRESAKI_SHOKUZAI:
            case Thr190Define::SORT_ORDER_SHIIRESAKI_DAIBUNRUI_SHOKUZAI:
            case Thr190Define::SORT_ORDER_SHIIRESAKI_DAIBUNRUI_CHUBUNRUI_SHOKUZAI:
            case Thr190Define::SORT_ORDER_TENPO_SHOKUZAI:
            case Thr190Define::SORT_ORDER_TENPO_DAIBUNRUI_SHOKUZAI:
            case Thr190Define::SORT_ORDER_TENPO_DAIBUNRUI_CHUBUNRUI_SHOKUZAI:
            case Thr190Define::SORT_ORDER_TENPO_SHIIRESAKI:
            case Thr190Define::SORT_ORDER_SHIIRESAKI_TENPO:
            case Thr190Define::SORT_ORDER_SHOKUZAI_TENPO:
                return true;
            default:
                return false;
        }
    }

    /**
     * 店舗単位で改ページするか否かを返却する。
     *
     * @param string $sortOrder 表示順
     * @return bool 店舗単位で改ページするか否か
     */
    public static function hasPageBreak_Tenpo(string $sortOrder): bool
    {
        switch ($sortOrder) {
            case Thr190Define::SORT_ORDER_KAMOKU_SHOKUZAI:
            case Thr190Define::SORT_ORDER_KAMOKU_SHIIRESAKI_SHOKUZAI:
            case Thr190Define::SORT_ORDER_KAMOKU_SHIIRESAKI_DAIBUNRUI_SHOKUZAI:
            case Thr190Define::SORT_ORDER_KAMOKU_SHIIRESAKI_DAIBUNRUI_CHUBUNRUI_SHOKUZAI:
            case Thr190Define::SORT_ORDER_SHIIRESAKI_SHOKUZAI:
            case Thr190Define::SORT_ORDER_SHIIRESAKI_DAIBUNRUI_SHOKUZAI:
            case Thr190Define::SORT_ORDER_SHIIRESAKI_DAIBUNRUI_CHUBUNRUI_SHOKUZAI:
            case Thr190Define::SORT_ORDER_TENPO_SHOKUZAI:
            case Thr190Define::SORT_ORDER_TENPO_DAIBUNRUI_SHOKUZAI:
            case Thr190Define::SORT_ORDER_TENPO_DAIBUNRUI_CHUBUNRUI_SHOKUZAI:
            case Thr190Define::SORT_ORDER_TENPO_SHIIRESAKI:
                return true;
            default:
                return false;
        }
    }

    /**
     * 明細ヘッダのコードのラベルを返却する。
     *
     * @param string $sortOrder 表示順
     * @return string 明細ヘッダのコードのラベル
     */
    public static function getMeisaiHeaderLabel_Code(string $sortOrder): string
    {
        switch ($sortOrder) {
            case Thr190Define::SORT_ORDER_TENPO_SHIIRESAKI:
            case Thr190Define::SORT_ORDER_SHIIRESAKI:
                return '仕入先コード';
            case Thr190Define::SORT_ORDER_SHIIRESAKI_TENPO:
            case Thr190Define::SORT_ORDER_SHOKUZAI_TENPO:
                return '店舗コード';
            default:
                return '食材コード';
        }
    }


    /**
     * 明細ヘッダの名称のラベルを返却する。
     *
     * @param string $sortOrder 表示順
     * @return string 明細ヘッダの名称のラベル
     */
    public static function getMeisaiHeaderLabel_Name(string $sortOrder): string
    {
        switch ($sortOrder) {
            case Thr190Define::SORT_ORDER_TENPO_SHIIRESAKI:
            case Thr190Define::SORT_ORDER_SHIIRESAKI:
                return '仕入先名称';
            case Thr190Define::SORT_ORDER_SHIIRESAKI_TENPO:
            case Thr190Define::SORT_ORDER_SHOKUZAI_TENPO:
                return '店舗名称';
            default:
                return '食材名称';
        }
    }

    /**
     * 金額の整形処理。
     *
     * @param string|null $value       金額
     * @param bool        $displayZero true：ゼロは '0'、false：ゼロは ''（規定値：false）
     * @return string 整形済み文字列
     */
    public static function format0(?string $value, $displayZero = false): string
    {
        if (is_null($value) || $value === '') {
            return '';
        }
        if (abs($value) == 0 && !$displayZero) {
            return '';
        } else {
            return number_format((float)$value, 0, ".", ",");
        }
    }

    /**
     * 数量の整形処理。
     *
     * @param string|null $value       数量
     * @param bool        $displayZero true：ゼロは '0'、false：ゼロは ''（規定値：false）
     * @return string 整形済み文字列
     */
    public static function format3(?string $value, bool $displayZero = false): string
    {
        if (is_null($value) || $value === '') {
            return '';
        }
        if (abs($value) == 0 && !$displayZero) {
            return '';
        } else {
            return number_format_trim_zero($value, 3, true);
        }
    }
    //endregion
}
