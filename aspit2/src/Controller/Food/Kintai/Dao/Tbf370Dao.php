<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Kintai\Dao;

//インポート
use App\Common\Dao\Food\Kintai\BaseKintaiDao;
use App\Common\Dao\Food\MKigyoDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\EnableFilter;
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

    //region ワークテーブルの操作関連のサンプルメソッド群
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
,CASE [承認ステータス] WHEN 0 THEN '未申請' WHEN 1 THEN '申請済' WHEN 2 THEN '却下' END AS 承認ステータス名称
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

    //region updateメソッドでの利用を想定したサンプルメソッド

    /**
     * [Z_プロトタイプ設定]のレコード更新処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $updateDateTime [Z_プロトタイプ設定].[更新日付]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateRecord(array $requestData, string $updateDateTime)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [Z_プロトタイプ設定] SET
 [名称検索可否] = :enableSearchName
,[数量最小値] = :minAmount
,[数量最大値] = :maxAmount
,[ﾕｰｻﾞID] = :logonUserId
,[更新日付] = :updateDateTime
 WHERE [ID] = 1
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindBoolValue('enableSearchName', $requestData['enableSearchName'] === EnableFilter::ENABLE);
        $stmt->bindIntValue('minAmount', $requestData['minAmount']);
        $stmt->bindIntValue('maxAmount', $requestData['maxAmount']);
        $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        //更新処理
        return $stmt->executeSql();
    }

    /**
     * [WZ_PHPプロトタイプ用]による[Z_プロトタイプ用]のレコード更新・削除処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     * TODO: ※MERGE文のサンプルとしてINSERTも書いておく。
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param string $updateDateTime [Z_プロトタイプ用].[更新日付]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateRecords(string $createDateTime, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
MERGE INTO [Z_プロトタイプ用] USING
(SELECT
 [プロトタイプCD]
,[プロトタイプ名称]
,[プロトタイプ区分]
,[プロトタイプ数量]
,[プロトタイプ倍率]
,[プロトタイプファイル名]
,[削除フラグ]
,:logonUserId AS ﾕｰｻﾞID
,:updateDateTime AS 更新日付
 FROM [WZ_PHPプロトタイプ用] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
) AS TMP
 ON TMP.[プロトタイプCD] = [Z_プロトタイプ用].[プロトタイプCD]
 WHEN MATCHED AND [削除フラグ] = 1 THEN
 DELETE
 WHEN MATCHED AND [削除フラグ] = 0 THEN
 UPDATE SET
 [プロトタイプ名称] = TMP.[プロトタイプ名称]
,[プロトタイプ区分] = TMP.[プロトタイプ区分]
,[プロトタイプ数量] = TMP.[プロトタイプ数量]
,[プロトタイプ倍率] = TMP.[プロトタイプ倍率]
,[プロトタイプファイル名] = TMP.[プロトタイプファイル名]
 WHEN NOT MATCHED THEN
 INSERT
([プロトタイプCD]
,[プロトタイプ名称]
,[プロトタイプ区分]
,[プロトタイプ数量]
,[プロトタイプ倍率]
,[プロトタイプファイル名]
,[ﾕｰｻﾞID]
,[更新日付]
)
 VALUES
(TMP.[プロトタイプCD]
,TMP.[プロトタイプ名称]
,TMP.[プロトタイプ区分]
,TMP.[プロトタイプ数量]
,TMP.[プロトタイプ倍率]
,TMP.[プロトタイプファイル名]
,TMP.[ﾕｰｻﾞID]
,TMP.[更新日付]
);
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        //更新処理
        return $stmt->executeSql();
    }
    //endregion

    //region insertメソッドでの利用を想定したサンプルメソッド
    /**
     * [Z_プロトタイプ用]のレコード登録処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $updateDateTime [Z_プロトタイプ用].[更新日付]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertRecord(array $requestData, string $updateDateTime)
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [Z_プロトタイプ用]
([プロトタイプCD]
,[プロトタイプ名称]
,[プロトタイプ区分]
,[プロトタイプ数量]
,[プロトタイプ倍率]
,[プロトタイプファイル名]
,[ﾕｰｻﾞID]
,[更新日付]
)
 VALUES
(:prototypeCode
,:prototypeName
,:prototypeKubun
,:prototypeAmount
,:prototypeRate
,:prototypeFileName
,:logonUserId
,:updateDateTime
);
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('prototypeCode', $requestData['code']);
        $stmt->bindStrValue('prototypeName', $requestData['name']);
        $stmt->bindIntValue('prototypeKubun', $requestData['kubun']);
        $stmt->bindIntValue('prototypeAmount', $requestData['amount']);
        $stmt->bindDecValue('prototypeRate', $requestData['rate']);
        $stmt->bindStrValue('prototypeFileName', $requestData['fileName']);
        $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        //登録処理
        return $stmt->executeSql();
    }
    //endregion
}
