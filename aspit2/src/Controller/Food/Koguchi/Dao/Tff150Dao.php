<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Koguchi\Dao;

//インポート
use App\Common\Dao\AspitStatement;
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;


/**
 * 「経費売上予算入力」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 19.1.17  No.18_057  Be BLOOM様開発案件 新規作成 by 松尾み
 * @version  Rev 19.1.30  No.18_057  Be BLOOM様開発案件 by 川村
 */
class Tff150Dao extends BaseAspitFoodDao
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

    //region SELECT系のメソッド

    /**
     * [M_損益基本]の存在チェック処理。
     *
     * @param string $kigyoCode 企業CD
     * @return bool
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectExistIncomeBase(string $kigyoCode): bool
    {
        //SQL構築
        $sql =
            <<<SQL
SELECT * FROM [M_損益基本] WITH (NOLOCK) WHERE [企業CD] = :kigyoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $kigyoCode);
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * 店舗・地区取得処理。
     *
     * 対象期間：年度　セレクト用
     *
     * @param array $criteria 検索条件
     * @return array
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectChikuAndTenpoForMeisaiSelect(array $criteria): array
    {
        $sql = <<<SQL
SELECT DISTINCT
   WF_経費.企業CD
 , WF_経費.地区CD
 , WF_経費.地区名称
 , WF_経費.店舗CD
 , WF_経費.店舗名称
FROM WF_経費売上予算 AS WF_経費 WITH(NOLOCK)
INNER JOIN M_店舗 AS 店舗
  ON WF_経費.企業CD = 店舗.企業CD 
  AND WF_経費.店舗CD = 店舗.店舗CD 
WHERE 作成日時 = :createDateTime 
  AND AspitId = :aspitId
  AND WF_経費.企業CD = :kigyoCode
  AND WF_経費.地区CD = :chikuCode
  AND EXISTS(
    SELECT *
    FROM M_店舗詳細 WITH(NOLOCK)
    WHERE WF_経費.企業CD = M_店舗詳細.企業CD
      AND WF_経費.店舗CD = M_店舗詳細.店舗CD
      AND ISNULL(M_店舗詳細.ASPITﾃﾞｰﾀ終了日付, '9999/99/99') >= :nengappiFrom
      AND ISNULL(M_店舗詳細.ASPITﾃﾞｰﾀ開始日付, '0000/00/00') <= :nengappiTo
  )
ORDER BY 
   WF_経費.企業CD
 , WF_経費.地区CD
 , WF_経費.店舗CD
SQL;
        //対象店舗の取得
        $replaceSql = $this->getSelectedTenpoSubQuery_kigyo($criteria['fcMode'], $criteria['tenpoKubun'], $criteria['baseDate'], '');
        $sql = str_replace('INNER JOIN M_店舗 AS 店舗', 'INNER JOIN (' . $replaceSql . ') AS 店舗', $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $criteria['createDateTime']);
        $stmt->bindStrValue('aspitId', $this->getAspitSession()->aspitId());
        $stmt->bindIntValue('kigyoCode', substr($criteria['selectChikuCode'], 0, 8));
        $stmt->bindIntValue('chikuCode', substr($criteria['selectChikuCode'], 8, 4));
        $stmt->bindStrValue('nengappiFrom', $criteria['nengappiRange']['from']);
        $stmt->bindStrValue('nengappiTo', $criteria['nengappiRange']['to']);
        $this->bindSelectedTenpoValue($stmt, $criteria['fcMode'], $criteria['tenpoKubun'], $criteria['baseDate'], '');

        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * 明細出力データの取得処理(共通ページング未使用)。
     *
     * @param array $criteria 検索条件
     * @return array 明細データ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectMeisaiDataList(array $criteria): array
    {
        $stmt = $this->createMeisaiDataStatement($criteria);
        return $this->createMeisaiDataList($criteria, $stmt->selectArrayData());
    }

    /**
     * 明細出力データの取得処理(共通ページング使用)。
     *
     * @param array      $criteria 検索条件
     * @param PagingItem $pagingData
     * @return PagingItem 明細データ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectMeisaiPagingItem(array $criteria, PagingItem $pagingData): PagingItem
    {
        $stmt = $this->createMeisaiDataStatement($criteria);
        $tempData = $stmt->selectPageData($pagingData);
        $tempData->data = $this->createMeisaiDataList($criteria, $tempData->data);
        return $tempData;
    }

    /**
     * 明細取得処理。
     *
     * @param array $criteria 検索条件
     * @return AspitStatement
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function createMeisaiDataStatement(array $criteria): AspitStatement
    {
        //SQL構築
        $sql =
            <<<SQL
SELECT
  SRC.作成日時
, SRC.AspitId
, SRC.企業CD 
    , SRC.店舗CD, SRC.店舗名称 
, SRC.地区CD 
, SRC.地区名称 
, ISNULL(年度目標.利益目標金額, 0) AS 利益目標金額
, ISNULL(月度目標.入力額, 0) AS 入力目標額
, SRC.年月 
, SRC.総店舗数
, SRC.総店舗数 - SRC.前年閉店済店舗数 - SRC.前年未開店店舗数 AS 前年店舗数
, SRC.総店舗数 - SRC.今年閉店済店舗数 - SRC.今年未開店店舗数 AS 今年店舗数
, SRC.前年度売上実績 
, SRC.前年度経費実績 
, SRC.今年度売上予算 
, SRC.今年度経費予算 
, SRC.今年度利益目標金額 
, SRC.承認済 
, SRC.未承認 
FROM ( 
    SELECT
      作成日時
    , AspitId
    , 企業CD
        , 店舗CD , 店舗名称  
    , 地区CD
    , 地区名称
    , 年月
    , SUM(ISNULL(前年度売上実績, 0)) AS 前年度売上実績
    , SUM(ISNULL(前年度経費実績, 0)) AS 前年度経費実績
    , SUM(ISNULL(今年度売上予算, 0)) AS 今年度売上予算
    , SUM(ISNULL(今年度経費予算, 0)) AS 今年度経費予算
    , SUM(ISNULL(今年度利益目標金額, 0)) AS 今年度利益目標金額
    , COUNT(CASE WHEN 今年閉店済ﾌﾗｸﾞ = 1 OR 今年未開店ﾌﾗｸﾞ = 1 THEN NULL ELSE (CASE WHEN 承認状況 = 2 THEN 1 ELSE NULL END) END) AS 承認済
    , COUNT(CASE WHEN 今年閉店済ﾌﾗｸﾞ = 1 OR 今年未開店ﾌﾗｸﾞ = 1 THEN NULL ELSE (CASE WHEN 承認状況 = 1 THEN 1 ELSE NULL END) END) AS 未承認
    , COUNT(*) AS 総店舗数
	, COUNT(前年閉店済ﾌﾗｸﾞ) AS 前年閉店済店舗数
	, COUNT(前年未開店ﾌﾗｸﾞ) AS 前年未開店店舗数
	, COUNT(今年閉店済ﾌﾗｸﾞ) AS 今年閉店済店舗数
	, COUNT(今年未開店ﾌﾗｸﾞ) AS 今年未開店店舗数
    FROM ( 
        SELECT
          WF_経費.作成日時		
        , WF_経費.AspitId
        , WF_経費.企業CD 
        , WF_経費.店舗CD  
		, WF_経費.店舗名称  
        , WF_経費.地区CD
        , WF_経費.地区名称
        , WF_経費.年月 
        , WF_経費.前年度売上実績
        , WF_経費.前年度経費実績
        , WF_経費.今年度売上予算
        , WF_経費.今年度経費予算
        , WF_経費.今年度利益目標金額
        , WF_経費.承認状況
        , CASE WHEN ISNULL(店舗詳細.ASPITﾃﾞｰﾀ終了日付, '9999/99/99') < CONVERT(VARCHAR, DATEADD(YEAR, -1, (WF_経費.年月 + '/01')) , 111)
                 AND WF_経費.前年度売上実績 IS NULL
                 AND WF_経費.前年度経費実績 IS NULL
               THEN 1 ELSE NULL END AS 前年閉店済ﾌﾗｸﾞ
        , CASE WHEN ISNULL(店舗詳細.ASPITﾃﾞｰﾀ開始日付, '0000/00/00') >= CONVERT(VARCHAR, DATEADD(MONTH, 1, DATEADD(YEAR, -1, (WF_経費.年月 + '/01'))) , 111)
			   THEN 1 ELSE NULL END AS 前年未開店ﾌﾗｸﾞ
		, CASE WHEN ISNULL(店舗詳細.ASPITﾃﾞｰﾀ終了日付, '9999/99/99') < CONVERT(VARCHAR, (WF_経費.年月 + '/01'), 111)
		         AND WF_経費.今年度売上予算 IS NULL
                 AND WF_経費.今年度経費予算 IS NULL 
		       THEN 1 ELSE NULL END AS 今年閉店済ﾌﾗｸﾞ
        , CASE WHEN ISNULL(店舗詳細.ASPITﾃﾞｰﾀ開始日付, '0000/00/00') >= CONVERT(VARCHAR, DATEADD(MONTH, 1, (WF_経費.年月 + '/01')) , 111)
			   THEN 1 ELSE NULL END AS 今年未開店ﾌﾗｸﾞ
        FROM (
            SELECT
              作成日時
            , AspitId
            , 企業CD
            , 店舗CD	
		    , 店舗名称	
            , 地区CD
            , 地区名称
            , 年月
            , 前年度売上実績
            , 前年度経費実績
            , CASE WHEN 承認状況 = 2 THEN 今年度売上予算 ELSE NULL END AS 今年度売上予算
            , CASE WHEN 承認状況 = 2 THEN 今年度経費予算 ELSE NULL END AS 今年度経費予算 
            , 今年度利益目標金額
            , 承認状況
            FROM WF_経費売上予算 WITH(NOLOCK)
            WHERE 作成日時 = :createDateTime
              AND AspitId = :aspitId
              AND 企業CD = :kigyoCode AND 地区CD = :chikuCode AND 店舗CD = :tenpoCode
        ) AS WF_経費 
        LEFT JOIN M_店舗詳細 AS 店舗詳細 WITH (NOLOCK)
          ON WF_経費.企業CD = 店舗詳細.企業CD
          AND WF_経費.店舗CD = 店舗詳細.店舗CD 
    ) AS WK_TBL 
    GROUP BY
      作成日時
    , AspitId
    , 企業CD
        , 店舗CD , 店舗名称 
    , 地区CD
    , 地区名称
    , 年月
  ) AS SRC 
  LEFT JOIN F_地区別年度利益目標 AS 年度目標 WITH(NOLOCK) 
    ON SRC.企業CD = 年度目標.企業CD 
    AND SRC.地区CD = 年度目標.地区CD 
    AND 年度目標.年度 = :selectNendo_00 
  LEFT JOIN ( 
    SELECT
      企業CD
    , 地区CD
    , :selectNendo_01 AS 年度
    , SUM(利益目標金額) AS 入力額 
    FROM F_地区別月度利益目標 WITH(NOLOCK)
    WHERE 年月 BETWEEN :nengetsuFrom AND :nengetsuTo
    GROUP BY
      企業CD
    , 地区CD
  ) AS 月度目標 
    ON SRC.企業CD = 月度目標.企業CD 
    AND SRC.地区CD = 月度目標.地区CD 
    AND 年度目標.年度 = 月度目標.年度
SQL;
        //-- 以下の場合、店舗でのグループ化・店舗取得を削除
        // 2.年度/地区
        // 3.月度/地区
        if ($criteria['kubunMethod'] === '0') {
            $sql = str_replace([', 店舗CD , 店舗名称', ', SRC.店舗CD, SRC.店舗名称'], '', $sql);
        }

        //表示対象：店舗の場合、無条件で取得
        if ($criteria['kubunMethod'] === '1') {
            $sql = str_replace('CASE WHEN 承認状況 = 2 THEN 今年度売上予算 ELSE 0 END AS 今年度売上予算', '今年度売上予算', $sql);
            $sql = str_replace('CASE WHEN 承認状況 = 2 THEN 今年度経費予算 ELSE 0 END AS 今年度経費予算', '今年度経費予算', $sql);
        }

        //パラメータの準備
        $param['createDateTime'] = ['type' => 'str', 'value' => $criteria['createDateTime']];
        $param['aspitId'] = ['type' => 'str', 'value' => $this->getAspitSession()->aspitId()];
        for ($num = 0; $num < mb_substr_count($sql, ':selectNendo_'); $num++) {
            $suffix = str_pad((string)$num, 2, '0', STR_PAD_LEFT);
            $param['selectNendo_' . $suffix] = ['type' => 'str', 'value' => $criteria['nendoSelect']];
        }
        $param['nengetsuFrom'] = ['type' => 'str', 'value' => $criteria['getsudoRange']['from']];
        $param['nengetsuTo'] = ['type' => 'str', 'value' => $criteria['getsudoRange']['to']];
        //（地区CD or 店舗CD）で抽出
        if ($criteria['periodMethod'] === '0') {
            //地区
            if ($this->notEmpty($criteria['selectChikuCode'])) {
                $param['kigyoCode'] = ['type' => 'int', 'value' => substr($criteria['selectChikuCode'], 0, 8)];
                $param['chikuCode'] = ['type' => 'int', 'value' => substr($criteria['selectChikuCode'], 8, 4)];
            } else {
                //地区を選択していないなら削除
                $sql = str_replace('AND 地区CD = :chikuCode', '', $sql);
            }

            if (($criteria['kubunMethod'] === '0')) {
                //地区指定なら削除
                $sql = str_replace('AND 店舗CD = :tenpoCode', '', $sql);
            } else {
                //店舗
                if ($this->notEmpty($criteria['selectTenpoCode'])) {
                    $kigyoCode = substr($criteria['selectTenpoCode'], 0, 8);
                    $tenpoCode = substr($criteria['selectTenpoCode'], 8, 4);
                } else {
                    //指定地区に店舗が無い場合の考慮
                    $kigyoCode = '0';
                    $tenpoCode = '0';
                }
                $param['kigyoCode'] = ['type' => 'int', 'value' => $kigyoCode];
                $param['tenpoCode'] = ['type' => 'int', 'value' => $tenpoCode];
            }
        } else {
            //表示期間：月度 の場合、条件を削除
            $sql = str_replace('AND 企業CD = :kigyoCode AND 地区CD = :chikuCode AND 店舗CD = :tenpoCode', '', $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        foreach ($param as $key => $value) {
            if ($value['type'] === 'int') {
                $stmt->bindIntValue($key, $value['value']);
            } elseif ($value['type'] === 'like') {
                $value['value'] = $this->formatToFuzzySearch($value['value']);
                $stmt->bindStrValue($key, $value['value']);
            } else {
                $stmt->bindStrValue($key, $value['value']);
            }
        }
        //結果取得
        return $stmt;
    }

    /**
     * 明細表示用のデータ作成処理。
     *
     * @param array $criteria   検索条件
     * @param array $resultList 取得結果
     * @return array 変換後の配列
     */
    private function createMeisaiDataList(array $criteria, array $resultList): array
    {
        $array = $resultList;
        if (!$array) {
            //取得結果無しの場合、最低限のキーを準備して返す
            $result = [
                'header-area-period' => 'header-area-nendo',
                'profitGoal_header'  => '',
                'inputGoal_header'   => '',
                'diffGoal_header'    => '',
                'meisaiData'         => []
            ];
            return $result;
        }

        /** 前年度利益実績の集計値 */
        $sumProfitLastY = 0;
        /** 今年度利益目標の集計値 */
        $sumProfitThisY = 0;
        //計算、表示用に変換
        foreach ($array as $index => $data) {
            //月度
            $array[$index]['月度'] = (int)substr($data['年月'], 5, 2) . '月';
            //	前年度利益実績
            $array[$index]['前年度利益実績'] = (string)($data['前年度売上実績'] - $data['前年度経費実績']);
            //	前年度利益率(%)
            $array[$index]['前年度利益率'] = ((int)$data['前年度売上実績'] !== 0) ? (string)($array[$index]['前年度利益実績'] / $data['前年度売上実績'] * 100) : '0';
            //	今年度利益目標
            $array[$index]['今年度利益目標'] = (string)($data['今年度売上予算'] - $data['今年度経費予算']);
            //	今年度利益率(%)
            $array[$index]['今年度利益率'] = ((int)$data['今年度売上予算'] !== 0) ? (string)($array[$index]['今年度利益目標'] / $data['今年度売上予算'] * 100) : '0';
            //	承認状況
            if ($criteria['kubunMethod'] === '0') {
                //地区
                $array[$index]['承認状況'] = (string)$data['承認済'] . '/' . $data['未承認'] . '/' . (int)$data['今年店舗数'];
                $sumProfitLastY += $array[$index]['前年度利益実績'];
                $sumProfitThisY += $array[$index]['今年度利益目標'];
            } else {
                //店舗
                if ($data['承認済'] === '1') {
                    $array[$index]['承認状況'] = '承認済';
                } elseif ($data['未承認'] === '1') {
                    $array[$index]['承認状況'] = '未承認';
                } else {
                    $array[$index]['承認状況'] = '未申請';
                }
            }
        }

        //明細表示用のデータをセット
        if ($criteria['periodMethod'] === '0') {
            //-- 年度
            $array[0]['通達目標との差額'] = (int)$array[0]['利益目標金額'] - (int)$array[0]['入力目標額'];
            $result = [
                'header-area-period'        => 'header-area-nendo',
                'detail-table-period'       => 'detail-table-nendo',
                'description-budget-period' => 'description-budget-nendo',
                'chikuNm_header'            => $array[0]['地区名称'],
                'profitGoal_header'         => $this->formatNumber($array[0]['利益目標金額'], 'money'),
                'inputGoal_header'          => $this->formatNumber($array[0]['入力目標額'], 'money'),
                'diffGoal_header'           => $this->formatNumber((string)$array[0]['通達目標との差額'], 'money'),
                'meisaiData'                => []
            ];
        } else {
            //-- 月度
            $classHeaderArea = ($criteria['kubunMethod'] === '0') ? 'header-area-getsudo-chiku' : 'header-area-getsudo-tenpo';
            $result = [
                'header-area-period'        => $classHeaderArea,
                'detail-table-period'       => 'detail-table-getsudo',
                'description-budget-period' => 'description-budget-getsudo',
                'profitLastY_header'        => $this->formatNumber((string)$sumProfitLastY, 'money'),
                'profitThisY_header'        => $this->formatNumber((string)$sumProfitThisY, 'money'),
                'meisaiData'                => []
            ];
        }
        foreach ($array as $data) {
            $tenpoCd = '0';
            $tenpoNm = '';
            //店舗検索時店舗CD店舗名称もセット
            if ($criteria['kubunMethod'] === '1') {
                $tenpoCd = $data['店舗CD'];
                $tenpoNm = $data['店舗名称'];
            }
            //承認済なら文字色クラス指定（青）
            if ($data['承認状況'] === '承認済') {
                $classShoninStates = 'shonin-finished';
            } else {
                $classShoninStates = '';
            }
            $result['meisaiData'][] = [
                'createDateTime'   => $data['作成日時'],
                'aspitId'          => $data['AspitId'],
                'kigyoCd'          => $data['企業CD'],
                'chikuCd'          => $data['地区CD'],
                'chikuNm'          => $data['地区名称'],
                'tenpoCd'          => $tenpoCd,
                'tenpoNm'          => $tenpoNm,
                'nengetsu'         => $data['年月'],
                'getsudo'          => $data['月度'],
                'uriage_lastY'     => $this->formatNumber($data['前年度売上実績'], 'money'),
                'keihi_lastY'      => $this->formatNumber($data['前年度経費実績'], 'money'),
                'profit_lastY'     => $this->formatNumber($data['前年度利益実績'], 'money'),
                'profitRate_lastY' => $this->formatNumber($data['前年度利益率'], 'ratio'),
                'openTenpo_lastY'  => $data['前年店舗数'],
                'uriage_thisY'     => $this->formatNumber($data['今年度売上予算'], 'money'),
                'keihi_thisY'      => $this->formatNumber($data['今年度経費予算'], 'money'),
                'profit_thisY'     => $this->formatNumber($data['今年度利益目標'], 'money'),
                'profitRate_thisY' => $this->formatNumber($data['今年度利益率'], 'ratio'),
                'shoninStates'     => $data['承認状況'],
                'shonin-states'    => $classShoninStates,
            ];
        }
        return $result;
    }

    /**
     * 年度目標入力画面 明細取得処理。
     *
     * @param array $criteria 検索条件
     *
     * @return array
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectMeisaiForNendoGoal(array $criteria): array
    {
        //SQL構築
        $sql =
            <<<SQL
SELECT
   WK_TBL.企業CD 
 , WK_TBL.地区CD 
 , WK_TBL.地区名称
 , 前年度売上実績
 , 前年度経費実績 
 , ISNULL(年度目標.利益目標金額, 0) AS 利益目標金額
FROM (  
  SELECT
     :selectNendo AS 年度
   , SRC.企業CD
   , SRC.地区CD
   , SRC.地区名称
   , SUM(ISNULL(純売上, 0)) AS 前年度売上実績
   , SUM(ISNULL(実績金額, 0) + ISNULL(店舗伝票合計金額, 0) + ISNULL(店舗伝票内税消費税金額, 0)) AS 前年度経費実績 
  FROM ( 
    SELECT
       地区.企業CD
     , 地区.地区CD
     , 地区.地区名称
     , 店舗.店舗CD
     , 店舗.店舗名称 
    FROM M_地区 AS 地区 WITH(NOLOCK)
    INNER JOIN M_店舗 AS 店舗 
      ON 地区.企業CD = 店舗.企業CD 
      AND 地区.地区CD = 店舗.地区CD 
  ) AS SRC 
  LEFT JOIN ( 
    SELECT
       企業CD
     , 店舗CD
     , SUM(純売上) AS 純売上 
    FROM A_月別売上F WITH(NOLOCK)
    WHERE 企業CD = :kigyoCode_00
      AND 売上年月 BETWEEN :nengetsuFrom AND :nengetsuTo
    GROUP BY
       企業CD
     , 店舗CD
  ) AS 売上実績 
    ON SRC.企業CD = 売上実績.企業CD 
    AND SRC.店舗CD = 売上実績.店舗CD 
  LEFT JOIN ( 
    SELECT
       経費実績.企業CD
     , 経費実績.店舗CD
     , SUM(実績金額) AS 実績金額 
    FROM M_科目 AS 科目_経費 WITH(NOLOCK)
    LEFT JOIN F_経費実績F AS 経費実績 WITH(NOLOCK)
      ON 経費実績.企業CD = 科目_経費.企業CD 
      AND 経費実績.科目CD = 科目_経費.科目CD 
      AND 年月日 BETWEEN :nengappiFrom_lastY_00 AND :nengappiTo_lastY_00 
    WHERE 経費実績.企業CD = :kigyoCode_01 
      AND 科目_経費.集計区分 = 0 
      AND 科目_経費.経費区分 <> 2 
    GROUP BY
       経費実績.企業CD
     , 経費実績.店舗CD
  ) AS WK_経費 
    ON SRC.企業CD = WK_経費.企業CD 
    AND SRC.店舗CD = WK_経費.店舗CD 
  LEFT JOIN ( 
    SELECT
      仕入伝票.企業CD
      , 仕入伝票.店舗CD
      , SUM(CASE WHEN 仕入伝票.伝票区分 = 1 
                 THEN 0 - 店舗伝票合計金額 
                 ELSE 店舗伝票合計金額
            END) AS 店舗伝票合計金額
      , SUM(CASE WHEN 仕入伝票.伝票区分 = 1 
                 THEN 0 - 店舗伝票内税消費税金額 
                 ELSE 店舗伝票内税消費税金額 
            END) AS 店舗伝票内税消費税金額 
    FROM M_科目 AS 科目_伝票 WITH(NOLOCK)
    LEFT JOIN S_仕入伝票HF AS 仕入伝票 WITH(NOLOCK)
      ON 仕入伝票.企業CD = 科目_伝票.企業CD 
      AND 仕入伝票.科目CD = 科目_伝票.科目CD 
      AND 仕入伝票.精算仕入日 BETWEEN :nengappiFrom_lastY_01 AND :nengappiTo_lastY_01 
    LEFT JOIN S_仕入伝票ｻﾌﾞHF AS 仕入伝票ｻﾌﾞ WITH(NOLOCK)
      ON 仕入伝票ｻﾌﾞ.企業CD = 仕入伝票.企業CD 
      AND 仕入伝票ｻﾌﾞ.企業伝票番号 = 仕入伝票.企業伝票番号 
    WHERE 仕入伝票.企業CD = :kigyoCode_02
      AND 科目_伝票.経費区分 = 0 
    GROUP BY
       仕入伝票.企業CD
     , 仕入伝票.店舗CD
  ) AS WK_仕入 
    ON SRC.企業CD = WK_仕入.企業CD 
    AND SRC.店舗CD = WK_仕入.店舗CD 
GROUP BY
   SRC.企業CD
 , SRC.地区CD
 , SRC.地区名称
) AS WK_TBL 
LEFT JOIN F_地区別年度利益目標 AS 年度目標 WITH(NOLOCK) 
  ON WK_TBL.企業CD = 年度目標.企業CD 
  AND WK_TBL.地区CD = 年度目標.地区CD 
  AND WK_TBL.年度 = 年度目標.年度 
ORDER BY 
  企業CD
, 地区CD
SQL;
        //対象店舗の取得
        $replaceSql = "
             SELECT
               抽出店舗.企業CD
             , 抽出店舗.店舗CD
             , 抽出店舗.店舗名称
             , 地区用.地区CD 
            FROM( "
            . $this->getSelectedTenpoSubQuery_kigyo($criteria['fcMode'], $criteria['tenpoKubun'], '', '')
            . "
            ) AS 抽出店舗 
            INNER JOIN (SELECT 企業CD, 店舗CD, 地区CD FROM M_店舗) AS 地区用 
              ON 抽出店舗.企業CD = 地区用.企業CD 
              AND 抽出店舗.店舗CD = 地区用.店舗CD
            ";
        $sql = str_replace('M_店舗', '(' . $replaceSql . ')', $sql);

        //パラメータの準備
        for ($num = 0; $num < mb_substr_count($sql, ':kigyoCode_'); $num++) {
            $suffix = str_pad((string)$num, 2, '0', STR_PAD_LEFT);
            $param['kigyoCode_' . $suffix] = ['type' => 'int', 'value' => $this->getAspitSession()->workComCode()];
        }
        for ($num = 0; $num < mb_substr_count($sql, ':nengappiFrom_lastY_'); $num++) {
            $suffix = str_pad((string)$num, 2, '0', STR_PAD_LEFT);
            $param['nengappiFrom_lastY_' . $suffix] = ['type' => 'str', 'value' => $criteria['nengappiRange_lastY']['from']];
        }
        for ($num = 0; $num < mb_substr_count($sql, ':nengappiTo_lastY_'); $num++) {
            $suffix = str_pad((string)$num, 2, '0', STR_PAD_LEFT);
            $param['nengappiTo_lastY_' . $suffix] = ['type' => 'str', 'value' => $criteria['nengappiRange_lastY']['to']];
        }
        $param['selectNendo'] = ['type' => 'str', 'value' => $criteria['selectNendo']];
        $param['nengetsuFrom'] = ['type' => 'str', 'value' => $criteria['getsudoRange_lastY']['from']];
        $param['nengetsuTo'] = ['type' => 'str', 'value' => $criteria['getsudoRange_lastY']['to']];

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        foreach ($param as $key => $value) {
            if ($value['type'] === 'int') {
                $stmt->bindIntValue($key, $value['value']);
            } elseif ($value['type'] === 'like') {
                $value['value'] = $this->formatToFuzzySearch($value['value']);
                $stmt->bindStrValue($key, $value['value']);
            } else {
                $stmt->bindStrValue($key, $value['value']);
            }
        }
        $this->bindSelectedTenpoValue($stmt, $criteria['fcMode'], $criteria['tenpoKubun'], '', '');

        return $this->createMeisaiDataForNendoGoal($stmt->selectArrayData());
    }

    /**
     * 年度目標入力画面 明細表示用のデータ作成処理。
     *
     * @param array $resultList 取得結果
     * @return array
     */
    private function createMeisaiDataForNendoGoal(array $resultList): array
    {
        $array = $resultList;
        $sumProfitLastY = 0;
        $sumProfitGoal = 0;
        //計算、表示用に変換
        foreach ($array as $index => $data) {
            //	前年度利益実績
            $array[$index]['前年度利益実績'] = (string)($data['前年度売上実績'] - $data['前年度経費実績']);
            $sumProfitLastY += $array[$index]['前年度利益実績'];
            $sumProfitGoal += $array[$index]['利益目標金額'];
        }

        //データをセット
        $result = [
            'profitLastY_header' => $this->formatNumber((string)$sumProfitLastY, 'money'),
            'profitGoal_header'  => $this->formatNumber((string)$sumProfitGoal, 'money'),
            'meisaiData'         => []
        ];

        foreach ($array as $data) {
            $result['meisaiData'][] = [
                'kigyoCd'       => $data['企業CD'],
                'chikuCd'       => $data['地区CD'],
                'chikuNm'       => $data['地区名称'],
                'uriage_lastY'  => $this->formatNumber($data['前年度売上実績'], 'money'),
                'keihi_lastY'   => $this->formatNumber($data['前年度経費実績'], 'money'),
                'profit_lastY'  => $this->formatNumber($data['前年度利益実績'], 'money'),
                'profitGoal'    => $this->formatNumber($data['利益目標金額'], 'money'),
                'hidProfitGoal' => $data['利益目標金額'],
            ];
        }
        return $result;
    }

    /**
     * 数値を指定のフォーマット形式で変換する。
     *
     * @param string $value 入力値
     * @param string $type  フォーマット形式
     *
     * @return string 変換後の値
     */
    private function formatNumber(string $value, string $type): string
    {
        if (is_numeric($value)) {
            $val = (float)$value;
            if ($type === 'money') {
                return number_format($val, 0, '.', ',');
            } elseif ($type === 'ratio') {
                return number_format(round($val, 2), 2, '.', ',');
            }
        }
        return $value;
    }
    //endregion

    //region INSERT系のメソッド
    /**
     * [WF_経費売上予算]の登録処理。
     *
     * @param array $criteria        検索条件
     *                               ・periodMethod          => '対象期間' (0:年度、1:月度),
     *                               ・kubunMethod           => '表示対象' (0:地区、1:店舗),
     *                               ・nengappiRange[]       => '決算月・決算日を考慮した年月日'
     *                               　├ from               => '開始年月日'
     *                               　└ to                 => '終了年月日'
     *                               ・nengappiRange_lastY[] => 'nengappiRangeの前年度'
     *                               　├ from               => '開始年月日'
     *                               　└ to                 => '終了年月日'
     * @return int 更新系SQL実行によって作用した行数
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function insertWKKeihiUriageBudget(array $criteria): int
    {
        $param = [];
        //SQL構築
        $sql = <<<SQL
INSERT INTO WF_経費売上予算
SELECT
   :createDateTime AS 作成日時
 , :aspitId as AspitId
 , SRC.企業CD
 , SRC.年月
 , SRC.地区CD
 , SRC.地区名称
 , SRC.店舗CD
 , SRC.店舗名称
 , 売上実績.純売上 AS 前年度売上実績
 , (CASE WHEN WK_経費.実績金額 IS NULL AND WK_仕入.店舗伝票合計金額 IS NULL AND WK_仕入.店舗伝票内税消費税金額 IS NULL
         THEN NULL 
         ELSE ISNULL(WK_経費.実績金額, 0) + ISNULL(WK_仕入.店舗伝票合計金額, 0) - ISNULL(WK_仕入.店舗伝票内税消費税金額, 0) 
    END) AS 前年度経費実績
 , 売上予算.予算金額 AS 今年度売上予算
 , 経費予算.予算金額 AS 今年度経費予算
 , (CASE WHEN 売上予算.予算金額 IS NULL AND 経費予算.予算金額 IS NULL 
         THEN NULL
         ELSE ISNULL(売上予算.予算金額, 0) - ISNULL(経費予算.予算金額, 0) 
    END) AS 今年度利益目標金額
 , :displayKubun 
 , ISNULL(売上予算.ステータス, 0) AS ステータス
 , CASE WHEN ISNULL(店舗詳細.ASPITﾃﾞｰﾀ終了日付, '9999/99/99') < CONVERT(VARCHAR, (SRC.年月 + '/01'), 111)
             AND 売上予算.予算金額 IS NULL 
             AND 経費予算.予算金額 IS NULL 
        THEN 1 
        WHEN ISNULL(店舗詳細.ASPITﾃﾞｰﾀ開始日付, '0000/00/00') >= CONVERT(VARCHAR, DATEADD(MONTH, 1, (SRC.年月 + '/01')) , 111)
        THEN 2
        ELSE 0 
   END AS 閉店店舗ﾌﾗｸﾞ
FROM ( 
    SELECT DISTINCT
       地区.企業CD
     , 地区.地区CD
     , 地区.地区名称
     , 店舗.店舗CD
     , 店舗.店舗名称
     , SUBSTRING(CONVERT(VARCHAR, 年月日, 111), 1, 7) AS 年月 
    FROM M_地区 AS 地区 WITH(NOLOCK)
    INNER JOIN M_店舗 AS 店舗
      ON 地区.企業CD = 店舗.企業CD 
      AND 地区.地区CD = 店舗.地区CD 
    LEFT JOIN Z_年月日 AS 年月日 WITH(NOLOCK)
      ON 年月日.年月日 BETWEEN :nengappiFrom AND :nengappiTo
  ) AS SRC
  LEFT JOIN M_店舗詳細 AS 店舗詳細 WITH (NOLOCK)
    ON SRC.企業CD = 店舗詳細.企業CD
    AND SRC.店舗CD = 店舗詳細.店舗CD 
  LEFT JOIN ( 
    SELECT
       企業CD
     , 店舗CD
     , 純売上
     , SUBSTRING(CONVERT(VARCHAR, DATEADD(YEAR, 1, (売上年月 + '/01')), 111), 1, 7) AS 売上年月 
    FROM A_月別売上F WITH(NOLOCK)
    WHERE 企業CD = :kigyoCode_00 
      AND 売上年月 BETWEEN :nengetsuFrom_lastY AND :nengetsuTo_lastY
  ) AS 売上実績 
    ON SRC.企業CD = 売上実績.企業CD 
    AND SRC.店舗CD = 売上実績.店舗CD 
    AND SRC.年月 = 売上実績.売上年月 
  LEFT JOIN F_店舗別月度売上予算申請 AS 売上予算 WITH(NOLOCK)
    ON SRC.企業CD = 売上予算.企業CD 
    AND SRC.店舗CD = 売上予算.店舗CD 
    AND SRC.年月 = 売上予算.売上年月 
  LEFT JOIN (
    SELECT 
       企業CD
     , 店舗CD
     , 年月
     , SUM(予算金額) AS 予算金額
    FROM F_店舗別月度経費予算申請 AS 経費予算 WITH(NOLOCK)
    GROUP BY 
       企業CD
     , 店舗CD
     , 年月
  ) AS 経費予算
    ON SRC.企業CD = 経費予算.企業CD 
    AND SRC.店舗CD = 経費予算.店舗CD 
    AND SRC.年月 = 経費予算.年月 
  LEFT JOIN ( 
    SELECT
       経費実績.企業CD
     , 経費実績.店舗CD
     , SUBSTRING(CONVERT(VARCHAR, DATEADD(YEAR, + 1, (年月日)), 111), 1, 7) AS 年月
     , SUM(実績金額) AS 実績金額 
    FROM M_科目 AS 科目_経費 WITH(NOLOCK)
    LEFT JOIN F_経費実績F AS 経費実績 WITH(NOLOCK)
      ON 経費実績.企業CD = 科目_経費.企業CD 
      AND 経費実績.科目CD = 科目_経費.科目CD 
      AND 年月日 BETWEEN :nengappiFrom_lastY_00 AND :nengappiTo_lastY_00
    WHERE 経費実績.企業CD = :kigyoCode_01
      AND 科目_経費.集計区分 = 0 
      AND 科目_経費.経費区分 <> 2 
    GROUP BY
       経費実績.企業CD
     , 経費実績.店舗CD
     , SUBSTRING(CONVERT(VARCHAR, DATEADD(YEAR, + 1, (年月日)), 111), 1, 7)
  ) AS WK_経費 
    ON SRC.企業CD = WK_経費.企業CD 
    AND SRC.店舗CD = WK_経費.店舗CD 
    AND SRC.年月 = WK_経費.年月 
  LEFT JOIN ( 
    SELECT
       仕入伝票.企業CD
     , 仕入伝票.店舗CD
	 , SUBSTRING(CONVERT(VARCHAR, DATEADD(YEAR, + 1, (仕入伝票.精算仕入日)), 111), 1, 7) AS 年月
     , SUM(CASE WHEN 仕入伝票.伝票区分 = 1 
	            THEN 0 - 店舗伝票合計金額
	            ELSE 店舗伝票合計金額 
	       END) AS 店舗伝票合計金額
     , SUM(CASE WHEN 仕入伝票.伝票区分 = 1
	  			THEN 0 - 店舗伝票内税消費税金額
		        ELSE 店舗伝票内税消費税金額 
		   END) AS 店舗伝票内税消費税金額 
    FROM M_科目 AS 科目_伝票 WITH(NOLOCK)
    LEFT JOIN S_仕入伝票HF AS 仕入伝票 WITH(NOLOCK)
      ON 仕入伝票.企業CD = 科目_伝票.企業CD 
      AND 仕入伝票.科目CD = 科目_伝票.科目CD 
      AND 仕入伝票.精算仕入日 BETWEEN :nengappiFrom_lastY_01 AND :nengappiTo_lastY_01
    LEFT JOIN S_仕入伝票ｻﾌﾞHF AS 仕入伝票ｻﾌﾞ WITH(NOLOCK)
      ON 仕入伝票ｻﾌﾞ.企業CD = 仕入伝票.企業CD 
      AND 仕入伝票ｻﾌﾞ.企業伝票番号 = 仕入伝票.企業伝票番号 
    WHERE 仕入伝票.企業CD = :kigyoCode_02
      AND 科目_伝票.経費区分 = 0 
    GROUP BY
       仕入伝票.企業CD
     , 仕入伝票.店舗CD
	 , SUBSTRING(CONVERT(VARCHAR, DATEADD(YEAR, + 1, (仕入伝票.精算仕入日)), 111), 1, 7)
  ) AS WK_仕入 
    ON SRC.企業CD = WK_仕入.企業CD 
    AND SRC.店舗CD = WK_仕入.店舗CD 
    AND SRC.年月 = WK_仕入.年月
WHERE SRC.地区CD IN (:chikuCode) AND SRC.店舗CD IN (:tenpoCode) 
ORDER BY 
   SRC.企業CD 
 , SRC.地区CD 
 , SRC.店舗CD 
 , SRC.年月 
SQL;
        //対象店舗の取得
        $replaceSql = /** @lang text */
            " SELECT
                企業CD 
              , 店舗CD
              , 店舗名称
              , 地区CD 
              FROM M_店舗 AS SUB_店舗 WITH(NOLOCK)
              WHERE EXISTS (
              SELECT
                抽出店舗.企業CD
              , 抽出店舗.店舗CD
              , 抽出店舗.店舗名称
              , 地区用.地区CD 
              FROM( "
            . $this->getSelectedTenpoSubQuery_kigyo($criteria['fcMode'], $criteria['tenpoKubun'], '', '')
            . "
              ) AS 抽出店舗 
              INNER JOIN (SELECT 企業CD, 店舗CD, 地区CD FROM M_店舗) AS 地区用 
                ON 抽出店舗.企業CD = 地区用.企業CD 
                AND 抽出店舗.店舗CD = 地区用.店舗CD
              WHERE 抽出店舗.企業CD = SUB_店舗.企業CD
                AND 地区用.地区CD = SUB_店舗.地区CD
              )
            ";
        $sql = str_replace('M_店舗 AS 店舗', '(' . $replaceSql . ') AS 店舗', $sql);

        //パラメータの準備
        $param['createDateTime'] = ['type' => 'str', 'value' => $criteria['createDateTime']];
        $param['aspitId'] = ['type' => 'str', 'value' => $this->getAspitSession()->aspitId()];
        $param['displayKubun'] = ['type' => 'int', 'value' => (int)$criteria['kubunMethod']];
        for ($num = 0; $num < mb_substr_count($sql, ':kigyoCode_'); $num++) {
            $suffix = str_pad((string)$num, 2, '0', STR_PAD_LEFT);
            $param['kigyoCode_' . $suffix] = ['type' => 'int', 'value' => $this->getAspitSession()->workComCode()];
        }
        for ($num = 0; $num < mb_substr_count($sql, ':nengappiFrom_lastY_'); $num++) {
            $suffix = str_pad((string)$num, 2, '0', STR_PAD_LEFT);
            $param['nengappiFrom_lastY_' . $suffix] =
                ['type' => 'str', 'value' => $criteria['nengappiRange_lastY']['from']];
        }
        for ($num = 0; $num < mb_substr_count($sql, ':nengappiTo_lastY_'); $num++) {
            $suffix = str_pad((string)$num, 2, '0', STR_PAD_LEFT);
            $param['nengappiTo_lastY_' . $suffix] =
                ['type' => 'str', 'value' => $criteria['nengappiRange_lastY']['to']];
        }
        $param['nengappiFrom'] = ['type' => 'str', 'value' => $criteria['getsudoRange']['from'] . '/00'];
        $param['nengappiTo'] = ['type' => 'str', 'value' => $criteria['getsudoRange']['to'] . '/99'];
        $param['nengetsuFrom_lastY'] = ['type' => 'str', 'value' => $criteria['getsudoRange_lastY']['from']];
        $param['nengetsuTo_lastY'] = ['type' => 'str', 'value' => $criteria['getsudoRange_lastY']['to']];

        //GROUP BY の置き換え：[F_経費実績F].[年月日]
        $string = " CASE ";
        foreach ($criteria['nengappiList'] as $getsudo => $date) {
            $string .= " WHEN 経費実績.年月日 BETWEEN '" . $date['from'] . "' AND '" . $date['to'] . "' THEN '" . $getsudo . "'";
        }
        $string .= " ELSE '9999/99' END ";
        $sql = str_replace('SUBSTRING(CONVERT(VARCHAR, DATEADD(YEAR, + 1, (年月日)), 111), 1, 7)', $string, $sql);

        //GROUP BY の置き換え：[S_仕入伝票HF].[精算仕入日]
        $string = " CASE ";
        foreach ($criteria['nengappiList'] as $getsudo => $date) {
            $string .= " WHEN 仕入伝票.精算仕入日 BETWEEN '" . $date['from'] . "' AND '" . $date['to'] . "' THEN '" . $getsudo . "'";
        }
        $string .= " ELSE '9999/99' END ";
        $sql = str_replace('SUBSTRING(CONVERT(VARCHAR, DATEADD(YEAR, + 1, (仕入伝票.精算仕入日)), 111), 1, 7)', $string, $sql);

        //抽出条件の決定
        if ($criteria['kubunMethod'] === '0'
            && $criteria['chikuPKey'] && in_array(0, $criteria['chikuPKey'])
            || $criteria['kubunMethod'] === '1'
            && $criteria['chikuPKey'] && in_array(0, $criteria['chikuPKey'])
            && $criteria['tenpoPKey'] && in_array(0, $criteria['tenpoPKey'])) {
            //表示対象：地区  -> 全ての地区             選択時 WHERE句の削除
            //表示対象：店舗　-> 全ての地区・全ての店舗 選択時 WHERE句の削除
            $sql = str_replace('WHERE SRC.地区CD IN (:chikuCode) AND SRC.店舗CD IN (:tenpoCode)', '', $sql);
        } else {
            if ($criteria['chikuPKey'] && !in_array(0, $criteria['chikuPKey'])) {
                //全ての地区を選択していない場合
                //SQLのINの置き換え
                $sqlValueList = [];
                foreach ($criteria['chikuPKey'] as $index => $data) {
                    $suffix = str_pad((string)$index, 2, '0', STR_PAD_LEFT);
                    $sqlValueList[] = ':chikuCode_' . $suffix;
                    $param['chikuCode_' . $suffix] = ['type' => 'int', 'value' => substr((string)$data, 8, 4)];
                }
                $sql = str_replace(':chikuCode', implode(',', $sqlValueList), $sql);
            } else {
                //WHERE句の削除
                $sql = str_replace('SRC.地区CD IN (:chikuCode) AND', '', $sql);
            }
            if ($criteria['kubunMethod'] === '1' && $criteria['tenpoPKey'] && !in_array(0, $criteria['tenpoPKey'])) {
                //全ての店舗を選択していない場合
                //SQLのINの置き換え
                $sqlValueList = [];
                foreach ($criteria['tenpoPKey'] as $index => $data) {
                    $suffix = str_pad((string)$index, 2, '0', STR_PAD_LEFT);
                    $sqlValueList[] = ':tenpoCode_' . $suffix;
                    $param['tenpoCode_' . $suffix] = ['type' => 'int', 'value' => substr((string)$data, 8, 4)];
                }
                $sql = str_replace(':tenpoCode', implode(',', $sqlValueList), $sql);
            } else {
                //WHERE句の削除
                $sql = str_replace('AND SRC.店舗CD IN (:tenpoCode)', '', $sql);
            }
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        foreach ($param as $key => $value) {
            if ($value['type'] === 'int') {
                $stmt->bindIntValue($key, $value['value']);
            } elseif ($value['type'] === 'like') {
                $value['value'] = $this->formatToFuzzySearch($value['value']);
                $stmt->bindStrValue($key, $value['value']);
            } else {
                $stmt->bindStrValue($key, $value['value']);
            }
        }
        $this->bindSelectedTenpoValue($stmt, $criteria['fcMode'], $criteria['tenpoKubun'], '', '');
        //登録処理実行
        return $stmt->executeSql();
    }
    //endregion

    //region UPDATE系のメソッド
    /**
     * 利益目標金額のマージ処理。
     *
     * @param array $requestData リクエストデータ
     * @return int 更新系SQL実行によって作用した行数
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function mergeFChikuNendoProfitGoal($requestData): int
    {
        $dataList = [];
        for ($num = 0; $num < (int)$requestData['detailCount']; $num++) {
            //更新用に整形
            $dataList[$num]['kigyoCd'] = $requestData['kigyoCd_' . $num];
            $dataList[$num]['chikuCd'] = $requestData['chikuCd_' . $num];
            $dataList[$num]['profitGoal'] = $requestData['hidProfitGoal_' . $num];
        }
        //SQL構築
        $sql = <<<SQL
MERGE INTO F_地区別年度利益目標 AS MAIN USING 
(SELECT
    :kigyoCode AS 企業CD 
  , :chikuCode AS 地区CD 
  , :selectNendo AS 年度
  , :profitGoal AS 利益目標金額 
  , :userId AS ユーザID
  , Replace(CONVERT(VARCHAR,GetDate(),120),'-','/') AS 更新日時
) AS WORK
ON WORK.企業CD = MAIN.企業CD
AND WORK.地区CD = MAIN.地区CD
AND WORK.年度 = MAIN.年度
WHEN MATCHED THEN 
UPDATE SET 
  利益目標金額 = WORK.利益目標金額
WHEN NOT MATCHED AND WORK.利益目標金額 <> 0 THEN 
INSERT  
(企業CD
,地区CD
,年度
,利益目標金額
,ユーザID
,更新日時
) VALUES 
(WORK.企業CD
,WORK.地区CD
,WORK.年度
,WORK.利益目標金額
,WORK.ユーザID
,WORK.更新日時
);
SQL;
        $count = 0;
        foreach ($dataList as $data) {
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $data['kigyoCd']);
            $stmt->bindIntValue('chikuCode', $data['chikuCd']);
            $stmt->bindIntValue('selectNendo', $requestData['selectNendo']);
            $stmt->bindIntValue('profitGoal', $data['profitGoal']);
            $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
            //更新処理
            $count += $stmt->executeSql();
        }
        return $count;
    }
    //endregion

    //region DELETE系のメソッド
    /**
     * [WF_経費売上予算]の削除処理。
     *
     * @param string $createDateTime 作成日時
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function deleteWKKeihiUriageBudget(string $createDateTime)
    {
        //SQL構築（※DELETE文はなぜかdbo.から始めないと警告になる）
        $sql = <<<SQL
DELETE FROM dbo.[WF_経費売上予算]
WHERE dbo.[WF_経費売上予算].[作成日時] = :createDateTime 
AND dbo.[WF_経費売上予算].[AspitId] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //削除処理
        $stmt->executeSql();
    }
    //endregion
}

