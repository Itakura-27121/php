<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Safety\Item;

//インポート

/**
 * 「商品情報登録」画面用の定義情報管理用アイテムクラス。
 *
 * @category Item
 * @version  Rev 23.9.19  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 川村
 */
class Fmf020Define
{
    //region 遷移元定数
    /** メニュー */
    const FROM_PAGE_MENU = 'menu';
    /** 業者食材マスタ */
    const FROM_PAGE_TMF210 = 'tmf210';
    /** 企業食材マスタ */
    const FROM_PAGE_TMF430 = 'tmf430';
    /** 商品データ照会 */
    const FROM_PAGE_FMF050 = 'fmf050';
    //endregion

    //region VIEWタイプ定数
    /** 入力画面 */
    const VIEW_TYPE_INPUT = '0';
    /** 確認画面 */
    const VIEW_TYPE_CONFIRM = '1';
    /** 確認画面（入力後） */
    const VIEW_TYPE_RECONFIRM = '3';
    /** 公開設定画面 */
    const VIEW_TYPE_PUBLISH = '6';
    /** 完了画面 */
    const VIEW_TYPE_COMPLETE = '9';
    /** 一時保存データ読込画面 */
    const VIEW_TYPE_TEMP = '10';
    /** 承認画面 */
    const VIEW_TYPE_SHONIN = '20';
    //endregion

    /**
     * 遷移元が食材マスタ判定
     * TODO: サンプル関数
     *
     * @param string $from 遷移元
     * @return bool 食材マスタから遷移した場合true
     */
    public static function isFromTMF(string $from): bool
    {
        switch ($from) {
            case self::FROM_PAGE_TMF210:
            case self::FROM_PAGE_TMF430:
                return true;
            default:
                return false;
        }
    }
}
