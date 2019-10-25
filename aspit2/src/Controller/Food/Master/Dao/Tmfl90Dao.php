<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;


/**
 * 「セキュリティ設定（画面使用権限管理）」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 19.3.20  No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 吉村み
 */
class Tmfl90Dao extends BaseAspitFoodDao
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
     * [MNT_画面使用権限_画面一覧]存在チェック処理。
     *
     * @return bool 存在する場合、true
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectExistScreenListData(): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT * 
FROM MNT_画面使用権限_画面一覧 WITH(NOLOCK)
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * [WM_画面使用権限_パスワード]削除処理。
     *
     * @param string $createDateTime 作成日時
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteWorkPasswordDataList(string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM dbo.WM_画面使用権限_パスワード
WHERE
  dbo.WM_画面使用権限_パスワード.AspitID = :aspitId
  AND dbo.WM_画面使用権限_パスワード.作成日時 = :createDateTime
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        //DELETE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [WM_画面使用権限_パスワード]登録処理。
     *
     * @param array $criteria 検索条件
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function insertWorkPasswordDataList(array $criteria): int
    {
        //条件の詳細確認
        //・企業CD
        $criteria['kigyo'] = ctype_digit($criteria['kigyo']) ? (int)$criteria['kigyo'] : 0;
        //・店舗コード（From・To）
        $criteria['tenpoCodeFrom'] = ctype_digit($criteria['tenpoCodeFrom']) ? (int)$criteria['tenpoCodeFrom'] : 0;
        $criteria['tenpoCodeTo'] = ctype_digit($criteria['tenpoCodeTo']) ? (int)$criteria['tenpoCodeTo'] : 9999;

        //SQL構築
        $sql = <<<SQL
INSERT INTO WM_画面使用権限_パスワード (
作成日時
,AspitID
,企業CD
,店舗CD
,パスワード
,店舗名称
,機能設定
)
SELECT DISTINCT
:createDateTime 作成日時
,:aspitId AspitID
,店舗.[企業CD]
,店舗.[店舗CD]
,ISNULL(M_画面使用権限_パスワード.パスワード, '') パスワード
,店舗.[店舗名称]
,CASE WHEN M_画面使用権限_店舗画面管理.企業CD IS NULL THEN 0 ELSE 1 END 機能設定
FROM (
  SELECT
   [M_店舗].[企業CD]
  ,[M_店舗].[店舗CD]
  ,抽出店舗.[店舗名称]
   FROM [M_店舗] WITH(NOLOCK)
   INNER JOIN 
   (SELECT 0 AS 企業CD, 0 AS 店舗CD, 0 AS 店舗区分, '' AS 店舗名称, 0 AS ソート用企業) AS 抽出店舗
   ON 抽出店舗.[企業CD] = [M_店舗].[企業CD]
   AND 抽出店舗.[店舗CD] = [M_店舗].[店舗CD]
   UNION
   SELECT
   :kigyoCode_2 企業CD
  ,0 店舗CD
  ,'店舗共通' 店舗名称
 ) 店舗
 LEFT JOIN M_画面使用権限_パスワード WITH(NOLOCK)
 ON M_画面使用権限_パスワード.[企業CD] = 店舗.[企業CD]
 AND M_画面使用権限_パスワード.[店舗CD] = 店舗.[店舗CD]
 LEFT JOIN M_画面使用権限_店舗画面管理 WITH(NOLOCK)
 ON M_画面使用権限_店舗画面管理.[企業CD] = 店舗.[企業CD]
 AND M_画面使用権限_店舗画面管理.[店舗CD] = 店舗.[店舗CD] 
 WHERE (店舗.[店舗CD] BETWEEN :tenpoCodeFrom AND :tenpoCodeTo 
 AND 店舗.[企業CD] = :kigyoCode_1
 AND M_画面使用権限_パスワード.企業CD IS NULL
 AND M_画面使用権限_店舗画面管理.企業CD IS NULL
 )
 OR 店舗.[店舗CD] = 0
SQL;

        $search = '(SELECT 0 AS 企業CD, 0 AS 店舗CD, 0 AS 店舗区分, \'\' AS 店舗名称, 0 AS ソート用企業) AS 抽出店舗';
        $replace = '(' . $this->getSelectedTenpoSubQuery_kigyo($criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix') . ') AS 抽出店舗';
        $sql = str_replace($search, $replace, $sql);
        //企業CD
        if ($criteria['kigyo'] === 0) {
            $sql = str_replace(' AND 店舗.[企業CD] = :kigyoCode_1', '', $sql);
        }
        //店舗CD
        if (!in_array('0', $criteria['tenpo'], true)) {
            //選択店舗
            $parameterList = [];
            for ($idx = 0; $idx < count($criteria['tenpo']); $idx++) {
                $parameterList[] = ':tenpoCode_' . $idx;
            }
            $sql = str_replace('店舗.[店舗CD] BETWEEN :tenpoCodeFrom AND :tenpoCodeTo', 'RIGHT(\'00000000\' + CONVERT(VARCHAR,店舗.[企業CD]),8) + RIGHT(\'0000\' + CONVERT(VARCHAR,店舗.[店舗CD]),4) IN (' . implode(',', $parameterList) . ')', $sql);
        }
        //パスワード設定
        switch ($criteria['existsFilter_Password']) {
            case ExistsFilter::EXISTS:
                //パスワード設定：設定済
                $sql = str_replace(' AND M_画面使用権限_パスワード.企業CD IS NULL', ' AND M_画面使用権限_パスワード.企業CD IS NOT NULL', $sql);
                break;
            case ExistsFilter::NOT_EXISTS:
                //パスワード設定：未設定
                break;
            default:
                //パスワード設定：全て
                $sql = str_replace(' AND M_画面使用権限_パスワード.企業CD IS NULL', '', $sql);
                break;
        }
        //機能設定
        switch ($criteria['existsFilter_Program']) {
            case ExistsFilter::EXISTS:
                //機能設定：設定済
                $sql = str_replace(' AND M_画面使用権限_店舗画面管理.企業CD IS NULL', ' AND M_画面使用権限_店舗画面管理.企業CD IS NOT NULL', $sql);
                break;
            case ExistsFilter::NOT_EXISTS:
                //機能設定：未設定
                break;
            default:
                //機能設定：全て
                $sql = str_replace(' AND M_画面使用権限_店舗画面管理.企業CD IS NULL', '', $sql);
                break;
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $this->bindSelectedTenpoValue($stmt, $criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix');
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $criteria['createDateTime']);
        //企業CD
        if ($criteria['kigyo'] !== 0) {
            $stmt->bindIntValue('kigyoCode_1', $criteria['kigyo']);
        }
        if ($criteria['kigyo'] === 0) {
            $stmt->bindIntValue('kigyoCode_2', $this->getAspitSession()->workComCode());
        } else {
            $stmt->bindIntValue('kigyoCode_2', $criteria['kigyo']);
        }
        //店舗CD
        if (in_array('0', $criteria['tenpo'], true)) {
            //全ての店舗
            $stmt->bindIntValue('tenpoCodeFrom', $criteria['tenpoCodeFrom']);
            $stmt->bindIntValue('tenpoCodeTo', $criteria['tenpoCodeTo']);
        } else {
            //選択店舗
            for ($idx = 0; $idx < count($criteria['tenpo']); $idx++) {
                $parameter = ':tenpoCode_' . $idx;
                $stmt->bindStrValue($parameter, $criteria['tenpo'][$idx]);
            }
        }
        //INSERT実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [WM_画面使用権限_パスワード]更新処理。
     * 明細ページ遷移時、[WM_画面使用権限_パスワード].[パスワード]を更新
     *
     * @param string $kigyoCode      企業CD
     * @param string $tenpoCode      店舗CD
     * @param string $password       パスワード
     * @param string $createDateTime 作成日時
     * @return int
     * @throws AspitDatabaseException
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function updateWorkPasswordDataList(string $kigyoCode, string $tenpoCode, string $password, string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE WM_画面使用権限_パスワード
SET
  パスワード = :password
WHERE
  AspitID = :aspitId 
  AND 作成日時 = :createDateTime
  AND 企業CD = :kigyoCode
  AND 店舗CD = :tenpoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('password', $password);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        //UPDATE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [WM_画面使用権限_パスワード]取得処理。
     *
     * @param PagingItem $pagingData     ページネーション用。
     * @param string     $createDateTime 作成日時
     * @return PagingItem
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectWorkPasswordDataList(PagingItem $pagingData, string $createDateTime): PagingItem
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  企業CD
  , 店舗CD
  , パスワード
  , 店舗名称
  , CASE WHEN 機能設定 = 0 THEN '' ELSE '有' END 機能設定
FROM WM_画面使用権限_パスワード WITH (NOLOCK)
WHERE
  AspitID = :aspitId
  AND 作成日時 = :createDateTime
ORDER BY
  企業CD
  , 店舗CD
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        //ページ制御取得
        return $stmt->selectPageData($pagingData);
    }

    /**
     * [WM_画面使用権限_店舗画面管理]削除処理。
     *
     * @param string $createDateTime 作成日時
     * @param string $kigyoCode      企業CD
     * @param string $tenpoCode      店舗CD
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteWorkPasswordKanri_tenpo(string $createDateTime, string $kigyoCode = '', string $tenpoCode = ''): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM dbo.WM_画面使用権限_店舗画面管理
WHERE
  dbo.WM_画面使用権限_店舗画面管理.AspitID = :aspitId
  AND dbo.WM_画面使用権限_店舗画面管理.作成日時 = :createDateTime
SQL;

        if ($kigyoCode !== '' && $tenpoCode !== '') {
            $sql .= ' AND dbo.WM_画面使用権限_店舗画面管理.企業CD = :kigyoCode';
            $sql .= ' AND dbo.WM_画面使用権限_店舗画面管理.店舗CD = :tenpoCode';
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        if ($kigyoCode !== '' && $tenpoCode !== '') {
            $stmt->bindIntValue('kigyoCode', $kigyoCode);
            $stmt->bindIntValue('tenpoCode', $tenpoCode);
        }
        //DELETE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [WM_画面使用権限_店舗画面管理]登録処理。
     *
     * @param array $criteria 検索条件
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function insertWorkPasswordKanri_tenpo(array $criteria): int
    {
        //条件の詳細確認
        //・企業CD
        $criteria['kigyo'] = ctype_digit($criteria['kigyo']) ? (int)$criteria['kigyo'] : 0;
        //・店舗コード（From・To）
        $criteria['tenpoCodeFrom'] = ctype_digit($criteria['tenpoCodeFrom']) ? (int)$criteria['tenpoCodeFrom'] : 0;
        $criteria['tenpoCodeTo'] = ctype_digit($criteria['tenpoCodeTo']) ? (int)$criteria['tenpoCodeTo'] : 9999;

        //SQL構築
        $sql = <<<SQL
INSERT INTO WM_画面使用権限_店舗画面管理 (
作成日時
, AspitID
, 企業CD
, 店舗CD
, ProgramId
)
SELECT DISTINCT
:createDateTime 作成日時
,:aspitId AspitID
,店舗.[企業CD]
,店舗.[店舗CD]
,M_画面使用権限_店舗画面管理.ProgramId
FROM (
  SELECT
   [M_店舗].[企業CD]
  ,[M_店舗].[店舗CD]
  ,抽出店舗.[店舗名称]
   FROM [M_店舗] WITH(NOLOCK)
   INNER JOIN 
   (SELECT 0 AS 企業CD, 0 AS 店舗CD, 0 AS 店舗区分, '' AS 店舗名称, 0 AS ソート用企業) AS 抽出店舗
   ON 抽出店舗.[企業CD] = [M_店舗].[企業CD]
   AND 抽出店舗.[店舗CD] = [M_店舗].[店舗CD]
   UNION
   SELECT
   :kigyoCode_2 企業CD
  ,0 店舗CD
  ,'店舗共通' 店舗名称
 ) 店舗
 LEFT JOIN M_画面使用権限_パスワード WITH(NOLOCK)
 ON M_画面使用権限_パスワード.[企業CD] = 店舗.[企業CD]
 AND M_画面使用権限_パスワード.[店舗CD] = 店舗.[店舗CD]
 INNER JOIN M_画面使用権限_店舗画面管理 WITH(NOLOCK)
 ON M_画面使用権限_店舗画面管理.[企業CD] = 店舗.[企業CD]
 AND M_画面使用権限_店舗画面管理.[店舗CD] = 店舗.[店舗CD] 
 WHERE (店舗.[店舗CD] BETWEEN :tenpoCodeFrom AND :tenpoCodeTo
 AND 店舗.[企業CD] = :kigyoCode_1
 AND M_画面使用権限_パスワード.企業CD IS NULL
 AND M_画面使用権限_店舗画面管理.企業CD IS NULL
 )
 OR 店舗.[店舗CD] = 0
SQL;

        $search = '(SELECT 0 AS 企業CD, 0 AS 店舗CD, 0 AS 店舗区分, \'\' AS 店舗名称, 0 AS ソート用企業) AS 抽出店舗';
        $replace = '(' . $this->getSelectedTenpoSubQuery_kigyo($criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix') . ') AS 抽出店舗';
        $sql = str_replace($search, $replace, $sql);
        //企業CD
        if ($criteria['kigyo'] === 0) {
            $sql = str_replace(' AND 店舗.[企業CD] = :kigyoCode_1', '', $sql);
        }
        //店舗CD
        if (!in_array('0', $criteria['tenpo'], true)) {
            //選択店舗
            $parameterList = [];
            for ($idx = 0; $idx < count($criteria['tenpo']); $idx++) {
                $parameterList[] = ':tenpoCode_' . $idx;
            }
            $sql = str_replace('店舗.[店舗CD] BETWEEN :tenpoCodeFrom AND :tenpoCodeTo', 'RIGHT(\'00000000\' + CONVERT(VARCHAR,店舗.[企業CD]),8) + RIGHT(\'0000\' + CONVERT(VARCHAR,店舗.[店舗CD]),4) IN (' . implode(',', $parameterList) . ')', $sql);
        }
        //パスワード設定
        switch ($criteria['existsFilter_Password']) {
            case ExistsFilter::EXISTS:
                //パスワード設定：設定済
                $sql = str_replace(' AND M_画面使用権限_パスワード.企業CD IS NULL', ' AND M_画面使用権限_パスワード.企業CD IS NOT NULL', $sql);
                break;
            case ExistsFilter::NOT_EXISTS:
                //パスワード設定：未設定
                break;
            default:
                //パスワード設定：全て
                $sql = str_replace(' AND M_画面使用権限_パスワード.企業CD IS NULL', '', $sql);
                break;
        }
        //機能設定
        switch ($criteria['existsFilter_Program']) {
            case ExistsFilter::EXISTS:
                //機能設定：設定済
                $sql = str_replace(' AND M_画面使用権限_店舗画面管理.企業CD IS NULL', ' AND M_画面使用権限_店舗画面管理.企業CD IS NOT NULL', $sql);
                break;
            case ExistsFilter::NOT_EXISTS:
                //機能設定：未設定
                break;
            default:
                //機能設定：全て
                $sql = str_replace(' AND M_画面使用権限_店舗画面管理.企業CD IS NULL', '', $sql);
                break;
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $this->bindSelectedTenpoValue($stmt, $criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix');
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $criteria['createDateTime']);
        //企業CD
        if ($criteria['kigyo'] !== 0) {
            $stmt->bindIntValue('kigyoCode_1', $criteria['kigyo']);
        }
        if ($criteria['kigyo'] === 0) {
            $stmt->bindIntValue('kigyoCode_2', $this->getAspitSession()->workComCode());
        } else {
            $stmt->bindIntValue('kigyoCode_2', $criteria['kigyo']);
        }
        //店舗CD
        if (in_array('0', $criteria['tenpo'], true)) {
            //全ての店舗
            $stmt->bindIntValue('tenpoCodeFrom', $criteria['tenpoCodeFrom']);
            $stmt->bindIntValue('tenpoCodeTo', $criteria['tenpoCodeTo']);
        } else {
            //選択店舗
            for ($idx = 0; $idx < count($criteria['tenpo']); $idx++) {
                $parameter = ':tenpoCode_' . $idx;
                $stmt->bindStrValue($parameter, $criteria['tenpo'][$idx]);
            }
        }
        //INSERT実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * 機能設定データ取得処理。
     *
     * @param array $requestData
     * @return array [項目名 => 値]形式の２次元配列。
     * @throws AspitDatabaseException DBエラー発生時。
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function selectProgramSettingDataList(array $requestData): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  MNT_画面使用権限_画面一覧.ProgramId
  , CASE WHEN WM_画面使用権限_店舗画面管理.ProgramId IS NULL THEN 0 ELSE 1 END 設定
  , MNT_画面使用権限_画面一覧.機能名
  , MNT_画面使用権限_画面一覧.表示順
  , CASE WHEN LEN(MNT_画面使用権限_画面一覧.ProgramId) = 2 THEN 1 ELSE 0 END ヘッダーフラグ
  , CASE WHEN M_画面使用権限_パスワード.企業CD IS NULL THEN 0 ELSE 1 END 店舗共通設定
FROM MNT_画面使用権限_画面一覧 WITH(NOLOCK)
  LEFT JOIN WM_画面使用権限_店舗画面管理 WITH(NOLOCK)
    ON WM_画面使用権限_店舗画面管理.ProgramId = MNT_画面使用権限_画面一覧.ProgramId
    AND WM_画面使用権限_店舗画面管理.AspitID = :aspitId
    AND WM_画面使用権限_店舗画面管理.作成日時 = :createDateTime
    AND WM_画面使用権限_店舗画面管理.企業CD = :kigyoCode_1
    AND WM_画面使用権限_店舗画面管理.店舗CD = :tenpoCode
  LEFT JOIN M_画面使用権限_パスワード WITH(NOLOCK)
    ON M_画面使用権限_パスワード.企業CD = :kigyoCode_2
    AND M_画面使用権限_パスワード.店舗CD = 0
ORDER BY
  MNT_画面使用権限_画面一覧.表示順
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $requestData['createDateTime']);
        $stmt->bindIntValue('kigyoCode_1', $requestData['kigyoCode']);
        $stmt->bindIntValue('kigyoCode_2', $requestData['kigyoCode']);
        $stmt->bindIntValue('tenpoCode', $requestData['tenpoCode']);
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * 機能設定更新処理。
     *
     * @param array $requestData
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateProgramSetting(array $requestData)
    {
        //[WM_画面使用権限_店舗画面管理]登録処理（DELETE-INSERT）
        $this->logger->debug('Tmfl90Dao->deleteWorkPasswordKanri_tenpo：[WM_画面使用権限_店舗画面管理]削除処理');
        $this->deleteWorkPasswordKanri_tenpo($requestData['createDateTime'], $requestData['kigyoCode'], $requestData['tenpoCode']);
        //[WM_画面使用権限_パスワード]更新処理
        $this->logger->debug('Tmfl90Dao->updateWorkProgramSetting：[WM_画面使用権限_パスワード]更新処理');
        $this->updateWorkProgramSetting($requestData['kigyoCode'], $requestData['tenpoCode'], '0', $requestData['createDateTime']);
        if (isset($requestData['detailCount'])) {
            for ($i = 0; $i < (int)$requestData['detailCount']; $i++) {
                //奇数番目のデータ
                if ($requestData['settingFlag_' . $i . '_odd']) {
                    //選択機能を登録する
                    $this->logger->debug('Tmfl90Dao->insertWorkPasswordKanri_tenpoFromLayer：[WM_画面使用権限_店舗画面管理]登録処理');
                    $this->insertWorkPasswordKanri_tenpoFromLayer($requestData, $requestData['programId_' . $i . '_odd']);
                }
                //偶数番目のデータ
                if ($requestData['settingFlag_' . $i . '_even']) {
                    //選択機能を登録する
                    $this->logger->debug('Tmfl90Dao->insertWorkPasswordKanri_tenpoFromLayer：[WM_画面使用権限_店舗画面管理]登録処理');
                    $this->insertWorkPasswordKanri_tenpoFromLayer($requestData, $requestData['programId_' . $i . '_even']);
                }
            }
            //[WM_画面使用権限_パスワード]更新処理
            $this->logger->debug('Tmfl90Dao->updateWorkProgramSetting：[WM_画面使用権限_パスワード]更新処理');
            $this->updateWorkProgramSetting($requestData['kigyoCode'], $requestData['tenpoCode'], '1', $requestData['createDateTime']);
        }
    }

    /**
     * [WM_画面使用権限_店舗画面管理]レコード登録処理。
     * 機能設定レイヤより一時保存
     *
     * @param array  $requestData
     * @param string $programId
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    private function insertWorkPasswordKanri_tenpoFromLayer(array $requestData, string $programId): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO WM_画面使用権限_店舗画面管理 (
作成日時
, AspitID
, 企業CD
, 店舗CD
, ProgramId
) VALUES (
:createDateTime
, :aspitId
, :kigyoCode
, :tenpoCode
, :programId
)
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $requestData['createDateTime']);
        $stmt->bindIntValue('kigyoCode', $requestData['kigyoCode']);
        $stmt->bindIntValue('tenpoCode', $requestData['tenpoCode']);
        $stmt->bindStrValue('programId', $programId);
        //INSERT実行
        return $stmt->executeSql();
    }

    /**
     * [WM_画面使用権限_パスワード]更新処理。
     * 機能設定レイヤより一時保存後、[WM_画面使用権限_パスワード].[機能設定]を更新
     *
     * @param string $kigyoCode      企業CD
     * @param string $tenpoCode      店舗CD
     * @param string $programSetting 機能設定
     * @param string $createDateTime 作成日時
     * @return int
     * @throws AspitDatabaseException
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    private function updateWorkProgramSetting(string $kigyoCode, string $tenpoCode, string $programSetting, string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE WM_画面使用権限_パスワード
SET
  機能設定 = :programSetting
WHERE
  AspitID = :aspitId 
  AND 作成日時 = :createDateTime
  AND 企業CD = :kigyoCode
  AND 店舗CD = :tenpoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindIntValue('programSetting', $programSetting);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        //UPDATE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * パスワード設定更新処理。
     *
     * @param array $requestData
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updatePassword(array $requestData)
    {
        //[M_画面使用権限_パスワード]登録処理（DELETE-INSERT）
        $this->logger->debug('Tmfl90Dao->deletePassword：[M_画面使用権限_パスワード]削除処理');
        $this->deletePassword($requestData['createDateTime']);
        $this->logger->debug('Tmfl90Dao->insertPassword：[M_画面使用権限_パスワード]登録処理');
        $this->insertPassword($requestData['createDateTime']);
        //[M_画面使用権限_店舗画面管理]登録処理（DELETE-INSERT）
        $this->logger->debug('Tmfl90Dao->insertProgramSetting：[M_画面使用権限_店舗画面管理]削除処理');
        $this->deleteProgramSetting($requestData['createDateTime']);
        $this->logger->debug('Tmfl90Dao->insertProgramSetting：[M_画面使用権限_店舗画面管理]登録処理');
        $this->insertProgramSetting($requestData['createDateTime']);
    }

    /**
     * [M_画面使用権限_パスワード]レコード削除処理。
     *
     * @param string $createDateTime 作成日時
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deletePassword(string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[M_画面使用権限_パスワード]
WHERE EXISTS (
  SELECT *
  FROM WM_画面使用権限_パスワード WITH(NOLOCK)
  WHERE WM_画面使用権限_パスワード.企業CD = [dbo].[M_画面使用権限_パスワード].企業CD
  AND WM_画面使用権限_パスワード.店舗CD = [dbo].[M_画面使用権限_パスワード].店舗CD
  AND WM_画面使用権限_パスワード.作成日時 = :createDateTime
  AND WM_画面使用権限_パスワード.AspitID = :aspitId
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        //DELETE実行
        return $stmt->executeSql();
    }

    /**
     * [M_画面使用権限_パスワード]レコード登録処理。
     *
     * @param string $createDateTime 作成日時
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertPassword(string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO M_画面使用権限_パスワード (
企業CD
, 店舗CD
, パスワード
, ﾕｰｻﾞID
, 更新日付
) 
SELECT
企業CD
, 店舗CD
, パスワード
, :userId
, :createDateTime_1
FROM WM_画面使用権限_パスワード WITH(NOLOCK)
WHERE
  WM_画面使用権限_パスワード.AspitId = :aspitId
  AND WM_画面使用権限_パスワード.作成日時 = :createDateTime_2
  AND (WM_画面使用権限_パスワード.パスワード <> '' OR WM_画面使用権限_パスワード.機能設定 = 1)
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime_1', date_create_immutable('now')->format(DateTimeUtility::DATE_TIME));
        $stmt->bindStrValue('createDateTime_2', $createDateTime);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        //INSERT実行
        return $stmt->executeSql();
    }

    /**
     * [M_画面使用権限_店舗画面管理]レコード削除処理。
     *
     * @param string $createDateTime 作成日時
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteProgramSetting(string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[M_画面使用権限_店舗画面管理]
WHERE EXISTS (
  SELECT *
  FROM WM_画面使用権限_パスワード WITH(NOLOCK)
  WHERE WM_画面使用権限_パスワード.企業CD = [dbo].[M_画面使用権限_店舗画面管理].企業CD
  AND WM_画面使用権限_パスワード.店舗CD = [dbo].[M_画面使用権限_店舗画面管理].店舗CD
  AND WM_画面使用権限_パスワード.作成日時 = :createDateTime
  AND WM_画面使用権限_パスワード.AspitID = :aspitId
)
SQL;
        
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        //DELETE実行
        return $stmt->executeSql();
    }

    /**
     * [M_画面使用権限_店舗画面管理]レコード登録処理。
     *
     * @param string $createDateTime 作成日時
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertProgramSetting(string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO M_画面使用権限_店舗画面管理 (
企業CD
, 店舗CD
, ProgramId
, ﾕｰｻﾞID
, 更新日付
) 
SELECT
企業CD
, 店舗CD
, ProgramId
, :userId
, :createDateTime_1
FROM WM_画面使用権限_店舗画面管理 WITH(NOLOCK)
WHERE
  WM_画面使用権限_店舗画面管理.AspitId = :aspitId
  AND WM_画面使用権限_店舗画面管理.作成日時 = :createDateTime_2
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime_1', date_create_immutable('now')->format(DateTimeUtility::DATE_TIME));
        $stmt->bindStrValue('createDateTime_2', $createDateTime);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        //INSERT実行
        return $stmt->executeSql();
    }
}