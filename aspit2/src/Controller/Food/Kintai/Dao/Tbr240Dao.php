<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Kintai\Dao;

//インポート
use App\Common\Dao\AspitStatement;
use App\Common\Dao\Food\Kintai\KintaiDao;
use App\Common\Enum\Food\Kintai\DakokuKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Exception\AspitRecordLimitOverException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;

/**
 * 「勤務中従業員照会」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 18.11.21 No.17_088 勤怠大改修PJ_2次 新規作成 by 益田
 * @version  Rev 19.10.16 20191016 勤務中従業員照会不具合修正 by 力久
 * @version  Rev 20.8.20  【保守対応】タイムアウト対応（help-5883） by tamura
 * @version  Rev 22.11.10 V2A9-405 レスポンス向上対応 第1フェーズ保守対応 by 白水
 * @version  Rev 23.10.16 V2A9-450 レスポンス向上対応 第2フェーズ タイムアウト対応 by 山下
 * @version  Rev 24.9.26【保守対応】勤務中従業員照会にて同じ従業員が2行表示される原因が知りたい(help-12402) by 高柳
 * @version  Rev 25.3.5   V2A9-1094 勤怠打刻の反映処理改修の件（s-1357） by 吉村
 */
class Tbr240Dao extends KintaiDao
{
    /* 従業員一覧絞込用「その他」ボタンキー */
    const WORKING_LIST_STATUS_NORMAL = "0";   // [WB_出勤者一覧2018]打刻区分：通常
    const WORKING_LIST_STATUS_SHIFT  = "1";   // [WB_出勤者一覧2018]打刻区分：出勤予定
    const WORKING_LIST_STATUS_REST   = "2";   // [WB_出勤者一覧2018]打刻区分：休憩中
    const WORKING_LIST_STATUS_GRAY   = "3";   // [WB_出勤者一覧2018]打刻区分：退勤orエラー

    /* 検索閾値 */
    const MAX_SEARCH_EMPLOYEE_COUNT = 500;   // 同時に検索できる従業員数（店舗所属の人数）

    /**
     * コンストラクタ。
     *
     * @param AspitItem $info Aspit基盤情報。
     */
    public function __construct(AspitItem $info)
    {
        parent::__construct($info);
    }

# region 勤務中従業員一覧

    /**
     * 勤務中従業員ワーク作成
     * @param array $criteria         検索条件
     *                                [
     *                                'kigyoCode'         => 企業CD
     *                                'tenpoCode'         => 店舗CD（0は全店舗）,
     *                                'employeeKubun'     => 従業員区分,
     *                                'employeeCode'      => 表示用社員CD,
     *                                'bushoDisplayKubun' => 部署名表示区分,
     *                                'orderKubun'        => 表示順,
     *                                'today'             => 対象日,
     *                                ]
     * @param array $kintaiMasterList TMP_店舗別勤怠基本リスト
     * @throws AspitDatabaseException
     * @throws AspitRecordLimitOverException
     */
    public function insertWorkWorkingList(array $criteria, array $kintaiMasterList)
    {
        // TODO 申請データ加味（申請機能追加時）

        // その店舗に属する従業員数の閾値により検索可否を判断
        $employeeCount = $this->selectEmployeeCount($criteria);
        if ($employeeCount > self::MAX_SEARCH_EMPLOYEE_COUNT) {
            throw new AspitRecordLimitOverException(self::MAX_SEARCH_EMPLOYEE_COUNT);
        }

        // システム日付
        $serverDate = $criteria['createDateTime'];

        //当日日付を保持
        $today = $criteria["today"];

        // Workのデータ削除
        $this->deleteWorkingListWorkData($criteria["tenpoCodeList"], $serverDate);

        foreach ($criteria["tenpoCodeList"] as $tenpoCode) {
            // 対象日を当日でリセット（※本来$criteria["today"]を上書き自体良くないが、保守修正なのでやむなく）
            $criteria["today"] = $today;
            // 日付判断
            $nowHourMin = date_create('now')->format('H:i');
            $kintaiMasterData = $kintaiMasterList[$tenpoCode];
            if ($kintaiMasterData->getByColName("日付切替時刻") > $nowHourMin) {
                // 日付切替時刻までを当日として扱い、かつ現在時刻が日付切り替え時刻前：当日を検索
                // -> 日付の変更なし

                // 日付切替時刻までを前日として扱い、かつ現在時刻が日付切り替え時刻前：前日を検索
                if ($kintaiMasterData->getByColName("日付切替区分") === "0") {
                    $criteria["today"] = date_create($criteria["today"])->modify("-1 day")->format('Y/m/d');
                }

            } else {
                // 日付切替時刻までを前日として扱い、かつ現在時刻が日付切り替え時刻後：当日を検索
                // -> 日付の変更なし

                // 日付切替時刻までを当日として扱い、かつ現在時刻が日付切り替え時刻後：翌日を検索
                if ($kintaiMasterData->getByColName("日付切替区分") !== "0") {
                    $criteria["today"] = date_create($criteria["today"])->modify("+1 day")->format('Y/m/d');
                }
            }

            // 対象日の前日日付
            $beforeDate = date_create($criteria['today'] . ' -1 days')->format(DateTimeUtility::DATE);

            // Work登録用初期データ取得
            $tmpWorkingListWorkDataList = $this->selectWorkingListWorkDataList($criteria, $tenpoCode, $beforeDate);
            if (count($tmpWorkingListWorkDataList) > 0) {
                // 対象データ整形
                $workingListWorkDataList = $this->formatWorkingListWorkDataList($tmpWorkingListWorkDataList, $tenpoCode, $serverDate);

                // 既にワークに登録済みのデータは除外する（複数店舗をまとめて表示するケースを考慮）
                $workingListWorkDataList = $this->retouchWorkingListWorkDataList($workingListWorkDataList, $serverDate);

                // 対象データをWorkへ
                if (count($workingListWorkDataList) > 0) {
                    $this->insertWorkingListWorkData($workingListWorkDataList, $serverDate);
                }
            }

            // 打刻なし出勤データをWorkへ
            $this->selectInsertNotDakokuDataList($criteria, $tenpoCode, $serverDate);

            // 勤怠入力・応援入力で修正されたデータを更新
            $this->updateDakokuRetouchData($criteria, $serverDate);

            // 出勤予定者のデータをWorkへ
            $this->selectInsertShiftKintaiDataList($criteria, $tenpoCode, $serverDate);
            $this->selectInsertShiftOuenDataList($criteria, $tenpoCode, $serverDate);
        }

        // ワークデータ調整
        $this->updateWorkDataRetouch($serverDate);

    }

    /**
     * 対象店舗所属の従業員数を取得
     *
     * @param array $criteria         検索条件
     *                                [
     *                                'kigyoCode'         => 企業CD
     *                                'tenpoCodeList'     => 対象の店舗CDリスト
     *                                'employeeKubun'     => 従業員区分,
     *                                'employeeCode'      => 表示用社員CD,
     *                                ]
     * @return int
     * @throws AspitDatabaseException
     */
    private function selectEmployeeCount(array $criteria): int
    {
        $sql = <<<sql
SELECT
    count(M_社員.社員CD) AS employeeCount
FROM M_社員 WITH(NOLOCK)
INNER JOIN TMP_店舗別勤怠基本 WITH(NOLOCK)
ON
    M_社員.企業CD = TMP_店舗別勤怠基本.企業CD
AND CASE WHEN M_社員.新店舗開始日 > :serverDate_01 THEN M_社員.店舗CD ELSE M_社員.新店舗CD END = TMP_店舗別勤怠基本.店舗CD
WHERE
    M_社員.企業CD = :kigyoCode
AND CASE WHEN M_社員.新店舗開始日 > :serverDate_02 THEN M_社員.店舗CD ELSE M_社員.新店舗CD END IN (:TENPO_CODE)
AND DATEADD(DAY , -1 * TMP_店舗別勤怠基本.入社前猶予期間 ,CONVERT(DATETIME ,M_社員.入社年月日 ,120)) <= CONVERT(DATETIME, :serverDate_03 ,120)
AND (
        CASE WHEN (ISNULL(M_社員.退社年月日, '') = '' OR M_社員.退社年月日 = '9999/99/99') THEN CONVERT(DATETIME, :serverDate_04 ,120)
        ELSE DATEADD(DAY ,TMP_店舗別勤怠基本.退社後猶予期間 ,CONVERT(DATETIME ,M_社員.退社年月日 ,120))
        END >= CONVERT(DATETIME, :serverDate_05 ,120)
    )
sql;

        // 対象店舗のSQL置換
        $count = 0;
        $replaceSql = "";
        foreach ($criteria["tenpoCodeList"] as $value) {
            if ($count === 0) {
                $replaceSql = ":tenpoCode_{$value} ";
            } else {
                $replaceSql .= ", :tenpoCode_{$value} ";
            }
            $count++;
        }
        $sql = str_replace(":TENPO_CODE", $replaceSql, $sql);

        // 社員区分による絞り込み
        if ($criteria["employeeKubun"] === "0") {
            $sql .= " AND M_社員.社員区分 = 0 ";
        } else if ($criteria["employeeKubun"] === "1") {
            $sql .= " AND M_社員.社員区分 <> 0 ";
        }
        // 社員CDによる絞り込み
        if ($criteria["employeeCode"] !== "") {
            $sql .= " AND M_社員.表示用社員CD = :employeeCode ";
        }

        $serverDate = date_create_immutable('now')->format('Y/m/d');
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $criteria["kigyoCode"]);
        $stmt->bindStrValue('serverDate_01', $serverDate);
        $stmt->bindStrValue('serverDate_02', $serverDate);
        $stmt->bindStrValue('serverDate_03', $serverDate);
        $stmt->bindStrValue('serverDate_04', $serverDate);
        $stmt->bindStrValue('serverDate_05', $serverDate);
        foreach ($criteria["tenpoCodeList"] as $value) {
            $stmt->bindStrValue("tenpoCode_{$value}", $value);
        }
        if ($criteria["employeeCode"] !== "") {
            $stmt->bindStrValue('employeeCode', $criteria["employeeCode"]);
        }

        try {
            //SQL実行
            $ret = $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            $ret = 0;
        }

        return (int)$ret;
    }

    /**
     * ワーク登録用勤務中従業員データ配列取得処理
     *
     * @param array  $criteria       検索条件
     *                               [
     *                               'kigyoCode'         => 企業CD
     *                               'tenpoCode'         => 店舗CD（0は全店舗）,
     *                               'employeeKubun'     => 従業員区分,
     *                               'employeeCode'      => 表示用社員CD,
     *                               'bushoDisplayKubun' => 部署名表示区分,
     *                               'orderKubun'        => 表示順,
     *                               'today'             => 対象日,
     *                               ]
     * @param string $tenpoCode      店舗CD
     * @param string $yesterday      昨日日付
     * @return array 勤務中従業員データ配列
     * @throws AspitDatabaseException
     */
    private function selectWorkingListWorkDataList(array $criteria, string $tenpoCode, string $yesterday): array
    {
        $sql = <<<sql
 SELECT
      B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.社員CD
     ,CONVERT(VARCHAR, LEFT(B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.打刻日時, 11) + B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.まるめ時刻) AS まるめ日時
     ,B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.打刻区分
     ,B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.入力店舗CD
     ,M_店舗.店舗名称
     ,B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.まるめ時刻
     ,B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.カウント数
     ,B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.処理ステータス
     ,TMP_社員.氏名
     ,CASE WHEN
         CASE WHEN TMP_社員.新店舗開始日 > :targetDate_01 THEN TMP_社員.店舗CD ELSE TMP_社員.新店舗CD END =  :tenpoCode_01
              THEN 0
              ELSE 1
         END AS 応援区分
     ,B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.年月日
     ,TMP_社員.社員区分
     ,B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.入力部署CD AS 部署CD
     ,ISNULL(M_部署.部署名称, '部署不明') AS 部署名称
     ,TMP_社員.ｶﾅ氏名
     ,B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.打刻日時
     ,TMP_社員.表示用社員CD
     ,CASE WHEN TMP_社員.社員区分 = 0 THEN TMP_店舗別勤怠基本.締日 ELSE TMP_店舗別勤怠基本.締日PA END AS 締日
     ,CASE WHEN TMP_社員.社員区分 = 0 THEN TMP_店舗別勤怠基本.月度ﾌﾗｸﾞ ELSE TMP_店舗別勤怠基本.月度ﾌﾗｸﾞPA END AS 月度ﾌﾗｸﾞ
     ,TMP_社員.企業CD AS 所属企業CD
     ,TMP_社員.所属店舗CD
     ,TMP_社員.所属部署CD
 FROM B_ﾀｲﾑﾚｺｰﾀﾞｰF2018
 INNER JOIN
     (
         SELECT
              M_社員.企業CD
             ,M_社員.社員CD
             ,M_社員.表示用社員CD
             ,M_社員.氏名
             ,M_社員.ｶﾅ氏名
             ,M_社員.社員区分
             ,M_社員.新店舗開始日
             ,M_社員.店舗CD
             ,M_社員.新店舗CD
             ,M_社員.部署CD
             ,M_社員.新部署CD
             ,CASE WHEN M_社員.新店舗開始日 > :targetDate_02 THEN M_社員.店舗CD ELSE M_社員.新店舗CD END AS 所属店舗CD
             ,CASE WHEN M_社員.新店舗開始日 > :targetDate_03 THEN M_社員.部署CD ELSE M_社員.新部署CD END AS 所属部署CD
         FROM [M_社員] AS M_社員 WITH(NOLOCK)
         WHERE
             M_社員.企業CD =  :kigyoCode_01
     ) TMP_社員
 ON
     B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.企業CD = TMP_社員.企業CD
 AND B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.社員CD = TMP_社員.社員CD
 INNER JOIN [M_店舗] AS M_店舗 WITH(NOLOCK)
 ON
     TMP_社員.企業CD = M_店舗.企業CD
 AND B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.入力店舗CD = M_店舗.店舗CD
 LEFT JOIN [M_部署] AS M_部署 WITH(NOLOCK)
 ON
     TMP_社員.企業CD = M_部署.企業CD
 AND B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.入力部署CD = M_部署.部署CD
 INNER JOIN [TMP_店舗別勤怠基本] AS TMP_店舗別勤怠基本 WITH(NOLOCK)
 ON
     TMP_社員.企業CD = TMP_店舗別勤怠基本.企業CD
 AND B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.入力店舗CD = TMP_店舗別勤怠基本.店舗CD
 INNER JOIN
     (
         SELECT
             DISTINCT B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.企業CD,B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.社員CD
         FROM B_ﾀｲﾑﾚｺｰﾀﾞｰF2018
         LEFT HASH JOIN B_勤怠実績F AS TMP_KF
         ON
             B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.企業CD = TMP_KF.企業CD
         AND B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.社員CD = TMP_KF.社員CD
         AND B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.年月日 = TMP_KF.年月日
         LEFT JOIN [VM_勤怠基本勤務区分設定2018] AS TMP_KK
         ON
             B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.企業CD = TMP_KK.企業CD
         AND B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.入力店舗CD = TMP_KK.店舗CD
         AND TMP_KF.勤務区分 = TMP_KK.区分
         WHERE
             B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.年月日 >= :yesterday_01
         AND B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.企業CD = :kigyoCode_02
         AND (B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.打刻区分 <= 7 OR B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.打刻区分 = 11)
         AND B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.入力店舗CD = :tenpoCode_02
         AND TMP_KK.種別 = 0
     ) WK_入力店舗
 ON
     B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.企業CD = WK_入力店舗.企業CD
 AND B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.社員CD = WK_入力店舗.社員CD
 LEFT JOIN
     (
         SELECT
              DISTINCT 出勤打刻.企業CD
             ,出勤打刻.社員CD
             ,出勤打刻.打刻区分
             ,出勤打刻.入力店舗CD
         FROM
             (
                 SELECT
                      企業CD
                     ,社員CD
                     ,打刻区分
                     ,入力店舗CD
                 FROM B_ﾀｲﾑﾚｺｰﾀﾞｰF2018
                 WHERE
                     B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.年月日 = :yesterday_02
                 AND B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.打刻区分 NOT IN(2, 8, 9, 10)
                 AND NOT EXISTS(
                         SELECT
                             'X'
                         FROM B_ﾀｲﾑﾚｺｰﾀﾞｰF2018 AS TMP_TR
                         WHERE
                             B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.企業CD = TMP_TR.企業CD
                         AND B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.社員CD = TMP_TR.社員CD
                         AND TMP_TR.年月日 = :targetDate_04
                     )
             ) AS 出勤打刻
         LEFT JOIN
             (
                 SELECT
                      B_勤怠実績F.企業CD
                     ,B_勤怠実績F.社員CD
                 FROM B_勤怠実績F
                 WHERE
                     B_勤怠実績F.年月日 >= :yesterday_03
                 AND ISNULL(B_勤怠実績F.退勤時間,'') <> ''
             ) AS 退勤打刻
         ON
             出勤打刻.企業CD = 退勤打刻.企業CD
         AND 出勤打刻.社員CD = 退勤打刻.社員CD
         --MEMO:年月日要らない？
         WHERE 退勤打刻.企業CD IS NULL
     ) AS WK_出勤中   ON
     B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.企業CD = WK_出勤中.企業CD
 AND B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.社員CD = WK_出勤中.社員CD
 AND B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.打刻区分 = WK_出勤中.打刻区分
 AND B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.入力店舗CD = WK_出勤中.入力店舗CD
 WHERE
     (
             B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.年月日 >= :targetDate_05
         OR (B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.年月日 = :yesterday_04 AND WK_出勤中.企業CD IS NOT NULL)
     )
 AND B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.企業CD = :kigyoCode_03
 AND (B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.打刻区分 <= 7 OR B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.打刻区分 = 11)
 AND NOT EXISTS
 (SELECT * FROM [B_ﾀｲﾑﾚｺｰﾀﾞｰF2018] AS 同時打刻 WITH(NOLOCK)
  WHERE 同時打刻.[企業CD] = B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.[企業CD]
  AND 同時打刻.[社員CD] = B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.[社員CD]
  AND 同時打刻.[年月日] = B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.[年月日]
  AND 同時打刻.[打刻日時] = B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.[打刻日時]
  AND 同時打刻.[打刻区分] = B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.[打刻区分]
  AND 同時打刻.[受信日時] < B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.[受信日時]
 )
 ORDER BY
     CASE WHEN
          TMP_社員.所属店舗CD = :tenpoCode_03 THEN 0
          ELSE 1 END
   , CASE WHEN
          TMP_社員.所属店舗CD = :tenpoCode_04 THEN TMP_社員.社員区分
          ELSE 1 END
   , CASE WHEN
          TMP_社員.所属店舗CD= :tenpoCode_05 THEN  TMP_社員.所属部署CD
          ELSE 1 END
   , CASE WHEN
          TMP_社員.所属店舗CD = :tenpoCode_06 THEN TMP_社員.表示用社員CD
          ELSE 1 END
   , CASE WHEN
          TMP_社員.所属店舗CD = :tenpoCode_07 THEN '0'
          ELSE TMP_社員.ｶﾅ氏名 END
   , TMP_社員.表示用社員CD
   , B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.打刻日時
sql;
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode_01', $criteria["kigyoCode"]);
        $stmt->bindStrValue('kigyoCode_02', $criteria["kigyoCode"]);
        $stmt->bindStrValue('kigyoCode_03', $criteria["kigyoCode"]);
        $stmt->bindStrValue('yesterday_01', $yesterday);
        $stmt->bindStrValue('yesterday_02', $yesterday);
        $stmt->bindStrValue('yesterday_03', $yesterday);
        $stmt->bindStrValue('yesterday_04', $yesterday);
        for ($i = 1; $i <= 7; $i++) {
            $stmt->bindStrValue('tenpoCode_' . str_pad((string)$i, 2, "0", STR_PAD_LEFT), $tenpoCode);
        }
        for ($i = 1; $i <= 5; $i++) {
            $stmt->bindStrValue('targetDate_' . str_pad((string)$i, 2, "0", STR_PAD_LEFT), $criteria["today"]);
        }

        return $stmt->selectArrayData();

    }

    /**
     * ワーク登録用勤務中従業員データ配列整形
     *
     * 同店舗・同従業員単位で打刻情報を集約し、時系列で打刻情報をチェックしていくことで、
     * 現在の対象店舗内での従業員単位の勤務状況を取得する
     *
     * @param array  $workingListWorkDataList ワーク登録用勤務中従業員データ配列
     * @param string $tenpoCode               店舗CD
     * @param string $systemTime              システム日付(yyyy/mm/dd hh:mm:ss)
     * @return array 整形後の勤務中従業員データ配列
     */
    private function formatWorkingListWorkDataList(array $workingListWorkDataList, string $tenpoCode, string $systemTime): array
    {
        // 結果用配列
        $resultDataList = [];
        $resultData = [];
        $errorDataList = [];
        $isBreak = false;
        $needLastInsert = true;

        // 処理用一時リスト作成
        $tmpShainSortList = [];
        foreach ($workingListWorkDataList as $workingData) {
            $tmpShainSortList[$workingData["社員CD"]][] = $workingData;
        }

        // 社員単位でのループ
        foreach ($tmpShainSortList as $workingDataList) {
            // カウンタ
            $tmpCount = 0;

            // ステータスの初期値
            $tmpTenpoLabel = $workingDataList[0]["店舗名称"];
            $tmpBushoLabel = $workingDataList[0]["部署名称"];
            $tmpStatusLabel = "勤務中";
            $tmpStatusKubun = 0;
            $tmpOrder = 0;

            // 前回打刻情報
            $beforeTenpoCode = "0";
            $beforeDakokuKubun = 0;
            $beforeNengappi = "";

            // 結果データ保持用一時変数の初期化
            $tmpDakokuInTime = "";
            $tmpDakokuOutTime = "";
            $tmpInTime = "";
            $tmpOutTime = "";
            $tmpRestEndTime = "";
            $tmpRestStartCount = 0;
            $tmpRestEndCount = 0;

            // 同社員で打刻情報を判定して、最終的に表示する内容を設定する
            foreach ($workingDataList as $workingData) {
                if ($tmpCount > 0 && $isBreak === false && $beforeTenpoCode !== $workingData["入力店舗CD"] && $beforeDakokuKubun !== DakokuKubun::STORE_OUT) {
                    // 前データの打刻区分が退店以外かつ店舗CDが違う
                    // 同社員での表示内容を結果リストへ格納
                    $resultData["statusLabel"] = "他店勤務中";
                    $resultData["statusKubun"] = 2;
                    $resultData["order"] = 3;
                    $resultDataList[] = $resultData;
                }

                $needLastInsert = true;
                $isBreak = false;

                // 対象店舗と入力店舗が異なる場合は他店勤務
                if ($workingData['入力店舗CD'] !== $tenpoCode) {
                    // 部署移動・カウントの打刻は除外
                    if ($workingData["打刻区分"] !== DakokuKubun::COUNT1 &&
                        $workingData["打刻区分"] !== DakokuKubun::COUNT2 &&
                        $workingData["打刻区分"] !== DakokuKubun::COUNT3 &&
                        $workingData["打刻区分"] !== DakokuKubun::BUSHO
                    ) {
                        $tmpTenpoLabel = $workingData["店舗名称"];
                        $tmpBushoLabel = $workingData["部署名称"];
                        $tmpStatusLabel = "他店勤務中";
                        $tmpStatusKubun = 2;
                        $tmpOrder = 3;

                    }
                }
                // 部署が異なる場合のラベル設定
                if ($workingData['部署CD'] !== $workingData['所属部署CD']) {
                    $tmpBushoLabel = $workingData["部署名称"];
                }

                switch ($workingData["打刻区分"]) {
                    case DakokuKubun::IN:
                    case DakokuKubun::STORE_IN:
                        $tmpInTime = $workingData["まるめ日時"];
                        $tmpDakokuInTime = $workingData["打刻日時"];
                        if ($workingData["打刻区分"] === DakokuKubun::STORE_IN) {
                            $tmpRestEndCount += 1;
                            if ($tmpOutTime < $workingData["まるめ日時"]) {
                                $tmpOutTime = "";
                                $tmpDakokuOutTime = "";
                            }
                            $tmpTenpoLabel = $workingData["店舗名称"];
                            $tmpBushoLabel = $workingData["部署名称"];
                        }
                        $tmpStatusLabel = "勤務中";
                        $tmpStatusKubun = 0;
                        $tmpOrder = 0;
                        break;

                    case DakokuKubun::STORE_OUT:
                        $tmpOutTime = $workingData["まるめ日時"];
                        $tmpDakokuOutTime = $workingData["打刻日時"];
                        $tmpStatusLabel = "他店勤務中";
                        $tmpStatusKubun = 2;
                        $tmpOrder = 3;
                        // 退店・退勤時間が存在→退店・退勤時間と比較する
                        if ($tmpRestEndTime > $tmpOutTime) {
                            // 休憩中
                            $tmpStatusLabel = "休憩中";
                            $tmpStatusKubun = 1;
                            $tmpOrder = 1;
                        }
                        $tmpRestStartCount += 1;

                        // 出店打刻時はブレイク
                        $isBreak = true;

                        break;

                    case DakokuKubun::OUT:
                        $tmpOutTime = $workingData["まるめ日時"];
                        $tmpDakokuOutTime = $workingData["打刻日時"];
                        $tmpStatusLabel = "退勤";
                        $tmpStatusKubun = 2;
                        $tmpOrder = 4;
                        // 退店・退勤時間が存在→退店・退勤時間と比較する
                        if ($tmpRestEndTime > $tmpOutTime) {
                            // 休憩中
                            $tmpStatusLabel = "休憩中";
                            $tmpStatusKubun = 1;
                            $tmpOrder = 1;
                        }
                        break;

                    case DakokuKubun::REST_START:
                        $tmpStatusLabel = "休憩中";
                        $tmpStatusKubun = 1;
                        $tmpRestStartCount += 1;
                        $tmpOrder = 1;
                        break;

                    case DakokuKubun::REST_END:
                        $tmpStatusLabel = "勤務中";
                        $tmpStatusKubun = 0;
                        $tmpRestEndCount += 1;
                        $tmpOrder = 0;
                        break;

                    case DakokuKubun::REST_MINUTE:
                        $tmpRestEndTime = date_create($workingData["まるめ日時"])->modify("+" . $workingData["カウント数"] . " minute")->format('Y/m/d H:i:s');
                        // システム時間と比較する
                        if ($tmpRestEndTime > $systemTime) {
                            $tmpStatusLabel = "休憩中";
                            $tmpStatusKubun = 1;
                            $tmpOrder = 1;
                        } else {
                            $tmpStatusLabel = "勤務中";
                            $tmpStatusKubun = 0;
                            $tmpOrder = 0;
                        }
                        $tmpRestStartCount += 1;
                        $tmpRestEndCount += 1;
                        break;
                    case DakokuKubun::BUSHO:
                        if ($beforeDakokuKubun === DakokuKubun::STORE_OUT) {
                            $needLastInsert = false;
                        }
                }

                // 休憩回数のセット
                $tmpRestCountMax = (string)$tmpRestStartCount;
                if ($tmpRestStartCount < $tmpRestEndCount) {
                    $tmpRestCountMax = (string)$tmpRestEndCount;
                }
                if ($beforeNengappi !== $workingData["年月日"]) {
                    $beforeDakokuKubun = "";
                }
                // エラー判定
                if (!$this->validateWorkingListErrorByOrder($beforeTenpoCode, $workingData["入力店舗CD"], $beforeDakokuKubun, $workingData["打刻区分"], $tmpRestCountMax)) {
                    $this->logger->error('TimeRecorderDao->validateWorkingListErrorByOrder：従業員【' . $workingData["社員CD"] . '】：前回打刻区分「' . $beforeDakokuKubun . '」->今回打刻区分「' . $workingData["打刻区分"] . '」（休憩回数：' . $tmpRestCountMax . '）');
                    $errorDataList[] = $workingData['社員CD'];
                }
                $resultData = [
                    "employeeCode"        => $workingData["社員CD"],
                    "displayEmployeeCode" => $workingData["表示用社員CD"],
                    "employeeName"        => $workingData["氏名"],
                    "employeeKana"        => $workingData["ｶﾅ氏名"],
                    "employeeKubun"       => $workingData["社員区分"],
                    "tenpoCode"           => $workingData["入力店舗CD"],
                    "bushoCode"           => $workingData["部署CD"],
                    "tenpoName"           => $tmpTenpoLabel,
                    "bushoName"           => $tmpBushoLabel,
                    "ouenKubun"           => $workingData["応援区分"],
                    "nengappi"            => $workingData["年月日"],
                    "dakokuTime"          => $workingData["打刻日時"],
                    "inTime"              => $this->dateTimeStrToTimeStr($tmpInTime),
                    "outTime"             => $this->dateTimeStrToTimeStr($tmpOutTime),
                    "dakokuInTime"        => $this->dateTimeStrToTimeStr($tmpDakokuInTime),
                    "dakokuOutTime"       => $this->dateTimeStrToTimeStr($tmpDakokuOutTime),
                    "statusLabel"         => $tmpStatusLabel,
                    "statusKubun"         => $tmpStatusKubun,
                    "errorFlg"            => 0,
                    "order"               => $tmpOrder,
                    "shimeDay"            => $workingData["締日"],
                    "monthFlg"            => $workingData["月度ﾌﾗｸﾞ"],
                    "belongKigyoCode"     => $workingData["所属企業CD"],
                    "belongTenpoCode"     => $workingData["所属店舗CD"],
                ];

                if ($isBreak === true) {
                    // 出店打刻時はブレイク
                    // 同社員での表示内容を結果リストへ格納
                    $resultDataList[] = $resultData;
                    $needLastInsert = false;
                }

                // 前回打刻情報の上書き
                if ($workingData["打刻区分"] !== DakokuKubun::BUSHO && $workingData["打刻区分"] !== DakokuKubun::COUNT1 && $workingData["打刻区分"] !== DakokuKubun::COUNT2 && $workingData["打刻区分"] !== DakokuKubun::COUNT3) {
                    $beforeTenpoCode = $workingData["入力店舗CD"];
                    $beforeDakokuKubun = $workingData["打刻区分"];
                    $beforeNengappi = $workingData["年月日"];
                }

                $tmpCount++;
            }

            // 最後にブレイクせずに終わったデータをリストへ
            if ($needLastInsert === true) {
                // 同社員での表示内容を結果リストへ格納
                $resultDataList[] = $resultData;
            }
        }

        // エラー判定
        foreach ($resultDataList as $key => $resultData) {
            if (in_array($resultData["employeeCode"], $errorDataList)) {
                $resultDataList[$key]["errorFlg"] = 1;
                $resultDataList[$key]["statusKubun"] = 2;
            }
        }

        return $resultDataList;

    }

    /**
     * ﾀｲﾑﾚｺｰﾀﾞｰ情報が正しい順番かどうかチェック
     *
     * @param string $beforeTenpoCode   前回の店舗CD
     * @param string $tenpoCode         今回の店舗CD
     * @param string $beforeDakokuKubun 前回の打刻区分
     * @param string $dakokuKubun       今回の打刻区分
     * @param string $restCount         休憩回数
     * @return bool true:正常、false:エラー
     */
    public function validateWorkingListErrorByOrder(string $beforeTenpoCode, string $tenpoCode, string $beforeDakokuKubun, string $dakokuKubun, string $restCount): bool
    {
        $isValid = false;

        // 前回打刻区分
        switch ($beforeDakokuKubun) {
            case DakokuKubun::IN:
                // 前回が出勤
                if ($beforeTenpoCode !== $tenpoCode) {
                    // A店:出勤⇒B店:○○は全てエラー
                    $isValid = false;
                } else {
                    // A店:出勤⇒A店:○○
                    switch ($dakokuKubun) {
                        case DakokuKubun::IN:
                        case DakokuKubun::STORE_IN:
                        case DakokuKubun::REST_END:
                            // A店:出勤⇒A店:出勤、A店:出勤⇒A店:入店、A店:出勤⇒A店:休憩終了
                            // ->エラー
                            $isValid = false;
                            break;
                        case DakokuKubun::OUT:
                        case DakokuKubun::STORE_OUT:
                        case DakokuKubun::REST_START:
                        case DakokuKubun::REST_MINUTE:
                        case DakokuKubun::BUSHO:
                            // A店:出勤⇒A店:退勤、A店:出勤⇒A店:出店、A店:出勤⇒A店:休憩開始、A店:出勤⇒A店:XX分休憩、A店:出勤⇒A店:部署移動
                            // ->正常
                            $isValid = true;
                            break;
                    }
                }
                break;

            case DakokuKubun::OUT:
                // 前回が退勤（本来は入力不可）
                $isValid = false;
                break;

            case DakokuKubun::STORE_IN:
                // 前回が入店
                if ($beforeTenpoCode !== $tenpoCode) {
                    // A店:入店⇒B店:○○は全てエラー
                    $isValid = false;
                } else {
                    // A店:入店⇒A店:○○
                    switch ($dakokuKubun) {
                        case DakokuKubun::IN:
                        case DakokuKubun::STORE_IN:
                        case DakokuKubun::REST_END:
                            // A店:入店⇒A店:出勤、A店:入店⇒A店:入店、A店:入店⇒A店:休憩終了
                            // ->エラー
                            $isValid = false;
                            break;
                        case DakokuKubun::OUT:
                        case DakokuKubun::STORE_OUT:
                        case DakokuKubun::REST_START:
                        case DakokuKubun::REST_MINUTE:
                        case DakokuKubun::BUSHO:
                            // A店:入店⇒A店:退勤、A店:入店⇒A店:出店、A店:入店⇒A店:休憩開始、A店:入店⇒A店:XX分休憩、A店:入店⇒A店:部署移動
                            // ->正常
                            $isValid = true;
                            break;
                    }
                }
                break;

            case DakokuKubun::STORE_OUT:
                // 前回が出店
                if ($beforeTenpoCode === $tenpoCode) {
                    // A店:出店⇒A店:○○は部署移動を除きエラー
                    if ($dakokuKubun === DakokuKubun::BUSHO) {
                        $isValid = true;
                    } else {
                        $isValid = false;
                    }
                } else {
                    // A店:出店⇒B店:○○
                    switch ($dakokuKubun) {
                        case DakokuKubun::IN:
                        case DakokuKubun::OUT:
                        case DakokuKubun::STORE_OUT:
                        case DakokuKubun::REST_START:
                        case DakokuKubun::REST_END:
                        case DakokuKubun::REST_MINUTE:
                        case DakokuKubun::BUSHO:
                            // A店:出店⇒B店:出勤、A店:出店⇒B店::退勤、
                            // A店:出店⇒B店:出店、A店:出店⇒B店:XX分休憩
                            // A店:出店⇒B店:休憩開始、A店:出店⇒B店:XX分休憩
                            // A店:出店⇒B店:部署移動
                            //->エラー
                            $isValid = false;
                            break;
                        case DakokuKubun::STORE_IN:
                            // A店:出店⇒B店:入店
                            // ->正常
                            $isValid = true;
                            break;
                    }
                }
                break;

            case DakokuKubun::REST_START:
                // 前回が休憩開始
                if ($beforeTenpoCode !== $tenpoCode) {
                    // A店:休憩開始⇒A店:○○は全てエラー
                    $isValid = false;
                } else {
                    // A店:出店⇒A店:○○
                    switch ($dakokuKubun) {
                        case DakokuKubun::IN:
                        case DakokuKubun::OUT:
                        case DakokuKubun::STORE_IN:
                        case DakokuKubun::STORE_OUT:
                        case DakokuKubun::REST_START:
                        case DakokuKubun::REST_MINUTE:
                            // A店:休憩開始⇒A店:出勤、A店:休憩開始⇒A店:退勤、
                            // A店:休憩開始⇒A店:入店、A店:休憩開始⇒A店:出店、
                            // A店:休憩開始⇒A店:休憩開始、A店:休憩開始⇒A店:XX分休憩
                            //->エラー
                            $isValid = false;
                            break;
                        case DakokuKubun::REST_END:
                        case DakokuKubun::BUSHO:
                            // A店:休憩開始⇒A店:休憩終了
                            // A店:休憩開始⇒A店:部署移動
                            // ->正常
                            $isValid = true;
                            break;
                    }
                }
                break;

            case DakokuKubun::REST_END:
            case DakokuKubun::REST_MINUTE:
                // 前回が休憩終了・休憩支援
                if ($beforeTenpoCode !== $tenpoCode) {
                    // A店:休憩開始⇒A店:○○は全てエラー
                    $isValid = false;
                } else {
                    // A店:出店⇒A店:○○
                    switch ($dakokuKubun) {
                        case DakokuKubun::IN:
                        case DakokuKubun::STORE_IN:
                        case DakokuKubun::REST_END:
                            // A店:休憩終了⇒A店:出勤、A店:休憩終了⇒A店:入店、A店:休憩終了⇒A店:休憩終了
                            //->エラー
                            $isValid = false;
                            break;
                        case DakokuKubun::OUT:
                        case DakokuKubun::STORE_OUT:
                        case DakokuKubun::REST_START:
                        case DakokuKubun::REST_MINUTE:
                        case DakokuKubun::BUSHO:
                            // A店:休憩終了⇒A店:退勤、A店:休憩終了⇒A店:出店、
                            // A店:休憩終了⇒A店:休憩開始、A店:休憩終了⇒A店:XX分休憩
                            // A店:休憩終了⇒A店:部署移動
                            // ->正常
                            $isValid = true;
                            break;
                    }
                }
                break;
            case DakokuKubun::BUSHO:
            case DakokuKubun::COUNT1:
            case DakokuKubun::COUNT2:
            case DakokuKubun::COUNT3:
                // 前回が部署移動・ｶｳﾝﾄ（エラーなし）
                $isValid = true;
                break;
            case "":
                // 前回なし（最初の打刻）
                if ($dakokuKubun === DakokuKubun::IN || $dakokuKubun === DakokuKubun::STORE_IN) {
                    // 出勤・入店のみ、正常
                    $isValid = true;
                } else {
                    $isValid = false;
                }
                break;

        }
        if ((int)$restCount > 3) {
            $isValid = false;
        }

        return $isValid;
    }

    /**
     * [WB_出勤者一覧2018]削除
     *
     * @param array  $tenpoCodeList 店舗CDリスト
     * @param string $serverDate    作成日時
     * @throws AspitDatabaseException
     */
    private function deleteWorkingListWorkData(array $tenpoCodeList, string $serverDate)
    {
        $sql = <<<sql
DELETE FROM [dbo].[WB_出勤者一覧2018]
WHERE
    [dbo].[WB_出勤者一覧2018].[AspitID] = :aspitId
AND [dbo].[WB_出勤者一覧2018].[作成日時] <= :serverDate
AND [dbo].[WB_出勤者一覧2018].[入力店舗CD] IN (:tenpoCode)
sql;
        $count = 0;
        $replaceSql = "";
        foreach ($tenpoCodeList as $value) {
            if ($count === 0) {
                $replaceSql = ":tenpoCode_{$value} ";
            } else {
                $replaceSql .= ", :tenpoCode_{$value} ";
            }
            $count++;
        }
        $sql = str_replace(":tenpoCode", $replaceSql, $sql);

        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('serverDate', $serverDate);
        foreach ($tenpoCodeList as $value) {
            $stmt->bindStrValue("tenpoCode_{$value}", $value);
        }

        $stmt->executeSql();
    }

    /**
     * 既に[WB_出勤者一覧2018]に登録のある対象データを除外する
     *
     * @param array  $workingListWorkDataList 勤務中従業員データ配列
     * @param string $serverDate              システム日付
     * @return array
     * @throws AspitDatabaseException
     */
    private function retouchWorkingListWorkDataList(array $workingListWorkDataList, string $serverDate): array
    {
        $sql = <<<SQL
SELECT
     社員CD
    ,入力店舗CD
    ,応援区分
    ,入店時間
    ,退店時間
    ,打刻区分
    ,打刻時間
    ,所属企業CD
    ,所属店舗CD
FROM WB_出勤者一覧2018
WHERE
    AspitID = :aspitId
AND 作成日時 = :createDate
SQL;
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDate', $serverDate);
        $list = $stmt->selectArrayData();

        if (!$list) {
            // 登録がない場合はそのまま返す
            return $workingListWorkDataList;
        }

        $returnList = [];
        foreach ($workingListWorkDataList as $tmpData) {
            foreach ($list as $dbData) {
                // キー項目が一致するものは除外
                if ($dbData["社員CD"] === $tmpData["employeeCode"]
                    && $dbData["入力店舗CD"] === $tmpData["tenpoCode"]
                    && $dbData["打刻区分"] === (string)$tmpData["statusKubun"]
                    && $dbData["打刻時間"] === $tmpData["dakokuTime"]
                    && $dbData["所属企業CD"] === $tmpData["belongKigyoCode"]
                    && $dbData["所属店舗CD"] === $tmpData["belongTenpoCode"]
                ) {
                    continue 2;
                } else {
                    continue;
                }
            }
            $returnList[] = $tmpData;
        }

        return $returnList;
    }

    /**
     * [WB_出勤者一覧2018]登録
     *
     * @param array  $workingListWorkDataList 勤務中従業員データ配列
     * @param string $serverDate              システム日付
     * @throws AspitDatabaseException
     */
    private function insertWorkingListWorkData(array $workingListWorkDataList, string $serverDate)
    {

        //登録データをパラメータが2100個以下になるように分割（1レコードにつきパラメータは25個なので、１ＳＱＬ80レコードなら安全）
        $recordListList = [];
        $recordList = [];
        $count = 0;
        foreach ($workingListWorkDataList as $recordData) {
            $recordList[] = $recordData;
            $count++;
            if ($count === 80) {
                $recordListList[] = $recordList;
                $recordList = [];
                $count = 0;
            }
        }
        if ($count > 0) {
            $recordListList[] = $recordList;
        }

        foreach ($recordListList as $recordList) {

            $sql = <<<SQL
INSERT INTO WB_出勤者一覧2018 (
     社員CD
   , 表示用社員CD
   , 氏名
   , 入力店舗CD
   , 店舗名
   , 応援区分
   , 入店時間
   , 退店時間
   , 打刻入店時間
   , 打刻退店時間
   , ステータス
   , エラー
   , 打刻区分
   , 年月日
   , 社員区分
   , 部署CD
   , 部署名
   , ｶﾅ氏名
   , 打刻時間
   , 表示順
   , 締日
   , 月度ﾌﾗｸﾞ
   , 所属企業CD
   , 所属店舗CD
   , AspitID
   , 作成日時
) VALUES
(:employeeCode , :displayEmployeeCode , :employeeName , :tenpoCode , :tenpoName , :ouenKubun , :inTime , :outTime , :dakokuInTime , :dakokuOutTime , :statusLabel , :errorFlg , :statusKubun , :nengappi , :employeeKubun , :bushoCode , :bushoName , :employeeKana , :dakokuTime , :order , :shimeDay , :monthFlg , :belongKigyoCode , :belongTenpoCode , :aspitId , :createDate)
SQL;
            //SQLのVALUE部は置き換えを行う
            $suffixList = [];
            $sqlValueList = [];
            foreach ($recordList as $index => $workingListWorkData) {
                $suffix = str_pad((string)$index, 8, '0', STR_PAD_LEFT);
                $suffixList[$index] = $suffix;
                $sqlValueList[] = "(:employeeCode_{$suffix} , :displayEmployeeCode_{$suffix} , :employeeName_{$suffix} , :tenpoCode_{$suffix} , :tenpoName_{$suffix} , :ouenKubun_{$suffix} , :inTime_{$suffix} , :outTime_{$suffix} , :dakokuInTime_{$suffix} , :dakokuOutTime_{$suffix} , :statusLabel_{$suffix} , :errorFlg_{$suffix} , :statusKubun_{$suffix} , :nengappi_{$suffix} , :employeeKubun_{$suffix} , :bushoCode_{$suffix} ,  :bushoName_{$suffix} , :employeeKana_{$suffix} , :dakokuTime_{$suffix} , :order_{$suffix} , :shimeDay_{$suffix} , :monthFlg_{$suffix} , :belongKigyoCode_{$suffix} , :belongTenpoCode_{$suffix} , :aspitId_{$suffix} , :createDate_{$suffix})";
            }
            $sql = str_replace('(:employeeCode , :displayEmployeeCode , :employeeName , :tenpoCode , :tenpoName , :ouenKubun , :inTime , :outTime , :dakokuInTime , :dakokuOutTime , :statusLabel , :errorFlg , :statusKubun , :nengappi , :employeeKubun , :bushoCode , :bushoName , :employeeKana , :dakokuTime , :order , :shimeDay , :monthFlg , :belongKigyoCode , :belongTenpoCode , :aspitId , :createDate)', implode(',', $sqlValueList), $sql);


            $stmt = $this->prepare($sql);
            $orderNumber = 1;
            foreach ($recordList as $index => $workingListWorkData) {
                $suffix = $suffixList[$index];
                $stmt->bindStrValue('employeeCode_' . $suffix, $workingListWorkData["employeeCode"]);
                $stmt->bindStrValue('displayEmployeeCode_' . $suffix, $workingListWorkData["displayEmployeeCode"]);
                $stmt->bindStrValue('employeeName_' . $suffix, $workingListWorkData["employeeName"]);
                $stmt->bindStrValue('tenpoCode_' . $suffix, $workingListWorkData["tenpoCode"]);
                $stmt->bindStrValue('tenpoName_' . $suffix, $workingListWorkData["tenpoName"]);
                $stmt->bindStrValue('ouenKubun_' . $suffix, $workingListWorkData["ouenKubun"]);
                $stmt->bindStrValue('inTime_' . $suffix, $workingListWorkData["inTime"]);
                $stmt->bindStrValue('outTime_' . $suffix, $workingListWorkData["outTime"]);
                $stmt->bindStrValue('dakokuInTime_' . $suffix, $workingListWorkData["dakokuInTime"]);
                $stmt->bindStrValue('dakokuOutTime_' . $suffix, $workingListWorkData["dakokuOutTime"]);
                $stmt->bindStrValue('statusLabel_' . $suffix, $workingListWorkData["statusLabel"]);
                $stmt->bindIntValue('errorFlg_' . $suffix, $workingListWorkData["errorFlg"]);
                $stmt->bindIntValue('statusKubun_' . $suffix, $workingListWorkData["statusKubun"]);
                $stmt->bindStrValue('nengappi_' . $suffix, $workingListWorkData["nengappi"]);
                $stmt->bindStrValue('employeeKubun_' . $suffix, $workingListWorkData["employeeKubun"]);
                $stmt->bindStrValue('bushoCode_' . $suffix, $workingListWorkData["bushoCode"]);
                $stmt->bindStrValue('bushoName_' . $suffix, $workingListWorkData["bushoName"]);
                $stmt->bindStrValue('employeeKana_' . $suffix, $workingListWorkData["employeeKana"]);
                $stmt->bindStrValue('dakokuTime_' . $suffix, $workingListWorkData["dakokuTime"]);
                $stmt->bindIntValue('order_' . $suffix, $workingListWorkData["order"]);
                $stmt->bindStrValue('shimeDay_' . $suffix, $workingListWorkData["shimeDay"]);
                $stmt->bindIntValue('monthFlg_' . $suffix, $workingListWorkData["monthFlg"]);
                $stmt->bindStrValue('belongKigyoCode_' . $suffix, $workingListWorkData["belongKigyoCode"]);
                $stmt->bindStrValue('belongTenpoCode_' . $suffix, $workingListWorkData["belongTenpoCode"]);
                $stmt->bindStrValue('aspitId_' . $suffix, $this->getAspitID());
                $stmt->bindStrValue('createDate_' . $suffix, $serverDate);
                $orderNumber++;
            }
            //SQL実行
            $stmt->executeSql();
        }
    }

    /**
     * [WB_出勤者一覧2018]から勤務中従業員データを取得する
     *
     * @param array $criteria        検索条件
     *                               [
     *                               'kigyoCode'         => 企業CD
     *                               'tenpoCode'         => 店舗CD（0は全店舗）,
     *                               'employeeKubun'     => 従業員区分,
     *                               'employeeCode'      => 表示用社員CD,
     *                               'bushoDisplayKubun' => 部署名表示区分,
     *                               'orderKubun'        => 表示順,
     *                               'today'             => 対象日,
     *                               ]
     * @return array 応援データリスト
     * @throws AspitDatabaseException
     */
    public function selectWorkingListDataList(array $criteria): array
    {
        $stmt = $this->createWorkingListStatement($criteria);
        return $stmt->selectArrayData();
    }

    /**
     * [WB_出勤者一覧2018]から勤務中従業員のページングデータを取得する
     *
     * @param array      $criteria   検索条件
     *                               [
     *                               'kigyoCode'         => 企業CD
     *                               'tenpoCode'         => 店舗CD（0は全店舗）,
     *                               'employeeKubun'     => 従業員区分,
     *                               'employeeCode'      => 表示用社員CD,
     *                               'bushoDisplayKubun' => 部署名表示区分,
     *                               'orderKubun'        => 表示順,
     *                               'today'             => 対象日,
     *                               ]
     * @param PagingItem $pagingData 応援データリスト
     * @return PagingItem 応援データリスト
     * @throws AspitDatabaseException
     */
    public function selectWorkingListPagingData(array $criteria, PagingItem $pagingData): PagingItem
    {
        $stmt = $this->createWorkingListStatement($criteria);
        return $stmt->selectPageData($pagingData);
    }

    /**
     * [WB_出勤者一覧2018]から勤務中従業員データを取得するステートメントを作成する
     *
     * @param array $criteria        検索条件
     *                               [
     *                               'kigyoCode'         => 企業CD
     *                               'tenpoCode'         => 店舗CD（0は全店舗）,
     *                               'employeeKubun'     => 従業員区分,
     *                               'employeeCode'      => 表示用社員CD,
     *                               'bushoDisplayKubun' => 部署名表示区分,
     *                               'orderKubun'        => 表示順,
     *                               'today'             => 対象日,
     *                               ]
     * @return AspitStatement
     * @throws AspitDatabaseException
     */
    private function createWorkingListStatement(array $criteria): AspitStatement
    {
        $sql = <<<SQL
SELECT
     WB_出勤者一覧2018.社員CD
   , WB_出勤者一覧2018.表示用社員CD
   , WB_出勤者一覧2018.氏名
   , WB_出勤者一覧2018.応援区分
   , CASE WB_出勤者一覧2018.社員区分 WHEN 0 THEN '社'
                  WHEN 1 THEN 'P'
                  WHEN 2 THEN 'A'
                  ELSE '' END AS 社員区分
   , WB_出勤者一覧2018.ステータス
   , WB_出勤者一覧2018.部署CD
   , WB_出勤者一覧2018.部署名 AS 部署名称
   , WB_出勤者一覧2018.入店時間
   , WB_出勤者一覧2018.退店時間
   , WB_出勤者一覧2018.打刻入店時間
   , WB_出勤者一覧2018.打刻退店時間
   , ISNULL(E_勤怠F.出勤時間, CASE WHEN WB_出勤者一覧2018.応援区分 = 1 THEN ISNULL(E_応援F.応援開始時間,'') ELSE '' END) AS 出勤予定時間
   , ISNULL(E_勤怠F.退勤時間, CASE WHEN WB_出勤者一覧2018.応援区分 = 1 THEN ISNULL(E_応援F.応援終了時間,'') ELSE '' END) AS 退勤予定時間
   , WB_出勤者一覧2018.エラー
   , WB_出勤者一覧2018.打刻区分
   , WB_出勤者一覧2018.年月日
   , WB_出勤者一覧2018.打刻時間
   , WB_出勤者一覧2018.入力店舗CD
   , WB_出勤者一覧2018.店舗名 AS 店舗名称
   , WB_出勤者一覧2018.表示順
   , WB_出勤者一覧2018.所属企業CD
   , WB_出勤者一覧2018.所属店舗CD
   , dbo.fn_GetGetsudo(WB_出勤者一覧2018.年月日, WB_出勤者一覧2018.締日, WB_出勤者一覧2018.月度ﾌﾗｸﾞ) AS 今月度
   , dbo.fn_GetGetsudo(CONVERT(VARCHAR,DATEADD(M,-1,CONVERT(DATE,WB_出勤者一覧2018.年月日,111)),111), WB_出勤者一覧2018.締日, WB_出勤者一覧2018.月度ﾌﾗｸﾞ) AS 前月度
FROM WB_出勤者一覧2018
LEFT JOIN [E_勤怠F] AS E_勤怠F
ON
    WB_出勤者一覧2018.社員CD = E_勤怠F.社員CD
AND WB_出勤者一覧2018.年月日 = E_勤怠F.年月日
AND WB_出勤者一覧2018.入力店舗CD = E_勤怠F.店舗CD
AND E_勤怠F.企業CD = :kigyoCode_1
LEFT JOIN [E_応援F] AS E_応援F
ON
    WB_出勤者一覧2018.社員CD = E_応援F.社員CD
AND WB_出勤者一覧2018.年月日 = E_応援F.年月日
AND WB_出勤者一覧2018.入力店舗CD = E_応援F.店舗CD
AND E_応援F.応援開始時間 <= :serverTime_1
AND CASE WHEN E_応援F.応援開始時間 > E_応援F.応援終了時間
         THEN CAST((SUBSTRING(E_応援F.応援終了時間,1,2) + 24) AS VARCHAR) + SUBSTRING(E_応援F.応援終了時間,3,3)
         ELSE E_応援F.応援終了時間
    END >= :serverTime_2
AND E_応援F.企業CD = :kigyoCode_2
WHERE
    WB_出勤者一覧2018.AspitID = :aspitId
AND WB_出勤者一覧2018.作成日時 = :serverDate
AND WB_出勤者一覧2018.表示用社員CD = :employeeCode
AND WB_出勤者一覧2018.社員区分 = :employeeKubun
AND WB_出勤者一覧2018.入力店舗CD IN (:tenpoCode)
ORDER BY
     WB_出勤者一覧2018.表示順 ASC
    ,WB_出勤者一覧2018.打刻区分
    ,WB_出勤者一覧2018.年月日
    ,WB_出勤者一覧2018.入店時間
    ,WB_出勤者一覧2018.応援区分
    ,CASE WHEN WB_出勤者一覧2018.応援区分 = 0 THEN WB_出勤者一覧2018.社員区分 ELSE 0 END
    ,CASE WHEN WB_出勤者一覧2018.応援区分 = 0 THEN WB_出勤者一覧2018.部署CD ELSE 0 END
    ,CASE WHEN WB_出勤者一覧2018.応援区分 = 0 THEN WB_出勤者一覧2018.表示用社員CD ELSE 0 END
    ,CASE WHEN WB_出勤者一覧2018.応援区分 = 0 THEN '0' ELSE WB_出勤者一覧2018.ｶﾅ氏名 END
SQL;
        if ($criteria["employeeCode"] === "") {
            $sql = str_replace("AND WB_出勤者一覧2018.表示用社員CD = :employeeCode", "", $sql);
        }
        if ($criteria["employeeKubun"] === "2") {
            $sql = str_replace("AND WB_出勤者一覧2018.社員区分 = :employeeKubun", "", $sql);
        } else if ($criteria["employeeKubun"] === "1") {
            $sql = str_replace("AND WB_出勤者一覧2018.社員区分 = :employeeKubun", "AND WB_出勤者一覧2018.社員区分 <> :employeeKubun", $sql);
        }
        if ($criteria["orderKubun"] === "1") {
            $sql = str_replace("WB_出勤者一覧2018.表示順 ASC", "WB_出勤者一覧2018.入力店舗CD, WB_出勤者一覧2018.表示順 ASC, WB_出勤者一覧2018.表示用社員CD", $sql);
        } else if ($criteria["orderKubun"] === "2") {
            $sql = str_replace("WB_出勤者一覧2018.表示順 ASC", "WB_出勤者一覧2018.表示順 ASC, WB_出勤者一覧2018.表示用社員CD", $sql);
        } else if ($criteria["orderKubun"] === "3") {
            $sql = str_replace("WB_出勤者一覧2018.表示順 ASC", "WB_出勤者一覧2018.表示用社員CD, WB_出勤者一覧2018.表示順 ASC", $sql);
        }
        $replaceSql = "";
        $count = 0;
        foreach ($criteria["tenpoCodeList"] as $tenpoCode) {
            if ($count > 0) {
                $replaceSql .= ", :tenpoCode" . (string)$tenpoCode;
            } else {
                $replaceSql = " :tenpoCode" . (string)$tenpoCode;
            }
            $count++;
        }
        if (count($criteria["tenpoCodeList"]) > 0) {
            $sql = str_replace(":tenpoCode", $replaceSql, $sql);
        }

        $stmt = $this->prepare($sql);

        $stmt->bindIntValue('kigyoCode_1', $criteria["kigyoCode"]);
        $stmt->bindIntValue('kigyoCode_2', $criteria["kigyoCode"]);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('serverDate', $criteria['createDateTime']);
        $serverTime = $this->dateTimeStrToTimeStr($criteria['createDateTime']);
        $stmt->bindStrValue('serverTime_1', $serverTime);
        $stmt->bindStrValue('serverTime_2', $serverTime);
        if ($criteria["employeeCode"] !== "") {
            $stmt->bindIntValue('employeeCode', $criteria["employeeCode"]);
        }
        if ($criteria["employeeKubun"] !== "2") {
            $stmt->bindIntValue('employeeKubun', 0);
        }
        if (count($criteria["tenpoCodeList"]) > 0) {
            foreach ($criteria["tenpoCodeList"] as $tenpoCode) {
                $stmt->bindIntValue('tenpoCode' . (string)$tenpoCode, $tenpoCode);
            }
        }

        return $stmt;
    }

    /**
     * 出勤予定（自店舗）をワークへ登録
     *
     * @param array  $criteria       検索条件
     *                               [
     *                               'kigyoCode'         => 企業CD
     *                               'tenpoCode'         => 店舗CD（0は全店舗）,
     *                               'employeeKubun'     => 従業員区分,
     *                               'employeeCode'      => 表示用社員CD,
     *                               'bushoDisplayKubun' => 部署名表示区分,
     *                               'orderKubun'        => 表示順,
     *                               'today'             => 対象日,
     *                               ]
     * @param string $tenpoCode      店舗CD
     * @param string $serverDate     サーバー日時
     * @throws AspitDatabaseException
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    private function selectInsertShiftKintaiDataList(array $criteria, string $tenpoCode, string $serverDate)
    {

        $sql = <<<sql
INSERT INTO WB_出勤者一覧2018
SELECT
     :serverDate AS 作成日時
    ,:aspitId AS AspitID
    ,M_社員.社員CD
    ,M_社員.表示用社員CD
    ,M_社員.氏名
    ,E_勤怠F.店舗CD
    ,M_店舗.店舗名称
    ,0 AS 応援区分
    ,E_勤怠F.出勤時間 AS 入店時間
    ,E_勤怠F.退勤時間 AS 退店時間
    ,'' AS 打刻入店時間
    ,'' AS 打刻退店時間
    ,'出勤予定' AS ステータス
    ,0 AS エラー
    ,:status AS 打刻区分
    ,E_勤怠F.年月日
    ,M_社員.社員区分
    ,E_勤怠F.部署CD
    ,M_部署.部署名称
    ,M_社員.ｶﾅ氏名
    ,'' AS 打刻時間
    ,2 AS 表示順
    ,CASE WHEN M_社員.社員区分 = 0 THEN TMP_店舗別勤怠基本.締日 ELSE TMP_店舗別勤怠基本.締日PA END AS 締日
    ,CASE WHEN M_社員.社員区分 = 0 THEN TMP_店舗別勤怠基本.月度ﾌﾗｸﾞ ELSE TMP_店舗別勤怠基本.月度ﾌﾗｸﾞPA END AS 月度ﾌﾗｸﾞ
    ,M_社員.企業CD AS 所属企業CD
    ,CASE WHEN M_社員.新店舗開始日 > :today_01 THEN M_社員.店舗CD ELSE M_社員.新店舗CD END AS 所属店舗CD
FROM [E_勤怠F] AS E_勤怠F
INNER JOIN [TMP_店舗別勤怠基本] AS TMP_店舗別勤怠基本 WITH(NOLOCK)
ON
     E_勤怠F.企業CD = TMP_店舗別勤怠基本.企業CD
AND  E_勤怠F.店舗CD = TMP_店舗別勤怠基本.店舗CD
INNER JOIN M_社員
ON
    E_勤怠F.企業CD = M_社員.企業CD
AND E_勤怠F.社員CD = M_社員.社員CD
LEFT JOIN [M_店舗] AS M_店舗 WITH(NOLOCK)
ON
    E_勤怠F.企業CD = M_店舗.企業CD
AND E_勤怠F.店舗CD = M_店舗.店舗CD
LEFT JOIN [M_部署] AS M_部署 WITH(NOLOCK)
ON
    E_勤怠F.企業CD = M_部署.企業CD
AND E_勤怠F.部署CD = M_部署.部署CD
WHERE
    E_勤怠F.企業CD = :kigyoCode_01
AND E_勤怠F.店舗CD = :tenpoCode_01
AND E_勤怠F.年月日 = :today_02
AND (E_勤怠F.出勤時間 <> '' OR E_勤怠F.退勤時間 <> '')
AND NOT EXISTS(
        SELECT
            *
        FROM E_応援F
        WHERE
            E_応援F.社員CD = E_勤怠F.社員CD
        AND E_応援F.年月日 = E_勤怠F.年月日
        AND E_応援F.企業CD = E_勤怠F.企業CD
        AND E_応援F.応援開始時間 = E_勤怠F.出勤時間
        )
AND NOT EXISTS(
        SELECT
            *
        FROM WB_出勤者一覧2018
        WHERE
            WB_出勤者一覧2018.社員CD = E_勤怠F.社員CD
        AND WB_出勤者一覧2018.年月日 = E_勤怠F.年月日
        AND WB_出勤者一覧2018.作成日時 = :serverDate_02
        AND WB_出勤者一覧2018.AspitId = :aspitId_02
        )
sql;

        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode_01', $criteria["kigyoCode"]);
        $stmt->bindStrValue('tenpoCode_01', $tenpoCode);
        $stmt->bindStrValue('today_01', $criteria["today"]);
        $stmt->bindStrValue('today_02', $criteria["today"]);
        $stmt->bindIntValue('status', (int)self::WORKING_LIST_STATUS_SHIFT);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('aspitId_02', $this->getAspitID());
        $stmt->bindStrValue('serverDate', $serverDate);
        $stmt->bindStrValue('serverDate_02', $serverDate);

        //SQL実行
        $stmt->executeSql();
    }

    /**
     * 出勤予定（応援）をワークへ登録
     *
     * @param array  $criteria       検索条件
     *                               [
     *                               'kigyoCode'         => 企業CD
     *                               'tenpoCode'         => 店舗CD（0は全店舗）,
     *                               'employeeKubun'     => 従業員区分,
     *                               'employeeCode'      => 表示用社員CD,
     *                               'bushoDisplayKubun' => 部署名表示区分,
     *                               'orderKubun'        => 表示順,
     *                               'today'             => 対象日,
     *                               ]
     * @param string $tenpoCode      店舗CD
     * @param string $serverDate     サーバー日時
     * @throws AspitDatabaseException
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    private function selectInsertShiftOuenDataList(array $criteria, string $tenpoCode, string $serverDate)
    {

        $sql = <<<sql
INSERT INTO WB_出勤者一覧2018
SELECT
     :serverDate AS 作成日時
    ,:aspitId AS AspitID
    ,M_社員.社員CD
    ,M_社員.表示用社員CD
    ,M_社員.氏名
    ,E_応援F.店舗CD
    ,M_店舗.店舗名称
    ,1 AS 応援区分
    ,E_応援F.応援開始時間 AS 入店時間
    ,E_応援F.応援終了時間 AS 退店時間
    ,'' AS 打刻入店時間
    ,'' AS 打刻退店時間
    ,'出勤予定' AS ステータス
    ,0 AS エラー
    ,:status AS 打刻区分
    ,E_応援F.年月日
    ,M_社員.社員区分
    ,E_応援F.部署CD
    ,M_部署.部署名称
    ,M_社員.ｶﾅ氏名
    ,'' AS 打刻時間
    ,2 AS 表示順
    ,CASE WHEN M_社員.社員区分 = 0 THEN TMP_店舗別勤怠基本.締日 ELSE TMP_店舗別勤怠基本.締日PA END AS 締日
    ,CASE WHEN M_社員.社員区分 = 0 THEN TMP_店舗別勤怠基本.月度ﾌﾗｸﾞ ELSE TMP_店舗別勤怠基本.月度ﾌﾗｸﾞPA END AS 月度ﾌﾗｸﾞ
    ,M_社員.企業CD AS 所属企業CD
    ,CASE WHEN M_社員.新店舗開始日 > :today_01 THEN M_社員.店舗CD ELSE M_社員.新店舗CD END AS 所属店舗CD
FROM [E_応援F] AS E_応援F
INNER JOIN [TMP_店舗別勤怠基本] AS TMP_店舗別勤怠基本 WITH(NOLOCK)
ON
     E_応援F.企業CD = TMP_店舗別勤怠基本.企業CD
AND  E_応援F.店舗CD = TMP_店舗別勤怠基本.店舗CD
INNER JOIN M_社員
ON
    E_応援F.企業CD = M_社員.企業CD
AND E_応援F.社員CD = M_社員.社員CD
LEFT JOIN [M_店舗] AS M_店舗 WITH(NOLOCK)
ON
    E_応援F.企業CD = M_店舗.企業CD
AND E_応援F.店舗CD = M_店舗.店舗CD
LEFT JOIN [M_部署] AS M_部署 WITH(NOLOCK)
ON
    E_応援F.企業CD = M_部署.企業CD
AND E_応援F.部署CD = M_部署.部署CD
WHERE
    E_応援F.企業CD = :kigyoCode_01
AND E_応援F.店舗CD = :tenpoCode_01
AND E_応援F.年月日 = :today_02
AND (E_応援F.応援開始時間 <> '' OR E_応援F.応援終了時間 <> '')
AND NOT EXISTS(
        SELECT
            *
        FROM WB_出勤者一覧2018
        WHERE
            WB_出勤者一覧2018.社員CD = E_応援F.社員CD
        AND WB_出勤者一覧2018.年月日 = E_応援F.年月日
        AND WB_出勤者一覧2018.作成日時 = :serverDate_02
        AND WB_出勤者一覧2018.AspitId = :aspitId_02
        )
sql;

        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode_01', $criteria["kigyoCode"]);
        $stmt->bindStrValue('tenpoCode_01', $tenpoCode);
        $stmt->bindStrValue('today_01', $criteria["today"]);
        $stmt->bindStrValue('today_02', $criteria["today"]);
        $stmt->bindIntValue('status', (int)self::WORKING_LIST_STATUS_SHIFT);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('aspitId_02', $this->getAspitID());
        $stmt->bindStrValue('serverDate', $serverDate);
        $stmt->bindStrValue('serverDate_02', $serverDate);

        //SQL実行
        $stmt->executeSql();
    }


    /**
     * 打刻なし出勤データをワークへ登録
     *
     * @param array  $criteria       検索条件
     *                               [
     *                               'kigyoCode'         => 企業CD
     *                               'tenpoCode'         => 店舗CD（0は全店舗）,
     *                               'employeeKubun'     => 従業員区分,
     *                               'employeeCode'      => 表示用社員CD,
     *                               'bushoDisplayKubun' => 部署名表示区分,
     *                               'orderKubun'        => 表示順,
     *                               'today'             => 対象日,
     *                               ]
     * @param string $tenpoCode      店舗CD
     * @param string $serverDate     サーバー日時
     * @throws AspitDatabaseException
     */
    private function selectInsertNotDakokuDataList(array $criteria, string $tenpoCode, string $serverDate)
    {
//MEMO:CASE WHEN TMP_社員.新店舗開始日 > :today_01 THEN TMP_社員.店舗CD ELSE TMP_社員.新店舗CD END → TMP_社員.所属店舗CD
        $sql = <<<sql
INSERT INTO WB_出勤者一覧2018
SELECT
     :serverDate AS 作成日時
    ,:aspitId AS AspitID
    ,TMP_社員.社員CD
    ,TMP_社員.表示用社員CD
    ,TMP_社員.氏名
    ,B_勤怠実績F.店舗CD
    ,M_店舗.店舗名称
    ,CASE WHEN
        CASE WHEN TMP_社員.新店舗開始日 > :today_01 THEN TMP_社員.店舗CD ELSE TMP_社員.新店舗CD END = :tenpoCode_01
             THEN 0
             ELSE 1
        END AS 応援区分
    ,B_勤怠実績F.出勤時間 AS 入店時間
    ,B_勤怠実績F.退勤時間 AS 退店時間
    ,'' AS 打刻入店時間
    ,'' AS 打刻退店時間
    ,CASE WHEN ISNULL(B_勤怠実績F.退勤時間, '') = ''
          THEN '勤務中'
          ELSE CASE WHEN
                    CASE WHEN TMP_社員.新店舗開始日 > :today_02 THEN TMP_社員.店舗CD ELSE TMP_社員.新店舗CD END = :tenpoCode_02
                    THEN '退勤'
                    ELSE '他店勤務中'
               END
     END AS ステータス
    ,0 AS エラー
    ,CASE WHEN ISNULL(B_勤怠実績F.退勤時間, '') = ''
          THEN 0
          ELSE CASE WHEN
                    CASE WHEN TMP_社員.新店舗開始日 > :today_03 THEN TMP_社員.店舗CD ELSE TMP_社員.新店舗CD END = :tenpoCode_03
                    THEN 4
                    ELSE 3
               END
     END AS 打刻区分
    ,B_勤怠実績F.年月日
    ,TMP_社員.社員区分
    ,B_勤怠実績F.部署CD
    ,M_部署.部署名称
    ,TMP_社員.ｶﾅ氏名
    ,'' AS 打刻時間
    ,CASE WHEN ISNULL(B_勤怠実績F.退勤時間, '') = ''
          THEN 0
          ELSE CASE WHEN
                    CASE WHEN TMP_社員.新店舗開始日 > :today_04 THEN TMP_社員.店舗CD ELSE TMP_社員.新店舗CD END = :tenpoCode_04
                    THEN 4
                    ELSE 3
               END
     END AS 表示順
    ,CASE WHEN TMP_社員.社員区分 = 0 THEN TMP_店舗別勤怠基本.締日 ELSE TMP_店舗別勤怠基本.締日PA END AS 締日
    ,CASE WHEN TMP_社員.社員区分 = 0 THEN TMP_店舗別勤怠基本.月度ﾌﾗｸﾞ ELSE TMP_店舗別勤怠基本.月度ﾌﾗｸﾞPA END AS 月度ﾌﾗｸﾞ
    ,TMP_社員.企業CD AS 所属企業CD
    ,TMP_社員.所属店舗CD
FROM [B_勤怠実績F] AS B_勤怠実績F WITH(NOLOCK)
LEFT JOIN
    (
        SELECT
             DISTINCT 社員CD
            ,企業CD
            ,店舗CD
            ,年月日
        FROM B_応援実績F WITH(NOLOCK)
        WHERE
            企業CD = :kigyoCode_03
        AND 店舗CD = :tenpoCode_05
        AND 年月日 = :today_05
    ) AS TMP_応援実績F
ON
     TMP_応援実績F.企業CD = B_勤怠実績F.企業CD
AND  TMP_応援実績F.社員CD = B_勤怠実績F.社員CD
AND  TMP_応援実績F.年月日 = B_勤怠実績F.年月日
INNER JOIN [TMP_店舗別勤怠基本] AS TMP_店舗別勤怠基本 WITH(NOLOCK)
ON
     B_勤怠実績F.企業CD = TMP_店舗別勤怠基本.企業CD
AND  B_勤怠実績F.店舗CD = TMP_店舗別勤怠基本.店舗CD
INNER JOIN
    (
        SELECT
             M_社員.企業CD
            ,M_社員.社員CD
            ,M_社員.表示用社員CD
            ,M_社員.氏名
            ,M_社員.ｶﾅ氏名
            ,M_社員.新店舗開始日
            ,M_社員.店舗CD
            ,M_社員.新店舗CD
            ,M_社員.社員区分
            ,CASE WHEN M_社員.新店舗開始日 > :today_06 THEN M_社員.店舗CD ELSE M_社員.新店舗CD END AS 所属店舗CD
        FROM [M_社員] AS M_社員 WITH(NOLOCK)
        WHERE
            M_社員.企業CD =  :kigyoCode_01
    ) TMP_社員
ON
    B_勤怠実績F.企業CD = TMP_社員.企業CD
AND B_勤怠実績F.社員CD = TMP_社員.社員CD
INNER JOIN [M_店舗] AS M_店舗 WITH(NOLOCK)
ON
    TMP_社員.企業CD = M_店舗.企業CD
AND B_勤怠実績F.店舗CD = M_店舗.店舗CD
INNER JOIN [M_部署] AS M_部署 WITH(NOLOCK)
ON
    TMP_社員.企業CD = M_部署.企業CD
AND B_勤怠実績F.部署CD = M_部署.部署CD
WHERE
    B_勤怠実績F.企業CD = :kigyoCode_02
AND (B_勤怠実績F.店舗CD = :tenpoCode_06 OR TMP_応援実績F.店舗CD = :tenpoCode_07)
AND B_勤怠実績F.年月日 = :today_07
AND (B_勤怠実績F.出勤時間 <> '' OR B_勤怠実績F.退勤時間 <> '')
AND NOT EXISTS(
        SELECT
            *
        FROM B_ﾀｲﾑﾚｺｰﾀﾞｰF2018 WITH(NOLOCK)
        WHERE
            B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.企業CD = B_勤怠実績F.企業CD
        AND B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.社員CD = B_勤怠実績F.社員CD
        AND B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.年月日 = B_勤怠実績F.年月日
        AND (
                (B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.打刻区分 = 1 AND B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.まるめ時刻 = B_勤怠実績F.出勤時間)
            OR  (B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.打刻区分 = 2 AND B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.まるめ時刻 = B_勤怠実績F.退勤時間)
        )
        )
AND NOT EXISTS(
        SELECT
            *
        FROM WB_出勤者一覧2018 WITH(NOLOCK)
        WHERE
            WB_出勤者一覧2018.社員CD = B_勤怠実績F.社員CD
        AND WB_出勤者一覧2018.年月日 = B_勤怠実績F.年月日
        AND WB_出勤者一覧2018.作成日時 = :serverDate_02
        AND WB_出勤者一覧2018.AspitId = :aspitId_02
        )
sql;

        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode_01', $criteria["kigyoCode"]);
        $stmt->bindStrValue('kigyoCode_02', $criteria["kigyoCode"]);
        $stmt->bindStrValue('kigyoCode_03', $criteria["kigyoCode"]);
        $stmt->bindStrValue('tenpoCode_01', $tenpoCode);
        $stmt->bindStrValue('tenpoCode_02', $tenpoCode);
        $stmt->bindStrValue('tenpoCode_03', $tenpoCode);
        $stmt->bindStrValue('tenpoCode_04', $tenpoCode);
        $stmt->bindStrValue('tenpoCode_05', $tenpoCode);
        $stmt->bindStrValue('tenpoCode_06', $tenpoCode);
        $stmt->bindStrValue('tenpoCode_07', $tenpoCode);
        $stmt->bindStrValue('today_01', $criteria["today"]);
        $stmt->bindStrValue('today_02', $criteria["today"]);
        $stmt->bindStrValue('today_03', $criteria["today"]);
        $stmt->bindStrValue('today_04', $criteria["today"]);
        $stmt->bindStrValue('today_05', $criteria["today"]);
        $stmt->bindStrValue('today_06', $criteria["today"]);
        $stmt->bindStrValue('today_07', $criteria["today"]);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('aspitId_02', $this->getAspitID());
        $stmt->bindStrValue('serverDate', $serverDate);
        $stmt->bindStrValue('serverDate_02', $serverDate);

        //SQL実行
        $stmt->executeSql();
    }

    /**
     * 打刻後に修正されたデータの更新
     *
     * @param array  $criteria       検索条件
     *                               [
     *                               'kigyoCode'         => 企業CD
     *                               'tenpoCode'         => 店舗CD（0は全店舗）,
     *                               'employeeKubun'     => 従業員区分,
     *                               'employeeCode'      => 表示用社員CD,
     *                               'bushoDisplayKubun' => 部署名表示区分,
     *                               'orderKubun'        => 表示順,
     *                               'today'             => 対象日,
     *                               ]
     * @param string $serverDate     サーバー日時
     * @throws AspitDatabaseException
     */
    private function updateDakokuRetouchData(array $criteria, string $serverDate)
    {

        $sql = <<<sql
UPDATE WB_出勤者一覧2018
SET
     WB_出勤者一覧2018.入店時間 = CASE WHEN ISNULL(B_勤怠実績F.出勤時間, '') <> ''
                                    THEN B_勤怠実績F.出勤時間
                                    ELSE CASE WHEN ISNULL(B_応援実績F.応援開始時間, '') <> ''
                                         THEN B_応援実績F.応援開始時間
                                         ELSE WB_出勤者一覧2018.入店時間
                                    END
                               END
    ,WB_出勤者一覧2018.退店時間 = CASE WHEN ISNULL(B_勤怠実績F.退勤時間, '') <> ''
                                    THEN B_勤怠実績F.退勤時間
                                    ELSE CASE WHEN ISNULL(B_応援実績F.応援終了時間, '') <> ''
                                         THEN B_応援実績F.応援終了時間
                                         ELSE WB_出勤者一覧2018.退店時間
                                    END
                               END
    ,WB_出勤者一覧2018.ステータス = CASE WHEN ISNULL(B_勤怠実績F.出勤時間, '') = '' AND ISNULL(B_勤怠実績F.退勤時間, '') = ''
                                      THEN WB_出勤者一覧2018.ステータス
                                      ELSE CASE WHEN ISNULL(B_勤怠実績F.退勤時間, '') = ''
                                                THEN '勤務中'
                                                ELSE CASE WHEN WB_出勤者一覧2018.応援区分 = 0
                                                          THEN '退勤'
                                                          ELSE '他店勤務中'
                                                     END
                                           END
                                 END
    ,WB_出勤者一覧2018.打刻区分 = CASE WHEN ISNULL(B_勤怠実績F.出勤時間, '') = '' AND ISNULL(B_勤怠実績F.退勤時間, '') = ''
                                    THEN WB_出勤者一覧2018.打刻区分
                                    ELSE CASE WHEN ISNULL(B_勤怠実績F.退勤時間, '') = ''
                                              THEN CASE WHEN WB_出勤者一覧2018.応援区分 = 0
                                                        THEN 0
                                                        ELSE 3
                                                   END
                                              ELSE 4
                                         END
                                END
FROM WB_出勤者一覧2018
LEFT JOIN B_勤怠実績F
ON
    B_勤怠実績F.企業CD = :kigyoCode_01
AND B_勤怠実績F.年月日 = :today_01
AND WB_出勤者一覧2018.社員CD = B_勤怠実績F.社員CD
AND WB_出勤者一覧2018.入力店舗CD = B_勤怠実績F.店舗CD
AND (
      (
        WB_出勤者一覧2018.年月日 + ' ' + WB_出勤者一覧2018.打刻入店時間 = B_勤怠実績F.打刻出勤時間
        AND WB_出勤者一覧2018.入店時間 <> B_勤怠実績F.出勤時間
      )
    OR
      (
        WB_出勤者一覧2018.年月日 + ' ' + WB_出勤者一覧2018.打刻退店時間 = B_勤怠実績F.打刻退勤時間
        AND WB_出勤者一覧2018.退店時間 <> B_勤怠実績F.退勤時間
      )
    )

LEFT JOIN B_応援実績F
ON
    B_応援実績F.企業CD = :kigyoCode_02
AND B_応援実績F.年月日 = :today_02
AND WB_出勤者一覧2018.社員CD = B_応援実績F.社員CD
AND WB_出勤者一覧2018.入力店舗CD = B_応援実績F.店舗CD
AND (
      (
        WB_出勤者一覧2018.年月日 + ' ' + WB_出勤者一覧2018.打刻入店時間 = B_応援実績F.打刻応援開始時間
        AND WB_出勤者一覧2018.入店時間 <> B_応援実績F.応援開始時間
      )
    OR
      (
        WB_出勤者一覧2018.年月日 + ' ' + WB_出勤者一覧2018.打刻退店時間 = B_応援実績F.打刻応援終了時間
        AND WB_出勤者一覧2018.退店時間 <> B_応援実績F.応援終了時間
      )
    )

WHERE
    WB_出勤者一覧2018.作成日時 = :serverDate
AND WB_出勤者一覧2018.AspitID = :aspitId
sql;

        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('serverDate', $serverDate);
        $stmt->bindStrValue('kigyoCode_01', $criteria["kigyoCode"]);
        $stmt->bindStrValue('kigyoCode_02', $criteria["kigyoCode"]);
        $stmt->bindStrValue('today_01', $criteria["today"]);
        $stmt->bindStrValue('today_02', $criteria["today"]);

        //SQL実行
        $stmt->executeSql();
    }

    /**
     * ワークデータ調整
     * 調整内容：入力店舗と所属店舗が同一の場合は応援区分=0へ戻す
     *
     * @param string $serverDate サーバー日時
     * @throws AspitDatabaseException
     */
    private function updateWorkDataRetouch(string $serverDate)
    {

        $sql = <<<sql
UPDATE WB_出勤者一覧2018
SET
     WB_出勤者一覧2018.応援区分 = CASE WHEN WB_出勤者一覧2018.入力店舗CD = WB_出勤者一覧2018.所属店舗CD
                                    THEN 0
                                    ELSE 1
                               END
FROM WB_出勤者一覧2018
WHERE
    WB_出勤者一覧2018.作成日時 = :serverDate
AND WB_出勤者一覧2018.AspitID = :aspitId
sql;

        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('serverDate', $serverDate);

        //SQL実行
        $stmt->executeSql();
    }

    /**
     * 日付時間文字列から時分文字列（HH:ii）を抜き出す
     * @param string $dateTimeStr 日付時間文字列(yyyy/MM/dd HH:ii:ss)
     * @return string 時分文字列（HH:ii）
     */
    private function dateTimeStrToTimeStr(string $dateTimeStr): string
    {
        if ($dateTimeStr === "") return "";

        return substr($dateTimeStr, 11, 5);
    }
# endregion

# region シフト関係

    /**
     * [E_人員配置F]からシフト情報を取得
     *
     * @param array  $criteria         検索条件
     *                                 [
     *                                 'kigyoCode'         => 企業CD
     *                                 'tenpoCode'         => 店舗CD（0は全店舗）,
     *                                 'employeeKubun'     => 従業員区分,
     *                                 'employeeCode'      => 表示用社員CD,
     *                                 'bushoDisplayKubun' => 部署名表示区分,
     *                                 'orderKubun'        => 表示順,
     *                                 'today'             => 対象日,
     *                                 ]
     * @param string $serverDate       サーバー日時
     * @param array  $kintaiMasterList TMP_店舗別勤怠基本のリスト
     * @return array シフト情報配列
     * @throws AspitDatabaseException
     */
    public function selectShiftTimeDataList(array $criteria, string $serverDate, array $kintaiMasterList): array
    {
        $yesterday = date_create($criteria["today"])->modify("-1 day")->format("Y/m/d");
        $tomorrow = date_create($criteria["today"])->modify("+1 day")->format("Y/m/d");
        $serverTime = substr($serverDate, 11, 5);
        $shiftStartTime = $this->selectShiftStartTime($criteria["kigyoCode"]);
        $ret = [];

        foreach ($criteria["tenpoCodeList"] as $tenpoCode) {
            // 日付切り替え時刻が"00:00"かどうか
            $changeOverTime = $kintaiMasterList[$tenpoCode]->getByColName("日付切替時刻");
            if ($changeOverTime === "00:00") {
                $ret[$tenpoCode] = $this->selectShiftTimeDataListByZero($criteria["kigyoCode"], $tenpoCode, $criteria["today"], $serverTime, $tomorrow, $yesterday, $shiftStartTime);
            } else {
                $ret[$tenpoCode] = $this->selectShiftTimeDataListByOther($criteria["kigyoCode"], $tenpoCode, $criteria["today"], $serverTime, $tomorrow, $yesterday, $shiftStartTime, $changeOverTime);
            }
        }

        return $ret;
    }

    /**
     * シフト開始時間を取得
     *
     * @param string $kigyoCode 企業CD
     * @return string シフト開始時刻
     * @throws AspitDatabaseException
     */
    private function selectShiftStartTime(string $kigyoCode): string
    {
        $sql = <<<sql
SELECT
    開始時間
FROM
    M_ｼﾌﾄ基本 WITH(NOLOCK)
WHERE
    企業CD = :kigyoCode
sql;

        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $kigyoCode);
        try {
            $ret = $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            $ret = "00:00";
        }

        //SQL実行
        return $ret;
    }

    /**
     * [E_人員配置F]からシフト情報を取得
     * 日付切り替え時刻が00：00の場合
     *
     * @param string $kigyoCode      企業CD
     * @param string $tenpoCode      店舗CD
     * @param string $today          対象日付
     * @param string $serverTime     システム時刻
     * @param string $tomorrow       翌日日付
     * @param string $yesterday      昨日日付
     * @param string $shiftStartTime シフト開始時刻
     * @return array シフト情報配列
     * @throws AspitDatabaseException
     */
    private function selectShiftTimeDataListByZero(string $kigyoCode
        , string                                          $tenpoCode
        , string                                          $today
        , string                                          $serverTime
        , string                                          $tomorrow
        , string                                          $yesterday
        , string                                          $shiftStartTime): array
    {
        // 日付切り替え時刻が"00:00"
        $sql = <<<SQL
 SELECT
      E_人員配置F.社員CD
     ,M_社員.氏名
     ,CASE WHEN
                 CASE WHEN M_社員.新店舗開始日 > :targetDate_01
                         THEN M_社員.店舗CD
                         ELSE M_社員.新店舗CD
                 END = :tenpoCode_01
             THEN 0
             ELSE 1
      END AS 応援区分
     ,CASE WHEN (E_人員配置F.年月日 = :targetDate_02 AND E_人員配置F.出勤時間 < :systemTime_01 ) OR E_人員配置F.年月日 = :yesterday_01
             THEN :systemTime_02
             ELSE E_人員配置F.出勤時間
      END AS 出勤時間
     ,CASE WHEN (
                     E_人員配置F.年月日 = :tomorrow_01
                 AND CASE WHEN E_人員配置F.退勤時間 = '00:00'
                             THEN CASE WHEN E_人員配置F.出勤時間 > E_人員配置F.退勤時間
                                         THEN '48:00'
                                         ELSE '24:00'
                                  END
                             ELSE CASE WHEN E_人員配置F.出勤時間 > E_人員配置F.退勤時間
                                         THEN CONVERT(VARCHAR,CONVERT(INT,LEFT(E_人員配置F.退勤時間, 2)) + 24) + ':' + RIGHT(E_人員配置F.退勤時間, 2)
                                         ELSE E_人員配置F.退勤時間
                                  END
                     END > :systemTime_03
                 )
             OR (
                     E_人員配置F.年月日 = :targetDate_03
                 AND E_人員配置F.出勤時間 > CASE WHEN E_人員配置F.退勤時間 = '00:00'
                                                 THEN '24:00'
                                                 ELSE E_人員配置F.退勤時間
                                             END
                 AND E_人員配置F.退勤時間 > :systemTime_04
                 )
             THEN :systemTime_05
             ELSE E_人員配置F.退勤時間
      END AS 退勤時間
     ,E_人員配置F.年月日
     ,DATEDIFF(DAY, E_人員配置F.年月日, :targetDate_04) AS 日付区分
 FROM
     E_人員配置F
 LEFT JOIN
     M_社員
 ON
     E_人員配置F.企業CD = M_社員.企業CD
 AND E_人員配置F.社員CD = M_社員.社員CD
 LEFT JOIN
     M_従業員別応援先店舗
 ON
     E_人員配置F.企業CD = M_従業員別応援先店舗.企業CD
 AND E_人員配置F.社員CD = M_従業員別応援先店舗.社員CD
 LEFT JOIN (
     SELECT
          企業CD
         ,社員CD
         ,年月日
         ,MIN(CASE WHEN 出勤時間 >= '00:00' AND 出勤時間 < :shiftStartTime
                 THEN CONVERT(VARCHAR,CONVERT(INT,LEFT(出勤時間,2)) + 24) + ':' + RIGHT(出勤時間,2)
                 ELSE 出勤時間
          END) AS 最小出勤時間
     FROM
         E_人員配置F
     WHERE
         労働時間 > 0
     GROUP BY
          企業CD
         ,社員CD
         ,年月日
 ) MIN_出勤時間
 ON
     E_人員配置F.企業CD = MIN_出勤時間.企業CD
 AND E_人員配置F.社員CD = MIN_出勤時間.社員CD
 AND E_人員配置F.年月日 = MIN_出勤時間.年月日
 WHERE
     E_人員配置F.企業CD = :kigyoCode
 AND E_人員配置F.店舗CD = :tenpoCode_02
 AND (
         ( -- 当日分かつ、日付切替時間跨ぎデータ
             E_人員配置F.年月日 = :targetDate_05 AND E_人員配置F.出勤時間 > CASE WHEN E_人員配置F.退勤時間 = '00:00' THEN '24:00' ELSE E_人員配置F.退勤時間 END
         )
     OR ( -- 当日分かつ、退勤時間がログイン時間以上～日付切替時間以下データ
             E_人員配置F.年月日 = :targetDate_06 AND CASE WHEN E_人員配置F.退勤時間 = '00:00' THEN '24:00' ELSE E_人員配置F.退勤時間 END > :systemTime_06
         AND CASE WHEN E_人員配置F.退勤時間 = '00:00' THEN '24:00' ELSE E_人員配置F.退勤時間 END <= '24:00'
         )
     OR ( -- 前日分かつ、日付切替時間跨ぎデータかつ退勤時間がログイン時間より大きい
             E_人員配置F.年月日 = :yesterday_02
         AND E_人員配置F.出勤時間 > CASE WHEN E_人員配置F.退勤時間 = '00:00' THEN '24:00' ELSE E_人員配置F.退勤時間 END
         AND E_人員配置F.退勤時間 > :systemTime_07 )
     OR ( -- 翌日分かつ、出勤時間が日付切替時間以上～ログイン時間未満
             E_人員配置F.年月日 = :tomorrow_02
         AND E_人員配置F.出勤時間 >= '00:00' AND E_人員配置F.出勤時間 < :systemTime_08
         )
     )
 AND E_人員配置F.労働時間 > 0
 AND (
     CASE WHEN M_社員.新店舗開始日 > :targetDate_07
             THEN M_社員.店舗CD
             ELSE M_社員.新店舗CD
     END = :tenpoCode_03
     OR (
             M_社員.応援区分 = 1
         AND CASE WHEN M_従業員別応援先店舗.応援先店舗CD IS NOT NULL
                     THEN M_従業員別応援先店舗.応援先店舗CD
                     ELSE :tenpoCode_04
             END = :tenpoCode_05
         )
     )
 ORDER BY
      CASE WHEN
             CASE WHEN M_社員.新店舗開始日 > :targetDate_08
                     THEN M_社員.店舗CD
                     ELSE M_社員.新店舗CD
             END = :tenpoCode_06
         THEN 0
         ELSE 1
      END
     ,CASE WHEN
             CASE WHEN M_社員.新店舗開始日 > :targetDate_09
                     THEN M_社員.店舗CD
                     ELSE M_社員.新店舗CD
             END = :tenpoCode_07
         THEN M_社員.社員区分
         ELSE 1
      END
     ,CASE WHEN
             CASE WHEN M_社員.新店舗開始日 > :targetDate_10
                     THEN M_社員.店舗CD
                     ELSE M_社員.新店舗CD
             END = :tenpoCode_08
         THEN CASE WHEN M_社員.新店舗開始日 > :targetDate_11
                     THEN M_社員.部署CD
                     ELSE M_社員.新部署CD
              END
         ELSE 1
      END
     ,CASE WHEN
             CASE WHEN M_社員.新店舗開始日 > :targetDate_12
                     THEN M_社員.店舗CD
                     ELSE M_社員.新店舗CD
             END = :tenpoCode_09
         THEN M_社員.社員CD
         ELSE 1
      END
     ,CASE WHEN
             CASE WHEN M_社員.新店舗開始日 > :targetDate_13
                     THEN M_社員.店舗CD
                     ELSE M_社員.新店舗CD
             END = :tenpoCode_10
         THEN '0'
         ELSE M_社員.ｶﾅ氏名
     END
SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $kigyoCode);
        for ($i = 10; $i >= 1; $i--) {
            $stmt->bindStrValue('tenpoCode_' . str_pad((string)$i, 2, "0", STR_PAD_LEFT), $tenpoCode);
        }
        for ($i = 13; $i >= 1; $i--) {
            $stmt->bindStrValue('targetDate_' . str_pad((string)$i, 2, "0", STR_PAD_LEFT), $today);
        }
        for ($i = 8; $i >= 1; $i--) {
            $stmt->bindStrValue('systemTime_' . str_pad((string)$i, 2, "0", STR_PAD_LEFT), $serverTime);
        }
        $stmt->bindStrValue('yesterday_01', $yesterday);
        $stmt->bindStrValue('yesterday_02', $yesterday);
        $stmt->bindStrValue('tomorrow_01', $tomorrow);
        $stmt->bindStrValue('tomorrow_02', $tomorrow);
        $stmt->bindStrValue('shiftStartTime', $shiftStartTime);

        //SQL実行
        return $stmt->selectArrayData();
    }

    /**
     * [E_人員配置F]からシフト情報を取得
     * 日付切り替え時刻が00：00以外の場合
     *
     * @param string $kigyoCode      企業CD
     * @param string $tenpoCode      店舗CD
     * @param string $today          対象日付
     * @param string $serverTime     システム時刻
     * @param string $tomorrow       翌日日付
     * @param string $yesterday      昨日日付
     * @param string $shiftStartTime シフト開始時刻
     * @param string $changeOverTime 日付切り替え時刻
     * @return array シフト情報配列
     * @throws AspitDatabaseException
     */
    private function selectShiftTimeDataListByOther(string $kigyoCode
        , string                                           $tenpoCode
        , string                                           $today
        , string                                           $serverTime
        , string                                           $tomorrow
        , string                                           $yesterday
        , string                                           $shiftStartTime
        , string                                           $changeOverTime): array
    {
        $serverTime24p = (string)(substr($serverTime, 0, 2) + 24) . ":" . substr($serverTime, 3, 2);
        $changeOverTime24p = (string)(substr($changeOverTime, 0, 2) + 24) . ":" . substr($changeOverTime, 3, 2);

        // 日付切り替え時刻が"00:00"以外
        $sql = <<<sql
 SELECT
      E_人員配置F.社員CD
     ,M_社員.氏名
     ,CASE WHEN
                 CASE WHEN M_社員.新店舗開始日 > :targetDate_01
                         THEN M_社員.店舗CD
                         ELSE M_社員.新店舗CD
                 END = :tenpoCode_01
             THEN 0
             ELSE 1
      END AS 応援区分
     ,CASE WHEN (
                     E_人員配置F.年月日 = :targetDate_02
                 AND E_人員配置F.出勤時間 < CASE WHEN E_人員配置F.出勤時間 > :systemTime_01
                                                 THEN :systemTime24p_01
                                                 ELSE :systemTime_02
                                             END
                 AND CASE WHEN E_人員配置F.出勤時間 > :systemTime_03
                             THEN :systemTime24p_02
                             ELSE :systemTime_04
                     END <
                     CASE WHEN E_人員配置F.出勤時間 > CASE WHEN E_人員配置F.退勤時間 = '00:00'
                                                             THEN '24:00'
                                                             ELSE E_人員配置F.退勤時間
                                                      END
                         THEN :replaceSql1
                         ELSE :replaceSql2
                     END
                 AND NOT (
                         E_人員配置F.出勤時間 < CASE WHEN E_人員配置F.出勤時間 > :changeOverTime_01
                                                     THEN :changeOverTime24p_01
                                                     ELSE :changeOverTime_02
                                                 END
                     AND CASE WHEN E_人員配置F.出勤時間 > :changeOverTime_03
                                 THEN :changeOverTime24p_02
                                 ELSE :changeOverTime_04
                         END <=
                         CASE WHEN E_人員配置F.出勤時間 > :systemTime_05
                                 THEN :systemTime24p_03
                                 ELSE :systemTime_06
                         END
                     )
                 )
                 OR E_人員配置F.年月日 = :yesterday_01
             THEN :systemTime_07
             ELSE E_人員配置F.出勤時間
      END AS 出勤時間
     ,CASE WHEN (
                         E_人員配置F.年月日 = :tomorrow_01
                     AND E_人員配置F.出勤時間 < CASE WHEN E_人員配置F.出勤時間 > :systemTime_08
                                                     THEN :systemTime24p_04
                                                     ELSE :systemTime_09
                                                 END
                     AND CASE WHEN E_人員配置F.出勤時間 > :systemTime_10
                                 THEN :systemTime24p_05
                                 ELSE :systemTime_11
                         END <
                         CASE WHEN E_人員配置F.出勤時間 > CASE WHEN E_人員配置F.退勤時間 = '00:00'
                                                                 THEN '24:00'
                                                                 ELSE E_人員配置F.退勤時間
                                                          END
                              THEN :replaceSql1
                              ELSE :replaceSql2
                         END
                 ) OR (
                         E_人員配置F.年月日 = :targetDate_03
                     AND (
                             E_人員配置F.出勤時間 < CASE WHEN E_人員配置F.出勤時間 > :systemTime_12
                                                          THEN :systemTime24p_06
                                                          ELSE :systemTime_13
                                                     END
                         AND CASE WHEN E_人員配置F.出勤時間 > :systemTime_14
                                  THEN :systemTime24p_07
                                  ELSE :systemTime_15
                             END <
                             CASE WHEN E_人員配置F.出勤時間 > CASE WHEN E_人員配置F.退勤時間 = '00:00'
                                                                   THEN '24:00'
                                                                   ELSE E_人員配置F.退勤時間
                                                              END
                                  THEN :replaceSql1
                                  ELSE :replaceSql2
                             END
                         )
                     AND (
                             E_人員配置F.出勤時間 < CASE WHEN E_人員配置F.出勤時間 > :changeOverTime_05
                                                         THEN :changeOverTime24p_03
                                                         ELSE :changeOverTime_06
                                                     END
                         AND CASE WHEN E_人員配置F.出勤時間 > :changeOverTime_07
                                  THEN :changeOverTime24p_04
                                  ELSE :changeOverTime_08
                             END < CASE WHEN E_人員配置F.出勤時間 > CASE WHEN E_人員配置F.退勤時間 = '00:00'
                                                                         THEN '24:00'
                                                                         ELSE E_人員配置F.退勤時間
                                                                     END
                                         THEN :replaceSql1
                                         ELSE :replaceSql2
                                 END
                         )
                     AND (
                             E_人員配置F.出勤時間 < CASE WHEN E_人員配置F.出勤時間 > :changeOverTime_09
                                                         THEN :changeOverTime24p_05
                                                         ELSE :changeOverTime_10
                                                     END
                         AND CASE WHEN E_人員配置F.出勤時間 > :changeOverTime_11
                                  THEN :changeOverTime24p_06
                                  ELSE :changeOverTime_12
                             END <= CASE WHEN E_人員配置F.出勤時間 > :systemTime_16
                                         THEN :systemTime24p_08
                                         ELSE :systemTime_17
                                     END
                         )
                 ) OR (
                         E_人員配置F.年月日 = :yesterday_02
                     AND E_人員配置F.出勤時間 < CASE WHEN E_人員配置F.出勤時間 > CASE WHEN E_人員配置F.退勤時間 = '00:00'
                                                                                      THEN '24:00'
                                                                                      ELSE E_人員配置F.退勤時間
                                                                                 END
                                                     THEN :replaceSql1
                                                     ELSE :replaceSql2
                                                 END
                     AND CASE WHEN E_人員配置F.出勤時間 > CASE WHEN E_人員配置F.退勤時間 = '00:00'
                                                               THEN '24:00'
                                                               ELSE E_人員配置F.退勤時間
                                                          END
                             THEN :replaceSql1
                             ELSE :replaceSql2
                         END <=
                         CASE WHEN E_人員配置F.出勤時間 > :systemTime_18
                              THEN CASE WHEN :systemTime_19 = '00:00'
                                         THEN '24:00'
                                         ELSE :systemTime24p_09
                                    END
                              ELSE CASE WHEN :systemTime_20 = '00:00'
                                        THEN '24:00'
                                        ELSE :systemTime_21
                                   END
                              END
                 )
           THEN :systemTime_22
           ELSE E_人員配置F.退勤時間
      END AS 退勤時間
     ,E_人員配置F.年月日
     ,DATEDIFF(DAY, E_人員配置F.年月日, :targetDate_04 ) AS 日付区分
 FROM
     E_人員配置F
 LEFT JOIN
     M_社員
 ON
     E_人員配置F.企業CD = M_社員.企業CD
 AND E_人員配置F.社員CD = M_社員.社員CD
 LEFT JOIN
     M_従業員別応援先店舗
 ON
     E_人員配置F.企業CD = M_従業員別応援先店舗.企業CD
 AND E_人員配置F.社員CD = M_従業員別応援先店舗.社員CD
 LEFT JOIN (
     SELECT
          企業CD
         ,社員CD
         ,年月日
         ,MIN(CASE WHEN 出勤時間 >= '00:00' AND 出勤時間 < :shiftStartTime
                 THEN CONVERT(VARCHAR,CONVERT(INT,LEFT(出勤時間,2)) + 24) + ':' + RIGHT(出勤時間,2)
                 ELSE 出勤時間
          END) AS 最小出勤時間
     FROM
         E_人員配置F
     WHERE
         労働時間 > 0
     GROUP BY
          企業CD
         ,社員CD
         ,年月日
 ) MIN_出勤時間
 ON
     E_人員配置F.企業CD = MIN_出勤時間.企業CD
 AND E_人員配置F.社員CD = MIN_出勤時間.社員CD
 AND E_人員配置F.年月日 = MIN_出勤時間.年月日
 WHERE
     E_人員配置F.企業CD = :kigyoCode
 AND E_人員配置F.店舗CD = :tenpoCode_02
 AND (
         ( -- 当日分かつ、日付切替時間跨ぎデータ
                 E_人員配置F.年月日 = :targetDate_05
             AND E_人員配置F.出勤時間 < CASE WHEN E_人員配置F.出勤時間 > :changeOverTime_13
                                             THEN :changeOverTime24p_07
                                             ELSE :changeOverTime_14
                                         END
             AND CASE WHEN E_人員配置F.出勤時間 > :changeOverTime_15
                      THEN :changeOverTime24p_08
                      ELSE :changeOverTime_16
                 END <
                 CASE WHEN E_人員配置F.出勤時間 > CASE WHEN E_人員配置F.退勤時間 = '00:00'
                                                       THEN '24:00'
                                                       ELSE E_人員配置F.退勤時間
                                                 END
                      THEN :replaceSql1
                      ELSE :replaceSql2
                 END
         ) OR ( -- 当日分かつ、退勤時間がログイン時間以上～日付切替時間以下データ
                 E_人員配置F.年月日 = :targetDate_06
             AND :systemTime_23 <= CASE WHEN :systemTime_24 > CASE WHEN E_人員配置F.退勤時間 = '00:00'
                                                                                 THEN '24:00'
                                                                                 ELSE E_人員配置F.退勤時間
                                                                             END
                                               THEN :replaceSql1
                                               ELSE :replaceSql2
                                         END
             AND CASE WHEN :systemTime_25 > CASE WHEN E_人員配置F.退勤時間 = '00:00'
                                                        THEN '24:00'
                                                        ELSE E_人員配置F.退勤時間
                                                   END
                     THEN :replaceSql1
                     ELSE :replaceSql2
                 END <=
                 CASE WHEN :systemTime_26 >= :changeOverTime_17
                      THEN :changeOverTime24p_09
                      ELSE :changeOverTime_18
                 END
         ) OR ( -- 前日分かつ、日付切替時間跨ぎデータ
                 E_人員配置F.年月日 = :yesterday_03
             AND E_人員配置F.出勤時間 < CASE WHEN E_人員配置F.出勤時間 > :changeOverTime_19
                                             THEN :changeOverTime24p_10
                                             ELSE :changeOverTime_20
                                        END
             AND CASE WHEN E_人員配置F.出勤時間 > :changeOverTime_21
                      THEN :changeOverTime24p_11
                      ELSE :changeOverTime_22
                 END <
                 CASE WHEN E_人員配置F.出勤時間 > :systemTime_27
                      THEN :systemTime24p_10
                      ELSE :systemTime_28
                 END
             AND CASE WHEN E_人員配置F.出勤時間 > :systemTime_29
                      THEN :systemTime24p_11
                      ELSE :systemTime_30
                 END <
                 CASE WHEN E_人員配置F.出勤時間 > CASE WHEN E_人員配置F.退勤時間 = '00:00'
                                                       THEN '24:00'
                                                       ELSE E_人員配置F.退勤時間
                                                  END
                     THEN :replaceSql1
                     ELSE :replaceSql2
                 END
         ) OR ( -- 翌日分データ
                 E_人員配置F.年月日 = :tomorrow_02
             AND :changeOverTime_23 <= CASE WHEN :changeOverTime_24 > E_人員配置F.出勤時間
                                                   THEN CONVERT(VARCHAR,CONVERT(INT,LEFT(E_人員配置F.出勤時間, 2)) + 24) + ':' + RIGHT(E_人員配置F.出勤時間, 2)
                                                   ELSE E_人員配置F.出勤時間
                                              END
             AND CASE WHEN :changeOverTime_25 > E_人員配置F.出勤時間
                      THEN CONVERT(VARCHAR,CONVERT(INT,LEFT(E_人員配置F.出勤時間, 2)) + 24) + ':' + RIGHT(E_人員配置F.出勤時間, 2)
                      ELSE E_人員配置F.出勤時間
                 END <
                 CASE WHEN :changeOverTime_26 > :systemTime_31
                      THEN :systemTime24p_12
                      ELSE :systemTime_32
                 END
         )
     )
 AND E_人員配置F.労働時間 > 0
 AND (
     CASE WHEN M_社員.新店舗開始日 > :targetDate_07
             THEN M_社員.店舗CD
             ELSE M_社員.新店舗CD
     END = :tenpoCode_03
     OR (
             M_社員.応援区分 = 1
         AND CASE WHEN M_従業員別応援先店舗.応援先店舗CD IS NOT NULL
                     THEN M_従業員別応援先店舗.応援先店舗CD
                     ELSE :tenpoCode_04
             END = :tenpoCode_05
         )
     )
 ORDER BY
      CASE WHEN
             CASE WHEN M_社員.新店舗開始日 > :targetDate_08
                     THEN M_社員.店舗CD
                     ELSE M_社員.新店舗CD
             END = :tenpoCode_06
         THEN 0
         ELSE 1
      END
     ,CASE WHEN
             CASE WHEN M_社員.新店舗開始日 > :targetDate_09
                     THEN M_社員.店舗CD
                     ELSE M_社員.新店舗CD
             END = :tenpoCode_07
         THEN M_社員.社員区分
         ELSE 1
      END
     ,CASE WHEN
             CASE WHEN M_社員.新店舗開始日 > :targetDate_10
                     THEN M_社員.店舗CD
                     ELSE M_社員.新店舗CD
             END = :tenpoCode_08
         THEN CASE WHEN M_社員.新店舗開始日 > :targetDate_11
                     THEN M_社員.部署CD
                     ELSE M_社員.新部署CD
              END
         ELSE 1
      END
     ,CASE WHEN
             CASE WHEN M_社員.新店舗開始日 > :targetDate_12
                     THEN M_社員.店舗CD
                     ELSE M_社員.新店舗CD
             END = :tenpoCode_09
         THEN M_社員.社員CD
         ELSE 1
      END
     ,CASE WHEN
             CASE WHEN M_社員.新店舗開始日 > :targetDate_13
                     THEN M_社員.店舗CD
                     ELSE M_社員.新店舗CD
             END = :tenpoCode_10
         THEN '0'
         ELSE M_社員.ｶﾅ氏名
     END
sql;
        // SQL置換
        $replaceSql1 = " CASE WHEN E_人員配置F.退勤時間 = '00:00' THEN '48:00' ELSE CONVERT(VARCHAR,CONVERT(INT,LEFT(E_人員配置F.退勤時間, 2)) + 24) + ':' + RIGHT(E_人員配置F.退勤時間, 2) END ";
        $replaceSql2 = " CASE WHEN E_人員配置F.退勤時間 = '00:00' THEN '24:00' ELSE E_人員配置F.退勤時間 END";
        $sql = str_replace(":replaceSql1", $replaceSql1, $sql);
        $sql = str_replace(":replaceSql2", $replaceSql2, $sql);

        // プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $kigyoCode);
        for ($i = 10; $i >= 1; $i--) {
            $stmt->bindStrValue('tenpoCode_' . str_pad((string)$i, 2, "0", STR_PAD_LEFT), $tenpoCode);
        }
        for ($i = 13; $i >= 1; $i--) {
            $stmt->bindStrValue('targetDate_' . str_pad((string)$i, 2, "0", STR_PAD_LEFT), $today);
        }
        for ($i = 32; $i >= 1; $i--) {
            $stmt->bindStrValue('systemTime_' . str_pad((string)$i, 2, "0", STR_PAD_LEFT), $serverTime);
        }
        for ($i = 12; $i >= 1; $i--) {
            $stmt->bindStrValue('systemTime24p_' . str_pad((string)$i, 2, "0", STR_PAD_LEFT), $serverTime24p);
        }
        for ($i = 26; $i >= 1; $i--) {
            $stmt->bindStrValue('changeOverTime_' . str_pad((string)$i, 2, "0", STR_PAD_LEFT), $changeOverTime);
        }
        for ($i = 11; $i >= 1; $i--) {
            $stmt->bindStrValue('changeOverTime24p_' . str_pad((string)$i, 2, "0", STR_PAD_LEFT), $changeOverTime24p);
        }
        $stmt->bindStrValue('yesterday_01', $yesterday);
        $stmt->bindStrValue('yesterday_02', $yesterday);
        $stmt->bindStrValue('yesterday_03', $yesterday);
        $stmt->bindStrValue('tomorrow_01', $tomorrow);
        $stmt->bindStrValue('tomorrow_02', $tomorrow);
        $stmt->bindStrValue('shiftStartTime', $shiftStartTime);

        //SQL実行
        return $stmt->selectArrayData();
    }

# endregion

# region 帳票出力

    /**
     * 企業内の勤怠一覧出力区分の最大のもの（出力する）を取得する
     *
     * @param string $kigyoCode 企業CD
     * @return string 勤怠一覧出力区分
     * @throws AspitDatabaseException
     */
    public function selectOutputReportKubunMaxValue(string $kigyoCode): string
    {
        // SQL構築
        $sql = <<<SQL
SELECT
      MAX(勤怠一覧出力区分) AS 勤怠一覧出力区分
FROM M_ﾀｲﾑﾚｺｰﾀﾞｰ WITH(NOLOCK)
WHERE
    企業CD = :kigyoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);

        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return '0';
        }
    }


    /**
     * PDF保存情報を取得する
     *
     * @param string $execId 処理ID
     * @return array
     * @throws \App\Common\Exception\AspitDatabaseException
     */
    public function selectPdfSaveInfo(string $execId): array
    {
        // SQL構築
        $sql = <<<SQL
SELECT
      処理ｽﾃｰﾀｽ AS StatusCode
     ,保存先ﾌｧｲﾙﾊﾟｽ AS FilePath
     ,ﾌｧｲﾙ名称 AS FileName
FROM L_勤怠実績一覧表_履歴ログ
WHERE
    処理ID = :execId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('execId', $execId);

        //SQL実行
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            return [];
        }
    }
# endregion

}
