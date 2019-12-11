<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Safety\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;


/**
 * 「商品情報アップロード比較確認」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 19.12.10 No.19_040  食の安心項目アップロード(s-980) 新規作成 by 川村
 */
class Fmf200Dao extends BaseAspitFoodDao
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

    //region index等での利用を想定したサンプルメソッド群

    /**
     * [L_商品情報UL履歴]の取得処理
     *
     * @param array $requestData 元画面引継値
     * @return array
     * @throws AspitDatabaseException
     */
    public function selectLShohinInfoUploadHistory(array $requestData): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [アップロード日時]
,[確認フラグ]
,CASE [確認フラグ] WHEN 0 THEN N'未' WHEN 1 THEN N'済' END AS 確認状況
,[確認日時]
,[確認ユーザID]
,[商品情報取込結果]
,[ITF情報取込結果]
,[内訳情報取込結果]
,[画像情報取込結果]
FROM [L_商品情報UL履歴] WITH(NOLOCK)
WHERE [処理ID] = :shoriId
  AND [企業区分] = :userType
  AND [企業CD] = :kigyoCode
  AND [メーカーコード] = :makerCode
  AND [メーカープライベートコード] = :makerPrivateCode
  AND [共通商品コード] = :commonShohinCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $requestData['shoriId']);
        $stmt->bindIntValue('userType', $this->getAspitSession()->workUserType());
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('makerCode', $requestData['makerCode']);
        $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
        $stmt->bindStrValue('commonShohinCode', $requestData['commonShohinCode']);
        //SQL実行
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //対象データ無し
            return [];
        }

    }

    /**
     * TODO;商品情報の取得
     */

    /**
     * TODO;ITF情報の取得
     */

    /**
     * TODO;内訳情報の取得
     */

    /**
     * TODO;画像情報の取得
     */

    //endregion

    //region updateメソッドでの利用を想定したサンプルメソッド

    /**
     * [L_商品情報UL履歴]の確認フラグ更新処理。
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $updateDateTime [L_商品情報UL履歴].[更新日付]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateRecord(array $requestData, string $updateDateTime)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [L_商品情報UL履歴] SET
 [確認フラグ] = 1
,[確認日時] = :updateDateTime_1
,[確認ユーザID] = :userId_1
,[ﾕｰｻﾞID] = :userId_2
,[更新日付] = :updateDateTime_2
WHERE [処理ID] = :shoriId
  AND [企業区分] = :userType
  AND [企業CD] = :kigyoCode
  AND [メーカーコード] = :makerCode
  AND [メーカープライベートコード] = :makerPrivateCode
  AND [共通商品コード] = :commonShohinCode
  AND [確認フラグ] = 0
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('updateDateTime_1', $updateDateTime);
        $stmt->bindStrValue('updateDateTime_2', $updateDateTime);
        $stmt->bindStrValue('userId_1', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('userId_2', $this->getAspitSession()->logonUserId());
        $stmt->bindIntValue('shoriId', $requestData['shoriId']);
        $stmt->bindIntValue('userType', $this->getAspitSession()->workUserType());
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('makerCode', $requestData['makerCode']);
        $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
        $stmt->bindStrValue('commonShohinCode', $requestData['commonShohinCode']);
        //更新処理
        return $stmt->executeSql();
    }

    //endregion
}
