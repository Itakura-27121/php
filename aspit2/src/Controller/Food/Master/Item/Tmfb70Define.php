<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Item;

//インポート

/**
 * 「配送部門用配送・締時間設定(基本)」画面の定義情報管理用アイテムクラス。
 *
 * インスタンス化はしない。
 *
 * @category Item
 * @version  Rev 24.8.21  V2A9-516 配送締め時間設定の簡素化について（s-1231） 新規作成 by 伊藤
 */
class Tmfb70Define
{
    /**
     * コンストラクタ
     */
    private function __construct()
    {
    }

    //region 配送設定

    /** 設定 */
    const HAISOU_SETTING_EXISTS = '1';
    /** 未設定 */
    const HAISOU_SETTING_NOT_EXISTS = '2';
    /** 全て */
    const HAISOU_SETTING_ALL = '3';

    /**
     * 「値 => テキスト」の表示情報一覧の返却。
     *
     * @return array 「値 => テキスト」の一覧。
     */
    public static function getHaisouSettingList(): array
    {
        return [
            self::HAISOU_SETTING_EXISTS     => '設定',
            self::HAISOU_SETTING_NOT_EXISTS => '未設定',
            self::HAISOU_SETTING_ALL        => '全て',
        ];
    }

    //endregion

    //region 検索条件

    /** 配送 */
    const SEARCH_TYPE_HAISOU = '1';
    /** 締時間 */
    const SEARCH_TYPE_SHIME_TIME = '2';

    /**
     * 「値 => テキスト」の検索条件一覧の返却。
     *
     * @return array 「値 => テキスト」の一覧。
     */
    public static function getSearchTypeList(): array
    {
        return [
            self::SEARCH_TYPE_HAISOU     => '配送',
            self::SEARCH_TYPE_SHIME_TIME => '締時間',
        ];
    }

    //endregion

    //region 表示情報

    /** 通常発注 */
    const HACCHU_TYPE_NORMAL = '1';
    /** 即受け追加発注 */
    const HACCHU_TYPE_ADDITIONAL = '2';

    /**
     * 「値 => テキスト」の表示情報一覧の返却。
     *
     * @return array 「値 => テキスト」の一覧。
     */
    public static function getHacchuTypeList(): array
    {
        return [
            self::HACCHU_TYPE_NORMAL     => '通常発注',
            self::HACCHU_TYPE_ADDITIONAL => '即受け追加発注',
        ];
    }

    //endregion

    //region 祝祭日休業設定

    /** 通常 */
    const PUBLIC_HOLIDAY_NORMAL = '0';
    /** 休日 */
    const PUBLIC_HOLIDAY_HOLIDAY = '1';

    /**
     * 「値 => テキスト」の祝祭日休業設定一覧の返却。
     *
     * @return array 「値 => テキスト」の一覧。
     */
    public static function getPublicHolidayList(): array
    {
        return [
            self::PUBLIC_HOLIDAY_NORMAL  => '通常',
            self::PUBLIC_HOLIDAY_HOLIDAY => '休日',
        ];
    }

    //endregion

    //region [WM_配送部門用配送締時間基本設定].[参照区分]

    /** 基本設定 */
    const ROW_TYPE_BASIC = '1';
    /** 地区 */
    const ROW_TYPE_CHIKU = '2';
    /** 店舗 */
    const ROW_TYPE_TENPO = '3';

    //endregion

    //region 更新前チェックにおける結果タイプ

    /** 処理続行 */
    const RESULT_TYPE_VALID = '0';
    /** 確認 */
    const RESULT_TYPE_CONFIRM = '1';
    /** エラー（ダイアログで表示する場合） */
    const RESULT_TYPE_ERROR_ALERT = '8';
    /** エラー */
    const RESULT_TYPE_ERROR = '9';

    //endregion

    //region 更新前チェックにおける結果タイプのエラー種別

    /** 締時間によるエラー */
    const ERROR_TYPE_SHIME_TIME = '1';
    /** リードタイムによるエラー */
    const ERROR_TYPE_LEAD_TIME = '2';
    /** ピッキング日によるエラー */
    const ERROR_TYPE_PICKING = '3';

    //endregion
}
