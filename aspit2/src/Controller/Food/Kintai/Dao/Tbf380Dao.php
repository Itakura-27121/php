<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Kintai\Dao;

//インポート
use App\Common\Dao\Food\Kintai\BaseKintaiDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\EnableFilter;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;


/**
 * 「マスタ／認証時画像照会」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 22.6.14  No.196 (株)トリプルアイズ顔認証システム連携機能追加（s-1083） 新規作成 by 吉村
 */
class Tbf380Dao extends BaseKintaiDao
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

    //region index等での利用メソッド群

    /**
     * [M_ﾀｲﾑﾚｺｰﾀﾞｰ]の存在チェック処理。
     *
     * @param string $kigyoCode 企業CD
     * @return bool レコード有無
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistTimeRecorderMaster(string $kigyoCode): bool
    {
        $sql = <<<SQL
SELECT * FROM [M_ﾀｲﾑﾚｺｰﾀﾞｰ] WITH (NOLOCK)
WHERE [企業CD] = :kigyoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * [M_ﾀｲﾑﾚｺｰﾀﾞｰ]の顔認証のレコード存在チェック処理。
     *
     * @param string $kigyoCode 企業CD
     * @return bool 顔認証のレコード有無
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistFaceIdentify(string $kigyoCode): bool
    {
        $sql = <<<SQL
SELECT * FROM [M_ﾀｲﾑﾚｺｰﾀﾞｰ] WITH (NOLOCK)
WHERE [企業CD] = :kigyoCode
AND [個人認証方式ﾌﾗｸﾞ] IN (4, 5)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * 店舗リストの存在チェック処理。
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistTenpoList(array $criteria): bool
    {
        $dao = new SelectboxTenpoDao($this->info);
        return $dao->selectExistList($criteria);
    }
    //endregion

    //region ワークテーブルの操作関連のメソッド群
    /**
     * ワークテーブル登録処理。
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
        if ($criteria['imageType'] === 'identify') {
            $rowCount = $this->insertWorkByCriteria_identify($createDateTime, $criteria);
        } else {
            $rowCount = $this->insertWorkByCriteria_person($createDateTime, $criteria);
        }
        //行番号の更新
        $this->updateWorkRowNumber($createDateTime);
        return $rowCount;
    }

    /**
     * ワークテーブル事前削除
     *
     * @param string $createDateTime [WB_マスタ認証時画像照会].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkTable(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[WB_マスタ認証時画像照会]
 WHERE [dbo].[WB_マスタ認証時画像照会].[作成日時] = :createDateTime
 AND [dbo].[WB_マスタ認証時画像照会].[AspitID] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * 検索条件指定によるワークテーブル登録処理（マスタ顔画像）。
     *
     * @param string $createDateTime [WB_マスタ認証時画像照会].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkByCriteria_person(string $createDateTime, array $criteria): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WB_マスタ認証時画像照会] (
 [作成日時]
,[AspitID]
,[企業CD]
,[社員CD]
,[表示用社員CD]
,[氏名]
,[社員区分]
,[店舗CD]
,[店舗名称]
)
SELECT
 :createDateTime AS [作成日時]
,:aspitId AS [AspitID]
,[M_社員].[企業CD]
,[M_社員].[社員CD]
,[M_社員].[表示用社員CD]
,[M_社員].[氏名]
,[M_社員].[社員区分]
,[M_店舗].[店舗CD]
,[M_店舗].[店舗名称]
 FROM [M_社員] WITH(NOLOCK)
 INNER JOIN [M_店舗] WITH(NOLOCK)
 ON [M_店舗].[企業CD] = [M_社員].[企業CD]
 AND [M_店舗].[店舗CD] = CASE WHEN [M_社員].[新店舗開始日] <= CONVERT(VARCHAR, GETDATE(), 111) THEN [M_社員].[新店舗CD] ELSE [M_社員].[店舗CD] END
 WHERE [M_社員].[企業CD] = :kigyoCode
 AND EXISTS (SELECT * FROM [M_マスタ顔画像] WHERE [M_マスタ顔画像].[企業CD] = [M_社員].[企業CD] AND [M_マスタ顔画像].[社員CD] = [M_社員].[社員CD])
SQL;
        $aspitSession = $this->getAspitSession();
        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $aspitSession->aspitId());
        $parameterInfoList->addIntValue('kigyoCode', $aspitSession->workComCode());

        //---------------------------------------------------------
        // ここまでがINSERT～SELECT～FROM～JOIN～WHERE句固定条件の部分
        // 残りの条件は後述
        //---------------------------------------------------------

        //--------------------
        // 店舗名
        //--------------------
        if ($this->notEmpty($criteria['tenpo'])) {
            $tenpoList = $criteria['tenpo'];
            if ($tenpoList && !in_array('0', $tenpoList)) {
                $parameterList = [];
                for ($idx = 0; $idx < count($criteria['tenpo']); $idx++) {
                    $parameter = 'tenpoCode_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                    $parameterList[] = ':' . $parameter;
                    $parameterInfoList->addIntValue($parameter, $criteria['tenpo'][$idx]);
                }
                $sql .= ' AND [M_店舗].[店舗CD] IN (' . implode(',', $parameterList) . ')';
            }
        }

        //--------------------
        // 従業員
        //--------------------
        if ($this->notEmpty($criteria['employeeCode'])) {
            $sql .= ' AND [M_社員].[表示用社員CD] = :employeeCode';
            $parameterInfoList->addIntValue('employeeCode', $criteria['employeeCode']);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        //INSERT実行
        return $stmt->executeSql();
    }

    /**
     * 検索条件指定によるワークテーブル登録処理（認証時顔画像）。
     *
     * @param string $createDateTime [WB_マスタ認証時画像照会].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkByCriteria_identify(string $createDateTime, array $criteria): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WB_マスタ認証時画像照会] (
 [作成日時]
,[AspitID]
,[企業CD]
,[認証日時]
,[社員CD]
,[表示用社員CD]
,[氏名]
,[社員区分]
,[店舗CD]
,[店舗名称]
,[認証成否フラグ]
,[打刻日時]
)
SELECT
 :createDateTime AS [作成日時]
,:aspitId AS [AspitID]
,[L_認証時顔画像].[企業CD]
,[L_認証時顔画像].[認証日時]
,[L_認証時顔画像].[社員CD]
,ISNULL([M_社員].[表示用社員CD], 0) AS 表示用社員CD
,ISNULL([M_社員].[氏名], '') AS 氏名
,ISNULL([M_社員].[社員区分], -1) AS 社員区分
,ISNULL([M_店舗].[店舗CD], 0) AS 店舗CD
,ISNULL([M_店舗].[店舗名称], '') AS 店舗名称
,[L_認証時顔画像].[認証成否フラグ]
,[L_認証時顔画像].[打刻日時]
 FROM [L_認証時顔画像] WITH(NOLOCK)
 LEFT JOIN [M_社員] WITH(NOLOCK)
 ON [M_社員].[企業CD] = [L_認証時顔画像].[企業CD]
 AND [M_社員].[社員CD] = [L_認証時顔画像].[社員CD]
 LEFT JOIN [M_店舗] WITH(NOLOCK)
 ON [M_店舗].[企業CD] = [M_社員].[企業CD]
 AND [M_店舗].[店舗CD] = CASE WHEN [M_社員].[新店舗開始日] <= CONVERT(VARCHAR, GETDATE(), 111) THEN [M_社員].[新店舗CD] ELSE [M_社員].[店舗CD] END
 WHERE [L_認証時顔画像].[企業CD] = :kigyoCode
 AND [L_認証時顔画像].[認証日時] >= :targetDateFrom
 AND [L_認証時顔画像].[認証日時] < :targetDateTo
SQL;
        $aspitSession = $this->getAspitSession();
        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $aspitSession->aspitId());
        $parameterInfoList->addIntValue('kigyoCode', $aspitSession->workComCode());

        //---------------------------------------------------------
        // ここまでがINSERT～SELECT～FROM～JOIN～WHERE句固定条件の部分
        // 残りの条件は後述
        //---------------------------------------------------------

        //--------------------
        // 店舗名
        //--------------------
        if ($this->notEmpty($criteria['tenpo'])) {
            $tenpoList = $criteria['tenpo'];
            if ($tenpoList && !in_array('0', $tenpoList)) {
                $parameterList = [];
                for ($idx = 0; $idx < count($criteria['tenpo']); $idx++) {
                    $parameter = 'tenpoCode_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                    $parameterList[] = ':' . $parameter;
                    $parameterInfoList->addIntValue($parameter, $criteria['tenpo'][$idx]);
                }
                $sql .= ' AND [M_店舗].[店舗CD] IN (' . implode(',', $parameterList) . ')';
            }
        }

        //--------------------
        // 従業員
        //--------------------
        if ($this->notEmpty($criteria['employeeCode'])) {
            $sql .= ' AND [M_社員].[表示用社員CD] = :employeeCode';
            $parameterInfoList->addIntValue('employeeCode', $criteria['employeeCode']);
        }

        //--------------------
        // 対象期間
        //--------------------
        switch ($criteria['targetDateRange']) {
            case CodeMethod::VALUE:
                $targetDateTo = date_create($criteria['targetDateFrom'])->modify('+1 day')->format(DateTimeUtility::DATE);
                $parameterInfoList->addStrValue('targetDateFrom', $criteria['targetDateFrom']);
                $parameterInfoList->addStrValue('targetDateTo', $targetDateTo);
                break;
            case CodeMethod::RANGE:
                $targetDateTo = date_create($criteria['targetDateTo'])->modify('+1 day')->format(DateTimeUtility::DATE);
                $parameterInfoList->addStrValue('targetDateFrom', $criteria['targetDateFrom']);
                $parameterInfoList->addStrValue('targetDateTo', $targetDateTo);
                break;
        }

        //--------------------
        // 認証成否
        //--------------------
        switch ($criteria['identifyResult']) {
            case EnableFilter::ENABLE:
                $sql .= ' AND [L_認証時顔画像].[認証成否フラグ] = 1';
                break;
            case EnableFilter::DISABLE:
                $sql .= ' AND [L_認証時顔画像].[認証成否フラグ] = 0';
                break;
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        //INSERT実行
        return $stmt->executeSql();
    }

    /**
     * ワークテーブルの行番号更新処理。
     *
     * @param string $createDateTime [WB_マスタ認証時画像照会].[作成日時]
     * @return void
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkRowNumber(string $createDateTime): void
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WB_マスタ認証時画像照会] SET
 [行番号] = TMP.行番号
 FROM
(SELECT
 [WB_マスタ認証時画像照会].[作成日時]
,[WB_マスタ認証時画像照会].[AspitID]
,[WB_マスタ認証時画像照会].[企業CD]
,[WB_マスタ認証時画像照会].[認証日時]
,[WB_マスタ認証時画像照会].[社員CD]
,ROW_NUMBER() OVER (ORDER BY [WB_マスタ認証時画像照会].[認証日時] DESC, [WB_マスタ認証時画像照会].[店舗CD], [WB_マスタ認証時画像照会].[表示用社員CD]) AS 行番号
 FROM [WB_マスタ認証時画像照会]
 WHERE [WB_マスタ認証時画像照会].[作成日時] = :createDateTime
 AND [WB_マスタ認証時画像照会].[AspitID] = :aspitId
) AS TMP
 WHERE TMP.[作成日時] = [WB_マスタ認証時画像照会].[作成日時]
 AND TMP.[AspitID] = [WB_マスタ認証時画像照会].[AspitID]
 AND TMP.[企業CD] = [WB_マスタ認証時画像照会].[企業CD]
 AND TMP.[認証日時] = [WB_マスタ認証時画像照会].[認証日時]
 AND TMP.[社員CD] = [WB_マスタ認証時画像照会].[社員CD]
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        $stmt->executeSql();
    }

    /**
     * [WB_マスタ認証時画像照会]レコード取得処理（ページネーションあり）。
     *
     * @param string     $createDateTime [WB_マスタ認証時画像照会].[作成日時]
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
 FROM [WB_マスタ認証時画像照会] WITH(NOLOCK)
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
 [企業CD]
,[認証日時]
,[社員CD]
,[店舗CD]
,[表示用社員CD]
,[氏名]
,[社員区分]
,CASE [社員区分] WHEN 0 THEN '社員' WHEN 1 THEN 'パート' WHEN 2 THEN 'アルバイト' END AS 社員区分名
,[店舗名称]
,[認証成否フラグ]
,CASE [認証成否フラグ] WHEN 0 THEN '失敗' WHEN 1 THEN '成功' ELSE '' END AS 認証成否
,[打刻日時]
,[行番号]
 FROM [WB_マスタ認証時画像照会] WITH(NOLOCK)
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
        $pagingData->data = $stmt->selectArrayData();
        return $pagingData;
    }

    /**
     * [WB_マスタ認証時画像照会]の行レコード取得処理。
     *
     * @param string $createDateTime [WB_マスタ認証時画像照会].[作成日時]
     * @param string $rowNumber      [WB_マスタ認証時画像照会].[行番号]
     * @return array [WB_マスタ認証時画像照会]の行レコード
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectMeisaiRow(string $createDateTime, string $rowNumber): array
    {
        //SQL構築(表示用リスト取得)
        $sql = <<<SQL
SELECT
 [企業CD]
,[認証日時]
,[社員CD]
,[店舗CD]
,[表示用社員CD]
,[氏名]
,[社員区分]
,CASE [社員区分] WHEN 0 THEN '社員' WHEN 1 THEN 'パート' WHEN 2 THEN 'アルバイト' END AS 社員区分名
,[店舗名称]
,[認証成否フラグ]
,CASE [認証成否フラグ] WHEN 0 THEN '失敗' WHEN 1 THEN '成功' ELSE '' END AS 認証成否
,[打刻日時]
,[行番号]
 FROM [WB_マスタ認証時画像照会] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [行番号] = :rowNumber
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('rowNumber', $rowNumber);
        //１行の全項目取得
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException('', $e);
        }
    }
    //endregion

    //region loadLayerFaceImage()での利用メソッド
    /**
     * [M_マスタ顔画像].[パターンID]のリスト取得処理。
     *
     * @param string $kigyoCode 企業CD
     * @param string $shainCode 社員CD
     * @return array パターンIDリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPatternIdList(string $kigyoCode, string $shainCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [パターンID]
 FROM [M_マスタ顔画像] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
 AND [社員CD] = :shainCode
 ORDER BY [パターンID]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('shainCode', $shainCode);
        //単一項目取得
        return $stmt->selectFirstCol();
    }
    //endregion
}
