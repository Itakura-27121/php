<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Item\Food\Kintai;

//インポート
use App\Common\Utility\NumberUtility;


/**
 * 人件費計算の戻り値クラス。
 *
 * KintaiDaoの人件費計算用。
 *
 * @category Item
 * @version  Rev 18.2.14 No.17_001 勤怠大改修PJ（s-682） 新規作成 by 力久
 */
class PersonalCostCalculateData
{

    /** @var string 人件費。 */
    private $personalCost;
    /** @var string 残業時間。 */
    private $overTimeWork;
    /** @var array 実労働時間。 [index0:単価1勤務時間
     *                            index1:単価2勤務時間
     *                            index2:単価3勤務時間
     *                            index3:単価4勤務時間
     *                            index4:単価5勤務時間
     *                           ]
     */
    private $workTime;
    /** @var array 残業時間。 [index0:単価1勤務時間
     *                            index1:単価2勤務時間
     *                            index2:単価3勤務時間
     *                            index3:単価4勤務時間
     *                            index4:単価5勤務時間
     *                           ]
     */
    private $overTimeWorkTime;
    /** @var array 深夜時間。 [index0:単価1勤務時間
     *                            index1:単価2勤務時間
     *                            index2:単価3勤務時間
     *                            index3:単価4勤務時間
     *                            index4:単価5勤務時間
     *                           ]
     */
    private $midnightWorkTime;

    /** @var array 深夜残業時間。 [index0:単価1勤務時間
     *                            index1:単価2勤務時間
     *                            index2:単価3勤務時間
     *                            index3:単価4勤務時間
     *                            index4:単価5勤務時間
     *                           ]
     */
    private $midnightOverTimeWorkTime;

    /**
     * コンストラクタ。
     *
     */
    public function __construct()
    {
        $this->personalCost = '0';
        $this->overTimeWork = '0';
        $this->workTime = ['0', '0', '0', '0', '0'];
        $this->overTimeWorkTime = ['0', '0', '0', '0', '0'];
        $this->midnightWorkTime = ['0', '0', '0', '0', '0'];
        $this->midnightOverTimeWorkTime = ['0', '0', '0', '0', '0'];
    }

    /**
     * @return string 人件費
     */
    public function getPersonalCost(): string
    {
        return $this->personalCost;
    }

    /**
     * @param string $personalCost 人件費
     */
    public function setPersonalCost(string $personalCost): void
    {
        $this->personalCost = $personalCost;
    }

    /**
     * 人件費の値に加算
     *
     * @param string $plusValue 加算値
     * @param int    $scale     有効桁数
     */
    public function plusPersonalCostValue(string $plusValue, int $scale = 4): void
    {
        $this->personalCost = bcadd($this->personalCost, $plusValue, $scale);
    }

    /**
     * 人件費の値に減算
     *
     * @param string $minusValue 減算値
     * @param int    $scale      有効桁数
     */
    public function minusPersonalCostValue(string $minusValue, int $scale = 4): void
    {
        $this->personalCost = bcsub($this->personalCost, $minusValue, $scale);
    }

    /**
     * 人件費の値を端数処理
     * @param int $hasuShoriMethod 端数処理方法（0(Floor):切捨て、1(Round):四捨五入、2(Ceiling): 切上げ）
     */
    public function roundPersonalCost(int $hasuShoriMethod): void
    {
        $this->personalCost = NumberUtility::calculateHasuByDigit($this->personalCost, 0, $hasuShoriMethod);
    }

    /**
     * @return string 残業時間
     */
    public function getOverTimeWork(): string
    {
        return $this->overTimeWork;
    }

    /**
     * @param string $overTimeWork 残業時間
     * @param bool   $roundFlag    端数処理ﾌﾗｸﾞ True : 端数処理を行う
     * @param int    $scale        有効桁数
     */
    public function setOverTimeWork(string $overTimeWork, bool $roundFlag = True, int $scale = 4): void
    {
        if ($roundFlag) {

            $tempValue = NumberUtility::calculateHasuByDigit($overTimeWork, $scale, NumberUtility::HASU_SHORI_METHOD_ROUND);
        } else {

            $tempValue = $overTimeWork;
        }


        $this->overTimeWork = $tempValue;
    }

    /**
     * 残業時間の値を端数処理
     * @param int $scale 有効桁数
     */
    public function roundOverTimeWork(int $scale = 4): void
    {
        $this->overTimeWork = NumberUtility::calculateHasuByDigit($this->overTimeWork, $scale, NumberUtility::HASU_SHORI_METHOD_ROUND);
    }

    /**
     * @return array 実労働時間
     */
    public function getWorkTime(): array
    {
        return $this->workTime;
    }

    /**
     * 実労働時間のインデックスの値を取得
     *
     * @param int $idx インデックス
     * @return string  実労働時間
     */
    public function getWorkTimeValue(int $idx): string
    {
        return $this->workTime[$idx];
    }

    /**
     * 実労働時間のインデックスの値に代入
     *
     * @param int    $idx      インデックス
     * @param string $workTime 実労働時間
     */
    public function setWorkTime(int $idx, string $workTime): void
    {
        $this->workTime[$idx] = $workTime;
    }

    /**
     * 実労働時間の値に加算
     *
     * @param int    $idx       インデックス
     * @param string $plusValue 加算値
     * @param bool   $roundFlag 端数処理ﾌﾗｸﾞ True : 端数処理を行う
     * @param int    $scale     有効桁数
     */
    public function plusWorkTimeValue(int $idx, string $plusValue, bool $roundFlag = True, int $scale = 4): void
    {

        if ($roundFlag) {

            $tempValue = bcadd($this->workTime[$idx], $plusValue, $scale + 1);

            $tempValue = NumberUtility::calculateHasuByDigit($tempValue, $scale, NumberUtility::HASU_SHORI_METHOD_ROUND);
        } else {

            $tempValue = bcadd($this->workTime[$idx], $plusValue, $scale);
        }

        $this->workTime[$idx] = $tempValue;

    }

    /**
     * 実労働時間の値に減算
     *
     * @param int    $idx        インデックス
     * @param string $minusValue 減算値
     * @param int    $scale      有効桁数
     */
    public function minusWorkTimeValue(int $idx, string $minusValue, int $scale = 4): void
    {
        $this->workTime[$idx] = bcsub($this->workTime[$idx], $minusValue, $scale);
    }

    /**
     * 実労働時間の値を端数処理
     *
     * @param int $idx   インデックス
     * @param int $scale 有効桁数
     */
    public function roundWorkTime(int $idx, int $scale = 4): void
    {
        $this->workTime[$idx] = NumberUtility::calculateHasuByDigit($this->workTime[$idx], $scale, NumberUtility::HASU_SHORI_METHOD_ROUND);
    }

    /**
     * @return array 残業時間
     */
    public function getOverTimeWorkTime(): array
    {
        return $this->overTimeWorkTime;
    }

    /**
     * 残業時間を取得
     *
     * @param int $index インデックス
     * @return string 残業時間
     */
    public function getOverTimeWorkTimeValue(int $index): string
    {
        return $this->overTimeWorkTime[$index];
    }

    /**
     * @param array $overTimeWorkTime 残業時間
     */
    public function setOverTimeWorkTime(array $overTimeWorkTime): void
    {
        $this->overTimeWorkTime = $overTimeWorkTime;
    }

    /**
     * @return array 深夜時間
     */
    public function getMidnightWorkTime(): array
    {
        return $this->midnightWorkTime;
    }

    /**
     * @param array $midnightWorkTime 深夜時間
     */
    public function setMidnightWorkTime(array $midnightWorkTime): void
    {
        $this->midnightWorkTime = $midnightWorkTime;
    }

    /**
     * @return array 深夜残業時間
     */
    public function getMidnightOverTimeWorkTime(): array
    {
        return $this->midnightOverTimeWorkTime;
    }

    /**
     * @param array $midnightOverTimeWorkTime 深夜残業時間
     */
    public function setMidnightOverTimeWorkTime(array $midnightOverTimeWorkTime): void
    {
        $this->midnightOverTimeWorkTime = $midnightOverTimeWorkTime;
    }

}