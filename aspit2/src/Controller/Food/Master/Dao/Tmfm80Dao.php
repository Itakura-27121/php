<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\EnableFilter;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;


/**
 * 「APIクライアントマスタ」画面のDAOクラス。
 *
 *
 * @category DataAccessObject
 * @version  Rev 25.5.16 V2A9-1036 「ASPIT」売上管理システム　データ出力用API公開の件（s-1325） 新規作成 by 高柳
 */
class Tmfm80Dao extends BaseAspitFoodDao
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

    //region load_meisaiで使用するメソッド群

    /**
     * ワークテーブル登録処理。
     *
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkTable(string $createDateTime, array $criteria): int
    {
        //事前削除
        $this->deleteWorkTable($createDateTime);
        //INSERT実行
        $rowCount = $this->insertWorkByCriteria($createDateTime, $criteria);
        //行番号の更新
        $this->updateWorkRowNumber($createDateTime);
        return $rowCount;
    }

    /**
     * ワークテーブル事前削除
     *
     *
     * @param string $createDateTime [WM_APIクライアントマスタ].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkTable(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [WM_APIクライアントマスタ]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * 検索条件指定によるワークテーブル登録処理。
     *
     *
     * @param string $createDateTime [WM_APIクライアントマスタ].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkByCriteria(string $createDateTime, array $criteria): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WM_APIクライアントマスタ]
([作成日時]
,[AspitID]
,[クライアントID]
,[クライアント名称]
,[利用者区分]
,[利用停止フラグ]
,[APIコール最終日時]
)
SELECT
 :createDateTime AS [作成日時]
,:aspitId AS [AspitID]
,[クライアントID]
,[クライアント名称]
,[利用者区分]
,[利用停止フラグ]
,[APIコール最終日時]
 FROM [M_APIクライアント] WITH(NOLOCK)
SQL;
        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());

        //条件リスト
        $conditionList = [];

        //--------------------
        // クライアント名称
        //--------------------
        if ($this->notEmpty($criteria['clientName'])) {
            $conditionList[] = '[クライアント名称] LIKE :clientName';
            $parameterInfoList->addStrValue('clientName', $this->formatToFuzzySearch($criteria['clientName']));
        }

        //--------------------
        // 利用状況
        //--------------------
        switch ($criteria['status']) {
            case EnableFilter::ENABLE:
                $conditionList[] = '[利用停止フラグ] = 0';
                break;
            case EnableFilter::DISABLE:
                $conditionList[] = '[利用停止フラグ] = 1';
                break;
        }

        if ($this->notEmpty($conditionList)) {
            $sql .= ' WHERE ' . implode(' AND ', $conditionList);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        return $stmt->executeSql();
    }

    /**
     * ワークテーブルの行番号更新処理。
     *
     *
     * @param string $createDateTime [WM_APIクライアントマスタ].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkRowNumber(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WM_APIクライアントマスタ] SET
 [行番号] = API.行番号
 FROM
(SELECT
 [WM_APIクライアントマスタ].[作成日時]
,[WM_APIクライアントマスタ].[AspitID]
,[WM_APIクライアントマスタ].[クライアントID]
,ROW_NUMBER() OVER (ORDER BY [WM_APIクライアントマスタ].[クライアント名称]) AS 行番号
 FROM [WM_APIクライアントマスタ]
 WHERE [WM_APIクライアントマスタ].[作成日時] = :createDateTime
 AND [WM_APIクライアントマスタ].[AspitID] = :aspitId
) AS API
 WHERE API.[作成日時] = [WM_APIクライアントマスタ].[作成日時]
 AND API.[AspitID] = [WM_APIクライアントマスタ].[AspitID]
 AND API.[クライアントID] = [WM_APIクライアントマスタ].[クライアントID]
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        $stmt->executeSql();
    }

    /**
     * [WM_APIクライアントマスタ]レコード取得処理（ページネーションあり）。
     *
     *
     * @param string     $createDateTime [WM_APIクライアントマスタ].[作成日時]
     * @param PagingItem $pagingData     ページネーション用
     * @return PagingItem 検索結果
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSearchMeisai(string $createDateTime, PagingItem $pagingData): PagingItem
    {
        //SQL構築(件数取得)
        $sql = <<<SQL
SELECT
 COUNT(*) AS 件数
 FROM [WM_APIクライアントマスタ] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [行番号] > 0
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        try {
            //集約結果取得
            $pagingData->total = $stmt->selectCaluculateFirst();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
        if ($pagingData->total === 0) {
            return $pagingData;
        }

        //SQL構築(表示用リスト取得)
        $sql = <<<SQL
SELECT
 [クライアント名称]
,[クライアントID]
,FORMAT([APIコール最終日時], 'yyyy/MM/dd HH:mm:ss') AS [APIコール最終日時]
,[利用停止フラグ]
,[行番号]
 FROM [WM_APIクライアントマスタ] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [行番号] BETWEEN :rowNumberFrom AND :rowNumberTo
 ORDER BY [行番号]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('rowNumberFrom', $pagingData->rowNumberFrom());
        $stmt->bindIntValue('rowNumberTo', $pagingData->rowNumberTo());
        //複数項目取得
        $data = $stmt->selectArrayData();
        $pagingData->data = $data;

        return $pagingData;
    }
    //endregion

    //region load_layer_insertで使用するメソッド群
    /**
     * 登録レイヤ画面表示用データ取得処理。
     *
     *
     * @param string $userType 利用者区分
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectUtilizationFeature_insertTable(string $userType): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [利用機能]
,[機能名称]
 FROM [MNT_API利用機能] WITH (NOLOCK)
WHERE [利用者区分] = :userType
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userType', $userType);

        //複数項目取得
        return $stmt->selectArrayData();
    }
    //endregion

    //region load_layer_detailで使用するメソッド群
    /**
     * 画面表示用データ取得処理。
     *
     *
     * @param string $clientId クライアントID
     * @return array 設定リスト
     * @throws AspitNoRecordException データ無し時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectClientDetail(string $clientId): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [M_APIクライアント].[クライアント名称]
,[M_APIクライアント].[利用者区分]
,[M_APIクライアント].[クライアントID]
,[M_APIクライアント].[クライアントシークレット]
,[M_APIクライアント].[利用停止フラグ]
,FORMAT([M_APIクライアント].[APIコール最終日時], 'yyyy/MM/dd HH:mm:ss') AS [APIコール最終日時]
,(SELECT COUNT(*)
    FROM [M_APIユーザ] WITH(NOLOCK)
   WHERE [M_APIユーザ].[クライアントID] = [M_APIクライアント].[クライアントID])AS クライアント利用ユーザ数
  FROM [M_APIクライアント] WITH(NOLOCK)
 WHERE [M_APIクライアント].[クライアントID] = :clientId
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('clientId', $clientId);

        return $stmt->selectFirstRow();
    }

    /**
     * 詳細レイヤ表示用
     *
     *
     * @param string $clientId クライアントID
     * @param string $userType 利用者区分
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectClientUtilizationFeatureList(string $clientId, string $userType): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
[利用機能]
,[機能名称]
,CASE WHEN EXISTS
    (SELECT *
     FROM [M_APIクライアント利用機能]
     WHERE
         [M_APIクライアント利用機能].[クライアントID] = :clientId
         AND [M_APIクライアント利用機能].[利用機能] = [MNT_API利用機能].[利用機能]
     ) THEN 1 ELSE 0 END AS [利用フラグ]
 FROM [MNT_API利用機能] WITH (NOLOCK)
WHERE [利用者区分] = :userType
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('clientId', $clientId);
        $stmt->bindStrValue('userType', $userType);

        //複数項目取得
        return $stmt->selectArrayData();
    }

    //endregion

    //region updateメソッドで使用するメソッド群

    /**
     * [M_APIクライアント]更新チェックと行ロック
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $createDateTime 作成日時
     * @return bool
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function validateUpdateDateTime_APIClint(array $requestData, string $createDateTime): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
  FROM [M_APIクライアント] WITH(ROWLOCK,UPDLOCK)
 WHERE [クライアントID] = :clientId
   AND [更新日付] < :createDateTime
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('clientId', $requestData['clientId']);
        $stmt->bindStrValue('createDateTime', $createDateTime);

        return $stmt->selectExistData();
    }

    /**
     * [M_APIクライアント利用機能]更新チェックと行ロック
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $createDateTime 作成日時
     * @return bool
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function validateUpdateDateTime_APIClientUtilizationFeature(array $requestData, string $createDateTime): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
  FROM [M_APIクライアント利用機能] WITH(ROWLOCK,UPDLOCK)
 WHERE [クライアントID] = :clientId
   AND [更新日付] < :createDateTime
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('clientId', $requestData['clientId']);
        $stmt->bindStrValue('createDateTime', $createDateTime);

        return $stmt->selectExistData();
    }

    /**
     * [M_APIユーザ]更新チェックと行ロック
     *
     * 紐づくデータが無いとき、trueを返す
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $createDateTime 作成日時
     * @return bool
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function validateUpdateDateTime_APIUser(array $requestData, string $createDateTime): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
  FROM [M_APIユーザ] WITH(NOLOCK)
 WHERE [クライアントID] = :clientId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('clientId', $requestData['clientId']);

        if ($stmt->selectExistData()) {
            //SQL構築
            $sql = <<<SQL
SELECT *
  FROM [M_APIユーザ] WITH(ROWLOCK,UPDLOCK)
 WHERE [クライアントID] = :clientId
   AND [更新日付] < :createDateTime
   AND NOT EXISTS(
       SELECT *
         FROM [M_APIユーザ] API
        WHERE API.[クライアントID] = [M_APIユーザ].[クライアントID]
          AND [利用停止フラグ] = 0
   )
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('clientId', $requestData['clientId']);
            $stmt->bindStrValue('createDateTime', $createDateTime);

            return $stmt->selectExistData();
        }
        return true;
    }

    /**
     * [M_APIクライアント]の利用停止フラグ更新処理。
     *
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $updateDateTime 更新日付
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateRecordStatus(array $requestData, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [M_APIクライアント]
SET
 [利用停止フラグ] = :status
,[更新日付] = :updateDateTime
WHERE クライアントID = :clientId
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('status', $requestData['suspend'] == 'true' ? 0 : 1);
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindStrValue('clientId', $requestData['clientId']);
        //更新処理
        return $stmt->executeSql();
    }

    /**
     * [M_APIクライアント]のクライアントシークレット再生成処理。
     *
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $updateDateTime 更新日付
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateRecordClientSecret(array $requestData, string $updateDateTime)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [M_APIクライアント]
SET
 [クライアントシークレット] = :clientSecret
,[更新日付] = :updateDateTime
WHERE クライアントID = :clientId
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('clientSecret', $this->createClientSecret());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindStrValue('clientId', $requestData['clientId']);
        //更新処理
        $stmt->executeSql();
    }

    /**
     * [Z_APIアクセストークン],[Z_APIリフレッシュトークン]の削除処理。
     *
     *
     * @param string $clientId クライアントID
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteAccessTokenAndRefreshToken(string $clientId)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [Z_APIアクセストークン] WHERE [クライアントID] = :clientId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('clientId', $clientId);
        //更新処理
        $stmt->executeSql();

        //SQL構築
        $sql = <<<SQL
DELETE FROM [Z_APIリフレッシュトークン] WHERE [クライアントID] = :clientId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('clientId', $clientId);
        //更新処理
        $stmt->executeSql();
    }

    /**
     * [M_APIクライアント]のクライアント名称更新処理。
     *
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $updateDateTime 更新日付
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateRecordClientName(array $requestData, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [M_APIクライアント]
SET
 [クライアント名称] = :clientName
,[更新日付] = :updateDateTime
WHERE クライアントID = :clientId
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('clientName', $requestData['clientName']);
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindStrValue('clientId', $requestData['clientId']);
        //更新処理
        return $stmt->executeSql();
    }

    /**
     * [M_APIクライアント利用機能]の更新処理。
     *
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $updateDateTime 更新日付
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteInsertRecordUtilizationFeatures(array $requestData, string $updateDateTime)
    {
        //DELETE
        //SQL構築
        $sql = <<<SQL
DELETE FROM [M_APIクライアント利用機能]
 WHERE [クライアントID] = :clientId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('clientId', $requestData['clientId']);
        //SQL実行
        $stmt->executeSql();

        //INSERT
        //SQL構築
        $sql = <<<SQL
INSERT INTO [M_APIクライアント利用機能]
([クライアントID]
,[利用機能]
,[ﾕｰｻﾞID]
,[更新日付]
)
 VALUES
(:clientId
,:utilizationFeature
,:logonUserId
,:updateDateTime
);
SQL;
        //画面で選択した利用機能の回数INSERT
        foreach ($requestData['utilizationFeatures'] as $utilizationFeature) {
            if ($utilizationFeature == '') {
                continue;
            }
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('clientId', $requestData['clientId']);
            $stmt->bindStrValue('utilizationFeature', $utilizationFeature);
            $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
            $stmt->bindStrValue('updateDateTime', $updateDateTime);

            //登録処理
            $stmt->executeSql();
        }
    }
    //endregion

    //region insertメソッドで使用するメソッド群
    /**
     * [M_APIクライアント]存在チェック。
     *
     *
     * @param array $requestData    画面からのリクエストデータ
     * @param bool  $tableLock      true:テーブルロック有 false:テーブルロック無
     * @param bool  $clientIdFilter true:絞り込み条件にクライアントID追加
     * @return bool
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistsAPIClient(array $requestData, bool $tableLock, bool $clientIdFilter): bool
    {
        if ($tableLock) {
            //テーブルロック
            $sql = 'SELECT * FROM [M_APIクライアント] WITH (TABLOCKX)';
            $stmt = $this->prepare($sql);
            $stmt->selectExistData();
        }
        //SQL構築
        $sql = <<<SQL
SELECT TOP 1 *
 FROM [M_APIクライアント]
WHERE [クライアント名称] = :clientName
SQL;
        if ($clientIdFilter) {
            $sql .= <<<SQL_PARTS
 AND [クライアントID] <> :clientId
SQL_PARTS;
        }
        $stmt = $this->prepare($sql);
        //プリペアドステートメント
        $stmt->bindStrValue('clientName', $requestData['clientName']);
        if ($clientIdFilter) {
            $stmt->bindStrValue('clientId', $requestData['clientId']);
        }
        return $stmt->selectExistData();
    }

    /**
     * [M_APIクライアント]のレコード登録処理。
     *
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $updateDateTime [M_APIクライアント].[更新日付]
     * @return string ランダム生成した文字列
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertRecordApiClient(array $requestData, string $updateDateTime): string
    {
        //クライアントID生成
        $clientId = '';
        for ($xIdx = 0; $clientId == '' && $xIdx < 10; $xIdx++) {
            $clientId = $this->createClientId();

            //SQL構築
            $sql = <<<SQL
MERGE INTO [M_APIクライアント] USING
(SELECT
 :clientId AS [クライアントID]
,:clientName AS [クライアント名称]
,:clientSecret AS [クライアントシークレット]
,:userType AS [利用者区分]
,:logonUserId AS [ﾕｰｻﾞID]
,:updateDateTime AS [更新日付]
) AS TMP
 ON TMP.[クライアントID] = [M_APIクライアント].[クライアントID]
 WHEN NOT MATCHED THEN
 INSERT
([クライアントID]
,[クライアント名称]
,[クライアントシークレット]
,[利用者区分]
,[ﾕｰｻﾞID]
,[更新日付]
) VALUES
(TMP.[クライアントID]
,TMP.[クライアント名称]
,TMP.[クライアントシークレット]
,TMP.[利用者区分]
,TMP.[ﾕｰｻﾞID]
,TMP.[更新日付]
);
SQL;

            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('clientId', $clientId);
            $stmt->bindStrValue('clientName', $requestData['clientName']);
            $stmt->bindStrValue('clientSecret', $this->createClientSecret());
            $stmt->bindStrValue('userType', $requestData['userType']);
            $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
            $stmt->bindStrValue('updateDateTime', $updateDateTime);

            //INSERT実行
            $rowCount = $stmt->executeSql();
            $stmt = NULL;
            if ($rowCount === 0) {
                //衝突？クライアントID生成からリトライ
                $clientId = '';
            }
        }
        if ($clientId == '') {
            //リトライオーバー
            throw new AspitDatabaseException('クライアントID生成に失敗しました。');
        }

        return $clientId;
    }

    /**
     * [M_APIクライアント利用機能]のレコード登録処理。
     *
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $clientId       クライアントID
     * @param string $updateDateTime [M_APIクライアント].[更新日付]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertRecordApiClientUtilizationFeatures(array $requestData, string $clientId, string $updateDateTime)
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [M_APIクライアント利用機能]
([クライアントID]
,[利用機能]
,[ﾕｰｻﾞID]
,[更新日付]
)
 VALUES
(:clientId
,:utilizationFeature
,:logonUserId
,:updateDateTime
);
SQL;
        //画面で選択した利用機能の回数INSERT
        foreach ($requestData['utilizationFeatures'] as $utilizationFeature) {
            if ($utilizationFeature == '') {
                continue;
            }
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('clientId', $clientId);
            $stmt->bindStrValue('utilizationFeature', $utilizationFeature);
            $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
            $stmt->bindStrValue('updateDateTime', $updateDateTime);

            //登録処理
            $stmt->executeSql();
        }
    }

    /**
     * 登録結果表示用 [M_APIクライアント]
     *
     *
     * @param string $clientId クライアントID
     * @return array
     * @throws AspitNoRecordException レコードなし時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectAPIClient(string $clientId): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [クライアント名称] AS clientName
,[M_利用者区分].[利用者名称] AS userType
,[クライアントID] AS clientId
,[クライアントシークレット] AS clientSecret
 FROM [M_APIクライアント] WITH (NOLOCK)
 LEFT JOIN [M_利用者区分]
        ON [M_利用者区分].[利用者区分] = [M_APIクライアント].[利用者区分]
WHERE [クライアントID] = :clientId
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('clientId', $clientId);

        return $stmt->selectFirstRow();
    }

    /**
     * 登録結果表示用 [M_APIクライアント利用機能]
     *
     *
     * @param string $clientId クライアントID
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectUtilizationFeature(string $clientId): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT [MNT_API利用機能].[機能名称]
 FROM [M_APIクライアント利用機能] WITH (NOLOCK)
 LEFT JOIN [MNT_API利用機能] WITH (NOLOCK)
        ON [M_APIクライアント利用機能].[利用機能]=[MNT_API利用機能].[利用機能]
WHERE [クライアントID] = :clientId
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('clientId', $clientId);

        return $stmt->selectFirstCol();
    }

    //endregion

    //region deleteメソッドで使用するメソッド群
    /**
     * 削除処理
     *
     * [M_APIユーザ]、[M_APIクライアント利用機能]、[M_APIクライアント]の順番で削除
     *
     * @param array $requestData 検索条件（画面からのリクエストデータ）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteTable(array $requestData)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [M_APIユーザ]
 WHERE [クライアントID] = :clientId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('clientId', $requestData['clientId']);
        //SQL実行
        $stmt->executeSql();

        //SQL構築
        $sql = <<<SQL
DELETE FROM [M_APIクライアント利用機能]
 WHERE [クライアントID] = :clientId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('clientId', $requestData['clientId']);
        //SQL実行
        $stmt->executeSql();

        //SQL構築
        $sql = <<<SQL
DELETE FROM [M_APIクライアント]
 WHERE [クライアントID] = :clientId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('clientId', $requestData['clientId']);
        //SQL実行
        $stmt->executeSql();
    }
    //endregion

    //region その他メソッド
    /**
     * ランダム文字列生成 (クライアントID)。
     *
     * @return string ランダム文字列
     */
    private function createClientId(): string
    {
        $str = array_merge(range('a', 'z'), range('0', '9'), range('A', 'Z'));
        $r_str = null;
        $textLength = 30;
        for ($i = 0; $i < $textLength; $i++) {
            $r_str .= $str[rand(0, count($str) - 1)];
        }
        return $r_str;
    }

    /**
     * ランダム文字列生成 (クライアントシークレット)。
     *
     * @return string ランダム文字列
     */
    private function createClientSecret(): string
    {
        $str = array_merge(range('a', 'z'), range('0', '9'), range('A', 'Z'), ['!', '@', '#', '$', '%', '^', '*', '_', '-', '+', '=', '.', '?', ':', ';', '{', '}', '|', '~', '[', ']']);
        $r_str = null;
        $textLength = 30;
        for ($i = 0; $i < $textLength; $i++) {
            $r_str .= $str[rand(0, count($str) - 1)];
        }
        return $r_str;
    }
    //endregion
}
