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
use App\Common\Enum\UserType;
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
     * システム年度の取得処理。
     *
     * @return int システム年度
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSysNendo(): int
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [M_勤怠基本].[締日]
,[M_勤怠基本].[月度ﾌﾗｸﾞ]
,CASE WHEN [M_勤怠基本].[人件費累計開始日] = 1 THEN 12 ELSE [M_勤怠基本].[人件費累計開始日] - 1 END AS 締月
,[M_企業].[年度ﾌﾗｸﾞ]
 FROM [M_勤怠基本] WITH(NOLOCK)
 INNER JOIN [M_企業] WITH(NOLOCK)
 ON [M_企業].[企業CD] = [M_勤怠基本].[企業CD]
 WHERE [M_勤怠基本].[企業CD] = :kigyoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());
        try {
            //１行の全項目取得
            $data = $stmt->selectFirstRow();
            return (int)$this->getNendoByDate(date_create()->format(DateTimeUtility::DATE), $data['締月'], $data['締日'], $data['年度ﾌﾗｸﾞ'], $data['月度ﾌﾗｸﾞ']);
        } catch (AspitNoRecordException $e) {
            return (int)date_create()->format('Y');
        }
    }

    /**
     * 有休取得目標警告月数の取得処理
     *
     * @return int 有休取得目標警告月数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectMonthCount(): int
    {
        //SQL構築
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
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWBPaidHolidayKanriHyoByCriteria(array $criteria): int
    {
        //事前準備：[TMP_店舗別勤怠基本]のレコード作成
        $kintaiMasterDao = new KintaiMasterDao($this->info);
        $kigyoTenpoList = $this->selectKigyoTenpoList($criteria);
        foreach ($kigyoTenpoList as $kigyoCode => $tenpoCodeList) {
            //バッチ側で使用するため[TMP_店舗別勤怠基本]のレコードを画面側で作成する
            $kintaiMasterDao->selectTmpKintaiMaster((string)$kigyoCode, $tenpoCodeList);
        }

        //事前削除
        $this->deleteWBPaidHolidayKanriHyo($criteria['createDateTime']);
        //登録処理
        return $this->insertWBPaidHolidayKanriHyo($criteria);
    }

    /**
     * 企業店舗リスト作成処理（[TMP_店舗別勤怠基本]のレコード作成用）
     *
     * @param array $criteria 検索条件（画面からのリクエストデータ）
     * @return array 企業店舗リスト（※企業CDでグルーピング）
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectKigyoTenpoList(array $criteria): array
    {
        $aspitSession = $this->getAspitSession();
        if ($aspitSession->workUserType() === UserType::TENPO) {
            //店舗ユーザの場合、自店舗固定
            return [$aspitSession->workComCode() => [$aspitSession->workBrcCode()]];
        }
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
        return array_reduce($list, function (array $carry, array $item) {
            if (!array_key_exists($item['企業CD'], $carry)) {
                $carry[$item['企業CD']] = [];
            }
            $carry[$item['企業CD']][] = $item['店舗CD'];
            return $carry;
        }, []);
    }

    /**
     * [WB_有休管理表]の事前削除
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
     * ・バッチ側で使用する[作成日時]～[有休付与基準日]
     * ・帳票用の[企業Lコード]、[企業L名称]、[企業R名称]、[部署出力フラグ]
     *
     * @param array $criteria 検索条件（画面からのリクエストデータ）
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWBPaidHolidayKanriHyo(array $criteria): int
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $insertLimitPlus1 = Tbr390Controller::INSERT_LIMIT + 1;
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
,[入社前猶予日数]
,[退社後猶予日数]
,[初回付与日区分]
,[二回目以降付与日区分]
,[有休付与基準日]
,[企業Lコード]
,[企業L名称]
,[企業R名称]
,[部署出力フラグ]
)
SELECT TOP $insertLimitPlus1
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
,ISNULL([TMP_店舗別勤怠基本].[入社前猶予期間], 0) AS [入社前猶予日数]
,ISNULL([TMP_店舗別勤怠基本].[退社後猶予期間], 0) AS [退社後猶予日数]
,ISNULL(個別有休パターン設定.[初回付与日区分], 企業基本有休パターン設定.[初回付与日区分]) AS [初回付与日区分]
,ISNULL(個別有休パターン設定.[二回目以降付与日区分], 企業基本有休パターン設定.[二回目以降付与日区分]) AS [二回目以降付与日区分]
,ISNULL(個別有休パターン設定.[有給付与基準日], 企業基本有休パターン設定.[有給付与基準日]) AS 有休付与基準日
,帳票表示用.[企業Lコード]
,帳票表示用.[企業L名称]
,ISNULL(帳票表示用.企業Rラベル + '  : ' + CONVERT(VARCHAR,帳票表示用.企業Rコード) + '  ' + 帳票表示用.企業R名称, '') AS [企業R名称]
,:outputBusho AS [部署出力フラグ]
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
 LEFT JOIN [M_有休管理ﾊﾟﾀｰﾝ設定] AS 個別有休パターン設定 WITH(NOLOCK)
 ON 個別有休パターン設定.[企業CD] = FC企業.[企業CD]
 AND 個別有休パターン設定.[有給ﾊﾟﾀｰﾝCD] = [M_社員].[有休ﾊﾟﾀｰﾝCD]
 AND 個別有休パターン設定.[企業設定区分] = 1
 LEFT JOIN [M_有休管理ﾊﾟﾀｰﾝ設定] AS 企業基本有休パターン設定 WITH(NOLOCK)
 ON 企業基本有休パターン設定.[企業CD] = FC企業.[企業CD]
 AND 企業基本有休パターン設定.[有給ﾊﾟﾀｰﾝCD] = -2
 AND 企業基本有休パターン設定.[企業設定区分] = CASE WHEN [M_社員].[社員区分] = 0 THEN 2 ELSE 3 END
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
        $parameterInfoList->addBoolValue('outputBusho', $criteria['outputBusho'] == 1);

        //---------------------------------------------------------
        // ここまでがINSERT～SELECT～FROM～JOIN～WHERE句固定条件の部分
        // 残りの条件は後述
        //---------------------------------------------------------
        $conditionList = [];


        if ($aspitSession->workUserType() === UserType::TENPO) {
            //--------------------
            // 店舗ユーザ
            //--------------------
            $conditionList[] = "[M_店舗].[企業CD] = :kigyoCode";
            $conditionList[] = "[M_店舗].[店舗CD] = :tenpoCode";
            $parameterInfoList->addIntValue('kigyoCode', $aspitSession->workComCode());
            $parameterInfoList->addIntValue('tenpoCode', $aspitSession->workBrcCode());
        } else {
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
        } else {
            //従業員指定が無い場合、指定年度に所属している可能性が無い従業員を除外する（※.NET側でさらに絞り込みあり）
            //例）年度＝2023ならば、2022/01/02～2024/12/30に所属している従業員を抽出
            //   退社年月日（猶予加味）が2022/01/01以前を除外
            //   入社年月日（猶予加味）が2024/12/31以降を除外
            $conditionList[] = "[M_社員].[退社年月日] > FORMAT(DATEADD(day, -1 * ISNULL([TMP_店舗別勤怠基本].[退社後猶予期間], 0), :borderDateFrom), 'yyyy/MM/dd')";
            $conditionList[] = "[M_社員].[入社年月日] < FORMAT(DATEADD(day, ISNULL([TMP_店舗別勤怠基本].[入社前猶予期間], 0), :borderDateTo), 'yyyy/MM/dd')";
            $parameterInfoList->addStrValue('borderDateFrom', ($criteria['nendo'] - 1) . '/01/01');
            $parameterInfoList->addStrValue('borderDateTo', ($criteria['nendo'] + 1) . '/12/31');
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
            'isSysNendo'   => $this->selectSysNendo() == $criteria['nendo'] ? 1 : 0,
            'showRetiree'  => $criteria['employeeCode'] ? 1 : 0,
        ];
        if ($configurePdfData) {
            $optionCriteria += [
                'formatPage' => $configurePdfData['formatPage'],
                'formatDate' => $configurePdfData['formatDate'],
                'formatTime' => $configurePdfData['formatTime'],
            ];
        }
        if (array_key_exists('selectedPageCode', $criteria)) {
            $optionCriteria += [
                'selectedPageCode'  => $criteria['selectedPageCode'],
                'selectedBushoCode' => $criteria['selectedBushoCode'],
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
        $stmt->bindIntValue('kigyoCode', floor($criteria['pageCode'] / 10000));
        $stmt->bindIntValue('tenpoCode', $criteria['pageCode'] % 10000);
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
        if ($requestData['fcmode'] === FcMode::FC_SEE) {
            $criteriaList[] = ['name' => '企業名', 'value' => $requestData['kigyoName']];
        }

        //店舗名
        if ($this->getAspitSession()->workUserType() !== UserType::TENPO) {
            if ($requestData['selectedTenpoName']) {
                $tenpoOutputText = $requestData['selectedTenpoName'];
            } else {
                $dataCount = count($requestData['tenpo']);
                if ($dataCount === 1) {
                    $tenpoOutputText = $requestData['tenpoFirstSelected'];
                } else {
                    $tenpoOutputText = $requestData['tenpoFirstSelected'] . ' 他' . ($dataCount - 1) . '店舗';
                }
            }
            $criteriaList[] = ['name' => '店舗名', 'value' => $tenpoOutputText];
        }

        //部署名
        if ($requestData['selectedBushoName']) {
            $bushoOutputText = $requestData['selectedBushoName'];
        } else {
            $dataCount = count($requestData['busho']);
            if ($dataCount === 1) {
                $bushoOutputText = $requestData['bushoFirstSelected'];
            } else {
                $bushoOutputText = $requestData['bushoFirstSelected'] . ' 他' . ($dataCount - 1) . '部署';
            }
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
        if ($requestData['employeeCode']) {
            $criteriaList[] = ['name' => '従業員', 'value' => $requestData['employeeCode']];
        }

        //有休取得状況
        if ($requestData['filterUnused']) {
            $monthCount = mb_convert_kana($requestData['filterUnused'], 'N');
            $filterUnusedText = "次回付与日まで残り{$monthCount}か月以内かつ有休取得日数が５日に満たない従業員を表示する";
            $criteriaList[] = ['name' => '有休取得状況', 'value' => $filterUnusedText];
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
