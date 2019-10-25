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

/**
 * [L_バッチ実行経過ログF] のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 19.4.12  No.18_044  食材別出荷入力の機能追加(s-858) 新規作成 by 吉村
 */
class LBatchProgressLogDao extends BaseAspitFoodDao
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
     * [L_バッチ実行経過ログF] への登録処理。
     *
     * 対象件数や処理ファイルパス、オプション等を渡す場合は別途UPDATEするか、SQLを独自実装する事。
     *
     * @param string $createDateTime 作成日時
     * @param string $programId      プログラムID
     * @return string [L_バッチ実行経過ログF].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertBatchProgressLog(string $createDateTime, string $programId): string
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
INSERT INTO [L_バッチ実行経過ログF] 
([AspitId]
,[作成日時]
,[ProgramId]
,[実行ユーザID]
,[ログオン利用者区分]
,[作業ユーザ企業CD]
,[作業ユーザ店舗CD]
)
VALUES
(:aspitId
,:createDateTime
,:programId
,:logonUserId
,:logonUserType
,:workComCode
,:workBrcCode
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $aspitSession->aspitId());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('programId', $programId);
        $stmt->bindStrValue('logonUserId', $aspitSession->logonUserId());
        $stmt->bindIntValue('logonUserType', $aspitSession->logonUserType());
        $stmt->bindIntValue('workComCode', $aspitSession->workComCode());
        $stmt->bindIntValue('workBrcCode', $aspitSession->workBrcCode());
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
     * [L_バッチ実行経過ログF] の削除処理。
     *
     * バッチ起動処理で通信エラー発生した際に、処理中のレコードを除去するために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $shoriId [L_バッチ実行経過ログF].[処理ID]
     * @return int 削除行数
     */
    public function deleteBatchProgressLog(string $shoriId): int
    {
        $rowCount = 0;
        try {
            //SQL構築
            $sql = 'DELETE FROM dbo.[L_バッチ実行経過ログF] WHERE dbo.[L_バッチ実行経過ログF].[処理ID] = :shoriId';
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
     * [L_バッチ実行経過ログF].[処理ｽﾃｰﾀｽ]が100未満だった場合に、999(異常終了)に更新する処理。
     *
     * バッチ起動処理で起動エラーが発生した際に、処理中のレコードを異常終了にするために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $shoriId [L_バッチ実行経過ログF].[処理ID]
     * @return int 更新行数
     */
    public function updateBatchProgressLogStatus_ProcessingToFailed(string $shoriId): int
    {
        try {
            //SQL構築
            $sql = <<<SQL
UPDATE [L_バッチ実行経過ログF] SET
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
     * [L_バッチ実行経過ログF] の取得処理（ダウンロード実行履歴の取得）。
     *
     * @param string $fcmode     FCMode。
     * @param string $programId  プログラムID
     * @param int    $limitCount 抽出件数
     * @return array [L_バッチ実行経過ログF]の２次元配列
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectListOfBatchProgressLog(string $fcmode, string $programId, int $limitCount): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT TOP 30
 ログ.[処理ID]
,ログ.[実行日時]
,ログ.[AspitId]
,ログ.[作成日時]
,ログ.[ProgramId]
,ログ.[実行ユーザID]
,ログ.[ログオン利用者区分]
,ログ.[作業ユーザ企業CD]
,ログ.[作業ユーザ店舗CD]
,ログ.[処理ｽﾃｰﾀｽ]
,ログ.[対象件数]
,ログ.[処理件数]
,ログ.[正常処理件数]
,ログ.[エラー件数]
,ログ.[処理ファイルパス]
,ログ.[エラーファイルパス]
 FROM [L_バッチ実行経過ログF] AS ログ WITH(NOLOCK)
 WHERE ログ.[ProgramId] = :programId
 AND ログ.[実行ユーザID] = :logonUserId
 AND ログ.[ログオン利用者区分] = :logonUserType
 AND ログ.[作業ユーザ企業CD] = :workComCode
 AND ログ.[作業ユーザ店舗CD] = :workBrcCode
 ORDER BY ログ.[実行日時] DESC 
SQL;
        $aspitSession = $this->getAspitSession();
        $sql = str_replace('TOP 30', "TOP {$limitCount}", $sql);
        if ($fcmode !== FcMode::SVR) {
            //ユーザ単位で履歴参照範囲を絞るのはSVRだけ
            $sql = str_replace('AND ログ.[実行ユーザID] = :logonUserId', '', $sql);
        }
        if ($aspitSession->logonUserType() === UserType::ASPIT) {
            //管理者ユーザは一般ユーザの履歴を参照可能
            $sql = str_replace('AND ログ.[ログオン利用者区分] = :logonUserType', '', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('programId', $programId);
        if ($fcmode === FcMode::SVR) {
            $stmt->bindStrValue('logonUserId', $aspitSession->logonUserId());
        }
        if ($aspitSession->logonUserType() !== UserType::ASPIT) {
            $stmt->bindIntValue('logonUserType', $aspitSession->logonUserType());
        }
        $stmt->bindIntValue('workComCode', $aspitSession->workComCode());
        $stmt->bindIntValue('workBrcCode', $aspitSession->workBrcCode());
        //２次元配列取得用
        return $stmt->selectArrayData();
    }

    /**
     * [L_バッチ実行経過ログF].[処理ｽﾃｰﾀｽ] の取得処理。
     *
     * @param string $shoriId 処理ID
     * @return string [L_バッチ実行経過ログF].[処理ｽﾃｰﾀｽ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectBatchProgressStatus(string $shoriId): string
    {
        //SQL構築
        $sql = 'SELECT [処理ｽﾃｰﾀｽ] FROM [L_バッチ実行経過ログF] WITH(NOLOCK) WHERE [処理ID] = :shoriId';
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
     * [L_バッチ実行経過ログF] の取得処理（ダウンロードファイルパスの取得）。
     *
     * @param string $shoriId   処理ID
     * @param string $fcmode    FCMode 。
     * @param string $programId プログラムID
     * @return array ['処理ファイルパス' => (ファイルパス), 'エラーファイルパス' => (ファイルパス), '実行日時' => (実行日時)]
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコード無し時
     */
    public function selectFilePaths(string $shoriId, string $fcmode, string $programId): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 ログ.[処理ファイルパス]
,ログ.[エラーファイルパス]
,ログ.[実行日時]
 FROM [L_バッチ実行経過ログF] AS ログ WITH(NOLOCK)
 WHERE ログ.[処理ID] = :shoriId
 AND ログ.[ProgramId] = :programId
 AND ログ.[実行ユーザID] = :logonUserId
 AND ログ.[ログオン利用者区分] = :logonUserType
 AND ログ.[作業ユーザ企業CD] = :workComCode
 AND ログ.[作業ユーザ店舗CD] = :workBrcCode
SQL;
        $aspitSession = $this->getAspitSession();
        if ($fcmode !== FcMode::SVR) {
            //ユーザ単位で履歴参照範囲を絞るのはSVRだけ
            $sql = str_replace('AND ログ.[実行ユーザID] = :logonUserId', '', $sql);
        }
        if ($aspitSession->logonUserType() === UserType::ASPIT) {
            //管理者ユーザは一般ユーザの履歴を参照可能
            $sql = str_replace('AND ログ.[ログオン利用者区分] = :logonUserType', '', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        $stmt->bindStrValue('programId', $programId);
        if ($fcmode === FcMode::SVR) {
            $stmt->bindStrValue('logonUserId', $aspitSession->logonUserId());
        }
        if ($aspitSession->logonUserType() !== UserType::ASPIT) {
            $stmt->bindIntValue('logonUserType', $aspitSession->logonUserType());
        }
        $stmt->bindIntValue('workComCode', $aspitSession->workComCode());
        $stmt->bindIntValue('workBrcCode', $aspitSession->workBrcCode());
        //１次元配列取得用
        return $stmt->selectFirstRow();
    }
}
