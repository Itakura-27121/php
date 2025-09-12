<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Dao;

//インポート
use App\Common\Dao\AspitStatementForBatch;
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\Food\LDownloadLogDao;
use App\Common\Dao\Food\ZBatchSqlDao;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\Food\Master\HanseihinKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Api\Dao\SelectboxDaibunruiDao;
use App\Controller\Food\Api\Dao\SelectboxShiiresakiDao;
use App\Controller\Food\Master\Item\Tmf480ColumnDefine;
use App\Controller\Food\Master\Tmf480Controller;


/**
 * 「企業食材一覧」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 18.9.6   No.18_041  食材マスタ関連機能改修 新規作成 by 村井
 * @version  Rev 18.9.6   No.18_041  食材マスタ関連機能改修 修正 by 吉村
 * @version  Rev 19.6.6   （help-4134）の関連：一般ユーザで管理者ユーザのアップロード関連ファイルをＤＬ可能だった問題に対応 by 吉村
 * @version  Rev 19.12.24 保守対応・No.67 企業食材一覧で条件絞込み時のレスポンス対応 by 吉村
 * @version  Rev 23.5.9   V2A9-98  食の安心情報サービスリニューアル（ｓ-1162） by 村山
 * @version  Rev 24.4.19   V2A9-98  食の安心情報サービスリニューアル（ｓ-1162）リリース後対応 by 村山
 * @version  Rev 25.3.28  V2A9-1212  【依頼】全仕入先食材マスタCSVダウンロード（help-13564） by 川村
 * @version  Rev 25.8.25  V2A9-1040 SVRの食材マスタ編集権限付与対応（s-1324） by 藤原
 */
class Tmf480Dao extends BaseAspitFoodDao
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
     * ログオン企業CDの返却。
     *
     * @return string ログオン企業CD。
     */
    private function getWorkComCode(): string
    {
        return $this->getAspitSession()->workComCode();
    }

    //region 初期表示時用のチェック処理関連

    /**
     * 仕入先リストの存在チェック処理。
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistShiiresakiList(array $criteria): bool
    {
        $dao = new SelectboxShiiresakiDao($this->info);
        return $dao->selectExistList($criteria);
    }

    /**
     * 大分類リストの存在チェック処理。
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistDaibunruiList(array $criteria): bool
    {
        $dao = new SelectboxDaibunruiDao($this->info);
        return $dao->selectExistList($criteria);
    }

    /**
     * 表示制御用の設定リスト取得処理
     *
     * 特殊フォーマットによる項目表示のチェックをまとめて行う
     *
     * @param string $mode           表示項目/ download: ダウンロード出力項目
     * @param string $shiiresakiCode 仕入先CD
     * @param string $kigyoCode      企業CD
     * @param bool   $isSVR          True:SVR FALSE:SVR以外
     * @return array                 表示制御用の設定リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDisplaySetting(string $mode, string $shiiresakiCode = '', string $kigyoCode = '', bool $isSVR): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 CASE WHEN EXISTS
 (SELECT * FROM [M_企業食材一覧表示項目設定] WITH(NOLOCK)
   WHERE [M_企業食材一覧表示項目設定].[企業CD] = [M_企業修正].[企業CD]
     AND [M_企業食材一覧表示項目設定].[項目ID] > 0
     AND [M_企業食材一覧表示項目設定].[表示対象区分] = :displayTargetKubun
 )
 THEN 1
 ELSE 0
 END AS 項目設定
,ISNULL([M_発注基本].[食材特殊フォーマット使用フラグ], 0) AS [食材特殊フォーマット使用フラグ]
,CASE WHEN EXISTS (SELECT * FROM [M_発注ｺﾝﾄﾛｰﾙ] WITH(NOLOCK) WHERE [M_発注ｺﾝﾄﾛｰﾙ].[企業CD] = [M_企業修正].[企業CD])
 THEN 1
 ELSE 0
 END AS 発注ｺﾝﾄﾛｰﾙ有無
,CASE WHEN EXISTS (SELECT * FROM [M_取引設定] WITH(NOLOCK) WHERE [M_取引設定].[企業CD] = [M_企業修正].[企業CD] AND [M_取引設定].[N価使用区分] = 1)
 THEN 1
 ELSE 0
 END AS N価使用
,ISNULL([M_企業修正].[食の安心情報ｻｰﾋﾞｽ使用区分], 0) AS [FDB加入区分]
,[M_企業修正].[不要食材削除フラグ]
,[M_企業修正].[食材承認ルート設定使用段階]
,[M_ｺﾝﾄﾛｰﾙ].[新消費税区分使用ﾌﾗｸﾞ]
,[M_ｺﾝﾄﾛｰﾙ].[ﾚｼﾋﾟ複数調理単位使用ﾌﾗｸﾞ]
,[M_ｺﾝﾄﾛｰﾙ].[伝票明細入力対象使用ﾌﾗｸﾞ]
,CASE WHEN EXISTS (SELECT * FROM [M_中分類] WITH(NOLOCK) WHERE [M_中分類].[企業CD] = [M_企業修正].[企業CD])
 THEN 1
 ELSE 0
 END AS 中分類有無
 FROM [M_企業修正] WITH(NOLOCK)
 CROSS JOIN [M_ｺﾝﾄﾛｰﾙ]
  LEFT JOIN [M_発注基本] WITH(NOLOCK)
    ON [M_発注基本].[企業CD] = [M_企業修正].[企業CD]
 WHERE [M_企業修正].[企業CD] = :kigyoCode
   AND [M_ｺﾝﾄﾛｰﾙ].[ID] = 1
SQL;
        if ($shiiresakiCode) {
            $sql = str_replace('AND [M_取引設定].[N価使用区分] = 1', 'AND [M_取引設定].[仕入先CD] = :shiiresakiCode AND [N価使用区分] = 1', $sql);
        }
        if ($isSVR) {
            if ($kigyoCode === '0' || $kigyoCode === '') {
                $sql = str_replace('FROM [M_企業修正] WITH(NOLOCK)', 'FROM [M_企業修正] WITH(NOLOCK) INNER JOIN [M_SVR担当店舗] WITH(NOLOCK) ON [M_企業修正].[企業CD] = [M_SVR担当店舗].[企業CD]', $sql);
                $sql = str_replace('[M_企業修正].[企業CD] = :kigyoCode', '[M_SVR担当店舗].[ﾛｸﾞｲﾝ企業CD] = :logonKigyoCode AND [M_SVR担当店舗].[ﾛｸﾞｲﾝﾕｰｻﾞID] = :logonUserId', $sql);
            }
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('displayTargetKubun', $mode === 'download' ? 2 : 1);
        if ($shiiresakiCode) {
            $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
        }
        if ($isSVR) {
            if ($kigyoCode === '0' || $kigyoCode === '') {
                $stmt->bindStrValue('logonKigyoCode', $this->getWorkComCode());
                $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
            } else {
                $stmt->bindStrValue('kigyoCode', $kigyoCode);
            }
        } else {
            $stmt->bindIntValue('kigyoCode', $this->getWorkComCode());
        }

        try {
            if ($isSVR) {
                if ($kigyoCode === '0' || $kigyoCode === '') {
                    return $stmt->selectArrayData();
                } else {
                    return $stmt->selectFirstRow();
                }
            }
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }
    //endregion

    //region [MNT_企業食材一覧表示項目_PHP]の参照処理

    /**
     * 表示項目設定の取得（企業設定）
     *
     * @param array  $settingList 表示制御用の設定リスト
     * @param string $mode        表示項目/ download: ダウンロード出力項目
     * @return array 項目
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectShowTable_Setting(array $settingList, string $mode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 標準設定.[項目ID]
,標準設定.[TBL項目名]
,標準設定.[表示項目名]
,標準設定.[選択必須項目区分]
,標準設定.[項目説明ID]
,企業設定.[表示固定区分]
,企業設定.[出力ﾌｫｰﾏｯﾄ]
,企業設定.[表示順]
 FROM [M_企業食材一覧表示項目設定] AS 企業設定 WITH(NOLOCK)
 INNER JOIN [MNT_企業食材一覧表示項目_PHP]
    AS 標準設定 WITH(NOLOCK)
    ON 標準設定.[項目ID] = 企業設定.[項目ID]
 WHERE 企業設定.[企業CD] = :kigyoCode
 AND 標準設定.表示区分 IN (1, :displayKubun)
 AND 企業設定.[表示対象区分] IN (0, :displayTargetKubun)
 AND 企業設定.[表示順] > 0
 AND 標準設定.[FCMode] = 0
SQL;
        //食材特殊フォーマット使用フラグ
        switch ($settingList['食材特殊フォーマット使用フラグ']) {
            case '0':
                //使用しない
                $sql .= '  AND 標準設定.[特殊項目1] = 0';
                break;
            case '1':
                //使用する
                $sql .= '  AND 標準設定.[特殊項目1] IN (0, 1)';
                break;
        }
        // 発注コントロールデータによる項目の表示
        if ($settingList['発注ｺﾝﾄﾛｰﾙ有無'] === '0') {
            $sql .= '  AND 標準設定.[特殊項目2] = 0';
        }
        // 取引設定マスタからN価を使用する設定か取得
        if ($settingList['N価使用'] === '0') {
            $sql .= '  AND 標準設定.[N価項目] = 0';
        }
        // FDB使用区分による項目の表示制御を設定
        if ($settingList['FDB加入区分'] === '0') {
            $sql .= '  AND 標準設定.[FDB項目] = 0';
        }
        // 食材承認ルート設定使用段階 = 0 の場合
        if ($settingList['食材承認ルート設定使用段階'] === '0') {
            $sql .= '  AND 標準設定.[食材承認ルート項目] = 0';
        }
        // 新消費税区分使用ﾌﾗｸﾞ = 0 の場合
        if ($settingList['新消費税区分使用ﾌﾗｸﾞ'] === '0') {
            $sql .= '  AND 標準設定.[新消費税区分項目] = 0';
        }
        // ﾚｼﾋﾟ複数調理単位使用ﾌﾗｸﾞ = 0 の場合
        if ($settingList['ﾚｼﾋﾟ複数調理単位使用ﾌﾗｸﾞ'] === '0') {
            $sql .= '  AND 標準設定.[ﾚｼﾋﾟ複数調理単位項目] = 0';
        }
        // 伝票明細入力対象使用ﾌﾗｸﾞ = 0 の場合
        if ($settingList['伝票明細入力対象使用ﾌﾗｸﾞ'] === '0') {
            $sql .= '  AND 標準設定.[伝票明細入力項目] = 0';
        }
        if (!$settingList['中分類有無']) {
            $sql .= '  AND 標準設定.[中分類項目] = 0';
        }
        $sql .= ' ORDER BY 企業設定.[表示順]';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getWorkComCode());
        $stmt->bindIntValue('displayKubun', $mode === 'download' ? 3 : 2);
        $stmt->bindIntValue('displayTargetKubun', $mode === 'download' ? 2 : 1);
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * 表示項目設定の取得（標準設定）
     *
     * @param array  $settingList 表示制御用の設定リスト
     * @param string $mode        表示項目/ download: ダウンロード出力項目
     * @param bool   $isSVR       True:SVR FALSE:SVR以外
     * @return array 項目
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectShowTable_Default(array $settingList, string $mode, bool $isSVR): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 標準設定.[項目ID]
,標準設定.[TBL項目名]
,標準設定.[表示項目名]
,標準設定.[選択必須項目区分]
,標準設定.[項目説明ID]
,標準設定.[表示固定区分]
,標準設定.[出力ﾌｫｰﾏｯﾄ]
,標準設定.[表示順] AS 表示順
 FROM [MNT_企業食材一覧表示項目_PHP] AS 標準設定 WITH(NOLOCK)
 WHERE 標準設定.[表示区分] IN (1, :displayKubun)
 AND 標準設定.[表示対象区分] IN (0, :displayTargetKubun)
 AND 標準設定.[表示順] > 0
SQL;
        //食材特殊フォーマット使用フラグ
        switch ($settingList['食材特殊フォーマット使用フラグ']) {
            case '0':
                //使用しない
                $sql .= '  AND 標準設定.[特殊項目1] = 0';
                break;
            case '1':
                //使用する
                $sql .= '  AND 標準設定.[特殊項目1] IN (0, 1)';
                break;
        }
        // 発注コントロールデータによる項目の表示
        if ($settingList['発注ｺﾝﾄﾛｰﾙ有無'] === '0') {
            $sql .= '  AND 標準設定.[特殊項目2] = 0';
        }
        // 取引設定マスタからN価を使用する設定か取得
        if ($settingList['N価使用'] === '0') {
            $sql .= '  AND 標準設定.[N価項目] = 0';
        }
        // FDB使用区分による項目の表示制御を設定
        if ($settingList['FDB加入区分'] === '0') {
            $sql .= '  AND 標準設定.[FDB項目] = 0';
        }
        // 食材承認ルート設定使用段階 = 0 の場合
        if ($settingList['食材承認ルート設定使用段階'] === '0') {
            $sql .= '  AND 標準設定.[食材承認ルート項目] = 0';
        }
        // 新消費税区分使用ﾌﾗｸﾞ = 0 の場合
        if ($settingList['新消費税区分使用ﾌﾗｸﾞ'] === '0') {
            $sql .= '  AND 標準設定.[新消費税区分項目] = 0';
        }
        // ﾚｼﾋﾟ複数調理単位使用ﾌﾗｸﾞ = 0 の場合
        if ($settingList['ﾚｼﾋﾟ複数調理単位使用ﾌﾗｸﾞ'] === '0') {
            $sql .= '  AND 標準設定.[ﾚｼﾋﾟ複数調理単位項目] = 0';
        }
        // 伝票明細入力対象使用ﾌﾗｸﾞ = 0 の場合
        if ($settingList['伝票明細入力対象使用ﾌﾗｸﾞ'] === '0') {
            $sql .= '  AND 標準設定.[伝票明細入力項目] = 0';
        }
        if (!$settingList['中分類有無']) {
            $sql .= '  AND 標準設定.[中分類項目] = 0';
        }
        if ($isSVR) {
            $sql .= '  AND 標準設定.[FCMode] = 3';
        } else {
            $sql .= '  AND 標準設定.[FCMode] = 0';
        }
        $sql .= ' ORDER BY 標準設定.[表示順]';

        if ($mode === 'download') {
            // DL出力項目設定の場合、抽出対象・抽出条件・ソートの全てで[表示順]に代わり、[DL表示順]を参照する
            // ※抽出の項目名は「表示順」のまま
            $sql = str_replace('標準設定.[表示順]', '標準設定.[DL表示順]', $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('displayTargetKubun', $mode === 'download' ? 2 : 1);
        $stmt->bindIntValue('displayKubun', $mode === 'download' ? 3 : 2);
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * 表示項目設定の取得（全項目）
     *
     * @param array  $settingList 表示制御用の設定リスト
     * @param string $mode        表示項目/ download: ダウンロード出力項目
     * @return array 項目
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectShowTable_All(array $settingList, string $mode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 標準設定.[項目ID]
,標準設定.[TBL項目名]
,標準設定.[表示項目名]
,標準設定.[選択必須項目区分]
,標準設定.[項目説明ID]
,標準設定.[表示固定区分]
,標準設定.[出力ﾌｫｰﾏｯﾄ]
 FROM [MNT_企業食材一覧表示項目_PHP] AS 標準設定 WITH(NOLOCK)
 WHERE 標準設定.[表示区分] IN (1, :displayKubun)
 AND 標準設定.[項目ID] > 0
AND 標準設定.[FCMode] = 0
SQL;
        //食材特殊フォーマット使用フラグ
        switch ($settingList['食材特殊フォーマット使用フラグ']) {
            case '0':
                //使用しない
                $sql .= '  AND 標準設定.[特殊項目1] = 0';
                break;
            case '1':
                //使用する
                $sql .= '  AND 標準設定.[特殊項目1] IN (0, 1)';
                break;
        }
        // 発注コントロールデータによる項目の表示
        if ($settingList['発注ｺﾝﾄﾛｰﾙ有無'] === '0') {
            $sql .= '  AND 標準設定.[特殊項目2] = 0';
        }
        // 取引設定マスタからN価を使用する設定か取得
        if ($settingList['N価使用'] === '0') {
            $sql .= '  AND 標準設定.[N価項目] = 0';
        }
        // FDB使用区分による項目の表示制御を設定
        if ($settingList['FDB加入区分'] === '0') {
            $sql .= '  AND 標準設定.[FDB項目] = 0';
        }
        // 食材承認ルート設定使用段階 = 0 の場合
        if ($settingList['食材承認ルート設定使用段階'] === '0') {
            $sql .= '  AND 標準設定.[食材承認ルート項目] = 0';
        }
        // 新消費税区分使用ﾌﾗｸﾞ = 0 の場合
        if ($settingList['新消費税区分使用ﾌﾗｸﾞ'] === '0') {
            $sql .= '  AND 標準設定.[新消費税区分項目] = 0';
        }
        // ﾚｼﾋﾟ複数調理単位使用ﾌﾗｸﾞ = 0 の場合
        if ($settingList['ﾚｼﾋﾟ複数調理単位使用ﾌﾗｸﾞ'] === '0') {
            $sql .= '  AND 標準設定.[ﾚｼﾋﾟ複数調理単位項目] = 0';
        }
        // 伝票明細入力対象使用ﾌﾗｸﾞ = 0 の場合
        if ($settingList['伝票明細入力対象使用ﾌﾗｸﾞ'] === '0') {
            $sql .= '  AND 標準設定.[伝票明細入力項目] = 0';
        }
        if (!$settingList['中分類有無']) {
            $sql .= '  AND 標準設定.[中分類項目] = 0';
        }
        $sql .= ' ORDER BY 標準設定.[項目ID]';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('displayKubun', $mode === 'download' ? 3 : 2);
        //複数項目取得
        return $stmt->selectArrayData();
    }
    //endregion

    //region WM_企業食材一覧の操作関連

    /**
     * ワークテーブル事前削除
     *
     * @param string $createDateTime 作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkTable(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM dbo.WM_企業食材一覧
 WHERE dbo.WM_企業食材一覧.AspitID = :aspitID
   AND dbo.WM_企業食材一覧.作成日時 = :createDateTime
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        //SQL実行
        $stmt->executeSql();

    }

    /**
     * ワークテーブル登録処理。
     *
     * @param string $createDateTime 作成日時
     * @param array  $formData       フォーム入力データ
     * @param array  $settingList    表示制御用の設定リスト
     * @param bool   $isSVR          True:SVR FALSE:SVR以外
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkTable(string $createDateTime, array $formData, array $settingList, bool $isSVR): int
    {
        //事前削除
        $this->deleteWorkTable($createDateTime);
        //INSERT実行
        $stmt = $this->getStmt_insertWorkByCriteria($createDateTime, $formData, $settingList, $isSVR);
        $rowCount = $stmt->executeSql();
        if ($formData['attachFile'] !== '2') {
            //名称系項目の更新（※現在は[添付ﾌｧｲﾙ名称X]のみのため、添付ファイル無しのみ、の場合は呼ばない）
            $this->updateWorkNameColumns($createDateTime);
        }
        //行番号の更新
        $this->updateWorkRowNumber($createDateTime);
        return $rowCount;
    }

    /**
     * [Z_バッチ実行SQL]へのワークテーブル登録SQL登録処理。
     *
     * @param string $createDateTime 作成日時
     * @param array  $requestData    画面からのリクエストデータ
     * @param array  $settingList    表示制御用の設定リスト
     * @param bool   $isSVR          True:SVR FALSE:SVR以外
     * @return string [Z_バッチ実行SQL].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertBatchSql_ForInsertWork(string $createDateTime, array $requestData, array $settingList, bool $isSVR): string
    {
        //事前削除
        $this->deleteWorkTable($createDateTime);
        //検索条件をバッチ実行SQLに保存し、処理IDを返す
        $stmt = $this->getStmt_insertWorkByCriteria($createDateTime, $requestData, $settingList, $isSVR);
        $dao = new ZBatchSqlDao($this->info);
        return $dao->insertBatchSql($this->programId, $stmt);
    }

    /**
     * insertWorkTable()用のステートメントを返却する。
     *
     * @param string $createDateTime 作成日時
     * @param array  $criteria       検索条件（画面のフォーム入力データ）
     * @param array  $settingList    表示制御用の設定リスト
     * @param bool   $isSVR          True:SVR FALSE:SVR以外
     * @return AspitStatementForBatch ステートメント
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function getStmt_insertWorkByCriteria(string $createDateTime, array $criteria, array $settingList, bool $isSVR): AspitStatementForBatch
    {
        if ($criteria['shiiresaki'] && $criteria['hanseihinKubun'] === HanseihinKubun::HANSEIHIN) {
            //NO_RECORD
            $sql = "INSERT INTO [WM_企業食材一覧] ([作成日時],[AspitID],[企業CD],[企業食材CD],[食材ID]) SELECT '' AS 作成日時,'' AS AspitID,0 AS 企業CD,'' AS 企業食材CD,0 AS 食材ID WHERE 1=0";
            $stmt = $this->prepareForBatch($sql);
            return $stmt;
        }
        $param = [];

        if ($isSVR) {
            $kigyoCode = $criteria['kigyo'];
        } else {
            $kigyoCode = $this->getWorkComCode();
        }

        $today = date_create('today')->format(DateTimeUtility::DATE);
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WM_企業食材一覧]
([作成日時]
,[AspitID]
,[承認ｽﾃｰﾀｽ]
,[企業CD]
,[企業食材CD]
,[企業食材名称]
,[企業食材ｶﾅ名称]
,[半製品区分]
,[大分類CD]
,[大分類名称]
,[中分類CD]
,[中分類名称]
,[業者CD]
,[業者名称]
,[食材ID]
,[業者食材CD]
,[業者食材名称]
,[業者食材ｶﾅ名称]
,[規格]
,[規格ｶﾅ名称]
,[取扱開始日]
,[取扱終了日]
,[本部旧売価]
,[店舗旧売価]
,[店舗旧単価適用区分]
,[新単価開始日]
,[本部新売価]
,[店舗新売価]
,[店舗新単価適用区分]
,[単価単位]
,[単価単位名称]
,[発注入数]
,[発注単位]
,[発注単位名称]
,[消費税区分]
,[発注区分]
,[物流区分]
,[諸口区分]
,[相場品区分]
,[JANCD]
,[配送ﾊﾟﾀｰﾝCD]
,[配送区分]
,[配送部門CD]
,[配送部門名称]
,[調理単位CD]
,[調理単位名称]
,[調理倍率]
,[廃棄率]
,[仕入区分]
,[経費区分]
,[棚番CD]
,[棚番名称]
,[商品区分]
,[自社管理項目]
,[ロス管理対象区分]
,[本部配送ﾊﾟﾀｰﾝCD]
,[本部在庫単位]
,[本部在庫単位名称]
,[本部発注単位]
,[本部発注単位名称]
,[本部入数]
,[振替単価]
,[振替単価適用区分]
,[新振替単価開始日]
,[新振替単価]
,[新振替単価適用区分]
,[半製品原価]
,[新半製品開始日]
,[新半製品原価]
,[業者本部旧売価]
,[業者店舗旧売価]
,[業者店舗旧単価適用区分]
,[業者新単価開始日]
,[業者本部新売価]
,[業者店舗新売価]
,[業者店舗新単価適用区分]
,[業者単価単位]
,[業者発注入数]
,[業者発注単位]
,[業者消費税区分]
,[業者発注区分]
,[業者物流区分]
,[業者相場品区分]
,[業者JANCD]
,[本部旧売価2]
,[店舗旧売価2]
,[店舗旧単価適用区分2]
,[本部新売価2]
,[店舗新売価2]
,[店舗新単価適用区分2]
,[発注入数2]
,[発注単位2]
,[発注単位名称2]
,[本部旧売価3]
,[店舗旧売価3]
,[店舗旧単価適用区分3]
,[本部新売価3]
,[店舗新売価3]
,[店舗新単価適用区分3]
,[発注入数3]
,[発注単位3]
,[発注単位名称3]
,[業者本部旧売価2]
,[業者店舗旧売価2]
,[業者店舗旧単価適用区分2]
,[業者本部新売価2]
,[業者店舗新売価2]
,[業者店舗新単価適用区分2]
,[業者発注入数2]
,[業者発注単位2]
,[業者本部旧売価3]
,[業者店舗旧売価3]
,[業者店舗旧単価適用区分3]
,[業者本部新売価3]
,[業者店舗新売価3]
,[業者店舗新単価適用区分3]
,[業者発注入数3]
,[業者発注単位3]
,[小数発注]
,[業者小数発注]
,[追加配送ﾊﾟﾀｰﾝCD1]
,[追加配送ﾊﾟﾀｰﾝCD2]
,[追加配送ﾊﾟﾀｰﾝCD3]
,[追加配送ﾊﾟﾀｰﾝCD4]
,[本部追加配送ﾊﾟﾀｰﾝCD1]
,[本部追加配送ﾊﾟﾀｰﾝCD2]
,[本部追加配送ﾊﾟﾀｰﾝCD3]
,[本部追加配送ﾊﾟﾀｰﾝCD4]
,[使用区分]
,[単価ｱﾝﾏｯﾁ区分]
,[店舗別食材終了日]
,[食材設定FLG]
,[仕入先選択FLG]
,[2価使用区分]
,[3価使用区分]
,[備考]
,[業者備考]
,[配送ﾊﾟﾀｰﾝ名称]
,[追加配送ﾊﾟﾀｰﾝ名称1]
,[追加配送ﾊﾟﾀｰﾝ名称2]
,[追加配送ﾊﾟﾀｰﾝ名称3]
,[追加配送ﾊﾟﾀｰﾝ名称4]
,[本部配送ﾊﾟﾀｰﾝ名称]
,[本部追加配送ﾊﾟﾀｰﾝ名称1]
,[本部追加配送ﾊﾟﾀｰﾝ名称2]
,[本部追加配送ﾊﾟﾀｰﾝ名称3]
,[本部追加配送ﾊﾟﾀｰﾝ名称4]
,[業者単価単位名称]
,[業者発注単位名称]
,[業者発注単位名称2]
,[業者発注単位名称3]
,[備考2]
,[業者備考2]
,[備考3]
,[業者備考3]
,[商品情報管理区分]
,[小分け対象区分]
,[温度帯]
,[不定貫対象区分]
,[伝票明細入力対象区分]
,[消費税率区分]
,[新消費税区分開始日]
,[業者新消費税区分開始日]
,[新消費税区分]
,[業者新消費税区分]
,[食材承認ルートCD]
,[食材承認ルート名]
,[相場品初期単価]
,[調理単位2使用区分]
,[調理単位2CD]
,[調理単位2名称]
,[調理倍率2]
,[廃棄率2]
,[調理単位3使用区分]
,[調理単位3CD]
,[調理単位3名称]
,[調理倍率3]
,[廃棄率3]
,[添付ﾌｧｲﾙID1]
,[添付ﾌｧｲﾙ名称1]
,[添付ﾌｧｲﾙID2]
,[添付ﾌｧｲﾙ名称2]
,[添付ﾌｧｲﾙID3]
,[添付ﾌｧｲﾙ名称3]
,[削除予定日付]
,[行番号]
,[削除チェック]
,[企業略称]
)
SELECT
 :createDateTime AS 作成日時
,:aspitID AS AspitID
,ISNULL(WK_食材.承認ｽﾃｰﾀｽ,CASE WHEN(CASE WHEN WK_食材.修正日付 IS NULL THEN WK_食材.登録日付 ELSE WK_食材.修正日付 END) > ISNULL(WK_食材.企業反映日付,'0000/00/00') THEN 1 ELSE 2 END) AS 承認ｽﾃｰﾀｽ
,WK_食材.[企業CD]
,WK_食材.[企業食材CD]
,WK_食材.[企業食材名称]
,WK_食材.[企業食材ｶﾅ名称]
,WK_食材.[半製品区分]
,WK_食材.[大分類CD]
,[M_大分類].[大分類名称]
,WK_食材.[中分類CD]
,[M_中分類].[中分類名称]
,WK_食材.[業者CD]
,[M_企業仕入先].[仕入先略称] AS 業者名称
,ISNULL(WK_食材.[食材ID], 0) AS 食材ID
,WK_食材.[業者食材CD]
,WK_食材.[業者食材名称]
,WK_食材.[業者食材ｶﾅ名称]
,WK_食材.[規格]
,WK_食材.[規格ｶﾅ名称]
,ISNULL(WK_食材.[取扱開始日],'0000/00/00') AS 取扱開始日
,ISNULL(WK_食材.[取扱終了日],'9999/99/99') AS 取扱終了日
,WK_食材.[本部旧売価]
,WK_食材.[店舗旧売価]
,WK_食材.[店舗旧単価適用区分]
,WK_食材.[新単価開始日]
,WK_食材.[本部新売価]
,WK_食材.[店舗新売価]
,WK_食材.[店舗新単価適用区分]
,WK_食材.[単価単位]
,単価単位.[単位名称] AS 単価単位名称
,WK_食材.[発注入数]
,WK_食材.[発注単位]
,発注単位.[単位名称] AS 発注単位名称
,WK_食材.[消費税区分]
,WK_食材.[発注区分]
,WK_食材.[物流区分]
,WK_食材.[諸口区分]
,WK_食材.[相場品区分]
,WK_食材.[JANCD]
,WK_食材.[配送ﾊﾟﾀｰﾝCD]
,WK_食材.[配送区分]
,WK_食材.[配送部門CD]
,配送部門.[店舗名称] AS 配送部門名称
,WK_食材.[調理単位CD]
,調理単位.[単位名称] AS 調理単位名称
,WK_食材.[調理倍率]
,WK_食材.[廃棄率]
,WK_食材.[仕入区分]
,WK_食材.[経費区分]
,WK_食材.[棚番CD]
,[M_棚番].[棚番名称]
,WK_食材.[商品区分]
,WK_食材.[自社管理項目]
,WK_食材.[ロス管理対象区分]
,WK_食材.[本部配送ﾊﾟﾀｰﾝCD]
,WK_食材.[本部在庫単位]
,本部在庫単位.[単位名称] AS 本部在庫単位名称
,WK_食材.[本部発注単位]
,本部発注単位.[単位名称] AS 本部発注単位名称
,WK_食材.[本部入数]
,WK_食材.[振替単価]
,WK_食材.[振替単価適用区分]
,WK_食材.[新振替単価開始日]
,WK_食材.[新振替単価]
,WK_食材.[新振替単価適用区分]
,WK_食材.[半製品原価]
,WK_食材.[新半製品開始日]
,WK_食材.[新半製品原価]
,WK_食材.[業者本部旧売価]
,WK_食材.[業者店舗旧売価]
,WK_食材.[業者店舗旧単価適用区分]
,WK_食材.[業者新単価開始日]
,WK_食材.[業者本部新売価]
,WK_食材.[業者店舗新売価]
,WK_食材.[業者店舗新単価適用区分]
,WK_食材.[業者単価単位]
,WK_食材.[業者発注入数]
,WK_食材.[業者発注単位]
,WK_食材.[業者消費税区分]
,WK_食材.[業者発注区分]
,WK_食材.[業者物流区分]
,WK_食材.[業者相場品区分]
,WK_食材.[業者JANCD]
,WK_食材.[本部旧売価2]
,WK_食材.[店舗旧売価2]
,WK_食材.[店舗旧単価適用区分2]
,WK_食材.[本部新売価2]
,WK_食材.[店舗新売価2]
,WK_食材.[店舗新単価適用区分2]
,WK_食材.[発注入数2]
,WK_食材.[発注単位2]
,発注単位2.[単位名称] AS 発注単位名称2
,WK_食材.[本部旧売価3]
,WK_食材.[店舗旧売価3]
,WK_食材.[店舗旧単価適用区分3]
,WK_食材.[本部新売価3]
,WK_食材.[店舗新売価3]
,WK_食材.[店舗新単価適用区分3]
,WK_食材.[発注入数3]
,WK_食材.[発注単位3]
,発注単位3.[単位名称] AS 発注単位名称3
,WK_食材.[業者本部旧売価2]
,WK_食材.[業者店舗旧売価2]
,WK_食材.[業者店舗旧単価適用区分2]
,WK_食材.[業者本部新売価2]
,WK_食材.[業者店舗新売価2]
,WK_食材.[業者店舗新単価適用区分2]
,WK_食材.[業者発注入数2]
,WK_食材.[業者発注単位2]
,WK_食材.[業者本部旧売価3]
,WK_食材.[業者店舗旧売価3]
,WK_食材.[業者店舗旧単価適用区分3]
,WK_食材.[業者本部新売価3]
,WK_食材.[業者店舗新売価3]
,WK_食材.[業者店舗新単価適用区分3]
,WK_食材.[業者発注入数3]
,WK_食材.[業者発注単位3]
,WK_食材.[小数発注]
,WK_食材.[業者小数発注]
,WK_食材.[追加配送ﾊﾟﾀｰﾝCD1]
,WK_食材.[追加配送ﾊﾟﾀｰﾝCD2]
,WK_食材.[追加配送ﾊﾟﾀｰﾝCD3]
,WK_食材.[追加配送ﾊﾟﾀｰﾝCD4]
,WK_食材.[本部追加配送ﾊﾟﾀｰﾝCD1]
,WK_食材.[本部追加配送ﾊﾟﾀｰﾝCD2]
,WK_食材.[本部追加配送ﾊﾟﾀｰﾝCD3]
,WK_食材.[本部追加配送ﾊﾟﾀｰﾝCD4]
,WK_食材.[使用区分]
,WK_食材.[単価ｱﾝﾏｯﾁ区分]
,WK_食材.[店舗別食材終了日]
,CASE WHEN WK_食材.[食材設定FLG] <> 0 THEN 1 ELSE [WK_食材].[食材設定FLG] END AS 食材設定FLG
,WK_食材.[仕入先選択FLG]
,CASE WHEN WK_食材.[本部旧売価2] IS NULL THEN 0 ELSE 1 END AS [2価使用区分]
,CASE WHEN WK_食材.[本部旧売価3] IS NULL THEN 0 ELSE 1 END AS [3価使用区分]
,WK_食材.[備考]
,WK_食材.[業者備考]
,WK_食材.[配送ﾊﾟﾀｰﾝ名称]
,WK_食材.[追加配送ﾊﾟﾀｰﾝ名称1]
,WK_食材.[追加配送ﾊﾟﾀｰﾝ名称2]
,WK_食材.[追加配送ﾊﾟﾀｰﾝ名称3]
,WK_食材.[追加配送ﾊﾟﾀｰﾝ名称4]
,WK_食材.[本部配送ﾊﾟﾀｰﾝ名称]
,WK_食材.[本部追加配送ﾊﾟﾀｰﾝ名称1]
,WK_食材.[本部追加配送ﾊﾟﾀｰﾝ名称2]
,WK_食材.[本部追加配送ﾊﾟﾀｰﾝ名称3]
,WK_食材.[本部追加配送ﾊﾟﾀｰﾝ名称4]
,業者単価単位.[単位名称] AS 業者単価単位名称
,業者発注単位.[単位名称] AS 業者発注単位名称
,業者発注単位2.[単位名称] AS 業者発注単位名称2
,業者発注単位3.[単位名称] AS 業者発注単位名称3
,WK_食材.[備考2]
,WK_食材.[業者備考2]
,WK_食材.[備考3]
,WK_食材.[業者備考3]
,WK_食材.[商品情報管理区分]
,WK_食材.[小分け対象区分]
,WK_食材.[温度帯]
,WK_食材.[不定貫対象区分]
,WK_食材.[伝票明細入力対象区分]
,WK_食材.[消費税率区分]
,WK_食材.[新消費税区分開始日]
,WK_食材.[業者新消費税区分開始日]
,WK_食材.[新消費税区分]
,WK_食材.[業者新消費税区分]
,WK_食材.[食材承認ルートCD]
,WK_食材.[食材承認ルート名]
,WK_食材.[相場品初期単価]
,WK_食材.[調理単位2使用区分]
,WK_食材.[調理単位2CD]
,調理単位2.[単位名称] AS 調理単位2名称
,WK_食材.[調理倍率2]
,WK_食材.[廃棄率2]
,WK_食材.[調理単位3使用区分]
,WK_食材.[調理単位3CD]
,調理単位3.[単位名称] AS 調理単位3名称
,WK_食材.[調理倍率3]
,WK_食材.[廃棄率3]
,WK_食材.[添付ﾌｧｲﾙID1]
,NULL AS 添付ﾌｧｲﾙ名称1
,WK_食材.[添付ﾌｧｲﾙID2]
,NULL AS 添付ﾌｧｲﾙ名称2
,WK_食材.[添付ﾌｧｲﾙID3]
,NULL AS 添付ﾌｧｲﾙ名称3
,WK_食材.[削除予定日付]
,0 AS 行番号
,0 AS 削除チェック
,NULL AS 企業略称
 FROM
(SELECT 0 AS 企業CD,0 AS 企業食材CD,0 AS 企業食材名称,0 AS 企業食材ｶﾅ名称,0 AS 半製品区分,0 AS 大分類CD,0 AS 中分類CD,0 AS 配送区分,0 AS 配送部門CD,0 AS 調理単位CD,0 AS 調理倍率,0 AS 廃棄率,0 AS 仕入区分,0 AS 経費区分,0 AS 棚番CD,0 AS 本部在庫単位,0 AS 本部発注単位,0 AS 本部入数,0 AS 新振替単価開始日,0 AS 振替単価,0 AS 振替単価適用区分,0 AS 新振替単価,0 AS 新振替単価適用区分,0 AS 半製品原価,0 AS 本部配送ﾊﾟﾀｰﾝCD,0 AS 本部配送ﾊﾟﾀｰﾝ名称,0 AS 商品区分,0 AS 自社管理項目,0 AS ロス管理対象区分,0 AS 新半製品開始日,0 AS 新半製品原価,0 AS 相場品初期単価,0 AS 調理単位2使用区分,0 AS 調理単位2CD,0 AS 調理倍率2,0 AS 廃棄率2,0 AS 調理単位3使用区分,0 AS 調理単位3CD,0 AS 調理倍率3,0 AS 廃棄率3,0 AS 削除予定日付,0 AS 食材ID,0 AS 業者CD,0 AS 業者食材CD,0 AS 業者食材名称,0 AS 業者食材ｶﾅ名称,0 AS 規格,0 AS 規格ｶﾅ名称,0 AS 取扱開始日,0 AS 取扱終了日,0 AS 業者新単価開始日,0 AS 業者本部旧売価,0 AS 業者本部新売価,0 AS 業者店舗旧売価,0 AS 業者店舗新売価,0 AS 業者店舗旧単価適用区分,0 AS 業者店舗新単価適用区分,0 AS 新単価開始日,0 AS 本部旧売価,0 AS 本部新売価,0 AS 店舗旧売価,0 AS 店舗新売価,0 AS 店舗旧単価適用区分,0 AS 店舗新単価適用区分,0 AS 単価ｱﾝﾏｯﾁ区分,0 AS 単価単位,0 AS 発注入数,0 AS 発注単位,0 AS 消費税区分,0 AS 発注区分,0 AS 物流区分,0 AS 業者単価単位,0 AS 業者発注入数,0 AS 業者発注単位,0 AS 業者消費税区分,0 AS 業者発注区分,0 AS 業者物流区分,0 AS 諸口区分,0 AS 業者相場品区分,0 AS 相場品区分,0 AS 配送ﾊﾟﾀｰﾝCD,0 AS 配送ﾊﾟﾀｰﾝ名称,0 AS 登録日付,0 AS 商品情報管理区分,0 AS 修正日付,0 AS 企業反映日付,0 AS 小数発注,0 AS 業者小数発注,0 AS 備考,0 AS 業者備考,0 AS 温度帯,0 AS 不定貫対象区分,0 AS 伝票明細入力対象区分,0 AS 消費税率区分,0 AS 新消費税区分開始日,0 AS 業者新消費税区分開始日,0 AS 新消費税区分,0 AS 業者新消費税区分,0 AS 食材承認ルートCD,0 AS 食材承認ルート名,0 AS 添付ﾌｧｲﾙID1,0 AS 添付ﾌｧｲﾙID2,0 AS 添付ﾌｧｲﾙID3,0 AS 追加配送ﾊﾟﾀｰﾝCD1,0 AS 追加配送ﾊﾟﾀｰﾝCD2,0 AS 追加配送ﾊﾟﾀｰﾝCD3,0 AS 追加配送ﾊﾟﾀｰﾝCD4,0 AS 追加配送ﾊﾟﾀｰﾝ名称1,0 AS 追加配送ﾊﾟﾀｰﾝ名称2,0 AS 追加配送ﾊﾟﾀｰﾝ名称3,0 AS 追加配送ﾊﾟﾀｰﾝ名称4,0 AS 本部追加配送ﾊﾟﾀｰﾝCD1,0 AS 本部追加配送ﾊﾟﾀｰﾝCD2,0 AS 本部追加配送ﾊﾟﾀｰﾝCD3,0 AS 本部追加配送ﾊﾟﾀｰﾝCD4,0 AS 本部追加配送ﾊﾟﾀｰﾝ名称1,0 AS 本部追加配送ﾊﾟﾀｰﾝ名称2,0 AS 本部追加配送ﾊﾟﾀｰﾝ名称3,0 AS 本部追加配送ﾊﾟﾀｰﾝ名称4,0 AS 小分け対象区分,0 AS 承認ｽﾃｰﾀｽ,0 AS 本部旧売価2,0 AS 店舗旧売価2,0 AS 店舗旧単価適用区分2,0 AS 本部新売価2,0 AS 店舗新売価2,0 AS 店舗新単価適用区分2,0 AS 発注入数2,0 AS 発注単位2,0 AS 業者本部旧売価2,0 AS 業者店舗旧売価2,0 AS 業者店舗旧単価適用区分2,0 AS 業者本部新売価2,0 AS 業者店舗新売価2,0 AS 業者店舗新単価適用区分2,0 AS 業者発注入数2,0 AS 業者発注単位2,0 AS 備考2,0 AS 業者備考2,0 AS 本部旧売価3,0 AS 店舗旧売価3,0 AS 店舗旧単価適用区分3,0 AS 本部新売価3,0 AS 店舗新売価3,0 AS 店舗新単価適用区分3,0 AS 発注入数3,0 AS 発注単位3,0 AS 業者本部旧売価3,0 AS 業者店舗旧売価3,0 AS 業者店舗旧単価適用区分3,0 AS 業者本部新売価3,0 AS 業者店舗新売価3,0 AS 業者店舗新単価適用区分3,0 AS 業者発注入数3,0 AS 業者発注単位3,0 AS 備考3,0 AS 業者備考3,0 AS 使用区分,0 AS 店舗別食材終了日,0 AS 食材設定FLG,0 AS 仕入先選択FLG,0 AS JANCD,0 AS 業者JANCD
) AS WK_食材
 LEFT JOIN [M_企業仕入先] WITH(NOLOCK)
   ON [M_企業仕入先].[企業CD] = WK_食材.[企業CD]
  AND [M_企業仕入先].[仕入先CD] = WK_食材.[業者CD]
 LEFT JOIN [M_大分類] WITH(NOLOCK)
   ON [M_大分類].[企業CD] = WK_食材.[企業CD]
  AND [M_大分類].[大分類CD] = WK_食材.[大分類CD]
 LEFT JOIN [M_中分類] WITH(NOLOCK)
   ON [M_中分類].[企業CD] = WK_食材.[企業CD]
  AND [M_中分類].[大分類CD] = WK_食材.[大分類CD]
  AND [M_中分類].[中分類CD] = WK_食材.[中分類CD]
 LEFT JOIN [M_店舗]
   AS 配送部門 WITH(NOLOCK)
   ON 配送部門.[企業CD] = WK_食材.[企業CD]
  AND 配送部門.[店舗CD] = WK_食材.[配送部門CD]
  AND 配送部門.[店舗区分] = 2
 LEFT JOIN [M_単位]
   AS 単価単位 WITH(NOLOCK)
   ON 単価単位.[単位CD] = WK_食材.[単価単位]
 LEFT JOIN [M_単位]
   AS 発注単位 WITH(NOLOCK)
   ON 発注単位.[単位CD] = WK_食材.[発注単位]
 LEFT JOIN [M_単位]
   AS 業者単価単位 WITH(NOLOCK)
   ON 業者単価単位.[単位CD] = WK_食材.[業者単価単位]
 LEFT JOIN [M_単位]
   AS 業者発注単位 WITH(NOLOCK)
   ON 業者発注単位.[単位CD] = WK_食材.[業者発注単位]
 LEFT JOIN [M_単位]
   AS 発注単位2 WITH(NOLOCK)
   ON 発注単位2.[単位CD] = WK_食材.[発注単位2]
 LEFT JOIN [M_単位]
   AS 業者発注単位2 WITH(NOLOCK)
   ON 業者発注単位2.[単位CD] = WK_食材.[業者発注単位2]
 LEFT JOIN [M_単位]
   AS 発注単位3 WITH(NOLOCK)
   ON 発注単位3.[単位CD] = WK_食材.[発注単位3]
 LEFT JOIN [M_単位]
   AS 業者発注単位3 WITH(NOLOCK)
   ON 業者発注単位3.[単位CD] = WK_食材.[業者発注単位3]
 LEFT JOIN [M_単位]
   AS 調理単位 WITH(NOLOCK)
   ON 調理単位.[単位CD] = WK_食材.[調理単位CD]
 LEFT JOIN [M_単位]
   AS 調理単位2 WITH(NOLOCK)
   ON 調理単位2.[単位CD] = WK_食材.[調理単位2CD]
 LEFT JOIN [M_単位]
   AS 調理単位3 WITH(NOLOCK)
   ON 調理単位3.[単位CD] = WK_食材.[調理単位3CD]
 LEFT JOIN [M_単位]
   AS 本部在庫単位 WITH(NOLOCK)
   ON 本部在庫単位.[単位CD] = WK_食材.[本部在庫単位]
 LEFT JOIN [M_単位]
   AS 本部発注単位 WITH(NOLOCK)
   ON 本部発注単位.[単位CD] = WK_食材.[本部発注単位]
 LEFT JOIN [M_棚番] WITH(NOLOCK)
   ON [M_棚番].[企業CD] = WK_食材.[企業CD]
  AND [M_棚番].[棚番CD] = WK_食材.[棚番CD]
 LEFT JOIN [M_企業] WITH(NOLOCK)
    ON [M_企業].[企業CD] = WK_食材.[企業CD]

 WHERE CASE WHEN [M_企業仕入先].[企業CD] IS NULL
       THEN (CASE WHEN WK_食材.[半製品区分] = 1 THEN 0 ELSE 1 END)
       ELSE 0
       END = 0
SQL;
        //---------------------------------------------------------
        // ここまでがINSERT～SELECT～FROM～JOIN～WHERE句固定条件の部分
        // 残りの条件は後述
        //---------------------------------------------------------
        $param['aspitID'] = ['type' => 'str', 'value' => $this->getAspitID()];
        $param['createDateTime'] = ['type' => 'str', 'value' => $createDateTime];

        //「WK_食材」を置換
        list($subQuery, $param) = $this->getWorkShokuzaiSubQuery($criteria, $kigyoCode, $today, $settingList, $param, $isSVR);
        $search = "SELECT 0 AS 企業CD,0 AS 企業食材CD,0 AS 企業食材名称,0 AS 企業食材ｶﾅ名称,0 AS 半製品区分,0 AS 大分類CD,0 AS 中分類CD,0 AS 配送区分,0 AS 配送部門CD,0 AS 調理単位CD,0 AS 調理倍率,0 AS 廃棄率,0 AS 仕入区分,0 AS 経費区分,0 AS 棚番CD,0 AS 本部在庫単位,0 AS 本部発注単位,0 AS 本部入数,0 AS 新振替単価開始日,0 AS 振替単価,0 AS 振替単価適用区分,0 AS 新振替単価,0 AS 新振替単価適用区分,0 AS 半製品原価,0 AS 本部配送ﾊﾟﾀｰﾝCD,0 AS 本部配送ﾊﾟﾀｰﾝ名称,0 AS 商品区分,0 AS 自社管理項目,0 AS ロス管理対象区分,0 AS 新半製品開始日,0 AS 新半製品原価,0 AS 相場品初期単価,0 AS 調理単位2使用区分,0 AS 調理単位2CD,0 AS 調理倍率2,0 AS 廃棄率2,0 AS 調理単位3使用区分,0 AS 調理単位3CD,0 AS 調理倍率3,0 AS 廃棄率3,0 AS 削除予定日付,0 AS 食材ID,0 AS 業者CD,0 AS 業者食材CD,0 AS 業者食材名称,0 AS 業者食材ｶﾅ名称,0 AS 規格,0 AS 規格ｶﾅ名称,0 AS 取扱開始日,0 AS 取扱終了日,0 AS 業者新単価開始日,0 AS 業者本部旧売価,0 AS 業者本部新売価,0 AS 業者店舗旧売価,0 AS 業者店舗新売価,0 AS 業者店舗旧単価適用区分,0 AS 業者店舗新単価適用区分,0 AS 新単価開始日,0 AS 本部旧売価,0 AS 本部新売価,0 AS 店舗旧売価,0 AS 店舗新売価,0 AS 店舗旧単価適用区分,0 AS 店舗新単価適用区分,0 AS 単価ｱﾝﾏｯﾁ区分,0 AS 単価単位,0 AS 発注入数,0 AS 発注単位,0 AS 消費税区分,0 AS 発注区分,0 AS 物流区分,0 AS 業者単価単位,0 AS 業者発注入数,0 AS 業者発注単位,0 AS 業者消費税区分,0 AS 業者発注区分,0 AS 業者物流区分,0 AS 諸口区分,0 AS 業者相場品区分,0 AS 相場品区分,0 AS 配送ﾊﾟﾀｰﾝCD,0 AS 配送ﾊﾟﾀｰﾝ名称,0 AS 登録日付,0 AS 商品情報管理区分,0 AS 修正日付,0 AS 企業反映日付,0 AS 小数発注,0 AS 業者小数発注,0 AS 備考,0 AS 業者備考,0 AS 温度帯,0 AS 不定貫対象区分,0 AS 伝票明細入力対象区分,0 AS 消費税率区分,0 AS 新消費税区分開始日,0 AS 業者新消費税区分開始日,0 AS 新消費税区分,0 AS 業者新消費税区分,0 AS 食材承認ルートCD,0 AS 食材承認ルート名,0 AS 添付ﾌｧｲﾙID1,0 AS 添付ﾌｧｲﾙID2,0 AS 添付ﾌｧｲﾙID3,0 AS 追加配送ﾊﾟﾀｰﾝCD1,0 AS 追加配送ﾊﾟﾀｰﾝCD2,0 AS 追加配送ﾊﾟﾀｰﾝCD3,0 AS 追加配送ﾊﾟﾀｰﾝCD4,0 AS 追加配送ﾊﾟﾀｰﾝ名称1,0 AS 追加配送ﾊﾟﾀｰﾝ名称2,0 AS 追加配送ﾊﾟﾀｰﾝ名称3,0 AS 追加配送ﾊﾟﾀｰﾝ名称4,0 AS 本部追加配送ﾊﾟﾀｰﾝCD1,0 AS 本部追加配送ﾊﾟﾀｰﾝCD2,0 AS 本部追加配送ﾊﾟﾀｰﾝCD3,0 AS 本部追加配送ﾊﾟﾀｰﾝCD4,0 AS 本部追加配送ﾊﾟﾀｰﾝ名称1,0 AS 本部追加配送ﾊﾟﾀｰﾝ名称2,0 AS 本部追加配送ﾊﾟﾀｰﾝ名称3,0 AS 本部追加配送ﾊﾟﾀｰﾝ名称4,0 AS 小分け対象区分,0 AS 承認ｽﾃｰﾀｽ,0 AS 本部旧売価2,0 AS 店舗旧売価2,0 AS 店舗旧単価適用区分2,0 AS 本部新売価2,0 AS 店舗新売価2,0 AS 店舗新単価適用区分2,0 AS 発注入数2,0 AS 発注単位2,0 AS 業者本部旧売価2,0 AS 業者店舗旧売価2,0 AS 業者店舗旧単価適用区分2,0 AS 業者本部新売価2,0 AS 業者店舗新売価2,0 AS 業者店舗新単価適用区分2,0 AS 業者発注入数2,0 AS 業者発注単位2,0 AS 備考2,0 AS 業者備考2,0 AS 本部旧売価3,0 AS 店舗旧売価3,0 AS 店舗旧単価適用区分3,0 AS 本部新売価3,0 AS 店舗新売価3,0 AS 店舗新単価適用区分3,0 AS 発注入数3,0 AS 発注単位3,0 AS 業者本部旧売価3,0 AS 業者店舗旧売価3,0 AS 業者店舗旧単価適用区分3,0 AS 業者本部新売価3,0 AS 業者店舗新売価3,0 AS 業者店舗新単価適用区分3,0 AS 業者発注入数3,0 AS 業者発注単位3,0 AS 備考3,0 AS 業者備考3,0 AS 使用区分,0 AS 店舗別食材終了日,0 AS 食材設定FLG,0 AS 仕入先選択FLG,0 AS JANCD,0 AS 業者JANCD";
        $sql = str_replace($search, $subQuery, $sql);

        //----------------------
        // 条件分岐による置換を適用
        //----------------------
        //・食材特殊フォーマット使用フラグ
        if ($settingList['食材特殊フォーマット使用フラグ'] === '1') {
            //自社管理項目はINSERT
            $sql = str_replace(',WK_食材.[ロス管理対象区分]', ',NULL AS ロス管理対象区分', $sql);
        } else if ($settingList['食材特殊フォーマット使用フラグ'] === '2') {
            //自社管理項目もロス管理対象区分もINSERT
        } else {
            $sql = str_replace(',WK_食材.[自社管理項目]', ',NULL AS 自社管理項目', $sql);
            $sql = str_replace(',WK_食材.[ロス管理対象区分]', ',NULL AS ロス管理対象区分', $sql);
        }
        //・N単価利用フラグ = 1の場合
        if ($settingList['N価使用'] === '1') {
            //N価系項目をそのままINSERT
        } else {
            $sql = str_replace(',WK_食材.[本部旧売価2]', ',NULL AS 本部旧売価2', $sql);
            $sql = str_replace(',WK_食材.[店舗旧売価2]', ',NULL AS 店舗旧売価2', $sql);
            $sql = str_replace(',WK_食材.[店舗旧単価適用区分2]', ',NULL AS 店舗旧単価適用区分2', $sql);
            $sql = str_replace(',WK_食材.[本部新売価2]', ',NULL AS 本部新売価2', $sql);
            $sql = str_replace(',WK_食材.[店舗新売価2]', ',NULL AS 店舗新売価2', $sql);
            $sql = str_replace(',WK_食材.[店舗新単価適用区分2]', ',NULL AS 店舗新単価適用区分2', $sql);
            $sql = str_replace(',WK_食材.[発注入数2]', ',NULL AS 発注入数2', $sql);
            $sql = str_replace(',WK_食材.[発注単位2]', ',NULL AS 発注単位2', $sql);
            $sql = str_replace(',発注単位2.[単位名称] AS 発注単位名称2', ',NULL AS 発注単位名称2', $sql);
            $sql = str_replace(',WK_食材.[本部旧売価3]', ',NULL AS 本部旧売価3', $sql);
            $sql = str_replace(',WK_食材.[店舗旧売価3]', ',NULL AS 店舗旧売価3', $sql);
            $sql = str_replace(',WK_食材.[店舗旧単価適用区分3]', ',NULL AS 店舗旧単価適用区分3', $sql);
            $sql = str_replace(',WK_食材.[本部新売価3]', ',NULL AS 本部新売価3', $sql);
            $sql = str_replace(',WK_食材.[店舗新売価3]', ',NULL AS 店舗新売価3', $sql);
            $sql = str_replace(',WK_食材.[店舗新単価適用区分3]', ',NULL AS 店舗新単価適用区分3', $sql);
            $sql = str_replace(',WK_食材.[発注入数3]', ',NULL AS 発注入数3', $sql);
            $sql = str_replace(',WK_食材.[発注単位3]', ',NULL AS 発注単位3', $sql);
            $sql = str_replace(',発注単位3.[単位名称] AS 発注単位名称3', ',NULL AS 発注単位名称3', $sql);
            $sql = str_replace(',WK_食材.[業者本部旧売価2]', ',NULL AS 業者本部旧売価2', $sql);
            $sql = str_replace(',WK_食材.[業者店舗旧売価2]', ',NULL AS 業者店舗旧売価2', $sql);
            $sql = str_replace(',WK_食材.[業者店舗旧単価適用区分2]', ',NULL AS 業者店舗旧単価適用区分2', $sql);
            $sql = str_replace(',WK_食材.[業者本部新売価2]', ',NULL AS 業者本部新売価2', $sql);
            $sql = str_replace(',WK_食材.[業者店舗新売価2]', ',NULL AS 業者店舗新売価2', $sql);
            $sql = str_replace(',WK_食材.[業者店舗新単価適用区分2]', ',NULL AS 業者店舗新単価適用区分2', $sql);
            $sql = str_replace(',WK_食材.[業者発注入数2]', ',NULL AS 業者発注入数2', $sql);
            $sql = str_replace(',WK_食材.[業者発注単位2]', ',NULL AS 業者発注単位2', $sql);
            $sql = str_replace(',WK_食材.[業者本部旧売価3]', ',NULL AS 業者本部旧売価3', $sql);
            $sql = str_replace(',WK_食材.[業者店舗旧売価3]', ',NULL AS 業者店舗旧売価3', $sql);
            $sql = str_replace(',WK_食材.[業者店舗旧単価適用区分3]', ',NULL AS 業者店舗旧単価適用区分3', $sql);
            $sql = str_replace(',WK_食材.[業者本部新売価3]', ',NULL AS 業者本部新売価3', $sql);
            $sql = str_replace(',WK_食材.[業者店舗新売価3]', ',NULL AS 業者店舗新売価3', $sql);
            $sql = str_replace(',WK_食材.[業者店舗新単価適用区分3]', ',NULL AS 業者店舗新単価適用区分3', $sql);
            $sql = str_replace(',WK_食材.[業者発注入数3]', ',NULL AS 業者発注入数3', $sql);
            $sql = str_replace(',WK_食材.[業者発注単位3]', ',NULL AS 業者発注単位3', $sql);
            $sql = str_replace(',CASE WHEN WK_食材.[本部旧売価2] IS NULL THEN 0 ELSE 1 END AS [2価使用区分]', ',0 AS [2価使用区分]', $sql);
            $sql = str_replace(',CASE WHEN WK_食材.[本部旧売価3] IS NULL THEN 0 ELSE 1 END AS [3価使用区分]', ',0 AS [3価使用区分]', $sql);
            $sql = str_replace(',業者発注単位2.[単位名称] AS 業者発注単位名称2', ',NULL AS 業者発注単位名称2', $sql);
            $sql = str_replace(',業者発注単位3.[単位名称] AS 業者発注単位名称3', ',NULL AS 業者発注単位名称3', $sql);
        }
        //・食材特殊フォーマット使用フラグ2
        if ($settingList['発注ｺﾝﾄﾛｰﾙ有無'] === '1') {
            //発注関連項目をそのままINSERT
        } else {
            $sql = str_replace(',WK_食材.[小数発注]', ',NULL AS 小数発注', $sql);
            $sql = str_replace(',WK_食材.[業者小数発注]', ',NULL AS 業者小数発注', $sql);
            $sql = str_replace(',WK_食材.[追加配送ﾊﾟﾀｰﾝCD1]', ',NULL AS 追加配送ﾊﾟﾀｰﾝ1', $sql);
            $sql = str_replace(',WK_食材.[追加配送ﾊﾟﾀｰﾝCD2]', ',NULL AS 追加配送ﾊﾟﾀｰﾝ2', $sql);
            $sql = str_replace(',WK_食材.[追加配送ﾊﾟﾀｰﾝCD3]', ',NULL AS 追加配送ﾊﾟﾀｰﾝ3', $sql);
            $sql = str_replace(',WK_食材.[追加配送ﾊﾟﾀｰﾝCD4]', ',NULL AS 追加配送ﾊﾟﾀｰﾝ4', $sql);
            $sql = str_replace(',WK_食材.[本部追加配送ﾊﾟﾀｰﾝCD1]', ',NULL AS 本部追加配送ﾊﾟﾀｰﾝ1', $sql);
            $sql = str_replace(',WK_食材.[本部追加配送ﾊﾟﾀｰﾝCD2]', ',NULL AS 本部追加配送ﾊﾟﾀｰﾝ2', $sql);
            $sql = str_replace(',WK_食材.[本部追加配送ﾊﾟﾀｰﾝCD3]', ',NULL AS 本部追加配送ﾊﾟﾀｰﾝ3', $sql);
            $sql = str_replace(',WK_食材.[本部追加配送ﾊﾟﾀｰﾝCD4]', ',NULL AS 本部追加配送ﾊﾟﾀｰﾝ4', $sql);
            $sql = str_replace(',WK_食材.[備考]', ',NULL AS 備考', $sql);
            $sql = str_replace(',WK_食材.[業者備考]', ',NULL AS 業者備考', $sql);
            $sql = str_replace(',WK_食材.[追加配送ﾊﾟﾀｰﾝ名称1]', ',NULL AS 追加配送ﾊﾟﾀｰﾝ名称1', $sql);
            $sql = str_replace(',WK_食材.[追加配送ﾊﾟﾀｰﾝ名称2]', ',NULL AS 追加配送ﾊﾟﾀｰﾝ名称2', $sql);
            $sql = str_replace(',WK_食材.[追加配送ﾊﾟﾀｰﾝ名称3]', ',NULL AS 追加配送ﾊﾟﾀｰﾝ名称3', $sql);
            $sql = str_replace(',WK_食材.[追加配送ﾊﾟﾀｰﾝ名称4]', ',NULL AS 追加配送ﾊﾟﾀｰﾝ名称4', $sql);
            $sql = str_replace(',WK_食材.[本部追加配送ﾊﾟﾀｰﾝ名称1]', ',NULL AS 本部追加配送ﾊﾟﾀｰﾝ名称1', $sql);
            $sql = str_replace(',WK_食材.[本部追加配送ﾊﾟﾀｰﾝ名称2]', ',NULL AS 本部追加配送ﾊﾟﾀｰﾝ名称2', $sql);
            $sql = str_replace(',WK_食材.[本部追加配送ﾊﾟﾀｰﾝ名称3]', ',NULL AS 本部追加配送ﾊﾟﾀｰﾝ名称3', $sql);
            $sql = str_replace(',WK_食材.[本部追加配送ﾊﾟﾀｰﾝ名称4]', ',NULL AS 本部追加配送ﾊﾟﾀｰﾝ名称4', $sql);
        }
        //・N単価利用フラグ = 1 かつ M_発注ｺﾝﾄﾛｰﾙにデータが存在する場合
        if ($settingList['N価使用'] === '1' && $settingList['発注ｺﾝﾄﾛｰﾙ有無'] === '1') {
            //N価・発注関連項目をそのままINSERT
        } else {
            $sql = str_replace(',WK_食材.[備考2]', ',NULL AS 備考2', $sql);
            $sql = str_replace(',WK_食材.[業者備考2]', ',NULL AS 業者備考2', $sql);
            $sql = str_replace(',WK_食材.[備考3]', ',NULL AS 備考3', $sql);
            $sql = str_replace(',WK_食材.[業者備考3]', ',NULL AS 業者備考3', $sql);
        }
        //・食の安心情報ｻｰﾋﾞｽを使用する場合
        if ($settingList['FDB加入区分'] === '1') {
            //商品情報管理区分をそのままINSERT
        } else {
            $sql = str_replace(',WK_食材.[商品情報管理区分]', ',NULL AS 商品情報管理区分', $sql);
        }

        //・SVRの場合
        if ($isSVR) {
            $sql = str_replace(',NULL AS 企業略称', ',[M_企業].[企業略称]', $sql);
        }


        //---------------------------
        // ここから WHERE 句の残りの条件
        //---------------------------

        //--------------------
        // 企業名
        //--------------------
        if ($criteria['kigyo']) {
            $sql .= ' AND WK_食材.[企業CD] = :kigyoCode';
            $param['kigyoCode'] = ['type' => 'int', 'value' => $criteria['kigyo']];
        }

        //--------------------
        // 仕入先名
        //--------------------
        if ($criteria['shiiresaki']) {
            $sql .= ' AND WK_食材.[業者CD] = :shiiresakiCode';
            $param['shiiresakiCode'] = ['type' => 'int', 'value' => $criteria['shiiresaki']];
        }

        //--------------------
        // 大分類名
        //--------------------
        if ($criteria['daibunrui']) {
            $sql .= ' AND WK_食材.[大分類CD] = :daibunruiCode';
            $param['daibunruiCode'] = ['type' => 'int', 'value' => $criteria['daibunrui']];
        }

        //--------------------
        // 中分類名
        //--------------------
        if ($criteria['chubunrui']) {
            $sql .= ' AND WK_食材.[中分類CD] = :chubunruiCode';
            $param['chubunruiCode'] = ['type' => 'int', 'value' => $criteria['chubunrui']];
        }

        //--------------------
        // 企業食材コード・・・サブクエリ内
        //--------------------

        //--------------------
        // 企業食材名称・・・サブクエリ内
        //--------------------

        //--------------------
        // 対象期間・・・サブクエリ内
        //--------------------

        //--------------------
        // 食材絞込条件1
        //--------------------
        switch ($criteria['hanseihinKubun']) {
            case HanseihinKubun::SHOKUZAI:
                //・食材
                $sql .= " AND WK_食材.半製品区分 = 0";
                if ($criteria['isKigyoMainShokuzai']) {
                    //・（仕入先と取引がある食材の表示）
                    $sql .= /** @lang text */
                        <<<PARTS
 AND EXISTS
     (SELECT * FROM [M_企業食材] WITH(NOLOCK)
       WHERE [M_企業食材].[企業CD] = [WK_食材].[企業CD]
         AND WK_食材.[食材ID] = (CASE WHEN [M_企業食材].[新仕入先開始日] < :today_01 THEN [M_企業食材].[新食材ID] ELSE [M_企業食材].[旧食材ID] END)
     )
PARTS;
                    $param['today_01'] = ['type' => 'str', 'value' => $today];
                }
                break;

            case HanseihinKubun::HANSEIHIN:
                //・半製品
                $sql .= " AND WK_食材.半製品区分 = 1";
                break;
        }

        //--------------------
        // 食材絞込条件2
        //--------------------
        $sqlPartsList = [];
        if ($criteria['isAvailableShokuzai']) {
            //・使用分　（使用可能な食材の表示）
            $sqlPartsList[] = <<<PARTS
 (    WK_食材.[使用区分] = 1 AND WK_食材.[取扱終了日] >= :today_02 AND WK_食材.[取扱開始日] <= :today_03
  AND WK_食材.[店舗別食材終了日] >= :today_04 AND WK_食材.[食材設定FLG] = 0 AND WK_食材.[仕入先選択FLG] <> 0
 )
PARTS;
            $param['today_02'] = ['type' => 'str', 'value' => $today];
            $param['today_03'] = ['type' => 'str', 'value' => $today];
            $param['today_04'] = ['type' => 'str', 'value' => $today];
        }
        if ($criteria['isUnavailableShokuzai']) {
            //・未使用分　（現在取扱できない食材の表示）
            $sqlPartsList[] = <<<PARTS
 (    (WK_食材.[使用区分] = 0 OR WK_食材.[取扱終了日] < :today_05 OR WK_食材.[取扱開始日] > :today_06)
  AND (WK_食材.[店舗別食材終了日] >= :today_07 AND WK_食材.[食材設定FLG] = 0 AND WK_食材.[仕入先選択FLG] <> 0)
 )
PARTS;
            $param['today_05'] = ['type' => 'str', 'value' => $today];
            $param['today_06'] = ['type' => 'str', 'value' => $today];
            $param['today_07'] = ['type' => 'str', 'value' => $today];
        }
        if ($criteria['isUnusedShokuzai']) {
            //・全店未使用分　（全店舗で未使用の食材の表示）
            $sqlPartsList[] = "(WK_食材.[半製品区分] = 0 AND (WK_食材.[店舗別食材終了日] < :today_08 OR WK_食材.[食材設定FLG] <> 0 OR WK_食材.[仕入先選択FLG] = 0))";
            $param['today_08'] = ['type' => 'str', 'value' => $today];
        }
        if ($sqlPartsList) {
            $sql .= ' AND (' . implode(' OR ', $sqlPartsList) . ')';
        }

        //--------------------
        // 食材絞込条件3
        //--------------------
        if ($criteria['isUnmatchedShokuzai']) {
            //・単価アンマッチ食材の表示（仕入先とのアンマッチ）
            $sql .= ' AND WK_食材.[単価ｱﾝﾏｯﾁ区分] = 1';
        }

        //--------------------
        // 食材絞込条件4
        //--------------------
        if ($criteria['isTankaZeroShokuzai']) {
            //・単価０円の食材の表示
            $sql .= " AND (WK_食材.[本部旧売価] = 0 OR (WK_食材.[本部新売価] = 0 AND WK_食材.[新単価開始日] <> '9999/99/99'))";
        }

        //--------------------
        // 添付ファイル
        //--------------------
        switch ($criteria['attachFile']) {
            case '1':
                //ファイル有りのみ
                $sql .= ' AND (WK_食材.[添付ﾌｧｲﾙID1] > 0 OR WK_食材.[添付ﾌｧｲﾙID2] > 0 OR WK_食材.[添付ﾌｧｲﾙID3] > 0)';
                break;
            case '2':
                //ファイル無しのみ
                $sql .= ' AND (ISNULL(WK_食材.[添付ﾌｧｲﾙID1], 0) = 0 AND ISNULL(WK_食材.[添付ﾌｧｲﾙID2], 0) = 0 AND ISNULL(WK_食材.[添付ﾌｧｲﾙID3], 0) = 0)';
                break;
            default:
                //全て
                break;
        }

        //--------------------
        // 食材承認ルート
        //--------------------
        if ($criteria['shoninRoute']) {
            $sql .= " AND WK_食材.[食材承認ルートCD] = :shoninRouteCode";
            $param['shoninRouteCode'] = ['type' => 'int', 'value' => $criteria['shoninRoute']];
        }

        //--------------------
        // 削除予定食材
        //--------------------
        switch ($criteria['deleteExpectedFood']) {
            case ExistsFilter::NOT_EXISTS:
                //削除予定食材を対象としない
                $sql .= " AND WK_食材.[削除予定日付] = '9999/99/99'";
                break;
            case ExistsFilter::EXISTS:
                //削除予定食材のみを対象とする
                $sql .= " AND WK_食材.[削除予定日付] <> '9999/99/99'";
                break;
            default:
                //全て
                break;
        }

        //プリペアドステートメント（※タイムアウトを120秒に指定）
        $stmt = $this->prepareForBatch($sql, 120);
        foreach ($param as $key => $value) {
            if ($value['type'] === 'int') {
                $stmt->bindIntValue($key, $value['value']);
            } else {
                $stmt->bindStrValue($key, $value['value']);
            }
        }
        return $stmt;
    }


    /**
     * WK_食材サブクエリの構築処理
     *
     * @param array  $formData    フォーム入力データ
     * @param string $kigyoCode   企業CD
     * @param string $today       システム日付
     * @param array  $settingList 表示制御用の設定リスト
     * @param array  $param       パラメータ情報
     * @param bool   $isSVR       True:SVR FALSE:SVR以外
     * @return array [$sql, $param]
     */
    private function getWorkShokuzaiSubQuery(array $formData, string $kigyoCode, string $today, array $settingList, array $param, bool $isSVR): array
    {
        $sql = '';
        if ($formData['hanseihinKubun'] <> HanseihinKubun::HANSEIHIN) {
            //食材絞込条件1が食材 or 全て
            list($sql, $param) = $this->getWorkShokuzaiSubQuery_Shokuzai($formData, $kigyoCode, $today, $settingList, $sql, $param, $isSVR);
        }

        if ($formData['hanseihinKubun'] <> HanseihinKubun::SHOKUZAI && $formData['shiiresaki'] === '0') {
            //食材絞込条件1が半製品 or 全て かつ、引継ぎの仕入先CDが 選択なし の場合
            if ($sql) {
                $sql .= <<<'PARTS'

 UNION ALL

PARTS;
            }

            list($sql, $param) = $this->getWorkShokuzaiSubQuery_Hanseihin($formData, $kigyoCode, $sql, $param, $isSVR);
        }

        return array($sql, $param);
    }

    /**
     * WK_食材サブクエリ（食材）の構築処理
     *
     * メモ：仕入先追加配送パターン名称・本部追加配送パターン名称のサブクエリはマニュアルを追う限りでは比較的あやしい実装。
     * だが、配送パターンCDを元に名称の取得を試みるとレスポンスの悪化が見られたのでこのままの実装とする。
     *
     * @param array  $formData    フォーム入力データ
     * @param string $kigyoCode   企業CD
     * @param string $today       システム日付
     * @param array  $settingList 表示制御用の設定リスト
     * @param string $sql         WK_食材サブクエリ
     * @param array  $param       パラメータ情報
     * @param bool   $isSVR       True:SVR FALSE:SVR以外
     * @return array [$sql, $param]
     */
    private function getWorkShokuzaiSubQuery_Shokuzai(array $formData, string $kigyoCode, string $today, array $settingList, string $sql, array $param, bool $isSVR): array
    {
        $sql .= /** @lang text */
            <<<SQLPARTS
SELECT
 TMP_食材.*
,CASE WHEN NOT EXISTS
(SELECT * FROM [M_企業食材] AS 旧食材 WITH(NOLOCK)
 WHERE 旧食材.[企業CD] = TMP_食材.[企業CD]
 AND 旧食材.[旧食材ID] = TMP_食材.[食材ID]
 AND 旧食材.[半製品区分] = 0
)
 AND NOT EXISTS
(SELECT * FROM [M_企業食材] AS 新食材 WITH(NOLOCK)
 WHERE 新食材.[企業CD] = TMP_食材.[企業CD]
 AND 新食材.[新食材ID] = TMP_食材.[食材ID]
 AND 新食材.[新食材ID] > 0
)
 AND NOT EXISTS
(SELECT * FROM [M_食材地区単価] AS 旧地区食材 WITH(NOLOCK)
 WHERE 旧地区食材.[企業CD] = TMP_食材.[企業CD]
 AND 旧地区食材.[旧食材ID] = TMP_食材.[食材ID]
)
 AND NOT EXISTS
(SELECT * FROM [M_食材地区単価] AS 新地区食材 WITH(NOLOCK)
 WHERE 新地区食材.[企業CD] = TMP_食材.[企業CD]
 AND 新地区食材.[新食材ID] = TMP_食材.[食材ID]
 AND 新地区食材.[新食材ID] > 0
)
 AND NOT EXISTS
(SELECT * FROM [M_食材店舗単価] AS 旧店舗食材 WITH(NOLOCK)
 WHERE 旧店舗食材.[企業CD] = TMP_食材.[企業CD]
 AND 旧店舗食材.[旧食材ID] = TMP_食材.[食材ID]
)
 AND NOT EXISTS
(SELECT * FROM [M_食材店舗単価] AS 新店舗食材 WITH(NOLOCK)
 WHERE 新店舗食材.[企業CD] = TMP_食材.[企業CD]
 AND 新店舗食材.[新食材ID] = TMP_食材.[食材ID]
 AND 新店舗食材.[新食材ID] > 0
)
 THEN 0
 ELSE 1
 END AS 使用区分
,ISNULL(店舗別終了日.店舗別食材終了日, '9999/99/99') AS 店舗別食材終了日
,ISNULL(店舗別終了日.食材設定FLG, 0) AS 食材設定FLG
,CASE WHEN EXISTS
(SELECT * FROM [M_店舗仕入先選択] WITH(NOLOCK)
 WHERE [M_店舗仕入先選択].[企業CD] = TMP_食材.[企業CD]
   AND [M_店舗仕入先選択].[仕入先CD] = TMP_食材.[業者CD]
   AND [M_店舗仕入先選択].[店舗CD] <> 0
   AND [M_店舗仕入先選択].[取引終了日] >= :today_S01
)
 THEN 1
 ELSE 0
 END AS 仕入先選択FLG
 FROM
(
SQLPARTS;
        //--------------------------------------------
        // ここから WK_食材サブクエリ内の[TMP_食材]サブクエリ
        //--------------------------------------------
        $sql .= /** @lang text */
            <<<SQLPARTS
SELECT
 ISNULL([M_企業食材].[企業CD], [M_業者企業食材].[企業CD]) AS 企業CD
,ISNULL([M_企業食材].[企業食材CD], [M_業者企業食材].[企業食材CD]) AS 企業食材CD
,ISNULL([M_企業食材].[企業食材名称], [M_業者企業食材].[企業食材名称]) AS 企業食材名称
,ISNULL([M_企業食材].[企業食材ｶﾅ名称], [M_業者企業食材].[企業食材ｶﾅ名称]) AS 企業食材ｶﾅ名称
,ISNULL([M_企業食材].[半製品区分], 0) AS 半製品区分
,[M_企業食材].[大分類CD]
,[M_企業食材].[中分類CD]
,ISNULL([M_企業食材].[配送区分], 0) AS 配送区分
,[M_企業食材].[配送部門CD]
,[M_企業食材].[調理単位CD]
,ISNULL([M_企業食材].[調理倍率], 1) AS 調理倍率
,ISNULL([M_企業食材].[廃棄率], 0) AS 廃棄率
,ISNULL([M_企業食材].[仕入区分], 0) AS 仕入区分
,ISNULL([M_企業食材].[経費区分], 0) AS 経費区分
,[M_企業食材].[棚番CD]
,[M_企業食材].[本部在庫単位]
,[M_企業食材].[本部発注単位]
,ISNULL([M_企業食材].[本部入数], 0) AS 本部入数
,ISNULL([M_企業食材].[新振替単価開始日], '9999/99/99') AS 新振替単価開始日
,ISNULL([M_企業食材].[振替単価], 0) AS 振替単価
,ISNULL([M_企業食材].[振替単価適用区分], 2) AS 振替単価適用区分
,ISNULL([M_企業食材].[新振替単価], 0) AS 新振替単価
,ISNULL([M_企業食材].[新振替単価適用区分], 2) AS 新振替単価適用区分
,ISNULL([M_企業食材].[半製品原価], 0) AS 半製品原価
,ISNULL([M_企業食材].[本部配送ﾊﾟﾀｰﾝCD], 0) AS 本部配送ﾊﾟﾀｰﾝCD
,CASE WHEN [M_企業食材].[本部配送ﾊﾟﾀｰﾝCD] = 0 THEN '基本配送' ELSE 本部配送パターン.[配送ﾊﾟﾀｰﾝ名称] END AS 本部配送ﾊﾟﾀｰﾝ名称
,ISNULL([M_企業食材].[商品区分], 1) AS 商品区分
,[M_企業食材].[自社管理項目]
,[M_企業食材].[ロス管理対象区分]
,ISNULL([M_企業食材].[新半製品開始日], '9999/99/99') AS 新半製品開始日
,[M_企業食材].[新半製品原価]
,[M_企業食材].[相場品初期単価]
,[M_企業食材].[調理単位2使用区分]
,[M_企業食材].[調理単位2CD]
,[M_企業食材].[調理倍率2]
,[M_企業食材].[廃棄率2]
,[M_企業食材].[調理単位3使用区分]
,[M_企業食材].[調理単位3CD]
,[M_企業食材].[調理倍率3]
,[M_企業食材].[廃棄率3]
,ISNULL([M_企業食材].[削除予定日付], '9999/99/99') AS 削除予定日付
,[M_業者企業食材].[食材ID]
,[M_業者企業食材].[業者CD]
,[M_業者企業食材].[業者食材CD]
,[M_業者企業食材].[業者食材名称]
,[M_業者企業食材].[業者食材ｶﾅ名称]
,[M_業者企業食材].[規格]
,[M_業者企業食材].[規格ｶﾅ名称]
,[M_業者企業食材].[取扱開始日]
,[M_業者企業食材].[取扱終了日]
,ISNULL([M_業者企業食材].[業者新単価開始日], '9999/99/99') AS 業者新単価開始日
,[M_業者企業食材].[業者本部旧売価]
,[M_業者企業食材].[業者本部新売価]
,[M_業者企業食材].[業者店舗旧売価]
,[M_業者企業食材].[業者店舗新売価]
,[M_業者企業食材].[業者店舗旧単価適用区分]
,[M_業者企業食材].[業者店舗新単価適用区分]
,ISNULL([M_業者企業食材].[新単価開始日], '9999/99/99') AS 新単価開始日
,[M_業者企業食材].[本部旧売価]
,[M_業者企業食材].[本部新売価]
,[M_業者企業食材].[店舗旧売価]
,[M_業者企業食材].[店舗新売価]
,[M_業者企業食材].[店舗旧単価適用区分]
,[M_業者企業食材].[店舗新単価適用区分]
,CASE WHEN
 ([M_業者企業食材].[業者新単価開始日] <> [M_業者企業食材].[新単価開始日]
 OR [M_業者企業食材].[業者本部旧売価] <> [M_業者企業食材].[本部旧売価]
 OR [M_業者企業食材].[業者本部新売価] <> [M_業者企業食材].[本部新売価]
 OR [M_業者企業食材].[業者店舗旧単価適用区分] <> [M_業者企業食材].[店舗旧単価適用区分]
 OR [M_業者企業食材].[業者店舗新単価適用区分] <> [M_業者企業食材].[店舗新単価適用区分]
 OR [M_業者企業食材].[業者店舗旧売価] <> [M_業者企業食材].[店舗旧売価]
 OR [M_業者企業食材].[業者店舗新売価] <> [M_業者企業食材].[店舗新売価]
 )
 THEN 1
 ELSE 0
 END AS 単価ｱﾝﾏｯﾁ区分
,[M_業者企業食材].[単価単位]
,[M_業者企業食材].[発注入数]
,[M_業者企業食材].[発注単位]
,[M_業者企業食材].[消費税区分]
,[M_業者企業食材].[発注区分]
,[M_業者企業食材].[物流区分]
,[M_業者企業食材].[業者単価単位]
,[M_業者企業食材].[業者発注入数]
,[M_業者企業食材].[業者発注単位]
,[M_業者企業食材].[業者消費税区分]
,[M_業者企業食材].[業者発注区分]
,[M_業者企業食材].[業者物流区分]
,[M_業者企業食材].[諸口区分]
,[M_業者企業食材].[業者相場品区分]
,[M_業者企業食材].[相場品区分]
,[M_業者企業食材].[配送ﾊﾟﾀｰﾝCD]
,CASE WHEN [M_業者企業食材].[配送ﾊﾟﾀｰﾝCD] = 0 THEN '基本配送' ELSE [M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝ名称] END AS 配送ﾊﾟﾀｰﾝ名称
,[M_業者企業食材].[登録日付]

SQLPARTS;
        if ($settingList['FDB加入区分'] === '1') {
            //食の安心情報の利用時
            $sql .= /** @lang text */
                <<<SQLPARTS
,[M_業者企業食材].[商品情報管理区分]
SQLPARTS;
        } else {
            $sql .= /** @lang text */
                <<<SQLPARTS
,NULL AS 商品情報管理区分
SQLPARTS;
        }
        $sql .= /** @lang text */
            <<<SQLPARTS
,[M_業者企業食材].[業者JANCD]
,[M_業者企業食材].[JANCD]
,[M_業者企業食材].[修正日付]
,[M_業者企業食材].[企業反映日付]
,[M_業者企業食材].[小数発注]
,[M_業者企業食材].[業者小数発注]
,[M_業者企業食材].[備考]
,[M_業者企業食材].[業者備考]
,[M_業者企業食材].[温度帯]
,[M_業者企業食材].[不定貫対象区分]
,[M_業者企業食材].[伝票明細入力対象区分]
,[M_業者企業食材].[消費税率区分]
,CASE WHEN [M_業者企業食材].[新消費税区分開始日] > '' THEN [M_業者企業食材].[新消費税区分開始日] ELSE '9999/99/99' END AS 新消費税区分開始日
,CASE WHEN [M_業者企業食材].[業者新消費税区分開始日] > '' THEN [M_業者企業食材].[業者新消費税区分開始日] ELSE '9999/99/99' END AS 業者新消費税区分開始日
,[M_業者企業食材].[新消費税区分]
,[M_業者企業食材].[業者新消費税区分]
,[M_業者企業食材].[食材承認ﾙｰﾄCD] AS 食材承認ルートCD
,[M_食材承認ルート].[食材承認ﾙｰﾄ名] AS 食材承認ルート名
,[M_業者企業食材].[添付ﾌｧｲﾙID1] AS 添付ﾌｧｲﾙID1
,[M_業者企業食材].[添付ﾌｧｲﾙID2] AS 添付ﾌｧｲﾙID2
,[M_業者企業食材].[添付ﾌｧｲﾙID3] AS 添付ﾌｧｲﾙID3
,仕入先追加配送パターン.追加配送ﾊﾟﾀｰﾝCD1
,仕入先追加配送パターン.追加配送ﾊﾟﾀｰﾝCD2
,仕入先追加配送パターン.追加配送ﾊﾟﾀｰﾝCD3
,仕入先追加配送パターン.追加配送ﾊﾟﾀｰﾝCD4
,仕入先追加配送パターン名称.追加配送ﾊﾟﾀｰﾝ名称1
,仕入先追加配送パターン名称.追加配送ﾊﾟﾀｰﾝ名称2
,仕入先追加配送パターン名称.追加配送ﾊﾟﾀｰﾝ名称3
,仕入先追加配送パターン名称.追加配送ﾊﾟﾀｰﾝ名称4
,本部追加配送パターン.本部追加配送ﾊﾟﾀｰﾝCD1
,本部追加配送パターン.本部追加配送ﾊﾟﾀｰﾝCD2
,本部追加配送パターン.本部追加配送ﾊﾟﾀｰﾝCD3
,本部追加配送パターン.本部追加配送ﾊﾟﾀｰﾝCD4
,本部追加配送パターン名称.本部追加配送ﾊﾟﾀｰﾝ名称1
,本部追加配送パターン名称.本部追加配送ﾊﾟﾀｰﾝ名称2
,本部追加配送パターン名称.本部追加配送ﾊﾟﾀｰﾝ名称3
,本部追加配送パターン名称.本部追加配送ﾊﾟﾀｰﾝ名称4
,CASE ISNULL([M_発注ｺﾝﾄﾛｰﾙ].[小分け入力利用区分], 0)
 WHEN 1 THEN ISNULL([M_企業食材].[小分け対象ﾌﾗｸﾞ], 0)
 WHEN 2 THEN 1
 ELSE 0
 END AS 小分け対象区分
,[M_業者企業食材_承認履歴].[ステータス] AS 承認ｽﾃｰﾀｽ

SQLPARTS;
        if ($settingList['N価使用'] === '1') {
            //Ｎ価の利用時
            $sql .= /** @lang text */
                <<<SQLPARTS
,業者企業食材_２価.[本部旧売価] AS 本部旧売価2
,業者企業食材_２価.[店舗旧売価] AS 店舗旧売価2
,業者企業食材_２価.[店舗旧単価適用区分] AS 店舗旧単価適用区分2
,業者企業食材_２価.[本部新売価] AS 本部新売価2
,業者企業食材_２価.[店舗新売価] AS 店舗新売価2
,業者企業食材_２価.[店舗新単価適用区分] AS 店舗新単価適用区分2
,業者企業食材_２価.[発注入数] AS 発注入数2
,業者企業食材_２価.[発注単位] AS 発注単位2
,業者企業食材_２価.[業者本部旧売価] AS 業者本部旧売価2
,業者企業食材_２価.[業者店舗旧売価] AS 業者店舗旧売価2
,業者企業食材_２価.[業者店舗旧単価適用区分] AS 業者店舗旧単価適用区分2
,業者企業食材_２価.[業者本部新売価] AS 業者本部新売価2
,業者企業食材_２価.[業者店舗新売価] AS 業者店舗新売価2
,業者企業食材_２価.[業者店舗新単価適用区分] AS 業者店舗新単価適用区分2
,業者企業食材_２価.[業者発注入数] AS 業者発注入数2
,業者企業食材_２価.[業者発注単位] AS 業者発注単位2
,業者企業食材_２価.[備考] AS 備考2
,業者企業食材_２価.[業者備考] AS 業者備考2
,業者企業食材_３価.[本部旧売価] AS 本部旧売価3
,業者企業食材_３価.[店舗旧売価] AS 店舗旧売価3
,業者企業食材_３価.[店舗旧単価適用区分] AS 店舗旧単価適用区分3
,業者企業食材_３価.[本部新売価] AS 本部新売価3
,業者企業食材_３価.[店舗新売価] AS 店舗新売価3
,業者企業食材_３価.[店舗新単価適用区分] AS 店舗新単価適用区分3
,業者企業食材_３価.[発注入数] AS 発注入数3
,業者企業食材_３価.[発注単位] AS 発注単位3
,業者企業食材_３価.[業者本部旧売価] AS 業者本部旧売価3
,業者企業食材_３価.[業者店舗旧売価] AS 業者店舗旧売価3
,業者企業食材_３価.[業者店舗旧単価適用区分] AS 業者店舗旧単価適用区分3
,業者企業食材_３価.[業者本部新売価] AS 業者本部新売価3
,業者企業食材_３価.[業者店舗新売価] AS 業者店舗新売価3
,業者企業食材_３価.[業者店舗新単価適用区分] AS 業者店舗新単価適用区分3
,業者企業食材_３価.[業者発注入数] AS 業者発注入数3
,業者企業食材_３価.[業者発注単位] AS 業者発注単位3
,業者企業食材_３価.[備考] AS 備考3
,業者企業食材_３価.[業者備考] AS 業者備考3

SQLPARTS;
        } else {
            $sql .= /** @lang text */
                <<<SQLPARTS
,NULL AS 本部旧売価2
,NULL AS 店舗旧売価2
,NULL AS 店舗旧単価適用区分2
,NULL AS 本部新売価2
,NULL AS 店舗新売価2
,NULL AS 店舗新単価適用区分2
,NULL AS 発注入数2
,NULL AS 発注単位2
,NULL AS 業者本部旧売価2
,NULL AS 業者店舗旧売価2
,NULL AS 業者店舗旧単価適用区分2
,NULL AS 業者本部新売価2
,NULL AS 業者店舗新売価2
,NULL AS 業者店舗新単価適用区分2
,NULL AS 業者発注入数2
,NULL AS 業者発注単位2
,NULL AS 備考2
,NULL AS 業者備考2
,NULL AS 本部旧売価3
,NULL AS 店舗旧売価3
,NULL AS 店舗旧単価適用区分3
,NULL AS 本部新売価3
,NULL AS 店舗新売価3
,NULL AS 店舗新単価適用区分3
,NULL AS 発注入数3
,NULL AS 発注単位3
,NULL AS 業者本部旧売価3
,NULL AS 業者店舗旧売価3
,NULL AS 業者店舗旧単価適用区分3
,NULL AS 業者本部新売価3
,NULL AS 業者店舗新売価3
,NULL AS 業者店舗新単価適用区分3
,NULL AS 業者発注入数3
,NULL AS 業者発注単位3
,NULL AS 備考3
,NULL AS 業者備考3

SQLPARTS;
        }
        $sql .= /** @lang text */
            <<<SQLPARTS
 FROM [M_業者企業食材] WITH(NOLOCK)
 LEFT JOIN [M_企業食材] WITH(NOLOCK)
   ON [M_企業食材].[企業CD] = [M_業者企業食材].[企業CD]
  AND [M_企業食材].[企業食材CD] = [M_業者企業食材].[企業食材CD]
 LEFT JOIN [M_仕入先配送ﾊﾟﾀｰﾝ] WITH(NOLOCK)
  ON [M_仕入先配送ﾊﾟﾀｰﾝ].[企業CD] = [M_業者企業食材].[企業CD]
 AND [M_仕入先配送ﾊﾟﾀｰﾝ].[仕入先CD] = [M_業者企業食材].[業者CD]
 AND [M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD] = [M_業者企業食材].[配送ﾊﾟﾀｰﾝCD]
 LEFT JOIN [M_配送ﾊﾟﾀｰﾝ]
  AS 本部配送パターン WITH(NOLOCK)
  ON 本部配送パターン.[企業CD] = [M_企業食材].[企業CD]
 AND 本部配送パターン.[配送ﾊﾟﾀｰﾝCD] = [M_企業食材].[本部配送ﾊﾟﾀｰﾝCD]

 LEFT JOIN
(SELECT
 縦横変換.[食材ID]
,縦横変換.[1] AS 追加配送ﾊﾟﾀｰﾝCD1
,縦横変換.[2] AS 追加配送ﾊﾟﾀｰﾝCD2
,縦横変換.[3] AS 追加配送ﾊﾟﾀｰﾝCD3
,縦横変換.[4] AS 追加配送ﾊﾟﾀｰﾝCD4
 FROM
(SELECT
 ROW_NUMBER() OVER (PARTITION BY 追加配送.[食材ID] ORDER BY 追加配送.[配送ﾊﾟﾀｰﾝCD]) AS 順位
,追加配送.[食材ID]
,追加配送.[配送ﾊﾟﾀｰﾝCD]
 FROM [M_仕入先追加配送ﾊﾟﾀｰﾝ] AS 追加配送 WITH(NOLOCK)
) AS 元データ
 PIVOT (MIN(元データ.[配送ﾊﾟﾀｰﾝCD]) FOR 元データ.順位 IN ([1], [2], [3], [4])) AS 縦横変換
) AS 仕入先追加配送パターン
  ON 仕入先追加配送パターン.[食材ID] = [M_業者企業食材].[食材ID]

 LEFT JOIN
(SELECT
 縦横変換.[食材ID]
,縦横変換.[1] AS 追加配送ﾊﾟﾀｰﾝ名称1
,縦横変換.[2] AS 追加配送ﾊﾟﾀｰﾝ名称2
,縦横変換.[3] AS 追加配送ﾊﾟﾀｰﾝ名称3
,縦横変換.[4] AS 追加配送ﾊﾟﾀｰﾝ名称4
 FROM
(SELECT
 ROW_NUMBER() OVER (PARTITION BY 追加配送.[食材ID] ORDER BY 追加配送.[配送ﾊﾟﾀｰﾝCD]) AS 順位
,追加配送.[食材ID]
,[M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝ名称]
 FROM [M_仕入先追加配送ﾊﾟﾀｰﾝ] AS 追加配送 WITH(NOLOCK)
 LEFT JOIN [M_仕入先配送ﾊﾟﾀｰﾝ] WITH(NOLOCK)
  ON [M_仕入先配送ﾊﾟﾀｰﾝ].[企業CD] = 追加配送.[企業CD]
 AND [M_仕入先配送ﾊﾟﾀｰﾝ].[仕入先CD] = 追加配送.[仕入先CD]
 AND [M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD] = 追加配送.[配送ﾊﾟﾀｰﾝCD]
) AS 元データ
 PIVOT (MIN(元データ.[配送ﾊﾟﾀｰﾝ名称]) FOR 元データ.順位 IN ([1], [2], [3], [4])) AS 縦横変換
) AS 仕入先追加配送パターン名称
  ON 仕入先追加配送パターン名称.[食材ID] = [M_業者企業食材].[食材ID]

 LEFT JOIN
(SELECT
 縦横変換.[企業CD]
,縦横変換.[企業食材CD]
,縦横変換.[1] AS 本部追加配送ﾊﾟﾀｰﾝCD1
,縦横変換.[2] AS 本部追加配送ﾊﾟﾀｰﾝCD2
,縦横変換.[3] AS 本部追加配送ﾊﾟﾀｰﾝCD3
,縦横変換.[4] AS 本部追加配送ﾊﾟﾀｰﾝCD4
 FROM
(SELECT
 ROW_NUMBER() OVER (PARTITION BY 追加配送.[企業CD],[企業食材CD] ORDER BY 追加配送.[配送ﾊﾟﾀｰﾝCD]) AS 順位
,追加配送.[企業CD]
,追加配送.[企業食材CD]
,追加配送.[配送ﾊﾟﾀｰﾝCD]
 FROM [M_配送部門追加配送ﾊﾟﾀｰﾝ] AS 追加配送 WITH(NOLOCK)
) AS 元データ
 PIVOT (MIN(元データ.[配送ﾊﾟﾀｰﾝCD]) FOR 元データ.順位 IN ([1], [2], [3], [4])) AS 縦横変換
) AS 本部追加配送パターン
  ON 本部追加配送パターン.[企業CD] = [M_企業食材].[企業CD]
 AND 本部追加配送パターン.[企業食材CD] = [M_企業食材].[企業食材CD]

 LEFT JOIN
(SELECT
 縦横変換.[企業CD]
,縦横変換.[企業食材CD]
,縦横変換.[1] AS 本部追加配送ﾊﾟﾀｰﾝ名称1
,縦横変換.[2] AS 本部追加配送ﾊﾟﾀｰﾝ名称2
,縦横変換.[3] AS 本部追加配送ﾊﾟﾀｰﾝ名称3
,縦横変換.[4] AS 本部追加配送ﾊﾟﾀｰﾝ名称4
 FROM
(SELECT
 ROW_NUMBER() OVER (PARTITION BY 追加配送.[企業CD] ORDER BY 追加配送.[配送ﾊﾟﾀｰﾝCD]) AS 順位
,追加配送.[企業CD]
,追加配送.[企業食材CD]
,[M_配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝ名称]
 FROM [M_配送部門追加配送ﾊﾟﾀｰﾝ] AS 追加配送 WITH(NOLOCK)
 LEFT JOIN [M_配送ﾊﾟﾀｰﾝ] WITH(NOLOCK)
  ON [M_配送ﾊﾟﾀｰﾝ].[企業CD] = 追加配送.[企業CD]
 AND [M_配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD] = 追加配送.[配送ﾊﾟﾀｰﾝCD]
) AS 元データ
 PIVOT (MIN(元データ.[配送ﾊﾟﾀｰﾝ名称]) FOR 元データ.順位 IN ([1], [2], [3], [4])) AS 縦横変換
) AS 本部追加配送パターン名称
  ON 本部追加配送パターン名称.[企業CD] = [M_企業食材].[企業CD]
 AND 本部追加配送パターン名称.[企業食材CD] = [M_企業食材].[企業食材CD]


SQLPARTS;
        if ($settingList['N価使用'] === '1') {
            //Ｎ価の利用時
            $sql .= /** @lang text */
                <<<SQLPARTS
 LEFT JOIN [M_業者企業食材_単価]
  AS 業者企業食材_２価 WITH(NOLOCK)
  ON 業者企業食材_２価.[食材ID] = [M_業者企業食材].[食材ID]
 AND 業者企業食材_２価.[食材ID枝番] = 2
 LEFT JOIN [M_業者企業食材_単価]
  AS 業者企業食材_３価 WITH(NOLOCK)
  ON 業者企業食材_３価.[食材ID] = [M_業者企業食材].[食材ID]
 AND 業者企業食材_３価.[食材ID枝番] = 3

SQLPARTS;
        }
        $sql .= /** @lang text */
            <<<SQLPARTS
 LEFT JOIN [M_業者企業食材_承認履歴]
   ON [M_業者企業食材_承認履歴].[食材ID] = [M_業者企業食材].[食材ID]
  AND NOT EXISTS
      (SELECT * FROM [M_業者企業食材_承認履歴] AS TMP
        WHERE TMP.[食材ID] = [M_業者企業食材_承認履歴].[食材ID]
          AND TMP.[ID] > [M_業者企業食材_承認履歴].[ID]
      )
 LEFT JOIN [M_食材承認ルート] WITH(NOLOCK)
  ON [M_食材承認ルート].[企業CD] = [M_業者企業食材].[企業CD]
 AND [M_食材承認ルート].[食材承認ﾙｰﾄCD] = [M_業者企業食材].[食材承認ﾙｰﾄCD]
 LEFT JOIN [M_発注ｺﾝﾄﾛｰﾙ] WITH(NOLOCK)
   ON [M_発注ｺﾝﾄﾛｰﾙ].[企業CD] = [M_業者企業食材].[企業CD]

SQLPARTS;
        $aspitSession = $this->getAspitSession();

        $sql .= <<<PARTS
WHERE ISNULL([M_企業食材].[半製品区分], 0) = 0
PARTS;

        if ($isSVR && $kigyoCode === '0') {
            $sql .= <<<PARTS
AND EXISTS (
    SELECT 1
    FROM [M_SVR担当店舗] WITH(NOLOCK)
    WHERE [M_SVR担当店舗].[ﾛｸﾞｲﾝ企業CD] = :kigyoCode_S01
      AND [M_SVR担当店舗].[ﾛｸﾞｲﾝﾕｰｻﾞID] = :userId_S01
      AND [M_SVR担当店舗].[企業CD] = [M_業者企業食材].[企業CD]
)
PARTS;
            $param['kigyoCode_S01'] = ['type' => 'int', 'value' => $aspitSession->workComCode()];
            $param['userId_S01'] = ['type' => 'str', 'value' => $aspitSession->logonUserId()];
        } else {
            $sql .= <<<PARTS
AND [M_業者企業食材].[企業CD] = :kigyoCode_S01
PARTS;
            $param['kigyoCode_S01'] = ['type' => 'int', 'value' => $kigyoCode];
        }

        //--------------------
        // 仕入先名
        //--------------------
        if ($formData['shiiresaki']) {
            $sql .= ' AND [M_業者企業食材].[業者CD] = :shiiresakiCode_S01';
            $param['shiiresakiCode_S01'] = ['type' => 'int', 'value' => $formData['shiiresaki']];
        }

        //--------------------
        // 企業食材コード
        //--------------------
        switch ($formData['shokuzaiCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($formData['shokuzaiCodeFrom'])) {
                    $sql .= ' AND [M_業者企業食材].[企業食材CD] = :shokuzaiCode_S01';
                    $param['shokuzaiCode_S01'] = ['type' => 'str', 'value' => $formData['shokuzaiCodeFrom']];
                }
                break;
            case CodeMethod::MULTIPLE:
                if ($this->notEmpty($formData['shokuzaiCodeList'])) {
                    $shokuzaiCodeList = explode("\n", str_replace("\r\n", "\n", $formData['shokuzaiCodeList']));
                    if ($shokuzaiCodeList) {
                        $tmpList = [];
                        foreach ($shokuzaiCodeList as $i => $value) {
                            $suffix = str_pad((string)$i, 3, '0', STR_PAD_LEFT);
                            $tmpList[] = ':shokuzaiCode_S01_' . $suffix;
                            $param['shokuzaiCode_S01_' . $suffix] = ['type' => 'str', 'value' => $value];
                        }
                        if ($tmpList) {
                            $sql .= ' AND [M_業者企業食材].[企業食材CD] IN (' . implode(', ', $tmpList) . ')';
                        }
                    }
                }
                break;
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($formData['shokuzaiCodeFrom'])) {
                    $shokuzaiCodeLike = $this->formatToForwardMatch($formData['shokuzaiCodeFrom']);
                    $sql .= " AND [M_業者企業食材].[企業食材CD] like :shokuzaiCodeLike_S01";
                    $param['shokuzaiCodeLike_S01'] = ['type' => 'str', 'value' => $shokuzaiCodeLike];
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($formData['shokuzaiCodeFrom'])) {
                    $sql .= " AND [M_業者企業食材].[企業食材CD] >= :shokuzaiCodeFrom_S01";
                    $param['shokuzaiCodeFrom_S01'] = ['type' => 'str', 'value' => $formData['shokuzaiCodeFrom']];
                }
                if ($this->notEmpty($formData['shokuzaiCodeTo'])) {
                    $sql .= " AND [M_業者企業食材].[企業食材CD] <= :shokuzaiCodeTo_S01";
                    $param['shokuzaiCodeTo_S01'] = ['type' => 'str', 'value' => $formData['shokuzaiCodeTo']];
                }
                break;
        }

        //--------------------
        // 企業食材名称
        //--------------------
        if ($this->notEmpty($formData['shokuzaiName'])) {
            //改行・全角空白を半角空白に変換後、半角空白で分割
            $shokuzaiNameList = explode(" ", str_replace("　", " ", str_replace("\n", " ", str_replace("\r\n", "\n", $formData['shokuzaiName']))));
            $tmpList = [];
            foreach ($shokuzaiNameList as $i => $value) {
                if ($this->notEmpty($value)) {
                    $suffix = str_pad((string)$i, 3, '0', STR_PAD_LEFT);
                    $tmpList[] = "(ISNULL([M_企業食材].[企業食材名称], [M_業者企業食材].[企業食材名称]) like :shokuzaiName_S01_{$suffix}
                                OR ISNULL([M_企業食材].[企業食材ｶﾅ名称], [M_業者企業食材].[企業食材ｶﾅ名称]) like :shokuzaiKana_S01_{$suffix})";
                    $shokuzaiNameLike = $this->formatToFuzzySearch($value);
                    $param['shokuzaiName_S01_' . $suffix] = ['type' => 'str', 'value' => $shokuzaiNameLike];
                    $param['shokuzaiKana_S01_' . $suffix] = ['type' => 'str', 'value' => $shokuzaiNameLike];
                }
            }
            if ($tmpList) {
                if ($formData['shokuzaiNameCondition'] === '2') {
                    // いずれかを含む
                    $sql .= ' AND (' . implode(' OR ', $tmpList) . ')';
                } else {
                    // 全て含む
                    $sql .= ' AND (' . implode(' AND ', $tmpList) . ')';
                }
            }
        }

        //--------------------------------------------
        // ここまで WK_食材サブクエリ内の[TMP_食材]サブクエリ
        //--------------------------------------------
        $sql .= /** @lang text */
            <<<SQLPARTS
) AS TMP_食材
 LEFT JOIN
(SELECT
 [M_業者企業食材].[企業CD]
,[M_業者企業食材].[企業食材CD]
,[M_業者企業食材].[業者CD]
,MAX(CASE WHEN ISNULL([M_店舗別食材終了日設定].[取扱終了日_発注仕入], '9999/99/99') < ISNULL([M_業態別食材終了日設定].[取扱終了日_発注仕入], '9999/99/99')
     THEN ISNULL([M_店舗別食材終了日設定].[取扱終了日_発注仕入], '9999/99/99')
     ELSE ISNULL([M_業態別食材終了日設定].[取扱終了日_発注仕入], '9999/99/99')
     END) AS 店舗別食材終了日
,MIN(CASE WHEN ISNULL(使用食材選択_業態.[KeyCD], 0) = 0 AND ISNULL(使用食材選択_店舗.[KeyCD], 0) = 0 THEN 0 ELSE 1 END) AS 食材設定FLG
 FROM [M_業者企業食材] WITH(NOLOCK)
 LEFT JOIN [M_企業修正] WITH(NOLOCK)
   ON [M_企業修正].[企業CD] = [M_業者企業食材].[企業CD]
 LEFT JOIN [M_店舗] WITH(NOLOCK)
   ON [M_店舗].[企業CD] = [M_業者企業食材].[企業CD]
 LEFT JOIN [M_店舗詳細] WITH(NOLOCK)
   ON [M_店舗詳細].[企業CD] = [M_店舗].[企業CD]
  AND [M_店舗詳細].[店舗CD] = [M_店舗].[店舗CD]
 LEFT JOIN [M_店舗別食材終了日設定] WITH(NOLOCK)
   ON [M_店舗別食材終了日設定].[企業CD] = [M_店舗].[企業CD]
  AND [M_店舗別食材終了日設定].[店舗CD] = [M_店舗].[店舗CD]
  AND [M_店舗別食材終了日設定].[企業食材CD] = [M_業者企業食材].[企業食材CD]
 LEFT JOIN [M_業態別食材終了日設定] WITH(NOLOCK)
   ON [M_業態別食材終了日設定].[企業CD] = [M_店舗].[企業CD]
  AND [M_業態別食材終了日設定].[業態CD] = [M_店舗].[業態CD]
  AND [M_業態別食材終了日設定].[企業食材CD] = [M_業者企業食材].[企業食材CD]
 LEFT JOIN [M_使用食材選択]
   AS 使用食材選択_業態 WITH(NOLOCK, INDEX(IDX_M_使用食材選択1))
   ON 使用食材選択_業態.[企業CD] = [M_店舗].[企業CD]
  AND 使用食材選択_業態.[KeyCD] = [M_店舗].[業態CD]
  AND 使用食材選択_業態.[区分] = 0
  AND 使用食材選択_業態.[企業食材CD] = [M_業者企業食材].[企業食材CD]
 LEFT JOIN [M_使用食材選択]
   AS 使用食材選択_店舗 WITH(NOLOCK, INDEX(IDX_M_使用食材選択1))
   ON 使用食材選択_店舗.[企業CD] = [M_店舗].[企業CD]
  AND 使用食材選択_店舗.[KeyCD] = [M_店舗].[店舗CD]
  AND 使用食材選択_店舗.[区分] = 1
  AND 使用食材選択_店舗.[企業食材CD] = [M_業者企業食材].[企業食材CD]
 WHERE [M_業者企業食材].[企業CD] = :kigyoCode_S02
   AND CASE WHEN [M_店舗詳細].[ASPITﾃﾞｰﾀ終了日付] <> '9999/99/99'
       THEN CONVERT(varchar, DATEADD(MONTH,[M_企業修正].[終了店舗表示期間], [M_店舗詳細].[ASPITﾃﾞｰﾀ終了日付]), 111)
       ELSE '9999/99/99'
       END >= :today_S02
   AND EXISTS
       (SELECT * FROM [M_店舗仕入先選択] WITH(NOLOCK)
         WHERE [M_店舗仕入先選択].[企業CD] = [M_店舗].[企業CD]
           AND [M_店舗仕入先選択].[店舗CD] = [M_店舗].[店舗CD]
           AND [M_店舗仕入先選択].[仕入先CD] = [M_業者企業食材].[業者CD]
       )
 GROUP BY
 [M_業者企業食材].[企業CD]
,[M_業者企業食材].[企業食材CD]
,[M_業者企業食材].[業者CD]
) AS 店舗別終了日
  ON 店舗別終了日.[企業CD] = TMP_食材.[企業CD]
 AND 店舗別終了日.[企業食材CD] = TMP_食材.[企業食材CD]
 AND 店舗別終了日.[業者CD] = TMP_食材.[業者CD]

SQLPARTS;

        //--------------------
        // 対象期間
        //--------------------
        if ($formData['dateBaseDateFrom']) {
            if ($formData['dateBaseDateTo']) {
                $sql .= ' WHERE (ISNULL(TMP_食材.[修正日付], TMP_食材.[登録日付]) BETWEEN :dateBaseDateFrom_S01 AND :dateBaseDateTo_S01
                             OR TMP_食材.[企業反映日付] BETWEEN :dateBaseDateFrom_S02 AND :dateBaseDateTo_S02)';
                $param['dateBaseDateFrom_S01'] = ['type' => 'str', 'value' => $formData['dateBaseDateFrom'] . ' 00:00:00'];
                $param['dateBaseDateFrom_S02'] = ['type' => 'str', 'value' => $formData['dateBaseDateFrom'] . ' 00:00:00'];
                $param['dateBaseDateTo_S01'] = ['type' => 'str', 'value' => $formData['dateBaseDateTo'] . ' 99:99:99'];
                $param['dateBaseDateTo_S02'] = ['type' => 'str', 'value' => $formData['dateBaseDateTo'] . ' 99:99:99'];
            } else {
                $sql .= ' WHERE (ISNULL(TMP_食材.[修正日付], TMP_食材.[登録日付]) >= :dateBaseDateFrom_S01
                             OR TMP_食材.[企業反映日付] >= :dateBaseDateFrom_S02)';
                $param['dateBaseDateFrom_S01'] = ['type' => 'str', 'value' => $formData['dateBaseDateFrom'] . ' 00:00:00'];
                $param['dateBaseDateFrom_S02'] = ['type' => 'str', 'value' => $formData['dateBaseDateFrom'] . ' 00:00:00'];
            }
        } else {
            if ($formData['dateBaseDateTo']) {
                $sql .= ' WHERE (ISNULL(TMP_食材.[修正日付], TMP_食材.[登録日付]) <= :dateBaseDateTo_S01
                             OR TMP_食材.[企業反映日付] <= :dateBaseDateTo_S02)';
                $param['dateBaseDateTo_S01'] = ['type' => 'str', 'value' => $formData['dateBaseDateTo'] . ' 99:99:99'];
                $param['dateBaseDateTo_S02'] = ['type' => 'str', 'value' => $formData['dateBaseDateTo'] . ' 99:99:99'];
            }
        }

        $param['today_S01'] = ['type' => 'str', 'value' => $today];
        $param['today_S02'] = ['type' => 'str', 'value' => $today];
        $param['kigyoCode_S02'] = ['type' => 'int', 'value' => $kigyoCode];
        return array($sql, $param);
    }

    /**
     * WK_食材サブクエリ（半製品）の構築処理
     *
     * メモ：本部追加配送パターン名称のサブクエリはマニュアルを追う限りでは比較的あやしい実装。
     * だが、配送パターンCDを元に名称の取得を試みるとレスポンスの悪化が見られたのでこのままの実装とする。
     *
     * @param array  $formData  フォーム入力データ
     * @param string $kigyoCode 企業CD
     * @param string $sql       WK_食材サブクエリ
     * @param array  $param     パラメータ情報
     * @param bool   $isSVR     True:SVR FALSE:SVR以外
     * @return array [$sql, $param]
     */
    private function getWorkShokuzaiSubQuery_Hanseihin(array $formData, string $kigyoCode, string $sql, array $param, bool $isSVR): array
    {
        $sql .= <<<SQL
SELECT
 [M_企業食材].[企業CD]
,[M_企業食材].[企業食材CD]
,[M_企業食材].[企業食材名称]
,[M_企業食材].[企業食材ｶﾅ名称]
,[M_企業食材].[半製品区分]
,[M_企業食材].[大分類CD]
,[M_企業食材].[中分類CD]
,[M_企業食材].[配送区分]
,[M_企業食材].[配送部門CD]
,[M_企業食材].[調理単位CD]
,[M_企業食材].[調理倍率]
,[M_企業食材].[廃棄率]
,[M_企業食材].[仕入区分]
,[M_企業食材].[経費区分]
,[M_企業食材].[棚番CD]
,[M_企業食材].[本部在庫単位]
,[M_企業食材].[本部発注単位]
,[M_企業食材].[本部入数]
,ISNULL([M_企業食材].[新振替単価開始日], '9999/99/99') AS 新振替単価開始日
,[M_企業食材].[振替単価]
,[M_企業食材].[振替単価適用区分]
,[M_企業食材].[新振替単価]
,[M_企業食材].[新振替単価適用区分]
,[M_企業食材].[半製品原価]
,[M_企業食材].[本部配送ﾊﾟﾀｰﾝCD]
,CASE WHEN [M_企業食材].[本部配送ﾊﾟﾀｰﾝCD] = 0 THEN '基本配送' ELSE 本部配送パターン.[配送ﾊﾟﾀｰﾝ名称] END AS 本部配送ﾊﾟﾀｰﾝ名称
,ISNULL([M_企業食材].[商品区分], 1) AS 商品区分
,[M_企業食材].[自社管理項目]
,[M_企業食材].[ロス管理対象区分]
,ISNULL([M_企業食材].[新半製品開始日], '9999/99/99') AS 新半製品開始日
,[M_企業食材].[新半製品原価]
,[M_企業食材].[相場品初期単価]
,[M_企業食材].[調理単位2使用区分]
,[M_企業食材].[調理単位2CD]
,[M_企業食材].[調理倍率2]
,[M_企業食材].[廃棄率2]
,[M_企業食材].[調理単位3使用区分]
,[M_企業食材].[調理単位3CD]
,[M_企業食材].[調理倍率3]
,[M_企業食材].[廃棄率3]
,ISNULL([M_企業食材].[削除予定日付], '9999/99/99') AS 削除予定日付
,NULL AS 食材ID
,NULL AS 業者CD
,NULL AS 業者食材CD
,NULL AS 業者食材名称
,NULL AS 業者食材ｶﾅ名称
,NULL AS 規格
,NULL AS 規格ｶﾅ名称
,[M_企業食材].[半製品取扱開始日] AS 取扱開始日
,[M_企業食材].[半製品取扱終了日] AS 取扱終了日
,'9999/99/99' AS 業者新単価開始日
,NULL AS 業者本部旧売価
,NULL AS 業者本部新売価
,NULL AS 業者店舗旧売価
,NULL AS 業者店舗新売価
,NULL AS 業者店舗旧単価適用区分
,NULL AS 業者店舗新単価適用区分
,'9999/99/99' AS 新単価開始日
,NULL AS 本部旧売価
,NULL AS 本部新売価
,NULL AS 店舗旧売価
,NULL AS 店舗新売価
,NULL AS 店舗旧単価適用区分
,NULL AS 店舗新単価適用区分
,0 AS 単価ｱﾝﾏｯﾁ区分
,NULL AS 単価単位
,NULL AS 発注入数
,NULL AS 発注単位
,NULL AS 消費税区分
,NULL AS 発注区分
,NULL AS 物流区分
,NULL AS 業者単価単位
,NULL AS 業者発注入数
,NULL AS 業者発注単位
,NULL AS 業者消費税区分
,NULL AS 業者発注区分
,NULL AS 業者物流区分
,NULL AS 諸口区分
,NULL AS 業者相場品区分
,NULL AS 相場品区分
,NULL AS 配送ﾊﾟﾀｰﾝCD
,NULL AS 配送ﾊﾟﾀｰﾝ名称
,NULL AS 登録日付
,NULL AS 商品情報管理区分
,'' AS 業者JANCD
,'' AS JANCD
,NULL AS 修正日付
,NULL AS 企業反映日付
,NULL AS 小数発注
,NULL AS 業者小数発注
,NULL AS 備考
,NULL AS 業者備考
,NULL AS 温度帯
,NULL AS 不定貫対象区分
,NULL AS 伝票明細入力対象区分
,NULL AS 消費税率区分
,NULL AS 新消費税区分開始日
,NULL AS 業者新消費税区分開始日
,NULL AS 新消費税区分
,NULL AS 業者新消費税区分
,NULL AS 食材承認ルートCD
,NULL AS 食材承認ルート名
,[M_企業食材].[半製品添付ﾌｧｲﾙID1] AS 添付ﾌｧｲﾙID1
,[M_企業食材].[半製品添付ﾌｧｲﾙID2] AS 添付ﾌｧｲﾙID2
,[M_企業食材].[半製品添付ﾌｧｲﾙID3] AS 添付ﾌｧｲﾙID3
,NULL AS 追加配送ﾊﾟﾀｰﾝCD1
,NULL AS 追加配送ﾊﾟﾀｰﾝCD2
,NULL AS 追加配送ﾊﾟﾀｰﾝCD3
,NULL AS 追加配送ﾊﾟﾀｰﾝCD4
,NULL AS 追加配送ﾊﾟﾀｰﾝ名称1
,NULL AS 追加配送ﾊﾟﾀｰﾝ名称2
,NULL AS 追加配送ﾊﾟﾀｰﾝ名称3
,NULL AS 追加配送ﾊﾟﾀｰﾝ名称4
,本部追加配送パターン.本部追加配送ﾊﾟﾀｰﾝCD1
,本部追加配送パターン.本部追加配送ﾊﾟﾀｰﾝCD2
,本部追加配送パターン.本部追加配送ﾊﾟﾀｰﾝCD3
,本部追加配送パターン.本部追加配送ﾊﾟﾀｰﾝCD4
,本部追加配送パターン名称.本部追加配送ﾊﾟﾀｰﾝ名称1
,本部追加配送パターン名称.本部追加配送ﾊﾟﾀｰﾝ名称2
,本部追加配送パターン名称.本部追加配送ﾊﾟﾀｰﾝ名称3
,本部追加配送パターン名称.本部追加配送ﾊﾟﾀｰﾝ名称4
,0 AS 小分け対象区分
,NULL AS 承認ｽﾃｰﾀｽ
,NULL AS 本部旧売価2
,NULL AS 店舗旧売価2
,NULL AS 店舗旧単価適用区分2
,NULL AS 本部新売価2
,NULL AS 店舗新売価2
,NULL AS 店舗新単価適用区分2
,NULL AS 発注入数2
,NULL AS 発注単位2
,NULL AS 業者本部旧売価2
,NULL AS 業者店舗旧売価2
,NULL AS 業者店舗旧単価適用区分2
,NULL AS 業者本部新売価2
,NULL AS 業者店舗新売価2
,NULL AS 業者店舗新単価適用区分2
,NULL AS 業者発注入数2
,NULL AS 業者発注単位2
,NULL AS 備考2
,NULL AS 業者備考2
,NULL AS 本部旧売価3
,NULL AS 店舗旧売価3
,NULL AS 店舗旧単価適用区分3
,NULL AS 本部新売価3
,NULL AS 店舗新売価3
,NULL AS 店舗新単価適用区分3
,NULL AS 発注入数3
,NULL AS 発注単位3
,NULL AS 業者本部旧売価3
,NULL AS 業者店舗旧売価3
,NULL AS 業者店舗旧単価適用区分3
,NULL AS 業者本部新売価3
,NULL AS 業者店舗新売価3
,NULL AS 業者店舗新単価適用区分3
,NULL AS 業者発注入数3
,NULL AS 業者発注単位3
,NULL AS 備考3
,NULL AS 業者備考3
,1 AS 使用区分
,'9999/99/99' AS 店舗別食材終了日
,0 AS 食材設定FLG
,1 AS 仕入先選択FLG
 FROM [M_企業食材] WITH(NOLOCK)
 LEFT JOIN [M_配送ﾊﾟﾀｰﾝ]
  AS 本部配送パターン WITH(NOLOCK)
  ON 本部配送パターン.[企業CD] = [M_企業食材].[企業CD]
 AND 本部配送パターン.[配送ﾊﾟﾀｰﾝCD] = [M_企業食材].[本部配送ﾊﾟﾀｰﾝCD]
 LEFT JOIN
(SELECT
 縦横変換.[企業CD]
,縦横変換.[企業食材CD]
,縦横変換.[1] AS 本部追加配送ﾊﾟﾀｰﾝCD1
,縦横変換.[2] AS 本部追加配送ﾊﾟﾀｰﾝCD2
,縦横変換.[3] AS 本部追加配送ﾊﾟﾀｰﾝCD3
,縦横変換.[4] AS 本部追加配送ﾊﾟﾀｰﾝCD4
 FROM
(SELECT
 ROW_NUMBER() OVER (PARTITION BY 追加配送.[企業CD],[企業食材CD] ORDER BY 追加配送.[配送ﾊﾟﾀｰﾝCD]) AS 順位
,追加配送.[企業CD]
,追加配送.[企業食材CD]
,追加配送.[配送ﾊﾟﾀｰﾝCD]
 FROM [M_配送部門追加配送ﾊﾟﾀｰﾝ] AS 追加配送 WITH(NOLOCK)
) AS 元データ
 PIVOT (MIN(元データ.[配送ﾊﾟﾀｰﾝCD]) FOR 元データ.順位 IN ([1], [2], [3], [4])) AS 縦横変換
) AS 本部追加配送パターン
  ON 本部追加配送パターン.[企業CD] = [M_企業食材].[企業CD]
 AND 本部追加配送パターン.[企業食材CD] = [M_企業食材].[企業食材CD]
 LEFT JOIN
(SELECT
 縦横変換.[企業CD]
,縦横変換.[企業食材CD]
,縦横変換.[1] AS 本部追加配送ﾊﾟﾀｰﾝ名称1
,縦横変換.[2] AS 本部追加配送ﾊﾟﾀｰﾝ名称2
,縦横変換.[3] AS 本部追加配送ﾊﾟﾀｰﾝ名称3
,縦横変換.[4] AS 本部追加配送ﾊﾟﾀｰﾝ名称4
 FROM
(SELECT
 ROW_NUMBER() OVER (PARTITION BY 追加配送.[企業CD] ORDER BY 追加配送.[配送ﾊﾟﾀｰﾝCD]) AS 順位
,追加配送.[企業CD]
,追加配送.[企業食材CD]
,[M_配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝ名称]
 FROM [M_配送部門追加配送ﾊﾟﾀｰﾝ] AS 追加配送 WITH(NOLOCK)
 LEFT JOIN [M_配送ﾊﾟﾀｰﾝ] WITH(NOLOCK)
  ON [M_配送ﾊﾟﾀｰﾝ].[企業CD] = 追加配送.[企業CD]
 AND [M_配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD] = 追加配送.[配送ﾊﾟﾀｰﾝCD]
) AS 元データ
 PIVOT (MIN(元データ.[配送ﾊﾟﾀｰﾝ名称]) FOR 元データ.順位 IN ([1], [2], [3], [4])) AS 縦横変換
) AS 本部追加配送パターン名称
  ON 本部追加配送パターン名称.[企業CD] = [M_企業食材].[企業CD]
 AND 本部追加配送パターン名称.[企業食材CD] = [M_企業食材].[企業食材CD]
SQL;
        $aspitSession = $this->getAspitSession();

        if ($isSVR && $kigyoCode === '0') {
            $sql .= <<<PARTS
WHERE EXISTS (
           SELECT 1
             FROM [M_SVR担当店舗] WITH(NOLOCK)
            WHERE [M_SVR担当店舗].[ﾛｸﾞｲﾝ企業CD] = :kigyoCode
              AND [M_SVR担当店舗].[ﾛｸﾞｲﾝﾕｰｻﾞID] = :userId
              AND [M_SVR担当店舗].[企業CD] = [M_企業食材].[企業CD]
 )
 AND [M_企業食材].[半製品区分] = 1
PARTS;
            $param['kigyoCode'] = ['type' => 'int', 'value' => $aspitSession->workComCode()];
            $param['userId'] = ['type' => 'str', 'value' => $aspitSession->logonUserId()];
        } else {
            $sql .= <<<PARTS
 WHERE [M_企業食材].[企業CD] = :kigyoCode_H01
 AND [M_企業食材].[半製品区分] = 1
PARTS;
            $param['kigyoCode_H01'] = ['type' => 'int', 'value' => $kigyoCode];
        }

        //--------------------
        // 企業食材コード
        //--------------------
        switch ($formData['shokuzaiCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($formData['shokuzaiCodeFrom'])) {
                    $sql .= ' AND [M_企業食材].[企業食材CD] = :shokuzaiCode_H01';
                    $param['shokuzaiCode_H01'] = ['type' => 'str', 'value' => $formData['shokuzaiCodeFrom']];
                }
                break;
            case CodeMethod::MULTIPLE:
                if ($this->notEmpty($formData['shokuzaiCodeList'])) {
                    $shokuzaiCodeList = explode("\n", str_replace("\r\n", "\n", $formData['shokuzaiCodeList']));
                    if ($shokuzaiCodeList) {
                        $tmpList = [];
                        foreach ($shokuzaiCodeList as $i => $value) {
                            $suffix = str_pad((string)$i, 3, '0', STR_PAD_LEFT);
                            $tmpList[] = ':shokuzaiCode_H01_' . $suffix;
                            $param['shokuzaiCode_H01_' . $suffix] = ['type' => 'str', 'value' => $value];
                        }
                        if ($tmpList) {
                            $sql .= ' AND [M_企業食材].[企業食材CD] IN (' . implode(', ', $tmpList) . ')';
                        }
                    }
                }
                break;
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($formData['shokuzaiCodeFrom'])) {
                    $shokuzaiCodeLike = $this->formatToForwardMatch($formData['shokuzaiCodeFrom']);
                    $sql .= " AND [M_企業食材].[企業食材CD] like :shokuzaiCodeLike_H01";
                    $param['shokuzaiCodeLike_H01'] = ['type' => 'str', 'value' => $shokuzaiCodeLike];
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($formData['shokuzaiCodeFrom'])) {
                    $sql .= " AND [M_企業食材].[企業食材CD] >= :shokuzaiCodeFrom_H01";
                    $param['shokuzaiCodeFrom_H01'] = ['type' => 'str', 'value' => $formData['shokuzaiCodeFrom']];
                }
                if ($this->notEmpty($formData['shokuzaiCodeTo'])) {
                    $sql .= " AND [M_企業食材].[企業食材CD] <= :shokuzaiCodeTo_H01";
                    $param['shokuzaiCodeTo_H01'] = ['type' => 'str', 'value' => $formData['shokuzaiCodeTo']];
                }
                break;
        }

        //--------------------
        // 企業食材名称
        //--------------------
        if ($this->notEmpty($formData['shokuzaiName'])) {
            //改行・全角空白を半角空白に変換後、半角空白で分割
            $shokuzaiNameList = explode(" ", str_replace("　", " ", str_replace("\n", " ", str_replace("\r\n", "\n", $formData['shokuzaiName']))));
            $tmpList = [];
            foreach ($shokuzaiNameList as $i => $value) {
                if ($this->notEmpty($value)) {
                    $suffix = str_pad((string)$i, 3, '0', STR_PAD_LEFT);
                    $tmpList[] = "([M_企業食材].[企業食材名称] like :shokuzaiName_H01_{$suffix}
                                OR [M_企業食材].[企業食材ｶﾅ名称] like :shokuzaiKana_H01_{$suffix})";
                    $shokuzaiNameLike = $this->formatToFuzzySearch($value);
                    $param['shokuzaiName_H01_' . $suffix] = ['type' => 'str', 'value' => $shokuzaiNameLike];
                    $param['shokuzaiKana_H01_' . $suffix] = ['type' => 'str', 'value' => $shokuzaiNameLike];
                }
            }
            if ($tmpList) {
                if ($formData['shokuzaiNameCondition'] === '2') {
                    // いずれかを含む
                    $sql .= ' AND (' . implode(' OR ', $tmpList) . ')';
                } else {
                    // 全て含む
                    $sql .= ' AND (' . implode(' AND ', $tmpList) . ')';
                }
            }
        }

        //--------------------
        // 対象期間
        //--------------------
        if ($formData['dateBaseDateFrom']) {
            if ($formData['dateBaseDateTo']) {
                $sql .= ' AND [M_企業食材].[更新日付] BETWEEN :dateBaseDateFrom_H01 AND :dateBaseDateTo_H01';
                $param['dateBaseDateFrom_H01'] = ['type' => 'str', 'value' => $formData['dateBaseDateFrom'] . ' 00:00:00'];
                $param['dateBaseDateTo_H01'] = ['type' => 'str', 'value' => $formData['dateBaseDateTo'] . ' 99:99:99'];
            } else {
                $sql .= ' AND [M_企業食材].[更新日付] >= :dateBaseDateFrom_H01';
                $param['dateBaseDateFrom_H01'] = ['type' => 'str', 'value' => $formData['dateBaseDateFrom'] . ' 00:00:00'];
            }
        } else {
            if ($formData['dateBaseDateTo']) {
                $sql .= ' AND [M_企業食材].[更新日付] <= :dateBaseDateTo_H01';
                $param['dateBaseDateTo_H01'] = ['type' => 'str', 'value' => $formData['dateBaseDateTo'] . ' 99:99:99'];
            }
        }
        return array($sql, $param);
    }


    /**
     * ワークテーブルの名称項目更新処理（INSERTのSQLの補完）。
     *
     * メモ：INSERTのSQLに[M_食材添付ﾌｧｲﾙ]をJOINしたところ、
     * レスポンスの悪化が見られたので、SQL分割する。
     * この項目はダウンロードに影響を及ぼさないので[Z_バッチ実行SQL]への登録は今のところ行わない想定。
     *
     * @param string $createDateTime 作成日時
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkNameColumns(string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WM_企業食材一覧] SET
 [添付ﾌｧｲﾙ名称1] = TMP.添付ﾌｧｲﾙ名称1
,[添付ﾌｧｲﾙ名称2] = TMP.添付ﾌｧｲﾙ名称2
,[添付ﾌｧｲﾙ名称3] = TMP.添付ﾌｧｲﾙ名称3
 FROM
(SELECT
  [作成日時]
 ,[AspitID]
 ,[企業CD]
 ,[企業食材CD]
 ,[食材ID]
 ,添付ファイル1.[表示ファイル名] AS 添付ﾌｧｲﾙ名称1
 ,添付ファイル2.[表示ファイル名] AS 添付ﾌｧｲﾙ名称2
 ,添付ファイル3.[表示ファイル名] AS 添付ﾌｧｲﾙ名称3
  FROM [WM_企業食材一覧]
 LEFT JOIN [M_食材添付ﾌｧｲﾙ]
  AS 添付ファイル1 WITH(NOLOCK)
  ON 添付ファイル1.[添付ファイルID] = [WM_企業食材一覧].[添付ﾌｧｲﾙID1]
 LEFT JOIN [M_食材添付ﾌｧｲﾙ]
  AS 添付ファイル2 WITH(NOLOCK)
  ON 添付ファイル2.[添付ファイルID] = [WM_企業食材一覧].[添付ﾌｧｲﾙID2]
 LEFT JOIN [M_食材添付ﾌｧｲﾙ]
  AS 添付ファイル3 WITH(NOLOCK)
  ON 添付ファイル3.[添付ファイルID] = [WM_企業食材一覧].[添付ﾌｧｲﾙID3]
 WHERE [作成日時] = :createDateTime
   AND [AspitID] = :aspitID
) AS TMP
 WHERE [WM_企業食材一覧].[作成日時] = TMP.[作成日時]
   AND [WM_企業食材一覧].[AspitID] = TMP.[AspitID]
   AND [WM_企業食材一覧].[企業CD] = TMP.[企業CD]
   AND [WM_企業食材一覧].[企業食材CD] = TMP.[企業食材CD]
   AND [WM_企業食材一覧].[食材ID] = TMP.[食材ID]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        //更新処理
        return $stmt->executeSql();
    }

    /**
     * ワークテーブルの行番号更新処理。
     *
     * @param string $createDateTime 作成日時
     * @param string $sortKey        並び替えの第一項目（初回ワーク作成時は省略）
     * @param string $sortSequence   $sortKeyの並び替え方向（初回ワーク作成時は省略）
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkRowNumber(string $createDateTime, string $sortKey = '', string $sortSequence = ''): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WM_企業食材一覧] SET
 [行番号] = TMP.行番号
 FROM
(SELECT
 [作成日時]
,[AspitID]
,[企業CD]
,[企業食材CD]
,[食材ID]
,ROW_NUMBER() OVER (ORDER BY [企業CD],[企業食材CD],[企業食材名称]) AS 行番号
 FROM [WM_企業食材一覧]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitID
) AS TMP
 WHERE [WM_企業食材一覧].[作成日時] = TMP.[作成日時]
 AND [WM_企業食材一覧].[AspitID] = TMP.[AspitID]
 AND [WM_企業食材一覧].[企業CD] = TMP.[企業CD]
 AND [WM_企業食材一覧].[企業食材CD] = TMP.[企業食材CD]
 AND [WM_企業食材一覧].[食材ID] = TMP.[食材ID]
SQL;
        if ($sortKey && $sortSequence) {
            $search = 'ORDER BY [企業CD],[企業食材CD],[企業食材名称]';
            $replace = "ORDER BY {$sortKey} {$sortSequence},[企業CD],[企業食材CD],[企業食材名称]";
            $sql = str_replace($search, $replace, $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        //更新処理
        return $stmt->executeSql();
    }

    /**
     * ワークテーブルを更新する
     *
     * @param array $formData フォーム入力データ
     * @param bool  $isSVR    True:SVR FALSE:SVR以外
     * @throws AspitDatabaseException        DBエラー発生時
     */
    public function updateWorkByMeisaiData(array $formData, bool $isSVR)
    {
        if (array_key_exists('key', $formData)) {
            $maxKey = (int)$formData['key'];
            for ($key = 0; $key <= $maxKey; $key++) {
                // 削除チェックの状態をワークに保存する
                $this->updateWorkTableDeleteCheck($formData, $key);
            }
        }

        if ($formData['sortKey'] !== '') {
            //ソート
            $sortKey = $this->selectRowName($formData['sortKey'], $isSVR);
            if (!$sortKey) {
                return;
            }
            $this->updateWorkRowNumber($formData['createDateTime'], $sortKey, $formData['sortSequence']);
        }

        return;
    }

    /**
     * 削除チェックの状態を保存する
     *
     * @param array $formData フォーム入力データ
     * @param int   $key      処理対象行識別用
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkTableDeleteCheck(array $formData, int $key)
    {
        $formData += [
            'kigyoCode_' . $key         => '',
            'kigyoShokuzaiCode_' . $key => '',
            'shokuzaiId_' . $key        => '',
            'deleteFlag_' . $key        => 0,
        ];
        if ($this->notEmpty($formData['kigyoShokuzaiCode_' . $key]) || $this->notEmpty($formData['shokuzaiId_' . $key])) {
            //SQL構築
            $sql = <<<SQL
UPDATE [WM_企業食材一覧] SET
 [削除チェック] = :deleteFlag
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitID
 AND [企業CD] = :kigyoCode
 AND [企業食材CD] = :kigyoShokuzaiCode
 AND [食材ID] = :shokuzaiId
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('deleteFlag', $formData['deleteFlag_' . $key]);
            $stmt->bindStrValue('createDateTime', $formData['createDateTime']);
            $stmt->bindStrValue('aspitID', $this->getAspitID());
            $stmt->bindIntValue('kigyoCode', $formData['kigyoCode_' . $key]);
            $stmt->bindStrValue('kigyoShokuzaiCode', $formData['kigyoShokuzaiCode_' . $key]);
            $stmt->bindIntValue('shokuzaiId', $formData['shokuzaiId_' . $key]);
            //更新処理
            $stmt->executeSql();
        }
    }

    /**
     * TBL項目名の取得
     * （任意の値が入力されるのを防ぐ）
     *
     * @param string $key   項目名
     * @param bool   $isSVR True:SVR FALSE:SVR以外
     * @return string     $result 項目名
     * @throws AspitDatabaseException DBエラー発生時。
     */
    private function selectRowName(string $key, bool $isSVR): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 TBL項目名
 FROM MNT_企業食材一覧表示項目_PHP WITH(NOLOCK)
 WHERE TBL項目名 = :key
SQL;
        if ($isSVR) {
            $sql .= '  AND FCMode = 3';
        } else {
            $sql .= '  AND FCMode = 0';
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('key', $key);
        //ページ制御取得
        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }


    /**
     * 削除予定食材の有無を確認する
     *
     * @param string $createDateTime [WM_企業食材一覧].[作成日時]
     * @return bool 削除予定食材の有無
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistWorkDeleteExpected(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
SELECT * FROM [WM_企業食材一覧] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
   AND [AspitID] = :aspitID
   AND [削除予定日付] < '9999/99/99'
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * 削除チェックがページ外にあるかどうかを確認する
     *
     * @param string     $createDateTime [WM_企業食材一覧].[作成日時]
     * @param PagingItem $pagingData     ページネーション用
     * @return bool 存在有無
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistWorkTableDeleteCheck(string $createDateTime, PagingItem $pagingData): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT * FROM [WM_企業食材一覧] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
   AND [AspitID] = :aspitID
   AND [削除チェック] = 1
   AND NOT ([行番号] BETWEEN :rowNumberFrom AND :rowNumberTo)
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
     * [WM_企業食材一覧]レコード取得処理（ページネーションあり）。
     *
     * @param string     $createDateTime [WM_企業食材一覧].[作成日時]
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
 FROM [WM_企業食材一覧] WITH(NOLOCK)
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
        }

        //SQL構築(表示用リスト取得)
        $sql = <<<SQL
SELECT
 [承認ｽﾃｰﾀｽ]
,[企業CD]
,[企業食材CD]
,[企業食材名称]
,[企業食材ｶﾅ名称]
,[半製品区分]
,[大分類CD]
,[大分類名称]
,[中分類CD]
,[中分類名称]
,[業者CD]
,[業者名称]
,[食材ID]
,[業者食材CD]
,[業者食材名称]
,[業者食材ｶﾅ名称]
,[規格]
,[規格ｶﾅ名称]
,[取扱開始日]
,[取扱終了日]
,[本部旧売価]
,CASE [店舗旧単価適用区分] WHEN 0 THEN [本部旧売価] * (100 + [店舗旧売価]) / 100 WHEN 1 THEN [本部旧売価] + [店舗旧売価] ELSE [店舗旧売価] END AS 店舗旧売価
,[店舗旧売価] AS ワーク店舗旧売価
,[店舗旧単価適用区分]
,[新単価開始日]
,[本部新売価]
,CASE [店舗新単価適用区分] WHEN 0 THEN [本部新売価] * (100 + [店舗新売価]) / 100 WHEN 1 THEN [本部新売価] + [店舗新売価] ELSE [店舗新売価] END AS 店舗新売価
,[店舗新売価] AS ワーク店舗新売価
,[店舗新単価適用区分]
,[単価単位]
,[単価単位名称]
,[発注入数]
,[発注単位]
,[発注単位名称]
,[消費税区分]
,[発注区分]
,[物流区分]
,[諸口区分]
,[相場品区分]
,[JANCD]
,[配送ﾊﾟﾀｰﾝCD]
,[配送区分]
,[配送部門CD]
,[配送部門名称]
,[調理単位CD]
,[調理単位名称]
,[調理倍率]
,[廃棄率]
,[仕入区分]
,[経費区分]
,[棚番CD]
,[棚番名称]
,[商品区分]
,[自社管理項目]
,[ロス管理対象区分]
,[本部配送ﾊﾟﾀｰﾝCD]
,[本部在庫単位]
,[本部在庫単位名称]
,[本部発注単位]
,[本部発注単位名称]
,[本部入数]
,[振替単価]
,[振替単価適用区分]
,[新振替単価開始日]
,[新振替単価]
,[新振替単価適用区分]
,[半製品原価]
,[新半製品開始日]
,[新半製品原価]
,[業者本部旧売価]
,CASE [業者店舗旧単価適用区分] WHEN 0 THEN [業者本部旧売価] * (100 + [業者店舗旧売価]) / 100 WHEN 1 THEN [業者本部旧売価] + [業者店舗旧売価] ELSE [業者店舗旧売価] END AS 業者店舗旧売価
,[業者店舗旧売価] AS ワーク業者店舗旧売価
,[業者店舗旧単価適用区分]
,[業者新単価開始日]
,[業者本部新売価]
,CASE [業者店舗新単価適用区分] WHEN 0 THEN [業者本部新売価] * (100 + [業者店舗新売価]) / 100 WHEN 1 THEN [業者本部新売価] + [業者店舗新売価] ELSE [業者店舗新売価] END AS 業者店舗新売価
,[業者店舗新売価] AS ワーク業者店舗新売価
,[業者店舗新単価適用区分]
,[業者単価単位]
,[業者発注入数]
,[業者発注単位]
,[業者消費税区分]
,[業者発注区分]
,[業者物流区分]
,[業者相場品区分]
,[業者JANCD]
,[本部旧売価2]
,CASE [店舗旧単価適用区分2] WHEN 0 THEN [本部旧売価2] * (100 + [店舗旧売価2]) / 100 WHEN 1 THEN [本部旧売価2] + [店舗旧売価2] ELSE [店舗旧売価2] END AS 店舗旧売価2
,[店舗旧売価2] AS ワーク店舗旧売価2
,[店舗旧単価適用区分2]
,[本部新売価2]
,CASE [店舗新単価適用区分2] WHEN 0 THEN [本部新売価2] * (100 + [店舗新売価2]) / 100 WHEN 1 THEN [本部新売価2] + [店舗新売価2] ELSE [店舗新売価2] END AS 店舗新売価2
,[店舗新売価2] AS ワーク店舗新売価2
,[店舗新単価適用区分2]
,[発注入数2]
,[発注単位2]
,[発注単位名称2]
,[本部旧売価3]
,CASE [店舗旧単価適用区分3] WHEN 0 THEN [本部旧売価3] * (100 + [店舗旧売価3]) / 100 WHEN 1 THEN [本部旧売価3] + [店舗旧売価3] ELSE [店舗旧売価3] END AS 店舗旧売価3
,[店舗旧売価3] AS ワーク店舗旧売価3
,[店舗旧単価適用区分3]
,[本部新売価3]
,CASE [店舗新単価適用区分3] WHEN 0 THEN [本部新売価3] * (100 + [店舗新売価3]) / 100 WHEN 1 THEN [本部新売価3] + [店舗新売価3] ELSE [店舗新売価3] END AS 店舗新売価3
,[店舗新売価3] AS ワーク店舗新売価3
,[店舗新単価適用区分3]
,[発注入数3]
,[発注単位3]
,[発注単位名称3]
,[業者本部旧売価2]
,CASE [業者店舗旧単価適用区分2] WHEN 0 THEN [業者本部旧売価2] * (100 + [業者店舗旧売価2]) / 100 WHEN 1 THEN [業者本部旧売価2] + [業者店舗旧売価2] ELSE [業者店舗旧売価2] END AS 業者店舗旧売価2
,[業者店舗旧売価2] AS ワーク業者店舗旧売価2
,[業者店舗旧単価適用区分2]
,[業者本部新売価2]
,CASE [業者店舗新単価適用区分2] WHEN 0 THEN [業者本部新売価2] * (100 + [業者店舗新売価2]) / 100 WHEN 1 THEN [業者本部新売価2] + [業者店舗新売価2] ELSE [業者店舗新売価2] END AS 業者店舗新売価2
,[業者店舗新売価2] AS ワーク業者店舗新売価2
,[業者店舗新単価適用区分2]
,[業者発注入数2]
,[業者発注単位2]
,[業者本部旧売価3]
,CASE [業者店舗旧単価適用区分3] WHEN 0 THEN [業者本部旧売価3] * (100 + [業者店舗旧売価3]) / 100 WHEN 1 THEN [業者本部旧売価3] + [業者店舗旧売価3] ELSE [業者店舗旧売価3] END AS 業者店舗旧売価3
,[業者店舗旧売価3] AS ワーク業者店舗旧売価3
,[業者店舗旧単価適用区分3]
,[業者本部新売価3]
,CASE [業者店舗新単価適用区分3] WHEN 0 THEN [業者本部新売価3] * (100 + [業者店舗新売価3]) / 100 WHEN 1 THEN [業者本部新売価3] + [業者店舗新売価3] ELSE [業者店舗新売価3] END AS 業者店舗新売価3
,[業者店舗新売価3] AS ワーク業者店舗新売価3
,[業者店舗新単価適用区分3]
,[業者発注入数3]
,[業者発注単位3]
,[小数発注]
,[業者小数発注]
,[追加配送ﾊﾟﾀｰﾝCD1]
,[追加配送ﾊﾟﾀｰﾝCD2]
,[追加配送ﾊﾟﾀｰﾝCD3]
,[追加配送ﾊﾟﾀｰﾝCD4]
,[本部追加配送ﾊﾟﾀｰﾝCD1]
,[本部追加配送ﾊﾟﾀｰﾝCD2]
,[本部追加配送ﾊﾟﾀｰﾝCD3]
,[本部追加配送ﾊﾟﾀｰﾝCD4]
,[使用区分]
,[単価ｱﾝﾏｯﾁ区分]
,[店舗別食材終了日]
,[食材設定FLG]
,[仕入先選択FLG]
,[2価使用区分]
,[3価使用区分]
,[備考]
,[業者備考]
,[配送ﾊﾟﾀｰﾝ名称]
,[追加配送ﾊﾟﾀｰﾝ名称1]
,[追加配送ﾊﾟﾀｰﾝ名称2]
,[追加配送ﾊﾟﾀｰﾝ名称3]
,[追加配送ﾊﾟﾀｰﾝ名称4]
,[本部配送ﾊﾟﾀｰﾝ名称]
,[本部追加配送ﾊﾟﾀｰﾝ名称1]
,[本部追加配送ﾊﾟﾀｰﾝ名称2]
,[本部追加配送ﾊﾟﾀｰﾝ名称3]
,[本部追加配送ﾊﾟﾀｰﾝ名称4]
,[業者単価単位名称]
,[業者発注単位名称]
,[業者発注単位名称2]
,[業者発注単位名称3]
,[備考2]
,[業者備考2]
,[備考3]
,[業者備考3]
,[商品情報管理区分]
,[小分け対象区分]
,[温度帯]
,[不定貫対象区分]
,[伝票明細入力対象区分]
,[消費税率区分]
,[新消費税区分開始日]
,[業者新消費税区分開始日]
,[新消費税区分]
,[業者新消費税区分]
,[食材承認ルートCD]
,[食材承認ルート名]
,[相場品初期単価]
,[調理単位2使用区分]
,[調理単位2CD]
,[調理単位2名称]
,[調理倍率2]
,[廃棄率2]
,[調理単位3使用区分]
,[調理単位3CD]
,[調理単位3名称]
,[調理倍率3]
,[廃棄率3]
,[添付ﾌｧｲﾙID1]
,[添付ﾌｧｲﾙ名称1]
,[添付ﾌｧｲﾙID2]
,[添付ﾌｧｲﾙ名称2]
,[添付ﾌｧｲﾙID3]
,[添付ﾌｧｲﾙ名称3]
,[削除予定日付]
,[行番号]
,[削除チェック]
,[企業略称]
 FROM [WM_企業食材一覧] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitID
 AND [行番号] BETWEEN :rowNumberFrom AND :rowNumberTo
 ORDER BY [行番号]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindIntValue('rowNumberFrom', $pagingData->rowNumberFrom());
        $stmt->bindIntValue('rowNumberTo', $pagingData->rowNumberTo());
        //複数項目取得
        $data = $stmt->selectArrayData();

        //画面表示用の'shokuzai-cell-class'の設定
        $rowCount = count($data);
        for ($idx = 0; $idx < $rowCount; $idx++) {
            $cssClass = Tmf480ColumnDefine::getCssClass($data[$idx]);
            $data[$idx]['shokuzai-cell-class'] = $cssClass;
        }
        $pagingData->data = $data;

        return $pagingData;

    }
    //endregion

    //region Tmf480の画面アクション処理用
    /**
     * 削除予定の解除
     *
     * @param string $createDateTime [WM_企業食材一覧].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function updateCancelDelete(string $createDateTime)
    {
        //SQL構築（処理重複（削除）チェック）
        $sql = <<<SQL
SELECT TOP 1
 [企業CD]
,[企業食材CD]
 FROM [WM_企業食材一覧] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
   AND [AspitID] = :aspitId
   AND [削除チェック] = 1
   AND NOT EXISTS
(SELECT * FROM [M_企業食材]
 WHERE [M_企業食材].[企業CD] = [WM_企業食材一覧].[企業CD]
   AND [M_企業食材].[企業食材CD] = [WM_企業食材一覧].[企業食材CD]
)
 ORDER BY
 [企業CD]
,[企業食材CD]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //複数項目取得
        $list = $stmt->selectArrayData();
        if ($list) {
            //削除済みエラー
            $kigyoShokuzaiCode = $list[0]['企業食材CD'];
            throw new AspitDatabaseException($this->getMessage(CODE_DELETED, '企業食材コード', $kigyoShokuzaiCode), CODE_DELETED);
        }

        //SQL構築（処理重複（更新）チェック）
        $sql = <<<SQL
SELECT TOP 1 * FROM [WM_企業食材一覧] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
   AND [AspitID] = :aspitId
   AND [削除チェック] = 1
   AND EXISTS
(SELECT * FROM [M_企業食材]
 WHERE [M_企業食材].[企業CD] = [WM_企業食材一覧].[企業CD]
   AND [M_企業食材].[企業食材CD] = [WM_企業食材一覧].[企業食材CD]
   AND [M_企業食材].[最終更新日付] > [WM_企業食材一覧].[作成日時]
)
 ORDER BY
 [企業CD]
,[企業食材CD]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //存在チェック
        if ($stmt->selectExistData()) {
            //更新済みエラー
            throw new AspitDatabaseException($this->getMessage(CODE_UPDATED), CODE_UPDATED);
        }


        //------------------------------------------------------------------------
        // ★注意★
        // [M_企業食材]のトリガーを1レコードずつ起動するため、UPDATEを１食材ずつ実行する
        //------------------------------------------------------------------------
        //SQL構築（削除予定解除の処理対象取得）
        $sql = <<<SQL
SELECT
 [企業CD]
,[企業食材CD]
 FROM [WM_企業食材一覧] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
   AND [AspitID] = :aspitId
   AND [削除チェック] = 1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //複数項目取得
        $list = $stmt->selectArrayData();

        //SQL構築（[M_企業食材]の削除予定解除）
        $sql = <<<SQL
UPDATE [M_企業食材] SET
 [最終更新ﾕｰｻﾞID] = :userId
,[最終更新日付] = Replace(CONVERT(VARCHAR, GETDATE(), 120),'-','/')
,[最終更新利用者区分] = :userType
,[最終更新ｽﾃｰﾀｽ] = 10
,[削除予定日付] = '9999/99/99'
 WHERE [企業CD] = :kigyoCode
   AND [企業食材CD] = :kigyoShokuzaiCode
SQL;
        foreach ($list as $item) {
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
            $stmt->bindIntValue('userType', $this->getAspitSession()->logonUserType());
            $stmt->bindIntValue('kigyoCode', $item['企業CD']);
            $stmt->bindStrValue('kigyoShokuzaiCode', $item['企業食材CD']);
            //SQL実行
            $stmt->executeSql();
        }
    }

    /**
     * [L_ダウンロードログF]・[L_ダウンロード検索条件F] への登録処理。
     *
     * @param string $createDateTime 作成日時
     * @param array  $requestData    画面からのリクエストデータ
     * @param array  $settingList    表示制御用の設定リスト
     * @param string $programId      プログラムID
     * @param bool   $isSVR          True:SVR FALSE:SVR以外
     * @return string [L_ダウンロードログF].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertDownloadLogTables(string $createDateTime, array $requestData, array $settingList, string $programId, bool $isSVR): string
    {
        $criteriaList = [];

        if ($isSVR) {
            //・企業名
            $criteria = $requestData['kigyoName'];
            $criteriaList[] = ['name' => '企業名', 'value' => $criteria];
        }

        //・仕入先名
        $criteria = $requestData['shiiresakiName'];
        $criteriaList[] = ['name' => '仕入先名', 'value' => $criteria];

        //・大分類名
        $criteria = $requestData['daibunruiName'];
        $criteriaList[] = ['name' => '大分類名', 'value' => $criteria];

        if ($requestData['existChubunrui']) {
            $criteria = $requestData['chubunruiName'];
            $criteriaList[] = ['name' => '中分類名', 'value' => $criteria];
        }

        //・企業食材コード
        switch ($requestData['shokuzaiCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($requestData['shokuzaiCodeFrom'])) {
                    $criteria = $requestData['shokuzaiCodeFrom'] . '（値指定）';
                } else {
                    $criteria = '指定無し';
                }
                break;
            case CodeMethod::MULTIPLE:
                if ($this->notEmpty($requestData['shokuzaiCodeList'])) {
                    $shokuzaiCodeList = explode("\n", str_replace("\r\n", "\n", $requestData['shokuzaiCodeList']));
                    if ($shokuzaiCodeList) {
                        $count = count($shokuzaiCodeList);
                        $criteria = $shokuzaiCodeList[0];
                        if ($count > 1) {
                            $criteria .= ' 他' . ($count - 1) . '件';
                        }
                    } else {
                        $criteria = '指定無し';
                    }
                } else {
                    $criteria = '指定無し';
                }
                break;
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($requestData['shokuzaiCodeFrom'])) {
                    $criteria = $requestData['shokuzaiCodeFrom'] . '（前方一致）';
                } else {
                    $criteria = '指定無し';
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($requestData['shokuzaiCodeFrom'])) {
                    $criteria = $requestData['shokuzaiCodeFrom'];
                    $criteria .= ' ～ ';
                    if ($this->notEmpty($requestData['shokuzaiCodeTo'])) {
                        $criteria .= $requestData['shokuzaiCodeTo'];
                    }
                } else {
                    if ($this->notEmpty($requestData['shokuzaiCodeTo'])) {
                        $criteria = ' ～ ' . $requestData['shokuzaiCodeTo'];
                    } else {
                        $criteria = '指定無し';
                    }
                }
                break;
        }
        $criteriaList[] = ['name' => '企業食材コード', 'value' => $criteria];

        //・企業食材名称
        //改行・全角空白を半角空白に変換後、半角空白で分割
        $shokuzaiNameList = array_filter(explode(" ", str_replace("　", " ", str_replace("\n", " ", str_replace("\r\n", "\n", $requestData['shokuzaiName'])))), function ($var) {
            return $this->notEmpty($var);
        });
        if ($shokuzaiNameList) {
            $criteria = implode(' ', $shokuzaiNameList);
            if ($requestData['shokuzaiNameCondition'] === '2') {
                $criteria .= '（いずれかを含む）';
            } else {
                $criteria .= '（全て含む）';
            }
        } else {
            $criteria = '指定無し';
        }
        $criteriaList[] = ['name' => '企業食材名称', 'value' => $criteria];

        //・対象期間
        if ($requestData['dateBaseDateFrom']) {
            $criteria = $requestData['dateBaseDateFrom'];
            $criteria .= ' ～ ';
            if ($requestData['dateBaseDateTo']) {
                $criteria .= $requestData['dateBaseDateTo'];
            }
        } else {
            if ($requestData['dateBaseDateTo']) {
                $criteria = ' ～ ' . $requestData['dateBaseDateTo'];
            } else {
                $criteria = '指定無し';
            }
        }
        $criteriaList[] = ['name' => '対象期間', 'value' => $criteria];

        //・食材絞込条件1
        switch ($requestData['hanseihinKubun']) {
            case HanseihinKubun::SHOKUZAI:
                $criteria = '食材';
                if ($requestData['isKigyoMainShokuzai']) {
                    $criteria .= '（仕入先と取引がある食材の表示）';
                }
                break;
            case HanseihinKubun::HANSEIHIN:
                $criteria = '半製品';
                break;
            default:
                $criteria = '全て';
                break;
        }
        $criteriaList[] = ['name' => '食材絞込条件1', 'value' => $criteria];

        //・食材絞込条件2
        $list = [];
        if ($requestData['isAvailableShokuzai']) {
            $list[] = '使用分　（使用可能な食材の表示）';
        }
        if ($requestData['isUnavailableShokuzai']) {
            $list[] = '未使用分　（現在取扱できない食材の表示）';
        }
        if ($requestData['isUnusedShokuzai']) {
            $list[] = '全店未使用分　（全店舗で未使用の食材の表示）';
        }
        if ($list) {
            $criteria = implode("、\n", $list);
        } else {
            $criteria = 'なし';
        }
        $criteriaList[] = ['name' => '食材絞込条件2', 'value' => $criteria];

        //・食材絞込条件3
        if ($requestData['isUnmatchedShokuzai']) {
            $criteria = '単価アンマッチ食材の表示（仕入先とのアンマッチ）';
        } else {
            $criteria = 'なし';
        }
        $criteriaList[] = ['name' => '食材絞込条件3', 'value' => $criteria];

        //・食材絞込条件4
        if ($requestData['isTankaZeroShokuzai']) {
            $criteria = '単価０円の食材の表示';
        } else {
            $criteria = 'なし';
        }
        $criteriaList[] = ['name' => '食材絞込条件4', 'value' => $criteria];

        //・添付ファイル
        switch ($requestData['attachFile']) {
            case 1:
                $criteria = 'ファイル有りのみ';
                break;
            case 2:
                $criteria = 'ファイル無しのみ';
                break;
            default:
                $criteria = '全て';
                break;
        }
        $criteriaList[] = ['name' => '添付ファイル', 'value' => $criteria];

        if ($requestData['isShoninRoute']) {
            //・食材承認ルート
            $criteria = $requestData['shoninRouteName'];
            $criteriaList[] = ['name' => '食材承認ルート', 'value' => $criteria];
        }

        if ($settingList['不要食材削除フラグ']) {
            //・削除予定食材
            switch ($requestData['deleteExpectedFood']) {
                case ExistsFilter::NOT_EXISTS:
                    $criteria = '削除予定食材を対象としない';
                    break;
                case ExistsFilter::EXISTS:
                    $criteria = '削除予定食材のみを対象とする';
                    break;
                default:
                    $criteria = '全て';
                    break;
            }
            $criteriaList[] = ['name' => '削除予定食材', 'value' => $criteria];
        }


        $dao = new LDownloadLogDao($this->info);
        $shoriId = $dao->insertDownloadLog($createDateTime, $programId, '');
        $dao->insertDownloadCriteria($shoriId, $createDateTime, $criteriaList);
        return $shoriId;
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

    /**
     * L_アップロードログF_企業食材の更新処理
     *
     * @param string $targetFilePath 処理対象のファイルパス
     * @param string $targetFileName 処理対象ﾌｧｲﾙ名
     * @return string 処理ID
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertUploadLog($targetFilePath, $targetFileName): string
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_企業食材 (
    実行日時
  , 実行ﾕｰｻﾞID
  , 企業CD
  , 処理ｽﾃｰﾀｽ
  , 処理対象ﾌｧｲﾙ名
  , ComType
  , 処理対象ﾌｧｲﾙﾊﾟｽ
)
VALUES (
    :dateTime
  , :userId
  , :kigyoCode
  , 0
  , CONVERT(varchar(200), :targetFileName)
  , :ComType
  , :targetFilePath
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('dateTime', date_create_immutable('now')->format(DateTimeUtility::DATE_TIME));
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindIntValue('kigyoCode', $this->getWorkComCode());
        $stmt->bindStrValue('targetFileName', $targetFileName);
        $stmt->bindStrValue('ComType', $this->getAspitSession()->logonUserType());
        $stmt->bindStrValue('targetFilePath', $targetFilePath);
        //INSERT実行
        $stmt->executeSql();

        //挿入された最後のID値を返す(@@IDENTIFY)
        return $this->conn->lastInsertId();
    }

    /**
     * [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_企業食材].[処理ｽﾃｰﾀｽ]を異常終了に更新する処理。
     *
     * @param string $shoriId 処理ID
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateUploadLogStatusFailed(string $shoriId)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_企業食材] SET
 [処理ｽﾃｰﾀｽ] = 999
 WHERE [処理ID] = :shoriId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('shoriId', $shoriId);
        //UPDATE実行
        $stmt->executeSql();
    }


    /**
     * [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_企業食材].[処理ｽﾃｰﾀｽ] の取得処理。
     *
     * @param string $shoriId 処理ID
     * @return string [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_企業食材].[処理ｽﾃｰﾀｽ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectUploadLogStatus(string $shoriId)
    {
        //SQL構築
        $sql = 'SELECT [処理ｽﾃｰﾀｽ] FROM [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_企業食材] WITH(NOLOCK) WHERE [処理ID] = :shoriId';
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

//region 履歴レイヤ用
    /**
     * [L_ダウンロードログF] の取得処理
     *
     * @param string $fcmode
     * @param int    $keepDays
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDownloadLog(string $fcmode, int $keepDays): array
    {
        $dao = new LDownloadLogDao($this->info);
        return $dao->selectListOfDownloadLog($fcmode, $this->programId, $keepDays);
    }

    /**
     * [L_ダウンロード検索条件F] の取得処理（ダウンロード実行履歴の検索条件の取得）
     *
     * @param string $fcmode
     * @param int    $keepDays
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDownloadCriteria(string $fcmode, int $keepDays): array
    {
        $dao = new LDownloadLogDao($this->info);
        return $dao->selectListOfDownloadCriteria($fcmode, $this->programId, $keepDays);
    }

    /**
     * アップロード履歴の取得
     *
     * @return array 検索結果
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectUploadHistory(): array
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT TOP 100
 [処理ID]
,[実行日時]
,[実行ﾕｰｻﾞID]
,[処理ｽﾃｰﾀｽ]
,[対象件数]
,[処理件数]
,[ｴﾗｰ件数]
,[処理対象ﾌｧｲﾙ名]
,[ﾊﾞｯｸｱｯﾌﾟﾌｧｲﾙ名]
,[ｴﾗｰﾌｧｲﾙ名]
 FROM [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_企業食材] AS ログ WITH(NOLOCK)
 WHERE ログ.[企業CD] = :workComCode
 AND ログ.[ComType] = :logonUserType
 ORDER BY ログ.[実行日時] DESC
SQL;
        $sql = str_replace('100', strval(intval(Tmf480Controller::UPLOAD_HISTORY_LIMIT)), $sql);
        if ($aspitSession->logonUserType() === UserType::ASPIT) {
            //管理者ユーザは一般ユーザの履歴を参照可能
            $sql = str_replace('AND ログ.[ComType] = :logonUserType', '', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $aspitSession->workComCode());
        if ($aspitSession->logonUserType() !== UserType::ASPIT) {
            $stmt->bindIntValue('logonUserType', $aspitSession->logonUserType());
        }
        //複数項目取得
        return $stmt->selectArrayData();

    }
//endregion

// region ファイルダウンロード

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
     * [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_企業食材] の取得処理（ダウンロードファイルパスの取得）。
     *
     * @param string $shoriId 処理ID
     * @return array [ダウンロード指定用のファイル名, ダウンロードさせるファイルのパス]
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコード無し時
     */
    public function selectUploadFileInfo(string $shoriId): array
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT
 ログ.[処理対象ﾌｧｲﾙ名]
,ログ.[ﾊﾞｯｸｱｯﾌﾟﾌｧｲﾙ名]
 FROM [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_企業食材] AS ログ WITH(NOLOCK)
 WHERE ログ.[処理ID] = :shoriId
 AND ログ.[企業CD] = :kigyoCode
 AND ログ.[ComType] = :logonUserType
SQL;
        if ($aspitSession->logonUserType() === UserType::ASPIT) {
            //管理者ユーザは一般ユーザの履歴をＤＬ可能
            $sql = str_replace('AND ログ.[ComType] = :logonUserType', '', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        if ($aspitSession->logonUserType() !== UserType::ASPIT) {
            $stmt->bindIntValue('logonUserType', $aspitSession->logonUserType());
        }
        //１次元配列取得用
        $fileInfo = $stmt->selectFirstRow();
        $fileName = $fileInfo['処理対象ﾌｧｲﾙ名'];
        $filePath = AspitPath::getPathOfFileServerUpload() . DS . trim($fileInfo['ﾊﾞｯｸｱｯﾌﾟﾌｧｲﾙ名']);
        return [$fileName, $filePath];
    }


    /**
     * [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_企業食材] の取得処理（ダウンロードファイルパスの取得）。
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
 ログ.[処理対象ﾌｧｲﾙ名]
,ログ.[ｴﾗｰﾌｧｲﾙ名]
 FROM [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_企業食材] AS ログ WITH(NOLOCK)
 WHERE ログ.[処理ID] = :shoriId
 AND ログ.[企業CD] = :kigyoCode
 AND ログ.[ComType] = :logonUserType
SQL;
        if ($aspitSession->logonUserType() === UserType::ASPIT) {
            //管理者ユーザは一般ユーザの履歴をＤＬ可能
            $sql = str_replace('AND ログ.[ComType] = :logonUserType', '', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        if ($aspitSession->logonUserType() !== UserType::ASPIT) {
            $stmt->bindIntValue('logonUserType', $aspitSession->logonUserType());
        }
        //１次元配列取得用
        $fileInfo = $stmt->selectFirstRow();
        $fileName = 'err_' . $fileInfo['処理対象ﾌｧｲﾙ名'];
        $filePath = AspitPath::getPathOfFileServerUpload() . DS . trim($fileInfo['ｴﾗｰﾌｧｲﾙ名']);
        return [$fileName, $filePath];
    }
//endregion

// region Tmf481 ＆ Tmf482

    /**
     * 表示項目設定の一連の登録処理
     *
     * @param array  $tableData 登録用のデータリスト
     * @param string $mode      表示項目/ download: ダウンロード出力項目
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateTableData(array $tableData, string $mode)
    {
        //データ事前削除
        $this->deleteTableData($mode);
        //テーブルに設定情報を登録
        $this->insertTableData($tableData, $mode);
        //行番号を最適化
        $this->updateTableOptimizeSequence($mode);
        if ($mode !== 'download') {
            //表示固定区分を更新
            $this->updateTableFixed();
        }
    }

    /**
     * [M_企業食材一覧表示項目設定]のレコード削除処理。
     *
     * @param string $mode 表示項目/ download: ダウンロード出力項目
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteTableData(string $mode)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM dbo.M_企業食材一覧表示項目設定
 WHERE dbo.M_企業食材一覧表示項目設定.企業CD = :kigyoCode
   AND dbo.M_企業食材一覧表示項目設定.表示対象区分 = :target
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $this->getWorkComCode());
        $stmt->bindIntValue('target', ($mode === 'download' ? 2 : 1));
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * [M_企業食材一覧表示項目設定]への登録処理。
     *
     * @param array  $tableData 登録用のデータリスト
     * @param string $mode      表示項目/ download: ダウンロード出力項目
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertTableData(array $tableData, string $mode)
    {
        $kigyoCode = $this->getAspitSession()->workComCode();
        $userId = $this->getAspitSession()->logonUserId();
        $updateDate = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);
        //SQL構築
        $sql = <<<SQL
INSERT INTO M_企業食材一覧表示項目設定 (
   企業CD
 , 項目ID
 , 表示順
 , 表示固定区分
 , 表示対象区分
 , 出力ﾌｫｰﾏｯﾄ
 , ﾕｰｻﾞID
 , 更新日付
)
VALUES (:kigyoCode, :colId, :seqValue, :fixed, :target, :format, :userId, :updateDate)
SQL;
        //SQLのVALUE部は置き換えを行う（検索条件名・検索条件値は文字列が長い場合は切り捨てる）
        $suffixList = [];
        $sqlValueList = [];
        foreach ($tableData as $key => $value) {
            $suffix = str_pad((string)$key, 2, '0', STR_PAD_LEFT);
            $suffixList[$key] = $suffix;
            $sqlValueList[] = "(:kigyoCode_{$suffix}, :colId_{$suffix}, :seqValue_{$suffix}, :fixed_{$suffix}, :target_{$suffix}, :format_{$suffix}, :userId_{$suffix}, :updateDate_{$suffix})";
        }
        $sql = str_replace('(:kigyoCode, :colId, :seqValue, :fixed, :target, :format, :userId, :updateDate)', implode(',', $sqlValueList), $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //※パラメータ最大は2100個だが、175項目×8＝1400なのでOK
        foreach ($tableData as $key => $value) {
            $suffix = $suffixList[$key];
            $stmt->bindIntValue('kigyoCode_' . $suffix, $kigyoCode);
            $stmt->bindIntValue('colId_' . $suffix, $value['colId']);
            $stmt->bindIntValue('seqValue_' . $suffix, $value['seqValue']);
            $stmt->bindIntValue('fixed_' . $suffix, $value['fixed']);
            $stmt->bindIntValue('target_' . $suffix, ($mode === 'download' ? 2 : 1));
            $stmt->bindIntValue('format_' . $suffix, $value['format']);
            $stmt->bindStrValue('userId_' . $suffix, $userId);
            $stmt->bindStrValue('updateDate_' . $suffix, $updateDate);
        }
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * 行番号を最適化
     *
     * @param string $mode 表示項目/ download: ダウンロード出力項目
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateTableOptimizeSequence(string $mode)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE M_企業食材一覧表示項目設定 SET
 表示順 = TMP.表示順
FROM
 (SELECT
    企業CD
   ,項目ID
   ,表示対象区分
   ,ROW_NUMBER() OVER (ORDER BY 表示順,項目ID) AS 表示順
  FROM M_企業食材一覧表示項目設定
  WHERE 企業CD = :kigyoCode
   AND 表示対象区分 = :target
   AND [項目ID] > 0
 ) AS TMP
WHERE TMP.企業CD = M_企業食材一覧表示項目設定.企業CD
 AND TMP.項目ID = M_企業食材一覧表示項目設定.項目ID
 AND TMP.表示対象区分 = M_企業食材一覧表示項目設定.表示対象区分
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('target', ($mode === 'download' ? 2 : 1));
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * [M_企業食材一覧表示項目設定].[表示固定区分]の更新処理（表示項目設定用）。
     *
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateTableFixed()
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [M_企業食材一覧表示項目設定] SET
 [表示固定区分] = 1
 FROM
(SELECT [企業CD],[表示順] FROM [M_企業食材一覧表示項目設定]
 WHERE [企業CD] = :kigyoCode
 AND [表示対象区分] = 1
 AND [表示固定区分] = 1
) AS TMP
 WHERE [M_企業食材一覧表示項目設定].[企業CD] = TMP.[企業CD]
 AND [M_企業食材一覧表示項目設定].[表示対象区分] = 1
 AND [M_企業食材一覧表示項目設定].[表示順] < TMP.[表示順]
 AND [M_企業食材一覧表示項目設定].[項目ID] > 0
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * ヘッダ出力区分の取得処理。
     *
     * @return string ヘッダ出力区分
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectUseHeader(): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [表示順]
 FROM [M_企業食材一覧表示項目設定] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
 AND [項目ID] = 0
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());

        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return '0';
        }
    }

//endregion

}
