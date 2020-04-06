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
 * 「タイムカード」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 18.8.16  No.17_088 勤怠大改修PJ_2次 新規作成 by 吉村み
 * @version  Rev 20.4.3   No.127  【保守】出力履歴取得時の抽出SQL不備について(help-5353派生) by 力久
 */
class Tbr180Dao extends BaseKintaiDao
{
    /** 処理ステータス */
    /** @var string 処理ステータス：処理開始 */
    const SHORI_START = '0';
    /** @var string 処理ステータス：正常終了 */
    const SHORI_SUCCESS = '100';
    /** @var string 処理ステータス：抽出データなし */
    const SHORI_NO_RECORD = '998';
    /** @var string 処理ステータス：異常終了 */
    const SHORI_ERROR = '999';

    //検索条件
    /** @var string 検索条件：実績 */
    const SEARCH_TYPE_RESULT = '1';
    /** @var string 検索条件：打刻詳細(エラー含む) */
    const SEARCH_TYPE_DAKOKU = '2';

    //日付指定
    /** @var string 日付指定：月度指定 */
    const DATE_METHOD_GETSUDO = '1';
    /** @var string 日付指定：日付範囲指定 */
    const DATE_METHOD_RANGE = '2';

    //表示対象データ
    /** @var string 表示対象データ：現在の所属の店舗で集約して表示 */
    const DISPLAY_TARGET_CURRENT = '0';
    /** @var string 表示対象データ：入力実績の店舗で表示 */
    const DISPLAY_TARGET_INPUT = '1';

    /** 実行区分 */
    /** @var string 実行区分：検索 */
    const EXEC_SEARCH = '1';
    /** @var string 実行区分：プレビュー */
    const EXEC_PREVIEW = '2';
    /** @var string 実行区分：全データ出力、選択データ出力 */
    const EXEC_OUTPUT = '3';

    /** 出力対象 */
    /** @var string 出力対象：全データ出力 */
    const OUTPUT_ALL = '1';
    /** @var string 出力対象：選択データ出力 */
    const OUTPUT_SELECTED = '2';
    /** @var string 出力対象：データ出力 */
    const OUTPUT_CURRENT = '3';

    /** 各種セレクトのデフォルト(全て) */
    const DEFAULT_ALL = '0';

    /** プログラムID */
    const PROGRAM_ID = 'tbr180';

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
     * [L_ﾀｲﾑｶｰﾄﾞ_履歴ログ]レコード取得処理。
     *
     * @param string $fcMode [L_ﾀｲﾑｶｰﾄﾞ_履歴ログ][起動元]
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectTimeCardLog(string $fcMode): array
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT
 処理ID
,作成日時
,実行ﾕｰｻﾞID
,処理ｽﾃｰﾀｽ
,処理ｽﾃｰﾀｽ名称
,ﾌｧｲﾙ名称
FROM L_ﾀｲﾑｶｰﾄﾞ_履歴ログ WITH(NOLOCK)
WHERE 作成日時 >= Replace(CONVERT(NVARCHAR, DATEADD(DAY, -3, GETDATE()), 120), '-', '/')
AND 起動元 = :fcMode_1
AND WkComCD = :wkComCd_1
AND WkBrcCD = :wkBrcCd_1
AND 実行区分 <> 1
SQL;
        if ($aspitSession->logonUserType() !== UserType::ASPIT) {
            $sql .= ' AND ComType = :comType_1';
        }
        $sql .= ' ORDER BY 作成日時 DESC';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('fcMode_1', $fcMode);
        $stmt->bindIntValue('wkComCd_1', $aspitSession->workComCode());
        $stmt->bindIntValue('wkBrcCd_1', $aspitSession->workBrcCode());
        if ($aspitSession->logonUserType() !== UserType::ASPIT) {
            $stmt->bindIntValue('comType_1', $aspitSession->logonUserType());
        }

        return $stmt->selectArrayData();
    }

    /**
     * [L_出力履歴ログ_検索条件F]レコード取得処理。
     *
     * @param string $fcMode [L_ﾀｲﾑｶｰﾄﾞ_履歴ログ][起動元]
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectTimeCardLogCondition(string $fcMode): array
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
 SELECT 履歴ログ_条件.処理ID
       , 履歴ログ_条件.検索条件名
       , 履歴ログ_条件.検索条件値
   FROM L_出力履歴ログ_検索条件F AS 履歴ログ_条件 WITH(NOLOCK)
  WHERE EXISTS (SELECT * 
                  FROM L_ﾀｲﾑｶｰﾄﾞ_履歴ログ AS 履歴ログ_基本 WITH(NOLOCK)
                 WHERE 履歴ログ_基本.処理ID    = 履歴ログ_条件.処理ID
                   AND 履歴ログ_基本.作成日時 >= Replace(CONVERT(NVARCHAR, DATEADD(DAY, -3, GETDATE()), 120), '-', '/')
                   AND 履歴ログ_基本.起動元    = :fcMode_1
                   AND 履歴ログ_基本.WkComCD   = :wkComCd_1
                   AND 履歴ログ_基本.WkBrcCD   = :wkBrcCd_1
                   AND 履歴ログ_基本.ComType   = :comType_1
                   AND 履歴ログ_基本.実行区分 <> 1
               )
    AND 履歴ログ_条件.ProgramId = :programId_1
 ORDER BY 履歴ログ_条件.作成日時 DESC
         , 履歴ログ_条件.表示順
SQL;

        //管理者ログオンの場合、全ログオンでの情報を取得する
        if ($aspitSession->logonUserType() === UserType::ASPIT) {
            $search = 'AND 履歴ログ_基本.ComType   = :comType_1';
            $sql = str_replace($search, '', $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('fcMode_1', $fcMode);
        $stmt->bindIntValue('wkComCd_1', $aspitSession->workComCode());
        $stmt->bindIntValue('wkBrcCd_1', $aspitSession->workBrcCode());
        if ($aspitSession->logonUserType() !== UserType::ASPIT) {
            $stmt->bindIntValue('comType_1', $aspitSession->logonUserType());
        }
        $stmt->bindStrValue('programId_1', self::PROGRAM_ID);

        return $stmt->selectArrayData();
    }

    /**
     * [SVB_ﾀｲﾑｶｰﾄﾞ_検索条件]登録処理。
     * 検索条件をワークテーブルに登録する。
     *
     * @param array $criteria     検索条件
     * @param array $tenpoPkeyAll 全店舗のPKEY
     * @return void
     * @throws AspitException DBエラー発生時
     */
    public function registerTimeCardSearchCondition(array $criteria, array $tenpoPkeyAll)
    {
        $aspitSession = $this->getAspitSession();

        //[SVB_ﾀｲﾑｶｰﾄﾞ_検索条件]事前削除
        $this->logger->debug('Tbr180Dao->deleteTimeCardSearchCondition：[SVB_ﾀｲﾑｶｰﾄﾞ_検索条件]事前削除');
        $this->deleteTimeCardSearchCondition($criteria['createDateTime']);

        //[SVB_ﾀｲﾑｶｰﾄﾞ_検索条件]登録
        $this->logger->debug('Tbr180Dao->insertTimeCardSearchCondition：[SVB_ﾀｲﾑｶｰﾄﾞ_検索条件]登録');
        $this->insertTimeCardSearchCondition($criteria);

        //[W_抽出条件_選択店舗]事前削除
        $this->logger->debug('Tbr180Dao->deleteSearchConditionForTenpo：[W_抽出条件_選択店舗]事前削除');
        $this->deleteSearchConditionForTenpo($criteria['createDateTime']);

        //[W_抽出条件_選択店舗]登録
        $this->logger->debug('Tbr180Dao->insertSearchConditionForTenpo：[W_抽出条件_選択店舗]登録');
        if ($criteria['isTenpo'] !== '1') {
            if ($criteria['tenpo'] === self::DEFAULT_ALL) {
                //「全ての店舗」の場合は、全店舗を登録する。
                foreach ($tenpoPkeyAll as $row) {
                    $this->insertSearchConditionForTenpo($criteria['createDateTime'], substr($row, 0, 8), substr($row, 8, 4));
                }
            } else {
                $this->insertSearchConditionForTenpo($criteria['createDateTime'], substr($criteria['tenpo'], 0, 8), substr($criteria['tenpo'], 8, 4));
            }
        } else {
            $this->insertSearchConditionForTenpo($criteria['createDateTime'], $aspitSession->workComCode(), $aspitSession->workBrcCode());
        }

        if ($criteria['busho'][0] !== self::DEFAULT_ALL) {
            //[W_抽出条件_選択部署]事前削除
            $this->logger->debug('Tbr180Dao->deleteSearchConditionForBusho：[W_抽出条件_選択部署]事前削除');
            $this->deleteSearchConditionForBusho($criteria['createDateTime']);

            //[W_抽出条件_選択部署]登録
            $this->logger->debug('Tbr180Dao->insertSearchConditionForBusho：[W_抽出条件_選択部署]登録');
            foreach ($criteria['busho'] as $key => $row) {
                $this->insertSearchConditionForBusho($criteria['createDateTime'], substr($row, 0, 8), substr($row, 8, 4));
            }
        }

        if ($criteria['kanriKubunConditions'] === '0' && $criteria['kanriKubun'][0] !== self::DEFAULT_ALL) {
            //[W_抽出条件_選択管理区分]事前削除
            $this->logger->debug('Tbr180Dao->deleteSearchConditionForKanriKubun：[W_抽出条件_選択管理区分]事前削除');
            $this->deleteSearchConditionForKanriKubun($criteria['createDateTime']);

            //[W_抽出条件_選択管理区分]登録
            $this->logger->debug('Tbr180Dao->insertSearchConditionForKanriKubun：[W_抽出条件_選択管理区分]登録');
            foreach ($criteria['kanriKubun'] as $key => $row) {
                $this->insertSearchConditionForKanriKubun($criteria['createDateTime'], substr($row, 0, 8), substr($row, 8, 2));
            }
        }
    }

    /**
     * [SVB_ﾀｲﾑｶｰﾄﾞ_検索条件]レコード削除処理。
     *
     * @param string $createDateTime [SVB_ﾀｲﾑｶｰﾄﾞ_検索条件].[作成日時]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function deleteTimeCardSearchCondition(string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[SVB_ﾀｲﾑｶｰﾄﾞ_検索条件]
WHERE [dbo].[SVB_ﾀｲﾑｶｰﾄﾞ_検索条件].[作成日時] = :createDateTime_1
AND [dbo].[SVB_ﾀｲﾑｶｰﾄﾞ_検索条件].[AspitID] = :aspitId_1
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime_1', $createDateTime);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());

        //DELETE実行
        return $stmt->executeSql();
    }

    /**
     * [SVB_ﾀｲﾑｶｰﾄﾞ_検索条件]レコード登録処理。
     *
     * @param array $criteria   検索条件
     *                          [
     *                          'createDateTime'          =>'作成日時',
     *                          'fcMode'                  =>'起動元',
     *                          'searchType'              =>'検索条件',
     *                          'dateMethod'              =>'日付指定',
     *                          'targetGetsudo'           =>'月度',
     *                          'targetDateFrom'          =>'日付From',
     *                          'targetDateTo'            =>'日付To',
     *                          'kigyo'                   =>'企業CD',
     *                          'kanriKubunConditions'    =>'管理区分条件',
     *                          'kanriKubun1'             =>'管理区分1',
     *                          'kanriKubun2'             =>'管理区分2',
     *                          'kanriKubun3'             =>'管理区分3',
     *                          'shainKubun'              =>'従業員区分',
     *                          'employeeCode'            =>'表示用社員CD',
     *                          'displayTargetData'       =>'表示対象データ',
     *                          ]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function insertTimeCardSearchCondition(array $criteria): int
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
INSERT INTO SVB_ﾀｲﾑｶｰﾄﾞ_検索条件
(作成日時
,AspitID
,起動元
,WkComType
,WkComCD
,WkBrcCD
,検索条件
,日付指定
,月度
,日付From
,日付To
,企業CD
,管理区分条件
,管理区分1
,管理区分2
,管理区分3
,従業員区分
,表示用社員CD
,表示対象データ
)
 VALUES 
(:createDateTime
,:aspitId
,:fcMode
,:wkComType
,:wkComCd
,:wkBrcCd
,:searchType
,:dateMethod
,:targetGetsudo
,:targetDateFrom
,:targetDateTo
,:kigyo
,:kanriKubunConditions
,:kanriKubun1
,:kanriKubun2
,:kanriKubun3
,:shainKubun
,:employeeCode
,:displayTargetData
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $criteria['createDateTime']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('fcMode', $criteria['fcMode']);
        $stmt->bindIntValue('wkComType', $aspitSession->workUserType());
        $stmt->bindIntValue('wkComCd', $aspitSession->workComCode());
        $stmt->bindIntValue('wkBrcCd', $aspitSession->workBrcCode());
        $stmt->bindIntValue('searchType', $criteria['searchType']);
        $stmt->bindIntValue('dateMethod', $criteria['dateMethod']);
        if ($criteria['dateMethod'] === self::DATE_METHOD_GETSUDO) {
            $stmt->bindStrValue('targetGetsudo', $criteria['targetGetsudo']);
        } else {
            $stmt->bindStrValue('targetGetsudo', '');
        }
        if ($criteria['searchType'] === self::SEARCH_TYPE_RESULT) {
            if ($criteria['dateMethod'] === self::DATE_METHOD_RANGE) {
                $stmt->bindStrValue('targetDateFrom', $criteria['targetDateFrom']);
            } else {
                $stmt->bindStrValue('targetDateFrom', '');
            }
        } else {
            $stmt->bindStrValue('targetDateFrom', $criteria['targetDate']);
        }
        if ($criteria['searchType'] === self::SEARCH_TYPE_RESULT && $criteria['dateMethod'] === self::DATE_METHOD_RANGE) {
            $stmt->bindStrValue('targetDateTo', $criteria['targetDateTo']);
        } else {
            $stmt->bindStrValue('targetDateTo', '');
        }
        $stmt->bindIntValue('kigyo', $criteria['kigyo']);
        $stmt->bindIntValue('kanriKubunConditions', $criteria['kanriKubunConditions']);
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
        $stmt->bindIntValue('shainKubun', $criteria['shainKubun']);
        if ($this->notEmpty($criteria['employeeCode'])) {
            $stmt->bindIntValue('employeeCode', $criteria['employeeCode']);
        } else {
            $stmt->bindIntValue('employeeCode', '0');
        }
        $stmt->bindIntValue('displayTargetData', $criteria['displayTargetData']);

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
    private function deleteSearchConditionForTenpo(string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[W_抽出条件_選択店舗]
WHERE [dbo].[W_抽出条件_選択店舗].[作成日時] = :createDateTime
AND [dbo].[W_抽出条件_選択店舗].[AspitID] = :aspitId
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());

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
    private function insertSearchConditionForTenpo(string $createDateTime, string $kigyoCode, string $tenpoCode): int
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
(:createDateTime
,:aspitId
,:kigyoCode
,:tenpoCode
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
     * @throws AspitException DBエラー発生時
     */
    private function deleteSearchConditionForBusho(string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[W_抽出条件_選択部署]
WHERE [dbo].[W_抽出条件_選択部署].[作成日時] = :createDateTime
AND [dbo].[W_抽出条件_選択部署].[AspitID] = :aspitId
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());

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
    private function insertSearchConditionForBusho(string $createDateTime, string $kigyoCode, string $bushoCode): int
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
(:createDateTime
,:aspitId
,:kigyoCode
,:bushoCode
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
     * [W_抽出条件_選択管理区分]レコード削除処理。
     *
     * @param string $createDateTime [W_抽出条件_選択管理区分].[作成日時]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function deleteSearchConditionForKanriKubun(string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[W_抽出条件_選択管理区分]
WHERE [dbo].[W_抽出条件_選択管理区分].[作成日時] = :createDateTime
AND [dbo].[W_抽出条件_選択管理区分].[AspitID] = :aspitId
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());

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
    private function insertSearchConditionForKanriKubun(string $createDateTime, string $kigyoCode, string $kanriKubun): int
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
(:createDateTime
,:aspitId
,:kigyoCode
,:kanriKubun
)
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('kanriKubun', $kanriKubun);

        //INSERT実行
        return $stmt->executeSql();
    }

    /**
     * [L_ﾀｲﾑｶｰﾄﾞ_履歴ログ]登録処理。
     * 出力履歴表示用のログ情報を登録する。
     *
     * @param array  $criteria  検索条件
     * @param string $execKubun 実行区分(1:検索、2:プレビュー、3:全データ出力、選択データ出力)
     * @return string 処理ID
     * @throws AspitException DBエラー発生時
     */
    public function registerTimeCardLog(array $criteria, string $execKubun): string
    {
        $searchCondValue = '';

        //[L_ﾀｲﾑｶｰﾄﾞ_履歴ログ]登録
        $this->logger->debug('Tbr180Dao->insertTimeCardLog：[L_ﾀｲﾑｶｰﾄﾞ_履歴ログ]登録');
        $shoriId = $this->insertTimeCardLog($criteria, $execKubun);

        //「選択データ出力」の場合は[検索企業CD]などを登録する
        if ($execKubun === self::EXEC_OUTPUT && $criteria['outputReport'] === self::OUTPUT_SELECTED) {
            //[L_ﾀｲﾑｶｰﾄﾞ_履歴ログ]更新
            $this->logger->debug('Tbr180Dao->updateTimeCardLog：[L_ﾀｲﾑｶｰﾄﾞ_履歴ログ]更新');
            $this->updateTimeCardLog($criteria, $shoriId);
        }

        //[L_出力履歴ログ_検索条件F]登録
        $this->logger->debug('Tbr180Dao->insertOutputLogSearchCondition：[L_出力履歴ログ_検索条件F]登録');

        //検索条件
        $searchCondName = '検索条件';
        switch ($criteria['searchType']) {
            case self::SEARCH_TYPE_RESULT:
                $searchCondValue = '実績';
                break;
            case self::SEARCH_TYPE_DAKOKU:
                $searchCondValue = '打刻詳細(エラー含む)';
                break;
        }
        $this->insertOutputLogSearchCondition($shoriId, '1', $searchCondName, $searchCondValue, $criteria['createDateTime']);

        //日付指定
        if ($criteria['searchType'] === self::SEARCH_TYPE_RESULT) {
            $searchCondName = '日付指定';
            switch ($criteria['dateMethod']) {
                case self::DATE_METHOD_GETSUDO:
                    $searchCondValue = '月度指定';
                    break;
                case self::DATE_METHOD_RANGE:
                    $searchCondValue = '日付範囲指定';
                    break;
            }
            $this->insertOutputLogSearchCondition($shoriId, '2', $searchCondName, $searchCondValue, $criteria['createDateTime']);
        }

        //対象期間 or 年月日
        if ($criteria['searchType'] === self::SEARCH_TYPE_RESULT) {
            $searchCondName = '対象期間';
            switch ($criteria['dateMethod']) {
                case self::DATE_METHOD_GETSUDO:
                    $searchCondValue = $criteria['targetGetsudo_Y'] . "年" .
                        $criteria['targetGetsudo_M'] . "月度";
                    break;
                case self::DATE_METHOD_RANGE:
                    $searchCondValue = $criteria['targetDateFrom_Y'] . "年" .
                        $criteria['targetDateFrom_M'] . "月" .
                        $criteria['targetDateFrom_D'] . "日 ～ " .
                        $criteria['targetDateTo_Y'] . "年" .
                        $criteria['targetDateTo_M'] . "月" .
                        $criteria['targetDateTo_D'] . "日";
                    break;
            }
        } else {
            $searchCondName = '年月日';
            $searchCondValue = $criteria['targetDate_Y'] . "年" .
                $criteria['targetDate_M'] . "月" .
                $criteria['targetDate_D'] . "日";
        }
        $this->insertOutputLogSearchCondition($shoriId, '3', $searchCondName, $searchCondValue, $criteria['createDateTime']);

        //企業名
        if ($criteria['fcMode'] === FcMode::FC_SEE || $criteria['fcMode'] === FcMode::FC_SER) {
            $searchCondName = '企業名';
            $searchCondValue = $criteria['hidSelectedKigyoName'];
            $this->insertOutputLogSearchCondition($shoriId, '4', $searchCondName, $searchCondValue, $criteria['createDateTime']);
        }

        //店舗名
        if ($criteria['isTenpo'] !== '1') {
            $searchCondName = '店舗名';
            $searchCondValue = $criteria['hidSelectedTenpoName'];
            $this->insertOutputLogSearchCondition($shoriId, '5', $searchCondName, $searchCondValue, $criteria['createDateTime']);
        }

        //部署名
        $searchCondName = '部署名';
        $searchCondValue = $criteria['hidSelectedBushoName'];
        $this->insertOutputLogSearchCondition($shoriId, '6', $searchCondName, $searchCondValue, $criteria['createDateTime']);

        //管理区分条件
        $searchCondName = '管理区分条件';
        if ($criteria['kanriKubunConditions'] === '0') {
            $searchCondValue = 'OR';
        } else {
            $searchCondValue = 'AND';
        }
        $this->insertOutputLogSearchCondition($shoriId, '7', $searchCondName, $searchCondValue, $criteria['createDateTime']);

        //管理区分名
        $searchCondName = '管理区分名';
        $searchCondValue = $criteria['hidSelectedKanriKubunName'];
        $this->insertOutputLogSearchCondition($shoriId, '8', $searchCondName, $searchCondValue, $criteria['createDateTime']);

        //従業員区分
        $searchCondName = '従業員区分';
        switch ($criteria['shainKubun']) {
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
        $this->insertOutputLogSearchCondition($shoriId, '9', $searchCondName, $searchCondValue, $criteria['createDateTime']);

        //従業員
        $searchCondName = '従業員';
        if ($this->notEmpty($criteria['employeeCode'])) {
            $searchCondValue = $criteria['employeeCode'] . '　' . $criteria['hidSelectedEmployeeName'];
        } else {
            $searchCondValue = '指定なし';
        }
        $this->insertOutputLogSearchCondition($shoriId, '10', $searchCondName, $searchCondValue, $criteria['createDateTime']);

        //表示対象データ
        if ($criteria['searchType'] === self::SEARCH_TYPE_RESULT) {
            $searchCondName = '表示対象データ';
            switch ($criteria['displayTargetData']) {
                case self::DISPLAY_TARGET_CURRENT:
                    $searchCondValue = '現在の所属の店舗で集約して表示';
                    break;
                case self::DISPLAY_TARGET_INPUT:
                    $searchCondValue = '入力実績の店舗で表示';
                    break;
            }
            $this->insertOutputLogSearchCondition($shoriId, '12', $searchCondName, $searchCondValue, $criteria['createDateTime']);
        }

        //「選択データ出力」の場合は企業名などを更新する
        if ($execKubun === self::EXEC_OUTPUT && $criteria['outputReport'] === self::OUTPUT_SELECTED) {
            //企業名
            if ($criteria['fcMode'] === FcMode::FC_SEE || $criteria['fcMode'] === FcMode::FC_SER) {
                $this->updateKintaiResultListLogSearchCondition($shoriId, '4', $criteria['hidHeaderKigyoName']);
            }
            //店舗名
            $this->updateKintaiResultListLogSearchCondition($shoriId, '5', $criteria['headerTenpoName']);
            //部署名
            $this->updateKintaiResultListLogSearchCondition($shoriId, '6', $criteria['headerBushoName']);
            //従業員
            $this->updateKintaiResultListLogSearchCondition($shoriId, '10', $criteria['headerEmployeeName']);
        }

        return $shoriId;
    }

    /**
     * [L_ﾀｲﾑｶｰﾄﾞ_履歴ログ]レコード登録処理。
     *
     * @param array  $criteria  検索条件
     *                          [
     *                          'createDateTime'     =>'作成日時',
     *                          'fcMode'             =>'FCモード',
     *                          ]
     * @param string $execKubun [L_ﾀｲﾑｶｰﾄﾞ_履歴ログ].[実行区分]
     * @return string 処理ID
     * @throws AspitException DBエラー発生時
     */
    private function insertTimeCardLog(array $criteria, string $execKubun): string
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
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        $stmt->bindStrValue('userId', $aspitSession->logonUserId());
        $stmt->bindStrValue('programId', self::PROGRAM_ID);

        try {
            $array = $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //該当レコードなしの場合は空の配列を返す
            $array = array();
        }

        //SQL構築
        if ($execKubun !== self::EXEC_SEARCH && $array) {
            $sql = <<<SQL
INSERT INTO L_ﾀｲﾑｶｰﾄﾞ_履歴ログ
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
,'TBR180'
,:userId
,:fcMode
,:comType
,:wkComType
,:wkComCd
,:wkBrcCd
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
INSERT INTO L_ﾀｲﾑｶｰﾄﾞ_履歴ログ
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
,'TBR180'
,:userId
,:fcMode
,:comType
,:wkComType
,:wkComCd
,:wkBrcCd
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
        $stmt->bindIntValue('fcMode', $criteria['fcMode']);
        $stmt->bindIntValue('comType', $aspitSession->logonUserType());
        $stmt->bindIntValue('wkComType', $aspitSession->workUserType());
        $stmt->bindIntValue('wkComCd', $aspitSession->workComCode());
        $stmt->bindIntValue('wkBrcCd', $aspitSession->workBrcCode());
        $stmt->bindIntValue('execKubun', $execKubun);
        if ($execKubun !== self::EXEC_SEARCH && $array) {
            $stmt->bindIntValue('outputPageNumber', $array['出力形式_ページ番号']);
            $stmt->bindIntValue('outputDate', $array['出力形式_日付']);
            $stmt->bindIntValue('outputTime', $array['出力形式_時刻']);
        }

        //INSERT実行
        $stmt->executeSql();

        //処理ID返却
        return $this->conn->lastInsertId();
    }

    /**
     * [L_ﾀｲﾑｶｰﾄﾞ_履歴ログ]レコード更新処理。
     *
     * @param array  $criteria  検索条件
     *                          [
     *                          'meisaiTenpoList' =>'ヘッダ(選択)店舗CD',
     *                          'meisaiBushoCode' =>'ヘッダ(選択)部署CD',
     *                          'meisaiShainList' =>'ヘッダ(選択)表示用社員CD',
     *                          ]
     * @param string $shoriId   [L_ﾀｲﾑｶｰﾄﾞ_履歴ログ].[処理ID]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function updateTimeCardLog(array $criteria, string $shoriId): int
    {
        $sql = <<<SQL
UPDATE L_ﾀｲﾑｶｰﾄﾞ_履歴ログ SET
 検索企業CD = :searchKigyoCode_1
,検索店舗CD = :searchTenpoCode
,検索部署CD = :searchBushoCode
,検索表示用社員CD = (SELECT 表示用社員CD FROM M_社員 WHERE 企業CD = :searchKigyoCode_2 AND 社員CD = :searchEmployeeCode)
WHERE 処理ID = :shoriId
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        if (array_key_exists('meisaiTenpoList', $criteria)) {
            $stmt->bindIntValue('searchKigyoCode_1', substr($criteria['meisaiTenpoList'], 0, 8));
            $stmt->bindIntValue('searchKigyoCode_2', substr($criteria['meisaiTenpoList'], 0, 8));
            $stmt->bindIntValue('searchTenpoCode', substr($criteria['meisaiTenpoList'], 8, 5));
        } else {
            $stmt->bindIntValue('searchKigyoCode_1', $this->getAspitSession()->workComCode());
            $stmt->bindIntValue('searchKigyoCode_2', $this->getAspitSession()->workComCode());
            $stmt->bindIntValue('searchTenpoCode', $this->getAspitSession()->workBrcCode());
        }
        $stmt->bindIntValue('searchBushoCode', $criteria['meisaiBushoCode']);
        $stmt->bindIntValue('searchEmployeeCode', $criteria['meisaiShainList']);
        $stmt->bindIntValue('shoriId', $shoriId);

        //UPDATE実行
        return $stmt->executeSql();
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
    private function insertOutputLogSearchCondition(string $shoriId, string $displayOrder, string $searchCondName, string $searchCondValue, string $createDateTime): int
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

    /**
     * [L_ﾀｲﾑｶｰﾄﾞ_履歴ログ]レコード取得処理。
     *
     * @param string $shoriId [L_ﾀｲﾑｶｰﾄﾞ_履歴ログ].[処理ID]
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectTimeCardLogForCheckStatus(string $shoriId): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 処理ｽﾃｰﾀｽ
,ﾌｧｲﾙ名称
FROM L_ﾀｲﾑｶｰﾄﾞ_履歴ログ WITH(NOLOCK)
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
    public function selectEmployeeMaster(string $kigyoCode, string $employeeCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 氏名
,社員区分
FROM M_社員 WITH(NOLOCK)
WHERE 企業CD = :kigyoCode
AND 表示用社員CD = :employeeCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('employeeCode', $employeeCode);

        try {
            $array = $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //該当レコードなしの場合は空の配列を返す
            $array = array();
        }
        return $array;
    }

    /**
     * 明細ヘッダの店舗リスト取得処理。
     *
     * @param string $searchType     検索条件
     * @param string $createDateTime 作成日時
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectMeisaiTenpoList(string $searchType, string $createDateTime): array
    {
        //SQL構築
        $sql = "  SELECT";
        $sql .= "   RIGHT('00000000' + CONVERT(Varchar, 企業CD), 8) + RIGHT('0000' + CONVERT(Varchar, 店舗CD), 5) AS 店舗CD";
        $sql .= "   ,店舗名称";
        switch ($searchType) {
            case self::SEARCH_TYPE_RESULT:
                //検索条件：実績
                $sql .= " FROM SVB_ﾀｲﾑｶｰﾄﾞ実績 WITH(NOLOCK)";
                break;
            case self::SEARCH_TYPE_DAKOKU:
                //検索条件：打刻詳細(エラー含む)
                $sql .= " FROM SVB_ﾀｲﾑｶｰﾄﾞ打刻詳細 WITH(NOLOCK)";
                break;
        }
        $sql .= " WHERE";
        $sql .= "   AspitID = :aspitId";
        $sql .= "   AND 作成日時 = :createDateTime";
        $sql .= " GROUP BY";
        $sql .= "   企業CD, 店舗CD, 店舗名称";
        $sql .= " ORDER BY";
        $sql .= "   CASE WHEN 企業CD = :kigyoCode THEN 0 ELSE 企業CD END";

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());

        return $stmt->selectKeyValueData();
    }

    /**
     * 明細ヘッダの社員リスト取得処理。
     *
     * @param string $searchType     検索条件
     * @param string $createDateTime 作成日時
     * @param string $kigyoCode      企業CD
     * @param string $tenpoCode      店舗CD
     * @param string $fcmode         FCモード
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectMeisaiShainList(string $searchType, string $createDateTime, string $kigyoCode, string $tenpoCode, string $fcmode): array
    {
        //SQL構築
        $sql = "  SELECT";
        $sql .= "   企業CD";
        $sql .= "   ,店舗CD";
        $sql .= "   ,社員CD";
        $sql .= "   ,氏名";
        switch ($searchType) {
            case self::SEARCH_TYPE_RESULT:
                //検索条件：実績
                $sql .= " FROM SVB_ﾀｲﾑｶｰﾄﾞ実績 WITH(NOLOCK)";
                break;
            case self::SEARCH_TYPE_DAKOKU:
                //検索条件：打刻詳細(エラー含む)
                $sql .= " FROM SVB_ﾀｲﾑｶｰﾄﾞ打刻詳細 WITH(NOLOCK)";
                break;
        }
        $sql .= " WHERE";
        $sql .= "   AspitID = :aspitId";
        $sql .= "   AND 作成日時 = :createDateTime";
        $sql .= "   AND 企業CD = :kigyoCode_1";
        $sql .= "   AND 店舗CD = :tenpoCode";
        $sql .= " GROUP BY";
        $sql .= "   企業CD, 店舗CD, 社員CD, 表示用社員CD, 氏名";
        $sql .= " ORDER BY";
        if ($fcmode === FcMode::FC_SER) {
            $sql .= "   CASE WHEN 企業CD = :kigyoCode_2 THEN 0 ELSE 企業CD END, 店舗CD, 表示用社員CD";
        } else {
            $sql .= "   企業CD, 店舗CD, 表示用社員CD";
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
        if ($fcmode === FcMode::FC_SER) {
            $stmt->bindIntValue('kigyoCode_2', $this->getAspitSession()->workComCode());
        }
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        return $stmt->selectArrayData();
    }

    /**
     * 明細出力データの取得処理（実績）。
     *
     * @param string $createDateTime 作成日時
     * @param string $kigyoCode      企業CD
     * @param string $tenpoCode      店舗CD
     * @param string $employeeCode   社員CD
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectMeisaiDataResult(string $createDateTime, string $kigyoCode, string $tenpoCode, string $employeeCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  企業CD
  , 企業CDL
  , 企業名称L
  , ISNULL(企業名称R, '') AS 企業名称R
  , 表示用社員CD
  , 氏名
  , 月度
  , 期間
  , 店舗名称
  , 部署CD
  , 部署名称
  , SVB_ﾀｲﾑｶｰﾄﾞ実績.年月日
  , 曜日
  , 出勤区分名
  , 打刻出勤時間
  , 打刻退勤時間
  , 打刻休憩1開始時間
  , 打刻休憩1終了時間
  , 打刻休憩2開始時間
  , 打刻休憩2終了時間
  , 打刻休憩3開始時間
  , 打刻休憩3終了時間
  , CASE WHEN 企業CD = :kigyoCode_1 THEN 0 ELSE 企業CD END AS SORT企業CD 
  , CASE WHEN CASE WHEN M_祝祭日.年月日 IS NOT NULL THEN 1 ELSE 曜日区分 END = 1 THEN 'holiday'
    ELSE CASE WHEN CASE WHEN M_祝祭日.年月日 IS NOT NULL THEN 1 ELSE 曜日区分 END = 7 THEN 'saturday' 
          ELSE '' END
    END AS 表示用曜日クラス名
FROM
  SVB_ﾀｲﾑｶｰﾄﾞ実績 WITH(NOLOCK)
  LEFT JOIN M_祝祭日 WITH(NOLOCK)
    ON SVB_ﾀｲﾑｶｰﾄﾞ実績.年月日 = M_祝祭日.年月日 
WHERE
  SVB_ﾀｲﾑｶｰﾄﾞ実績.作成日時 = :createDateTime_1
  AND SVB_ﾀｲﾑｶｰﾄﾞ実績.AspitID = :aspitId_1
  AND SVB_ﾀｲﾑｶｰﾄﾞ実績.企業CD = :kigyoCode_2 
  AND SVB_ﾀｲﾑｶｰﾄﾞ実績.店舗CD = :tenpoCode_1 
  AND SVB_ﾀｲﾑｶｰﾄﾞ実績.社員CD = :employeeCode_1 
ORDER BY
  SORT企業CD
  , SVB_ﾀｲﾑｶｰﾄﾞ実績.店舗CD
  , SVB_ﾀｲﾑｶｰﾄﾞ実績.表示用社員CD
  , SVB_ﾀｲﾑｶｰﾄﾞ実績.年月日
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime_1', $createDateTime);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
        $stmt->bindIntValue('kigyoCode_2', $kigyoCode);
        $stmt->bindIntValue('tenpoCode_1', $tenpoCode);
        $stmt->bindIntValue('employeeCode_1', $employeeCode);

        return $stmt->selectArrayData();
    }

    /**
     * 明細出力データの取得処理（打刻詳細(エラー含む)）。
     *
     * @param string $createDateTime 作成日時
     * @param string $kigyoCode      企業CD
     * @param string $tenpoCode      店舗CD
     * @param string $employeeCode   社員CD
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectMeisaiDataDakoku(string $createDateTime, string $kigyoCode, string $tenpoCode, string $employeeCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  企業CD
  , 企業CDL
  , 企業名称L
  , ISNULL(企業名称R, '') AS 企業名称R
  , 表示用社員CD
  , 氏名
  , 店舗名称
  , 部署CD
  , 部署名称
  , 年月日
  , 入力店舗CD
  , 入力店舗名称
  , 打刻日時
  , 打刻区分名称
  , CASE WHEN 企業CD = :kigyoCode_1 THEN 0 ELSE 企業CD END AS SORT企業CD 
FROM
  SVB_ﾀｲﾑｶｰﾄﾞ打刻詳細 WITH(NOLOCK)
WHERE
  作成日時 = :createDateTime_1
  AND AspitID = :aspitId_1
  AND 企業CD = :kigyoCode_2 
  AND 店舗CD = :tenpoCode_1 
  AND 社員CD = :employeeCode_1 
ORDER BY
  SORT企業CD
  , 店舗CD
  , 表示用社員CD
  , 年月日
  , 打刻日時
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime_1', $createDateTime);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
        $stmt->bindIntValue('kigyoCode_2', $kigyoCode);
        $stmt->bindIntValue('tenpoCode_1', $tenpoCode);
        $stmt->bindIntValue('employeeCode_1', $employeeCode);

        return $stmt->selectArrayData();
    }

    /**
     * [SVB_ﾀｲﾑｶｰﾄﾞ実績]取得処理。
     * 企業、店舗、社員で集約した一覧を取得する。
     *
     * @param string $searchType     検索条件
     * @param string $createDateTime 作成日時
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectTimeCardResultInfo(string $searchType, string $createDateTime): array
    {
        //SQL構築
        $sql = '  SELECT * FROM';
        $sql .= ' (SELECT DISTINCT';
        $sql .= '   企業CD';
        $sql .= '  ,店舗CD';
        $sql .= '  ,社員CD';
        $sql .= '  ,表示用社員CD';
        switch ($searchType) {
            case self::SEARCH_TYPE_RESULT:
                //検索条件：実績
                $sql .= '  FROM SVB_ﾀｲﾑｶｰﾄﾞ実績 WITH(NOLOCK)';
                break;
            case self::SEARCH_TYPE_DAKOKU:
                //検索条件：打刻詳細(エラー含む)
                $sql .= '  FROM SVB_ﾀｲﾑｶｰﾄﾞ打刻詳細 WITH(NOLOCK)';
                break;
        }
        $sql .= '  WHERE 作成日時 = :createDateTime';
        $sql .= '  AND AspitID = :aspitId) AS TMP';
        $sql .= ' ORDER BY CASE WHEN 企業CD = :kigyoCode THEN 0 ELSE 企業CD END, 店舗CD, 表示用社員CD';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());

        return $stmt->selectArrayData();
    }

    /**
     * [M_企業]取得処理。
     *
     * @param string $kigyoCode 企業CD
     * @return string
     * @throws AspitException DBエラー発生時
     */
    public function selectKigyoName(string $kigyoCode): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 企業略称
FROM M_企業 WITH(NOLOCK)
WHERE 企業CD = :kigyoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);

        return $stmt->selectFirstData();
    }

}
