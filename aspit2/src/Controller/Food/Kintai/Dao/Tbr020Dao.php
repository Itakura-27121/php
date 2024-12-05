<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Kintai\Dao;

//インポート
use App\Common\Dao\Food\Kintai\BaseKintaiDao;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;

/**
 * 「勤怠一覧表」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 18.5.9   No.17_001 勤怠大改修PJ（s-682） 新規作成 by 岩武
 * @version  Rev 19.1.8   No.17_089 勤怠大改修PJ_3次 打刻差異(抽出条件)追加 by 岩武
 * @version  Rev 20.5.12  No.112 テストデータ作成自動化 by 松尾
 * @version  Rev 20.6.22  No.162 勤怠一覧表の出力履歴の表示件数制御(help-5655)  by 吉村み
 * @version  Rev 22.6.3  V2A9-383 勤怠一覧表の従業員CDの表示順修正対応  by 川上
 * @version  Rev 22.8.1  V2A9-412 勤怠一覧表の帳票設定・勤怠集計表検索画面での表示設定修正 by大隈
 * @version  Rev 24.11.22 V2A9-454 勤怠申請時の通知・表示機能追加（s-1205） by 堺
 */
class Tbr020Dao extends BaseKintaiDao
{
    /** 検索条件 */
    /** 日付指定 */
    const SEARCH_DATE = '0';
    /** 従業員別(月度) */
    const SEARCH_EMPLOYEE_GETSUDO = '1';
    /** 従業員別(範囲指定) */
    const SEARCH_EMPLOYEE_RANGE = '2';
    /** 警告者 */
    const SEARCH_WARNING = '3';

    /** 処理ステータス */
    /** 処理開始 */
    const SHORI_START = '0';
    /** 正常終了 */
    const SHORI_SUCCESS = '100';
    /** 抽出データなし */
    const SHORI_NO_RECORD = '998';
    /** 異常終了 */
    const SHORI_ERROR = '999';

    /** 実行区分 */
    /** 検索 */
    const EXEC_SEARCH = '1';
    /** プレビュー */
    const EXEC_PREVIEW = '2';
    /** 勤怠入力からの出力 */
    const EXEC_OUTPUT_TBF050 = '3';
    /** 全データ出力、選択データ出力 */
    const EXEC_OUTPUT = '4';

    /** 出力対象 */
    /** 全データ出力 */
    const OUTPUT_ALL = '1';
    /** 選択データ出力 */
    const OUTPUT_SELECTED = '2';
    /** データ出力 */
    const OUTPUT_CURRENT = '3';

    /** 時間表示方法 */
    /** 10進法 */
    const TIME_DISPLAY_10 = '1';
    /** 60進法 */
    const TIME_DISPLAY_60 = '2';

    /** フラグ */
    /** False(しない) */
    const FLG_OFF = '0';
    /** True(する) */
    const FLG_ON = '1';

    /** 各種セレクトのデフォルト(全て) */
    const DEFAULT_ALL = '0';

    /** プログラムID */
    const PROGRAM_ID = 'tbr020';

    /**
     * コンストラクタ。
     *
     * @param AspitItem $info Aspit基盤情報。
     */
    public function __construct(AspitItem $info)
    {
        parent::__construct($info);
    }

    /**
     * [L_勤怠実績一覧表_履歴ログ]レコード取得処理。
     *
     * @param string $fcMode [L_勤怠実績一覧表_履歴ログ][起動元]
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectKintaiResultListLog(string $fcMode): array
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        //出力履歴の件数が大量にある場合、メモリ不足でエラーが発生するため最大50件とする
        $sql = <<<SQL
SELECT TOP 50
 処理ID
,作成日時
,実行ﾕｰｻﾞID
,処理ｽﾃｰﾀｽ
,処理ｽﾃｰﾀｽ名称
,ﾌｧｲﾙ名称
FROM L_勤怠実績一覧表_履歴ログ WITH(NOLOCK)
WHERE 作成日時 >= Replace(CONVERT(NVARCHAR, DATEADD(DAY, -3, GETDATE()), 120), '-', '/')
AND 起動元 = :fcMode_1
AND WkComCD = :wkComCD_1
AND WkBrcCD = :wkBrcCD_1
AND 実行区分 <> 1
SQL;
        if ($aspitSession->logonUserType() !== UserType::ASPIT) {
            $sql .= ' AND ComType = :comType_1';
        }
        $sql .= ' ORDER BY 作成日時 DESC';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('fcMode_1', $fcMode);
        $stmt->bindIntValue('wkComCD_1', $aspitSession->workComCode());
        $stmt->bindIntValue('wkBrcCD_1', $aspitSession->workBrcCode());
        if ($aspitSession->logonUserType() !== UserType::ASPIT) {
            $stmt->bindIntValue('comType_1', $aspitSession->logonUserType());
        }
        return $stmt->selectArrayData();
    }

    /**
     * [L_出力履歴ログ_検索条件F]レコード取得処理。
     *
     * @param string $fcMode [L_勤怠実績一覧表_履歴ログ][起動元]
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectKintaiResultListCondition(string $fcMode): array
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT
 処理ID
,検索条件名
,検索条件値
FROM L_出力履歴ログ_検索条件F WITH(NOLOCK)
SQL;
        $sql .= ' WHERE EXISTS';
        $sql .= ' (SELECT * FROM  L_勤怠実績一覧表_履歴ログ  AS ログ WITH(NOLOCK)';
        $sql .= '  WHERE ログ.処理ID = L_出力履歴ログ_検索条件F.処理ID';
        $sql .= '  AND ログ.作成日時 >= Replace(CONVERT(NVARCHAR, DATEADD(DAY, -3, GETDATE()), 120), \'-\', \'/\')';
        $sql .= '  AND ログ.起動元 = :fcMode_1';
        $sql .= '  AND ログ.WkComCD = :wkComCD_1';
        $sql .= '  AND ログ.WkBrcCD = :wkBrcCD_1';
        $sql .= '  AND ログ.実行区分 <> 1';
        if ($aspitSession->logonUserType() !== UserType::ASPIT) {
            $sql .= ' AND ログ.ComType = :comType_1';
        }
        $sql .= ' )';
        $sql .= '  AND ProgramId = :programID_1';
        $sql .= ' ORDER BY 作成日時 DESC, 表示順';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('fcMode_1', $fcMode);
        $stmt->bindIntValue('wkComCD_1', $aspitSession->workComCode());
        $stmt->bindIntValue('wkBrcCD_1', $aspitSession->workBrcCode());
        if ($aspitSession->logonUserType() !== UserType::ASPIT) {
            $stmt->bindIntValue('comType_1', $aspitSession->logonUserType());
        }
        $stmt->bindStrValue('programID_1', self::PROGRAM_ID);
        return $stmt->selectArrayData();
    }

    /**
     * [SVB_勤怠実績一覧表_検索条件]登録処理。
     * 検索条件をワークテーブルに登録する。
     *
     * @param array $criteria     検索条件
     * @param array $tenpoPkeyAll 全店舗のPKEY
     * @return void
     * @throws AspitException DBエラー発生時
     */
    public function registerKintaiResultListSearchCondition(array $criteria, array $tenpoPkeyAll)
    {
        $aspitSession = $this->getAspitSession();

        //[SVB_勤怠実績一覧表_検索条件]事前削除
        $this->logger->debug('Tbr020Dao->deleteKintaiResultListSearchCondition：[SVB_勤怠実績一覧表_検索条件]事前削除');
        $this->deleteKintaiResultListSearchCondition($criteria['createDateTime']);

        //[SVB_勤怠実績一覧表_検索条件]登録
        $this->logger->debug('Tbr020Dao->insertKintaiResultListSearchCondition：[SVB_勤怠実績一覧表_検索条件]登録');
        $this->insertKintaiResultListSearchCondition($criteria);

        //[W_抽出条件_選択店舗]事前削除
        $this->logger->debug('Tbr020Dao->deleteKintaiResultListSearchTenpo：[W_抽出条件_選択店舗]事前削除');
        $this->deleteKintaiResultListSearchTenpo($criteria['createDateTime']);

        //[W_抽出条件_選択店舗]登録
        $this->logger->debug('Tbr020Dao->insertKintaiResultListSearchTenpo：[W_抽出条件_選択店舗]登録');
        if ($criteria['isTenpo'] !== '1') {
            if ($criteria['tenpoPkey'][0] === self::DEFAULT_ALL) {
                //選択店舗の1件目が「全ての店舗」の場合は、全店舗を登録する。
                foreach ($tenpoPkeyAll as $row) {
                    $this->insertKintaiResultListSearchTenpo($criteria['createDateTime'], substr($row, 0, 8), substr($row, 8, 4));
                }
            } else {
                foreach ($criteria['tenpoPkey'] as $key => $row) {
                    $this->insertKintaiResultListSearchTenpo($criteria['createDateTime'], substr($row, 0, 8), substr($row, 8, 4));
                }
            }
        } else {
            $this->insertKintaiResultListSearchTenpo($criteria['createDateTime'], $aspitSession->workComCode(), $aspitSession->workBrcCode());
        }

        if ($criteria['bushoPkey'][0] !== self::DEFAULT_ALL) {
            //[W_抽出条件_選択部署]事前削除
            $this->logger->debug('Tbr020Dao->deleteKintaiResultListSearchBusho：[W_抽出条件_選択部署]事前削除');
            $this->deleteKintaiResultListSearchBusho($criteria['createDateTime']);

            //[W_抽出条件_選択部署]登録
            $this->logger->debug('Tbr020Dao->insertKintaiResultListSearchBusho：[W_抽出条件_選択部署]登録');
            foreach ($criteria['bushoPkey'] as $key => $row) {
                $this->insertKintaiResultListSearchBusho($criteria['createDateTime'], substr($row, 0, 8), substr($row, 8, 4));
            }
        }

        if ($criteria['kanriKubunCondition'] === '0' && $criteria['kanriKubun'][0] !== self::DEFAULT_ALL) {
            //[W_抽出条件_選択管理区分]事前削除
            $this->logger->debug('Tbr020Dao->deleteKintaiResultListSearchKanriKubun：[W_抽出条件_選択管理区分]事前削除');
            $this->deleteKintaiResultListSearchKanriKubun($criteria['createDateTime']);

            //[W_抽出条件_選択管理区分]登録
            $this->logger->debug('Tbr020Dao->insertKintaiResultListSearchKanriKubun：[W_抽出条件_選択管理区分]登録');
            foreach ($criteria['kanriKubun'] as $key => $row) {
                $this->insertKintaiResultListSearchKanriKubun($criteria['createDateTime'], substr($row, 0, 8), substr($row, 8, 2));
            }
        }
    }

    /**
     * [SVB_勤怠実績一覧表_検索条件]登録処理。(帳票出力)
     * 検索条件をワークテーブルに登録する。
     *
     * @param array $criteria 検索条件
     * @return void
     * @throws AspitException DBエラー発生時
     */
    public function registerKintaiResultListSearchConditionForReport(array $criteria)
    {
        //[SVB_勤怠実績一覧表_検索条件]事前削除
        $this->logger->debug('Tbr020Dao->registerKintaiResultListSearchConditionForReport：[SVB_勤怠実績一覧表_検索条件]事前削除');
        $this->deleteKintaiResultListSearchCondition($criteria['createDateTime']);

        //[SVB_勤怠実績一覧表_検索条件]登録
        $this->logger->debug('Tbr020Dao->registerKintaiResultListSearchConditionForReport：[SVB_勤怠実績一覧表_検索条件]登録');
        $this->insertKintaiResultListSearchConditionForTbf050($criteria);

        //[W_抽出条件_選択店舗]事前削除
        $this->logger->debug('Tbr020Dao->registerKintaiResultListSearchConditionForReport：[W_抽出条件_選択店舗]事前削除');
        $this->deleteKintaiResultListSearchTenpo($criteria['createDateTime']);

        //[W_抽出条件_選択店舗]登録
        $this->logger->debug('Tbr020Dao->registerKintaiResultListSearchConditionForReport：[W_抽出条件_選択店舗]登録');
        $this->insertKintaiResultListSearchTenpo($criteria['createDateTime'], $criteria['searchKigyoCode'], $criteria['searchTenpoCode']);
    }

    /**
     * [SVB_勤怠実績一覧表_検索条件]レコード削除処理。
     *
     * @param string $createDateTime [SVB_勤怠実績一覧表_検索条件].[作成日時]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function deleteKintaiResultListSearchCondition(string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[SVB_勤怠実績一覧表_検索条件]
WHERE [dbo].[SVB_勤怠実績一覧表_検索条件].[作成日時] = :createDateTime_1
AND [dbo].[SVB_勤怠実績一覧表_検索条件].[AspitID] = :aspitId_1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime_1', $createDateTime);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        //DELETE実行
        return $stmt->executeSql();
    }

    /**
     * [SVB_勤怠実績一覧表_検索条件]レコード登録処理。
     *
     * @param array $criteria   検索条件
     *                          [
     *                          'createDateTime'          =>'作成日時',
     *                          'fcmode'                  =>'起動元',
     *                          'searchCondition'         =>'検索条件',
     *                          'targetYm'                =>'月度',
     *                          'targetDateFrom'          =>'日付From',
     *                          'targetDateTo'            =>'日付To',
     *                          'kigyoCode'               =>'企業CD',
     *                          'kanriKubunCondition'     =>'管理区分条件',
     *                          'kanriKubun1'             =>'管理区分1',
     *                          'kanriKubun2'             =>'管理区分2',
     *                          'kanriKubun3'             =>'管理区分3',
     *                          'employeeKubun'           =>'従業員区分',
     *                          'bushoUnit'               =>'出力単位部署',
     *                          'kanriKubunUnit'          =>'出力単位管理区分',
     *                          'displayAffiliation'      =>'表示所属',
     *                          'employeeCode'            =>'表示用社員CD',
     *                          'dakokuDifferenceDisplay' =>'打刻差異表示',
     *                          'includeAutoCreation'     =>'自動生成打刻無しデータ',
     *                          'meisaiDakokuDisplay'     =>'明細打刻表示',
     *                          'dakokuDateDisplay'       =>'打刻時刻年月日表示',
     *                          'zeroDisplay'             =>'実績「0」表示',
     *                          ]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function insertKintaiResultListSearchCondition(array $criteria): int
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
INSERT INTO SVB_勤怠実績一覧表_検索条件
(作成日時
,AspitID
,起動元
,WkComType
,WkComCD
,WkBrcCD
,検索条件
,月度
,日付From
,日付To
,企業CD
,管理区分条件
,管理区分1
,管理区分2
,管理区分3
,従業員区分
,出力単位部署
,出力単位管理区分
,表示所属
,表示用社員CD
,打刻差異表示ﾌﾗｸﾞ
,自動生成打刻無しﾃﾞｰﾀﾌﾗｸﾞ
,明細打刻表示ﾌﾗｸﾞ
,打刻時刻年月日表示ﾌﾗｸﾞ
,実績0表示ﾌﾗｸﾞ
,打刻差異
)
 VALUES
(:createDateTime
,:aspitId
,:fcmode
,:wkComType
,:wkComCD
,:wkBrcCD
,:searchCondition
,:targetYm
,:targetDateFrom
,:targetDateTo
,:kigyoCode
,:kanriKubunCondition
,:kanriKubun1
,:kanriKubun2
,:kanriKubun3
,:employeeKubun
,:bushoUnit
,:kanriKubunUnit
,:displayAffiliation
,:employeeCode
,:dakokuDifferenceDisplay
,:includeAutoCreation
,:meisaiDakokuDisplay
,:dakokuDateDisplay
,:zeroDisplay
,:dakokuDifference
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $criteria['createDateTime']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('fcmode', $criteria['fcmode']);
        $stmt->bindIntValue('wkComType', $aspitSession->workUserType());
        $stmt->bindIntValue('wkComCD', $aspitSession->workComCode());
        $stmt->bindIntValue('wkBrcCD', $aspitSession->workBrcCode());
        $stmt->bindIntValue('searchCondition', $criteria['searchCondition']);
        if ($criteria['searchCondition'] === self::SEARCH_EMPLOYEE_GETSUDO) {
            $stmt->bindStrValue('targetYm', $criteria['targetYm']);
        } else {
            $stmt->bindStrValue('targetYm', '');
        }
        if ($criteria['searchCondition'] !== self::SEARCH_EMPLOYEE_GETSUDO) {
            $stmt->bindStrValue('targetDateFrom', $criteria['targetDateFrom']);
        } else {
            $stmt->bindStrValue('targetDateFrom', '');
        }
        if ($criteria['searchCondition'] === self::SEARCH_EMPLOYEE_RANGE || $criteria['searchCondition'] === self::SEARCH_WARNING) {
            $stmt->bindStrValue('targetDateTo', $criteria['targetDateTo']);
        } else {
            $stmt->bindStrValue('targetDateTo', '');
        }
        $stmt->bindIntValue('kigyoCode', $criteria['kigyoCode']);
        $stmt->bindIntValue('kanriKubunCondition', $criteria['kanriKubunCondition']);
        if ($criteria['kanriKubun1'] === self::DEFAULT_ALL) {
            $stmt->bindIntValue('kanriKubun1', $criteria['kanriKubun1']);
        } else {
            $stmt->bindIntValue('kanriKubun1', substr($criteria['kanriKubun1'], 8, 2));
        }
        if ($criteria['kanriKubun2'] === self::DEFAULT_ALL) {
            $stmt->bindIntValue('kanriKubun2', $criteria['kanriKubun2']);
        } else {
            $stmt->bindIntValue('kanriKubun2', substr($criteria['kanriKubun2'], 8, 2));
        }
        if ($criteria['kanriKubun3'] === self::DEFAULT_ALL) {
            $stmt->bindIntValue('kanriKubun3', $criteria['kanriKubun3']);
        } else {
            $stmt->bindIntValue('kanriKubun3', substr($criteria['kanriKubun3'], 8, 2));
        }
        $stmt->bindIntValue('employeeKubun', $criteria['employeeKubun']);
        $stmt->bindIntValue('bushoUnit', $criteria['bushoUnit']);
        $stmt->bindIntValue('kanriKubunUnit', $criteria['kanriKubunUnit']);
        $stmt->bindIntValue('displayAffiliation', $criteria['displayAffiliation']);
        if ($this->notEmpty($criteria['employeeCode'])) {
            $stmt->bindIntValue('employeeCode', $criteria['employeeCode']);
        } else {
            $stmt->bindIntValue('employeeCode', '0');
        }
        $stmt->bindIntValue('dakokuDifferenceDisplay', $criteria['dakokuDifferenceDisplay']);
        $stmt->bindIntValue('includeAutoCreation', $criteria['includeAutoCreation']);
        $stmt->bindIntValue('meisaiDakokuDisplay', $criteria['meisaiDakokuDisplay']);
        $stmt->bindIntValue('dakokuDateDisplay', $criteria['dakokuDateDisplay']);
        $stmt->bindIntValue('zeroDisplay', $criteria['zeroDisplay']);
        $stmt->bindIntValue('dakokuDifference', $criteria['dakokuDifference']);
        //INSERT実行
        return $stmt->executeSql();
    }

    /**
     * [SVB_勤怠実績一覧表_検索条件]レコード登録処理。(勤怠入力から実行時)
     *
     * @param array $criteria   検索条件
     *                          [
     *                          'createDateTime'     =>'作成日時',
     *                          'fcmode'             =>'起動元',
     *                          'hidGetsudo'         =>'月度',
     *                          'searchKigyoCode'    =>'企業CD',
     *                          'searchEmployeeCode' =>'表示用社員CD',
     *                          ]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function insertKintaiResultListSearchConditionForTbf050(array $criteria): int
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
INSERT INTO SVB_勤怠実績一覧表_検索条件
(作成日時
,AspitID
,起動元
,WkComType
,WkComCD
,WkBrcCD
,検索条件
,月度
,企業CD
,表示用社員CD
)
 VALUES
(:createDateTime
,:aspitId
,:fcmode
,:wkComType
,:wkComCD
,:wkBrcCD
,1
,:targetYm
,:kigyoCode
,:employeeCode
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $criteria['createDateTime']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('fcmode', $criteria['fcmode']);
        $stmt->bindIntValue('wkComType', $aspitSession->workUserType());
        $stmt->bindIntValue('wkComCD', $aspitSession->workComCode());
        $stmt->bindIntValue('wkBrcCD', $aspitSession->workBrcCode());
        $stmt->bindStrValue('targetYm', $criteria['hidGetsudo']);
        $stmt->bindIntValue('kigyoCode', $criteria['searchKigyoCode']);
        $stmt->bindIntValue('employeeCode', $criteria['searchEmployeeCode']);
        //INSERT実行
        return $stmt->executeSql();
    }

    /**
     * [W_抽出条件_選択店舗]レコード削除処理。
     *
     * @param string $createDateTime [W_抽出条件_選択店舗].[作成日時]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function deleteKintaiResultListSearchTenpo(string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[W_抽出条件_選択店舗]
WHERE [dbo].[W_抽出条件_選択店舗].[作成日時] = :createDateTime_1
AND [dbo].[W_抽出条件_選択店舗].[AspitID] = :aspitId_1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime_1', $createDateTime);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        //DELETE実行
        return $stmt->executeSql();
    }

    /**
     * [W_抽出条件_選択店舗]レコード登録処理。
     *
     * @param string $createDateTime [W_抽出条件_選択店舗].[作成日時]
     * @param string $kigyoCode      [W_抽出条件_選択店舗].[選択企業CD]
     * @param string $tenpoCode      [W_抽出条件_選択店舗].[選択店舗CD]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function insertKintaiResultListSearchTenpo(string $createDateTime, string $kigyoCode, string $tenpoCode): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO W_抽出条件_選択店舗
(作成日時
,AspitID
,選択企業CD
,選択店舗CD
)
 VALUES
(:createDateTime_1
,:aspitId_1
,:kigyoCode_1
,:tenpoCode_1
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime_1', $createDateTime);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
        $stmt->bindIntValue('tenpoCode_1', $tenpoCode);
        //INSERT実行
        return $stmt->executeSql();
    }

    /**
     * [W_抽出条件_選択部署]レコード削除処理。
     *
     * @param string $createDateTime [W_抽出条件_選択部署].[作成日時]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function deleteKintaiResultListSearchBusho(string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[W_抽出条件_選択部署]
WHERE [dbo].[W_抽出条件_選択部署].[作成日時] = :createDateTime_1
AND [dbo].[W_抽出条件_選択部署].[AspitID] = :aspitId_1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime_1', $createDateTime);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        //DELETE実行
        return $stmt->executeSql();
    }

    /**
     * [W_抽出条件_選択部署]レコード登録処理。
     *
     * @param string $createDateTime [W_抽出条件_選択部署].[作成日時]
     * @param string $kigyoCode      [W_抽出条件_選択部署].[選択企業CD]
     * @param string $bushoCode      [W_抽出条件_選択部署].[選択部署CD]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function insertKintaiResultListSearchBusho(string $createDateTime, string $kigyoCode, string $bushoCode): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO W_抽出条件_選択部署
(作成日時
,AspitID
,選択企業CD
,選択部署CD
)
 VALUES
(:createDateTime_1
,:aspitId_1
,:kigyoCode_1
,:bushoCode_1
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime_1', $createDateTime);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
        $stmt->bindIntValue('bushoCode_1', $bushoCode);
        //INSERT実行
        return $stmt->executeSql();
    }

    /**
     * [W_抽出条件_選択管理区分]レコード削除処理。
     *
     * @param string $createDateTime [W_抽出条件_選択管理区分].[作成日時]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function deleteKintaiResultListSearchKanriKubun(string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[W_抽出条件_選択管理区分]
WHERE [dbo].[W_抽出条件_選択管理区分].[作成日時] = :createDateTime_1
AND [dbo].[W_抽出条件_選択管理区分].[AspitID] = :aspitId_1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime_1', $createDateTime);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        //DELETE実行
        return $stmt->executeSql();
    }

    /**
     * [W_抽出条件_選択管理区分]レコード登録処理。
     *
     * @param string $createDateTime [W_抽出条件_選択管理区分].[作成日時]
     * @param string $kigyoCode      [W_抽出条件_選択管理区分].[選択企業CD]
     * @param string $kanriKubun     [W_抽出条件_選択管理区分].[選択管理区分]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function insertKintaiResultListSearchKanriKubun(string $createDateTime, string $kigyoCode, string $kanriKubun): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO W_抽出条件_選択管理区分
(作成日時
,AspitID
,選択企業CD
,選択管理区分
)
 VALUES
(:createDateTime_1
,:aspitId_1
,:kigyoCode_1
,:kanriKubun_1
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime_1', $createDateTime);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
        $stmt->bindIntValue('kanriKubun_1', $kanriKubun);
        //INSERT実行
        return $stmt->executeSql();
    }

    /**
     * [L_勤怠実績一覧表_履歴ログ]登録処理。
     * 出力履歴表示用のログ情報を登録する。
     *
     * @param array  $criteria  検索条件
     * @param string $execKubun 実行区分(1:検索、2:プレビュー)
     * @return string 処理ID
     * @throws AspitException DBエラー発生時
     */
    public function registerKintaiResultListLog(array $criteria, string $execKubun): string
    {
        //[L_勤怠実績一覧表_履歴ログ]登録
        $this->logger->debug('Tbr020Dao->insertKintaiResultListLog：[L_勤怠実績一覧表_履歴ログ]登録');
        $shoriId = $this->insertKintaiResultListLog($criteria, $execKubun);

        //[L_出力履歴ログ_検索条件F]登録
        $this->logger->debug('Tbr020Dao->insertKintaiResultListLogSearchCondition：[L_出力履歴ログ_検索条件F]登録');

        if ($criteria['programId'] === self::PROGRAM_ID) {
            //勤怠一覧表から実行の場合
            //検索条件
            $searchCondName = '検索条件';
            $searchCondValue = '';
            switch ($criteria['searchCondition']) {
                case self::SEARCH_DATE:
                    $searchCondValue = '日付指定';
                    break;
                case self::SEARCH_EMPLOYEE_GETSUDO:
                    $searchCondValue = '従業員別(月度)';
                    break;
                case self::SEARCH_EMPLOYEE_RANGE:
                    $searchCondValue = '従業員別(範囲指定)';
                    break;
                case self::SEARCH_WARNING:
                    $searchCondValue = '警告者';
                    break;
            }
            $this->insertKintaiResultListLogSearchCondition($shoriId, '1', $searchCondName, $searchCondValue, $criteria['createDateTime']);

            //対象期間
            $searchCondName = '対象期間';
            switch ($criteria['searchCondition']) {
                case self::SEARCH_DATE:
                    $searchCondValue = $criteria['targetDateFrom_Y'] . "年" .
                        $criteria['targetDateFrom_M'] . "月" .
                        $criteria['targetDateFrom_D'] . "日";
                    break;
                case self::SEARCH_EMPLOYEE_GETSUDO:
                    $searchCondValue = $criteria['targetYm_Y'] . "年" .
                        $criteria['targetYm_M'] . "月度";
                    break;
                case self::SEARCH_EMPLOYEE_RANGE:
                case self::SEARCH_WARNING:
                    $searchCondValue = $criteria['targetDateFrom_Y'] . "年" .
                        $criteria['targetDateFrom_M'] . "月" .
                        $criteria['targetDateFrom_D'] . "日 ～ " .
                        $criteria['targetDateTo_Y'] . "年" .
                        $criteria['targetDateTo_M'] . "月" .
                        $criteria['targetDateTo_D'] . "日";
                    break;
            }
            $this->insertKintaiResultListLogSearchCondition($shoriId, '2', $searchCondName, $searchCondValue, $criteria['createDateTime']);

            //企業名
            if ($criteria['fcmode'] === FcMode::FC_SEE || $criteria['fcmode'] === FcMode::FC_SER) {
                $searchCondName = '企業名';
                $searchCondValue = $criteria['hidSelectedKigyoName'];
                $this->insertKintaiResultListLogSearchCondition($shoriId, '3', $searchCondName, $searchCondValue, $criteria['createDateTime']);
            }

            //店舗名
            if ($criteria['isTenpo'] !== '1') {
                $searchCondName = '店舗名';
                $searchCondValue = $criteria['hidSelectedTenpoName'];
                $this->insertKintaiResultListLogSearchCondition($shoriId, '4', $searchCondName, $searchCondValue, $criteria['createDateTime']);
            }

            //部署名
            $searchCondName = '部署名';
            $searchCondValue = $criteria['hidSelectedBushoName'];
            $this->insertKintaiResultListLogSearchCondition($shoriId, '5', $searchCondName, $searchCondValue, $criteria['createDateTime']);

            //管理区分条件
            $searchCondName = '管理区分条件';
            if ($criteria['kanriKubunCondition'] === '0') {
                $searchCondValue = 'OR';
            } else {
                $searchCondValue = 'AND';
            }
            $this->insertKintaiResultListLogSearchCondition($shoriId, '6', $searchCondName, $searchCondValue, $criteria['createDateTime']);

            //管理区分名
            $searchCondName = '管理区分名';
            $searchCondValue = $criteria['hidSelectedKanriKubunName'];
            $this->insertKintaiResultListLogSearchCondition($shoriId, '7', $searchCondName, $searchCondValue, $criteria['createDateTime']);

            //従業員区分
            $searchCondName = '従業員区分';
            switch ($criteria['employeeKubun']) {
                case self::EMPLOYEE_SHAIN:
                    $searchCondValue = '社員';
                    break;
                case self::EMPLOYEE_PA:
                    $searchCondValue = 'PA';
                    break;
                case self::EMPLOYEE_ALL:
                    $searchCondValue = '全員';
                    break;
            }
            $this->insertKintaiResultListLogSearchCondition($shoriId, '8', $searchCondName, $searchCondValue, $criteria['createDateTime']);

            //出力単位
            if ($criteria['searchCondition'] === self::SEARCH_DATE) {
                $searchCondName = '出力単位';
                if ($criteria['bushoUnit'] === self::FLG_OFF && $criteria['kanriKubunUnit'] === self::FLG_OFF) {
                    $searchCondValue = '指定なし';
                } elseif ($criteria['bushoUnit'] === self::FLG_ON && $criteria['kanriKubunUnit'] === self::FLG_OFF) {
                    $searchCondValue = '部署';
                } elseif ($criteria['bushoUnit'] === self::FLG_OFF && $criteria['kanriKubunUnit'] === self::FLG_ON) {
                    $searchCondValue = '管理区分';
                } else {
                    $searchCondValue = '部署、管理区分';
                }
                $this->insertKintaiResultListLogSearchCondition($shoriId, '9', $searchCondName, $searchCondValue, $criteria['createDateTime']);
            }

            //表示所属
            if ($criteria['searchCondition'] !== self::SEARCH_DATE) {
                $searchCondName = '表示所属';
                switch ($criteria['displayAffiliation']) {
                    case '0':
                        $searchCondValue = '現所属';
                        break;
                    case '1':
                        $searchCondValue = '入力実績';
                        break;
                }
                $this->insertKintaiResultListLogSearchCondition($shoriId, '10', $searchCondName, $searchCondValue, $criteria['createDateTime']);
            }

            //従業員
            $searchCondName = '従業員';
            if ($this->notEmpty($criteria['employeeCode'])) {
                $searchCondValue = $criteria['employeeCode'] . '　' . $criteria['hidSelectedEmployeeName'];
            } else {
                $searchCondValue = '指定なし';
            }
            $this->insertKintaiResultListLogSearchCondition($shoriId, '11', $searchCondName, $searchCondValue, $criteria['createDateTime']);

            //打刻差異
            $searchCondName = '絞込条件';
            if ($criteria['dakokuDifference'] === '0') {
                $searchCondValue = '打刻差異/自動生成/打刻なしのみ';
            } else {
                $searchCondValue = '全て';
            }
            $this->insertKintaiResultListLogSearchCondition($shoriId, '12', $searchCondName, $searchCondValue, $criteria['createDateTime']);

            //打刻差異表示
            $searchCondName = '打刻差異表示';
            switch ($criteria['dakokuDifferenceDisplay']) {
                case self::FLG_OFF:
                    $searchCondValue = 'しない';
                    break;
                case self::FLG_ON:
                    if ($criteria['includeAutoCreation'] === self::FLG_OFF) {
                        $searchCondValue = 'する';
                    } else {
                        $searchCondValue = 'する(自動生成データ/打刻なしデータを含む）';
                    }
                    break;
            }
            $this->insertKintaiResultListLogSearchCondition($shoriId, '13', $searchCondName, $searchCondValue, $criteria['createDateTime']);

            //明細打刻表示
            $searchCondName = '明細打刻表示';
            switch ($criteria['meisaiDakokuDisplay']) {
                case self::FLG_OFF:
                    $searchCondValue = 'しない';
                    break;
                case self::FLG_ON:
                    $searchCondValue = 'する';
                    break;
            }
            $this->insertKintaiResultListLogSearchCondition($shoriId, '14', $searchCondName, $searchCondValue, $criteria['createDateTime']);

            //打刻時刻年月日表示
            $searchCondName = '打刻時刻年月日表示';
            switch ($criteria['dakokuDateDisplay']) {
                case self::FLG_OFF:
                    $searchCondValue = 'しない';
                    break;
                case self::FLG_ON:
                    $searchCondValue = 'する';
                    break;
            }
            $this->insertKintaiResultListLogSearchCondition($shoriId, '15', $searchCondName, $searchCondValue, $criteria['createDateTime']);

            //実績「0」表示
            $searchCondName = '実績「0」表示';
            switch ($criteria['zeroDisplay']) {
                case self::FLG_OFF:
                    $searchCondValue = 'しない';
                    break;
                case self::FLG_ON:
                    $searchCondValue = 'する';
                    break;
            }
            $this->insertKintaiResultListLogSearchCondition($shoriId, '16', $searchCondName, $searchCondValue, $criteria['createDateTime']);

            //「選択データ出力」の場合は企業名などを更新する
            if ($execKubun === self::EXEC_OUTPUT && $criteria['outputReport'] === self::OUTPUT_SELECTED) {
                //企業名
                $this->updateKintaiResultListLogSearchCondition($shoriId, '3', $criteria['headerKigyoName']);
                //店舗名
                $this->updateKintaiResultListLogSearchCondition($shoriId, '4', $criteria['headerTenpoName']);
                //部署名
                if ($criteria['hidSelectedBushoPkey'] !== self::DEFAULT_ALL) {
                    $this->updateKintaiResultListLogSearchCondition($shoriId, '5', $criteria['headerBushoName']);
                }
                //従業員
                if (!(!$this->notEmpty($criteria['employeeCode']) && $criteria['searchCondition'] === self::SEARCH_DATE)) {
                    $this->updateKintaiResultListLogSearchCondition($shoriId, '11', $criteria['headerEmployeeName']);
                }
            }
        } else {
            //勤怠入力から実行の場合
            //対象期間
            $searchCondName = '対象期間';
            $searchCondValue = substr($criteria['hidGetsudo'], 0, 4) . "年" . substr($criteria['hidGetsudo'], 5, 2) . "月度";
            $this->insertKintaiResultListLogSearchCondition($shoriId, '1', $searchCondName, $searchCondValue, $criteria['createDateTime']);

            //従業員
            $searchCondName = '従業員';
            $searchCondValue = $criteria['hidEmployeeName'];
            $this->insertKintaiResultListLogSearchCondition($shoriId, '2', $searchCondName, $searchCondValue, $criteria['createDateTime']);
        }

        return $shoriId;
    }

    /**
     * [L_勤怠実績一覧表_履歴ログ]レコード登録処理。
     *
     * @param array  $criteria  検索条件
     *                          [
     *                          'createDateTime'     =>'作成日時',
     *                          'fcmode'             =>'FCモード',
     *                          'outputReport'       =>'出力対象',
     *                          'searchCondition'    =>'検索条件',
     *                          'headerKigyoCode'    =>'ヘッダ(選択)企業CD',
     *                          'headerTenpoCode'    =>'ヘッダ(選択)店舗CD',
     *                          'headerBushoPkey'    =>'ヘッダ(選択)部署PKEY',
     *                          'headerBushoCode'    =>'ヘッダ(選択)部署CD',
     *                          'headerEmployeeCode' =>'ヘッダ(選択)表示用社員CD',
     *                          ]
     * @param string $execKubun [L_勤怠実績一覧表_履歴ログ].[実行区分]
     * @return string 処理ID
     * @throws AspitException DBエラー発生時
     */
    private function insertKintaiResultListLog(array $criteria, string $execKubun): string
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT
 出力形式_ページ番号
,出力形式_日付
,出力形式_時刻
FROM M_ユーザ別画面別帳票表示設定 WITH(NOLOCK)
WHERE 企業CD = :kigyoCode
AND ﾕｰｻﾞID = :userId
AND ProgramID = :programId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $aspitSession->workComCode());
        $stmt->bindStrValue('userId', $aspitSession->logonUserId());
        $stmt->bindStrValue('programId', self::PROGRAM_ID);
        try {
            $array = $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //該当レコードなしの場合は空の配列を返す
            $array = array();
        }

        //SQL構築
        if (($execKubun === self::EXEC_PREVIEW or $execKubun === self::EXEC_OUTPUT) && $array) {
            $sql = <<<SQL
INSERT INTO L_勤怠実績一覧表_履歴ログ
(作成日時
,AspitID
,ProgramId
,実行ﾕｰｻﾞID
,起動元
,ComType
,WkComType
,WkComCD
,WkBrcCD
,処理ｽﾃｰﾀｽ
,処理ｽﾃｰﾀｽ名称
,実行区分
,出力形式_ページ番号
,出力形式_日付
,出力形式_時刻
)
 VALUES
(:createDateTime
,:aspitId
,'TBR020'
,:userId
,:fcmode
,:comType
,:wkComType
,:wkComCD
,:wkBrcCD
,0
,'処理開始'
,:execKubun
,:outputPageNumber
,:outputDate
,:outputTime
)
SQL;
        } else {
            $sql = <<<SQL
INSERT INTO L_勤怠実績一覧表_履歴ログ
(作成日時
,AspitID
,ProgramId
,実行ﾕｰｻﾞID
,起動元
,ComType
,WkComType
,WkComCD
,WkBrcCD
,処理ｽﾃｰﾀｽ
,処理ｽﾃｰﾀｽ名称
,実行区分
)
 VALUES
(:createDateTime
,:aspitId
,'TBR020'
,:userId
,:fcmode
,:comType
,:wkComType
,:wkComCD
,:wkBrcCD
,0
,'処理開始'
,:execKubun
)
SQL;
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $criteria['createDateTime']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('userId', $aspitSession->logonUserId());
        $stmt->bindIntValue('fcmode', $criteria['fcmode']);
        $stmt->bindIntValue('comType', $aspitSession->logonUserType());
        $stmt->bindIntValue('wkComType', $aspitSession->workUserType());
        $stmt->bindIntValue('wkComCD', $aspitSession->workComCode());
        $stmt->bindIntValue('wkBrcCD', $aspitSession->workBrcCode());
        $stmt->bindIntValue('execKubun', $execKubun);
        if (($execKubun === self::EXEC_PREVIEW or $execKubun === self::EXEC_OUTPUT) && $array) {
            $stmt->bindIntValue('outputPageNumber', $array['出力形式_ページ番号']);
            $stmt->bindIntValue('outputDate', $array['出力形式_日付']);
            $stmt->bindIntValue('outputTime', $array['出力形式_時刻']);
        }
        //INSERT実行
        $stmt->executeSql();
        //処理ID取得
        $shoriId = $this->conn->lastInsertId();

        //「選択データ出力」の場合は[検索企業CD]などを登録する
        if (($criteria['programId'] === self::PROGRAM_ID && $execKubun === self::EXEC_OUTPUT && $criteria['outputReport'] === self::OUTPUT_SELECTED)) {
            $sql = <<<SQL
UPDATE L_勤怠実績一覧表_履歴ログ SET
 検索企業CD = :searchKigyoCode
,検索店舗CD = :searchTenpoCode
,検索部署CD = :searchBushoCode
,検索表示用社員CD = :searchEmployeeCode
WHERE 処理ID = :shoriId
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            if ($criteria['programId'] === self::PROGRAM_ID) {
                //勤怠一覧表から実行の場合
                $stmt->bindIntValue('searchKigyoCode', $criteria['headerKigyoCode']);
                $stmt->bindIntValue('searchTenpoCode', $criteria['headerTenpoCode']);
                if ($criteria['searchCondition'] === self::SEARCH_DATE) {
                    //検索部署CD
                    if ($this->notEmpty($criteria['headerBushoPkey'])) {
                        //検索結果に複数の部署が存在する場合
                        if ($criteria['headerBushoPkey'] === self::DEFAULT_ALL) {
                            $stmt->bindIntValue('searchBushoCode', $criteria['headerBushoPkey']);
                        } else {
                            $stmt->bindIntValue('searchBushoCode', substr($criteria['headerBushoPkey'], 8, 4));
                        }
                    } else {
                        //検索結果の部署が一意の場合
                        $stmt->bindIntValue('searchBushoCode', $criteria['headerBushoCode']);
                    }
                    //検索表示用社員CD
                    $stmt->bindIntValue('searchEmployeeCode', '0');
                } else {
                    $stmt->bindIntValue('searchBushoCode', '0');
                    if ($this->notEmpty($criteria['hidEmployeeCode'])) {
                        $stmt->bindIntValue('searchEmployeeCode', $criteria['hidEmployeeCode']);
                    } else {
                        $stmt->bindIntValue('searchEmployeeCode', substr($criteria['headerEmployeeCode'], 0, 9));
                    }
                }
            } else {
                //勤怠入力から実行の場合
                $stmt->bindIntValue('searchKigyoCode', $criteria['searchKigyoCode']);
                $stmt->bindIntValue('searchTenpoCode', $criteria['searchTenpoCode']);
                $stmt->bindIntValue('searchBushoCode', $criteria['searchBushoCode']);
                $stmt->bindIntValue('searchEmployeeCode', $criteria['searchEmployeeCode']);
            }
            $stmt->bindIntValue('shoriId', $shoriId);
            //UPDATE実行
            $stmt->executeSql();
        }
        return $shoriId;
    }

    /**
     * [L_出力履歴ログ_検索条件F]レコード登録処理
     *
     * @param string $shoriId         [L_出力履歴ログ_検索条件F].[処理ID]
     * @param string $displayOrder    [L_出力履歴ログ_検索条件F].[表示順]
     * @param string $searchCondName  [L_出力履歴ログ_検索条件F].[検索条件名]
     * @param string $searchCondValue [L_出力履歴ログ_検索条件F].[検索条件値]
     * @param string $createDateTime  [L_出力履歴ログ_検索条件F].[作成日時]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function insertKintaiResultListLogSearchCondition(string $shoriId, string $displayOrder, string $searchCondName, string $searchCondValue, string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO L_出力履歴ログ_検索条件F
(処理ID
,ProgramId
,表示順
,検索条件名
,検索条件値
,作成日時
)
 VALUES
(:shoriId
,:programId
,:displayOrder
,:searchCondName
,:searchCondValue
,:createDateTime
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        $stmt->bindStrValue('programId', self::PROGRAM_ID);
        $stmt->bindIntValue('displayOrder', $displayOrder);
        $stmt->bindStrValue('searchCondName', $searchCondName);
        $stmt->bindStrValue('searchCondValue', $searchCondValue);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        //INSERT実行
        return $stmt->executeSql();
    }

    /**
     * [L_勤怠実績一覧表_履歴ログ]レコード取得処理。
     *
     * @param string $shoriId [L_勤怠実績一覧表_履歴ログ].[処理ID]
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectShoriStatus(string $shoriId): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 処理ｽﾃｰﾀｽ
,ﾌｧｲﾙ名称
FROM L_勤怠実績一覧表_履歴ログ WITH(NOLOCK)
WHERE 処理ID = :shoriId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        return $stmt->selectFirstRow();
    }

    /**
     * [M_社員]レコード取得処理。
     *
     * @param string $kigyoCode    [M_社員].[企業CD]
     * @param string $employeeCode [M_社員].[表示用社員CD]
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectEmployeeInfo(string $kigyoCode, string $employeeCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 社員区分
FROM M_社員 WITH(NOLOCK)
WHERE 企業CD = :kigyoCode
AND 表示用社員CD = :employeeCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('employeeCode', $employeeCode);
        return $stmt->selectFirstRow();
    }

    /**
     * [SVB_勤怠実績一覧表]レコード取得処理。
     * 月度期間を取得する。
     *
     * @param string $createDateTime [SVB_勤怠実績一覧表].[作成日時]
     * @param string $employeeCode   [SVB_勤怠実績一覧表].[社員CD]
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectGetsudoInfoFromKintaiResultReport(string $createDateTime, string $employeeCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT DISTINCT
 SUBSTRING(期間,1,10) AS 期間FROM
,SUBSTRING(期間,11,10) AS 期間TO
FROM SVB_勤怠実績一覧表 WITH(NOLOCK)
WHERE 作成日時 = :createDateTime
AND AspitID = :aspitId
AND 社員CD = :employeeCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('employeeCode', $employeeCode);
        try {
            $result = $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //該当レコードなしの場合は空の配列を返す(呼出元で判断する)
            $result = array();
        }
        return $result;
    }

    /**
     * [SVB_勤怠実績一覧表]レコード取得処理。
     * 店舗名を取得する。
     *
     * @param string $createDateTime [SVB_勤怠実績一覧表].[作成日時]
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectTenpoInfoFromKintaiResultReport(string $createDateTime): array
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT * FROM
(SELECT DISTINCT
  企業CD
 ,店舗CD1
 ,店舗名称1
 FROM SVB_勤怠実績一覧表 WITH(NOLOCK)
 WHERE 作成日時 = :createDateTime
 AND AspitID = :aspitId) AS TMP
ORDER BY CASE WHEN 企業CD = :kigyoCode THEN 0 ELSE 企業CD END, 店舗CD1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        return $stmt->selectArrayData();
    }

    /**
     * [SVB_勤怠実績一覧表]レコード取得処理。
     * 部署名を取得する。
     *
     * @param string $createDateTime [SVB_勤怠実績一覧表].[作成日時]
     * @param string $kigyoCode      [SVB_勤怠実績一覧表].[企業CD]
     * @param string $tenpoCode      [SVB_勤怠実績一覧表].[店舗CD1]
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectBushoInfoFromKintaiResultReport(string $createDateTime, string $kigyoCode, string $tenpoCode): array
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT * FROM
(SELECT DISTINCT
  企業CD
 ,部署CD
 ,部署名称
 FROM SVB_勤怠実績一覧表 WITH(NOLOCK)
 WHERE 作成日時 = :createDateTime_1
 AND AspitID = :aspitId_1
 AND 企業CD = :kigyoCode_1
 AND 店舗CD1 = :tenpoCode_1) AS TMP
ORDER BY CASE WHEN 企業CD = :kigyoCode_2 THEN 0 ELSE 企業CD END, 部署CD
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime_1', $createDateTime);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
        $stmt->bindIntValue('kigyoCode_2', $aspitSession->workComCode());
        $stmt->bindIntValue('tenpoCode_1', $tenpoCode);
        return $stmt->selectArrayData();
    }

    /**
     * [SVB_勤怠実績一覧表]レコード取得処理。
     * 管理区分名を取得する。
     *
     * @param string $createDateTime [SVB_勤怠実績一覧表].[作成日時]
     * @param string $kigyoCode      [SVB_勤怠実績一覧表].[企業CD]
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectKanriKbnInfoFromKintaiResultReport(string $createDateTime, string $kigyoCode): array
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT * FROM (
 SELECT DISTINCT
  企業CD
 ,管理区分CD
 ,管理区分名称
 FROM SVB_勤怠実績一覧表 WITH(NOLOCK)
 WHERE 作成日時 = :createDateTime_1
 AND AspitID = :aspitId_1
 AND 企業CD = :kigyoCode_1) AS TMP
ORDER BY CASE WHEN 企業CD = :kigyoCode_2 THEN 0 ELSE 企業CD END, 管理区分CD
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime_1', $createDateTime);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
        $stmt->bindIntValue('kigyoCode_2', $aspitSession->workComCode());
        return $stmt->selectArrayData();
    }

    /**
     * [SVB_勤怠実績一覧表]レコード取得処理。
     * 従業員名を取得する。
     *
     * @param string $createDateTime [SVB_勤怠実績一覧表].[作成日時]
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectEmployeeInfoFromKintaiResultReport(string $createDateTime): array
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT * FROM (
 SELECT DISTINCT
  企業CD
 ,店舗CD1
 ,社員CD
 ,氏名
 ,表示順用表示用社員CD
 FROM SVB_勤怠実績一覧表 WITH(NOLOCK)
 WHERE 作成日時 = :createDateTime
 AND AspitID = :aspitId) AS TMP
ORDER BY CASE WHEN 企業CD = :kigyoCode THEN 0 ELSE 企業CD END, 店舗CD1, 表示順用表示用社員CD
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        return $stmt->selectArrayData();
    }

    /**
     * [SVB_勤怠実績一覧表]レコード取得処理。
     * 従業員名を取得する。
     *
     * @param string $createDateTime [SVB_勤怠実績一覧表].[作成日時]
     * @param string $kigyoCode      [SVB_勤怠実績一覧表].[企業CD]
     * @param string $tenpoCode      [SVB_勤怠実績一覧表].[店舗CD1]
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectEmployeeInfoFromKintaiResultReportByTenpo(string $createDateTime, string $kigyoCode, string $tenpoCode): array
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT * FROM (
 SELECT DISTINCT
  企業CD
 ,店舗CD1
 ,社員CD
 ,氏名
 ,表示順用表示用社員CD
 FROM SVB_勤怠実績一覧表 WITH(NOLOCK)
 WHERE 作成日時 = :createDateTime_1
 AND AspitID = :aspitId_1
 AND 企業CD = :kigyoCode_1
 AND 店舗CD1 = :tenpoCode_1) AS TMP
ORDER BY CASE WHEN 企業CD = :kigyoCode_2 THEN 0 ELSE 企業CD END, 店舗CD1, 表示順用表示用社員CD
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime_1', $createDateTime);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
        $stmt->bindIntValue('kigyoCode_2', $aspitSession->workComCode());
        $stmt->bindIntValue('tenpoCode_1', $tenpoCode);
        return $stmt->selectArrayData();
    }

    /**
     * [SVB_勤怠実績一覧表]レコード取得処理。
     * 検索条件：日付指定の明細情報(勤怠)を取得する。
     *
     * @param string $createDateTime          [SVB_勤怠実績一覧表].[作成日時]
     * @param string $kigyoCode               [SVB_勤怠実績一覧表].[企業CD]
     * @param string $tenpoCode               [SVB_勤怠実績一覧表].[店舗CD1]
     * @param string $bushoCode               [SVB_勤怠実績一覧表].[部署CD]
     * @param string $bushoUnit               出力単位部署
     * @param string $kanriKubunUnit          出力単位管理区分
     * @param string $zeroDisplay             実績「0」表示
     * @param string $dakokuDateDisplay       打刻時刻年月日表示
     * @param string $dakokuDifferenceDisplay 打刻差異表示
     * @param string $includeAutoCreation     自動生成データ/打刻なしデータを含む
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectKintaiResultReportByDailyForKintai(string $createDateTime, string $kigyoCode, string $tenpoCode, string $bushoCode, string $bushoUnit, string $kanriKubunUnit, string $zeroDisplay, string $dakokuDateDisplay, string $dakokuDifferenceDisplay, string $includeAutoCreation): array
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = '';
        $sql .= ' SELECT';
        $sql .= '  表示用社員CD';
        $sql .= ' ,氏名';
        $sql .= ' ,社員区分';
        $sql .= ' ,社員区分名';
        $sql .= ' ,出勤区分';
        $sql .= ' ,出勤区分名';
        $sql .= ' ,出勤時間';
        $sql .= ' ,退勤時間';
        $sql .= ' ,休憩1開始時間';
        $sql .= ' ,休憩1終了時間';
        $sql .= ' ,休憩2開始時間';
        $sql .= ' ,休憩2終了時間';
        $sql .= ' ,休憩3開始時間';
        $sql .= ' ,休憩3終了時間';
        if ($zeroDisplay === self::FLG_ON) {
            $sql .= ' ,実労働時間';
            $sql .= ' ,単価1時間';
            $sql .= ' ,単価2時間';
            $sql .= ' ,単価3時間';
            $sql .= ' ,単価4時間';
            $sql .= ' ,休憩時間';
            $sql .= ' ,残業時間';
            $sql .= ' ,早出時間';
            $sql .= ' ,遅刻早退時間';
            $sql .= ' ,ｶｳﾝﾄ1';
            $sql .= ' ,ｶｳﾝﾄ2';
            $sql .= ' ,ｶｳﾝﾄ3';
            $sql .= ' ,ｶｳﾝﾄ4';
            $sql .= ' ,ｶｳﾝﾄ5';
            $sql .= ' ,交通費 + 応援交通費 AS 交通費';
            $sql .= ' ,CASE WHEN 金額計算端数 = 0 THEN CEILING(人件費)';
            $sql .= '       WHEN 金額計算端数 = 1 THEN FLOOR(人件費)';
            $sql .= '       ELSE ROUND(人件費, 0)';
            $sql .= '  END AS 人件費';
        } else {
            $sql .= ' ,CASE WHEN 実労働時間 = 0 THEN NULL ELSE 実労働時間 END AS 実労働時間';
            $sql .= ' ,CASE WHEN 単価1時間 = 0 THEN NULL ELSE 単価1時間 END AS 単価1時間';
            $sql .= ' ,CASE WHEN 単価2時間 = 0 THEN NULL ELSE 単価2時間 END AS 単価2時間';
            $sql .= ' ,CASE WHEN 単価3時間 = 0 THEN NULL ELSE 単価3時間 END AS 単価3時間';
            $sql .= ' ,CASE WHEN 単価4時間 = 0 THEN NULL ELSE 単価4時間 END AS 単価4時間';
            $sql .= ' ,CASE WHEN 休憩時間 = 0 THEN NULL ELSE 休憩時間 END AS 休憩時間';
            $sql .= ' ,CASE WHEN 残業時間 = 0 THEN NULL ELSE 残業時間 END AS 残業時間';
            $sql .= ' ,CASE WHEN 早出時間 = 0 THEN NULL ELSE 早出時間 END AS 早出時間';
            $sql .= ' ,CASE WHEN 遅刻早退時間 = 0 THEN NULL ELSE 遅刻早退時間 END AS 遅刻早退時間';
            $sql .= ' ,CASE WHEN ｶｳﾝﾄ1 = 0 THEN NULL ELSE ｶｳﾝﾄ1 END AS ｶｳﾝﾄ1';
            $sql .= ' ,CASE WHEN ｶｳﾝﾄ2 = 0 THEN NULL ELSE ｶｳﾝﾄ2 END AS ｶｳﾝﾄ2';
            $sql .= ' ,CASE WHEN ｶｳﾝﾄ3 = 0 THEN NULL ELSE ｶｳﾝﾄ3 END AS ｶｳﾝﾄ3';
            $sql .= ' ,CASE WHEN ｶｳﾝﾄ4 = 0 THEN NULL ELSE ｶｳﾝﾄ4 END AS ｶｳﾝﾄ4';
            $sql .= ' ,CASE WHEN ｶｳﾝﾄ5 = 0 THEN NULL ELSE ｶｳﾝﾄ5 END AS ｶｳﾝﾄ5';
            $sql .= ' ,CASE WHEN 交通費 + 応援交通費 = 0 THEN NULL ELSE 交通費 END AS 交通費';
            $sql .= ' ,CASE WHEN 人件費 = 0 THEN NULL ELSE';
            $sql .= '   CASE WHEN 金額計算端数 = 0 THEN CEILING(人件費)';
            $sql .= '        WHEN 金額計算端数 = 1 THEN FLOOR(人件費)';
            $sql .= '        ELSE ROUND(人件費, 0) END';
            $sql .= '  END AS 人件費';
        }
        $sql .= ' ,店舗CD1';
        $sql .= ' ,店舗名称1';
        if ($dakokuDateDisplay === self::FLG_ON) {
            $sql .= ' ,打刻出勤時間';
            $sql .= ' ,打刻退勤時間';
            $sql .= ' ,打刻休憩1開始時間';
            $sql .= ' ,打刻休憩1終了時間';
            $sql .= ' ,打刻休憩2開始時間';
            $sql .= ' ,打刻休憩2終了時間';
            $sql .= ' ,打刻休憩3開始時間';
            $sql .= ' ,打刻休憩3終了時間';
        } else {
            $sql .= ' ,SUBSTRING(打刻出勤時間, 12, 5) AS 打刻出勤時間';
            $sql .= ' ,SUBSTRING(打刻退勤時間, 12, 5) AS 打刻退勤時間';
            $sql .= ' ,SUBSTRING(打刻休憩1開始時間, 12, 5) AS 打刻休憩1開始時間';
            $sql .= ' ,SUBSTRING(打刻休憩1終了時間, 12, 5) AS 打刻休憩1終了時間';
            $sql .= ' ,SUBSTRING(打刻休憩2開始時間, 12, 5) AS 打刻休憩2開始時間';
            $sql .= ' ,SUBSTRING(打刻休憩2終了時間, 12, 5) AS 打刻休憩2終了時間';
            $sql .= ' ,SUBSTRING(打刻休憩3開始時間, 12, 5) AS 打刻休憩3開始時間';
            $sql .= ' ,SUBSTRING(打刻休憩3終了時間, 12, 5) AS 打刻休憩3終了時間';
        }
        $sql .= ' ,時間表示方法';
        $sql .= ' ,カウント使用数';
        $sql .= ' ,ｶｳﾝﾄ1名称';
        $sql .= ' ,ｶｳﾝﾄ2名称';
        $sql .= ' ,ｶｳﾝﾄ3名称';
        $sql .= ' ,ｶｳﾝﾄ4名称';
        $sql .= ' ,ｶｳﾝﾄ5名称';
        $sql .= ' ,単価時間帯使用数';
        $sql .= ' ,単価時間帯1名称';
        $sql .= ' ,単価時間帯2名称';
        $sql .= ' ,単価時間帯3名称';
        $sql .= ' ,単価時間帯4名称';
        $sql .= ' ,人件費表示ﾌﾗｸﾞ';
        $sql .= ' ,企業略称';
        $sql .= ' ,SVB_勤怠実績一覧表.企業CD';
        $sql .= ' ,社員CD';
        $sql .= ' ,FORMAT(SVB_勤怠実績一覧表.企業CD, \'00000000\') + FORMAT(店舗CD1, \'0000\') AS 店舗PKEY';
        $sql .= ' ,部署CD';
        $sql .= ' ,部署名称';
        $sql .= ' ,CASE WHEN :dakokuDifferenceDisplay_1 = 1 AND 修正ﾌﾗｸﾞ = 1 AND :includeAutoCreation_1 = 1 AND 打刻なしﾌﾗｸﾞ = 1 THEN \'★☆\'';
        $sql .= '       WHEN :dakokuDifferenceDisplay_2 = 1 AND 修正ﾌﾗｸﾞ = 1 AND :includeAutoCreation_2 = 1 AND 打刻なしﾌﾗｸﾞ = 0 THEN \'★\'';
        $sql .= '       WHEN :dakokuDifferenceDisplay_3 = 1 AND 修正ﾌﾗｸﾞ = 1 AND :includeAutoCreation_3 = 0 THEN \'★\'';
        $sql .= '       WHEN :dakokuDifferenceDisplay_4 = 1 AND 修正ﾌﾗｸﾞ = 0 AND :includeAutoCreation_4 = 1 AND 打刻なしﾌﾗｸﾞ = 1 THEN \'☆\'';
        $sql .= '       ELSE \'\' END AS 打刻差異';
        $sql .= ' ,表示順用表示用社員CD';
        $sql .= ' ,勤怠申請件数';
        $sql .= ' ,勤怠シフトアプリ使用フラグ';
        $sql .= ' FROM SVB_勤怠実績一覧表 WITH(NOLOCK)';
        $sql .= ' LEFT JOIN M_企業 WITH(NOLOCK)';
        $sql .= ' ON M_企業.企業CD = SVB_勤怠実績一覧表.企業CD';
        $sql .= ' WHERE 作成日時 = :createDateTime';
        $sql .= ' AND AspitID = :aspitId';
        $sql .= ' AND 応援ﾌﾗｸﾞ = 0';
        $sql .= ' AND SVB_勤怠実績一覧表.企業CD = :selectKigyoCode';
        $sql .= ' AND 店舗CD1 = :tenpoCode';
        if ($this->notEmpty($bushoCode) && $bushoCode !== self::DEFAULT_ALL) {
            $sql .= ' AND 部署CD = :bushoCode';
        }
        $sql .= ' ORDER BY CASE WHEN SVB_勤怠実績一覧表.企業CD = :logonKigyoCode THEN 0 ELSE SVB_勤怠実績一覧表.企業CD END, 店舗CD1';
        if ($bushoUnit === self::FLG_ON) {
            $sql .= ' , 部署表示順, 部署CD';
        }
        if ($kanriKubunUnit === self::FLG_ON) {
            $sql .= ' , 管理区分CD';
        }
        $sql .= ' , 応援ﾌﾗｸﾞ, 社員区分, 表示順用表示用社員CD, 店舗CD2, 応援開始時間';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        if ($this->notEmpty($bushoCode) && $bushoCode !== self::DEFAULT_ALL) {
            $stmt->bindIntValue('bushoCode', $bushoCode);
        }
        $stmt->bindIntValue('selectKigyoCode', $kigyoCode);
        $stmt->bindIntValue('logonKigyoCode', $aspitSession->workComCode());
        $stmt->bindIntValue('dakokuDifferenceDisplay_1', $dakokuDifferenceDisplay);
        $stmt->bindIntValue('dakokuDifferenceDisplay_2', $dakokuDifferenceDisplay);
        $stmt->bindIntValue('dakokuDifferenceDisplay_3', $dakokuDifferenceDisplay);
        $stmt->bindIntValue('dakokuDifferenceDisplay_4', $dakokuDifferenceDisplay);
        $stmt->bindIntValue('includeAutoCreation_1', $includeAutoCreation);
        $stmt->bindIntValue('includeAutoCreation_2', $includeAutoCreation);
        $stmt->bindIntValue('includeAutoCreation_3', $includeAutoCreation);
        $stmt->bindIntValue('includeAutoCreation_4', $includeAutoCreation);
        return $stmt->selectArrayData();
    }

    /**
     * [SVB_勤怠実績一覧表]レコード取得処理。
     * 検索条件：日付指定の明細情報(応援)を取得する。
     *
     * @param string $createDateTime [SVB_勤怠実績一覧表].[作成日時]
     * @param string $tenpoCode      [SVB_勤怠実績一覧表].[店舗CD1]
     * @param string $bushoCode      [SVB_勤怠実績一覧表].[部署CD]
     * @param string $bushoUnit      出力単位部署
     * @param string $kanriKubunUnit 出力単位管理区分
     * @param string $zeroDisplay    実績「0」表示
     * @param string $ioKbn          応援入出区分(1:応援入、2:応援出)
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectKintaiResultReportByDailyForOuen(string $createDateTime, string $tenpoCode, string $bushoCode, string $bushoUnit, string $kanriKubunUnit, string $zeroDisplay, string $ioKbn): array
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = '';
        $sql .= ' SELECT';
        $sql .= '  表示用社員CD';
        $sql .= ' ,氏名';
        $sql .= ' ,社員区分名';
        $sql .= ' ,出勤区分';
        $sql .= ' ,出勤区分名';
        $sql .= ' ,出勤時間';
        $sql .= ' ,退勤時間';
        $sql .= ' ,店舗CD2';
        $sql .= ' ,店舗名称2';
        $sql .= ' ,店舗CD1';
        $sql .= ' ,店舗名称1';
        $sql .= ' ,応援開始時間';
        $sql .= ' ,応援終了時間';
        if ($zeroDisplay === self::FLG_ON) {
            $sql .= ' ,応援時間';
            $sql .= ' ,応援単価1時間';
            $sql .= ' ,応援単価2時間';
            $sql .= ' ,応援単価3時間';
            $sql .= ' ,応援単価4時間';
            $sql .= ' ,応援残業時間';
            $sql .= ' ,CASE WHEN 金額計算端数 = 0 THEN CEILING(応援人件費)';
            $sql .= '       WHEN 金額計算端数 = 1 THEN FLOOR(応援人件費)';
            $sql .= '       ELSE ROUND(応援人件費, 0)';
            $sql .= '  END AS 応援人件費';
            $sql .= ' ,応援交通費';
        } else {
            $sql .= ' ,CASE WHEN 応援時間 = 0 THEN NULL ELSE 応援時間 END AS 応援時間';
            $sql .= ' ,CASE WHEN 応援単価1時間 = 0 THEN NULL ELSE 応援単価1時間 END AS 応援単価1時間';
            $sql .= ' ,CASE WHEN 応援単価2時間 = 0 THEN NULL ELSE 応援単価2時間 END AS 応援単価2時間';
            $sql .= ' ,CASE WHEN 応援単価3時間 = 0 THEN NULL ELSE 応援単価3時間 END AS 応援単価3時間';
            $sql .= ' ,CASE WHEN 応援単価4時間 = 0 THEN NULL ELSE 応援単価4時間 END AS 応援単価4時間';
            $sql .= ' ,CASE WHEN 応援残業時間 = 0 THEN NULL ELSE 応援残業時間 END AS 応援残業時間';
            $sql .= ' ,CASE WHEN 応援人件費 = 0 THEN NULL ELSE';
            $sql .= '   CASE WHEN 金額計算端数 = 0 THEN CEILING(応援人件費)';
            $sql .= '        WHEN 金額計算端数 = 1 THEN FLOOR(応援人件費)';
            $sql .= '        ELSE ROUND(応援人件費, 0) END';
            $sql .= '  END AS 応援人件費';
            $sql .= ' ,CASE WHEN 応援交通費 = 0 THEN NULL ELSE 応援交通費 END AS 応援交通費';
        }
        $sql .= ' ,時間表示方法';
        $sql .= ' ,カウント使用数';
        $sql .= ' ,ｶｳﾝﾄ1名称';
        $sql .= ' ,ｶｳﾝﾄ2名称';
        $sql .= ' ,ｶｳﾝﾄ3名称';
        $sql .= ' ,ｶｳﾝﾄ4名称';
        $sql .= ' ,ｶｳﾝﾄ5名称';
        $sql .= ' ,単価時間帯使用数';
        $sql .= ' ,単価時間帯1名称';
        $sql .= ' ,単価時間帯2名称';
        $sql .= ' ,単価時間帯3名称';
        $sql .= ' ,単価時間帯4名称';
        $sql .= ' ,人件費表示ﾌﾗｸﾞ';
        $sql .= ' ,SVB_勤怠実績一覧表.企業CD';
        $sql .= ' ,企業略称';
        $sql .= ' ,FORMAT(SVB_勤怠実績一覧表.企業CD, \'00000000\') + FORMAT(店舗CD1, \'0000\') AS 店舗PKEY';
        $sql .= ' ,部署CD';
        $sql .= ' ,部署名称';
        $sql .= ' ,社員CD';
        $sql .= ' ,表示順用表示用社員CD';
        $sql .= ' FROM SVB_勤怠実績一覧表 WITH(NOLOCK)';
        $sql .= ' LEFT JOIN M_企業 WITH(NOLOCK)';
        $sql .= ' ON M_企業.企業CD = SVB_勤怠実績一覧表.企業CD';
        $sql .= ' WHERE 作成日時 = :createDateTime';
        $sql .= ' AND AspitID = :aspitId';
        $sql .= ' AND 応援ﾌﾗｸﾞ = :ouenFlg';
        $sql .= ' AND 店舗CD1 = :tenpoCode';
        if ($this->notEmpty($bushoCode) && $bushoCode !== self::DEFAULT_ALL) {
            $sql .= ' AND 部署CD = :bushoCode';
        }
        $sql .= ' ORDER BY CASE WHEN SVB_勤怠実績一覧表.企業CD = :kigyoCode THEN 0 ELSE SVB_勤怠実績一覧表.企業CD END, 店舗CD1';
        if ($bushoUnit === self::FLG_ON) {
            $sql .= ' , 部署表示順, 部署CD';
        }
        if ($kanriKubunUnit === self::FLG_ON) {
            $sql .= ' , 管理区分CD';
        }
        $sql .= ' , 応援ﾌﾗｸﾞ, 社員区分, 表示順用表示用社員CD, 店舗CD2, 応援開始時間';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('ouenFlg', $ioKbn);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        if ($this->notEmpty($bushoCode) && $bushoCode !== self::DEFAULT_ALL) {
            $stmt->bindIntValue('bushoCode', $bushoCode);
        }
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        return $stmt->selectArrayData();
    }

    /**
     * [SVB_勤怠実績一覧表]レコード取得処理。
     * 検索条件：従業員別・警告者の明細情報を取得する。
     *
     * @param string $createDateTime          [SVB_勤怠実績一覧表].[作成日時]
     * @param string $employeeCode            [SVB_勤怠実績一覧表].[社員CD]
     * @param string $zeroDisplay             実績「0」表示
     * @param string $dakokuDateDisplay       打刻時刻年月日表示
     * @param string $tenpoCode               [SVB_勤怠実績一覧表].[店舗CD1]
     * @param string $dakokuDifferenceDisplay 打刻差異表示
     * @param string $includeAutoCreation     自動生成データ/打刻なしデータを含む
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectKintaiResultReportByEmployee(string $createDateTime, string $employeeCode, string $zeroDisplay, string $dakokuDateDisplay, string $tenpoCode, string $dakokuDifferenceDisplay, string $includeAutoCreation): array
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = '';
        $sql .= ' SELECT';
        $sql .= '  SVB_勤怠実績一覧表.年月日';
        $sql .= ' ,曜日';
        $sql .= ' ,CASE WHEN M_祝祭日.年月日 IS NOT NULL THEN 1 ELSE 曜日区分 END AS 曜日CD';
        $sql .= ' ,出勤区分';
        $sql .= ' ,出勤区分名';
        $sql .= ' ,出勤時間';
        $sql .= ' ,退勤時間';
        $sql .= ' ,休憩1開始時間';
        $sql .= ' ,休憩1終了時間';
        $sql .= ' ,休憩2開始時間';
        $sql .= ' ,休憩2終了時間';
        $sql .= ' ,休憩3開始時間';
        $sql .= ' ,休憩3終了時間';
        if ($zeroDisplay === self::FLG_ON) {
            $sql .= ' ,実労働時間';
            $sql .= ' ,単価1時間';
            $sql .= ' ,単価2時間';
            $sql .= ' ,単価3時間';
            $sql .= ' ,単価4時間';
            $sql .= ' ,休憩時間';
            $sql .= ' ,残業時間';
            $sql .= ' ,早出時間';
            $sql .= ' ,遅刻早退時間';
            $sql .= ' ,ｶｳﾝﾄ1';
            $sql .= ' ,ｶｳﾝﾄ2';
            $sql .= ' ,ｶｳﾝﾄ3';
            $sql .= ' ,ｶｳﾝﾄ4';
            $sql .= ' ,ｶｳﾝﾄ5';
            $sql .= ' ,交通費 + 応援交通費 AS 交通費';
            $sql .= ' ,CASE WHEN 金額計算端数 = 0 THEN CEILING(人件費)';
            $sql .= '       WHEN 金額計算端数 = 1 THEN FLOOR(人件費)';
            $sql .= '       ELSE ROUND(人件費, 0)';
            $sql .= '  END AS 人件費';
        } else {
            $sql .= ' ,CASE WHEN 実労働時間 = 0 THEN NULL ELSE 実労働時間 END AS 実労働時間';
            $sql .= ' ,CASE WHEN 単価1時間 = 0 THEN NULL ELSE 単価1時間 END AS 単価1時間';
            $sql .= ' ,CASE WHEN 単価2時間 = 0 THEN NULL ELSE 単価2時間 END AS 単価2時間';
            $sql .= ' ,CASE WHEN 単価3時間 = 0 THEN NULL ELSE 単価3時間 END AS 単価3時間';
            $sql .= ' ,CASE WHEN 単価4時間 = 0 THEN NULL ELSE 単価4時間 END AS 単価4時間';
            $sql .= ' ,CASE WHEN 休憩時間 = 0 THEN NULL ELSE 休憩時間 END AS 休憩時間';
            $sql .= ' ,CASE WHEN 残業時間 = 0 THEN NULL ELSE 残業時間 END AS 残業時間';
            $sql .= ' ,CASE WHEN 早出時間 = 0 THEN NULL ELSE 早出時間 END AS 早出時間';
            $sql .= ' ,CASE WHEN 遅刻早退時間 = 0 THEN NULL ELSE 遅刻早退時間 END AS 遅刻早退時間';
            $sql .= ' ,CASE WHEN ｶｳﾝﾄ1 = 0 THEN NULL ELSE ｶｳﾝﾄ1 END AS ｶｳﾝﾄ1';
            $sql .= ' ,CASE WHEN ｶｳﾝﾄ2 = 0 THEN NULL ELSE ｶｳﾝﾄ2 END AS ｶｳﾝﾄ2';
            $sql .= ' ,CASE WHEN ｶｳﾝﾄ3 = 0 THEN NULL ELSE ｶｳﾝﾄ3 END AS ｶｳﾝﾄ3';
            $sql .= ' ,CASE WHEN ｶｳﾝﾄ4 = 0 THEN NULL ELSE ｶｳﾝﾄ4 END AS ｶｳﾝﾄ4';
            $sql .= ' ,CASE WHEN ｶｳﾝﾄ5 = 0 THEN NULL ELSE ｶｳﾝﾄ5 END AS ｶｳﾝﾄ5';
            $sql .= ' ,CASE WHEN 交通費 + 応援交通費 = 0 THEN NULL ELSE 交通費 END AS 交通費';
            $sql .= ' ,CASE WHEN 人件費 = 0 THEN NULL ELSE';
            $sql .= '   CASE WHEN 金額計算端数 = 0 THEN CEILING(人件費)';
            $sql .= '        WHEN 金額計算端数 = 1 THEN FLOOR(人件費)';
            $sql .= '        ELSE ROUND(人件費, 0) END';
            $sql .= '  END AS 人件費';
        }
        $sql .= ' ,店舗CD1';
        $sql .= ' ,店舗名称1';
        if ($dakokuDateDisplay === self::FLG_ON) {
            $sql .= ' ,打刻出勤時間';
            $sql .= ' ,打刻退勤時間';
            $sql .= ' ,打刻休憩1開始時間';
            $sql .= ' ,打刻休憩1終了時間';
            $sql .= ' ,打刻休憩2開始時間';
            $sql .= ' ,打刻休憩2終了時間';
            $sql .= ' ,打刻休憩3開始時間';
            $sql .= ' ,打刻休憩3終了時間';
        } else {
            $sql .= ' ,SUBSTRING(打刻出勤時間, 12, 5) AS 打刻出勤時間';
            $sql .= ' ,SUBSTRING(打刻退勤時間, 12, 5) AS 打刻退勤時間';
            $sql .= ' ,SUBSTRING(打刻休憩1開始時間, 12, 5) AS 打刻休憩1開始時間';
            $sql .= ' ,SUBSTRING(打刻休憩1終了時間, 12, 5) AS 打刻休憩1終了時間';
            $sql .= ' ,SUBSTRING(打刻休憩2開始時間, 12, 5) AS 打刻休憩2開始時間';
            $sql .= ' ,SUBSTRING(打刻休憩2終了時間, 12, 5) AS 打刻休憩2終了時間';
            $sql .= ' ,SUBSTRING(打刻休憩3開始時間, 12, 5) AS 打刻休憩3開始時間';
            $sql .= ' ,SUBSTRING(打刻休憩3終了時間, 12, 5) AS 打刻休憩3終了時間';
        }
        $sql .= ' ,時間表示方法';
        $sql .= ' ,カウント使用数';
        $sql .= ' ,ｶｳﾝﾄ1名称';
        $sql .= ' ,ｶｳﾝﾄ2名称';
        $sql .= ' ,ｶｳﾝﾄ3名称';
        $sql .= ' ,ｶｳﾝﾄ4名称';
        $sql .= ' ,ｶｳﾝﾄ5名称';
        $sql .= ' ,単価時間帯使用数';
        $sql .= ' ,単価時間帯1名称';
        $sql .= ' ,単価時間帯2名称';
        $sql .= ' ,単価時間帯3名称';
        $sql .= ' ,単価時間帯4名称';
        $sql .= ' ,人件費表示ﾌﾗｸﾞ';
        $sql .= ' ,企業略称';
        $sql .= ' ,部署名称';
        $sql .= ' ,管理区分名称';
        $sql .= ' ,SVB_勤怠実績一覧表.企業CD';
        $sql .= ' ,社員CD';
        $sql .= ' ,FORMAT(SVB_勤怠実績一覧表.企業CD, \'00000000\') + FORMAT(店舗CD1, \'0000\') AS 店舗PKEY';
        $sql .= ' ,部署CD';
        $sql .= ' ,表示用社員CD';
        $sql .= ' ,氏名';
        $sql .= ' ,管理区分CD';
        $sql .= ' ,社員区分';
        $sql .= ' ,CASE WHEN :dakokuDifferenceDisplay_1 = 1 AND 修正ﾌﾗｸﾞ = 1 AND :includeAutoCreation_1 = 1 AND 打刻なしﾌﾗｸﾞ = 1 THEN \'★☆\'';
        $sql .= '       WHEN :dakokuDifferenceDisplay_2 = 1 AND 修正ﾌﾗｸﾞ = 1 AND :includeAutoCreation_2 = 1 AND 打刻なしﾌﾗｸﾞ = 0 THEN \'★\'';
        $sql .= '       WHEN :dakokuDifferenceDisplay_3 = 1 AND 修正ﾌﾗｸﾞ = 1 AND :includeAutoCreation_3 = 0 THEN \'★\'';
        $sql .= '       WHEN :dakokuDifferenceDisplay_4 = 1 AND 修正ﾌﾗｸﾞ = 0 AND :includeAutoCreation_4 = 1 AND 打刻なしﾌﾗｸﾞ = 1 THEN \'☆\'';
        $sql .= '       ELSE \'\' END AS 打刻差異';
        $sql .= ' ,表示順用表示用社員CD';
        $sql .= ' ,勤怠申請件数';
        $sql .= ' ,勤怠シフトアプリ使用フラグ';
        $sql .= ' FROM SVB_勤怠実績一覧表 WITH(NOLOCK)';
        $sql .= ' LEFT JOIN M_企業 WITH(NOLOCK)';
        $sql .= ' ON M_企業.企業CD = SVB_勤怠実績一覧表.企業CD';
        $sql .= ' LEFT JOIN M_祝祭日 WITH(NOLOCK)';
        $sql .= ' ON M_祝祭日.年月日 = SVB_勤怠実績一覧表.年月日';
        $sql .= ' WHERE 作成日時 = :createDateTime';
        $sql .= ' AND AspitID = :aspitId';
        $sql .= ' AND 社員CD = :employeeCode';
        if ($this->notEmpty($tenpoCode)) {
            $sql .= ' AND 店舗CD1 = :tenpoCode';
        }
        $sql .= ' ORDER BY CASE WHEN SVB_勤怠実績一覧表.企業CD = :kigyoCode THEN 0 ELSE SVB_勤怠実績一覧表.企業CD END, 店舗CD1, 表示順用表示用社員CD, SVB_勤怠実績一覧表.年月日';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('employeeCode', $employeeCode);
        if ($this->notEmpty($tenpoCode)) {
            $stmt->bindIntValue('tenpoCode', $tenpoCode);
        }
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        $stmt->bindIntValue('dakokuDifferenceDisplay_1', $dakokuDifferenceDisplay);
        $stmt->bindIntValue('dakokuDifferenceDisplay_2', $dakokuDifferenceDisplay);
        $stmt->bindIntValue('dakokuDifferenceDisplay_3', $dakokuDifferenceDisplay);
        $stmt->bindIntValue('dakokuDifferenceDisplay_4', $dakokuDifferenceDisplay);
        $stmt->bindIntValue('includeAutoCreation_1', $includeAutoCreation);
        $stmt->bindIntValue('includeAutoCreation_2', $includeAutoCreation);
        $stmt->bindIntValue('includeAutoCreation_3', $includeAutoCreation);
        $stmt->bindIntValue('includeAutoCreation_4', $includeAutoCreation);
        return $stmt->selectArrayData();
    }

    /**
     * [L_出力履歴ログ_検索条件F]レコード更新処理
     *
     * @param string $shoriId         [L_出力履歴ログ_検索条件F].[処理ID]
     * @param string $displayOrder    [L_出力履歴ログ_検索条件F].[表示順]
     * @param string $searchCondValue [L_出力履歴ログ_検索条件F].[検索条件値]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function updateKintaiResultListLogSearchCondition(string $shoriId, string $displayOrder, string $searchCondValue): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE L_出力履歴ログ_検索条件F SET
 検索条件値 = :searchCondValue
WHERE 処理ID = :shoriId
AND ProgramId = :programId
AND 表示順 = :displayOrder
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('searchCondValue', $searchCondValue);
        $stmt->bindIntValue('shoriId', $shoriId);
        $stmt->bindStrValue('programId', self::PROGRAM_ID);
        $stmt->bindIntValue('displayOrder', $displayOrder);
        //UPDATE実行
        return $stmt->executeSql();
    }
}
