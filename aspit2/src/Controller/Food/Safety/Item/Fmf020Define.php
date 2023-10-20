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
    //region 利用機能モード定数
    /** 通常機能 */
    const MODE_NORMAL = '1';
    /** 閲覧機能 */
    const MODE_REFER = '2';
    /** 承認機能 */
    const MODE_SHONIN = '5';
    //endregion

    //region VIEWタイプ定数
    /** 参照画面 */
    const VIEW_TYPE_REFER = '1';
    /** 一時保存データ読込画面 */
    const VIEW_TYPE_TEMP = '2';
    /** 入力画面 */
    const VIEW_TYPE_INPUT = '3';
    /** 確認画面 */
    const VIEW_TYPE_CONFIRM = '4';
    /** 公開設定画面 */
    const VIEW_TYPE_PUBLISH = '5';
    /** 完了画面 */
    const VIEW_TYPE_COMPLETE = '9';
    //endregion

    //region 画面操作タイプ定数
    //TODO: COMMAND_PATTERN1 の方が良いか？
    //TODO: 定数じゃなくてベタ文字列のほうが何をしたか分かりやすいか。
    /** 複写登録／入力内容を修正 */
    const COMMAND_RETRY = '1';
    /** 次へ／内容を修正する */
    const COMMAND_NEXT = '2';
    /** 一時保存／確認 */
    const COMMAND_COMPLETE = '3';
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
                //常に表示する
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
     * @param string $name パラメータ名
     * @return bool true:inputFormに含まれる／false:含まれない
     */
    public static function includeFormNameAsRequestData(string $name): bool
    {
        $nameList = ['aspitDummy', 'checkShiire', 'checkKigyo'];
        if (in_array($name, $nameList)) {
            return true;
        }
        //・fdbInput_：入力画面のinput要素
        //・tempLoad_：一時保存データ読込画面のキー要素
        //・inputLoad_：ワーク登録後のキー項目
        $prefixList = ['fdbInput_', 'tempLoad_', 'inputLoad_'];
        foreach ($prefixList as $prefix) {
            if (strpos($name, $prefix) === 0) {
                return true;
            }
        }
        return false;
    }
}
