<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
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
            $this->deleteWorkTableByNonExistent($createDateTime, $criteria);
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
,ISNULL([M_仕入先営業所].[営業所略称], 0) AS [名称]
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
        //SQL構築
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

        //更新項目：納品日1～7、ピッキング日1～7
        $leadTimes = [];
        $pickings = [];
        //更新判断条件：通常受注有無、追加受注有無、ピッキング有無
        $existNormal = [];
        $existAdditional = [];
        $existPicking = [];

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
            $leadTimes[] = "[納品日$i] = $parts";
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
            $pickings[] = "[ピッキング日$i] = $parts";
        }

        //・通常受注有無
        for ($i = 1; $i <= 7; $i++) {
            $existNormal[] = "個別配送.[納品日$i] IS NOT NULL";
        }

        //・追加受注有無
        for ($i = 1; $i <= 7; $i++) {
            $existAdditional[] = "個別配送_追加.[納品日$i] IS NOT NULL";
        }

        //・ピッキング有無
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
            $existPicking[] = $parts;
        }

        $updateList = array_merge($leadTimes, $pickings);
        $updateList[] = '[通常受注有無] = CASE WHEN ' . implode(' OR ', $existNormal) . ' THEN 1 ELSE 0 END';
        $updateList[] = '[追加受注有無] = CASE WHEN ' . implode(' OR ', $existAdditional) . ' THEN 1 ELSE 0 END';
        $updateList[] = '[ピッキング有無] = CASE WHEN ' . implode(' OR ', $existPicking) . ' THEN 1 ELSE 0 END';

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
        //１．[M_発注締時間]をサブクエリに置換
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

        //２．[M_発注締時間_追加]をサブクエリに置換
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

        //３．サブクエリのSELECT句を、発注曜日ごとの発注締時間に置換
        $selectList = [];
        for ($i = 1; $i <= 7; $i++) {
            $selectList[] = "MAX(CASE WHEN [発注曜日] = $i THEN [発注締時間] END) AS 締時間$i";
        }
        $sql = str_replace('MAX([発注締時間]) AS 締時間', implode(',', $selectList), $sql);

        //４．UPDATEする項目を構築
        //更新項目：締時間1～7
        $shimeTimes = [];
        //更新判断条件：通常受注有無、追加受注有無
        $existNormal = [];
        $existAdditional = [];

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
            $shimeTimes[] = "[締時間$i] = $parts";
        }

        //・通常受注有無
        for ($i = 1; $i <= 7; $i++) {
            $existNormal[] = "個別締時間.[締時間$i] IS NOT NULL";
        }

        //・追加受注有無
        for ($i = 1; $i <= 7; $i++) {
            $existAdditional[] = "個別締時間_追加.[締時間$i] IS NOT NULL";
        }

        $updateList = $shimeTimes;
        if ($criteria['searchType'] === Tmf870Define::SEARCH_TYPE_SHIME_TIME) {
            //締時間の場合に更新（配送の場合は、配送設定更新処理で更新済み）
            $updateList[] = '[通常受注有無] = CASE WHEN ' . implode(' OR ', $existNormal) . ' THEN 1 ELSE 0 END';
            $updateList[] = '[追加受注有無] = CASE WHEN ' . implode(' OR ', $existAdditional) . ' THEN 1 ELSE 0 END';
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
 [行番号] = NULL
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
        //１．[M_配送休日設定]をサブクエリに置換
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
        $stmt = $this->prepare(str_replace('[行番号] = NULL', "[配送休日] = $parts", $sql));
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
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkTableByNonExistent(string $createDateTime, array $criteria)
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
        $stmt->executeSql();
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
     * ページ遷移や更新要求のリクエストによるワークテーブル更新処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWorkByRequestData(string $createDateTime, array $requestData)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WZ_PHPプロトタイプ用] SET
 [プロトタイプ名称] = :name
,[プロトタイプ区分] = :kubun
,[プロトタイプ数量] = :amount
,[プロトタイプ倍率] = :rate
,[プロトタイプファイル名] = :fileName
,[削除フラグ] = :deleteFlag
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [プロトタイプCD] = :code
SQL;
        if (array_key_exists('key', $requestData)) {
            $maxKey = (int)$requestData['key'];
            for ($key = 0; $key <= $maxKey; $key++) {
                //行番号の情報があるレコードを１行ずつ更新する
                //TODO: デフォルト値の追加によりチェックボックス等の漏れを防止
                $requestData += [
                    'code_' . $key       => '',
                    'name_' . $key       => '',
                    'kubun_' . $key      => 0,
                    'amount_' . $key     => 0,
                    'rate_' . $key       => 0,
                    'fileName_' . $key   => '',
                    'deleteFlag_' . $key => 0,
                ];

                if ($this->notEmpty($requestData['code_' . $key])) {
                    //プリペアドステートメント
                    $stmt = $this->prepare($sql);
                    $stmt->bindStrValue('createDateTime', $createDateTime);
                    $stmt->bindStrValue('aspitId', $this->getAspitID());
                    $stmt->bindIntValue('code', $requestData['code_' . $key]);
                    $stmt->bindStrValue('name', $requestData['name_' . $key]);
                    $stmt->bindIntValue('kubun', $requestData['kubun_' . $key]);
                    $stmt->bindIntValue('amount', $requestData['amount_' . $key]);
                    $stmt->bindDecValue('rate', $requestData['rate_' . $key]);
                    $stmt->bindStrValue('fileName', $requestData['fileName_' . $key]);
                    $stmt->bindBoolValue('deleteFlag', ($requestData['deleteFlag_' . $key] === '1'));
                    //更新処理
                    $stmt->executeSql();
                }
            }
        }
    }

    /**
     * [WZ_PHPプロトタイプ用]レコード取得処理（ページネーションあり）。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string     $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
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
 [プロトタイプCD]
,[プロトタイプ名称]
,[プロトタイプ区分]
,[プロトタイプ数量]
,[プロトタイプ倍率]
,[プロトタイプファイル名]
,[ﾕｰｻﾞID]
,[更新日付]
,[行番号]
,[削除フラグ]
 FROM [WZ_PHPプロトタイプ用] WITH(NOLOCK)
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

        //TODO: ※必要があれば $data の加工も可能（※foreach時の「&」による参照渡しはこのような加工時のみ使用すること）
        //foreach ($data as &$row) {
        //    $row['加工情報'] = 1;
        //}

        //TODO ↓ ダミーデータ
        //TODO 項目名は変更される可能性がある。詳細設計書と合わせる。
        $dummy = [];
        $kubunOptions = [
            1 => '企業',
            2 => '営業所',
            3 => '店舗',
        ];
        $shimeTimeOptions = $this->getShimeTimeList();
        $maxWeek = 5;
        $maxWeekday = 7;
        $nextKubun = '1';
        $tenpoCount = 0;
        $kigyoName = '';
        $eigyoshoName = '';
        $isEigyosho = false;
        for ($i = $pagingData->rowNumberFrom(); $i < $pagingData->rowNumberTo(); $i++) {
            $record = [];
            $record['参照区分'] = $nextKubun;
            $record['上位名称'] = $isEigyosho ? $eigyoshoName : $kigyoName;
            $kigyoCode = 1000 + $i;
            $eigyoshoCode = 100 + $i;
            $tenpoCode = 10 + $i;
            if ($nextKubun === '1') {
                $code = $kigyoCode;
                $tenpoCount = rand(1, 3);
                $kigyoName = '企業' . $code . '_壱弐参肆伍陸質捌玖拾壱弐参肆伍陸質捌玖廿壱弐';
                $nextKubun = '3';
                $isEigyosho = false;
            } else {
                $code = $tenpoCode;
                $tenpoCount -= 1;
                if ($tenpoCount < 0) {
                    if (rand(0, 1)) {
                        $code = $kigyoCode;
                        $tenpoCount = rand(1, 3);
                        $kigyoName = '企業' . $code . '_壱弐参肆伍陸質捌玖拾壱弐参肆伍陸質捌玖廿壱弐';
                        $record['参照区分'] = '1';
                        $isEigyosho = false;
                    } else {
                        $code = $eigyoshoCode;
                        $tenpoCount = rand(1, 3);
                        $isEigyosho = true;
                        $eigyoshoName = '営業所' . $code . '_壱弐参肆伍陸質捌玖拾壱弐参肆伍陸質捌玖廿壱弐';
                        $record['参照区分'] = '2';
                    }
                    $record['上位名称'] = $kigyoName;
                    $nextKubun = '3';
                }
            }
            $holiday = array_reduce(
                range(1, $maxWeek),
                function ($carry, $week) use ($maxWeekday) {
                    return $carry . implode('', array_filter(
                            array_map(function ($weekday) use ($week) {
                                return rand(0, 50) < 1 ? $week . $weekday : '';
                            }, range(1, $maxWeekday))));
                }, ''
            );
            $exist = rand(0, 3) < 1 ? 1 : 0;
            $record += [
                'コード'              => $code,
                '名称'             => $kubunOptions[$record['参照区分']] . $code . '_壱弐参肆伍陸質捌玖拾壱弐参肆伍陸質捌玖廿壱弐',
                '配送休日'         => $this->getHolidaysString($holiday),
                '個別設定有無'     => $exist,
                '追加個別設定有無' => $exist ? rand(0, 1) : 0,
                'ピッキング有無'        => rand(0, 4) < 4 ? 1 : 0,
                '追加配送区分'     => $exist ? rand(0, 1) : 0,
                '行番号'           => $i,
            ];
            for ($j = 1; $j <= $maxWeekday; $j++) {
                $leadTimeList = $this->getWeekdaysList($j);
                $pickingList = $this->getWeekdaysList($j, 7);
                $record["受注日$j"] = mb_convert_kana($leadTimeList[array_rand($leadTimeList)], 'n');
                $record["ピッキング日$j"] = mb_convert_kana($pickingList[array_rand($pickingList)], 'n');
                $record["締時間$j"] = $shimeTimeOptions[array_rand($shimeTimeOptions)];
            }
            $dummy[] = $record;
        }
        $pagingData->data = $dummy;
        //TODO ↑ ダミーデータ

        return $pagingData;
    }

    /**
     * [WZ_PHPプロトタイプ用]レコード取得処理（ページネーションあり）。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array 選択明細データ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectTargetInfo(array $requestData): array
    {
        //TODO ワークから行番号を条件に取得


        //TODO ↓ ダミーデータ
        //TODO 項目名は変更される可能性がある。詳細設計書と合わせる
        return [
            '企業名'     => '企業＿壱弐参肆伍陸質捌玖拾壱弐参肆伍陸質捌玖拾壱弐参',
            '営業所名'   => '営業所＿壱弐参肆伍陸質捌玖拾壱弐参肆伍陸質捌玖拾壱弐',
            '店舗名'     => '店舗＿壱弐参肆伍陸質捌玖拾壱弐参肆伍陸質捌玖拾壱弐参',
            '配送パターン名' => '配送パターン＿壱弐参肆伍陸質捌玖拾壱弐参肆伍陸質捌玖',
        ];
    }

    /**
     * [WZ_PHPプロトタイプ用]レコード取得処理（ページネーションあり）。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array 選択明細データ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectParentData(array $requestData): array
    {
        //TODO ワークから行番号を条件に取得


        //TODO ↓ ダミーデータ
        //TODO 項目名は変更される可能性がある。詳細設計書と合わせる
        $publicHolidays = [
            '1' => '通常',
            '2' => '休日',
        ];
        $shimeTimeOptions = $this->getShimeTimeList();
        $maxWeekday = 7;

        $holiday = array_reduce(
            range(1, 5),
            function ($carry, $week) use ($maxWeekday) {
                return $carry . implode('', array_filter(
                        array_map(function ($weekday) use ($week) {
                            return rand(0, 50) < 1 ? $week . $weekday : '';
                        }, range(1, $maxWeekday))));
            }, ''
        );
        $publicHoliday = array_rand($publicHolidays);
        $record = [
            '上位名称'           => '上位名称＿壱弐参肆伍陸質捌玖拾壱弐参肆伍陸質捌玖拾',
            '配送休日'           => $holiday,
            '配送休日表示'       => $this->getHolidaysString($holiday),
            '祝祭日休業区分'     => $publicHoliday,
            '祝祭日休業区分表示' => $publicHolidays[$publicHoliday],
        ];
        for ($j = 1; $j <= $maxWeekday; $j++) {
            $leadTimeList = $this->getWeekdaysList($j);
            $leadTime = array_rand($leadTimeList);
            $leadTimeText = $leadTimeList[$leadTime];
            $shimeTime = array_rand($shimeTimeOptions);
            $pickingList = $this->getWeekdaysList($j, 7);
            $picking = array_rand($pickingList);

            $pos = mb_strrpos($leadTimeText, '（');
            if ($pos !== false) {
                $str = mb_substr($leadTimeText, 0, $pos);
            } else {
                $str = $leadTimeText;
            }
            $record["リードタイム$j"] = $leadTime;
            $record["リードタイム表示$j"] = mb_convert_kana($str, 'n');

            $pos = mb_strpos($leadTimeText, '（');
            if ($pos !== false) {
                $str = mb_substr($leadTimeText, $pos + 1, 1);
            } else {
                $str = $leadTimeText;
            }
            $record["締時間$j"] = $shimeTime;
            $record["締時間表示$j"] = $shimeTimeOptions[$shimeTime];
            $record["締時間曜日表示$j"] = empty($leadTimeText) ? '' : "{$str}　$shimeTimeOptions[$shimeTime]";
            $record["ピッキング日$j"] = $picking;
            $record["ピッキング日表示$j"] = empty($leadTimeText) ? '' : mb_convert_kana($pickingList[$picking], 'n');
        }
        return $record;
    }

    /**
     * [WZ_PHPプロトタイプ用]レコード取得処理（ページネーションあり）。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array 選択明細データ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSingleRowMeisai(array $requestData): array
    {
        //TODO ワークから行番号を条件に取得


        //TODO ↓ ダミーデータ
        //TODO 項目名は変更される可能性がある。詳細設計書と合わせる
        $publicHolidays = [
            '1' => '通常',
            '2' => '休日',
        ];
        $leadTimeOptions = $this->getWeekdaysList();
        $pickingOptions = $this->getWeekdaysList(0, 7);
        $shimeTimeOptions = ['' => ''] + $this->getShimeTimeList();
        $maxWeekday = 7;
        $record = [
            '配送休日リスト'    => [],
            '祝祭日休業区分' => array_rand($publicHolidays),
        ];
        for ($j = 1; $j <= $maxWeekday; $j++) {
            $shimeTime = array_rand($shimeTimeOptions);
            $record["リードタイム$j"] = array_rand($leadTimeOptions);
            $record["ピッキング日$j"] = array_rand($pickingOptions);
            $record["締時間$j"] = $shimeTime;
            $record["締時間表示$j"] = $shimeTimeOptions[$shimeTime];
        }
        for ($week = 1; $week <= 5; $week++) {
            $array = [
                '第Ｎ曜日'   => (string)$week,
                '第Ｎ曜日名' => '第' . mb_convert_kana((string)$week, 'N') . '曜日',
            ];
            for ($j = 1; $j <= $maxWeekday; $j++) {
                $array["配送休日$j"] = rand(0, 1);
            }
            $record['配送休日リスト'][] = $array;
        }

        return $record;
    }

    /**
     * 締時間リストの取得処理。
     *
     * TODO 一旦作成
     * TODO Daoにも同じもの有り
     * TODO ダミーデータ用なので後々削除
     *
     * @param string $end      切替時刻
     * @param int    $interval 間隔（分）
     * @return array 締時間リスト
     */
    private function getShimeTimeList(string $end = '04:00', int $interval = 30): array
    {
        $timeArray = [];
        $endTime = date_create_immutable($end);
        $currentTime = $endTime->modify("+$interval minutes");
        $endTime = $endTime->modify('+1 day');

        while ($currentTime <= $endTime) {
            $time = $currentTime->format('H:i');
            $hour = (int)$currentTime->format('H');
            $formatTime = $time <= $end ? sprintf("%02d:%s (%s)", $hour + 24, $currentTime->format('i'), $time) : $time;
            $timeArray[$time] = $formatTime;
            $currentTime = $currentTime->modify("+$interval minutes");
        }
        return $timeArray;
    }

    /**
     * リードタイムリスト・ピッキングリストの取得処理。
     *
     * TODO 一旦作成
     * TODO Controllerにも同じもの有り
     * TODO ダミーデータ用なので後々削除
     *
     * @param int $weekday 基準曜日（1：日～7：土）、0の場合「（曜日）」は付与しない。
     * @param int $days    表示日数（7 or 14）
     * @return array 締時間リスト
     */
    private function getWeekdaysList(int $weekday = 0, int $days = 14): array
    {
        $baseOptions = [
            -1 => "",
            0  => "当日",
            1  => "前日",
            2  => "２日前",
            3  => "３日前",
            4  => "４日前",
            5  => "５日前",
            6  => "６日前",
            7  => "７日前",
            8  => "８日前",
            9  => "９日前",
            10 => "１０日前",
            11 => "１１日前",
            12 => "１２日前",
            13 => "１３日前",
            14 => "１４日前"
        ];
        $result = [];
        if ($weekday === 0) {
            //内容はそのまま
            $result = $baseOptions;
        } else {
            //基準曜日に対しての曜日を付与する
            foreach ($baseOptions as $key => $value) {
                if ($key < 0) {
                    $result[$key] = $value;
                } else {
                    $result[$key] = $value . '（' . DateTimeUtility::getWeekdayAbbrByWeekdayNumber((string)(($weekday - ($key % 7) + 6) % 7 + 1)) . '）';
                }
            }
        }
        foreach ($result as $key => $value) {
            if ($key > $days) {
                unset($result[$key]);
            }
        }
        return $result;
    }

    /**
     * リードタイムリスト・ピッキングリストの取得処理。
     *
     * TODO 一旦作成
     * TODO これは多分使う
     *
     * @param string $holiday 配送休日（2文字毎）
     * @return string 配送休日の文字列（例：配送休日 = '112356' → 第1日曜日、第2火曜日、第5金曜日）
     */
    private function getHolidaysString(string $holiday): string
    {
        return $holiday !== '' && strlen($holiday) % 2 === 0
            ? implode('、', array_map(
                function ($pair) {
                    return strlen($pair) === 2 ? '第' . $pair[0] . DateTimeUtility::getWeekdayAbbrByWeekdayNumber($pair[1]) . '曜日' : '';
                }, str_split($holiday, 2)
            )) : '';
    }
    //endregion

    //region getメソッドでの利用を想定したメソッド
    /**
     * 配送更新前チェック結果の取得処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array [結果タイプ, 結果メッセージ]
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitUnexpectedException 想定外のパラメータを検知
     */
    public function selectValidationUpdateHaisou(array $requestData): array
    {
        //・ワーク取得
        //TODO: $warkData = $dao->selectWorkByRowNumber($createDateTime, $rowNumber);

        //・チェック処理
        if ($requestData['isNormalJuchu']) {
            //通常受注の場合

            //TODO: ↓ダミー ワークテーブル.参照区分の想定
            $kubun = '1';

            //・配送締時間を取得
            switch ($kubun) {
                case Tmf870Define::ROW_TYPE_KIGYO:
                    //TODO: 企業の[M_発注締時間_追加]が存在しない場合、アラート表示なし
                    //TODO: if (!exist) {
                    //TODO: return ['valid', "～～"];
                    //TODO: }
                    //TODO: 企業の[M_配送基本2014_追加]が存在しない場合、アラート表示なし
                    //TODO: if (!exist) {
                    //TODO: return ['valid', "～～"];
                    //TODO: }
                    //TODO: 企業の[M_発注締時間]を取得
                    break;
                case Tmf870Define::ROW_TYPE_EIGYOSHO:
                    //TODO: 営業所の[M_発注締時間_追加]が存在しない場合、アラート表示なし
                    //TODO: if (!exist) {
                    //TODO: return ['valid', "～～"];
                    //TODO: }
                    //TODO: 営業所の[M_配送基本2014_追加]が存在しない場合、アラート表示なし
                    //TODO: if (!exist) {
                    //TODO: return ['valid', "～～"];
                    //TODO: }
                    //TODO: 営業所の[M_発注締時間]を取得
                    break;
                case Tmf870Define::ROW_TYPE_TENPO:
                    //TODO: 店舗の[M_発注締時間_追加]が存在しない場合、アラート表示なし
                    //TODO: if (!exist) {
                    //TODO: return ['valid', "～～"];
                    //TODO: }
                    //TODO: 店舗の[M_配送基本2014_追加]が存在しない場合、アラート表示なし
                    //TODO: if (!exist) {
                    //TODO: return ['valid', "～～"];
                    //TODO: }
                    //TODO: 店舗の[M_発注締時間]を取得
                    break;
                default:
                    //あり得ない
                    throw new AspitUnexpectedException();
            }
        } else {
            //追加受注の場合

            //TODO: ↓ダミー ワークテーブル.参照区分の想定
            $kubun = '1';

            //・配送締時間を取得
            switch ($kubun) {
                case Tmf870Define::ROW_TYPE_KIGYO:
                    //TODO: 企業の[M_発注締時間]が存在しない場合、アラート表示
                    //TODO: if (!exist) {
                    //TODO: return ['error', "～～"];
                    //TODO: }
                    //TODO: 企業の[M_配送基本2014]が存在しない場合、アラート表示
                    //TODO: if (!exist) {
                    //TODO: return ['error', "～～"];
                    //TODO: }
                    //TODO: 企業の[M_発注締時間_追加]を取得
                    break;
                case Tmf870Define::ROW_TYPE_EIGYOSHO:
                    //TODO: 営業所の[M_発注締時間]が存在しない場合、アラート表示
                    //TODO: if (!exist) {
                    //TODO: return ['error', "～～"];
                    //TODO: }
                    //TODO: 営業所の[M_配送基本2014]が存在しない場合、アラート表示
                    //TODO: if (!exist) {
                    //TODO: return ['error', "～～"];
                    //TODO: }
                    //TODO: 営業所の[M_発注締時間_追加]を取得
                    break;
                case Tmf870Define::ROW_TYPE_TENPO:
                    //TODO: 店舗の[M_発注締時間]が存在しない場合、アラート表示
                    //TODO: if (!exist) {
                    //TODO: return ['error', "～～"];
                    //TODO: }
                    //TODO: 店舗の[M_配送基本2014]が存在しない場合、アラート表示
                    //TODO: if (!exist) {
                    //TODO: return ['error', "～～"];
                    //TODO: }
                    //TODO: 店舗の[M_発注締時間_追加]を取得
                    break;
                default:
                    //あり得ない
                    throw new AspitUnexpectedException();
            }
        }

        //・締時間の整合性チェック
        //TODO: [M_配送基本2014]、画面の締時間  、[M_発注締時間_追加]
        //TODO: [M_配送基本2014]、[M_発注締時間]、画面の締時間
        //TODO:
        //TODO: if (M_配送基本2014 < M_配送基本2014_追加) {
        //TODO: return ['error', "～～"];
        //TODO: }
        //TODO: if (M_配送基本2014 == M_配送基本2014_追加) {
        //TODO: ・[M_配送基本2014].[納品日]が示す曜日の締時間
        //TODO: if (M_発注締時間 >= M_発注締時間_追加) {
        //TODO: return ['error', "～～"];
        //TODO: }
        //TODO: }

        //OK
        return Tmf870Define::getValid();
    }

    /**
     * 締時間更新前チェック結果の取得処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array [結果タイプ, 結果メッセージ]
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitUnexpectedException 想定外のパラメータを検知
     */
    public function selectValidationUpdateShimeTime(array $requestData): array
    {
        //・ワーク取得
        //TODO: $warkData = $dao->selectWorkByRowNumber($createDateTime, $rowNumber);

        //・チェック処理
        if ($requestData['isNormalJuchu']) {
            //通常受注の場合

            //TODO: ↓ダミー ワークテーブル.参照区分の想定
            $kubun = '1';

            //・配送締時間を取得
            switch ($kubun) {
                case Tmf870Define::ROW_TYPE_KIGYO:
                    //TODO: 企業の[M_発注締時間_追加]が存在しない場合、アラート表示なし
                    //TODO: if (!exist) {
                    //TODO: return ['valid', "～～"];
                    //TODO: }
                    //TODO: 企業の[M_配送基本2014]が存在しない場合、アラート表示なし
                    //TODO: if (!exist) {
                    //TODO: return ['valid', "～～"];
                    //TODO: }
                    break;
                case Tmf870Define::ROW_TYPE_EIGYOSHO:
                    //TODO: 営業所の[M_発注締時間_追加]が存在しない場合、アラート表示なし
                    //TODO: if (!exist) {
                    //TODO: return ['valid', "～～"];
                    //TODO: }
                    //TODO: 営業所の[M_配送基本2014]が存在しない場合、アラート表示なし
                    //TODO: if (!exist) {
                    //TODO: return ['valid', "～～"];
                    //TODO: }
                    break;
                case Tmf870Define::ROW_TYPE_TENPO:
                    //TODO: 店舗の[M_発注締時間_追加]が存在しない場合、アラート表示なし
                    //TODO: if (!exist) {
                    //TODO: return ['valid', "～～"];
                    //TODO: }
                    //TODO: 店舗の[M_配送基本2014]が存在しない場合、アラート表示なし
                    //TODO: if (!exist) {
                    //TODO: return ['valid', "～～"];
                    //TODO: }
                    break;
                default:
                    //あり得ない
                    throw new AspitUnexpectedException();
            }
        } else {
            //追加受注の場合

            //TODO: ↓ダミー ワークテーブル.参照区分の想定
            $kubun = '1';

            //・配送締時間を取得
            switch ($kubun) {
                case Tmf870Define::ROW_TYPE_KIGYO:
                    //TODO: 企業の[M_発注締時間]が存在しない場合、アラート表示
                    //TODO: if (!exist) {
                    //TODO: return ['error', "～～"];
                    //TODO: }
                    //TODO: 企業の[M_配送基本2014]が存在しない場合、アラート表示
                    //TODO: if (!exist) {
                    //TODO: return ['error', "～～"];
                    //TODO: }
                    break;
                case Tmf870Define::ROW_TYPE_EIGYOSHO:
                    //TODO: 営業所の[M_発注締時間_追加]が存在しない場合、アラート表示
                    //TODO: if (!exist) {
                    //TODO: return ['error', "～～"];
                    //TODO: }
                    //TODO: 営業所の[M_配送基本2014]が存在しない場合、アラート表示
                    //TODO: if (!exist) {
                    //TODO: return ['error', "～～"];
                    //TODO: }
                    break;
                case Tmf870Define::ROW_TYPE_TENPO:
                    //TODO: 店舗の[M_発注締時間_追加]が存在しない場合、アラート表示
                    //TODO: if (!exist) {
                    //TODO: return ['error', "～～"];
                    //TODO: }
                    //TODO: 店舗の[M_配送基本2014]が存在しない場合、アラート表示
                    //TODO: if (!exist) {
                    //TODO: return ['error', "～～"];
                    //TODO: }
                    break;
                default:
                    //あり得ない
                    throw new AspitUnexpectedException();
            }
        }

        //・締時間の整合性チェック
        //TODO: [M_配送基本2014]、画面の締時間  、[M_発注締時間_追加]
        //TODO: [M_配送基本2014]、[M_発注締時間]、画面の締時間
        //TODO:
        //TODO: ・[M_配送基本2014].[納品日]が示す曜日の締時間
        //TODO: if (M_発注締時間 >= M_発注締時間_追加) {
        //TODO: return ['error', "～～"];
        //TODO: }

        //OK
        return Tmf870Define::getValid();
    }

    /**
     * 配送削除前チェック結果の取得処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array [結果タイプ, 結果メッセージ]
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitUnexpectedException 想定外のパラメータを検知
     */
    public function selectValidationDeleteHaisou(array $requestData): array
    {
        //・ワーク取得
        //TODO: $warkData = $dao->selectWorkByRowNumber($createDateTime, $rowNumber);

        //・チェック処理
        if ($requestData['isNormalJuchu']) {
            //通常受注の場合

            //TODO: ↓ダミー ワークテーブル.参照区分の想定
            $kubun = '1';

            //・追加受注の配送締時間の存在チェック
            switch ($kubun) {
                case Tmf870Define::ROW_TYPE_KIGYO:
                    //TODO: 企業の[M_発注締時間_追加]が存在する場合、アラート表示
                    //TODO: if (exist) {
                    //TODO: return ['error', "～～"];
                    //TODO: }
                    //TODO: 企業の[M_配送基本2014_追加]が存在する場合、アラート表示
                    //TODO: if (exist) {
                    //TODO: return ['error', "～～"];
                    //TODO: }
                    break;
                case Tmf870Define::ROW_TYPE_EIGYOSHO:
                    //TODO: 営業所の[M_発注締時間_追加]が存在する場合、アラート表示
                    //TODO: if (exist) {
                    //TODO: return ['error', "～～"];
                    //TODO: }
                    //TODO: 営業所の[M_配送基本2014_追加]が存在する場合、アラート表示
                    //TODO: if (exist) {
                    //TODO: return ['error', "～～"];
                    //TODO: }
                    break;
                case Tmf870Define::ROW_TYPE_TENPO:
                    //TODO: 店舗の[M_発注締時間_追加]が存在する場合、アラート表示
                    //TODO: if (exist) {
                    //TODO: return ['error', "～～"];
                    //TODO: }
                    //TODO: 店舗の[M_配送基本2014_追加]が存在する場合、アラート表示
                    //TODO: if (exist) {
                    //TODO: return ['error', "～～"];
                    //TODO: }
                    break;
                default:
                    //あり得ない
                    throw new AspitUnexpectedException();
            }

            //標準のメッセージ
            return Tmf870Define::getConfirmOverwriteWithParent();

        } else {
            //追加受注の場合

            //TODO: ↓ダミー ワークテーブル.参照区分の想定
            $kubun = '1';

            switch ($kubun) {
                case Tmf870Define::ROW_TYPE_KIGYO:
                    //標準のメッセージ
                    return Tmf870Define::getConfirmOverwriteWithParent();
                    break;
                case Tmf870Define::ROW_TYPE_EIGYOSHO:
                case Tmf870Define::ROW_TYPE_TENPO:
                    //標準のメッセージ
                    break;
                default:
                    //あり得ない
                    throw new AspitUnexpectedException();
            }

            //標準のメッセージ
            return Tmf870Define::getConfirmIncompleteHacchu();
        }
    }

    /**
     * 締時間削除前チェック結果の取得処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array [結果タイプ, 結果メッセージ]
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitUnexpectedException 想定外のパラメータを検知
     */
    public function selectValidationDeleteShimeTime(array $requestData): array
    {
        //・ワーク取得
        //TODO: $warkData = $dao->selectWorkByRowNumber($createDateTime, $rowNumber);

        //・チェック処理
        if ($requestData['isNormalJuchu']) {
            //通常受注の場合

            //TODO: ↓ダミー ワークテーブル.参照区分の想定
            $kubun = '1';

            //TODO: ↓ 内容は配送削除前チェックと同じ
            //・追加受注の配送締時間の存在チェック
            switch ($kubun) {
                case Tmf870Define::ROW_TYPE_KIGYO:
                    //TODO: 企業の[M_発注締時間_追加]が存在する場合、アラート表示
                    //TODO: if (exist) {
                    //TODO: return ['error', "～～"];
                    //TODO: }
                    //TODO: 企業の[M_配送基本2014_追加]が存在する場合、アラート表示
                    //TODO: if (exist) {
                    //TODO: return ['error', "～～"];
                    //TODO: }
                    break;
                case Tmf870Define::ROW_TYPE_EIGYOSHO:
                    //TODO: 営業所の[M_発注締時間_追加]が存在する場合、アラート表示
                    //TODO: if (exist) {
                    //TODO: return ['error', "～～"];
                    //TODO: }
                    //TODO: 営業所の[M_配送基本2014_追加]が存在する場合、アラート表示
                    //TODO: if (exist) {
                    //TODO: return ['error', "～～"];
                    //TODO: }
                    break;
                case Tmf870Define::ROW_TYPE_TENPO:
                    //TODO: 店舗の[M_発注締時間_追加]が存在する場合、アラート表示
                    //TODO: if (exist) {
                    //TODO: return ['error', "～～"];
                    //TODO: }
                    //TODO: 店舗の[M_配送基本2014_追加]が存在する場合、アラート表示
                    //TODO: if (exist) {
                    //TODO: return ['error', "～～"];
                    //TODO: }
                    break;
                default:
                    //あり得ない
                    throw new AspitUnexpectedException();
            }

            //標準のメッセージ
            return Tmf870Define::getConfirmOverwriteWithParent();
        } else {
            //追加受注の場合

            //TODO: ↓ダミー ワークテーブル.参照区分の想定
            $kubun = '1';

            //・追加受注の上位締時間の非存在チェック
            switch ($kubun) {
                case Tmf870Define::ROW_TYPE_KIGYO:
                    //TODO: 確認アラート表示
                    //TODO: return ['confirm', "上位設定に準拠します。よろしいですか？"];
                    break;
                case Tmf870Define::ROW_TYPE_EIGYOSHO:
                    //TODO: 企業の[M_発注締時間_追加]が存在しない場合、確認アラート表示
                    //TODO: if (!exist) {
                    //TODO: return ['confirm', "～～"];
                    //TODO: }
                    break;
                case Tmf870Define::ROW_TYPE_TENPO:
                    //TODO: 営業所の[M_発注締時間_追加]が存在しない場合、確認アラート表示
                    //TODO: if (!exist) {
                    //TODO: 企業の[M_発注締時間_追加]が存在しない場合、確認アラート表示
                    //TODO: if (!exist) {
                    //TODO: return ['confirm', "～～"];
                    //TODO: }
                    //TODO: }
                    break;
                default:
                    //あり得ない
                    throw new AspitUnexpectedException();
            }

            //標準のメッセージ
            return Tmf870Define::getConfirmIncompleteHacchu();
        }
    }
    //endregion

    //region updateメソッドでの利用を想定したサンプルメソッド

    /**
     * 配送設定のレコード更新処理。
     * - "通常受注"からレイヤを開いた場合は、[M_配送基本2014]が更新対象になる
     * - "即受け追加受注"からレイヤを開いた場合は、[M_配送基本2014_追加]が更新対象になる
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param array  $workData       更新対象のワーク情報
     * @param string $updateDateTime 更新日付
     * @return string 結果メッセージ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateHaisou(array $requestData, array $workData, string $updateDateTime): string
    {
        //・マスタを更新
        //TODO: MERGE [M_配送基本2014]
        //TODO: MERGE [M_配送基本2014_追加]
        //TODO: DELETE INSERT [M_配送休日設定]

        //・リードタイムと発注締時間（24:00～28:00）の整合性チェック
        //TODO: 他の処理でも呼ぶので関数にする
        //TODO: ・ストアドプロシージャ『PM_WM_配送締時間設定_仕入先作成』を実行
        //TODO: ・ストアドプロシージャ『PM_WM_配送締時間設定_仕入先作成_追加』を実行
        //TODO: ・WM_配送締時間設定_仕入先から締時間を取得する
        //TODO: 　・トランザクションをロールバックする
        //TODO: 　・アラートを表示する
        //TODO:     return ""
        //TODO: ・WM_配送締時間設定_仕入先を削除する

        return "";
    }

    /**
     * 締時間設定のレコード更新処理。
     * - "通常受注"からレイヤを開いた場合は、[M_発注締時間]が更新対象になる
     * - "即受け追加受注"からレイヤを開いた場合は、[M_発注締時間_追加]が更新対象になる
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param array  $workData       更新対象のワーク情報
     * @param string $updateDateTime 更新日付
     * @return string 結果メッセージ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateShimeTime(string $requestData, array $workData, string $updateDateTime): string
    {
        //・マスタを更新
        //TODO: DELETE INSERT [M_発注締時間]
        //TODO: DELETE INSERT [M_発注締時間_追加]

        //・リードタイムと発注締時間（24:00～28:00）の整合性チェック
        //TODO: 他の処理でも呼ぶので関数にする
        //TODO: ・ストアドプロシージャ『PM_WM_配送締時間設定_仕入先作成』を実行
        //TODO: ・ストアドプロシージャ『PM_WM_配送締時間設定_仕入先作成_追加』を実行
        //TODO: ・WM_配送締時間設定_仕入先から締時間を取得する
        //TODO: 　・トランザクションをロールバックする
        //TODO: 　・アラートを表示する
        //TODO:     return ""
        //TODO: ・WM_配送締時間設定_仕入先を削除する

        return "";
    }
    //endregion

    //region deleteメソッドでの利用を想定したメソッド
    /**
     * 配送設定のレコード削除処理。
     * - "通常受注"からレイヤを開いた場合は、[M_配送基本2014]が削除対象になる
     * - "即受け追加受注"からレイヤを開いた場合は、[M_配送基本2014_追加]が削除対象になる
     *
     * @param array $requestData 画面からのリクエストデータ
     * @param array $workData    更新対象のワーク情報
     * @return string 結果メッセージ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteHaisou(array $requestData, array $workData): string
    {
        //・マスタを削除
        //TODO: DELETE [M_配送基本2014]
        //TODO: DELETE [M_配送基本2014_追加]
        //TODO: DELETE [M_配送休日設定]

        //・リードタイムと発注締時間（24:00～28:00）の整合性チェック
        //TODO: 他の処理でも呼ぶので関数にする
        //TODO: ・ストアドプロシージャ『PM_WM_配送締時間設定_仕入先作成』を実行
        //TODO: ・ストアドプロシージャ『PM_WM_配送締時間設定_仕入先作成_追加』を実行
        //TODO: ・WM_配送締時間設定_仕入先から締時間を取得する
        //TODO: 　・トランザクションをロールバックする
        //TODO: 　・アラートを表示する
        //TODO:     return ""
        //TODO: ・WM_配送締時間設定_仕入先を削除する

        return "";
    }

    /**
     * 締時間設定のレコード削除処理。
     * - "通常受注"からレイヤを開いた場合は、[M_発注締時間]が削除対象になる
     * - "即受け追加受注"からレイヤを開いた場合は、[M_発注締時間_追加]が削除対象になる
     *
     * @param array $requestData 画面からのリクエストデータ
     * @param array $workData    更新対象のワーク情報
     * @return string 結果メッセージ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteShimeTime(array $requestData, array $workData): string
    {
        //・マスタを削除
        //TODO: DELETE [M_発注締時間]
        //TODO: DELETE [M_発注締時間_追加]

        //・リードタイムと発注締時間（24:00～28:00）の整合性チェック
        //TODO: 他の処理でも呼ぶので関数にする
        //TODO: ・ストアドプロシージャ『PM_WM_配送締時間設定_仕入先作成』を実行
        //TODO: ・ストアドプロシージャ『PM_WM_配送締時間設定_仕入先作成_追加』を実行
        //TODO: ・WM_配送締時間設定_仕入先から締時間を取得する
        //TODO: 　・トランザクションをロールバックする
        //TODO: 　・アラートを表示する
        //TODO:     return ""
        //TODO: ・WM_配送締時間設定_仕入先を削除する

        return "";
    }
    //endregion

}
