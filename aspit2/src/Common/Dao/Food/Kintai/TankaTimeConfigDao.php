<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Dao\Food\Kintai;


//インポート
use App\Common\Exception\AspitDatabaseArgumentException;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Item\AspitItem;
use App\Common\Item\Food\Kintai\TankaTimeConfig;
use App\Common\Utility\DateTimeUtility;
use DateTimeInterface;

/**
 * [TMP_日別店舗別単価時間設定]を扱うためのDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 18.4.3   No.17_001 勤怠大改修PJ（s-682） 新規作成 by 吉村
 * @version  Rev 19.2.15  No.17_001 No.17_088 勤怠大改修PJ_2次 by 力久
 * @version  Rev 23.8.9   V2A9-874 単価時間帯設定適用区分（曜日up）が正しく表示されていない(help-9645) by 末永
 * @version  Rev 24.8.8   V2A9-1102 勤怠共通tmpテーブル作成時リトライ処理見直し by 松本
 */
class TankaTimeConfigDao extends BaseKintaiDao
{
    /**
     * コンストラクタ。
     *
     * @param AspitItem $info Aspit基盤情報。
     */
    public function __construct(AspitItem $info)
    {
        parent::__construct($info);
    }

    /**
     * [TMP_日別店舗別単価時間設定]のレコード削除。
     *
     * @param string $kigyoCode 企業CD
     * @return int 削除行数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteTmpTankaTimeConfig(string $kigyoCode): int
    {
        //SQL生成
        $sql = <<< SQL
DELETE FROM [dbo].[TMP_日別店舗別単価時間設定]
 WHERE [dbo].[TMP_日別店舗別単価時間設定].[企業CD] = :kigyoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        //DELETE発行
        return $stmt->executeSql();
    }

    /**
     * [TMP_日別店舗別単価時間設定]のリスト取得。
     *
     * TODO:削除
     *
     * @param string            $kigyoCode     企業CD
     * @param array             $tenpoCodeList 店舗CDのリスト
     * @param DateTimeInterface $dateFrom      年月日（開始）
     * @param DateTimeInterface $dateTo        年月日（終了）
     * @return array [店舗CD => [年月日 => TankaTimeConfig]]形式の[TMP_日別店舗別単価時間設定]のリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectTmpTankaTimeConfig(string $kigyoCode, array $tenpoCodeList, DateTimeInterface $dateFrom, DateTimeInterface $dateTo): array
    {
        if ($dateFrom > $dateTo) {
            throw new AspitDatabaseArgumentException(strval($dateFrom) . '-' . strval($dateTo));
        }

        if (!$this->selectExistsAllTmpTankaTimeConfig($kigyoCode, $tenpoCodeList, $dateFrom, $dateTo)) {
            try {
                $this->createTmpTankaTimeConfig($kigyoCode, $tenpoCodeList, $dateFrom, $dateTo);
            } catch (AspitDatabaseException $e) {
                // タイムアウトエラーの発生は極めて稀と考えられるため、暫定対応としてスリープ制御は置かずリトライ回数は1回としています。。
                try {
                    //リトライログ出力
                    $this->logger->info('TankaTimeConfigDao->selectTmpTankaTimeConfig：リトライ処理');
                    //１回リトライ
                    $this->createTmpTankaTimeConfig($kigyoCode, $tenpoCodeList, $dateFrom, $dateTo);
                } catch (AspitDatabaseException $e) {
                    $this->logger->error('TankaTimeConfigDao->selectTmpTankaTimeConfig：リトライ処理に失敗しました。');
                    throw new AspitDatabaseException($e->getMessage(), $e->getCode());
                }
            }

        }
        //SQL生成
        $sql = <<< SQL
SELECT
 [店舗CD]
,[年月日]
,[適用区分]
,[適用区分名称]
,[適用区分略称]
,[基本単価UP乗算係数]
,[基本単価UP加算係数]
,[特別単価UP適用]
,[時間帯1_開始時間]
,[時間帯1_単価UP乗算係数]
,[時間帯1_単価UP加算係数]
,[時間帯1_深夜区分]
,[時間帯2_開始時間]
,[時間帯2_単価UP乗算係数]
,[時間帯2_単価UP加算係数]
,[時間帯2_深夜区分]
,[時間帯3_開始時間]
,[時間帯3_単価UP乗算係数]
,[時間帯3_単価UP加算係数]
,[時間帯3_深夜区分]
,[時間帯4_開始時間]
,[時間帯4_単価UP乗算係数]
,[時間帯4_単価UP加算係数]
,[時間帯4_深夜区分]
,[残業UP乗算係数]
,[残業UP加算係数]
 FROM [TMP_日別店舗別単価時間設定] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
 AND [店舗CD] IN (:tenpoCodeList)
 AND [年月日] BETWEEN :dateFrom AND :dateTo
 ORDER BY
 [店舗CD], [年月日]
SQL;
        $tenpoCodeMap = [];
        $parameterList = [];
        foreach ($tenpoCodeList as $idx => $tenpoCode) {
            $parameterKey = 'tenpoCode_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
            $tenpoCodeMap[$parameterKey] = $tenpoCode;
            $parameterList[] = ':' . $parameterKey;
        }
        $sql = str_replace(':tenpoCodeList', implode(',', $parameterList), $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        foreach ($tenpoCodeMap as $key => $value) {
            $stmt->bindIntValue($key, $value);
        }
        $stmt->bindStrValue('dateFrom', $dateFrom->format(DateTimeUtility::DATE));
        $stmt->bindStrValue('dateTo', $dateTo->format(DateTimeUtility::DATE));
        //複数項目取得
        $list = $stmt->selectArrayData();

        $tenpoList = [];
        $tenpoCode = '';
        foreach ($list as $item) {
            if ($tenpoCode !== $item['店舗CD']) {
                $tenpoCode = $item['店舗CD'];
                $tenpoList[$tenpoCode] = [];
            }
            //TankaTimeConfigの配列として詰め替え
            ($tenpoList[$tenpoCode])[$item['年月日']] = new TankaTimeConfig($item);
        }
        return $tenpoList;
    }

    /**
     * [TMP_日別店舗別単価時間設定]の未登録レコード存在チェック処理。
     *
     * @param string            $kigyoCode     企業CD
     * @param array             $tenpoCodeList 店舗CDのリスト
     * @param DateTimeInterface $dateFrom      年月日（開始）
     * @param DateTimeInterface $dateTo        年月日（終了）
     * @return bool 全てレコードが存在する（未登録なし）場合、true
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistsAllTmpTankaTimeConfig(string $kigyoCode, array $tenpoCodeList, DateTimeInterface $dateFrom, DateTimeInterface $dateTo): bool
    {
        //SQL生成
        $sql = <<< SQL
SELECT * FROM [Z_年月日] AS Z_年月日 WITH(NOLOCK)
 CROSS JOIN [M_店舗] AS M_店舗 WITH(NOLOCK)
 WHERE [年月日] BETWEEN :dateFrom AND :dateTo
   AND M_店舗.[企業CD] = :kigyoCode
   AND M_店舗.[店舗CD] IN (:tenpoCodeList)
   AND NOT EXISTS
 (SELECT * FROM [TMP_日別店舗別単価時間設定] AS 単価時間設定 WITH(NOLOCK)
   WHERE 単価時間設定.[企業CD] = M_店舗.[企業CD]
     AND 単価時間設定.[店舗CD] = M_店舗.[店舗CD]
     AND 単価時間設定.[年月日] = Z_年月日.[年月日]
 )
SQL;
        $tenpoCodeMap = [];
        $parameterList = [];
        foreach ($tenpoCodeList as $idx => $tenpoCode) {
            $parameterKey = 'tenpoCode_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
            $tenpoCodeMap[$parameterKey] = $tenpoCode;
            $parameterList[] = ':' . $parameterKey;
        }
        $sql = str_replace(':tenpoCodeList', implode(',', $parameterList), $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        foreach ($tenpoCodeMap as $key => $value) {
            $stmt->bindIntValue($key, $value);
        }
        $stmt->bindStrValue('dateFrom', $dateFrom->format(DateTimeUtility::DATE));
        $stmt->bindStrValue('dateTo', $dateTo->format(DateTimeUtility::DATE));
        //存在チェック
        return !$stmt->selectExistData();
    }


    /**
     * [TMP_日別店舗別単価時間設定]のレコード作成処理。
     *
     * @param string            $kigyoCode     企業CD
     * @param array             $tenpoCodeList 店舗CDのリスト
     * @param DateTimeInterface $dateFrom      年月日（開始）
     * @param DateTimeInterface $dateTo        年月日（終了）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function createTmpTankaTimeConfig(string $kigyoCode, array $tenpoCodeList, DateTimeInterface $dateFrom, DateTimeInterface $dateTo)
    {
        $createDate = (string)date_create()->format(DateTimeUtility::DATE_TIME);

        //対象日付ワークのレコード登録
        $this->insertWorkOfTargetDate($createDate, $dateFrom, $dateTo);

        //対象店舗ワークのレコード登録
        $this->insertWorkOfTargetTenpo($createDate, $kigyoCode, $tenpoCodeList);

        //対象日別設定ワークのレコード登録
        $this->insertWorkOfDailySetting($createDate);

        //企業設定で[TMP_日別店舗別単価時間設定]へレコード登録
        $this->insertTmpTankaTimeConfig_ForKigyo($createDate, $kigyoCode, $tenpoCodeList, $dateFrom, $dateTo);

        //業態単位設定で[TMP_日別店舗別単価時間設定]を上書き
        $this->updateTmpTankaTimeConfig_ForGyotai($createDate, $kigyoCode);

        //ＦＣ設定で[TMP_日別店舗別単価時間設定]を上書き
        $this->updateTmpTankaTimeConfig_ForFC($createDate, $kigyoCode);

        //店舗単位設定で[TMP_日別店舗別単価時間設定]を上書き
        $this->updateTmpTankaTimeConfig_ForTenpo($createDate, $kigyoCode);
    }

    /**
     * 対象日付ワークのレコード登録処理。
     *
     * @param string            $createDate ワーク作成日時
     * @param DateTimeInterface $dateFrom   年月日（開始）
     * @param DateTimeInterface $dateTo     年月日（終了）
     * @return int INSERTレコード数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkOfTargetDate(string $createDate, DateTimeInterface $dateFrom, DateTimeInterface $dateTo): int
    {
        //SQL生成（対象日付ワークの事前レコード削除）
        $sql = <<< SQL
DELETE FROM [dbo].[WM_単価時間設定_対象日付]
 WHERE [dbo].[WM_単価時間設定_対象日付].[AspitID] = :aspitId
   AND [dbo].[WM_単価時間設定_対象日付].[作成日時] = :createDate
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDate', $createDate);
        //DELETE発行
        $stmt->executeSql();

        //SQL生成（対象日付ワークのレコード登録）
        $sql = <<< SQL
INSERT INTO [WM_単価時間設定_対象日付]
([作成日時]
,[AspitID]
,[年月日]
,[月日]
,[曜日区分]
,[祝日フラグ]
,[祝前日フラグ]
)
SELECT
 :createDate AS 作成日時
,:aspitId AS AspitID
,Z_年月日.[年月日]
,RIGHT(Z_年月日.[年月日], 5) AS 月日
,DatePart(WEEKDAY, Z_年月日.[年月日]) AS 曜日区分
,CASE WHEN EXISTS (SELECT * FROM [M_祝祭日] AS M_祝祭日 WHERE M_祝祭日.[年月日] = Z_年月日.[年月日]) THEN 1 ELSE 0 END AS 祝日フラグ
,CASE WHEN EXISTS (SELECT * FROM [M_祝祭日] AS M_祝祭日 WHERE M_祝祭日.[年月日] = CONVERT(VARCHAR, DateAdd(DAY, 1, Z_年月日.[年月日]), 111)) THEN 1 ELSE 0 END AS 祝前日フラグ
 FROM [Z_年月日] AS Z_年月日 WITH(NOLOCK)
 WHERE Z_年月日.[年月日] BETWEEN :dateFrom AND :dateTo
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDate', $createDate);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('dateFrom', $dateFrom->format(DateTimeUtility::DATE));
        $stmt->bindStrValue('dateTo', $dateTo->format(DateTimeUtility::DATE));
        //INSERT発行
        return $stmt->executeSql();
    }

    /**
     * 対象店舗ワークのレコード登録処理。
     *
     * @param string $createDate    ワーク作成日時
     * @param string $kigyoCode     企業CD
     * @param array  $tenpoCodeList 店舗CDのリスト
     * @return int INSERTレコード数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkOfTargetTenpo(string $createDate, string $kigyoCode, array $tenpoCodeList): int
    {
        //SQL生成（対象店舗ワークの事前レコード削除）
        $sql = <<< SQL
DELETE FROM [dbo].[WM_単価時間設定_対象店舗]
 WHERE [dbo].[WM_単価時間設定_対象店舗].[AspitID] = :aspitId
   AND [dbo].[WM_単価時間設定_対象店舗].[作成日時] = :createDate
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDate', $createDate);
        //DELETE発行
        $stmt->executeSql();

        //SQL生成（対象店舗ワークのレコード登録）
        $sql = <<< SQL
INSERT INTO [WM_単価時間設定_対象店舗]
([作成日時]
,[AspitID]
,[企業CD]
,[店舗CD]
,[業態CD]
,[FC企業CD]
)
SELECT
 :createDate AS 作成日時
,:aspitId AS AspitID
,M_店舗.[企業CD]
,M_店舗.[店舗CD]
,M_店舗.[業態CD]
,CASE WHEN M_企業修正.[ＦＣ店舗設定] = 1 THEN M_店舗.[FCｵｰﾅｰ企業CD] ELSE 0 END AS FC企業CD
 FROM [M_店舗] AS M_店舗 WITH(NOLOCK)
 LEFT JOIN [M_企業修正] AS M_企業修正 WITH(NOLOCK)
 ON M_企業修正.[企業CD] = M_店舗.[FCｵｰﾅｰ企業CD]
 WHERE M_店舗.[企業CD] = :kigyoCode
   AND M_店舗.[店舗CD] IN (:tenpoCodeList)
SQL;
        $tenpoCodeMap = [];
        $parameterList = [];
        foreach ($tenpoCodeList as $idx => $tenpoCode) {
            $parameterKey = 'tenpoCode_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
            $tenpoCodeMap[$parameterKey] = $tenpoCode;
            $parameterList[] = ':' . $parameterKey;
        }
        $sql = str_replace(':tenpoCodeList', implode(',', $parameterList), $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDate', $createDate);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        foreach ($tenpoCodeMap as $key => $value) {
            $stmt->bindIntValue($key, $value);
        }
        //INSERT発行
        return $stmt->executeSql();
    }

    /**
     * 対象日別設定ワークのレコード登録処理。
     *
     * @param string $createDate ワーク作成日時
     * @return int INSERTレコード数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkOfDailySetting(string $createDate): int
    {
        //SQL生成（対象日別設定ワークの事前レコード削除）
        $sql = <<< SQL
DELETE FROM [dbo].[WM_単価時間設定_対象日別設定]
 WHERE [dbo].[WM_単価時間設定_対象日別設定].[AspitID] = :aspitId
   AND [dbo].[WM_単価時間設定_対象日別設定].[作成日時] = :createDate
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDate', $createDate);
        //DELETE発行
        $stmt->executeSql();

        //SQL生成（対象日別設定ワークのレコード登録）
        $sql = <<< SQL
INSERT INTO [WM_単価時間設定_対象日別設定]
([作成日時]
,[AspitID]
,[企業CD]
,[業態CD]
,[店舗CD]
,[年月日]
,[優先順位]
,[適用区分]
,[適用区分名称]
,[適用区分略称]
,[基本単価UP乗算係数]
,[基本単価UP加算係数]
,[特別単価UP適用]
,[時間帯1_開始時間]
,[時間帯1_単価UP乗算係数]
,[時間帯1_単価UP加算係数]
,[時間帯1_深夜区分]
,[時間帯2_開始時間]
,[時間帯2_単価UP乗算係数]
,[時間帯2_単価UP加算係数]
,[時間帯2_深夜区分]
,[時間帯3_開始時間]
,[時間帯3_単価UP乗算係数]
,[時間帯3_単価UP加算係数]
,[時間帯3_深夜区分]
,[時間帯4_開始時間]
,[時間帯4_単価UP乗算係数]
,[時間帯4_単価UP加算係数]
,[時間帯4_深夜区分]
,[残業UP乗算係数]
,[残業UP加算係数]
)
SELECT
 対象日付.[作成日時]
,対象日付.[AspitID]
,[M_単価時間設定].[企業CD]
,[M_単価時間設定].[業態CD]
,[M_単価時間設定].[店舗CD]
,対象日付.[年月日]
,[M_単価時間設定].[優先順位]
,[M_単価時間設定].[適用区分]
,[M_単価時間設定].[適用区分名]
,[M_単価時間設定].[適用区分略称]
,CASE WHEN [M_単価時間設定].[基本単価UP設定区分] = 0 THEN 1 ELSE 1 + [M_単価時間設定].[基本単価UP設定] END AS 基本単価UP乗算係数
,CASE WHEN [M_単価時間設定].[基本単価UP設定区分] = 0 THEN [M_単価時間設定].[基本単価UP設定] ELSE 0 END AS 基本単価UP加算係数
,[特定単価UP区分] AS 特別単価UP適用
,[単価1開始時間] AS 時間帯1_開始時間
,CASE WHEN [M_単価時間設定].[単価1UP設定区分] = 0 THEN 1 ELSE 1 + [M_単価時間設定].[単価1UP設定] END AS 時間帯1_単価UP乗算係数
,CASE WHEN [M_単価時間設定].[単価1UP設定区分] = 0 THEN [M_単価時間設定].[単価1UP設定] ELSE 0 END AS 時間帯1_単価UP加算係数
,[深夜区分1] AS 時間帯1_深夜区分
,[単価2開始時間] AS 時間帯2_開始時間
,CASE WHEN [M_単価時間設定].[単価2UP設定区分] = 0 THEN 1 ELSE 1 + [M_単価時間設定].[単価2UP設定] END AS 時間帯2_単価UP乗算係数
,CASE WHEN [M_単価時間設定].[単価2UP設定区分] = 0 THEN [M_単価時間設定].[単価2UP設定] ELSE 0 END AS 時間帯2_単価UP加算係数
,[深夜区分2] AS 時間帯2_深夜区分
,[単価3開始時間] AS 時間帯3_開始時間
,CASE WHEN [M_単価時間設定].[単価3UP設定区分] = 0 THEN 1 ELSE 1 + [M_単価時間設定].[単価3UP設定] END AS 時間帯3_単価UP乗算係数
,CASE WHEN [M_単価時間設定].[単価3UP設定区分] = 0 THEN [M_単価時間設定].[単価3UP設定] ELSE 0 END AS 時間帯3_単価UP加算係数
,[深夜区分3] AS 時間帯3_深夜区分
,[単価4開始時間] AS 時間帯4_開始時間
,CASE WHEN [M_単価時間設定].[単価4UP設定区分] = 0 THEN 1 ELSE 1 + [M_単価時間設定].[単価4UP設定] END AS 時間帯4_単価UP乗算係数
,CASE WHEN [M_単価時間設定].[単価4UP設定区分] = 0 THEN [M_単価時間設定].[単価4UP設定] ELSE 0 END AS 時間帯4_単価UP加算係数
,[深夜区分4] AS 時間帯4_深夜区分
,CASE WHEN [M_単価時間設定].[残業UP設定区分] = 0 THEN 1 ELSE 1 + [M_単価時間設定].[残業UP設定] END AS 残業UP乗算係数
,CASE WHEN [M_単価時間設定].[残業UP設定区分] = 0 THEN [M_単価時間設定].[残業UP設定] ELSE 0 END AS 残業UP加算係数
 FROM [WM_単価時間設定_対象日付] AS 対象日付 WITH(NOLOCK)
 INNER JOIN [M_単価時間設定] WITH(NOLOCK)
    ON EXISTS
       (SELECT * FROM [WM_単価時間設定_対象店舗] AS 対象店舗 WITH(NOLOCK)
         WHERE 対象店舗.[作成日時] = :createDate_1
           AND 対象店舗.[AspitID] = :aspitId_1
           AND
           (
               ([M_単価時間設定].[企業CD] = 対象店舗.[企業CD] AND [M_単価時間設定].[店舗CD] IN (0, 対象店舗.[店舗CD]))
               OR
               ([M_単価時間設定].[企業CD] = 対象店舗.[FC企業CD] AND [M_単価時間設定].[店舗CD] = 0)
           )
       )
   AND ([M_単価時間設定].[適用区分] = 0
        OR
        ([M_単価時間設定].[適用対象期間区分] = 0
         AND
         (
            (対象日付.[曜日区分] = 1 AND [M_単価時間設定].[適用対象日曜] = 1)
            OR
            (対象日付.[曜日区分] = 2 AND [M_単価時間設定].[適用対象月曜] = 1)
            OR
            (対象日付.[曜日区分] = 3 AND [M_単価時間設定].[適用対象火曜] = 1)
            OR
            (対象日付.[曜日区分] = 4 AND [M_単価時間設定].[適用対象水曜] = 1)
            OR
            (対象日付.[曜日区分] = 5 AND [M_単価時間設定].[適用対象木曜] = 1)
            OR
            (対象日付.[曜日区分] = 6 AND [M_単価時間設定].[適用対象金曜] = 1)
            OR
            (対象日付.[曜日区分] = 7 AND [M_単価時間設定].[適用対象土曜] = 1)
            OR
            (対象日付.[祝日フラグ] = 1 AND [M_単価時間設定].[適用対象祝日] = 1)
            OR
            (対象日付.[祝前日フラグ] = 1 AND [M_単価時間設定].[適用対象祝前日] = 1)
         )
        )
        OR
        ([M_単価時間設定].[適用対象期間区分] = 1
         AND EXISTS
         (SELECT * FROM [M_単価時間設定適用期間] WITH(NOLOCK)
           WHERE [M_単価時間設定適用期間].[企業CD] = [M_単価時間設定].[企業CD]
             AND [M_単価時間設定適用期間].[業態CD] = [M_単価時間設定].[業態CD]
             AND [M_単価時間設定適用期間].[店舗CD] = [M_単価時間設定].[店舗CD]
             AND [M_単価時間設定適用期間].[適用区分] = [M_単価時間設定].[適用区分]
             AND (
             -- 日指定かつ年月日
                     (
                         [M_単価時間設定適用期間].[適用範囲区分] = 0
                     AND [M_単価時間設定適用期間].[適用単位区分] = 0
                     AND 対象日付.[年月日] = [M_単価時間設定適用期間].[適用開始日]
                     )
             -- 日指定かつ月日
                  OR (
                         [M_単価時間設定適用期間].[適用範囲区分] = 0
                     AND [M_単価時間設定適用期間].[適用単位区分] = 1
                     AND 対象日付.[月日] = [M_単価時間設定適用期間].[適用開始日]
                     )
             -- 期間指定かつ年月日
                  OR (
                         [M_単価時間設定適用期間].[適用範囲区分] = 1
                     AND [M_単価時間設定適用期間].[適用単位区分] = 0
                     AND (
                                 (
                                         対象日付.[年月日] >= [M_単価時間設定適用期間].[適用開始日]
                                     AND 対象日付.[年月日] <= [M_単価時間設定適用期間].[適用終了日]
                                 )
                         OR (
                                 (
                                         対象日付.[年月日] >= [M_単価時間設定適用期間].[適用開始日]
                                      OR 対象日付.[年月日] <= [M_単価時間設定適用期間].[適用終了日]
                                 )
                             AND [M_単価時間設定適用期間].[適用開始日] > [M_単価時間設定適用期間].[適用終了日]
                            )
                         )
                    )
             -- 期間指定かつ月日
                  OR (
                         [M_単価時間設定適用期間].[適用範囲区分] = 1
                     AND [M_単価時間設定適用期間].[適用単位区分] = 1
                     AND (
                                 (
                                         対象日付.[月日] >= [M_単価時間設定適用期間].[適用開始日]
                                     AND 対象日付.[月日] <= [M_単価時間設定適用期間].[適用終了日]
                                 )
                         OR (
                                 (
                                         対象日付.[月日] >= [M_単価時間設定適用期間].[適用開始日]
                                     OR 対象日付.[月日] <= [M_単価時間設定適用期間].[適用終了日]
                                 )
                             AND [M_単価時間設定適用期間].[適用開始日] > [M_単価時間設定適用期間].[適用終了日]
                            )
                         )
                     )
             )
         )
        )
       )
 WHERE 対象日付.[作成日時] = :createDate_2
 AND 対象日付.[AspitID] = :aspitId_2
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDate_1', $createDate);
        $stmt->bindStrValue('createDate_2', $createDate);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('aspitId_2', $this->getAspitID());
        //INSERT発行
        return $stmt->executeSql();
    }

    /**
     * 企業設定での[TMP_日別店舗別単価時間設定]へレコード登録処理。
     *
     * @param string            $createDate    ワーク作成日時
     * @param string            $kigyoCode     企業CD
     * @param array             $tenpoCodeList 店舗CDのリスト
     * @param DateTimeInterface $dateFrom      年月日（開始）
     * @param DateTimeInterface $dateTo        年月日（終了）
     * @return int INSERTレコード数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertTmpTankaTimeConfig_ForKigyo(string $createDate, string $kigyoCode, array $tenpoCodeList, DateTimeInterface $dateFrom, DateTimeInterface $dateTo): int
    {
        //SQL生成（登録前の事前レコード削除）
        $sql = <<< SQL
DELETE FROM [dbo].[TMP_日別店舗別単価時間設定]
 WHERE [dbo].[TMP_日別店舗別単価時間設定].[企業CD] = :kigyoCode
   AND [dbo].[TMP_日別店舗別単価時間設定].[店舗CD] IN (:tenpoCodeList)
   AND [dbo].[TMP_日別店舗別単価時間設定].[年月日] BETWEEN :dateFrom AND :dateTo
SQL;
        $tenpoCodeMap = [];
        $parameterList = [];
        foreach ($tenpoCodeList as $idx => $tenpoCode) {
            $parameterKey = 'tenpoCode_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
            $tenpoCodeMap[$parameterKey] = $tenpoCode;
            $parameterList[] = ':' . $parameterKey;
        }
        $sql = str_replace(':tenpoCodeList', implode(',', $parameterList), $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        foreach ($tenpoCodeMap as $key => $value) {
            $stmt->bindIntValue($key, $value);
        }
        $stmt->bindStrValue('dateFrom', $dateFrom->format(DateTimeUtility::DATE));
        $stmt->bindStrValue('dateTo', $dateTo->format(DateTimeUtility::DATE));
        //DELETE発行
        $stmt->executeSql();

        //SQL生成（企業設定で[TMP_日別店舗別単価時間設定]へレコード登録）
        $sql = <<< SQL
INSERT INTO [TMP_日別店舗別単価時間設定]
([企業CD]
,[店舗CD]
,[年月日]
,[適用区分]
,[適用区分名称]
,[適用区分略称]
,[設定単位情報]
,[基本単価UP乗算係数]
,[基本単価UP加算係数]
,[特別単価UP適用]
,[時間帯1_開始時間]
,[時間帯1_単価UP乗算係数]
,[時間帯1_単価UP加算係数]
,[時間帯1_深夜区分]
,[時間帯2_開始時間]
,[時間帯2_単価UP乗算係数]
,[時間帯2_単価UP加算係数]
,[時間帯2_深夜区分]
,[時間帯3_開始時間]
,[時間帯3_単価UP乗算係数]
,[時間帯3_単価UP加算係数]
,[時間帯3_深夜区分]
,[時間帯4_開始時間]
,[時間帯4_単価UP乗算係数]
,[時間帯4_単価UP加算係数]
,[時間帯4_深夜区分]
,[残業UP乗算係数]
,[残業UP加算係数]
,[更新日付]
)
SELECT
 対象店舗.[企業CD]
,対象店舗.[店舗CD]
,企業単位設定.[年月日]
,企業単位設定.[適用区分]
,企業単位設定.[適用区分名称]
,企業単位設定.[適用区分略称]
,'企業設定' AS 設定単位情報
,企業単位設定.[基本単価UP乗算係数]
,企業単位設定.[基本単価UP加算係数]
,企業単位設定.[特別単価UP適用]
,企業単位設定.[時間帯1_開始時間]
,企業単位設定.[時間帯1_単価UP乗算係数]
,企業単位設定.[時間帯1_単価UP加算係数]
,企業単位設定.[時間帯1_深夜区分]
,企業単位設定.[時間帯2_開始時間]
,企業単位設定.[時間帯2_単価UP乗算係数]
,企業単位設定.[時間帯2_単価UP加算係数]
,企業単位設定.[時間帯2_深夜区分]
,企業単位設定.[時間帯3_開始時間]
,企業単位設定.[時間帯3_単価UP乗算係数]
,企業単位設定.[時間帯3_単価UP加算係数]
,企業単位設定.[時間帯3_深夜区分]
,企業単位設定.[時間帯4_開始時間]
,企業単位設定.[時間帯4_単価UP乗算係数]
,企業単位設定.[時間帯4_単価UP加算係数]
,企業単位設定.[時間帯4_深夜区分]
,企業単位設定.[残業UP乗算係数]
,企業単位設定.[残業UP加算係数]
,対象店舗.[作成日時] AS [更新日付]
 FROM [WM_単価時間設定_対象店舗] AS 対象店舗 WITH(NOLOCK)
 INNER JOIN
(SELECT
 対象日別設定.[企業CD]
,対象日別設定.[年月日]
,対象日別設定.[適用区分]
,対象日別設定.[適用区分名称]
,対象日別設定.[適用区分略称]
,対象日別設定.[基本単価UP乗算係数]
,対象日別設定.[基本単価UP加算係数]
,対象日別設定.[特別単価UP適用]
,対象日別設定.[時間帯1_開始時間]
,対象日別設定.[時間帯1_単価UP乗算係数]
,対象日別設定.[時間帯1_単価UP加算係数]
,対象日別設定.[時間帯1_深夜区分]
,対象日別設定.[時間帯2_開始時間]
,対象日別設定.[時間帯2_単価UP乗算係数]
,対象日別設定.[時間帯2_単価UP加算係数]
,対象日別設定.[時間帯2_深夜区分]
,対象日別設定.[時間帯3_開始時間]
,対象日別設定.[時間帯3_単価UP乗算係数]
,対象日別設定.[時間帯3_単価UP加算係数]
,対象日別設定.[時間帯3_深夜区分]
,対象日別設定.[時間帯4_開始時間]
,対象日別設定.[時間帯4_単価UP乗算係数]
,対象日別設定.[時間帯4_単価UP加算係数]
,対象日別設定.[時間帯4_深夜区分]
,対象日別設定.[残業UP乗算係数]
,対象日別設定.[残業UP加算係数]
,RANK() OVER (PARTITION BY 対象日別設定.[企業CD],対象日別設定.[年月日] ORDER BY 対象日別設定.[優先順位], 対象日別設定.[適用区分] DESC) AS ランク
 FROM [WM_単価時間設定_対象日別設定] AS 対象日別設定 WITH(NOLOCK)
 WHERE 対象日別設定.[作成日時] = :createDate_1
 AND 対象日別設定.[AspitID] = :aspitId_1
 AND 対象日別設定.[企業CD] = :kigyoCode
 AND 対象日別設定.[業態CD] = 0
 AND 対象日別設定.[店舗CD] = 0
) AS 企業単位設定
 ON 企業単位設定.[企業CD] = 対象店舗.[企業CD]
 AND 企業単位設定.ランク = 1
 WHERE 対象店舗.[作成日時] = :createDate_2
 AND 対象店舗.[AspitID] = :aspitId_2
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDate_1', $createDate);
        $stmt->bindStrValue('createDate_2', $createDate);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('aspitId_2', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        //INSERT発行
        return $stmt->executeSql();
    }

    /**
     * 業態設定での[TMP_日別店舗別単価時間設定]へレコード更新処理。
     *
     * @param string $createDate ワーク作成日時
     * @param string $kigyoCode  企業CD
     * @return int UPDATEレコード数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateTmpTankaTimeConfig_ForGyotai(string $createDate, string $kigyoCode)
    {
        //SQL生成（業態設定で[TMP_日別店舗別単価時間設定]へレコード登録）
        $sql = <<< SQL
UPDATE [TMP_日別店舗別単価時間設定] SET
 [適用区分] = TMP.[適用区分]
,[適用区分名称] = TMP.[適用区分名称]
,[適用区分略称] = TMP.[適用区分略称]
,[設定単位情報] = '業態設定' + CONVERT(VARCHAR, TMP.[業態CD])
,[基本単価UP乗算係数] = TMP.[基本単価UP乗算係数]
,[基本単価UP加算係数] = TMP.[基本単価UP加算係数]
,[特別単価UP適用] = TMP.[特別単価UP適用]
,[時間帯1_開始時間] = TMP.[時間帯1_開始時間]
,[時間帯1_単価UP乗算係数] = TMP.[時間帯1_単価UP乗算係数]
,[時間帯1_単価UP加算係数] = TMP.[時間帯1_単価UP加算係数]
,[時間帯1_深夜区分] = TMP.[時間帯1_深夜区分]
,[時間帯2_開始時間] = TMP.[時間帯2_開始時間]
,[時間帯2_単価UP乗算係数] = TMP.[時間帯2_単価UP乗算係数]
,[時間帯2_単価UP加算係数] = TMP.[時間帯2_単価UP加算係数]
,[時間帯2_深夜区分] = TMP.[時間帯2_深夜区分]
,[時間帯3_開始時間] = TMP.[時間帯3_開始時間]
,[時間帯3_単価UP乗算係数] = TMP.[時間帯3_単価UP乗算係数]
,[時間帯3_単価UP加算係数] = TMP.[時間帯3_単価UP加算係数]
,[時間帯3_深夜区分] = TMP.[時間帯3_深夜区分]
,[時間帯4_開始時間] = TMP.[時間帯4_開始時間]
,[時間帯4_単価UP乗算係数] = TMP.[時間帯4_単価UP乗算係数]
,[時間帯4_単価UP加算係数] = TMP.[時間帯4_単価UP加算係数]
,[時間帯4_深夜区分] = TMP.[時間帯4_深夜区分]
,[残業UP乗算係数] = TMP.[残業UP乗算係数]
,[残業UP加算係数] = TMP.[残業UP加算係数]
,[更新日付] = TMP.[作成日時]
 FROM
(SELECT
 対象店舗.[企業CD]
,対象店舗.[店舗CD]
,業態単位設定.[業態CD]
,業態単位設定.[年月日]
,業態単位設定.[適用区分]
,業態単位設定.[適用区分名称]
,業態単位設定.[適用区分略称]
,業態単位設定.[基本単価UP乗算係数]
,業態単位設定.[基本単価UP加算係数]
,業態単位設定.[特別単価UP適用]
,業態単位設定.[時間帯1_開始時間]
,業態単位設定.[時間帯1_単価UP乗算係数]
,業態単位設定.[時間帯1_単価UP加算係数]
,業態単位設定.[時間帯1_深夜区分]
,業態単位設定.[時間帯2_開始時間]
,業態単位設定.[時間帯2_単価UP乗算係数]
,業態単位設定.[時間帯2_単価UP加算係数]
,業態単位設定.[時間帯2_深夜区分]
,業態単位設定.[時間帯3_開始時間]
,業態単位設定.[時間帯3_単価UP乗算係数]
,業態単位設定.[時間帯3_単価UP加算係数]
,業態単位設定.[時間帯3_深夜区分]
,業態単位設定.[時間帯4_開始時間]
,業態単位設定.[時間帯4_単価UP乗算係数]
,業態単位設定.[時間帯4_単価UP加算係数]
,業態単位設定.[時間帯4_深夜区分]
,業態単位設定.[残業UP乗算係数]
,業態単位設定.[残業UP加算係数]
,対象店舗.[作成日時]
 FROM [WM_単価時間設定_対象店舗] AS 対象店舗 WITH(NOLOCK)
 INNER JOIN
(SELECT
 対象日別設定.[企業CD]
,対象日別設定.[業態CD]
,対象日別設定.[年月日]
,対象日別設定.[適用区分]
,対象日別設定.[適用区分名称]
,対象日別設定.[適用区分略称]
,対象日別設定.[基本単価UP乗算係数]
,対象日別設定.[基本単価UP加算係数]
,対象日別設定.[特別単価UP適用]
,対象日別設定.[時間帯1_開始時間]
,対象日別設定.[時間帯1_単価UP乗算係数]
,対象日別設定.[時間帯1_単価UP加算係数]
,対象日別設定.[時間帯1_深夜区分]
,対象日別設定.[時間帯2_開始時間]
,対象日別設定.[時間帯2_単価UP乗算係数]
,対象日別設定.[時間帯2_単価UP加算係数]
,対象日別設定.[時間帯2_深夜区分]
,対象日別設定.[時間帯3_開始時間]
,対象日別設定.[時間帯3_単価UP乗算係数]
,対象日別設定.[時間帯3_単価UP加算係数]
,対象日別設定.[時間帯3_深夜区分]
,対象日別設定.[時間帯4_開始時間]
,対象日別設定.[時間帯4_単価UP乗算係数]
,対象日別設定.[時間帯4_単価UP加算係数]
,対象日別設定.[時間帯4_深夜区分]
,対象日別設定.[残業UP乗算係数]
,対象日別設定.[残業UP加算係数]
,RANK() OVER (PARTITION BY 対象日別設定.[企業CD],対象日別設定.[業態CD],対象日別設定.[年月日] ORDER BY 対象日別設定.[優先順位], 対象日別設定.[適用区分] DESC) AS ランク
 FROM [WM_単価時間設定_対象日別設定] AS 対象日別設定 WITH(NOLOCK)
 WHERE 対象日別設定.[作成日時] = :createDate_1
 AND 対象日別設定.[AspitID] = :aspitId_1
 AND 対象日別設定.[企業CD] = :kigyoCode
 AND 対象日別設定.[業態CD] > 0
 AND 対象日別設定.[店舗CD] = 0
) AS 業態単位設定
 ON 業態単位設定.[企業CD] = 対象店舗.[企業CD]
 AND 業態単位設定.[業態CD] = 対象店舗.[業態CD]
 AND 業態単位設定.ランク = 1
 WHERE 対象店舗.[作成日時] = :createDate_2
 AND 対象店舗.[AspitID] = :aspitId_2
) AS TMP
 WHERE [TMP_日別店舗別単価時間設定].[企業CD] = TMP.[企業CD]
   AND [TMP_日別店舗別単価時間設定].[店舗CD] = TMP.[店舗CD]
   AND [TMP_日別店舗別単価時間設定].[年月日] = TMP.[年月日]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDate_1', $createDate);
        $stmt->bindStrValue('createDate_2', $createDate);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('aspitId_2', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        //UPDATE発行
        return $stmt->executeSql();
    }

    /**
     * ＦＣ設定での[TMP_日別店舗別単価時間設定]へレコード更新処理。
     *
     * @param string $createDate ワーク作成日時
     * @param string $kigyoCode  企業CD
     * @return int UPDATEレコード数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateTmpTankaTimeConfig_ForFC(string $createDate, string $kigyoCode)
    {
        //SQL生成（ＦＣ単位設定で[TMP_日別店舗別単価時間設定]へレコード登録）
        $sql = <<< SQL
UPDATE [TMP_日別店舗別単価時間設定] SET
 [適用区分] = TMP.[適用区分]
,[適用区分名称] = TMP.[適用区分名称]
,[適用区分略称] = TMP.[適用区分略称]
,[設定単位情報] = 'ＦＣ' + CONVERT(VARCHAR, TMP.[FC企業CD])
,[基本単価UP乗算係数] = TMP.[基本単価UP乗算係数]
,[基本単価UP加算係数] = TMP.[基本単価UP加算係数]
,[特別単価UP適用] = TMP.[特別単価UP適用]
,[時間帯1_開始時間] = TMP.[時間帯1_開始時間]
,[時間帯1_単価UP乗算係数] = TMP.[時間帯1_単価UP乗算係数]
,[時間帯1_単価UP加算係数] = TMP.[時間帯1_単価UP加算係数]
,[時間帯1_深夜区分] = TMP.[時間帯1_深夜区分]
,[時間帯2_開始時間] = TMP.[時間帯2_開始時間]
,[時間帯2_単価UP乗算係数] = TMP.[時間帯2_単価UP乗算係数]
,[時間帯2_単価UP加算係数] = TMP.[時間帯2_単価UP加算係数]
,[時間帯2_深夜区分] = TMP.[時間帯2_深夜区分]
,[時間帯3_開始時間] = TMP.[時間帯3_開始時間]
,[時間帯3_単価UP乗算係数] = TMP.[時間帯3_単価UP乗算係数]
,[時間帯3_単価UP加算係数] = TMP.[時間帯3_単価UP加算係数]
,[時間帯3_深夜区分] = TMP.[時間帯3_深夜区分]
,[時間帯4_開始時間] = TMP.[時間帯4_開始時間]
,[時間帯4_単価UP乗算係数] = TMP.[時間帯4_単価UP乗算係数]
,[時間帯4_単価UP加算係数] = TMP.[時間帯4_単価UP加算係数]
,[時間帯4_深夜区分] = TMP.[時間帯4_深夜区分]
,[残業UP乗算係数] = TMP.[残業UP乗算係数]
,[残業UP加算係数] = TMP.[残業UP加算係数]
,[更新日付] = TMP.[作成日時]
 FROM
(SELECT
 対象店舗.[企業CD]
,対象店舗.[店舗CD]
,対象店舗.[FC企業CD]
,ＦＣ単位設定.[年月日]
,ＦＣ単位設定.[適用区分]
,ＦＣ単位設定.[適用区分名称]
,ＦＣ単位設定.[適用区分略称]
,ＦＣ単位設定.[基本単価UP乗算係数]
,ＦＣ単位設定.[基本単価UP加算係数]
,ＦＣ単位設定.[特別単価UP適用]
,ＦＣ単位設定.[時間帯1_開始時間]
,ＦＣ単位設定.[時間帯1_単価UP乗算係数]
,ＦＣ単位設定.[時間帯1_単価UP加算係数]
,ＦＣ単位設定.[時間帯1_深夜区分]
,ＦＣ単位設定.[時間帯2_開始時間]
,ＦＣ単位設定.[時間帯2_単価UP乗算係数]
,ＦＣ単位設定.[時間帯2_単価UP加算係数]
,ＦＣ単位設定.[時間帯2_深夜区分]
,ＦＣ単位設定.[時間帯3_開始時間]
,ＦＣ単位設定.[時間帯3_単価UP乗算係数]
,ＦＣ単位設定.[時間帯3_単価UP加算係数]
,ＦＣ単位設定.[時間帯3_深夜区分]
,ＦＣ単位設定.[時間帯4_開始時間]
,ＦＣ単位設定.[時間帯4_単価UP乗算係数]
,ＦＣ単位設定.[時間帯4_単価UP加算係数]
,ＦＣ単位設定.[時間帯4_深夜区分]
,ＦＣ単位設定.[残業UP乗算係数]
,ＦＣ単位設定.[残業UP加算係数]
,対象店舗.[作成日時]
 FROM [WM_単価時間設定_対象店舗] AS 対象店舗 WITH(NOLOCK)
 INNER JOIN
(SELECT
 対象日別設定.[企業CD]
,対象日別設定.[業態CD]
,対象日別設定.[年月日]
,対象日別設定.[適用区分]
,対象日別設定.[適用区分名称]
,対象日別設定.[適用区分略称]
,対象日別設定.[基本単価UP乗算係数]
,対象日別設定.[基本単価UP加算係数]
,対象日別設定.[特別単価UP適用]
,対象日別設定.[時間帯1_開始時間]
,対象日別設定.[時間帯1_単価UP乗算係数]
,対象日別設定.[時間帯1_単価UP加算係数]
,対象日別設定.[時間帯1_深夜区分]
,対象日別設定.[時間帯2_開始時間]
,対象日別設定.[時間帯2_単価UP乗算係数]
,対象日別設定.[時間帯2_単価UP加算係数]
,対象日別設定.[時間帯2_深夜区分]
,対象日別設定.[時間帯3_開始時間]
,対象日別設定.[時間帯3_単価UP乗算係数]
,対象日別設定.[時間帯3_単価UP加算係数]
,対象日別設定.[時間帯3_深夜区分]
,対象日別設定.[時間帯4_開始時間]
,対象日別設定.[時間帯4_単価UP乗算係数]
,対象日別設定.[時間帯4_単価UP加算係数]
,対象日別設定.[時間帯4_深夜区分]
,対象日別設定.[残業UP乗算係数]
,対象日別設定.[残業UP加算係数]
,RANK() OVER (PARTITION BY 対象日別設定.[企業CD],対象日別設定.[年月日] ORDER BY 対象日別設定.[優先順位], 対象日別設定.[適用区分] DESC) AS ランク
 FROM [WM_単価時間設定_対象日別設定] AS 対象日別設定 WITH(NOLOCK)
 WHERE 対象日別設定.[作成日時] = :createDate_1
 AND 対象日別設定.[AspitID] = :aspitId_1
 AND 対象日別設定.[企業CD] <> :kigyoCode
 AND 対象日別設定.[業態CD] = 0
 AND 対象日別設定.[店舗CD] = 0
) AS ＦＣ単位設定
 ON ＦＣ単位設定.[企業CD] = 対象店舗.[FC企業CD]
 AND ＦＣ単位設定.ランク = 1
 WHERE 対象店舗.[作成日時] = :createDate_2
 AND 対象店舗.[AspitID] = :aspitId_2
) AS TMP
 WHERE [TMP_日別店舗別単価時間設定].[企業CD] = TMP.[企業CD]
   AND [TMP_日別店舗別単価時間設定].[店舗CD] = TMP.[店舗CD]
   AND [TMP_日別店舗別単価時間設定].[年月日] = TMP.[年月日]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDate_1', $createDate);
        $stmt->bindStrValue('createDate_2', $createDate);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('aspitId_2', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        //UPDATE発行
        return $stmt->executeSql();
    }

    /**
     * 店舗設定での[TMP_日別店舗別単価時間設定]へレコード更新処理。
     *
     * @param string $createDate ワーク作成日時
     * @param string $kigyoCode  企業CD
     * @return int UPDATEレコード数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateTmpTankaTimeConfig_ForTenpo(string $createDate, string $kigyoCode)
    {
        //SQL生成（店舗設定で[TMP_日別店舗別単価時間設定]へレコード登録）
        $sql = <<< SQL
UPDATE [TMP_日別店舗別単価時間設定] SET
 [適用区分] = TMP.[適用区分]
,[適用区分名称] = TMP.[適用区分名称]
,[適用区分略称] = TMP.[適用区分略称]
,[設定単位情報] = '店舗設定' + CONVERT(VARCHAR, TMP.[店舗CD])
,[基本単価UP乗算係数] = TMP.[基本単価UP乗算係数]
,[基本単価UP加算係数] = TMP.[基本単価UP加算係数]
,[特別単価UP適用] = TMP.[特別単価UP適用]
,[時間帯1_開始時間] = TMP.[時間帯1_開始時間]
,[時間帯1_単価UP乗算係数] = TMP.[時間帯1_単価UP乗算係数]
,[時間帯1_単価UP加算係数] = TMP.[時間帯1_単価UP加算係数]
,[時間帯1_深夜区分] = TMP.[時間帯1_深夜区分]
,[時間帯2_開始時間] = TMP.[時間帯2_開始時間]
,[時間帯2_単価UP乗算係数] = TMP.[時間帯2_単価UP乗算係数]
,[時間帯2_単価UP加算係数] = TMP.[時間帯2_単価UP加算係数]
,[時間帯2_深夜区分] = TMP.[時間帯2_深夜区分]
,[時間帯3_開始時間] = TMP.[時間帯3_開始時間]
,[時間帯3_単価UP乗算係数] = TMP.[時間帯3_単価UP乗算係数]
,[時間帯3_単価UP加算係数] = TMP.[時間帯3_単価UP加算係数]
,[時間帯3_深夜区分] = TMP.[時間帯3_深夜区分]
,[時間帯4_開始時間] = TMP.[時間帯4_開始時間]
,[時間帯4_単価UP乗算係数] = TMP.[時間帯4_単価UP乗算係数]
,[時間帯4_単価UP加算係数] = TMP.[時間帯4_単価UP加算係数]
,[時間帯4_深夜区分] = TMP.[時間帯4_深夜区分]
,[残業UP乗算係数] = TMP.[残業UP乗算係数]
,[残業UP加算係数] = TMP.[残業UP加算係数]
,[更新日付] = TMP.[作成日時]
 FROM
(SELECT
 対象店舗.[企業CD]
,対象店舗.[店舗CD]
,店舗単位設定.[年月日]
,店舗単位設定.[適用区分]
,店舗単位設定.[適用区分名称]
,店舗単位設定.[適用区分略称]
,店舗単位設定.[基本単価UP乗算係数]
,店舗単位設定.[基本単価UP加算係数]
,店舗単位設定.[特別単価UP適用]
,店舗単位設定.[時間帯1_開始時間]
,店舗単位設定.[時間帯1_単価UP乗算係数]
,店舗単位設定.[時間帯1_単価UP加算係数]
,店舗単位設定.[時間帯1_深夜区分]
,店舗単位設定.[時間帯2_開始時間]
,店舗単位設定.[時間帯2_単価UP乗算係数]
,店舗単位設定.[時間帯2_単価UP加算係数]
,店舗単位設定.[時間帯2_深夜区分]
,店舗単位設定.[時間帯3_開始時間]
,店舗単位設定.[時間帯3_単価UP乗算係数]
,店舗単位設定.[時間帯3_単価UP加算係数]
,店舗単位設定.[時間帯3_深夜区分]
,店舗単位設定.[時間帯4_開始時間]
,店舗単位設定.[時間帯4_単価UP乗算係数]
,店舗単位設定.[時間帯4_単価UP加算係数]
,店舗単位設定.[時間帯4_深夜区分]
,店舗単位設定.[残業UP乗算係数]
,店舗単位設定.[残業UP加算係数]
,対象店舗.[作成日時]
 FROM [WM_単価時間設定_対象店舗] AS 対象店舗 WITH(NOLOCK)
 INNER JOIN
(SELECT
 対象日別設定.[企業CD]
,対象日別設定.[店舗CD]
,対象日別設定.[年月日]
,対象日別設定.[適用区分]
,対象日別設定.[適用区分名称]
,対象日別設定.[適用区分略称]
,対象日別設定.[基本単価UP乗算係数]
,対象日別設定.[基本単価UP加算係数]
,対象日別設定.[特別単価UP適用]
,対象日別設定.[時間帯1_開始時間]
,対象日別設定.[時間帯1_単価UP乗算係数]
,対象日別設定.[時間帯1_単価UP加算係数]
,対象日別設定.[時間帯1_深夜区分]
,対象日別設定.[時間帯2_開始時間]
,対象日別設定.[時間帯2_単価UP乗算係数]
,対象日別設定.[時間帯2_単価UP加算係数]
,対象日別設定.[時間帯2_深夜区分]
,対象日別設定.[時間帯3_開始時間]
,対象日別設定.[時間帯3_単価UP乗算係数]
,対象日別設定.[時間帯3_単価UP加算係数]
,対象日別設定.[時間帯3_深夜区分]
,対象日別設定.[時間帯4_開始時間]
,対象日別設定.[時間帯4_単価UP乗算係数]
,対象日別設定.[時間帯4_単価UP加算係数]
,対象日別設定.[時間帯4_深夜区分]
,対象日別設定.[残業UP乗算係数]
,対象日別設定.[残業UP加算係数]
,RANK() OVER (PARTITION BY 対象日別設定.[企業CD],対象日別設定.[店舗CD],対象日別設定.[年月日] ORDER BY 対象日別設定.[優先順位], 対象日別設定.[適用区分] DESC) AS ランク
 FROM [WM_単価時間設定_対象日別設定] AS 対象日別設定 WITH(NOLOCK)
 WHERE 対象日別設定.[作成日時] = :createDate_1
 AND 対象日別設定.[AspitID] = :aspitId_1
 AND 対象日別設定.[企業CD] = :kigyoCode
 AND 対象日別設定.[業態CD] = 0
 AND 対象日別設定.[店舗CD] > 0
) AS 店舗単位設定
 ON 店舗単位設定.[企業CD] = 対象店舗.[企業CD]
 AND 店舗単位設定.[店舗CD] = 対象店舗.[店舗CD]
 AND 店舗単位設定.ランク = 1
 WHERE 対象店舗.[作成日時] = :createDate_2
 AND 対象店舗.[AspitID] = :aspitId_2
) AS TMP
 WHERE [TMP_日別店舗別単価時間設定].[企業CD] = TMP.[企業CD]
   AND [TMP_日別店舗別単価時間設定].[店舗CD] = TMP.[店舗CD]
   AND [TMP_日別店舗別単価時間設定].[年月日] = TMP.[年月日]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDate_1', $createDate);
        $stmt->bindStrValue('createDate_2', $createDate);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('aspitId_2', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        //UPDATE発行
        return $stmt->executeSql();
    }
}
