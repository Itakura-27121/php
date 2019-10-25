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
 * 「食材承認ルートマスタ」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 18.10.18 No.18_041  食材マスタ関連機能改修 新規作成 by 松尾み
 */
class Tmfl60Dao extends BaseAspitFoodDao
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
            . '    [M_食材承認ルート].[食材承認ﾙｰﾄCD]'
            . '    ,[M_食材承認ルート].[食材承認ﾙｰﾄ名]'
            . '    ,一段階担当.食材承認担当名 AS 一段階担当名'
            . '    ,二段階担当.食材承認担当名 AS 二段階担当名'
            . '    ,設定済み食材.食材設定済み件数'
            . ' FROM [M_食材承認ルート] WITH(NOLOCK)'
            . ' LEFT JOIN [M_食材承認ルート設定] AS 一段階設定 WITH(NOLOCK)'
            . '   ON [M_食材承認ルート].[企業CD] = 一段階設定.[企業CD]'
            . '  AND [M_食材承認ルート].[食材承認ルートCD] = 一段階設定.[食材承認ルートCD]'
            . '  AND 一段階設定.[承認段階] = 1'
            . ' LEFT JOIN [M_食材承認ルート設定] AS 二段階設定 WITH(NOLOCK)'
            . '   ON [M_食材承認ルート].[企業CD] = 二段階設定.[企業CD]'
            . '  AND [M_食材承認ルート].[食材承認ルートCD] = 二段階設定.[食材承認ルートCD]'
            . '  AND 二段階設定.[承認段階] = 2'
            . ' LEFT JOIN [M_食材承認担当] AS 一段階担当 WITH(NOLOCK)'
            . '   ON [M_食材承認ルート].[企業CD] = 一段階担当.[企業CD]'
            . '  AND 一段階設定.[食材承認担当CD] = 一段階担当.[食材承認担当CD]'
            . ' LEFT JOIN [M_食材承認担当] AS 二段階担当 WITH(NOLOCK)'
            . '   ON [M_食材承認ルート].[企業CD] = 二段階担当.[企業CD]'
            . '  AND 二段階設定.[食材承認担当CD] = 二段階担当.[食材承認担当CD]'
            . ' LEFT JOIN ('
            . ' SELECT COUNT(*) AS 食材設定済み件数'
            . ' ,[企業CD]'
            . ' ,[食材承認ルートCD]'
            . ' FROM [M_業者企業食材] WITH(NOLOCK)'
            . ' WHERE [M_業者企業食材].[企業CD] = :kigyoCode_1'
            . ' GROUP BY [企業CD],[食材承認ルートCD]'
            . '  ) AS 設定済み食材'
            . '   ON [M_食材承認ルート].[企業CD] = 設定済み食材.[企業CD]'
            . '  AND [M_食材承認ルート].[食材承認ルートCD] = 設定済み食材.[食材承認ルートCD]'
            . '  WHERE [M_食材承認ルート].[企業CD] = :kigyoCode_2';

        //入力フォームより検索条件絞込
        if ($criteria['shoninRouteCodeFrom']) {
            if ($criteria['shoninRouteCodeMethod'] === CodeMethod::VALUE) {
                //食材承認ルートコードFrom:値指定
                $sql .= ' AND [M_食材承認ルート].[食材承認ルートCD] = :shoninRouteCodeFrom';
            } else {
                //食材承認ルートコードFrom:範囲指定
                $sql .= ' AND [M_食材承認ルート].[食材承認ルートCD] >= :shoninRouteCodeFrom';
            }
        }
        if ($criteria['shoninRouteCodeMethod'] === CodeMethod::RANGE && $criteria['shoninRouteCodeTo']) {
            //食材承認ルートコードTo:範囲指定
            $sql .= ' AND [M_食材承認ルート].[食材承認ルートCD] <= :shoninRouteCodeTo';
        }
        if ($criteria['shoninRouteName']) {
            //食材承認ルート名
            $sql .= ' AND [M_食材承認ルート].[食材承認ルート名] LIKE :shoninRouteName';
        }
        if ($criteria['shonintantoRelationMethod'] === ExistsFilter::EXISTS) {
            //食材承認担当との関連付け:設定済
            $sql .= ' AND ISNULL([一段階担当].[企業CD], 0) != 0';
        } else if ($criteria['shonintantoRelationMethod'] === ExistsFilter::NOT_EXISTS) {
            //食材承認担当との関連付け:未設定
            $sql .= ' AND ISNULL([一段階担当].[企業CD], 0) = 0';
        }

        $sql .= ' ORDER BY [M_食材承認ルート].[食材承認ルートCD]'
            . ' , 一段階担当.[食材承認担当CD]';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('kigyoCode_2', $this->getAspitSession()->workComCode());
        if ($criteria['shoninRouteCodeFrom']) {
            $stmt->bindIntValue('shoninRouteCodeFrom', $criteria['shoninRouteCodeFrom']);
        }
        if ($criteria['shoninRouteCodeTo']) {
            $stmt->bindIntValue('shoninRouteCodeTo', $criteria['shoninRouteCodeTo']);
        }
        if ($criteria['shoninRouteName']) {
            $shoninRouteNameLike = $this->formatToFuzzySearch($criteria['shoninRouteName']);
            $stmt->bindStrValue('shoninRouteName', $shoninRouteNameLike);
        }

        //複数項目取得
        return $stmt->selectArrayData();
    }
}
