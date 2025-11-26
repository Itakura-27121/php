<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Kintai\Dao;

//インポート
use App\Common\Dao\Food\Kintai\BaseKintaiDao;
use App\Common\Dao\Food\Kintai\KintaiMasterDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\Food\Kintai\KintaiMaster;
use App\Common\Item\PagingItem;
use App\Controller\Food\Api\Dao\SelectboxBushoDao;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;


/**
 * 「勤怠承認」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 21.10.4  No.243 勤怠シフトアプリの開発 新規作成 by 吉村
 * @version  Rev 23.9.29  V2A9-854 自店交通費の仕様改修（s-1216） by 吉村
 * @version  Rev 23.11.15 V2A9-512 時間外計算機能の機能向上（s-1216）・help-9399 勤怠承認が反映しない件 の対応 by 吉村
 * @version  Rev 24.2.20  V2A9-496 応援データを考慮した勤怠承認機能の改修（s-1227） by 横尾
 * @version  Rev 24.6.17  V2A9-1012 休暇申請承認時の勤怠データ更新仕様改修（s-1311） by 白水
 * @version  Rev 25.2.12  V2A9-1158 勤怠シフトアプリの申請機能強化_フェーズ２（s-1176） by 吉村
 * @version  Rev 25.11.25 V2A9-1171 応援交通費の反映仕様改修（s-1387）by 藤原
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
     * 勤怠マスタの取得処理。
     *
     * @param string $kigyoCode 企業CD
     * @param string $tenpoCode 店舗CD
     * @return KintaiMaster 勤怠マスタのレコードデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectKintaiMaster(string $kigyoCode, string $tenpoCode): KintaiMaster
    {
        $dao = new KintaiMasterDao($this->info);
        $array = $dao->selectTmpKintaiMaster($kigyoCode, [$tenpoCode]);
        return $array[$tenpoCode];
    }

    /**
     * 基準日の取得処理。
     *
     * @param KintaiMaster $kintaiMaster 勤怠マスタのレコードデータ
     * @return string 基準日
     */
    public function selectDefaultDateByKintaiMaster(KintaiMaster $kintaiMaster): string
    {
        $dateChangeTime = $kintaiMaster->getByColName('日付切替時刻');
        $dateChangeKubun = $kintaiMaster->getByColName('日付切替区分');
        if ($dateChangeTime === '00:00') {
            return date_create()->format('Y/m/d');
        } else {
            if ($dateChangeKubun === '0') {
                if (date_create()->format('H:i') < $dateChangeTime) {
                    return date_create()->modify('-1 day')->format('Y/m/d');
                } else {
                    return date_create()->format('Y/m/d');
                }
            } else {
                if (date_create()->format('H:i') < $dateChangeTime) {
                    return date_create()->format('Y/m/d');
                } else {
                    return date_create()->modify('+1 day')->format('Y/m/d');
                }
            }
        }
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
,[表示用社員CD]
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
,[M_社員].[表示用社員CD]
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
 AND (
 ([M_社員].[社員区分] = 0 AND [B_勤怠実績申請F].[年月日] BETWEEN :targetDateFrom AND :targetDateTo)
 OR
 ([M_社員].[社員区分] IN (1,2) AND [B_勤怠実績申請F].[年月日] BETWEEN :targetDatePAFrom AND :targetDatePATo)
 )

SQL;
        $sql = str_replace('SELECT 0 AS 企業CD, 0 AS 店舗CD', $this->getSelectedTenpoSubQuery($criteria['fcmode'], TenpoKubun::ALL, $criteria['baseDate'], 'prefix'), $sql);

        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());
        $parameterInfoList->addStrValue('targetDateFrom', $criteria['targetDateFrom']);
        $parameterInfoList->addStrValue('targetDateTo', $criteria['targetDateTo']);
        $parameterInfoList->addStrValue('targetDatePAFrom', $criteria['targetDatePAFrom']);
        $parameterInfoList->addStrValue('targetDatePATo', $criteria['targetDatePATo']);

        //---------------------------------------------------------
        // ここまでがINSERT～SELECT～FROM～JOIN～WHERE句固定条件の部分
        // 残りの条件は後述
        //---------------------------------------------------------

        //--------------------
        // 承認担当
        //--------------------
        if ($criteria['approvalFilter'] === '1') {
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
                $aspitSession = $this->getAspitSession();
                if ($aspitSession->workUserType() === UserType::TENPO) {
                    switch ($criteria['targetFilter']) {
                        //抽出対象：自店舗所属の従業員のみを選択の場合
                        case ExistsFilter::NOT_EXISTS:
                            $sqlPartsList[] = "([M_店舗].[企業CD] = :kigyoCode_t$suffix AND [M_店舗].[店舗CD] = :tenpoCode_t$suffix)";
                            $parameterInfoList->addIntValue("kigyoCode_t$suffix", $kigyoCode);
                            $parameterInfoList->addIntValue("tenpoCode_t$suffix", $tenpoCode);
                            break;
                        //抽出対象：自店舗所属でない従業員のみを選択の場合
                        case ExistsFilter::EXISTS:
                            $sqlPartsList[] = "
                        ([M_店舗].[企業CD] = :kigyoCode_t$suffix AND [M_店舗].[店舗CD] != :tenpoCode_t$suffix
                            AND EXISTS(
                                SELECT * FROM [B_応援実績申請F] WITH(NOLOCK)
                                 WHERE [B_勤怠実績申請F].[企業CD] = [B_応援実績申請F].[企業CD]
                                 AND [B_勤怠実績申請F].[年月日] = [B_応援実績申請F].[年月日]
                                 AND [B_勤怠実績申請F].[社員CD] = [B_応援実績申請F].[社員CD]
                                 AND [B_勤怠実績申請F].[申請日時] = [B_応援実績申請F].[申請日時]
                                 AND [B_応援実績申請F].[店舗CD] = :ouenTenpoCode_t$suffix
                            )
                            AND EXISTS (
                                SELECT * FROM [M_勤怠申請承認設定] WITH(NOLOCK)
                                 WHERE [M_勤怠申請承認設定].[企業CD] = [M_社員].[企業CD]
                                 AND [M_勤怠申請承認設定].[社員CD] = [M_社員].[社員CD]
                                 AND [M_勤怠申請承認設定].[店舗承認フラグ] = 1
                            )
                        )";
                            $parameterInfoList->addIntValue("kigyoCode_t$suffix", $kigyoCode);
                            $parameterInfoList->addIntValue("tenpoCode_t$suffix", $tenpoCode);
                            $parameterInfoList->addIntValue("ouenTenpoCode_t$suffix", $tenpoCode);
                            break;
                        //抽出対象：全てを選択の場合
                        case ExistsFilter::ALL:
                            $sqlPartsList[] = "
                        ([M_店舗].[企業CD] = :kigyoCode_t$suffix
                            AND (
                                [M_店舗].[店舗CD] = :tenpoCode_t$suffix
                                OR (
                                    EXISTS(
                                        SELECT * FROM [B_応援実績申請F] WITH(NOLOCK)
                                         WHERE [B_勤怠実績申請F].[企業CD] = [B_応援実績申請F].[企業CD]
                                         AND [B_勤怠実績申請F].[年月日] = [B_応援実績申請F].[年月日]
                                         AND [B_勤怠実績申請F].[社員CD] = [B_応援実績申請F].[社員CD]
                                         AND [B_勤怠実績申請F].[申請日時] = [B_応援実績申請F].[申請日時]
                                         AND [B_応援実績申請F].[店舗CD] = :ouenTenpoCode_t$suffix
                                    )
                                    AND EXISTS (
                                        SELECT * FROM [M_勤怠申請承認設定] WITH(NOLOCK)
                                         WHERE [M_勤怠申請承認設定].[企業CD] = [M_社員].[企業CD]
                                         AND [M_勤怠申請承認設定].[社員CD] = [M_社員].[社員CD]
                                         AND [M_勤怠申請承認設定].[店舗承認フラグ] = 1
                                    )
                                )
                            )
                        )";
                            $parameterInfoList->addIntValue("kigyoCode_t$suffix", $kigyoCode);
                            $parameterInfoList->addIntValue("tenpoCode_t$suffix", $tenpoCode);
                            $parameterInfoList->addIntValue("ouenTenpoCode_t$suffix", $tenpoCode);
                            break;
                    }
                } else {
                    $sqlPartsList[] = "([M_店舗].[企業CD] = :kigyoCode_t$suffix AND [M_店舗].[店舗CD] = :tenpoCode_t$suffix)";
                    $parameterInfoList->addIntValue("kigyoCode_t$suffix", $kigyoCode);
                    $parameterInfoList->addIntValue("tenpoCode_t$suffix", $tenpoCode);
                }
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
            $sql .= ' AND [M_社員].[表示用社員CD] = :employeeCode';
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
,ROW_NUMBER() OVER (ORDER BY [承認却下日時] DESC,[店舗CD],[表示用社員CD],[申請日時]) AS 行番号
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
        $search = 'ORDER BY [承認却下日時] DESC,[店舗CD],[表示用社員CD],[申請日時]';
        switch ($sortOrder) {
            case '0':
                //従業員コード、申請日時
                $replace = 'ORDER BY [申請日時]';
                break;
            case '1':
                //従業員コード、申請日時
                $replace = 'ORDER BY [表示用社員CD],[申請日時]';
                break;
            case '2':
                //店舗コード、従業員コード、申請日時
                $replace = 'ORDER BY [店舗CD],[表示用社員CD],[申請日時]';
                break;
            case '3':
                //承認・却下日時（降順）、申請日時
                $replace = 'ORDER BY [承認却下日時] DESC,[申請日時]';
                break;
            case '4':
                //承認・却下日時（降順）、従業員コード、申請日時
                $replace = 'ORDER BY [承認却下日時] DESC,[表示用社員CD],[申請日時]';
                break;
            case '5':
            default:
                //承認・却下日時（降順）、店舗コード、従業員コード、申請日時
                $replace = 'ORDER BY [承認却下日時] DESC,[店舗CD],[表示用社員CD],[申請日時]';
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
,[表示用社員CD]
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
     * ※申請取消により実績申請Fが存在しなくなっている場合、レコードを取得しない。
     *
     * @param string $createDateTime [WTB_勤怠承認].[作成日時]
     * @param string $rowNumber      [WTB_勤怠承認].[行番号]
     * @return array 検索結果
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSearchMeisaiRow(string $createDateTime, string $rowNumber): array
    {
        //SQL構築(表示用リスト取得)
        /* @noinspection SqlResolve シノニムの警告回避のため */
        $sql = <<<SQL
SELECT
 [WTB_勤怠承認].[企業CD]
,[WTB_勤怠承認].[年月日]
,[WTB_勤怠承認].[社員CD]
,[WTB_勤怠承認].[申請日時]
,[WTB_勤怠承認].[申請理由]
,[WTB_勤怠承認].[承認却下日時]
,[WTB_勤怠承認].[承認却下ユーザID]
,[WTB_勤怠承認].[承認ステータス]
,CASE [WTB_勤怠承認].[承認ステータス] WHEN 0 THEN '未承認' WHEN 1 THEN '承認済' WHEN 2 THEN '却下' END AS 承認ステータス名称
,[WTB_勤怠承認].[氏名]
,[WTB_勤怠承認].[社員区分]
,CASE [WTB_勤怠承認].[社員区分] WHEN 0 THEN '社員' WHEN 1 THEN 'パート' WHEN 2 THEN 'アルバイト' END AS 従業員区分名称
,[WTB_勤怠承認].[店舗CD]
,[WTB_勤怠承認].[店舗名称]
,[WTB_勤怠承認].[部署名称]
,[WTB_勤怠承認].[行番号]
,CASE WHEN [VM_勤怠基本勤務区分設定2018].[企業CD] IS NULL THEN 1 ELSE 0 END AS [出勤ﾌﾗｸﾞ]
 FROM [WTB_勤怠承認] WITH(NOLOCK)
 INNER JOIN [B_勤怠実績申請F] WITH(NOLOCK)
 ON [B_勤怠実績申請F].[企業CD] = [WTB_勤怠承認].[企業CD]
 AND [B_勤怠実績申請F].[年月日] = [WTB_勤怠承認].[年月日]
 AND [B_勤怠実績申請F].[社員CD] = [WTB_勤怠承認].[社員CD]
 AND [B_勤怠実績申請F].[申請日時] = [WTB_勤怠承認].[申請日時]
 LEFT JOIN [VM_勤怠基本勤務区分設定2018] WITH(NOLOCK)
 ON [VM_勤怠基本勤務区分設定2018].[企業CD] = [WTB_勤怠承認].[企業CD]
 AND [VM_勤怠基本勤務区分設定2018].[店舗CD] = [WTB_勤怠承認].[店舗CD]
 AND [VM_勤怠基本勤務区分設定2018].[区分] = [B_勤怠実績申請F].[勤務区分]
 AND [VM_勤怠基本勤務区分設定2018].[種別] = 0
 WHERE [WTB_勤怠承認].[作成日時] = :createDateTime
 AND [WTB_勤怠承認].[AspitID] = :aspitId
 AND [WTB_勤怠承認].[行番号] = :rowNumber
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('rowNumber', $rowNumber);
        try {
            //１行の全項目取得
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $ignore) {
            return [];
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
,[勤務区分]
,勤務区分設定.名称 AS 勤務区分名称
,勤務区分設定.種別 AS 勤務区分種別
 FROM [B_勤怠実績F] WITH(NOLOCK)
 LEFT JOIN (
SELECT
 ISNULL(M_勤怠基本勤務区分設定_企業固定.区分, M_勤怠基本勤務区分設定.区分) AS 区分
,ISNULL(M_勤怠基本勤務区分設定_企業固定.名称, M_勤怠基本勤務区分設定.名称) AS 名称
,ISNULL(M_勤怠基本勤務区分設定_企業固定.種別, M_勤怠基本勤務区分設定.種別) AS 種別
 FROM M_勤怠基本勤務区分設定 WITH(NOLOCK)
 LEFT JOIN M_勤怠基本勤務区分設定_企業固定 WITH(NOLOCK)
 ON M_勤怠基本勤務区分設定_企業固定.区分 = M_勤怠基本勤務区分設定.区分
 AND M_勤怠基本勤務区分設定_企業固定.企業CD = :kigyoCode_1
 WHERE M_勤怠基本勤務区分設定.企業CD IN (0, :kigyoCode_2)
 AND ISNULL(M_勤怠基本勤務区分設定_企業固定.分類, M_勤怠基本勤務区分設定.分類) <> 0
) AS 勤務区分設定
 ON 勤務区分設定.区分 = [勤務区分]
 WHERE [企業CD] = :kigyoCode_3
 AND [年月日] = :targetDate
 AND [社員CD] = :employeeCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
        $stmt->bindIntValue('kigyoCode_2', $kigyoCode);
        $stmt->bindIntValue('kigyoCode_3', $kigyoCode);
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
,[勤務区分]
,勤務区分設定.名称 AS 勤務区分名称
,勤務区分設定.種別 AS 勤務区分種別
 FROM [B_勤怠実績_勤怠申請承認時履歴] WITH(NOLOCK)
 LEFT JOIN (
SELECT
 ISNULL(M_勤怠基本勤務区分設定_企業固定.区分, M_勤怠基本勤務区分設定.区分) AS 区分
,ISNULL(M_勤怠基本勤務区分設定_企業固定.名称, M_勤怠基本勤務区分設定.名称) AS 名称
,ISNULL(M_勤怠基本勤務区分設定_企業固定.種別, M_勤怠基本勤務区分設定.種別) AS 種別
 FROM M_勤怠基本勤務区分設定 WITH(NOLOCK)
 LEFT JOIN M_勤怠基本勤務区分設定_企業固定 WITH(NOLOCK)
 ON M_勤怠基本勤務区分設定_企業固定.区分 = M_勤怠基本勤務区分設定.区分
 AND M_勤怠基本勤務区分設定_企業固定.企業CD = :kigyoCode_1
 WHERE M_勤怠基本勤務区分設定.企業CD IN (0, :kigyoCode_2)
 AND ISNULL(M_勤怠基本勤務区分設定_企業固定.分類, M_勤怠基本勤務区分設定.分類) <> 0
) AS 勤務区分設定
 ON 勤務区分設定.区分 = [勤務区分]
 WHERE [企業CD] = :kigyoCode_3
 AND [年月日] = :targetDate
 AND [社員CD] = :employeeCode
 AND [申請日時] = :applyDateTime
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
        $stmt->bindIntValue('kigyoCode_2', $kigyoCode);
        $stmt->bindIntValue('kigyoCode_3', $kigyoCode);
        $stmt->bindStrValue('targetDate', $targetDate);
        $stmt->bindIntValue('employeeCode', $employeeCode);
        $stmt->bindStrValue('applyDateTime', $applyDateTime);
        //１行の全項目取得
        return $stmt->selectFirstRow();
    }

    /**
     * [B_応援実績F]取得処理
     *
     * [B_応援実績F].[応援開始時間] = '99:99'は応援開始時間としては未入力と同じように扱う
     * ※『help-12140 勤怠承認がエラーになり承認できない』の対応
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
,CASE WHEN [B_応援実績F].[応援開始時間] = '99:99' THEN '' ELSE [B_応援実績F].[応援開始時間] END AS 出勤時間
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
 CASE WHEN (CASE WHEN [B_応援実績F].[応援開始時間] = '' OR [B_応援実績F].[応援開始時間] = '99:99' THEN [B_応援実績F].[応援終了時間] ELSE [B_応援実績F].[応援開始時間] END) < :workTimeF THEN 1 ELSE 0 END
,CASE WHEN [B_応援実績F].[応援開始時間] = '' OR [B_応援実績F].[応援開始時間] = '99:99' THEN [B_応援実績F].[応援終了時間] ELSE [B_応援実績F].[応援開始時間] END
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
        $applyData = $kintaiData + ['店舗CD'    => '0', '店舗名称' => $summary['店舗名称'],
                                    '部署CD'    => '0', '部署名称' => $summary['部署名称'],
                                    'cellClass' => ['name', 'name', 'time', 'time', 'time', 'time', 'time', 'time', 'time', 'time'],];
        if ($actualResultList) {
            $actualResult = $actualResultList[0];
            $usedIndexList[] = 0;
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
            if ($ouenData['実績応援店舗CD'] || $ouenData['実績応援開始時間'] || $ouenData['実績応援終了時間']) {
                for ($index = 0; $index < $actualResultCount; $index++) {
                    if ($ouenData['実績応援店舗CD'] == $actualResultList[$index]['店舗CD'] &&
                        $ouenData['実績応援開始時間'] == $actualResultList[$index]['出勤時間'] &&
                        $ouenData['実績応援終了時間'] == $actualResultList[$index]['退勤時間'] &&
                        !in_array($index, $usedIndexList)) {
                        $actualResult = $actualResultList[$index];
                        $usedIndexList[] = $index;
                        break;
                    }
                }
            }
            if ($actualResult) {
                if ($applyData['店舗CD'] !== $actualResult['店舗CD']) $applyData['cellClass'][0] .= ' different';
                if ($applyData['部署CD'] !== $actualResult['部署CD']) $applyData['cellClass'][1] .= ' different';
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
                    '店舗CD'        => $actualResult['店舗CD'],
                    '店舗名称'      => $actualResult['店舗名称'],
                    '部署CD'        => $actualResult['部署CD'],
                    '部署名称'      => $actualResult['部署名称'],
                    '出勤時間'      => '',
                    '退勤時間'      => '',
                    '休憩1開始時間' => '',
                    '休憩1終了時間' => '',
                    '休憩2開始時間' => '',
                    '休憩2終了時間' => '',
                    '休憩3開始時間' => '',
                    '休憩3終了時間' => '',
                    'cellClass'     => ['name', 'name', 'time', 'time', 'time', 'time', 'time', 'time', 'time', 'time']
                ];
                for ($i = 0; $i < 10; $i++) {
                    $removedData['cellClass'][$i] .= ' removed';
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
,[勤務区分]
,勤務区分設定.名称 AS 勤務区分名称
,勤務区分設定.種別 AS 勤務区分種別
 FROM [B_勤怠実績申請F] WITH(NOLOCK)
 LEFT JOIN (
SELECT
 ISNULL(M_勤怠基本勤務区分設定_企業固定.区分, M_勤怠基本勤務区分設定.区分) AS 区分
,ISNULL(M_勤怠基本勤務区分設定_企業固定.名称, M_勤怠基本勤務区分設定.名称) AS 名称
,ISNULL(M_勤怠基本勤務区分設定_企業固定.種別, M_勤怠基本勤務区分設定.種別) AS 種別
 FROM M_勤怠基本勤務区分設定 WITH(NOLOCK)
 LEFT JOIN M_勤怠基本勤務区分設定_企業固定 WITH(NOLOCK)
 ON M_勤怠基本勤務区分設定_企業固定.区分 = M_勤怠基本勤務区分設定.区分
 AND M_勤怠基本勤務区分設定_企業固定.企業CD = :kigyoCode_1
 WHERE M_勤怠基本勤務区分設定.企業CD IN (0, :kigyoCode_2)
 AND ISNULL(M_勤怠基本勤務区分設定_企業固定.分類, M_勤怠基本勤務区分設定.分類) <> 0
) AS 勤務区分設定
 ON 勤務区分設定.区分 = [勤務区分]
 WHERE [企業CD] = :kigyoCode_3
 AND [年月日] = :targetDate
 AND [社員CD] = :employeeCode
 AND [申請日時] = :applyDateTime
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
        $stmt->bindIntValue('kigyoCode_2', $kigyoCode);
        $stmt->bindIntValue('kigyoCode_3', $kigyoCode);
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
,[B_応援実績申請F].[実績応援店舗CD]
,[B_応援実績申請F].[実績応援開始時間]
,[B_応援実績申請F].[実績応援終了時間]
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
 CASE WHEN [B_応援実績申請F].[実績応援開始時間] < :workTimeF_1 THEN 1 ELSE 0 END
,[B_応援実績申請F].[実績応援開始時間]
,CASE WHEN [B_応援実績申請F].[応援開始時間] < :workTimeF_2 THEN 1 ELSE 0 END
,[B_応援実績申請F].[応援開始時間]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindStrValue('targetDate', $targetDate);
        $stmt->bindIntValue('employeeCode', $employeeCode);
        $stmt->bindStrValue('applyDateTime', $applyDateTime);
        $stmt->bindStrValue('workTimeF_1', $workTimeF);
        $stmt->bindStrValue('workTimeF_2', $workTimeF);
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
        /* @noinspection SqlResolve シノニムの警告回避のため */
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

        /* @noinspection SqlResolve シノニムの警告回避のため */
        /* @noinspection SqlConstantExpression [B_勤怠実績締F].[締年月度PA]はNOT NULLのため「AND [B_勤怠実績締F].[締年月度PA] IS NOT NULL」は削除できるが保留 */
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
     * 申請者が実績申請の日付時点で企業に所属しているかのチェック処理。
     *
     * @param array $summary 申請の概要情報
     * @return bool 実績申請の日付時点で企業に所属している場合True
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistShainBelongToKigyo(array $summary): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT * FROM [M_社員] WITH(NOLOCK)
 INNER JOIN [M_勤怠基本] WITH(NOLOCK)
    ON [M_勤怠基本].[企業CD] = [M_社員].[企業CD]
 WHERE [M_社員].[企業CD] = :kigyoCode
   AND [M_社員].[社員CD] = :shainCode
   AND FORMAT(DATEADD(DAY, -1 * [M_勤怠基本].[入社前猶予期間], [M_社員].[入社年月日]), 'yyyy/MM/dd') <= :targetDate_1
   AND CASE WHEN [M_社員].[退社年月日] = '9999/99/99'
            THEN [M_社員].[退社年月日]
            ELSE FORMAT(DATEADD(DAY, [M_勤怠基本].[退社後猶予期間], [M_社員].[退社年月日]), 'yyyy/MM/dd')
       END >= :targetDate_2
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $summary['企業CD']);
        $stmt->bindIntValue('shainCode', $summary['社員CD']);
        $stmt->bindStrValue('targetDate_1', $summary['年月日']);
        $stmt->bindStrValue('targetDate_2', $summary['年月日']);
        return $stmt->selectExistData();
    }

    /**
     * [B_応援実績申請F].[実績応援開始時間]に紐づけ可能な[B_応援実績F]の存在チェック処理。
     *
     * 全て紐づく場合にtrueのため、[B_応援実績F]に結びつかない非nullの[実績応援開始時間]が一つでもあればfalse。
     * ※勤怠実績が紐づかない場合はtrueを返す（紐づけ可能な実績応援開始時間が無いのでALLOK扱い）。
     *
     * @param array $summary 申請の概要情報
     * @return bool [実績応援開始時間]に全て[B_応援実績F]が紐づく場合true
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistAllApplyOuenSource(array $summary): bool
    {
        /* @noinspection SqlResolve シノニムの警告回避のため */
        //SQL構築
        $sql = <<<SQL
SELECT * FROM [B_勤怠実績申請F]
 INNER JOIN [B_応援実績申請F]
 ON [B_応援実績申請F].[企業CD] = [B_勤怠実績申請F].[企業CD]
 AND [B_応援実績申請F].[年月日] = [B_勤怠実績申請F].[年月日]
 AND [B_応援実績申請F].[社員CD] = [B_勤怠実績申請F].[社員CD]
 AND [B_応援実績申請F].[申請日時] = [B_勤怠実績申請F].[申請日時]
 WHERE [B_勤怠実績申請F].[企業CD] = :kigyoCode
 AND [B_勤怠実績申請F].[年月日] = :targetDate
 AND [B_勤怠実績申請F].[社員CD] = :employeeCode
 AND [B_勤怠実績申請F].[申請日時] = :applyDateTime
 AND ([B_応援実績申請F].[実績応援開始時間] > '' OR [B_応援実績申請F].[実績応援終了時間] > '')
 AND EXISTS (
SELECT * FROM [B_勤怠実績F] WITH(NOLOCK)
 WHERE [B_勤怠実績F].[企業CD] = [B_勤怠実績申請F].[企業CD]
 AND [B_勤怠実績F].[年月日] = [B_勤怠実績申請F].[年月日]
 AND [B_勤怠実績F].[社員CD] = [B_勤怠実績申請F].[社員CD]
)
 AND NOT EXISTS (
SELECT * FROM [B_応援実績F]
 WHERE [B_応援実績F].[企業CD] = [B_応援実績申請F].[企業CD]
 AND [B_応援実績F].[年月日] = [B_応援実績申請F].[年月日]
 AND [B_応援実績F].[社員CD] = [B_応援実績申請F].[社員CD]
 AND [B_応援実績F].[店舗CD] = [B_応援実績申請F].[実績応援店舗CD]
 AND [B_応援実績F].[応援開始時間] = [B_応援実績申請F].[実績応援開始時間]
 AND [B_応援実績F].[応援終了時間] = [B_応援実績申請F].[実績応援終了時間]
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $summary['企業CD']);
        $stmt->bindStrValue('targetDate', $summary['年月日']);
        $stmt->bindIntValue('employeeCode', $summary['社員CD']);
        $stmt->bindStrValue('applyDateTime', $summary['申請日時']);
        //１件でも紐づかないものがあればfalseなの反転
        return !$stmt->selectExistData();
    }

    /**
     * [B_勤怠実績計算処理管理]の処理中レコード存在チェック処理。
     *
     * @param array $summary 申請の概要情報
     * @return bool [B_勤怠実績計算処理管理]の処理中レコードが存在する場合true
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistCalculating(array $summary): bool
    {
        //SQL構築
        $sql = "SELECT * FROM [B_勤怠実績計算処理管理] WHERE [企業CD] = :kigyoCode AND [処理開始日時] > ''";
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $summary['企業CD']);
        //存在チェック
        return $stmt->selectExistData();
    }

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
,[ユーザID]
,[更新日付]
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
,[ﾕｰｻﾞID]
,[更新日付]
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
,[ユーザID]
,[更新日付]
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
,[ﾕｰｻﾞID]
,[更新日付]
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
        $dao = new KintaiMasterDao($this->info);
        $array = $dao->selectTmpKintaiMaster($summary['企業CD'], [$summary['店舗CD']]);
        $kintaiMaster = $array[$summary['店舗CD']];
        if ($summary['社員区分'] === '0') {
            $summary['月度'] = $this->getGetsudo($summary['年月日'], $kintaiMaster->getByColName('締日'), $kintaiMaster->getByColName('月度ﾌﾗｸﾞ'));
        } else {
            $summary['月度'] = $this->getGetsudo($summary['年月日'], $kintaiMaster->getByColName('締日PA'), $kintaiMaster->getByColName('月度ﾌﾗｸﾞPA'));
        }

        //[WB_勤怠実績ﾃﾞｰﾀ更新F]事前削除
        $sql = 'DELETE FROM [WB_勤怠実績ﾃﾞｰﾀ更新F] WHERE [作成日時] = :createDateTime AND [AspitID] = :aspitId';
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $updateKintaiDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->executeSql();

        //[B_勤怠実績申請F]と[B_応援実績申請F]より、[WB_勤怠実績ﾃﾞｰﾀ更新F]登録
        $this->insertWBKintaiUpdateTableFromApplyKintai($summary, $updateKintaiDateTime);
        //休暇申請時は[WB_勤怠実績ﾃﾞｰﾀ更新F]に応援データを登録しない
        if ($summary['出勤ﾌﾗｸﾞ'] === '0') {
            $this->insertWBKintaiUpdateTableFromApplyOuen($summary, $updateKintaiDateTime);
        }
        //『他店応援ありで交通費加算区分＝０の場合の交通費クリア更新』
        $this->updateWorkForKintaiResultUpdateTrafficCost($updateKintaiDateTime);
    }

    /**
     * [WB_勤怠実績ﾃﾞｰﾀ更新F]の登録処理（[B_勤怠実績申請F]より）。
     *
     * @param array  $summary              申請の概要情報
     * @param string $updateKintaiDateTime 勤怠更新日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWBKintaiUpdateTableFromApplyKintai(array $summary, string $updateKintaiDateTime): void
    {
        /* @noinspection SqlResolve シノニムの警告回避のため */
        /* @noinspection SqlConstantExpression おそらく誤検知が含まれるため抑制 */
        //SQL構築（[B_勤怠実績申請F]を元に登録）
        $sql = <<<SQL
INSERT INTO [WB_勤怠実績ﾃﾞｰﾀ更新F] (
 [作成日時]
,[AspitID]
,[対象ﾌﾗｸﾞ]
,[応援ﾌﾗｸﾞ]
,[勤怠ﾁｪｯｸ区分]
,[確認ﾌﾗｸﾞ]
,[企業CD]
,[FCｵｰﾅｰ企業CD]
,[ＦＣ店舗設定]
,[社員CD]
,[氏名]
,[社員区分]
,[年月日]
,[適用区分]
,[祝祭日ﾌﾗｸﾞ]
,[店舗CD]
,[部署CD]
,[業態CD]
,[勤務区分]
,[出勤ﾌﾗｸﾞ]
,[打刻出勤時間]
,[打刻退勤時間]
,[打刻休憩1開始時間]
,[打刻休憩1終了時間]
,[打刻休憩2開始時間]
,[打刻休憩2終了時間]
,[打刻休憩3開始時間]
,[打刻休憩3終了時間]
,[出勤時間]
,[退勤時間]
,[休憩1開始時間]
,[休憩1終了時間]
,[休憩2開始時間]
,[休憩2終了時間]
,[休憩3開始時間]
,[休憩3終了時間]
,[実労働時間]
,[単価1時間]
,[単価2時間]
,[単価3時間]
,[単価4時間]
,[休憩1時間]
,[休憩2時間]
,[休憩3時間]
,[ｶｳﾝﾄ1]
,[ｶｳﾝﾄ2]
,[ｶｳﾝﾄ3]
,[ｶｳﾝﾄ4]
,[ｶｳﾝﾄ5]
,[応援区分]
,[応援ﾃﾞｰﾀﾌﾗｸﾞ]
,[応援先店舗CD]
,[応援先部署CD]
,[応援先業態CD]
,[応援先FCｵｰﾅｰ企業CD]
,[応援交通費]
,[交通費支払元]
,[勤怠締集計]
,[勤怠締企業]
,[WEB修正区分]
,[店舗確認済]
,[打刻差異]
,[出勤時間まるめ]
,[休憩時間まるめ]
,[日付切替時刻]
,[ｼﾌﾄ反映ﾌﾗｸﾞ]
,[ｼﾌﾄ反映済]
,[退勤時間まるめ]
,[交通費区分]
,[社員交通費]
,[自店交通費]
,[交通費加算区分]
,[修正ﾌﾗｸﾞ]
,[部署管理単位]
,[時間表示方法]
,[交通費変更フラグ]
,[応援交通費変更フラグ]
,[交通費支払元変更フラグ]
,[打刻なしﾌﾗｸﾞ]
,[調整処理ﾌﾗｸﾞ]
,[再計算対象ﾌﾗｸﾞ]
,[有休残日数]
,[所定内残業時間]
,[遅刻早退時間]
,[調整金額1]
,[調整金額2]
,[調整金額3]
,[備考]
,[表示用社員CD]
,[基本単価]
,[時間帯1単価]
,[時間帯2単価]
,[時間帯3単価]
,[時間帯4単価]
,[残業単価]
,[休出単価]
,[ﾏｽﾀ単価]
,[ﾏｽﾀ1単価]
,[ﾏｽﾀ2単価]
,[ﾏｽﾀ3単価]
,[ﾏｽﾀ4単価]
,[ﾕｰｻﾞID]
)
 SELECT
 :createDateTime AS [作成日時]
,:aspitId AS [AspitID]
,1 AS [対象ﾌﾗｸﾞ]
,0 AS [応援ﾌﾗｸﾞ]
,[M_企業修正].[勤怠確認区分] AS [勤怠ﾁｪｯｸ区分]
,CASE WHEN [B_勤怠実績F].[確認ﾌﾗｸﾞ] IS NULL THEN 0 ELSE [B_勤怠実績F].[確認ﾌﾗｸﾞ] END AS [確認ﾌﾗｸﾞ]
,[B_勤怠実績申請F].[企業CD]
,[M_店舗].[FCｵｰﾅｰ企業CD]
,[M_企業修正].[ＦＣ店舗設定]
,[B_勤怠実績申請F].[社員CD]
,[M_社員].[氏名]
,[M_社員].[社員区分]
,[B_勤怠実績申請F].[年月日]
,ISNULL([TMP_日別店舗別単価時間設定].[適用区分], 0) AS [適用区分]
,CASE WHEN EXISTS (SELECT * FROM [M_祝祭日] WHERE [M_祝祭日].[年月日] = [B_勤怠実績申請F].[年月日]) THEN 1 ELSE 0 END AS [祝祭日ﾌﾗｸﾞ]
,CASE WHEN [M_社員].[新店舗開始日] <= [B_勤怠実績申請F].[年月日] THEN [M_社員].[新店舗CD] ELSE [M_社員].[店舗CD] END AS [店舗CD]
,CASE WHEN [M_社員].[新店舗開始日] <= [B_勤怠実績申請F].[年月日] THEN [M_社員].[新部署CD] ELSE [M_社員].[部署CD] END AS [部署CD]
,[M_店舗].[業態CD]
,[B_勤怠実績申請F].[勤務区分]
,CASE WHEN [VM_勤怠基本勤務区分設定2018].[企業CD] IS NULL THEN 1 ELSE 0 END AS [出勤ﾌﾗｸﾞ]
,ISNULL([B_勤怠実績F].[打刻出勤時間], '') AS 打刻出勤時間
,[B_勤怠実績F].[打刻退勤時間]
,[B_勤怠実績F].[打刻休憩1開始時間]
,[B_勤怠実績F].[打刻休憩1終了時間]
,[B_勤怠実績F].[打刻休憩2開始時間]
,[B_勤怠実績F].[打刻休憩2終了時間]
,[B_勤怠実績F].[打刻休憩3開始時間]
,[B_勤怠実績F].[打刻休憩3終了時間]
,CASE WHEN [VM_勤怠基本勤務区分設定2018].[種別] = 0 THEN [B_勤怠実績申請F].[出勤時間] ELSE '' END AS [出勤時間]
,CASE WHEN [VM_勤怠基本勤務区分設定2018].[種別] = 0 THEN [B_勤怠実績申請F].[退勤時間] ELSE '' END AS [退勤時間]
,CASE WHEN [VM_勤怠基本勤務区分設定2018].[種別] = 0 THEN [B_勤怠実績申請F].[休憩1開始時間] ELSE '' END AS [休憩1開始時間]
,CASE WHEN [VM_勤怠基本勤務区分設定2018].[種別] = 0 THEN [B_勤怠実績申請F].[休憩1終了時間] ELSE '' END AS [休憩1終了時間]
,CASE WHEN [VM_勤怠基本勤務区分設定2018].[種別] = 0 THEN [B_勤怠実績申請F].[休憩2開始時間] ELSE '' END AS [休憩2開始時間]
,CASE WHEN [VM_勤怠基本勤務区分設定2018].[種別] = 0 THEN [B_勤怠実績申請F].[休憩2終了時間] ELSE '' END AS [休憩2終了時間]
,CASE WHEN [VM_勤怠基本勤務区分設定2018].[種別] = 0 THEN [B_勤怠実績申請F].[休憩3開始時間] ELSE '' END AS [休憩3開始時間]
,CASE WHEN [VM_勤怠基本勤務区分設定2018].[種別] = 0 THEN [B_勤怠実績申請F].[休憩3終了時間] ELSE '' END AS [休憩3終了時間]
,0 AS [実労働時間]
,0 AS [単価1時間]
,0 AS [単価2時間]
,0 AS [単価3時間]
,0 AS [単価4時間]
,0 AS [休憩1時間]
,0 AS [休憩2時間]
,0 AS [休憩3時間]
,CASE WHEN [VM_勤怠基本勤務区分設定2018].[種別] = 0 THEN [B_勤怠実績F].[ｶｳﾝﾄ1] ELSE 0 END AS [ｶｳﾝﾄ1]
,CASE WHEN [VM_勤怠基本勤務区分設定2018].[種別] = 0 THEN [B_勤怠実績F].[ｶｳﾝﾄ2] ELSE 0 END AS [ｶｳﾝﾄ2]
,CASE WHEN [VM_勤怠基本勤務区分設定2018].[種別] = 0 THEN [B_勤怠実績F].[ｶｳﾝﾄ3] ELSE 0 END AS [ｶｳﾝﾄ3]
,CASE WHEN [VM_勤怠基本勤務区分設定2018].[種別] = 0 THEN [B_勤怠実績F].[ｶｳﾝﾄ4] ELSE 0 END AS [ｶｳﾝﾄ4]
,CASE WHEN [VM_勤怠基本勤務区分設定2018].[種別] = 0 THEN [B_勤怠実績F].[ｶｳﾝﾄ5] ELSE 0 END AS [ｶｳﾝﾄ5]
,[M_社員].[応援区分]
,0 AS [応援ﾃﾞｰﾀﾌﾗｸﾞ]
,0 AS [応援先店舗CD]
,0 AS [応援先部署CD]
,0 AS [応援先業態CD]
,0 AS [応援先FCｵｰﾅｰ企業CD]
,0 AS [応援交通費]
,0 AS [交通費支払元]
,CASE WHEN [B_勤怠実績締集計F].[年月] IS NULL THEN 0 ELSE 1 END AS [勤怠締集計]
,CASE WHEN (CASE WHEN [M_社員].[社員区分] = 0 THEN 勤怠実績締F_企業.[締年月度] ELSE 勤怠実績締F_企業.[締年月度PA] END) IS NULL
 THEN 0
 ELSE 1
 END AS [勤怠締企業]
,[TMP_店舗別勤怠基本].[WEB修正区分] * :isTenpo_1 AS [WEB修正区分]
,CASE WHEN [B_勤怠実績確認F].[企業CD] IS NULL THEN 0 ELSE 1 END AS [店舗確認済]
,0 AS [打刻差異]
,[TMP_店舗別勤怠基本].[出勤時間まるめ分] AS [出勤時間まるめ]
,[TMP_店舗別勤怠基本].[休憩時間まるめ分] AS [休憩時間まるめ]
,[TMP_店舗別勤怠基本].[日付切替時刻]
,[TMP_店舗別勤怠基本].[ｼﾌﾄ反映ﾌﾗｸﾞ]
,0 AS [ｼﾌﾄ反映済]
,[TMP_店舗別勤怠基本].[退勤時間まるめ分] AS [退勤時間まるめ]
,[M_社員].[交通費区分]
,CASE WHEN [M_社員].[交通費適用区分] = 2
 THEN CEILING((CASE WHEN [TMP_店舗別勤怠基本].[ﾏｲｶｰ交通費単価切替日] <= [B_勤怠実績申請F].[年月日] THEN [TMP_店舗別勤怠基本].[ﾘｯﾀｰ新単価] ELSE [TMP_店舗別勤怠基本].[ﾘｯﾀｰ旧単価] END) * [M_社員].[通勤距離] / (CASE WHEN [TMP_店舗別勤怠基本].[走行距離] = 0 THEN 1 ELSE [TMP_店舗別勤怠基本].[走行距離] END))
 ELSE (CASE WHEN [M_社員].[新交通費開始日] <= [B_勤怠実績申請F].[年月日] THEN [M_社員].[新交通費] ELSE [M_社員].[交通費] END)
 END AS [社員交通費]
,CASE WHEN [B_勤怠実績F].[交通費] IS NULL OR ([B_勤怠実績F].[交通費] = 0 AND ISNULL([B_勤怠実績F].[交通費変更フラグ], 0) = 0)
 THEN
  CASE WHEN [M_社員].[交通費適用区分] = 2
  THEN CEILING((CASE WHEN [TMP_店舗別勤怠基本].[ﾏｲｶｰ交通費単価切替日] <= [B_勤怠実績申請F].[年月日] THEN [TMP_店舗別勤怠基本].[ﾘｯﾀｰ新単価] ELSE [TMP_店舗別勤怠基本].[ﾘｯﾀｰ旧単価] END) * [M_社員].[通勤距離] / (CASE WHEN [TMP_店舗別勤怠基本].[走行距離] = 0 THEN 1 ELSE [TMP_店舗別勤怠基本].[走行距離] END))
  ELSE (CASE WHEN [M_社員].[新交通費開始日] <= [B_勤怠実績申請F].[年月日] THEN [M_社員].[新交通費] ELSE [M_社員].[交通費] END)
  END
 ELSE [B_勤怠実績F].[交通費]
 END AS [自店交通費]
,[TMP_店舗別勤怠基本].[交通費加算区分]
,0 AS [修正ﾌﾗｸﾞ]
,[TMP_店舗別勤怠基本].[部署管理単位]
,[TMP_店舗別勤怠基本].[時間表示方法]
,ISNULL([B_勤怠実績F].[交通費変更フラグ], 0) AS [交通費変更フラグ]
,0 AS [応援交通費変更フラグ]
,0 AS [交通費支払元変更フラグ]
,ISNULL([B_勤怠実績F].[打刻なしﾌﾗｸﾞ], 1) AS [打刻なしﾌﾗｸﾞ]
,0 AS [調整処理ﾌﾗｸﾞ]
,1 AS [再計算対象ﾌﾗｸﾞ]
,ISNULL(B_期間別有休残F.現在有休残日数, 0) AS [有休残日数]
,0 AS [所定内残業時間]
,0 AS [遅刻早退時間]
,CASE WHEN [VM_勤怠基本勤務区分設定2018].[種別] = 0 THEN ISNULL([B_勤怠実績F].[調整金額1], 0) ELSE 0 END AS [調整金額1]
,CASE WHEN [VM_勤怠基本勤務区分設定2018].[種別] = 0 THEN ISNULL([B_勤怠実績F].[調整金額2], 0) ELSE 0 END AS [調整金額2]
,CASE WHEN [VM_勤怠基本勤務区分設定2018].[種別] = 0 THEN ISNULL([B_勤怠実績F].[調整金額3], 0) ELSE 0 END AS [調整金額3]
,[B_勤怠実績F].[備考]
,[M_社員].[表示用社員CD]
,ISNULL([B_勤怠実績F].[基本単価], 0) AS [基本単価]
,ISNULL([B_勤怠実績F].[時間帯1単価], 0) AS [時間帯1単価]
,ISNULL([B_勤怠実績F].[時間帯2単価], 0) AS [時間帯2単価]
,ISNULL([B_勤怠実績F].[時間帯3単価], 0) AS [時間帯3単価]
,ISNULL([B_勤怠実績F].[時間帯4単価], 0) AS [時間帯4単価]
,ISNULL([B_勤怠実績F].[残業単価], 0) AS [残業単価]
,ISNULL([B_勤怠実績F].[休出単価], 0) AS [休出単価]
,ISNULL([B_勤怠実績F].[ﾏｽﾀ単価], 0) AS [ﾏｽﾀ単価]
,ISNULL([B_勤怠実績F].[ﾏｽﾀ1単価], 0) AS [ﾏｽﾀ1単価]
,ISNULL([B_勤怠実績F].[ﾏｽﾀ2単価], 0) AS [ﾏｽﾀ2単価]
,ISNULL([B_勤怠実績F].[ﾏｽﾀ3単価], 0) AS [ﾏｽﾀ3単価]
,ISNULL([B_勤怠実績F].[ﾏｽﾀ4単価], 0) AS [ﾏｽﾀ4単価]
,:userId AS [ﾕｰｻﾞID]
 FROM [B_勤怠実績申請F]
 INNER JOIN [M_社員] WITH(NOLOCK)
 ON [M_社員].[企業CD] = [B_勤怠実績申請F].[企業CD]
 AND [M_社員].[社員CD] = [B_勤怠実績申請F].[社員CD]
 INNER JOIN [M_店舗] WITH(NOLOCK)
 ON [M_店舗].[企業CD] = [B_勤怠実績申請F].[企業CD]
 AND [M_店舗].[店舗CD] = CASE WHEN [M_社員].[新店舗開始日] <= [B_勤怠実績申請F].[年月日] THEN [M_社員].[新店舗CD] ELSE [M_社員].[店舗CD] END
 LEFT JOIN [M_企業修正] WITH(NOLOCK)
 ON [M_企業修正].[企業CD] = [B_勤怠実績申請F].[企業CD]
 LEFT JOIN [B_勤怠実績F] WITH(NOLOCK)
 ON [B_勤怠実績F].[企業CD] = [B_勤怠実績申請F].[企業CD]
 AND [B_勤怠実績F].[年月日] = [B_勤怠実績申請F].[年月日]
 AND [B_勤怠実績F].[社員CD] = [B_勤怠実績申請F].[社員CD]
 LEFT JOIN [B_勤怠実績締F] AS 勤怠実績締F_企業 WITH(NOLOCK)
 ON 勤怠実績締F_企業.[企業CD] = [B_勤怠実績申請F].[企業CD]
 AND 勤怠実績締F_企業.[店舗CD] = 0
 LEFT JOIN [VM_勤怠基本勤務区分設定2018] WITH(NOLOCK)
 ON [VM_勤怠基本勤務区分設定2018].[企業CD] = [M_店舗].[企業CD]
 AND [VM_勤怠基本勤務区分設定2018].[店舗CD] = [M_店舗].[店舗CD]
 AND [VM_勤怠基本勤務区分設定2018].[区分] = [B_勤怠実績申請F].[勤務区分]
 AND [VM_勤怠基本勤務区分設定2018].[種別] = 0
 LEFT JOIN [TMP_日別店舗別単価時間設定] WITH(NOLOCK)
 ON [TMP_日別店舗別単価時間設定].[企業CD] = [B_勤怠実績申請F].[企業CD]
 AND [TMP_日別店舗別単価時間設定].[店舗CD] = [M_店舗].[店舗CD]
 AND [TMP_日別店舗別単価時間設定].[年月日] = [B_勤怠実績申請F].[年月日]
 LEFT JOIN [B_勤怠実績締集計F] WITH(NOLOCK)
 ON [B_勤怠実績締集計F].[企業CD] = [B_勤怠実績申請F].[企業CD]
 AND [B_勤怠実績締集計F].[適用区分] = ISNULL(TMP_日別店舗別単価時間設定.[適用区分], 0)
 AND [B_勤怠実績締集計F].[年月] = LEFT([B_勤怠実績申請F].[年月日],7)
 AND [B_勤怠実績締集計F].[社員CD] = [B_勤怠実績申請F].[社員CD]
 LEFT JOIN [B_勤怠実績確認F] WITH(NOLOCK)
 ON [B_勤怠実績確認F].[企業CD] = [M_店舗].[企業CD]
 AND [B_勤怠実績確認F].[店舗CD] = [M_店舗].[店舗CD]
 AND (CASE WHEN [M_社員].[社員区分] = 0 THEN [B_勤怠実績確認F].[月度] ELSE [B_勤怠実績確認F].[月度PA] END) >= :getsudo
 AND (CASE WHEN [M_社員].[社員区分] = 0 THEN [B_勤怠実績確認F].[確認日時] ELSE [B_勤怠実績確認F].[確認日時PA] END) > ''
 LEFT JOIN [TMP_店舗別勤怠基本] WITH(NOLOCK)
 ON [TMP_店舗別勤怠基本].[企業CD] = [M_店舗].[企業CD]
 AND [TMP_店舗別勤怠基本].[店舗CD] = [M_店舗].[店舗CD]
 LEFT JOIN [B_期間別有休残F] WITH(NOLOCK)
 ON [B_期間別有休残F].[企業CD] = [B_勤怠実績申請F].[企業CD]
 AND [B_期間別有休残F].[社員CD] = [B_勤怠実績申請F].[社員CD]
 AND [B_期間別有休残F].[終了日] = '9999/99/99'
 WHERE [B_勤怠実績申請F].[企業CD] = :kigyoCode
 AND [B_勤怠実績申請F].[年月日] = :targetDate
 AND [B_勤怠実績申請F].[社員CD] = :employeeCode
 AND [B_勤怠実績申請F].[申請日時] = :applyDateTime
SQL;

        //プリペアドステートメント
        $aspitSession = $this->getAspitSession();
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $updateKintaiDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('userId', $aspitSession->logonUserId());
        $stmt->bindIntValue('isTenpo_1', $aspitSession->workUserType() === UserType::TENPO ? 1 : 0);
        $stmt->bindStrValue('getsudo', $summary['月度']);
        $stmt->bindIntValue('kigyoCode', $summary['企業CD']);
        $stmt->bindStrValue('targetDate', $summary['年月日']);
        $stmt->bindIntValue('employeeCode', $summary['社員CD']);
        $stmt->bindStrValue('applyDateTime', $summary['申請日時']);
        //登録処理
        $stmt->executeSql();
    }

    /**
     * [WB_勤怠実績ﾃﾞｰﾀ更新F]の登録処理（[B_応援実績申請F]より）。
     *
     * @param array  $summary              申請の概要情報
     * @param string $updateKintaiDateTime 勤怠更新日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWBKintaiUpdateTableFromApplyOuen(array $summary, string $updateKintaiDateTime): void
    {
        /* @noinspection SqlResolve シノニムの警告回避のため */
        /* @noinspection SqlConstantExpression おそらく誤検知が含まれるため抑制 */
        //SQL構築（[B_応援実績申請F]を元に登録）
        $sql = <<<SQL
INSERT INTO [WB_勤怠実績ﾃﾞｰﾀ更新F] (
 [作成日時]
,[AspitID]
,[対象ﾌﾗｸﾞ]
,[応援ﾌﾗｸﾞ]
,[勤怠ﾁｪｯｸ区分]
,[企業CD]
,[FCｵｰﾅｰ企業CD]
,[ＦＣ店舗設定]
,[社員CD]
,[氏名]
,[社員区分]
,[年月日]
,[適用区分]
,[祝祭日ﾌﾗｸﾞ]
,[店舗CD]
,[部署CD]
,[業態CD]
,[勤務区分]
,[出勤ﾌﾗｸﾞ]
,[打刻出勤時間]
,[打刻退勤時間]
,[出勤時間]
,[退勤時間]
,[実労働時間]
,[単価1時間]
,[単価2時間]
,[単価3時間]
,[単価4時間]
,[ｶｳﾝﾄ1]
,[ｶｳﾝﾄ2]
,[ｶｳﾝﾄ3]
,[ｶｳﾝﾄ4]
,[ｶｳﾝﾄ5]
,[応援区分]
,[応援ﾃﾞｰﾀﾌﾗｸﾞ]
,[応援先店舗CD]
,[応援先部署CD]
,[応援先業態CD]
,[応援先FCｵｰﾅｰ企業CD]
,[応援交通費]
,[交通費支払元]
,[勤怠締集計]
,[勤怠締企業]
,[WEB修正区分]
,[店舗確認済]
,[打刻差異]
,[出勤時間まるめ]
,[休憩時間まるめ]
,[日付切替時刻]
,[ｼﾌﾄ反映ﾌﾗｸﾞ]
,[ｼﾌﾄ反映済]
,[退勤時間まるめ]
,[交通費区分]
,[社員交通費]
,[自店交通費]
,[交通費加算区分]
,[修正ﾌﾗｸﾞ]
,[部署管理単位]
,[時間表示方法]
,[交通費変更フラグ]
,[応援交通費変更フラグ]
,[交通費支払元変更フラグ]
,[打刻なしﾌﾗｸﾞ]
,[調整処理ﾌﾗｸﾞ]
,[再計算対象ﾌﾗｸﾞ]
,[有休残日数]
,[所定内残業時間]
,[遅刻早退時間]
,[調整金額1]
,[調整金額2]
,[調整金額3]
,[備考]
,[表示用社員CD]
,[基本単価]
,[時間帯1単価]
,[時間帯2単価]
,[時間帯3単価]
,[時間帯4単価]
,[残業単価]
,[休出単価]
,[ﾏｽﾀ単価]
,[ﾏｽﾀ1単価]
,[ﾏｽﾀ2単価]
,[ﾏｽﾀ3単価]
,[ﾏｽﾀ4単価]
,[ﾕｰｻﾞID]
)
 SELECT
 [WB_勤怠実績ﾃﾞｰﾀ更新F].[作成日時]
,[WB_勤怠実績ﾃﾞｰﾀ更新F].[AspitID]
,1 AS [対象ﾌﾗｸﾞ]
,1 AS [応援ﾌﾗｸﾞ]
,[M_企業修正].[勤怠確認区分] AS [勤怠ﾁｪｯｸ区分]
,[WB_勤怠実績ﾃﾞｰﾀ更新F].[企業CD]
,[M_店舗].[FCｵｰﾅｰ企業CD]
,[M_企業修正].[ＦＣ店舗設定]
,[WB_勤怠実績ﾃﾞｰﾀ更新F].[社員CD]
,[M_社員].[氏名]
,[WB_勤怠実績ﾃﾞｰﾀ更新F].[社員区分]
,[WB_勤怠実績ﾃﾞｰﾀ更新F].[年月日]
,ISNULL([TMP_日別店舗別単価時間設定].[適用区分], 0) AS [適用区分]
,CASE WHEN EXISTS (SELECT * FROM [M_祝祭日] WHERE [M_祝祭日].[年月日] = [B_勤怠実績申請F].[年月日]) THEN 1 ELSE 0 END AS [祝祭日ﾌﾗｸﾞ]
,[WB_勤怠実績ﾃﾞｰﾀ更新F].[店舗CD]
,[WB_勤怠実績ﾃﾞｰﾀ更新F].[部署CD]
,[WB_勤怠実績ﾃﾞｰﾀ更新F].[業態CD]
,[B_勤怠実績申請F].[勤務区分]
,CASE WHEN [VM_勤怠基本勤務区分設定2018].[企業CD] IS NULL THEN 1 ELSE 0 END AS [出勤ﾌﾗｸﾞ]
,ISNULL([B_応援実績F].[打刻応援開始時間], '') AS [打刻出勤時間]
,[B_応援実績F].[打刻応援終了時間] AS [打刻退勤時間]
,[B_応援実績申請F].[応援開始時間] AS [出勤時間]
,[B_応援実績申請F].[応援終了時間] AS [退勤時間]
,0 AS [実労働時間]
,0 AS [単価1時間]
,0 AS [単価2時間]
,0 AS [単価3時間]
,0 AS [単価4時間]
,[B_応援実績F].[ｶｳﾝﾄ1]
,[B_応援実績F].[ｶｳﾝﾄ2]
,[B_応援実績F].[ｶｳﾝﾄ3]
,[B_応援実績F].[ｶｳﾝﾄ4]
,[B_応援実績F].[ｶｳﾝﾄ5]
,[WB_勤怠実績ﾃﾞｰﾀ更新F].[応援区分]
,0 AS [応援ﾃﾞｰﾀﾌﾗｸﾞ]
,[B_応援実績申請F].[店舗CD] AS [応援先店舗CD]
,[B_応援実績申請F].[部署CD] AS [応援先部署CD]
,応援先店舗.[業態CD] AS [応援先業態CD]
,応援先店舗.[FCｵｰﾅｰ企業CD] AS [応援先FCｵｰﾅｰ企業CD]
,COALESCE([B_応援実績F].[応援交通費],従業員別応援先店舗.[応援交通費],0) AS [応援交通費]
,COALESCE([B_応援実績F].[交通費支払元],従業員別応援先店舗.[交通費支払元],0) AS [交通費支払元]
,CASE WHEN [B_勤怠実績締集計F].[年月] IS NULL THEN 0 ELSE 1 END AS [勤怠締集計]
,CASE WHEN (CASE WHEN [M_社員].[社員区分] = 0 THEN 勤怠実績締F_企業.[締年月度] ELSE 勤怠実績締F_企業.[締年月度PA] END) IS NULL
 THEN 0
 ELSE 1
 END AS [勤怠締企業]
,[TMP_店舗別勤怠基本].[WEB修正区分] * :isTenpo_1 AS [WEB修正区分]
,CASE WHEN [B_勤怠実績確認F].[企業CD] IS NULL THEN 0 ELSE 1 END AS [店舗確認済]
,0 AS [打刻差異]
,[TMP_店舗別勤怠基本].[出勤時間まるめ分] AS [出勤時間まるめ]
,[TMP_店舗別勤怠基本].[休憩時間まるめ分] AS [休憩時間まるめ]
,[TMP_店舗別勤怠基本].[日付切替時刻]
,[TMP_店舗別勤怠基本].[ｼﾌﾄ反映ﾌﾗｸﾞ]
,0 AS [ｼﾌﾄ反映済]
,[TMP_店舗別勤怠基本].[退勤時間まるめ分] AS [退勤時間まるめ]
,[WB_勤怠実績ﾃﾞｰﾀ更新F].[交通費区分]
,[WB_勤怠実績ﾃﾞｰﾀ更新F].[社員交通費]
,[WB_勤怠実績ﾃﾞｰﾀ更新F].[自店交通費]
,[WB_勤怠実績ﾃﾞｰﾀ更新F].[交通費加算区分]
,[WB_勤怠実績ﾃﾞｰﾀ更新F].[修正ﾌﾗｸﾞ]
,[TMP_店舗別勤怠基本].[部署管理単位]
,[TMP_店舗別勤怠基本].[時間表示方法]
,0 AS [交通費変更フラグ]
,ISNULL([B_応援実績F].[応援交通費変更フラグ], 0) AS [応援交通費変更フラグ]
,ISNULL([B_応援実績F].[交通費支払元変更フラグ], 0) AS [交通費支払元変更フラグ]
,[WB_勤怠実績ﾃﾞｰﾀ更新F].[打刻なしﾌﾗｸﾞ]
,0 AS [調整処理ﾌﾗｸﾞ]
,[WB_勤怠実績ﾃﾞｰﾀ更新F].[再計算対象ﾌﾗｸﾞ]
,ISNULL(B_期間別有休残F.現在有休残日数, 0) AS [有休残日数]
,0 AS [所定内残業時間]
,0 AS [遅刻早退時間]
,0 AS [調整金額1]
,0 AS [調整金額2]
,0 AS [調整金額3]
,NULL AS [備考]
,[WB_勤怠実績ﾃﾞｰﾀ更新F].[表示用社員CD]
,[WB_勤怠実績ﾃﾞｰﾀ更新F].[基本単価]
,[WB_勤怠実績ﾃﾞｰﾀ更新F].[時間帯1単価]
,[WB_勤怠実績ﾃﾞｰﾀ更新F].[時間帯2単価]
,[WB_勤怠実績ﾃﾞｰﾀ更新F].[時間帯3単価]
,[WB_勤怠実績ﾃﾞｰﾀ更新F].[時間帯4単価]
,[WB_勤怠実績ﾃﾞｰﾀ更新F].[残業単価]
,[WB_勤怠実績ﾃﾞｰﾀ更新F].[休出単価]
,[WB_勤怠実績ﾃﾞｰﾀ更新F].[ﾏｽﾀ単価]
,[WB_勤怠実績ﾃﾞｰﾀ更新F].[ﾏｽﾀ1単価]
,[WB_勤怠実績ﾃﾞｰﾀ更新F].[ﾏｽﾀ2単価]
,[WB_勤怠実績ﾃﾞｰﾀ更新F].[ﾏｽﾀ3単価]
,[WB_勤怠実績ﾃﾞｰﾀ更新F].[ﾏｽﾀ4単価]
,:userId AS [ﾕｰｻﾞID]
 FROM [WB_勤怠実績ﾃﾞｰﾀ更新F]
 INNER JOIN [B_勤怠実績申請F]
 ON [B_勤怠実績申請F].[企業CD] = [WB_勤怠実績ﾃﾞｰﾀ更新F].[企業CD]
 AND [B_勤怠実績申請F].[年月日] = [WB_勤怠実績ﾃﾞｰﾀ更新F].[年月日]
 AND [B_勤怠実績申請F].[社員CD] = [WB_勤怠実績ﾃﾞｰﾀ更新F].[社員CD]
 INNER JOIN [B_応援実績申請F]
 ON [B_応援実績申請F].[企業CD] = [B_勤怠実績申請F].[企業CD]
 AND [B_応援実績申請F].[年月日] = [B_勤怠実績申請F].[年月日]
 AND [B_応援実績申請F].[社員CD] = [B_勤怠実績申請F].[社員CD]
 AND [B_応援実績申請F].[申請日時] = [B_勤怠実績申請F].[申請日時]
 INNER JOIN [M_社員] WITH(NOLOCK)
 ON [M_社員].[企業CD] = [B_勤怠実績申請F].[企業CD]
 AND [M_社員].[社員CD] = [B_勤怠実績申請F].[社員CD]
 INNER JOIN [M_店舗] WITH(NOLOCK)
 ON [M_店舗].[企業CD] = [B_勤怠実績申請F].[企業CD]
 AND [M_店舗].[店舗CD] = CASE WHEN [M_社員].[新店舗開始日] <= [B_勤怠実績申請F].[年月日] THEN [M_社員].[新店舗CD] ELSE [M_社員].[店舗CD] END
 INNER JOIN [M_店舗] AS 応援先店舗 WITH(NOLOCK)
 ON 応援先店舗.[企業CD] = [B_応援実績申請F].[企業CD]
 AND 応援先店舗.[店舗CD] = [B_応援実績申請F].[店舗CD]
 LEFT JOIN [M_企業修正] WITH(NOLOCK)
 ON [M_企業修正].[企業CD] = [B_勤怠実績申請F].[企業CD]
 LEFT JOIN [B_応援実績F]
 ON [B_応援実績F].[企業CD] = [B_応援実績申請F].[企業CD]
 AND [B_応援実績F].[年月日] = [B_応援実績申請F].[年月日]
 AND [B_応援実績F].[社員CD] = [B_応援実績申請F].[社員CD]
 AND [B_応援実績F].[店舗CD] = [B_応援実績申請F].[実績応援店舗CD]
 AND [B_応援実績F].[応援開始時間] = [B_応援実績申請F].[実績応援開始時間]
 AND [B_応援実績F].[応援終了時間] = [B_応援実績申請F].[実績応援終了時間]
 LEFT JOIN [B_勤怠実績締F] AS 勤怠実績締F_企業 WITH(NOLOCK)
 ON 勤怠実績締F_企業.[企業CD] = [B_勤怠実績申請F].[企業CD]
 AND 勤怠実績締F_企業.[店舗CD] = 0
 LEFT JOIN [VM_勤怠基本勤務区分設定2018] WITH(NOLOCK)
 ON [VM_勤怠基本勤務区分設定2018].[企業CD] = [M_店舗].[企業CD]
 AND [VM_勤怠基本勤務区分設定2018].[店舗CD] = [M_店舗].[店舗CD]
 AND [VM_勤怠基本勤務区分設定2018].[区分] = [B_勤怠実績申請F].[勤務区分]
 AND [VM_勤怠基本勤務区分設定2018].[種別] = 0
 LEFT JOIN [TMP_日別店舗別単価時間設定] WITH(NOLOCK)
 ON [TMP_日別店舗別単価時間設定].[企業CD] = [B_勤怠実績申請F].[企業CD]
 AND [TMP_日別店舗別単価時間設定].[店舗CD] = [M_店舗].[店舗CD]
 AND [TMP_日別店舗別単価時間設定].[年月日] = [B_勤怠実績申請F].[年月日]
 LEFT JOIN [B_勤怠実績締集計F] WITH(NOLOCK)
 ON [B_勤怠実績締集計F].[企業CD] = [B_勤怠実績申請F].[企業CD]
 AND [B_勤怠実績締集計F].[適用区分] = ISNULL(TMP_日別店舗別単価時間設定.[適用区分], 0)
 AND [B_勤怠実績締集計F].[年月] = LEFT([B_勤怠実績申請F].[年月日],7)
 AND [B_勤怠実績締集計F].[社員CD] = [B_勤怠実績申請F].[社員CD]
 LEFT JOIN [B_勤怠実績確認F] WITH(NOLOCK)
 ON [B_勤怠実績確認F].[企業CD] = [M_店舗].[企業CD]
 AND [B_勤怠実績確認F].[店舗CD] = [M_店舗].[店舗CD]
 AND (CASE WHEN [M_社員].[社員区分] = 0 THEN [B_勤怠実績確認F].[月度] ELSE [B_勤怠実績確認F].[月度PA] END) >= :getsudo
 AND (CASE WHEN [M_社員].[社員区分] = 0 THEN [B_勤怠実績確認F].[確認日時] ELSE [B_勤怠実績確認F].[確認日時PA] END) > ''
 LEFT JOIN [TMP_店舗別勤怠基本] WITH(NOLOCK)
 ON [TMP_店舗別勤怠基本].[企業CD] = [M_店舗].[企業CD]
 AND [TMP_店舗別勤怠基本].[店舗CD] = [M_店舗].[店舗CD]
 LEFT JOIN [B_期間別有休残F] WITH(NOLOCK)
 ON [B_期間別有休残F].[企業CD] = [B_勤怠実績申請F].[企業CD]
 AND [B_期間別有休残F].[社員CD] = [B_勤怠実績申請F].[社員CD]
 AND [B_期間別有休残F].[終了日] = '9999/99/99'
 LEFT JOIN (SELECT 0 AS 企業CD, 0 AS 社員CD, 0 AS 応援先店舗CD, 0 AS 応援交通費, 0 AS 交通費支払元) AS 従業員別応援先店舗
 ON 従業員別応援先店舗.[企業CD] = [B_応援実績申請F].[企業CD]
 AND 従業員別応援先店舗.[応援先店舗CD] = [B_応援実績申請F].[店舗CD]
 AND 従業員別応援先店舗.[社員CD] = [B_応援実績申請F].[社員CD]
 WHERE [WB_勤怠実績ﾃﾞｰﾀ更新F].[作成日時] = :createDateTime
 AND [WB_勤怠実績ﾃﾞｰﾀ更新F].[AspitID] = :aspitId
 AND [B_勤怠実績申請F].[企業CD] = :kigyoCode
 AND [B_勤怠実績申請F].[年月日] = :targetDate
 AND [B_勤怠実績申請F].[社員CD] = :employeeCode
 AND [B_勤怠実績申請F].[申請日時] = :applyDateTime
SQL;
        $sql = str_replace('(SELECT 0 AS 企業CD, 0 AS 社員CD, 0 AS 応援先店舗CD, 0 AS 応援交通費, 0 AS 交通費支払元)', "( " . $this->getSelectedOuenTenpoSubQuery("prefix", "1") . " ) ", $sql);

        //プリペアドステートメント
        $aspitSession = $this->getAspitSession();
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $updateKintaiDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('userId', $aspitSession->logonUserId());
        $stmt->bindIntValue('isTenpo_1', $aspitSession->workUserType() === UserType::TENPO ? 1 : 0);
        $stmt->bindStrValue('getsudo', $summary['月度']);
        $stmt->bindIntValue('kigyoCode', $summary['企業CD']);
        $stmt->bindStrValue('targetDate', $summary['年月日']);
        $stmt->bindIntValue('employeeCode', $summary['社員CD']);
        $stmt->bindStrValue('applyDateTime', $summary['申請日時']);
        $this->bindSelectedOuenTenpoSubQueryValue($stmt, "prefix", $summary['企業CD'], $summary['年月日'], $summary['社員CD'], "1");
        //登録処理
        $stmt->executeSql();
    }

    /**
     * 『他店応援ありで交通費加算区分＝０の場合の交通費クリア更新』
     *
     * ・他店応援あり
     * ・交通費加算区分＝０
     * ・[交通費変更フラグ]＝０
     * をすべて満たすとき
     * ・[交通費変更フラグ]＝１
     * ・[自店交通費]＝０
     * にする
     * ※V2A9-854 自店交通費の仕様改修（s-1216）の対応
     *
     * @param string $createDateTime 作成日時
     * @return void
     * @throws AspitDatabaseException DBエラー時
     */
    public function updateWorkForKintaiResultUpdateTrafficCost(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WB_勤怠実績ﾃﾞｰﾀ更新F] SET
 [自店交通費] = 0
,[交通費変更フラグ] = 1
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [応援ﾌﾗｸﾞ] = 0
 AND [交通費加算区分] = 0
 AND [交通費変更フラグ] = 0
 AND EXISTS (
SELECT * FROM [WB_勤怠実績ﾃﾞｰﾀ更新F] AS 応援
 WHERE 応援.[作成日時] = [WB_勤怠実績ﾃﾞｰﾀ更新F].[作成日時]
 AND 応援.[AspitID] = [WB_勤怠実績ﾃﾞｰﾀ更新F].[AspitID]
 AND 応援.[応援ﾌﾗｸﾞ] = 1
 AND 応援.[企業CD] = [WB_勤怠実績ﾃﾞｰﾀ更新F].[企業CD]
 AND 応援.[社員CD] = [WB_勤怠実績ﾃﾞｰﾀ更新F].[社員CD]
 AND 応援.[年月日] = [WB_勤怠実績ﾃﾞｰﾀ更新F].[年月日]
 AND 応援.[応援先店舗CD] <> [WB_勤怠実績ﾃﾞｰﾀ更新F].[店舗CD]
)
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());

        //UPDATE実行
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
,[ユーザID]
,[更新日付]
 FROM [WTB_勤怠実績_勤怠申請承認時履歴]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $updateKintaiDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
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
,[ユーザID]
,[更新日付]
 FROM [WTB_応援実績_勤怠申請承認時履歴]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $updateKintaiDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //登録処理
        $stmt->executeSql();
    }


    /**
     * [B_勤怠実績_勤怠申請承認時履歴]および[B_応援実績_勤怠申請承認時履歴]への登録処理。
     *
     * @param array $summary 申請の概要情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertHistoryFromActualResult(array $summary)
    {
        $this->insertKintaiHistoryFromActualResult($summary);
        $this->insertOuenHistoryFromActualResult($summary);
    }

    /**
     * [B_勤怠実績F]から[B_勤怠実績_勤怠申請承認時履歴]への登録処理。
     *
     * @param array $summary 申請の概要情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertKintaiHistoryFromActualResult(array $summary): void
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
,[ユーザID]
,[更新日付]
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
        //登録処理
        $stmt->executeSql();
    }

    /**
     * [B_応援実績F]から[B_応援実績_勤怠申請承認時履歴]への登録処理。
     *
     * @param array $summary 申請の概要情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertOuenHistoryFromActualResult(array $summary): void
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
,[ユーザID]
,[更新日付]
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
        //登録処理
        $stmt->executeSql();
    }


    /**
     * [B_勤怠実績申請F]の更新処理（承認済）。
     *
     * @param string $createDateTime [WTB_勤怠承認].[作成日時]
     * @param string $rowNumber      [WTB_勤怠承認].[行番号]
     * @param array  $summary        申請の概要情報
     * @param string $updateDateTime 更新日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateApproveStatus(string $createDateTime, string $rowNumber, array $summary, string $updateDateTime)
    {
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
     * @throws AspitDatabaseException DBエラー発生時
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
