<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;


/**
 * 「日報内訳・明細入力マスタ(POS非連動)」画面のDAOクラス。
 *
 *
 * @category DataAccessObject
 * @version  Rev 22.9.20  V2A9-306 売上日報入力の機能追加 新規作成 by 川上
 */
class Tmfm50Dao extends BaseAspitFoodDao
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

    //region index等で利用するメソッド

    /**
     * 店舗リストの存在チェック処理。
     *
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

    //region 明細画面で使用するメソッド

    /**
     * 明細データ取得処理。
     *
     * @param array      $criteria   検索条件（画面からのリクエストデータ）
     * @param PagingItem $pagingData ページネーション用
     * @return PagingItem 検索結果
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPageData_Tenpo(array $criteria, PagingItem $pagingData): PagingItem
    {
        $sql = /** @lang text */
            <<<SQLPARTS
SELECT
 TMP.店舗CD
,TMP.店舗名称
,TMP.入力設定
,TMP.出力設定
FROM (
SQLPARTS;
        $sql .= <<<SQL
SELECT
  0 AS 店舗CD
  , '企業基本設定' AS 店舗名称
  ,CASE WHEN EXISTS (SELECT * FROM [M_営業日報内訳カテゴリ] WITH(NOLOCK) WHERE [M_営業日報内訳カテゴリ].[企業CD]= :kigyoCode0 AND [M_営業日報内訳カテゴリ].[店舗CD]= 0)THEN 1 ELSE 0 END AS 入力設定
  ,CASE WHEN EXISTS (SELECT * FROM [M_営業日報内訳出力カテゴリ設定] WITH(NOLOCK) WHERE [M_営業日報内訳出力カテゴリ設定].[企業CD]=:kigyoCode1 AND [M_営業日報内訳出力カテゴリ設定].[店舗CD]= 0)THEN 1 ELSE 0 END AS 出力設定
  ,0 AS 業態CD
  ,0 AS 地区CD
UNION ALL
   SELECT
     店舗CD
     ,店舗名称
     ,CASE WHEN EXISTS (SELECT * FROM [M_営業日報内訳カテゴリ] WITH(NOLOCK) WHERE [M_営業日報内訳カテゴリ].[企業CD]=[店舗マスタ].[企業CD] AND [M_営業日報内訳カテゴリ].[店舗CD]= [店舗マスタ].[店舗CD])THEN 1 ELSE 0 END AS 入力設定
     ,CASE WHEN EXISTS (SELECT * FROM [M_営業日報内訳出力カテゴリ設定] WITH(NOLOCK) WHERE [M_営業日報内訳出力カテゴリ設定].[企業CD]=[店舗マスタ].[企業CD] AND [M_営業日報内訳出力カテゴリ設定].[店舗CD]= [店舗マスタ].[店舗CD])THEN 1 ELSE 0 END AS 出力設定
     ,業態CD
     ,地区CD
   FROM [M_店舗] AS 店舗マスタ WITH(NOLOCK)
   WHERE 企業CD = :kigyoCode2
     AND 店舗区分 = 0
SQL;

        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addIntValue('kigyoCode0', $this->getAspitSession()->workComCode());
        $parameterInfoList->addIntValue('kigyoCode1', $this->getAspitSession()->workComCode());
        $parameterInfoList->addIntValue('kigyoCode2', $this->getAspitSession()->workComCode());
        //店舗絞込
        if ($criteria['tenpoCodeList'][0] !== '0') {
            $parameterList = [];
            for ($idx = 0; $idx < count($criteria['tenpoCodeList']); $idx++) {
                $parameter = 'tenpoCode_' . str_pad((string)$idx, 4, '0', STR_PAD_LEFT);
                $parameterList[] = ':' . $parameter;
                $parameterInfoList->addIntValue($parameter, $criteria['tenpoCodeList'][$idx]);
            }
            $sql .= ' AND 店舗CD IN (' . implode(',', $parameterList) . ')';
        }

        $sql .= ' AND EXISTS (';
        $sql .= $this->getSelectedTenpoSubQuery($criteria['fcMode'], TenpoKubun::TENPO, $criteria['baseDate'], 'prefix');
        $sql .= ' AND M_店舗.企業CD = 店舗マスタ.企業CD';
        $sql .= ' AND M_店舗.店舗CD = 店舗マスタ.店舗CD';
        $sql .= ' )';

        $sql .= ' ) AS TMP';
        $sql .= ' WHERE 1 = 1';

        //入力設定絞込
        if ($criteria['inputSettings'] === ExistsFilter::EXISTS) {
            //入力設定:設定済
            $sql .= ' AND 入力設定 = 1';
        } else if ($criteria['inputSettings'] === ExistsFilter::NOT_EXISTS) {
            //入力設定:未設定
            $sql .= ' AND 入力設定 = 0';
        }
        //出力設定絞込
        if ($criteria['outputSettings'] === ExistsFilter::EXISTS) {
            //出力設定:設定済
            $sql .= ' AND 出力設定 = 1';
        } else if ($criteria['outputSettings'] === ExistsFilter::NOT_EXISTS) {
            //出力設定:未設定
            $sql .= ' AND 出力設定 = 0';
        }

        //表示順
        $sql .= ' ORDER BY';
        if ($criteria['displayOrder_index'] === '1') {
            //業態コード
            $sql .= '  TMP.[業態CD]';
        } else if ($criteria['displayOrder_index'] === '2') {
            //地区コード
            $sql .= '  TMP.[地区CD]';
        } else {
            //店舗コード
            $sql .= '  TMP.[店舗CD]';
        }

        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        $this->bindSelectedTenpoValue($stmt, $criteria['fcMode'], TenpoKubun::TENPO, $criteria['baseDate'], 'prefix');
        //ページ制御取得
        return $stmt->selectPageData($pagingData);
    }

    //endregion

    //region 入力設定画面で使用するメソッド

    /**
     * [WM_営業日報内訳カテゴリ明細]作成処理。(VIEW03表示時)
     *
     *
     * @param string $createDateTime ワーク作成日時
     * @param string $tenpoCode      店舗CD
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function createWorkCategoryMeisai(string $createDateTime, string $tenpoCode)
    {
        //事前削除
        $this->deleteWorkCategoryMeisai($createDateTime);
        //INSERT実行
        $this->insertWorkCategoryMeisai($createDateTime, $tenpoCode);

    }

    /**
     * [WM_営業日報内訳カテゴリ明細]事前削除処理(VIEW03表示時)
     *
     * @param string $createDateTime ワーク作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteWorkCategoryMeisai(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[WM_営業日報内訳カテゴリ明細]
WHERE [dbo].[WM_営業日報内訳カテゴリ明細].[作成日時] = :createDateTime
AND [dbo].[WM_営業日報内訳カテゴリ明細].[AspitID] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * [WM_営業日報内訳カテゴリ明細]登録処理(VIEW03表示時)
     *
     * @param string $createDateTime ワーク作成日時
     * @param string $tenpoCode      店舗CD
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkCategoryMeisai(string $createDateTime, string $tenpoCode)
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [dbo].[WM_営業日報内訳カテゴリ明細]
(
[作成日時]
,[AspitID]
,[行番号]
,[カテゴリCD]
,[明細CD]
,[明細名称]
,[表示順]
,[画面表示可否]
)
SELECT
 :createDateTime AS [作成日時]
, :aspitId AS [AspitID]
, DENSE_RANK () OVER (PARTITION BY [M_営業日報内訳カテゴリ].[企業CD],[M_営業日報内訳カテゴリ].[店舗CD] ORDER BY [M_営業日報内訳カテゴリ].[カテゴリCD])-1 [行番号]
, [M_営業日報内訳カテゴリ].[カテゴリCD]
, ISNULL([明細CD],'0')
, ISNULL([明細名称],'')
, ISNULL([M_営業日報内訳カテゴリ明細].[表示順],'99')
, ISNULL([M_営業日報内訳カテゴリ明細].[画面表示可否],'0')
FROM [M_営業日報内訳カテゴリ] WITH(NOLOCK)
LEFT JOIN [M_営業日報内訳カテゴリ明細] WITH(NOLOCK)
ON [M_営業日報内訳カテゴリ明細].[企業CD] = [M_営業日報内訳カテゴリ].[企業CD]
AND [M_営業日報内訳カテゴリ明細].[店舗CD] = [M_営業日報内訳カテゴリ].[店舗CD]
AND [M_営業日報内訳カテゴリ明細].[カテゴリCD] = [M_営業日報内訳カテゴリ].[カテゴリCD]
WHERE [M_営業日報内訳カテゴリ].[企業CD]=:kigyoCode
AND [M_営業日報内訳カテゴリ].[店舗CD]=:tenpoCode


SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * 複写先店舗リストの取得処理。
     *
     * @param string $tenpoCode 店舗CD
     * @return array 店舗リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectCopyTenpoList(string $tenpoCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
店舗CD
,店舗名称
FROM (
 SELECT
 店舗CD
 ,店舗名称
 FROM M_店舗
 WHERE 企業CD = :kigyoCode
   AND 店舗区分 = 0
 UNION SELECT 0 AS 店舗CD, '企業基本設定' AS 店舗名称
 ) AS TMP
WHERE 店舗CD <> :tenpoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        return $stmt->selectKeyValueData();

    }

    /**
     * 入力設定リストの取得処理。
     *
     * @param string $tenpoCode 店舗CD
     * @return array 入力設定リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectInputSettingList(string $tenpoCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
カテゴリCD
,カテゴリ名称
,明細種区分
,名称入力可否
,件数入力可否
,金額入力可否
,表示順
,画面表示可否
,( SELECT COUNT (*)
     FROM M_営業日報内訳カテゴリ明細
    WHERE M_営業日報内訳カテゴリ.企業CD = M_営業日報内訳カテゴリ明細.企業CD
      AND M_営業日報内訳カテゴリ.店舗CD = M_営業日報内訳カテゴリ明細.店舗CD
      AND M_営業日報内訳カテゴリ.カテゴリCD = M_営業日報内訳カテゴリ明細.カテゴリCD
  ) AS 明細数
 FROM M_営業日報内訳カテゴリ
WHERE 企業CD = :kigyoCode
  AND 店舗CD = :tenpoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        //複数項目取得
        return $stmt->selectArrayData();

    }

    //endregion

    //region 入力設定更新で使用するメソッド

    /**
     * M_営業日報内訳出力カテゴリ集計設定対象の存在チェック処理。
     *
     *
     * @param string $tenpoCode        店舗コード
     * @param array  $categoryCodeList カテゴリコード
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistOutputSetting(string $tenpoCode, array $categoryCodeList): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
FROM M_営業日報内訳出力カテゴリ集計設定対象 WITH(NOLOCK)
WHERE 企業CD = :kigyoCode
AND 店舗CD = :tenpoCode

SQL;

        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $parameterInfoList->addIntValue('tenpoCode', $tenpoCode);
        $parameterList = [];
        for ($idx = 0; $idx < count($categoryCodeList); $idx++) {
            $parameter = 'categoryCode_' . str_pad((string)$idx, 4, '0', STR_PAD_LEFT);
            $parameterList[] = ':' . $parameter;
            $parameterInfoList->addIntValue($parameter, $categoryCodeList[$idx]);
        }
        $sql .= ' AND カテゴリCD IN (' . implode(',', $parameterList) . ')';
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);

        //SQL実行
        return $stmt->selectExistData();

    }

    /**
     * [WM_営業日報内訳カテゴリ明細]更新処理。(VIEW03更新時)
     *
     *
     * @param array $requestData 画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWorkByInputRequestData(array $requestData)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE WM_営業日報内訳カテゴリ明細 SET
[カテゴリCD] = :categoryCode
WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [行番号] = :indexNumber
SQL;


        for ($idx = 0; $idx < $requestData['detailCount_loadLayerView03']; $idx++) {
            //VIEW03の入力データ１行分ずつ更新する
            if (!$requestData['delete_loadLayerView03_' . $idx] && $requestData['meisaiType_' . $idx] === '2') {
                //削除チェックがなく、「明細種類：事前明細項目設定」を選択している行のみ更新
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindIntValue('categoryCode', $requestData['categoryCode_loadLayerView03_' . $idx]);
                $stmt->bindStrValue('createDateTime', $requestData['createDateTime_loadLayerView03']);
                $stmt->bindStrValue('aspitId', $this->getAspitID());
                $stmt->bindIntValue('indexNumber', $idx);

                //更新処理
                $stmt->executeSql();
            }
        }
    }

    /**
     * [M_営業日報内訳カテゴリ]更新処理。(VIEW03)
     *
     *
     * @param array  $criteria       画面(VIEW03)からのリクエストデータ
     * @param string $tenpoCode      店舗コード
     * @param string $updateDateTime 更新日付
     * @return int 登録したデータのレコード数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateInputCategory(array $criteria, string $tenpoCode, string $updateDateTime): int
    {
        $this->deleteInputCategory($tenpoCode);
        $this->deleteInputCategoryMeisai($tenpoCode);
        return $this->insertInputCategory($criteria, $tenpoCode, $updateDateTime);
    }

    /**
     * [M_営業日報内訳カテゴリ]事前削除処理(VIEW03更新時)
     *
     *
     * @param string $tenpoCode 店舗コード
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteInputCategory(string $tenpoCode)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[M_営業日報内訳カテゴリ]
WHERE [dbo].[M_営業日報内訳カテゴリ].[企業CD] = :kigyoCode
AND [dbo].[M_営業日報内訳カテゴリ].[店舗CD] = :tenpoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        //SQL実行
        $stmt->executeSql();

    }

    /**
     * [M_営業日報内訳カテゴリ明細]事前削除処理(VIEW03更新時)
     *
     *
     * @param string $tenpoCode 店舗コード
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteInputCategoryMeisai(string $tenpoCode)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[M_営業日報内訳カテゴリ明細]
WHERE [dbo].[M_営業日報内訳カテゴリ明細].[企業CD] = :kigyoCode
AND [dbo].[M_営業日報内訳カテゴリ明細].[店舗CD] = :tenpoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        //SQL実行
        $stmt->executeSql();

    }

    /**
     * [M_営業日報内訳カテゴリ]登録処理。(VIEW03更新時)
     *
     *
     * @param array  $criteria       画面(VIEW03)からのリクエストデータ
     * @param string $tenpoCode      店舗コード
     * @param string $updateDateTime 更新日付
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertInputCategory(array $criteria, string $tenpoCode, string $updateDateTime): int
    {

        if (!$criteria['insertFlag']) {
            //登録するデータが存在しない場合
            return 0;
        }

        //SQL構築
        $sql = <<<SQL
INSERT INTO [dbo].[M_営業日報内訳カテゴリ]
(
[企業CD]
,[店舗CD]
,[カテゴリCD]
,[カテゴリ名称]
,[明細種区分]
,[名称入力可否]
,[件数入力可否]
,[金額入力可否]
,[表示順]
,[画面表示可否]
,[ユーザID]
,[更新日付]
)
VALUES (:kigyoCode, :tenpoCode, :categoryCode, :categoryName, :meisaiType, :displayItemName, :displayItemCount, :displayItemPrice, :displayOrder, :displayControl, :userId, :updateDateTime)
SQL;
        $parameterInfoList = new ParameterInfoList();

        $sqlValueList = [];
        for ($idx = 0; $idx < $criteria['detailCount_loadLayerView03']; $idx++) {
            if (!$criteria['delete_loadLayerView03_' . $idx]) {
                //削除チェックがある行は飛ばす
                //デフォルト値の追加によりチェックボックスの漏れを防止
                $criteria += [
                    'displayItemName_' . $idx                => '0',
                    'displayItemCount_' . $idx               => '0',
                    'displayControl_loadLayerView03_' . $idx => '0',
                ];
                $index = str_pad((string)$idx, 4, '0', STR_PAD_LEFT);
                $sqlValueList[] = '(:kigyoCode' . $index . ', :tenpoCode' . $index . ', :categoryCode' . $index . ', :categoryName' . $index . ', :meisaiType' . $index . ', :displayItemName' . $index . ', :displayItemCount' . $index . ', :displayItemPrice' . $index . ', :displayOrder' . $index . ', :displayControl' . $index . ', :userId' . $index . ', :updateDateTime' . $index . ')'; //配列に追加

                $parameterInfoList->addIntValue('kigyoCode' . $index, $this->getAspitSession()->workComCode());
                $parameterInfoList->addIntValue('tenpoCode' . $index, $tenpoCode);
                $parameterInfoList->addIntValue('categoryCode' . $index, $criteria['categoryCode_loadLayerView03_' . $idx]);
                $parameterInfoList->addStrValue('categoryName' . $index, $criteria['categoryName_loadLayerView03_' . $idx]);
                $parameterInfoList->addIntValue('meisaiType' . $index, $criteria['meisaiType_' . $idx]);
                $parameterInfoList->addIntValue('displayItemName' . $index, $criteria['meisaiType_' . $idx] === '0' ? $criteria['displayItemName_' . $idx] : '0');
                $parameterInfoList->addIntValue('displayItemCount' . $index, $criteria['meisaiType_' . $idx] === '0' ? $criteria['displayItemCount_' . $idx] : '0');
                $parameterInfoList->addIntValue('displayItemPrice' . $index, $criteria['meisaiType_' . $idx] === '0' ? '1' : '0');
                $parameterInfoList->addIntValue('displayOrder' . $index, $criteria['displayOrder_loadLayerView03_' . $idx] ?: 99);
                $parameterInfoList->addIntValue('displayControl' . $index, $criteria['displayControl_loadLayerView03_' . $idx]);
                $parameterInfoList->addStrValue('userId' . $index, $this->getAspitSession()->logonUserId());
                $parameterInfoList->addStrValue('updateDateTime' . $index, $updateDateTime);
            }
        }

        $search = '(:kigyoCode, :tenpoCode, :categoryCode, :categoryName, :meisaiType, :displayItemName, :displayItemCount, :displayItemPrice, :displayOrder, :displayControl, :userId, :updateDateTime)';
        $replace = implode(',', $sqlValueList);
        $sql = str_replace($search, $replace, $sql);

        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        //SQL実行
        $rowCount = $stmt->executeSql();

        //[M_営業日報内訳カテゴリ明細]登録処理
        $this->insertInputCategoryMeisai($criteria['createDateTime_loadLayerView03'], $tenpoCode, $updateDateTime);

        return $rowCount;
    }

    /**
     * [M_営業日報内訳カテゴリ明細]登録処理。(VIEW03更新時)
     *
     *
     * @param string $createDateTime ワークの作成日時
     * @param string $tenpoCode      店舗コード
     * @param string $updateDateTime 更新日付
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertInputCategoryMeisai(string $createDateTime, string $tenpoCode, string $updateDateTime)
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [M_営業日報内訳カテゴリ明細]
(
[企業CD]
,[店舗CD]
,[カテゴリCD]
,[明細CD]
,[明細名称]
,[表示順]
,[画面表示可否]
,[ユーザID]
,[更新日付]
)
SELECT
[M_営業日報内訳カテゴリ].[企業CD]
,[M_営業日報内訳カテゴリ].[店舗CD]
,[WM_営業日報内訳カテゴリ明細].[カテゴリCD]
,[WM_営業日報内訳カテゴリ明細].[明細CD]
,[WM_営業日報内訳カテゴリ明細].[明細名称]
,[WM_営業日報内訳カテゴリ明細].[表示順]
,[WM_営業日報内訳カテゴリ明細].[画面表示可否]
, :userId
, :updateDateTime
FROM [M_営業日報内訳カテゴリ]
INNER JOIN [WM_営業日報内訳カテゴリ明細]
ON [WM_営業日報内訳カテゴリ明細].[カテゴリCD] = [M_営業日報内訳カテゴリ].[カテゴリCD]
WHERE  [M_営業日報内訳カテゴリ].[企業CD] = :kigyoCode
AND [M_営業日報内訳カテゴリ].[店舗CD] = :tenpoCode
AND [M_営業日報内訳カテゴリ].[明細種区分] = 2
AND [WM_営業日報内訳カテゴリ明細].[作成日時] = :createDateTime
AND [WM_営業日報内訳カテゴリ明細].[AspitID] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());

        //SQL実行
        $stmt->executeSql();
    }

    /**
     * 入力設定複写登録に伴う出力設定更新処理。(VIEW03)
     *
     *
     * @param string $tenpoCode      店舗コード
     * @param string $updateDateTime 更新日付
     * @param string $tenpoCodeFrom  複写元店舗コード
     * @return int 登録したデータのレコード数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function copyOutputCategorySettings(string $tenpoCode, string $updateDateTime, string $tenpoCodeFrom): int
    {

        $this->deleteOutputCategory($tenpoCode);
        $this->deleteOutputCategoryGroup($tenpoCode);
        $this->deleteOutputCategoryGroupTarget($tenpoCode);
        return $this->copyOutputCategory($tenpoCodeFrom, $tenpoCode, $updateDateTime);

    }

    /**
     * [M_営業日報内訳出力カテゴリ設定]_複写登録処理。
     *
     * @param string $tenpoCodeFrom  複写元店舗コード
     * @param string $tenpoCode      　複写先店舗コード
     * @param string $updateDateTime 更新日付
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function copyOutputCategory(string $tenpoCodeFrom, string $tenpoCode, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL

INSERT INTO [dbo].[M_営業日報内訳出力カテゴリ設定]
(
[企業CD]
,[店舗CD]
,[出力カテゴリCD]
,[POSデータ区分]
,[表示順]
,[ユーザID]
,[更新日付]
)
SELECT
企業CD
,:tenpoCode AS 店舗CD
,[出力カテゴリCD]
,[POSデータ区分]
,[表示順]
,:userId AS ユーザID
,:updateDateTime AS 更新日付
FROM [M_営業日報内訳出力カテゴリ設定] WITH(NOLOCK)
WHERE 企業CD = :kigyoCode
AND 店舗CD = :tenpoCodeFrom

SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCodeFrom', $tenpoCodeFrom);
        //複数項目取得
        $rouCount = $stmt->executeSql();

        //[M_営業日報内訳出力カテゴリ集計設定]複写登録処理
        $this->copyOutputCategoryGroup($tenpoCodeFrom, $tenpoCode, $updateDateTime);
        //[M_営業日報内訳出力カテゴリ集計設定対象]複写登録処理
        $this->copyOutputCategoryGroupTarget($tenpoCodeFrom, $tenpoCode, $updateDateTime);

        return $rouCount;

    }

    /**
     * [M_営業日報内訳出力カテゴリ集計設定]_複写登録処理。
     *
     * @param string $tenpoCodeFrom  複写元店舗コード
     * @param string $tenpoCode      　複写先店舗コード
     * @param string $updateDateTime 更新日付
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function copyOutputCategoryGroup(string $tenpoCodeFrom, string $tenpoCode, string $updateDateTime)
    {
        //SQL構築
        $sql = <<<SQL

INSERT INTO [M_営業日報内訳出力カテゴリ集計設定]
(
[企業CD]
,[店舗CD]
,[出力カテゴリCD]
,[集計明細CD]
,[集計明細名称]
,[ユーザID]
,[更新日付]
)
SELECT
企業CD
,:tenpoCode AS 店舗CD
,出力カテゴリCD
,集計明細CD
,[集計明細名称]
,:userId AS ユーザID
,:updateDateTime AS 更新日付
FROM [M_営業日報内訳出力カテゴリ集計設定] WITH(NOLOCK)
WHERE 企業CD = :kigyoCode
AND 店舗CD = :tenpoCodeFrom

SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCodeFrom', $tenpoCodeFrom);
        //複数項目取得
        $stmt->executeSql();

    }

    /**
     * [M_営業日報内訳出力カテゴリ集計設定対象]_複写登録処理。
     *
     * @param string $tenpoCodeFrom  複写元店舗コード
     * @param string $tenpoCode      　複写先店舗コード
     * @param string $updateDateTime 更新日付
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function copyOutputCategoryGroupTarget(string $tenpoCodeFrom, string $tenpoCode, string $updateDateTime)
    {
        //SQL構築
        $sql = <<<SQL

INSERT INTO [M_営業日報内訳出力カテゴリ集計設定対象]
(
[企業CD]
,[店舗CD]
,[出力カテゴリCD]
,[集計明細CD]
,[カテゴリCD]
,[ユーザID]
,[更新日付]
)
SELECT
企業CD
,:tenpoCode AS 店舗CD
,出力カテゴリCD
,集計明細CD
,カテゴリCD
,:userId AS ユーザID
,:updateDateTime AS 更新日付
FROM M_営業日報内訳出力カテゴリ集計設定対象 WITH(NOLOCK)
WHERE 企業CD = :kigyoCode
AND 店舗CD = :tenpoCodeFrom

SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCodeFrom', $tenpoCodeFrom);
        //複数項目取得
        $stmt->executeSql();

    }

    //endregion

    //region 入力_明細設定画面で使用するメソッド

    /**
     * 入力設定_明細設定のデータ取得処理。
     *
     * @param string $createDateTime 作成日時
     * @param string $indexNumber    行番号
     * @return array 明細設定リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectMeisaiSettingList(string $createDateTime, string $indexNumber): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
明細CD
,明細名称
,表示順
,画面表示可否
FROM [dbo].[WM_営業日報内訳カテゴリ明細] WITH(NOLOCK)
WHERE 作成日時 = :createDateTime
AND AspitID = :aspitId
AND 行番号 = :indexNumber
AND NOT 明細CD = 0
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('indexNumber', $indexNumber);
        //複数項目取得
        return $stmt->selectArrayData();

    }

    /**
     * [WM_営業日報内訳カテゴリ明細]一時保存処理。(VIEW04)
     *
     *
     * @param array $criteria 画面(VIEW04)からのリクエストデータ
     * @return int 一時保存したデータのレコード数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkTempCategoryMeisai(array $criteria): int
    {

        if ($criteria['insertFlag']) {
            //登録するデータが存在する場合
            $this->deleteWorkCategoryMeisaiByCategoryCode($criteria);
            return $this->insertWorkCategoryMeisaiByCategoryCode($criteria);
        } else {
            //登録するデータが存在しない場合
            $this->deleteWorkCategoryMeisaiByCategoryCode($criteria);
            return 0;
        }

    }

    /**
     * [WM_営業日報内訳カテゴリ明細]事前削除処理(VIEW04一時保存時)
     *
     *
     * @param array $criteria 検索条件（画面からのリクエストデータ）
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkCategoryMeisaiByCategoryCode(array $criteria)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[WM_営業日報内訳カテゴリ明細]
WHERE [dbo].[WM_営業日報内訳カテゴリ明細].[作成日時] = :createDateTime
AND [dbo].[WM_営業日報内訳カテゴリ明細].[AspitID] = :aspitId
AND [dbo].[WM_営業日報内訳カテゴリ明細].[行番号] = :indexNumber
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $criteria['createDateTime']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('indexNumber', $criteria['index_loadLayerView04']);
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * [WM_営業日報内訳カテゴリ明細]登録処理。(VIEW04の一時保存)
     *
     *
     * @param array $criteria 検索条件（画面からのリクエストデータ）
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkCategoryMeisaiByCategoryCode(array $criteria): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [dbo].[WM_営業日報内訳カテゴリ明細]
(
[作成日時]
,[AspitID]
,[行番号]
,[カテゴリCD]
,[明細CD]
,[明細名称]
,[表示順]
,[画面表示可否]
)
VALUES (:createDateTime, :aspitId, :indexNumber, :categoryCode, :meisaiCode, :meisaiName, :displayOrder, :displayControl)
SQL;
        $parameterInfoList = new ParameterInfoList();
        $sqlValueList = [];
        for ($idx = 0; $idx < $criteria['detailCount_loadLayerView04']; $idx++) {
            if (!$criteria['delete_loadLayerView04_' . $idx]) {
                //削除チェックがある行は飛ばす
                //チェックボックスにデフォルト値を設定
                $criteria += [
                    'displayControl_loadLayerView04_' . $idx => '0',
                ];

                $index = str_pad((string)$idx, 4, '0', STR_PAD_LEFT);
                $sqlValueList[] = '(:createDateTime' . $index . ', :aspitId' . $index . ', :indexNumber' . $index . ', :categoryCode' . $index . ', :meisaiCode' . $index . ', :meisaiName' . $index . ', :displayOrder' . $index . ', :displayControl' . $index . ')';

                $parameterInfoList->addStrValue('createDateTime' . $index, $criteria['createDateTime']);
                $parameterInfoList->addStrValue('aspitId' . $index, $this->getAspitID());
                $parameterInfoList->addIntValue('indexNumber' . $index, $criteria['index_loadLayerView04']);
                $parameterInfoList->addIntValue('categoryCode' . $index, $criteria['categoryCode_loadLayerView04']);
                $parameterInfoList->addIntValue('meisaiCode' . $index, $criteria['meisaiCode_loadLayerView04_' . $idx]);
                $parameterInfoList->addStrValue('meisaiName' . $index, $criteria['meisaiName_loadLayerView04_' . $idx]);
                $parameterInfoList->addIntValue('displayOrder' . $index, $criteria['displayOrder_loadLayerView04_' . $idx] ?: 99);
                $parameterInfoList->addIntValue('displayControl' . $index, $criteria['displayControl_loadLayerView04_' . $idx]);
            }
        }
        $search = '(:createDateTime, :aspitId, :indexNumber, :categoryCode, :meisaiCode, :meisaiName, :displayOrder, :displayControl)';
        $replace = implode(',', $sqlValueList);
        $sql = str_replace($search, $replace, $sql);

        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        //SQL実行
        return $stmt->executeSql();
    }

    //endregion

    //region 出力設定画面で使用するメソッド

    /**
     * [WM_営業日報内訳出力カテゴリ集計設定]作成処理。(VIEW05表示時)
     *
     *
     * @param string $createDateTime ワーク作成日時
     * @param string $tenpoCode      店舗CD
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function createWorkOutputCategorySettings(string $createDateTime, string $tenpoCode)
    {
        //事前削除
        $this->deleteWorkOutputCategorySettings($createDateTime);
        //INSERT実行
        $this->insertWorkOutputCategorySettings($createDateTime, $tenpoCode);

    }

    /**
     * [WM_営業日報内訳出力カテゴリ集計設定]事前削除処理(VIEW05表示時)
     *
     * @param string $createDateTime ワーク作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteWorkOutputCategorySettings(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[WM_営業日報内訳出力カテゴリ集計設定]
WHERE [dbo].[WM_営業日報内訳出力カテゴリ集計設定].[作成日時] = :createDateTime
AND [dbo].[WM_営業日報内訳出力カテゴリ集計設定].[AspitID] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * [WM_営業日報内訳出力カテゴリ集計設定]登録処理(VIEW05表示時)
     *
     * @param string $createDateTime ワーク作成日時
     * @param string $tenpoCode      店舗CD
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkOutputCategorySettings(string $createDateTime, string $tenpoCode)
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [dbo].[WM_営業日報内訳出力カテゴリ集計設定]
(
[作成日時]
,[AspitID]
,[行番号]
,[出力カテゴリCD]
,[集計明細CD]
,[集計明細名称]
,[カテゴリCD]
,[カテゴリ名称]
,[設定フラグ]
)
SELECT
:createDateTime AS [作成日時]
, :aspitId AS [AspitID]
, DENSE_RANK() OVER (
    PARTITION BY
      M_営業日報内訳出力カテゴリ設定.企業CD
      , M_営業日報内訳出力カテゴリ設定.店舗CD
    ORDER BY
      M_営業日報内訳出力カテゴリ設定.出力カテゴリCD
  )-1 [行番号]
, M_営業日報内訳出力カテゴリ設定.出力カテゴリCD
, ISNULL(画面出力カテゴリ集計設定.集計明細CD, '0')AS 集計明細CD
, ISNULL(画面出力カテゴリ集計設定.集計明細名称, '')AS 集計明細名称
, ISNULL([M_営業日報内訳カテゴリ].[カテゴリCD], '0')AS カテゴリCD
, ISNULL([M_営業日報内訳カテゴリ].[カテゴリ名称], '')AS カテゴリ名称
, CASE
  WHEN ISNULL([M_営業日報内訳出力カテゴリ集計設定対象].[カテゴリCD], 0) = 0
    THEN 0
    ELSE 1
  END AS [設定フラグ]
FROM
  M_営業日報内訳出力カテゴリ設定  WITH (NOLOCK)
  LEFT JOIN M_営業日報内訳出力カテゴリ集計設定 AS 画面出力カテゴリ集計設定 WITH (NOLOCK)
    ON 画面出力カテゴリ集計設定.企業CD = M_営業日報内訳出力カテゴリ設定.企業CD
    AND 画面出力カテゴリ集計設定.店舗CD = M_営業日報内訳出力カテゴリ設定.店舗CD
    AND 画面出力カテゴリ集計設定.出力カテゴリCD = M_営業日報内訳出力カテゴリ設定.出力カテゴリCD
  LEFT JOIN [M_営業日報内訳カテゴリ] WITH (NOLOCK)
    ON 画面出力カテゴリ集計設定.企業CD = [M_営業日報内訳カテゴリ].[企業CD]
    AND (
      画面出力カテゴリ集計設定.店舗CD = [M_営業日報内訳カテゴリ].[店舗CD]
      OR (
        [M_営業日報内訳カテゴリ].[店舗CD] = 0
        AND NOT EXISTS (
          SELECT
            *
          FROM
            [M_営業日報内訳カテゴリ] AS 店舗単位 WITH (NOLOCK)
          WHERE
            店舗単位.企業CD = 画面出力カテゴリ集計設定.企業CD
            AND 店舗単位.店舗CD = 画面出力カテゴリ集計設定.店舗CD
        )
      )
    )
  LEFT JOIN [M_営業日報内訳出力カテゴリ集計設定対象] WITH (NOLOCK)
    ON 画面出力カテゴリ集計設定.企業CD = [M_営業日報内訳出力カテゴリ集計設定対象].[企業CD]
    AND 画面出力カテゴリ集計設定.店舗CD = [M_営業日報内訳出力カテゴリ集計設定対象].[店舗CD]
    AND 画面出力カテゴリ集計設定.出力カテゴリCD = [M_営業日報内訳出力カテゴリ集計設定対象].[出力カテゴリCD]
    AND 画面出力カテゴリ集計設定.集計明細CD = [M_営業日報内訳出力カテゴリ集計設定対象].[集計明細CD]
    AND [M_営業日報内訳カテゴリ].[カテゴリCD] = [M_営業日報内訳出力カテゴリ集計設定対象].[カテゴリCD]
WHERE
  M_営業日報内訳出力カテゴリ設定.企業CD = :kigyoCode0
  AND (
    M_営業日報内訳出力カテゴリ設定.店舗CD = :tenpoCode0
    OR M_営業日報内訳出力カテゴリ設定.店舗CD = :tenpoCode1
    AND NOT EXISTS (
      SELECT
        *
      FROM
        [M_営業日報内訳出力カテゴリ集計設定] WITH (NOLOCK)
      WHERE
        [M_営業日報内訳出力カテゴリ集計設定].[企業CD] = :kigyoCode1
        AND [M_営業日報内訳出力カテゴリ集計設定].[店舗CD] = :tenpoCode2
    )
  )
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode0', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('kigyoCode1', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode0', $tenpoCode);
        $stmt->bindIntValue('tenpoCode1', $tenpoCode);
        $stmt->bindIntValue('tenpoCode2', $tenpoCode);
        //SQL実行
        $stmt->executeSql();

    }

    /**
     * 出力設定リストの取得処理。(VIEW05表示)
     *
     * @param string $tenpoCode 店舗CD
     * @return array 出力設定リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectOutputSettingList(string $tenpoCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
[出力カテゴリCD]
,[POSデータ区分]
,SUBSTRING(
    (SELECT ',' + [集計明細名称]
       FROM [M_営業日報内訳出力カテゴリ集計設定]
      WHERE [M_営業日報内訳出力カテゴリ設定].[企業CD] = [M_営業日報内訳出力カテゴリ集計設定].[企業CD]
        AND [M_営業日報内訳出力カテゴリ設定].[店舗CD] = [M_営業日報内訳出力カテゴリ集計設定].[店舗CD]
        AND [M_営業日報内訳出力カテゴリ設定].[出力カテゴリCD] = [M_営業日報内訳出力カテゴリ集計設定].[出力カテゴリCD]
        FOR XML PATH ('')
    )
    , 2
    , 100
) AS [集計明細名称]
,[表示順]
FROM [M_営業日報内訳出力カテゴリ設定] WITH (NOLOCK)
WHERE [企業CD] = :kigyoCode
  AND [店舗CD] = :tenpoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        //複数項目取得
        return $stmt->selectArrayData();

    }

    //endregion

//region 出力設定更新に使用するメソッド

    /**
     * [WM_営業日報内訳出力カテゴリ集計設定]更新処理。(VIEW05更新時)
     *
     *
     * @param array $requestData 画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWorkByOutputRequestData(array $requestData)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE WM_営業日報内訳出力カテゴリ集計設定 SET
[出力カテゴリCD] = :outputCategoryCode
WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [行番号] = :indexNumber
SQL;


        for ($idx = 0; $idx < $requestData['detailCount_loadLayerView05']; $idx++) {
            //VIEW05の入力データ１行分ずつ更新する
            if (!$requestData['delete_loadLayerView05_' . $idx]) {
                //削除チェックがない行のみ更新
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindIntValue('outputCategoryCode', $requestData['outputCategoryCode_loadLayerView05_' . $idx]);
                $stmt->bindStrValue('createDateTime', $requestData['createDateTime_loadLayerView05']);
                $stmt->bindStrValue('aspitId', $this->getAspitID());
                $stmt->bindIntValue('indexNumber', $idx);

                //更新処理
                $stmt->executeSql();
            }
        }
    }

    /**
     * [M_営業日報内訳出力カテゴリ設定]更新処理。(VIEW05)
     *
     *
     * @param array  $criteria       画面(VIEW05)からのリクエストデータ
     * @param string $updateDateTime 更新日付
     * @return int 登録したデータのレコード数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateOutputCategory(array $criteria, string $updateDateTime): int
    {
        $this->deleteOutputCategory($criteria['tenpoCode_loadLayerView05']);
        $this->deleteOutputCategoryGroup($criteria['tenpoCode_loadLayerView05']);
        $this->deleteOutputCategoryGroupTarget($criteria['tenpoCode_loadLayerView05']);
        return $this->insertOutputCategory($criteria, $updateDateTime);
    }

    /**
     * [M_営業日報内訳出力カテゴリ設定]事前削除処理(VIEW05更新時)
     *
     *
     * @param string $tenpoCode 店舗コード
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteOutputCategory(string $tenpoCode)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[M_営業日報内訳出力カテゴリ設定]
WHERE [dbo].[M_営業日報内訳出力カテゴリ設定].[企業CD] = :kigyoCode
AND [dbo].[M_営業日報内訳出力カテゴリ設定].[店舗CD] = :tenpoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        //SQL実行
        $stmt->executeSql();

    }

    /**
     * [M_営業日報内訳出力カテゴリ集計設定]事前削除処理(VIEW05更新時)
     *
     *
     * @param string $tenpoCode 店舗コード
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteOutputCategoryGroup(string $tenpoCode)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[M_営業日報内訳出力カテゴリ集計設定]
WHERE [dbo].[M_営業日報内訳出力カテゴリ集計設定].[企業CD] = :kigyoCode
AND [dbo].[M_営業日報内訳出力カテゴリ集計設定].[店舗CD] = :tenpoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        //SQL実行
        $stmt->executeSql();

    }

    /**
     * [M_営業日報内訳出力カテゴリ集計設定対象]事前削除処理(VIEW05更新時)
     *
     *
     * @param string $tenpoCode 店舗コード
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteOutputCategoryGroupTarget(string $tenpoCode)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[M_営業日報内訳出力カテゴリ集計設定対象]
WHERE [dbo].[M_営業日報内訳出力カテゴリ集計設定対象].[企業CD] = :kigyoCode
AND [dbo].[M_営業日報内訳出力カテゴリ集計設定対象].[店舗CD] = :tenpoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        //SQL実行
        $stmt->executeSql();

    }

    /**
     * [M_営業日報内訳出力カテゴリ設定]登録処理。(VIEW05更新時)
     *
     *
     * @param array  $criteria       画面(VIEW05)からのリクエストデータ
     * @param string $updateDateTime 更新日付
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertOutputCategory(array $criteria, string $updateDateTime): int
    {

        if (!$criteria['insertFlag']) {
            //登録するデータが存在しない場合
            return 0;
        }

        //SQL構築
        $sql = <<<SQL
INSERT INTO [dbo].[M_営業日報内訳出力カテゴリ設定]
(
[企業CD]
,[店舗CD]
,[出力カテゴリCD]
,[POSデータ区分]
,[表示順]
,[ユーザID]
,[更新日付]
)
VALUES (:kigyoCode, :tenpoCode, :outputCategoryCode, :posDataKbn, :displayOrder, :userId, :updateDateTime)
SQL;
        $parameterInfoList = new ParameterInfoList();
        $sqlValueList = [];

        for ($idx = 0; $idx < $criteria['detailCount_loadLayerView05']; $idx++) {
            if (!$criteria['delete_loadLayerView05_' . $idx]) {
                //削除チェックがある行は飛ばす
                $index = str_pad((string)$idx, 4, '0', STR_PAD_LEFT);
                $sqlValueList[] = '(:kigyoCode' . $index . ', :tenpoCode' . $index . ', :outputCategoryCode' . $index . ', :posDataKbn' . $index . ', :displayOrder' . $index . ', :userId' . $index . ', :updateDateTime' . $index . ')'; //配列に追加

                $parameterInfoList->addIntValue('kigyoCode' . $index, $this->getAspitSession()->workComCode());
                $parameterInfoList->addIntValue('tenpoCode' . $index, $criteria['tenpoCode_loadLayerView05']);
                $parameterInfoList->addIntValue('outputCategoryCode' . $index, $criteria['outputCategoryCode_loadLayerView05_' . $idx]);
                $parameterInfoList->addIntValue('posDataKbn' . $index, $criteria['posData_' . $idx]);
                $parameterInfoList->addIntValue('displayOrder' . $index, $criteria['displayOrder_loadLayerView05_' . $idx] ?: 99);
                $parameterInfoList->addStrValue('userId' . $index, $this->getAspitSession()->logonUserId());
                $parameterInfoList->addStrValue('updateDateTime' . $index, $updateDateTime);
            }
        }
        $search = '(:kigyoCode, :tenpoCode, :outputCategoryCode, :posDataKbn, :displayOrder, :userId, :updateDateTime)';
        $replace = implode(',', $sqlValueList);
        $sql = str_replace($search, $replace, $sql);

        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        //SQL実行
        $rowCount = $stmt->executeSql();

        //[M_営業日報内訳出力カテゴリ集計設定]登録処理
        $this->insertOutputCategoryGroup($criteria['createDateTime_loadLayerView05'], $criteria['tenpoCode_loadLayerView05'], $updateDateTime);
        //[M_営業日報内訳出力カテゴリ集計設定対象]登録処理
        $this->insertOutputCategoryGroupTarget($criteria['createDateTime_loadLayerView05'], $criteria['tenpoCode_loadLayerView05'], $updateDateTime);

        return $rowCount;
    }

    /**
     * [M_営業日報内訳出力カテゴリ集計設定]登録処理。(VIEW05更新時)
     *
     *
     * @param string $createDateTime ワークの作成日時
     * @param string $tenpoCode      店舗コード
     * @param string $updateDateTime 更新日付
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertOutputCategoryGroup(string $createDateTime, string $tenpoCode, string $updateDateTime)
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [M_営業日報内訳出力カテゴリ集計設定]
(
[企業CD]
,[店舗CD]
,[出力カテゴリCD]
,[集計明細CD]
,[集計明細名称]
,[ユーザID]
,[更新日付]
)
SELECT
[M_営業日報内訳出力カテゴリ設定].[企業CD]
,[M_営業日報内訳出力カテゴリ設定].[店舗CD]
,[WM_営業日報内訳出力カテゴリ集計設定].[出力カテゴリCD]
,[WM_営業日報内訳出力カテゴリ集計設定].[集計明細CD]
,[WM_営業日報内訳出力カテゴリ集計設定].[集計明細名称]
, :userId
, :updateDateTime
FROM [M_営業日報内訳出力カテゴリ設定]
INNER JOIN [WM_営業日報内訳出力カテゴリ集計設定]
ON [M_営業日報内訳出力カテゴリ設定].[出力カテゴリCD] = [WM_営業日報内訳出力カテゴリ集計設定].[出力カテゴリCD]
WHERE  [M_営業日報内訳出力カテゴリ設定].[企業CD] = :kigyoCode
AND [M_営業日報内訳出力カテゴリ設定].[店舗CD] = :tenpoCode
AND [WM_営業日報内訳出力カテゴリ集計設定].[作成日時] = :createDateTime
AND [WM_営業日報内訳出力カテゴリ集計設定].[AspitID] = :aspitId
AND [WM_営業日報内訳出力カテゴリ集計設定].[設定フラグ] = 1
GROUP BY
[M_営業日報内訳出力カテゴリ設定].[企業CD]
,[M_営業日報内訳出力カテゴリ設定].[店舗CD]
,[WM_営業日報内訳出力カテゴリ集計設定].[出力カテゴリCD]
,[WM_営業日報内訳出力カテゴリ集計設定].[集計明細CD]
,[WM_営業日報内訳出力カテゴリ集計設定].[集計明細名称]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());

        //SQL実行
        $stmt->executeSql();

    }

    /**
     * [M_営業日報内訳出力カテゴリ集計設定対象]登録処理。(VIEW05更新時)
     *
     *
     * @param string $createDateTime ワークの作成日時
     * @param string $tenpoCode      店舗コード
     * @param string $updateDateTime 更新日付
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertOutputCategoryGroupTarget(string $createDateTime, string $tenpoCode, string $updateDateTime)
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [M_営業日報内訳出力カテゴリ集計設定対象]
(
[企業CD]
,[店舗CD]
,[出力カテゴリCD]
,[集計明細CD]
,[カテゴリCD]
,[ユーザID]
,[更新日付]
)
SELECT
[M_営業日報内訳出力カテゴリ設定].[企業CD]
,[M_営業日報内訳出力カテゴリ設定].[店舗CD]
,[WM_営業日報内訳出力カテゴリ集計設定].[出力カテゴリCD]
,[WM_営業日報内訳出力カテゴリ集計設定].[集計明細CD]
,[WM_営業日報内訳出力カテゴリ集計設定].[カテゴリCD]
, :userId
, :updateDateTime
FROM [M_営業日報内訳出力カテゴリ設定]
INNER JOIN [WM_営業日報内訳出力カテゴリ集計設定]
ON [M_営業日報内訳出力カテゴリ設定].[出力カテゴリCD] = [WM_営業日報内訳出力カテゴリ集計設定].[出力カテゴリCD]
WHERE  [M_営業日報内訳出力カテゴリ設定].[企業CD] = :kigyoCode
AND [M_営業日報内訳出力カテゴリ設定].[店舗CD] = :tenpoCode
AND [WM_営業日報内訳出力カテゴリ集計設定].[作成日時] = :createDateTime
AND [WM_営業日報内訳出力カテゴリ集計設定].[AspitID] = :aspitId
AND [WM_営業日報内訳出力カテゴリ集計設定].[設定フラグ] = 1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());

        //SQL実行
        $stmt->executeSql();

    }

//endregion

    //region 出力_カテゴリ集計設定画面で使用するメソッド

    /**
     * 出力カテゴリ集計設定リストの取得処理。(VIEW06表示)
     *
     * @param string $createDateTime     ワーク作成日時
     * @param string $outputCategoryCode 出力カテゴリコード
     * @return array 出力カテゴリ集計設定リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectOutputGroupSettingList(string $createDateTime, string $outputCategoryCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
集計明細CD
,集計明細名称
,カテゴリCD
,カテゴリ名称
,設定フラグ
FROM [dbo].[WM_営業日報内訳出力カテゴリ集計設定] WITH(NOLOCK)
WHERE 作成日時 = :createDateTime
AND AspitID = :aspitId
AND 出力カテゴリCD = :outputCategoryCode
AND NOT 集計明細CD = 0
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('outputCategoryCode', $outputCategoryCode);
        //$stmt->bindIntValue('indexNumber', $indexNumber);
        //複数項目取得
        return $stmt->selectArrayData();

    }

    /**
     * 入力カテゴリリストの取得処理。(VIEW06表示)
     *
     * @param string $tenpoCode 店舗コード
     * @return array 入力カテゴリリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectCategoryList(string $tenpoCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
カテゴリCD
,カテゴリ名称
 FROM M_営業日報内訳カテゴリ WITH(NOLOCK)
WHERE 企業CD=:kigyoCode0
AND M_営業日報内訳カテゴリ.店舗CD in (0,:tenpoCode0)
AND (M_営業日報内訳カテゴリ.店舗CD = :tenpoCode1
 OR (M_営業日報内訳カテゴリ.店舗CD = 0
   AND NOT EXISTS (
       SELECT *
       FROM M_営業日報内訳カテゴリ AS 店舗単位 WITH(NOLOCK)
       WHERE 店舗単位.企業CD=:kigyoCode1
         AND 店舗単位.店舗CD=:tenpoCode2
       )
    )
    )
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode0', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('kigyoCode1', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode0', $tenpoCode);
        $stmt->bindIntValue('tenpoCode1', $tenpoCode);
        $stmt->bindIntValue('tenpoCode2', $tenpoCode);
        //複数項目取得
        return $stmt->selectArrayData();

    }

    /**
     * [WM_営業日報内訳出力カテゴリ集計設定]一時保存処理。(VIEW06)
     *
     *
     * @param array $criteria 画面(VIEW06)からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkTempCategoryGroup(array $criteria)
    {

        $this->deleteWorkCategoryGroupByCategoryCode($criteria);
        $this->insertWorkCategoryGroupByCategoryCode($criteria);

    }

    /**
     * [WM_営業日報内訳出力カテゴリ集計設定]事前削除処理(VIEW06一時保存時)
     *
     *
     * @param array $criteria 検索条件（画面からのリクエストデータ）
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkCategoryGroupByCategoryCode(array $criteria)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[WM_営業日報内訳出力カテゴリ集計設定]
WHERE [dbo].[WM_営業日報内訳出力カテゴリ集計設定].[作成日時] = :createDateTime
AND [dbo].[WM_営業日報内訳出力カテゴリ集計設定].[AspitID] = :aspitId
AND [dbo].[WM_営業日報内訳出力カテゴリ集計設定].[行番号] = :indexNumber
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $criteria['createDateTime']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('indexNumber', $criteria['index']);
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * [WM_営業日報内訳出力カテゴリ集計設定]登録処理。(VIEW06の一時保存)
     *
     *
     * @param array $criteria 検索条件（画面からのリクエストデータ）
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkCategoryGroupByCategoryCode(array $criteria)
    {
        if ($criteria['insertFlag']) {
            //登録するデータが存在する場合のみ
            //SQL構築
            $sql = <<<SQL
INSERT INTO [WM_営業日報内訳出力カテゴリ集計設定]
(
[作成日時]
,[AspitID]
,[行番号]
,[出力カテゴリCD]
,[集計明細CD]
,[集計明細名称]
,[カテゴリCD]
,[カテゴリ名称]
,[設定フラグ]
)
VALUES (:createDateTime, :aspitId, :indexNumber, :outputCategoryCode, :meisaiGroupCode, :meisaiGroupName, :categoryCode, :categoryName, :settingFlag)
SQL;
            $parameterInfoList = new ParameterInfoList();
            $sqlValueList = [];
            $idx_parameter = 0;
            $meisaiGroupCode = 0;
            for ($idx = 1; $idx < $criteria['groupCount'] + 1; $idx++) {
                if (!$criteria['delete_loadLayerView06_' . $idx]) {
                    $meisaiGroupCode++;
                    //削除チェックがある明細グループは飛ばす
                    for ($idx_categoryList = 0; $idx_categoryList < $criteria['categoryListCount']; $idx_categoryList++) {
                        $index = str_pad((string)$idx_parameter, 4, '0', STR_PAD_LEFT);
                        //チェックボックスにデフォルト値を設定
                        $criteria += [
                            'setting_loadLayerView06_' . $idx . '_' . $idx_categoryList => '0',
                        ];
                        $sqlValueList[] = '(:createDateTime' . $index . ', :aspitId' . $index . ', :indexNumber' . $index . ', :outputCategoryCode' . $index . ', :meisaiGroupCode' . $index . ', :meisaiGroupName' . $index . ', :categoryCode' . $index . ', :categoryName' . $index . ', :settingFlag' . $index . ')';

                        $parameterInfoList->addStrValue('createDateTime' . $index, $criteria['createDateTime']);
                        $parameterInfoList->addStrValue('aspitId' . $index, $this->getAspitID());
                        $parameterInfoList->addIntValue('indexNumber' . $index, $criteria['index']);
                        $parameterInfoList->addIntValue('outputCategoryCode' . $index, $criteria['outputCategoryCode']);
                        $parameterInfoList->addIntValue('meisaiGroupCode' . $index, $meisaiGroupCode);
                        $parameterInfoList->addStrValue('meisaiGroupName' . $index, $criteria['meisaiGroupName_loadLayerView06_' . $idx]);
                        $parameterInfoList->addIntValue('categoryCode' . $index, $criteria['categoryCode_loadLayerView06_' . $idx . '_' . $idx_categoryList]);
                        $parameterInfoList->addStrValue('categoryName' . $index, $criteria['categoryName_loadLayerView06_' . $idx . '_' . $idx_categoryList]);
                        $parameterInfoList->addIntValue('settingFlag' . $index, $criteria['setting_loadLayerView06_' . $idx . '_' . $idx_categoryList]);

                        $idx_parameter++;
                    }
                }
            }
            $search = '(:createDateTime, :aspitId, :indexNumber, :outputCategoryCode, :meisaiGroupCode, :meisaiGroupName, :categoryCode, :categoryName, :settingFlag)';
            $replace = implode(',', $sqlValueList);
            $sql = str_replace($search, $replace, $sql);

            $stmt = $this->prepare($sql);
            $stmt->bindParameterInfoList($parameterInfoList);
            //SQL実行
            $stmt->executeSql();
        }
    }

    /**
     * 集計明細名称リストの取得処理。
     *
     * @param array $criteria 検索条件（画面からのリクエストデータ）
     * @return array 登録した集計明細名称
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectMeisaiGroupName(array $criteria): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
集計明細CD
,集計明細名称
 FROM [WM_営業日報内訳出力カテゴリ集計設定] WITH(NOLOCK)
WHERE [WM_営業日報内訳出力カテゴリ集計設定].[作成日時] = :createDateTime
AND [WM_営業日報内訳出力カテゴリ集計設定].[AspitID] = :aspitId
AND [WM_営業日報内訳出力カテゴリ集計設定].[行番号] = :indexNumber
GROUP BY 集計明細CD,集計明細名称
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $criteria['createDateTime']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('indexNumber', $criteria['index']);
        //複数項目取得
        return $stmt->selectKeyValueData();

    }

    //endregion

    /**
     * 設定単位（店舗名称）の取得処理。
     *
     * @param string $tenpoCode 検索条件
     * @return string 店舗名称
     * @throws AspitNoRecordException レコードなし時。null時。
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectTenpoName(string $tenpoCode): string
    {
        $sql = <<<SQL
SELECT
  店舗名称
  FROM [M_店舗] WITH(NOLOCK)
   WHERE 企業CD = :kigyoCode
     AND 店舗CD = :tenpoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        //SQL実行
        return $stmt->selectFirstData();
    }


}
