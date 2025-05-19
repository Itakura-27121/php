<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Urikake\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;

/**
 * 「売掛照合」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 24.10.10 V2A9-1056 売掛照合と買掛照合のPHP化対応（s-1333） 新規作成 by 森口・高柳
 * @version  Rev 25.1.28 V2A9-868 納品明細書の改正電子帳簿保存法対応（s-1257）by メーダーヴィ
 * @version  Rev 25.4.28 V2A9-1224 help-13740 売掛照合で違算消込ができずステータスが変わる by 高柳
 */
class Tuf010Dao extends BaseAspitFoodDao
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
     * 設定リストの取得処理。
     *
     * @param array $criteria 検索条件
     * @return array 設定リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSettingList(array $criteria): array
    {
        //初期化
        $settingList = [];

        //営業所無しユーザ全営業所操作可否の確認
        $settingList['isAllEigyoshoControlAble'] = $this->selectExistAllEigyoshoControl();

        //発注グループ利用有無の取得
        $settingList['existHacchuGroup'] = $this->selectExistHacchuGroup();

        //金額表示区分の使用可否の取得
        $settingList['existUseTenpoTanka'] = $this->selectExistUseTenpoTanka($criteria);

        return $settingList;

    }

    /**
     * 営業所無しユーザ全営業所操作フラグチェック処理。
     *
     * @return bool
     * @throws AspitDatabaseException
     */
    private function selectExistAllEigyoshoControl(): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
FROM [M_仕入先] WITH(NOLOCK)
WHERE [仕入先CD] = :shiiresakiCode
  AND [営業所無しユーザ全営業所操作フラグ]= 1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $this->getAspitSession()->workComCode());

        return $stmt->selectExistData();
    }

    /**
     * 発注グループ利用企業仕入先有無を取得
     *
     * @return bool
     * @throws AspitDatabaseException
     */
    private function selectExistHacchuGroup(): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
FROM [M_企業仕入先] WITH(NOLOCK)
WHERE [仕入先CD] = :shiiresakiCode
  AND [ﾄｰﾎｰ発注グループ利用フラグ]= 1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $this->getAspitSession()->workComCode());

        return $stmt->selectExistData();
    }

    /**
     * 金額表示区分の使用可否を取得
     *
     * 仕入先に店舗価格を見せてよい企業が一つもなければ、金額表示区分を表示しない
     * [M_企業仕入先].[店舗仕入単価設定区分] <> 1
     * 0:無し 1:企業設定(業者閲覧不可) 2:企業設定(業者閲覧可) 3:業者設定
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitDatabaseException
     */
    private function selectExistUseTenpoTanka(array $criteria): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT * FROM (SELECT 0 AS 企業CD,0 AS 店舗CD) AS 抽出店舗
 WHERE EXISTS (
    SELECT * FROM [M_店舗] WITH(NOLOCK)
     WHERE [M_店舗].[企業CD] = 抽出店舗.企業CD
       AND [M_店舗].[店舗CD] = 抽出店舗.店舗CD
       AND [M_店舗].[FC区分] = 1
)
 AND EXISTS (
    SELECT * FROM [M_企業仕入先] WITH(NOLOCK)
     WHERE [M_企業仕入先].[企業CD] = 抽出店舗.企業CD
       AND [M_企業仕入先].[仕入先CD] = :logonShiiresakiCode
       AND [M_企業仕入先].[店舗仕入単価設定区分] <> 1
)
SQL;
        $search = "(SELECT 0 AS 企業CD,0 AS 店舗CD) AS 抽出店舗";
        if ($criteria['isChoai']) {
            $replace = '(' . $this->getSelectedTenpoSubQuery_choai($criteria['tenpoKubun'], $criteria['baseDate'], 'prefix', ['isChoai' => $criteria['isChoai']]) . ') AS 抽出店舗';
        } else {
            $replace = '(' . $this->getSelectedTenpoSubQuery_shiiresaki($criteria['kigyoTenpo'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix', ['isChoai' => $criteria['isChoai']]) . ') AS 抽出店舗';
        }
        $sql = str_replace($search, $replace, $sql);

        //プリペアドステートメント
        $aspitSession = $this->getAspitSession();
        $stmt = $this->prepare($sql);
        if ($criteria['isChoai']) {
            $this->bindSelectedTenpoValue_choai($stmt, $criteria['baseDate'], 'prefix', $aspitSession->workComCode());
        } else {
            $this->bindSelectedTenpoValue_shiiresaki($stmt, $criteria['kigyoTenpo'], $criteria['baseDate'], 'prefix', $aspitSession->workComCode(), $criteria['eigyosho']);
        }
        $stmt->bindIntValue('logonShiiresakiCode', $aspitSession->workComCode());

        return $stmt->selectExistData();
    }

    /**
     * 企業ごとの買掛締データ,締日,月度ﾌﾗｸﾞを取得
     *
     * @return array
     * @throws AspitDatabaseException
     */
    public function selectKigyoShimeDay(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
[M_企業仕入先].[企業CD]
,MAX買掛.[締年月日]
,[M_企業仕入先].[締日]
,[M_企業].[月度ﾌﾗｸﾞ]
FROM [M_企業選択] WITH (NOLOCK)
LEFT JOIN M_企業仕入先 WITH (NOLOCK)
  ON [M_企業選択].[仕入先CD] = [M_企業仕入先].[仕入先CD]
 AND [M_企業選択].[企業CD] = [M_企業仕入先].[企業CD]
LEFT JOIN [M_企業] WITH (NOLOCK)
    ON [M_企業仕入先].[企業CD] = [M_企業].[企業CD]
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
  ON [M_企業選択].[仕入先CD] = MAX買掛.[仕入先CD]
 AND [M_企業選択].[企業CD] = MAX買掛.[企業CD]
WHERE [M_企業仕入先].[仕入先CD] = :logonShiiresakiCode
ORDER BY [M_企業仕入先].[企業CD]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('logonShiiresakiCode', $this->getAspitSession()->workComCode());

        return $stmt->selectArrayData();
    }

    //endregion


    //region ワークテーブルの操作関連
    /**
     * ワークテーブル登録処理。
     *
     * 1回目のINSERTで、検索範囲内に売上伝票がある場合の伝票を取得(対応する伝票は検索範囲外からも取得)
     * 2回目のINSERTで、検索範囲内に仕入伝票だけがある場合の伝票を取得(対応する伝票は検索範囲外からも取得)
     * ※1 FULL JOINを使って1回のクエリでINSERTしようとするとタイムアウトになる
     * ※2 売上伝票だけでINSERT、仕入伝票だけでMERGEとすると、検索範囲外の対応伝票を拾えない
     *
     * @param string $createDateTime [WU_売掛照合].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkTable(string $createDateTime, array $criteria): int
    {
        //事前削除
        $this->deleteWorkTable($createDateTime);
        //INSERT1実行
        $this->insertWorkByCriteriaFirst($createDateTime, $criteria);
        //INSERT2実行
        $this->insertWorkByCriteriaSecond($createDateTime, $criteria);
        //行番号の更新
        return $this->updateWorkRowNumber($createDateTime);
    }

    /**
     * ワークテーブル事前削除
     *
     *
     * @param string $createDateTime [WU_売掛照合].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkTable(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [WU_売掛照合]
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
     * @param string $createDateTime [WU_売掛照合].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkByCriteriaFirst(string $createDateTime, array $criteria)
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
INSERT INTO [WU_売掛照合]
([作成日時]
,[AspitID]
,[企業CD]
,[店舗CD]
,[企業伝票番号]
,[売上日]
,[精算仕入日]
,[発注日]
,[出荷日]
,[店舗仕入単価設定区分]
,[売掛月度違いﾌﾗｸﾞ]
,[受注仕入先CD]
,[受注営業所CD]
,[受注仕入先名]
,[伝票区分]
,[伝票合計金額_売上伝票]
,[伝票合計金額_仕入伝票]
,[出荷税抜金額]
,[出荷消費税]
,[買掛税抜金額]
,[買掛消費税]
,[仕入先企業伝票番号]
)
SELECT
 :createDateTime AS [作成日時]
,:aspitId AS [AspitID]
,[S_売上伝票HF].[企業CD]
,[S_売上伝票HF].[店舗CD]
,[S_売上伝票HF].[企業伝票番号]
,[S_売上伝票HF].[売上日]
,[S_仕入伝票HF].[精算仕入日]
,[S_売上伝票HF].[発注日]
,[S_売上伝票HF].[出荷日]
,ISNULL(M_企業仕入先.店舗仕入単価設定区分, 0) AS 店舗仕入単価設定区分
,CASE WHEN [S_売上伝票HF].[仕入先CD] = [S_仕入伝票HF].[仕入先CD]
      AND LEFT(CONVERT(varchar, DATEADD(MONTH, (CASE WHEN [M_企業仕入先].[締日] >= RIGHT([S_売上伝票HF].[売上日],2) THEN 0 ELSE 1 END), [S_売上伝票HF].[売上日]), 111), 7)
      <>
      LEFT(CONVERT(varchar, DATEADD(MONTH, (CASE WHEN [M_企業仕入先].[締日] >= RIGHT([S_仕入伝票HF].[精算仕入日],2) THEN 0 ELSE 1 END), [S_仕入伝票HF].[精算仕入日]), 111), 7)
     THEN CASE WHEN __shiireDenpyoExists__ THEN 1 ELSE 2 END
     ELSE 0 END AS 売掛月度違いﾌﾗｸﾞ
,[S_売上伝票HF].[仕入先CD] AS 受注仕入先CD
,[S_売上伝票HF].[仕入先営業所CD] AS 受注営業所CD
,[M_仕入先].[仕入先略称] AS 受注仕入先名
,[S_売上伝票HF].[伝票区分]
,ISNULL([S_売上伝票HF].[伝票合計金額],0) AS 伝票合計金額_売上伝票
,ISNULL([S_仕入伝票HF].[伝票合計金額],0) AS 伝票合計金額_仕入伝票
,CASE WHEN [S_売上伝票HF].[伝票区分] = 1 THEN -1 ELSE 1
       END * (ISNULL([S_売上伝票HF].$denpyoKingaku,0) - ISNULL([S_売上伝票ｻﾌﾞHF].$denpyoUchizeiTax,0)) AS 出荷税抜金額
,CASE WHEN [S_売上伝票HF].[伝票区分] = 1 THEN -1 ELSE 1
       END * (ISNULL([S_売上伝票HF].$denpyoSotozeiTax,0) + ISNULL([S_売上伝票ｻﾌﾞHF].$denpyoUchizeiTax,0)) AS 出荷消費税
,CASE WHEN [S_仕入伝票HF].[伝票区分] = 1 THEN -1 ELSE 1
       END * (ISNULL([S_仕入伝票HF].$denpyoKingaku,0) - ISNULL([S_仕入伝票ｻﾌﾞHF].$denpyoUchizeiTax,0)) AS 買掛税抜金額
,CASE WHEN [S_仕入伝票HF].[伝票区分] = 1 THEN -1 ELSE 1
       END * (ISNULL([S_仕入伝票HF].$denpyoSotozeiTax,0) + ISNULL([S_仕入伝票ｻﾌﾞHF].$denpyoUchizeiTax,0)) AS 買掛消費税
,CASE WHEN ([S_売上伝票HF].[発注日]='' OR [S_売上伝票HF].[発注日] IS NULL) AND [S_売上伝票HF].[仕入先企業伝票番号]<>0
      THEN convert(varchar,[S_売上伝票HF].[仕入先企業伝票番号]) ELSE '' END AS 仕入先企業伝票番号

SQL;
        //---------------------------------------------------------
        // FROM句 帳合の時
        //---------------------------------------------------------
        if ($criteria['isChoai']) {
            $sql .= <<<SQL_PARTS
FROM
    [S_ﾄｰﾎｰ発注伝票付加情報HF] WITH(NOLOCK)
    LEFT JOIN [S_売上伝票HF] WITH(NOLOCK)
        ON [S_売上伝票HF].[企業CD] = [S_ﾄｰﾎｰ発注伝票付加情報HF].[企業CD]
        AND [S_売上伝票HF].[企業伝票番号] = [S_ﾄｰﾎｰ発注伝票付加情報HF].[企業伝票番号]
    LEFT JOIN [S_売上伝票ｻﾌﾞHF] WITH(NOLOCK)
        ON [S_売上伝票HF].[企業CD] = [S_売上伝票ｻﾌﾞHF].[企業CD]
        AND [S_売上伝票HF].[企業伝票番号] = [S_売上伝票ｻﾌﾞHF].[企業伝票番号]
    LEFT JOIN [S_仕入伝票HF] WITH(NOLOCK)
        ON [S_仕入伝票HF].[企業CD] = [S_売上伝票HF].[企業CD]
        AND [S_仕入伝票HF].[企業伝票番号] = [S_売上伝票HF].[企業伝票番号]
    LEFT JOIN [S_仕入伝票ｻﾌﾞHF] WITH(NOLOCK)
        ON [S_仕入伝票HF].[企業CD] = [S_仕入伝票ｻﾌﾞHF].[企業CD]
        AND [S_仕入伝票HF].[企業伝票番号] = [S_仕入伝票ｻﾌﾞHF].[企業伝票番号]
    LEFT JOIN [M_企業仕入先] WITH(NOLOCK)
        ON [M_企業仕入先].[企業CD] = [S_売上伝票HF].[企業CD]
        AND  [M_企業仕入先].[仕入先CD] = [S_売上伝票HF].[仕入先CD]
    LEFT JOIN [M_企業] WITH(NOLOCK)
        ON [M_企業].[企業CD] = [S_売上伝票HF].[企業CD]
    LEFT JOIN [M_仕入先] WITH(NOLOCK)
        ON [M_仕入先].[仕入先CD] = [S_売上伝票HF].[仕入先CD]
SQL_PARTS;
        }
        //---------------------------------------------------------
        // FROM句 帳合以外の時
        //---------------------------------------------------------
        else {
            $sql .= <<<SQL_PARTS

FROM
     [S_売上伝票HF] WITH(NOLOCK)
     LEFT JOIN [S_売上伝票ｻﾌﾞHF] WITH(NOLOCK)
        ON [S_売上伝票ｻﾌﾞHF].[企業CD] = [S_売上伝票HF].[企業CD]
        AND [S_売上伝票ｻﾌﾞHF].[企業伝票番号] = [S_売上伝票HF].[企業伝票番号]
     LEFT JOIN [S_仕入伝票HF] WITH(NOLOCK)
        ON [S_仕入伝票HF].[企業CD] = [S_売上伝票HF].[企業CD]
        AND [S_仕入伝票HF].[企業伝票番号] = [S_売上伝票HF].[企業伝票番号]
     LEFT JOIN [S_仕入伝票ｻﾌﾞHF] WITH(NOLOCK)
        ON [S_仕入伝票ｻﾌﾞHF].[企業CD] = [S_仕入伝票HF].[企業CD]
        AND [S_仕入伝票ｻﾌﾞHF].[企業伝票番号] = [S_仕入伝票HF].[企業伝票番号]
     LEFT JOIN [S_ﾄｰﾎｰ発注伝票付加情報HF] WITH(NOLOCK)
         ON [S_ﾄｰﾎｰ発注伝票付加情報HF].[企業CD] = [S_売上伝票HF].[企業CD]
         AND [S_ﾄｰﾎｰ発注伝票付加情報HF].[企業伝票番号] = [S_売上伝票HF].[企業伝票番号]
     LEFT JOIN [M_企業仕入先] WITH(NOLOCK)
         ON [M_企業仕入先].[企業CD]   = [S_売上伝票HF].[企業CD]
         AND [M_企業仕入先].[仕入先CD] = [S_売上伝票HF].[仕入先CD]
    LEFT JOIN [M_企業] WITH(NOLOCK)
        ON [M_企業].[企業CD] = [S_売上伝票HF].[企業CD]
     LEFT JOIN [M_仕入先] WITH(NOLOCK)
         ON [M_仕入先].[仕入先CD] = [S_売上伝票HF].[仕入先CD]
SQL_PARTS;
        }
        //---------------------------------------------------------
        // WHERE句の共通部分
        //---------------------------------------------------------
        $sql .= <<<SQL_PARTS
 WHERE
     [S_売上伝票HF].[支払区分] = 0
     AND [S_売上伝票HF].[企業CD] BETWEEN :kigyoCodeFrom AND :kigyoCodeTo


SQL_PARTS;
        $parameterInfoList = new ParameterInfoList();
        $aspitSession = $this->getAspitSession();
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());
        if (($criteria['kigyo']) == 0) {
            $parameterInfoList->addStrValue('kigyoCodeFrom', "0");
            $parameterInfoList->addStrValue('kigyoCodeTo', "99999999");
        } else {
            $parameterInfoList->addStrValue('kigyoCodeFrom', $criteria['kigyo']);
            $parameterInfoList->addStrValue('kigyoCodeTo', $criteria['kigyo']);
        }
        $search = '__shiireDenpyoExists__';
        switch ($criteria['searchConditions']) {
            case "1"://月度指定
                //全ての企業選択時
                if (($criteria['kigyo']) == 0) {
                    $replace = <<<PARTS
 [S_仕入伝票HF].[精算仕入日] BETWEEN :shiireTargetGetsudoFrom_1 AND :shiireTargetGetsudoTo_1
PARTS;
                    $parameterInfoList->addStrValue('shiireTargetGetsudoFrom_1', $criteria['targetGetsudo'] . '/00');
                    $parameterInfoList->addStrValue('shiireTargetGetsudoTo_1', $criteria['targetGetsudo'] . '/99');
                } else {
                    $replace = <<<PARTS
 [S_仕入伝票HF].[精算仕入日] BETWEEN LEFT(dbo.fn_GetGetsudoHanni2(:shiireTargetGetsudo_1, [M_企業仕入先].[締日], [M_企業].[月度ﾌﾗｸﾞ]), 10)
                               AND RIGHT(dbo.fn_GetGetsudoHanni2(:shiireTargetGetsudo_2, [M_企業仕入先].[締日], [M_企業].[月度ﾌﾗｸﾞ]), 10)
PARTS;
                    $parameterInfoList->addStrValue('shiireTargetGetsudo_1', $criteria['targetGetsudo']);
                    $parameterInfoList->addStrValue('shiireTargetGetsudo_2', $criteria['targetGetsudo']);
                }
                break;
            case "2"://単日指定
                $replace = <<<PARTS
 [S_仕入伝票HF].[精算仕入日] = :shiireTargetDateFrom_1
PARTS;
                $parameterInfoList->addStrValue('shiireTargetDateFrom_1', $criteria['targetDateFrom']);
                break;
            case "3"://範囲指定
                $replace = <<<PARTS
 [S_仕入伝票HF].[精算仕入日] BETWEEN :shiireTargetDateFrom_1  AND  :shiireTargetDateTo_1
PARTS;
                $parameterInfoList->addStrValue('shiireTargetDateFrom_1', $criteria['targetDateFrom']);
                $parameterInfoList->addStrValue('shiireTargetDateTo_1', $criteria['targetDateTo']);
                break;
            default:
                $replace = '';
        }
        $sql = str_replace($search, $replace, $sql);
        //--------------------
        //帳合のとき
        //--------------------
        if ($criteria['isChoai']) {
            $sql .= <<<SQL_PARTS
 AND ISNULL([S_ﾄｰﾎｰ発注伝票付加情報HF].[帳合仕入先CD], 0) = :logonShiiresakiCode
SQL_PARTS;
            $parameterInfoList->addStrValue('logonShiiresakiCode', $aspitSession->workComCode());
        }
        //--------------------
        //帳合以外のとき
        //--------------------
        if ($criteria['isChoai'] <> 1) {
            $sql .= <<<SQL_PARTS
 AND [S_売上伝票HF].[仕入先CD] = :logonShiiresakiCode
 AND ISNULL([S_ﾄｰﾎｰ発注伝票付加情報HF].[帳合仕入先CD], 0) = 0
 AND  (
     (:logonEigyoshoCode_1 = 0 AND [M_仕入先].[営業所無しユーザ全営業所操作フラグ] = 1 AND :eigyoshoCode_1 = 9999)
     OR
     (:logonEigyoshoCode_2 = 0 AND [M_仕入先].[営業所無しユーザ全営業所操作フラグ] = 1 AND [S_売上伝票HF].[仕入先営業所CD] = :eigyoshoCode_2)
     OR
     (:eigyoshoCode_3 = 9999 AND ([S_売上伝票HF].[仕入先営業所CD] = :logonEigyoshoCode_3 OR [M_企業仕入先].[ﾄｰﾎｰ発注グループ利用フラグ] = 1))
     OR
     (:logonEigyoshoCode_4 = :eigyoshoCode_4 AND [S_売上伝票HF].[仕入先営業所CD] = :logonEigyoshoCode_5)
     OR
     ([S_売上伝票HF].[仕入先営業所CD] = :eigyoshoCode_5 and [M_企業仕入先].[ﾄｰﾎｰ発注グループ利用フラグ] = 1)
 )

SQL_PARTS;
            $parameterInfoList->addStrValue('logonShiiresakiCode', $aspitSession->workComCode());
            $parameterInfoList->addStrValue('logonEigyoshoCode_1', $aspitSession->workBrcCode());
            $parameterInfoList->addStrValue('logonEigyoshoCode_2', $aspitSession->workBrcCode());
            $parameterInfoList->addStrValue('logonEigyoshoCode_3', $aspitSession->workBrcCode());
            $parameterInfoList->addStrValue('logonEigyoshoCode_4', $aspitSession->workBrcCode());
            $parameterInfoList->addStrValue('logonEigyoshoCode_5', $aspitSession->workBrcCode());
            $parameterInfoList->addStrValue('eigyoshoCode_1', $criteria['eigyosho']);
            $parameterInfoList->addStrValue('eigyoshoCode_2', $criteria['eigyosho']);
            $parameterInfoList->addStrValue('eigyoshoCode_3', $criteria['eigyosho']);
            $parameterInfoList->addStrValue('eigyoshoCode_4', $criteria['eigyosho']);
            $parameterInfoList->addStrValue('eigyoshoCode_5', $criteria['eigyosho']);
        }
        //--------------------
        //売上日
        //--------------------
        switch ($criteria['searchConditions']) {
            case "1"://月度指定
                //全ての企業選択時
                if (($criteria['kigyo']) == 0) {
                    $sql .= <<<SQL_PARTS
 AND [S_売上伝票HF].[売上日] BETWEEN :targetGetsudoFrom_1 AND :targetGetsudoTo_1
SQL_PARTS;
                    $parameterInfoList->addStrValue('targetGetsudoFrom_1', $criteria['targetGetsudo'] . '/00');
                    $parameterInfoList->addStrValue('targetGetsudoTo_1', $criteria['targetGetsudo'] . '/99');
                } else {
                    $sql .= <<<SQL_PARTS
 AND [S_売上伝票HF].[売上日] BETWEEN LEFT(dbo.fn_GetGetsudoHanni2(:targetGetsudo_1, [M_企業仕入先].[締日], [M_企業].[月度ﾌﾗｸﾞ]), 10)
                               AND RIGHT(dbo.fn_GetGetsudoHanni2(:targetGetsudo_2, [M_企業仕入先].[締日], [M_企業].[月度ﾌﾗｸﾞ]), 10)
SQL_PARTS;
                    $parameterInfoList->addStrValue('targetGetsudo_1', $criteria['targetGetsudo']);
                    $parameterInfoList->addStrValue('targetGetsudo_2', $criteria['targetGetsudo']);
                }
                break;
            case "2"://単日指定
                $sql .= <<<SQL_PARTS
 AND [S_売上伝票HF].[売上日] = :targetDateFrom_1
SQL_PARTS;
                $parameterInfoList->addStrValue('targetDateFrom_1', $criteria['targetDateFrom']);
                break;
            case "3"://範囲指定
                $sql .= <<<SQL_PARTS
 AND [S_売上伝票HF].[売上日] BETWEEN :targetDateFrom_1  AND  :targetDateTo_1
SQL_PARTS;
                $parameterInfoList->addStrValue('targetDateFrom_1', $criteria['targetDateFrom']);
                $parameterInfoList->addStrValue('targetDateTo_1', $criteria['targetDateTo']);
                break;
        }
        //--------------------
        //差額有りのみ
        //--------------------
        if ($criteria['difference_only']) {
            $sql .= <<<SQL_PARTS
 AND EXISTS
(SELECT 'X'
   FROM [S_違算伝票明細]
  WHERE [企業CD] = [S_売上伝票HF].[企業CD]
   AND [企業伝票番号] = [S_売上伝票HF].[企業伝票番号]
)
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
        $stmt->executeSql();
    }

    /**
     * 検索条件指定によるワークテーブル登録処理。
     *
     *
     * @param string $createDateTime [WU_売掛照合].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkByCriteriaSecond(string $createDateTime, array $criteria)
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
INSERT INTO [WU_売掛照合]
([作成日時]
,[AspitID]
,[企業CD]
,[店舗CD]
,[企業伝票番号]
,[売上日]
,[精算仕入日]
,[発注日]
,[出荷日]
,[店舗仕入単価設定区分]
,[売掛月度違いﾌﾗｸﾞ]
,[受注仕入先CD]
,[受注営業所CD]
,[受注仕入先名]
,[伝票区分]
,[伝票合計金額_売上伝票]
,[伝票合計金額_仕入伝票]
,[出荷税抜金額]
,[出荷消費税]
,[買掛税抜金額]
,[買掛消費税]
,[仕入先企業伝票番号]
)
SELECT
 :createDateTime_1 AS [作成日時]
,:aspitId_1 AS [AspitID]
,[S_仕入伝票HF].[企業CD]
,[S_仕入伝票HF].[店舗CD]
,[S_仕入伝票HF].[企業伝票番号]
,[S_売上伝票HF].[売上日]
,[S_仕入伝票HF].[精算仕入日]
,[S_売上伝票HF].[発注日] AS 発注日
,ISNULL([S_売上伝票HF].[出荷日],[S_仕入伝票HF].[仕入日]) AS 出荷日
,ISNULL(M_企業仕入先.店舗仕入単価設定区分, 0) AS 店舗仕入単価設定区分
,CASE WHEN [S_売上伝票HF].[仕入先CD] = [S_仕入伝票HF].[仕入先CD]
      AND LEFT(CONVERT(varchar, DATEADD(MONTH, (CASE WHEN [M_企業仕入先].[締日] >= RIGHT([S_売上伝票HF].[売上日],2) THEN 0 ELSE 1 END), [S_売上伝票HF].[売上日]), 111), 7)
      <>
      LEFT(CONVERT(varchar, DATEADD(MONTH, (CASE WHEN [M_企業仕入先].[締日] >= RIGHT([S_仕入伝票HF].[精算仕入日],2) THEN 0 ELSE 1 END), [S_仕入伝票HF].[精算仕入日]), 111), 7)
     THEN 3
     ELSE 0 END AS 売掛月度違いﾌﾗｸﾞ
,[S_仕入伝票HF].[仕入先CD] AS 受注仕入先CD
,[S_仕入伝票HF].[仕入先営業所CD] AS 受注営業所CD
,[M_仕入先].[仕入先略称] AS 受注仕入先名
,[S_仕入伝票HF].[伝票区分] AS 伝票区分
,ISNULL([S_売上伝票HF].[伝票合計金額],0) AS 伝票合計金額_売上伝票
,ISNULL([S_仕入伝票HF].[伝票合計金額],0) AS 伝票合計金額_仕入伝票
,CASE WHEN [S_売上伝票HF].[伝票区分] = 1 THEN -1 ELSE 1
       END * (ISNULL([S_売上伝票HF].$denpyoKingaku,0) - ISNULL([S_売上伝票ｻﾌﾞHF].$denpyoUchizeiTax,0)) AS 出荷税抜金額
,CASE WHEN [S_売上伝票HF].[伝票区分] = 1 THEN -1 ELSE 1
       END * (ISNULL([S_売上伝票HF].$denpyoSotozeiTax,0) + ISNULL([S_売上伝票ｻﾌﾞHF].$denpyoUchizeiTax,0)) AS 出荷消費税
,CASE WHEN [S_仕入伝票HF].[伝票区分] = 1 THEN -1 ELSE 1
       END * (ISNULL([S_仕入伝票HF].$denpyoKingaku,0) - ISNULL([S_仕入伝票ｻﾌﾞHF].$denpyoUchizeiTax,0)) AS 買掛税抜金額
,CASE WHEN [S_仕入伝票HF].[伝票区分] = 1 THEN -1 ELSE 1
       END * (ISNULL([S_仕入伝票HF].$denpyoSotozeiTax,0) + ISNULL([S_仕入伝票ｻﾌﾞHF].$denpyoUchizeiTax,0)) AS 買掛消費税
,CASE WHEN ([S_売上伝票HF].[発注日]='' OR [S_売上伝票HF].[発注日] IS NULL) AND [S_売上伝票HF].[仕入先企業伝票番号]<>0
      THEN convert(varchar,[S_売上伝票HF].[仕入先企業伝票番号]) ELSE '' END AS 仕入先企業伝票番号

SQL;
        //---------------------------------------------------------
        // FROM句 帳合の時
        //---------------------------------------------------------
        if ($criteria['isChoai']) {
            $sql .= <<<SQL_PARTS
FROM
    [S_ﾄｰﾎｰ発注伝票付加情報HF] WITH(NOLOCK)
    LEFT JOIN [S_仕入伝票HF] WITH(NOLOCK)
        ON [S_仕入伝票HF].[企業CD] = [S_ﾄｰﾎｰ発注伝票付加情報HF].[企業CD]
        AND [S_仕入伝票HF].[企業伝票番号] = [S_ﾄｰﾎｰ発注伝票付加情報HF].[企業伝票番号]
    LEFT JOIN [S_仕入伝票ｻﾌﾞHF] WITH(NOLOCK)
        ON [S_仕入伝票HF].[企業CD] = [S_仕入伝票ｻﾌﾞHF].[企業CD]
        AND [S_仕入伝票HF].[企業伝票番号] = [S_仕入伝票ｻﾌﾞHF].[企業伝票番号]
    LEFT JOIN [S_売上伝票HF] WITH(NOLOCK)
        ON [S_売上伝票HF].[企業CD] = [S_仕入伝票HF].[企業CD]
        AND [S_売上伝票HF].[企業伝票番号] = [S_仕入伝票HF].[企業伝票番号]
    LEFT JOIN [S_売上伝票ｻﾌﾞHF] WITH(NOLOCK)
        ON [S_売上伝票HF].[企業CD] = [S_売上伝票ｻﾌﾞHF].[企業CD]
        AND [S_売上伝票HF].[企業伝票番号] = [S_売上伝票ｻﾌﾞHF].[企業伝票番号]
    LEFT JOIN [M_企業仕入先] WITH(NOLOCK)
        ON [M_企業仕入先].[企業CD] = [S_仕入伝票HF].[企業CD]
        AND  [M_企業仕入先].[仕入先CD] = [S_仕入伝票HF].[仕入先CD]
    LEFT JOIN [M_企業] WITH(NOLOCK)
        ON [M_企業].[企業CD] = [S_仕入伝票HF].[企業CD]
    LEFT JOIN [M_仕入先] WITH(NOLOCK)
        ON [M_仕入先].[仕入先CD] = [S_仕入伝票HF].[仕入先CD]
SQL_PARTS;
        }
        //---------------------------------------------------------
        // FROM句 帳合以外の時
        //---------------------------------------------------------
        else {
            $sql .= <<<SQL_PARTS

FROM
     [S_仕入伝票HF] WITH(NOLOCK)
     LEFT JOIN [S_仕入伝票ｻﾌﾞHF] WITH(NOLOCK)
        ON [S_仕入伝票ｻﾌﾞHF].[企業CD] = [S_仕入伝票HF].[企業CD]
        AND [S_仕入伝票ｻﾌﾞHF].[企業伝票番号] = [S_仕入伝票HF].[企業伝票番号]
     LEFT JOIN [S_売上伝票HF] WITH(NOLOCK)
        ON [S_売上伝票HF].[企業CD] = [S_仕入伝票HF].[企業CD]
        AND [S_売上伝票HF].[企業伝票番号] = [S_仕入伝票HF].[企業伝票番号]
     LEFT JOIN [S_売上伝票ｻﾌﾞHF] WITH(NOLOCK)
        ON [S_売上伝票ｻﾌﾞHF].[企業CD] = [S_売上伝票HF].[企業CD]
        AND [S_売上伝票ｻﾌﾞHF].[企業伝票番号] = [S_売上伝票HF].[企業伝票番号]
     LEFT JOIN [S_ﾄｰﾎｰ発注伝票付加情報HF] WITH(NOLOCK)
         ON [S_ﾄｰﾎｰ発注伝票付加情報HF].[企業CD] = [S_仕入伝票HF].[企業CD]
         AND [S_ﾄｰﾎｰ発注伝票付加情報HF].[企業伝票番号] = [S_仕入伝票HF].[企業伝票番号]
     LEFT JOIN [M_企業仕入先] WITH(NOLOCK)
         ON [M_企業仕入先].[企業CD]   = [S_仕入伝票HF].[企業CD]
         AND [M_企業仕入先].[仕入先CD] = [S_仕入伝票HF].[仕入先CD]
    LEFT JOIN [M_企業] WITH(NOLOCK)
        ON [M_企業].[企業CD] = [S_仕入伝票HF].[企業CD]
     LEFT JOIN [M_仕入先] WITH(NOLOCK)
         ON [M_仕入先].[仕入先CD] = [S_仕入伝票HF].[仕入先CD]
SQL_PARTS;
        }
        //---------------------------------------------------------
        // WHERE句の共通部分
        //---------------------------------------------------------
        $sql .= <<<SQL_PARTS
 WHERE
     [S_仕入伝票HF].[支払区分] = 0
     AND ISNULL([S_仕入伝票HF].[伝票区分], 0) <> 2
     AND [S_仕入伝票HF].[企業CD] BETWEEN :kigyoCodeFrom AND :kigyoCodeTo
     AND NOT EXISTS(
        SELECT 'X'
          FROM [WU_売掛照合] WITH(NOLOCK)
         WHERE [WU_売掛照合].[企業CD] = [S_仕入伝票HF].[企業CD]
           AND [WU_売掛照合].[企業伝票番号] = [S_仕入伝票HF].[企業伝票番号]
           AND [WU_売掛照合].[作成日時] = :createDateTime_2
           AND [WU_売掛照合].[AspitID] = :aspitId_2
     )


SQL_PARTS;
        $parameterInfoList = new ParameterInfoList();
        $aspitSession = $this->getAspitSession();
        $parameterInfoList->addStrValue('createDateTime_1', $createDateTime);
        $parameterInfoList->addStrValue('createDateTime_2', $createDateTime);
        $parameterInfoList->addStrValue('aspitId_1', $this->getAspitID());
        $parameterInfoList->addStrValue('aspitId_2', $this->getAspitID());
        if (($criteria['kigyo']) == 0) {
            $parameterInfoList->addStrValue('kigyoCodeFrom', "0");
            $parameterInfoList->addStrValue('kigyoCodeTo', "99999999");
        } else {
            $parameterInfoList->addStrValue('kigyoCodeFrom', $criteria['kigyo']);
            $parameterInfoList->addStrValue('kigyoCodeTo', $criteria['kigyo']);
        }
        //--------------------
        //帳合のとき
        //--------------------
        if ($criteria['isChoai']) {
            $sql .= <<<SQL_PARTS
 AND ISNULL([S_ﾄｰﾎｰ発注伝票付加情報HF].[帳合仕入先CD], 0) = :logonShiiresakiCode
SQL_PARTS;
            $parameterInfoList->addStrValue('logonShiiresakiCode', $aspitSession->workComCode());
        }
        //--------------------
        //帳合以外のとき
        //--------------------
        if ($criteria['isChoai'] <> 1) {
            $sql .= <<<SQL_PARTS
 AND [S_仕入伝票HF].[仕入先CD] = :logonShiiresakiCode
 AND ISNULL([S_ﾄｰﾎｰ発注伝票付加情報HF].[帳合仕入先CD], 0) = 0
 AND  (
     (:logonEigyoshoCode_1 = 0 AND [M_仕入先].[営業所無しユーザ全営業所操作フラグ] = 1 AND :eigyoshoCode_1 = 9999)
     OR
     (:logonEigyoshoCode_2 = 0 AND [M_仕入先].[営業所無しユーザ全営業所操作フラグ] = 1 AND [S_仕入伝票HF].[仕入先営業所CD] = :eigyoshoCode_2)
     OR
     (:eigyoshoCode_3 = 9999 AND ([S_仕入伝票HF].[仕入先営業所CD] = :logonEigyoshoCode_3 OR [M_企業仕入先].[ﾄｰﾎｰ発注グループ利用フラグ] = 1))
     OR
     (:logonEigyoshoCode_4 = :eigyoshoCode_4 AND [S_仕入伝票HF].[仕入先営業所CD] = :logonEigyoshoCode_5)
     OR
     ([S_仕入伝票HF].[仕入先営業所CD] = :eigyoshoCode_5 and [M_企業仕入先].[ﾄｰﾎｰ発注グループ利用フラグ] = 1)
 )

SQL_PARTS;
            $parameterInfoList->addStrValue('logonShiiresakiCode', $aspitSession->workComCode());
            $parameterInfoList->addStrValue('logonEigyoshoCode_1', $aspitSession->workBrcCode());
            $parameterInfoList->addStrValue('logonEigyoshoCode_2', $aspitSession->workBrcCode());
            $parameterInfoList->addStrValue('logonEigyoshoCode_3', $aspitSession->workBrcCode());
            $parameterInfoList->addStrValue('logonEigyoshoCode_4', $aspitSession->workBrcCode());
            $parameterInfoList->addStrValue('logonEigyoshoCode_5', $aspitSession->workBrcCode());
            $parameterInfoList->addStrValue('eigyoshoCode_1', $criteria['eigyosho']);
            $parameterInfoList->addStrValue('eigyoshoCode_2', $criteria['eigyosho']);
            $parameterInfoList->addStrValue('eigyoshoCode_3', $criteria['eigyosho']);
            $parameterInfoList->addStrValue('eigyoshoCode_4', $criteria['eigyosho']);
            $parameterInfoList->addStrValue('eigyoshoCode_5', $criteria['eigyosho']);
        }
        //--------------------
        //売上日
        //--------------------
        switch ($criteria['searchConditions']) {
            case "1"://月度指定
                //全ての企業選択時
                if (($criteria['kigyo']) == 0) {
                    $sql .= <<<SQL_PARTS
 AND [S_仕入伝票HF].[精算仕入日] BETWEEN :targetGetsudoFrom_1 AND :targetGetsudoTo_1
SQL_PARTS;
                    $parameterInfoList->addStrValue('targetGetsudoFrom_1', $criteria['targetGetsudo'] . '/00');
                    $parameterInfoList->addStrValue('targetGetsudoTo_1', $criteria['targetGetsudo'] . '/99');
                } else {
                    $sql .= <<<SQL_PARTS
 AND [S_仕入伝票HF].[精算仕入日] BETWEEN LEFT(dbo.fn_GetGetsudoHanni2(:targetGetsudo_1, [M_企業仕入先].[締日], [M_企業].[月度ﾌﾗｸﾞ]), 10)
                               AND RIGHT(dbo.fn_GetGetsudoHanni2(:targetGetsudo_2, [M_企業仕入先].[締日], [M_企業].[月度ﾌﾗｸﾞ]), 10)
SQL_PARTS;
                    $parameterInfoList->addStrValue('targetGetsudo_1', $criteria['targetGetsudo']);
                    $parameterInfoList->addStrValue('targetGetsudo_2', $criteria['targetGetsudo']);
                }
                break;
            case "2"://単日指定
                $sql .= <<<SQL_PARTS
 AND [S_仕入伝票HF].[精算仕入日] = :targetDateFrom_1
SQL_PARTS;
                $parameterInfoList->addStrValue('targetDateFrom_1', $criteria['targetDateFrom']);
                break;
            case "3"://範囲指定
                $sql .= <<<SQL_PARTS
 AND [S_仕入伝票HF].[精算仕入日] BETWEEN :targetDateFrom_1  AND  :targetDateTo_1
SQL_PARTS;
                $parameterInfoList->addStrValue('targetDateFrom_1', $criteria['targetDateFrom']);
                $parameterInfoList->addStrValue('targetDateTo_1', $criteria['targetDateTo']);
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

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        $stmt->executeSql();
    }

    /**
     * ワークテーブルの行番号更新処理。
     *
     * @param string $createDateTime [WU_売掛照合].[作成日時]
     * @return int UPDATE件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkRowNumber(string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WU_売掛照合] SET
 [企業略称] = [WU].[企業略称]
,[店舗名称] = [WU].[店舗名称]
,[受注営業所名] = [WU].[受注営業所名]
,[出荷税抜金額] = [WU].[出荷税抜金額]
,[出荷消費税] = [WU].[出荷消費税]
,[買掛税抜金額] = [WU].[買掛税抜金額]
,[買掛消費税] = [WU].[買掛消費税]
,[差異税抜金額] = [WU].[出荷税抜金額] - [WU].[買掛税抜金額]
,[差異消費税] = [WU].[出荷消費税] - [WU].[買掛消費税]
,[行番号] = [WU].[行番号]
 FROM
(SELECT
 [WU_売掛照合].[作成日時]
,[WU_売掛照合].[AspitID]
,[WU_売掛照合].[企業CD]
,[M_企業].[企業略称]
,[M_店舗].[店舗名称]
,ISNULL([M_仕入先営業所].[営業所略称],'') AS 受注営業所名
,CASE WHEN [売掛月度違いﾌﾗｸﾞ] = 3 THEN 0 ELSE [出荷税抜金額] END AS 出荷税抜金額
,CASE WHEN [売掛月度違いﾌﾗｸﾞ] = 3 THEN 0 ELSE [出荷消費税] END AS 出荷消費税
,CASE WHEN [売掛月度違いﾌﾗｸﾞ] = 2 THEN 0 ELSE [買掛税抜金額] END AS 買掛税抜金額
,CASE WHEN [売掛月度違いﾌﾗｸﾞ] = 2 THEN 0 ELSE [買掛消費税] END AS 買掛消費税
,[WU_売掛照合].[企業伝票番号]
,ROW_NUMBER() OVER (ORDER BY CASE WHEN [売掛月度違いﾌﾗｸﾞ] = 2 THEN [精算仕入日] ELSE ISNULL([売上日],[精算仕入日]) END, [WU_売掛照合].[店舗CD], [WU_売掛照合].[企業伝票番号]) AS 行番号
 FROM [WU_売掛照合] WITH(NOLOCK)
 LEFT JOIN [M_企業] WITH(NOLOCK)
 ON [M_企業].[企業CD] = [WU_売掛照合].[企業CD]
 LEFT JOIN [M_店舗] WITH(NOLOCK)
 ON [M_店舗].[企業CD] = [WU_売掛照合].[企業CD]
 AND [M_店舗].[店舗CD] = [WU_売掛照合].[店舗CD]
 LEFT JOIN [M_仕入先営業所] WITH(NOLOCK)
 ON [M_仕入先営業所].[仕入先CD] = [WU_売掛照合].[受注仕入先CD]
 AND [M_仕入先営業所].[営業所CD] = [WU_売掛照合].[受注営業所CD]
 WHERE [WU_売掛照合].[作成日時] = :createDateTime
 AND [WU_売掛照合].[AspitID] = :aspitId
) AS [WU]
 WHERE [WU].[作成日時] = [WU_売掛照合].[作成日時]
 AND [WU].[AspitID] = [WU_売掛照合].[AspitID]
 AND [WU].[企業CD] = [WU_売掛照合].[企業CD]
 AND [WU].[企業伝票番号] = [WU_売掛照合].[企業伝票番号]


SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        return $stmt->executeSql();
    }

    /**
     * [WU_売掛照合]レコード取得処理（ページネーションあり）。
     *
     *
     * @param string     $createDateTime [WU_売掛照合].[作成日時]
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
 FROM [WU_売掛照合] WITH(NOLOCK)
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
,[企業CD]
,[企業略称]
,[店舗CD]
,[店舗名称]
,[企業伝票番号]
,[売上日]
,[精算仕入日]
,[発注日]
,[出荷日]
,[店舗仕入単価設定区分]
,[売掛月度違いﾌﾗｸﾞ]
,[受注仕入先CD]
,[受注営業所CD]
,[受注仕入先名]
,[受注営業所名]
,[伝票区分]
,[伝票合計金額_売上伝票]
,[伝票合計金額_仕入伝票]
,[出荷税抜金額]
,[出荷消費税]
,[買掛税抜金額]
,[買掛消費税]
,[差異税抜金額]
,[差異消費税]
,[仕入先企業伝票番号]
,[行番号]
,(
    SELECT SUM (売掛照合.[差異税抜金額]) + SUM(売掛照合.[差異消費税])
      FROM [WU_売掛照合] AS 売掛照合
     WHERE 売掛照合.[行番号] <= [WU_売掛照合].[行番号]
       AND 売掛照合.[作成日時] = :createDateTime_1
       AND 売掛照合.[AspitID] = :aspitId_1
) AS 差異累計金額_本部
,CASE WHEN [店舗仕入単価設定区分] <> 1
      THEN (SELECT SUM (売掛照合.[差異税抜金額]) + SUM(売掛照合.[差異消費税])
              FROM [WU_売掛照合] AS 売掛照合
             WHERE 売掛照合.[行番号] <= [WU_売掛照合].[行番号]
               AND 売掛照合.[作成日時] = :createDateTime_2
               AND 売掛照合.[AspitID] = :aspitId_2
               AND 売掛照合.[店舗仕入単価設定区分] <> 1)
       END AS 差異累計金額_店舗
 FROM [WU_売掛照合] WITH(NOLOCK)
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
        $data = $stmt->selectArrayData();

        $pagingData->data = $data;

        return $pagingData;
    }
    //endregion

    //region 売掛照合明細レイヤ表示用メソッド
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
SELECT [WU_売掛照合].[売上日]
     , [WU_売掛照合].[精算仕入日]
     , [WU_売掛照合].[出荷日]
     , [WU_売掛照合].[発注日]
     , [WU_売掛照合].[企業CD]
     , [WU_売掛照合].[企業略称]
     , [WU_売掛照合].[店舗CD]
     , [WU_売掛照合].[店舗名称]
     , [WU_売掛照合].[企業伝票番号]
     , [WU_売掛照合].[店舗仕入単価設定区分]
     , [WU_売掛照合].[受注仕入先CD]
     , [WU_売掛照合].[受注仕入先名]
     , [WU_売掛照合].[受注営業所CD]
     , [WU_売掛照合].[受注営業所名]
     , [WU_売掛照合].[差異税抜金額]
     , [WU_売掛照合].[差異消費税]
     , [M_企業仕入先].[伝票制御区分]
     , CASE WHEN 売上日<= Max([S_買掛締F].[買掛締年月日]) THEN 1 ELSE 0 END 買掛締ﾌﾗｸﾞ
  FROM [WU_売掛照合] WITH(NOLOCK)
 INNER JOIN [M_企業仕入先] WITH(NOLOCK)
         ON [WU_売掛照合].[企業CD] = [M_企業仕入先].[企業CD]
        AND [WU_売掛照合].[受注仕入先CD] = [M_企業仕入先].[仕入先CD]
  LEFT JOIN [S_買掛締F] WITH(NOLOCK)
         ON [M_企業仕入先].[企業CD] = [S_買掛締F].[企業CD]
        AND [M_企業仕入先].[仕入先CD] = [S_買掛締F].[仕入先CD]
 WHERE [WU_売掛照合].[作成日時] = :createDateTime
   AND [WU_売掛照合].[AspitID] = :aspitId
   AND [WU_売掛照合].[行番号] = :rowNumber
 GROUP BY [WU_売掛照合].[売上日]
        , [WU_売掛照合].[精算仕入日]
        , [WU_売掛照合].[出荷日]
        , [WU_売掛照合].[発注日]
        , [WU_売掛照合].[企業CD]
        , [WU_売掛照合].[企業略称]
        , [WU_売掛照合].[店舗CD]
        , [WU_売掛照合].[店舗名称]
        , [WU_売掛照合].[企業伝票番号]
        , [WU_売掛照合].[店舗仕入単価設定区分]
        , [WU_売掛照合].[受注仕入先CD]
        , [WU_売掛照合].[受注仕入先名]
        , [WU_売掛照合].[受注営業所CD]
        , [WU_売掛照合].[受注営業所名]
        , [WU_売掛照合].[差異税抜金額]
        , [WU_売掛照合].[差異消費税]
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
SELECT *
     , 出荷金額 - 買掛金額 差異金額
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

        //SQL構築[S_売上伝票HF]
        $sql = <<<SQL
SELECT [更新日付]
  FROM [S_売上伝票HF]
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
     * [S_売上伝票MF] の登録処理
     *
     * @param string $kigyoCode      企業CD
     * @param string $denpyoNumber   伝票番号
     * @param string $updateDateTime 更新日時
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertUriageDenpyoMF(string $kigyoCode, string $denpyoNumber, string $updateDateTime): int
    {
        //SQL構築（DELETE）
        $sql = <<<SQL
DELETE FROM [S_売上伝票MF]
 WHERE [企業CD] = :kigyoCode
   AND [企業伝票番号]  = :denpyoNumber
SQL;
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $kigyoCode);
        $stmt->bindStrValue('denpyoNumber', $denpyoNumber);
        $stmt->executeSql();

        //SQL構築（INSERT）
        $sql = <<<SQL
INSERT INTO [S_売上伝票MF]
( [企業CD]
, [企業伝票番号]
, [行番号]
, [企業食材CD]
, [業者食材CD]
, [発注数量]
, [出荷数量]
, [売上数量]
, [店舗売上単価]
, [店舗売上金額]
, [売上単価]
, [売上金額]
, [ﾕｰｻﾞID]
, [更新日付]
, [消費税区分]
, [消費税率区分]
, [税抜単価]
, [店舗税抜単価]
, [単価消費税]
, [店舗単価消費税])
SELECT [企業CD]
     , [企業伝票番号]
     , [行番号]
     , [企業食材CD]
     , [業者食材CD]
     , [発注数量]
     , [仕入数量]
     , [仕入数量]
     , [店舗仕入単価]
     , [店舗仕入金額]
     , [仕入単価]
     , [仕入金額]
     , :userID
     , :updateDateTime
     , [消費税区分]
     , [消費税率区分]
     , [税抜単価]
     , [店舗税抜単価]
     , [単価消費税]
     , [店舗単価消費税]
  FROM [S_仕入伝票MF] WITH(NOLOCK)
 WHERE 企業CD = :kigyoCode
   AND 企業伝票番号= :denpyoNumber
SQL;
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userID', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('denpyoNumber', $denpyoNumber);
        return $stmt->executeSql();
    }

    /**
     * [S_売上伝票HF]の更新処理
     *
     * @param string $kigyoCode      企業CD
     * @param string $denpyoNumber   伝票番号
     * @param string $updateDateTime 更新日時
     * @return int 更新件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateUriageDenpyoHF(string $kigyoCode, string $denpyoNumber, string $updateDateTime): int
    {
        //SQL作成
        $sql = <<<SQL
UPDATE [S_売上伝票HF]
   SET [売上日] = [S_仕入伝票HF].[精算仕入日]
     , [店舗伝票合計金額] = [S_仕入伝票HF].[店舗伝票合計金額]
     , [店舗伝票外税対象金額] = [S_仕入伝票HF].[店舗伝票外税対象金額]
     , [店舗伝票外税消費税金額] = [S_仕入伝票HF].[店舗伝票外税消費税金額]
     , [伝票合計金額] = [S_仕入伝票HF].[伝票合計金額]
     , [伝票外税対象金額] = [S_仕入伝票HF].[伝票外税対象金額]
     , [伝票外税消費税金額] = [S_仕入伝票HF].[伝票外税消費税金額]
     , [ﾕｰｻﾞID] = :userID
     , [更新日付] = :updateDateTime
     , [返品元年月] = [S_仕入伝票HF].[返品元年月]
     , [旧税率ﾌﾗｸﾞ] = [S_仕入伝票HF].[旧税率ﾌﾗｸﾞ]
     , [店舗伝票外税対象金額_標準税率対象] = [S_仕入伝票HF].[店舗伝票外税対象金額_標準税率対象]
     , [店舗伝票外税対象金額_軽減税率対象] = [S_仕入伝票HF].[店舗伝票外税対象金額_軽減税率対象]
     , [店舗伝票外税消費税金額_標準税率対象] = [S_仕入伝票HF].[店舗伝票外税消費税金額_標準税率対象]
     , [店舗伝票外税消費税金額_軽減税率対象] = [S_仕入伝票HF].[店舗伝票外税消費税金額_軽減税率対象]
     , [伝票外税対象金額_標準税率対象] = [S_仕入伝票HF].[伝票外税対象金額_標準税率対象]
     , [伝票外税対象金額_軽減税率対象] = [S_仕入伝票HF].[伝票外税対象金額_軽減税率対象]
     , [伝票外税消費税金額_標準税率対象] = [S_仕入伝票HF].[伝票外税消費税金額_標準税率対象]
     , [伝票外税消費税金額_軽減税率対象] = [S_仕入伝票HF].[伝票外税消費税金額_軽減税率対象]
  FROM [S_仕入伝票HF] WITH(NOLOCK)
 WHERE [S_仕入伝票HF].[企業CD] = [S_売上伝票HF]. [企業CD]
   AND [S_仕入伝票HF].[企業伝票番号] = [S_売上伝票HF].[企業伝票番号]
   AND [S_売上伝票HF].[企業CD] = :kigyoCode
   AND [S_売上伝票HF].[企業伝票番号] = :denpyoNumber
SQL;
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userID', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('denpyoNumber', $denpyoNumber);
        return $stmt->executeSql();
    }

    /**
     * [S_売上伝票ｻﾌﾞHF]の更新処理
     *
     * @param string $kigyoCode      企業CD
     * @param string $denpyoNumber   伝票番号
     * @param string $updateDateTime 更新日時
     * @return int 更新件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateUriageDenpyoSubHF(string $kigyoCode, string $denpyoNumber, string $updateDateTime): int
    {
        //SQL作成
        $sql = <<<SQL
UPDATE [S_売上伝票ｻﾌﾞHF]
   SET [配送ﾊﾟﾀｰﾝCD] = [S_仕入伝票ｻﾌﾞHF].[配送ﾊﾟﾀｰﾝCD]
     , [消費税率] = [S_仕入伝票ｻﾌﾞHF].[消費税率]
     , [伝票内税消費税金額] = [S_仕入伝票ｻﾌﾞHF].[伝票内税消費税金額]
     , [店舗伝票内税消費税金額] = [S_仕入伝票ｻﾌﾞHF].[店舗伝票内税消費税金額]
     , [ﾕｰｻﾞID] = :userID
     , [更新日付] = :updateDateTime
     , [消費税率_軽減] = [S_仕入伝票ｻﾌﾞHF].[消費税率_軽減]
     , [店舗伝票内税対象金額] = [S_仕入伝票ｻﾌﾞHF].[店舗伝票内税対象金額]
     , [店舗伝票内税対象金額_標準税率対象] = [S_仕入伝票ｻﾌﾞHF].[店舗伝票内税対象金額_標準税率対象]
     , [店舗伝票内税対象金額_軽減税率対象] = [S_仕入伝票ｻﾌﾞHF].[店舗伝票内税対象金額_軽減税率対象]
     , [店舗伝票内税消費税金額_標準税率対象] = [S_仕入伝票ｻﾌﾞHF].[店舗伝票内税消費税金額_標準税率対象]
     , [店舗伝票内税消費税金額_軽減税率対象] = [S_仕入伝票ｻﾌﾞHF].[店舗伝票内税消費税金額_軽減税率対象]
     , [伝票内税対象金額] = [S_仕入伝票ｻﾌﾞHF].[伝票内税対象金額]
     , [伝票内税対象金額_標準税率対象] = [S_仕入伝票ｻﾌﾞHF].[伝票内税対象金額_標準税率対象]
     , [伝票内税対象金額_軽減税率対象] = [S_仕入伝票ｻﾌﾞHF].[伝票内税対象金額_軽減税率対象]
     , [伝票内税消費税金額_標準税率対象] = [S_仕入伝票ｻﾌﾞHF].[伝票内税消費税金額_標準税率対象]
     , [伝票内税消費税金額_軽減税率対象] = [S_仕入伝票ｻﾌﾞHF].[伝票内税消費税金額_軽減税率対象]
     , [伝票非課税対象金額] = [S_仕入伝票ｻﾌﾞHF].[伝票非課税対象金額]
     , [店舗伝票非課税対象金額] = [S_仕入伝票ｻﾌﾞHF].[店舗伝票非課税対象金額]
  FROM [S_仕入伝票ｻﾌﾞHF] WITH(NOLOCK)
 WHERE [S_仕入伝票ｻﾌﾞHF].[企業CD] = [S_売上伝票ｻﾌﾞHF]. [企業CD]
   AND [S_仕入伝票ｻﾌﾞHF].[企業伝票番号] = [S_売上伝票ｻﾌﾞHF].[企業伝票番号]
   AND [S_売上伝票ｻﾌﾞHF].[企業CD] = :kigyoCode
   AND [S_売上伝票ｻﾌﾞHF].[企業伝票番号] = :denpyoNumber
SQL;
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userID', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('denpyoNumber', $denpyoNumber);
        return $stmt->executeSql();
    }

    /**
     * [S_入出荷予定伝票MF] の更新処理
     *
     * @param string $kigyoCode      企業CD
     * @param string $denpyoNumber   伝票番号
     * @param string $updateDateTime 更新日時
     * @return int 更新件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateNyushukkaYoteiDenpyoMF(string $kigyoCode, string $denpyoNumber, string $updateDateTime): int
    {
        //SQL作成
        $sql = <<<SQL
UPDATE [S_入出荷予定伝票MF]
   SET [出荷数量] = [S_仕入伝票MF].[仕入数量]
     , [仕入数量] = [S_仕入伝票MF].[仕入数量]
     , [店舗仕入単価] = [S_仕入伝票MF].[店舗仕入単価]
     , [店舗仕入金額] = [S_仕入伝票MF].[店舗仕入金額]
     , [仕入単価] = [S_仕入伝票MF].[仕入単価]
     , [仕入金額] = [S_仕入伝票MF].[仕入金額]
     , [ﾕｰｻﾞID] = :userID
     , [更新日付] = :updateDateTime
     , [消費税区分] = [S_仕入伝票MF].[消費税区分]
     , [消費税率区分] = [S_仕入伝票MF].[消費税率区分]
     , [税抜単価] = [S_仕入伝票MF].[税抜単価]
     , [店舗税抜単価] = [S_仕入伝票MF].[店舗税抜単価]
     , [単価消費税] = [S_仕入伝票MF].[単価消費税]
     , [店舗単価消費税] = [S_仕入伝票MF].[店舗単価消費税]
  FROM [S_入出荷予定伝票MF]
  LEFT JOIN [S_仕入伝票MF] WITH(NOLOCK)
         ON [S_入出荷予定伝票MF].[企業CD] = [S_仕入伝票MF].[企業CD]
        AND [S_入出荷予定伝票MF].[企業伝票番号] = [S_仕入伝票MF].[企業伝票番号]
        AND [S_入出荷予定伝票MF].[行番号] = [S_仕入伝票MF].[行番号]
 WHERE [S_入出荷予定伝票MF].[企業CD] = :kigyoCode
   AND [S_入出荷予定伝票MF].[企業伝票番号] = :denpyoNumber
SQL;
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userID', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('denpyoNumber', $denpyoNumber);
        return $stmt->executeSql();
    }

    /**
     * [S_入出荷予定伝票HF]の更新処理
     *
     * @param string $kigyoCode      企業CD
     * @param string $denpyoNumber   伝票番号
     * @param string $updateDateTime 更新日時
     * @return int 更新件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateNyushukkaYoteiDenpyoHF(string $kigyoCode, string $denpyoNumber, string $updateDateTime): int
    {
        //SQL作成
        $sql = <<<SQL
UPDATE [S_入出荷予定伝票HF]
   SET [精算仕入日] = [S_仕入伝票HF].[精算仕入日]
     , [店舗伝票合計金額] = [S_仕入伝票HF].[店舗伝票合計金額]
     , [店舗伝票外税対象金額] = [S_仕入伝票HF].[店舗伝票外税対象金額]
     , [店舗伝票外税消費税金額] = [S_仕入伝票HF].[店舗伝票外税消費税金額]
     , [伝票合計金額] = [S_仕入伝票HF].[伝票合計金額]
     , [伝票外税対象金額] = [S_仕入伝票HF].[伝票外税対象金額]
     , [伝票外税消費税金額] = [S_仕入伝票HF].[伝票外税消費税金額]
     , [ﾕｰｻﾞID] = :userID
     , [更新日付] = :updateDateTime
     , [返品元年月] = [S_仕入伝票HF].[返品元年月]
     , [旧税率ﾌﾗｸﾞ] = [S_仕入伝票HF].[旧税率ﾌﾗｸﾞ]
     , [店舗伝票外税対象金額_標準税率対象] = [S_仕入伝票HF].[店舗伝票外税対象金額_標準税率対象]
     , [店舗伝票外税対象金額_軽減税率対象] = [S_仕入伝票HF].[店舗伝票外税対象金額_軽減税率対象]
     , [店舗伝票外税消費税金額_標準税率対象] = [S_仕入伝票HF].[店舗伝票外税消費税金額_標準税率対象]
     , [店舗伝票外税消費税金額_軽減税率対象] = [S_仕入伝票HF].[店舗伝票外税消費税金額_軽減税率対象]
     , [伝票外税対象金額_標準税率対象] = [S_仕入伝票HF].[伝票外税対象金額_標準税率対象]
     , [伝票外税対象金額_軽減税率対象] = [S_仕入伝票HF].[伝票外税対象金額_軽減税率対象]
     , [伝票外税消費税金額_標準税率対象] = [S_仕入伝票HF].[伝票外税消費税金額_標準税率対象]
     , [伝票外税消費税金額_軽減税率対象] = [S_仕入伝票HF].[伝票外税消費税金額_軽減税率対象]
  FROM [S_仕入伝票HF] WITH(NOLOCK)
 WHERE [S_仕入伝票HF].[企業CD] = [S_入出荷予定伝票HF]. [企業CD]
   AND [S_仕入伝票HF].[企業伝票番号] = [S_入出荷予定伝票HF].[企業伝票番号]
   AND [S_入出荷予定伝票HF].[企業CD] = :kigyoCode
   AND [S_入出荷予定伝票HF].[企業伝票番号] = :denpyoNumber
SQL;
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userID', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('denpyoNumber', $denpyoNumber);
        return $stmt->executeSql();
    }

    /**
     * [S_入出荷予定伝票ｻﾌﾞHF]の更新処理
     *
     * @param string $kigyoCode    企業CD
     * @param string $denpyoNumber 伝票番号
     * @return int 更新件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateNyushukkaYoteiDenpyoSubHF(string $kigyoCode, string $denpyoNumber): int
    {
        //SQL作成
        $sql = <<<SQL
UPDATE [S_入出荷予定伝票ｻﾌﾞHF]
   SET [配送ﾊﾟﾀｰﾝCD] = [S_仕入伝票ｻﾌﾞHF].[配送ﾊﾟﾀｰﾝCD]
     , [消費税率] = [S_仕入伝票ｻﾌﾞHF].[消費税率]
     , [伝票内税消費税金額] = [S_仕入伝票ｻﾌﾞHF].[伝票内税消費税金額]
     , [店舗伝票内税消費税金額] = [S_仕入伝票ｻﾌﾞHF].[店舗伝票内税消費税金額]
     , [ﾕｰｻﾞID] = [S_仕入伝票ｻﾌﾞHF].[ﾕｰｻﾞID]
     , [更新日付] = [S_仕入伝票ｻﾌﾞHF].[更新日付]
     , [消費税率_軽減] = [S_仕入伝票ｻﾌﾞHF].[消費税率_軽減]
     , [店舗伝票内税対象金額] = [S_仕入伝票ｻﾌﾞHF].[店舗伝票内税対象金額]
     , [店舗伝票内税対象金額_標準税率対象] = [S_仕入伝票ｻﾌﾞHF].[店舗伝票内税対象金額_標準税率対象]
     , [店舗伝票内税対象金額_軽減税率対象] = [S_仕入伝票ｻﾌﾞHF].[店舗伝票内税対象金額_軽減税率対象]
     , [店舗伝票内税消費税金額_標準税率対象] = [S_仕入伝票ｻﾌﾞHF].[店舗伝票内税消費税金額_標準税率対象]
     , [店舗伝票内税消費税金額_軽減税率対象] = [S_仕入伝票ｻﾌﾞHF].[店舗伝票内税消費税金額_軽減税率対象]
     , [伝票内税対象金額] = [S_仕入伝票ｻﾌﾞHF].[伝票内税対象金額]
     , [伝票内税対象金額_標準税率対象] = [S_仕入伝票ｻﾌﾞHF].[伝票内税対象金額_標準税率対象]
     , [伝票内税対象金額_軽減税率対象] = [S_仕入伝票ｻﾌﾞHF].[伝票内税対象金額_軽減税率対象]
     , [伝票内税消費税金額_標準税率対象] = [S_仕入伝票ｻﾌﾞHF].[伝票内税消費税金額_標準税率対象]
     , [伝票内税消費税金額_軽減税率対象] = [S_仕入伝票ｻﾌﾞHF].[伝票内税消費税金額_軽減税率対象]
     , [伝票非課税対象金額] = [S_仕入伝票ｻﾌﾞHF].[伝票非課税対象金額]
     , [店舗伝票非課税対象金額] = [S_仕入伝票ｻﾌﾞHF].[店舗伝票非課税対象金額]
  FROM [S_仕入伝票ｻﾌﾞHF] WITH(NOLOCK)
 WHERE [S_仕入伝票ｻﾌﾞHF].[企業CD] = [S_入出荷予定伝票ｻﾌﾞHF]. [企業CD]
   AND [S_仕入伝票ｻﾌﾞHF].[企業伝票番号] = [S_入出荷予定伝票ｻﾌﾞHF].[企業伝票番号]
   AND [S_入出荷予定伝票ｻﾌﾞHF].[企業CD] = :kigyoCode
   AND [S_入出荷予定伝票ｻﾌﾞHF].[企業伝票番号] = :denpyoNumber
SQL;
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('denpyoNumber', $denpyoNumber);
        return $stmt->executeSql();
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

    /**
     * ストアド [PJ_売上伝票更新] の実行処理
     *
     * @param string $kigyoCode    企業CD
     * @param string $denpyoNumber 伝票番号
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function executePJUriageDenpyoUpdate(string $kigyoCode, string $denpyoNumber)
    {
        //[PJ_売上伝票更新] 企業CD, 企業伝票番号
        $sql = 'EXECUTE [dbo].[PJ_売上伝票更新] :kigyoCD, :kigyoDenpyoNo';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCD', $kigyoCode);
        $stmt->bindIntValue('kigyoDenpyoNo', $denpyoNumber);
        //ストアドプロシージャの実行
        $stmt->executeProcedure('PJ_売上伝票更新');
    }
    //endregion
}
