<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Item\Food\Kintai;

//インポート
use App\Common\Item\Food\Master\ShainMaster;
use App\Common\Utility\DateTimeUtility;

/**
 * 社員情報クラス。
 *
 * BaseKintaiDao->selectShainInfo()の戻りデータ。
 * 共通処理がASP⇒PHP⇒.netと変わったため、PHPで使われない項目をRev 19.11.6で最小化した。
 *
 * @category Item
 * @version  Rev 18.2.14 No.17_001 勤怠大改修PJ（s-682） 新規作成 by 力久
 * @version  Rev 19.11.6 保守対応・メンバを最小化 by 吉村
 */
class ShainSetting extends ShainMaster
{

    //region 定数
    /** 新旧インデックス　新 */
    private const INDEX_NEW = 1;
    /** 新旧インデックス　旧 */
    private const INDEX_OLD = 0;
    //endregion

    //region メンバ変数
    //M_社員のデータ(年月日によって変動する値はPrivateとしておいてプロパティからアクセスする)
    /** @var string 企業CD。 */
    Public $kigyoCode;                      //企業CD
    /** @var string 社員CD。 */
    Public $shainCode;                      //社員CD
    /** @var string 表示用社員CD。 */
    Public $shainCodeForDisplay;            //表示用社員CD
    /** @var string 氏名。 */
    Public $shainName;                      //氏名
    /** @var string 社員区分(0:社員 1:パート 2:アルバイト)。 */
    Public $shainKubun;                     //社員区分(0:社員 1:パート 2:アルバイト)
    /** @var string 給与区分(0:月給 1:日給 2:時給)。 */
    Public $salaryKubun;                    //給与区分(0:月給 1:日給 2:時給)

    /** @var array 基本開始時間[0～7]。 */
    Private $baseTimeStart;                 //基本開始時間[0～7]
    /** @var array 基本終了時間[0～7]。 */
    Private $baseTimeEnd;                   //基本終了時間[0～7]
    /** @var array 休憩開始時間[0～7]。 */
    Private $restTimeStart;                 //休憩開始時間[0～7]
    /** @var array 休憩終了時間[0～7]。 */
    Private $restTimeEnd;                   //休憩終了時間[0～7]
    /** @var array ＦＣ店舗設定。 */
    Public $fcTenpoSetting;                 //ＦＣ店舗設定

    /** @var array 店舗CD。 */
    Private $tenpoCode;                     //店舗CD
    /** @var array 部署CD。 */
    Private $bushoCode;                     //部署CD
    /** @var string 休憩時間まるめ分。 */
    Private $restRoundMin;                  //休憩時間まるめ分
    /** @var string 休憩時間まるめ区分(0:前後 1:前 2:後)。 */
    Private $restRoundKubun;                //休憩時間まるめ区分(0:前後 1:前 2:後)
    /** @var array 勤怠確認区分()。 */
    Private $kintaiValidateKubun;           //勤怠確認区分()
    /** @var string 勤怠応援区分(0:最新応援ﾃﾞｰﾀ優先 1:勤怠休憩含 2:前応援込 3:後応援込)。 */
    Private $kintaiOuenKubun;               //勤怠応援区分(0:最新応援ﾃﾞｰﾀ優先 1:勤怠休憩含 2:前応援込 3:後応援込)

    /** @var string 所定時間。 */
    Private $fixedTime; //所定時間


//その他
    /** @var string 基準日。 */
    Public $baseDate;                       //基準日
    /** @var bool 休日ﾌﾗｸﾞ。 */
    Public $baseDateHolidayFlag;            //基準日の祝祭日ﾌﾗｸﾞ(0:祝祭日ではない、1:祝祭日)

    /** @var string 新店舗開始日。 */
    Private $newTenpoStartYMD;
    //endregion

    /**
     * コンストラクタ。
     *
     * @param array $shainSetting BaseKintaiDao->selectShainInfo()のSQL実行結果データまたは、空
     */
    public function __construct(array $shainSetting = [])
    {
        if ($shainSetting) {
            $this->kigyoCode = $shainSetting["企業CD"];
            $this->shainCode = $shainSetting["社員CD"];
            $this->shainCodeForDisplay = $shainSetting["表示用社員CD"];
            $this->shainName = $shainSetting["氏名"];
            $this->shainKubun = $shainSetting["社員区分"];

            for ($idx = 0; $idx <= 7; $idx++) {
                $this->baseTimeStart[$idx] = $shainSetting["基本開始時間{$idx}"];
                $this->baseTimeEnd[$idx] = $shainSetting["基本終了時間{$idx}"];
                $this->restTimeStart[$idx] = $shainSetting["休憩開始時間{$idx}"];
                $this->restTimeEnd[$idx] = $shainSetting["休憩終了時間{$idx}"];
            }

            $this->tenpoCode[0] = $shainSetting["店舗CD"];
            $this->bushoCode[0] = $shainSetting["部署CD"];
            $this->kintaiValidateKubun[0] = $shainSetting["勤怠確認区分"];

            $this->tenpoCode[1] = $shainSetting["新店舗CD"];
            $this->bushoCode[1] = $shainSetting["新部署CD"];
            $this->kintaiValidateKubun[1] = $shainSetting["新勤怠確認区分"];

            $this->newTenpoStartYMD = $shainSetting['新店舗開始日'];

            $this->fixedTime = $shainSetting['所定時間'];

        }
    }

    /**
     * 勤怠基本情報を社員情報にセット
     *
     * @param KintaiMaster $kintaiMasterInfo 勤怠基本マスタ
     */
    public function setKintaiMasterColumn(KintaiMaster $kintaiMasterInfo)
    {
        If ($this->getShainKubun() === $this::SHAIN_KUBUN_SHAIN) {
            $this->kintaiOuenKubun = $kintaiMasterInfo->getByColName("勤怠応援区分");
        } else {
            $this->kintaiOuenKubun = $kintaiMasterInfo->getByColName("勤怠応援区分PA");
        }

        $this->restRoundMin = $kintaiMasterInfo->getByColName("休憩時間まるめ分");
        $this->restRoundKubun = $kintaiMasterInfo->getByColName("休憩時間まるめ区分");
    }

    /**
     * @return string 表示用社員CD
     */
    public function getShainCodeForDisplay(): string
    {
        return $this->shainCodeForDisplay;
    }

    /**
     * 基準日更新
     *
     * @param string $baseDate    基準日
     * @param bool   $holidayFlag 休日ﾌﾗｸﾞ
     * @param array  $kintaiMasterList
     */
    public function changeBaseDate(string $baseDate, bool $holidayFlag, array $kintaiMasterList)
    {
        $this->baseDate = $baseDate;

        $this->baseDateHolidayFlag = $holidayFlag;

        $this->setKintaiMasterColumn($kintaiMasterList[$this->getTenpoCode()]);
    }

    /**
     * @return int 新店舗開始日を加味したインデックス
     */
    private function getNewOldTenpoIndex(): int
    {
        if ($this->newTenpoStartYMD <= $this->baseDate) {
            return self::INDEX_NEW;
        } else {
            return self::INDEX_OLD;
        }
    }

    /**
     * @return int 曜日ごとのインデックス
     */
    private function getWeekDayIndex(): int
    {
        if ($this->baseDateHolidayFlag) {
            return 7;
        } else {
            return (int)DateTimeUtility::getWeekdayNumber(date_create($this->getBaseDate())) - 1;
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
     * @return string 氏名
     */
    public function getShainName(): string
    {
        return $this->shainName;
    }

    /**
     * @return string 社員区分
     */
    public function getShainKubun(): string
    {
        return $this->shainKubun;
    }

    /**
     * @return string 基本開始時間
     */
    public function getBaseTimeStart(): string
    {
        return $this->baseTimeStart[$this->getWeekDayIndex()];
    }

    /**
     * @return string 基本終了時間
     */
    public function getBaseTimeEnd(): string
    {
        return $this->baseTimeEnd[$this->getWeekDayIndex()];
    }

    /**
     * @return string 休憩開始時間
     */
    public function getRestTimeStart(): string
    {
        return $this->restTimeStart[$this->getWeekDayIndex()];
    }

    /**
     * @return string 休憩終了時間
     */
    public function getRestTimeEnd(): string
    {
        return $this->restTimeEnd[$this->getWeekDayIndex()];
    }

    /**
     * @return string 店舗CD
     */
    public function getTenpoCode(): string
    {
        return $this->tenpoCode[$this->getNewOldTenpoIndex()];
    }

    /**
     * @return string 部署CD
     */
    public function getBushoCode(): string
    {
        return $this->bushoCode[$this->getNewOldTenpoIndex()];
    }

    /**
     * @return string 休憩時間まるめ分
     */
    public function getRestRoundMin(): string
    {
        return $this->restRoundMin;
    }

    /**
     * @return string 休憩時間まるめ区分
     */
    public function getRestRoundKubun(): string
    {
        return $this->restRoundKubun;
    }

    /**
     * @return string 勤怠確認区分
     */
    public function getKintaiValidateKubun(): string
    {
        return $this->kintaiValidateKubun[$this->getNewOldTenpoIndex()];
    }

    /**
     * @return string 勤怠応援区分
     */
    public function getKintaiOuenKubun(): string
    {
        return $this->kintaiOuenKubun;
    }

    /**
     * @return string
     */
    public function getBaseDate(): string
    {
        return $this->baseDate;
    }


    /**
     * @return string 所定時間
     */
    public function getFixedTime(): string
    {
        return $this->fixedTime;
    }

}
