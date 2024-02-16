<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Kintai\Dao;

//インポート
use App\Common\Dao\Food\Kintai\BaseKintaiDao;
use App\Common\Dao\Food\Kintai\KintaiMasterDao;
use App\Common\Dao\Food\LPreviewLogDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\FcMode;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Api\Dao\ConfigurePdfDao;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;
use App\Controller\Food\Kintai\Tbr390Controller;


/**
 * 「有休管理表」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 23.8.18  V2A9-276 有休管理新機能の追加（s-1106） 新規作成 by 吉村
 */
class Tbr390Dao extends BaseKintaiDao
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
     * 有休取得目標警告月数の取得処理
     *
     * @return int 有休取得目標警告月数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectMonthCount(): int
    {
        //SQL構築(件数取得)
        $sql = 'SELECT [有休取得目標警告月数] FROM [M_勤怠基本] WITH(NOLOCK) WHERE [企業CD] = :kigyoCode';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());
        try {
            //数値型単一項目取得
            return $stmt->selectCaluculateFirst();
        } catch (AspitNoRecordException $e) {
            return 3;
        }
    }
    //endregion

    //region ワークテーブルの操作関連メソッド群
    /**
     * 検索条件指定による[WB_有休管理表]登録処理。
     *
     * @param array $criteria 検索条件（画面からのリクエストデータ）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWBPaidHolidayKanriHyoByCriteria(array $criteria)
    {
        //[TMP_店舗別勤怠基本]のレコード作成
        $this->createTmpKintaiMaster($criteria);
        //事前削除
        $this->deleteWBPaidHolidayKanriHyo($criteria['createDateTime']);
        //登録処理
        $this->insertWBPaidHolidayKanriHyo($criteria);
    }

    /**
     * [TMP_店舗別勤怠基本]のレコード作成
     *
     * バッチ側で使用するため[TMP_店舗別勤怠基本]のレコードを画面側で作成する
     *
     * @param array $criteria 検索条件（画面からのリクエストデータ）
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function createTmpKintaiMaster(array $criteria)
    {
        //SQL構築（対象の企業店舗取得・insertWBPaidHolidayKanriHyo()と一部共通）
        $sql = "SELECT 企業CD,店舗CD FROM (SELECT 0 AS 企業CD, 0 AS 店舗CD) AS 抽出店舗";
        $search = "(SELECT 0 AS 企業CD, 0 AS 店舗CD) AS 抽出店舗";
        $replace = '(' . $this->getSelectedTenpoSubQuery_kigyo($criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix') . ') AS 抽出店舗';
        $sql = str_replace($search, $replace, $sql);
        $parameterInfoList = new ParameterInfoList();
        $conditionList = [];
        if ($criteria['kigyo'] > 0) {
            $conditionList[] = "抽出店舗.[企業CD] = :kigyoCode";
            $parameterInfoList->addIntValue('kigyoCode', $criteria['kigyo']);
        }
        if (!in_array('0', $criteria['tenpo'])) {
            $tenpoSqlList = [];
            for ($idx = 0; $idx < count($criteria['tenpo']); $idx++) {
                $kigyoCode = floor($criteria['tenpo'][$idx] / 10000);
                $tenpoCode = $criteria['tenpo'][$idx] % 10000;
                $parameterKigyo = 'tenpoKigyoCode_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                $parameterTenpo = 'tenpoTenpoCode_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                $tenpoSqlList[] = "(抽出店舗.[企業CD] = :$parameterKigyo AND 抽出店舗.[店舗CD] = :$parameterTenpo)";
                $parameterInfoList->addIntValue(":$parameterKigyo", $kigyoCode);
                $parameterInfoList->addIntValue(":$parameterTenpo", $tenpoCode);
            }
            $conditionList[] = '(' . implode(' OR ', $tenpoSqlList) . ')';
        }
        if ($this->notEmpty($conditionList)) {
            $sql .= ' WHERE ' . implode(' AND ', $conditionList);
        }
        $stmt = $this->prepare($sql);
        $this->bindSelectedTenpoValue($stmt, $criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix');
        $stmt->bindParameterInfoList($parameterInfoList);
        $list = $stmt->selectArrayData();

        //リストを企業CDでグループ化
        $kigyoTenpoList = array_reduce($list, function (array $carry, array $item) {
            if (!array_key_exists($item['企業CD'], $carry)) {
                $carry[$item['企業CD']] = [];
            }
            $carry[$item['企業CD']][] = $item['店舗CD'];
            return $carry;
        }, []);

        //[TMP_店舗別勤怠基本]のレコード作成
        $dao = new KintaiMasterDao($this->info);
        foreach ($kigyoTenpoList as $kigyoCode => $tenpoCodeList) {
            $dao->selectTmpKintaiMaster((string)$kigyoCode, $tenpoCodeList);
        }
    }

    /**
     * [WB_有休管理表]と[W_抽出条件]の事前削除
     *
     * @param string $createDateTime [作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWBPaidHolidayKanriHyo(string $createDateTime)
    {
        $sql = 'DELETE FROM [WB_有休管理表] WHERE [作成日時] = :createDateTime AND [AspitID] = :aspitId';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * [WB_有休管理表]登録処理（必要分限定）。
     *
     * 登録する項目は
     * ・バッチ側で使用する[作成日時]～[有給付与基準日]
     * ・帳票用の[企業Lコード]、[企業L名称]、[企業R名称]
     *
     * @param array $criteria 検索条件（画面からのリクエストデータ）
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWBPaidHolidayKanriHyo(array $criteria)
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WB_有休管理表]
([作成日時]
,[AspitID]
,[企業CD]
,[社員CD]
,[表示用社員CD]
,[氏名]
,[社員区分]
,[入社年月日]
,[退社年月日]
,[店舗CD]
,[店舗名称]
,[部署CD]
,[部署名称]
,[FC企業CD]
,[人件費累計開始日]
,[締日]
,[年度フラグ]
,[月度フラグ]
,[有休管理設定]
,[初回付与日区分]
,[二回目以降付与日区分]
,[有給付与基準日]
,[企業Lコード]
,[企業L名称]
,[企業R名称]
)
SELECT
 :createDateTime AS [作成日時]
,:aspitId AS [AspitID]
,[M_社員].[企業CD]
,[M_社員].[社員CD]
,[M_社員].[表示用社員CD]
,[M_社員].[氏名]
,[M_社員].[社員区分]
,[M_社員].[入社年月日]
,[M_社員].[退社年月日]
,[M_店舗].[店舗CD]
,[M_店舗].[店舗名称]
,[M_部署].[部署CD]
,[M_部署].[部署名称]
,FC企業.[企業CD] AS [FC企業CD]
,[TMP_店舗別勤怠基本].[人件費累計開始日]
,CASE WHEN [M_社員].[社員区分] = 0 THEN [TMP_店舗別勤怠基本].[締日] ELSE [TMP_店舗別勤怠基本].[締日PA] END AS [締日]
,FC企業.[年度ﾌﾗｸﾞ]
,CASE WHEN [M_社員].[社員区分] = 0 THEN [TMP_店舗別勤怠基本].[月度ﾌﾗｸﾞ] ELSE [TMP_店舗別勤怠基本].[月度ﾌﾗｸﾞPA] END AS [月度フラグ]
,[TMP_店舗別勤怠基本].[有休管理設定ﾌﾗｸﾞ] AS [有休管理設定]
,[M_有休管理ﾊﾟﾀｰﾝ設定].[初回付与日区分]
,[M_有休管理ﾊﾟﾀｰﾝ設定].[二回目以降付与日区分]
,[M_有休管理ﾊﾟﾀｰﾝ設定].[有給付与基準日]
,帳票表示用.[企業Lコード]
,帳票表示用.[企業L名称]
,ISNULL(帳票表示用.企業Rラベル + '  : ' + CONVERT(VARCHAR,帳票表示用.企業Rコード) + '  ' + 帳票表示用.企業R名称, '') AS [企業R名称]
 FROM [M_社員] WITH(NOLOCK)
 INNER JOIN [M_店舗] WITH(NOLOCK)
 ON [M_店舗].[企業CD] = [M_社員].[企業CD]
 AND [M_店舗].[店舗CD] = CASE WHEN [M_社員].[新店舗開始日] <= FORMAT(GETDATE(), 'yyyy/MM/dd') THEN [M_社員].[新店舗CD] ELSE [M_社員].[店舗CD] END
 INNER JOIN [M_部署] WITH(NOLOCK)
 ON [M_部署].[企業CD] = [M_社員].[企業CD]
 AND [M_部署].[部署CD] = CASE WHEN [M_社員].[新店舗開始日] <= FORMAT(GETDATE(), 'yyyy/MM/dd') THEN [M_社員].[新部署CD] ELSE [M_社員].[部署CD] END
 LEFT JOIN [TMP_店舗別勤怠基本] WITH(NOLOCK)
 ON [TMP_店舗別勤怠基本].[企業CD] = [M_社員].[企業CD]
 AND [TMP_店舗別勤怠基本].[店舗CD] = [M_店舗].[店舗CD]
 LEFT JOIN [M_企業] AS FC企業 WITH(NOLOCK)
 ON FC企業.[企業CD] = ISNULL(NULLIF([TMP_店舗別勤怠基本].[FC企業CD],0), [M_社員].[企業CD])
 LEFT JOIN [M_有休管理ﾊﾟﾀｰﾝ設定] WITH(NOLOCK)
 ON [M_有休管理ﾊﾟﾀｰﾝ設定].[企業CD] = FC企業.[企業CD]
 AND [M_有休管理ﾊﾟﾀｰﾝ設定].[有給ﾊﾟﾀｰﾝCD] = [M_社員].[有休ﾊﾟﾀｰﾝCD]
 AND [M_有休管理ﾊﾟﾀｰﾝ設定].[企業設定区分] IN (1, CASE WHEN [M_社員].[社員区分] = 0 THEN 2 ELSE 3 END)

 LEFT JOIN (SELECT 0 AS [企業CD],0 AS [店舗CD],0 AS 企業Lコード,'' AS 企業L名称,'' AS 企業Rラベル,0 AS 企業Rコード,'' AS 企業R名称) AS 帳票表示用
  ON 帳票表示用.[企業CD] = [M_社員].[企業CD]
 AND 帳票表示用.[店舗CD] = [M_社員].[店舗CD]
 WHERE EXISTS
(SELECT * FROM (SELECT 0 AS 企業CD, 0 AS 店舗CD, 0 AS 店舗区分, '' AS 店舗名称, 0 AS ソート用企業) AS 抽出店舗
 WHERE [M_店舗].[企業CD] = 抽出店舗.企業CD
 AND [M_店舗].[店舗CD] = 抽出店舗.店舗CD
)
SQL;
        $item = $this->selectReportDisplaySetting();
        $search = "(SELECT 0 AS [企業CD],0 AS [店舗CD],0 AS 企業Lコード,'' AS 企業L名称,'' AS 企業Rラベル,0 AS 企業Rコード,'' AS 企業R名称) AS 帳票表示用";
        $replace = "(" . $this->getReportDisplaySubQuery($criteria['fcmode'], $item, 'forReportDisplay') . ") AS 帳票表示用";
        $sql = str_replace($search, $replace, $sql);
        $search = "(SELECT 0 AS 企業CD, 0 AS 店舗CD, 0 AS 店舗区分, '' AS 店舗名称, 0 AS ソート用企業) AS 抽出店舗";
        $replace = '(' . $this->getSelectedTenpoSubQuery_kigyo($criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix') . ') AS 抽出店舗';
        $sql = str_replace($search, $replace, $sql);
        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('createDateTime', $criteria['createDateTime']);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());

        //---------------------------------------------------------
        // ここまでがINSERT～SELECT～FROM～JOIN～WHERE句固定条件の部分
        // 残りの条件は後述
        //---------------------------------------------------------
        $conditionList = [];

        //--------------------
        // 企業名(R)
        //--------------------
        if ($criteria['kigyo'] > 0) {
            $conditionList[] = "[M_社員].[企業CD] = :kigyoCode";
            $parameterInfoList->addIntValue('kigyoCode', $criteria['kigyo']);
        }

        //--------------------
        // 店舗名
        //--------------------
        if (!in_array('0', $criteria['tenpo'])) {
            $tenpoSqlList = [];
            for ($idx = 0; $idx < count($criteria['tenpo']); $idx++) {
                $kigyoCode = floor($criteria['tenpo'][$idx] / 10000);
                $tenpoCode = $criteria['tenpo'][$idx] % 10000;
                $parameterKigyo = 'tenpoKigyoCode_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                $parameterTenpo = 'tenpoTenpoCode_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                $tenpoSqlList[] = "([M_店舗].[企業CD] = :$parameterKigyo AND [M_店舗].[店舗CD] = :$parameterTenpo)";
                $parameterInfoList->addIntValue(":$parameterKigyo", $kigyoCode);
                $parameterInfoList->addIntValue(":$parameterTenpo", $tenpoCode);
            }
            $conditionList[] = '(' . implode(' OR ', $tenpoSqlList) . ')';
        }

        //--------------------
        // 部署名
        //--------------------
        if (!in_array('0', $criteria['busho'])) {
            $bushoSqlList = [];
            for ($idx = 0; $idx < count($criteria['busho']); $idx++) {
                $kigyoCode = floor($criteria['busho'][$idx] / 10000);
                $bushoCode = $criteria['busho'][$idx] % 10000;
                $parameterKigyo = 'bushoKigyoCode_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                $parameterBusho = 'bushoBushoCode_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                $bushoSqlList[] = "([M_部署].[企業CD] = :$parameterKigyo AND [M_部署].[部署CD] = :$parameterBusho)";
                $parameterInfoList->addIntValue(":$parameterKigyo", $kigyoCode);
                $parameterInfoList->addIntValue(":$parameterBusho", $bushoCode);
            }
            $conditionList[] = '(' . implode(' OR ', $bushoSqlList) . ')';
        }

        //--------------------
        // 従業員区分
        //--------------------
        switch ($criteria['employeeKubun']) {
            case '0': //社員
                $conditionList[] = '[M_社員].[社員区分] = 0';
                break;
            case '1': //PA
                $conditionList[] = '[M_社員].[社員区分] IN (1,2)';
                break;
        }

        //--------------------
        // 従業員
        //--------------------
        if ($this->notEmpty($criteria['employeeCode'])) {
            $conditionList[] = '[M_社員].[表示用社員CD] = :employeeCode';
            $parameterInfoList->addIntValue('employeeCode', $criteria['employeeCode']);
        }

        //--------------------
        // 条件を結合
        //--------------------
        if ($this->notEmpty($conditionList)) {
            $sql .= ' AND ' . implode(' AND ', $conditionList);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $this->bindReportDisplayValue($stmt, $criteria['fcmode'], $item, 'forReportDisplay');
        $this->bindSelectedTenpoValue($stmt, $criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix');
        $stmt->bindParameterInfoList($parameterInfoList);
        $stmt->executeSql();
    }

    /**
     * [WB_有休管理表]の存在チェック処理
     *
     * @param string $createDateTime [作成日時]
     * @return bool レコード有無
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistWBPaidHolidayKanriHyo(string $createDateTime): bool
    {
        $sql = 'SELECT * FROM [WB_有休管理表] WHERE [作成日時] = :createDateTime AND [AspitID] = :aspitId';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * [M_ユーザ別画面別帳票表示設定]のレコード取得処理。
     *
     * @return array 帳票出力形式の設定値
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectConfigurePdfData(): array
    {
        $dao = new ConfigurePdfDao($this->info);
        $aspitSession = $this->getAspitSession();
        return $dao->selectData($aspitSession->workComCode(), $aspitSession->logonUserId(), $this->programId);
    }

    /**
     * 検索条件指定による[W_抽出条件]登録処理。
     *
     * @param array $criteria         検索条件（画面からのリクエストデータ）
     * @param array $configurePdfData 帳票出力形式の設定値
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWConditionByCriteria(array $criteria, array $configurePdfData = [])
    {
        //事前削除
        $this->deleteWCondition($criteria['createDateTime']);

        //登録処理
        $aspitSession = $this->getAspitSession();
        $optionCriteria = [
            'nendo'        => $criteria['nendo'],
            'filterUnused' => $criteria['filterUnused'],
            'sortOrder'    => $criteria['sortOrder'],
            'outputBusho'  => $criteria['outputBusho'],
        ];
        if ($configurePdfData) {
            $optionCriteria += [
                'formatPage' => $configurePdfData['formatPage'],
                'formatDate' => $configurePdfData['formatDate'],
                'formatTime' => $configurePdfData['formatTime'],
            ];
        }
        $sql = <<<SQL
INSERT INTO [W_抽出条件]
([作成日時]
,[AspitID]
,[FcMode]
,[利用者区分]
,[ユーザ企業CD]
,[ユーザ店舗CD]
,[ユーザID]
,[オプション条件]
) VALUES
(:createDateTime
,:aspitId
,:fcMode
,:workUserType
,:workComCode
,:workBrcCode
,:logonUserId
,:optionCriteria
)
SQL;

        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('createDateTime', $criteria['createDateTime']);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $criteria['createDateTime']);
        $stmt->bindStrValue('aspitId', $aspitSession->aspitId());
        $stmt->bindIntValue('fcMode', $criteria['fcmode']);
        $stmt->bindIntValue('workUserType', $aspitSession->workUserType());
        $stmt->bindIntValue('workComCode', $aspitSession->workComCode());
        $stmt->bindIntValue('workBrcCode', $aspitSession->workBrcCode());
        $stmt->bindStrValue('logonUserId', $aspitSession->logonUserId());
        $stmt->bindStrValue('optionCriteria', json_encode($optionCriteria));
        $stmt->executeSql();
    }

    /**
     * [W_抽出条件]の事前削除
     *
     * @param string $createDateTime [作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWCondition(string $createDateTime)
    {
        $sql = 'DELETE FROM [W_抽出条件] WHERE [作成日時] = :createDateTime AND [AspitID] = :aspitId';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * 検索条件指定によるワークテーブル登録処理。
     *
     * @param array $criteria 検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     * @noinspection ALL TODO バッチへの移植が終わったら消す
     */
    private function insertWorkByCriteria(array $criteria): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WB_有休管理表]
([作成日時]
,[AspitID]
,[企業CD]
,[社員CD]
,[FC企業CD]
,[企業Lコード]
,[企業L名称]
,[企業R名称]
,[店舗CD]
,[店舗名称]
,[部署CD]
,[部署名称]
,[表示用社員CD]
,[氏名]
,[社員区分]
,[人件費累計開始日]
,[締日]
,[年度フラグ]
,[月度フラグ]
,[有休管理設定]
,[入社年月日]
,[初回付与日区分]
,[二回目以降付与日区分]
,[有給付与基準日]
)
SELECT
 :createDateTime AS [作成日時]
,:aspitId AS [AspitID]
,[M_社員].[企業CD]
,[M_社員].[社員CD]
,ISNULL(NULLIF([TMP_店舗別勤怠基本].[FC企業CD],0), [M_社員].[企業CD]) AS [FC企業CD]
,帳票表示用.[企業Lコード]
,帳票表示用.[企業L名称]
,ISNULL(帳票表示用.企業Rラベル + '  : ' + CONVERT(VARCHAR,帳票表示用.企業Rコード) + '  ' + 帳票表示用.企業R名称, '') AS [企業R名称]
,[M_店舗].[店舗CD]
,[M_店舗].[店舗名称]
,[M_部署].[部署CD]
,[M_部署].[部署名称]
,[M_社員].[表示用社員CD]
,[M_社員].[氏名]
,[M_社員].[社員区分]
,ISNULL([TMP_店舗別勤怠基本].[人件費累計開始日], TMP_店舗別勤怠基本_企業.[人件費累計開始日]) AS [人件費累計開始日]
,CASE WHEN [M_社員].[社員区分] = 0 THEN ISNULL([TMP_店舗別勤怠基本].[締日], TMP_店舗別勤怠基本_企業.[締日]) ELSE ISNULL([TMP_店舗別勤怠基本].[締日PA], TMP_店舗別勤怠基本_企業.[締日PA]) END AS [締日]
,[M_企業].[年度ﾌﾗｸﾞ] AS [年度フラグ]
,CASE WHEN [M_社員].[社員区分] = 0 THEN ISNULL([TMP_店舗別勤怠基本].[月度ﾌﾗｸﾞ], TMP_店舗別勤怠基本_企業.[月度ﾌﾗｸﾞ]) ELSE ISNULL([TMP_店舗別勤怠基本].[月度ﾌﾗｸﾞPA], TMP_店舗別勤怠基本_企業.[月度ﾌﾗｸﾞPA]) END AS [月度フラグ]
,ISNULL([TMP_店舗別勤怠基本].[有休管理設定ﾌﾗｸﾞ], TMP_店舗別勤怠基本_企業.[有休管理設定ﾌﾗｸﾞ]) AS [有休管理設定フラグ]
,[M_社員].[入社年月日]
,[M_有休管理ﾊﾟﾀｰﾝ設定].[初回付与日区分]
,[M_有休管理ﾊﾟﾀｰﾝ設定].[二回目以降付与日区分]
,[M_有休管理ﾊﾟﾀｰﾝ設定].[有給付与基準日]
 FROM [M_社員] WITH(NOLOCK)
 INNER JOIN [M_店舗] WITH(NOLOCK)
 ON [M_店舗].[企業CD] = [M_社員].[企業CD]
 AND [M_店舗].[店舗CD] = CASE WHEN [M_社員].[新店舗開始日] <= FORMAT(GETDATE(), 'yyyy/MM/dd') THEN [M_社員].[新店舗CD] ELSE [M_社員].[店舗CD] END
 INNER JOIN [M_部署] WITH(NOLOCK)
 ON [M_部署].[企業CD] = [M_社員].[企業CD]
 AND [M_部署].[部署CD] = CASE WHEN [M_社員].[新店舗開始日] <= FORMAT(GETDATE(), 'yyyy/MM/dd') THEN [M_社員].[新部署CD] ELSE [M_社員].[部署CD] END
 LEFT JOIN (SELECT 0 AS [企業CD],0 AS [店舗CD],0 AS 企業Lコード,'' AS 企業L名称,'' AS 企業Rラベル,0 AS 企業Rコード,'' AS 企業R名称) AS 帳票表示用
  ON 帳票表示用.[企業CD] = [M_社員].[企業CD]
 AND 帳票表示用.[店舗CD] = [M_社員].[店舗CD]
 LEFT JOIN [TMP_店舗別勤怠基本] AS TMP_店舗別勤怠基本_企業 WITH(NOLOCK)
 ON TMP_店舗別勤怠基本_企業.[企業CD] = [M_社員].[企業CD]
 AND TMP_店舗別勤怠基本_企業.[店舗CD] = 0
 LEFT JOIN [TMP_店舗別勤怠基本] WITH(NOLOCK)
 ON [TMP_店舗別勤怠基本].[企業CD] = [M_社員].[企業CD]
 AND [TMP_店舗別勤怠基本].[店舗CD] = [M_店舗].[店舗CD]
 LEFT JOIN [M_企業] WITH(NOLOCK)
 ON [M_企業].[企業CD] = ISNULL(NULLIF([TMP_店舗別勤怠基本].[FC企業CD],0), [M_社員].[企業CD])
 LEFT JOIN [M_有休管理ﾊﾟﾀｰﾝ設定] WITH(NOLOCK)
 ON [M_有休管理ﾊﾟﾀｰﾝ設定].[企業CD] = ISNULL(NULLIF([TMP_店舗別勤怠基本].[FC企業CD],0), [M_社員].[企業CD])
 AND [M_有休管理ﾊﾟﾀｰﾝ設定].[有給ﾊﾟﾀｰﾝCD] = [M_社員].[有休ﾊﾟﾀｰﾝCD]
 AND [M_有休管理ﾊﾟﾀｰﾝ設定].[企業設定区分] IN (1, CASE WHEN [M_社員].[社員区分] = 0 THEN 2 ELSE 3 END)
 WHERE EXISTS
(SELECT * FROM (SELECT 0 AS 企業CD, 0 AS 店舗CD, 0 AS 店舗区分, '' AS 店舗名称, 0 AS ソート用企業) AS 抽出店舗
 WHERE [M_店舗].[企業CD] = 抽出店舗.企業CD
 AND [M_店舗].[店舗CD] = 抽出店舗.店舗CD
)
SQL;
        $item = $this->selectReportDisplaySetting();
        $search = "(SELECT 0 AS [企業CD],0 AS [店舗CD],0 AS 企業Lコード,'' AS 企業L名称,'' AS 企業Rラベル,0 AS 企業Rコード,'' AS 企業R名称) AS 帳票表示用";
        $replace = "(" . $this->getReportDisplaySubQuery($criteria['fcmode'], $item, 'forReportDisplay') . ") AS 帳票表示用";
        $sql = str_replace($search, $replace, $sql);
        $search = "(SELECT 0 AS 企業CD, 0 AS 店舗CD, 0 AS 店舗区分, '' AS 店舗名称, 0 AS ソート用企業) AS 抽出店舗";
        $replace = '(' . $this->getSelectedTenpoSubQuery_kigyo($criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix') . ') AS 抽出店舗';
        $sql = str_replace($search, $replace, $sql);
        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('createDateTime', $criteria['createDateTime']);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());

        //---------------------------------------------------------
        // ここまでがINSERT～SELECT～FROM～JOIN～の部分
        // 残りの条件は後述
        //---------------------------------------------------------
        $conditionList = [];

        //--------------------
        // 企業名(R)
        //--------------------
        if ($criteria['kigyo'] > 0) {
            $conditionList[] = "[M_社員].[企業CD] = :kigyoCode";
            $parameterInfoList->addIntValue('kigyoCode', $criteria['kigyo']);
        }

        //--------------------
        // 店舗名
        //--------------------
        if (!in_array('0', $criteria['tenpo'])) {
            $tenpoSqlList = [];
            for ($idx = 0; $idx < count($criteria['tenpo']); $idx++) {
                $kigyoCode = floor($criteria['tenpo'][$idx] / 10000);
                $tenpoCode = $criteria['tenpo'][$idx] % 10000;
                $parameterKigyo = 'tenpoKigyoCode_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                $parameterTenpo = 'tenpoTenpoCode_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                $tenpoSqlList[] = "([M_店舗].[企業CD] = :$parameterKigyo AND [M_店舗].[店舗CD] = :$parameterTenpo)";
                $parameterInfoList->addIntValue(":$parameterKigyo", $kigyoCode);
                $parameterInfoList->addIntValue(":$parameterTenpo", $tenpoCode);
            }
            $conditionList[] = '(' . implode(' OR ', $tenpoSqlList) . ')';
        }

        //--------------------
        // 部署名
        //--------------------
        if (!in_array('0', $criteria['busho'])) {
            $bushoSqlList = [];
            for ($idx = 0; $idx < count($criteria['busho']); $idx++) {
                $kigyoCode = floor($criteria['busho'][$idx] / 10000);
                $bushoCode = $criteria['busho'][$idx] % 10000;
                $parameterKigyo = 'bushoKigyoCode_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                $parameterBusho = 'bushoBushoCode_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                $bushoSqlList[] = "([M_部署].[企業CD] = :$parameterKigyo AND [M_部署].[部署CD] = :$parameterBusho)";
                $parameterInfoList->addIntValue(":$parameterKigyo", $kigyoCode);
                $parameterInfoList->addIntValue(":$parameterBusho", $bushoCode);
            }
            $conditionList[] = '(' . implode(' OR ', $bushoSqlList) . ')';
        }

        //--------------------
        // 従業員区分
        //--------------------
        switch ($criteria['employeeKubun']) {
            case '0': //社員
                $conditionList[] = '[M_社員].[社員区分] = 0';
                break;
            case '1': //PA
                $conditionList[] = '[M_社員].[社員区分] IN (1,2)';
                break;
        }

        //--------------------
        // 従業員
        //--------------------
        if ($this->notEmpty($criteria['employeeCode'])) {
            $conditionList[] = '[M_社員].[表示用社員CD] = :employeeCode';
            $parameterInfoList->addIntValue('employeeCode', $criteria['employeeCode']);
        }

        //--------------------
        // 条件を結合
        //--------------------
        if ($this->notEmpty($conditionList)) {
            $sql .= ' AND ' . implode(' AND ', $conditionList);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $this->bindReportDisplayValue($stmt, $criteria['fcmode'], $item, 'forReportDisplay');
        $this->bindSelectedTenpoValue($stmt, $criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix');
        $stmt->bindParameterInfoList($parameterInfoList);
        return $stmt->executeSql();
    }

    /**
     * ワークテーブルの有給関連項目更新処理。
     *
     * @param array $criteria 検索条件（画面からのリクエストデータ）
     * @throws AspitDatabaseException DBエラー発生時
     * @noinspection ALL TODO バッチへの移植が終わったら消す
     */
    private function updateWorkPaidHolidayColumns(array $criteria)
    {
        //SQL構築（年度の開始終了）
        //※決算月の代わりに人件費累計開始日の前月を使って年度の開始終了を求める
        $sql = <<<SQL
UPDATE [WB_有休管理表] SET
 [前年度開始日] = dbo.fn_Get年度開始日(:varZenNendo_1, CASE WHEN [WB_有休管理表].[人件費累計開始日] = 1 THEN 12 ELSE [WB_有休管理表].[人件費累計開始日] - 1 END, [WB_有休管理表].[締日], [WB_有休管理表].[年度フラグ], [WB_有休管理表].[月度フラグ])
,[前年度終了日] = dbo.fn_Get年度終了日(:varZenNendo_2, CASE WHEN [WB_有休管理表].[人件費累計開始日] = 1 THEN 12 ELSE [WB_有休管理表].[人件費累計開始日] - 1 END, [WB_有休管理表].[締日], [WB_有休管理表].[年度フラグ], [WB_有休管理表].[月度フラグ])
,[年度開始日] = dbo.fn_Get年度開始日(:varNendo_1, CASE WHEN [WB_有休管理表].[人件費累計開始日] = 1 THEN 12 ELSE [WB_有休管理表].[人件費累計開始日] - 1 END, [WB_有休管理表].[締日], [WB_有休管理表].[年度フラグ], [WB_有休管理表].[月度フラグ])
,[年度終了日] = dbo.fn_Get年度終了日(:varNendo_2, CASE WHEN [WB_有休管理表].[人件費累計開始日] = 1 THEN 12 ELSE [WB_有休管理表].[人件費累計開始日] - 1 END, [WB_有休管理表].[締日], [WB_有休管理表].[年度フラグ], [WB_有休管理表].[月度フラグ])
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $criteria['createDateTime']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $zenNendo = (string)($criteria['nendo'] - 1);
        $stmt->bindStrValue('varZenNendo_1', $zenNendo);
        $stmt->bindStrValue('varZenNendo_2', $zenNendo);
        $stmt->bindStrValue('varNendo_1', $criteria['nendo']);
        $stmt->bindStrValue('varNendo_2', $criteria['nendo']);
        //更新処理
        $stmt->executeSql();

        //SQL構築（指定年度が入社前か退職後の社員を削除）
        $sql = <<<SQL
DELETE FROM [WB_有休管理表]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND EXISTS
(SELECT * FROM [M_社員] WITH(NOLOCK)
 WHERE [M_社員].[企業CD] = [WB_有休管理表].[企業CD]
 AND [M_社員].[社員CD] = [WB_有休管理表].[社員CD]
 AND ([M_社員].[退社年月日] < [WB_有休管理表].[年度開始日] OR [WB_有休管理表].[年度終了日] < [M_社員].[入社年月日])
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $criteria['createDateTime']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        $stmt->executeSql();


        //SQL構築
        //・前期有休付与日：前年度の年度範囲で『最初の』有休付与日、有休付与が無い場合空白
        //・今期有休付与日：当年度の年度範囲で『最初の』有休付与日、有休付与が無い場合空白
        //・前期繰越日数：今期有休付与日時点の繰越日数
        //・今期付与日数：当年度の年度範囲での有給付与日数合計
        //・今期失効日数：当年度の年度範囲での失効日数合計
        //・今期有休取得日数：当年度の年度範囲での有休消化日数合計
        $sql = <<<SQL
UPDATE [WB_有休管理表] SET
 [前期有休付与日] = MAIN.前期有休付与日
,[今期有休付与日] = MAIN.今期有休付与日
,[前期繰越日数] = MAIN.前期繰越日数
,[今期付与日数] = ISNULL((SELECT SUM([今期付与日数]) FROM [B_期間別有休残F] AS 今期付与 WITH(NOLOCK)
 WHERE 今期付与.[企業CD] = [WB_有休管理表].[企業CD]
 AND 今期付与.[社員CD] = [WB_有休管理表].[社員CD]
 AND 今期付与.[開始日] BETWEEN [WB_有休管理表].[年度開始日] AND [WB_有休管理表].[年度終了日]
),0)
,[今期失効日数] = ISNULL((SELECT SUM([失効日数]) FROM [B_期間別有休残F] AS 今期付与 WITH(NOLOCK)
 WHERE 今期付与.[企業CD] = [WB_有休管理表].[企業CD]
 AND 今期付与.[社員CD] = [WB_有休管理表].[社員CD]
 AND 今期付与.[開始日] BETWEEN [WB_有休管理表].[年度開始日] AND [WB_有休管理表].[年度終了日]
),0)
,[今期有休取得日数] = ISNULL((SELECT SUM([消化日]) FROM [B_日別有休消化F] AS 今期有休 WITH(NOLOCK)
 WHERE 今期有休.[企業CD] = [WB_有休管理表].[企業CD]
 AND 今期有休.[社員CD] = [WB_有休管理表].[社員CD]
 AND 今期有休.[年月日] BETWEEN [WB_有休管理表].[年度開始日] AND [WB_有休管理表].[年度終了日]
),0)
 FROM (
SELECT
 [WB_有休管理表].[作成日時]
,[WB_有休管理表].[AspitID]
,[WB_有休管理表].[企業CD]
,[WB_有休管理表].[社員CD]
,ISNULL(前期付与.[開始日],'') AS 前期有休付与日
,ISNULL(今期付与.[開始日],'') AS 今期有休付与日
,ISNULL(今期付与.[今期繰越日数],0) AS 前期繰越日数
 FROM [WB_有休管理表]
 LEFT JOIN [B_期間別有休残F] AS 前期付与 WITH(NOLOCK)
 ON 前期付与.[企業CD] = [WB_有休管理表].[企業CD]
 AND 前期付与.[社員CD] = [WB_有休管理表].[社員CD]
 AND 前期付与.[開始日] BETWEEN [WB_有休管理表].[前年度開始日] AND [WB_有休管理表].[前年度終了日]
 AND NOT EXISTS
(SELECT * FROM [B_期間別有休残F] AS TMP WITH(NOLOCK)
 WHERE TMP.[企業CD] = [WB_有休管理表].[企業CD]
 AND TMP.[社員CD] = [WB_有休管理表].[社員CD]
 AND TMP.[開始日] BETWEEN [WB_有休管理表].[前年度開始日] AND [WB_有休管理表].[前年度終了日]
 AND TMP.[開始日] < 前期付与.[開始日]
)
 LEFT JOIN [B_期間別有休残F] AS 今期付与 WITH(NOLOCK)
 ON 今期付与.[企業CD] = [WB_有休管理表].[企業CD]
 AND 今期付与.[社員CD] = [WB_有休管理表].[社員CD]
 AND 今期付与.[開始日] BETWEEN [WB_有休管理表].[年度開始日] AND [WB_有休管理表].[年度終了日]
 AND NOT EXISTS
(SELECT * FROM [B_期間別有休残F] AS TMP WITH(NOLOCK)
 WHERE TMP.[企業CD] = [WB_有休管理表].[企業CD]
 AND TMP.[社員CD] = [WB_有休管理表].[社員CD]
 AND TMP.[開始日] BETWEEN [WB_有休管理表].[年度開始日] AND [WB_有休管理表].[年度終了日]
 AND TMP.[開始日] < 今期付与.[開始日]
)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
) AS MAIN
 WHERE [WB_有休管理表].[作成日時] = MAIN.[作成日時]
 AND [WB_有休管理表].[AspitID] = MAIN.[AspitID]
 AND [WB_有休管理表].[企業CD] = MAIN.[企業CD]
 AND [WB_有休管理表].[社員CD] = MAIN.[社員CD]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $criteria['createDateTime']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        $stmt->executeSql();

        //SQL構築
        //・有休残日数＝『前期繰越日数＋今期付与日数－今期失効日数－今期有休取得日数』
        //・集計期間_開始
        //・・初回付与の場合：入社年月日
        //・・２回目以降の場合：前期有休付与日
        //・集計期間_終了
        //・・初回付与の場合：入社年月日＋６か月－１日
        //・・２回目以降の場合：今期有休付与日－１日
        $sql = <<<SQL
UPDATE [WB_有休管理表] SET
 [有休残日数] = [WB_有休管理表].[前期繰越日数] + [WB_有休管理表].[今期付与日数] - [WB_有休管理表].[今期失効日数] - [WB_有休管理表].[今期有休取得日数]
,[集計期間_開始] = MAIN.集計期間_開始
,[集計期間_終了] = MAIN.集計期間_終了
 FROM (
SELECT
 [WB_有休管理表].[作成日時]
,[WB_有休管理表].[AspitID]
,[WB_有休管理表].[企業CD]
,[WB_有休管理表].[社員CD]
,CASE
 WHEN [WB_有休管理表].[今期有休付与日] = 初回付与.[開始日]
 THEN [M_社員].[入社年月日]
 WHEN [WB_有休管理表].[今期有休付与日] > 初回付与.[開始日]
 THEN [WB_有休管理表].[前期有休付与日]
 ELSE ''
 END AS 集計期間_開始
,CASE
 WHEN [WB_有休管理表].[今期有休付与日] = 初回付与.[開始日]
 THEN FORMAT(DATEADD(DAY, -1, DATEADD(MONTH, 6, [M_社員].[入社年月日])), 'yyyy/MM/dd')
 WHEN [WB_有休管理表].[今期有休付与日] > 初回付与.[開始日]
 THEN FORMAT(DATEADD(DAY, -1, [WB_有休管理表].[今期有休付与日]), 'yyyy/MM/dd')
 ELSE ''
 END AS 集計期間_終了
 FROM [WB_有休管理表]
 LEFT JOIN [M_社員] WITH(NOLOCK)
 ON [M_社員].[企業CD] = [WB_有休管理表].[企業CD]
 AND [M_社員].[社員CD] = [WB_有休管理表].[社員CD]
 LEFT JOIN [B_期間別有休残F] AS 初回付与 WITH(NOLOCK)
 ON 初回付与.[企業CD] = [WB_有休管理表].[企業CD]
 AND 初回付与.[社員CD] = [WB_有休管理表].[社員CD]
 AND NOT EXISTS
(SELECT * FROM [B_期間別有休残F] AS TMP WITH(NOLOCK)
 WHERE TMP.[企業CD] = [WB_有休管理表].[企業CD]
 AND TMP.[社員CD] = [WB_有休管理表].[社員CD]
 AND TMP.[開始日] < 初回付与.[開始日]
)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
) AS MAIN
 WHERE [WB_有休管理表].[作成日時] = MAIN.[作成日時]
 AND [WB_有休管理表].[AspitID] = MAIN.[AspitID]
 AND [WB_有休管理表].[企業CD] = MAIN.[企業CD]
 AND [WB_有休管理表].[社員CD] = MAIN.[社員CD]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $criteria['createDateTime']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        $stmt->executeSql();

        //SQL構築
        //・集計労働日数＝[B_勤怠実績F].[勤務区分]の[M_勤怠基本勤務区分設定].[分類]が１～８の日数
        //・集計労働時間＝[B_勤怠実績F].[実労働時間]の合計
        $sql = <<<SQL
UPDATE [WB_有休管理表] SET
 [集計労働日数] = ISNULL((SELECT COUNT(*) FROM [B_勤怠実績F] WITH(NOLOCK)
 LEFT JOIN [M_勤怠基本勤務区分設定] AS 勤務区分設定_企業
 ON 勤務区分設定_企業.[企業CD] = [WB_有休管理表].[FC企業CD]
 AND 勤務区分設定_企業.[区分] = [B_勤怠実績F].[勤務区分]
 LEFT JOIN [M_勤怠基本勤務区分設定] AS 勤務区分設定_標準
 ON 勤務区分設定_標準.[企業CD] = 0
 AND 勤務区分設定_標準.[区分] = [B_勤怠実績F].[勤務区分]
 WHERE [B_勤怠実績F].[企業CD] = [WB_有休管理表].[企業CD]
 AND [B_勤怠実績F].[社員CD] = [WB_有休管理表].[社員CD]
 AND [B_勤怠実績F].[年月日] BETWEEN [WB_有休管理表].[集計期間_開始] AND [WB_有休管理表].[集計期間_終了]
 AND ISNULL(勤務区分設定_企業.[分類], 勤務区分設定_標準.[分類]) IN (1,2,3,4,5,6,7,8)
),0)
,[集計労働時間] = ISNULL((SELECT SUM([実労働時間]) FROM [B_勤怠実績F] WITH(NOLOCK)
 WHERE [B_勤怠実績F].[企業CD] = [WB_有休管理表].[企業CD]
 AND [B_勤怠実績F].[社員CD] = [WB_有休管理表].[社員CD]
 AND [B_勤怠実績F].[年月日] BETWEEN [WB_有休管理表].[集計期間_開始] AND [WB_有休管理表].[集計期間_終了]
),0)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $criteria['createDateTime']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        $stmt->executeSql();

        //SQL構築
        //・以下の条件を満たす「[今期有休取得日数] < 5」のレコードに[有休取得目標未達]フラグを立てる
        //・・自動付与ありの場合、システム日付＋３か月≧来期付与日
        //・・自動付与なしの場合、システム日付＋３か月≧年度の終了日
        //※来期付与日について
        //・[B_期間別有休残F]のレコードがある場合：二回目以降の付与として扱う
        //・・[初回付与日区分] = 3 OR [二回目以降付与日区分] = 3の場合：[有給付与基準日]の未来直近日
        //・・[二回目以降付与日区分] = 1, [初回付与日区分] = 1の場合：[入社年月日]の月日の未来直近日
        //・・[二回目以降付与日区分] = 1, [初回付与日区分] = 2の場合：[入社年月日]＋６か月の月日の未来直近日
        //・・[二回目以降付与日区分] = 2, [初回付与日区分] = 1の場合：[入社年月日]の月度開始日の月日の未来直近日
        //・・[二回目以降付与日区分] = 2, [初回付与日区分] = 2の場合：[入社年月日]＋６か月の月度開始日の月日の未来直近日
        //・[B_期間別有休残F]のレコードがない場合：初回付与として扱う
        //・・[初回付与日区分] = 1の場合：[入社年月日]
        //・・[初回付与日区分] = 2の場合：[入社年月日]＋６か月
        //・・[初回付与日区分] = 3の場合：[有給付与基準日]の未来直近日
        $sql = <<<SQL
UPDATE [WB_有休管理表] SET
 [有休取得目標未達] = 1
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [今期有休取得日数] < 5
 AND CASE [有休管理設定]
     WHEN 1
     THEN [年度終了日]
     WHEN 2
     THEN CASE WHEN EXISTS (SELECT * FROM [B_期間別有休残F] WITH(NOLOCK) WHERE [B_期間別有休残F].[企業CD] = [WB_有休管理表].[企業CD] AND [B_期間別有休残F].[社員CD] = [WB_有休管理表].[社員CD])
          THEN CASE WHEN [初回付与日区分] = 3 OR [二回目以降付与日区分] = 3
               THEN dbo.fn_Get未来直近日([有給付与基準日])
               ELSE CASE [二回目以降付与日区分]
                    WHEN 1 THEN
                           CASE [初回付与日区分]
                           WHEN 1 THEN dbo.fn_Get未来直近日(RIGHT([入社年月日], 5))
                           WHEN 2 THEN dbo.fn_Get未来直近日(FORMAT(DATEADD(MONTH, 6, [入社年月日]),'MM/dd'))
                           ELSE [年度終了日]
                           END
                    WHEN 2 THEN
                           CASE [初回付与日区分]
                           WHEN 1 THEN dbo.fn_Get未来直近日(RIGHT(dbo.fn_Get月度開始日ofDate([入社年月日], [締日]), 5))
                           WHEN 2 THEN dbo.fn_Get未来直近日(RIGHT(dbo.fn_Get月度開始日ofDate(DATEADD(MONTH, 6, [入社年月日]), [締日]), 5))
                           ELSE [年度終了日]
                           END
                    ELSE [年度終了日]
                    END
               END
          ELSE CASE [初回付与日区分]
               WHEN 1 THEN [入社年月日]
               WHEN 2 THEN FORMAT(DATEADD(MONTH, 6, [入社年月日]),'yyyy/MM/dd')
               WHEN 3 THEN dbo.fn_Get未来直近日([有給付与基準日])
               ELSE [年度終了日]
               END
          END
     END <= :after3month
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $criteria['createDateTime']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('after3month', date_create('today + 3 month')->format(DateTimeUtility::DATE));
        //更新処理
        $stmt->executeSql();
    }

    /**
     * 「次回付与日まで残り３か月以内かつ有休取得日数が５日に満たない従業員を表示する」ためその他のレコードを削除する処理
     *
     * @param string $createDateTime [WB_有休管理表].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     * @noinspection ALL TODO バッチへの移植が終わったら消す
     */
    private function deleteWorkRecordOfUsed(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [WB_有休管理表]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [有休取得目標未達] = 0
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * ワークテーブルのページリスト取得処理。
     *
     * @param array $criteria 検索条件（画面からのリクエストデータ）
     * @return array ワークテーブルのページリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPageList(array $criteria): array
    {
        //SQL構築(件数取得)
        $sql = <<<SQL
SELECT DISTINCT
 [企業CD] * 10000 + [店舗CD] AS キー
,[店舗名称] AS 値
 FROM [WB_有休管理表] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 ORDER BY [企業CD] * 10000 + [店舗CD]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $criteria['createDateTime']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        return $stmt->selectKeyValueData();
    }

    /**
     * 明細データ取得処理。
     *
     * @param array $criteria 検索条件（画面からのリクエストデータ）
     * @return array 明細データ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDetailDataList(array $criteria): array
    {
        //SQL構築(表示用リスト取得)
        $sql = <<<SQL
SELECT
 [企業CD]
,[社員CD]
,[店舗CD]
,[店舗名称]
,[部署CD]
,[部署名称]
,[表示用社員CD]
,[氏名]
,[社員区分]
,CASE [社員区分] WHEN 0 THEN '社' WHEN 1 THEN 'Ｐ' WHEN 2 THEN 'Ａ' END AS 従業員区分
,CASE WHEN [集計期間_開始] > '' AND [集計期間_終了] > '' THEN [集計期間_開始] + ' ～ ' + [集計期間_終了] ELSE '' END AS 集計期間
,[前期有休付与日]
,[今期有休付与日]
,[前期繰越日数]
,[今期付与日数]
,[今期有休取得日数]
,[有休残日数]
,[集計労働日数]
,[集計労働時間]
,[有休取得目標未達]
 FROM [WB_有休管理表] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [企業CD] = :kigyoCode
 AND [店舗CD] = :tenpoCode

SQL;
        switch ($criteria['sortOrder']) {
            case Tbr390Controller::SORT_ORDER_EMPLOYEE:
                $sql .= ' ORDER BY [表示用社員CD]';
                break;
            case Tbr390Controller::SORT_ORDER_BUSHO_EMPLOYEE:
                $sql .= ' ORDER BY [部署CD],[表示用社員CD]';
                break;
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $criteria['createDateTime']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', floor($criteria['pageCode_loadMeisai'] / 10000));
        $stmt->bindIntValue('tenpoCode', $criteria['pageCode_loadMeisai'] % 10000);
        //複数項目取得
        return $stmt->selectArrayData();
    }
    //endregion

    //region 帳票出力での利用メソッド
    /**
     * [L_プレビューログF]・[L_プレビュー検索条件F] への登録処理。
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $programId      プログラムID
     * @return string [L_プレビューログF].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertPreviewLogTables(string $createDateTime, array $requestData, string $programId): string
    {
        $criteriaList = [];

        //対象年度
        $criteriaList[] = ['name' => '対象年度', 'value' => $requestData['nendo']];

        //企業名
        if ($requestData['fcMode'] === FcMode::FC_SEE) {
            $criteriaList[] = ['name' => '企業名', 'value' => $requestData['kigyoName']];
        }

        //店舗名
        if (!$requestData['isTenpo']) {
            $dataCount = count($requestData['tenpo']);
            if ($dataCount === 1) {
                $tenpoOutputText = $requestData['tenpoFirstSelected'];
            } else {
                $tenpoOutputText = $requestData['tenpoFirstSelected'] . ' 他' . ($dataCount - 1) . '店舗';
            }
            $criteriaList[] = ['name' => '店舗名', 'value' => $tenpoOutputText];
        }

        //部署名
        $dataCount = count($requestData['busho']);
        if ($dataCount === 1) {
            $bushoOutputText = $requestData['bushoFirstSelected'];
        } else {
            $bushoOutputText = $requestData['bushoFirstSelected'] . ' 他' . ($dataCount - 1) . '部署';
        }
        $criteriaList[] = ['name' => '部署名', 'value' => $bushoOutputText];

        //従業員区分
        switch ($requestData['employeeKubun']) {
            case '1':
                $criteriaList[] = ['name' => '従業員区分', 'value' => '社員'];
                break;
            case '2':
                $criteriaList[] = ['name' => '従業員区分', 'value' => 'PA'];
                break;
            default:
                $criteriaList[] = ['name' => '従業員区分', 'value' => '全員'];
                break;
        }

        //従業員
        $criteriaList[] = ['name' => '従業員', 'value' => $requestData['employee']];

        //有給取得状況
        if ($requestData['filterUnused']) {
            $monthCount = mb_convert_kana($requestData['filterUnused'], 'N');
            $filterUnusedText = "次回付与日まで残り{$monthCount}か月以内かつ有休取得日数が５日に満たない従業員を表示する";
            $criteriaList[] = ['name' => '有給取得状況', 'value' => $filterUnusedText];
        }

        //表示順
        switch ($requestData['sortOrder']) {
            case Tbr390Controller::SORT_ORDER_EMPLOYEE:
                $criteriaList[] = ['name' => '表示順', 'value' => '従業員コード'];
                break;
            case Tbr390Controller::SORT_ORDER_BUSHO_EMPLOYEE:
                $criteriaList[] = ['name' => '表示順', 'value' => '部署コード／従業員コード'];
                break;
        }

        //出力単位
        if ($requestData['outputBusho']) {
            $criteriaList[] = ['name' => '出力単位', 'value' => '部署'];
        } else {
            $criteriaList[] = ['name' => '出力単位', 'value' => '店舗'];
        }

        $dao = new LPreviewLogDao($this->info);
        $shoriId = $dao->insertPreviewLog($createDateTime, $programId, '');
        $dao->insertPreviewCriteria($shoriId, $createDateTime, $criteriaList);
        return $shoriId;
    }

    /**
     * [L_プレビューログF]と[L_プレビュー検索条件F] の削除処理。
     *
     * プレビュー用のバッチ起動処理で通信エラー発生した際に、処理中のレコードを除去するために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $shoriId [L_プレビューログF].[処理ID]
     */
    public function deletePreviewLogTables(string $shoriId)
    {
        $dao = new LPreviewLogDao($this->info);
        $dao->deletePreviewLogAndCriteria($shoriId);
    }

    /**
     * [L_プレビューログF].[処理ｽﾃｰﾀｽ] の取得処理。
     *
     * @param string $shoriId 処理ID
     * @return string [L_プレビューログF].[処理ｽﾃｰﾀｽ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPreviewStatus(string $shoriId): string
    {
        $dao = new LPreviewLogDao($this->info);
        return $dao->selectPreviewStatus($shoriId);
    }

    /**
     * [L_プレビューログF].[処理ｽﾃｰﾀｽ]が100未満だった場合に、999(異常終了)に更新する処理。
     *
     * プレビュー用のバッチ起動処理で起動エラーが発生した際に、処理中のレコードを異常終了にするために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $shoriId [L_プレビューログF].[処理ID]
     * @return int 更新行数
     */
    public function updatePreviewLogStatus_ProcessingToFailed(string $shoriId): int
    {
        $dao = new LPreviewLogDao($this->info);
        return $dao->updatePreviewLogStatus_ProcessingToFailed($shoriId);
    }
    //endregion

    //region loadHistoryLayerメソッドでの利用メソッド
    /**
     * [L_プレビューログF] の取得処理。
     *
     * @param string $fcmode   FCMode
     * @param int    $keepDays 表示日数
     * @return array [L_プレビューログF]の２次元配列
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPreviewLog(string $fcmode, int $keepDays): array
    {
        $dao = new LPreviewLogDao($this->info);
        return $dao->selectListOfPreviewLog($fcmode, $this->programId, $keepDays);
    }

    /**
     * [L_プレビュー検索条件F] の取得処理（プレビュー実行履歴の検索条件の取得）。
     *
     * @param string $fcmode   FCMode
     * @param int    $keepDays 表示日数
     * @return array ３次元配列（ [ 処理ID =>[L_プレビュー検索条件F]の２次元配列 ] という構造）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPreviewCriteria(string $fcmode, int $keepDays): array
    {
        $dao = new LPreviewLogDao($this->info);
        return $dao->selectListOfPreviewCriteria($fcmode, $this->programId, $keepDays);
    }
    //endregion
}
