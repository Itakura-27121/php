<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Juchu\Item;

//インポート


/**
 * 「出荷確定一覧」画面の定義情報管理用アイテムクラス。
 *
 * インスタンス化はしない。
 *
 * @category Item
 * @version  Rev 19.3.19  No.18_015 軽減税率対応(s-57) 新規作成 by 川村
 */
class Tjf050Define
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
     * @param string $jishaDenpyoNumber 自社伝票番号
     * @return string 色クラス
     */
    public static function getColorClassForMeisaiRow(string $jishaDenpyoNumber): string
    {
        return ($jishaDenpyoNumber === '新規') ? 'tr-color-class-henpin' : '';
    }
    //endregion
}