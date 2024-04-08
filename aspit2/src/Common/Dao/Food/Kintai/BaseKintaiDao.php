<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Dao\Food\Kintai;


//インポート
use App\Common\Dao\AspitStatement;
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Enum\ConnectionNo;
use App\Common\Exception\AspitDatabaseArgumentException;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Exception\AspitUnexpectedException;
use App\Common\Item\AspitItem;
use App\Common\Item\Food\Kintai\FixedTimePerMonthInitializeValue;
use App\Common\Item\Food\Kintai\PersonalCostCriteria;
use App\Common\Item\Food\Kintai\ShainSetting;
use App\Common\Utility\Food\GetsudoTrait;
use App\Common\Utility\Food\NendoTrait;

/**
 * 勤怠機能共通用のDAOクラス。
 *
 * 主にASPのfood\tb\common\vbs_common.aspからI/Fを変更して移植。
 *
 * @category DataAccessObject
 * @version  Rev 18.2.13  No.17_001 勤怠大改修PJ（s-682） 新規作成 by 力久
 * @version  Rev 19.11.6  保守対応・ShainSettingのメンバ最小化に合わせてselectShainInfo()を最小化 by 吉村
 * @version  Rev 20.2.10  保守対応・No.97 静脈認証で従業員が出てこない（help-5210） by 吉村
 * @version  Rev 20.5.12  No.112 テストデータ作成自動化 by 松尾
 * @version  Rev 24.4.8   V2A9-276 有休管理新機能の追加（s-1106） by 吉村
 */
abstract class BaseKintaiDao extends BaseAspitFoodDao
{
    //region 定数
    /** 勤務区分 欠勤 */
    public const WORK_KUBUN_ABSENCE = '5';

    /** 分類 使用しない */
    public const BUNRUI_UNUSED = '0';
    /** 分類 通常勤務 */
    public const BUNRUI_NORMAL = '1';
    /** 分類 休日出勤(加算有り) */
    public const BUNRUI_HOLIDAY_SHIFT = '2';
    /** 分類 休日出勤(加算無し) */
    public const BUNRUI_HOLIDAY_SHIFT_WITHOUT_PAY = '3';
    /** 分類 遅刻早退 */
    public const BUNRUI_LATE_EARLY = '4';
    /** 分類 休暇(有休・残管理有り) */
    public const BUNRUI_GAINFUL = '5';
    /** 分類 休暇(有休・残管理無し) */
    public const BUNRUI_GAINFUL_NO_REMAIN = '6';
    /** 分類 半日休暇(有休・残管理有り) */
    public const BUNRUI_HALF_GAINFUL = '7';
    /** 分類 半日休暇(有休・残管理無し) */
    public const BUNRUI_HALF_GAINFUL_NO_REMAIN = '8';
    /** 分類 欠勤 */
    public const BUNRUI_ABSENCE = '9';
    /** 分類 休暇(無給) */
    public const BUNRUI_HOLIDAY_WITHOUT_PAY = '10';
    /** 分類 休日 */
    public const BUNRUI_HOLIDAY = '11';

    /** その他変更ﾌﾗｸﾞ 対象の日数で日割 『勤怠入力』『応援入力』などで変更があったもしくは、ﾀｲﾑﾚｺｰﾀﾞｰで退勤された*/
    public const OTHER_CHANGE_FLAG_CHANGE = "1";

    /**  ﾀｲﾑﾚｺｰﾀﾞｰF */
    /**  処理ステータス　未処理*/
    public const TIME_RECORDER_SHORI_STATUS_NOT_FINISH = "0";
    /**  処理ステータス　エラー*/
    public const TIME_RECORDER_SHORI_STATUS_ERROR = "1";

    /** 従業員区分 社員 */
    public const EMPLOYEE_SHAIN = '0';
    /** 従業員区分 PA */
    public const EMPLOYEE_PA = '1';
    /** 従業員区分 全員 */
    public const EMPLOYEE_ALL = '2';
    //endregion

    //region 変数
    /** 祝祭日リスト  */
    private $publicHolidayCacheList = [];
    /** 祝祭日キャッシュフラグ True : キャッシュに保存したことがある  */
    private $publicHolidayCacheFlag = false;

    /** 月所定時間初期値  */
    protected $fixedTimeByMonthInitializeValue = [];

    /** @var string 制限ログオンキー。（通常は空文字・制限ログオンなし） */
    protected $_restrictedLogonKey = '';
    //endregion

    //region コンストラクタ
    /**
     * コンストラクタ。
     *
     * @param AspitItem $info Aspit基盤情報。
     */
    public function __construct(AspitItem $info)
    {
        parent::__construct($info, ConnectionNo::KINTAI);
    }
    //endregion

    /**
     * AspitIDの取得処理。
     *
     * タイムレコーダーが制限ログオン動作時に、制限ログオンIDを返却。
     *
     * @return string AspitID。
     */
    protected function getAspitID(): string
    {
        $aspitId = parent::getAspitID();
        if ($aspitId) {
            // AspitIDが取得できればそのまま返却する
            return $aspitId;
        } else {
            // 制限ログオン扱いで取得
            return $this->getAspitSession()->read($this->_restrictedLogonKey);
        }
    }

    /**
     * 制限ログオンキーのセット
     * BaseKintaiDao->_restrictedLogonKeyの値をセットする
     *
     * @param string $restrictedLogonKey 制限ログオンキー
     */
    public function setRestrictedLogonKey(string $restrictedLogonKey)
    {
        $this->_restrictedLogonKey = $restrictedLogonKey;
    }

    /**
     * $dateTimeFromと$dateTimeToの時刻の差を出す
     *
     * @param string $dateTimeFrom 時刻From
     * @param string $dateTimeTo   時刻To
     * @return string 時刻の差(10進数 有効桁数4)
     */
    protected function differentDateTime(string $dateTimeFrom, string $dateTimeTo): string
    {
        $difDate = date_diff(date_create($dateTimeTo), date_create($dateTimeFrom));

        $hour = bcadd(bcmul($difDate->format('%d'), '24'), $difDate->format('%h'));

        $minute = bcdiv($difDate->format('%i'), "60", 4);

        return bcadd($hour, $minute, 4);
    }

    /**
     * MNT_月別所定時間所定日数初期値を取得。
     *
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectMNTFixedTimeByMonthInitializeValue()
    {
        //MNT_月別所定時間所定日数初期値
        $sql = <<<SQL
SELECT [日数]
  , [月所定時間]
  , [月所定日数]
  , [月所定時間限度]
  , [月所定日数限度]
FROM [MNT_月別所定時間所定日数初期値]
ORDER BY [日数]
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $tempArrayList = $stmt->selectArrayData();
        $returnValue = [];
        foreach ($tempArrayList as $tempArrayKey) {
            $returnValue[$tempArrayKey['日数'] . '日'] = new FixedTimePerMonthInitializeValue($tempArrayKey);
        }

        $this->fixedTimeByMonthInitializeValue = $returnValue;

    }

    /**
     * 日数から所定時間の初期値を取得する
     *
     * @param string $dayCount 日数
     * @return string 所定時間
     */
    public function getFixedTimeInitializeValueUsingDayCount(string $dayCount): string
    {
        return $this->fixedTimeByMonthInitializeValue[$dayCount . '日']->getFixedTime();
    }

    /**
     * 祝祭日レコード存在チェック処理（祝祭日か否かの判定用）。
     *
     * @param string $targetDate 指定年月日（yyyy/MM/dd）
     * @return bool [M_祝祭日]にレコードが存在する場合true
     * @throws AspitDatabaseException DBエラー発生時
     */
    protected function selectExistPublicHoliday(string $targetDate): bool
    {
        $targetYear = date_create_immutable($targetDate)->format('Y');
        $key = 'Y' . $targetYear;
        if (array_key_exists($key, $this->publicHolidayCacheList)) {
            $publicHolidayList = $this->publicHolidayCacheList[$key];
        } else {
            //キャッシュ追加必要

            if ($this->publicHolidayCacheFlag) {
                //基準日の年の祝祭日キャッシュがなければキャッシュ更新（1年）
                $targetYearFrom = $targetYear;
                $targetYearTo = $targetYear;
            } else {
                //初回は祝祭日キャッシュ更新（5年）
                $targetYearFrom = bcsub($targetYear, "2", 0);
                $targetYearTo = bcadd($targetYear, "4", 0);
                $this->publicHolidayCacheFlag = true;
            }

            //SQL構築
            $sql = <<<SQL
SELECT [年月日] FROM [M_祝祭日] WITH(NOLOCK)
 WHERE [年月日] BETWEEN :targetDateF AND :targetDateT
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('targetDateF', $targetYearFrom . '/01/01');
            $stmt->bindStrValue('targetDateT', $targetYearTo . '/12/31');
            //１項目の全行取得
            $publicHolidayList = $stmt->selectFirstCol();
            //キャッシュに保持
            $targetYear = $targetYearFrom; //取得した年から
            $key = 'Y' . $targetYear;      //key用に文字列加工
            $tempList = [];
            $idx = 0;
            foreach ($publicHolidayList as $publicHoliday) {
                if ($key === 'Y' . date_create_immutable($publicHoliday)->format('Y')) {
                    $tempList[$idx] = $publicHoliday;
                    $idx = $idx + 1;
                } else {
                    $this->publicHolidayCacheList[$key] = $tempList;
                    $tempList = [];
                    $idx = 0; //初期化
                    $targetYear = bcadd($targetYear, "1", 0); //次の年へ
                    $key = 'Y' . $targetYear;
                }
            }
        }
        //キャッシュを元に判定
        return in_array($targetDate, $publicHolidayList);
    }

    //region M_社員

    /**
     * 社員情報取得。
     *
     * @param string $kigyoCode 企業CD。
     * @param string $shainCode 社員CD。
     * @return ShainSetting 社員情報。
     * @throws AspitDatabaseException
     */
    protected function selectShainInfo(string $kigyoCode, string $shainCode): ShainSetting
    {
        //SQL生成
        $sql = <<< SQL
SELECT
     [M_社員].[企業CD]
    ,[M_社員].[社員CD]
    ,[M_社員].[表示用社員CD]
    ,[M_社員].[氏名]
    ,[M_社員].[社員区分]

    ,[M_社員].[基本開始時間0]
    ,[M_社員].[基本終了時間0]
    ,[M_社員].[休憩開始時間0]
    ,[M_社員].[休憩終了時間0]

    ,[M_社員].[基本開始時間1]
    ,[M_社員].[基本終了時間1]
    ,[M_社員].[休憩開始時間1]
    ,[M_社員].[休憩終了時間1]

    ,[M_社員].[基本開始時間2]
    ,[M_社員].[基本終了時間2]
    ,[M_社員].[休憩開始時間2]
    ,[M_社員].[休憩終了時間2]

    ,[M_社員].[基本開始時間3]
    ,[M_社員].[基本終了時間3]
    ,[M_社員].[休憩開始時間3]
    ,[M_社員].[休憩終了時間3]

    ,[M_社員].[基本開始時間4]
    ,[M_社員].[基本終了時間4]
    ,[M_社員].[休憩開始時間4]
    ,[M_社員].[休憩終了時間4]

    ,[M_社員].[基本開始時間5]
    ,[M_社員].[基本終了時間5]
    ,[M_社員].[休憩開始時間5]
    ,[M_社員].[休憩終了時間5]

    ,[M_社員].[基本開始時間6]
    ,[M_社員].[基本終了時間6]
    ,[M_社員].[休憩開始時間6]
    ,[M_社員].[休憩終了時間6]

    ,[M_社員].[基本開始時間7]
    ,[M_社員].[基本終了時間7]
    ,[M_社員].[休憩開始時間7]
    ,[M_社員].[休憩終了時間7]

     --旧
    ,[M_社員].[店舗CD]
    ,[M_社員].[部署CD]
    ,CASE WHEN 旧店舗FC企業修正.[ＦＣ店舗設定] = 1
     THEN 旧店舗FC企業修正.[勤怠確認区分]
     ELSE 所属企業修正.[勤怠確認区分]
     END AS 勤怠確認区分
     --新
    ,[M_社員].[新店舗CD]
    ,[M_社員].[新部署CD]
    ,CASE WHEN 新店舗FC企業修正.[ＦＣ店舗設定] = 1
     THEN 新店舗FC企業修正.[勤怠確認区分]
     ELSE 所属企業修正.[勤怠確認区分]
     END AS 新勤怠確認区分

    ,[M_社員].[新店舗開始日]

    ,[M_社員].[所定時間]

  FROM [M_社員] WITH(NOLOCK)
  LEFT JOIN [M_店舗]
    AS 旧店舗 WITH(NOLOCK)
    ON 旧店舗.[企業CD] = [M_社員].[企業CD]
   AND 旧店舗.[店舗CD] = [M_社員].[店舗CD]
  LEFT JOIN [M_店舗]
    AS 新店舗 WITH(NOLOCK)
    ON 新店舗.[企業CD] = [M_社員].[企業CD]
   AND 新店舗.[店舗CD] = [M_社員].[新店舗CD]
  LEFT JOIN [M_企業修正]
    AS 所属企業修正 WITH(NOLOCK)
    ON 所属企業修正.[企業CD] = [M_社員].[企業CD]
  LEFT JOIN [M_企業修正]
    AS 旧店舗FC企業修正 WITH(NOLOCK)
    ON 旧店舗FC企業修正.[企業CD] = 旧店舗.[FCｵｰﾅｰ企業CD]
  LEFT JOIN [M_企業修正]
    AS 新店舗FC企業修正 WITH(NOLOCK)
    ON 新店舗FC企業修正.[企業CD] = 新店舗.[FCｵｰﾅｰ企業CD]

 WHERE [M_社員].[企業CD] = :kigyoCode
   AND [M_社員].[社員CD] = :shainCode
SQL;
        $TempTable = null;
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('shainCode', $shainCode);
        try {
            $TempTable = $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseException ($e->getMessage(), $e->getCode());
        }

        return new ShainSetting($TempTable);


    }
    //endregion

    /**
     * 時間丸め処理
     *
     * @param string $roundTime 丸める時間(hh:mm)
     * @param string $roundUnit 丸め単位
     * @param string $roundFlag 丸め方向(0:切上, 1:切捨)
     * @return string 丸めた時間(hh:mm)
     */
    protected function getRoundTime(string $roundTime, string $roundUnit, string $roundFlag): string
    {

        $roundTime = Trim($roundTime);
        if (mb_substr($roundTime, 0, 1, "UTF-8") === ":") {
            $roundTime = "0" . $roundTime;
        }
        if (mb_substr($roundTime, (1) * (-1), 1, "UTF-8") === ":") {
            $roundTime = $roundTime . "0";
        }

        $idx = mb_strpos($roundTime, ":");
        if ($idx !== 0) {
            if ($roundTime === '') {
                return '';
            } else {
                $roundTime = mb_substr($roundTime, 0, $idx, "UTF-8") . ":" . mb_substr($roundTime, (strlen($roundTime) - $idx - 1) * (-1), strlen($roundTime) - $idx, "UTF-8");
            }
        } else {

            switch (strlen($roundTime)) {
                case 0:
                    //入力無の場合は丸めない
                    return "";
                    break;
                case 1:
                case 2:
                    $roundTime = $roundTime . ":00";
                    break;
                case 3:
                    $roundTime = "0" . mb_substr($roundTime, 0, 1, "UTF-8") . ":" . mb_substr($roundTime, (2) * (-1), 2, "UTF-8");
                    break;
                case 4:
                    $roundTime = mb_substr($roundTime, 0, 2, "UTF-8") . ":" . mb_substr($roundTime, (2) * (-1), 2, "UTF-8");
                    break;
                default:
                    return "";
                    break;
            }
        }

        $tempTime = date("H:i", strtotime("{$roundTime}"));
        $hour = (mb_substr($roundTime, 0, 2, "UTF-8"));
        $Minute = (mb_substr($tempTime, (2) * (-1), 2, "UTF-8"));

        //丸め
        //(60 * $roundUnit) - 1
        $forLoopCount = (int)bcsub(bcdiv("60", $roundUnit, 0), "1", 0);
        for ($idx = 0; $idx <= $forLoopCount; $idx++) {

            //$idx * $roundUnit                                           ($idx * $roundUnit) + $roundUnit
            if ($Minute > bcmul((string)$idx, $roundUnit, 0) && $Minute < bcadd(bcmul((string)$idx, $roundUnit, 0), $roundUnit, 0)) {
                if ($roundFlag === "0") {
                    //($idx * $roundUnit) + $roundUnit
                    $Minute = bcadd(bcmul((string)$idx, $roundUnit, 0), $roundUnit, 0);
                } else {
                    //$idx * $roundUnit
                    $Minute = bcmul((string)$idx, $roundUnit, 0);
                }
                break;
            }
        }
        if ($Minute >= "60") {
            $Minute = "0";
            $hour = bcadd($hour, '1', 0);
            if ($hour >= "24") {
                $hour = bcsub($hour, "24", 0);
            }
        }

        return (substr("00" . $hour, -2, 2)) . ":" . (substr("00" . $Minute, -2, 2));
    }

    //region 所定時間　所定日数取得

    /**
     * 所定時間　所定日数取得関数
     *
     * @param string $kigyoCode                  企業CD
     * @param string $shainCode                  社員CD
     * @param string $tenpoCodeOld               旧店舗CD
     * @param string $tenpoCodeNew               新店舗CD
     * @param string $targetNenGetsudo           取得対象 (対象年度 or 対象月度)※$targetNendoFlagで決定
     * @param string $newTenpoStartYMD           新店舗開始日(社員マスタ系)
     * @param string $personalCostTotalStartDate 人件費累計開始日(勤怠基本マスタ系)
     * @param string $nendoFlag                  年度ﾌﾗｸﾞ(企業マスタ)
     * @param string $shimeDay                   締日(勤怠基本マスタ系)
     * @param string $getsudoFlag                月度ﾌﾗｸﾞ(勤怠基本マスタ系)
     * @param bool   $targetNendoFlag            取得対象が年度か月度か(True: 年度 False: 月度)
     * @return array 年月、月度、日数、従業員設定取得ﾌﾗｸﾞ、月所定時間、月所定日数
     * @throws AspitDatabaseException
     */
    public function getFixedTimeFixedDayCountAdditionShainTenpoGyotaiKigyo(string $kigyoCode,
                                                                           string $shainCode,
                                                                           string $tenpoCodeOld,
                                                                           string $tenpoCodeNew,
                                                                           string $targetNenGetsudo,
                                                                           string $newTenpoStartYMD,
                                                                           string $personalCostTotalStartDate,
                                                                           string $nendoFlag,
                                                                           string $shimeDay,
                                                                           string $getsudoFlag,
                                                                           bool   $targetNendoFlag): array
    {
        //新店舗開始日の月度を取得;
        if ($newTenpoStartYMD !== '9999/99/99' && $newTenpoStartYMD !== '') {
            $newTenpoStartNenGetsudo = $this->getGetsudo($newTenpoStartYMD, $shimeDay, $getsudoFlag);
        } else {
            $newTenpoStartNenGetsudo = '9999/99';
        }

        //初期値取得
        $this->selectMNTFixedTimeByMonthInitializeValue();

        //従業員設定取得ﾌﾗｸﾞ初期化('1'の場合、[M_従業員別月別所定時間所定日数設定]から値を取得)
        $shainSettingFlag = '1';
        //返り値用変数初期化
        $returnList = [];
        //取得対象が年度か月度か
        if ($targetNendoFlag) { //年度の場合
            //対象年度取得
            $targetNendo = $targetNenGetsudo;
            $targetYear = $targetNenGetsudo;
            //年度の開始月度を取得
            $nendoStartGetsudo = $this->getNendoGetsudoByNendoForKintai($targetNendo, $personalCostTotalStartDate, $nendoFlag)['from'];
            $idxGetsudo = intval(substr($nendoStartGetsudo, -2));
            //旧店舗使用ﾌﾗｸﾞ初期化
            $oldTenpoFlag = '1';
            //初期化
            $oldIdx = 0;
            $newIdx = 0;
            $oldTenpoGetsudoList = [];
            $newTenpoGetsudoList = [];
            for ($idx = 0; $idx < 12; $idx++) { //12回ループ

                //対象年月取得
                $tempYearMonth = $targetYear . '/' . str_pad(strval($idxGetsudo), 2, '0', STR_PAD_LEFT);
                //対象年月度取得
                $tempNenGetsudo = $targetNendo . '/' . str_pad(strval($idxGetsudo), 2, '0', STR_PAD_LEFT);
                $tempTermRange = $this->getGetsudoDate($tempYearMonth, $shimeDay, $getsudoFlag);

                if ($tempYearMonth > $newTenpoStartNenGetsudo) {
                    //年月が新店舗開始日より大きい場合、新店舗設定(同じ場合は旧店舗設定)
                    $oldTenpoFlag = '0';
                }

                $returnList[$idx]['年月'] = $tempNenGetsudo;
                $returnList[$idx]['月度'] = strval($idxGetsudo) . '月度';
                $returnList[$idx]['旧店舗ﾌﾗｸﾞ'] = $oldTenpoFlag;
                $returnList[$idx]['開始年月日'] = $tempTermRange['from'];
                $returnList[$idx]['終了年月日'] = $tempTermRange['to'];
                $returnList[$idx]['日数'] = strval(date_diff(date_create($tempTermRange['to']), date_create($tempTermRange['from']))->days + 1);
                $returnList[$idx]['旧店舗ﾌﾗｸﾞ'] = $oldTenpoFlag;
                $returnList[$idx]['従業員設定取得ﾌﾗｸﾞ'] = '0';
                $returnList[$idx]['月所定時間'] = '';
                $returnList[$idx]['月所定日数'] = '';

                if ($oldTenpoFlag === '1') {
                    //旧店舗対象月度
                    $oldTenpoGetsudoList[$oldIdx] = $tempNenGetsudo;
                    $oldIdx++;
                } else {
                    //新店舗対象月度
                    $newTenpoGetsudoList[$newIdx] = $tempNenGetsudo;
                    $newIdx++;
                }

                //次の月度へ(12月度の次は1月度)
                $idxGetsudo = $idxGetsudo % 12 + 1;

                //次の月度が1月度の場合、次の年度へ
                if ($idxGetsudo === 1) {
                    $targetYear = bcadd($targetYear, '1');
                }
            }

            $list = $this->selectFixedTimeFixedDayCountByShain($kigyoCode, $shainCode, array_merge($oldTenpoGetsudoList, $newTenpoGetsudoList));
            if (!$list) {
                $list = $this->selectFixedTimeFixedDayCountByMonth($kigyoCode, $tenpoCodeOld, $tenpoCodeNew, $oldTenpoGetsudoList, $newTenpoGetsudoList);
                $shainSettingFlag = '0';
            }

            for ($idx = 0; $idx < 12; $idx++) { //12回ループ
                if (isset($list[$returnList[$idx]['年月']]['月所定時間'])) {
                    $returnList[$idx]['月所定時間'] = $list[$returnList[$idx]['年月']]['月所定時間'];
                    $returnList[$idx]['月所定日数'] = $list[$returnList[$idx]['年月']]['月所定日数'];
                    $returnList[$idx]['従業員設定取得ﾌﾗｸﾞ'] = $shainSettingFlag;
                } else {
                    $returnList[$idx]['月所定時間'] = $this->fixedTimeByMonthInitializeValue[$returnList[$idx]['日数'] . '日']->getFixedTime();
                    $returnList[$idx]['月所定日数'] = $this->fixedTimeByMonthInitializeValue[$returnList[$idx]['日数'] . '日']->getFixedDayCount();
                    $returnList[$idx]['従業員設定取得ﾌﾗｸﾞ'] = '0';
                }
            }

        } else {
            //対象年月度取得
            $tenpoGetsudoList[0] = $targetNenGetsudo;
            $tempTermRange = $this->getGetsudoDate($targetNenGetsudo, $shimeDay, $getsudoFlag);
            //対象月度が旧店舗時かチェック
            if ($tenpoGetsudoList[0] <= $newTenpoStartNenGetsudo) {
                $oldTenpoFlag = '1';
            } else {
                $oldTenpoFlag = '0';
            }

            $returnList[0]['年月'] = $targetNenGetsudo;
            $returnList[0]['月度'] = strval(intval(substr($targetNenGetsudo, -2))) . '月度';
            $returnList[0]['旧店舗ﾌﾗｸﾞ'] = $oldTenpoFlag;
            $returnList[0]['開始年月日'] = $tempTermRange['from'];
            $returnList[0]['終了年月日'] = $tempTermRange['to'];
            $returnList[0]['日数'] = strval(date_diff(date_create($tempTermRange['to']), date_create($tempTermRange['from']))->days + 1);
            $returnList[0]['従業員設定取得ﾌﾗｸﾞ'] = '0';
            $returnList[0]['月所定時間'] = '';
            $returnList[0]['月所定日数'] = '';

            //従業員別設定取得
            $list = $this->selectFixedTimeFixedDayCountByShain($kigyoCode, $shainCode, $tenpoGetsudoList);

            //店舗、業態、企業別設定取得
            if (!$list) {
                if ($oldTenpoFlag) {
                    //対象月度は旧店舗
                    $list = $this->selectFixedTimeFixedDayCountByMonth($kigyoCode, $tenpoCodeOld, $tenpoCodeNew, $tenpoGetsudoList, []);
                } else {
                    //対象月度は新店舗
                    $list = $this->selectFixedTimeFixedDayCountByMonth($kigyoCode, $tenpoCodeOld, $tenpoCodeNew, [], $tenpoGetsudoList);
                }
                $shainSettingFlag = '0';
            }
            if (isset($list[$returnList[0]['年月']]['月所定時間'])) {
                $returnList[0]['月所定時間'] = $list[$returnList[0]['年月']]['月所定時間'];
                $returnList[0]['月所定日数'] = $list[$returnList[0]['年月']]['月所定日数'];
                $returnList[0]['従業員設定取得ﾌﾗｸﾞ'] = $shainSettingFlag;
            } else {
                $returnList[0]['月所定時間'] = $this->fixedTimeByMonthInitializeValue[$returnList[0]['日数'] . '日']->getFixedTime();
                $returnList[0]['月所定日数'] = $this->fixedTimeByMonthInitializeValue[$returnList[0]['日数'] . '日']->getFixedDayCount();
                $returnList[0]['従業員設定取得ﾌﾗｸﾞ'] = '0';
            }

        }

        return $returnList;
    }

    /**
     * [M_従業員別月別所定時間所定日数設定]取得
     *
     * @param string $kigyoCode        企業CD
     * @param string $shainCode        社員CD
     * @param array  $targetNenGetsudo 対象年月度(yyyy/mm)
     * @return array [M_従業員別月別所定時間所定日数設定]ﾘｽﾄ
     * @throws AspitDatabaseException
     */
    protected function selectFixedTimeFixedDayCountByShain(string $kigyoCode, string $shainCode, array $targetNenGetsudo): array
    {

        $sql = <<<SQL
  SELECT
       [M_従業員別月別所定時間所定日数設定].年月
     , [M_従業員別月別所定時間所定日数設定].月所定時間 AS 月所定時間
     , [M_従業員別月別所定時間所定日数設定].月所定日数 AS 月所定日数

  FROM [M_従業員別月別所定時間所定日数設定] WITH(NOLOCK)
 WHERE [M_従業員別月別所定時間所定日数設定].企業CD = :kigyoCode
   AND [M_従業員別月別所定時間所定日数設定].社員CD = :shainCode

SQL;
        $parameterList = [];
        for ($idx = 0; $idx < count($targetNenGetsudo); $idx++) {
            $parameterList[] = ':nengappi_' . str_pad((string)$idx, 2, '0', STR_PAD_LEFT);
        }
        $sql .= 'AND [M_従業員別月別所定時間所定日数設定].年月 IN (' . implode(',', $parameterList) . ')';

        $stmt = $this->prepare($sql);

        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('shainCode', $shainCode);
        for ($idx = 0; $idx < count($targetNenGetsudo); $idx++) {
            $parameter = ':nengappi_' . str_pad((string)$idx, 2, '0', STR_PAD_LEFT);
            $stmt->bindStrValue($parameter, $targetNenGetsudo[$idx]);
        }
        $list = $stmt->selectArrayData();
        $returnList = [];
        foreach ($list as $item) {
            $returnList[$item['年月']] = $item;
        }

        return $returnList;
    }

    /**
     * [M_月別所定時間所定日数設定]取得
     *
     * @param string $kigyoCode                企業CD
     * @param string $tenpoCodeOld             旧店舗CD
     * @param string $tenpoCodeNew             新店舗CD
     * @param array  $targetNenGetsudoOldTenpo 対象年月度(yyyy/mm)
     * @param array  $targetNenGetsudoNewTenpo 対象年月度(yyyy/mm)
     * @return array [M_月別所定時間所定日数設定]ﾘｽﾄ
     * @throws AspitDatabaseException
     */
    protected function selectFixedTimeFixedDayCountByMonth($kigyoCode, string $tenpoCodeOld, string $tenpoCodeNew, array $targetNenGetsudoOldTenpo, array $targetNenGetsudoNewTenpo): array
    {
        $sql = '';
        //旧店舗での所定時間所定日数取得用SQL
        if ($targetNenGetsudoOldTenpo !== []) {
            $parameterList1 = [];
            $parameterList2 = [];
            $parameterList3 = [];
            for ($idx = 0; $idx < count($targetNenGetsudoOldTenpo); $idx++) {
                $parameterList1[$idx] = ':nenGetsudo1_' . str_pad((string)$idx, 2, '0', STR_PAD_LEFT);
                $parameterList2[$idx] = ':nenGetsudo2_' . str_pad((string)$idx, 2, '0', STR_PAD_LEFT);
                $parameterList3[$idx] = ':nenGetsudo3_' . str_pad((string)$idx, 2, '0', STR_PAD_LEFT);
            }
            $sqlWhere1 = 'AND M_月別所定時間所定日数設定_旧店舗.年月 IN (' . implode(',', $parameterList1) . ')';
            $sqlWhere2 = 'AND M_月別所定時間所定日数設定_旧業態.年月 IN (' . implode(',', $parameterList2) . ')';
            $sqlWhere3 = 'AND M_月別所定時間所定日数設定_企業.年月 IN (' . implode(',', $parameterList3) . ')';
            /** @noinspection SqlResolve */
            $sql .= <<<PARTS
SELECT
  M_月別所定時間所定日数設定_企業.年月
  , CASE WHEN M_月別所定時間所定日数設定_旧店舗.企業CD IS NOT NULL
    THEN M_月別所定時間所定日数設定_旧店舗.月所定時間
    ELSE CASE
      WHEN M_月別所定時間所定日数設定_旧業態.企業CD IS NOT NULL
      THEN M_月別所定時間所定日数設定_旧業態.月所定時間
      ELSE M_月別所定時間所定日数設定_企業.月所定時間
      END
    END 月所定時間
  , CASE WHEN M_月別所定時間所定日数設定_旧店舗.企業CD IS NOT NULL
    THEN M_月別所定時間所定日数設定_旧店舗.月所定日数
    ELSE CASE
      WHEN M_月別所定時間所定日数設定_旧業態.企業CD IS NOT NULL
      THEN M_月別所定時間所定日数設定_旧業態.月所定日数
      ELSE M_月別所定時間所定日数設定_企業.月所定日数
      END
    END 月所定日数
FROM M_店舗 AS 旧店舗 WITH(NOLOCK)
  LEFT JOIN M_月別所定時間所定日数設定 AS M_月別所定時間所定日数設定_旧店舗 WITH(NOLOCK)
    ON M_月別所定時間所定日数設定_旧店舗.企業CD = 旧店舗.企業CD
    AND M_月別所定時間所定日数設定_旧店舗.業態CD = 旧店舗.業態CD
    AND M_月別所定時間所定日数設定_旧店舗.店舗CD = 旧店舗.店舗CD
{$sqlWhere1}
  LEFT JOIN M_月別所定時間所定日数設定 AS M_月別所定時間所定日数設定_旧業態 WITH(NOLOCK)
    ON M_月別所定時間所定日数設定_旧業態.企業CD = 旧店舗.企業CD
    AND M_月別所定時間所定日数設定_旧業態.業態CD = 旧店舗.業態CD
    AND M_月別所定時間所定日数設定_旧業態.店舗CD = 0
{$sqlWhere2}
  LEFT JOIN M_月別所定時間所定日数設定 AS M_月別所定時間所定日数設定_企業 WITH(NOLOCK)
    ON M_月別所定時間所定日数設定_企業.企業CD = 旧店舗.企業CD
    AND M_月別所定時間所定日数設定_企業.業態CD = 0
    AND M_月別所定時間所定日数設定_企業.店舗CD = 0
{$sqlWhere3}
WHERE
  旧店舗.企業CD = :kigyoCode1
  AND 旧店舗.店舗CD = :tenpoCode1
  AND M_月別所定時間所定日数設定_企業.月所定時間 IS NOT NULL
  AND M_月別所定時間所定日数設定_企業.月所定日数 IS NOT NULL
PARTS;
        }
        if ($targetNenGetsudoOldTenpo !== [] && $targetNenGetsudoNewTenpo !== []) {
            $sql .= ' UNION ';
        }

        //新店舗での所定時間所定日数取得用SQL
        if ($targetNenGetsudoNewTenpo !== [] && $tenpoCodeNew !== '0') {

            $parameterList4 = [];
            $parameterList5 = [];
            $parameterList6 = [];
            for ($idx = 0; $idx < count($targetNenGetsudoNewTenpo); $idx++) {
                $parameterList4[$idx] = ':nenGetsudo4_' . str_pad((string)$idx, 2, '0', STR_PAD_LEFT);
                $parameterList5[$idx] = ':nenGetsudo5_' . str_pad((string)$idx, 2, '0', STR_PAD_LEFT);
                $parameterList6[$idx] = ':nenGetsudo6_' . str_pad((string)$idx, 2, '0', STR_PAD_LEFT);
            }
            $sqlWhere4 = 'AND M_月別所定時間所定日数設定_新店舗.年月 IN (' . implode(',', $parameterList4) . ')';
            $sqlWhere5 = 'AND M_月別所定時間所定日数設定_新業態.年月 IN (' . implode(',', $parameterList5) . ')';
            $sqlWhere6 = 'AND M_月別所定時間所定日数設定_企業.年月 IN (' . implode(',', $parameterList6) . ')';

            /** @noinspection SqlResolve */
            $sql .= <<<PARTS
SELECT
  M_月別所定時間所定日数設定_企業.年月
  , CASE WHEN M_月別所定時間所定日数設定_新店舗.企業CD IS NOT NULL
      THEN M_月別所定時間所定日数設定_新店舗.月所定時間
      ELSE CASE
        WHEN M_月別所定時間所定日数設定_新業態.企業CD IS NOT NULL
        THEN M_月別所定時間所定日数設定_新業態.月所定時間
        ELSE M_月別所定時間所定日数設定_企業.月所定時間
        END
      END 月所定時間
  , CASE
      WHEN M_月別所定時間所定日数設定_新店舗.企業CD IS NOT NULL
      THEN M_月別所定時間所定日数設定_新店舗.月所定日数
      ELSE CASE
        WHEN M_月別所定時間所定日数設定_新業態.企業CD IS NOT NULL
        THEN M_月別所定時間所定日数設定_新業態.月所定日数
        ELSE M_月別所定時間所定日数設定_企業.月所定日数
        END
      END 月所定日数
FROM M_店舗 AS 新店舗 WITH(NOLOCK)
  LEFT JOIN M_月別所定時間所定日数設定 AS M_月別所定時間所定日数設定_新店舗  WITH(NOLOCK)
    ON M_月別所定時間所定日数設定_新店舗.企業CD = 新店舗.企業CD
    AND M_月別所定時間所定日数設定_新店舗.業態CD = 新店舗.業態CD
    AND M_月別所定時間所定日数設定_新店舗.店舗CD = 新店舗.店舗CD
{$sqlWhere4}
  LEFT JOIN M_月別所定時間所定日数設定 AS M_月別所定時間所定日数設定_新業態  WITH(NOLOCK)
    ON M_月別所定時間所定日数設定_新業態.企業CD = 新店舗.企業CD
    AND M_月別所定時間所定日数設定_新業態.業態CD = 新店舗.業態CD
    AND M_月別所定時間所定日数設定_新業態.店舗CD = 0
{$sqlWhere5}
  LEFT JOIN M_月別所定時間所定日数設定 AS M_月別所定時間所定日数設定_企業  WITH(NOLOCK)
    ON M_月別所定時間所定日数設定_企業.企業CD = 新店舗.企業CD
    AND M_月別所定時間所定日数設定_企業.業態CD = 0
    AND M_月別所定時間所定日数設定_企業.店舗CD = 0
{$sqlWhere6}
WHERE 新店舗.企業CD = :kigyoCode2
  AND 新店舗.店舗CD = :tenpoCode2
  AND M_月別所定時間所定日数設定_企業.月所定時間 IS NOT NULL
  AND M_月別所定時間所定日数設定_企業.月所定日数 IS NOT NULL

PARTS;
        }

        $stmt = $this->prepare($sql);

        if ($targetNenGetsudoOldTenpo !== []) {
            $stmt->bindIntValue('kigyoCode1', $kigyoCode);
            $stmt->bindIntValue('tenpoCode1', $tenpoCodeOld);
        }
        if ($targetNenGetsudoNewTenpo !== []) {
            $stmt->bindIntValue('kigyoCode2', $kigyoCode);
            $stmt->bindIntValue('tenpoCode2', $tenpoCodeNew);
        }

        for ($idx = 0; $idx < count($targetNenGetsudoOldTenpo); $idx++) {
            $parameter = ':nenGetsudo1_' . str_pad((string)$idx, 2, '0', STR_PAD_LEFT);
            $stmt->bindStrValue($parameter, $targetNenGetsudoOldTenpo[$idx]);
            $parameter = ':nenGetsudo2_' . str_pad((string)$idx, 2, '0', STR_PAD_LEFT);
            $stmt->bindStrValue($parameter, $targetNenGetsudoOldTenpo[$idx]);
            $parameter = ':nenGetsudo3_' . str_pad((string)$idx, 2, '0', STR_PAD_LEFT);
            $stmt->bindStrValue($parameter, $targetNenGetsudoOldTenpo[$idx]);
        }

        for ($idx = 0; $idx < count($targetNenGetsudoNewTenpo); $idx++) {
            $parameter = ':nenGetsudo4_' . str_pad((string)$idx, 2, '0', STR_PAD_LEFT);
            $stmt->bindStrValue($parameter, $targetNenGetsudoNewTenpo[$idx]);
            $parameter = ':nenGetsudo5_' . str_pad((string)$idx, 2, '0', STR_PAD_LEFT);
            $stmt->bindStrValue($parameter, $targetNenGetsudoNewTenpo[$idx]);
            $parameter = ':nenGetsudo6_' . str_pad((string)$idx, 2, '0', STR_PAD_LEFT);
            $stmt->bindStrValue($parameter, $targetNenGetsudoNewTenpo[$idx]);
        }


        $list = $stmt->selectArrayData();

        $returnList = [];
        foreach ($list as $item) {
            $returnList[$item['年月']] = $item;
        }

        return $returnList;
    }

    /**
     * 年度開始月度、年度終了月度(yyyy/MM)の取得処理。(「NendoTrait」より移植)
     *
     * @param string $nendo      入力年度(yyyy)。
     * @param string $shimeMonth 人件費累計開始日（開始月・1～12）。
     * @param string $nendoFlag  年度フラグ（0:開始年 1:終了年）。
     * @return array ['from': 年度開始月度(yyyy/MM), 'to': 年度終了月度(yyyy/MM)]。
     */
    public function getNendoGetsudoByNendoForKintai(string $nendo, string $shimeMonth, string $nendoFlag): array
    {
        if ($shimeMonth == '1') {
            $shimeMonth = '12';
        } else {
            $shimeMonth = bcsub($shimeMonth, '1');
        }

        return $this->getNendoGetsudoByNendo($nendo, $shimeMonth, $nendoFlag);
    }
    //endregion

    //region シフトパターン

    /**
     * [M_ｼﾌﾄﾊﾟﾀｰﾝ]リスト取得
     *
     * @param string $kigyoCode          企業CD
     * @param string $displaySetting     表示制御設定
     * @param string $selectTenpoCode    選択店舗(選択無し時0)
     * @param string $selectNewTenpoCode 選択新店舗(選択無し時0)
     * @return array
     * @throws AspitDatabaseException
     */
    public function getShiftPatternList(string $kigyoCode, string $displaySetting, string $selectTenpoCode = "0", string $selectNewTenpoCode = "0")
    {
        if ($selectTenpoCode === "0") {
            return [];
        }
        $sql = "";
        // ■■旧所属店舗設定■■
        $sql .= "SELECT";
        $sql .= " 優先順位";
        $sql .= ",ｼﾌﾄﾊﾟﾀｰﾝｸﾞﾙｰﾌﾟ";
        $sql .= ",[企業CD] AS 企業ｺｰﾄﾞ";
        $sql .= ",[ﾊﾟﾀｰﾝCD] AS ﾊﾟﾀｰﾝｺｰﾄﾞ";
        $sql .= ",[ﾊﾟﾀｰﾝ名称]";
        $sql .= ",[ﾊﾟﾀｰﾝ略称]";
        $sql .= ",[表示順]";
        $sql .= ",[新旧店舗設定]";
        $sql .= ",[開始時刻]";
        $sql .= ",[終了時刻]";
        $sql .= ",[休憩開始時刻1]";
        $sql .= ",[休憩終了時刻1]";
        $sql .= ",[休憩開始時刻2]";
        $sql .= ",[休憩終了時刻2]";
        $sql .= ",[休憩開始時刻3]";
        $sql .= ",[休憩終了時刻3]";
        $sql .= " FROM (SELECT";
        $sql .= " DENSE_RANK() OVER(ORDER BY ｼﾌﾄﾊﾟﾀｰﾝｸﾞﾙｰﾌﾟ) AS 優先順位";
        $sql .= ",ｼﾌﾄﾊﾟﾀｰﾝｸﾞﾙｰﾌﾟ";
        $sql .= ",[企業CD]";
        $sql .= ",[ﾊﾟﾀｰﾝCD]";
        $sql .= ",[ﾊﾟﾀｰﾝ名称]";
        $sql .= ",[ﾊﾟﾀｰﾝ略称]";
        $sql .= ",[表示順]";
        $sql .= ",[新旧店舗設定]";
        $sql .= ",[開始時刻]";
        $sql .= ",[終了時刻]";
        $sql .= ",[休憩開始時刻1]";
        $sql .= ",[休憩終了時刻1]";
        $sql .= ",[休憩開始時刻2]";
        $sql .= ",[休憩終了時刻2]";
        $sql .= ",[休憩開始時刻3]";
        $sql .= ",[休憩終了時刻3]";
        $sql .= " FROM (";

        // ◆店舗設定
        $sql .= " SELECT";
        $sql .= " 1 AS ｼﾌﾄﾊﾟﾀｰﾝｸﾞﾙｰﾌﾟ";
        $sql .= ",[M_ｼﾌﾄﾊﾟﾀｰﾝ].[企業CD]";
        $sql .= ",[M_ｼﾌﾄﾊﾟﾀｰﾝ].[ﾊﾟﾀｰﾝCD]";
        $sql .= ",[M_ｼﾌﾄﾊﾟﾀｰﾝ].[ﾊﾟﾀｰﾝ名称]";
        $sql .= ",[M_ｼﾌﾄﾊﾟﾀｰﾝ].[ﾊﾟﾀｰﾝ略称]";
        $sql .= ",[M_ｼﾌﾄﾊﾟﾀｰﾝ].[表示順]";
        $sql .= ",1 AS 新旧店舗設定";
        $sql .= ",[開始時刻]";
        $sql .= ",[終了時刻]";
        $sql .= ",[休憩開始時刻1]";
        $sql .= ",[休憩終了時刻1]";
        $sql .= ",[休憩開始時刻2]";
        $sql .= ",[休憩終了時刻2]";
        $sql .= ",[休憩開始時刻3]";
        $sql .= ",[休憩終了時刻3]";
        $sql .= " FROM [M_ｼﾌﾄﾊﾟﾀｰﾝ] WITH(NOLOCK)";
        $sql .= " WHERE [M_ｼﾌﾄﾊﾟﾀｰﾝ].[企業CD] = :kigyoCode_1 ";
        $sql .= " AND [M_ｼﾌﾄﾊﾟﾀｰﾝ].[店舗CD] = :tenpoCode_1 ";
        $sql .= " AND [M_ｼﾌﾄﾊﾟﾀｰﾝ].[業態CD] = 0";
        if ($displaySetting === "1") {
            $sql .= " AND [M_ｼﾌﾄﾊﾟﾀｰﾝ].[表示制御区分] = 0";
        }

        // ◆業態設定
        $sql .= " UNION ALL";
        $sql .= " SELECT";
        $sql .= " 3 AS ｼﾌﾄﾊﾟﾀｰﾝｸﾞﾙｰﾌﾟ";
        $sql .= ",[M_ｼﾌﾄﾊﾟﾀｰﾝ].[企業CD]";
        $sql .= ",[M_ｼﾌﾄﾊﾟﾀｰﾝ].[ﾊﾟﾀｰﾝCD]";
        $sql .= ",[M_ｼﾌﾄﾊﾟﾀｰﾝ].[ﾊﾟﾀｰﾝ名称]";
        $sql .= ",[M_ｼﾌﾄﾊﾟﾀｰﾝ].[ﾊﾟﾀｰﾝ略称]";
        $sql .= ",[M_ｼﾌﾄﾊﾟﾀｰﾝ].[表示順]";
        $sql .= ",1 AS 新旧店舗設定";
        $sql .= ",[開始時刻]";
        $sql .= ",[終了時刻]";
        $sql .= ",[休憩開始時刻1]";
        $sql .= ",[休憩終了時刻1]";
        $sql .= ",[休憩開始時刻2]";
        $sql .= ",[休憩終了時刻2]";
        $sql .= ",[休憩開始時刻3]";
        $sql .= ",[休憩終了時刻3]";
        $sql .= " FROM [M_ｼﾌﾄﾊﾟﾀｰﾝ] WITH(NOLOCK)";
        $sql .= " LEFT JOIN [M_店舗] WITH(NOLOCK)";
        $sql .= " ON  [M_ｼﾌﾄﾊﾟﾀｰﾝ].[企業CD] = [M_店舗].[企業CD]";
        $sql .= " AND [M_ｼﾌﾄﾊﾟﾀｰﾝ].[業態CD] = [M_店舗].[業態CD]";
        $sql .= " WHERE [M_ｼﾌﾄﾊﾟﾀｰﾝ].[企業CD] = :kigyoCode_2 ";
        $sql .= " AND [M_店舗].[店舗CD] = :tenpoCode_2 ";
        $sql .= " AND [M_ｼﾌﾄﾊﾟﾀｰﾝ].[店舗CD] = 0";
        if ($displaySetting === "1") {
            $sql .= " AND [M_ｼﾌﾄﾊﾟﾀｰﾝ].[表示制御区分] = 0";
        }

        // ◆企業設定
        $sql .= " UNION ALL";
        $sql .= " SELECT";
        $sql .= " 4 AS ｼﾌﾄﾊﾟﾀｰﾝｸﾞﾙｰﾌﾟ";
        $sql .= ",[M_ｼﾌﾄﾊﾟﾀｰﾝ].[企業CD]";
        $sql .= ",[M_ｼﾌﾄﾊﾟﾀｰﾝ].[ﾊﾟﾀｰﾝCD]";
        $sql .= ",[M_ｼﾌﾄﾊﾟﾀｰﾝ].[ﾊﾟﾀｰﾝ名称]";
        $sql .= ",[M_ｼﾌﾄﾊﾟﾀｰﾝ].[ﾊﾟﾀｰﾝ略称]";
        $sql .= ",[M_ｼﾌﾄﾊﾟﾀｰﾝ].[表示順]";
        $sql .= ",1 AS 新旧店舗設定";
        $sql .= ",[開始時刻]";
        $sql .= ",[終了時刻]";
        $sql .= ",[休憩開始時刻1]";
        $sql .= ",[休憩終了時刻1]";
        $sql .= ",[休憩開始時刻2]";
        $sql .= ",[休憩終了時刻2]";
        $sql .= ",[休憩開始時刻3]";
        $sql .= ",[休憩終了時刻3]";
        $sql .= " FROM [M_ｼﾌﾄﾊﾟﾀｰﾝ] WITH(NOLOCK)";
        $sql .= " WHERE [M_ｼﾌﾄﾊﾟﾀｰﾝ].[企業CD] = :kigyoCode_3 ";
        $sql .= " AND [M_ｼﾌﾄﾊﾟﾀｰﾝ].[店舗CD] = 0";
        $sql .= " AND [M_ｼﾌﾄﾊﾟﾀｰﾝ].[業態CD] = 0";
        if ($displaySetting === "1") {
            $sql .= " AND [M_ｼﾌﾄﾊﾟﾀｰﾝ].[表示制御区分] = 0";
        }
        $sql .= ") AS ｼﾌﾄﾊﾟﾀｰﾝﾃﾞｰﾀ ";
        $sql .= ") AS 優先順位付きｼﾌﾄﾊﾟﾀｰﾝﾃﾞｰﾀ_旧所属店舗 ";
        $sql .= " WHERE 優先順位 = 1 ";

        // ■■新所属店舗設定■■
        if ($selectNewTenpoCode !== "0") {
            $sql .= " UNION ALL";
            $sql .= " SELECT";
            $sql .= " 優先順位";
            $sql .= ",ｼﾌﾄﾊﾟﾀｰﾝｸﾞﾙｰﾌﾟ";
            $sql .= ",[企業CD]";
            $sql .= ",[ﾊﾟﾀｰﾝCD]";
            $sql .= ",[ﾊﾟﾀｰﾝ名称]";
            $sql .= ",[ﾊﾟﾀｰﾝ略称]";
            $sql .= ",[表示順]";
            $sql .= ",[新旧店舗設定]";
            $sql .= ",[開始時刻]";
            $sql .= ",[終了時刻]";
            $sql .= ",[休憩開始時刻1]";
            $sql .= ",[休憩終了時刻1]";
            $sql .= ",[休憩開始時刻2]";
            $sql .= ",[休憩終了時刻2]";
            $sql .= ",[休憩開始時刻3]";
            $sql .= ",[休憩終了時刻3]";
            $sql .= " FROM (SELECT";
            $sql .= " DENSE_RANK() OVER(ORDER BY ｼﾌﾄﾊﾟﾀｰﾝｸﾞﾙｰﾌﾟ) AS 優先順位";
            $sql .= ",ｼﾌﾄﾊﾟﾀｰﾝｸﾞﾙｰﾌﾟ";
            $sql .= ",[企業CD]";
            $sql .= ",[ﾊﾟﾀｰﾝCD]";
            $sql .= ",[ﾊﾟﾀｰﾝ名称]";
            $sql .= ",[ﾊﾟﾀｰﾝ略称]";
            $sql .= ",[表示順]";
            $sql .= ",[新旧店舗設定]";
            $sql .= ",[開始時刻]";
            $sql .= ",[終了時刻]";
            $sql .= ",[休憩開始時刻1]";
            $sql .= ",[休憩終了時刻1]";
            $sql .= ",[休憩開始時刻2]";
            $sql .= ",[休憩終了時刻2]";
            $sql .= ",[休憩開始時刻3]";
            $sql .= ",[休憩終了時刻3]";
            $sql .= " FROM (";

            // ◆店舗設定
            $sql .= " SELECT";
            $sql .= " 1 AS ｼﾌﾄﾊﾟﾀｰﾝｸﾞﾙｰﾌﾟ";
            $sql .= ",[M_ｼﾌﾄﾊﾟﾀｰﾝ].[企業CD]";
            $sql .= ",[M_ｼﾌﾄﾊﾟﾀｰﾝ].[ﾊﾟﾀｰﾝCD]";
            $sql .= ",[M_ｼﾌﾄﾊﾟﾀｰﾝ].[ﾊﾟﾀｰﾝ名称]";
            $sql .= ",[M_ｼﾌﾄﾊﾟﾀｰﾝ].[ﾊﾟﾀｰﾝ略称]";
            $sql .= ",[M_ｼﾌﾄﾊﾟﾀｰﾝ].[表示順]";
            $sql .= ",2 AS 新旧店舗設定";
            $sql .= ",[開始時刻]";
            $sql .= ",[終了時刻]";
            $sql .= ",[休憩開始時刻1]";
            $sql .= ",[休憩終了時刻1]";
            $sql .= ",[休憩開始時刻2]";
            $sql .= ",[休憩終了時刻2]";
            $sql .= ",[休憩開始時刻3]";
            $sql .= ",[休憩終了時刻3]";
            $sql .= " FROM [M_ｼﾌﾄﾊﾟﾀｰﾝ] WITH(NOLOCK)";
            $sql .= " WHERE [M_ｼﾌﾄﾊﾟﾀｰﾝ].[企業CD] = :kigyoCode_4 ";
            $sql .= " AND [M_ｼﾌﾄﾊﾟﾀｰﾝ].[店舗CD] = :tenpoCode_3 ";
            $sql .= " AND [M_ｼﾌﾄﾊﾟﾀｰﾝ].[業態CD] = 0";
            if ($displaySetting === "1") {
                $sql .= " AND [M_ｼﾌﾄﾊﾟﾀｰﾝ].[表示制御区分] = 0";
            }

            // ◆業態設定
            $sql .= " UNION ALL";
            $sql .= " SELECT";
            $sql .= " 3 AS ｼﾌﾄﾊﾟﾀｰﾝｸﾞﾙｰﾌﾟ";
            $sql .= ",[M_ｼﾌﾄﾊﾟﾀｰﾝ].[企業CD]";
            $sql .= ",[M_ｼﾌﾄﾊﾟﾀｰﾝ].[ﾊﾟﾀｰﾝCD]";
            $sql .= ",[M_ｼﾌﾄﾊﾟﾀｰﾝ].[ﾊﾟﾀｰﾝ名称]";
            $sql .= ",[M_ｼﾌﾄﾊﾟﾀｰﾝ].[ﾊﾟﾀｰﾝ略称]";
            $sql .= ",[M_ｼﾌﾄﾊﾟﾀｰﾝ].[表示順]";
            $sql .= ",2 AS 新旧店舗設定";
            $sql .= ",[開始時刻]";
            $sql .= ",[終了時刻]";
            $sql .= ",[休憩開始時刻1]";
            $sql .= ",[休憩終了時刻1]";
            $sql .= ",[休憩開始時刻2]";
            $sql .= ",[休憩終了時刻2]";
            $sql .= ",[休憩開始時刻3]";
            $sql .= ",[休憩終了時刻3]";
            $sql .= " FROM [M_ｼﾌﾄﾊﾟﾀｰﾝ] WITH(NOLOCK)";
            $sql .= " LEFT JOIN [M_店舗] WITH(NOLOCK)";
            $sql .= " ON  [M_ｼﾌﾄﾊﾟﾀｰﾝ].[企業CD] = [M_店舗].[企業CD]";
            $sql .= " AND [M_ｼﾌﾄﾊﾟﾀｰﾝ].[業態CD] = [M_店舗].[業態CD]";
            $sql .= " WHERE [M_ｼﾌﾄﾊﾟﾀｰﾝ].[企業CD] = :kigyoCode_5 ";
            $sql .= " AND [M_店舗].[店舗CD] = :tenpoCode_4 ";
            $sql .= " AND [M_ｼﾌﾄﾊﾟﾀｰﾝ].[店舗CD] = 0";
            if ($displaySetting === "1") {
                $sql .= " AND [M_ｼﾌﾄﾊﾟﾀｰﾝ].[表示制御区分] = 0";
            }

            // ◆企業設定
            $sql .= " UNION ALL";
            $sql .= " SELECT";
            $sql .= " 4 AS ｼﾌﾄﾊﾟﾀｰﾝｸﾞﾙｰﾌﾟ";
            $sql .= ",[M_ｼﾌﾄﾊﾟﾀｰﾝ].[企業CD]";
            $sql .= ",[M_ｼﾌﾄﾊﾟﾀｰﾝ].[ﾊﾟﾀｰﾝCD]";
            $sql .= ",[M_ｼﾌﾄﾊﾟﾀｰﾝ].[ﾊﾟﾀｰﾝ名称]";
            $sql .= ",[M_ｼﾌﾄﾊﾟﾀｰﾝ].[ﾊﾟﾀｰﾝ略称]";
            $sql .= ",[M_ｼﾌﾄﾊﾟﾀｰﾝ].[表示順]";
            $sql .= ",2 AS 新旧店舗設定";
            $sql .= ",[開始時刻]";
            $sql .= ",[終了時刻]";
            $sql .= ",[休憩開始時刻1]";
            $sql .= ",[休憩終了時刻1]";
            $sql .= ",[休憩開始時刻2]";
            $sql .= ",[休憩終了時刻2]";
            $sql .= ",[休憩開始時刻3]";
            $sql .= ",[休憩終了時刻3]";
            $sql .= " FROM [M_ｼﾌﾄﾊﾟﾀｰﾝ] WITH(NOLOCK)";
            $sql .= " WHERE [M_ｼﾌﾄﾊﾟﾀｰﾝ].[企業CD] = :kigyoCode_6 ";
            $sql .= " AND [M_ｼﾌﾄﾊﾟﾀｰﾝ].[店舗CD] = 0";
            $sql .= " AND [M_ｼﾌﾄﾊﾟﾀｰﾝ].[業態CD] = 0";
            if ($displaySetting === "1") {
                $sql .= " AND [M_ｼﾌﾄﾊﾟﾀｰﾝ].[表示制御区分] = 0";
            }

            $sql .= ") AS ｼﾌﾄﾊﾟﾀｰﾝﾃﾞｰﾀ ";
            $sql .= ") AS 優先順位付きｼﾌﾄﾊﾟﾀｰﾝﾃﾞｰﾀ_新所属店舗 ";
            $sql .= " WHERE 優先順位 = 1 ";
            $sql .= "   AND NOT EXISTS (";

            // 旧店舗設定と同じシフトパターンの場合は、省く。
            // 実際は、企業設定、業態設定、FCジー準拠設定が考えられる
            $sql .= "SELECT";
            $sql .= " 優先順位";
            $sql .= ",ｼﾌﾄﾊﾟﾀｰﾝｸﾞﾙｰﾌﾟ";
            $sql .= ",[企業CD]";
            $sql .= ",[ﾊﾟﾀｰﾝCD]";
            $sql .= ",[ﾊﾟﾀｰﾝ名称]";
            $sql .= ",[ﾊﾟﾀｰﾝ略称]";
            $sql .= ",[表示順]";
            $sql .= ",[新旧店舗設定]";
            $sql .= ",[開始時刻]";
            $sql .= ",[終了時刻]";
            $sql .= ",[休憩開始時刻1]";
            $sql .= ",[休憩終了時刻1]";
            $sql .= ",[休憩開始時刻2]";
            $sql .= ",[休憩終了時刻2]";
            $sql .= ",[休憩開始時刻3]";
            $sql .= ",[休憩終了時刻3]";
            $sql .= " FROM (SELECT";
            $sql .= " DENSE_RANK() OVER(ORDER BY ｼﾌﾄﾊﾟﾀｰﾝｸﾞﾙｰﾌﾟ) AS 優先順位";
            $sql .= ",ｼﾌﾄﾊﾟﾀｰﾝｸﾞﾙｰﾌﾟ";
            $sql .= ",[企業CD]";
            $sql .= ",[ﾊﾟﾀｰﾝCD]";
            $sql .= ",[ﾊﾟﾀｰﾝ名称]";
            $sql .= ",[ﾊﾟﾀｰﾝ略称]";
            $sql .= ",[表示順]";
            $sql .= ",[新旧店舗設定]";
            $sql .= " FROM (";

            // ◆店舗設定
            $sql .= " SELECT";
            $sql .= " 1 AS ｼﾌﾄﾊﾟﾀｰﾝｸﾞﾙｰﾌﾟ";
            $sql .= ",[M_ｼﾌﾄﾊﾟﾀｰﾝ].[企業CD]";
            $sql .= ",[M_ｼﾌﾄﾊﾟﾀｰﾝ].[ﾊﾟﾀｰﾝCD]";
            $sql .= ",[M_ｼﾌﾄﾊﾟﾀｰﾝ].[ﾊﾟﾀｰﾝ名称]";
            $sql .= ",[M_ｼﾌﾄﾊﾟﾀｰﾝ].[ﾊﾟﾀｰﾝ略称]";
            $sql .= ",[M_ｼﾌﾄﾊﾟﾀｰﾝ].[表示順]";
            $sql .= ",1 AS 新旧店舗設定";
            $sql .= ",[開始時刻]";
            $sql .= ",[終了時刻]";
            $sql .= ",[休憩開始時刻1]";
            $sql .= ",[休憩終了時刻1]";
            $sql .= ",[休憩開始時刻2]";
            $sql .= ",[休憩終了時刻2]";
            $sql .= ",[休憩開始時刻3]";
            $sql .= ",[休憩終了時刻3]";
            $sql .= " FROM [M_ｼﾌﾄﾊﾟﾀｰﾝ] WITH(NOLOCK)";
            $sql .= " WHERE [M_ｼﾌﾄﾊﾟﾀｰﾝ].[企業CD] = :kigyoCode_7 ";
            $sql .= " AND [M_ｼﾌﾄﾊﾟﾀｰﾝ].[店舗CD] = :tenpoCode_5 ";
            $sql .= " AND [M_ｼﾌﾄﾊﾟﾀｰﾝ].[業態CD] = 0";
            if ($displaySetting === "1") {
                $sql .= " AND [M_ｼﾌﾄﾊﾟﾀｰﾝ].[表示制御区分] = 0";
            }

            // ◆業態設定
            $sql .= " UNION ALL";
            $sql .= " SELECT";
            $sql .= " 3 AS ｼﾌﾄﾊﾟﾀｰﾝｸﾞﾙｰﾌﾟ";
            $sql .= ",[M_ｼﾌﾄﾊﾟﾀｰﾝ].[企業CD]";
            $sql .= ",[M_ｼﾌﾄﾊﾟﾀｰﾝ].[ﾊﾟﾀｰﾝCD]";
            $sql .= ",[M_ｼﾌﾄﾊﾟﾀｰﾝ].[ﾊﾟﾀｰﾝ名称]";
            $sql .= ",[M_ｼﾌﾄﾊﾟﾀｰﾝ].[ﾊﾟﾀｰﾝ略称]";
            $sql .= ",[M_ｼﾌﾄﾊﾟﾀｰﾝ].[表示順]";
            $sql .= ",1 AS 新旧店舗設定";
            $sql .= ",[開始時刻]";
            $sql .= ",[終了時刻]";
            $sql .= ",[休憩開始時刻1]";
            $sql .= ",[休憩終了時刻1]";
            $sql .= ",[休憩開始時刻2]";
            $sql .= ",[休憩終了時刻2]";
            $sql .= ",[休憩開始時刻3]";
            $sql .= ",[休憩終了時刻3]";
            $sql .= " FROM [M_ｼﾌﾄﾊﾟﾀｰﾝ] WITH(NOLOCK)";
            $sql .= " LEFT JOIN [M_店舗] WITH(NOLOCK)";
            $sql .= " ON  [M_ｼﾌﾄﾊﾟﾀｰﾝ].[企業CD] = [M_店舗].[企業CD]";
            $sql .= " AND [M_ｼﾌﾄﾊﾟﾀｰﾝ].[業態CD] = [M_店舗].[業態CD]";
            $sql .= " WHERE [M_ｼﾌﾄﾊﾟﾀｰﾝ].[企業CD] = :kigyoCode_8 ";
            $sql .= " AND [M_店舗].[店舗CD] = :tenpoCode_6 ";
            $sql .= " AND [M_ｼﾌﾄﾊﾟﾀｰﾝ].[店舗CD] = 0";
            if ($displaySetting === "1") {
                $sql .= " AND [M_ｼﾌﾄﾊﾟﾀｰﾝ].[表示制御区分] = 0";
            }

            // ◆企業設定
            $sql .= " UNION ALL";
            $sql .= " SELECT";
            $sql .= " 4 AS ｼﾌﾄﾊﾟﾀｰﾝｸﾞﾙｰﾌﾟ";
            $sql .= ",[M_ｼﾌﾄﾊﾟﾀｰﾝ].[企業CD]";
            $sql .= ",[M_ｼﾌﾄﾊﾟﾀｰﾝ].[ﾊﾟﾀｰﾝCD]";
            $sql .= ",[M_ｼﾌﾄﾊﾟﾀｰﾝ].[ﾊﾟﾀｰﾝ名称]";
            $sql .= ",[M_ｼﾌﾄﾊﾟﾀｰﾝ].[ﾊﾟﾀｰﾝ略称]";
            $sql .= ",[M_ｼﾌﾄﾊﾟﾀｰﾝ].[表示順]";
            $sql .= ",1 AS 新旧店舗設定";
            $sql .= ",[開始時刻]";
            $sql .= ",[終了時刻]";
            $sql .= ",[休憩開始時刻1]";
            $sql .= ",[休憩終了時刻1]";
            $sql .= ",[休憩開始時刻2]";
            $sql .= ",[休憩終了時刻2]";
            $sql .= ",[休憩開始時刻3]";
            $sql .= ",[休憩終了時刻3]";
            $sql .= " FROM [M_ｼﾌﾄﾊﾟﾀｰﾝ] WITH(NOLOCK)";
            $sql .= " WHERE [M_ｼﾌﾄﾊﾟﾀｰﾝ].[企業CD] = :kigyoCode_9 ";
            $sql .= " AND [M_ｼﾌﾄﾊﾟﾀｰﾝ].[店舗CD] = 0";
            $sql .= " AND [M_ｼﾌﾄﾊﾟﾀｰﾝ].[業態CD] = 0";
            if ($displaySetting === "1") {
                $sql .= " AND [M_ｼﾌﾄﾊﾟﾀｰﾝ].[表示制御区分] = 0";
            }
            $sql .= ") AS ｼﾌﾄﾊﾟﾀｰﾝﾃﾞｰﾀ ";
            $sql .= ") AS 優先順位付きｼﾌﾄﾊﾟﾀｰﾝﾃﾞｰﾀ_旧所属店舗 ";
            $sql .= " WHERE 優先順位 = 1 ";
            $sql .= " AND 優先順位付きｼﾌﾄﾊﾟﾀｰﾝﾃﾞｰﾀ_新所属店舗.企業CD  = 優先順位付きｼﾌﾄﾊﾟﾀｰﾝﾃﾞｰﾀ_旧所属店舗.企業CD ";
            $sql .= " AND 優先順位付きｼﾌﾄﾊﾟﾀｰﾝﾃﾞｰﾀ_新所属店舗.ﾊﾟﾀｰﾝCD = 優先順位付きｼﾌﾄﾊﾟﾀｰﾝﾃﾞｰﾀ_旧所属店舗.ﾊﾟﾀｰﾝCD ";
            $sql .= " )";
        }
        $sql .= " ORDER BY";
        $sql .= " 新旧店舗設定";
        $sql .= ",[表示順]";
        $sql .= ",[開始時刻]";
        $sql .= ",[終了時刻]";
        $sql .= ",[ﾊﾟﾀｰﾝCD]";

        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
        $stmt->bindIntValue('kigyoCode_2', $kigyoCode);
        $stmt->bindIntValue('kigyoCode_3', $kigyoCode);
        $stmt->bindIntValue('tenpoCode_1', $selectTenpoCode);
        $stmt->bindIntValue('tenpoCode_2', $selectTenpoCode);
        if ($selectNewTenpoCode !== "0") {
            $stmt->bindIntValue('kigyoCode_4', $kigyoCode);
            $stmt->bindIntValue('kigyoCode_5', $kigyoCode);
            $stmt->bindIntValue('kigyoCode_6', $kigyoCode);
            $stmt->bindIntValue('kigyoCode_7', $kigyoCode);
            $stmt->bindIntValue('kigyoCode_8', $kigyoCode);
            $stmt->bindIntValue('kigyoCode_9', $kigyoCode);
            $stmt->bindIntValue('tenpoCode_3', $selectNewTenpoCode);
            $stmt->bindIntValue('tenpoCode_4', $selectNewTenpoCode);
            $stmt->bindIntValue('tenpoCode_5', $selectTenpoCode);
            $stmt->bindIntValue('tenpoCode_6', $selectTenpoCode);
        }

        return $stmt->selectArrayData();
    }

    /**
     * [M_ｼﾌﾄﾊﾟﾀｰﾝ]データ取得
     *
     * @param string $kigyoCode   企業CD
     * @param string $patternCode パターンCD
     * @return array
     * @throws AspitDatabaseException
     * @throws AspitNoRecordException
     */
    public function getShiftPatternData(string $kigyoCode, string $patternCode)
    {
        $sql = <<<sql
SELECT
     企業CD AS 企業ｺｰﾄﾞ
    ,ﾊﾟﾀｰﾝCD AS ﾊﾟﾀｰﾝｺｰﾄﾞ
    ,ﾊﾟﾀｰﾝ名称
    ,ﾊﾟﾀｰﾝ略称
    ,業態CD AS 業態ｺｰﾄﾞ
    ,店舗CD AS 店舗ｺｰﾄﾞ
    ,ISNULL(開始時刻, '') AS 開始時刻
    ,ISNULL(終了時刻, '') AS 終了時刻
    ,ISNULL(休憩開始時刻1, '') AS 休憩開始時刻1
    ,ISNULL(休憩終了時刻1, '') AS 休憩終了時刻1
    ,ISNULL(休憩開始時刻2, '') AS 休憩開始時刻2
    ,ISNULL(休憩終了時刻2, '') AS 休憩終了時刻2
    ,ISNULL(休憩開始時刻3, '') AS 休憩開始時刻3
    ,ISNULL(休憩終了時刻3, '') AS 休憩終了時刻3
    ,表示順
    ,表示制御区分
FROM M_ｼﾌﾄﾊﾟﾀｰﾝ WITH(NOLOCK)
WHERE
    企業CD = :kigyoCode
AND ﾊﾟﾀｰﾝCD = :patternCode
sql;
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('patternCode', $patternCode);

        return $stmt->selectFirstRow();
    }
    //endregion

    //region L_勤怠共通管理F
    /**
     * [L_勤怠共通管理F]レコード登録処理。
     *
     * @param PersonalCostCriteria $criteria 検索条件
     * @return string 処理ID
     * @throws AspitException DBエラー発生時
     */
    public function insertLKintaiCommonControl(PersonalCostCriteria $criteria): string
    {
        //SQL構築
        $sql = <<<SQL
INSERT
INTO [L_勤怠共通管理F] (
  [作成日時]
  , [AspitID]
  , [企業CD]
  , [社員CD]
  , [店舗CD]
  , [年月日]
  , [打刻区分]
  , [打刻時間]
  , [まるめ時間]
  , [カウント]
  , [起動区分]
)
VALUES (
  :createDateTime
  , :aspitID
  , :kigyoCode
  , :shainCode
  , :tenpoCode
  , :nengappi
  , :dakokuKubun
  , :dakokuTime
  , :roundTime
  , :count
  , :exeStartKubun
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $criteria->getCreateDateTime());
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $criteria->getKigyoCode());
        $stmt->bindIntValue('shainCode', $criteria->getShainCode());
        $stmt->bindIntValue('tenpoCode', $criteria->getTenpoCode());
        $stmt->bindStrValue('nengappi', $criteria->getNengappi());
        $stmt->bindIntValue('dakokuKubun', $criteria->getDakokuKubun());
        $stmt->bindStrValue('dakokuTime', $criteria->getDakokuTime());
        $stmt->bindStrValue('roundTime', $criteria->getRoundTime());
        $stmt->bindIntValue('count', $criteria->getCount());
        $stmt->bindIntValue('exeStartKubun', $criteria->getExeStartKubun());
        //INSERT実行＆処理ID取得
        $rowCount = $stmt->executeSql();
        if ($rowCount > 0) {
            //処理IDの取得
            return $this->conn->lastInsertId();
        } else {
            throw new AspitUnexpectedException();
        }
    }

    /**
     * [L_勤怠共通管理F]レコード取得処理。
     * @param string $shoriId
     * @return array L_勤怠共通管理F配列
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException
     */
    public function selectLKintaiCommonControl(string $shoriId): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT [処理結果]
  , [エラー社員CD]
FROM [L_勤怠共通管理F] WITH(NOLOCK)
WHERE [処理ID] = :shoriId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('shoriId', $shoriId);
        return $stmt->selectFirstRow();
    }
    //endregion

    //region 従業員応援可能店舗情報
    /**
     * 応援可能店舗情報取得SQL作成
     * 従業員別・店舗別の応援先店舗情報を加味し、応援可能店舗の情報を取得するSQLを返す
     *
     * @param string $prefix             パラメータプレフィックス。
     * @param string $isSpecificEmployee 社員を特定するか（"0"：しない、"1"：する）
     * @return string
     */
    public function getSelectedOuenTenpoSubQuery(string $prefix, string $isSpecificEmployee = "0"): string
    {
        //SQL構築
        $sql = "";

        // 従業員別の応援先設定取得
        $sql .= " SELECT ";
        $sql .= "      M_社員.企業CD ";
        $sql .= "     ,M_従業員別応援先店舗.応援先店舗CD AS 応援先店舗CD ";
        $sql .= "     ,M_社員.社員CD ";
        $sql .= "     ,M_社員.店舗CD ";
        $sql .= "     ,M_社員.新店舗CD ";
        $sql .= "     ,M_社員.新店舗開始日 ";
        $sql .= "     ,M_従業員別応援先店舗.応援交通費 AS 応援交通費 ";
        $sql .= "     ,M_従業員別応援先店舗.交通費支払元 AS 交通費支払元 ";
        $sql .= " FROM [M_社員] AS M_社員 WITH(NOLOCK) ";
        $sql .= " LEFT JOIN [M_従業員別応援先店舗] AS M_従業員別応援先店舗 WITH(NOLOCK)  ";
        $sql .= " ON ";
        $sql .= "     M_社員.企業CD = M_従業員別応援先店舗.企業CD ";
        $sql .= " AND M_社員.社員CD = M_従業員別応援先店舗.社員CD ";
        $sql .= " WHERE ";
        $sql .= "     M_社員.企業CD = :kigyoCode_{$prefix}_0 ";
        if ($isSpecificEmployee === "1") {
            $sql .= " AND M_社員.社員CD = :employeeCode_{$prefix}_0 ";
        }
        $sql .= " AND M_社員.応援区分 = 1 ";
        $sql .= " AND M_従業員別応援先店舗.企業CD IS NOT NULL ";

        // 店舗別の応援先設定取得
        $sql .= " UNION ";
        $sql .= " SELECT ";
        $sql .= "      M_社員.企業CD ";
        $sql .= "     ,M_店舗別応援先店舗.応援先店舗CD AS 応援先店舗CD ";
        $sql .= "     ,M_社員.社員CD ";
        $sql .= "     ,M_社員.店舗CD ";
        $sql .= "     ,M_社員.新店舗CD ";
        $sql .= "     ,M_社員.新店舗開始日 ";
        $sql .= "     ,M_店舗別応援先店舗.応援交通費 AS 応援交通費 ";
        $sql .= "     ,M_店舗別応援先店舗.交通費支払元 AS 交通費支払元 ";
        $sql .= " FROM [M_社員] AS M_社員 WITH(NOLOCK) ";
        $sql .= " LEFT JOIN [M_店舗別応援先店舗] AS M_店舗別応援先店舗 WITH(NOLOCK)  ";
        $sql .= " ON ";
        $sql .= "     M_社員.企業CD = M_店舗別応援先店舗.企業CD ";
        $sql .= " AND CASE WHEN M_社員.新店舗開始日 > :targetDate_{$prefix}_0 THEN M_社員.店舗CD ELSE M_社員.新店舗CD END = M_店舗別応援先店舗.店舗CD  ";
        $sql .= " WHERE ";
        $sql .= "     M_社員.企業CD = :kigyoCode_{$prefix}_1 ";
        if ($isSpecificEmployee === "1") {
            $sql .= " AND M_社員.社員CD = :employeeCode_{$prefix}_1 ";
        }
        $sql .= " AND M_社員.応援区分 = 1 ";
        $sql .= " AND M_店舗別応援先店舗.企業CD IS NOT NULL ";
        $sql .= " AND NOT EXISTS ( ";
        $sql .= " SELECT *  FROM [M_従業員別応援先店舗] WITH(NOLOCK) ";
        $sql .= " WHERE M_社員.企業CD = M_従業員別応援先店舗.企業CD ";
        $sql .= " AND  M_社員.社員CD = M_従業員別応援先店舗.社員CD ";
        $sql .= " ) ";

        // 従業員別・店舗別の設定がない場合の応援先設定取得
        $sql .= " UNION ";
        $sql .= " SELECT ";
        $sql .= "      DISTINCT TMP_応援先設定.企業CD ";
        $sql .= "     ,TMP_応援先設定.応援先店舗CD ";
        $sql .= "     ,TMP_応援先設定.社員CD ";
        $sql .= "     ,TMP_応援先設定.店舗CD ";
        $sql .= "     ,TMP_応援先設定.新店舗CD ";
        $sql .= "     ,TMP_応援先設定.新店舗開始日 ";
        $sql .= "     ,TMP_応援先設定.応援交通費 ";
        $sql .= "     ,TMP_応援先設定.交通費支払元 ";
        $sql .= " FROM ( ";

        $sql .= "       SELECT ";
        $sql .= "            M_社員.企業CD ";
        $sql .= "           ,M_店舗.店舗CD AS 応援先店舗CD ";
        $sql .= "           ,M_社員.社員CD ";
        $sql .= "           ,M_社員.店舗CD ";
        $sql .= "           ,M_社員.新店舗CD ";
        $sql .= "           ,M_社員.新店舗開始日 ";
        $sql .= "           ,0 AS 応援交通費 ";
        $sql .= "           ,ISNULL(TMP_店舗別勤怠基本.交通費支払元, 0) AS 交通費支払元 ";
        $sql .= "       FROM [M_店舗] AS M_店舗 WITH(NOLOCK) ";
        $sql .= "       INNER JOIN [M_社員] AS M_社員 WITH(NOLOCK) ";
        $sql .= "       ON ";
        $sql .= "           M_店舗.企業CD = M_社員.企業CD ";
        if ($isSpecificEmployee === "1") {
            $sql .= "       AND M_社員.社員CD = :employeeCode_{$prefix}_2 ";
        }
        $sql .= "       LEFT JOIN [M_従業員別応援先店舗] AS M_従業員別応援先店舗 WITH(NOLOCK) ";
        $sql .= "       ON ";
        $sql .= "           M_店舗.企業CD = M_従業員別応援先店舗.企業CD ";
        $sql .= "       AND M_社員.社員CD = M_従業員別応援先店舗.社員CD ";
        $sql .= "       LEFT JOIN [M_店舗別応援先店舗] AS M_店舗別応援先店舗 WITH(NOLOCK)  ";
        $sql .= "       ON ";
        $sql .= "           M_社員.企業CD = M_店舗別応援先店舗.企業CD ";
        $sql .= "       AND CASE WHEN M_社員.新店舗開始日 > :targetDate_{$prefix}_1 THEN M_社員.店舗CD ELSE M_社員.新店舗CD END = M_店舗別応援先店舗.店舗CD  ";
        $sql .= "       LEFT JOIN TMP_店舗別勤怠基本 WITH(NOLOCK) ";
        $sql .= "       ON ";
        $sql .= "           TMP_店舗別勤怠基本.企業CD = M_店舗.企業CD ";
        $sql .= "       AND TMP_店舗別勤怠基本.店舗CD = CASE WHEN M_社員.新店舗開始日 > :targetDate_{$prefix}_2 THEN M_社員.店舗CD ELSE M_社員.新店舗CD END ";
        $sql .= "       WHERE ";
        $sql .= "           M_店舗.企業CD = :kigyoCode_{$prefix}_2 ";
        $sql .= "       AND (  ";
        $sql .= "               (     M_社員.応援区分 = 1 ";
        $sql .= "                 AND M_従業員別応援先店舗.企業CD IS NULL ";
        $sql .= "                 AND M_店舗別応援先店舗.企業CD IS NULL ";
        $sql .= "               )  ";
        $sql .= "               OR  ";
        $sql .= "               ( ";
        $sql .= "                     CASE WHEN M_社員.新店舗開始日 > :targetDate_{$prefix}_3 THEN M_社員.店舗CD ELSE M_社員.新店舗CD END = M_店舗.店舗CD  ";
        $sql .= "               )  ";
        $sql .= "           )  ";
        $sql .= "       ) TMP_応援先設定 ";
        $sql .= " WHERE ";
        $sql .= " NOT EXISTS ";
        $sql .= "     ( ";
        $sql .= "         SELECT * ";
        $sql .= "         FROM  M_店舗別応援先店舗 WITH(NOLOCK) ";
        $sql .= "         WHERE ";
        $sql .= "             M_店舗別応援先店舗.企業CD = TMP_応援先設定.企業CD ";
        $sql .= "         AND M_店舗別応援先店舗.店舗CD = CASE WHEN TMP_応援先設定.新店舗開始日 <= :targetDate_{$prefix}_4 THEN TMP_応援先設定.新店舗CD ELSE TMP_応援先設定.店舗CD END ";
        $sql .= "         AND M_店舗別応援先店舗.応援先店舗CD = TMP_応援先設定.応援先店舗CD ";
        $sql .= "     ) ";
        $sql .= " AND NOT EXISTS ";
        $sql .= "     ( ";
        $sql .= "         SELECT * ";
        $sql .= "         FROM  M_従業員別応援先店舗 WITH(NOLOCK) ";
        $sql .= "         INNER JOIN M_社員 WITH (NOLOCK) ";
        $sql .= "         ON M_従業員別応援先店舗.企業CD = M_社員.企業CD  ";
        if ($isSpecificEmployee === "1") {
            $sql .= "         AND M_社員.社員CD = :employeeCode_{$prefix}_3 ";
        }
        $sql .= "         WHERE ";
        $sql .= "             M_従業員別応援先店舗.企業CD = TMP_応援先設定.企業CD ";
        $sql .= "         AND M_従業員別応援先店舗.社員CD = TMP_応援先設定.社員CD ";
        $sql .= "         AND M_従業員別応援先店舗.応援先店舗CD  = TMP_応援先設定.応援先店舗CD  ";
        if ($isSpecificEmployee === "1") {
            $sql .= "         AND M_従業員別応援先店舗.社員CD = :employeeCode_{$prefix}_4 ";
        }
        $sql .= "     ) ";


        return $sql;
    }

    /**
     * getSelectedOuenTenpoSubQuery()用のパラメータバインド処理。
     *
     * @param AspitStatement $stmt               ステートメント
     * @param string         $prefix             パラメータプレフィックス。getSelectedOuenTenpoSubQueryと同じものを設定する。
     * @param string         $kigyoCode          企業CD
     * @param string         $targetDate         対象年月日(yyyy/MM/dd)
     * @param string         $employeeCode       社員CD
     * @param string         $isSpecificEmployee 社員を特定するか（"0"：しない、"1"：する）
     * @throws AspitDatabaseUnexpectedException
     */
    protected function bindSelectedOuenTenpoSubQueryValue(AspitStatement $stmt, string $prefix, string $kigyoCode, string $targetDate, string $employeeCode = "0", string $isSpecificEmployee = "0")
    {
        try {
            $stmt->bindStrValue("targetDate_{$prefix}_0", $targetDate);
            $stmt->bindStrValue("targetDate_{$prefix}_1", $targetDate);
            $stmt->bindStrValue("targetDate_{$prefix}_2", $targetDate);
            $stmt->bindStrValue("targetDate_{$prefix}_3", $targetDate);
            $stmt->bindStrValue("targetDate_{$prefix}_4", $targetDate);
            $stmt->bindIntValue("kigyoCode_{$prefix}_0", $kigyoCode);
            $stmt->bindIntValue("kigyoCode_{$prefix}_1", $kigyoCode);
            $stmt->bindIntValue("kigyoCode_{$prefix}_2", $kigyoCode);
            if ($isSpecificEmployee === "1") {
                $stmt->bindIntValue("employeeCode_{$prefix}_0", $employeeCode);
                $stmt->bindIntValue("employeeCode_{$prefix}_1", $employeeCode);
                $stmt->bindIntValue("employeeCode_{$prefix}_2", $employeeCode);
                $stmt->bindIntValue("employeeCode_{$prefix}_3", $employeeCode);
                $stmt->bindIntValue("employeeCode_{$prefix}_4", $employeeCode);
            }
        } catch (AspitDatabaseArgumentException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }
    //endregion

    /**
     * [M_勤怠基本]の存在チェックを行う
     *
     * @param string $kigyoCode ﾛｸﾞｵﾝ企業CD
     * @return bool レコード有無
     * @throws AspitDatabaseArgumentException
     * @throws AspitDatabaseException
     */
    public function selectExistKintaiMaster(string $kigyoCode): bool
    {
        $sql = <<<SQL
SELECT 企業CD
FROM M_勤怠基本 WITH (NOLOCK)
WHERE 企業CD = :kigyoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        //存在チェック
        return $stmt->selectExistData();
    }

    use GetsudoTrait;
    use NendoTrait;
}

