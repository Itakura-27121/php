<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Dao;

//インポート
use App\Common\Dao\Food\Kintai\BaseKintaiDao;
use App\Common\Enum\Food\NameMethod;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;


/**
 * 「タイムレコーダーメッセージマスタ」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 19.3.11  No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 吉村み
 */
class Tmfm10Dao extends BaseKintaiDao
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
     * メッセージ一覧取得処理。
     *
     * @param array      $criteria 検索条件
     * @param PagingItem $pagingData
     * @return PagingItem 応援データリスト
     * @throws AspitDatabaseException
     */
    public function selectMessagePagingItem(array $criteria, PagingItem $pagingData): PagingItem
    {
        $sql = <<<SQL
SELECT
  WK_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ.企業CD
  , WK_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ.店舗CD
  , 店舗名称
  , 他店舗件数
  , ﾒｯｾｰｼﾞCD
  , 登録店舗CD
  , ﾒｯｾｰｼﾞ
  , 掲載期間From
  , 掲載期間To
FROM (
  SELECT
    M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ.企業CD
    , MIN(M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ_対象店舗.店舗CD) 店舗CD
    , COUNT(M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ_対象店舗.店舗CD) - 1 他店舗件数
    , M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ.ﾒｯｾｰｼﾞCD
    , 登録店舗CD
    , ﾒｯｾｰｼﾞ
    , 掲載期間From
    , 掲載期間To
  FROM M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ WITH(NOLOCK)
    LEFT JOIN M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ_対象店舗 WITH(NOLOCK)
     ON M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ_対象店舗.企業CD = M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ.企業CD
     AND M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ_対象店舗.ﾒｯｾｰｼﾞCD = M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ.ﾒｯｾｰｼﾞCD
  WHERE M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ.企業CD = :kigyoCode
    AND M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ.掲載期間From <= :viewingPeriodTo
    AND M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ.掲載期間To >= :viewingPeriodFrom
    AND M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ.ﾒｯｾｰｼﾞ LIKE :timeRecorderMessage
  GROUP BY
    M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ.企業CD
    , M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ.ﾒｯｾｰｼﾞCD
    , 登録店舗CD
    , ﾒｯｾｰｼﾞ
    , 掲載期間From
    , 掲載期間To
) WK_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ
  LEFT JOIN M_店舗 WITH(NOLOCK)
    ON M_店舗.企業CD = WK_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ.企業CD
    AND M_店舗.店舗CD = WK_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ.店舗CD
WHERE EXISTS (
  SELECT *
  FROM M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ_対象店舗 WITH (NOLOCK)
  WHERE M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ_対象店舗.企業CD = WK_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ.企業CD
  AND M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ_対象店舗.ﾒｯｾｰｼﾞCD = WK_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ.ﾒｯｾｰｼﾞCD
  AND M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ_対象店舗.店舗CD = :tenpoCode
)
ORDER BY
  掲載期間From DESC
  , 店舗CD
  , ﾒｯｾｰｼﾞCD
SQL;

        //店舗CD
        if ($this->getAspitSession()->workUserType() !== UserType::TENPO) {
            if (in_array('0', $criteria['tenpo'], true)) {
                //全ての店舗
                $sql = str_replace('AND M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ_対象店舗.店舗CD = :tenpoCode', '', $sql);
            } else {
                //選択店舗
                $parameterList = [];
                for ($idx = 0; $idx < count($criteria['tenpo']); $idx++) {
                    $parameterList[] = ':tenpoCode_' . $idx;
                }
                $sql = str_replace('AND M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ_対象店舗.店舗CD = :tenpoCode', 'AND M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ_対象店舗.店舗CD IN (' . implode(',', $parameterList) . ')', $sql);
            }
        }
        //掲載期間From
        if ($criteria['viewingPeriodFrom'] === '') {
            $sql = str_replace(' AND M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ.掲載期間To >= :viewingPeriodFrom', '', $sql);
        }
        //掲載期間To
        if ($criteria['viewingPeriodTo'] === '') {
            $sql = str_replace(' AND M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ.掲載期間From <= :viewingPeriodTo', '', $sql);
        }
        //メッセージ：部分一致
        if ($criteria['timeRecorderMessage'] === '') {
            $sql = str_replace(' AND M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ.ﾒｯｾｰｼﾞ LIKE :timeRecorderMessage', '', $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //企業CD
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        //店舗CD
        if ($this->getAspitSession()->workUserType() === UserType::TENPO) {
            //店舗ログオン
            $stmt->bindIntValue('tenpoCode', $this->getAspitSession()->workBrcCode());
        } else {
            if (!in_array('0', $criteria['tenpo'], true)) {
                //選択店舗
                for ($idx = 0; $idx < count($criteria['tenpo']); $idx++) {
                    $parameter = ':tenpoCode_' . $idx;
                    $stmt->bindIntValue($parameter, substr($criteria['tenpo'][$idx], -4));
                }
            }
        }
        //掲載期間From
        if ($criteria['viewingPeriodFrom'] !== '') {
            $stmt->bindStrValue('viewingPeriodFrom', $criteria['viewingPeriodFrom']);
        }
        //掲載期間To
        if ($criteria['viewingPeriodTo'] !== '') {
            $stmt->bindStrValue('viewingPeriodTo', $criteria['viewingPeriodTo']);
        }
        //メッセージ：部分一致
        if ($criteria['timeRecorderMessage'] !== '') {
            $stmt->bindStrValue('timeRecorderMessage', $this->formatToFuzzySearch($criteria['timeRecorderMessage']));
        }
        return $stmt->selectPageData($pagingData);
    }

    /**
     * [M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ]取得処理。
     *
     * @param string $kigyoCode   企業CD
     * @param string $messageCode ﾒｯｾｰｼﾞCD
     * @return array 該当レコードを ['項目名' => 値] とした形式の配列
     * @throws AspitDatabaseException DBエラー発生時。
     * @throws AspitNoRecordException レコードなし時。
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function selectTimeRecorderMessageMaster(string $kigyoCode, string $messageCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  ﾒｯｾｰｼﾞ
  , 掲載期間From
  , 掲載期間To
FROM M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ WITH(NOLOCK)
WHERE 企業CD = :kigyoCode
  AND ﾒｯｾｰｼﾞCD = :messageCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('messageCode', $messageCode);
        //１行の全項目取得
        return $stmt->selectFirstRow();
    }

    /**
     * 店舗データ取得処理。
     *
     * @param array $criteria
     * @return array [項目名 => 値]形式の２次元配列。
     * @throws AspitDatabaseException DBエラー発生時。
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     * @throws \App\Common\Exception\AspitDatabaseUnexpectedException
     */
    public function selectTenpoDataList(array $criteria): array
    {
        //条件の詳細確認
        //・店舗コード（From・To）
        $criteria['tenpoCodeFrom'] = ctype_digit($criteria['tenpoCodeFrom']) ? (int)$criteria['tenpoCodeFrom'] : 0;
        $criteria['tenpoCodeTo'] = ctype_digit($criteria['tenpoCodeTo']) ? (int)$criteria['tenpoCodeTo'] : 9999;

        //SQL構築
        $sql = <<<SQL
SELECT
 [M_店舗].[企業CD]
,[M_店舗].[店舗CD]
,抽出店舗.[店舗名称]
,CASE WHEN M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ_対象店舗.[企業CD] IS NULL THEN 0 ELSE 1 END 店舗対象フラグ
 FROM [M_店舗] WITH(NOLOCK)
 INNER JOIN 
 (SELECT 0 AS 企業CD, 0 AS 店舗CD, 0 AS 店舗区分, '' AS 店舗名称, 0 AS ソート用企業) AS 抽出店舗
 ON 抽出店舗.[企業CD] = [M_店舗].[企業CD]
 AND 抽出店舗.[店舗CD] = [M_店舗].[店舗CD]
 LEFT JOIN M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ_対象店舗 WITH(NOLOCK)
 ON M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ_対象店舗.[企業CD] = [M_店舗].[企業CD]
 AND M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ_対象店舗.[店舗CD] = [M_店舗].[店舗CD]
 AND M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ_対象店舗.[ﾒｯｾｰｼﾞCD] = :messageCode
 WHERE [M_店舗].[店舗CD] BETWEEN :tenpoCodeFrom AND :tenpoCodeTo
 AND [M_店舗].[店舗名称] LIKE :tenpoName
 AND [M_店舗].[企業CD] = :kigyoCode
 AND [M_店舗].[業態CD] = :gyotaiCode
 AND [M_店舗].[地区CD] = :chikuCode
 ORDER BY
 抽出店舗.[ソート用企業]
,抽出店舗.[店舗CD]
SQL;
        $search = '(SELECT 0 AS 企業CD, 0 AS 店舗CD, 0 AS 店舗区分, \'\' AS 店舗名称, 0 AS ソート用企業) AS 抽出店舗';
        $replace = '(' . $this->getSelectedTenpoSubQuery_kigyo($criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix') . ') AS 抽出店舗';
        $sql = str_replace($search, $replace, $sql);
        if ($criteria['tenpoName'] === '') {
            $sql = str_replace(' AND [M_店舗].[店舗名称] LIKE :tenpoName', '', $sql);
        }
        if ($criteria['kigyoCode'] === 0) {
            $sql = str_replace(' AND [M_店舗].[企業CD] = :kigyoCode', '', $sql);
        }
        if (in_array('0', $criteria['gyotai'], true)) {
            //全ての業態
            $sql = str_replace(' AND [M_店舗].[業態CD] = :gyotaiCode', '', $sql);
        } else {
            //選択業態
            $parameterList = [];
            for ($idx = 0; $idx < count($criteria['gyotai']); $idx++) {
                $parameterList[] = ':gyotaiCode_' . $idx;
            }
            if ($parameterList) {
                $sql = str_replace(' AND [M_店舗].[業態CD] = :gyotaiCode', ' AND [M_店舗].[業態CD] IN (' . implode(',', $parameterList) . ')', $sql);
            } else {
                $sql = str_replace(' AND [M_店舗].[業態CD] = :gyotaiCode', '', $sql);
            }
        }
        if (in_array('0', $criteria['chiku'], true)) {
            //全ての地区
            $sql = str_replace(' AND [M_店舗].[地区CD] = :chikuCode', '', $sql);
        } else {
            //選択地区
            $parameterList = [];
            for ($idx = 0; $idx < count($criteria['chiku']); $idx++) {
                $parameterList[] = ':chikuCode_' . $idx;
            }
            if ($parameterList) {
                $sql = str_replace(' AND [M_店舗].[地区CD] = :chikuCode', ' AND [M_店舗].[地区CD] IN (' . implode(',', $parameterList) . ')', $sql);
            } else {
                $sql = str_replace(' AND [M_店舗].[地区CD] = :chikuCode', '', $sql);
            }
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $this->bindSelectedTenpoValue($stmt, $criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix');
        $stmt->bindIntValue('tenpoCodeFrom', $criteria['tenpoCodeFrom']);
        $stmt->bindIntValue('tenpoCodeTo', $criteria['tenpoCodeTo']);
        if ($criteria['tenpoName'] !== '') {
            switch ($criteria['tenpoNameMethod']) {
                case NameMethod::FUZZY_SEARCH:
                    //店舗名：部分一致
                    $stmt->bindStrValue('tenpoName', $this->formatToFuzzySearch($criteria['tenpoName']));
                    break;
                case NameMethod::EXACT_MATCH:
                    //店舗名：完全一致
                    $stmt->bindStrValue('tenpoName', $criteria['tenpoName']);
                    break;
                case NameMethod::FORWARD_MATCH:
                    //店舗名：前方一致
                    $stmt->bindStrValue('tenpoName', $this->formatToForwardMatch($criteria['tenpoName']));
                    break;
                case NameMethod::BACKWARD_MATCH:
                    //店舗名：後方一致
                    $stmt->bindStrValue('tenpoName', $this->formatToBackwardMatch($criteria['tenpoName']));
                    break;
            }
        }
        if ($criteria['kigyoCode'] !== 0) {
            $stmt->bindIntValue('kigyoCode', $criteria['kigyoCode']);
        }
        //業態CD
        if (!in_array('0', $criteria['gyotai'], true)) {
            //選択業態
            for ($idx = 0; $idx < count($criteria['gyotai']); $idx++) {
                $parameter = ':gyotaiCode_' . $idx;
                $stmt->bindIntValue($parameter, substr($criteria['gyotai'][$idx], -4));
            }
        }
        //地区CD
        if (!in_array('0', $criteria['chiku'], true)) {
            //選択地区
            for ($idx = 0; $idx < count($criteria['chiku']); $idx++) {
                $parameter = ':chikuCode_' . $idx;
                $stmt->bindIntValue($parameter, substr($criteria['chiku'][$idx], -4));
            }
        }
        //ﾒｯｾｰｼﾞCD
        $stmt->bindIntValue('messageCode', $criteria['messageCode']);

        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * タイムレコーダーメッセージ設定削除処理。
     *
     * @param array $requestData
     * @return void
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteMessageSetting(array $requestData)
    {
        //[M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ]削除処理
        $this->logger->debug('Tmfm10Dao->deleteTimeRecorderMessageMaster：[M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ]削除処理');
        $this->deleteTimeRecorderMessageMaster($requestData['kigyoCode'], $requestData['messageCode']);
        //[M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ_対象店舗]削除処理
        $this->logger->debug('Tmfm10Dao->deleteTimeRecorderMessageMaster_targetTenpo：[M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ_対象店舗]削除処理');
        $this->deleteTimeRecorderMessageMaster_targetTenpo($requestData['kigyoCode'], $requestData['messageCode']);
    }

    /**
     * [M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ]レコード削除処理。
     *
     * @param string $kigyoCode   企業CD
     * @param string $messageCode ﾒｯｾｰｼﾞCD
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    private function deleteTimeRecorderMessageMaster(string $kigyoCode, string $messageCode): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ]
WHERE [dbo].[M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ].[企業CD] = :kigyoCode
AND [dbo].[M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ].[ﾒｯｾｰｼﾞCD] = :messageCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('messageCode', $messageCode);
        //DELETE実行
        return $stmt->executeSql();
    }

    /**
     * [M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ_対象店舗]レコード削除処理。
     *
     * @param string $kigyoCode   企業CD
     * @param string $messageCode ﾒｯｾｰｼﾞCD
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    private function deleteTimeRecorderMessageMaster_targetTenpo(string $kigyoCode, string $messageCode): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ_対象店舗]
WHERE [dbo].[M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ_対象店舗].[企業CD] = :kigyoCode
AND [dbo].[M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ_対象店舗].[ﾒｯｾｰｼﾞCD] = :messageCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('messageCode', $messageCode);
        //DELETE実行
        return $stmt->executeSql();
    }

    /**
     * タイムレコーダーメッセージ設定更新処理。
     *
     * @param array $requestData
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function updateMessageSetting(array $requestData)
    {
        if ($requestData['messageCode'] === '') {
            //新規登録
            //[M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ].[MAX(ﾒｯｾｰｼﾞCD)]取得処理
            $this->logger->debug('Tmfm10Dao->selectMaxMessageCode：[M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ].[MAX(ﾒｯｾｰｼﾞCD)]取得処理');
            $maxMessageCode = $this->selectMaxMessageCode($requestData['kigyoCode']);
            $requestData['messageCode'] = (string)((int)$maxMessageCode + 1);
            //[M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ]登録処理
            $this->logger->debug('Tmfm10Dao->insertTimeRecorderMessageMaster：[M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ]登録処理');
            $this->insertTimeRecorderMessageMaster($requestData);
        } else {
            //更新
            //[M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ]更新処理
            $this->logger->debug('Tmfm10Dao->updateTimeRecorderMessageMaster：[M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ]更新処理');
            $this->updateTimeRecorderMessageMaster($requestData);
        }
        //[M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ_対象店舗]登録処理（DELETE-INSERT）
        $this->logger->debug('Tmfm10Dao->deleteTimeRecorderMessageMaster_targetTenpo：[M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ_対象店舗]削除処理');
        $this->deleteTimeRecorderMessageMaster_targetTenpo($requestData['kigyoCode'], $requestData['messageCode']);
        if ($this->getAspitSession()->workUserType() === UserType::TENPO) {
            //店舗ログオン
            $this->logger->debug('Tmfm10Dao->insertTimeRecorderMessageMaster_targetTenpo：[M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ_対象店舗]登録処理');
            $this->insertTimeRecorderMessageMaster_targetTenpo($requestData, $this->getAspitSession()->workBrcCode());
        } else {
            for ($i = 0; $i < (int)$requestData['tenpoCount']; $i++) {
                if ($requestData['tenpoTargetFlag_' . $i]) {
                    //選択店舗を登録する
                    $this->logger->debug('Tmfm10Dao->insertTimeRecorderMessageMaster_targetTenpo：[M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ_対象店舗]登録処理');
                    $this->insertTimeRecorderMessageMaster_targetTenpo($requestData, $requestData['tenpoCode_' . $i]);
                }
            }
        }
    }

    /**
     * [M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ].[MAX(ﾒｯｾｰｼﾞCD)]取得処理。
     *
     * @param string $kigyoCode 企業CD
     * @return string intValueの値
     * @throws AspitDatabaseException DBエラー発生時。
     * @throws AspitNoRecordException レコードなし時。null時。このSQLでは発生しません。
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    private function selectMaxMessageCode(string $kigyoCode): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT ISNULL(MAX(ﾒｯｾｰｼﾞCD), 0) ﾒｯｾｰｼﾞCD
FROM M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ WITH(NOLOCK)
WHERE 企業CD = :kigyoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        //単一項目取得
        return $stmt->selectFirstData();
    }

    /**
     * [M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ]レコード登録処理。
     *
     * @param array $requestData
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    private function insertTimeRecorderMessageMaster(array $requestData): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ (
企業CD
, ﾒｯｾｰｼﾞCD
, 登録店舗CD
, ﾒｯｾｰｼﾞ
, 掲載期間From
, 掲載期間To
, ﾕｰｻﾞID
, 更新日付
) VALUES (
:kigyoCode
, :messageCode
, :insertTenpoCode
, :timeRecorderMessage
, :viewingPeriodFrom
, :viewingPeriodTo
, :userId
, :updateDate
)
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $requestData['kigyoCode']);
        $stmt->bindIntValue('messageCode', $requestData['messageCode']);
        $stmt->bindIntValue('insertTenpoCode', $this->getAspitSession()->workBrcCode());
        $stmt->bindStrValue('timeRecorderMessage', $requestData['timeRecorderMessage_messageSetting']);
        $stmt->bindStrValue('viewingPeriodFrom', $requestData['viewingPeriodFrom_messageSetting']);
        $stmt->bindStrValue('viewingPeriodTo', $requestData['viewingPeriodTo_messageSetting']);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDate', date_create_immutable('now')->format(DateTimeUtility::DATE_TIME));
        //INSERT実行
        return $stmt->executeSql();
    }

    /**
     * [M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ]レコード更新処理。
     *
     * @param array $requestData
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    private function updateTimeRecorderMessageMaster(array $requestData): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ SET
ﾒｯｾｰｼﾞ = :timeRecorderMessage
, 掲載期間From = :viewingPeriodFrom
, 掲載期間To = :viewingPeriodTo
, ﾕｰｻﾞID = :userId
, 更新日付 = :updateDate
WHERE
  企業CD = :kigyoCode
  AND ﾒｯｾｰｼﾞCD = :messageCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $requestData['kigyoCode']);
        $stmt->bindIntValue('messageCode', $requestData['messageCode']);
        $stmt->bindStrValue('timeRecorderMessage', $requestData['timeRecorderMessage_messageSetting']);
        $stmt->bindStrValue('viewingPeriodFrom', $requestData['viewingPeriodFrom_messageSetting']);
        $stmt->bindStrValue('viewingPeriodTo', $requestData['viewingPeriodTo_messageSetting']);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDate', date_create_immutable('now')->format(DateTimeUtility::DATE_TIME));
        //UPDATE実行
        return $stmt->executeSql();
    }

    /**
     * [M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ_対象店舗]レコード登録処理。
     *
     * @param array  $requestData
     * @param string $tenpoCode
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    private function insertTimeRecorderMessageMaster_targetTenpo(array $requestData, string $tenpoCode): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ_対象店舗 (
企業CD
, ﾒｯｾｰｼﾞCD
, 店舗CD
, ﾕｰｻﾞID
, 更新日付
) VALUES (
:kigyoCode
, :messageCode
, :tenpoCode
, :userId
, :updateDate
)
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $requestData['kigyoCode']);
        $stmt->bindIntValue('messageCode', $requestData['messageCode']);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDate', date_create_immutable('now')->format(DateTimeUtility::DATE_TIME));
        //INSERT実行
        return $stmt->executeSql();
    }
}
