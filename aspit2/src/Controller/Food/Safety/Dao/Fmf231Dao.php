<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Safety\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;


/**
 * 「取引先連絡先登録/更新」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 23.8.13  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 中間
 */
class Fmf231Dao extends BaseAspitFoodDao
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

    //region index

    /**
     * 仕入先情報の取得処理。
     *
     * @param string $torihikisakiCode 仕入先CD
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコード無し時
     */
    public function getShiiresakiInfo(string $torihikisakiCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [所在地郵便番号]
 ,[所在地1]
 ,[電話番号]
 FROM [M_仕入先] WITH(NOLOCK)
 WHERE [仕入先CD] = :torihikisakiCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('torihikisakiCode', $torihikisakiCode);
        //１次元配列取得用
        return $stmt->selectFirstRow();
    }

    /**
     * メーカー情報の取得処理。
     *
     * @param string $torihikisakiCode ASPITﾒｰｶｰCD
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコード無し時
     */
    public function getMakerInfo(string $torihikisakiCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [所在地郵便番号]
 ,[所在地1]
 ,[電話番号]
 FROM [M_ﾒｰｶｰ] WITH(NOLOCK)
 WHERE [ASPITﾒｰｶｰCD] = :torihikisakiCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('torihikisakiCode', $torihikisakiCode);
        //１次元配列取得用
        return $stmt->selectFirstRow();
    }

    /**
     * [M_取引先連絡先] の取得処理（対象明細の詳細）。
     *
     * @param string $torihikisakiCode 取引先CD
     * @param string $contactCode      連絡先CD
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコード無し時
     */
    public function selectContactMaster(string $torihikisakiCode, string $contactCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [取引先CD]
 ,[連絡先CD]
 ,[担当者名]
 ,[M_取引先連絡先].[所在地郵便番号]
 ,[所在地]
 ,[M_取引先連絡先].[電話番号]
 ,[担当者メールアドレス]
 ,[M_仕入先].[仕入先名称] AS [取引先名称]
 FROM [M_取引先連絡先] WITH(NOLOCK)
 JOIN [M_仕入先] ON [M_取引先連絡先].[取引先CD] = [M_仕入先].[仕入先CD]
 WHERE [利用者区分] = :userType
 AND [企業CD] = :kigyoCode
 AND [取引先CD] = :torihikisakiCode
 AND [連絡先CD] = :contactCode
SQL;
        $aspitSession = $this->getAspitSession();

        // 仕入先ログオン時、ﾒｰｶｰ名取得に変更
        if ($aspitSession->workUserType() === "2") {
            $sql = str_replace(',[M_仕入先].[仕入先名称] AS [取引先名称]', ',[M_ﾒｰｶｰ].[ﾒｰｶｰ名称] AS [取引先名称]', $sql);
            $sql = str_replace('JOIN [M_仕入先] ON [M_取引先連絡先].[取引先CD] = [M_仕入先].[仕入先CD]', 'JOIN [M_ﾒｰｶｰ] ON [M_取引先連絡先].[取引先CD] = [M_ﾒｰｶｰ].[ASPITﾒｰｶｰCD]', $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('userType', $aspitSession->workUserType());
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        $stmt->bindIntValue('torihikisakiCode', $torihikisakiCode);
        $stmt->bindStrValue('contactCode', $contactCode);
        //１次元配列取得用
        return $stmt->selectFirstRow();
    }
    //endregion

    //region updateメソッド

    /**
     * [M_取引先連絡先]のレコード更新処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateRecord(array $requestData): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [M_取引先連絡先] SET
 [担当者名] = :tantoshaName
,[所在地郵便番号] = :postalCode
,[所在地] = :location
,[電話番号] = :phoneNumber
,[担当者メールアドレス] = :mailAddress
 WHERE [利用者区分] = :userType
 AND [企業CD] = :kigyoCode
 AND [取引先CD] = :torihikisakiCode
 AND [連絡先CD] = :contactCode
SQL;
        $aspitSession = $this->getAspitSession();

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('userType', $aspitSession->workUserType());
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        $stmt->bindIntValue('torihikisakiCode', $requestData['torihikisakiCode']);
        $stmt->bindIntValue('contactCode', $requestData['contactCode']);
        $stmt->bindStrValue('tantoshaName', $requestData['tantoshaName']);
        $stmt->bindStrValue('postalCode', $requestData['postalCode']);
        $stmt->bindStrValue('location', $requestData['location']);
        $stmt->bindStrValue('phoneNumber', $requestData['phoneNumber']);
        $stmt->bindStrValue('mailAddress', $requestData['mailAddress']);
        //更新処理
        return $stmt->executeSql();
    }

    //endregion

    //region deleteメソッド
    /**
     * 削除可否判定。
     * @param array $requestData 画面からのリクエストデータ
     * @return bool
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function checkDeleteRecord(array $requestData): bool
    {
        //SQL構築(件数取得)
        $sql = <<<SQL
 SELECT *
 FROM [FD_ﾒｰﾙ送信ﾘｽﾄ] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode0
 AND [業者CD] = :torihikisakiCode0
 AND [送信ﾌﾗｸﾞ] = 0
 AND NOT EXISTS (
 SELECT *
 FROM [M_取引先連絡先] WITH(NOLOCK)
 WHERE [利用者区分] = :userType
 AND [企業CD] = :kigyoCode1
 AND [取引先CD] = :torihikisakiCode1
 AND [連絡先CD] <> :contactCode
 )
SQL;
        // 仕入先ログインの場合に条件変更
        $aspitSession = $this->getAspitSession();

        if ($aspitSession->workUserType() === UserType::SHIIRE) {
            $sql = str_replace('[FD_ﾒｰﾙ送信ﾘｽﾄ]', '[FD_ﾒｰﾙ送信ﾘｽﾄ_仕入先]', $sql);
            $sql = str_replace('[企業CD] = :kigyoCode0', '[業者CD] = :kigyoCode0', $sql);
            $sql = str_replace('[業者CD] = :torihikisakiCode0', '[ﾒｰｶｰCD] = :torihikisakiCode0', $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('userType', $aspitSession->workUserType());
        $stmt->bindIntValue('kigyoCode0', $aspitSession->workComCode());
        $stmt->bindIntValue('kigyoCode1', $aspitSession->workComCode());
        $stmt->bindIntValue('torihikisakiCode0', $requestData['torihikisakiCode']);
        $stmt->bindIntValue('torihikisakiCode1', $requestData['torihikisakiCode']);
        $stmt->bindIntValue('contactCode', $requestData['contactCode']);
        return $stmt->selectExistData();
    }


    /**
     * [M_取引先連絡先]のレコード削除処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteRecord(array $requestData): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [M_取引先連絡先]
 WHERE [利用者区分] = :userType
 AND [企業CD] = :kigyoCode
 AND [取引先CD] = :torihikisakiCode
 AND [連絡先CD] = :contactCode
SQL;
        $aspitSession = $this->getAspitSession();

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('userType', $aspitSession->workUserType());
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        $stmt->bindIntValue('torihikisakiCode', $requestData['torihikisakiCode']);
        $stmt->bindIntValue('contactCode', $requestData['contactCode']);

        //削除処理
        return $stmt->executeSql();
    }
    //endregion

    //region insertメソッド
    /**
     * 連絡先CD重複チェック。
     * @param array $requestData 画面からのリクエストデータ
     * @return bool
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function checkContactCodeExist(array $requestData): bool
    {
        //SQL構築(件数取得)
        $sql = <<<SQL
 SELECT *
 FROM [M_取引先連絡先] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
 AND [利用者区分] = :userType
 AND [取引先CD] = :torihikisakiCode
 AND [連絡先CD] = :contactCode
SQL;
        // 仕入先ログインの場合に条件変更
        $aspitSession = $this->getAspitSession();

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('userType', $aspitSession->workUserType());
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        $stmt->bindIntValue('torihikisakiCode', $requestData['torihikisakiCode']);
        $stmt->bindIntValue('contactCode', $requestData['contactCode']);
        return $stmt->selectExistData();
    }

    /**
     * [M_取引先連絡先]のレコード登録処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertRecord(array $requestData): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [M_取引先連絡先]
([利用者区分]
,[企業CD]
,[取引先CD]
,[連絡先CD]
,[担当者名]
,[所在地郵便番号]
,[所在地]
,[電話番号]
,[担当者メールアドレス]
)
 VALUES
(:userType
,:kigyoCode
,:torihikisakiCode
,:contactCode
,:tantoshaName
,:postalCode
,:location
,:phoneNumber
,:mailAddress
);
SQL;

        $aspitSession = $this->getAspitSession();

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('userType', $aspitSession->workUserType());
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        $stmt->bindIntValue('torihikisakiCode', $requestData['torihikisakiCode']);
        $stmt->bindIntValue('contactCode', $requestData['contactCode']);
        $stmt->bindStrValue('tantoshaName', $requestData['tantoshaName']);
        $stmt->bindStrValue('postalCode', $requestData['postalCode']);
        $stmt->bindStrValue('location', $requestData['location']);
        $stmt->bindStrValue('phoneNumber', $requestData['phoneNumber']);
        $stmt->bindStrValue('mailAddress', $requestData['mailAddress']);
        //登録処理
        return $stmt->executeSql();
    }
    //endregion
}
