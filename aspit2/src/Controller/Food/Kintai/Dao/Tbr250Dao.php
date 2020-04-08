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
use App\Common\Dao\Food\ZBatchSqlDao;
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


/**
 * 「警告者一覧」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 19.12.4  No.19_017 警告機能追加(s-939、s-1006) 新規作成 by 廣瀬
 * @version  Rev 20.4.3   No.127  【保守】出力履歴取得時の抽出SQL不備について(help-5353派生) by 力久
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

    //region index等での利用を想定したメソッド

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
     * @param string $fcMode     FCモード
     * @param string $tenpoKubun 店舗区分
     * @param string $baseDate   閉店基点日
     * @return array 警告カテゴリリスト
     *                           [カテゴリCD =>
     *                           [
     *                           'categoryCode' => カテゴリCD,
     *                           'categoryName' => カテゴリ名称,
     *                           'warningList' => [警告CD => 警告内容],
     *                           ]
     *                           ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectOutputWarningList_forIndex(string $fcMode, string $tenpoKubun, string $baseDate)
    {
        if ($fcMode === FcMode::NORMAL) {
            $aspitSession = $this->getAspitSession();
            if ($aspitSession->workUserType() === UserType::TENPO) {
                //店舗ユーザ
                return $this->selectCategoryWarningList($fcMode, $tenpoKubun, $baseDate, $aspitSession->workComCode(), $aspitSession->workBrcCode());
            } else {
                //企業本部NORMAL
                return $this->selectCategoryWarningList($fcMode, $tenpoKubun, $baseDate, $aspitSession->workComCode());
            }
        } else {
            return $this->selectCategoryWarningList($fcMode, $tenpoKubun, $baseDate);
        }
    }

    /**
     * 警告カテゴリリスト取得処理
     *
     * @param string $fcMode     FCモード
     * @param string $tenpoKubun 店舗区分
     * @param string $baseDate   閉店基点日
     * @param string $kigyoCode  企業CD
     * @param string $tenpoCode  店舗CD
     * @return array 警告カテゴリリスト
     *                           [カテゴリCD => [
     *                           'categoryCode' => カテゴリCD,
     *                           'categoryName' => カテゴリ名称,
     *                           'warningList' => [警告CD => 警告内容],
     *                           ]
     *                           ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectCategoryWarningList(string $fcMode, string $tenpoKubun, string $baseDate, string $kigyoCode = '0', string $tenpoCode = '0'): array
    {
        //カテゴリリストを取得して、カテゴリ警告リストを構築
        $list = $this->selectCategoryList($fcMode, $tenpoKubun, $baseDate);
        $categoryWarningList = array_reduce($list, function ($carry, $categoryData) {
            $carry[$categoryData['categoryCode']] = $categoryData + ['warningList' => []];
            return $carry;
        }, []);

        $kintaiFCOwnerKigyoCode = $this->selectKintaiFCOwnerKigyoCode($fcMode, $tenpoKubun, $baseDate, $kigyoCode, $tenpoCode);

        if ($kintaiFCOwnerKigyoCode > '0') {
            //警告情報リスト（１か月の時間外労働時間警告を除く）を取得して、カテゴリ警告リストに警告情報を追加
            $list = $this->selectWarningList_normal($kintaiFCOwnerKigyoCode);
            $categoryWarningList = array_reduce($list, function ($carry, $warningData) {
                $carry[$warningData['categoryCode']]['warningList'] += [$warningData['警告CD'] => $warningData['警告内容']];
                return $carry;
            }, $categoryWarningList);

            $list = $this->selectWarningList_category15($kintaiFCOwnerKigyoCode, $fcMode, $tenpoKubun, $baseDate, $kigyoCode, $tenpoCode);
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
     * @param string $fcMode     FCモード
     * @param string $tenpoKubun 店舗区分
     * @param string $baseDate   閉店基点日
     * @return array 警告カテゴリリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectCategoryList(string $fcMode, string $tenpoKubun, string $baseDate): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 categoryCode
,categoryName
 FROM
(SELECT
 [カテゴリCD] AS categoryCode
,[カテゴリ名称] + N'【法令】' AS categoryName
,[表示順]
 FROM [MNT_警告カテゴリマスタ] WITH(NOLOCK)
 WHERE [MNT_警告カテゴリマスタ].[法令フラグ] = 1
   AND EXISTS
(SELECT * FROM [M_警告チェック設定] WITH(NOLOCK)
  WHERE EXISTS
(SELECT * FROM [M_店舗] WITH(NOLOCK)
   LEFT JOIN [M_企業修正] AS FC判定用企業修正 WITH(NOLOCK)
     ON FC判定用企業修正.[企業CD] = [M_店舗].[FCｵｰﾅｰ企業CD]
    AND FC判定用企業修正.[ＦＣ店舗設定] = 1
  WHERE EXISTS
(SELECT * FROM (SELECT 0 AS 企業CD, 0 AS 店舗CD) AS 抽出店舗_1
  WHERE 抽出店舗_1.[企業CD] = [M_店舗].[企業CD]
    AND 抽出店舗_1.[店舗CD] = [M_店舗].[店舗CD]
)
    AND [M_警告チェック設定].[企業CD] = ISNULL(FC判定用企業修正.[企業CD], [M_店舗].[企業CD])
)
    AND [M_警告チェック設定].[識別区分] = 0
    AND [M_警告チェック設定].[警告識別CD] = [MNT_警告カテゴリマスタ].[カテゴリCD]
    AND [M_警告チェック設定].[警告フラグ] = 1
)

UNION

SELECT
 [カテゴリCD] AS categoryCode
,[カテゴリ名称] AS categoryName
,[表示順]
 FROM [MNT_警告カテゴリマスタ] WITH(NOLOCK)
 WHERE [MNT_警告カテゴリマスタ].[法令フラグ] = 0
   AND EXISTS
(SELECT * FROM [M_警告チェック設定] WITH(NOLOCK)
  WHERE EXISTS
(SELECT * FROM [M_店舗] WITH(NOLOCK)
   LEFT JOIN [M_企業修正] AS FC判定用企業修正 WITH(NOLOCK)
     ON FC判定用企業修正.[企業CD] = [M_店舗].[FCｵｰﾅｰ企業CD]
    AND FC判定用企業修正.[ＦＣ店舗設定] = 1
  WHERE EXISTS
(SELECT * FROM (SELECT 0 AS 企業CD, 0 AS 店舗CD) AS 抽出店舗_2
  WHERE 抽出店舗_2.[企業CD] = [M_店舗].[企業CD]
    AND 抽出店舗_2.[店舗CD] = [M_店舗].[店舗CD]
)
    AND [M_警告チェック設定].[企業CD] = ISNULL(FC判定用企業修正.[企業CD], [M_店舗].[企業CD])
)
    AND [M_警告チェック設定].[識別区分] = 1
    AND EXISTS
(SELECT * FROM [MNT_警告マスタ] WITH(NOLOCK)
  WHERE [MNT_警告マスタ].[カテゴリCD] = [MNT_警告カテゴリマスタ].[カテゴリCD]
    AND [M_警告チェック設定].[警告識別CD] = [MNT_警告マスタ].[警告CD]
)
    AND [M_警告チェック設定].[警告フラグ] = 1
)
) AS TMP
 ORDER BY
 [表示順]
SQL;
        $aspitSession = $this->getAspitSession();
        $search_1 = "(SELECT 0 AS 企業CD, 0 AS 店舗CD) AS 抽出店舗_1";
        $search_2 = "(SELECT 0 AS 企業CD, 0 AS 店舗CD) AS 抽出店舗_2";
        if ($aspitSession->workUserType() === UserType::TENPO) {
            $replace_1 = '(SELECT :kigyoCode_1 AS 企業CD, :tenpoCode_1 AS 店舗CD) AS 抽出店舗_1';
            $replace_2 = '(SELECT :kigyoCode_2 AS 企業CD, :tenpoCode_2 AS 店舗CD) AS 抽出店舗_2';
        } else {
            $replace_1 = '(' . $this->getSelectedTenpoSubQuery_kigyo($fcMode, $tenpoKubun, $baseDate, 'prefix_1') . ') AS 抽出店舗_1';
            $replace_2 = '(' . $this->getSelectedTenpoSubQuery_kigyo($fcMode, $tenpoKubun, $baseDate, 'prefix_2') . ') AS 抽出店舗_2';
        }
        $sql = str_replace($search_1, $replace_1, $sql);
        $sql = str_replace($search_2, $replace_2, $sql);
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        if ($aspitSession->workUserType() === UserType::TENPO) {
            $stmt->bindIntValue('kigyoCode_1', $aspitSession->workComCode());
            $stmt->bindIntValue('kigyoCode_2', $aspitSession->workComCode());
            $stmt->bindIntValue('tenpoCode_1', $aspitSession->workBrcCode());
            $stmt->bindIntValue('tenpoCode_2', $aspitSession->workBrcCode());
        } else {
            $this->bindSelectedTenpoValue($stmt, $fcMode, $tenpoKubun, $baseDate, 'prefix_1');
            $this->bindSelectedTenpoValue($stmt, $fcMode, $tenpoKubun, $baseDate, 'prefix_2');
        }
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * 勤怠FCオーナー企業CDの取得処理
     *
     * @param string $fcMode     FCモード
     * @param string $tenpoKubun 店舗区分
     * @param string $baseDate   閉店基点日
     * @param string $kigyoCode  企業CD
     * @param string $tenpoCode  店舗CD
     * @return string 勤怠FCオーナー企業CD
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectKintaiFCOwnerKigyoCode(string $fcMode, string $tenpoKubun, string $baseDate, string $kigyoCode, string $tenpoCode): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT DISTINCT
 ISNULL(FC判定用企業修正.[企業CD], [M_店舗].[企業CD]) AS 勤怠FCオーナー企業CD
 FROM [M_店舗] WITH(NOLOCK)
 LEFT JOIN [M_企業修正] AS FC判定用企業修正 WITH(NOLOCK)
 ON FC判定用企業修正.[企業CD] = [M_店舗].[FCｵｰﾅｰ企業CD]
 AND FC判定用企業修正.[ＦＣ店舗設定] = 1
 WHERE EXISTS
(SELECT * FROM (SELECT 0 AS 企業CD, 0 AS 店舗CD) AS 抽出店舗
 WHERE 抽出店舗.[企業CD] = [M_店舗].[企業CD]
 AND 抽出店舗.[店舗CD] = [M_店舗].[店舗CD]
)
 AND [M_店舗].[企業CD] = :kigyoCode
 AND [M_店舗].[店舗CD] = :tenpoCode
SQL;
        $search = "(SELECT 0 AS 企業CD, 0 AS 店舗CD) AS 抽出店舗";
        $replace = '(' . $this->getSelectedTenpoSubQuery_kigyo($fcMode, $tenpoKubun, $baseDate, 'prefix') . ') AS 抽出店舗';
        $sql = str_replace($search, $replace, $sql);
        if (!$kigyoCode) {
            $sql = str_replace(' AND [M_店舗].[企業CD] = :kigyoCode', '', $sql);
        }
        if (!$tenpoCode) {
            $sql = str_replace(' AND [M_店舗].[店舗CD] = :tenpoCode', '', $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $this->bindSelectedTenpoValue($stmt, $fcMode, $tenpoKubun, $baseDate, 'prefix');
        if ($kigyoCode) {
            $stmt->bindIntValue('kigyoCode', $kigyoCode);
        }
        if ($tenpoCode) {
            $stmt->bindIntValue('tenpoCode', $tenpoCode);
        }
        //１項目の全行取得
        $list = $stmt->selectFirstCol();
        if (count($list) === 1) {
            return $list[0];
        } else {
            return '0';
        }
    }

    /**
     * 警告情報リスト（１か月の時間外労働時間警告(カテゴリCD=15)を除く）の取得処理
     *
     * @param string $kintaiFCOwnerKigyoCode 勤怠FCオーナー企業CD
     * @return array 警告情報リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectWarningList_normal(string $kintaiFCOwnerKigyoCode): array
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
(SELECT * FROM [M_警告チェック設定] WITH(NOLOCK)
  WHERE [M_警告チェック設定].[企業CD] = :kintaiFCOwnerKigyoCode_1
    AND [M_警告チェック設定].[識別区分] = 0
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
(SELECT * FROM [M_警告チェック設定] WITH(NOLOCK)
  WHERE [M_警告チェック設定].[企業CD] = :kintaiFCOwnerKigyoCode_2
    AND [M_警告チェック設定].[識別区分] = 1
    AND [M_警告チェック設定].[警告識別CD] = [MNT_警告マスタ].[警告CD]
    AND [M_警告チェック設定].[警告フラグ] = 1
)
 ORDER BY
 categoryCode
,警告CD
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kintaiFCOwnerKigyoCode_1', $kintaiFCOwnerKigyoCode);
        $stmt->bindIntValue('kintaiFCOwnerKigyoCode_2', $kintaiFCOwnerKigyoCode);
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * １か月の時間外労働時間警告(カテゴリCD=15)の警告情報リストの取得処理
     *
     * @param string $kintaiFCOwnerKigyoCode 勤怠FCオーナー企業CD
     * @param string $fcMode                 FCモード
     * @param string $tenpoKubun             店舗区分
     * @param string $baseDate               閉店基点日
     * @param string $kigyoCode              企業CD
     * @param string $tenpoCode              店舗CD
     * @return array 警告情報リスト
     * @throws AspitDatabaseException
     */
    private function selectWarningList_category15(string $kintaiFCOwnerKigyoCode, string $fcMode, string $tenpoKubun, string $baseDate, string $kigyoCode, string $tenpoCode): array
    {
        //SQL構築
        $sql = <<<SQL

SELECT DISTINCT
 [M_企業変形詳細ﾊﾟﾀｰﾝ].[企業CD]
,[M_企業変形詳細ﾊﾟﾀｰﾝ].[変形詳細ﾊﾟﾀｰﾝCD]
,[MNT_警告マスタ].[警告CD]
,CASE [MNT_警告マスタ].[警告CD]
 WHEN 52
 THEN N'1日目～' + CASE WHEN [M_企業変形詳細ﾊﾟﾀｰﾝ].[勤怠_１か月残業時間_設定1日数] = 99 THEN N'月度末' ELSE CONVERT(varchar, [M_企業変形詳細ﾊﾟﾀｰﾝ].[勤怠_１か月残業時間_設定1日数]) + N'日目' END + N'の時間外労働設定時間超過（設定1）'
 WHEN 53
 THEN N'1日目～' + CASE WHEN [M_企業変形詳細ﾊﾟﾀｰﾝ].[勤怠_１か月残業時間_設定2日数] = 99 THEN N'月度末' ELSE CONVERT(varchar, [M_企業変形詳細ﾊﾟﾀｰﾝ].[勤怠_１か月残業時間_設定2日数]) + N'日目' END + N'の時間外労働設定時間超過（設定2）'
 WHEN 54
 THEN N'1日目～' + CASE WHEN [M_企業変形詳細ﾊﾟﾀｰﾝ].[勤怠_１か月残業時間_設定3日数] = 99 THEN N'月度末' ELSE CONVERT(varchar, [M_企業変形詳細ﾊﾟﾀｰﾝ].[勤怠_１か月残業時間_設定3日数]) + N'日目' END + N'の時間外労働設定時間超過（設定3）'
 WHEN 55
 THEN N'1日目～' + CASE WHEN [M_企業変形詳細ﾊﾟﾀｰﾝ].[勤怠_１か月残業時間_設定4日数] = 99 THEN N'月度末' ELSE CONVERT(varchar, [M_企業変形詳細ﾊﾟﾀｰﾝ].[勤怠_１か月残業時間_設定4日数]) + N'日目' END + N'の時間外労働設定時間超過（設定4）'
 END AS 警告内容
 FROM [M_店舗] WITH(NOLOCK)
 LEFT JOIN [M_企業変形詳細ﾊﾟﾀｰﾝ選択] AS パターン選択_店舗 WITH(NOLOCK)
 ON パターン選択_店舗.[企業CD] = [M_店舗].[企業CD]
 AND パターン選択_店舗.[業態CD] = 0
 AND パターン選択_店舗.[店舗CD] = [M_店舗].[店舗CD]
 AND パターン選択_店舗.[設定企業CD] = :kintaiFCOwnerKigyoCode_1
 LEFT JOIN [M_企業変形詳細ﾊﾟﾀｰﾝ選択] AS パターン選択_業態 WITH(NOLOCK)
 ON パターン選択_業態.[企業CD] = [M_店舗].[企業CD]
 AND パターン選択_業態.[業態CD] = [M_店舗].[業態CD]
 AND パターン選択_業態.[店舗CD] = 0
 AND パターン選択_業態.[設定企業CD] = :kintaiFCOwnerKigyoCode_2
 LEFT JOIN [M_企業変形詳細ﾊﾟﾀｰﾝ] WITH(NOLOCK)
 ON [M_企業変形詳細ﾊﾟﾀｰﾝ].[企業CD] = :kintaiFCOwnerKigyoCode_3
 AND [M_企業変形詳細ﾊﾟﾀｰﾝ].[変形詳細ﾊﾟﾀｰﾝCD] = ISNULL(パターン選択_店舗.[変形詳細ﾊﾟﾀｰﾝCD], ISNULL(パターン選択_業態.[変形詳細ﾊﾟﾀｰﾝCD], 0))
 CROSS JOIN [MNT_警告マスタ] WITH(NOLOCK)
 WHERE EXISTS
(SELECT * FROM (SELECT 0 AS 企業CD, 0 AS 店舗CD) AS 抽出店舗
 WHERE 抽出店舗.[企業CD] = [M_店舗].[企業CD]
 AND 抽出店舗.[店舗CD] = [M_店舗].[店舗CD]
)
 AND [M_店舗].[企業CD] = :kigyoCode
 AND [M_店舗].[店舗CD] = :tenpoCode
 AND [MNT_警告マスタ].[カテゴリCD] = 15
 AND EXISTS
(SELECT * FROM [M_警告チェック設定] WITH(NOLOCK)
 WHERE [M_警告チェック設定].[企業CD] = :kintaiFCOwnerKigyoCode_4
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
 WHEN 55
 THEN [M_企業変形詳細ﾊﾟﾀｰﾝ].[勤怠_１か月残業時間_設定4日数]
 END > 0
)
 ORDER BY
 [M_企業変形詳細ﾊﾟﾀｰﾝ].[企業CD]
,[M_企業変形詳細ﾊﾟﾀｰﾝ].[変形詳細ﾊﾟﾀｰﾝCD]
,[MNT_警告マスタ].[警告CD]
SQL;
        $search = "(SELECT 0 AS 企業CD, 0 AS 店舗CD) AS 抽出店舗";
        $replace = '(' . $this->getSelectedTenpoSubQuery_kigyo($fcMode, $tenpoKubun, $baseDate, 'prefix') . ') AS 抽出店舗';
        $sql = str_replace($search, $replace, $sql);
        if (!$kigyoCode) {
            $sql = str_replace(' AND [M_店舗].[企業CD] = :kigyoCode', '', $sql);
        }
        if (!$tenpoCode) {
            $sql = str_replace(' AND [M_店舗].[店舗CD] = :tenpoCode', '', $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $this->bindSelectedTenpoValue($stmt, $fcMode, $tenpoKubun, $baseDate, 'prefix');
        $stmt->bindIntValue('kintaiFCOwnerKigyoCode_1', $kintaiFCOwnerKigyoCode);
        $stmt->bindIntValue('kintaiFCOwnerKigyoCode_2', $kintaiFCOwnerKigyoCode);
        $stmt->bindIntValue('kintaiFCOwnerKigyoCode_3', $kintaiFCOwnerKigyoCode);
        $stmt->bindIntValue('kintaiFCOwnerKigyoCode_4', $kintaiFCOwnerKigyoCode);
        if ($kigyoCode) {
            $stmt->bindIntValue('kigyoCode', $kigyoCode);
        }
        if ($tenpoCode) {
            $stmt->bindIntValue('tenpoCode', $tenpoCode);
        }
        //複数項目取得
        return $stmt->selectArrayData();
    }

    //endregion

    //region 明細画面で必要なデータ取得処理

    /**
     * 明細表示データ取得処理。
     *
     * @param string $createDateTime      作成日時
     * @param string $pageNumber          ページ番号（0の場合:指定なし）
     * @param string $pageKey             改ページキー（0の場合:指定なし）
     * @param string $displayEmployeeCode 表示用社員CD（0の場合:指定なし）
     * @param array  $criteria            検索条件
     * @return array 明細表示データ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSearchMeisai(string $createDateTime, string $pageNumber, string $pageKey, string $displayEmployeeCode, array $criteria): array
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
LEFT JOIN [M_企業] AS 企業マスタ WITH(NOLOCK) ON SVB_警告者一覧.企業CD = 企業マスタ.企業CD
WHERE [作成日時] = :createDateTime
AND [AspitID] = :aspitId
SQL;
        if ($pageNumber > 0) {
            //ページ番号指定時（前ページボタン、次ページボタン、検索処理後）
            $sql .= ' AND [画面表示用_ページ番号] = :pageNumber';
        }
        if ($pageKey > 0) {
            //改ページキー指定時（店舗セレクタ、従業員セレクタでページ遷移）
            $sql .= ' AND [改ページキー] = :pageKey';
            if ($criteria['displayOrder'] === Tbr250Controller::DISPLAY_ORDER_EMPLOYEE AND $displayEmployeeCode === '0') {
                //明細フォームの店舗セレクタでページ遷移時
                $sql .= ' AND [表示用社員CD] = (SELECT TOP 1 [表示用社員CD] FROM [SVB_警告者一覧_勤怠実績] ';
                $sql .= ' WHERE [作成日時] = :createDateTime_2 ';
                $sql .= ' AND [AspitID] = :aspitId_2 ';
                $sql .= ' AND [改ページキー] = :pageKey_2 ';
                $sql .= ' ORDER BY [画面表示用_ページ番号], [従業員区分], [表示用社員CD], [年月日], [警告CD]) ';
            }
        }
        if ($displayEmployeeCode > 0) {
            //従業員セレクタでページ遷移時
            $sql .= ' AND [表示用社員CD] = :displayEmployeeCode';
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
            if ($criteria['displayOrder'] === Tbr250Controller::DISPLAY_ORDER_EMPLOYEE AND $displayEmployeeCode === '0') {
                $stmt->bindStrValue('createDateTime_2', $createDateTime);
                $stmt->bindStrValue('aspitId_2', $this->getAspitID());
                $stmt->bindIntValue('pageKey_2', $pageKey);
            }
        }
        if ($displayEmployeeCode > 0) {
            $stmt->bindIntValue('displayEmployeeCode', $displayEmployeeCode);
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
     * @return array [表示用社員CD] => [氏名] の配列
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectEmployeeInfoListMeisaiForm(string $createDateTime, string $pageKey): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT DISTINCT
 [表示用社員CD]
,[氏名]
FROM [SVB_警告者一覧_勤怠実績] WITH(NOLOCK)
WHERE [作成日時] = :createDateTime
AND [AspitID] = :aspitId
AND [改ページキー] = :pageKey
ORDER BY [表示用社員CD]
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
     * @throws AspitNoRecordException データなし時
     */
    public function insertLogAndWork(string $createDateTime, string $fcMode, array $criteria): string
    {
        $this->logger->debug('Tbr250Dao->insertLogAndWork：[ログテーブル・ワークテーブルを登録して処理IDを取得');
        $shoriId = $this->insertWarningListLog($createDateTime, $fcMode, $criteria);
        switch ($criteria['executeKubun']) {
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
([作成日時]
,[AspitID]
,[ProgramId]
,[実行ユーザID]
,[FcMode]
,[ComType]
,[WkComType]
,[WkComCD]
,[WkBrcCD]
,[実行区分]
,[出力形式_ページ番号]
,[出力形式_日付]
,[出力形式_時刻]
,[検索企業CD]
,[検索店舗CD]
,[検索表示用社員CD]
)
SELECT
 :createDateTime AS [作成日時]
,:aspitId AS [AspitID]
,ISNULL([ProgramId], :programId) AS [ProgramId]
,ISNULL(帳票設定.[ﾕｰｻﾞID], :userId) AS [実行ユーザID]
,:fcMode AS [FcMode]
,:comType AS [ComType]
,:wkComType AS [WkComType]
,[M_企業].[企業CD] AS [WkComCD]
,:wkBrcCode AS [WkBrcCD]
,:executeKubun AS [実行区分]
,ISNULL([出力形式_ページ番号], 2)
,ISNULL([出力形式_日付], 3)
,ISNULL([出力形式_時刻], 1)
,:kigyoCode AS [検索企業CD]
,:tenpoCode AS [検索店舗CD]
,:shainCode AS [検索表示用社員CD]
 FROM [M_企業] WITH(NOLOCK)
  LEFT JOIN [M_ユーザ別画面別帳票表示設定] AS 帳票設定 WITH(NOLOCK)
   ON 帳票設定.[企業CD] = [M_企業].[企業CD]
    AND 帳票設定.[ﾕｰｻﾞID] = :userId_2
    AND 帳票設定.[ProgramID] = :programId_2
 WHERE [M_企業].[企業CD] = :wkComCode
SQL;
        $aspitSession = $this->getAspitSession();
        $kigyoCode = 0;
        $tenpoCode = 0;
        $shainCode = 0;
        if ($criteria['executeKubun'] === Tbr250Controller::EXECUTE_KUBUN_SELECTED) {
            if ($fcMode === FcMode::NORMAL || $fcMode === FcMode::SVR) {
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
        $stmt->bindIntValue('wkBrcCode', $aspitSession->workBrcCode());
        $stmt->bindIntValue('executeKubun', $criteria['executeKubun']);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        $stmt->bindIntValue('shainCode', $shainCode);
        $stmt->bindStrValue('userId_2', $aspitSession->logonUserId());
        $stmt->bindStrValue('programId_2', $this->programId);
        $stmt->bindIntValue('wkComCode', $aspitSession->workComCode());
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
            'searchDisplayEmployeeCode'            => $criteria['displayEmployeeCode'],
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
                //セレクトボックスのvalue値から企業CD、ﾊﾟﾀｰﾝCD、警告CDを取得
                $codeList = explode('_', $value);
                $suffix = $suffixList[$index];
                $stmt->bindStrValue('createDateTime_' . $suffix, $createDateTime);
                $stmt->bindStrValue('aspitId_' . $suffix, $aspitSession->aspitId());
                $stmt->bindIntValue('kigyoCode_' . $suffix, $codeList[0]);
                $stmt->bindIntValue('patternCode_' . $suffix, $codeList[1]);
                $stmt->bindIntValue('warningCode_' . $suffix, $codeList[2]);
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
SQL;
        //抽出店舗　置換処理
        $search = 'SELECT 0 AS 企業CD, 0 AS 店舗CD, 0 AS 店舗区分, \'\' AS 店舗名称, 0 AS ソート用企業';
        $replace = $this->getSelectedTenpoSubQuery($fcMode, TenpoKubun::ALL, $baseDate, 'prefix');
        $sql = str_replace($search, $replace, $sql);

        $sqlCriteriaList = [];
        if ($criteria['kigyoCode'] !== '0') {
            //企業選択時（店舗選択時）
            $sqlCriteriaList[] = "[企業CD] = :kigyoCode";
        }
        if ($criteria['tenpoCode'] !== '0') {
            //店舗選択時
            $sqlCriteriaList[] = "[店舗CD] = :tenpoCode";
        }
        if ($sqlCriteriaList) {
            $sql .= "  WHERE " . implode(" AND ", $sqlCriteriaList);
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
     * @throws AspitNoRecordException レコードなし時
     */
    private function insertWarningListLogConditionByCriteria(string $shoriId, array $criteria)
    {
        $criteriaList = [];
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
        $criteriaList[] = [
            'order' => 1,
            'name'  => '検索条件',
            'value' => $criteriaValue,
        ];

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
        $criteriaList[] = [
            'order' => 2,
            'name'  => '表示区分',
            'value' => $criteriaValue,
        ];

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
        $criteriaList[] = [
            'order' => 3,
            'name'  => '対象期間',
            'value' => $criteriaValue,
        ];

        if ($criteria['executeKubun'] === Tbr250Controller::EXECUTE_KUBUN_SELECTED) {
            //選択データ出力の場合、表示中の企業名,店舗名,表示用社員CDを取得する
//SQL構築
            $sql = <<<SQL
SELECT TOP 1
 SVB_警告者一覧.[店舗名称] AS 店舗名称
,SVB_警告者一覧.[表示用社員CD] AS 表示用社員CD
,企業マスタ.[企業略称] AS 企業名称
FROM [SVB_警告者一覧_勤怠実績] AS SVB_警告者一覧 WITH(NOLOCK)
LEFT JOIN [M_企業] AS 企業マスタ WITH(NOLOCK) ON SVB_警告者一覧.企業CD = 企業マスタ.企業CD
WHERE [作成日時] = :createDateTime
AND [AspitID] = :aspitId
AND [画面表示用_ページ番号] = :pageNumber
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('createDateTime', $criteria['createDateTime']);
            $stmt->bindStrValue('aspitId', $this->getAspitID());
            $stmt->bindIntValue('pageNumber', $criteria['pageNumber']);
            $pageInfo = $stmt->selectfirstrow();

            $kigyoName = $pageInfo['企業名称'];
            $tenpoName = $pageInfo['店舗名称'];
            if ($criteria['displayOrder'] === Tbr250Controller::DISPLAY_ORDER_EMPLOYEE) {
                $displayEmployeeCode = $pageInfo['表示用社員CD'];
            } else {
                //対象期間順の場合は検索条件フォームから取得する
                if (empty($criteria['displayEmployeeCode'])) {
                    $displayEmployeeCode = '指定なし';
                } else {
                    $displayEmployeeCode = $criteria['displayEmployeeCode'];
                }
            }
        } else {
            $kigyoName = $criteria['hidSelectedKigyoName'];
            $tenpoName = $criteria['hidSelectedTenpoName'];
            if (empty($criteria['displayEmployeeCode'])) {
                $displayEmployeeCode = '指定なし';
            } else {
                $displayEmployeeCode = $criteria['displayEmployeeCode'];
            }
        }

        if ($criteria['fcmode'] === FcMode::FC_SEE || $criteria['fcmode'] === FcMode::FC_SER) {
            $criteriaList[] = [
                'order' => 4,
                'name'  => '企業名',
                'value' => $kigyoName,
            ];
        }

        if (!$criteria['isTenpo']) {
            $criteriaList[] = [
                'order' => 5,
                'name'  => '店舗名',
                'value' => $tenpoName,
            ];
        }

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
        $criteriaList[] = [
            'order' => 6,
            'name'  => '従業員区分',
            'value' => $criteriaValue,
        ];

        $criteriaList[] = [
            'order' => 7,
            'name'  => '従業員',
            'value' => $displayEmployeeCode,
        ];

        $criteriaValue = '';
        switch ($criteria['displayOrder']) {
            case Tbr250Controller::DISPLAY_ORDER_EMPLOYEE:
                $criteriaValue = '従業員順';
                break;
            case Tbr250Controller::DISPLAY_ORDER_TARGET_RANGE:
                $criteriaValue = '対象期間順';
                break;
        }
        $criteriaList[] = [
            'order' => 8,
            'name'  => '表示順',
            'value' => $criteriaValue,
        ];

        $criteriaValue = '';
        switch ($criteria['overtimeWriteMethod']) {
            case Tbr250Controller::OVERTIME_WRITE_METHOD_60:
                $criteriaValue = '６０進法表示';
                break;
            case Tbr250Controller::OVERTIME_WRITE_METHOD_10:
                $criteriaValue = '１０進法表示';
                break;
        }
        $criteriaList[] = [
            'order' => 9,
            'name'  => '超過時間表示',
            'value' => $criteriaValue,
        ];

        $criteriaList[] = [
            'order' => 10,
            'name'  => '警告表示条件',
            'value' => $criteria['hidSelectedWarning'],
        ];

        $this->insertWarningListLogCondition($shoriId, $criteriaList);
    }

    /**
     * [L_出力履歴ログ_検索条件F] 登録処理（SQL発行）。
     *
     * @param string $shoriId      処理ID
     * @param array  $criteriaList 表示順, 検索条件名, 検索条件値のリスト
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWarningListLogCondition(string $shoriId, array $criteriaList): int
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
VALUES (:shoriId, :programId, :displayOrder, :criteriaName, :criteriaValue)
SQL;
        //SQLのVALUE部は置き換えを行う（検索条件名・検索条件値は文字列が長い場合は切り捨てる）
        $suffixList = [];
        $sqlValueList = [];
        foreach ($criteriaList as $index => $criteria) {
            $suffix = str_pad((string)$index, 2, '0', STR_PAD_LEFT);
            $suffixList[$index] = $suffix;
            $sqlValueList[] = "(:shoriId_{$suffix}, :programId_{$suffix}, :displayOrder_{$suffix}, :criteriaName_{$suffix}, :criteriaValue_{$suffix})";
        }
        $sql = str_replace('(:shoriId, :programId, :displayOrder, :criteriaName, :criteriaValue)', implode(',', $sqlValueList), $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $orderNumber = 1;
        foreach ($criteriaList as $index => $criteria) {
            $suffix = $suffixList[$index];
            $stmt->bindIntValue('shoriId_' . $suffix, $shoriId);
            $stmt->bindStrValue('programId_' . $suffix, $this->programId);
            $stmt->bindIntValue('displayOrder_' . $suffix, $criteria['order']);
            $stmt->bindStrValue('criteriaName_' . $suffix, $criteria['name']);
            $stmt->bindStrValue('criteriaValue_' . $suffix, $criteria['value']);
            $orderNumber++;
        }
        //INSERT実行
        $rowCount = $stmt->executeSql();
        if ($rowCount <= 0) {
            throw new AspitDatabaseUnexpectedException();
        }
        return $rowCount;
    }

    //endregion

    //region リクエストパラメータチェック用処理

    /**
     * [W_抽出条件_選択店舗]から[TMP_店舗別勤怠基本]のレコードを作成する処理。
     *
     * @param string $createDateTime 作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function createTmpKintaiMasterByWorkCriteriaTenpo(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
SELECT [選択企業CD]
 ,[選択店舗CD]
FROM [W_抽出条件_選択店舗] WITH(NOLOCK)
WHERE [作成日時] = :createDateTime
AND [AspitID] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());

        //２次元配列取得
        $list = $stmt->selectArrayData();

        //企業CDをキーとした３次元配列にする
        $kigyoList = [];
        foreach ($list as $item) {
            $kigyoList[$item['選択企業CD']][] = $item['選択店舗CD'];
        }

        //[TMP_店舗別勤怠基本]のレコードを作成
        foreach ($kigyoList as $kigyoCode => $tenpoList) {
            $dao = new KintaiMasterDao($this->info);
            $dao->selectTmpKintaiMaster(strval($kigyoCode), $tenpoList);
        }
    }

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
      AND W_抽出条件_選択店舗.AspitID = :aspitId
  )
  AND (TMP_店舗別勤怠基本.締日 <> TMP_店舗別勤怠基本.締日PA
    OR TMP_店舗別勤怠基本.月度ﾌﾗｸﾞ <> TMP_店舗別勤怠基本.月度ﾌﾗｸﾞPA
  )
SQL;
        //存在チェック処理
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        return $stmt->selectExistData();
    }

    /**
     * 社員CD取得処理（リクエストパラメータチェック）。
     *
     * @param array $criteria 検索条件
     * @return string 社員CD
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectShainCode(array $criteria): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT [社員CD]
FROM [M_社員] WITH(NOLOCK)
WHERE [企業CD] = :kigyoCode
AND [店舗CD] = :tenpoCode
AND [表示用社員CD] = :displayEmployeeCode
SQL;
        //存在チェック処理
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $criteria['kigyoCode']);
        $stmt->bindIntValue('tenpoCode', $criteria['tenpoCode']);
        $stmt->bindIntValue('displayEmployeeCode', $criteria['displayEmployeeCode']);
        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return "";
        }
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
     * [L_警告者一覧_履歴ログ]取得処理。
     *
     * @param string $shoriId 処理ID
     * @return array レコード1件
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコードなし時
     */
    public function selectWarningListLogByShoriId(string $shoriId): array
    {
        //SQL構築(件数取得)
        $sql = <<<SQL
SELECT [処理ステータス]
 ,[ファイル名称]
FROM [L_警告者一覧_履歴ログ] WITH(NOLOCK)
WHERE [処理ID] = :shoriId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        return $stmt->selectfirstrow();
    }
    //endregion

    //region TBP280バッチ起動処理で利用するメソッド

    /**
     * [W_抽出条件_選択店舗]から最早月度開始日、最遅月度終了日を取得する処理。
     *
     * @param string $createDateTime 作成日時
     * @return array 最早月度開始日, 最遅月度終了日
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコードなし時
     */
    public function selectWorkCriteriaTenpo(string $createDateTime): array
    {
        //SQL構築(件数取得)
        $sql = <<<SQL
SELECT MIN([月度開始日]) AS 月度開始日
 ,MAX([月度終了日]) AS 月度終了日
FROM [W_抽出条件_選択店舗] WITH(NOLOCK)
WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue(':createDateTime', $createDateTime);
        $stmt->bindStrValue(':aspitId', $this->getAspitID());
        return $stmt->selectFirstRow();
    }

    //endregion

    //region kickExeDownloadでの利用を想定したメソッド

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
SQL;
        if ($criteria['displayOrder'] === Tbr250Controller::DISPLAY_ORDER_EMPLOYEE) {
            //表示順：従業員順
            $sql .= ' ORDER BY [企業CD], [店舗CD], [従業員区分], [表示用社員CD], [年月日], [警告CD]';
        } else {
            //表示順：対象期間順
            $sql .= ' ORDER BY [企業CD], [店舗CD], [年月日], [従業員区分], [表示用社員CD], [警告CD]';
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
        /** @noinspection SpellCheckingInspection 仕様で決まっているファイル名 */
        $fileName = 'keikokusyaitiran';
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
,3
,0
,''
,:headerItem
,'{$fileName}'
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

    //endregion

    //region waitDownloadでの利用を想定したメソッド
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
SQL;
        //プリペアドステートメント
        $aspitSession = $this->getAspitSession();
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('shoriId', $shoriId);
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        return $stmt->selectFirstRow();
    }

    //endregion

    //region loadHistoryLayerでの利用を想定したメソッド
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
,LEFT([作成日時], 19) AS 作成日時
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
WHERE [作成日時] >= Replace(CONVERT(NVARCHAR, DATEADD(DAY, -1 * :keepDays, GETDATE()), 120), '-', '/')
AND [ProgramId] = :programId
AND [FcMode] = :fcMode
AND [WkComCD] = :wkComCode
AND [WkBrcCD] = :wkBrcCode
AND [実行区分] IN (:executeKubun_1, :executeKubun_2, :executeKubun_3)
SQL;
        $aspitSession = $this->getAspitSession();
        if ($aspitSession->logonUserType() !== UserType::ASPIT) {
            $sql .= ' AND [ComType] = :comType ';
        }
        $sql .= ' ORDER BY [処理ID] DESC ';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('keepDays', Tbr250Controller::DOWNLOAD_HISTORY_KEEP_DAYS);
        $stmt->bindStrValue('programId', $this->programId);
        $stmt->bindIntValue('fcMode', $fcMode);
        $stmt->bindIntValue('wkComCode', $aspitSession->workComCode());
        $stmt->bindIntValue('wkBrcCode', $aspitSession->workBrcCode());
        $stmt->bindIntValue('executeKubun_1', Tbr250Controller::EXECUTE_KUBUN_PREVIEW);
        $stmt->bindIntValue('executeKubun_2', Tbr250Controller::EXECUTE_KUBUN_ALL);
        $stmt->bindIntValue('executeKubun_3', Tbr250Controller::EXECUTE_KUBUN_SELECTED);
        if ($aspitSession->logonUserType() !== UserType::ASPIT) {
            $stmt->bindIntValue('comType', $aspitSession->logonUserType());
        }
        return $stmt->selectArrayData();
    }

    /**
     * [L_出力履歴ログ_検索条件F] 取得処理。
     *
     * @param string $fcMode FCモード
     * @return array ３次元配列 （ [処理ID] => [L_出力履歴ログ_検索条件F]の２次元配列 ）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectWarningListLogCondition(string $fcMode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT 履歴ログ_条件.[処理ID]
      , 履歴ログ_条件.[表示順]
      , 履歴ログ_条件.[検索条件名]
      , 履歴ログ_条件.[検索条件値]
  FROM [L_出力履歴ログ_検索条件F] AS 履歴ログ_条件 WITH(NOLOCK)
 WHERE 履歴ログ_条件.[ProgramId] = :programId_1
   AND EXISTS (SELECT *
                 FROM [L_警告者一覧_履歴ログ] AS 履歴ログ_基本 WITH(NOLOCK)
                WHERE 履歴ログ_基本.処理ID      = 履歴ログ_条件.処理ID
                  AND 履歴ログ_基本.[作成日時] >= Replace(CONVERT(NVARCHAR, DATEADD(DAY, -1 * :keepDays, GETDATE()), 120), '-', '/')
                  AND 履歴ログ_基本.[ProgramId] = :programId_2
                  AND 履歴ログ_基本.[FcMode]    = :fcMode
                  AND 履歴ログ_基本.[WkComCD]   = :wkComCode
                  AND 履歴ログ_基本.[WkBrcCD]   = :wkBrcCode
                  AND 履歴ログ_基本.[ComType]   = :comType
                  AND 履歴ログ_基本.[実行区分] IN (:executeKubun_1, :executeKubun_2, :executeKubun_3)
              )
SQL;
        $aspitSession = $this->getAspitSession();
        if ($aspitSession->logonUserType() === UserType::ASPIT) {
            //$sqlに加える形だと構文チェックに引っかかるのでreplaceを使用
            $sql = str_replace('AND 履歴ログ_基本.[ComType]   = :comType', '', $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('keepDays', Tbr250Controller::DOWNLOAD_HISTORY_KEEP_DAYS);
        $stmt->bindStrValue('programId_1', $this->programId);
        $stmt->bindStrValue('programId_2', $this->programId);
        $stmt->bindIntValue('fcMode', $fcMode);
        $stmt->bindIntValue('wkComCode', $aspitSession->workComCode());
        $stmt->bindIntValue('wkBrcCode', $aspitSession->workBrcCode());
        $stmt->bindIntValue('executeKubun_1', Tbr250Controller::EXECUTE_KUBUN_PREVIEW);
        $stmt->bindIntValue('executeKubun_2', Tbr250Controller::EXECUTE_KUBUN_ALL);
        $stmt->bindIntValue('executeKubun_3', Tbr250Controller::EXECUTE_KUBUN_SELECTED);
        if ($aspitSession->logonUserType() !== UserType::ASPIT) {
            $stmt->bindIntValue('comType', $aspitSession->logonUserType());
        }

        //２次元配列取得
        $list = $stmt->selectArrayData();

        //処理IDをキーとした３次元配列にする
        $resultList = [];
        foreach ($list as $item) {
            $resultList[$item['処理ID']][] = $item;
        }
        return $resultList;
    }

    //endregion

    use GetsudoTrait;
}
