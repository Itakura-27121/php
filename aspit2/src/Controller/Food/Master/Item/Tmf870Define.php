<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Item;

//インポート
use App\Common\Utility\DateTimeUtility;

/**
 * 「配送・締時間設定(基本)」画面の定義情報管理用アイテムクラス。
 *
 * インスタンス化はしない。
 *
 * TODO: 以下、要検討
 * TODO: getValid()～getErrorInvalidHolidays()について、ベタで書く方が誤解が少ないか？ べた書きを上回るメリットがある？
 * TODO: ※ただし、getErrorInvalidHolidays()については、getErrorMessage_InvalidHolidays(int $weekday)的なのが必要か。
 *
 * @category Item
 * @version  Rev 24.7.4   V2A9-516 配送締め時間設定の簡素化について（s-1231） 新規作成 by 川村
 */
class Tmf870Define
{
    /**
     * コンストラクタ
     */
    private function __construct()
    {
    }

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

    /** 通常受注 */
    const JUCHU_TYPE_NORMAL = '1';
    /** 即受け追加受注 */
    const JUCHU_TYPE_ADDITIONAL = '2';

    /**
     * 「値 => テキスト」の表示情報一覧の返却。
     *
     * @return array 「値 => テキスト」の一覧。
     */
    public static function getJuchuTypeList(): array
    {
        return [
            self::JUCHU_TYPE_NORMAL     => '通常受注',
            self::JUCHU_TYPE_ADDITIONAL => '即受け追加受注',
        ];
    }

    //endregion

    //region 祝祭日休業設定

    /** 通常受注 */
    const PUBLIC_HOLIDAY_NORMAL = '0';
    /** 即受け追加受注 */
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

    //region [WM_配送締時間基本設定].[参照区分]

    /** 企業 */
    const ROW_TYPE_KIGYO = '1';
    /** 営業所 */
    const ROW_TYPE_EIGYOSHO = '2';
    /** 店舗 */
    const ROW_TYPE_TENPO = '3';

    //endregion

    //region 結果タイプ
    /** 処理続行 */
    const RESULT_TYPE_VALID = '0';
    /** 確認 */
    const RESULT_TYPE_CONFIRM = '1';
    /** エラー */
    const RESULT_TYPE_ERROR = '9';

    /**
     * 処理続行の取得処理。
     *
     * @return array [結果タイプ, メッセージ]
     */
    public static function getValid(): array
    {
        return [self::RESULT_TYPE_VALID, ''];
    }

    /**
     * 確認・上位設定準拠メッセージの取得処理。
     *
     * @return array [結果タイプ, メッセージ]
     */
    public static function getConfirmOverwriteWithParent(): array
    {
        return [self::RESULT_TYPE_CONFIRM, "上位設定に準拠します。\nよろしいですか？"];
    }

    /**
     * 確認・発注締め警告メッセージの取得処理。
     *
     * @return array [結果タイプ, メッセージ]
     */
    public static function getConfirmIncompleteHacchu(): array
    {
        return [self::RESULT_TYPE_CONFIRM, "即受け追加受注設定を削除します。\nこの設定を削除すると発注入力済みのものが締められない可能性がありますがよろしいですか？"];
    }

    /**
     * エラー・休日設定不可メッセージの取得処理。
     *
     * TODO: 仮実装、エラー時に呼ぶ想定
     *
     * @param int $weekday 曜日
     * @return array [結果タイプ, メッセージ]
     */
    public static function getErrorInvalidHolidays(int $weekday): array
    {
        $s = DateTimeUtility::getWeekdayAbbrByWeekdayNumber((string)$weekday) . '曜日';
        return [self::RESULT_TYPE_ERROR, sprintf("%sは即受け追加受注が設定されています。\n通常受注は休日に設定できません。", $s)];
    }

    //TODO 追加予定

    //endregion
}
