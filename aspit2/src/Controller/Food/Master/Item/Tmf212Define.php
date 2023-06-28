<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Item;

//インポート

/**
 * 「店舗毎単価設定（仕入先食材マスタ）」画面用の店舗毎単価情報のアイテムクラス。
 *
 * TODO: load_maisai、load_meisai_confirm で呼び出したい
 * TODO: HTMLクラス返却処理 などを定義する予定
 *
 * @category Item
 * @version  Rev 23.6.20  V2A9-488 トーホー様買掛システム（1次フェーズ） 新規作成 by 川村
 */
class Tmf212Define
{
    //region 設定区分定数
    /** 設定無 */
    const SETTING_NOT_EXISTS = '0';
    /** 設定有 */
    const SETTING_EXISTS = '1';
    /** 追加 */
    const SETTING_ADD = '2';
    /** キャンセル */
    const SETTING_CANCEL = '3';
    //endregion

    /**
     * 行ごとの設定区分により入力可能行の判定を行う
     *
     * @param string $settingKubun 設定区分
     * @return bool 入力可能行の場合true
     */
    public static function isEnabledRow(string $settingKubun): bool
    {
        switch ($settingKubun) {
            case Tmf212Define::SETTING_EXISTS:
            case Tmf212Define::SETTING_CANCEL:
                return true;
            default:
                return false;
        }
    }

    /**
     * 追加可能 or 設定無し の背景色CSSのclassを返す
     *
     * @param string $settingKubun 設定区分
     * @return string class or 空文字
     */
    public static function getDisabledRowClass(string $settingKubun): string
    {
        switch ($settingKubun) {
            case Tmf212Define::SETTING_NOT_EXISTS:
            case Tmf212Define::SETTING_ADD:
                return 'shokuzai-cell-delete';
            default:
                return '';
        }
    }
}
