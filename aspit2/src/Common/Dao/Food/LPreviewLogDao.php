<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Dao\Food;

//インポート
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\Food\PreviewLog;
use ArrayObject;

/**
 * [L_プレビューログF]、[L_プレビュー検索条件F] のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 18.2.6   新規作成 by 鈴木
 * @version  Rev 19.5.15  No.18_015 軽減税率対応(s-57) LDownloadLogDaoと似たＩ／Ｆに刷新 by 吉村
 * @version  Rev 19.6.6   管理者ユーザでユーザ操作したファイルがDLできない修正対応（help-4134）の横展開 by 吉村
 */
class LPreviewLogDao extends BaseAspitFoodDao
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
     * [L_プレビューログF] への登録処理。
     *
     * @param string $createDateTime 作成日時
     * @param string $programId      プログラムID
     * @param string $fileName       ファイル名
     * @return string [L_プレビューログF].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertPreviewLog(string $createDateTime, string $programId, string $fileName): string
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
INSERT INTO [L_プレビューログF]
([SESSIONID]
,[作成日時]
,[サーバー名]
,[ProgramId]
,[実行ﾕｰｻﾞID]
,[ComType]
,[ComCD]
,[BrcCD]
,[ﾌｧｲﾙ名]
) VALUES 
(:sessionId
,:createDateTime
,:serverName
,:programId
,:logonUserId
,:logonUserType
,:workComCode
,:workBrcCode
,:fileName
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('sessionId', $aspitSession->aspitId());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('serverName', gethostname());
        $stmt->bindStrValue('programId', $programId);
        $stmt->bindStrValue('logonUserId', $aspitSession->logonUserId());
        $stmt->bindIntValue('logonUserType', $aspitSession->logonUserType());
        $stmt->bindIntValue('workComCode', $aspitSession->workComCode());
        $stmt->bindIntValue('workBrcCode', $aspitSession->workBrcCode());
        $stmt->bindStrValue('fileName', $fileName);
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
     * [L_プレビュー検索条件F] への登録処理。
     *
     * @param string $shoriId        [L_プレビューログF].[処理ID]
     * @param string $createDateTime 作成日時
     * @param array  $criteriaList   [
     *                               'name'  => 検索条件名,
     *                               'value' => 検索条件値,
     *                               ]
     *                               を登録件数分格納した二次元配列
     * @return int 登録行数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertPreviewCriteria(string $shoriId, string $createDateTime, array $criteriaList): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [L_プレビュー検索条件F]
([処理ID]
,[表示順]
,[検索条件名]
,[検索条件値]
,[作成日時]
)
VALUES
(:shoriId, :orderNumber, :criteriaName, :criteriaValue, :createDateTime)
SQL;
        //SQLのVALUE部は置き換えを行う（検索条件名・検索条件値は文字列が長い場合は切り捨てる）
        $suffixList = [];
        $sqlValueList = [];
        foreach ($criteriaList as $index => $criteria) {
            $suffix = str_pad((string)$index, 2, '0', STR_PAD_LEFT);
            $suffixList[$index] = $suffix;
            $sqlValueList[] = "(:shoriId_{$suffix}, :orderNumber_{$suffix}, CONVERT(varchar(20), :criteriaName_{$suffix}), CONVERT(varchar(100), :criteriaValue_{$suffix}), :createDateTime_{$suffix})";
        }
        $sql = str_replace('(:shoriId, :orderNumber, :criteriaName, :criteriaValue, :createDateTime)', implode(',', $sqlValueList), $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $orderNumber = 1;
        foreach ($criteriaList as $index => $criteria) {
            $suffix = $suffixList[$index];
            $stmt->bindIntValue('shoriId_' . $suffix, $shoriId);
            $stmt->bindIntValue('orderNumber_' . $suffix, $orderNumber);
            $stmt->bindStrValue('criteriaName_' . $suffix, $criteria['name']);
            $stmt->bindStrValue('criteriaValue_' . $suffix, $criteria['value']);
            $stmt->bindStrValue('createDateTime_' . $suffix, $createDateTime);
            $orderNumber++;
        }
        //INSERT実行
        $rowCount = $stmt->executeSql();
        if ($rowCount <= 0) {
            throw new AspitDatabaseUnexpectedException();
        }
        return $rowCount;
    }

    /**
     * [L_プレビューログF]と[L_プレビュー検索条件F] の削除処理。
     *
     * 帳票生成用のバッチ起動処理で通信エラー発生した際に、処理中のレコードを除去するために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $shoriId [L_プレビューログF].[処理ID]
     * @return int 削除行数
     */
    public function deletePreviewLogAndCriteria(string $shoriId): int
    {
        $rowCount = 0;
        try {
            //SQL構築
            $sql = 'DELETE FROM dbo.[L_プレビューログF] WHERE dbo.[L_プレビューログF].[処理ID] = :shoriId';
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('shoriId', $shoriId);
            //DELETE実行
            $rowCount += $stmt->executeSql();
        } catch (AspitDatabaseException $ignore) {
        }
        try {
            //SQL構築
            $sql = 'DELETE FROM dbo.[L_プレビュー検索条件F] WHERE dbo.[L_プレビュー検索条件F].[処理ID] = :shoriId';
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('shoriId', $shoriId);
            //DELETE実行
            $rowCount += $stmt->executeSql();
        } catch (AspitDatabaseException $ignore) {
        }
        return $rowCount;
    }

    /**
     * [L_プレビューログF].[処理ｽﾃｰﾀｽ]が100未満だった場合に、999(異常終了)に更新する処理。
     *
     * 帳票生成用のバッチ起動処理で起動エラーが発生した際に、処理中のレコードを異常終了にするために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $shoriId [L_プレビューログF].[処理ID]
     * @return int 更新行数
     */
    public function updatePreviewLogStatus_ProcessingToFailed(string $shoriId): int
    {
        try {
            //SQL構築
            $sql = <<<SQL
UPDATE [L_プレビューログF] SET
 [処理ｽﾃｰﾀｽ] = 999
 WHERE [処理ID] = :shoriId
   AND [処理ｽﾃｰﾀｽ] < 100
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('shoriId', $shoriId);
            //DELETE実行
            return $stmt->executeSql();
        } catch (AspitDatabaseException $ignore) {
            return 0;
        }
    }

    /**
     * [L_プレビューログF] の取得処理（プレビュー実行履歴の取得）。
     *
     * @param string $fcmode    FCMode。
     * @param string $programId プログラムID
     * @param int    $keepDays  表示日数
     * @return array [L_プレビューログF]の２次元配列
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectListOfPreviewLog(string $fcmode, string $programId, int $keepDays): array
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT
 ログ.[処理ID]
,ログ.[作成日時]
,ログ.[実行ﾕｰｻﾞID]
,ログ.[処理ｽﾃｰﾀｽ]
,ログ.[ﾌｧｲﾙ名]
,ログ.[保存先ﾌｧｲﾙﾊﾟｽ]
 FROM [L_プレビューログF] AS ログ WITH(NOLOCK)
 WHERE ログ.[作成日時] >= CONVERT(VARCHAR, DATEADD(DAY, -1 * :keepDays, GETDATE()), 111)
 AND ログ.[ProgramId] = :programId
 AND ログ.[ComType] = :logonUserType
 AND ログ.[ComCD] = :workComCode
 AND ログ.[BrcCD] = :workBrcCode
 AND ログ.[実行ﾕｰｻﾞID] = :logonUserId
 ORDER BY ログ.[作成日時] DESC 
SQL;
        if ($aspitSession->logonUserType() === UserType::ASPIT) {
            //管理者ユーザは一般ユーザの履歴を参照可能
            $sql = str_replace('AND ログ.[ComType] = :logonUserType', '', $sql);
        }
        if ($fcmode !== FcMode::SVR) {
            //ユーザ単位で履歴参照範囲を絞るのはSVRだけ
            $sql = str_replace('AND ログ.[実行ﾕｰｻﾞID] = :logonUserId', '', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('keepDays', $keepDays);
        $stmt->bindStrValue('programId', $programId);
        if ($aspitSession->logonUserType() !== UserType::ASPIT) {
            $stmt->bindIntValue('logonUserType', $aspitSession->logonUserType());
        }
        $stmt->bindIntValue('workComCode', $aspitSession->workComCode());
        $stmt->bindIntValue('workBrcCode', $aspitSession->workBrcCode());
        if ($fcmode === FcMode::SVR) {
            $stmt->bindStrValue('logonUserId', $aspitSession->logonUserId());
        }
        //２次元配列取得用
        return $stmt->selectArrayData();
    }

    /**
     * [L_プレビュー検索条件F] の取得処理（プレビュー実行履歴の検索条件の取得）。
     *
     * @param string $fcmode    FCMode 。
     * @param string $programId プログラムID
     * @param int    $keepDays  表示日数
     * @return array ３次元配列（ [ 処理ID =>[L_プレビュー検索条件F]の２次元配列 ] という構造）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectListOfPreviewCriteria(string $fcmode, string $programId, int $keepDays): array
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT
 [処理ID]
,[表示順]
,[検索条件名]
,[検索条件値]
 FROM [L_プレビュー検索条件F] WITH(NOLOCK)
 WHERE EXISTS 
(SELECT * FROM [L_プレビューログF] AS ログ WITH(NOLOCK)
 WHERE ログ.[処理ID] = [L_プレビュー検索条件F].[処理ID]
 AND ログ.[作成日時] >= CONVERT(VARCHAR, DATEADD(DAY, -1 * :keepDays, GETDATE()), 111)
 AND ログ.[ProgramId] = :programId
 AND ログ.[ComType] = :logonUserType
 AND ログ.[ComCD] = :workComCode
 AND ログ.[BrcCD] = :workBrcCode
 AND ログ.[実行ﾕｰｻﾞID] = :logonUserId
)
 ORDER BY
 [処理ID] DESC
,[表示順]
SQL;
        if ($aspitSession->logonUserType() === UserType::ASPIT) {
            //管理者ユーザは一般ユーザの履歴を参照可能
            $sql = str_replace('AND ログ.[ComType] = :logonUserType', '', $sql);
        }
        if ($fcmode !== FcMode::SVR) {
            $sql = str_replace('AND ログ.[実行ﾕｰｻﾞID] = :logonUserId', '', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('keepDays', $keepDays);
        $stmt->bindStrValue('programId', $programId);
        if ($aspitSession->logonUserType() !== UserType::ASPIT) {
            $stmt->bindIntValue('logonUserType', $aspitSession->logonUserType());
        }
        $stmt->bindIntValue('workComCode', $aspitSession->workComCode());
        $stmt->bindIntValue('workBrcCode', $aspitSession->workBrcCode());
        if ($fcmode === FcMode::SVR) {
            $stmt->bindStrValue('logonUserId', $aspitSession->logonUserId());
        }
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
     * [L_プレビューログF].[処理ｽﾃｰﾀｽ] の取得処理。
     *
     * @param string $shoriId 処理ID
     * @return string [L_プレビューログF].[処理ｽﾃｰﾀｽ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPreviewStatus(string $shoriId): string
    {
        //SQL構築
        $sql = 'SELECT [処理ｽﾃｰﾀｽ] FROM [L_プレビューログF] WITH(NOLOCK) WHERE [処理ID] = :shoriId';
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

    /**
     * [L_プレビューログF] の取得処理（ダウンロードファイルパスの取得）。
     *
     * @param string $shoriId   処理ID
     * @param string $fcmode    FCMode 。
     * @param string $programId プログラムID
     * @return array [ダウンロード指定用のファイル名, ダウンロードさせるファイルのパス]
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコード無し時
     */
    public function selectPreviewFilePaths(string $shoriId, string $fcmode, string $programId): array
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT
 ログ.[ﾌｧｲﾙ名]
,ログ.[保存先ﾌｧｲﾙﾊﾟｽ]
 FROM [L_プレビューログF] AS ログ WITH(NOLOCK)
 WHERE ログ.[処理ID] = :shoriId
 AND ログ.[ProgramId] = :programId
 AND ログ.[ComType] = :logonUserType
 AND ログ.[ComCD] = :workComCode
 AND ログ.[BrcCD] = :workBrcCode
 AND ログ.[実行ﾕｰｻﾞID] = :logonUserId
SQL;
        if ($aspitSession->logonUserType() === UserType::ASPIT) {
            //管理者ユーザは一般ユーザの履歴をＤＬ可能
            $sql = str_replace('AND ログ.[ComType] = :logonUserType', '', $sql);
        }
        if ($fcmode !== FcMode::SVR) {
            //ユーザ単位で履歴参照範囲を絞るのはSVRだけ
            $sql = str_replace('AND ログ.[実行ﾕｰｻﾞID] = :logonUserId', '', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        $stmt->bindStrValue('programId', $programId);
        if ($aspitSession->logonUserType() !== UserType::ASPIT) {
            $stmt->bindIntValue('logonUserType', $aspitSession->logonUserType());
        }
        $stmt->bindIntValue('workComCode', $aspitSession->workComCode());
        $stmt->bindIntValue('workBrcCode', $aspitSession->workBrcCode());
        if ($fcmode === FcMode::SVR) {
            $stmt->bindStrValue('logonUserId', $aspitSession->logonUserId());
        }
        //１次元配列取得用
        $fileInfo = $stmt->selectFirstRow();
        $fileName = $fileInfo['ﾌｧｲﾙ名'];
        $filePath = $fileInfo['保存先ﾌｧｲﾙﾊﾟｽ'];
        return [$fileName, $filePath];
    }


    //region 非推奨メソッド・新規での使用禁止

    /**
     * [L_プレビューログF、L_プレビュー検索条件F]レコード登録処理
     *
     * @param PreviewLog $previewLogItem
     * @return PreviewLog 処理ID
     * @throws AspitDatabaseException DBエラー発生時
     * @deprecated 今後はinsertPreviewLog()とinsertPreviewCriteria()を使用してください。
     */
    public function insert(PreviewLog $previewLogItem): PreviewLog
    {

        //---------------------------------------
        // L_プレビューログF 登録
        //---------------------------------------
        //SQL構築
        $sql = <<<SQL
INSERT INTO [L_プレビューログF] (
       [SESSIONID]
      ,[作成日時]
      ,[サーバー名]
      ,[ProgramId]
      ,[実行ﾕｰｻﾞID]
      ,[ComType]
      ,[ComCD]
      ,[BrcCD]
      ,[処理ｽﾃｰﾀｽ]
      ,[ﾌｧｲﾙ名]
      ,[保存先ﾌｧｲﾙﾊﾟｽ]
)
VALUES (
       :sessionId
      ,:createDateTime
      ,:serverName
      ,:programId
      ,:userId
      ,:comType
      ,:comCode
      ,:brcCode
      ,:status
      ,:fileName
      ,:filePath
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('sessionId', substr($previewLogItem->getSessionId(), 0, 20));
        $stmt->bindStrValue('createDateTime', $previewLogItem->getCreateDateTime());
        $stmt->bindStrValue('serverName', $previewLogItem->getServerName());
        $stmt->bindStrValue('programId', substr($previewLogItem->getProgramId(), 0, 8));
        $stmt->bindStrValue('userId', $previewLogItem->getUserId());
        $stmt->bindIntValue('comType', $previewLogItem->getComType());
        $stmt->bindIntValue('comCode', $previewLogItem->getComCode());
        $stmt->bindIntValue('brcCode', $previewLogItem->getBrcCode());
        $stmt->bindIntValue('status', $previewLogItem->getStatus());
        $stmt->bindStrValue('fileName', $previewLogItem->getFileName());
        $stmt->bindStrValue('filePath', $previewLogItem->getFilePath());
        //INSERT実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        if ($rowCount > 0) {
            //処理IDを取得
            $previewLogItem->setShoriId($this->conn->lastInsertId());
            if (!is_numeric($previewLogItem->getShoriId())) {
                throw new AspitDatabaseUnexpectedException();
            }
        } else {
            throw new AspitDatabaseUnexpectedException();
        }

        //---------------------------------------
        // L_プレビュー検索条件F 登録
        //---------------------------------------
        if ($previewLogItem->getPreviewCriteriaList()->count() > 0) {
            //SQL構築(INSERT部)
            $sql = /** @lang text */
                <<<SQLPARTS
INSERT INTO [L_プレビュー検索条件F] 
( [処理ID]
, [表示順]
, [検索条件名]
, [検索条件値]
, [作成日時]
) VALUES 
SQLPARTS;
            //SQL構築(VALUES部)
            $sqlValueList = [];
            foreach ($previewLogItem->getPreviewCriteriaList() as $previewCriteria) {
                $orderNo = $previewCriteria->getOrderNo();
                $sqlValueList[] = <<<SQLPARTS
(
 :{$orderNo}_shoriId
,:{$orderNo}_orderNo
,:{$orderNo}_criteriaName
,:{$orderNo}_criteriaValue
,:{$orderNo}_createDateTime
)
SQLPARTS;
            }
            $sql .= implode(',', $sqlValueList);
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            foreach ($previewLogItem->getPreviewCriteriaList() as $previewCriteria) {
                $orderNo = $previewCriteria->getOrderNo();
                $stmt->bindIntValue($orderNo . '_shoriId', $previewCriteria->getShoriId());
                $stmt->bindIntValue($orderNo . '_orderNo', $orderNo);
                $stmt->bindStrValue($orderNo . '_criteriaName', substr($previewCriteria->getCriteriaName(), 0, 20));
                $stmt->bindStrValue($orderNo . '_criteriaValue', substr($previewCriteria->getCriteriaValue(), 0, 100));
                $stmt->bindStrValue($orderNo . '_createDateTime', $previewCriteria->getCreateDateTime());
            }
            //INSERT実行
            $rowCount = $stmt->executeSql();
            $stmt = NULL;
            if ($rowCount <= 0) {
                throw new AspitDatabaseUnexpectedException();
            }
        }

        //アイテムオブジェクトを返却
        return $previewLogItem;
    }


    /**
     * [L_プレビューログF], [L_プレビュー検索条件F] からプレビュー履歴を取得する。
     *
     * @param string $fromDateTime 開始日時
     * @return ArrayObject
     * @throws AspitDatabaseException DBエラー発生時
     * @deprecated 今後はselectListOfPreviewLog()とselectListOfPreviewCriteria()を使用してください。
     */
    public function selectHistoryArray(string $fromDateTime): ArrayObject
    {
        //SQL構築(固定部)
        $sql = <<<SQLPARTS
SELECT [L_プレビューログF].[処理ID]
     , [L_プレビューログF].[SESSIONID]
     , [L_プレビューログF].[作成日時]
     , [L_プレビューログF].[サーバー名]
     , [L_プレビューログF].[ProgramId]
     , [L_プレビューログF].[実行ﾕｰｻﾞID]
     , [L_プレビューログF].[ComType]
     , [L_プレビューログF].[ComCD]
     , [L_プレビューログF].[BrcCD]
     , [L_プレビューログF].[処理ｽﾃｰﾀｽ]
     , [L_プレビューログF].[ﾌｧｲﾙ名]
     , [L_プレビューログF].[保存先ﾌｧｲﾙﾊﾟｽ]
     , [L_プレビュー検索条件F].[表示順]
     , [L_プレビュー検索条件F].[検索条件名]
     , [L_プレビュー検索条件F].[検索条件値]
  FROM [L_プレビューログF] WITH (NOLOCK)
  LEFT JOIN
       [L_プレビュー検索条件F] WITH (NOLOCK)
    ON [L_プレビュー検索条件F].[処理ID] = [L_プレビューログF].[処理ID]
 WHERE [L_プレビューログF].[ProgramId] = :programId
   AND [L_プレビューログF].[作成日時] >= :fromDateTime
   AND [L_プレビューログF].[ComCD] = :comCode
SQLPARTS;
        //SQL構築(変動部)
        switch ($this->getAspitSession()->logonUserType()) {
            case UserType::TENPO;
            case UserType::SHIIRE;
                $sql .= '   AND [L_プレビューログF].[BrcCD] = :brcCode';
                break;
            case UserType::SVR;
                $sql .= '   AND [L_プレビューログF].[実行ﾕｰｻﾞID] = :userId';
                break;
        }
        //管理者ユーザの履歴は通常ユーザには見せない
        if ($this->getAspitSession()->logonUserType() !== UserType::ASPIT) {
            $sql .= '   AND [L_プレビューログF].[ComType] <> 1';
        }
        $sql .= ' ORDER BY';
        $sql .= '       [L_プレビューログF].[作成日時] DESC';
        $sql .= '     , [L_プレビューログF].[処理ID]';
        $sql .= '     , [L_プレビュー検索条件F].[表示順]';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('programId', substr($this->programId, 0, 8));
        $stmt->bindStrValue('fromDateTime', $fromDateTime);
        $stmt->bindIntValue('comCode', $this->getAspitSession()->workComCode());
        switch ($this->getAspitSession()->logonUserType()) {
            case UserType::TENPO;
            case UserType::SHIIRE;
                $stmt->bindIntValue('brcCode', $this->getAspitSession()->workBrcCode());
                break;
            case UserType::SVR;
                $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
                break;
        }

        //データ抽出
        $recordArray = $stmt->selectArrayData();
        $stmt = NULL;

        //返却値生成
        $return = new ArrayObject();
        $prevShoriId = '';
        $item = null;
        foreach ($recordArray as $record) {
            if ($record['処理ID'] !== $prevShoriId) {
                if (!is_null($item)) {
                    $return->append($item);
                }
                $item = new PreviewLog();
                //L_プレビューログFの値セット
                $item->setValueFromArray($record);
            }
            //L_プレビュー検索条件Fの値セット
            $item->addPreviewCriteriaFromArray($record);
            //キーブレイク判定用に処理IDを保持
            $prevShoriId = $record['処理ID'];
        }
        if (!is_null($item)) {
            $return->append($item);
        }
        return $return;
    }
    //endregion

}
