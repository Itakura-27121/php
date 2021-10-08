<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Kintai\Dao;

//インポート
use App\Common\Dao\Food\Kintai\BaseKintaiDao;
use App\Common\Dao\Food\Kintai\KintaiMasterDao;
use App\Common\Dao\Food\MKigyoDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use App\Controller\Food\Api\Dao\SelectboxBushoDao;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;


/**
 * 「勤怠承認」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 21.10.4  No.243 勤怠シフトアプリの開発 新規作成 by 吉村
 */
class Tbf370Dao extends BaseKintaiDao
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

    //region index()での利用メソッド群

    /**
     * [M_勤怠基本]の存在チェック。
     *
     * @param string $fcmode    FCMode
     * @param string $baseDate  閉店基点日
     * @param string $kigyoCode 企業CD
     * @return bool 存在する場合trueを返す
     * @throws AspitException DBエラー発生時
     */
    public function selectExistKintaiMasterWithFcMode(string $fcmode, string $baseDate, string $kigyoCode): bool
    {
        if (parent::selectExistKintaiMaster($kigyoCode)) {
            return true;
        } else {
            if ($fcmode === FcMode::NORMAL) {
                return false;
            }
        }

        //SVRの場合、管轄の企業に勤怠マスタの存在企業があれば良い
        //SQL構築
        $sql = <<<SQL
SELECT * FROM [M_勤怠基本] WITH(NOLOCK)
 WHERE EXISTS
(SELECT * FROM (SELECT 0 AS 企業CD) AS TMP
  WHERE TMP.企業CD = [M_勤怠基本].[企業CD]
)
SQL;
        $sql = str_replace('SELECT 0 AS 企業CD', $this->getSelectedTenpoSubQuery($fcmode, TenpoKubun::ALL, $baseDate, 'prefix'), $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $this->bindSelectedTenpoValue($stmt, $fcmode, TenpoKubun::ALL, $baseDate, 'prefix');
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * [M_勤怠基本].[勤怠申請使用フラグ]の有効存在チェック。
     *
     * @param string $fcmode    FCMode
     * @param string $baseDate  閉店基点日
     * @param string $kigyoCode 企業CD
     * @return bool 存在する場合trueを返す
     * @throws AspitException DBエラー発生時
     */
    public function selectExistKintaiApplicationUse(string $fcmode, string $baseDate, string $kigyoCode): bool
    {
        if ($fcmode === FcMode::NORMAL) {
            $sql = <<<SQL
SELECT * FROM [M_勤怠基本] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
 AND [勤怠申請使用フラグ] = 1
SQL;
        } else {
            $sql = <<<SQL
SELECT * FROM [M_勤怠基本] WITH(NOLOCK)
 WHERE EXISTS
(SELECT * FROM (SELECT 0 AS 企業CD) AS TMP
  WHERE TMP.企業CD = [M_勤怠基本].[企業CD]
)
 AND [勤怠申請使用フラグ] = 1
SQL;
            $sql = str_replace('SELECT 0 AS 企業CD', $this->getSelectedTenpoSubQuery($fcmode, TenpoKubun::ALL, $baseDate, 'prefix'), $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        if ($fcmode === FcMode::NORMAL) {
            $stmt->bindIntValue('kigyoCode', $kigyoCode);
        } else {
            $this->bindSelectedTenpoValue($stmt, $fcmode, TenpoKubun::ALL, $baseDate, 'prefix');
        }
        //存在チェック
        return $stmt->selectExistData();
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
     * 部署リストの存在チェック処理。
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistBushoList(array $criteria): bool
    {
        $dao = new SelectboxBushoDao($this->info);
        return $dao->selectExistList($criteria);
    }

    /**
     * [M_企業]の取得処理。
     *
     * @param string $kigyoCode 企業CD
     * @return array [M_企業]のレコード
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException [M_企業]無し時
     */
    public function selectMKigyo(string $kigyoCode): array
    {
        $dao = new MKigyoDao($this->info);
        return $dao->selectByKigyoCode($kigyoCode);
    }
    //endregion

    //region loadMeisai()での利用メソッド群
    /**
     * ワークテーブル登録処理。
     *
     * @param string $createDateTime [WTB_勤怠承認].[作成日時]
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
        //行番号の更新
        $this->updateWorkRowNumber($createDateTime, $criteria['sortOrder']);
        return $rowCount;
    }

    /**
     * ワークテーブル事前削除
     *
     * @param string $createDateTime [WTB_勤怠承認].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkTable(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[WTB_勤怠承認]
 WHERE [dbo].[WTB_勤怠承認].[作成日時] = :createDateTime
 AND [dbo].[WTB_勤怠承認].[AspitID] = :aspitId
SQL;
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
     * @param string $createDateTime [WTB_勤怠承認].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkByCriteria(string $createDateTime, array $criteria): int
    {
        //SQL構築
        $sql = <<<SQL

INSERT INTO [WTB_勤怠承認] (
 [作成日時]
,[AspitID]
,[企業CD]
,[年月日]
,[社員CD]
,[申請日時]
,[申請理由]
,[承認却下日時]
,[承認却下ユーザID]
,[承認ステータス]
,[氏名]
,[社員区分]
,[店舗CD]
,[店舗名称]
,[部署名称]
)
 SELECT
 :createDateTime AS 作成日時
,:aspitId AS AspitID
,[B_勤怠実績申請F].[企業CD]
,[B_勤怠実績申請F].[年月日]
,[B_勤怠実績申請F].[社員CD]
,[B_勤怠実績申請F].[申請日時]
,[B_勤怠実績申請F].[申請理由]
,[B_勤怠実績申請F].[承認却下日時]
,[B_勤怠実績申請F].[承認却下ユーザID]
,[B_勤怠実績申請F].[承認ステータス]
,[M_社員].[氏名]
,[M_社員].[社員区分]
,[M_店舗].[店舗CD]
,[M_店舗].[店舗名称]
,[M_部署].[部署名称]
 FROM [B_勤怠実績申請F] WITH(NOLOCK)
 INNER JOIN [M_社員] WITH(NOLOCK)
 ON [M_社員].[企業CD] = [B_勤怠実績申請F].[企業CD]
 AND [M_社員].[社員CD] = [B_勤怠実績申請F].[社員CD]
 INNER JOIN [M_店舗] WITH(NOLOCK)
 ON [M_店舗].[企業CD] = [M_社員].[企業CD]
 AND [M_店舗].[店舗CD] = CASE WHEN [M_社員].[新店舗開始日] <= [B_勤怠実績申請F].[年月日] THEN [M_社員].[新店舗CD] ELSE [M_社員].[店舗CD] END
 INNER JOIN [M_部署] WITH(NOLOCK)
 ON [M_部署].[企業CD] = [M_社員].[企業CD]
 AND [M_部署].[部署CD] = CASE WHEN [M_社員].[新店舗開始日] <= [B_勤怠実績申請F].[年月日] THEN [M_社員].[新部署CD] ELSE [M_社員].[部署CD] END
 WHERE EXISTS (
SELECT * FROM (SELECT 0 AS 企業CD, 0 AS 店舗CD) AS 所属店舗
 WHERE 所属店舗.企業CD = [M_店舗].[企業CD]
 AND 所属店舗.店舗CD = [M_店舗].[店舗CD]
)
 AND [B_勤怠実績申請F].[年月日] BETWEEN :targetDateFrom AND :targetDateTo

SQL;
        $sql = str_replace('SELECT 0 AS 企業CD, 0 AS 店舗CD', $this->getSelectedTenpoSubQuery($criteria['fcmode'], TenpoKubun::ALL, $criteria['baseDate'], 'prefix'), $sql);

        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());
        $parameterInfoList->addStrValue('targetDateFrom', $criteria['targetDateFrom']);
        $parameterInfoList->addStrValue('targetDateTo', $criteria['targetDateTo']);

        //---------------------------------------------------------
        // ここまでがINSERT～SELECT～FROM～JOIN～WHERE句固定条件の部分
        // 残りの条件は後述
        //---------------------------------------------------------

        //--------------------
        // 承認担当
        //--------------------
        if ($criteria['approvalFilter'] === ExistsFilter::EXISTS) {
            $sql .= <<<'PARTS'
 AND EXISTS (
SELECT * FROM [M_勤怠申請承認設定] WITH(NOLOCK)
 WHERE [M_勤怠申請承認設定].[企業CD] = [M_社員].[企業CD]
 AND [M_勤怠申請承認設定].[社員CD] = [M_社員].[社員CD]
 AND [M_勤怠申請承認設定].[店舗承認フラグ] = 1
)
PARTS;
        }

        //--------------------
        // ステータス
        //--------------------
        $statusList = [];
        if ($criteria['status_unapproved']) {
            $statusList[] = '0';
        }
        if ($criteria['status_approved']) {
            $statusList[] = '1';
        }
        if ($criteria['status_rejected']) {
            $statusList[] = '2';
        }
        $sql .= ' AND [B_勤怠実績申請F].[承認ステータス] IN (' . implode(',', $statusList) . ')';

        //--------------------
        // 店舗
        //--------------------
        $tenpoList = explode(',', $criteria['tenpo']);
        if (!in_array('0', $tenpoList)) {
            $sqlPartsList = [];
            for ($idx = 0; $idx < count($tenpoList); $idx++) {
                $pkey = $tenpoList[$idx];
                $kigyoCode = substr($pkey, 0, 8);
                $tenpoCode = substr($pkey, 8, 4);
                $suffix = str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                $sqlPartsList[] = "([M_店舗].[企業CD] = :kigyoCode_t$suffix AND [M_店舗].[店舗CD] = :tenpoCode_t$suffix)";
                $parameterInfoList->addIntValue("kigyoCode_t$suffix", $kigyoCode);
                $parameterInfoList->addIntValue("tenpoCode_t$suffix", $tenpoCode);
            }
            $sql .= ' AND (' . implode(' OR ', $sqlPartsList) . ')';
        }

        //--------------------
        // 部署
        //--------------------
        $bushoList = explode(',', $criteria['busho']);
        if (!in_array('0', $bushoList)) {
            $sqlPartsList = [];
            for ($idx = 0; $idx < count($bushoList); $idx++) {
                $pkey = $bushoList[$idx];
                $kigyoCode = substr($pkey, 0, 8);
                $bushoCode = substr($pkey, 8, 4);
                $suffix = str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                $sqlPartsList[] = "([M_部署].[企業CD] = :kigyoCode_b$suffix AND [M_部署].[部署CD] = :bushoCode_b$suffix)";
                $parameterInfoList->addIntValue("kigyoCode_b$suffix", $kigyoCode);
                $parameterInfoList->addIntValue("bushoCode_b$suffix", $bushoCode);
            }
            $sql .= ' AND (' . implode(' OR ', $sqlPartsList) . ')';
        }

        //--------------------
        // 従業員区分
        //--------------------
        switch ($criteria['employeeKubun']) {
            case '0': //社員
                $sql .= ' AND [M_社員].[社員区分] = 0';
                break;
            case '1': //PA
                $sql .= ' AND [M_社員].[社員区分] IN (1,2)';
                break;
        }

        //--------------------
        // 従業員
        //--------------------
        if ($criteria['employeeCode'] > 0) {
            $sql .= ' AND [M_社員].[社員CD] = :employeeCode';
            $parameterInfoList->addIntValue('employeeCode', $criteria['employeeCode']);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        $this->bindSelectedTenpoValue($stmt, $criteria['fcmode'], TenpoKubun::ALL, $criteria['baseDate'], 'prefix');

        return $stmt->executeSql();
    }

    /**
     * ワークテーブルの行番号更新処理。
     *
     * @param string $createDateTime [WTB_勤怠承認].[作成日時]
     * @param string $sortOrder      表示順
     * @return void
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkRowNumber(string $createDateTime, string $sortOrder): void
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WTB_勤怠承認] SET
 [行番号] = TMP.行番号
 FROM
(
SELECT
 [作成日時]
,[AspitID]
,[企業CD]
,[年月日]
,[社員CD]
,[申請日時]
,ROW_NUMBER() OVER (ORDER BY [承認却下日時] DESC,[店舗CD],[社員CD],[申請日時]) AS 行番号
 FROM [WTB_勤怠承認]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
) AS TMP
 WHERE TMP.[作成日時] = [WTB_勤怠承認].[作成日時]
 AND TMP.[AspitID] = [WTB_勤怠承認].[AspitID]
 AND TMP.[企業CD] = [WTB_勤怠承認].[企業CD]
 AND TMP.[年月日] = [WTB_勤怠承認].[年月日]
 AND TMP.[社員CD] = [WTB_勤怠承認].[社員CD]
 AND TMP.[申請日時] = [WTB_勤怠承認].[申請日時]
SQL;
        $search = 'ORDER BY [承認却下日時] DESC,[店舗CD],[社員CD],[申請日時]';
        switch ($sortOrder) {
            case '0':
                //従業員コード、申請日時
                $replace = 'ORDER BY [申請日時]';
                break;
            case '1':
                //従業員コード、申請日時
                $replace = 'ORDER BY [社員CD],[申請日時]';
                break;
            case '2':
                //店舗コード、従業員コード、申請日時
                $replace = 'ORDER BY [店舗CD],[社員CD],[申請日時]';
                break;
            case '3':
                //承認・却下日時（降順）、申請日時
                $replace = 'ORDER BY [承認却下日時] DESC,[申請日時]';
                break;
            case '4':
                //承認・却下日時（降順）、従業員コード、申請日時
                $replace = 'ORDER BY [承認却下日時] DESC,[社員CD],[申請日時]';
                break;
            case '5':
            default:
                //承認・却下日時（降順）、店舗コード、従業員コード、申請日時
                $replace = 'ORDER BY [承認却下日時] DESC,[店舗CD],[社員CD],[申請日時]';
                break;

        }
        $sql = str_replace($search, $replace, $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        $stmt->executeSql();
    }

    /**
     * [WTB_勤怠承認]レコード取得処理（ページネーションあり）。
     *
     * @param string     $createDateTime [WTB_勤怠承認].[作成日時]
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
 FROM [WTB_勤怠承認] WITH(NOLOCK)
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
,[年月日]
,[社員CD]
,[申請日時]
,[申請理由]
,[承認却下日時]
,[承認却下ユーザID]
,[承認ステータス]
,CASE [承認ステータス] WHEN 0 THEN '未承認' WHEN 1 THEN '承認済' WHEN 2 THEN '却下' END AS 承認ステータス名称
,[氏名]
,[社員区分]
,CASE [社員区分] WHEN 0 THEN '社員' WHEN 1 THEN 'パート' WHEN 2 THEN 'アルバイト' END AS 従業員区分名称
,[店舗CD]
,[店舗名称]
,[部署名称]
,[行番号]
 FROM [WTB_勤怠承認] WITH(NOLOCK)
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

    //region loadLayerDetail()での利用メソッド群

    /**
     * [WTB_勤怠承認]レコード取得処理（行番号指定）。
     *
     * @param string $createDateTime [WTB_勤怠承認].[作成日時]
     * @param string $rowNumber      [WTB_勤怠承認].[行番号]
     * @return array 検索結果
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSearchMeisaiRow(string $createDateTime, string $rowNumber): array
    {
        //SQL構築(表示用リスト取得)
        $sql = <<<SQL
SELECT
 [企業CD]
,[年月日]
,[社員CD]
,[申請日時]
,[申請理由]
,[承認却下日時]
,[承認却下ユーザID]
,[承認ステータス]
,CASE [承認ステータス] WHEN 0 THEN '未承認' WHEN 1 THEN '承認済' WHEN 2 THEN '却下' END AS 承認ステータス名称
,[氏名]
,[社員区分]
,CASE [社員区分] WHEN 0 THEN '社員' WHEN 1 THEN 'パート' WHEN 2 THEN 'アルバイト' END AS 従業員区分名称
,[店舗CD]
,[店舗名称]
,[部署名称]
,[行番号]
 FROM [WTB_勤怠承認] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [行番号] = :rowNumber
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('rowNumber', $rowNumber);
        try {
            //１行の全項目取得
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }


    /**
     * 申請の実績情報取得処理
     *
     * @param array $summary 申請の概要情報
     * @return array 申請の実績情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectActualResultList(array $summary): array
    {
        $kigyoCode = $summary['企業CD'];
        $targetDate = $summary['年月日'];
        $employeeCode = $summary['社員CD'];
        $applyDateTime = $summary['申請日時'];
        $actualResultList = [];
        try {
            if ($summary['承認ステータス名称'] === '未承認') {
                $kintaiData = $this->selectKintaiData($kigyoCode, $targetDate, $employeeCode);
                $ouenDataList = $this->selectOuenDataList($kigyoCode, $targetDate, $employeeCode, $kintaiData['出勤時間']);
            } else {
                $kintaiData = $this->selectApproveHistoryKintaiData($kigyoCode, $targetDate, $employeeCode, $applyDateTime);
                $ouenDataList = $this->selectApproveHistoryOuenDataList($kigyoCode, $targetDate, $employeeCode, $applyDateTime, $kintaiData['出勤時間']);
            }
            $actualResultList[] = $kintaiData + ['店舗CD' => '0', '店舗名称' => $summary['店舗名称'], '部署CD' => '0', '部署名称' => $summary['部署名称']];
            foreach ($ouenDataList as $ouenData) {
                $actualResultList[] = $ouenData;
            }
        } catch (AspitNoRecordException $e) {
        }
        return $actualResultList;
    }

    /**
     * [B_勤怠実績F]取得処理
     *
     * @param string $kigyoCode    企業CD
     * @param string $targetDate   年月日
     * @param string $employeeCode 社員CD
     * @return array 勤怠実績
     * @throws AspitNoRecordException レコード無し時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectKintaiData(string $kigyoCode, string $targetDate, string $employeeCode): array
    {
        //SQL構築
        /* @noinspection SqlResolve シノニムの警告回避のため */
        $sql = <<<SQL
SELECT
 [出勤時間]
,[退勤時間]
,[休憩1開始時間]
,[休憩1終了時間]
,[休憩2開始時間]
,[休憩2終了時間]
,[休憩3開始時間]
,[休憩3終了時間]
 FROM [B_勤怠実績F] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
 AND [年月日] = :targetDate
 AND [社員CD] = :employeeCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindStrValue('targetDate', $targetDate);
        $stmt->bindIntValue('employeeCode', $employeeCode);
        //１行の全項目取得
        return $stmt->selectFirstRow();
    }

    /**
     * [B_勤怠実績_勤怠申請承認時履歴]取得処理
     *
     * @param string $kigyoCode     企業CD
     * @param string $targetDate    年月日
     * @param string $employeeCode  社員CD
     * @param string $applyDateTime 申請日時
     * @return array 勤怠実績
     * @throws AspitNoRecordException レコード無し時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectApproveHistoryKintaiData(string $kigyoCode, string $targetDate, string $employeeCode, string $applyDateTime): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [出勤時間]
,[退勤時間]
,[休憩1開始時間]
,[休憩1終了時間]
,[休憩2開始時間]
,[休憩2終了時間]
,[休憩3開始時間]
,[休憩3終了時間]
 FROM [B_勤怠実績_勤怠申請承認時履歴] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
 AND [年月日] = :targetDate
 AND [社員CD] = :employeeCode
 AND [申請日時] = :applyDateTime
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindStrValue('targetDate', $targetDate);
        $stmt->bindIntValue('employeeCode', $employeeCode);
        $stmt->bindStrValue('applyDateTime', $applyDateTime);
        //１行の全項目取得
        return $stmt->selectFirstRow();
    }

    /**
     * [B_応援実績F]取得処理
     *
     * @param string $kigyoCode    企業CD
     * @param string $targetDate   年月日
     * @param string $employeeCode 社員CD
     * @param string $workTimeF    出勤時間
     * @return array 応援実績
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectOuenDataList(string $kigyoCode, string $targetDate, string $employeeCode, string $workTimeF): array
    {
        //SQL構築
        /* @noinspection SqlResolve シノニムの警告回避のため */
        $sql = <<<SQL
SELECT
 [B_応援実績F].[店舗CD]
,[M_店舗].[店舗名称]
,[B_応援実績F].[部署CD]
,[M_部署].[部署名称]
,[B_応援実績F].[応援開始時間] AS 出勤時間
,[B_応援実績F].[応援終了時間] AS 退勤時間
,'' AS 休憩1開始時間
,'' AS 休憩1終了時間
,'' AS 休憩2開始時間
,'' AS 休憩2終了時間
,'' AS 休憩3開始時間
,'' AS 休憩3終了時間
 FROM [B_応援実績F] WITH(NOLOCK)
 LEFT JOIN [M_店舗] WITH(NOLOCK)
 ON [M_店舗].[企業CD] = [B_応援実績F].[企業CD]
 AND [M_店舗].[店舗CD] = [B_応援実績F].[店舗CD]
 LEFT JOIN [M_部署] WITH(NOLOCK)
 ON [M_部署].[企業CD] = [B_応援実績F].[企業CD]
 AND [M_部署].[部署CD] = [B_応援実績F].[部署CD]
 WHERE [B_応援実績F].[企業CD] = :kigyoCode
 AND [B_応援実績F].[年月日] = :targetDate
 AND [B_応援実績F].[社員CD] = :employeeCode
 ORDER BY
 CASE WHEN [B_応援実績F].[応援開始時間] < :workTimeF THEN 1 ELSE 0 END
,[B_応援実績F].[応援開始時間]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindStrValue('targetDate', $targetDate);
        $stmt->bindIntValue('employeeCode', $employeeCode);
        $stmt->bindStrValue('workTimeF', $workTimeF);
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * [B_応援実績_勤怠申請承認時履歴]取得処理
     *
     * @param string $kigyoCode     企業CD
     * @param string $targetDate    年月日
     * @param string $employeeCode  社員CD
     * @param string $applyDateTime 申請日時
     * @param string $workTimeF     出勤時間
     * @return array 応援実績
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectApproveHistoryOuenDataList(string $kigyoCode, string $targetDate, string $employeeCode, string $applyDateTime, string $workTimeF): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [B_応援実績_勤怠申請承認時履歴].[店舗CD]
,[M_店舗].[店舗名称]
,[B_応援実績_勤怠申請承認時履歴].[部署CD]
,[M_部署].[部署名称]
,[B_応援実績_勤怠申請承認時履歴].[応援開始時間] AS 出勤時間
,[B_応援実績_勤怠申請承認時履歴].[応援終了時間] AS 退勤時間
,'' AS 休憩1開始時間
,'' AS 休憩1終了時間
,'' AS 休憩2開始時間
,'' AS 休憩2終了時間
,'' AS 休憩3開始時間
,'' AS 休憩3終了時間
 FROM [B_応援実績_勤怠申請承認時履歴] WITH(NOLOCK)
 LEFT JOIN [M_店舗] WITH(NOLOCK)
 ON [M_店舗].[企業CD] = [B_応援実績_勤怠申請承認時履歴].[企業CD]
 AND [M_店舗].[店舗CD] = [B_応援実績_勤怠申請承認時履歴].[店舗CD]
 LEFT JOIN [M_部署] WITH(NOLOCK)
 ON [M_部署].[企業CD] = [B_応援実績_勤怠申請承認時履歴].[企業CD]
 AND [M_部署].[部署CD] = [B_応援実績_勤怠申請承認時履歴].[部署CD]
 WHERE [B_応援実績_勤怠申請承認時履歴].[企業CD] = :kigyoCode
 AND [B_応援実績_勤怠申請承認時履歴].[年月日] = :targetDate
 AND [B_応援実績_勤怠申請承認時履歴].[社員CD] = :employeeCode
 AND [B_応援実績_勤怠申請承認時履歴].[申請日時] = :applyDateTime
 ORDER BY
 CASE WHEN [B_応援実績_勤怠申請承認時履歴].[応援開始時間] < :workTimeF THEN 1 ELSE 0 END
,[B_応援実績_勤怠申請承認時履歴].[応援開始時間]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindStrValue('targetDate', $targetDate);
        $stmt->bindIntValue('employeeCode', $employeeCode);
        $stmt->bindStrValue('applyDateTime', $applyDateTime);
        $stmt->bindStrValue('workTimeF', $workTimeF);
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * 申請の詳細情報取得処理
     *
     * @param array $summary          申請の概要情報
     * @param array $actualResultList 申請の実績情報
     * @return array 申請の詳細情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectApplyDataList(array $summary, array $actualResultList): array
    {
        $kigyoCode = $summary['企業CD'];
        $targetDate = $summary['年月日'];
        $employeeCode = $summary['社員CD'];
        $applyDateTime = $summary['申請日時'];
        $applyDataList = [];
        $usedIndexList = [];
        $actualResultCount = count($actualResultList);
        $cellClassCount = 10;

        $kintaiData = $this->selectApplyKintaiData($kigyoCode, $targetDate, $employeeCode, $applyDateTime);
        $ouenDataList = $this->selectApplyOuenDataList($kigyoCode, $targetDate, $employeeCode, $applyDateTime, $kintaiData['出勤時間']);

        //勤怠データの差異をチェック
        $applyData = $kintaiData + ['店舗CD'      => '0', '店舗名称' => $summary['店舗名称'],
                                    '部署CD'      => '0', '部署名称' => $summary['部署名称'],
                                    'cellClass' => ['name', 'name', 'time', 'time', 'time', 'time', 'time', 'time', 'time', 'time'],];
        if ($actualResultList) {
            $actualResult = $actualResultList[0];
            if ($applyData['出勤時間'] !== $actualResult['出勤時間']) $applyData['cellClass'][2] .= ' different';
            if ($applyData['退勤時間'] !== $actualResult['退勤時間']) $applyData['cellClass'][3] .= ' different';
            if ($applyData['休憩1開始時間'] !== $actualResult['休憩1開始時間']) $applyData['cellClass'][4] .= ' different';
            if ($applyData['休憩1終了時間'] !== $actualResult['休憩1終了時間']) $applyData['cellClass'][5] .= ' different';
            if ($applyData['休憩2開始時間'] !== $actualResult['休憩2開始時間']) $applyData['cellClass'][6] .= ' different';
            if ($applyData['休憩2終了時間'] !== $actualResult['休憩2終了時間']) $applyData['cellClass'][7] .= ' different';
            if ($applyData['休憩3開始時間'] !== $actualResult['休憩3開始時間']) $applyData['cellClass'][8] .= ' different';
            if ($applyData['休憩3終了時間'] !== $actualResult['休憩3終了時間']) $applyData['cellClass'][9] .= ' different';
        } else {
            for ($i = 0; $i < $cellClassCount; $i++) {
                $applyData['cellClass'][$i] .= ' different';
            }
        }
        $applyDataList[] = $applyData;

        //応援データの差異をチェック
        foreach ($ouenDataList as $ouenData) {
            $applyData = $ouenData + ['cellClass' => ['name', 'name', 'time', 'time', 'time', 'time', 'time', 'time', 'time', 'time']];
            $actualResult = null;
            for ($index = 0; $index < $actualResultCount; $index++) {
                if ($ouenData['店舗CD'] == $actualResultList[$index]['店舗CD'] && $ouenData['部署CD'] == $actualResultList[$index]['部署CD'] && !in_array($index, $usedIndexList)) {
                    $actualResult = $actualResultList[$index];
                    $usedIndexList[] = $index;
                    break;
                }
            }
            if ($actualResult) {
                if ($applyData['出勤時間'] !== $actualResult['出勤時間']) $applyData['cellClass'][2] .= ' different';
                if ($applyData['退勤時間'] !== $actualResult['退勤時間']) $applyData['cellClass'][3] .= ' different';
            } else {
                for ($i = 0; $i < $cellClassCount; $i++) {
                    $applyData['cellClass'][$i] .= ' different';
                }
            }
            $applyDataList[] = $applyData;
        }

        //申請時に取り除かれた店舗・部署を末尾追加
        for ($index = 0; $index < $actualResultCount; $index++) {
            if (!in_array($index, $usedIndexList)) {
                $actualResult = $actualResultList[$index];
                $removedData = [
                    '店舗CD'      => $actualResult['店舗CD'],
                    '店舗名称'      => $actualResult['店舗名称'],
                    '部署CD'      => $actualResult['部署CD'],
                    '部署名称'      => $actualResult['部署名称'],
                    '出勤時間'      => '',
                    '退勤時間'      => '',
                    '休憩1開始時間'   => '',
                    '休憩1終了時間'   => '',
                    '休憩2開始時間'   => '',
                    '休憩2終了時間'   => '',
                    '休憩3開始時間'   => '',
                    '休憩3終了時間'   => '',
                    'cellClass' => ['name', 'name', 'time', 'time', 'time', 'time', 'time', 'time', 'time', 'time']
                ];
                for ($i = 0; $i < 10; $i++) {
                    $applyData['cellClass'][$i] .= ' removed';
                }
                $applyDataList[] = $removedData;
            }
        }
        return $applyDataList;
    }

    /**
     * [B_勤怠実績申請F]取得処理
     *
     * @param string $kigyoCode     企業CD
     * @param string $targetDate    年月日
     * @param string $employeeCode  社員CD
     * @param string $applyDateTime 申請日時
     * @return array 勤怠実績
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectApplyKintaiData(string $kigyoCode, string $targetDate, string $employeeCode, string $applyDateTime): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [出勤時間]
,[退勤時間]
,[休憩1開始時間]
,[休憩1終了時間]
,[休憩2開始時間]
,[休憩2終了時間]
,[休憩3開始時間]
,[休憩3終了時間]
,[却下理由]
 FROM [B_勤怠実績申請F] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
 AND [年月日] = :targetDate
 AND [社員CD] = :employeeCode
 AND [申請日時] = :applyDateTime
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindStrValue('targetDate', $targetDate);
        $stmt->bindIntValue('employeeCode', $employeeCode);
        $stmt->bindStrValue('applyDateTime', $applyDateTime);
        try {
            //１行の全項目取得
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }

    /**
     * [B_応援実績申請F]取得処理
     *
     * @param string $kigyoCode     企業CD
     * @param string $targetDate    年月日
     * @param string $employeeCode  社員CD
     * @param string $applyDateTime 申請日時
     * @param string $workTimeF     出勤時間
     * @return array 応援実績
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectApplyOuenDataList(string $kigyoCode, string $targetDate, string $employeeCode, string $applyDateTime, string $workTimeF): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [B_応援実績申請F].[店舗CD]
,[M_店舗].[店舗名称]
,[B_応援実績申請F].[部署CD]
,[M_部署].[部署名称]
,[B_応援実績申請F].[応援開始時間] AS 出勤時間
,[B_応援実績申請F].[応援終了時間] AS 退勤時間
,'' AS 休憩1開始時間
,'' AS 休憩1終了時間
,'' AS 休憩2開始時間
,'' AS 休憩2終了時間
,'' AS 休憩3開始時間
,'' AS 休憩3終了時間
 FROM [B_応援実績申請F] WITH(NOLOCK)
 LEFT JOIN [M_店舗] WITH(NOLOCK)
 ON [M_店舗].[企業CD] = [B_応援実績申請F].[企業CD]
 AND [M_店舗].[店舗CD] = [B_応援実績申請F].[店舗CD]
 LEFT JOIN [M_部署] WITH(NOLOCK)
 ON [M_部署].[企業CD] = [B_応援実績申請F].[企業CD]
 AND [M_部署].[部署CD] = [B_応援実績申請F].[部署CD]
 WHERE [B_応援実績申請F].[企業CD] = :kigyoCode
 AND [B_応援実績申請F].[年月日] = :targetDate
 AND [B_応援実績申請F].[社員CD] = :employeeCode
 AND [B_応援実績申請F].[申請日時] = :applyDateTime
 ORDER BY
 CASE WHEN [B_応援実績申請F].[応援開始時間] < :workTimeF THEN 1 ELSE 0 END
,[B_応援実績申請F].[応援開始時間]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindStrValue('targetDate', $targetDate);
        $stmt->bindIntValue('employeeCode', $employeeCode);
        $stmt->bindStrValue('applyDateTime', $applyDateTime);
        $stmt->bindStrValue('workTimeF', $workTimeF);
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * 店舗承認可否を取得
     *
     * @param string $kigyoCode    企業CD
     * @param string $employeeCode 社員CD
     * @return bool 店舗承認可否
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function isEnabledTenpoApprove(string $kigyoCode, string $employeeCode): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT * FROM [M_勤怠申請承認設定] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
 AND [社員CD] = :employeeCode
 AND [店舗承認フラグ] = 1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('employeeCode', $employeeCode);
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * 勤怠締日の取得処理。
     *
     * @param string $kigyoCode     企業CD
     * @param string $tenpoCode     店舗CD
     * @param string $employeeKubun 社員区分
     * @return string 勤怠締日（未締時は空文字）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectKintaiShimeDate(string $kigyoCode, string $tenpoCode, string $employeeKubun): string
    {
        $dao = new KintaiMasterDao($this->info);
        $array = $dao->selectTmpKintaiMaster($kigyoCode, [$tenpoCode]);
        $kintaiMaster = $array[$tenpoCode];

        $sql = <<<'SQL'
SELECT
 [B_勤怠実績締F].[締年月度PA]
 FROM [B_勤怠実績締F] WITH(NOLOCK)
 WHERE
 (
  ([B_勤怠実績締F].[企業CD] = :kigyoCode_1 AND [B_勤怠実績締F].[店舗CD] = :tenpoCode_1)
  OR
  (EXISTS
   (SELECT * FROM [M_店舗] WITH(NOLOCK) LEFT JOIN [M_企業修正] AS ＦＣ設定 WITH(NOLOCK) ON ＦＣ設定.[企業CD] = [M_店舗].[FCｵｰﾅｰ企業CD]
     WHERE [B_勤怠実績締F].[企業CD] = (CASE WHEN ＦＣ設定.[ＦＣ店舗設定] = 1 THEN [M_店舗].[FCｵｰﾅｰ企業CD] ELSE [M_店舗].[企業CD] END)
       AND [B_勤怠実績締F].[店舗CD] = 0
       AND [M_店舗].[企業CD] = :kigyoCode_2
       AND [M_店舗].[店舗CD] = :tenpoCode_2
   )
  )
 )
 AND [B_勤怠実績締F].[締年月度PA] IS NOT NULL
 AND [B_勤怠実績締F].[締年月度PA] <> ''
 ORDER BY
 [B_勤怠実績締F].[締年月度PA] DESC
SQL;
        if ($employeeKubun === '0') {
            $sql = str_replace('[B_勤怠実績締F].[締年月度PA]', '[B_勤怠実績締F].[締年月度]', $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
        $stmt->bindIntValue('kigyoCode_2', $kigyoCode);
        $stmt->bindIntValue('tenpoCode_1', $tenpoCode);
        $stmt->bindIntValue('tenpoCode_2', $tenpoCode);
        try {
            //単一項目取得
            $shimeNenGetsudo = $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            //勤怠未締
            return '';
        }

        //月度終了日を取得
        if ($employeeKubun === '0') {
            return $this->getGetsudoDate($shimeNenGetsudo, $kintaiMaster->getByColName('締日'), $kintaiMaster->getByColName('月度ﾌﾗｸﾞ'))['to'];
        } else {
            return $this->getGetsudoDate($shimeNenGetsudo, $kintaiMaster->getByColName('締日PA'), $kintaiMaster->getByColName('月度ﾌﾗｸﾞPA'))['to'];
        }
    }
    //endregion

    //region approve()、reject()での利用メソッド群

    /**
     * [WTB_勤怠実績_勤怠申請承認時履歴]および[WTB_応援実績_勤怠申請承認時履歴]の登録処理。
     *
     * @param array  $summary              申請の概要情報
     * @param string $updateKintaiDateTime 勤怠更新日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkHistoryFromActualResult(array $summary, string $updateKintaiDateTime)
    {
        $this->insertWorkKintaiHistoryFromActualResult($summary, $updateKintaiDateTime);
        $this->insertWorkOuenHistoryFromActualResult($summary, $updateKintaiDateTime);
    }

    /**
     * [WTB_勤怠実績_勤怠申請承認時履歴]の登録処理。
     *
     * @param array  $summary              申請の概要情報
     * @param string $updateKintaiDateTime 勤怠更新日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkKintaiHistoryFromActualResult(array $summary, string $updateKintaiDateTime)
    {
        //SQL構築
        /* @noinspection SqlResolve シノニムの警告回避のため */
        $sql = <<<SQL
INSERT INTO [WTB_勤怠実績_勤怠申請承認時履歴] (
 [作成日時]
,[AspitID]
,[企業CD]
,[年月日]
,[社員CD]
,[申請日時]
,[勤務区分]
,[出勤時間]
,[退勤時間]
,[休憩1開始時間]
,[休憩1終了時間]
,[休憩2開始時間]
,[休憩2終了時間]
,[休憩3開始時間]
,[休憩3終了時間]
)
 SELECT
 :createDateTime AS 作成日時
,:aspitId AS AspitID
,[企業CD]
,[年月日]
,[社員CD]
,:applyDateTime AS 申請日時
,[勤務区分]
,[出勤時間]
,[退勤時間]
,[休憩1開始時間]
,[休憩1終了時間]
,[休憩2開始時間]
,[休憩2終了時間]
,[休憩3開始時間]
,[休憩3終了時間]
 FROM [B_勤怠実績F]
 WHERE [企業CD] = :kigyoCode
 AND [年月日] = :targetDate
 AND [社員CD] = :employeeCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $updateKintaiDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('applyDateTime', $summary['申請日時']);
        $stmt->bindIntValue('kigyoCode', $summary['企業CD']);
        $stmt->bindStrValue('targetDate', $summary['年月日']);
        $stmt->bindIntValue('employeeCode', $summary['社員CD']);
        //登録処理
        $stmt->executeSql();
    }

    /**
     * [WTB_応援実績_勤怠申請承認時履歴]の登録処理。
     *
     * @param array  $summary              申請の概要情報
     * @param string $updateKintaiDateTime 勤怠更新日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkOuenHistoryFromActualResult(array $summary, string $updateKintaiDateTime)
    {
        //SQL構築
        /* @noinspection SqlResolve シノニムの警告回避のため */
        $sql = <<<SQL
INSERT INTO [WTB_応援実績_勤怠申請承認時履歴] (
 [作成日時]
,[AspitID]
,[企業CD]
,[年月日]
,[社員CD]
,[申請日時]
,[店舗CD]
,[部署CD]
,[応援開始時間]
,[応援終了時間]
)
 SELECT
 :createDateTime AS 作成日時
,:aspitId AS AspitID
,[企業CD]
,[年月日]
,[社員CD]
,:applyDateTime AS 申請日時
,[店舗CD]
,[部署CD]
,[応援開始時間]
,[応援終了時間]
 FROM [B_応援実績F]
 WHERE [企業CD] = :kigyoCode
 AND [年月日] = :targetDate
 AND [社員CD] = :employeeCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $updateKintaiDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('applyDateTime', $summary['申請日時']);
        $stmt->bindIntValue('kigyoCode', $summary['企業CD']);
        $stmt->bindStrValue('targetDate', $summary['年月日']);
        $stmt->bindIntValue('employeeCode', $summary['社員CD']);
        //登録処理
        $stmt->executeSql();
    }


    /**
     * [WB_勤怠実績ﾃﾞｰﾀ更新F]の登録処理。
     *
     * @param array  $summary              申請の概要情報
     * @param string $updateKintaiDateTime 勤怠更新日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWBKintaiUpdateTable(array $summary, string $updateKintaiDateTime)
    {
        //TODO: SQL構築（[B_勤怠実績申請F]を元に登録）
        $sql = <<<SQL
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $updateKintaiDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $summary['企業CD']);
        $stmt->bindStrValue('targetDate', $summary['年月日']);
        $stmt->bindIntValue('employeeCode', $summary['社員CD']);
        $stmt->bindStrValue('applyDateTime', $summary['申請日時']);
        //登録処理
        $stmt->executeSql();


        //TODO: SQL構築（[B_応援実績申請F]を元に登録）
        $sql = <<<SQL
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $updateKintaiDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $summary['企業CD']);
        $stmt->bindStrValue('targetDate', $summary['年月日']);
        $stmt->bindIntValue('employeeCode', $summary['社員CD']);
        $stmt->bindStrValue('applyDateTime', $summary['申請日時']);
        //登録処理
        $stmt->executeSql();
    }


    /**
     * [B_勤怠実績_勤怠申請承認時履歴]および[B_応援実績_勤怠申請承認時履歴]への登録処理。
     *
     * @param string $updateKintaiDateTime 勤怠更新日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertHistoryFromWorkHistory(string $updateKintaiDateTime)
    {
        $this->insertKintaiHistoryFromWorkHistory($updateKintaiDateTime);
        $this->insertOuenHistoryFromWorkHistory($updateKintaiDateTime);
    }

    /**
     * [WTB_勤怠実績_勤怠申請承認時履歴]から[B_勤怠実績_勤怠申請承認時履歴]への登録処理。
     *
     * @param string $updateKintaiDateTime 勤怠更新日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertKintaiHistoryFromWorkHistory(string $updateKintaiDateTime)
    {
        //SQL構築
        /* @noinspection SqlResolve シノニムの警告回避のため */
        $sql = <<<SQL
INSERT INTO [B_勤怠実績_勤怠申請承認時履歴] (
 [企業CD]
,[年月日]
,[社員CD]
,[申請日時]
,[勤務区分]
,[出勤時間]
,[退勤時間]
,[休憩1開始時間]
,[休憩1終了時間]
,[休憩2開始時間]
,[休憩2終了時間]
,[休憩3開始時間]
,[休憩3終了時間]
,[ユーザID]
,[更新日付]
)
 SELECT
 [企業CD]
,[年月日]
,[社員CD]
,[申請日時]
,[勤務区分]
,[出勤時間]
,[退勤時間]
,[休憩1開始時間]
,[休憩1終了時間]
,[休憩2開始時間]
,[休憩2終了時間]
,[休憩3開始時間]
,[休憩3終了時間]
,:userId AS ユーザID
,[作成日時] AS 更新日付
 FROM [WTB_勤怠実績_勤怠申請承認時履歴]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $updateKintaiDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        //登録処理
        $stmt->executeSql();
    }

    /**
     * [WTB_応援実績_勤怠申請承認時履歴]から[B_応援実績_勤怠申請承認時履歴]への登録処理。
     *
     * @param string $updateKintaiDateTime 勤怠更新日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertOuenHistoryFromWorkHistory(string $updateKintaiDateTime)
    {
        //SQL構築
        /* @noinspection SqlResolve シノニムの警告回避のため */
        $sql = <<<SQL
INSERT INTO [B_応援実績_勤怠申請承認時履歴] (
 [企業CD]
,[年月日]
,[社員CD]
,[申請日時]
,[店舗CD]
,[部署CD]
,[応援開始時間]
,[応援終了時間]
,[ユーザID]
,[更新日付]
)
 SELECT
 [企業CD]
,[年月日]
,[社員CD]
,[申請日時]
,[店舗CD]
,[部署CD]
,[応援開始時間]
,[応援終了時間]
,:userId AS ユーザID
,[作成日時] AS 更新日付
 FROM [WTB_応援実績_勤怠申請承認時履歴]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $updateKintaiDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        //登録処理
        $stmt->executeSql();
    }


    /**
     * [B_勤怠実績_勤怠申請承認時履歴]および[B_応援実績_勤怠申請承認時履歴]への登録処理。
     *
     * @param array  $summary        申請の概要情報
     * @param string $updateDateTime 更新日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertHistoryFromActualResult(array $summary, string $updateDateTime)
    {
        $this->insertKintaiHistoryFromActualResult($summary, $updateDateTime);
        $this->insertOuenHistoryFromActualResult($summary, $updateDateTime);
    }

    /**
     * [B_勤怠実績F]から[B_勤怠実績_勤怠申請承認時履歴]への登録処理。
     *
     * @param array  $summary        申請の概要情報
     * @param string $updateDateTime 更新日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertKintaiHistoryFromActualResult(array $summary, string $updateDateTime): void
    {
        //SQL構築
        /* @noinspection SqlResolve シノニムの警告回避のため */
        $sql = <<<SQL
INSERT INTO [B_勤怠実績_勤怠申請承認時履歴] (
 [企業CD]
,[年月日]
,[社員CD]
,[申請日時]
,[勤務区分]
,[出勤時間]
,[退勤時間]
,[休憩1開始時間]
,[休憩1終了時間]
,[休憩2開始時間]
,[休憩2終了時間]
,[休憩3開始時間]
,[休憩3終了時間]
,[ユーザID]
,[更新日付]
)
 SELECT
 [企業CD]
,[年月日]
,[社員CD]
,:applyDateTime AS 申請日時
,[勤務区分]
,[出勤時間]
,[退勤時間]
,[休憩1開始時間]
,[休憩1終了時間]
,[休憩2開始時間]
,[休憩2終了時間]
,[休憩3開始時間]
,[休憩3終了時間]
,:userId AS ユーザID
,:updateDateTime AS 更新日付
 FROM [B_勤怠実績F]
 WHERE [企業CD] = :kigyoCode
 AND [年月日] = :targetDate
 AND [社員CD] = :employeeCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $summary['企業CD']);
        $stmt->bindStrValue('targetDate', $summary['年月日']);
        $stmt->bindIntValue('employeeCode', $summary['社員CD']);
        $stmt->bindStrValue('applyDateTime', $summary['申請日時']);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        //登録処理
        $stmt->executeSql();
    }

    /**
     * [B_応援実績F]から[B_応援実績_勤怠申請承認時履歴]への登録処理。
     *
     * @param array  $summary        申請の概要情報
     * @param string $updateDateTime 更新日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertOuenHistoryFromActualResult(array $summary, string $updateDateTime): void
    {
        //SQL構築
        /* @noinspection SqlResolve シノニムの警告回避のため */
        $sql = <<<SQL
INSERT INTO [B_応援実績_勤怠申請承認時履歴] (
 [企業CD]
,[年月日]
,[社員CD]
,[申請日時]
,[店舗CD]
,[部署CD]
,[応援開始時間]
,[応援終了時間]
,[ユーザID]
,[更新日付]
)
 SELECT
 [企業CD]
,[年月日]
,[社員CD]
,:applyDateTime AS 申請日時
,[店舗CD]
,[部署CD]
,[応援開始時間]
,[応援終了時間]
,:userId AS ユーザID
,:updateDateTime AS 更新日付
 FROM [B_応援実績F]
 WHERE [企業CD] = :kigyoCode
 AND [年月日] = :targetDate
 AND [社員CD] = :employeeCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $summary['企業CD']);
        $stmt->bindStrValue('targetDate', $summary['年月日']);
        $stmt->bindIntValue('employeeCode', $summary['社員CD']);
        $stmt->bindStrValue('applyDateTime', $summary['申請日時']);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        //登録処理
        $stmt->executeSql();
    }


    /**
     * [B_勤怠実績申請F]の更新処理（承認済）。
     *
     * @param string $createDateTime [WTB_勤怠承認].[作成日時]
     * @param string $rowNumber      [WTB_勤怠承認].[行番号]
     * @param string $updateDateTime 更新日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateApproveStatus(string $createDateTime, string $rowNumber, string $updateDateTime)
    {
        $summary = $this->selectSearchMeisaiRow($createDateTime, $rowNumber);
        $this->updateKintaiApplyApproveStatus($summary, 1, '', $updateDateTime);
        $this->updateWorkApplyApproveStatus($createDateTime, $rowNumber, 1, $updateDateTime);
    }

    /**
     * [B_勤怠実績申請F]の更新処理（却下）。
     *
     * @param string $createDateTime [WTB_勤怠承認].[作成日時]
     * @param string $rowNumber      [WTB_勤怠承認].[行番号]
     * @param array  $summary        申請の概要情報
     * @param string $rejectReason   却下理由
     * @param string $updateDateTime 更新日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateRejectStatus(string $createDateTime, string $rowNumber, array $summary, string $rejectReason, string $updateDateTime)
    {
        $this->updateKintaiApplyApproveStatus($summary, 2, $rejectReason, $updateDateTime);
        $this->updateWorkApplyApproveStatus($createDateTime, $rowNumber, 2, $updateDateTime);
    }

    /**
     * [B_勤怠実績申請F]の更新処理。
     *
     * @param array  $summary        申請の概要情報
     * @param int    $approveStatus  承認ステータス
     * @param string $rejectReason   却下理由
     * @param string $updateDateTime 更新日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateKintaiApplyApproveStatus(array $summary, int $approveStatus, string $rejectReason, string $updateDateTime): void
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [B_勤怠実績申請F] SET
 [承認却下日時] = :updateDateTime
,[承認却下ユーザID] = :userId
,[承認ステータス] = :approveStatus
,[却下理由] = :rejectReason
 WHERE [企業CD] = :kigyoCode
 AND [年月日] = :targetDate
 AND [社員CD] = :employeeCode
 AND [申請日時] = :applyDateTime
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindIntValue('approveStatus', $approveStatus);
        $stmt->bindStrValue('rejectReason', $rejectReason);
        $stmt->bindIntValue('kigyoCode', $summary['企業CD']);
        $stmt->bindStrValue('targetDate', $summary['年月日']);
        $stmt->bindIntValue('employeeCode', $summary['社員CD']);
        $stmt->bindStrValue('applyDateTime', $summary['申請日時']);
        //更新処理
        $stmt->executeSql();
    }

    /**
     * [WTB_勤怠承認]の更新処理。
     *
     * @param string $createDateTime [WTB_勤怠承認].[作成日時]
     * @param string $rowNumber      [WTB_勤怠承認].[行番号]
     * @param int    $approveStatus  承認ステータス
     * @param string $updateDateTime 更新日時
     * @throws AspitDatabaseException
     */
    private function updateWorkApplyApproveStatus(string $createDateTime, string $rowNumber, int $approveStatus, string $updateDateTime)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WTB_勤怠承認] SET
 [承認却下日時] = :updateDateTime
,[承認却下ユーザID] = :userId
,[承認ステータス] = :approveStatus
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [行番号] = :rowNumber
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindIntValue('approveStatus', $approveStatus);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('rowNumber', $rowNumber);
        //更新処理
        $stmt->executeSql();
    }

    //endregion
}
