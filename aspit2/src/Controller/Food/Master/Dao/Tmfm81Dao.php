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
 * 「APIユーザマスタ」画面のDAOクラス。
 *
 *
 * @category DataAccessObject
 * @version  Rev 25.5.27  V2A9-1036 「ASPIT」売上管理システム　データ出力用API公開の件（s-1325） 新規作成 by 高柳
 */
class Tmfm81Dao extends BaseAspitFoodDao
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

    //region indexで利用するメソッド群

    /**
     * クライアント名称/ID取得処理。
     *
     * @param string $clientId クライアントID
     * @return array 検索画面表示用の配列
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectClientNameByClientIdList(string $clientId): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [クライアント名称]
,[クライアントID]
  FROM [M_APIクライアント] WITH(NOLOCK)
 WHERE [クライアントID] = :clientId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('clientId', $clientId);

        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }
    //endregion

    //region load_layer_detailで使用するメソッド群
    /**
     * 詳細レイヤ画面表示用データ取得処理。
     *
     *
     * @param string $userId APIユーザID
     * @return array 詳細レイヤ表示用の配列
     * @throws AspitNoRecordException データ無し時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDetailList(string $userId): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [M_APIクライアント].[クライアント名称]
,[M_APIクライアント].[クライアントID]
,[M_APIクライアント].[クライアントシークレット]
,[M_企業].[企業略称]
,[M_APIユーザ].[FcMode]
,[M_APIユーザ].[APIユーザID]
,[M_APIユーザ].[APIユーザパスワード]
,[M_APIユーザ].[利用停止フラグ]
,FORMAT([M_APIユーザ].[APIコール最終日時], 'yyyy/MM/dd HH:mm:ss') AS [APIコール最終日時]
  FROM [M_APIクライアント] WITH(NOLOCK)
LEFT JOIN [M_APIユーザ]
       ON [M_APIユーザ].[クライアントID] = [M_APIクライアント].[クライアントID]
LEFT JOIN [M_企業]
       ON [M_企業].[企業CD] = [M_APIユーザ].[ComCode]
 WHERE [M_APIユーザ].[APIユーザID] = :userId
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userId', $userId);

        return $stmt->selectFirstRow();
    }
    //endregion

    //region loadMeisaiで使用するメソッド群
    /**
     * ワークテーブル登録処理。
     *
     *
     * @param string $createDateTime [WM_APIユーザマスタ].[作成日時]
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
     * @param string $createDateTime [WM_APIユーザマスタ].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkTable(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [WM_APIユーザマスタ]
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
     * @param string $createDateTime [WM_APIユーザマスタ].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkByCriteria(string $createDateTime, array $criteria): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WM_APIユーザマスタ]
([作成日時]
,[AspitID]
,[クライアントID]
,[APIユーザID]
,[ComCode]
,[FcMode]
,[利用停止フラグ]
,[企業略称]
,[APIコール最終日時]
)
SELECT
 :createDateTime AS [作成日時]
,:aspitId AS [AspitID]
,[クライアントID]
,[APIユーザID]
,[ComCode]
,[FcMode]
,[利用停止フラグ]
,[企業略称]
,[APIコール最終日時]
 FROM [M_APIユーザ] WITH(NOLOCK)
LEFT JOIN [M_企業]
       ON [M_企業].[企業CD] = [M_APIユーザ].[ComCode]
SQL;
        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());

        //条件リスト
        $conditionList = [];

        //--------------------
        // クライアントID
        //--------------------
        $conditionList[] = '[クライアントID] = :clientId';
        $parameterInfoList->addStrValue('clientId', $criteria['clientId']);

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
     * @param string $createDateTime [WM_APIユーザマスタ].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkRowNumber(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WM_APIユーザマスタ] SET
 [行番号] = API.行番号
 FROM
(SELECT
 [WM_APIユーザマスタ].[作成日時]
,[WM_APIユーザマスタ].[AspitID]
,[WM_APIユーザマスタ].[APIユーザID]
,ROW_NUMBER() OVER (ORDER BY [WM_APIユーザマスタ].[ComCode]) AS 行番号
 FROM [WM_APIユーザマスタ]
 WHERE [WM_APIユーザマスタ].[作成日時] = :createDateTime
 AND [WM_APIユーザマスタ].[AspitID] = :aspitId
) AS API
 WHERE API.[作成日時] = [WM_APIユーザマスタ].[作成日時]
 AND API.[AspitID] = [WM_APIユーザマスタ].[AspitID]
 AND API.[APIユーザID] = [WM_APIユーザマスタ].[APIユーザID]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        $stmt->executeSql();
    }

    /**
     * [WM_APIユーザマスタ]レコード取得処理（ページネーションあり）。
     *
     *
     * @param string     $createDateTime [M_APIユーザ].[作成日時]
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
 FROM [WM_APIユーザマスタ] WITH(NOLOCK)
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
 [ComCode] AS [企業CD]
,[企業略称]
,[FcMode]
,[APIユーザID]
,FORMAT([APIコール最終日時], 'yyyy/MM/dd HH:mm:ss') AS [APIコール最終日時]
,[利用停止フラグ]
,[行番号]
 FROM [WM_APIユーザマスタ] WITH(NOLOCK)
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

    //region updateで利用するメソッド群
    /**
     * [M_APIユーザ]更新チェックと行ロック
     *
     * @param string $clientId       クライアントID
     * @param string $userId         APIユーザID
     * @param string $createDateTime 作成日時
     * @return bool
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function validateUpdateDateTime_APIUser(string $clientId, string $userId, string $createDateTime): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
  FROM [M_APIユーザ] WITH(ROWLOCK,UPDLOCK)
 WHERE [クライアントID] = :clientId
   AND [APIユーザID] = :userId
   AND [更新日付] < :createDateTime
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('clientId', $clientId);
        $stmt->bindStrValue('userId', $userId);
        $stmt->bindStrValue('createDateTime', $createDateTime);

        return $stmt->selectExistData();
    }

    /**
     * [M_APIクライアント]の利用停止フラグ更新処理。
     *
     *
     * @param string $clientId       クライアントID
     * @param string $userId         APIユーザID
     * @param string $isSuspend      true:利用停止中 false:利用中
     * @param string $updateDateTime 更新日付
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateRecordStatus(string $clientId, string $userId, string $isSuspend, string $updateDateTime)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [M_APIユーザ]
SET
 [利用停止フラグ] = :status
,[更新日付] = :updateDateTime
WHERE [クライアントID] = :clientId
  AND [APIユーザID] = :userId
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('status', $isSuspend == 'true' ? 0 : 1);
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindStrValue('clientId', $clientId);
        $stmt->bindStrValue('userId', $userId);
        //更新処理
        $stmt->executeSql();
    }

    /**
     * [M_APIユーザ]のパスワード再生成処理。
     *
     *
     * @param string $clientId       クライアントID
     * @param string $userId         APIユーザID
     * @param string $updateDateTime 更新日付
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateRecordPassword(string $clientId, string $userId, string $updateDateTime)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [M_APIユーザ]
SET
 [APIユーザパスワード] = :apiUserPassword
,[更新日付] = :updateDateTime
WHERE [クライアントID] = :clientId
  AND [APIユーザID] = :userId
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('apiUserPassword', $this->createPassword());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindStrValue('clientId', $clientId);
        $stmt->bindStrValue('userId', $userId);
        //更新処理
        $stmt->executeSql();
    }

    /**
     * [Z_APIアクセストークン],[Z_APIリフレッシュトークン]の削除処理。
     *
     *
     * @param string $clientId  クライアントID
     * @param string $apiUserId APIユーザID
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteAccessTokenAndRefreshToken(string $clientId, string $apiUserId)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [Z_APIアクセストークン] WHERE [クライアントID] = :clientId AND [APIユーザID] = :apiUserId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('clientId', $clientId);
        $stmt->bindStrValue('apiUserId', $apiUserId);
        //更新処理
        $stmt->executeSql();

        //SQL構築
        $sql = <<<SQL
DELETE FROM [Z_APIリフレッシュトークン] WHERE [クライアントID] = :clientId AND [APIユーザID] = :apiUserId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('clientId', $clientId);
        $stmt->bindStrValue('apiUserId', $apiUserId);
        //更新処理
        $stmt->executeSql();
    }

    //endregion

    //region insertで利用するメソッド群
    /**
     * [M_APIユーザ]存在チェック。
     *
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return bool
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistsAPIClient(array $requestData): bool
    {
        //テーブルロック
        $sql = 'SELECT * FROM [M_APIユーザ] WITH (TABLOCKX)';
        $stmt = $this->prepare($sql);
        $stmt->selectExistData();

        //SQL構築
        $sql = <<<SQL
SELECT TOP 1 *
 FROM [M_APIユーザ]
WHERE [クライアントID] = :clientId
  AND [ComCode] = :comCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('clientId', $requestData['clientId']);
        $stmt->bindStrValue('comCode', $requestData['kigyoCode']);

        return $stmt->selectExistData();
    }

    /**
     * [M_APIクライアント]のレコード登録処理。
     *
     * キー衝突を例外以外で検知するためにMERGEを利用
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $updateDateTime [M_APIクライアント].[更新日付]
     * @return String                APIユーザID
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertRecordApiUser(array $requestData, string $updateDateTime): string
    {
        //ユーザID生成
        $apiUserId = '';
        for ($xIdx = 0; $apiUserId == '' && $xIdx < 10; $xIdx++) {
            $apiUserId = $this->createUserId();

            //SQL構築
            $sql = <<<SQL
MERGE INTO [M_APIユーザ] USING
(SELECT
:clientId AS [クライアントID]
,:apiUserId AS [APIユーザID]
,:apiUserPassword AS [APIユーザパスワード]
,:comCode AS [ComCode]
,:fcMode AS [FcMode]
,:logonUserId AS [ﾕｰｻﾞID]
,:updateDateTime AS [更新日付]
) AS TMP
 ON TMP.[クライアントID] = [M_APIユーザ].[クライアントID]
 AND TMP.[APIユーザID] = [M_APIユーザ].[APIユーザID]
 WHEN NOT MATCHED THEN
 INSERT
([クライアントID]
,[APIユーザID]
,[APIユーザパスワード]
,[ComCode]
,[FcMode]
,[ﾕｰｻﾞID]
,[更新日付]
) VALUES
(TMP.[クライアントID]
,TMP.[APIユーザID]
,TMP.[APIユーザパスワード]
,TMP.[ComCode]
,TMP.[FcMode]
,TMP.[ﾕｰｻﾞID]
,TMP.[更新日付]
);
SQL;

            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('clientId', $requestData['clientId']);
            $stmt->bindStrValue('apiUserId', $apiUserId);
            $stmt->bindStrValue('apiUserPassword', $this->createPassword());
            $stmt->bindStrValue('comCode', $requestData['kigyoCode']);
            $stmt->bindStrValue('fcMode', $requestData['fcMode']);
            $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
            $stmt->bindStrValue('updateDateTime', $updateDateTime);

            //INSERT実行
            $rowCount = $stmt->executeSql();
            $stmt = NULL;
            if ($rowCount === 0) {
                //衝突？ユーザID生成からリトライ
                $apiUserId = '';
            }
        }
        if ($apiUserId == '') {
            //リトライオーバー
            throw new AspitDatabaseException('ユーザID生成に失敗しました。');
        }

        return $apiUserId;
    }

    /**
     * 登録結果表示用
     *
     *
     * @param string $clientId  クライアントID
     * @param string $apiUserId APIユーザID
     * @return array 画面表示用のデータ
     * @throws AspitNoRecordException レコードなし時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectAPIUser(string $clientId, string $apiUserId): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [M_APIクライアント].[クライアント名称] AS clientName
,[M_APIクライアント].[クライアントID] AS clientId
,[M_APIクライアント].[クライアントシークレット] AS clientSecret
,[M_企業].[企業略称] AS comName
,[M_APIユーザ].[FcMode] AS fcMode
,[M_APIユーザ].[APIユーザID] AS apiUserId
,[M_APIユーザ].[APIユーザパスワード] AS apiUserPassword
 FROM [M_APIクライアント] WITH (NOLOCK)
 LEFT JOIN [M_APIユーザ] WITH (NOLOCK)
        ON [M_APIユーザ].[クライアントID] = [M_APIクライアント].[クライアントID]
 LEFT JOIN [M_企業] WITH (NOLOCK)
        ON [M_企業].[企業CD] = [M_APIユーザ].[ComCode]
WHERE [M_APIユーザ].[クライアントID] = :clientId
  AND [M_APIユーザ].[APIユーザID] = :apiUserId
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('clientId', $clientId);
        $stmt->bindStrValue('apiUserId', $apiUserId);

        return $stmt->selectFirstRow();
    }
    //endregion

    //region deleteで使用するメソッド
    /**
     * 削除処理
     *
     * [M_APIユーザ]のレコード削除
     *
     * @param string $clientId クライアントID
     * @param string $userId   APIユーザID
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteTable(string $clientId, string $userId)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [M_APIユーザ]
 WHERE [クライアントID] = :clientId
   AND [APIユーザID] = :userId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('clientId', $clientId);
        $stmt->bindStrValue('userId', $userId);
        //SQL実行
        $stmt->executeSql();
    }
    //endregion

    //region その他メソッド

    /**
     * ランダム文字列生成 (APIユーザID)。
     *
     * @return string ランダム文字列
     */
    private function createUserId(): string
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
     * ランダム文字列生成 (パスワード)。
     *
     * @return string ランダム文字列
     */
    private function createPassword(): string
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
