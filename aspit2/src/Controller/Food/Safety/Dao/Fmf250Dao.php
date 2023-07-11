<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Safety\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Enum\Food\NameMethod;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;


/**
 * 「商品情報承認ルートマスタ」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 23.6.28  V2A9-98食の安心情報サービス　リニューアル 新規作成 by 徳永
 */
class Fmf250Dao extends BaseAspitFoodDao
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

    //region 食の安心機能使用区分の取得処理

    /**
     * 食の安心機能使用区分の取得処理。
     *
     * @return string 食の安心機能使用区分 1: 使用する 0: 使用しない
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectFDBKubun(): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT [M_仕入先].[FDB使用区分]
FROM [M_仕入先] WITH(NOLOCK)
WHERE [M_仕入先].[仕入先CD] = :workComCode_1
UNION ALL
SELECT [M_ﾒｰｶｰ].[FDB使用区分]
FROM [M_ﾒｰｶｰ] WITH(NOLOCK)
WHERE [M_ﾒｰｶｰ].[ASPITﾒｰｶｰCD] = :workComCode_2
UNION ALL
SELECT [M_企業修正].[食の安心情報ｻｰﾋﾞｽ使用区分]
FROM [M_企業修正] WITH(NOLOCK)
WHERE [M_企業修正].[企業CD] = :workComCode_3
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode_1', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('workComCode_2', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('workComCode_3', $this->getAspitSession()->workComCode());

        try {
            //単一項目取得
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }

    /**
     * 承認機能使用区分の取得処理。
     *
     * @return string 承認機能使用区分 1: 使用する 0: 使用しない
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectShoninKubun(): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT [M_FDB商品情報基本].[承認機能利用フラグ]
FROM [M_FDB商品情報基本] WITH(NOLOCK)
WHERE [M_FDB商品情報基本].[企業CD] = :workComCode
AND [M_FDB商品情報基本].[利用者区分] = :workUserType
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('workUserType', $this->getAspitSession()->workUserType());

        try {
            //単一項目取得
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }
    //endregion

    /**
     * 設定リストの取得処理。
     **
     * @param array $criteria フォームの情報
     * @return array 設定リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectMeisaiData(array $criteria): array
    {

        //SQL構築
        $sql = " SELECT "
            . " [M_FDB承認ルート].[承認ルートCD]"
            . ",MAX([M_FDB承認ルート].[利用者区分]) AS 利用者区分"
            . ",MAX([M_FDB承認ルート].[承認ルート名称]) AS 承認ルート名称"
            . ",MAX(CASE WHEN [M_FDB承認ルート詳細].[承認段階] = 1 THEN CONCAT('[',[M_FDB承認ルート詳細].[承認ユーザID],'] ',[承認担当ユーザ].[ユーザ名]) END) AS [1段階目]"
            . ",MAX(CASE WHEN [M_FDB承認ルート詳細].[承認段階] = 2 THEN CONCAT('[',[M_FDB承認ルート詳細].[承認ユーザID],'] ',[承認担当ユーザ].[ユーザ名]) END) AS [2段階目]"
            . ",MAX(CASE WHEN [M_FDB承認ルート詳細].[承認段階] = 3 THEN CONCAT('[',[M_FDB承認ルート詳細].[承認ユーザID],'] ',[承認担当ユーザ].[ユーザ名]) END) AS [3段階目]"
            . ",MAX(CASE WHEN [M_FDB承認ルート詳細].[承認段階] = 4 THEN CONCAT('[',[M_FDB承認ルート詳細].[承認ユーザID],'] ',[承認担当ユーザ].[ユーザ名]) END) AS [4段階目]";

        //承認依頼先:企業以外のみ
        if ($this->getAspitSession()->workUserType() !== UserType::HONBU) {
            $sql .= ",MAX(CONCAT('[', [承認依頼先ユーザ].[ユーザID], '] ', [承認依頼先ユーザ].[ユーザ名])) AS [承認依頼先ユーザ情報]";

            if ($this->getAspitSession()->workUserType() === UserType::MAKER) {
                //メーカーログイン時 → 仕入先名の取得
                $sql .= ",MAX([M_仕入先].[仕入先名称]) AS [承認依頼先仕入先名]";
            } elseif ($this->getAspitSession()->workUserType() === UserType::SHIIRE) {
                //仕入先ログイン時 → 企業名の取得
                $sql .= ",MAX([M_企業].[企業名称]) AS [承認依頼先仕入先名]";
            }
        }

        /* FROM , LEFT JOIN */
        $sql .= " FROM [M_FDB承認ルート] WITH(NOLOCK)"
            . "  LEFT JOIN [M_FDB承認ルート詳細]"
            . "  ON [M_FDB承認ルート詳細].[承認ルートCD] = [M_FDB承認ルート].[承認ルートCD]"
            . "  LEFT JOIN [M_ユーザ] AS [承認担当ユーザ]"
            . "  ON [M_FDB承認ルート詳細].[承認ユーザID] = [承認担当ユーザ].[ユーザID]";

        //承認依頼先:企業以外のみ
        if ($this->getAspitSession()->workUserType() !== UserType::HONBU) {
            $sql .= " LEFT JOIN [M_ユーザ] AS [承認依頼先ユーザ]"
                . "  ON [M_FDB承認ルート].[承認依頼先ユーザID] = [承認依頼先ユーザ].[ユーザID]";

            if ($this->getAspitSession()->workUserType() === UserType::MAKER) {
                //メーカーログイン時 → 仕入先名の取得
                $sql .= " LEFT JOIN [M_仕入先]"
                    . "  ON [M_FDB承認ルート].[承認依頼先ユーザ企業CD] = [M_仕入先].[仕入先CD]";

            } elseif ($this->getAspitSession()->workUserType() === UserType::SHIIRE) {
                //仕入先ログイン時 → 企業名の取得
                $sql .= " LEFT JOIN [M_企業]"
                    . "  ON [M_FDB承認ルート].[承認依頼先ユーザ企業CD] = [M_企業].[企業CD]";
            }
        }

        /* WHERE */
        $sql .= " WHERE [M_FDB承認ルート].[企業CD] = :kigyoCode";

        //入力フォームより検索条件絞込
        if ($criteria['shoninRouteCodeFrom']) {
            if ($criteria['shoninRouteCodeMethod'] === CodeMethod::VALUE) {
                //承認ルートFrom:値指定
                $sql .= " AND [M_FDB承認ルート].[承認ルートCD] = :shoninRouteCodeFrom";
            } else {
                //承認ルートFrom:範囲指定
                $sql .= " AND [M_FDB承認ルート].[承認ルートCD] >= :shoninRouteCodeFrom";
            }
        }
        if ($criteria['shoninRouteCodeMethod'] === CodeMethod::RANGE && $criteria['shoninRouteCodeTo']) {
            //承認ルートTo:範囲指定
            $sql .= " AND [M_FDB承認ルート].[承認ルートCD] <= :shoninRouteCodeTo";
        }

        if ($criteria['shoninRouteName']) {
            $sql .= " AND [M_FDB承認ルート].[承認ルート名称] LIKE :shoninRouteName";
        }

        if ($criteria['shonintantoUser']) {
            //承認担当ユーザ情報
            $sql .= " AND ([M_FDB承認ルート詳細].[承認ユーザID] = :shonintantoUser"
                . " OR [承認担当ユーザ].[ユーザ名] = :shonintantoUser_2)";
        }

        //承認依頼先:企業以外のみ
        if ($this->getAspitSession()->workUserType() !== UserType::HONBU) {
            if ($criteria['shoninOrderMethod'] === ExistsFilter::NOT_EXISTS) {
                //未設定
                $sql .= " AND [M_FDB承認ルート].[承認依頼先ユーザID] = ''";
            } elseif ($criteria['shoninOrderUser']) {
                $sql .= " AND ( [M_FDB承認ルート].[承認依頼先ユーザID] = :shoninOrderUser";
                $sql .= " OR [承認依頼先ユーザ].[ユーザ名] = :shoninOrderUser_2 )";
            } elseif ($criteria['shoninOrderMethod'] === ExistsFilter::EXISTS) {
                //設定済み、記入なし
                $sql .= " AND [M_FDB承認ルート].[承認依頼先ユーザID] <> ''";
            }
        }

        /* GROUPBY , ORDERBY */
        $sql .= " GROUP BY [M_FDB承認ルート].[承認ルートCD]"
            . " ORDER BY [M_FDB承認ルート].[承認ルートCD] ASC";

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());

        if ($criteria['shoninRouteCodeFrom']) {
            //承認ルートFrom
            $stmt->bindIntValue("shoninRouteCodeFrom", $criteria["shoninRouteCodeFrom"]);
        }

        if ($criteria['shoninRouteCodeTo']) {
            //承認ルートTo
            $stmt->bindIntValue("shoninRouteCodeTo", $criteria["shoninRouteCodeTo"]);
        }

        if ($criteria['shoninRouteName']) {
            //承認ルート名
            if ($criteria['shoninRouteNameMethod'] === NameMethod::FUZZY_SEARCH) {
                $stmt->bindStrValue('shoninRouteName', '%' . $criteria['shoninRouteName'] . '%');
            } else if ($criteria['shoninRouteNameMethod'] === NameMethod::EXACT_MATCH) {
                $stmt->bindStrValue('shoninRouteName', $criteria['shoninRouteName']);
            } else if ($criteria['shoninRouteNameMethod'] === NameMethod::FORWARD_MATCH) {
                $stmt->bindStrValue('shoninRouteName', $criteria['shoninRouteName'] . '%');
            } else if ($criteria['shoninRouteNameMethod'] === NameMethod::BACKWARD_MATCH) {
                $stmt->bindStrValue('shoninRouteName', '%' . $criteria['shoninRouteName']);
            }
        }

        if ($criteria["shonintantoUser"]) {
            //承認担当ユーザ情報
            $stmt->bindStrValue("shonintantoUser", $criteria["shonintantoUser"]);
            $stmt->bindStrValue("shonintantoUser_2", $criteria["shonintantoUser"]);
        }

        if ($criteria["shoninOrderUser"] && $this->getAspitSession()->workUserType() !== UserType::HONBU) {
            if ($criteria['shoninOrderMethod'] === ExistsFilter::ALL || $criteria['shoninOrderMethod'] === ExistsFilter::EXISTS) {
                //承認依頼先ユーザ情報
                $stmt->bindStrValue("shoninOrderUser", $criteria["shoninOrderUser"]);
                $stmt->bindStrValue("shoninOrderUser_2", $criteria["shoninOrderUser"]);
            }
        }

        //複数項目取得
        return $stmt->selectArrayData();
    }
    //endregion
}
