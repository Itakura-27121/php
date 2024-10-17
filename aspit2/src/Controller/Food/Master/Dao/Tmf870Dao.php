<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\Food\MControlDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\EnableFilter;
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Exception\AspitUnexpectedException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Api\Dao\SelectboxEigyoshoDao;
use App\Controller\Food\Api\Dao\SelectboxKigyoDao;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;
use App\Controller\Food\Master\Item\Tmf870Define;


/**
 * 「配送・締時間設定(基本)」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 24.7.4   V2A9-516 配送締め時間設定の簡素化について（s-1231） 新規作成 by 川村
 */
class Tmf870Dao extends BaseAspitFoodDao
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

    //region index等での利用を想定したメソッド群

    /**
     * 企業リストの存在チェック処理。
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

    /**
     * 営業所リストの存在チェック処理。
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistEigyoshoList(array $criteria): bool
    {
        $dao = new SelectboxEigyoshoDao($this->info);
        return $dao->selectExistList($criteria);
    }

    /**
     * 設定リストの取得処理。
     *
     * @return array 設定リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSettingList(): array
    {
        $settingList = [];

        //・明細の"即受け追加受注"列の表示判定（存在する場合は表示）
        //SQL構築
        $sql = <<<SQL
SELECT *
FROM [M_取引設定] WITH(NOLOCK)
WHERE [仕入先CD] = :workComCode
AND [追加配送区分] = 1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $this->getAspitSession()->workComCode());

        //存在チェック
        $settingList['existAdditionalJuchu'] = $stmt->selectExistData();

        return $settingList;
    }

    //endregion

    //region ワークテーブルの操作関連のメソッド群

    /**
     * ワークテーブル登録処理。
     *
     * @param string $createDateTime [WM_配送締時間基本設定].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkTable(string $createDateTime, array $criteria): int
    {
        //事前削除
        $this->deleteWorkTable($createDateTime);

        //INSERT実行
        $rowCount = $this->insertWorkByCriteria($createDateTime, $criteria);

        //UPDATE実行
        //・配送設定の更新
        if ($criteria['searchType'] === Tmf870Define::SEARCH_TYPE_HAISOU) {
            $this->updateWorkHaisou($createDateTime, $criteria);
        }

        //・締時間の更新
        $this->updateWorkShimeTime($createDateTime, $criteria);

        //・個別設定が無いワークを削除
        if ($criteria['customOnly'] === ExistsFilter::EXISTS) {
            $rowCount -= $this->deleteWorkTableByNonExistent($createDateTime, $criteria);
        }

        //・配送休日の更新
        if ($criteria['searchType'] === Tmf870Define::SEARCH_TYPE_HAISOU) {
            $this->updateWorkHolidays($createDateTime, $criteria);
        }

        //・行番号の更新
        $this->updateWorkRowNumber($createDateTime);

        return $rowCount;
    }

    /**
     * ワークテーブル事前削除
     *
     * @param string $createDateTime [WM_配送締時間基本設定].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkTable(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [WM_配送締時間基本設定]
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
     * ワークテーブル登録処理。
     * - 企業設定、営業所設定、店舗設定を別々で登録する
     *
     * @param string $createDateTime [WM_配送締時間基本設定].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkByCriteria(string $createDateTime, array $criteria): int
    {
        //SQL構築（※INSERT時(※3回)に、SELECT部分を企業設定、営業所設定、店舗設定用のSELECT文でreplaceする）
        $sql = <<<SQL
INSERT INTO [WM_配送締時間基本設定]
([作成日時]
,[AspitID]
,[仕入先CD]
,[企業CD]
,[営業所CD]
,[店舗CD]
,[仕入先営業所CD]
,[配送パターンCD]
,[参照区分]
,[コード]
,[名称]
,[上位名称]
,[追加配送区分]
)
SELECT '','',0,0,0,0,0,0,0,0,'','',0
SQL;
        //仕入先の絞り込み
        $sql .= ' WHERE [M_企業選択].[仕入先CD] = :workComCode';

        //店舗サブクエリの絞り込み
        $subQuery = $this->getSelectedTenpoSubQuery_shiiresaki($criteria['kigyoTenpo'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix', []);
        $sql .= <<<PARTS
 AND EXISTS
(SELECT * FROM ($subQuery) AS 店舗サブクエリ
 WHERE 店舗サブクエリ.[企業CD] = [M_店舗].[企業CD]
 AND 店舗サブクエリ.[店舗CD] = [M_店舗].[店舗CD]
)
PARTS;

        $aspitSession = $this->getAspitSession();
        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());
        $parameterInfoList->addIntValue('workComCode', $aspitSession->workComCode());
        $parameterInfoList->addIntValue('haisouPattern', $criteria['haisouPattern']);

        //---------------------------------------------------------
        // ここまでがINSERT～SELECT～FROM～JOIN～WHERE句固定条件の部分
        // 残りの条件は後述
        //---------------------------------------------------------

        //--------------------
        // 企業名
        //--------------------
        if ($criteria['kigyo'] !== '0') {
            $sql .= ' AND [M_企業選択].[企業CD] = :kigyoCode';
            $parameterInfoList->addIntValue('kigyoCode', $criteria['kigyo']);
        }

        //--------------------
        // 営業所名
        //--------------------
        if ($criteria['eigyosho'] !== '0') {
            $sql .= ' AND [M_仕入先営業所設定].[営業所CD] = :eigyoshoCode';
            $parameterInfoList->addIntValue('eigyoshoCode', $criteria['eigyosho']);
        }

        //--------------------
        // 店舗名
        //--------------------
        if (!in_array('0', $criteria['tenpo'])) {
            $partsList = [];
            for ($idx = 0; $idx < count($criteria['tenpo']); $idx++) {
                $tenpoParameter = ':tenpoPkey_' . str_pad((string)$idx, 4, '0', STR_PAD_LEFT);
                $parameterInfoList->addStrValue($tenpoParameter, $criteria['tenpo'][$idx]);
                $partsList[] = $tenpoParameter;
            }
            $sql .= " AND RIGHT('00000000' + CONVERT(VARCHAR, [M_店舗].[企業CD]), 8) + RIGHT('0000' + CONVERT(VARCHAR, [M_店舗].[店舗CD]), 4) IN (" . implode(',', $partsList) . ')';
        }

        //--------------------
        // 表示条件３行目（取引のある店舗データのみ表示／全て表示）
        //--------------------
        if ($criteria['activeTenpoOnly'] === ExistsFilter::EXISTS) {
            $sql .= <<<PARTS
 AND EXISTS
(SELECT * FROM [M_店舗仕入先選択] WITH(NOLOCK)
 WHERE [M_店舗仕入先選択].[企業CD] = [M_企業選択].[企業CD]
 AND [M_店舗仕入先選択].[仕入先CD] = [M_企業選択].[仕入先CD]
 AND [M_店舗仕入先選択].[店舗CD] = [M_店舗].[店舗CD]
)
PARTS;
        }

        //・SQL実行（企業設定、営業所設定、店舗設定の3回）
        //定数を展開する
        $def = function ($s) {
            return $s;
        };

        $selectList = [];
        //企業設定
        $selectList[] = <<<SQL
SELECT DISTINCT
 :createDateTime AS [作成日時]
,:aspitId AS [AspitID]
,[M_企業選択].[仕入先CD]
,[M_企業選択].[企業CD]
,0 AS [営業所CD]
,0 AS [店舗CD]
,0 AS [仕入先営業所CD]
,:haisouPattern AS [配送パターンCD]
,{$def(Tmf870Define::ROW_TYPE_KIGYO)} AS [参照区分]
,[M_企業選択].[企業CD] AS [コード]
,[M_企業].[企業略称] AS [名称]
,NULL AS [上位名称]
,ISNULL([M_取引設定].[追加配送区分], 0) AS [追加配送区分]
 FROM [M_企業選択] WITH(NOLOCK)
 INNER JOIN [M_企業] WITH(NOLOCK)
 ON [M_企業].[企業CD] = [M_企業選択].[企業CD]
 INNER JOIN [M_店舗] WITH(NOLOCK)
 ON [M_店舗].[企業CD] = [M_企業選択].[企業CD]
 LEFT JOIN [M_仕入先営業所設定] WITH(NOLOCK)
 ON [M_仕入先営業所設定].[企業CD] = [M_企業選択].[企業CD]
 AND [M_仕入先営業所設定].[仕入先CD] = [M_企業選択].[仕入先CD]
 AND [M_仕入先営業所設定].[店舗CD] = [M_店舗].[店舗CD]
 LEFT JOIN [M_取引設定] WITH(NOLOCK)
 ON [M_取引設定].[企業CD] = [M_企業選択].[企業CD]
 AND [M_取引設定].[仕入先CD] = [M_企業選択].[仕入先CD]
SQL;
        //営業所設定
        $selectList[] = <<<SQL
SELECT DISTINCT
 :createDateTime AS [作成日時]
,:aspitId AS [AspitID]
,[M_企業選択].[仕入先CD]
,[M_企業選択].[企業CD]
,ISNULL([M_仕入先営業所設定].[営業所CD], 0) AS [営業所CD]
,0 AS [店舗CD]
,ISNULL([M_仕入先営業所設定].[営業所CD], 0) AS [仕入先営業所CD]
,:haisouPattern AS [配送パターンCD]
,{$def(Tmf870Define::ROW_TYPE_EIGYOSHO)} AS [参照区分]
,ISNULL([M_仕入先営業所設定].[営業所CD], 0) AS [コード]
,ISNULL([M_仕入先営業所].[営業所略称], '') AS [名称]
,[M_企業].[企業略称] AS [上位名称]
,ISNULL([M_取引設定].[追加配送区分], 0) AS [追加配送区分]
 FROM [M_企業選択] WITH(NOLOCK)
 INNER JOIN [M_企業] WITH(NOLOCK)
 ON [M_企業].[企業CD] = [M_企業選択].[企業CD]
 INNER JOIN [M_店舗] WITH(NOLOCK)
 ON [M_店舗].[企業CD] = [M_企業選択].[企業CD]
 INNER JOIN [M_仕入先営業所設定] WITH(NOLOCK)
 ON [M_仕入先営業所設定].[企業CD] = [M_企業選択].[企業CD]
 AND [M_仕入先営業所設定].[仕入先CD] = [M_企業選択].[仕入先CD]
 AND [M_仕入先営業所設定].[店舗CD] = [M_店舗].[店舗CD]
 LEFT JOIN [M_仕入先営業所] WITH(NOLOCK)
 ON [M_仕入先営業所].[仕入先CD] = [M_仕入先営業所設定].[仕入先CD]
 AND [M_仕入先営業所].[営業所CD] = [M_仕入先営業所設定].[営業所CD]
 LEFT JOIN [M_取引設定] WITH(NOLOCK)
 ON [M_取引設定].[企業CD] = [M_企業選択].[企業CD]
 AND [M_取引設定].[仕入先CD] = [M_企業選択].[仕入先CD]
SQL;
        //店舗設定
        $selectList[] = <<<SQL
SELECT
 :createDateTime AS [作成日時]
,:aspitId AS [AspitID]
,[M_企業選択].[仕入先CD]
,[M_企業選択].[企業CD]
,0 AS [営業所CD]
,[M_店舗].[店舗CD]
,ISNULL([M_仕入先営業所設定].[営業所CD], 0) AS [仕入先営業所CD]
,:haisouPattern AS [配送パターンCD]
,{$def(Tmf870Define::ROW_TYPE_TENPO)} AS [参照区分]
,[M_店舗].[店舗CD] AS [コード]
,[M_店舗].[店舗名称] AS [名称]
,CASE WHEN [M_仕入先営業所設定].[営業所CD] > 0 THEN ISNULL([M_仕入先営業所].[営業所略称], '') ELSE [M_企業].[企業略称] END AS [上位名称]
,ISNULL([M_取引設定].[追加配送区分], 0) AS [追加配送区分]
 FROM [M_企業選択] WITH(NOLOCK)
 INNER JOIN [M_企業] WITH(NOLOCK)
 ON [M_企業].[企業CD] = [M_企業選択].[企業CD]
 INNER JOIN [M_店舗] WITH(NOLOCK)
 ON [M_店舗].[企業CD] = [M_企業選択].[企業CD]
 LEFT JOIN [M_仕入先営業所設定] WITH(NOLOCK)
 ON [M_仕入先営業所設定].[企業CD] = [M_企業選択].[企業CD]
 AND [M_仕入先営業所設定].[仕入先CD] = [M_企業選択].[仕入先CD]
 AND [M_仕入先営業所設定].[店舗CD] = [M_店舗].[店舗CD]
 LEFT JOIN [M_仕入先営業所] WITH(NOLOCK)
 ON [M_仕入先営業所].[仕入先CD] = [M_仕入先営業所設定].[仕入先CD]
 AND [M_仕入先営業所].[営業所CD] = [M_仕入先営業所設定].[営業所CD]
 LEFT JOIN [M_取引設定] WITH(NOLOCK)
 ON [M_取引設定].[企業CD] = [M_企業選択].[企業CD]
 AND [M_取引設定].[仕入先CD] = [M_企業選択].[仕入先CD]
SQL;
        $count = 0;
        foreach ($selectList as $select) {
            //プリペアドステートメント
            $stmt = $this->prepare(str_replace("SELECT '','',0,0,0,0,0,0,0,0,'','',0", $select, $sql));
            $stmt->bindParameterInfoList($parameterInfoList);
            $this->bindSelectedTenpoValue_shiiresaki($stmt, $criteria['kigyoTenpo'], $criteria['baseDate'], 'prefix', $aspitSession->workComCode(), $aspitSession->workBrcCode());
            $count += $stmt->executeSql();
        }
        return $count;
    }

    /**
     * ワークテーブルの配送設定更新処理。
     *
     * [WM_配送締時間基本設定]の以下の項目を更新
     * ・[納品日1]
     * ・[納品日2]
     * ・[納品日3]
     * ・[納品日4]
     * ・[納品日5]
     * ・[納品日6]
     * ・[納品日7]
     * ・[ピッキング日1]
     * ・[ピッキング日2]
     * ・[ピッキング日3]
     * ・[ピッキング日4]
     * ・[ピッキング日5]
     * ・[ピッキング日6]
     * ・[ピッキング日7]
     * ・[通常受注有無]
     * ・[追加受注有無]
     * ・[ピッキング有無]
     *
     * @param string $createDateTime [WM_配送締時間基本設定].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkHaisou(string $createDateTime, array $criteria)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE TMP SET
 [行番号] = NULL
 FROM [WM_配送締時間基本設定] AS TMP
 LEFT JOIN [M_配送基本2014] AS 個別配送 WITH(NOLOCK)
 ON 個別配送.[仕入先CD] = TMP.[仕入先CD]
 AND 個別配送.[企業CD] = TMP.[企業CD]
 AND 個別配送.[営業所CD] = TMP.[営業所CD]
 AND 個別配送.[店舗CD] = TMP.[店舗CD]
 AND 個別配送.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
 LEFT JOIN [M_配送基本2014] AS 営業所配送 WITH(NOLOCK)
 ON 営業所配送.[仕入先CD] = TMP.[仕入先CD]
 AND 営業所配送.[企業CD] = TMP.[企業CD]
 AND 営業所配送.[営業所CD] = TMP.[仕入先営業所CD]
 AND 営業所配送.[営業所CD] <> 0
 AND 営業所配送.[店舗CD] = 0
 AND 営業所配送.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
 LEFT JOIN [M_配送基本2014] AS 企業配送 WITH(NOLOCK)
 ON 企業配送.[仕入先CD] = TMP.[仕入先CD]
 AND 企業配送.[企業CD] = TMP.[企業CD]
 AND 企業配送.[営業所CD] = 0
 AND 企業配送.[店舗CD] = 0
 AND 企業配送.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
 LEFT JOIN [M_配送基本2014_追加] AS 個別配送_追加 WITH(NOLOCK)
 ON 個別配送_追加.[仕入先CD] = TMP.[仕入先CD]
 AND 個別配送_追加.[企業CD] = TMP.[企業CD]
 AND 個別配送_追加.[営業所CD] = TMP.[営業所CD]
 AND 個別配送_追加.[店舗CD] = TMP.[店舗CD]
 AND 個別配送_追加.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
 LEFT JOIN [M_配送基本2014_追加] AS 営業所配送_追加 WITH(NOLOCK)
 ON 営業所配送_追加.[仕入先CD] = TMP.[仕入先CD]
 AND 営業所配送_追加.[企業CD] = TMP.[企業CD]
 AND 営業所配送_追加.[営業所CD] = TMP.[仕入先営業所CD]
 AND 営業所配送_追加.[営業所CD] <> 0
 AND 営業所配送_追加.[店舗CD] = 0
 AND 営業所配送_追加.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
 LEFT JOIN [M_配送基本2014_追加] AS 企業配送_追加 WITH(NOLOCK)
 ON 企業配送_追加.[仕入先CD] = TMP.[仕入先CD]
 AND 企業配送_追加.[企業CD] = TMP.[企業CD]
 AND 企業配送_追加.[営業所CD] = 0
 AND 企業配送_追加.[店舗CD] = 0
 AND 企業配送_追加.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
 WHERE TMP.[作成日時] = :createDateTime
 AND TMP.[AspitID] = :aspitId
SQL;
        //表示情報：通常受注の場合True
        $isNormalJuchu = $criteria['juchuType'] === Tmf870Define::JUCHU_TYPE_NORMAL;

        //項目更新リスト（納品日1～7、ピッキング日1～7、通常受注有無、追加受注有無、ピッキング有無）
        $updateList = [];

        //・納品日1～7
        for ($i = 1; $i <= 7; $i++) {
            if ($isNormalJuchu) {
                //-- 通常受注
                $parts = <<<PARTS
 CASE WHEN 個別配送.[企業CD] > 0 THEN 個別配送.[納品日$i]
      WHEN 営業所配送.[企業CD] > 0 THEN 営業所配送.[納品日$i]
      ELSE 企業配送.[納品日$i]
 END
PARTS;
            } else {
                //-- 即受け追加受注
                $parts = <<<PARTS
 CASE WHEN 個別配送.[企業CD] > 0
        OR 個別配送_追加.[企業CD] > 0
        OR 営業所配送.[企業CD] > 0 AND 営業所配送_追加.[企業CD] IS NULL THEN 個別配送_追加.[納品日$i]
      WHEN 営業所配送_追加.[企業CD] > 0 THEN 営業所配送_追加.[納品日$i]
      ELSE 企業配送_追加.[納品日$i]
 END
PARTS;
            }
            $updateList[] = "[納品日$i] = $parts";
        }

        //・ピッキング日1～7
        for ($i = 1; $i <= 7; $i++) {
            if ($isNormalJuchu) {
                //-- 通常受注
                $parts = <<<PARTS
 CASE WHEN 個別配送.[企業CD] > 0 THEN 個別配送.[ﾋﾟｯｷﾝｸﾞ日$i]
      WHEN 営業所配送.[企業CD] > 0 THEN 営業所配送.[ﾋﾟｯｷﾝｸﾞ日$i]
      ELSE 企業配送.[ﾋﾟｯｷﾝｸﾞ日$i]
 END
PARTS;
            } else {
                //-- 即受け追加受注
                $parts = <<<PARTS
 CASE WHEN 個別配送.[企業CD] > 0
        OR 個別配送_追加.[企業CD] > 0
        OR 営業所配送.[企業CD] > 0 AND 営業所配送_追加.[企業CD] IS NULL THEN 個別配送_追加.[ﾋﾟｯｷﾝｸﾞ日$i]
      WHEN 営業所配送_追加.[企業CD] > 0 THEN 営業所配送_追加.[ﾋﾟｯｷﾝｸﾞ日$i]
      ELSE 企業配送_追加.[ﾋﾟｯｷﾝｸﾞ日$i]
 END
PARTS;
            }
            $updateList[] = "[ピッキング日$i] = $parts";
        }

        //・通常受注有無
        $list = [];
        for ($i = 1; $i <= 7; $i++) {
            $list[] = "個別配送.[納品日$i] IS NOT NULL";
        }
        $updateList[] = '[通常受注有無] = CASE WHEN ' . implode(' OR ', $list) . ' THEN 1 ELSE 0 END';

        //・追加受注有無
        $list = [];
        for ($i = 1; $i <= 7; $i++) {
            $list[] = "個別配送_追加.[納品日$i] IS NOT NULL";
        }
        $updateList[] = '[追加受注有無] = CASE WHEN ' . implode(' OR ', $list) . ' THEN 1 ELSE 0 END';

        //・ピッキング有無
        $list = [];
        for ($i = 1; $i <= 7; $i++) {
            if ($criteria['overwriteWithParent'] === EnableFilter::ENABLE) {
                //-- 表示条件：上位の設定情報を表示する
                if ($isNormalJuchu) {
                    //-- 通常受注
                    $parts = <<<PARTS
 CASE WHEN 個別配送.[企業CD] > 0 THEN ISNULL(個別配送.[ﾋﾟｯｷﾝｸﾞ日$i], -1)
      WHEN 営業所配送.[企業CD] > 0 THEN ISNULL(営業所配送.[ﾋﾟｯｷﾝｸﾞ日$i], -1)
      ELSE ISNULL(企業配送.[ﾋﾟｯｷﾝｸﾞ日$i], -1)
 END <> -1
PARTS;
                } else {
                    //-- 即受け追加受注
                    $parts = <<<PARTS
 CASE WHEN 個別配送_追加.[企業CD] > 0 THEN ISNULL(個別配送_追加.[ﾋﾟｯｷﾝｸﾞ日$i], -1)
      WHEN 営業所配送_追加.[企業CD] > 0 THEN ISNULL(営業所配送_追加.[ﾋﾟｯｷﾝｸﾞ日$i], -1)
      ELSE ISNULL(企業配送_追加.[ﾋﾟｯｷﾝｸﾞ日$i], -1)
 END <> -1
PARTS;
                }
            } else {
                //-- 表示条件：上位の設定情報を表示しない
                if ($isNormalJuchu) {
                    //-- 通常受注
                    $parts = "個別配送.[ﾋﾟｯｷﾝｸﾞ日$i] <> -1";
                } else {
                    //-- 即受け追加受注
                    $parts = "個別配送_追加.[ﾋﾟｯｷﾝｸﾞ日$i] <> -1";
                }
            }
            $list[] = $parts;
        }
        $updateList[] = '[ピッキング有無] = CASE WHEN ' . implode(' OR ', $list) . ' THEN 1 ELSE 0 END';

        //プリペアドステートメント
        $stmt = $this->prepare(str_replace('[行番号] = NULL', implode(',', $updateList), $sql));
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        $stmt->executeSql();
    }

    /**
     * ワークテーブルの締時間設定更新処理。
     *
     * [WM_配送締時間基本設定]の以下の項目を更新
     * ・[締時間1]
     * ・[締時間2]
     * ・[締時間3]
     * ・[締時間4]
     * ・[締時間5]
     * ・[締時間6]
     * ・[締時間7]
     * ・[通常受注有無] （「検索条件：締時間」の場合）
     * ・[追加受注有無] （「検索条件：締時間」の場合）
     *
     * @param string $createDateTime [WM_配送締時間基本設定].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkShimeTime(string $createDateTime, array $criteria)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE TMP SET
 [行番号] = NULL
 FROM [WM_配送締時間基本設定] AS TMP
 LEFT JOIN [M_発注締時間] AS 個別締時間
 ON 個別締時間.[仕入先CD] = TMP.[仕入先CD]
 AND 個別締時間.[企業CD] = TMP.[企業CD]
 AND 個別締時間.[営業所CD] = TMP.[営業所CD]
 AND 個別締時間.[店舗CD] = TMP.[店舗CD]
 AND 個別締時間.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
 LEFT JOIN [M_発注締時間] AS 営業所締時間
 ON 営業所締時間.[仕入先CD] = TMP.[仕入先CD]
 AND 営業所締時間.[企業CD] = TMP.[企業CD]
 AND 営業所締時間.[営業所CD] = TMP.[仕入先営業所CD]
 AND 営業所締時間.[営業所CD] <> 0
 AND 営業所締時間.[店舗CD] = 0
 AND 営業所締時間.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
 LEFT JOIN [M_発注締時間] AS 企業締時間
 ON 企業締時間.[仕入先CD] = TMP.[仕入先CD]
 AND 企業締時間.[企業CD] = TMP.[企業CD]
 AND 企業締時間.[営業所CD] = 0
 AND 企業締時間.[店舗CD] = 0
 AND 企業締時間.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
 LEFT JOIN [M_発注締時間_追加] AS 個別締時間_追加
 ON 個別締時間_追加.[仕入先CD] = TMP.[仕入先CD]
 AND 個別締時間_追加.[企業CD] = TMP.[企業CD]
 AND 個別締時間_追加.[営業所CD] = TMP.[営業所CD]
 AND 個別締時間_追加.[店舗CD] = TMP.[店舗CD]
 AND 個別締時間_追加.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
 LEFT JOIN [M_発注締時間_追加] AS 営業所締時間_追加
 ON 営業所締時間_追加.[仕入先CD] = TMP.[仕入先CD]
 AND 営業所締時間_追加.[企業CD] = TMP.[企業CD]
 AND 営業所締時間_追加.[営業所CD] = TMP.[仕入先営業所CD]
 AND 営業所締時間_追加.[営業所CD] <> 0
 AND 営業所締時間_追加.[店舗CD] = 0
 AND 営業所締時間_追加.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
 LEFT JOIN [M_発注締時間_追加] AS 企業締時間_追加
 ON 企業締時間_追加.[仕入先CD] = TMP.[仕入先CD]
 AND 企業締時間_追加.[企業CD] = TMP.[企業CD]
 AND 企業締時間_追加.[営業所CD] = 0
 AND 企業締時間_追加.[店舗CD] = 0
 AND 企業締時間_追加.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
 WHERE TMP.[作成日時] = :createDateTime
 AND TMP.[AspitID] = :aspitId
SQL;
        //１．[M_発注締時間]をサブクエリに置換（共通項がある部分をstr_replace()を活用して記述）
        $subQuery = <<<SQL
(SELECT
 [仕入先CD],[企業CD],[営業所CD],[店舗CD],[配送ﾊﾟﾀｰﾝCD]
,MAX([発注締時間]) AS 締時間
 FROM [M_発注締時間] WITH(NOLOCK)
 WHERE [当日納品区分] = 0 AND [発注日] = '9999/99/99'
 GROUP BY [仕入先CD],[企業CD],[営業所CD],[店舗CD],[配送ﾊﾟﾀｰﾝCD]
)
SQL;
        $sql = str_replace('[M_発注締時間]', $subQuery, $sql);

        //２．[M_発注締時間_追加]をサブクエリに置換（共通項がある部分をstr_replace()を活用して記述）
        $subQuery = <<<SQL
(SELECT
 [仕入先CD],[企業CD],[営業所CD],[店舗CD],[配送ﾊﾟﾀｰﾝCD]
,MAX([発注締時間]) AS 締時間
 FROM [M_発注締時間_追加] WITH(NOLOCK)
 WHERE [当日納品区分] = 0 AND [発注日] = '9999/99/99'
 GROUP BY [仕入先CD],[企業CD],[営業所CD],[店舗CD],[配送ﾊﾟﾀｰﾝCD]
)
SQL;
        $sql = str_replace('[M_発注締時間_追加]', $subQuery, $sql);

        //３．サブクエリのSELECT句を、発注曜日ごとの発注締時間に置換（共通項がある部分をstr_replace()を活用して記述）
        $selectList = [];
        for ($i = 1; $i <= 7; $i++) {
            $selectList[] = "MAX(CASE WHEN [発注曜日] = $i THEN [発注締時間] END) AS 締時間$i";
        }
        $sql = str_replace('MAX([発注締時間]) AS 締時間', implode(',', $selectList), $sql);

        //４．UPDATEする項目を構築
        //項目更新リスト（締時間1～7、通常受注有無、追加受注有無）
        $updateList = [];

        //・締時間1～7
        for ($i = 1; $i <= 7; $i++) {
            if ($criteria['juchuType'] === Tmf870Define::JUCHU_TYPE_NORMAL) {
                //-- 通常受注
                $parts = <<<PARTS
 CASE WHEN 個別締時間.[企業CD] > 0 THEN 個別締時間.[締時間$i]
      WHEN 営業所締時間.[企業CD] > 0 THEN 営業所締時間.[締時間$i]
      ELSE 企業締時間.[締時間$i]
 END
PARTS;
            } else {
                //-- 即受け追加受注
                $parts = <<<PARTS
 CASE WHEN 個別締時間.[企業CD] > 0
        OR 個別締時間_追加.[企業CD] > 0
        OR 営業所締時間.[企業CD] > 0 AND 営業所締時間_追加.[企業CD] IS NULL THEN 個別締時間_追加.[締時間$i]
      WHEN 営業所締時間_追加.[企業CD] > 0 THEN 営業所締時間_追加.[締時間$i]
      ELSE 企業締時間_追加.[締時間$i]
 END
PARTS;
            }
            $updateList[] = "[締時間$i] = $parts";
        }

        if ($criteria['searchType'] === Tmf870Define::SEARCH_TYPE_SHIME_TIME) {
            //「検索条件：締時間」の場合に更新する（「検索条件：配送」の場合は、配送設定更新処理で更新済み）

            //・通常受注有無
            $list = [];
            for ($i = 1; $i <= 7; $i++) {
                $list[] = "個別締時間.[締時間$i] IS NOT NULL";
            }
            $updateList[] = '[通常受注有無] = CASE WHEN ' . implode(' OR ', $list) . ' THEN 1 ELSE 0 END';

            //・追加受注有無
            $list = [];
            for ($i = 1; $i <= 7; $i++) {
                $list[] = "個別締時間_追加.[締時間$i] IS NOT NULL";
            }
            $updateList[] = '[追加受注有無] = CASE WHEN ' . implode(' OR ', $list) . ' THEN 1 ELSE 0 END';
        }

        //プリペアドステートメント
        $stmt = $this->prepare(str_replace('[行番号] = NULL', implode(',', $updateList), $sql));
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        $stmt->executeSql();
    }

    /**
     * ワークテーブルの配送休日更新処理。
     *
     * @param string $createDateTime [WM_配送締時間基本設定].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkHolidays(string $createDateTime, array $criteria)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE TMP SET
 [配送休日] = NULL
 FROM [WM_配送締時間基本設定] AS TMP
 LEFT JOIN [M_配送休日設定] AS 個別配送休日
 ON 個別配送休日.[仕入先CD] = TMP.[仕入先CD]
 AND 個別配送休日.[企業CD] = TMP.[企業CD]
 AND 個別配送休日.[営業所CD] = TMP.[営業所CD]
 AND 個別配送休日.[店舗CD] = TMP.[店舗CD]
 AND 個別配送休日.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
 LEFT JOIN [M_配送休日設定] AS 営業所配送休日
 ON 営業所配送休日.[仕入先CD] = TMP.[仕入先CD]
 AND 営業所配送休日.[企業CD] = TMP.[企業CD]
 AND 営業所配送休日.[営業所CD] = TMP.[仕入先営業所CD]
 AND 営業所配送休日.[営業所CD] <> 0
 AND 営業所配送休日.[店舗CD] = 0
 AND 営業所配送休日.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
 LEFT JOIN [M_配送休日設定] AS 企業配送休日
 ON 企業配送休日.[仕入先CD] = TMP.[仕入先CD]
 AND 企業配送休日.[企業CD] = TMP.[企業CD]
 AND 企業配送休日.[営業所CD] = 0
 AND 企業配送休日.[店舗CD] = 0
 AND 企業配送休日.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
 WHERE TMP.[作成日時] = :createDateTime
 AND TMP.[AspitID] = :aspitId
SQL;
        //１．[M_配送休日設定]をサブクエリに置換（共通項がある部分をstr_replace()を活用して記述）
        $subQuery = <<<SQL
(SELECT
 [仕入先CD],[企業CD],[営業所CD],[店舗CD],[配送ﾊﾟﾀｰﾝCD]
,STRING_AGG(CONCAT([第何曜日],[曜日]), '') WITHIN GROUP (ORDER BY [第何曜日],[曜日]) AS [配送休日]
 FROM [M_配送休日設定] WITH(NOLOCK)
 GROUP BY [仕入先CD],[企業CD],[営業所CD],[店舗CD],[配送ﾊﾟﾀｰﾝCD]
)
SQL;
        $sql = str_replace('[M_配送休日設定]', $subQuery, $sql);

        //２．配送休日の取得条件を構築
        //表示情報：通常受注の場合True
        $isNormalJuchu = $criteria['juchuType'] === Tmf870Define::JUCHU_TYPE_NORMAL;

        if ($criteria['overwriteWithParent'] === EnableFilter::ENABLE) {
            //-- 表示条件：上位の設定情報を表示する
            if ($isNormalJuchu) {
                //-- 通常受注
                $parts = <<<PARTS
 CASE WHEN EXISTS
     (SELECT * FROM [M_配送基本2014] AS 個別配送 WITH(NOLOCK)
      WHERE 個別配送.[仕入先CD] = TMP.[仕入先CD]
      AND 個別配送.[企業CD] = TMP.[企業CD]
      AND 個別配送.[営業所CD] = TMP.[営業所CD]
      AND 個別配送.[店舗CD] = TMP.[店舗CD]
      AND 個別配送.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
     )
      THEN 個別配送休日.[配送休日]
      WHEN EXISTS
     (SELECT * FROM [M_配送基本2014] AS 営業所配送 WITH(NOLOCK)
      WHERE 営業所配送.[仕入先CD] = TMP.[仕入先CD]
      AND 営業所配送.[企業CD] = TMP.[企業CD]
      AND 営業所配送.[営業所CD] = TMP.[仕入先営業所CD]
      AND 営業所配送.[営業所CD] <> 0
      AND 営業所配送.[店舗CD] = 0
      AND 営業所配送.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
     )
      THEN 営業所配送休日.[配送休日]
      ELSE 企業配送休日.[配送休日]
 END
PARTS;
            } else {
                //-- 即受け追加受注
                $parts = <<<PARTS
 CASE WHEN TMP.[通常受注有無] = 1 AND TMP.[追加受注有無] = 0
      THEN NULL
      WHEN EXISTS
     (SELECT * FROM [M_配送基本2014] AS 個別配送 WITH(NOLOCK)
      WHERE 個別配送.[仕入先CD] = TMP.[仕入先CD]
      AND 個別配送.[企業CD] = TMP.[企業CD]
      AND 個別配送.[営業所CD] = TMP.[営業所CD]
      AND 個別配送.[店舗CD] = TMP.[店舗CD]
      AND 個別配送.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
     )
      OR EXISTS
     (SELECT * FROM [M_配送基本2014] AS 営業所配送 WITH(NOLOCK)
      WHERE 営業所配送.[仕入先CD] = TMP.[仕入先CD]
      AND 営業所配送.[企業CD] = TMP.[企業CD]
      AND 営業所配送.[営業所CD] = TMP.[仕入先営業所CD]
      AND 営業所配送.[営業所CD] <> 0
      AND 営業所配送.[店舗CD] = 0
      AND 営業所配送.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
     )
      AND NOT EXISTS
     (SELECT * FROM [M_配送基本2014_追加] AS 営業所配送_追加 WITH(NOLOCK)
      WHERE 営業所配送_追加.[仕入先CD] = TMP.[仕入先CD]
      AND 営業所配送_追加.[企業CD] = TMP.[企業CD]
      AND 営業所配送_追加.[営業所CD] = TMP.[仕入先営業所CD]
      AND 営業所配送_追加.[営業所CD] <> 0
      AND 営業所配送_追加.[店舗CD] = 0
      AND 営業所配送_追加.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
     )
      OR NOT EXISTS
     (SELECT * FROM [M_配送基本2014_追加] AS 企業配送_追加 WITH(NOLOCK)
      WHERE 企業配送_追加.[仕入先CD] = TMP.[仕入先CD]
      AND 企業配送_追加.[企業CD] = TMP.[企業CD]
      AND 企業配送_追加.[営業所CD] = 0
      AND 企業配送_追加.[店舗CD] = 0
      AND 企業配送_追加.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
     )
      THEN 個別配送休日.[配送休日]
      WHEN EXISTS
     (SELECT * FROM [M_配送基本2014] AS 営業所配送 WITH(NOLOCK)
      WHERE 営業所配送.[仕入先CD] = TMP.[仕入先CD]
      AND 営業所配送.[企業CD] = TMP.[企業CD]
      AND 営業所配送.[営業所CD] = TMP.[仕入先営業所CD]
      AND 営業所配送.[営業所CD] <> 0
      AND 営業所配送.[店舗CD] = 0
      AND 営業所配送.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
     )
      THEN 営業所配送休日.[配送休日]
      ELSE 企業配送休日.[配送休日]
 END
PARTS;
            }
        } else {
            //-- 表示条件：上位の設定情報を表示しない
            if ($isNormalJuchu) {
                //-- 通常受注
                $parts = "CASE WHEN TMP.[通常受注有無] = 1 THEN 個別配送休日.[配送休日] ELSE NULL END";
            } else {
                //-- 即受け追加受注
                $parts = "CASE WHEN TMP.[追加受注有無] = 1 THEN 個別配送休日.[配送休日] ELSE NULL END";
            }
        }

        //プリペアドステートメント
        $stmt = $this->prepare(str_replace('[配送休日] = NULL', "[配送休日] = $parts", $sql));
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        $stmt->executeSql();
    }

    /**
     * 個別設定が存在しないワークテーブルを削除
     *
     * @param string $createDateTime [WM_配送締時間基本設定].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int DELETE件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkTableByNonExistent(string $createDateTime, array $criteria): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [WM_配送締時間基本設定]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;
        if ($criteria['juchuType'] === Tmf870Define::JUCHU_TYPE_NORMAL) {
            $sql .= ' AND [通常受注有無] = 0';
        } else {
            $sql .= ' AND [追加受注有無] = 0';
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        return $stmt->executeSql();
    }

    /**
     * ワークテーブルの行番号更新処理。
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkRowNumber(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WM_配送締時間基本設定] SET
 [行番号] = TMP.[行番号]
 FROM
(SELECT
 [WM_配送締時間基本設定].[作成日時]
,[WM_配送締時間基本設定].[AspitID]
,[WM_配送締時間基本設定].[仕入先CD]
,[WM_配送締時間基本設定].[企業CD]
,[WM_配送締時間基本設定].[営業所CD]
,[WM_配送締時間基本設定].[店舗CD]
,ROW_NUMBER() OVER (ORDER BY [WM_配送締時間基本設定].[企業CD],[WM_配送締時間基本設定].[仕入先営業所CD],[WM_配送締時間基本設定].[店舗CD]) AS 行番号
 FROM [WM_配送締時間基本設定]
 WHERE [WM_配送締時間基本設定].[作成日時] = :createDateTime
 AND [WM_配送締時間基本設定].[AspitID] = :aspitId
) AS TMP
 WHERE TMP.[作成日時] = [WM_配送締時間基本設定].[作成日時]
 AND TMP.[AspitID] = [WM_配送締時間基本設定].[AspitID]
 AND TMP.[仕入先CD] = [WM_配送締時間基本設定].[仕入先CD]
 AND TMP.[企業CD] = [WM_配送締時間基本設定].[企業CD]
 AND TMP.[営業所CD] = [WM_配送締時間基本設定].[営業所CD]
 AND TMP.[店舗CD] = [WM_配送締時間基本設定].[店舗CD]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        $stmt->executeSql();
    }

    /**
     * [WM_配送締時間基本設定]レコード取得処理（ページネーションあり）。
     *
     * @param string     $createDateTime [WM_配送締時間基本設定].[作成日時]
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
 FROM [WM_配送締時間基本設定] WITH(NOLOCK)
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
 [企業CD]
,[営業所CD]
,[店舗CD]
,[参照区分]
,[コード]
,[名称]
,[上位名称]
,[納品日1]
,[納品日2]
,[納品日3]
,[納品日4]
,[納品日5]
,[納品日6]
,[納品日7]
,[締時間1]
,[締時間2]
,[締時間3]
,[締時間4]
,[締時間5]
,[締時間6]
,[締時間7]
,[ピッキング日1]
,[ピッキング日2]
,[ピッキング日3]
,[ピッキング日4]
,[ピッキング日5]
,[ピッキング日6]
,[ピッキング日7]
,[配送休日]
,[通常受注有無]
,[ピッキング有無]
,[追加配送区分]
,[追加受注有無]
,[行番号]
 FROM [WM_配送締時間基本設定] WITH(NOLOCK)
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
        $data = $stmt->selectArrayData();

        //$dataの加工
        foreach ($data as &$row) {
            $row['配送休日表示'] = $this->getHolidaysString($row['配送休日']);
            $row['上位設定参照'] = $row['参照区分'] === Tmf870Define::ROW_TYPE_KIGYO ? '' : "※{$row['上位名称']}の設定と同じになります。";
        }
        $pagingData->data = $data;

        return $pagingData;
    }

    /**
     * [WM_配送締時間基本設定]単一レコード取得処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array 対象レコード
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectWorkByRowNumber(array $requestData): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [参照区分]
,[仕入先CD]
,[企業CD]
,[営業所CD]
,[店舗CD]
,[仕入先営業所CD]
,[配送パターンCD]
,[名称]
,[上位名称]
 FROM [WM_配送締時間基本設定] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [行番号] = :rowNumber
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $requestData['createDateTime']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('rowNumber', $requestData['rowNumber']);

        //１行の全項目取得
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //あり得ない
            throw new AspitDatabaseUnexpectedException();
        }
    }

    //endregion

    //region マスタテーブルの取得関連のメソッド群

    /**
     * 選択明細に紐づく更新対象レコード取得処理。
     *
     * @param array $workData 選択データ
     * @return array 対象レコード
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectTargetInfo(array $workData): array
    {
        //取得項目（初期値）
        $data = [
            '仕入先CD'       => $workData['仕入先CD'],
            '企業CD'         => $workData['企業CD'],
            '営業所CD'       => $workData['営業所CD'],
            '店舗CD'         => $workData['店舗CD'],
            '配送パターンCD' => $workData['配送パターンCD'],
            '企業名'         => '',
            '営業所名'       => '',
            '店舗名'         => '',
            '配送パターン名' => $workData['配送パターンCD'] === '0' ? '基本配送' : '',
            '名称'           => $workData['名称'],
            '上位名称'       => $workData['上位名称'],
        ];

        //取得項目の取得（存在しない場合は、初期値とする）
        //・企業名
        try {
            $sql = "SELECT [企業略称] FROM [M_企業] WITH(NOLOCK) WHERE [企業CD] = :kigyoCode AND [企業CD] > 0";
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $workData['企業CD']);
            //単一項目取得
            $data['企業名'] = $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
        }

        //・営業所名
        try {
            $sql = "SELECT [営業所略称] FROM [M_仕入先営業所] WITH(NOLOCK) WHERE [仕入先CD] = :shiiresakiCode AND [営業所CD] = :eigyoshoCode AND [営業所CD] > 0";
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('shiiresakiCode', $workData['仕入先CD']);
            $stmt->bindIntValue('eigyoshoCode', $workData['仕入先営業所CD']);
            //単一項目取得
            $data['営業所名'] = $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
        }

        //・店舗名
        try {
            $sql = "SELECT [店舗名称] FROM [M_店舗] WITH(NOLOCK) WHERE [企業CD] = :kigyoCode AND [店舗CD] = :tenpoCode AND [店舗CD] > 0";
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $workData['企業CD']);
            $stmt->bindIntValue('tenpoCode', $workData['店舗CD']);
            //単一項目取得
            $data['店舗名'] = $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
        }

        //・配送パターン名
        try {
            $sql = "SELECT [配送ﾊﾟﾀｰﾝ名称] FROM [M_仕入先配送ﾊﾟﾀｰﾝ] WITH(NOLOCK) WHERE [企業CD] = :kigyoCode AND [仕入先CD] = :shiiresakiCode AND [配送ﾊﾟﾀｰﾝCD] = :haisouPatternCode AND [配送ﾊﾟﾀｰﾝCD] > 0";
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $workData['企業CD']);
            $stmt->bindIntValue('shiiresakiCode', $workData['仕入先CD']);
            $stmt->bindIntValue('haisouPatternCode', $workData['配送パターンCD']);
            //単一項目取得
            $data['配送パターン名'] = $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
        }

        return $data;
    }

    /**
     * 通常受注の[M_配送基本2014]の存在チェック処理。
     *
     * @param array $workData 選択データ
     * @return bool
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistNormalHaisou(array $workData): bool
    {
        //[M_配送基本2014]を取得
        $haisou = $this->selectHaisouData($workData['仕入先CD'], $workData['企業CD'], $workData['営業所CD'], $workData['店舗CD'], $workData['配送パターンCD']);
        //存在チェック
        return $this->notEmpty($haisou);
    }

    /**
     * 上位設定の配送のレコード取得処理。
     *
     * @param array $requestData   画面からのリクエストデータ
     * @param array $workData      選択データ
     * @param array $leadTimeList  リードタイムリスト（[0～7][当日～１４日前]）
     * @param array $pickingList   ピッキング日リスト（[0～7][当日～７日前]）
     * @param array $shimeTimeList 締時間リスト（[04:30～28:00]）
     * @return array 対象レコード（空の場合、上位設定非表示）
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitUnexpectedException 想定外のパラメータを検知
     */
    public function selectParentDataHaisou(array $requestData, array $workData, array $leadTimeList, array $pickingList, array $shimeTimeList): array
    {
        //取得項目（初期値）
        $data = [
            '納品日1'        => '-1',
            '納品日2'        => '-1',
            '納品日3'        => '-1',
            '納品日4'        => '-1',
            '納品日5'        => '-1',
            '納品日6'        => '-1',
            '納品日7'        => '-1',
            '締時間1'        => '',
            '締時間2'        => '',
            '締時間3'        => '',
            '締時間4'        => '',
            '締時間5'        => '',
            '締時間6'        => '',
            '締時間7'        => '',
            'ピッキング日1'  => '-1',
            'ピッキング日2'  => '-1',
            'ピッキング日3'  => '-1',
            'ピッキング日4'  => '-1',
            'ピッキング日5'  => '-1',
            'ピッキング日6'  => '-1',
            'ピッキング日7'  => '-1',
            '祝祭日休業設定' => Tmf870Define::PUBLIC_HOLIDAY_NORMAL,
        ];

        //参照テーブルの制御：[M_配送基本2014] or [M_配送基本2014_追加]、[M_発注締時間] or [M_発注締時間_追加]
        $isAdditional = $requestData['juchuType'] === Tmf870Define::JUCHU_TYPE_ADDITIONAL;

        //配送、締時間、配送休日の取得
        switch ($workData['参照区分']) {
            case Tmf870Define::ROW_TYPE_KIGYO:
                //上位設定が存在しない場合は空で返却（企業の上位設定は存在しない）
                return [];
            case Tmf870Define::ROW_TYPE_EIGYOSHO:
                //・配送（企業）
                $haisou = $this->selectHaisouData($workData['仕入先CD'], $workData['企業CD'], '0', '0', $workData['配送パターンCD'], $isAdditional);
                if ($this->notEmpty($haisou)) {
                    //・締時間（企業）
                    $shimeTime = $this->selectShimeTimeData($workData['仕入先CD'], $workData['企業CD'], '0', '0', $workData['配送パターンCD'], $isAdditional);
                    //・配送休日（企業）
                    $holidays = $this->selectHolidaysData($workData['仕入先CD'], $workData['企業CD'], '0', '0', $workData['配送パターンCD']);
                } else {
                    //上位設定が存在しないので空で返却
                    return [];
                }
                break;
            case Tmf870Define::ROW_TYPE_TENPO:
                //営業所設定が無ければ、企業設定を取得する
                //・配送（営業所）
                $haisou = $this->selectHaisouData($workData['仕入先CD'], $workData['企業CD'], $workData['仕入先営業所CD'], '0', $workData['配送パターンCD'], $isAdditional);
                if ($this->notEmpty($haisou)) {
                    //・締時間（営業所）
                    $shimeTime = $this->selectShimeTimeData($workData['仕入先CD'], $workData['企業CD'], $workData['仕入先営業所CD'], '0', $workData['配送パターンCD'], $isAdditional);
                    //・配送休日（営業所）
                    $holidays = $this->selectHolidaysData($workData['仕入先CD'], $workData['企業CD'], $workData['仕入先営業所CD'], '0', $workData['配送パターンCD']);
                } else {
                    //・配送（企業）
                    $haisou = $this->selectHaisouData($workData['仕入先CD'], $workData['企業CD'], '0', '0', $workData['配送パターンCD'], $isAdditional);
                    if ($this->notEmpty($haisou)) {
                        //・締時間（企業）
                        $shimeTime = $this->selectShimeTimeData($workData['仕入先CD'], $workData['企業CD'], '0', '0', $workData['配送パターンCD'], $isAdditional);
                        //・配送休日（企業）
                        $holidays = $this->selectHolidaysData($workData['仕入先CD'], $workData['企業CD'], '0', '0', $workData['配送パターンCD']);
                    } else {
                        //上位設定が存在しないので空で返却
                        return [];
                    }
                }
                break;
            default:
                //あり得ない
                throw new AspitUnexpectedException();
        }
        //取得結果で上書きする
        $data = array_merge($data, $haisou, $shimeTime);

        //表示用項目を設定
        for ($i = 1; $i <= 7; $i++) {
            $leadTime = $data["納品日$i"];

            //・納品日表示：曜日表示なし
            $data["納品日表示$i"] = $leadTimeList[0][$leadTime];

            //・締時間表示
            if ($leadTime !== '-1') {
                $leadTimeText = $leadTimeList[$i][$leadTime];
                //納品日の曜日部分を締時間に移動させる
                $pos = mb_strpos($leadTimeText, '（');
                if ($pos !== false) {
                    $abbr = mb_substr($leadTimeText, $pos + 1, 1);
                } else {
                    $abbr = '';
                }
                //納品日が指す曜日の締時間を取得
                $leadTimeWeekday = ($i - 1 - $leadTime % 7 + 7) % 7 + 1;
                $data["締時間表示$i"] = "{$abbr}　{$shimeTimeList[$data["締時間$leadTimeWeekday"]]}";
            } else {
                //リードタイム='-1'のとき表示しない
                $data["締時間表示$i"] = '';
            }

            //・ピッキング日表示
            if ($leadTime !== '-1') {
                $data["ピッキング日表示$i"] = mb_convert_kana($pickingList[$i][$data["ピッキング日$i"]], 'n');
            } else {
                //リードタイム='-1''のとき表示しない
                $data["ピッキング日表示$i"] = '';
            }
        }

        //配送休日を設定
        $data['配送休日'] = array_reduce($holidays, function ($carry, $item) {
            return $carry . $item['第何曜日'] . $item['曜日'];
        }, '');
        $data['配送休日表示'] = $this->getHolidaysString($data['配送休日']);

        return $data;
    }

    /**
     * 個別設定の配送のレコード取得処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @param array $workData    選択データ
     * @return array 対象レコード
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitUnexpectedException 想定外のパラメータを検知
     */
    public function selectSingleDataHaisou(array $requestData, array $workData): array
    {
        //取得項目（初期値）
        $data = [
            '納品日1'        => '-1',
            '納品日2'        => '-1',
            '納品日3'        => '-1',
            '納品日4'        => '-1',
            '納品日5'        => '-1',
            '納品日6'        => '-1',
            '納品日7'        => '-1',
            '締時間1'        => '',
            '締時間2'        => '',
            '締時間3'        => '',
            '締時間4'        => '',
            '締時間5'        => '',
            '締時間6'        => '',
            '締時間7'        => '',
            'ピッキング日1'  => '-1',
            'ピッキング日2'  => '-1',
            'ピッキング日3'  => '-1',
            'ピッキング日4'  => '-1',
            'ピッキング日5'  => '-1',
            'ピッキング日6'  => '-1',
            'ピッキング日7'  => '-1',
            '配送休日リスト' => [],
            '祝祭日休業設定' => Tmf870Define::PUBLIC_HOLIDAY_NORMAL,
        ];

        //配送休日リストの初期値（全てOFF）
        for ($week = 1; $week <= 5; $week++) {
            $weekData = [
                '第Ｎ曜日'   => (string)$week,
                '第Ｎ曜日名' => '第' . mb_convert_kana((string)$week, 'N') . '曜日',
            ];
            for ($i = 1; $i <= 7; $i++) {
                $weekData["配送休日$i"] = 0; //全てOFF
            }
            $data['配送休日リスト'][] = $weekData;
        }

        //参照テーブルの制御：[M_配送基本2014] or [M_配送基本2014_追加]、[M_発注締時間] or [M_発注締時間_追加]
        $isAdditional = $requestData['juchuType'] === Tmf870Define::JUCHU_TYPE_ADDITIONAL;

        //締時間を取得
        //・個別設定の締時間を取得
        $shimeTime = $this->selectShimeTimeData($workData['仕入先CD'], $workData['企業CD'], $workData['営業所CD'], $workData['店舗CD'], $workData['配送パターンCD'], $isAdditional);
        //・通常受注の場合、個別設定が無ければ上位設定を取得
        if (!$isAdditional) {
            switch ($workData['参照区分']) {
                case Tmf870Define::ROW_TYPE_KIGYO:
                    //上位設定無し
                    break;
                case Tmf870Define::ROW_TYPE_EIGYOSHO:
                    //・締時間（営業所 > 企業）
                    if (!$this->notEmpty($shimeTime)) {
                        $shimeTime = $this->selectShimeTimeData($workData['仕入先CD'], $workData['企業CD'], '0', '0', $workData['配送パターンCD']);
                    }
                    break;
                case Tmf870Define::ROW_TYPE_TENPO:
                    //・締時間（店舗 > 営業所 > 企業）
                    if (!$this->notEmpty($shimeTime)) {
                        $shimeTime = $this->selectShimeTimeData($workData['仕入先CD'], $workData['企業CD'], $workData['仕入先営業所CD'], '0', $workData['配送パターンCD']);
                        if (!$this->notEmpty($shimeTime)) {
                            $shimeTime = $this->selectShimeTimeData($workData['仕入先CD'], $workData['企業CD'], '0', '0', $workData['配送パターンCD']);
                        }
                    }
                    break;
                default:
                    //あり得ない
                    throw new AspitUnexpectedException();
            }
        }
        //取得結果で上書きする
        $data = array_merge($data, $shimeTime);

        //個別設定の場合、配送設定は取得しない
        if (!$requestData['isModifyButton']) {
            return $data;
        }

        //個別設定の配送を取得
        $haisou = $this->selectHaisouData($workData['仕入先CD'], $workData['企業CD'], $workData['営業所CD'], $workData['店舗CD'], $workData['配送パターンCD'], $isAdditional);
        //取得結果で上書きする
        $data = array_merge($data, $haisou);

        //個別設定の配送休日を取得
        $holidays = $this->selectHolidaysData($workData['仕入先CD'], $workData['企業CD'], $workData['営業所CD'], $workData['店舗CD'], $workData['配送パターンCD']);
        //配送休日のフラグを設定
        foreach ($data['配送休日リスト'] as &$row) {
            for ($i = 1; $i <= 7; $i++) {
                $exist = array_filter($holidays, function ($item) use ($row, $i) {
                    return $item['第何曜日'] === $row['第Ｎ曜日'] && $item['曜日'] === (string)$i;
                });
                $row["配送休日$i"] = $exist ? 1 : 0;
            }
        }

        return $data;
    }

    /**
     * 通常受注の[M_発注締時間]の存在チェック処理。
     *
     * @param array $workData 選択データ
     * @return bool
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistNormalShimeTime(array $workData): bool
    {
        //[M_発注締時間]を取得
        $shimeTime = $this->selectShimeTimeData($workData['仕入先CD'], $workData['企業CD'], $workData['営業所CD'], $workData['店舗CD'], $workData['配送パターンCD']);
        //存在チェック
        return $this->notEmpty($shimeTime);
    }

    /**
     * 上位設定の締時間のレコード取得処理。
     *
     * @param array $requestData   画面からのリクエストデータ
     * @param array $workData      選択データ
     * @param array $shimeTimeList 締時間リスト（[04:30～28:00]）
     * @return array 対象レコード（空の場合、上位設定非表示）
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitUnexpectedException 想定外のパラメータを検知
     */
    public function selectParentDataShimeTime(array $requestData, array $workData, array $shimeTimeList): array
    {
        //取得項目（初期値）
        $data = [
            '締時間1' => '',
            '締時間2' => '',
            '締時間3' => '',
            '締時間4' => '',
            '締時間5' => '',
            '締時間6' => '',
            '締時間7' => '',
        ];

        //参照テーブルの制御：[M_発注締時間] or [M_発注締時間_追加]
        $isAdditional = $requestData['juchuType'] === Tmf870Define::JUCHU_TYPE_ADDITIONAL;

        //締時間の取得
        switch ($workData['参照区分']) {
            case Tmf870Define::ROW_TYPE_KIGYO:
                //上位設定が存在しない場合は空で返却（企業の上位設定は存在しない）
                return [];
            case Tmf870Define::ROW_TYPE_EIGYOSHO:
                //・締時間（企業）
                $shimeTime = $this->selectShimeTimeData($workData['仕入先CD'], $workData['企業CD'], '0', '0', $workData['配送パターンCD'], $isAdditional);
                if (!$this->notEmpty($shimeTime)) {
                    //上位設定が存在しないので空で返却
                    return [];
                }
                break;
            case Tmf870Define::ROW_TYPE_TENPO:
                //営業所設定が無ければ、企業設定を取得する
                //・締時間（営業所）
                $shimeTime = $this->selectShimeTimeData($workData['仕入先CD'], $workData['企業CD'], $workData['仕入先営業所CD'], '0', $workData['配送パターンCD'], $isAdditional);
                if (!$this->notEmpty($shimeTime)) {
                    //・締時間（企業）
                    $shimeTime = $this->selectShimeTimeData($workData['仕入先CD'], $workData['企業CD'], '0', '0', $workData['配送パターンCD'], $isAdditional);
                    if (!$this->notEmpty($shimeTime)) {
                        //上位設定が存在しないので空で返却
                        return [];
                    }
                }
                break;
            default:
                //あり得ない
                throw new AspitUnexpectedException();
        }
        //取得結果で上書きする
        $data = array_merge($data, $shimeTime);

        //表示用項目を設定
        for ($i = 1; $i <= 7; $i++) {
            $data["締時間表示$i"] = $shimeTimeList[$data["締時間$i"]];
        }

        return $data;
    }

    /**
     * 個別設定の締時間のレコード取得処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @param array $workData    選択データ
     * @return array 対象レコード
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSingleDataShimeTime(array $requestData, array $workData): array
    {
        if ($requestData['isModifyButton']) {
            //設定修正
            //・参照テーブルの制御：[M_発注締時間] or [M_発注締時間_追加]
            $isAdditional = $requestData['juchuType'] === Tmf870Define::JUCHU_TYPE_ADDITIONAL;
            //・締時間の取得
            return $this->selectShimeTimeData($workData['仕入先CD'], $workData['企業CD'], $workData['営業所CD'], $workData['店舗CD'], $workData['配送パターンCD'], $isAdditional);
        } else {
            //個別設定
            //・初期値を返却
            return [
                '締時間1' => '',
                '締時間2' => '',
                '締時間3' => '',
                '締時間4' => '',
                '締時間5' => '',
                '締時間6' => '',
                '締時間7' => '',
            ];
        }
    }

    /**
     * [M_配送基本2014] or [M_配送基本2014_追加]のレコード取得処理。
     *
     * @param string $shiiresakiCode    仕入先CD
     * @param string $kigyoCode         企業CD
     * @param string $eigyoshoCode      営業所CD
     * @param string $tenpoCode         店舗CD
     * @param string $haisouPatternCode 配送パターンCD
     * @param bool   $isAdditional      true：{テーブル名}_追加 を参照する
     * @return array 対象レコード
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectHaisouData(string $shiiresakiCode, string $kigyoCode, string $eigyoshoCode, string $tenpoCode, string $haisouPatternCode, bool $isAdditional = false): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [納品日1]
,[納品日2]
,[納品日3]
,[納品日4]
,[納品日5]
,[納品日6]
,[納品日7]
,[ﾋﾟｯｷﾝｸﾞ日1] AS [ピッキング日1]
,[ﾋﾟｯｷﾝｸﾞ日2] AS [ピッキング日2]
,[ﾋﾟｯｷﾝｸﾞ日3] AS [ピッキング日3]
,[ﾋﾟｯｷﾝｸﾞ日4] AS [ピッキング日4]
,[ﾋﾟｯｷﾝｸﾞ日5] AS [ピッキング日5]
,[ﾋﾟｯｷﾝｸﾞ日6] AS [ピッキング日6]
,[ﾋﾟｯｷﾝｸﾞ日7] AS [ピッキング日7]
,[祝祭日休業設定]
 FROM [M_配送基本2014] WITH(NOLOCK)
 WHERE [仕入先CD] = :shiiresakiCode
 AND [企業CD] = :kigyoCode
 AND [営業所CD] = :eigyoshoCode
 AND [店舗CD] = :tenpoCode
 AND [配送ﾊﾟﾀｰﾝCD] = :haisouPatternCode
SQL;
        if ($isAdditional) {
            $sql = str_replace('[M_配送基本2014]', '[M_配送基本2014_追加]', $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('eigyoshoCode', $eigyoshoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        $stmt->bindIntValue('haisouPatternCode', $haisouPatternCode);
        //１行の全項目取得
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //空リストで返却
            return [];
        }
    }

    /**
     * [M_発注締時間] or [M_発注締時間_追加]のレコード取得処理。
     *
     * @param string $shiiresakiCode    仕入先CD
     * @param string $kigyoCode         企業CD
     * @param string $eigyoshoCode      営業所CD
     * @param string $tenpoCode         店舗CD
     * @param string $haisouPatternCode 配送パターンCD
     * @param bool   $isAdditional      true：{テーブル名}_追加 を参照する
     * @return array 対象レコード
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectShimeTimeData(string $shiiresakiCode, string $kigyoCode, string $eigyoshoCode, string $tenpoCode, string $haisouPatternCode, bool $isAdditional = false): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 MAX(CASE WHEN [発注曜日] = 1 THEN [発注締時間] END) AS 締時間1
,MAX(CASE WHEN [発注曜日] = 2 THEN [発注締時間] END) AS 締時間2
,MAX(CASE WHEN [発注曜日] = 3 THEN [発注締時間] END) AS 締時間3
,MAX(CASE WHEN [発注曜日] = 4 THEN [発注締時間] END) AS 締時間4
,MAX(CASE WHEN [発注曜日] = 5 THEN [発注締時間] END) AS 締時間5
,MAX(CASE WHEN [発注曜日] = 6 THEN [発注締時間] END) AS 締時間6
,MAX(CASE WHEN [発注曜日] = 7 THEN [発注締時間] END) AS 締時間7
 FROM [M_発注締時間] WITH(NOLOCK)
 WHERE [仕入先CD] = :shiiresakiCode
 AND [企業CD] = :kigyoCode
 AND [営業所CD] = :eigyoshoCode
 AND [店舗CD] = :tenpoCode
 AND [配送ﾊﾟﾀｰﾝCD] = :haisouPatternCode
 AND [当日納品区分] = 0
 AND [発注日] = '9999/99/99'
 GROUP BY [仕入先CD],[企業CD],[営業所CD],[店舗CD],[配送ﾊﾟﾀｰﾝCD]
SQL;
        if ($isAdditional) {
            $sql = str_replace('[M_発注締時間]', '[M_発注締時間_追加]', $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('eigyoshoCode', $eigyoshoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        $stmt->bindIntValue('haisouPatternCode', $haisouPatternCode);
        //１行の全項目取得
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //空リストで返却
            return [];
        }
    }

    /**
     * [M_配送休日設定]のレコード取得処理。
     *
     * @param string $shiiresakiCode    仕入先CD
     * @param string $kigyoCode         企業CD
     * @param string $eigyoshoCode      営業所CD
     * @param string $tenpoCode         店舗CD
     * @param string $haisouPatternCode 配送パターンCD
     * @return array 対象レコード
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectHolidaysData(string $shiiresakiCode, string $kigyoCode, string $eigyoshoCode, string $tenpoCode, string $haisouPatternCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [第何曜日]
,[曜日]
 FROM [M_配送休日設定] WITH(NOLOCK)
 WHERE [仕入先CD] = :shiiresakiCode
 AND [企業CD] = :kigyoCode
 AND [営業所CD] = :eigyoshoCode
 AND [店舗CD] = :tenpoCode
 AND [配送ﾊﾟﾀｰﾝCD] = :haisouPatternCode
 ORDER BY [第何曜日],[曜日]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('eigyoshoCode', $eigyoshoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        $stmt->bindIntValue('haisouPatternCode', $haisouPatternCode);
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * 配送休日の曜日変換処理。
     *
     * @param string|null $holidays 配送休日（2文字毎）
     * @return string 配送休日の文字列（例：配送休日 = '112356' → 第1日曜日、第2火曜日、第5金曜日）
     */
    private function getHolidaysString(?string $holidays): string
    {
        if (!$this->notEmpty($holidays) || strlen($holidays) % 2 !== 0) {
            //配送休日に設定無し
            return '';
        }
        return implode('、', array_map(
            function ($pair) {
                return '第' . $pair[0] . DateTimeUtility::getWeekdayAbbrByWeekdayNumber($pair[1]) . '曜日';
            }, str_split($holidays, 2)
        ));
    }

    //endregion

    //region セレクトボックス用のリスト取得メソッド

    /**
     * 締時間リスト取得処理。
     *
     * $shortFormatがfalseの場合、日付を跨る時刻を「28:00 (04:00)」のように出力する
     * $shortFormatがtrueの場合、「28:00」のようにして実時刻を付加しない
     *
     * @param bool $shortFormat 短いフォーマットにするかどうか
     * @return array 締時間リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSwitchTime(bool $shortFormat = false): array
    {
        //発注日切替時間
        $dao = new MControlDao($this->info);
        $switchTime = $dao->selectData()['発注日切替時間'];
        //間隔(分)
        $interval = 30;

        //・リストの作成（[発注日切替時間] + 30m, [発注日切替時間] + 60m,・・・, [発注日切替時間]）
        $options = [];
        $endTime = date_create_immutable($switchTime);
        $currentTime = $endTime->modify("+$interval minutes");
        $endTime = $endTime->modify('+1 day');
        while ($currentTime <= $endTime) {
            $time = $currentTime->format('H:i');
            $hour = (int)$currentTime->format('H');
            if ($time <= $switchTime) {
                if ($shortFormat) {
                    $formatTime = sprintf("%02d:%s", $hour + 24, $currentTime->format('i'));
                } else {
                    //日付を跨る場合は、「28:00 (04:00)」のようにする
                    $formatTime = sprintf("%02d:%s (%s)", $hour + 24, $currentTime->format('i'), $time);
                }
            } else {
                $formatTime = $time;
            }
            $options[$time] = $formatTime;
            $currentTime = $currentTime->modify("+$interval minutes");
        }
        return $options;
    }

    /**
     * リードタイム、ピッキング日のリスト取得処理。
     *
     * [-1 => '', 0 => '当日（月）', 1 => '前日（日）', 2 => '２日前（土）', 3 => '３日前（金）', …]のようなリストを返却する
     *
     * @param int $days        リストに含める日数（基本的に、リードタイム=14、ピッキング日=7）
     * @param int $baseWeekday 基準曜日（1:日～7:土）。1～7以外の場合、曜日は付与しない。
     * @return array リードタイムリスト、ピッキング日リスト
     */
    public function selectPreviousDaysList(int $days, int $baseWeekday = 0): array
    {
        $options = [];
        $options[-1] = ''; //休日
        for ($i = 0; $i <= $days; $i++) {
            switch ($i) {
                case 0:
                    $text = '当日';
                    break;
                case 1:
                    $text = '前日';
                    break;
                default:
                    $text = mb_convert_kana("{$i}日前", 'n');
                    break;
            }
            if ($baseWeekday >= 1 && $baseWeekday <= 7) {
                //基準曜日に対しての曜日を付与する
                $text .= '（' . DateTimeUtility::getWeekdayAbbrByWeekdayNumber((string)(($baseWeekday - 1 - $i % 7 + 7) % 7 + 1)) . '）';
            }
            $options[$i] = $text;
        }
        return $options;
    }

    //endregion

    //region getメソッドでの利用を想定したメソッド

    /**
     * 通常受注の配送更新前チェック結果の取得処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @param array $workData    選択データ
     * @return array [結果タイプ, 結果メッセージ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectValidationUpdateHaisou_normal(array $requestData, array $workData): array
    {
        //・[M_発注締時間]を取得
        $shimeTime1 = $this->selectShimeTimeData($workData['仕入先CD'], $workData['企業CD'], $workData['営業所CD'], $workData['店舗CD'], $workData['配送パターンCD']);
        //・[M_発注締時間_追加]を取得
        $shimeTime2 = $this->selectShimeTimeData($workData['仕入先CD'], $workData['企業CD'], $workData['営業所CD'], $workData['店舗CD'], $workData['配送パターンCD'], true);
        //・[M_配送基本2014]を取得（★画面入力値から取得★）
        $haisou1 = [];
        for ($i = 1; $i <= 7; $i++) {
            $haisou1["納品日$i"] = $requestData["leadTime_$i"] ?? '-1';
            $haisou1["ピッキング日$i"] = $requestData["picking_$i"] ?? '-1';
        }
        //・[M_配送基本2014_追加]を取得
        $haisou2 = $this->selectHaisouData($workData['仕入先CD'], $workData['企業CD'], $workData['営業所CD'], $workData['店舗CD'], $workData['配送パターンCD'], true);

        //・通常受注と追加受注の相関チェック
        $message = $this->validateNormalClosesBeforeAdditionalAndGetMessage($shimeTime1, $shimeTime2, $haisou1, $haisou2, Tmf870Define::SEARCH_TYPE_HAISOU, false);
        if ($this->notEmpty($message)) {
            //NG
            return [Tmf870Define::RESULT_TYPE_ERROR, $message];
        }

        //・ピッキング日の相関チェック
        $message = $this->validateExistPickingAndGetMessage($haisou1, $haisou2, false);
        if ($this->notEmpty($message)) {
            //NG
            return [Tmf870Define::RESULT_TYPE_ERROR, $message];
        }

        //OK
        return [Tmf870Define::RESULT_TYPE_VALID, ''];
    }

    /**
     * 追加受注の配送更新前チェック結果の取得処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @param array $workData    選択データ
     * @return array [結果タイプ, 結果メッセージ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectValidationUpdateHaisou_additional(array $requestData, array $workData): array
    {
        //・[M_発注締時間]を取得
        $shimeTime1 = $this->selectShimeTimeData($workData['仕入先CD'], $workData['企業CD'], $workData['営業所CD'], $workData['店舗CD'], $workData['配送パターンCD']);
        //・[M_発注締時間_追加]を取得
        $shimeTime2 = $this->selectShimeTimeData($workData['仕入先CD'], $workData['企業CD'], $workData['営業所CD'], $workData['店舗CD'], $workData['配送パターンCD'], true);
        //・[M_配送基本2014]を取得
        $haisou1 = $this->selectHaisouData($workData['仕入先CD'], $workData['企業CD'], $workData['営業所CD'], $workData['店舗CD'], $workData['配送パターンCD']);
        //・[M_配送基本2014_追加]を取得（★画面入力値から取得★）
        $haisou2 = [];
        for ($i = 1; $i <= 7; $i++) {
            $haisou2["納品日$i"] = $requestData["leadTime_$i"] ?? '-1';
            $haisou2["ピッキング日$i"] = $requestData["picking_$i"] ?? '-1';
        }

        //・通常受注と追加受注の相関チェック
        $message = $this->validateNormalClosesBeforeAdditionalAndGetMessage($shimeTime1, $shimeTime2, $haisou1, $haisou2, Tmf870Define::SEARCH_TYPE_HAISOU, true);
        if ($this->notEmpty($message)) {
            //NG
            return [Tmf870Define::RESULT_TYPE_ERROR, $message];
        }

        //・ピッキング日の相関チェック
        $message = $this->validateExistPickingAndGetMessage($haisou1, $haisou2, true);
        if ($this->notEmpty($message)) {
            //NG
            return [Tmf870Define::RESULT_TYPE_ERROR, $message];
        }

        //OK
        return [Tmf870Define::RESULT_TYPE_VALID, ''];
    }

    /**
     * 通常受注の締時間更新前チェック結果の取得処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @param array $workData    選択データ
     * @return array [結果タイプ, 結果メッセージ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectValidationUpdateShimeTime_normal(array $requestData, array $workData): array
    {
        //・[M_発注締時間]を取得（★画面入力値から取得★）
        $shimeTime1 = [];
        for ($i = 1; $i <= 7; $i++) {
            $shimeTime1["締時間$i"] = $requestData["shimeTime_$i"] ?? '';
        }
        //・[M_発注締時間_追加]を取得
        $shimeTime2 = $this->selectShimeTimeData($workData['仕入先CD'], $workData['企業CD'], $workData['営業所CD'], $workData['店舗CD'], $workData['配送パターンCD'], true);
        //・[M_配送基本2014]を取得
        $haisou1 = $this->selectHaisouData($workData['仕入先CD'], $workData['企業CD'], $workData['営業所CD'], $workData['店舗CD'], $workData['配送パターンCD']);
        //・[M_配送基本2014_追加]を取得
        $haisou2 = $this->selectHaisouData($workData['仕入先CD'], $workData['企業CD'], $workData['営業所CD'], $workData['店舗CD'], $workData['配送パターンCD'], true);

        if ($workData['参照区分'] === Tmf870Define::ROW_TYPE_KIGYO) {
            $eigyoshoHaisouList = $this->selectEigyoshoHaisouSetting($workData['企業CD'], $workData['仕入先CD'], $workData['配送パターンCD']);
            if ($eigyoshoHaisouList) {
                $message = $this->validateReferenceKigyoAndGetMessage($eigyoshoHaisouList, $shimeTime1);
                if ($this->notEmpty($message)) {
                    //NG
                    return [Tmf870Define::RESULT_TYPE_ERROR, $message];
                }
            }
            $tenpoHaisouList = $this->selectTenpoHaisouSetting($workData['企業CD'], $workData['仕入先CD'], $workData['配送パターンCD']);
            if ($tenpoHaisouList) {
                $message = $this->validateReferenceKigyoAndGetMessage($tenpoHaisouList, $shimeTime1);
                if ($this->notEmpty($message)) {
                    //NG
                    return [Tmf870Define::RESULT_TYPE_ERROR, $message];
                }
            }
        }

        //・配送設定の存在チェック
        $message = $this->validateExistHaisouAndGetMessage($shimeTime1, $haisou1);
        if ($this->notEmpty($message)) {
            //NG
            return [Tmf870Define::RESULT_TYPE_ERROR, $message];
        }

        //・通常受注と追加受注の相関チェック
        $message = $this->validateNormalClosesBeforeAdditionalAndGetMessage($shimeTime1, $shimeTime2, $haisou1, $haisou2, Tmf870Define::SEARCH_TYPE_SHIME_TIME, false);
        if ($this->notEmpty($message)) {
            //NG
            return [Tmf870Define::RESULT_TYPE_ERROR, $message];
        }

        //・締時間と臨時配送設定の相関チェック
        $specialHaisou = $this->selectSpecialHaisouByNonExistentShimeTime($workData['仕入先CD'], $workData['企業CD'], $workData['仕入先営業所CD'], $workData['店舗CD'], $workData['配送パターンCD']);
        $message = $this->validateExistSpecialHaisouAndGetMessage($shimeTime1, $specialHaisou);
        if ($this->notEmpty($message)) {
            //NG
            return [Tmf870Define::RESULT_TYPE_ERROR, $message];
        }

        //OK
        return [Tmf870Define::RESULT_TYPE_VALID, ''];
    }

    /**
     * 追加受注の締時間更新前チェック結果の取得処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array [結果タイプ, 結果メッセージ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectValidationUpdateShimeTime_additional(array $requestData, array $workData): array
    {
        //・[M_発注締時間]を取得
        $shimeTime1 = $this->selectShimeTimeData($workData['仕入先CD'], $workData['企業CD'], $workData['営業所CD'], $workData['店舗CD'], $workData['配送パターンCD']);
        //・[M_発注締時間_追加]を取得（★画面入力値から取得★）
        $shimeTime2 = [];
        for ($i = 1; $i <= 7; $i++) {
            $shimeTime2["締時間$i"] = $requestData["shimeTime_$i"] ?? '';
        }
        //・[M_配送基本2014]を取得
        $haisou1 = $this->selectHaisouData($workData['仕入先CD'], $workData['企業CD'], $workData['営業所CD'], $workData['店舗CD'], $workData['配送パターンCD']);
        //・[M_配送基本2014_追加]を取得
        $haisou2 = $this->selectHaisouData($workData['仕入先CD'], $workData['企業CD'], $workData['営業所CD'], $workData['店舗CD'], $workData['配送パターンCD'], true);

        //・配送設定の存在チェック
        $message = $this->validateExistHaisouAndGetMessage($shimeTime2, $haisou2);
        if ($this->notEmpty($message)) {
            //NG
            return [Tmf870Define::RESULT_TYPE_ERROR, $message];
        }

        //・通常受注と追加受注の相関チェック
        $message = $this->validateNormalClosesBeforeAdditionalAndGetMessage($shimeTime1, $shimeTime2, $haisou1, $haisou2, Tmf870Define::SEARCH_TYPE_SHIME_TIME, true);
        if ($this->notEmpty($message)) {
            //NG
            return [Tmf870Define::RESULT_TYPE_ERROR, $message];
        }

        //OK
        return [Tmf870Define::RESULT_TYPE_VALID, ''];
    }

    /**
     * 通常受注の配送削除前チェック結果の取得処理。
     *
     * @param array $workData 選択データ
     * @return array [結果タイプ, 結果メッセージ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectValidationDeleteHaisou_normal(array $workData): array
    {
        //・[M_発注締時間_追加]を取得
        $shimeTime2 = $this->selectShimeTimeData($workData['仕入先CD'], $workData['企業CD'], $workData['営業所CD'], $workData['店舗CD'], $workData['配送パターンCD'], true);
        //・[M_配送基本2014_追加]を取得
        $haisou2 = $this->selectHaisouData($workData['仕入先CD'], $workData['企業CD'], $workData['営業所CD'], $workData['店舗CD'], $workData['配送パターンCD'], true);

        if ($this->notEmpty($shimeTime2) || $this->notEmpty($haisou2)) {
            //即受け追加受注が存在する場合NG
            return [Tmf870Define::RESULT_TYPE_ERROR, "即受追加受注設定があるので削除できません。"];
        }

        //OK（確認）
        return [Tmf870Define::RESULT_TYPE_CONFIRM, "上位設定に準拠します。\n" . $this->getMessage(CODE_CONFIRM_DELETE)];
    }

    /**
     * 追加受注の配送削除前チェック結果の取得処理。
     *
     * @param array $workData 選択データ
     * @return array [結果タイプ, 結果メッセージ]
     * @throws AspitUnexpectedException 想定外のパラメータを検知
     */
    public function selectValidationDeleteHaisou_additional(array $workData): array
    {
        switch ($workData['参照区分']) {
            case Tmf870Define::ROW_TYPE_KIGYO:
                //OK（確認）
                return [Tmf870Define::RESULT_TYPE_CONFIRM, "上位設定に準拠します。\n" . $this->getMessage(CODE_CONFIRM_DELETE)];
            case Tmf870Define::ROW_TYPE_EIGYOSHO:
            case Tmf870Define::ROW_TYPE_TENPO:
                //OK（確認）
                return [Tmf870Define::RESULT_TYPE_CONFIRM, "即受け追加受注設定を削除すると発注入力済みのものが締められない可能性があります。\n" . $this->getMessage(CODE_CONFIRM_DELETE)];
            default:
                //あり得ない
                throw new AspitUnexpectedException();
        }
    }

    /**
     * 通常受注の締時間削除前チェック結果の取得処理。
     *
     * @param array $workData 選択データ
     * @return array [結果タイプ, 結果メッセージ]
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitUnexpectedException 想定外のパラメータを検知
     */
    public function selectValidationDeleteShimeTime_normal(array $workData): array
    {
        //・[M_発注締時間]を取得（上位設定を含む）
        $shimeTime1 = [];
        switch ($workData['参照区分']) {
            case Tmf870Define::ROW_TYPE_KIGYO:
                if ($this->selectExistsEigyoshoSettingData($workData['企業CD'], $workData['仕入先CD'], $workData['配送パターンCD'])) {
                    //営業所設定に配送設定:有 締時間設定：無 が存在する場合
                    return [Tmf870Define::RESULT_TYPE_ERROR, "営業所設定に配送設定があるので削除できません。"];
                }
                if ($this->selectExistsTenpoSettingData($workData['企業CD'], $workData['仕入先CD'], $workData['配送パターンCD'])) {
                    //店舗設定に配送設定:有 締時間設定：無 が存在する場合
                    return [Tmf870Define::RESULT_TYPE_ERROR, "店舗設定に配送設定があるので削除できません。"];
                }
                break;
            case Tmf870Define::ROW_TYPE_EIGYOSHO:
                //・締時間（企業）
                $shimeTime1 = $this->selectShimeTimeData($workData['仕入先CD'], $workData['企業CD'], '0', '0', $workData['配送パターンCD']);
                break;
            case Tmf870Define::ROW_TYPE_TENPO:
                //・締時間（営業所 > 企業）
                $shimeTime1 = $this->selectShimeTimeData($workData['仕入先CD'], $workData['企業CD'], $workData['仕入先営業所CD'], '0', $workData['配送パターンCD']);
                if (!$this->notEmpty($shimeTime1)) {
                    $shimeTime1 = $this->selectShimeTimeData($workData['仕入先CD'], $workData['企業CD'], '0', '0', $workData['配送パターンCD']);
                }
                break;
            default:
                //あり得ない
                throw new AspitUnexpectedException();
        }
        //・[M_発注締時間_追加]を取得
        $shimeTime2 = $this->selectShimeTimeData($workData['仕入先CD'], $workData['企業CD'], $workData['営業所CD'], $workData['店舗CD'], $workData['配送パターンCD'], true);
        //・[M_配送基本2014]を取得
        $haisou1 = $this->selectHaisouData($workData['仕入先CD'], $workData['企業CD'], $workData['営業所CD'], $workData['店舗CD'], $workData['配送パターンCD']);
        //・[M_配送基本2014_追加]を取得
        $haisou2 = $this->selectHaisouData($workData['仕入先CD'], $workData['企業CD'], $workData['営業所CD'], $workData['店舗CD'], $workData['配送パターンCD'], true);

        if ($this->notEmpty($shimeTime2) || $this->notEmpty($haisou2)) {
            //即受け追加受注が存在する場合NG
            return [Tmf870Define::RESULT_TYPE_ERROR, "即受追加受注設定があるので削除できません。"];
        }

        //・配送設定の存在チェック
        $message = $this->validateExistHaisouAndGetMessage($shimeTime1, $haisou1);
        if ($this->notEmpty($message)) {
            //NG
            return [Tmf870Define::RESULT_TYPE_ERROR, $message];
        }

        //・締時間と臨時配送設定の相関チェック
        $specialHaisou = $this->selectSpecialHaisouByNonExistentShimeTime($workData['仕入先CD'], $workData['企業CD'], $workData['仕入先営業所CD'], $workData['店舗CD'], $workData['配送パターンCD']);
        $message = $this->validateExistSpecialHaisouAndGetMessage($shimeTime1, $specialHaisou);
        if ($this->notEmpty($message)) {
            //NG
            return [Tmf870Define::RESULT_TYPE_ERROR, $message];
        }

        switch ($workData['参照区分']) {
            case Tmf870Define::ROW_TYPE_KIGYO:
                //OK（確認）
                return [Tmf870Define::RESULT_TYPE_CONFIRM, $this->getMessage(CODE_CONFIRM_DELETE)];
            case Tmf870Define::ROW_TYPE_EIGYOSHO:
            case Tmf870Define::ROW_TYPE_TENPO:
                //OK（確認）
                return [Tmf870Define::RESULT_TYPE_CONFIRM, "上位設定に準拠します。\n" . $this->getMessage(CODE_CONFIRM_DELETE)];
            default:
                //あり得ない
                throw new AspitUnexpectedException();
        }
    }

    /**
     * 追加受注の締時間削除前チェック結果の取得処理。
     *
     * @param array $workData 選択データ
     * @return array [結果タイプ, 結果メッセージ]
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitUnexpectedException 想定外のパラメータを検知
     */
    public function selectValidationDeleteShimeTime_additional(array $workData): array
    {
        //・[M_発注締時間_追加]を取得（上位設定を含む）
        $shimeTime2 = [];
        switch ($workData['参照区分']) {
            case Tmf870Define::ROW_TYPE_KIGYO:
                //企業に上位設定は存在しない
                break;
            case Tmf870Define::ROW_TYPE_EIGYOSHO:
                //・締時間（企業）
                $shimeTime2 = $this->selectShimeTimeData($workData['仕入先CD'], $workData['企業CD'], '0', '0', $workData['配送パターンCD'], true);
                break;
            case Tmf870Define::ROW_TYPE_TENPO:
                //・締時間（営業所 > 企業）
                $shimeTime2 = $this->selectShimeTimeData($workData['仕入先CD'], $workData['企業CD'], $workData['仕入先営業所CD'], '0', $workData['配送パターンCD'], true);
                if (!$this->notEmpty($shimeTime2)) {
                    $shimeTime2 = $this->selectShimeTimeData($workData['仕入先CD'], $workData['企業CD'], '0', '0', $workData['配送パターンCD'], true);
                }
                break;
            default:
                //あり得ない
                throw new AspitUnexpectedException();
        }
        //・[M_配送基本2014_追加]を取得
        $haisou2 = $this->selectHaisouData($workData['仕入先CD'], $workData['企業CD'], $workData['営業所CD'], $workData['店舗CD'], $workData['配送パターンCD'], true);

        //・配送設定の存在チェック
        $message = $this->validateExistHaisouAndGetMessage($shimeTime2, $haisou2);
        if ($this->notEmpty($message)) {
            //NG
            return [Tmf870Define::RESULT_TYPE_ERROR, $message];
        }

        switch ($workData['参照区分']) {
            case Tmf870Define::ROW_TYPE_KIGYO:
                //OK（確認）
                return [Tmf870Define::RESULT_TYPE_CONFIRM, $this->getMessage(CODE_CONFIRM_DELETE)];
            case Tmf870Define::ROW_TYPE_EIGYOSHO:
            case Tmf870Define::ROW_TYPE_TENPO:
                //OK（確認）
                if ($this->notEmpty($shimeTime2)) {
                    return [Tmf870Define::RESULT_TYPE_CONFIRM, "上位設定に準拠します。\n" . $this->getMessage(CODE_CONFIRM_DELETE)];
                } else {
                    return [Tmf870Define::RESULT_TYPE_CONFIRM, "上位の締時間設定が存在しない為、この設定を削除すると発注入力済みのものが締められない可能性があります。\n" . $this->getMessage(CODE_CONFIRM_DELETE)];
                }
            default:
                //あり得ない
                throw new AspitUnexpectedException();
        }
    }

    /**
     * 企業設定の締時間削除前チェック結果の取得処理。
     *
     * - 営業所設定が配送設定：有 締時間設定：無の場合エラー
     *
     * @param string $kigyoCode         企業CD
     * @param string $shiiresakiCode    仕入先CD
     * @param string $haisouPatternCode 配送パターンCD
     * @return bool
     * @throws AspitDatabaseException $haisoumonCode
     */
    private function selectExistsEigyoshoSettingData(string $kigyoCode, string $shiiresakiCode, string $haisouPatternCode): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
FROM [M_配送基本2014] AS 配送基本 WITH(NOLOCK)
LEFT JOIN [M_仕入先営業所設定] WITH (NOLOCK)
ON [M_仕入先営業所設定].[企業CD] = 配送基本.[企業CD]
AND [M_仕入先営業所設定].[仕入先CD] = 配送基本.[仕入先CD]
AND [M_仕入先営業所設定].[店舗CD] = 配送基本.[店舗CD]
WHERE 配送基本.[企業CD] = :kigyoCode
 AND 配送基本.[仕入先CD] = :shiiresakiCode
 AND 配送基本.[配送ﾊﾟﾀｰﾝCD] = :haisouPatternCode
 AND 配送基本.[店舗CD] = 0
 AND NOT EXISTS
(SELECT *
 FROM [M_発注締時間]
 WHERE [M_発注締時間].[企業CD] = 配送基本.[企業CD]
  AND [M_発注締時間].[仕入先CD] = 配送基本.[仕入先CD]
  AND [M_発注締時間].[配送ﾊﾟﾀｰﾝCD] = 配送基本.[配送ﾊﾟﾀｰﾝCD]
  AND [M_発注締時間].[営業所CD] = ISNULL([M_仕入先営業所設定].[営業所CD] ,配送基本.[営業所CD])
  AND [M_発注締時間].[店舗CD] = 0
  AND [当日納品区分] = 0
  AND [発注日] = '9999/99/99'
)
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
        $stmt->bindIntValue('haisouPatternCode', $haisouPatternCode);
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * 企業設定の締時間削除前チェック結果の取得処理。
     *
     *  - 営業所の配送設定：有、締時間設定：無 で店舗設定が配送設定：有 締時間設定：無の場合エラー
     *  - 店舗設定が配送設定：有 締時間設定：無 で紐づく営業所設定が存在しない場合エラー
     *  - 営業所の締時間設定：無 で店舗設定が配送設定：有 締時間設定：無の場合エラー
     *
     * @param string $kigyoCode         企業CD
     * @param string $shiiresakiCode    仕入先CD
     * @param string $haisouPatternCode 配送パターンCD
     * @return bool
     * @throws AspitDatabaseException $haisoumonCode
     */
    private function selectExistsTenpoSettingData(string $kigyoCode, string $shiiresakiCode, string $haisouPatternCode): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
FROM [M_配送基本2014] AS 配送基本 WITH(NOLOCK)
LEFT JOIN [M_店舗] WITH (NOLOCK)
ON [M_店舗].[企業CD] = 配送基本.[企業CD]
AND [M_店舗].[店舗CD] = 配送基本.[店舗CD]
LEFT JOIN [M_仕入先営業所設定] WITH (NOLOCK)
ON [M_仕入先営業所設定].[企業CD] = 配送基本.[企業CD]
AND [M_仕入先営業所設定].[仕入先CD] = 配送基本.[仕入先CD]
AND [M_仕入先営業所設定].[店舗CD] = 配送基本.[店舗CD]
WHERE 配送基本.[企業CD] = :kigyoCode
 AND 配送基本.[仕入先CD] = :shiiresakiCode
 AND 配送基本.[配送ﾊﾟﾀｰﾝCD] = :haisouPatternCode
 AND 配送基本.[営業所CD] = 0
 AND (EXISTS
(SELECT *
 FROM [M_配送基本2014]
 WHERE [M_配送基本2014].[企業CD] = 配送基本.[企業CD]
  AND [M_配送基本2014].[仕入先CD] = 配送基本.[仕入先CD]
  AND [M_配送基本2014].[配送ﾊﾟﾀｰﾝCD] = 配送基本.[配送ﾊﾟﾀｰﾝCD]
  AND [M_配送基本2014].[営業所CD] = ISNULL([M_仕入先営業所設定].[営業所CD] ,配送基本.[営業所CD])
  AND [M_配送基本2014].[店舗CD] = 0
)
AND NOT EXISTS
(SELECT *
 FROM [M_発注締時間]
 WHERE [M_発注締時間].[企業CD] = 配送基本.[企業CD]
  AND [M_発注締時間].[仕入先CD] = 配送基本.[仕入先CD]
  AND [M_発注締時間].[配送ﾊﾟﾀｰﾝCD] = 配送基本.[配送ﾊﾟﾀｰﾝCD]
  AND [M_発注締時間].[営業所CD] = ISNULL([M_仕入先営業所設定].[営業所CD] ,配送基本.[営業所CD])
  AND [M_発注締時間].[店舗CD] = 0
  AND [当日納品区分] = 0
  AND [発注日] = '9999/99/99'
)
AND NOT EXISTS
(SELECT *
 FROM [M_発注締時間]
 WHERE [M_発注締時間].[企業CD] = 配送基本.[企業CD]
  AND [M_発注締時間].[仕入先CD] = 配送基本.[仕入先CD]
  AND [M_発注締時間].[配送ﾊﾟﾀｰﾝCD] = 配送基本.[配送ﾊﾟﾀｰﾝCD]
  AND [M_発注締時間].[営業所CD] = 0
  AND [M_発注締時間].[店舗CD] = ISNULL([M_店舗].[店舗CD], 配送基本.[店舗CD])
  AND [当日納品区分] = 0
  AND [発注日] = '9999/99/99'
)
OR NOT EXISTS
(SELECT *
FROM [M_仕入先営業所設定]
WHERE [M_仕入先営業所設定].[企業CD] = 配送基本.[企業CD]
 AND [M_仕入先営業所設定].[仕入先CD] = 配送基本.[仕入先CD]
 AND [M_仕入先営業所設定].[店舗CD] = 配送基本.[店舗CD]
)
AND NOT EXISTS
(SELECT *
 FROM [M_発注締時間]
 WHERE [M_発注締時間].[企業CD] = 配送基本.[企業CD]
  AND [M_発注締時間].[仕入先CD] = 配送基本.[仕入先CD]
  AND [M_発注締時間].[配送ﾊﾟﾀｰﾝCD] = 配送基本.[配送ﾊﾟﾀｰﾝCD]
  AND [M_発注締時間].[営業所CD] = 0
  AND [M_発注締時間].[店舗CD] = ISNULL([M_店舗].[店舗CD], 配送基本.[店舗CD])
  AND [当日納品区分] = 0
  AND [発注日] = '9999/99/99'
)
OR NOT EXISTS
(SELECT *
 FROM [M_発注締時間]
 WHERE [M_発注締時間].[企業CD] = 配送基本.[企業CD]
  AND [M_発注締時間].[仕入先CD] = 配送基本.[仕入先CD]
  AND [M_発注締時間].[配送ﾊﾟﾀｰﾝCD] = 配送基本.[配送ﾊﾟﾀｰﾝCD]
  AND [M_発注締時間].[営業所CD] = ISNULL([M_仕入先営業所設定].[営業所CD] ,配送基本.[営業所CD])
  AND [M_発注締時間].[店舗CD] = 0
  AND [当日納品区分] = 0
  AND [発注日] = '9999/99/99'
)
AND NOT EXISTS
(SELECT *
 FROM [M_発注締時間]
 WHERE [M_発注締時間].[企業CD] = 配送基本.[企業CD]
  AND [M_発注締時間].[仕入先CD] = 配送基本.[仕入先CD]
  AND [M_発注締時間].[配送ﾊﾟﾀｰﾝCD] = 配送基本.[配送ﾊﾟﾀｰﾝCD]
  AND [M_発注締時間].[営業所CD] = 0
  AND [M_発注締時間].[店舗CD] = ISNULL([M_店舗].[店舗CD], 配送基本.[店舗CD])
  AND [当日納品区分] = 0
  AND [発注日] = '9999/99/99'
))
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
        $stmt->bindIntValue('haisouPatternCode', $haisouPatternCode);
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * 営業所設定の取得処理
     *
     * - 配送設定：有 締時間設定：無 の営業所設定を取得
     *
     * @param string $kigyoCode         企業CD
     * @param string $shiiresakiCode    仕入先CD
     * @param string $haisouPatternCode 配送パターンCD
     * @return array 結果
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectEigyoshoHaisouSetting(string $kigyoCode, string $shiiresakiCode, string $haisouPatternCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
配送基本.[納品日1]
,配送基本.[納品日2]
,配送基本.[納品日3]
,配送基本.[納品日4]
,配送基本.[納品日5]
,配送基本.[納品日6]
,配送基本.[納品日7]
FROM [M_配送基本2014] AS 配送基本 WITH(NOLOCK)
LEFT JOIN [M_仕入先営業所設定] WITH (NOLOCK)
ON [M_仕入先営業所設定].[企業CD] = 配送基本.[企業CD]
AND [M_仕入先営業所設定].[仕入先CD] = 配送基本.[仕入先CD]
AND [M_仕入先営業所設定].[店舗CD] = 配送基本.[店舗CD]
WHERE 配送基本.[企業CD] = :kigyoCode
 AND 配送基本.[仕入先CD] = :shiiresakiCode
 AND 配送基本.[配送ﾊﾟﾀｰﾝCD] = :haisouPatternCode
 AND 配送基本.[店舗CD] = 0
 AND NOT EXISTS (
 SELECT *
 FROM [M_発注締時間] WITH (NOLOCK)
 WHERE [M_発注締時間].[企業CD] = 配送基本.[企業CD]
  AND [M_発注締時間].[仕入先CD] = 配送基本.[仕入先CD]
  AND [M_発注締時間].[配送ﾊﾟﾀｰﾝCD] = 配送基本.[配送ﾊﾟﾀｰﾝCD]
  AND [M_発注締時間].[営業所CD] = ISNULL([M_仕入先営業所設定].[営業所CD], 配送基本.[営業所CD])
  AND [M_発注締時間].[店舗CD] = 0
  AND [M_発注締時間].[当日納品区分] = 0
  AND [M_発注締時間].[発注日] = '9999/99/99'
)
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
        $stmt->bindIntValue('haisouPatternCode', $haisouPatternCode);
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * 店舗設定の取得処理
     *
     * - 締時間設定：無 の営業所設定に紐づく配送設定：有 締時間設定：無 の店舗設定を取得
     * - 配送設定：有 締時間設定：無 の店舗設定を取得
     *
     * @param string $kigyoCode         企業CD
     * @param string $shiiresakiCode    仕入先CD
     * @param string $haisouPatternCode 配送パターンCD
     * @return array 結果
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectTenpoHaisouSetting(string $kigyoCode, string $shiiresakiCode, string $haisouPatternCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
FROM [M_配送基本2014] AS 配送基本 WITH(NOLOCK)
LEFT JOIN [M_店舗] WITH (NOLOCK)
ON [M_店舗].[企業CD] = 配送基本.[企業CD]
AND [M_店舗].[店舗CD] = 配送基本.[店舗CD]
LEFT JOIN [M_仕入先営業所設定] WITH (NOLOCK)
ON [M_仕入先営業所設定].[企業CD] = 配送基本.[企業CD]
AND [M_仕入先営業所設定].[仕入先CD] = 配送基本.[仕入先CD]
AND [M_仕入先営業所設定].[店舗CD] = 配送基本.[店舗CD]
WHERE 配送基本.[企業CD] = :kigyoCode
 AND 配送基本.[仕入先CD] = :shiiresakiCode
 AND 配送基本.[配送ﾊﾟﾀｰﾝCD] = :haisouPatternCode
 AND 配送基本.[営業所CD] = 0
 AND (EXISTS
(SELECT *
 FROM [M_配送基本2014]
 WHERE [M_配送基本2014].[企業CD] = 配送基本.[企業CD]
  AND [M_配送基本2014].[仕入先CD] = 配送基本.[仕入先CD]
  AND [M_配送基本2014].[配送ﾊﾟﾀｰﾝCD] = 配送基本.[配送ﾊﾟﾀｰﾝCD]
  AND [M_配送基本2014].[営業所CD] = ISNULL([M_仕入先営業所設定].[営業所CD] ,配送基本.[営業所CD])
  AND [M_配送基本2014].[店舗CD] = 0
)
AND NOT EXISTS
(SELECT *
 FROM [M_発注締時間]
 WHERE [M_発注締時間].[企業CD] = 配送基本.[企業CD]
  AND [M_発注締時間].[仕入先CD] = 配送基本.[仕入先CD]
  AND [M_発注締時間].[配送ﾊﾟﾀｰﾝCD] = 配送基本.[配送ﾊﾟﾀｰﾝCD]
  AND [M_発注締時間].[営業所CD] = ISNULL([M_仕入先営業所設定].[営業所CD] ,配送基本.[営業所CD])
  AND [M_発注締時間].[店舗CD] = 0
  AND [当日納品区分] = 0
  AND [発注日] = '9999/99/99'
)
AND NOT EXISTS
(SELECT *
 FROM [M_発注締時間]
 WHERE [M_発注締時間].[企業CD] = 配送基本.[企業CD]
  AND [M_発注締時間].[仕入先CD] = 配送基本.[仕入先CD]
  AND [M_発注締時間].[配送ﾊﾟﾀｰﾝCD] = 配送基本.[配送ﾊﾟﾀｰﾝCD]
  AND [M_発注締時間].[営業所CD] = 0
  AND [M_発注締時間].[店舗CD] = ISNULL([M_店舗].[店舗CD], 配送基本.[店舗CD])
  AND [当日納品区分] = 0
  AND [発注日] = '9999/99/99'
)
OR NOT EXISTS
(SELECT *
FROM [M_仕入先営業所設定]
WHERE [M_仕入先営業所設定].[企業CD] = 配送基本.[企業CD]
 AND [M_仕入先営業所設定].[仕入先CD] = 配送基本.[仕入先CD]
 AND [M_仕入先営業所設定].[店舗CD] = 配送基本.[店舗CD]
)
AND NOT EXISTS
(SELECT *
 FROM [M_発注締時間]
 WHERE [M_発注締時間].[企業CD] = 配送基本.[企業CD]
  AND [M_発注締時間].[仕入先CD] = 配送基本.[仕入先CD]
  AND [M_発注締時間].[配送ﾊﾟﾀｰﾝCD] = 配送基本.[配送ﾊﾟﾀｰﾝCD]
  AND [M_発注締時間].[営業所CD] = 0
  AND [M_発注締時間].[店舗CD] = ISNULL([M_店舗].[店舗CD], 配送基本.[店舗CD])
  AND [当日納品区分] = 0
  AND [発注日] = '9999/99/99'
)
OR NOT EXISTS
(SELECT *
 FROM [M_発注締時間]
 WHERE [M_発注締時間].[企業CD] = 配送基本.[企業CD]
  AND [M_発注締時間].[仕入先CD] = 配送基本.[仕入先CD]
  AND [M_発注締時間].[配送ﾊﾟﾀｰﾝCD] = 配送基本.[配送ﾊﾟﾀｰﾝCD]
  AND [M_発注締時間].[営業所CD] = ISNULL([M_仕入先営業所設定].[営業所CD] ,配送基本.[営業所CD])
  AND [M_発注締時間].[店舗CD] = 0
  AND [当日納品区分] = 0
  AND [発注日] = '9999/99/99'
)
AND NOT EXISTS
(SELECT *
 FROM [M_発注締時間]
 WHERE [M_発注締時間].[企業CD] = 配送基本.[企業CD]
  AND [M_発注締時間].[仕入先CD] = 配送基本.[仕入先CD]
  AND [M_発注締時間].[配送ﾊﾟﾀｰﾝCD] = 配送基本.[配送ﾊﾟﾀｰﾝCD]
  AND [M_発注締時間].[営業所CD] = 0
  AND [M_発注締時間].[店舗CD] = ISNULL([M_店舗].[店舗CD], 配送基本.[店舗CD])
  AND [当日納品区分] = 0
  AND [発注日] = '9999/99/99'
))
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
        $stmt->bindIntValue('haisouPatternCode', $haisouPatternCode);
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * 営業所、店舗設定の締時間更新前チェック結果の取得処理。
     *
     * - 営業所、店舗設定が締時間を空欄にした曜日を参照している場合エラー
     *
     * @param array $settingList 営業所、店舗設定
     * @param array $shimeTime   画面入力値
     * @return string 結果メッセージ
     */
    private function validateReferenceKigyoAndGetMessage(array $settingList, array $shimeTime): string
    {
        $resultMessage = '';
        foreach ($settingList as $settingRow) {
            for ($i = 1; $i <= 7; $i++) {
                if ($settingRow["納品日$i"] !== '-1') {
                    $shimeTimeNum = ($i - 1 - $settingRow["納品日$i"] % 7 + 7) % 7 + 1;
                    if ($shimeTime["締時間$shimeTimeNum"] === '') {
                        $resultMessage = '営業所、店舗に配送設定があるので締時間を空欄にできません。';
                    }
                }
            }
        }
        return $resultMessage;
    }

    /**
     * 配送設定の存在チェックと結果メッセージ取得処理
     *
     * - 締時間設定が存在しておらず配送設定が存在している場合エラー
     *
     * @param array $shimeTime [M_発注締時間]
     * @param array $haisou    [M_配送基本2014]
     * @return string 結果メッセージ
     */
    private function validateExistHaisouAndGetMessage(array $shimeTime, array $haisou): string
    {
        if (!$this->notEmpty($haisou)) {
            //配送設定が存在しない場合OK
            return '';
        }

        //締時間設定が存在せず、配送設定が存在する曜日を抽出
        $weekdayList = [];
        for ($i = 1; $i <= 7; $i++) {
            if (!$this->notEmpty($shimeTime["締時間$i"]) && $haisou["納品日$i"] !== '-1') {
                $weekdayList[] = DateTimeUtility::getWeekdayAbbrByWeekdayNumber((string)$i) . '曜日';
            }
        }
        if ($this->notEmpty($weekdayList)) {
            return implode('、', $weekdayList) . "\nには個別の配送設定が存在するため、締時間の設定が必要です。";
        }

        //OK
        return '';
    }

    /**
     * 通常受注の先締めチェックと結果メッセージ取得処理
     *
     * - 通常受注設定が存在しておらず追加受注設定が存在する場合エラー
     * - 通常受注設定より追加受注設定が先に締められる場合エラー
     * - 通常受注設定と追加受注設定のどちらか片方が休日の場合エラー
     *
     * @param array  $shimeTime1   [M_発注締時間]
     * @param array  $shimeTime2   [M_発注締時間_追加]
     * @param array  $haisou1      [M_配送基本2014]
     * @param array  $haisou2      [M_配送基本2014_追加]
     * @param string $searchType   配送 or 締時間 の更新時
     * @param bool   $isAdditional false:通常受注の更新、true:追加受注の更新
     * @return string 結果メッセージ
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function validateNormalClosesBeforeAdditionalAndGetMessage(array $shimeTime1, array $shimeTime2, array $haisou1, array $haisou2, string $searchType, bool $isAdditional): string
    {
        if (!$isAdditional && (!$this->notEmpty($shimeTime2) || !$this->notEmpty($haisou2))) {
            //通常受注 → 追加受注が存在しない場合OK
            return '';
        }
        if ($isAdditional && (!$this->notEmpty($shimeTime1) || !$this->notEmpty($haisou1))) {
            //追加受注 → 通常受注が存在しない場合NG
            return "通常受注が未設定です。\n即受け追加受注は設定できません。";
        }

        $leadTimeList = $this->selectPreviousDaysList(14);
        $shimeTimeList = ['' => ''] + $this->selectSwitchTime(true);

        for ($i = 1; $i <= 7; $i++) {
            //リードタイムを取得
            $leadTime1 = $haisou1["納品日$i"] ?? '-1';
            $leadTime2 = $haisou2["納品日$i"] ?? '-1';
            //締時間を取得（[M_配送基本2014]のリードタイムが示す曜日を基準とする）
            $baseWeekday = $leadTime1 !== '-1' ? ($i - 1 - $leadTime1 % 7 + 7) % 7 + 1 : $i;
            $switchTime1 = $shimeTimeList[$shimeTime1["締時間$baseWeekday"]];
            $switchTime2 = $shimeTimeList[$shimeTime2["締時間$baseWeekday"]];

            if ($leadTime1 !== '-1') {
                //指定有りの場合、以下のいずれか満たすときNG
                // 1.通常受注リードタイム < 追加受注リードタイム
                // 2.通常受注リードタイム = 追加受注リードタイム かつ 通常受注締時間 >= 追加受注締時間
                if ($leadTime1 < $leadTime2 || $leadTime1 === $leadTime2 && $switchTime1 >= $switchTime2) {
                    //NG
                    if ($searchType === Tmf870Define::SEARCH_TYPE_HAISOU) {
                        $weekdayName = DateTimeUtility::getWeekdayAbbrByWeekdayNumber((string)$i) . '曜日';
                        $str = $isAdditional ? $leadTimeList[$leadTime2] : $leadTimeList[$leadTime1];
                    } else {
                        $weekdayName = DateTimeUtility::getWeekdayAbbrByWeekdayNumber((string)$baseWeekday) . '曜日';
                        $str = $isAdditional ? $switchTime2 : $switchTime1;
                    }
                    $around = $isAdditional ? '後' : '前';
                    return "同一納品日に対しては、通常受注が先に締まるように設定する必要があります。\n{$weekdayName}の設定を「{$str}」より{$around}に修正してください。";
                }
            } else {
                //-1(休日)の場合、追加受注が休日でないときNG
                if ($leadTime2 !== '-1') {
                    //NG
                    $weekdayName = DateTimeUtility::getWeekdayAbbrByWeekdayNumber((string)$i) . '曜日';
                    if ($isAdditional) {
                        return "{$weekdayName}は通常受注が休日設定されています。\n即受け追加受注は設定できません。";
                    } else {
                        return "{$weekdayName}は即受け追加受注が設定されています。\n通常受注は休日に設定できません。";
                    }
                }
            }
        }

        //OK
        return '';
    }

    /**
     * ピッキング日の存在チェックと結果メッセージ取得処理
     *
     * - 通常受注設定のピッキング日が設定ありで追加受注設定のピッキング日が設定なしの場合エラー
     * - 通常受注設定のピッキング日が設定なしで追加受注設定のピッキング日が設定ありの場合エラー
     *
     * @param array $haisou1      [M_配送基本2014]
     * @param array $haisou2      [M_配送基本2014_追加]
     * @param bool  $isAdditional false:通常受注の更新、true:追加受注の更新
     * @return string 結果メッセージ
     */
    private function validateExistPickingAndGetMessage(array $haisou1, array $haisou2, bool $isAdditional): string
    {
        //対の配送設定が存在しない場合、チェックOKとする
        if (!$isAdditional && !$this->notEmpty($haisou2) || $isAdditional && !$this->notEmpty($haisou1)) {
            return '';
        }

        //ピッキング日1～7のうち、いずれかが設定ありかどうか判定する。
        $exist1 = (bool)array_filter($haisou1, function ($value, $key) {
            return strpos($key, 'ピッキング日') === 0 && $value !== '-1';
        }, ARRAY_FILTER_USE_BOTH);
        $exist2 = (bool)array_filter($haisou2, function ($value, $key) {
            return strpos($key, 'ピッキング日') === 0 && $value !== '-1';
        }, ARRAY_FILTER_USE_BOTH);

        //更新する受注によってメッセージ変更、片方が設定ありの場合NG
        if ($isAdditional) {
            //追加受注
            if ($exist1 && !$exist2) {
                return "通常受注でピッキング日が設定されているので、ピッキング日を設定してください。";
            }
            if (!$exist1 && $exist2) {
                return "通常受注でピッキング日が設定されていないので、ピッキング日の設定はできません。";
            }
        } else {
            //通常受注
            if (!$exist1 && $exist2) {
                return "即受け追加受注でピッキング日が設定されているので、ピッキング日を設定してください。";
            }
            if ($exist1 && !$exist2) {
                return "即受け追加受注でピッキング日が設定されていないので、ピッキング日の設定はできません。\nピッキング日を設定する場合は一度即受け追加受注の設定を削除してください。";
            }
        }

        //OK
        return '';
    }

    /**
     * 臨時配送設定の存在チェックと結果メッセージ取得処理
     *
     * - 締時間設定が存在しておらず臨時配送設定の締時間が設定なしの場合エラー
     *
     * @param array $shimeTime     上位設定を加味した[M_発注締時間]
     * @param array $specialHaisou 締時間が未設定の臨時配送設定
     * @return string 結果メッセージ
     */
    private function validateExistSpecialHaisouAndGetMessage(array $shimeTime, array $specialHaisou): string
    {
        if (!$this->notEmpty($specialHaisou)) {
            //締時間が設定されていない臨時設定が無い場合OK
            return '';
        }

        for ($i = 1; $i <= 7; $i++) {
            //締時間が設定されてない曜日についてチェックする
            if (!$this->notEmpty($shimeTime["締時間$i"])) {
                $itemList = array_filter($specialHaisou, function ($item) use ($i) {
                    return DateTimeUtility::getWeekdayNumber(date_create_immutable($item['発注日'])) === (string)$i;
                });
                if ($this->notEmpty($itemList)) {
                    //NG
                    //対象の発注日を全て表示する
                    $messageList = [];
                    foreach ($itemList as $item) {
                        $messageList[] = "{$item['納品日']}に配送設定が存在するため、{$item['発注日']}に締時間の設定が必要です。";
                    }
                    if ($this->notEmpty($messageList)) {
                        $weekdayName = DateTimeUtility::getWeekdayAbbrByWeekdayNumber((string)$i) . '曜日';
                        return implode("\n", $messageList) . "\n{$weekdayName}の締時間は未設定にできません。";
                    }
                }
            }
        }

        //OK
        return '';
    }

    /**
     * 締時間が未設定の臨時配送設定レコード取得処理。
     *
     * @param string $shiiresakiCode    仕入先CD
     * @param string $kigyoCode         企業CD
     * @param string $eigyoshoCode      営業所CD
     * @param string $tenpoCode         店舗CD
     * @param string $haisouPatternCode 配送パターンCD
     * @return array 対象レコード
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectSpecialHaisouByNonExistentShimeTime(string $shiiresakiCode, string $kigyoCode, string $eigyoshoCode, string $tenpoCode, string $haisouPatternCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 臨時配送.[納品日]
,臨時配送.[発注日]
 FROM
(SELECT
 [仕入先CD]
,[企業CD]
,[営業所CD]
,[店舗CD]
,[配送ﾊﾟﾀｰﾝCD]
,[休日区分]
,[納品日]
,[発注日]
,RANK() OVER
(PARTITION BY
 [発注日]
 ORDER BY
 [店舗CD] DESC
,[営業所CD] DESC
,[企業CD] DESC
,[配送ﾊﾟﾀｰﾝCD]
,[休日区分] DESC
) AS 優先度
 FROM [M_仕入先ｶﾚﾝﾀﾞ] WITH(NOLOCK)
 WHERE [仕入先CD] = :shiiresakiCode
 AND [企業CD] IN (0, :kigyoCode)
 AND [営業所CD] IN (0, :eigyoshoCode)
 AND [店舗CD] IN (0, :tenpoCode)
 AND [配送ﾊﾟﾀｰﾝCD] IN (99999, :haisouPatternCode)
) AS 臨時配送
 WHERE 臨時配送.[納品日] >= CONVERT(VARCHAR, GETDATE(), 111)
 AND 臨時配送.[休日区分] = 1
 AND 臨時配送.[優先度] = 1
 AND NOT EXISTS
(SELECT *
 FROM [M_発注締時間] AS 基本締時間 WITH(NOLOCK)
 WHERE 基本締時間.[仕入先CD] = 臨時配送.[仕入先CD]
 AND 基本締時間.[企業CD] = 臨時配送.[企業CD]
 AND 基本締時間.[営業所CD] = 臨時配送.[営業所CD]
 AND 基本締時間.[店舗CD] = 臨時配送.[店舗CD]
 AND 基本締時間.[配送ﾊﾟﾀｰﾝCD] = 臨時配送.[配送ﾊﾟﾀｰﾝCD]
 AND 基本締時間.[発注日] = 臨時配送.[発注日]
 AND 基本締時間.[当日納品区分] = 0
)
 AND NOT EXISTS
(SELECT *
 FROM [M_店休日] WITH(NOLOCK)
 WHERE [M_店休日].[企業CD] = 臨時配送.[企業CD]
 AND [M_店休日].[店舗CD] = 臨時配送.[店舗CD]
 AND [M_店休日].[年月日] = 臨時配送.[発注日]
 AND [M_店休日].[企業CD] > 0
 AND [M_店休日].[店舗CD] > 0
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('eigyoshoCode', $eigyoshoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        $stmt->bindIntValue('haisouPatternCode', $haisouPatternCode);
        //複数項目取得
        return $stmt->selectArrayData();
    }

    //endregion

    //region updateメソッドでの利用を想定したメソッド

    /**
     * 配送設定のレコード更新処理。
     *
     * - "通常受注"からレイヤを開いた場合は、[M_配送基本2014]が更新対象になる
     * - "即受け追加受注"からレイヤを開いた場合は、[M_配送基本2014_追加]が更新対象になる
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param array  $workData       更新対象のワーク情報
     * @param string $updateDateTime 更新日付
     * @return int 更新件数
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitException チェックエラー時
     */
    public function updateHaisou(array $requestData, array $workData, string $updateDateTime): int
    {
        //更新用データを画面入力値から抽出
        $mergeData = array_filter($requestData, function ($key) {
            if (strpos($key, 'leadTime_') === 0) {
                return true;
            }
            if (strpos($key, 'picking_') === 0) {
                return true;
            }
            if (strpos($key, 'specialHoliday_') === 0) {
                return true;
            }
            if ($key === 'publicHoliday') {
                return true;
            }
            return false;
        }, ARRAY_FILTER_USE_KEY);
        //ﾕｰｻﾞID、更新日時も追加しておく
        $mergeData['userId'] = $this->getAspitSession()->logonUserId();
        $mergeData['updateDateTime'] = $updateDateTime;

        //更新テーブルの制御：[M_配送基本2014] or [M_配送基本2014_追加]
        $isAdditional = $requestData['juchuType'] === Tmf870Define::JUCHU_TYPE_ADDITIONAL;

        //更新処理
        //・[M_配送基本2014] or [M_配送基本2014_追加]
        $result = $this->mergeHaisouData($workData['仕入先CD'], $workData['企業CD'], $workData['営業所CD'], $workData['店舗CD'], $workData['配送パターンCD'], $mergeData, $isAdditional);

        //・[M_配送休日設定]
        if (!$isAdditional) {
            $this->deleteSpecialHolidayData($workData['仕入先CD'], $workData['企業CD'], $workData['営業所CD'], $workData['店舗CD'], $workData['配送パターンCD']);
            $this->insertSpecialHolidayData($workData['仕入先CD'], $workData['企業CD'], $workData['営業所CD'], $workData['店舗CD'], $workData['配送パターンCD'], $mergeData);
        }

        //・リードタイムと発注締時間（24:00～28:00）の整合性チェック
        $message = $this->validateExistIncorrectShimeTimeAndGetMessage($workData['仕入先CD'], $workData['企業CD'], $workData['営業所CD'], $workData['店舗CD'], $workData['配送パターンCD'], $isAdditional);
        if ($this->notEmpty($message)) {
            //チェックNGの場合、ロールバックさせる
            throw new AspitException($message, CODE_UPDATE_FAILED);
        }

        return $result;
    }

    /**
     * 締時間設定のレコード更新処理。
     *
     * - "通常受注"からレイヤを開いた場合は、[M_発注締時間]が更新対象になる
     * - "即受け追加受注"からレイヤを開いた場合は、[M_発注締時間_追加]が更新対象になる
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param array  $workData       更新対象のワーク情報
     * @param string $updateDateTime 更新日付
     * @return int 更新件数
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitException チェックエラー時
     */
    public function updateShimeTime(array $requestData, array $workData, string $updateDateTime): int
    {
        //更新用データを画面入力値から抽出
        $mergeData = array_filter($requestData, function ($key) {
            return strpos($key, 'shimeTime_') === 0;
        }, ARRAY_FILTER_USE_KEY);
        //ﾕｰｻﾞID、更新日時も追加しておく
        $mergeData['userId'] = $this->getAspitSession()->logonUserId();
        $mergeData['updateDateTime'] = $updateDateTime;

        //更新テーブルの制御：[M_発注締時間] or [M_発注締時間_追加]
        $isAdditional = $requestData['juchuType'] === Tmf870Define::JUCHU_TYPE_ADDITIONAL;

        //更新処理
        //・[M_発注締時間] or [M_発注締時間_追加]
        $this->deleteShimeTimeData($workData['仕入先CD'], $workData['企業CD'], $workData['営業所CD'], $workData['店舗CD'], $workData['配送パターンCD'], $isAdditional);
        $result = $this->insertShimeTimeData($workData['仕入先CD'], $workData['企業CD'], $workData['営業所CD'], $workData['店舗CD'], $workData['配送パターンCD'], $mergeData, $isAdditional);

        //・リードタイムと発注締時間（24:00～28:00）の整合性チェック
        $message = $this->validateExistIncorrectShimeTimeAndGetMessage($workData['仕入先CD'], $workData['企業CD'], $workData['営業所CD'], $workData['店舗CD'], $workData['配送パターンCD'], $isAdditional);
        if ($this->notEmpty($message)) {
            //チェックNGの場合、ロールバックさせる
            throw new AspitException($message, CODE_UPDATE_FAILED);
        }

        return $result;
    }

    /**
     * [M_配送基本2014] or [M_配送基本2014_追加]のマージ処理。
     *
     * @param string $shiiresakiCode    仕入先CD
     * @param string $kigyoCode         企業CD
     * @param string $eigyoshoCode      営業所CD
     * @param string $tenpoCode         店舗CD
     * @param string $haisouPatternCode 配送パターンCD
     * @param array  $mergeData         マージ対象データ
     * @param bool   $isAdditional      true：{テーブル名}_追加 を参照する
     * @return int 更新件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function mergeHaisouData(string $shiiresakiCode, string $kigyoCode, string $eigyoshoCode, string $tenpoCode, string $haisouPatternCode, array $mergeData, bool $isAdditional): int
    {
        //SQL構築（抽出条件）
        $sql = <<<SQL
MERGE INTO [M_配送基本2014] AS 配送基本 USING
(SELECT
 :shiiresakiCode AS 仕入先CD
,:kigyoCode AS 企業CD
,:eigyoshoCode AS 営業所CD
,:tenpoCode AS 店舗CD
,:haisouPatternCode AS 配送パターンCD
,:leadTime_1 AS 納品日1
,:leadTime_2 AS 納品日2
,:leadTime_3 AS 納品日3
,:leadTime_4 AS 納品日4
,:leadTime_5 AS 納品日5
,:leadTime_6 AS 納品日6
,:leadTime_7 AS 納品日7
,:picking_1 AS ピッキング日1
,:picking_2 AS ピッキング日2
,:picking_3 AS ピッキング日3
,:picking_4 AS ピッキング日4
,:picking_5 AS ピッキング日5
,:picking_6 AS ピッキング日6
,:picking_7 AS ピッキング日7
,:publicHoliday AS 祝祭日休業設定
,:userId AS ユーザID
,:updateDateTime AS 更新日付
) AS SUB
  ON SUB.[仕入先CD] = 配送基本.[仕入先CD]
 AND SUB.[企業CD] = 配送基本.[企業CD]
 AND SUB.[営業所CD] = 配送基本.[営業所CD]
 AND SUB.[店舗CD] = 配送基本.[店舗CD]
 AND SUB.[配送パターンCD] = 配送基本.[配送ﾊﾟﾀｰﾝCD]
 WHEN MATCHED THEN
 UPDATE SET
 [納品日1] = SUB.[納品日1]
,[納品日2] = SUB.[納品日2]
,[納品日3] = SUB.[納品日3]
,[納品日4] = SUB.[納品日4]
,[納品日5] = SUB.[納品日5]
,[納品日6] = SUB.[納品日6]
,[納品日7] = SUB.[納品日7]
,[ﾋﾟｯｷﾝｸﾞ日1] = SUB.[ピッキング日1]
,[ﾋﾟｯｷﾝｸﾞ日2] = SUB.[ピッキング日2]
,[ﾋﾟｯｷﾝｸﾞ日3] = SUB.[ピッキング日3]
,[ﾋﾟｯｷﾝｸﾞ日4] = SUB.[ピッキング日4]
,[ﾋﾟｯｷﾝｸﾞ日5] = SUB.[ピッキング日5]
,[ﾋﾟｯｷﾝｸﾞ日6] = SUB.[ピッキング日6]
,[ﾋﾟｯｷﾝｸﾞ日7] = SUB.[ピッキング日7]
,[祝祭日休業設定] = SUB.[祝祭日休業設定]
,[ﾕｰｻﾞID] = SUB.[ユーザID]
,[更新日付] = SUB.[更新日付]
 WHEN NOT MATCHED THEN
 INSERT
([仕入先CD]
,[企業CD]
,[営業所CD]
,[店舗CD]
,[配送ﾊﾟﾀｰﾝCD]
,[納品日1]
,[納品日2]
,[納品日3]
,[納品日4]
,[納品日5]
,[納品日6]
,[納品日7]
,[ﾋﾟｯｷﾝｸﾞ日1]
,[ﾋﾟｯｷﾝｸﾞ日2]
,[ﾋﾟｯｷﾝｸﾞ日3]
,[ﾋﾟｯｷﾝｸﾞ日4]
,[ﾋﾟｯｷﾝｸﾞ日5]
,[ﾋﾟｯｷﾝｸﾞ日6]
,[ﾋﾟｯｷﾝｸﾞ日7]
,[祝祭日休業設定]
,[ﾕｰｻﾞID]
,[更新日付]
) VALUES
(SUB.[仕入先CD]
,SUB.[企業CD]
,SUB.[営業所CD]
,SUB.[店舗CD]
,SUB.[配送パターンCD]
,SUB.[納品日1]
,SUB.[納品日2]
,SUB.[納品日3]
,SUB.[納品日4]
,SUB.[納品日5]
,SUB.[納品日6]
,SUB.[納品日7]
,SUB.[ピッキング日1]
,SUB.[ピッキング日2]
,SUB.[ピッキング日3]
,SUB.[ピッキング日4]
,SUB.[ピッキング日5]
,SUB.[ピッキング日6]
,SUB.[ピッキング日7]
,SUB.[祝祭日休業設定]
,SUB.[ユーザID]
,SUB.[更新日付]
);
SQL;
        if ($isAdditional) {
            $sql = str_replace('[M_配送基本2014]', '[M_配送基本2014_追加]', $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('eigyoshoCode', $eigyoshoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        $stmt->bindIntValue('haisouPatternCode', $haisouPatternCode);
        $stmt->bindIntValue('publicHoliday', $mergeData['publicHoliday'] ?? Tmf870Define::PUBLIC_HOLIDAY_NORMAL);
        $stmt->bindStrValue('userId', $mergeData['userId']);
        $stmt->bindStrValue('updateDateTime', $mergeData['updateDateTime']);
        for ($i = 1; $i <= 7; $i++) {
            $stmt->bindIntValue("leadTime_$i", $mergeData["leadTime_$i"] ?? '-1');
            $stmt->bindIntValue("picking_$i", $mergeData["picking_$i"] ?? '-1');
        }
        //SQL実行
        return $stmt->executeSql();
    }

    /**
     * [M_配送休日設定]の登録処理。
     *
     * @param string $shiiresakiCode    仕入先CD
     * @param string $kigyoCode         企業CD
     * @param string $eigyoshoCode      営業所CD
     * @param string $tenpoCode         店舗CD
     * @param string $haisouPatternCode 配送パターンCD
     * @param array  $mergeData         マージ対象データ
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertSpecialHolidayData(string $shiiresakiCode, string $kigyoCode, string $eigyoshoCode, string $tenpoCode, string $haisouPatternCode, array $mergeData)
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [M_配送休日設定]
([仕入先CD]
,[企業CD]
,[営業所CD]
,[店舗CD]
,[配送ﾊﾟﾀｰﾝCD]
,[第何曜日]
,[曜日]
,[ﾕｰｻﾞID]
,[更新日付]
)
SELECT
 :shiiresakiCode AS 仕入先CD
,:kigyoCode AS 企業CD
,:eigyoshoCode AS 営業所CD
,:tenpoCode AS 店舗CD
,:haisouPatternCode AS 配送ﾊﾟﾀｰﾝCD
,TMP.[第何曜日]
,TMP.[曜日]
,:userId AS ﾕｰｻﾞID
,:updateDateTime AS 更新日付
 FROM (SELECT 0 AS 第何曜日,0 AS 曜日) AS TMP
SQL;
        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addIntValue('shiiresakiCode', $shiiresakiCode);
        $parameterInfoList->addIntValue('kigyoCode', $kigyoCode);
        $parameterInfoList->addIntValue('eigyoshoCode', $eigyoshoCode);
        $parameterInfoList->addIntValue('tenpoCode', $tenpoCode);
        $parameterInfoList->addIntValue('haisouPatternCode', $haisouPatternCode);
        $parameterInfoList->addStrValue('userId', $mergeData['userId']);
        $parameterInfoList->addStrValue('updateDateTime', $mergeData['updateDateTime']);

        //画面入力値をもとに構築
        $unionList = [];
        //第何曜日：MAX5、曜日：MAX7
        for ($week = 1; $week <= 5; $week++) {
            for ($i = 1; $i <= 7; $i++) {
                if (array_key_exists("specialHoliday_{$week}_$i", $mergeData)) {
                    if ($mergeData["specialHoliday_{$week}_$i"] === '1') {
                        $weekParameter = ":week_{$week}_$i";
                        $weekdayParameter = ":weekday_{$week}_$i";
                        $parameterInfoList->addIntValue($weekParameter, $week);
                        $parameterInfoList->addIntValue($weekdayParameter, $i);
                        $unionList[] = "SELECT $weekParameter AS 第何曜日,$weekdayParameter AS 曜日";
                    }
                }
            }
        }
        if ($this->notEmpty($unionList)) {
            $sql = str_replace('SELECT 0 AS 第何曜日,0 AS 曜日', implode(' UNION ALL ', $unionList), $sql);

            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindParameterInfoList($parameterInfoList);
            $stmt->executeSql();
        }
    }

    /**
     * [M_発注締時間] or [M_発注締時間_追加]の登録処理。
     *
     * @param string $shiiresakiCode    仕入先CD
     * @param string $kigyoCode         企業CD
     * @param string $eigyoshoCode      営業所CD
     * @param string $tenpoCode         店舗CD
     * @param string $haisouPatternCode 配送パターンCD
     * @param array  $mergeData         マージ対象データ
     * @param bool   $isAdditional      true：{テーブル名}_追加 を参照する
     * @return int 更新件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertShimeTimeData(string $shiiresakiCode, string $kigyoCode, string $eigyoshoCode, string $tenpoCode, string $haisouPatternCode, array $mergeData, bool $isAdditional): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [M_発注締時間]
([仕入先CD]
,[企業CD]
,[営業所CD]
,[店舗CD]
,[配送ﾊﾟﾀｰﾝCD]
,[発注日]
,[当日納品区分]
,[発注曜日]
,[発注締時間]
,[ﾕｰｻﾞID]
,[更新日付]
)
SELECT
 :shiiresakiCode AS 仕入先CD
,:kigyoCode AS 企業CD
,:eigyoshoCode AS 営業所CD
,:tenpoCode AS 店舗CD
,:haisouPatternCode AS 配送ﾊﾟﾀｰﾝCD
,'9999/99/99' AS 発注日
,0 AS 当日納品区分
,TMP.[発注曜日]
,TMP.[発注締時間]
,:userId AS ﾕｰｻﾞID
,:updateDateTime AS 更新日付
 FROM (SELECT 0 AS 発注曜日,0 AS 発注締時間) AS TMP
SQL;
        if ($isAdditional) {
            $sql = str_replace('[M_発注締時間]', '[M_発注締時間_追加]', $sql);
        }

        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addIntValue('shiiresakiCode', $shiiresakiCode);
        $parameterInfoList->addIntValue('kigyoCode', $kigyoCode);
        $parameterInfoList->addIntValue('eigyoshoCode', $eigyoshoCode);
        $parameterInfoList->addIntValue('tenpoCode', $tenpoCode);
        $parameterInfoList->addIntValue('haisouPatternCode', $haisouPatternCode);
        $parameterInfoList->addStrValue('userId', $mergeData['userId']);
        $parameterInfoList->addStrValue('updateDateTime', $mergeData['updateDateTime']);

        //画面入力値をもとに構築
        $unionList = [];
        for ($i = 1; $i <= 7; $i++) {
            $weekdayParameter = ":weekday_$i";
            $shimeTimeParameter = ":shimeTime_$i";
            $parameterInfoList->addIntValue($weekdayParameter, $i);
            $parameterInfoList->addStrValue($shimeTimeParameter, $mergeData["shimeTime_$i"] ?? '');
            $unionList[] = "SELECT $weekdayParameter AS 発注曜日,$shimeTimeParameter AS 発注締時間";
        }
        $sql = str_replace('SELECT 0 AS 発注曜日,0 AS 発注締時間', implode(' UNION ALL ', $unionList), $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        return $stmt->executeSql();
    }

    //endregion

    //region deleteメソッドでの利用を想定したメソッド

    /**
     * 配送設定のレコード削除処理。
     *
     * - "通常受注"からレイヤを開いた場合は、[M_配送基本2014]が削除対象になる
     * - "即受け追加受注"からレイヤを開いた場合は、[M_配送基本2014_追加]が削除対象になる
     *
     * @param array $requestData 画面からのリクエストデータ
     * @param array $workData    更新対象のワーク情報
     * @return int 削除件数
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitException チェックエラー時
     */
    public function deleteHaisou(array $requestData, array $workData): int
    {
        //更新テーブルの制御：[M_配送基本2014] or [M_配送基本2014_追加]
        $isAdditional = $requestData['juchuType'] === Tmf870Define::JUCHU_TYPE_ADDITIONAL;

        //削除処理
        //・[M_配送基本2014] or [M_配送基本2014_追加]
        $result = $this->deleteHaisouData($workData['仕入先CD'], $workData['企業CD'], $workData['営業所CD'], $workData['店舗CD'], $workData['配送パターンCD'], $isAdditional);

        //・[M_配送休日設定]
        if (!$isAdditional) {
            $this->deleteSpecialHolidayData($workData['仕入先CD'], $workData['企業CD'], $workData['営業所CD'], $workData['店舗CD'], $workData['配送パターンCD']);
        }

        //・リードタイムと発注締時間（24:00～28:00）の整合性チェック
        $message = $this->validateExistIncorrectShimeTimeAndGetMessage($workData['仕入先CD'], $workData['企業CD'], '0', '0', $workData['配送パターンCD'], $isAdditional);
        if ($this->notEmpty($message)) {
            //チェックNGの場合、ロールバックさせる
            throw new AspitException($message, CODE_DELETE_FAILED);
        }

        return $result;
    }

    /**
     * 締時間設定のレコード削除処理。
     *
     * - "通常受注"からレイヤを開いた場合は、[M_発注締時間]が削除対象になる
     * - "即受け追加受注"からレイヤを開いた場合は、[M_発注締時間_追加]が削除対象になる
     *
     * @param array $requestData 画面からのリクエストデータ
     * @param array $workData    更新対象のワーク情報
     * @return int 削除件数
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitException チェックエラー時
     */
    public function deleteShimeTime(array $requestData, array $workData): int
    {
        //更新テーブルの制御：[M_発注締時間] or [M_発注締時間_追加]
        $isAdditional = $requestData['juchuType'] === Tmf870Define::JUCHU_TYPE_ADDITIONAL;

        //削除処理
        //・[M_発注締時間] or [M_発注締時間_追加]
        $result = $this->deleteShimeTimeData($workData['仕入先CD'], $workData['企業CD'], $workData['営業所CD'], $workData['店舗CD'], $workData['配送パターンCD'], $isAdditional);

        //・リードタイムと発注締時間（24:00～28:00）の整合性チェック
        $message = $this->validateExistIncorrectShimeTimeAndGetMessage($workData['仕入先CD'], $workData['企業CD'], '0', '0', $workData['配送パターンCD'], $isAdditional);
        if ($this->notEmpty($message)) {
            //チェックNGの場合、ロールバックさせる
            throw new AspitException($message, CODE_DELETE_FAILED);
        }

        return $result;
    }

    /**
     * [M_配送基本2014] or [M_配送基本2014_追加]の削除処理。
     *
     * @param string $shiiresakiCode    仕入先CD
     * @param string $kigyoCode         企業CD
     * @param string $eigyoshoCode      営業所CD
     * @param string $tenpoCode         店舗CD
     * @param string $haisouPatternCode 配送パターンCD
     * @param bool   $isAdditional      true：{テーブル名}_追加 を参照する
     * @return int 削除件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteHaisouData(string $shiiresakiCode, string $kigyoCode, string $eigyoshoCode, string $tenpoCode, string $haisouPatternCode, bool $isAdditional): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [M_配送基本2014]
 WHERE [仕入先CD] = :shiiresakiCode
 AND [企業CD] = :kigyoCode
 AND [営業所CD] = :eigyoshoCode
 AND [店舗CD] = :tenpoCode
 AND [配送ﾊﾟﾀｰﾝCD] = :haisouPatternCode
SQL;
        if ($isAdditional) {
            $sql = str_replace('[M_配送基本2014]', '[M_配送基本2014_追加]', $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('eigyoshoCode', $eigyoshoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        $stmt->bindIntValue('haisouPatternCode', $haisouPatternCode);
        //SQL実行
        return $stmt->executeSql();
    }

    /**
     * [M_配送休日設定]の削除処理。
     *
     * @param string $shiiresakiCode    仕入先CD
     * @param string $kigyoCode         企業CD
     * @param string $eigyoshoCode      営業所CD
     * @param string $tenpoCode         店舗CD
     * @param string $haisouPatternCode 配送パターンCD
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteSpecialHolidayData(string $shiiresakiCode, string $kigyoCode, string $eigyoshoCode, string $tenpoCode, string $haisouPatternCode)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [M_配送休日設定]
 WHERE [仕入先CD] = :shiiresakiCode
 AND [企業CD] = :kigyoCode
 AND [営業所CD] = :eigyoshoCode
 AND [店舗CD] = :tenpoCode
 AND [配送ﾊﾟﾀｰﾝCD] = :haisouPatternCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('eigyoshoCode', $eigyoshoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        $stmt->bindIntValue('haisouPatternCode', $haisouPatternCode);
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * [M_発注締時間] or [M_発注締時間_追加]の削除処理。
     *
     * @param string $shiiresakiCode    仕入先CD
     * @param string $kigyoCode         企業CD
     * @param string $eigyoshoCode      営業所CD
     * @param string $tenpoCode         店舗CD
     * @param string $haisouPatternCode 配送パターンCD
     * @param bool   $isAdditional      true：{テーブル名}_追加 を参照する
     * @return int 削除件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteShimeTimeData(string $shiiresakiCode, string $kigyoCode, string $eigyoshoCode, string $tenpoCode, string $haisouPatternCode, bool $isAdditional): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [M_発注締時間]
 WHERE [仕入先CD] = :shiiresakiCode
 AND [企業CD] = :kigyoCode
 AND [営業所CD] = :eigyoshoCode
 AND [店舗CD] = :tenpoCode
 AND [配送ﾊﾟﾀｰﾝCD] = :haisouPatternCode
 AND [発注日] = '9999/99/99'
 AND [当日納品区分] = 0
SQL;
        if ($isAdditional) {
            $sql = str_replace('[M_発注締時間]', '[M_発注締時間_追加]', $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('eigyoshoCode', $eigyoshoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        $stmt->bindIntValue('haisouPatternCode', $haisouPatternCode);
        //SQL実行
        return $stmt->executeSql();
    }

    //endregion

    //region 不正な締時間チェック処理関連のメソッド群

    /**
     * 不正な締時間の存在チェックと結果メッセージ取得処理
     *
     * - updateまたはdelete時に使用する。
     * - ワークテーブル[WM_配送締時間設定_仕入先]をプロシージャで作成する。
     * - ワークテーブル[WM_配送締時間設定_仕入先]の登録内容をもとに不正な締時間の存在チェックを行う。
     * - ワークテーブル[WM_配送締時間設定_仕入先]は後続処理で不要なので、登録した分はデータ取得後に即レコード削除する。
     *
     * @param string $shiiresakiCode    仕入先CD
     * @param string $kigyoCode         企業CD
     * @param string $eigyoshoCode      営業所CD（削除処理から呼ばれる場合、0固定）
     * @param string $tenpoCode         店舗CD（削除処理から呼ばれる場合、0固定）
     * @param string $haisouPatternCode 配送パターンCD
     * @param bool   $isAdditional      true：{プロシージャ名}_追加 を参照する
     * @return string 結果メッセージ
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function validateExistIncorrectShimeTimeAndGetMessage(string $shiiresakiCode, string $kigyoCode, string $eigyoshoCode, string $tenpoCode, string $haisouPatternCode, bool $isAdditional): string
    {
        $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);

        //１．プロシージャ[PM_WM_配送締時間設定_仕入先作成]実行
        $this->executePMWMHaisouShimeTimeCreateShiiresaki($createDateTime, $shiiresakiCode, $kigyoCode, $eigyoshoCode, $tenpoCode, $haisouPatternCode, $isAdditional);
        //２．[WM_配送締時間設定_仕入先]取得（基本締時間1～7、臨時締時間1～7）
        $data = $this->selectWMHaisouShimeTimeCreateShiiresaki($createDateTime);
        //３．[WM_配送締時間設定_仕入先]削除
        $this->deleteWMHaisouShimeTimeCreateShiiresaki($createDateTime);
        //４．メッセージ作成
        //・基本締時間1～7と臨時締時間1～7について、不正な締時間になる曜日を抽出
        $list1 = [];
        $list2 = [];
        for ($i = 1; $i <= 7; $i++) {
            $weekdayName = DateTimeUtility::getWeekdayAbbrByWeekdayNumber((string)$i) . '曜日';
            if ($this->notEmpty($data["基本締時間$i"])) {
                $list1[] = $weekdayName;
            }
            if ($this->notEmpty($data["臨時締時間$i"])) {
                $list2[] = $weekdayName;
            }
        }
        //・臨時締時間 > 基本締時間 の優先順でメッセージを取得
        if ($this->notEmpty($list2)) {
            //NG
            return implode('、', $list2) . "\nの締時間が日付を跨いでいるため、受注日が納品日の翌日となる臨時設定が存在します。\n設定を見直してください。";
        } else if ($this->notEmpty($list1)) {
            //NG
            return implode('、', $list1) . "\nの締時間が日付を跨いでいるため、受注日が納品日の翌日となります。\n設定を見直してください。";
        } else {
            //OK
            return '';
        }
    }

    /**
     * プロシージャ[PM_WM_配送締時間設定_仕入先作成]の実行処理。
     *
     * @param string $createDateTime    作成日時
     * @param string $shiiresakiCode    仕入先CD
     * @param string $kigyoCode         企業CD
     * @param string $eigyoshoCode      営業所CD
     * @param string $tenpoCode         店舗CD
     * @param string $haisouPatternCode 配送パターンCD
     * @param bool   $isAdditional      true：{プロシージャ名}_追加 を参照する
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function executePMWMHaisouShimeTimeCreateShiiresaki(string $createDateTime, string $shiiresakiCode, string $kigyoCode, string $eigyoshoCode, string $tenpoCode, string $haisouPatternCode, bool $isAdditional)
    {
        $sql = <<<SQL
EXECUTE [dbo].[PM_WM_配送締時間設定_仕入先作成]
 :createDateTime, :aspitId, :shiiresakiCode, :kigyoCode, :eigyoshoCode, :tenpoCode, :haisouPatternCode
SQL;
        if ($isAdditional) {
            $sql = str_replace('[PM_WM_配送締時間設定_仕入先作成]', '[PM_WM_配送締時間設定_仕入先作成_追加]', $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
        $stmt->bindStrValue('kigyoCode', $kigyoCode);
        if ($eigyoshoCode !== '0') {
            $stmt->bindStrValue('eigyoshoCode', $eigyoshoCode);
        } else {
            $stmt->bindStrValue('eigyoshoCode', ''); //0は空文字に置換
        }
        if ($tenpoCode !== '0') {
            $stmt->bindStrValue('tenpoCode', $tenpoCode);
        } else {
            $stmt->bindStrValue('tenpoCode', ''); //0は空文字に置換
        }
        $stmt->bindIntValue('haisouPatternCode', $haisouPatternCode);
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * [WM_配送締時間設定_仕入先]の取得処理。
     *
     * 不正データを取得するため、データ無しの場合を正常として扱う。
     *
     * @param string $createDateTime 作成日時
     * @return array 対象データ
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectWMHaisouShimeTimeCreateShiiresaki(string $createDateTime): array
    {
        //発注日切替時間
        $dao = new MControlDao($this->info);
        $switchTime = $dao->selectData()['発注日切替時間'];

        //SQL構築
        $sql = <<<SQL
SELECT
 MAX(CASE WHEN [納品曜日] = 1 AND [納品日] = '9999/99/99' THEN [発注締時間] END) AS 基本締時間1
,MAX(CASE WHEN [納品曜日] = 2 AND [納品日] = '9999/99/99' THEN [発注締時間] END) AS 基本締時間2
,MAX(CASE WHEN [納品曜日] = 3 AND [納品日] = '9999/99/99' THEN [発注締時間] END) AS 基本締時間3
,MAX(CASE WHEN [納品曜日] = 4 AND [納品日] = '9999/99/99' THEN [発注締時間] END) AS 基本締時間4
,MAX(CASE WHEN [納品曜日] = 5 AND [納品日] = '9999/99/99' THEN [発注締時間] END) AS 基本締時間5
,MAX(CASE WHEN [納品曜日] = 6 AND [納品日] = '9999/99/99' THEN [発注締時間] END) AS 基本締時間6
,MAX(CASE WHEN [納品曜日] = 7 AND [納品日] = '9999/99/99' THEN [発注締時間] END) AS 基本締時間7
,MAX(CASE WHEN [納品曜日] = 1 AND [納品日] <> '9999/99/99' THEN [発注締時間] END) AS 臨時締時間1
,MAX(CASE WHEN [納品曜日] = 2 AND [納品日] <> '9999/99/99' THEN [発注締時間] END) AS 臨時締時間2
,MAX(CASE WHEN [納品曜日] = 3 AND [納品日] <> '9999/99/99' THEN [発注締時間] END) AS 臨時締時間3
,MAX(CASE WHEN [納品曜日] = 4 AND [納品日] <> '9999/99/99' THEN [発注締時間] END) AS 臨時締時間4
,MAX(CASE WHEN [納品曜日] = 5 AND [納品日] <> '9999/99/99' THEN [発注締時間] END) AS 臨時締時間5
,MAX(CASE WHEN [納品曜日] = 6 AND [納品日] <> '9999/99/99' THEN [発注締時間] END) AS 臨時締時間6
,MAX(CASE WHEN [納品曜日] = 7 AND [納品日] <> '9999/99/99' THEN [発注締時間] END) AS 臨時締時間7
 FROM [WM_配送締時間設定_仕入先] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [リードタイム] = 0
 AND [発注締時間] BETWEEN '00:00' AND :switchTime
 GROUP BY [企業CD], [営業所CD], [店舗CD], [配送ﾊﾟﾀｰﾝCD]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('switchTime', $switchTime);
        //SQL実行
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //不正データ無し
            return [];
        }
    }

    /**
     * [WM_配送締時間設定_仕入先]の削除処理。
     *
     * @param string $createDateTime 作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWMHaisouShimeTimeCreateShiiresaki(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [WM_配送締時間設定_仕入先]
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

    //endregion
}
