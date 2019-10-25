<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Item\AspitItem;


/**
 * 「食材承認担当設定」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 18.10.18 No.18_041  食材マスタ関連機能改修 新規作成 by 松尾み
 */
class Tmfl50Dao extends BaseAspitFoodDao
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
     * 明細データ取得処理
     * @param  array $criteria フォームの情報
     * @return array 明細データ
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectMeisaiData(array $criteria)
    {
        //SQL構築
        $sql = ' SELECT '
            . '    [M_食材承認担当].[食材承認担当CD]'
            . '    ,[M_食材承認担当].[食材承認担当名]'
            . '    ,[M_ﾕｰｻﾞ].[ﾕｰｻﾞID]'
            . '    ,[M_ﾕｰｻﾞ].[ﾕｰｻﾞ名]'
            . '    ,[M_ﾕｰｻﾞ].[店舗名称] AS 本部名'
            . '    ,ISNULL ( ルートマスタ関連付け.[食材承認担当CD], 0 ) AS ルートマスタ関連付け'
            . ' FROM [M_食材承認担当] WITH(NOLOCK)'
            . ' LEFT JOIN [M_食材承認担当ユーザ関連付け] WITH(NOLOCK)'
            . '   ON [M_食材承認担当].[企業CD] = [M_食材承認担当ユーザ関連付け].[企業CD]'
            . '  AND [M_食材承認担当].[食材承認担当CD] = [M_食材承認担当ユーザ関連付け].[食材承認担当CD]'
            . ' LEFT JOIN [M_ﾕｰｻﾞ] WITH(NOLOCK)'
            . '   ON [M_食材承認担当].[企業CD] = [M_ﾕｰｻﾞ].[企業CD]'
            . '  AND [M_食材承認担当ユーザ関連付け].[関連付けﾕｰｻﾞID] = [M_ﾕｰｻﾞ].[ﾕｰｻﾞID]'
            . '  AND [M_ﾕｰｻﾞ].[利用者区分] = 3'
            . ' LEFT JOIN ('
            . ' SELECT DISTINCT [M_食材承認ルート設定].[食材承認担当CD]'
            . ' FROM [M_食材承認ルート設定] WITH(NOLOCK)'
            . ' WHERE [M_食材承認ルート設定].[企業CD] = :kigyoCode_1'
            . ' ) AS ルートマスタ関連付け'
            . '  ON ルートマスタ関連付け.[食材承認担当CD] = [M_食材承認担当].[食材承認担当CD]'
            . ' WHERE [M_食材承認担当].[企業CD] = :kigyoCode_2';

        //入力フォームより検索条件絞込
        if ($criteria['shonintantoCodeFrom'] !== "") {
            if ($criteria['shonintantoCodeMethod'] === CodeMethod::VALUE) {
                //食材承認担当コードFrom:値指定
                $sql .= ' AND [M_食材承認担当].[食材承認担当CD] = :shonintantoCodeFrom';
            } else {
                //食材承認担当コードFrom:範囲指定
                $sql .= ' AND [M_食材承認担当].[食材承認担当CD] >= :shonintantoCodeFrom';
            }
        }
        if ($criteria['shonintantoCodeMethod'] === CodeMethod::RANGE && $criteria['shonintantoCodeTo'] !== "") {
            //食材承認担当コードTo:範囲指定
            $sql .= ' AND [M_食材承認担当].[食材承認担当CD] <= :shonintantoCodeTo';
        }
        if ($criteria['shonintantoName'] !== "") {
            //食材承認担当名
            $sql .= ' AND [M_食材承認担当].[食材承認担当名] LIKE :shonintantoName';
        }
        if ($criteria['itemInfoKanriKubun'] === ExistsFilter::EXISTS) {
            //ユーザIDとの関連付け:設定済
            $sql .= ' AND ISNULL([M_食材承認担当ユーザ関連付け].[企業CD], 0) != 0';
        } else if ($criteria['itemInfoKanriKubun'] === ExistsFilter::NOT_EXISTS) {
            //ユーザIDとの関連付け:未設定
            $sql .= ' AND ISNULL([M_食材承認担当ユーザ関連付け].[企業CD], 0) = 0';
        }
        if ($criteria['userId'] !== "") {
            //ユーザ情報
            $sql .= ' AND [M_食材承認担当ユーザ関連付け].[関連付けﾕｰｻﾞID] = :userId';
        }

        $sql .= ' ORDER BY [M_食材承認担当].[食材承認担当CD]'
            . ' , [M_ﾕｰｻﾞ].[ﾕｰｻﾞID]';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('kigyoCode_2', $this->getAspitSession()->workComCode());
        if ($criteria['shonintantoCodeFrom'] !== "") {
            $stmt->bindIntValue('shonintantoCodeFrom', $criteria['shonintantoCodeFrom']);
        }
        if ($criteria['shonintantoCodeTo'] !== "") {
            $stmt->bindIntValue('shonintantoCodeTo', $criteria['shonintantoCodeTo']);
        }
        if ($criteria['shonintantoName'] !== "") {
            $shonintantoNameLike = $this->formatToFuzzySearch($criteria['shonintantoName']);
            $stmt->bindStrValue('shonintantoName', $shonintantoNameLike);
        }
        if ($criteria['userId'] !== "") {
            $stmt->bindStrValue('userId', $criteria['userId']);
        }
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * 関連付けルート情報取得処理。
     * @param array $criteria フォームの情報
     * @return array 関連付けルート情報
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectRouteData(array $criteria)
    {
        //SQL構築
        $sql = ' SELECT '
            . '      [M_食材承認ルート].[食材承認ﾙｰﾄCD]'
            . '      ,[M_食材承認ルート].[食材承認ﾙｰﾄ名]'
            . '  FROM [M_食材承認ルート] WITH(NOLOCK)'
            . ' INNER JOIN [M_食材承認ルート設定] WITH(NOLOCK)'
            . '    ON [M_食材承認ルート].[企業CD] = [M_食材承認ルート設定].[企業CD]'
            . '   AND [M_食材承認ルート].[食材承認ルートCD] = [M_食材承認ルート設定].[食材承認ルートCD]'
            . ' WHERE [M_食材承認ルート].[企業CD] = :kigyoCode'
            . '   AND [M_食材承認ルート設定].[食材承認担当CD] = :shonintantoCode'
            . ' ORDER BY [M_食材承認ルート].[食材承認ﾙｰﾄCD]';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('shonintantoCode', $criteria['relation']);
        //複数項目取得
        return $stmt->selectArrayData();
    }
}
