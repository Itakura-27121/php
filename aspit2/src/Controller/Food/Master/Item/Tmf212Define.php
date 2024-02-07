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
 * @category Item
 * @version  Rev 23.6.20  V2A9-488 トーホー様買掛システム（1次フェーズ） 新規作成 by 川村
 * @version  Rev 24.2.6   V2A9-861 トーホー様買掛システム（2次フェーズ）（s-1263） by 川村
 */
class Tmf212Define
{
    //region 設定区分定数
    /** 設定無 */
    const SETTING_NOT_EXISTS = '0';
    /** 設定有 */
    const SETTING_EXISTS = '1';
    /** 追加 */
    const SETTING_ADD = '10';
    /** キャンセル */
    const SETTING_CANCEL = '11';
    /** 追加不可 */
    const SETTING_UNABLE_ADD = '19';
    /** 削除 */
    const SETTING_DELETE = '20';
    /** 削除可能 */
    const SETTING_DELETABLE = '21';
    /** 編集不可 */
    const SETTING_UNABLE_EDIT = '29';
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
            case Tmf212Define::SETTING_DELETABLE:
            case Tmf212Define::SETTING_UNABLE_EDIT:
                return true;
            default:
                return false;
        }
    }

    /**
     * 行ごとの設定区分により編集可能の判定を行う
     *
     * @param string $settingKubun 設定区分
     * @return bool 編集可能の場合true
     */
    public static function isEditableRow(string $settingKubun): bool
    {
        switch ($settingKubun) {
            case Tmf212Define::SETTING_UNABLE_ADD:
            case Tmf212Define::SETTING_UNABLE_EDIT:
                return false;
            default:
                return true;
        }
    }

    /**
     * 追加ボタン用の設定区分定数を返却する
     *
     * @param string $settingKubun 設定区分
     * @return string 設定区分定数
     */
    public static function getSettingForAdd(string $settingKubun): string
    {
        switch ($settingKubun) {
            case Tmf212Define::SETTING_ADD:
            case Tmf212Define::SETTING_CANCEL:
                return Tmf212Define::SETTING_ADD;
            case Tmf212Define::SETTING_DELETE:
            case Tmf212Define::SETTING_DELETABLE:
                return Tmf212Define::SETTING_DELETE;
            default:
                return Tmf212Define::SETTING_NOT_EXISTS;
        }
    }

    /**
     * キャンセルボタン用の設定区分定数を返却する
     *
     * @param string $settingKubun 設定区分
     * @return string 設定区分定数
     */
    public static function getSettingForCancel(string $settingKubun): string
    {
        switch ($settingKubun) {
            case Tmf212Define::SETTING_ADD:
            case Tmf212Define::SETTING_CANCEL:
                return Tmf212Define::SETTING_CANCEL;
            case Tmf212Define::SETTING_DELETE:
            case Tmf212Define::SETTING_DELETABLE:
                return Tmf212Define::SETTING_DELETABLE;
            default:
                return Tmf212Define::SETTING_NOT_EXISTS;
        }
    }

    /**
     * 日付をフォーマットする。
     *
     * @param string $value  日付
     * @param string $format フォーマット
     * @return string フォーマット後の日付
     */
    public static function getFormatDate(string $value, string $format): string
    {
        if ($value === '' || $value === '9999/99/99') {
            return '';
        } else {
            return date_create($value)->format($format);
        }
    }

    /**
     * 単価をフォーマットする。
     *
     * @param string $value    単価
     * @param bool   $separate カンマ区切り有無
     * @return string フォーマット後の単価
     */
    public static function getFormatTanka(string $value, bool $separate = false): string
    {
        $data = str_replace(',', '', $value);
        return is_numeric($data) ? number_format((float)$data, 2, '.', $separate ? ',' : '') : '';
    }

    /**
     * 業者項目と企業項目が異なることを表すClassを返す
     *
     * @param array|bool $diff      差異有り
     * @param bool       $isEnabled 差異クラス有効
     * @return string
     */
    public static function getClassShokuzaiCellChanged($diff, bool $isEnabled): string
    {
        if (!$isEnabled) {
            return '';
        }
        //配列に変換
        $diffs = is_array($diff) ? $diff : [$diff];
        return in_array(true, $diffs) ? 'shokuzai-cell-changed' : '';
    }
}
