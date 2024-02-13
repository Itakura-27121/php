<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\NameMethod;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;


/**
 * 「仕入先ユーザ参照可能店舗設定」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 23.12.12 V2A9-861 トーホー様買掛システム（2次フェーズ）（s-1263） 新規作成 by 山下
 */
class Tmfm70Dao extends BaseAspitFoodDao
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

    //region ワークテーブル(WTM_仕入先ユーザ参照可能店舗設定_ユーザ明細)の操作関連のメソッド群

    /**
     * ワークテーブル(WTM_仕入先ユーザ参照可能店舗設定_ユーザ明細)登録処理。
     *
     *
     * @param string $createDateTime [WTM_仕入先ユーザ参照可能店舗設定_ユーザ明細].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkTable(string $createDateTime, array $criteria): int
    {
        //事前削除
        $this->deleteWorkTable($createDateTime);
        //INSERT実行
        return $this->insertWorkByCriteria($createDateTime, $criteria);
    }

    /**
     * ワークテーブル(WTM_仕入先ユーザ参照可能店舗設定_ユーザ明細)事前削除
     *
     *
     * @param string $createDateTime [WTM_仕入先ユーザ参照可能店舗設定_ユーザ明細].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkTable(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [WTM_仕入先ユーザ参照可能店舗設定_ユーザ明細]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * 検索条件指定によるワークテーブル(WTM_仕入先ユーザ参照可能店舗設定_ユーザ明細)登録処理。
     *
     *
     * @param string $createDateTime [WTM_仕入先ユーザ参照可能店舗設定_ユーザ明細].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkByCriteria(string $createDateTime, array $criteria): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WTM_仕入先ユーザ参照可能店舗設定_ユーザ明細]
([作成日時]
,[AspitID]
,[行番号]
,[ﾕｰｻﾞID]
,[ﾕｰｻﾞ名]
,[店舗CD]
,[店舗名称]
,[企業名称]
)
SELECT
 :createDateTime AS [作成日時]
,:aspitId AS [AspitID]
,99999 AS [行番号]
,[M_ユーザ].[ﾕｰｻﾞID]
,[M_ユーザ].[ﾕｰｻﾞ名]
, CASE WHEN [M_ユーザ].[店舗CD] = 0 AND [M_仕入先].[営業所無しユーザ全営業所操作フラグ] = 1
  THEN 9999
  ELSE [M_ユーザ].[店舗CD]
  END AS [店舗CD]
, CASE WHEN [M_ユーザ].[店舗CD] = 0
  THEN '営業所なし'
  ELSE [M_ユーザ].[店舗名称]
  END AS [店舗名称]
,[M_ユーザ].[企業名称]
 FROM [M_ユーザ] WITH(NOLOCK)
 INNER JOIN [M_仕入先]
    ON [M_仕入先].[仕入先CD] = [M_ユーザ].[企業CD]
 WHERE [M_ユーザ].[企業CD] = :kigyoCode
    AND [M_ユーザ].[利用者区分] = 2
SQL;

        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());
        $parameterInfoList->addStrValue('kigyoCode', $this->getAspitSession()->workComCode());

        //---------------------------------------------------------
        // ここまでがINSERT～SELECT～FROM～JOIN～WHERE句固定条件の部分
        // 残りの条件は後述
        //---------------------------------------------------------

        //--------------------
        // 会員様コード（ﾕｰｻﾞID）
        //--------------------
        switch ($criteria['userIdMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($criteria['userIdFrom'])) {
                    $sql .= ' AND [M_ユーザ].[ﾕｰｻﾞID] = :userIdFrom';
                    $parameterInfoList->addStrValue('userIdFrom', $criteria['userIdFrom']);
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($criteria['userIdFrom'])) {
                    $sql .= ' AND [M_ユーザ].[ﾕｰｻﾞID] >= :userIdFrom';
                    $parameterInfoList->addStrValue('userIdFrom', $criteria['userIdFrom']);
                }
                if ($this->notEmpty($criteria['userIdTo'])) {
                    $sql .= ' AND [M_ユーザ].[ﾕｰｻﾞID] <= :userIdTo';
                    $parameterInfoList->addStrValue('userIdTo', $criteria['userIdTo']);
                }
                break;
        }

        //--------------------
        // ユーザ名
        //--------------------
        if ($criteria['userName'] !== '') {
            if ($criteria['userNameMethod'] === NameMethod::EXACT_MATCH) {
                //ユーザ名：完全一致
                $sql .= " AND ([M_ユーザ].[ﾕｰｻﾞ名] = :userName)";
            } else {
                $sql .= " AND ([M_ユーザ].[ﾕｰｻﾞ名] LIKE :userName)";
            }
            switch ($criteria['userNameMethod']) {
                case NameMethod::FUZZY_SEARCH:
                    //ユーザ名：部分一致
                    $userNameLike = $this->formatToFuzzySearch($criteria['userName']);
                    $parameterInfoList->addStrValue('userName', $userNameLike);
                    break;
                case NameMethod::EXACT_MATCH:
                    //ユーザ名：完全一致
                    $parameterInfoList->addStrValue('userName', $criteria['userName']);
                    break;
                case NameMethod::FORWARD_MATCH:
                    //ユーザ名：前方一致
                    $userNameLike = $this->formatToForwardMatch($criteria['userName']);
                    $parameterInfoList->addStrValue('userName', $userNameLike);
                    break;
                case NameMethod::BACKWARD_MATCH:
                    //ユーザ名：後方一致
                    $userNameLike = $this->formatToBackwardMatch($criteria['userName']);
                    $parameterInfoList->addStrValue('userName', $userNameLike);
                    break;
            }
        }

        //--------------------
        // 表示順
        //[行番号]の置換
        //--------------------
        $search = ',99999 AS [行番号]';
        $sortColumns = [];
        switch ($criteria['displayOrder']) {
            default:
            case '1':
                //会員様コード
                $sortColumns[] = '[M_ユーザ].[ﾕｰｻﾞID]';
                break;
            case '2':
                //ユーザ名
                $sortColumns[] = '[M_ユーザ].[ﾕｰｻﾞ名]';
                $sortColumns[] = '[M_ユーザ].[ﾕｰｻﾞID]';
                break;
            case '3':
                //営業所CD
                $sortColumns[] = '[M_ユーザ].[店舗CD]';
                $sortColumns[] = '[M_ユーザ].[ﾕｰｻﾞID]';
                break;
        }
        $replace = ',ROW_NUMBER() OVER (ORDER BY ' . implode(',', $sortColumns) . ') AS [行番号]';
        $sql = str_replace($search, $replace, $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        return $stmt->executeSql();
    }

    /**
     * [WTM_仕入先ユーザ参照可能店舗設定_ユーザ明細]レコード取得処理（ページネーションあり）。
     *
     *
     * @param string     $createDateTime [WTM_仕入先ユーザ参照可能店舗設定_ユーザ明細].[作成日時]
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
 FROM [WTM_仕入先ユーザ参照可能店舗設定_ユーザ明細] WITH(NOLOCK)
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
        }

        //SQL構築(表示用リスト取得)
        $sql = <<<SQL
SELECT
 [作成日時]
,[AspitID]
,[行番号]
,[ﾕｰｻﾞID]
,[ﾕｰｻﾞ名]
,[店舗CD]
,[店舗名称]
 FROM [WTM_仕入先ユーザ参照可能店舗設定_ユーザ明細] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [行番号] BETWEEN :rowNumberFrom AND :rowNumberTo
 ORDER BY [行番号]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('rowNumberFrom', $pagingData->rowNumberFrom());
        $stmt->bindIntValue('rowNumberTo', $pagingData->rowNumberTo());

        //複数項目取得
        $pagingData->data = $stmt->selectArrayData();
        return $pagingData;
    }
    //endregion

    //region 店舗設定レイヤーHTML読み込み処理の操作関連のメソッド群
    /**
     * [WTM_仕入先ユーザ参照可能店舗設定_ユーザ明細]レコード取得処理。
     *
     *
     * @param string $createDateTime [WTM_仕入先ユーザ参照可能店舗設定].[作成日時]
     * @param string $userId         [WTM_仕入先ユーザ参照可能店舗設定].[ﾕｰｻﾞID]
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectUserData(string $createDateTime, string $userId): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [企業名称] AS [仕入先名]
,[店舗名称] AS [営業所名]
,[店舗CD] AS [営業所CD]
,[ﾕｰｻﾞID]
,[ﾕｰｻﾞ名]
 FROM [WTM_仕入先ユーザ参照可能店舗設定_ユーザ明細] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [ﾕｰｻﾞID] = :userId
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('userId', $userId);

        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }
    //endregion

    //region ワークテーブル(WTM_仕入先ユーザ参照可能店舗設定)の操作関連のメソッド群
    /**
     * ワークテーブル(WTM_仕入先ユーザ参照可能店舗設定)登録処理。
     *
     *
     * @param string $createDateTime [WTM_仕入先ユーザ参照可能店舗設定].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertTenpoWorkTable(string $createDateTime, array $criteria): int
    {
        //事前削除
        $this->deleteTenpoWorkTable($createDateTime);
        //INSERT実行
        return $this->insertTenpoWorkByCriteria($createDateTime, $criteria);
    }

    /**
     * ワークテーブル(WTM_仕入先ユーザ参照可能店舗設定)事前削除
     *
     *
     * @param string $createDateTime [WTM_仕入先ユーザ参照可能店舗設定_ユーザ明細].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteTenpoWorkTable(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [WTM_仕入先ユーザ参照可能店舗設定]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * 検索条件指定によるワークテーブル(WTM_仕入先ユーザ参照可能店舗設定)登録処理。
     *
     *
     * @param string $createDateTime [WTM_仕入先ユーザ参照可能店舗設定].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertTenpoWorkByCriteria(string $createDateTime, array $criteria): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WTM_仕入先ユーザ参照可能店舗設定] (
    [作成日時]
    , [AspitID]
    , [店舗行番号]
    , [参照可能]
    , [企業CD]
    , [企業名称]
    , [店舗CD]
    , [店舗名称]
)
SELECT
    :createDateTime AS [作成日時]
    , :aspitId AS [AspitID]
    , TMP.[店舗行番号]
    , CASE
        WHEN EXISTS( SELECT [M_仕入先ユーザ参照不可店舗].[企業CD]
                        FROM [M_仕入先ユーザ参照不可店舗]
                        WHERE [M_仕入先ユーザ参照不可店舗].[企業CD] = :shiiresakiCode
                        AND [M_仕入先ユーザ参照不可店舗].[ﾕｰｻﾞID] = :userId
                        AND [M_仕入先ユーザ参照不可店舗].[参照不可企業CD] = TMP.[企業CD]
                        AND [M_仕入先ユーザ参照不可店舗].[参照不可店舗CD] IN (0, TMP.[店舗CD])
                    )
        THEN 0
        ELSE 1
        END AS [参照可能]
    , TMP.[企業CD]
    , TMP.[企業名称]
    , TMP.[店舗CD]
    , TMP.[店舗名称]
 FROM
    (SELECT
        [企業CD]
        , [企業名称]
        , 0 AS [店舗CD]
        , '' AS [店舗名称]
        , 0 AS [店舗行番号]
    FROM
        [M_企業]
    WHERE [企業CD] = :kigyoCode_01 AND EXISTS(SELECT * FROM (SELECT 0 AS 企業CD) AS 抽出企業 WHERE 抽出企業.[企業CD] = [M_企業].[企業CD])
    UNION ALL
    SELECT
        [企業CD]
        , '' AS [企業名称]
        , [店舗CD]
        , [店舗名称]
        , ROW_NUMBER() OVER (ORDER BY [企業CD], [店舗CD]) AS [店舗行番号]
    FROM
        [M_店舗]
     WHERE [企業CD] = :kigyoCode_02 AND [店舗CD] IN (:tenpoCode_01) AND EXISTS(SELECT * FROM (SELECT 0 AS 企業CD, 0 AS 店舗CD) AS 抽出店舗 WHERE 抽出店舗.[企業CD] = [M_店舗].[企業CD] AND 抽出店舗.[店舗CD] = [M_店舗].[店舗CD])
    UNION ALL
    SELECT
        [企業CD]
        , '' AS [企業名称]
        , [店舗CD]
        , '' AS [店舗名称]
        , null AS [店舗行番号]
    FROM
        [M_店舗]
     WHERE [企業CD] = :kigyoCode_03 AND [店舗CD] NOT IN (:tenpoCode_02) AND EXISTS(SELECT * FROM (SELECT 0 AS 企業CD, 0 AS 店舗CD, null AS 店舗行番号) AS 抽出店舗 WHERE 抽出店舗.[企業CD] = [M_店舗].[企業CD] AND 抽出店舗.[店舗CD] = [M_店舗].[店舗CD])
    ) AS TMP
SQL;
        $aspitSession = $this->getAspitSession();
        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());
        $parameterInfoList->addIntValue('shiiresakiCode', $this->getAspitSession()->workComCode());
        $parameterInfoList->addStrValue('userId', $criteria['userId']);

        //---------------------------------------------------------
        // ここまでがINSERT～SELECT～FROM～JOIN～WHERE句固定条件の部分
        // 残りの条件は後述
        //---------------------------------------------------------

        //--------------------
        // 企業
        //--------------------
        if ($criteria['kigyo'] === "0") {
            //「全ての企業」指定時
            $search = "(SELECT 0 AS 企業CD)";
            if ($criteria['isChoai']) {
                //帳合仕入先用
                $replace = '(' . $this->getSelectedKigyoSubQuery_choai($criteria['tenpoKubun'], $criteria['baseDate'], 'prefix_01') . ')';
            } else {
                //仕入先メーカ用
                $replace = '(' . $this->getSelectedKigyoSubQuery_shiiresaki($criteria['kigyoTenpo'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix_01', ['eigyoshoCode' => $criteria['eigyosho']]) . ')';
            }
            $sql = str_replace($search, $replace, $sql);

            $search = "[企業CD] = :kigyoCode_01 AND";
            $sql = str_replace($search, '', $sql);
        } else {
            //特定の企業を指定時
            //共通関数不使用（抽出企業）
            $search = "AND EXISTS(SELECT * FROM (SELECT 0 AS 企業CD) AS 抽出企業 WHERE 抽出企業.[企業CD] = [M_企業].[企業CD])";
            $sql = str_replace($search, '', $sql);

            $parameterInfoList->addIntValue('kigyoCode_01', $criteria['kigyo']);
        }

        //--------------------
        // 店舗
        //--------------------
        if (!is_array($criteria['tenpo']) || in_array('0', $criteria['tenpo'], true)) {
            //「全ての店舗」指定時
            $search = "(SELECT 0 AS 企業CD, 0 AS 店舗CD)";
            if ($criteria['isChoai']) {
                //帳合仕入先用
                $replace = '(' . $this->getSelectedTenpoSubQuery_choai($criteria['tenpoKubun'], $criteria['baseDate'], 'prefix_02') . ')';
            } else {
                //仕入先メーカ用
                $replace = '(' . $this->getSelectedTenpoSubQuery_shiiresaki($criteria['kigyoTenpo'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix_02', ['eigyoshoCode' => $criteria['eigyosho']]) . ')';
            }
            $sql = str_replace($search, $replace, $sql);

            if ($criteria['kigyo'] === "0") {
                //「全ての店舗」かつ「全ての企業」指定時
                $search = "[企業CD] = :kigyoCode_02 AND [店舗CD] IN (:tenpoCode_01) AND";
                $sql = str_replace($search, '', $sql);
            } else {
                $search = "[店舗CD] IN (:tenpoCode_01) AND";
                $sql = str_replace($search, '', $sql);
                $parameterInfoList->addIntValue('kigyoCode_02', $criteria['kigyo']);
            }

        } else {
            //特定の店舗を指定時
            //共通関数不使用（抽出店舗）
            $search = "AND EXISTS(SELECT * FROM (SELECT 0 AS 企業CD, 0 AS 店舗CD) AS 抽出店舗 WHERE 抽出店舗.[企業CD] = [M_店舗].[企業CD] AND 抽出店舗.[店舗CD] = [M_店舗].[店舗CD])";
            $sql = str_replace($search, '', $sql);

            $parameterInfoList->addIntValue('kigyoCode_02', $criteria['kigyo']);

            //店舗取得
            $parameterList = [];
            foreach ($criteria['tenpo'] as $key => $tenpoCode) {
                $suffix = str_pad((string)$key, 4, '0', STR_PAD_LEFT);
                $parameterList[] = ':tenpoCode_01_' . $suffix;
                $parameterInfoList->addIntValue('tenpoCode_01_' . $suffix, $tenpoCode);
            }
            $replace = ' (' . implode(',', $parameterList) . ')';
            $sql = str_replace(' (:tenpoCode_01)', $replace, $sql);
        }
        //--------------------
        // 店舗（明細に表示されない）
        //--------------------
        if (!is_array($criteria['tenpo']) || in_array('0', $criteria['tenpo'], true)) {
            //「全ての店舗」指定時
            if ($criteria['kigyo'] === "0") {
                //「全ての店舗」かつ「全ての企業」指定時
                $search = "[企業CD] = :kigyoCode_03 AND [店舗CD] NOT IN (:tenpoCode_02) AND";
                $sql = str_replace($search, '', $sql);
            } else {
                $search = "AND [店舗CD] NOT IN (:tenpoCode_02)";
                $sql = str_replace($search, '', $sql);
                $parameterInfoList->addIntValue('kigyoCode_03', $criteria['kigyo']);
            }

        } else {
            //特定の店舗を指定時
            //共通関数（抽出店舗）
            $search = "(SELECT 0 AS 企業CD, 0 AS 店舗CD, null AS 店舗行番号)";
            if ($criteria['isChoai']) {
                //帳合仕入先用
                $replace = '(' . $this->getSelectedTenpoSubQuery_choai($criteria['tenpoKubun'], $criteria['baseDate'], 'prefix_03') . ')';
            } else {
                //仕入先メーカ用
                $replace = '(' . $this->getSelectedTenpoSubQuery_shiiresaki($criteria['kigyoTenpo'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix_03', ['eigyoshoCode' => $criteria['eigyosho']]) . ')';
            }
            $sql = str_replace($search, $replace, $sql);
            $parameterInfoList->addIntValue('kigyoCode_03', $criteria['kigyo']);

            //店舗取得
            $parameterList = [];
            foreach ($criteria['tenpo'] as $key => $tenpoCode) {
                $suffix = str_pad((string)$key, 4, '0', STR_PAD_LEFT);
                $parameterList[] = ':tenpoCode_02_' . $suffix;
                $parameterInfoList->addIntValue('tenpoCode_02_' . $suffix, $tenpoCode);
            }
            $replace = ' (' . implode(',', $parameterList) . ')';
            $sql = str_replace(' (:tenpoCode_02)', $replace, $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        if ($criteria['kigyo'] === "0") {
            if ($criteria['isChoai']) {
                //帳合仕入先用
                //抽出企業
                $this->bindSelectedKigyoValue_choai($stmt, $criteria['baseDate'], 'prefix_01', $aspitSession->workComCode());
            } else {
                //仕入先メーカ用
                //抽出企業
                $this->bindSelectedKigyoValue_shiiresaki($stmt, $criteria['kigyoTenpo'], $criteria['baseDate'], 'prefix_01', $aspitSession->workComCode(), $criteria['eigyosho']);
            }
        }
        //店舗
        if (!is_array($criteria['tenpo']) || in_array('0', $criteria['tenpo'], true)) {
            if ($criteria['isChoai']) {
                //帳合仕入先用
                //抽出店舗
                $this->bindSelectedTenpoValue_choai($stmt, $criteria['baseDate'], 'prefix_02', $aspitSession->workComCode());
            } else {
                //仕入先メーカ用
                //抽出店舗
                $this->bindSelectedTenpoValue_shiiresaki($stmt, $criteria['kigyoTenpo'], $criteria['baseDate'], 'prefix_02', $aspitSession->workComCode(), $criteria['eigyosho']);
            }
        } else {
            //店舗（明細に表示されない）
            if ($criteria['isChoai']) {
                //帳合仕入先用
                //抽出店舗
                $this->bindSelectedTenpoValue_choai($stmt, $criteria['baseDate'], 'prefix_03', $aspitSession->workComCode());
            } else {
                //仕入先メーカ用
                //抽出店舗
                $this->bindSelectedTenpoValue_shiiresaki($stmt, $criteria['kigyoTenpo'], $criteria['baseDate'], 'prefix_03', $aspitSession->workComCode(), $criteria['eigyosho']);
            }
        }
        $stmt->bindParameterInfoList($parameterInfoList);
        return $stmt->executeSql();
    }

    /**
     * ワークテーブル(WTM_仕入先ユーザ参照可能店舗設定)更新処理。
     *
     *
     * @param string $createDateTime [WTM_仕入先ユーザ参照可能店舗設定].[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateTenpoWorkByRequestData(string $createDateTime, array $requestData)
    {
        //ページ遷移や更新要求のリクエストによる更新
        $this->updateWorkByRequestData($createDateTime, $requestData);

        //企業行選択による更新
        if (($requestData['checkKigyo'] <> "") and !($requestData['updateFlg'])) {
            $this->updateKigyoWorkByRequestData($createDateTime, $requestData);
        }
    }

    /**
     * ページ遷移や更新要求のリクエストによるワークテーブル(WTM_仕入先ユーザ参照可能店舗設定)更新処理。
     *
     *
     * @param string $createDateTime [WTM_仕入先ユーザ参照可能店舗設定].[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkByRequestData(string $createDateTime, array $requestData)
    {
        //SQL構築（通常の[参照可能]更新）
        $sql = <<<SQL
UPDATE [WTM_仕入先ユーザ参照可能店舗設定] SET
 [参照可能] = :isCheck
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [企業CD] = :rowKigyo
 AND [店舗CD] = :rowTenpo
 AND [店舗行番号] IS NOT null
SQL;
        if (array_key_exists('detailCount', $requestData)) {
            $maxKey = (int)$requestData['detailCount'] - 1;
            for ($key = 0; $key <= $maxKey; $key++) {
                //レコードを１行ずつ更新する
                $requestData += [
                    'check_' . $key    => '0',
                    'rowKigyo_' . $key => '',
                    'rowTenpo_' . $key => '',
                ];

                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindStrValue('createDateTime', $createDateTime);
                $stmt->bindStrValue('aspitId', $this->getAspitID());
                $stmt->bindIntValue('isCheck', $requestData['check_' . $key]);
                $stmt->bindIntValue('rowKigyo', $requestData['rowKigyo_' . $key]);
                $stmt->bindIntValue('rowTenpo', $requestData['rowTenpo_' . $key]);
                //更新処理
                $stmt->executeSql();

            }
        }
    }

    /**
     * 企業行選択によるワークテーブル(WTM_仕入先ユーザ参照可能店舗設定)更新処理。
     *
     *
     * @param string $createDateTime [WTM_仕入先ユーザ参照可能店舗設定].[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateKigyoWorkByRequestData(string $createDateTime, array $requestData)
    {
        //SQL構築（企業行選択時）
        $sql = <<<SQL
UPDATE [WTM_仕入先ユーザ参照可能店舗設定] SET
 [参照可能] = :isCheck
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [企業CD] = :kigyoCode
 AND [店舗行番号] IS NOT null
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        if ($requestData['checkKigyo']) {
            $stmt->bindBoolValue('isCheck', true);
        } else {
            $stmt->bindBoolValue('isCheck', false);
        }
        $stmt->bindIntValue('kigyoCode', $requestData['kigyoCode']);
        //更新処理
        $stmt->executeSql();
    }

    /**
     * [WTM_仕入先ユーザ参照可能店舗設定]レコード取得処理（ページネーションあり）。
     *
     *
     * @param string     $createDateTime [WTM_仕入先ユーザ参照可能店舗設定].[作成日時]
     * @param PagingItem $pagingData     ページネーション用
     * @return PagingItem 検索結果
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSearchTenpoMeisai(string $createDateTime, PagingItem $pagingData): PagingItem
    {
        //SQL構築(件数取得)
        $sql = <<<SQL
SELECT
 COUNT(*) AS 件数
 FROM [WTM_仕入先ユーザ参照可能店舗設定] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [店舗行番号] > 0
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
        }

        //SQL構築(表示用リスト取得)
        $sql = <<<SQL
SELECT
    WTM_参照可能設定.企業CD
    ,WTM_参照可能設定.企業名称
    ,WTM_参照可能設定.店舗CD
    ,WTM_参照可能設定.店舗名称
    ,WTM_参照可能設定.参照可能
    ,WTM_参照可能設定.企業参照可能
FROM
(SELECT
 店舗設定.[作成日時]
,店舗設定.[AspitID]
,店舗設定.[店舗行番号]
,店舗設定.[参照可能]
,店舗設定.[企業CD]
,店舗設定.[企業名称]
,店舗設定.[店舗CD]
,店舗設定.[店舗名称]
,企業設定.[参照可能] AS 企業参照可能
 FROM [WTM_仕入先ユーザ参照可能店舗設定] AS 店舗設定 WITH(NOLOCK)
 LEFT JOIN [WTM_仕入先ユーザ参照可能店舗設定] AS 企業設定 WITH(NOLOCK)
  ON 企業設定.[作成日時] = 店舗設定.[作成日時]
 AND 企業設定.[AspitID] = 店舗設定.[AspitID]
 AND 企業設定.[企業CD] = 店舗設定.[企業CD]
 AND 企業設定.[店舗CD] = 0
 AND 企業設定.[店舗行番号] = 0
 WHERE 店舗設定.[作成日時] = :createDateTime_01
   AND 店舗設定.[AspitID] = :aspitId_01
   AND 店舗設定.[店舗行番号] BETWEEN :rowNumberFrom_01 AND :rowNumberTo_01
UNION ALL
SELECT
 [作成日時]
,[AspitID]
,[店舗行番号]
,[参照可能]
,[企業CD]
,[企業名称]
,[店舗CD]
,[店舗名称]
,[参照可能] AS 企業参照可能
 FROM [WTM_仕入先ユーザ参照可能店舗設定] AS 企業設定 WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime_02
   AND [AspitID] = :aspitId_02
   AND [店舗CD] = 0
   AND [店舗行番号] = 0
   AND EXISTS
   (SELECT * FROM [WTM_仕入先ユーザ参照可能店舗設定] AS 店舗設定 WITH(NOLOCK)
     WHERE 店舗設定.[作成日時] = 企業設定.[作成日時]
       AND 店舗設定.[AspitID] = 企業設定.[AspitID]
       AND 店舗設定.[店舗行番号] BETWEEN :rowNumberFrom_02 AND :rowNumberTo_02
       AND 店舗設定.[企業CD] = 企業設定.[企業CD]
   )
) AS WTM_参照可能設定
ORDER BY
    WTM_参照可能設定.[企業CD], WTM_参照可能設定.[店舗行番号]

SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime_01', $createDateTime);
        $stmt->bindStrValue('aspitId_01', $this->getAspitID());
        $stmt->bindIntValue('rowNumberFrom_01', $pagingData->rowNumberFrom());
        $stmt->bindIntValue('rowNumberTo_01', $pagingData->rowNumberTo());
        $stmt->bindStrValue('createDateTime_02', $createDateTime);
        $stmt->bindStrValue('aspitId_02', $this->getAspitID());
        $stmt->bindIntValue('rowNumberFrom_02', $pagingData->rowNumberFrom());
        $stmt->bindIntValue('rowNumberTo_02', $pagingData->rowNumberTo());

        //複数項目取得
        $pagingData->data = $stmt->selectArrayData();
        return $pagingData;
    }

//endregion

//region updateメソッド

    /**
     * [M_仕入先ユーザ参照不可店舗]のレコード更新処理。
     *
     *
     * @param string $createDateTime [WTM_仕入先ユーザ参照可能店舗設定].[作成日時]
     * @param string $updateDateTime [M_仕入先ユーザ参照不可店舗].[更新日付]
     * @param array  $requestData    画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateRecords(string $createDateTime, string $updateDateTime, array $requestData)
    {
        //企業のチェックがない場合、全店舗が参照不可になるように更新する
        //チェックOFF企業・店舗レコード事前削除
        $this->deleteForDisable($createDateTime, $requestData);
        //チェックOFFの企業レコードINSERT実行
        $this->insertKigyoForDisable($createDateTime, $updateDateTime, $requestData);

        //企業のチェックがある場合、チェックがある店舗を参照可能になるように更新する
        //チェックONのレコード事前削除（※店舗CD=0も含む）
        $this->deleteForEnable($createDateTime, $requestData);
        //チェックOFFの店舗レコードINSERT実行
        $this->insertTenpoForEnable($createDateTime, $updateDateTime, $requestData);
    }

    /**
     * [M_仕入先ユーザ参照不可店舗]のレコード削除処理。(チェックOFF企業・店舗レコード)
     *
     *
     * @param string $createDateTime [WTM_仕入先ユーザ参照可能店舗設定].[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteForDisable(string $createDateTime, array $requestData)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [M_仕入先ユーザ参照不可店舗]
 WHERE  [M_仕入先ユーザ参照不可店舗].[企業CD] = :kigyoCode
   AND [M_仕入先ユーザ参照不可店舗].[ﾕｰｻﾞID] = :userId
   AND EXISTS
       (SELECT * FROM [WTM_仕入先ユーザ参照可能店舗設定]
        WHERE [WTM_仕入先ユーザ参照可能店舗設定].[作成日時] = :createDateTime
          AND [WTM_仕入先ユーザ参照可能店舗設定].[AspitID] = :aspitId
          AND [WTM_仕入先ユーザ参照可能店舗設定].[参照可能] = 0
          AND [WTM_仕入先ユーザ参照可能店舗設定].[店舗行番号] IS NOT null
          AND [WTM_仕入先ユーザ参照可能店舗設定].[企業CD] = [M_仕入先ユーザ参照不可店舗].[参照不可企業CD]
       )
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);

        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('userId', $requestData['userId']);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());

        //SQL実行
        $stmt->executeSql();
    }

    /**
     * [M_仕入先ユーザ参照不可店舗]のレコード登録処理。(チェックOFFの企業レコード)
     *
     *
     * @param string $createDateTime [WTM_仕入先ユーザ参照可能店舗設定].[作成日時]
     * @param string $updateDateTime [M_仕入先ユーザ参照不可店舗].[更新日付]
     * @param array  $requestData    画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertKigyoForDisable(string $createDateTime, string $updateDateTime, array $requestData)
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [M_仕入先ユーザ参照不可店舗]
([企業CD]
,[ﾕｰｻﾞID]
,[参照不可企業CD]
,[参照不可店舗CD]
,[更新ﾕｰｻﾞID]
,[更新日付]
)
SELECT
 :kigyoCode_01 AS [企業CD]
,:userId_01 AS [ﾕｰｻﾞID]
,[WTM_仕入先ユーザ参照可能店舗設定].[企業CD]
,[WTM_仕入先ユーザ参照可能店舗設定].[店舗CD]
,:logonUserId AS [更新ﾕｰｻﾞID]
,:updateDateTime AS [更新日付]
FROM
    [WTM_仕入先ユーザ参照可能店舗設定]
WHERE
    WTM_仕入先ユーザ参照可能店舗設定.[作成日時] = :createDateTime
    AND WTM_仕入先ユーザ参照可能店舗設定.[AspitID] = :aspitId
    AND WTM_仕入先ユーザ参照可能店舗設定.[参照可能] = 0
    AND WTM_仕入先ユーザ参照可能店舗設定.[店舗CD] = 0
    AND NOT EXISTS (
        SELECT * FROM [M_仕入先ユーザ参照不可店舗]
        WHERE [M_仕入先ユーザ参照不可店舗].[企業CD] = :kigyoCode_02
          AND [M_仕入先ユーザ参照不可店舗].[ﾕｰｻﾞID] = :userId_02
          AND [M_仕入先ユーザ参照不可店舗].[参照不可企業CD] = [WTM_仕入先ユーザ参照可能店舗設定].[企業CD]
          AND [M_仕入先ユーザ参照不可店舗].[参照不可店舗CD] = [WTM_仕入先ユーザ参照可能店舗設定].[店舗CD]
        )
    AND NOT EXISTS (
    SELECT * FROM [WTM_仕入先ユーザ参照可能店舗設定] AS TMP
    WHERE TMP.[作成日時] = [WTM_仕入先ユーザ参照可能店舗設定].[作成日時]
      AND TMP.[AspitID] = [WTM_仕入先ユーザ参照可能店舗設定].[AspitID]
      AND TMP.[企業CD] = [WTM_仕入先ユーザ参照可能店舗設定].[企業CD]
      AND TMP.[参照可能] = 1
    )
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode_01', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('userId_01', $requestData['userId']);
        $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('kigyoCode_02', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('userId_02', $requestData['userId']);

        //更新処理
        $stmt->executeSql();
    }

    /**
     * [M_仕入先ユーザ参照不可店舗]のレコード削除処理。(チェックONのレコード（※店舗CD=0も含む）)
     *
     *
     * @param string $createDateTime [WTM_仕入先ユーザ参照可能店舗設定].[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteForEnable(string $createDateTime, array $requestData)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [M_仕入先ユーザ参照不可店舗]
 WHERE  [M_仕入先ユーザ参照不可店舗].[企業CD] = :kigyoCode
   AND [M_仕入先ユーザ参照不可店舗].[ﾕｰｻﾞID] = :userId
   AND EXISTS
       (SELECT * FROM [WTM_仕入先ユーザ参照可能店舗設定]
        WHERE [WTM_仕入先ユーザ参照可能店舗設定].[作成日時] = :createDateTime
          AND [WTM_仕入先ユーザ参照可能店舗設定].[AspitID] = :aspitId
          AND [WTM_仕入先ユーザ参照可能店舗設定].[参照可能] = 1
          AND [WTM_仕入先ユーザ参照可能店舗設定].[店舗行番号] IS NOT null
          AND [WTM_仕入先ユーザ参照可能店舗設定].[企業CD] = [M_仕入先ユーザ参照不可店舗].[参照不可企業CD]
          AND [WTM_仕入先ユーザ参照可能店舗設定].[店舗CD] = [M_仕入先ユーザ参照不可店舗].[参照不可店舗CD]
       )
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);

        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('userId', $requestData['userId']);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());

        //SQL実行
        $stmt->executeSql();
    }

    /**
     * [M_仕入先ユーザ参照不可店舗]のレコード登録処理。(チェックOFFの店舗レコード)
     *
     *
     * @param string $createDateTime [WTM_仕入先ユーザ参照可能店舗設定].[作成日時]
     * @param string $updateDateTime [M_仕入先ユーザ参照不可店舗].[更新日付]
     * @param array  $requestData    画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertTenpoForEnable(string $createDateTime, string $updateDateTime, array $requestData)
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [M_仕入先ユーザ参照不可店舗]
([企業CD]
,[ﾕｰｻﾞID]
,[参照不可企業CD]
,[参照不可店舗CD]
,[更新ﾕｰｻﾞID]
,[更新日付]
)
SELECT
 :kigyoCode_01 AS [企業CD]
,:userId_01 AS [ﾕｰｻﾞID]
,[WTM_仕入先ユーザ参照可能店舗設定].[企業CD]
,[WTM_仕入先ユーザ参照可能店舗設定].[店舗CD]
,:logonUserId AS [更新ﾕｰｻﾞID]
,:updateDateTime AS [更新日付]
FROM
    [WTM_仕入先ユーザ参照可能店舗設定]
WHERE
WTM_仕入先ユーザ参照可能店舗設定.[作成日時] = :createDateTime
AND WTM_仕入先ユーザ参照可能店舗設定.[AspitID] = :aspitId
AND WTM_仕入先ユーザ参照可能店舗設定.[参照可能] = 0
AND WTM_仕入先ユーザ参照可能店舗設定.[店舗CD] <> 0
AND NOT EXISTS (
    SELECT * FROM [M_仕入先ユーザ参照不可店舗]
    WHERE [M_仕入先ユーザ参照不可店舗].[企業CD] = :kigyoCode_02
      AND [M_仕入先ユーザ参照不可店舗].[ﾕｰｻﾞID] = :userId_02
      AND [M_仕入先ユーザ参照不可店舗].[参照不可企業CD] = [WTM_仕入先ユーザ参照可能店舗設定].[企業CD]
    )
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode_01', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('userId_01', $requestData['userId']);
        $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('kigyoCode_02', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('userId_02', $requestData['userId']);

        //更新処理
        $stmt->executeSql();
    }

//endregion
}
