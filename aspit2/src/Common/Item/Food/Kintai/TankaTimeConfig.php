<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Item\Food\Kintai;

//インポート


/**
 * [TMP_日別店舗別単価時間設定]のレコードデータのクラス。
 *
 * @category Item
 * @version  Rev 18.2.14 No.17_001 勤怠大改修PJ（s-682） 新規作成 by 力久
 */
class TankaTimeConfig
{
    /** @var string 適用区分 */
    private $applyKubun;
    /** @var string 適用区分名称 */
    private $applyKubunName;
    /** @var string 適用区分略称 */
    private $applyKubunAbbr;
    /** @var string 基本単価UP乗算係数 */
    private $baseTankaUpMul;
    /** @var string 基本単価UP加算係数 */
    private $baseTankaUpAdd;
    /** @var bool 特別単価UP適用 */
    private $isSpecialTankaUp;
    /** @var array [時間帯1～4]_開始時間 */
    private $timeRangeStart;
    /** @var array [時間帯1～4]_単価UP乗算係数 */
    private $timeRangeTankaUpMul;
    /** @var array [時間帯1～4]_単価UP加算係数 */
    private $timeRangeTankaUpAdd;
    /** @var array [時間帯1～4]_深夜区分 */
    private $timeRangeIsMidnight;
    /** @var array [時間帯1～4]_単価UP設定存在ﾌﾗｸﾞ */
    private $isExistTimeRangeTankaUpFlag;
    /** @var string 残業UP乗算係数 */
    private $overWorkTankaUpMul;
    /** @var string 残業UP加算係数 */
    private $overWorkTankaUpAdd;

    /**
     * コンストラクタ。
     *
     * @param array $item [TMP_日別店舗別単価時間設定]のレコードデータ
     */
    public function __construct(array $item = [])
    {
        if ($item) {
            $item += [
                '適用区分'          => '',
                '適用区分名'         => '',
                '適用区分略称'        => '',
                '設定単位情報'        => '',
                '基本単価UP乗算係数'    => '',
                '基本単価UP加算係数'    => '',
                '特別単価UP適用'      => '',
                '時間帯1_開始時間'     => '',
                '時間帯1_単価UP乗算係数' => '',
                '時間帯1_単価UP加算係数' => '',
                '時間帯1_深夜区分'     => '',
                '時間帯2_開始時間'     => '',
                '時間帯2_単価UP乗算係数' => '',
                '時間帯2_単価UP加算係数' => '',
                '時間帯2_深夜区分'     => '',
                '時間帯3_開始時間'     => '',
                '時間帯3_単価UP乗算係数' => '',
                '時間帯3_単価UP加算係数' => '',
                '時間帯3_深夜区分'     => '',
                '時間帯4_開始時間'     => '',
                '時間帯4_単価UP乗算係数' => '',
                '時間帯4_単価UP加算係数' => '',
                '時間帯4_深夜区分'     => '',
                '残業UP乗算係数'      => '',
                '残業UP加算係数'      => '',
            ];

            $this->applyKubun = $item['適用区分'];
            $this->applyKubunName = $item['適用区分名称'];
            $this->applyKubunAbbr = $item['適用区分略称'];
            $this->baseTankaUpMul = $item['基本単価UP乗算係数'];
            $this->baseTankaUpAdd = $item['基本単価UP加算係数'];
            $this->isSpecialTankaUp = boolval($item['特別単価UP適用']);
            for ($idx = 1; $idx <= 4; $idx++) {
                $this->timeRangeStart[$idx - 1] = $item["時間帯{$idx}_開始時間"];
                $this->timeRangeTankaUpMul[$idx - 1] = $item["時間帯{$idx}_単価UP乗算係数"];
                $this->timeRangeTankaUpAdd[$idx - 1] = $item["時間帯{$idx}_単価UP加算係数"];
                $this->timeRangeIsMidnight[$idx - 1] = boolval($item["時間帯{$idx}_深夜区分"]);
                if ($item["時間帯{$idx}_単価UP乗算係数"] !== '1' && $item["時間帯{$idx}_単価UP加算係数"] !== '0') {
                    $this->isExistTimeRangeTankaUpFlag[$idx - 1] = true;
                } else {
                    $this->isExistTimeRangeTankaUpFlag[$idx - 1] = false;
                }
            }
            $this->overWorkTankaUpMul = $item['残業UP乗算係数'];
            $this->overWorkTankaUpAdd = $item['残業UP加算係数'];
        }
    }

    /**
     * @return string 適用区分
     */
    public function getApplyKubun(): string
    {
        return $this->applyKubun;
    }

    /**
     * @return string 適用区分名称
     */
    public function getApplyKubunName(): string
    {
        return $this->applyKubunName;
    }

    /**
     * @return string 適用区分略称
     */
    public function getApplyKubunAbbr(): string
    {
        return $this->applyKubunAbbr;
    }

    /**
     * @return array [時間帯1～4]_開始時間
     */
    public function getTimeRangeStart(): array
    {
        return $this->timeRangeStart;
    }

    /**
     * @param string $tankaUpKubun 単価UP区分(0:基本設定に準拠 1:単価UP適用 2:単価UP適用しない)
     * @return array [時間帯1～4]_単価UP設定存在ﾌﾗｸﾞ
     */
    public function getIsExistTimeRangeTankaUpFlag(string $tankaUpKubun): array
    {
        if ($tankaUpKubun === '1' || ($tankaUpKubun === '0' && $this->isSpecialTankaUp)) {
            return $this->isExistTimeRangeTankaUpFlag;
        } else {
            return [false, false, false, false];
        }
    }

    /**
     * @return string 基本単価UP乗算係数
     */
    public function getBaseTankaUpMul(): string
    {
        return $this->baseTankaUpMul;
    }

    /**
     * @return string 基本単価UP加算係数
     */
    public function getBaseTankaUpAdd(): string
    {
        return $this->baseTankaUpMul;
    }

    /**
     * 基本単価のUP分を計算
     *
     * @param string $tanka 計算単価
     * @return string
     */
    public function calculateBaseTankaUpTanka(string $tanka): string
    {
        return bcadd(bcmul($tanka, $this->baseTankaUpMul), $this->baseTankaUpAdd);
    }

    /**
     * @return string 残業UP乗算係数
     */
    public function getOverWorkTankaUpMul(): string
    {
        return $this->overWorkTankaUpMul;
    }

    /**
     * @return string 残業UP加算係数
     */
    public function getOverWorkTankaUpAdd(): string
    {
        return $this->overWorkTankaUpAdd;
    }

    /**
     * 残業単価のUP分を計算
     *
     * @param string $tanka 計算単価
     * @return string
     */
    public function calculateOverTimeWorkUpTanka(string $tanka): string
    {
        return bcadd(bcmul($tanka, $this->overWorkTankaUpMul), $this->overWorkTankaUpAdd);
    }


    /**
     * @param int $index インデックス
     * @return string 時間帯{$idx}_乗算係数
     */
    public function getTimeRangeTankaUpMul(int $index): string
    {
        return $this->timeRangeTankaUpMul[$index];
    }

    /**
     * @param int $index インデックス
     * @return string 時間帯{$idx}_加算係数
     */
    public function getTimeRangeTankaUpAdd(int $index): string
    {
        return $this->timeRangeTankaUpAdd[$index];
    }

    /**
     * 時間帯のUP分を計算
     *
     * @param int    $index インデックス(単価時間帯{$index})
     * @param string $tanka 計算単価
     * @return string
     */
    public function calculateTimeRangeUpTanka(int $index, string $tanka): string
    {
        return bcadd(bcmul($tanka, $this->timeRangeTankaUpMul[$index]), $this->timeRangeTankaUpAdd[$index]);
    }

    /**
     * 残業単価のUP分を取得
     *
     * @param string $baseTanka 基本単価
     * @return string 残業単価のUP分
     */
    public function getOvertimeWorkUpTanka(string $baseTanka): string
    {
        //基本単価が"0" ⇒ 残業代は"0"
        If (bccomp($baseTanka, '0') === 0) {
            return '0';
        }
        //基本単価UP設定を適用
        //・単価 ＝ 基本単価 * 基本単価UP乗算係数 + 基本単価UP加算係数
        $tempTanka = bcadd(bcmul($baseTanka, $this->baseTankaUpMul), $this->baseTankaUpAdd);
        //残業UP設定を適用：
        //・残業込み単価 ＝ 単価 * 残業UP乗算係数 + 残業UP加算係数
        $overWorkTanka = bcadd(bcmul($tempTanka, $this->overWorkTankaUpMul), $this->overWorkTankaUpAdd);
        //差額を返却
        return bcsub($overWorkTanka, $tempTanka);
    }

    /**
     * 人件費計算共通処理で利用する単価配列を取得
     *
     * @param string $baseTanka    基本単価(社員マスタ)
     * @param array  $tanka        単価1～4(社員マスタ)
     * @param string $tankaUpKubun 単価UP区分(0:基本設定に準拠 1:単価UP適用 2:単価UP適用しない)
     * @return array 単価配列(0:単価1, 1:単価2, 2:単価3, 3:単価4, 4:残業単価UP分)
     */
    public function getTankaArray(string $baseTanka, array $tanka, string $tankaUpKubun): array
    {
        $result = ['0', '0', '0', '0'];
        if (bccomp($tanka[0], '0') === 0 &&
            bccomp($tanka[1], '0') === 0 &&
            bccomp($tanka[2], '0') === 0 &&
            bccomp($tanka[3], '0') === 0) {
            //従業員別特定単価設定が存在しない場合 ⇒ 基本単価を元に各時間帯のUP設定から計算
            if (bccomp($baseTanka, '0') !== 0) {
                foreach ($result as $idx => $tempTanka) {
                    //基本単価UP設定を適用
                    //・単価 ＝ 基本単価 * 基本単価UP乗算係数 + 基本単価UP加算係数
                    $tempTanka = bcadd(bcmul($baseTanka, $this->baseTankaUpMul), $this->baseTankaUpAdd);
                    //単価UP設定を適用
                    //・単価 ＝ 単価 * 時間帯?_単価UP乗算係数 + 時間帯?_単価UP加算係数
                    $tempTanka = bcadd(bcmul($tempTanka, $this->timeRangeTankaUpMul[$idx]), $this->timeRangeTankaUpAdd[$idx]);
                    //※端数処理なし
                    $result[$idx] = $tempTanka;
                }
            }
        } else {
            //従業員別特定単価設定が存在する場合 ⇒ 各時間帯のUP設定は無視
            if ($tankaUpKubun === '1' || ($tankaUpKubun === '0' && $this->isSpecialTankaUp)) {
                //単価UP区分が適用 OR 単価UP区分が基本設定に準拠かつ特定単価UP区分が適用する の場合
                foreach ($result as $idx => $tempTanka) {
                    $tempTanka = $tanka[$idx];
                    if (bccomp($tempTanka, '0') !== 0) {
                        //基本単価UP設定を適用
                        //・単価 ＝ 基本単価 * 基本単価UP乗算係数 + 基本単価UP加算係数
                        $tempTanka = bcadd(bcmul($tempTanka, $this->baseTankaUpMul), $this->baseTankaUpAdd);
                    }
                    //※端数処理なし
                    $result[$idx] = $tempTanka;
                }
            } else {
                //社員マスタの単価1～4そのまま
                $result = $tanka;
            }
        }

        //残業単価UP分を取得
        $result[4] = $this->getOvertimeWorkUpTanka($baseTanka);

        //正常終了
        return $result;

    }

    /**
     * 深夜勤務時間を取得
     *
     * @param string $workTime1 単価1時間帯の勤務時間
     * @param string $workTime2 単価2時間帯の勤務時間
     * @param string $workTime3 単価3時間帯の勤務時間
     * @param string $workTime4 単価4時間帯の勤務時間
     * @return string 深夜勤務時間
     */
    public function getMidnightWorkTime(string $workTime1, string $workTime2, string $workTime3, string $workTime4): string
    {

        $time = '0';
        if ($this->timeRangeIsMidnight[0]) {
            $time = bcadd($time, $workTime1);
        }
        if ($this->timeRangeIsMidnight[1]) {
            $time = bcadd($time, $workTime2);
        }
        if ($this->timeRangeIsMidnight[2]) {
            $time = bcadd($time, $workTime3);
        }
        if ($this->timeRangeIsMidnight[3]) {
            $time = bcadd($time, $workTime4);
        }
        return $time;
    }

    /**
     * 深夜勤務時間を取得
     *
     * @param string $workTime1 単価1時間帯の勤務時間
     * @param string $workTime2 単価2時間帯の勤務時間
     * @param string $workTime3 単価3時間帯の勤務時間
     * @param string $workTime4 単価4時間帯の勤務時間
     * @return array 深夜勤務時間ﾘｽﾄ
     */
    public function getMidnightWorkTimeList(string $workTime1, string $workTime2, string $workTime3, string $workTime4): array
    {

        $time = [];
        if ($this->timeRangeIsMidnight[0]) {
            $time[0] = $workTime1;
        }
        if ($this->timeRangeIsMidnight[1]) {
            $time[1] = $workTime2;
        }
        if ($this->timeRangeIsMidnight[2]) {
            $time[2] = $workTime3;
        }
        if ($this->timeRangeIsMidnight[3]) {
            $time[3] = $workTime4;
        }
        return $time;
    }
}