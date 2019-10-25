<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Item\Food\Kintai;

//インポート


/**
 * 打刻データクラス。
 *
 * ﾀｲﾑﾚｺｰﾀﾞｰの人件費計算用。
 *
 * @category Item
 * @version  Rev 18.2.14 No.17_001 勤怠大改修PJ（s-682） 新規作成 by 益田
 */
class DakokuData
{

    /** @var string 企業CD。 */
    private $kigyoCode;
    /** @var string 社員CD。 */
    private $employeeCode;
    /** @var string 年月日(YYYY/MM/DD)。 */
    private $nengappi;
    /** @var string 打刻区分。 */
    private $dakokuKubun;
    /** @var string 打刻時間。 */
    private $dakokuTime;
    /** @var string まるめ時間。 */
    private $roundTime;
    /** @var string カウント1。 */
    private $count1;
    /** @var string カウント2。 */
    private $count2;
    /** @var string カウント3。 */
    private $count3;

    /** @var string 打刻店舗CD。 */
    private $dakokuTenpoCode;
    /** @var string 所属店舗CD。 */
    private $tenpoCode;
    /** @var string 所属部署CD。 */
    private $bushoCode;

    /** @var string 変更前部署CD。 */
    private $beforeBushoCode;
    /** @var string 休憩支援時間。 */
    private $restMinuteSumMinutes;
    /** @var string 移動後部署CD。 */
    private $changeBushoCode;
    /** @var string 日付切り替え時間。 */
    private $switchTime;
    /** @var string 日付切り替え区分。 */
    private $switchKubun;

    /** @var string ユーザーID。 */
    private $userId;

    /**
     * コンストラクタ。
     *
     * @param array $requestData     リクエストデータ
     *                               [
     *                               'kigyoCode'             =>'企業CD',
     *                               'employeeCode'          =>'社員CD',
     *                               'nengappi'              =>'年月日',
     *                               'dakokuKubun'           =>'打刻区分 1：出勤、2：退勤、3：入店、4：出店、5：休憩開始、6：休憩終了、7：休憩（分数指定）、8：カウント1、9：カウント2、10：カウント3',
     *                               'dakokuTime'            =>'打刻時間',
     *                               'roundTime'             =>'まるめ時間',
     *                               'count1'                =>'カウント1',
     *                               'count2'                =>'カウント2',
     *                               'count3'                =>'カウント3',
     *                               'dakokuTenpoCode'       =>'打刻店舗CD',
     *                               'tenpoCode'             =>'所属店舗CD',
     *                               'bushoCode'             =>'所属部署CD',
     *                               'beforeBushoCode'       =>'変更前部署CD',
     *                               'restMinuteSumMinutes'  =>'休憩支援時間',
     *                               'changeBushoCode'       =>'移動後部署CD',
     *                               'switchTime'            =>'日付切り替え時間',
     *                               'switchKubun'           =>'日付切り替え区分',
     *                               'userId'                =>'ユーザーID',
     *                               ]
     */
    public function __construct(array $requestData = [])
    {
        if ($requestData) {
            $requestData += [
                'kigyoCode'            => '',
                'employeeCode'         => '',
                'nengappi'             => '',
                'dakokuKubun'          => '',
                'dakokuTime'           => '',
                'roundTime'            => '',
                'count1'               => '',
                'count2'               => '',
                'count3'               => '',
                'dakokuTenpoCode'      => '',
                'tenpoCode'            => '',
                'bushoCode'            => '',
                'beforeBushoCode'      => '',
                'restMinuteSumMinutes' => '',
                'changeBushoCode'      => '',
                'switchTime'           => '',
                'switchKubun'          => '',
                'userID'          => '',
            ];
            $this->kigyoCode = $requestData['kigyoCode'];
            $this->employeeCode = $requestData['employeeCode'];
            $this->nengappi = $requestData['nengappi'];
            $this->dakokuKubun = $requestData['dakokuKubun'];
            $this->dakokuTime = $requestData['dakokuTime'];
            $this->roundTime = $requestData['roundTime'];
            $this->count1 = $requestData['count1'];
            $this->count2 = $requestData['count2'];
            $this->count3 = $requestData['count3'];

            $this->dakokuTenpoCode = $requestData['dakokuTenpoCode'];
            $this->tenpoCode = $requestData['tenpoCode'];
            $this->bushoCode = $requestData['bushoCode'];
            $this->beforeBushoCode = $requestData['beforeBushoCode'];

            $this->restMinuteSumMinutes = $requestData['restMinuteSumMinutes'];
            $this->changeBushoCode = $requestData['changeBushoCode'];
            $this->switchTime = $requestData['switchTime'];
            $this->switchKubun = $requestData['switchKubun'];

            $this->userId = $requestData['userId'];
        }
    }

    /**
     * @return string 企業CD
     */
    public function getKigyoCode(): string
    {
        return $this->kigyoCode;
    }

    /**
     * @param string $kigyoCode 企業CD 企業CD
     */
    public function setKigyoCode(string $kigyoCode): void
    {
        $this->kigyoCode = $kigyoCode;
    }

    /**
     * @return string 社員CD
     */
    public function getEmployeeCode(): string
    {
        return $this->employeeCode;
    }

    /**
     * @param string $employeeCode 社員CD
     */
    public function setEmployeeCode(string $employeeCode): void
    {
        $this->employeeCode = $employeeCode;
    }

    /**
     * @return string 年月日（yyyy/MM/dd）
     */
    public function getNengappi(): string
    {
        return $this->nengappi;
    }

    /**
     * @return int 年月日（ﾀｲﾑｽﾀﾝﾌﾟ）
     */
    public function getNengappiToDate(): int
    {
        return strtotime($this->nengappi);
    }

    /**
     * @param string $nengappi 年月日（yyyy/MM/dd）
     */
    public function setNengappi(string $nengappi): void
    {
        $this->nengappi = $nengappi;
    }

    /**
     * @return string 打刻区分
     */
    public function getDakokuKubun(): string
    {
        return $this->dakokuKubun;
    }

    /**
     * @param string $dakokuKubun 打刻区分
     */
    public function setDakokuKubun(string $dakokuKubun): void
    {
        $this->dakokuKubun = $dakokuKubun;
    }

    /**
     * @return string 打刻時間（yyyy/MM/dd hh:ii:ss）
     */
    public function getDakokuTime(): string
    {
        return $this->dakokuTime;
    }

    /**
     * @return string 打刻時間（yyyy/MM/dd hh:ii）
     */
    public function getDakokuTimeWithoutSec(): string
    {
        return substr($this->dakokuTime, 0, 16);
    }

    /**
     * @return string 打刻時間（hh:ii）
     */
    public function getDakokuTimeOnlyTime(): string
    {
        return substr($this->dakokuTime, 11, 5);
    }

    /**
     * @return int 打刻時間（ﾀｲﾑｽﾀﾝﾌﾟ）
     */
    public function getDakokuTimeToDate(): int
    {
        return strtotime($this->dakokuTime);
    }

    /**
     * @param string $dakokuTime （yyyy/MM/dd）
     */
    public function setDakokuTime(string $dakokuTime): void
    {
        $this->dakokuTime = $dakokuTime;
    }

    /**
     * @return string まるめ時間
     */
    public function getRoundTime(): string
    {
        return $this->roundTime;
    }

    /**
     * @param string $roundTime まるめ時間
     */
    public function setRoundTime(string $roundTime): void
    {
        $this->roundTime = $roundTime;
    }

    /**
     * @return string ｶｳﾝﾄ1
     */
    public function getCount1(): string
    {
        return $this->count1;
    }

    /**
     * @param string $count1 ｶｳﾝﾄ1
     */
    public function setCount1(string $count1): void
    {
        $this->count1 = $count1;
    }

    /**
     * @return string ｶｳﾝﾄ2
     */
    public function getCount2(): string
    {
        return $this->count2;
    }

    /**
     * @param string $count2 ｶｳﾝﾄ2
     */
    public function setCount2(string $count2): void
    {
        $this->count2 = $count2;
    }

    /**
     * @return string ｶｳﾝﾄ3
     */
    public function getCount3(): string
    {
        return $this->count3;
    }

    /**
     * @param string $count3 ｶｳﾝﾄ3
     */
    public function setCount3(string $count3): void
    {
        $this->count3 = $count3;
    }

    /**
     * @return string 打刻店舗CD
     */
    public function getDakokuTenpoCode(): string
    {
        return $this->dakokuTenpoCode;
    }

    /**
     * @param string $dakokuTenpoCode 打刻店舗CD
     */
    public function setDakokuTenpoCode(string $dakokuTenpoCode): void
    {
        $this->dakokuTenpoCode = $dakokuTenpoCode;
    }

    /**
     * @return string 所属店舗CD
     */
    public function getTenpoCode(): string
    {
        return $this->tenpoCode;
    }

    /**
     * @param string $tenpoCode 所属店舗CD
     */
    public function setTenpoCode(string $tenpoCode): void
    {
        $this->tenpoCode = $tenpoCode;
    }

    /**
     * @return string 所属部署CD
     */
    public function getBushoCode(): string
    {
        return $this->bushoCode;
    }

    /**
     * @param string $bushoCode 所属部署CD
     */
    public function setBushoCode(string $bushoCode): void
    {
        $this->bushoCode = $bushoCode;
    }

    /**
     * @return string 変更前部署CD
     */
    public function getBeforeBushoCode(): string
    {
        return $this->beforeBushoCode;
    }

    /**
     * @param string $beforeBushoCode 変更前部署CD
     */
    public function setBeforeBushoCode(string $beforeBushoCode): void
    {
        $this->beforeBushoCode = $beforeBushoCode;
    }

    /**
     * @return string 休憩支援時間
     */
    public function getRestMinuteSumMinutes(): string
    {
        return $this->restMinuteSumMinutes;
    }

    /**
     * @param string $restMinuteSumMinutes 休憩支援時間
     */
    public function setRestMinuteSumMinutes(string $restMinuteSumMinutes): void
    {
        $this->restMinuteSumMinutes = $restMinuteSumMinutes;
    }

    /**
     * @return string 移動後部署CD
     */
    public function getChangeBushoCode(): string
    {
        return $this->changeBushoCode;
    }

    /**
     * @param string $changeBushoCode 移動後部署CD
     */
    public function setChangeBushoCode(string $changeBushoCode): void
    {
        $this->changeBushoCode = $changeBushoCode;
    }

    /**
     * @return string 日付切り替え時間
     */
    public function getSwitchTime(): string
    {
        return $this->switchTime;
    }

    /**
     * @param string $switchTime 日付切り替え時間
     */
    public function setSwitchTime(string $switchTime): void
    {
        $this->switchTime = $switchTime;
    }

    /**
     * @return string 日付切り替え区分
     */
    public function getSwitchKubun(): string
    {
        return $this->switchKubun;
    }

    /**
     * @param string switchKubun 日付切り替え区分
     */
    public function setSwitchKubun(string $switchKubun): void
    {
        $this->switchKubun = $switchKubun;
    }

    /**
     * @return string ユーザーID
     */
    public function getUserId(): string
    {
        return $this->userId;
    }

    /**
     * @param string userId ユーザーID
     */
    public function setUserId(string $userId): void
    {
        $this->userId = $userId;
    }


}