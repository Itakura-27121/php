<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\Food\LDownloadLogDao;
use App\Common\Dao\Food\LPreviewLogDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\EnableFilter;
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use App\Controller\Food\Api\Dao\ConfigurePdfDao;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;
use DateTimeImmutable;


/**
 * 「APIクライアントマスタ」画面のDAOクラス。
 *
 * TODO: DAOのテンプレートについては、全てSQL記述のサンプルなので、製造完了前に使用しないメソッドを「全て」削除すること
 * TODO: サンプルメソッドをそのままないしは改変して利用する場合、「region」によるグループ分けは再構成すること
 * TODO: 「プロトタイプ」「proto」と言ったサンプルの残骸が残らないようにしてください
 *
 * TODO: ソースコードのルールについて
 * TODO: ・以下のURLを確認しておくこと
 * TODO:   https://cosmicb-2s.backlog.com/alias/wiki/239299 - コーディング規約/PHP
 * TODO:   https://cosmicb-2s.backlog.com/alias/wiki/239310 - コーディング規約/SQL
 *
 * @category DataAccessObject
 * @version  Rev 2025.5.16 V2A9-1036 「ASPIT」売上管理システム　データ出力用API公開の件（s-1325） 新規作成 by 高柳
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

    //region index等での利用を想定したサンプルメソッド群

    /**
     * 店舗リストの存在チェック処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistTenpoList(array $criteria): bool
    {
        //TODO: このサンプルのようにＤＡＯから他のＤＡＯのメソッドを呼んでもよい。
        $dao = new SelectboxTenpoDao($this->info);
        return $dao->selectExistList($criteria);
    }

    //endregion

    //region getメソッドでの利用を想定したサンプルメソッド
    /**
     * DBシステム日時の取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @return DateTimeImmutable DBシステム日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDatabaseTime(): DateTimeImmutable
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 FORMAT(GETDATE(), 'yyyy/MM/dd HH:mm:ss.fff') AS currentDateTime
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);

        try {
            //単一項目取得
            return date_create_immutable($stmt->selectFirstData());
        } catch (AspitNoRecordException $e) {
            //TODO: あり得ないパターンのAspitNoRecordExceptionはAspitDatabaseUnexpectedExceptionを投げるようにするとよい
            throw new AspitDatabaseUnexpectedException();
        }
    }
    //endregion

    //region load_meisaiで使用するメソッド群
    /**
     * ワークテーブル登録処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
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
,[クライアントシークレット]
,[利用者区分]
,[利用停止フラグ]
,[APIコール最終日時]
)
SELECT
 :createDateTime AS [作成日時]
,:aspitId AS [AspitID]
,[クライアントID]
,[クライアント名称]
,[クライアントシークレット]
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
        if ($this->notEmpty($criteria['protoName'])) {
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

    //region load_layer_detailで使用するメソッド群
    /**
     * 画面表示用データ取得処理。
     *
     *
     * @param array $criteria 検索条件（画面からのリクエストデータ）
     * @return array 設定リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDetailList(array $criteria): array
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
 GROUP BY
 [M_APIクライアント].[クライアント名称]
,[M_APIクライアント].[利用者区分]
,[M_APIクライアント].[クライアントID]
,[M_APIクライアント].[クライアントシークレット]
,[M_APIクライアント].[利用停止フラグ]
,[M_APIクライアント].[APIコール最終日時]
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('clientId', $criteria['clientId']);

        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }

    /**
     * 詳細レイヤ表示用 [M_APIクライアント利用機能]
     *
     *
     * @param string $clientId クライアントID
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectUtilizationFeature_detailTable(string $clientId): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT [M_APIクライアント利用機能].[利用機能]
 FROM [M_APIクライアント利用機能] WITH (NOLOCK)
WHERE [クライアントID] = :clientId
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('clientId', $clientId);

        return $stmt->selectFirstCol();
    }

    //endregion

    //region kickExeCreateWorkメソッドでの利用を想定したサンプルメソッド
    /**
     * 検索条件指定による[W_抽出条件]登録処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $createDateTime [W_バッチ連携抽出条件].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWConditionByCriteria(string $createDateTime, array $criteria, bool $isPreview = false)
    {
        $aspitSession = $this->getAspitSession();
        //事前削除
        $this->deleteWCondition($createDateTime);

        //$optionCriteriaを組み立て
        if ($this->notEmpty($criteria['protoCodeList'])) {
            $protoCodeList = explode("\n", str_replace("\r\n", "\n", $criteria['protoCodeList']));
        } else {
            $protoCodeList = [];
        }
        $optionCriteria = [
            'protoCodeMethod' => $criteria['protoCodeMethod'],
            'protoCodeFrom'   => $criteria['protoCodeFrom'] ?: '',
            'protoCodeTo'     => $criteria['protoCodeTo'] ?: '',
            'protoCodeList'   => implode(',', $protoCodeList),
            'protoName'       => $criteria['protoName'] ?: '',
        ];
        if ($isPreview) {
            //帳票出力形式の設定値取得
            $configurePdfData = $this->selectConfigurePdfData();
            $optionCriteria += [
                'userId'     => $aspitSession->logonUserId(),
                'formatPage' => $configurePdfData['formatPage'],
                'formatDate' => $configurePdfData['formatDate'],
                'formatTime' => $configurePdfData['formatTime'],
            ];
        }

        //登録処理
        $sql = <<<SQL
INSERT INTO [W_バッチ連携抽出条件]
([作成日時]
,[AspitID]
,[対象期間From]
,[対象期間To]
,[オプション条件]
) VALUES
(:createDateTime
,:aspitId
,''
,''
,:optionCriteria
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $aspitSession->aspitId());
        $stmt->bindStrValue('optionCriteria', json_encode($optionCriteria));
        $stmt->executeSql();
    }

    /**
     * [W_バッチ連携抽出条件]の事前削除
     *
     * @param string $createDateTime [作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWCondition(string $createDateTime)
    {
        $sql = 'DELETE FROM [W_バッチ連携抽出条件] WHERE [作成日時] = :createDateTime AND [AspitID] = :aspitId';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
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
 WHERE [クライアントID] = :clientId_1
   AND [更新日付] < :createDateTime
   AND NOT EXISTS(
       SELECT *
         FROM [M_APIユーザ]
        WHERE [クライアントID] = :clientId_2
          AND [利用停止フラグ] = :status
   )
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('clientId_1', $requestData['clientId']);
            $stmt->bindStrValue('clientId_2', $requestData['clientId']);
            $stmt->bindStrValue('createDateTime', $createDateTime);
            $stmt->bindIntValue('status', 1);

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
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateRecordClientSecret(array $requestData, string $updateDateTime): int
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
        return $stmt->executeSql();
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
     * @param array $requestData 画面からのリクエストデータ
     * @param bool  $tableLock   true:テーブルロック有 false:テーブルロック無
     * @return bool
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistsAPIClient(array $requestData, bool $tableLock): bool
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
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('clientName', $requestData['clientName']);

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

    //region previewメソッドでの利用を想定したサンプルメソッド
    /**
     * [SVJ_納品明細書_通常伝票]作成処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * サンプルなのでべたべたに固定値。
     *
     * @param string $createDateTime [SVJ_納品明細書_通常伝票].[作成日時]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkForPdf(string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [SVJ_納品明細書_通常伝票]
([SESSIONID]
,[作成日時]
,[企業CD]
,[企業名]
,[FCｵｰﾅｰ企業優先ﾌﾗｸﾞ]
,[FCｵｰﾅｰ企業CD]
,[FCｵｰﾅｰ企業名]
,[店舗CD]
,[店舗名]
,[部門CD]
,[部門名称]
,[伝票番号]
,[伝票区分]
,[仕入先CD]
,[仕入先名]
,[営業所CD]
,[営業所名]
,[売上日]
,[発注日]
,[納品日]
,[行番号]
,[企業食材CD]
,[企業食材名称]
,[業者食材CD]
,[業者食材名称]
,[規格]
,[入数]
,[発注数量]
,[発注単位]
,[単位]
,[納品数量]
,[単価]
,[食材合計金額]
,[伝票判定区分]
,[伝票符号]
,[税出力区分]
,[外税対象金額]
,[消費税]
,[合計金額]
,[伝票金額]
,[店舗仕入単価設定区分]
,[選択ﾌﾗｸﾞ]
,[納品先CD]
,[納品先名称]
,[納品先住所]
,[伝票発行区分]
,[更新ﾌﾗｸﾞ]
,[摘要文言]
,[配送ﾊﾟﾀｰﾝCD]
,[配送ﾊﾟﾀｰﾝ名称]
)
 VALUES
(:sessionId
,:createDateTime
,0
,''
,0
,0
,''
,0
,''
,0
,''
,0
,0
,0
,''
,0
,''
,''
,''
,''
,0
,''
,''
,''
,''
,''
,0
,0
,''
,''
,0
,0
,0
,0
,0
,0
,0
,0
,0
,0
,0
,1
,''
,''
,''
,0
,0
,''
,0
,''
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('sessionId', substr($this->getAspitID(), 0, 20));
        $stmt->bindStrValue('createDateTime', $createDateTime);
        //INSERT実行
        return $stmt->executeSql();
    }

    /**
     * ワーク存在チェックと帳票用SQL取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $createDateTime [SVJ_納品明細書_通常伝票].[作成日時]
     * @return string 帳票用SQL（※データなし時は空文字・※帳票用SQLはアドホッククエリ）
     * @throws AspitNoRecordException レコードなし時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistWorkAndGetPdfSql(string $createDateTime): string
    {
        $sessionId = substr($this->getAspitID(), 0, 20);
        //SQL構築
        $sql = <<<SQL
SELECT
 [SVJ_納品明細書_通常伝票].*
,CASE WHEN [FCｵｰﾅｰ企業優先ﾌﾗｸﾞ] = '1'
 THEN (CASE WHEN [FCｵｰﾅｰ企業CD] = '0' THEN [企業CD] ELSE ISNULL([FCｵｰﾅｰ企業CD],[企業CD]) END)
 ELSE [企業CD]
 END AS 表示企業CD
,CASE WHEN [FCｵｰﾅｰ企業優先ﾌﾗｸﾞ] = '1'
 THEN (CASE WHEN [FCｵｰﾅｰ企業CD] = '0' THEN [企業名] ELSE ISNULL([FCｵｰﾅｰ企業名],[企業名]) END)
 ELSE [企業名]
 END AS 表示企業名
 FROM [SVJ_納品明細書_通常伝票] WITH(NOLOCK)
 WHERE [SESSIONID] = '$sessionId'
 AND [作成日時] = '$createDateTime'
 AND [選択ﾌﾗｸﾞ] = 1
 ORDER BY
 [企業CD]
,[伝票番号]
,[納品日]
,[行番号]
SQL;
        //存在チェック処理
        $stmt = $this->prepare($sql);
        if ($stmt->selectExistData()) {
            return $sql;
        } else {
            throw new AspitNoRecordException();
        }
    }
    //endregion

    //region kickExePreviewメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_プレビューログF]・[L_プレビュー検索条件F] への登録処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $programId      プログラムID
     * @return string [L_プレビューログF].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertPreviewLogTables(string $createDateTime, array $requestData, string $programId): string
    {
        $criteriaList = [];
        $criteria = '';

        //・コード
        switch ($requestData['protoCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($requestData['protoCodeFrom'])) {
                    $criteria = $requestData['protoCodeFrom'] . '（値指定）';
                } else {
                    $criteria = '指定無し';
                }
                break;
            case CodeMethod::MULTIPLE:
                $protoCodeList = [];
                if ($this->notEmpty($requestData['protoCodeList'])) {
                    $protoCodeList = explode("\n", str_replace("\r\n", "\n", $requestData['protoCodeList']));
                }
                if ($protoCodeList) {
                    $count = count($protoCodeList);
                    $criteria = $protoCodeList[0];
                    if ($count > 1) {
                        $criteria .= ' 他' . ($count - 1) . '件';
                    }
                } else {
                    $criteria = '指定無し';
                }
                break;
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($requestData['protoCodeFrom'])) {
                    $criteria = $requestData['protoCodeFrom'] . '（前方一致）';
                } else {
                    $criteria = '指定無し';
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($requestData['protoCodeFrom'])) {
                    $criteria = $requestData['protoCodeFrom'];
                    $criteria .= ' ～ ';
                    if ($this->notEmpty($requestData['protoCodeTo'])) {
                        $criteria .= $requestData['protoCodeTo'];
                    }
                } else {
                    if ($this->notEmpty($requestData['protoCodeTo'])) {
                        $criteria = ' ～ ' . $requestData['protoCodeTo'];
                    } else {
                        $criteria = '指定無し';
                    }
                }
                break;
        }
        $criteriaList[] = ['name' => 'コード', 'value' => $criteria];

        //・設定リストの取得
        $settingList = $this->selectSettingList();
        if ($settingList['名称検索可否']) {
            if ($this->notEmpty($requestData['protoName'])) {
                $criteria = $requestData['protoName'];
            } else {
                $criteria = '指定無し';
            }
            $criteriaList[] = ['name' => '名称', 'value' => $criteria];
        }


        $dao = new LPreviewLogDao($this->info);
        $shoriId = $dao->insertPreviewLog($createDateTime, $programId, '');
        $dao->insertPreviewCriteria($shoriId, $createDateTime, $criteriaList);
        return $shoriId;
    }

    /**
     * [L_プレビューログF]と[L_プレビュー検索条件F] の削除処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * プレビュー用のバッチ起動処理で通信エラー発生した際に、処理中のレコードを除去するために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $shoriId [L_プレビューログF].[処理ID]
     * @return int 削除行数
     */
    public function deletePreviewLogTables(string $shoriId): int
    {
        $dao = new LPreviewLogDao($this->info);
        return $dao->deletePreviewLogAndCriteria($shoriId);
    }

    /**
     * [M_ユーザ別画面別帳票表示設定]のレコード取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @return array [出力形式(ページ番号), 出力形式(出力日付), 出力形式(出力時間)]
     * @throws AspitDatabaseException
     */
    public function selectConfigurePdfData(): array
    {
        $dao = new ConfigurePdfDao($this->info);
        $result = $dao->selectData($this->getAspitSession()->workComCode(), $this->getAspitSession()->logonUserId(), $this->programId);
        return [$result['formatPage'], $result['formatDate'], $result['formatTime']];
    }
    //endregion

    //region waitPreviewメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_プレビューログF].[処理ｽﾃｰﾀｽ] の取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $shoriId 処理ID
     * @return string [L_プレビューログF].[処理ｽﾃｰﾀｽ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPreviewStatus(string $shoriId): string
    {
        $dao = new LPreviewLogDao($this->info);
        return $dao->selectPreviewStatus($shoriId);
    }

    /**
     * [L_プレビューログF].[処理ｽﾃｰﾀｽ]が100未満だった場合に、999(異常終了)に更新する処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * プレビュー用のバッチ起動処理で起動エラーが発生した際に、処理中のレコードを異常終了にするために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $shoriId [L_プレビューログF].[処理ID]
     * @return int 更新行数
     */
    public function updatePreviewLogStatus_ProcessingToFailed(string $shoriId): int
    {
        $dao = new LPreviewLogDao($this->info);
        return $dao->updatePreviewLogStatus_ProcessingToFailed($shoriId);
    }
    //endregion

    //region kickExeDownloadメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_ダウンロードログF]・[L_ダウンロード検索条件F] への登録処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @param array  $settingList    設定リスト
     * @param string $programId      プログラムID
     * @return string [L_ダウンロードログF].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertDownloadLogTables(string $createDateTime, array $requestData, array $settingList, string $programId): string
    {
        $criteriaList = [];
        $criteria = '';

        //・コード
        switch ($requestData['protoCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($requestData['protoCodeFrom'])) {
                    $criteria = $requestData['protoCodeFrom'] . '（値指定）';
                } else {
                    $criteria = '指定無し';
                }
                break;
            case CodeMethod::MULTIPLE:
                $protoCodeList = [];
                if ($this->notEmpty($requestData['protoCodeList'])) {
                    $protoCodeList = explode("\n", str_replace("\r\n", "\n", $requestData['protoCodeList']));
                }
                if ($protoCodeList) {
                    $count = count($protoCodeList);
                    $criteria = $protoCodeList[0];
                    if ($count > 1) {
                        $criteria .= ' 他' . ($count - 1) . '件';
                    }
                } else {
                    $criteria = '指定無し';
                }
                break;
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($requestData['protoCodeFrom'])) {
                    $criteria = $requestData['protoCodeFrom'] . '（前方一致）';
                } else {
                    $criteria = '指定無し';
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($requestData['protoCodeFrom'])) {
                    $criteria = $requestData['protoCodeFrom'];
                    $criteria .= ' ～ ';
                    if ($this->notEmpty($requestData['protoCodeTo'])) {
                        $criteria .= $requestData['protoCodeTo'];
                    }
                } else {
                    if ($this->notEmpty($requestData['protoCodeTo'])) {
                        $criteria = ' ～ ' . $requestData['protoCodeTo'];
                    } else {
                        $criteria = '指定無し';
                    }
                }
                break;
        }
        $criteriaList[] = ['name' => 'コード', 'value' => $criteria];

        if ($settingList['名称検索可否']) {
            if ($this->notEmpty($requestData['protoName'])) {
                $criteria = $requestData['protoName'];
            } else {
                $criteria = '指定無し';
            }
            $criteriaList[] = ['name' => '名称', 'value' => $criteria];
        }


        $dao = new LDownloadLogDao($this->info);
        $shoriId = $dao->insertDownloadLog($createDateTime, $programId, '');
        $dao->insertDownloadCriteria($shoriId, $createDateTime, $criteriaList);
        return $shoriId;
    }

    /**
     * [L_ダウンロードログF]と[L_ダウンロード検索条件F] の削除処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * ダウンロード用のバッチ起動処理で通信エラー発生した際に、処理中のレコードを除去するために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $shoriId [L_ダウンロードログF].[処理ID]
     * @return int 削除行数
     */
    public function deleteDownloadLogTables(string $shoriId): int
    {
        $dao = new LDownloadLogDao($this->info);
        return $dao->deleteDownloadLogAndCriteria($shoriId);
    }
    //endregion

    //region waitDownloadメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_ダウンロードログF].[処理ｽﾃｰﾀｽ] の取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $shoriId 処理ID
     * @return string [L_ダウンロードログF].[処理ｽﾃｰﾀｽ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDownloadStatus(string $shoriId): string
    {
        $dao = new LDownloadLogDao($this->info);
        return $dao->selectDownloadStatus($shoriId);
    }

    /**
     * [L_ダウンロードログF].[処理ｽﾃｰﾀｽ]が100未満だった場合に、999(異常終了)に更新する処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * ダウンロード用のバッチ起動処理で起動エラーが発生した際に、処理中のレコードを異常終了にするために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $shoriId [L_ダウンロードログF].[処理ID]
     * @return int 更新行数
     */
    public function updateDownloadLogStatus_ProcessingToFailed(string $shoriId): int
    {
        $dao = new LDownloadLogDao($this->info);
        return $dao->updateDownloadLogStatus_ProcessingToFailed($shoriId);
    }
    //endregion

    //region uploadFileメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_アップロードログF] への登録処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $targetFileName 処理対象ファイル名
     * @param string $targetFilePath 処理対象のファイルパス
     * @return string [L_アップロードログF].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertUploadLog(string $targetFileName, string $targetFilePath): string
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [L_アップロードログF]
([実行日時]
,[ProgramId]
,[実行ユーザID]
,[ログオン利用者区分]
,[作業ユーザ企業CD]
,[作業ユーザ店舗CD]
,[ファイル名]
,[処理対象ファイルパス]
)
VALUES
(replace(CONVERT(varchar, getdate(), 121), '-', '/')
,:programId
,:logonUserId
,:logonUserType
,:kigyoCode
,:tenpoCode
,CONVERT(varchar(200), :targetFileName)
,:targetFilePath
)
SQL;
        $aspitSession = $this->getAspitSession();
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('programId', $this->programId);
        $stmt->bindStrValue('logonUserId', $aspitSession->logonUserId());
        $stmt->bindStrValue('logonUserType', $aspitSession->logonUserType());
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        $stmt->bindIntValue('tenpoCode', $aspitSession->workBrcCode());
        $stmt->bindStrValue('targetFileName', $targetFileName);
        $stmt->bindStrValue('targetFilePath', $targetFilePath);
        //INSERT実行
        $rowCount = $stmt->executeSql();
        if ($rowCount > 0) {
            //処理IDの取得
            $shoriId = $this->conn->lastInsertId();
            if (is_numeric($shoriId)) {
                return $shoriId;
            } else {
                throw new AspitDatabaseUnexpectedException();
            }
        } else {
            throw new AspitDatabaseUnexpectedException();
        }
    }

    /**
     * [L_アップロードログF].[処理ｽﾃｰﾀｽ]を異常終了に更新する処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $shoriId [L_アップロードログF].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateUploadLogStatusFailed(string $shoriId)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [L_アップロードログF] SET
 [処理ｽﾃｰﾀｽ] = 999
 WHERE [処理ID] = :shoriId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('shoriId', $shoriId);
        //UPDATE実行
        $stmt->executeSql();
    }
    //endregion

    //region waitUploadメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_アップロードログF].[処理ｽﾃｰﾀｽ] の取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $shoriId 処理ID
     * @return string [L_アップロードログF].[処理ｽﾃｰﾀｽ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectUploadLogStatus(string $shoriId): string
    {
        //SQL構築
        $sql = 'SELECT [処理ｽﾃｰﾀｽ] FROM [L_アップロードログF] WITH(NOLOCK) WHERE [処理ID] = :shoriId';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        //単一項目取得用
        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return LStatusCode::NG;
        }
    }

    /**
     * [L_アップロードログF].[処理ｽﾃｰﾀｽ]が100未満だった場合に、999(異常終了)に更新する処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * アップロード用のバッチ起動処理で起動エラーが発生した際に、処理中のレコードを異常終了にするために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $shoriId [L_アップロードログF].[処理ID]
     * @return int 更新行数
     */
    public function updateUploadLogStatus_ProcessingToFailed(string $shoriId): int
    {
        try {
            //SQL構築
            $sql = <<<SQL
UPDATE [L_アップロードログF] SET
 [処理ｽﾃｰﾀｽ] = 999
 WHERE [処理ID] = :shoriId
   AND [処理ｽﾃｰﾀｽ] < 100
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('shoriId', $shoriId);
            //DELETE実行
            return $stmt->executeSql();
        } catch (AspitDatabaseException $ignore) {
            return 0;
        }
    }
    //endregion

    //region loadHistoryLayerメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_ダウンロードログF] の取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $fcmode   FCMode
     * @param int    $keepDays 表示日数
     * @return array [L_ダウンロードログF]の２次元配列
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDownloadLog(string $fcmode, int $keepDays): array
    {
        $dao = new LDownloadLogDao($this->info);
        return $dao->selectListOfDownloadLog($fcmode, $this->programId, $keepDays);
    }

    /**
     * [L_ダウンロード検索条件F] の取得処理（ダウンロード実行履歴の検索条件の取得）。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $fcmode   FCMode
     * @param int    $keepDays 表示日数
     * @return array ３次元配列（ [ 処理ID =>[L_ダウンロード検索条件F]の２次元配列 ] という構造）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDownloadCriteria(string $fcmode, int $keepDays): array
    {
        $dao = new LDownloadLogDao($this->info);
        return $dao->selectListOfDownloadCriteria($fcmode, $this->programId, $keepDays);
    }

    /**
     * [L_アップロードログF] の取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param int $limitCount 抽出件数
     * @return array [L_アップロードログF]の２次元配列
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectUploadHistory(int $limitCount): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT TOP 100
 [処理ID]
,[実行日時]
,[実行ユーザID]
,[処理ｽﾃｰﾀｽ]
,[対象件数]
,[処理件数]
,[エラー件数]
,[ファイル名]
,[処理対象ファイルパス]
,[バックアップファイルパス]
,[エラーファイルパス]
 FROM [L_アップロードログF] AS ログ WITH(NOLOCK)
 WHERE ログ.[ProgramId] = :programId
 AND ログ.[作業ユーザ企業CD] = :kigyoCode
 AND ログ.[ログオン利用者区分] = :logonUserType
 ORDER BY ログ.[実行日時] DESC
SQL;
        $aspitSession = $this->getAspitSession();
        $sql = str_replace('TOP 100', "TOP $limitCount", $sql);
        if ($aspitSession->logonUserType() === UserType::ASPIT) {
            //管理者ユーザは一般ユーザの履歴を参照可能
            $sql = str_replace('AND ログ.[ログオン利用者区分] = :logonUserType', '', $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('programId', $this->programId);
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        if ($aspitSession->logonUserType() !== UserType::ASPIT) {
            $stmt->bindIntValue('logonUserType', $aspitSession->logonUserType());
        }
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * [L_プレビューログF] の取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $fcmode   FCMode
     * @param int    $keepDays 表示日数
     * @return array [L_プレビューログF]の２次元配列
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPreviewLog(string $fcmode, int $keepDays): array
    {
        $dao = new LPreviewLogDao($this->info);
        return $dao->selectListOfPreviewLog($fcmode, $this->programId, $keepDays);
    }

    /**
     * [L_プレビュー検索条件F] の取得処理（プレビュー実行履歴の検索条件の取得）。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $fcmode   FCMode
     * @param int    $keepDays 表示日数
     * @return array ３次元配列（ [ 処理ID =>[L_プレビュー検索条件F]の２次元配列 ] という構造）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPreviewCriteria(string $fcmode, int $keepDays): array
    {
        $dao = new LPreviewLogDao($this->info);
        return $dao->selectListOfPreviewCriteria($fcmode, $this->programId, $keepDays);
    }

    /**
     * [L_ダウンロードログF] の取得処理（ダウンロードファイルパスの取得）。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $shoriId   処理ID
     * @param string $fcmode    FCMode
     * @param string $programId プログラムID
     * @return array [ダウンロード指定用のファイル名, ダウンロードさせるファイルのパス]
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコード無し時
     */
    public function selectDownloadFileInfo(string $shoriId, string $fcmode, string $programId): array
    {
        $dao = new LDownloadLogDao($this->info);
        return $dao->selectDownloadFilePaths($shoriId, $fcmode, $programId);
    }

    /**
     * [L_アップロードログF] の取得処理（ダウンロードファイルパスの取得）。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $shoriId 処理ID
     * @return array [ダウンロード指定用のファイル名, ダウンロードさせるファイルのパス]
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコード無し時
     */
    public function selectUploadFileInfo(string $shoriId): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 ログ.[ファイル名]
,ログ.[バックアップファイルパス]
 FROM [L_アップロードログF] AS ログ WITH(NOLOCK)
 WHERE ログ.[処理ID] = :shoriId
 AND ログ.[ProgramId] = :programId
 AND ログ.[作業ユーザ企業CD] = :kigyoCode
SQL;
        $aspitSession = $this->getAspitSession();

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        $stmt->bindStrValue('programId', $this->programId);
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        //１次元配列取得用
        $fileInfo = $stmt->selectFirstRow();
        $fileName = $fileInfo['ファイル名'];
        $filePath = $fileInfo['バックアップファイルパス'];
        return [$fileName, $filePath];
    }

    /**
     * [L_アップロードログF] の取得処理（エラーファイルパスの取得）。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $shoriId 処理ID
     * @return array [ダウンロード指定用のファイル名, ダウンロードさせるファイルのパス]
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコード無し時
     */
    public function selectUploadErrorFileInfo(string $shoriId): array
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT
 ログ.[ファイル名]
,ログ.[エラーファイルパス]
 FROM [L_アップロードログF] AS ログ WITH(NOLOCK)
 WHERE ログ.[処理ID] = :shoriId
 AND ログ.[ProgramId] = :programId
 AND ログ.[作業ユーザ企業CD] = :kigyoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        //１次元配列取得用
        $fileInfo = $stmt->selectFirstRow();
        $fileName = 'err_' . $fileInfo['ファイル名'];
        $filePath = $fileInfo['エラーファイルパス'];
        return [$fileName, $filePath];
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
        $symbols = ['!', '@', '#', '$', '%', '^', '*', '_', '-', '+', '=', '.', '?', ':', ';', '{', '}', '|', '~', '[', ']'];
        $str = array_merge(range('a', 'z'), range('0', '9'), range('A', 'Z'), $symbols);
        $r_str = null;
        $textLength = 30;
        for ($i = 0; $i < $textLength; $i++) {
            $r_str .= $str[rand(0, count($str) - 1)];
        }
        return $r_str;
    }
    //endregion
}
