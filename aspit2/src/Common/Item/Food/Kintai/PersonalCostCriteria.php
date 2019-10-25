<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Item\Food\Kintai;

//インポート


/**
 * 人件費計算の抽出条件クラス。
 *
 * KintaiDaoの人件費計算用。
 *
 * @category Item
 * @version  Rev 18.2.14 No.17_001 勤怠大改修PJ（s-682） 新規作成 by 力久
 */
class PersonalCostCriteria
{
    /** 起動区分　勤怠 */
    public const EXE_START_KUBUN_KINTAI = '1';
    /** 起動区分　タイムレコーダー */
    public const EXE_START_KUBUN_TIME_RECORDER = '2';

    /** @var string 作成日時。 */
    private $createDateTime;
    /** @var string 企業CD。 */
    private $kigyoCode;
    /** @var string 社員CD。 */
    private $shainCode;
    /** @var string 店舗CD。 */
    private $tenpoCode;
    /** @var string 年月日(YYYY/MM/DD)。 */
    private $nengappi;
    /** @var string 打刻区分。 */
    private $dakokuKubun;
    /** @var string 打刻時間。 */
    private $dakokuTime;
    /** @var string まるめ時間。 */
    private $roundTime;
    /** @var string カウント。 */
    private $count;
    /** @var string 起動区分。 */
    private $exeStartKubun;

    /**
     * コンストラクタ。
     *
     * @param array $parameter       リクエストデータ
     *                               ['createDateTime'  =>'作成日時',
     *                               'kigyoCode'        =>'企業CD',
     *                               'shainCode'        =>'社員CD',
     *                               'tenpoCode'        =>'店舗CD',
     *                               'nengappi'         =>'年月日',
     *                               'dakokuKubun'      =>'打刻区分 1：出勤、2：退勤、3：入店、4：出店、5：休憩開始、6：休憩終了、7：休憩（分数指定）、8：カウント1、9：カウント2、10：カウント3',
     *                               'dakokuTime'       =>'打刻時間',
     *                               'roundTime'        =>'まるめ時間',
     *                               'count'            =>'カウント'
     *                               'exeStartKubun'    =>'起動区分']
     *                               ]
     */
    public function __construct(array $parameter = [])
    {
        if ($parameter) {
            $parameter += [
                'createDateTime' => '',
                'kigyoCode'      => '',
                'shainCode'      => '',
                'nengappi'       => '',
                'dakokuKubun'    => '',
                'dakokuTime'     => '',
                'roundTime'      => '',
                'count'          => '',
                'exeStartKubun'  => self::EXE_START_KUBUN_KINTAI,
            ];
            $this->createDateTime = $parameter['createDateTime'];
            $this->kigyoCode = $parameter['kigyoCode'];
            $this->shainCode = $parameter['shainCode'];
            $this->tenpoCode = $parameter['tenpoCode'];
            $this->nengappi = $parameter['nengappi'];
            $this->dakokuKubun = $parameter['dakokuKubun'];
            $this->dakokuTime = $parameter['dakokuTime'];
            $this->roundTime = $parameter['roundTime'];
            $this->count = $parameter['count'];
            $this->exeStartKubun = $parameter['exeStartKubun'];
        }
    }

    /**
     * @return string 作成日時
     */
    public function getCreateDateTime(): string
    {
        return $this->createDateTime;
    }

    /**
     * @param string $createDateTime 作成日時
     */
    public function setCreateDate(string $createDateTime): void
    {
        $this->createDateTime = $createDateTime;
    }

    /**
     * @return string 企業CD
     */
    public function getKigyoCode(): string
    {
        If ($this->kigyoCode === '' || is_null($this->kigyoCode)){
            return '0';
        }else{
            return $this->kigyoCode;
        }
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
    public function getShainCode(): string
    {
        If ($this->shainCode === '' || is_null($this->shainCode)){
            return '0';
        }else{
            return $this->shainCode;
        }
    }

    /**
     * @param string $shainCode 社員CD
     */
    public function setShainCode(string $shainCode): void
    {
        $this->shainCode = $shainCode;
    }

    /**
     * @return string 店舗CD
     */
    public function getTenpoCode(): string
    {
        If ($this->tenpoCode === '' || is_null($this->tenpoCode)){
            return '0';
        }else{
            return $this->tenpoCode;
        }
    }

    /**
     * @param string $tenpoCode 店舗CD
     */
    public function setTenpoCode(string $tenpoCode): void
    {
        $this->tenpoCode = $tenpoCode;
    }

    /**
     * @return string 年月日（yyyy/MM/dd）
     */
    public function getNengappi(): string
    {
        If (is_null($this->nengappi)){
            return '';
        }else{
            return $this->nengappi;
        }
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
        If ($this->dakokuKubun === '' || is_null($this->dakokuKubun)){
            return '0';
        }else{
            return $this->dakokuKubun;
        }
    }

    /**
     * @param string $dakokuKubun 打刻区分
     */
    public function setDakokuKubun(string $dakokuKubun): void
    {
        $this->dakokuKubun = $dakokuKubun;
    }

    /**
     * @return string 打刻時間（yyyy/MM/dd）
     */
    public function getDakokuTime(): string
    {
        If (is_null($this->dakokuTime)){
            return '';
        }else{
            return $this->dakokuTime;
        }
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
        If (is_null($this->roundTime)){
            return '';
        }else{
            return $this->roundTime;
        }
    }

    /**
     * @param string $roundTime まるめ時間
     */
    public function setRoundTime(string $roundTime): void
    {
        $this->roundTime = $roundTime;
    }

    /**
     * @return string ｶｳﾝﾄ
     */
    public function getCount(): string
    {
        If ($this->count === '' || is_null($this->count)){
            return '0';
        }else{
            return $this->count;
        }
    }

    /**
     * @param string $count ｶｳﾝﾄ
     */
    public function setCount(string $count): void
    {
        $this->count = $count;
    }

    /**
     * @return string 起動区分
     */
    public function getExeStartKubun(): string
    {
        If ($this->exeStartKubun === '' || is_null($this->exeStartKubun)){
            return '0';
        }else{
            return $this->exeStartKubun;
        }
    }

    /**
     * @param string $exeStartKubun 起動区分
     */
    public function setExeStartKubun(string $exeStartKubun): void
    {
        $this->exeStartKubun = $exeStartKubun;
    }


}