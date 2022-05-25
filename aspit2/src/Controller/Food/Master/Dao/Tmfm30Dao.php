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
      [M_企業仕入先].[仕入先略称]
  FROM [M_企業仕入先] WITH (NOLOCK)
 WHERE [M_企業仕入先].[企業CD] = :kigyoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyocode);
        //データ抽出
        $result = $stmt->selectFirstCol();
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
     * 明細検索処理
     *
     * @param PagingItem $pagingData
     * @return PagingItem
     * @throws AspitException DBエラー発生時
     */
    public function selectMeisai(PagingItem $pagingData): PagingItem
    {

        //SQL構築
        $sql = <<<SQL
SELECT
M_企業食材削除条件.仕入先CD
,M_企業仕入先.仕入先略称
,M_企業食材削除条件.削除予定猶予月数_取扱終了日
,M_企業食材削除条件.削除予定猶予月数_最終更新日
,M_企業食材削除条件.削除実行猶予月数
 FROM [M_企業食材削除条件] WITH(NOLOCK)
 left join M_企業仕入先 WITH(NOLOCK)
 on M_企業仕入先.仕入先CD=M_企業食材削除条件.仕入先CD
-- where M_企業食材削除条件.企業CD = 44600000
SQL;

            //プリペアドステートメント
            $stmt = $this->prepare($sql);

            //データ抽出
            $pagingData = $stmt->selectPageData($pagingData);
            $stmt = NULL;

        return $pagingData;
    }

}


