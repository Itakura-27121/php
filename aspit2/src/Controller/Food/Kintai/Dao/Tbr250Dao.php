<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Kintai\Dao;

//インポート
use App\Common\Dao\AspitStatementForBatch;
use App\Common\Dao\Food\Kintai\BaseKintaiDao;
use App\Common\Dao\Food\Kintai\KintaiMasterDao;
use App\Common\Dao\Food\LDownloadLogDao;
use App\Common\Dao\Food\ZBatchSqlDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\EnableFilter;
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\Food\Kintai\KintaiMaster;
use App\Common\Item\PagingItem;
use App\Common\Utility\Food\GetsudoTrait;
use App\Controller\Food\Api\Dao\SelectboxKigyoDao;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;
use App\Controller\Food\Kintai\Tbr250Controller;
use DateTimeImmutable;


/**
 * 「警告者一覧」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 19.12.4  No.19_017 警告機能追加(s-939、s-1006) 新規作成 by 廣瀬
 */
class Tbr250Dao extends BaseKintaiDao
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
    public function selectExistKigyoList(array $criteria)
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
    public function selectExistTenpoList(array $criteria)
    {
        $dao = new SelectboxTenpoDao($this->info);
        return $dao->selectExistList($criteria);
    }

    /**
     * 「店舗」セレクトボックス用リストデータ取得処理。
     *
     * @param array $criteria 検索条件
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectTenpoList(array $criteria)
    {
        $dao = new SelectboxTenpoDao($this->info);
        return $dao->selectList($criteria);
    }

    /**
     * 締日、月度ﾌﾗｸﾞ取得処理。
     *
     * @param string $kigyoCode     企業CD
     * @param array  $tenpoList     店舗リスト
     * @param string $employeeKubun 従業員区分
     * @return array(締日, 月度ﾌﾗｸﾞ)
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectShimeDayAndGetsudoFlag(string $kigyoCode, array $tenpoList, string $employeeKubun): array
    {
        $dao = new KintaiMasterDao($this->info);
        $tmpKintaiMaster = $dao->selectTmpKintaiMaster($kigyoCode, $tenpoList);
        /** @var KintaiMaster $kintaiMaster */
        $kintaiMaster = current($tmpKintaiMaster);
        if ($employeeKubun === Tbr250Controller::EMPLOYEE_KUBUN_PA) {
            return [$kintaiMaster->getByColName('締日PA'), $kintaiMaster->getByColName('月度ﾌﾗｸﾞPA')];
        } else {
            return [$kintaiMaster->getByColName('締日'), $kintaiMaster->getByColName('月度ﾌﾗｸﾞ')];
        }
    }

    /**
     * 店舗取得処理。
     *
     * @param string $fcMode   FCモード
     * @param string $baseDate 基点日
     * @return array 企業ごとの店舗配列
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectTenpo(string $fcMode, string $baseDate): array
    {
        //SQL構築
        $sql = $this->getSelectedTenpoSubQuery($fcMode, TenpoKubun::ALL, $baseDate, 'prefix');

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $this->bindSelectedTenpoValue($stmt, $fcMode, TenpoKubun::ALL, $baseDate, 'prefix');

        //複数項目取得
        $list = $stmt->selectArrayData();
        $returnList = [];
        foreach ($list as $item) {
            $returnList[$item['企業CD']][] = $item['店舗CD'];
        }
        return $returnList;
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

    /**
     * 警告チェック設定の存在チェック。
     *
     * @param string $fcMode   FCモード
     * @param string $baseDate 基点日
     * @return bool 存在する場合true、存在しない場合false
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistWarningCheckSetting(string $fcMode, string $baseDate): bool
    {
        //SQL構築
        $sql = "SELECT *";
        $sql .= " FROM [M_警告チェック設定] AS 警告チェック設定";
        $sql .= " INNER JOIN (";
        $sql .= $this->getSelectedTenpoSubQuery($fcMode, TenpoKubun::ALL, $baseDate, 'prefix');
        $sql .= " ) AS 抽出店舗";
        $sql .= " ON 警告チェック設定.[企業CD] = 抽出店舗.[企業CD]";
        $sql .= " WHERE 警告チェック設定.[警告フラグ] = 1";

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $this->bindSelectedTenpoValue($stmt, $fcMode, TenpoKubun::ALL, $baseDate, 'prefix');
        return $stmt->selectExistData();
    }

    /**
     * 警告カテゴリのリスト取得処理。
     *
     * @return array 全ての警告カテゴリのリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectWarningCategoryList(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [カテゴリCD]
,[法令フラグ]
,[カテゴリ名称]
FROM [MNT_警告カテゴリマスタ]
ORDER BY [表示順]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * 表示する警告内容リスト取得処理。
     *
     * @return array 企業毎の警告内容のリスト
     */
    public function selectOutputWarningList(): array
    {
        //TODO: SQLで警告データ取得
        $warningList = [
            [
                "警告CD"   => 1,
                "警告内容"   => "６時間勤務に４５分間の休憩無し",
                "カテゴリCD" => 6,
                "法令フラグ"  => false,
                "カテゴリ名称" => "勤務時間に対する休憩時間の警告",
            ],
            [
                "警告CD"   => 2,
                "警告内容"   => "８時間勤務に１時間の休憩無し",
                "カテゴリCD" => 6,
                "法令フラグ"  => false,
                "カテゴリ名称" => "勤務時間に対する休憩時間の警告"
            ],
            [
                "警告CD"   => 3,
                "警告内容"   => "連続勤務日数　設定値超過",
                "カテゴリCD" => 3,
                "法令フラグ"  => false,
                "カテゴリ名称" => "連続勤務日数の警告",
            ],
            [
                "警告CD"   => 4,
                "警告内容"   => "年少者（１８歳未満）の深夜勤務",
                "カテゴリCD" => 7,
                "法令フラグ"  => false,
                "カテゴリ名称" => "年少者の深夜勤務の警告"
            ],
            [
                "警告CD"   => 5,
                "警告内容"   => "警告内容5",
                "カテゴリCD" => 5,
                "法令フラグ"  => false,
                "カテゴリ名称" => "カテゴリ名称5"
            ],
            [
                "警告CD"   => 7,
                "警告内容"   => "警告内容7",
                "カテゴリCD" => 12,
                "法令フラグ"  => true,
                "カテゴリ名称" => "カテゴリ名称12"
            ],
            [
                "警告CD"   => 9,
                "警告内容"   => "警告内容9",
                "カテゴリCD" => 10,
                "法令フラグ"  => true,
                "カテゴリ名称" => "カテゴリ名称10"
            ],
            [
                "警告CD"   => 11,
                "警告内容"   => "警告内容11",
                "カテゴリCD" => 1,
                "法令フラグ"  => false,
                "カテゴリ名称" => "カテゴリ名称1"
            ],
            [
                "警告CD"   => 14,
                "警告内容"   => "警告内容14",
                "カテゴリCD" => 4,
                "法令フラグ"  => false,
                "カテゴリ名称" => "カテゴリ名称4"
            ],
            [
                "警告CD"   => 21,
                "警告内容"   => "警告内容21",
                "カテゴリCD" => 2,
                "法令フラグ"  => false,
                "カテゴリ名称" => "カテゴリ名称2"
            ],
            [
                "警告CD"   => 31,
                "警告内容"   => "警告内容31",
                "カテゴリCD" => 8,
                "法令フラグ"  => true,
                "カテゴリ名称" => "カテゴリ名称8"
            ],
            [
                "警告CD"   => 34,
                "警告内容"   => "警告内容34",
                "カテゴリCD" => 11,
                "法令フラグ"  => true,
                "カテゴリ名称" => "カテゴリ名称11"
            ],
            [
                "警告CD"   => 41,
                "警告内容"   => "警告内容41",
                "カテゴリCD" => 9,
                "法令フラグ"  => true,
                "カテゴリ名称" => "カテゴリ名称9"
            ],
            [
                "警告CD"   => 48,
                "警告内容"   => "警告内容48",
                "カテゴリCD" => 13,
                "法令フラグ"  => false,
                "カテゴリ名称" => "カテゴリ名称13"
            ],
            [
                "警告CD"   => 51,
                "警告内容"   => "警告内容51",
                "カテゴリCD" => 14,
                "法令フラグ"  => false,
                "カテゴリ名称" => "カテゴリ名称14"
            ],
            [
                "警告CD"   => '0_52',
                "警告内容"   => "警告内容52",
                "カテゴリCD" => 15,
                "法令フラグ"  => false,
                "カテゴリ名称" => "カテゴリ名称15"
            ],
            [
                "警告CD"   => '0_53',
                "警告内容"   => "警告内容53",
                "カテゴリCD" => 15,
                "法令フラグ"  => false,
                "カテゴリ名称" => "カテゴリ名称15"
            ],
            [
                "警告CD"   => '0_54',
                "警告内容"   => "警告内容54",
                "カテゴリCD" => 15,
                "法令フラグ"  => false,
                "カテゴリ名称" => "カテゴリ名称15"
            ],
            [
                "警告CD"   => '0_55',
                "警告内容"   => "警告内容55",
                "カテゴリCD" => 15,
                "法令フラグ"  => false,
                "カテゴリ名称" => "カテゴリ名称15"
            ],
        ];
        $warningCategoryList = array_reduce($warningList, function ($carry, $warningData) {
            if (!array_key_exists($warningData['カテゴリCD'], $carry)) {
                //各カテゴリCDの1件目のみ実行する処理
                $carry[$warningData['カテゴリCD']] = [
                    '警告内容'   => ['0' => '全て', '-1' => '未選択'],
                    'カテゴリCD' => $warningData['カテゴリCD'],
                    '法令フラグ'  => $warningData['法令フラグ'],
                    'カテゴリ名称' => $warningData['カテゴリ名称'] . ($warningData['法令フラグ'] ? '【法令】' : ''),
                ];
            }
            //'警告内容'項目に追加する
            $carry[$warningData['カテゴリCD']]['警告内容'][$warningData['警告CD']] = $warningData['警告内容'];
            return $carry;
        }, []);

        return $warningCategoryList;
    }

    //endregion

    //region getメソッドでの利用を想定したサンプルメソッド
    /**
     * DBシステム日時の取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @return DateTimeImmutable DBシステム日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDatabaseTime(): DateTimeImmutable
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 REPLACE(CONVERT(VARCHAR, GETDATE(), 121), '-', '/') AS currentDateTime
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);

        try {
            //単一項目取得
            return date_create_immutable($stmt->selectFirstData());
        } catch (AspitNoRecordException $e) {
            //TODO: あり得ないパターンのAspitNoRecordExceptionはAspitDatabaseUnexpectedExceptionを投げるようにするとよい
            throw new AspitDatabaseUnexpectedException();
        }
    }
    //endregion

    //region ワークテーブルの操作関連のサンプルメソッド群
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
 WHERE 1 = 1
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

    //region 履歴ログ、抽出条件登録処理
    /**
     * [L_警告者一覧_履歴ログ]登録処理。
     *
     * @param string $createDateTime 作成日時
     * @param string $fcMode         FCモード
     * @param string $executeKubun   実行区分
     * @param array  $criteria       検索条件
     * @return string [L_警告者一覧_履歴ログ].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWarningListLog(string $createDateTime, string $fcMode, string $executeKubun, array $criteria): string
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [L_警告者一覧_履歴ログ]
([作成日時],
 [AspitID],
 [ProgramId],
 [実行ユーザID],
 [FcMode],
 [ComType],
 [WkComType],
 [WkComCD],
 [WkBrcCD],
 [処理ステータス],
 [ファイル名称],
 [保存先ファイルパス],
 [実行区分],
 [検索企業CD],
 [検索店舗CD],
 [検索社員CD]
)
VALUES
(:createDateTime,
 :aspitId,
 :programId,
 :userId,
 :fcMode,
 :comType,
 :wkComType,
 :wkComCode,
 :wkBrcCode,
 0,
 '',
 '',
 :executeKubun,
 :kigyoCode,
 :tenpoCode,
 :shainCode
)
SQL;
        $aspitSession = $this->getAspitSession();
        $kigyoCode = 0;
        $tenpoCode = 0;
        $shainCode = 0;
        if ($executeKubun === Tbr250Controller::EXECUTE_KUBUN_SELECTED) {
            if ($fcMode != 0) {
                $kigyoCode = $criteria['kigyo'];
            }
            if ($aspitSession->workUserType() != UserType::TENPO) {
                //店舗ログイン時以外
                $tenpoCode = $criteria['tenpo'];
            }
            if ($criteria['displayOrder'] == Tbr250Controller::DISPLAY_ORDER_EMPLOYEE) {
                $shainCode = $criteria['employee'];
            }
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('programId', $this->programId);
        $stmt->bindStrValue('userId', $aspitSession->logonUserId());
        $stmt->bindIntValue('fcMode', $fcMode);
        $stmt->bindIntValue('comType', $aspitSession->logonUserType());
        $stmt->bindIntValue('wkComType', $aspitSession->workUserType());
        $stmt->bindIntValue('wkComCode', $aspitSession->workComCode());
        $stmt->bindIntValue('wkBrcCode', $aspitSession->workBrcCode());
        $stmt->bindIntValue('executeKubun', $executeKubun);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        $stmt->bindIntValue('shainCode', $shainCode);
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
     * [W_抽出条件]登録処理。
     *
     * @param string $createDateTime 作成日時
     * @param string $fcMode         FCモード
     * @param array  $criteria       検索条件
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkCriteria(string $createDateTime, string $fcMode, array $criteria): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [W_抽出条件]
([作成日時],
 [AspitID],
 [パターンCD],
 [DLファイル名],
 [圧縮形式],
 [FcMode],
 [利用者区分],
 [ユーザ企業CD],
 [ユーザ店舗CD],
 [ユーザID],
 [オプション条件]
)
VALUES
(:createDateTime,
 :aspitId,
 0,
 '',
 3,
 :fcMode,
 :workUserType,
 :workComCode,
 :workBrcCode,
 :logonUserId,
 :optionCriteria
)
SQL;
        $aspitSession = $this->getAspitSession();
        $optionCriteria = [
            'searchCriteria'      => $criteria['searchCriteria'],
            'displayKubun'        => $criteria['displayKubun'],
            'getsudo'             => '',
            'dateFrom'            => '',
            'dateTo'              => '',
            'searchKigyoCode'     => $criteria['kigyo'],
            'employeeKubun'       => $criteria['employeeKubun'],
            'searchEmployeeCode'  => $criteria['employeeCode'],
            'displayOrder'        => $criteria['displayOrder'],
            'overtimeWriteMethod' => $criteria['overtimeWriteMethod'],
        ];
        switch ($criteria['searchCriteria']) {
            case Tbr250Controller::SEARCH_CRITERIA_DATE:
                //日付指定時
                $optionCriteria['dateFrom'] = $criteria['targetDate'];
                break;
            case Tbr250Controller::SEARCH_CRITERIA_GETSUDO:
                //月度指定時
                list($shimeDay, $getsudoFlag) = $this->selectShimeDayAndGetsudoFlag($criteria['kigyo'], [$criteria['tenpo']], $criteria['employeeKubun']);
                $optionCriteria['dateFrom'] = $this->getGetsudoDate($criteria['targetGetsudo'], $shimeDay, $getsudoFlag)['from'];
                $optionCriteria['dateTo'] = $this->getGetsudoDate($criteria['targetGetsudo'], $shimeDay, $getsudoFlag)['to'];
                $optionCriteria['getsudo'] = $criteria['targetGetsudo'];
                break;
            case Tbr250Controller::SEARCH_CRITERIA_FROM_TO:
                //範囲指定時
                $optionCriteria['dateFrom'] = $criteria['targetDateFrom'];
                $optionCriteria['dateTo'] = $criteria['targetDateTo'];
                break;
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('fcMode', $fcMode);
        $stmt->bindIntValue('workUserType', $aspitSession->workUserType());
        $stmt->bindIntValue('workComCode', $aspitSession->workComCode());
        $stmt->bindIntValue('workBrcCode', $aspitSession->workBrcCode());
        $stmt->bindStrValue('logonUserId', $aspitSession->logonUserId());
        $stmt->bindStrValue('optionCriteria', json_encode($optionCriteria));
        //INSERT実行
        return $stmt->executeSql();
    }

    /**
     * [W_抽出条件_選択警告]登録処理。
     *
     * @param string $createDateTime 作成日時
     * @param array  $criteria       検索条件
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkCriteriaWarning(string $createDateTime, array $criteria): int
    {
        //カテゴリCD、警告CDのリストを作成
        //[W_抽出条件_選択警告]に登録する警告カテゴリが増えた場合はここに追加する
        $warningCategoryList = [
            1  => $criteria['warningList1'],
            2  => $criteria['warningList2'],
            3  => $criteria['warningList3'],
            4  => $criteria['warningList4'],
            5  => $criteria['warningList5'],
            6  => $criteria['warningList6'],
            7  => $criteria['warningList7'],
            8  => $criteria['warningList8'],
            9  => $criteria['warningList9'],
            10 => $criteria['warningList10'],
            11 => $criteria['warningList11'],
            12 => $criteria['warningList12'],
            13 => $criteria['warningList13'],
            14 => $criteria['warningList14'],
        ];
        $aspitSession = $this->getAspitSession();
        $count = 0; //登録件数
        $categoryCode = 0;

        foreach ($warningCategoryList as $warningList) {
            $categoryCode++;

            if ($warningList && !in_array('0', $warningList)) {
                //「全て(0)」を含まない場合
                //「未選択(-1)」しか選択されてない場合はスルー
                if ($warningList === [0 => '-1']) {
                    continue;
                }
                //「未選択(-1)」を外す
                $warningList = array_diff($warningList, array('-1'));
                $warningList = array_values($warningList);
                //SQL構築
                $sql = <<<SQL
INSERT INTO [W_抽出条件_選択警告]
([作成日時]
,[AspitID]
,[カテゴリCD]
,[警告CD]
) VALUES 
(:createDateTime, :aspitId, :categoryCode, :warningCode)
SQL;
                //SQLのVALUE部は置き換えを行う
                $suffixList = [];
                $sqlValueList = [];
                foreach ($warningList as $index => $item) {
                    $suffix = str_pad((string)$index, 4, '0', STR_PAD_LEFT);
                    $suffixList[$index] = $suffix;
                    $sqlValueList[] = "(:createDateTime_{$suffix}, :aspitId_{$suffix}, :categoryCode_{$suffix}, :warningCode_{$suffix})";
                }
                $sql = str_replace('(:createDateTime, :aspitId, :categoryCode, :warningCode)', implode(',', $sqlValueList), $sql);

                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                foreach ($warningList as $index => $warningCode) {
                    $suffix = $suffixList[$index];
                    $stmt->bindStrValue('createDateTime_' . $suffix, $createDateTime);
                    $stmt->bindStrValue('aspitId_' . $suffix, $aspitSession->aspitId());
                    $stmt->bindIntValue('categoryCode_' . $suffix, $categoryCode);
                    $stmt->bindIntValue('warningCode_' . $suffix, $warningCode);
                }
            } else {
                //「全て(0)」を含む場合
                //SQL構築
                $sql = <<<SQL
INSERT INTO [W_抽出条件_選択警告]
([作成日時]
,[AspitID]
,[カテゴリCD]
,[警告CD]
) 
SELECT
 :createDateTime AS 作成日時
,:aspitId AS AspitID
,カテゴリCD
,警告マスタ.[警告CD] AS 警告CD
 FROM [MNT_警告マスタ] AS 警告マスタ WITH(NOLOCK)
 WHERE 警告マスタ.[カテゴリCD] = :categoryCode
SQL;
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindStrValue('createDateTime', $createDateTime);
                $stmt->bindStrValue('aspitId', $aspitSession->aspitId());
                $stmt->bindIntValue('categoryCode', $categoryCode);
            }
            //INSERT実行
            $count += $stmt->executeSql();
        }
        return $count;
    }

    /**
     * [W_抽出条件_選択警告_1か月警告]登録処理。
     *
     * 「全て」または「未選択」のみ選択時は登録しない。
     *
     * @param string $createDateTime 作成日時
     * @param array  $criteria       検索条件
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkCriteriaMonthWarning(string $createDateTime, array $criteria): int
    {
        //選択警告リスト取得
        $warningList = $criteria['warningList15'];
        $aspitSession = $this->getAspitSession();
        if ($warningList && !in_array('0', $warningList)) {
            //「全て(0)」を含まない場合
            //「未選択(-1)」しか選択されてない場合はスルー
            if ($warningList === [0 => '-1']) {
                return 0;
            }
            //「未選択(-1)」を外す
            $warningList = array_diff($warningList, array('-1'));
            $warningList = array_values($warningList);
            //SQL構築
            $sql = <<<SQL
INSERT INTO [W_抽出条件_選択警告_1か月警告]
([作成日時]
,[AspitID]
,[企業CD]
,[変形詳細ﾊﾟﾀｰﾝCD]
,[警告CD]
) VALUES 
(:createDateTime, :aspitId, :kigyoCode, :patternCode, :warningCode)
SQL;
            //SQLのVALUE部は置き換えを行う
            $suffixList = [];
            $sqlValueList = [];
            foreach ($warningList as $index => $value) {
                $suffix = str_pad((string)$index, 4, '0', STR_PAD_LEFT);
                $suffixList[$index] = $suffix;
                $sqlValueList[] = "(:createDateTime_{$suffix}, :aspitId_{$suffix}, :kigyoCode_{$suffix}, :patternCode_{$suffix}, :warningCode_{$suffix})";
            }
            $sql = str_replace('(:createDateTime, :aspitId, :kigyoCode, :patternCode, :warningCode)', implode(',', $sqlValueList), $sql);

            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            foreach ($warningList as $index => $value) {
                //セレクトボックスのvalue値からﾊﾟﾀｰﾝCDと警告CDを取得
                $codeList = explode('_', $value);
                $suffix = $suffixList[$index];
                $stmt->bindStrValue('createDateTime_' . $suffix, $createDateTime);
                $stmt->bindStrValue('aspitId_' . $suffix, $aspitSession->aspitId());
                $stmt->bindIntValue('kigyoCode_' . $suffix, $criteria['kigyo']);
                $stmt->bindIntValue('patternCode_' . $suffix, $codeList[0]);
                $stmt->bindIntValue('warningCode_' . $suffix, $codeList[1]);
            }
            //INSERT実行
            return $stmt->executeSql();
        }
        return 0;
    }

    /**
     * [W_抽出条件_選択店舗]登録処理。
     *
     * @param string $createDateTime 作成日時
     * @param string $fcMode         FCモード
     * @param string $baseDate       基点日
     * @param array  $criteria       検索条件
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkCriteriaTenpo(string $createDateTime, string $fcMode, string $baseDate, array $criteria): int
    {
        //SQL構築
        $sql = " INSERT INTO";
        $sql .= " [W_抽出条件_選択店舗]";
        $sql .= " ([作成日時], [AspitID], [選択企業CD], [選択店舗CD])";
        $sql .= " SELECT";
        $sql .= "  :createDateTime";
        $sql .= " ,:aspitId";
        $sql .= " ,抽出店舗.企業CD";
        $sql .= " ,抽出店舗.店舗CD";
        $sql .= " FROM(";
        $sql .= $this->getSelectedTenpoSubQuery($fcMode, TenpoKubun::ALL, $baseDate, 'prefix');
        $sql .= " ) AS 抽出店舗";
        $sql .= " WHERE 1 = 1";

        if ($criteria['kigyo'] !== '0') {
            //企業選択時（店舗選択時）
            $sql .= "  AND [企業CD] = :kigyoCode";
        }
        if ($criteria['tenpo'] !== '0') {
            //店舗選択時
            $sql .= "  AND [店舗CD] = :tenpoCode";
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $this->bindSelectedTenpoValue($stmt, $fcMode, TenpoKubun::ALL, $baseDate, 'prefix');
        if ($criteria['kigyo'] !== '0') {
            $stmt->bindIntValue('kigyoCode', $criteria['kigyo']);
        }
        if ($criteria['tenpo'] !== '0') {
            $stmt->bindIntValue('tenpoCode', $criteria['tenpo']);
        }
        //INSERT実行
        return $stmt->executeSql();
    }
    //endregion

    //region リクエストパラメータチェック用SQL取得処理
    /**
     * 社員・PAの締日比較用SQL取得処理。
     *
     * @param string $createDateTime 作成日時
     * @return bool レコード有無。
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistDifferentShimeDayAndGetsudoFlag(string $createDateTime): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
FROM TMP_店舗別勤怠基本 WITH(NOLOCK)
WHERE
  EXISTS (
    SELECT *
    FROM W_抽出条件_選択店舗 WITH(NOLOCK)
    WHERE W_抽出条件_選択店舗.選択企業CD = TMP_店舗別勤怠基本.企業CD
      AND W_抽出条件_選択店舗.選択店舗CD = TMP_店舗別勤怠基本.店舗CD
      AND W_抽出条件_選択店舗.作成日時 = :createDateTime
  )
  AND (TMP_店舗別勤怠基本.締日 <> TMP_店舗別勤怠基本.締日PA
    OR TMP_店舗別勤怠基本.月度ﾌﾗｸﾞ <> TMP_店舗別勤怠基本.月度ﾌﾗｸﾞPA
  )
SQL;
        //存在チェック処理
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        return $stmt->selectExistData();
    }

    /**
     * [W_抽出条件_選択店舗]の勤怠締め情報更新処理。
     *
     * @param string $createDateTime 作成日時
     * @param array  $criteria       検索条件
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWorkCriteriaTenpo(string $createDateTime, array $criteria)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [W_抽出条件_選択店舗] SET
 [締日] = TMP.締日
,[月度フラグ] = TMP.月度ﾌﾗｸﾞ
,[月度] = TMP.月度
,[月度開始日] = LEFT(TMP.月度開始日月度終了日, 10)
,[月度終了日] = RIGHT(TMP.月度開始日月度終了日, 10)
 FROM (
SELECT
 [W_抽出条件_選択店舗].[作成日時]
,[W_抽出条件_選択店舗].[AspitID]
,[W_抽出条件_選択店舗].[選択企業CD]
,[W_抽出条件_選択店舗].[選択店舗CD]
,[TMP_店舗別勤怠基本].[締日]
,[TMP_店舗別勤怠基本].[月度ﾌﾗｸﾞ]
,:targetGetsudo_1 AS 月度
,dbo.fn_GetGetsudoHanni2(:targetGetsudo_2, [TMP_店舗別勤怠基本].[締日], [TMP_店舗別勤怠基本].[月度ﾌﾗｸﾞ]) AS 月度開始日月度終了日
 FROM [W_抽出条件_選択店舗]
 LEFT JOIN [TMP_店舗別勤怠基本] WITH(NOLOCK)
 ON [TMP_店舗別勤怠基本].[企業CD] = [W_抽出条件_選択店舗].[選択企業CD]
 AND [TMP_店舗別勤怠基本].[店舗CD] = [W_抽出条件_選択店舗].[選択店舗CD]
 WHERE [W_抽出条件_選択店舗].[作成日時] = :createDateTime
 AND [W_抽出条件_選択店舗].[AspitID] = :aspitId
) AS TMP
 WHERE [W_抽出条件_選択店舗].[作成日時] = TMP.[作成日時]
 AND [W_抽出条件_選択店舗].[AspitID] = TMP.[AspitID]
 AND [W_抽出条件_選択店舗].[選択企業CD] = TMP.[選択企業CD]
 AND [W_抽出条件_選択店舗].[選択店舗CD] = TMP.[選択店舗CD]
SQL;
        $targetGetsudo = $criteria['targetGetsudo_Y'] . '/' . sprintf('%02d', $criteria['targetGetsudo_M']);
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('targetGetsudo_1', $targetGetsudo);
        $stmt->bindStrValue('targetGetsudo_2', $targetGetsudo);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //UPDATE実行
        $stmt->executeSql();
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
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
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

    //region kickExeDownloadメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_ダウンロードログF]・[L_ダウンロード検索条件F] への登録処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @param array  $settingList    設定リスト
     * @param string $programId      プログラムID
     * @return string [L_ダウンロードログF].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertDownloadLogTables(string $createDateTime, array $requestData, array $settingList, string $programId): string
    {
        $criteriaList = [];
        $criteria = '';

        //・コード
        switch ($requestData['protoCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($requestData['protoCodeFrom'])) {
                    $criteria = $requestData['protoCodeFrom'] . '（値指定）';
                } else {
                    $criteria = '指定無し';
                }
                break;
            case CodeMethod::MULTIPLE:
                $protoCodeList = [];
                if ($this->notEmpty($requestData['protoCodeList'])) {
                    $protoCodeList = explode("\n", str_replace("\r\n", "\n", $requestData['protoCodeList']));
                }
                if ($protoCodeList) {
                    $count = count($protoCodeList);
                    $criteria = $protoCodeList[0];
                    if ($count > 1) {
                        $criteria .= ' 他' . ($count - 1) . '件';
                    }
                } else {
                    $criteria = '指定無し';
                }
                break;
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($requestData['protoCodeFrom'])) {
                    $criteria = $requestData['protoCodeFrom'] . '（前方一致）';
                } else {
                    $criteria = '指定無し';
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($requestData['protoCodeFrom'])) {
                    $criteria = $requestData['protoCodeFrom'];
                    $criteria .= ' ～ ';
                    if ($this->notEmpty($requestData['protoCodeTo'])) {
                        $criteria .= $requestData['protoCodeTo'];
                    }
                } else {
                    if ($this->notEmpty($requestData['protoCodeTo'])) {
                        $criteria = ' ～ ' . $requestData['protoCodeTo'];
                    } else {
                        $criteria = '指定無し';
                    }
                }
                break;
        }
        $criteriaList[] = ['name' => 'コード', 'value' => $criteria];

        if ($settingList['名称検索可否']) {
            if ($this->notEmpty($requestData['protoName'])) {
                $criteria = $requestData['protoName'];
            } else {
                $criteria = '指定無し';
            }
            $criteriaList[] = ['name' => '名称', 'value' => $criteria];
        }


        $dao = new LDownloadLogDao($this->info);
        $shoriId = $dao->insertDownloadLog($createDateTime, $programId, '');
        $dao->insertDownloadCriteria($shoriId, $createDateTime, $criteriaList);
        return $shoriId;
    }

    /**
     * [L_ダウンロードログF]と[L_ダウンロード検索条件F] の削除処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * ダウンロード用のバッチ起動処理で通信エラー発生した際に、処理中のレコードを除去するために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $shoriId [L_ダウンロードログF].[処理ID]
     * @return int 削除行数
     */
    public function deleteDownloadLogTables(string $shoriId): int
    {
        $dao = new LDownloadLogDao($this->info);
        return $dao->deleteDownloadLogAndCriteria($shoriId);
    }
    //endregion

    //region waitDownloadメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_ダウンロードログF].[処理ｽﾃｰﾀｽ] の取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $shoriId 処理ID
     * @return string [L_ダウンロードログF].[処理ｽﾃｰﾀｽ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDownloadStatus($shoriId): string
    {
        $dao = new LDownloadLogDao($this->info);
        return $dao->selectDownloadStatus($shoriId);
    }

    /**
     * [L_ダウンロードログF].[処理ｽﾃｰﾀｽ]が100未満だった場合に、999(異常終了)に更新する処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * ダウンロード用のバッチ起動処理で起動エラーが発生した際に、処理中のレコードを異常終了にするために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $shoriId [L_ダウンロードログF].[処理ID]
     * @return int 更新行数
     */
    public function updateDownloadLogStatus_ProcessingToFailed($shoriId): int
    {
        $dao = new LDownloadLogDao($this->info);
        return $dao->updateDownloadLogStatus_ProcessingToFailed($shoriId);
    }
    //endregion

    //region uploadFileメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_アップロードログF] への登録処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $targetFileName 処理対象ファイル名
     * @param string $targetFilePath 処理対象のファイルパス
     * @return string [L_アップロードログF].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertUploadLog(string $targetFileName, string $targetFilePath): string
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [L_アップロードログF]
([実行日時]
,[ProgramId]
,[実行ユーザID]
,[ログオン利用者区分]
,[作業ユーザ企業CD]
,[作業ユーザ店舗CD]
,[ファイル名]
,[処理対象ファイルパス]
)
VALUES
(replace(CONVERT(varchar, getdate(), 121), '-', '/')
,:programId
,:logonUserId
,:logonUserType
,:kigyoCode
,:tenpoCode
,CONVERT(varchar(200), :targetFileName)
,:targetFilePath
)
SQL;
        $aspitSession = $this->getAspitSession();
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('programId', $this->programId);
        $stmt->bindStrValue('logonUserId', $aspitSession->logonUserId());
        $stmt->bindStrValue('logonUserType', $aspitSession->logonUserType());
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        $stmt->bindIntValue('tenpoCode', $aspitSession->workBrcCode());
        $stmt->bindStrValue('targetFileName', $targetFileName);
        $stmt->bindStrValue('targetFilePath', $targetFilePath);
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
     * [L_アップロードログF].[処理ｽﾃｰﾀｽ]を異常終了に更新する処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $shoriId [L_アップロードログF].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateUploadLogStatusFailed(string $shoriId)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [L_アップロードログF] SET
 [処理ｽﾃｰﾀｽ] = 999
 WHERE [処理ID] = :shoriId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('shoriId', $shoriId);
        //UPDATE実行
        $stmt->executeSql();
    }
    //endregion

    //region waitUploadメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_アップロードログF].[処理ｽﾃｰﾀｽ] の取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $shoriId 処理ID
     * @return string [L_アップロードログF].[処理ｽﾃｰﾀｽ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectUploadLogStatus($shoriId)
    {
        //SQL構築
        $sql = 'SELECT [処理ｽﾃｰﾀｽ] FROM [L_アップロードログF] WITH(NOLOCK) WHERE [処理ID] = :shoriId';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        //単一項目取得用
        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return LStatusCode::NG;
        }
    }

    /**
     * [L_アップロードログF].[処理ｽﾃｰﾀｽ]が100未満だった場合に、999(異常終了)に更新する処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * アップロード用のバッチ起動処理で起動エラーが発生した際に、処理中のレコードを異常終了にするために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $shoriId [L_アップロードログF].[処理ID]
     * @return int 更新行数
     */
    public function updateUploadLogStatus_ProcessingToFailed($shoriId)
    {
        try {
            //SQL構築
            $sql = <<<SQL
UPDATE [L_アップロードログF] SET
 [処理ｽﾃｰﾀｽ] = 999
 WHERE [処理ID] = :shoriId
   AND [処理ｽﾃｰﾀｽ] < 100
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('shoriId', $shoriId);
            //DELETE実行
            return $stmt->executeSql();
        } catch (AspitDatabaseException $ignore) {
            return 0;
        }
    }
    //endregion

    //region loadHistoryLayerメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_警告者一覧_履歴ログ] の取得処理。
     *
     * @return array [L_警告者一覧_履歴ログ]の２次元配列
     */
    public function selectWarningListLog(): array
    {
        $array = array(
            array(
                "処理ID"      => 1,
                "作成日時"      => "2019/12/04 09:00:00",
                "AspitID"   => "aspitId",
                "ProgramId" => "TBR250",
                "実行ユーザID"   => "userId",
                "起動元"       => 0,
                "ComType"   => 3,
                "WkComType" => 3,
                "WkComCD"   => "8243",
                "WkBrcCD"   => "100",
                "処理ステータス"   => "100",
                "処理ステータス名称" => "正常終了",
                "ファイル名称"    => "Dummy.pdf",
                "保存先ファイルパス" => "\\aspitfsdev2012\AspFileBackup_Kaihatsu\temprdf\Dummy.pdf",
                "実行区分"      => "1",
                "検索企業CD"    => 8243,
                "検索店舗CD"    => 1,
                "検索社員CD"    => 1,
            ),
            array(
                "処理ID"      => 2,
                "作成日時"      => "2019/12/04 09:00:00",
                "AspitID"   => "aspitId",
                "ProgramId" => "TBR250",
                "実行ユーザID"   => "userId",
                "起動元"       => 0,
                "ComType"   => 3,
                "WkComType" => 3,
                "WkComCD"   => "8243",
                "WkBrcCD"   => "100",
                "処理ステータス"   => "99",
                "処理ステータス名称" => "エラー",
                "ファイル名称"    => "fileName",
                "保存先ファイルパス" => "filePath",
                "実行区分"      => "1",
                "検索企業CD"    => 8243,
                "検索店舗CD"    => 1,
                "検索社員CD"    => 1,
            ),
        );
        return $array;
    }

    /**
     * [L_出力履歴ログ_検索条件F] の取得処理。
     *
     * @return array [L_出力履歴ログ_検索条件F]の２次元配列
     */
    public function selectWarningListLogCondition(): array
    {
        //TODO:最終的にはテーブルから取得するようにする
        $searchCriteriaList =
            [
                [
                    "処理ID"      => 1,
                    "ProgramId" => $this->programId,
                    "表示順"       => "1",
                    "検索条件名"     => "検索条件",
                    "検索条件値"     => "対象日付指定",
                    "作成日時"      => "2020/01/01 09:00:00",
                ],
                [
                    "処理ID"      => 1,
                    "ProgramId" => $this->programId,
                    "表示順"       => "2",
                    "検索条件名"     => "表示区分",
                    "検索条件値"     => "シフト",
                    "作成日時"      => "2020/01/01 09:00:00",
                ],
                [
                    "処理ID"      => 1,
                    "ProgramId" => $this->programId,
                    "表示順"       => "3",
                    "検索条件名"     => "対象期間",
                    "検索条件値"     => "2020年01月01日",
                    "作成日時"      => "2020/01/01 09:00:00",
                ],
                [
                    "処理ID"      => 1,
                    "ProgramId" => $this->programId,
                    "表示順"       => "4",
                    "検索条件名"     => "企業名",
                    "検索条件値"     => "テスト企業",
                    "作成日時"      => "2020/01/01 09:00:00",
                ],
                [
                    "処理ID"      => 1,
                    "ProgramId" => $this->programId,
                    "表示順"       => "5",
                    "検索条件名"     => "店舗名",
                    "検索条件値"     => "テスト本部",
                    "作成日時"      => "2020/01/01 09:00:00",
                ],
                [
                    "処理ID"      => 1,
                    "ProgramId" => $this->programId,
                    "表示順"       => "6",
                    "検索条件名"     => "従業員区分",
                    "検索条件値"     => "社員",
                    "作成日時"      => "2020/01/01 09:00:00",
                ],
                [
                    "処理ID"      => 1,
                    "ProgramId" => $this->programId,
                    "表示順"       => "7",
                    "検索条件名"     => "従業員",
                    "検索条件値"     => "田中",
                    "作成日時"      => "2020/01/01 09:00:00",
                ],
                [
                    "処理ID"      => 1,
                    "ProgramId" => $this->programId,
                    "表示順"       => "8",
                    "検索条件名"     => "表示順",
                    "検索条件値"     => "従業員順",
                    "作成日時"      => "2020/01/01 09:00:00",
                ],
                [
                    "処理ID"      => 1,
                    "ProgramId" => $this->programId,
                    "表示順"       => "9",
                    "検索条件名"     => "超過時間表示",
                    "検索条件値"     => "１０進法表示",
                    "作成日時"      => "2020/01/01 09:00:00",
                ],
                [
                    "処理ID"      => 1,
                    "ProgramId" => $this->programId,
                    "表示順"       => "10",
                    "検索条件名"     => "警告表示条件",
                    "検索条件値"     => "全て",
                    "作成日時"      => "2020/01/01 09:00:00",
                ],
                [
                    "処理ID"      => 2,
                    "ProgramId" => $this->programId,
                    "表示順"       => "1",
                    "検索条件名"     => "検索条件",
                    "検索条件値"     => "対象月度指定",
                    "作成日時"      => "2020/01/01 09:00:00",
                ],
                [
                    "処理ID"      => 2,
                    "ProgramId" => $this->programId,
                    "表示順"       => "2",
                    "検索条件名"     => "表示区分",
                    "検索条件値"     => "勤怠",
                    "作成日時"      => "2020/01/01 09:00:00",
                ],
                [
                    "処理ID"      => 2,
                    "ProgramId" => $this->programId,
                    "表示順"       => "3",
                    "検索条件名"     => "対象期間",
                    "検索条件値"     => "2020年1月度",
                    "作成日時"      => "2020/01/01 09:00:00",
                ],
                [
                    "処理ID"      => 2,
                    "ProgramId" => $this->programId,
                    "表示順"       => "4",
                    "検索条件名"     => "企業名",
                    "検索条件値"     => "全ての企業",
                    "作成日時"      => "2020/01/01 09:00:00",
                ],
                [
                    "処理ID"      => 2,
                    "ProgramId" => $this->programId,
                    "表示順"       => "5",
                    "検索条件名"     => "店舗名",
                    "検索条件値"     => "全ての店舗",
                    "作成日時"      => "2020/01/01 09:00:00",
                ],
                [
                    "処理ID"      => 2,
                    "ProgramId" => $this->programId,
                    "表示順"       => "6",
                    "検索条件名"     => "従業員区分",
                    "検索条件値"     => "PA",
                    "作成日時"      => "2020/01/01 09:00:00",
                ],
                [
                    "処理ID"      => 2,
                    "ProgramId" => $this->programId,
                    "表示順"       => "7",
                    "検索条件名"     => "従業員",
                    "検索条件値"     => "指定なし",
                    "作成日時"      => "2020/01/01 09:00:00",
                ],
                [
                    "処理ID"      => 2,
                    "ProgramId" => $this->programId,
                    "表示順"       => "8",
                    "検索条件名"     => "表示順",
                    "検索条件値"     => "対象期間順",
                    "作成日時"      => "2020/01/01 09:00:00",
                ],
                [
                    "処理ID"      => 2,
                    "ProgramId" => $this->programId,
                    "表示順"       => "9",
                    "検索条件名"     => "超過時間表示",
                    "検索条件値"     => "６０進法表示",
                    "作成日時"      => "2020/01/01 09:00:00",
                ],
                [
                    "処理ID"      => 2,
                    "ProgramId" => $this->programId,
                    "表示順"       => "10",
                    "検索条件名"     => "警告表示条件",
                    "検索条件値"     => "絞り込み有（１日の労働時間が法令上限超過）",
                    "作成日時"      => "2020/01/01 09:00:00",
                ],
            ];
        return $searchCriteriaList;
    }

    /**
     * [L_ダウンロードログF] の取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $fcmode   FCMode
     * @param int    $keepDays 表示日数
     * @return array [L_ダウンロードログF]の２次元配列
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDownloadLog(string $fcmode, int $keepDays): array
    {
        $dao = new LDownloadLogDao($this->info);
        return $dao->selectListOfDownloadLog($fcmode, $this->programId, $keepDays);
    }

    /**
     * [L_ダウンロード検索条件F] の取得処理（ダウンロード実行履歴の検索条件の取得）。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $fcmode   FCMode
     * @param int    $keepDays 表示日数
     * @return array ３次元配列（ [ 処理ID =>[L_ダウンロード検索条件F]の２次元配列 ] という構造）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDownloadCriteria(string $fcmode, int $keepDays): array
    {
        $dao = new LDownloadLogDao($this->info);
        return $dao->selectListOfDownloadCriteria($fcmode, $this->programId, $keepDays);
    }

    /**
     * [L_アップロードログF] の取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param int $limitCount 抽出件数
     * @return array [L_アップロードログF]の２次元配列
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectUploadHistory(int $limitCount): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT TOP 100
 [処理ID]
,[実行日時]
,[実行ユーザID]
,[処理ｽﾃｰﾀｽ]
,[対象件数]
,[処理件数]
,[エラー件数]
,[ファイル名]
,[処理対象ファイルパス]
,[バックアップファイルパス]
,[エラーファイルパス]
 FROM [L_アップロードログF] AS ログ WITH(NOLOCK)
 WHERE ログ.[ProgramId] = :programId
 AND ログ.[作業ユーザ企業CD] = :kigyoCode
 AND ログ.[ログオン利用者区分] = :logonUserType
 ORDER BY ログ.[実行日時] DESC
SQL;
        $aspitSession = $this->getAspitSession();
        $sql = str_replace('TOP 100', "TOP {$limitCount}", $sql);
        if ($aspitSession->logonUserType() === UserType::ASPIT) {
            //管理者ユーザは一般ユーザの履歴を参照可能
            $sql = str_replace('AND ログ.[ログオン利用者区分] = :logonUserType', '', $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('programId', $this->programId);
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        if ($aspitSession->logonUserType() !== UserType::ASPIT) {
            $stmt->bindIntValue('logonUserType', $aspitSession->logonUserType());
        }
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * [L_ダウンロードログF] の取得処理（ダウンロードファイルパスの取得）。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $shoriId   処理ID
     * @param string $fcmode    FCMode
     * @param string $programId プログラムID
     * @return array [ダウンロード指定用のファイル名, ダウンロードさせるファイルのパス]
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコード無し時
     */
    public function selectDownloadFileInfo(string $shoriId, string $fcmode, string $programId): array
    {
        $dao = new LDownloadLogDao($this->info);
        return $dao->selectDownloadFilePaths($shoriId, $fcmode, $programId);
    }

    /**
     * [L_アップロードログF] の取得処理（ダウンロードファイルパスの取得）。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $shoriId 処理ID
     * @return array [ダウンロード指定用のファイル名, ダウンロードさせるファイルのパス]
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコード無し時
     */
    public function selectUploadFileInfo(string $shoriId): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 ログ.[ファイル名]
,ログ.[バックアップファイルパス]
 FROM [L_アップロードログF] AS ログ WITH(NOLOCK)
 WHERE ログ.[処理ID] = :shoriId
 AND ログ.[ProgramId] = :programId
 AND ログ.[作業ユーザ企業CD] = :kigyoCode
SQL;
        $aspitSession = $this->getAspitSession();

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        $stmt->bindStrValue('programId', $this->programId);
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        //１次元配列取得用
        $fileInfo = $stmt->selectFirstRow();
        $fileName = $fileInfo['ファイル名'];
        $filePath = $fileInfo['バックアップファイルパス'];
        return [$fileName, $filePath];
    }

    /**
     * [L_アップロードログF] の取得処理（エラーファイルパスの取得）。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $shoriId 処理ID
     * @return array [ダウンロード指定用のファイル名, ダウンロードさせるファイルのパス]
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコード無し時
     */
    public function selectUploadErrorFileInfo(string $shoriId): array
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT
 ログ.[ファイル名]
,ログ.[エラーファイルパス]
 FROM [L_アップロードログF] AS ログ WITH(NOLOCK)
 WHERE ログ.[処理ID] = :shoriId
 AND ログ.[ProgramId] = :programId
 AND ログ.[作業ユーザ企業CD] = :kigyoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        //１次元配列取得用
        $fileInfo = $stmt->selectFirstRow();
        $fileName = 'err_' . $fileInfo['ファイル名'];
        $filePath = $fileInfo['エラーファイルパス'];
        return [$fileName, $filePath];
    }

    //endregion

    use GetsudoTrait;
}
