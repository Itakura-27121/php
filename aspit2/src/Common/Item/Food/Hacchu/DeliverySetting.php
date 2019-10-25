<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Item\Food\Hacchu;

//インポート
use \App\Common\Utility\DateTimeUtility;


/**
 * 特定曜日の配送設定情報のクラス。
 *
 * HacchuDaoのselectDeliverySetting_Xxx()の戻り値用。
 *
 * @category Item
 * @version  Rev 18.1.23  No.17_086 発注支援機能改修(s-822) 新規作成 by 吉村
 */
class DeliverySetting
{
    /** @var string 曜日番号（1:日～7:土）。 */
    private $weekdayNumber;
    /** @var string リードタイム。 */
    private $leadTime;
    /** @var string[] 配送特殊休日情報（第何曜日）。 */
    private $deliveryHoliday;

    /**
     * コンストラクタ。
     *
     * @param string   $weekdayNumber   曜日番号（1:日～7:土）。
     * @param string   $leadTime        リードタイム。
     * @param string[] $deliveryHoliday 配送特殊休日情報（第何曜日）。
     */
    public function __construct(string $weekdayNumber, string $leadTime, array $deliveryHoliday)
    {
        $this->weekdayNumber = $weekdayNumber;
        $this->leadTime = $leadTime;
        $this->deliveryHoliday = $deliveryHoliday;
    }

    /**
     * @return string 曜日番号（1:日～7:土）。
     */
    public function getWeekdayNumber(): string
    {
        return $this->weekdayNumber;
    }

    /**
     * @return string リードタイム。
     */
    public function getLeadTime(): string
    {
        return $this->leadTime;
    }

    /**
     * @return string[] 配送特殊休日情報（第何曜日）。
     */
    public function getDeliveryHoliday(): array
    {
        return $this->deliveryHoliday;
    }

    /**
     * 通常の休日扱いか否か。
     *
     * @return bool 配送設定がない場合、通常の休日扱いでtrue。
     */
    public function isNormalHoliday():bool
    {
        return ($this->leadTime === '' || $this->leadTime === '-1');
    }

    /**
     * 指定納品日が配送特殊休日か否か。
     *
     * @param string $nouhinDate 納品日（yyyy/MM/dd）
     * @return bool 配送特殊休日の場合true。
     */
    public function isSpecialHoliday(string $nouhinDate):bool
    {
        if ($this->deliveryHoliday) {
            //配送特殊休日設定あり ＝＞ 納品日は配送特殊休日に該当するか？
            $monthWeekNumber = DateTimeUtility::getMonthWeekNumber(date_create($nouhinDate));
            if (in_array($monthWeekNumber, $this->deliveryHoliday)) {
                //納品日は配送特殊休日
                return true;
            }
        }
        return false;
    }

    /**
     * 納品日を元に、発注日を取得する。
     *
     * 配送不可の場合は、正常な結果の取得が保証されない。
     *
     * @param string $nouhinDate 納品日（yyyy/MM/dd）
     * @return string 発注日（yyyy/MM/dd）
     */
    public function getHacchuDateByNouhinDate(string $nouhinDate):string
    {
        if ($this->leadTime === '0') {
            return $nouhinDate;
        } else {
            return date_create($nouhinDate)->modify('-' . $this->leadTime . ' day')->format(DateTimeUtility::DATE);
        }
    }

}