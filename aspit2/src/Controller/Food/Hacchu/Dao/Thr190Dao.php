<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Hacchu\Dao;

//インポート
use App\Common\Dao\AspitStatementForBatch;
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\Food\LPreviewLogDao;
use App\Common\Dao\Food\WBatchCriteriaDao;
use App\Common\Dao\Food\ZBatchSqlDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Api\Dao\ConfigurePdfDao;
use App\Controller\Food\Api\Dao\SelectboxKamokuDao;
use App\Controller\Food\Api\Dao\SelectboxKigyoDao;
use App\Controller\Food\Api\Dao\SelectboxShiiresakiAndDeliveryBumonDao;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;
use App\Controller\Food\Hacchu\Item\Thr190Define;


/**
 * 「入荷予定／発注実績一覧」画面のDAOクラス。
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
 * @version  Rev 20.6.15  No.129 入荷予定／発注実績一覧画面の数量金額一覧表示（s-1059） 新規作成 by 吉村
 */
class Thr190Dao extends BaseAspitFoodDao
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

    //region index等での利用を想定したサンプルメソッド群


    /**
     * 企業リストの存在チェック処理。
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistKigyoList(array $criteria): bool
    {
        $dao = new SelectboxKigyoDao($this->info);
        return $dao->selectExistList($criteria);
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
     * 科目リストの存在チェック処理。
     *
     * ※集計区分=0
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistKamokuList(array $criteria): bool
    {
        $dao = new SelectboxKamokuDao($this->info);
        return $dao->selectExistList($criteria + ['summaryKubun' => SelectboxKamokuDao::SUMMARY_KUBUN_NOT_SUM]);
    }

    /**
     * 仕入先リストの存在チェック処理。
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistShiiresakiList(array $criteria): bool
    {
        $dao = new SelectboxShiiresakiAndDeliveryBumonDao($this->info);
        return $dao->selectExistList($criteria);
    }

    /**
     * 納品日ラベルの取得。
     *
     * @return string 納品日ラベル
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectNouhinDateLabel(): string
    {
        //SQL構築
        $sql = "SELECT [置換ﾗﾍﾞﾙ] FROM [MNT_特別ﾗﾍﾞﾙ置換] WITH(NOLOCK) WHERE [企業区分] = 3 AND [企業CD] = :kigyoCode AND [元ﾗﾍﾞﾙ] = '納品日'";
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());

        try {
            //単一項目取得
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return '納品日';
        }
    }

    /**
     * 発注時コメント使用区分の取得。
     *
     * [M_取引設定].[発注時ｺﾒﾝﾄ使用区分]＝１の仕入先があるかどうか。
     *
     * @param array $criteria 検索条件
     * @return bool 発注時コメントを使用する場合true
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectEnableHacchuComment(array $criteria): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT * FROM [M_店舗仕入先選択] WITH(NOLOCK)
 WHERE EXISTS (SELECT * FROM (SELECT 0 AS 企業CD, 0 AS 店舗CD) AS 抽出店舗 WHERE 抽出店舗.企業CD = [M_店舗仕入先選択].[企業CD] AND 抽出店舗.店舗CD = [M_店舗仕入先選択].[店舗CD])
   AND [M_店舗仕入先選択].[取引終了日] >= :baseDate
   AND EXISTS
   (SELECT * FROM [M_企業仕入先] WITH(NOLOCK)
     WHERE [M_企業仕入先].[企業CD] = [M_店舗仕入先選択].[企業CD]
       AND [M_企業仕入先].[仕入先CD] = [M_店舗仕入先選択].[仕入先CD]
       AND [M_企業仕入先].[発注未使用区分] = 0
   )
   AND EXISTS
   (SELECT * FROM [M_配送基本2014] WITH(NOLOCK)
     WHERE [M_配送基本2014].[企業CD] = [M_店舗仕入先選択].[企業CD]
       AND [M_配送基本2014].[仕入先CD] = [M_店舗仕入先選択].[仕入先CD]
   )
   AND EXISTS
   (SELECT * FROM [M_取引設定] WITH(NOLOCK)
     WHERE [M_取引設定].[企業CD] = [M_店舗仕入先選択].[企業CD]
       AND [M_取引設定].[仕入先CD] = [M_店舗仕入先選択].[仕入先CD]
       AND [M_取引設定].[発注時ｺﾒﾝﾄ使用区分] = 1
   )
SQL;
        $sql = str_replace("SELECT 0 AS 企業CD, 0 AS 店舗CD", $this->getSelectedTenpoSubQuery_kigyo($criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix'), $sql);
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $this->bindSelectedTenpoValue($stmt, $criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix');
        $stmt->bindStrValue('baseDate', $criteria['baseDate']);

        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * 入荷予定金額非表示区分の取得。
     *
     * @param string $fcMode FCMode
     * @return bool 金額非表示の場合true
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectHideKingaku(string $fcMode): bool
    {
        $aspitSession = $this->getAspitSession();
        if ($aspitSession->workUserType() === UserType::TENPO || $fcMode === FcMode::FC_SEE) {
            //SQL構築
            $sql = 'SELECT ISNULL([入荷予定金額非表示区分], 0) FROM [M_企業修正] WITH(NOLOCK) WHERE [企業CD] = :kigyoCode';
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());

            try {
                //単一項目取得
                return ($stmt->selectFirstData() === '1');
            } catch (AspitNoRecordException $e) {
                throw new AspitDatabaseUnexpectedException();
            }
        } else {
            return false;
        }
    }

    /**
     * 設定リストの取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @return array 設定リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSettingList(): array
    {
        //TODO: 以下はログオン毎に1レコードになる値を取得するSQLのサンプルです
        if ($this->getAspitSession()->workUserType() === UserType::SHIIRE) {
            //SQL構築
            $sql = <<<SQL
SELECT
 [Z_プロトタイプ設定].[名称検索可否]
,[Z_プロトタイプ設定].[数量最小値]
,[Z_プロトタイプ設定].[数量最大値]
,[M_仕入先].[FDB使用区分]
  FROM [Z_プロトタイプ設定] WITH(NOLOCK)
 CROSS JOIN [M_仕入先] WITH(NOLOCK)
 WHERE [Z_プロトタイプ設定].[ID] = 1
   AND [M_仕入先].[仕入先CD] = :kigyoCode
SQL;
        } else {
            //SQL構築
            $sql = <<<SQL
SELECT
 [Z_プロトタイプ設定].[名称検索可否]
,[Z_プロトタイプ設定].[数量最小値]
,[Z_プロトタイプ設定].[数量最大値]
,[M_企業].[決算日]
,[M_企業].[月度ﾌﾗｸﾞ]
,[M_企業修正].[終了店舗表示期間]
,CASE WHEN EXISTS (SELECT * FROM [M_中分類] WITH(NOLOCK) WHERE [M_中分類].[企業CD] = [M_企業].[企業CD])
 THEN 1
 ELSE 0
 END AS 中分類有無
  FROM [Z_プロトタイプ設定] WITH(NOLOCK)
 CROSS JOIN [M_企業] WITH(NOLOCK)
 INNER JOIN [M_企業修正] WITH(NOLOCK)
    ON [M_企業修正].[企業CD] = [M_企業].[企業CD]
 WHERE [Z_プロトタイプ設定].[ID] = 1
   AND [M_企業].[企業CD] = :kigyoCode
SQL;
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());

        try {
            //１行の全項目取得
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //TODO: あり得ないパターンのAspitNoRecordExceptionはAspitDatabaseUnexpectedExceptionを投げるようにするとよい
            throw new AspitDatabaseUnexpectedException();
        }
    }
    //endregion

    //region ワークテーブルの操作関連のメソッド群
    /**
     * ページセレクトのリスト取得処理。
     *
     * 店舗ユーザの場合などはページセレクトが無いため空で返す。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array ページセレクトのリスト（key-value形式）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPageList(array $requestData): array
    {
        $aspitSession = $this->getAspitSession();
        $sortOrder = $requestData['sortOrder'];
        switch ($aspitSession->workUserType()) {
            case UserType::TENPO:
                return [];
        }

        //SQL構築
        switch ($sortOrder) {
            case Thr190Define::SORT_ORDER_SHIIRESAKI:
            case Thr190Define::SORT_ORDER_SHOKUZAI:
            case Thr190Define::SORT_ORDER_DAIBUNRUI_SHOKUZAI:
            case Thr190Define::SORT_ORDER_DAIBUNRUI_CHUBUNRUI_SHOKUZAI:
                return [];
            case Thr190Define::SORT_ORDER_SHIIRESAKI_TENPO:
            case Thr190Define::SORT_ORDER_SHOKUZAI_TENPO:
                if ($requestData['fcmode'] === FcMode::NORMAL) {
                    return [];
                } else {
                    //企業セレクト
                    $sql = <<<SQL
SELECT DISTINCT
 [企業CD] AS CODE
,[企業名称] AS NAME
 FROM [WH_入荷予定一覧2020_詳細]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 ORDER BY
 [企業CD]
SQL;
                }
                break;
            default:
                //店舗セレクト
                $sql = <<<SQL
SELECT
 CONCAT(FORMAT([企業CD], '00000000'), FORMAT([店舗CD], '0000')) AS CODE
,[店舗名称] AS NAME
 FROM [WH_入荷予定一覧2020_詳細]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 GROUP BY
 [企業CD]
,[店舗CD]
,[店舗名称]
 ORDER BY
 [企業CD]
,[店舗CD]

SQL;
                break;

        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $requestData['createDateTime']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //key-value取得
        return $stmt->selectKeyValueData();
    }

    /**
     * 明細の詳細情報リストを取得する。
     *
     * @param array  $requestData 画面からのリクエストデータ
     * @param string $pageCode    ページセレクトの選択値（企業CD or 企業CD+店舗CD）
     * @return array 明細の詳細情報リスト（４次元配列）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDetailList(array $requestData, string $pageCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [企業CD]
,[企業名称L]
,[店舗CD]
,[店舗名称]
,[配送種類]
,[仕入先配送部門CD]
,[仕入先名称]
,[部門CD]
,[部門名称]
,[科目CD]
,[科目名称]
,[企業食材CD]
,[食材名称]
,[単位]
,[レコード種別]
,[発注コメント納品日]
,[発注コメント内容]
,[数量1]
,[数量2]
,[数量3]
,[数量4]
,[数量5]
,[数量6]
,[数量7]
,[金額1]
,[金額2]
,[金額3]
,[金額4]
,[金額5]
,[金額6]
,[金額7]
 FROM [SVH_入荷予定一覧2020]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 ORDER BY [行番号]
SQL;
        $kigyoCode = '';
        $tenpoCode = '';
        switch ($requestData['sortOrder']) {
            case Thr190Define::SORT_ORDER_SHIIRESAKI:
            case Thr190Define::SORT_ORDER_SHOKUZAI:
            case Thr190Define::SORT_ORDER_DAIBUNRUI_SHOKUZAI:
            case Thr190Define::SORT_ORDER_DAIBUNRUI_CHUBUNRUI_SHOKUZAI:
                break;
            case Thr190Define::SORT_ORDER_SHIIRESAKI_TENPO:
            case Thr190Define::SORT_ORDER_SHOKUZAI_TENPO:
                if ($requestData['fcmode'] === FcMode::NORMAL) {
                    break;
                } else {
                    //企業のみで絞込
                    $sql = str_replace(' AND [AspitID] = :aspitId', <<<REPLACE
 AND [AspitID] = :aspitId
 AND [企業CD] = :kigyoCode
REPLACE
                        , $sql);
                    $kigyoCode = $pageCode;
                    break;
                }
            default:
                //企業・店舗で絞込
                $sql = str_replace(' AND [AspitID] = :aspitId', <<<REPLACE
 AND [AspitID] = :aspitId
 AND [企業CD] = :kigyoCode
 AND [店舗CD] = :tenpoCode
REPLACE
                    , $sql);
                $kigyoCode = (int)floor($pageCode / 10000);
                $tenpoCode = $pageCode % 10000;
                break;
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $requestData['createDateTime']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        if ($kigyoCode) {
            $stmt->bindIntValue('kigyoCode', $kigyoCode);
        }
        if ($tenpoCode) {
            $stmt->bindIntValue('tenpoCode', $tenpoCode);
        }

        //複数項目取得
        $data = $stmt->selectArrayData();
        return array_reduce($data, function ($carry, $item) use ($requestData) {
            $code1 = '';
            $text1 = '';
            $code2 = '';
            $text2 = '';
            $code3 = '';
            $text3 = '';
            switch ($requestData['sortOrder']) {
                case Thr190Define::SORT_ORDER_KAMOKU_SHOKUZAI:
                    $code1 = $item['部門CD'];
                    $text1 = "部門：{$item['部門CD']} {$item['部門名称']}";
                    $code2 = $item['科目CD'];
                    $text2 = "科目：{$item['科目CD']} {$item['科目名称']}";
                    break;
                case Thr190Define::SORT_ORDER_KAMOKU_SHIIRESAKI_SHOKUZAI:
                case Thr190Define::SORT_ORDER_KAMOKU_SHIIRESAKI_DAIBUNRUI_SHOKUZAI:
                case Thr190Define::SORT_ORDER_KAMOKU_SHIIRESAKI_DAIBUNRUI_CHUBUNRUI_SHOKUZAI:
                    $code1 = $item['部門CD'];
                    $text1 = "部門：{$item['部門CD']} {$item['部門名称']}";
                    $code2 = $item['科目CD'];
                    $text2 = "科目：{$item['科目CD']} {$item['科目名称']}";
                    $code3 = $item['配送種類'] . '_' . $item['仕入先配送部門CD'];
                    $text3 = "仕入先：{$item['仕入先配送部門CD']} {$item['仕入先名称']}";
                    break;
                case Thr190Define::SORT_ORDER_SHIIRESAKI_SHOKUZAI:
                case Thr190Define::SORT_ORDER_SHIIRESAKI_DAIBUNRUI_SHOKUZAI:
                case Thr190Define::SORT_ORDER_SHIIRESAKI_DAIBUNRUI_CHUBUNRUI_SHOKUZAI:
                    $code1 = $item['部門CD'];
                    $text1 = "部門：{$item['部門CD']} {$item['部門名称']}";
                    $code2 = $item['配送種類'] . '_' . $item['仕入先配送部門CD'];
                    $text2 = "仕入先：{$item['仕入先配送部門CD']} {$item['仕入先名称']}";
                    break;
                case Thr190Define::SORT_ORDER_SHIIRESAKI_TENPO:
                    $code1 = $item['配送種類'] . '_' . $item['仕入先配送部門CD'];
                    $text1 = "仕入先：{$item['仕入先配送部門CD']} {$item['仕入先名称']}";
                    break;
                case Thr190Define::SORT_ORDER_SHOKUZAI_TENPO:
                    $code1 = $item['企業食材CD'];
                    $text1 = "食材：{$item['企業食材CD']} {$item['食材名称']}";
                    break;
            }
            switch ($requestData['sortOrder']) {
                case Thr190Define::SORT_ORDER_SHIIRESAKI_TENPO:
                case Thr190Define::SORT_ORDER_SHOKUZAI_TENPO:
                    $rowCode = $item['店舗CD'];
                    $rowName = $item['店舗名称'];
                    break;
                case Thr190Define::SORT_ORDER_TENPO_SHIIRESAKI:
                case Thr190Define::SORT_ORDER_SHIIRESAKI:
                    $rowCode = $item['仕入先配送部門CD'];
                    $rowName = $item['仕入先名称'];
                    break;
                default:
                    $rowCode = $item['企業食材CD'];
                    $rowName = $item['食材名称'];
                    break;
            }
            if (!array_key_exists($code1, $carry)) {
                $carry[$code1] = ['text' => $text1, 'list' => []];
            }
            if (!array_key_exists($code2, $carry[$code1]['list'])) {
                $carry[$code1]['list'][$code2] = ['text' => $text2, 'commentList' => [], 'list' => []];
            }
            if (!array_key_exists($code3, $carry[$code1]['list'][$code2]['list'])) {
                $carry[$code1]['list'][$code2]['list'][$code3] = ['text' => $text3, 'list' => []];
            }
            if ($item['レコード種別'] === Thr190Define::RECORD_TYPE_COMMENT) {
                $nouhinDate = $item['発注コメント納品日'];
                if (!array_key_exists($nouhinDate, $carry[$code1]['list'][$code2]['commentList'])) {
                    $carry[$code1]['list'][$code2]['commentList'][$nouhinDate] = ['date' => $nouhinDate, 'comment' => []];
                }
                $carry[$code1]['list'][$code2]['commentList'][$nouhinDate]['comment'][] = $item['発注コメント内容'];
            } else {
                $row = [
                    'rowCode'        => $rowCode,
                    'rowName'        => $rowName,
                    'quantity_Total' => '0',
                    'kingaku_Total'  => '0',
                    'unitName'       => $item['単位'],
                    'recordType'     => $item['レコード種別'],
                ];
                for ($idx = 1; $idx <= $requestData['targetDateRange']; $idx++) {
                    $row["quantity_{$idx}"] = $item["数量{$idx}"];
                    $row["kingaku_{$idx}"] = $item["金額{$idx}"];
                    if ($item["数量{$idx}"] > '') {
                        $row['quantity_Total'] = bcadd($row['quantity_Total'], $item["数量{$idx}"]);
                    }
                    if ($item["金額{$idx}"] > '') {
                        $row['kingaku_Total'] = bcadd($row['kingaku_Total'], $item["金額{$idx}"]);
                    }
                }
                $carry[$code1]['list'][$code2]['list'][$code3]['list'][] = $row;
            }
            return $carry;
        }, []);
    }


    /**
     * ワークテーブル登録処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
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
        $this->updateWorkRowNumber($createDateTime);
        return $rowCount;
    }

    /**
     * [Z_バッチ実行SQL]へのワークテーブル登録SQL登録処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return string [Z_バッチ実行SQL].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertBatchSql_ForInsertWork(string $createDateTime, array $criteria): string
    {
        //事前削除
        $this->deleteWorkTable($createDateTime);
        //検索条件をバッチ実行SQLに保存し、処理IDを返す
        $stmt = $this->getStmt_insertWorkByCriteria($createDateTime, $criteria);
        $dao = new ZBatchSqlDao($this->info);
        return $dao->insertBatchSql($this->programId, $stmt);
    }

    /**
     * ワークテーブル事前削除
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkTable(string $createDateTime)
    {
        //SQL構築
        //TODO: （※DELETE文はなぜかdbo.から始めないと警告になる）
        $sql = <<<SQL
DELETE FROM [dbo].[WZ_PHPプロトタイプ用]
 WHERE [dbo].[WZ_PHPプロトタイプ用].[作成日時] = :createDateTime
 AND [dbo].[WZ_PHPプロトタイプ用].[AspitID] = :aspitId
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
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkByCriteria(string $createDateTime, array $criteria): int
    {
        //TODO: insertBatchSql_ForInsertWork()が要らない場合は、getStmt_insertWorkByCriteria()の処理をここに展開してください。
        $stmt = $this->getStmt_insertWorkByCriteria($createDateTime, $criteria);
        return $stmt->executeSql();
    }

    /**
     * insertWorkTable()用のステートメントを返却する。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return AspitStatementForBatch ステートメント
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function getStmt_insertWorkByCriteria(string $createDateTime, array $criteria): AspitStatementForBatch
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WZ_PHPプロトタイプ用]
([作成日時]
,[AspitID]
,[プロトタイプCD]
,[プロトタイプ名称]
,[プロトタイプ区分]
,[プロトタイプ数量]
,[プロトタイプ倍率]
,[プロトタイプファイル名]
,[ﾕｰｻﾞID]
,[更新日付]
)
SELECT
 :createDateTime AS [作成日時]
,:aspitId AS [AspitID]
,[プロトタイプCD]
,[プロトタイプ名称]
,[プロトタイプ区分]
,[プロトタイプ数量]
,[プロトタイプ倍率]
,[プロトタイプファイル名]
,[ﾕｰｻﾞID]
,[更新日付]
 FROM [Z_プロトタイプ用] WITH(NOLOCK)
 WHERE [プロトタイプCD] > 0
SQL;
        //TODO: ParameterInfoListの利用は条件分岐パラメータが多い場合に推奨
        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());

        //---------------------------------------------------------
        // ここまでがINSERT～SELECT～FROM～JOIN～WHERE句固定条件の部分
        // 残りの条件は後述
        //---------------------------------------------------------

        //--------------------
        // コード
        //--------------------
        $protoCodeList = [];
        switch ($criteria['protoCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($criteria['protoCodeFrom'])) {
                    $sql .= ' AND [Z_プロトタイプ用].[プロトタイプCD] = :protoCodeFrom';
                    $parameterInfoList->addIntValue('protoCodeFrom', $criteria['protoCodeFrom']);
                }
                break;
            case CodeMethod::MULTIPLE:
                if ($this->notEmpty($criteria['protoCodeList'])) {
                    $protoCodeList = explode("\n", str_replace("\r\n", "\n", $criteria['protoCodeList']));
                }
                if ($protoCodeList) {
                    $parameterList = [];
                    for ($idx = 0; $idx < count($protoCodeList); $idx++) {
                        $parameter = 'protoCode_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                        $parameterList[] = ':' . $parameter;
                        $parameterInfoList->addIntValue($parameter, $protoCodeList[$idx]);
                    }
                    $sql .= ' AND [Z_プロトタイプ用].[プロトタイプCD] IN (' . implode(',', $parameterList) . ')';
                }
                break;
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($criteria['protoCodeFrom'])) {
                    $sql .= ' AND [Z_プロトタイプ用].[プロトタイプCD] LIKE :protoCodeLike';
                    //TODO: 前方一致検索では formatToForwardMatch() を使うこと
                    $protoCodeLike = $this->formatToForwardMatch($criteria['protoCodeFrom']);
                    $parameterInfoList->addStrValue('protoCodeLike', $protoCodeLike);
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($criteria['protoCodeFrom'])) {
                    $sql .= ' AND [Z_プロトタイプ用].[プロトタイプCD] >= :protoCodeFrom';
                    $parameterInfoList->addIntValue('protoCodeFrom', $criteria['protoCodeFrom']);
                }
                if ($this->notEmpty($criteria['protoCodeTo'])) {
                    $sql .= ' AND [Z_プロトタイプ用].[プロトタイプCD] <= :protoCodeTo';
                    $parameterInfoList->addIntValue('protoCodeTo', $criteria['protoCodeTo']);
                }
                break;
        }

        //--------------------
        // 名称
        //--------------------
        if ($this->notEmpty($criteria['protoName'])) {
            $sql .= ' AND [Z_プロトタイプ用].[プロトタイプ名称] like :protoName';
            //TODO: あいまい検索では formatToFuzzySearch() を使うこと
            $protoNameLike = $this->formatToFuzzySearch($criteria['protoName']);
            $parameterInfoList->addStrValue('protoName', $protoNameLike);
        }

        //プリペアドステートメント
        //TODO: insertBatchSql_ForInsertWork()が要らない場合は、prepareForBatch()の代わりにprepare()を使ってください。
        $stmt = $this->prepareForBatch($sql);
        $stmt->bindParameterInfoList($parameterInfoList);

        //バインド済みステートメントを返す
        return $stmt;
    }

    /**
     * ワークテーブルの行番号更新処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param string $sortKey        並び替えの第一項目（初回ワーク作成時は省略）
     * @param string $sortSequence   $sortKeyの並び替え方向（初回ワーク作成時は省略）
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkRowNumber(string $createDateTime, string $sortKey = '', string $sortSequence = ''): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WZ_PHPプロトタイプ用] SET
 [行番号] = TMP.行番号
 FROM
(SELECT
 [WZ_PHPプロトタイプ用].[作成日時]
,[WZ_PHPプロトタイプ用].[AspitID]
,[WZ_PHPプロトタイプ用].[プロトタイプCD]
,ROW_NUMBER() OVER (ORDER BY [WZ_PHPプロトタイプ用].[プロトタイプCD]) AS 行番号
 FROM [WZ_PHPプロトタイプ用]
 WHERE [WZ_PHPプロトタイプ用].[作成日時] = :createDateTime
 AND [WZ_PHPプロトタイプ用].[AspitID] = :aspitId
) AS TMP
 WHERE TMP.[作成日時] = [WZ_PHPプロトタイプ用].[作成日時]
 AND TMP.[AspitID] = [WZ_PHPプロトタイプ用].[AspitID]
 AND TMP.[プロトタイプCD] = [WZ_PHPプロトタイプ用].[プロトタイプCD]
SQL;
        if ($sortKey && $sortSequence) {
            $search = 'ORDER BY [WZ_PHPプロトタイプ用].[プロトタイプCD]';
            $replace = "ORDER BY {$sortKey} {$sortSequence}, [WZ_PHPプロトタイプ用].[プロトタイプCD]";
            $sql = str_replace($search, $replace, $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        return $stmt->executeSql();
    }

    /**
     * ページ遷移や更新要求のリクエストによるワークテーブル更新処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWorkByRequestData(string $createDateTime, array $requestData)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WZ_PHPプロトタイプ用] SET
 [プロトタイプ名称] = :name
,[プロトタイプ区分] = :kubun
,[プロトタイプ数量] = :amount
,[プロトタイプ倍率] = :rate
,[プロトタイプファイル名] = :fileName
,[削除フラグ] = :deleteFlag
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [プロトタイプCD] = :code
SQL;
        if (array_key_exists('key', $requestData)) {
            $maxKey = (int)$requestData['key'];
            for ($key = 0; $key <= $maxKey; $key++) {
                //行番号の情報があるレコードを１行ずつ更新する
                //TODO: デフォルト値の追加によりチェックボックス等の漏れを防止
                $requestData += [
                    'code_' . $key       => '',
                    'name_' . $key       => '',
                    'kubun_' . $key      => 0,
                    'amount_' . $key     => 0,
                    'rate_' . $key       => 0,
                    'fileName_' . $key   => '',
                    'deleteFlag_' . $key => 0,
                ];

                if ($this->notEmpty($requestData['code_' . $key])) {
                    //プリペアドステートメント
                    $stmt = $this->prepare($sql);
                    $stmt->bindStrValue('createDateTime', $createDateTime);
                    $stmt->bindStrValue('aspitId', $this->getAspitID());
                    $stmt->bindIntValue('code', $requestData['code_' . $key]);
                    $stmt->bindStrValue('name', $requestData['name_' . $key]);
                    $stmt->bindIntValue('kubun', $requestData['kubun_' . $key]);
                    $stmt->bindIntValue('amount', $requestData['amount_' . $key]);
                    $stmt->bindDecValue('rate', $requestData['rate_' . $key]);
                    $stmt->bindStrValue('fileName', $requestData['fileName_' . $key]);
                    $stmt->bindBoolValue('deleteFlag', ($requestData['deleteFlag_' . $key] === '1'));
                    //更新処理
                    $stmt->executeSql();
                }
            }
        }
    }

    /**
     * [WZ_PHPプロトタイプ用]レコード取得処理（ページネーションあり）。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string     $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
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
 FROM [WZ_PHPプロトタイプ用] WITH(NOLOCK)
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
 [プロトタイプCD]
,[プロトタイプ名称]
,[プロトタイプ区分]
,[プロトタイプ数量]
,[プロトタイプ倍率]
,[プロトタイプファイル名]
,[ﾕｰｻﾞID]
,[更新日付]
,[行番号]
,[削除フラグ]
 FROM [WZ_PHPプロトタイプ用] WITH(NOLOCK)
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

        //TODO: ※必要があれば $data の加工も可能（※foreach時の「&」による参照渡しはこのような加工時のみ使用すること）
        //foreach ($data as &$row) {
        //    $row['加工情報'] = 1;
        //}
        $pagingData->data = $data;

        return $pagingData;
    }
    //endregion


    //region Exe起動関連のメソッド群
    /**
     * [M_ユーザ別画面別帳票表示設定]のレコード取得処理。
     *
     * @return array 帳票出力形式の設定値
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectConfigurePdfData(): array
    {
        $dao = new ConfigurePdfDao($this->info);
        $aspitSession = $this->getAspitSession();
        return $dao->selectData($aspitSession->workComCode(), $aspitSession->logonUserId(), $this->programId);
    }

    /**
     * 抽出条件ワークテーブルの登録処理。
     *
     * @param string $createDateTime   抽出条件ワークテーブルの[作成日時]
     * @param array  $requestData      画面からのリクエストデータ
     * @param array  $configurePdfData 帳票出力形式の設定値
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWBatchCriteria(string $createDateTime, array $requestData, array $configurePdfData = [])
    {
        $aspitSession = $this->getAspitSession();
        $dao = new WBatchCriteriaDao($this->info);
        //[W_バッチ連携抽出条件]への登録
        $optionCriteria = [
            'logonUserId'       => $aspitSession->logonUserId(),
            'workUserType'      => $aspitSession->workUserType(),
            'workComCode'       => $aspitSession->workComCode(),
            'workBrcCode'       => $aspitSession->workBrcCode(),
            'dataKubun'         => $requestData['dataKubun'],
            'showHacchuComment' => $requestData['showHacchuComment'],
            'unitKubun'         => $requestData['unitKubun'],
            'showMeisaiCode'    => $requestData['showMeisaiCode'],
            'meisaiDataKubun'   => $requestData['meisaiDataKubun'],
            'targetDateFrom'    => $requestData['targetDateFrom'],
            'targetDateRange'   => $requestData['targetDateRange'],
            'bumon'             => $requestData['bumon'],
            'kamoku'            => $requestData['kamoku'],
            'shiiresaki'        => $requestData['shiiresaki'],
            'sortOrder'         => $requestData['sortOrder'],
            'fcmode'            => $requestData['fcmode'],
            'createDateTime'    => $requestData['createDateTime'],
        ];
        if ($configurePdfData) {
            $optionCriteria += [
                'formatPage' => $configurePdfData['formatPage'],
                'formatDate' => $configurePdfData['formatDate'],
                'formatTime' => $configurePdfData['formatTime'],
            ];
        }
        $dao->insertCriteria($createDateTime, '', '', $optionCriteria);

        //[W_バッチ連携抽出条件_選択店舗]への登録
        if ($aspitSession->workUserType() === UserType::TENPO) {
            $tenpoPkeyList = [sprintf('%08d%04d', $aspitSession->workComCode(), $aspitSession->workBrcCode())];
        } else {
            $tenpoPkeyList = explode(',', $requestData['tenpo']);
        }
        $dao->insertCriteria_Tenpo($createDateTime, $requestData['fcmode'], $requestData['tenpoKubun'], $requestData['baseDate'], $tenpoPkeyList, $requestData['kigyo']);
    }

    //endregion

    //region kickExePreviewメソッドでの利用メソッド
    /**
     * [L_プレビューログF]・[L_プレビュー検索条件F] への登録処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $programId      プログラムID
     * @return string [L_プレビューログF].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertPreviewLogTables(string $createDateTime, array $requestData, string $programId): string
    {
        $criteriaList = [];

        //・出力区分
        $criteria = Thr190Define::getDataKubunName($requestData['dataKubun']);
        $criteriaList[] = ['name' => '出力区分', 'value' => $criteria];

        //・発注コメント表示
        $criteria = $requestData['showHacchuComment'] ? 'あり' : '無し';
        $criteriaList[] = ['name' => '発注コメント表示', 'value' => $criteria];

        //・表示単位
        $criteria = Thr190Define::getUnitKubunName($requestData['unitKubun']);
        $criteriaList[] = ['name' => '表示単位', 'value' => $criteria];

        //・明細コード表示
        $criteria = Thr190Define::getShowKubunName($requestData['showMeisaiCode']);
        $criteriaList[] = ['name' => '明細コード表示', 'value' => $criteria];

        //・表示内容
        $criteria = Thr190Define::getMeisaiDataKubunName($requestData['meisaiDataKubun']);
        $criteriaList[] = ['name' => '表示内容', 'value' => $criteria];

        //・基点納品日
        $targetDateFrom = date_create_immutable($requestData['targetDateFrom']);
        $criteria = $targetDateFrom->format(DateTimeUtility::DATE_JP);
        $criteria .= '(' . DateTimeUtility::getWeekdayAbbr($targetDateFrom) . ') より' . $requestData['targetDateRange'] . '日間';
        $criteriaList[] = ['name' => '基点納品日', 'value' => $criteria];

        //・企業
        if ($requestData['pageName'] && Thr190Define::hasPageBreak_Kigyo($requestData['sortOrder']) && !Thr190Define::hasPageBreak_Tenpo($requestData['sortOrder'])) {
            $criteriaList[] = ['name' => '企業', 'value' => $requestData['pageName']];
        } elseif ($requestData['kigyoName']) {
            $criteriaList[] = ['name' => '企業', 'value' => $requestData['kigyoName']];
        }

        //・店舗
        if ($requestData['pageName'] && Thr190Define::hasPageBreak_Tenpo($requestData['sortOrder'])) {
            $criteriaList[] = ['name' => '店舗', 'value' => $requestData['pageName']];
        } elseif ($requestData['tenpoName']) {
            $criteriaList[] = ['name' => '店舗', 'value' => $requestData['tenpoName']];
        }

        //・部門
        if ($requestData['bumonName']) {
            $criteriaList[] = ['name' => '部門', 'value' => $requestData['bumonName']];
        }

        //・科目
        if ($requestData['kamokuName']) {
            $criteriaList[] = ['name' => '科目', 'value' => $requestData['kamokuName']];
        }

        //・仕入先
        if ($requestData['shiiresakiName']) {
            $criteriaList[] = ['name' => '仕入先', 'value' => $requestData['shiiresakiName']];
        }

        //・出力順
        $criteria = Thr190Define::getSortOrderName($requestData['sortOrder']);
        $criteriaList[] = ['name' => '出力順', 'value' => $criteria];

        $dao = new LPreviewLogDao($this->info);
        $shoriId = $dao->insertPreviewLog($createDateTime, $programId, '');
        $dao->insertPreviewCriteria($shoriId, $createDateTime, $criteriaList);
        return $shoriId;
    }

    /**
     * [L_プレビューログF]と[L_プレビュー検索条件F] の削除処理。
     *
     * プレビュー用のバッチ起動処理で通信エラー発生した際に、処理中のレコードを除去するために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $shoriId [L_プレビューログF].[処理ID]
     * @return int 削除行数
     */
    public function deletePreviewLogTables(string $shoriId): int
    {
        $dao = new LPreviewLogDao($this->info);
        return $dao->deletePreviewLogAndCriteria($shoriId);
    }
    //endregion

    //region waitPreviewメソッドでの利用メソッド
    /**
     * [L_プレビューログF].[処理ｽﾃｰﾀｽ] の取得処理。
     *
     * @param string $shoriId 処理ID
     * @return string [L_プレビューログF].[処理ｽﾃｰﾀｽ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPreviewStatus(string $shoriId): string
    {
        $dao = new LPreviewLogDao($this->info);
        return $dao->selectPreviewStatus($shoriId);
    }

    /**
     * [L_プレビューログF].[処理ｽﾃｰﾀｽ]が100未満だった場合に、999(異常終了)に更新する処理。
     *
     * プレビュー用のバッチ起動処理で起動エラーが発生した際に、処理中のレコードを異常終了にするために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $shoriId [L_プレビューログF].[処理ID]
     * @return int 更新行数
     */
    public function updatePreviewLogStatus_ProcessingToFailed(string $shoriId): int
    {
        $dao = new LPreviewLogDao($this->info);
        return $dao->updatePreviewLogStatus_ProcessingToFailed($shoriId);
    }
    //endregion

    //region loadHistoryLayerメソッドでの利用メソッド
    /**
     * [L_プレビューログF] の取得処理。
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
