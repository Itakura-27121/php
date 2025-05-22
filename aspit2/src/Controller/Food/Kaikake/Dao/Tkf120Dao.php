<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Kaikake\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\FcMode;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use App\Controller\Food\Api\Dao\SelectboxKigyoDao;
use App\Controller\Food\Api\Dao\SelectboxShiiresakiDao;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;
use PDO;


/**
 * 「買掛照合」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 24.10.10 V2A9-1056 売掛照合と買掛照合のPHP化対応（s-1333） 新規作成 by 森口・高柳
 * @version  Rev 25.4.28 V2A9-1224 help-13737 売掛照合で違算消込ができない by 高柳
 * @version  Rev 25.5.15 V2A9-1235 売掛照合と買掛照合で差がある（help-13799） by 高柳
 */
class Tkf120Dao extends BaseAspitFoodDao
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
     * FCジー企業リストの存在チェック処理。
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistFcSeeKigyoList(array $criteria): bool
    {
        $dao = new SelectboxKigyoDao($this->info);
        return $dao->selectExistList($criteria);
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

    /**
     * 仕入先リストの存在チェック処理。
     *
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistShiiresakiList(array $criteria): bool
    {
        $dao = new SelectboxShiiresakiDao($this->info);
        return $dao->selectExistList($criteria);
    }

    /**
     * 設定リストの取得処理。
     *
     * @return array 設定リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSettingList(string $fcmode): array
    {
        //初期化
        $settingList = [];

        //金額表示区分の使用可否の取得
        $settingList['existUseTenpoTanka'] = $this->selectExistUseTenpoTanka($fcmode);

        return $settingList;
    }

    /**
     * 金額表示区分の使用可否を取得
     *
     * @param string $fcmode FCMode
     * @return bool
     * @throws AspitDatabaseException
     */
    private function selectExistUseTenpoTanka(string $fcmode): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT * FROM M_店舗 WITH(NOLOCK)
 WHERE [企業CD] = :workKigyoCode
   AND [FC区分] = 1
SQL;
        //FCｻﾞｰの場合
        if ($fcmode === FcMode::FC_SER) {
            $sql = str_replace('[企業CD]', '[FCｻﾞｰ企業CD]', $sql);
        }
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workKigyoCode', $this->getAspitSession()->workComCode());

        return $stmt->selectExistData();
    }

    /**
     * 企業ごとの買掛締データ,締日,月度ﾌﾗｸﾞを取得
     *
     * @param string $kigyoCode      企業CD
     * @param string $shiiresakiCode 仕入先CD
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコードなし時
     */
    public function selectKigyoShimeDay(string $kigyoCode, string $shiiresakiCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
[MAX買掛].[締年月日]
,[M_企業仕入先].[締日] AS 企業仕入先締日
,[M_企業].[締日] AS 企業締日
,[M_企業].[月度ﾌﾗｸﾞ]
 FROM [M_企業] WITH(NOLOCK)
 LEFT JOIN [M_企業仕入先]
  ON [M_企業仕入先].[企業CD]=[M_企業].[企業CD]
 LEFT JOIN (
     SELECT
         [企業CD]
         ,[仕入先CD]
         ,MAX([買掛締年月日]) AS 締年月日
     FROM
         [S_買掛締F] WITH (NOLOCK)
     GROUP BY
         [企業CD]
          ,[仕入先CD]
            ) MAX買掛
  ON [MAX買掛].[企業CD]=[M_企業仕入先].[企業CD]
 AND [MAX買掛].[仕入先CD]=[M_企業仕入先].[仕入先CD]
WHERE [M_企業].[企業CD]=:kigyoCode

SQL;
        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('kigyoCode', $kigyoCode);
        if ($shiiresakiCode <> '0') {
            $sql .= <<<SQL_PARTS
AND [M_企業仕入先].[仕入先CD] = :shiiresakiCode
SQL_PARTS;
            $parameterInfoList->addStrValue('shiiresakiCode', $shiiresakiCode);
        } else {
            $sql = str_replace('[MAX買掛].[締年月日]', 'NULL AS 締年月日', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        return $stmt->selectFirstRow();
    }
    //endregion


    //region ワークテーブルの操作関連
    /**
     * ワークテーブル登録処理。
     *
     *  1回目のINSERTで、検索範囲内に仕入伝票がある場合の伝票を取得(対応する伝票は検索範囲外からも取得)
     *  2回目のINSERTで、検索範囲内に売上伝票だけがある場合の伝票を取得(対応する伝票は検索範囲外からも取得)
     *  ※1 FULL JOINを使って1回のクエリでINSERTしようとするとタイムアウトになる
     *  ※2 仕入伝票だけでINSERT、売上伝票だけでMERGEとすると、検索範囲外の対応伝票を拾えない
     *
     * @param string $createDateTime [WK_買掛照合].[作成日時]
     * @param string $fcmode         fcmode
     * @param string $tenpoKubun     店舗区分
     * @param string $baseDate       閉店基点日
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkTable(string $createDateTime, string $fcmode, string $tenpoKubun, string $baseDate, array $criteria): int
    {
        //事前削除
        $this->deleteWorkTable($createDateTime);
        //INSERT1実行
        $this->insertWorkByCriteriaFirst($createDateTime, $fcmode, $tenpoKubun, $baseDate, $criteria);
        //INSERT2実行
        $this->insertWorkByCriteriaSecond($createDateTime, $fcmode, $tenpoKubun, $baseDate, $criteria);
        //行番号の更新
        return $this->updateWorkRowNumber($createDateTime);
    }

    /**
     * ワークテーブル事前削除
     *
     * @param string $createDateTime [WK_買掛照合].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkTable(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [WK_買掛照合]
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
     * 検索条件指定によるワークテーブル登録処理
     *
     * @param string $createDateTime [WK_買掛照合].[作成日時]
     * @param string $fcmode         fcmode
     * @param string $tenpoKubun     店舗区分
     * @param string $baseDate       閉店基点日
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkByCriteriaFirst(string $createDateTime, string $fcmode, string $tenpoKubun, string $baseDate, array $criteria)
    {
        // 金額表示の判断
        if ($criteria['kingakuDisplayKubun']) {
            $denpyoKingaku = '[店舗伝票合計金額]';
            $denpyoUchizeiTax = '[店舗伝票内税消費税金額]';
            $denpyoSotozeiTax = '[店舗伝票外税消費税金額]';
        } else {
            $denpyoKingaku = '[伝票合計金額]';
            $denpyoUchizeiTax = '[伝票内税消費税金額]';
            $denpyoSotozeiTax = '[伝票外税消費税金額]';
        }
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WK_買掛照合]
([作成日時]
,[AspitID]
,[売上日]
,[精算仕入日]
,[仕入日]
,[発注日]
,[企業CD]
,[企業略称]
,[店舗CD]
,[企業伝票番号]
,[伝票合計金額_売上伝票]
,[伝票合計金額_仕入伝票]
,[伝票区分]
,[買掛月度違いﾌﾗｸﾞ]
,[仕入先CD]
,[仕入先略称]
,[出荷税抜金額]
,[出荷消費税]
,[買掛税抜金額]
,[買掛消費税]
,[差異税抜金額]
,[差異消費税]
,[仕入先企業伝票番号]
)
SELECT
 :createDateTime AS [作成日時]
,:aspitId AS [AspitID]
,[S_売上伝票HF].[売上日]
,[S_仕入伝票HF].[精算仕入日]
,[S_仕入伝票HF].[仕入日]
,[S_仕入伝票HF].[発注日]
,[S_仕入伝票HF].[企業CD]
,[M_企業].[企業略称]
,[S_仕入伝票HF].[店舗CD]
,[S_仕入伝票HF].[企業伝票番号]
,[S_売上伝票HF].[伝票合計金額]
,[S_仕入伝票HF].[伝票合計金額]
,[S_仕入伝票HF].[伝票区分]
,CASE WHEN [S_仕入伝票HF].[仕入先CD] = [S_売上伝票HF].[仕入先CD]
      AND LEFT(CONVERT(varchar, DATEADD(MONTH, (CASE WHEN [M_企業仕入先].[締日] >= RIGHT([S_売上伝票HF].[売上日],2) THEN 0 ELSE 1 END), [S_売上伝票HF].[売上日]), 111), 7)
      <>
      LEFT(CONVERT(varchar, DATEADD(MONTH, (CASE WHEN [M_企業仕入先].[締日] >= RIGHT([S_仕入伝票HF].[精算仕入日],2) THEN 0 ELSE 1 END), [S_仕入伝票HF].[精算仕入日]), 111), 7)
     THEN 1
     ELSE 0 END AS 買掛月度違いﾌﾗｸﾞ
,[M_企業仕入先].[仕入先CD]
,[M_企業仕入先].[仕入先略称]
,CASE WHEN [S_売上伝票HF].[伝票区分] = 1 THEN -1 ELSE 1
       END * (ISNULL([S_売上伝票HF].$denpyoKingaku,0) - ISNULL([S_売上伝票ｻﾌﾞHF].$denpyoUchizeiTax,0)) AS 出荷税抜金額
,CASE WHEN [S_売上伝票HF].[伝票区分] = 1 THEN -1 ELSE 1
       END * (ISNULL([S_売上伝票HF].$denpyoSotozeiTax,0) + ISNULL([S_売上伝票ｻﾌﾞHF].$denpyoUchizeiTax,0)) AS 出荷消費税
,CASE WHEN ([S_仕入伝票HF].[伝票区分] = 1) THEN -1 ELSE 1
       END * (ISNULL([S_仕入伝票HF].$denpyoKingaku,0) - ISNULL([S_仕入伝票ｻﾌﾞHF].$denpyoUchizeiTax,0)) AS 買掛税抜金額
,CASE WHEN ([S_仕入伝票HF].[伝票区分] = 1) THEN -1 ELSE 1
       END * (ISNULL([S_仕入伝票HF].$denpyoSotozeiTax,0) + ISNULL([S_仕入伝票ｻﾌﾞHF].$denpyoUchizeiTax,0)) AS 買掛消費税
,CASE WHEN [S_売上伝票HF].[伝票区分] = 1 THEN -1 ELSE 1
       END * ((ISNULL([S_売上伝票HF].$denpyoKingaku,0) - ISNULL([S_売上伝票ｻﾌﾞHF].$denpyoUchizeiTax,0)) -
 CASE WHEN [S_仕入伝票HF].[伝票区分] = 1 THEN -1 ELSE 1
       END * (ISNULL([S_仕入伝票HF].$denpyoKingaku,0) - ISNULL([S_仕入伝票ｻﾌﾞHF].$denpyoUchizeiTax,0))) AS 差異税抜金額
,CASE WHEN [S_売上伝票HF].[伝票区分] = 1 THEN -1 ELSE 1
       END * ((ISNULL([S_売上伝票HF].$denpyoSotozeiTax,0) + ISNULL([S_売上伝票ｻﾌﾞHF].$denpyoUchizeiTax,0)) -
CASE WHEN [S_仕入伝票HF].[伝票区分] = 1 THEN -1 ELSE 1
       END * (ISNULL([S_仕入伝票HF].$denpyoSotozeiTax,0) + ISNULL([S_仕入伝票ｻﾌﾞHF].$denpyoUchizeiTax,0))) AS 差異消費税
,CASE WHEN ([S_売上伝票HF].[発注日]='' OR [S_売上伝票HF].[発注日] IS NULL) AND [S_売上伝票HF].[仕入先企業伝票番号]<>0
      THEN convert(varchar,[S_売上伝票HF].[仕入先企業伝票番号]) ELSE '' END AS 仕入先企業伝票番号
FROM (SELECT 0 AS 企業CD,0 AS 店舗CD) AS 抽出店舗
 LEFT JOIN [S_仕入伝票HF] WITH (NOLOCK)
        ON [S_仕入伝票HF].[企業CD] = [抽出店舗].[企業CD]
       AND [S_仕入伝票HF].[店舗CD] = [抽出店舗].[店舗CD]
 LEFT JOIN [S_仕入伝票ｻﾌﾞHF] WITH (NOLOCK)
        ON [S_仕入伝票ｻﾌﾞHF].[企業CD] = [S_仕入伝票HF].[企業CD]
       AND [S_仕入伝票ｻﾌﾞHF].[企業伝票番号] = [S_仕入伝票HF].[企業伝票番号]
 LEFT JOIN [S_売上伝票HF] WITH (NOLOCK)
        ON [S_売上伝票HF].[企業CD] = [S_仕入伝票HF].[企業CD]
       AND [S_売上伝票HF].[企業伝票番号] = [S_仕入伝票HF].[企業伝票番号]
 LEFT JOIN [S_売上伝票ｻﾌﾞHF] WITH (NOLOCK)
        ON [S_売上伝票ｻﾌﾞHF].[企業CD] = [S_売上伝票HF].[企業CD]
       AND [S_売上伝票ｻﾌﾞHF].[企業伝票番号] = [S_売上伝票HF].[企業伝票番号]
 LEFT JOIN [M_企業] WITH (NOLOCK)
        ON [M_企業].[企業CD] = [S_仕入伝票HF].[企業CD]
 LEFT JOIN [M_企業仕入先] WITH (NOLOCK)
        ON [M_企業仕入先].[企業CD] = [S_仕入伝票HF].[企業CD]
       AND [M_企業仕入先].[仕入先CD] = [S_仕入伝票HF].[仕入先CD]
 LEFT JOIN [M_仕入先] WITH (NOLOCK)
        ON [M_仕入先].[仕入先CD] = [S_仕入伝票HF].[仕入先CD]

SQL;

        $search = "(SELECT 0 AS 企業CD,0 AS 店舗CD) AS 抽出店舗";
        $replace = '(' . $this->getSelectedTenpoSubQuery_kigyo($fcmode, $tenpoKubun, $baseDate, 'prefix', ['checkTrueFcKubun' => 0]) . ') AS 抽出店舗';
        $sql = str_replace($search, $replace, $sql);
        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());

        //--------------------
        //WHERE句の共通部分
        //--------------------
        $sql .= <<<SQL_PARTS
 WHERE [S_仕入伝票HF].[支払区分] = 0
   AND [S_仕入伝票HF].[伝票区分] <> 2
   AND [M_仕入先].[発注区分] < 3

SQL_PARTS;
        //--------------------
        //企業指定有り
        //--------------------
        if ($criteria['kigyo'] <> 0) {
            $sql .= <<<SQL_PARTS
 AND [S_仕入伝票HF].[企業CD] = :kigyoCode

SQL_PARTS;
            $parameterInfoList->addStrValue('kigyoCode', $criteria['kigyo']);
        }
        //--------------------
        //仕入先指定有り
        //--------------------
        if ($criteria['shiiresaki'] <> 0) {
            $sql .= <<<SQL_PARTS
 AND [S_仕入伝票HF].[仕入先CD] = :shiiresaki

SQL_PARTS;
            $parameterInfoList->addStrValue('shiiresaki', $criteria['shiiresaki']);
        }
        //--------------------
        //店舗指定有り
        //--------------------
        if ($criteria['tenpo'] <> 0) {
            $sql .= <<<SQL_PARTS
 AND [S_仕入伝票HF].[店舗CD] = :tenpoCode

SQL_PARTS;
            $parameterInfoList->addStrValue('tenpoCode', $criteria['tenpo']);
        }
        //--------------------
        //精算仕入日
        //--------------------
        switch ($criteria['searchConditions']) {
            case "1"://月度指定
                //全ての企業選択時
                if (($criteria['kigyo']) == 0) {
                    $sql .= <<<SQL_PARTS
 AND [S_仕入伝票HF].[精算仕入日] BETWEEN :targetGetsudoFrom AND :targetGetsudoTo

SQL_PARTS;
                    $parameterInfoList->addStrValue('targetGetsudoFrom', $criteria['targetGetsudo'] . '/00');
                    $parameterInfoList->addStrValue('targetGetsudoTo', $criteria['targetGetsudo'] . '/99');
                } else {
                    if (($criteria['shiiresaki']) == 0) {
                        //全ての仕入先選択時
                        $shimeDay = '[M_企業].[締日]';
                    } else {
                        //仕入先選択時
                        $shimeDay = '[M_企業仕入先].[締日]';
                    }
                    $sql .= <<<SQL_PARTS
 AND [S_仕入伝票HF].[精算仕入日] BETWEEN LEFT(dbo.fn_GetGetsudoHanni2(:targetGetsudo_1, $shimeDay, [M_企業].[月度ﾌﾗｸﾞ]), 10)
                               AND RIGHT(dbo.fn_GetGetsudoHanni2(:targetGetsudo_2, $shimeDay, [M_企業].[月度ﾌﾗｸﾞ]), 10)


SQL_PARTS;
                    $parameterInfoList->addStrValue('targetGetsudo_1', $criteria['targetGetsudo']);
                    $parameterInfoList->addStrValue('targetGetsudo_2', $criteria['targetGetsudo']);
                }
                break;
            case "2"://単日指定
                $sql .= <<<SQL_PARTS
 AND ISNULL([S_仕入伝票HF].[精算仕入日], '0000/00/00') = :targetDateFrom

SQL_PARTS;
                $parameterInfoList->addStrValue('targetDateFrom', $criteria['targetDateFrom']);
                break;
            case "3"://範囲指定
                $sql .= <<<SQL_PARTS
 AND ISNULL([S_仕入伝票HF].[精算仕入日], '0000/00/00') BETWEEN :targetDateFrom  AND  :targetDateTo

SQL_PARTS;
                $parameterInfoList->addStrValue('targetDateFrom', $criteria['targetDateFrom']);
                $parameterInfoList->addStrValue('targetDateTo', $criteria['targetDateTo']);
                break;
        }
        //--------------------
        //差額有りのみ
        //--------------------
        if ($criteria['difference_only']) {
            $sql .= <<<SQL_PARTS
 AND EXISTS
(SELECT 'X'
   FROM [S_違算伝票明細] WITH(NOLOCK)
  WHERE [企業CD] = [S_仕入伝票HF].[企業CD]
   AND [企業伝票番号] = [S_仕入伝票HF].[企業伝票番号]
)

SQL_PARTS;
        }
        //--------------------
        //新規伝票のみ
        //--------------------
        if ($criteria['new_only']) {
            $sql .= <<<SQL_PARTS
  AND  ([S_売上伝票HF].[発注日]='' OR [S_仕入伝票HF].[発注日]='')

SQL_PARTS;
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        $this->bindSelectedTenpoValue($stmt, $fcmode, $tenpoKubun, $baseDate, 'prefix');
        $stmt->executeSql();

    }

    /**
     * 検索条件指定によるワークテーブル登録処理
     *
     * @param string $createDateTime [WK_買掛照合].[作成日時]
     * @param string $fcmode         fcmode
     * @param string $tenpoKubun     店舗区分
     * @param string $baseDate       閉店基点日
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkByCriteriaSecond(string $createDateTime, string $fcmode, string $tenpoKubun, string $baseDate, array $criteria)
    {
        // 金額表示の判断
        if ($criteria['kingakuDisplayKubun']) {
            $denpyoKingaku = '[店舗伝票合計金額]';
            $denpyoUchizeiTax = '[店舗伝票内税消費税金額]';
            $denpyoSotozeiTax = '[店舗伝票外税消費税金額]';
        } else {
            $denpyoKingaku = '[伝票合計金額]';
            $denpyoUchizeiTax = '[伝票内税消費税金額]';
            $denpyoSotozeiTax = '[伝票外税消費税金額]';
        }
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WK_買掛照合]
([作成日時]
,[AspitID]
,[売上日]
,[精算仕入日]
,[仕入日]
,[発注日]
,[企業CD]
,[企業略称]
,[店舗CD]
,[企業伝票番号]
,[伝票合計金額_売上伝票]
,[伝票合計金額_仕入伝票]
,[伝票区分]
,[買掛月度違いﾌﾗｸﾞ]
,[仕入先CD]
,[仕入先略称]
,[出荷税抜金額]
,[出荷消費税]
,[買掛税抜金額]
,[買掛消費税]
,[差異税抜金額]
,[差異消費税]
,[仕入先企業伝票番号]
)
SELECT
 :createDateTime_1 AS [作成日時]
,:aspitId_1 AS [AspitID]
,[S_売上伝票HF].[売上日]
,[S_仕入伝票HF].[精算仕入日]
,ISNULL([S_仕入伝票HF].[仕入日],[S_売上伝票HF].[出荷日]) AS 仕入日
,[S_仕入伝票HF].[発注日]
,[S_売上伝票HF].[企業CD]
,[M_企業].[企業略称]
,[S_売上伝票HF].[店舗CD]
,[S_売上伝票HF].[企業伝票番号]
,[S_売上伝票HF].[伝票合計金額]
,[S_仕入伝票HF].[伝票合計金額]
,[S_売上伝票HF].[伝票区分]
,CASE WHEN [S_仕入伝票HF].[仕入先CD] = [S_売上伝票HF].[仕入先CD]
      AND LEFT(CONVERT(varchar, DATEADD(MONTH, (CASE WHEN [M_企業仕入先].[締日] >= RIGHT([S_売上伝票HF].[売上日],2) THEN 0 ELSE 1 END), [S_売上伝票HF].[売上日]), 111), 7)
      <>
      LEFT(CONVERT(varchar, DATEADD(MONTH, (CASE WHEN [M_企業仕入先].[締日] >= RIGHT([S_仕入伝票HF].[精算仕入日],2) THEN 0 ELSE 1 END), [S_仕入伝票HF].[精算仕入日]), 111), 7)
     THEN 1
     ELSE 0 END AS 買掛月度違いﾌﾗｸﾞ
,[M_企業仕入先].[仕入先CD]
,[M_企業仕入先].[仕入先略称]
,CASE WHEN [S_売上伝票HF].[伝票区分] = 1 THEN -1 ELSE 1
       END * (ISNULL([S_売上伝票HF].$denpyoKingaku,0) - ISNULL([S_売上伝票ｻﾌﾞHF].$denpyoUchizeiTax,0)) AS 出荷税抜金額
,CASE WHEN [S_売上伝票HF].[伝票区分] = 1 THEN -1 ELSE 1
       END * (ISNULL([S_売上伝票HF].$denpyoSotozeiTax,0) + ISNULL([S_売上伝票ｻﾌﾞHF].$denpyoUchizeiTax,0)) AS 出荷消費税
,CASE WHEN ([S_仕入伝票HF].[伝票区分] = 1) THEN -1 ELSE 1
       END * (ISNULL([S_仕入伝票HF].$denpyoKingaku,0) - ISNULL([S_仕入伝票ｻﾌﾞHF].$denpyoUchizeiTax,0)) AS 買掛税抜金額
,CASE WHEN ([S_仕入伝票HF].[伝票区分] = 1) THEN -1 ELSE 1
       END * (ISNULL([S_仕入伝票HF].$denpyoSotozeiTax,0) + ISNULL([S_仕入伝票ｻﾌﾞHF].$denpyoUchizeiTax,0)) AS 買掛消費税
,CASE WHEN [S_売上伝票HF].[伝票区分] = 1 THEN -1 ELSE 1
       END * ((ISNULL([S_売上伝票HF].$denpyoKingaku,0) - ISNULL([S_売上伝票ｻﾌﾞHF].$denpyoUchizeiTax,0)) -
 CASE WHEN [S_仕入伝票HF].[伝票区分] = 1 THEN -1 ELSE 1
       END * (ISNULL([S_仕入伝票HF].$denpyoKingaku,0) - ISNULL([S_仕入伝票ｻﾌﾞHF].$denpyoUchizeiTax,0))) AS 差異税抜金額
,CASE WHEN [S_売上伝票HF].[伝票区分] = 1 THEN -1 ELSE 1
       END * ((ISNULL([S_売上伝票HF].$denpyoSotozeiTax,0) + ISNULL([S_売上伝票ｻﾌﾞHF].$denpyoUchizeiTax,0)) -
CASE WHEN [S_仕入伝票HF].[伝票区分] = 1 THEN -1 ELSE 1
       END * (ISNULL([S_仕入伝票HF].$denpyoSotozeiTax,0) + ISNULL([S_仕入伝票ｻﾌﾞHF].$denpyoUchizeiTax,0))) AS 差異消費税
,CASE WHEN ([S_売上伝票HF].[発注日]='' OR [S_売上伝票HF].[発注日] IS NULL) AND [S_売上伝票HF].[仕入先企業伝票番号]<>0
      THEN convert(varchar,[S_売上伝票HF].[仕入先企業伝票番号]) ELSE '' END AS 仕入先企業伝票番号
FROM (SELECT 0 AS 企業CD,0 AS 店舗CD) AS 抽出店舗
 LEFT JOIN [S_売上伝票HF] WITH (NOLOCK)
        ON [S_売上伝票HF].[企業CD] = [抽出店舗].[企業CD]
       AND [S_売上伝票HF].[店舗CD] = [抽出店舗].[店舗CD]
 LEFT JOIN [S_売上伝票ｻﾌﾞHF] WITH (NOLOCK)
        ON [S_売上伝票ｻﾌﾞHF].[企業CD] = [S_売上伝票HF].[企業CD]
       AND [S_売上伝票ｻﾌﾞHF].[企業伝票番号] = [S_売上伝票HF].[企業伝票番号]
 LEFT JOIN [S_仕入伝票HF] WITH (NOLOCK)
        ON [S_仕入伝票HF].[企業CD] = [S_売上伝票HF].[企業CD]
       AND [S_仕入伝票HF].[企業伝票番号] = [S_売上伝票HF].[企業伝票番号]
 LEFT JOIN [S_仕入伝票ｻﾌﾞHF] WITH (NOLOCK)
        ON [S_仕入伝票ｻﾌﾞHF].[企業CD] = [S_仕入伝票HF].[企業CD]
       AND [S_仕入伝票ｻﾌﾞHF].[企業伝票番号] = [S_仕入伝票HF].[企業伝票番号]
 LEFT JOIN [M_企業] WITH (NOLOCK)
        ON [M_企業].[企業CD] = [S_売上伝票HF].[企業CD]
 LEFT JOIN [M_企業仕入先] WITH (NOLOCK)
        ON [M_企業仕入先].[企業CD] = [S_売上伝票HF].[企業CD]
       AND [M_企業仕入先].[仕入先CD] = [S_売上伝票HF].[仕入先CD]
 LEFT JOIN [M_仕入先] WITH (NOLOCK)
        ON [M_仕入先].[仕入先CD] = [S_売上伝票HF].[仕入先CD]

SQL;
        //--------------------
        //WHERE句の共通部分
        //--------------------
        $sql .= <<<SQL_PARTS
 WHERE [S_売上伝票HF].[支払区分] = 0
   AND [M_仕入先].[発注区分] < 3
   AND NOT EXISTS(
        SELECT 'X'
          FROM [WK_買掛照合] WITH(NOLOCK)
         WHERE [WK_買掛照合].[企業CD] = [S_売上伝票HF].[企業CD]
           AND [WK_買掛照合].[企業伝票番号] = [S_売上伝票HF].[企業伝票番号]
           AND [WK_買掛照合].[作成日時] = :createDateTime_2
           AND [WK_買掛照合].[AspitID] = :aspitId_2
   )

SQL_PARTS;
        $search = "(SELECT 0 AS 企業CD,0 AS 店舗CD) AS 抽出店舗";
        $replace = '(' . $this->getSelectedTenpoSubQuery_kigyo($fcmode, $tenpoKubun, $baseDate, 'prefix', ['checkTrueFcKubun' => 0]) . ') AS 抽出店舗';
        $sql = str_replace($search, $replace, $sql);
        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('createDateTime_1', $createDateTime);
        $parameterInfoList->addStrValue('createDateTime_2', $createDateTime);
        $parameterInfoList->addStrValue('aspitId_1', $this->getAspitID());
        $parameterInfoList->addStrValue('aspitId_2', $this->getAspitID());
        //--------------------
        //企業指定有り
        //--------------------
        if ($criteria['kigyo'] <> 0) {
            $sql .= <<<SQL_PARTS
 AND [S_売上伝票HF].[企業CD] = :kigyoCode

SQL_PARTS;
            $parameterInfoList->addStrValue('kigyoCode', $criteria['kigyo']);
        }
        //--------------------
        //仕入先指定有り
        //--------------------
        if ($criteria['shiiresaki'] <> 0) {
            $sql .= <<<SQL_PARTS
 AND [S_売上伝票HF].[仕入先CD] = :shiiresaki

SQL_PARTS;
            $parameterInfoList->addStrValue('shiiresaki', $criteria['shiiresaki']);
        }
        //--------------------
        //店舗指定有り
        //--------------------
        if ($criteria['tenpo'] <> 0) {
            $sql .= <<<SQL_PARTS
 AND [S_売上伝票HF].[店舗CD] = :tenpoCode

SQL_PARTS;
            $parameterInfoList->addStrValue('tenpoCode', $criteria['tenpo']);
        }
        //--------------------
        //精算仕入日
        //--------------------
        switch ($criteria['searchConditions']) {
            case "1"://月度指定
                //全ての企業選択時
                if (($criteria['kigyo']) == 0) {
                    $sql .= <<<SQL_PARTS
 AND [S_売上伝票HF].[売上日] BETWEEN :targetGetsudoFrom AND :targetGetsudoTo

SQL_PARTS;
                    $parameterInfoList->addStrValue('targetGetsudoFrom', $criteria['targetGetsudo'] . '/00');
                    $parameterInfoList->addStrValue('targetGetsudoTo', $criteria['targetGetsudo'] . '/99');
                } else {
                    if (($criteria['shiiresaki']) == 0) {
                        //全ての仕入先選択時
                        $shimeDay = '[M_企業].[締日]';
                    } else {
                        //仕入先選択時
                        $shimeDay = '[M_企業仕入先].[締日]';
                    }
                    $sql .= <<<SQL_PARTS
 AND [S_売上伝票HF].[売上日] BETWEEN LEFT(dbo.fn_GetGetsudoHanni2(:targetGetsudo_1, $shimeDay, [M_企業].[月度ﾌﾗｸﾞ]), 10)
                               AND RIGHT(dbo.fn_GetGetsudoHanni2(:targetGetsudo_2, $shimeDay, [M_企業].[月度ﾌﾗｸﾞ]), 10)


SQL_PARTS;
                    $parameterInfoList->addStrValue('targetGetsudo_1', $criteria['targetGetsudo']);
                    $parameterInfoList->addStrValue('targetGetsudo_2', $criteria['targetGetsudo']);
                }
                break;
            case "2"://単日指定
                $sql .= <<<SQL_PARTS
 AND ISNULL([S_売上伝票HF].[売上日], '0000/00/00') = :targetDateFrom

SQL_PARTS;
                $parameterInfoList->addStrValue('targetDateFrom', $criteria['targetDateFrom']);
                break;
            case "3"://範囲指定
                $sql .= <<<SQL_PARTS
 AND ISNULL([S_売上伝票HF].[売上日], '0000/00/00') BETWEEN :targetDateFrom  AND  :targetDateTo

SQL_PARTS;
                $parameterInfoList->addStrValue('targetDateFrom', $criteria['targetDateFrom']);
                $parameterInfoList->addStrValue('targetDateTo', $criteria['targetDateTo']);
                break;
        }
        //--------------------
        //差額有りのみ
        //--------------------
        if ($criteria['difference_only']) {
            $sql .= <<<SQL_PARTS
 AND EXISTS
(SELECT 'X'
   FROM [S_違算伝票明細] WITH(NOLOCK)
  WHERE [企業CD] = [S_売上伝票HF].[企業CD]
   AND [企業伝票番号] = [S_売上伝票HF].[企業伝票番号]
)

SQL_PARTS;
        }
        //--------------------
        //新規伝票のみ
        //--------------------
        if ($criteria['new_only']) {
            $sql .= <<<SQL_PARTS
 AND  ([S_売上伝票HF].[発注日]='' OR [S_仕入伝票HF].[発注日]='')

SQL_PARTS;
        }
        //--------------------
        //検品済みのみ
        //--------------------
        if ($criteria['kenpin_only']) {
            $sql .= <<<SQL_PARTS
 AND [S_仕入伝票HF].[企業伝票番号] IS NOT NULL
SQL_PARTS;
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        $this->bindSelectedTenpoValue($stmt, $fcmode, $tenpoKubun, $baseDate, 'prefix');
        $stmt->executeSql();

    }

    /**
     * ワークテーブルの行番号更新処理。
     *
     * @param string $createDateTime [WK_買掛照合].[作成日時]
     * @return int UPDATE件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkRowNumber(string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WK_買掛照合] SET
 [店舗名称] = [WK].[店舗名称]
,[行番号] = [WK].[行番号]
 FROM
(SELECT
 [WK_買掛照合].[作成日時]
,[WK_買掛照合].[AspitID]
,[WK_買掛照合].[企業CD]
,[M_店舗].[店舗名称]
,[WK_買掛照合].[企業伝票番号]
,ROW_NUMBER() OVER (ORDER BY ISNULL([WK_買掛照合].[精算仕入日],[WK_買掛照合].[売上日]), [WK_買掛照合].[店舗CD], [WK_買掛照合].[企業伝票番号]) AS 行番号
 FROM [WK_買掛照合] WITH(NOLOCK)
 LEFT JOIN [M_店舗] WITH(NOLOCK)
 ON [M_店舗].[企業CD] = [WK_買掛照合].[企業CD]
 AND [M_店舗].[店舗CD] = [WK_買掛照合].[店舗CD]
 WHERE [WK_買掛照合].[作成日時] = :createDateTime
 AND [WK_買掛照合].[AspitID] = :aspitId
) AS [WK]
 WHERE [WK].[作成日時] = [WK_買掛照合].[作成日時]
 AND [WK].[AspitID] = [WK_買掛照合].[AspitID]
 AND [WK].[企業CD] = [WK_買掛照合].[企業CD]
 AND [WK].[企業伝票番号] = [WK_買掛照合].[企業伝票番号]


SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        return $stmt->executeSql();
    }

    /**
     * [WK_買掛照合]レコード取得処理（ページネーションあり）。
     *
     * @param string     $createDateTime [WK_買掛照合].[作成日時]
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
 FROM [WK_買掛照合] WITH(NOLOCK)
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
[作成日時]
,[AspitID]
,[売上日]
,[精算仕入日]
,[仕入日]
,[企業CD]
,[店舗CD]
,[企業略称]
,[店舗名称]
,[企業伝票番号]
,[伝票合計金額_売上伝票]
,[伝票合計金額_仕入伝票]
,[伝票区分]
,[買掛月度違いﾌﾗｸﾞ]
,[仕入先企業伝票番号]
,[仕入先CD]
,[仕入先略称]
,[出荷税抜金額]
,[出荷消費税]
,[買掛税抜金額]
,[買掛消費税]
,[差異税抜金額]
,[差異消費税]
,[行番号]
,(
    SELECT SUM (買掛照合.[差異税抜金額]) + SUM(買掛照合.[差異消費税])
      FROM [WK_買掛照合] AS 買掛照合
     WHERE 買掛照合.[行番号] <= [WK_買掛照合].[行番号]
       AND 買掛照合.[作成日時] = :createDateTime_1
       AND 買掛照合.[AspitID] = :aspitId_1
) AS 差異累計金額_本部
,(
    SELECT SUM (買掛照合.[差異税抜金額]) + SUM(買掛照合.[差異消費税])
      FROM [WK_買掛照合] AS 買掛照合
     WHERE 買掛照合.[行番号] <= [WK_買掛照合].[行番号]
       AND 買掛照合.[作成日時] = :createDateTime_2
       AND 買掛照合.[AspitID] = :aspitId_2
) AS 差異累計金額_店舗
 FROM [WK_買掛照合] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime_3
 AND [AspitID] = :aspitId_3
 AND [行番号] BETWEEN :rowNumberFrom AND :rowNumberTo
 ORDER BY [行番号]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime_1', $createDateTime);
        $stmt->bindStrValue('createDateTime_2', $createDateTime);
        $stmt->bindStrValue('createDateTime_3', $createDateTime);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('aspitId_2', $this->getAspitID());
        $stmt->bindStrValue('aspitId_3', $this->getAspitID());
        $stmt->bindIntValue('rowNumberFrom', $pagingData->rowNumberFrom());
        $stmt->bindIntValue('rowNumberTo', $pagingData->rowNumberTo());
        //複数項目取得
        $pagingData->data = $stmt->selectArrayData();

        return $pagingData;
    }
    //endregion

    //region 買掛照合明細レイヤ表示用メソッド
    /**
     * 伝票ヘッダ情報取得処理
     *
     * @param string $createDateTime 作成日時
     * @param string $rowNumber      行番号
     * @return array 伝票ヘッダ情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectHeaderData(string $createDateTime, string $rowNumber): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT [WK_買掛照合].[仕入日]
     , [WK_買掛照合].[精算仕入日]
     , [WK_買掛照合].[売上日]
     , [WK_買掛照合].[発注日]
     , [WK_買掛照合].[企業CD]
     , [WK_買掛照合].[企業略称]
     , [WK_買掛照合].[店舗CD]
     , [WK_買掛照合].[店舗名称]
     , [WK_買掛照合].[企業伝票番号]
     , [WK_買掛照合].[仕入先CD]
     , [WK_買掛照合].[仕入先略称]
     , [WK_買掛照合].[差異税抜金額]
     , [WK_買掛照合].[差異消費税]
     , [M_企業仕入先].[伝票制御区分]
     , CASE WHEN [WK_買掛照合].[精算仕入日]<= Max([S_買掛締F].[買掛締年月日]) THEN 1 ELSE 0 END 買掛締ﾌﾗｸﾞ
  FROM [WK_買掛照合] WITH(NOLOCK)
 INNER JOIN [M_企業仕入先] WITH(NOLOCK)
         ON [WK_買掛照合].[企業CD] = [M_企業仕入先].[企業CD]
        AND [WK_買掛照合].[仕入先CD] = [M_企業仕入先].[仕入先CD]
  LEFT JOIN [S_買掛締F] WITH(NOLOCK)
         ON [M_企業仕入先].[企業CD] = [S_買掛締F].[企業CD]
        AND [M_企業仕入先].[仕入先CD] = [S_買掛締F].[仕入先CD]
 WHERE [WK_買掛照合].[作成日時] = :createDateTime
   AND [WK_買掛照合].[AspitID] = :aspitId
   AND [WK_買掛照合].[行番号] = :rowNumber
 GROUP BY [WK_買掛照合].[仕入日]
        , [WK_買掛照合].[精算仕入日]
        , [WK_買掛照合].[売上日]
        , [WK_買掛照合].[発注日]
        , [WK_買掛照合].[企業CD]
        , [WK_買掛照合].[企業略称]
        , [WK_買掛照合].[店舗CD]
        , [WK_買掛照合].[店舗名称]
        , [WK_買掛照合].[企業伝票番号]
        , [WK_買掛照合].[仕入先CD]
        , [WK_買掛照合].[仕入先略称]
        , [WK_買掛照合].[差異税抜金額]
        , [WK_買掛照合].[差異消費税]
        , [M_企業仕入先].[伝票制御区分]
SQL;

        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindIntValue('rowNumber', $rowNumber);
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }

    /**
     * 伝票明細情報取得処理
     *
     * @param string $kigyoCode           企業CD
     * @param string $kigyoDenpyoNumber   企業伝票番号
     * @param string $kingakuDisplayKubun 金額表示区分
     * @return array 明細情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectMeisaiList(string $kigyoCode, string $kigyoDenpyoNumber, string $kingakuDisplayKubun): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT [伝票明細].[企業食材CD]
     , [伝票明細].[企業食材名称]
     , [伝票明細].[規格]
     , [伝票明細].[発注入数]
     , [伝票明細].[売上数量]
     , [伝票明細].[仕入数量]
     , [伝票明細].[単位名称]
     , [伝票明細].[出荷単価]
     , [伝票明細].[出荷金額]
     , [伝票明細].[買掛単価]
     , [伝票明細].[買掛金額]
     , [伝票明細].[行番号]
     , [伝票明細].[企業伝票番号]
     , [伝票明細].[伝票区分]
     , [伝票明細].[出荷税区分]
     , [伝票明細].[出荷税率区分]
     , [伝票明細].[買掛税区分]
     , [伝票明細].[買掛税率区分]
     , [伝票明細].[出荷金額] - [伝票明細].[買掛金額] 差異金額
  FROM (SELECT [S_売上伝票MF].[企業食材CD]
             , [M_企業食材].[企業食材名称]
             , [M_業者企業食材].[規格]
             , [M_業者企業食材].[発注入数]
             , CASE WHEN [S_売上伝票HF].[伝票区分] = 1 THEN -1
                    ELSE 1 END * [S_売上伝票MF].[売上数量] 売上数量
             , CASE WHEN [S_売上伝票HF].[伝票区分] = 1 THEN -1
                    ELSE 1 END * [S_仕入伝票MF].[仕入数量] 仕入数量
             , [M_単位].[単位名称]
             , CASE WHEN :kingakuDisplayKubun_01 = 1 THEN [S_売上伝票MF].[店舗売上単価]
                    ELSE [S_売上伝票MF].[売上単価] END 出荷単価
             , ISNULL(CASE WHEN [S_売上伝票HF].[伝票区分] = 1 THEN -1
                    ELSE 1 END
              *
               CASE WHEN :kingakuDisplayKubun_02 = 1 THEN [S_売上伝票MF].[店舗売上金額]
                    ELSE [S_売上伝票MF].[売上金額] END, 0) 出荷金額
             , CASE WHEN :kingakuDisplayKubun_03 = 1 THEN [S_仕入伝票MF].[店舗仕入単価]
                    ELSE [S_仕入伝票MF].[仕入単価] END 買掛単価
             , ISNULL(CASE WHEN [S_売上伝票HF].[伝票区分] = 1 THEN -1
                    ELSE 1 END
               *
               CASE WHEN :kingakuDisplayKubun_04 = 1 THEN [S_仕入伝票MF].[店舗仕入金額]
                    ELSE [S_仕入伝票MF].[仕入金額] END, 0) 買掛金額
             , [S_売上伝票MF].[行番号]
             , [S_売上伝票HF].[企業伝票番号]
             , [S_売上伝票HF].[伝票区分]
             , CASE [S_売上伝票MF].[消費税区分] WHEN 0 THEN '外税'
                                            WHEN 1 THEN '内税'
                                            WHEN 2 THEN '非課税'
                                            ELSE '' END 出荷税区分
             , CASE [S_売上伝票MF].[消費税率区分] WHEN 0 THEN '軽減'
                                              WHEN 1 THEN '標準'
                                              ELSE '' END 出荷税率区分
             , CASE [S_仕入伝票MF].[消費税区分] WHEN 0 THEN '外税'
                                            WHEN 1 THEN '内税'
                                            WHEN 2 THEN '非課税'
                                            ELSE '' END  買掛税区分
             , CASE [S_仕入伝票MF].[消費税率区分] WHEN 0 THEN '軽減'
                                              WHEN 1 THEN '標準'
                                              ELSE '' END 買掛税率区分
          FROM [S_売上伝票HF] WITH(NOLOCK)
         INNER JOIN [S_売上伝票MF] WITH(NOLOCK)
                 ON [S_売上伝票HF].[企業CD] = [S_売上伝票MF].[企業CD]
                AND [S_売上伝票HF].[企業伝票番号] = [S_売上伝票MF].[企業伝票番号]
          LEFT JOIN [S_仕入伝票HF] WITH(NOLOCK)
                 ON [S_売上伝票HF].[企業伝票番号] = [S_仕入伝票HF].[企業伝票番号]
                AND [S_売上伝票HF].[企業CD] = [S_仕入伝票HF].[企業CD]
          LEFT JOIN [S_仕入伝票MF] WITH(NOLOCK)
                 ON [S_仕入伝票HF].[企業CD] = [S_仕入伝票MF].[企業CD]
                AND [S_仕入伝票HF].[企業伝票番号] = [S_仕入伝票MF].[企業伝票番号]
                AND [S_売上伝票MF].[行番号] = [S_仕入伝票MF].[行番号]
          LEFT JOIN [M_企業食材] WITH(NOLOCK)
                 ON [S_売上伝票HF].[企業CD] = [M_企業食材].[企業CD]
                AND [S_売上伝票MF].[企業食材CD] = [M_企業食材].[企業食材CD]
          LEFT JOIN [M_業者企業食材] WITH(NOLOCK)
                 ON [S_売上伝票HF].[企業CD] = [M_業者企業食材].[企業CD]
                AND [S_売上伝票HF].[仕入先CD] = [M_業者企業食材].[業者CD]
                AND [S_売上伝票MF].[企業食材CD] = [M_業者企業食材].[企業食材CD]
          LEFT JOIN [M_単位] WITH(NOLOCK)
                 ON [M_業者企業食材].[単価単位] = [M_単位].[単位CD]
         WHERE [S_売上伝票HF].[企業CD] = :kigyoCode_01
           AND [S_売上伝票HF].[企業伝票番号] = :kigyoDenpyoNumber_01

         UNION

        SELECT [S_仕入伝票MF].[企業食材CD]
             , [M_企業食材].[企業食材名称]
             , [M_業者企業食材].[規格]
             , [M_業者企業食材].[発注入数]
             , CASE WHEN [S_仕入伝票HF].[伝票区分] = 1 THEN -1
                    ELSE 1 END * [S_売上伝票MF].[売上数量] 売上数量
             , CASE WHEN [S_仕入伝票HF].[伝票区分] = 1 THEN -1
                    ELSE 1 END * [S_仕入伝票MF].[仕入数量] 仕入数量
             , [M_単位].[単位名称]
             , CASE WHEN :kingakuDisplayKubun_05 = 1 THEN [S_売上伝票MF].[店舗売上単価]
                    ELSE [S_売上伝票MF].[売上単価] END 出荷単価
             , ISNULL(CASE WHEN [S_仕入伝票HF].[伝票区分] = 1 THEN -1
                    ELSE 1 END
               *
               CASE WHEN :kingakuDisplayKubun_06 = 1 THEN [S_売上伝票MF].[店舗売上金額]
                    ELSE [S_売上伝票MF].[売上金額] END, 0) 出荷金額
             , CASE WHEN :kingakuDisplayKubun_07 = 1 THEN [S_仕入伝票MF].[店舗仕入単価]
                    ELSE [S_仕入伝票MF].[仕入単価] END 買掛単価
             , ISNULL(CASE WHEN [S_仕入伝票HF].[伝票区分] = 1 THEN -1
                    ELSE 1 END
               *
               CASE WHEN :kingakuDisplayKubun_08 = 1 THEN [S_仕入伝票MF].[店舗仕入金額]
                    ELSE [S_仕入伝票MF].[仕入金額] END, 0) 買掛金額
             , [S_仕入伝票MF].[行番号]
             , [S_仕入伝票HF].[企業伝票番号]
             , [S_仕入伝票HF].[伝票区分]
             , CASE [S_売上伝票MF].[消費税区分] WHEN 0 THEN '外税'
                                            WHEN 1 THEN '内税'
                                            WHEN 2 THEN '非課税'
                                            ELSE '' END 出荷税区分
             , CASE [S_売上伝票MF].[消費税率区分] WHEN 0 THEN '軽減'
                                              WHEN 1 THEN '標準'
                                              ELSE '' END 出荷税率区分
             , CASE [S_仕入伝票MF].[消費税区分] WHEN 0 THEN '外税'
                                            WHEN 1 THEN '内税'
                                            WHEN 2 THEN '非課税'
                                            ELSE '' END  買掛税区分
             , CASE [S_仕入伝票MF].[消費税率区分] WHEN 0 THEN '軽減'
                                              WHEN 1 THEN '標準'
                                              ELSE '' END 買掛税率区分
          FROM [S_仕入伝票HF] WITH(NOLOCK)
         INNER JOIN [S_仕入伝票MF] WITH(NOLOCK)
                 ON [S_仕入伝票HF].[企業CD] = [S_仕入伝票MF].[企業CD]
                AND [S_仕入伝票HF].[企業伝票番号] = [S_仕入伝票MF].[企業伝票番号]
          LEFT JOIN [S_売上伝票HF] WITH(NOLOCK)
                 ON [S_仕入伝票HF].[企業伝票番号] = [S_売上伝票HF].[企業伝票番号]
                AND [S_仕入伝票HF].[企業CD] = [S_売上伝票HF].[企業CD]
          LEFT JOIN [S_売上伝票MF] WITH(NOLOCK)
                 ON [S_売上伝票HF].[企業CD] = [S_売上伝票MF].[企業CD]
                AND [S_売上伝票HF].[企業伝票番号] = [S_売上伝票MF].[企業伝票番号]
                AND [S_仕入伝票MF].[行番号] = [S_売上伝票MF].[行番号]
          LEFT JOIN [M_企業食材] WITH(NOLOCK)
                 ON [S_仕入伝票HF].[企業CD] = [M_企業食材].[企業CD]
                AND [S_仕入伝票MF].[企業食材CD] = [M_企業食材].[企業食材CD]
          LEFT JOIN [M_業者企業食材] WITH(NOLOCK)
                 ON [S_仕入伝票HF].[企業CD] = [M_業者企業食材].[企業CD]
                AND [S_仕入伝票HF].[仕入先CD] = [M_業者企業食材].[業者CD]
                AND [S_仕入伝票MF].[企業食材CD] = [M_業者企業食材].[企業食材CD]
          LEFT JOIN [M_単位] WITH(NOLOCK)
                 ON [M_業者企業食材].[単価単位] = [M_単位].[単位CD]
         WHERE [S_仕入伝票HF].[企業CD] = :kigyoCode_02
           AND [S_仕入伝票HF].[企業伝票番号] = :kigyoDenpyoNumber_02) 伝票明細
 ORDER BY 伝票明細.行番号
SQL;

        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode_01', $kigyoCode);
        $stmt->bindStrValue('kigyoCode_02', $kigyoCode);
        $stmt->bindStrValue('kigyoDenpyoNumber_01', $kigyoDenpyoNumber);
        $stmt->bindStrValue('kigyoDenpyoNumber_02', $kigyoDenpyoNumber);
        for ($i = 1; $i <= 8; $i++) {
            $stmt->bindStrValue('kingakuDisplayKubun_' . str_pad((string)$i, 2, "0", STR_PAD_LEFT), $kingakuDisplayKubun);
        }
        return $stmt->selectArrayData();
    }

    /**
     * [S_違算伝票明細]存在チェック
     *
     * @param string $kigyoCode         企業CD
     * @param string $kigyoDenpyoNumber 企業伝票番号
     * @return bool true:存在する、false:存在しない
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistsIsanMeisai(string $kigyoCode, string $kigyoDenpyoNumber): bool
    {
        $sql = <<<SQL
SELECT TOP 1 * FROM [S_違算伝票明細] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
   AND [企業伝票番号] = :kigyoDenpyoNumber
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $kigyoCode);
        $stmt->bindStrValue('kigyoDenpyoNumber', $kigyoDenpyoNumber);

        return $stmt->selectExistData();
    }
    //endregion

    //region 違算消込処理メソッド
    /**
     * 伝票更新チェック
     *
     * @param string $kigyoCode      企業CD
     * @param string $denpyoNumber   伝票番号
     * @param string $createDateTime 作成日時
     * @return string エラーメッセージ（チェックＯＫの場合は空文字）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function validateUpdateDateTime(string $kigyoCode, string $denpyoNumber, string $createDateTime): string
    {
        //SQL構築[S_入出荷予定伝票HF]
        $sql = <<<SQL
SELECT [更新日付]
  FROM [S_入出荷予定伝票HF]
 WHERE [企業CD]       = :kigyoCode
   AND [企業伝票番号] = :denpyoNumber
   AND [更新日付] < :updateDateTime
SQL;

        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('denpyoNumber', $denpyoNumber);
        $stmt->bindStrValue('updateDateTime', $createDateTime);
        try {
            $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return '他の処理によりデータが変更されています。再度検索実行して内容確認の上、やり直してください。';
        }

        //SQL構築[S_仕入伝票HF]
        $sql = <<<SQL
SELECT [更新日付]
  FROM [S_仕入伝票HF]
 WHERE [企業CD]       = :kigyoCode
   AND [企業伝票番号] = :denpyoNumber
   AND [更新日付] < :updateDateTime
SQL;

        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('denpyoNumber', $denpyoNumber);
        $stmt->bindStrValue('updateDateTime', $createDateTime);
        try {
            $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return '他の処理によりデータが変更されています。再度検索実行して内容確認の上、やり直してください。';
        }
        //チェックＯＫ
        return '';
    }

    /**
     * [W_仕入伝票更新2019HF] の登録処理
     *
     * @param string $kigyoCode      企業CD
     * @param string $denpyoNumber   伝票番号
     * @param string $createDateTime 作成日時
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkForUpdateShiireDenpyoHF(string $kigyoCode, string $denpyoNumber, string $createDateTime): int
    {
        //SQL構築（INSERT）
        $sql = <<<SQL
INSERT INTO [W_仕入伝票更新2019HF](
       [作成日時]
     , [AspitID]
     , [企業CD]
     , [企業伝票番号]
     , [元企業伝票番号]
     , [仕入先伝票番号]
     , [店舗CD]
     , [部門CD]
     , [仕入先CD]
     , [仕入先営業所CD]
     , [科目CD]
     , [発注日]
     , [仕入日]
     , [精算仕入日]
     , [検品区分]
     , [伝票区分]
     , [支払区分]
     , [店舗伝票合計金額]
     , [店舗伝票外税対象金額]
     , [店舗伝票外税消費税金額]
     , [伝票合計金額]
     , [伝票外税対象金額]
     , [伝票外税消費税金額]
     , [更新ﾌﾗｸﾞ]
     , [備考]
     , [備考区分]
     , [摘要設定]
     , [ﾕｰｻﾞID]
     , [返品元年月]
     , [旧税率ﾌﾗｸﾞ]
     , [店舗伝票外税対象金額_標準税率対象]
     , [店舗伝票外税対象金額_軽減税率対象]
     , [店舗伝票外税消費税金額_標準税率対象]
     , [店舗伝票外税消費税金額_軽減税率対象]
     , [伝票外税対象金額_標準税率対象]
     , [伝票外税対象金額_軽減税率対象]
     , [伝票外税消費税金額_標準税率対象]
     , [伝票外税消費税金額_軽減税率対象]
     , [配送ﾊﾟﾀｰﾝCD]
     , [消費税率]
     , [伝票内税消費税金額]
     , [店舗伝票内税消費税金額]
     , [消費税率_軽減]
     , [店舗伝票内税対象金額]
     , [店舗伝票内税対象金額_標準税率対象]
     , [店舗伝票内税対象金額_軽減税率対象]
     , [店舗伝票内税消費税金額_標準税率対象]
     , [店舗伝票内税消費税金額_軽減税率対象]
     , [伝票内税対象金額]
     , [伝票内税対象金額_標準税率対象]
     , [伝票内税対象金額_軽減税率対象]
     , [伝票内税消費税金額_標準税率対象]
     , [伝票内税消費税金額_軽減税率対象]
     , [伝票非課税対象金額]
     , [店舗伝票非課税対象金額]
)
SELECT :createDateTime
     , :aspitID
     , :kigyoCode_01
     , :denpyoNumber_01
     , [S_仕入伝票HF].[元企業伝票番号]
     , [S_仕入伝票HF].[仕入先伝票番号]
     , [S_仕入伝票HF].[店舗CD]
     , [S_仕入伝票HF].[部門CD]
     , [S_仕入伝票HF].[仕入先CD]
     , [S_仕入伝票HF].[仕入先営業所CD]
     , [S_仕入伝票HF].[科目CD]
     , [S_仕入伝票HF].[発注日]
     , [S_仕入伝票HF].[仕入日]
     , [S_売上伝票HF].[売上日]
     , [S_仕入伝票HF].[検品区分]
     , [S_仕入伝票HF].[伝票区分]
     , [S_仕入伝票HF].[支払区分]
     , [S_売上伝票HF].[店舗伝票合計金額]
     , [S_売上伝票HF].[店舗伝票外税対象金額]
     , [S_売上伝票HF].[店舗伝票外税消費税金額]
     , [S_売上伝票HF].[伝票合計金額]
     , [S_売上伝票HF].[伝票外税対象金額]
     , [S_売上伝票HF].[伝票外税消費税金額]
     , [S_仕入伝票HF].[更新ﾌﾗｸﾞ]
     , [S_仕入伝票HF].[備考]
     , [M_摘要管理].[備考区分]
     , [S_仕入伝票HF].[摘要設定]
     , :userID
     , ISNULL([S_売上伝票HF].[返品元年月],'') AS 返品元年月
     , [S_売上伝票HF].[旧税率ﾌﾗｸﾞ]
     , [S_売上伝票HF].[店舗伝票外税対象金額_標準税率対象]
     , [S_売上伝票HF].[店舗伝票外税対象金額_軽減税率対象]
     , [S_売上伝票HF].[店舗伝票外税消費税金額_標準税率対象]
     , [S_売上伝票HF].[店舗伝票外税消費税金額_軽減税率対象]
     , [S_売上伝票HF].[伝票外税対象金額_標準税率対象]
     , [S_売上伝票HF].[伝票外税対象金額_軽減税率対象]
     , [S_売上伝票HF].[伝票外税消費税金額_標準税率対象]
     , [S_売上伝票HF].[伝票外税消費税金額_軽減税率対象]
     , [S_売上伝票ｻﾌﾞHF].[配送ﾊﾟﾀｰﾝCD]
     , [S_売上伝票ｻﾌﾞHF].[消費税率]
     , [S_売上伝票ｻﾌﾞHF].[伝票内税消費税金額]
     , [S_売上伝票ｻﾌﾞHF].[店舗伝票内税消費税金額]
     , [S_売上伝票ｻﾌﾞHF].[消費税率_軽減]
     , [S_売上伝票ｻﾌﾞHF].[店舗伝票内税対象金額]
     , [S_売上伝票ｻﾌﾞHF].[店舗伝票内税対象金額_標準税率対象]
     , [S_売上伝票ｻﾌﾞHF].[店舗伝票内税対象金額_軽減税率対象]
     , [S_売上伝票ｻﾌﾞHF].[店舗伝票内税消費税金額_標準税率対象]
     , [S_売上伝票ｻﾌﾞHF].[店舗伝票内税消費税金額_軽減税率対象]
     , [S_売上伝票ｻﾌﾞHF].[伝票内税対象金額]
     , [S_売上伝票ｻﾌﾞHF].[伝票内税対象金額_標準税率対象]
     , [S_売上伝票ｻﾌﾞHF].[伝票内税対象金額_軽減税率対象]
     , [S_売上伝票ｻﾌﾞHF].[伝票内税消費税金額_標準税率対象]
     , [S_売上伝票ｻﾌﾞHF].[伝票内税消費税金額_軽減税率対象]
     , [S_売上伝票ｻﾌﾞHF].[伝票非課税対象金額]
     , [S_売上伝票ｻﾌﾞHF].[店舗伝票非課税対象金額]
  FROM [S_仕入伝票HF] WITH(NOLOCK)
 INNER JOIN [S_売上伝票HF] WITH(NOLOCK)
         ON [S_仕入伝票HF].[企業CD] = [S_売上伝票HF].[企業CD]
        AND [S_仕入伝票HF].[企業伝票番号] = [S_売上伝票HF].[企業伝票番号]
  LEFT JOIN [S_売上伝票ｻﾌﾞHF] WITH(NOLOCK)
         ON [S_売上伝票HF].[企業CD] = [S_売上伝票ｻﾌﾞHF].[企業CD]
        AND [S_売上伝票HF].[企業伝票番号] = [S_売上伝票ｻﾌﾞHF].[企業伝票番号]
  LEFT JOIN [M_摘要管理] WITH(NOLOCK)
         ON [S_仕入伝票HF].[企業CD] = [M_摘要管理].[企業CD]
        AND [S_仕入伝票HF].[仕入先CD] = [M_摘要管理].[仕入先CD]
 WHERE [S_仕入伝票HF].[企業CD] = :kigyoCode_02
   AND [S_仕入伝票HF].[企業伝票番号] = :denpyoNumber_02
SQL;
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitSession()->aspitId());
        $stmt->bindIntValue('kigyoCode_01', $kigyoCode);
        $stmt->bindIntValue('kigyoCode_02', $kigyoCode);
        $stmt->bindIntValue('denpyoNumber_01', $denpyoNumber);
        $stmt->bindIntValue('denpyoNumber_02', $denpyoNumber);
        $stmt->bindStrValue('userID', $this->getAspitSession()->logonUserId());
        return $stmt->executeSql();
    }

    /**
     * [W_仕入伝票更新2019MF] の登録処理
     *
     * @param string $kigyoCode      企業CD
     * @param string $denpyoNumber   伝票番号
     * @param string $createDateTime 作成日時
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkForUpdateShiireDenpyoMF(string $kigyoCode, string $denpyoNumber, string $createDateTime): int
    {
        //SQL構築（INSERT）
        $sql = <<<SQL
INSERT INTO [W_仕入伝票更新2019MF](
       [作成日時]
      ,[AspitID]
      ,[企業CD]
      ,[企業伝票番号]
      ,[行番号]
      ,[企業食材CD]
      ,[業者食材CD]
      ,[発注数量]
      ,[出荷数量]
      ,[仕入数量]
      ,[店舗仕入単価]
      ,[店舗仕入金額]
      ,[仕入単価]
      ,[仕入金額]
      ,[摘要CD]
      ,[摘要文言]
      ,[消費税区分]
      ,[消費税率区分]
      ,[税抜単価]
      ,[店舗税抜単価]
      ,[単価消費税]
      ,[店舗単価消費税]
      ,[実施日]
      ,[食種名]
      ,[提供時間CD]
      ,[料理名]
      ,[小分け行番号]
      ,[ﾕｰｻﾞID]
)
SELECT :createDateTime
     , :aspitID
     , :kigyoCode_01
     , :denpyoNumber_01
     , [S_売上伝票MF].[行番号]
     , [S_売上伝票MF].[企業食材CD]
     , [S_売上伝票MF].[業者食材CD]
     , [S_売上伝票MF].[発注数量]
     , [S_売上伝票MF].[出荷数量]
     , [S_売上伝票MF].[売上数量]
     , [S_売上伝票MF].[店舗売上単価]
     , [S_売上伝票MF].[店舗売上金額]
     , [S_売上伝票MF].[売上単価]
     , [S_売上伝票MF].[売上金額]
     , [S_仕入伝票MF].[摘要CD]
     , [S_仕入伝票MF].[摘要文言]
     , [S_売上伝票MF].[消費税区分]
     , [S_売上伝票MF].[消費税率区分]
     , [S_売上伝票MF].[税抜単価]
     , [S_売上伝票MF].[店舗税抜単価]
     , [S_売上伝票MF].[単価消費税]
     , [S_売上伝票MF].[店舗単価消費税]
     , ISNULL([S_仕入伝票ｻﾌﾞMF].[実施日], '')
     , ISNULL([S_仕入伝票ｻﾌﾞMF].[食種名], '')
     , ISNULL([S_仕入伝票ｻﾌﾞMF].[提供時間CD], 0)
     , ISNULL([S_仕入伝票ｻﾌﾞMF].[料理名], '')
     , ISNULL([S_仕入伝票ｻﾌﾞMF].[小分け行番号], 1)
     , :userID
  FROM [S_仕入伝票MF] WITH(NOLOCK)
 INNER JOIN [S_売上伝票MF] WITH(NOLOCK)
         ON [S_仕入伝票MF].[企業CD] = [S_売上伝票MF].[企業CD]
        AND [S_仕入伝票MF].[企業伝票番号] = [S_売上伝票MF].[企業伝票番号]
        AND [S_仕入伝票MF].[行番号] = [S_売上伝票MF].[行番号]
  LEFT JOIN [S_仕入伝票ｻﾌﾞMF] WITH(NOLOCK)
         ON [S_仕入伝票MF].[企業CD] = [S_仕入伝票ｻﾌﾞMF].[企業CD]
        AND [S_仕入伝票MF].[企業伝票番号] = [S_仕入伝票ｻﾌﾞMF].[企業伝票番号]
        AND [S_仕入伝票MF].[行番号] = [S_仕入伝票ｻﾌﾞMF].[行番号]
 WHERE [S_仕入伝票MF].[企業CD] = :kigyoCode_02
   AND [S_仕入伝票MF].[企業伝票番号] = :denpyoNumber_02
SQL;
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitSession()->aspitId());
        $stmt->bindIntValue('kigyoCode_01', $kigyoCode);
        $stmt->bindIntValue('kigyoCode_02', $kigyoCode);
        $stmt->bindIntValue('denpyoNumber_01', $denpyoNumber);
        $stmt->bindIntValue('denpyoNumber_02', $denpyoNumber);
        $stmt->bindStrValue('userID', $this->getAspitSession()->logonUserId());
        return $stmt->executeSql();
    }

    /**
     * ストアド [PS_仕入伝票更新2019] の実行処理。
     *
     * @param string $createDateTime 更新日時
     * @return int エラーコード
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function executeUpdateShiireDenpyoProcedure(string $createDateTime): int
    {
        //[PS_仕入伝票更新2019] 作成日時, AspitID, 訂正可否
        $sql = 'EXECUTE :intError = [dbo].[PS_仕入伝票更新2019] :createDateTime, :aspitId, :isModify';
        //プリペアドステートメント（タイムアウト秒数を 120秒 に設定）
        $stmt = $this->prepare($sql, 120);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('isModify', '1');
        $stmt->getPDOStatement()->bindParam('intError', $intError, PDO::PARAM_INT | PDO::PARAM_INPUT_OUTPUT, 10);
        //ストアドプロシージャの実行
        $stmt->executeProcedure('PS_仕入伝票更新2019');
        return $intError;
    }

    /**
     * [S_違算伝票明細]の削除処理
     *
     * @param string $kigyoCode    企業CD
     * @param string $denpyoNumber 伝票番号
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteIsanDenpyoMeisai(string $kigyoCode, string $denpyoNumber)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [S_違算伝票明細]
 WHERE [企業CD] = :kigyoCode
   AND [企業伝票番号] = :denpyoNumber
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $kigyoCode);
        $stmt->bindStrValue('denpyoNumber', $denpyoNumber);
        //SQL実行
        $stmt->executeSql();
    }
    //endregion
}
