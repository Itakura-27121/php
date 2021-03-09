<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Zaiko\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\Food\LDownloadLogDao;
use App\Common\Dao\Food\LPreviewLogDao;
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Utility\DateTimeUtility;

/**
 * 「棚卸データアップロード」画面のDAOクラス。
 *
 * TODO: DAOのテンプレートについては、全てSQL記述のサンプルなので、製造完了前に使用しないメソッドを「全て」削除すること
 * TODO: サンプルメソッドをそのままないしは改変して利用する場合、「region」によるグループ分けは再構成すること
 * TODO: 「プロトタイプ」「proto」と言ったサンプルの残骸が残らないようにしてください
 *
 * TODO: ソースコードのルールについて
 * TODO: ・以下のURLを確認しておくこと
 * TODO:   https://cosmicb-2s.backlog.com/alias/wiki/239299 - コーディング規約/PHP
 * TODO:   https://cosmicb-2s.backlog.com/alias/wiki/239310 - コーディング規約/SQL
 *
 * @category DataAccessObject
 * @version  Rev 21.3/8   No.172 バーコードによる棚卸入力（s-977） 新規作成 by 松尾
 */
class Tgf530Dao extends BaseAspitFoodDao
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

    //region publicメソッド群

    /**
     * [M_在庫ｺﾝﾄﾛｰﾙ] 取得処理。
     *
     * @return array M_在庫ｺﾝﾄﾛｰﾙのデータ
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコード無し時
     */
    public function selectMZaikoControl(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT [棚卸ｱｯﾌﾟﾛｰﾄﾞ登録方法区分]
      ,[分類別棚卸区分]
  FROM [M_在庫ｺﾝﾄﾛｰﾙ] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());

        //１行の全項目取得
        return $stmt->selectFirstRow();
    }

    /**
     * アップロード処理中データの存在チェック処理。
     *
     * @param  mixed $vMinutes 実行日時の抽出対象分数
     * @return bool アップロード処理中データが存在する場合True
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistUploadData($vMinutes): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
  FROM [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_棚卸] WITH(NOLOCK)
 WHERE [企業CD]     = :kigyoCode
   AND [実行ﾕｰｻﾞID] = :userId
   AND [処理ｽﾃｰﾀｽ]  < 100
   AND [実行日時]   > :fromDateTime
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('fromDateTime', date_create_immutable("now -{$vMinutes} minutes")->format(DateTimeUtility::DATE_TIME));

        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_棚卸]、[L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_棚卸_ﾌｧｲﾙ詳細] への登録処理。
     *
     * @param array  $requestData    画面引継値
     * @param string $targetFileName 処理対象ファイル名
     * @param string $targetFilePath 処理対象のファイルパス
     * @return string [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_棚卸].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertUploadLog(array $requestData, string $targetFileName, string $targetFilePath): string
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
INSERT INTO [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_棚卸]
([実行ﾕｰｻﾞID]
,[企業CD]
,[店舗CD]
,[ｱｯﾌﾟﾛｰﾄﾞ履歴表示区分]
,[登録方法区分]
)
VALUES
(:userId
,:kigyoCode
,:tenpoCode
,:uploadHistoryShowKubun
,:registerMethod
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userId', $aspitSession->logonUserId());
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        $stmt->bindIntValue('tenpoCode', $aspitSession->workBrcCode());
        $stmt->bindIntValue('uploadHistoryShowKubun', $aspitSession->logonUserType() === UserType::ASPIT ? '2' : '1');
        $stmt->bindIntValue('registerMethod', $requestData['registerMethodKubun']);
        //INSERT実行
        $rowCount = $stmt->executeSql();
        if ($rowCount > 0) {
            //処理IDの取得
            $shoriId = $this->conn->lastInsertId();
            if (!is_numeric($shoriId)) {
                throw new AspitDatabaseUnexpectedException();
            }
        } else {
            throw new AspitDatabaseUnexpectedException();
        }

        //SQL構築
        $sql = <<<SQL
INSERT INTO [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_棚卸_ﾌｧｲﾙ詳細]
([処理ID]
,[処理対象ﾌｧｲﾙﾊﾟｽ]
,[ULﾌｧｲﾙ名]
)
VALUES
(:shoriId
,:targetFilePath
,:targetFileName
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        $stmt->bindStrValue('targetFilePath', $targetFilePath);
        $stmt->bindStrValue('targetFileName', $targetFileName);
        //INSERT実行
        $stmt->executeSql();

        return $shoriId;
    }

    /**
     * [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_棚卸].[処理ｽﾃｰﾀｽ]を異常終了に更新する処理。
     *
     * @param string $shoriId [L_アップロードログF].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateUploadLogStatusFailed(string $shoriId)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_棚卸] SET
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
     * [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_棚卸].[処理ｽﾃｰﾀｽ] の取得処理。
     *
     * @param string $shoriId 処理ID
     * @return string [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_棚卸].[処理ｽﾃｰﾀｽ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectUploadLogStatus($shoriId)
    {
        //SQL構築
        $sql = 'SELECT [処理ｽﾃｰﾀｽ] FROM [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_棚卸] WITH(NOLOCK) WHERE [処理ID] = :shoriId';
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
     * [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_棚卸].[処理ｽﾃｰﾀｽ]が100未満だった場合に、999(異常終了)に更新する処理。
     *
     * アップロード用のバッチ起動処理で起動エラーが発生した際に、処理中のレコードを異常終了にするために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $shoriId [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_棚卸].[処理ID]
     * @return int 更新行数
     */
    public function updateUploadLogStatus_ProcessingToFailed($shoriId)
    {
        try {
            //SQL構築
            $sql = <<<SQL
UPDATE [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_棚卸] SET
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
     * [L_アップロードログF] の取得処理。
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
 ログ.[処理ID]
,ログ.[実行日時]
,ログ.[実行ﾕｰｻﾞID]
,詳細.[ULﾌｧｲﾙ名]
,詳細.[ﾊﾞｯｸｱｯﾌﾟﾌｧｲﾙ名]
,ログ.[処理ｽﾃｰﾀｽ]
,詳細.[UL行数]
,詳細.[正常取込行数]
,詳細.[ｴﾗｰ行数]
,詳細.[更新店舗数]
,詳細.[更新結果ﾌｧｲﾙ名]
 FROM [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_棚卸] AS ログ WITH(NOLOCK)
 INNER JOIN [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_棚卸_ﾌｧｲﾙ詳細] AS 詳細 WITH(NOLOCK)
 ON ログ.[処理ID] = 詳細.[処理ID]
 WHERE ログ.[企業CD] = :kigyoCode
 AND ログ.[店舗CD] = :tenpoCode
 AND ログ.[ｱｯﾌﾟﾛｰﾄﾞ履歴表示区分] = 1
 AND 実行日時 > :fromDateTime
 ORDER BY ログ.[実行日時] DESC
SQL;
        $aspitSession = $this->getAspitSession();
        $search = 'SELECT TOP 100';
        $replace = "SELECT TOP {$limitCount}";
        $sql = str_replace($search, $replace, $sql);
        if ($aspitSession->logonUserType() === UserType::ASPIT) {
            $search = 'AND ログ.[ｱｯﾌﾟﾛｰﾄﾞ履歴表示区分] = 1';
            $replace = 'AND ログ.[ｱｯﾌﾟﾛｰﾄﾞ履歴表示区分] <> 3';
            $sql = str_replace($search, $replace, $sql);
        }
        if ($aspitSession->workUserType() !== UserType::TENPO) {
            $search = 'AND ログ.[店舗CD] = :tenpoCode';
            $replace = '';
            $sql = str_replace($search, $replace, $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        if ($aspitSession->workUserType() === UserType::TENPO) {
            $stmt->bindIntValue('tenpoCode', $aspitSession->workBrcCode());
        }
        $stmt->bindStrValue('fromDateTime', DateTimeUtility::modifySameDay('now', '-2 years')->format(DateTimeUtility::DATE_TIME));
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
