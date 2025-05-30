<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Kintai\Dao;

//インポート
use App\Common\Dao\AspitStatement;
use App\Common\Dao\Food\Kintai\BaseKintaiDao;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;

/**
 * 「研修者一覧」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 18.8.22  No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村み
 *            Rev 18.11.1  No.17_088 勤怠大改修PJ_2次（s-682） by 川村
 *            Rev 20.5.27  No.112  テストデータ作成自動化 by 力久
 * @version  Rev 25.5.20  V2A9-1176 研修者一覧の検索条件追加改修（s-1397） by 松本
 */
class Tbr310Dao extends BaseKintaiDao
{
    /** プログラムID */
    const PROGRAM_ID = 'tbr310';

    /** 処理区分  */
    /** 検索 */
    const SHORI_KUBUN_SEARCH = '1';
    /** プレビュー */
    const SHORI_KUBUN_PREVIEW = '2';
    /** 研修完了処理対象者一覧出力 */
    const SHORI_KUBUN_OUTPUT = '3';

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
     * [M_社員]レコード取得処理。
     *
     * @param string $kigyoCode    [M_社員].[企業CD]
     * @param string $employeeCode [M_社員].[表示用社員CD]
     * @return string
     * @throws AspitException DBエラー発生時
     */
    public function selectEmployeeInfo(string $kigyoCode, string $employeeCode): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 氏名
FROM M_社員 WITH(NOLOCK)
WHERE 企業CD = :kigyoCode
AND 表示用社員CD = :employeeCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('employeeCode', $employeeCode);

        try {
            $result = $stmt->selectFirstRow();
            return $result['氏名'];
        } catch (AspitException $e) {
            return '';
        }
    }

    /**
     * 検索条件をワークテーブルから削除、登録する。
     *
     * @param array $criteria 検索条件
     * @return void
     * @throws AspitException DBエラー発生時
     */
    public function registerTraineeResultListSearchCondition(array $criteria)
    {
        $aspitSession = $this->getAspitSession();

        //[SVB_研修者実績一覧_検索条件]事前削除
        $this->logger->debug('Tbr310Dao->deleteTraineeResultListSearchCondition：[SVB_研修者実績一覧_検索条件]事前削除');
        $this->deleteTraineeResultListSearchCondition($criteria['createDateTime']);

        //[SVB_研修者実績一覧_検索条件]登録
        $this->logger->debug('Tbr310Dao->insertTraineeResultListSearchCondition：[SVB_研修者実績一覧_検索条件]登録');
        $this->insertTraineeResultListSearchCondition($criteria);

        //[W_抽出条件_選択店舗]事前削除
        $this->logger->debug('Tbr310Dao->deleteCriteriaSearchTenpo：[W_抽出条件_選択店舗]事前削除');
        $this->deleteCriteriaSearchTenpo($criteria['createDateTime']);

        //[W_抽出条件_選択店舗]登録
        $this->logger->debug('Tbr310Dao->insertCriteriaSearchTenpo：[W_抽出条件_選択店舗]登録');
        if ($criteria['tenpo']) {
            if (in_array('0', $criteria['tenpo'])) {
                //選択店舗に「全ての店舗」を含む場合は、全店舗を登録する。
                $tenpoList = explode(',', $criteria['tenpoPkeyAll']);
                foreach ($tenpoList as $row) {
                    $this->insertCriteriaSearchTenpo($criteria['createDateTime'], substr($row, 0, 8), substr($row, 8, 4));
                }
            } else {
                foreach ($criteria['tenpo'] as $key => $row) {
                    $this->insertCriteriaSearchTenpo($criteria['createDateTime'], substr($row, 0, 8), substr($row, 8, 4));
                }
            }
        } else {
            $this->insertCriteriaSearchTenpo($criteria['createDateTime'], $aspitSession->workComCode(), $aspitSession->workBrcCode());
        }
    }

    //region ワークデータ作成用privateメソッド

    /**
     * [SVB_研修者実績一覧_検索条件]レコード削除処理。
     *
     * @param string $createDateTime [SVB_研修者実績一覧_検索条件].[作成日時]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function deleteTraineeResultListSearchCondition(string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[SVB_研修者実績一覧_検索条件]
WHERE [dbo].[SVB_研修者実績一覧_検索条件].[作成日時] = :createDateTime
AND [dbo].[SVB_研修者実績一覧_検索条件].[AspitID] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //DELETE実行
        return $stmt->executeSql();
    }

    /**
     * [SVB_研修者実績一覧_検索条件]レコード登録処理。
     *
     * @param array $criteria   検索条件
     *                          [
     *                          'createDateTime'        =>'作成日時',
     *                          'fcMode'                =>'起動元',
     *                          'searchCondition'       =>'検索条件',
     *                          'pageLimit'             =>'表示件数',
     *                          'kigyo'                 =>'企業CD',
     *                          'employeeCode'          =>'表示用社員CD',
     *                          'trainingEndDateFrom'   =>'研修完了日From',
     *                          'trainingEndDateTo'     =>'研修完了日To',
     *                          'retireeDisplay'        =>'退職者'
     *                          ]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function insertTraineeResultListSearchCondition(array $criteria): int
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
INSERT INTO SVB_研修者実績一覧_検索条件
(作成日時
,AspitID
,起動元
,WkComType
,WkComCD
,WkBrcCD
,表示件数
,企業CD
,表示用社員CD
,研修完了日From
,研修完了日To
,退職者
)
 VALUES
(:createDateTime
,:aspitId
,:fcMode
,:wkComType
,:wkComCD
,:wkBrcCD
,:pageLimit
,:kigyo
,:employeeCode
,:trainingEndDateFrom
,:trainingEndDateTo
,:retireeDisplay
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $criteria['createDateTime']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('fcMode', $criteria['fcmode']);
        $stmt->bindIntValue('wkComType', $aspitSession->workUserType());
        $stmt->bindIntValue('wkComCD', $aspitSession->workComCode());
        $stmt->bindIntValue('wkBrcCD', $aspitSession->workBrcCode());
        $stmt->bindIntValue('pageLimit', $criteria['pageLimit']);
        $stmt->bindIntValue('kigyo', $criteria['kigyo']);
        $stmt->bindIntValue('employeeCode', $criteria['employeeCode']);
        $stmt->bindStrValue('trainingEndDateFrom', $criteria['trainingEndDateFrom']);
        $stmt->bindStrValue('trainingEndDateTo', $criteria['trainingEndDateTo']);
        $stmt->bindIntValue('retireeDisplay', $criteria['retireeDisplay']);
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
    private function deleteCriteriaSearchTenpo(string $createDateTime): int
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
     * @param string $kigyo          [W_抽出条件_選択店舗].[選択企業CD]
     * @param string $tenpo          [W_抽出条件_選択店舗].[選択店舗CD]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function insertCriteriaSearchTenpo(string $createDateTime, string $kigyo, string $tenpo): int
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
,:kigyo
,:tenpo
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('kigyo', $kigyo);
        $stmt->bindIntValue('tenpo', $tenpo);
        //INSERT実行
        return $stmt->executeSql();
    }

    //endregion

    /**
     * ログテーブルへの登録処理。
     *
     * @param array $meisaiFormData
     * @param array $configureSetData 帳票出力形式
     * @return string [L_研修者実績一覧_履歴ログ].[処理ID]
     * @throws AspitException DBエラー発生時
     */
    public function registerTraineeListLog(array $meisaiFormData, array $configureSetData): string
    {
        //  検索 / プレビュー押下時の登録処理
        $this->logger->debug('Tbr310Dao->insertTraineeListHistoryLog：[L_研修者実績一覧_履歴ログ]登録');
        $shoriId = $this->insertTraineeListHistoryLog($meisaiFormData, $configureSetData);

        //検索条件リスト生成
        $criteriaList = [];
        //企業名
        if ($meisaiFormData['fcmode'] === FcMode::FC_SEE) {
            $criteriaList[] = ['name' => '企業名', 'value' => $meisaiFormData['kigyoName'], 'displayOrder' => '1'];
        }
        //店舗名
        if ($meisaiFormData['tenpo']) {
            $criteriaList[] = ['name' => '店舗名', 'value' => $meisaiFormData['tenpoName'], 'displayOrder' => '2'];
        }
        //従業員
        if ($meisaiFormData['employeeCode']) {
            $criteriaList[] = ['name' => '従業員', 'value' => '' . $meisaiFormData['employeeCode'] . '　' . $meisaiFormData['employeeName'], 'displayOrder' => '3'];
        } else {
            $criteriaList[] = ['name' => '従業員', 'value' => '指定なし', 'displayOrder' => '3'];
        }

        //研修完了日(満了日)
        if (!$meisaiFormData['trainingEndDateFrom'] && !$meisaiFormData['trainingEndDateTo']) {
            //指定なし
            $criteriaList[] = ['name' => '研修完了日(満了日)', 'value' => '指定なし', 'displayOrder' => '4'];
        } else {
            //指定あり
            if ($meisaiFormData['trainingEndDateFrom']) {
                $trainingEndDateRange = $meisaiFormData['trainingEndDateFrom_Y'] . '年' . $meisaiFormData['trainingEndDateFrom_M'] . '月' . $meisaiFormData['trainingEndDateFrom_D'] . '日 ～';
            } else {
                $trainingEndDateRange = '～';
            }
            if ($meisaiFormData['trainingEndDateTo']) {
                $trainingEndDateRange .= ' ' . $meisaiFormData['trainingEndDateTo_Y'] . '年' . $meisaiFormData['trainingEndDateTo_M'] . '月' . $meisaiFormData['trainingEndDateTo_D'] . '日';
            }
            $criteriaList[] = [
                'name'         => '研修完了日(満了日)',
                'value'        => $trainingEndDateRange,
                'displayOrder' => '4'
            ];
        }
        //退職者
        $criteriaList[] = ['name' => '退職者', 'value' => $meisaiFormData['retireeDisplay'] ? '含める' : '含めない', 'displayOrder' => '5'];
        //出力条件
        $criteriaList[] = ['name' => '出力条件', 'value' => '研修者一覧', 'displayOrder' => '6'];
        //[L_出力履歴ログ_検索条件F]レコード登録
        $this->logger->debug('Tbr310Dao->insertOutputHistoryLogSearchCondition：[L_出力履歴ログ_検索条件F]登録');
        $this->insertOutputHistoryLogSearchCondition($shoriId, date_create_immutable($meisaiFormData['createDateTime'])->format(DateTimeUtility::DATE_TIME), $criteriaList);

        return $shoriId;
    }

    //region ログデータ作成用privateメソッド

    /**
     * [L_研修者実績一覧_履歴ログ]レコード登録処理。
     *
     * @param array $criteria          検索条件
     *                                 [
     *                                 'createDateTime'  =>'作成日時',
     *                                 'fcMode'          =>'起動元',
     *                                 'shoriMode'       =>'処理モード'
     *                                 ]
     * @param array $configureSetData  帳票出力形式
     * @return string [L_研修者実績一覧_履歴ログ].[処理ID]
     * @throws AspitException DBエラー発生時
     */
    private function insertTraineeListHistoryLog(array $criteria, array $configureSetData): string
    {
        $aspitSession = $this->getAspitSession();

        if ($criteria['shoriMode'] === 'search') {
            $shoriMode = self::SHORI_KUBUN_SEARCH;
        } else {
            $shoriMode = self::SHORI_KUBUN_PREVIEW;
        }

        //SQL構築
        $sql = <<<SQL
INSERT INTO L_研修者実績一覧_履歴ログ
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
,ﾌｧｲﾙ名称
,保存先ﾌｧｲﾙﾊﾟｽ
,実行区分
,出力形式_ページ番号
,出力形式_日付
,出力形式_時刻
)
 VALUES
(:createDateTime
,:aspitId
,:programId
,:userId
,:fcMode
,:comType
,:wkComType
,:wkComCD
,:wkBrcCD
,0
,'処理開始'
,''
,''
,:execKubun
,:configurePdf_formatPage
,:configurePdf_formatDate
,:configurePdf_formatTime
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $criteria['createDateTime']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('programId', self::PROGRAM_ID);
        $stmt->bindStrValue('userId', $aspitSession->logonUserId());
        $stmt->bindIntValue('fcMode', $criteria['fcmode']);
        $stmt->bindIntValue('comType', $aspitSession->logonUserType());
        $stmt->bindIntValue('wkComType', $aspitSession->workUserType());
        $stmt->bindIntValue('wkComCD', $aspitSession->workComCode());
        $stmt->bindIntValue('wkBrcCD', $aspitSession->workBrcCode());
        $stmt->bindIntValue('execKubun', $shoriMode);
        $stmt->bindIntValue('configurePdf_formatPage', $configureSetData['formatPage']);
        $stmt->bindIntValue('configurePdf_formatDate', $configureSetData['formatDate']);
        $stmt->bindIntValue('configurePdf_formatTime', $configureSetData['formatTime']);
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
     * [L_出力履歴ログ_検索条件F]レコード登録処理
     * @param string $shoriId        [L_出力履歴ログ_検索条件F].[処理ID]
     * @param string $createDateTime 作成日時
     * @param array  $criteriaList   [
     *                               'name'  => 検索条件名,
     *                               'value' => 検索条件値,
     *                               ]
     *                               を登録件数分格納した二次元配列
     * @return int 登録行数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertOutputHistoryLogSearchCondition(string $shoriId, string $createDateTime, array $criteriaList): int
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
(:shoriId ,:programId ,:displayOrder ,:criteriaName ,:criteriaValue ,:createDateTime)
SQL;
        //SQLのVALUE部は置き換えを行う（検索条件名・検索条件値は文字列が長い場合は切り捨てる）
        $suffixList = [];
        $sqlValueList = [];
        foreach ($criteriaList as $index => $criteria) {
            $suffix = str_pad((string)$index, 2, '0', STR_PAD_LEFT);
            $suffixList[$index] = $suffix;
            $sqlValueList[] = "(:shoriId_{$suffix}, :programId_{$suffix}, :displayOrder_{$suffix}, CONVERT(nvarchar(20), :criteriaName_{$suffix}), CONVERT(nvarchar(100), :criteriaValue_{$suffix}), :createDateTime_{$suffix})";
        }
        $sql = str_replace('(:shoriId ,:programId ,:displayOrder ,:criteriaName ,:criteriaValue ,:createDateTime)', implode(',', $sqlValueList), $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $displayOrder = 1;
        foreach ($criteriaList as $index => $criteria) {
            $suffix = $suffixList[$index];
            $stmt->bindIntValue('shoriId_' . $suffix, $shoriId);
            $stmt->bindStrValue('programId_' . $suffix, self::PROGRAM_ID);
            $stmt->bindIntValue('displayOrder_' . $suffix, $criteria['displayOrder']);
            $stmt->bindStrValue('criteriaName_' . $suffix, $criteria['name']);
            $stmt->bindStrValue('criteriaValue_' . $suffix, $criteria['value']);
            $stmt->bindStrValue('createDateTime_' . $suffix, $createDateTime);
            $displayOrder++;
        }
        //INSERT実行
        $rowCount = $stmt->executeSql();
        if ($rowCount <= 0) {
            throw new AspitDatabaseUnexpectedException();
        }
        return $rowCount;
    }
    //endregion

    /**
     * ログテーブルへの登録処理。（研修完了処理対象者一覧を出力する）
     *
     * @param string $registerShoriId  処理ID (検索実行時取得したID)
     * @param array  $configureSetData 帳票出力形式
     * @return string [L_研修者実績一覧_履歴ログ].[処理ID]
     * @throws AspitException DBエラー発生時
     */
    public function registerTraineeListLogByOutput(string $registerShoriId, array $configureSetData): string
    {
        //研修完了処理対象者一覧を出力する 押下時の登録処理
        $this->logger->debug('Tbr310Dao->insertTraineeListHistoryLogByOutput：[L_研修者実績一覧_履歴ログ]登録');
        $shoriId = $this->insertTraineeListHistoryLogByOutput($registerShoriId, $configureSetData);
        //[L_出力履歴ログ_検索条件F]レコード登録
        $this->logger->debug('Tbr310Dao->insertTraineeResultListSearchCondition：[L_出力履歴ログ_検索条件F]登録');
        $this->insertOutputHistoryLogSearchConditionByOutput($shoriId, $registerShoriId);

        return $shoriId;
    }

    //region ログデータ作成用privateメソッド （研修完了処理対象者一覧を出力する）

    /**
     * [L_研修者実績一覧_履歴ログ]レコード登録処理（研修完了処理対象者一覧を出力する）。
     *
     * @param string $registerShoriId  検索実行時の処理ID
     * @param array  $configureSetData 帳票出力形式
     * @return string [L_研修者実績一覧_履歴ログ].[処理ID]
     * @throws AspitException DBエラー発生時
     */
    private function insertTraineeListHistoryLogByOutput(string $registerShoriId, array $configureSetData): string
    {
        $aspitSession = $this->getAspitSession();

        //SQL構築
        $sql = <<<SQL
INSERT INTO L_研修者実績一覧_履歴ログ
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
,ﾌｧｲﾙ名称
,保存先ﾌｧｲﾙﾊﾟｽ
,実行区分
,出力形式_ページ番号
,出力形式_日付
,出力形式_時刻
)SELECT
[L_履歴ログ].[作成日時]
,[L_履歴ログ].[AspitID]
,[L_履歴ログ].[ProgramId]
,[L_履歴ログ].[実行ﾕｰｻﾞID]
,[L_履歴ログ].[起動元]
,[L_履歴ログ].[ComType]
,[L_履歴ログ].[WkComType]
,[L_履歴ログ].[WkComCD]
,[L_履歴ログ].[WkBrcCD]
,0 AS 処理ｽﾃｰﾀｽ
,'処理開始' AS 処理ｽﾃｰﾀｽ名称
,'' AS ﾌｧｲﾙ名称
,'' AS 保存先ﾌｧｲﾙﾊﾟｽ
,:shoriMode AS 実行区分
,:configurePdf_formatPage AS 出力形式_ページ番号
,:configurePdf_formatDate AS 出力形式_日付
,:configurePdf_formatTime AS 出力形式_時刻
 FROM L_研修者実績一覧_履歴ログ AS L_履歴ログ WITH(NOLOCK)
 WHERE [L_履歴ログ].[処理ID] =:registerShoriId
 AND [L_履歴ログ].[AspitID] =:aspitId

SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('shoriMode', self::SHORI_KUBUN_OUTPUT);
        $stmt->bindIntValue('configurePdf_formatPage', $configureSetData['formatPage']);
        $stmt->bindIntValue('configurePdf_formatDate', $configureSetData['formatDate']);
        $stmt->bindIntValue('configurePdf_formatTime', $configureSetData['formatTime']);
        $stmt->bindIntValue('registerShoriId', $registerShoriId);
        $stmt->bindStrValue('aspitId', $aspitSession->aspitId());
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
     * [L_出力履歴ログ_検索条件F]レコード登録処理（研修完了処理対象者一覧を出力する）。
     * @param string $shoriId         [L_出力履歴ログ_検索条件F].[処理ID]
     * @param string $registerShoriId 検索実行時の処理ID
     * @return int 登録行数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertOutputHistoryLogSearchConditionByOutput(string $shoriId, string $registerShoriId): int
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
SELECT
:shoriId AS 処理ID
,[L_検索条件].[ProgramId]
,[L_検索条件].[表示順]
,[L_検索条件].[検索条件名]
,CASE [L_検索条件].[検索条件名] WHEN '出力条件' THEN '研修者一覧（完了者のみ）' ELSE [L_検索条件].[検索条件値] END 検索条件値
,[L_検索条件].[作成日時]
FROM L_出力履歴ログ_検索条件F AS L_検索条件 WITH(NOLOCK)
WHERE [L_検索条件].[処理ID] =:registerShoriId
AND ProgramId = :programId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        $stmt->bindIntValue('registerShoriId', $registerShoriId);
        $stmt->bindStrValue('programId', $this->programId);
        //INSERT実行
        $rowCount = $stmt->executeSql();
        if ($rowCount <= 0) {
            throw new AspitDatabaseUnexpectedException();
        }
        return $rowCount;
    }
    //endregion

    //region 明細表示用メソッド
    /**
     * 明細出力データの取得処理(ページングあり)。
     *
     * @param array      $criteria 検索条件
     * @param PagingItem $pagingData
     * @return PagingItem 応援データリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectMeisaiPagingItem(array $criteria, PagingItem $pagingData): PagingItem
    {
        $stmt = $this->createMeisaiDataStatement($criteria);
        return $stmt->selectPageData($pagingData);
    }

    /**
     * 明細出力データの取得処理(ページングなし)。
     *
     * @param array $criteria 検索条件
     * @return array 応援データリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectMeisaiDataList(array $criteria): array
    {
        $stmt = $this->createMeisaiDataStatement($criteria);
        return $stmt->selectArrayData();
    }

    /**
     * 明細出力データの取得処理。
     *
     * @param array $criteria 検索条件
     * @return AspitStatement
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function createMeisaiDataStatement(array $criteria): AspitStatement
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  企業CD
  , 企業名称L
  , 企業名称R
  , 店舗CD
  , 店舗名称
  , 表示用社員CD
  , 氏名
  , CASE 社員区分 WHEN 0 THEN '社' WHEN 1 THEN 'P' ELSE 'A' END 社員区分
  , 入社日
  , 研修期間区分
  , 研修在籍期間月日区分
  , CASE
    WHEN 研修期間区分 = 9 THEN '研修者情報なし'
    WHEN 研修期間区分 = 0 THEN CASE WHEN 研修在籍期間月日区分 = 0 THEN '在籍期間 ' + CONVERT(VARCHAR, 研修期間) + ' ヶ月' ELSE '在籍期間 ' + CONVERT(VARCHAR, 研修期間) + ' 日' END
    WHEN 研修期間区分 = 1 THEN '勤務日数 ' + CONVERT(VARCHAR, 研修期間) + ' 日'
    ELSE '勤務時間 ' + CONVERT(VARCHAR, 研修期間) + ' 時間'
    END 研修期間
  , CASE WHEN 研修完了日 <> '' THEN 研修完了日 ELSE '' END 研修完了日
  , CASE WHEN 研修完了日実績値 <> 0 THEN Round(研修完了日実績値, 2) ELSE 0 END 研修完了日実績値
  , CASE WHEN 前回出勤日 <> '' THEN 前回出勤日 ELSE '‐' END 前回出勤日
  , CASE WHEN 前回出勤日実績値 <> 0 THEN Round(前回出勤日実績値, 2) ELSE 0 END 前回出勤日実績値
  , 出力日
  , Round(出力時点実績値, 2) AS 出力時点実績値
  , 研修完了ﾌﾗｸﾞ
  , 選択研修完了日
  , CASE WHEN ISNULL(勤怠ｴﾗｰ, 0) = 1 THEN '有' ELSE '' END 勤怠ｴﾗｰ
  , CASE WHEN ISNULL(勤怠ｴﾗｰ, 0) = 1 THEN 'record-cell-error-data'
          WHEN 研修完了ﾌﾗｸﾞ <> 9 THEN 'record-cell-different-from-dakoku'
          ELSE ''
    END 表示用明細行クラス名
  , 行番号
  , CASE WHEN 研修期間区分 = 9 THEN 'training-data-none' ELSE '' END 研修期間設定クラス名
FROM SVB_研修者実績一覧 WITH (NOLOCK)
  WHERE
  AspitID =:aspitId
  AND 作成日時 =:createDateTime
SQL;
        //条件の追加
        if ($criteria['employeeCode'] !== '0') {
            $sql .= ' AND 表示用社員CD = :employeeCode';
        }
        if ($criteria['trainingEndDateFrom']) {
            $sql .= ' AND 研修完了日 >= :trainingEndDateFrom ';
        }
        if ($criteria['trainingEndDateTo']) {
            $sql .= ' AND 研修完了日 <= :trainingEndDateTo ';
        }
        //確認画面用
        if ($criteria['shoriMode'] === 'confirm') {
            $sql .= ' AND 研修完了ﾌﾗｸﾞ = 1';
        }
        //並び替え
        $sql .= ' ORDER BY 行番号';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //テーブルのプレフィックス
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $criteria['createDateTime']);
        if ($criteria['employeeCode'] !== '0') {
            $stmt->bindIntValue('employeeCode', $criteria['employeeCode']);
        }
        if ($criteria['trainingEndDateFrom']) {
            $stmt->bindStrValue('trainingEndDateFrom', $criteria['trainingEndDateFrom']);
        }
        if ($criteria['trainingEndDateTo']) {
            $stmt->bindStrValue('trainingEndDateTo', $criteria['trainingEndDateTo']);
        }
        return $stmt;
    }
    //endregion

    /**
     * [SVB_研修者実績一覧]の更新処理。
     *
     * @param string $createDateTime  作成日時
     * @param string $selectKigyoCode 選択企業CD(通常ログオン時、自企業CD)
     * @param string $tenpoCode       店舗CD
     * @param array  $traineeList     研修者リスト
     * @return int 行数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateTraineeListFirstRow(string $createDateTime, string $selectKigyoCode, string $tenpoCode, array $traineeList): int
    {
        $aspitSession = $this->getAspitSession();

        //SQL構築
        $sql = <<<SQL
UPDATE SVB_研修者実績一覧
SET
    研修完了ﾌﾗｸﾞ   = :trainingEndFlag
  , 選択研修完了日 = :selectTrainingEndDate
WHERE
  AspitID = :aspitId
  AND 作成日時 = :createDateTime
  AND 企業CD = :kigyo
  AND 店舗CD IN (:tenpoCode)
  AND 表示用社員CD =:shainCode
SQL;
        $suffixList = [];
        $tenpoCodeList = [];
        if (!$tenpoCode === '0') {
            //店舗CDをリスト化
            $tenpoCodeList = explode(',', $tenpoCode);
            //SQL文を置き換え
            $sqlTenpoCodeList = [];
            foreach ($tenpoCodeList as $index => $row) {
                $suffix = str_pad((string)$index, 2, '0', STR_PAD_LEFT);
                $suffixList[$index] = $suffix;
                $sqlTenpoCodeList[] = ":tenpoCode_{$suffix}";
            }
            $sql = str_replace(':tenpoCode', implode(',', $sqlTenpoCodeList), $sql);
        } else {
            //条件を削除
            $sql = str_replace('AND 店舗CD IN (:tenpoCode)', '', $sql);
        }

        $rowCount = 0;
        foreach ($traineeList as $index => $row) {
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('trainingEndFlag', $row['trainingEndFlag']);
            $stmt->bindStrValue('selectTrainingEndDate', $row['selectTrainingEndDate']);
            $stmt->bindStrValue('aspitId', $aspitSession->aspitId());
            $stmt->bindStrValue('createDateTime', $createDateTime);
            $stmt->bindIntValue('kigyo', $selectKigyoCode);
            if (!$tenpoCode === '0') {
                //店舗CD
                foreach ($tenpoCodeList as $item => $data) {
                    $suffix = $suffixList[$item];
                    $stmt->bindIntValue('tenpoCode_' . $suffix, substr($data, 8, 4));
                }
            }
            $stmt->bindIntValue('shainCode', $row['shainCode']);

            //UPDATE実行
            $rowCount += $stmt->executeSql();
            $stmt = NULL;
        }
        return $rowCount;
    }

    /**
     * [L_研修者実績一覧_履歴ログ]の取得処理。
     *
     * @param string $fcMode   起動元
     * @param int    $keepDays 対象過去日数
     * @return array 取得リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectTraineeListHistoryLog(string $fcMode, int $keepDays): array
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT
  処理ID
, 作成日時
, 実行ﾕｰｻﾞID
, 処理ｽﾃｰﾀｽ
, 処理ｽﾃｰﾀｽ名称
, ﾌｧｲﾙ名称
, 保存先ﾌｧｲﾙﾊﾟｽ
FROM L_研修者実績一覧_履歴ログ WITH(NOLOCK)
 WHERE 作成日時 >= Replace(CONVERT(NVARCHAR, DATEADD(DAY, -1 * :keepDays, GETDATE()), 120),'-','/')
 AND 起動元 = :fcMode
 AND ComType = :logonUserType
 AND WkComCD = :workComCode
 AND WkBrcCD = :workBrcCode
 AND 実行区分 <> 1
ORDER BY 作成日時 DESC
SQL;
        if ($aspitSession->logonUserType() === UserType::ASPIT) {
            //管理者ユーザは一般ユーザの履歴を参照可能
            $sql = str_replace('AND ComType = :logonUserType', '', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('keepDays', $keepDays);
        $stmt->bindIntValue('fcMode', $fcMode);
        if ($aspitSession->logonUserType() !== UserType::ASPIT) {
            $stmt->bindIntValue('logonUserType', $aspitSession->logonUserType());
        }
        $stmt->bindIntValue('workComCode', $aspitSession->workComCode());
        $stmt->bindIntValue('workBrcCode', $aspitSession->workBrcCode());
        //２次元配列取得用
        return $stmt->selectArrayData();
    }

    /**
     * [L_研修者実績一覧_履歴ログ].[処理ｽﾃｰﾀｽ]/[ﾌｧｲﾙ名称]の取得処理。
     *
     * @param string $shoriId 処理ID
     * @return array 取得データ
     * @throws AspitException DBエラー発生時
     */
    public function selectTraineeListHistoryLogByStatus(string $shoriId): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
処理ｽﾃｰﾀｽ
, ﾌｧｲﾙ名称
FROM L_研修者実績一覧_履歴ログ WITH(NOLOCK)
WHERE 処理ID = :shoriId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);

        return $stmt->selectFirstRow();
    }

    /**
     * [L_出力履歴ログ_検索条件F]の取得処理。
     *
     * @param string $fcMode    起動元
     * @param string $programId プログラムID
     * @param int    $keepDays  対象過去日数
     * @return array 取得リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectTraineeListHistoryLogCriteria(string $fcMode, string $programId, int $keepDays): array
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT
  処理ID
, 表示順
, 検索条件名
, 検索条件値
 FROM L_出力履歴ログ_検索条件F WITH(NOLOCK)
 WHERE
  処理ID IN (SELECT 処理ID FROM L_研修者実績一覧_履歴ログ WITH(NOLOCK)
             WHERE 作成日時 >= Replace(CONVERT(NVARCHAR, DATEADD(DAY, -1 * :keepDays, GETDATE()), 120),'-','/')
             AND 起動元 = :fcMode
             AND ComType = :logonUserType
             AND WkComCD = :workComCode
             AND WkBrcCD = :workBrcCode
             AND 実行区分 <> 1
            )
AND ProgramId =:programId
 ORDER BY 処理ID DESC, 表示順
SQL;
        if ($aspitSession->logonUserType() === UserType::ASPIT) {
            //管理者ユーザは一般ユーザの履歴を参照可能
            $sql = str_replace('AND ComType = :logonUserType', '', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('keepDays', $keepDays);
        $stmt->bindIntValue('fcMode', $fcMode);
        if ($aspitSession->logonUserType() !== UserType::ASPIT) {
            $stmt->bindIntValue('logonUserType', $aspitSession->logonUserType());
        }
        $stmt->bindIntValue('workComCode', $aspitSession->workComCode());
        $stmt->bindIntValue('workBrcCode', $aspitSession->workBrcCode());
        $stmt->bindStrValue('programId', $programId);
        //２次元配列取得用
        $list = $stmt->selectArrayData();

        //処理IDをキーとした３次元配列にする
        $resultList = [];
        foreach ($list as $item) {
            $resultList[$item['処理ID']][] = $item;
        }
        return $resultList;
    }

    /**
     * テーブルの更新処理。
     *
     * @param string $kigyoCode      企業CD
     * @param string $createDateTime 作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateShainMasterKintaiResult(string $kigyoCode, string $createDateTime)
    {
        //更新時の日時
        $createDateTime_update = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);

        //[M_社員]の更新処理
        $this->updateShainMaster($kigyoCode, $createDateTime, $createDateTime_update);
    }

    //region 研修完了処理実行 押下時の更新用privateメソッド

    /**
     * [M_社員]の更新処理。
     *
     * @param string $kigyoCode             企業CD
     * @param string $createDateTime        ワークの作成日時
     * @param string $createDateTime_update 更新時の日時
     * @return int 行数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateShainMaster(string $kigyoCode, string $createDateTime, string $createDateTime_update): int
    {
        $aspitSession = $this->getAspitSession();

        //SQL構築
        $sql = <<<SQL
UPDATE M_社員
SET
  研修者区分 = 0
  , 研修完了日 = SVB.[選択研修完了日]
  , ﾕｰｻﾞID = :userId
  , 更新日付 = :createDateTime_update
FROM M_社員 WITH (NOLOCK)
  INNER JOIN (
    SELECT
      企業CD
      , 表示用社員CD
      , 研修完了ﾌﾗｸﾞ
      , 選択研修完了日
    FROM SVB_研修者実績一覧 WITH (NOLOCK)
    WHERE
      AspitID =:aspitId
      AND 作成日時 =:createDateTime
      AND 研修完了ﾌﾗｸﾞ = 1
  ) SVB
    ON M_社員.企業CD = SVB.[企業CD]
    AND M_社員.表示用社員CD = SVB.[表示用社員CD]
WHERE
  M_社員.企業CD = :kigyoCode
  AND M_社員.研修者区分 = 1
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userId', $aspitSession->logonUserId());
        $stmt->bindStrValue('createDateTime_update', $createDateTime_update);
        $stmt->bindStrValue('aspitId', $aspitSession->aspitId());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        //UPDATE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }
//endregion
}

