<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Kintai\Dao;

//インポート
use App\Common\Dao\Food\Kintai\BaseKintaiDao;
use App\Common\Dao\Food\Kintai\KintaiMasterDao;
use App\Common\Dao\Food\LDownloadLogDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\NameMethod;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Kintai\Tbf200Controller;


/**
 * 「勤怠データダウンロード」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 18.8.27  No.17_088 勤怠大改修PJ_2次 新規作成 by 岩武
 * @version  Rev 18.11.1  No.17_088 勤怠大改修PJ_2次 新規作成 by 吉村み
 * @version  Rev 19.3.22  No.17_089 勤怠大改修PJ_3次（s-682） 六適用区分変換対応 by 吉村
 * @version  Rev 20.11.16 No.108 勤怠データダウンロードのパターン項目追加（s-1035） by 松尾
 * @version  Rev 24.4.24  V2A9-1023 有休管理新機能の追加（2次）（s-1106） by 鷺山
 */
class Tbf200Dao extends BaseKintaiDao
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

    /**
     * [M_勤怠データ_DLパターン]レコード取得処理。
     *
     * @param string $kubun [M_勤怠データ_DLパターン].[区分]
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDownloadPatternInfo(string $kubun): array
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT
 [パターンCD]
,[パターン名称]
,[DLファイル名]
,[勤怠パターン]
,CASE WHEN [対象Viewテーブル名] Like '%勤怠集計%' THEN 1 ELSE 0 END AS 勤怠集計フラグ
 FROM [M_勤怠データ_DLパターン] WITH(NOLOCK)
 WHERE EXISTS
(SELECT * FROM [M_勤怠データ_DLパターン詳細] WITH(NOLOCK)
 WHERE [M_勤怠データ_DLパターン詳細].[パターンCD] = [M_勤怠データ_DLパターン].[パターンCD]
)
 AND NOT EXISTS
(SELECT * FROM [M_勤怠データ_DL未使用パターン] WITH(NOLOCK)
 WHERE [M_勤怠データ_DL未使用パターン].[パターンCD] = [M_勤怠データ_DLパターン].[パターンCD]
 AND [M_勤怠データ_DL未使用パターン].[企業CD] = :kigyoCode_1
 AND [M_勤怠データ_DL未使用パターン].[ﾕｰｻﾞID] = :userId_1
)
 AND [画面表示フラグ] = 1
 AND [区分] = :kubun
SQL;
        $sql .= ' AND ([企業CD] = 0';
        $sql .= '  OR ([企業CD] = :kigyoCode_2';
        if ($aspitSession->logonUserType() !== UserType::ASPIT) {
            $sql .= '  AND ([DL対象] = 0 OR ([DL対象] = 1 AND [店舗CD] = :tenpoCode) OR ([DL対象] = 2 AND [特定ユーザID] = :userId_2))';
        }
        $sql .= '  )';
        $sql .= ' )';
        $sql .= ' ORDER BY';
        $sql .= ' [企業CD] DESC';
        $sql .= ' ,[DL対象] DESC';
        $sql .= ' ,[表示順]';
        $sql .= ' ,[パターン名称]';
        $sql .= ' ,[パターンCD]';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kubun', $kubun);
        $stmt->bindIntValue('kigyoCode_1', $aspitSession->workComCode());
        $stmt->bindIntValue('kigyoCode_2', $aspitSession->workComCode());
        $stmt->bindStrValue('userId_1', $aspitSession->logonUserId());
        if ($aspitSession->logonUserType() !== UserType::ASPIT) {
            $stmt->bindIntValue('tenpoCode', $aspitSession->workBrcCode());
            $stmt->bindStrValue('userId_2', $aspitSession->logonUserId());
        }
        return $stmt->selectArrayData();
    }

    /**
     * [WB_有休管理表]登録処理。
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
        $insertLimitPlus1 = Tbf200Controller::INSERT_LIMIT + 1;
        $sql = <<<SQL
INSERT INTO [WB_有休管理表]
([作成日時]
,[AspitID]
,[企業CD]
,[企業略称]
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
,[M_企業].[企業略称]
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
,0 AS [部署出力フラグ]
 FROM [M_社員] WITH(NOLOCK)
 INNER JOIN [M_企業] WITH(NOLOCK)
 ON [M_企業].[企業CD] = [M_社員].[企業CD]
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
        if ($criteria['employeeKubun_Shain'] | $criteria['employeeKubun_Part'] | $criteria['employeeKubun_Arbeit']) {
            $employeeKubun = [];
            if ($criteria['employeeKubun_Shain']) {
                $employeeKubun[] = '0';
            }
            if ($criteria['employeeKubun_Part']) {
                $employeeKubun[] = '1';
            }
            if ($criteria['employeeKubun_Arbeit']) {
                $employeeKubun[] = '2';
            }
            $employeeKubunCriteria = '[M_社員].[社員区分] IN ( ';
            for ($idx = 0, $size = count($employeeKubun); $idx < $size; $idx++) {
                if ($idx == 0) {
                    $employeeKubunCriteria .= $employeeKubun[0];
                } else {
                    $employeeKubunCriteria .= ' ,' . $employeeKubun[$idx];
                }
            }
            $employeeKubunCriteria .= ')';
            $conditionList[] = $employeeKubunCriteria;
        }

        //--------------------
        // 従業員
        //--------------------
        if ($this->notEmpty($criteria['employeeCode_From'])) {
            if ($criteria['employeeCode_Method'] === Tbf200Controller::EMPLOYEE_CODE_VALUE) {
                // 従業員コード（区分）＝１：値指定
                $conditionList[] = '[M_社員].[表示用社員CD] = :employeeCode';
                $parameterInfoList->addIntValue('employeeCode', $criteria['employeeCode_From']);
            } else {
                // 従業員コード（区分）＝４：範囲指定
                if ($this->notEmpty($criteria['employeeCode_To'])) {
                    $conditionList[] = '[M_社員].[表示用社員CD] BETWEEN :employeeCodeFrom AND :employeeCodeTo';
                    $parameterInfoList->addIntValue('employeeCodeFrom', $criteria['employeeCode_From']);
                    $parameterInfoList->addIntValue('employeeCodeTo', $criteria['employeeCode_To']);
                } else {
                    // 従業員コードToが空欄の場合、【条件】From以降の従業員CD
                    $conditionList[] = '[M_社員].[表示用社員CD] >= :employeeCodeFrom';
                    $parameterInfoList->addIntValue('employeeCodeFrom', $criteria['employeeCode_From']);
                }
            }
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
        // 管理区分
        //--------------------
        if ($criteria['kanriKubun1'] | $criteria['kanriKubun2'] | $criteria['kanriKubun3']) {
            if ($criteria['kanriKubun1']) {
                $kigyoCode = substr($criteria['kanriKubun1'], 0, 8);
                $kanriKubunCode = substr($criteria['kanriKubun1'], 8, 2);
                $conditionList[] = '[M_社員].[企業CD] = :kigyoCode1 AND ([M_社員].[管理区分] = :kanriKubun11 OR [M_社員].[管理区分2] = :kanriKubun12 OR [M_社員].[管理区分3] = :kanriKubun13)';
                $parameterInfoList->addIntValue('kigyoCode1', $kigyoCode);
                $parameterInfoList->addIntValue('kanriKubun11', $kanriKubunCode);
                $parameterInfoList->addIntValue('kanriKubun12', $kanriKubunCode);
                $parameterInfoList->addIntValue('kanriKubun13', $kanriKubunCode);
            }
            if ($criteria['kanriKubun2']) {
                $kigyoCode = substr($criteria['kanriKubun2'], 0, 8);
                $kanriKubunCode = substr($criteria['kanriKubun2'], 8, 2);
                $conditionList[] = '[M_社員].[企業CD] = :kigyoCode2 AND ([M_社員].[管理区分] = :kanriKubun21 OR [M_社員].[管理区分2] = :kanriKubun22 OR [M_社員].[管理区分3] = :kanriKubun23)';
                $parameterInfoList->addIntValue('kigyoCode2', substr($criteria['kanriKubun2'], 0, 8));
                $parameterInfoList->addIntValue('kanriKubun21', $kanriKubunCode);
                $parameterInfoList->addIntValue('kanriKubun22', $kanriKubunCode);
                $parameterInfoList->addIntValue('kanriKubun23', $kanriKubunCode);
            }
            if ($criteria['kanriKubun3']) {
                $kigyoCode = substr($criteria['kanriKubun3'], 0, 8);
                $kanriKubunCode = substr($criteria['kanriKubun3'], 8, 2);
                $conditionList[] = '[M_社員].[企業CD] = :kigyoCode3 AND ([M_社員].[管理区分] = :kanriKubun31 OR [M_社員].[管理区分2] = :kanriKubun32 OR [M_社員].[管理区分3] = :kanriKubun33)';
                $parameterInfoList->addIntValue('kigyoCode3', substr($criteria['kanriKubun3'], 0, 8));
                $parameterInfoList->addIntValue('kanriKubun31', $kanriKubunCode);
                $parameterInfoList->addIntValue('kanriKubun32', $kanriKubunCode);
                $parameterInfoList->addIntValue('kanriKubun33', $kanriKubunCode);
            }
        }

        //--------------------
        // 氏名
        //--------------------
        if ($this->notEmpty($criteria['employeeName'])) {
            switch ($criteria['employeeName_Method']) {
                case NameMethod::EXACT_MATCH:
                    $conditionList[] = '[M_社員].[氏名] = :employeeName';
                    $parameterInfoList->addStrValue('employeeName', $criteria['employeeName']);
                    break;
                case NameMethod::FORWARD_MATCH:
                    $conditionList[] = '[M_社員].[氏名] LIKE :employeeName';
                    $parameterInfoList->addStrValue('employeeName', $this->formatToForwardMatch($criteria['employeeName']));
                    break;
                case NameMethod::BACKWARD_MATCH:
                    $conditionList[] = '[M_社員].[氏名] LIKE :employeeName';
                    $parameterInfoList->addStrValue('employeeName', $this->formatToBackwardMatch($criteria['employeeName']));
                    break;
                default:
                    //FUZZY_SEARCH
                    $conditionList[] = '[M_社員].[氏名] LIKE :employeeName';
                    $parameterInfoList->addStrValue('employeeName', $this->formatToFuzzySearch($criteria['employeeName']));
                    break;
            }
        }

        //--------------------
        // 条件結合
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
     * ワークテーブル登録処理。
     * 検索条件を各種ワークテーブルに登録する。
     *
     * @param array $criteria 検索条件
     * @return void
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertSearchConditionToWorkTable(array $criteria)
    {
        $optionCriteria = [
            'kigyo'                   => $criteria['kigyo'],
            'dataKubun'               => $criteria['dataKubun'],
            'targetRangeKubun'        => $criteria['targetRangeKubun'],
            'targetDateRange'         => $criteria['targetDateRange'],
            'displayTenpoKubun'       => $criteria['displayTenpoKubun'],
            'employeeKubun_Shain'     => $criteria['employeeKubun_Shain'],
            'employeeKubun_Part'      => $criteria['employeeKubun_Part'],
            'employeeKubun_Arbeit'    => $criteria['employeeKubun_Arbeit'],
            'retireeDisplay'          => $criteria['retireeDisplay'] ?? '1',
            'employeeCode_From'       => $criteria['employeeCode_From'],
            'employeeCode_To'         => $criteria['employeeCode_To'],
            'employeeCode_Method'     => $criteria['employeeCode_Method'],
            'employeeName'            => $criteria['employeeName'] ?? '',
            'employeeName_Method'     => $criteria['employeeName_Method'] ?? '1',
            'outputNoWork'            => $criteria['outputNoWork'],
            'dlTarget'                => $criteria['dlTarget'],
            'dlTarget_Error'          => $criteria['dlTarget_Error'],
            'dlTarget_Modify'         => $criteria['dlTarget_Modify'],
            'dlTarget_NotExistDakoku' => $criteria['dlTarget_NotExistDakoku'],
            'targetDateShain_From'    => $criteria['targetDateShain_From'],
            'targetDateShain_To'      => $criteria['targetDateShain_To'],
            'targetDatePA_From'       => $criteria['targetDatePA_From'],
            'targetDatePA_To'         => $criteria['targetDatePA_To'],
            'targetDate_From'         => $criteria['targetDate_From'],
            'targetDate_To'           => $criteria['targetDate_To'],
            'existRecord_Tenpo'       => '0',
            'existRecord_Busho'       => '0',
            'existRecord_KanriKubun'  => '0',
            'nendo'                   => '0',
            'filterUnused'            => '0',
        ];
        $dataKubun = $criteria['dataKubun'];
        //セレクトの情報を登録（※有休管理表情報の場合対処済みのため、有休履歴ではdisabledのため対象外）
        if ($dataKubun != Tbf200Controller::TARGET_DATA_PAID_HOLIDAY_MNG
            && $dataKubun != Tbf200Controller::TARGET_DATA_PAID_HOLIDAY_HST) {
            //[W_抽出条件_選択店舗]事前削除
            $this->logger->debug('Tbf200Dao->deleteCriteriaTenpoWork：[W_抽出条件_選択店舗]事前削除');
            $this->deleteCriteriaTenpoWork($criteria['createDateTime']);
            if ($this->getAspitSession()->workUserType() !== UserType::TENPO) {
                if (!in_array('0', $criteria['tenpo'], true)) {
                    //選択店舗
                    foreach ($criteria['tenpo'] as $tenpo) {
                        $kigyoCode = substr($tenpo, 0, 8);
                        $tenpoCode = substr($tenpo, -4);
                        //[W_抽出条件_選択店舗]登録
                        $this->logger->debug('Tbf200Dao->insertCriteriaTenpoWork：[W_抽出条件_選択店舗]登録');
                        $this->insertCriteriaTenpoWork($kigyoCode, $tenpoCode, $criteria['createDateTime']);
                    }
                    $optionCriteria['existRecord_Tenpo'] = '1';
                }
            }
            if ($criteria['busho'] !== '') {
                //[W_抽出条件_選択部署]事前削除
                $this->logger->debug('Tbf200Dao->deleteCriteriaBushoWork：[W_抽出条件_選択部署]事前削除');
                $this->deleteCriteriaBushoWork($criteria['createDateTime']);
                if (!in_array('0', $criteria['busho'], true)) {
                    foreach ($criteria['busho'] as $busho) {
                        $kigyoCode = substr($busho, 0, 8);
                        $bushoCode = substr($busho, -4);
                        //[W_抽出条件_選択部署]登録
                        $this->logger->debug('Tbf201Dao->insertCriteriaBushoWork：[W_抽出条件_選択部署]登録');
                        $this->insertCriteriaBushoWork($kigyoCode, $bushoCode, $criteria['createDateTime']);
                    }
                    $optionCriteria['existRecord_Busho'] = '1';
                }
            }
            //[W_抽出条件_選択管理区分]事前削除
            $this->logger->debug('Tbf201Dao->deleteCriteriaKanriKubunWork：[W_抽出条件_選択管理区分]事前削除');
            $this->deleteCriteriaKanriKubunWork($criteria['createDateTime']);
            $kanriKubunList = [];
            for ($i = 1; $i <= 3; $i++) {
                if ($criteria['kanriKubun' . $i] !== '0') {
                    $kanriKubunList[] = $criteria['kanriKubun' . $i];
                }
            }
            $kanriKubunList = array_unique($kanriKubunList);
            foreach ($kanriKubunList as $kanriKubun) {
                $kigyoCode = substr($kanriKubun, 0, 8);
                $kanriKubunCode = substr($kanriKubun, -2);
                //[W_抽出条件_選択管理区分]登録
                $this->logger->debug('Tbf201Dao->insertCriteriaKanriKubunWork：[W_抽出条件_選択管理区分]登録');
                $this->insertCriteriaKanriKubunWork($kigyoCode, $kanriKubunCode, $criteria['createDateTime']);
                $optionCriteria['existRecord_KanriKubun'] = '1';
            }
        }
        //対象データ：有休管理表情報の場合、画面「年度」「有休取得状況」の値を追加、各種対象期間に固定値を追加
        if ($dataKubun === Tbf200Controller::TARGET_DATA_PAID_HOLIDAY_MNG) {
            $optionCriteria['nendo'] = $criteria['nendo'];
            $optionCriteria['filterUnused'] = $criteria['filterUnused'] ?? '0';
            $optionCriteria['targetDate_From'] = '9999/99/99';
            $optionCriteria['targetDate_To'] = '9999/99/99';
            $optionCriteria['targetDateShain_From'] = '9999/99/99';
            $optionCriteria['targetDateShain_To'] = '9999/99/99';
            $optionCriteria['targetDatePA_From'] = '9999/99/99';
            $optionCriteria['targetDatePA_To'] = '9999/99/99';
        }
        //対象データ：有休履歴一覧情報の場合、画面「従業員コード」の値をセット
        if ($dataKubun === Tbf200Controller::TARGET_DATA_PAID_HOLIDAY_HST) {
            $optionCriteria['employeeCode_From'] = $criteria['employeeCode'];
            $optionCriteria['employeeCode_To'] = $criteria['employeeCode'];
        }
        //[W_抽出条件]事前削除
        $this->logger->debug('Tbf200Dao->deleteCriteriaWork：[W_抽出条件]事前削除');
        $this->deleteCriteriaWork($criteria['createDateTime']);
        //[W_抽出条件]登録
        $this->logger->debug('Tbf201Dao->insertCriteriaWork：[W_抽出条件]登録');
        $this->insertCriteriaWork($criteria, $optionCriteria);
    }

    /**
     * [W_抽出条件_選択店舗]レコード削除処理。
     *
     * @param string $createDateTime [W_抽出条件_選択店舗].[作成日時]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteCriteriaTenpoWork(string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[W_抽出条件_選択店舗]
WHERE [dbo].[W_抽出条件_選択店舗].[AspitID] = :aspitId
AND [dbo].[W_抽出条件_選択店舗].[作成日時] = :createDateTime
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        //DELETE実行
        return $stmt->executeSql();
    }

    /**
     * [W_抽出条件_選択店舗]の登録処理。
     *
     * @param string $kigyoCode      企業CD
     * @param string $tenpoCode      店舗CD
     * @param string $createDateTime 作成日時
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertCriteriaTenpoWork(string $kigyoCode, string $tenpoCode, string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO W_抽出条件_選択店舗 (
作成日時
, AspitID
, 選択企業CD
, 選択店舗CD
) VALUES (
:createDateTime
, :aspitId
, :kigyoCode
, :tenpoCode
)
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        //INSERT実行
        return $stmt->executeSql();
    }

    /**
     * [W_抽出条件_選択部署]レコード削除処理。
     *
     * @param string $createDateTime [W_抽出条件_選択部署].[作成日時]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteCriteriaBushoWork(string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[W_抽出条件_選択部署]
WHERE [dbo].[W_抽出条件_選択部署].[AspitID] = :aspitId
AND [dbo].[W_抽出条件_選択部署].[作成日時] = :createDateTime
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        //DELETE実行
        return $stmt->executeSql();
    }

    /**
     * [W_抽出条件_選択部署]の登録処理。
     *
     * @param string $kigyoCode      企業CD
     * @param string $bushoCode      部署CD
     * @param string $createDateTime 作成日時
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertCriteriaBushoWork(string $kigyoCode, string $bushoCode, string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO W_抽出条件_選択部署 (
作成日時
, AspitID
, 選択企業CD
, 選択部署CD
) VALUES (
:createDateTime
, :aspitId
, :kigyoCode
, :bushoCode
)
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('bushoCode', $bushoCode);
        //INSERT実行
        return $stmt->executeSql();
    }

    /**
     * [W_抽出条件_選択管理区分]の削除処理。
     *
     * @param string $createDateTime 作成日時
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteCriteriaKanriKubunWork(string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].W_抽出条件_選択管理区分
WHERE [dbo].W_抽出条件_選択管理区分.作成日時 = :createDateTime
AND [dbo].W_抽出条件_選択管理区分.AspitID = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //DELETE実行
        return $stmt->executeSql();
    }

    /**
     * [W_抽出条件_選択管理区分]の登録処理。
     *
     * @param string $kigyoCode      企業CD
     * @param string $kanriKubunCode 管理区分CD
     * @param string $createDateTime 作成日時
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertCriteriaKanriKubunWork(string $kigyoCode, string $kanriKubunCode, string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO W_抽出条件_選択管理区分 (
作成日時
, AspitID
, 選択企業CD
, 選択管理区分
) VALUES (
:createDateTime
, :aspitId
, :kigyoCode
, :kanriKubunCode
)
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('kanriKubunCode', $kanriKubunCode);
        //INSERT実行
        return $stmt->executeSql();
    }

    /**
     * [W_抽出条件]レコード削除処理。
     *
     * @param string $createDateTime [W_抽出条件].[作成日時]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteCriteriaWork(string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[W_抽出条件]
WHERE [dbo].[W_抽出条件].[AspitID] = :aspitId
AND [dbo].[W_抽出条件].[作成日時] = :createDateTime
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        //DELETE実行
        return $stmt->executeSql();
    }

    /**
     * [W_抽出条件]の登録処理。
     *
     * @param array $criteria
     * @param array $optionCriteria
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertCriteriaWork(array $criteria, array $optionCriteria): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO W_抽出条件 (
作成日時
, AspitID
, パターンCD
, DLファイル名
, 圧縮形式
, FcMode
, 利用者区分
, ユーザ企業CD
, ユーザ店舗CD
, ユーザID
, オプション条件
) VALUES (
:createDateTime_1
, :aspitId_1
, :patternCode_1
, :downloadFileName_1
, :archiveType_1
, :fcmode_1
, :workUserType_1
, :workComCode_1
, :workBrcCode_1
, :logonUserId_1
, :optionCriteria_1
)
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('createDateTime_1', $criteria['createDateTime']);
        $stmt->bindIntValue('patternCode_1', $criteria['patternCode']);
        $stmt->bindStrValue('downloadFileName_1', $criteria['downloadFileName']);
        $stmt->bindIntValue('archiveType_1', $criteria['archiveType']);
        $stmt->bindIntValue('fcmode_1', $criteria['fcmode']);
        $stmt->bindIntValue('workUserType_1', $this->getAspitSession()->workUserType());
        $stmt->bindIntValue('workComCode_1', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('workBrcCode_1', $this->getAspitSession()->workBrcCode());
        $stmt->bindStrValue('logonUserId_1', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('optionCriteria_1', json_encode($optionCriteria));
        //INSERT実行
        return $stmt->executeSql();
    }

    /**
     * ログテーブル登録処理。
     *
     * @param array  $criteria      検索条件
     * @param string $kintaiPattern 勤怠パターン
     * @return string 処理ID
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertDownloadInfoToLogTable(array $criteria, string $kintaiPattern): string
    {
        $dao = new LDownloadLogDao($this->info);
        //[L_ダウンロードログF]登録
        $this->logger->debug('Tbf200Dao->insertDownloadLog：[L_ダウンロードログF]登録');
        $shoriId = $dao->insertDownloadLog($criteria['createDateTime'], $this->programId, $criteria['downloadFileName']);

        $criteriaList = [];
        //対象データ
        $searchCondName = '対象データ';
        $searchCondValue = '';
        $dataKubun = $criteria['dataKubun'];
        switch ($dataKubun) {
            case Tbf200Controller::TARGET_DATA_KINTAI:
                $searchCondValue = '勤怠実績';
                break;
            case Tbf200Controller::TARGET_DATA_EMPLOYEE_INFO:
                $searchCondValue = '従業員情報';
                break;
            case Tbf200Controller::TARGET_DATA_EMPLOYEE_HISTORY:
                $searchCondValue = '従業員履歴';
                break;
            case Tbf200Controller::TARGET_DATA_PAID_HOLIDAY_MNG:
                $searchCondValue = '有休管理表情報';
                break;
            case Tbf200Controller::TARGET_DATA_PAID_HOLIDAY_HST:
                $searchCondValue = '有休履歴一覧情報';
                break;
        }
        $criteriaList[] = [
            'name'  => $searchCondName,
            'value' => $searchCondValue,
        ];
        //ダウンロードパターン
        $searchCondName = 'ダウンロードパターン';
        switch ($dataKubun) {
            case Tbf200Controller::TARGET_DATA_KINTAI:
                $downloadPattern = $criteria['downloadPatternKin'];
                break;
            case Tbf200Controller::TARGET_DATA_PAID_HOLIDAY_MNG:
                $downloadPattern = $criteria['downloadPatternPaidHolidayMng'];
                break;
            case Tbf200Controller::TARGET_DATA_PAID_HOLIDAY_HST:
                $downloadPattern = $criteria['downloadPatternPaidHolidayHst'];
                break;
            default://TARGET_DATA_EMPLOYEE_INFO, TARGET_DATA_EMPLOYEE_HISTORY
                $downloadPattern = $criteria['downloadPatternEmp'];
                break;
        }
        $searchCondValue = '(' . ltrim(substr($downloadPattern, 0, 4), '0') . ')' . $criteria['downloadPatternName'];
        $criteriaList[] = [
            'name'  => $searchCondName,
            'value' => $searchCondValue,
        ];
        //ダウンロードファイル名
        $searchCondName = 'ダウンロードファイル名';
        if ($this->notEmpty($criteria['downloadFileName'])) {
            $searchCondValue = $criteria['downloadFileName'];
        } else {
            $searchCondValue = $criteria['downloadFileNameLabel'];
        }
        $criteriaList[] = [
            'name'  => $searchCondName,
            'value' => $searchCondValue,
        ];
        //圧縮形式
        $searchCondName = '圧縮形式';
        switch ($criteria['archiveType']) {
            case Tbf200Controller::ARCHIVE_TYPE_CAB:
                $searchCondValue = 'CAB形式';
                break;
            case Tbf200Controller::ARCHIVE_TYPE_ZIP:
                $searchCondValue = 'ZIP形式';
                break;
            default:
                $searchCondValue = '非圧縮';
        }
        $criteriaList[] = [
            'name'  => $searchCondName,
            'value' => $searchCondValue,
        ];
        //対象期間
        $searchCondName = '対象期間';
        if ($dataKubun === Tbf200Controller::TARGET_DATA_EMPLOYEE_INFO) {
            //対象データが「従業員情報」の場合
            $searchCondValue = '指定無し';
        } elseif ($dataKubun === Tbf200Controller::TARGET_DATA_PAID_HOLIDAY_MNG) {
            // 対象データが「有休管理表情報」の場合
            $searchCondValue = $criteria['nendo'] . '年度';
        } else {
            if ($criteria['targetRangeKubun'] === Tbf200Controller::SEARCH_CONDITION_GETSUDO) {
                //月度の場合
                if ($criteria['targetDateRange'] === Tbf200Controller::TARGET_PERIOD_SINGLE) {
                    //単月指定の場合
                    $searchCondValue = $criteria['targetYmFrom_Y'] . '年' . $criteria['targetYmFrom_M'] . '月度';
                } else {
                    //範囲指定の場合
                    $searchCondValue = $criteria['targetYmFrom_Y'] . '年' . $criteria['targetYmFrom_M'] . '月度 ～ ' . $criteria['targetYmTo_Y'] . '年' . $criteria['targetYmTo_M'] . '月度';
                }
            } else {
                //日付の場合
                if ($criteria['targetDateRange'] === Tbf200Controller::TARGET_PERIOD_SINGLE) {
                    //単日指定の場合
                    $searchCondValue = $criteria['targetDateFrom_Y'] . "年" .
                        $criteria['targetDateFrom_M'] . "月" .
                        $criteria['targetDateFrom_D'] . "日";
                } else {
                    //範囲指定の場合
                    $searchCondValue = $criteria['targetDateFrom_Y'] . "年" .
                        $criteria['targetDateFrom_M'] . "月" .
                        $criteria['targetDateFrom_D'] . "日 ～ " .
                        $criteria['targetDateTo_Y'] . "年" .
                        $criteria['targetDateTo_M'] . "月" .
                        $criteria['targetDateTo_D'] . "日";
                }
            }
        }
        $criteriaList[] = [
            'name'  => $searchCondName,
            'value' => $searchCondValue,
        ];
        //企業
        if ($criteria['fcmode'] === FcMode::FC_SEE || $criteria['fcmode'] === FcMode::FC_SER) {
            switch ($criteria['fcmode']) {
                case FcMode::FC_SEE:
                    $searchCondName = '企業(R)';
                    break;
                case FcMode::FC_SER:
                    $searchCondName = '企業(E)';
                    break;
            }
            $searchCondValue = $criteria['kigyoName'];
            $criteriaList[] = [
                'name'  => $searchCondName,
                'value' => $searchCondValue,
            ];
        }
        //：有休履歴一覧情報の場合不要
        if ($dataKubun !== Tbf200Controller::TARGET_DATA_PAID_HOLIDAY_HST) {
            //店舗
            if ($this->getAspitSession()->workUserType() !== UserType::TENPO) {
                $searchCondName = '店舗';
                try {
                    $searchCondValue = $this->selectTenpoInfoForDownloadSearchConditionF($criteria['createDateTime']);
                } catch (AspitNoRecordException $e) {
                    $searchCondValue = '全ての店舗';
                }
                $criteriaList[] = [
                    'name'  => $searchCondName,
                    'value' => $searchCondValue,
                ];
            }
            //表示対象データ
            if ($dataKubun === Tbf200Controller::TARGET_DATA_KINTAI) {
                $searchCondName = '表示対象データ';
                if ($criteria['displayTenpoKubun'] === Tbf200Controller::DISPLAY_TENPO_AFFILIATION) {
                    $searchCondValue = '現在の所属店舗';
                } else {
                    $searchCondValue = '入力店舗';
                }
                $criteriaList[] = [
                    'name'  => $searchCondName,
                    'value' => $searchCondValue,
                ];
            }
            //部署
            $searchCondName = '部署';
            try {
                $searchCondValue = $this->selectBushoInfoForDownloadSearchConditionF($criteria['createDateTime']);
            } catch (AspitNoRecordException $e) {
                $searchCondValue = '全ての部署';
            }
            $criteriaList[] = [
                'name'  => $searchCondName,
                'value' => $searchCondValue,
            ];
            //従業員区分
            $searchCondName = '従業員区分';
            $searchCondList = [];
            if ($criteria['employeeKubun_Shain']) {
                $searchCondList[] = '社員';
            }
            if ($criteria['employeeKubun_Part']) {
                $searchCondList[] = 'パート';
            }
            if ($criteria['employeeKubun_Arbeit']) {
                $searchCondList[] = 'アルバイト';
            }
            $searchCondValue = implode('、', $searchCondList);
            $criteriaList[] = [
                'name'  => $searchCondName,
                'value' => $searchCondValue,
            ];
            //退職者
            $searchCondName = '退職者';
            if ($criteria['retireeDisplay'] === Tbf200Controller::RETIREE_DISPLAY) {
                $searchCondValue = '表示';
            } else {
                $searchCondValue = '非表示';
            }
            $criteriaList[] = [
                'name'  => $searchCondName,
                'value' => $searchCondValue,
            ];
            //管理区分
            $searchCondName = '管理区分';
            $searchCondValue = $this->selectKanriKubunInfoForDownloadSearchConditionF($criteria['kanriKubun1'], $criteria['kanriKubun2'], $criteria['kanriKubun3']);
            $criteriaList[] = [
                'name'  => $searchCondName,
                'value' => $searchCondValue,
            ];
            //従業員コード
            $searchCondName = '従業員コード';
            if ($criteria['employeeCode_Method'] === Tbf200Controller::EMPLOYEE_CODE_VALUE) {
                //値指定の場合
                if ($this->notEmpty($criteria['employeeCode_From'])) {
                    $searchCondValue = $criteria['employeeCode_From'];
                } else {
                    $searchCondValue = '指定無し';
                }
            } else {
                //範囲指定の場合
                if ($this->notEmpty($criteria['employeeCode_From'])) {
                    if ($this->notEmpty($criteria['employeeCode_To'])) {
                        $searchCondValue = $criteria['employeeCode_From'] . ' ～ ' . $criteria['employeeCode_To'];
                    } else {
                        $searchCondValue = $criteria['employeeCode_From'] . ' ～';
                    }
                } else {
                    if ($this->notEmpty($criteria['employeeCode_To'])) {
                        $searchCondValue = '～ ' . $criteria['employeeCode_To'];
                    } else {
                        $searchCondValue = '指定無し';
                    }
                }
            }
            $criteriaList[] = [
                'name'  => $searchCondName,
                'value' => $searchCondValue,
            ];
            //氏名
            $searchCondName = '氏名';
            if (!$this->notEmpty($criteria['employeeName'])) {
                $searchCondValue = '指定無し';
            } else {
                switch ($criteria['employeeName_Method']) {
                    case NameMethod::FUZZY_SEARCH:
                        $searchCondValue = $criteria['employeeName'] . '(部分一致)';
                        break;
                    case NameMethod::EXACT_MATCH:
                        $searchCondValue = $criteria['employeeName'] . '(完全一致)';
                        break;
                    case NameMethod::FORWARD_MATCH:
                        $searchCondValue = $criteria['employeeName'] . '(前方一致)';
                        break;
                    case NameMethod::BACKWARD_MATCH:
                        $searchCondValue = $criteria['employeeName'] . '(後方一致)';
                        break;
                }
            }
            $criteriaList[] = [
                'name'  => $searchCondName,
                'value' => $searchCondValue,
            ];
        } else {
            //従業員コード
            $searchCondName = '従業員コード';
            if ($this->notEmpty($criteria['employeeCode'])) {
                $searchCondValue = $criteria['employeeCode'];
            } else {
                $searchCondValue = '指定無し';
            }
            $criteriaList[] = [
                'name'  => $searchCondName,
                'value' => $searchCondValue,
            ];
        }
        //勤怠実績なし
        if ($dataKubun === Tbf200Controller::TARGET_DATA_KINTAI) {
            //対象データ：勤怠実績の場合
            switch ($kintaiPattern) {
                case Tbf200Controller::KINTAI_PTN_SUM:
                case Tbf200Controller::KINTAI_PTN_SUM_NENGETSU:
                case Tbf200Controller::KINTAI_PTN_SUM_SIX_APP:
                case Tbf200Controller::KINTAI_PTN_SUM_SIX_APP_M:
                case Tbf200Controller::KINTAI_PTN_SUM_SIX_APP_CONVERT_M:
                case Tbf200Controller::KINTAI_PTN_SUM_OVERTIME:
                    //勤怠集計 or 勤怠集計_年月 or 勤怠集計_六適用区分 or 勤怠集計_六適用区分まとめ or 勤怠集計_六適用区分変換まとめ or 勤怠集計_算出残業時間 の場合、対象外
                    break;
                default:
                    $searchCondName = '勤怠実績なし';
                    if ($criteria['outputNoWork']) {
                        //出力する
                        $searchCondValue = '出力する';
                    } else {
                        //出力しない
                        $searchCondValue = '出力しない';
                    }
                    $criteriaList[] = [
                        'name'  => $searchCondName,
                        'value' => $searchCondValue,
                    ];
                    break;
            }
        }
        //ダウンロード対象
        if ($criteria['hidDownloadTarget']) {
            $searchCondName = 'ダウンロード対象';
            if ($criteria['dlTarget'] === Tbf200Controller::DL_TARGET_ALL) {
                $searchCondValue = '全て';
            } else {
                $searchCondValue = '絞り込む(';
                if ($criteria['dlTarget_Error']) {
                    $searchCondValue .= 'エラー';
                    if ($criteria['dlTarget_Modify']) {
                        $searchCondValue .= '、 修正あり';
                        if ($criteria['dlTarget_NotExistDakoku']) {
                            $searchCondValue .= '、 打刻なし';
                        }
                    } else {
                        if ($criteria['dlTarget_NotExistDakoku']) {
                            $searchCondValue .= '、 打刻なし';
                        }
                    }
                } else {
                    if ($criteria['dlTarget_Modify']) {
                        $searchCondValue .= '修正あり';
                        if ($criteria['dlTarget_NotExistDakoku']) {
                            $searchCondValue .= '、 打刻なし';
                        }
                    } else {
                        if ($criteria['dlTarget_NotExistDakoku']) {
                            $searchCondValue .= '打刻なし';
                        }
                    }
                }
                $searchCondValue .= ')';
            }
            $criteriaList[] = [
                'name'  => $searchCondName,
                'value' => $searchCondValue,
            ];
        }
        //対象データ：有休管理表情報の場合、画面「有休取得状況」の値を追加
        if ($dataKubun === Tbf200Controller::TARGET_DATA_PAID_HOLIDAY_MNG) {
            $searchCondName = '有休取得状況';
            if ($criteria['filterUnused']) {
                $monthCount = mb_convert_kana($criteria['filterUnused'], 'N');
                $searchCondValue = "次回付与日まで残り{$monthCount}か月以内かつ有休取得日数が５日に満たない従業員を表示する";
            } else {
                $searchCondValue = '指定無し';
            }
            $criteriaList[] = [
                'name'  => $searchCondName,
                'value' => $searchCondValue,
            ];
        }
        //[L_ダウンロード検索条件F]登録
        $this->logger->debug('Tbf200Dao->insertDownloadCriteria：[L_ダウンロード検索条件F]登録');
        $dao->insertDownloadCriteria($shoriId, $criteria['createDateTime'], $criteriaList);

        return $shoriId;
    }

    /**
     * [W_抽出条件_選択店舗]レコード取得処理。
     *
     * @param string $createDateTime [W_抽出条件_選択店舗].[作成日時]
     * @return string
     * @throws AspitNoRecordException データ無し時は「全ての店舗」
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectTenpoInfoForDownloadSearchConditionF(string $createDateTime): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 WK_名称.名称 + CASE WHEN WK_件数.件数 = 0 THEN '' ELSE ' 他' + WK_件数.件数 + '店舗' END
FROM
(SELECT TOP 1 M_店舗.店舗名称 AS 名称
 FROM W_抽出条件_選択店舗 WITH(NOLOCK)
 LEFT JOIN M_店舗 WITH(NOLOCK)
 ON W_抽出条件_選択店舗.選択企業CD = M_店舗.企業CD
 AND W_抽出条件_選択店舗.選択店舗CD = M_店舗.店舗CD
 WHERE AspitID = :aspitId_1
 AND 作成日時 = :createDateTime_1) WK_名称,
(SELECT Convert(VARCHAR, COUNT(*) - 1) AS 件数
 FROM W_抽出条件_選択店舗 WITH(NOLOCK)
 WHERE AspitID = :aspitId_2
 AND 作成日時 = :createDateTime_2) WK_件数
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('aspitId_2', $this->getAspitID());
        $stmt->bindStrValue('createDateTime_1', $createDateTime);
        $stmt->bindStrValue('createDateTime_2', $createDateTime);
        return $stmt->selectFirstData();
    }

    /**
     * [W_抽出条件_選択部署]レコード取得処理。
     *
     * @param string $createDateTime [W_抽出条件_選択部署].[作成日時]
     * @return string
     * @throws AspitNoRecordException データ無し時は「全ての部署」
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectBushoInfoForDownloadSearchConditionF(string $createDateTime): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 WK_名称.名称 + CASE WHEN WK_件数.件数 = 0 THEN '' ELSE ' 他' + WK_件数.件数 + '部署' END
FROM
(SELECT TOP 1 M_部署.部署名称 AS 名称
 FROM W_抽出条件_選択部署 WITH(NOLOCK)
 LEFT JOIN M_部署 WITH(NOLOCK)
 ON W_抽出条件_選択部署.選択企業CD = M_部署.企業CD
 AND W_抽出条件_選択部署.選択部署CD = M_部署.部署CD
 WHERE AspitID = :aspitId_1
 AND 作成日時 = :createDateTime_1) WK_名称,
(SELECT Convert(VARCHAR, COUNT(*) - 1) AS 件数
 FROM W_抽出条件_選択部署 WITH(NOLOCK)
 WHERE AspitID = :aspitId_2
 AND 作成日時 = :createDateTime_2) WK_件数
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('aspitId_2', $this->getAspitID());
        $stmt->bindStrValue('createDateTime_1', $createDateTime);
        $stmt->bindStrValue('createDateTime_2', $createDateTime);
        return $stmt->selectFirstData();
    }

    /**
     * [M_管理区分]レコード取得処理。
     *
     * @param string $kanriKubun1 ※企業CD＋管理区分CD
     * @param string $kanriKubun2 ※企業CD＋管理区分CD
     * @param string $kanriKubun3 ※企業CD＋管理区分CD
     * @return string
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectKanriKubunInfoForDownloadSearchConditionF(string $kanriKubun1, string $kanriKubun2, string $kanriKubun3): string
    {
        if ($kanriKubun1 === '0' && $kanriKubun2 === '0' && $kanriKubun3 === '0') {
            return '全ての管理区分';
        }
        //SQL構築
        $sql = <<<SQL
SELECT
 管理区分名称
FROM M_管理区分 WITH(NOLOCK)
WHERE
  Right('00000000' + Convert(VARCHAR, 企業CD), 8) + Right('00' + Convert(VARCHAR, 管理区分CD), 2) IN (:kanriKubun1, :kanriKubun2, :kanriKubun3)
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kanriKubun1', $kanriKubun1);
        $stmt->bindStrValue('kanriKubun2', $kanriKubun2);
        $stmt->bindStrValue('kanriKubun3', $kanriKubun3);
        $array = $stmt->selectArrayData();
        if (count($array) > 1) {
            return $array[0]['管理区分名称'] . '　他' . (count($array) - 1) . '管理区分';
        } else {
            return $array[0]['管理区分名称'];
        }
    }

    /**
     * [L_ダウンロードログF]レコード取得処理。
     *
     * @param string $shoriId [L_ダウンロードログF].[処理ID]
     * @return string
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectShoriStatus(string $shoriId): string
    {
        try {
            //SQL構築
            $sql = <<<SQL
SELECT
 処理ｽﾃｰﾀｽ
FROM L_ダウンロードログF WITH(NOLOCK)
WHERE 処理ID = :shoriId_1
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('shoriId_1', $shoriId);
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }

    /**
     * [L_ダウンロードログF]レコード取得処理。
     * ダウンロードファイルに関する情報を取得する。
     *
     * @param string $shoriId [L_ダウンロードログF].[処理ID]
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDownloadFileInfo(string $shoriId): array
    {
        try {
            //SQL構築
            $sql = <<<SQL
SELECT
 L_ダウンロードログF.ﾌｧｲﾙ名
,L_ダウンロードログF.保存先ファイルパス
,L_ダウンロードログF.件数
,検索条件名テーブル.対象ﾃﾞｰﾀ名
,検索条件名テーブル.ﾀﾞｳﾝﾛｰﾄﾞﾊﾟﾀｰﾝ名
FROM L_ダウンロードログF WITH(NOLOCK)
LEFT JOIN
(SELECT
  処理ID
 ,MAX(CASE WHEN 検索条件名 = '対象データ' THEN 検索条件値 ELSE '' END) AS 対象ﾃﾞｰﾀ名
 ,MAX(CASE WHEN 検索条件名 = 'ダウンロードパターン' THEN 検索条件値 ELSE '' END) AS ﾀﾞｳﾝﾛｰﾄﾞﾊﾟﾀｰﾝ名
 FROM L_ダウンロード検索条件F WITH(NOLOCK)
 GROUP BY 処理ID) 検索条件名テーブル
ON 検索条件名テーブル.処理ID = L_ダウンロードログF.処理ID
WHERE L_ダウンロードログF.処理ID = :shoriId_1
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('shoriId_1', $shoriId);
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }

    /**
     * [M_勤怠データ_DLパターン]レコード取得処理。
     * データ有無を判定する。
     *
     * @return bool
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistDownloadPattern(): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
FROM M_勤怠データ_DLパターン WITH(NOLOCK)
WHERE 企業CD = 0
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        return $stmt->selectExistData();
    }

    /**
     * DLパターン情報リストの取得処理。
     *
     * @param string $kubun [M_勤怠データ_DLパターン].[区分]
     * @return array [項目名 => 値]形式の２次元配列。
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectTargetDataInfo(string $kubun): array
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT
 [M_勤怠データ_DLパターン].[パターンCD] AS patternCode
,[M_勤怠データ_DLパターン].[パターン名称] AS patternName
,[M_勤怠データ_DLパターン].[DLファイル名] AS downloadFileName
,[M_勤怠データ_DLパターン].[圧縮形式] AS archiveType
,'2' AS targetRangeKubun
,'2' AS targetDateRange
,:now_1 AS targetDate_From
,:now_2 AS targetDate_To
,'0' AS tenpo
,'0' AS busho
,'0' AS kanriKubun1
,'0' AS kanriKubun2
,'0' AS kanriKubun3
,ISNULL(JSON_VALUE([M_抽出条件].[オプション条件],'$.kigyo'), '0') AS kigyo
,ISNULL(JSON_VALUE([M_抽出条件].[オプション条件],'$.displayTenpoKubun'), '2') AS displayTenpoKubun
,ISNULL(JSON_VALUE([M_抽出条件].[オプション条件],'$.employeeKubun_Shain'), '1') AS employeeKubun_Shain
,ISNULL(JSON_VALUE([M_抽出条件].[オプション条件],'$.employeeKubun_Part'), '1') AS employeeKubun_Part
,ISNULL(JSON_VALUE([M_抽出条件].[オプション条件],'$.employeeKubun_Arbeit'), '1') AS employeeKubun_Arbeit
,ISNULL(JSON_VALUE([M_抽出条件].[オプション条件],'$.retireeDisplay'), '1') AS retireeDisplay
,ISNULL(JSON_VALUE([M_抽出条件].[オプション条件],'$.employeeCode_From'), '') AS employeeCode_From
,ISNULL(JSON_VALUE([M_抽出条件].[オプション条件],'$.employeeCode_To'), '') AS employeeCode_To
,ISNULL(JSON_VALUE([M_抽出条件].[オプション条件],'$.employeeCode_Method'), '1') AS employeeCode_Method
,ISNULL(JSON_VALUE([M_抽出条件].[オプション条件],'$.employeeName'), '') AS employeeName
,ISNULL(JSON_VALUE([M_抽出条件].[オプション条件],'$.employeeName_Method'), '1') AS employeeName_Method
,ISNULL(JSON_VALUE([M_抽出条件].[オプション条件],'$.outputNoWork'), '0') AS outputNoWork
,ISNULL(JSON_VALUE([M_抽出条件].[オプション条件],'$.dlTarget'), '0') AS dlTarget
,ISNULL(JSON_VALUE([M_抽出条件].[オプション条件],'$.dlTarget_Error'), '0') AS dlTarget_Error
,ISNULL(JSON_VALUE([M_抽出条件].[オプション条件],'$.dlTarget_Modify'), '0') AS dlTarget_Modify
,ISNULL(JSON_VALUE([M_抽出条件].[オプション条件],'$.dlTarget_NotExistDakoku'), '0') AS dlTarget_NotExistDakoku
FROM [M_勤怠データ_DLパターン] WITH(NOLOCK)
LEFT JOIN [M_抽出条件] WITH(NOLOCK)
ON [M_抽出条件].[パターンCD] = [M_勤怠データ_DLパターン].[パターンCD]
AND [M_抽出条件].[ProgramId] = :programId
 WHERE EXISTS
(SELECT * FROM [M_勤怠データ_DLパターン詳細] WITH(NOLOCK)
 WHERE [M_勤怠データ_DLパターン詳細].[パターンCD] = [M_勤怠データ_DLパターン].[パターンCD]
)
 AND NOT EXISTS
(SELECT * FROM [M_勤怠データ_DL未使用パターン] WITH(NOLOCK)
 WHERE [M_勤怠データ_DL未使用パターン].[パターンCD] = [M_勤怠データ_DLパターン].[パターンCD]
 AND [M_勤怠データ_DL未使用パターン].[企業CD] = :kigyoCode_1
 AND [M_勤怠データ_DL未使用パターン].[ﾕｰｻﾞID] = :userId_1
)
 AND [画面表示フラグ] = 1
 AND [区分] = :kubun
SQL;
        $sql .= ' AND (M_勤怠データ_DLパターン.[企業CD] = 0';
        $sql .= '  OR (M_勤怠データ_DLパターン.[企業CD] = :kigyoCode_2';
        if ($aspitSession->logonUserType() !== UserType::ASPIT) {
            $sql .= '  AND ([DL対象] = 0 OR ([DL対象] = 1 AND [店舗CD] = :tenpoCode) OR ([DL対象] = 2 AND [特定ユーザID] = :userId_2))';
        }
        $sql .= '  )';
        $sql .= ' )';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $now = date_create_immutable('today')->format(DateTimeUtility::DATE);
        $stmt->bindStrValue('now_1', $now);
        $stmt->bindStrValue('now_2', $now);
        $stmt->bindStrValue('programId', $this->programId);
        $stmt->bindIntValue('kubun', $kubun);
        $stmt->bindIntValue('kigyoCode_1', $aspitSession->workComCode());
        $stmt->bindIntValue('kigyoCode_2', $aspitSession->workComCode());
        $stmt->bindStrValue('userId_1', $aspitSession->logonUserId());
        if ($aspitSession->logonUserType() !== UserType::ASPIT) {
            $stmt->bindIntValue('tenpoCode', $aspitSession->workBrcCode());
            $stmt->bindStrValue('userId_2', $aspitSession->logonUserId());
        }
        //複数項目取得
        $list = $stmt->selectArrayData();
        if ($list) {
            return $list;
        } else {
            //全てのパターンが表示不可能な場合
            return [
                [
                    'patternCode'             => '0',
                    'patternName'             => '',
                    'downloadFileName'        => '',
                    'archiveType'             => '1',
                    'targetRangeKubun'        => '2',
                    'targetDateRange'         => '2',
                    'targetDate_From'         => $now,
                    'targetDate_To'           => $now,
                    'tenpo'                   => '0',
                    'busho'                   => '0',
                    'kanriKubun1'             => '0',
                    'kanriKubun2'             => '0',
                    'kanriKubun3'             => '0',
                    'kigyo'                   => '0',
                    'displayTenpoKubun'       => '2',
                    'employeeKubun_Shain'     => '1',
                    'employeeKubun_Part'      => '1',
                    'employeeKubun_Arbeit'    => '1',
                    'retireeDisplay'          => '1',
                    'employeeCode_From'       => '',
                    'employeeCode_To'         => '',
                    'employeeCode_Method'     => '1',
                    'employeeName'            => '',
                    'employeeName_Method'     => '1',
                    'outputNoWork'            => '0',
                    'dlTarget'                => '0',
                    'dlTarget_Error'          => '0',
                    'dlTarget_Modify'         => '0',
                    'dlTarget_NotExistDakoku' => '0',
                ]
            ];
        }
    }

    /**
     * DLパターン情報の選択店舗の取得処理。
     *
     * @param string $kubun [M_勤怠データ_DLパターン].[区分]
     * @return array [項目名 => 値]形式の２次元配列。
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectTargetTenpo(string $kubun): array
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT
  M_勤怠データ_DLパターン.パターンCD
  , RIGHT('00000000' + CONVERT(VARCHAR,M_抽出条件_選択店舗.選択企業CD),8) + RIGHT('0000' + CONVERT(VARCHAR,M_抽出条件_選択店舗.選択店舗CD),4) 店舗CD
FROM M_勤怠データ_DLパターン WITH(NOLOCK)
  INNER JOIN M_抽出条件_選択店舗 WITH(NOLOCK)
    ON M_抽出条件_選択店舗.パターンCD = M_勤怠データ_DLパターン.パターンCD
    AND M_抽出条件_選択店舗.ProgramId = :programId
SQL;

        $sql .= ' WHERE M_勤怠データ_DLパターン.区分 = :kubun_1';
        $sql .= ' AND EXISTS (';
        $sql .= '   SELECT *';
        $sql .= '   FROM M_勤怠データ_DLパターン詳細 WITH(NOLOCK)';
        $sql .= '   WHERE M_勤怠データ_DLパターン詳細.パターンCD = M_勤怠データ_DLパターン.パターンCD';
        $sql .= ' )';
        $sql .= ' AND (M_勤怠データ_DLパターン.企業CD = 0';
        $sql .= ' OR (M_勤怠データ_DLパターン.企業CD = :kigyoCode_1';
        if ($aspitSession->logonUserType() !== UserType::ASPIT) {
            $sql .= ' AND (M_勤怠データ_DLパターン.DL対象 = 0';
            $sql .= ' OR (M_勤怠データ_DLパターン.DL対象 = 1 AND M_勤怠データ_DLパターン.店舗CD = :tenpoCode_1)';
            $sql .= ' OR (M_勤怠データ_DLパターン.DL対象 = 2 AND M_勤怠データ_DLパターン.ﾕｰｻﾞID = :userId_1))';
        }
        $sql .= ' ))';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('programId', $this->programId);
        $stmt->bindIntValue('kubun_1', $kubun);
        $stmt->bindIntValue('kigyoCode_1', $aspitSession->workComCode());
        if ($aspitSession->logonUserType() !== UserType::ASPIT) {
            $stmt->bindIntValue('tenpoCode_1', $aspitSession->workBrcCode());
            $stmt->bindStrValue('userId_1', $aspitSession->logonUserId());
        }
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * DLパターン情報の選択部署の取得処理。
     *
     * @param string $kubun [M_勤怠データ_DLパターン].[区分]
     * @return array [項目名 => 値]形式の２次元配列。
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectTargetBusho(string $kubun): array
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT
  M_勤怠データ_DLパターン.パターンCD
  , RIGHT('00000000' + CONVERT(VARCHAR,M_抽出条件_選択部署.選択企業CD),8) + RIGHT('0000' + CONVERT(VARCHAR,M_抽出条件_選択部署.選択部署CD),4) 部署CD
FROM M_勤怠データ_DLパターン WITH(NOLOCK)
  INNER JOIN M_抽出条件_選択部署 WITH(NOLOCK)
    ON M_抽出条件_選択部署.パターンCD = M_勤怠データ_DLパターン.パターンCD
    AND M_抽出条件_選択部署.ProgramId = :programId
SQL;

        $sql .= ' WHERE M_勤怠データ_DLパターン.区分 = :kubun_1';
        $sql .= ' AND EXISTS (';
        $sql .= '   SELECT *';
        $sql .= '   FROM M_勤怠データ_DLパターン詳細 WITH(NOLOCK)';
        $sql .= '   WHERE M_勤怠データ_DLパターン詳細.パターンCD = M_勤怠データ_DLパターン.パターンCD';
        $sql .= ' )';
        $sql .= ' AND (M_勤怠データ_DLパターン.企業CD = 0';
        $sql .= ' OR (M_勤怠データ_DLパターン.企業CD = :kigyoCode_1';
        if ($aspitSession->logonUserType() !== UserType::ASPIT) {
            $sql .= ' AND (M_勤怠データ_DLパターン.DL対象 = 0';
            $sql .= ' OR (M_勤怠データ_DLパターン.DL対象 = 1 AND M_勤怠データ_DLパターン.店舗CD = :tenpoCode_1)';
            $sql .= ' OR (M_勤怠データ_DLパターン.DL対象 = 2 AND M_勤怠データ_DLパターン.ﾕｰｻﾞID = :userId_1))';
        }
        $sql .= ' ))';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('programId', $this->programId);
        $stmt->bindIntValue('kubun_1', $kubun);
        $stmt->bindIntValue('kigyoCode_1', $aspitSession->workComCode());
        if ($aspitSession->logonUserType() !== UserType::ASPIT) {
            $stmt->bindIntValue('tenpoCode_1', $aspitSession->workBrcCode());
            $stmt->bindStrValue('userId_1', $aspitSession->logonUserId());
        }
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * DLパターン情報の選択管理区分の取得処理。
     *
     * @param string $kubun [M_勤怠データ_DLパターン].[区分]
     * @return array [項目名 => 値]形式の２次元配列。
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectTargetKanriKubun(string $kubun): array
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT
  M_勤怠データ_DLパターン.パターンCD
  , RIGHT('00000000' + CONVERT(VARCHAR,M_抽出条件_選択管理区分.選択企業CD),8) + RIGHT('00' + CONVERT(VARCHAR,M_抽出条件_選択管理区分.選択管理区分),2) 管理区分CD
FROM M_勤怠データ_DLパターン WITH(NOLOCK)
  INNER JOIN M_抽出条件_選択管理区分 WITH(NOLOCK)
    ON M_抽出条件_選択管理区分.パターンCD = M_勤怠データ_DLパターン.パターンCD
    AND M_抽出条件_選択管理区分.ProgramId = :programId
SQL;

        $sql .= ' WHERE M_勤怠データ_DLパターン.区分 = :kubun_1';
        $sql .= ' AND EXISTS (';
        $sql .= '   SELECT *';
        $sql .= '   FROM M_勤怠データ_DLパターン詳細 WITH(NOLOCK)';
        $sql .= '   WHERE M_勤怠データ_DLパターン詳細.パターンCD = M_勤怠データ_DLパターン.パターンCD';
        $sql .= ' )';
        $sql .= ' AND (M_勤怠データ_DLパターン.企業CD = 0';
        $sql .= ' OR (M_勤怠データ_DLパターン.企業CD = :kigyoCode_1';
        if ($aspitSession->logonUserType() !== UserType::ASPIT) {
            $sql .= ' AND (M_勤怠データ_DLパターン.DL対象 = 0';
            $sql .= ' OR (M_勤怠データ_DLパターン.DL対象 = 1 AND M_勤怠データ_DLパターン.店舗CD = :tenpoCode_1)';
            $sql .= ' OR (M_勤怠データ_DLパターン.DL対象 = 2 AND M_勤怠データ_DLパターン.ﾕｰｻﾞID = :userId_1))';
        }
        $sql .= ' ))';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('programId', $this->programId);
        $stmt->bindIntValue('kubun_1', $kubun);
        $stmt->bindIntValue('kigyoCode_1', $aspitSession->workComCode());
        if ($aspitSession->logonUserType() !== UserType::ASPIT) {
            $stmt->bindIntValue('tenpoCode_1', $aspitSession->workBrcCode());
            $stmt->bindStrValue('userId_1', $aspitSession->logonUserId());
        }
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * [L_勤怠データ_定期出力結果]レコード取得処理。
     *
     * 抽出可能なパターンの定期出力結果だけ抽出する。
     *
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectFixedTermOutputLog(): array
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT
 TMP.処理ID
,TMP.パターンCD
,TMP.パターン名称
,TMP.処理開始日時
,TMP.処理終了日時
,TMP.店舗名
,TMP.処理結果区分
,CASE TMP.処理結果区分
 WHEN 0 THEN '処理中'
 WHEN 8 THEN 'データ無し'
 WHEN 9 THEN '成功'
 ELSE '失敗'
 END AS 処理結果区分名
,TMP.保存先ファイルパス
 FROM
(SELECT
 処理ID
,パターンCD
,パターン名称
,処理開始日時
,処理終了日時
,保存先ファイルパス
,ISNULL(M_店舗.店舗名称, '全店') AS 店舗名
,処理結果区分
,DENSE_RANK() OVER (PARTITION BY パターンCD ORDER BY 処理開始日時 DESC) AS ランク
 FROM L_勤怠データ_定期出力結果 WITH(NOLOCK)
 LEFT JOIN M_店舗 WITH(NOLOCK)
   ON M_店舗.企業CD = L_勤怠データ_定期出力結果.企業CD
  AND M_店舗.店舗CD = L_勤怠データ_定期出力結果.店舗CD
 WHERE EXISTS
 (SELECT * FROM M_勤怠データ_DLパターン WITH(NOLOCK)
  WHERE M_勤怠データ_DLパターン.パターンCD = L_勤怠データ_定期出力結果.パターンCD
  AND
  (
   (M_勤怠データ_DLパターン.企業CD = :kigyoCode
    AND
    (
     (M_勤怠データ_DLパターン.DL対象 = 0)
     OR
     (M_勤怠データ_DLパターン.DL対象 = 1 AND M_勤怠データ_DLパターン.店舗CD = :tenpoCode)
     OR
     (M_勤怠データ_DLパターン.DL対象 = 2 AND M_勤怠データ_DLパターン.特定ユーザID = :userId)
    )
   )
  )
 )
) AS TMP
 WHERE TMP.ランク <= 10
 ORDER BY
 TMP.パターンCD
,TMP.処理開始日時 DESC
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        $stmt->bindIntValue('tenpoCode', $aspitSession->workBrcCode());
        $stmt->bindStrValue('userId', $aspitSession->logonUserId());
        return $stmt->selectArrayData();
    }

    /**
     * [L_勤怠データ_定期出力結果]レコード取得処理。
     *
     * @param string $shoriId [L_勤怠データ_定期出力結果].[処理ID]
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectFixedTermLog(string $shoriId): array
    {
        try {
            //SQL構築
            $sql = <<<SQL
SELECT
  L_勤怠データ_定期出力結果.ファイル名
  , L_勤怠データ_定期出力結果.保存先ファイルパス
  , L_勤怠データ_定期出力結果.パターンCD
  , L_勤怠データ_定期出力結果.パターン名称
  , L_勤怠データ_定期出力結果.対象データ区分
  , L_勤怠データ_定期出力結果.件数
FROM L_勤怠データ_定期出力結果 WITH(NOLOCK)
WHERE
  L_勤怠データ_定期出力結果.処理ID = :shoriId
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('shoriId', $shoriId);
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }

    /**
     * [L_ダウンロードログF] の取得処理
     *
     * @param array $requestData
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDownloadLog(array $requestData): array
    {
        $lDownloadLogDao = new LDownloadLogDao($this->info);
        return $lDownloadLogDao->selectListOfDownloadLog($requestData['fcmode'], $this->programId, 3);
    }

    /**
     * [L_ダウンロード検索条件F] の取得処理（ダウンロード実行履歴の検索条件の取得）
     *
     * @param array $requestData
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDownloadCriteria(array $requestData): array
    {
        $lDownloadLogDao = new LDownloadLogDao($this->info);
        return $lDownloadLogDao->selectListOfDownloadCriteria($requestData['fcmode'], $this->programId, 3);
    }

    /**
     * [M_企業修正].[ＦＣ店舗設定]を取得する
     *
     * @return string ＦＣ店舗設定
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException データ無し時
     */
    public function selectFcTenpoSetting(): string
    {
        $sql = <<<SQL
SELECT
  ＦＣ店舗設定
FROM M_企業修正 WITH(NOLOCK)
WHERE
  企業CD = :kigyoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        return $stmt->selectFirstData();
    }
}
