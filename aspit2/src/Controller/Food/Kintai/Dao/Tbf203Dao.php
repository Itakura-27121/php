<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Kintai\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Enum\ConnectionNo;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;

/**
 * 「勤怠データ適用区分設定」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 19.4.2   No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 力久
 */
class Tbf203Dao extends BaseAspitFoodDao
{
    /**
     * コンストラクタ。
     *
     * @param AspitItem $info Aspit基盤情報。
     */
    public function __construct(AspitItem $info)
    {
        parent::__construct($info, ConnectionNo::KINTAI);
    }

    /**
     * 店舗レコード取得処理（ページネーションあり）。
     *
     * @param PagingItem $pagingData ページネーション用
     * @param array      $criteria   検索条件
     * @return PagingItem
     * @throws AspitException DBエラー発生時および、他ユーザ更新時
     */
    public function selectPagingItem(PagingItem $pagingData, array $criteria): PagingItem
    {
        //SQL構築(表示用リスト取得)
        $sql = <<<SQL
SELECT
 [M_企業].企業CD
 , 0 AS 店舗CD
 , '' AS 店舗名称
 , CASE WHEN ISNULL(企業設定.企業CD, 0) = 0 THEN '' ELSE '有' END AS 設定
FROM [M_企業] WITH(NOLOCK)
LEFT JOIN [M_勤怠データ_DL六適用区分_変換設定] AS 企業設定 WITH(NOLOCK)
   ON 企業設定.企業CD = M_企業.企業CD
  AND 企業設定.店舗CD = 0
WHERE [M_企業].企業CD = :kigyoCode1
  AND CASE WHEN ISNULL(企業設定.企業CD, 0) = 0 THEN 1 ELSE 1 END = 1
UNION
SELECT
 [M_店舗].企業CD
 , [M_店舗].店舗CD
 , [M_店舗].店舗名称
 , CASE WHEN ISNULL(店舗設定.企業CD, 0) = 0 THEN '' ELSE '有' END AS 設定
 FROM [M_店舗] WITH(NOLOCK)
LEFT JOIN [M_勤怠データ_DL六適用区分_変換設定] AS 店舗設定 WITH(NOLOCK)
   ON 店舗設定.企業CD = [M_店舗].企業CD
  AND 店舗設定.店舗CD = [M_店舗].店舗CD
WHERE [M_店舗].企業CD = :kigyoCode2
SQL;

        if($criteria['codeFrom'] !== ''){
            $sql .= ' AND [M_店舗].店舗CD >= :tenpoCodeFrom ';
        }
        if($criteria['codeTo'] !== ''){
            $sql .= ' AND [M_店舗].店舗CD <= :tenpoCodeTo ';
        }
        if($criteria['tenpoName'] !== ''){
            $sql .= ' AND [M_店舗].店舗名称 LIKE :tenpoName ';
        }
        if($criteria['settingMethod'] !== '3'){
            //企業設定
            $search = 'AND CASE WHEN ISNULL(企業設定.企業CD, 0) = 0 THEN 1 ELSE 1 END = 1';
            $replace = 'AND CASE WHEN ISNULL(企業設定.企業CD, 0) = 0 THEN 2 ELSE 1 END = :settingMethod1';
            $sql = str_replace($search, $replace, $sql);

            //店舗設定
            $sql .= ' AND CASE WHEN ISNULL(店舗設定.企業CD, 0) = 0 THEN 2 ELSE 1 END = :settingMethod2 ';
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode1', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('kigyoCode2', $this->getAspitSession()->workComCode());

        if($criteria['codeFrom'] !== ''){
            $stmt->bindIntValue('tenpoCodeFrom', $criteria['codeFrom']);
        }
        if($criteria['codeTo'] !== ''){
            $stmt->bindIntValue('tenpoCodeTo', $criteria['codeTo']);
        }
        if($criteria['tenpoName'] !== ''){
            $stmt->bindStrValue('tenpoName', '%'.$criteria['tenpoName'].'%');
        }
        if($criteria['settingMethod'] !== '3'){
            $stmt->bindIntValue('settingMethod1', $criteria['settingMethod']);
            $stmt->bindIntValue('settingMethod2', $criteria['settingMethod']);
        }

        //複数項目取得
        return $stmt->selectPageData($pagingData);
    }

    /**
     * 単価時間設定取得
     *
     * @param string $tenpoCode  店舗CD
     * @param int    $selectType 1:店舗設定取得 2:FC設定取得 3:業態設定取得 4:企業設定取得
     * @return array
     * @throws AspitDatabaseException
     */
    public function selectTankaTimeSetting(string $tenpoCode, int $selectType)
    {
        //SQL構築
        $sql = <<<SQL
 SELECT
     M_単価時間設定.企業CD
     , M_単価時間設定.業態CD
     , M_単価時間設定.店舗CD
     , M_単価時間設定.適用区分
     , M_単価時間設定.適用区分名
   FROM M_企業 WITH(NOLOCK)
   LEFT JOIN M_店舗 WITH(NOLOCK)
     ON M_店舗.企業CD = M_企業.企業CD
    AND M_店舗.店舗CD = :tenpoCode
   LEFT JOIN M_企業修正 WITH(NOLOCK)
     ON M_企業修正.企業CD = ISNULL(M_店舗.FCｵｰﾅｰ企業CD, 0)
    AND M_企業修正.ＦＣ店舗設定 = 1
  INNER JOIN M_単価時間設定 WITH(NOLOCK)
     ON M_単価時間設定.企業CD = M_企業.企業CD
    AND M_単価時間設定.店舗CD = 0
    AND M_単価時間設定.業態CD = 0
 WHERE M_企業.企業CD = :kigyoCode
 ORDER BY M_単価時間設定.適用区分
SQL;

        switch ($selectType) {
            case 1: //店舗設定
                $search = 'AND M_単価時間設定.店舗CD = 0';
                $replace = 'AND M_単価時間設定.店舗CD = M_店舗.店舗CD';
                $sql = str_replace($search, $replace, $sql);

                break;
            case 2: //FC設定
                $search = 'ON M_単価時間設定.企業CD = M_企業.企業CD';
                $replace = 'ON M_単価時間設定.企業CD = ISNULL(M_企業修正.企業CD, 0)';
                $sql = str_replace($search, $replace, $sql);

                break;
            case 3: //業態設定
                $search = 'AND M_単価時間設定.業態CD = 0';
                $replace = 'AND M_単価時間設定.業態CD = M_店舗.業態CD';
                $sql = str_replace($search, $replace, $sql);

                break;
            case 4: //企業設定
                //なにもしない

                break;
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        return $stmt->selectArrayData();

    }

    /**
     * 適用区分設定取得
     *
     * @param string $tenpoCode   店舗CD
     * @param array  $firstSelect 初期選択値
     * @return array
     * @throws AspitDatabaseException
     * @throws AspitNoRecordException
     */
    public function selectApplyKubunSetting(string $tenpoCode, array $firstSelect)
    {

        //SQL構築
        $sql = <<<SQL
 SELECT
    CASE WHEN ISNULL([M_勤怠データ_DL六適用区分_変換設定].企業CD, 0) = 0 THEN 0 ELSE 1 END AS 設定存在フラグ
  , ISNULL([M_店舗].店舗名称, '企業基本設定') AS 設定対象名称
  , CASE WHEN ISNULL([M_勤怠データ_DL六適用区分_変換設定].企業CD, 0) = 0 THEN :firstSelect1 ELSE [M_勤怠データ_DL六適用区分_変換設定].[適用区分1] END AS 適用区分1
  , CASE WHEN ISNULL([M_勤怠データ_DL六適用区分_変換設定].企業CD, 0) = 0 THEN :firstSelect2 ELSE [M_勤怠データ_DL六適用区分_変換設定].[適用区分2] END AS 適用区分2
  , CASE WHEN ISNULL([M_勤怠データ_DL六適用区分_変換設定].企業CD, 0) = 0 THEN :firstSelect3 ELSE [M_勤怠データ_DL六適用区分_変換設定].[適用区分3] END AS 適用区分3
  , CASE WHEN ISNULL([M_勤怠データ_DL六適用区分_変換設定].企業CD, 0) = 0 THEN :firstSelect4 ELSE [M_勤怠データ_DL六適用区分_変換設定].[適用区分4] END AS 適用区分4
  , CASE WHEN ISNULL([M_勤怠データ_DL六適用区分_変換設定].企業CD, 0) = 0 THEN :firstSelect5 ELSE [M_勤怠データ_DL六適用区分_変換設定].[適用区分5] END AS 適用区分5
  , CASE WHEN ISNULL([M_勤怠データ_DL六適用区分_変換設定].企業CD, 0) = 0 THEN :firstSelect6 ELSE [M_勤怠データ_DL六適用区分_変換設定].[適用区分6] END AS 適用区分6
   FROM M_企業 WITH(NOLOCK)
   LEFT JOIN M_店舗 WITH(NOLOCK)
     ON M_店舗.企業CD = M_企業.企業CD
    AND M_店舗.店舗CD = :tenpoCode1
   LEFT JOIN M_勤怠データ_DL六適用区分_変換設定 WITH(NOLOCK)
     ON M_勤怠データ_DL六適用区分_変換設定.企業CD = M_企業.企業CD
    AND M_勤怠データ_DL六適用区分_変換設定.店舗CD =  :tenpoCode2
 WHERE M_企業.企業CD = :kigyoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode1', $tenpoCode);
        $stmt->bindIntValue('tenpoCode2', $tenpoCode);

        $stmt->bindIntValue('firstSelect1', $firstSelect[0]);
        $stmt->bindIntValue('firstSelect2', $firstSelect[1]);
        $stmt->bindIntValue('firstSelect3', $firstSelect[2]);
        $stmt->bindIntValue('firstSelect4', $firstSelect[3]);
        $stmt->bindIntValue('firstSelect5', $firstSelect[4]);
        $stmt->bindIntValue('firstSelect6', $firstSelect[5]);
        return $stmt->selectFirstRow();

    }

    /**
     * [M_勤怠データ_DL六適用区分_変換設定]削除処理
     *
     * @param string $tenpoCode 店舗CD
     * @return int 削除数
     * @throws AspitDatabaseException
     */
    public function deleteKintaiBaseTrafficCostMaster(string $tenpoCode): int
    {
        $sql = <<<SQL
DELETE FROM [dbo].[M_勤怠データ_DL六適用区分_変換設定] 
WHERE [dbo].[M_勤怠データ_DL六適用区分_変換設定].[企業CD] = :kigyoCode 
  AND [dbo].[M_勤怠データ_DL六適用区分_変換設定].[店舗CD] = :tenpoCode
SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        //SQL実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    /**
     * [M_勤怠データ_DL六適用区分_変換設定]登録処理
     *
     * @param array $insertData 登録データ
     * @return int 登録数
     * @throws AspitDatabaseException
     */
    public function insertKintaiBaseTrafficCostMaster(array $insertData): int
    {

        $sqlColumn = '';
        $sqlValue = '';
        for ($i = 1; $i <= 6; $i++) {
            if ($insertData['applyKubun' . $i] !== '-1') {
                $sqlColumn = $sqlColumn . ', [適用区分' . $i . ']';
                $sqlValue = $sqlValue . ', :applyKubun' . $i;
            }
        }
        $sql = '';
        $sql .= ' INSERT INTO [M_勤怠データ_DL六適用区分_変換設定] ( ';
        $sql .= '   企業CD ';
        $sql .= '   , [店舗CD] ';
        $sql .= $sqlColumn;
        $sql .= '   , [ﾕｰｻﾞID] ';
        $sql .= '   , [更新日付] ';
        $sql .= ' ) ';
        $sql .= ' VALUES ( ';
        $sql .= '   :kigyoCode ';
        $sql .= '   , :tenpoCode ';
        $sql .= $sqlValue;
        $sql .= '   , :userId ';
        $sql .= '   , :createDatetime ';
        $sql .= ' ) ';


        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $insertData['tenpoCode_loadLayerApplyKubunSetting']);
        for ($i = 1; $i <= 6; $i++) {
            if ($insertData['applyKubun' . $i] !== '-1') {
                $stmt->bindIntValue('applyKubun' . $i, $insertData['applyKubun' . $i]);
            }
        }
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('createDatetime', date_create('now')->format(DateTimeUtility::DATE_TIME));
        //SQL実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

}
