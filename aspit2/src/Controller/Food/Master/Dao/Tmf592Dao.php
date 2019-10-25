<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Enum\ConnectionNo;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Utility\DateTimeUtility;


/**
 * 「勤怠基本マスタ 勤務区分設定」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
class Tmf592Dao extends BaseAspitFoodDao
{

    const MAX_LINE_NUMBER = 26;

    private const RE_CALCULATE_KUBUN_PERSONAL_COST = '1'; //再計算対象 人件費

    /**
     * コンストラクタ。
     *
     * @param AspitItem $info Aspit基盤情報。
     */
    public function __construct(AspitItem $info)
    {
        parent::__construct($info, ConnectionNo::KINTAI);
    }

    /**
     * [M_勤怠基本](自企業)取得
     *
     * @return array
     * @throws AspitDatabaseException
     */
    public function selectMKintaiMasterOwnKigyo():array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  [企業CD]
  , [締日]
  , [月度ﾌﾗｸﾞ]
  , [締日PA]
  , [月度ﾌﾗｸﾞPA]
  , [日付切替時刻]
  , [単価1開始時間]
  , [深夜区分1]
  , [単価2開始時間]
  , [深夜区分2]
  , [単価3開始時間]
  , [深夜区分3]
  , [単価4開始時間]
  , [深夜区分4]
  , [金額計算端数]
  , [深夜残業率]
  , [休出残業率]
  , [出勤時間]
  , [出勤まるめ]
  , [遅刻時間]
  , [遅刻まるめ]
  , [早退時間]
  , [早退まるめ]
  , [休憩時間]
  , [休憩まるめ]
  , [普通残業上限]
  , [深夜残業上限]
  , [休出残業上限]
  , [普通残業端数]
  , [普通残業まるめ]
  , [深夜残業端数]
  , [深夜残業まるめ]
  , [休出残業端数]
  , [休出残業まるめ]
  , [WEB修正区分]
  , [EXE修正区分]
  , [退勤時間設定区分]
  , [人件費まるめ区分]
  , [人件費適用区分]
  , [ｼﾌﾄ反映ﾌﾗｸﾞ]
  , [ｶｳﾝﾄ1名称]
  , [ｶｳﾝﾄ2名称]
  , [ｶｳﾝﾄ3名称]
  , [ｶｳﾝﾄ4名称]
  , [ｶｳﾝﾄ5名称]
  , [ｶｳﾝﾄ1単価]
  , [ｶｳﾝﾄ2単価]
  , [ｶｳﾝﾄ3単価]
  , [ｶｳﾝﾄ4単価]
  , [ｶｳﾝﾄ5単価]
  , [ｶｳﾝﾄ1計上区分]
  , [ｶｳﾝﾄ2計上区分]
  , [ｶｳﾝﾄ3計上区分]
  , [ｶｳﾝﾄ4計上区分]
  , [ｶｳﾝﾄ5計上区分]
  , [本部承認区分]
  , [新旧勤怠管理区分]
  , [休憩打刻区分]
  , [休憩ﾎﾞﾀﾝ表示区分]
  , [休憩設定時間1]
  , [休憩設定時間2]
  , [静紋最大登録数]
  , [休憩時間まるめ区分]
  , [人件費表示時給者]
  , [人件費表示日給者]
  , [人件費表示月給者]
  , [月給計上]
  , [交通費計上]
  , [人件費表示区分]
  , [日付切替区分]
  , [退勤時間]
  , [研修完了時処理区分]
  , [社員研修期間区分]
  , [社員研修在籍期間月日区分]
  , [社員研修期間]
  , [ﾊﾟｰﾄ研修期間区分]
  , [ﾊﾟｰﾄ研修在籍期間月日区分]
  , [ﾊﾟｰﾄ研修期間]
  , [ｱﾙﾊﾞｲﾄ研修期間区分]
  , [ｱﾙﾊﾞｲﾄ研修在籍期間月日区分]
  , [ｱﾙﾊﾞｲﾄ研修期間]
  , [人件費累計開始日]
  , [人件費累計開始日PA]
  , [交通費加算区分]
  , [交通費支払元]
  , [部署管理単位]
  , [時間表示方法]
  , [勤怠実績修正区分]
  , [勤怠実績応援区分]
  , [勤怠実績応援区分PA]
  , [入社前猶予期間]
  , [退社後猶予期間]
  , [勤怠確認ｴﾗｰﾌﾗｸﾞ]
  , [応援時間まるめ適用区分]
  , [有休管理設定ﾌﾗｸﾞ]
  , [単価時間帯使用数]
  , [カウント使用数]
  , [勤怠実績警告使用ﾌﾗｸﾞ]
  , [再計算区分]
  , [再計算時刻]
  , [遅刻早退計算区分]
  , [遅刻早退計算区分P]
  , [遅刻早退計算区分A]
  , [個人情報入力区分]
  , [法定内残業区分]
  , [単価まるめ区分]
  , [時間外休出深夜計算順]
  , [曜日計算順]
  , [応援計算順]
  , [月給変動単価算出区分]
  , [時間外区分]
  , [週40時間超過ﾌﾗｸﾞ]
  , [深夜時間ﾌﾗｸﾞ]
  , [休日出勤ﾌﾗｸﾞ]
  , [欠勤適用ﾌﾗｸﾞ]
  , [休暇適用ﾌﾗｸﾞ]
  , [調整人件費使用数]
  , [調整人件費1名称]
  , [調整人件費2名称]
  , [調整人件費3名称]
  , [単価時間帯1名称]
  , [単価時間帯2名称]
  , [単価時間帯3名称]
  , [単価時間帯4名称]
  , [企業交通費上限]
  , [手当1名称]
  , [手当2名称]
  , [手当3名称]
  , [手当4名称]
  , [手当5名称]
  , [控除1名称]
  , [控除2名称]
  , [控除3名称]
  , [控除4名称]
  , [控除5名称]
  , [ﾏｲｶｰ交通費単価切替日]
  , [ﾘｯﾀｰ旧単価]
  , [ﾘｯﾀｰ新単価]
  , [走行距離]
  , [研修終了通知ﾌﾗｸﾞ]
  , [打刻まるめ区分]
  , [勤怠使用区分]
  , [データ移行中ﾌﾗｸﾞ]
  , [ｼﾌﾄ使用区分]
 FROM M_勤怠基本 WITH(NOLOCK)
 WHERE M_勤怠基本.企業CD = :kigyoCode
 
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindDecValue('kigyoCode', $this->getAspitSession()->workComCode());
        //SQL実行
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseException('企業マスタ設定なし');
        }

    }

    /**
     * [MNT_勤怠基本勤務区分分類]取得
     *
     * @return array
     * @throws AspitDatabaseException
     */
    public function selectMntKintaiBaseWorkKubunBunrui()
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  MNT_勤怠基本勤務区分分類.分類
  , MNT_勤怠基本勤務区分分類.種別 
  , MNT_勤怠基本勤務区分分類.分類名称 
FROM MNT_勤怠基本勤務区分分類 WITH (NOLOCK)

SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        return $stmt->selectArrayData();
    }

    /**
     * [M_勤怠基本勤務区分設定]取得
     *
     * @param string $holidayShiftFlag 休日出勤ﾌﾗｸﾞ
     * @return array
     * @throws AspitDatabaseException
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function selectKintaiBaseWorkKubunSetting(string $holidayShiftFlag)
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  基本設定.[区分]
  , ISNULL(企業固定.[名称], 基本設定.[名称]) AS 名称
  , ISNULL(企業固定.[分類], 基本設定.[分類]) AS 分類
  , MNT_勤怠基本勤務区分分類.分類名称
  , ISNULL(企業固定.[略称], 基本設定.[略称]) AS 略称
  , ISNULL(企業固定.[掛率], 基本設定.[掛率]) AS 掛率
  , ISNULL(企業固定.[表示順], 基本設定.[表示順]) AS 表示順
  , CASE WHEN ISNULL(企業固定.[企業CD], 0) = 0 AND 基本設定.[区分] <= 6 THEN 0 ELSE 1 END AS 企業設定フラグ
FROM [M_勤怠基本勤務区分設定] AS 基本設定 WITH(NOLOCK)
LEFT JOIN [M_勤怠基本勤務区分設定_企業固定] AS 企業固定 WITH(NOLOCK)
ON 企業固定.企業CD = :kigyoCode1
AND 企業固定.区分 = 基本設定.区分
LEFT JOIN MNT_勤怠基本勤務区分分類 WITH(NOLOCK)
ON MNT_勤怠基本勤務区分分類.分類 = ISNULL(企業固定.[分類], 基本設定.[分類])
WHERE
 基本設定.[企業CD] IN (0, :kigyoCode2)
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode1', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('kigyoCode2', $this->getAspitSession()->workComCode());
        $tempList = $stmt->selectArrayData();
        $tempListSort = [];
        //設定のある勤務区分を[区分]をキーに配列化
        foreach ($tempList as $key => $row) {
            $tempListSort[$row['区分']]['名称'] = $row['名称'];
            $tempListSort[$row['区分']]['分類'] = $row['分類'];
            $tempListSort[$row['区分']]['分類名称'] = $row['分類名称'];
            $tempListSort[$row['区分']]['略称'] = $row['略称'];
            $tempListSort[$row['区分']]['掛率'] = $row['掛率'];
            $tempListSort[$row['区分']]['表示順'] = $row['表示順'];
        }

        //表示用に区分0～26の配列にセット
        $resultList = [];
        for ($idx = 0; $idx <= self::MAX_LINE_NUMBER; $idx++) {
            if(isset($tempListSort[$idx]['名称'])){
                $resultList[$idx]['名称'] = $tempListSort[$idx]['名称'] !== '' ? $tempListSort[$idx]['名称'] : '';
                $resultList[$idx]['分類'] = $tempListSort[$idx]['分類'] !== '' ? $tempListSort[$idx]['分類'] : '';
                $resultList[$idx]['分類名称'] = $tempListSort[$idx]['分類名称'] !== '' ? $tempListSort[$idx]['分類名称'] : '';
                $resultList[$idx]['略称'] = $tempListSort[$idx]['略称'] !== '' ? $tempListSort[$idx]['略称'] : '';
                $resultList[$idx]['掛率'] = $holidayShiftFlag === '1' && $tempListSort[$idx]['掛率'] !== '' && ($tempListSort[$idx]['分類'] === '2') ? $tempListSort[$idx]['掛率'] : '';
                $resultList[$idx]['表示順'] = $tempListSort[$idx]['表示順'] !== '' ? $tempListSort[$idx]['表示順'] : '';
            }else{
                $resultList[$idx]['名称'] = '';
                $resultList[$idx]['分類'] = '';
                $resultList[$idx]['分類名称'] = '';
                $resultList[$idx]['略称'] = '';
                $resultList[$idx]['掛率'] = '';
                $resultList[$idx]['表示順'] = '';
            }
        }
        return $resultList;
    }

    /**
     * [M_勤怠基本]取得
     *
     * @return array
     * @throws AspitDatabaseException
     */
    public function selectKintaiMaster()
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  M_勤怠基本.休日出勤ﾌﾗｸﾞ
, M_勤怠基本.締日
, M_勤怠基本.締日PA
, M_勤怠基本.月度ﾌﾗｸﾞ
, M_勤怠基本.月度ﾌﾗｸﾞPA
FROM M_勤怠基本 WITH (NOLOCK)
WHERE 企業CD = :kigyoCode

SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            Throw new AspitDatabaseException($this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '勤怠基本'));
        }
    }

    /**
     * [B_勤怠実績F]の使用されている勤務区分とその分類CDを取得
     *
     * @param array $dataList 更新値
     * @return array
     * @throws AspitDatabaseException
     */
    public function selectKintaiUsingWorkKubun(array $dataList)
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  B_勤怠実績F.勤務区分
  , TMP_勤務区分.分類
FROM B_勤怠実績F WITH(NOLOCK)
  INNER JOIN ( 
    SELECT
      M_店舗.企業CD
      , M_店舗.店舗CD 
      , CASE WHEN M_店舗.FCｵｰﾅｰ企業CD <> 0 AND ISNULL(M_企業修正.ＦＣ店舗設定, 0) = 0 THEN M_店舗.FCｵｰﾅｰ企業CD ELSE M_店舗.企業CD END AS 設定ｵｰﾅｰ企業CD
    FROM M_店舗 WITH(NOLOCK)
      LEFT JOIN M_企業修正 WITH(NOLOCK)
        ON M_企業修正.企業CD = M_店舗.FCｵｰﾅｰ企業CD 
    WHERE
      -- 自店舗
      (M_店舗.企業CD = :kigyoCode1 AND M_店舗.FCｵｰﾅｰ企業CD = 0)
      -- FCｵｰﾅｰ企業の設定に準拠しない自店舗
      OR (M_店舗.企業CD = :kigyoCode2 AND M_店舗.FCｵｰﾅｰ企業CD <> 0 AND ISNULL(M_企業修正.ＦＣ店舗設定, 0) = 0)
      -- FC管理のFC店舗
      OR (M_店舗.FCｵｰﾅｰ企業CD = :kigyoCode3 AND ISNULL(M_企業修正.ＦＣ店舗設定, 0) = 1)
  ) AS 勤務区分使用店舗 
    ON 勤務区分使用店舗.企業CD = B_勤怠実績F.企業CD 
    AND 勤務区分使用店舗.店舗CD = B_勤怠実績F.店舗CD 
    INNER JOIN (
        SELECT [企業CD]
          , [区分]
          , [名称]
          , [種別]
          , [分類]
          , [略称]
          , [掛率]
          , [表示順]
        FROM M_勤怠基本勤務区分設定 WITH (NOLOCK) 
        WHERE M_勤怠基本勤務区分設定.企業CD = :kigyoCode4
        UNION
        SELECT [企業CD]
          , [区分]
          , [名称]
          , [種別]
          , [分類]
          , [略称]
          , [掛率]
          , [表示順] 
        FROM M_勤怠基本勤務区分設定_企業固定 WITH (NOLOCK) 
        WHERE M_勤怠基本勤務区分設定_企業固定.企業CD = :kigyoCode5
     ) AS TMP_勤務区分
     ON TMP_勤務区分.企業CD = 勤務区分使用店舗.企業CD 
     AND TMP_勤務区分.区分 = B_勤怠実績F.勤務区分 
WHERE B_勤怠実績F.年月日 BETWEEN :nengappiFrom AND :nengappiTo
GROUP BY
  B_勤怠実績F.勤務区分, TMP_勤務区分.分類
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode1', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('kigyoCode2', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('kigyoCode3', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('kigyoCode4', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('kigyoCode5', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('nengappiFrom', date_create($dataList['updateDatetime'])->modify('-2 year')->format('Y') . '/01/01');
        $stmt->bindStrValue('nengappiTo', date_create($dataList['updateDatetime'])->format(DateTimeUtility::DATE));

        $temp = $stmt->selectArrayData();

        $resultList = [];
        foreach ($temp as $key => $row) {
            $resultList[$row['勤務区分']] = $row['分類'];
        }

        return $resultList;
    }

    /**
     * [M_勤怠基本勤務区分設定]削除処理
     *
     * @return int 削除数
     * @throws AspitDatabaseException
     */
    public function deleteWorkKubunSetting(): int
    {
        $sql = <<<SQL
DELETE FROM [dbo].M_勤怠基本勤務区分設定
WHERE [dbo].M_勤怠基本勤務区分設定.企業CD = :kigyoCode
SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        //SQL実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    /**
     * [M_勤怠基本勤務区分設定_企業固定]削除処理
     *
     * @return int 削除数
     * @throws AspitDatabaseException
     */
    public function deleteWorkKubunSettingKigyo(): int
    {
        $sql = <<<SQL
DELETE FROM [dbo].M_勤怠基本勤務区分設定_企業固定
WHERE [dbo].M_勤怠基本勤務区分設定_企業固定.企業CD = :kigyoCode
SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        //SQL実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    /**
     * [M_勤怠基本勤務区分設定]登録処理
     *
     * @param array  $dataList            登録用データ
     * @param string $workKubun           区分
     * @param string $workName            名称
     * @param string $workType            種別
     * @param string $bunrui              分類
     * @param string $workShortName       略称
     * @param string $holidayShiftTankaUp 掛率
     * @param string $displayOrder        表示順
     * @return int 登録数
     * @throws AspitDatabaseException
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function insertWorkKubunSetting(array $dataList,
                                           string $workKubun,
                                           string $workName,
                                           string $workType,
                                           string $bunrui,
                                           string $workShortName,
                                           string $holidayShiftTankaUp,
                                           string $displayOrder): int
    {
        $sql = <<<SQL
INSERT INTO [M_勤怠基本勤務区分設定] ( 
  企業CD
  , [区分]
  , [名称]
  , [種別]
  , [分類]
  , [略称]
  , [掛率]
  , [表示順]
  , [ﾕｰｻﾞID]
  , [更新日付]
) 
VALUES ( 
  :kigyoCode
  , :workKubun
  , :workName
  , :workType
  , :bunrui
  , :workShortName
  , :holidayShiftTankaUp
  , :displayOrder
  , :userId
  , :updateDatetime
) 
SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDatetime', $dataList['updateDatetime']);

        $stmt->bindStrValue('workKubun', $workKubun);
        $stmt->bindStrValue('workName', $workName);
        $stmt->bindStrValue('workType', $workType);
        $stmt->bindStrValue('bunrui', $bunrui);
        $stmt->bindStrValue('workShortName', $workShortName);
        $stmt->bindStrValue('holidayShiftTankaUp', $bunrui === '2' || $bunrui === '3' ? $holidayShiftTankaUp : '0');
        $stmt->bindStrValue('displayOrder', $displayOrder !== '' ? $displayOrder : '99');


        //SQL実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    /**
     * [M_勤怠基本勤務区分設定_企業固定]登録処理
     *
     * @param array  $dataList            登録用データ
     * @param string $workKubun           区分
     * @param string $workName            名称
     * @param string $workType            種別
     * @param string $bunrui              分類
     * @param string $workShortName       略称
     * @param string $holidayShiftTankaUp 掛率
     * @param string $displayOrder        表示順
     * @return int 登録数
     * @throws AspitDatabaseException
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function insertWorkKubunKigyoSetting(array $dataList,
                                                string $workKubun,
                                                string $workName,
                                                string $workType,
                                                string $bunrui,
                                                string $workShortName,
                                                string $holidayShiftTankaUp,
                                                string $displayOrder): int
    {
        $sql = <<<SQL
INSERT INTO [M_勤怠基本勤務区分設定_企業固定] ( 
  企業CD
  , [区分]
  , [名称]
  , [種別]
  , [分類]
  , [略称]
  , [掛率]
  , [表示順]
  , [ﾕｰｻﾞID]
  , [更新日付]
) 
VALUES ( 
  :kigyoCode
  , :workKubun
  , :workName
  , :workType
  , :bunrui
  , :workShortName
  , :holidayShiftTankaUp
  , :displayOrder
  , :userId
  , :updateDatetime
) 
SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDatetime', $dataList['updateDatetime']);

        $stmt->bindStrValue('workKubun', $workKubun);
        $stmt->bindStrValue('workName', $workName);
        $stmt->bindStrValue('workType', $workType);
        $stmt->bindStrValue('bunrui', $bunrui);
        $stmt->bindStrValue('workShortName', $workShortName);
        $stmt->bindStrValue('holidayShiftTankaUp', $bunrui === '2' || $bunrui === '3' ? $holidayShiftTankaUp : '0');
        $stmt->bindStrValue('displayOrder', $displayOrder !== '' ? $displayOrder : '99');


        //SQL実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

 #region 再計算対象

    /**
     * 再計算対象ワーク登録処理
     *
     * @param array  $dataList    ['マスタ']マスタ値 ['更新値']更新値
     * @param string $getsudo     月度
     * @param array  $getsudoDate 'from' -> 月度開始日 'to' -> 月度終了日
     * @param bool   $isShain     true:社員 false:PA
     * @throws AspitDatabaseException
     */
    public function insertKintaiReCalculatePersonalCost_Work(array $dataList,
                                                             string $getsudo,
                                                             array $getsudoDate,
                                                             bool $isShain)
    {
        if ($isShain) {
            $sqlShainKubun = ' AND [TMP_社員].[社員区分] = 0';
        } else {
            $sqlShainKubun = ' AND [TMP_社員].[社員区分] <> 0';
        }

        /** @noinspection SqlResolve */
        $sql = <<<SQL
INSERT INTO WM_勤怠実績再計算対象社員
(
 [作成日時] 
,[AspitID] 
,[企業CD] 
,[社員CD] 
,[対象月度] 
,[入力元区分] 
,[再計算対象区分] 
,[対象月度開始日] 
,[対象月度終了日] 
,[給与区分] 
,[時間まるめ再計算ﾌﾗｸﾞ]
)
SELECT
  :createDatetime1
, :aspitId1
, [TMP_社員].[企業CD]
, [TMP_社員].[社員CD]
, :targetGetsudo
, 1 --勤怠基本マスタ
, :reCalculateTargetKubun
, :targetDateFrom1
, :targetDateTo1
, [TMP_社員].[給与区分]
, :timeRoundReCalculateFlag1
FROM (
{$this->createSQLReCalculateTargetShainInformation()}
) AS TMP_社員
WHERE [TMP_社員].[参照企業CD] = :kigyoCode
{$sqlShainKubun}

--B_勤怠実績締集計Fに存在しない
AND NOT EXISTS(
 SELECT * 
 FROM [B_勤怠実績締集計F] WITH(NOLOCK) 
 WHERE [B_勤怠実績締集計F].[企業CD]  =[TMP_社員].[企業CD] 
 AND [B_勤怠実績締集計F].[社員CD] = [TMP_社員].[社員CD] 
 AND [B_勤怠実績締集計F].[年月] =  :createSQLKintaiShimeTotalNengetsu 
)

--B_勤怠再計算対象Fに存在しない
AND NOT EXISTS(
 SELECT * 
 FROM [B_勤怠実績再計算対象] WITH(NOLOCK) 
 WHERE [B_勤怠実績再計算対象].[企業CD]  =[TMP_社員].[企業CD] 
 AND [B_勤怠実績再計算対象].[社員CD] = [TMP_社員].[社員CD] 
 AND [B_勤怠実績再計算対象].[対象月度] = :createSQLReCalculateTargetGetsudo 
 AND [B_勤怠実績再計算対象].[入力元区分] = 1 
 AND [B_勤怠実績再計算対象].[時間まるめ再計算ﾌﾗｸﾞ] >= :timeRoundReCalculateFlag2 --[時間まるめ再計算ﾌﾗｸﾞ]が1の場合、0のレコードは必要なし
 AND [B_勤怠実績再計算対象].[再計算対象区分] = :createSQLReCalculateTargetReCalculateTargetKubun 
)

SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDatetime1', $dataList['updateDatetime']);
        $stmt->bindStrValue('aspitId1', $this->getAspitSession()->aspitId());
        $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('targetGetsudo', $getsudo);
        $stmt->bindDecValue('reCalculateTargetKubun', self::RE_CALCULATE_KUBUN_PERSONAL_COST);
        $stmt->bindStrValue('targetDateFrom1', $getsudoDate['from']);
        $stmt->bindStrValue('targetDateTo1', $getsudoDate['to']);

        $stmt->bindStrValue('reCalculateTargetShainInformationUpdateDatetime', $dataList['updateDatetime']);
        $stmt->bindStrValue('reCalculateTargetShainInformationDate', $getsudoDate['from']);

        $stmt->bindStrValue('createSQLKintaiShimeTotalNengetsu', $getsudo);

        $stmt->bindStrValue('createSQLReCalculateTargetGetsudo', $getsudo);
        $stmt->bindDecValue('createSQLReCalculateTargetReCalculateTargetKubun', self::RE_CALCULATE_KUBUN_PERSONAL_COST);

        $stmt->bindDecValue('timeRoundReCalculateFlag1', '0');
        $stmt->bindDecValue('timeRoundReCalculateFlag2', '0');

        //SQL実行
        $stmt->executeSql();

    }

    /**
     * 社員情報取得ＳＱＬ作成
     *
     * @return string
     */
    public function createSQLReCalculateTargetShainInformation(): string
    {
        $sql = '';
        $sql .= '  SELECT ';
        $sql .= '    [M_社員].[企業CD] ';
        $sql .= '  , [M_社員].[社員CD] ';
        $sql .= '  , [M_社員].[社員区分] ';
        $sql .= '  , [M_社員].[給与区分] ';
        $sql .= '  , [M_社員].[交通費区分] ';
        $sql .= '  , [M_社員].[交通費上限] ';
        $sql .= '  , [M_社員].[交通費] ';
        $sql .= '  , [M_社員].[新交通費] ';
        $sql .= '  , CASE WHEN [M_社員].[新店舗開始日] <= :reCalculateTargetShainInformationUpdateDatetime ';
        $sql .= '      THEN [M_社員].[新店舗CD] ';
        $sql .= '      ELSE [M_社員].[店舗CD] ';
        $sql .= '    END AS 現店舗CD ';
        $sql .= '  , [M_社員].[交通費適用区分] ';

        $sql .= '  , IsNull([M_企業修正].[企業CD], [M_店舗].[企業CD]) AS 参照企業CD ';
        $sql .= '  , [M_店舗].[業態CD] ';
        $sql .= '  FROM [M_社員] WITH(NOLOCK) ';
        $sql .= '    LEFT JOIN  [M_店舗] WITH(NOLOCK) ';
        $sql .= '  ON [M_社員].[企業CD] = [M_店舗].[企業CD] ';
        $sql .= '  AND CASE WHEN [M_社員].[新店舗開始日] <= :reCalculateTargetShainInformationDate ';
        $sql .= '      THEN [M_社員].[新店舗CD] ';
        $sql .= '      ELSE [M_社員].[店舗CD] ';
        $sql .= '    END = [M_店舗].[店舗CD] ';
        $sql .= '  LEFT JOIN [M_企業修正] WITH(NOLOCK) ';
        $sql .= '  ON [M_店舗].[FCｵｰﾅｰ企業CD] = [M_企業修正].[企業CD] ';
        return $sql;
    }

    /**
     * [B_勤怠実績再計算対象]登録処理 人件費
     *
     * ※※※現時点では休出のある実績のみ※※※
     *
     * @param string $createDatetime 作成日時
     * @return int 登録数
     * @throws AspitDatabaseException
     */
    public function insertKintaiReCalculatePersonalCost(string $createDatetime)
    {
        /** @noinspection SqlResolve */
        $sql = <<<SQL
INSERT INTO [B_勤怠実績再計算対象]
([企業CD]
,[社員CD]
,[対象月度]
,[入力元区分]
,[再計算対象区分]
,[時間まるめ再計算ﾌﾗｸﾞ])
 SELECT
  [WM_勤怠実績再計算対象社員].[企業CD]
, [WM_勤怠実績再計算対象社員].[社員CD]
, [WM_勤怠実績再計算対象社員].[対象月度]
, [WM_勤怠実績再計算対象社員].[入力元区分]
, [WM_勤怠実績再計算対象社員].[再計算対象区分]
, [WM_勤怠実績再計算対象社員].[時間まるめ再計算ﾌﾗｸﾞ]
 FROM [WM_勤怠実績再計算対象社員] WITH(NOLOCK)
 WHERE [WM_勤怠実績再計算対象社員].[AspitID] = :aspitId
 AND [WM_勤怠実績再計算対象社員].[作成日時] = :updateDatetime
 AND [WM_勤怠実績再計算対象社員].[入力元区分] = 1 --勤怠基本マスタ
 AND [WM_勤怠実績再計算対象社員].[再計算対象区分] = :reCalculateTargetKubun
 AND
  EXISTS (
SELECT * 
FROM [B_勤怠実績F] WITH (NOLOCK) 
  LEFT JOIN M_店舗 WITH (NOLOCK) 
    ON M_店舗.企業CD = B_勤怠実績F.企業CD 
    AND M_店舗.店舗CD = B_勤怠実績F.店舗CD 
  LEFT JOIN M_企業修正 WITH (NOLOCK) 
    ON M_企業修正.企業CD = ISNULL(M_店舗.FCｵｰﾅｰ企業CD, 0) 
    AND M_企業修正.FC店舗設定 = 1 
  INNER JOIN (SELECT * 
    FROM M_勤怠基本勤務区分設定_企業固定 WITH (NOLOCK) 
    WHERE M_勤怠基本勤務区分設定_企業固定.分類 <> 0
    UNION 
    SELECT [M_勤怠基本].[企業CD] AS 企業CD
  , [M_勤怠基本勤務区分設定].[区分]
  , [M_勤怠基本勤務区分設定].[名称]
  , [M_勤怠基本勤務区分設定].[種別]
  , [M_勤怠基本勤務区分設定].[分類]
  , [M_勤怠基本勤務区分設定].[略称]
  , [M_勤怠基本勤務区分設定].[掛率]
  , [M_勤怠基本勤務区分設定].[表示順]
  , [M_勤怠基本勤務区分設定].[ﾕｰｻﾞID]
  , [M_勤怠基本勤務区分設定].[更新日付]
    FROM M_勤怠基本 WITH (NOLOCK)
  LEFT JOIN M_勤怠基本勤務区分設定 WITH (NOLOCK)
    ON M_勤怠基本勤務区分設定.企業CD = 0
 WHERE M_勤怠基本.勤怠使用区分 = 1
    UNION
    SELECT * 
    FROM M_勤怠基本勤務区分設定 WITH (NOLOCK) 
    WHERE M_勤怠基本勤務区分設定.企業CD <> 0 
      AND M_勤怠基本勤務区分設定.区分 > 6
  ) AS TMP_勤務区分 
    ON TMP_勤務区分.企業CD = ISNULL(M_企業修正.企業CD, B_勤怠実績F.企業CD) 
    AND TMP_勤務区分.区分 = B_勤怠実績F.勤務区分
WHERE [B_勤怠実績F].[企業CD]  =[WM_勤怠実績再計算対象社員].[企業CD]
   AND [B_勤怠実績F].[社員CD] = [WM_勤怠実績再計算対象社員].[社員CD]
   AND [B_勤怠実績F].[年月日] BETWEEN [WM_勤怠実績再計算対象社員].[対象月度開始日] AND [WM_勤怠実績再計算対象社員].[対象月度終了日]
   AND [B_勤怠実績F].[実労働時間] > 0
   AND TMP_勤務区分.分類 IN (2, 3)
  )
 AND
  NOT EXISTS (
    SELECT *
    FROM [B_勤怠実績再計算対象] WITH(NOLOCK)
    WHERE [B_勤怠実績再計算対象].[企業CD]  =[WM_勤怠実績再計算対象社員].[企業CD] 
    AND [B_勤怠実績再計算対象].[社員CD] = [WM_勤怠実績再計算対象社員].[社員CD] 
    AND [B_勤怠実績再計算対象].[対象月度] = [WM_勤怠実績再計算対象社員].[対象月度] 
    AND [B_勤怠実績再計算対象].[入力元区分] = [WM_勤怠実績再計算対象社員].[入力元区分] 
    AND [B_勤怠実績再計算対象].[再計算対象区分] = [WM_勤怠実績再計算対象社員].[再計算対象区分] 
  )
SQL;
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('updateDatetime', $createDatetime);
        $stmt->bindStrValue('aspitId', $this->getAspitSession()->aspitId());
        $stmt->bindDecValue('reCalculateTargetKubun', self::RE_CALCULATE_KUBUN_PERSONAL_COST);

        //SQL実行
        return $stmt->executeSql();
    }

#endregion

}
