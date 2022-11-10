<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Dao;

//インポート
use App\Common\Dao\AspitStatementForBatch;
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\Food\LDownloadLogDao;
use App\Common\Dao\Food\LPreviewLogDao;
use App\Common\Dao\Food\ZBatchSqlDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\EnableFilter;
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\Food\NameMethod;
use App\Common\Enum\Food\ExistsFilter;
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
 * 「日報内訳・明細入力マスタ(POS非連動)」画面のDAOクラス。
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
    public function selectExistTenpoList(array $criteria)
    {
        //TODO: このサンプルのようにＤＡＯから他のＤＡＯのメソッドを呼んでもよい。
        $dao = new SelectboxTenpoDao($this->info);
        return $dao->selectExistList($criteria);
    }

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
   WHERE 企業CD = :kigyouCode
     AND 店舗CD = :tenpoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyouCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        //SQL実行
        return $stmt->selectFirstData();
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
  ,CASE WHEN EXISTS (SELECT * FROM [M_営業日報内訳カテゴリ] WITH(NOLOCK) WHERE [M_営業日報内訳カテゴリ].[企業CD]= :kigyouCode0 AND [M_営業日報内訳カテゴリ].[店舗CD]= 0)THEN 1 ELSE 0 END AS 入力設定
  ,CASE WHEN EXISTS (SELECT * FROM [M_営業日報内訳出力カテゴリ設定] WITH(NOLOCK) WHERE [M_営業日報内訳出力カテゴリ設定].[企業CD]=:kigyouCode1 AND [M_営業日報内訳出力カテゴリ設定].[店舗CD]= 0)THEN 1 ELSE 0 END AS 出力設定
  ,0 AS 業態CD
  ,0 AS 地区CD
UNION ALL
   SELECT
     店舗CD
     ,店舗名称
     ,CASE WHEN EXISTS (SELECT * FROM [M_営業日報内訳カテゴリ] WITH(NOLOCK) WHERE [M_営業日報内訳カテゴリ].[企業CD]=[M_店舗].[企業CD] AND [M_営業日報内訳カテゴリ].[店舗CD]= [M_店舗].[店舗CD])THEN 1 ELSE 0 END AS 入力設定
     ,CASE WHEN EXISTS (SELECT * FROM [M_営業日報内訳出力カテゴリ設定] WITH(NOLOCK) WHERE [M_営業日報内訳出力カテゴリ設定].[企業CD]=[M_店舗].[企業CD] AND [M_営業日報内訳出力カテゴリ設定].[店舗CD]= [M_店舗].[店舗CD])THEN 1 ELSE 0 END AS 出力設定
     ,業態CD
     ,地区CD
   FROM [M_店舗] WITH(NOLOCK)
   WHERE 企業CD = :kigyouCode2
SQL;

        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addIntValue('kigyouCode0', $this->getAspitSession()->workComCode());
        $parameterInfoList->addIntValue('kigyouCode1', $this->getAspitSession()->workComCode());
        $parameterInfoList->addIntValue('kigyouCode2', $this->getAspitSession()->workComCode());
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
        if ($criteria['displayOrder_index'] === 1) {
            //業態コード
            $sql .= '  TMP.[業態CD]';
        } else if ($criteria['displayOrder_index'] === 2) {
            //地区コード
            $sql .= '  TMP.[地区CD]';
        } else {
            //店舗コード
            $sql .= '  TMP.[店舗CD]';
        }

        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        //ページ制御取得
        return $stmt->selectPageData($pagingData);
    }
    //endregion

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
AND NOT 明細CD = '0'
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

        //SQLのVALUE部は置き換えを行う
        $sqlValueList = '';
        for ($idx = 0; $idx < $criteria['detailCount_loadLayerView03']; $idx++) {
            if (!$criteria['delete_loadLayerView03_' . $idx]) {
                //削除チェックがある行は飛ばす
                //デフォルト値の追加によりチェックボックスの漏れを防止
                $criteria += [
                    'displayItemName_' . $idx                => '0',
                    'displayItemCount_' . $idx               => '0',
                    'displayItemPrice_' . $idx               => '0',
                    'displayControl_loadLayerView03_' . $idx => '0',
                ];
                $index = str_pad((string)$idx, 4, '0', STR_PAD_LEFT);
                if ($sqlValueList) {
                    $sqlValueList .= ',(:kigyoCode' . $index . ', :tenpoCode' . $index . ', :categoryCode' . $index . ', :categoryName' . $index . ', :meisaiType' . $index . ', :displayItemName' . $index . ', :displayItemCount' . $index . ', :displayItemPrice' . $index . ', :displayOrder' . $index . ', :displayControl' . $index . ', :userId' . $index . ', :updateDateTime' . $index . ')';
                } else {
                    $sqlValueList .= 'VALUES (:kigyoCode' . $index . ', :tenpoCode' . $index . ', :categoryCode' . $index . ', :categoryName' . $index . ', :meisaiType' . $index . ', :displayItemName' . $index . ', :displayItemCount' . $index . ', :displayItemPrice' . $index . ', :displayOrder' . $index . ', :displayControl' . $index . ', :userId' . $index . ', :updateDateTime' . $index . ')';
                }
                $parameterInfoList->addIntValue('kigyoCode' . $index, $this->getAspitSession()->workComCode());
                $parameterInfoList->addIntValue('tenpoCode' . $index, $tenpoCode);
                $parameterInfoList->addIntValue('categoryCode' . $index, $criteria['categoryCode_loadLayerView03_' . $idx]);
                $parameterInfoList->addStrValue('categoryName' . $index, $criteria['categoryName_loadLayerView03_' . $idx]);
                $parameterInfoList->addIntValue('meisaiType' . $index, $criteria['meisaiType_' . $idx]);
                $parameterInfoList->addIntValue('displayItemName' . $index, $criteria['meisaiType_' . $idx] === '0' ? $criteria['displayItemName_' . $idx] : '0');
                $parameterInfoList->addIntValue('displayItemCount' . $index, $criteria['meisaiType_' . $idx] === '0' ? $criteria['displayItemCount_' . $idx] : '0');
                $parameterInfoList->addIntValue('displayItemPrice' . $index, $criteria['meisaiType_' . $idx] === '0' ? $criteria['displayItemPrice_' . $idx] : '0');
                $parameterInfoList->addIntValue('displayOrder' . $index, $criteria['displayOrder_loadLayerView03_' . $idx] ?: 99);
                $parameterInfoList->addIntValue('displayControl' . $index, $criteria['displayControl_loadLayerView03_' . $idx]);
                $parameterInfoList->addStrValue('userId' . $index, $this->getAspitSession()->logonUserId());
                $parameterInfoList->addStrValue('updateDateTime' . $index, $updateDateTime);
            }
        }
        $sql = str_replace('VALUES (:kigyoCode, :tenpoCode, :categoryCode, :categoryName, :meisaiType, :displayItemName, :displayItemCount, :displayItemPrice, :displayOrder, :displayControl, :userId, :updateDateTime)', $sqlValueList, $sql);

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
     * [Z_バッチ実行SQL]へのワークテーブル登録SQL登録処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return string [Z_バッチ実行SQL].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertBatchSql_ForInsertWork(string $createDateTime, array $criteria): string
    {
        //事前削除
        $this->deleteWorkTable($createDateTime);
        //検索条件をバッチ実行SQLに保存し、処理IDを返す
        $stmt = $this->getStmt_insertWorkByCriteria($createDateTime, $criteria);
        $dao = new ZBatchSqlDao($this->info);
        return $dao->insertBatchSql($this->programId, $stmt);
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
        //SQLのVALUE部は置き換えを行う
        $sqlValueList = '';
        for ($idx = 0; $idx < $criteria['detailCount_loadLayerView04']; $idx++) {
            if (!$criteria['delete_loadLayerView04_' . $idx]) {
                //削除チェックがある行は飛ばす
                $index = str_pad((string)$idx, 4, '0', STR_PAD_LEFT);
                if ($sqlValueList) {
                    $sqlValueList .= ',(:createDateTime' . $index . ', :aspitId' . $index . ', :indexNumber' . $index . ', :categoryCode' . $index . ', :meisaiCode' . $index . ', :meisaiName' . $index . ', :displayOrder' . $index . ', :displayControl' . $index . ')';
                } else {
                    $sqlValueList .= 'VALUES (:createDateTime' . $index . ', :aspitId' . $index . ', :indexNumber' . $index . ', :categoryCode' . $index . ', :meisaiCode' . $index . ', :meisaiName' . $index . ', :displayOrder' . $index . ', :displayControl' . $index . ')';
                }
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
        $sql = str_replace('VALUES (:createDateTime, :aspitId, :indexNumber, :categoryCode, :meisaiCode, :meisaiName, :displayOrder, :displayControl)', $sqlValueList, $sql);

        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        //SQL実行
        return $stmt->executeSql();
    }

    /**
     * insertWorkTable()用のステートメントを返却する。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return AspitStatementForBatch ステートメント
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function getStmt_insertWorkByCriteria(string $createDateTime, array $criteria): AspitStatementForBatch
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WZ_PHPプロトタイプ用]
([作成日時]
,[AspitID]
,[プロトタイプCD]
,[プロトタイプ名称]
,[プロトタイプ区分]
,[プロトタイプ数量]
,[プロトタイプ倍率]
,[プロトタイプファイル名]
,[ﾕｰｻﾞID]
,[更新日付]
)
SELECT
 :createDateTime AS [作成日時]
,:aspitId AS [AspitID]
,[プロトタイプCD]
,[プロトタイプ名称]
,[プロトタイプ区分]
,[プロトタイプ数量]
,[プロトタイプ倍率]
,[プロトタイプファイル名]
,[ﾕｰｻﾞID]
,[更新日付]
 FROM [Z_プロトタイプ用] WITH(NOLOCK)
 WHERE [プロトタイプCD] > 0
SQL;
        //TODO: ParameterInfoListの利用は条件分岐パラメータが多い場合に推奨
        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());

        //---------------------------------------------------------
        // ここまでがINSERT～SELECT～FROM～JOIN～WHERE句固定条件の部分
        // 残りの条件は後述
        //---------------------------------------------------------

        //--------------------
        // コード
        //--------------------
        $protoCodeList = [];
        switch ($criteria['protoCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($criteria['protoCodeFrom'])) {
                    $sql .= ' AND [Z_プロトタイプ用].[プロトタイプCD] = :protoCodeFrom';
                    $parameterInfoList->addIntValue('protoCodeFrom', $criteria['protoCodeFrom']);
                }
                break;
            case CodeMethod::MULTIPLE:
                if ($this->notEmpty($criteria['protoCodeList'])) {
                    $protoCodeList = explode("\n", str_replace("\r\n", "\n", $criteria['protoCodeList']));
                }
                if ($protoCodeList) {
                    $parameterList = [];
                    for ($idx = 0; $idx < count($protoCodeList); $idx++) {
                        $parameter = 'protoCode_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                        $parameterList[] = ':' . $parameter;
                        $parameterInfoList->addIntValue($parameter, $protoCodeList[$idx]);
                    }
                    $sql .= ' AND [Z_プロトタイプ用].[プロトタイプCD] IN (' . implode(',', $parameterList) . ')';
                }
                break;
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($criteria['protoCodeFrom'])) {
                    $sql .= ' AND [Z_プロトタイプ用].[プロトタイプCD] LIKE :protoCodeLike';
                    //TODO: 前方一致検索では formatToForwardMatch() を使うこと
                    $protoCodeLike = $this->formatToForwardMatch($criteria['protoCodeFrom']);
                    $parameterInfoList->addStrValue('protoCodeLike', $protoCodeLike);
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($criteria['protoCodeFrom'])) {
                    $sql .= ' AND [Z_プロトタイプ用].[プロトタイプCD] >= :protoCodeFrom';
                    $parameterInfoList->addIntValue('protoCodeFrom', $criteria['protoCodeFrom']);
                }
                if ($this->notEmpty($criteria['protoCodeTo'])) {
                    $sql .= ' AND [Z_プロトタイプ用].[プロトタイプCD] <= :protoCodeTo';
                    $parameterInfoList->addIntValue('protoCodeTo', $criteria['protoCodeTo']);
                }
                break;
        }

        //--------------------
        // 名称
        //--------------------
        if ($this->notEmpty($criteria['protoName'])) {
            $sql .= ' AND [Z_プロトタイプ用].[プロトタイプ名称] like :protoName';
            //TODO: あいまい検索では formatToFuzzySearch() を使うこと
            $protoNameLike = $this->formatToFuzzySearch($criteria['protoName']);
            $parameterInfoList->addStrValue('protoName', $protoNameLike);
        }

        //プリペアドステートメント
        //TODO: insertBatchSql_ForInsertWork()が要らない場合は、prepareForBatch()の代わりにprepare()を使ってください。
        $stmt = $this->prepareForBatch($sql);
        $stmt->bindParameterInfoList($parameterInfoList);

        //バインド済みステートメントを返す
        return $stmt;
    }

    /**
     * ワークテーブルの行番号更新処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param string $sortKey        並び替えの第一項目（初回ワーク作成時は省略）
     * @param string $sortSequence   $sortKeyの並び替え方向（初回ワーク作成時は省略）
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkRowNumber(string $createDateTime, string $sortKey = '', string $sortSequence = ''): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WZ_PHPプロトタイプ用] SET
 [行番号] = TMP.行番号
 FROM
(SELECT
 [WZ_PHPプロトタイプ用].[作成日時]
,[WZ_PHPプロトタイプ用].[AspitID]
,[WZ_PHPプロトタイプ用].[プロトタイプCD]
,ROW_NUMBER() OVER (ORDER BY [WZ_PHPプロトタイプ用].[プロトタイプCD]) AS 行番号
 FROM [WZ_PHPプロトタイプ用]
 WHERE [WZ_PHPプロトタイプ用].[作成日時] = :createDateTime
 AND [WZ_PHPプロトタイプ用].[AspitID] = :aspitId
) AS TMP
 WHERE TMP.[作成日時] = [WZ_PHPプロトタイプ用].[作成日時]
 AND TMP.[AspitID] = [WZ_PHPプロトタイプ用].[AspitID]
 AND TMP.[プロトタイプCD] = [WZ_PHPプロトタイプ用].[プロトタイプCD]
SQL;
        if ($sortKey && $sortSequence) {
            $search = 'ORDER BY [WZ_PHPプロトタイプ用].[プロトタイプCD]';
            $replace = "ORDER BY {$sortKey} {$sortSequence}, [WZ_PHPプロトタイプ用].[プロトタイプCD]";
            $sql = str_replace($search, $replace, $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        return $stmt->executeSql();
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
            if (!$requestData['delete_loadLayerView03_' . $idx] && $requestData['meisaiType_' . $idx] === 2) {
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
      画面出力カテゴリ集計設定.企業CD
      , 画面出力カテゴリ集計設定.店舗CD
    ORDER BY
      画面出力カテゴリ集計設定.出力カテゴリCD
  ) [行番号]
, 画面出力カテゴリ集計設定.出力カテゴリCD
, 画面出力カテゴリ集計設定.集計明細CD
, 画面出力カテゴリ集計設定.集計明細名称
, [M_営業日報内訳カテゴリ].[カテゴリCD]
, [M_営業日報内訳カテゴリ].[カテゴリ名称]
, CASE
  WHEN ISNULL([M_営業日報内訳出力カテゴリ集計設定対象].[カテゴリCD], 0) = 0
    THEN 0
    ELSE 1
  END AS [設定フラグ]
FROM
  [M_営業日報内訳出力カテゴリ集計設定] AS 画面出力カテゴリ集計設定 WITH (NOLOCK)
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
  画面出力カテゴリ集計設定.企業CD = :kigyoCode0
  AND (
    画面出力カテゴリ集計設定.店舗CD = :tenpoCode0
    OR 画面出力カテゴリ集計設定.店舗CD = :tenpoCode1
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
     * @param string $outputCategoryCode 店舗コード
     * @return array 入力カテゴリリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectcategoryList(string $tenpoCode): array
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
     * @return array 登録した集計明細名称
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkTempCategoryGroup(array $criteria): array
    {

        $this->deleteWorkCategoryGroupByCategoryCode($criteria);
        return $this->insertWorkCategoryGroupByCategoryCode($criteria);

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
     * @return array 登録した集計明細名称
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkCategoryGroupByCategoryCode(array $criteria): array
    {
        if (!$criteria['insertFlag']) {
            //登録するデータが存在しない場合
            return [];
        }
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
VALUES (:createDateTime, :aspitId, :indexNumber, :outPutCategoryCode, :meisaiGroupCode, :meisaiGroupName, :categoryCode, :categoryName, :settingFlag)
SQL;
        $parameterInfoList = new ParameterInfoList();
        //SQLのVALUE部は置き換えを行う
        $sqlValueList = '';
        $idx_parameter = 0;
        $meisaiGroupCode = 0;
        $meisaiGroupNameList = [];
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
                    if ($sqlValueList) {
                        $sqlValueList .= ',(:createDateTime' . $index . ', :aspitId' . $index . ', :indexNumber' . $index . ', :outPutCategoryCode' . $index . ', :meisaiGroupCode' . $index . ', :meisaiGroupName' . $index . ', :categoryCode' . $index . ', :categoryName' . $index . ', :settingFlag' . $index . ')';
                    } else {
                        $sqlValueList .= 'VALUES (:createDateTime' . $index . ', :aspitId' . $index . ', :indexNumber' . $index . ', :outPutCategoryCode' . $index . ', :meisaiGroupCode' . $index . ', :meisaiGroupName' . $index . ', :categoryCode' . $index . ', :categoryName' . $index . ', :settingFlag' . $index . ')';
                    }
                    $parameterInfoList->addStrValue('createDateTime' . $index, $criteria['createDateTime']);
                    $parameterInfoList->addStrValue('aspitId' . $index, $this->getAspitID());
                    $parameterInfoList->addIntValue('indexNumber' . $index, $criteria['index']);
                    $parameterInfoList->addIntValue('outPutCategoryCode' . $index, $criteria['outputCategryCode']);
                    $parameterInfoList->addIntValue('meisaiGroupCode' . $index, $meisaiGroupCode);
                    $parameterInfoList->addStrValue('meisaiGroupName' . $index, $criteria['meisaiGroupName_loadLayerView06_' . $idx]);
                    $parameterInfoList->addIntValue('categoryCode' . $index, $criteria['categoryCode_loadLayerView06_' . $idx . '_' . $idx_categoryList]);
                    $parameterInfoList->addStrValue('categoryName' . $index, $criteria['categoryName_loadLayerView06_' . $idx . '_' . $idx_categoryList]);
                    $parameterInfoList->addIntValue('settingFlag' . $index, $criteria['setting_loadLayerView06_' . $idx . '_' . $idx_categoryList]);

                    $idx_parameter++;
                }
                $meisaiGroupNameList[] = $criteria['meisaiGroupName_loadLayerView06_' . $idx];
            }
        }
        $sql = str_replace('VALUES (:createDateTime, :aspitId, :indexNumber, :outPutCategoryCode, :meisaiGroupCode, :meisaiGroupName, :categoryCode, :categoryName, :settingFlag)', $sqlValueList, $sql);

        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        //SQL実行
        $stmt->executeSql();
        return $meisaiGroupNameList;
    }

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
     * @param string $tenpoCode      店舗コード
     * @param string $updateDateTime 更新日付
     * @return int 登録したデータのレコード数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateOutputCategory(array $criteria, string $tenpoCode, string $updateDateTime): int
    {
        $this->deleteOutputCategory($tenpoCode);
        $this->deleteOutputCategoryGroup($tenpoCode);
        $this->deleteOutputCategoryGroupTarget($tenpoCode);
        return $this->insertOutputCategory($criteria, $tenpoCode, $updateDateTime);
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
     * @param string $tenpoCode      店舗コード
     * @param string $updateDateTime 更新日付
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertOutputCategory(array $criteria, string $tenpoCode, string $updateDateTime): int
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

        //SQLのVALUE部は置き換えを行う
        $sqlValueList = '';
        for ($idx = 0; $idx < $criteria['detailCount_loadLayerView05']; $idx++) {
            if (!$criteria['delete_loadLayerView05_' . $idx]) {
                //削除チェックがある行は飛ばす
                $index = str_pad((string)$idx, 4, '0', STR_PAD_LEFT);
                if ($sqlValueList) {
                    $sqlValueList .= ',(:kigyoCode' . $index . ', :tenpoCode' . $index . ', :outputCategoryCode' . $index . ', :posDataKbn' . $index . ', :displayOrder' . $index . ', :userId' . $index . ', :updateDateTime' . $index . ')';
                } else {
                    $sqlValueList .= 'VALUES (:kigyoCode' . $index . ', :tenpoCode' . $index . ', :outputCategoryCode' . $index . ', :posDataKbn' . $index . ', :displayOrder' . $index . ', :userId' . $index . ', :updateDateTime' . $index . ')';
                }
                $parameterInfoList->addIntValue('kigyoCode' . $index, $this->getAspitSession()->workComCode());
                $parameterInfoList->addIntValue('tenpoCode' . $index, $tenpoCode);
                $parameterInfoList->addIntValue('outputCategoryCode' . $index, $criteria['outputCategoryCode_loadLayerView05_' . $idx]);
                $parameterInfoList->addIntValue('posDataKbn' . $index, $criteria['posData_' . $idx]);
                $parameterInfoList->addIntValue('displayOrder' . $index, $criteria['displayOrder_loadLayerView05_' . $idx] ?: 99);
                $parameterInfoList->addStrValue('userId' . $index, $this->getAspitSession()->logonUserId());
                $parameterInfoList->addStrValue('updateDateTime' . $index, $updateDateTime);
            }
        }
        $sql = str_replace('VALUES (:kigyoCode, :tenpoCode, :outputCategoryCode, :posDataKbn, :displayOrder, :userId, :updateDateTime)', $sqlValueList, $sql);

        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        //SQL実行
        $rowCount = $stmt->executeSql();

        //[M_営業日報内訳出力カテゴリ集計設定]登録処理
        $this->insertOutputCategoryGroup($criteria['createDateTime_loadLayerView05'], $tenpoCode, $updateDateTime);
        //[M_営業日報内訳出力カテゴリ集計設定対象]登録処理
        $this->insertOutputCategoryGroupTarget($criteria['createDateTime_loadLayerView05'], $tenpoCode, $updateDateTime);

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

    /**
     * [WZ_PHPプロトタイプ用]レコード取得処理（ページネーションあり）。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string     $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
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
 FROM [WZ_PHPプロトタイプ用] WITH(NOLOCK)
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
 [プロトタイプCD]
,[プロトタイプ名称]
,[プロトタイプ区分]
,[プロトタイプ数量]
,[プロトタイプ倍率]
,[プロトタイプファイル名]
,[ﾕｰｻﾞID]
,[更新日付]
,[行番号]
,[削除フラグ]
 FROM [WZ_PHPプロトタイプ用] WITH(NOLOCK)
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

        //TODO: ※必要があれば $data の加工も可能（※foreach時の「&」による参照渡しはこのような加工時のみ使用すること）
        //foreach ($data as &$row) {
        //    $row['加工情報'] = 1;
        //}
        $pagingData->data = $data;

        return $pagingData;
    }
    //endregion

    //region updateメソッドでの利用を想定したサンプルメソッド

    /**
     * [Z_プロトタイプ設定]のレコード更新処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $updateDateTime [Z_プロトタイプ設定].[更新日付]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateRecord(array $requestData, string $updateDateTime)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [Z_プロトタイプ設定] SET
 [名称検索可否] = :enableSearchName
,[数量最小値] = :minAmount
,[数量最大値] = :maxAmount
,[ﾕｰｻﾞID] = :logonUserId
,[更新日付] = :updateDateTime
 WHERE [ID] = 1
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindBoolValue('enableSearchName', $requestData['enableSearchName'] === EnableFilter::ENABLE);
        $stmt->bindIntValue('minAmount', $requestData['minAmount']);
        $stmt->bindIntValue('maxAmount', $requestData['maxAmount']);
        $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        //更新処理
        return $stmt->executeSql();
    }

    /**
     * [WZ_PHPプロトタイプ用]による[Z_プロトタイプ用]のレコード更新・削除処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     * TODO: ※MERGE文のサンプルとしてINSERTも書いておく。
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param string $updateDateTime [Z_プロトタイプ用].[更新日付]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateRecords(string $createDateTime, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
MERGE INTO [Z_プロトタイプ用] USING
(SELECT
 [プロトタイプCD]
,[プロトタイプ名称]
,[プロトタイプ区分]
,[プロトタイプ数量]
,[プロトタイプ倍率]
,[プロトタイプファイル名]
,[削除フラグ]
,:logonUserId AS ﾕｰｻﾞID
,:updateDateTime AS 更新日付
 FROM [WZ_PHPプロトタイプ用] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
) AS TMP
 ON TMP.[プロトタイプCD] = [Z_プロトタイプ用].[プロトタイプCD]
 WHEN MATCHED AND [削除フラグ] = 1 THEN
 DELETE
 WHEN MATCHED AND [削除フラグ] = 0 THEN
 UPDATE SET
 [プロトタイプ名称] = TMP.[プロトタイプ名称]
,[プロトタイプ区分] = TMP.[プロトタイプ区分]
,[プロトタイプ数量] = TMP.[プロトタイプ数量]
,[プロトタイプ倍率] = TMP.[プロトタイプ倍率]
,[プロトタイプファイル名] = TMP.[プロトタイプファイル名]
 WHEN NOT MATCHED THEN
 INSERT
([プロトタイプCD]
,[プロトタイプ名称]
,[プロトタイプ区分]
,[プロトタイプ数量]
,[プロトタイプ倍率]
,[プロトタイプファイル名]
,[ﾕｰｻﾞID]
,[更新日付]
)
 VALUES
(TMP.[プロトタイプCD]
,TMP.[プロトタイプ名称]
,TMP.[プロトタイプ区分]
,TMP.[プロトタイプ数量]
,TMP.[プロトタイプ倍率]
,TMP.[プロトタイプファイル名]
,TMP.[ﾕｰｻﾞID]
,TMP.[更新日付]
);
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        //更新処理
        return $stmt->executeSql();
    }
    //endregion

    //region insertメソッドでの利用を想定したサンプルメソッド
    /**
     * [Z_プロトタイプ用]のレコード登録処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $updateDateTime [Z_プロトタイプ用].[更新日付]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertRecord(array $requestData, string $updateDateTime)
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [Z_プロトタイプ用]
([プロトタイプCD]
,[プロトタイプ名称]
,[プロトタイプ区分]
,[プロトタイプ数量]
,[プロトタイプ倍率]
,[プロトタイプファイル名]
,[ﾕｰｻﾞID]
,[更新日付]
)
 VALUES
(:prototypeCode
,:prototypeName
,:prototypeKubun
,:prototypeAmount
,:prototypeRate
,:prototypeFileName
,:logonUserId
,:updateDateTime
);
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('prototypeCode', $requestData['code']);
        $stmt->bindStrValue('prototypeName', $requestData['name']);
        $stmt->bindIntValue('prototypeKubun', $requestData['kubun']);
        $stmt->bindIntValue('prototypeAmount', $requestData['amount']);
        $stmt->bindDecValue('prototypeRate', $requestData['rate']);
        $stmt->bindStrValue('prototypeFileName', $requestData['fileName']);
        $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        //登録処理
        return $stmt->executeSql();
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
 WHERE [SESSIONID] = '{$sessionId}'
 AND [作成日時] = '{$createDateTime}'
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
     * @param array  $settingList    設定リスト
     * @param string $programId      プログラムID
     * @return string [L_プレビューログF].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertPreviewLogTables(string $createDateTime, array $requestData, array $settingList, string $programId): string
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
    public function selectDownloadStatus($shoriId): string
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
    public function updateDownloadLogStatus_ProcessingToFailed($shoriId): int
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
    public function selectUploadLogStatus($shoriId)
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
    public function updateUploadLogStatus_ProcessingToFailed($shoriId)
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
        $sql = str_replace('TOP 100', "TOP {$limitCount}", $sql);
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
}
