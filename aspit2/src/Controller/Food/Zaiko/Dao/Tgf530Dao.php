<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Zaiko\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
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
     * [M_棚卸ﾃﾞｰﾀULﾊﾟﾀｰﾝ詳細] 存在チェック処理。
     *
     * @return bool 存在する場合True
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistsUploadPatternDetail(): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT TOP 1 *
  FROM [M_棚卸ﾃﾞｰﾀULﾊﾟﾀｰﾝ詳細] WITH(NOLOCK)
 WHERE [企業CD] IN (:kigyoCode, 0)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());

        //１行の全項目取得
        return $stmt->selectExistData();
    }

    /**
     * アップロード処理中データの存在チェック処理。
     *
     * @param  mixed $vMinutes 実行日時の抽出対象分数
     * @return string [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_棚卸].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectLUploadLogShoriId($vMinutes): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT TOP 1 [処理ID]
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
        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return '';
        }
    }

    /**
     * [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_棚卸]、[L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_棚卸_ﾌｧｲﾙ詳細] への登録処理。
     *
     * @param array $requestData  画面引継値
     * @param array $fileInfoList ファイル情報リスト（fileName, uploadFilePathList）
     * @return string [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_棚卸].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertUploadLog(array $requestData, array $fileInfoList): string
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
        $stmt->bindIntValue('registerMethod', $requestData['registerMethod']);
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
        foreach ($fileInfoList as $fileInfo) {
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('shoriId', $shoriId);
            $stmt->bindStrValue('targetFilePath', $fileInfo['uploadFilePath']);
            $stmt->bindStrValue('targetFileName', $fileInfo['fileName']);
            //INSERT実行
            $stmt->executeSql();
        }

        return $shoriId;
    }

    /**
     * [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_棚卸（_ﾌｧｲﾙ詳細）].[処理ｽﾃｰﾀｽ]を異常終了に更新する処理。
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

        //SQL構築
        $sql = <<<SQL
UPDATE [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_棚卸_ﾌｧｲﾙ詳細] SET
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
     * [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_棚卸（_ﾌｧｲﾙ詳細）].[処理ｽﾃｰﾀｽ]が100未満だった場合に、999(異常終了)に更新する処理。
     *
     * アップロード用のバッチ起動処理で起動エラーが発生した際に、処理中のレコードを異常終了にするために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $shoriId [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_棚卸].[処理ID]
     * @return int 更新行数
     */
    public function updateUploadLogStatus_ProcessingToFailed($shoriId)
    {
        $return = 0;
        try {
            //SQL構築（L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_棚卸）
            $sql = <<<SQL
UPDATE [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_棚卸] SET
 [処理ｽﾃｰﾀｽ] = 999
 WHERE [処理ID] = :shoriId
   AND [処理ｽﾃｰﾀｽ] < 100
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('shoriId', $shoriId);
            //UPDATE実行
            $return += $stmt->executeSql();

            //SQL構築（L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_棚卸_ﾌｧｲﾙ詳細）
            $sql = <<<SQL
UPDATE [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_棚卸_ﾌｧｲﾙ詳細] SET
 [処理ｽﾃｰﾀｽ] = 999
 WHERE [処理ID] = :shoriId
   AND [処理ｽﾃｰﾀｽ] < 100
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('shoriId', $shoriId);
            //UPDATE実行
            $return += $stmt->executeSql();
        } catch (AspitDatabaseException $ignore) {
            return 0;
        }
        return $return;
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
SELECT ログ.[処理ID]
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
   AND ログ.[処理ID] >= (SELECT MIN(TEMP.[処理ID])
                           FROM (SELECT TOP 30 [処理ID]
                                   FROM [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_棚卸] WITH(NOLOCK)
                                  WHERE [企業CD] = ログ.[企業CD]
                                    AND [店舗CD] = ログ.[店舗CD]
                                    AND [ｱｯﾌﾟﾛｰﾄﾞ履歴表示区分] = 1
                                  ORDER BY [処理ID] DESC) AS TEMP
                        )
 ORDER BY ログ.[実行日時] DESC
SQL;
        $aspitSession = $this->getAspitSession();
        $search = 'SELECT TOP 30';
        $replace = "SELECT TOP {$limitCount}";
        $sql = str_replace($search, $replace, $sql);
        if ($aspitSession->logonUserType() === UserType::ASPIT) {
            $search = 'AND ログ.[ｱｯﾌﾟﾛｰﾄﾞ履歴表示区分] = 1';
            $replace = 'AND ログ.[ｱｯﾌﾟﾛｰﾄﾞ履歴表示区分] <> 3';
            $sql = str_replace($search, $replace, $sql);
            $search = 'AND [ｱｯﾌﾟﾛｰﾄﾞ履歴表示区分] = 1';
            $replace = 'AND [ｱｯﾌﾟﾛｰﾄﾞ履歴表示区分] <> 3';
            $sql = str_replace($search, $replace, $sql);
        }
        if ($aspitSession->workUserType() !== UserType::TENPO) {
            $search = 'AND ログ.[店舗CD] = :tenpoCode';
            $replace = '';
            $sql = str_replace($search, $replace, $sql);
            $search = 'AND [店舗CD] = ログ.[店舗CD]';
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
//endregion
}
