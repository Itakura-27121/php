<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Other\Dao;

//インポート
use App\Common\Dao\AspitStatementForBatch;
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\Food\LDownloadLogDao;
use App\Common\Dao\Food\ZBatchSqlDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use DateTimeImmutable;


/**
 * 「ASPIT使用状況測定データダウンロード」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 24.10.8  V2A9-1052 ASPIT使用状況測定データのダウンロード機能 (s-1331) 新規作成 by 横尾
 */
class Tzf050Dao extends BaseAspitFoodDao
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

    //region index等での利用を想定したメソッド群

    /**
     * MNT_ASPIT使用状況測定ﾃﾞｰﾀDLﾊﾟﾀｰﾝ、MNT_ASPIT使用状況測定ﾃﾞｰﾀDLﾊﾟﾀｰﾝ詳細の存在チェック処理。
     *
     * @param int $patternCode ﾊﾟﾀｰﾝCD
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistPatternList(int $patternCode): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT TOP 1 *
FROM [MNT_ASPIT使用状況測定ﾃﾞｰﾀDLﾊﾟﾀｰﾝ]
INNER JOIN [MNT_ASPIT使用状況測定ﾃﾞｰﾀDLﾊﾟﾀｰﾝ詳細]
ON [MNT_ASPIT使用状況測定ﾃﾞｰﾀDLﾊﾟﾀｰﾝ].[ﾊﾟﾀｰﾝCD] = [MNT_ASPIT使用状況測定ﾃﾞｰﾀDLﾊﾟﾀｰﾝ詳細].[ﾊﾟﾀｰﾝCD]
WHERE [MNT_ASPIT使用状況測定ﾃﾞｰﾀDLﾊﾟﾀｰﾝ].[ﾊﾟﾀｰﾝCD] = :patternCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('patternCode', $patternCode);

        return $stmt->selectExistData();
    }
    //endregion

    //region loadMeisai等での利用を想定したメソッド群

    /**
     * 明細ヘッダ用リストの取得処理。
     *
     * @param int $patternCode ﾊﾟﾀｰﾝCD
     * @return array 取得リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectMeisaiHeaderList(int $patternCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT DISTINCT
 [MNT_ｼｽﾃﾑ設定].[ｼｽﾃﾑID]
 ,[MNT_ｼｽﾃﾑ設定].[ｼｽﾃﾑ略称]
 ,[MNT_ｼｽﾃﾑ設定].[表示順]
  FROM [MNT_ｼｽﾃﾑ設定] WITH(NOLOCK)
WHERE EXISTS (
SELECT * FROM [MNT_ASPIT使用状況測定ﾃﾞｰﾀDLﾊﾟﾀｰﾝ詳細]
WHERE [MNT_ASPIT使用状況測定ﾃﾞｰﾀDLﾊﾟﾀｰﾝ詳細].[ｼｽﾃﾑID] = [MNT_ｼｽﾃﾑ設定].[ｼｽﾃﾑID]
AND [MNT_ASPIT使用状況測定ﾃﾞｰﾀDLﾊﾟﾀｰﾝ詳細].[ﾊﾟﾀｰﾝCD] = :patternCode
)
ORDER BY [MNT_ｼｽﾃﾑ設定].[表示順] ASC
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('patternCode', $patternCode);

        //複数項目取得
        return $stmt->selectArrayData();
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
            throw new AspitDatabaseUnexpectedException();
        }
    }
    //endregion

    //region ワークテーブルの操作関連のサンプルメソッド群
    /**
     * ワークテーブル登録処理。
     *
     * @param string $createDateTime [WTM_ASPIT使用状況測定ﾃﾞｰﾀDL].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkTable(string $createDateTime, array $criteria): int
    {
        //事前削除
        $this->deleteWorkTable($createDateTime);
        //INSERT実行
        $rowCount = $this->insertWorkByCriteria($createDateTime, $criteria);
        //行番号の更新
        $this->updateWorkRowNumber($createDateTime);
        return $rowCount;
    }

    /**
     * ワークテーブル事前削除
     *
     * @param string $createDateTime [WTM_ASPIT使用状況測定ﾃﾞｰﾀDL].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkTable(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [WTM_ASPIT使用状況測定ﾃﾞｰﾀDL]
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
     * 検索条件指定によるワークテーブル登録処理。
     *
     * @param string $createDateTime [WTM_ASPIT使用状況測定ﾃﾞｰﾀDL].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkByCriteria(string $createDateTime, array $criteria): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WTM_ASPIT使用状況測定ﾃﾞｰﾀDL]
([作成日時]
,[AspitID]
,[企業CD]
,[企業名称]
,[ﾕｰｻﾞID]
,[更新日付]
)
SELECT
 :createDateTime AS [作成日時]
,:aspitId AS [AspitID]
,[企業CD]
,[企業名称]
,[ﾕｰｻﾞID]
,[更新日付]
 FROM [M_企業] WITH(NOLOCK)
 WHERE [企業CD] > 0
SQL;
        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());

        //---------------------------------------------------------
        // ここまでがINSERT～SELECT～FROM～JOIN～WHERE句固定条件の部分
        // 残りの条件は後述
        //---------------------------------------------------------

        //--------------------
        // コード
        //--------------------
        $kigyoCodeList = [];
        switch ($criteria['kigyoCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($criteria['kigyoCode'])) {
                    $sql .= ' AND [M_企業].[企業CD] = :kigyoCode';
                    $parameterInfoList->addIntValue('kigyoCode', $criteria['kigyoCode']);
                }
                break;
            case CodeMethod::MULTIPLE:
                if ($this->notEmpty($criteria['kigyoCodeList'])) {
                    $kigyoCodeList = explode("\n", str_replace("\r\n", "\n", $criteria['kigyoCodeList']));
                }
                if ($kigyoCodeList) {
                    $parameterList = [];
                    for ($idx = 0; $idx < count($kigyoCodeList); $idx++) {
                        $parameter = 'kigyoCode_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                        $parameterList[] = ':' . $parameter;
                        $parameterInfoList->addIntValue($parameter, $kigyoCodeList[$idx]);
                    }
                    $sql .= ' AND [M_企業].[企業CD] IN (' . implode(',', $parameterList) . ')';
                }
                break;
        }

        //--------------------
        // 名称
        //--------------------
        if ($this->notEmpty($criteria['kigyoName'])) {
            $sql .= ' AND [M_企業].[企業名称] like :kigyoName';
            $kigyoNameLike = $this->formatToFuzzySearch($criteria['kigyoName']);
            $parameterInfoList->addStrValue('kigyoName', $kigyoNameLike);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        return $stmt->executeSql();
    }

    /**
     * ワークテーブルの行番号更新処理。
     *
     * @param string $createDateTime [WTM_ASPIT使用状況測定ﾃﾞｰﾀDL].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkRowNumber(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WTM_ASPIT使用状況測定ﾃﾞｰﾀDL] SET
 [行番号] = TMP.行番号
 FROM
(SELECT
 [WTM_ASPIT使用状況測定ﾃﾞｰﾀDL].[作成日時]
,[WTM_ASPIT使用状況測定ﾃﾞｰﾀDL].[AspitID]
,[WTM_ASPIT使用状況測定ﾃﾞｰﾀDL].[企業CD]
,ROW_NUMBER() OVER (ORDER BY [WTM_ASPIT使用状況測定ﾃﾞｰﾀDL].[企業CD]) AS 行番号
 FROM [WTM_ASPIT使用状況測定ﾃﾞｰﾀDL]
 WHERE [WTM_ASPIT使用状況測定ﾃﾞｰﾀDL].[作成日時] = :createDateTime
 AND [WTM_ASPIT使用状況測定ﾃﾞｰﾀDL].[AspitID] = :aspitId
) AS TMP
 WHERE TMP.[作成日時] = [WTM_ASPIT使用状況測定ﾃﾞｰﾀDL].[作成日時]
 AND TMP.[AspitID] = [WTM_ASPIT使用状況測定ﾃﾞｰﾀDL].[AspitID]
 AND TMP.[企業CD] = [WTM_ASPIT使用状況測定ﾃﾞｰﾀDL].[企業CD]
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        $stmt->executeSql();
    }

    /**
     * ページ遷移や更新要求のリクエストによるワークテーブル更新処理。
     *
     *
     * @param string $createDateTime [WTM_ASPIT使用状況測定ﾃﾞｰﾀDL].[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWorkByRequestData(string $createDateTime, array $requestData)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WTM_ASPIT使用状況測定ﾃﾞｰﾀDL] SET
[出力ﾌﾗｸﾞ] = :outputFlag
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [企業CD] = :code
SQL;
        if (array_key_exists('key', $requestData)) {
            $maxKey = (int)$requestData['key'];
            for ($key = 0; $key <= $maxKey; $key++) {
                //行番号の情報があるレコードを１行ずつ更新する
                $requestData += [
                    'outputFlag_' . $key => 0,
                    'code_' . $key       => '',
                    'name_' . $key       => '',
                ];

                if ($this->notEmpty($requestData['code_' . $key])) {
                    //プリペアドステートメント
                    $stmt = $this->prepare($sql);
                    $stmt->bindStrValue('createDateTime', $createDateTime);
                    $stmt->bindStrValue('aspitId', $this->getAspitID());
                    $stmt->bindBoolValue('outputFlag', ($requestData['outputFlag_' . $key] === '1'));
                    $stmt->bindIntValue('code', $requestData['code_' . $key]);
                    //更新処理
                    $stmt->executeSql();
                }
            }
        }
    }

    /**
     * [WTM_ASPIT使用状況測定ﾃﾞｰﾀDL]レコード取得処理（ページネーションあり）。
     *
     * @param string     $createDateTime [WTM_ASPIT使用状況測定ﾃﾞｰﾀDL].[作成日時]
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
 FROM [WTM_ASPIT使用状況測定ﾃﾞｰﾀDL] WITH(NOLOCK)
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
,[企業CD]
,[企業名称]
,[行番号]
,[出力ﾌﾗｸﾞ]
,[ﾕｰｻﾞID]
,[更新日付]
 FROM [WTM_ASPIT使用状況測定ﾃﾞｰﾀDL] WITH(NOLOCK)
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
        $data = $stmt->selectArrayData();

        $pagingData->data = $data;

        return $pagingData;
    }
    //endregion

    //region kickExeDownloadメソッドでの利用を想定したサンプルメソッド

    /**
     * [Z_バッチ実行SQL]へのデータ取得SQL登録処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return string [Z_バッチ実行SQL].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertBatchSql_ForSelectData(array $requestData): string
    {
        //検索条件をバッチ実行SQLに保存し、処理IDを返す
        $stmt = $this->getStmt_selectDataByRequestData($requestData);
        $dao = new ZBatchSqlDao($this->info);
        return $dao->insertBatchSql($this->programId, $stmt);
    }

    /**
     * select用のステートメントを返却する。
     *
     * @param array $requestData 検索条件（画面のフォーム入力データ）
     * @return AspitStatementForBatch ステートメント
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function getStmt_selectDataByRequestData(array $requestData): AspitStatementForBatch
    {
        $sql = <<<SQL
SELECT
[企業CD]
FROM [WTM_ASPIT使用状況測定ﾃﾞｰﾀDL] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
AND [出力ﾌﾗｸﾞ]= 1
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $requestData['createDateTime']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //複数項目取得
        $kigyoCodeList = implode(',', $stmt->selectFirstCol());

        $sql = <<<SQL
SELECT :systemIDList,:kigyoCodeList,:getsudoYYYYMM,:patternCode
SQL;
        //プリペアドステートメント（※タイムアウトを180秒に指定）
        $stmt = $this->prepareForBatch($sql, 180);
        $stmt->bindStrValue('systemIDList', $requestData['outputTargetList']);
        $stmt->bindStrValue('kigyoCodeList', $kigyoCodeList);
        $stmt->bindStrValue('getsudoYYYYMM', $requestData['targetGetsudo']);
        $stmt->bindIntValue('patternCode', $requestData['patternCode']);

        return $stmt;
    }

    /**
     * [L_ダウンロードログF]・[L_ダウンロード検索条件F] への登録処理。
     *
     * @param string $createDateTime [WTM_ASPIT使用状況測定ﾃﾞｰﾀDL].[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $programId      プログラムID
     * @return string [L_ダウンロードログF].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertDownloadLogTables(string $createDateTime, array $requestData, string $programId): string
    {
        $sql = <<<SQL
SELECT
[企業名称]
FROM [WTM_ASPIT使用状況測定ﾃﾞｰﾀDL] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
AND [出力ﾌﾗｸﾞ]= 1
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $requestData['createDateTime']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //複数項目取得
        $kigyoNameList = implode(',', $stmt->selectFirstCol());

        $criteriaList = [];
        $criteriaList[] = ['name' => '対象月度', 'value' => $requestData['targetGetsudo']];
        $criteriaList[] = ['name' => '出力対象', 'value' => $requestData['outputTargetNameList']];
        $criteriaList[] = ['name' => '企業名称', 'value' => $kigyoNameList];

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
    //endregion

    //region waitDownloadメソッドでの利用を想定したサンプルメソッド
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

    //region loadHistoryLayerメソッドでの利用を想定したサンプルメソッド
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

    //endregion

    //region updateCheckAllでの利用を想定したメソッド群

    /**
     * 選択フラグの全選択・全選択解除処理。
     *
     * @param string $createDateTime 作成日時
     * @param bool   $checked        true:出力フラグを1にする,false:出力フラグを0にする
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWorkCheck(string $createDateTime, bool $checked): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WTM_ASPIT使用状況測定ﾃﾞｰﾀDL] SET
  [出力ﾌﾗｸﾞ] = :outputFlag
WHERE [作成日時] = :createDateTime
  AND [AspitID] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('outputFlag', $checked ? '1' : '0');
        //更新処理
        return $stmt->executeSql();
    }

    //endregion
}
