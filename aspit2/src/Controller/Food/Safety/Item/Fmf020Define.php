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

    /**
     * 表示項目絞り込みリストの取得処理
     *
     * @param array $requestData リクエストデータ
     * @return array 表示項目絞り込みリスト
     */
    public static function getFilterColumns(array $requestData): array
    {
        $labelList = [
            '業務用商品（基本）',
            '業務用商品（品質）',
            '家庭用商品（基本）',
            '家庭用商品（品質）',
            '酒類（基本）',
            '必須項目',
            'カテゴリーなし',
            'PITS標準項目',
        ];
        return array_map(function ($label, $index) use ($requestData) {
            $name = "filterColumn_$index";
            return [
                'name'    => $name,
                'label'   => $label,
                'checked' => $requestData[$name] ? 1 : 0,
            ];
        }, $labelList, range(1, count($labelList)));
    }

    /**
     * 画像情報のカテゴリCDリストの取得処理
     *
     * @return array 画像情報カテゴリCDリスト
     */
    public static function getCategoriesForImage(): array
    {
        return [
            'G01' => '外観情報',
            'G02' => '棚割画像(正面)',
            'G03' => '棚割画像(上面)',
            'G04' => '棚割画像(右側面)',
            'G05' => '棚割画像(左側面)',
            'G06' => '棚割画像(裏面)',
            'G07' => '棚割画像(底面)',
            'G08' => '高精細画像',
            'G09' => '製造工程図',
            'G10' => '品質規格と管理基準',
            'G11' => 'ケース外観画像',
            'G12' => '調理済み外観画像',
            'G13' => '原型バラ画像',
            'G99' => 'その他添付',
        ];
    }
}
