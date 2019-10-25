<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Item\Food\Kintai;

//インポート


/**
 * [MNT_月別所定時間所定日数初期値]のパターンデータクラス。
 *
 * @category Item
 * @version  Rev 18.2.14 No.17_001 勤怠大改修PJ（s-682） 新規作成 by 力久
 */
class FixedTimePerMonthInitializeValue
{


    /** @var string 日数。 */
    private $dayCount;
    /** @var string 所定時間。 */
    private $fixedTime;
    /** @var string 所定日数。 */
    private $fixedDayCount;
    /** @var string 所定時間限度。 */
    private $limitFixedTime;
    /** @var string 所定日数限度。 */
    private $limitFixedDayCount;


    /**
     * コンストラクタ。
     * @param array $parameter       リクエストデータ
     *                               ['dayCount'            =>'日数',
     *                               'fixedTime'            =>'所定時間',
     *                               'fixedDayCount'        =>'所定日数',
     *                               'limitFixedTime'       =>'所定時間限度',
     *                               'limitFixedDayCount'   =>'所定日数限度',
     *                               ]
     */
    public function __construct(array $parameter = [])
    {
        if ($parameter) {
            $parameter += [
                '日数'     => '',
                '月所定時間'   => '',
                '月所定日数'   => '',
                '月所定時間限度' => '',
                '月所定日数限度' => '',
            ];
            $this->dayCount = $parameter['日数'];
            $this->fixedTime = $parameter['月所定時間'];
            $this->fixedDayCount = $parameter['月所定日数'];
            $this->limitFixedTime = $parameter['月所定時間限度'];
            $this->limitFixedDayCount = $parameter['月所定日数限度'];
        }
    }


    /**
     * @return string 日数
     */
    public function getDayCount(): string
    {
        return $this->dayCount;
    }

    /**
     * @return string 所定時間
     */
    public function getFixedTime(): string
    {
        return $this->fixedTime;
    }

    /**
     * @return string 所定日数
     */
    public function getFixedDayCount(): string
    {
        return $this->fixedDayCount;
    }

    /**
     * @return string 所定時間限度
     */
    public function getLimitFixedTime(): string
    {
        return $this->limitFixedTime;
    }

    /**
     * @return string 所定日数限度
     */
    public function getLimitFixedDayCount(): string
    {
        return $this->limitFixedDayCount;
    }


}