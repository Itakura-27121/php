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
 * TODO: 各〇〇情報をアイテムクラス化する場合、そっちに移動する関数があると思う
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
    /** 入力画面（更新） */
    const VIEW_TYPE_UPDATE = '1';
    /** 確認画面 */
    const VIEW_TYPE_CONFIRM = '2';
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

    //region 表示項目絞り込み定数
    /** 表示項目絞り込み：業務用商品（基本） */
    const FILTER_GYOMU_BASE = '1';
    /** 表示項目絞り込み：業務用商品（品質） */
    const FILTER_GYOMU_QUALITY = '2';
    /** 表示項目絞り込み：家庭用商品（基本） */
    const FILTER_HOME_BASE = '3';
    /** 表示項目絞り込み：家庭用商品（品質） */
    const FILTER_HOME_QUALITY = '4';
    /** 表示項目絞り込み：酒類（基本） */
    const FILTER_LIQUOR_BASE = '5';
    /** 表示項目絞り込み：必須項目 */
    const FILTER_REQUIRED = '6';
    /** 表示項目絞り込み：カテゴリーなし */
    const FILTER_NONE = '7';
    /** 表示項目絞り込み：PITS標準項目 */
    const FILTER_PITS = '8';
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

    /**
     * 表示項目絞り込みリストの取得処理
     *
     * @param array $requestData リクエストデータ
     * @return array 表示項目絞り込みリスト
     */
    public static function getCheckFilterValues(array $requestData): array
    {
        //表示項目絞り込み定数 => 表示ラベル
        $list = [
            self::FILTER_GYOMU_BASE    => '業務用商品（基本）',
            self::FILTER_GYOMU_QUALITY => '業務用商品（品質）',
            self::FILTER_HOME_BASE     => '家庭用商品（基本）',
            self::FILTER_HOME_QUALITY  => '家庭用商品（品質）',
            self::FILTER_LIQUOR_BASE   => '酒類（基本）',
            self::FILTER_REQUIRED      => '必須項目',
            self::FILTER_NONE          => 'カテゴリーなし',
            self::FILTER_PITS          => 'PITS標準項目',
        ];
        //チェックボックスに必要な値に変換
        return array_map(function ($label, $key) use ($requestData) {
            $fieldName = "checkFilter_$key";
            return [
                'fieldName' => $fieldName,
                'label'     => $label,
                'value'     => $key,
                'checked'   => $requestData[$fieldName] ? 1 : 0,
            ];
        }, $list, array_keys($list), array_values($list));
    }

    /**
     * 表示項目絞り込みリストの隠し要素取得処理
     *
     * @param array $column [M_FDBﾏｽﾀ項目名管理]
     * @return array 表示項目絞り込みリスト
     */
    public static function getHiddenFilterValues(array $column): array
    {
        //表示項目絞り込み定数 => 参照カラム名
        $list = [
            self::FILTER_GYOMU_BASE    => '業務用商品_基本',
            self::FILTER_GYOMU_QUALITY => '業務用商品_品質',
            self::FILTER_HOME_BASE     => '家庭用商品_基本',
            self::FILTER_HOME_QUALITY  => '家庭用商品_品質',
            self::FILTER_LIQUOR_BASE   => '酒類_基本',
            self::FILTER_REQUIRED      => '必須項目',
            self::FILTER_NONE          => 'カテゴリーなし',
            self::FILTER_PITS          => 'PITS標準項目',
        ];
        //表示項目の絞り込みの隠し項目に変換
        return array_map(function ($name, $key) use ($column) {
            return [
                'key'   => $key,
                'value' => $column[$name],
            ];
        }, $list, array_keys($list), array_values($list));
    }
}
