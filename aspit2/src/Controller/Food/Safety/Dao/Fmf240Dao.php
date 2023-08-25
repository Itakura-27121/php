<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Safety\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\Food\LDownloadLogDao;
use App\Common\Dao\Food\LPreviewLogDao;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\EnableFilter;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use DateTimeImmutable;


/**
 * 「承認情報承認一覧」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 23.8.7   V2A9-98食の安心情報サービス　リニューアル 新規作成 by 徳永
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
,MAX([M_FDB商品情報_承認履歴].[承認段階]) AS step
FROM [M_FDB商品情報_承認依頼]
  INNER JOIN [M_FDB商品情報_承認履歴]
    ON [M_FDB商品情報_承認履歴].[承認依頼ID] = [M_FDB商品情報_承認依頼].[承認依頼ID]
    AND [M_FDB商品情報_承認履歴].[承認ステータス] = 0
  INNER JOIN [M_FDB承認ルート]
    ON [M_FDB承認ルート].[承認ルートCD] = [M_FDB商品情報_承認依頼].[仕入先承認ルートCD]
WHERE [M_FDB承認ルート].[企業CD] = :kigyoCode
  AND [M_FDB承認ルート].[利用者区分] = :workUserType
GROUP BY [M_FDB承認ルート].[承認ルートCD],[M_FDB承認ルート].[承認ルート名称]
SQL;
        // MEMO:[M_FDB商品情報_承認依頼].[仕入先承認ルートCD]を利用者区分によって変える必要あり

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('workUserType', $this->getAspitSession()->workUserType());

        //複数項目取得
        return $stmt->selectArrayData();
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
FROM [M_FDB商品情報_承認依頼]
INNER JOIN [M_FDB承認ルート詳細]
  ON [M_FDB承認ルート詳細].[承認ルートCD] = [M_FDB商品情報_承認依頼].[仕入先承認ルートCD]
INNER JOIN [M_ユーザ]
  ON [M_ユーザ].[ﾕｰｻﾞID] = [M_FDB承認ルート詳細].[承認ユーザID]
  AND [M_ユーザ].[企業CD] = :kigyoCode
  AND [M_ユーザ].[利用者区分] = :workUserType
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('workUserType', $this->getAspitSession()->workUserType());

        //複数項目取得
        return $stmt->selectArrayData();
    }

    //region index等での利用を想定したサンプルメソッド群

    /**
     * 設定リストの取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @return array 設定リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSettingList(): array
    {
        //TODO: 以下はログオン毎に1レコードになる値を取得するSQLのサンプルです
        if ($this->getAspitSession()->workUserType() === UserType::SHIIRE) {
            //SQL構築
            $sql = <<<SQL
SELECT
 [Z_プロトタイプ設定].[名称検索可否]
,[Z_プロトタイプ設定].[数量最小値]
,[Z_プロトタイプ設定].[数量最大値]
,[M_仕入先].[FDB使用区分]
  FROM [Z_プロトタイプ設定] WITH(NOLOCK)
 CROSS JOIN [M_仕入先] WITH(NOLOCK)
 WHERE [Z_プロトタイプ設定].[ID] = 1
   AND [M_仕入先].[仕入先CD] = :kigyoCode
SQL;
        } else {
            //SQL構築
            $sql = <<<SQL
SELECT
 [Z_プロトタイプ設定].[名称検索可否]
,[Z_プロトタイプ設定].[数量最小値]
,[Z_プロトタイプ設定].[数量最大値]
,[M_企業].[決算日]
,[M_企業].[月度ﾌﾗｸﾞ]
,[M_企業修正].[終了店舗表示期間]
,CASE WHEN EXISTS (SELECT * FROM [M_中分類] WITH(NOLOCK) WHERE [M_中分類].[企業CD] = [M_企業].[企業CD])
 THEN 1
 ELSE 0
 END AS 中分類有無
  FROM [Z_プロトタイプ設定] WITH(NOLOCK)
 CROSS JOIN [M_企業] WITH(NOLOCK)
 INNER JOIN [M_企業修正] WITH(NOLOCK)
    ON [M_企業修正].[企業CD] = [M_企業].[企業CD]
 WHERE [Z_プロトタイプ設定].[ID] = 1
   AND [M_企業].[企業CD] = :kigyoCode
SQL;
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());

        try {
            //１行の全項目取得
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //TODO: あり得ないパターンのAspitNoRecordExceptionはAspitDatabaseUnexpectedExceptionを投げるようにするとよい
            throw new AspitDatabaseUnexpectedException();
        }
    }
    //endregion

    //region getメソッドでの利用を想定したサンプルメソッド
    /**
     * DBシステム日時の取得処理。
     *
     * @return DateTimeImmutable DBシステム日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDatabaseTime(): DateTimeImmutable
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 FORMAT(GETDATE(), 'yyyy/MM/dd HH:mm:ss.fff') AS currentDateTime
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);

        try {
            //単一項目取得
            return date_create_immutable($stmt->selectFirstData());
        } catch (AspitNoRecordException $e) {
            //TODO: あり得ないパターンのAspitNoRecordExceptionはAspitDatabaseUnexpectedExceptionを投げるようにするとよい
            throw new AspitDatabaseUnexpectedException();
        }
    }
    //endregion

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
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkTableList_forShonin(string $createDateTime, array $criteria): int
    {
        //事前削除
        $this->deleteWorkTable($createDateTime);
        //INSERT実行
        $rowCount = $this->insertWorkTable_forShonin($createDateTime, $criteria);

        //行番号の更新
        //MEMO:不要
        //$this->updateWorkRowNumber_forShonin($createDateTime);
        return $rowCount;
    }

    /**
     * ワークテーブル登録
     *
     * @param string $createDateTime [WM_FDB商品情報承認一覧].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkTable_forShonin(string $createDateTime, array $criteria): int
    {
        $param = [];
        //SQL構築
        $sql = <<<SQL
        INSERT INTO [WM_FDB商品情報承認一覧]
(
     [作成日時]
    ,[AspitID]
    ,[企業CD]
    ,[利用者区分]
    ,[画像]
    ,[拡張子]
    ,[処理ユーザID]
    ,[ステータス]
    ,[承認ステータス]
    ,[承認段階]
    ,[処理日時]
    ,[承認ルートCD]
    ,[承認ルート名]
    ,[メーカー名]
    ,[商品名]
    ,[メーカーコード]
    ,[メーカープライベートコード]
    ,[共通商品コード]
    ,[行番号]
)
SELECT
    :createDateTime
    ,:aspitID
    ,:kigyoCode
    ,:workUserType
    ,[WK_商品情報承認一覧ﾃﾞｰﾀ取得].[画像]
    ,[WK_商品情報承認一覧ﾃﾞｰﾀ取得].[拡張子]
    ,[WK_商品情報承認一覧ﾃﾞｰﾀ取得].[処理ユーザID]
    ,[WK_商品情報承認一覧ﾃﾞｰﾀ取得].[ステータス]
    ,[WK_商品情報承認一覧ﾃﾞｰﾀ取得].[承認ステータス]
    ,[WK_商品情報承認一覧ﾃﾞｰﾀ取得].[承認段階]
    ,[WK_商品情報承認一覧ﾃﾞｰﾀ取得].[処理日時]
    ,[WK_商品情報承認一覧ﾃﾞｰﾀ取得].[承認ルートCD]
    ,[WK_商品情報承認一覧ﾃﾞｰﾀ取得].[承認ルート名]
    ,[WK_商品情報承認一覧ﾃﾞｰﾀ取得].[メーカー名]
    ,[WK_商品情報承認一覧ﾃﾞｰﾀ取得].[商品名]
    ,[WK_商品情報承認一覧ﾃﾞｰﾀ取得].[メーカーコード]
    ,[WK_商品情報承認一覧ﾃﾞｰﾀ取得].[メーカープライベートコード]
    ,[WK_商品情報承認一覧ﾃﾞｰﾀ取得].[共通商品コード]
    ,99999 AS 行番号
FROM
(SELECT
    [M_FDB画像情報].[画像ファイル] AS 画像
    ,[M_FDB画像情報].[拡張子] AS 拡張子
    ,[M_FDB商品情報_承認履歴].[処理ユーザID] AS 処理ユーザID
    ,[M_FDB商品情報_承認履歴].[承認担当企業CD] AS 承認担当企業CD
    ,[M_FDB商品情報_承認履歴].[承認担当利用者区分] AS 利用者区分
    ,[M_FDB商品情報_承認履歴].[ステータス] AS ステータス
    ,[M_FDB商品情報_承認履歴].[承認ステータス] AS 承認ステータス
    ,[M_FDB商品情報_承認履歴].[承認段階] AS 承認段階
    ,[M_FDB商品情報_承認履歴].[処理日時] AS 処理日時
    ,[M_FDB商品情報_承認履歴].[処理ユーザ企業CD] AS 処理ユーザ企業CD
    ,[M_FDB承認ルート].[承認ルートCD] AS 承認ルートCD
    ,[M_FDB承認ルート].[承認ルート名称] AS 承認ルート名
    ,[M_FDB商品情報_商品基本他].[メーカー名（正式メーカー名）] AS メーカー名
    ,[M_FDB商品情報_商品基本他].[商品名・長] AS 商品名
    ,[M_FDB商品情報_商品基本他].[メーカーコード] AS メーカーコード
    ,[M_FDB商品情報_商品基本他].[メーカープライベートコード] AS メーカープライベートコード
    ,[M_FDB商品情報_商品基本他].[共通商品コード] AS 共通商品コード
    ,[M_FDB商品情報_表示1].[一括表示：内容量] AS 規格
    ,[M_FDB承認ルート詳細].[承認ユーザID] AS 承認ユーザID
FROM [M_FDB商品情報_承認履歴] WITH(NOLOCK)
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
    INNER JOIN [M_FDB商品情報_商品基本他] WITH(NOLOCK)
      ON [M_FDB商品情報_商品基本他].[業者CD] = [M_FDB商品情報_承認履歴].[承認担当企業CD]
    LEFT JOIN [M_FDB画像情報] WITH(NOLOCK)
      ON [M_FDB画像情報].[業者CD] = [M_FDB商品情報_商品基本他].[業者CD]
      AND [M_FDB画像情報].[メーカーコード] = [M_FDB商品情報_商品基本他].[メーカーコード]
      AND [M_FDB画像情報].[メーカープライベートコード] = [M_FDB商品情報_商品基本他].[メーカープライベートコード]
      AND [M_FDB画像情報].[共通商品コード] = [M_FDB商品情報_商品基本他].[共通商品コード]
      AND [M_FDB画像情報].[画像区分] = 'G01'
    LEFT JOIN [M_FDB商品情報_表示1] WITH(NOLOCK)
      ON [M_FDB商品情報_表示1].[業者CD] = [M_FDB商品情報_商品基本他].[業者CD]
      AND [M_FDB商品情報_表示1].[メーカーコード] = [M_FDB商品情報_商品基本他].[メーカーコード]
      AND [M_FDB商品情報_表示1].[メーカープライベートコード] = [M_FDB商品情報_商品基本他].[メーカープライベートコード]
      AND [M_FDB商品情報_表示1].[共通商品コード] = [M_FDB商品情報_商品基本他].[共通商品コード]
) AS [WK_商品情報承認一覧ﾃﾞｰﾀ取得]

WHERE [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[承認担当企業CD] = :kigyoCode_2
   AND [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[承認ステータス] = 0
SQL;
        /*MEMO:
        M_FDB商品情報_商品基本他_承認前には承認依頼IDが存在する
        結合条件
        承認依頼ID、業者CD、メーカーコード、メーカープライベートコード、商品共通コード
        M_FDB商品情報_商品基本他には承認依頼IDが存在しない。
        結合条件
        業者CD、メーカーコード、メーカープライベートコード、商品共通コード
        */

        $param['aspitID'] = ['type' => 'str', 'value' => $this->getAspitID()];
        $param['createDateTime'] = ['type' => 'str', 'value' => $createDateTime];
        $param['kigyoCode'] = ['type' => 'int', 'value' => $this->getAspitSession()->workComCode()];
        $param['kigyoCode_2'] = ['type' => 'int', 'value' => $this->getAspitSession()->workComCode()];
        $param['workUserType'] = ['type' => 'int', 'value' => $this->getAspitSession()->workUserType()];

        //承認ルート：商品情報承認タブのみ
        if ($criteria['searchType'] === "1" && $criteria['selectShoninRoute'] <> "0") {
            $sql .= " AND [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[承認ルートCD] = :selectShoninRoute";
            $param['selectShoninRoute'] = ['type' => 'int', 'value' => $criteria['selectShoninRoute']];
        }

        //最終承認ステータス
        $shoninWait = [];
        for ($i = 1; $i <= 4; $i++) {
            if ($criteria['shoninWait_' . $i]) {
                $shoninWait[] = $i;
            }
        }
        if (count($shoninWait) > 0) {
            $sql .= " AND [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[承認段階] IN ( " . implode(',', $shoninWait) . ")";
        }

        //未承認（新規/更新）：商品情報承認タブのみ
        if ($criteria['searchType'] === "1" && $criteria['notShonin'] <> "0") {
            $sql .= " AND [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[ステータス] = :notShonin";
            $param['notShonin'] = ['type' => 'int', 'value' => $criteria['notShonin']];
        }

        //承認担当
        switch ($criteria['radioShoninUser']) {
            case 1:
                $sql .= " AND [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[承認ユーザID] = :logonUserId";
                $param['logonUserId'] = ['type' => 'str', 'value' => $this->getAspitSession()->logonUserId()];
                break;
            case 2:
                $sql .= " AND [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[承認ユーザID] = :selectShoninUser";
                $param['selectShoninUser'] = ['type' => 'str', 'value' => $criteria['selectShoninUser']];
                break;
        }

        //メーカープライベートコード
        switch ($criteria['makerPrivateCodeMethod']) {
            //値指定
            case CodeMethod::VALUE:
                if ($criteria['makerPrivateCodeFrom'] <> "") {
                    $sql .= " AND [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[メーカープライベートコード] = :makerPrivateCodeFrom";
                    $param['makerPrivateCodeFrom'] = ['type' => 'str', 'value' => $criteria['makerPrivateCodeFrom']];
                }
                break;
            //範囲指定
            case CodeMethod::RANGE:
                if ($criteria['makerPrivateCodeFrom'] <> "") {
                    $sql .= " AND [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[メーカープライベートコード] <= :makerPrivateCodeFrom";
                    $param['makerPrivateCodeFrom'] = ['type' => 'str', 'value' => $criteria['makerPrivateCodeFrom']];
                }
                if ($criteria['makerPrivateCodeTo'] <> "") {
                    $sql .= " AND [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[メーカープライベートコード] >= :commonShohinCodeTo";
                    $param['makerPrivateCodeTo'] = ['type' => 'str', 'value' => $criteria['makerPrivateCodeTo']];
                }
                break;
        }

        //共通商品コード
        switch ($criteria['commonShohinCodeMethod']) {
            case 1:
                if ($criteria['commonShohinCodeFrom'] <> "") {
                    $sql .= " AND [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[共通商品コード] = :commonShohinCodeFrom";
                    $param['commonShohinCodeFrom'] = ['type' => 'str', 'value' => $criteria['commonShohinCodeFrom']];
                }
                break;
            case 4:
                if ($criteria['commonShohinCodeFrom'] <> "") {
                    $sql .= " AND [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[共通商品コード] <= :commonShohinCodeFrom";
                    $param['commonShohinCodeFrom'] = ['type' => 'str', 'value' => $criteria['commonShohinCodeFrom']];
                }
                if ($criteria['commonShohinCodeTo'] <> "") {
                    $sql .= " AND [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[共通商品コード] >= :commonShohinCodeTo";
                    $param['commonShohinCodeTo'] = ['type' => 'str', 'value' => $criteria['commonShohinCodeTo']];
                }
                break;
        }

        //商品名称
        if ($criteria['textShohinName'] <> "") {
            switch ($criteria['radioShohinName']) {
                case 1:
                    $sql .= " AND [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[商品名] = :textShohinName";
                    break;
                case 2:
                    $sql .= " AND [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[商品名] LIKE :textShohinName";
                    break;
            }
            $param['textShohinName'] = ['type' => 'str', 'value' => $criteria['textShohinName']];
        }

        //規格
        if ($criteria['textStandard'] <> "") {
            switch ($criteria['radioStandard']) {
                case 1:
                    $sql .= " AND [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[規格] = :textStandard";
                    break;
                case 2:
                    $sql .= " AND [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[規格] LIKE :textStandard";
                    break;
            }
            $param['textStandard'] = ['type' => 'str', 'value' => $criteria['textStandard']];
        }

        //メーカー
        //MEMO:セレクトボックスの値

        //対象期間
        if ($criteria['dateBaseDateFrom_Y'] <> "" && $criteria['dateBaseDateFrom_M'] && $criteria['dateBaseDateFrom_D'] <> "") {
            $dateBaseDateFromStr = $criteria['dateBaseDateFrom_Y'] . '/' . $criteria['dateBaseDateFrom_M'] . '/' . $criteria['dateBaseDateFrom_D'] . ' 00:00:00';
        } else {
            $dateBaseDateFromStr = '1900/01/01 00:00:00';
        }
        $sql .= " AND ([WK_商品情報承認一覧ﾃﾞｰﾀ取得].[処理日時] BETWEEN :dateBaseDateFrom AND :dateBaseDateTo)";
        $param['dateBaseDateFrom'] = ['type' => 'str', 'value' => $dateBaseDateFromStr];
        $param['dateBaseDateTo'] = ['type' => 'str', 'value' => $criteria['dateBaseDateTo_Y'] . '/' . $criteria['dateBaseDateTo_M'] . '/' . $criteria['dateBaseDateTo_D'] . ' 23:59:59'];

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

        $stmt = $this->prepare($sql, 60);
        foreach ($param as $key => $value) {
            if ($value['type'] === 'int') {
                $stmt->bindIntValue($key, $value['value']);
            } elseif ($value['type'] === 'like') {
                $value['value'] = $this->formatToFuzzySearch($value['value']);
                $stmt->bindStrValue($key, $value['value']);
            } else {
                $stmt->bindStrValue($key, $value['value']);
            }
        }

        //登録処理実行
        return $stmt->executeSql();
    }

    /**
     * ワークテーブルの行番号更新処理。
     *
     * @param string $createDateTime 作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    /* MEMO:不要 */
    public function updateWorkRowNumber_forShonin(string $createDateTime): void
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WM_FDB商品情報承認一覧] SET
 [行番号] = TMP.行番号
 FROM
(SELECT
 [WM_FDB商品情報承認一覧].[作成日時]
,[WM_FDB商品情報承認一覧].[AspitID]
,[WM_FDB商品情報承認一覧].[承認ルートCD]
,ROW_NUMBER() OVER (ORDER BY [WM_FDB商品情報承認一覧].[承認ルートCD]) AS 行番号
 FROM [WM_FDB商品情報承認一覧]
 WHERE [WM_FDB商品情報承認一覧].[作成日時] = :createDateTime
 AND [WM_FDB商品情報承認一覧].[AspitID] = :aspitId
) AS TMP
 WHERE TMP.[作成日時] = [WM_FDB商品情報承認一覧].[作成日時]
 AND TMP.[AspitID] = [WM_FDB商品情報承認一覧].[AspitID]
 AND TMP.[承認ルートCD] = [WM_FDB商品情報承認一覧].[承認ルートCD]
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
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
    public function updateWorkTable_forShonin($requestData): int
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
   [承認] = :check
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
            $stmt->bindIntValue('workUserType', $this->getAspitSession()->workUserType());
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

        //SQL構築(表示用リスト取得)
        $sql = <<<SQL
SELECT
[画像]
,[拡張子]
,[ステータス]
,[承認ステータス]
,[承認段階]
,[処理日時]
,[承認ルート名]
,[メーカー名]
,[商品名]
,[メーカープライベートコード]
,[共通商品コード]
  FROM [WM_FDB商品情報承認一覧] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
   AND [AspitID] = :aspitID
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        //複数項目取得
        $data = $stmt->selectArrayData();

        //[WM_FDB商品情報承認一覧]リストデータを明細表示用に変換
        $pagingData->data = $this->convertListData_forShonin($data);

        return $pagingData;
    }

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
                    if ($row['承認段階'] === '1') {
                        $shoninStatus = '未承認';
                    } else {
                        $shoninStatus = $row['承認段階'] . '次承認待ち';
                    }
                    break;
                case 1:
                    $shoninStatus = '承認済';
                    break;
                case 9:
                    $shoninStatus = '却下';
                    break;
            }
            $row += ['承認ステータス_表示' => $shoninStatus];
        }

        return $data;
    }

    /**
     * ページ遷移や更新要求のリクエストによるワークテーブル更新処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWorkByRequestData_forShonin(string $createDateTime, array $requestData)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WZ_PHPプロトタイプ用] SET
 [プロトタイプ名称] = :name
,[プロトタイプ区分] = :kubun
,[プロトタイプ数量] = :amount
,[プロトタイプ倍率] = :rate
,[プロトタイプファイル名] = :fileName
,[削除フラグ] = :deleteFlag
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [プロトタイプCD] = :code
SQL;
        if (array_key_exists('key', $requestData)) {
            $maxKey = (int)$requestData['key'];
            for ($key = 0; $key <= $maxKey; $key++) {
                //行番号の情報があるレコードを１行ずつ更新する
                //TODO: デフォルト値の追加によりチェックボックス等の漏れを防止
                $requestData += [
                    'code_' . $key       => '',
                    'name_' . $key       => '',
                    'kubun_' . $key      => 0,
                    'amount_' . $key     => 0,
                    'rate_' . $key       => 0,
                    'fileName_' . $key   => '',
                    'deleteFlag_' . $key => 0,
                ];

                if ($this->notEmpty($requestData['code_' . $key])) {
                    //プリペアドステートメント
                    $stmt = $this->prepare($sql);
                    $stmt->bindStrValue('createDateTime', $createDateTime);
                    $stmt->bindStrValue('aspitId', $this->getAspitID());
                    $stmt->bindIntValue('code', $requestData['code_' . $key]);
                    $stmt->bindStrValue('name', $requestData['name_' . $key]);
                    $stmt->bindIntValue('kubun', $requestData['kubun_' . $key]);
                    $stmt->bindIntValue('amount', $requestData['amount_' . $key]);
                    $stmt->bindDecValue('rate', $requestData['rate_' . $key]);
                    $stmt->bindStrValue('fileName', $requestData['fileName_' . $key]);
                    $stmt->bindBoolValue('deleteFlag', ($requestData['deleteFlag_' . $key] === '1'));
                    //更新処理
                    $stmt->executeSql();
                }
            }
        }
    }
    //endregion

    //承認履歴-----------------------------------
    //region 承認履歴 - ワークテーブルの操作関連のサンプルメソッド群
    /**
     * [WM_FDB商品情報承認一覧]ワークテーブル登録処理。
     *
     * @param string $createDateTime [WM_FDB商品情報承認一覧].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkTableList_forHistory(string $createDateTime, array $criteria): int
    {
        //事前削除
        $this->deleteWorkTable($createDateTime);
        //INSERT実行
        $rowCount = $this->insertWorkTable_forHistory($createDateTime, $criteria);

        //行番号の更新
        //MEMO:不要
        //$this->updateWorkRowNumber_forHistory($createDateTime);
        return $rowCount;
    }

    /**
     * ワークテーブル登録
     *
     * @param string $createDateTime [WM_FDB商品情報承認一覧].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkTable_forHistory(string $createDateTime, array $criteria): int
    {
        $param = [];
        //SQL構築
        $sql = <<<SQL
        INSERT INTO [WM_FDB商品情報承認一覧]
(
     [作成日時]
    ,[AspitID]
    ,[企業CD]
    ,[利用者区分]
    ,[画像]
    ,[拡張子]
    ,[処理ユーザID]
    ,[ステータス]
    ,[承認ステータス]
    ,[承認段階]
    ,[処理日時]
    ,[承認ルートCD]
    ,[承認ルート名]
    ,[メーカー名]
    ,[商品名]
    ,[メーカーコード]
    ,[メーカープライベートコード]
    ,[共通商品コード]
    ,[行番号]
)
SELECT
    :createDateTime
    ,:aspitID
    ,:kigyoCode
    ,:workUserType
    ,[WK_商品情報承認一覧ﾃﾞｰﾀ取得].[画像]
    ,[WK_商品情報承認一覧ﾃﾞｰﾀ取得].[拡張子]
    ,[WK_商品情報承認一覧ﾃﾞｰﾀ取得].[処理ユーザID]
    ,[WK_商品情報承認一覧ﾃﾞｰﾀ取得].[ステータス]
    ,[WK_商品情報承認一覧ﾃﾞｰﾀ取得].[承認ステータス]
    ,[WK_商品情報承認一覧ﾃﾞｰﾀ取得].[承認段階]
    ,[WK_商品情報承認一覧ﾃﾞｰﾀ取得].[処理日時]
    ,[WK_商品情報承認一覧ﾃﾞｰﾀ取得].[承認ルートCD]
    ,[WK_商品情報承認一覧ﾃﾞｰﾀ取得].[承認ルート名]
    ,[WK_商品情報承認一覧ﾃﾞｰﾀ取得].[メーカー名]
    ,[WK_商品情報承認一覧ﾃﾞｰﾀ取得].[商品名]
    ,[WK_商品情報承認一覧ﾃﾞｰﾀ取得].[メーカーコード]
    ,[WK_商品情報承認一覧ﾃﾞｰﾀ取得].[メーカープライベートコード]
    ,[WK_商品情報承認一覧ﾃﾞｰﾀ取得].[共通商品コード]
    ,99999 AS 行番号
FROM
(SELECT
    [M_FDB画像情報].[画像ファイル] AS 画像
    ,[M_FDB画像情報].[拡張子] AS 拡張子
    ,[M_FDB商品情報_承認履歴].[処理ユーザID] AS 処理ユーザID
    ,[M_FDB商品情報_承認履歴].[承認担当企業CD] AS 承認担当企業CD
    ,[M_FDB商品情報_承認履歴].[承認担当利用者区分] AS 利用者区分
    ,[M_FDB商品情報_承認履歴].[ステータス] AS ステータス
    ,[M_FDB商品情報_承認履歴].[承認ステータス] AS 承認ステータス
    ,[M_FDB商品情報_承認履歴].[承認段階] AS 承認段階
    ,[M_FDB商品情報_承認履歴].[処理日時] AS 処理日時
    ,[M_FDB商品情報_承認履歴].[処理ユーザ企業CD] AS 処理ユーザ企業CD
    ,[M_FDB承認ルート].[承認ルートCD] AS 承認ルートCD
    ,[M_FDB承認ルート].[承認ルート名称] AS 承認ルート名
    ,[M_FDB商品情報_商品基本他].[メーカー名（正式メーカー名）] AS メーカー名
    ,[M_FDB商品情報_商品基本他].[商品名・長] AS 商品名
    ,[M_FDB商品情報_商品基本他].[メーカーコード] AS メーカーコード
    ,[M_FDB商品情報_商品基本他].[メーカープライベートコード] AS メーカープライベートコード
    ,[M_FDB商品情報_商品基本他].[共通商品コード] AS 共通商品コード
    ,[M_FDB商品情報_表示1].[一括表示：内容量] AS 規格
    ,[M_FDB承認ルート詳細].[承認ユーザID] AS 承認ユーザID
FROM [M_FDB商品情報_承認履歴] WITH(NOLOCK)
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
    INNER JOIN [M_FDB商品情報_商品基本他] WITH(NOLOCK)
      ON [M_FDB商品情報_商品基本他].[業者CD] = [M_FDB商品情報_承認履歴].[承認担当企業CD]
    LEFT JOIN [M_FDB画像情報] WITH(NOLOCK)
      ON [M_FDB画像情報].[業者CD] = [M_FDB商品情報_商品基本他].[業者CD]
      AND [M_FDB画像情報].[メーカーコード] = [M_FDB商品情報_商品基本他].[メーカーコード]
      AND [M_FDB画像情報].[メーカープライベートコード] = [M_FDB商品情報_商品基本他].[メーカープライベートコード]
      AND [M_FDB画像情報].[共通商品コード] = [M_FDB商品情報_商品基本他].[共通商品コード]
      AND [M_FDB画像情報].[画像区分] = 'G01'
    LEFT JOIN [M_FDB商品情報_表示1] WITH(NOLOCK)
      ON [M_FDB商品情報_表示1].[業者CD] = [M_FDB商品情報_商品基本他].[業者CD]
      AND [M_FDB商品情報_表示1].[メーカーコード] = [M_FDB商品情報_商品基本他].[メーカーコード]
      AND [M_FDB商品情報_表示1].[メーカープライベートコード] = [M_FDB商品情報_商品基本他].[メーカープライベートコード]
      AND [M_FDB商品情報_表示1].[共通商品コード] = [M_FDB商品情報_商品基本他].[共通商品コード]
) AS [WK_商品情報承認一覧ﾃﾞｰﾀ取得]

WHERE [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[承認担当企業CD] = :kigyoCode_2
   AND [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[承認ステータス] <> 0
SQL;
        /*MEMO:
        M_FDB商品情報_商品基本他_承認前には承認依頼IDが存在する
        結合条件
        承認依頼ID、業者CD、メーカーコード、メーカープライベートコード、商品共通コード
        M_FDB商品情報_商品基本他には承認依頼IDが存在しない。
        結合条件
        業者CD、メーカーコード、メーカープライベートコード、商品共通コード
        */

        $param['aspitID'] = ['type' => 'str', 'value' => $this->getAspitID()];
        $param['createDateTime'] = ['type' => 'str', 'value' => $createDateTime];
        $param['kigyoCode'] = ['type' => 'int', 'value' => $this->getAspitSession()->workComCode()];
        $param['kigyoCode_2'] = ['type' => 'int', 'value' => $this->getAspitSession()->workComCode()];
        $param['workUserType'] = ['type' => 'int', 'value' => $this->getAspitSession()->workUserType()];

        //ステータス（履歴）：承認履歴タブのみ
        if ($criteria['shoninStatus'] === "1") {
            $sql .= " AND [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[承認ステータス] = :shoninStatus";
            $param['shoninStatus'] = ['type' => 'str', 'value' => $criteria['shoninStatus']];
        }

        //最終承認ステータス
        $shoninWait = [];
        for ($i = 1; $i <= 4; $i++) {
            if ($criteria['shoninWait_' . $i]) {
                $shoninWait[] = $i;
            }
        }
        if (count($shoninWait) > 0) {
            $sql .= " AND [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[承認段階] IN ( " . implode(',', $shoninWait) . ")";
        }

        //承認担当
        switch ($criteria['radioShoninUser']) {
            case 1:
                $sql .= " AND [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[承認ユーザID] = :logonUserId";
                $param['logonUserId'] = ['type' => 'str', 'value' => $this->getAspitSession()->logonUserId()];
                break;
            case 2:
                $sql .= " AND [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[承認ユーザID] = :selectShoninUser";
                $param['selectShoninUser'] = ['type' => 'str', 'value' => $criteria['selectShoninUser']];
                break;
        }

        //メーカープライベートコード
        switch ($criteria['makerPrivateCodeMethod']) {
            //値指定
            case CodeMethod::VALUE:
                if ($criteria['makerPrivateCodeFrom'] <> "") {
                    $sql .= " AND [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[メーカープライベートコード] = :makerPrivateCodeFrom";
                    $param['makerPrivateCodeFrom'] = ['type' => 'str', 'value' => $criteria['makerPrivateCodeFrom']];
                }
                break;
            //複数指定
            case CodeMethod::MULTIPLE:
                if ($criteria['makerPrivateCodeList'] <> "") {
                    $makerPrivateCodeList = array_values(explode("\r\n", $criteria['makerPrivateCodeList']));
                    $paramMakerPrivateCodeList = [];
                    foreach ($makerPrivateCodeList as $i => $value) {
                        $paramMakerPrivateCodeList[] = ":makerPrivateCode_" . $i;
                        $param['makerPrivateCode_' . $i] = ['type' => 'str', 'value' => $value];
                    }
                    $sql .= " AND ( [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[メーカープライベートコード] IN (" . implode(', ', $paramMakerPrivateCodeList) . "))";
                }
                break;
            //前方一致
            case CodeMethod::FORWARD_MATCH:
                if ($criteria['makerPrivateCodeFrom'] <> "") {
                    $sql .= " AND [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[メーカープライベートコード] like :makerPrivateCodeFrom_2";
                    $param['makerPrivateCodeFrom_2'] = ['type' => 'str', 'value' => $criteria['makerPrivateCodeFrom'] . '%'];
                }
                break;
            //範囲指定
            case CodeMethod::RANGE:
                if ($criteria['makerPrivateCodeFrom'] <> "") {
                    $sql .= " AND [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[メーカープライベートコード] <= :makerPrivateCodeFrom";
                    $param['makerPrivateCodeFrom'] = ['type' => 'str', 'value' => $criteria['makerPrivateCodeFrom']];
                }
                if ($criteria['makerPrivateCodeTo'] <> "") {
                    $sql .= " AND [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[メーカープライベートコード] >= :commonShohinCodeTo";
                    $param['makerPrivateCodeTo'] = ['type' => 'str', 'value' => $criteria['makerPrivateCodeTo']];
                }
                break;
        }

        //共通商品コード
        switch ($criteria['commonShohinCodeMethod']) {
            case 1:
                if ($criteria['commonShohinCodeFrom'] <> "") {
                    $sql .= " AND [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[共通商品コード] = :commonShohinCodeFrom";
                    $param['commonShohinCodeFrom'] = ['type' => 'str', 'value' => $criteria['commonShohinCodeFrom']];
                }
                break;
            case 4:
                if ($criteria['commonShohinCodeFrom'] <> "") {
                    $sql .= " AND [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[共通商品コード] <= :commonShohinCodeFrom";
                    $param['commonShohinCodeFrom'] = ['type' => 'str', 'value' => $criteria['commonShohinCodeFrom']];
                }
                if ($criteria['commonShohinCodeTo'] <> "") {
                    $sql .= " AND [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[共通商品コード] >= :commonShohinCodeTo";
                    $param['commonShohinCodeTo'] = ['type' => 'str', 'value' => $criteria['commonShohinCodeTo']];
                }
                break;
        }

        //商品名称
        if ($criteria['textShohinName'] <> "") {
            switch ($criteria['radioShohinName']) {
                case 1:
                    $sql .= " AND [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[商品名] = :textShohinName";
                    break;
                case 2:
                    $sql .= " AND [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[商品名] LIKE :textShohinName";
                    break;
            }
            $param['textShohinName'] = ['type' => 'str', 'value' => $criteria['textShohinName']];
        }

        //規格
        if ($criteria['textStandard'] <> "") {
            switch ($criteria['radioStandard']) {
                case 1:
                    $sql .= " AND [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[規格] = :textStandard";
                    break;
                case 2:
                    $sql .= " AND [WK_商品情報承認一覧ﾃﾞｰﾀ取得].[規格] LIKE :textStandard";
                    break;
            }
            $param['textStandard'] = ['type' => 'str', 'value' => $criteria['textStandard']];
        }

        //メーカー
        //MEMO:セレクトボックスの値

        //対象期間
        if ($criteria['dateBaseDateFrom_Y'] <> "" && $criteria['dateBaseDateFrom_M'] && $criteria['dateBaseDateFrom_D'] <> "") {
            $dateBaseDateFromStr = $criteria['dateBaseDateFrom_Y'] . '/' . $criteria['dateBaseDateFrom_M'] . '/' . $criteria['dateBaseDateFrom_D'] . ' 00:00:00';
        } else {
            $dateBaseDateFromStr = '1900/01/01 00:00:00';
        }
        $sql .= " AND ([WK_商品情報承認一覧ﾃﾞｰﾀ取得].[処理日時] BETWEEN :dateBaseDateFrom AND :dateBaseDateTo)";
        $param['dateBaseDateFrom'] = ['type' => 'str', 'value' => $dateBaseDateFromStr];
        $param['dateBaseDateTo'] = ['type' => 'str', 'value' => $criteria['dateBaseDateTo_Y'] . '/' . $criteria['dateBaseDateTo_M'] . '/' . $criteria['dateBaseDateTo_D'] . ' 23:59:59'];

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

        $stmt = $this->prepare($sql, 60);
        foreach ($param as $key => $value) {
            if ($value['type'] === 'int') {
                $stmt->bindIntValue($key, $value['value']);
            } elseif ($value['type'] === 'like') {
                $value['value'] = $this->formatToFuzzySearch($value['value']);
                $stmt->bindStrValue($key, $value['value']);
            } else {
                $stmt->bindStrValue($key, $value['value']);
            }
        }

        //登録処理実行
        return $stmt->executeSql();
    }

    /**
     * ワークテーブルの行番号更新処理。
     *
     * @param string $createDateTime 作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWorkRowNumber_forHistory(string $createDateTime): void
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WM_FDB商品情報承認一覧] SET
 [行番号] = TMP.行番号
 FROM
(SELECT
 [WM_FDB商品情報承認一覧].[作成日時]
,[WM_FDB商品情報承認一覧].[AspitID]
,[WM_FDB商品情報承認一覧].[承認ルートCD]
,ROW_NUMBER() OVER (ORDER BY [WM_FDB商品情報承認一覧].[承認ルートCD]) AS 行番号
 FROM [WM_FDB商品情報承認一覧]
 WHERE [WM_FDB商品情報承認一覧].[作成日時] = :createDateTime
 AND [WM_FDB商品情報承認一覧].[AspitID] = :aspitId
) AS TMP
 WHERE TMP.[作成日時] = [WM_FDB商品情報承認一覧].[作成日時]
 AND TMP.[AspitID] = [WM_FDB商品情報承認一覧].[AspitID]
 AND TMP.[承認ルートCD] = [WM_FDB商品情報承認一覧].[承認ルートCD]
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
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
    public function updateWorkTable_forHistory($requestData): int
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
   [承認] = :check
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
            $stmt->bindIntValue('workUserType', $this->getAspitSession()->workUserType());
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
SQL;
        // MEMO:AND [行番号] > 0 必要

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
[画像]
,[拡張子]
,[処理日時]
,[処理ユーザID]
,[ステータス]
,[承認ステータス]
,[承認段階]
,[承認ルート名]
,[メーカー名]
,[商品名]
,[メーカープライベートコード]
,[共通商品コード]
  FROM [WM_FDB商品情報承認一覧] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
   AND [AspitID] = :aspitID
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        //複数項目取得
        $data = $stmt->selectArrayData();

        //[WM_FDB商品情報承認一覧]リストデータを明細表示用に変換
        $pagingData->data = $this->convertListData_forHistory($data);

        return $pagingData;
    }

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

    /**
     * ページ遷移や更新要求のリクエストによるワークテーブル更新処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWorkByRequestData_forHistory(string $createDateTime, array $requestData)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WZ_PHPプロトタイプ用] SET
 [プロトタイプ名称] = :name
,[プロトタイプ区分] = :kubun
,[プロトタイプ数量] = :amount
,[プロトタイプ倍率] = :rate
,[プロトタイプファイル名] = :fileName
,[削除フラグ] = :deleteFlag
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [プロトタイプCD] = :code
SQL;
        if (array_key_exists('key', $requestData)) {
            $maxKey = (int)$requestData['key'];
            for ($key = 0; $key <= $maxKey; $key++) {
                //行番号の情報があるレコードを１行ずつ更新する
                //TODO: デフォルト値の追加によりチェックボックス等の漏れを防止
                $requestData += [
                    'code_' . $key       => '',
                    'name_' . $key       => '',
                    'kubun_' . $key      => 0,
                    'amount_' . $key     => 0,
                    'rate_' . $key       => 0,
                    'fileName_' . $key   => '',
                    'deleteFlag_' . $key => 0,
                ];

                if ($this->notEmpty($requestData['code_' . $key])) {
                    //プリペアドステートメント
                    $stmt = $this->prepare($sql);
                    $stmt->bindStrValue('createDateTime', $createDateTime);
                    $stmt->bindStrValue('aspitId', $this->getAspitID());
                    $stmt->bindIntValue('code', $requestData['code_' . $key]);
                    $stmt->bindStrValue('name', $requestData['name_' . $key]);
                    $stmt->bindIntValue('kubun', $requestData['kubun_' . $key]);
                    $stmt->bindIntValue('amount', $requestData['amount_' . $key]);
                    $stmt->bindDecValue('rate', $requestData['rate_' . $key]);
                    $stmt->bindStrValue('fileName', $requestData['fileName_' . $key]);
                    $stmt->bindBoolValue('deleteFlag', ($requestData['deleteFlag_' . $key] === '1'));
                    //更新処理
                    $stmt->executeSql();
                }
            }
        }
    }
    //endregion

    //region updateメソッドでの利用を想定したサンプルメソッド

    /**
     * [Z_プロトタイプ設定]のレコード更新処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $updateDateTime [Z_プロトタイプ設定].[更新日付]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateRecord(array $requestData, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [Z_プロトタイプ設定] SET
 [名称検索可否] = :enableSearchName
,[数量最小値] = :minAmount
,[数量最大値] = :maxAmount
,[ﾕｰｻﾞID] = :logonUserId
,[更新日付] = :updateDateTime
 WHERE [ID] = 1
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindBoolValue('enableSearchName', $requestData['enableSearchName'] === EnableFilter::ENABLE);
        $stmt->bindIntValue('minAmount', $requestData['minAmount']);
        $stmt->bindIntValue('maxAmount', $requestData['maxAmount']);
        $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        //更新処理
        return $stmt->executeSql();
    }

    /**
     * [WZ_PHPプロトタイプ用]による[Z_プロトタイプ用]のレコード更新・削除処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     * TODO: ※MERGE文のサンプルとしてINSERTも書いておく。
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param string $updateDateTime [Z_プロトタイプ用].[更新日付]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateRecords(string $createDateTime, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
MERGE INTO [Z_プロトタイプ用] USING
(SELECT
 [プロトタイプCD]
,[プロトタイプ名称]
,[プロトタイプ区分]
,[プロトタイプ数量]
,[プロトタイプ倍率]
,[プロトタイプファイル名]
,[削除フラグ]
,:logonUserId AS ﾕｰｻﾞID
,:updateDateTime AS 更新日付
 FROM [WZ_PHPプロトタイプ用] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
) AS TMP
 ON TMP.[プロトタイプCD] = [Z_プロトタイプ用].[プロトタイプCD]
 WHEN MATCHED AND [削除フラグ] = 1 THEN
 DELETE
 WHEN MATCHED AND [削除フラグ] = 0 THEN
 UPDATE SET
 [プロトタイプ名称] = TMP.[プロトタイプ名称]
,[プロトタイプ区分] = TMP.[プロトタイプ区分]
,[プロトタイプ数量] = TMP.[プロトタイプ数量]
,[プロトタイプ倍率] = TMP.[プロトタイプ倍率]
,[プロトタイプファイル名] = TMP.[プロトタイプファイル名]
 WHEN NOT MATCHED THEN
 INSERT
([プロトタイプCD]
,[プロトタイプ名称]
,[プロトタイプ区分]
,[プロトタイプ数量]
,[プロトタイプ倍率]
,[プロトタイプファイル名]
,[ﾕｰｻﾞID]
,[更新日付]
)
 VALUES
(TMP.[プロトタイプCD]
,TMP.[プロトタイプ名称]
,TMP.[プロトタイプ区分]
,TMP.[プロトタイプ数量]
,TMP.[プロトタイプ倍率]
,TMP.[プロトタイプファイル名]
,TMP.[ﾕｰｻﾞID]
,TMP.[更新日付]
);
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        //更新処理
        return $stmt->executeSql();
    }
    //endregion

    //region insertメソッドでの利用を想定したサンプルメソッド
    /**
     * [Z_プロトタイプ用]のレコード登録処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $updateDateTime [Z_プロトタイプ用].[更新日付]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertRecord(array $requestData, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [Z_プロトタイプ用]
([プロトタイプCD]
,[プロトタイプ名称]
,[プロトタイプ区分]
,[プロトタイプ数量]
,[プロトタイプ倍率]
,[プロトタイプファイル名]
,[ﾕｰｻﾞID]
,[更新日付]
)
 VALUES
(:prototypeCode
,:prototypeName
,:prototypeKubun
,:prototypeAmount
,:prototypeRate
,:prototypeFileName
,:logonUserId
,:updateDateTime
);
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('prototypeCode', $requestData['code']);
        $stmt->bindStrValue('prototypeName', $requestData['name']);
        $stmt->bindIntValue('prototypeKubun', $requestData['kubun']);
        $stmt->bindIntValue('prototypeAmount', $requestData['amount']);
        $stmt->bindDecValue('prototypeRate', $requestData['rate']);
        $stmt->bindStrValue('prototypeFileName', $requestData['fileName']);
        $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        //登録処理
        return $stmt->executeSql();
    }
    //endregion

    //region kickExePreviewメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_プレビューログF]・[L_プレビュー検索条件F] への登録処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @param array  $settingList    設定リスト
     * @param string $programId      プログラムID
     * @return string [L_プレビューログF].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertPreviewLogTables(string $createDateTime, array $requestData, array $settingList, string $programId): string
    {
        $criteriaList = [];
        $criteria = '';

        //・コード
        switch ($requestData['protoCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($requestData['protoCodeFrom'])) {
                    $criteria = $requestData['protoCodeFrom'] . '（値指定）';
                } else {
                    $criteria = '指定無し';
                }
                break;
            case CodeMethod::MULTIPLE:
                $protoCodeList = [];
                if ($this->notEmpty($requestData['protoCodeList'])) {
                    $protoCodeList = explode("\n", str_replace("\r\n", "\n", $requestData['protoCodeList']));
                }
                if ($protoCodeList) {
                    $count = count($protoCodeList);
                    $criteria = $protoCodeList[0];
                    if ($count > 1) {
                        $criteria .= ' 他' . ($count - 1) . '件';
                    }
                } else {
                    $criteria = '指定無し';
                }
                break;
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($requestData['protoCodeFrom'])) {
                    $criteria = $requestData['protoCodeFrom'] . '（前方一致）';
                } else {
                    $criteria = '指定無し';
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($requestData['protoCodeFrom'])) {
                    $criteria = $requestData['protoCodeFrom'];
                    $criteria .= ' ～ ';
                    if ($this->notEmpty($requestData['protoCodeTo'])) {
                        $criteria .= $requestData['protoCodeTo'];
                    }
                } else {
                    if ($this->notEmpty($requestData['protoCodeTo'])) {
                        $criteria = ' ～ ' . $requestData['protoCodeTo'];
                    } else {
                        $criteria = '指定無し';
                    }
                }
                break;
        }
        $criteriaList[] = ['name' => 'コード', 'value' => $criteria];

        if ($settingList['名称検索可否']) {
            if ($this->notEmpty($requestData['protoName'])) {
                $criteria = $requestData['protoName'];
            } else {
                $criteria = '指定無し';
            }
            $criteriaList[] = ['name' => '名称', 'value' => $criteria];
        }


        $dao = new LPreviewLogDao($this->info);
        $shoriId = $dao->insertPreviewLog($createDateTime, $programId, '');
        $dao->insertPreviewCriteria($shoriId, $createDateTime, $criteriaList);
        return $shoriId;
    }

    /**
     * [L_プレビューログF]と[L_プレビュー検索条件F] の削除処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * プレビュー用のバッチ起動処理で通信エラー発生した際に、処理中のレコードを除去するために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $shoriId [L_プレビューログF].[処理ID]
     * @return int 削除行数
     */
    public function deletePreviewLogTables(string $shoriId): int
    {
        $dao = new LPreviewLogDao($this->info);
        return $dao->deletePreviewLogAndCriteria($shoriId);
    }

    /**
     * [L_プレビューログF].[処理ｽﾃｰﾀｽ]が100未満だった場合に、999(異常終了)に更新する処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * プレビュー用のバッチ起動処理で起動エラーが発生した際に、処理中のレコードを異常終了にするために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $shoriId [L_プレビューログF].[処理ID]
     * @return int 更新行数
     */
    public function updatePreviewLogStatus_ProcessingToFailed(string $shoriId): int
    {
        $dao = new LPreviewLogDao($this->info);
        return $dao->updatePreviewLogStatus_ProcessingToFailed($shoriId);
    }
    //endregion

    //region kickExeDownloadメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_ダウンロードログF]・[L_ダウンロード検索条件F] への登録処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @param array  $settingList    設定リスト
     * @param string $programId      プログラムID
     * @return string [L_ダウンロードログF].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertDownloadLogTables(string $createDateTime, array $requestData, array $settingList, string $programId): string
    {
        $criteriaList = [];
        $criteria = '';

        //・コード
        switch ($requestData['protoCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($requestData['protoCodeFrom'])) {
                    $criteria = $requestData['protoCodeFrom'] . '（値指定）';
                } else {
                    $criteria = '指定無し';
                }
                break;
            case CodeMethod::MULTIPLE:
                $protoCodeList = [];
                if ($this->notEmpty($requestData['protoCodeList'])) {
                    $protoCodeList = explode("\n", str_replace("\r\n", "\n", $requestData['protoCodeList']));
                }
                if ($protoCodeList) {
                    $count = count($protoCodeList);
                    $criteria = $protoCodeList[0];
                    if ($count > 1) {
                        $criteria .= ' 他' . ($count - 1) . '件';
                    }
                } else {
                    $criteria = '指定無し';
                }
                break;
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($requestData['protoCodeFrom'])) {
                    $criteria = $requestData['protoCodeFrom'] . '（前方一致）';
                } else {
                    $criteria = '指定無し';
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($requestData['protoCodeFrom'])) {
                    $criteria = $requestData['protoCodeFrom'];
                    $criteria .= ' ～ ';
                    if ($this->notEmpty($requestData['protoCodeTo'])) {
                        $criteria .= $requestData['protoCodeTo'];
                    }
                } else {
                    if ($this->notEmpty($requestData['protoCodeTo'])) {
                        $criteria = ' ～ ' . $requestData['protoCodeTo'];
                    } else {
                        $criteria = '指定無し';
                    }
                }
                break;
        }
        $criteriaList[] = ['name' => 'コード', 'value' => $criteria];

        if ($settingList['名称検索可否']) {
            if ($this->notEmpty($requestData['protoName'])) {
                $criteria = $requestData['protoName'];
            } else {
                $criteria = '指定無し';
            }
            $criteriaList[] = ['name' => '名称', 'value' => $criteria];
        }


        $dao = new LDownloadLogDao($this->info);
        $shoriId = $dao->insertDownloadLog($createDateTime, $programId, '');
        $dao->insertDownloadCriteria($shoriId, $createDateTime, $criteriaList);
        return $shoriId;
    }

    /**
     * [L_ダウンロードログF]と[L_ダウンロード検索条件F] の削除処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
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

    //region waitDownloadメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_ダウンロードログF].[処理ｽﾃｰﾀｽ] の取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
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
     * TODO: 使用しない場合サンプルメソッドは削除すること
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

    //region loadHistoryLayerメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_ダウンロードログF] の取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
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
     * TODO: 使用しない場合サンプルメソッドは削除すること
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
     * [L_アップロードログF] の取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param int $limitCount 抽出件数
     * @return array [L_アップロードログF]の２次元配列
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectUploadHistory(int $limitCount): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT TOP 100
 [処理ID]
,[実行日時]
,[実行ユーザID]
,[処理ｽﾃｰﾀｽ]
,[対象件数]
,[処理件数]
,[エラー件数]
,[ファイル名]
,[処理対象ファイルパス]
,[バックアップファイルパス]
,[エラーファイルパス]
 FROM [L_アップロードログF] AS ログ WITH(NOLOCK)
 WHERE ログ.[ProgramId] = :programId
 AND ログ.[作業ユーザ企業CD] = :kigyoCode
 AND ログ.[ログオン利用者区分] = :logonUserType
 ORDER BY ログ.[実行日時] DESC
SQL;
        $aspitSession = $this->getAspitSession();
        $sql = str_replace('TOP 100', "TOP $limitCount", $sql);
        if ($aspitSession->logonUserType() === UserType::ASPIT) {
            //管理者ユーザは一般ユーザの履歴を参照可能
            $sql = str_replace('AND ログ.[ログオン利用者区分] = :logonUserType', '', $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('programId', $this->programId);
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        if ($aspitSession->logonUserType() !== UserType::ASPIT) {
            $stmt->bindIntValue('logonUserType', $aspitSession->logonUserType());
        }
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * [L_プレビューログF] の取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $fcmode   FCMode
     * @param int    $keepDays 表示日数
     * @return array [L_プレビューログF]の２次元配列
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPreviewLog(string $fcmode, int $keepDays): array
    {
        $dao = new LPreviewLogDao($this->info);
        return $dao->selectListOfPreviewLog($fcmode, $this->programId, $keepDays);
    }

    /**
     * [L_プレビュー検索条件F] の取得処理（プレビュー実行履歴の検索条件の取得）。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $fcmode   FCMode
     * @param int    $keepDays 表示日数
     * @return array ３次元配列（ [ 処理ID =>[L_プレビュー検索条件F]の２次元配列 ] という構造）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPreviewCriteria(string $fcmode, int $keepDays): array
    {
        $dao = new LPreviewLogDao($this->info);
        return $dao->selectListOfPreviewCriteria($fcmode, $this->programId, $keepDays);
    }

    /**
     * [L_ダウンロードログF] の取得処理（ダウンロードファイルパスの取得）。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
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
     * [L_アップロードログF] の取得処理（ダウンロードファイルパスの取得）。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $shoriId 処理ID
     * @return array [ダウンロード指定用のファイル名, ダウンロードさせるファイルのパス]
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコード無し時
     */
    public function selectUploadFileInfo(string $shoriId): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 ログ.[ファイル名]
,ログ.[バックアップファイルパス]
 FROM [L_アップロードログF] AS ログ WITH(NOLOCK)
 WHERE ログ.[処理ID] = :shoriId
 AND ログ.[ProgramId] = :programId
 AND ログ.[作業ユーザ企業CD] = :kigyoCode
SQL;
        $aspitSession = $this->getAspitSession();

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        $stmt->bindStrValue('programId', $this->programId);
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        //１次元配列取得用
        $fileInfo = $stmt->selectFirstRow();
        $fileName = $fileInfo['ファイル名'];
        $filePath = $fileInfo['バックアップファイルパス'];
        return [$fileName, $filePath];
    }

    /**
     * [L_アップロードログF] の取得処理（エラーファイルパスの取得）。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $shoriId 処理ID
     * @return array [ダウンロード指定用のファイル名, ダウンロードさせるファイルのパス]
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコード無し時
     */
    public function selectUploadErrorFileInfo(string $shoriId): array
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT
 ログ.[ファイル名]
,ログ.[エラーファイルパス]
 FROM [L_アップロードログF] AS ログ WITH(NOLOCK)
 WHERE ログ.[処理ID] = :shoriId
 AND ログ.[ProgramId] = :programId
 AND ログ.[作業ユーザ企業CD] = :kigyoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        //１次元配列取得用
        $fileInfo = $stmt->selectFirstRow();
        $fileName = 'err_' . $fileInfo['ファイル名'];
        $filePath = $fileInfo['エラーファイルパス'];
        return [$fileName, $filePath];
    }
    //endregion
}
