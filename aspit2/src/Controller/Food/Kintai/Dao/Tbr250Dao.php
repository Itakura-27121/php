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
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\Food\Kintai\KintaiMaster;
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
        $sql = <<<SQL
SELECT *
FROM [M_警告チェック設定] AS 警告チェック設定 WITH(NOLOCK)
INNER JOIN (SELECT 0 AS 企業CD, 0 AS 店舗CD, 0 AS 店舗区分, '' AS 店舗名称, 0 AS ソート用企業) AS 抽出店舗
ON 警告チェック設定.[企業CD] = 抽出店舗.[企業CD]
WHERE 警告チェック設定.[警告フラグ] = 1
SQL;
        //抽出店舗　置換処理
        $search = 'SELECT 0 AS 企業CD, 0 AS 店舗CD, 0 AS 店舗区分, \'\' AS 店舗名称, 0 AS ソート用企業';
        $replace = $this->getSelectedTenpoSubQuery($fcMode, TenpoKubun::ALL, $baseDate, 'prefix');
        $sql = str_replace($search, $replace, $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $this->bindSelectedTenpoValue($stmt, $fcMode, TenpoKubun::ALL, $baseDate, 'prefix');
        return $stmt->selectExistData();
    }

    /**
     * 表示する警告内容リスト（警告カテゴリリスト）取得処理
     *
     * @param string $fcMode FCモード
     * @return array 警告カテゴリリスト
     *               [カテゴリCD =>
     *                  [
     *                      'categoryCode' => カテゴリCD,
     *                      'categoryName' => カテゴリ名称,
     *                      'warningList' => [警告CD => 警告内容],
     *                  ]
     *               ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectOutputWarningList_forIndex(string $fcMode)
    {
        if ($fcMode === FcMode::NORMAL) {
            $aspitSession = $this->getAspitSession();
            if ($aspitSession->workUserType() === UserType::TENPO) {
                //店舗ユーザ
                return $this->selectCategoryWarningList($aspitSession->workComCode(), $aspitSession->workBrcCode());
            } else {
                //企業本部NORMAL
                return $this->selectCategoryWarningList($aspitSession->workComCode());
            }
        } else {
            return $this->selectCategoryWarningList();
        }
    }

    /**
     * 警告カテゴリリスト取得処理
     *
     * @param string $kigyoCode 企業CD
     * @param string $tenpoCode 店舗CD
     * @return array 警告カテゴリリスト
     *                          [カテゴリCD => [
     *                          'categoryCode' => カテゴリCD,
     *                          'categoryName' => カテゴリ名称,
     *                          'warningList' => [警告CD => 警告内容],
     *                          ]
     *                          ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectCategoryWarningList(string $kigyoCode = '0', string $tenpoCode = '0'): array
    {
        //カテゴリリストを取得して、カテゴリ警告リストを構築
        $list = $this->selectCategoryList();
        $categoryWarningList = array_reduce($list, function ($carry, $categoryData) {
            $carry[$categoryData['categoryCode']] = $categoryData + ['warningList' => []];
            return $carry;
        }, []);

        if ($kigyoCode > '0') {
            //警告情報リスト（１か月の時間外労働時間警告を除く）を取得して、カテゴリ警告リストに警告情報を追加
            $list = $this->selectWarningList_normal($kigyoCode, $tenpoCode);
            $categoryWarningList = array_reduce($list, function ($carry, $warningData) {
                $carry[$warningData['categoryCode']]['warningList'] += [$warningData['警告CD'] => $warningData['警告内容']];
                return $carry;
            }, $categoryWarningList);

            $list = $this->selectWarningList_category15($kigyoCode, $tenpoCode);
            $categoryWarningList = array_reduce($list, function ($carry, $warning15Data) {
                $carry[15]['warningList'] += [$warning15Data['企業CD'] . '_' . $warning15Data['変形詳細ﾊﾟﾀｰﾝCD'] . '_' . $warning15Data['警告CD'] => $warning15Data['警告内容']];
                return $carry;
            }, $categoryWarningList);
        }

        return $categoryWarningList;
    }

    /**
     * 警告カテゴリリストの取得処理
     *
     * @return array 警告カテゴリリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectCategoryList(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [カテゴリCD] AS categoryCode
,[カテゴリ名称] + CASE WHEN [法令フラグ] = 1 THEN N'【法令】' ELSE '' END AS categoryName
 FROM [MNT_警告カテゴリマスタ] WITH(NOLOCK)
 ORDER BY
 [表示順]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * 警告情報リスト（１か月の時間外労働時間警告を除く）の取得処理
     *
     * @param string $kigyoCode 企業CD
     * @param string $tenpoCode 店舗CD
     * @return array 警告情報リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectWarningList_normal(string $kigyoCode, string $tenpoCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [MNT_警告マスタ].[カテゴリCD] AS categoryCode
,[MNT_警告マスタ].[警告CD]
,[MNT_警告マスタ].[警告内容]
 FROM [MNT_警告マスタ] WITH(NOLOCK)
 INNER JOIN [MNT_警告カテゴリマスタ] WITH(NOLOCK)
    ON [MNT_警告カテゴリマスタ].[カテゴリCD] = [MNT_警告マスタ].[カテゴリCD]
 WHERE [MNT_警告マスタ].[カテゴリCD] <> 15
   AND [MNT_警告カテゴリマスタ].[法令フラグ] = 1
   AND EXISTS
(SELECT * FROM [M_店舗] WITH(NOLOCK)
   LEFT JOIN [M_企業修正] AS FC判定用企業修正 WITH(NOLOCK)
     ON FC判定用企業修正.[企業CD] = [M_店舗].[FCｵｰﾅｰ企業CD]
    AND FC判定用企業修正.[ＦＣ店舗設定] = 1
   LEFT JOIN [M_警告チェック設定] WITH(NOLOCK)
     ON [M_警告チェック設定].[企業CD] = ISNULL(FC判定用企業修正.[企業CD], [M_店舗].[企業CD])
    AND [M_警告チェック設定].[識別区分] = 0
  WHERE [M_店舗].[企業CD] = :kigyoCode_1
    AND [M_店舗].[店舗CD] = :tenpoCode_1
    AND [M_警告チェック設定].[警告識別CD] = [MNT_警告マスタ].[カテゴリCD]
    AND [M_警告チェック設定].[警告フラグ] = 1
)

UNION ALL

SELECT
 [MNT_警告マスタ].[カテゴリCD] AS categoryCode
,[MNT_警告マスタ].[警告CD]
,[MNT_警告マスタ].[警告内容]
 FROM [MNT_警告マスタ] WITH(NOLOCK)
 INNER JOIN [MNT_警告カテゴリマスタ] WITH(NOLOCK)
    ON [MNT_警告カテゴリマスタ].[カテゴリCD] = [MNT_警告マスタ].[カテゴリCD]
 WHERE [MNT_警告マスタ].[カテゴリCD] <> 15
   AND [MNT_警告カテゴリマスタ].[法令フラグ] = 0
   AND EXISTS
(SELECT * FROM [M_店舗] WITH(NOLOCK)
   LEFT JOIN [M_企業修正] AS FC判定用企業修正 WITH(NOLOCK)
     ON FC判定用企業修正.[企業CD] = [M_店舗].[FCｵｰﾅｰ企業CD]
    AND FC判定用企業修正.[ＦＣ店舗設定] = 1
   LEFT JOIN [M_警告チェック設定] WITH(NOLOCK)
     ON [M_警告チェック設定].[企業CD] = ISNULL(FC判定用企業修正.[企業CD], [M_店舗].[企業CD])
    AND [M_警告チェック設定].[識別区分] = 1
  WHERE [M_店舗].[企業CD] = :kigyoCode_2
    AND [M_店舗].[店舗CD] = :tenpoCode_2
    AND [M_警告チェック設定].[警告識別CD] = [MNT_警告マスタ].[警告CD]
    AND [M_警告チェック設定].[警告フラグ] = 1
)
 ORDER BY
 categoryCode
,警告CD
SQL;
        if ($tenpoCode > '0') {
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
            $stmt->bindIntValue('kigyoCode_2', $kigyoCode);
            $stmt->bindIntValue('tenpoCode_1', $tenpoCode);
            $stmt->bindIntValue('tenpoCode_2', $tenpoCode);
        } else {
            $sql = str_replace('AND [M_店舗].[店舗CD] = :tenpoCode_1', '', $sql);
            $sql = str_replace('AND [M_店舗].[店舗CD] = :tenpoCode_2', '', $sql);
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
            $stmt->bindIntValue('kigyoCode_2', $kigyoCode);
        }
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * １か月の時間外労働時間警告の警告情報リストの取得処理
     *
     * @param string $kigyoCode 企業CD
     * @param string $tenpoCode 店舗CD
     * @return array 警告情報リスト
     * @throws AspitDatabaseException
     */
    private function selectWarningList_category15(string $kigyoCode, string $tenpoCode): array
    {
        //SQL構築
        $sql = <<<SQL

SELECT DISTINCT
 [M_企業変形詳細ﾊﾟﾀｰﾝ].[企業CD]
,[M_企業変形詳細ﾊﾟﾀｰﾝ].[変形詳細ﾊﾟﾀｰﾝCD]
,[MNT_警告マスタ].[警告CD]
,CASE [MNT_警告マスタ].[警告CD]
 WHEN 52
 THEN N'1日目～' + CASE WHEN [M_企業変形詳細ﾊﾟﾀｰﾝ].[勤怠_１か月残業時間_設定1日数] = 99 THEN N'月度末' ELSE CONVERT(varchar, [M_企業変形詳細ﾊﾟﾀｰﾝ].[勤怠_１か月残業時間_設定1日数]) + N'日目' END + N'の時間外労働時間が設定時間超過（' + [M_企業変形詳細ﾊﾟﾀｰﾝ].[変形詳細ﾊﾟﾀｰﾝ名称] + N'・設定1）'
 WHEN 53
 THEN N'1日目～' + CASE WHEN [M_企業変形詳細ﾊﾟﾀｰﾝ].[勤怠_１か月残業時間_設定2日数] = 99 THEN N'月度末' ELSE CONVERT(varchar, [M_企業変形詳細ﾊﾟﾀｰﾝ].[勤怠_１か月残業時間_設定2日数]) + N'日目' END + N'の時間外労働時間が設定時間超過（' + [M_企業変形詳細ﾊﾟﾀｰﾝ].[変形詳細ﾊﾟﾀｰﾝ名称] + N'・設定2）'
 WHEN 54
 THEN N'1日目～' + CASE WHEN [M_企業変形詳細ﾊﾟﾀｰﾝ].[勤怠_１か月残業時間_設定3日数] = 99 THEN N'月度末' ELSE CONVERT(varchar, [M_企業変形詳細ﾊﾟﾀｰﾝ].[勤怠_１か月残業時間_設定3日数]) + N'日目' END + N'の時間外労働時間が設定時間超過（' + [M_企業変形詳細ﾊﾟﾀｰﾝ].[変形詳細ﾊﾟﾀｰﾝ名称] + N'・設定3）'
 WHEN 54
 THEN N'1日目～' + CASE WHEN [M_企業変形詳細ﾊﾟﾀｰﾝ].[勤怠_１か月残業時間_設定4日数] = 99 THEN N'月度末' ELSE CONVERT(varchar, [M_企業変形詳細ﾊﾟﾀｰﾝ].[勤怠_１か月残業時間_設定4日数]) + N'日目' END + N'の時間外労働時間が設定時間超過（' + [M_企業変形詳細ﾊﾟﾀｰﾝ].[変形詳細ﾊﾟﾀｰﾝ名称] + N'・設定4）'
 END AS 警告内容
 FROM [M_店舗] WITH(NOLOCK)
 LEFT JOIN [M_企業修正] AS FC判定用企業修正 WITH(NOLOCK)
 ON FC判定用企業修正.[企業CD] = [M_店舗].[FCｵｰﾅｰ企業CD]
 AND FC判定用企業修正.[ＦＣ店舗設定] = 1
 LEFT JOIN [M_企業変形詳細ﾊﾟﾀｰﾝ選択] AS パターン選択_店舗 WITH(NOLOCK)
 ON パターン選択_店舗.[企業CD] = [M_店舗].[企業CD]
 AND パターン選択_店舗.[業態CD] = 0
 AND パターン選択_店舗.[店舗CD] = [M_店舗].[店舗CD]
 AND パターン選択_店舗.[設定企業CD] = ISNULL(FC判定用企業修正.[企業CD], [M_店舗].[企業CD])
 LEFT JOIN [M_企業変形詳細ﾊﾟﾀｰﾝ選択] AS パターン選択_業態 WITH(NOLOCK)
 ON パターン選択_業態.[企業CD] = [M_店舗].[企業CD]
 AND パターン選択_業態.[業態CD] = [M_店舗].[業態CD]
 AND パターン選択_業態.[店舗CD] = 0
 AND パターン選択_業態.[設定企業CD] = ISNULL(FC判定用企業修正.[企業CD], [M_店舗].[企業CD])
 LEFT JOIN [M_企業変形詳細ﾊﾟﾀｰﾝ] WITH(NOLOCK)
 ON [M_企業変形詳細ﾊﾟﾀｰﾝ].[企業CD] = ISNULL(FC判定用企業修正.[企業CD], [M_店舗].[企業CD])
 AND [M_企業変形詳細ﾊﾟﾀｰﾝ].[変形詳細ﾊﾟﾀｰﾝCD] = ISNULL(パターン選択_店舗.[変形詳細ﾊﾟﾀｰﾝCD], ISNULL(パターン選択_業態.[変形詳細ﾊﾟﾀｰﾝCD], 0))
 CROSS JOIN [MNT_警告マスタ] WITH(NOLOCK)
 WHERE [M_店舗].[企業CD] = :kigyoCode
 AND [M_店舗].[店舗CD] = :tenpoCode
 AND [MNT_警告マスタ].[カテゴリCD] = 15
 AND EXISTS
(SELECT * FROM [M_警告チェック設定] WITH(NOLOCK)
 WHERE [M_警告チェック設定].[企業CD] = ISNULL(FC判定用企業修正.[企業CD], [M_店舗].[企業CD])
 AND [M_警告チェック設定].[識別区分] = 1
 AND [M_警告チェック設定].[警告識別CD] = [MNT_警告マスタ].[警告CD]
 AND [M_警告チェック設定].[警告フラグ] = 1
 AND CASE [MNT_警告マスタ].[警告CD]
 WHEN 52
 THEN [M_企業変形詳細ﾊﾟﾀｰﾝ].[勤怠_１か月残業時間_設定1日数]
 WHEN 53
 THEN [M_企業変形詳細ﾊﾟﾀｰﾝ].[勤怠_１か月残業時間_設定2日数]
 WHEN 54
 THEN [M_企業変形詳細ﾊﾟﾀｰﾝ].[勤怠_１か月残業時間_設定3日数]
 WHEN 54
 THEN [M_企業変形詳細ﾊﾟﾀｰﾝ].[勤怠_１か月残業時間_設定4日数]
 END > 0
)
 ORDER BY
 [M_企業変形詳細ﾊﾟﾀｰﾝ].[企業CD]
,[M_企業変形詳細ﾊﾟﾀｰﾝ].[変形詳細ﾊﾟﾀｰﾝCD]
,[MNT_警告マスタ].[警告CD]
SQL;
        if ($tenpoCode > '0') {
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $kigyoCode);
            $stmt->bindIntValue('tenpoCode', $tenpoCode);
        } else {
            $sql = str_replace('AND [M_店舗].[店舗CD] = :tenpoCode', '', $sql);
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $kigyoCode);
        }
        //複数項目取得
        return $stmt->selectArrayData();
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

    //endregion

    //region loadMeisaiメソッド用処理

    /**
     * 明細表示データ取得処理。
     *
     * @param string $createDateTime 作成日時
     * @param string $pageNumber     ページ番号（0の場合:指定なし）
     * @param string $pageKey        改ページキー（0の場合:指定なし）
     * @param string $employeeCode   社員CD（0の場合:指定なし）
     * @param array  $criteria       検索条件
     * @return array 明細表示データ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSearchMeisai(string $createDateTime, string $pageNumber, string $pageKey, string $employeeCode, array $criteria): array
    {
        //SQL構築(件数取得)
        $sql = <<<SQL
SELECT
 SVB_警告者一覧.[企業CD]
,SVB_警告者一覧.[企業L名称]
,SVB_警告者一覧.[店舗CD]
,SVB_警告者一覧.[改ページキー]
,SVB_警告者一覧.[画面表示用_ページ番号]
,SVB_警告者一覧.[画面表示用_総ページ数]
,SVB_警告者一覧.[表示区分]
,SVB_警告者一覧.[表示区分名称]
,SVB_警告者一覧.[社員CD]
,SVB_警告者一覧.[表示用社員CD]
,SVB_警告者一覧.[従業員区分]
,SVB_警告者一覧.[従業員区分名称]
,SVB_警告者一覧.[氏名]
,SVB_警告者一覧.[年月日]
,SVB_警告者一覧.[警告CD]
,SVB_警告者一覧.[警告内容]
,SVB_警告者一覧.[警告内容_設定時間]
,SVB_警告者一覧.[警告内容_超過時間]
,SVB_警告者一覧.[対象期間]
,SVB_警告者一覧.[警告表示条件]
,企業マスタ.[企業略称]
FROM [SVB_警告者一覧_勤怠実績] AS SVB_警告者一覧 WITH(NOLOCK)
LEFT JOIN [M_企業] AS 企業マスタ ON SVB_警告者一覧.企業CD = 企業マスタ.企業CD
WHERE [作成日時] = :createDateTime
AND [AspitID] = :aspitId
SQL;
        if ($pageNumber > 0) {
            $sql .= ' AND [画面表示用_ページ番号] = :pageNumber';
        }
        if ($pageKey > 0) {
            $sql .= ' AND [改ページキー] = :pageKey';
        }
        if ($employeeCode > 0) {
            $sql .= ' AND [社員CD] = :employeeCode';
        }
        if ($criteria['displayOrder'] === Tbr250Controller::DISPLAY_ORDER_EMPLOYEE) {
            //表示順：従業員順
            $sql .= ' ORDER BY [画面表示用_ページ番号], [従業員区分], [表示用社員CD], [年月日], [警告CD]';
        } else {
            //表示順：対象期間順
            $sql .= ' ORDER BY [画面表示用_ページ番号], [年月日], [従業員区分], [表示用社員CD], [警告CD]';
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        if ($pageNumber > 0) {
            $stmt->bindIntValue('pageNumber', $pageNumber);
        }
        if ($pageKey > 0) {
            $stmt->bindIntValue('pageKey', $pageKey);
        }
        if ($employeeCode > 0) {
            $stmt->bindIntValue('employeeCode', $employeeCode);
        }
        return $stmt->selectArrayData();
    }

    /**
     * 明細用店舗リストを取得する。
     *
     * @param string $createDateTime [SVB_警告者一覧_勤怠実績].[作成日時]
     * @return array [企業CD+店舗CD] => [店舗名称] の配列
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectTenpoInfoListMeisaiForm(string $createDateTime): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT DISTINCT
 [改ページキー]
,[店舗名称]
FROM [SVB_警告者一覧_勤怠実績] WITH(NOLOCK)
WHERE [作成日時] = :createDateTime
AND [AspitID] = :aspitId
ORDER BY [改ページキー]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        return $stmt->selectKeyValueData();
    }

    /**
     * 明細用従業員リストを取得する。
     *
     * @param string $createDateTime [SVB_警告者一覧_勤怠実績].[作成日時]
     * @param string $pageKey        改ページキー
     * @return array [社員CD] => [氏名] の配列
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectEmployeeInfoListMeisaiForm(string $createDateTime, string $pageKey): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT DISTINCT
 [社員CD]
,[氏名]
FROM [SVB_警告者一覧_勤怠実績] WITH(NOLOCK)
WHERE [作成日時] = :createDateTime
AND [AspitID] = :aspitId
AND [改ページキー] = :pageKey
ORDER BY [社員CD]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('pageKey', $pageKey);
        return $stmt->selectKeyValueData();
    }

    //endregion

    //region 履歴ログ、抽出条件登録処理
    /**
     * ログテーブル・ワークテーブルを登録して処理IDを取得。
     *
     * @param string $createDateTime 作成日時
     * @param string $fcMode         FCモード
     * @param array  $criteria       検索条件
     * @return string 処理ID
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertLogAndWork(string $createDateTime, string $fcMode, array $criteria): string
    {
        $this->logger->debug('Tbr250Dao->insertLogAndWork：[ログテーブル・ワークテーブルを登録して処理IDを取得');
        $shoriId = $this->insertWarningListLog($createDateTime, $fcMode, $criteria);
        switch ($criteria['hidExecuteKubun']) {
            case Tbr250Controller::EXECUTE_KUBUN_SEARCH:
                $this->insertWorkCriteria($createDateTime, $fcMode, $criteria);
                $this->insertWorkCriteriaWarning($createDateTime, $criteria);
                $this->insertWorkCriteriaMonthWarning($createDateTime, $criteria);
                break;
            case Tbr250Controller::EXECUTE_KUBUN_PREVIEW:
                $this->insertWorkCriteria($createDateTime, $fcMode, $criteria);
                $this->insertWorkCriteriaWarning($createDateTime, $criteria);
                $this->insertWorkCriteriaMonthWarning($createDateTime, $criteria);
                $this->insertWarningListLogConditionByCriteria($shoriId, $criteria);
                break;
            case Tbr250Controller::EXECUTE_KUBUN_ALL:
            case Tbr250Controller::EXECUTE_KUBUN_SELECTED:
                $this->insertWarningListLogConditionByCriteria($shoriId, $criteria);
                break;
        }
        return $shoriId;
    }

    /**
     * [L_警告者一覧_履歴ログ]登録処理。
     *
     * @param string $createDateTime 作成日時
     * @param string $fcMode         FCモード
     * @param array  $criteria       検索条件
     * @return string [L_警告者一覧_履歴ログ].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWarningListLog(string $createDateTime, string $fcMode, array $criteria): string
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
 [実行区分],
 [検索企業CD],
 [検索店舗CD],
 [検索表示用社員CD]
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
        if ($criteria['hidExecuteKubun'] === Tbr250Controller::EXECUTE_KUBUN_SELECTED) {
            if ($fcMode === FcMode::NORMAL) {
                $kigyoCode = $aspitSession->workComCode();
            } else {
                $kigyoCode = $criteria['meisaiKigyoCode'];
            }
            if ($aspitSession->workUserType() === UserType::TENPO) {
                $tenpoCode = $aspitSession->workBrcCode();
            } else {
                $tenpoCode = $criteria['meisaiTenpoCode'];
            }
            if ($criteria['displayOrder'] === Tbr250Controller::DISPLAY_ORDER_EMPLOYEE) {
                $shainCode = $criteria['meisaiEmployeeList'];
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
        $stmt->bindIntValue('executeKubun', $criteria['hidExecuteKubun']);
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
    private function insertWorkCriteria(string $createDateTime, string $fcMode, array $criteria): int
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
            'searchCriteria'                       => $criteria['searchCriteria'],
            'displayKubun'                         => $criteria['displayKubun'],
            'getsudo'                              => '',
            'dateFrom'                             => '',
            'dateTo'                               => '',
            'searchKigyoCode'                      => $criteria['kigyoCode'],
            'employeeKubun'                        => $criteria['employeeKubun'],
            'searchDisplayEmployeeCode'            => $criteria['employeeCode'],
            'displayOrder'                         => $criteria['displayOrder'],
            'overtimeWriteMethod'                  => $criteria['overtimeWriteMethod'],
            'warningCategoryInformation'           => $criteria['hidSelectedWarning'],
            'warningCategory15SpecificationMethod' => '',
        ];
        switch ($criteria['searchCriteria']) {
            case Tbr250Controller::SEARCH_CRITERIA_DATE:
                //日付指定時
                $optionCriteria['dateFrom'] = $criteria['targetDate'];
                break;
            case Tbr250Controller::SEARCH_CRITERIA_GETSUDO:
                //月度指定時
                list($shimeDay, $getsudoFlag) = $this->selectShimeDayAndGetsudoFlag($criteria['kigyoCode'], [$criteria['tenpoCode']], $criteria['employeeKubun']);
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
        //警告カテゴリ15の選択状況を取得
        $selectedValue = explode(',', $criteria['hidSelectedWarningCsv15']);
        if (in_array('0', $selectedValue)) {
            //「全て」選択時
            $optionCriteria['warningCategory15SpecificationMethod'] = '0';
        } elseif ($selectedValue === ['-1']) {
            //「未選択」のみ選択時
            $optionCriteria['warningCategory15SpecificationMethod'] = '-1';
        } else {
            $optionCriteria['warningCategory15SpecificationMethod'] = '1';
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
    private function insertWorkCriteriaWarning(string $createDateTime, array $criteria): int
    {
        //[カテゴリCD => 警告CDの配列]のリストを作成
        //[W_抽出条件_選択警告]に登録する警告カテゴリが増えた場合はここに追加する
        $warningCategoryList = [
            1  => explode(',', $criteria['hidSelectedWarningCsv1']),
            2  => explode(',', $criteria['hidSelectedWarningCsv2']),
            3  => explode(',', $criteria['hidSelectedWarningCsv3']),
            4  => explode(',', $criteria['hidSelectedWarningCsv4']),
            5  => explode(',', $criteria['hidSelectedWarningCsv5']),
            6  => explode(',', $criteria['hidSelectedWarningCsv6']),
            7  => explode(',', $criteria['hidSelectedWarningCsv7']),
            8  => explode(',', $criteria['hidSelectedWarningCsv8']),
            9  => explode(',', $criteria['hidSelectedWarningCsv9']),
            10 => explode(',', $criteria['hidSelectedWarningCsv10']),
            11 => explode(',', $criteria['hidSelectedWarningCsv11']),
            12 => explode(',', $criteria['hidSelectedWarningCsv12']),
            13 => explode(',', $criteria['hidSelectedWarningCsv13']),
            14 => explode(',', $criteria['hidSelectedWarningCsv14']),
        ];
        $aspitSession = $this->getAspitSession();
        $count = 0; //登録件数
        $categoryCode = 0;

        foreach ($warningCategoryList as $warningList) {
            $categoryCode++;

            if ($warningList && !in_array('0', $warningList)) {
                //「全て(0)」を含まない場合
                if ($warningList === [0 => '-1']) {
                    //「未選択(-1)」しか選択されてない場合はスルー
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
    private function insertWorkCriteriaMonthWarning(string $createDateTime, array $criteria): int
    {
        //選択警告リスト取得
        $warningList = explode(',', $criteria['hidSelectedWarningCsv15']);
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
                $stmt->bindIntValue('kigyoCode_' . $suffix, $criteria['kigyoCode']);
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
        $sql = <<<SQL
INSERT INTO [W_抽出条件_選択店舗]
([作成日時]
,[AspitID]
,[選択企業CD]
,[選択店舗CD]
)
SELECT
 :createDateTime
,:aspitId
,抽出店舗.[企業CD]
,抽出店舗.[店舗CD]
FROM (SELECT 0 AS 企業CD, 0 AS 店舗CD, 0 AS 店舗区分, '' AS 店舗名称, 0 AS ソート用企業) AS 抽出店舗
WHERE 1 = 1
SQL;
        //抽出店舗　置換処理
        $search = 'SELECT 0 AS 企業CD, 0 AS 店舗CD, 0 AS 店舗区分, \'\' AS 店舗名称, 0 AS ソート用企業';
        $replace = $this->getSelectedTenpoSubQuery($fcMode, TenpoKubun::ALL, $baseDate, 'prefix');
        $sql = str_replace($search, $replace, $sql);

        if ($criteria['kigyoCode'] !== '0') {
            //企業選択時（店舗選択時）
            $sql .= "  AND [企業CD] = :kigyoCode";
        }
        if ($criteria['tenpoCode'] !== '0') {
            //店舗選択時
            $sql .= "  AND [店舗CD] = :tenpoCode";
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $this->bindSelectedTenpoValue($stmt, $fcMode, TenpoKubun::ALL, $baseDate, 'prefix');
        if ($criteria['kigyoCode'] !== '0') {
            $stmt->bindIntValue('kigyoCode', $criteria['kigyoCode']);
        }
        if ($criteria['tenpoCode'] !== '0') {
            $stmt->bindIntValue('tenpoCode', $criteria['tenpoCode']);
        }
        //INSERT実行
        return $stmt->executeSql();
    }

    /**
     * [L_出力履歴ログ_検索条件F] 登録処理（データ作成）。
     *
     * @param string $shoriId  処理ID
     * @param array  $criteria 検索条件
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWarningListLogConditionByCriteria(string $shoriId, array $criteria)
    {
        $criteriaName = '検索条件';
        $criteriaValue = '';
        switch ($criteria['searchCriteria']) {
            case Tbr250Controller::SEARCH_CRITERIA_DATE:
                $criteriaValue = '対象日付指定';
                break;
            case Tbr250Controller::SEARCH_CRITERIA_GETSUDO:
                $criteriaValue = '対象月度指定';
                break;
            case Tbr250Controller::SEARCH_CRITERIA_FROM_TO:
                $criteriaValue = '範囲指定';
                break;
        }
        $this->insertWarningListLogCondition($shoriId, 1, $criteriaName, $criteriaValue);

        $criteriaName = '表示区分';
        $criteriaValue = '';
        switch ($criteria['displayKubun']) {
            case Tbr250Controller::DISPLAY_KUBUN_SHIFT:
                $criteriaValue = 'シフト';
                break;
            case Tbr250Controller::DISPLAY_KUBUN_KINTAI:
                $criteriaValue = '勤怠';
                break;
            case Tbr250Controller::DISPLAY_KUBUN_ERROR:
                $criteriaValue = 'エラー';
                break;
        }
        $this->insertWarningListLogCondition($shoriId, 2, $criteriaName, $criteriaValue);

        $criteriaName = '対象期間';
        $criteriaValue = '';
        switch ($criteria['searchCriteria']) {
            case Tbr250Controller::SEARCH_CRITERIA_DATE:
                $criteriaValue = $criteria['targetDate_Y'] . '年' . $criteria['targetDate_M'] . '月' . $criteria['targetDate_D'] . '日';
                break;
            case Tbr250Controller::SEARCH_CRITERIA_GETSUDO:
                $criteriaValue = $criteria['targetGetsudo_Y'] . '年' . $criteria['targetGetsudo_M'] . '月度';
                break;
            case Tbr250Controller::SEARCH_CRITERIA_FROM_TO:
                $criteriaValue = $criteria['targetDateFrom_Y'] . '年' . $criteria['targetDateFrom_M'] . '月' . $criteria['targetDateFrom_D'] . '日 ～ ';
                $criteriaValue .= $criteria['targetDateTo_Y'] . '年' . $criteria['targetDateTo_M'] . '月' . $criteria['targetDateTo_D'] . '日';
                break;
        }
        $this->insertWarningListLogCondition($shoriId, 3, $criteriaName, $criteriaValue);

        if (!empty($criteria['hidSelectedKigyoName'])) {
            $criteriaName = '企業名';
            $criteriaValue = $criteria['hidSelectedKigyoName'];
            $this->insertWarningListLogCondition($shoriId, 4, $criteriaName, $criteriaValue);
        }

        if (!empty($criteria['hidSelectedTenpoName'])) {
            $criteriaName = '店舗名';
            $criteriaValue = $criteria['hidSelectedTenpoName'];
            $this->insertWarningListLogCondition($shoriId, 5, $criteriaName, $criteriaValue);
        }

        $criteriaName = '従業員区分';
        $criteriaValue = '';
        switch ($criteria['employeeKubun']) {
            case Tbr250Controller::EMPLOYEE_KUBUN_SHAIN:
                $criteriaValue = '社員';
                break;
            case Tbr250Controller::EMPLOYEE_KUBUN_PA:
                $criteriaValue = 'PA';
                break;
            case Tbr250Controller::EMPLOYEE_KUBUN_ALL:
                $criteriaValue = '全員';
                break;
        }
        $this->insertWarningListLogCondition($shoriId, 6, $criteriaName, $criteriaValue);

        if (!empty($criteria['employeeCode'])) {
            $criteriaName = '従業員';
            $criteriaValue = $criteria['employeeCode'];
            $this->insertWarningListLogCondition($shoriId, 7, $criteriaName, $criteriaValue);
        }

        $criteriaName = '表示順';
        $criteriaValue = '';
        switch ($criteria['displayOrder']) {
            case Tbr250Controller::DISPLAY_ORDER_EMPLOYEE:
                $criteriaValue = '従業員順';
                break;
            case Tbr250Controller::DISPLAY_ORDER_TARGET_RANGE:
                $criteriaValue = '対象期間順';
                break;
        }
        $this->insertWarningListLogCondition($shoriId, 8, $criteriaName, $criteriaValue);

        $criteriaName = '超過時間表示';
        $criteriaValue = '';
        switch ($criteria['overtimeWriteMethod']) {
            case Tbr250Controller::OVERTIME_WRITE_METHOD_60:
                $criteriaValue = '６０進法表示';
                break;
            case Tbr250Controller::OVERTIME_WRITE_METHOD_10:
                $criteriaValue = '１０進法表示';
                break;
        }
        $this->insertWarningListLogCondition($shoriId, 9, $criteriaName, $criteriaValue);

        $criteriaName = '警告表示条件';
        $criteriaValue = $criteria['hidSelectedWarning'];
        $this->insertWarningListLogCondition($shoriId, 10, $criteriaName, $criteriaValue);
    }

    /**
     * [L_出力履歴ログ_検索条件F] 登録処理（SQL発行）。
     *
     * @param string $shoriId       処理ID
     * @param int    $displayOrder  表示順
     * @param string $criteriaName  検索条件名
     * @param string $criteriaValue 検索条件値
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWarningListLogCondition(string $shoriId, int $displayOrder, string $criteriaName, string $criteriaValue): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [L_出力履歴ログ_検索条件F] (
 [処理ID]
,[ProgramId]
,[表示順]
,[検索条件名]
,[検索条件値]
)
VALUES (
 :shoriId
,:programId
,:displayOrder
,:criteriaName
,:criteriaValue
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        $stmt->bindStrValue('programId', $this->programId);
        $stmt->bindIntValue('displayOrder', $displayOrder);
        $stmt->bindStrValue('criteriaName', $criteriaName);
        $stmt->bindStrValue('criteriaValue', $criteriaValue);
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
,[TMP_店舗別勤怠基本].[締日] AS 締日
,[TMP_店舗別勤怠基本].[月度ﾌﾗｸﾞ] AS 月度ﾌﾗｸﾞ
,:targetGetsudo_1 AS 月度
,dbo.fn_GetGetsudoHanni2(:targetGetsudo_2, [TMP_店舗別勤怠基本].[締日], [TMP_店舗別勤怠基本].[月度ﾌﾗｸﾞ]) AS 月度開始日月度終了日
 FROM [W_抽出条件_選択店舗] WITH(NOLOCK)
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
        if ($criteria['employeeKubun'] === Tbr250Controller::EMPLOYEE_KUBUN_PA) {
            //PAのみ検索時
            $sql = str_replace('[TMP_店舗別勤怠基本].[締日]', '[TMP_店舗別勤怠基本].[締日PA]', $sql);
            $sql = str_replace('[TMP_店舗別勤怠基本].[月度ﾌﾗｸﾞ]', '[TMP_店舗別勤怠基本].[月度ﾌﾗｸﾞPA]', $sql);
        }
        $targetGetsudo = $criteria['targetGetsudo_Y'] . '/' . str_pad($criteria['targetGetsudo_M'], 2, '0', STR_PAD_LEFT);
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

    //region TBP250バッチ起動処理で利用するメソッド

    /**
     * [L_警告者一覧_履歴ログ].[処理ステータス]取得処理。
     *
     * @param string $shoriId 処理ID
     * @return string 処理ステータス
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコードなし時
     */
    public function selectWarningListLog_shoriStatus(string $shoriId): string
    {
        //SQL構築(件数取得)
        $sql = <<<SQL
SELECT [処理ステータス]
FROM [L_警告者一覧_履歴ログ] WITH(NOLOCK)
WHERE [処理ID] = :shoriId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        return $stmt->selectFirstData();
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
     * [Z_バッチ実行SQL]へのCSVダウンロード用SQL登録処理。
     *
     * @param string $createDateTime 作成日時
     * @param array  $criteria       検索条件
     * @return string [Z_バッチ実行SQL].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertBatchSql_ForDownloadCSV(string $createDateTime, array $criteria): string
    {
        $stmt = $this->getStmt_selectForDownloadCSV($createDateTime, $criteria);
        $dao = new ZBatchSqlDao($this->info);
        return $dao->insertBatchSql($this->programId, $stmt);
    }

    /**
     * CSVダウンロード用SQLのステートメントを返却する。
     *
     * @param string $createDateTime 作成日時
     * @param array  $criteria       検索条件
     * @return AspitStatementForBatch ステートメント
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function getStmt_selectForDownloadCSV(string $createDateTime, array $criteria): AspitStatementForBatch
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [企業CD] AS 企業コード
,[企業L名称] AS 企業名称
,[表示用社員CD] AS 従業員コード
,[氏名]
,[年月日]
,[警告ｶﾃｺﾞﾘ名称] AS 警告カテゴリ
,[警告内容]
,[警告内容_設定時間] AS 設定時間
,[警告内容_超過時間] AS 超過時間
,[店舗CD] AS 店舗コード
,[店舗名称]
,[従業員区分]
,[従業員区分名称]
 FROM [SVB_警告者一覧_勤怠実績]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 ORDER BY
 [企業CD]
,[表示用社員CD]
,[年月日]
SQL;
        if ($criteria['displayOrder'] === Tbr250Controller::DISPLAY_ORDER_EMPLOYEE) {
            //表示順：従業員順
            $sql .= ' ORDER BY [画面表示用_ページ番号], [従業員区分], [表示用社員CD], [年月日], [警告CD]';
        } else {
            //表示順：対象期間順
            $sql .= ' ORDER BY [画面表示用_ページ番号], [年月日], [従業員区分], [表示用社員CD], [警告CD]';
        }

        //プリペアドステートメント
        $stmt = $this->prepareForBatch($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());

        //バインド済みステートメントを返す
        return $stmt;
    }

    /**
     * [L_CSVダウンロード管理F]への登録処理。
     *
     * @param string $shoriId   [Z_バッチ実行SQL].[処理ID]
     * @param array  $criteria  検索条件
     * @param string $programId ProgramId
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertCsvDownloadLogTables(string $shoriId, array $criteria, string $programId)
    {
        $headerItem = '企業コード,企業名称,従業員コード,氏名,年月日,警告カテゴリ,警告内容,設定時間,超過時間,店舗コード,店舗名称,従業員区分,従業員区分名称';
        //SQL構築
        $sql = <<<SQL
INSERT INTO [L_CSVダウンロード管理F]
([処理ID]
,[企業CD]
,[ProgramId]
,[実行ユーザID]
,[SQL実行DB区分]
,[処理ステータス]
,[処理ステータス名称]
,[ヘッダ項目]
,[ファイル名称]
,[保存先ファイルパス]
,[実行日時]
) VALUES
(:shoriId
,:kigyoCode
,:programId
,:execUserId
,2
,0
,''
,:headerItem
,''
,''
,:createDateTime
)
SQL;
        $aspitSession = $this->getAspitSession();
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        $stmt->bindStrValue('programId', $programId);
        $stmt->bindStrValue('execUserId', $aspitSession->logonUserId());
        $stmt->bindStrValue('headerItem', $headerItem);
        $stmt->bindStrValue('createDateTime', $criteria['createDateTime']);

        //INSERT実行
        return $stmt->executeSql();
    }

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
     * [L_CSVダウンロード管理F].[処理ステータス] の取得処理。
     *
     * @param string $shoriId 処理ID
     * @return string [L_CSVダウンロード管理F].[処理ステータス]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDownloadStatus(string $shoriId): string
    {
        //SQL構築
        $sql = 'SELECT [処理ステータス] FROM [L_CSVダウンロード管理F] WITH(NOLOCK) WHERE [処理ID] = :shoriId';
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
     * [L_CSVダウンロード管理F].[処理ステータス]が100未満だった場合に、999(異常終了)に更新する処理。
     *
     * ダウンロード用のバッチ起動処理で起動エラーが発生した際に、処理中のレコードを異常終了にするために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $shoriId 処理ID
     * @return int 更新行数
     */
    public function updateDownloadLogStatus_ProcessingToFailed(string $shoriId): int
    {
        try {
            //SQL構築
            $sql = <<<SQL
UPDATE [L_CSVダウンロード管理F] SET
 [処理ステータス] = 999
 WHERE [処理ID] = :shoriId
   AND [処理ステータス] < 100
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
    /**
     * [L_CSVダウンロード管理F] の取得処理（ダウンロードファイルパスの取得）。
     *
     * @param string $shoriId   処理ID
     * @param string $programId プログラムID
     * @return array [ダウンロード指定用のファイル名, ダウンロードさせるファイルのパス]
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコード無し時
     */
    public function selectDownloadFileInfo(string $shoriId, string $programId): array
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT
 ログ.[ファイル名称]
,ログ.[保存先ファイルパス]
 FROM [L_CSVダウンロード管理F] AS ログ WITH(NOLOCK)
 WHERE ログ.[処理ID] = :shoriId
 AND ログ.[企業CD] = :workComCode
 AND ログ.[ProgramId] = :programId
 AND ログ.[実行ユーザID] = :logonUserId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        $stmt->bindIntValue('workComCode', $aspitSession->workComCode());
        $stmt->bindStrValue('programId', $programId);
        $stmt->bindStrValue('logonUserId', $aspitSession->logonUserId());
        //１次元配列取得用
        $fileInfo = $stmt->selectFirstRow();
        $fileName = $fileInfo['ファイル名称'];
        $filePath = $fileInfo['保存先ファイルパス'];
        return [$fileName, $filePath];
    }

    /**
     * [L_CSVﾀﾞｳﾝﾛｰﾄﾞ管理F] 取得処理。
     *
     * @param string $shoriId 処理ID
     * @return array ファイル名称, 保存先ファイルパス
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException データ無し時
     */
    public function selectCsvDownloadControl(string $shoriId): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [ファイル名称]
,[保存先ファイルパス]
FROM [L_CSVダウンロード管理F]
WHERE [処理ID] = :shoriId
AND [企業CD] = :kigyoCode
)
SQL;
        //プリペアドステートメント
        $aspitSession = $this->getAspitSession();
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('shoriId', $shoriId);
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        return $stmt->selectFirstRow();
    }

    //endregion

    //region loadHistoryLayerメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_警告者一覧_履歴ログ] の取得処理。
     *
     * @param string $fcMode FCモード
     * @return array [L_警告者一覧_履歴ログ]の２次元配列
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectWarningListLog(string $fcMode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [処理ID]
,[作成日時]
,[AspitID]
,[ProgramId]
,[実行ユーザID]
,[FcMode]
,[ComType]
,[WkComCD]
,[WkBrcCD]
,[処理ステータス]
,[処理ステータス名称]
,[ファイル名称]
,[実行区分]
,[実行区分名称]
,[出力形式_ページ番号]
,[出力形式_日付]
,[出力形式_時刻]
,[検索企業CD]
,[検索店舗CD]
,[検索表示用社員CD]
FROM [L_警告者一覧_履歴ログ] WITH(NOLOCK)
WHERE [作成日時] >= Replace(CONVERT(NVARCHAR, DATEADD(DAY, -3, GETDATE()), 120), '-', '/')
AND [ProgramId] = :programId
AND [実行ユーザID] = :userId
AND [FcMode] = :fcMode
AND [ComType] = :comType
AND [WkComCD] = :wkComCode
AND [WkBrcCD] = :wkBrcCode
AND [実行区分] IN (:executeKubun_1, :executeKubun_2, :executeKubun_3)
ORDER BY [作成日時] DESC
SQL;
        //プリペアドステートメント
        $aspitSession = $this->getAspitSession();
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('programId', $this->programId);
        $stmt->bindStrValue('userId', $aspitSession->logonUserId());
        $stmt->bindIntValue('fcMode', $fcMode);
        $stmt->bindIntValue('comType', $aspitSession->logonUserType());
        $stmt->bindIntValue('wkComCode', $aspitSession->workComCode());
        $stmt->bindIntValue('wkBrcCode', $aspitSession->workBrcCode());
        $stmt->bindIntValue('executeKubun_1', Tbr250Controller::EXECUTE_KUBUN_PREVIEW);
        $stmt->bindIntValue('executeKubun_2', Tbr250Controller::EXECUTE_KUBUN_ALL);
        $stmt->bindIntValue('executeKubun_3', Tbr250Controller::EXECUTE_KUBUN_SELECTED);
        return $stmt->selectArrayData();
    }

    /**
     * [L_出力履歴ログ_検索条件F] 取得処理。
     *
     * @param string $fcMode FCモード
     * @return array [L_出力履歴ログ_検索条件F]の２次元配列
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectWarningListLogCondition(string $fcMode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [処理ID]
,[表示順]
,[検索条件名]
,[検索条件値]
FROM [L_出力履歴ログ_検索条件F] WITH(NOLOCK)
WHERE [ProgramId] = :programId_1
AND EXISTS (
    SELECT *
    FROM [L_警告者一覧_履歴ログ] WITH(NOLOCK)
    WHERE [作成日時] >= Replace(CONVERT(NVARCHAR, DATEADD(DAY, -3, GETDATE()), 120), '-', '/')
    AND [ProgramId] = :programId_2
    AND [実行ユーザID] = :userId
    AND [FcMode] = :fcMode
    AND [ComType] = :comType
    AND [WkComCD] = :wkComCode
    AND [WkBrcCD] = :wkBrcCode
    AND [実行区分] IN (:executeKubun_1, :executeKubun_2, :executeKubun_3)
)
SQL;
        //プリペアドステートメント
        $aspitSession = $this->getAspitSession();
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('programId_1', $this->programId);
        $stmt->bindStrValue('programId_2', $this->programId);
        $stmt->bindStrValue('userId', $aspitSession->logonUserId());
        $stmt->bindIntValue('fcMode', $fcMode);
        $stmt->bindIntValue('comType', $aspitSession->logonUserType());
        $stmt->bindIntValue('wkComCode', $aspitSession->workComCode());
        $stmt->bindIntValue('wkBrcCode', $aspitSession->workBrcCode());
        $stmt->bindIntValue('executeKubun_1', Tbr250Controller::EXECUTE_KUBUN_PREVIEW);
        $stmt->bindIntValue('executeKubun_2', Tbr250Controller::EXECUTE_KUBUN_ALL);
        $stmt->bindIntValue('executeKubun_3', Tbr250Controller::EXECUTE_KUBUN_SELECTED);
        return $stmt->selectArrayData();
    }

    //endregion

    //region outputReportメソッド用処理

    /**
     * [L_警告者一覧_履歴ログ].[ファイル名称] 取得処理。
     *
     * @param string $createDateTime 作成日時
     * @param string $fcMode         FCモード
     * @return string [L_警告者一覧_履歴ログ].[ファイル名称]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectFileName_WarningListLog(string $createDateTime, string $fcMode): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [ファイル名称]
FROM [L_警告者一覧_履歴ログ] WITH(NOLOCK)
WHERE [作成日時] = :createDateTime
AND [ProgramId] = :programId
AND [実行ユーザID] = :userId
AND [FcMode] = :fcMode
AND [ComType] = :comType
AND [WkComCD] = :wkComCode
AND [WkBrcCD] = :wkBrcCode
AND [実行区分] = :executeKubun
ORDER BY [作成日時] DESC
SQL;
        //プリペアドステートメント
        $aspitSession = $this->getAspitSession();
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('programId', $this->programId);
        $stmt->bindStrValue('userId', $aspitSession->logonUserId());
        $stmt->bindIntValue('fcMode', $fcMode);
        $stmt->bindIntValue('comType', $aspitSession->logonUserType());
        $stmt->bindIntValue('wkComCode', $aspitSession->workComCode());
        $stmt->bindIntValue('wkBrcCode', $aspitSession->workBrcCode());
        $stmt->bindIntValue('executeKubun', Tbr250Controller::EXECUTE_KUBUN_ALL);

        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $ex) {
            return "";
        }
    }

    //endregion

    use GetsudoTrait;
}
