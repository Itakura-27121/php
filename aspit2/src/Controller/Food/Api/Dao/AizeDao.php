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
     * @return string 社員CD
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコードなしの場合
     */
    public function selectShainCodeFromMasterFaceImages(string $kigyoCode, string $shainCode, string $personId): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [社員CD]
 FROM [M_マスタ顔画像] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
 AND [person_id] = :personId
SQL;
        if ($shainCode) {
            $sql .= ' AND [社員CD] = :shainCode';
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        if ($shainCode) {
            $stmt->bindIntValue('shainCode', $shainCode);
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
