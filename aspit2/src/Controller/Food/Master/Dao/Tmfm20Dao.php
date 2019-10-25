<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Item\AspitItem;

/**
 * 「原価分析設定マスタ」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 19.7.5   No.19_010 営業日報売上と、メニューグループの差異解消(s-891) 新規作成 by 廣瀬
 */
class Tmfm20Dao extends BaseAspitFoodDao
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
     * [M_原価分析グループ]表示用レコード取得処理
     *
     * @param array $criteria
     * @return array 明細データ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSearchMeisai(array $criteria): array
    {
        //SQL構築(表示用リスト取得)
        $sql = <<<SQL
SELECT
 [M_原価分析グループ].[分析グループCD]
,[M_原価分析グループ].[分析グループ名称]
,(SELECT COUNT(*)
 FROM [M_原価分析グループ_メニューグループ設定]
 WHERE [M_原価分析グループ_メニューグループ設定].[企業CD] = [M_原価分析グループ].[企業CD]
   AND [M_原価分析グループ_メニューグループ設定].[分析グループCD] = [M_原価分析グループ].[分析グループCD])
 AS メニューグループ数
,(SELECT COUNT(*)
 FROM [M_原価分析グループ_大分類設定]
 WHERE [M_原価分析グループ_大分類設定].[企業CD] = [M_原価分析グループ].[企業CD]
   AND [M_原価分析グループ_大分類設定].[分析グループCD] = [M_原価分析グループ].[分析グループCD])
 AS 大分類数
FROM
 [M_原価分析グループ]
WHERE [M_原価分析グループ].[企業CD] = :workComCode
SQL;

        //---------------------------------------------------------
        // ここまでがINSERT～SELECT～FROM～JOIN～WHERE句固定条件の部分
        // 残りの条件は後述
        //---------------------------------------------------------

        //--------------------
        // コード
        //--------------------
        switch ($criteria['groupCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($criteria['groupCodeFrom'])) {
                    $sql .= ' AND [M_原価分析グループ].[分析グループCD] = :groupCodeFrom';
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($criteria['groupCodeFrom'])) {
                    $sql .= ' AND [M_原価分析グループ].[分析グループCD] >= :groupCodeFrom';
                }
                if ($this->notEmpty($criteria['groupCodeTo'])) {
                    $sql .= ' AND [M_原価分析グループ].[分析グループCD] <= :groupCodeTo';
                }
                break;
        }

        //--------------------
        // 名称
        //--------------------
        if ($this->notEmpty($criteria['groupName'])) {
            $sql .= ' AND [M_原価分析グループ].[分析グループ名称] like :groupName';
        }
        $groupNameLike = $this->formatToFuzzySearch($criteria['groupName']);

        $sql .= ' ORDER BY [M_原価分析グループ].[分析グループCD]';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        switch ($criteria['groupCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($criteria['groupCodeFrom'])) {
                    $stmt->bindIntValue('groupCodeFrom', $criteria['groupCodeFrom']);
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($criteria['groupCodeFrom'])) {
                    $stmt->bindIntValue('groupCodeFrom', $criteria['groupCodeFrom']);
                }
                if ($this->notEmpty($criteria['groupCodeTo'])) {
                    $stmt->bindIntValue('groupCodeTo', $criteria['groupCodeTo']);
                }
                break;
        }
        if ($this->notEmpty($criteria['groupName'])) {
            $stmt->bindStrValue('groupName', $groupNameLike);
        }
        $stmt->bindIntValue('workComCode', $this->getAspitSession()->workComCode());

        //複数項目取得
        return $stmt->selectArrayData();
    }
    //endregion
}