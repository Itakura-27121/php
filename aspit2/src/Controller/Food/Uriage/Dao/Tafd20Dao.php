<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Uriage\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;


/**
 * 「日報内訳・明細入力(POS非連動)」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 22.10.12 V2A9-306 売上日報入力の機能追加 新規作成 by 村山、吉村
 */
class Tafd20Dao extends BaseAspitFoodDao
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

    //region index等での利用メソッド群

    /**
     * 店舗リストの存在チェック処理。
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistTenpoList(array $criteria): bool
    {
        $dao = new SelectboxTenpoDao($this->info);
        return $dao->selectExistList($criteria);
    }
    //endregion

    //region loadメソッドでの利用メソッド
    /**
     * マスタ設定店舗CDの取得処理
     *
     * @param string $kigyoCode 企業CD
     * @param string $tenpoCode 店舗CD
     * @return string マスタ設定の店舗CD
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitException マスタ未登録時
     */
    public function getMasterTenpo(string $kigyoCode, string $tenpoCode): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT TOP 1 [店舗CD] FROM [M_営業日報内訳カテゴリ] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
 AND [店舗CD] IN (0, :tenpoCode)
 ORDER BY [店舗CD] DESC
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        try {
            //単一項目取得
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            throw new AspitException('日報内訳・明細入力マスタが登録されていません。', CODE_MASTER_IS_NOT_REGISTERED);
        }
    }

    /**
     * マスタ設定の検証処理
     *
     * @param string $kigyoCode 企業CD
     * @param string $tenpoCode 店舗CD
     * @return void
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitException マスタ設定異常時
     */
    public function validateMasterSetting(string $kigyoCode, string $tenpoCode)
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 COUNT(*) AS 件数
 FROM [M_営業日報内訳カテゴリ] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
 AND [店舗CD] = :tenpoCode
 AND [明細種区分] = 1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        //数値型単一項目取得
        if ($stmt->selectCaluculateFirst() > 1) {
            throw new AspitException('日報内訳・明細入力マスタに複数の小口明細設定が存在します。', 999);
        }
    }

    /**
     * 小口現金科目のリスト取得処理。
     *
     * @return array 小口現金科目のkey-valueリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectKoguchiKamokuList(string $kigyoCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT [科目CD],[科目名称] FROM [M_小口現金科目] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        //key-value取得
        return $stmt->selectKeyValueData();
    }

    /**
     * [F_小口現金出金F]からの小口現金の実績データ取得処理。
     *
     * @param string $kigyoCode  企業CD
     * @param string $tenpoCode  店舗CD
     * @param string $targetDate 売上日
     * @return array 小口現金の実績データ（伝票番号でグループ化された3次元配列）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectFKoguchiCashWithdrawalList(string $kigyoCode, string $tenpoCode, string $targetDate): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [伝票番号]
,[行番号]
,[品目]
,[購入先名]
,[科目CD]
,CONVERT(numeric(6,0), [数量]) AS [数量]
,CONVERT(numeric(8,0), [金額]) AS [金額]
,[確定ﾌﾗｸﾞ]
 FROM [F_小口現金出金F] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
 AND [店舗CD] = :tenpoCode
 AND [年月日] = :targetDate
 ORDER BY
 [伝票番号]
,[行番号]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        $stmt->bindStrValue('targetDate', $targetDate);
        //複数項目取得
        $koguchiList = $stmt->selectArrayData();
        //伝票番号をキーにしてグループ化
        return array_reduce($koguchiList, function ($carry, $item) {
            $denpyoNo = $item['伝票番号'];
            if (!array_key_exists($denpyoNo, $carry)) {
                $carry[$denpyoNo] = [];
            }
            $carry[$denpyoNo][] = $item;
            return $carry;
        }, []);
    }

    /**
     * [A_営業日報内訳明細]からの実績データ取得処理。
     *
     * @param string $kigyoCode       企業CD
     * @param string $tenpoCode       店舗CD
     * @param string $masterTenpoCode マスタ設定の店舗CD
     * @param string $targetDate      売上日
     * @return array 実績データ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectMeisaiList(string $kigyoCode, string $tenpoCode, string $masterTenpoCode, string $targetDate): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [カテゴリID]
,[カテゴリCD]
,[カテゴリ名称]
,[明細種区分]
,[名称入力可否]
,[件数入力可否]
,[金額入力可否]
,CASE WHEN [明細ID] > 0
 THEN ROW_NUMBER() OVER (PARTITION BY [カテゴリID] ORDER BY [明細ID])
 ELSE [明細ID]
 END AS [明細ID]
,[明細CD]
,[明細名称]
,[明細件数]
,[明細金額]
,[備考]
,[登録日付]
 FROM
(SELECT
 [カテゴリID]
,[カテゴリCD]
,[カテゴリ名称]
,[明細種区分]
,[名称入力可否]
,[件数入力可否]
,[金額入力可否]
,0 AS IS追加行
,[明細ID]
,[明細CD]
,[明細名称]
,[明細件数]
,[明細金額]
,[備考]
,[登録日付]
 FROM [A_営業日報内訳明細] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode_1
 AND [店舗CD] = :tenpoCode_1
 AND [売上日] = :targetDate_1
 UNION ALL

SELECT
 事前明細項目.[カテゴリID]
,事前明細項目.[カテゴリCD]
,事前明細項目.[カテゴリ名称]
,事前明細項目.[明細種区分]
,事前明細項目.[名称入力可否]
,事前明細項目.[件数入力可否]
,事前明細項目.[金額入力可否]
,1 AS IS追加行
,[M_営業日報内訳カテゴリ明細].[表示順] AS [明細ID]
,[M_営業日報内訳カテゴリ明細].[明細CD]
,[M_営業日報内訳カテゴリ明細].[明細名称]
,NULL AS [明細件数]
,NULL AS [明細金額]
,'' AS [備考]
,'' AS [登録日付]
 FROM
(SELECT DISTINCT
 [企業CD]
,[店舗CD]
,[売上日]
,[カテゴリID]
,[カテゴリCD]
,[カテゴリ名称]
,[明細種区分]
,[名称入力可否]
,[件数入力可否]
,[金額入力可否]
 FROM [A_営業日報内訳明細] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode_2
 AND [店舗CD] = :tenpoCode_2
 AND [売上日] = :targetDate_2
 AND [明細種区分] = 2
) AS 事前明細項目
 INNER JOIN [M_営業日報内訳カテゴリ明細] WITH(NOLOCK)
 ON [M_営業日報内訳カテゴリ明細].[企業CD] = 事前明細項目.[企業CD]
 AND [M_営業日報内訳カテゴリ明細].[店舗CD] = :masterTenpoCode
 AND [M_営業日報内訳カテゴリ明細].[カテゴリCD] = 事前明細項目.[カテゴリCD]
 AND [M_営業日報内訳カテゴリ明細].[画面表示可否] = 1
 AND NOT EXISTS
(SELECT * FROM [A_営業日報内訳明細] WITH(NOLOCK)
 WHERE [A_営業日報内訳明細].[企業CD] = 事前明細項目.[企業CD]
 AND [A_営業日報内訳明細].[店舗CD] = 事前明細項目.[店舗CD]
 AND [A_営業日報内訳明細].[売上日] = 事前明細項目.[売上日]
 AND [A_営業日報内訳明細].[カテゴリCD] = [M_営業日報内訳カテゴリ明細].[カテゴリCD]
 AND [A_営業日報内訳明細].[明細CD] = [M_営業日報内訳カテゴリ明細].[明細CD]
)
) AS TMP
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
        $stmt->bindIntValue('kigyoCode_2', $kigyoCode);
        $stmt->bindIntValue('tenpoCode_1', $tenpoCode);
        $stmt->bindIntValue('tenpoCode_2', $tenpoCode);
        $stmt->bindStrValue('targetDate_1', $targetDate);
        $stmt->bindStrValue('targetDate_2', $targetDate);
        $stmt->bindIntValue('masterTenpoCode', $masterTenpoCode);
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * [M_営業日報内訳カテゴリ]と[M_営業日報内訳カテゴリ明細]からの未登録マスタデータ取得処理
     *
     * @param string $kigyoCode       企業CD
     * @param string $tenpoCode       店舗CD
     * @param string $masterTenpoCode マスタ設定の店舗CD
     * @param string $targetDate      売上日
     * @return array 未登録マスタデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectMasterList(string $kigyoCode, string $tenpoCode, string $masterTenpoCode, string $targetDate): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [M_営業日報内訳カテゴリ].[カテゴリCD]
,[M_営業日報内訳カテゴリ].[カテゴリ名称]
,[M_営業日報内訳カテゴリ].[明細種区分]
,[M_営業日報内訳カテゴリ].[名称入力可否]
,[M_営業日報内訳カテゴリ].[件数入力可否]
,[M_営業日報内訳カテゴリ].[金額入力可否]
,'' AS [登録日付]
,[M_営業日報内訳カテゴリ明細].[明細CD]
,[M_営業日報内訳カテゴリ明細].[明細名称]
 FROM [M_営業日報内訳カテゴリ] WITH(NOLOCK)
 LEFT JOIN [M_営業日報内訳カテゴリ明細] WITH(NOLOCK)
 ON [M_営業日報内訳カテゴリ明細].[企業CD] = [M_営業日報内訳カテゴリ].[企業CD]
 AND [M_営業日報内訳カテゴリ明細].[店舗CD] = [M_営業日報内訳カテゴリ].[店舗CD]
 AND [M_営業日報内訳カテゴリ明細].[カテゴリCD] = [M_営業日報内訳カテゴリ].[カテゴリCD]
 AND [M_営業日報内訳カテゴリ明細].[画面表示可否] = 1
 WHERE [M_営業日報内訳カテゴリ].[企業CD] = :kigyoCode
 AND [M_営業日報内訳カテゴリ].[店舗CD] = :masterTenpoCode
 AND [M_営業日報内訳カテゴリ].[画面表示可否] = 1
 AND NOT EXISTS
(SELECT * FROM [A_営業日報内訳明細] WITH(NOLOCK)
 WHERE [A_営業日報内訳明細].[企業CD] = [M_営業日報内訳カテゴリ].[企業CD]
 AND [A_営業日報内訳明細].[店舗CD] = :tenpoCode_1
 AND [A_営業日報内訳明細].[売上日] = :targetDate_1
 AND [A_営業日報内訳明細].[カテゴリCD] = [M_営業日報内訳カテゴリ].[カテゴリCD]
)
 AND NOT EXISTS
(SELECT * FROM [A_営業日報内訳明細] WITH(NOLOCK)
 WHERE [A_営業日報内訳明細].[企業CD] = [M_営業日報内訳カテゴリ].[企業CD]
 AND [A_営業日報内訳明細].[店舗CD] = :tenpoCode_2
 AND [A_営業日報内訳明細].[売上日] = :targetDate_2
 AND [A_営業日報内訳明細].[明細種区分] = [M_営業日報内訳カテゴリ].[明細種区分]
 AND [A_営業日報内訳明細].[明細種区分] = 1
)
 ORDER BY
 [M_営業日報内訳カテゴリ].[表示順]
,[M_営業日報内訳カテゴリ].[カテゴリCD]
,[M_営業日報内訳カテゴリ明細].[表示順]
,[M_営業日報内訳カテゴリ明細].[明細CD]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('masterTenpoCode', $masterTenpoCode);
        $stmt->bindIntValue('tenpoCode_1', $tenpoCode);
        $stmt->bindIntValue('tenpoCode_2', $tenpoCode);
        $stmt->bindStrValue('targetDate_1', $targetDate);
        $stmt->bindStrValue('targetDate_2', $targetDate);
        //複数項目取得
        return $stmt->selectArrayData();
    }
    //endregion

    //region updateメソッドでの利用メソッド

    /**
     * [A_営業日報内訳明細]レコード事前削除。
     *
     * @param string $kigyoCode  企業CD
     * @param string $tenpoCode  店舗CD
     * @param string $targetDate 売上日
     * @return void
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteMeisai(string $kigyoCode, string $tenpoCode, string $targetDate)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [A_営業日報内訳明細]
 WHERE [企業CD] = :kigyoCode
 AND [店舗CD] = :tenpoCode
 AND [売上日] = :targetDate
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        $stmt->bindStrValue('targetDate', $targetDate);
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * [A_営業日報内訳明細]へのレコード登録処理（複数行）。
     *
     * @param array  $requestData    リクエストデータ
     * @param string $categoryId     カテゴリID
     * @param string $updateDateTime 更新日付
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertMeisaiList(array $requestData, string $categoryId, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [A_営業日報内訳明細]
([企業CD]
,[店舗CD]
,[売上日]
,[カテゴリID]
,[カテゴリCD]
,[カテゴリ名称]
,[明細種区分]
,[名称入力可否]
,[件数入力可否]
,[金額入力可否]
,[明細ID]
,[明細CD]
,[明細名称]
,[明細件数]
,[明細金額]
,[備考]
,[ユーザID]
,[登録日付]
,[更新日付]
) VALUES (
 :kigyoCode
,:tenpoCode
,:targetDate
,:categoryId
,:categoryCode
,:categoryName
,:meisaiType
,:nameEditable
,:countEditable
,:priceEditable
,:meisaiId
,:meisaiCode
,:meisaiName
,:meisaiCount
,:meisaiPrice
,:remarks
,:userId
,:insertDateTime
,:updateDateTime
)
SQL;
        $kigyoCode = $this->getAspitSession()->workComCode();
        $tenpoCode = $requestData['tenpoCode'];
        $targetDate = $requestData['targetDate'];
        $categoryCode = $requestData["categoryCode_$categoryId"];
        $categoryName = $requestData["categoryName_$categoryId"];
        $meisaiType = $requestData["meisaiType_$categoryId"];
        if ($meisaiType == '2') {
            $nameEditable = true;
            $countEditable = false;
            $priceEditable = true;
        } else {
            $nameEditable = ($requestData["nameEditable_$categoryId"] === '1');
            $countEditable = ($requestData["countEditable_$categoryId"] === '1');
            $priceEditable = ($requestData["priceEditable_$categoryId"] === '1');
        }
        $userId = $this->getAspitSession()->logonUserId();
        if (!$nameEditable) {
            $sql = str_replace(':meisaiName', 'NULL', $sql);
        }
        if (!$priceEditable) {
            $sql = str_replace(':meisaiPrice', 'NULL', $sql);
        }
        $rowCount = 0;
        $meisaiId = 0;
        foreach ($requestData['meisaiId_' . $categoryId] as $meisaiIdx) {
            $meisaiId++;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $kigyoCode);
            $stmt->bindIntValue('tenpoCode', $tenpoCode);
            $stmt->bindStrValue('targetDate', $targetDate);
            $stmt->bindIntValue('categoryId', $categoryId);
            $stmt->bindIntValue('categoryCode', $categoryCode);
            $stmt->bindStrValue('categoryName', $categoryName);
            $stmt->bindIntValue('meisaiType', $meisaiType);
            $stmt->bindBoolValue('nameEditable', $nameEditable);
            $stmt->bindBoolValue('countEditable', $countEditable);
            $stmt->bindBoolValue('priceEditable', $priceEditable);
            $stmt->bindIntValue('meisaiId', $meisaiId);
            if ($meisaiType === '2') {
                $stmt->bindIntValue('meisaiCode', $requestData["meisaiCode_{$categoryId}_$meisaiIdx"]);
            } else {
                $stmt->bindIntValue('meisaiCode', 0);
            }
            if ($nameEditable) {
                $stmt->bindStrValue('meisaiName', $requestData["meisaiName_{$categoryId}_$meisaiIdx"]);
            }
            if ($countEditable) {
                $stmt->bindIntValue('meisaiCount', $requestData["meisaiCount_{$categoryId}_$meisaiIdx"]);
            } else {
                if ($priceEditable) {
                    $stmt->bindIntValue('meisaiCount', $requestData["meisaiPrice_{$categoryId}_$meisaiIdx"] ? 1 : 0);
                } else {
                    $stmt->bindIntValue('meisaiCount', 1);
                }
            }
            if ($priceEditable) {
                $stmt->bindIntValue('meisaiPrice', $requestData["meisaiPrice_{$categoryId}_$meisaiIdx"]);
            }
            $stmt->bindStrValue('remarks', $requestData["meisaiRemarks_{$categoryId}_$meisaiIdx"]);
            $stmt->bindStrValue('userId', $userId);
            if ($requestData["insertDate_{$categoryId}_$meisaiIdx"]) {
                $stmt->bindStrValue('insertDateTime', $requestData["insertDate_{$categoryId}_$meisaiIdx"]);
            } else {
                $stmt->bindStrValue('insertDateTime', $updateDateTime);
            }
            $stmt->bindStrValue('updateDateTime', $updateDateTime);
            //SQL実行
            $rowCount += $stmt->executeSql();
        }
        return $rowCount;
    }

    /**
     * [A_営業日報内訳明細]へのレコード登録処理（ヘッダー情報のみ）。
     *
     * @param array  $requestData    リクエストデータ
     * @param string $categoryId     カテゴリID
     * @param string $updateDateTime 更新日付
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertMeisaiHeader(array $requestData, string $categoryId, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [A_営業日報内訳明細]
([企業CD]
,[店舗CD]
,[売上日]
,[カテゴリID]
,[カテゴリCD]
,[カテゴリ名称]
,[明細種区分]
,[名称入力可否]
,[件数入力可否]
,[金額入力可否]
,[明細ID]
,[明細CD]
,[明細名称]
,[明細件数]
,[明細金額]
,[備考]
,[ユーザID]
,[登録日付]
,[更新日付]
) VALUES (
 :kigyoCode
,:tenpoCode
,:targetDate
,:categoryId
,:categoryCode
,:categoryName
,:meisaiType
,:nameEditable
,:countEditable
,:priceEditable
,0
,0
,NULL
,NULL
,NULL
,NULL
,:userId
,:insertDateTime
,:updateDateTime
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $requestData['tenpoCode']);
        $stmt->bindStrValue('targetDate', $requestData['targetDate']);
        $stmt->bindIntValue('categoryId', $categoryId);
        $stmt->bindIntValue('categoryCode', $requestData["categoryCode_$categoryId"]);
        $stmt->bindStrValue('categoryName', $requestData["categoryName_$categoryId"]);
        $stmt->bindIntValue('meisaiType', $requestData["meisaiType_$categoryId"]);
        switch ($requestData["meisaiType_$categoryId"]) {
            case '0':
                $stmt->bindBoolValue('nameEditable', ($requestData["nameEditable_$categoryId"] === '1'));
                $stmt->bindBoolValue('countEditable', ($requestData["countEditable_$categoryId"] === '1'));
                $stmt->bindBoolValue('priceEditable', ($requestData["priceEditable_$categoryId"] === '1'));
                break;
            case '1':
                $stmt->bindBoolValue('nameEditable', false);
                $stmt->bindBoolValue('countEditable', true);
                $stmt->bindBoolValue('priceEditable', true);
                break;
            case '2':
                $stmt->bindBoolValue('nameEditable', true);
                $stmt->bindBoolValue('countEditable', false);
                $stmt->bindBoolValue('priceEditable', true);
                break;
        }
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        if ($requestData["meisaiType_$categoryId"] === '1' && $requestData["insertDate_$categoryId"]) {
            $stmt->bindStrValue('insertDateTime', $requestData["insertDate_$categoryId"]);
        } else {
            $stmt->bindStrValue('insertDateTime', $updateDateTime);
        }
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        //SQL実行
        return $stmt->executeSql();
    }

    /**
     * 最新の[F_小口現金締F].[締年月日]取得処理
     *
     * @param string $kigyoCode 企業CD
     * @param string $tenpoCode 店舗CD
     * @return string 最大締年月日
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectKoguchiFixedDate(string $kigyoCode, string $tenpoCode): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 ISNULL(MAX([締年月日]), '0000/00/00') AS 最新締年月日
 FROM [F_小口現金締F] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
 AND [店舗CD] = :tenpoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        try {
            //単一項目取得
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }

    /**
     * [F_小口現金出金F].[確定ﾌﾗｸﾞ] = 1かどうか判定する処理
     *
     * @param string $kigyoCode  企業CD
     * @param string $tenpoCode  店舗CD
     * @param string $targetDate 売上日
     * @param string $denpyoNo   伝票番号
     * @return bool 確定済の場合true
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectKoguchiDenpyoIsFixed(string $kigyoCode, string $tenpoCode, string $targetDate, string $denpyoNo): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT * FROM [F_小口現金出金F] WITH(ROWLOCK)
 WHERE [企業CD] = :kigyoCode
 AND [店舗CD] = :tenpoCode
 AND [年月日] = :targetDate
 AND [伝票番号] = :denpyoNo
 AND [確定ﾌﾗｸﾞ] = 1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        $stmt->bindStrValue('targetDate', $targetDate);
        $stmt->bindIntValue('denpyoNo', $denpyoNo);
        return $stmt->selectExistData();
    }

    /**
     * [F_小口現金出金F]へのレコード登録処理（複数行）。
     *
     * @param array  $requestData    リクエストデータ
     * @param string $denpyoNo       伝票番号
     * @param string $updateDateTime 更新日付
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertKoguchiList(array $requestData, string $denpyoNo, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [F_小口現金出金F]
([企業CD]
,[店舗CD]
,[年月日]
,[伝票番号]
,[行番号]
,[品目]
,[購入先名]
,[科目CD]
,[数量]
,[金額]
,[確定ﾌﾗｸﾞ]
,[確定企業CD]
,[確定ﾕｰｻﾞID]
,[ﾕｰｻﾞID]
,[更新日付]
) VALUES (
 :kigyoCode
,:tenpoCode
,:targetDate
,:denpyoNo
,:rowNumber
,:item
,:buyFrom
,:kamokuCode
,:amount
,:price
,0
,''
,''
,:userId
,:updateDateTime
)
SQL;
        $kigyoCode = $this->getAspitSession()->workComCode();
        $tenpoCode = $requestData['tenpoCode'];
        $targetDate = $requestData['targetDate'];
        $koguchiBuyFrom = $requestData["koguchiBuyFrom_$denpyoNo"];
        $userId = $this->getAspitSession()->logonUserId();
        //事前削除
        $this->deleteKoguchiDenpyo($kigyoCode, $tenpoCode, $targetDate, $denpyoNo);
        $rowCount = 0;
        $rowNumber = 0;
        foreach ($requestData['koguchiIndex_' . $denpyoNo] as $koguchiIdx) {
            $rowNumber++;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $kigyoCode);
            $stmt->bindIntValue('tenpoCode', $tenpoCode);
            $stmt->bindStrValue('targetDate', $targetDate);
            $stmt->bindIntValue('denpyoNo', $denpyoNo);
            $stmt->bindIntValue('rowNumber', $rowNumber);
            $stmt->bindStrValue('item', $requestData["koguchiItem_{$denpyoNo}_$koguchiIdx"]);
            $stmt->bindStrValue('buyFrom', $koguchiBuyFrom);
            $stmt->bindIntValue('kamokuCode', $requestData["koguchiKamoku_{$denpyoNo}_$koguchiIdx"]);
            $stmt->bindIntValue('amount', $requestData["koguchiAmount_{$denpyoNo}_$koguchiIdx"]);
            $stmt->bindIntValue('price', $requestData["koguchiPrice_{$denpyoNo}_$koguchiIdx"]);
            $stmt->bindStrValue('userId', $userId);
            $stmt->bindStrValue('updateDateTime', $updateDateTime);
            //SQL実行
            $rowCount += $stmt->executeSql();
        }
        return $rowCount;
    }

    /**
     * [F_小口現金出金F]へのレコード登録処理（ヘッダー情報のみ）。
     *
     * @param array  $requestData    リクエストデータ
     * @param string $denpyoNo       伝票番号
     * @param string $updateDateTime 更新日付
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertKoguchiHeader(array $requestData, string $denpyoNo, string $updateDateTime): int
    {
        $kigyoCode = $this->getAspitSession()->workComCode();
        $tenpoCode = $requestData['tenpoCode'];
        $targetDate = $requestData['targetDate'];
        //事前削除
        $this->deleteKoguchiDenpyo($kigyoCode, $tenpoCode, $targetDate, $denpyoNo);
        //SQL構築
        $sql = <<<SQL
INSERT INTO [F_小口現金出金F]
([企業CD]
,[店舗CD]
,[年月日]
,[伝票番号]
,[行番号]
,[品目]
,[購入先名]
,[科目CD]
,[数量]
,[金額]
,[確定ﾌﾗｸﾞ]
,[確定企業CD]
,[確定ﾕｰｻﾞID]
,[ﾕｰｻﾞID]
,[更新日付]
) VALUES (
 :kigyoCode
,:tenpoCode
,:targetDate
,:denpyoNo
,0
,''
,:buyFrom
,0
,0
,0
,0
,''
,''
,:userId
,:updateDateTime
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        $stmt->bindStrValue('targetDate', $targetDate);
        $stmt->bindIntValue('denpyoNo', $denpyoNo);
        $stmt->bindStrValue('buyFrom', $requestData["koguchiBuyFrom_$denpyoNo"]);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        //SQL実行
        return $stmt->executeSql();
    }

    /**
     * [A_営業日報内訳明細]レコード事前削除。
     *
     * @param string $kigyoCode  企業CD
     * @param string $tenpoCode  店舗CD
     * @param string $targetDate 売上日
     * @param string $denpyoNo   伝票番号
     * @return void
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteKoguchiDenpyo(string $kigyoCode, string $tenpoCode, string $targetDate, string $denpyoNo)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [F_小口現金出金F]
 WHERE [企業CD] = :kigyoCode
 AND [店舗CD] = :tenpoCode
 AND [年月日] = :targetDate
 AND [伝票番号] = :denpyoNo
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        $stmt->bindStrValue('targetDate', $targetDate);
        $stmt->bindIntValue('denpyoNo', $denpyoNo);
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * [F_小口現金出金F]へのレコード登録処理（複数行）。
     *
     * @param array  $requestData    リクエストデータ
     * @param string $denpyoIndex    伝票識別用INDEX
     * @param string $updateDateTime 更新日付
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertKoguchiNewList(array $requestData, string $denpyoIndex, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [F_小口現金出金F]
([企業CD]
,[店舗CD]
,[年月日]
,[伝票番号]
,[行番号]
,[品目]
,[購入先名]
,[科目CD]
,[数量]
,[金額]
,[確定ﾌﾗｸﾞ]
,[確定企業CD]
,[確定ﾕｰｻﾞID]
,[ﾕｰｻﾞID]
,[更新日付]
) VALUES (
 :kigyoCode
,:tenpoCode
,:targetDate
,:denpyoNo
,:rowNumber
,:item
,:buyFrom
,:kamokuCode
,:amount
,:price
,0
,''
,''
,:userId
,:updateDateTime
)
SQL;
        $kigyoCode = $this->getAspitSession()->workComCode();
        $tenpoCode = $requestData['tenpoCode'];
        $targetDate = $requestData['targetDate'];
        $denpyoNo = $this->selectKoguchiNewDenpyoNo($kigyoCode, $tenpoCode);
        $koguchiBuyFrom = $requestData["koguchiAddBuyFrom_$denpyoIndex"];
        $userId = $this->getAspitSession()->logonUserId();

        $rowCount = 0;
        $rowNumber = 0;
        foreach ($requestData['koguchiAddIndex_' . $denpyoIndex] as $koguchiIdx) {
            $rowNumber++;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $kigyoCode);
            $stmt->bindIntValue('tenpoCode', $tenpoCode);
            $stmt->bindStrValue('targetDate', $targetDate);
            $stmt->bindIntValue('denpyoNo', $denpyoNo);
            $stmt->bindIntValue('rowNumber', $rowNumber);
            $stmt->bindStrValue('item', $requestData["koguchiAddItem_{$denpyoIndex}_$koguchiIdx"]);
            $stmt->bindStrValue('buyFrom', $koguchiBuyFrom);
            $stmt->bindIntValue('kamokuCode', $requestData["koguchiAddKamoku_{$denpyoIndex}_$koguchiIdx"]);
            $stmt->bindIntValue('amount', $requestData["koguchiAddAmount_{$denpyoIndex}_$koguchiIdx"]);
            $stmt->bindIntValue('price', $requestData["koguchiAddPrice_{$denpyoIndex}_$koguchiIdx"]);
            $stmt->bindStrValue('userId', $userId);
            $stmt->bindStrValue('updateDateTime', $updateDateTime);
            //SQL実行
            $rowCount += $stmt->executeSql();
        }
        return $rowCount;
    }

    /**
     * [F_小口現金出金F]の伝票番号採番処理。
     * @param string $kigyoCode 企業CD
     * @param string $tenpoCode 店舗CD
     * @return string 採番された伝票番号
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectKoguchiNewDenpyoNo(string $kigyoCode, string $tenpoCode): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 ISNULL(MAX([伝票番号]) + 1, 1)
 FROM [F_小口現金出金F]
 WHERE [企業CD] = :kigyoCode
 AND [店舗CD] = :tenpoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        try {
            //単一項目取得
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }
    //endregion
}
