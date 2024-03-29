<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Dao;

//インポート
use App\Common\Dao\Food\Kintai\BaseKintaiDao;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Master\Tmf670Controller;


/**
 * 「従業員アップロード」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 18.11.30 No.17_088 勤怠大改修PJ_2次 新規作成 by 岩武
 * @version  Rev 24.3.8 V2A9-276 有休管理新機能の追加（s-1106） by 吉田
 */
class Tmf670Dao extends BaseKintaiDao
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
     * [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_社員]レコード登録処理
     *
     * @param string $createDateTime [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_社員].[実行日時]
     * @param string $uploadFilePath [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_社員].[アップロードファイルパス]
     * @return string 処理ID
     * @throws AspitException DBエラー発生時
     */
    public function insertUploadLogForEmployee(string $createDateTime, string $uploadFilePath): string
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_社員
(実行日時
,処理終了日時
,実行ユーザID
,企業CD
,店舗CD
,利用者区分
,アップロードファイルパス
,アップロード履歴表示区分
,処理ステータス
)
 VALUES
(:createDateTime
,''
,:userId
,:kigyoCode
,:tenpoCode
,:userType
,:uploadFilePath
,:uploadHistoryDisplayKubun
,0
)
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $this->getAspitSession()->workBrcCode());
        $stmt->bindIntValue('userType', $this->getAspitSession()->logonUserType());
        $stmt->bindStrValue('uploadFilePath', $uploadFilePath);
        if ($this->getAspitSession()->logonUserType() === UserType::ASPIT) {
            $stmt->bindIntValue('uploadHistoryDisplayKubun', '2');
        } else {
            $stmt->bindIntValue('uploadHistoryDisplayKubun', '1');
        }

        //INSERT実行
        $stmt->executeSql();

        //処理ID取得
        return $this->conn->lastInsertId();
    }


    //region uploadFileメソッドでの利用を想定したサンプルメソッド

    /**
     * [L_アップロードログF_社員有休] への登録処理。
     *
     * @param string $createDateTime [L_アップロードログF_社員有休].[実行日時]
     * @param string $uploadFilePath [L_アップロードログF_社員有休].[アップロードファイルパス]
     * @return string 処理ID
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertUploadLogForEmployeePaidHoliday(string $createDateTime, string $uploadFilePath): string
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [L_アップロードログF_社員有休]
(実行日時
,AspitID
,実行ユーザID
,企業CD
,店舗CD
,利用者区分
,処理ステータス
,処理終了日時
,アップロードファイルパス
,アップロード履歴表示区分
)
VALUES
(:createDateTime
,:aspitId
,:userId
,:kigyoCode
,:tenpoCode
,:userType
,0
,''
,:uploadFilePath
,:uploadHistoryDisplayKubun
)
SQL;
        $aspitSession = $this->getAspitSession();
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitSession()->aspitId());
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $this->getAspitSession()->workBrcCode());
        $stmt->bindIntValue('userType', $this->getAspitSession()->logonUserType());
        $stmt->bindStrValue('uploadFilePath', $uploadFilePath);
        if ($this->getAspitSession()->logonUserType() === UserType::ASPIT) {
            $stmt->bindIntValue('uploadHistoryDisplayKubun', '2');
        } else {
            $stmt->bindIntValue('uploadHistoryDisplayKubun', '1');
        }

        //INSERT実行
        $stmt->executeSql();

        //処理ID取得
        return $this->conn->lastInsertId();
    }

    /**
     * [L_アップロードログF_社員有休].[処理ステータス]を異常終了に更新する処理。
     *
     * @param string $shoriId [L_アップロードログF_社員有休].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateUploadLogStatusFailed(string $shoriId)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [L_アップロードログF_社員有休] SET
 [処理ステータス] = 999
 WHERE [処理ID] = :shoriId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('shoriId', $shoriId);
        //UPDATE実行
        $stmt->executeSql();
    }
    //endregion

    //region waitUploadメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_アップロードログF_社員有休].[処理ｽﾃｰﾀｽ] の取得処理。
     *
     * @param string $shoriId 処理ID
     * @return string [L_アップロードログF_社員有休].[処理ステータス]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectUploadLogStatus(string $shoriId): string
    {
        //SQL構築
        $sql = 'SELECT [処理ステータス] FROM [L_アップロードログF_社員有休] WITH(NOLOCK) WHERE [処理ID] = :shoriId';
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
     * [L_アップロードログF_社員有休].[処理ステータス]が100未満だった場合に、999(異常終了)に更新する処理。
     *
     * アップロード用のバッチ起動処理で起動エラーが発生した際に、処理中のレコードを異常終了にするために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $shoriId [L_アップロードログF].[処理ID]
     * @return int 更新行数
     */
    public function updateUploadLogStatus_ProcessingToFailed(string $shoriId): int
    {
        try {
            //SQL構築
            $sql = <<<SQL
UPDATE [L_アップロードログF_社員有休] SET
 [処理ステータス] = 999
 WHERE [処理ID] = :shoriId
   AND [処理ステータス] < 100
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
    //endregion


    /**
     * 制御用の項目（有休管理設定ﾌﾗｸﾞ）取得処理。
     *
     * @return bool false:有休管理しない true：有休管理する
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectControlPaidHolidayFlg(string $fcmode): bool
    {
        if ($fcmode == FcMode::FC_SEE) {
            $resultData = $this->selectPaidHolidayFlgFC();
        } else {
            $resultData = $this->selectPaidHolidayFlg();
        }
        return $resultData;
    }

    /**
     * 制御用の項目（有休管理設定ﾌﾗｸﾞ）取得処理。
     *
     * @return bool false:[M_勤怠基本].[有休管理設定ﾌﾗｸﾞ] = 0(管理しない)のみの場合 true：[M_勤怠基本].[有休管理設定ﾌﾗｸﾞ] = 0(管理しない)以外がある場合
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPaidHolidayFlg(): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT 有休管理設定ﾌﾗｸﾞ
FROM M_店舗 AS FC判定用店舗 WITH (NOLOCK)
  LEFT JOIN M_企業修正 WITH (NOLOCK)
  ON M_企業修正.企業CD = FC判定用店舗.FCｵｰﾅｰ企業CD
  AND M_企業修正.ＦＣ店舗設定 = 0
  LEFT JOIN M_勤怠基本 WITH (NOLOCK)
  ON M_勤怠基本.企業CD = IsNull(M_企業修正.[企業CD], [FC判定用店舗].[企業CD])
WHERE FC判定用店舗.FCｵｰﾅｰ企業CD =:kigyoCode
  AND 有休管理設定ﾌﾗｸﾞ > 0
  AND NOT EXISTS (
    SELECT *
    FROM [M_店舗詳細] WITH (NOLOCK)
      LEFT JOIN [M_企業修正] WITH (NOLOCK)
        ON [M_企業修正].[企業CD] = [M_店舗詳細].[企業CD]
    WHERE [M_店舗詳細].[企業CD] = FC判定用店舗.[企業CD]
      AND [M_店舗詳細].[店舗CD] = FC判定用店舗.[店舗CD]
      AND CASE WHEN [M_店舗詳細].[ASPITﾃﾞｰﾀ終了日付] < '9999/99/99'
	    THEN CONVERT(VARCHAR, DATEADD(MONTH, [M_企業修正].[終了店舗表示期間] , [M_店舗詳細].[ASPITﾃﾞｰﾀ終了日付] ), 111)
        ELSE '9999/99/99'
        END < CONVERT(VARCHAR, '2024/03/28', 111) --システム日付
  )
SQL;
        $aspitSession = $this->getAspitSession();
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());

        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * 制御用の項目（有休管理設定ﾌﾗｸﾞ）取得処理（FC準拠）。
     *
     * @return bool false:[M_勤怠基本].[有休管理設定ﾌﾗｸﾞ] = 0(管理しない)のみの場合 true：[M_勤怠基本].[有休管理設定ﾌﾗｸﾞ] = 0(管理しない)以外がある場合
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPaidHolidayFlgFC(): bool
    {
        //SQL構築
        $sql = <<<SQL
--FCジー企業の勤怠基本マスタ
SELECT 有休管理設定ﾌﾗｸﾞ
FROM M_店舗 AS FC判定用店舗 WITH (NOLOCK)
  LEFT JOIN M_企業修正 WITH (NOLOCK)
    ON M_企業修正.企業CD = FC判定用店舗.FCｵｰﾅｰ企業CD
    AND M_企業修正.ＦＣ店舗設定 = 0
  LEFT JOIN M_勤怠基本 WITH (NOLOCK)
    ON M_勤怠基本.企業CD = IsNull(M_企業修正.[企業CD], [FC判定用店舗].[企業CD])
WHERE FC判定用店舗.企業CD =:kigyoCode
  AND 有休管理設定ﾌﾗｸﾞ > 0
  AND NOT EXISTS (
    SELECT *
    FROM [M_店舗詳細] WITH (NOLOCK)
      LEFT JOIN [M_企業修正] WITH (NOLOCK)
        ON [M_企業修正].[企業CD] = [M_店舗詳細].[企業CD]
    WHERE [M_店舗詳細].[企業CD] = FC判定用店舗.[企業CD]
      AND [M_店舗詳細].[店舗CD] = FC判定用店舗.[店舗CD]
      AND CASE
        WHEN [M_店舗詳細].[ASPITﾃﾞｰﾀ終了日付] < '9999/99/99'
          THEN CONVERT(VARCHAR, DATEADD(MONTH, [M_企業修正].[終了店舗表示期間], [M_店舗詳細].[ASPITﾃﾞｰﾀ終了日付]), 111)
        ELSE '9999/99/99'
        END < CONVERT(VARCHAR, '2024/03/28', 111) --システム日付
  )
UNION
--FCジー準拠でない場合のFCザー企業の勤怠基本マスタ
SELECT 有休管理設定ﾌﾗｸﾞ
FROM M_店舗 AS FC判定用店舗 WITH (NOLOCK)
  LEFT JOIN M_企業修正 WITH (NOLOCK)
  ON M_企業修正.企業CD = FC判定用店舗.FCｵｰﾅｰ企業CD
  AND M_企業修正.ＦＣ店舗設定 = 0
  LEFT JOIN M_勤怠基本 WITH (NOLOCK)
  ON M_勤怠基本.企業CD = IsNull(M_企業修正.[企業CD], [FC判定用店舗].[企業CD])
WHERE FC判定用店舗.FCｵｰﾅｰ企業CD =:kigyoCode2
  AND 有休管理設定ﾌﾗｸﾞ > 0
  AND NOT EXISTS (
    SELECT *
    FROM [M_店舗詳細] WITH (NOLOCK)
      LEFT JOIN [M_企業修正] WITH (NOLOCK)
        ON [M_企業修正].[企業CD] = [M_店舗詳細].[企業CD]
    WHERE [M_店舗詳細].[企業CD] = FC判定用店舗.[企業CD]
      AND [M_店舗詳細].[店舗CD] = FC判定用店舗.[店舗CD]
      AND CASE WHEN [M_店舗詳細].[ASPITﾃﾞｰﾀ終了日付] < '9999/99/99'
	    THEN CONVERT(VARCHAR, DATEADD(MONTH, [M_企業修正].[終了店舗表示期間] , [M_店舗詳細].[ASPITﾃﾞｰﾀ終了日付] ), 111)
        ELSE '9999/99/99'
        END < CONVERT(VARCHAR, '2024/03/28', 111) --システム日付
  )
SQL;
        $aspitSession = $this->getAspitSession();
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        $stmt->bindIntValue('kigyoCode2', $aspitSession->workComCode());

        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * [L_アップロードログF_社員有休] の取得処理。
     *
     *
     * @param int $limitCount 抽出件数
     * @return array [L_アップロードログF_社員有休]の２次元配列
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectUploadHistory(int $limitCount): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT TOP 30
 [処理ID]
,[実行日時]
,[実行ユーザID]
,[処理ステータス]
,[対象件数]
,[処理件数]
,[エラー件数]
,[アップロードファイルパス]
,[バックアップファイルパス]
,[エラーファイルパス]
 FROM [L_アップロードログF_社員有休] AS ログ WITH(NOLOCK)
 WHERE ログ.[企業CD] = :kigyoCode
 AND ログ.[店舗CD] = :tenpoCode
 AND ログ.[利用者区分] = :logonUserType
 AND ログ.[実行日時] > :fromDateTime
 ORDER BY ログ.[実行日時] DESC
SQL;
        $aspitSession = $this->getAspitSession();
        $sql = str_replace('TOP 30', "TOP $limitCount", $sql);
        if ($aspitSession->logonUserType() === UserType::ASPIT) {
            //管理者ユーザは一般ユーザの履歴を参照可能
            $sql = str_replace('AND ログ.[利用者区分] = :logonUserType', '', $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        $stmt->bindIntValue('tenpoCode', $aspitSession->workBrcCode());
        $stmt->bindStrValue('fromDateTime', DateTimeUtility::modifySameDay('now', '-2 years')->format(DateTimeUtility::DATE_TIME));

        if ($aspitSession->logonUserType() !== UserType::ASPIT) {
            $stmt->bindIntValue('logonUserType', $aspitSession->logonUserType());
        }
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * [L_アップロードログF_社員有休].[バックアップファイルパス]、[L_アップロードログF_社員有休].[エラーファイルパス]のレコード取得処理。
     * 指定のダウンロードファイルに関する情報を取得する。
     *
     * @param string $shoriId [L_アップロードログF_社員有休].[処理ID]
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDownloadFileInfo(string $shoriId): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
バックアップファイルパス
,エラーファイルパス
FROM L_アップロードログF_社員有休 WITH(NOLOCK)
WHERE 処理ID = :shoriId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            return [];
        }
    }

}
