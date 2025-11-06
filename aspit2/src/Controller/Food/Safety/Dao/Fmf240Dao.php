<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Safety\Dao;

//インポート
use App\Common\Dao\AspitStatementForBatch;
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\Food\LDownloadLogDao;
use App\Common\Dao\Food\ZBatchSqlDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Exception\AspitUnexpectedException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Safety\Fmf240Controller;


/**
 * 「承認情報承認一覧」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 23.8.7   V2A9-98食の安心情報サービス　リニューアル 新規作成 by 徳永
 * @version  Rev 24.2.13  V2A9-98食の安心情報サービス　リニューアル(承認依頼通知機能の機能強化) by 中間
 * @version  Rev 24.10.30 V2A9-1136 食の安心　商品情報登録の承認依頼メールについて by 川村
 * @version  Rev 25.11.5  V2A9-1265 食の安心PBメーカーの機能強化（s-1442） by 中間
 */
class Fmf240Dao extends BaseAspitFoodDao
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
                //メーカーログイン時はチェック不要
                return true;
            case UserType::HONBU:
            case UserType::TENPO:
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
        if ($this->getAspitSession()->workUserType() === UserType::TENPO) {
            $stmt->bindIntValue('workUserType', UserType::HONBU);
        } else {
            $stmt->bindIntValue('workUserType', $this->getAspitSession()->workUserType());
        }

        //存在チェック
        return $stmt->selectExistData();
    }
    //endregion

    /**
     * 承認ルートの取得処理。
     **
     * @return array 承認ルートリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectShoninRouteData(): array
    {

        //SQL構築
        $sql = <<<SQL
SELECT
[M_FDB承認ルート].[承認ルートCD] AS code
,[M_FDB承認ルート].[承認ルート名称] AS name
,MAX([M_FDB承認ルート詳細].[承認段階]) AS step
FROM [M_FDB承認ルート]
  INNER JOIN [M_FDB承認ルート詳細]
    ON [M_FDB承認ルート詳細].[企業CD] = [M_FDB承認ルート].[企業CD]
    AND [M_FDB承認ルート詳細].[承認ルートCD] = [M_FDB承認ルート].[承認ルートCD]
    AND [M_FDB承認ルート詳細].[利用者区分] = [M_FDB承認ルート].[利用者区分]
WHERE [M_FDB承認ルート].[企業CD] = :kigyoCode
  AND [M_FDB承認ルート].[利用者区分] = :workUserType
GROUP BY [M_FDB承認ルート].[承認ルートCD],[M_FDB承認ルート].[承認ルート名称]
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        if ($this->getAspitSession()->workUserType() === UserType::TENPO) {
            $stmt->bindIntValue('workUserType', UserType::HONBU);
        } else {
            $stmt->bindIntValue('workUserType', $this->getAspitSession()->workUserType());
        }

        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * 承認ルートの取得処理。
     *
     * @param string $approveUserId 承認ユーザID
     * @return array 承認ルートリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectShoninRouteData_forShonin(string $approveUserId): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [M_FDB承認ルート].[承認ルートCD]
,[M_FDB承認ルート].[承認ルート名称]
 FROM [M_FDB承認ルート] WITH(NOLOCK)
 INNER JOIN [M_FDB承認ルート詳細] WITH(NOLOCK)
 ON [M_FDB承認ルート詳細].[企業CD] = [M_FDB承認ルート].[企業CD]
 AND [M_FDB承認ルート詳細].[承認ルートCD] = [M_FDB承認ルート].[承認ルートCD]
 AND [M_FDB承認ルート詳細].[利用者区分] = [M_FDB承認ルート].[利用者区分]
 WHERE [M_FDB承認ルート].[企業CD] = :kigyoCode
 AND [M_FDB承認ルート].[利用者区分] = :workUserType
 AND [M_FDB承認ルート詳細].[承認ユーザID] = :approveUserId
 AND [M_FDB承認ルート詳細].[承認段階] = 1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        if ($this->getAspitSession()->workUserType() === UserType::TENPO) {
            $stmt->bindIntValue('workUserType', UserType::HONBU);
        } else {
            $stmt->bindIntValue('workUserType', $this->getAspitSession()->workUserType());
        }
        $stmt->bindStrValue('approveUserId', $approveUserId);
        //key-value取得
        return $stmt->selectKeyValueData();
    }

    /**
     * 承認担当の取得処理。
     **
     * @return array 承認ルートリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectShoninUserData(): array
    {

        //SQL構築
        $sql = <<<SQL
SELECT
[M_ユーザ].[ﾕｰｻﾞID] AS id
,[M_ユーザ].[ﾕｰｻﾞ名] AS name
FROM [M_ユーザ]
WHERE [M_ユーザ].[企業CD] = :kigyoCode
  AND [M_ユーザ].[利用者区分] = :workUserType
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        if ($this->getAspitSession()->workUserType() === UserType::TENPO) {
            $stmt->bindIntValue('workUserType', UserType::HONBU);
        } else {
            $stmt->bindIntValue('workUserType', $this->getAspitSession()->workUserType());
        }

        //複数項目取得
        return $stmt->selectKeyValueData();
    }

    //ワーク共通-----------------------------------
    //region ワークテーブルの操作関連のサンプルメソッド群
    /**
     * ワークテーブル事前削除
     *
     * @param string $createDateTime [WM_FDB商品情報承認一覧].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkTable(string $createDateTime)
    {
        //SQL構築（※DELETE文はなぜかdbo.から始めないと警告になる）
        $sql = <<<SQL
DELETE FROM dbo.[WM_FDB商品情報承認一覧]
WHERE dbo.[WM_FDB商品情報承認一覧].AspitID = :aspitID
    AND dbo.[WM_FDB商品情報承認一覧].作成日時 = :createDateTime
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $createDateTime);

        //SQL実行
        $stmt->executeSql();
    }
    //endregion

    //商品情報承認-----------------------------------
    //region 商品情報承認 - ワークテーブルの操作関連のサンプルメソッド群
    /**
     * [WM_FDB商品情報承認一覧]ワークテーブル登録処理。
     *
     * @param string $createDateTime [WM_FDB商品情報承認一覧].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkTableList_forShonin(string $createDateTime, array $criteria): void
    {
        //事前削除
        $this->deleteWorkTable($createDateTime);
        //INSERT実行
        $this->insertWorkTable_forShonin($createDateTime, $criteria);

    }

    /**
     * ワークテーブル登録
     *
     * @param string $createDateTime [WM_FDB商品情報承認一覧].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkTable_forShonin(string $createDateTime, array $criteria): void
    {
        $stmt = $this->getStmt_insertWorkTableByShonin($createDateTime, $criteria);
        //登録処理実行
        $stmt->executeSql();
    }

    /**
     * チェックの状態を反映する
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return int 更新系SQL実行によって作用した行数
     *
     * @throws AspitDatabaseException
     */
    public function updateWorkTable_forShonin(array $requestData): int
    {
        // 行ごとの配列に持ち替える
        $rowData = [];
        for ($i = 0; $i < (int)$requestData['detailCount']; $i++) {
            if (array_key_exists('rowNumber_' . $i, $requestData)) {
                $rowData[$i]['check'] = $requestData['check_' . $i] ? '1' : '0';
                $rowData[$i]['rowNumber'] = $requestData['rowNumber_' . $i];
                $rowData[$i]['selectShoninRoute'] = is_null($requestData['selectShoninRoute_' . $i]) ? '0' : $requestData['selectShoninRoute_' . $i];
            }
        }
        //SQL構築
        $sql = <<<SQL
UPDATE [WM_FDB商品情報承認一覧] SET
   [WM_FDB商品情報承認一覧].[処理対象ﾌﾗｸﾞ] = :check
WHERE [WM_FDB商品情報承認一覧].[作成日時] = :createDateTime
  AND [WM_FDB商品情報承認一覧].[AspitID] = :aspitID
  AND [WM_FDB商品情報承認一覧].[企業CD] = :kigyoCode
  AND [WM_FDB商品情報承認一覧].[利用者区分] = :workUserType
  AND [WM_FDB商品情報承認一覧].[行番号] = :rowNumber
SQL;

        //SQL構築(承認ルートセレクトボックス有)
        $sql_route = <<<SQL_ROUTE
UPDATE [WM_FDB商品情報承認一覧] SET
   [WM_FDB商品情報承認一覧].[処理対象ﾌﾗｸﾞ] = :check
   ,[WM_FDB商品情報承認一覧].[選択承認ルート] = :selectShoninRoute
FROM [WM_FDB商品情報承認一覧] AS 商品情報承認一覧
WHERE 商品情報承認一覧.[作成日時] = :createDateTime
  AND 商品情報承認一覧.[AspitID] = :aspitID
  AND 商品情報承認一覧.[企業CD] = :kigyoCode
  AND 商品情報承認一覧.[利用者区分] = :workUserType
  AND 商品情報承認一覧.[行番号] = :rowNumber
SQL_ROUTE;
        $count = 0;
        foreach ($rowData as $item) {
            //プリペアドステートメント
            if ($item['selectShoninRoute'] === "0") {
                //承認ルートセレクトボックスが無い場合、承認チェックボックスの更新
                $stmt = $this->prepare($sql);
            } else {
                //承認ルートセレクトボックスがある場合、承認チェックボックス、選択承認ルート、承認担当ユーザIDの更新
                $stmt = $this->prepare($sql_route);
                $stmt->bindIntValue('selectShoninRoute', $item['selectShoninRoute']);
            }
            $stmt->bindIntValue('check', $item['check']);
            $stmt->bindIntValue('rowNumber', $item['rowNumber']);
            $stmt->bindStrValue('createDateTime', $requestData['createDateTime']);
            $stmt->bindStrValue('aspitID', $this->getAspitID());
            $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
            if ($this->getAspitSession()->workUserType() === UserType::TENPO) {
                $stmt->bindIntValue('workUserType', UserType::HONBU);
            } else {
                $stmt->bindIntValue('workUserType', $this->getAspitSession()->workUserType());
            }
            //SQL実行
            $count += $stmt->executeSql();
        }

        return $count;

    }

    /**
     * [WM_FDB商品情報承認一覧]レコード取得処理（ページネーションあり）。
     *
     * @param string     $createDateTime [WM_FDB商品情報承認一覧].[作成日時]
     * @param PagingItem $pagingData     ページネーション用
     * @return PagingItem 検索結果
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSearchMeisai_forShonin(string $createDateTime, PagingItem $pagingData): PagingItem
    {
        //SQL構築(件数取得)
        $sql = <<<SQL
SELECT
 COUNT(*) AS 件数
 FROM [WM_FDB商品情報承認一覧] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitID
 AND [行番号] > 0
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        try {
            //集約結果取得
            $pagingData->total = $stmt->selectCaluculateFirst();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
        if ($pagingData->total === 0) {
            return $pagingData;
        } else if ($pagingData->total > Fmf240Controller::SEARCH_RESULT_LIMIT) {
            return $pagingData;
        }

        //SQL構築(表示用リスト取得)
        $sql = <<<SQL
SELECT
[WM_FDB商品情報承認一覧].[企業CD]
,[WM_FDB商品情報承認一覧].[処理対象ﾌﾗｸﾞ]
,[WM_FDB商品情報承認一覧].[選択承認ルート]
,[WM_FDB商品情報承認一覧].[承認ユーザID]
,[WM_FDB商品情報承認一覧].[承認ルートCD]
,[WM_FDB商品情報承認一覧].[承認ルート名]
,[WM_FDB商品情報承認一覧].[承認依頼ID]
,[WM_FDB商品情報承認一覧].[ステータス]
,[WM_FDB商品情報承認一覧].[承認ステータス]
,[WM_FDB商品情報承認一覧].[承認段階]
,[WM_FDB商品情報承認一覧].[処理日時]
,[WM_FDB商品情報承認一覧].[承認依頼元CD]
,[WM_FDB商品情報承認一覧].[承認依頼元名]
,[WM_FDB商品情報承認一覧].[メーカー名]
,[WM_FDB商品情報承認一覧].[商品名]
,[WM_FDB商品情報承認一覧].[業者CD]
,[WM_FDB商品情報承認一覧].[メーカーコード]
,[WM_FDB商品情報承認一覧].[メーカープライベートコード]
,[WM_FDB商品情報承認一覧].[共通商品コード]
,ISNULL([M_FDB画像情報_承認前].[拡張子],'') AS 拡張子
,[WM_FDB商品情報承認一覧].[商品情報取得フラグ]
,[WM_FDB商品情報承認一覧].[行番号]
  FROM [WM_FDB商品情報承認一覧] WITH(NOLOCK)
    LEFT JOIN [M_FDB画像情報_承認前]
    ON [WM_FDB商品情報承認一覧].[承認依頼ID] = [M_FDB画像情報_承認前].[承認依頼ID]
    AND [WM_FDB商品情報承認一覧].[業者CD] = [M_FDB画像情報_承認前].[業者CD]
    AND [WM_FDB商品情報承認一覧].[メーカーコード] = [M_FDB画像情報_承認前].[メーカーコード]
    AND [WM_FDB商品情報承認一覧].[メーカープライベートコード] = [M_FDB画像情報_承認前].[メーカープライベートコード]
    AND [WM_FDB商品情報承認一覧].[共通商品コード] = [M_FDB画像情報_承認前].[共通商品コード]
    AND [M_FDB画像情報_承認前].[画像区分] = 'G01'
 WHERE [作成日時] = :createDateTime
   AND [AspitID] = :aspitID
   AND [行番号] BETWEEN :rowNumberFrom AND :rowNumberTo
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindIntValue('rowNumberFrom', $pagingData->rowNumberFrom());
        $stmt->bindIntValue('rowNumberTo', $pagingData->rowNumberTo());

        //複数項目取得
        $data = $stmt->selectArrayData();

        //[WM_FDB商品情報承認一覧]リストデータを明細表示用に変換
        $pagingData->data = $this->convertListData_forShonin($data);

        return $pagingData;
    }

    /**
     * 画面表示以外の承認チェックの存在チェック
     *
     * @param string     $createDateTime [WM_FDB商品情報承認一覧].[作成日時]
     * @param PagingItem $pagingData     ページネーション用
     * @return bool レコードありの場合true
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistShoninOtherPage(string $createDateTime, PagingItem $pagingData): bool
    {
        //SQL構築(表示用リスト取得)
        $sql = <<<SQL
SELECT *
  FROM [WM_FDB商品情報承認一覧] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
   AND [AspitID] = :aspitID
   AND [行番号] NOT BETWEEN :rowNumberFrom AND :rowNumberTo
   AND [処理対象ﾌﾗｸﾞ] = 0
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindIntValue('rowNumberFrom', $pagingData->rowNumberFrom());
        $stmt->bindIntValue('rowNumberTo', $pagingData->rowNumberTo());

        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * [WM_FDB商品情報承認一覧]リストデータを明細表示用に変換する。
     *
     * @param array $data 変換前の[WM_FDB商品情報承認一覧]リストデータ
     * @return array      変換後の[WM_FDB商品情報承認一覧]リストデータ
     */
    private function convertListData_forShonin(array $data): array
    {
        $status = '';
        $shoninStatus = '';

        foreach ($data as &$row) {
            switch ($row['ステータス']) {
                case 1:
                    $status = '新規';
                    break;
                case 2:
                    $status = '更新';
                    break;
            }
            $row += ['ステータス_表示' => $status];

            switch ($row['承認ステータス']) {
                case 0:
                    if ($row['承認段階'] === '0' || $row['承認段階'] === '1') {
                        $shoninStatus = '未承認';
                    } else {
                        $shoninStatus = $row['承認段階'] . '次承認待ち';
                    }
                    break;
                case 9:
                    $shoninStatus = '却下';
                    break;
            }
            $row += ['承認ステータス_表示' => $shoninStatus];
        }

        return $data;
    }

    //endregion

    //承認履歴-----------------------------------
    //region 承認履歴
    /**
     * [WM_FDB商品情報承認一覧]ワークテーブル登録処理。
     *
     * @param string $createDateTime [WM_FDB商品情報承認一覧].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkTableList_forHistory(string $createDateTime, array $criteria): void
    {
        //事前削除
        $this->deleteWorkTable($createDateTime);
        //INSERT実行
        $this->insertWorkTable_forHistory($createDateTime, $criteria);

    }

    /**
     * ワークテーブル登録
     *
     * @param string $createDateTime [WM_FDB商品情報承認一覧].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkTable_forHistory(string $createDateTime, array $criteria): void
    {
        $stmt = $this->getStmt_insertWorkTableByHistory($createDateTime, $criteria);
        //登録処理実行
        $stmt->executeSql();
    }

    /**
     * チェックの状態を反映する
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return int 更新系SQL実行によって作用した行数
     *
     * @throws AspitDatabaseException
     */
    public function updateWorkTable_forHistory(array $requestData): int
    {
        // 行ごとの配列に持ち替える
        $rowData = [];
        for ($i = 0; $i < (int)$requestData['detailCount']; $i++) {
            if (array_key_exists('check_' . $i, $requestData)) {
                $rowData[$i]['check'] = ($requestData['check_' . $i] === '1') ? '1' : '0';
                $rowData[$i]['shokuzaiID'] = $requestData['shokuzaiID_' . $i];
            }
        }
        //SQL構築
        $sql = <<<SQL
UPDATE [WM_FDB商品情報承認一覧] SET
   [処理対象ﾌﾗｸﾞ] = :check
 WHERE [作成日時] = :createDateTime
  AND [AspitID] = :aspitID
  AND [企業CD] = :kigyoCode
  AND [利用者区分] = :workUserType
SQL;
        $count = 0;
        foreach ($rowData as $item) {
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('check', $item['check']);
            $stmt->bindStrValue('createDateTime', $requestData['createDateTime']);
            $stmt->bindStrValue('aspitID', $this->getAspitID());
            $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
            if ($this->getAspitSession()->workUserType() === UserType::TENPO) {
                $stmt->bindIntValue('workUserType', UserType::HONBU);
            } else {
                $stmt->bindIntValue('workUserType', $this->getAspitSession()->workUserType());
            }
            //SQL実行
            $count += $stmt->executeSql();
        }

        return $count;

    }

    /**
     * [WM_FDB商品情報承認一覧]レコード取得処理（ページネーションあり）。
     *
     * @param string     $createDateTime [WM_FDB商品情報承認一覧].[作成日時]
     * @param PagingItem $pagingData     ページネーション用
     * @return PagingItem 検索結果
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSearchMeisai_forHistory(string $createDateTime, PagingItem $pagingData): PagingItem
    {
        //SQL構築(件数取得)
        $sql = <<<SQL
SELECT
 COUNT(*) AS 件数
 FROM [WM_FDB商品情報承認一覧] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitID
 AND [行番号] > 0
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        try {
            //集約結果取得
            $pagingData->total = $stmt->selectCaluculateFirst();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }

        //SQL構築(表示用リスト取得)
        $sql = <<<SQL
SELECT
[WM_FDB商品情報承認一覧].[企業CD]
,[WM_FDB商品情報承認一覧].[承認ルートCD]
,[WM_FDB商品情報承認一覧].[承認ルート名]
,[WM_FDB商品情報承認一覧].[承認依頼ID]
,[WM_FDB商品情報承認一覧].[処理ユーザID]
,[WM_FDB商品情報承認一覧].[ステータス]
,[WM_FDB商品情報承認一覧].[承認ステータス]
,[WM_FDB商品情報承認一覧].[承認段階]
,[WM_FDB商品情報承認一覧].[処理日時]
,[WM_FDB商品情報承認一覧].[承認依頼元CD]
,[WM_FDB商品情報承認一覧].[承認依頼元名]
,[WM_FDB商品情報承認一覧].[メーカー名]
,[WM_FDB商品情報承認一覧].[商品名]
,[WM_FDB商品情報承認一覧].[業者CD]
,[WM_FDB商品情報承認一覧].[メーカーコード]
,[WM_FDB商品情報承認一覧].[メーカープライベートコード]
,[WM_FDB商品情報承認一覧].[共通商品コード]
,CASE
  WHEN [WM_FDB商品情報承認一覧].[商品情報取得フラグ] = 0 THEN ISNULL([M_FDB画像情報_承認前].[拡張子],'')
  WHEN [WM_FDB商品情報承認一覧].[商品情報取得フラグ] = 1 THEN ISNULL([M_FDB画像情報_企業].[拡張子],'')
  WHEN [WM_FDB商品情報承認一覧].[商品情報取得フラグ] = 2 THEN ISNULL([M_FDB画像情報].[拡張子],'')
END AS 拡張子
,[WM_FDB商品情報承認一覧].[商品情報取得フラグ]
,[WM_FDB商品情報承認一覧].[前回メール送信日時]
,[WM_FDB商品情報承認一覧].[却下理由]
  FROM [WM_FDB商品情報承認一覧] WITH(NOLOCK)
  LEFT JOIN [M_FDB画像情報_承認前]
    ON [WM_FDB商品情報承認一覧].[承認依頼ID] = [M_FDB画像情報_承認前].[承認依頼ID]
    AND [WM_FDB商品情報承認一覧].[業者CD] = [M_FDB画像情報_承認前].[業者CD]
    AND [WM_FDB商品情報承認一覧].[メーカーコード] = [M_FDB画像情報_承認前].[メーカーコード]
    AND [WM_FDB商品情報承認一覧].[メーカープライベートコード] = [M_FDB画像情報_承認前].[メーカープライベートコード]
    AND [WM_FDB商品情報承認一覧].[共通商品コード] = [M_FDB画像情報_承認前].[共通商品コード]
    AND [M_FDB画像情報_承認前].[画像区分] = 'G01'
  LEFT JOIN [M_FDB画像情報_企業]
    ON [WM_FDB商品情報承認一覧].[業者CD] = [M_FDB画像情報_企業].[企業CD]
    AND [WM_FDB商品情報承認一覧].[メーカーコード] = [M_FDB画像情報_企業].[メーカーコード]
    AND [WM_FDB商品情報承認一覧].[メーカープライベートコード] = [M_FDB画像情報_企業].[メーカープライベートコード]
    AND [WM_FDB商品情報承認一覧].[共通商品コード] = [M_FDB画像情報_企業].[共通商品コード]
    AND [M_FDB画像情報_企業].[画像区分] = 'G01'
  LEFT JOIN [M_FDB画像情報]
    ON [WM_FDB商品情報承認一覧].[業者CD] = [M_FDB画像情報].[業者CD]
    AND [WM_FDB商品情報承認一覧].[メーカーコード] = [M_FDB画像情報].[メーカーコード]
    AND [WM_FDB商品情報承認一覧].[メーカープライベートコード] = [M_FDB画像情報].[メーカープライベートコード]
    AND [WM_FDB商品情報承認一覧].[共通商品コード] = [M_FDB画像情報].[共通商品コード]
    AND [M_FDB画像情報].[画像区分] = 'G01'
 WHERE [作成日時] = :createDateTime
   AND [AspitID] = :aspitID
   AND [行番号] BETWEEN :rowNumberFrom AND :rowNumberTo
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('rowNumberFrom', $pagingData->rowNumberFrom());
        $stmt->bindIntValue('rowNumberTo', $pagingData->rowNumberTo());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        //複数項目取得
        $data = $stmt->selectArrayData();

        //[WM_FDB商品情報承認一覧]リストデータを明細表示用に変換
        $pagingData->data = $this->convertListData_forHistory($data);

        return $pagingData;
    }

    /**
     * [WM_FDB商品情報承認一覧]リストデータを明細表示用に変換する。
     *
     * @param array $data 変換前の[WM_FDB商品情報承認一覧]リストデータ
     * @return array      変換後の[WM_FDB商品情報承認一覧]リストデータ
     */
    private function convertListData_forHistory(array $data): array
    {
        $shoninStatus = '';
        foreach ($data as &$row) {

            switch ($row['承認ステータス']) {
                case 1:
                    $shoninStatus = $row['承認段階'] . '次承認済';
                    break;
                case 9:
                    $shoninStatus = '却下';
                    break;
            }
            $row += ['承認ステータス_表示' => $shoninStatus];
        }

        return $data;
    }
    //endregion

    //ダウンロード-----------------------------------
    //region kickExeDownload
    /**
     * [Z_バッチ実行SQL]への[WM_FDB商品情報承認一覧]登録SQL登録処理。
     *
     * @param string $createDateTime [WM_FDB商品情報承認一覧].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return string [Z_バッチ実行SQL].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertBatchSql_ForInsertWorkTable(string $createDateTime, array $criteria): string
    {
        //事前削除
        $this->deleteWorkTable($createDateTime);
        //検索条件をバッチ実行SQLに保存し、処理IDを返す
        if ($criteria['searchType'] === '0') {
            //商品情報承認
            $stmt = $this->getStmt_insertWorkTableByShonin($createDateTime, $criteria);
        } else {
            //承認履歴
            $stmt = $this->getStmt_insertWorkTableByHistory($createDateTime, $criteria);
        }

        $dao = new ZBatchSqlDao($this->info);
        return $dao->insertBatchSql($this->programId, $stmt);
    }

    /**
     * 商品情報承認タブ選択時のinsertBatchSql_ForInsertWorkTable()用のステートメントを返却する。
     *
     * [WM_FDB商品情報承認一覧]ワークテーブルへの登録SQLで、検索条件は商品情報承認タブのものを用いる。
     *
     * @param string $createDateTime 検索条件（画面からのリクエストデータ）
     * @param array  $criteria       [WM_FDB商品情報承認一覧].[作成日時]
     * @return AspitStatementForBatch ステートメント
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function getStmt_insertWorkTableByShonin(string $createDateTime, array $criteria): AspitStatementForBatch
    {
        //SQL構築
        $sql = <<<SQL
        INSERT INTO [WM_FDB商品情報承認一覧]
(
     [作成日時]
    ,[AspitID]
    ,[企業CD]
    ,[利用者区分]
    ,[承認依頼ID]
    ,[処理ユーザID]
    ,[ステータス]
    ,[承認ステータス]
    ,[承認段階]
    ,[処理日時]
    ,[承認依頼元CD]
    ,[承認依頼元名]
    ,[承認ユーザID]
    ,[承認ルートCD]
    ,[承認ルート名]
    ,[メーカー名]
    ,[商品名]
    ,[業者CD]
    ,[メーカーコード]
    ,[メーカープライベートコード]
    ,[共通商品コード]
    ,[商品情報取得フラグ]
    ,[行番号]
)
SELECT
    :createDateTime
    ,:aspitID
    ,:kigyoCode
    ,:workUserType_1
    ,[WK_商品情報承認一覧ﾃﾞｰﾀ取得].[承認依頼ID]
    ,[WK_商品情報承認一覧ﾃﾞｰﾀ取得].[処理ユーザID]
    ,[WK_商品情報承認一覧ﾃﾞｰﾀ取得].[ステータス]
    ,[WK_商品情報承認一覧ﾃﾞｰﾀ取得].[承認ステータス]
    ,[WK_商品情報承認一覧ﾃﾞｰﾀ取得].[承認段階]
    ,[WK_商品情報承認一覧ﾃﾞｰﾀ取得].[処理日時]
    ,ISNULL([WK_商品情報承認一覧ﾃﾞｰﾀ取得].[承認依頼_承認依頼元CD],0) AS 承認依頼_承認依頼元CD
    ,[WK_商品情報承認一覧ﾃﾞｰﾀ取得].[承認依頼_承認依頼元名]
    ,[WK_商品情報承認一覧ﾃﾞｰﾀ取得].[承認ユーザID]
    ,[WK_商品情報承認一覧ﾃﾞｰﾀ取得].[承認ルートCD]
    ,[WK_商品情報承認一覧ﾃﾞｰﾀ取得].[承認ルート名]
    ,[WK_商品情報承認一覧ﾃﾞｰﾀ取得].[メーカー名]
    ,[WK_商品情報承認一覧ﾃﾞｰﾀ取得].[商品名]
    ,[WK_商品情報承認一覧ﾃﾞｰﾀ取得].[業者CD]
    ,[WK_商品情報承認一覧ﾃﾞｰﾀ取得].[メーカーコード]
    ,[WK_商品情報承認一覧ﾃﾞｰﾀ取得].[メーカープライベートコード]
    ,[WK_商品情報承認一覧ﾃﾞｰﾀ取得].[共通商品コード]
    ,0 AS 商品情報取得フラグ
    ,99999 AS 行番号
FROM
(SELECT
    [M_FDB商品情報_承認履歴].[承認依頼ID] AS 承認依頼ID
    ,[M_FDB商品情報_承認履歴].[処理ユーザID] AS 処理ユーザID
    ,[M_FDB商品情報_承認履歴].[承認担当企業CD] AS 承認担当企業CD
    ,[M_FDB商品情報_承認履歴].[承認担当利用者区分] AS 利用者区分
    ,[M_FDB商品情報_承認履歴].[ステータス] AS ステータス
    ,[M_FDB商品情報_承認履歴].[承認ステータス] AS 承認ステータス
    ,[M_FDB商品情報_承認履歴].[承認段階] AS 承認段階
    ,CASE
        WHEN [M_FDB商品情報_承認履歴].[承認段階] = 1 AND [M_FDB商品情報_承認履歴].[承認担当利用者区分] = 2 AND [M_FDB商品情報_承認依頼].[メーカー承認ルートCD] IS NOT NULL
        THEN 承認依頼元_承認履歴.[処理日時]
      WHEN [M_FDB商品情報_承認履歴].[承認段階] = 1 AND [M_FDB商品情報_承認履歴].[承認担当利用者区分] = 3 AND [M_FDB商品情報_承認依頼].[仕入先承認ルートCD] IS NOT NULL
        THEN 承認依頼元_承認履歴.[処理日時]
      ELSE 承認履歴_前段階.[処理日時]
    END AS 処理日時
    ,[M_FDB商品情報_承認履歴].[処理ユーザ企業CD] AS 処理ユーザ企業CD
    ,CASE
        WHEN [M_FDB商品情報_承認履歴].[承認担当利用者区分] = 6 THEN [M_FDB商品情報_承認依頼].[メーカーCD]
        WHEN [M_FDB商品情報_承認履歴].[承認担当利用者区分] = 2 THEN [M_FDB商品情報_承認依頼].[仕入先CD]
        WHEN [M_FDB商品情報_承認履歴].[承認担当利用者区分] = 3 THEN [M_FDB商品情報_承認依頼].[企業CD]
    END AS 承認依頼_企業CD
    ,CASE
        WHEN [M_FDB商品情報_承認履歴].[承認担当利用者区分] = 2 THEN [M_FDB商品情報_承認依頼].[メーカーCD]
        WHEN [M_FDB商品情報_承認履歴].[承認担当利用者区分] = 3 THEN [M_FDB商品情報_承認依頼].[仕入先CD]
    END AS 承認依頼_承認依頼元CD
    , CASE
        WHEN [M_FDB商品情報_承認履歴].[承認担当利用者区分] = 2 THEN [M_ﾒｰｶｰ].[ﾒｰｶｰ名称]
        WHEN [M_FDB商品情報_承認履歴].[承認担当利用者区分] = 3 THEN [M_仕入先].[仕入先名称]
    END AS 承認依頼_承認依頼元名
    , ISNULL([M_FDB承認ルート詳細].[承認ユーザID],承認依頼元_承認ルート.承認依頼先ユーザID) AS 承認ユーザID
    ,[M_FDB承認ルート].[承認ルートCD] AS 承認ルートCD
    ,[M_FDB承認ルート].[承認ルート名称] AS 承認ルート名
    ,[M_FDB商品情報_商品基本他_承認前].[メーカー名（正式メーカー名）] AS メーカー名
    ,[M_FDB商品情報_商品基本他_承認前].[商品名・長] AS 商品名
    ,[M_FDB商品情報_商品基本他_承認前].[業者CD] AS 業者CD
    ,[M_FDB商品情報_商品基本他_承認前].[メーカーコード] AS メーカーコード
    ,[M_FDB商品情報_商品基本他_承認前].[メーカープライベートコード] AS メーカープライベートコード
    ,[M_FDB商品情報_商品基本他_承認前].[共通商品コード] AS 共通商品コード
    ,[M_FDB商品情報_表示1_承認前].[一括表示：内容量] AS 規格
FROM [M_FDB商品情報_承認履歴] WITH(NOLOCK)
    INNER JOIN [M_FDB商品情報_承認依頼] WITH(NOLOCK)
      ON [M_FDB商品情報_承認履歴].[承認依頼ID] = [M_FDB商品情報_承認依頼].[承認依頼ID]
    LEFT JOIN [M_FDB商品情報_承認履歴] AS 承認履歴_前段階
      ON [M_FDB商品情報_承認履歴].[承認依頼ID] = 承認履歴_前段階.[承認依頼ID]
      AND [M_FDB商品情報_承認履歴].[承認担当利用者区分] = 承認履歴_前段階.[承認担当利用者区分]
      AND 承認履歴_前段階.[承認段階] = [M_FDB商品情報_承認履歴].[承認段階] - 1
    LEFT JOIN [M_FDB承認ルート] WITH(NOLOCK)
      ON [M_FDB承認ルート].[承認ルートCD] =
        CASE
            WHEN [M_FDB商品情報_承認履歴].[承認担当利用者区分] = 6 THEN [M_FDB商品情報_承認依頼].[メーカー承認ルートCD]
            WHEN [M_FDB商品情報_承認履歴].[承認担当利用者区分] = 2 THEN [M_FDB商品情報_承認依頼].[仕入先承認ルートCD]
            WHEN [M_FDB商品情報_承認履歴].[承認担当利用者区分] = 3 THEN [M_FDB商品情報_承認依頼].[企業承認ルートCD]
        END
      AND [M_FDB承認ルート].[企業CD] = [M_FDB商品情報_承認履歴].[承認担当企業CD]
      AND [M_FDB承認ルート].[利用者区分] = [M_FDB商品情報_承認履歴].[承認担当利用者区分]
    LEFT JOIN [M_FDB承認ルート] AS 承認依頼元_承認ルート
        ON 承認依頼元_承認ルート.[承認ルートCD] =
        CASE
            WHEN [M_FDB商品情報_承認履歴].[承認担当利用者区分] = 2 THEN [M_FDB商品情報_承認依頼].[メーカー承認ルートCD]
            WHEN [M_FDB商品情報_承認履歴].[承認担当利用者区分] = 3 THEN [M_FDB商品情報_承認依頼].[仕入先承認ルートCD]
        END
      AND 承認依頼元_承認ルート.[企業CD] =
        CASE
            WHEN [M_FDB商品情報_承認履歴].[承認担当利用者区分] = 2 THEN [M_FDB商品情報_承認依頼].[メーカーCD]
            WHEN [M_FDB商品情報_承認履歴].[承認担当利用者区分] = 3 THEN [M_FDB商品情報_承認依頼].[仕入先CD]
        END
      AND 承認依頼元_承認ルート.[利用者区分] =
          CASE
            WHEN [M_FDB商品情報_承認履歴].[承認担当利用者区分] = 2 THEN 6
            WHEN [M_FDB商品情報_承認履歴].[承認担当利用者区分] = 3 THEN 2
        END
    LEFT JOIN [M_FDB承認ルート詳細] WITH(NOLOCK)
      ON [M_FDB承認ルート].[承認ルートCD] = [M_FDB承認ルート詳細].[承認ルートCD]
      AND [M_FDB承認ルート].[企業CD] = [M_FDB承認ルート詳細].[企業CD]
      AND [M_FDB承認ルート].[利用者区分] = [M_FDB承認ルート詳細].[利用者区分]
      AND [M_FDB商品情報_承認履歴].[承認段階] = [M_FDB承認ルート詳細].[承認段階]
    LEFT JOIN [M_FDB商品情報_承認履歴] AS 承認依頼元_承認履歴
      ON 承認依頼元_承認履歴.[承認依頼ID] = [M_FDB商品情報_承認履歴].[承認依頼ID]
      AND 承認依頼元_承認履歴.[承認担当利用者区分] = CASE
        WHEN [M_FDB商品情報_承認履歴].[承認担当利用者区分] = 2 THEN 6
        WHEN [M_FDB商品情報_承認履歴].[承認担当利用者区分] = 3 THEN 2
        END
      AND 承認依頼元_承認履歴.[承認段階] = (
        SELECT TOP 1 承認段階
        FROM [M_FDB商品情報_承認履歴] AS SUB WITH (NOLOCK)
        WHERE
            SUB.承認担当利用者区分 = 承認依頼元_承認履歴.[承認担当利用者区分]
            AND SUB.承認依頼ID = 承認依頼元_承認履歴.[承認依頼ID]
        ORDER BY SUB.承認段階 DESC
      )
    LEFT JOIN [M_FDB商品情報_商品基本他_承認前] WITH(NOLOCK)
      ON [M_FDB商品情報_商品基本他_承認前].[承認依頼ID] = [M_FDB商品情報_承認依頼].[承認依頼ID]
      AND [M_FDB商品情報_商品基本他_承認前].[業者CD] = [M_FDB商品情報_承認依頼].[業者CD]
      AND [M_FDB商品情報_商品基本他_承認前].[メーカーコード] = [M_FDB商品情報_承認依頼].[メーカーコード]
      AND [M_FDB商品情報_商品基本他_承認前].[メーカープライベートコード] = [M_FDB商品情報_承認依頼].[メーカープライベートコード]
      AND [M_FDB商品情報_商品基本他_承認前].[共通商品コード] = [M_FDB商品情報_承認依頼].[共通商品コード]
    LEFT JOIN [M_FDB商品情報_表示1_承認前] WITH(NOLOCK)
      ON [M_FDB商品情報_表示1_承認前].[承認依頼ID] = [M_FDB商品情報_承認依頼].[承認依頼ID]
      AND [M_FDB商品情報_表示1_承認前].[業者CD] = [M_FDB商品情報_承認依頼].[業者CD]
      AND [M_FDB商品情報_表示1_承認前].[メーカーコード] = [M_FDB商品情報_承認依頼].[メーカーコード]
      AND [M_FDB商品情報_表示1_承認前].[メーカープライベートコード] = [M_FDB商品情報_承認依頼].[メーカープライベートコード]
      AND [M_FDB商品情報_表示1_承認前].[共通商品コード] = [M_FDB商品情報_承認依頼].[共通商品コード]
    LEFT JOIN [M_ﾒｰｶｰ] WITH (NOLOCK)
      ON [M_ﾒｰｶｰ].[AspitﾒｰｶｰCD] = [M_FDB商品情報_承認依頼].[メーカーCD]
    LEFT JOIN [M_仕入先] WITH (NOLOCK)
      ON [M_仕入先].[仕入先CD] = [M_FDB商品情報_承認依頼].[仕入先CD]
) AS [WK_商品情報承認一覧ﾃﾞｰﾀ取得]

WHERE [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[承認ステータス] = 0
  AND [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[承認依頼_企業CD] = :selfKigyoCode
  AND [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[利用者区分] = :workUserType_2
SQL;

        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('aspitID', $this->getAspitID());
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        if ($this->getAspitSession()->workUserType() === UserType::TENPO) {
            $parameterInfoList->addIntValue('workUserType_1', UserType::HONBU);
            $parameterInfoList->addIntValue('workUserType_2', UserType::HONBU);
        } else {
            $parameterInfoList->addIntValue('workUserType_1', $this->getAspitSession()->workUserType());
            $parameterInfoList->addIntValue('workUserType_2', $this->getAspitSession()->workUserType());
        }
        $parameterInfoList->addIntValue('selfKigyoCode', $this->getAspitSession()->workComCode());

        //承認依頼元(メーカーログイン時は非表示)
        if ($this->getAspitSession()->workUserType() !== UserType::MAKER) {
            switch ($criteria['selectRequester']) {
                case "all":
                    break;
                case "self":
                    $sql .= " AND [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[承認依頼_承認依頼元CD] IS NULL";
                    break;
                default:
                    $sql .= " AND [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[承認依頼_承認依頼元CD] = :selectRequester";
                    $parameterInfoList->addIntValue('selectRequester', $criteria['selectRequester']);
            }
        }

        //承認ルート：商品情報承認タブのみ
        if ($criteria['searchType'] === "0" && $criteria['selectShoninRoute'] <> "0") {
            $sql .= " AND [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[承認ルートCD] = :selectShoninRoute";
            $parameterInfoList->addIntValue('selectShoninRoute', $criteria['selectShoninRoute']);
        }

        //最終承認ステータス
        $shoninWait = [];
        for ($i = 1; $i <= 5; $i++) {
            if ($criteria['shoninWait_' . $i]) {
                if ($i === 1) {
                    $shoninWait[] = 0;
                }
                $shoninWait[] = $i;
            }
        }
        if (count($shoninWait) > 0) {
            $sql .= " AND [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[承認段階] IN ( " . implode(',', $shoninWait) . ")";
        }

        //未承認（新規/更新）：商品情報承認タブのみ
        if ($criteria['searchType'] === "0" && $criteria['notShonin'] <> "0") {
            $sql .= " AND [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[ステータス] = :notShonin";
            $parameterInfoList->addIntValue('notShonin', $criteria['notShonin']);
        }

        //承認担当
        switch ($criteria['radioShoninUser']) {
            case 1:
                $sql .= " AND [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[承認ユーザID] = :logonUserId";
                $parameterInfoList->addStrValue('logonUserId', $this->getAspitSession()->logonUserId());
                break;
            case 2:
                $sql .= " AND [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[承認ユーザID] = :selectShoninUser";
                $parameterInfoList->addStrValue('selectShoninUser', $criteria['selectShoninUser']);
                break;
        }

        //メーカープライベートコード
        switch ($criteria['makerPrivateCodeMethod']) {
            //値指定
            case CodeMethod::VALUE:
                if ($criteria['makerPrivateCodeFrom'] <> "") {
                    $sql .= " AND [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[メーカープライベートコード] = :makerPrivateCodeFrom";
                    $parameterInfoList->addStrValue('makerPrivateCodeFrom', $criteria['makerPrivateCodeFrom']);
                }
                break;
            //範囲指定
            case CodeMethod::RANGE:
                if ($criteria['makerPrivateCodeFrom'] <> "") {
                    $sql .= " AND [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[メーカープライベートコード] >= :makerPrivateCodeFrom";
                    $parameterInfoList->addStrValue('makerPrivateCodeFrom', $criteria['makerPrivateCodeFrom']);
                }
                if ($criteria['makerPrivateCodeTo'] <> "") {
                    $sql .= " AND [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[メーカープライベートコード] <= :makerPrivateCodeTo";
                    $parameterInfoList->addStrValue('makerPrivateCodeTo', $criteria['makerPrivateCodeTo']);
                }
                break;
        }

        //共通商品コード
        switch ($criteria['commonShohinCodeMethod']) {
            case 1:
                if ($criteria['commonShohinCodeFrom'] <> "") {
                    $sql .= " AND [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[共通商品コード] = :commonShohinCodeFrom";
                    $parameterInfoList->addStrValue('commonShohinCodeFrom', $criteria['commonShohinCodeFrom']);
                }
                break;
            case 4:
                if ($criteria['commonShohinCodeFrom'] <> "") {
                    $sql .= " AND [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[共通商品コード] >= :commonShohinCodeFrom";
                    $parameterInfoList->addStrValue('commonShohinCodeFrom', $criteria['commonShohinCodeFrom']);
                }
                if ($criteria['commonShohinCodeTo'] <> "") {
                    $sql .= " AND [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[共通商品コード] <= :commonShohinCodeTo";
                    $parameterInfoList->addStrValue('commonShohinCodeTo', $criteria['commonShohinCodeTo']);
                }
                break;
        }

        //商品名称
        if ($criteria['textShohinName'] <> "") {
            //改行・全角空白を半角空白に変換後、半角空白で分割
            $shohinNameList = explode(" ", str_replace("　", " ", str_replace("\n", " ", str_replace("\r\n", "\n", $criteria['textShohinName']))));
            $tmpList = [];
            foreach ($shohinNameList as $i => $value) {
                if ($this->notEmpty($value)) {
                    $suffix = str_pad((string)$i, 3, '0', STR_PAD_LEFT);
                    $tmpList[] = "([WK_商品情報承認一覧ﾃﾞｰﾀ取得].[商品名] like :textShohinName_$suffix)";
                    $shohinNameLike = $this->formatToFuzzySearch($value);
                    $parameterInfoList->addStrValue('textShohinName_' . $suffix, $shohinNameLike);
                }
            }
            if ($tmpList) {
                if ($criteria['radioShohinName'] === '1') {
                    // いずれかを含む
                    $sql .= ' AND (' . implode(' OR ', $tmpList) . ')';
                } else {
                    // 全て含む
                    $sql .= ' AND (' . implode(' AND ', $tmpList) . ')';
                }
            }
        }

        //規格
        if ($criteria['textStandard'] <> "") {
            //改行・全角空白を半角空白に変換後、半角空白で分割
            $textStandardList = explode(" ", str_replace("　", " ", str_replace("\n", " ", str_replace("\r\n", "\n", $criteria['textStandard']))));
            $tmpList = [];
            foreach ($textStandardList as $i => $value) {
                if ($this->notEmpty($value)) {
                    $suffix = str_pad((string)$i, 3, '0', STR_PAD_LEFT);
                    $tmpList[] = "([WK_商品情報承認一覧ﾃﾞｰﾀ取得].[規格] like :textStandard_$suffix)";
                    $textStandardLike = $this->formatToFuzzySearch($value);
                    $parameterInfoList->addStrValue('textStandard_' . $suffix, $textStandardLike);
                }
            }
            if ($tmpList) {
                if ($criteria['radioStandard'] === '1') {
                    // いずれかを含む
                    $sql .= ' AND (' . implode(' OR ', $tmpList) . ')';
                } else {
                    // 全て含む
                    $sql .= ' AND (' . implode(' AND ', $tmpList) . ')';
                }
            }
        }

        //メーカー
        if ($criteria['makerName']) {
            $sql .= ' AND [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[メーカー名] IN (';
            foreach ($criteria['makerName'] as $key => $value) {
                if ($key !== 0) {
                    $sql .= ',';
                }
                $sql .= ':makerName_' . $key;
                $parameterInfoList->addStrValue('makerName_' . $key, $value);
            }
            $sql .= ')';
        }

        //対象期間
        if ($criteria['dateBaseDateFrom_Y'] <> "" && $criteria['dateBaseDateFrom_M'] && $criteria['dateBaseDateFrom_D'] <> "") {
            $dateBaseDateFromStr = $criteria['dateBaseDateFrom_Y'] . '/' . $criteria['dateBaseDateFrom_M'] . '/' . $criteria['dateBaseDateFrom_D'] . ' 00:00:00';
        } else {
            $dateBaseDateFromStr = '1900/01/01 00:00:00';
        }
        $sql .= " AND ([WK_商品情報承認一覧ﾃﾞｰﾀ取得].[処理日時] BETWEEN :dateBaseDateFrom AND :dateBaseDateTo)";
        $parameterInfoList->addStrValue('dateBaseDateFrom', $dateBaseDateFromStr);
        $parameterInfoList->addStrValue('dateBaseDateTo', $criteria['dateBaseDateTo_Y'] . '/' . $criteria['dateBaseDateTo_M'] . '/' . $criteria['dateBaseDateTo_D'] . ' 23:59:59');

        //表示順（行番号）
        switch ($criteria['sequence']) {
            case 1:
                $replace = ',ROW_NUMBER() OVER (ORDER BY [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[処理日時] DESC) AS 行番号';
                break;
            case 2:
                $replace = ',ROW_NUMBER() OVER (ORDER BY [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[メーカープライベートコード]) AS 行番号';
                break;
            case 3:
                $replace = ',ROW_NUMBER() OVER (ORDER BY [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[共通商品コード]) AS 行番号';
                break;
            case 4:
                $replace = ',ROW_NUMBER() OVER (ORDER BY [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[メーカーコード]) AS 行番号';
                break;
            default:
                $replace = ',ROW_NUMBER() OVER (ORDER BY [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[処理日時] DESC) AS 行番号';

        }
        $sql = str_replace(',99999 AS 行番号', $replace, $sql);

        //プリペアドステートメント
        $stmt = $this->prepareForBatch($sql);
        $stmt->bindParameterInfoList($parameterInfoList);

        return $stmt;
    }

    /**
     * insertWorkTableShoninHistory()用のステートメントを返却する。
     *
     * @param string $createDateTime 検索条件（画面からのリクエストデータ）
     * @param array  $criteria       [WM_FDB商品情報承認一覧].[作成日時]
     * @return AspitStatementForBatch ステートメント
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function getStmt_insertWorkTableByHistory(string $createDateTime, array $criteria): AspitStatementForBatch
    {
        //SQL構築
        $sql = <<<SQL
        INSERT INTO [WM_FDB商品情報承認一覧]
(
     [作成日時]
    ,[AspitID]
    ,[企業CD]
    ,[利用者区分]
    ,[承認依頼ID]
    ,[処理ユーザID]
    ,[ステータス]
    ,[承認ステータス]
    ,[承認段階]
    ,[処理日時]
    ,[承認依頼元CD]
    ,[承認依頼元名]
    ,[承認ルートCD]
    ,[承認ルート名]
    ,[メーカー名]
    ,[商品名]
    ,[業者CD]
    ,[メーカーコード]
    ,[メーカープライベートコード]
    ,[共通商品コード]
    ,[商品情報取得フラグ]
    ,[前回メール送信日時]
    ,[却下理由]
    ,[行番号]
)
SELECT
    :createDateTime
    ,:aspitID
    ,:kigyoCode
    ,:workUserType_1
    ,[WK_商品情報承認一覧ﾃﾞｰﾀ取得].[承認依頼ID]
    ,[WK_商品情報承認一覧ﾃﾞｰﾀ取得].[処理ユーザID]
    ,[WK_商品情報承認一覧ﾃﾞｰﾀ取得].[ステータス]
    ,[WK_商品情報承認一覧ﾃﾞｰﾀ取得].[承認ステータス]
    ,[WK_商品情報承認一覧ﾃﾞｰﾀ取得].[承認段階]
    ,[WK_商品情報承認一覧ﾃﾞｰﾀ取得].[処理日時]
    ,[WK_商品情報承認一覧ﾃﾞｰﾀ取得].[承認依頼_承認依頼元CD]
    ,[WK_商品情報承認一覧ﾃﾞｰﾀ取得].[承認依頼_承認依頼元名]
    ,[WK_商品情報承認一覧ﾃﾞｰﾀ取得].[承認ルートCD]
    ,[WK_商品情報承認一覧ﾃﾞｰﾀ取得].[承認ルート名]
    ,[WK_商品情報承認一覧ﾃﾞｰﾀ取得].[メーカー名]
    ,[WK_商品情報承認一覧ﾃﾞｰﾀ取得].[商品名]
    ,[WK_商品情報承認一覧ﾃﾞｰﾀ取得].[業者CD]
    ,[WK_商品情報承認一覧ﾃﾞｰﾀ取得].[メーカーコード]
    ,[WK_商品情報承認一覧ﾃﾞｰﾀ取得].[メーカープライベートコード]
    ,[WK_商品情報承認一覧ﾃﾞｰﾀ取得].[共通商品コード]
    ,[WK_商品情報承認一覧ﾃﾞｰﾀ取得].[商品情報取得フラグ]
    ,[WK_商品情報承認一覧ﾃﾞｰﾀ取得].[前回メール送信日時]
    ,[WK_商品情報承認一覧ﾃﾞｰﾀ取得].[却下理由]
    ,99999 AS 行番号
FROM
(SELECT
    [M_FDB商品情報_承認履歴].[承認依頼ID] AS 承認依頼ID
    ,[M_FDB商品情報_承認履歴].[処理ユーザID] AS 処理ユーザID
    ,[M_FDB商品情報_承認履歴].[承認担当企業CD] AS 承認担当企業CD
    ,[M_FDB商品情報_承認履歴].[承認担当利用者区分] AS 利用者区分
    ,[M_FDB商品情報_承認履歴].[ステータス] AS ステータス
    ,[M_FDB商品情報_承認履歴].[承認ステータス] AS 承認ステータス
    ,[M_FDB商品情報_承認履歴].[承認段階] AS 承認段階
    ,[M_FDB商品情報_承認履歴].[処理日時] AS 処理日時
    ,[M_FDB商品情報_承認履歴].[処理ユーザ企業CD] AS 処理ユーザ企業CD
    ,CASE
        WHEN [M_FDB商品情報_承認履歴].[承認担当利用者区分] = 6 THEN [M_FDB商品情報_承認依頼].[メーカーCD]
        WHEN [M_FDB商品情報_承認履歴].[承認担当利用者区分] = 2 THEN [M_FDB商品情報_承認依頼].[仕入先CD]
        WHEN [M_FDB商品情報_承認履歴].[承認担当利用者区分] = 3 THEN [M_FDB商品情報_承認依頼].[企業CD]
    END AS 承認依頼_企業CD
    ,CASE
        WHEN [M_FDB商品情報_承認履歴].[承認担当利用者区分] = 2 THEN [M_FDB商品情報_承認依頼].[メーカーCD]
        WHEN [M_FDB商品情報_承認履歴].[承認担当利用者区分] = 3 THEN [M_FDB商品情報_承認依頼].[仕入先CD]
    END AS 承認依頼_承認依頼元CD
    ,CASE
        WHEN [M_FDB商品情報_承認履歴].[承認担当利用者区分] = 2 THEN [M_ﾒｰｶｰ].[ﾒｰｶｰ名称]
        WHEN [M_FDB商品情報_承認履歴].[承認担当利用者区分] = 3 THEN [M_仕入先].[仕入先名称]
    END AS 承認依頼_承認依頼元名
    ,[M_FDB商品情報_承認履歴].[前回メール送信日時] AS 前回メール送信日時
    ,CONVERT(varchar(300), [M_FDB商品情報_承認履歴].[却下理由]) AS 却下理由
    ,[M_FDB承認ルート].[承認ルートCD] AS 承認ルートCD
    ,[M_FDB承認ルート].[承認ルート名称] AS 承認ルート名
    ,[M_FDB承認ルート].[企業CD] AS 承認ルート企業CD
    ,CASE
        WHEN 次承認段階.[承認段階] IS NULL AND [M_FDB商品情報_承認履歴].[承認担当利用者区分] = 3 THEN
            CASE
                WHEN [M_FDB商品情報_承認依頼].[仕入先CD] IS NULL THEN [M_FDB商品情報_商品基本他_企業].[メーカー名（正式メーカー名）] ELSE [M_FDB商品情報_商品基本他].[メーカー名（正式メーカー名）]
            END
        WHEN 次承認段階.[承認段階] IS NULL AND [M_FDB商品情報_承認履歴].[承認担当利用者区分] <> 3 THEN [M_FDB商品情報_商品基本他].[メーカー名（正式メーカー名）]
        WHEN 次承認段階.[承認段階] IS NOT NULL THEN [M_FDB商品情報_商品基本他_承認前].[メーカー名（正式メーカー名）]
    END AS メーカー名
    ,CASE
        WHEN
            次承認段階.[承認段階] IS NULL AND [M_FDB商品情報_承認履歴].[承認担当利用者区分] = 3 THEN
            CASE
                WHEN [M_FDB商品情報_承認依頼].[仕入先CD] IS NULL THEN [M_FDB商品情報_商品基本他_企業].[商品名・長] ELSE [M_FDB商品情報_商品基本他].[商品名・長]
            END
        WHEN 次承認段階.[承認段階] IS NULL AND [M_FDB商品情報_承認履歴].[承認担当利用者区分] <> 3 THEN [M_FDB商品情報_商品基本他].[商品名・長]
        WHEN 次承認段階.[承認段階] IS NOT NULL THEN [M_FDB商品情報_商品基本他_承認前].[商品名・長]
    END AS 商品名
    ,CASE
        WHEN
            次承認段階.[承認段階] IS NULL AND [M_FDB商品情報_承認履歴].[承認担当利用者区分] = 3 THEN
            CASE
                WHEN [M_FDB商品情報_承認依頼].[仕入先CD] IS NULL THEN [M_FDB商品情報_商品基本他_企業].[企業CD] ELSE [M_FDB商品情報_商品基本他].[業者CD]
            END
        WHEN 次承認段階.[承認段階] IS NULL AND [M_FDB商品情報_承認履歴].[承認担当利用者区分] <> 3 THEN [M_FDB商品情報_商品基本他].[業者CD]
        WHEN 次承認段階.[承認段階] IS NOT NULL THEN [M_FDB商品情報_商品基本他_承認前].[業者CD]
    END AS 業者CD
    ,CASE
        WHEN
            次承認段階.[承認段階] IS NULL AND [M_FDB商品情報_承認履歴].[承認担当利用者区分] = 3 THEN
            CASE
                WHEN [M_FDB商品情報_承認依頼].[仕入先CD] IS NULL THEN [M_FDB商品情報_商品基本他_企業].[メーカーコード] ELSE [M_FDB商品情報_商品基本他].[メーカーコード]
            END
        WHEN 次承認段階.[承認段階] IS NULL AND [M_FDB商品情報_承認履歴].[承認担当利用者区分] <> 3 THEN [M_FDB商品情報_商品基本他].[メーカーコード]
        WHEN 次承認段階.[承認段階] IS NOT NULL THEN [M_FDB商品情報_商品基本他_承認前].[メーカーコード]
    END AS メーカーコード
    ,CASE
        WHEN
            次承認段階.[承認段階] IS NULL AND [M_FDB商品情報_承認履歴].[承認担当利用者区分] = 3 THEN
            CASE
                WHEN [M_FDB商品情報_承認依頼].[仕入先CD] IS NULL THEN [M_FDB商品情報_商品基本他_企業].[メーカープライベートコード] ELSE [M_FDB商品情報_商品基本他].[メーカープライベートコード]
            END
        WHEN 次承認段階.[承認段階] IS NULL AND [M_FDB商品情報_承認履歴].[承認担当利用者区分] <> 3 THEN [M_FDB商品情報_商品基本他].[メーカープライベートコード]
        WHEN 次承認段階.[承認段階] IS NOT NULL THEN [M_FDB商品情報_商品基本他_承認前].[メーカープライベートコード]
    END AS メーカープライベートコード
    ,CASE
        WHEN
            次承認段階.[承認段階] IS NULL AND [M_FDB商品情報_承認履歴].[承認担当利用者区分] = 3 THEN
            CASE
                WHEN [M_FDB商品情報_承認依頼].[仕入先CD] IS NULL THEN [M_FDB商品情報_商品基本他_企業].[共通商品コード] ELSE [M_FDB商品情報_商品基本他].[共通商品コード]
            END
        WHEN 次承認段階.[承認段階] IS NULL AND [M_FDB商品情報_承認履歴].[承認担当利用者区分] <> 3 THEN [M_FDB商品情報_商品基本他].[共通商品コード]
        WHEN 次承認段階.[承認段階] IS NOT NULL THEN [M_FDB商品情報_商品基本他_承認前].[共通商品コード]
    END AS 共通商品コード
    ,CASE
        WHEN
            次承認段階.[承認段階] IS NULL AND [M_FDB商品情報_承認履歴].[承認担当利用者区分] = 3 THEN
            CASE
                WHEN [M_FDB商品情報_承認依頼].[仕入先CD] IS NULL THEN [M_FDB商品情報_表示1_企業].[一括表示：内容量] ELSE [M_FDB商品情報_表示1].[一括表示：内容量]
            END
        WHEN 次承認段階.[承認段階] IS NULL AND [M_FDB商品情報_承認履歴].[承認担当利用者区分] <> 3 THEN [M_FDB商品情報_表示1].[一括表示：内容量]
        WHEN 次承認段階.[承認段階] IS NOT NULL THEN [M_FDB商品情報_表示1_承認前].[一括表示：内容量]
    END AS 規格
    ,[M_FDB承認ルート詳細].[承認ユーザID] AS 承認ユーザID
    ,CASE
        WHEN
            次承認段階.[承認段階] IS NULL AND [M_FDB商品情報_承認履歴].[承認担当利用者区分] = 3 THEN
            CASE
                WHEN [M_FDB商品情報_承認依頼].[仕入先CD] IS NULL THEN 1 ELSE 2
            END
        WHEN 次承認段階.[承認段階] IS NULL AND [M_FDB商品情報_承認履歴].[承認担当利用者区分] <> 3 THEN 2
        WHEN 次承認段階.[承認段階] IS NOT NULL THEN 0
    END AS 商品情報取得フラグ
FROM [M_FDB商品情報_承認履歴] WITH(NOLOCK)
    LEFT JOIN [M_FDB商品情報_承認履歴] AS 次承認段階
     ON [M_FDB商品情報_承認履歴].[承認依頼ID] = 次承認段階.[承認依頼ID]
     AND 次承認段階.[承認ステータス] <> 1
     AND 次承認段階.[承認段階] <> 0
    INNER JOIN [M_FDB商品情報_承認依頼] WITH(NOLOCK)
      ON [M_FDB商品情報_承認履歴].[承認依頼ID] = [M_FDB商品情報_承認依頼].[承認依頼ID]
    INNER JOIN [M_FDB承認ルート] WITH(NOLOCK)
      ON [M_FDB承認ルート].[承認ルートCD] =
        CASE
            WHEN [M_FDB商品情報_承認履歴].[承認担当利用者区分] = 6 THEN [M_FDB商品情報_承認依頼].[メーカー承認ルートCD]
            WHEN [M_FDB商品情報_承認履歴].[承認担当利用者区分] = 2 THEN [M_FDB商品情報_承認依頼].[仕入先承認ルートCD]
            WHEN [M_FDB商品情報_承認履歴].[承認担当利用者区分] = 3 THEN [M_FDB商品情報_承認依頼].[企業承認ルートCD]
        END
      AND [M_FDB承認ルート].[企業CD] = [M_FDB商品情報_承認履歴].[承認担当企業CD]
      AND [M_FDB承認ルート].[利用者区分] = [M_FDB商品情報_承認履歴].[承認担当利用者区分]
    INNER JOIN [M_FDB承認ルート詳細] WITH(NOLOCK)
      ON [M_FDB承認ルート].[承認ルートCD] = [M_FDB承認ルート詳細].[承認ルートCD]
      AND [M_FDB承認ルート].[企業CD] = [M_FDB承認ルート詳細].[企業CD]
      AND [M_FDB承認ルート].[利用者区分] = [M_FDB承認ルート詳細].[利用者区分]
      AND [M_FDB商品情報_承認履歴].[承認段階] = [M_FDB承認ルート詳細].[承認段階]

    LEFT JOIN [M_FDB商品情報_商品基本他_承認前] WITH(NOLOCK)
      ON [M_FDB商品情報_商品基本他_承認前].[承認依頼ID] = [M_FDB商品情報_承認依頼].[承認依頼ID]
      AND [M_FDB商品情報_商品基本他_承認前].[業者CD] = [M_FDB商品情報_承認依頼].[業者CD]
      AND [M_FDB商品情報_商品基本他_承認前].[メーカーコード] = [M_FDB商品情報_承認依頼].[メーカーコード]
      AND [M_FDB商品情報_商品基本他_承認前].[メーカープライベートコード] = [M_FDB商品情報_承認依頼].[メーカープライベートコード]
      AND [M_FDB商品情報_商品基本他_承認前].[共通商品コード] = [M_FDB商品情報_承認依頼].[共通商品コード]
    LEFT JOIN [M_FDB商品情報_商品基本他] WITH(NOLOCK)
      ON [M_FDB商品情報_商品基本他].[業者CD] = [M_FDB商品情報_承認依頼].[業者CD]
      AND [M_FDB商品情報_商品基本他].[メーカーコード] = [M_FDB商品情報_承認依頼].[メーカーコード]
      AND [M_FDB商品情報_商品基本他].[メーカープライベートコード] = [M_FDB商品情報_承認依頼].[メーカープライベートコード]
      AND [M_FDB商品情報_商品基本他].[共通商品コード] = [M_FDB商品情報_承認依頼].[共通商品コード]
    LEFT JOIN [M_FDB商品情報_商品基本他_企業] WITH(NOLOCK)
      ON [M_FDB商品情報_商品基本他_企業].[企業CD] = [M_FDB商品情報_承認依頼].[業者CD]
      AND [M_FDB商品情報_商品基本他_企業].[メーカーコード] = [M_FDB商品情報_承認依頼].[メーカーコード]
      AND [M_FDB商品情報_商品基本他_企業].[メーカープライベートコード] = [M_FDB商品情報_承認依頼].[メーカープライベートコード]
      AND [M_FDB商品情報_商品基本他_企業].[共通商品コード] = [M_FDB商品情報_承認依頼].[共通商品コード]

    LEFT JOIN [M_FDB商品情報_表示1_承認前] WITH(NOLOCK)
      ON [M_FDB商品情報_表示1_承認前].[承認依頼ID] = [M_FDB商品情報_承認依頼].[承認依頼ID]
      AND [M_FDB商品情報_表示1_承認前].[業者CD] = [M_FDB商品情報_承認依頼].[業者CD]
      AND [M_FDB商品情報_表示1_承認前].[メーカーコード] = [M_FDB商品情報_承認依頼].[メーカーコード]
      AND [M_FDB商品情報_表示1_承認前].[メーカープライベートコード] = [M_FDB商品情報_承認依頼].[メーカープライベートコード]
      AND [M_FDB商品情報_表示1_承認前].[共通商品コード] = [M_FDB商品情報_承認依頼].[共通商品コード]
    LEFT JOIN [M_FDB商品情報_表示1] WITH(NOLOCK)
      ON [M_FDB商品情報_表示1].[業者CD] = [M_FDB商品情報_承認依頼].[業者CD]
      AND [M_FDB商品情報_表示1].[メーカーコード] = [M_FDB商品情報_承認依頼].[メーカーコード]
      AND [M_FDB商品情報_表示1].[メーカープライベートコード] = [M_FDB商品情報_承認依頼].[メーカープライベートコード]
      AND [M_FDB商品情報_表示1].[共通商品コード] = [M_FDB商品情報_承認依頼].[共通商品コード]
    LEFT JOIN [M_FDB商品情報_表示1_企業] WITH(NOLOCK)
      ON [M_FDB商品情報_表示1_企業].[企業CD] = [M_FDB商品情報_承認依頼].[業者CD]
      AND [M_FDB商品情報_表示1_企業].[メーカーコード] = [M_FDB商品情報_承認依頼].[メーカーコード]
      AND [M_FDB商品情報_表示1_企業].[メーカープライベートコード] = [M_FDB商品情報_承認依頼].[メーカープライベートコード]
      AND [M_FDB商品情報_表示1_企業].[共通商品コード] = [M_FDB商品情報_承認依頼].[共通商品コード]

    LEFT JOIN [M_ﾒｰｶｰ] WITH (NOLOCK)
      ON [M_ﾒｰｶｰ].[AspitﾒｰｶｰCD] = [M_FDB商品情報_承認依頼].[メーカーCD]
    LEFT JOIN [M_仕入先] WITH (NOLOCK)
      ON [M_仕入先].[仕入先CD] = [M_FDB商品情報_承認依頼].[仕入先CD]
) AS [WK_商品情報承認一覧ﾃﾞｰﾀ取得]

WHERE [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[承認依頼_企業CD] = :selfKigyoCode
AND [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[利用者区分] = :workUserType_2
SQL;

        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('aspitID', $this->getAspitID());
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        if ($this->getAspitSession()->workUserType() === UserType::TENPO) {
            $parameterInfoList->addIntValue('workUserType_1', UserType::HONBU);
            $parameterInfoList->addIntValue('workUserType_2', UserType::HONBU);
        } else {
            $parameterInfoList->addIntValue('workUserType_1', $this->getAspitSession()->workUserType());
            $parameterInfoList->addIntValue('workUserType_2', $this->getAspitSession()->workUserType());
        }
        $parameterInfoList->addIntValue('selfKigyoCode', $this->getAspitSession()->workComCode());

        //ステータス（履歴）：承認履歴タブのみ
        if ($criteria['shoninStatus'] !== "0") {
            $sql .= " AND [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[承認ステータス] = :shoninStatus";
            $parameterInfoList->addStrValue('shoninStatus', $criteria['shoninStatus']);
        } else {
            $sql .= " AND [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[承認ステータス] <> 0";
        }

        //承認担当
        switch ($criteria['radioShoninUser']) {
            case 1:
                $sql .= " AND [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[承認ユーザID] = :logonUserId";
                $parameterInfoList->addStrValue('logonUserId', $this->getAspitSession()->logonUserId());
                break;
            case 2:
                $sql .= " AND [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[承認ユーザID] = :selectShoninUser";
                $parameterInfoList->addStrValue('selectShoninUser', $criteria['selectShoninUser']);
                break;
        }

        //メーカープライベートコード
        switch ($criteria['makerPrivateCodeMethod']) {
            //値指定
            case CodeMethod::VALUE:
                if ($this->notEmpty($criteria['makerPrivateCodeFrom'])) {
                    $sql .= " AND [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[メーカープライベートコード] = :makerPrivateCodeFrom";
                    $parameterInfoList->addStrValue('makerPrivateCodeFrom', $criteria['makerPrivateCodeFrom']);
                }
                break;
            //複数指定
            case CodeMethod::MULTIPLE:
                if ($this->notEmpty($criteria['makerPrivateCodeList'])) {
                    $makerPrivateCodeList = array_values(explode("\n", str_replace("\r\n", "\n", $criteria['makerPrivateCodeList'])));
                    $paramMakerPrivateCodeList = [];
                    foreach ($makerPrivateCodeList as $i => $value) {
                        $paramMakerPrivateCodeList[] = ":makerPrivateCode_" . $i;
                        $parameterInfoList->addStrValue('makerPrivateCode_' . $i, $value);
                    }
                    $sql .= " AND ( [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[メーカープライベートコード] IN (" . implode(', ', $paramMakerPrivateCodeList) . "))";
                }
                break;
            //前方一致
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($criteria['makerPrivateCodeFrom'])) {
                    $sql .= " AND [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[メーカープライベートコード] like :makerPrivateCodeFrom";
                    $parameterInfoList->addStrValue('makerPrivateCodeFrom', $criteria['makerPrivateCodeFrom'] . '%');
                }
                break;
            //範囲指定
            case CodeMethod::RANGE:
                if ($this->notEmpty($criteria['makerPrivateCodeFrom'])) {
                    $sql .= " AND [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[メーカープライベートコード] >= :makerPrivateCodeFrom";
                    $parameterInfoList->addStrValue('makerPrivateCodeFrom', $criteria['makerPrivateCodeFrom']);

                }
                if ($this->notEmpty($criteria['makerPrivateCodeTo'])) {
                    $sql .= " AND [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[メーカープライベートコード] <= :makerPrivateCodeTo";
                    $parameterInfoList->addStrValue('makerPrivateCodeTo', $criteria['makerPrivateCodeTo']);
                }
                break;
        }

        //共通商品コード
        switch ($criteria['commonShohinCodeMethod']) {
            //値指定
            case CodeMethod::VALUE:
                if ($this->notEmpty($criteria['commonShohinCodeFrom'])) {
                    $sql .= " AND [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[共通商品コード] = :commonShohinCodeFrom";
                    $parameterInfoList->addStrValue('commonShohinCodeFrom', $criteria['commonShohinCodeFrom']);
                }
                break;
            //複数指定
            case CodeMethod::MULTIPLE:
                if ($this->notEmpty($criteria['commonShohinCodeList'])) {
                    $commonShohinCodeList = array_values(explode("\n", str_replace("\r\n", "\n", $criteria['commonShohinCodeList'])));
                    $paramCommonShohinCodeList = [];
                    foreach ($commonShohinCodeList as $i => $value) {
                        $paramCommonShohinCodeList[] = ":commonShohinCode_" . $i;
                        $parameterInfoList->addStrValue('commonShohinCode_' . $i, $value);
                    }
                    $sql .= " AND ( [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[共通商品コード] IN (" . implode(', ', $paramCommonShohinCodeList) . "))";
                }
                break;
            //前方一致
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($criteria['commonShohinCodeFrom'])) {
                    $sql .= " AND [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[共通商品コード] like :commonShohinCodeFrom";
                    $parameterInfoList->addStrValue('commonShohinCodeFrom', $criteria['commonShohinCodeFrom'] . '%');
                }
                break;
            //範囲指定
            case CodeMethod::RANGE:
                if ($this->notEmpty($criteria['commonShohinCodeFrom'])) {
                    $sql .= " AND [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[共通商品コード] >= :commonShohinCodeFrom";
                    $parameterInfoList->addStrValue('commonShohinCodeFrom', $criteria['commonShohinCodeFrom']);
                }
                if ($this->notEmpty($criteria['commonShohinCodeTo'])) {
                    $sql .= " AND [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[共通商品コード] <= :commonShohinCodeTo";
                    $parameterInfoList->addStrValue('commonShohinCodeTo', $criteria['commonShohinCodeTo']);
                }
                break;
        }

        //商品名称
        if ($criteria['textShohinName'] <> "") {
            //改行・全角空白を半角空白に変換後、半角空白で分割
            $shohinNameList = explode(" ", str_replace("　", " ", str_replace("\n", " ", str_replace("\r\n", "\n", $criteria['textShohinName']))));
            $tmpList = [];
            foreach ($shohinNameList as $i => $value) {
                if ($this->notEmpty($value)) {
                    $suffix = str_pad((string)$i, 3, '0', STR_PAD_LEFT);
                    $tmpList[] = "([WK_商品情報承認一覧ﾃﾞｰﾀ取得].[商品名] like :textShohinName_$suffix)";
                    $shohinNameLike = $this->formatToFuzzySearch($value);
                    $parameterInfoList->addStrValue('textShohinName_' . $suffix, $shohinNameLike);
                }
            }
            if ($tmpList) {
                if ($criteria['radioShohinName'] === '1') {
                    // いずれかを含む
                    $sql .= ' AND (' . implode(' OR ', $tmpList) . ')';
                } else {
                    // 全て含む
                    $sql .= ' AND (' . implode(' AND ', $tmpList) . ')';
                }
            }
        }

        //規格
        if ($criteria['textStandard'] <> "") {
            //改行・全角空白を半角空白に変換後、半角空白で分割
            $textStandardList = explode(" ", str_replace("　", " ", str_replace("\n", " ", str_replace("\r\n", "\n", $criteria['textStandard']))));
            $tmpList = [];
            foreach ($textStandardList as $i => $value) {
                if ($this->notEmpty($value)) {
                    $suffix = str_pad((string)$i, 3, '0', STR_PAD_LEFT);
                    $tmpList[] = "([WK_商品情報承認一覧ﾃﾞｰﾀ取得].[規格] like :textStandard_$suffix)";
                    $textStandardLike = $this->formatToFuzzySearch($value);
                    $parameterInfoList->addStrValue('textStandard_' . $suffix, $textStandardLike);
                }
            }
            if ($tmpList) {
                if ($criteria['radioStandard'] === '1') {
                    // いずれかを含む
                    $sql .= ' AND (' . implode(' OR ', $tmpList) . ')';
                } else {
                    // 全て含む
                    $sql .= ' AND (' . implode(' AND ', $tmpList) . ')';
                }
            }
        }

        //メーカー
        if ($criteria['makerName']) {
            $sql .= ' AND [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[メーカー名] IN (';
            foreach ($criteria['makerName'] as $key => $value) {
                if ($key !== 0) {
                    $sql .= ',';
                }
                $sql .= ':makerName_' . $key;
                $parameterInfoList->addStrValue('makerName_' . $key, $value);
            }
            $sql .= ')';
        }

        //対象期間
        if ($this->notEmpty($criteria['dateBaseDateFrom_Y']) && $this->notEmpty($criteria['dateBaseDateFrom_M']) && $this->notEmpty($criteria['dateBaseDateFrom_D'])) {
            $dateBaseDateFromStr = $criteria['dateBaseDateFrom_Y'] . '/' . $criteria['dateBaseDateFrom_M'] . '/' . $criteria['dateBaseDateFrom_D'] . ' 00:00:00';
        } else {
            $dateBaseDateFromStr = '1900/01/01 00:00:00';
        }
        $sql .= " AND ([WK_商品情報承認一覧ﾃﾞｰﾀ取得].[処理日時] BETWEEN :dateBaseDateFrom AND :dateBaseDateTo)";
        $parameterInfoList->addStrValue('dateBaseDateFrom', $dateBaseDateFromStr);
        $parameterInfoList->addStrValue('dateBaseDateTo', $criteria['dateBaseDateTo_Y'] . '/' . $criteria['dateBaseDateTo_M'] . '/' . $criteria['dateBaseDateTo_D'] . ' 23:59:59');

        //表示順（行番号）
        switch ($criteria['sequence']) {
            case 1:
                $replace = ',ROW_NUMBER() OVER (ORDER BY [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[処理日時] DESC) AS 行番号';
                break;
            case 2:
                $replace = ',ROW_NUMBER() OVER (ORDER BY [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[メーカープライベートコード]) AS 行番号';
                break;
            case 3:
                $replace = ',ROW_NUMBER() OVER (ORDER BY [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[共通商品コード]) AS 行番号';
                break;
            case 4:
                $replace = ',ROW_NUMBER() OVER (ORDER BY [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[メーカーコード]) AS 行番号';
                break;
            default:
                $replace = ',ROW_NUMBER() OVER (ORDER BY [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[処理日時] DESC) AS 行番号';

        }
        $sql = str_replace(',99999 AS 行番号', $replace, $sql);

        //プリペアドステートメント
        $stmt = $this->prepareForBatch($sql);
        $stmt->bindParameterInfoList($parameterInfoList);

        return $stmt;
    }

    /**
     * [L_ダウンロードログF]・[L_ダウンロード検索条件F] への登録処理。
     *
     * @param string $createDateTime 作成日時
     * @param string $fileName       ファイル名
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $programId      プログラムID
     * @return string [L_ダウンロードログF].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertDownloadLogTables(string $createDateTime, string $fileName, array $requestData, string $programId): string
    {
        $criteriaList = $this->createCriteriaList($requestData);

        $dao = new LDownloadLogDao($this->info);
        $shoriId = $dao->insertDownloadLog($createDateTime, $programId, $fileName);
        $dao->insertDownloadCriteria($shoriId, $createDateTime, $criteriaList);
        return $shoriId;
    }

    /**
     * 画面からのリクエストデータを元に検索条件情報リスト$criteriaListを作成する処理。
     *
     * @param array $requestData  画面からのリクエストデータ
     * @return array              [
     *                            'name'  => 検索条件名,
     *                            'value' => 検索条件値,
     *                            ]
     *                            を登録件数分格納した二次元配列
     */
    private function createCriteriaList(array $requestData): array
    {
        $criteriaList = [];

        //ダウンロード対象
        $searchType = $requestData['searchType'];
        if ($searchType === '0') {
            $criteria = '商品情報承認';
        } else {
            $criteria = '承認履歴';
        }
        $criteriaList[] = ['name' => 'ダウンロード対象', 'value' => $criteria];

        //承認依頼元商品:情報承認タブのみ(メーカーログイン時は非表示)
        if ($this->getAspitSession()->workUserType() !== UserType::MAKER && $searchType === "0") {
            $criteriaList[] = ['name' => '承認依頼元', 'value' => $requestData['textRequester']];
        }

        //承認ルート：商品情報承認タブのみ
        if ($searchType === "0") {
            $criteriaList[] = ['name' => '承認ルート', 'value' => $requestData['textShoninRoute']];
        }

        //ステータス（最終処理ステータス + 未承認：商品情報承認タブのみ　or ステータス（履歴）：承認履歴タブのみ）
        $shoninWait = [];
        $criteria = "";
        if ($searchType === "0") {
            for ($i = 1; $i <= 5; $i++) {
                if ($requestData['shoninWait_' . $i]) {
                    $shoninWait[] = $i . "次承認待ち";
                }
            }
            switch ($requestData['notShonin']) {
                case 0:
                    $criteria = "（新規／更新）";
                    break;
                case 1:
                    $criteria = "（新規のみ）";
                    break;
                case 2:
                    $criteria = "（更新のみ）";
                    break;
            }
            $criteriaList[] = ['name' => 'ステータス', 'value' => implode('、', $shoninWait) . $criteria];

        } elseif ($searchType === "1") {
            switch ($requestData['shoninStatus']) {
                case 1:
                    $criteria = "承認済";
                    break;
                case 0:
                    $criteria = "全件";
                    break;
                case 9:
                    $criteria = "却下";
                    break;
            }
            $criteriaList[] = ['name' => 'ステータス', 'value' => $criteria];
        }


        //承認担当
        switch ($requestData['radioShoninUser']) {
            case 1:
                $criteria = 'ログインユーザーが担当する商品のみ';
                break;
            case 2:
                $criteria = $requestData['textShoninUser'] . 'が担当する商品のみ';
                break;
            case 0:
                $criteria = '全ての商品';
                break;
        }
        $criteriaList[] = ['name' => '承認担当', 'value' => $criteria];

        //メーカープライベートコード
        $criteria = '指定無し';
        switch ($requestData['makerPrivateCodeMethod']) {
            //値指定
            case CodeMethod::VALUE:
                if ($this->notEmpty($requestData['makerPrivateCodeFrom'])) {
                    $criteria = $requestData['makerPrivateCodeFrom'] . '（値指定）';
                }
                break;
            //複数指定
            case CodeMethod::MULTIPLE:
                if ($this->notEmpty($requestData['makerPrivateCodeList'])) {
                    $makerPrivateCodeList = explode("\n", str_replace("\r\n", "\n", $requestData['makerPrivateCodeList']));
                    if ($makerPrivateCodeList) {
                        $count = count($makerPrivateCodeList);
                        $criteria = $makerPrivateCodeList[0];
                        if ($count > 1) {
                            $criteria .= ' 他' . ($count - 1) . '件';
                        }
                    }
                }
                break;
            //前方一致
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($requestData['makerPrivateCodeFrom'])) {
                    $criteria = $requestData['makerPrivateCodeFrom'] . '（前方一致）';
                }
                break;
            //範囲指定
            case CodeMethod::RANGE:
                if ($this->notEmpty($requestData['makerPrivateCodeFrom'])) {
                    $criteria = $requestData['makerPrivateCodeFrom'];
                    $criteria .= ' ～ ';
                    if ($this->notEmpty($requestData['makerPrivateCodeTo'])) {
                        $criteria .= $requestData['makerPrivateCodeTo'];
                    }
                } else {
                    if ($this->notEmpty($requestData['makerPrivateCodeTo'])) {
                        $criteria = ' ～ ' . $requestData['makerPrivateCodeTo'];
                    }
                }
                break;
        }
        $criteriaList[] = ['name' => 'メーカープライベートコード', 'value' => $criteria];

        //共通商品コード
        $criteria = '指定無し';
        switch ($requestData['commonShohinCodeMethod']) {
            //値指定
            case CodeMethod::VALUE:
                if ($this->notEmpty($requestData['commonShohinCodeFrom'])) {
                    $criteria = $requestData['commonShohinCodeFrom'] . '（値指定）';
                }
                break;
            //複数指定
            case CodeMethod::MULTIPLE:
                if ($this->notEmpty($requestData['commonShohinCodeList'])) {
                    $commonShohinCodeList = explode("\n", str_replace("\r\n", "\n", $requestData['commonShohinCodeList']));
                    if ($commonShohinCodeList) {
                        $count = count($commonShohinCodeList);
                        $criteria = $commonShohinCodeList[0];
                        if ($count > 1) {
                            $criteria .= ' 他' . ($count - 1) . '件';
                        }
                    }
                }
                break;
            //前方一致
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($requestData['commonShohinCodeFrom'])) {
                    $criteria = $requestData['commonShohinCodeFrom'] . '（前方一致）';
                }
                break;
            //範囲指定
            case CodeMethod::RANGE:
                if ($this->notEmpty($requestData['commonShohinCodeFrom'])) {
                    $criteria = $requestData['commonShohinCodeFrom'];
                    $criteria .= ' ～ ';
                    if ($this->notEmpty($requestData['commonShohinCodeTo'])) {
                        $criteria .= $requestData['commonShohinCodeTo'];
                    }
                } else {
                    if ($this->notEmpty($requestData['commonShohinCodeTo'])) {
                        $criteria = ' ～ ' . $requestData['commonShohinCodeTo'];
                    }
                }
                break;
        }
        $criteriaList[] = ['name' => '共通商品コード', 'value' => $criteria];

        //商品名称
        $criteria = '指定無し';
        if ($this->notEmpty($requestData['textShohinName'])) {
            switch ($requestData['radioShohinName']) {
                case 1:
                    $criteria = '(全てを含む)';
                    break;
                case 2:
                    $criteria = '(いずれかを含む)';
                    break;
                default:
                    $criteria = '';
            }
        }
        $criteriaList[] = ['name' => '商品名称', 'value' => $requestData['textShohinName'] . $criteria];

        //規格
        $criteria = '指定無し';
        if ($this->notEmpty($requestData['textStandard'])) {
            switch ($requestData['radioStandard']) {
                case 1:
                    $criteria = '(全てを含む)';
                    break;
                case 2:
                    $criteria = '(いずれかを含む)';
                    break;
                default:
                    $criteria = '';
            }
        }
        $criteriaList[] = ['name' => '規格', 'value' => $requestData['textStandard'] . $criteria];

        //メーカー
        if ($this->notEmpty($requestData['makerName'])) {
            if (is_array($requestData['makerName']) === true) {
                $criteria = implode("、", $requestData['makerName']);
            } else {
                $criteria = $requestData['makerName'];
            }
        } else {
            $criteria = '指定無し';
        }
        $criteriaList[] = ['name' => 'メーカー', 'value' => $criteria];

        //対象期間
        $dateBaseDateFrom = $requestData['dateBaseDateFrom_Y'] . '/' . $requestData['dateBaseDateFrom_M'] . '/' . $requestData['dateBaseDateFrom_D'];
        $dateBaseDateTo = $requestData['dateBaseDateTo_Y'] . '/' . $requestData['dateBaseDateTo_M'] . '/' . $requestData['dateBaseDateTo_D'];

        if ($this->notEmpty($requestData['dateBaseDateFrom_Y']) && $this->notEmpty($requestData['dateBaseDateFrom_M']) && $this->notEmpty($requestData['dateBaseDateFrom_D'])) {
            $criteria = $dateBaseDateFrom;
            $criteria .= ' ～ ';
            if ($this->notEmpty($requestData['dateBaseDateTo_Y']) && $this->notEmpty($requestData['dateBaseDateTo_M']) && $this->notEmpty($requestData['dateBaseDateTo_D'])) {
                $criteria .= $dateBaseDateTo;
            }
        } else {
            if ($this->notEmpty($requestData['dateBaseDateTo_Y']) && $this->notEmpty($requestData['dateBaseDateTo_M']) && $this->notEmpty($requestData['dateBaseDateTo_D'])) {
                $criteria = ' ～ ' . $dateBaseDateTo;
            } else {
                $criteria = '指定無し';
            }
        }
        $criteriaList[] = ['name' => '対象期間', 'value' => $criteria];

        //表示順
        switch ($requestData['sequence']) {
            case '1':
                $criteria = '処理日時（降順）';
                break;
            case '2':
                $criteria = 'メーカープライベートコード';
                break;
            case '3':
                $criteria = '共通商品コード';
                break;
            case '4':
                $criteria = 'メーカーコード';
                break;
        }
        $criteriaList[] = ['name' => '表示順', 'value' => $criteria];

        return $criteriaList;
    }

    /**
     * [L_ダウンロードログF]と[L_ダウンロード検索条件F] の削除処理。
     *
     * ダウンロード用のバッチ起動処理で通信エラー発生した際に、処理中のレコードを除去するために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $shoriId [L_ダウンロードログF].[処理ID]
     * @return int 削除行数
     */
    public function deleteDownloadLogTables(string $shoriId): int
    {
        $dao = new LDownloadLogDao($this->info);
        return $dao->deleteDownloadLogAndCriteria($shoriId);
    }

//endregion

//region waitDownload-----
    /**
     * [L_ダウンロードログF].[処理ｽﾃｰﾀｽ] の取得処理。
     *
     * @param string $shoriId 処理ID
     * @return string [L_ダウンロードログF].[処理ｽﾃｰﾀｽ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDownloadStatus(string $shoriId): string
    {
        $dao = new LDownloadLogDao($this->info);
        return $dao->selectDownloadStatus($shoriId);
    }

    /**
     * [L_ダウンロードログF].[処理ｽﾃｰﾀｽ]が100未満だった場合に、999(異常終了)に更新する処理。
     *
     * ダウンロード用のバッチ起動処理で起動エラーが発生した際に、処理中のレコードを異常終了にするために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $shoriId [L_ダウンロードログF].[処理ID]
     * @return int 更新行数
     */
    public function updateDownloadLogStatus_ProcessingToFailed(string $shoriId): int
    {
        $dao = new LDownloadLogDao($this->info);
        return $dao->updateDownloadLogStatus_ProcessingToFailed($shoriId);
    }

//endregion

//region 承認実行-----
    /**
     * [L_商品情報承認実行ログ]および、[L_商品情報承認実行ログ_検索条件] の登録処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return string [L_商品情報承認実行ログ].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertShoninLogTables(array $requestData): string
    {
        $shoriId = $this->insertShoninLog($requestData);
        $this->insertShoninCriteria($shoriId, $requestData);
        return $shoriId;
    }

    /**
     * L_商品情報承認実行ログの登録
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return string [L_商品情報承認実行ログ].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertShoninLog(array $requestData): string
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [L_商品情報承認実行ログ]
  ([AspitID]
  ,[作成日時]
  ,[実行日時]
  ,[企業CD]
  ,[実行ﾕｰｻﾞID]
  ,[ComType]
  ,[処理ｽﾃｰﾀｽ]
  )
VALUES
  (:aspitID
  ,:createDateTime
  ,:dateTime
  ,:kigyoCD
  ,:logonUserId
  ,:workUserType
  ,0
  )
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitID', $this->getAspitSession()->aspitId());
        $stmt->bindStrValue('createDateTime', $requestData['createDateTime']);
        $stmt->bindStrValue('dateTime', date_create_immutable()->format(DateTimeUtility::DATE_TIME));
        $stmt->bindIntValue('kigyoCD', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        $stmt->bindIntValue('workUserType', $this->getAspitSession()->workUserType() === UserType::TENPO ? UserType::HONBU : $this->getAspitSession()->workUserType());

        //INSERT実行
        $rowCount = $stmt->executeSql();
        if ($rowCount > 0) {
            //処理IDの取得
            $shoriId = $this->conn->lastInsertId();
            if (is_numeric($shoriId)) {
                return $shoriId;
            } else {
                throw new AspitDatabaseUnexpectedException();
            }
        } else {
            throw new AspitDatabaseUnexpectedException();
        }
    }

    /**
     * L_商品情報承認実行ログ_検索条件の登録
     *
     * @param string $shoriId     [L_商品情報承認実行ログ].[処理ID]
     * @param array  $requestData 画面からのリクエストデータ
     * @return void 登録行数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertShoninCriteria(string $shoriId, array $requestData): void
    {
        $criteriaList = $this->createCriteriaList($requestData);

        //SQL構築
        $sql = <<<SQL
INSERT INTO [L_商品情報承認実行ログ_検索条件]
  ([処理ID]
  ,[表示ID]
  ,[検索条件名]
  ,[検索条件値]
  )
VALUES
  (:shoriId, :orderNumber, :criteriaName, :criteriaValue)
SQL;
        //SQLのVALUE部は置き換えを行う（検索条件名・検索条件値は文字列が長い場合は切り捨てる）
        $suffixList = [];
        $sqlValueList = [];
        foreach ($criteriaList as $index => $criteria) {
            $suffix = str_pad((string)$index, 2, '0', STR_PAD_LEFT);
            $suffixList[$index] = $suffix;
            $sqlValueList[] = "(:shoriId_$suffix, :orderNumber_$suffix, CONVERT(varchar(20), :criteriaName_$suffix), CONVERT(varchar(100), :criteriaValue_$suffix))";
        }
        $sql = str_replace('(:shoriId, :orderNumber, :criteriaName, :criteriaValue)', implode(',', $sqlValueList), $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $orderNumber = 1;
        foreach ($criteriaList as $index => $criteria) {
            $suffix = $suffixList[$index];
            $stmt->bindIntValue('shoriId_' . $suffix, $shoriId);
            $stmt->bindIntValue('orderNumber_' . $suffix, $orderNumber);
            $stmt->bindStrValue('criteriaName_' . $suffix, $criteria['name']);
            $stmt->bindStrValue('criteriaValue_' . $suffix, $criteria['value']);
            $orderNumber++;
        }
        //INSERT実行
        $rowCount = $stmt->executeSql();
        if ($rowCount <= 0) {
            throw new AspitDatabaseUnexpectedException();
        }
    }
//endregion

//region loadLayerShoninHistory-----
    /**
     * [L_商品情報承認実行ログ] の取得処理
     *
     * @param int $keepDays 表示日数
     * @return array [L_商品情報承認実行ログ]の２次元配列
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectShoninLog(int $keepDays): array
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT
 ログ.[処理ID]
,ログ.[実行日時]
,ログ.[実行ﾕｰｻﾞID]
,ログ.[処理ｽﾃｰﾀｽ]
,ログ.[対象件数]
,ログ.[処理件数]
,ログ.[保存先ﾌｧｲﾙﾊﾟｽ]
 FROM [L_商品情報承認実行ログ] AS ログ WITH(NOLOCK)
 WHERE ログ.[実行日時] >= CONVERT(VARCHAR, DATEADD(DAY, -1 * :keepDays, GETDATE()), 111)
 AND ログ.[ComType] = :workUserType
 AND ログ.[企業CD] = :kigyoCode
 ORDER BY ログ.[実行日時] DESC
SQL;
        if ($aspitSession->logonUserType() === UserType::ASPIT) {
            //管理者ユーザは一般ユーザの履歴を参照可能
            $sql = str_replace('AND ログ.[ComType] = :workUserType', '', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('keepDays', $keepDays);
        if ($aspitSession->logonUserType() !== UserType::ASPIT) {
            $stmt->bindIntValue('workUserType', $aspitSession->workUserType() === UserType::TENPO ? UserType::HONBU : $aspitSession->workUserType());
        }
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());

        //２次元配列取得用
        return $stmt->selectArrayData();
    }

    /**
     * [L_商品情報承認実行ログ_検索条件] の取得処理（承認履歴の検索条件の取得）
     *
     * @param int $keepDays 表示日数
     * @return array ３次元配列（ [ 処理ID =>[L_商品情報承認実行ログ_検索条件]の２次元配列 ] という構造）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectShoninCriteria(int $keepDays): array
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT
 [処理ID]
,[表示ID]
,[検索条件名]
,[検索条件値]
 FROM [L_商品情報承認実行ログ_検索条件] WITH(NOLOCK)
 WHERE EXISTS
(SELECT * FROM [L_商品情報承認実行ログ] AS ログ WITH(NOLOCK)
 WHERE ログ.[処理ID] = [L_商品情報承認実行ログ_検索条件].[処理ID]
 AND ログ.[実行日時] >= CONVERT(VARCHAR, DATEADD(DAY, -1 * :keepDays, GETDATE()), 111)
 AND ログ.[ComType] = :workUserType
 AND ログ.[企業CD] = :kigyoCode
)
 ORDER BY
 [処理ID] DESC
,[表示ID]
SQL;
        if ($aspitSession->logonUserType() === UserType::ASPIT) {
            //管理者ユーザは一般ユーザの履歴を参照可能
            $sql = str_replace('AND ログ.[ComType] = :workUserType', '', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('keepDays', $keepDays);
        if ($aspitSession->logonUserType() !== UserType::ASPIT) {
            $stmt->bindIntValue('workUserType', $aspitSession->workUserType() === UserType::TENPO ? UserType::HONBU : $aspitSession->workUserType());
        }
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        //２次元配列取得用
        $list = $stmt->selectArrayData();

        //処理IDをキーとした３次元配列にする
        $resultList = [];
        foreach ($list as $item) {
            $resultList[$item['処理ID']][] = $item;
        }
        return $resultList;
    }

    /**
     * [L_ダウンロードログF] の取得処理。
     *
     * @param string $fcmode   FCMode
     * @param int    $keepDays 表示日数
     * @return array [L_ダウンロードログF]の２次元配列
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDownloadLog(string $fcmode, int $keepDays): array
    {
        $dao = new LDownloadLogDao($this->info);
        return $dao->selectListOfDownloadLog($fcmode, $this->programId, $keepDays);
    }

    /**
     * [L_ダウンロード検索条件F] の取得処理（ダウンロード実行履歴の検索条件の取得）。
     *
     * @param string $fcmode   FCMode
     * @param int    $keepDays 表示日数
     * @return array ３次元配列（ [ 処理ID =>[L_ダウンロード検索条件F]の２次元配列 ] という構造）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDownloadCriteria(string $fcmode, int $keepDays): array
    {
        $dao = new LDownloadLogDao($this->info);
        return $dao->selectListOfDownloadCriteria($fcmode, $this->programId, $keepDays);
    }

    /**
     * [L_ダウンロードログF] の取得処理（ダウンロードファイルパスの取得）。
     *
     * @param string $shoriId   処理ID
     * @param string $fcmode    FCMode
     * @param string $programId プログラムID
     * @return array [ダウンロード指定用のファイル名, ダウンロードさせるファイルのパス]
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコード無し時
     */
    public function selectDownloadFileInfo(string $shoriId, string $fcmode, string $programId): array
    {
        $dao = new LDownloadLogDao($this->info);
        return $dao->selectDownloadFilePaths($shoriId, $fcmode, $programId);
    }

    /**
     * [L_商品情報承認実行ログ] の取得処理（ダウンロードファイルパスの取得）。
     *
     * @param string $shoriId 処理ID
     * @return array [ダウンロード指定用のファイル名, ダウンロードさせるファイルのパス]
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコード無し時
     */
    public function selectShoninErrorFileInfo(string $shoriId): array
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT
 ログ.[実行日時]
,ログ.[保存先ﾌｧｲﾙﾊﾟｽ]
 FROM [L_商品情報承認実行ログ] AS ログ WITH(NOLOCK)
 WHERE ログ.[処理ID] = :shoriId
 AND ログ.[ComType] = :workUserType
 AND ログ.[企業CD] = :kigyoCode
SQL;
        if ($aspitSession->logonUserType() === UserType::ASPIT) {
            //管理者ユーザは一般ユーザの履歴をＤＬ可能
            $sql = str_replace('AND ログ.[ComType] = :workUserType', '', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        if ($aspitSession->logonUserType() !== UserType::ASPIT) {
            $stmt->bindIntValue('workUserType', $this->getAspitSession()->workUserType() === UserType::TENPO ? UserType::HONBU : $this->getAspitSession()->workUserType());
        }
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        //１次元配列取得用
        $fileInfo = $stmt->selectFirstRow();
        /** @noinspection SpellCheckingInspection アスピット指定のファイル名なのでスペルチェックの例外 */
        $fileName = 'error_shouninrireki_' . date_create_immutable($fileInfo['実行日時'])->format('YmdHis') . '.csv';
        $filePath = $fileInfo['保存先ﾌｧｲﾙﾊﾟｽ'];
        return [$fileName, $filePath];
    }

    /**
     * [L_商品情報承認実行ログ].[処理ｽﾃｰﾀｽ] の取得処理。
     *
     * @param string $shoriId 処理ID
     * @return string [L_ダウンロードログF].[処理ｽﾃｰﾀｽ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectShoninStatus(string $shoriId): string
    {
        //SQL構築
        $sql = 'SELECT [処理ｽﾃｰﾀｽ] FROM [L_商品情報承認実行ログ] WITH(NOLOCK) WHERE [処理ID] = :shoriId';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        //単一項目取得用
        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return LStatusCode::NG;
        }
    }
//endregion

//region loadLayerMailPost-----
    /**
     * 承認依頼メールリストの取得処理。
     **
     * @return array 承認依頼メールリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectRequestMailList(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
    SUB.承認担当ユーザID
    , SUB.承認担当企業CD
    , SUB.承認担当ユーザ所属名称
    , SUB.ﾒｰﾙｱﾄﾞﾚｽ
    , MIN(SUB.前回送信日時) AS 前回送信日時
    , COUNT(*) AS 未承認件数
    , SUB.承認依頼先_承認中
    , SUB.承認依頼先ユーザID
    , SUB.承認依頼先企業名称
    , SUB.承認依頼元ユーザID
    , SUB.承認依頼元企業名称
FROM
    (
        SELECT DISTINCT
            M_FDB商品情報_承認依頼.承認依頼ID
            , M_ユーザ.ﾕｰｻﾞID AS 承認担当ユーザID
            , CASE
                WHEN 承認依頼先_承認履歴.承認段階 IS NULL
                    THEN M_FDB商品情報_承認履歴.承認担当企業CD
                ELSE 承認依頼先_承認履歴.承認担当企業CD
                END AS 承認担当企業CD
            , CASE
                WHEN M_ユーザ.利用者区分 = 2
                AND 承認依頼先_承認履歴.承認段階 IS NULL
                    THEN M_仕入先.仕入先略称
                WHEN M_ユーザ.利用者区分 = 3
                AND 承認依頼先_承認履歴.承認段階 IS NULL
                    THEN M_企業.企業略称
                WHEN M_ユーザ.利用者区分 = 6
                AND 承認依頼先_承認履歴.承認段階 IS NULL
                    THEN M_ﾒｰｶｰ.ﾒｰｶｰ略称
                WHEN M_ユーザ.利用者区分 = 2
                AND 承認依頼先_承認履歴.承認段階 IS NOT NULL
                    THEN 承認依頼先_仕入先.仕入先略称
                WHEN M_ユーザ.利用者区分 = 3
                AND 承認依頼先_承認履歴.承認段階 IS NOT NULL
                    THEN 承認依頼先_企業.企業略称
                END AS 承認担当ユーザ所属名称
            , M_ユーザ.ﾒｰﾙｱﾄﾞﾚｽ
            , CASE
                WHEN 承認依頼先_承認履歴.承認段階 IS NULL
                    THEN M_FDB商品情報_承認履歴.前回メール送信日時
                ELSE 承認依頼先_承認履歴.前回メール送信日時
                END AS 前回送信日時
            , CASE
                WHEN 承認依頼先_承認履歴.承認段階 IS NULL
                    THEN NULL
                ELSE 1
                END AS 承認依頼先_承認中
            , M_FDB承認ルート.承認依頼先ユーザID
            , CASE
                WHEN M_ユーザ.利用者区分 = 2
                AND 承認依頼先_承認履歴.承認段階 IS NULL
                    THEN M_仕入先.仕入先名称
                WHEN M_ユーザ.利用者区分 = 3
                AND 承認依頼先_承認履歴.承認段階 IS NULL
                    THEN M_企業.企業名称
                WHEN M_ユーザ.利用者区分 = 6
                AND 承認依頼先_承認履歴.承認段階 IS NULL
                    THEN M_ﾒｰｶｰ.ﾒｰｶｰ名称
                WHEN M_ユーザ.利用者区分 = 2
                AND 承認依頼先_承認履歴.承認段階 IS NOT NULL
                    THEN 承認依頼先_仕入先.仕入先名称
                WHEN M_ユーザ.利用者区分 = 3
                AND 承認依頼先_承認履歴.承認段階 IS NOT NULL
                    THEN 承認依頼先_企業.企業名称
                END AS 承認依頼先企業名称
            , CASE
                WHEN 承認依頼先_承認履歴.承認段階 IS NULL
                    THEN :varLogonUserId_3
                    ELSE 承認依頼元_最終承認.承認ユーザID
                END AS 承認依頼元ユーザID
            , CASE
                WHEN M_FDB商品情報_承認履歴.承認担当利用者区分 = 2
                    THEN M_仕入先.仕入先名称
                WHEN M_FDB商品情報_承認履歴.承認担当利用者区分 = 3
                    THEN M_企業.企業名称
                WHEN M_FDB商品情報_承認履歴.承認担当利用者区分 = 6
                    THEN M_ﾒｰｶｰ.ﾒｰｶｰ名称
                END AS 承認依頼元企業名称
        FROM
            M_FDB商品情報_承認依頼 WITH (NOLOCK)
            INNER JOIN M_FDB商品情報_承認履歴 WITH (NOLOCK)
                ON M_FDB商品情報_承認依頼.承認依頼ID = M_FDB商品情報_承認履歴.承認依頼ID
            INNER JOIN M_FDB承認ルート WITH (NOLOCK)
                ON M_FDB承認ルート.利用者区分 = M_FDB商品情報_承認履歴.承認担当利用者区分
                AND M_FDB承認ルート.企業CD = M_FDB商品情報_承認履歴.承認担当企業CD
                AND M_FDB承認ルート.承認ルートCD = CASE M_FDB商品情報_承認履歴.承認担当利用者区分
                    WHEN 2 THEN M_FDB商品情報_承認依頼.仕入先承認ルートCD
                    WHEN 3 THEN M_FDB商品情報_承認依頼.企業承認ルートCD
                    WHEN 6 THEN M_FDB商品情報_承認依頼.メーカー承認ルートCD
                    END
            INNER JOIN M_FDB承認ルート詳細 WITH (NOLOCK)
                ON M_FDB承認ルート.利用者区分 = M_FDB承認ルート詳細.利用者区分
                AND M_FDB承認ルート.企業CD = M_FDB承認ルート詳細.企業CD
                AND M_FDB承認ルート.承認ルートCD = M_FDB承認ルート詳細.承認ルートCD
                AND M_FDB承認ルート詳細.承認段階 = M_FDB商品情報_承認履歴.承認段階
            INNER JOIN M_FDB承認ルート詳細 AS 承認依頼元_最終承認 WITH (NOLOCK)
                ON 承認依頼元_最終承認.利用者区分 = M_FDB承認ルート.利用者区分
                AND 承認依頼元_最終承認.企業CD = M_FDB承認ルート.企業CD
                AND 承認依頼元_最終承認.承認ルートCD = M_FDB承認ルート.承認ルートCD
                AND 承認依頼元_最終承認.承認段階 = (
                    SELECT
                        TOP 1 承認段階
                    FROM
                        M_FDB承認ルート詳細 AS SUB WITH (NOLOCK)
                    WHERE
                        SUB.利用者区分 = M_FDB承認ルート.利用者区分
                        AND SUB.企業CD = M_FDB承認ルート.企業CD
                        AND SUB.承認ルートCD = M_FDB承認ルート.承認ルートCD
                    ORDER BY
                        SUB.承認段階 DESC
                )
            LEFT JOIN M_仕入先 WITH (NOLOCK)
                ON M_FDB商品情報_承認履歴.承認担当利用者区分 = 2
                AND M_仕入先.仕入先CD = M_FDB商品情報_承認履歴.承認担当企業CD
            LEFT JOIN M_企業 WITH (NOLOCK)
                ON M_FDB商品情報_承認履歴.承認担当利用者区分 = 3
                AND M_企業.企業CD = M_FDB商品情報_承認履歴.承認担当企業CD
            LEFT JOIN M_ﾒｰｶｰ WITH (NOLOCK)
                ON M_FDB商品情報_承認履歴.承認担当利用者区分 = 6
                AND M_ﾒｰｶｰ.ASPITﾒｰｶｰCD = M_FDB商品情報_承認履歴.承認担当企業CD
            LEFT JOIN M_FDB商品情報_承認履歴 AS 前段階_承認履歴 WITH (NOLOCK)
                ON 前段階_承認履歴.承認依頼ID = M_FDB商品情報_承認履歴.承認依頼ID
                AND 前段階_承認履歴.承認担当利用者区分 = M_FDB商品情報_承認履歴.承認担当利用者区分
                AND 前段階_承認履歴.承認段階 = M_FDB商品情報_承認履歴.承認段階 - 1
            LEFT JOIN M_FDB商品情報_承認履歴 AS 承認依頼先_承認履歴 WITH (NOLOCK)
                ON 承認依頼先_承認履歴.承認担当利用者区分 = CASE
                    WHEN M_FDB商品情報_承認履歴.承認担当利用者区分 = 6
                        THEN 2
                    WHEN M_FDB商品情報_承認履歴.承認担当利用者区分 = 2
                        THEN 3
                    ELSE 0
                    END
                AND 承認依頼先_承認履歴.承認依頼ID = M_FDB商品情報_承認履歴.承認依頼ID
                AND 承認依頼先_承認履歴.承認段階 = (
                    SELECT
                        TOP 1 承認段階
                    FROM
                        M_FDB商品情報_承認履歴 AS SUB WITH (NOLOCK)
                    WHERE
                        SUB.承認担当利用者区分 = 承認依頼先_承認履歴.承認担当利用者区分
                        AND SUB.承認依頼ID = 承認依頼先_承認履歴.承認依頼ID
                        AND SUB.承認ステータス = 0
                    ORDER BY
                        SUB.承認段階 DESC
                )
            LEFT JOIN M_FDB承認ルート詳細 AS 承認依頼先_承認ルート詳細 WITH (NOLOCK)
                ON 承認依頼先_承認ルート詳細.利用者区分 = CASE
                    WHEN M_FDB商品情報_承認履歴.承認担当利用者区分 = 6
                        THEN 2
                    WHEN M_FDB商品情報_承認履歴.承認担当利用者区分 = 2
                        THEN 3
                    END
                AND 承認依頼先_承認ルート詳細.企業CD = 承認依頼先_承認履歴.承認担当企業CD
                AND 承認依頼先_承認ルート詳細.承認ルートCD = CASE
                    WHEN M_FDB商品情報_承認履歴.承認担当利用者区分 = 6
                        THEN M_FDB商品情報_承認依頼.仕入先承認ルートCD
                    WHEN M_FDB商品情報_承認履歴.承認担当利用者区分 = 2
                        THEN M_FDB商品情報_承認依頼.企業承認ルートCD
                    END
                AND 承認依頼先_承認ルート詳細.承認段階 = 承認依頼先_承認履歴.承認段階
            LEFT JOIN M_仕入先 AS 承認依頼先_仕入先 WITH (NOLOCK)
                ON 承認依頼先_承認履歴.承認担当利用者区分 = 2
                AND 承認依頼先_仕入先.仕入先CD = M_FDB商品情報_承認依頼.仕入先CD
            LEFT JOIN M_企業 AS 承認依頼先_企業 WITH (NOLOCK)
                ON 承認依頼先_承認履歴.承認担当利用者区分 = 3
                AND 承認依頼先_企業.企業CD = M_FDB商品情報_承認依頼.企業CD
            INNER JOIN M_ユーザ WITH (NOLOCK)
                ON M_ユーザ.企業CD = CASE
                    WHEN 承認依頼先_承認履歴.承認段階 IS NULL
                        THEN M_FDB商品情報_承認履歴.承認担当企業CD
                    ELSE CASE
                        WHEN M_FDB商品情報_承認履歴.承認担当利用者区分 = 2
                            THEN M_FDB商品情報_承認依頼.企業CD
                        WHEN M_FDB商品情報_承認履歴.承認担当利用者区分 = 6
                            THEN M_FDB商品情報_承認依頼.仕入先CD
                        END
                    END
                AND M_ユーザ.ﾕｰｻﾞID = CASE
                    WHEN 承認依頼先_承認履歴.承認段階 IS NULL
                        THEN M_FDB承認ルート詳細.承認ユーザID
                    WHEN 承認依頼先_承認履歴.承認段階 = 1
                        THEN M_FDB承認ルート.承認依頼先ユーザID
                    WHEN 承認依頼先_承認履歴.承認段階 > 1
                        THEN 承認依頼先_承認ルート詳細.承認ユーザID
                    END
        WHERE
            (
                (
                    前段階_承認履歴.承認担当利用者区分 = :numLogonUserType_1
                    AND 前段階_承認履歴.処理ユーザID = :varLogonUserId_1
                    AND M_FDB商品情報_承認履歴.承認ステータス = 0
                )
                OR (
                    承認依頼先_承認履歴.承認段階 IS NOT NULL
                    AND 承認依頼元_最終承認.承認ユーザID = :varLogonUserId_2
                )
            )
            AND M_ユーザ.ﾒｰﾙｱﾄﾞﾚｽ <> ''
    ) AS SUB
GROUP BY
    SUB.承認担当ユーザID
    , SUB.承認担当企業CD
    , SUB.承認担当ユーザ所属名称
    , SUB.ﾒｰﾙｱﾄﾞﾚｽ
    , SUB.承認依頼先_承認中
    , SUB.承認依頼先ユーザID
    , SUB.承認依頼先企業名称
    , SUB.承認依頼元ユーザID
    , SUB.承認依頼元企業名称
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        if ($this->getAspitSession()->workUserType() === UserType::TENPO) {
            $stmt->bindIntValue('numLogonUserType_1', UserType::HONBU);
        } else {
            $stmt->bindIntValue('numLogonUserType_1', $this->getAspitSession()->workUserType());
        }
        $stmt->bindStrValue('varLogonUserId_1', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('varLogonUserId_2', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('varLogonUserId_3', $this->getAspitSession()->logonUserId());

        //複数項目取得
        return $stmt->selectArrayData();
    }

    //region [L_ﾒｰﾙF]登録のメソッド群

    /**
     * [L_ﾒｰﾙF]登録処理。
     *
     * @param array  $criteria       リクエストデータ
     * @param string $createDateTime 更新日時
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertMail(array $criteria, string $createDateTime): int
    {
        $rowCount = 0;
        foreach ($criteria['check'] as $key => $row) {
            if ($row) {
                $postList = [
                    'shoninKigyoCd'  => $criteria["shoninKigyoCd"][$key],
                    'kigyoNameFrom'  => $criteria["kigyoNameFrom"][$key],
                    'shoninUserFrom' => $criteria["shoninUserFrom"][$key],
                    'kigyoNameTo'    => $criteria["kigyoNameTo"][$key],
                    'shoninUserTo'   => $criteria["shoninUserTo"][$key],
                    'mailAddress'    => $criteria["mailAddress"][$key],
                    'shoninOrder'    => $criteria["shoninOrder"][$key]
                ];
                $rowCount = 1;
                $rowCount += $this->insertMailRecords($postList);

                // [M_FDB商品情報_承認履歴]の前回メール送信日時を更新
                $this->updateShoninHistory($postList, $createDateTime);
            }
        }

        return $rowCount;
    }

    /**
     * [L_ﾒｰﾙF]のレコード登録処理。
     *
     * @param array $postList 送信先リスト
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertMailRecords(array $postList): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT
INTO [L_ﾒｰﾙF] (
    [ProgramID]
    , [ﾒｰﾙｱﾄﾞﾚｽ]
    , [行番号]
    , [企業名]
    , [ﾒｯｾｰｼﾞ]
    , [送信者ﾌﾗｸﾞ]
)
VALUES (
      'FMF240'
    , :mailAddress
    , :rowNumber
    , :kigyoNameTo
    , :message
    , '0'
);
SQL;

        if ($postList['shoninOrder'] === "") {
            //自社内
            $shoninOrder = $postList['shoninUserFrom'];
        } else {
            //承認依頼先
            $shoninOrder = $postList['kigyoNameFrom'];
        }

        $message = <<<MESSAGE
【食の安心情報】未承認状態の商品に対して承認依頼がありました

いつも『食の安心情報サービス』をご利用いただきありがとうございます。

{$shoninOrder}様より、商品の承認依頼がございました。

※承認処理については、『商品情報承認一覧』にて行ってください。

詳細につきましては、ASPITをご参照くださいますようお願い申し上げます。

お問い合わせにつきましては、株式会社アスピットまでお願いいたします。
MESSAGE;

        $message = str_replace(["\r\n", "\r", "\n"], "\n", $message);
        $messageList = explode("\n", $message);

        $count = 0;
        foreach ($messageList as $key => $messageData) {
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('mailAddress', $postList['mailAddress']);
            $stmt->bindIntValue('rowNumber', ($key === array_key_last($messageList)) ? 99999 : $key);
            $stmt->bindStrValue('kigyoNameTo', $postList['kigyoNameTo']);
            $stmt->bindStrValue('message', $messageData);
            $count += $stmt->executeSql();
        }

        //登録処理
        return $count;
    }
//endregion

//region [M_FDB商品情報_承認履歴]の前回メール送信日時更新処理
    /**
     * [M_FDB商品情報_承認履歴]の前回メール送信日時更新処理
     *
     * @param array  $postList       承認依頼メール対象
     * @param string $createDateTime 前回メール送信日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateShoninHistory(array $postList, string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [M_FDB商品情報_承認履歴]
SET
    [前回メール送信日時] = :createDateTime
WHERE
    [承認担当企業CD] = :shoninKigyoCd
    AND [承認担当利用者区分] = :userType
    AND [承認ステータス] = 0
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindIntValue('shoninKigyoCd', $postList['shoninKigyoCd']);
        if ($postList['shoninOrder']) {
            //承認依頼先承認中
            switch ($this->getAspitSession()->workUserType()) {
                case UserType::SHIIRE:
                    $stmt->bindIntValue('userType', UserType::HONBU);
                    break;
                case UserType::MAKER:
                    $stmt->bindIntValue('userType', UserType::SHIIRE);
                    break;
            }
        } else {
            if ($this->getAspitSession()->workUserType() === UserType::TENPO) {
                $stmt->bindIntValue('userType', UserType::HONBU);
            } else {
                $stmt->bindIntValue('userType', $this->getAspitSession()->workUserType());
            }
        }
        //更新処理
        $stmt->executeSql();
    }
    //endregion
}
