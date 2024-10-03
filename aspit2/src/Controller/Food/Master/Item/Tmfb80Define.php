<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Item;

//インポート

/**
 * 「配送部門用配送・締時間設定(臨時)」画面の定義情報管理用アイテムクラス。
 *
 * インスタンス化はしない。
 *
 * @category Item
 * @version  Rev 24.10.1  V2A9-516 配送締め時間設定の簡素化について（s-1231） 新規作成 by 伊藤
 */
class Tmfb80Define
{
    /**
     * コンストラクタ
     */
    private function __construct()
    {
    }

    //region 設定操作

    /** 休日 */
    const OPERATION_HOLIDAY = '1';
    /** 追加配送 */
    const OPERATION_HAISOU = '2';
    /** 締時間 */
    const OPERATION_SHIME_TIME = '3';

    /**
     * 「値 => テキスト」の表示情報一覧の返却。
     *
     * @return array 「値 => テキスト」の一覧。
     */
    public static function getOperationList123(): array
    {
        return [
            self::OPERATION_HOLIDAY    => '休日',
            self::OPERATION_HAISOU     => '追加配送',
            self::OPERATION_SHIME_TIME => '締時間',
        ];
    }

    /**
     * 「値 => テキスト」の表示情報一覧の返却。
     *
     * @return array 「値 => テキスト」の一覧。
     */
    public static function getOperationList12(): array
    {
        return [
            self::OPERATION_HOLIDAY => '休日',
            self::OPERATION_HAISOU  => '追加配送',
        ];
    }

    //region 表示区分

    /** 地区のみ表示 */
    const SELECTION_FILTER_CHIKU = '1';
    /** 全て */
    const SELECTION_FILTER_ALL = '9';

    /**
     * 「値 => テキスト」の表示情報一覧の返却。
     *
     * @return array 「値 => テキスト」の一覧。
     */
    public static function getSelectionFilterList(): array
    {
        return [
            self::SELECTION_FILTER_ALL   => '全て',
            self::SELECTION_FILTER_CHIKU => '地区のみ表示',
        ];
    }
    //endregion

    //region TODO なにかしら追加予定
    //endregion

    //region 参照区分

    /** 地区 */
    const ROW_TYPE_CHIKU = '1';
    /** 店舗 */
    const ROW_TYPE_TENPO = '2';

    //endregion

    //region カレンダー・設定対象選択テーブルの読込タイプ

    /** 明細画面 */
    const LOAD_TYPE_MEISAI = '1';
    /** レイヤ */
    const LOAD_TYPE_LAYER = '2';

    //endregion

    //region 更新前チェックにおける結果タイプ

    /** 処理続行 */
    const RESULT_TYPE_VALID = '0';
    /** 確認 */
    const RESULT_TYPE_CONFIRM = '1';
    /** エラー */
    const RESULT_TYPE_ERROR = '9';

    //endregion
}
