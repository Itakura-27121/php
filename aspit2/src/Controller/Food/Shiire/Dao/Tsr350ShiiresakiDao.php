<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Shiire\Dao;

//インポート
use App\Common\Dao\Food\MKigyoDao;
use App\Common\Dao\Food\WBatchCriteriaDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use App\Common\Utility\Food\GetsudoTrait;
use App\Common\Utility\Food\NendoTrait;
use App\Controller\Food\Api\Dao\SelectboxKamokuDao;
use App\Controller\Food\Api\Dao\SelectboxKigyoDao;


/**
 * 「訂正伝票・削除履歴画面」画面のDAOクラス。
 *
 * TODO: DAOのテンプレートについては、全てSQL記述のサンプルなので、製造完了前に使用しないメソッドを「全て」削除すること
 * TODO: サンプルメソッドをそのままないしは改変して利用する場合、「region」によるグループ分けは再構成すること
 * TODO: 「プロトタイプ」「proto」と言ったサンプルの残骸が残らないようにしてください
 *
 * TODO: ソースコードのルールについて
 * TODO: ・以下のURLを確認しておくこと
 * TODO:   https://cosmicb-2s.backlog.com/alias/wiki/239299 - コーディング規約/PHP
 * TODO:   https://cosmicb-2s.backlog.com/alias/wiki/239310 - コーディング規約/SQL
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
     * 企業リストの存在チェック処理。
     *
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistKigyoList(array $criteria): bool
    {
        $dao = new SelectboxKigyoDao($this->info);
        return $dao->selectExistList($criteria);
    }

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
     * 設定リストの取得処理。
     *
     * @param array $criteria 検索条件
     * @return array 設定リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectIndexSettingList(array $criteria): array
    {
        //初期化
        $settingList = [];

        //営業所無しユーザ全営業所操作可否の確認
        $settingList['isAllEigyoshoControlAble'] = $this->selectExistAllEigyoshoControl();

        //発注グループ利用有無の取得
        $settingList['existHacchuGroup'] = $this->selectExistHacchuGroup();

        return $settingList;

    }

    /**
     * 営業所無しユーザ全営業所操作フラグチェック処理。
     *
     * @return bool
     * @throws AspitDatabaseException
     */
    private function selectExistAllEigyoshoControl(): bool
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
     * @throws AspitDatabaseException
     */
    private function selectExistHacchuGroup(): bool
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
,[HF].[企業CD]
,[HF].[企業伝票番号] AS [伝票番号]
,[HF].[企業伝票番号]
,[HF].[売上日]
,[HF].[MST_企業名] AS [企業名]
,[HF].[MST_FCｵｰﾅｰ企業CD] AS [FCｵｰﾅｰ企業名]
,[HF].[MST_店舗名] AS [店舗名]
,[HF].[MST_部門名] AS [部門名]
,[HF].[伝票合計金額]
,[HF].[改訂番号]
,ROW_NUMBER() OVER (ORDER BY [HF].[企業伝票番号]) AS [行番号]
,[HF].[仕入先CD]
 FROM [J_電子帳簿データHF_納品明細書_仕入先] AS HF WITH(NOLOCK)
 WHERE [HF].[仕入先CD] = :shiiresakiCode
   AND [HF].[売上日] BETWEEN :targetDateFrom AND :targetDateTo
   AND [HF].[店舗CD] IN (:tenpoCode)
SQL;

        $aspitSession = $this->getAspitSession();

        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());
        $parameterInfoList->addStrValue('shiiresakiCode', $aspitSession->workComCode());

        //---------------------------------------------------------
        // ここまでがINSERT～SELECT～FROM～JOIN～WHERE句固定条件の部分
        // 残りの条件は後述
        //---------------------------------------------------------

        //--------------------
        // 売上日
        //--------------------
        if ($criteria['kigyo'] != "0") {
            $kigyoDao = new MKigyoDao($this->info);
            $itemKigyo = $kigyoDao->selectByKigyoCode($criteria['kigyo']);
        }
        switch ($criteria['searchConditions']) {
            case "1"://年度指定
                if ($criteria['kigyo'] != "0") {
                    //選択年度を年月日に変換し、対象期間を出す
                    $targetDateFromTo = $this->getNendoDateByNendo($criteria['targetYear_Y'], $itemKigyo['決算月'], $itemKigyo['決算日'], $itemKigyo['年度ﾌﾗｸﾞ'], $itemKigyo['月度ﾌﾗｸﾞ']);
                    $parameterInfoList->addStrValue('targetDateFrom', $targetDateFromTo['from']);
                    $parameterInfoList->addStrValue('targetDateTo', $targetDateFromTo['to']);
                } else {
                    $parameterInfoList->addStrValue('targetDateFrom', $criteria['targetYear_Y'] . '/00/00');
                    $parameterInfoList->addStrValue('targetDateTo', $criteria['targetYear_Y'] . '/99/99');
                }
                break;
            case "2"://月度指定
                if ($criteria['kigyo'] != "0") {
                    //選択月度から月度開始日・月度終了日を取得(開始・終了)し、対象期間を求める
                    $getsudoDate = $this->getGetsudoDate($criteria['targetGetsudo'], $itemKigyo['決算日'], $itemKigyo['月度ﾌﾗｸﾞ']);
                    $parameterInfoList->addStrValue('targetDateFrom', $getsudoDate['from']);
                    $parameterInfoList->addStrValue('targetDateTo', $getsudoDate['to']);
                } else {
                    $parameterInfoList->addStrValue('targetDateFrom', $criteria['targetGetsudo'] . '/00');
                    $parameterInfoList->addStrValue('targetDateTo', $criteria['targetGetsudo'] . '/99');
                }
                break;
            case "3"://日付範囲指定
                //選択日
                $parameterInfoList->addStrValue('targetDateFrom', $criteria['targetDateFrom']);
                $parameterInfoList->addStrValue('targetDateTo', $criteria['targetDateTo']);
                break;
        }

        //--------------------
        // 営業所
        //--------------------
        if ($criteria['eigyosho'] != "9999") {
            $sql .= ' AND [HF].[営業所CD] = :eigyoshoCode ';
            $parameterInfoList->addIntValue('eigyoshoCode', $criteria['eigyosho']);
        }

        //--------------------
        // 企業
        //--------------------
        if ($criteria['kigyo'] != "0") {
            $sql .= ' AND [HF].[企業CD] = :kigyoCode ';
            $kigyoCode = (int)floor($criteria['tenpo'] / 10000);//企業CD+店舗CD
            $parameterInfoList->addIntValue('kigyoCode', $kigyoCode);
        }

        //--------------------
        // 店舗
        //--------------------
        if (!is_array($criteria['tenpo']) || in_array('0', $criteria['tenpo'], true)) {
            //「全ての店舗」指定時
            $search = " AND [HF].[店舗CD] IN (:tenpoCode)";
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
            $sql .= ' AND [HF].[科目CD] = :kamokuCode ';
            $parameterInfoList->addStrValue('kamokuCode', $criteria['kamoku']);
        }

        //--------------------
        // 出荷金額
        //--------------------
        if ($this->notEmpty($criteria['kingakuFrom'])) {
            $sql .= ' AND [HF].[伝票合計金額] >= :kingakuFrom';
            $parameterInfoList->addIntValue('kingakuFrom', $criteria['kingakuFrom']);
        }
        if ($this->notEmpty($criteria['kingakuTo'])) {
            $sql .= ' AND [HF].[伝票合計金額] <= :kingakuTo';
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
SQL;
        //ページネーション
        $maxKey = (int)$requestData['key'];
        for ($key = 0; $key <= $maxKey; $key++) {
            //行番号の情報があるレコードを１行ずつ更新する
            $requestData += [
                'isOutput_' . $key => 0,
            ];

            if ($this->notEmpty($requestData['isOutput_' . $key])) {
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindStrValue('createDateTime', $createDateTime);
                $stmt->bindStrValue('aspitId', $this->getAspitID());
                $stmt->bindBoolValue('isOutput', ($requestData['isOutput_' . $key] === '1'));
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
,[伝票番号]
,[区分]
,[売上日]
,[企業名]
,[FCｵｰﾅｰ企業名]
,[店舗名]
,[部門名]
,[出荷金額]
,[改訂番号]
 FROM [W_納品明細書_仕入先] WITH(NOLOCK)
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
     * 伝票履歴取得処理。
     *
     *
     * @param bool  $isNew       True:最新伝票 , False:履歴伝票
     * @param array $requestData 画面からのリクエストデータ
     * @return array
     * @throws AspitNoRecordException レコードなし時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public
    function selectSettingList(bool $isNew, array $requestData): array
    {
        $resultData = [];
        if ($isNew) {
            //最新伝票を取得(J_電子帳簿データ_納品明細書_仕入先から)
            $resultData = $this->selectSettingListNew($requestData);
            $resultMeisaiData = $this->selectSettingMeisaiListNew($requestData);
            $resultData += ['data' => $resultMeisaiData];
        } else {
            //履歴伝票を取得(S_履歴_電子帳簿データ_納品明細書_企業から)
            $resultHeaderData = $this->selectSettingListOld($requestData);
            foreach ($resultHeaderData as $row) {
                $resultMeisaiData = $this->selectSettingMeisaiListOld($row);
                $row += ['data' => $resultMeisaiData];
                $resultData[] = $row;
            }
        }
        return $resultData;
    }

    /**
     * 伝票履歴取得処理。
     *
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array
     * @throws AspitNoRecordException レコードなし時。
     * @throws AspitDatabaseException DBエラー発生時
     */
    public
    function selectSettingListNew(array $requestData): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [HF].[改訂番号]
,[HF].[ﾕｰｻﾞID] AS [更新ユーザ]
,[HF].[更新日付]
,[HF].[企業伝票番号] AS [伝票番号]
,[HF].[MST_店舗名] AS [店舗名]
,[HF].[MST_部門名] AS [部門名]
,[HF].[精算仕入日] AS [売上日]
,[HF].[伝票区分] AS [区分]
,CASE :shiiresakiNameKubun
    WHEN 0 THEN [HF].[MST_仕入先名]
    WHEN 1 THEN [HF].[MST_仕入先略称]
 END AS [仕入先名]
,[HF].[MST_営業所名] AS [営業所名]
,[HF].[仕入日] AS [納品日]
,'' AS [摘要文言]
,[V_HF].[店舗伝票金額_税抜] AS [税抜合計]
,[V_HF].[店舗伝票金額_消費税] AS [消費税]
,[V_HF].[店舗伝票金額_税込] AS [税込合計]
,[V_HF].[店舗伝票金額_軽減税率_税抜] AS [8%対象合計]
,[V_HF].[店舗伝票金額_軽減税率_消費税] AS [8%消費税]
,[V_HF].[店舗伝票金額_軽減税率_税込] AS [8%税込合計]
,[V_HF].[店舗伝票金額_標準税率_税抜] AS [10%対象合計]
,[V_HF].[店舗伝票金額_標準税率_消費税] AS [10%消費税]
,[V_HF].[店舗伝票金額_標準税率_税込] AS [10%税込合計]
,[V_HF].[店舗伝票金額_非課税対象] AS [非課税]
 FROM [S_電子帳簿データHF_納品明細書_企業] AS HF WITH(NOLOCK)
 INNER JOIN [VS_電子帳簿データHF_納品明細書_企業] AS V_HF WITH(NOLOCK)
   ON  [HF].[企業CD] = [V_HF].[企業CD]
   AND [HF].[企業伝票番号] = [V_HF].[企業伝票番号]
WHERE [HF].[企業CD] = :kigyoCode
  AND [HF].[企業伝票番号] = :denpyoNo
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiNameKubun', $requestData['shiiresakiNameKubun']);
        $stmt->bindIntValue('kigyoCode', $requestData['kigyoCd']);
        $stmt->bindIntValue('denpyoNo', $requestData['denpyoNo']);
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
    public function selectSettingMeisaiListNew(array $requestData): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [MF].[行番号]
,[MF].[MST_企業食材名称] AS [商品名]
,[MF].[MST_規格] AS [規格]
,[MF].[企業食材CD] AS [商品コード]
,[MF].[MST_入数] AS [入数]
,[MF].[発注数量]
,[MF].[MST_発注単位] AS [発注単位]
,[MF].[出荷数量] AS [納品数量]
,[MF].[MST_単価単位] AS [単位]
,[MF].[店舗仕入単価] AS [税抜単価]
,[MF].[店舗仕入金額] AS [金額]
,CASE
    WHEN [MF].[消費税率区分] = 0
      THEN [HF].[消費税率_軽減]
    ELSE [HF].[消費税率]
 END AS [税率]
,ISNULL([MF].[出荷明細備考],'') AS [明細備考]
 FROM [S_電子帳簿データHF_納品明細書_企業] AS HF WITH(NOLOCK)
 LEFT JOIN [S_電子帳簿データMF_納品明細書_企業] AS MF WITH(NOLOCK)
   ON  [HF].[企業CD] = [MF].[企業CD]
   AND [HF].[企業伝票番号] = [MF].[企業伝票番号]
WHERE [HF].[企業CD] = :kigyoCode
  AND [HF].[企業伝票番号] = :denpyoNo
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $requestData['kigyoCd']);
        $stmt->bindIntValue('denpyoNo', $requestData['denpyoNo']);
        //複数項目取得
        return $stmt->selectArrayData();

    }

    /**
     * 伝票履歴取得処理。
     * 履歴伝票を取得
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSettingListOld(array $requestData): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [LOG_HF].[改訂番号]
,[LOG_HF].[ﾕｰｻﾞID] AS [更新ユーザ]
,[LOG_HF].[更新日付]
,[LOG_HF].[企業CD]
,[LOG_HF].[企業伝票番号] AS [伝票番号]
,[HF].[MST_店舗名] AS [店舗名]
,[HF].[MST_部門名] AS [部門名]
,[LOG_HF].[精算仕入日] AS [売上日]
,[HF].[伝票区分] AS [区分]
,CASE :shiiresakiNameKubun
    WHEN 0 THEN [HF].[MST_仕入先名]
    WHEN 1 THEN [HF].[MST_仕入先略称]
 END AS [仕入先名]
,[HF].[MST_営業所名] AS [営業所名]
,[HF].[仕入日] AS [納品日]
,'' AS [摘要文言]
,CASE WHEN [HF].[伝票区分] = 1 THEN -1 ELSE 1 END * ([LOG_HF].[店舗伝票合計金額] - [ｻﾌﾞHF].[店舗伝票内税消費税金額]) AS [税抜合計]
,CASE WHEN [HF].[伝票区分] = 1 THEN -1 ELSE 1 END * ([LOG_HF].店舗伝票外税消費税金額 + IsNull([ｻﾌﾞHF].店舗伝票内税消費税金額, 0)) AS [消費税]
,CASE WHEN [HF].[伝票区分] = 1 THEN -1 ELSE 1 END * ([LOG_HF].店舗伝票合計金額 + [LOG_HF].店舗伝票外税消費税金額) AS [税込合計]
,[V_HF].[店舗伝票金額_軽減税率_税抜] AS [8%対象合計]
,[V_HF].[店舗伝票金額_軽減税率_消費税] AS [8%消費税]
,[V_HF].[店舗伝票金額_軽減税率_税込] AS [8%税込合計]
,[V_HF].[店舗伝票金額_標準税率_税抜] AS [10%対象合計]
,[V_HF].[店舗伝票金額_標準税率_消費税] AS [10%消費税]
,[V_HF].[店舗伝票金額_標準税率_税込] AS [10%税込合計]
,[V_HF].[店舗伝票金額_非課税対象] AS [非課税]
 FROM [S_履歴_電子帳簿データHF_納品明細書_企業] AS LOG_HF WITH(NOLOCK)
 INNER JOIN [S_電子帳簿データHF_納品明細書_企業] AS HF WITH(NOLOCK)
   ON  [HF].[企業CD] = [LOG_HF].[企業CD]
   AND [HF].[企業伝票番号] = [LOG_HF].[企業伝票番号]
 INNER JOIN [VS_電子帳簿データHF_納品明細書_企業] AS V_HF WITH(NOLOCK)
   ON  [HF].[企業CD] = [V_HF].[企業CD]
   AND [HF].[企業伝票番号] = [V_HF].[企業伝票番号]
 LEFT JOIN S_仕入伝票ｻﾌﾞHF AS ｻﾌﾞHF WITH(NOLOCK)
   ON [LOG_HF].[企業CD] = [ｻﾌﾞHF].[企業CD]
  AND [LOG_HF].[企業伝票番号] = [ｻﾌﾞHF].[企業伝票番号]
 WHERE [LOG_HF].[企業CD] = :kigyoCode
   AND [LOG_HF].[企業伝票番号] = :denpyoNo
 ORDER BY [LOG_HF].[改訂番号] DESC
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiNameKubun', $requestData['shiiresakiNameKubun']);
        $stmt->bindIntValue('kigyoCode', $requestData['kigyoCd']);
        $stmt->bindIntValue('denpyoNo', $requestData['denpyoNo']);
        //１行の全項目取得用
        return $stmt->selectArrayData();

    }

    /**
     * 伝票履歴取得処理。
     * 履歴伝票を取得
     *
     * @param array $row selectSettingListOld()で取得した履歴伝票
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSettingMeisaiListOld(array $row): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [LOG_MF].[行番号]
,[MF].[MST_企業食材名称] AS [商品名]
,[MF].[MST_規格] AS [規格]
,[MF].[企業食材CD] AS [商品コード]
,[MF].[MST_入数] AS [入数]
,[MF].[発注数量]
,[MF].[MST_発注単位] AS [発注単位]
,[MF].[出荷数量] AS [納品数量]
,[MF].[MST_単価単位] AS [単位]
,[LOG_MF].[店舗仕入単価] AS [税抜単価]
,[LOG_MF].[店舗仕入金額] AS [金額]
,CASE
    WHEN [LOG_MF].[消費税率区分] = 0
      THEN [LOG_HF].[消費税率_軽減]
    ELSE [LOG_HF].[消費税率]
 END AS [税率]
,ISNULL([LOG_MF].[出荷明細備考],'') AS [明細備考]
 FROM [S_履歴_電子帳簿データHF_納品明細書_企業] AS LOG_HF WITH(NOLOCK)
 LEFT JOIN [S_履歴_電子帳簿データMF_納品明細書_企業] AS LOG_MF WITH(NOLOCK)
   ON  [LOG_HF].[企業CD] = [LOG_MF].[企業CD]
   AND [LOG_HF].[企業伝票番号] = [LOG_MF].[企業伝票番号]
 LEFT JOIN [S_電子帳簿データMF_納品明細書_企業] AS MF WITH(NOLOCK)
   ON  [LOG_HF].[企業CD] = [MF].[企業CD]
   AND [LOG_HF].[企業伝票番号] = [MF].[企業伝票番号]
 WHERE [LOG_HF].[企業CD] = :kigyoCode
   AND [LOG_HF].[企業伝票番号] = :denpyoNo
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $row['企業CD']);
        $stmt->bindIntValue('denpyoNo', $row['伝票番号']);
        //複数項目取得
        return $stmt->selectArrayData();

    }

    //endregion

    //region kickExePreviewメソッドでの利用を想定したサンプルメソッド

    //region SVJ_納品明細書k_通常伝票、SVJ_納品明細書k登録処理。（伝票詳細履歴レイヤーのプレビュー押下）
    /**
     * 仕入先発注区分の取得
     *
     * @param array  $criteria                 画面からのリクエストデータ
     * @param string $isAllEigyoshoControlAble 営業所セレクトボックス表示
     * @return string 仕入先発注区分
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectHacchuKubun(array $criteria, string $isAllEigyoshoControlAble): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [発注区分]
FROM
 [M_仕入先] WITH(NOLOCK)
WHERE [仕入先CD] = :shiiresakiCode
SQL;

        $aspitSession = $this->getAspitSession();
        if ($isAllEigyoshoControlAble) {
            //営業所セレクトボックスが存在する
            $eigyoshoCode = $criteria['eigyosho'];
        } else {
            $eigyoshoCode = $aspitSession->adminBrcCode();
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $this->getAspitSession()->workBrcCode());
        if ($eigyoshoCode != '0' || $eigyoshoCode != '9999') {
            $sql = str_replace('[M_仕入先]', '[M_仕入先営業所]', $sql);
            $sql .= ' AND [営業所CD] = :eigyoshoCode ';
            $stmt->bindIntValue('eigyoshoCode', $eigyoshoCode);
        }
        //単一項目取得用
        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return LStatusCode::NG;
        }
    }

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
        //仕入先発注区分の取得
        $hacchuKubun = $this->selectHacchuKubun($criteria, '1');//TODO:$isAllEigyoshoControlAbleを取得してくる

        //登録確認
        if ($criteria['isNew']) {
            //INSERT実行(J_電子帳簿データ_納品明細書_仕入先から取得)
            return $this->insertSingleOneByCriteria($createDateTime, $criteria, $hacchuKubun);
        } else {
            //INSERT実行(S_履歴_電子帳簿データ_納品明細書_企業から取得)
            return $this->insertSingleWorkTableHistory($createDateTime, $criteria, $hacchuKubun);
        }
    }

    /**
     * SVJ_納品明細書k_通常伝票の登録処理。
     *
     *
     * @param string $createDateTime [SVJ_納品明細書k_通常伝票].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @param string $hacchuKubun    発注区分
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertSingleOneByCriteria(string $createDateTime, array $criteria, string $hacchuKubun): int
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
,[HF].[企業CD]
,[HF].[MST_企業名] AS [企業名]
,[HF].[MST_FCｵｰﾅｰ企業優先ﾌﾗｸﾞ] AS [FCｵｰﾅｰ企業優先ﾌﾗｸﾞ]
,[HF].[MST_FCｵｰﾅｰ企業CD] AS [FCｵｰﾅｰ企業CD]
,[HF].[MST_FCｵｰﾅｰ企業名] AS [FCｵｰﾅｰ企業名]
,[HF].[店舗CD]
,[HF].[MST_店舗名] AS [店舗名]
,[HF].[部門CD]
,[HF].[MST_部門名] AS [部門名]
,[HF].[企業伝票番号] AS [伝票番号]
,[HF].[伝票区分]
,[HF].[仕入先CD]
,[HF].[営業所CD]
,[HF].[MST_営業所名] AS [営業所名]
,[HF].[売上日]
,[HF].[発注日]
,[HF].[納品日]
,[MF].[行番号]
,[MF].[企業食材CD]
,[MF].[MST_企業食材名称] AS [企業食材名]
,[MF].[業者食材CD]
,[MF].[MST_業者食材名称] AS [業者食材名]
,[MF].[MST_規格] AS [規格]
,[MF].[MST_入数] AS [入数]
,[MF].[発注数量]
,[MF].[MST_発注単位] AS [発注単位]
,[MF].[MST_単価単位] AS [単位]
,CASE WHEN [HF].[伝票区分] = 1
    THEN -[MF].[出荷数量]
    ELSE [MF].[出荷数量]
 END AS [納品数量]
,[MF].[店舗売上単価] AS [単価]
,CASE WHEN [HF].[伝票区分] = 1 THEN -1 ELSE 1 END *
 CASE
     WHEN dbo.fn_GetGetsudo([HF].[売上日],[M_企業仕入先].[締日],1) < [M_企業仕入先].[消費税計算方法切替月度]
       THEN [MF].[店舗売上単価]
     WHEN [M_企業仕入先].[消費税計算方法区分] = 1 AND [MF].[消費税区分] = 1
       THEN dbo.fn_金額計算_整数端数処理([MF].[店舗税抜単価] * [MF].[売上数量], [M_企業仕入先].[合計端数桁数], [M_企業仕入先].[合計端数処理区分])
     WHEN [M_企業仕入先].[消費税計算方法区分] = 2 AND [MF].[消費税区分] = 0
       THEN dbo.fn_金額計算_整数端数処理(([MF].[店舗税抜単価] + [MF].[店舗単価消費税]) * [MF].[売上数量], [M_企業仕入先].[合計端数桁数], [M_企業仕入先].[合計端数処理区分])
     ELSE [MF].[店舗売上単価]
 END AS [食材合計金額]
,CASE WHEN dbo.fn_GetGetsudo([HF].[売上日],[M_企業仕入先].[締日], 1) < [M_企業仕入先].[消費税計算方法切替月度]
    THEN [V_HF].[店舗伝票金額_外税消費税]
    ELSE [V_HF].[店舗伝票金額_外税消費税] + [V_HF].[店舗伝票金額_内税消費税]
 END AS [消費税]
,[V_HF].[店舗伝票金額_内税込] AS [合計金額]
,[M_企業仕入先].[店舗仕入単価設定区分]
,0 AS [選択ﾌﾗｸﾞ]
,1 AS [伝票発行区分]
,[V_HF].[更新ﾌﾗｸﾞ]
,IsNull([V_HF].[配送ﾊﾟﾀｰﾝCD],-999) AS [配送ﾊﾟﾀｰﾝCD]
,CASE WHEN [V_HF].[配送ﾊﾟﾀｰﾝCD] IS NULL
    THEN ''
    ELSE (CASE WHEN [V_HF].[配送ﾊﾟﾀｰﾝCD] = 0
            THEN '基本配送'
            ELSE [M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝ名称]
          END)
 END AS [配送ﾊﾟﾀｰﾝ名称]
,0 AS [伝票判定区分]
,CASE WHEN [HF].[伝票区分]=1 THEN -1 ELSE 1 END AS [伝票符号]
,[HF].[MST_消費税計算区分] AS [税出力区分]
,[V_HF].[店舗伝票金額_外税対象] AS [外税対象金額]
,[V_HF].[伝票金額_内税込] AS 伝票金額
,CASE WHEN [M_発注基本].[納品先使用フラグ] = 1 THEN [M_納品先].[納品先CD] ELSE '' END AS [納品先CD]
,CASE WHEN [M_発注基本].[納品先使用フラグ] = 1 THEN [HF].[MST_納品先名] ELSE '' END AS [納品先名称]
,CASE WHEN [M_発注基本].[納品先使用フラグ] = 1 THEN [HF].[MST_納品先住所] ELSE '' END AS [納品先住所]
,[MF].[摘要文言]
,CASE
    WHEN [MF].[消費税率区分] = 0
      THEN [HF].[消費税率_軽減]
    ELSE [HF].[消費税率]
 END AS [税率]
,ISNULL([MF].[出荷明細備考],'') AS [出荷明細備考]
,CASE
    WHEN [HF].[MST_消費税計算方法区分] = 1
      THEN '税抜単価'
    WHEN [HF].[MST_消費税計算方法区分] = 2
      THEN '税込単価'
   ELSE ''
 END AS [単価ラベル]
,[V_HF].[店舗伝票金額_税抜] AS [合計欄_税抜合計]
,[V_HF].[店舗伝票金額_消費税] AS [合計欄_消費税]
,[V_HF].[店舗伝票金額_税込] AS [合計欄_税込合計]
,[V_HF].[店舗伝票金額_旧税率_税抜] AS [合計欄_旧税率_税抜合計]
,[V_HF].[店舗伝票金額_旧税率_消費税] AS [合計欄_旧税率_消費税]
,[V_HF].[店舗伝票金額_旧税率_税込] AS [合計欄_旧税率_税込合計]
,[V_HF].[店舗伝票金額_旧税率_内税対象] + [V_HF].[店舗伝票金額_旧税率_外税対象] AS [合計欄_旧税率_内税込合計]
,[HF].[消費税率_軽減] AS [合計欄_軽減税率_税率値]
,[V_HF].[店舗伝票金額_軽減税率_税抜] AS [合計欄_軽減税率_税抜合計]
,[V_HF].[店舗伝票金額_軽減税率_消費税] AS [合計欄_軽減税率_消費税]
,[V_HF].[店舗伝票金額_軽減税率_税込] AS [合計欄_軽減税率_税込合計]
,[V_HF].[店舗伝票金額_軽減税率_内税対象] + [V_HF].[店舗伝票金額_軽減税率_外税対象] AS [合計欄_軽減税率_内税込合計]
,[HF].[消費税率] AS [合計欄_標準税率_税率値]
,[V_HF].[店舗伝票金額_標準税率_税抜] AS [合計欄_標準税率_税抜合計]
,[V_HF].[店舗伝票金額_標準税率_消費税] AS [合計欄_標準税率_消費税]
,[V_HF].[店舗伝票金額_標準税率_税込] AS [合計欄_標準税率_税込合計]
,[V_HF].[店舗伝票金額_標準税率_内税対象] + [V_HF].[店舗伝票金額_標準税率_外税対象] AS [合計欄_標準税率_内税込合計]
,[V_HF].[店舗伝票金額_非課税対象] AS [合計欄_非課税合計]
,[HF].[MST_消費税計算方法区分] AS [消費税計算方法区分]
,LEFT(dbo.fn_GetGetsudoHanni2([M_企業仕入先].[消費税計算方法切替月度],[M_企業仕入先].[締日],1), 10) AS [消費税計算方法切替日]
,[HF].[MST_適格請求書発行事業者番号] AS [適格請求書発行事業者番号]
,[HF].[返品元年月]
,[V_HF].[旧税率ﾌﾗｸﾞ]
,9999 AS [表示順用配送ﾙｰﾄCD]
,9999 AS [表示順用優先順位]
,[HF].[改訂番号]
 FROM [J_電子帳簿データHF_納品明細書_仕入先] AS HF WITH(NOLOCK)
 INNER JOIN [VJ_電子帳簿データHF_納品明細書_売上伝票] AS V_HF WITH(NOLOCK)
   ON  [HF].[企業CD] = [V_HF].[企業CD]
   AND [HF].[企業伝票番号] = [V_HF].[企業伝票番号]
 LEFT JOIN [J_電子帳簿データMF_納品明細書_仕入先] AS MF WITH(NOLOCK)
   ON  [HF].[企業CD] = [MF].[企業CD]
   AND [HF].[企業伝票番号] = [MF].[企業伝票番号]
 INNER JOIN [M_企業仕入先] WITH(NOLOCK)
   ON  [M_企業仕入先].[企業CD] = [HF].[企業CD]
   AND [M_企業仕入先].[仕入先CD] = [HF].[仕入先CD]
 LEFT JOIN [M_仕入先配送ﾊﾟﾀｰﾝ] WITH (NOLOCK)
   ON [HF].[企業CD] = [M_仕入先配送ﾊﾟﾀｰﾝ].[企業CD]
  AND [HF].[仕入先CD] = [M_仕入先配送ﾊﾟﾀｰﾝ].[仕入先CD]
  AND [V_HF].[配送ﾊﾟﾀｰﾝCD] = [M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD]
 LEFT JOIN [M_発注基本] WITH (NOLOCK)
   ON [HF].[企業CD] = [M_発注基本].[企業CD]
 LEFT JOIN [M_納品先部門関連付け] WITH (NOLOCK)
   ON [HF].[企業CD] = [M_納品先部門関連付け].[企業CD]
  AND [HF].[店舗CD] = [M_納品先部門関連付け].[店舗CD]
  AND [HF].[部門CD] = [M_納品先部門関連付け].[部門CD]
 LEFT JOIN [M_納品先] WITH (NOLOCK)
   ON [M_納品先部門関連付け].[企業CD] = [M_納品先].[企業CD]
  AND [M_納品先部門関連付け].[納品先CD] = [M_納品先].[納品先CD]
 WHERE [HF].[企業CD] = :kigyoCode
   AND [HF].[企業伝票番号] = :denpyoNo
   AND [HF].[仕入先CD] = :shiiresakiCode
SQL;

        if ($hacchuKubun > 2) {
            //発注区分 > 2 (FAX,未参加)  の場合
            $search = [
                '0 AS [伝票判定区分]',
                '[LOG_MF].[摘要文言]',
                '[VJ_電子帳簿データHF_納品明細書_売上伝票]',
            ];
            $replace = [
                '1 AS [伝票判定区分]',
                ' "" AS [摘要文言]',
                '[VJ_電子帳簿データHF_納品明細書_入出荷予定伝票]',
            ];
            $sql = str_replace($search, $replace, $sql);
        }
        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());
        $parameterInfoList->addStrValue('serverName', gethostname());
        $parameterInfoList->addStrValue('shiiresakiNameKubun', $criteria['shiiresakiNameKubun']);
        $parameterInfoList->addStrValue('kigyoCode', $criteria['kigyo']);
        $parameterInfoList->addIntValue('denpyoNo', $criteria['denpyoNo']);
        $parameterInfoList->addStrValue('shiiresakiCode', $this->getAspitSession()->workComCode());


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
     * @param string $hacchuKubun    発注区分
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertSingleWorkTableHistory(string $createDateTime, array $criteria, string $hacchuKubun): int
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
,[HF].[企業CD]
,[HF].[MST_企業名] AS [企業名]
,[HF].[MST_FCｵｰﾅｰ企業優先ﾌﾗｸﾞ] AS [FCｵｰﾅｰ企業優先ﾌﾗｸﾞ]
,[HF].[MST_FCｵｰﾅｰ企業CD] AS [FCｵｰﾅｰ企業CD]
,[HF].[MST_FCｵｰﾅｰ企業名] AS [FCｵｰﾅｰ企業名]
,[HF].[店舗CD]
,[HF].[MST_店舗名] AS [店舗名]
,[HF].[部門CD]
,[HF].[MST_部門名] AS [部門名]
,[HF].[企業伝票番号] AS [伝票番号]
,[HF].[伝票区分]
,[HF].[仕入先CD]
,[HF].[営業所CD]
,[HF].[MST_営業所名] AS [営業所名]
,[LOG_HF].[売上日]
,[HF].[発注日]
,[HF].[納品日]
,[LOG_MF].[行番号]
,[MF].[企業食材CD]
,[MF].[MST_企業食材名称] AS [企業食材名]
,[MF].[業者食材CD]
,[MF].[MST_業者食材名称] AS [業者食材名]
,[MF].[MST_規格] AS [規格]
,[MF].[MST_入数] AS [入数]
,[MF].[発注数量]
,[MF].[MST_発注単位] AS [発注単位]
,[MF].[MST_単価単位] AS [単位]
,CASE WHEN [HF].[伝票区分] = 1
    THEN -[MF].[出荷数量]
    ELSE [MF].[出荷数量]
 END AS [納品数量]
,[MF].[店舗売上単価] AS [単価]
,CASE WHEN [HF].[伝票区分] = 1 THEN -1 ELSE 1 END *
 CASE
     WHEN dbo.fn_GetGetsudo([LOG_HF].[売上日],[M_企業仕入先].[締日],1) < [M_企業仕入先].[消費税計算方法切替月度]
       THEN [LOG_MF].[店舗売上単価]
     WHEN [M_企業仕入先].[消費税計算方法区分] = 1 AND [LOG_MF].[消費税区分] = 1
       THEN dbo.fn_金額計算_整数端数処理([MF].[店舗税抜単価] * [LOG_MF].[売上数量], [M_企業仕入先].[合計端数桁数], [M_企業仕入先].[合計端数処理区分])
     WHEN [M_企業仕入先].[消費税計算方法区分] = 2 AND [LOG_MF].[消費税区分] = 0
       THEN dbo.fn_金額計算_整数端数処理(([LOG_MF].[店舗税抜単価] + [LOG_MF].[店舗単価消費税]) * [LOG_MF].[売上数量], [M_企業仕入先].[合計端数桁数], [M_企業仕入先].[合計端数処理区分])
     ELSE [LOG_MF].[店舗売上単価]
 END AS [食材合計金額]
,CASE WHEN dbo.fn_GetGetsudo([LOG_HF].[売上日],[M_企業仕入先].[締日], 1) < [M_企業仕入先].[消費税計算方法切替月度]
    THEN CASE WHEN [HF].[伝票区分] = 1 THEN -1 ELSE 1 END * ([LOG_HF].[店舗伝票外税消費税金額])
    ELSE CASE WHEN [HF].[伝票区分] = 1 THEN -1 ELSE 1 END * ([LOG_HF].[店舗伝票外税消費税金額]) + CASE WHEN [HF].[伝票区分] = 1 THEN -1 ELSE 1 END * ([伝票HF].[店舗伝票内税消費税金額])
 END AS [消費税]
,CASE WHEN [HF].[伝票区分] = 1 THEN -1 ELSE 1 END * ([LOG_HF].[店舗伝票合計金額]) AS [合計金額]
,[M_企業仕入先].[店舗仕入単価設定区分]
,0 AS [選択ﾌﾗｸﾞ]
,1 AS [伝票発行区分]
,[伝票HF].[更新ﾌﾗｸﾞ]
,[HF].[MST_消費税計算方法区分] AS [税出力区分]
,[LOG_HF].[店舗伝票外税対象金額] AS [外税対象金額]
,[LOG_HF].[店舗伝票外税消費税金額] AS [伝票消費税]
,[LOG_HF].[店舗伝票合計金額] AS [店舗伝票合計金額]
,[LOG_HF].[伝票合計金額] AS [伝票合計金額]
,0 AS [選択ﾌﾗｸﾞ]
,CASE WHEN [ｻﾌﾞHF].[配送ﾊﾟﾀｰﾝCD] IS NULL
    THEN ''
    ELSE (CASE WHEN [ｻﾌﾞHF].[配送ﾊﾟﾀｰﾝCD] = 0
            THEN '基本配送'
            ELSE [M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝ名称]
          END)
 END AS [配送ﾊﾟﾀｰﾝ名称]
,0 AS [伝票判定区分]
,CASE WHEN [HF].[伝票区分]=1 THEN -1 ELSE 1 END AS [伝票符号]
,[HF].[MST_消費税計算区分] AS [税出力区分]
,CASE WHEN [HF].[伝票区分] = 1 THEN -1 ELSE 1 END * ([LOG_HF].[店舗伝票外税対象金額]) AS [外税対象金額]
,CASE WHEN [HF].[伝票区分] = 1 THEN -1 ELSE 1 END * ([LOG_HF].[伝票合計金額]) AS [伝票金額]
,CASE WHEN [M_発注基本].[納品先使用フラグ] = 1 THEN [M_納品先].[納品先CD] ELSE '' END AS [納品先CD]
,CASE WHEN [M_発注基本].[納品先使用フラグ] = 1 THEN [HF].[MST_納品先名] ELSE '' END AS [納品先名称]
,CASE WHEN [M_発注基本].[納品先使用フラグ] = 1 THEN [HF].[MST_納品先住所] ELSE '' END AS [納品先住所]
,[LOG_MF].[摘要文言]
,CASE
    WHEN [LOG_MF].[消費税率区分] = 0
      THEN [LOG_HF].[消費税率_軽減]
    ELSE [LOG_HF].[消費税率]
 END AS [税率]
,ISNULL([LOG_MF].[出荷明細備考],'') AS [出荷明細備考]
,CASE
    WHEN [HF].[MST_消費税計算方法区分] = 1
      THEN '税抜単価'
    WHEN [HF].[MST_消費税計算方法区分] = 2
      THEN '税込単価'
   ELSE ''
 END AS [単価ラベル]
,CASE WHEN [HF].[伝票区分] = 1 THEN -1 ELSE 1 END * ([LOG_HF].[店舗伝票合計金額] - [ｻﾌﾞHF].[店舗伝票内税消費税金額]) AS [合計欄_税抜合計]
,CASE WHEN [HF].[伝票区分] = 1 THEN -1 ELSE 1 END * ([LOG_HF].[店舗伝票外税消費税金額] + [ｻﾌﾞHF].[店舗伝票内税消費税金額]) AS [合計欄_消費税]
,CASE WHEN [HF].[伝票区分] = 1 THEN -1 ELSE 1 END * ([LOG_HF].[店舗伝票合計金額] + [LOG_HF].[店舗伝票外税消費税金額]) AS [合計欄_税込合計]
,CASE WHEN [伝票HF].[旧税率ﾌﾗｸﾞ] = 0 THEN 0 ELSE (CASE WHEN [HF].[伝票区分] = 1 THEN -1 ELSE 1 END * ([LOG_HF].[店舗伝票合計金額] - [ｻﾌﾞHF].[店舗伝票非課税対象金額] - [ｻﾌﾞHF].[店舗伝票内税消費税金額])) END AS [合計欄_旧税率_税抜合計]
,CASE WHEN [伝票HF].[旧税率ﾌﾗｸﾞ] = 0 THEN 0 ELSE (CASE WHEN [HF].[伝票区分] = 1 THEN -1 ELSE 1 END * ([LOG_HF].[店舗伝票外税消費税金額] + [ｻﾌﾞHF].[店舗伝票内税消費税金額])) END AS [合計欄_旧税率_消費税]
,CASE WHEN [伝票HF].[旧税率ﾌﾗｸﾞ] = 0 THEN 0 ELSE (CASE WHEN [HF].[伝票区分] = 1 THEN -1 ELSE 1 END * ([LOG_HF].[店舗伝票合計金額] - [ｻﾌﾞHF].[店舗伝票非課税対象金額] + [LOG_HF].[店舗伝票外税消費税金額])) END AS [合計欄_旧税率_税込合計]
,CASE WHEN [伝票HF].[旧税率ﾌﾗｸﾞ] = 0 THEN 0 ELSE (CASE WHEN [HF].[伝票区分] = 1 THEN -1 ELSE 1 END * ([ｻﾌﾞHF].店舗伝票内税対象金額)) END
     +
 CASE WHEN [伝票HF].[旧税率ﾌﾗｸﾞ] = 0 THEN 0 ELSE (CASE WHEN [HF].[伝票区分] = 1 THEN -1 ELSE 1 END * ([LOG_HF].[店舗伝票外税対象金額])) END
    AS [合計欄_旧税率_内税込合計]
,[LOG_HF].[消費税率_軽減] AS [合計欄_軽減税率_税率値]
,CASE WHEN [伝票HF].[旧税率ﾌﾗｸﾞ] = 1 THEN 0 ELSE (CASE WHEN [HF].[伝票区分] = 1 THEN -1 ELSE 1 END * ([伝票HF].[店舗伝票外税対象金額_軽減税率対象] + [ｻﾌﾞHF].[店舗伝票内税対象金額_軽減税率対象] - [ｻﾌﾞHF].[店舗伝票内税消費税金額_軽減税率対象])) END AS [合計欄_軽減税率_税抜合計]
,CASE WHEN [伝票HF].[旧税率ﾌﾗｸﾞ] = 1 THEN 0 ELSE (CASE WHEN [HF].[伝票区分] = 1 THEN -1 ELSE 1 END * ([伝票HF].[店舗伝票外税消費税金額_軽減税率対象] + [ｻﾌﾞHF].[店舗伝票内税消費税金額_軽減税率対象])) END AS [合計欄_軽減税率_消費税]
,CASE WHEN [伝票HF].[旧税率ﾌﾗｸﾞ] = 1 THEN 0 ELSE (CASE WHEN [HF].[伝票区分] = 1 THEN -1 ELSE 1 END * ([伝票HF].[店舗伝票外税対象金額_軽減税率対象] + [ｻﾌﾞHF].[店舗伝票内税対象金額_軽減税率対象] + [伝票HF].[店舗伝票外税消費税金額_軽減税率対象])) END AS [合計欄_軽減税率_税込合計]
,CASE WHEN [伝票HF].[旧税率ﾌﾗｸﾞ] = 1 THEN 0 ELSE (CASE WHEN [HF].[伝票区分] = 1 THEN -1 ELSE 1 END * ([ｻﾌﾞHF].[店舗伝票内税対象金額_軽減税率対象])) END
     +
 CASE WHEN [伝票HF].[旧税率ﾌﾗｸﾞ] = 1 THEN 0 ELSE (CASE WHEN [HF].[伝票区分] = 1 THEN -1 ELSE 1 END * ([伝票HF].[店舗伝票外税対象金額_軽減税率対象])) END
    AS [合計欄_軽減税率_内税込合計]
,[LOG_HF].[消費税率] AS [合計欄_標準税率_税率値]
,CASE WHEN [伝票HF].[旧税率ﾌﾗｸﾞ] = 1 THEN 0 ELSE (CASE WHEN [HF].[伝票区分] = 1 THEN -1 ELSE 1 END * ([伝票HF].[店舗伝票外税対象金額_標準税率対象] + [ｻﾌﾞHF].[店舗伝票内税対象金額_標準税率対象] - [ｻﾌﾞHF].[店舗伝票内税消費税金額_標準税率対象])) END AS [合計欄_標準税率_税抜合計]
,CASE WHEN [伝票HF].[旧税率ﾌﾗｸﾞ] = 1 THEN 0 ELSE (CASE WHEN [HF].[伝票区分] = 1 THEN -1 ELSE 1 END * ([伝票HF].[店舗伝票外税消費税金額_標準税率対象] + [ｻﾌﾞHF].[店舗伝票内税消費税金額_標準税率対象])) END AS [合計欄_標準税率_消費税]
,CASE WHEN [伝票HF].[旧税率ﾌﾗｸﾞ] = 1 THEN 0 ELSE (CASE WHEN [HF].[伝票区分] = 1 THEN -1 ELSE 1 END * ([伝票HF].[店舗伝票外税対象金額_標準税率対象] + [ｻﾌﾞHF].[店舗伝票内税対象金額_標準税率対象] + [伝票HF].[店舗伝票外税消費税金額_標準税率対象])) END AS [合計欄_標準税率_税込合計]
,CASE WHEN [伝票HF].[旧税率ﾌﾗｸﾞ] = 1 THEN 0 ELSE (CASE WHEN [HF].[伝票区分] = 1 THEN -1 ELSE 1 END * ([ｻﾌﾞHF].[店舗伝票内税対象金額_標準税率対象])) END
     +
 CASE WHEN [伝票HF].[旧税率ﾌﾗｸﾞ] = 1 THEN 0 ELSE (CASE WHEN [HF].[伝票区分] = 1 THEN -1 ELSE 1 END * ([伝票HF].[店舗伝票外税対象金額_標準税率対象])) END
    AS [合計欄_標準税率_内税込合計]
,CASE WHEN [HF].[伝票区分] = 1 THEN -1 ELSE 1 END * ([ｻﾌﾞHF].[店舗伝票非課税対象金額]) AS [合計欄_非課税合計]
,[HF].[MST_消費税計算方法区分] AS [消費税計算方法区分]
,LEFT(dbo.fn_GetGetsudoHanni2([M_企業仕入先].[消費税計算方法切替月度],[M_企業仕入先].[締日],1), 10) AS [消費税計算方法切替日]
,[HF].[MST_適格請求書発行事業者番号] AS [適格請求書発行事業者番号]
,[LOG_HF].[返品元年月]
,[伝票HF].[旧税率ﾌﾗｸﾞ]
,9999 AS [表示順用配送ﾙｰﾄCD]
,9999 AS [表示順用優先順位]
,[LOG_HF].[改訂番号]
 FROM [J_履歴_電子帳簿データHF_納品明細書_仕入先] AS LOG_HF WITH(NOLOCK)
 LEFT JOIN [J_履歴_電子帳簿データMF_納品明細書_仕入先] AS LOG_MF WITH(NOLOCK)
   ON  [LOG_HF].[企業CD] = [LOG_MF].[企業CD]
   AND [LOG_HF].[企業伝票番号] = [LOG_MF].[企業伝票番号]
 INNER JOIN [J_電子帳簿データHF_納品明細書_仕入先] AS HF WITH(NOLOCK)
   ON  [HF].[企業CD] = [LOG_HF].[企業CD]
   AND [HF].[企業伝票番号] = [LOG_HF].[企業伝票番号]
 LEFT JOIN [J_電子帳簿データMF_納品明細書_仕入先] AS MF WITH(NOLOCK)
   ON  [LOG_HF].[企業CD] = [MF].[企業CD]
   AND [LOG_HF].[企業伝票番号] = [MF].[企業伝票番号]
 INNER JOIN [S_売上伝票HF] AS 伝票HF WITH(NOLOCK)
   ON  [LOG_HF].[企業CD] = [伝票HF].[企業CD]
   AND [LOG_HF].[企業伝票番号] = [伝票HF].[企業伝票番号]
 LEFT JOIN [S_売上伝票ｻﾌﾞHF] AS ｻﾌﾞHF WITH(NOLOCK)
   ON  [LOG_HF].[企業CD] = [ｻﾌﾞHF].[企業CD]
   AND [LOG_HF].[企業伝票番号] = [ｻﾌﾞHF].[企業伝票番号]
 INNER JOIN [M_企業仕入先] WITH(NOLOCK)
   ON  [M_企業仕入先].[企業CD] = [LOG_HF].[企業CD]
   AND [M_企業仕入先].[仕入先CD] = [HF].[仕入先CD]
 LEFT JOIN [M_仕入先配送ﾊﾟﾀｰﾝ] WITH (NOLOCK)
   ON [LOG_HF].[企業CD] = [M_仕入先配送ﾊﾟﾀｰﾝ].[企業CD]
  AND [HF].[仕入先CD] = [M_仕入先配送ﾊﾟﾀｰﾝ].[仕入先CD]
  AND [ｻﾌﾞHF].[配送ﾊﾟﾀｰﾝCD] = [M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD]
 LEFT JOIN [M_発注基本] WITH (NOLOCK)
   ON [LOG_HF].[企業CD] = [M_発注基本].[企業CD]
 LEFT JOIN [M_納品先部門関連付け] WITH (NOLOCK)
   ON [LOG_HF].[企業CD] = [M_納品先部門関連付け].[企業CD]
  AND [HF].[店舗CD] = [M_納品先部門関連付け].[店舗CD]
  AND [HF].[部門CD] = [M_納品先部門関連付け].[部門CD]
 LEFT JOIN [M_納品先] WITH (NOLOCK)
   ON [M_納品先部門関連付け].[企業CD] = [M_納品先].[企業CD]
  AND [M_納品先部門関連付け].[納品先CD] = [M_納品先].[納品先CD]
 WHERE [LOG_HF].[企業CD] = :kigyoCode
   AND [LOG_HF].[企業伝票番号] = :denpyoNo
   AND [HF].[仕入先CD] = :shiiresakiCode
   AND [LOG_HF].[改訂番号] = :revisionNo
SQL;

        if ($hacchuKubun > 2) {
            //発注区分 > 2 (FAX,未参加)  の場合
            $search = [
                '0 AS [伝票判定区分]',
                '[LOG_MF].[摘要文言]',
                '[S_売上伝票HF]',
                '[S_売上伝票ｻﾌﾞHF]',
            ];
            $replace = [
                '1 AS [伝票判定区分]',
                ' "" AS [摘要文言]',
                '[S_入出荷予定伝票HF]',
                '[S_入出荷予定伝票ｻﾌﾞHF]',
            ];
            $sql = str_replace($search, $replace, $sql);
        }

        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());
        $parameterInfoList->addStrValue('serverName', gethostname());
        $parameterInfoList->addStrValue('kigyoCode', $criteria['kigyoCode']);
        $parameterInfoList->addIntValue('denpyoNo', $criteria['denpyoNo']);
        $parameterInfoList->addStrValue('shiiresakiCode', $this->getAspitSession()->workComCode());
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
     * @param string $createDateTime [ワークテーブル].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertSVSTableFromWork(string $createDateTime, array $criteria): int
    {
        //事前削除
        $this->deleteWorkTable($createDateTime, $criteria['outputMethod']);

        //仕入先発注区分の取得
        $hacchuKubun = $this->selectHacchuKubun($criteria, '1');//TODO:$isAllEigyoshoControlAbleを取得してくる

        if ($criteria['outputMethod'] == "0") {
            //INSERT実行（単票(6行明細)）
            return $this->insertSingleFromWorkByCriteria($createDateTime, $hacchuKubun);
        } else {
            //INSERT実行（一覧(6行明細×4伝票)）
            return $this->insertListFromWorkByCriteria($createDateTime);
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
     * @param string $createDateTime [ワークテーブル].[作成日時]
     * @param string $hacchuKubun    発注区分
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertSingleFromWorkByCriteria(string $createDateTime, string $hacchuKubun): int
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
,[HF].[企業CD]
,[HF].[MST_企業名] AS [企業名]
,[HF].[MST_FCｵｰﾅｰ企業優先ﾌﾗｸﾞ] AS [FCｵｰﾅｰ企業優先ﾌﾗｸﾞ]
,[HF].[MST_FCｵｰﾅｰ企業CD] AS [FCｵｰﾅｰ企業CD]
,[HF].[MST_FCｵｰﾅｰ企業名] AS [FCｵｰﾅｰ企業名]
,[HF].[店舗CD]
,[HF].[MST_店舗名] AS [店舗名]
,[HF].[部門CD]
,[HF].[MST_部門名] AS [部門名]
,[HF].[企業伝票番号] AS [伝票番号]
,[HF].[伝票区分]
,[HF].[仕入先CD]
,[HF].[営業所CD]
,[HF].[MST_営業所名] AS [営業所名]
,[HF].[売上日]
,[HF].[発注日]
,[HF].[納品日]
,[MF].[行番号]
,[MF].[企業食材CD]
,[MF].[MST_企業食材名称] AS [企業食材名]
,[MF].[業者食材CD]
,[MF].[MST_業者食材名称] AS [業者食材名]
,[MF].[MST_規格] AS [規格]
,[MF].[MST_入数] AS [入数]
,[MF].[発注数量]
,[MF].[MST_発注単位] AS [発注単位]
,[MF].[MST_単価単位] AS [単位]
,CASE WHEN [HF].[伝票区分] = 1
    THEN -[MF].[出荷数量]
    ELSE [MF].[出荷数量]
 END AS [納品数量]
,[MF].[店舗売上単価] AS [単価]
,CASE WHEN [HF].[伝票区分] = 1 THEN -1 ELSE 1 END *
 CASE
     WHEN dbo.fn_GetGetsudo([HF].[売上日],[M_企業仕入先].[締日],1) < [M_企業仕入先].[消費税計算方法切替月度]
       THEN [MF].[店舗売上単価]
     WHEN [M_企業仕入先].[消費税計算方法区分] = 1 AND [MF].[消費税区分] = 1
       THEN dbo.fn_金額計算_整数端数処理([MF].[店舗税抜単価] * [MF].[売上数量], [M_企業仕入先].[合計端数桁数], [M_企業仕入先].[合計端数処理区分])
     WHEN [M_企業仕入先].[消費税計算方法区分] = 2 AND [MF].[消費税区分] = 0
       THEN dbo.fn_金額計算_整数端数処理(([MF].[店舗税抜単価] + [MF].[店舗単価消費税]) * [MF].[売上数量], [M_企業仕入先].[合計端数桁数], [M_企業仕入先].[合計端数処理区分])
     ELSE [MF].[店舗売上単価]
 END AS [食材合計金額]
,CASE WHEN dbo.fn_GetGetsudo([HF].[売上日],[M_企業仕入先].[締日], 1) < [M_企業仕入先].[消費税計算方法切替月度]
    THEN [V_HF].[店舗伝票金額_外税消費税]
    ELSE [V_HF].[店舗伝票金額_外税消費税] + [V_HF].[店舗伝票金額_内税消費税]
 END AS [消費税]
,[V_HF].[店舗伝票金額_内税込] AS [合計金額]
,[M_企業仕入先].[店舗仕入単価設定区分]
,0 AS [選択ﾌﾗｸﾞ]
,1 AS [伝票発行区分]
,[V_HF].[更新ﾌﾗｸﾞ]
,IsNull([V_HF].[配送ﾊﾟﾀｰﾝCD],-999) AS [配送ﾊﾟﾀｰﾝCD]
,CASE WHEN [V_HF].[配送ﾊﾟﾀｰﾝCD] IS NULL
    THEN ''
    ELSE (CASE WHEN [V_HF].[配送ﾊﾟﾀｰﾝCD] = 0
            THEN '基本配送'
            ELSE [M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝ名称]
          END)
 END AS [配送ﾊﾟﾀｰﾝ名称]
,0 AS [伝票判定区分]
,CASE WHEN [HF].[伝票区分]=1 THEN -1 ELSE 1 END AS [伝票符号]
,[HF].[MST_消費税計算区分] AS [税出力区分]
,[V_HF].[店舗伝票金額_外税対象] AS [外税対象金額]
,[V_HF].[伝票金額_内税込] AS 伝票金額
,CASE WHEN [M_発注基本].[納品先使用フラグ] = 1 THEN [M_納品先].[納品先CD] ELSE '' END AS [納品先CD]
,CASE WHEN [M_発注基本].[納品先使用フラグ] = 1 THEN [HF].[MST_納品先名] ELSE '' END AS [納品先名称]
,CASE WHEN [M_発注基本].[納品先使用フラグ] = 1 THEN [HF].[MST_納品先住所] ELSE '' END AS [納品先住所]
,[MF].[摘要文言]
,CASE
    WHEN [MF].[消費税率区分] = 0
      THEN [HF].[消費税率_軽減]
    ELSE [HF].[消費税率]
 END AS [税率]
,ISNULL([MF].[出荷明細備考],'') AS [出荷明細備考]
,CASE
    WHEN [HF].[MST_消費税計算方法区分] = 1
      THEN '税抜単価'
    WHEN [HF].[MST_消費税計算方法区分] = 2
      THEN '税込単価'
   ELSE ''
 END AS [単価ラベル]
,[V_HF].[店舗伝票金額_税抜] AS [合計欄_税抜合計]
,[V_HF].[店舗伝票金額_消費税] AS [合計欄_消費税]
,[V_HF].[店舗伝票金額_税込] AS [合計欄_税込合計]
,[V_HF].[店舗伝票金額_旧税率_税抜] AS [合計欄_旧税率_税抜合計]
,[V_HF].[店舗伝票金額_旧税率_消費税] AS [合計欄_旧税率_消費税]
,[V_HF].[店舗伝票金額_旧税率_税込] AS [合計欄_旧税率_税込合計]
,[V_HF].[店舗伝票金額_旧税率_内税対象] + [V_HF].[店舗伝票金額_旧税率_外税対象] AS [合計欄_旧税率_内税込合計]
,[HF].[消費税率_軽減] AS [合計欄_軽減税率_税率値]
,[V_HF].[店舗伝票金額_軽減税率_税抜] AS [合計欄_軽減税率_税抜合計]
,[V_HF].[店舗伝票金額_軽減税率_消費税] AS [合計欄_軽減税率_消費税]
,[V_HF].[店舗伝票金額_軽減税率_税込] AS [合計欄_軽減税率_税込合計]
,[V_HF].[店舗伝票金額_軽減税率_内税対象] + [V_HF].[店舗伝票金額_軽減税率_外税対象] AS [合計欄_軽減税率_内税込合計]
,[HF].[消費税率] AS [合計欄_標準税率_税率値]
,[V_HF].[店舗伝票金額_標準税率_税抜] AS [合計欄_標準税率_税抜合計]
,[V_HF].[店舗伝票金額_標準税率_消費税] AS [合計欄_標準税率_消費税]
,[V_HF].[店舗伝票金額_標準税率_税込] AS [合計欄_標準税率_税込合計]
,[V_HF].[店舗伝票金額_標準税率_内税対象] + [V_HF].[店舗伝票金額_標準税率_外税対象] AS [合計欄_標準税率_内税込合計]
,[V_HF].[店舗伝票金額_非課税対象] AS [合計欄_非課税合計]
,[HF].[MST_消費税計算方法区分] AS [消費税計算方法区分]
,LEFT(dbo.fn_GetGetsudoHanni2([M_企業仕入先].[消費税計算方法切替月度],[M_企業仕入先].[締日],1), 10) AS [消費税計算方法切替日]
,[HF].[MST_適格請求書発行事業者番号] AS [適格請求書発行事業者番号]
,[HF].[返品元年月]
,[V_HF].[旧税率ﾌﾗｸﾞ]
,9999 AS [表示順用配送ﾙｰﾄCD]
,9999 AS [表示順用優先順位]
,[HF].[改訂番号]
 FROM [J_電子帳簿データHF_納品明細書_仕入先] AS HF WITH(NOLOCK)
 INNER JOIN [VJ_電子帳簿データHF_納品明細書_売上伝票] AS V_HF WITH(NOLOCK)
   ON  [HF].[企業CD] = [V_HF].[企業CD]
   AND [HF].[企業伝票番号] = [V_HF].[企業伝票番号]
 LEFT JOIN [J_電子帳簿データMF_納品明細書_仕入先] AS MF WITH(NOLOCK)
   ON  [HF].[企業CD] = [MF].[企業CD]
   AND [HF].[企業伝票番号] = [MF].[企業伝票番号]
 LEFT JOIN [M_仕入先配送ﾊﾟﾀｰﾝ] WITH (NOLOCK)
   ON [HF].[企業CD] = [M_仕入先配送ﾊﾟﾀｰﾝ].[企業CD]
  AND [HF].[仕入先CD] = [M_仕入先配送ﾊﾟﾀｰﾝ].[仕入先CD]
  AND [V_HF].[配送ﾊﾟﾀｰﾝCD] = [M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD]
 LEFT JOIN [M_発注基本] WITH (NOLOCK)
   ON [HF].[企業CD] = [M_発注基本].[企業CD]
 LEFT JOIN [M_納品先部門関連付け] WITH (NOLOCK)
   ON [HF].[企業CD] = [M_納品先部門関連付け].[企業CD]
  AND [HF].[店舗CD] = [M_納品先部門関連付け].[店舗CD]
  AND [HF].[部門CD] = [M_納品先部門関連付け].[部門CD]
 LEFT JOIN [M_納品先] WITH (NOLOCK)
   ON [M_納品先部門関連付け].[企業CD] = [M_納品先].[企業CD]
  AND [M_納品先部門関連付け].[納品先CD] = [M_納品先].[納品先CD]
 INNER JOIN [M_企業仕入先] WITH(NOLOCK)
   ON  [M_企業仕入先].[企業CD] = [HF].[企業CD]
   AND [M_企業仕入先].[仕入先CD] = [HF].[仕入先CD]
 INNER JOIN [W_納品明細書_仕入先] WITH(NOLOCK)
   ON  [W_納品明細書_仕入先].[企業CD] = [HF].[企業CD]
   AND [W_納品明細書_仕入先].[伝票番号] = [HF].[企業伝票番号]
 WHERE [作成日時] = :createDateTime_02
   AND [AspitID] = :aspitId_02
SQL;

        if ($hacchuKubun > 2) {
            //発注区分 > 2 (FAX,未参加)  の場合
            $search = [
                '0 AS [伝票判定区分]',
                '[MF].[摘要文言]',
                'VJ_電子帳簿データHF_納品明細書_売上伝票',
            ];
            $replace = [
                '1 AS [伝票判定区分]',
                ' "" AS [摘要文言]',
                'VJ_電子帳簿データHF_納品明細書_入出荷予定伝票',
            ];
            $sql = str_replace($search, $replace, $sql);
        }

        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('createDateTime_01', $createDateTime);
        $parameterInfoList->addStrValue('aspitId_01', $this->getAspitID());
        $parameterInfoList->addStrValue('serverName', gethostname());
        $parameterInfoList->addStrValue('createDateTime_02', $createDateTime);
        $parameterInfoList->addStrValue('aspitId_02', $this->getAspitID());

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        return $stmt->executeSql();
    }

    /**
     * SVJ_納品明細書kの登録処理。（ワークテーブルから）
     *
     *
     * @param string $createDateTime [ワークテーブル].[作成日時]
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertListFromWorkByCriteria(string $createDateTime): int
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
,[部門名]
,[表示ﾌﾗｸﾞ]
,[控ﾌﾗｸﾞ]
,[ﾍﾟｰｼﾞ数]
,[伝票番号]
,[伝票区分]
,[伝票補足]
,[仕入先CD]
,[仕入先名]
,[営業所CD]
,[営業所名]
,[科目CD]
,[科目名称]
,[精算仕入日]
,[発注日]
,[仕入日]
,[行番号]
,[企業食材CD]
,[企業食材名]
,[業者食材CD]
,[業者食材名]
,[規格]
,[入数]
,[発注数量]
,[発注単位]
,[単位]
,[出荷数]
,[店舗単価]
,[店舗金額]
,[伝票発行区分]
,[税出力区分]
,[合計金額]
,[選択ﾌﾗｸﾞ]
,[初回登録ﾌﾗｸﾞ]
,[税率]
,[出荷明細備考]
,[単価ラベル]
,[適格請求書発行事業者番号]
,[返品元年月]
,[適格請求書_確認メッセージ]
,[旧税率ﾌﾗｸﾞ]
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
,[改訂番号]
)
SELECT
 :aspitId_01 AS [SESSIONID]
,:createDateTime_02 AS [作成日時]
,:serverName AS [サーバー名]
,[HF].[企業CD]
,[HF].[MST_企業名] AS [企業名]
,[HF].[店舗CD]
,[HF].[MST_店舗名] AS [店舗名]
,[HF].[部門CD]
,[HF].[MST_部門名] AS [部門名]
,1 AS [表示フラグ]
,0 AS [控ﾌﾗｸﾞ]
,0 AS [ページ数]
,[HF].[企業伝票番号] AS [伝票番号]
,[HF].[伝票区分]
,CASE WHEN [HF].[返品元年月] <> ''
   THEN '（返品元年月　' + LEFT([HF].[返品元年月], 4) + '年' + RIGHT([HF].[返品元年月], 2) + '月）'
   ELSE CASE WHEN [V_HF].[旧税率ﾌﾗｸﾞ] = 1
          THEN '（旧税率　' + FORMAT(CONVERT(datetime, [HF].[仕入日]), 'yyyy年MM月dd日') + '納品）'
          ELSE ''
        END
 END AS 伝票補足
,[HF].[仕入先CD]
,[W_納品明細書_仕入先].[仕入先名]
,[HF].[営業所CD]
,[HF].[MST_営業所名] AS [営業所名]
,[HF].[科目CD]
,ISNULL([HF].[MST_科目名],'') AS [科目名称]
,[HF].[精算仕入日]
,[HF].[発注日]
,[HF].[仕入日]
,[MF].[行番号]
,[MF].[企業食材CD]
,[MF].[MST_企業食材名称] AS [企業食材名]
,[MF].[業者食材CD]
,[MF].[MST_業者食材名称] AS [業者食材名]
,[MF].[MST_規格] AS [規格]
,[MF].[MST_入数] AS [入数]
,[MF].[発注数量]
,[MF].[MST_発注単位] AS [発注単位]
,[MF].[MST_単価単位] AS [単位]
,[MF].[出荷数量] AS [出荷数]
,[MF].[店舗仕入単価] AS [店舗単価]
,[MF].[店舗仕入金額] AS [店舗金額]
,0 AS [伝票発行区分]
,[HF].[MST_消費税計算方法区分] AS [税出力区分]
,[HF].[店舗伝票合計金額] AS [合計金額]
,[W_納品明細書_仕入先].[出力] AS [選択ﾌﾗｸﾞ]
,1 AS [初回登録ﾌﾗｸﾞ]
,CASE
    WHEN [MF].[消費税率区分] = 0
      THEN [HF].[消費税率_軽減]
    ELSE [HF].[消費税率]
 END AS [税率]
,ISNULL([MF].[出荷明細備考],'') AS [出荷明細備考]
,CASE
    WHEN [HF].[MST_消費税計算方法区分] = 1
      THEN '税抜単価'
    WHEN [HF].[MST_消費税計算方法区分] = 2
      THEN '税込単価'
   ELSE ''
 END AS [単価ラベル]
,[HF].[MST_適格請求書発行事業者番号] AS [適格請求書発行事業者番号]
,[HF].[返品元年月]
,[HF].[MST_適格請求書_確認メッセージ] AS [適格請求書_確認メッセージ]
,[V_HF].[旧税率ﾌﾗｸﾞ]
,[V_HF].[店舗伝票金額_税抜] AS [合計欄_税抜合計]
,[V_HF].[店舗伝票金額_消費税] AS [合計欄_消費税]
,[V_HF].[店舗伝票金額_税込] AS [合計欄_税込合計]
,[V_HF].[店舗伝票金額_旧税率_税抜] AS [合計欄_旧税率_税抜合計]
,[V_HF].[店舗伝票金額_旧税率_消費税] AS [合計欄_旧税率_消費税]
,[V_HF].[店舗伝票金額_旧税率_税込] AS [合計欄_旧税率_税込合計]
,[V_HF].[店舗伝票金額_旧税率_内税対象] + [V_HF].[店舗伝票金額_旧税率_外税対象] AS [合計欄_旧税率_内税込合計]
,[HF].[消費税率_軽減] AS [合計欄_軽減税率_税率値]
,[V_HF].[店舗伝票金額_軽減税率_税抜] AS [合計欄_軽減税率_税抜合計]
,[V_HF].[店舗伝票金額_軽減税率_消費税] AS [合計欄_軽減税率_消費税]
,[V_HF].[店舗伝票金額_軽減税率_税込] AS [合計欄_軽減税率_税込合計]
,[V_HF].[店舗伝票金額_軽減税率_内税対象] + [V_HF].[店舗伝票金額_軽減税率_外税対象] AS [合計欄_軽減税率_内税込合計]
,[HF].[消費税率] AS [合計欄_標準税率_税率値]
,[V_HF].[店舗伝票金額_標準税率_税抜] AS [合計欄_標準税率_税抜合計]
,[V_HF].[店舗伝票金額_標準税率_消費税] AS [合計欄_標準税率_消費税]
,[V_HF].[店舗伝票金額_標準税率_税込] AS [合計欄_標準税率_税込合計]
,[V_HF].[店舗伝票金額_標準税率_内税対象] + [V_HF].[店舗伝票金額_標準税率_外税対象] AS [合計欄_標準税率_内税込合計]
,[V_HF].[店舗伝票金額_非課税対象] AS [合計欄_非課税合計]
,[HF].[MST_消費税計算方法区分] AS [消費税計算方法区分]
,LEFT(dbo.fn_GetGetsudoHanni2([M_企業仕入先].[消費税計算方法切替月度],[M_企業仕入先].[締日],1), 10) AS [消費税計算方法切替日]
,[HF].[改訂番号]
 FROM [S_電子帳簿データHF_納品明細書_企業] AS HF WITH(NOLOCK)
 INNER JOIN [VS_電子帳簿データHF_納品明細書_企業] AS V_HF WITH(NOLOCK)
   ON  [HF].[企業CD] = [V_HF].[企業CD]
   AND [HF].[企業伝票番号] = [V_HF].[企業伝票番号]
 LEFT JOIN [S_電子帳簿データMF_納品明細書_企業] AS MF WITH(NOLOCK)
   ON  [HF].[企業CD] = [MF].[企業CD]
   AND [HF].[企業伝票番号] = [MF].[企業伝票番号]
 INNER JOIN [M_企業仕入先] WITH(NOLOCK)
   ON  [M_企業仕入先].[企業CD] = [HF].[企業CD]
   AND [M_企業仕入先].[仕入先CD] = [HF].[仕入先CD]
 LEFT JOIN [W_納品明細書_仕入先] WITH(NOLOCK)
   ON  [W_納品明細書_仕入先].[企業CD] = [HF].[企業CD]
   AND [W_納品明細書_仕入先].[伝票番号] = [HF].[企業伝票番号]
 WHERE [作成日時] = :createDateTime_02
   AND [AspitID] = :aspitId_02
SQL;

        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('createDateTime_01', $createDateTime);
        $parameterInfoList->addStrValue('aspitId_01', $this->getAspitID());
        $parameterInfoList->addStrValue('serverName', gethostname());
        $parameterInfoList->addStrValue('createDateTime_02', $createDateTime);
        $parameterInfoList->addStrValue('aspitId_02', $this->getAspitID());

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

        //仕入先発注区分の取得
        $hacchuKubun = $this->selectHacchuKubun($criteria, '1');//TODO:$isAllEigyoshoControlAbleを取得してくる

        if ($criteria['outputMethod'] == "0") {
            //INSERT実行（単票(6行明細)）
            return $this->insertSingleByCriteria($createDateTime, $criteria, $hacchuKubun);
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
     * @param string $hacchuKubun    発注区分
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertSingleByCriteria(string $createDateTime, array $criteria, string $hacchuKubun): int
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
,[HF].[企業CD]
,[HF].[MST_企業名] AS [企業名]
,[HF].[MST_FCｵｰﾅｰ企業優先ﾌﾗｸﾞ] AS [FCｵｰﾅｰ企業優先ﾌﾗｸﾞ]
,[HF].[MST_FCｵｰﾅｰ企業CD] AS [FCｵｰﾅｰ企業CD]
,[HF].[MST_FCｵｰﾅｰ企業名] AS [FCｵｰﾅｰ企業名]
,[HF].[店舗CD]
,[HF].[MST_店舗名] AS [店舗名]
,[HF].[部門CD]
,[HF].[MST_部門名] AS [部門名]
,[HF].[企業伝票番号] AS [伝票番号]
,[HF].[伝票区分]
,[HF].[仕入先CD]
,[HF].[営業所CD]
,[HF].[MST_営業所名] AS [営業所名]
,[HF].[売上日]
,[HF].[発注日]
,[HF].[納品日]
,[MF].[行番号]
,[MF].[企業食材CD]
,[MF].[MST_企業食材名称] AS [企業食材名]
,[MF].[業者食材CD]
,[MF].[MST_業者食材名称] AS [業者食材名]
,[MF].[MST_規格] AS [規格]
,[MF].[MST_入数] AS [入数]
,[MF].[発注数量]
,[MF].[MST_発注単位] AS [発注単位]
,[MF].[MST_単価単位] AS [単位]
,CASE WHEN [HF].[伝票区分] = 1
    THEN -[MF].[出荷数量]
    ELSE [MF].[出荷数量]
 END AS [納品数量]
,[MF].[店舗売上単価] AS [単価]
,CASE WHEN [HF].[伝票区分] = 1 THEN -1 ELSE 1 END *
 CASE
     WHEN dbo.fn_GetGetsudo([HF].[売上日],[M_企業仕入先].[締日],1) < [M_企業仕入先].[消費税計算方法切替月度]
       THEN [MF].[店舗売上単価]
     WHEN [M_企業仕入先].[消費税計算方法区分] = 1 AND [MF].[消費税区分] = 1
       THEN dbo.fn_金額計算_整数端数処理([MF].[店舗税抜単価] * [MF].[売上数量], [M_企業仕入先].[合計端数桁数], [M_企業仕入先].[合計端数処理区分])
     WHEN [M_企業仕入先].[消費税計算方法区分] = 2 AND [MF].[消費税区分] = 0
       THEN dbo.fn_金額計算_整数端数処理(([MF].[店舗税抜単価] + [MF].[店舗単価消費税]) * [MF].[売上数量], [M_企業仕入先].[合計端数桁数], [M_企業仕入先].[合計端数処理区分])
     ELSE [MF].[店舗売上単価]
 END AS [食材合計金額]
,CASE WHEN dbo.fn_GetGetsudo([HF].[売上日],[M_企業仕入先].[締日], 1) < [M_企業仕入先].[消費税計算方法切替月度]
    THEN [V_HF].[店舗伝票金額_外税消費税]
    ELSE [V_HF].[店舗伝票金額_外税消費税] + [V_HF].[店舗伝票金額_内税消費税]
 END AS [消費税]
,[V_HF].[店舗伝票金額_内税込] AS [合計金額]
,[M_企業仕入先].[店舗仕入単価設定区分]
,0 AS [選択ﾌﾗｸﾞ]
,1 AS [伝票発行区分]
,[V_HF].[更新ﾌﾗｸﾞ]
,IsNull([V_HF].[配送ﾊﾟﾀｰﾝCD],-999) AS [配送ﾊﾟﾀｰﾝCD]
,CASE WHEN [V_HF].[配送ﾊﾟﾀｰﾝCD] IS NULL
    THEN ''
    ELSE (CASE WHEN [V_HF].[配送ﾊﾟﾀｰﾝCD] = 0
            THEN '基本配送'
            ELSE [M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝ名称]
          END)
 END AS [配送ﾊﾟﾀｰﾝ名称]
,0 AS [伝票判定区分]
,CASE WHEN [HF].[伝票区分]=1 THEN -1 ELSE 1 END AS [伝票符号]
,[HF].[MST_消費税計算区分] AS [税出力区分]
,[V_HF].[店舗伝票金額_外税対象] AS [外税対象金額]
,[V_HF].[伝票金額_内税込] AS 伝票金額
,CASE WHEN [M_発注基本].[納品先使用フラグ] = 1 THEN [M_納品先].[納品先CD] ELSE '' END AS [納品先CD]
,CASE WHEN [M_発注基本].[納品先使用フラグ] = 1 THEN [HF].[MST_納品先名] ELSE '' END AS [納品先名称]
,CASE WHEN [M_発注基本].[納品先使用フラグ] = 1 THEN [HF].[MST_納品先住所] ELSE '' END AS [納品先住所]
,[MF].[摘要文言]
,CASE
    WHEN [MF].[消費税率区分] = 0
      THEN [HF].[消費税率_軽減]
    ELSE [HF].[消費税率]
 END AS [税率]
,ISNULL([MF].[出荷明細備考],'') AS [出荷明細備考]
,CASE
    WHEN [HF].[MST_消費税計算方法区分] = 1
      THEN '税抜単価'
    WHEN [HF].[MST_消費税計算方法区分] = 2
      THEN '税込単価'
   ELSE ''
 END AS [単価ラベル]
,[V_HF].[店舗伝票金額_税抜] AS [合計欄_税抜合計]
,[V_HF].[店舗伝票金額_消費税] AS [合計欄_消費税]
,[V_HF].[店舗伝票金額_税込] AS [合計欄_税込合計]
,[V_HF].[店舗伝票金額_旧税率_税抜] AS [合計欄_旧税率_税抜合計]
,[V_HF].[店舗伝票金額_旧税率_消費税] AS [合計欄_旧税率_消費税]
,[V_HF].[店舗伝票金額_旧税率_税込] AS [合計欄_旧税率_税込合計]
,[V_HF].[店舗伝票金額_旧税率_内税対象] + [V_HF].[店舗伝票金額_旧税率_外税対象] AS [合計欄_旧税率_内税込合計]
,[HF].[消費税率_軽減] AS [合計欄_軽減税率_税率値]
,[V_HF].[店舗伝票金額_軽減税率_税抜] AS [合計欄_軽減税率_税抜合計]
,[V_HF].[店舗伝票金額_軽減税率_消費税] AS [合計欄_軽減税率_消費税]
,[V_HF].[店舗伝票金額_軽減税率_税込] AS [合計欄_軽減税率_税込合計]
,[V_HF].[店舗伝票金額_軽減税率_内税対象] + [V_HF].[店舗伝票金額_軽減税率_外税対象] AS [合計欄_軽減税率_内税込合計]
,[HF].[消費税率] AS [合計欄_標準税率_税率値]
,[V_HF].[店舗伝票金額_標準税率_税抜] AS [合計欄_標準税率_税抜合計]
,[V_HF].[店舗伝票金額_標準税率_消費税] AS [合計欄_標準税率_消費税]
,[V_HF].[店舗伝票金額_標準税率_税込] AS [合計欄_標準税率_税込合計]
,[V_HF].[店舗伝票金額_標準税率_内税対象] + [V_HF].[店舗伝票金額_標準税率_外税対象] AS [合計欄_標準税率_内税込合計]
,[V_HF].[店舗伝票金額_非課税対象] AS [合計欄_非課税合計]
,[HF].[MST_消費税計算方法区分] AS [消費税計算方法区分]
,LEFT(dbo.fn_GetGetsudoHanni2([M_企業仕入先].[消費税計算方法切替月度],[M_企業仕入先].[締日],1), 10) AS [消費税計算方法切替日]
,[HF].[MST_適格請求書発行事業者番号] AS [適格請求書発行事業者番号]
,[HF].[返品元年月]
,[V_HF].[旧税率ﾌﾗｸﾞ]
,9999 AS [表示順用配送ﾙｰﾄCD]
,9999 AS [表示順用優先順位]
,[HF].[改訂番号]
 FROM [J_電子帳簿データHF_納品明細書_仕入先] AS HF WITH(NOLOCK)
 INNER JOIN [VJ_電子帳簿データHF_納品明細書_売上伝票] AS V_HF WITH(NOLOCK)
   ON  [HF].[企業CD] = [V_HF].[企業CD]
   AND [HF].[企業伝票番号] = [V_HF].[企業伝票番号]
 LEFT JOIN [J_電子帳簿データMF_納品明細書_仕入先] AS MF WITH(NOLOCK)
   ON  [HF].[企業CD] = [MF].[企業CD]
   AND [HF].[企業伝票番号] = [MF].[企業伝票番号]
 INNER JOIN [M_企業仕入先] WITH(NOLOCK)
   ON  [M_企業仕入先].[企業CD] = [HF].[企業CD]
   AND [M_企業仕入先].[仕入先CD] = [HF].[仕入先CD]
 LEFT JOIN [M_仕入先配送ﾊﾟﾀｰﾝ] WITH (NOLOCK)
   ON [HF].[企業CD] = [M_仕入先配送ﾊﾟﾀｰﾝ].[企業CD]
  AND [HF].[仕入先CD] = [M_仕入先配送ﾊﾟﾀｰﾝ].[仕入先CD]
  AND [V_HF].[配送ﾊﾟﾀｰﾝCD] = [M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD]
 LEFT JOIN [M_発注基本] WITH (NOLOCK)
   ON [HF].[企業CD] = [M_発注基本].[企業CD]
 LEFT JOIN [M_納品先部門関連付け] WITH (NOLOCK)
   ON [HF].[企業CD] = [M_納品先部門関連付け].[企業CD]
  AND [HF].[店舗CD] = [M_納品先部門関連付け].[店舗CD]
  AND [HF].[部門CD] = [M_納品先部門関連付け].[部門CD]
 LEFT JOIN [M_納品先] WITH (NOLOCK)
   ON [M_納品先部門関連付け].[企業CD] = [M_納品先].[企業CD]
  AND [M_納品先部門関連付け].[納品先CD] = [M_納品先].[納品先CD]
 WHERE [HF].[仕入先CD] = :shiiresakiCode
   AND [HF].[売上日] BETWEEN :targetDateFrom AND :targetDateTo
   AND [HF].[店舗CD] IN (:tenpoCode)
SQL;

        if ($hacchuKubun > 2) {
            //発注区分 > 2 (FAX,未参加)  の場合
            $search = [
                '0 AS [伝票判定区分]',
                '[MF].[摘要文言]',
                'VJ_電子帳簿データHF_納品明細書_売上伝票',
            ];
            $replace = [
                '1 AS [伝票判定区分]',
                ' "" AS [摘要文言]',
                'VJ_電子帳簿データHF_納品明細書_入出荷予定伝票',
            ];
            $sql = str_replace($search, $replace, $sql);
        }

        $aspitSession = $this->getAspitSession();

        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());
        $parameterInfoList->addStrValue('shiiresakiCode', $aspitSession->workComCode());

        //---------------------------------------------------------
        // ここまでがINSERT～SELECT～FROM～JOIN～WHERE句固定条件の部分
        // 残りの条件は後述
        //---------------------------------------------------------

        //--------------------
        // 売上日
        //--------------------
        if ($criteria['kigyo'] != "0") {
            $kigyoDao = new MKigyoDao($this->info);
            $itemKigyo = $kigyoDao->selectByKigyoCode($criteria['kigyo']);
        }
        switch ($criteria['searchConditions']) {
            case "1"://年度指定
                if ($criteria['kigyo'] != "0") {
                    //選択年度を年月日に変換し、対象期間を出す
                    $targetDateFromTo = $this->getNendoDateByNendo($criteria['targetYear_Y'], $itemKigyo['決算月'], $itemKigyo['決算日'], $itemKigyo['年度ﾌﾗｸﾞ'], $itemKigyo['月度ﾌﾗｸﾞ']);
                    $parameterInfoList->addStrValue('targetDateFrom', $targetDateFromTo['from']);
                    $parameterInfoList->addStrValue('targetDateTo', $targetDateFromTo['to']);
                } else {
                    $parameterInfoList->addStrValue('targetDateFrom', $criteria['targetYear_Y'] . '/00/00');
                    $parameterInfoList->addStrValue('targetDateTo', $criteria['targetYear_Y'] . '/99/99');
                }
                break;
            case "2"://月度指定
                if ($criteria['kigyo'] != "0") {
                    //選択月度から月度開始日・月度終了日を取得(開始・終了)し、対象期間を求める
                    $getsudoDate = $this->getGetsudoDate($criteria['targetGetsudo'], $itemKigyo['決算日'], $itemKigyo['月度ﾌﾗｸﾞ']);
                    $parameterInfoList->addStrValue('targetDateFrom', $getsudoDate['from']);
                    $parameterInfoList->addStrValue('targetDateTo', $getsudoDate['to']);
                } else {
                    $parameterInfoList->addStrValue('targetDateFrom', $criteria['targetGetsudo'] . '/00');
                    $parameterInfoList->addStrValue('targetDateTo', $criteria['targetGetsudo'] . '/99');
                }
                break;
            case "3"://日付範囲指定
                //選択日
                $parameterInfoList->addStrValue('targetDateFrom', $criteria['targetDateFrom']);
                $parameterInfoList->addStrValue('targetDateTo', $criteria['targetDateTo']);
                break;
        }

        //--------------------
        // 営業所
        //--------------------
        if ($criteria['eigyosho'] != "9999") {
            $sql .= ' AND [HF].[営業所CD] = :eigyoshoCode ';
            $parameterInfoList->addIntValue('eigyoshoCode', $criteria['eigyosho']);
        }

        //--------------------
        // 企業
        //--------------------
        if ($criteria['kigyo'] != "0") {
            $sql .= ' AND [HF].[企業CD] = :kigyoCode ';
            $kigyoCode = (int)floor($criteria['tenpo'] / 10000);//企業CD+店舗CD
            $parameterInfoList->addIntValue('kigyoCode', $kigyoCode);
        }

        //--------------------
        // 店舗
        //--------------------
        if (!is_array($criteria['tenpo']) || in_array('0', $criteria['tenpo'], true)) {
            //「全ての店舗」指定時
            $search = " AND [HF].[店舗CD] IN (:tenpoCode)";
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
            $sql .= ' AND [HF].[科目CD] = :kamokuCode ';
            $parameterInfoList->addStrValue('kamokuCode', $criteria['kamoku']);
        }

        //--------------------
        // 出荷金額
        //--------------------
        if ($this->notEmpty($criteria['kingakuFrom'])) {
            $sql .= ' AND [HF].[伝票合計金額] >= :kingakuFrom';
            $parameterInfoList->addIntValue('kingakuFrom', $criteria['kingakuFrom']);
        }
        if ($this->notEmpty($criteria['kingakuTo'])) {
            $sql .= ' AND [HF].[伝票合計金額] <= :kingakuTo';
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
,[店舗CD]
,[店舗名]
,[部門CD]
,[部門名]
,[表示ﾌﾗｸﾞ]
,[控ﾌﾗｸﾞ]
,[ﾍﾟｰｼﾞ数]
,[伝票番号]
,[伝票区分]
,[伝票補足]
,[仕入先CD]
,[仕入先名]
,[営業所CD]
,[営業所名]
,[科目CD]
,[科目名称]
,[精算仕入日]
,[発注日]
,[仕入日]
,[行番号]
,[企業食材CD]
,[企業食材名]
,[業者食材CD]
,[業者食材名]
,[規格]
,[入数]
,[発注数量]
,[発注単位]
,[単位]
,[出荷数]
,[店舗単価]
,[店舗金額]
,[伝票発行区分]
,[税出力区分]
,[合計金額]
,[選択ﾌﾗｸﾞ]
,[初回登録ﾌﾗｸﾞ]
,[税率]
,[出荷明細備考]
,[単価ラベル]
,[適格請求書発行事業者番号]
,[返品元年月]
,[適格請求書_確認メッセージ]
,[旧税率ﾌﾗｸﾞ]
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
,[改訂番号]
)
SELECT
 :aspitId AS [SESSIONID]
,:createDateTime AS [作成日時]
,:serverName AS [サーバー名]
,[HF].[企業CD]
,[HF].[MST_企業名] AS [企業名]
,[HF].[店舗CD]
,[HF].[MST_店舗名] AS [店舗名]
,[HF].[部門CD]
,[HF].[MST_部門名] AS [部門名]
,1 AS [表示フラグ]
,0 AS [控ﾌﾗｸﾞ]
,0 AS [ページ数]
,[HF].[企業伝票番号] AS [伝票番号]
,[HF].[伝票区分]
,CASE WHEN [HF].[返品元年月] <> ''
   THEN '（返品元年月　' + LEFT([HF].[返品元年月], 4) + '年' + RIGHT([HF].[返品元年月], 2) + '月）'
   ELSE CASE WHEN [V_HF].[旧税率ﾌﾗｸﾞ] = 1
          THEN '（旧税率　' + FORMAT(CONVERT(datetime, [HF].[仕入日]), 'yyyy年MM月dd日') + '納品）'
          ELSE ''
        END
 END AS 伝票補足
,[HF].[仕入先CD]
,CASE :shiiresakiNameKubun
    WHEN 0 THEN [HF].[MST_仕入先名]
    WHEN 1 THEN [HF].[MST_仕入先略称]
 END AS [仕入先名]
,[HF].[営業所CD]
,[HF].[MST_営業所名] AS [営業所名]
,[HF].[科目CD]
,ISNULL([HF].[MST_科目名],'') AS [科目名称]
,[HF].[精算仕入日]
,[HF].[発注日]
,[HF].[仕入日]
,[MF].[行番号]
,[MF].[企業食材CD]
,[MF].[MST_企業食材名称] AS [企業食材名]
,[MF].[業者食材CD]
,[MF].[MST_業者食材名称] AS [業者食材名]
,[MF].[MST_規格] AS [規格]
,[MF].[MST_入数] AS [入数]
,[MF].[発注数量]
,[MF].[MST_発注単位] AS [発注単位]
,[MF].[MST_単価単位] AS [単位]
,[MF].[出荷数量] AS [出荷数]
,[MF].[店舗仕入単価] AS [店舗単価]
,[MF].[店舗仕入金額] AS [店舗金額]
,0 AS [伝票発行区分]
,[HF].[MST_消費税計算方法区分] AS [税出力区分]
,[HF].[店舗伝票合計金額] AS [合計金額]
,0 AS [選択ﾌﾗｸﾞ]
,1 AS [初回登録ﾌﾗｸﾞ]
,CASE
    WHEN [MF].[消費税率区分] = 0
      THEN [HF].[消費税率_軽減]
    ELSE [HF].[消費税率]
 END AS [税率]
,ISNULL([MF].[出荷明細備考],'') AS [出荷明細備考]
,CASE
    WHEN [HF].[MST_消費税計算方法区分] = 1
      THEN '税抜単価'
    WHEN [HF].[MST_消費税計算方法区分] = 2
      THEN '税込単価'
   ELSE ''
 END AS [単価ラベル]
,[HF].[MST_適格請求書発行事業者番号] AS [適格請求書発行事業者番号]
,[HF].[返品元年月]
,[HF].[MST_適格請求書_確認メッセージ] AS [適格請求書_確認メッセージ]
,[V_HF].[旧税率ﾌﾗｸﾞ]
,[V_HF].[店舗伝票金額_税抜] AS [合計欄_税抜合計]
,[V_HF].[店舗伝票金額_消費税] AS [合計欄_消費税]
,[V_HF].[店舗伝票金額_税込] AS [合計欄_税込合計]
,[V_HF].[店舗伝票金額_旧税率_税抜] AS [合計欄_旧税率_税抜合計]
,[V_HF].[店舗伝票金額_旧税率_消費税] AS [合計欄_旧税率_消費税]
,[V_HF].[店舗伝票金額_旧税率_税込] AS [合計欄_旧税率_税込合計]
,[V_HF].[店舗伝票金額_旧税率_内税対象] + [V_HF].[店舗伝票金額_旧税率_外税対象] AS [合計欄_旧税率_内税込合計]
,[HF].[消費税率_軽減] AS [合計欄_軽減税率_税率値]
,[V_HF].[店舗伝票金額_軽減税率_税抜] AS [合計欄_軽減税率_税抜合計]
,[V_HF].[店舗伝票金額_軽減税率_消費税] AS [合計欄_軽減税率_消費税]
,[V_HF].[店舗伝票金額_軽減税率_税込] AS [合計欄_軽減税率_税込合計]
,[V_HF].[店舗伝票金額_軽減税率_内税対象] + [V_HF].[店舗伝票金額_軽減税率_外税対象] AS [合計欄_軽減税率_内税込合計]
,[HF].[消費税率] AS [合計欄_標準税率_税率値]
,[V_HF].[店舗伝票金額_標準税率_税抜] AS [合計欄_標準税率_税抜合計]
,[V_HF].[店舗伝票金額_標準税率_消費税] AS [合計欄_標準税率_消費税]
,[V_HF].[店舗伝票金額_標準税率_税込] AS [合計欄_標準税率_税込合計]
,[V_HF].[店舗伝票金額_標準税率_内税対象] + [V_HF].[店舗伝票金額_標準税率_外税対象] AS [合計欄_標準税率_内税込合計]
,[V_HF].[店舗伝票金額_非課税対象] AS [合計欄_非課税合計]
,[HF].[MST_消費税計算方法区分] AS [消費税計算方法区分]
,LEFT(dbo.fn_GetGetsudoHanni2([M_企業仕入先].[消費税計算方法切替月度],[M_企業仕入先].[締日],1), 10) AS [消費税計算方法切替日]
,[HF].[改訂番号]
 FROM [S_電子帳簿データHF_納品明細書_企業] AS HF WITH(NOLOCK)
 INNER JOIN [VS_電子帳簿データHF_納品明細書_企業] AS V_HF WITH(NOLOCK)
   ON  [HF].[企業CD] = [V_HF].[企業CD]
   AND [HF].[企業伝票番号] = [V_HF].[企業伝票番号]
 LEFT JOIN [S_電子帳簿データMF_納品明細書_企業] AS MF WITH(NOLOCK)
   ON  [HF].[企業CD] = [MF].[企業CD]
   AND [HF].[企業伝票番号] = [MF].[企業伝票番号]
 INNER JOIN [M_企業仕入先] WITH(NOLOCK)
   ON  [M_企業仕入先].[企業CD] = [HF].[企業CD]
   AND [M_企業仕入先].[仕入先CD] = [HF].[仕入先CD]
 WHERE [HF].[企業CD] = :kigyoCode
   AND [HF].[精算仕入日] BETWEEN :targetDateFrom AND :targetDateTo
SQL;

        $aspitSession = $this->getAspitSession();

        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());
        $parameterInfoList->addStrValue('serverName', gethostname());
        $parameterInfoList->addIntValue('shiiresakiNameKubun', $criteria['shiiresakiNameKubun']);
        $parameterInfoList->addStrValue('kigyoCode', $aspitSession->workComCode());

        //---------------------------------------------------------
        // ここまでがINSERT～SELECT～FROM～JOIN～WHERE句固定条件の部分
        // 残りの条件は後述
        //---------------------------------------------------------

        //--------------------
        // 精算仕入日
        //--------------------
        $kigyoDao = new MKigyoDao($this->info);
        $itemKigyo = $kigyoDao->selectByKigyoCode($aspitSession->workComCode());
        switch ($criteria['searchConditions']) {
            case "1"://年度指定
                //選択年度を年月日に変換し、対象期間を出す
                $targetDateFromTo = $this->getNendoDateByNendo($criteria['targetYear_Y'], $itemKigyo['決算月'], $itemKigyo['決算日'], $itemKigyo['年度ﾌﾗｸﾞ'], $itemKigyo['月度ﾌﾗｸﾞ']);
                $parameterInfoList->addStrValue('targetDateFrom', $targetDateFromTo['from']);
                $parameterInfoList->addStrValue('targetDateTo', $targetDateFromTo['to']);
                break;
            case "2"://月度指定
                //選択月度から月度開始日・月度終了日を取得(開始・終了)し、対象期間を求める
                $getsudoDate = $this->getGetsudoDate($criteria['targetGetsudo'], $itemKigyo['決算日'], $itemKigyo['月度ﾌﾗｸﾞ']);
                $parameterInfoList->addStrValue('targetDateFrom', $getsudoDate['from']);
                $parameterInfoList->addStrValue('targetDateTo', $getsudoDate['to']);
                break;
            case "3"://日付範囲指定
                //選択日
                $parameterInfoList->addStrValue('targetDateFrom', $criteria['targetDateFrom']);
                $parameterInfoList->addStrValue('targetDateTo', $criteria['targetDateTo']);
                break;
        }

        //--------------------
        // 店舗
        //--------------------
        if ($criteria['tenpo'] != "0") {
            $sql .= ' AND [HF].[店舗CD] = :tenpoCode ';
            $tenpoCode = $criteria['tenpo'] % 10000;//企業CD+店舗CD
            $parameterInfoList->addIntValue('tenpoCode', $tenpoCode);
        }

        //--------------------
        // 仕入先
        //--------------------
        if ($criteria['shiiresaki'] != "0") {
            $sql .= ' AND [HF].[仕入先CD] = :shiiresakiCode ';
            $parameterInfoList->addStrValue('shiiresakiCode', $criteria['shiiresaki']);
        }

        //--------------------
        // 仕入金額
        //--------------------
        if ($this->notEmpty($criteria['kingakuFrom'])) {
            $sql .= ' AND [HF].[伝票合計金額] >= :kingakuFrom';
            $parameterInfoList->addIntValue('kingakuFrom', $criteria['kingakuFrom']);
        }
        if ($this->notEmpty($criteria['kingakuTo'])) {
            $sql .= ' AND [HF].[伝票合計金額] <= :kingakuTo';
            $parameterInfoList->addIntValue('kingakuTo', $criteria['kingakuTo']);
        }

        //--------------------
        // 伝票番号
        //--------------------

        $denpyoNoList = [];
        switch ($criteria['denpyoNoMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($criteria['denpyoNoFrom'])) {
                    $sql .= ' AND [HF].[企業伝票番号] = :denpyoNoFrom';
                    $parameterInfoList->addIntValue('denpyoNoFrom', $criteria['denpyoNoFrom']);
                }
                break;
            case CodeMethod::MULTIPLE:
                if ($this->notEmpty($criteria['denpyoNoList'])) {
                    $denpyoNoList = explode("\n", str_replace("\r\n", "\n", $criteria['denpyoNoList']));
                }
                if ($denpyoNoList) {
                    $parameterList = [];
                    for ($idx = 0; $idx < count($denpyoNoList); $idx++) {
                        $parameter = 'denpyoNo_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                        $parameterList[] = ':' . $parameter;
                        $parameterInfoList->addIntValue($parameter, $denpyoNoList[$idx]);
                    }
                    $sql .= ' AND [HF].[企業伝票番号] IN (' . implode(',', $parameterList) . ')';
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($criteria['denpyoNoFrom'])) {
                    $sql .= ' AND [HF].[企業伝票番号] >= :denpyoNoFrom';
                    $parameterInfoList->addIntValue('denpyoNoFrom', $criteria['denpyoNoFrom']);
                }
                if ($this->notEmpty($criteria['denpyoNoTo'])) {
                    $sql .= ' AND [HF].[企業伝票番号] <= :denpyoNoTo';
                    $parameterInfoList->addIntValue('denpyoNoTo', $criteria['denpyoNoTo']);
                }
                break;
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        return $stmt->executeSql();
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

        //科目計出力がONの場合、科目計データ登録
        if ($requestData['outputCondition_subject']) {
            //空行データを登録
            $this->insertEmptyData($createDateTime, $requestData, true);
            //科目計データ登録
            $this->insertKamokuData($createDateTime, $requestData);
        }

        //総計出力がONの場合、総計データ登録
        if ($requestData['outputCondition_Total']) {
            //空行データを登録
            $this->insertEmptyData($createDateTime, $requestData, false);
            //税率別計データを登録
            $this->insertTaxRateData($createDateTime, $requestData);
            //総計データを登録
            $this->insertTotalData($createDateTime, $requestData);
        }

        //改ページキーを取得し、ページ数をセット
        $this->updatePageNum($createDateTime, $requestData);

        //科目計出力がONの場合、科目計レコードの行番号をセット
        if ($requestData['outputCondition_subject']) {
            $this->updateKamokuLineNumber($createDateTime);
        }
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
,[伝票番号]
,MAX([行番号]) AS 最終行
FROM
 [SVJ_納品明細書k] WITH (NOLOCK)
WHERE [作成日時] = :createDateTime
  AND [SESSIONID] = :aspitId
  AND [選択ﾌﾗｸﾞ] = 1
  AND [表示ﾌﾗｸﾞ] = 1
GROUP BY
 [企業CD]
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
,[部門名]
,[表示ﾌﾗｸﾞ]
,[控ﾌﾗｸﾞ]
,[ﾍﾟｰｼﾞ数]
,[伝票番号]
,[伝票区分]
,[伝票補足]
,[仕入先CD]
,[仕入先名]
,[営業所CD]
,[営業所名]
,[科目CD]
,[科目名称]
,[精算仕入日]
,[発注日]
,[仕入日]
,[行番号]
,[伝票発行区分]
,[税出力区分]
,[合計金額]
,[選択ﾌﾗｸﾞ]
,[初回登録ﾌﾗｸﾞ]
,[単価ラベル]
,[適格請求書発行事業者番号]
,[返品元年月]
,[適格請求書_確認メッセージ]
,[旧税率ﾌﾗｸﾞ]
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
,[部門名]
,1 AS [表示ﾌﾗｸﾞ]
,0 AS [控ﾌﾗｸﾞ]
,0 AS [ﾍﾟｰｼﾞ数]
,[伝票番号]
,[伝票区分]
,[伝票補足]
,[仕入先CD]
,[仕入先名]
,[営業所CD]
,[営業所名]
,[科目CD]
,[科目名称]
,[精算仕入日]
,[発注日]
,[仕入日]
,:lineNum AS [行番号]
,[伝票発行区分]
,[税出力区分]
,[合計金額]
,1 AS [選択ﾌﾗｸﾞ]
,0 AS [初回登録ﾌﾗｸﾞ]
,[単価ラベル]
,[適格請求書発行事業者番号]
,[返品元年月]
,[適格請求書_確認メッセージ]
,[旧税率ﾌﾗｸﾞ]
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
FROM [SVJ_納品明細書k] WITH(NOLOCK)
WHERE [SESSIONID] = :aspitId
  AND [作成日時] = :createDateTime
  AND [企業CD] = :kigyoCode
  AND [伝票番号] = :denpyoNo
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
                    $stmt->bindStrValue('lineNum', $xLineNum);
                    $stmt->bindStrValue('createDateTime', $createDateTime);
                    $stmt->bindStrValue('aspitId', $this->getAspitID());
                    $stmt->bindIntValue('kigyoCode', $data['企業CD']);
                    $stmt->bindIntValue('denpyoNo', $data['企業伝票番号']);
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
,[部門名]
,[表示ﾌﾗｸﾞ]
,[控ﾌﾗｸﾞ]
,[ﾍﾟｰｼﾞ数]
,[伝票番号]
,[伝票区分]
,[伝票補足]
,[仕入先CD]
,[仕入先名]
,[営業所CD]
,[営業所名]
,[科目CD]
,[科目名称]
,[精算仕入日]
,[発注日]
,[仕入日]
,[行番号]
,[伝票発行区分]
,[税出力区分]
,[合計金額]
,[選択ﾌﾗｸﾞ]
,[初回登録ﾌﾗｸﾞ]
,[単価ラベル]
,[適格請求書発行事業者番号]
,[返品元年月]
,[適格請求書_確認メッセージ]
,[旧税率ﾌﾗｸﾞ]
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
,[部門名]
,0 AS [表示ﾌﾗｸﾞ]
,0 AS [控ﾌﾗｸﾞ]
,0 AS [ﾍﾟｰｼﾞ数]
,[伝票番号]
,[伝票区分]
,[伝票補足]
,[仕入先CD]
,[仕入先名]
,[営業所CD]
,[営業所名]
,[科目CD]
,[科目名称]
,[精算仕入日]
,[発注日]
,[仕入日]
,0 AS [行番号]
,[伝票発行区分]
,[税出力区分]
,[合計金額]
,1 AS [選択ﾌﾗｸﾞ]
,0 AS [初回登録ﾌﾗｸﾞ]
,[単価ラベル]
,[適格請求書発行事業者番号]
,[返品元年月]
,[適格請求書_確認メッセージ]
,[旧税率ﾌﾗｸﾞ]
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
FROM [SVJ_納品明細書k] WITH(NOLOCK)
WHERE [SESSIONID] = :aspitId
  AND [作成日時] = :createDateTime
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
     * @param bool   $isKamokuFlg    表示ﾌﾗｸﾞ(True:科目計前, false:総計前)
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
,[部門名]
,[表示ﾌﾗｸﾞ]
,[控ﾌﾗｸﾞ]
,[ﾍﾟｰｼﾞ数]
,[伝票番号]
,[仕入先CD]
,[仕入先名]
,[営業所CD]
,[営業所名]
,[科目CD]
,[精算仕入日]
,[発注日]
,[仕入日]
,[行番号]
,[選択ﾌﾗｸﾞ]
,[初回登録ﾌﾗｸﾞ]
,[単価ラベル]
,[適格請求書発行事業者番号]
,[適格請求書_確認メッセージ]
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
,[部門名]
,:displayFlag  AS [表示ﾌﾗｸﾞ]
,0 AS [控ﾌﾗｸﾞ]
,0 AS [ﾍﾟｰｼﾞ数]
,99999999 As [伝票番号]
,[仕入先CD]
,[仕入先名]
,[営業所CD]
,[営業所名]
,0 AS [科目CD]
,[精算仕入日]
,[発注日]
,[仕入日]
,0 AS [行番号]
,1 AS [選択ﾌﾗｸﾞ]
,0 AS [初回登録ﾌﾗｸﾞ]
,[単価ラベル]
,[適格請求書発行事業者番号]
,[適格請求書_確認メッセージ]
FROM [SVJ_納品明細書k] WITH(NOLOCK)
WHERE [SESSIONID] = :createDateTime
  AND [作成日時] = :aspitId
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
,[部門名]
,[仕入先CD]
,[仕入先名]
,[営業所CD]
,[営業所名]
,[精算仕入日]
,[発注日]
,[仕入日]
,[単価ラベル]
,[適格請求書発行事業者番号]
,[適格請求書_確認メッセージ]
SQL;

        if ($requestData['previewType'] != "2") {
            //選択データ出力押下以外の場合
            $sql = str_replace('AND [選択ﾌﾗｸﾞ] = 1', '', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('displayFlag', $isKamokuFlg ? 2 : 3);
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
,[部門名]
,[表示ﾌﾗｸﾞ]
,[控ﾌﾗｸﾞ]
,[ﾍﾟｰｼﾞ数]
,[伝票番号]
,[仕入先CD]
,[仕入先名]
,[営業所CD]
,[営業所名]
,[科目CD]
,[科目名称]
,[精算仕入日]
,[発注日]
,[仕入日]
,[行番号]
,[合計金額]
,[選択ﾌﾗｸﾞ]
,[初回登録ﾌﾗｸﾞ]
,[単価ラベル]
,[適格請求書発行事業者番号]
,[適格請求書_確認メッセージ]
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
,[部門名]
,3 AS [表示ﾌﾗｸﾞ]
,0 AS [控ﾌﾗｸﾞ]
,0 AS [ﾍﾟｰｼﾞ数]
,99999999 AS [伝票番号]
,[仕入先CD]
,[仕入先名]
,[営業所CD]
,[営業所名]
,[科目CD]
,[科目名称]
,[精算仕入日]
,[発注日]
,[仕入日]
,0 AS [行番号]
,SUM([合計金額]) AS [合計金額]
,1 AS [選択ﾌﾗｸﾞ]
,0 AS [初回登録ﾌﾗｸﾞ]
,[単価ラベル]
,[適格請求書発行事業者番号]
,[適格請求書_確認メッセージ]
FROM [SVJ_納品明細書k] WITH(NOLOCK)
WHERE [SESSIONID] = :createDateTime
  AND [作成日時] = :aspitId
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
,[部門名]
,[仕入先CD]
,[仕入先名]
,[営業所CD]
,[営業所名]
,[科目CD]
,[科目名称]
,[精算仕入日]
,[発注日]
,[仕入日]
,[単価ラベル]
,[適格請求書発行事業者番号]
,[適格請求書_確認メッセージ]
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
 ,REPLACE(CONVERT(varchar,[合計欄_軽減税率_税率値]) + '%対象', '.00', '') AS [合計欄_軽減税率_税率値ﾗﾍﾞﾙ]
 ,SUM([合計欄_軽減税率_消費税]) AS [合計欄_軽減税率_消費税]
 ,SUM([合計欄_軽減税率_税抜合計]) AS [合計欄_軽減税率_税抜合計]
 ,REPLACE(CONVERT(varchar,[合計欄_標準税率_税率値]) + '%対象', '.00', '') AS [合計欄_標準税率_税率値ﾗﾍﾞﾙ]
 ,SUM([合計欄_標準税率_消費税]) AS [合計欄_標準税率_消費税]
 ,SUM([合計欄_標準税率_税抜合計]) AS [合計欄_標準税率_税抜合計]
 ,'非課税対象' AS [非課税対象ﾗﾍﾞﾙ]
 ,0 AS [合計欄_非課税_消費税]
 ,SUM([合計欄_非課税合計]) AS [合計欄_非課税合計]
 ,[企業CD]
 ,[店舗CD]
 ,[部門CD]
 ,[仕入先CD]
 ,[営業所CD]
 ,[仕入日]
 ,[精算仕入日]
 ,[発注日]
 ,[税出力区分]
FROM [SVJ_納品明細書k] WITH(NOLOCK)
WHERE [SESSIONID] = :createDateTime
  AND [作成日時] = :aspitId
  AND [選択ﾌﾗｸﾞ] = 1
  AND [表示ﾌﾗｸﾞ] = 1
  AND [行番号] = 1
GROUP BY
 [企業CD]
,[店舗CD]
,[部門CD]
,[仕入先CD]
,[営業所CD]
,[仕入日]
,[精算仕入日]
,[発注日]
,[合計欄_軽減税率_税率値]
,[合計欄_標準税率_税率値]
,[税出力区分]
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

            if ($row['税出力区分'] == "1") {
                //税出力区分=1(伝票単位)の場合
                //登録用データ作成（縦持ち）
                $tmpDataList = [];
                if ($row['合計欄_旧税率_税抜合計']) {
                    $tmpDataList[] = [
                        'label' => $row['旧税率対象ﾗﾍﾞﾙ'],
                        'rate'  => $row['合計欄_旧税率_消費税'],
                        'sum'   => $row['合計欄_旧税率_税抜合計'],
                    ];
                }
                if ($row['合計欄_軽減税率_税抜合計']) {
                    $tmpDataList[] = [
                        'label' => $row['合計欄_軽減税率_税率値ﾗﾍﾞﾙ'],
                        'rate'  => $row['合計欄_軽減税率_消費税'],
                        'sum'   => $row['合計欄_軽減税率_税抜合計'],
                    ];
                }
                if ($row['合計欄_標準税率_税抜合計']) {
                    $tmpDataList[] = [
                        'label' => $row['合計欄_標準税率_税率値ﾗﾍﾞﾙ'],
                        'rate'  => $row['合計欄_標準税率_消費税'],
                        'sum'   => $row['合計欄_標準税率_税抜合計'],
                    ];
                }
                if ($row['合計欄_非課税合計']) {
                    $tmpDataList[] = [
                        'label' => $row['非課税対象ﾗﾍﾞﾙ'],
                        'rate'  => $row['合計欄_非課税_消費税'],
                        'sum'   => $row['合計欄_非課税合計'],
                    ];
                }
                //税種別合計情報が3件未満の場合は税率別計1のみ登録なので、登録用データを最大２件の横持ちに組み換え
                $dataList = [];
                foreach ($tmpDataList as $tmpIdx => $tmpData) {
                    if ($tmpIdx % 2 === 0) {
                        $dataList[] = [
                            'displayFlag'   => ($tmpIdx === 0 ? 5 : 6),
                            'labelTaxRate1' => $tmpData['label'],
                            'taxRate1'      => $tmpData['rate'],
                            'sumTaxRate1'   => $tmpData['sum'],
                            'labelTaxRate2' => '',
                            'taxRate2'      => 0,
                            'sumTaxRate2'   => 0,
                        ];
                    } else {
                        $dataList[intdiv($tmpIdx, 2)] = [
                            'labelTaxRate2' => $tmpData['label'],
                            'taxRate2'      => $tmpData['rate'],
                            'sumTaxRate2'   => $tmpData['sum'],
                        ];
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
,[部門名]
,[表示ﾌﾗｸﾞ]
,[控ﾌﾗｸﾞ]
,[ﾍﾟｰｼﾞ数]
,[伝票番号]
,[仕入先CD]
,[仕入先名]
,[営業所CD]
,[営業所名]
,[科目CD]
,[精算仕入日]
,[発注日]
,[仕入日]
,[行番号]
,[選択ﾌﾗｸﾞ]
,[初回登録ﾌﾗｸﾞ]
,[ラベル用_税率1]
,[消費税_税率1]
,[合計金額_税率1]
,[ラベル用_税率2]
,[消費税_税率2]
,[合計金額_税率2]
,[単価ラベル]
,[適格請求書発行事業者番号]
,[適格請求書_確認メッセージ]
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
,[部門名]
,:displayFlag AS [表示ﾌﾗｸﾞ]
,0 AS [控ﾌﾗｸﾞ]
,0 AS [ﾍﾟｰｼﾞ数]
,99999999
,[仕入先CD]
,[仕入先名]
,[営業所CD]
,[営業所名]
,0 AS [科目CD]
,[精算仕入日]
,[発注日]
,[仕入日]
,0 AS [行番号]
,1 AS [選択ﾌﾗｸﾞ]
,0 AS [初回登録ﾌﾗｸﾞ]
,:labelTaxRate1 AS [ラベル用_税率1]
,:taxRate1 AS [消費税_税率1]
,:sumTaxRate1 AS [合計金額_税率1]
,:labelTaxRate2 AS [ラベル用_税率2]
,:taxRate2 AS [消費税_税率2]
,:sumTaxRate2 AS [合計金額_税率2]
,[単価ラベル]
,[適格請求書発行事業者番号]
,[適格請求書_確認メッセージ]
FROM [SVJ_納品明細書k] WITH(NOLOCK)
WHERE [SESSIONID] = :createDateTime
  AND [作成日時] = :aspitId
  AND [選択ﾌﾗｸﾞ] = 1
  AND [表示ﾌﾗｸﾞ] = 1
  AND [行番号] = 1
  AND [企業CD] = :kigyoCode
  AND [店舗CD] = :tenpoCode
  AND [部門CD] = :bumonCode
  AND [仕入先CD] = :shiiresakiCode
  AND [営業所CD] = :eigyoshoCode
  AND [精算仕入日] = :seisanShiireDate
  AND [発注日] = :hacchuDate
  AND [仕入日] = :shiireDate
GROUP BY
 [SESSIONID]
,[作成日時]
,[サーバー名]
,[企業CD]
,[企業名]
,[店舗CD]
,[店舗名]
,[部門CD]
,[部門名]
,[仕入先CD]
,[仕入先名]
,[営業所CD]
,[営業所名]
,[精算仕入日]
,[発注日]
,[仕入日]
,[単価ラベル]
,[適格請求書発行事業者番号]
,[適格請求書_確認メッセージ]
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
,[部門名]
,[表示ﾌﾗｸﾞ]
,[控ﾌﾗｸﾞ]
,[ﾍﾟｰｼﾞ数]
,[伝票番号]
,[仕入先CD]
,[仕入先名]
,[営業所CD]
,[営業所名]
,[科目CD]
,[精算仕入日]
,[発注日]
,[仕入日]
,[行番号]
,[税出力区分]
,[選択ﾌﾗｸﾞ]
,[初回登録ﾌﾗｸﾞ]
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
,[単価ラベル]
,[適格請求書発行事業者番号]
,[適格請求書_確認メッセージ]
,[合計金額]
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
,[部門名]
,7 AS [表示ﾌﾗｸﾞ]
,0 AS [控ﾌﾗｸﾞ]
,0 AS [ﾍﾟｰｼﾞ数]
,99999999 AS [伝票番号]
,[仕入先CD]
,[仕入先名]
,[営業所CD]
,[営業所名]
,0 AS [科目CD]
,[精算仕入日]
,[発注日]
,[仕入日]
,0 AS [行番号]
,[税出力区分]
,1 AS [選択ﾌﾗｸ]
,0 AS [初回登録ﾌﾗｸﾞ]
,SUM([合計欄_税抜合計])
,SUM([合計欄_消費税])
,SUM([合計欄_税込合計])
,SUM([合計欄_旧税率_税抜合計])
,SUM([合計欄_旧税率_消費税])
,SUM([合計欄_旧税率_税込合計])
,SUM([合計欄_旧税率_内税込合計])
,MAX([合計欄_軽減税率_税率値])
,SUM([合計欄_軽減税率_税抜合計])
,SUM([合計欄_軽減税率_消費税])
,SUM([合計欄_軽減税率_税込合計])
,SUM([合計欄_軽減税率_内税込合計])
,MAX([合計欄_標準税率_税率値])
,SUM([合計欄_標準税率_税抜合計])
,SUM([合計欄_標準税率_消費税])
,SUM([合計欄_標準税率_税込合計])
,SUM([合計欄_標準税率_内税込合計])
,SUM([合計欄_非課税合計])
,[単価ラベル]
,[適格請求書発行事業者番号]
,[適格請求書_確認メッセージ]
,SUM([合計金額])
FROM [SVJ_納品明細書k] WITH(NOLOCK)
WHERE [SESSIONID] = :createDateTime
  AND [作成日時] = :aspitId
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
,[部門名]
,[仕入先CD]
,[仕入先名]
,[営業所CD]
,[営業所名]
,[精算仕入日]
,[発注日]
,[仕入日]
,[税出力区分]
,[単価ラベル]
,[適格請求書発行事業者番号]
,[適格請求書_確認メッセージ]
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
 [企業CD]
,[店舗CD]
,[部門CD]
,[仕入先CD]
,[営業所CD]
,[精算仕入日]
,[発注日]
,[仕入日]
,[伝票番号]
FROM [SVJ_納品明細書k] WITH (NOLOCK)
WHERE [作成日時] = :createDateTime
  AND [SESSIONID] = :aspitId
  AND [選択ﾌﾗｸﾞ] = 1
GROUP BY
 [企業CD]
,[店舗CD]
,[部門CD]
,[仕入先CD]
,[営業所CD]
,[精算仕入日]
,[発注日]
,[仕入日]
,[伝票番号]
ORDER BY
 [企業CD]
,[店舗CD]
,[部門CD]
,[仕入先CD]
,[営業所CD]
,[精算仕入日]
,[発注日]
,[仕入日]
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
        //複数項目取得
        $meisaiData = $stmt->selectArrayData();

        //伝票ごとのループ
        $keyArray = [];
        $page = 1;
        $denpyoCnt = 0;
        foreach ($meisaiData as $row) {
            if ($keyArray) {
                //前回改ページキーと一致しない値があるか判定
                $diffKeyArray = array_diff_key($row, $keyArray);
                foreach ($diffKeyArray as $diffKey => $diffValue) {
                    //改ページキーと一致しない値がある
                    $page = $page + 2;
                    $denpyoCnt = 0;
                    //改ページキーをリセット
                    $keyArray[$diffKey] = $diffValue;
                }
            } else {
                //初回は、改ページキーを登録
                $keyArray = $row;
            }
            $denpyoCnt++;

            //伝票数が4を超えている場合改ページ
            if ($denpyoCnt > 4) {
                $page = $page + 2;
                $denpyoCnt = 1;
                //改ページキーをリセット
                $keyArray = $row;
            }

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
  AND [仕入先CD] = :shiiresakiCode
  AND [営業所CD] = :eigyoshoCode
  AND [精算仕入日] = :seisanShiireDate
  AND [発注日] = :hacchuDate
  AND [仕入日] = :shiireDate
  AND [伝票番号] = :denpyoNo
SQL;

            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('page', $page);
            $stmt->bindStrValue('createDateTime', $createDateTime);
            $stmt->bindStrValue('aspitId', $this->getAspitID());
            $stmt->bindIntValue('kigyoCode', $row['企業CD']);
            $stmt->bindIntValue('tenpoCode', $row['店舗CD']);
            $stmt->bindIntValue('bumonCode', $row['部門CD']);
            $stmt->bindIntValue('shiiresakiCode', $row['仕入先CD']);
            $stmt->bindIntValue('eigyoshoCode', $row['営業所CD']);
            $stmt->bindStrValue('seisanShiireDate', $row['精算仕入日']);
            $stmt->bindStrValue('hacchuDate', $row['発注日']);
            $stmt->bindStrValue('shiireDate', $row['仕入日']);
            $stmt->bindIntValue('denpyoNo', $row['伝票番号']);
            //SQL実行
            $stmt->executeSql();
        }

    }

    /**
     * 各種合計データの登録処理。(科目計レコードの行番号をセット)
     *
     * @param string $createDateTime ワークテーブルの[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateKamokuLineNumber(string $createDateTime)
    {
        //改ページキーを取得
        //SQL構築
        $sql = <<<SQL
SELECT
 [ﾍﾟｰｼﾞ数]
,MIN([科目CD]) AS [科目CD]
FROM [SVJ_納品明細書k] WITH (NOLOCK)
WHERE [作成日時] = :createDateTime
  AND [SESSIONID] = :aspitId
  AND [表示ﾌﾗｸﾞ] = 3
GROUP BY [ﾍﾟｰｼﾞ数]
ORDER BY [ﾍﾟｰｼﾞ数]
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //複数項目取得
        $meisaiData = $stmt->selectArrayData();

        //ﾍﾟｰｼﾞ数のループ
        for ($xIdx = 0; $xIdx <= count($meisaiData) - 1; $xIdx++) {

            //SQL構築
            $sql = <<<SQL
UPDATE [SVJ_納品明細書k]
SET 行番号 = 1
FROM [SVJ_納品明細書k] WITH(NOLOCK)
WHERE [作成日時] = :createDateTime
  AND [SESSIONID] = :aspitId
  AND [表示ﾌﾗｸﾞ] = 3   --科目計
  AND [ﾍﾟｰｼﾞ数] = :page
  AND [科目CD] <> :kamokuCode
SQL;

            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('createDateTime', $createDateTime);
            $stmt->bindStrValue('aspitId', $this->getAspitID());
            $stmt->bindIntValue('page', $meisaiData[$xIdx]['ﾍﾟｰｼﾞ数']);
            $stmt->bindStrValue('kamokuCode', $meisaiData[$xIdx]['科目CD']);
            //SQL実行
            $stmt->executeSql();
        }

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
        $dao = new WBatchCriteriaDao($this->info);
        //オプション条件
        $optionCriteria = [
            'isShiiresaki' => 0,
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
        $criteria = '';

        if ($requestData['previewType'] == "1") {
            //1:伝票詳細履歴レイヤのプレビュー押下
            //・伝票番号
            $criteriaList[] = ['name' => '伝票番号', 'value' => $requestData['denpyoNo']];
            //・改訂番号
            $criteriaList[] = ['name' => '改訂番号', 'value' => $requestData['revisionNo']];
        } else {

            //・出力形式
            $criteria = $requestData['outputMethod'] == "0" ? '単票(6行明細)' : '一覧(6行明細×4伝票)';
            $criteriaList[] = ['name' => '出力形式', 'value' => $criteria];

            //・精算仕入日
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

            //・店舗名
            $criteria = $requestData['tenpo'] == "0" ? '全ての店舗' : $requestData['tenpoName'];
            $criteriaList[] = ['name' => '店舗名', 'value' => $criteria];

            //・店舗名
            $criteria = $requestData['shiiresaki'] == "0" ? '全ての店舗' : $requestData['shiiresakiName'];
            $criteriaList[] = ['name' => '仕入先名', 'value' => $criteria];

            //・仕入先名称種別
            $criteria = $requestData['shiireName'] == "0" ? '正式名称' : '略称';
            $criteriaList[] = ['name' => '仕入先名称種別', 'value' => $criteria];

            if ($requestData['outputMethod'] == "1") {
                //・表示条件
                if ($requestData['outputCondition_subject'] && $requestData['outputCondition_total']) {
                    $criteria = '科目計出力・総計出力';
                } elseif ($requestData['outputCondition_subject']) {
                    $criteria = '科目計出力';
                } else {
                    $criteria = '総計出力';
                }
                $criteriaList[] = ['name' => '表示条件', 'value' => $criteria];
            }

            //・伝票番号
            switch ($requestData['denpyoNoMethod']) {
                case CodeMethod::VALUE:
                    if ($this->notEmpty($requestData['denpyoNoFrom'])) {
                        $criteria = $requestData['denpyoNoFrom'] . '（値指定）';
                    } else {
                        $criteria = '指定無し';
                    }
                    break;
                case CodeMethod::MULTIPLE:
                    $denpyoNoList = [];
                    if ($this->notEmpty($requestData['denpyoNoList'])) {
                        $denpyoNoList = explode("\n", str_replace("\r\n", "\n", $requestData['denpyoNoList']));
                    }
                    if ($denpyoNoList) {
                        $count = count($denpyoNoList);
                        $criteria = $denpyoNoList[0];
                        if ($count > 1) {
                            $criteria .= ' 他' . ($count - 1) . '件';
                        }
                    } else {
                        $criteria = '指定無し';
                    }
                    break;
                case CodeMethod::RANGE:
                    if ($this->notEmpty($requestData['denpyoNoFrom'])) {
                        $criteria = $requestData['denpyoNoFrom'];
                        $criteria .= ' ～ ';
                        if ($this->notEmpty($requestData['denpyoNoTo'])) {
                            $criteria .= $requestData['denpyoNoTo'];
                        }
                    } else {
                        if ($this->notEmpty($requestData['denpyoNoTo'])) {
                            $criteria = ' ～ ' . $requestData['denpyoNoTo'];
                        } else {
                            $criteria = '指定無し';
                        }
                    }
                    break;
            }
            $criteriaList[] = ['name' => '伝票番号', 'value' => $criteria];

            //・仕入金額
            if ($this->notEmpty($requestData['kingakuFrom']) && $this->notEmpty($requestData['kingakuTo'])) {
                $criteria = $requestData['kingakuFrom'] . '～' . $requestData['kingakuTo'];

            } elseif ($this->notEmpty($requestData['kingakuFrom'])) {
                $criteria = $requestData['kingakuFrom'] . '～';
            } elseif ($this->notEmpty($requestData['kingakuTo'])) {
                $criteria = ' ～' . $requestData['kingakuTo'];
            } else {
                $criteria = '指定無し';
            }
            $criteriaList[] = ['name' => '仕入金額', 'value' => $criteria];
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
        $stmt->bindIntValue('workComType', $aspitSession->logonUserType());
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
            $sqlValueList[] = "(:shoriId_{$suffix}, :orderNumber_{$suffix}, CONVERT(varchar(20), :criteriaName_{$suffix}), CONVERT(varchar(100), :criteriaValue_{$suffix}))";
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
    /**
     * [L_電子帳簿納品明細書ログ] の取得処理。
     *
     *
     * @param string $fcmode   FCMode
     * @param int    $keepDays 表示日数
     * @return array [L_電子帳簿納品明細書ログ]の２次元配列
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPreviewLog(string $fcmode, int $keepDays): array
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT
 ログ.[処理ID]
,ログ.[作成日時]
,ログ.[実行ユーザID]
,ログ.[処理ステータス]
,ログ.[ファイル名]
,ログ.[保存先ファイルパス]
 FROM [L_電子帳簿納品明細書ログ] AS ログ WITH(NOLOCK)
 WHERE ログ.[作成日時] >= CONVERT(VARCHAR, DATEADD(DAY, -1 * :keepDays, GETDATE()), 111)
 AND ログ.[ComType] = :logonUserType
 AND ログ.[WkComCD] = :workComCode
 AND ログ.[WkBrcCD] = :workBrcCode
 AND ログ.[実行ユーザID] = :logonUserId
 ORDER BY ログ.[作成日時] DESC
SQL;
        if ($aspitSession->logonUserType() === UserType::ASPIT) {
            //管理者ユーザは一般ユーザの履歴を参照可能
            $sql = str_replace('AND ログ.[ComType] = :logonUserType', '', $sql);
        }
        if ($fcmode !== FcMode::SVR) {
            //ユーザ単位で履歴参照範囲を絞るのはSVRだけ
            $sql = str_replace('AND ログ.[実行ユーザID] = :logonUserId', '', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('keepDays', $keepDays);
        if ($aspitSession->logonUserType() !== UserType::ASPIT) {
            $stmt->bindIntValue('logonUserType', $aspitSession->logonUserType());
        }
        $stmt->bindIntValue('workComCode', $aspitSession->workComCode());
        $stmt->bindIntValue('workBrcCode', $aspitSession->workBrcCode());
        if ($fcmode === FcMode::SVR) {
            $stmt->bindStrValue('logonUserId', $aspitSession->logonUserId());
        }
        //２次元配列取得用
        return $stmt->selectArrayData();
    }

    /**
     * [L_電子帳簿納品明細書ログ_検索条件] の取得処理（プレビュー実行履歴の検索条件の取得）。
     *
     *
     *
     * @param string $fcmode   FCMode
     * @param int    $keepDays 表示日数
     * @return array ３次元配列（ [ 処理ID =>[L_電子帳簿納品明細書ログ_検索条件]の２次元配列 ] という構造）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPreviewCriteria(string $fcmode, int $keepDays): array
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT
 [処理ID]
,[表示順]
,[検索条件名]
,[検索条件値]
 FROM [L_電子帳簿納品明細書ログ_検索条件] WITH(NOLOCK)
 WHERE EXISTS
(SELECT * FROM [L_電子帳簿納品明細書ログ] AS ログ WITH(NOLOCK)
 WHERE ログ.[処理ID] = [L_電子帳簿納品明細書ログ_検索条件].[処理ID]
 AND ログ.[作成日時] >= CONVERT(VARCHAR, DATEADD(DAY, -1 * :keepDays, GETDATE()), 111)
 AND ログ.[ComType] = :logonUserType
 AND ログ.[WkComCD] = :workComCode
 AND ログ.[WkBrcCD] = :workBrcCode
 AND ログ.[実行ユーザID] = :logonUserId
)
 ORDER BY
 [処理ID] DESC
,[表示順]
SQL;
        if ($aspitSession->logonUserType() === UserType::ASPIT) {
            //管理者ユーザは一般ユーザの履歴を参照可能
            $sql = str_replace('AND ログ.[ComType] = :logonUserType', '', $sql);
        }
        if ($fcmode !== FcMode::SVR) {
            $sql = str_replace('AND ログ.[実行ユーザID] = :logonUserId', '', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('keepDays', $keepDays);
        if ($aspitSession->logonUserType() !== UserType::ASPIT) {
            $stmt->bindIntValue('logonUserType', $aspitSession->logonUserType());
        }
        $stmt->bindIntValue('workComCode', $aspitSession->workComCode());
        $stmt->bindIntValue('workBrcCode', $aspitSession->workBrcCode());
        if ($fcmode === FcMode::SVR) {
            $stmt->bindStrValue('logonUserId', $aspitSession->logonUserId());
        }
        //２次元配列取得用
        $list = $stmt->selectArrayData();

        //処理IDをキーとした３次元配列にする
        $resultList = [];
        foreach ($list as $item) {
            $resultList[$item['処理ID']][] = $item;
        }
        return $resultList;
    }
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
