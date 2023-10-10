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
     * 表示項目絞り込み用のをhidden要素を返却する
     *
     * @param array $column   [M_FDBﾏｽﾀ項目名管理]
     * @param bool  $isAlways true:表示制御しない／false:参照カラムで表示制御する
     * @return string hidden要素(HTML)
     */
    public static function getHiddenAsFilterColumns(array $column, bool $isAlways = false): string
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
        return join('', array_map(function ($name, $key) use ($column, $isAlways) {
            if ($isAlways) {
                $value = 1;
            } else {
                $value = $column[$name] ? 1 : 0;
            }
            $html = <<<HTML
<input type="hidden" class="filter-column-$key">
HTML;
            //対象外ならhiddenを生成しない
            return $value ? $html : '';
        }, $list, array_keys($list), array_values($list)));
    }

    /**
     * inputFormに含まれる名称かどうか判定
     *
     * TODO: 除外したいnameを精査
     *
     * @param string $name   パラメータ名
     * @return bool true:inputFormに含まれる／false:含まれない
     */
    public static function includeFormNameAsRequestData(string $name): bool
    {
        $nameList = ['aspitDummy', 'checkShiire', 'checkKigyo'];
        if (in_array($name, $nameList)) {
            return true;
        }
        $prefixList = ['fdbInput_'];
        foreach ($prefixList as $prefix) {
            if (strpos($name, $prefix) === 0) {
                return true;
            }
        }
        return false;
    }
}
