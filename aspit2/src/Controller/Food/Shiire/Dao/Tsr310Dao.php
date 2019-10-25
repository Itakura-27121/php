<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Shiire\Dao;

//App\Common
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\Food\MControlDao;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitUnexpectedException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;

/**
 * 「割戻確認」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 17.12.26 No.17_073 センターフィー機能改修(s-790) 新規作成 by 松尾
 */
class Tsr310Dao extends BaseAspitFoodDao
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
     * 仕入先ログオンのとき、企業リストボックスの要素を抽出する。
     *
     * @return array 抽出データリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectKigyoDataList(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
       [M_企業仕入先].[企業CD]
      ,[M_企業].[企業略称]
  FROM [M_企業仕入先] WITH (NOLOCK)
 INNER JOIN [M_企業] WITH (NOLOCK)
    ON [M_企業].[企業CD] = [M_企業仕入先].[企業CD]
 INNER JOIN [M_割戻基本設定] WITH (NOLOCK)
    ON [M_割戻基本設定].[企業CD] = [M_企業仕入先].[企業CD]
   AND [M_割戻基本設定].[仕入先CD] = [M_企業仕入先].[仕入先CD] 
 WHERE [M_企業仕入先].[仕入先CD] = :shiiresakiCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $this->getAspitSession()->workComCode());
        //データ抽出
        $result = $stmt->selectKeyValueData();
        $stmt = NULL;
        return $result;
    }

    /**
     * 企業ログオンのとき、仕入先リストボックスの要素を抽出する。
     *
     * @return array 抽出データリスト
     * @throws AspitDatabaseException DBエラー時
     */
    public function selectShiiresakiDataList(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
       [M_企業仕入先].[仕入先CD]
      ,[M_企業仕入先].[仕入先略称]
  FROM [M_企業仕入先] WITH (NOLOCK)
 INNER JOIN [M_割戻基本設定] WITH (NOLOCK)
    ON [M_割戻基本設定].[企業CD] = [M_企業仕入先].[企業CD]
   AND [M_割戻基本設定].[仕入先CD] = [M_企業仕入先].[仕入先CD] 
 WHERE [M_企業仕入先].[企業CD] = :kigyoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        //データ抽出
        $result = $stmt->selectKeyValueData();
        $stmt = NULL;
        return $result;
    }

    /**
     * 指定企業の部門存在判定
     *
     * @param string $kigyoCd ログオン企業コード
     * @return bool （true:部門が存在する  false:部門が存在しない）
     * @throws AspitException DBエラー発生時
     */
    public function existKigyoBumon(string $kigyoCd): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
  FROM [M_部門] WITH (NOLOCK)
 WHERE [M_部門].[企業CD] = :kigyoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCd);
        //データ抽出
        $result = $stmt->selectExistData();
        $stmt = NULL;
        return $result;
    }

    /**
     * [M_企業仕入先].[締日] の取得処理（仕入先ログオン用）
     *
     * @param array $searchFormData 検索フォームデータ
     * @return array 締日リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectShimeDayListForShiiresakiLogon(array $searchFormData): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT DISTINCT
       [M_企業仕入先].[締日]
  FROM [M_企業仕入先] WITH(NOLOCK)
 INNER JOIN [M_割戻基本設定] WITH(NOLOCK)
    ON [M_割戻基本設定].[企業CD]   = [M_企業仕入先].[企業CD]
   AND [M_割戻基本設定].[仕入先CD] = [M_企業仕入先].[仕入先CD]
 WHERE [M_企業仕入先].[仕入先CD]   = :shiiresakiCode
SQL;
        if ($searchFormData['targetKigyoCode'] !== '0') {
            $sql .= " AND [M_企業仕入先].[企業CD] = :kigyoCode ";
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $this->getAspitSession()->workComCode());
        if ($searchFormData['targetKigyoCode'] !== '0') {
            $stmt->bindIntValue('kigyoCode', $searchFormData['targetKigyoCode']);
        }
        //データ抽出
        return $stmt->selectFirstCol();
    }

    /**
     * [M_企業仕入先].[締日] の取得処理（企業ログオン用）
     *
     * @param array $searchFormData 検索フォームデータ
     * @return array 締日リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectShimeDayListForKigyoLogon(array $searchFormData): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT DISTINCT
       [M_企業仕入先].[締日]
  FROM [M_企業仕入先] WITH(NOLOCK)
 INNER JOIN [M_割戻基本設定] WITH(NOLOCK)
    ON [M_割戻基本設定].[企業CD]   = [M_企業仕入先].[企業CD]
   AND [M_割戻基本設定].[仕入先CD] = [M_企業仕入先].[仕入先CD]
 WHERE [M_企業仕入先].[企業CD]   = :kigyoCode
SQL;
        if ($searchFormData['targetKigyoCode'] !== '0') {
            $sql .= " AND [M_企業仕入先].[仕入先CD] = :shiiresakiCode ";
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        if ($searchFormData['targetKigyoCode'] !== '0') {
            $stmt->bindIntValue('shiiresakiCode', $searchFormData['targetKigyoCode']);
        }
        //データ抽出
        return $stmt->selectFirstCol();
    }

    /**
     * [M_ｺﾝﾄﾛｰﾙ].[軽減税率開始日] を取得する。
     *
     * @return string 軽減税率開始日
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectReducedTaxRateBeginDate(): string
    {
        $dao = new MControlDao($this->info);
        $data = $dao->selectData();
        return $data['軽減税率開始日'];
    }

    /**
     * 仕入先ログオン時、企業検索レイヤの検索処理
     *
     * @param array      $requestData
     * @param PagingItem $pagingData
     * @param string     $kigyoCd
     * @return PagingItem
     * @throws AspitException DBエラー発生時
     */
    public function selectPageDataForShiiresakiLogon(array $requestData, PagingItem $pagingData, string $kigyoCd): PagingItem
    {
        $this->logger->debug('SelectboxTestController->selectPageData：$requestData=' . var_export($requestData, true));
        if ($requestData['codeTo'] === '') {
            $requestData['codeTo'] = '99999999';
        }
        //SQL構築
        $sql = <<<SQL
SELECT       
       [M_企業仕入先].[企業CD] AS [code]
      ,[M_企業].[企業略称] AS [name]
  FROM [M_企業仕入先] WITH (NOLOCK)
 INNER JOIN [M_企業] WITH (NOLOCK)
    ON [M_企業].[企業CD] = [M_企業仕入先].[企業CD]
 INNER JOIN [M_割戻基本設定] WITH (NOLOCK)
    ON [M_割戻基本設定].[企業CD] = [M_企業仕入先].[企業CD]
   AND [M_割戻基本設定].[仕入先CD] = [M_企業仕入先].[仕入先CD] 
 WHERE [M_企業仕入先].[仕入先CD] = :shiiresakiCode
   AND [M_企業仕入先].[企業CD] BETWEEN :kigyoCodeFrom AND :kigyoCodeTo
   AND ([M_企業].[企業名称] LIKE :fuzzyKigyoName_001 OR [M_企業].[企業略称] LIKE :fuzzyKigyoName_002)
SQL;
        try {
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('shiiresakiCode', $kigyoCd);
            $stmt->bindIntValue('kigyoCodeFrom', (int)$requestData['codeFrom']);
            $stmt->bindIntValue('kigyoCodeTo', (int)$requestData['codeTo']);
            $fuzzyKigyoName = $this->formatToFuzzySearch($requestData['name']);
            $stmt->bindStrValue('fuzzyKigyoName_001', $fuzzyKigyoName);
            $stmt->bindStrValue('fuzzyKigyoName_002', $fuzzyKigyoName);
            //データ抽出
            $pagingData = $stmt->selectPageData($pagingData);
            $stmt = NULL;
        } catch (AspitException $ex) {
            throw $ex;
        }
        return $pagingData;
    }

    /**
     * 企業ログオン時、仕入先検索レイヤの検索処理
     *
     * @param array      $requestData
     * @param PagingItem $pagingData
     * @param string     $kigyoCd
     * @return PagingItem
     * @throws AspitException DBエラー発生時
     */
    public function selectPageDataForKigyoLogon(array $requestData, PagingItem $pagingData, string $kigyoCd): PagingItem
    {
        $this->logger->debug('SelectboxTestController->selectPageData：$requestData=' . var_export($requestData, true));
        if ($requestData['codeTo'] === '') {
            $requestData['codeTo'] = '99999999';
        }
        //SQL構築
        $sql = <<<SQL
SELECT
       [M_企業仕入先].[仕入先CD] AS [code]
      ,[M_企業仕入先].[仕入先略称] AS [name]
  FROM [M_企業仕入先] WITH (NOLOCK)
 INNER JOIN [M_割戻基本設定] WITH (NOLOCK)
    ON [M_割戻基本設定].[企業CD] = [M_企業仕入先].[企業CD]
   AND [M_割戻基本設定].[仕入先CD] = [M_企業仕入先].[仕入先CD] 
 WHERE [M_企業仕入先].[企業CD] = :kigyoCode
   AND [M_企業仕入先].[仕入先CD] BETWEEN :shiiresakiCodeFrom AND :shiiresakiCodeTo
   AND [M_企業仕入先].[仕入先略称] LIKE :fuzzyShiiresakiName
SQL;
        try {
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $kigyoCd);
            $stmt->bindIntValue('shiiresakiCodeFrom', (int)$requestData['codeFrom']);
            $stmt->bindIntValue('shiiresakiCodeTo', (int)$requestData['codeTo']);
            $fuzzyShiiresakiName = $this->formatToFuzzySearch($requestData['name']);
            $stmt->bindStrValue('fuzzyShiiresakiName', $fuzzyShiiresakiName);
            //データ抽出
            $pagingData = $stmt->selectPageData($pagingData);
            $stmt = NULL;
        } catch (AspitException $ex) {
            throw $ex;
        }
        return $pagingData;
    }

    /**
     * [L_割戻計算処理ログ] に抽出条件を登録し、処理IDを取得する。
     *
     * @param array  $searchFormData 検索条件入力フォームのデータ
     * @param string $previewShoriId L_プレビューログFの処理ID
     * @return string 処理ID
     * @throws AspitException DBエラー発生時
     */
    public function insertCalcRebateShoriLog(array $searchFormData, string $previewShoriId): string
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [L_割戻計算処理ログ] (
       [AspitID]
      ,[作成日時]
      ,[ログイン企業CD]
      ,[ログインモード]
      ,[処理対象取引先CD]
      ,[対象期間指定区分]
      ,[出力単位]
      ,[出力項目_店舗]
      ,[出力項目_部門]
      ,[出力項目_大分類]
      ,[出力項目_食材]
      ,[消費税表示設定]
      ,[対象月度]
      ,[対象期間From]
      ,[対象期間To]
      ,[処理ｽﾃｰﾀｽ]
      ,[ｴﾗｰ件数]
      ,[メッセージ]
      ,[実行ﾕｰｻﾞID]
      ,[更新日付]
)
SELECT [L_プレビューログF].[SESSIONID]
      ,[L_プレビューログF].[作成日時]
      ,:logonKigyoCode
      ,:logonMode
      ,:targetKigyoCode
      ,:targetRangeDateKubun
      ,:outputUnitKubun
      ,:outputTenpoFlag
      ,:outputBumonFlag
      ,:outputDaibunruiFlag
      ,:outputShokuzaiFlag
      ,:displayTaxFlag
      ,:targetGetsudo
      ,:targetRangeDateFrom
      ,:targetRangeDateTo
      ,:shoriStatus
      ,:numberOfError
      ,:shoriMessage
      ,:executeUserId
      ,:updateDateTime
  FROM [L_プレビューログF] WITH(NOLOCK)
 WHERE [L_プレビューログF].[処理ID] = :shoriId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('logonKigyoCode', $searchFormData['logonKigyoCode']);
        $stmt->bindIntValue('logonMode', $searchFormData['logonMode']);
        $stmt->bindIntValue('targetKigyoCode', $searchFormData['targetKigyoCode']);
        $stmt->bindIntValue('targetRangeDateKubun', $searchFormData['targetRangeDateKubun']);
        $stmt->bindIntValue('outputUnitKubun', $searchFormData['outputUnitKubun']);
        $stmt->bindIntValue('outputTenpoFlag', is_null($searchFormData['outputTenpoFlag']) ? '0' : '1');
        $stmt->bindIntValue('outputBumonFlag', is_null($searchFormData['outputBumonFlag']) ? '0' : '1');
        $stmt->bindIntValue('outputDaibunruiFlag', is_null($searchFormData['outputDaibunruiFlag']) ? '0' : '1');
        $stmt->bindIntValue('outputShokuzaiFlag', is_null($searchFormData['outputShokuzaiFlag']) ? '0' : '1');
        $stmt->bindIntValue('displayTaxFlag', $searchFormData['displayTaxKubun']);
        $stmt->bindStrValue('targetGetsudo', strlen($searchFormData['stringTargetDate']) <= 10 ? $searchFormData['stringTargetDate'] : '');
        $stmt->bindStrValue('targetRangeDateFrom', strlen($searchFormData['stringTargetDate']) > 10 ? substr($searchFormData['stringTargetDate'], 0, 10) : '');
        $stmt->bindStrValue('targetRangeDateTo', strlen($searchFormData['stringTargetDate']) > 10 ? substr($searchFormData['stringTargetDate'], -10) : '');
        $stmt->bindIntValue('shoriStatus', 0);
        $stmt->bindIntValue('numberOfError', 0);
        $stmt->bindStrValue('shoriMessage', '');
        $stmt->bindStrValue('executeUserId', $searchFormData['logonUserId']);
        $stmt->bindStrValue('updateDateTime', $searchFormData['createDateTime']);
        $stmt->bindStrValue('shoriId', $previewShoriId);

        //INSERT実行 & 処理ID取得

        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        if ($rowCount > 0) {
            //処理IDの取得
            $shoriId = $this->conn->lastInsertId();
            return $shoriId;
        } else {
            throw new AspitUnexpectedException();
        }
    }
}
