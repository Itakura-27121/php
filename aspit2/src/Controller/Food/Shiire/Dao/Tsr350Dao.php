<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Shiire\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\Food\MControlDao;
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
use App\Controller\Food\Api\Dao\SelectboxKigyoDao;
use App\Controller\Food\Api\Dao\SelectboxShiiresakiDao;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;


/**
 * 「訂正伝票・削除履歴画面」画面のDAOクラス。
 *
 *
 * @category DataAccessObject
 * @version  Rev 24.11.22 V2A9-868 納品明細書の改正電子帳簿保存法対応（s-1257） 新規作成 by 山下
 */
class Tsr350Dao extends BaseAspitFoodDao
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
     * 軽減税率開始日取得処理。
     *
     * @return string 軽減税率開始日
     * @throws AspitException DBエラー発生時
     */
    public function selectTaxRateStartDate(): string
    {
        $dao = new MControlDao($this->info);
        return $dao->selectData()['軽減税率開始日'];
    }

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
     * 企業修正リストの存在チェック処理。
     *
     *
     * @return bool レコード有無
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistKigyoReviseList(): bool
    {
        //SQL構築
        $sql = <<<SQL
 SELECT
    *
 FROM
     [M_企業修正]
 WHERE
     [企業CD] = :kigyoCode
SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        //数値型単一項目取得
        return $stmt->selectExistData();
    }

    /**
     * 店舗リストの存在チェック処理。
     *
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

    /**
     * 仕入先リストの存在チェック処理。
     *
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistShiiresakiList(array $criteria): bool
    {
        $dao = new SelectboxShiiresakiDao($this->info);
        return $dao->selectExistList($criteria);
    }

    /**
     * 電子帳簿利用区分_納品明細書を利用する企業かチェック処理。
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
     [M_企業修正]
 WHERE
     [企業CD] = :kigyoCode
SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        //数値型単一項目取得
        return $stmt->selectCaluculateFirst();
    }

    /**
     * 企業ユーザでは使用しない。
     *
     * @return bool 仕入先ユーザでは営業所無しユーザ全営業所操作フラグの有無
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistAllEigyoshoControl(): bool
    {
        throw new AspitDatabaseUnexpectedException();
    }

    /**
     * 企業ユーザでは使用しない
     *
     * @return bool 仕入先ユーザでは発注グループ利用企業仕入先有無
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistHacchuGroup(): bool
    {
        throw new AspitDatabaseUnexpectedException();
    }

    /**
     * 科目リストの存在チェック処理。
     *
     * 仕入先用のため、Tsr350Daoでは使用しない
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistKamokuList(array $criteria): bool
    {
        //Tsr350Daoでは使用しない
        throw new AspitDatabaseUnexpectedException();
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
     * @throws AspitNoRecordException レコードなし時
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
DELETE FROM [W_納品明細書_企業]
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
     * @throws AspitNoRecordException レコードなし時
     */
    private function insertMeisaiWorkByCriteria(string $createDateTime, array $criteria): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [W_納品明細書_企業]
([作成日時]
,[AspitID]
,[出力]
,[企業CD]
,[伝票番号]
,[区分]
,[精算仕入日]
,[店舗名]
,[部門名]
,[仕入先名]
,[仕入金額]
,[改訂番号]
,[行番号]
)
SELECT
 :createDateTime AS [作成日時]
,:aspitId AS [AspitID]
,0 AS [出力]
,[V_HF].[企業CD]
,[V_HF].[企業伝票番号] AS [伝票番号]
,[V_HF].[伝票区分]
,[V_HF].[精算仕入日]
,[V_HF].[MST_店舗名] AS [店舗名]
,[V_HF].[MST_部門名] AS [部門名]
,CASE :shiiresakiNameKubun
    WHEN 0 THEN [V_HF].[MST_仕入先名]
    WHEN 1 THEN [V_HF].[MST_仕入先略称]
 END AS [仕入先名]
,[V_HF].[店舗伝票金額_内税込] AS [伝票合計金額]
,[V_HF].[改訂番号]
,ROW_NUMBER() OVER (ORDER BY [V_HF].[企業CD], [V_HF].[企業伝票番号]) AS [行番号]
 FROM [VS_電子帳簿データHF_納品明細書_企業] AS V_HF WITH(NOLOCK)
 INNER JOIN [M_企業修正] WITH(NOLOCK)
    ON [M_企業修正].[企業CD] = [V_HF].[企業CD]
 WHERE [V_HF].[企業CD] = :kigyoCode
   AND [V_HF].[精算仕入日] BETWEEN :targetDateFrom AND :targetDateTo
   AND [V_HF].[精算仕入日] > [M_企業修正].[電子帳簿利用開始年月_納品明細書]
SQL;

        $aspitSession = $this->getAspitSession();

        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());
        $parameterInfoList->addIntValue('shiiresakiNameKubun', $criteria['shiiresakiNameKubun']);
        $parameterInfoList->addIntValue('kigyoCode', $aspitSession->workComCode());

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
        if ($aspitSession->workUserType() == UserType::TENPO) {
            //店舗ログオン
            $sql .= ' AND [V_HF].[店舗CD] = :tenpoCode ';
            $parameterInfoList->addIntValue('tenpoCode', $aspitSession->workBrcCode());
        } else {
            //本部ログオン
            if ($criteria['tenpo'] != "0") {
                $sql .= ' AND [V_HF].[店舗CD] = :tenpoCode ';
                $parameterInfoList->addIntValue('tenpoCode', $criteria['tenpo']);
            }
        }

        //--------------------
        // 仕入先
        //--------------------
        if ($criteria['shiiresaki'] != "0") {
            $sql .= ' AND [V_HF].[仕入先CD] = :shiiresakiCode ';
            $parameterInfoList->addIntValue('shiiresakiCode', $criteria['shiiresaki']);
        }

        //--------------------
        // 仕入金額
        //--------------------
        if ($this->notEmpty($criteria['kingakuFrom'])) {
            $sql .= ' AND [V_HF].[店舗伝票金額_内税込] >= :kingakuFrom';
            $parameterInfoList->addIntValue('kingakuFrom', $criteria['kingakuFrom']);
        }
        if ($this->notEmpty($criteria['kingakuTo'])) {
            $sql .= ' AND [V_HF].[店舗伝票金額_内税込] <= :kingakuTo';
            $parameterInfoList->addIntValue('kingakuTo', $criteria['kingakuTo']);
        }
        //--------------------
        // 伝票番号
        //--------------------
        $denpyoNoList = [];
        switch ($criteria['denpyoNoMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($criteria['denpyoNoFrom'])) {
                    $sql .= ' AND [V_HF].[企業伝票番号] = :denpyoNoFrom';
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
                    $sql .= ' AND [V_HF].[企業伝票番号] IN (' . implode(',', $parameterList) . ')';
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($criteria['denpyoNoFrom'])) {
                    $sql .= ' AND [V_HF].[企業伝票番号] >= :denpyoNoFrom';
                    $parameterInfoList->addIntValue('denpyoNoFrom', $criteria['denpyoNoFrom']);
                }
                if ($this->notEmpty($criteria['denpyoNoTo'])) {
                    $sql .= ' AND [V_HF].[企業伝票番号] <= :denpyoNoTo';
                    $parameterInfoList->addIntValue('denpyoNoTo', $criteria['denpyoNoTo']);
                }
                break;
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
UPDATE [W_納品明細書_企業]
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
 FROM [W_納品明細書_企業] WITH(NOLOCK)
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
,[企業CD]
,[伝票番号]
,[行番号]
,[区分]
,[精算仕入日]
,[店舗名]
,[部門名]
,[仕入先名]
,[仕入金額]
,[改訂番号]
 FROM [W_納品明細書_企業] WITH(NOLOCK)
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
     * @param array $requestData 画面からのリクエストデータ
     * @return array
     * @throws AspitNoRecordException レコードなし時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectLatestDenpyoList(array $requestData): array
    {
        //最新伝票を取得(S_電子帳簿データ_納品明細書_企業から)
        //伝票別税種別合計情報を取得
        $denpyoSumData = $this->selectLastDenpyoSumInfo($requestData);
        //ヘッダーを取得
        $denpyoData = $this->selectLastDenpyo($requestData, $denpyoSumData);
        //明細を取得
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
 ,[V_HF].精算仕入日
 FROM [VS_電子帳簿データHF_納品明細書_企業] AS V_HF WITH(NOLOCK)
 INNER JOIN [M_企業仕入先] WITH(NOLOCK)
    ON [M_企業仕入先].[企業CD] = [V_HF].[企業CD]
   AND [M_企業仕入先].[仕入先CD] = [V_HF].[仕入先CD]
 WHERE [V_HF].[企業CD] = :kigyoCode
   AND [V_HF].[企業伝票番号] = :denpyoNo
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('denpyoNo', $requestData['denpyoNo']);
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
,[V_HF].[精算仕入日] AS [売上日]
,[V_HF].[伝票区分] AS [区分]
,CASE :shiiresakiNameKubun
    WHEN 0 THEN [V_HF].[MST_仕入先名]
    WHEN 1 THEN [V_HF].[MST_仕入先略称]
 END AS [仕入先名]
,[V_HF].[MST_営業所名] AS [営業所名]
,[V_HF].[仕入日] AS [納品日]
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
,ISNULL([V_HF].[返品元年月],'') AS [返品元年月]
 FROM [VS_電子帳簿データHF_納品明細書_企業] AS V_HF WITH(NOLOCK)
 INNER JOIN [M_企業仕入先] WITH(NOLOCK)
    ON [M_企業仕入先].[企業CD] = [V_HF].[企業CD]
   AND [M_企業仕入先].[仕入先CD] = [V_HF].[仕入先CD]
 WHERE [V_HF].[企業CD] = :kigyoCode
   AND [V_HF].[企業伝票番号] = :denpyoNo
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
        $stmt->bindIntValue('shiiresakiNameKubun', $requestData['shiiresakiNameKubun']);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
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
    private function selectLastDenpyoMeisai(array $requestData): array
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
,(CASE WHEN [HF].[伝票区分] = 1 THEN -1 ELSE 1 END * [MF].[仕入数量]) AS [納品数量]
,(SELECT [M_単位].単位名称 FROM [M_単位] WHERE [M_単位].[単位CD] = [MF].[MST_単価単位]) AS [単位]
,CASE WHEN dbo.fn_GetGetsudo([HF].[精算仕入日],[M_企業仕入先].[締日],1) < [M_企業仕入先].[消費税計算方法切替月度] THEN [MF].[店舗仕入単価]
      ELSE CASE WHEN [HF].[MST_消費税計算方法区分] = 1 THEN [MF].[店舗税抜単価]
                WHEN [HF].[MST_消費税計算方法区分] = 2 THEN [MF].[店舗税抜単価] + [MF].[店舗単価消費税]
           ELSE 0 END
      END AS [税抜単価]
,CASE WHEN [HF].[伝票区分] = 1 THEN -1 ELSE 1 END *
      CASE
          WHEN dbo.fn_GetGetsudo([HF].[精算仕入日],[M_企業仕入先].[締日],1) < [M_企業仕入先].[消費税計算方法切替月度]
          THEN [MF].[店舗仕入金額]
          WHEN [HF].[MST_消費税計算方法区分] = 1 AND [MF].[消費税区分] = 1
          THEN dbo.fn_金額計算_整数端数処理([MF].[店舗税抜単価] * [MF].[仕入数量], [M_企業仕入先].[合計端数桁数], [M_企業仕入先].[合計端数処理区分])
          WHEN [HF].[MST_消費税計算方法区分] = 2 AND [MF].[消費税区分] = 0
          THEN dbo.fn_金額計算_整数端数処理(([MF].[店舗税抜単価] + [MF].[店舗単価消費税]) * [MF].[仕入数量], [M_企業仕入先].[合計端数桁数], [M_企業仕入先].[合計端数処理区分])
          ELSE [MF].[店舗仕入金額]
      END AS [金額]
,CASE WHEN [MF].[消費税区分] = 2 THEN 0
      ELSE CASE WHEN [MF].[消費税率区分] = 1 OR [HF].[旧税率ﾌﾗｸﾞ] = 1
                THEN ISNULL([HF].[消費税率], 0)
                ELSE ISNULL([HF].[消費税率_軽減], 0)
           END
 END AS [税率]
,ISNULL([MF].[出荷明細備考],'') AS [明細備考]
,'' AS [摘要文言]
 FROM [S_電子帳簿データHF_納品明細書_企業] AS HF WITH(NOLOCK)
 LEFT JOIN [S_電子帳簿データMF_納品明細書_企業] AS MF WITH(NOLOCK)
   ON  [HF].[企業CD] = [MF].[企業CD]
   AND [HF].[企業伝票番号] = [MF].[企業伝票番号]
 INNER JOIN [M_企業仕入先] WITH(NOLOCK)
   ON  [HF].[企業CD] = [M_企業仕入先].[企業CD]
   AND [HF].[仕入先CD] = [M_企業仕入先].[仕入先CD]
WHERE [HF].[企業CD] = :kigyoCode
  AND [HF].[企業伝票番号] = :denpyoNo
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('denpyoNo', $requestData['denpyoNo']);
        //複数項目取得
        return $stmt->selectArrayData();

    }

    /**
     * 伝票履歴取得処理。(履歴伝票取得)
     *
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array             履歴伝票リスト
     * @throws AspitDatabaseException|AspitNoRecordException DBエラー発生時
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
,[V_LOG_HF].[精算仕入日] AS [売上日]
,[V_LOG_HF].[伝票区分] AS [区分]
,CASE :shiiresakiNameKubun
    WHEN 0 THEN [V_LOG_HF].[MST_仕入先名]
    WHEN 1 THEN [V_LOG_HF].[MST_仕入先略称]
 END AS [仕入先名]
,[V_LOG_HF].[MST_営業所名] AS [営業所名]
,[V_LOG_HF].[仕入日] AS [納品日]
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
,ISNULL([V_LOG_HF].[返品元年月],'') AS [返品元年月]
 FROM [VS_履歴_電子帳簿データHF_納品明細書_企業] AS V_LOG_HF WITH(NOLOCK)
 WHERE [V_LOG_HF].[企業CD] = :kigyoCode
   AND [V_LOG_HF].[企業伝票番号] = :denpyoNo
 ORDER BY [V_LOG_HF].[改訂番号] DESC
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiNameKubun', $requestData['shiiresakiNameKubun']);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('denpyoNo', $requestData['denpyoNo']);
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
 ,[V_LOG_HF].精算仕入日
 FROM [VS_履歴_電子帳簿データHF_納品明細書_企業] AS V_LOG_HF WITH(NOLOCK)
 INNER JOIN [M_企業仕入先] WITH(NOLOCK)
    ON [M_企業仕入先].[企業CD] = [V_LOG_HF].[企業CD]
   AND [M_企業仕入先].[仕入先CD] = [V_LOG_HF].[仕入先CD]
 WHERE [V_LOG_HF].[企業CD] = :kigyoCode
   AND [V_LOG_HF].[企業伝票番号] = :denpyoNo
   AND [V_LOG_HF].[改訂番号] = :historyNo
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $row['企業CD']);
        $stmt->bindIntValue('denpyoNo', $row['伝票番号']);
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
    private function selectHistoryDenpyoMeisai(array $row): array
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
,CASE WHEN [V_LOG_HF].[伝票区分] = 1 THEN -1 ELSE 1 END * [LOG_MF].[仕入数量] AS [納品数量]
,(SELECT [M_単位].単位名称 FROM [M_単位] WHERE [M_単位].[単位CD] = [MF].[MST_単価単位]) AS [単位]
,CASE WHEN dbo.fn_GetGetsudo([V_LOG_HF].[精算仕入日],[M_企業仕入先].[締日],1) < [M_企業仕入先].[消費税計算方法切替月度] THEN [MF].[店舗仕入単価]
      ELSE CASE WHEN [V_LOG_HF].[MST_消費税計算方法区分] = 1 THEN [LOG_MF].[店舗税抜単価]
                WHEN [V_LOG_HF].[MST_消費税計算方法区分] = 2 THEN [LOG_MF].[店舗税抜単価] + [LOG_MF].[店舗単価消費税]
           ELSE 0 END
      END AS [税抜単価]
,CASE WHEN [V_LOG_HF].[伝票区分] = 1 THEN -1 ELSE 1 END *
      CASE
          WHEN dbo.fn_GetGetsudo([V_LOG_HF].[精算仕入日],[M_企業仕入先].[締日],1) < [M_企業仕入先].[消費税計算方法切替月度]
          THEN [LOG_MF].[店舗仕入金額]
          WHEN [V_LOG_HF].[MST_消費税計算方法区分] = 1 AND [LOG_MF].[消費税区分] = 1
          THEN dbo.fn_金額計算_整数端数処理([LOG_MF].[店舗税抜単価] * [LOG_MF].[仕入数量], [M_企業仕入先].[合計端数桁数], [M_企業仕入先].[合計端数処理区分])
          WHEN [V_LOG_HF].[MST_消費税計算方法区分] = 2 AND [LOG_MF].[消費税区分] = 0
          THEN dbo.fn_金額計算_整数端数処理(([LOG_MF].[店舗税抜単価] + [LOG_MF].[店舗単価消費税]) * [LOG_MF].[仕入数量], [M_企業仕入先].[合計端数桁数], [M_企業仕入先].[合計端数処理区分])
          ELSE [LOG_MF].[店舗仕入金額]
      END AS [金額]
,CASE WHEN [LOG_MF].[消費税区分] = 2 THEN 0
      ELSE CASE WHEN [LOG_MF].[消費税率区分] = 1 OR [V_LOG_HF].[旧税率ﾌﾗｸﾞ] = 1
                THEN ISNULL([V_LOG_HF].[消費税率], 0)
                ELSE ISNULL([V_LOG_HF].[消費税率_軽減], 0)
           END
 END AS [税率]
,ISNULL([LOG_MF].[出荷明細備考],'') AS [明細備考]
,'' AS [摘要文言]
 FROM [VS_履歴_電子帳簿データHF_納品明細書_企業] AS V_LOG_HF WITH(NOLOCK)
 LEFT JOIN [S_履歴_電子帳簿データMF_納品明細書_企業] AS LOG_MF WITH(NOLOCK)
   ON  [V_LOG_HF].[企業CD] = [LOG_MF].[企業CD]
   AND [V_LOG_HF].[企業伝票番号] = [LOG_MF].[企業伝票番号]
   AND [V_LOG_HF].[改訂番号] = [LOG_MF].[改訂番号]
 LEFT JOIN [S_電子帳簿データMF_納品明細書_企業] AS MF WITH(NOLOCK)
   ON  [V_LOG_HF].[企業CD] = [MF].[企業CD]
   AND [V_LOG_HF].[企業伝票番号] = [MF].[企業伝票番号]
   AND [LOG_MF].[行番号] = [MF].[行番号]
 INNER JOIN [M_企業仕入先] WITH(NOLOCK)
   ON  [V_LOG_HF].[企業CD] = [M_企業仕入先].[企業CD]
   AND [V_LOG_HF].[仕入先CD] = [M_企業仕入先].[仕入先CD]
 WHERE [V_LOG_HF].[企業CD] = :kigyoCode
   AND [V_LOG_HF].[企業伝票番号] = :denpyoNo
   AND [V_LOG_HF].[改訂番号] = :historyNo
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $row['企業CD']);
        $stmt->bindIntValue('denpyoNo', $row['伝票番号']);
        $stmt->bindIntValue('historyNo', $row['改訂番号']);
        //複数項目取得
        return $stmt->selectArrayData();

    }

    /**
     * M_企業仕入先.店舗仕入先単価設定区分を取得
     * 企業ユーザは利用しない
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return string
     */
    public function selectTenpoShiireTankaShowKubun(array $requestData): string
    {
        return "1";
    }

//endregion

//region kickExePreviewメソッドでの利用を想定したサンプルメソッド

//region SVS_納品明細書k、SVS_納品明細書4伝票k登録処理。（伝票詳細履歴レイヤーのプレビュー押下）
    /**
     * SVS_納品明細書k、SVS_納品明細書4伝票k登録処理。（伝票詳細履歴レイヤーのプレビュー押下）
     * 伝票詳細履歴レイヤのプレビュー押下時に単票(6行明細)を登録
     *
     * @param string $createDateTime [ワークテーブル].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertSingleWorkTableFromDenpyoLayer(string $createDateTime, array $criteria): int
    {
        //SVS_納品明細書kの事前削除
        $this->deleteWorkTable($createDateTime, "0");
        //登録確認
        if ($criteria['isNew']) {
            //INSERT実行(S_電子帳簿データ_納品明細書_企業から取得)
            return $this->insertSingleOneByCriteria($createDateTime, $criteria);
        } else {
            //INSERT実行(S_履歴_電子帳簿データ_納品明細書_企業から取得)
            return $this->insertSingleWorkTableHistory($createDateTime, $criteria);
        }
    }

    /**
     * SVS_納品明細書kの登録処理。（伝票詳細履歴レイヤーのプレビュー押下）
     * S_履歴_電子帳簿データHF_納品明細書_企業から取得
     *
     * @param string $createDateTime [ワークテーブル].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertSingleWorkTableHistory(string $createDateTime, array $criteria): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [SVS_納品明細書k]
([SESSIONID]
,[作成日時]
,[サーバー名]
,[企業CD]
,[企業名]
,[店舗CD]
,[店舗名]
,[部門CD]
,[部門名]
,[伝票番号]
,[伝票区分]
,[仕入先CD]
,[仕入先名]
,[営業所CD]
,[営業所名]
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
,[外税対象金額]
,[伝票消費税]
,[店舗伝票合計金額]
,[伝票合計金額]
,[選択ﾌﾗｸﾞ]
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
,[V_LOG_HF].[企業CD]
,[V_LOG_HF].[MST_企業名] AS [企業名]
,[V_LOG_HF].[店舗CD]
,[V_LOG_HF].[MST_店舗名] AS [店舗名]
,[V_LOG_HF].[部門CD]
,[V_LOG_HF].[MST_部門名] AS [部門名]
,[V_LOG_HF].[企業伝票番号] AS [伝票番号]
,[V_LOG_HF].[伝票区分]
,[V_LOG_HF].[仕入先CD]
,CASE :shiiresakiNameKubun
    WHEN 0 THEN [V_LOG_HF].[MST_仕入先名]
    WHEN 1 THEN [V_LOG_HF].[MST_仕入先略称]
 END AS [仕入先名]
,[V_LOG_HF].[営業所CD]
,[V_LOG_HF].[MST_営業所名] AS [営業所名]
,[V_LOG_HF].[精算仕入日]
,[V_LOG_HF].[発注日]
,[V_LOG_HF].[仕入日]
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
,CASE WHEN [V_LOG_HF].[伝票区分] = 1 THEN -1 ELSE 1 END * [LOG_MF].[仕入数量] AS [出荷数]
,CASE WHEN dbo.fn_GetGetsudo([V_LOG_HF].[精算仕入日],[M_企業仕入先].[締日],1) < [M_企業仕入先].[消費税計算方法切替月度]
          THEN [LOG_MF].[店舗仕入単価]
          ELSE CASE WHEN [V_LOG_HF].[MST_消費税計算方法区分] = 1 THEN [LOG_MF].[店舗税抜単価]
                    WHEN [V_LOG_HF].[MST_消費税計算方法区分] = 2 THEN [LOG_MF].[店舗税抜単価] + [LOG_MF].[店舗単価消費税]
                    ELSE 0
               END
 END AS [店舗単価]
,CASE WHEN [V_LOG_HF].[伝票区分] = 1 THEN -1 ELSE 1 END *
      CASE WHEN dbo.fn_GetGetsudo([V_LOG_HF].[精算仕入日],[M_企業仕入先].[締日],1) < [M_企業仕入先].[消費税計算方法切替月度]
                THEN [LOG_MF].[店舗仕入金額]
           WHEN [V_LOG_HF].[MST_消費税計算方法区分] = 1 AND [LOG_MF].[消費税区分] = 1
                THEN dbo.fn_金額計算_整数端数処理([LOG_MF].[店舗税抜単価] * [LOG_MF].[仕入数量], [M_企業仕入先].[合計端数桁数], [M_企業仕入先].[合計端数処理区分])
           WHEN [V_LOG_HF].[MST_消費税計算方法区分] = 2 AND [LOG_MF].[消費税区分] = 0
                THEN dbo.fn_金額計算_整数端数処理(([LOG_MF].[店舗税抜単価] + [LOG_MF].[店舗単価消費税]) * [LOG_MF].[仕入数量], [M_企業仕入先].[合計端数桁数], [M_企業仕入先].[合計端数処理区分])
           ELSE [LOG_MF].[店舗仕入金額]
 END AS [店舗金額]
,1 AS [伝票発行区分]
,[V_LOG_HF].[MST_消費税計算区分] AS [税出力区分]
,[V_LOG_HF].[店舗伝票金額_外税対象] AS [外税対象金額]
,[V_LOG_HF].[店舗伝票金額_外税消費税] AS [伝票消費税]
,[V_LOG_HF].[店舗伝票金額_内税込] AS [店舗伝票合計金額]
,[V_LOG_HF].[伝票金額_内税込] AS [伝票合計金額]
,0 AS [選択ﾌﾗｸﾞ]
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
,[V_LOG_HF].[MST_適格請求書発行事業者番号] AS [適格請求書発行事業者番号]
,ISNULL([V_LOG_HF].[返品元年月],'') AS [返品元年月]
,[V_LOG_HF].[MST_適格請求書_確認メッセージ] AS [適格請求書_確認メッセージ]
,[V_LOG_HF].[旧税率ﾌﾗｸﾞ]
,[V_LOG_HF].[店舗伝票金額_税抜] AS [合計欄_税抜合計]
,[V_LOG_HF].[店舗伝票金額_消費税] AS [合計欄_消費税]
,[V_LOG_HF].[店舗伝票金額_税込] AS [合計欄_税込合計]
,[V_LOG_HF].[店舗伝票金額_旧税率_税抜] AS [合計欄_旧税率_税抜合計]
,[V_LOG_HF].[店舗伝票金額_旧税率_消費税] AS [合計欄_旧税率_消費税]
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
,[V_LOG_HF].[改訂番号]
 FROM [VS_履歴_電子帳簿データHF_納品明細書_企業] AS V_LOG_HF WITH(NOLOCK)
 LEFT JOIN [S_履歴_電子帳簿データMF_納品明細書_企業] AS LOG_MF WITH(NOLOCK)
   ON  [V_LOG_HF].[企業CD] = [LOG_MF].[企業CD]
   AND [V_LOG_HF].[企業伝票番号] = [LOG_MF].[企業伝票番号]
   AND [V_LOG_HF].[改訂番号] = [LOG_MF].[改訂番号]
 LEFT JOIN [S_電子帳簿データMF_納品明細書_企業] AS MF WITH(NOLOCK)
   ON  [V_LOG_HF].[企業CD] = [MF].[企業CD]
   AND [V_LOG_HF].[企業伝票番号] = [MF].[企業伝票番号]
   AND [LOG_MF].[行番号] = [MF].[行番号]
 INNER JOIN [M_企業仕入先] WITH(NOLOCK)
   ON  [M_企業仕入先].[企業CD] = [V_LOG_HF].[企業CD]
   AND [M_企業仕入先].[仕入先CD] = [V_LOG_HF].[仕入先CD]
 WHERE [V_LOG_HF].[企業CD] = :kigyoCode
   AND [V_LOG_HF].[企業伝票番号] = :denpyoNo
   AND [V_LOG_HF].[改訂番号] = :revisionNo
SQL;

        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());
        $parameterInfoList->addStrValue('serverName', gethostname());
        $parameterInfoList->addIntValue('shiiresakiNameKubun', $criteria['shiiresakiNameKubun']);
        $parameterInfoList->addIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $parameterInfoList->addIntValue('denpyoNo', $criteria['denpyoNoFrom']);
        $parameterInfoList->addIntValue('revisionNo', $criteria['revisionNo']);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        return $stmt->executeSql();
    }

//endregion

//region SVS_納品明細書k、SVS_納品明細書4伝票k登録処理。（選択データ出力押下時）
    /**
     * SVS_納品明細書k、SVS_納品明細書4伝票k登録処理。（ワークテーブルから）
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
            $sql = 'DELETE FROM [SVS_納品明細書k] WHERE [作成日時] = :createDateTime AND [SESSIONID] = :aspitId';
        } else {
            $sql = 'DELETE FROM [SVS_納品明細書4伝票k] WHERE [作成日時] = :createDateTime AND [SESSIONID] = :aspitId';
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * SVS_納品明細書kの登録処理。（ワークテーブルから）
     *
     *
     * @param string $createDateTime   [SVS_納品明細書].[作成日時]
     * @param string $createDateTimeWT [ワークテーブル].[作成日時]
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertSingleFromWorkByCriteria(string $createDateTime, string $createDateTimeWT): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [SVS_納品明細書k]
([SESSIONID]
,[作成日時]
,[サーバー名]
,[企業CD]
,[企業名]
,[店舗CD]
,[店舗名]
,[部門CD]
,[部門名]
,[伝票番号]
,[伝票区分]
,[仕入先CD]
,[仕入先名]
,[営業所CD]
,[営業所名]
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
,[外税対象金額]
,[伝票消費税]
,[店舗伝票合計金額]
,[伝票合計金額]
,[選択ﾌﾗｸﾞ]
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
 [W_納品明細書_企業].[AspitID] AS [SESSIONID]
,:createDateTime AS [作成日時]
,:serverName AS [サーバー名]
,[V_HF].[企業CD]
,[V_HF].[MST_企業名] AS [企業名]
,[V_HF].[店舗CD]
,[V_HF].[MST_店舗名] AS [店舗名]
,[V_HF].[部門CD]
,[V_HF].[MST_部門名] AS [部門名]
,[V_HF].[企業伝票番号] AS [伝票番号]
,[V_HF].[伝票区分]
,[V_HF].[仕入先CD]
,[W_納品明細書_企業].[仕入先名]
,[V_HF].[営業所CD]
,[V_HF].[MST_営業所名] AS [営業所名]
,[V_HF].[精算仕入日]
,[V_HF].[発注日]
,[V_HF].[仕入日]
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
,CASE WHEN [V_HF].[伝票区分] = 1 THEN -1 ELSE 1 END * [MF].[仕入数量] AS [出荷数]
,CASE WHEN dbo.fn_GetGetsudo([V_HF].[精算仕入日],[M_企業仕入先].[締日],1) < [M_企業仕入先].[消費税計算方法切替月度]
          THEN [MF].[店舗仕入単価]
          ELSE CASE WHEN [V_HF].[MST_消費税計算方法区分] = 1 THEN [MF].[店舗税抜単価]
                    WHEN [V_HF].[MST_消費税計算方法区分] = 2 THEN [MF].[店舗税抜単価] + [MF].[店舗単価消費税]
                    ELSE 0
               END
 END AS [店舗単価]
,CASE WHEN [V_HF].[伝票区分] = 1 THEN -1 ELSE 1 END *
      CASE WHEN dbo.fn_GetGetsudo([V_HF].[精算仕入日],[M_企業仕入先].[締日],1) < [M_企業仕入先].[消費税計算方法切替月度]
                THEN [MF].[店舗仕入金額]
           WHEN [V_HF].[MST_消費税計算方法区分] = 1 AND [MF].[消費税区分] = 1
                THEN dbo.fn_金額計算_整数端数処理([MF].[店舗税抜単価] * [MF].[仕入数量], [M_企業仕入先].[合計端数桁数], [M_企業仕入先].[合計端数処理区分])
           WHEN [V_HF].[MST_消費税計算方法区分] = 2 AND [MF].[消費税区分] = 0
                THEN dbo.fn_金額計算_整数端数処理(([MF].[店舗税抜単価] + [MF].[店舗単価消費税]) * [MF].[仕入数量], [M_企業仕入先].[合計端数桁数], [M_企業仕入先].[合計端数処理区分])
           ELSE [MF].[店舗仕入金額]
 END AS [店舗金額]
,1 AS [伝票発行区分]
,[V_HF].[MST_消費税計算区分] AS [税出力区分]
,[V_HF].[店舗伝票金額_外税対象] AS [外税対象金額]
,[V_HF].[店舗伝票金額_外税消費税] AS [伝票消費税]
,[V_HF].[店舗伝票金額_内税込] AS [店舗伝票合計金額]
,[V_HF].[伝票金額_内税込] AS [伝票合計金額]
,[W_納品明細書_企業].[出力] AS [選択ﾌﾗｸﾞ]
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
,[V_HF].[MST_適格請求書発行事業者番号] AS [適格請求書発行事業者番号]
,ISNULL([V_HF].[返品元年月],'') AS [返品元年月]
,[V_HF].[MST_適格請求書_確認メッセージ] AS [適格請求書_確認メッセージ]
,[V_HF].[旧税率ﾌﾗｸﾞ]
,[V_HF].[店舗伝票金額_税抜] AS [合計欄_税抜合計]
,[V_HF].[店舗伝票金額_消費税] AS [合計欄_消費税]
,[V_HF].[店舗伝票金額_税込] AS [合計欄_税込合計]
,[V_HF].[店舗伝票金額_旧税率_税抜] AS [合計欄_旧税率_税抜合計]
,[V_HF].[店舗伝票金額_旧税率_消費税] AS [合計欄_旧税率_消費税]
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
,[V_HF].[改訂番号]
 FROM [VS_電子帳簿データHF_納品明細書_企業] AS V_HF WITH(NOLOCK)
 LEFT JOIN [S_電子帳簿データMF_納品明細書_企業] AS MF WITH(NOLOCK)
   ON  [V_HF].[企業CD] = [MF].[企業CD]
   AND [V_HF].[企業伝票番号] = [MF].[企業伝票番号]
 INNER JOIN [M_企業仕入先] WITH(NOLOCK)
   ON  [M_企業仕入先].[企業CD] = [V_HF].[企業CD]
   AND [M_企業仕入先].[仕入先CD] = [V_HF].[仕入先CD]
 LEFT JOIN [W_納品明細書_企業] WITH(NOLOCK)
   ON  [W_納品明細書_企業].[企業CD] = [V_HF].[企業CD]
   AND [W_納品明細書_企業].[伝票番号] = [V_HF].[企業伝票番号]
 WHERE [W_納品明細書_企業].[作成日時] = :createWTDateTime
   AND [W_納品明細書_企業].[AspitID] = :aspitId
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
     * SVS_納品明細書4伝票kの登録処理。（ワークテーブルから）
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
INSERT INTO [SVS_納品明細書4伝票k]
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
 [W_納品明細書_企業].[AspitID] AS [SESSIONID]
,:createDateTime AS [作成日時]
,:serverName AS [サーバー名]
,[V_HF].[企業CD]
,[V_HF].[MST_企業名] AS [企業名]
,[V_HF].[店舗CD]
,[V_HF].[MST_店舗名] AS [店舗名]
,[V_HF].[部門CD]
,[V_HF].[MST_部門名] AS [部門名]
,1 AS [表示フラグ]
,0 AS [控ﾌﾗｸﾞ]
,0 AS [ページ数]
,[V_HF].[企業伝票番号] AS [伝票番号]
,[V_HF].[伝票区分]
,CASE WHEN [V_HF].[返品元年月] <> ''
   THEN '（返品元年月　' + LEFT([V_HF].[返品元年月], 4) + '年' + RIGHT([V_HF].[返品元年月], 2) + '月）'
   ELSE CASE WHEN [V_HF].[旧税率ﾌﾗｸﾞ] = 1
          THEN '（旧税率　' + FORMAT(CONVERT(datetime, [V_HF].[仕入日]), 'yyyy年MM月dd日') + '納品）'
          ELSE ''
        END
 END AS 伝票補足
,[V_HF].[仕入先CD]
,[W_納品明細書_企業].[仕入先名]
,[V_HF].[営業所CD]
,[V_HF].[MST_営業所名] AS [営業所名]
,[V_HF].[科目CD]
,ISNULL([V_HF].[MST_科目名],'') AS [科目名称]
,[V_HF].[精算仕入日]
,[V_HF].[発注日]
,[V_HF].[仕入日]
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
,CASE WHEN [V_HF].[伝票区分] = 1 THEN -1 ELSE 1 END * [MF].[仕入数量] AS [出荷数]
,CASE WHEN dbo.fn_GetGetsudo([V_HF].[精算仕入日],[M_企業仕入先].[締日],1) < [M_企業仕入先].[消費税計算方法切替月度]
          THEN [MF].[店舗仕入単価]
          ELSE CASE WHEN [V_HF].[MST_消費税計算方法区分] = 1 THEN [MF].[店舗税抜単価]
                    WHEN [V_HF].[MST_消費税計算方法区分] = 2 THEN [MF].[店舗税抜単価] + [MF].[店舗単価消費税]
                    ELSE 0
               END
 END AS [店舗単価]
,CASE WHEN [V_HF].[伝票区分] = 1 THEN -1 ELSE 1 END *
      CASE WHEN dbo.fn_GetGetsudo([V_HF].[精算仕入日],[M_企業仕入先].[締日],1) < [M_企業仕入先].[消費税計算方法切替月度]
                THEN [MF].[店舗仕入金額]
           WHEN [V_HF].[MST_消費税計算方法区分] = 1 AND [MF].[消費税区分] = 1
                THEN dbo.fn_金額計算_整数端数処理([MF].[店舗税抜単価] * [MF].[仕入数量], [M_企業仕入先].[合計端数桁数], [M_企業仕入先].[合計端数処理区分])
           WHEN [V_HF].[MST_消費税計算方法区分] = 2 AND [MF].[消費税区分] = 0
                THEN dbo.fn_金額計算_整数端数処理(([MF].[店舗税抜単価] + [MF].[店舗単価消費税]) * [MF].[仕入数量], [M_企業仕入先].[合計端数桁数], [M_企業仕入先].[合計端数処理区分])
           ELSE [MF].[店舗仕入金額]
 END AS [店舗金額]
,0 AS [伝票発行区分]
,[V_HF].[MST_消費税計算区分] AS [税出力区分]
,[V_HF].[店舗伝票金額_内税込] AS [合計金額]
,[W_納品明細書_企業].[出力] AS [選択ﾌﾗｸﾞ]
,1 AS [初回登録ﾌﾗｸﾞ]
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
,[V_HF].[MST_適格請求書発行事業者番号] AS [適格請求書発行事業者番号]
,ISNULL([V_HF].[返品元年月],'') AS [返品元年月]
,[V_HF].[MST_適格請求書_確認メッセージ] AS [適格請求書_確認メッセージ]
,[V_HF].[旧税率ﾌﾗｸﾞ]
,[V_HF].[店舗伝票金額_税抜] AS [合計欄_税抜合計]
,[V_HF].[店舗伝票金額_消費税] AS [合計欄_消費税]
,[V_HF].[店舗伝票金額_税込] AS [合計欄_税込合計]
,[V_HF].[店舗伝票金額_旧税率_税抜] AS [合計欄_旧税率_税抜合計]
,[V_HF].[店舗伝票金額_旧税率_消費税] AS [合計欄_旧税率_消費税]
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
,[V_HF].[改訂番号]
 FROM [VS_電子帳簿データHF_納品明細書_企業] AS V_HF WITH(NOLOCK)
 LEFT JOIN [S_電子帳簿データMF_納品明細書_企業] AS MF WITH(NOLOCK)
   ON  [V_HF].[企業CD] = [MF].[企業CD]
   AND [V_HF].[企業伝票番号] = [MF].[企業伝票番号]
 INNER JOIN [M_企業仕入先] WITH(NOLOCK)
   ON  [M_企業仕入先].[企業CD] = [V_HF].[企業CD]
   AND [M_企業仕入先].[仕入先CD] = [V_HF].[仕入先CD]
 LEFT JOIN [W_納品明細書_企業] WITH(NOLOCK)
   ON  [W_納品明細書_企業].[企業CD] = [V_HF].[企業CD]
   AND [W_納品明細書_企業].[伝票番号] = [V_HF].[企業伝票番号]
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

//region SVS_納品明細書k、SVS_納品明細書4伝票k登録処理。（プレビューコマンド押下）

    /**
     * SVS_納品明細書k、SVS_納品明細書4伝票k登録処理。（プレビューコマンド押下）
     *
     * @param string $createDateTime [ワークテーブル].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコードなし時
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
     * SVS_納品明細書kの登録処理。（プレビューコマンド押下）
     *
     *
     * @param string $createDateTime [SVS_納品明細書k].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコードなし時
     */
    private function insertSingleByCriteria(string $createDateTime, array $criteria): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [SVS_納品明細書k]
([SESSIONID]
,[作成日時]
,[サーバー名]
,[企業CD]
,[企業名]
,[店舗CD]
,[店舗名]
,[部門CD]
,[部門名]
,[伝票番号]
,[伝票区分]
,[仕入先CD]
,[仕入先名]
,[営業所CD]
,[営業所名]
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
,[外税対象金額]
,[伝票消費税]
,[店舗伝票合計金額]
,[伝票合計金額]
,[選択ﾌﾗｸﾞ]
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
,[V_HF].[企業CD]
,[V_HF].[MST_企業名] AS [企業名]
,[V_HF].[店舗CD]
,[V_HF].[MST_店舗名] AS [店舗名]
,[V_HF].[部門CD]
,[V_HF].[MST_部門名] AS [部門名]
,[V_HF].[企業伝票番号] AS [伝票番号]
,[V_HF].[伝票区分]
,[V_HF].[仕入先CD]
,CASE :shiiresakiNameKubun
    WHEN 0 THEN [V_HF].[MST_仕入先名]
    WHEN 1 THEN [V_HF].[MST_仕入先略称]
 END AS [仕入先名]
,[V_HF].[営業所CD]
,[V_HF].[MST_営業所名] AS [営業所名]
,[V_HF].[精算仕入日]
,[V_HF].[発注日]
,[V_HF].[仕入日]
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
,CASE WHEN [V_HF].[伝票区分] = 1 THEN -1 ELSE 1 END * [MF].[仕入数量] AS [出荷数]
,CASE WHEN dbo.fn_GetGetsudo([V_HF].[精算仕入日],[M_企業仕入先].[締日],1) < [M_企業仕入先].[消費税計算方法切替月度]
          THEN [MF].[店舗仕入単価]
          ELSE CASE WHEN [V_HF].[MST_消費税計算方法区分] = 1 THEN [MF].[店舗税抜単価]
                    WHEN [V_HF].[MST_消費税計算方法区分] = 2 THEN [MF].[店舗税抜単価] + [MF].[店舗単価消費税]
                    ELSE 0
               END
 END AS [店舗単価]
,CASE WHEN [V_HF].[伝票区分] = 1 THEN -1 ELSE 1 END *
      CASE WHEN dbo.fn_GetGetsudo([V_HF].[精算仕入日],[M_企業仕入先].[締日],1) < [M_企業仕入先].[消費税計算方法切替月度]
                THEN [MF].[店舗仕入金額]
           WHEN [V_HF].[MST_消費税計算方法区分] = 1 AND [MF].[消費税区分] = 1
                THEN dbo.fn_金額計算_整数端数処理([MF].[店舗税抜単価] * [MF].[仕入数量], [M_企業仕入先].[合計端数桁数], [M_企業仕入先].[合計端数処理区分])
           WHEN [V_HF].[MST_消費税計算方法区分] = 2 AND [MF].[消費税区分] = 0
                THEN dbo.fn_金額計算_整数端数処理(([MF].[店舗税抜単価] + [MF].[店舗単価消費税]) * [MF].[仕入数量], [M_企業仕入先].[合計端数桁数], [M_企業仕入先].[合計端数処理区分])
           ELSE [MF].[店舗仕入金額]
 END AS [店舗金額]
,1 AS [伝票発行区分]
,[V_HF].[MST_消費税計算区分] AS [税出力区分]
,[V_HF].[店舗伝票金額_外税対象] AS [外税対象金額]
,[V_HF].[店舗伝票金額_外税消費税] AS [伝票消費税]
,[V_HF].[店舗伝票金額_内税込] AS [店舗伝票合計金額]
,[V_HF].[伝票金額_内税込] AS [伝票合計金額]
,0 AS [選択ﾌﾗｸﾞ]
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
,[V_HF].[MST_適格請求書発行事業者番号] AS [適格請求書発行事業者番号]
,ISNULL([V_HF].[返品元年月],'') AS [返品元年月]
,[V_HF].[MST_適格請求書_確認メッセージ] AS [適格請求書_確認メッセージ]
,[V_HF].[旧税率ﾌﾗｸﾞ]
,[V_HF].[店舗伝票金額_税抜] AS [合計欄_税抜合計]
,[V_HF].[店舗伝票金額_消費税] AS [合計欄_消費税]
,[V_HF].[店舗伝票金額_税込] AS [合計欄_税込合計]
,[V_HF].[店舗伝票金額_旧税率_税抜] AS [合計欄_旧税率_税抜合計]
,[V_HF].[店舗伝票金額_旧税率_消費税] AS [合計欄_旧税率_消費税]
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
,[V_HF].[改訂番号]
 FROM [VS_電子帳簿データHF_納品明細書_企業] AS V_HF WITH(NOLOCK)
 LEFT JOIN [S_電子帳簿データMF_納品明細書_企業] AS MF WITH(NOLOCK)
   ON  [V_HF].[企業CD] = [MF].[企業CD]
   AND [V_HF].[企業伝票番号] = [MF].[企業伝票番号]
 INNER JOIN [M_企業仕入先] WITH(NOLOCK)
   ON  [M_企業仕入先].[企業CD] = [V_HF].[企業CD]
   AND [M_企業仕入先].[仕入先CD] = [V_HF].[仕入先CD]
 INNER JOIN [M_企業修正] WITH(NOLOCK)
    ON [M_企業修正].[企業CD] = [V_HF].[企業CD]
 WHERE [V_HF].[企業CD] = :kigyoCode
   AND [V_HF].[精算仕入日] BETWEEN :targetDateFrom AND :targetDateTo
   AND [V_HF].[精算仕入日] > [M_企業修正].[電子帳簿利用開始年月_納品明細書]
SQL;

        $aspitSession = $this->getAspitSession();

        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());
        $parameterInfoList->addStrValue('serverName', gethostname());
        $parameterInfoList->addIntValue('shiiresakiNameKubun', $criteria['shiiresakiNameKubun']);
        $parameterInfoList->addIntValue('kigyoCode', $aspitSession->workComCode());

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
        if ($aspitSession->workUserType() == UserType::TENPO) {
            //店舗ログオン
            $sql .= ' AND [V_HF].[店舗CD] = :tenpoCode ';
            $parameterInfoList->addIntValue('tenpoCode', $aspitSession->workBrcCode());
        } else {
            //本部ログオン
            if ($criteria['tenpo'] != "0") {
                $sql .= ' AND [V_HF].[店舗CD] = :tenpoCode ';
                $parameterInfoList->addIntValue('tenpoCode', $criteria['tenpo']);
            }
        }

        //--------------------
        // 仕入先
        //--------------------
        if ($criteria['shiiresaki'] != "0") {
            $sql .= ' AND [V_HF].[仕入先CD] = :shiiresakiCode ';
            $parameterInfoList->addStrValue('shiiresakiCode', $criteria['shiiresaki']);
        }

        //--------------------
        // 仕入金額
        //--------------------
        if ($this->notEmpty($criteria['kingakuFrom'])) {
            $sql .= ' AND [V_HF].[店舗伝票金額_内税込] >= :kingakuFrom';
            $parameterInfoList->addIntValue('kingakuFrom', $criteria['kingakuFrom']);
        }
        if ($this->notEmpty($criteria['kingakuTo'])) {
            $sql .= ' AND [V_HF].[店舗伝票金額_内税込] <= :kingakuTo';
            $parameterInfoList->addIntValue('kingakuTo', $criteria['kingakuTo']);
        }

        //--------------------
        // 伝票番号
        //--------------------

        $denpyoNoList = [];
        switch ($criteria['denpyoNoMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($criteria['denpyoNoFrom'])) {
                    $sql .= ' AND [V_HF].[企業伝票番号] = :denpyoNoFrom';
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
                    $sql .= ' AND [V_HF].[企業伝票番号] IN (' . implode(',', $parameterList) . ')';
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($criteria['denpyoNoFrom'])) {
                    $sql .= ' AND [V_HF].[企業伝票番号] >= :denpyoNoFrom';
                    $parameterInfoList->addIntValue('denpyoNoFrom', $criteria['denpyoNoFrom']);
                }
                if ($this->notEmpty($criteria['denpyoNoTo'])) {
                    $sql .= ' AND [V_HF].[企業伝票番号] <= :denpyoNoTo';
                    $parameterInfoList->addIntValue('denpyoNoTo', $criteria['denpyoNoTo']);
                }
                break;
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        return $stmt->executeSql();
    }

    /**
     * SVS_納品明細書4伝票kの登録処理。（プレビューコマンド押下）
     *
     *
     * @param string $createDateTime [SVS_納品明細書4伝票k].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコードなし時
     */
    private function insertListByCriteria(string $createDateTime, array $criteria): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [SVS_納品明細書4伝票k]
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
,[V_HF].[企業CD]
,[V_HF].[MST_企業名] AS [企業名]
,[V_HF].[店舗CD]
,[V_HF].[MST_店舗名] AS [店舗名]
,[V_HF].[部門CD]
,[V_HF].[MST_部門名] AS [部門名]
,1 AS [表示フラグ]
,0 AS [控ﾌﾗｸﾞ]
,0 AS [ページ数]
,[V_HF].[企業伝票番号] AS [伝票番号]
,[V_HF].[伝票区分]
,CASE WHEN [V_HF].[返品元年月] <> ''
   THEN '（返品元年月　' + LEFT([V_HF].[返品元年月], 4) + '年' + RIGHT([V_HF].[返品元年月], 2) + '月）'
   ELSE CASE WHEN [V_HF].[旧税率ﾌﾗｸﾞ] = 1
          THEN '（旧税率　' + FORMAT(CONVERT(datetime, [V_HF].[仕入日]), 'yyyy年MM月dd日') + '納品）'
          ELSE ''
        END
 END AS 伝票補足
,[V_HF].[仕入先CD]
,CASE :shiiresakiNameKubun
    WHEN 0 THEN [V_HF].[MST_仕入先名]
    WHEN 1 THEN [V_HF].[MST_仕入先略称]
 END AS [仕入先名]
,[V_HF].[営業所CD]
,[V_HF].[MST_営業所名] AS [営業所名]
,[V_HF].[科目CD]
,ISNULL([V_HF].[MST_科目名],'') AS [科目名称]
,[V_HF].[精算仕入日]
,[V_HF].[発注日]
,[V_HF].[仕入日]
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
,CASE WHEN [V_HF].[伝票区分] = 1 THEN -1 ELSE 1 END * [MF].[仕入数量] AS [出荷数]
,CASE WHEN dbo.fn_GetGetsudo([V_HF].[精算仕入日],[M_企業仕入先].[締日],1) < [M_企業仕入先].[消費税計算方法切替月度]
          THEN [MF].[店舗仕入単価]
          ELSE CASE WHEN [V_HF].[MST_消費税計算方法区分] = 1 THEN [MF].[店舗税抜単価]
                    WHEN [V_HF].[MST_消費税計算方法区分] = 2 THEN [MF].[店舗税抜単価] + [MF].[店舗単価消費税]
                    ELSE 0
               END
 END AS [店舗単価]
,CASE WHEN [V_HF].[伝票区分] = 1 THEN -1 ELSE 1 END *
      CASE WHEN dbo.fn_GetGetsudo([V_HF].[精算仕入日],[M_企業仕入先].[締日],1) < [M_企業仕入先].[消費税計算方法切替月度]
                THEN [MF].[店舗仕入金額]
           WHEN [V_HF].[MST_消費税計算方法区分] = 1 AND [MF].[消費税区分] = 1
                THEN dbo.fn_金額計算_整数端数処理([MF].[店舗税抜単価] * [MF].[仕入数量], [M_企業仕入先].[合計端数桁数], [M_企業仕入先].[合計端数処理区分])
           WHEN [V_HF].[MST_消費税計算方法区分] = 2 AND [MF].[消費税区分] = 0
                THEN dbo.fn_金額計算_整数端数処理(([MF].[店舗税抜単価] + [MF].[店舗単価消費税]) * [MF].[仕入数量], [M_企業仕入先].[合計端数桁数], [M_企業仕入先].[合計端数処理区分])
           ELSE [MF].[店舗仕入金額]
 END AS [店舗金額]
,0 AS [伝票発行区分]
,[V_HF].[MST_消費税計算区分] AS [税出力区分]
,[V_HF].[店舗伝票金額_内税込] AS [合計金額]
,0 AS [選択ﾌﾗｸﾞ]
,1 AS [初回登録ﾌﾗｸﾞ]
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
,[V_HF].[MST_適格請求書発行事業者番号] AS [適格請求書発行事業者番号]
,ISNULL([V_HF].[返品元年月],'') AS [返品元年月]
,[V_HF].[MST_適格請求書_確認メッセージ] AS [適格請求書_確認メッセージ]
,[V_HF].[旧税率ﾌﾗｸﾞ]
,[V_HF].[店舗伝票金額_税抜] AS [合計欄_税抜合計]
,[V_HF].[店舗伝票金額_消費税] AS [合計欄_消費税]
,[V_HF].[店舗伝票金額_税込] AS [合計欄_税込合計]
,[V_HF].[店舗伝票金額_旧税率_税抜] AS [合計欄_旧税率_税抜合計]
,[V_HF].[店舗伝票金額_旧税率_消費税] AS [合計欄_旧税率_消費税]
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
,[V_HF].[改訂番号]
 FROM [VS_電子帳簿データHF_納品明細書_企業] AS V_HF WITH(NOLOCK)
 LEFT JOIN [S_電子帳簿データMF_納品明細書_企業] AS MF WITH(NOLOCK)
   ON  [V_HF].[企業CD] = [MF].[企業CD]
   AND [V_HF].[企業伝票番号] = [MF].[企業伝票番号]
 INNER JOIN [M_企業仕入先] WITH(NOLOCK)
   ON  [M_企業仕入先].[企業CD] = [V_HF].[企業CD]
   AND [M_企業仕入先].[仕入先CD] = [V_HF].[仕入先CD]
 INNER JOIN [M_企業修正] WITH(NOLOCK)
    ON [M_企業修正].[企業CD] = [V_HF].[企業CD]
 WHERE [V_HF].[企業CD] = :kigyoCode
   AND [V_HF].[精算仕入日] BETWEEN :targetDateFrom AND :targetDateTo
   AND [V_HF].[精算仕入日] > [M_企業修正].[電子帳簿利用開始年月_納品明細書]
SQL;

        $aspitSession = $this->getAspitSession();

        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());
        $parameterInfoList->addStrValue('serverName', gethostname());
        $parameterInfoList->addIntValue('shiiresakiNameKubun', $criteria['shiiresakiNameKubun']);
        $parameterInfoList->addIntValue('kigyoCode', $aspitSession->workComCode());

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
        if ($aspitSession->workUserType() == UserType::TENPO) {
            //店舗ログオン
            $sql .= ' AND [V_HF].[店舗CD] = :tenpoCode ';
            $parameterInfoList->addIntValue('tenpoCode', $aspitSession->workBrcCode());
        } else {
            //本部ログオン
            if ($criteria['tenpo'] != "0") {
                $sql .= ' AND [V_HF].[店舗CD] = :tenpoCode ';
                $parameterInfoList->addIntValue('tenpoCode', $criteria['tenpo']);
            }
        }

        //--------------------
        // 仕入先
        //--------------------
        if ($criteria['shiiresaki'] != "0") {
            $sql .= ' AND [V_HF].[仕入先CD] = :shiiresakiCode ';
            $parameterInfoList->addStrValue('shiiresakiCode', $criteria['shiiresaki']);
        }

        //--------------------
        // 仕入金額
        //--------------------
        if ($this->notEmpty($criteria['kingakuFrom'])) {
            $sql .= ' AND [V_HF].[店舗伝票金額_内税込] >= :kingakuFrom';
            $parameterInfoList->addIntValue('kingakuFrom', $criteria['kingakuFrom']);
        }
        if ($this->notEmpty($criteria['kingakuTo'])) {
            $sql .= ' AND [V_HF].[店舗伝票金額_内税込] <= :kingakuTo';
            $parameterInfoList->addIntValue('kingakuTo', $criteria['kingakuTo']);
        }

        //--------------------
        // 伝票番号
        //--------------------

        $denpyoNoList = [];
        switch ($criteria['denpyoNoMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($criteria['denpyoNoFrom'])) {
                    $sql .= ' AND [V_HF].[企業伝票番号] = :denpyoNoFrom';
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
                    $sql .= ' AND [V_HF].[企業伝票番号] IN (' . implode(',', $parameterList) . ')';
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($criteria['denpyoNoFrom'])) {
                    $sql .= ' AND [V_HF].[企業伝票番号] >= :denpyoNoFrom';
                    $parameterInfoList->addIntValue('denpyoNoFrom', $criteria['denpyoNoFrom']);
                }
                if ($this->notEmpty($criteria['denpyoNoTo'])) {
                    $sql .= ' AND [V_HF].[企業伝票番号] <= :denpyoNoTo';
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

//region SVS_納品明細書k、SVS_納品明細書4伝票k登録処理。（伝票を表示するボタン押下）

    /**
     * SVS_納品明細書k、SVS_納品明細書4伝票k登録処理。（伝票を表示するボタン押下）
     *
     * @param string $createDateTime [ワークテーブル].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertSVSTableOne(string $createDateTime, array $criteria): int
    {
        //事前削除
        $this->deleteWorkTable($createDateTime, $criteria['outputMethod']);
        if ($criteria['outputMethod'] == "0") {
            //INSERT実行（単票(6行明細)）
            return $this->insertSingleOneByCriteria($createDateTime, $criteria);
        } else {
            //INSERT実行（一覧(6行明細×4伝票)）
            return $this->insertListOneByCriteria($createDateTime, $criteria);
        }
    }

    /**
     * SVS_納品明細書kの登録処理。（伝票を表示するボタン押下）
     *
     *
     * @param string $createDateTime [SVS_納品明細書k].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertSingleOneByCriteria(string $createDateTime, array $criteria): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [SVS_納品明細書k]
([SESSIONID]
,[作成日時]
,[サーバー名]
,[企業CD]
,[企業名]
,[店舗CD]
,[店舗名]
,[部門CD]
,[部門名]
,[伝票番号]
,[伝票区分]
,[仕入先CD]
,[仕入先名]
,[営業所CD]
,[営業所名]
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
,[外税対象金額]
,[伝票消費税]
,[店舗伝票合計金額]
,[伝票合計金額]
,[選択ﾌﾗｸﾞ]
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
,[V_HF].[企業CD]
,[V_HF].[MST_企業名] AS [企業名]
,[V_HF].[店舗CD]
,[V_HF].[MST_店舗名] AS [店舗名]
,[V_HF].[部門CD]
,[V_HF].[MST_部門名] AS [部門名]
,[V_HF].[企業伝票番号] AS [伝票番号]
,[V_HF].[伝票区分]
,[V_HF].[仕入先CD]
,CASE :shiiresakiNameKubun
    WHEN 0 THEN [V_HF].[MST_仕入先名]
    WHEN 1 THEN [V_HF].[MST_仕入先略称]
 END AS [仕入先名]
,[V_HF].[営業所CD]
,[V_HF].[MST_営業所名] AS [営業所名]
,[V_HF].[精算仕入日]
,[V_HF].[発注日]
,[V_HF].[仕入日]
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
,CASE WHEN [V_HF].[伝票区分] = 1 THEN -1 ELSE 1 END * [MF].[仕入数量] AS [出荷数]
,CASE WHEN dbo.fn_GetGetsudo([V_HF].[精算仕入日],[M_企業仕入先].[締日],1) < [M_企業仕入先].[消費税計算方法切替月度]
          THEN [MF].[店舗仕入単価]
          ELSE CASE WHEN [V_HF].[MST_消費税計算方法区分] = 1 THEN [MF].[店舗税抜単価]
                    WHEN [V_HF].[MST_消費税計算方法区分] = 2 THEN [MF].[店舗税抜単価] + [MF].[店舗単価消費税]
                    ELSE 0
               END
 END AS [店舗単価]
,CASE WHEN [V_HF].[伝票区分] = 1 THEN -1 ELSE 1 END *
      CASE WHEN dbo.fn_GetGetsudo([V_HF].[精算仕入日],[M_企業仕入先].[締日],1) < [M_企業仕入先].[消費税計算方法切替月度]
                THEN [MF].[店舗仕入金額]
           WHEN [V_HF].[MST_消費税計算方法区分] = 1 AND [MF].[消費税区分] = 1
                THEN dbo.fn_金額計算_整数端数処理([MF].[店舗税抜単価] * [MF].[仕入数量], [M_企業仕入先].[合計端数桁数], [M_企業仕入先].[合計端数処理区分])
           WHEN [V_HF].[MST_消費税計算方法区分] = 2 AND [MF].[消費税区分] = 0
                THEN dbo.fn_金額計算_整数端数処理(([MF].[店舗税抜単価] + [MF].[店舗単価消費税]) * [MF].[仕入数量], [M_企業仕入先].[合計端数桁数], [M_企業仕入先].[合計端数処理区分])
           ELSE [MF].[店舗仕入金額]
 END AS [店舗金額]
,1 AS [伝票発行区分]
,[V_HF].[MST_消費税計算区分] AS [税出力区分]
,[V_HF].[店舗伝票金額_外税対象] AS [外税対象金額]
,[V_HF].[店舗伝票金額_外税消費税] AS [伝票消費税]
,[V_HF].[店舗伝票金額_内税込] AS [店舗伝票合計金額]
,[V_HF].[伝票金額_内税込] AS [伝票合計金額]
,0 AS [選択ﾌﾗｸﾞ]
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
,[V_HF].[MST_適格請求書発行事業者番号] AS [適格請求書発行事業者番号]
,ISNULL([V_HF].[返品元年月],'') AS [返品元年月]
,[V_HF].[MST_適格請求書_確認メッセージ] AS [適格請求書_確認メッセージ]
,[V_HF].[旧税率ﾌﾗｸﾞ]
,[V_HF].[店舗伝票金額_税抜] AS [合計欄_税抜合計]
,[V_HF].[店舗伝票金額_消費税] AS [合計欄_消費税]
,[V_HF].[店舗伝票金額_税込] AS [合計欄_税込合計]
,[V_HF].[店舗伝票金額_旧税率_税抜] AS [合計欄_旧税率_税抜合計]
,[V_HF].[店舗伝票金額_旧税率_消費税] AS [合計欄_旧税率_消費税]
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
,[V_HF].[改訂番号]
 FROM [VS_電子帳簿データHF_納品明細書_企業] AS V_HF WITH(NOLOCK)
 LEFT JOIN [S_電子帳簿データMF_納品明細書_企業] AS MF WITH(NOLOCK)
   ON  [V_HF].[企業CD] = [MF].[企業CD]
   AND [V_HF].[企業伝票番号] = [MF].[企業伝票番号]
 INNER JOIN [M_企業仕入先] WITH(NOLOCK)
   ON  [M_企業仕入先].[企業CD] = [V_HF].[企業CD]
   AND [M_企業仕入先].[仕入先CD] = [V_HF].[仕入先CD]
 INNER JOIN [M_企業修正] WITH(NOLOCK)
    ON [M_企業修正].[企業CD] = [V_HF].[企業CD]
 WHERE [V_HF].[企業CD] = :kigyoCode
   AND [V_HF].[企業伝票番号] = :denpyoNo
   AND [V_HF].[精算仕入日] > [M_企業修正].[電子帳簿利用開始年月_納品明細書]
SQL;

        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());
        $parameterInfoList->addStrValue('serverName', gethostname());
        $parameterInfoList->addStrValue('shiiresakiNameKubun', $criteria['shiiresakiNameKubun']);
        $parameterInfoList->addIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $parameterInfoList->addIntValue('denpyoNo', $criteria['denpyoNoFrom']);


        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        return $stmt->executeSql();
    }

    /**
     * SVS_納品明細書4伝票kの登録処理。（伝票を表示するボタン押下）
     *
     *
     * @param string $createDateTime [SVS_納品明細書k].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertListOneByCriteria(string $createDateTime, array $criteria): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [SVS_納品明細書4伝票k]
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
,[V_HF].[企業CD]
,[V_HF].[MST_企業名] AS [企業名]
,[V_HF].[店舗CD]
,[V_HF].[MST_店舗名] AS [店舗名]
,[V_HF].[部門CD]
,[V_HF].[MST_部門名] AS [部門名]
,1 AS [表示フラグ]
,0 AS [控ﾌﾗｸﾞ]
,0 AS [ページ数]
,[V_HF].[企業伝票番号] AS [伝票番号]
,[V_HF].[伝票区分]
,CASE WHEN [V_HF].[返品元年月] <> ''
   THEN '（返品元年月　' + LEFT([V_HF].[返品元年月], 4) + '年' + RIGHT([V_HF].[返品元年月], 2) + '月）'
   ELSE CASE WHEN [V_HF].[旧税率ﾌﾗｸﾞ] = 1
          THEN '（旧税率　' + FORMAT(CONVERT(datetime, [V_HF].[仕入日]), 'yyyy年MM月dd日') + '納品）'
          ELSE ''
        END
 END AS 伝票補足
,[V_HF].[仕入先CD]
,CASE :shiiresakiNameKubun
    WHEN 0 THEN [V_HF].[MST_仕入先名]
    WHEN 1 THEN [V_HF].[MST_仕入先略称]
 END AS [仕入先名]
,[V_HF].[営業所CD]
,[V_HF].[MST_営業所名] AS [営業所名]
,[V_HF].[科目CD]
,ISNULL([V_HF].[MST_科目名],'') AS [科目名称]
,[V_HF].[精算仕入日]
,[V_HF].[発注日]
,[V_HF].[仕入日]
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
,CASE WHEN [V_HF].[伝票区分] = 1 THEN -1 ELSE 1 END * [MF].[仕入数量] AS [出荷数]
,CASE WHEN dbo.fn_GetGetsudo([V_HF].[精算仕入日],[M_企業仕入先].[締日],1) < [M_企業仕入先].[消費税計算方法切替月度]
          THEN [MF].[店舗仕入単価]
          ELSE CASE WHEN [V_HF].[MST_消費税計算方法区分] = 1 THEN [MF].[店舗税抜単価]
                    WHEN [V_HF].[MST_消費税計算方法区分] = 2 THEN [MF].[店舗税抜単価] + [MF].[店舗単価消費税]
                    ELSE 0
               END
 END AS [店舗単価]
,CASE WHEN [V_HF].[伝票区分] = 1 THEN -1 ELSE 1 END *
      CASE WHEN dbo.fn_GetGetsudo([V_HF].[精算仕入日],[M_企業仕入先].[締日],1) < [M_企業仕入先].[消費税計算方法切替月度]
                THEN [MF].[店舗仕入金額]
           WHEN [V_HF].[MST_消費税計算方法区分] = 1 AND [MF].[消費税区分] = 1
                THEN dbo.fn_金額計算_整数端数処理([MF].[店舗税抜単価] * [MF].[仕入数量], [M_企業仕入先].[合計端数桁数], [M_企業仕入先].[合計端数処理区分])
           WHEN [V_HF].[MST_消費税計算方法区分] = 2 AND [MF].[消費税区分] = 0
                THEN dbo.fn_金額計算_整数端数処理(([MF].[店舗税抜単価] + [MF].[店舗単価消費税]) * [MF].[仕入数量], [M_企業仕入先].[合計端数桁数], [M_企業仕入先].[合計端数処理区分])
           ELSE [MF].[店舗仕入金額]
 END AS [店舗金額]
,0 AS [伝票発行区分]
,[V_HF].[MST_消費税計算区分] AS [税出力区分]
,[V_HF].[店舗伝票金額_内税込] AS [合計金額]
,0 AS [選択ﾌﾗｸﾞ]
,1 AS [初回登録ﾌﾗｸﾞ]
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
,[V_HF].[MST_適格請求書発行事業者番号] AS [適格請求書発行事業者番号]
,ISNULL([V_HF].[返品元年月],'') AS [返品元年月]
,[V_HF].[MST_適格請求書_確認メッセージ] AS [適格請求書_確認メッセージ]
,[V_HF].[旧税率ﾌﾗｸﾞ]
,[V_HF].[店舗伝票金額_税抜] AS [合計欄_税抜合計]
,[V_HF].[店舗伝票金額_消費税] AS [合計欄_消費税]
,[V_HF].[店舗伝票金額_税込] AS [合計欄_税込合計]
,[V_HF].[店舗伝票金額_旧税率_税抜] AS [合計欄_旧税率_税抜合計]
,[V_HF].[店舗伝票金額_旧税率_消費税] AS [合計欄_旧税率_消費税]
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
,[V_HF].[改訂番号]
 FROM [VS_電子帳簿データHF_納品明細書_企業] AS V_HF WITH(NOLOCK)
 LEFT JOIN [S_電子帳簿データMF_納品明細書_企業] AS MF WITH(NOLOCK)
   ON  [V_HF].[企業CD] = [MF].[企業CD]
   AND [V_HF].[企業伝票番号] = [MF].[企業伝票番号]
 INNER JOIN [M_企業仕入先] WITH(NOLOCK)
   ON  [M_企業仕入先].[企業CD] = [V_HF].[企業CD]
   AND [M_企業仕入先].[仕入先CD] = [V_HF].[仕入先CD]
 INNER JOIN [M_企業修正] WITH(NOLOCK)
    ON [M_企業修正].[企業CD] = [V_HF].[企業CD]
 WHERE [V_HF].[企業CD] = :kigyoCode
   AND [V_HF].[企業伝票番号] = :denpyoNo
   AND [V_HF].[精算仕入日] > [M_企業修正].[電子帳簿利用開始年月_納品明細書]
SQL;

        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());
        $parameterInfoList->addStrValue('serverName', gethostname());
        $parameterInfoList->addIntValue('shiiresakiNameKubun', $criteria['shiiresakiNameKubun']);
        $parameterInfoList->addIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $parameterInfoList->addIntValue('denpyoNo', $criteria['denpyoNoFrom']);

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
        //伝票別税種別合計情報を取得
        //SQL構築
        $sql = <<<SQL
SELECT
 企業CD
 ,伝票番号
 ,税出力区分
 ,SUM(店舗伝票合計金額) AS 合計金額
 ,SUM(合計欄_税抜合計) AS 合計欄_税抜合計
 ,SUM(合計欄_消費税) AS 合計欄_消費税
 ,SUM(合計欄_税込合計) AS 合計欄_税込合計
 ,SUM(合計欄_旧税率_税抜合計) AS 合計欄_旧税率_税抜合計
 ,SUM(合計欄_旧税率_消費税) AS 合計欄_旧税率_消費税
 ,SUM(合計欄_旧税率_税込合計) AS 合計欄_旧税率_税込合計
 ,SUM(合計欄_旧税率_内税込合計) AS 合計欄_旧税率_内税込合計
 ,MAX(CASE WHEN  合計欄_旧税率_税込合計  = 0 THEN 合計欄_軽減税率_税率値 ELSE 0 END) AS 合計欄_軽減税率_税率値
 ,SUM(合計欄_軽減税率_税抜合計) AS 合計欄_軽減税率_税抜合計
 ,SUM(合計欄_軽減税率_消費税) AS 合計欄_軽減税率_消費税
 ,SUM(合計欄_軽減税率_税込合計) AS 合計欄_軽減税率_税込合計
 ,SUM( 合計欄_軽減税率_内税込合計 ) AS 合計欄_軽減税率_内税込合計
 ,MAX(CASE WHEN  合計欄_旧税率_税込合計  = 0 THEN 合計欄_標準税率_税率値 ELSE 0 END) AS 合計欄_標準税率_税率値
 ,SUM(合計欄_標準税率_税抜合計) AS 合計欄_標準税率_税抜合計
 ,SUM(合計欄_標準税率_消費税) AS 合計欄_標準税率_消費税
 ,SUM(合計欄_標準税率_税込合計) AS 合計欄_標準税率_税込合計
 ,SUM(合計欄_標準税率_内税込合計) AS 合計欄_標準税率_内税込合計
 ,SUM(合計欄_非課税合計) AS 合計欄_非課税合計
 ,消費税計算方法区分
 ,消費税計算方法切替日
 ,旧税率ﾌﾗｸﾞ
 ,精算仕入日
FROM [SVS_納品明細書k] WITH(NOLOCK)
WHERE [SESSIONID] = :aspitId
  AND [作成日時] = :createDateTime
  AND [選択ﾌﾗｸﾞ] = 1
  AND [行番号] = 1
GROUP BY
 [企業CD]
,[伝票番号]
,[税出力区分]
,[消費税計算方法区分]
,[消費税計算方法切替日]
,[旧税率ﾌﾗｸﾞ]
,[精算仕入日]
,[精算仕入日]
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
UPDATE [SVS_納品明細書k]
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
DELETE FROM [SVS_納品明細書4伝票k]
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
 [SVS_納品明細書4伝票k] WITH (NOLOCK)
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
INSERT INTO [SVS_納品明細書4伝票k]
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
FROM [SVS_納品明細書4伝票k] WITH(NOLOCK)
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
                    $stmt->bindIntValue('lineNum', $xLineNum);
                    $stmt->bindStrValue('createDateTime', $createDateTime);
                    $stmt->bindStrValue('aspitId', $this->getAspitID());
                    $stmt->bindIntValue('kigyoCode', $data['企業CD']);
                    $stmt->bindIntValue('denpyoNo', $data['伝票番号']);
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
INSERT INTO [SVS_納品明細書4伝票k]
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
,[改訂番号]
FROM [SVS_納品明細書4伝票k] WITH(NOLOCK)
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
INSERT INTO [SVS_納品明細書4伝票k]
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
FROM [SVS_納品明細書4伝票k] WITH(NOLOCK)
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
        $stmt->bindIntValue('displayFlag', $isKamokuFlg ? 2 : 4);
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
INSERT INTO [SVS_納品明細書4伝票k]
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
FROM [SVS_納品明細書4伝票k] WITH(NOLOCK)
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
FROM [SVS_納品明細書4伝票k] WITH(NOLOCK)
WHERE [SESSIONID] = :aspitId
  AND [作成日時] = :createDateTime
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
                    $index = intdiv($tmpIdx, 2);
                    if ($tmpIdx % 2 === 0) {
                        $dataList[$index] = [
                            'displayFlag'   => ($tmpIdx === 0 ? 5 : 6),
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
INSERT INTO [SVS_納品明細書4伝票k]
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
FROM [SVS_納品明細書4伝票k] WITH(NOLOCK)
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
INSERT INTO [SVS_納品明細書4伝票k]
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
FROM [SVS_納品明細書4伝票k] WITH(NOLOCK)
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
FROM [SVS_納品明細書4伝票k] WITH (NOLOCK)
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
                $diffKeyArray = array_diff_assoc($row, $keyArray);
                foreach ($diffKeyArray as $diffKey => $diffValue) {
                    if ($diffKey !== "伝票番号") {
                        //改ページキーと一致しない値がある
                        $page = $page + 2;
                        $denpyoCnt = 0;
                        //改ページキーをリセット
                        $keyArray = $row;
                        break;
                    }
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
UPDATE [SVS_納品明細書4伝票k]
SET ﾍﾟｰｼﾞ数 = :page
FROM [SVS_納品明細書4伝票k] WITH(NOLOCK)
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
FROM [SVS_納品明細書4伝票k] WITH (NOLOCK)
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
UPDATE [SVS_納品明細書4伝票k]
SET 行番号 = 1
FROM [SVS_納品明細書4伝票k] WITH(NOLOCK)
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
            case "4":
                //4:1伝票を表示するボタン押下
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

            if ($this->getAspitSession()->workUserType() != UserType::TENPO) {
                //・店舗名
                $criteria = $requestData['tenpo'] == "0" ? '全ての店舗' : $requestData['tenpoName'];
                $criteriaList[] = ['name' => '店舗名', 'value' => $criteria];
            }

            //・仕入先名
            $criteria = $requestData['shiiresaki'] == "0" ? '全ての仕入先' : $requestData['shiiresakiName'];
            $criteriaList[] = ['name' => '仕入先名', 'value' => $criteria];

            //・仕入先名称種別
            $criteria = $requestData['shiiresakiNameKubun'] == "0" ? '正式名称' : '略称';
            $criteriaList[] = ['name' => '仕入先名称種別', 'value' => $criteria];

            if ($requestData['outputMethod'] == "1") {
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
,ログ.[処理ステータス名]
,ログ.[ファイル名]
,ログ.[保存先ファイルパス]
 FROM [L_電子帳簿納品明細書ログ] AS ログ WITH(NOLOCK)
 WHERE ログ.[作成日時] >= CONVERT(VARCHAR, DATEADD(DAY, -1 * :keepDays, GETDATE()), 111)
 AND ログ.[ComType] = :logonUserType
 AND ログ.[WkComType] = :workComType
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
        $stmt->bindIntValue('workComType', $aspitSession->workUserType());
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
UPDATE [W_納品明細書_企業] SET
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
