<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\NameMethod;
use App\Common\Enum\UserType;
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
     * 仕入先ログオンのとき、企業リストボックスの要素を抽出する。
     *
     * @return array 抽出データリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectKigyoDataList1(): array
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
     * 企業ログオンのとき、仕入先リストボックスの要素を抽出する。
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
     * 店舗データ取得処理。
     * @param PagingItem $pagingData
     * @return PagingItem
     * @throws AspitException DBエラー発生時
     */
    public function selectKigyoDataList(PagingItem $pagingData): PagingItem
    {

        //SQL構築
        $sql = <<<SQL
SELECT
M_企業.企業略称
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
     * メッセージ一覧取得処理。
     *
     * @param array      $criteria 検索条件
     * @param PagingItem $pagingData
     * @return PagingItem 応援データリスト
     * @throws AspitDatabaseException
     */
    public
    function selectMessagePagingItem(array $criteria, PagingItem $pagingData): PagingItem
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
        //メッセージ：部分一致
        if ($criteria['timeRecorderMessage'] !== '') {
            $stmt->bindStrValue('timeRecorderMessage', $this->formatToFuzzySearch($criteria['timeRecorderMessage']));
        }
        return $stmt->selectPageData($pagingData);
    }
}


