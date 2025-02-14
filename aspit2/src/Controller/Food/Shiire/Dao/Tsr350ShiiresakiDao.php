<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Shiire\Dao;

//インポート
use App\Common\Dao\Food\WBatchCriteriaDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\LStatusCode;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use App\Common\Utility\Food\GetsudoTrait;
use App\Common\Utility\Food\NendoTrait;
use App\Controller\Food\Api\Dao\SelectboxKamokuDao;


/**
 * 「訂正伝票・削除履歴画面」画面のDAOクラス。
 *
 *
 * @category DataAccessObject
 * @version  Rev 24.11.22 V2A9-868 納品明細書の改正電子帳簿保存法対応（s-1257） 新規作成 by 山下
 */
class Tsr350ShiiresakiDao extends Tsr350Dao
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
     * 科目リストの存在チェック処理。
     *
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistKamokuList(array $criteria): bool
    {
        $dao = new SelectboxKamokuDao($this->info);
        return $dao->selectExistList($criteria);
    }

    /**
     * 電子帳簿利用区分_納品明細書を利用する仕入先かチェック処理。
     *
     *
     * @return int
     * @throws AspitException DBエラー発生時
     */
    public function selectExistFlgDenshiChobo(): int
    {

        //SQL構築
        $sql = <<<SQL
 SELECT
    [電子帳簿利用区分_納品明細書]
 FROM
     [M_仕入先]
 WHERE
     [仕入先CD] = :shiiresakiCode
SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $this->getAspitSession()->workComCode());
        //数値型単一項目取得
        return $stmt->selectCaluculateFirst();
    }

    /**
     * 営業所無しユーザ全営業所操作フラグチェック処理。
     *
     * @return bool
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistAllEigyoshoControl(): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
FROM [M_仕入先] WITH(NOLOCK)
WHERE [仕入先CD] = :shiiresakiCode
  AND [営業所無しユーザ全営業所操作フラグ]= 1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $this->getAspitSession()->workComCode());

        return $stmt->selectExistData();
    }

    /**
     * 発注グループ利用企業仕入先有無を取得
     *
     * @return bool
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistHacchuGroup(): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
FROM [M_企業仕入先] WITH(NOLOCK)
WHERE [仕入先CD] = :shiiresakiCode
  AND [ﾄｰﾎｰ発注グループ利用フラグ]= 1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $this->getAspitSession()->workComCode());

        return $stmt->selectExistData();
    }
    //endregion

    //region ワークテーブルの操作関連のサンプルメソッド群
    /**
     * 明細一覧表示用ワークテーブル登録処理。
     *
     *
     * @param string $createDateTime [ワークテーブル].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkTable(string $createDateTime, array $criteria): int
    {
        //事前削除
        $this->deleteMeisaiWorkTable($createDateTime);
        //INSERT実行
        return $this->insertMeisaiWorkByCriteria($createDateTime, $criteria);
    }

    /**
     * ワークテーブル事前削除(明細一覧表示用)
     *
     *
     * @param string $createDateTime [ワークテーブル].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteMeisaiWorkTable(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [W_納品明細書_仕入先]
WHERE [作成日時] = :createDateTime
  AND [AspitID] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * 検索条件指定によるワークテーブル登録処理。(明細一覧表示用)
     *
     *
     * @param string $createDateTime [ワークテーブル].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertMeisaiWorkByCriteria(string $createDateTime, array $criteria): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [W_納品明細書_仕入先]
([作成日時]
,[AspitID]
,[出力]
,[企業CD]
,[伝票番号]
,[区分]
,[売上日]
,[企業名]
,[FCｵｰﾅｰ企業名]
,[店舗名]
,[部門名]
,[出荷金額]
,[改訂番号]
,[行番号]
,[仕入先CD]
)
SELECT
 :createDateTime AS [作成日時]
,:aspitId AS [AspitID]
,0 AS [出力]
,[V_HF].[企業CD]
,[V_HF].[企業伝票番号] AS [伝票番号]
,[V_HF].[伝票区分]
,[V_HF].[売上日]
,[V_HF].[MST_企業名] AS [企業名]
,[V_HF].[MST_FCｵｰﾅｰ企業名] AS [FCｵｰﾅｰ企業名]
,[V_HF].[MST_店舗名] AS [店舗名]
,[V_HF].[MST_部門名] AS [部門名]
,[V_HF].[店舗伝票金額_内税込]
,[V_HF].[改訂番号]
,ROW_NUMBER() OVER (ORDER BY [V_HF].[企業CD], [V_HF].[企業伝票番号]) AS [行番号]
,[V_HF].[仕入先CD]
 FROM [VJ_電子帳簿データHF_納品明細書_仕入先] AS V_HF WITH(NOLOCK)
 INNER JOIN [M_仕入先] WITH(NOLOCK)
    ON [M_仕入先].[仕入先CD] = [V_HF].[仕入先CD]
 LEFT JOIN [M_企業] WITH(NOLOCK)
   ON [V_HF].[企業CD] = [M_企業].[企業CD]
 WHERE [V_HF].[仕入先CD] = :shiiresakiCode
   AND [V_HF].[売上日] BETWEEN :targetDateFrom AND :targetDateTo
   AND [V_HF].[売上日] > [M_仕入先].[電子帳簿利用開始年月_納品明細書]
   AND [V_HF].[店舗CD] IN (:tenpoCode)
SQL;

        $aspitSession = $this->getAspitSession();

        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());
        $parameterInfoList->addIntValue('shiiresakiCode', $aspitSession->workComCode());

        //---------------------------------------------------------
        // ここまでがINSERT～SELECT～FROM～JOIN～WHERE句固定条件の部分
        // 残りの条件は後述
        //---------------------------------------------------------

        //--------------------
        // 売上日
        //--------------------
        switch ($criteria['searchConditions']) {
            case "1"://年度指定
                //選択年度を年月日に変換し、対象期間を出す
                $sql = str_replace(':targetDateFrom', 'LEFT(dbo.fn_GetNendoHanni2(:targetYear_Y_01, [決算月], [決算日], [年度ﾌﾗｸﾞ], [月度ﾌﾗｸﾞ]) , 10)', $sql);
                $sql = str_replace(':targetDateTo', 'RIGHT(dbo.fn_GetNendoHanni2(:targetYear_Y_02, [決算月], [決算日], [年度ﾌﾗｸﾞ], [月度ﾌﾗｸﾞ]) , 10)', $sql);
                $parameterInfoList->addStrValue('targetYear_Y_01', $criteria['targetYear_Y']);
                $parameterInfoList->addStrValue('targetYear_Y_02', $criteria['targetYear_Y']);
                break;
            case "2"://月度指定
                //選択月度から月度開始日・月度終了日を取得(開始・終了)し、対象期間を求める
                $sql = str_replace(':targetDateFrom', 'dbo.fn_Get月度開始日(:targetGetsudo_01, [決算日], [月度ﾌﾗｸﾞ])', $sql);
                $sql = str_replace(':targetDateTo', 'dbo.fn_Get月度終了日(:targetGetsudo_02, [決算日], [月度ﾌﾗｸﾞ])', $sql);
                $parameterInfoList->addStrValue('targetGetsudo_01', $criteria['targetGetsudo']);
                $parameterInfoList->addStrValue('targetGetsudo_02', $criteria['targetGetsudo']);
                break;
            case "3"://日付範囲指定
                //選択日
                $parameterInfoList->addStrValue('targetDateFrom', $criteria['targetDateFrom']);
                $parameterInfoList->addStrValue('targetDateTo', $criteria['targetDateTo']);
                break;
        }

        if ($this->selectExistAllEigyoshoControl() || $this->selectExistHacchuGroup()) {
            //セレクトボックスが存在する場合のみ
            //--------------------
            // 営業所
            //--------------------
            if ($criteria['eigyosho'] != "9999") {
                $sql .= ' AND [V_HF].[営業所CD] = :eigyoshoCode ';
                $parameterInfoList->addIntValue('eigyoshoCode', $criteria['eigyosho']);
            }
        }

        //--------------------
        // 企業
        //--------------------
        if ($criteria['kigyo'] != "0") {
            $sql .= ' AND [V_HF].[企業CD] = :kigyoCode ';
            $parameterInfoList->addIntValue('kigyoCode', $criteria['kigyo']);
        }

        //--------------------
        // 店舗
        //--------------------
        if (!is_array($criteria['tenpo']) || in_array('0', $criteria['tenpo'], true)) {
            //「全ての店舗」指定時
            $search = " AND [V_HF].[店舗CD] IN (:tenpoCode)";
            $sql = str_replace($search, '', $sql);
        } else {
            //店舗指定時
            $parameterList = [];
            foreach ($criteria['tenpo'] as $key => $tenpoCode) {
                $suffix = str_pad((string)$key, 4, '0', STR_PAD_LEFT);
                $parameterList[] = ':tenpoCode_' . $suffix;
                $parameterInfoList->addIntValue('tenpoCode_' . $suffix, $tenpoCode);
            }
            $replace = ' (' . implode(',', $parameterList) . ')';
            $sql = str_replace(' (:tenpoCode)', $replace, $sql);
        }

        //--------------------
        // 科目
        //--------------------
        if ($criteria['kamoku'] != "0") {
            $sql .= ' AND [V_HF].[科目CD] = :kamokuCode ';
            $parameterInfoList->addStrValue('kamokuCode', $criteria['kamoku']);
        }

        //--------------------
        // 出荷金額
        //--------------------
        if ($this->notEmpty($criteria['kingakuFrom'])) {
            $sql .= ' AND [V_HF].[店舗伝票金額_内税込] >= :kingakuFrom';
            $parameterInfoList->addIntValue('kingakuFrom', $criteria['kingakuFrom']);
        }
        if ($this->notEmpty($criteria['kingakuTo'])) {
            $sql .= ' AND [V_HF].[店舗伝票金額_内税込] <= :kingakuTo';
            $parameterInfoList->addIntValue('kingakuTo', $criteria['kingakuTo']);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        return $stmt->executeSql();
    }

    /**
     * ページ遷移や更新要求のリクエストによるワークテーブル更新処理。
     *
     *
     * @param string $createDateTime [ワークテーブル].[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateMeisaiWorkByRequestData(string $createDateTime, array $requestData)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [W_納品明細書_仕入先]
 SET [出力] = :isOutput
 WHERE [作成日時] = :createDateTime
   AND [AspitID] = :aspitId
   AND [行番号] = :rowNumber
SQL;
        //ページネーション
        if (array_key_exists('detailCount', $requestData)) {
            $maxKey = (int)$requestData['detailCount'] - 1;
            for ($key = 0; $key <= $maxKey; $key++) {
                //行番号の情報があるレコードを１行ずつ更新する
                $requestData += [
                    'isOutput_' . $key  => 0,
                    'rowNumber_' . $key => '',
                ];

                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindStrValue('createDateTime', $createDateTime);
                $stmt->bindStrValue('aspitId', $this->getAspitID());
                $stmt->bindBoolValue('isOutput', ($requestData['isOutput_' . $key] === '1'));
                $stmt->bindIntValue('rowNumber', $requestData['rowNumber_' . $key]);
                //更新処理
                $stmt->executeSql();
            }
        }
    }

    /**
     * [ワークテーブル]レコード取得処理（ページネーションあり）。
     *
     *
     * @param string     $createDateTime [ワークテーブル].[作成日時]
     * @param PagingItem $pagingData     ページネーション用
     * @return PagingItem 検索結果
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSearchMeisai(string $createDateTime, PagingItem $pagingData): PagingItem
    {
        //SQL構築(件数取得)
        $sql = <<<SQL
SELECT
 COUNT(*) AS 件数
 FROM [W_納品明細書_仕入先] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [行番号] > 0
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        try {
            //集約結果取得
            $pagingData->total = $stmt->selectCaluculateFirst();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
        if ($pagingData->total === 0) {
            return $pagingData;
        }

        //SQL構築(表示用リスト取得)
        $sql = <<<SQL
SELECT
 [出力]
,[W_納品明細書_仕入先].[企業CD]
,[伝票番号]
,[行番号]
,[区分]
,[売上日]
,[企業名]
,[FCｵｰﾅｰ企業名]
,[店舗名]
,[部門名]
,[出荷金額]
,[改訂番号]
,CASE [M_企業仕入先].[店舗仕入単価設定区分]
    WHEN 1 THEN 0
    ELSE 1
 END AS [金額表示ﾌﾗｸﾞ]
 FROM [W_納品明細書_仕入先] WITH(NOLOCK)
 INNER JOIN [M_企業仕入先] WITH(NOLOCK)
 ON [W_納品明細書_仕入先].[企業CD] = [M_企業仕入先].[企業CD]
 AND [W_納品明細書_仕入先].[仕入先CD] = [M_企業仕入先].[仕入先CD]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [行番号] BETWEEN :rowNumberFrom AND :rowNumberTo
 ORDER BY [行番号]
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('rowNumberFrom', $pagingData->rowNumberFrom());
        $stmt->bindIntValue('rowNumberTo', $pagingData->rowNumberTo());
        //複数項目取得
        $pagingData->data = $stmt->selectArrayData();

        return $pagingData;
    }

    //endregion

    //region loadHistoryLayerメソッドでの利用を想定したサンプルメソッド
    /**
     * 伝票履歴取得処理。(最新伝票取得)
     *
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array
     * @throws AspitNoRecordException レコードなし時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectLatestDenpyoList(array $requestData): array
    {
        //伝票別税種別合計情報を取得
        $denpyoSumData = $this->selectLastDenpyoSumInfo($requestData);
        //最新伝票を取得(S_電子帳簿データ_納品明細書_企業から)
        $denpyoData = $this->selectLastDenpyo($requestData, $denpyoSumData);
        $denpyoMeisaiData = $this->selectLastDenpyoMeisai($requestData);
        $denpyoData += ['MeisaiList' => $denpyoMeisaiData];

        return $denpyoData;
    }

    /**
     * 伝票詳細履歴レイヤー用、伝票別税種別合計情報を取得
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return  array 伝票別税種別合計情報
     * @throws AspitDatabaseException|AspitNoRecordException DBエラー発生時
     */
    private function selectLastDenpyoSumInfo(array $requestData): array
    {
        //伝票別税種別合計情報を取得
        //SQL構築
        $sql = <<<SQL
SELECT
 [V_HF].企業CD
 ,[V_HF].企業伝票番号
 ,[V_HF].[MST_消費税計算区分] AS [税出力区分]
 ,[V_HF].[店舗伝票金額_内税込] AS 合計金額
 ,[V_HF].[店舗伝票金額_税抜] AS [合計欄_税抜合計]
 ,[V_HF].[店舗伝票金額_消費税] AS [合計欄_消費税]
 ,[V_HF].[店舗伝票金額_税込] AS [合計欄_税込合計]
 ,[V_HF].[店舗伝票金額_旧税率_税抜] AS [合計欄_旧税率_税抜合計]
 ,[V_HF].[店舗伝票金額_旧税率_消費税] AS [合計欄_旧税率_消費税]
 ,[V_HF].[店舗伝票金額_旧税率_税込] AS [合計欄_旧税率_税込合計]
 ,[V_HF].[店舗伝票金額_旧税率_内税対象] + [V_HF].[店舗伝票金額_旧税率_外税対象] AS [合計欄_旧税率_内税込合計]
 ,CASE WHEN  [V_HF].[店舗伝票金額_旧税率_税込]  = 0 THEN [V_HF].[消費税率_軽減] ELSE 0 END AS 合計欄_軽減税率_税率値
 ,[V_HF].[店舗伝票金額_軽減税率_税抜] AS [合計欄_軽減税率_税抜合計]
 ,[V_HF].[店舗伝票金額_軽減税率_消費税] AS [合計欄_軽減税率_消費税]
 ,[V_HF].[店舗伝票金額_軽減税率_税込] AS [合計欄_軽減税率_税込合計]
 ,[V_HF].[店舗伝票金額_軽減税率_内税対象] + [V_HF].[店舗伝票金額_軽減税率_外税対象] AS [合計欄_軽減税率_内税込合計]
 ,CASE WHEN [V_HF].[店舗伝票金額_旧税率_税込] = 0 THEN [V_HF].[消費税率] ELSE 0 END AS 合計欄_標準税率_税率値
 ,[V_HF].[店舗伝票金額_標準税率_税抜] AS [合計欄_標準税率_税抜合計]
 ,[V_HF].[店舗伝票金額_標準税率_消費税] AS [合計欄_標準税率_消費税]
 ,[V_HF].[店舗伝票金額_標準税率_税込] AS [合計欄_標準税率_税込合計]
 ,[V_HF].[店舗伝票金額_標準税率_内税対象] + [V_HF].[店舗伝票金額_標準税率_外税対象] AS [合計欄_標準税率_内税込合計]
 ,[V_HF].[店舗伝票金額_非課税対象] AS [合計欄_非課税合計]
 ,[V_HF].[MST_消費税計算方法区分] AS [消費税計算方法区分]
 ,LEFT(dbo.fn_GetGetsudoHanni2([M_企業仕入先].[消費税計算方法切替月度],[M_企業仕入先].[締日],1), 10) AS [消費税計算方法切替日]
 ,[V_HF].旧税率ﾌﾗｸﾞ
 ,[V_HF].売上日
 FROM [VJ_電子帳簿データHF_納品明細書_仕入先] AS V_HF WITH(NOLOCK)
 INNER JOIN [M_企業仕入先] WITH(NOLOCK)
    ON [M_企業仕入先].[企業CD] = [V_HF].[企業CD]
   AND [M_企業仕入先].[仕入先CD] = [V_HF].[仕入先CD]
 WHERE [V_HF].[企業CD] = :kigyoCode
   AND [V_HF].[企業伝票番号] = :denpyoNo
   AND [V_HF].[仕入先CD] = :shiiresakiCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $requestData['kigyoCode']);
        $stmt->bindIntValue('denpyoNo', $requestData['denpyoNo']);
        $stmt->bindIntValue('shiiresakiCode', $this->getAspitSession()->workComCode());
        //１行の全項目取得用
        return $stmt->selectFirstRow();
    }

    /**
     * 伝票履歴取得処理。
     *
     *
     * @param array $requestData   画面からのリクエストデータ
     * @param array $denpyoSumInfo 伝票別税種別合計情報
     * @return array
     * @throws AspitNoRecordException レコードなし時。
     * @throws AspitDatabaseException DBエラー発生時
     * @noinspection PhpArrayWriteIsNotUsedInspection 誤検知の警告「Array write access is unused」を抑止
     */
    private function selectLastDenpyo(array $requestData, array $denpyoSumInfo): array
    {
        //1：合計行、2：旧税率、3：軽減/標準/非課税
        $tempInfo = [
            '合計欄_左_ラベル_1'  => '',
            '合計欄_左_ラベル_2'  => '',
            '合計欄_左_ラベル_3'  => '',
            '合計欄_左_ラベル_4'  => '',
            '合計欄_左_金額_1' => '0',
            '合計欄_左_金額_2' => '0',
            '合計欄_左_金額_3' => '0',
            '合計欄_左_金額_4' => '0',
            '合計欄_中_ラベル_1'  => '',
            '合計欄_中_ラベル_2'  => '',
            '合計欄_中_ラベル_3'  => '',
            '合計欄_中_ラベル_4'  => '',
            '合計欄_中_金額_1' => '0',
            '合計欄_中_金額_2' => '0',
            '合計欄_中_金額_3' => '0',
            '合計欄_中_金額_4' => '0',
            '合計欄_右_ラベル_1'  => '',
            '合計欄_右_ラベル_2'  => '',
            '合計欄_右_ラベル_3'  => '',
            '合計欄_右_ラベル_4'  => '',
            '合計欄_右_金額_1' => '0',
            '合計欄_右_金額_2' => '0',
            '合計欄_右_金額_3' => '0',
            '合計欄_右_金額_4' => '0',
        ];

        $index = 1;
        if ($denpyoSumInfo['税出力区分'] === '1') {
            //[M_企業仕入先].[消費得字計算区分]が伝票単位
            $tempInfo["合計欄_左_ラベル_$index"] = '税抜合計';
            $tempInfo["合計欄_左_金額_$index"] = $denpyoSumInfo['合計欄_税抜合計'];
            $tempInfo["合計欄_中_ラベル_$index"] = '消費税';
            $tempInfo["合計欄_中_金額_$index"] = $denpyoSumInfo['合計欄_消費税'];
            $tempInfo["合計欄_右_ラベル_$index"] = '税込合計';
            $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_税込合計'];
            $index++;
            if ($denpyoSumInfo['合計欄_旧税率_税込合計'] !== '0') {
                $tempInfo["合計欄_左_ラベル_$index"] = '旧税率対象合計';
                $tempInfo["合計欄_左_金額_$index"] = $denpyoSumInfo['合計欄_旧税率_税抜合計'];
                $tempInfo["合計欄_中_ラベル_$index"] = '旧税率消費税';
                $tempInfo["合計欄_中_金額_$index"] = $denpyoSumInfo['合計欄_旧税率_消費税'];
                $tempInfo["合計欄_右_ラベル_$index"] = '旧税率税込合計';
                $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_旧税率_税込合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_軽減税率_税込合計'] !== '0') {
                $tempInfo["合計欄_左_ラベル_$index"] = (int)$denpyoSumInfo['合計欄_軽減税率_税率値'] . '%対象合計';
                $tempInfo["合計欄_左_金額_$index"] = $denpyoSumInfo['合計欄_軽減税率_税抜合計'];
                $tempInfo["合計欄_中_ラベル_$index"] = (int)$denpyoSumInfo['合計欄_軽減税率_税率値'] . '%対象消費税';
                $tempInfo["合計欄_中_金額_$index"] = $denpyoSumInfo['合計欄_軽減税率_消費税'];
                $tempInfo["合計欄_右_ラベル_$index"] = (int)$denpyoSumInfo['合計欄_軽減税率_税率値'] . '%税込合計';
                $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_軽減税率_税込合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_標準税率_税込合計'] !== '0') {
                $tempInfo["合計欄_左_ラベル_$index"] = (int)$denpyoSumInfo['合計欄_標準税率_税率値'] . '%対象合計';
                $tempInfo["合計欄_左_金額_$index"] = $denpyoSumInfo['合計欄_標準税率_税抜合計'];
                $tempInfo["合計欄_中_ラベル_$index"] = (int)$denpyoSumInfo['合計欄_標準税率_税率値'] . '%対象消費税';
                $tempInfo["合計欄_中_金額_$index"] = $denpyoSumInfo['合計欄_標準税率_消費税'];
                $tempInfo["合計欄_右_ラベル_$index"] = (int)$denpyoSumInfo['合計欄_標準税率_税率値'] . '%税込合計';
                $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_標準税率_税込合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_非課税合計'] !== '0') {
                $tempInfo["合計欄_左_ラベル_$index"] = '非課税';
                $tempInfo["合計欄_左_金額_$index"] = $denpyoSumInfo['合計欄_非課税合計'];
            }
        } elseif ($denpyoSumInfo['消費税計算方法切替日'] > $denpyoSumInfo['売上日']) {
            //インボイス非対応
            $tempInfo["合計欄_右_ラベル_$index"] = '合計金額';
            $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計金額'];
            $index++;
            if ($denpyoSumInfo['合計欄_旧税率_内税込合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_$index"] = '旧税率合計金額';
                $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_旧税率_内税込合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_軽減税率_内税込合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_$index"] = (int)$denpyoSumInfo['合計欄_軽減税率_税率値'] . '%合計金額';
                $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_軽減税率_内税込合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_標準税率_内税込合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_$index"] = (int)$denpyoSumInfo['合計欄_標準税率_税率値'] . '%合計金額';
                $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_標準税率_内税込合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_非課税合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_$index"] = '非課税';
                $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_非課税合計'];
            }
        } elseif ($denpyoSumInfo['消費税計算方法区分'] === '1') {
            //インボイス対応後、税抜計算
            $tempInfo["合計欄_右_ラベル_$index"] = '税抜合計';
            $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_税抜合計'];
            $index++;
            if ($denpyoSumInfo['合計欄_旧税率_税抜合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_$index"] = '旧税率税抜合計';
                $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_旧税率_税抜合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_軽減税率_税抜合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_$index"] = (int)$denpyoSumInfo['合計欄_軽減税率_税率値'] . '%税抜合計';
                $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_軽減税率_税抜合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_標準税率_税抜合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_$index"] = (int)$denpyoSumInfo['合計欄_標準税率_税率値'] . '%税抜合計';
                $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_標準税率_税抜合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_非課税合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_$index"] = '非課税';
                $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_非課税合計'];
            }
        } else {
            //インボイス対応後、税込計算
            $tempInfo["合計欄_右_ラベル_$index"] = '税込合計';
            $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_税込合計'];
            $index++;
            if ($denpyoSumInfo['合計欄_旧税率_税込合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_$index"] = '旧税率税込合計';
                $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_旧税率_税込合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_軽減税率_税込合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_$index"] = (int)$denpyoSumInfo['合計欄_軽減税率_税率値'] . '%税込合計';
                $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_軽減税率_税込合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_標準税率_税込合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_$index"] = (int)$denpyoSumInfo['合計欄_標準税率_税率値'] . '%税込合計';
                $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_標準税率_税込合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_非課税合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_$index"] = '非課税';
                $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_非課税合計'];
            }
        }

        //SQL構築
        $sql = <<<SQL
SELECT
 [V_HF].[改訂番号]
,[V_HF].[ﾕｰｻﾞID] AS [更新ユーザ]
,[V_HF].[更新日付]
,[V_HF].[企業伝票番号] AS [伝票番号]
,[V_HF].[MST_店舗名] AS [店舗名]
,[V_HF].[MST_部門名] AS [部門名]
,[V_HF].[売上日] AS [売上日]
,[V_HF].[伝票区分] AS [区分]
,[V_HF].[MST_仕入先名] AS [仕入先名]
,[V_HF].[MST_営業所名] AS [営業所名]
,[V_HF].[出荷日] AS [納品日]
,:leftLabel_1 AS [合計欄_左_ラベル_1]
,:leftLabel_2 AS [合計欄_左_ラベル_2]
,:leftLabel_3 AS [合計欄_左_ラベル_3]
,:leftLabel_4 AS [合計欄_左_ラベル_4]
,:leftMoney_1 AS [合計欄_左_金額_1]
,:leftMoney_2 AS [合計欄_左_金額_2]
,:leftMoney_3 AS [合計欄_左_金額_3]
,:leftMoney_4 AS [合計欄_左_金額_4]
,:centerLabel_1 AS [合計欄_中_ラベル_1]
,:centerLabel_2 AS [合計欄_中_ラベル_2]
,:centerLabel_3 AS [合計欄_中_ラベル_3]
,:centerLabel_4 AS [合計欄_中_ラベル_4]
,:centerMoney_1 AS [合計欄_中_金額_1]
,:centerMoney_2 AS [合計欄_中_金額_2]
,:centerMoney_3 AS [合計欄_中_金額_3]
,:centerMoney_4 AS [合計欄_中_金額_4]
,:rightLabel_1 AS [合計欄_右_ラベル_1]
,:rightLabel_2 AS [合計欄_右_ラベル_2]
,:rightLabel_3 AS [合計欄_右_ラベル_3]
,:rightLabel_4 AS [合計欄_右_ラベル_4]
,:rightMoney_1 AS [合計欄_右_金額_1]
,:rightMoney_2 AS [合計欄_右_金額_2]
,:rightMoney_3 AS [合計欄_右_金額_3]
,:rightMoney_4 AS [合計欄_右_金額_4]
,[V_HF].[企業CD]
,[V_HF].[営業所CD]
,ISNULL([V_HF].[返品元年月],'') AS [返品元年月]
 FROM [VJ_電子帳簿データHF_納品明細書_仕入先] AS V_HF WITH(NOLOCK)
 WHERE [V_HF].[企業CD] = :kigyoCode
   AND [V_HF].[企業伝票番号] = :denpyoNo
   AND [V_HF].[仕入先CD] = :shiiresakiCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('leftLabel_1', $tempInfo['合計欄_左_ラベル_1']);
        $stmt->bindStrValue('leftLabel_2', $tempInfo['合計欄_左_ラベル_2']);
        $stmt->bindStrValue('leftLabel_3', $tempInfo['合計欄_左_ラベル_3']);
        $stmt->bindStrValue('leftLabel_4', $tempInfo['合計欄_左_ラベル_4']);
        $stmt->bindDecValue('leftMoney_1', $tempInfo['合計欄_左_金額_1']);
        $stmt->bindDecValue('leftMoney_2', $tempInfo['合計欄_左_金額_2']);
        $stmt->bindDecValue('leftMoney_3', $tempInfo['合計欄_左_金額_3']);
        $stmt->bindDecValue('leftMoney_4', $tempInfo['合計欄_左_金額_4']);
        $stmt->bindStrValue('centerLabel_1', $tempInfo['合計欄_中_ラベル_1']);
        $stmt->bindStrValue('centerLabel_2', $tempInfo['合計欄_中_ラベル_2']);
        $stmt->bindStrValue('centerLabel_3', $tempInfo['合計欄_中_ラベル_3']);
        $stmt->bindStrValue('centerLabel_4', $tempInfo['合計欄_中_ラベル_4']);
        $stmt->bindDecValue('centerMoney_1', $tempInfo['合計欄_中_金額_1']);
        $stmt->bindDecValue('centerMoney_2', $tempInfo['合計欄_中_金額_2']);
        $stmt->bindDecValue('centerMoney_3', $tempInfo['合計欄_中_金額_3']);
        $stmt->bindDecValue('centerMoney_4', $tempInfo['合計欄_中_金額_4']);
        $stmt->bindStrValue('rightLabel_1', $tempInfo['合計欄_右_ラベル_1']);
        $stmt->bindStrValue('rightLabel_2', $tempInfo['合計欄_右_ラベル_2']);
        $stmt->bindStrValue('rightLabel_3', $tempInfo['合計欄_右_ラベル_3']);
        $stmt->bindStrValue('rightLabel_4', $tempInfo['合計欄_右_ラベル_4']);
        $stmt->bindDecValue('rightMoney_1', $tempInfo['合計欄_右_金額_1']);
        $stmt->bindDecValue('rightMoney_2', $tempInfo['合計欄_右_金額_2']);
        $stmt->bindDecValue('rightMoney_3', $tempInfo['合計欄_右_金額_3']);
        $stmt->bindDecValue('rightMoney_4', $tempInfo['合計欄_右_金額_4']);
        $stmt->bindIntValue('kigyoCode', $requestData['kigyoCode']);
        $stmt->bindIntValue('denpyoNo', $requestData['denpyoNo']);
        $stmt->bindIntValue('shiiresakiCode', $this->getAspitSession()->workComCode());
        //１行の全項目取得用
        return $stmt->selectFirstRow();

    }

    /**
     * 伝票履歴取得処理。
     *
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectLastDenpyoMeisai(array $requestData): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [MF].[行番号]
,[MF].[MST_企業食材名称] AS [商品名]
,[MF].[MST_規格] AS [規格]
,[MF].[企業食材CD] AS [商品コード]
,[MF].[MST_入数] AS [入数]
,[MF].[発注数量] AS [発注数量]
,(SELECT [M_単位].単位名称 FROM [M_単位] WHERE [M_単位].[単位CD] = [MF].[MST_発注単位]) AS [発注単位]
,(CASE WHEN [HF].[伝票区分] = 1 THEN -1 ELSE 1 END * [MF].[出荷数量]) AS [納品数量]
,(SELECT [M_単位].単位名称 FROM [M_単位] WHERE [M_単位].[単位CD] = [MF].[MST_単価単位]) AS [単位]
,CASE WHEN dbo.fn_GetGetsudo([HF].[売上日],[M_企業仕入先].[締日],1) < [M_企業仕入先].[消費税計算方法切替月度]
       THEN [MF].[店舗売上単価]
       ELSE CASE WHEN [HF].[MST_消費税計算方法区分] = 1 THEN [MF].[店舗税抜単価]
                 WHEN [HF].[MST_消費税計算方法区分] = 2 THEN [MF].[店舗税抜単価] + [MF].[店舗単価消費税]
                 ELSE 0
            END
 END AS [税抜単価]
,CASE WHEN [HF].[伝票区分] = 1 THEN -1 ELSE 1 END *
 CASE
     WHEN dbo.fn_GetGetsudo([HF].[売上日],[M_企業仕入先].[締日],1) < [M_企業仕入先].[消費税計算方法切替月度]
       THEN [MF].[店舗売上金額]
     WHEN [HF].[MST_消費税計算方法区分] = 1 AND [MF].[消費税区分] = 1
       THEN dbo.fn_金額計算_整数端数処理([MF].[店舗税抜単価] * [MF].[売上数量], [M_企業仕入先].[合計端数桁数], [M_企業仕入先].[合計端数処理区分])
     WHEN [HF].[MST_消費税計算方法区分] = 2 AND [MF].[消費税区分] = 0
       THEN dbo.fn_金額計算_整数端数処理(([MF].[店舗税抜単価] + [MF].[店舗単価消費税]) * [MF].[売上数量], [M_企業仕入先].[合計端数桁数], [M_企業仕入先].[合計端数処理区分])
     ELSE [MF].[店舗売上金額]
 END AS [金額]
,CASE WHEN [MF].[消費税区分] = 2 THEN 0
      ELSE CASE WHEN [MF].[消費税率区分] = 1 OR [HF].[旧税率ﾌﾗｸﾞ] = 1
                THEN ISNULL([HF].[消費税率], 0)
                ELSE ISNULL([HF].[消費税率_軽減], 0)
           END
 END AS [税率]
,ISNULL([MF].[出荷明細備考],'') AS [明細備考]
,[MF].[摘要文言]
 FROM [J_電子帳簿データHF_納品明細書_仕入先] AS HF WITH(NOLOCK)
 LEFT JOIN [J_電子帳簿データMF_納品明細書_仕入先] AS MF WITH(NOLOCK)
   ON  [HF].[企業CD] = [MF].[企業CD]
   AND [HF].[企業伝票番号] = [MF].[企業伝票番号]
 INNER JOIN [M_企業仕入先] WITH(NOLOCK)
   ON  [HF].[企業CD] = [M_企業仕入先].[企業CD]
   AND [HF].[仕入先CD] = [M_企業仕入先].[仕入先CD]
WHERE [HF].[企業CD] = :kigyoCode
  AND [HF].[企業伝票番号] = :denpyoNo
  AND [HF].[仕入先CD] = :shiiresakiCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $requestData['kigyoCode']);
        $stmt->bindIntValue('denpyoNo', $requestData['denpyoNo']);
        $stmt->bindIntValue('shiiresakiCode', $this->getAspitSession()->workComCode());
        //複数項目取得
        return $stmt->selectArrayData();

    }

    /**
     * 伝票履歴取得処理。(履歴伝票取得)
     *
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array             履歴伝票リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectHistoryDenpyoList(array $requestData): array
    {
        $denpyoData = [];

        //履歴伝票を取得(S_履歴_電子帳簿データ_納品明細書_企業から)
        //ヘッダーを取得
        $headerData = $this->selectHistoryDenpyo($requestData);
        foreach ($headerData as $row) {
            //伝票別税種別合計情報を取得
            $row += $this->selectHistoryDenpyoSumInfo($row);
            //伝票毎に明細を取得
            $denpyoMeisaiData = $this->selectHistoryDenpyoMeisai($row);
            $row += ['MeisaiList' => $denpyoMeisaiData];
            $denpyoData[] = $row;
        }
        return $denpyoData;
    }

    /**
     * 伝票履歴取得処理。
     * 履歴伝票を取得
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectHistoryDenpyo(array $requestData): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [V_LOG_HF].[改訂番号]
,[V_LOG_HF].[ﾕｰｻﾞID] AS [更新ユーザ]
,[V_LOG_HF].[更新日付]
,[V_LOG_HF].[企業CD]
,[V_LOG_HF].[企業伝票番号] AS [伝票番号]
,[V_LOG_HF].[MST_店舗名] AS [店舗名]
,[V_LOG_HF].[MST_部門名] AS [部門名]
,[V_LOG_HF].[売上日] AS [売上日]
,[V_LOG_HF].[伝票区分] AS [区分]
,[V_LOG_HF].[MST_仕入先名] AS [仕入先名]
,[V_LOG_HF].[MST_営業所名] AS [営業所名]
,[V_LOG_HF].[出荷日] AS [納品日]
,[V_LOG_HF].[店舗伝票金額_税抜] AS [税別合計]
,[V_LOG_HF].[店舗伝票金額_消費税] AS [消費税]
,[V_LOG_HF].[店舗伝票金額_税込] AS [税込合計]
,[V_LOG_HF].[店舗伝票金額_軽減税率_税抜] AS [8%対象合計]
,[V_LOG_HF].[店舗伝票金額_軽減税率_消費税] AS [8%消費税]
,[V_LOG_HF].[店舗伝票金額_軽減税率_税込] AS [8%税込合計]
,[V_LOG_HF].[店舗伝票金額_標準税率_税抜] AS [10%対象合計]
,[V_LOG_HF].[店舗伝票金額_標準税率_消費税] AS [10%消費税]
,[V_LOG_HF].[店舗伝票金額_標準税率_税込] AS [10%税込合計]
,[V_LOG_HF].[店舗伝票金額_非課税対象] AS [非課税]
,ISNULL([V_LOG_HF].[返品元年月], '') AS [返品元年月]
 FROM [VJ_履歴_電子帳簿データHF_納品明細書_仕入先] AS V_LOG_HF WITH(NOLOCK)
 WHERE [V_LOG_HF].[企業CD] = :kigyoCode
   AND [V_LOG_HF].[企業伝票番号] = :denpyoNo
   AND [V_LOG_HF].[仕入先CD] = :shiiresakiCode
 ORDER BY [V_LOG_HF].[改訂番号] DESC
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $requestData['kigyoCode']);
        $stmt->bindIntValue('denpyoNo', $requestData['denpyoNo']);
        $stmt->bindIntValue('shiiresakiCode', $this->getAspitSession()->workComCode());
        //１行の全項目取得用
        return $stmt->selectArrayData();

    }

    /**
     * 伝票詳細履歴レイヤー用、伝票別税種別合計情報を取得
     *
     * @param array $row selectHistoryDenpyo()で取得した履歴伝票
     * @return  array 伝票別税種別合計情報
     * @throws AspitDatabaseException|AspitNoRecordException DBエラー発生時
     */
    private function selectHistoryDenpyoSumInfo(array $row): array
    {
        //伝票別税種別合計情報を取得
        //SQL構築
        $sql = <<<SQL
SELECT
 [V_LOG_HF].企業CD
 ,[V_LOG_HF].企業伝票番号
 ,[V_LOG_HF].[MST_消費税計算区分] AS [税出力区分]
 ,[V_LOG_HF].[店舗伝票金額_内税込] AS 合計金額
 ,[V_LOG_HF].[店舗伝票金額_税抜] AS [合計欄_税抜合計]
 ,[V_LOG_HF].[店舗伝票金額_消費税] AS [合計欄_消費税]
 ,[V_LOG_HF].[店舗伝票金額_税込] AS [合計欄_税込合計]
 ,[V_LOG_HF].[店舗伝票金額_旧税率_税抜] AS [合計欄_旧税率_税抜合計]
 ,[V_LOG_HF].[店舗伝票金額_旧税率_消費税] AS [合計欄_旧税率_消費税]
 ,[V_LOG_HF].[店舗伝票金額_旧税率_税込] AS [合計欄_旧税率_税込合計]
 ,[V_LOG_HF].[店舗伝票金額_旧税率_内税対象] + [V_LOG_HF].[店舗伝票金額_旧税率_外税対象] AS [合計欄_旧税率_内税込合計]
 ,CASE WHEN  [V_LOG_HF].[店舗伝票金額_旧税率_税込]  = 0 THEN [V_LOG_HF].[消費税率_軽減] ELSE 0 END AS 合計欄_軽減税率_税率値
 ,[V_LOG_HF].[店舗伝票金額_軽減税率_税抜] AS [合計欄_軽減税率_税抜合計]
 ,[V_LOG_HF].[店舗伝票金額_軽減税率_消費税] AS [合計欄_軽減税率_消費税]
 ,[V_LOG_HF].[店舗伝票金額_軽減税率_税込] AS [合計欄_軽減税率_税込合計]
 ,[V_LOG_HF].[店舗伝票金額_軽減税率_内税対象] + [V_LOG_HF].[店舗伝票金額_軽減税率_外税対象] AS [合計欄_軽減税率_内税込合計]
 ,CASE WHEN [V_LOG_HF].[店舗伝票金額_旧税率_税込] = 0 THEN [V_LOG_HF].[消費税率] ELSE 0 END AS 合計欄_標準税率_税率値
 ,[V_LOG_HF].[店舗伝票金額_標準税率_税抜] AS [合計欄_標準税率_税抜合計]
 ,[V_LOG_HF].[店舗伝票金額_標準税率_消費税] AS [合計欄_標準税率_消費税]
 ,[V_LOG_HF].[店舗伝票金額_標準税率_税込] AS [合計欄_標準税率_税込合計]
 ,[V_LOG_HF].[店舗伝票金額_標準税率_内税対象] + [V_LOG_HF].[店舗伝票金額_標準税率_外税対象] AS [合計欄_標準税率_内税込合計]
 ,[V_LOG_HF].[店舗伝票金額_非課税対象] AS [合計欄_非課税合計]
 ,[V_LOG_HF].[MST_消費税計算方法区分] AS [消費税計算方法区分]
 ,LEFT(dbo.fn_GetGetsudoHanni2([M_企業仕入先].[消費税計算方法切替月度],[M_企業仕入先].[締日],1), 10) AS [消費税計算方法切替日]
 ,[V_LOG_HF].旧税率ﾌﾗｸﾞ
 ,[V_LOG_HF].売上日
 FROM [VJ_履歴_電子帳簿データHF_納品明細書_仕入先] AS V_LOG_HF WITH(NOLOCK)
 INNER JOIN [M_企業仕入先] WITH(NOLOCK)
    ON [M_企業仕入先].[企業CD] = [V_LOG_HF].[企業CD]
   AND [M_企業仕入先].[仕入先CD] = [V_LOG_HF].[仕入先CD]
 WHERE [V_LOG_HF].[企業CD] = :kigyoCode
   AND [V_LOG_HF].[企業伝票番号] = :denpyoNo
   AND [V_LOG_HF].[仕入先CD] = :shiiresakiCode
   AND [V_LOG_HF].[改訂番号] = :historyNo
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $row['企業CD']);
        $stmt->bindIntValue('denpyoNo', $row['伝票番号']);
        $stmt->bindIntValue('shiiresakiCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('historyNo', $row['改訂番号']);
        //複数項目取得
        $denpyoSumInfo = $stmt->selectFirstRow();

        //1：合計行、2：旧税率、3：軽減/標準/非課税
        $tempInfo = [
            '合計欄_左_ラベル_1'  => '',
            '合計欄_左_ラベル_2'  => '',
            '合計欄_左_ラベル_3'  => '',
            '合計欄_左_ラベル_4'  => '',
            '合計欄_左_金額_1' => '0',
            '合計欄_左_金額_2' => '0',
            '合計欄_左_金額_3' => '0',
            '合計欄_左_金額_4' => '0',
            '合計欄_中_ラベル_1'  => '',
            '合計欄_中_ラベル_2'  => '',
            '合計欄_中_ラベル_3'  => '',
            '合計欄_中_ラベル_4'  => '',
            '合計欄_中_金額_1' => '0',
            '合計欄_中_金額_2' => '0',
            '合計欄_中_金額_3' => '0',
            '合計欄_中_金額_4' => '0',
            '合計欄_右_ラベル_1'  => '',
            '合計欄_右_ラベル_2'  => '',
            '合計欄_右_ラベル_3'  => '',
            '合計欄_右_ラベル_4'  => '',
            '合計欄_右_金額_1' => '0',
            '合計欄_右_金額_2' => '0',
            '合計欄_右_金額_3' => '0',
            '合計欄_右_金額_4' => '0',
        ];

        $index = 1;
        if ($denpyoSumInfo['税出力区分'] === '1') {
            //[M_企業仕入先].[消費得字計算区分]が伝票単位
            $tempInfo["合計欄_左_ラベル_$index"] = '税抜合計';
            $tempInfo["合計欄_左_金額_$index"] = $denpyoSumInfo['合計欄_税抜合計'];
            $tempInfo["合計欄_中_ラベル_$index"] = '消費税';
            $tempInfo["合計欄_中_金額_$index"] = $denpyoSumInfo['合計欄_消費税'];
            $tempInfo["合計欄_右_ラベル_$index"] = '税込合計';
            $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_税込合計'];
            $index++;
            if ($denpyoSumInfo['合計欄_旧税率_税込合計'] !== '0') {
                $tempInfo["合計欄_左_ラベル_$index"] = '旧税率対象合計';
                $tempInfo["合計欄_左_金額_$index"] = $denpyoSumInfo['合計欄_旧税率_税抜合計'];
                $tempInfo["合計欄_中_ラベル_$index"] = '旧税率消費税';
                $tempInfo["合計欄_中_金額_$index"] = $denpyoSumInfo['合計欄_旧税率_消費税'];
                $tempInfo["合計欄_右_ラベル_$index"] = '旧税率税込合計';
                $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_旧税率_税込合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_軽減税率_税込合計'] !== '0') {
                $tempInfo["合計欄_左_ラベル_$index"] = (int)$denpyoSumInfo['合計欄_軽減税率_税率値'] . '%対象合計';
                $tempInfo["合計欄_左_金額_$index"] = $denpyoSumInfo['合計欄_軽減税率_税抜合計'];
                $tempInfo["合計欄_中_ラベル_$index"] = (int)$denpyoSumInfo['合計欄_軽減税率_税率値'] . '%対象消費税';
                $tempInfo["合計欄_中_金額_$index"] = $denpyoSumInfo['合計欄_軽減税率_消費税'];
                $tempInfo["合計欄_右_ラベル_$index"] = (int)$denpyoSumInfo['合計欄_軽減税率_税率値'] . '%税込合計';
                $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_軽減税率_税込合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_標準税率_税込合計'] !== '0') {
                $tempInfo["合計欄_左_ラベル_$index"] = (int)$denpyoSumInfo['合計欄_標準税率_税率値'] . '%対象合計';
                $tempInfo["合計欄_左_金額_$index"] = $denpyoSumInfo['合計欄_標準税率_税抜合計'];
                $tempInfo["合計欄_中_ラベル_$index"] = (int)$denpyoSumInfo['合計欄_標準税率_税率値'] . '%対象消費税';
                $tempInfo["合計欄_中_金額_$index"] = $denpyoSumInfo['合計欄_標準税率_消費税'];
                $tempInfo["合計欄_右_ラベル_$index"] = (int)$denpyoSumInfo['合計欄_標準税率_税率値'] . '%税込合計';
                $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_標準税率_税込合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_非課税合計'] !== '0') {
                $tempInfo["合計欄_左_ラベル_$index"] = '非課税';
                $tempInfo["合計欄_左_金額_$index"] = $denpyoSumInfo['合計欄_非課税合計'];
            }
        } elseif ($denpyoSumInfo['消費税計算方法切替日'] > $denpyoSumInfo['売上日']) {
            //インボイス非対応
            $tempInfo["合計欄_右_ラベル_$index"] = '合計金額';
            $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計金額'];
            $index++;
            if ($denpyoSumInfo['合計欄_旧税率_内税込合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_$index"] = '旧税率合計金額';
                $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_旧税率_内税込合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_軽減税率_内税込合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_$index"] = (int)$denpyoSumInfo['合計欄_軽減税率_税率値'] . '%合計金額';
                $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_軽減税率_内税込合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_標準税率_内税込合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_$index"] = (int)$denpyoSumInfo['合計欄_標準税率_税率値'] . '%合計金額';
                $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_標準税率_内税込合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_非課税合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_$index"] = '非課税';
                $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_非課税合計'];
            }
        } elseif ($denpyoSumInfo['消費税計算方法区分'] === '1') {
            //インボイス対応後、税抜計算
            $tempInfo["合計欄_右_ラベル_$index"] = '税抜合計';
            $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_税抜合計'];
            $index++;
            if ($denpyoSumInfo['合計欄_旧税率_税抜合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_$index"] = '旧税率税抜合計';
                $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_旧税率_税抜合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_軽減税率_税抜合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_$index"] = (int)$denpyoSumInfo['合計欄_軽減税率_税率値'] . '%税抜合計';
                $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_軽減税率_税抜合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_標準税率_税抜合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_$index"] = (int)$denpyoSumInfo['合計欄_標準税率_税率値'] . '%税抜合計';
                $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_標準税率_税抜合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_非課税合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_$index"] = '非課税';
                $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_非課税合計'];
            }
        } else {
            //インボイス対応後、税込計算
            $tempInfo["合計欄_右_ラベル_$index"] = '税込合計';
            $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_税込合計'];
            $index++;
            if ($denpyoSumInfo['合計欄_旧税率_税込合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_$index"] = '旧税率税込合計';
                $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_旧税率_税込合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_軽減税率_税込合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_$index"] = (int)$denpyoSumInfo['合計欄_軽減税率_税率値'] . '%税込合計';
                $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_軽減税率_税込合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_標準税率_税込合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_$index"] = (int)$denpyoSumInfo['合計欄_標準税率_税率値'] . '%税込合計';
                $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_標準税率_税込合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_非課税合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_$index"] = '非課税';
                $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_非課税合計'];
            }
        }
        return $tempInfo;
    }

    /**
     * 伝票履歴取得処理。
     * 履歴伝票を取得
     *
     * @param array $row selectHistoryDenpyo()で取得した履歴伝票
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectHistoryDenpyoMeisai(array $row): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [LOG_MF].[行番号]
,[MF].[MST_企業食材名称] AS [商品名]
,[MF].[MST_規格] AS [規格]
,[MF].[企業食材CD] AS [商品コード]
,[MF].[MST_入数] AS [入数]
,[MF].[発注数量] AS [発注数量]
,(SELECT [M_単位].単位名称 FROM [M_単位] WHERE [M_単位].[単位CD] = [MF].[MST_発注単位]) AS [発注単位]
,CASE WHEN [V_LOG_HF].[伝票区分] = 1 THEN -1 ELSE 1 END * [LOG_MF].[出荷数量] AS [納品数量]
,(SELECT [M_単位].単位名称 FROM [M_単位] WHERE [M_単位].[単位CD] = [MF].[MST_単価単位]) AS [単位]
,CASE WHEN dbo.fn_GetGetsudo([V_LOG_HF].[売上日],[M_企業仕入先].[締日],1) < [M_企業仕入先].[消費税計算方法切替月度]
       THEN [LOG_MF].[店舗売上単価]
       ELSE CASE WHEN [V_LOG_HF].[MST_消費税計算方法区分] = 1 THEN [LOG_MF].[店舗税抜単価]
                 WHEN [V_LOG_HF].[MST_消費税計算方法区分] = 2 THEN [LOG_MF].[店舗税抜単価] + [LOG_MF].[店舗単価消費税]
                 ELSE 0
            END
 END AS [税抜単価]
,CASE WHEN [V_LOG_HF].[伝票区分] = 1 THEN -1 ELSE 1 END *
 CASE
     WHEN dbo.fn_GetGetsudo([V_LOG_HF].[売上日],[M_企業仕入先].[締日],1) < [M_企業仕入先].[消費税計算方法切替月度]
       THEN [LOG_MF].[店舗売上金額]
     WHEN [V_LOG_HF].[MST_消費税計算方法区分] = 1 AND [LOG_MF].[消費税区分] = 1
       THEN dbo.fn_金額計算_整数端数処理([LOG_MF].[店舗税抜単価] * [LOG_MF].[売上数量], [M_企業仕入先].[合計端数桁数], [M_企業仕入先].[合計端数処理区分])
     WHEN [V_LOG_HF].[MST_消費税計算方法区分] = 2 AND [LOG_MF].[消費税区分] = 0
       THEN dbo.fn_金額計算_整数端数処理(([LOG_MF].[店舗税抜単価] + [LOG_MF].[店舗単価消費税]) * [LOG_MF].[売上数量], [M_企業仕入先].[合計端数桁数], [M_企業仕入先].[合計端数処理区分])
     ELSE [LOG_MF].[店舗売上金額]
 END AS [金額]
,CASE WHEN [LOG_MF].[消費税区分] = 2 THEN 0
      ELSE CASE WHEN [LOG_MF].[消費税率区分] = 1 OR [V_LOG_HF].[旧税率ﾌﾗｸﾞ] = 1
                THEN ISNULL([V_LOG_HF].[消費税率], 0)
                ELSE ISNULL([V_LOG_HF].[消費税率_軽減], 0)
           END
 END AS [税率]
,ISNULL([LOG_MF].[出荷明細備考],'') AS [明細備考]
,[MF].[摘要文言]
 FROM [VJ_履歴_電子帳簿データHF_納品明細書_仕入先] AS V_LOG_HF WITH(NOLOCK)
 LEFT JOIN [J_履歴_電子帳簿データMF_納品明細書_仕入先] AS LOG_MF WITH(NOLOCK)
   ON  [V_LOG_HF].[企業CD] = [LOG_MF].[企業CD]
   AND [V_LOG_HF].[企業伝票番号] = [LOG_MF].[企業伝票番号]
   AND [V_LOG_HF].[改訂番号] = [LOG_MF].[改訂番号]
 LEFT JOIN [J_電子帳簿データMF_納品明細書_仕入先] AS MF WITH(NOLOCK)
   ON  [V_LOG_HF].[企業CD] = [MF].[企業CD]
   AND [V_LOG_HF].[企業伝票番号] = [MF].[企業伝票番号]
   AND [LOG_MF].[行番号] = [MF].[行番号]
 INNER JOIN [M_企業仕入先] WITH(NOLOCK)
   ON  [V_LOG_HF].[企業CD] = [M_企業仕入先].[企業CD]
   AND [V_LOG_HF].[仕入先CD] = [M_企業仕入先].[仕入先CD]
 WHERE [V_LOG_HF].[企業CD] = :kigyoCode
   AND [V_LOG_HF].[企業伝票番号] = :denpyoNo
   AND [V_LOG_HF].[仕入先CD] = :shiiresakiCode
   AND [V_LOG_HF].[改訂番号] = :historyNo
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $row['企業CD']);
        $stmt->bindIntValue('denpyoNo', $row['伝票番号']);
        $stmt->bindIntValue('shiiresakiCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('historyNo', $row['改訂番号']);
        //複数項目取得
        return $stmt->selectArrayData();

    }

    /**
     * M_企業仕入先.店舗仕入先単価設定区分を取得
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return string            1:単価・金額を非表示、0:単価・金額を表示
     * @throws AspitNoRecordException レコードなし時。null時。
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectTenpoShiireTankaShowKubun(array $requestData): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 CASE [M_企業仕入先].[店舗仕入単価設定区分]
     WHEN 1 THEN 0
     ELSE 1
 END AS [金額表示ﾌﾗｸﾞ]
 FROM [M_企業仕入先] WITH(NOLOCK)
WHERE [企業CD] = :kigyoCode
  AND [仕入先CD] = :shiiresakiCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $requestData['kigyoCode']);
        $stmt->bindIntValue('shiiresakiCode', $this->getAspitSession()->workComCode());
        //複数項目取得
        return $stmt->selectFirstData();
    }

    //endregion

    //region kickExePreviewメソッドでの利用を想定したサンプルメソッド

    //region SVJ_納品明細書k_通常伝票、SVJ_納品明細書k登録処理。（伝票詳細履歴レイヤーのプレビュー押下）
    /**
     * SVJ_納品明細書k_通常伝票、SVJ_納品明細書k登録処理。（伝票詳細履歴レイヤーのプレビュー押下）
     * 伝票詳細履歴レイヤのプレビュー押下時に単票(6行明細)を登録
     *
     * @param string $createDateTime [ワークテーブル].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertSingleWorkTableFromDenpyoLayer(string $createDateTime, array $criteria): int
    {
        //SVJ_納品明細書k_通常伝票の事前削除
        $this->deleteWorkTable($createDateTime, "0");

        //登録確認
        if ($criteria['isNew']) {
            //INSERT実行(J_電子帳簿データ_納品明細書_仕入先から取得)
            return $this->insertSingleOneByCriteria($createDateTime, $criteria);
        } else {
            //INSERT実行(S_履歴_電子帳簿データ_納品明細書_企業から取得)
            return $this->insertSingleWorkTableHistory($createDateTime, $criteria);
        }
    }

    /**
     * SVJ_納品明細書k_通常伝票の登録処理。
     *
     *
     * @param string $createDateTime [SVJ_納品明細書k_通常伝票].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     * @noinspection SqlConstantExpression 誤検知の警告「条件 '[V_HF].[企業CD] IS NULL' は常に 'false' です」を抑止
     */
    private function insertSingleOneByCriteria(string $createDateTime, array $criteria): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [SVJ_納品明細書k_通常伝票]
([SESSIONID]
,[作成日時]
,[サーバー名]
,[企業CD]
,[企業名]
,[FCｵｰﾅｰ企業優先ﾌﾗｸﾞ]
,[FCｵｰﾅｰ企業CD]
,[FCｵｰﾅｰ企業名]
,[店舗CD]
,[店舗名]
,[部門CD]
,[部門名称]
,[伝票番号]
,[伝票区分]
,[仕入先CD]
,[仕入先名]
,[営業所CD]
,[営業所名]
,[売上日]
,[発注日]
,[納品日]
,[行番号]
,[企業食材CD]
,[企業食材名称]
,[業者食材CD]
,[業者食材名称]
,[規格]
,[入数]
,[発注数量]
,[発注単位]
,[単位]
,[納品数量]
,[単価]
,[食材合計金額]
,[消費税]
,[合計金額]
,[店舗仕入単価設定区分]
,[選択ﾌﾗｸﾞ]
,[伝票発行区分]
,[更新ﾌﾗｸﾞ]
,[配送ﾊﾟﾀｰﾝCD]
,[配送ﾊﾟﾀｰﾝ名称]
,[伝票判定区分]
,[伝票符号]
,[税出力区分]
,[外税対象金額]
,[伝票金額]
,[納品先CD]
,[納品先名称]
,[納品先住所]
,[摘要文言]
,[税率]
,[出荷明細備考]
,[単価ラベル]
,[合計欄_税抜合計]
,[合計欄_消費税]
,[合計欄_税込合計]
,[合計欄_旧税率_税抜合計]
,[合計欄_旧税率_消費税]
,[合計欄_旧税率_税込合計]
,[合計欄_旧税率_内税込合計]
,[合計欄_軽減税率_税率値]
,[合計欄_軽減税率_税抜合計]
,[合計欄_軽減税率_消費税]
,[合計欄_軽減税率_税込合計]
,[合計欄_軽減税率_内税込合計]
,[合計欄_標準税率_税率値]
,[合計欄_標準税率_税抜合計]
,[合計欄_標準税率_消費税]
,[合計欄_標準税率_税込合計]
,[合計欄_標準税率_内税込合計]
,[合計欄_非課税合計]
,[消費税計算方法区分]
,[消費税計算方法切替日]
,[適格請求書発行事業者番号]
,[返品元年月]
,[旧税率ﾌﾗｸﾞ]
,[表示順用配送ﾙｰﾄCD]
,[表示順用優先順位]
,[改訂番号]
)
SELECT
 :aspitId AS [SESSIONID]
,:createDateTime AS [作成日時]
,:serverName AS [サーバー名]
,[V_HF].[企業CD]
,[V_HF].[MST_企業名] AS [企業名]
,[V_HF].[MST_FCｵｰﾅｰ企業優先ﾌﾗｸﾞ] AS [FCｵｰﾅｰ企業優先ﾌﾗｸﾞ]
,[V_HF].[MST_FCｵｰﾅｰ企業CD] AS [FCｵｰﾅｰ企業CD]
,[V_HF].[MST_FCｵｰﾅｰ企業名] AS [FCｵｰﾅｰ企業名]
,[V_HF].[店舗CD]
,[V_HF].[MST_店舗名] AS [店舗名]
,[V_HF].[部門CD]
,[V_HF].[MST_部門名] AS [部門名]
,[V_HF].[企業伝票番号] AS [伝票番号]
,[V_HF].[伝票区分]
,[V_HF].[仕入先CD]
,[V_HF].[MST_仕入先名] AS [仕入先名]
,[V_HF].[営業所CD]
,[V_HF].[MST_営業所名] AS [営業所名]
,[V_HF].[売上日]
,[V_HF].[発注日]
,[V_HF].[出荷日] AS [納品日]
,[MF].[行番号]
,[MF].[企業食材CD]
,[MF].[MST_企業食材名称] AS [企業食材名]
,[MF].[業者食材CD]
,[MF].[MST_業者食材名称] AS [業者食材名]
,[MF].[MST_規格] AS [規格]
,[MF].[MST_入数] AS [入数]
,[MF].[発注数量]
,(SELECT [M_単位].単位名称 FROM [M_単位] WHERE [M_単位].[単位CD] = [MF].[MST_発注単位]) AS [発注単位]
,(SELECT [M_単位].単位名称 FROM [M_単位] WHERE [M_単位].[単位CD] = [MF].[MST_単価単位]) AS [単位]
,CASE WHEN [V_HF].[伝票区分] = 1
    THEN -[MF].[出荷数量]
    ELSE [MF].[出荷数量]
 END AS [納品数量]
,CASE WHEN dbo.fn_GetGetsudo([V_HF].[売上日],[M_企業仕入先].[締日],1) < [M_企業仕入先].[消費税計算方法切替月度]
       THEN [MF].[店舗売上単価]
       ELSE CASE WHEN [V_HF].[MST_消費税計算方法区分] = 1 THEN [MF].[店舗税抜単価]
                 WHEN [V_HF].[MST_消費税計算方法区分] = 2 THEN [MF].[店舗税抜単価] + [MF].[店舗単価消費税]
                 ELSE 0
            END
 END AS [単価]
,CASE WHEN [V_HF].[伝票区分] = 1 THEN -1 ELSE 1 END *
 CASE
     WHEN dbo.fn_GetGetsudo([V_HF].[売上日],[M_企業仕入先].[締日],1) < [M_企業仕入先].[消費税計算方法切替月度]
       THEN [MF].[店舗売上金額]
     WHEN [V_HF].[MST_消費税計算方法区分] = 1 AND [MF].[消費税区分] = 1
       THEN dbo.fn_金額計算_整数端数処理([MF].[店舗税抜単価] * [MF].[売上数量], [M_企業仕入先].[合計端数桁数], [M_企業仕入先].[合計端数処理区分])
     WHEN [V_HF].[MST_消費税計算方法区分] = 2 AND [MF].[消費税区分] = 0
       THEN dbo.fn_金額計算_整数端数処理(([MF].[店舗税抜単価] + [MF].[店舗単価消費税]) * [MF].[売上数量], [M_企業仕入先].[合計端数桁数], [M_企業仕入先].[合計端数処理区分])
     ELSE [MF].[店舗売上金額]
 END AS [食材合計金額]
,CASE WHEN dbo.fn_GetGetsudo([V_HF].[売上日],[M_企業仕入先].[締日], 1) < [M_企業仕入先].[消費税計算方法切替月度]
    THEN [V_HF].[店舗伝票金額_外税消費税]
    ELSE [V_HF].[店舗伝票金額_外税消費税] + [V_HF].[店舗伝票金額_内税消費税]
 END AS [消費税]
,[V_HF].[店舗伝票金額_内税込] AS [合計金額]
,[M_企業仕入先].[店舗仕入単価設定区分]
,0 AS [選択ﾌﾗｸﾞ]
,1 AS [伝票発行区分]
,[V_HF].[更新ﾌﾗｸﾞ] AS [更新ﾌﾗｸﾞ]
,IsNull([V_HF].[配送ﾊﾟﾀｰﾝCD],-999) AS [配送ﾊﾟﾀｰﾝCD]
,CASE WHEN [V_HF].[配送ﾊﾟﾀｰﾝCD] IS NULL
    THEN ''
    ELSE (CASE WHEN [V_HF].[配送ﾊﾟﾀｰﾝCD] = 0
            THEN '基本配送'
            ELSE [M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝ名称]
          END)
 END AS [配送ﾊﾟﾀｰﾝ名称]
,CASE WHEN [V_HF].[企業CD] IS NULL
    THEN 0
    ELSE 1
 END AS [伝票判定区分]
,CASE WHEN [V_HF].[伝票区分]=1 THEN -1 ELSE 1 END AS [伝票符号]
,[V_HF].[MST_消費税計算区分] AS [税出力区分]
,[V_HF].[店舗伝票金額_外税対象] AS [外税対象金額]
,[V_HF].[伝票金額_内税込] AS 伝票金額
,CASE WHEN LEFT([V_HF].[MST_納品先名], 1) = 1 THEN [M_納品先].[納品先CD] ELSE '' END AS [納品先CD]
,CASE WHEN LEFT([V_HF].[MST_納品先名], 1) = 1 THEN SUBSTRING([V_HF].[MST_納品先名], 2, LEN([V_HF].[MST_納品先名]) - 1) ELSE '' END AS [納品先名称]
,CASE WHEN LEFT([V_HF].[MST_納品先名], 1) = 1 THEN SUBSTRING([V_HF].[MST_納品先住所], 2, LEN([V_HF].[MST_納品先住所]) - 1) ELSE '' END AS [納品先住所]
,CASE WHEN [V_HF].[企業CD] IS NULL
    THEN [MF].[摘要文言]
    ELSE ''
 END AS [摘要文言]
,CASE WHEN [MF].[消費税区分] = 2 THEN 0
      ELSE CASE WHEN [MF].[消費税率区分] = 1 OR [V_HF].[旧税率ﾌﾗｸﾞ] = 1
                THEN ISNULL([V_HF].[消費税率], 0)
                ELSE ISNULL([V_HF].[消費税率_軽減], 0)
           END
 END AS [税率]
,ISNULL([MF].[出荷明細備考],'') AS [出荷明細備考]
,CASE
    WHEN [V_HF].[MST_消費税計算方法区分] = 1
      THEN '税抜単価'
    WHEN [V_HF].[MST_消費税計算方法区分] = 2
      THEN '税込単価'
   ELSE ''
 END AS [単価ラベル]
,[V_HF].[店舗伝票金額_税抜]  AS [合計欄_税抜合計]
,[V_HF].[店舗伝票金額_消費税]  AS [合計欄_消費税]
,[V_HF].[店舗伝票金額_税込]  AS [合計欄_税込合計]
,[V_HF].[店舗伝票金額_旧税率_税抜]  AS [合計欄_旧税率_税抜合計]
,[V_HF].[店舗伝票金額_旧税率_消費税]  AS [合計欄_旧税率_消費税]
,[V_HF].[店舗伝票金額_旧税率_税込] AS [合計欄_旧税率_税込合計]
,[V_HF].[店舗伝票金額_旧税率_内税対象] + [V_HF].[店舗伝票金額_旧税率_外税対象] AS [合計欄_旧税率_内税込合計]
,[V_HF].[消費税率_軽減] AS [合計欄_軽減税率_税率値]
,[V_HF].[店舗伝票金額_軽減税率_税抜] AS [合計欄_軽減税率_税抜合計]
,[V_HF].[店舗伝票金額_軽減税率_消費税] AS [合計欄_軽減税率_消費税]
,[V_HF].[店舗伝票金額_軽減税率_税込] AS [合計欄_軽減税率_税込合計]
,[V_HF].[店舗伝票金額_軽減税率_内税対象] + [V_HF].[店舗伝票金額_軽減税率_外税対象] AS [合計欄_軽減税率_内税込合計]
,[V_HF].[消費税率] AS [合計欄_標準税率_税率値]
,[V_HF].[店舗伝票金額_標準税率_税抜] AS [合計欄_標準税率_税抜合計]
,[V_HF].[店舗伝票金額_標準税率_消費税] AS [合計欄_標準税率_消費税]
,[V_HF].[店舗伝票金額_標準税率_税込] AS [合計欄_標準税率_税込合計]
,[V_HF].[店舗伝票金額_標準税率_内税対象] + [V_HF].[店舗伝票金額_標準税率_外税対象] AS [合計欄_標準税率_内税込合計]
,[V_HF].[店舗伝票金額_非課税対象] AS [合計欄_非課税合計]
,[V_HF].[MST_消費税計算方法区分] AS [消費税計算方法区分]
,LEFT(dbo.fn_GetGetsudoHanni2([M_企業仕入先].[消費税計算方法切替月度],[M_企業仕入先].[締日],1), 10) AS [消費税計算方法切替日]
,[V_HF].[MST_適格請求書発行事業者番号] AS [適格請求書発行事業者番号]
,ISNULL([V_HF].[返品元年月],'') AS [返品元年月]
,[V_HF].[旧税率ﾌﾗｸﾞ] AS [旧税率ﾌﾗｸﾞ]
,9999 AS [表示順用配送ﾙｰﾄCD]
,9999 AS [表示順用優先順位]
,[V_HF].[改訂番号]
 FROM [VJ_電子帳簿データHF_納品明細書_仕入先] AS V_HF WITH(NOLOCK)
 LEFT JOIN [J_電子帳簿データMF_納品明細書_仕入先] AS MF WITH(NOLOCK)
   ON  [V_HF].[企業CD] = [MF].[企業CD]
   AND [V_HF].[企業伝票番号] = [MF].[企業伝票番号]
 INNER JOIN [M_企業仕入先] WITH(NOLOCK)
   ON  [M_企業仕入先].[企業CD] = [V_HF].[企業CD]
   AND [M_企業仕入先].[仕入先CD] = [V_HF].[仕入先CD]
 LEFT JOIN [M_仕入先配送ﾊﾟﾀｰﾝ] WITH (NOLOCK)
   ON [V_HF].[企業CD] = [M_仕入先配送ﾊﾟﾀｰﾝ].[企業CD]
  AND [V_HF].[仕入先CD] = [M_仕入先配送ﾊﾟﾀｰﾝ].[仕入先CD]
  AND [V_HF].[配送ﾊﾟﾀｰﾝCD] = [M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD]
 LEFT JOIN [M_発注基本] WITH (NOLOCK)
   ON [V_HF].[企業CD] = [M_発注基本].[企業CD]
 LEFT JOIN [M_納品先部門関連付け] WITH (NOLOCK)
   ON [V_HF].[企業CD] = [M_納品先部門関連付け].[企業CD]
  AND [V_HF].[店舗CD] = [M_納品先部門関連付け].[店舗CD]
  AND [V_HF].[部門CD] = [M_納品先部門関連付け].[部門CD]
 LEFT JOIN [M_納品先] WITH (NOLOCK)
   ON [M_納品先部門関連付け].[企業CD] = [M_納品先].[企業CD]
  AND [M_納品先部門関連付け].[納品先CD] = [M_納品先].[納品先CD]
 INNER JOIN [M_仕入先] WITH(NOLOCK)
    ON [M_仕入先].[仕入先CD] = [V_HF].[仕入先CD]
 WHERE [V_HF].[企業CD] = :kigyoCode
   AND [V_HF].[企業伝票番号] = :denpyoNo
   AND [V_HF].[仕入先CD] = :shiiresakiCode
   AND [V_HF].[売上日] > [M_仕入先].[電子帳簿利用開始年月_納品明細書]
SQL;
        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());
        $parameterInfoList->addStrValue('serverName', gethostname());
        $parameterInfoList->addIntValue('kigyoCode', $criteria['kigyo']);
        $parameterInfoList->addIntValue('denpyoNo', $criteria['denpyoNoFrom']);
        $parameterInfoList->addIntValue('shiiresakiCode', $this->getAspitSession()->workComCode());


        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        return $stmt->executeSql();
    }

    /**
     * SVJ_納品明細書k_通常伝票の登録処理。（伝票詳細履歴レイヤーのプレビュー押下）
     * S_履歴_電子帳簿データHF_納品明細書_企業から取得
     *
     * @param string $createDateTime [ワークテーブル].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     * @noinspection SqlConstantExpression 誤検知の警告「条件 '[V_HF].[企業CD] IS NULL' は常に 'false' です」を抑止
     */
    private function insertSingleWorkTableHistory(string $createDateTime, array $criteria): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [SVJ_納品明細書k_通常伝票]
([SESSIONID]
,[作成日時]
,[サーバー名]
,[企業CD]
,[企業名]
,[FCｵｰﾅｰ企業優先ﾌﾗｸﾞ]
,[FCｵｰﾅｰ企業CD]
,[FCｵｰﾅｰ企業名]
,[店舗CD]
,[店舗名]
,[部門CD]
,[部門名称]
,[伝票番号]
,[伝票区分]
,[仕入先CD]
,[仕入先名]
,[営業所CD]
,[営業所名]
,[売上日]
,[発注日]
,[納品日]
,[行番号]
,[企業食材CD]
,[企業食材名称]
,[業者食材CD]
,[業者食材名称]
,[規格]
,[入数]
,[発注数量]
,[発注単位]
,[単位]
,[納品数量]
,[単価]
,[食材合計金額]
,[消費税]
,[合計金額]
,[店舗仕入単価設定区分]
,[選択ﾌﾗｸﾞ]
,[伝票発行区分]
,[更新ﾌﾗｸﾞ]
,[配送ﾊﾟﾀｰﾝCD]
,[配送ﾊﾟﾀｰﾝ名称]
,[伝票判定区分]
,[伝票符号]
,[税出力区分]
,[外税対象金額]
,[伝票金額]
,[納品先CD]
,[納品先名称]
,[納品先住所]
,[摘要文言]
,[税率]
,[出荷明細備考]
,[単価ラベル]
,[合計欄_税抜合計]
,[合計欄_消費税]
,[合計欄_税込合計]
,[合計欄_旧税率_税抜合計]
,[合計欄_旧税率_消費税]
,[合計欄_旧税率_税込合計]
,[合計欄_旧税率_内税込合計]
,[合計欄_軽減税率_税率値]
,[合計欄_軽減税率_税抜合計]
,[合計欄_軽減税率_消費税]
,[合計欄_軽減税率_税込合計]
,[合計欄_軽減税率_内税込合計]
,[合計欄_標準税率_税率値]
,[合計欄_標準税率_税抜合計]
,[合計欄_標準税率_消費税]
,[合計欄_標準税率_税込合計]
,[合計欄_標準税率_内税込合計]
,[合計欄_非課税合計]
,[消費税計算方法区分]
,[消費税計算方法切替日]
,[適格請求書発行事業者番号]
,[返品元年月]
,[旧税率ﾌﾗｸﾞ]
,[表示順用配送ﾙｰﾄCD]
,[表示順用優先順位]
,[改訂番号]
)
SELECT
 :aspitId AS [SESSIONID]
,:createDateTime AS [作成日時]
,:serverName AS [サーバー名]
,[V_LOG_HF].[企業CD]
,[V_LOG_HF].[MST_企業名] AS [企業名]
,[V_LOG_HF].[MST_FCｵｰﾅｰ企業優先ﾌﾗｸﾞ] AS [FCｵｰﾅｰ企業優先ﾌﾗｸﾞ]
,[V_LOG_HF].[MST_FCｵｰﾅｰ企業CD] AS [FCｵｰﾅｰ企業CD]
,[V_LOG_HF].[MST_FCｵｰﾅｰ企業名] AS [FCｵｰﾅｰ企業名]
,[V_LOG_HF].[店舗CD]
,[V_LOG_HF].[MST_店舗名] AS [店舗名]
,[V_LOG_HF].[部門CD]
,[V_LOG_HF].[MST_部門名] AS [部門名]
,[V_LOG_HF].[企業伝票番号] AS [伝票番号]
,[V_LOG_HF].[伝票区分]
,[V_LOG_HF].[仕入先CD]
,[V_LOG_HF].[MST_仕入先名] AS [仕入先名]
,[V_LOG_HF].[営業所CD]
,[V_LOG_HF].[MST_営業所名] AS [営業所名]
,[V_LOG_HF].[売上日]
,[V_LOG_HF].[発注日]
,[V_LOG_HF].[出荷日]
,[LOG_MF].[行番号]
,[MF].[企業食材CD]
,[MF].[MST_企業食材名称] AS [企業食材名]
,[MF].[業者食材CD]
,[MF].[MST_業者食材名称] AS [業者食材名]
,[MF].[MST_規格] AS [規格]
,[MF].[MST_入数] AS [入数]
,[MF].[発注数量]
,(SELECT [M_単位].単位名称 FROM [M_単位] WHERE [M_単位].[単位CD] = [MF].[MST_発注単位]) AS [発注単位]
,(SELECT [M_単位].単位名称 FROM [M_単位] WHERE [M_単位].[単位CD] = [MF].[MST_単価単位]) AS [単位]
,CASE WHEN [V_LOG_HF].[伝票区分] = 1
    THEN -[LOG_MF].[出荷数量]
    ELSE [LOG_MF].[出荷数量]
 END AS [納品数量]
,CASE WHEN dbo.fn_GetGetsudo([V_LOG_HF].[売上日],[M_企業仕入先].[締日],1) < [M_企業仕入先].[消費税計算方法切替月度]
       THEN [LOG_MF].[店舗売上単価]
       ELSE CASE WHEN [V_LOG_HF].[MST_消費税計算方法区分] = 1 THEN [LOG_MF].[店舗税抜単価]
                 WHEN [V_LOG_HF].[MST_消費税計算方法区分] = 2 THEN [LOG_MF].[店舗税抜単価] + [LOG_MF].[店舗単価消費税]
                 ELSE 0
            END
 END AS [単価]
,CASE WHEN [V_LOG_HF].[伝票区分] = 1 THEN -1 ELSE 1 END *
 CASE
     WHEN dbo.fn_GetGetsudo([V_LOG_HF].[売上日],[M_企業仕入先].[締日],1) < [M_企業仕入先].[消費税計算方法切替月度]
       THEN [LOG_MF].[店舗売上金額]
     WHEN [V_LOG_HF].[MST_消費税計算方法区分] = 1 AND [LOG_MF].[消費税区分] = 1
       THEN dbo.fn_金額計算_整数端数処理([LOG_MF].[店舗税抜単価] * [LOG_MF].[売上数量], [M_企業仕入先].[合計端数桁数], [M_企業仕入先].[合計端数処理区分])
     WHEN [V_LOG_HF].[MST_消費税計算方法区分] = 2 AND [LOG_MF].[消費税区分] = 0
       THEN dbo.fn_金額計算_整数端数処理(([LOG_MF].[店舗税抜単価] + [LOG_MF].[店舗単価消費税]) * [LOG_MF].[売上数量], [M_企業仕入先].[合計端数桁数], [M_企業仕入先].[合計端数処理区分])
     ELSE [LOG_MF].[店舗売上金額]
 END AS [食材合計金額]
,CASE WHEN dbo.fn_GetGetsudo([V_LOG_HF].[売上日],[M_企業仕入先].[締日], 1) < [M_企業仕入先].[消費税計算方法切替月度]
    THEN [V_LOG_HF].[店舗伝票金額_外税消費税]
    ELSE [V_LOG_HF].[店舗伝票金額_外税消費税] + [V_LOG_HF].[店舗伝票金額_内税消費税]
 END AS [消費税]
,[V_LOG_HF].[店舗伝票金額_内税込] AS [合計金額]
,[M_企業仕入先].[店舗仕入単価設定区分]
,0 AS [選択ﾌﾗｸﾞ]
,1 AS [伝票発行区分]
,[V_LOG_HF].[更新ﾌﾗｸﾞ] AS [更新ﾌﾗｸﾞ]
,IsNull([V_LOG_HF].[配送ﾊﾟﾀｰﾝCD],-999) AS [配送ﾊﾟﾀｰﾝCD]
,CASE WHEN [V_LOG_HF].[配送ﾊﾟﾀｰﾝCD] IS NULL
    THEN ''
    ELSE (CASE WHEN [V_LOG_HF].[配送ﾊﾟﾀｰﾝCD] = 0
            THEN '基本配送'
            ELSE [M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝ名称]
          END)
 END AS [配送ﾊﾟﾀｰﾝ名称]
,CASE WHEN [V_LOG_HF].[企業CD] IS NULL
    THEN 0
    ELSE 1
 END AS [伝票判定区分]
,CASE WHEN [V_LOG_HF].[伝票区分]=1 THEN -1 ELSE 1 END AS [伝票符号]
,[V_LOG_HF].[MST_消費税計算区分] AS [税出力区分]
,[V_LOG_HF].[店舗伝票金額_外税対象] AS [外税対象金額]
,[V_LOG_HF].[伝票金額_内税込] AS 伝票金額
,CASE WHEN LEFT([V_LOG_HF].[MST_納品先名], 1) = 1 THEN [M_納品先].[納品先CD] ELSE '' END AS [納品先CD]
,CASE WHEN LEFT([V_LOG_HF].[MST_納品先名], 1) = 1 THEN SUBSTRING([V_LOG_HF].[MST_納品先名], 2, LEN([V_LOG_HF].[MST_納品先名]) - 1) ELSE '' END AS [納品先名称]
,CASE WHEN LEFT([V_LOG_HF].[MST_納品先名], 1) = 1 THEN SUBSTRING([V_LOG_HF].[MST_納品先住所], 2, LEN([V_LOG_HF].[MST_納品先住所]) - 1) ELSE '' END AS [納品先住所]
,CASE WHEN [V_LOG_HF].[企業CD] IS NULL
    THEN [LOG_MF].[摘要文言]
    ELSE ''
 END AS [摘要文言]
,CASE WHEN [LOG_MF].[消費税区分] = 2 THEN 0
      ELSE CASE WHEN [LOG_MF].[消費税率区分] = 1 OR [V_LOG_HF].[旧税率ﾌﾗｸﾞ] = 1
                THEN ISNULL([V_LOG_HF].[消費税率], 0)
                ELSE ISNULL([V_LOG_HF].[消費税率_軽減], 0)
           END
 END AS [税率]
,ISNULL([LOG_MF].[出荷明細備考],'') AS [出荷明細備考]
,CASE
    WHEN [V_LOG_HF].[MST_消費税計算方法区分] = 1
      THEN '税抜単価'
    WHEN [V_LOG_HF].[MST_消費税計算方法区分] = 2
      THEN '税込単価'
   ELSE ''
 END AS [単価ラベル]
,[V_LOG_HF].[店舗伝票金額_税抜]  AS [合計欄_税抜合計]
,[V_LOG_HF].[店舗伝票金額_消費税]  AS [合計欄_消費税]
,[V_LOG_HF].[店舗伝票金額_税込]  AS [合計欄_税込合計]
,[V_LOG_HF].[店舗伝票金額_旧税率_税抜]  AS [合計欄_旧税率_税抜合計]
,[V_LOG_HF].[店舗伝票金額_旧税率_消費税]  AS [合計欄_旧税率_消費税]
,[V_LOG_HF].[店舗伝票金額_旧税率_税込] AS [合計欄_旧税率_税込合計]
,[V_LOG_HF].[店舗伝票金額_旧税率_内税対象] + [V_LOG_HF].[店舗伝票金額_旧税率_外税対象] AS [合計欄_旧税率_内税込合計]
,[V_LOG_HF].[消費税率_軽減] AS [合計欄_軽減税率_税率値]
,[V_LOG_HF].[店舗伝票金額_軽減税率_税抜] AS [合計欄_軽減税率_税抜合計]
,[V_LOG_HF].[店舗伝票金額_軽減税率_消費税] AS [合計欄_軽減税率_消費税]
,[V_LOG_HF].[店舗伝票金額_軽減税率_税込] AS [合計欄_軽減税率_税込合計]
,[V_LOG_HF].[店舗伝票金額_軽減税率_内税対象] + [V_LOG_HF].[店舗伝票金額_軽減税率_外税対象] AS [合計欄_軽減税率_内税込合計]
,[V_LOG_HF].[消費税率] AS [合計欄_標準税率_税率値]
,[V_LOG_HF].[店舗伝票金額_標準税率_税抜] AS [合計欄_標準税率_税抜合計]
,[V_LOG_HF].[店舗伝票金額_標準税率_消費税] AS [合計欄_標準税率_消費税]
,[V_LOG_HF].[店舗伝票金額_標準税率_税込] AS [合計欄_標準税率_税込合計]
,[V_LOG_HF].[店舗伝票金額_標準税率_内税対象] + [V_LOG_HF].[店舗伝票金額_標準税率_外税対象] AS [合計欄_標準税率_内税込合計]
,[V_LOG_HF].[店舗伝票金額_非課税対象] AS [合計欄_非課税合計]
,[V_LOG_HF].[MST_消費税計算方法区分] AS [消費税計算方法区分]
,LEFT(dbo.fn_GetGetsudoHanni2([M_企業仕入先].[消費税計算方法切替月度],[M_企業仕入先].[締日],1), 10) AS [消費税計算方法切替日]
,[V_LOG_HF].[MST_適格請求書発行事業者番号] AS [適格請求書発行事業者番号]
,ISNULL([V_LOG_HF].[返品元年月],'') AS [返品元年月]
,[V_LOG_HF].[旧税率ﾌﾗｸﾞ] AS [旧税率ﾌﾗｸﾞ]
,9999 AS [表示順用配送ﾙｰﾄCD]
,9999 AS [表示順用優先順位]
,[V_LOG_HF].[改訂番号]
 FROM [VJ_履歴_電子帳簿データHF_納品明細書_仕入先] AS V_LOG_HF WITH(NOLOCK)
 LEFT JOIN [J_履歴_電子帳簿データMF_納品明細書_仕入先] AS LOG_MF WITH(NOLOCK)
   ON  [V_LOG_HF].[企業CD] = [LOG_MF].[企業CD]
   AND [V_LOG_HF].[企業伝票番号] = [LOG_MF].[企業伝票番号]
   AND [V_LOG_HF].[改訂番号] = [LOG_MF].[改訂番号]
 LEFT JOIN [J_電子帳簿データMF_納品明細書_仕入先] AS MF WITH(NOLOCK)
   ON  [V_LOG_HF].[企業CD] = [MF].[企業CD]
   AND [V_LOG_HF].[企業伝票番号] = [MF].[企業伝票番号]
   AND [LOG_MF].[行番号] = [MF].[行番号]
 INNER JOIN [M_企業仕入先] WITH(NOLOCK)
   ON  [M_企業仕入先].[企業CD] = [V_LOG_HF].[企業CD]
   AND [M_企業仕入先].[仕入先CD] = [V_LOG_HF].[仕入先CD]
 LEFT JOIN [M_仕入先配送ﾊﾟﾀｰﾝ] WITH (NOLOCK)
   ON [V_LOG_HF].[企業CD] = [M_仕入先配送ﾊﾟﾀｰﾝ].[企業CD]
  AND [V_LOG_HF].[仕入先CD] = [M_仕入先配送ﾊﾟﾀｰﾝ].[仕入先CD]
  AND [V_LOG_HF].[配送ﾊﾟﾀｰﾝCD] = [M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD]
 LEFT JOIN [M_発注基本] WITH (NOLOCK)
   ON [V_LOG_HF].[企業CD] = [M_発注基本].[企業CD]
 LEFT JOIN [M_納品先部門関連付け] WITH (NOLOCK)
   ON [V_LOG_HF].[企業CD] = [M_納品先部門関連付け].[企業CD]
  AND [V_LOG_HF].[店舗CD] = [M_納品先部門関連付け].[店舗CD]
  AND [V_LOG_HF].[部門CD] = [M_納品先部門関連付け].[部門CD]
 LEFT JOIN [M_納品先] WITH (NOLOCK)
   ON [M_納品先部門関連付け].[企業CD] = [M_納品先].[企業CD]
  AND [M_納品先部門関連付け].[納品先CD] = [M_納品先].[納品先CD]
 WHERE [V_LOG_HF].[企業CD] = :kigyoCode
   AND [V_LOG_HF].[企業伝票番号] = :denpyoNo
   AND [V_LOG_HF].[仕入先CD] = :shiiresakiCode
   AND [V_LOG_HF].[改訂番号] = :revisionNo
SQL;
        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());
        $parameterInfoList->addStrValue('serverName', gethostname());
        $parameterInfoList->addIntValue('kigyoCode', $criteria['kigyo']);
        $parameterInfoList->addIntValue('denpyoNo', $criteria['denpyoNoFrom']);
        $parameterInfoList->addIntValue('shiiresakiCode', $this->getAspitSession()->workComCode());
        $parameterInfoList->addIntValue('revisionNo', $criteria['revisionNo']);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        return $stmt->executeSql();
    }
    //endregion

    //region SVJ_納品明細書k_通常伝票、SVJ_納品明細書k登録処理。（選択データ出力押下時）
    /**
     * SVJ_納品明細書k_通常伝票、SVJ_納品明細書k登録処理。（ワークテーブルから）
     * 選択データ出力押下時
     *
     * @param string $createDateTime   SVS_納品明細書.[作成日時]
     * @param string $createDateTimeWT [ワークテーブル].[作成日時]
     * @param array  $criteria         検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertSVSTableFromWork(string $createDateTime, string $createDateTimeWT, array $criteria): int
    {
        //事前削除
        $this->deleteWorkTable($createDateTime, $criteria['outputMethod']);

        if ($criteria['outputMethod'] == "0") {
            //INSERT実行（単票(6行明細)）
            return $this->insertSingleFromWorkByCriteria($createDateTime, $createDateTimeWT);
        } else {
            //INSERT実行（一覧(6行明細×4伝票)）
            return $this->insertListFromWorkByCriteria($createDateTime, $createDateTimeWT);
        }
    }

    /**
     * テーブル事前削除
     *
     *
     * @param string $createDateTime [テーブル].[作成日時]
     * @param string $outputMethod   出力形式 0:単票(6行明細),1:一覧(6行明細×4伝票)
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkTable(string $createDateTime, string $outputMethod)
    {
        //SQL構築
        if ($outputMethod == "0") {
            $sql = 'DELETE FROM [SVJ_納品明細書k_通常伝票] WHERE [作成日時] = :createDateTime AND [SESSIONID] = :aspitId';
        } else {
            $sql = 'DELETE FROM [SVJ_納品明細書k] WHERE [作成日時] = :createDateTime AND [SESSIONID] = :aspitId';
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * SVJ_納品明細書k_通常伝票の登録処理。（ワークテーブルから）
     *
     *
     * @param string $createDateTime   [SVS_納品明細書].[作成日時]
     * @param string $createDateTimeWT [ワークテーブル].[作成日時]
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     * @noinspection SqlConstantExpression 誤検知の警告「条件 '[V_HF].[企業CD] IS NULL' は常に 'false' です」を抑止
     */
    private function insertSingleFromWorkByCriteria(string $createDateTime, string $createDateTimeWT): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [SVJ_納品明細書k_通常伝票]
([SESSIONID]
,[作成日時]
,[サーバー名]
,[企業CD]
,[企業名]
,[FCｵｰﾅｰ企業優先ﾌﾗｸﾞ]
,[FCｵｰﾅｰ企業CD]
,[FCｵｰﾅｰ企業名]
,[店舗CD]
,[店舗名]
,[部門CD]
,[部門名称]
,[伝票番号]
,[伝票区分]
,[仕入先CD]
,[仕入先名]
,[営業所CD]
,[営業所名]
,[売上日]
,[発注日]
,[納品日]
,[行番号]
,[企業食材CD]
,[企業食材名称]
,[業者食材CD]
,[業者食材名称]
,[規格]
,[入数]
,[発注数量]
,[発注単位]
,[単位]
,[納品数量]
,[単価]
,[食材合計金額]
,[消費税]
,[合計金額]
,[店舗仕入単価設定区分]
,[選択ﾌﾗｸﾞ]
,[伝票発行区分]
,[更新ﾌﾗｸﾞ]
,[配送ﾊﾟﾀｰﾝCD]
,[配送ﾊﾟﾀｰﾝ名称]
,[伝票判定区分]
,[伝票符号]
,[税出力区分]
,[外税対象金額]
,[伝票金額]
,[納品先CD]
,[納品先名称]
,[納品先住所]
,[摘要文言]
,[税率]
,[出荷明細備考]
,[単価ラベル]
,[合計欄_税抜合計]
,[合計欄_消費税]
,[合計欄_税込合計]
,[合計欄_旧税率_税抜合計]
,[合計欄_旧税率_消費税]
,[合計欄_旧税率_税込合計]
,[合計欄_旧税率_内税込合計]
,[合計欄_軽減税率_税率値]
,[合計欄_軽減税率_税抜合計]
,[合計欄_軽減税率_消費税]
,[合計欄_軽減税率_税込合計]
,[合計欄_軽減税率_内税込合計]
,[合計欄_標準税率_税率値]
,[合計欄_標準税率_税抜合計]
,[合計欄_標準税率_消費税]
,[合計欄_標準税率_税込合計]
,[合計欄_標準税率_内税込合計]
,[合計欄_非課税合計]
,[消費税計算方法区分]
,[消費税計算方法切替日]
,[適格請求書発行事業者番号]
,[返品元年月]
,[旧税率ﾌﾗｸﾞ]
,[表示順用配送ﾙｰﾄCD]
,[表示順用優先順位]
,[改訂番号]
)
SELECT
 [W_納品明細書_仕入先].[AspitID] AS [SESSIONID]
,:createDateTime AS [作成日時]
,:serverName AS [サーバー名]
,[V_HF].[企業CD]
,[V_HF].[MST_企業名] AS [企業名]
,[V_HF].[MST_FCｵｰﾅｰ企業優先ﾌﾗｸﾞ] AS [FCｵｰﾅｰ企業優先ﾌﾗｸﾞ]
,[V_HF].[MST_FCｵｰﾅｰ企業CD] AS [FCｵｰﾅｰ企業CD]
,[V_HF].[MST_FCｵｰﾅｰ企業名] AS [FCｵｰﾅｰ企業名]
,[V_HF].[店舗CD]
,[V_HF].[MST_店舗名] AS [店舗名]
,[V_HF].[部門CD]
,[V_HF].[MST_部門名] AS [部門名]
,[V_HF].[企業伝票番号] AS [伝票番号]
,[V_HF].[伝票区分]
,[V_HF].[仕入先CD]
,[V_HF].[MST_仕入先名] AS [仕入先名]
,[V_HF].[営業所CD]
,[V_HF].[MST_営業所名] AS [営業所名]
,[V_HF].[売上日]
,[V_HF].[発注日]
,[V_HF].[出荷日] AS [納品日]
,[MF].[行番号]
,[MF].[企業食材CD]
,[MF].[MST_企業食材名称] AS [企業食材名]
,[MF].[業者食材CD]
,[MF].[MST_業者食材名称] AS [業者食材名]
,[MF].[MST_規格] AS [規格]
,[MF].[MST_入数] AS [入数]
,[MF].[発注数量]
,(SELECT [M_単位].単位名称 FROM [M_単位] WHERE [M_単位].[単位CD] = [MF].[MST_発注単位]) AS [発注単位]
,(SELECT [M_単位].単位名称 FROM [M_単位] WHERE [M_単位].[単位CD] = [MF].[MST_単価単位]) AS [単位]
,CASE WHEN [V_HF].[伝票区分] = 1
    THEN -[MF].[出荷数量]
    ELSE [MF].[出荷数量]
 END AS [納品数量]
,CASE WHEN dbo.fn_GetGetsudo([V_HF].[売上日],[M_企業仕入先].[締日],1) < [M_企業仕入先].[消費税計算方法切替月度]
       THEN [MF].[店舗売上単価]
       ELSE CASE WHEN [V_HF].[MST_消費税計算方法区分] = 1 THEN [MF].[店舗税抜単価]
                 WHEN [V_HF].[MST_消費税計算方法区分] = 2 THEN [MF].[店舗税抜単価] + [MF].[店舗単価消費税]
                 ELSE 0
            END
 END AS [単価]
,CASE WHEN [V_HF].[伝票区分] = 1 THEN -1 ELSE 1 END *
 CASE
     WHEN dbo.fn_GetGetsudo([V_HF].[売上日],[M_企業仕入先].[締日],1) < [M_企業仕入先].[消費税計算方法切替月度]
       THEN [MF].[店舗売上金額]
     WHEN [V_HF].[MST_消費税計算方法区分] = 1 AND [MF].[消費税区分] = 1
       THEN dbo.fn_金額計算_整数端数処理([MF].[店舗税抜単価] * [MF].[売上数量], [M_企業仕入先].[合計端数桁数], [M_企業仕入先].[合計端数処理区分])
     WHEN [V_HF].[MST_消費税計算方法区分] = 2 AND [MF].[消費税区分] = 0
       THEN dbo.fn_金額計算_整数端数処理(([MF].[店舗税抜単価] + [MF].[店舗単価消費税]) * [MF].[売上数量], [M_企業仕入先].[合計端数桁数], [M_企業仕入先].[合計端数処理区分])
     ELSE [MF].[店舗売上金額]
 END AS [食材合計金額]
,CASE WHEN dbo.fn_GetGetsudo([V_HF].[売上日],[M_企業仕入先].[締日], 1) < [M_企業仕入先].[消費税計算方法切替月度]
    THEN [V_HF].[店舗伝票金額_外税消費税]
    ELSE [V_HF].[店舗伝票金額_外税消費税] + [V_HF].[店舗伝票金額_内税消費税]
 END AS [消費税]
,[V_HF].[店舗伝票金額_内税込] AS [合計金額]
,[M_企業仕入先].[店舗仕入単価設定区分]
,[W_納品明細書_仕入先].[出力] AS [選択ﾌﾗｸﾞ]
,1 AS [伝票発行区分]
,[V_HF].[更新ﾌﾗｸﾞ] AS [更新ﾌﾗｸﾞ]
,IsNull([V_HF].[配送ﾊﾟﾀｰﾝCD],-999) AS [配送ﾊﾟﾀｰﾝCD]
,CASE WHEN [V_HF].[配送ﾊﾟﾀｰﾝCD] IS NULL
    THEN ''
    ELSE (CASE WHEN [V_HF].[配送ﾊﾟﾀｰﾝCD] = 0
            THEN '基本配送'
            ELSE [M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝ名称]
          END)
 END AS [配送ﾊﾟﾀｰﾝ名称]
,CASE WHEN [V_HF].[企業CD] IS NULL
    THEN 0
    ELSE 1
 END AS [伝票判定区分]
,CASE WHEN [V_HF].[伝票区分]=1 THEN -1 ELSE 1 END AS [伝票符号]
,[V_HF].[MST_消費税計算区分] AS [税出力区分]
,[V_HF].[店舗伝票金額_外税対象] AS [外税対象金額]
,[V_HF].[伝票金額_内税込] AS 伝票金額
,CASE WHEN LEFT([V_HF].[MST_納品先名], 1) = 1 THEN [M_納品先].[納品先CD] ELSE '' END AS [納品先CD]
,CASE WHEN LEFT([V_HF].[MST_納品先名], 1) = 1 THEN SUBSTRING([V_HF].[MST_納品先名], 2, LEN([V_HF].[MST_納品先名]) - 1) ELSE '' END AS [納品先名称]
,CASE WHEN LEFT([V_HF].[MST_納品先名], 1) = 1 THEN SUBSTRING([V_HF].[MST_納品先住所], 2, LEN([V_HF].[MST_納品先住所]) - 1) ELSE '' END AS [納品先住所]
,CASE WHEN [V_HF].[企業CD] IS NULL
    THEN [MF].[摘要文言]
    ELSE ''
 END AS [摘要文言]
,CASE WHEN [MF].[消費税区分] = 2 THEN 0
      ELSE CASE WHEN [MF].[消費税率区分] = 1 OR [V_HF].[旧税率ﾌﾗｸﾞ] = 1
                THEN ISNULL([V_HF].[消費税率], 0)
                ELSE ISNULL([V_HF].[消費税率_軽減], 0)
           END
 END AS [税率]
,ISNULL([MF].[出荷明細備考],'') AS [出荷明細備考]
,CASE
    WHEN [V_HF].[MST_消費税計算方法区分] = 1
      THEN '税抜単価'
    WHEN [V_HF].[MST_消費税計算方法区分] = 2
      THEN '税込単価'
   ELSE ''
 END AS [単価ラベル]
,[V_HF].[店舗伝票金額_税抜]  AS [合計欄_税抜合計]
,[V_HF].[店舗伝票金額_消費税]  AS [合計欄_消費税]
,[V_HF].[店舗伝票金額_税込]  AS [合計欄_税込合計]
,[V_HF].[店舗伝票金額_旧税率_税抜]  AS [合計欄_旧税率_税抜合計]
,[V_HF].[店舗伝票金額_旧税率_消費税]  AS [合計欄_旧税率_消費税]
,[V_HF].[店舗伝票金額_旧税率_税込] AS [合計欄_旧税率_税込合計]
,[V_HF].[店舗伝票金額_旧税率_内税対象] + [V_HF].[店舗伝票金額_旧税率_外税対象] AS [合計欄_旧税率_内税込合計]
,[V_HF].[消費税率_軽減] AS [合計欄_軽減税率_税率値]
,[V_HF].[店舗伝票金額_軽減税率_税抜] AS [合計欄_軽減税率_税抜合計]
,[V_HF].[店舗伝票金額_軽減税率_消費税] AS [合計欄_軽減税率_消費税]
,[V_HF].[店舗伝票金額_軽減税率_税込] AS [合計欄_軽減税率_税込合計]
,[V_HF].[店舗伝票金額_軽減税率_内税対象] + [V_HF].[店舗伝票金額_軽減税率_外税対象] AS [合計欄_軽減税率_内税込合計]
,[V_HF].[消費税率] AS [合計欄_標準税率_税率値]
,[V_HF].[店舗伝票金額_標準税率_税抜] AS [合計欄_標準税率_税抜合計]
,[V_HF].[店舗伝票金額_標準税率_消費税] AS [合計欄_標準税率_消費税]
,[V_HF].[店舗伝票金額_標準税率_税込] AS [合計欄_標準税率_税込合計]
,[V_HF].[店舗伝票金額_標準税率_内税対象] + [V_HF].[店舗伝票金額_標準税率_外税対象] AS [合計欄_標準税率_内税込合計]
,[V_HF].[店舗伝票金額_非課税対象] AS [合計欄_非課税合計]
,[V_HF].[MST_消費税計算方法区分] AS [消費税計算方法区分]
,LEFT(dbo.fn_GetGetsudoHanni2([M_企業仕入先].[消費税計算方法切替月度],[M_企業仕入先].[締日],1), 10) AS [消費税計算方法切替日]
,[V_HF].[MST_適格請求書発行事業者番号] AS [適格請求書発行事業者番号]
,ISNULL([V_HF].[返品元年月],'') AS [返品元年月]
,[V_HF].[旧税率ﾌﾗｸﾞ] AS [旧税率ﾌﾗｸﾞ]
,9999 AS [表示順用配送ﾙｰﾄCD]
,9999 AS [表示順用優先順位]
,[V_HF].[改訂番号]
 FROM [VJ_電子帳簿データHF_納品明細書_仕入先] AS V_HF WITH(NOLOCK)
 LEFT JOIN [J_電子帳簿データMF_納品明細書_仕入先] AS MF WITH(NOLOCK)
   ON  [V_HF].[企業CD] = [MF].[企業CD]
   AND [V_HF].[企業伝票番号] = [MF].[企業伝票番号]
 LEFT JOIN [M_仕入先配送ﾊﾟﾀｰﾝ] WITH (NOLOCK)
   ON [V_HF].[企業CD] = [M_仕入先配送ﾊﾟﾀｰﾝ].[企業CD]
  AND [V_HF].[仕入先CD] = [M_仕入先配送ﾊﾟﾀｰﾝ].[仕入先CD]
  AND [V_HF].[配送ﾊﾟﾀｰﾝCD] = [M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD]
 LEFT JOIN [M_発注基本] WITH (NOLOCK)
   ON [V_HF].[企業CD] = [M_発注基本].[企業CD]
 LEFT JOIN [M_納品先部門関連付け] WITH (NOLOCK)
   ON [V_HF].[企業CD] = [M_納品先部門関連付け].[企業CD]
  AND [V_HF].[店舗CD] = [M_納品先部門関連付け].[店舗CD]
  AND [V_HF].[部門CD] = [M_納品先部門関連付け].[部門CD]
 LEFT JOIN [M_納品先] WITH (NOLOCK)
   ON [M_納品先部門関連付け].[企業CD] = [M_納品先].[企業CD]
  AND [M_納品先部門関連付け].[納品先CD] = [M_納品先].[納品先CD]
 INNER JOIN [M_企業仕入先] WITH(NOLOCK)
   ON  [M_企業仕入先].[企業CD] = [V_HF].[企業CD]
   AND [M_企業仕入先].[仕入先CD] = [V_HF].[仕入先CD]
 INNER JOIN [W_納品明細書_仕入先] WITH(NOLOCK)
   ON  [W_納品明細書_仕入先].[企業CD] = [V_HF].[企業CD]
   AND [W_納品明細書_仕入先].[伝票番号] = [V_HF].[企業伝票番号]
 WHERE [作成日時] = :createWTDateTime
   AND [AspitID] = :aspitId
SQL;
        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('createWTDateTime', $createDateTimeWT);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());
        $parameterInfoList->addStrValue('serverName', gethostname());

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        return $stmt->executeSql();
    }

    /**
     * SVJ_納品明細書kの登録処理。（ワークテーブルから）
     *
     *
     * @param string $createDateTime   [SVS_納品明細書].[作成日時]
     * @param string $createDateTimeWT [ワークテーブル].[作成日時]
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertListFromWorkByCriteria(string $createDateTime, string $createDateTimeWT): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [SVJ_納品明細書k]
([SESSIONID]
,[作成日時]
,[サーバー名]
,[企業CD]
,[企業名]
,[FCｵｰﾅｰ企業優先ﾌﾗｸﾞ]
,[FCｵｰﾅｰ企業CD]
,[FCｵｰﾅｰ企業名]
,[店舗CD]
,[店舗名]
,[部門CD]
,[部門名称]
,[伝票番号]
,[伝票区分]
,[仕入先CD]
,[仕入先名]
,[営業所CD]
,[営業所名]
,[売上日]
,[発注日]
,[納品日]
,[行番号]
,[企業食材CD]
,[企業食材名称]
,[業者食材CD]
,[業者食材名称]
,[規格]
,[入数]
,[発注数量]
,[発注単位]
,[単位]
,[納品数量]
,[単価]
,[食材合計金額]
,[消費税]
,[合計金額]
,[店舗仕入単価設定区分]
,[選択ﾌﾗｸﾞ]
,[伝票発行区分]
,[更新ﾌﾗｸﾞ]
,[配送ﾊﾟﾀｰﾝCD]
,[配送ﾊﾟﾀｰﾝ名称]
,[表示ﾌﾗｸﾞ]
,[控ﾌﾗｸﾞ]
,[ﾍﾟｰｼﾞ数]
,[違算ﾌﾗｸﾞ]
,[会社名表示ﾌﾗｸﾞ]
,[消費税計算区分]
,[科目CD]
,[科目名称]
,[税込金額]
,[備考区分]
,[備考]
,[初回登録ﾌﾗｸﾞ]
,[税率]
,[出荷明細備考]
,[単価ラベル]
,[合計欄_税抜合計]
,[合計欄_消費税]
,[合計欄_税込合計]
,[合計欄_旧税率_税抜合計]
,[合計欄_旧税率_消費税]
,[合計欄_旧税率_税込合計]
,[合計欄_旧税率_内税込合計]
,[合計欄_軽減税率_税率値]
,[合計欄_軽減税率_税抜合計]
,[合計欄_軽減税率_消費税]
,[合計欄_軽減税率_税込合計]
,[合計欄_軽減税率_内税込合計]
,[合計欄_標準税率_税率値]
,[合計欄_標準税率_税抜合計]
,[合計欄_標準税率_消費税]
,[合計欄_標準税率_税込合計]
,[合計欄_標準税率_内税込合計]
,[合計欄_非課税合計]
,[消費税計算方法区分]
,[消費税計算方法切替日]
,[伝票補足]
,[インボイス利用不可文言]
,[表示順用配送ﾙｰﾄCD]
,[表示順用優先順位]
,[改訂番号]
)
SELECT
 [W_納品明細書_仕入先].[AspitID] AS [SESSIONID]
,:createDateTime AS [作成日時]
,:serverName AS [サーバー名]
,[V_HF].[企業CD]
,[V_HF].[MST_企業名] AS [企業名]
,[V_HF].[MST_FCｵｰﾅｰ企業優先ﾌﾗｸﾞ] AS [FCｵｰﾅｰ企業優先ﾌﾗｸﾞ]
,[V_HF].[MST_FCｵｰﾅｰ企業CD] AS [FCｵｰﾅｰ企業CD]
,[V_HF].[MST_FCｵｰﾅｰ企業名] AS [FCｵｰﾅｰ企業名]
,[V_HF].[店舗CD]
,[V_HF].[MST_店舗名] AS [店舗名]
,[V_HF].[部門CD]
,[V_HF].[MST_部門名] AS [部門名]
,[V_HF].[企業伝票番号] AS [伝票番号]
,[V_HF].[伝票区分]
,[V_HF].[仕入先CD]
,[V_HF].[MST_仕入先名] AS [仕入先名]
,[V_HF].[営業所CD]
,[V_HF].[MST_営業所名] AS [営業所名]
,[V_HF].[売上日]
,[V_HF].[発注日]
,[V_HF].[出荷日] AS [納品日]
,[MF].[行番号]
,[MF].[企業食材CD]
,[MF].[MST_企業食材名称] AS [企業食材名]
,[MF].[業者食材CD]
,[MF].[MST_業者食材名称] AS [業者食材名]
,[MF].[MST_規格] AS [規格]
,[MF].[MST_入数] AS [入数]
,[MF].[発注数量]
,(SELECT [M_単位].単位名称 FROM [M_単位] WHERE [M_単位].[単位CD] = [MF].[MST_発注単位]) AS [発注単位]
,(SELECT [M_単位].単位名称 FROM [M_単位] WHERE [M_単位].[単位CD] = [MF].[MST_単価単位]) AS [単位]
,CASE WHEN [V_HF].[伝票区分] = 1
    THEN -[MF].[出荷数量]
    ELSE [MF].[出荷数量]
 END AS [納品数量]
,CASE WHEN dbo.fn_GetGetsudo([V_HF].[売上日],[M_企業仕入先].[締日],1) < [M_企業仕入先].[消費税計算方法切替月度]
       THEN [MF].[店舗売上単価]
       ELSE CASE WHEN [V_HF].[MST_消費税計算方法区分] = 1 THEN [MF].[店舗税抜単価]
                 WHEN [V_HF].[MST_消費税計算方法区分] = 2 THEN [MF].[店舗税抜単価] + [MF].[店舗単価消費税]
                 ELSE 0
            END
 END AS [単価]
,CASE WHEN [V_HF].[伝票区分] = 1 THEN -1 ELSE 1 END *
 CASE
     WHEN dbo.fn_GetGetsudo([V_HF].[売上日],[M_企業仕入先].[締日],1) < [M_企業仕入先].[消費税計算方法切替月度]
       THEN [MF].[店舗売上金額]
     WHEN [V_HF].[MST_消費税計算方法区分] = 1 AND [MF].[消費税区分] = 1
       THEN dbo.fn_金額計算_整数端数処理([MF].[店舗税抜単価] * [MF].[売上数量], [M_企業仕入先].[合計端数桁数], [M_企業仕入先].[合計端数処理区分])
     WHEN [V_HF].[MST_消費税計算方法区分] = 2 AND [MF].[消費税区分] = 0
       THEN dbo.fn_金額計算_整数端数処理(([MF].[店舗税抜単価] + [MF].[店舗単価消費税]) * [MF].[売上数量], [M_企業仕入先].[合計端数桁数], [M_企業仕入先].[合計端数処理区分])
     ELSE [MF].[店舗売上金額]
 END AS [食材合計金額]
,CASE WHEN dbo.fn_GetGetsudo([V_HF].[売上日],[M_企業仕入先].[締日], 1) < [M_企業仕入先].[消費税計算方法切替月度]
    THEN [V_HF].[店舗伝票金額_外税消費税]
    ELSE [V_HF].[店舗伝票金額_外税消費税] + [V_HF].[店舗伝票金額_内税消費税]
 END AS [消費税]
,[V_HF].[店舗伝票金額_内税込] AS [合計金額]
,[M_企業仕入先].[店舗仕入単価設定区分]
,[W_納品明細書_仕入先].[出力] AS [選択ﾌﾗｸﾞ]
,1 AS [伝票発行区分]
,[V_HF].[更新ﾌﾗｸﾞ] AS [更新ﾌﾗｸﾞ]
,IsNull([V_HF].[配送ﾊﾟﾀｰﾝCD],-999) AS [配送ﾊﾟﾀｰﾝCD]
,CASE WHEN [V_HF].[配送ﾊﾟﾀｰﾝCD] IS NULL
    THEN ''
    ELSE (CASE WHEN [V_HF].[配送ﾊﾟﾀｰﾝCD] = 0
            THEN '基本配送'
            ELSE [M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝ名称]
          END)
 END AS [配送ﾊﾟﾀｰﾝ名称]
,1 AS [表示ﾌﾗｸﾞ]
,0 AS [控ﾌﾗｸﾞ]
,0 AS [ﾍﾟｰｼﾞ数]
,CASE WHEN IsNull([S_ﾄｰﾎｰ発注伝票付加情報MF].[発注単位数], [MF].[MST_入数])*[MF].[発注数量]=[MF].[出荷数量] THEN 0 ELSE 1 END AS [違算ﾌﾗｸﾞ]
,0 AS 会社名表示ﾌﾗｸﾞ
,[V_HF].[MST_消費税計算区分] AS [消費税計算区分]
,[V_HF].[科目CD]
,[V_HF].[MST_科目名] AS [科目名称]
,[V_HF].[店舗伝票金額_税込] AS 税込金額
,IsNull([M_摘要管理].[備考区分], 0) AS [備考区分]
,[V_HF].[備考]
,1 AS 初回登録ﾌﾗｸﾞ
,CASE WHEN [MF].[消費税区分] = 2 THEN 0
      ELSE CASE WHEN [MF].[消費税率区分] = 1 OR [V_HF].[旧税率ﾌﾗｸﾞ] = 1
                THEN ISNULL([V_HF].[消費税率], 0)
                ELSE ISNULL([V_HF].[消費税率_軽減], 0)
           END
 END AS [税率]
,ISNULL([MF].[出荷明細備考],'') AS [出荷明細備考]
,CASE
    WHEN [V_HF].[MST_消費税計算方法区分] = 1
      THEN '税抜単価'
    WHEN [V_HF].[MST_消費税計算方法区分] = 2
      THEN '税込単価'
   ELSE ''
 END AS [単価ラベル]
,[V_HF].[店舗伝票金額_税抜] AS [合計欄_税抜合計]
,[V_HF].[店舗伝票金額_消費税]  AS [合計欄_消費税]
,[V_HF].[店舗伝票金額_税込]  AS [合計欄_税込合計]
,[V_HF].[店舗伝票金額_旧税率_税抜]  AS [合計欄_旧税率_税抜合計]
,[V_HF].[店舗伝票金額_旧税率_消費税]  AS [合計欄_旧税率_消費税]
,[V_HF].[店舗伝票金額_旧税率_税込] AS [合計欄_旧税率_税込合計]
,[V_HF].[店舗伝票金額_旧税率_内税対象] + [V_HF].[店舗伝票金額_旧税率_外税対象] AS [合計欄_旧税率_内税込合計]
,[V_HF].[消費税率_軽減] AS [合計欄_軽減税率_税率値]
,[V_HF].[店舗伝票金額_軽減税率_税抜] AS [合計欄_軽減税率_税抜合計]
,[V_HF].[店舗伝票金額_軽減税率_消費税] AS [合計欄_軽減税率_消費税]
,[V_HF].[店舗伝票金額_軽減税率_税込] AS [合計欄_軽減税率_税込合計]
,[V_HF].[店舗伝票金額_軽減税率_内税対象] + [V_HF].[店舗伝票金額_軽減税率_外税対象] AS [合計欄_軽減税率_内税込合計]
,[V_HF].[消費税率] AS [合計欄_標準税率_税率値]
,[V_HF].[店舗伝票金額_標準税率_税抜] AS [合計欄_標準税率_税抜合計]
,[V_HF].[店舗伝票金額_標準税率_消費税] AS [合計欄_標準税率_消費税]
,[V_HF].[店舗伝票金額_標準税率_税込] AS [合計欄_標準税率_税込合計]
,[V_HF].[店舗伝票金額_標準税率_内税対象] + [V_HF].[店舗伝票金額_標準税率_外税対象] AS [合計欄_標準税率_内税込合計]
,[V_HF].[店舗伝票金額_非課税対象] AS [合計欄_非課税合計]
,[V_HF].[MST_消費税計算方法区分] AS [消費税計算方法区分]
,LEFT(dbo.fn_GetGetsudoHanni2([M_企業仕入先].[消費税計算方法切替月度],[M_企業仕入先].[締日],1), 10) AS [消費税計算方法切替日]
,CASE WHEN ISNULL([V_HF].[返品元年月], '') <> ''
    THEN '（返品元年月　' + LEFT([V_HF].[返品元年月], 4) + '年' + SUBSTRING([V_HF].[返品元年月], 6, 2) + '月）'
    ELSE CASE WHEN [V_HF].[旧税率ﾌﾗｸﾞ] = 1
              THEN '（旧税率　' + LEFT([V_HF].[出荷日], 4) + '年' + SUBSTRING([V_HF].[出荷日], 6, 2) + '月' + RIGHT([V_HF].[出荷日], 2) + '日' + '納品）'
              ELSE ''
         END
    END AS [伝票補足]
,CASE WHEN [V_HF].[MST_消費税計算区分] = 1
   THEN '※インボイスとして利用することはできません。'
   ELSE ''
 END
,9999 AS [表示順用配送ﾙｰﾄCD]
,9999 AS [表示順用優先順位]
,[V_HF].[改訂番号]
 FROM [VJ_電子帳簿データHF_納品明細書_仕入先] AS V_HF WITH(NOLOCK)
 LEFT JOIN [J_電子帳簿データMF_納品明細書_仕入先] AS MF WITH(NOLOCK)
   ON  [V_HF].[企業CD] = [MF].[企業CD]
   AND [V_HF].[企業伝票番号] = [MF].[企業伝票番号]
 INNER JOIN [M_企業仕入先] WITH(NOLOCK)
   ON  [M_企業仕入先].[企業CD] = [V_HF].[企業CD]
   AND [M_企業仕入先].[仕入先CD] = [V_HF].[仕入先CD]
 LEFT JOIN [M_仕入先配送ﾊﾟﾀｰﾝ] WITH (NOLOCK)
   ON [V_HF].[企業CD] = [M_仕入先配送ﾊﾟﾀｰﾝ].[企業CD]
  AND [V_HF].[仕入先CD] = [M_仕入先配送ﾊﾟﾀｰﾝ].[仕入先CD]
  AND [V_HF].[配送ﾊﾟﾀｰﾝCD] = [M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD]
 LEFT JOIN [S_ﾄｰﾎｰ発注伝票付加情報MF] WITH (NOLOCK)
   ON [V_HF].[企業CD] = [S_ﾄｰﾎｰ発注伝票付加情報MF].[企業CD]
  AND [V_HF].[企業伝票番号] = [S_ﾄｰﾎｰ発注伝票付加情報MF].[企業伝票番号]
  AND [MF].[行番号] = [S_ﾄｰﾎｰ発注伝票付加情報MF].[行番号]
  AND RTRIM(LTRIM([S_ﾄｰﾎｰ発注伝票付加情報MF].[発注単位])) <> ''
 LEFT JOIN [M_摘要管理] WITH (NOLOCK)
   ON [V_HF].[企業CD] = [M_摘要管理].[企業CD]
  AND [V_HF].[仕入先CD] = [M_摘要管理].[仕入先CD]
 INNER JOIN [W_納品明細書_仕入先] WITH(NOLOCK)
   ON  [W_納品明細書_仕入先].[企業CD] = [V_HF].[企業CD]
   AND [W_納品明細書_仕入先].[伝票番号] = [V_HF].[企業伝票番号]
 WHERE [作成日時] = :createWTDateTime
   AND [AspitID] = :aspitId
SQL;

        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('createWTDateTime', $createDateTimeWT);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());
        $parameterInfoList->addStrValue('serverName', gethostname());

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        return $stmt->executeSql();
    }
    //endregion

    //region SVJ_納品明細書k_通常伝票、SVJ_納品明細書k登録処理。（プレビューコマンド押下）

    /**
     * SVJ_納品明細書k_通常伝票、SVJ_納品明細書k登録処理。（プレビューコマンド押下）
     *
     * @param string $createDateTime [ワークテーブル].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertSVSTable(string $createDateTime, array $criteria): int
    {
        //事前削除
        $this->deleteWorkTable($createDateTime, $criteria['outputMethod']);

        if ($criteria['outputMethod'] == "0") {
            //INSERT実行（単票(6行明細)）
            return $this->insertSingleByCriteria($createDateTime, $criteria);
        } else {
            //INSERT実行（一覧(6行明細×4伝票)）
            return $this->insertListByCriteria($createDateTime, $criteria);
        }
    }

    /**
     * SVJ_納品明細書k_通常伝票の登録処理。（プレビューコマンド押下）
     *
     *
     * @param string $createDateTime [SVJ_納品明細書k_通常伝票].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     * @noinspection SqlConstantExpression 誤検知の警告「条件 '[V_HF].[企業CD] IS NULL' は常に 'false' です」を抑止
     */
    private function insertSingleByCriteria(string $createDateTime, array $criteria): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [SVJ_納品明細書k_通常伝票]
([SESSIONID]
,[作成日時]
,[サーバー名]
,[企業CD]
,[企業名]
,[FCｵｰﾅｰ企業優先ﾌﾗｸﾞ]
,[FCｵｰﾅｰ企業CD]
,[FCｵｰﾅｰ企業名]
,[店舗CD]
,[店舗名]
,[部門CD]
,[部門名称]
,[伝票番号]
,[伝票区分]
,[仕入先CD]
,[仕入先名]
,[営業所CD]
,[営業所名]
,[売上日]
,[発注日]
,[納品日]
,[行番号]
,[企業食材CD]
,[企業食材名称]
,[業者食材CD]
,[業者食材名称]
,[規格]
,[入数]
,[発注数量]
,[発注単位]
,[単位]
,[納品数量]
,[単価]
,[食材合計金額]
,[消費税]
,[合計金額]
,[店舗仕入単価設定区分]
,[選択ﾌﾗｸﾞ]
,[伝票発行区分]
,[更新ﾌﾗｸﾞ]
,[配送ﾊﾟﾀｰﾝCD]
,[配送ﾊﾟﾀｰﾝ名称]
,[伝票判定区分]
,[伝票符号]
,[税出力区分]
,[外税対象金額]
,[伝票金額]
,[納品先CD]
,[納品先名称]
,[納品先住所]
,[摘要文言]
,[税率]
,[出荷明細備考]
,[単価ラベル]
,[合計欄_税抜合計]
,[合計欄_消費税]
,[合計欄_税込合計]
,[合計欄_旧税率_税抜合計]
,[合計欄_旧税率_消費税]
,[合計欄_旧税率_税込合計]
,[合計欄_旧税率_内税込合計]
,[合計欄_軽減税率_税率値]
,[合計欄_軽減税率_税抜合計]
,[合計欄_軽減税率_消費税]
,[合計欄_軽減税率_税込合計]
,[合計欄_軽減税率_内税込合計]
,[合計欄_標準税率_税率値]
,[合計欄_標準税率_税抜合計]
,[合計欄_標準税率_消費税]
,[合計欄_標準税率_税込合計]
,[合計欄_標準税率_内税込合計]
,[合計欄_非課税合計]
,[消費税計算方法区分]
,[消費税計算方法切替日]
,[適格請求書発行事業者番号]
,[返品元年月]
,[旧税率ﾌﾗｸﾞ]
,[表示順用配送ﾙｰﾄCD]
,[表示順用優先順位]
,[改訂番号]
)
SELECT
 :aspitId AS [SESSIONID]
,:createDateTime AS [作成日時]
,:serverName AS [サーバー名]
,[V_HF].[企業CD]
,[V_HF].[MST_企業名] AS [企業名]
,[V_HF].[MST_FCｵｰﾅｰ企業優先ﾌﾗｸﾞ] AS [FCｵｰﾅｰ企業優先ﾌﾗｸﾞ]
,[V_HF].[MST_FCｵｰﾅｰ企業CD] AS [FCｵｰﾅｰ企業CD]
,[V_HF].[MST_FCｵｰﾅｰ企業名] AS [FCｵｰﾅｰ企業名]
,[V_HF].[店舗CD]
,[V_HF].[MST_店舗名] AS [店舗名]
,[V_HF].[部門CD]
,[V_HF].[MST_部門名] AS [部門名]
,[V_HF].[企業伝票番号] AS [伝票番号]
,[V_HF].[伝票区分]
,[V_HF].[仕入先CD]
,[V_HF].[MST_仕入先名] AS [仕入先名]
,[V_HF].[営業所CD]
,[V_HF].[MST_営業所名] AS [営業所名]
,[V_HF].[売上日]
,[V_HF].[発注日]
,[V_HF].[出荷日] AS [納品日]
,[MF].[行番号]
,[MF].[企業食材CD]
,[MF].[MST_企業食材名称] AS [企業食材名]
,[MF].[業者食材CD]
,[MF].[MST_業者食材名称] AS [業者食材名]
,[MF].[MST_規格] AS [規格]
,[MF].[MST_入数] AS [入数]
,[MF].[発注数量]
,(SELECT [M_単位].単位名称 FROM [M_単位] WHERE [M_単位].[単位CD] = [MF].[MST_発注単位]) AS [発注単位]
,(SELECT [M_単位].単位名称 FROM [M_単位] WHERE [M_単位].[単位CD] = [MF].[MST_単価単位]) AS [単位]
,CASE WHEN [V_HF].[伝票区分] = 1
    THEN -[MF].[出荷数量]
    ELSE [MF].[出荷数量]
 END AS [納品数量]
,CASE WHEN dbo.fn_GetGetsudo([V_HF].[売上日],[M_企業仕入先].[締日],1) < [M_企業仕入先].[消費税計算方法切替月度]
       THEN [MF].[店舗売上単価]
       ELSE CASE WHEN [V_HF].[MST_消費税計算方法区分] = 1 THEN [MF].[店舗税抜単価]
                 WHEN [V_HF].[MST_消費税計算方法区分] = 2 THEN [MF].[店舗税抜単価] + [MF].[店舗単価消費税]
                 ELSE 0
            END
 END AS [単価]
,CASE WHEN [V_HF].[伝票区分] = 1 THEN -1 ELSE 1 END *
 CASE
     WHEN dbo.fn_GetGetsudo([V_HF].[売上日],[M_企業仕入先].[締日],1) < [M_企業仕入先].[消費税計算方法切替月度]
       THEN [MF].[店舗売上金額]
     WHEN [V_HF].[MST_消費税計算方法区分] = 1 AND [MF].[消費税区分] = 1
       THEN dbo.fn_金額計算_整数端数処理([MF].[店舗税抜単価] * [MF].[売上数量], [M_企業仕入先].[合計端数桁数], [M_企業仕入先].[合計端数処理区分])
     WHEN [V_HF].[MST_消費税計算方法区分] = 2 AND [MF].[消費税区分] = 0
       THEN dbo.fn_金額計算_整数端数処理(([MF].[店舗税抜単価] + [MF].[店舗単価消費税]) * [MF].[売上数量], [M_企業仕入先].[合計端数桁数], [M_企業仕入先].[合計端数処理区分])
     ELSE [MF].[店舗売上金額]
 END AS [食材合計金額]
,CASE WHEN dbo.fn_GetGetsudo([V_HF].[売上日],[M_企業仕入先].[締日], 1) < [M_企業仕入先].[消費税計算方法切替月度]
    THEN [V_HF].[店舗伝票金額_外税消費税]
    ELSE [V_HF].[店舗伝票金額_外税消費税] + [V_HF].[店舗伝票金額_内税消費税]
 END AS [消費税]
,[V_HF].[店舗伝票金額_内税込] AS [合計金額]
,[M_企業仕入先].[店舗仕入単価設定区分]
,0 AS [選択ﾌﾗｸﾞ]
,1 AS [伝票発行区分]
,[V_HF].[更新ﾌﾗｸﾞ] AS [更新ﾌﾗｸﾞ]
,IsNull([V_HF].[配送ﾊﾟﾀｰﾝCD],-999) AS [配送ﾊﾟﾀｰﾝCD]
,CASE WHEN [V_HF].[配送ﾊﾟﾀｰﾝCD] IS NULL
    THEN ''
    ELSE (CASE WHEN [V_HF].[配送ﾊﾟﾀｰﾝCD] = 0
            THEN '基本配送'
            ELSE [M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝ名称]
          END)
 END AS [配送ﾊﾟﾀｰﾝ名称]
,CASE WHEN [V_HF].[企業CD] IS NULL
    THEN 0
    ELSE 1
    END AS [伝票判定区分]
,CASE WHEN [V_HF].[伝票区分]=1 THEN -1 ELSE 1 END AS [伝票符号]
,[V_HF].[MST_消費税計算区分] AS [税出力区分]
,[V_HF].[店舗伝票金額_外税対象] AS [外税対象金額]
,[V_HF].[伝票金額_内税込] AS 伝票金額
,CASE WHEN LEFT([V_HF].[MST_納品先名], 1) = 1 THEN [M_納品先].[納品先CD] ELSE '' END AS [納品先CD]
,CASE WHEN LEFT([V_HF].[MST_納品先名], 1) = 1 THEN SUBSTRING([V_HF].[MST_納品先名], 2, LEN([V_HF].[MST_納品先名]) - 1) ELSE '' END AS [納品先名称]
,CASE WHEN LEFT([V_HF].[MST_納品先名], 1) = 1 THEN SUBSTRING([V_HF].[MST_納品先住所], 2, LEN([V_HF].[MST_納品先住所]) - 1) ELSE '' END AS [納品先住所]
,CASE WHEN [V_HF].[企業CD] IS NULL
    THEN [MF].[摘要文言]
    ELSE ''
    END AS [摘要文言]
,CASE WHEN [MF].[消費税区分] = 2 THEN 0
      ELSE CASE WHEN [MF].[消費税率区分] = 1 OR [V_HF].[旧税率ﾌﾗｸﾞ] = 1
                THEN ISNULL([V_HF].[消費税率], 0)
                ELSE ISNULL([V_HF].[消費税率_軽減], 0)
           END
 END AS [税率]
,ISNULL([MF].[出荷明細備考],'') AS [出荷明細備考]
,CASE
    WHEN [V_HF].[MST_消費税計算方法区分] = 1
      THEN '税抜単価'
    WHEN [V_HF].[MST_消費税計算方法区分] = 2
      THEN '税込単価'
   ELSE ''
 END AS [単価ラベル]
,[V_HF].[店舗伝票金額_税抜]  AS [合計欄_税抜合計]
,[V_HF].[店舗伝票金額_消費税]  AS [合計欄_消費税]
,[V_HF].[店舗伝票金額_税込]  AS [合計欄_税込合計]
,[V_HF].[店舗伝票金額_旧税率_税抜]  AS [合計欄_旧税率_税抜合計]
,[V_HF].[店舗伝票金額_旧税率_消費税]  AS [合計欄_旧税率_消費税]
,[V_HF].[店舗伝票金額_旧税率_税込] AS [合計欄_旧税率_税込合計]
,[V_HF].[店舗伝票金額_旧税率_内税対象] + [V_HF].[店舗伝票金額_旧税率_外税対象] AS [合計欄_旧税率_内税込合計]
,[V_HF].[消費税率_軽減] AS [合計欄_軽減税率_税率値]
,[V_HF].[店舗伝票金額_軽減税率_税抜] AS [合計欄_軽減税率_税抜合計]
,[V_HF].[店舗伝票金額_軽減税率_消費税] AS [合計欄_軽減税率_消費税]
,[V_HF].[店舗伝票金額_軽減税率_税込] AS [合計欄_軽減税率_税込合計]
,[V_HF].[店舗伝票金額_軽減税率_内税対象] + [V_HF].[店舗伝票金額_軽減税率_外税対象] AS [合計欄_軽減税率_内税込合計]
,[V_HF].[消費税率] AS [合計欄_標準税率_税率値]
,[V_HF].[店舗伝票金額_標準税率_税抜] AS [合計欄_標準税率_税抜合計]
,[V_HF].[店舗伝票金額_標準税率_消費税] AS [合計欄_標準税率_消費税]
,[V_HF].[店舗伝票金額_標準税率_税込] AS [合計欄_標準税率_税込合計]
,[V_HF].[店舗伝票金額_標準税率_内税対象] + [V_HF].[店舗伝票金額_標準税率_外税対象] AS [合計欄_標準税率_内税込合計]
,[V_HF].[店舗伝票金額_非課税対象] AS [合計欄_非課税合計]
,[V_HF].[MST_消費税計算方法区分] AS [消費税計算方法区分]
,LEFT(dbo.fn_GetGetsudoHanni2([M_企業仕入先].[消費税計算方法切替月度],[M_企業仕入先].[締日],1), 10) AS [消費税計算方法切替日]
,[V_HF].[MST_適格請求書発行事業者番号] AS [適格請求書発行事業者番号]
,ISNULL([V_HF].[返品元年月],'') AS [返品元年月]
,[V_HF].[旧税率ﾌﾗｸﾞ] AS [旧税率ﾌﾗｸﾞ]
,9999 AS [表示順用配送ﾙｰﾄCD]
,9999 AS [表示順用優先順位]
,[V_HF].[改訂番号]
 FROM [VJ_電子帳簿データHF_納品明細書_仕入先] AS V_HF WITH(NOLOCK)
 LEFT JOIN [J_電子帳簿データMF_納品明細書_仕入先] AS MF WITH(NOLOCK)
   ON  [V_HF].[企業CD] = [MF].[企業CD]
   AND [V_HF].[企業伝票番号] = [MF].[企業伝票番号]
 INNER JOIN [M_企業仕入先] WITH(NOLOCK)
   ON  [M_企業仕入先].[企業CD] = [V_HF].[企業CD]
   AND [M_企業仕入先].[仕入先CD] = [V_HF].[仕入先CD]
 LEFT JOIN [M_仕入先配送ﾊﾟﾀｰﾝ] WITH (NOLOCK)
   ON [V_HF].[企業CD] = [M_仕入先配送ﾊﾟﾀｰﾝ].[企業CD]
  AND [V_HF].[仕入先CD] = [M_仕入先配送ﾊﾟﾀｰﾝ].[仕入先CD]
  AND [V_HF].[配送ﾊﾟﾀｰﾝCD] = [M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD]
 LEFT JOIN [M_発注基本] WITH (NOLOCK)
   ON [V_HF].[企業CD] = [M_発注基本].[企業CD]
 LEFT JOIN [M_納品先部門関連付け] WITH (NOLOCK)
   ON [V_HF].[企業CD] = [M_納品先部門関連付け].[企業CD]
  AND [V_HF].[店舗CD] = [M_納品先部門関連付け].[店舗CD]
  AND [V_HF].[部門CD] = [M_納品先部門関連付け].[部門CD]
 LEFT JOIN [M_納品先] WITH (NOLOCK)
   ON [M_納品先部門関連付け].[企業CD] = [M_納品先].[企業CD]
  AND [M_納品先部門関連付け].[納品先CD] = [M_納品先].[納品先CD]
 LEFT JOIN [M_企業] WITH (NOLOCK)
   ON [V_HF].[企業CD] = [M_企業].[企業CD]
 INNER JOIN [M_仕入先] WITH(NOLOCK)
    ON [M_仕入先].[仕入先CD] = [V_HF].[仕入先CD]
 WHERE [V_HF].[仕入先CD] = :shiiresakiCode
   AND [V_HF].[売上日] BETWEEN :targetDateFrom AND :targetDateTo
   AND [V_HF].[売上日] > [M_仕入先].[電子帳簿利用開始年月_納品明細書]
   AND [V_HF].[店舗CD] IN (:tenpoCode)
SQL;

        $aspitSession = $this->getAspitSession();

        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());
        $parameterInfoList->addStrValue('serverName', gethostname());
        $parameterInfoList->addIntValue('shiiresakiCode', $aspitSession->workComCode());

        //---------------------------------------------------------
        // ここまでがINSERT～SELECT～FROM～JOIN～WHERE句固定条件の部分
        // 残りの条件は後述
        //---------------------------------------------------------

        //--------------------
        // 売上日
        //--------------------
        switch ($criteria['searchConditions']) {
            case "1"://年度指定
                //選択年度を年月日に変換し、対象期間を出す
                $sql = str_replace(':targetDateFrom', 'LEFT(dbo.fn_GetNendoHanni2(:targetYear_Y_01, [決算月], [決算日], [年度ﾌﾗｸﾞ], [月度ﾌﾗｸﾞ]) , 10)', $sql);
                $sql = str_replace(':targetDateTo', 'RIGHT(dbo.fn_GetNendoHanni2(:targetYear_Y_02, [決算月], [決算日], [年度ﾌﾗｸﾞ], [月度ﾌﾗｸﾞ]) , 10)', $sql);
                $parameterInfoList->addStrValue('targetYear_Y_01', $criteria['targetYear_Y']);
                $parameterInfoList->addStrValue('targetYear_Y_02', $criteria['targetYear_Y']);
                break;
            case "2"://月度指定
                //選択月度から月度開始日・月度終了日を取得(開始・終了)し、対象期間を求める
                $sql = str_replace(':targetDateFrom', 'dbo.fn_Get月度開始日(:targetGetsudo_01, [決算日], [月度ﾌﾗｸﾞ])', $sql);
                $sql = str_replace(':targetDateTo', 'dbo.fn_Get月度終了日(:targetGetsudo_02, [決算日], [月度ﾌﾗｸﾞ])', $sql);
                $parameterInfoList->addStrValue('targetGetsudo_01', $criteria['targetGetsudo']);
                $parameterInfoList->addStrValue('targetGetsudo_02', $criteria['targetGetsudo']);
                break;
            case "3"://日付範囲指定
                //選択日
                $parameterInfoList->addStrValue('targetDateFrom', $criteria['targetDateFrom']);
                $parameterInfoList->addStrValue('targetDateTo', $criteria['targetDateTo']);
                break;
        }

        if ($this->selectExistAllEigyoshoControl() || $this->selectExistHacchuGroup()) {
            //セレクトボックスが存在する場合のみ
            //--------------------
            // 営業所
            //--------------------
            if ($criteria['eigyosho'] != "9999") {
                $sql .= ' AND [V_HF].[営業所CD] = :eigyoshoCode ';
                $parameterInfoList->addIntValue('eigyoshoCode', $criteria['eigyosho']);
            }
        }

        //--------------------
        // 企業
        //--------------------
        if ($criteria['kigyo'] != "0") {
            $sql .= ' AND [V_HF].[企業CD] = :kigyoCode ';
            $parameterInfoList->addIntValue('kigyoCode', $criteria['kigyo']);
        }

        //--------------------
        // 店舗
        //--------------------
        if (!is_array($criteria['tenpo']) || in_array('0', $criteria['tenpo'], true)) {
            //「全ての店舗」指定時
            $search = " AND [V_HF].[店舗CD] IN (:tenpoCode)";
            $sql = str_replace($search, '', $sql);
        } else {
            //店舗指定時
            $parameterList = [];
            foreach ($criteria['tenpo'] as $key => $tenpoCode) {
                $suffix = str_pad((string)$key, 4, '0', STR_PAD_LEFT);
                $parameterList[] = ':tenpoCode_' . $suffix;
                $parameterInfoList->addIntValue('tenpoCode_' . $suffix, $tenpoCode);
            }
            $replace = ' (' . implode(',', $parameterList) . ')';
            $sql = str_replace(' (:tenpoCode)', $replace, $sql);
        }

        //--------------------
        // 科目
        //--------------------
        if ($criteria['kamoku'] != "0") {
            $sql .= ' AND [V_HF].[科目CD] = :kamokuCode ';
            $parameterInfoList->addStrValue('kamokuCode', $criteria['kamoku']);
        }

        //--------------------
        // 出荷金額
        //--------------------
        if ($this->notEmpty($criteria['kingakuFrom'])) {
            $sql .= ' AND [V_HF].[店舗伝票金額_内税込] >= :kingakuFrom';
            $parameterInfoList->addIntValue('kingakuFrom', $criteria['kingakuFrom']);
        }
        if ($this->notEmpty($criteria['kingakuTo'])) {
            $sql .= ' AND [V_HF].[店舗伝票金額_内税込] <= :kingakuTo';
            $parameterInfoList->addIntValue('kingakuTo', $criteria['kingakuTo']);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        return $stmt->executeSql();
    }

    /**
     * SVJ_納品明細書kの登録処理。（プレビューコマンド押下）
     *
     *
     * @param string $createDateTime [SVJ_納品明細書k].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     * @noinspection SqlConstantExpression 誤検知の警告「条件 '[V_HF].[企業CD] IS NULL' は常に 'false' です」を抑止
     */
    private function insertListByCriteria(string $createDateTime, array $criteria): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [SVJ_納品明細書k]
([SESSIONID]
,[作成日時]
,[サーバー名]
,[企業CD]
,[企業名]
,[FCｵｰﾅｰ企業優先ﾌﾗｸﾞ]
,[FCｵｰﾅｰ企業CD]
,[FCｵｰﾅｰ企業名]
,[店舗CD]
,[店舗名]
,[部門CD]
,[部門名称]
,[伝票番号]
,[伝票区分]
,[仕入先CD]
,[仕入先名]
,[営業所CD]
,[営業所名]
,[売上日]
,[発注日]
,[納品日]
,[行番号]
,[企業食材CD]
,[企業食材名称]
,[業者食材CD]
,[業者食材名称]
,[規格]
,[入数]
,[発注数量]
,[発注単位]
,[単位]
,[納品数量]
,[単価]
,[食材合計金額]
,[消費税]
,[合計金額]
,[店舗仕入単価設定区分]
,[選択ﾌﾗｸﾞ]
,[伝票発行区分]
,[更新ﾌﾗｸﾞ]
,[配送ﾊﾟﾀｰﾝCD]
,[配送ﾊﾟﾀｰﾝ名称]
,[表示ﾌﾗｸﾞ]
,[控ﾌﾗｸﾞ]
,[ﾍﾟｰｼﾞ数]
,[違算ﾌﾗｸﾞ]
,[会社名表示ﾌﾗｸﾞ]
,[消費税計算区分]
,[科目CD]
,[科目名称]
,[税込金額]
,[備考区分]
,[備考]
,[初回登録ﾌﾗｸﾞ]
,[税率]
,[出荷明細備考]
,[単価ラベル]
,[合計欄_税抜合計]
,[合計欄_消費税]
,[合計欄_税込合計]
,[合計欄_旧税率_税抜合計]
,[合計欄_旧税率_消費税]
,[合計欄_旧税率_税込合計]
,[合計欄_旧税率_内税込合計]
,[合計欄_軽減税率_税率値]
,[合計欄_軽減税率_税抜合計]
,[合計欄_軽減税率_消費税]
,[合計欄_軽減税率_税込合計]
,[合計欄_軽減税率_内税込合計]
,[合計欄_標準税率_税率値]
,[合計欄_標準税率_税抜合計]
,[合計欄_標準税率_消費税]
,[合計欄_標準税率_税込合計]
,[合計欄_標準税率_内税込合計]
,[合計欄_非課税合計]
,[消費税計算方法区分]
,[消費税計算方法切替日]
,[伝票補足]
,[インボイス利用不可文言]
,[表示順用配送ﾙｰﾄCD]
,[表示順用優先順位]
,[改訂番号]
)
SELECT
 :aspitId AS [SESSIONID]
,:createDateTime AS [作成日時]
,:serverName AS [サーバー名]
,[V_HF].[企業CD]
,[V_HF].[MST_企業名] AS [企業名]
,[V_HF].[MST_FCｵｰﾅｰ企業優先ﾌﾗｸﾞ] AS [FCｵｰﾅｰ企業優先ﾌﾗｸﾞ]
,[V_HF].[MST_FCｵｰﾅｰ企業CD] AS [FCｵｰﾅｰ企業CD]
,[V_HF].[MST_FCｵｰﾅｰ企業名] AS [FCｵｰﾅｰ企業名]
,[V_HF].[店舗CD]
,[V_HF].[MST_店舗名] AS [店舗名]
,[V_HF].[部門CD]
,[V_HF].[MST_部門名] AS [部門名]
,[V_HF].[企業伝票番号] AS [伝票番号]
,[V_HF].[伝票区分]
,[V_HF].[仕入先CD]
,[V_HF].[MST_仕入先名] AS [仕入先名]
,[V_HF].[営業所CD]
,[V_HF].[MST_営業所名] AS [営業所名]
,[V_HF].[売上日]
,[V_HF].[発注日]
,[V_HF].[出荷日] AS [納品日]
,[MF].[行番号]
,[MF].[企業食材CD]
,[MF].[MST_企業食材名称] AS [企業食材名]
,[MF].[業者食材CD]
,[MF].[MST_業者食材名称] AS [業者食材名]
,[MF].[MST_規格] AS [規格]
,[MF].[MST_入数] AS [入数]
,[MF].[発注数量]
,(SELECT [M_単位].単位名称 FROM [M_単位] WHERE [M_単位].[単位CD] = [MF].[MST_発注単位]) AS [発注単位]
,(SELECT [M_単位].単位名称 FROM [M_単位] WHERE [M_単位].[単位CD] = [MF].[MST_単価単位]) AS [単位]
,CASE WHEN [V_HF].[伝票区分] = 1
    THEN -[MF].[出荷数量]
    ELSE [MF].[出荷数量]
 END AS [納品数量]
,CASE WHEN dbo.fn_GetGetsudo([V_HF].[売上日],[M_企業仕入先].[締日],1) < [M_企業仕入先].[消費税計算方法切替月度]
       THEN [MF].[店舗売上単価]
       ELSE CASE WHEN [V_HF].[MST_消費税計算方法区分] = 1 THEN [MF].[店舗税抜単価]
                 WHEN [V_HF].[MST_消費税計算方法区分] = 2 THEN [MF].[店舗税抜単価] + [MF].[店舗単価消費税]
                 ELSE 0
            END
 END AS [単価]
,CASE WHEN [V_HF].[伝票区分] = 1 THEN -1 ELSE 1 END *
 CASE
     WHEN dbo.fn_GetGetsudo([V_HF].[売上日],[M_企業仕入先].[締日],1) < [M_企業仕入先].[消費税計算方法切替月度]
       THEN [MF].[店舗売上金額]
     WHEN [V_HF].[MST_消費税計算方法区分] = 1 AND [MF].[消費税区分] = 1
       THEN dbo.fn_金額計算_整数端数処理([MF].[店舗税抜単価] * [MF].[売上数量], [M_企業仕入先].[合計端数桁数], [M_企業仕入先].[合計端数処理区分])
     WHEN [V_HF].[MST_消費税計算方法区分] = 2 AND [MF].[消費税区分] = 0
       THEN dbo.fn_金額計算_整数端数処理(([MF].[店舗税抜単価] + [MF].[店舗単価消費税]) * [MF].[売上数量], [M_企業仕入先].[合計端数桁数], [M_企業仕入先].[合計端数処理区分])
     ELSE [MF].[店舗売上金額]
 END AS [食材合計金額]
,CASE WHEN dbo.fn_GetGetsudo([V_HF].[売上日],[M_企業仕入先].[締日], 1) < [M_企業仕入先].[消費税計算方法切替月度]
    THEN [V_HF].[店舗伝票金額_外税消費税]
    ELSE [V_HF].[店舗伝票金額_外税消費税] + [V_HF].[店舗伝票金額_内税消費税]
 END AS [消費税]
,[V_HF].[店舗伝票金額_内税込] AS [合計金額]
,[M_企業仕入先].[店舗仕入単価設定区分]
,0 AS [選択ﾌﾗｸﾞ]
,CASE WHEN [V_HF].[企業CD] IS NULL
    THEN 0
    ELSE 1
 END AS [伝票判定区分]
,[V_HF].[更新ﾌﾗｸﾞ] AS [更新ﾌﾗｸﾞ]
,IsNull([V_HF].[配送ﾊﾟﾀｰﾝCD],-999) AS [配送ﾊﾟﾀｰﾝCD]
,CASE WHEN [V_HF].[配送ﾊﾟﾀｰﾝCD] IS NULL
    THEN ''
    ELSE (CASE WHEN [V_HF].[配送ﾊﾟﾀｰﾝCD] = 0
            THEN '基本配送'
            ELSE [M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝ名称]
          END)
 END AS [配送ﾊﾟﾀｰﾝ名称]
,1 AS [表示ﾌﾗｸﾞ]
,0 AS [控ﾌﾗｸﾞ]
,0 AS [ﾍﾟｰｼﾞ数]
,CASE WHEN IsNull([S_ﾄｰﾎｰ発注伝票付加情報MF].[発注単位数], [MF].[MST_入数])*[MF].[発注数量]=[MF].[出荷数量] THEN 0 ELSE 1 END AS [違算ﾌﾗｸﾞ]
,0 AS 会社名表示ﾌﾗｸﾞ
,[V_HF].[MST_消費税計算区分] AS [消費税計算区分]
,[V_HF].[科目CD]
,[V_HF].[MST_科目名] AS [科目名称]
,[V_HF].[店舗伝票金額_税込] AS 税込金額
,IsNull([M_摘要管理].[備考区分], 0) AS [備考区分]
,[V_HF].[備考]
,1 AS 初回登録ﾌﾗｸﾞ
,CASE WHEN [MF].[消費税区分] = 2 THEN 0
      ELSE CASE WHEN [MF].[消費税率区分] = 1 OR [V_HF].[旧税率ﾌﾗｸﾞ] = 1
                THEN ISNULL([V_HF].[消費税率], 0)
                ELSE ISNULL([V_HF].[消費税率_軽減], 0)
           END
 END AS [税率]
,ISNULL([MF].[出荷明細備考],'') AS [出荷明細備考]
,CASE
    WHEN [V_HF].[MST_消費税計算方法区分] = 1
      THEN '税抜単価'
    WHEN [V_HF].[MST_消費税計算方法区分] = 2
      THEN '税込単価'
   ELSE ''
 END AS [単価ラベル]
,[V_HF].[店舗伝票金額_税抜]  AS [合計欄_税抜合計]
,[V_HF].[店舗伝票金額_消費税]  AS [合計欄_消費税]
,[V_HF].[店舗伝票金額_税込]  AS [合計欄_税込合計]
,[V_HF].[店舗伝票金額_旧税率_税抜]  AS [合計欄_旧税率_税抜合計]
,[V_HF].[店舗伝票金額_旧税率_消費税]  AS [合計欄_旧税率_消費税]
,[V_HF].[店舗伝票金額_旧税率_税込] AS [合計欄_旧税率_税込合計]
,[V_HF].[店舗伝票金額_旧税率_内税対象] + [V_HF].[店舗伝票金額_旧税率_外税対象] AS [合計欄_旧税率_内税込合計]
,[V_HF].[消費税率_軽減] AS [合計欄_軽減税率_税率値]
,[V_HF].[店舗伝票金額_軽減税率_税抜] AS [合計欄_軽減税率_税抜合計]
,[V_HF].[店舗伝票金額_軽減税率_消費税] AS [合計欄_軽減税率_消費税]
,[V_HF].[店舗伝票金額_軽減税率_税込] AS [合計欄_軽減税率_税込合計]
,[V_HF].[店舗伝票金額_軽減税率_内税対象] + [V_HF].[店舗伝票金額_軽減税率_外税対象] AS [合計欄_軽減税率_内税込合計]
,[V_HF].[消費税率] AS [合計欄_標準税率_税率値]
,[V_HF].[店舗伝票金額_標準税率_税抜] AS [合計欄_標準税率_税抜合計]
,[V_HF].[店舗伝票金額_標準税率_消費税] AS [合計欄_標準税率_消費税]
,[V_HF].[店舗伝票金額_標準税率_税込] AS [合計欄_標準税率_税込合計]
,[V_HF].[店舗伝票金額_標準税率_内税対象] + [V_HF].[店舗伝票金額_標準税率_外税対象] AS [合計欄_標準税率_内税込合計]
,[V_HF].[店舗伝票金額_非課税対象] AS [合計欄_非課税合計]
,[V_HF].[MST_消費税計算方法区分] AS [消費税計算方法区分]
,LEFT(dbo.fn_GetGetsudoHanni2([M_企業仕入先].[消費税計算方法切替月度],[M_企業仕入先].[締日],1), 10) AS [消費税計算方法切替日]
,CASE WHEN ISNULL([V_HF].[返品元年月], '') <> ''
    THEN '（返品元年月　' + LEFT([V_HF].[返品元年月], 4) + '年' + SUBSTRING([V_HF].[返品元年月], 6, 2) + '月）'
    ELSE CASE WHEN [V_HF].[旧税率ﾌﾗｸﾞ] = 1
              THEN '（旧税率　' + LEFT([V_HF].[出荷日], 4) + '年' + SUBSTRING([V_HF].[出荷日], 6, 2) + '月' + RIGHT([V_HF].[出荷日], 2) + '日' + '納品）'
              ELSE ''
         END
    END AS [伝票補足]
,CASE WHEN [V_HF].[MST_消費税計算区分] = 1
   THEN '※インボイスとして利用することはできません。'
   ELSE ''
 END
,9999 AS [表示順用配送ﾙｰﾄCD]
,9999 AS [表示順用優先順位]
,[V_HF].[改訂番号]
 FROM [VJ_電子帳簿データHF_納品明細書_仕入先] AS V_HF WITH(NOLOCK)
 LEFT JOIN [J_電子帳簿データMF_納品明細書_仕入先] AS MF WITH(NOLOCK)
   ON  [V_HF].[企業CD] = [MF].[企業CD]
   AND [V_HF].[企業伝票番号] = [MF].[企業伝票番号]
 INNER JOIN [M_企業仕入先] WITH(NOLOCK)
   ON  [M_企業仕入先].[企業CD] = [V_HF].[企業CD]
   AND [M_企業仕入先].[仕入先CD] = [V_HF].[仕入先CD]
 LEFT JOIN [M_仕入先配送ﾊﾟﾀｰﾝ] WITH (NOLOCK)
   ON [V_HF].[企業CD] = [M_仕入先配送ﾊﾟﾀｰﾝ].[企業CD]
  AND [V_HF].[仕入先CD] = [M_仕入先配送ﾊﾟﾀｰﾝ].[仕入先CD]
  AND [V_HF].[配送ﾊﾟﾀｰﾝCD] = [M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD]
 LEFT JOIN [S_ﾄｰﾎｰ発注伝票付加情報MF] WITH (NOLOCK)
   ON [V_HF].[企業CD] = [S_ﾄｰﾎｰ発注伝票付加情報MF].[企業CD]
  AND [V_HF].[企業伝票番号] = [S_ﾄｰﾎｰ発注伝票付加情報MF].[企業伝票番号]
  AND [MF].[行番号] = [S_ﾄｰﾎｰ発注伝票付加情報MF].[行番号]
  AND RTRIM(LTRIM([S_ﾄｰﾎｰ発注伝票付加情報MF].[発注単位])) <> ''
 LEFT JOIN [M_摘要管理] WITH (NOLOCK)
   ON [V_HF].[企業CD] = [M_摘要管理].[企業CD]
 LEFT JOIN [M_企業] WITH (NOLOCK)
   ON [V_HF].[企業CD] = [M_企業].[企業CD]
 INNER JOIN [M_仕入先] WITH(NOLOCK)
    ON [M_仕入先].[仕入先CD] = [V_HF].[仕入先CD]
 WHERE [V_HF].[仕入先CD] = :shiiresakiCode
   AND [V_HF].[売上日] BETWEEN :targetDateFrom AND :targetDateTo
   AND [V_HF].[売上日] > [M_仕入先].[電子帳簿利用開始年月_納品明細書]
   AND [V_HF].[店舗CD] IN (:tenpoCode)
SQL;
        $aspitSession = $this->getAspitSession();

        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());
        $parameterInfoList->addStrValue('serverName', gethostname());
        $parameterInfoList->addIntValue('shiiresakiCode', $aspitSession->workComCode());

        //---------------------------------------------------------
        // ここまでがINSERT～SELECT～FROM～JOIN～WHERE句固定条件の部分
        // 残りの条件は後述
        //---------------------------------------------------------

        //--------------------
        // 売上日
        //--------------------
        switch ($criteria['searchConditions']) {
            case "1"://年度指定
                //選択年度を年月日に変換し、対象期間を出す
                $sql = str_replace(':targetDateFrom', 'LEFT(dbo.fn_GetNendoHanni2(:targetYear_Y_01, [決算月], [決算日], [年度ﾌﾗｸﾞ], [月度ﾌﾗｸﾞ]) , 10)', $sql);
                $sql = str_replace(':targetDateTo', 'RIGHT(dbo.fn_GetNendoHanni2(:targetYear_Y_02, [決算月], [決算日], [年度ﾌﾗｸﾞ], [月度ﾌﾗｸﾞ]) , 10)', $sql);
                $parameterInfoList->addStrValue('targetYear_Y_01', $criteria['targetYear_Y']);
                $parameterInfoList->addStrValue('targetYear_Y_02', $criteria['targetYear_Y']);
                break;
            case "2"://月度指定
                //選択月度から月度開始日・月度終了日を取得(開始・終了)し、対象期間を求める
                $sql = str_replace(':targetDateFrom', 'dbo.fn_Get月度開始日(:targetGetsudo_01, [決算日], [月度ﾌﾗｸﾞ])', $sql);
                $sql = str_replace(':targetDateTo', 'dbo.fn_Get月度終了日(:targetGetsudo_02, [決算日], [月度ﾌﾗｸﾞ])', $sql);
                $parameterInfoList->addStrValue('targetGetsudo_01', $criteria['targetGetsudo']);
                $parameterInfoList->addStrValue('targetGetsudo_02', $criteria['targetGetsudo']);
                break;
            case "3"://日付範囲指定
                //選択日
                $parameterInfoList->addStrValue('targetDateFrom', $criteria['targetDateFrom']);
                $parameterInfoList->addStrValue('targetDateTo', $criteria['targetDateTo']);
                break;
        }

        if ($this->selectExistAllEigyoshoControl() || $this->selectExistHacchuGroup()) {
            //セレクトボックスが存在する場合のみ
            //--------------------
            // 営業所
            //--------------------
            if ($criteria['eigyosho'] != "9999") {
                $sql .= ' AND [V_HF].[営業所CD] = :eigyoshoCode ';
                $parameterInfoList->addIntValue('eigyoshoCode', $criteria['eigyosho']);
            }
        }

        //--------------------
        // 企業
        //--------------------
        if ($criteria['kigyo'] != "0") {
            $sql .= ' AND [V_HF].[企業CD] = :kigyoCode ';
            $parameterInfoList->addIntValue('kigyoCode', $criteria['kigyo']);
        }

        //--------------------
        // 店舗
        //--------------------
        if (!is_array($criteria['tenpo']) || in_array('0', $criteria['tenpo'], true)) {
            //「全ての店舗」指定時
            $search = " AND [V_HF].[店舗CD] IN (:tenpoCode)";
            $sql = str_replace($search, '', $sql);
        } else {
            //店舗指定時
            $parameterList = [];
            foreach ($criteria['tenpo'] as $key => $tenpoCode) {
                $suffix = str_pad((string)$key, 4, '0', STR_PAD_LEFT);
                $parameterList[] = ':tenpoCode_' . $suffix;
                $parameterInfoList->addIntValue('tenpoCode_' . $suffix, $tenpoCode);
            }
            $replace = ' (' . implode(',', $parameterList) . ')';
            $sql = str_replace(' (:tenpoCode)', $replace, $sql);
        }

        //--------------------
        // 出荷金額
        //--------------------
        if ($this->notEmpty($criteria['kingakuFrom'])) {
            $sql .= ' AND [V_HF].[店舗伝票金額_内税込] >= :kingakuFrom';
            $parameterInfoList->addIntValue('kingakuFrom', $criteria['kingakuFrom']);
        }
        if ($this->notEmpty($criteria['kingakuTo'])) {
            $sql .= ' AND [V_HF].[店舗伝票金額_内税込] <= :kingakuTo';
            $parameterInfoList->addIntValue('kingakuTo', $criteria['kingakuTo']);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        return $stmt->executeSql();
    }

    //endregion


//region 各種合計データの登録処理
    /**
     * 伝票別税種別合計情報登録処理。
     *
     * @param string $createDateTime 抽ワークテーブルの[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertSingleWorkTableSumInfo(string $createDateTime, array $requestData)
    {
        $denpyoSumInfoList = $this->selectDenpyoSumInfo($createDateTime, $requestData);
        if ($denpyoSumInfoList) {
            foreach ($denpyoSumInfoList as $denpyoSumInfo) {
                $this->updateDenpyoSumInfo($createDateTime, $denpyoSumInfo, $requestData);
            }
        }
    }

    /**
     * 伝票別税種別合計情報登録処理。
     *
     * @param string $createDateTime 抽ワークテーブルの[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @return  array 伝票別税種別合計情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectDenpyoSumInfo(string $createDateTime, array $requestData): array
    {
        $sql = <<<SQL
SELECT [企業CD]
      ,SUM([合計金額]) AS 合計金額
      ,SUM([合計欄_税抜合計]) AS 合計欄_税抜合計
      ,SUM([合計欄_消費税]) AS 合計欄_消費税
      ,SUM([合計欄_税込合計]) AS 合計欄_税込合計
      ,SUM([合計欄_旧税率_税抜合計]) AS 合計欄_旧税率_税抜合計
      ,SUM([合計欄_旧税率_消費税]) AS 合計欄_旧税率_消費税
      ,SUM([合計欄_旧税率_税込合計]) AS 合計欄_旧税率_税込合計
      ,SUM([合計欄_旧税率_内税込合計]) AS 合計欄_旧税率_内税込合計
      ,MAX(CASE WHEN [合計欄_旧税率_税込合計] = 0 THEN 合計欄_軽減税率_税率値 ELSE 0 END) AS 合計欄_軽減税率_税率値
      ,SUM([合計欄_軽減税率_税抜合計]) AS 合計欄_軽減税率_税抜合計
      ,SUM([合計欄_軽減税率_消費税]) AS 合計欄_軽減税率_消費税
      ,SUM([合計欄_軽減税率_税込合計]) AS 合計欄_軽減税率_税込合計
      ,SUM([合計欄_軽減税率_内税込合計]) AS 合計欄_軽減税率_内税込合計
      ,MAX(CASE WHEN [合計欄_旧税率_税込合計] = 0 THEN 合計欄_標準税率_税率値 ELSE 0 END) AS 合計欄_標準税率_税率値
      ,SUM([合計欄_標準税率_税抜合計]) AS 合計欄_標準税率_税抜合計
      ,SUM([合計欄_標準税率_消費税]) AS 合計欄_標準税率_消費税
      ,SUM([合計欄_標準税率_税込合計]) AS 合計欄_標準税率_税込合計
      ,SUM([合計欄_標準税率_内税込合計]) AS 合計欄_標準税率_内税込合計
      ,SUM([合計欄_非課税合計]) AS 合計欄_非課税合計
      ,[消費税計算方法区分]
      ,[消費税計算方法切替日]
      ,[売上日]
      ,[伝票番号]
      ,[税出力区分]
  FROM [SVJ_納品明細書k_通常伝票] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
   AND [SESSIONID] = :aspitId
   AND [行番号] = 1
   AND [選択ﾌﾗｸﾞ] = 1
 GROUP BY
       [企業CD]
      ,[伝票番号]
      ,[税出力区分]
      ,[消費税計算方法区分]
      ,[消費税計算方法切替日]
      ,[売上日]
      ,[合計欄_軽減税率_税率値]
      ,[合計欄_標準税率_税率値]
SQL;

        if ($requestData['previewType'] != "2") {
            //選択データ出力押下以外の場合
            $sql = str_replace('AND [選択ﾌﾗｸﾞ] = 1', '', $sql);
        }

        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * 伝票別税種別合計情報の取得処理。
     *
     * @param string $createDateTime 作成日時
     * @param array  $denpyoSumInfo  伝票別税種別合計情報
     * @param array  $requestData    画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時。
     * @noinspection PhpArrayWriteIsNotUsedInspection 誤検知の警告「Array write access is unused」を抑止
     */
    private function updateDenpyoSumInfo(string $createDateTime, array $denpyoSumInfo, array $requestData)
    {
        //1：合計行、2：旧税率、3：軽減/標準/非課税
        $tempInfo = [
            '合計欄_左_ラベル_1'  => '',
            '合計欄_左_ラベル_2'  => '',
            '合計欄_左_ラベル_3'  => '',
            '合計欄_左_ラベル_4'  => '',
            '合計欄_左_金額_1' => '0',
            '合計欄_左_金額_2' => '0',
            '合計欄_左_金額_3' => '0',
            '合計欄_左_金額_4' => '0',
            '合計欄_中_ラベル_1'  => '',
            '合計欄_中_ラベル_2'  => '',
            '合計欄_中_ラベル_3'  => '',
            '合計欄_中_ラベル_4'  => '',
            '合計欄_中_金額_1' => '0',
            '合計欄_中_金額_2' => '0',
            '合計欄_中_金額_3' => '0',
            '合計欄_中_金額_4' => '0',
            '合計欄_右_ラベル_1'  => '',
            '合計欄_右_ラベル_2'  => '',
            '合計欄_右_ラベル_3'  => '',
            '合計欄_右_ラベル_4'  => '',
            '合計欄_右_金額_1' => '0',
            '合計欄_右_金額_2' => '0',
            '合計欄_右_金額_3' => '0',
            '合計欄_右_金額_4' => '0',
        ];

        $index = 1;
        if ($denpyoSumInfo['税出力区分'] === '1') {
            //[M_企業仕入先].[消費得字計算区分]が伝票単位
            $tempInfo["合計欄_左_ラベル_$index"] = '税抜合計';
            $tempInfo["合計欄_左_金額_$index"] = $denpyoSumInfo['合計欄_税抜合計'];
            $tempInfo["合計欄_中_ラベル_$index"] = '消費税';
            $tempInfo["合計欄_中_金額_$index"] = $denpyoSumInfo['合計欄_消費税'];
            $tempInfo["合計欄_右_ラベル_$index"] = '税込合計';
            $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_税込合計'];
            $index++;
            if ($denpyoSumInfo['合計欄_旧税率_税込合計'] !== '0') {
                $tempInfo["合計欄_左_ラベル_$index"] = '旧税率対象合計';
                $tempInfo["合計欄_左_金額_$index"] = $denpyoSumInfo['合計欄_旧税率_税抜合計'];
                $tempInfo["合計欄_中_ラベル_$index"] = '旧税率消費税';
                $tempInfo["合計欄_中_金額_$index"] = $denpyoSumInfo['合計欄_旧税率_消費税'];
                $tempInfo["合計欄_右_ラベル_$index"] = '旧税率税込合計';
                $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_旧税率_税込合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_軽減税率_税込合計'] !== '0') {
                $tempInfo["合計欄_左_ラベル_$index"] = (int)$denpyoSumInfo['合計欄_軽減税率_税率値'] . '%対象合計';
                $tempInfo["合計欄_左_金額_$index"] = $denpyoSumInfo['合計欄_軽減税率_税抜合計'];
                $tempInfo["合計欄_中_ラベル_$index"] = (int)$denpyoSumInfo['合計欄_軽減税率_税率値'] . '%対象消費税';
                $tempInfo["合計欄_中_金額_$index"] = $denpyoSumInfo['合計欄_軽減税率_消費税'];
                $tempInfo["合計欄_右_ラベル_$index"] = (int)$denpyoSumInfo['合計欄_軽減税率_税率値'] . '%税込合計';
                $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_軽減税率_税込合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_標準税率_税込合計'] !== '0') {
                $tempInfo["合計欄_左_ラベル_$index"] = (int)$denpyoSumInfo['合計欄_標準税率_税率値'] . '%対象合計';
                $tempInfo["合計欄_左_金額_$index"] = $denpyoSumInfo['合計欄_標準税率_税抜合計'];
                $tempInfo["合計欄_中_ラベル_$index"] = (int)$denpyoSumInfo['合計欄_標準税率_税率値'] . '%対象消費税';
                $tempInfo["合計欄_中_金額_$index"] = $denpyoSumInfo['合計欄_標準税率_消費税'];
                $tempInfo["合計欄_右_ラベル_$index"] = (int)$denpyoSumInfo['合計欄_標準税率_税率値'] . '%税込合計';
                $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_標準税率_税込合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_非課税合計'] !== '0') {
                $tempInfo["合計欄_左_ラベル_$index"] = '非課税';
                $tempInfo["合計欄_左_金額_$index"] = $denpyoSumInfo['合計欄_非課税合計'];
            }
        } elseif ($denpyoSumInfo['消費税計算方法切替日'] > $denpyoSumInfo['売上日']) {
            //インボイス非対応
            $tempInfo["合計欄_右_ラベル_$index"] = '合計金額';
            $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計金額'];
            $index++;
            if ($denpyoSumInfo['合計欄_旧税率_内税込合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_$index"] = '旧税率合計金額';
                $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_旧税率_内税込合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_軽減税率_内税込合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_$index"] = (int)$denpyoSumInfo['合計欄_軽減税率_税率値'] . '%合計金額';
                $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_軽減税率_内税込合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_標準税率_内税込合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_$index"] = (int)$denpyoSumInfo['合計欄_標準税率_税率値'] . '%合計金額';
                $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_標準税率_内税込合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_非課税合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_$index"] = '非課税';
                $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_非課税合計'];
            }
        } elseif ($denpyoSumInfo['消費税計算方法区分'] === '1') {
            //インボイス対応後、税抜計算
            $tempInfo["合計欄_右_ラベル_$index"] = '税抜合計';
            $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_税抜合計'];
            $index++;
            if ($denpyoSumInfo['合計欄_旧税率_税抜合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_$index"] = '旧税率税抜合計';
                $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_旧税率_税抜合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_軽減税率_税抜合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_$index"] = (int)$denpyoSumInfo['合計欄_軽減税率_税率値'] . '%税抜合計';
                $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_軽減税率_税抜合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_標準税率_税抜合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_$index"] = (int)$denpyoSumInfo['合計欄_標準税率_税率値'] . '%税抜合計';
                $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_標準税率_税抜合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_非課税合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_$index"] = '非課税';
                $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_非課税合計'];
            }
        } else {
            //インボイス対応後、税込計算
            $tempInfo["合計欄_右_ラベル_$index"] = '税込合計';
            $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_税込合計'];
            $index++;
            if ($denpyoSumInfo['合計欄_旧税率_税込合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_$index"] = '旧税率税込合計';
                $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_旧税率_税込合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_軽減税率_税込合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_$index"] = (int)$denpyoSumInfo['合計欄_軽減税率_税率値'] . '%税込合計';
                $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_軽減税率_税込合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_標準税率_税込合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_$index"] = (int)$denpyoSumInfo['合計欄_標準税率_税率値'] . '%税込合計';
                $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_標準税率_税込合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_非課税合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_$index"] = '非課税';
                $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_非課税合計'];
            }
        }

        //SQL構築
        $sql = <<<SQL
UPDATE [SVJ_納品明細書k_通常伝票]
   SET [合計欄_左_ラベル_1] = :leftLabel_1
      ,[合計欄_左_ラベル_2] = :leftLabel_2
      ,[合計欄_左_ラベル_3] = :leftLabel_3
      ,[合計欄_左_ラベル_4] = :leftLabel_4
      ,[合計欄_左_金額_1] = :leftMoney_1
      ,[合計欄_左_金額_2] = :leftMoney_2
      ,[合計欄_左_金額_3] = :leftMoney_3
      ,[合計欄_左_金額_4] = :leftMoney_4
      ,[合計欄_中_ラベル_1] = :centerLabel_1
      ,[合計欄_中_ラベル_2] = :centerLabel_2
      ,[合計欄_中_ラベル_3] = :centerLabel_3
      ,[合計欄_中_ラベル_4] = :centerLabel_4
      ,[合計欄_中_金額_1] = :centerMoney_1
      ,[合計欄_中_金額_2] = :centerMoney_2
      ,[合計欄_中_金額_3] = :centerMoney_3
      ,[合計欄_中_金額_4] = :centerMoney_4
      ,[合計欄_右_ラベル_1] = :rightLabel_1
      ,[合計欄_右_ラベル_2] = :rightLabel_2
      ,[合計欄_右_ラベル_3] = :rightLabel_3
      ,[合計欄_右_ラベル_4] = :rightLabel_4
      ,[合計欄_右_金額_1] = :rightMoney_1
      ,[合計欄_右_金額_2] = :rightMoney_2
      ,[合計欄_右_金額_3] = :rightMoney_3
      ,[合計欄_右_金額_4] = :rightMoney_4
 WHERE [作成日時]   = :createDateTime
   AND [SESSIONID]  = :aspitId
   AND [企業CD]     = :kigyoCode
   AND [伝票番号]   = :denpyoNumber
   AND [選択ﾌﾗｸﾞ] = 1
SQL;

        if ($requestData['previewType'] != "2") {
            //選択データ出力押下以外の場合
            $sql = str_replace('AND [選択ﾌﾗｸﾞ] = 1', '', $sql);
        }

        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('leftLabel_1', $tempInfo['合計欄_左_ラベル_1']);
        $stmt->bindStrValue('leftLabel_2', $tempInfo['合計欄_左_ラベル_2']);
        $stmt->bindStrValue('leftLabel_3', $tempInfo['合計欄_左_ラベル_3']);
        $stmt->bindStrValue('leftLabel_4', $tempInfo['合計欄_左_ラベル_4']);
        $stmt->bindDecValue('leftMoney_1', $tempInfo['合計欄_左_金額_1']);
        $stmt->bindDecValue('leftMoney_2', $tempInfo['合計欄_左_金額_2']);
        $stmt->bindDecValue('leftMoney_3', $tempInfo['合計欄_左_金額_3']);
        $stmt->bindDecValue('leftMoney_4', $tempInfo['合計欄_左_金額_4']);
        $stmt->bindStrValue('centerLabel_1', $tempInfo['合計欄_中_ラベル_1']);
        $stmt->bindStrValue('centerLabel_2', $tempInfo['合計欄_中_ラベル_2']);
        $stmt->bindStrValue('centerLabel_3', $tempInfo['合計欄_中_ラベル_3']);
        $stmt->bindStrValue('centerLabel_4', $tempInfo['合計欄_中_ラベル_4']);
        $stmt->bindDecValue('centerMoney_1', $tempInfo['合計欄_中_金額_1']);
        $stmt->bindDecValue('centerMoney_2', $tempInfo['合計欄_中_金額_2']);
        $stmt->bindDecValue('centerMoney_3', $tempInfo['合計欄_中_金額_3']);
        $stmt->bindDecValue('centerMoney_4', $tempInfo['合計欄_中_金額_4']);
        $stmt->bindStrValue('rightLabel_1', $tempInfo['合計欄_右_ラベル_1']);
        $stmt->bindStrValue('rightLabel_2', $tempInfo['合計欄_右_ラベル_2']);
        $stmt->bindStrValue('rightLabel_3', $tempInfo['合計欄_右_ラベル_3']);
        $stmt->bindStrValue('rightLabel_4', $tempInfo['合計欄_右_ラベル_4']);
        $stmt->bindDecValue('rightMoney_1', $tempInfo['合計欄_右_金額_1']);
        $stmt->bindDecValue('rightMoney_2', $tempInfo['合計欄_右_金額_2']);
        $stmt->bindDecValue('rightMoney_3', $tempInfo['合計欄_右_金額_3']);
        $stmt->bindDecValue('rightMoney_4', $tempInfo['合計欄_右_金額_4']);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $denpyoSumInfo['企業CD']);
        $stmt->bindIntValue('denpyoNumber', $denpyoSumInfo['伝票番号']);
        //SQL実行
        $stmt->executeSql();
    }
//endregion

    //region 各種合計データの登録処理
    /**
     * 各種合計データの登録処理。
     *
     * @param string $createDateTime 抽ワークテーブルの[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertTotalListTable(string $createDateTime, array $requestData)
    {
        //初期化処理
        $this->deleteFirstInsertData($createDateTime);

        //足りない行を追加
        $this->insertMeisaiData($createDateTime, $requestData);

        //伝票計データ作成処理
        $this->insertDenpyoData($createDateTime, $requestData);

        //備考データ作成処理
        $this->insertBikoData($createDateTime, $requestData);

        //科目計出力がONの場合、科目計データ登録
        if ($requestData['outputCondition_subject']) {
            //空行データを登録
            $this->insertEmptyData($createDateTime, $requestData, true);
            //科目計データ登録
            $this->insertKamokuData($createDateTime, $requestData);
        }

        //総計出力がONの場合、総計データ登録
        if ($requestData['outputCondition_total']) {
            //空行データを登録
            $this->insertEmptyData($createDateTime, $requestData, false);
            //税率別計データを登録
            $this->insertTaxRateData($createDateTime, $requestData);
            //総計データを登録
            $this->insertTotalData($createDateTime, $requestData);
        }

        //改ページキーを取得し、ページ数をセット
        $this->updatePageNum($createDateTime, $requestData);

        //FC企業関連データ更新
        $this->updateFCKigyoData($createDateTime, $requestData);
    }

    /**
     * 各種合計データの登録処理。(初期化処理)
     *
     * @param string $createDateTime ワークテーブルの[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteFirstInsertData(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [SVJ_納品明細書k]
 WHERE [作成日時] = :createDateTime
 AND [SESSIONID] = :aspitId
 AND [初回登録ﾌﾗｸﾞ] = 0
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * 各種合計データの登録処理。(足りない明細行を追加)
     *
     * @param string $createDateTime 抽ワークテーブルの[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertMeisaiData(string $createDateTime, array $requestData)
    {
        //伝票ごとの最終行を取得
        //SQL構築
        $sql = <<<SQL
SELECT
 [企業CD]
,[店舗CD]
,[部門CD]
,[伝票番号]
,[売上日]
,[納品日]
,MAX([行番号]) AS 最終行
FROM
 [SVJ_納品明細書k] WITH (NOLOCK)
WHERE [作成日時] = :createDateTime
  AND [SESSIONID] = :aspitId
  AND [選択ﾌﾗｸﾞ] = 1
  AND [表示ﾌﾗｸﾞ] = 1
GROUP BY
 [企業CD]
,[店舗CD]
,[部門CD]
,[伝票番号]
,[売上日]
,[納品日]
SQL;

        if ($requestData['previewType'] != "2") {
            //選択データ出力押下以外の場合
            $sql = str_replace('AND [選択ﾌﾗｸﾞ] = 1', '', $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //複数項目取得
        $list = $stmt->selectArrayData();

        //6行未満の伝票は、不足分に1行目のデータを登録する
        foreach ($list as $data) {
            if ($data['最終行'] < 6) {
                for ($xLineNum = $data['最終行'] + 1; $xLineNum <= 6; $xLineNum++) {
                    //SQL構築
                    $sql = <<<SQL
INSERT INTO [SVJ_納品明細書k]
([SESSIONID]
,[作成日時]
,[サーバー名]
,[企業CD]
,[企業名]
,[店舗CD]
,[店舗名]
,[部門CD]
,[部門名称]
,[表示ﾌﾗｸﾞ]
,[控ﾌﾗｸﾞ]
,[ﾍﾟｰｼﾞ数]
,[違算ﾌﾗｸﾞ]
,[選択ﾌﾗｸﾞ]
,[会社名表示ﾌﾗｸﾞ]
,[消費税計算区分]
,[伝票番号]
,[伝票区分]
,[仕入先CD]
,[仕入先名]
,[営業所CD]
,[営業所名]
,[科目CD]
,[科目名称]
,[売上日]
,[発注日]
,[納品日]
,[行番号]
,[合計金額]
,[消費税]
,[税込金額]
,[店舗仕入単価設定区分]
,[配送ﾊﾟﾀｰﾝCD]
,[配送ﾊﾟﾀｰﾝ名称]
,[伝票補足]
,[単価ラベル]
,[インボイス利用不可文言]
,[合計欄_税抜合計]
,[合計欄_消費税]
,[合計欄_税込合計]
,[合計欄_旧税率_税抜合計]
,[合計欄_旧税率_消費税]
,[合計欄_旧税率_税込合計]
,[合計欄_旧税率_内税込合計]
,[合計欄_軽減税率_税率値]
,[合計欄_軽減税率_税抜合計]
,[合計欄_軽減税率_消費税]
,[合計欄_軽減税率_税込合計]
,[合計欄_軽減税率_内税込合計]
,[合計欄_標準税率_税率値]
,[合計欄_標準税率_税抜合計]
,[合計欄_標準税率_消費税]
,[合計欄_標準税率_税込合計]
,[合計欄_標準税率_内税込合計]
,[合計欄_非課税合計]
,[表示順用配送ﾙｰﾄCD]
,[表示順用優先順位]
)
SELECT
 [SESSIONID]
,[作成日時]
,[サーバー名]
,[企業CD]
,[企業名]
,[店舗CD]
,[店舗名]
,[部門CD]
,[部門名称]
,[表示ﾌﾗｸﾞ]
,[控ﾌﾗｸﾞ]
,[ﾍﾟｰｼﾞ数]
,[違算ﾌﾗｸﾞ]
,[選択ﾌﾗｸﾞ]
,[会社名表示ﾌﾗｸﾞ]
,[消費税計算区分]
,[伝票番号]
,[伝票区分]
,[仕入先CD]
,[仕入先名]
,[営業所CD]
,[営業所名]
,[科目CD]
,[科目名称]
,[売上日]
,[発注日]
,[納品日]
,:lineNum AS [行番号]
,[合計金額]
,[消費税]
,[税込金額]
,[店舗仕入単価設定区分]
,[配送ﾊﾟﾀｰﾝCD]
,[配送ﾊﾟﾀｰﾝ名称]
,[伝票補足]
,[単価ラベル]
,[インボイス利用不可文言]
,[合計欄_税抜合計]
,[合計欄_消費税]
,[合計欄_税込合計]
,[合計欄_旧税率_税抜合計]
,[合計欄_旧税率_消費税]
,[合計欄_旧税率_税込合計]
,[合計欄_旧税率_内税込合計]
,[合計欄_軽減税率_税率値]
,[合計欄_軽減税率_税抜合計]
,[合計欄_軽減税率_消費税]
,[合計欄_軽減税率_税込合計]
,[合計欄_軽減税率_内税込合計]
,[合計欄_標準税率_税率値]
,[合計欄_標準税率_税抜合計]
,[合計欄_標準税率_消費税]
,[合計欄_標準税率_税込合計]
,[合計欄_標準税率_内税込合計]
,[合計欄_非課税合計]
,[表示順用配送ﾙｰﾄCD]
,[表示順用優先順位]
FROM [SVJ_納品明細書k] WITH(NOLOCK)
WHERE [SESSIONID] = :aspitId
  AND [作成日時] = :createDateTime
  AND [企業CD] = :kigyoCode
  AND [店舗CD] = :tenpoCode
  AND [部門CD] = :bumonCode
  AND [伝票番号] = :denpyoNo
  AND [売上日] = :uriageDate
  AND [納品日] = :nouhinDate
  AND [行番号] = 1
  AND [選択ﾌﾗｸﾞ] = 1
  AND [表示ﾌﾗｸﾞ] = 1
SQL;

                    if ($requestData['previewType'] != "2") {
                        //選択データ出力押下以外の場合
                        $sql = str_replace('AND [選択ﾌﾗｸﾞ] = 1', '', $sql);
                    }
                    //プリペアドステートメント
                    $stmt = $this->prepare($sql);
                    $stmt->bindIntValue('lineNum', $xLineNum);
                    $stmt->bindStrValue('createDateTime', $createDateTime);
                    $stmt->bindStrValue('aspitId', $this->getAspitID());
                    $stmt->bindIntValue('kigyoCode', $data['企業CD']);
                    $stmt->bindIntValue('tenpoCode', $data['店舗CD']);
                    $stmt->bindIntValue('bumonCode', $data['部門CD']);
                    $stmt->bindIntValue('denpyoNo', $data['伝票番号']);
                    $stmt->bindStrValue('uriageDate', $data['売上日']);
                    $stmt->bindStrValue('nouhinDate', $data['納品日']);
                    //SQL実行
                    $stmt->executeSql();
                }
            }
        }
    }

    /**
     * 各種合計データの登録処理。(伝票計データを登録)
     *
     * @param string $createDateTime 抽ワークテーブルの[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertDenpyoData(string $createDateTime, array $requestData)
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [SVJ_納品明細書k]
([SESSIONID]
,[作成日時]
,[サーバー名]
,[企業CD]
,[企業名]
,[店舗CD]
,[店舗名]
,[部門CD]
,[部門名称]
,[表示ﾌﾗｸﾞ]
,[控ﾌﾗｸﾞ]
,[ﾍﾟｰｼﾞ数]
,[違算ﾌﾗｸﾞ]
,[選択ﾌﾗｸﾞ]
,[会社名表示ﾌﾗｸﾞ]
,[消費税計算区分]
,[伝票番号]
,[伝票区分]
,[仕入先CD]
,[仕入先名]
,[営業所CD]
,[営業所名]
,[科目CD]
,[科目名称]
,[売上日]
,[納品日]
,[行番号]
,[合計金額]
,[消費税]
,[税込金額]
,[店舗仕入単価設定区分]
,[配送ﾊﾟﾀｰﾝCD]
,[配送ﾊﾟﾀｰﾝ名称]
,[伝票補足]
,[単価ラベル]
,[インボイス利用不可文言]
,[合計欄_税抜合計]
,[合計欄_消費税]
,[合計欄_税込合計]
,[合計欄_旧税率_税抜合計]
,[合計欄_旧税率_消費税]
,[合計欄_旧税率_税込合計]
,[合計欄_旧税率_内税込合計]
,[合計欄_軽減税率_税率値]
,[合計欄_軽減税率_税抜合計]
,[合計欄_軽減税率_消費税]
,[合計欄_軽減税率_税込合計]
,[合計欄_軽減税率_内税込合計]
,[合計欄_標準税率_税率値]
,[合計欄_標準税率_税抜合計]
,[合計欄_標準税率_消費税]
,[合計欄_標準税率_税込合計]
,[合計欄_標準税率_内税込合計]
,[合計欄_非課税合計]
,[表示順用配送ﾙｰﾄCD]
,[表示順用優先順位]
,[改訂番号]
)
SELECT
 [SESSIONID]
,[作成日時]
,[サーバー名]
,[企業CD]
,[企業名]
,[店舗CD]
,[店舗名]
,[部門CD]
,[部門名称]
,0 AS [表示ﾌﾗｸﾞ]
,0 AS [控ﾌﾗｸﾞ]
,0 AS [ﾍﾟｰｼﾞ数]
,0 AS [違算ﾌﾗｸﾞ]
,1 AS [選択ﾌﾗｸﾞ]
,[会社名表示ﾌﾗｸﾞ]
,[消費税計算区分]
,[伝票番号]
,[伝票区分]
,[仕入先CD]
,[仕入先名]
,[営業所CD]
,[営業所名]
,[科目CD]
,[科目名称]
,[売上日]
,[納品日]
,0 AS [行番号]
,[合計金額]
,[消費税]
,[税込金額]
,[店舗仕入単価設定区分]
,[配送ﾊﾟﾀｰﾝCD]
,[配送ﾊﾟﾀｰﾝ名称]
,[伝票補足]
,[単価ラベル]
,[インボイス利用不可文言]
,[合計欄_税抜合計]
,[合計欄_消費税]
,[合計欄_税込合計]
,[合計欄_旧税率_税抜合計]
,[合計欄_旧税率_消費税]
,[合計欄_旧税率_税込合計]
,[合計欄_旧税率_内税込合計]
,[合計欄_軽減税率_税率値]
,[合計欄_軽減税率_税抜合計]
,[合計欄_軽減税率_消費税]
,[合計欄_軽減税率_税込合計]
,[合計欄_軽減税率_内税込合計]
,[合計欄_標準税率_税率値]
,[合計欄_標準税率_税抜合計]
,[合計欄_標準税率_消費税]
,[合計欄_標準税率_税込合計]
,[合計欄_標準税率_内税込合計]
,[合計欄_非課税合計]
,[表示順用配送ﾙｰﾄCD]
,[表示順用優先順位]
,[改訂番号]
FROM [SVJ_納品明細書k] WITH(NOLOCK)
WHERE [SESSIONID] = :aspitId
  AND [作成日時] = :createDateTime
  AND [行番号] = 1
  AND [選択ﾌﾗｸﾞ] = 1
  AND [表示ﾌﾗｸﾞ] = 1
GROUP BY
 [SESSIONID]
,[作成日時]
,[サーバー名]
,[企業CD]
,[企業名]
,[店舗CD]
,[店舗名]
,[部門CD]
,[部門名称]
,[会社名表示ﾌﾗｸﾞ]
,[消費税計算区分]
,[伝票番号]
,[伝票区分]
,[仕入先CD]
,[仕入先名]
,[営業所CD]
,[営業所名]
,[科目CD]
,[科目名称]
,[売上日]
,[納品日]
,[合計金額]
,[消費税]
,[税込金額]
,[店舗仕入単価設定区分]
,[配送ﾊﾟﾀｰﾝCD]
,[配送ﾊﾟﾀｰﾝ名称]
,[伝票補足]
,[単価ラベル]
,[インボイス利用不可文言]
,[合計欄_税抜合計]
,[合計欄_消費税]
,[合計欄_税込合計]
,[合計欄_旧税率_税抜合計]
,[合計欄_旧税率_消費税]
,[合計欄_旧税率_税込合計]
,[合計欄_旧税率_内税込合計]
,[合計欄_軽減税率_税率値]
,[合計欄_軽減税率_税抜合計]
,[合計欄_軽減税率_消費税]
,[合計欄_軽減税率_税込合計]
,[合計欄_軽減税率_内税込合計]
,[合計欄_標準税率_税率値]
,[合計欄_標準税率_税抜合計]
,[合計欄_標準税率_消費税]
,[合計欄_標準税率_税込合計]
,[合計欄_標準税率_内税込合計]
,[合計欄_非課税合計]
,[表示順用配送ﾙｰﾄCD]
,[表示順用優先順位]
,[改訂番号]
ORDER BY
 [企業CD]
,[店舗CD]
,[部門CD]
,[売上日]
,[納品日]
,[伝票番号]
SQL;

        if ($requestData['previewType'] != "2") {
            //選択データ出力押下以外の場合
            $sql = str_replace('AND [選択ﾌﾗｸﾞ] = 1', '', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * 各種合計データの登録処理。(備考データを登録)
     *
     * @param string $createDateTime 抽ワークテーブルの[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertBikoData(string $createDateTime, array $requestData)
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [SVJ_納品明細書k]
( [SESSIONID]
,[作成日時]
,[サーバー名]
,[企業CD]
,[企業名]
,[店舗CD]
,[店舗名]
,[部門CD]
,[部門名称]
,[表示ﾌﾗｸﾞ]
,[控ﾌﾗｸﾞ]
,[ﾍﾟｰｼﾞ数]
,[違算ﾌﾗｸﾞ]
,[選択ﾌﾗｸﾞ]
,[伝票番号]
,[仕入先CD]
,[仕入先名]
,[営業所CD]
,[営業所名]
,[科目CD]
,[売上日]
,[発注日]
,[納品日]
,[行番号]
,[備考区分]
,[備考]
,[店舗仕入単価設定区分]
,[配送ﾊﾟﾀｰﾝCD]
,[配送ﾊﾟﾀｰﾝ名称]
,[単価ラベル]
,[インボイス利用不可文言]
,[表示順用配送ﾙｰﾄCD]
,[表示順用優先順位]
)
SELECT
 [SESSIONID]
,[作成日時]
,[サーバー名]
,[企業CD]
,[企業名]
,[店舗CD]
,[店舗名]
,[部門CD]
,[部門名称]
,2 AS [表示ﾌﾗｸﾞ]
,0 AS [控ﾌﾗｸﾞ]
,0 AS [ﾍﾟｰｼﾞ数]
,0 AS [違算ﾌﾗｸﾞ]
,1 AS [選択ﾌﾗｸﾞ]
,[伝票番号]
,[仕入先CD]
,[仕入先名]
,[営業所CD]
,[営業所名]
,[科目CD]
,[売上日]
,[発注日]
,[納品日]
,0 AS 行番号
,[備考区分]
,[備考]
,[店舗仕入単価設定区分]
,[配送ﾊﾟﾀｰﾝCD]
,[配送ﾊﾟﾀｰﾝ名称]
,[単価ラベル]
,[インボイス利用不可文言]
,[表示順用配送ﾙｰﾄCD]
,[表示順用優先順位]
FROM [SVJ_納品明細書k] WITH(NOLOCK)
WHERE [SESSIONID] = :aspitId
  AND [作成日時] = :createDateTime
  AND [選択ﾌﾗｸﾞ] = 1
  AND [備考区分] = 1
GROUP BY
 [SESSIONID]
,[作成日時]
,[サーバー名]
,[企業CD]
,[企業名]
,[店舗CD]
,[店舗名]
,[部門CD]
,[部門名称]
,[伝票番号]
,[仕入先CD]
,[仕入先名]
,[営業所CD]
,[営業所名]
,[科目CD]
,[売上日]
,[発注日]
,[納品日]
,[備考区分]
,[備考]
,[店舗仕入単価設定区分]
,[配送ﾊﾟﾀｰﾝCD]
,[配送ﾊﾟﾀｰﾝ名称]
,[単価ラベル]
,[インボイス利用不可文言]
,[表示順用配送ﾙｰﾄCD]
,[表示順用優先順位]
SQL;

        if ($requestData['previewType'] != "2") {
            //選択データ出力押下以外の場合
            $sql = str_replace('AND [選択ﾌﾗｸﾞ] = 1', '', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * 各種合計データの登録処理。(空行データを登録)
     *
     * @param string $createDateTime 抽ワークテーブルの[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @param bool   $isKamokuFlg    表示ﾌﾗｸﾞ(True:科目計前 → 3, false:総計前 → 5)
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertEmptyData(string $createDateTime, array $requestData, bool $isKamokuFlg)
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [SVJ_納品明細書k]
([SESSIONID]
,[作成日時]
,[サーバー名]
,[企業CD]
,[企業名]
,[店舗CD]
,[店舗名]
,[部門CD]
,[部門名称]
,[表示ﾌﾗｸﾞ]
,[控ﾌﾗｸﾞ]
,[ﾍﾟｰｼﾞ数]
,[選択ﾌﾗｸﾞ]
,[会社名表示ﾌﾗｸﾞ]
,[消費税計算区分]
,[伝票番号]
,[仕入先CD]
,[仕入先名]
,[営業所CD]
,[営業所名]
,[売上日]
,[納品日]
,[行番号]
,[合計金額]
,[消費税]
,[税込金額]
,[店舗仕入単価設定区分]
,[単価ラベル]
,[インボイス利用不可文言]
,[表示順用配送ﾙｰﾄCD]
,[表示順用優先順位]
)
SELECT
 [SESSIONID]
,[作成日時]
,[サーバー名]
,[企業CD]
,[企業名]
,[店舗CD]
,[店舗名]
,[部門CD]
,[部門名称]
,:displayFlag  AS [表示ﾌﾗｸﾞ]
,0 AS [控ﾌﾗｸﾞ]
,0 AS [ﾍﾟｰｼﾞ数]
,1 AS [選択ﾌﾗｸﾞ]
,[会社名表示ﾌﾗｸﾞ]
,[消費税計算区分]
,99999999 AS [伝票番号]
,[仕入先CD]
,[仕入先名]
,[営業所CD]
,[営業所名]
,[売上日]
,[納品日]
,0 AS [行番号]
,SUM([合計金額]) AS [合計金額]
,SUM([消費税]) AS [消費税]
,SUM([税込金額]) AS [税込金額]
,[店舗仕入単価設定区分]
,[単価ラベル]
,[インボイス利用不可文言]
,[表示順用配送ﾙｰﾄCD]
,[表示順用優先順位]
FROM [SVJ_納品明細書k] WITH(NOLOCK)
WHERE [SESSIONID] = :aspitId
  AND [作成日時] = :createDateTime
  AND [選択ﾌﾗｸﾞ] = 1
  AND [表示ﾌﾗｸﾞ] = 0
GROUP BY
 [SESSIONID]
,[作成日時]
,[サーバー名]
,[企業CD]
,[企業名]
,[店舗CD]
,[店舗名]
,[部門CD]
,[部門名称]
,[会社名表示ﾌﾗｸﾞ]
,[消費税計算区分]
,[仕入先CD]
,[仕入先名]
,[営業所CD]
,[営業所名]
,[売上日]
,[納品日]
,[店舗仕入単価設定区分]
,[単価ラベル]
,[インボイス利用不可文言]
,[表示順用配送ﾙｰﾄCD]
,[表示順用優先順位]
SQL;

        if ($requestData['previewType'] != "2") {
            //選択データ出力押下以外の場合
            $sql = str_replace('AND [選択ﾌﾗｸﾞ] = 1', '', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('displayFlag', $isKamokuFlg ? 3 : 5);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * 各種合計データの登録処理。(科目計データを登録)
     *
     * @param string $createDateTime 抽ワークテーブルの[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertKamokuData(string $createDateTime, array $requestData)
    {
        //改ページキーを取得
        //SQL構築
        $sql = <<<SQL
SELECT
 RIGHT('00000000' + CONVERT(VARCHAR,[企業CD]), 8)
     + RIGHT('0000' + CONVERT(VARCHAR,[店舗CD]), 4)
     + RIGHT('0000' + CONVERT(VARCHAR,[部門CD]), 4)
     + REPLACE([売上日],'/','')
     + REPLACE([納品日],'/','') AS KeyCD
,[企業CD]
,[店舗CD]
,[部門CD]
,[売上日]
,[納品日]
,[科目CD]
FROM [SVJ_納品明細書k] WITH (NOLOCK)
WHERE [作成日時] = :createDateTime
  AND [SESSIONID] = :aspitId
  AND [選択ﾌﾗｸﾞ] = 1
  AND [表示ﾌﾗｸﾞ] = 0
GROUP BY
 [企業CD]
,[店舗CD]
,[部門CD]
,[売上日]
,[納品日]
,[科目CD]
ORDER BY
 [企業CD]
,[店舗CD]
,[部門CD]
,[売上日]
,[納品日]
,[科目CD]
SQL;

        if ($requestData['previewType'] != "2") {
            //選択データ出力押下以外の場合
            $sql = str_replace('AND [選択ﾌﾗｸﾞ] = 1', '', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //複数項目取得
        $meisaiData = $stmt->selectArrayData();


        //伝票ごとのループ
        $key = '';
        $kamokuCode = '';
        $rowCnt = 0;
        foreach ($meisaiData as $row) {
            //前回改ページキーと一致しない値があるか判定
            if ($key == $row['keyCD']) {
                //行番号のセット
                if ($kamokuCode == $row['科目CD']) {
                    $rowCnt = 0;
                } else {
                    $rowCnt++;
                }
            } else {
                //行番号をクリア
                $rowCnt = 0;
            }


            //SQL構築
            $sql = <<<SQL
INSERT INTO [SVJ_納品明細書k]
([SESSIONID]
,[作成日時]
,[サーバー名]
,[企業CD]
,[企業名]
,[店舗CD]
,[店舗名]
,[部門CD]
,[部門名称]
,[表示ﾌﾗｸﾞ]
,[控ﾌﾗｸﾞ]
,[ﾍﾟｰｼﾞ数]
,[違算ﾌﾗｸﾞ]
,[選択ﾌﾗｸﾞ]
,[会社名表示ﾌﾗｸﾞ]
,[消費税計算区分]
,[伝票番号]
,[仕入先CD]
,[仕入先名]
,[営業所CD]
,[営業所名]
,[科目CD]
,[科目名称]
,[売上日]
,[納品日]
,[行番号]
,[合計金額]
,[消費税]
,[税込金額]
,[店舗仕入単価設定区分]
,[単価ラベル]
,[インボイス利用不可文言]
,[表示順用配送ﾙｰﾄCD]
,[表示順用優先順位]
)
SELECT
 [SESSIONID]
,[作成日時]
,[サーバー名]
,[企業CD]
,[企業名]
,[店舗CD]
,[店舗名]
,[部門CD]
,[部門名称]
,4 AS 表示ﾌﾗｸﾞ
,0 AS 控ﾌﾗｸﾞ
,0 AS ﾍﾟｰｼﾞ数
,0 AS 違算ﾌﾗｸﾞ
,1 AS 選択ﾌﾗｸﾞ
,[会社名表示ﾌﾗｸﾞ]
,[消費税計算区分]
,99999999 AS 伝票番号
,[仕入先CD]
,[仕入先名]
,[営業所CD]
,[営業所名]
,[科目CD]
,[科目名称]
,[売上日]
,[納品日]
,:lineNum AS 行番号
,SUM([合計金額]) AS 合計金額
,SUM([消費税]) AS 消費税
,SUM([税込金額]) AS 税込金額
,[店舗仕入単価設定区分]
,[単価ラベル]
,[インボイス利用不可文言]
,[表示順用配送ﾙｰﾄCD]
,[表示順用優先順位]
FROM [SVJ_納品明細書k] WITH(NOLOCK)
WHERE [SESSIONID] = :aspitId
  AND [作成日時] = :createDateTime
  AND [企業CD] = :kigyoCode
  AND [店舗CD] = :tenpoCode
  AND [部門CD] = :bumonCode
  AND [科目CD] = :kamokuCode
  AND [売上日] = :uriageDate
  AND [納品日] = :nouhinDate
  AND [選択ﾌﾗｸﾞ] = 1
  AND [表示ﾌﾗｸﾞ] = 0
GROUP BY
 [SESSIONID]
,[作成日時]
,[サーバー名]
,[企業CD]
,[企業名]
,[店舗CD]
,[店舗名]
,[部門CD]
,[部門名称]
,[会社名表示ﾌﾗｸﾞ]
,[消費税計算区分]
,[仕入先CD]
,[仕入先名]
,[営業所CD]
,[営業所名]
,[科目CD]
,[科目名称]
,[売上日]
,[納品日]
,[店舗仕入単価設定区分]
,[単価ラベル]
,[インボイス利用不可文言]
,[表示順用配送ﾙｰﾄCD]
,[表示順用優先順位]
ORDER BY
 [企業CD]
,[店舗CD]
,[部門CD]
,[売上日]
,[納品日]
SQL;

            if ($requestData['previewType'] != "2") {
                //選択データ出力押下以外の場合
                $sql = str_replace('AND [選択ﾌﾗｸﾞ] = 1', '', $sql);
            }
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('createDateTime', $createDateTime);
            $stmt->bindStrValue('aspitId', $this->getAspitID());
            $stmt->bindIntValue('lineNum', $rowCnt);
            $stmt->bindIntValue('kigyoCode', $row['企業CD']);
            $stmt->bindIntValue('tenpoCode', $row['店舗CD']);
            $stmt->bindIntValue('bumonCode', $row['部門CD']);
            $stmt->bindIntValue('kamokuCode', $row['科目CD']);
            $stmt->bindStrValue('uriageDate', $row['売上日']);
            $stmt->bindStrValue('nouhinDate', $row['納品日']);
            //SQL実行
            $stmt->executeSql();

            //キーを更新
            $key = $row['keyCD'];
            $kamokuCode = $row['科目CD'];
        }
    }

    /**
     * 各種合計データの登録処理。(税率別計データを登録)
     *
     * @param string $createDateTime ワークテーブルの[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertTaxRateData(string $createDateTime, array $requestData)
    {
        //税種別合計情報を取得
        //SQL構築
        $sql = <<<SQL
SELECT
  '旧税率対象' AS [旧税率対象ﾗﾍﾞﾙ]
 ,SUM([合計欄_旧税率_消費税]) AS [合計欄_旧税率_消費税]
 ,SUM([合計欄_旧税率_税抜合計]) AS [合計欄_旧税率_税抜合計]
 ,SUM([合計欄_旧税率_税込合計]) AS [合計欄_旧税率_税込合計]
 ,SUM([合計欄_旧税率_内税込合計]) AS [合計欄_旧税率_内税込合計]
 ,MAX(CASE WHEN [合計欄_旧税率_税込合計] = 0 THEN [合計欄_軽減税率_税率値] ELSE 0 END) AS [合計欄_軽減税率_税率値]
 ,SUM([合計欄_軽減税率_消費税]) AS [合計欄_軽減税率_消費税]
 ,SUM([合計欄_軽減税率_税抜合計]) AS [合計欄_軽減税率_税抜合計]
 ,SUM([合計欄_軽減税率_税込合計]) AS [合計欄_軽減税率_税込合計]
 ,SUM([合計欄_軽減税率_内税込合計]) AS [合計欄_軽減税率_内税込合計]
 ,MAX(CASE WHEN [合計欄_旧税率_税込合計] = 0 THEN [合計欄_標準税率_税率値] ELSE 0 END) AS [合計欄_標準税率_税率値]
 ,SUM([合計欄_標準税率_消費税]) AS [合計欄_標準税率_消費税]
 ,SUM([合計欄_標準税率_税抜合計]) AS [合計欄_標準税率_税抜合計]
 ,SUM([合計欄_標準税率_税込合計]) AS [合計欄_標準税率_税込合計]
 ,SUM([合計欄_標準税率_内税込合計]) AS [合計欄_標準税率_内税込合計]
 ,'非課税対象' AS [非課税対象ﾗﾍﾞﾙ]
 ,0 AS [合計欄_非課税_消費税]
 ,SUM([合計欄_非課税合計]) AS [合計欄_非課税合計]
 ,[企業CD]
 ,[店舗CD]
 ,[部門CD]
 ,[仕入先CD]
 ,[営業所CD]
 ,[消費税計算方法区分]
 ,[消費税計算方法切替日]
 ,[売上日]
 ,[消費税計算区分]
 ,[納品日]
FROM [SVJ_納品明細書k] WITH(NOLOCK)
WHERE [SESSIONID] = :aspitId
  AND [作成日時] = :createDateTime
  AND [選択ﾌﾗｸﾞ] = 1
  AND [店舗仕入単価設定区分] <> 1
  AND [行番号] = 1
GROUP BY
 [企業CD]
,[店舗CD]
,[部門CD]
,[会社名表示ﾌﾗｸﾞ]
,[消費税計算区分]
,[仕入先CD]
,[営業所CD]
,[売上日]
,[納品日]
,[店舗仕入単価設定区分]
,[単価ラベル]
,[消費税計算区分]
,[消費税計算方法区分]
,[消費税計算方法切替日]
SQL;

        if ($requestData['previewType'] != "2") {
            //選択データ出力押下以外の場合
            $sql = str_replace('AND [選択ﾌﾗｸﾞ] = 1', '', $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //複数項目取得
        $meisaiData = $stmt->selectArrayData();

        //合計情報毎のループ
        foreach ($meisaiData as $row) {

            if ($row['消費税計算区分'] == "1") {
                //消費税計算区分=1(伝票単位)の場合
                //登録用データ作成（縦持ち）
                $tmpDataList = [];
                if ($row['合計欄_旧税率_税込合計']) {
                    $tmpDataList[] = [
                        'label' => $row['旧税率対象ﾗﾍﾞﾙ'],
                        'rate'  => $row['合計欄_旧税率_消費税'],
                        'sum'   => $row['合計欄_旧税率_税抜合計'],
                    ];
                }
                if ($row['合計欄_軽減税率_税込合計']) {
                    $tmpDataList[] = [
                        'label' => $row['合計欄_軽減税率_税率値'] . '%対象',
                        'rate'  => $row['合計欄_軽減税率_消費税'],
                        'sum'   => $row['合計欄_軽減税率_税抜合計'],
                    ];
                }
                if ($row['合計欄_標準税率_税込合計']) {
                    $tmpDataList[] = [
                        'label' => $row['合計欄_標準税率_税率値'] . '%対象',
                        'rate'  => $row['合計欄_標準税率_消費税'],
                        'sum'   => $row['合計欄_標準税率_税抜合計'],
                    ];
                }
                if ($row['合計欄_非課税合計']) {
                    $tmpDataList[] = [
                        'label' => $row['非課税対象ﾗﾍﾞﾙ'],
                        'rate'  => 0,
                        'sum'   => $row['合計欄_非課税合計'],
                    ];
                }

                //税種別合計情報が3件未満の場合は税率別計1のみ登録なので、登録用データを最大２件の横持ちに組み換え
                $dataList = [];
                foreach ($tmpDataList as $tmpIdx => $tmpData) {
                    $index = intdiv($tmpIdx, 2);
                    if ($tmpIdx % 2 === 0) {
                        $dataList[$index] = [
                            'displayFlag'   => ($tmpIdx === 0 ? 7 : 6),
                            'labelTaxRate1' => $tmpData['label'],
                            'taxRate1'      => $tmpData['rate'],
                            'sumTaxRate1'   => $tmpData['sum'],
                            'labelTaxRate2' => '',
                            'taxRate2'      => 0,
                            'sumTaxRate2'   => 0,
                        ];
                    } else {
                        $dataList[$index]['labelTaxRate2'] = $tmpData['label'];
                        $dataList[$index]['taxRate2'] = $tmpData['rate'];
                        $dataList[$index]['sumTaxRate2'] = $tmpData['sum'];
                    }
                }

                foreach ($dataList as $data) {
                    //SQL構築
                    $sql = <<<SQL
INSERT INTO [SVJ_納品明細書k]
([SESSIONID]
,[作成日時]
,[サーバー名]
,[企業CD]
,[企業名]
,[店舗CD]
,[店舗名]
,[部門CD]
,[部門名称]
,[表示ﾌﾗｸﾞ]
,[控ﾌﾗｸﾞ]
,[ﾍﾟｰｼﾞ数]
,[選択ﾌﾗｸﾞ]
,[会社名表示ﾌﾗｸﾞ]
,[消費税計算区分]
,[伝票番号]
,[仕入先CD]
,[仕入先名]
,[営業所CD]
,[営業所名]
,[売上日]
,[納品日]
,[行番号]
,[店舗仕入単価設定区分]
,[単価ラベル]
,[インボイス利用不可文言]
,[ラベル用_税率1]
,[合計金額_税率1]
,[消費税_税率1]
,[ラベル用_税率2]
,[合計金額_税率2]
,[消費税_税率2]
,[表示順用配送ﾙｰﾄCD]
,[表示順用優先順位]
)
SELECT
 [SESSIONID]
,[作成日時]
,[サーバー名]
,[企業CD]
,[企業名]
,[店舗CD]
,[店舗名]
,[部門CD]
,[部門名称]
,:displayFlag AS [表示ﾌﾗｸﾞ]
,0 AS [控ﾌﾗｸﾞ]
,0 AS [ﾍﾟｰｼﾞ数]
,1 AS [選択ﾌﾗｸﾞ]
,[会社名表示ﾌﾗｸﾞ]
,[消費税計算区分]
,99999999 AS [伝票番号]
,[仕入先CD]
,[仕入先名]
,[営業所CD]
,[営業所名]
,[売上日]
,[納品日]
,0 AS 行番号
,[店舗仕入単価設定区分]
,[単価ラベル]
,[インボイス利用不可文言]
,:labelTaxRate1 AS [ラベル用_税率1]
,:taxRate1 AS [消費税_税率1]
,:sumTaxRate1 AS [合計金額_税率1]
,:labelTaxRate2 AS [ラベル用_税率2]
,:taxRate2 AS [消費税_税率2]
,:sumTaxRate2 AS [合計金額_税率2]
,[表示順用配送ﾙｰﾄCD]
,[表示順用優先順位]
FROM [SVJ_納品明細書k] WITH(NOLOCK)
WHERE [SESSIONID] = :aspitId
  AND [作成日時] = :createDateTime
  AND [選択ﾌﾗｸﾞ] = 1
  AND [表示ﾌﾗｸﾞ] = 1
  AND [行番号] = 1
  AND [企業CD] = :kigyoCode
  AND [店舗CD] = :tenpoCode
  AND [部門CD] = :bumonCode
  AND [仕入先CD] = :shiiresakiCode
  AND [営業所CD] = :eigyoshoCode
  AND [売上日] = :uriageDate
  AND [納品日] = :nouhinDate
GROUP BY
 [SESSIONID]
,[作成日時]
,[サーバー名]
,[企業CD]
,[企業名]
,[店舗CD]
,[店舗名]
,[部門CD]
,[部門名称]
,[会社名表示ﾌﾗｸﾞ]
,[消費税計算区分]
,[仕入先CD]
,[仕入先名]
,[営業所CD]
,[営業所名]
,[売上日]
,[納品日]
,[店舗仕入単価設定区分]
,[単価ラベル]
,[インボイス利用不可文言]
,[表示順用配送ﾙｰﾄCD]
,[表示順用優先順位]
SQL;

                    if ($requestData['previewType'] != "2") {
                        //選択データ出力押下以外の場合
                        $sql = str_replace('AND [選択ﾌﾗｸﾞ] = 1', '', $sql);
                    }
                    //プリペアドステートメント
                    $stmt = $this->prepare($sql);
                    $stmt->bindIntValue('displayFlag', $data['displayFlag']);
                    $stmt->bindStrValue('labelTaxRate1', $data['labelTaxRate1']);
                    $stmt->bindIntValue('taxRate1', $data['taxRate1']);
                    $stmt->bindIntValue('sumTaxRate1', $data['sumTaxRate1']);
                    $stmt->bindStrValue('labelTaxRate2', $data['labelTaxRate2']);
                    $stmt->bindIntValue('taxRate2', $data['taxRate2']);
                    $stmt->bindIntValue('sumTaxRate2', $data['sumTaxRate2']);

                    $stmt->bindStrValue('createDateTime', $createDateTime);
                    $stmt->bindStrValue('aspitId', $this->getAspitID());
                    $stmt->bindIntValue('kigyoCode', $row['企業CD']);
                    $stmt->bindStrValue('tenpoCode', $row['店舗CD']);
                    $stmt->bindStrValue('bumonCode', $row['部門CD']);
                    $stmt->bindStrValue('shiiresakiCode', $row['仕入先CD']);
                    $stmt->bindStrValue('eigyoshoCode', $row['営業所CD']);
                    $stmt->bindStrValue('seisanShiireDate', $row['精算仕入日']);
                    $stmt->bindStrValue('hacchuDate', $row['発注日']);
                    $stmt->bindStrValue('shiireDate', $row['仕入日']);
                    //SQL実行
                    $stmt->executeSql();
                }
            }
        }
    }

    /**
     * 各種合計データの登録処理。(総計データを登録)
     *
     * @param string $createDateTime 抽ワークテーブルの[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertTotalData(string $createDateTime, array $requestData)
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [SVJ_納品明細書k]
([SESSIONID]
,[作成日時]
,[サーバー名]
,[企業CD]
,[企業名]
,[店舗CD]
,[店舗名]
,[部門CD]
,[部門名称]
,[表示ﾌﾗｸﾞ]
,[控ﾌﾗｸﾞ]
,[ﾍﾟｰｼﾞ数]
,[選択ﾌﾗｸﾞ]
,[会社名表示ﾌﾗｸﾞ]
,[消費税計算区分]
,[伝票番号]
,[仕入先CD]
,[仕入先名]
,[営業所CD]
,[営業所名]
,[売上日]
,[納品日]
,[行番号]
,[合計金額]
,[消費税]
,[税込金額]
,[店舗仕入単価設定区分]
,[単価ラベル]
,[インボイス利用不可文言]
,[合計欄_税抜合計]
,[合計欄_消費税]
,[合計欄_税込合計]
,[合計欄_旧税率_税抜合計]
,[合計欄_旧税率_消費税]
,[合計欄_旧税率_税込合計]
,[合計欄_旧税率_内税込合計]
,[合計欄_軽減税率_税率値]
,[合計欄_軽減税率_税抜合計]
,[合計欄_軽減税率_消費税]
,[合計欄_軽減税率_税込合計]
,[合計欄_軽減税率_内税込合計]
,[合計欄_標準税率_税率値]
,[合計欄_標準税率_税抜合計]
,[合計欄_標準税率_消費税]
,[合計欄_標準税率_税込合計]
,[合計欄_標準税率_内税込合計]
,[合計欄_非課税合計]
,[表示順用配送ﾙｰﾄCD]
,[表示順用優先順位]
)
SELECT
 [SESSIONID]
,[作成日時]
,[サーバー名]
,[企業CD]
,[企業名]
,[店舗CD]
,[店舗名]
,[部門CD]
,[部門名称]
,8 AS 表示ﾌﾗｸﾞ
,0 AS 控ﾌﾗｸﾞ
,0 AS ﾍﾟｰｼﾞ数
,1 AS 選択ﾌﾗｸﾞ
,[会社名表示ﾌﾗｸﾞ]
,[消費税計算区分]
,99999999 AS 伝票番号
,[仕入先CD]
,[仕入先名]
,[営業所CD]
,[営業所名]
,[売上日]
,[納品日]
,0 AS 行番号
,SUM([合計金額]) AS 合計金額
,SUM([消費税]) AS 消費税
,SUM([税込金額]) AS 税込金額
,[店舗仕入単価設定区分]
,[単価ラベル]
,[インボイス利用不可文言]
,SUM([合計欄_税抜合計]) AS 合計欄_税抜合計
,SUM([合計欄_消費税]) AS 合計欄_消費税
,SUM([合計欄_税込合計]) AS 合計欄_税込合計
,SUM([合計欄_旧税率_税抜合計]) AS 合計欄_旧税率_税抜合計
,SUM([合計欄_旧税率_消費税]) AS 合計欄_旧税率_消費税
,SUM([合計欄_旧税率_税込合計]) AS 合計欄_旧税率_税込合計
,SUM([合計欄_旧税率_内税込合計]) AS 合計欄_旧税率_内税込合計
,MAX([合計欄_軽減税率_税率値]) AS 合計欄_軽減税率_税率値
,SUM([合計欄_軽減税率_税抜合計]) AS 合計欄_軽減税率_税抜合計
,SUM([合計欄_軽減税率_消費税]) AS 合計欄_軽減税率_消費税
,SUM([合計欄_軽減税率_税込合計]) AS 合計欄_軽減税率_税込合計
,SUM([合計欄_軽減税率_内税込合計]) AS 合計欄_軽減税率_内税込合計
,MAX([合計欄_標準税率_税率値]) AS 合計欄_標準税率_税率値
,SUM([合計欄_標準税率_税抜合計]) AS 合計欄_標準税率_税抜合計
,SUM([合計欄_標準税率_消費税]) AS 合計欄_標準税率_消費税
,SUM([合計欄_標準税率_税込合計]) AS 合計欄_標準税率_税込合計
,SUM([合計欄_標準税率_内税込合計]) AS 合計欄_標準税率_内税込合計
,SUM([合計欄_非課税合計]) AS 合計欄_非課税合計
,[表示順用配送ﾙｰﾄCD]
,[表示順用優先順位]
FROM [SVJ_納品明細書k] WITH(NOLOCK)
WHERE [SESSIONID] = :aspitId
  AND [作成日時] = :createDateTime
  AND [選択ﾌﾗｸﾞ] = 1
  AND [表示ﾌﾗｸﾞ] = 0
GROUP BY
 [SESSIONID]
,[作成日時]
,[サーバー名]
,[企業CD]
,[企業名]
,[店舗CD]
,[店舗名]
,[部門CD]
,[部門名称]
,[会社名表示ﾌﾗｸﾞ]
,[消費税計算区分]
,[仕入先CD]
,[仕入先名]
,[営業所CD]
,[営業所名]
,[売上日]
,[納品日]
,[店舗仕入単価設定区分]
,[単価ラベル]
,[インボイス利用不可文言]
,[表示順用配送ﾙｰﾄCD]
,[表示順用優先順位]
SQL;

        if ($requestData['previewType'] != "2") {
            //選択データ出力押下以外の場合
            $sql = str_replace('AND [選択ﾌﾗｸﾞ] = 1', '', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * 各種合計データの登録処理。(改ページキーを取得し、ページ数をセット)
     *
     * @param string $createDateTime ワークテーブルの[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updatePageNum(string $createDateTime, array $requestData)
    {
        //改ページキーを取得
        //SQL構築
        $sql = <<<SQL
SELECT
 RIGHT('00000000' + CONVERT(VARCHAR,[企業CD]), 8)
     + RIGHT('0000' + CONVERT(VARCHAR,[店舗CD]), 4)
     + RIGHT('0000' + CONVERT(VARCHAR,[部門CD]), 4)
     + REPLACE([売上日],'/','')
     + REPLACE([納品日],'/','') AS [改ページキー]
,[企業CD]
,[店舗CD]
,[部門CD]
,[売上日]
,[納品日]
,[伝票番号]
FROM [SVJ_納品明細書k] WITH (NOLOCK)
WHERE [作成日時] = :createDateTime
  AND [SESSIONID] = :aspitId
  AND [選択ﾌﾗｸﾞ] = 1
  AND [表示ﾌﾗｸﾞ] IN (0)
ORDER BY
 [企業CD]
,[店舗CD]
,[部門CD]
,[売上日]
,[納品日]
,[伝票番号]
,[行番号]
,[表示ﾌﾗｸﾞ]
SQL;

        if ($requestData['previewType'] != "2") {
            //選択データ出力押下以外の場合
            $sql = str_replace('AND [選択ﾌﾗｸﾞ] = 1', '', $sql);
        }
        if ($requestData['outputCondition_subject']) {
            //科目計選択時
            $sql = str_replace('AND [表示ﾌﾗｸﾞ] IN (0)', 'AND [表示ﾌﾗｸﾞ] IN (0,4)', $sql);
        } else {
            $sql = str_replace('AND [表示ﾌﾗｸﾞ] IN (0)', 'AND [表示ﾌﾗｸﾞ] IN (0,8)', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //複数項目取得
        $meisaiData = $stmt->selectArrayData();

        //伝票ごとのループ
        $key = $meisaiData[0]['改ページキー'];
        $denpyoNo = $meisaiData[0]['伝票番号'];
        $page = 1;
        $denpyoCnt = 1;
        foreach ($meisaiData as $row) {
            if ($denpyoNo != '99999999' || $row['伝票番号'] != '99999999') {
                if ($denpyoNo != $row['伝票番号']) {
                    $denpyoCnt++;
                }
                //前回のデータとキー項目が同じかどうか
                if ($key != $row['改ページキー']) {
                    //ページ数をカウントアップ
                    $page += 2;
                    $denpyoCnt++;
                }
                //ページ数をUpdate
                //SQL構築
                $sql = <<<SQL
UPDATE [SVJ_納品明細書k]
SET ﾍﾟｰｼﾞ数 = :page
FROM [SVJ_納品明細書k] WITH(NOLOCK)
WHERE [作成日時] = :createDateTime
  AND [SESSIONID] = :aspitId
  AND [企業CD] = :kigyoCode
  AND [店舗CD] = :tenpoCode
  AND [部門CD] = :bumonCode
  AND [売上日] = :uriageDate
  AND [納品日] = :nouhinDate
  AND [伝票番号] = :denpyoNo
  AND [選択ﾌﾗｸﾞ] = 1
SQL;

                if ($requestData['previewType'] != "2") {
                    //選択データ出力押下以外の場合
                    $sql = str_replace('AND [選択ﾌﾗｸﾞ] = 1', '', $sql);
                }

                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindIntValue('page', $page);
                $stmt->bindStrValue('createDateTime', $createDateTime);
                $stmt->bindStrValue('aspitId', $this->getAspitID());
                $stmt->bindIntValue('kigyoCode', $row['企業CD']);
                $stmt->bindIntValue('tenpoCode', $row['店舗CD']);
                $stmt->bindIntValue('bumonCode', $row['部門CD']);
                $stmt->bindStrValue('uriageDate', $row['売上日']);
                $stmt->bindStrValue('nouhinDate', $row['納品日']);
                $stmt->bindIntValue('denpyoNo', $row['伝票番号']);
                //SQL実行
                $stmt->executeSql();

                //明細が4つになったらページをカウントアップ
                if ($denpyoCnt % 4 == 0) {
                    $page = $page + 2;
                    $denpyoCnt = 0;
                }
            } else {
                if ($denpyoCnt == 0) {
                    $denpyoCnt = 1;
                }
            }
            $key = $row['改ページキー'];
            $denpyoNo = $row['伝票番号'];
        }

    }

    /**
     * 各種合計データの登録処理。(FC企業関連データの追加行(空行、備考行など)への更新)
     *
     * @param string $createDateTime ワークテーブルの[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateFCKigyoData(string $createDateTime, array $requestData)
    {
        //FCｵｰﾅｰ企業名称を表示する設定のもののみ更新
        //SQL構築
        $sql = <<<SQL
UPDATE [SVJ_納品明細書k]
 SET
  [FCｵｰﾅｰ企業優先ﾌﾗｸﾞ] = 1
 ,[FCｵｰﾅｰ企業CD] = [M_店舗].[FCｵｰﾅｰ企業CD]
 ,[FCｵｰﾅｰ企業名] = [M_企業].[企業名称]
 FROM [SVJ_納品明細書k] AS TMP_納品明細書 WITH (NOLOCK)
 LEFT JOIN [M_店舗] WITH (NOLOCK)
    ON [TMP_納品明細書].[企業CD] = [M_店舗].[企業CD]
   AND [TMP_納品明細書].[店舗CD] = [M_店舗].[店舗CD]
 LEFT JOIN [M_企業] WITH (NOLOCK)
    ON [M_店舗].[FCｵｰﾅｰ企業CD] = [M_企業].[企業CD]
 LEFT JOIN [M_取引設定] WITH (NOLOCK)
    ON [TMP_納品明細書].[企業CD] = [M_取引設定].[企業CD]
   AND [TMP_納品明細書].[仕入先CD] = [M_取引設定].[仕入先CD]
 WHERE [TMP_納品明細書].[SESSIONID] = :aspitId
   AND [TMP_納品明細書].[作成日時] = :createDateTime
   AND [TMP_納品明細書].[選択ﾌﾗｸﾞ] = 1
   AND [M_取引設定].[FCｵｰﾅｰ企業名称表示区分] = 1
SQL;


        if ($requestData['previewType'] != "2") {
            //選択データ出力押下以外の場合
            $sql = str_replace('AND [TMP_納品明細書].[選択ﾌﾗｸﾞ] = 1', '', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();

    }
    //endregion

    /**
     * 抽出条件ワークテーブルの登録処理。
     *
     * @param string $createDateTime 抽出条件ワークテーブルの[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWBatchCriteria(string $createDateTime, array $requestData)
    {
        //[W_バッチ連携抽出条件]の削除
        //SQL構築
        $sql = <<<SQL
DELETE FROM [W_バッチ連携抽出条件]
 WHERE [作成日時] = :createDateTime
 AND [AspitId] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //DELETE実行
        $stmt->executeSql();

        $dao = new WBatchCriteriaDao($this->info);
        //オプション条件
        $optionCriteria = [
            'isShiiresaki' => 1,
        ];
        switch ($requestData['previewType']) {
            case "1":
                //1:伝票詳細履歴レイヤのプレビュー押下
                $optionCriteria += [
                    'outputMethod' => 0,
                    'isSelected'   => 0
                ];
                break;
            case "4":
                //4:1伝票を表示するボタン押下
                $optionCriteria += [
                    'outputMethod' => 0,
                    'isSelected'   => 0
                ];
                break;
            case "2":
                //2:選択データ出力押下
                if ($requestData['outputMethod'] == "0") {
                    $optionCriteria += [
                        'outputMethod' => 0,
                        'isSelected'   => 1
                    ];
                } else {
                    $optionCriteria += [
                        'outputMethod' => 1,
                        'isSelected'   => 1
                    ];
                }
                break;
            case "3":
                //3:プレビューコマンド押下
                if ($requestData['outputMethod'] == "0") {
                    $optionCriteria += [
                        'outputMethod' => 0,
                        'isSelected'   => 0
                    ];
                } else {
                    $optionCriteria += [
                        'outputMethod' => 1,
                        'isSelected'   => 0
                    ];
                }
                break;
        }
        //[W_バッチ連携抽出条件]への登録
        $dao->insertCriteria($createDateTime, '', '', $optionCriteria);
    }

    /**
     * [L_電子帳簿納品明細書ログ]・[L_電子帳簿納品明細書ログ_検索条件] への登録処理。
     *
     *
     * @param string $createDateTime [ワークテーブル].[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @return string [L_電子帳簿納品明細書ログ].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertPreviewLogTables(string $createDateTime, array $requestData): string
    {
        $criteriaList = [];

        if ($requestData['previewType'] == "1") {
            //1:伝票詳細履歴レイヤのプレビュー押下
            //・伝票番号
            $criteriaList[] = ['name' => '伝票番号', 'value' => $requestData['denpyoNoFrom']];
            //・改訂番号
            $criteriaList[] = ['name' => '改訂番号', 'value' => $requestData['revisionNo']];
        } else {

            //・出力形式
            $criteria = $requestData['outputMethod'] == "0" ? '単票(6行明細)' : '一覧(6行明細×4伝票)';
            $criteriaList[] = ['name' => '出力形式', 'value' => $criteria];

            //・売上日
            $targetDateText = '';
            switch ($requestData['searchConditions']) {
                case "1"://年度指定
                    $targetDateText = $requestData['targetYear_Y'] . "年度";
                    break;
                case "2"://月度指定
                    $targetDateText = $requestData['targetGetsudo_Y'] . "年" . $requestData['targetGetsudo_M'] . "月度";
                    break;
                case "3"://日付範囲指定
                    $targetDateFromText = date_create($requestData['targetDateFrom'])->format('Y年m月d日');
                    $targetDateToText = date_create($requestData['targetDateTo'])->format('Y年m月d日');
                    $targetDateText = $targetDateFromText . "～" . $targetDateToText;
                    break;
            }
            $criteriaList[] = ['name' => '精算仕入日', 'value' => $targetDateText];

            if ($this->selectExistAllEigyoshoControl() || $this->selectExistHacchuGroup()) {
                //セレクトボックスが存在する場合のみ
                //・営業所名
                if ($requestData['eigyosho'] == "0") {
                    $criteria = '全ての営業所';
                } elseif ($requestData['eigyosho'] == "9999") {
                    $criteria = '営業所未設定';
                } else {
                    $criteria = $requestData['eigyoshoName'];
                }
                $criteriaList[] = ['name' => '営業所名', 'value' => $criteria];
            }

            //・企業名
            $criteria = $requestData['kigyo'] == "0" ? '全ての企業' : $requestData['kigyoName'];
            $criteriaList[] = ['name' => '企業名', 'value' => $criteria];

            //・店舗名
            $dataCount = count($requestData['tenpo']);

            if ($dataCount === 1) {
                $criteria = $requestData['tenpoName'];
            } else {
                $criteria = $requestData['tenpoName'] . ' 他' . ($dataCount - 1) . '店舗';
            }
            $criteriaList[] = ['name' => '店舗名', 'value' => $criteria];

            if ($requestData['outputMethod'] == "0") {
                //・科目名
                $criteria = $requestData['kamoku'] == "0" ? '全ての科目' : $requestData['kamokuName'];
                $criteriaList[] = ['name' => '科目名', 'value' => $criteria];
            } else {
                //・表示条件
                if ($requestData['outputCondition_subject'] && $requestData['outputCondition_total']) {
                    $criteria = '科目計出力・総計出力';
                } elseif ($requestData['outputCondition_subject']) {
                    $criteria = '科目計出力';
                } elseif ($requestData['outputCondition_total']) {
                    $criteria = '総計出力';
                } else {
                    $criteria = '選択無し';
                }
                $criteriaList[] = ['name' => '表示条件', 'value' => $criteria];
            }

            //・出荷金額
            if ($this->notEmpty($requestData['kingakuFrom']) && $this->notEmpty($requestData['kingakuTo'])) {
                $criteria = $requestData['kingakuFrom'] . '～' . $requestData['kingakuTo'];

            } elseif ($this->notEmpty($requestData['kingakuFrom'])) {
                $criteria = $requestData['kingakuFrom'] . '～';
            } elseif ($this->notEmpty($requestData['kingakuTo'])) {
                $criteria = ' ～' . $requestData['kingakuTo'];
            } else {
                $criteria = '指定無し';
            }
            $criteriaList[] = ['name' => '出荷金額', 'value' => $criteria];
        }

        $shoriId = $this->insertPreviewLog($createDateTime);
        $this->insertPreviewCriteria($shoriId, $criteriaList);
        return $shoriId;
    }

    /**
     * [L_電子帳簿納品明細書ログ] への登録処理。
     *
     *
     * @param string $createDateTime 作成日時
     * @return string                [L_電子帳簿納品明細書ログ].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertPreviewLog(string $createDateTime): string
    {
        $aspitSession = $this->getAspitSession();

        //SQL構築
        $sql = <<<SQL
INSERT INTO [L_電子帳簿納品明細書ログ]
([作成日時]
,[AspitID]
,[実行ユーザID]
,[ComType]
,[WkComType]
,[WkComCD]
,[WkBrcCD]
,[処理ステータス]
,[処理ステータス名]
) VALUES
(:createDateTime
,:aspitID
,:logonUserId
,:comType
,:workComType
,:workComCode
,:workBrcCode
,0
,'処理開始'
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $aspitSession->aspitId());
        $stmt->bindStrValue('logonUserId', $aspitSession->logonUserId());
        $stmt->bindIntValue('comType', $aspitSession->logonUserType());
        $stmt->bindIntValue('workComType', $aspitSession->workUserType());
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
     * [L_電子帳簿納品明細書ログ_検索条件] への登録処理。
     *
     *
     * @param string $shoriId        [L_電子帳簿検索実行ログ].[処理ID]
     * @param array  $criteriaList   [
     *                               'name'  => 検索条件名,
     *                               'value' => 検索条件値,
     *                               ]
     *                               を登録件数分格納した二次元配列
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertPreviewCriteria(string $shoriId, array $criteriaList)
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [L_電子帳簿納品明細書ログ_検索条件]
([処理ID]
,[表示順]
,[検索条件名]
,[検索条件値]
)
VALUES
(:shoriId, :orderNumber, :criteriaName, :criteriaValue)
SQL;
        //SQLのVALUE部は置き換えを行う（検索条件名・検索条件値は文字列が長い場合は切り捨てる）
        $suffixList = [];
        $sqlValueList = [];
        foreach ($criteriaList as $index => $criteria) {
            $suffix = str_pad((string)$index, 2, '0', STR_PAD_LEFT);
            $suffixList[$index] = $suffix;
            $sqlValueList[] = "(:shoriId_$suffix, :orderNumber_$suffix, CONVERT(varchar(20), :criteriaName_$suffix), CONVERT(varchar(100), :criteriaValue_$suffix))";
        }
        $sql = str_replace('(:shoriId, :orderNumber, :criteriaName, :criteriaValue)', implode(',', $sqlValueList), $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $orderNumber = 1;
        foreach ($criteriaList as $index => $criteria) {
            $suffix = $suffixList[$index];
            $stmt->bindIntValue('shoriId_' . $suffix, $shoriId);
            $stmt->bindIntValue('orderNumber_' . $suffix, $orderNumber);
            $stmt->bindStrValue('criteriaName_' . $suffix, $criteria['name']);
            $stmt->bindStrValue('criteriaValue_' . $suffix, $criteria['value']);
            $orderNumber++;
        }
        //INSERT実行
        $rowCount = $stmt->executeSql();
        if ($rowCount <= 0) {
            throw new AspitDatabaseUnexpectedException();
        }
    }

    /**
     * [L_電子帳簿納品明細書ログ]と[L_電子帳簿納品明細書ログ_検索条件] の削除処理。
     *
     *
     * プレビュー用のバッチ起動処理で通信エラー発生した際に、処理中のレコードを除去するために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $shoriId [L_電子帳簿納品明細書ログ].[処理ID]
     * @return int 削除行数
     */
    public function deletePreviewLogTables(string $shoriId): int
    {
        $rowCount = 0;
        try {
            //SQL構築
            $sql = 'DELETE FROM dbo.[L_電子帳簿納品明細書ログ] WHERE dbo.[L_電子帳簿納品明細書ログ].[処理ID] = :shoriId';
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('shoriId', $shoriId);
            //DELETE実行
            $rowCount += $stmt->executeSql();
        } catch (AspitDatabaseException $ignore) {
        }
        try {
            //SQL構築
            $sql = 'DELETE FROM dbo.[L_電子帳簿納品明細書ログ_検索条件] WHERE dbo.[L_電子帳簿納品明細書ログ_検索条件].[処理ID] = :shoriId';
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('shoriId', $shoriId);
            //DELETE実行
            $rowCount += $stmt->executeSql();
        } catch (AspitDatabaseException $ignore) {
        }
        return $rowCount;
    }

    //endregion

    //region waitPreviewメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_電子帳簿納品明細書ログ].[処理ｽﾃｰﾀｽ] の取得処理。
     *
     *
     * @param string $shoriId 処理ID
     * @return string [L_電子帳簿納品明細書ログ].[処理ｽﾃｰﾀｽ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPreviewStatus(string $shoriId): string
    {
        //SQL構築(件数取得)
        $sql = <<<SQL
SELECT
 [処理ステータス]
 FROM [L_電子帳簿納品明細書ログ] WITH(NOLOCK)
 WHERE [処理ID] = :shoriId
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('shoriId', $shoriId);
        //単一項目取得用
        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return LStatusCode::NG;
        }
    }

    /**
     * [L_電子帳簿納品明細書ログ].[処理ｽﾃｰﾀｽ]が100未満だった場合に、999(異常終了)に更新する処理。
     *
     *
     * プレビュー用のバッチ起動処理で起動エラーが発生した際に、処理中のレコードを異常終了にするために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $shoriId [L_電子帳簿納品明細書ログ].[処理ID]
     * @return int 更新行数
     */
    public function updatePreviewLogStatus_ProcessingToFailed(string $shoriId): int
    {
        try {
            //SQL構築
            $sql = <<<SQL
UPDATE [L_電子帳簿納品明細書ログ] SET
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

    //region loadHistoryLayerメソッドでの利用を想定したサンプルメソッド
    //TSR350Dao.phpを参照
    //endregion

    //region updateCheckAllでの利用を想定したメソッド群

    /**
     * 選択フラグの全選択・全選択解除処理。
     *
     * @param string $createDateTime 作成日時
     * @param bool   $checked        true:出力フラグを1にする,false:出力フラグを0にする
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWorkCheck(string $createDateTime, bool $checked)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [W_納品明細書_仕入先] SET
  [出力] = :outputFlag
WHERE [作成日時] = :createDateTime
  AND [AspitID] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('outputFlag', $checked ? '1' : '0');
        //更新処理
        $stmt->executeSql();
    }

    //endregion

    //トレイトの追加
    use GetsudoTrait;
    use NendoTrait;
}
