<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Api\Dao;

use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Enum\ConnectionNo;
use App\Common\Exception\AspitDatabaseException;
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
     * @param array  $requestData リクエストデータ
     * @param string $personId    AIZE APIから取得したperson_id
     * @return string 社員CD
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコードなしの場合
     */
    public function selectShainCodeByMasterFaceImages(array $requestData, string $personId): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [社員CD]
 FROM [M_マスタ顔画像] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
 AND [person_id] = :personId
SQL;
        if ($requestData['shainCode']) {
            $sql .= ' AND [社員CD] = :shainCode';
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $requestData['kigyoCode']);
        if ($requestData['shainCode']) {
            $stmt->bindIntValue('shainCode', $requestData['shainCode']);
        }
        $stmt->bindStrValue('personId', $personId);
        //単一項目取得
        return $stmt->selectFirstData();
    }

    /**
     * [L_認証時顔画像]への登録処理。
     *
     * @param string $kigyoCode        企業CD
     * @param string $shainCode        社員CD
     * @param string $identificationId identification_id
     * @return void
     */
    public function insertLIdentifyFaceImage(string $kigyoCode, string $shainCode, string $identificationId)
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [L_認証時顔画像] (
 [企業CD]
,[社員CD]
,[認証日時]
,[identification_id]
) VALUES (
 :kigyoCode
,:shainCode
,:nowTime
,:identificationId
)
SQL;
        try {
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $kigyoCode);
            $stmt->bindIntValue('shainCode', $shainCode ?: 0);
            $stmt->bindStrValue('nowTime', date_create_immutable()->format(DateTimeUtility::DATE_TIME_MS));
            $stmt->bindStrValue('personId', $identificationId);
            //更新系SQL実行
            $stmt->executeSql();
        } catch (AspitDatabaseException $ignore) {
        }
    }

}
