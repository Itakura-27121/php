<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Api\Dao;

use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Enum\ConnectionNo;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Utility\DateTimeUtility;

/**
 * 顔認証で使用するAIZE連携用のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 22.6.7' V2A9-196 (株)トリプルアイズ顔認証システム連携機能追加 by 吉村
 * @version  Rev 24.7.31  V2A9-1030 タイムレコーダー打刻処理の改修の件（s-1321） by 白水
 */
class AizeDao extends BaseAspitFoodDao
{
    //region 定数
    /** @var int 処理区分：マスタ顔画像登録 */
    public const EXEC_KUBUN_INSERT = 1;
    /** @var int 処理区分：マスタ顔画像削除 */
    public const EXEC_KUBUN_DELETE = 2;
    /** @var int 処理ステータス：正常終了 */
    public const EXEC_STATUS_SUCCESS = 100;
    /** @var int 処理ステータス：異常終了 */
    public const EXEC_STATUS_FAILED = 999;
    //endregion

    /**
     * コンストラクタ。
     *
     * @param AspitItem $info Aspit基盤情報。
     */
    public function __construct(AspitItem $info)
    {
        parent::__construct($info, ConnectionNo::KINTAI);
    }

    /**
     * [M_ユーザ別画面別帳票表示設定]のレコード取得処理。
     * @param string $kigyoCode 企業CD
     * @return array [M_ユーザ別画面別帳票表示設定]のレコードデータ
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコードなしの場合
     */
    public function selectAizeApiData(string $kigyoCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [企業CD]
,[ApiKey]
,[最大パターン登録数]
 FROM [MNT_AIZE_API管理] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        //１行を[項目名 => 値]形式の１次元配列で読み込む
        return $stmt->selectFirstRow();
    }

    /**
     * [M_マスタ顔画像]からの[社員CD]取得処理
     *
     * @param string $kigyoCode 企業CD
     * @param string $shainCode 社員CD
     * @param string $personId  person_id
     * @param string $tenpoCode 店舗CD
     * @param string $today     日付
     * @return string 社員CD
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコードなしの場合
     */
    public function selectShainCodeFromMasterFaceImages(string $kigyoCode, string $shainCode, string $personId, string $tenpoCode, string $today): string
    {
        //SQL構築
        if ($shainCode) {
            $sql = <<<SQL
SELECT
 [社員CD]
 FROM [M_マスタ顔画像] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
 AND [person_id] = :personId
 AND [社員CD] = :shainCode
SQL;
        } else {
            //M_マスタ顔画像から従業員が存在している社員CDを抽出
            $sql = <<<SQL
SELECT
  M_マスタ顔画像.社員CD
 FROM
 (
    SELECT DISTINCT
      M_社員.*
    FROM
    [M_社員] AS M_社員 WITH (NOLOCK)
      INNER JOIN [TMP_店舗別勤怠基本] AS TMP_店舗別勤怠基本 WITH (NOLOCK)
        ON M_社員.企業CD = TMP_店舗別勤怠基本.企業CD
            AND CASE
          WHEN M_社員.新店舗開始日 > :today_1
            THEN M_社員.店舗CD
          ELSE M_社員.新店舗CD
          END = TMP_店舗別勤怠基本.店舗CD
      LEFT JOIN (
                SELECT
          M_社員.企業CD
          , M_従業員別応援先店舗.応援先店舗CD AS 応援先店舗CD
          , M_社員.社員CD
          , M_社員.店舗CD
          , M_社員.新店舗CD
          , M_社員.新店舗開始日
          , M_従業員別応援先店舗.応援交通費 AS 応援交通費
          , M_従業員別応援先店舗.交通費支払元 AS 交通費支払元
        FROM
        [M_社員] AS M_社員 WITH (NOLOCK)
          LEFT JOIN [M_従業員別応援先店舗] AS M_従業員別応援先店舗 WITH (NOLOCK)
            ON M_社員.企業CD = M_従業員別応援先店舗.企業CD
            AND M_社員.社員CD = M_従業員別応援先店舗.社員CD
        WHERE
          M_社員.企業CD = :kigyoCode_prefix_0
            AND M_社員.応援区分 = 1
            AND M_従業員別応援先店舗.企業CD IS NOT NULL
        UNION
        SELECT
          M_社員.企業CD
          , M_店舗別応援先店舗.応援先店舗CD AS 応援先店舗CD
          , M_社員.社員CD
          , M_社員.店舗CD
          , M_社員.新店舗CD
          , M_社員.新店舗開始日
          , M_店舗別応援先店舗.応援交通費 AS 応援交通費
          , M_店舗別応援先店舗.交通費支払元 AS 交通費支払元
        FROM
        [M_社員] AS M_社員 WITH (NOLOCK)
          LEFT JOIN [M_店舗別応援先店舗] AS M_店舗別応援先店舗 WITH (NOLOCK)
            ON M_社員.企業CD = M_店舗別応援先店舗.企業CD
            AND CASE
              WHEN M_社員.新店舗開始日 > :targetDate_prefix_0
                THEN M_社員.店舗CD
              ELSE M_社員.新店舗CD
              END = M_店舗別応援先店舗.店舗CD
        WHERE
          M_社員.企業CD = :kigyoCode_prefix_1
            AND M_社員.応援区分 = 1
            AND M_店舗別応援先店舗.企業CD IS NOT NULL
            AND NOT EXISTS (
                SELECT
                *
                FROM
                [M_従業員別応援先店舗] WITH (NOLOCK)
            WHERE
              M_社員.企業CD = M_従業員別応援先店舗.企業CD
              AND M_社員.社員CD = M_従業員別応援先店舗.社員CD
          )
        UNION
        SELECT DISTINCT
          TMP_応援先設定.企業CD
          , TMP_応援先設定.応援先店舗CD
          , TMP_応援先設定.社員CD
          , TMP_応援先設定.店舗CD
          , TMP_応援先設定.新店舗CD
          , TMP_応援先設定.新店舗開始日
          , TMP_応援先設定.応援交通費
          , TMP_応援先設定.交通費支払元
        FROM
        (
            SELECT
              M_社員.企業CD
              , M_店舗.店舗CD AS 応援先店舗CD
              , M_社員.社員CD
              , M_社員.店舗CD
              , M_社員.新店舗CD
              , M_社員.新店舗開始日
              , 0 AS 応援交通費
              , ISNULL(TMP_店舗別勤怠基本.交通費支払元, 0) AS 交通費支払元
            FROM
            [M_店舗] AS M_店舗 WITH (NOLOCK)
              INNER JOIN [M_社員] AS M_社員 WITH (NOLOCK)
                ON M_店舗.企業CD = M_社員.企業CD
              LEFT JOIN [M_従業員別応援先店舗] AS M_従業員別応援先店舗 WITH (NOLOCK)
                ON M_店舗.企業CD = M_従業員別応援先店舗.企業CD
            AND M_社員.社員CD = M_従業員別応援先店舗.社員CD
              LEFT JOIN [M_店舗別応援先店舗] AS M_店舗別応援先店舗 WITH (NOLOCK)
                ON M_社員.企業CD = M_店舗別応援先店舗.企業CD
            AND CASE
                  WHEN M_社員.新店舗開始日 > :targetDate_prefix_1
                    THEN M_社員.店舗CD
                  ELSE M_社員.新店舗CD
                  END = M_店舗別応援先店舗.店舗CD
              LEFT JOIN TMP_店舗別勤怠基本 WITH (NOLOCK)
                ON TMP_店舗別勤怠基本.企業CD = M_店舗.企業CD
            AND TMP_店舗別勤怠基本.店舗CD = CASE
                  WHEN M_社員.新店舗開始日 > :targetDate_prefix_2
                    THEN M_社員.店舗CD
                  ELSE M_社員.新店舗CD
                  END
            WHERE
              M_店舗.企業CD = :kigyoCode_prefix_2
            AND (
            (
                M_社員.応援区分 = 1
                AND M_従業員別応援先店舗.企業CD IS NULL
            AND M_店舗別応援先店舗.企業CD IS NULL
                )
                OR (
                  CASE
                    WHEN M_社員.新店舗開始日 > :targetDate_prefix_3
                      THEN M_社員.店舗CD
                    ELSE M_社員.新店舗CD
                    END = M_店舗.店舗CD
                )
              )
          ) TMP_応援先設定
        WHERE
          NOT EXISTS (
                SELECT
                *
                FROM
              M_店舗別応援先店舗 WITH (NOLOCK)
            WHERE
              M_店舗別応援先店舗.企業CD = TMP_応援先設定.企業CD
              AND M_店舗別応援先店舗.店舗CD = CASE
                WHEN TMP_応援先設定.新店舗開始日 <= :targetDate_prefix_4
                  THEN TMP_応援先設定.新店舗CD
                ELSE TMP_応援先設定.店舗CD
                END
                AND M_店舗別応援先店舗.応援先店舗CD = TMP_応援先設定.応援先店舗CD
          )
          AND NOT EXISTS (
                SELECT
                *
                FROM
              M_従業員別応援先店舗 WITH (NOLOCK)
              INNER JOIN M_社員 WITH (NOLOCK)
                ON M_従業員別応援先店舗.企業CD = M_社員.企業CD
            WHERE
              M_従業員別応援先店舗.企業CD = TMP_応援先設定.企業CD
              AND M_従業員別応援先店舗.社員CD = TMP_応援先設定.社員CD
              AND M_従業員別応援先店舗.応援先店舗CD = TMP_応援先設定.応援先店舗CD
          )
      ) AS 従業員別応援先店舗
        ON M_社員.企業CD = 従業員別応援先店舗.企業CD
            AND M_社員.社員CD = 従業員別応援先店舗.社員CD
    WHERE
      M_社員.企業CD = :kigyoCode_1
            AND DATEADD(
                DAY
                , - 1 * TMP_店舗別勤怠基本.入社前猶予期間
                , CONVERT(DATETIME, M_社員.入社年月日, 120)
            ) <= CONVERT(DATETIME, :today_2, 120)
      AND (
        CASE
          WHEN (
              ISNULL(M_社員.退社年月日, '') = ''
              OR M_社員.退社年月日 = '9999/99/99'
          )
            THEN CONVERT(DATETIME, :today_3, 120)
          ELSE DATEADD(
                DAY
                , TMP_店舗別勤怠基本.退社後猶予期間
                , CONVERT(DATETIME, M_社員.退社年月日, 120)
            )
          END >= CONVERT(DATETIME, :today_4, 120)
      )
      AND (
        CASE
          WHEN M_社員.新店舗開始日 > :today_5
            THEN M_社員.店舗CD
          ELSE M_社員.新店舗CD
          END = :tenpoCode_1
            OR (
                M_社員.応援区分 = 1
                AND :tenpoCode_2 IN (ISNULL(従業員別応援先店舗.応援先店舗CD, :tenpoCode_3))
        )
      )
 ) AS M_社員
 INNER JOIN M_マスタ顔画像
   ON M_社員.企業CD = M_マスタ顔画像.企業CD
   AND M_社員.社員CD = M_マスタ顔画像.社員CD
 WHERE
 [M_マスタ顔画像].[企業CD] = :kigyoCode_2
 AND [M_マスタ顔画像].[person_id] = :personId
SQL;
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);

        if ($shainCode) {
            $stmt->bindIntValue('kigyoCode', $kigyoCode);
            $stmt->bindIntValue('shainCode', $shainCode);
        } else {
            $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
            $stmt->bindIntValue('kigyoCode_2', $kigyoCode);
            $stmt->bindIntValue('tenpoCode_1', $tenpoCode);
            $stmt->bindIntValue('tenpoCode_2', $tenpoCode);
            $stmt->bindIntValue('tenpoCode_3', $tenpoCode);
            $stmt->bindStrValue('today_1', $today);
            $stmt->bindStrValue('today_2', $today);
            $stmt->bindStrValue('today_3', $today);
            $stmt->bindStrValue('today_4', $today);
            $stmt->bindStrValue('today_5', $today);

            $stmt->bindStrValue("targetDate_prefix_0", $today);
            $stmt->bindStrValue("targetDate_prefix_1", $today);
            $stmt->bindStrValue("targetDate_prefix_2", $today);
            $stmt->bindStrValue("targetDate_prefix_3", $today);
            $stmt->bindStrValue("targetDate_prefix_4", $today);
            $stmt->bindIntValue("kigyoCode_prefix_0", $kigyoCode);
            $stmt->bindIntValue("kigyoCode_prefix_1", $kigyoCode);
            $stmt->bindIntValue("kigyoCode_prefix_2", $kigyoCode);
        }
        $stmt->bindStrValue('personId', $personId);
        //単一項目取得
        return $stmt->selectFirstData();
    }

    /**
     * [M_マスタ顔画像].[パターンID]のリスト取得処理。
     *
     * @param string $kigyoCode 企業CD
     * @param string $shainCode 社員CD
     * @return array パターンIDリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPatternIdList(string $kigyoCode, string $shainCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [パターンID]
 FROM [M_マスタ顔画像] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
 AND [社員CD] = :shainCode
 ORDER BY [パターンID]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('shainCode', $shainCode);
        //単一項目取得
        return $stmt->selectFirstCol();
    }

    /**
     * [M_マスタ顔画像].[person_id]の取得処理。
     *
     * @param string $kigyoCode 企業CD
     * @param string $shainCode 社員CD
     * @param string $patternId パターンID
     * @return string person_id
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコードなしの場合
     */
    public function selectPersonId(string $kigyoCode, string $shainCode, string $patternId): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [person_id]
 FROM [M_マスタ顔画像] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
 AND [社員CD] = :shainCode
 AND [パターンID] = :patternId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('shainCode', $shainCode);
        $stmt->bindIntValue('patternId', $patternId);
        //単一項目取得
        return $stmt->selectFirstData();
    }

    /**
     * [M_マスタ顔画像]への登録処理。
     *
     * @param string $kigyoCode 企業CD
     * @param string $shainCode 社員CD
     * @param int    $patternId パターンID
     * @param string $personId  person_id
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertMasterFaceImages(string $kigyoCode, string $shainCode, int $patternId, string $personId): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [M_マスタ顔画像] (
 [企業CD]
,[社員CD]
,[パターンID]
,[person_id]
) VALUES (
 :kigyoCode
,:shainCode
,:patternId
,:personId
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('shainCode', $shainCode);
        $stmt->bindIntValue('patternId', $patternId);
        $stmt->bindStrValue('personId', $personId);
        //INSERT実行
        return $stmt->executeSql();
    }

    /**
     * [M_マスタ顔画像]のレコード削除処理。
     *
     * @param string $kigyoCode 企業CD
     * @param string $shainCode 社員CD
     * @param int    $patternId パターンID
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteMasterFaceImages(string $kigyoCode, string $shainCode, int $patternId): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [M_マスタ顔画像]
 WHERE [企業CD] = :kigyoCode
 AND [社員CD] = :shainCode
 AND [パターンID] = :patternId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('shainCode', $shainCode);
        $stmt->bindIntValue('patternId', $patternId);
        //DELETE実行
        return $stmt->executeSql();
    }

    /**
     * [L_マスタ顔画像変更履歴]への登録処理。
     *
     * @param string $kigyoCode 企業CD
     * @param string $shainCode 社員CD
     * @param int    $patternId パターンID
     * @param int    $execKubun 処理区分
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertLMasterFaceImageChangeHistory(string $kigyoCode, string $shainCode, int $patternId, int $execKubun): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [L_マスタ顔画像変更履歴]
([企業CD]
,[社員CD]
,[パターンID]
,[変更日時]
,[変更区分]
,[変更ユーザID])
VALUES
(:kigyoCode
,:shainCode
,:patternId
,FORMAT(GETDATE(), 'yyyy/MM/dd HH:mm:ss')
,:execKubun
,:userId
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('shainCode', $shainCode);
        $stmt->bindIntValue('patternId', $patternId);
        $stmt->bindIntValue('execKubun', $execKubun);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        //DELETE実行
        return $stmt->executeSql();
    }

    /**
     * [L_認証時顔画像].[identification_id]の取得処理。
     *
     * @param string $kigyoCode              企業CD
     * @param string $shainCode              社員CD
     * @param string $identificationDateTime 認証日時
     * @return string identification_id
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコードなしの場合
     */
    public function selectIdentificationId(string $kigyoCode, string $shainCode, string $identificationDateTime): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [identification_id]
 FROM [L_認証時顔画像] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
 AND [社員CD] = :shainCode
 AND [認証日時] = :identificationDateTime
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('shainCode', $shainCode);
        $stmt->bindStrValue('identificationDateTime', $identificationDateTime);
        //単一項目取得
        return $stmt->selectFirstData();
    }

    /**
     * [L_認証時顔画像]への登録処理。
     *
     * @param string $kigyoCode        企業CD
     * @param string $shainCode        社員CD
     * @param string $identificationId identification_id
     * @param bool   $identifyFlag     認証成否
     * @return void
     */
    public function insertLIdentifyFaceImage(string $kigyoCode, string $shainCode, string $identificationId, bool $identifyFlag)
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [L_認証時顔画像] (
 [企業CD]
,[社員CD]
,[認証日時]
,[identification_id]
,[認証成否フラグ]
) VALUES (
 :kigyoCode
,:shainCode
,:nowTime
,:identificationId
,:identifyFlag
)
SQL;
        try {
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $kigyoCode);
            $stmt->bindIntValue('shainCode', $shainCode ?: 0);
            $stmt->bindStrValue('nowTime', date_create_immutable()->format(DateTimeUtility::DATE_TIME_MS));
            $stmt->bindStrValue('identificationId', $identificationId);
            $stmt->bindIntValue('identifyFlag', $identifyFlag ? 1 : 0);
            //INSERT実行
            $stmt->executeSql();
        } catch (AspitDatabaseException $ignore) {
        }
    }

    /**
     * [L_AIZE_API処理ログF]の登録処理。
     *
     * @param int    $execKubun 処理区分
     * @param string $kigyoCode 企業CD
     * @param string $shainCode 社員CD
     * @return string 処理ID
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertLAizeApiCallLog(int $execKubun, string $kigyoCode, string $shainCode): string
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [L_AIZE_API処理ログF] (
 [処理区分]
,[企業CD]
,[社員CD]
,[処理開始日時]
) VALUES (
 :execKubun
,:kigyoCode
,:shainCode
,:nowTime
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('execKubun', $execKubun);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('shainCode', $shainCode);
        $stmt->bindStrValue('nowTime', date_create_immutable()->format(DateTimeUtility::DATE_TIME));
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
     * [L_AIZE_API処理ログF]の更新処理。
     *
     * @param string $execId       処理ID
     * @param int    $execStatus   処理ステータス
     * @param string $personId     person_id
     * @param string $errorCode    エラーコード
     * @param string $errorMessage エラーメッセージ
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateLAizeApiCallLog(string $execId, int $execStatus, string $personId, string $errorCode = '', string $errorMessage = ''): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [L_AIZE_API処理ログF] SET
 [処理ステータス] = :execStatus
,[person_id] = :personId
,[処理完了日時] = :nowTime
,[エラーコード] = :errorCode
,[エラーメッセージ] = :errorMessage
 WHERE [処理ID] = :execId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('execId', $execId);
        $stmt->bindIntValue('execStatus', $execStatus);
        $stmt->bindStrValue('personId', $personId);
        $stmt->bindStrValue('nowTime', date_create_immutable()->format(DateTimeUtility::DATE_TIME));
        $stmt->bindStrValue('errorCode', $errorCode);
        $stmt->bindStrValue('errorMessage', $errorMessage);
        //UPDATE実行
        return $stmt->executeSql();
    }
}
