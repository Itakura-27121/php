<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Safety\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;


/**
 * 「仕入先自社管理食材マスタ」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 23.6.26  V2A9-98 食の安心情報サービス リニューアル 新規作成 by 村山
 */
class Fmf220Dao extends BaseAspitFoodDao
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

    //region 食の安心機能使用区分の取得処理

    /**
     * 食の安心機能使用区分の取得処理。
     *
     * @return string 食の安心機能使用区分 1: 使用する 0: 使用しない
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectFDBKubun(): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT [M_仕入先].[FDB使用区分]
FROM [M_仕入先] WITH(NOLOCK)
WHERE [M_仕入先].[仕入先CD] = :shiiresakiCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $this->getAspitSession()->workComCode());

        try {
            //単一項目取得
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }
    //endregion

    //region 食材取得処理

    /**
     * [M_仕入先自社管理食材]の取得処理。
     * @param array $requestData 画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectShokuzaiData(array $requestData): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
    [M_仕入先自社管理食材].[自社管理食材CD]
    , [食材名称]
    , [食材ｶﾅ名称]
    , [規格]
    , [規格ｶﾅ名称]
    , [取扱開始日]
    , CASE WHEN [取扱終了日] = '9999/99/99' THEN '' ELSE [取扱終了日] END AS [取扱終了日]
    , [商品情報管理区分]
    , [温度帯]
    , [JANCD]
    , [添付ﾌｧｲﾙID1]
    , ISNULL([添付ﾌｧｲﾙ1].[表示ファイル名],'') AS [添付ﾌｧｲﾙ名称1]
    , [添付ﾌｧｲﾙID2]
    , ISNULL([添付ﾌｧｲﾙ2].[表示ファイル名],'') AS [添付ﾌｧｲﾙ名称2]
    , [添付ﾌｧｲﾙID3]
    , ISNULL([添付ﾌｧｲﾙ3].[表示ファイル名],'') AS [添付ﾌｧｲﾙ名称3]
FROM
    [M_仕入先自社管理食材] WITH (NOLOCK)
    LEFT JOIN [M_食材添付ﾌｧｲﾙ] AS [添付ﾌｧｲﾙ1] WITH (NOLOCK)
        ON [添付ﾌｧｲﾙ1].[添付ファイルID] = [M_仕入先自社管理食材].[添付ﾌｧｲﾙID1]
    LEFT JOIN [M_食材添付ﾌｧｲﾙ] AS [添付ﾌｧｲﾙ2] WITH (NOLOCK)
        ON [添付ﾌｧｲﾙ2].[添付ファイルID] = [M_仕入先自社管理食材].[添付ﾌｧｲﾙID2]
    LEFT JOIN [M_食材添付ﾌｧｲﾙ] AS [添付ﾌｧｲﾙ3] WITH (NOLOCK)
        ON [添付ﾌｧｲﾙ3].[添付ファイルID] = [M_仕入先自社管理食材].[添付ﾌｧｲﾙID3]
WHERE
    [M_仕入先自社管理食材].[仕入先CD] = :shiiresakiCode
    AND [M_仕入先自社管理食材].[自社管理食材CD] = :jishaKanriShokuzaiCode
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('jishaKanriShokuzaiCode', $requestData['shokuzaiCode']);
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            return [];
        }
    }

    /**
     * FDB商品関連情報の取得処理。
     * @param array $requestData 画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectFDBItemRelationData(array $requestData): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
    [M_FDB商品関連_仕入先自社管理食材].[メーカーコード]
    , [M_FDB商品関連_仕入先自社管理食材].[メーカープライベートコード]
    , [M_FDB商品関連_仕入先自社管理食材].[共通商品コード]
    , [M_FDB商品関連_仕入先自社管理食材].[ITFコード]
    , [M_FDB商品関連_仕入先自社管理食材].[FDBFLG]
    , [M_FDB商品情報_商品基本他].[商品名・長] AS [商品名称]
FROM
    [M_FDB商品情報_商品基本他] WITH (NOLOCK)
    LEFT JOIN [M_FDB商品関連_仕入先自社管理食材] WITH (NOLOCK)
        ON [M_FDB商品情報_商品基本他].[業者CD] = CASE
            WHEN [M_FDB商品関連_仕入先自社管理食材].[FDBFLG] = 1
                THEN 0
            ELSE [M_FDB商品関連_仕入先自社管理食材].[仕入先CD]
            END
        AND [M_FDB商品情報_商品基本他].[メーカーコード] = [M_FDB商品関連_仕入先自社管理食材].[メーカーコード]
        AND [M_FDB商品情報_商品基本他].[メーカープライベートコード] = [M_FDB商品関連_仕入先自社管理食材].[メーカープライベートコード]
        AND [M_FDB商品情報_商品基本他].[共通商品コード] = [M_FDB商品関連_仕入先自社管理食材].[共通商品コード]
WHERE
    [M_FDB商品関連_仕入先自社管理食材].[仕入先CD] = :shiiresakiCode
    AND [M_FDB商品関連_仕入先自社管理食材].[自社管理食材CD] = :jishaKanriShokuzaiCode
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('jishaKanriShokuzaiCode', $requestData['shokuzaiCode']);
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            return [
                'メーカーコード' => '',
                'メーカープライベートコード' => '',
                '共通商品コード' => '' ,
                'ITFコード' => '',
                'FDBFLG' => '',
                '商品名称' => '',
            ];
        }
    }

    //endregion

    //region 食材コード重複確認

    /**
     * [M_仕入先自社管理食材]の食材存在チェック。
     * @param string $shokuzaiCode 自社管理食材コード
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectExistShokuzaiCode(string $shokuzaiCode): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
FROM
    [M_仕入先自社管理食材] WITH (NOLOCK)
WHERE
    [M_仕入先自社管理食材].[仕入先CD] = :shiiresakiCode
    AND [M_仕入先自社管理食材].[自社管理食材CD] = :jishaKanriShokuzaiCode
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('jishaKanriShokuzaiCode', $shokuzaiCode);
        return $stmt->selectExistData();
    }

    //endregion

    /**
     * 商品情報の事前削除・登録処理。
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $createDateTime 更新日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteInsertFDBItemRelationData(array $requestData, string $createDateTime): int
    {
        // 更新レコード数
        $count = 0;
        // 商品関連情報の事前削除
        $count += $this->deleteFDBItemRelationData($requestData);
        // 関連対象の商品が存在する場合は登録処理を行う
        if ($this->selectExistShohinData($requestData)) {
            // 商品関連情報を登録
            $count += $this->InsertFDBItemRelationData($requestData, $createDateTime);
        }
        return $count;
    }

    //region 食材登録処理

    /**
     * [M_仕入先自社管理食材]のレコード登録処理。
     *
     * @param array  $requestData       画面からのリクエストデータ
     * @param string $updateDateTime    更新日時
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertShokuzaiRecord(array $requestData, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [M_仕入先自社管理食材]
([仕入先CD]
,[自社管理食材CD]
,[食材名称]
,[食材ｶﾅ名称]
,[規格]
,[規格ｶﾅ名称]
,[取扱開始日]
,[取扱終了日]
,[温度帯]
,[商品情報管理区分]
,[JANCD]
,[添付ﾌｧｲﾙID1]
,[添付ﾌｧｲﾙID2]
,[添付ﾌｧｲﾙID3]
,[ﾕｰｻﾞID]
,[更新日付]
)
 VALUES
(:shiiresakiCode
,:jishaKanriShokuzaiCode
,:shokuzaiName
,:shokuzaiKana
,:kikaku
,:kikakuKana
,:handlingDateStart
,:handlingDateEnd
,:temperatureZone
,:itemInfoKanriKubun
,:JANCode
,:attachmentFileId1
,:attachmentFileId2
,:attachmentFileId3
,:logonUserId
,:updateDateTime
);
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('jishaKanriShokuzaiCode', $requestData['shokuzaiCode']);
        $stmt->bindStrValue('shokuzaiName', $requestData['shokuzaiName']);
        $stmt->bindStrValue('shokuzaiKana', $requestData['shokuzaiKana']);
        $stmt->bindStrValue('kikaku', $requestData['kikaku']);
        $stmt->bindStrValue('kikakuKana', $requestData['kikakuKana']);
        $stmt->bindStrValue('handlingDateStart', $requestData['handlingDateStart']);
        $stmt->bindStrValue('handlingDateEnd',
            $requestData['handlingDateEnd'] === '' ? '9999/99/99' : $requestData['handlingDateEnd']);
        $stmt->bindIntValue('temperatureZone', (int)$requestData['temperatureZone']);
        $stmt->bindIntValue('itemInfoKanriKubun', (int)$requestData['itemInfoKanriKubun']);
        $stmt->bindStrValue('JANCode', $requestData['JANCode']);
        $stmt->bindIntValue('attachmentFileId1', (int)$requestData['attachmentFileId1']);
        $stmt->bindIntValue('attachmentFileId2', (int)$requestData['attachmentFileId2']);
        $stmt->bindIntValue('attachmentFileId3', (int)$requestData['attachmentFileId3']);
        $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);

        return $stmt->executeSql();
    }
    //endregion

    //region 食材更新可能性確認

    /**
     * [M_仕入先自社管理食材]の更新可能性チェック。
     * @param array  $requestData  画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectExistChangedColumnShokuzaiData(array $requestData): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
FROM
    [M_仕入先自社管理食材] WITH (NOLOCK)
WHERE
    [M_仕入先自社管理食材].[仕入先CD] = :shiiresakiCode
    AND [M_仕入先自社管理食材].[自社管理食材CD] = :jishaKanriShokuzaiCode
    AND ([M_仕入先自社管理食材].[食材名称] <> :shokuzaiName
        OR [M_仕入先自社管理食材].[食材ｶﾅ名称] <> :shokuzaiKana
        OR [M_仕入先自社管理食材].[規格] <> :kikaku
        OR [M_仕入先自社管理食材].[規格ｶﾅ名称] <> :kikakuKana
        OR [M_仕入先自社管理食材].[取扱開始日] <> :handlingDateStart
        OR [M_仕入先自社管理食材].[取扱終了日] <> :handlingDateEnd
        OR [M_仕入先自社管理食材].[温度帯] <> :temperatureZone
        OR [M_仕入先自社管理食材].[商品情報管理区分] <> :itemInfoKanriKubun
        OR [M_仕入先自社管理食材].[JANCD] <> :JANCode
        OR [M_仕入先自社管理食材].[添付ﾌｧｲﾙID1] <> :attachmentFileId1
        OR [M_仕入先自社管理食材].[添付ﾌｧｲﾙID2] <> :attachmentFileId2
        OR [M_仕入先自社管理食材].[添付ﾌｧｲﾙID3] <> :attachmentFileId3
        )
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('jishaKanriShokuzaiCode', $requestData['shokuzaiCode']);
        $stmt->bindStrValue('shokuzaiName', $requestData['shokuzaiName']);
        $stmt->bindStrValue('shokuzaiKana', $requestData['shokuzaiKana']);
        $stmt->bindStrValue('kikaku', $requestData['kikaku']);
        $stmt->bindStrValue('kikakuKana', $requestData['kikakuKana']);
        $stmt->bindStrValue('handlingDateStart', $requestData['handlingDateStart']);
        $stmt->bindStrValue('handlingDateEnd',
            $requestData['handlingDateEnd'] === '' ? '9999/99/99' : $requestData['handlingDateEnd']);
        $stmt->bindIntValue('temperatureZone', (int)$requestData['temperatureZone']);
        $stmt->bindIntValue('itemInfoKanriKubun', (int)$requestData['itemInfoKanriKubun']);
        $stmt->bindStrValue('JANCode', $requestData['JANCode']);
        $stmt->bindIntValue('attachmentFileId1', (int)$requestData['attachmentFileId1']);
        $stmt->bindIntValue('attachmentFileId2', (int)$requestData['attachmentFileId2']);
        $stmt->bindIntValue('attachmentFileId3', (int)$requestData['attachmentFileId3']);

        return $stmt->selectExistData();
    }

    //endregion

    //region 食材更新処理

    /**
     * [M_仕入先自社管理食材]のレコード更新処理。
     *
     * @param array  $requestData       画面からのリクエストデータ
     * @param string $updateDateTime    更新日時
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateShokuzaiRecord(array $requestData, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [M_仕入先自社管理食材]
    SET [食材名称] = :shokuzaiName
      ,[食材ｶﾅ名称] = :shokuzaiKana
      ,[規格] = :kikaku
      ,[規格ｶﾅ名称] = :kikakuKana
      ,[取扱開始日] = :handlingDateStart
      ,[取扱終了日] = :handlingDateEnd
      ,[温度帯] = :temperatureZone
      ,[商品情報管理区分] = :itemInfoKanriKubun
      ,[JANCD] = :JANCode
      ,[添付ﾌｧｲﾙID1] = :attachmentFileId1
      ,[添付ﾌｧｲﾙID2] = :attachmentFileId2
      ,[添付ﾌｧｲﾙID3] = :attachmentFileId3
      ,[ﾕｰｻﾞID] = :logonUserId
      ,[更新日付] = :updateDateTime
WHERE
    [仕入先CD] = :shiiresakiCode
  AND [自社管理食材CD] = :jishaKanriShokuzaiCode
;
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('jishaKanriShokuzaiCode', $requestData['shokuzaiCode']);
        $stmt->bindStrValue('shokuzaiName', $requestData['shokuzaiName']);
        $stmt->bindStrValue('shokuzaiKana', $requestData['shokuzaiKana']);
        $stmt->bindStrValue('kikaku', $requestData['kikaku']);
        $stmt->bindStrValue('kikakuKana', $requestData['kikakuKana']);
        $stmt->bindStrValue('handlingDateStart', $requestData['handlingDateStart']);
        $stmt->bindStrValue('handlingDateEnd',
            $requestData['handlingDateEnd'] === '' ? '9999/99/99' : $requestData['handlingDateEnd']);
        $stmt->bindIntValue('temperatureZone', (int)$requestData['temperatureZone']);
        $stmt->bindIntValue('itemInfoKanriKubun', (int)$requestData['itemInfoKanriKubun']);
        $stmt->bindStrValue('JANCode', $requestData['JANCode']);
        $stmt->bindIntValue('attachmentFileId1', (int)$requestData['attachmentFileId1']);
        $stmt->bindIntValue('attachmentFileId2', (int)$requestData['attachmentFileId2']);
        $stmt->bindIntValue('attachmentFileId3', (int)$requestData['attachmentFileId3']);
        $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);

        return $stmt->executeSql();
    }

    // endregion


    //region 食材削除処理

    /**
     * [M_仕入先自社管理食材]のレコード削除処理。
     *
     * @param array  $requestData       画面からのリクエストデータ
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteShokuzaiRecord(array $requestData): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [M_仕入先自社管理食材]
WHERE [仕入先CD] = :shiiresakiCode
  AND [自社管理食材CD] = :jishaKanriShokuzaiCode;
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('jishaKanriShokuzaiCode', $requestData['shokuzaiCode']);

        return $stmt->executeSql();
    }
    //endregion

    //region 関連食材存在チェック
    /**
     * FDB商品情報の存在チェック
     * @param array $requestData 画面情報
     * @return bool true:存在する false:存在しない
     * @throws AspitDatabaseException
     */
    private function selectExistShohinData(array $requestData): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
FROM [M_FDB商品情報_商品基本他] WITH (NOLOCK)
WHERE [業者CD] = :shiiresakiCode
  AND [メーカーコード] = :makerCode
  AND [メーカープライベートコード] = :makerPrivateCode
  AND [共通商品コード] = :commonShohinCode
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode',
            $requestData['hidFDBFLG'] === '1' ? 0 : $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('makerCode', $requestData['hidMakerCd']);
        $stmt->bindStrValue('makerPrivateCode', $requestData['hidMakerPCd']);
        $stmt->bindStrValue('commonShohinCode', $requestData['hidCoShohin']);
        return $stmt->selectExistData();
    }
    //endregion

    //region 関連食材削除処理

    /**
     * [M_FDB商品関連_仕入先自社管理食材]のレコード削除処理。
     *
     * @param array  $requestData     画面からのリクエストデータ
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteFDBItemRelationData(array $requestData): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [M_FDB商品関連_仕入先自社管理食材]
WHERE [仕入先CD] = :shiiresakiCode
  AND [自社管理食材CD] = :jishaKanriShokuzaiCode;
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('jishaKanriShokuzaiCode', $requestData['shokuzaiCode']);

        return $stmt->executeSql();
    }
    //endregion

    //region 関連食材登録処理
    /**
     * [M_FDB商品関連_仕入先自社管理食材]のレコード登録処理。
     *
     * @param array  $requestData     画面からのリクエストデータ
     * @param string $createDateTime  作成日時
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function InsertFDBItemRelationData(array $requestData, string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [M_FDB商品関連_仕入先自社管理食材]
(
 [仕入先CD]
,[自社管理食材CD]
,[メーカーコード]
,[メーカープライベートコード]
,[共通商品コード]
,[ITFコード]
,[FDBFLG]
,[ﾕｰｻﾞID]
,[更新日付]
)
VALUES
(
  :shiiresakiCode
 ,:shokuzaiCode
 ,:makerCode
 ,:makerPrivateCode
 ,:commonShohinCode
 ,:ITFCode
 ,:FDBFLG
 ,:logonUserId
 ,:createDateTime
 )
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('shokuzaiCode', $requestData['shokuzaiCode']);
        $stmt->bindStrValue('makerCode', $requestData['hidMakerCd']);
        $stmt->bindStrValue('makerPrivateCode', $requestData['hidMakerPCd']);
        $stmt->bindStrValue('commonShohinCode', $requestData['hidCoShohin']);
        $stmt->bindStrValue('ITFCode', $requestData['hidITFCode']);
        $stmt->bindIntValue('FDBFLG', $requestData['hidFDBFLG']);
        $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        return $stmt->executeSql();
    }
    //endregion
}
