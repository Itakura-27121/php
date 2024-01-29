<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Safety\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Enum\Food\NameMethod;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Exception\AspitUnexpectedException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use App\Controller\Food\Safety\Fmf250Controller;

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
     * @return bool レコード有無
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitUnexpectedException 未サポートの呼び出しが実行された場合
     */
    public function selectExistFDBKubun(): bool
    {
        //SQL構築
        switch ($this->getAspitSession()->workUserType()) {
            case UserType::SHIIRE:
                $sql = <<<SHIIRE
SELECT *
FROM [M_仕入先] WITH(NOLOCK)
WHERE [M_仕入先].[仕入先CD] = :workComCode
AND [M_仕入先].[FDB使用区分] = 1
SHIIRE;
                break;
            case UserType::MAKER:
                $sql = <<<MAKER
SELECT *
FROM [M_ﾒｰｶｰ] WITH(NOLOCK)
WHERE [M_ﾒｰｶｰ].[ASPITﾒｰｶｰCD] = :workComCode
AND [M_ﾒｰｶｰ].[FDB使用区分] = 1
MAKER;
                break;
            case UserType::HONBU:
                $sql = <<<HONBU
SELECT *
FROM [M_企業修正] WITH(NOLOCK)
WHERE [M_企業修正].[企業CD] = :workComCode
AND [M_企業修正].[食の安心情報ｻｰﾋﾞｽ使用区分] = 1
HONBU;
                break;
            default:
                //サポート無し
                throw new AspitUnexpectedException();
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $this->getAspitSession()->workComCode());

        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * 承認機能使用区分の取得処理。
     *
     * @return bool レコード有無
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistShoninKubun(): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
FROM [M_FDB商品情報基本] WITH(NOLOCK)
WHERE [M_FDB商品情報基本].[企業CD] = :workComCode
AND [M_FDB商品情報基本].[利用者区分] = :workUserType
AND [M_FDB商品情報基本].[承認機能利用フラグ] = 1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('workUserType', $this->getAspitSession()->workUserType());

        //存在チェック
        return $stmt->selectExistData();
    }
    //endregion

    //region 商品情報承認ルートマスタ詳細

    /**
     * [WM_FDB承認ルート]ワークテーブル登録処理。
     *
     * @param string $createDateTime [WM_FDB承認ルート].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkTableList(string $createDateTime, array $criteria): void
    {
        //事前削除
        $this->deleteWorkTable($createDateTime);
        //INSERT実行
        $this->insertWorkTable($createDateTime, $criteria);

    }

    /**
     * ワークテーブル事前削除
     *
     * @param string $createDateTime [WM_FDB承認ルート].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkTable(string $createDateTime)
    {
        //SQL構築（※DELETE文はなぜかdbo.から始めないと警告になる）
        $sql = <<<SQL
DELETE FROM dbo.[WM_FDB承認ルート]
WHERE dbo.[WM_FDB承認ルート].[AspitID] = :aspitId
    AND dbo.[WM_FDB承認ルート].[作成日時] = :createDateTime
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $createDateTime);

        //SQL実行
        $stmt->executeSql();
    }

    /**
     * [WM_FDB承認ルート]ワークテーブル登録処理。
     **
     * @param string $createDateTime [WM_FDB承認ルート].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkTable(string $createDateTime, array $criteria): void
    {
        $sql = <<<SQL
        INSERT INTO [WM_FDB承認ルート]
(
[作成日時]
,[AspitID]
,[利用者区分]
,[企業CD]
,[承認ルートCD]
,[承認ルート名称]
,[承認依頼先ユーザID]
,[承認依頼先ユーザ企業CD]
,[行番号]
)
SELECT
:createDateTime
,:aspitId
,[M_FDB承認ルート].[利用者区分]
,[M_FDB承認ルート].[企業CD]
,[M_FDB承認ルート].[承認ルートCD]
,[M_FDB承認ルート].[承認ルート名称]
,[M_FDB承認ルート].[承認依頼先ユーザID]
,[M_FDB承認ルート].[承認依頼先ユーザ企業CD]
,ROW_NUMBER() OVER (ORDER BY [M_FDB承認ルート].[承認ルートCD]) AS 行番号
FROM [M_FDB承認ルート]
WHERE [M_FDB承認ルート].[企業CD] = :kigyoCode
 AND [M_FDB承認ルート].[利用者区分] = :workUserType
SQL;

        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $parameterInfoList->addIntValue('workUserType', $this->getAspitSession()->workUserType());
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);

        //入力フォームより検索条件絞込
        //承認ルートコードFrom
        if ($criteria['shoninRouteCodeFrom']) {
            if ($criteria['shoninRouteCodeMethod'] === CodeMethod::VALUE) {
                //承認ルートFrom:値指定
                $sql .= " AND [M_FDB承認ルート].[承認ルートCD] = :shoninRouteCodeFrom";
            } else {
                //承認ルートFrom:範囲指定
                $sql .= " AND [M_FDB承認ルート].[承認ルートCD] >= :shoninRouteCodeFrom";
            }
            $parameterInfoList->addIntValue('shoninRouteCodeFrom', $criteria['shoninRouteCodeFrom']);
        }
        //承認ルートコードTo:範囲指定
        if ($criteria['shoninRouteCodeMethod'] === CodeMethod::RANGE && $criteria['shoninRouteCodeTo']) {
            //承認ルートTo:範囲指定
            $sql .= " AND [M_FDB承認ルート].[承認ルートCD] <= :shoninRouteCodeTo";
            $parameterInfoList->addIntValue('shoninRouteCodeTo', $criteria['shoninRouteCodeTo']);
        }
        //承認ルート名
        if ($criteria['shoninRouteName']) {
            $sql .= " AND [M_FDB承認ルート].[承認ルート名称] LIKE :shoninRouteName";
            //承認ルート名
            if ($criteria['shoninRouteNameMethod'] === NameMethod::FUZZY_SEARCH) {
                $parameterInfoList->addStrValue('shoninRouteName', '%' . $criteria['shoninRouteName'] . '%');
            } else if ($criteria['shoninRouteNameMethod'] === NameMethod::EXACT_MATCH) {
                $parameterInfoList->addStrValue('shoninRouteName', $criteria['shoninRouteName']);
            } else if ($criteria['shoninRouteNameMethod'] === NameMethod::FORWARD_MATCH) {
                $parameterInfoList->addStrValue('shoninRouteName', $criteria['shoninRouteName'] . '%');
            } else if ($criteria['shoninRouteNameMethod'] === NameMethod::BACKWARD_MATCH) {
                $parameterInfoList->addStrValue('shoninRouteName', '%' . $criteria['shoninRouteName']);
            }
        }
        //承認担当ユーザ情報
        if ($criteria['shonintantoUser']) {
            $replace = <<<REPLACE
FROM [M_FDB承認ルート]
LEFT JOIN [M_FDB承認ルート詳細]
ON [M_FDB承認ルート].[利用者区分] = [M_FDB承認ルート詳細].[利用者区分]
AND [M_FDB承認ルート].[企業CD] = [M_FDB承認ルート詳細].[企業CD]
AND [M_FDB承認ルート].[承認ルートCD] = [M_FDB承認ルート詳細].[承認ルートCD]
REPLACE;
            $sql = str_replace('FROM [M_FDB承認ルート]', $replace, $sql);

            $sql .= " AND [M_FDB承認ルート詳細].[承認ユーザID] = :shonintantoUser";
            $parameterInfoList->addStrValue('shonintantoUser', $criteria['shonintantoUser']);
        }

        //承認依頼先:企業以外のみ
        if ($this->getAspitSession()->workUserType() !== UserType::HONBU) {
            //承認依頼先ユーザ企業CD
            if ($criteria['shoninOrderMethod'] === ExistsFilter::EXISTS) {
                //設定済
                $sql .= " AND [M_FDB承認ルート].[承認依頼先ユーザ企業CD] IS NOT NULL";
            } elseif ($criteria['shoninOrderMethod'] === ExistsFilter::NOT_EXISTS) {
                //未設定
                $sql .= " AND [M_FDB承認ルート].[承認依頼先ユーザ企業CD] IS NULL";
            }
            //承認依頼先ユーザID
            if ($criteria['shoninOrderUser'] !== "") {
                //承認依頼先ユーザID入力有
                $sql .= " AND [M_FDB承認ルート].[承認依頼先ユーザID] = :shoninOrderUser";
                $parameterInfoList->addStrValue('shoninOrderUser', $criteria['shoninOrderUser']);
            }
        }
        $sql .= " ORDER BY [M_FDB承認ルート].[承認ルートCD] ASC";

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);

        //Insert処理
        $stmt->executeSql();
    }

    /**
     * [WM_FDB承認ルート]レコード取得処理（ページネーションあり）。
     *
     * @param string     $createDateTime [WM_FDB承認ルート].[作成日時]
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
 FROM [WM_FDB承認ルート] WITH(NOLOCK)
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
        } else if ($pagingData->total > Fmf250Controller::SEARCH_RESULT_LIMIT) {
            return $pagingData;
        }

        //SQL構築(表示用リスト取得)
        $sql = <<<SQL
SELECT
[WM_FDB承認ルート].[承認ルートCD]
,[WM_FDB承認ルート].[利用者区分] AS 利用者区分
,[WM_FDB承認ルート].[承認ルート名称] AS 承認ルート名称
,CASE WHEN 承認段階_1.[承認ユーザID] <> '' THEN CONCAT('[',承認段階_1.[承認ユーザID],']',承認段階_1.所属名称,'（',承認段階_1.[ﾕｰｻﾞ名],'）') ELSE '' END AS [1段階目]
,CASE WHEN 承認段階_2.[承認ユーザID] <> '' THEN CONCAT('[',承認段階_2.[承認ユーザID],']',承認段階_2.所属名称,'（',承認段階_2.[ﾕｰｻﾞ名],'）') ELSE '' END AS [2段階目]
,CASE WHEN 承認段階_3.[承認ユーザID] <> '' THEN CONCAT('[',承認段階_3.[承認ユーザID],']',承認段階_3.所属名称,'（',承認段階_3.[ﾕｰｻﾞ名],'）') ELSE '' END AS [3段階目]
,CASE WHEN 承認段階_4.[承認ユーザID] <> '' THEN CONCAT('[',承認段階_4.[承認ユーザID],']',承認段階_4.所属名称,'（',承認段階_4.[ﾕｰｻﾞ名],'）') ELSE '' END AS [4段階目]
,CASE WHEN 承認段階_5.[承認ユーザID] <> '' THEN CONCAT('[',承認段階_5.[承認ユーザID],']',承認段階_5.所属名称,'（',承認段階_5.[ﾕｰｻﾞ名],'）') ELSE '' END AS [5段階目]
,'' AS 承認依頼先名称
,'' AS 承認依頼先ユーザ情報
FROM [WM_FDB承認ルート] WITH(NOLOCK)
LEFT JOIN (
  SELECT
    担当.[承認ユーザID]
    ,担当.[承認ルートCD]
    ,担当.[企業CD]
    ,担当.[利用者区分]
    ,担当ユーザ.[ﾕｰｻﾞ名]
    ,担当所属.[店舗名称] AS 所属名称
  FROM [M_FDB承認ルート詳細] AS 担当
  LEFT JOIN [M_ユーザ] AS 担当ユーザ
    ON 担当ユーザ.[ﾕｰｻﾞID] = 担当.[承認ユーザID]
    AND 担当ユーザ.[企業CD] = 担当.[企業CD]
    AND CASE WHEN 担当ユーザ.[利用者区分] = 4 THEN 3 ELSE 担当ユーザ.[利用者区分] END = 担当.[利用者区分]
  LEFT JOIN [M_店舗] AS 担当所属
    ON 担当所属.[企業CD] = 担当ユーザ.[企業CD]
    AND 担当所属.[店舗CD] = 担当ユーザ.[店舗CD]
  WHERE 担当.[承認段階] = 1
) AS 承認段階_1
ON 承認段階_1.[承認ルートCD] = [WM_FDB承認ルート].[承認ルートCD]
AND 承認段階_1.[利用者区分] = [WM_FDB承認ルート].[利用者区分]
AND 承認段階_1.[企業CD] = [WM_FDB承認ルート].[企業CD]
LEFT JOIN (
  SELECT
    担当.[承認ユーザID]
    ,担当.[承認ルートCD]
    ,担当.[企業CD]
    ,担当.[利用者区分]
    ,担当ユーザ.[ﾕｰｻﾞ名]
    ,担当所属.[店舗名称] AS 所属名称
  FROM [M_FDB承認ルート詳細] AS 担当
  LEFT JOIN [M_ユーザ] AS 担当ユーザ
    ON 担当ユーザ.[ﾕｰｻﾞID] = 担当.[承認ユーザID]
    AND 担当ユーザ.[企業CD] = 担当.[企業CD]
    AND CASE WHEN 担当ユーザ.[利用者区分] = 4 THEN 3 ELSE 担当ユーザ.[利用者区分] END = 担当.[利用者区分]
  LEFT JOIN [M_店舗] AS 担当所属
    ON 担当所属.[企業CD] = 担当ユーザ.[企業CD]
    AND 担当所属.[店舗CD] = 担当ユーザ.[店舗CD]
  WHERE 担当.[承認段階] = 2
) AS 承認段階_2
ON 承認段階_2.[承認ルートCD] = [WM_FDB承認ルート].[承認ルートCD]
AND 承認段階_2.[利用者区分] = [WM_FDB承認ルート].[利用者区分]
AND 承認段階_2.[企業CD] = [WM_FDB承認ルート].[企業CD]
LEFT JOIN (
  SELECT
    担当.[承認ユーザID]
    ,担当.[承認ルートCD]
    ,担当.[企業CD]
    ,担当.[利用者区分]
    ,担当ユーザ.[ﾕｰｻﾞ名]
    ,担当所属.[店舗名称] AS 所属名称
  FROM [M_FDB承認ルート詳細] AS 担当
  LEFT JOIN [M_ユーザ] AS 担当ユーザ
    ON 担当ユーザ.[ﾕｰｻﾞID] = 担当.[承認ユーザID]
    AND 担当ユーザ.[企業CD] = 担当.[企業CD]
    AND CASE WHEN 担当ユーザ.[利用者区分] = 4 THEN 3 ELSE 担当ユーザ.[利用者区分] END = 担当.[利用者区分]
  LEFT JOIN [M_店舗] AS 担当所属
    ON 担当所属.[企業CD] = 担当ユーザ.[企業CD]
    AND 担当所属.[店舗CD] = 担当ユーザ.[店舗CD]
  WHERE 担当.[承認段階] = 3
) AS 承認段階_3
ON 承認段階_3.[承認ルートCD] = [WM_FDB承認ルート].[承認ルートCD]
AND 承認段階_3.[利用者区分] = [WM_FDB承認ルート].[利用者区分]
AND 承認段階_3.[企業CD] = [WM_FDB承認ルート].[企業CD]
LEFT JOIN (
  SELECT
    担当.[承認ユーザID]
    ,担当.[承認ルートCD]
    ,担当.[企業CD]
    ,担当.[利用者区分]
    ,担当ユーザ.[ﾕｰｻﾞ名]
    ,担当所属.[店舗名称] AS 所属名称
  FROM [M_FDB承認ルート詳細] AS 担当
  LEFT JOIN [M_ユーザ] AS 担当ユーザ
    ON 担当ユーザ.[ﾕｰｻﾞID] = 担当.[承認ユーザID]
    AND 担当ユーザ.[企業CD] = 担当.[企業CD]
    AND CASE WHEN 担当ユーザ.[利用者区分] = 4 THEN 3 ELSE 担当ユーザ.[利用者区分] END = 担当.[利用者区分]
  LEFT JOIN [M_店舗] AS 担当所属
    ON 担当所属.[企業CD] = 担当ユーザ.[企業CD]
    AND 担当所属.[店舗CD] = 担当ユーザ.[店舗CD]
  WHERE 担当.[承認段階] = 4
) AS 承認段階_4
ON 承認段階_4.[承認ルートCD] = [WM_FDB承認ルート].[承認ルートCD]
AND 承認段階_4.[利用者区分] = [WM_FDB承認ルート].[利用者区分]
AND 承認段階_4.[企業CD] = [WM_FDB承認ルート].[企業CD]
LEFT JOIN (
  SELECT
    担当.[承認ユーザID]
    ,担当.[承認ルートCD]
    ,担当.[企業CD]
    ,担当.[利用者区分]
    ,担当ユーザ.[ﾕｰｻﾞ名]
    ,担当所属.[店舗名称] AS 所属名称
  FROM [M_FDB承認ルート詳細] AS 担当
  LEFT JOIN [M_ユーザ] AS 担当ユーザ
    ON 担当ユーザ.[ﾕｰｻﾞID] = 担当.[承認ユーザID]
    AND 担当ユーザ.[企業CD] = 担当.[企業CD]
    AND CASE WHEN 担当ユーザ.[利用者区分] = 4 THEN 3 ELSE 担当ユーザ.[利用者区分] END = 担当.[利用者区分]
  LEFT JOIN [M_店舗] AS 担当所属
    ON 担当所属.[企業CD] = 担当ユーザ.[企業CD]
    AND 担当所属.[店舗CD] = 担当ユーザ.[店舗CD]
  WHERE 担当.[承認段階] = 5
) AS 承認段階_5
ON 承認段階_5.[承認ルートCD] = [WM_FDB承認ルート].[承認ルートCD]
AND 承認段階_5.[利用者区分] = [WM_FDB承認ルート].[利用者区分]
AND 承認段階_5.[企業CD] = [WM_FDB承認ルート].[企業CD]
WHERE [作成日時] = :createDateTime
  AND [AspitID] = :aspitId
  AND ([行番号] BETWEEN :rowNumberFrom AND :rowNumberTo)
SQL;

        $parts = <<<PARTS
LEFT JOIN (
  SELECT
    依頼先.[承認依頼先ユーザID]
    ,依頼先.[承認ルートCD]
    ,依頼先.[承認依頼先ユーザ企業CD]
    ,依頼先.[利用者区分]
    ,依頼先ユーザ.[ﾕｰｻﾞ名]
    ,依頼先企業.[企業名称] AS 企業名称
    ,依頼先所属.[店舗名称] AS 所属名称
  FROM [M_FDB承認ルート] AS 依頼先
  INNER JOIN [M_ユーザ] AS 依頼先ユーザ
    ON 依頼先ユーザ.[ﾕｰｻﾞID] = 依頼先.[承認依頼先ユーザID]
    AND 依頼先ユーザ.[企業CD] = 依頼先.[承認依頼先ユーザ企業CD]
    AND 依頼先ユーザ.[利用者区分] = 依頼先.[利用者区分]
  INNER JOIN [M_企業] AS 依頼先企業
    ON 依頼先企業.[企業CD] = 依頼先ユーザ.[企業CD]
  INNER JOIN [M_店舗] AS 依頼先所属
    ON 依頼先所属.[企業CD] = 依頼先ユーザ.[企業CD]
    AND 依頼先所属.[店舗CD] = 依頼先ユーザ.[店舗CD]
) AS 承認依頼先
ON 承認依頼先.[承認ルートCD] = [WM_FDB承認ルート].[承認ルートCD]
AND 承認依頼先.[利用者区分] = [WM_FDB承認ルート].[利用者区分]
AND 承認依頼先.[承認依頼先ユーザ企業CD] = [WM_FDB承認ルート].[承認依頼先ユーザ企業CD]
PARTS;
        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addIntValue('rowNumberFrom', $pagingData->rowNumberFrom());
        $parameterInfoList->addIntValue('rowNumberTo', $pagingData->rowNumberTo());
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());

        switch ($this->getAspitSession()->workUserType()) {
            case UserType::SHIIRE:
                //承認担当
                $sql = str_replace(",担当所属.[店舗名称] AS 所属名称", ",担当所属.[営業所名称] AS 所属名称", $sql);
                $sql = str_replace("LEFT JOIN [M_店舗] AS 担当所属", "LEFT JOIN [M_仕入先営業所] AS 担当所属", $sql);
                $sql = str_replace("ON 担当所属.[企業CD] = 担当ユーザ.[企業CD]", "ON 担当所属.[仕入先CD] = 担当ユーザ.[企業CD]", $sql);
                $sql = str_replace("AND 担当所属.[店舗CD] = 担当ユーザ.[店舗CD]", "AND 担当所属.[営業所CD] = 担当ユーザ.[店舗CD]", $sql);
                //仕入先の承認ルートの場合、承認依頼先は企業
                $parts = str_replace("AND 依頼先ユーザ.[利用者区分] = 依頼先.[利用者区分]", "AND CASE WHEN 依頼先ユーザ.[利用者区分] = 4 THEN 3 ELSE 依頼先ユーザ.[利用者区分] END = 依頼先.[利用者区分]", $parts);
                $sql = str_replace("AND 承認段階_5.[企業CD] = [WM_FDB承認ルート].[企業CD]", "AND 承認段階_5.[企業CD] = [WM_FDB承認ルート].[企業CD] " . $parts, $sql);
                $sql = str_replace(",'' AS 承認依頼先名称", ",承認依頼先.企業名称 AS 承認依頼先名称", $sql);
                $sql = str_replace(",'' AS 承認依頼先ユーザ情報", ",CASE WHEN 承認依頼先.[承認依頼先ユーザID] <> '' THEN CONCAT('[', 承認依頼先.[承認依頼先ユーザID], ']',承認依頼先.所属名称, '（', 承認依頼先.[ﾕｰｻﾞ名], '）') ELSE '' END AS 承認依頼先ユーザ情報", $sql);
                break;
            case UserType::MAKER:
                //承認担当
                $sql = str_replace(",担当所属.[店舗名称] AS 所属名称", ",'' AS 所属名称", $sql);
                $sql = str_replace("LEFT JOIN [M_店舗] AS 担当所属", "", $sql);
                $sql = str_replace("ON 担当所属.[企業CD] = 担当ユーザ.[企業CD]", "", $sql);
                $sql = str_replace("AND 担当所属.[店舗CD] = 担当ユーザ.[店舗CD]", "", $sql);
                //メーカーの承認ルートの場合、承認依頼先は仕入先
                $sql = str_replace("AND 承認段階_5.[企業CD] = [WM_FDB承認ルート].[企業CD]", "AND 承認段階_5.[企業CD] = [WM_FDB承認ルート].[企業CD] " . $parts, $sql);
                $sql = str_replace("INNER JOIN [M_企業] AS 依頼先企業", "INNER JOIN [M_仕入先] AS 依頼先企業", $sql);
                $sql = str_replace("ON 依頼先企業.[企業CD] = 依頼先ユーザ.[企業CD]", "ON 依頼先企業.[仕入先CD] = 依頼先ユーザ.[企業CD]", $sql);
                $sql = str_replace("INNER JOIN [M_店舗] AS 依頼先所属", "INNER JOIN [M_仕入先営業所] AS 依頼先所属", $sql);
                $sql = str_replace("ON 依頼先所属.[企業CD] = 依頼先ユーザ.[企業CD]", "ON 依頼先所属.[仕入先CD] = 依頼先ユーザ.[企業CD]", $sql);
                $sql = str_replace("AND 依頼先所属.[店舗CD] = 依頼先ユーザ.[店舗CD]", "AND 依頼先所属.[営業所CD] = 依頼先ユーザ.[店舗CD]", $sql);
                $sql = str_replace("[企業名称]", "[仕入先名称]", $sql);
                $sql = str_replace("[店舗名称]", "[営業所名称]", $sql);

                $sql = str_replace(",'' AS 承認依頼先名称", ",承認依頼先.企業名称 AS 承認依頼先名称", $sql);
                $sql = str_replace(",'' AS 承認依頼先ユーザ情報", ",CASE WHEN 承認依頼先.[承認依頼先ユーザID] <> '' THEN CONCAT('[', 承認依頼先.[承認依頼先ユーザID], ']',承認依頼先.所属名称, '（', 承認依頼先.[ﾕｰｻﾞ名], '）') ELSE '' END AS 承認依頼先ユーザ情報", $sql);
                break;
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);

        //複数項目取得
        $data = $stmt->selectArrayData();
        $pagingData->data = $data;

        return $pagingData;
    }

    //endregion
}

