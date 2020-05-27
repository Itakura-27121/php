<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum\Food\Hacchu;

use App\Common\Enum\BaseEnumTrait;

/**
 * [MNT_発注表示項目].[週間発注入力] = 0 の項目IDを定数化したクラス。
 *
 * @category Enum
 * @version  Rev 18.5.15  No.18_027 【ウオクニ】小分け可否設定、発注入力画面のPHP対応(s-845、s-857) 新規作成 by 松尾
 * @version  Rev 20.5.25  No.131 PHP発注画面への「お気に入り」機能と「単価」列の追加（s-1061） by 吉村
 */
class DailyShowItemID
{
    /* OB設定 */
    const OB_CONFIG = '1';
    /* 摘要 */
    const SUMMARY = '2';
    /* 食材コード */
    const SHOKUZAI_CODE = '3';
    /* 食材名【規格】 */
    const SHOKUZAI_NAME = '4';
    /* 納品日 */
    const NOUHIN_DATE = '5';
    /* 配送パターンCD */
    const HAISOU_PATTERN_CODE = '6';
    /* 配送パターン */
    const HAISOU_PATTERN = '7';
    /* 発注量 */
    const HACCHU_AMOUNT = '8';
    /* 発注締済量 */
    const HACCHU_SHIME_FINISHED_AMOUNT = '9';
    /* 合計発注量 */
    const TOTAL_HACCHU_AMOUNT = '10';
    /* 発注単位CD */
    const HACCHU_UNIT_CODE = '11';
    /* 発注単位 */
    const HACCHU_UNIT = '12';
    /* 入数 */
    const IRISU = '13';
    /* 単価 */
    const TANKA = '14';
    /* 発注単価 */
    const HACCHU_TANKA = '15';
    /* 金額 */
    const KINGAKU = '16';
    /* 前週実績 */
    const PREVIOUS_WEEK_AMOUNT = '17';
    /* 前回発注日 */
    const PREVIOUS_HACCHU_DATE = '18';
    /* 前回実績 */
    const PREVIOUS_AMOUNT = '19';
    /* 仕入先CD */
    const SHIIRESAKI_CODE = '20';
    /* 仕入先名 */
    const SHIIRESAKI_NAME = '21';
    /* 大分類CD */
    const DAIBUNRUI_CODE = '22';
    /* 大分類名 */
    const DAIBUNRUI_NAME = '23';
    /* 中分類CD */
    const CHUBUNRUI_CODE = '24';
    /* 中分類名 */
    const CHUBUNRUI_NAME = '25';
    /* 単位CD */
    const UNIT_CODE = '26';
    /* 単位 */
    const UNIT = '27';
    /* 自動計算分（発注単位） */
    const AUTO_CALCULATE_AMOUNT = '28';
    /* 棚卸数 */
    const TANAOROSHI_NUMBER = '29';
    /* 発注方法 */
    const HACCHU_METHOD = '30';
    /* 発注点 */
    const HACCHU_POINT = '31';
    /* 適正在庫 */
    const ZAIKO = '32';
    /* 定量数（発注単位） */
    const CONST_AMOUNT = '33';

    /**
     * 「値 => テキスト」の一覧の返却。
     *
     * ラジオボタンなどでHelperに渡す目的で使用可能。
     *
     * @return array 「値 => テキスト」の一覧。
     */
    public static function getList(): array
    {
        return [
            self::OB_CONFIG                    => 'OB設定',
            self::SUMMARY                      => '摘要',
            self::SHOKUZAI_CODE                => '食材コード',
            self::SHOKUZAI_NAME                => '食材名【規格】',
            self::NOUHIN_DATE                  => '納品日',
            self::HAISOU_PATTERN_CODE          => '配送パターンCD',
            self::HAISOU_PATTERN               => '配送パターン',
            self::HACCHU_AMOUNT                => '発注量',
            self::HACCHU_SHIME_FINISHED_AMOUNT => '発注締済量',
            self::TOTAL_HACCHU_AMOUNT          => '合計発注量',
            self::HACCHU_UNIT_CODE             => '発注単位CD',
            self::HACCHU_UNIT                  => '発注単位',
            self::IRISU                        => '入数',
            self::TANKA                        => '単価',
            self::HACCHU_TANKA                 => '発注単価',
            self::KINGAKU                      => '金額',
            self::PREVIOUS_WEEK_AMOUNT         => '前週実績',
            self::PREVIOUS_HACCHU_DATE         => '前回発注日',
            self::PREVIOUS_AMOUNT              => '前回実績',
            self::SHIIRESAKI_CODE              => '仕入先CD',
            self::SHIIRESAKI_NAME              => '仕入先名',
            self::DAIBUNRUI_CODE               => '大分類CD',
            self::DAIBUNRUI_NAME               => '大分類名',
            self::CHUBUNRUI_CODE               => '中分類CD',
            self::CHUBUNRUI_NAME               => '中分類名',
            self::UNIT_CODE                    => '単位CD',
            self::UNIT                         => '単位',
            self::AUTO_CALCULATE_AMOUNT        => '自動計算分（発注単位）',
            self::TANAOROSHI_NUMBER            => '棚卸数',
            self::HACCHU_METHOD                => '発注方法',
            self::HACCHU_POINT                 => '発注点',
            self::ZAIKO                        => '適正在庫',
            self::CONST_AMOUNT                 => '定量数（発注単位）',
        ];
    }

    /**
     * 項目IDからDescriptionValueを取得する。
     *
     * @param string $itemId 項目ID
     * @return string DescriptionValue
     */
    public static function getDescriptionValue(string $itemId): string
    {
        $descriptionValue = '';
        switch ($itemId) {
            case DailyShowItemID::SUMMARY              :
                $descriptionValue = 'description_summary';
                break;
            case DailyShowItemID::SHOKUZAI_CODE        :
                $descriptionValue = 'description_shokuzaiCode';
                break;
            case DailyShowItemID::SHOKUZAI_NAME        :
                $descriptionValue = 'description_shokuzaiName';
                break;
            case DailyShowItemID::NOUHIN_DATE          :
                $descriptionValue = 'description_nouhinDate';
                break;
            case DailyShowItemID::HAISOU_PATTERN          :
                $descriptionValue = 'description_haisouPattern';
                break;
            case DailyShowItemID::HACCHU_AMOUNT        :
                $descriptionValue = 'description_hacchuAmount';
                break;
            case DailyShowItemID::HACCHU_SHIME_FINISHED_AMOUNT:
                $descriptionValue = 'description_hacchuShimeFinishedAmount';
                break;
            case DailyShowItemID::TOTAL_HACCHU_AMOUNT  :
                $descriptionValue = 'description_totalHacchuAmount';
                break;
            case DailyShowItemID::HACCHU_UNIT          :
                $descriptionValue = 'description_hacchuUnit';
                break;
            case DailyShowItemID::IRISU                :
                $descriptionValue = 'description_irisu';
                break;
            case DailyShowItemID::TANKA                :
                $descriptionValue = 'description_tanka';
                break;
            case DailyShowItemID::HACCHU_TANKA         :
                $descriptionValue = 'description_hacchuTanka';
                break;
            case DailyShowItemID::KINGAKU              :
                $descriptionValue = 'description_kingaku';
                break;
            case DailyShowItemID::PREVIOUS_WEEK_AMOUNT :
                $descriptionValue = 'description_previousWeekAmount';
                break;
            case DailyShowItemID::PREVIOUS_HACCHU_DATE :
                $descriptionValue = 'description_previousHacchuDate';
                break;
            case DailyShowItemID::PREVIOUS_AMOUNT      :
                $descriptionValue = 'description_previousAmount';
                break;
            case DailyShowItemID::SHIIRESAKI_NAME      :
                $descriptionValue = 'description_shiiresakiName';
                break;
            case DailyShowItemID::DAIBUNRUI_NAME       :
                $descriptionValue = 'description_daibunruiName';
                break;
            case DailyShowItemID::CHUBUNRUI_NAME       :
                $descriptionValue = 'description_chubunruiName';
                break;
            case DailyShowItemID::UNIT                 :
                $descriptionValue = 'description_unit';
                break;
            case DailyShowItemID::AUTO_CALCULATE_AMOUNT:
                $descriptionValue = 'description_autoCalculateAmount';
                break;
            case DailyShowItemID::TANAOROSHI_NUMBER    :
                $descriptionValue = 'description_tanaoroshiNumber';
                break;
            case DailyShowItemID::HACCHU_METHOD        :
                $descriptionValue = 'description_hacchuMethod';
                break;
            case DailyShowItemID::HACCHU_POINT         :
                $descriptionValue = 'description_hacchuPoint';
                break;
            case DailyShowItemID::ZAIKO                :
                $descriptionValue = 'description_zaiko';
                break;
            case DailyShowItemID::CONST_AMOUNT         :
                $descriptionValue = 'description_constAmount';
                break;
        }
        return $descriptionValue;
    }

    /**
     * 出力用の項目名を取得する。
     *
     * @param string $itemId     項目ID
     * @param string $columnName 項目名
     * @param bool   $isTablet   タブレットの場合true
     * @return string 出力用の項目名
     */
    public static function getColumnName(string $itemId, string $columnName, bool $isTablet): string
    {
        switch ($itemId) {
            case DailyShowItemID::HACCHU_SHIME_FINISHED_AMOUNT:
                return $isTablet ? "発注\n締済量" : '発注締済量';
            case DailyShowItemID::HAISOU_PATTERN:
                return $isTablet ? "配送\nパターン" : '配送パターン';
            default:
                return $columnName;
        }
    }

    /**
     * 明細表のセルIDを取得する。
     *
     * @param null|string $itemId    項目ID
     * @param null|string $rowNumber 行番号
     * @return string セルID
     */
    public static function getCellId(?string $itemId, ?string $rowNumber)
    {
        switch ($itemId) {
            case DailyShowItemID::KINGAKU:
                return 'totalHacchuKingaku_' . $rowNumber;
            case DailyShowItemID::TOTAL_HACCHU_AMOUNT:
                return 'totalHacchuAmount_' . $rowNumber . '_01';
            case DailyShowItemID::HACCHU_SHIME_FINISHED_AMOUNT:
                return 'idHacchuShimezumiAmount_' . $rowNumber;
            default:
                return '';
        }
    }

    //getValueList()とgetTextList()とgetReverseList()を追加

    use BaseEnumTrait;
}
