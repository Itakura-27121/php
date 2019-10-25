<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Juchu\Item;

//インポート


/**
 * 「未出荷一覧」画面の定義情報管理用アイテムクラス。
 *
 * インスタンス化はしない。
 *
 * @category Item
 * @version  Rev 19.3.25  No.18_015 軽減税率対応(s-57) 新規作成　by 川村
 */
class Tjf040Define
{
    //region 明細表示用情報取得
    /**
     * 自社伝票番号の文字位置クラスを返却する
     *
     * @param string $jishaDenpyoNumber 自社伝票番号
     * @return string 文字位置クラス
     */
    public static function getTableCellClassForJishaDenpyoNumber(string $jishaDenpyoNumber): string
    {
        return ($jishaDenpyoNumber === '新規') ? 'table-cell-center' : 'table-cell-right';
    }

    /**
     * 行の色クラスを返却する
     *
     * @param string $uriageDate        売上日
     * @param string $kaikakeShimeDate  買掛締日
     * @param string $jishaDenpyoNumber 自社伝票番号
     * @return string 色クラス
     */
    public static function getColorClassForMeisaiRow(string $uriageDate, string $kaikakeShimeDate, string $jishaDenpyoNumber): string
    {
        if ($uriageDate <= $kaikakeShimeDate) {
            return 'tr-color-class-kaikake-shime';
        } elseif ($jishaDenpyoNumber === '新規') {
            return 'tr-color-class-henpin';
        } else {
            return '';
        }
    }
    //endregion
}