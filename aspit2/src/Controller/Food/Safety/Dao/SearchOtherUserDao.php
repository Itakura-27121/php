<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Safety\Dao;

//インポート
use App\Common\Dao\AspitStatement;
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Enum\Food\NameMethod;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Exception\AspitUnexpectedException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;


/**
 * 「商品情報承認ルートマスタ」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 23.6.28  V2A9-98食の安心情報サービス　リニューアル 新規作成 by 徳永
 */
class SearchOtherUserDao extends BaseAspitFoodDao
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
        $sql = <<<SHIIRE
SELECT [M_仕入先].[FDB使用区分]
FROM [M_仕入先] WITH(NOLOCK)
WHERE [M_仕入先].[仕入先CD] = :workComCode
SHIIRE;

        switch ($this->getAspitSession()->workUserType()) {
            case UserType::MAKER:
                $sql = <<<MAKER
SELECT [M_ﾒｰｶｰ].[FDB使用区分]
FROM [M_ﾒｰｶｰ] WITH(NOLOCK)
WHERE [M_ﾒｰｶｰ].[ASPITﾒｰｶｰCD] = :workComCode
MAKER;
                break;
            case UserType::HONBU:
                $sql = <<<HONBU
SELECT [M_企業修正].[食の安心情報ｻｰﾋﾞｽ使用区分]
FROM [M_企業修正] WITH(NOLOCK)
WHERE [M_企業修正].[企業CD] = :workComCode
HONBU;
                break;
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $this->getAspitSession()->workComCode());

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
        $sql = <<<SQL
SELECT
[M_FDB承認ルート].[承認ルートCD]
,[M_FDB承認ルート].[利用者区分] AS 利用者区分
,[M_FDB承認ルート].[承認ルート名称] AS 承認ルート名称
,CASE WHEN 承認段階_1.[承認ユーザID] <> '' THEN CONCAT('[',承認段階_1.[承認ユーザID],']',承認担当所属_1.[承認担当所属名称],'（',承認担当ユーザ_1.[ﾕｰｻﾞ名],'）') ELSE '' END AS [1段階目]
,CASE WHEN 承認段階_2.[承認ユーザID] <> '' THEN CONCAT('[',承認段階_2.[承認ユーザID],']',承認担当所属_2.[承認担当所属名称],'（',承認担当ユーザ_2.[ﾕｰｻﾞ名],'）') ELSE '' END AS [2段階目]
,CASE WHEN 承認段階_3.[承認ユーザID] <> '' THEN CONCAT('[',承認段階_3.[承認ユーザID],']',承認担当所属_3.[承認担当所属名称],'（',承認担当ユーザ_3.[ﾕｰｻﾞ名],'）') ELSE '' END AS [3段階目]
,CASE WHEN 承認段階_4.[承認ユーザID] <> '' THEN CONCAT('[',承認段階_4.[承認ユーザID],']',承認担当所属_4.[承認担当所属名称],'（',承認担当ユーザ_4.[ﾕｰｻﾞ名],'）') ELSE '' END AS [4段階目]
,承認依頼先企業.[承認依頼先企業名称] AS 承認依頼先名称
,CASE WHEN 承認依頼先ユーザ.[ﾕｰｻﾞID] <> '' THEN CONCAT('[', 承認依頼先ユーザ.[ﾕｰｻﾞID], ']',承認依頼先所属.[承認依頼先所属名称], '（', 承認依頼先ユーザ.[ﾕｰｻﾞ名], '）') ELSE '' END AS 承認依頼先ユーザ情報
FROM [M_FDB承認ルート] WITH(NOLOCK)
LEFT JOIN [M_FDB承認ルート詳細] AS 承認段階_1
ON 承認段階_1.[承認ルートCD] = [M_FDB承認ルート].[承認ルートCD]
AND 承認段階_1.[承認段階] = 1
LEFT JOIN [M_FDB承認ルート詳細] AS 承認段階_2
ON 承認段階_2.[承認ルートCD] = [M_FDB承認ルート].[承認ルートCD]
AND 承認段階_2.[承認段階] = 2
LEFT JOIN [M_FDB承認ルート詳細] AS 承認段階_3
ON 承認段階_3.[承認ルートCD] = [M_FDB承認ルート].[承認ルートCD]
AND 承認段階_3.[承認段階] = 3
LEFT JOIN [M_FDB承認ルート詳細] AS 承認段階_4
ON 承認段階_4.[承認ルートCD] = [M_FDB承認ルート].[承認ルートCD]
AND 承認段階_4.[承認段階] = 4
LEFT JOIN [M_ユーザ] AS 承認担当ユーザ_1
ON 承認担当ユーザ_1.[ﾕｰｻﾞID] = 承認段階_1.[承認ユーザID]
AND 承認担当ユーザ_1.[企業CD] = :kigyoCode_1
AND 承認担当ユーザ_1.[利用者区分] = :workUserType_1
LEFT JOIN [M_ユーザ] AS 承認担当ユーザ_2
ON 承認担当ユーザ_2.[ﾕｰｻﾞID] = 承認段階_2.[承認ユーザID]
AND 承認担当ユーザ_2.[企業CD] = :kigyoCode_2
AND 承認担当ユーザ_2.[利用者区分] = :workUserType_2
LEFT JOIN [M_ユーザ] AS 承認担当ユーザ_3
ON 承認担当ユーザ_3.[ﾕｰｻﾞID] = 承認段階_3.[承認ユーザID]
AND 承認担当ユーザ_3.[企業CD] = :kigyoCode_3
AND 承認担当ユーザ_3.[利用者区分] = :workUserType_3
LEFT JOIN [M_ユーザ] AS 承認担当ユーザ_4
ON 承認担当ユーザ_4.[ﾕｰｻﾞID] = 承認段階_4.[承認ユーザID]
AND 承認担当ユーザ_4.[企業CD] = :kigyoCode_4
AND 承認担当ユーザ_4.[利用者区分] = :workUserType_4
LEFT JOIN [承認担当所属] AS 承認担当所属_1
ON 承認担当所属_1.[承認担当企業CD] = 承認担当ユーザ_1.[企業CD]
AND 承認担当所属_1.[承認担当所属CD] = 承認担当ユーザ_1.[店舗CD]
LEFT JOIN [承認担当所属] AS 承認担当所属_2
ON 承認担当所属_2.[承認担当企業CD] = 承認担当ユーザ_2.[企業CD]
AND 承認担当所属_2.[承認担当所属CD] = 承認担当ユーザ_2.[店舗CD]
LEFT JOIN [承認担当所属] AS 承認担当所属_3
ON 承認担当所属_3.[承認担当企業CD] = 承認担当ユーザ_3.[企業CD]
AND 承認担当所属_3.[承認担当所属CD] = 承認担当ユーザ_3.[店舗CD]
LEFT JOIN [承認担当所属] AS 承認担当所属_4
ON 承認担当所属_4.[承認担当企業CD] = 承認担当ユーザ_4.[企業CD]
AND 承認担当所属_4.[承認担当所属CD] = 承認担当ユーザ_4.[店舗CD]
LEFT JOIN [M_ユーザ] AS 承認依頼先ユーザ
ON 承認依頼先ユーザ.[ﾕｰｻﾞID] = [M_FDB承認ルート].[承認依頼先ユーザID]
AND 承認依頼先ユーザ.[企業CD] = [M_FDB承認ルート].[承認依頼先ユーザ企業CD]
AND 承認依頼先ユーザ.[利用者区分] = 承認依頼先ユーザ利用者区分
LEFT JOIN [承認依頼先企業] AS 承認依頼先企業
ON [M_FDB承認ルート].[承認依頼先ユーザ企業CD] = 承認依頼先企業.[承認依頼先企業CD]
LEFT JOIN [承認依頼先所属] AS 承認依頼先所属
ON 承認依頼先所属.[承認依頼先企業CD] = 承認依頼先ユーザ.[企業CD]
AND 承認依頼先所属.[承認依頼先所属CD] = 承認依頼先ユーザ.[店舗CD]
WHERE [M_FDB承認ルート].[企業CD] = :kigyoCode_0
SQL;

        //自社：承認担当
        if ($this->getAspitSession()->workUserType() === UserType::SHIIRE) {
            //仕入先ログインの場合、所属は営業所
            $sql = str_replace('[承認担当所属名称]', '[営業所名称]', $sql);
            $sql = str_replace('[承認担当所属]', '[M_仕入先営業所]', $sql);
            $sql = str_replace('[承認担当企業CD]', '[仕入先CD]', $sql);
            $sql = str_replace('[承認担当所属CD]', '[営業所CD]', $sql);
        } else if ($this->getAspitSession()->workUserType() === UserType::HONBU) {
            //企業本部ログインの場合、所属は店舗
            $sql = str_replace('[承認担当所属名称]', '[店舗名称]', $sql);
            $sql = str_replace('[承認担当所属]', '[M_店舗]', $sql);
            $sql = str_replace('[承認担当企業CD]', '[企業CD]', $sql);
            $sql = str_replace('[承認担当所属CD]', '[店舗CD]', $sql);
        } else if ($this->getAspitSession()->workUserType() === UserType::MAKER) {
            //メーカーログインの場合、所属なし
            $sql = str_replace('承認担当所属_1.[承認担当所属名称],', '', $sql);
            $sql = str_replace('承認担当所属_2.[承認担当所属名称],', '', $sql);
            $sql = str_replace('承認担当所属_3.[承認担当所属名称],', '', $sql);
            $sql = str_replace('承認担当所属_4.[承認担当所属名称],', '', $sql);
            $sql = str_replace('LEFT JOIN [承認担当所属] AS 承認担当所属_1', '', $sql);
            $sql = str_replace('ON 承認担当所属_1.[承認担当企業CD] = 承認担当ユーザ_1.[企業CD]', '', $sql);
            $sql = str_replace('AND 承認担当所属_1.[承認担当所属CD] = 承認担当ユーザ_1.[店舗CD]', '', $sql);
            $sql = str_replace('LEFT JOIN [承認担当所属] AS 承認担当所属_2', '', $sql);
            $sql = str_replace('ON 承認担当所属_2.[承認担当企業CD] = 承認担当ユーザ_2.[企業CD]', '', $sql);
            $sql = str_replace('AND 承認担当所属_2.[承認担当所属CD] = 承認担当ユーザ_2.[店舗CD]', '', $sql);
            $sql = str_replace('LEFT JOIN [承認担当所属] AS 承認担当所属_3', '', $sql);
            $sql = str_replace('ON 承認担当所属_3.[承認担当企業CD] = 承認担当ユーザ_3.[企業CD]', '', $sql);
            $sql = str_replace('AND 承認担当所属_3.[承認担当所属CD] = 承認担当ユーザ_3.[店舗CD]', '', $sql);
            $sql = str_replace('LEFT JOIN [承認担当所属] AS 承認担当所属_4', '', $sql);
            $sql = str_replace('ON 承認担当所属_4.[承認担当企業CD] = 承認担当ユーザ_4.[企業CD]', '', $sql);
            $sql = str_replace('AND 承認担当所属_4.[承認担当所属CD] = 承認担当ユーザ_4.[店舗CD]', '', $sql);
        }

        //他社：承認依頼先
        if ($this->getAspitSession()->workUserType() === UserType::SHIIRE) {
            //仕入先ログインの場合、企業本部
            $sql = str_replace('[承認依頼先企業]', '[M_企業]', $sql);
            $sql = str_replace('[承認依頼先企業CD]', '[企業CD]', $sql);
            $sql = str_replace('[承認依頼先企業名称]', '[企業名称]', $sql);
            $sql = str_replace('[承認依頼先所属]', '[M_店舗]', $sql);
            $sql = str_replace('[承認依頼先所属CD]', '[店舗CD]', $sql);
            $sql = str_replace('[承認依頼先所属名称]', '[店舗名称]', $sql);
            $sql = str_replace('承認依頼先ユーザ利用者区分', '3', $sql);

        } else if ($this->getAspitSession()->workUserType() === UserType::HONBU) {
            //企業本部ログインの場合、表示なし
            $sql = str_replace(',承認依頼先企業.[承認依頼先企業名称] AS 承認依頼先名称', '', $sql);
            $sql = str_replace(",CASE WHEN 承認依頼先ユーザ.[ﾕｰｻﾞID] <> '' THEN CONCAT('[', 承認依頼先ユーザ.[ﾕｰｻﾞID], ']',承認依頼先所属.[承認依頼先所属名称], '（', 承認依頼先ユーザ.[ﾕｰｻﾞ名], '）') ELSE '' END AS 承認依頼先ユーザ情報
", "", $sql);
            $sql = str_replace('LEFT JOIN [M_ユーザ] AS 承認依頼先ユーザ', '', $sql);
            $sql = str_replace('ON 承認依頼先ユーザ.[ﾕｰｻﾞID] = [M_FDB承認ルート].[承認依頼先ユーザID]', '', $sql);
            $sql = str_replace('AND 承認依頼先ユーザ.[企業CD] = [M_FDB承認ルート].[承認依頼先ユーザ企業CD]', '', $sql);
            $sql = str_replace('AND 承認依頼先ユーザ.[利用者区分] = 承認依頼先ユーザ利用者区分', '', $sql);
            $sql = str_replace('LEFT JOIN [承認依頼先企業] AS 承認依頼先企業', '', $sql);
            $sql = str_replace('ON [M_FDB承認ルート].[承認依頼先ユーザ企業CD] = 承認依頼先企業.[承認依頼先企業CD]', '', $sql);
            $sql = str_replace('LEFT JOIN [承認依頼先所属] AS 承認依頼先所属', '', $sql);
            $sql = str_replace('ON 承認依頼先所属.[承認依頼先企業CD] = 承認依頼先ユーザ.[企業CD]', '', $sql);
            $sql = str_replace('AND 承認依頼先所属.[承認依頼先所属CD] = 承認依頼先ユーザ.[店舗CD]', '', $sql);

        } else if ($this->getAspitSession()->workUserType() === UserType::MAKER) {
            //メーカーログインの場合、仕入先
            $sql = str_replace('[承認依頼先企業]', '[M_仕入先]', $sql);
            $sql = str_replace('[承認依頼先企業CD]', '[仕入先CD]', $sql);
            $sql = str_replace('[承認依頼先企業名称]', '[仕入先名称]', $sql);
            $sql = str_replace('[承認依頼先所属]', '[M_仕入先営業所]', $sql);
            $sql = str_replace('[承認依頼先所属CD]', '[営業所CD]', $sql);
            $sql = str_replace('[承認依頼先所属名称]', '[営業所名称]', $sql);
            $sql = str_replace('承認依頼先ユーザ利用者区分', '2', $sql);
        }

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
                $sql .= " AND ([M_FDB承認ルート].[承認依頼先ユーザID] = :shoninOrderUser";
                $sql .= " OR [承認依頼先ユーザ].[ユーザ名] = :shoninOrderUser_2)";
            } elseif ($criteria['shoninOrderMethod'] === ExistsFilter::EXISTS) {
                //設定済み、記入なし
                $sql .= " AND [M_FDB承認ルート].[承認依頼先ユーザID] <> ''";
            }
        }

        $sql .= " ORDER BY [M_FDB承認ルート].[承認ルートCD] ASC";

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_0', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('kigyoCode_1', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('kigyoCode_2', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('kigyoCode_3', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('kigyoCode_4', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('workUserType_1', $this->getAspitSession()->workUserType());
        $stmt->bindIntValue('workUserType_2', $this->getAspitSession()->workUserType());
        $stmt->bindIntValue('workUserType_3', $this->getAspitSession()->workUserType());
        $stmt->bindIntValue('workUserType_4', $this->getAspitSession()->workUserType());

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

    /**
     * 「ユーザ」検索レイヤ(他社検索)用リストデータ取得処理。
     *
     * @param array      $criteria   検索条件
     *                               [
     *                               'searchUserType'        => '検索利用者区分・1:管理者、2:仕入先、3:本部、4:店舗、5:SVR、6:メーカー',
     *                               'searchUser_userId'     => 'ユーザID',
     *                               'searchUser_userName'   => 'ユーザ名',
     *                               'searchUser_belongName' => '本部・店舗・営業所名',
     *                               'search'                => '0:検索、1:ページ遷移',
     *                               ]
     * @param PagingItem $pagingData ページネーション用
     * @return PagingItem
     * @throws AspitException DBエラー発生時
     */
    public function selectPageData(array $criteria, PagingItem $pagingData): PagingItem
    {
        //アクセスログの出力
        if ($criteria['search']) {
            $this->logger->access('ユーザ検索');
        }

        //プリペアドステートメント
        $stmt = $this->createStatement($criteria);

        //ページ制御取得
        $pagingData = $stmt->selectPageData($pagingData);

        //データ取得成功時アクセスログの出力
        if ($criteria['search'] && $pagingData->total > 0) {
            $this->logger->accessSuccess('ユーザ検索');
        }
        return $pagingData;
    }

    /**
     * プリペアドステートメントの作成処理。
     *
     * @param array $criteria 検索条件
     *                        [
     *                        'searchUserType'        => '検索利用者区分・1:管理者、2:仕入先、3:本部、4:店舗、5:SVR、6:メーカー',
     *                        'searchUser_userId'     => 'ユーザID',
     *                        'searchUser_userName'   => 'ユーザ名',
     *                        'searchUser_comName' 　　=> '企業名',
     *                        ]
     * @return AspitStatement プリペアドステートメントクラスのオブジェクト。
     * @throws AspitUnexpectedException 未サポートの呼び出しが実行された場合
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function createStatement(array $criteria): AspitStatement
    {
        $aspitSession = $this->getAspitSession();
        //条件のデフォルト値をマージ
        $criteria += [
            'searchUserType'      => $aspitSession->workUserType(),
            'searchUser_userId'   => '',
            'searchUser_userName' => '',
            'searchUser_comName'  => '',
        ];

        $searchUserTypeList = explode(',', $criteria['searchUserType']);

        //利用可否確認・SQL構築
        switch ($aspitSession->workUserType()) {
            case UserType::ASPIT:
                //管理者はサポート無し
                throw new AspitUnexpectedException();
            case UserType::SHIIRE:
                $sql = <<<SQL
SELECT
[M_ユーザ].[ﾕｰｻﾞID]
,[M_ユーザ].[企業CD]
,[M_企業].[企業名称] AS 企業名称
,ISNULL([M_ユーザ].[ﾕｰｻﾞ名], '') AS [ﾕｰｻﾞ名]
FROM [M_ユーザ] WITH(NOLOCK)
LEFT JOIN [M_企業仕入先] WITH(NOLOCK)
  ON [M_企業仕入先].[企業CD] = [M_ユーザ].[企業CD]
LEFT JOIN [M_企業] WITH(NOLOCK)
  ON [M_ユーザ].[企業CD] = [M_企業].[企業CD]
WHERE [M_企業仕入先].[仕入先CD] = :kigyoCode
  AND [M_ユーザ].[利用者区分] = 3
  AND [M_ユーザ].[ﾕｰｻﾞID] LIKE :userIdLike
  AND [M_ユーザ].[ﾕｰｻﾞ名] LIKE :userNameLike
  AND [M_企業].[企業名称] LIKE :comNameLike
ORDER BY
  [M_ユーザ].[ﾕｰｻﾞID]
SQL;
                break;
            case UserType::HONBU:
            case UserType::TENPO:
                //企業、店舗はサポート無し
                throw new AspitUnexpectedException();
            case UserType::SVR:
                //SVRはサポート無し
                throw new AspitUnexpectedException();
            case UserType::MAKER:
                $sql = <<<SQL
SELECT
[M_ユーザ].[ﾕｰｻﾞID]
,[M_ユーザ].[企業CD]
,[M_仕入先].[仕入先名称] AS 企業名称
,ISNULL([M_ユーザ].[ﾕｰｻﾞ名], '') AS [ﾕｰｻﾞ名]
FROM [M_ユーザ] WITH(NOLOCK)
LEFT JOIN [M_ﾒｰｶｰ仕入先] WITH(NOLOCK)
  ON [M_ﾒｰｶｰ仕入先].[関連仕入先CD] = [M_ユーザ].[企業CD]
LEFT JOIN [M_仕入先] WITH(NOLOCK)
  ON [M_ユーザ].[企業CD] = [M_仕入先].[仕入先CD]
WHERE [M_ﾒｰｶｰ仕入先].[AspitﾒｰｶｰCD] = :kigyoCode
  AND [M_ユーザ].[利用者区分] = 2
  AND [M_ユーザ].[ﾕｰｻﾞID] LIKE :userIdLike
  AND [M_ユーザ].[ﾕｰｻﾞ名] LIKE :userNameLike
  AND [M_仕入先].[仕入先名称] LIKE :comNameLike
ORDER BY
  [M_ユーザ].[ﾕｰｻﾞID]
SQL;
                break;
            default:
                throw new AspitUnexpectedException();
        }
        if ($criteria['searchUser_userId'] === '') {
            $sql = str_replace(' AND [M_ユーザ].[ﾕｰｻﾞID] LIKE :userIdLike', '', $sql);
        }
        if ($criteria['searchUser_userName'] === '') {
            $sql = str_replace(' AND [M_ユーザ].[ﾕｰｻﾞ名] LIKE :userNameLike', '', $sql);
        }
        if ($criteria['searchUser_comName'] === '') {
            $sql = str_replace(' AND [M_企業].[企業名称] LIKE :comNameLike', '', $sql);
            $sql = str_replace(' AND [M_仕入先].[仕入先名称] LIKE :comNameLike', '', $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        switch ($aspitSession->workUserType()) {
            case UserType::ASPIT:
                //管理者はサポート無し
                throw new AspitUnexpectedException();
            case UserType::SHIIRE:
            case UserType::MAKER:
                $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
                break;
            case UserType::HONBU:
            case UserType::TENPO:
                //企業はサポート無し
                throw new AspitUnexpectedException();
            case UserType::SVR:
                //SVRはサポート無し
                throw new AspitUnexpectedException();
            default:
                throw new AspitUnexpectedException();

        }
        if ($criteria['searchUser_userId'] !== '') {
            $userIdLike = $this->formatToFuzzySearch($criteria['searchUser_userId']);
            $stmt->bindStrValue('userIdLike', $userIdLike);
        }
        if ($criteria['searchUser_userName'] !== '') {
            $userNameLike = $this->formatToFuzzySearch($criteria['searchUser_userName']);
            $stmt->bindStrValue('userNameLike', $userNameLike);
        }
        if ($criteria['searchUser_comName'] !== '') {
            $comNameLike = $this->formatToFuzzySearch($criteria['searchUser_comName']);
            $stmt->bindStrValue('comNameLike', $comNameLike);
        }
        return $stmt;
    }

    /**
     * 検索レイヤのエラー時（データ無し含む）に独自のエラー画面を使用するかどうか。
     *
     * ※この関数がtrueを返却するようにオーバーライドする場合、xxxx_error.ctpの実装が必要。
     *
     * @param array $criteria 検索条件
     * @return bool 独自のエラー画面を使用する場合、true。
     */
    public function useCustomErrorPage(array $criteria): bool
    {
        return false;
    }
    //endregion
}
