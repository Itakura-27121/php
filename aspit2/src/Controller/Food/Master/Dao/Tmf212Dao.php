<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\Food\Master\ShokuzaiRuleMasterDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Enum\Food\Master\ShoninStatus;
use App\Common\Enum\Food\Master\SoubahinKubun;
use App\Common\Enum\Food\NameMethod;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\Food\Master\ShokuzaiRuleMaster;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Master\Item\Tmf212Define;


/**
 * 「店舗毎単価設定（仕入先食材マスタ）」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 23.6.20  V2A9-488 トーホー様買掛システム（1次フェーズ） 新規作成 by 川村
 * @version  Rev 24.2.6   V2A9-861 トーホー様買掛システム（2次フェーズ）（s-1263） by 川村
 */
class Tmf212Dao extends BaseAspitFoodDao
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
     * [M_業者企業食材]取得処理。
     *
     * @param array $requestData リクエストデータ
     * @return array M_業者企業食材
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectGyoshaKigyoShokuzai(array $requestData): array
    {
        if ($this->notEmpty($requestData['shokuzaiId'])) {
            //SQL構築
            $sql = <<<SQL
SELECT
 [業者CD] AS workShiiresakiCode
,ISNULL([企業食材CD], '') AS kigyoShokuzaiCode
,CASE WHEN 承認履歴.[ステータス] IS NOT NULL THEN 承認履歴.[ステータス]
      WHEN [M_業者企業食材].[企業反映日付] IS NULL THEN 0
      WHEN [M_業者企業食材].[企業反映日付] < ISNULL([M_業者企業食材].[修正日付], [M_業者企業食材].[登録日付]) THEN 1
      ELSE 2
 END AS approveStatus
 FROM [M_業者企業食材] WITH(NOLOCK)
 LEFT JOIN (
      SELECT
       [食材ID]
      ,[ステータス]
      FROM [M_業者企業食材_承認履歴] WITH(NOLOCK)
      WHERE NOT EXISTS (
            SELECT *
            FROM [M_業者企業食材_承認履歴] TMP WITH(NOLOCK)
            WHERE TMP.[食材ID] = [M_業者企業食材_承認履歴].[食材ID]
            AND TMP.[更新日時] > [M_業者企業食材_承認履歴].[更新日時]
            )
 ) AS [承認履歴]
 ON [承認履歴].[食材ID] = [M_業者企業食材].[食材ID]
 WHERE [M_業者企業食材].[食材ID] = :shokuzaiId
SQL;
            //SQL実行
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('shokuzaiId', $requestData['shokuzaiId']);
            //１行の全項目取得
            try {
                return $stmt->selectFirstRow();
            } catch (AspitNoRecordException $e) {
                //何もしない
            }
        }
        //新規登録として扱う
        return [
            'workShiiresakiCode' => $this->getAspitSession()->workComCode(),
            'kigyoShokuzaiCode'  => '',
            'approveStatus'      => ShoninStatus::UNAPPROVED_INSERT,
        ];
    }

    /**
     * 設定リストの取得処理。
     *
     * @param array $requestData リクエストデータ
     * @return array 設定リスト
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectSettingList(array $requestData): array
    {
        $list = [];
        //SQL構築
        $sql = <<<SQL
SELECT
 [店舗単価強制自動反映区分]
,[店舗毎単価使用区分]
,[食材自動承認区分]
,[食材自動切換区分]
FROM [M_企業仕入先] WITH(NOLOCK)
WHERE [企業CD] = :kigyoCode
  AND [仕入先CD] = :shiiresakiCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $requestData['kigyoCode']);
        $stmt->bindIntValue('shiiresakiCode', $requestData['workShiiresakiCode']);

        try {
            $list += $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            $list += [
                '店舗単価強制自動反映区分' => '0',
                '店舗毎単価使用区分'       => '0',
                '食材自動承認区分'         => '0',
                '食材自動切換区分'         => '0',
            ];
        }

        //SQL構築
        $sql = <<<SQL
SELECT
 ISNULL([N価使用区分], 0) AS N価使用区分
 FROM [M_取引設定] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
 AND [仕入先CD] = :shiiresakiCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $requestData['kigyoCode']);
        $stmt->bindIntValue('shiiresakiCode', $requestData['workShiiresakiCode']);
        //１行の全項目取得
        try {
            $list += $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            $list += [
                'N価使用区分' => '0',
            ];
        }
        return $list;
    }

    /**
     * 登録対象食材情報の取得処理。
     *
     * @param array $requestData リクエストデータ
     * @return array 設定リスト
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectShokuzaiInfo(array $requestData): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT 企業名称 AS 登録先企業名称
FROM M_企業 WITH(NOLOCK)
WHERE 企業CD = :kigyoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', (int)$requestData['kigyoCode']);

        try {
            return $stmt->selectFirstRow() + [
                    '仕入先食材コード'  => $requestData['shiiresakiShokuzaiCode'],
                    '仕入先食材名称' => $requestData['shiiresakiShokuzaiName'],
                ];
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }
    //endregion

    //region ワークテーブルの操作関連のメソッド群

    /**
     * [WM_業者企業食材_店舗毎_一時保存]登録処理。
     *
     * @param string $createDateTime [WM_業者企業食材_店舗毎_一時保存].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ
     * @param bool   $isInputPhase   登録処理フェーズ
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkTable(string $createDateTime, array $criteria, bool $isInputPhase): int
    {
        //事前削除
        $this->deleteWorkTable($createDateTime);
        //INSERT実行
        $rowCount = $this->insertWorkByCriteria($createDateTime, $criteria, $isInputPhase);
        //行番号の更新
        $this->updateWorkRowNumber($createDateTime, $criteria);
        return $rowCount;
    }

    /**
     * [WM_業者企業食材_店舗毎_一時保存]事前削除
     *
     * @param string $createDateTime [WM_業者企業食材_店舗毎_一時保存].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkTable(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [WM_業者企業食材_店舗毎_一時保存]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * 検索条件指定による[WM_業者企業食材_店舗毎_一時保存]登録処理。
     *
     * @param string $createDateTime [WM_業者企業食材_店舗毎_一時保存].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @param bool   $isInputPhase   登録処理フェーズ
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkByCriteria(string $createDateTime, array $criteria, bool $isInputPhase): int
    {
        $aspitSession = $this->getAspitSession();

        //定数を展開する
        $def = function ($s) {
            return $s;
        };
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WM_業者企業食材_店舗毎_一時保存]
([作成日時]
,[AspitID]
,[食材ID]
,[企業CD]
,[店舗CD]
,[店舗名]
,[業態CD]
,[業態名]
,[地区CD]
,[地区名]
,[帳合先名]
,[設定区分]
,[業者適用開始日]
,[業者適用終了日]
,[業者新単価開始日]
,[業者本部旧売価]
,[業者本部新売価]
,[業者店舗旧売価]
,[業者店舗新売価]
,[業者店舗旧単価適用区分]
,[業者店舗新単価適用区分]
,[企業適用開始日]
,[企業適用終了日]
,[企業新単価開始日]
,[企業本部旧売価]
,[企業本部新売価]
,[企業店舗旧売価]
,[企業店舗新売価]
,[企業店舗旧単価適用区分]
,[企業店舗新単価適用区分]
)
SELECT
 :createDateTime_00 AS [作成日時]
,:aspitId_00 AS [AspitID]
,:shokuzaiId_00 AS [食材ID]
,[業者企業食材_店舗毎].[企業CD]
,[業者企業食材_店舗毎].[店舗CD]
,[業者企業食材_店舗毎].[店舗名称] AS [店舗名]
,[M_業態].[業態CD]
,[M_業態].[業態名称] AS [業態名]
,[M_地区].[地区CD]
,[M_地区].[地区名称] AS [地区名]
,[業者企業食材_店舗毎].[帳合先名]
,[業者企業食材_店舗毎].[設定区分]
,[業者企業食材_店舗毎].[業者適用開始日]
,[業者企業食材_店舗毎].[業者適用終了日]
,[業者企業食材_店舗毎].[業者新単価開始日]
,[業者企業食材_店舗毎].[業者本部旧売価]
,[業者企業食材_店舗毎].[業者本部新売価]
,[業者企業食材_店舗毎].[業者店舗旧売価]
,[業者企業食材_店舗毎].[業者店舗新売価]
,[業者企業食材_店舗毎].[業者店舗旧単価適用区分]
,[業者企業食材_店舗毎].[業者店舗新単価適用区分]
,[業者企業食材_店舗毎].[適用開始日]
,[業者企業食材_店舗毎].[適用終了日]
,[業者企業食材_店舗毎].[新単価開始日]
,[業者企業食材_店舗毎].[本部旧売価]
,[業者企業食材_店舗毎].[本部新売価]
,[業者企業食材_店舗毎].[店舗旧売価]
,[業者企業食材_店舗毎].[店舗新売価]
,[業者企業食材_店舗毎].[店舗旧単価適用区分]
,[業者企業食材_店舗毎].[店舗新単価適用区分]
 FROM (
    SELECT
     [M_店舗].[企業CD]
    ,[M_店舗].[店舗CD]
    ,[M_店舗].[店舗名称]
    ,[M_店舗].[業態CD]
    ,[M_店舗].[地区CD]
    ,[M_ﾄｰﾎｰ食材店舗帳合先関連].[帳合先CD]
    ,[M_仕入先].[仕入先名称] AS [帳合先名]
    ,CASE
     WHEN ISNULL([WM_業者企業食材_店舗毎_対象店舗].[作成日時], '') <> '' THEN [WM_業者企業食材_店舗毎_対象店舗].[設定区分]
     WHEN ISNULL([M_業者企業食材_店舗毎].[食材ID], 0) <> 0 THEN
          CASE
          WHEN :isInputPhase_10 = 1 THEN
               CASE
               WHEN :isChoai_10 = 0 AND ISNULL([MNT_ﾄｰﾎｰ食材帳合先判定不要].[企業食材CD下7桁],0) = 0 AND ISNULL([M_ﾄｰﾎｰ食材店舗帳合先関連].[食材ID], 0) <> 0 THEN {$def(Tmf212Define::SETTING_UNABLE_EDIT)}
               WHEN ISNULL([M_業者企業食材_店舗毎].[適用開始日], '') = '' THEN {$def(Tmf212Define::SETTING_DELETABLE)}
               ELSE {$def(Tmf212Define::SETTING_EXISTS)}
               END
          ELSE {$def(Tmf212Define::SETTING_EXISTS)}
          END
     ELSE CASE
          WHEN :isInputPhase_11 = 1 THEN
               CASE
               WHEN :isChoai_11 = 0 AND ISNULL([MNT_ﾄｰﾎｰ食材帳合先判定不要].[企業食材CD下7桁],0) = 0 AND ISNULL([M_ﾄｰﾎｰ食材店舗帳合先関連].[食材ID], 0) <> 0 THEN {$def(Tmf212Define::SETTING_UNABLE_ADD)}
               ELSE {$def(Tmf212Define::SETTING_ADD)}
               END
          ELSE {$def(Tmf212Define::SETTING_NOT_EXISTS)}
          END
     END AS [設定区分]
    ,CASE WHEN ISNULL([WM_業者企業食材_店舗毎_対象店舗].[作成日時], '') <> '' THEN [WM_業者企業食材_店舗毎_対象店舗].[適用開始日]
          WHEN ISNULL([M_業者企業食材_店舗毎].[食材ID], 0) <> 0 THEN [M_業者企業食材_店舗毎].[業者適用開始日]
          ELSE :applyStartDate END AS [業者適用開始日]
    ,CASE WHEN ISNULL([WM_業者企業食材_店舗毎_対象店舗].[作成日時], '') <> '' THEN [WM_業者企業食材_店舗毎_対象店舗].[適用終了日]
          WHEN ISNULL([M_業者企業食材_店舗毎].[食材ID], 0) <> 0 THEN [M_業者企業食材_店舗毎].[業者適用終了日]
          ELSE :applyEndDate END AS [業者適用終了日]
    ,CASE WHEN ISNULL([WM_業者企業食材_店舗毎_対象店舗].[作成日時], '') <> '' THEN [WM_業者企業食材_店舗毎_対象店舗].[新単価開始日]
          WHEN ISNULL([M_業者企業食材_店舗毎].[食材ID], 0) <> 0 THEN [M_業者企業食材_店舗毎].[業者新単価開始日]
          ELSE '9999/99/99' END AS [業者新単価開始日]
    ,CASE WHEN ISNULL([WM_業者企業食材_店舗毎_対象店舗].[作成日時], '') <> '' THEN [WM_業者企業食材_店舗毎_対象店舗].[本部旧売価]
          WHEN ISNULL([M_業者企業食材_店舗毎].[食材ID], 0) <> 0 THEN [M_業者企業食材_店舗毎].[業者本部旧売価]
          ELSE 0 END AS [業者本部旧売価]
    ,CASE WHEN ISNULL([WM_業者企業食材_店舗毎_対象店舗].[作成日時], '') <> '' THEN [WM_業者企業食材_店舗毎_対象店舗].[本部新売価]
          WHEN ISNULL([M_業者企業食材_店舗毎].[食材ID], 0) <> 0 THEN [M_業者企業食材_店舗毎].[業者本部新売価]
          ELSE 0 END AS [業者本部新売価]
    ,CASE WHEN ISNULL([WM_業者企業食材_店舗毎_対象店舗].[作成日時], '') <> '' THEN [WM_業者企業食材_店舗毎_対象店舗].[店舗旧売価]
          WHEN ISNULL([M_業者企業食材_店舗毎].[食材ID], 0) <> 0 THEN [M_業者企業食材_店舗毎].[業者店舗旧売価]
          ELSE 0 END AS [業者店舗旧売価]
    ,CASE WHEN ISNULL([WM_業者企業食材_店舗毎_対象店舗].[作成日時], '') <> '' THEN [WM_業者企業食材_店舗毎_対象店舗].[店舗新売価]
          WHEN ISNULL([M_業者企業食材_店舗毎].[食材ID], 0) <> 0 THEN [M_業者企業食材_店舗毎].[業者店舗新売価]
          ELSE 0 END AS [業者店舗新売価]
    ,CASE WHEN ISNULL([WM_業者企業食材_店舗毎_対象店舗].[作成日時], '') <> '' THEN [WM_業者企業食材_店舗毎_対象店舗].[店舗旧単価適用区分]
          WHEN ISNULL([M_業者企業食材_店舗毎].[食材ID], 0) <> 0 THEN [M_業者企業食材_店舗毎].[業者店舗旧単価適用区分]
          ELSE 2 END AS [業者店舗旧単価適用区分]
    ,CASE WHEN ISNULL([WM_業者企業食材_店舗毎_対象店舗].[作成日時], '') <> '' THEN [WM_業者企業食材_店舗毎_対象店舗].[店舗新単価適用区分]
          WHEN ISNULL([M_業者企業食材_店舗毎].[食材ID], 0) <> 0 THEN [M_業者企業食材_店舗毎].[業者店舗新単価適用区分]
          ELSE 2 END AS [業者店舗新単価適用区分]
    ,ISNULL([M_業者企業食材_店舗毎].[適用開始日], '') AS [適用開始日]
    ,ISNULL([M_業者企業食材_店舗毎].[適用終了日], '') AS [適用終了日]
    ,ISNULL([M_業者企業食材_店舗毎].[新単価開始日], '9999/99/99') AS [新単価開始日]
    ,ISNULL([M_業者企業食材_店舗毎].[本部旧売価], 0) AS [本部旧売価]
    ,ISNULL([M_業者企業食材_店舗毎].[本部新売価], 0) AS [本部新売価]
    ,ISNULL([M_業者企業食材_店舗毎].[店舗旧売価], 0) AS [店舗旧売価]
    ,ISNULL([M_業者企業食材_店舗毎].[店舗新売価], 0) AS [店舗新売価]
    ,ISNULL([M_業者企業食材_店舗毎].[店舗旧単価適用区分], 2) AS [店舗旧単価適用区分]
    ,ISNULL([M_業者企業食材_店舗毎].[店舗新単価適用区分], 2) AS [店舗新単価適用区分]
    FROM ( SELECT 0 AS 企業CD, 0 AS 店舗CD ) AS [店舗サブクエリ]
    INNER JOIN [M_店舗] WITH(NOLOCK)
    ON [M_店舗].[企業CD] = [店舗サブクエリ].[企業CD]
    AND [M_店舗].[店舗CD] = [店舗サブクエリ].[店舗CD]
    LEFT JOIN [M_業者企業食材_店舗毎] WITH(NOLOCK)
    ON [M_業者企業食材_店舗毎].[食材ID] = :shokuzaiId_20
    AND [M_業者企業食材_店舗毎].[店舗CD] = [M_店舗].[店舗CD]
    LEFT JOIN [WM_業者企業食材_店舗毎_対象店舗] WITH(NOLOCK)
    ON [WM_業者企業食材_店舗毎_対象店舗].[作成日時] = :createDateTime_20
    AND [WM_業者企業食材_店舗毎_対象店舗].[AspitID] = :aspitId_20
    AND [WM_業者企業食材_店舗毎_対象店舗].[企業CD] = [M_店舗].[企業CD]
    AND [WM_業者企業食材_店舗毎_対象店舗].[店舗CD] = [M_店舗].[店舗CD]
    LEFT JOIN [M_ﾄｰﾎｰ食材店舗帳合先関連] WITH(NOLOCK)
    ON [M_ﾄｰﾎｰ食材店舗帳合先関連].[食材ID] = :shokuzaiId_21
    AND [M_ﾄｰﾎｰ食材店舗帳合先関連].[店舗CD] = [M_店舗].[店舗CD]
    LEFT JOIN [M_仕入先] WITH(NOLOCK)
    ON [M_仕入先].[仕入先CD] = [M_ﾄｰﾎｰ食材店舗帳合先関連].[帳合先CD]
    LEFT JOIN [M_業者企業食材] WITH(NOLOCK)
    ON [M_業者企業食材].[企業CD] = [M_店舗].[企業CD]
    AND [M_業者企業食材].[食材ID] = :shokuzaiId_22
    LEFT JOIN [MNT_ﾄｰﾎｰ食材帳合先判定不要] WITH(NOLOCK)
    ON [MNT_ﾄｰﾎｰ食材帳合先判定不要].[企業食材CD下7桁] = RIGHT([M_業者企業食材].[企業食材CD],7)
 ) AS [業者企業食材_店舗毎]
 INNER JOIN [M_業態] WITH(NOLOCK)
 ON [M_業態].[企業CD] = [業者企業食材_店舗毎].[企業CD]
 AND [M_業態].[業態CD] = [業者企業食材_店舗毎].[業態CD]
 INNER JOIN [M_地区] WITH(NOLOCK)
 ON [M_地区].[企業CD] = [業者企業食材_店舗毎].[企業CD]
 AND [M_地区].[地区CD] = [業者企業食材_店舗毎].[地区CD]
 WHERE [業者企業食材_店舗毎].[企業CD] = :kigyoCode
SQL;
        //店舗サブクエリで置換
        if ($criteria['isChoai']) {
            $subQuery = $this->getSelectedTenpoSubQuery_choai($criteria['tenpoKubun'], $criteria['baseDate'], 'prefix');
        } else {
            $subQuery = $this->getSelectedTenpoSubQuery_shiiresaki($criteria['kigyoTenpo'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix', []);
        }
        $sql = str_replace('SELECT 0 AS 企業CD, 0 AS 店舗CD', $subQuery, $sql);

        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('createDateTime_00', $createDateTime);
        $parameterInfoList->addStrValue('aspitId_00', $this->getAspitID());
        $parameterInfoList->addIntValue('shokuzaiId_00', $criteria['shokuzaiId']);
        $parameterInfoList->addIntValue('isInputPhase_10', ($isInputPhase ? 1 : 0));
        $parameterInfoList->addIntValue('isInputPhase_11', ($isInputPhase ? 1 : 0));
        $parameterInfoList->addIntValue('isChoai_10', ($criteria['isChoai'] ? 1 : 0));
        $parameterInfoList->addIntValue('isChoai_11', ($criteria['isChoai'] ? 1 : 0));
        $parameterInfoList->addStrValue('applyStartDate', $criteria['applyStartDate']);
        $parameterInfoList->addStrValue('applyEndDate', $criteria['applyEndDate'] ?: '9999/99/99');
        $parameterInfoList->addIntValue('kigyoCode', $criteria['kigyoCode']);
        $parameterInfoList->addIntValue('shokuzaiId_20', $criteria['shokuzaiId']);
        $parameterInfoList->addIntValue('shokuzaiId_21', $criteria['shokuzaiId']);
        $parameterInfoList->addIntValue('shokuzaiId_22', $criteria['shokuzaiId']);
        $parameterInfoList->addStrValue('createDateTime_20', $criteria['createDateTime_tmf210']);
        $parameterInfoList->addStrValue('aspitId_20', $this->getAspitID());

        // 帳合仕入先ユーザの場合、ログオン仕入先CD（帳合仕入先）で絞り込む
        if ($criteria['isChoai']) {
            $sql .= ' AND [業者企業食材_店舗毎].[帳合先CD] = :choaiCode ';
            $parameterInfoList->addIntValue('choaiCode', $aspitSession->workComCode());
        }

        //---------------------------------------------------------
        // ここまでがINSERT～SELECT～FROM～JOIN～WHERE句固定条件の部分
        // 残りの条件は後述
        //---------------------------------------------------------

        //--------------------
        // 店舗コード
        //--------------------
        switch ($criteria['tenpoCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($criteria['tenpoCodeFrom'])) {
                    $sql .= ' AND [業者企業食材_店舗毎].[店舗CD] = :tenpoCodeFrom ';
                    $parameterInfoList->addIntValue('tenpoCodeFrom', $criteria['tenpoCodeFrom']);
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($criteria['tenpoCodeFrom'])) {
                    $sql .= ' AND [業者企業食材_店舗毎].[店舗CD] >= :tenpoCodeFrom ';
                    $parameterInfoList->addIntValue('tenpoCodeFrom', $criteria['tenpoCodeFrom']);
                }
                if ($this->notEmpty($criteria['tenpoCodeTo'])) {
                    $sql .= ' AND [業者企業食材_店舗毎].[店舗CD] <= :tenpoCodeTo ';
                    $parameterInfoList->addIntValue('tenpoCodeTo', $criteria['tenpoCodeTo']);
                }
                break;
        }

        //--------------------
        // 店舗名
        //--------------------
        switch ($criteria['tenpoNameMethod']) {
            case NameMethod::FUZZY_SEARCH: // 部分一致
                if ($this->notEmpty($criteria['tenpoName'])) {
                    $sql .= " AND ISNULL([業者企業食材_店舗毎].[店舗名称], '') LIKE :tenpoName ";
                    $parameterInfoList->addStrValue('tenpoName', $this->formatToFuzzySearch($criteria['tenpoName']));
                }
                break;
            case NameMethod::EXACT_MATCH: // 完全一致
                if ($this->notEmpty($criteria['tenpoName'])) {
                    $sql .= " AND ISNULL([業者企業食材_店舗毎].[店舗名称], '') = :tenpoName ";
                    $parameterInfoList->addStrValue('tenpoName', $criteria['tenpoName']);
                }
                break;
            case NameMethod::FORWARD_MATCH: // 前方一致
                if ($this->notEmpty($criteria['tenpoName'])) {
                    $sql .= " AND ISNULL([業者企業食材_店舗毎].[店舗名称], '') LIKE :tenpoName ";
                    $parameterInfoList->addStrValue('tenpoName', $this->formatToForwardMatch($criteria['tenpoName']));
                }
                break;
            case NameMethod::BACKWARD_MATCH: // 後方一致
                if ($this->notEmpty($criteria['tenpoName'])) {
                    $sql .= " AND ISNULL([業者企業食材_店舗毎].[店舗名称], '') LIKE :tenpoName ";
                    $parameterInfoList->addStrValue('tenpoName', $this->formatToBackwardMatch($criteria['tenpoName']));
                }
                break;
        }

        //--------------------
        // 設定
        //--------------------
        switch ($criteria['settingExistsFilter']) {
            case ExistsFilter::EXISTS: // 設定済
                $sql .= <<<PARTS
 AND [業者企業食材_店舗毎].[設定区分] IN (
 {$def(Tmf212Define::SETTING_EXISTS)}
,{$def(Tmf212Define::SETTING_CANCEL)}
,{$def(Tmf212Define::SETTING_DELETABLE)}
,{$def(Tmf212Define::SETTING_UNABLE_EDIT)}
)
PARTS;
                break;
            case ExistsFilter::NOT_EXISTS: // 未設定
                $sql .= <<<PARTS
 AND [業者企業食材_店舗毎].[設定区分] IN (
 {$def(Tmf212Define::SETTING_NOT_EXISTS)}
,{$def(Tmf212Define::SETTING_ADD)}
,{$def(Tmf212Define::SETTING_DELETE)}
,{$def(Tmf212Define::SETTING_UNABLE_ADD)}
)
PARTS;
                break;
            case ExistsFilter::ALL: // 全て
                break;
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        if ($criteria['isChoai']) {
            $this->bindSelectedTenpoValue_choai($stmt, $criteria['baseDate'], 'prefix', $aspitSession->workComCode());
        } else {
            $this->bindSelectedTenpoValue_shiiresaki($stmt, $criteria['kigyoTenpo'], $criteria['baseDate'], 'prefix', $aspitSession->workComCode(), $aspitSession->workBrcCode());
        }
        $stmt->bindParameterInfoList($parameterInfoList);
        return $stmt->executeSql();
    }

    /**
     * [WM_業者企業食材_店舗毎_一時保存]の行番号更新処理。
     *
     * @param string $createDateTime [WM_業者企業食材_店舗毎_一時保存].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkRowNumber(string $createDateTime, array $criteria)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WM_業者企業食材_店舗毎_一時保存] SET
 [行番号] = TMP.行番号
 FROM
(SELECT
 [作成日時]
,[AspitID]
,[企業CD]
,[店舗CD]
,ROW_NUMBER() OVER ( ORDER BY [店舗CD] ) AS 行番号
 FROM [WM_業者企業食材_店舗毎_一時保存]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
) AS TMP
 WHERE TMP.[作成日時] = [WM_業者企業食材_店舗毎_一時保存].[作成日時]
 AND TMP.[AspitID] = [WM_業者企業食材_店舗毎_一時保存].[AspitID]
 AND TMP.[企業CD] = [WM_業者企業食材_店舗毎_一時保存].[企業CD]
 AND TMP.[店舗CD] = [WM_業者企業食材_店舗毎_一時保存].[店舗CD]
SQL;
        switch ($criteria['displayOrder']) {
            case '1': // 業態コード
                $sql = str_replace('ORDER BY [店舗CD]', 'ORDER BY [業態CD], [店舗CD]', $sql);
                break;
            case '2': // 地区コード
                $sql = str_replace('ORDER BY [店舗CD]', 'ORDER BY [地区CD], [店舗CD]', $sql);
                break;
            case '3': // 店舗コード
                break;
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        $stmt->executeSql();
    }

    /**
     * ページ遷移や更新要求のリクエストによる[WM_業者企業食材_店舗毎_一時保存]更新処理。
     *
     * @param string $createDateTime [WM_業者企業食材_店舗毎_一時保存].[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWorkByRequestData(string $createDateTime, array $requestData)
    {
        //SQL構築：キャンセル
        $sqlToCancel = <<<SQL
UPDATE [WM_業者企業食材_店舗毎_一時保存] SET
 [設定区分] = :setting
,[業者適用開始日] = :applyStartDate
,[業者適用終了日] = :applyEndDate
,[業者新単価開始日] = :newTankaStartDate
,[業者本部旧売価] = :oldHonbuTanka
,[業者本部新売価] = :newHonbuTanka
,[業者店舗旧売価] = :oldTenpoTanka
,[業者店舗新売価] = :newTenpoTanka
,[業者店舗旧単価適用区分] = :oldTenpoTankaKubun
,[業者店舗新単価適用区分] = :newTenpoTankaKubun
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [企業CD] = :kigyoCode
 AND [店舗CD] = :tenpoCode
SQL;
        //SQL構築：追加
        $search = <<<PARTS
,[業者適用開始日] = :applyStartDate
,[業者適用終了日] = :applyEndDate
,[業者新単価開始日] = :newTankaStartDate
,[業者本部旧売価] = :oldHonbuTanka
,[業者本部新売価] = :newHonbuTanka
,[業者店舗旧売価] = :oldTenpoTanka
,[業者店舗新売価] = :newTenpoTanka
,[業者店舗旧単価適用区分] = :oldTenpoTankaKubun
,[業者店舗新単価適用区分] = :newTenpoTankaKubun
PARTS;
        $sqlToAdd = str_replace($search, '', $sqlToCancel);

        if (array_key_exists('key', $requestData)) {
            $maxKey = (int)$requestData['key'];
            for ($key = 0; $key <= $maxKey; $key++) {
                //行番号の情報があるレコードを１行ずつ更新する
                $requestData += [
                    'tenpoCode_' . $key          => 0,
                    'settingDisabled_' . $key    => '',
                    'settingEnabled_' . $key     => '',
                    'applyStartDate_' . $key     => '',
                    'applyEndDate_' . $key       => '9999/99/99',
                    'honbuTanka_' . $key         => 0,
                    'tenpoTanka_' . $key         => 0,
                    'tenpoTankaKubun_' . $key    => 2,
                    'newTankaStartDate_' . $key  => '9999/99/99',
                    'newHonbuTanka_' . $key      => 0,
                    'newTenpoTanka_' . $key      => 0,
                    'newTenpoTankaKubun_' . $key => 2,
                ];

                if ($this->notEmpty($requestData['settingEnabled_' . $key])) {
                    //・設定有 or キャンセルボタンが表示されている場合 -> 全項目更新
                    //新単価開始日が未設定時、新単価系は初期値で設定する
                    $isEnabledNewTanka = $requestData['newTankaStartDate_' . $key] !== '' && $requestData['newTankaStartDate_' . $key] !== '9999/99/99';
                    //プリペアドステートメント
                    $stmt = $this->prepare($sqlToCancel);
                    $stmt->bindStrValue('createDateTime', $createDateTime);
                    $stmt->bindStrValue('aspitId', $this->getAspitID());
                    $stmt->bindIntValue('kigyoCode', $requestData['kigyoCode']); // tmf210から引き継ぎ
                    $stmt->bindIntValue('tenpoCode', $requestData['tenpoCode_' . $key]);
                    $stmt->bindIntValue('setting', $requestData['settingEnabled_' . $key]);
                    $stmt->bindStrValue('applyStartDate', $requestData['applyStartDate_' . $key]);
                    $stmt->bindStrValue('applyEndDate', $requestData['applyEndDate_' . $key] ?: '9999/99/99');
                    $stmt->bindStrValue('newTankaStartDate', $isEnabledNewTanka ? $requestData['newTankaStartDate_' . $key] : '9999/99/99');
                    $stmt->bindDecValue('oldHonbuTanka', $requestData['honbuTanka_' . $key]);
                    $stmt->bindDecValue('newHonbuTanka', $isEnabledNewTanka ? $requestData['newHonbuTanka_' . $key] : '0.00');
                    $stmt->bindDecValue('oldTenpoTanka', $requestData['tenpoTanka_' . $key]);
                    $stmt->bindDecValue('newTenpoTanka', $isEnabledNewTanka ? $requestData['newTenpoTanka_' . $key] : '0.00');
                    $stmt->bindIntValue('oldTenpoTankaKubun', $requestData['tenpoTankaKubun_' . $key]);
                    $stmt->bindIntValue('newTenpoTankaKubun', $isEnabledNewTanka ? $requestData['newTenpoTankaKubun_' . $key] : 2);
                    //更新処理
                    $stmt->executeSql();
                } else if ($this->notEmpty($requestData['settingDisabled_' . $key])) {
                    //・追加ボタンが表示されている場合、設定区分のみ更新
                    //（追加⇒キャンセルとしたとき初期値を維持するため他項目はそのまま）
                    //プリペアドステートメント
                    $stmt = $this->prepare($sqlToAdd);
                    $stmt->bindStrValue('createDateTime', $createDateTime);
                    $stmt->bindStrValue('aspitId', $this->getAspitID());
                    $stmt->bindIntValue('kigyoCode', $requestData['kigyoCode']); // tmf210から引き継ぎ
                    $stmt->bindIntValue('tenpoCode', $requestData['tenpoCode_' . $key]);
                    $stmt->bindIntValue('setting', $requestData['settingDisabled_' . $key]);
                    //更新処理
                    $stmt->executeSql();
                }
            }
        }
    }

    /**
     * 全明細一括反映による[WM_業者企業食材_店舗毎_一時保存]更新処理。
     *
     * ・表示中のページ（明細フォーム）は送信しないため、DBと画面が一致するとは限らない。
     *
     * @param string $createDateTime [WM_業者企業食材_店舗毎_一時保存].[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWorkWhereAllByRequestData(string $createDateTime, array $requestData)
    {
        //定数を展開する
        $def = function ($s) {
            return $s;
        };
        //SQL構築
        $sql = <<<SQL
UPDATE [WM_業者企業食材_店舗毎_一時保存] SET
 [業者適用開始日] = :applyStartDate
,[業者適用終了日] = :applyEndDate
,[業者新単価開始日] = :newTankaStartDate
,[業者本部旧売価] = :honbuTanka
,[業者本部新売価] = :newHonbuTanka
,[業者店舗旧売価] = :tenpoTanka
,[業者店舗新売価] = :newTenpoTanka
,[業者店舗旧単価適用区分] = :tenpoTankaKubun
,[業者店舗新単価適用区分] = :newTenpoTankaKubun
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [設定区分] IN (
     {$def(Tmf212Define::SETTING_EXISTS)}
    ,{$def(Tmf212Define::SETTING_CANCEL)}
    ,{$def(Tmf212Define::SETTING_DELETABLE)}
 )
SQL;
        //初期値をマージ
        $requestData += [
            'applyStartDate'     => '',
            'applyEndDate'       => '9999/99/99',
            'honbuTanka'         => 0,
            'tenpoTanka'         => 0,
            'tenpoTankaKubun'    => 2,
            'newTankaStartDate'  => '9999/99/99',
            'newHonbuTanka'      => 0,
            'newTenpoTanka'      => 0,
            'newTenpoTankaKubun' => 2,
        ];

        //新単価開始日が未設定時、新単価系は初期値で設定する
        $isEnabledNewTanka = $requestData['newTankaStartDate'] !== '' && $requestData['newTankaStartDate'] !== '9999/99/99';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('applyStartDate', $requestData['applyStartDate']);
        $stmt->bindStrValue('applyEndDate', $requestData['applyEndDate']);
        $stmt->bindStrValue('newTankaStartDate', $isEnabledNewTanka ? $requestData['newTankaStartDate'] : '9999/99/99');
        $stmt->bindDecValue('honbuTanka', $requestData['honbuTanka']);
        $stmt->bindDecValue('newHonbuTanka', $isEnabledNewTanka ? $requestData['newHonbuTanka'] : '0.00');
        $stmt->bindDecValue('tenpoTanka', $requestData['tenpoTanka']);
        $stmt->bindDecValue('newTenpoTanka', $isEnabledNewTanka ? $requestData['newTenpoTanka'] : '0.00');
        $stmt->bindIntValue('tenpoTankaKubun', $requestData['tenpoTankaKubun']);
        $stmt->bindIntValue('newTenpoTankaKubun', $isEnabledNewTanka ? $requestData['newTenpoTankaKubun'] : 2);
        //更新処理
        $stmt->executeSql();
    }

    /**
     * [WM_業者企業食材_店舗毎_一時保存]レコード取得処理（ページネーションあり）。
     *
     * @param string     $createDateTime [WM_業者企業食材_店舗毎_一時保存].[作成日時]
     * @param PagingItem $pagingData     ページネーション用
     * @param array      $criteria       検索条件（画面からのリクエストデータ）
     * @return PagingItem 検索結果
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSearchMeisai(string $createDateTime, PagingItem $pagingData, array $criteria): PagingItem
    {
        //SQL構築(件数取得)
        $sql = <<<SQL
SELECT
 COUNT(*) AS 件数
 FROM [WM_業者企業食材_店舗毎_一時保存] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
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
,[店舗CD]
,[店舗名]
,[業態CD]
,[業態名]
,[地区CD]
,[地区名]
,[帳合先名]
,[設定区分]
,[業者適用開始日]
,[業者適用終了日]
,[業者新単価開始日]
,[業者本部旧売価]
,[業者本部新売価]
,[業者店舗旧売価]
,[業者店舗新売価]
,[業者店舗旧単価適用区分]
,[業者店舗新単価適用区分]
,[企業適用開始日]
,[企業適用終了日]
,[企業新単価開始日]
,[企業本部旧売価]
,[企業本部新売価]
,[企業店舗旧売価]
,[企業店舗新売価]
,[企業店舗旧単価適用区分]
,[企業店舗新単価適用区分]
,[行番号]
 FROM [WM_業者企業食材_店舗毎_一時保存] WITH(NOLOCK)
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
        $data = $stmt->selectArrayData();

        // 業態コードor地区コードでグルーピング
        $pagingData->data = array_reduce($data, function ($carry, $item) use ($criteria) {
            $code = '';
            $text = '';
            switch ($criteria['displayOrder']) {
                case '1': // 業態コード
                    $code = $item['業態CD'];
                    $text = "{$item['業態CD']} {$item['業態名']}";
                    break;
                case '2': // 地区コード
                    $code = $item['地区CD'];
                    $text = "{$item['地区CD']} {$item['地区名']}";
                    break;
                case '3': // 店舗コード
                    break;
            }
            if (!array_key_exists($code, $carry)) {
                $carry[$code] = ['text' => $text];
            }
            $carry[$code]['list'][] = $item;
            return $carry;
        }, []);

        return $pagingData;
    }
    //endregion

    //region updateメソッドでの利用を想定したメソッド

    /**
     * [WM_業者企業食材_店舗毎_対象店舗]登録処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertTargetWorkTable(array $requestData): void
    {
        //事前削除
        $this->deleteTargetWorkTable($requestData);
        //INSERT実行
        $this->insertTargetWork($requestData);
    }


    /**
     * [WM_業者企業食材_店舗毎_対象店舗]事前削除
     *
     * @param array $requestData 画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteTargetWorkTable(array $requestData)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [WM_業者企業食材_店舗毎_対象店舗]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [企業CD] = :kigyoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $requestData['createDateTime_tmf210']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $requestData['kigyoCode']);
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * [WM_業者企業食材_店舗毎_対象店舗]登録処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertTargetWork(array $requestData): void
    {
        //定数を展開する
        $def = function ($s) {
            return $s;
        };
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WM_業者企業食材_店舗毎_対象店舗]
([作成日時]
,[AspitID]
,[食材ID]
,[企業CD]
,[店舗CD]
,[設定区分]
,[適用開始日]
,[適用終了日]
,[新単価開始日]
,[本部旧売価]
,[本部新売価]
,[店舗旧売価]
,[店舗新売価]
,[店舗旧単価適用区分]
,[店舗新単価適用区分]
)
SELECT
 :createDateTime_00 AS [作成日時]
,:aspitId_00 AS [AspitID]
,[食材ID]
,[企業CD]
,[店舗CD]
,[設定区分]
,[業者適用開始日]
,[業者適用終了日]
,[業者新単価開始日]
,[業者本部旧売価]
,[業者本部新売価]
,[業者店舗旧売価]
,[業者店舗新売価]
,[業者店舗旧単価適用区分]
,[業者店舗新単価適用区分]
 FROM [WM_業者企業食材_店舗毎_一時保存] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime_20
 AND [AspitID] = :aspitId_20
 AND [企業CD] = :kigyoCode_20
 AND [設定区分] IN (
     {$def(Tmf212Define::SETTING_EXISTS)}
    ,{$def(Tmf212Define::SETTING_CANCEL)}
    ,{$def(Tmf212Define::SETTING_DELETE)}
    ,{$def(Tmf212Define::SETTING_DELETABLE)}
 )
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime_00', $requestData['createDateTime_tmf210']);
        $stmt->bindStrValue('aspitId_00', $this->getAspitID());
        $stmt->bindStrValue('createDateTime_20', $requestData['createDateTime']);
        $stmt->bindStrValue('aspitId_20', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode_20', $requestData['kigyoCode']);
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * 店舗毎単価マスタの更新処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return bool 更新対象ありの場合true
     * @throws AspitDatabaseException DBエラー発生時
     * @see Tmf210Dao::transactionForUpdate DB登録内容が同じであること（店舗毎単価のみ変更した挙動を踏襲する）
     */
    public function updateRecordsByWork(array $requestData): bool
    {
        $shokuzaiRule = (new ShokuzaiRuleMasterDao($this->info))->selectShokuzaiRuleMaster($requestData['kigyoCode'], $requestData['workShiiresakiCode']);
        $settingList = $this->selectSettingList($requestData);
        $shokuzaiId = (int)$requestData['shokuzaiId'];
        $updateInfo = [
            'kigyoReflectUserId' => 'aspit',
            'logonUserId'        => $this->getAspitSession()->logonUserId(),
            'logonUserType'      => $this->getAspitSession()->logonUserType(),
            'updateDateTime'     => date_create_immutable()->format(DateTimeUtility::DATE_TIME),
            'lastUpdateStatus'   => 10, //10:画面
        ];

        // 自動承認フラグ取得
        $isAutoApprove = $this->isAutoApprove($requestData['approveStatus'], $settingList['食材自動承認区分']);
        // 企業食材CDの取得
        if ($requestData['approveStatus'] !== ShoninStatus::UNAPPROVED_INSERT) {
            $kigyoShokuzaiCode = $requestData['kigyoShokuzaiCode'];
        } else {
            // 企業側で更新されているかどうかチェックする。
            if ($this->selectExistGyoshaKigyoShokuzaiByUpdated($requestData)) {
                throw new AspitDatabaseException('他のユーザからの更新があった為、更新できません。');
            }
            // 企業食材の自動付番コード取得
            $kigyoShokuzaiCode = $this->selectRuleAndAutoKigyoShokuzaiCode($requestData, $isAutoApprove, $shokuzaiRule);
        }
        // 企業情報更新フラグ取得
        if ($isAutoApprove) {
            $isUpdateKigyo = true; // 自動承認する場合、更新する。
        } else {
            $isUpdateKigyo = $this->isUpdateKigyo($shokuzaiId, $shokuzaiRule);
        }
        // M_企業食材のマージ区分取得
        if (!$isAutoApprove) {
            $mergeType = 0; // 自動承認しない場合、登録しない。
        } else {
            $mergeType = $this->getMergeTypeKigyoShokuzai($shokuzaiId, ($settingList['食材自動切換区分'] === '1'));
            if ($mergeType === 0) {
                $isAutoApprove = false; // M_企業食材を更新しない場合、自動承認しない。
            }
        }
        // 承認通知フラグ取得
        if ($isAutoApprove) {
            $isAlertApprove = false; // 自動承認する場合、通知しない。
        } else {
            $isAlertApprove = $this->isAlertApprove($requestData['approveStatus']);
        }

        //-------------------------------------------------------------
        // 各テーブルの更新処理
        //-------------------------------------------------------------
        // M_業者企業食材 更新
        if (!$this->updateGyoshaKigyoShokuzai($requestData, $kigyoShokuzaiCode, $isAutoApprove, $isAlertApprove, $isUpdateKigyo, $updateInfo)) {
            // 以降の処理は不要
            return false;
        }

        // TMP_M_業者企業食材_1次承認 削除
        $this->deleteTMPShiiresakiShokuzaiMasterFirstApproved($shokuzaiId);

        // TMP_M_業者企業食材_単価_1次承認 削除
        if ($settingList['N価使用区分'] === '1') {
            $this->deleteTMPGyoshaKigyoShokuzaiTankaMasterFirstApproved($shokuzaiId);
        }

        switch ($mergeType) {
            case 1: // M_企業食材 登録
                $this->insertKigyoShokuzai($shokuzaiId, $kigyoShokuzaiCode, $updateInfo);
                break;
            case 2: // M_企業食材 更新
                $this->updateKigyoShokuzaiAsAutoApprove($shokuzaiId, $updateInfo);
                break;
            case 3: // M_企業食材 更新（新食材ID）
                $this->updateKigyoShokuzaiAsAutoSwitch($shokuzaiId, $updateInfo);
                break;
        }

        // PM_業者企業食材_承認履歴_登録更新 実行
        $this->executePMGyoshaKigyoShokuzaiShoninHistoryUpdate($shokuzaiId, $isAlertApprove);

        // M_業者企業食材_店舗毎 更新
        $this->updateGyoshaKigyoShokuzaiPerTenpo($requestData, $isAutoApprove, $isAlertApprove, $isUpdateKigyo, $updateInfo);

        return true;
    }

    /**
     * [M_業者企業食材]更新処理。
     *
     * @param array  $requestData       画面からのリクエストデータ
     * @param string $kigyoShokuzaiCode 企業食材CD
     * @param bool   $isAutoApprove     自動承認フラグ
     * @param bool   $isAlertApprove    承認通知フラグ
     * @param bool   $isUpdateKigyo     企業情報更新フラグ
     * @param array  $updateInfo        更新情報
     * @return int 更新件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateGyoshaKigyoShokuzai(array $requestData, string $kigyoShokuzaiCode, bool $isAutoApprove, bool $isAlertApprove, bool $isUpdateKigyo, array $updateInfo): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [M_業者企業食材] SET
 [企業食材CD] = :kigyoShokuzaiCode
,[登録ﾕｰｻﾞID] = CASE WHEN [登録ﾕｰｻﾞID] IS NULL THEN :registerUserId ELSE [登録ﾕｰｻﾞID] END
,[登録日付] = CASE WHEN [登録日付] IS NULL THEN :registerDateTime ELSE [登録日付] END
,[修正ﾕｰｻﾞID] = CASE WHEN [登録ﾕｰｻﾞID] IS NULL AND [修正日付] IS NULL THEN [修正ﾕｰｻﾞID] ELSE :modifyUserId END
,[修正日付] = CASE WHEN [登録日付] IS NULL AND [修正日付] IS NULL THEN [修正日付] ELSE :modifyDateTime END
,[企業反映ﾕｰｻﾞID] = :kigyoReflectUserId
,[企業反映日付] = :kigyoReflectDateTime
,[企業更新ﾌﾗｸﾞ] = 0
,[最終更新ﾕｰｻﾞID] = :lastUpdateUserId
,[最終更新日付] = :lastUpdateDateTime
,[最終更新利用者区分] = :lastUpdateUserType
,[最終更新ｽﾃｰﾀｽ] = :lastUpdateStatus
 WHERE [食材ID] = :shokuzaiId
 AND (
     EXISTS (
     SELECT *
     FROM [WM_業者企業食材_店舗毎_一時保存]
     LEFT JOIN [M_業者企業食材_店舗毎]
     ON [WM_業者企業食材_店舗毎_一時保存].[食材ID] = [M_業者企業食材_店舗毎].[食材ID]
     AND [WM_業者企業食材_店舗毎_一時保存].[店舗CD] = [M_業者企業食材_店舗毎].[店舗CD]
     WHERE [WM_業者企業食材_店舗毎_一時保存].[作成日時] = :createDateTime_perTenpo
     AND [WM_業者企業食材_店舗毎_一時保存].[AspitID] = :aspitId_perTenpo
     AND [WM_業者企業食材_店舗毎_一時保存].[食材ID] = [M_業者企業食材].[食材ID]
     AND [WM_業者企業食材_店舗毎_一時保存].[企業CD] = :kigyoCode_perTenpo
     AND (
         [WM_業者企業食材_店舗毎_一時保存].[設定区分] = :settingCancel_perTenpo AND ISNULL([M_業者企業食材_店舗毎].[食材ID], 0) = 0
      OR [WM_業者企業食材_店舗毎_一時保存].[設定区分] = :settingDelete_perTenpo AND ISNULL([M_業者企業食材_店舗毎].[食材ID], 0) <> 0
      OR [WM_業者企業食材_店舗毎_一時保存].[業者適用開始日] <> [M_業者企業食材_店舗毎].[業者適用開始日]
      OR [WM_業者企業食材_店舗毎_一時保存].[業者適用終了日] <> [M_業者企業食材_店舗毎].[業者適用終了日]
      OR [WM_業者企業食材_店舗毎_一時保存].[業者新単価開始日] <> [M_業者企業食材_店舗毎].[業者新単価開始日]
      OR [WM_業者企業食材_店舗毎_一時保存].[業者本部旧売価] <> [M_業者企業食材_店舗毎].[業者本部旧売価]
      OR [WM_業者企業食材_店舗毎_一時保存].[業者本部新売価] <> [M_業者企業食材_店舗毎].[業者本部新売価]
      OR [WM_業者企業食材_店舗毎_一時保存].[業者店舗旧売価] <> [M_業者企業食材_店舗毎].[業者店舗旧売価]
      OR [WM_業者企業食材_店舗毎_一時保存].[業者店舗新売価] <> [M_業者企業食材_店舗毎].[業者店舗新売価]
      OR [WM_業者企業食材_店舗毎_一時保存].[業者店舗旧単価適用区分] <> [M_業者企業食材_店舗毎].[業者店舗旧単価適用区分]
      OR [WM_業者企業食材_店舗毎_一時保存].[業者店舗新単価適用区分] <> [M_業者企業食材_店舗毎].[業者店舗新単価適用区分]
      OR [WM_業者企業食材_店舗毎_一時保存].[業者適用開始日] <> [M_業者企業食材_店舗毎].[適用開始日]
      OR [WM_業者企業食材_店舗毎_一時保存].[業者適用終了日] <> [M_業者企業食材_店舗毎].[適用終了日]
      OR [WM_業者企業食材_店舗毎_一時保存].[業者新単価開始日] <> [M_業者企業食材_店舗毎].[新単価開始日]
      OR [WM_業者企業食材_店舗毎_一時保存].[業者本部旧売価] <> [M_業者企業食材_店舗毎].[本部旧売価]
      OR [WM_業者企業食材_店舗毎_一時保存].[業者本部新売価] <> [M_業者企業食材_店舗毎].[本部新売価]
      OR [WM_業者企業食材_店舗毎_一時保存].[業者店舗旧売価] <> [M_業者企業食材_店舗毎].[店舗旧売価]
      OR [WM_業者企業食材_店舗毎_一時保存].[業者店舗新売価] <> [M_業者企業食材_店舗毎].[店舗新売価]
      OR [WM_業者企業食材_店舗毎_一時保存].[業者店舗旧単価適用区分] <> [M_業者企業食材_店舗毎].[店舗旧単価適用区分]
      OR [WM_業者企業食材_店舗毎_一時保存].[業者店舗新単価適用区分] <> [M_業者企業食材_店舗毎].[店舗新単価適用区分]
     )
     )
  OR [M_業者企業食材].[企業更新ﾌﾗｸﾞ] = 1
 )
SQL;
        if ($isAlertApprove) {
            $search = <<<PARTS
,[企業反映ﾕｰｻﾞID] = :kigyoReflectUserId
,[企業反映日付] = :kigyoReflectDateTime
PARTS;
            $sql = str_replace($search, '', $sql);
        }
        if (!$isAutoApprove) {
            $search = <<<PARTS
      OR [WM_業者企業食材_店舗毎_一時保存].[業者適用開始日] <> [M_業者企業食材_店舗毎].[適用開始日]
      OR [WM_業者企業食材_店舗毎_一時保存].[業者適用終了日] <> [M_業者企業食材_店舗毎].[適用終了日]
PARTS;
            $sql = str_replace($search, '', $sql);
            $search = <<<PARTS
  OR [M_業者企業食材].[企業更新ﾌﾗｸﾞ] = 1
PARTS;
            $sql = str_replace($search, '', $sql);
        }
        if (!$isUpdateKigyo) {
            $search = <<<PARTS
      OR [WM_業者企業食材_店舗毎_一時保存].[業者新単価開始日] <> [M_業者企業食材_店舗毎].[新単価開始日]
      OR [WM_業者企業食材_店舗毎_一時保存].[業者本部旧売価] <> [M_業者企業食材_店舗毎].[本部旧売価]
      OR [WM_業者企業食材_店舗毎_一時保存].[業者本部新売価] <> [M_業者企業食材_店舗毎].[本部新売価]
      OR [WM_業者企業食材_店舗毎_一時保存].[業者店舗旧売価] <> [M_業者企業食材_店舗毎].[店舗旧売価]
      OR [WM_業者企業食材_店舗毎_一時保存].[業者店舗新売価] <> [M_業者企業食材_店舗毎].[店舗新売価]
      OR [WM_業者企業食材_店舗毎_一時保存].[業者店舗旧単価適用区分] <> [M_業者企業食材_店舗毎].[店舗旧単価適用区分]
      OR [WM_業者企業食材_店舗毎_一時保存].[業者店舗新単価適用区分] <> [M_業者企業食材_店舗毎].[店舗新単価適用区分]
PARTS;
            $sql = str_replace($search, '', $sql);
        }

        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoShokuzaiCode', $kigyoShokuzaiCode);
        $stmt->bindStrValue('registerUserId', $updateInfo['logonUserId']);
        $stmt->bindStrValue('registerDateTime', $updateInfo['updateDateTime']);
        $stmt->bindStrValue('modifyUserId', $updateInfo['logonUserId']);
        $stmt->bindStrValue('modifyDateTime', $updateInfo['updateDateTime']);
        if (!$isAlertApprove) {
            $stmt->bindStrValue('kigyoReflectUserId', $updateInfo['kigyoReflectUserId']);
            $stmt->bindStrValue('kigyoReflectDateTime', $updateInfo['updateDateTime']);
        }
        $stmt->bindStrValue('lastUpdateUserId', $updateInfo['logonUserId']);
        $stmt->bindStrValue('lastUpdateDateTime', $updateInfo['updateDateTime']);
        $stmt->bindIntValue('lastUpdateUserType', $updateInfo['logonUserType']);
        $stmt->bindIntValue('lastUpdateStatus', $updateInfo['lastUpdateStatus']);
        $stmt->bindIntValue('shokuzaiId', $requestData['shokuzaiId']);
        $stmt->bindStrValue('createDateTime_perTenpo', $requestData['createDateTime']);
        $stmt->bindStrValue('aspitId_perTenpo', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode_perTenpo', $requestData['kigyoCode']);
        $stmt->bindIntValue('settingCancel_perTenpo', Tmf212Define::SETTING_CANCEL);
        $stmt->bindIntValue('settingDelete_perTenpo', Tmf212Define::SETTING_DELETE);
        return $stmt->executeSql();
    }

    /**
     * [M_業者企業食材_店舗毎]更新処理。
     *
     * @param array $requestData    画面からのリクエストデータ
     * @param bool  $isAutoApprove  自動承認フラグ
     * @param bool  $isAlertApprove 承認通知フラグ
     * @param bool  $isUpdateKigyo  企業情報更新フラグ
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateGyoshaKigyoShokuzaiPerTenpo(array $requestData, bool $isAutoApprove, bool $isAlertApprove, bool $isUpdateKigyo, array $updateInfo)
    {
        //定数を展開する
        $def = function ($s) {
            return $s;
        };

        //---------------------------------------------------------
        // 削除
        //  ・WM_業者企業食材_店舗毎_一時保存.設定区分＝削除
        //---------------------------------------------------------
        $sql = <<<SQL
DELETE FROM [M_業者企業食材_店舗毎]
WHERE [食材ID] = :shokuzaiId
AND EXISTS (
    SELECT *
    FROM [WM_業者企業食材_店舗毎_一時保存]
    WHERE [作成日時] = :createDateTime
    AND [AspitID] = :aspitId
    AND [企業CD] = :kigyoCode
    AND [設定区分] = {$def(Tmf212Define::SETTING_DELETE)}
    AND [WM_業者企業食材_店舗毎_一時保存].[食材ID] = [M_業者企業食材_店舗毎].[食材ID]
    AND [WM_業者企業食材_店舗毎_一時保存].[店舗CD] = [M_業者企業食材_店舗毎].[店舗CD]
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shokuzaiId', $requestData['shokuzaiId']);
        $stmt->bindStrValue('createDateTime', $requestData['createDateTime']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $requestData['kigyoCode']);
        //SQL実行
        $stmt->executeSql();

        //---------------------------------------------------------
        // 更新
        //  ・WM_業者企業食材_店舗毎_一時保存.設定区分＝設定有り
        //  ・変更があるレコードのみ
        //---------------------------------------------------------
        $sql = <<<SQL
UPDATE [M_業者企業食材_店舗毎] SET
 [業者適用開始日] = [WM_業者企業食材_店舗毎_一時保存].[業者適用開始日]
,[業者適用終了日] = [WM_業者企業食材_店舗毎_一時保存].[業者適用終了日]
,[業者新単価開始日] = [WM_業者企業食材_店舗毎_一時保存].[業者新単価開始日]
,[業者本部旧売価] = [WM_業者企業食材_店舗毎_一時保存].[業者本部旧売価]
,[業者本部新売価] = [WM_業者企業食材_店舗毎_一時保存].[業者本部新売価]
,[業者店舗旧売価] = [WM_業者企業食材_店舗毎_一時保存].[業者店舗旧売価]
,[業者店舗新売価] = [WM_業者企業食材_店舗毎_一時保存].[業者店舗新売価]
,[業者店舗旧単価適用区分] = [WM_業者企業食材_店舗毎_一時保存].[業者店舗旧単価適用区分]
,[業者店舗新単価適用区分] = [WM_業者企業食材_店舗毎_一時保存].[業者店舗新単価適用区分]
,[業者前回新単価開始日] = [M_業者企業食材_店舗毎].[業者新単価開始日]
,[業者前回本部旧売価] = [M_業者企業食材_店舗毎].[業者本部旧売価]
,[業者前回本部新売価] = [M_業者企業食材_店舗毎].[業者本部新売価]
,[業者前回店舗旧売価] = CASE [M_業者企業食材_店舗毎].[業者店舗旧単価適用区分]
 WHEN 0 THEN ROUND([M_業者企業食材_店舗毎].[業者本部旧売価] + [M_業者企業食材_店舗毎].[業者本部旧売価] * [M_業者企業食材_店舗毎].[業者店舗旧売価] / 100, 2)
 WHEN 1 THEN [M_業者企業食材_店舗毎].[業者本部旧売価] + [M_業者企業食材_店舗毎].[業者店舗旧売価]
 ELSE [M_業者企業食材_店舗毎].[業者店舗旧売価]
 END
,業者前回店舗新売価 = CASE [M_業者企業食材_店舗毎].[業者店舗新単価適用区分]
 WHEN 0 THEN ROUND([M_業者企業食材_店舗毎].[業者本部新売価] + [M_業者企業食材_店舗毎].[業者本部新売価] * [M_業者企業食材_店舗毎].[業者店舗新売価] / 100, 2)
 WHEN 1 THEN [M_業者企業食材_店舗毎].[業者本部新売価] + [M_業者企業食材_店舗毎].[業者店舗新売価]
 ELSE [M_業者企業食材_店舗毎].[業者店舗新売価]
 END
,[適用開始日] = [WM_業者企業食材_店舗毎_一時保存].[業者適用開始日]
,[適用終了日] = [WM_業者企業食材_店舗毎_一時保存].[業者適用終了日]
,[新単価開始日] = [WM_業者企業食材_店舗毎_一時保存].[業者新単価開始日]
,[本部旧売価] = [WM_業者企業食材_店舗毎_一時保存].[業者本部旧売価]
,[本部新売価] = [WM_業者企業食材_店舗毎_一時保存].[業者本部新売価]
,[店舗旧売価] = [WM_業者企業食材_店舗毎_一時保存].[業者店舗旧売価]
,[店舗新売価] = [WM_業者企業食材_店舗毎_一時保存].[業者店舗新売価]
,[店舗旧単価適用区分] = [WM_業者企業食材_店舗毎_一時保存].[業者店舗旧単価適用区分]
,[店舗新単価適用区分] = [WM_業者企業食材_店舗毎_一時保存].[業者店舗新単価適用区分]
,[前回新単価開始日] = [M_業者企業食材_店舗毎].[新単価開始日]
,[前回本部旧売価] = [M_業者企業食材_店舗毎].[本部旧売価]
,[前回本部新売価] = [M_業者企業食材_店舗毎].[本部新売価]
,[前回店舗旧売価] = CASE [M_業者企業食材_店舗毎].[店舗旧単価適用区分]
 WHEN 0 THEN ROUND([M_業者企業食材_店舗毎].[本部旧売価] + [M_業者企業食材_店舗毎].[本部旧売価] * [M_業者企業食材_店舗毎].[店舗旧売価] / 100, 2)
 WHEN 1 THEN [M_業者企業食材_店舗毎].[本部旧売価] + [M_業者企業食材_店舗毎].[店舗旧売価]
 ELSE [M_業者企業食材_店舗毎].[店舗旧売価]
 END
,[前回店舗新売価] = CASE [M_業者企業食材_店舗毎].[店舗新単価適用区分]
 WHEN 0 THEN ROUND([M_業者企業食材_店舗毎].[本部新売価] + [M_業者企業食材_店舗毎].[本部新売価] * [M_業者企業食材_店舗毎].[店舗新売価] / 100, 2)
 WHEN 1 THEN [M_業者企業食材_店舗毎].[本部新売価] + [M_業者企業食材_店舗毎].[店舗新売価]
 ELSE [M_業者企業食材_店舗毎].[店舗新売価]
 END
,[登録ﾕｰｻﾞID] = CASE WHEN [登録ﾕｰｻﾞID] IS NULL THEN :registerUserId ELSE [登録ﾕｰｻﾞID] END
,[登録日付] = CASE WHEN [登録日付] IS NULL THEN :registerDateTime ELSE [登録日付] END
,[修正ﾕｰｻﾞID] = CASE WHEN [登録ﾕｰｻﾞID] IS NULL AND [修正日付] IS NULL THEN [修正ﾕｰｻﾞID] ELSE :modifyUserId END
,[修正日付] = CASE WHEN [登録日付] IS NULL AND [修正日付] IS NULL THEN [修正日付] ELSE :modifyDateTime END
,[企業反映ﾕｰｻﾞID] = :kigyoReflectUserId
,[企業反映日付] = :kigyoReflectDateTime
 FROM [WM_業者企業食材_店舗毎_一時保存]
 WHERE [WM_業者企業食材_店舗毎_一時保存].[作成日時] = :createDateTime
 AND [WM_業者企業食材_店舗毎_一時保存].[AspitID] = :aspitId
 AND [WM_業者企業食材_店舗毎_一時保存].[企業CD] = :kigyoCode
 AND [WM_業者企業食材_店舗毎_一時保存].[設定区分] IN (
     {$def(Tmf212Define::SETTING_EXISTS)}
    ,{$def(Tmf212Define::SETTING_DELETABLE)}
 )
 AND [WM_業者企業食材_店舗毎_一時保存].[食材ID] = [M_業者企業食材_店舗毎].[食材ID]
 AND [WM_業者企業食材_店舗毎_一時保存].[店舗CD] = [M_業者企業食材_店舗毎].[店舗CD]
 AND (
     [WM_業者企業食材_店舗毎_一時保存].[業者適用開始日] <> [M_業者企業食材_店舗毎].[業者適用開始日]
  OR [WM_業者企業食材_店舗毎_一時保存].[業者適用終了日] <> [M_業者企業食材_店舗毎].[業者適用終了日]
  OR [WM_業者企業食材_店舗毎_一時保存].[業者新単価開始日] <> [M_業者企業食材_店舗毎].[業者新単価開始日]
  OR [WM_業者企業食材_店舗毎_一時保存].[業者本部旧売価] <> [M_業者企業食材_店舗毎].[業者本部旧売価]
  OR [WM_業者企業食材_店舗毎_一時保存].[業者本部新売価] <> [M_業者企業食材_店舗毎].[業者本部新売価]
  OR [WM_業者企業食材_店舗毎_一時保存].[業者店舗旧売価] <> [M_業者企業食材_店舗毎].[業者店舗旧売価]
  OR [WM_業者企業食材_店舗毎_一時保存].[業者店舗新売価] <> [M_業者企業食材_店舗毎].[業者店舗新売価]
  OR [WM_業者企業食材_店舗毎_一時保存].[業者店舗旧単価適用区分] <> [M_業者企業食材_店舗毎].[業者店舗旧単価適用区分]
  OR [WM_業者企業食材_店舗毎_一時保存].[業者店舗新単価適用区分] <> [M_業者企業食材_店舗毎].[業者店舗新単価適用区分]
  OR [WM_業者企業食材_店舗毎_一時保存].[業者適用開始日] <> [M_業者企業食材_店舗毎].[適用開始日]
  OR [WM_業者企業食材_店舗毎_一時保存].[業者適用終了日] <> [M_業者企業食材_店舗毎].[適用終了日]
  OR [WM_業者企業食材_店舗毎_一時保存].[業者新単価開始日] <> [M_業者企業食材_店舗毎].[新単価開始日]
  OR [WM_業者企業食材_店舗毎_一時保存].[業者本部旧売価] <> [M_業者企業食材_店舗毎].[本部旧売価]
  OR [WM_業者企業食材_店舗毎_一時保存].[業者本部新売価] <> [M_業者企業食材_店舗毎].[本部新売価]
  OR [WM_業者企業食材_店舗毎_一時保存].[業者店舗旧売価] <> [M_業者企業食材_店舗毎].[店舗旧売価]
  OR [WM_業者企業食材_店舗毎_一時保存].[業者店舗新売価] <> [M_業者企業食材_店舗毎].[店舗新売価]
  OR [WM_業者企業食材_店舗毎_一時保存].[業者店舗旧単価適用区分] <> [M_業者企業食材_店舗毎].[店舗旧単価適用区分]
  OR [WM_業者企業食材_店舗毎_一時保存].[業者店舗新単価適用区分] <> [M_業者企業食材_店舗毎].[店舗新単価適用区分]
 )
SQL;
        if ($isAlertApprove) {
            $search = <<<PARTS
,[企業反映ﾕｰｻﾞID] = :kigyoReflectUserId
,[企業反映日付] = :kigyoReflectDateTime
PARTS;
            $sql = str_replace($search, '', $sql);
        }
        if (!$isAutoApprove) {
            $search = <<<PARTS
,[適用開始日] = [WM_業者企業食材_店舗毎_一時保存].[業者適用開始日]
,[適用終了日] = [WM_業者企業食材_店舗毎_一時保存].[業者適用終了日]
PARTS;
            $sql = str_replace($search, '', $sql);
            $search = <<<PARTS
  OR [WM_業者企業食材_店舗毎_一時保存].[業者適用開始日] <> [M_業者企業食材_店舗毎].[適用開始日]
  OR [WM_業者企業食材_店舗毎_一時保存].[業者適用終了日] <> [M_業者企業食材_店舗毎].[適用終了日]
PARTS;
            $sql = str_replace($search, '', $sql);
        }
        if (!$isUpdateKigyo) {
            $search = <<<PARTS
,[新単価開始日] = [WM_業者企業食材_店舗毎_一時保存].[業者新単価開始日]
,[本部旧売価] = [WM_業者企業食材_店舗毎_一時保存].[業者本部旧売価]
,[本部新売価] = [WM_業者企業食材_店舗毎_一時保存].[業者本部新売価]
,[店舗旧売価] = [WM_業者企業食材_店舗毎_一時保存].[業者店舗旧売価]
,[店舗新売価] = [WM_業者企業食材_店舗毎_一時保存].[業者店舗新売価]
,[店舗旧単価適用区分] = [WM_業者企業食材_店舗毎_一時保存].[業者店舗旧単価適用区分]
,[店舗新単価適用区分] = [WM_業者企業食材_店舗毎_一時保存].[業者店舗新単価適用区分]
,[前回新単価開始日] = [M_業者企業食材_店舗毎].[新単価開始日]
,[前回本部旧売価] = [M_業者企業食材_店舗毎].[本部旧売価]
,[前回本部新売価] = [M_業者企業食材_店舗毎].[本部新売価]
,[前回店舗旧売価] = CASE [M_業者企業食材_店舗毎].[店舗旧単価適用区分]
 WHEN 0 THEN ROUND([M_業者企業食材_店舗毎].[本部旧売価] + [M_業者企業食材_店舗毎].[本部旧売価] * [M_業者企業食材_店舗毎].[店舗旧売価] / 100, 2)
 WHEN 1 THEN [M_業者企業食材_店舗毎].[本部旧売価] + [M_業者企業食材_店舗毎].[店舗旧売価]
 ELSE [M_業者企業食材_店舗毎].[店舗旧売価]
 END
,[前回店舗新売価] = CASE [M_業者企業食材_店舗毎].[店舗新単価適用区分]
 WHEN 0 THEN ROUND([M_業者企業食材_店舗毎].[本部新売価] + [M_業者企業食材_店舗毎].[本部新売価] * [M_業者企業食材_店舗毎].[店舗新売価] / 100, 2)
 WHEN 1 THEN [M_業者企業食材_店舗毎].[本部新売価] + [M_業者企業食材_店舗毎].[店舗新売価]
 ELSE [M_業者企業食材_店舗毎].[店舗新売価]
 END
PARTS;
            $sql = str_replace($search, '', $sql);
            $search = <<<PARTS
  OR [WM_業者企業食材_店舗毎_一時保存].[業者新単価開始日] <> [M_業者企業食材_店舗毎].[新単価開始日]
  OR [WM_業者企業食材_店舗毎_一時保存].[業者本部旧売価] <> [M_業者企業食材_店舗毎].[本部旧売価]
  OR [WM_業者企業食材_店舗毎_一時保存].[業者本部新売価] <> [M_業者企業食材_店舗毎].[本部新売価]
  OR [WM_業者企業食材_店舗毎_一時保存].[業者店舗旧売価] <> [M_業者企業食材_店舗毎].[店舗旧売価]
  OR [WM_業者企業食材_店舗毎_一時保存].[業者店舗新売価] <> [M_業者企業食材_店舗毎].[店舗新売価]
  OR [WM_業者企業食材_店舗毎_一時保存].[業者店舗旧単価適用区分] <> [M_業者企業食材_店舗毎].[店舗旧単価適用区分]
  OR [WM_業者企業食材_店舗毎_一時保存].[業者店舗新単価適用区分] <> [M_業者企業食材_店舗毎].[店舗新単価適用区分]
PARTS;
            $sql = str_replace($search, '', $sql);
        }

        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('registerUserId', $updateInfo['logonUserId']);
        $stmt->bindStrValue('registerDateTime', $updateInfo['updateDateTime']);
        $stmt->bindStrValue('modifyUserId', $updateInfo['logonUserId']);
        $stmt->bindStrValue('modifyDateTime', $updateInfo['updateDateTime']);
        if (!$isAlertApprove) {
            $stmt->bindStrValue('kigyoReflectUserId', $updateInfo['kigyoReflectUserId']);
            $stmt->bindStrValue('kigyoReflectDateTime', $updateInfo['updateDateTime']);
        }
        $stmt->bindStrValue('createDateTime', $requestData['createDateTime']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $requestData['kigyoCode']);
        $stmt->executeSql();

        //---------------------------------------------------------
        // 登録
        //  ・WM_業者企業食材_店舗毎_一時保存.設定区分＝キャンセル
        //  ・M_業者企業食材_店舗毎が存在しない
        //---------------------------------------------------------
        $sql = <<<SQL
INSERT INTO [M_業者企業食材_店舗毎]
([食材ID]
,[店舗CD]
,[業者適用開始日]
,[業者適用終了日]
,[業者新単価開始日]
,[業者本部旧売価]
,[業者本部新売価]
,[業者店舗旧売価]
,[業者店舗新売価]
,[業者店舗旧単価適用区分]
,[業者店舗新単価適用区分]
,[登録ﾕｰｻﾞID]
,[登録日付]

,[適用開始日]
,[適用終了日]
,[新単価開始日]
,[本部旧売価]
,[本部新売価]
,[店舗旧売価]
,[店舗新売価]
,[店舗旧単価適用区分]
,[店舗新単価適用区分]
,[企業反映ﾕｰｻﾞID]
,[企業反映日付]
)
SELECT
 [食材ID]
,[店舗CD]
,[業者適用開始日]
,[業者適用終了日]
,[業者新単価開始日]
,[業者本部旧売価]
,[業者本部新売価]
,[業者店舗旧売価]
,[業者店舗新売価]
,[業者店舗旧単価適用区分]
,[業者店舗新単価適用区分]
,:registerUserId AS 登録ﾕｰｻﾞID
,:registerDateTime AS 登録日付

,[業者適用開始日] AS 適用開始日
,[業者適用終了日] AS 適用終了日
,[業者新単価開始日] AS 新単価開始日
,[業者本部旧売価] AS 本部旧売価
,[業者本部新売価] AS 本部新売価
,[業者店舗旧売価] AS 店舗旧売価
,[業者店舗新売価] AS 店舗新売価
,[業者店舗旧単価適用区分] AS 店舗旧単価適用区分
,[業者店舗新単価適用区分] AS 店舗新単価適用区分
,:kigyoReflectUserId AS 企業反映ﾕｰｻﾞID
,:kigyoReflectDateTime AS 企業反映日付
 FROM [WM_業者企業食材_店舗毎_一時保存]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [企業CD] = :kigyoCode
 AND [設定区分] = {$def(Tmf212Define::SETTING_CANCEL)}
 AND NOT EXISTS (
     SELECT *
     FROM [M_業者企業食材_店舗毎]
     WHERE [M_業者企業食材_店舗毎].[食材ID] = [WM_業者企業食材_店舗毎_一時保存].[食材ID]
     AND [M_業者企業食材_店舗毎].[店舗CD] = [WM_業者企業食材_店舗毎_一時保存].[店舗CD]
 )
SQL;
        if ($isAlertApprove) {
            $search = <<<PARTS
,[企業反映ﾕｰｻﾞID]
,[企業反映日付]
PARTS;
            $sql = str_replace($search, '', $sql);
            $search = <<<PARTS
,:kigyoReflectUserId AS 企業反映ﾕｰｻﾞID
,:kigyoReflectDateTime AS 企業反映日付
PARTS;
            $sql = str_replace($search, '', $sql);
        }
        if (!$isAutoApprove) {
            $search = <<<PARTS
,[適用開始日]
,[適用終了日]
PARTS;
            $sql = str_replace($search, '', $sql);
            $search = <<<PARTS
,[業者適用開始日] AS 適用開始日
,[業者適用終了日] AS 適用終了日
PARTS;
            $sql = str_replace($search, '', $sql);
        }
        if (!$isUpdateKigyo) {
            $search = <<<PARTS
,[本部旧売価]
,[本部新売価]
,[店舗旧売価]
,[店舗新売価]
,[店舗旧単価適用区分]
,[店舗新単価適用区分]
PARTS;
            $sql = str_replace($search, '', $sql);
            $search = <<<PARTS
,[業者新単価開始日] AS 新単価開始日
,[業者本部旧売価] AS 本部旧売価
,[業者本部新売価] AS 本部新売価
,[業者店舗旧売価] AS 店舗旧売価
,[業者店舗新売価] AS 店舗新売価
,[業者店舗旧単価適用区分] AS 店舗旧単価適用区分
,[業者店舗新単価適用区分] AS 店舗新単価適用区分
PARTS;
            $replace = <<<PARTS
,'9999/99/99' AS 新単価開始日
PARTS;
            $sql = str_replace($search, $replace, $sql);
        }

        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('registerUserId', $updateInfo['logonUserId']);
        $stmt->bindStrValue('registerDateTime', $updateInfo['updateDateTime']);
        if (!$isAlertApprove) {
            $stmt->bindStrValue('kigyoReflectUserId', $updateInfo['kigyoReflectUserId']);
            $stmt->bindStrValue('kigyoReflectDateTime', $updateInfo['updateDateTime']);
        }
        $stmt->bindStrValue('createDateTime', $requestData['createDateTime']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $requestData['kigyoCode']);
        $stmt->executeSql();
    }

    /**
     * 企業反映日付が変更された[M_業者企業食材]存在チェック処理
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return bool 存在する場合true
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectExistGyoshaKigyoShokuzaiByUpdated(array $requestData): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
 FROM [M_業者企業食材] WITH(NOLOCK)
 WHERE [業者CD] = :shiiresakiCode
 AND [企業CD] = :kigyoCode
 AND [業者食材CD] = :shiiresakiShokuzaiCode
 AND ISNULL([企業反映日付], '') <> ''
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $requestData['workShiiresakiCode']);
        $stmt->bindIntValue('kigyoCode', $requestData['kigyoCode']);
        $stmt->bindStrValue('shiiresakiShokuzaiCode', $requestData['shiiresakiShokuzaiCode']);
        return $stmt->selectExistData();
    }

    /**
     * 企業食材の自動付番コード取得処理。
     *
     * ・自動付番しない場合、食材登録ルールに従い取得する。
     * ・上記以外の場合、自動付番処理を実施する。
     *
     * @param array              $requestData   画面からのリクエストデータ
     * @param bool               $isAutoApprove 自動承認フラグ
     * @param ShokuzaiRuleMaster $rule          [M_食材登録ﾙｰﾙ]のアイテムクラス
     * @return string 企業食材の自動付番コード
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectRuleAndAutoKigyoShokuzaiCode(array $requestData, bool $isAutoApprove, ShokuzaiRuleMaster $rule): string
    {
        if (!$rule->isAutoNumber()) {
            $kigyoShokuzaiCode = $requestData['kigyoShokuzaiCode'];
            if (substr($kigyoShokuzaiCode, 0, $rule->getShokuzaiCodePrefixLength()) === $rule->getShokuzaiCodePrefix()) {
                $code = substr($kigyoShokuzaiCode, $rule->getShokuzaiCodePrefixLength());
            } else {
                $code = $kigyoShokuzaiCode;
            }
            return ($rule->getShokuzaiCodePrefix() . $code);
        }

        //自動付番処理
        $ruleMasterDao = new ShokuzaiRuleMasterDao($this->info);
        $result = $ruleMasterDao->selectRuleAndAutoKigyoShokuzaiCode($requestData['kigyoCode'], $requestData['workShiiresakiCode'], $requestData['shiiresakiShokuzaiCode'], '', $rule);
        if ($result['autoKigyoShokuzaiCode'] === '') {
            //指定コード範囲で自動付番の場合 And 自動承認でない場合は企業側で承認時にルールの見直し等を行うため、仕入先側の登録のタイミングではチェックNGにしない
            if ($rule->isAutoNumberPrefix() || $rule->isAutoNumberRange() && $isAutoApprove) {
                throw new AspitDatabaseException($result['errorMessage']);
            }
        }
        return $result['autoKigyoShokuzaiCode'];
    }

    /**
     * 自動承認フラグ取得処理
     *
     * @param string $status           承認ステータス
     * @param string $autoApproveKubun M_企業仕入先.食材自動承認区分
     * @return bool 自動承認する場合true
     */
    public function isAutoApprove(string $status, string $autoApproveKubun): bool
    {
        if ($autoApproveKubun === '3') {
            // 3:承認あり(新規食材・更新食材両方) → 承認ステータスに関わらず自動承認
            return true;
        }
        $insertStatus = [
            ShoninStatus::UNAPPROVED_INSERT,
            ShoninStatus::FIRST_APPROVED_INSERT,
            ShoninStatus::REMANDED_INSERT,
            ShoninStatus::REJECTED_INSERT,
        ];
        // 1:承認あり(新規食材のみ) → 承認ステータスが新規未承認であるなら自動承認
        // 2:承認あり(更新食材のみ) → 承認ステータスが新規未承認でないなら自動承認
        return ($autoApproveKubun === '1' && in_array($status, $insertStatus))
            || ($autoApproveKubun === '2' && !in_array($status, $insertStatus));
    }

    /**
     * 承認通知フラグ取得処理。
     *
     * @param string $status 承認ステータス
     * @return bool 承認通知する場合true
     */
    private function isAlertApprove(string $status): bool
    {
        $approvedStatus = [
            ShoninStatus::APPROVED,
            ShoninStatus::CONFIRMED,
        ];
        return in_array($status, $approvedStatus);
    }

    /**
     * 企業情報更新フラグ取得処理
     *
     * @param int                $shokuzaiId 食材ID
     * @param ShokuzaiRuleMaster $rule       [M_食材登録ﾙｰﾙ]のアイテムクラス
     * @return bool 企業情報更新する場合true
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function isUpdateKigyo(int $shokuzaiId, ShokuzaiRuleMaster $rule): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [M_業者企業食材].[相場品区分]
,CASE WHEN ISNULL([企業反映日付], '') = ''
        OR ISNULL(企業食材.[企業CD], 0) = 0 AND ISNULL(現地区食材.[企業CD], 0) = 0 AND ISNULL(現店舗食材.[企業CD], 0) = 0
      THEN 1 ELSE 0 END AS 更新フラグ
 FROM [M_業者企業食材] WITH(NOLOCK)
 LEFT JOIN [M_企業食材] AS 企業食材 WITH(NOLOCK)
 ON 企業食材.[新食材ID] = [M_業者企業食材].[食材ID]
 OR 企業食材.[旧食材ID] = [M_業者企業食材].[食材ID]
 LEFT JOIN [M_食材地区単価] AS 現地区食材 WITH(NOLOCK)
 ON 現地区食材.[新食材ID] = [M_業者企業食材].[食材ID]
 OR 現地区食材.[旧食材ID] = [M_業者企業食材].[食材ID]
 LEFT JOIN [M_食材店舗単価] AS 現店舗食材 WITH(NOLOCK)
 ON 現店舗食材.[新食材ID] = [M_業者企業食材].[食材ID]
 OR 現店舗食材.[旧食材ID] = [M_業者企業食材].[食材ID]
 WHERE [食材ID] = :shokuzaiId
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shokuzaiId', $shokuzaiId);
        try {
            $rowData = $stmt->selectFirstRow();
            return $rowData['更新フラグ']
                || $rowData['相場品区分'] === SoubahinKubun::SOUBAHIN && $rule->isApprovalNotice_soubahinTankaChange();
        } catch (AspitNoRecordException $e) {
            // あり得ない
            throw new AspitDatabaseUnexpectedException();
        }
    }

    /**
     * M_企業食材のマージ区分取得処理。
     *
     * ・食材IDに紐づくM_企業食材が存在しない場合、新規登録する。
     * ・M_企業食材.旧食材ID/新食材ID（新仕入先開始日を考慮）が更新対象の食材IDと一致する場合、更新する。
     * ・旧食材ID/新食材IDの仕入先が更新対象の食材の仕入先と一致するかつ、M_企業食材.新仕入先開始日＞M_業者企業食材.業者取扱開始日の場合、新食材IDに切り替える。
     * ・上記以外、更新しない。
     *
     * @param int  $shokuzaiId   食材ID
     * @param bool $isAutoSwitch 食材自動切換フラグ
     * @return int マージ区分
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function getMergeTypeKigyoShokuzai(int $shokuzaiId, bool $isAutoSwitch): int
    {
        // M_企業食材 を取得
        $kigyoShokuzai = $this->selectKigyoShokuzaiByShokuzaiId($shokuzaiId);
        if (!$this->notEmpty($kigyoShokuzai)) {
            // M_企業食材 登録
            return 1;
        } else if ($shokuzaiId === (int)$kigyoShokuzai['自動切替食材ID']) {
            // M_企業食材 更新
            return 2;
        } else if ($isAutoSwitch && $this->selectExistGyoshaKigyoShokuzaiAsAutoSwitch($kigyoShokuzai)) {
            // M_企業食材 更新（新食材ID）
            return 3;
        }

        return 0;
    }

    /**
     * 食材IDに紐づく[M_企業食材]取得処理。
     *
     * @param int $shokuzaiId 食材ID
     * @return array M_企業食材
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectKigyoShokuzaiByShokuzaiId(int $shokuzaiId): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 食材.[業者CD]
,食材.[旧食材ID]
,食材.[新食材ID]
,CASE WHEN 食材.[新仕入先開始日] > CONVERT(VARCHAR, GETDATE(), 111) THEN 食材.[旧食材ID] ELSE 食材.[新食材ID] END AS 自動切替食材ID
,CASE WHEN 食材.[新仕入先開始日] > 食材.[業者取扱開始日] THEN 1 ELSE 0 END AS 食材自動切換フラグ
 FROM (
 SELECT
 [M_業者企業食材].[業者CD]
,[M_企業食材].[旧食材ID]
,ISNULL([M_企業食材].[新食材ID], 0) AS 新食材ID
,ISNULL([M_企業食材].[新仕入先開始日], '0000/00/00') AS 新仕入先開始日
,[M_業者企業食材].[業者取扱開始日]
 FROM [M_企業食材] WITH(NOLOCK)
 INNER JOIN [M_業者企業食材] WITH(NOLOCK)
 ON [M_業者企業食材].[企業CD] = [M_企業食材].[企業CD]
 AND [M_業者企業食材].[企業食材CD] = [M_企業食材].[企業食材CD]
 WHERE [M_業者企業食材].[食材ID] = :shokuzaiId
 ) AS 食材
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shokuzaiId', $shokuzaiId);
        //１行の全項目取得
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            return [];
        }
    }

    /**
     * 旧食材IDと新食材IDの存在チェック処理。
     *
     * @param array $kigyoShokuzai M_企業食材
     * @return bool 存在する場合true
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectExistGyoshaKigyoShokuzaiAsAutoSwitch(array $kigyoShokuzai): bool
    {
        if ($kigyoShokuzai['新食材ID']) {
            //SQL構築
            $sql = <<<SQL
SELECT [食材ID]
 FROM [M_業者企業食材] WITH(NOLOCK)
 WHERE [食材ID] IN (:oldShokuzaiId, :newShokuzaiId)
 AND [業者CD] = :shiiresakiCode
SQL;
            //SQL実行
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('oldShokuzaiId', $kigyoShokuzai['旧食材ID']);
            $stmt->bindIntValue('newShokuzaiId', $kigyoShokuzai['新食材ID']);
            $stmt->bindIntValue('shiiresakiCode', $kigyoShokuzai['業者CD']);
            //１項目の全行取得
            return (count($stmt->selectFirstCol()) === 2) && $kigyoShokuzai['食材自動切換フラグ'];
        } else {
            //SQL構築
            $sql = <<<SQL
SELECT *
 FROM [M_業者企業食材] WITH(NOLOCK)
 WHERE [食材ID] = :shokuzaiId
 AND [業者CD] = :shiiresakiCode
SQL;
            //SQL実行
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('shokuzaiId', $kigyoShokuzai['旧食材ID']);
            $stmt->bindIntValue('shiiresakiCode', $kigyoShokuzai['業者CD']);
            //存在チェック
            return $stmt->selectExistData();
        }
    }

    /**
     * [M_企業食材]登録処理。
     *
     * @param int    $shokuzaiId        食材ID
     * @param string $kigyoShokuzaiCode 企業食材CD
     * @param array  $updateInfo        更新情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertKigyoShokuzai(int $shokuzaiId, string $kigyoShokuzaiCode, array $updateInfo)
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [M_企業食材]
([企業CD]
,[企業食材CD]
,[企業食材名称]
,[企業食材ｶﾅ名称]
,[半製品区分]
,[新仕入先開始日]
,[旧食材ID]
,[新食材ID]
,[大分類CD]
,[中分類CD]
,[配送区分]
,[配送部門CD]
,[調理単位CD]
,[調理倍率]
,[廃棄率]
,[仕入区分]
,[経費区分]
,[棚番CD]
,[本部在庫単位]
,[本部発注単位]
,[本部入数]
,[新振替単価開始日]
,[振替単価適用区分]
,[振替単価]
,[新振替単価適用区分]
,[新振替単価]
,[半製品原価]
,[本部配送ﾊﾟﾀｰﾝCD]
,[商品区分]
,[自社管理項目]
,[ロス管理対象区分]
,[新半製品開始日]
,[新半製品原価]
,[食材親CD]
,[ﾕｰｻﾞID]
,[更新日付]
,[最終更新ﾕｰｻﾞID]
,[最終更新日付]
,[最終更新利用者区分]
,[最終更新ｽﾃｰﾀｽ]
)
SELECT
 [M_業者企業食材].[企業CD]
,:kigyoShokuzaiCode
,[M_業者企業食材].[企業食材名称]
,[M_業者企業食材].[企業食材ｶﾅ名称]
,0
,'9999/99/99'
,[M_業者企業食材].[食材ID]
,'0'
,[M_業者企業食材].[大分類CD]
,[M_業者企業食材].[中分類CD]
,0
,0
,12
,1
,0
,0
,0
,0
,0
,0
,1
,'9999/99/99'
,2
,0
,2
,0
,0
,0
,1
,''
,1
,'9999/99/99'
,0
,''
,:userId
,:updateDateTime
,:lastUpdateUserId
,:lastUpdateDateTime
,:lastUpdateUserType
,:lastUpdateStatus
 FROM [M_業者企業食材]
 WHERE [M_業者企業食材].[食材ID] = :shokuzaiId
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoShokuzaiCode', $kigyoShokuzaiCode);
        $stmt->bindStrValue('userId', $updateInfo['logonUserId']);
        $stmt->bindStrValue('updateDateTime', $updateInfo['updateDateTime']);
        $stmt->bindStrValue('lastUpdateUserId', $updateInfo['logonUserId']);
        $stmt->bindStrValue('lastUpdateDateTime', $updateInfo['updateDateTime']);
        $stmt->bindIntValue('lastUpdateUserType', $updateInfo['logonUserType']);
        $stmt->bindIntValue('lastUpdateStatus', $updateInfo['lastUpdateStatus']);
        $stmt->bindIntValue('shokuzaiId', $shokuzaiId);
        $stmt->executeSql();
    }

    /**
     * [M_企業食材]更新処理。
     *
     * @param int   $shokuzaiId 食材ID
     * @param array $updateInfo 更新情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateKigyoShokuzaiAsAutoApprove(int $shokuzaiId, array $updateInfo)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [M_企業食材] SET
 [企業食材名称] = [M_業者企業食材].[企業食材名称]
,[企業食材ｶﾅ名称] = [M_業者企業食材].[企業食材ｶﾅ名称]
,[大分類CD] = [M_業者企業食材].[大分類CD]
,[中分類CD] = [M_業者企業食材].[中分類CD]
,[ﾕｰｻﾞID] = :userId
,[更新日付] = :updateDateTime
,[最終更新ﾕｰｻﾞID] = :lastUpdateUserId
,[最終更新日付] = :lastUpdateDateTime
,[最終更新利用者区分] = :lastUpdateUserType
,[最終更新ｽﾃｰﾀｽ] = :lastUpdateStatus
 FROM [M_業者企業食材]
 WHERE [M_業者企業食材].[企業CD] = [M_企業食材].[企業CD]
 AND [M_業者企業食材].[企業食材CD] = [M_企業食材].[企業食材CD]
 AND [M_業者企業食材].[食材ID] = :shokuzaiId
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userId', $updateInfo['logonUserId']);
        $stmt->bindStrValue('updateDateTime', $updateInfo['updateDateTime']);
        $stmt->bindStrValue('lastUpdateUserId', $updateInfo['logonUserId']);
        $stmt->bindStrValue('lastUpdateDateTime', $updateInfo['updateDateTime']);
        $stmt->bindIntValue('lastUpdateUserType', $updateInfo['logonUserType']);
        $stmt->bindIntValue('lastUpdateStatus', $updateInfo['lastUpdateStatus']);
        $stmt->bindIntValue('shokuzaiId', $shokuzaiId);
        $stmt->executeSql();
    }

    /**
     * [M_企業食材]更新処理（食材自動切換）
     *
     * @param int   $shokuzaiId 食材ID
     * @param array $updateInfo 更新情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateKigyoShokuzaiAsAutoSwitch(int $shokuzaiId, array $updateInfo)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [M_企業食材] SET
 [新仕入先開始日] = [M_業者企業食材].[業者取扱開始日]
,[旧食材ID] = CASE WHEN [M_企業食材].[新食材ID] > 0 THEN [M_企業食材].[新食材ID] ELSE [M_企業食材].[旧食材ID] END
,[新食材ID] = [M_業者企業食材].[食材ID]
,[ﾕｰｻﾞID] = :userId
,[更新日付] = :updateDateTime
,[最終更新ﾕｰｻﾞID] = :lastUpdateUserId
,[最終更新日付] = :lastUpdateDateTime
,[最終更新利用者区分] = :lastUpdateUserType
,[最終更新ｽﾃｰﾀｽ] = :lastUpdateStatus
 FROM [M_業者企業食材]
 WHERE [M_業者企業食材].[企業CD] = [M_企業食材].[企業CD]
 AND [M_業者企業食材].[企業食材CD] = [M_企業食材].[企業食材CD]
 AND [M_業者企業食材].[食材ID] = :shokuzaiId
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userId', $updateInfo['logonUserId']);
        $stmt->bindStrValue('updateDateTime', $updateInfo['updateDateTime']);
        $stmt->bindStrValue('lastUpdateUserId', $updateInfo['logonUserId']);
        $stmt->bindStrValue('lastUpdateDateTime', $updateInfo['updateDateTime']);
        $stmt->bindIntValue('lastUpdateUserType', $updateInfo['logonUserType']);
        $stmt->bindIntValue('lastUpdateStatus', $updateInfo['lastUpdateStatus']);
        $stmt->bindIntValue('shokuzaiId', $shokuzaiId);
        $stmt->executeSql();
    }

    /**
     * [TMP_M_業者企業食材_1次承認]削除処理。
     *
     * @param int $shokuzaiId 食材ID
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteTMPShiiresakiShokuzaiMasterFirstApproved(int $shokuzaiId)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [TMP_M_業者企業食材_1次承認]
 WHERE [食材ID] = :shokuzaiId
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shokuzaiId', $shokuzaiId);
        $stmt->executeSql();
    }

    /**
     * [TMP_M_業者企業食材_単価_1次承認]削除処理。
     *
     * @param int $shokuzaiId 食材ID
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteTMPGyoshaKigyoShokuzaiTankaMasterFirstApproved(int $shokuzaiId)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [TMP_M_業者企業食材_単価_1次承認]
 WHERE [食材ID] = :shokuzaiId
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shokuzaiId', $shokuzaiId);
        $stmt->executeSql();
    }

    /**
     * ストアド「PM_業者企業食材_承認履歴_登録更新」の実行。
     * @param int  $shokuzaiId     食材ID
     * @param bool $isAlertApprove 承認通知フラグ
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function executePMGyoshaKigyoShokuzaiShoninHistoryUpdate(int $shokuzaiId, bool $isAlertApprove)
    {
        $sql = 'EXECUTE :intError = [dbo].[PM_業者企業食材_承認履歴_登録更新]';
        $sql .= ' :intActionType, :numShokuzaiId, :varProgramId, :varUserId, :varUpdateDate ';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('intActionType', $isAlertApprove ? 1 : 2);
        $stmt->bindIntValue('numShokuzaiId', $shokuzaiId);
        $stmt->bindStrValue('varProgramId', $this->programId);
        $stmt->bindStrValue('varUserId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('varUpdateDate', date_create_immutable()->format(DateTimeUtility::DATE_TIME));
        $stmt->getPDOStatement()->bindParam('intError', $intError);
        //ストアドプロシージャの実行
        $stmt->executeSql();
        if ($intError != 0) {
            //ストアドプロシージャの内部エラー
            $message = sprintf('PM_業者企業食材_承認履歴_登録更新:プロシージャ内部エラー：[%s]', $intError);
            $this->logger->error($message);
            throw new AspitDatabaseException($message);
        }
    }

    //endregion
}
