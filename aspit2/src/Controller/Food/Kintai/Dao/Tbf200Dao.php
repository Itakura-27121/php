<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Kintai\Dao;

//インポート
use App\Common\Dao\Food\Kintai\BaseKintaiDao;
use App\Common\Dao\Food\LDownloadLogDao;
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
            'retireeDisplay'          => $criteria['retireeDisplay'],
            'employeeCode_From'       => $criteria['employeeCode_From'],
            'employeeCode_To'         => $criteria['employeeCode_To'],
            'employeeCode_Method'     => $criteria['employeeCode_Method'],
            'employeeName'            => $criteria['employeeName'],
            'employeeName_Method'     => $criteria['employeeName_Method'],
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
        ];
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
        switch ($criteria['dataKubun']) {
            case Tbf200Controller::TARGET_DATA_KINTAI:
                $searchCondValue = '勤怠実績';
                break;
            case Tbf200Controller::TARGET_DATA_EMPLOYEE_INFO:
                $searchCondValue = '従業員情報';
                break;
            case Tbf200Controller::TARGET_DATA_EMPLOYEE_HISTORY:
                $searchCondValue = '従業員履歴';
                break;
        }
        $criteriaList[] = [
            'name'  => $searchCondName,
            'value' => $searchCondValue,
        ];
        //ダウンロードパターン
        $searchCondName = 'ダウンロードパターン';
        if ($criteria['dataKubun'] === Tbf200Controller::TARGET_DATA_KINTAI) {
            $searchCondValue = '(' . ltrim(substr($criteria['downloadPatternKin'], 0, 4), '0') . ')' . $criteria['downloadPatternName'];
        } else {
            $searchCondValue = '(' . ltrim(substr($criteria['downloadPatternEmp'], 0, 4), '0') . ')' . $criteria['downloadPatternName'];
        }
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
        if ($criteria['dataKubun'] === Tbf200Controller::TARGET_DATA_EMPLOYEE_INFO) {
            //対象データが「従業員情報」の場合
            $searchCondValue = '指定無し';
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
        if ($criteria['dataKubun'] === Tbf200Controller::TARGET_DATA_KINTAI) {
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
        //勤怠実績なし
        if ($criteria['dataKubun'] === Tbf200Controller::TARGET_DATA_KINTAI) {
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
            return $array[0]['管理区分名称'] . '　他' . strval(count($array) - 1) . '管理区分';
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
