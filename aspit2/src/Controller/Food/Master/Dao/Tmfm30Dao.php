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
 * 「原価分析設定マスタ」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 19.7.5   No.19_010 営業日報売上と、メニューグループの差異解消(s-891) 新規作成 by 廣瀬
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
M_企業.企業CD AS code
,M_企業.企業略称 AS name
 FROM M_企業修正 WITH(NOLOCK)
INNER JOIN M_企業 WITH(NOLOCK)
 ON M_企業.企業CD=M_企業修正.企業CD
 WHERE M_企業修正.不要食材削除ﾌﾗｸﾞ=1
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
     * @param $kigyocode
     * @return array 抽出データリスト
     * @throws AspitDatabaseException DBエラー時
     */
    public function selectShiiresakiDataList(int $kigyocode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [M_企業仕入先].[仕入先CD] AS code
, [M_企業仕入先].[仕入先略称] AS name
  FROM [M_企業仕入先] WITH (NOLOCK)
 WHERE [M_企業仕入先].[企業CD] = :kigyoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyocode);
        //データ抽出
        $result = $stmt->selectKeyValueData();
        $stmt = NULL;
        return $result;
    }

    /**
     *  企業リストボックスの要素を抽出する。（企業検索レイヤ）
     * @param PagingItem $pagingData
     * @return PagingItem
     * @throws AspitException DBエラー発生時
     */
    public function selectKigyoDataListPaging(PagingItem $pagingData): PagingItem
    {

        //SQL構築
        $sql = <<<SQL
SELECT
M_企業.企業CD AS code
,M_企業.企業略称 AS name
 FROM M_企業修正 WITH(NOLOCK)
INNER JOIN M_企業 WITH(NOLOCK)
 ON M_企業.企業CD=M_企業修正.企業CD
 WHERE M_企業修正.不要食材削除ﾌﾗｸﾞ=1
 ORDER BY
M_企業修正.企業CD ASC
SQL;
        try {
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            //データ抽出
            $pagingData = $stmt->selectPageData($pagingData);
            $stmt = NULL;

        } catch (AspitException $ex) {
            throw $ex;
        }

//複数項目取得
        return $pagingData;
    }

    /**
     *  企業リストボックスの要素を抽出する。（企業検索レイヤ）
     * @param PagingItem $pagingData
     * @return PagingItem
     * @throws AspitException DBエラー発生時
     */
    public function selectShiiresakiDataListPaging(int $kigyocode, PagingItem $pagingData): PagingItem
    {

        //SQL構築
        $sql = <<<SQL
SELECT
 [M_企業仕入先].[仕入先CD] AS code
, [M_企業仕入先].[仕入先略称] AS name
  FROM [M_企業仕入先] WITH (NOLOCK)
 WHERE [M_企業仕入先].[企業CD] = :kigyoCode
SQL;
        try {
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $kigyocode);
            //データ抽出
            $pagingData = $stmt->selectPageData($pagingData);
            $stmt = NULL;

        } catch (AspitException $ex) {
            throw $ex;
        }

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
        $shiiresakiCode = implode(",", $criteria['shiiresakiSelectBox']);

        //SQL構築
        $sql = "";

        $sql .= " SELECT * FROM( ";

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
        if ($criteria['shiiresakiSelectBox'][0] != '0') {
            $sql .= " AND M_企業食材削除条件 . 仕入先CD in( :shiiresakiCode0 ";
            $sql .= " ) ";
        } else {
            $sql .= " AND M_企業食材削除条件 . 仕入先CD = 0 ";
        }
//        $sql .= " WHERE(M_企業食材削除条件 . 削除予定猶予月数_取扱終了日 IS NOT NULL ";
//        $sql .= " AND M_企業食材削除条件 . 削除予定猶予月数_最終更新日 IS NOT NULL ";
//        $sql .= " AND M_企業食材削除条件 . 削除実行猶予月数 IS NOT NULL ) ";
        $sql .= " WHERE M_企業 . 企業CD = :kigyoCode0 ";


        $sql .= " UNION ";


        $sql .= " SELECT ";
        $sql .= " M_企業食材削除条件 . 企業CD ";
        $sql .= " ,M_企業 . 企業略称 ";
        $sql .= " ,M_企業食材削除条件 . 仕入先CD ";
        $sql .= " ,M_企業仕入先 . 仕入先略称 ";
        $sql .= " ,M_企業食材削除条件 . 削除予定猶予月数_取扱終了日 ";
        $sql .= " ,M_企業食材削除条件 . 削除予定猶予月数_最終更新日 ";
        $sql .= " ,M_企業食材削除条件 . 削除実行猶予月数 ";
        $sql .= " FROM M_企業食材削除条件 WITH(NOLOCK) ";
        $sql .= " LEFT JOIN M_企業仕入先 WITH(NOLOCK) ";
        $sql .= " ON M_企業仕入先 . 仕入先CD = M_企業食材削除条件 . 仕入先CD ";
        $sql .= " AND M_企業仕入先 . 企業CD = M_企業食材削除条件 . 企業CD ";
        $sql .= " LEFT JOIN M_企業 WITH(NOLOCK) ";
        $sql .= " ON M_企業 . 企業CD = M_企業食材削除条件 . 企業CD ";
        $sql .= " WHERE M_企業食材削除条件 . 企業CD = :kigyoCode1 ";
        if ($criteria['shiiresakiSelectBox'][0] != '0') {
            $sql .= " AND M_企業食材削除条件 . 仕入先CD in( :shiiresakiCode1 ";
            $sql .= " ) ";
        }
//        if ($criteria['setting'] == '0') {
//            $sql .= " AND (M_企業食材削除条件 . 削除予定猶予月数_取扱終了日 IS NOT NULL ";
//            $sql .= " AND M_企業食材削除条件 . 削除予定猶予月数_最終更新日 IS NOT NULL ";
//            $sql .= " AND M_企業食材削除条件 . 削除実行猶予月数 IS NOT NULL ) ";
//        }
//        if ($criteria['setting'] == '1') {
//            $sql .= " AND (M_企業食材削除条件 . 削除予定猶予月数_取扱終了日 IS NULL ";
//            $sql .= " OR M_企業食材削除条件 . 削除予定猶予月数_最終更新日 IS NULL ";
//            $sql .= " OR M_企業食材削除条件 . 削除実行猶予月数 IS NULL ) ";
//        }
        $sql .= " UNION ";

        $sql .= " SELECT ";
        $sql .= " M_企業 . 企業CD ";
        $sql .= " ,M_企業 . 企業略称 ";
        $sql .= " ,M_企業仕入先 . 仕入先CD ";
        $sql .= " ,M_企業仕入先 . 仕入先略称 ";
        $sql .= " ,M_企業食材削除条件 . 削除予定猶予月数_取扱終了日 ";
        $sql .= " ,M_企業食材削除条件 . 削除予定猶予月数_最終更新日 ";
        $sql .= " ,M_企業食材削除条件 . 削除実行猶予月数 ";
        $sql .= " FROM M_企業 WITH(NOLOCK) ";
        $sql .= " LEFT JOIN M_企業仕入先 WITH(NOLOCK) ";
        $sql .= " ON M_企業仕入先 . 企業CD = M_企業 . 企業CD ";

        $sql .= " LEFT JOIN M_企業食材削除条件 WITH(NOLOCK) ";
        $sql .= " ON M_企業食材削除条件 . 企業CD = M_企業 . 企業CD ";
        $sql .= " AND M_企業食材削除条件 . 仕入先CD = M_企業仕入先 . 仕入先CD ";

        $sql .= " where M_企業 . 企業CD = :kigyoCode2 ";
        if ($criteria['shiiresakiSelectBox'][0] != '0') {
            $sql .= " AND M_企業仕入先 . 仕入先CD in(:shiiresakiCode2 ";
            $sql .= " ) ";
        }
//        if ($criteria['setting'] == '0') {
//            $sql .= " AND (M_企業食材削除条件 . 削除予定猶予月数_取扱終了日 IS NOT NULL ";
//            $sql .= " AND M_企業食材削除条件 . 削除予定猶予月数_最終更新日 IS NOT NULL ";
//            $sql .= " AND M_企業食材削除条件 . 削除実行猶予月数 IS NOT NULL ) ";
//        }
//        if ($criteria['setting'] == '1') {
//            $sql .= " AND (M_企業食材削除条件 . 削除予定猶予月数_取扱終了日 IS NULL ";
//            $sql .= " OR M_企業食材削除条件 . 削除予定猶予月数_最終更新日 IS NULL ";
//            $sql .= " OR M_企業食材削除条件 . 削除実行猶予月数 IS NULL ) ";
//        }

        $sql .= " ) AS 検索対象 ";
        if ($criteria['setting'] == '0') {
            $sql .= " WHERE(検索対象 . 削除予定猶予月数_取扱終了日 IS NOT NULL ";
            $sql .= " AND 検索対象 . 削除予定猶予月数_最終更新日 IS NOT NULL ";
            $sql .= " AND 検索対象 . 削除実行猶予月数 IS NOT NULL ) ";
        }
        if ($criteria['setting'] == '1') {
            $sql .= " WHERE(検索対象 . 削除予定猶予月数_取扱終了日 IS NULL ";
            $sql .= " OR 検索対象 . 削除予定猶予月数_最終更新日 IS NULL ";
            $sql .= " OR 検索対象 . 削除実行猶予月数 IS NULL ) ";
        }


        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode0', $criteria['kigyoSelectBox']);
        $stmt->bindIntValue('kigyoCode1', $criteria['kigyoSelectBox']);
        $stmt->bindIntValue('kigyoCode2', $criteria['kigyoSelectBox']);
        if ($criteria['shiiresakiSelectBox'][0] != '0') {
            $stmt->bindStrValue('shiiresakiCode0', $shiiresakiCode);
            $stmt->bindStrValue('shiiresakiCode1', $shiiresakiCode);
            $stmt->bindStrValue('shiiresakiCode2', $shiiresakiCode);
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
        $rowCount = $stmt->executeSql();
        return $rowCount;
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
  , :toriatsukaiEndDay
  , :lastUpdateDay
  , :yuuyoKikan
  , :userId
  , :updateDatetime
)

SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $dataList['kigyoCode']);
        $stmt->bindIntValue('shiiresakiCode', $dataList['shiiresakiCode']);
        $stmt->bindStrValue('toriatsukaiEndDay', $dataList['toriatsukaiEndDay']);
        $stmt->bindStrValue('lastUpdateDay', $dataList['lastUpdateDay']);
        $stmt->bindStrValue('yuuyoKikan', $dataList['yuuyoKikan']);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDatetime', $dataList['updateDatetime']);

        //SQL実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

}


