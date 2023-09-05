<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Kintai\Dao;

//インポート
use App\Common\Dao\Food\Kintai\BaseKintaiDao;
use App\Common\Dao\Food\LPreviewLogDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;
use App\Controller\Food\Kintai\Tbr390Controller;


/**
 * 「有休管理表」画面のDAOクラス。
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
    //endregion

    //region ワークテーブルの操作関連のサンプルメソッド群
    /**
     * ワークテーブル登録処理。
     *
     * @param array $criteria 検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkTable(array $criteria): int
    {
        //事前削除
        $this->deleteWorkTable($criteria['createDateTime']);
        //INSERT実行
        $rowCount = $this->insertWorkByCriteria($criteria);
        //有給関連項目更新
        $this->updateWorkPaidHolidayColumns($criteria);
        return $rowCount;
    }

    /**
     * ワークテーブル事前削除
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkTable(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [WB_有休管理表]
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
     * 検索条件指定によるワークテーブル登録処理。
     *
     * @param array $criteria 検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkByCriteria(array $criteria): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WB_有休管理表]
([作成日時]
,[AspitID]
,[企業CD]
,[社員CD]
,[企業Lコード]
,[企業L名称]
,[企業R名称]
,[店舗CD]
,[店舗名称]
,[部署CD]
,[部署名称]
,[表示用社員CD]
,[氏名]
,[社員区分]
)
SELECT
 :createDateTime AS [作成日時]
,:aspitId AS [AspitID]
,[M_社員].[企業CD]
,[M_社員].[社員CD]
,帳票表示用.[企業Lコード]
,帳票表示用.[企業L名称]
,ISNULL(帳票表示用.企業Rラベル + '  : ' + CONVERT(VARCHAR,帳票表示用.企業Rコード) + '  ' + 帳票表示用.企業R名称, '') AS [企業R名称]
,[M_店舗].[店舗CD]
,[M_店舗].[店舗名称]
,[M_部署].[部署CD]
,[M_部署].[部署名称]
,[M_社員].[表示用社員CD]
,[M_社員].[氏名]
,[M_社員].[社員区分]
 FROM [M_社員] WITH(NOLOCK)
 INNER JOIN [M_店舗] WITH(NOLOCK)
 ON [M_店舗].[企業CD] = [M_社員].[企業CD]
 AND [M_店舗].[店舗CD] = CASE WHEN [M_社員].[新店舗開始日] <= FORMAT(GETDATE(), 'yyyy/MM/dd') THEN [M_社員].[新店舗CD] ELSE [M_社員].[店舗CD] END
 INNER JOIN [M_部署] WITH(NOLOCK)
 ON [M_部署].[企業CD] = [M_社員].[企業CD]
 AND [M_部署].[部署CD] = CASE WHEN [M_社員].[新店舗開始日] <= FORMAT(GETDATE(), 'yyyy/MM/dd') THEN [M_社員].[新部署CD] ELSE [M_社員].[部署CD] END
 LEFT JOIN (
SELECT
 0 AS [企業CD]
,0 AS [店舗CD]
,0 AS 企業Lコード
,'' AS 企業L名称
,'' AS 企業Rラベル
,0 AS 企業Rコード
,'' AS 企業R名称
,'とりあえず' AS ダミー
) AS 帳票表示用
  ON 帳票表示用.[企業CD] = [M_社員].[企業CD]
 AND 帳票表示用.[店舗CD] = [M_社員].[店舗CD]
 WHERE EXISTS
(SELECT * FROM (SELECT 0 AS 企業CD, 0 AS 店舗CD, 0 AS 店舗区分, '' AS 店舗名称, 0 AS ソート用企業) AS 抽出店舗
 WHERE [M_店舗].[企業CD] = 抽出店舗.企業CD
 AND [M_店舗].[店舗CD] = 抽出店舗.店舗CD
)
SQL;
        $search = "(SELECT 0 AS 企業CD, 0 AS 店舗CD, 0 AS 店舗区分, '' AS 店舗名称, 0 AS ソート用企業) AS 抽出店舗";
        $replace = '(' . $this->getSelectedTenpoSubQuery_kigyo($criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix') . ') AS 抽出店舗';
        $sql = str_replace($search, $replace, $sql);
        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('createDateTime', $criteria['createDateTime']);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());

        //---------------------------------------------------------
        // ここまでがINSERT～SELECT～FROM～JOIN～の部分
        // 残りの条件は後述
        //---------------------------------------------------------
        $conditionList = [];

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
        }

        //--------------------
        // 条件を結合
        //--------------------
        if ($this->notEmpty($conditionList)) {
            $sql .= ' AND ' . implode(' AND ', $conditionList);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $this->bindSelectedTenpoValue($stmt, $criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix');
        $stmt->bindParameterInfoList($parameterInfoList);
        return $stmt->executeSql();
    }

    /**
     * ワークテーブルの有給関連項目更新処理。
     *
     * @param array $criteria 検索条件（画面からのリクエストデータ）
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkPaidHolidayColumns(array $criteria)
    {
        //SQL構築（年度の開始終了）
        $sql = <<<SQL
UPDATE [WB_有休管理表] SET
 [年度開始日] = TMP.年度開始日
,[年度終了日] = TMP.年度終了日
 FROM (
SELECT DISTINCT
 [WB_有休管理表].[作成日時]
,[WB_有休管理表].[AspitID]
,[WB_有休管理表].[企業CD]
,[WB_有休管理表].[店舗CD]
,[WB_有休管理表].[社員区分]
,dbo.fn_Get年度開始日(:varNendo_1,
 CASE WHEN ISNULL([TMP_店舗別勤怠基本].[人件費累計開始日], TMP_店舗別勤怠基本_企業.[人件費累計開始日]) = 1 THEN 12 ELSE ISNULL([TMP_店舗別勤怠基本].[人件費累計開始日], TMP_店舗別勤怠基本_企業.[人件費累計開始日]) - 1 END,
 CASE WHEN [WB_有休管理表].[社員区分] = 0 THEN ISNULL([TMP_店舗別勤怠基本].[締日], TMP_店舗別勤怠基本_企業.[締日]) ELSE ISNULL([TMP_店舗別勤怠基本].[締日PA], TMP_店舗別勤怠基本_企業.[締日PA]) END,
 [M_企業].[年度ﾌﾗｸﾞ],
 CASE WHEN [WB_有休管理表].[社員区分] = 0 THEN ISNULL([TMP_店舗別勤怠基本].[月度ﾌﾗｸﾞ], TMP_店舗別勤怠基本_企業.[月度ﾌﾗｸﾞ]) ELSE ISNULL([TMP_店舗別勤怠基本].[月度ﾌﾗｸﾞPA], TMP_店舗別勤怠基本_企業.[月度ﾌﾗｸﾞPA]) END
) AS 年度開始日
,dbo.fn_Get年度終了日(:varNendo_2,
 CASE WHEN ISNULL([TMP_店舗別勤怠基本].[人件費累計開始日], TMP_店舗別勤怠基本_企業.[人件費累計開始日]) = 1 THEN 12 ELSE ISNULL([TMP_店舗別勤怠基本].[人件費累計開始日], TMP_店舗別勤怠基本_企業.[人件費累計開始日]) - 1 END,
 CASE WHEN [WB_有休管理表].[社員区分] = 0 THEN ISNULL([TMP_店舗別勤怠基本].[締日], TMP_店舗別勤怠基本_企業.[締日]) ELSE ISNULL([TMP_店舗別勤怠基本].[締日PA], TMP_店舗別勤怠基本_企業.[締日PA]) END,
 [M_企業].[年度ﾌﾗｸﾞ],
 CASE WHEN [WB_有休管理表].[社員区分] = 0 THEN ISNULL([TMP_店舗別勤怠基本].[月度ﾌﾗｸﾞ], TMP_店舗別勤怠基本_企業.[月度ﾌﾗｸﾞ]) ELSE ISNULL([TMP_店舗別勤怠基本].[月度ﾌﾗｸﾞPA], TMP_店舗別勤怠基本_企業.[月度ﾌﾗｸﾞPA]) END
) AS 年度終了日
 FROM [WB_有休管理表]
 LEFT JOIN [M_企業] WITH(NOLOCK)
 ON [M_企業].[企業CD] = [WB_有休管理表].[企業CD]
 LEFT JOIN [TMP_店舗別勤怠基本] AS TMP_店舗別勤怠基本_企業 WITH(NOLOCK)
 ON TMP_店舗別勤怠基本_企業.[企業CD] = [WB_有休管理表].[企業CD]
 AND TMP_店舗別勤怠基本_企業.[店舗CD] = 0
 LEFT JOIN [TMP_店舗別勤怠基本] WITH(NOLOCK)
 ON [TMP_店舗別勤怠基本].[企業CD] = [WB_有休管理表].[企業CD]
 AND [TMP_店舗別勤怠基本].[店舗CD] = [WB_有休管理表].[店舗CD]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 ) AS TMP
 WHERE [WB_有休管理表].[作成日時] = TMP.[作成日時]
 AND [WB_有休管理表].[AspitID] = TMP.[AspitID]
 AND [WB_有休管理表].[企業CD] = TMP.[企業CD]
 AND [WB_有休管理表].[店舗CD] = TMP.[店舗CD]
 AND [WB_有休管理表].[社員区分] = TMP.[社員区分]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $criteria['createDateTime']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('varNendo_1', $criteria['nendo']);
        $stmt->bindStrValue('varNendo_2', $criteria['nendo']);
        //更新処理
        $stmt->executeSql();

/*
前期有休付与日：前年度の年度範囲で『最初の』有休付与日、有休付与が無い場合空白
今期有休付与日：当年度の年度範囲で『最初の』有休付与日、有休付与が無い場合空白
前期繰越日数：上記の前期有休付与日時点のB_期間別有休残F.今期繰越日数
今期付与日数：当年度の年度範囲ですべての有休付与日の有給付与日数＝SUM(B_期間別有休残F.今期付与日数)
今期有休取得日数：（今期有休付与日とは関係なく）当年度の年度範囲での有休消化日数＝SUM(B_日別有休消化F.消化日)
有休残日数＝『前期繰越日数＋今期付与日数－今期有休取得日数－今期失効日数』
B_期間別有休残F.今期繰越日数＋SUM(B_期間別有休残F.今期付与日数)－SUM(B_日別有休消化F.消化日)－SUM(B_期間別有休残F.失効日数)
※日付/日付範囲を適切に指定（年度範囲初回付与日や年度開始～終了日）するものとする
*/
        //SQL構築
        //TODO: ひとまずダミーSQL
        $sql = <<<SQL
UPDATE [WB_有休管理表] SET
 [前期有休付与日] = '2022/01/01'
,[今期有休付与日] = '2023/01/01'
,[前期繰越日数] = 5.0
,[今期付与日数] = 20.0
,[今期有休取得日数] = 20.0
,[有休残日数] = 3.0
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $criteria['createDateTime']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        $stmt->executeSql();

/*
★集計労働日数
指定期間でB_勤怠実績F.勤務区分が[M_勤怠基本勤務区分設定].[分類]が以下のいずれかの値の日数
1：通常勤務
2：休日出勤(加算有り)
3：休日出勤(加算無し)
4：遅刻早退
5：休暇(有休・残管理有り)
6：休暇(有休・残管理無し)
7：半日休暇(有休・残管理有り)
8：半日休暇(有休・残管理無し)
※つまり、9：欠勤、10：休暇(無給)、11：休日を除くことになる
基本設計書に「勤務区分：種別=出勤をカウントする」と書いてあるが、「※有休取得日は労働日数に含む」とも書いてあるので、分類の方でないと集計できない

★集計労働時間
指定期間でSUM(B_勤怠実績F.実労働時間)の値

★集計期間
集計労働日数と集計労働時間の期間を表示する

・初回付与の場合 期間の範囲＝「入社年月日≦B_勤怠実績F.年月日＜入社年月日＋６か月」 ※「半年」はプログラム上未定義。月か週か日に変換必要
・２回目以降の場合 「前期有休付与日≦B_勤怠実績F.年月日＜今期有休付与日」

*/
        //SQL構築
        //TODO: ひとまずダミーSQL
        $sql = <<<SQL
UPDATE [WB_有休管理表] SET
 [集計期間_開始] = '2023/01/01'
,[集計期間_終了] = '2023/12/31'
,[集計労働日数] = 120
,[集計労働時間] = 963.0
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $criteria['createDateTime']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        $stmt->executeSql();


/*
次回付与日まで残り３か月以内かつ有休取得日数が5日に満たない従業員に[有給取得目標未達]フラグを立てる
これは、
・自動付与ありの場合、システム日付が来期付与日から3か月前になった従業員を対象とする
・自動付与なしの場合、システム日付が年度の終了日から３か月前になった従業員を対象とする
*/
        //SQL構築
        //TODO: ひとまずダミーSQL
        $sql = <<<SQL
UPDATE [WB_有休管理表] SET
 [有給取得目標未達] = 1
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $criteria['createDateTime']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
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
,[集計期間_開始] + ' ～ ' + [集計期間_終了] AS 集計期間
,[前期有休付与日]
,[今期有休付与日]
,[前期繰越日数]
,[今期付与日数]
,[今期有休取得日数]
,[有休残日数]
,[集計労働日数]
,[集計労働時間]
,[有給取得目標未達]
 FROM [WB_有休管理表] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [企業CD] = :kigyoCode
 AND [店舗CD] = :tenpoCode

SQL;
        switch ($criteria['sortOrder']) {
            case Tbr390Controller::SORT_ORDER_EMPLOYEE:
                $sql .= ' ORDER BY [社員CD]';
                break;
            case Tbr390Controller::SORT_ORDER_BUSHO_EMPLOYEE:
                $sql .= ' ORDER BY [部署CD],[社員CD]';
                break;
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $criteria['createDateTime']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', floor($criteria['pageCode_loadMeisai'] / 10000));
        $stmt->bindIntValue('tenpoCode', $criteria['pageCode_loadMeisai'] % 10000);
        //複数項目取得
        return $stmt->selectArrayData();
    }
    //endregion

    //region previewメソッドでの利用を想定したサンプルメソッド
    /**
     * [SVJ_納品明細書_通常伝票]作成処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * サンプルなのでべたべたに固定値。
     *
     * @param string $createDateTime [SVJ_納品明細書_通常伝票].[作成日時]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkForPdf(string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [SVJ_納品明細書_通常伝票]
([SESSIONID]
,[作成日時]
,[企業CD]
,[企業名]
,[FCｵｰﾅｰ企業優先ﾌﾗｸﾞ]
,[FCｵｰﾅｰ企業CD]
,[FCｵｰﾅｰ企業名]
,[店舗CD]
,[店舗名]
,[部門CD]
,[部門名称]
,[伝票番号]
,[伝票区分]
,[仕入先CD]
,[仕入先名]
,[営業所CD]
,[営業所名]
,[売上日]
,[発注日]
,[納品日]
,[行番号]
,[企業食材CD]
,[企業食材名称]
,[業者食材CD]
,[業者食材名称]
,[規格]
,[入数]
,[発注数量]
,[発注単位]
,[単位]
,[納品数量]
,[単価]
,[食材合計金額]
,[伝票判定区分]
,[伝票符号]
,[税出力区分]
,[外税対象金額]
,[消費税]
,[合計金額]
,[伝票金額]
,[店舗仕入単価設定区分]
,[選択ﾌﾗｸﾞ]
,[納品先CD]
,[納品先名称]
,[納品先住所]
,[伝票発行区分]
,[更新ﾌﾗｸﾞ]
,[摘要文言]
,[配送ﾊﾟﾀｰﾝCD]
,[配送ﾊﾟﾀｰﾝ名称]
)
 VALUES
(:sessionId
,:createDateTime
,0
,''
,0
,0
,''
,0
,''
,0
,''
,0
,0
,0
,''
,0
,''
,''
,''
,''
,0
,''
,''
,''
,''
,''
,0
,0
,''
,''
,0
,0
,0
,0
,0
,0
,0
,0
,0
,0
,0
,1
,''
,''
,''
,0
,0
,''
,0
,''
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('sessionId', substr($this->getAspitID(), 0, 20));
        $stmt->bindStrValue('createDateTime', $createDateTime);
        //INSERT実行
        return $stmt->executeSql();
    }

    /**
     * ワーク存在チェックと帳票用SQL取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $createDateTime [SVJ_納品明細書_通常伝票].[作成日時]
     * @return string 帳票用SQL（※データなし時は空文字・※帳票用SQLはアドホッククエリ）
     * @throws AspitNoRecordException レコードなし時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistWorkAndGetPdfSql(string $createDateTime): string
    {
        $sessionId = substr($this->getAspitID(), 0, 20);
        //SQL構築
        $sql = <<<SQL
SELECT
 [SVJ_納品明細書_通常伝票].*
,CASE WHEN [FCｵｰﾅｰ企業優先ﾌﾗｸﾞ] = '1'
 THEN (CASE WHEN [FCｵｰﾅｰ企業CD] = '0' THEN [企業CD] ELSE ISNULL([FCｵｰﾅｰ企業CD],[企業CD]) END)
 ELSE [企業CD]
 END AS 表示企業CD
,CASE WHEN [FCｵｰﾅｰ企業優先ﾌﾗｸﾞ] = '1'
 THEN (CASE WHEN [FCｵｰﾅｰ企業CD] = '0' THEN [企業名] ELSE ISNULL([FCｵｰﾅｰ企業名],[企業名]) END)
 ELSE [企業名]
 END AS 表示企業名
 FROM [SVJ_納品明細書_通常伝票] WITH(NOLOCK)
 WHERE [SESSIONID] = '{$sessionId}'
 AND [作成日時] = '{$createDateTime}'
 AND [選択ﾌﾗｸﾞ] = 1
 ORDER BY
 [企業CD]
,[伝票番号]
,[納品日]
,[行番号]
SQL;
        //存在チェック処理
        $stmt = $this->prepare($sql);
        if ($stmt->selectExistData()) {
            return $sql;
        } else {
            throw new AspitNoRecordException();
        }
    }
    //endregion

    //region loadHistoryLayerメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_プレビューログF] の取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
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
     * TODO: 使用しない場合サンプルメソッドは削除すること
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
