<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;

/**
 * 「食材マスタ削除条件設定」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 22.6.1   V2A9-104 食材マスタ自動削除プログラム構築（s-859） by 横尾
 */
class Tmfm30Dao extends BaseAspitFoodDao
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

    //region データ取得

    /**
     * 企業リストボックスの要素を抽出する。
     *
     * @return array 抽出データリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectKigyoDataList(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
M_企業.企業CD
,M_企業.企業略称
 FROM M_企業修正 WITH(NOLOCK)
INNER JOIN M_企業 WITH(NOLOCK)
 ON M_企業.企業CD=M_企業修正.企業CD
 WHERE M_企業修正.不要食材削除フラグ=1
 ORDER BY
M_企業修正.企業CD ASC
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //データ抽出
        $result = $stmt->selectKeyValueData();
        $stmt = NULL;
        return $result;
    }

    /**
     * 仕入先リストボックスの要素を抽出する。
     *
     * @param int $kigyoCode
     * @return array 抽出データリスト
     * @throws AspitDatabaseException DBエラー時
     */
    public function selectShiiresakiDataList(int $kigyoCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [M_企業仕入先].[仕入先CD]
, [M_企業仕入先].[仕入先略称]
  FROM [M_企業仕入先] WITH (NOLOCK)
 WHERE [M_企業仕入先].[企業CD] = :kigyoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        //データ抽出
        $result = $stmt->selectKeyValueData();
        $stmt = NULL;
        return $result;
    }

    /**
     *  企業リストボックスの要素を抽出する。（企業検索レイヤ）
     * @param array      $criteria
     * @param PagingItem $pagingData
     * @return PagingItem
     * @throws AspitException DBエラー発生時
     */
    public function selectKigyoDataListPaging(array $criteria, PagingItem $pagingData): PagingItem
    {

        //SQL構築
        $sql = <<<SQL
SELECT
M_企業.企業CD
,M_企業.企業略称
 FROM M_企業修正 WITH(NOLOCK)
INNER JOIN M_企業 WITH(NOLOCK)
 ON M_企業.企業CD=M_企業修正.企業CD
 WHERE M_企業修正.不要食材削除フラグ=1
SQL;
        if ($criteria['codeFrom'] != '') {
            $sql .= " AND M_企業.企業CD >= :codeFrom ";
        }
        if ($criteria['codeTo'] != '') {
            $sql .= " AND M_企業.企業CD <= :codeTo ";
        }
        if ($criteria['name'] != '') {
            $sql .= " AND M_企業.企業略称 LIKE :fuzzyKigyoName ";
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        if ($criteria['codeFrom'] != '') {
            $stmt->bindIntValue('codeFrom', $criteria['codeFrom']);
        }
        if ($criteria['codeTo'] != '') {
            $stmt->bindIntValue('codeTo', $criteria['codeTo']);
        }
        if ($criteria['name'] != '') {
            $fuzzyKigyoName = $this->formatToFuzzySearch($criteria['name']);
            $stmt->bindStrValue('fuzzyKigyoName', $fuzzyKigyoName);
        }
        //データ抽出
        $pagingData = $stmt->selectPageData($pagingData);
        $stmt = NULL;


//複数項目取得
        return $pagingData;
    }

    /**
     *  仕入先リストボックスの要素を抽出する。（仕入先検索レイヤ）
     * @param array      $criteria
     * @param PagingItem $pagingData
     * @return PagingItem
     * @throws AspitException DBエラー発生時
     */
    public function selectShiiresakiDataListPaging(array $criteria, PagingItem $pagingData): PagingItem
    {

        //SQL構築
        $sql = <<<SQL
SELECT
 [M_企業仕入先].[仕入先CD]
, [M_企業仕入先].[仕入先略称]
  FROM [M_企業仕入先] WITH (NOLOCK)
 WHERE [M_企業仕入先].[企業CD] = :kigyoCode
SQL;

        if ($criteria['codeFrom'] != '') {
            $sql .= " AND [M_企業仕入先].[仕入先CD] >= :codeFrom ";
        }
        if ($criteria['codeTo'] != '') {
            $sql .= " AND [M_企業仕入先].[仕入先CD] <= :codeTo ";
        }
        if ($criteria['name'] != '') {
            $sql .= " AND [M_企業仕入先].[仕入先略称] LIKE :fuzzyShiiresakiName ";
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', (int)$criteria['kigyoSelectBox']);

        if ($criteria['codeFrom'] != '') {
            $stmt->bindIntValue('codeFrom', $criteria['codeFrom']);
        }
        if ($criteria['codeTo'] != '') {
            $stmt->bindIntValue('codeTo', $criteria['codeTo']);
        }
        if ($criteria['name'] != '') {
            $fuzzyShiiresakiName = $this->formatToFuzzySearch($criteria['name']);
            $stmt->bindStrValue('fuzzyShiiresakiName', $fuzzyShiiresakiName);
        }
        //データ抽出
        $pagingData = $stmt->selectPageData($pagingData);
        $stmt = NULL;

//複数項目取得
        return $pagingData;
    }

    /**
     * 明細検索処理
     *
     * @param array      $criteria
     * @param PagingItem $pagingData
     * @return PagingItem
     * @throws AspitException DBエラー発生時
     */
    public function selectMeisai(array $criteria, PagingItem $pagingData): PagingItem
    {
        $parameterList1 = [];
        $parameterList2 = [];
        $shiiresakiCodeList = $criteria['shiiresakiSelectBox'];

        //SQL構築
        $sql = " SELECT * FROM　( ";

        $sql .= " SELECT ";
        $sql .= " M_企業.企業CD ";
        $sql .= " ,M_企業.企業略称 ";
        $sql .= " ,0 AS 仕入先CD ";
        $sql .= " ,NULL AS 仕入先略称 ";
        $sql .= " ,M_企業食材削除条件 . 削除予定猶予月数_取扱終了日 ";
        $sql .= " ,M_企業食材削除条件 . 削除予定猶予月数_最終更新日 ";
        $sql .= " ,M_企業食材削除条件 . 削除実行猶予月数 ";
        $sql .= " FROM M_企業 WITH(NOLOCK) ";
        $sql .= " LEFT JOIN M_企業食材削除条件 WITH(NOLOCK) ";
        $sql .= " ON M_企業食材削除条件 . 企業CD = M_企業 . 企業CD ";
        if ($shiiresakiCodeList[0] != '0') {
            for ($idx = 0; $idx < count($shiiresakiCodeList); $idx++) {
                $parameter1 = 'shiiresakiCode1_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                $parameterList1[] = ':' . $parameter1;
            }
            $sql .= ' AND M_企業食材削除条件 . 仕入先CD IN ( ' . implode(',', $parameterList1) . ') ';
        } else {
            $sql .= " AND M_企業食材削除条件 . 仕入先CD = 0 ";
        }

        $sql .= " UNION ";

        $sql .= " SELECT ";
        $sql .= " M_企業食材削除条件 . 企業CD ";
        $sql .= " ,M_企業 . 企業略称 ";
        $sql .= " ,ISNULL(M_企業食材削除条件.仕入先CD,0) AS 仕入先CD ";
        $sql .= " ,M_企業仕入先 . 仕入先略称 ";
        $sql .= " ,M_企業食材削除条件 . 削除予定猶予月数_取扱終了日 ";
        $sql .= " ,M_企業食材削除条件 . 削除予定猶予月数_最終更新日 ";
        $sql .= " ,M_企業食材削除条件 . 削除実行猶予月数 ";
        $sql .= " FROM M_企業食材削除条件 WITH(NOLOCK) ";
        $sql .= " INNER JOIN M_企業仕入先 WITH(NOLOCK) ";
        $sql .= " ON M_企業仕入先 . 仕入先CD = M_企業食材削除条件 . 仕入先CD ";
        $sql .= " AND M_企業仕入先 . 企業CD = M_企業食材削除条件 . 企業CD ";
        $sql .= " LEFT JOIN M_企業 WITH(NOLOCK) ";
        $sql .= " ON M_企業 . 企業CD = M_企業食材削除条件 . 企業CD ";

        $sql .= " UNION ";

        $sql .= " SELECT ";
        $sql .= " M_企業 . 企業CD ";
        $sql .= " ,M_企業 . 企業略称 ";
        $sql .= " ,ISNULL(M_企業仕入先.仕入先CD,0) AS 仕入先CD ";
        $sql .= " ,M_企業仕入先 . 仕入先略称 ";
        $sql .= " ,M_企業食材削除条件 . 削除予定猶予月数_取扱終了日 ";
        $sql .= " ,M_企業食材削除条件 . 削除予定猶予月数_最終更新日 ";
        $sql .= " ,M_企業食材削除条件 . 削除実行猶予月数 ";
        $sql .= " FROM M_企業 WITH(NOLOCK) ";
        $sql .= " INNER JOIN M_企業仕入先 WITH(NOLOCK) ";
        $sql .= " ON M_企業仕入先 . 企業CD = M_企業 . 企業CD ";
        $sql .= " LEFT JOIN M_企業食材削除条件 WITH(NOLOCK) ";
        $sql .= " ON M_企業食材削除条件 . 企業CD = M_企業 . 企業CD ";
        $sql .= " AND M_企業食材削除条件 . 仕入先CD = M_企業仕入先 . 仕入先CD ";

        $sql .= " ) AS 検索対象 ";

        $sql .= " WHERE 検索対象.企業CD= :kigyoCode ";
        if ($shiiresakiCodeList[0] != '0') {
            for ($idx = 0; $idx < count($shiiresakiCodeList); $idx++) {
                $parameter2 = 'shiiresakiCode2_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                $parameterList2[] = ':' . $parameter2;
            }
            $sql .= ' AND 検索対象 . 仕入先CD IN ( ' . implode(',', $parameterList2) . ') ';
        }

        if ($criteria['setting'] == '0') {
            $sql .= " AND(検索対象 . 削除予定猶予月数_取扱終了日 IS NOT NULL ";
            $sql .= " AND 検索対象 . 削除予定猶予月数_最終更新日 IS NOT NULL ";
            $sql .= " AND 検索対象 . 削除実行猶予月数 IS NOT NULL ) ";
        }
        if ($criteria['setting'] == '1') {
            $sql .= " AND(検索対象 . 削除予定猶予月数_取扱終了日 IS NULL ";
            $sql .= " OR 検索対象 . 削除予定猶予月数_最終更新日 IS NULL ";
            $sql .= " OR 検索対象 . 削除実行猶予月数 IS NULL ) ";
        }

        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $criteria['kigyoSelectBox']);
        if ($shiiresakiCodeList[0] != '0') {
            for ($idx = 0; $idx < count($shiiresakiCodeList); $idx++) {
                $stmt->bindIntValue($parameterList1[$idx], $shiiresakiCodeList[$idx]);
                $stmt->bindIntValue($parameterList2[$idx], $shiiresakiCodeList[$idx]);
            }
        }

        //データ抽出
        $pagingData = $stmt->selectPageData($pagingData);
        $stmt = NULL;

        return $pagingData;
    }

    /**
     * [M_企業食材削除条件]削除処理
     *
     * @param array $dataList 更新値
     * @return int 削除数
     * @throws AspitDatabaseException
     */
    public function deleteDeleteSetting(array $dataList): int
    {
        $sql = <<<SQL
DELETE FROM M_企業食材削除条件
WHERE M_企業食材削除条件.企業CD = :kigyoCode
  AND M_企業食材削除条件.仕入先CD = :shiiresakiCode
SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $dataList['kigyoCode']);
        $stmt->bindIntValue('shiiresakiCode', $dataList['shiiresakiCode']);
        //SQL実行
        return $stmt->executeSql();
    }

    /**
     * [M_企業食材削除条件]登録処理
     *
     * @param array $dataList 登録用データ
     * @return int 登録数
     * @throws AspitDatabaseException
     */
    public function insertDeleteSetting(array $dataList): int
    {
        $sql = <<<SQL
INSERT INTO M_企業食材削除条件 (
  企業CD
  ,仕入先CD
  ,削除予定猶予月数_取扱終了日
  ,削除予定猶予月数_最終更新日
  ,削除実行猶予月数
  ,ﾕｰｻﾞID
  ,更新日付
)
VALUES (
  :kigyoCode
  , :shiiresakiCode
  , :deletePlanMonthCountUsableDateTo
  , :deletePlanMonthCountLastUpdateDate
  , :deleteReprieveMonthCount
  , :userId
  , :updateDatetime
)

SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $dataList['kigyoCode']);
        $stmt->bindIntValue('shiiresakiCode', $dataList['shiiresakiCode']);
        $stmt->bindStrValue('deletePlanMonthCountUsableDateTo', $dataList['deletePlanMonthCountUsableDateTo']);
        $stmt->bindStrValue('deletePlanMonthCountLastUpdateDate', $dataList['deletePlanMonthCountLastUpdateDate']);
        $stmt->bindStrValue('deleteReprieveMonthCount', $dataList['deleteReprieveMonthCount']);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDatetime', $dataList['updateDatetime']);

        //SQL実行
        return $stmt->executeSql();
    }

}


