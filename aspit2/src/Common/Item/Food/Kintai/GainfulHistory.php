<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Item\Food\Kintai;

//インポート


/**
 * [B_日別有休消化F]のパターンデータクラス。
 *
 * @category Item
 * @version  Rev 18.2.14 No.17_001 勤怠大改修PJ（s-682） 新規作成 by 力久
 */
class GainfulHistory
{

    /**  付与区分*/
    /**  付与区分 調整*/
    public Const ADD_KUBUN_CONTROL = '1';
    /**  付与区分 消化*/
    public Const ADD_KUBUN_USING = '2';
    /**  付与区分 消化修正*/
    public Const ADD_KUBUN_USING_RETOUCH = '3';

    /**  処理ﾌﾗｸﾞ*/
    /**  処理ﾌﾗｸﾞ なし*/
    public Const SHORI_FLAG_NONE = '1';
    /**  処理ﾌﾗｸﾞ 消化*/
    public Const SHORI_FLAG_USING = '2';
    /**  処理ﾌﾗｸﾞ 復元*/
    public Const SHORI_FLAG_RECOVERY = '3';


    /** @var string 企業CD。 */
    private $kigyoCode;
    /** @var string 社員CD。 */
    private $employeeCode;
    /** @var string 年月日。 */
    private $nengappi;
    /** @var string 付与区分。 */
    private $addKubun;
    /** @var string 消化日。 */
    private $usingDate;
    /** @var string ﾕｰｻﾞID。 */
    private $userID;
    /** @var string 更新日付。 */
    private $updateDate;

    /**
     * @return string
     */
    public function getUserID(): string
    {
        return $this->userID;
    }

    /**
     * @param string $userID
     */
    public function setUserID(string $userID): void
    {
        $this->userID = $userID;
    }

    /**
     * @return string
     */
    public function getUpdateDate(): string
    {
        return $this->updateDate;
    }

    /**
     * @param string $updateDate
     */
    public function setUpdateDate(string $updateDate): void
    {
        $this->updateDate = $updateDate;
    }

    /**
     * コンストラクタ。
     * @param array $parameter       リクエストデータ
     *                               ['kigyoCode'      =>'企業CD',
     *                               'employeeCode'    =>'社員CD',
     *                               'nengappi'        =>'年月日',
     *                               'addKubun'        =>'付与区分',
     *                               'usingDate'       =>'消化日',
     *                               'userID'          =>'ﾕｰｻﾞID',
     *                               'updateDate'      =>'更新日付',
     *                               ]
     */
    public function __construct(array $parameter = [])
    {
        if ($parameter) {
            $parameter += [
                'kigyoCode'    => '0',
                'employeeCode' => '0',
                'nengappi'     => '',
                'addKubun'     => '',
                'usingDate'    => '',
                'userID'       => '',
                'updateDate'   => '',
            ];
            $this->kigyoCode = $parameter['kigyoCode'];
            $this->employeeCode = $parameter['employeeCode'];
            $this->nengappi = $parameter['nengappi'];
            $this->addKubun = $parameter['addKubun'];
            $this->usingDate = $parameter['usingDate'];
            $this->addKubun = $parameter['userID'];
            $this->usingDate = $parameter['updateDate'];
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
     * @param string $kigyoCode 企業CD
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
     * @return string 年月日
     */
    public function getNengappi(): string
    {
        return $this->nengappi;
    }

    /**
     * @param string $nengappi 年月日
     */
    public function setNengappi(string $nengappi): void
    {
        $this->nengappi = $nengappi;
    }

    /**
     * @return string 付与区分
     */
    public function getAddKubun(): string
    {
        return $this->addKubun;
    }

    /**
     * @param string $addKubun 付与区分
     */
    public function setAddKubun(string $addKubun): void
    {
        $this->addKubun = $addKubun;
    }

    /**
     * @return string 消化日
     */
    public function getUsingDate(): string
    {
        return $this->usingDate;
    }

    /**
     * @param string $usingDate 消化日
     */
    public function setUsingDate(string $usingDate): void
    {
        $this->usingDate = $usingDate;
    }


}