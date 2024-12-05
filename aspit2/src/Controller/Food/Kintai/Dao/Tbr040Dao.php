<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Kintai\Dao;

//インポート
use App\Common\Dao\Food\Kintai\BaseKintaiDao;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseArgumentException;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Exception\AspitUnexpectedException;
use App\Common\Item\AspitItem;


/**
 * 「勤怠集計表(従業員)」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 18.7.10  No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 吉村み
 * @version  Rev 24.12.4  V2A9-454 勤怠申請時の通知・表示機能追加（s-1205） by 堺
 */
class Tbr040Dao extends BaseKintaiDao
{
    //検索条件：ソート(改頁)順
    /** @var string ソート(改頁)順：店舗(改頁), 従業員区分 */
    const SORT_TENPO_SHAIN_KUBUN = '0';
    /** @var string ソート(改頁)順：店舗(改頁), 従業員コード */
    const SORT_TENPO_SHAIN_CODE = '1';
    /** @var string ソート(改頁)順：店舗, 部署(改頁), 従業員区分 */
    const SORT_TENPO_BUSHO_SHAIN_KUBUN = '2';
    /** @var string ソート(改頁)順：店舗, 部署(改頁), 従業員コード */
    const SORT_TENPO_BUSHO_SHAIN_CODE = '3';
    /** @var string ソート(改頁)順：店舗, 部署, 管理区分(改頁), 従業員区分 */
    const SORT_TENPO_BUSHO_KANRI_SHAIN_KUBUN = '4';
    /** @var string ソート(改頁)順：店舗, 部署, 管理区分(改頁), 従業員コード */
    const SORT_TENPO_BUSHO_KANRI_SHAIN_CODE = '5';

    //実行区分
    /** @var string 実行区分：検索実行 */
    const EXECUTE_KUBUN_SEARCH_EXECUTE = '1';
    /** @var string 実行区分：プレビュー */
    const EXECUTE_KUBUN_PREVIEW = '2';
    /** @var string 実行区分：ダウンロード */
    const EXECUTE_KUBUN_DOWNLOAD = '3';
    /** @var string 実行区分：全データ出力 or 選択データ出力 */
    const EXECUTE_KUBUN_DATA_OUTPUT = '4';
    /** @var string 実行区分：勤怠一覧表 */
    const EXECUTE_KUBUN_KINTAI_RESULT_LIST = '3';

    /** [L_勤怠集計表_従業員_履歴ログ].[処理ｽﾃｰﾀｽ] */
    /** @var string 処理ｽﾃｰﾀｽ：処理開始 */
    const SHORI_STATUS_START = '0';
    /** @var string 処理ｽﾃｰﾀｽ：正常終了 */
    const SHORI_STATUS_SUCCESS = '100';
    /** @var string 処理ｽﾃｰﾀｽ：抽出データ無し */
    const SHORI_STATUS_NO_RECORD = '998';
    /** @var string 処理ｽﾃｰﾀｽ：異常終了 */
    const SHORI_STATUS_ERROR = '999';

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
     * [M_勤怠集計表ﾊﾟﾀｰﾝ]の取得処理。
     *
     * @return array [id => varcharValue] とした形式の配列
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectKintaiTotalPatternList(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  ﾊﾟﾀｰﾝCD
  , ﾊﾟﾀｰﾝ名称
FROM M_勤怠集計表ﾊﾟﾀｰﾝ WITH(NOLOCK)
WHERE 企業CD = :kigyoCode
ORDER BY
  ﾊﾟﾀｰﾝCD
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        //key-value取得
        return $stmt->selectKeyValueData();
    }

    /**
     * [M_勤怠集計表設定項目2018]の取得処理。
     *
     * @return array [id => varcharValue] とした形式の配列
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectKintaiTotalItemList(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  項目CD
  , 項目名称
FROM M_勤怠集計表設定項目2018 WITH(NOLOCK)
ORDER BY
  項目CD
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //key-value取得
        return $stmt->selectKeyValueData();
    }

    /**
     * [M_勤怠集計表設定項目2018].[TBL項目名称]の取得処理。
     *
     * @return array [id => varcharValue] とした形式の配列
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectKintaiTotalItemNameList(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  項目CD
  , TBL項目名称
FROM M_勤怠集計表設定項目2018 WITH(NOLOCK)
ORDER BY
  項目CD
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //key-value取得
        return $stmt->selectKeyValueData();
    }

    /**
     * [M_勤怠集計表ﾊﾟﾀｰﾝ詳細]の取得処理。
     *
     * @return array [項目名 => 値]形式の２次元配列。
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectKintaiTotalPatternDetailDataList(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  M_勤怠集計表ﾊﾟﾀｰﾝ.ﾊﾟﾀｰﾝCD
  , M_勤怠集計表ﾊﾟﾀｰﾝ詳細.項目CD 
FROM
  M_勤怠集計表ﾊﾟﾀｰﾝ WITH(NOLOCK)
  LEFT JOIN M_勤怠集計表ﾊﾟﾀｰﾝ詳細 WITH(NOLOCK)
    ON M_勤怠集計表ﾊﾟﾀｰﾝ.企業CD = M_勤怠集計表ﾊﾟﾀｰﾝ詳細.企業CD 
    AND M_勤怠集計表ﾊﾟﾀｰﾝ.ﾊﾟﾀｰﾝCD = M_勤怠集計表ﾊﾟﾀｰﾝ詳細.ﾊﾟﾀｰﾝCD 
WHERE
  M_勤怠集計表ﾊﾟﾀｰﾝ.企業CD = :kigyoCode
ORDER BY
  M_勤怠集計表ﾊﾟﾀｰﾝ.ﾊﾟﾀｰﾝCD
  , M_勤怠集計表ﾊﾟﾀｰﾝ詳細.表示順
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * [M_勤怠集計表ﾊﾟﾀｰﾝ]の登録処理。
     *
     * @param string $patternName    ﾊﾟﾀｰﾝ名称
     * @param string $createDateTime 作成日時
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function insertKintaiTotalPattern(string $patternName, string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO M_勤怠集計表ﾊﾟﾀｰﾝ (
企業CD
, ﾊﾟﾀｰﾝCD
, ﾊﾟﾀｰﾝ名称
, ﾕｰｻﾞID
, 更新日付
)
SELECT
:kigyoCode_1
, CASE WHEN MAX([ﾊﾟﾀｰﾝCD]) IS NULL THEN 1 ELSE MAX([ﾊﾟﾀｰﾝCD]) + 1 END
, :patternName
, :userId
, :createDateTime
FROM M_勤怠集計表ﾊﾟﾀｰﾝ WITH(NOLOCK)
WHERE 企業CD = :kigyoCode_2
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('kigyoCode_2', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('patternName', $patternName);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        //INSERT実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [M_勤怠集計表ﾊﾟﾀｰﾝ詳細].MAX(ﾊﾟﾀｰﾝCD)の取得処理。
     *
     * @return string [M_勤怠集計表ﾊﾟﾀｰﾝ詳細].MAX(ﾊﾟﾀｰﾝCD)
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException データ無し時
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function selectKintaiTotalMaxPatternCode(): string
    {
        $sql = <<<SQL
SELECT
  CASE WHEN MAX([ﾊﾟﾀｰﾝCD]) IS NULL THEN 1 ELSE MAX([ﾊﾟﾀｰﾝCD]) + 1 END AS ﾊﾟﾀｰﾝCD
FROM
  M_勤怠集計表ﾊﾟﾀｰﾝ詳細 WITH(NOLOCK)
WHERE
  企業CD = :kigyoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        return $stmt->selectFirstData();
    }

    /**
     * [M_勤怠集計表ﾊﾟﾀｰﾝ詳細]の登録処理。
     *
     * @param string $patternCode    ﾊﾟﾀｰﾝCD
     * @param string $displayOrder   表示順
     * @param string $itemCode       項目CD
     * @param string $createDateTime 作成日時
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function insertKintaiTotalPatternDetail(string $patternCode, string $displayOrder, string $itemCode, string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO M_勤怠集計表ﾊﾟﾀｰﾝ詳細 (
企業CD
, ﾊﾟﾀｰﾝCD
, 表示順
, 項目CD
, ﾕｰｻﾞID
, 更新日付
) VALUES (
:kigyoCode
, :patternCode
, :displayOrder
, :itemCode
, :userId
, :createDateTime
)
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('patternCode', $patternCode);
        $stmt->bindIntValue('displayOrder', $displayOrder);
        $stmt->bindIntValue('itemCode', $itemCode);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        //INSERT実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [M_勤怠集計表ﾊﾟﾀｰﾝ]の更新処理。
     *
     * @param string $patternCode    ﾊﾟﾀｰﾝCD
     * @param string $patternName    ﾊﾟﾀｰﾝ名称
     * @param string $createDateTime 作成日時
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function updateKintaiTotalPattern(string $patternCode, string $patternName, string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE M_勤怠集計表ﾊﾟﾀｰﾝ SET
ﾊﾟﾀｰﾝ名称 = :patternName
, ﾕｰｻﾞID = :userId
, 更新日付 = :createDateTime
WHERE
  企業CD = :kigyoCode
  AND ﾊﾟﾀｰﾝCD = :patternCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('patternCode', $patternCode);
        $stmt->bindStrValue('patternName', $patternName);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        //UPDATE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [M_勤怠集計表ﾊﾟﾀｰﾝ詳細]の更新処理。
     *
     * @param string $patternCode    ﾊﾟﾀｰﾝCD
     * @param string $displayOrder   表示順
     * @param string $itemCode       項目CD
     * @param string $createDateTime 作成日時
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function updateKintaiTotalPatternDetail(string $patternCode, string $displayOrder, string $itemCode, string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE M_勤怠集計表ﾊﾟﾀｰﾝ詳細 SET
項目CD = :itemCode
, ﾕｰｻﾞID = :userId
, 更新日付 = :createDateTime
WHERE
  企業CD = :kigyoCode
  AND ﾊﾟﾀｰﾝCD = :patternCode
  AND 表示順 = :displayOrder
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('patternCode', $patternCode);
        $stmt->bindIntValue('displayOrder', $displayOrder);
        $stmt->bindIntValue('itemCode', $itemCode);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        //UPDATE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [M_勤怠集計表ﾊﾟﾀｰﾝ]の削除処理。
     *
     * @param string $patternCode ﾊﾟﾀｰﾝCD
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function deleteKintaiTotalPattern(string $patternCode): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM dbo.M_勤怠集計表ﾊﾟﾀｰﾝ
WHERE
  dbo.M_勤怠集計表ﾊﾟﾀｰﾝ.企業CD = :kigyoCode
  AND dbo.M_勤怠集計表ﾊﾟﾀｰﾝ.ﾊﾟﾀｰﾝCD = :patternCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('patternCode', $patternCode);
        //DELETE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [M_勤怠集計表ﾊﾟﾀｰﾝ詳細]の削除処理。
     *
     * @param string $patternCode ﾊﾟﾀｰﾝCD
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function deleteKintaiTotalPatternDetail(string $patternCode): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM dbo.M_勤怠集計表ﾊﾟﾀｰﾝ詳細
WHERE
  dbo.M_勤怠集計表ﾊﾟﾀｰﾝ詳細.企業CD = :kigyoCode
  AND dbo.M_勤怠集計表ﾊﾟﾀｰﾝ詳細.ﾊﾟﾀｰﾝCD = :patternCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('patternCode', $patternCode);
        //DELETE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * 改ページリスト取得処理。
     *
     * @param string $sortList       ソート(改頁)順
     * @param string $createDateTime 作成日時
     * @return array [id => varcharValue] とした形式の配列
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectNewPageKeyList(string $sortList, string $createDateTime): array
    {
        //SQL構築
        $sql = ' SELECT DISTINCT';
        $sql .= '  改ページキー';
        switch ($sortList) {
            case self::SORT_TENPO_SHAIN_KUBUN:
                //ソート(改頁)順：店舗(改頁), 従業員区分
            case self::SORT_TENPO_SHAIN_CODE:
                //ソート(改頁)順：店舗(改頁), 従業員コード
                $sql .= " , '店舗名：' + 店舗名称 AS 改ページ名";
                break;
            case self::SORT_TENPO_BUSHO_SHAIN_KUBUN:
                //ソート(改頁)順：店舗, 部署(改頁), 従業員区分
            case self::SORT_TENPO_BUSHO_SHAIN_CODE:
                //ソート(改頁)順：店舗, 部署(改頁), 従業員コード
                $sql .= " , '店舗名：' + 店舗名称 + ' 部署名：' + 部署名称 AS 改ページ名";
                break;
            case self::SORT_TENPO_BUSHO_KANRI_SHAIN_KUBUN:
                //ソート(改頁)順：店舗, 部署, 管理区分(改頁), 従業員区分
            case self::SORT_TENPO_BUSHO_KANRI_SHAIN_CODE:
                //ソート(改頁)順：店舗, 部署, 管理区分(改頁), 従業員コード
                $sql .= " , '店舗名：' + 店舗名称 + ' 部署名：' + 部署名称 + ' 区分名：' + CASE WHEN 管理区分名称 = '' THEN '未設定' ELSE 管理区分名称 END AS 改ページ名";
                break;
        }
        $sql .= ' FROM SVB_勤怠集計表_従業員 WITH(NOLOCK)';
        $sql .= ' WHERE';
        $sql .= '   作成日時 = :createDateTime';
        $sql .= '   AND AspitID = :aspitID';
        $sql .= '  ORDER BY 改ページキー';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        //key-value取得
        return $stmt->selectKeyValueData();
    }

    /**
     * 明細出力データの取得処理。
     *
     * @param array  $criteria   検索条件
     * @param string $newPageKey 改ページキー
     * @return array [項目名 => 値]形式の２次元配列。
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectKintaiTotalDataList(array $criteria, string $newPageKey): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  SVB_勤怠集計表_従業員.*
  , CASE WHEN SVB_勤怠集計表_従業員.応援区分 < 2 THEN 0 ELSE 1 END AS 応援出力区分
  , WK.rowSpan_社員
  , WK.rowSpan_適用区分
  , CASE WHEN SVB_勤怠集計表_従業員.適用区分 = 99 AND 応援区分 = 1 THEN 0 ELSE SVB_勤怠集計表_従業員.ｶｳﾝﾄ1回数 END AS ｶｳﾝﾄ1回数_集計用
  , CASE WHEN SVB_勤怠集計表_従業員.適用区分 = 99 AND 応援区分 = 1 THEN 0 ELSE SVB_勤怠集計表_従業員.ｶｳﾝﾄ1金額 END AS ｶｳﾝﾄ1金額_集計用
  , CASE WHEN SVB_勤怠集計表_従業員.適用区分 = 99 AND 応援区分 = 1 THEN 0 ELSE SVB_勤怠集計表_従業員.ｶｳﾝﾄ2回数 END AS ｶｳﾝﾄ2回数_集計用
  , CASE WHEN SVB_勤怠集計表_従業員.適用区分 = 99 AND 応援区分 = 1 THEN 0 ELSE SVB_勤怠集計表_従業員.ｶｳﾝﾄ2金額 END AS ｶｳﾝﾄ2金額_集計用
  , CASE WHEN SVB_勤怠集計表_従業員.適用区分 = 99 AND 応援区分 = 1 THEN 0 ELSE SVB_勤怠集計表_従業員.ｶｳﾝﾄ3回数 END AS ｶｳﾝﾄ3回数_集計用
  , CASE WHEN SVB_勤怠集計表_従業員.適用区分 = 99 AND 応援区分 = 1 THEN 0 ELSE SVB_勤怠集計表_従業員.ｶｳﾝﾄ3金額 END AS ｶｳﾝﾄ3金額_集計用
  , CASE WHEN SVB_勤怠集計表_従業員.適用区分 = 99 AND 応援区分 = 1 THEN 0 ELSE SVB_勤怠集計表_従業員.ｶｳﾝﾄ4回数 END AS ｶｳﾝﾄ4回数_集計用
  , CASE WHEN SVB_勤怠集計表_従業員.適用区分 = 99 AND 応援区分 = 1 THEN 0 ELSE SVB_勤怠集計表_従業員.ｶｳﾝﾄ4金額 END AS ｶｳﾝﾄ4金額_集計用
  , CASE WHEN SVB_勤怠集計表_従業員.適用区分 = 99 AND 応援区分 = 1 THEN 0 ELSE SVB_勤怠集計表_従業員.ｶｳﾝﾄ5回数 END AS ｶｳﾝﾄ5回数_集計用
  , CASE WHEN SVB_勤怠集計表_従業員.適用区分 = 99 AND 応援区分 = 1 THEN 0 ELSE SVB_勤怠集計表_従業員.ｶｳﾝﾄ5金額 END AS ｶｳﾝﾄ5金額_集計用
  , CASE WHEN SVB_勤怠集計表_従業員.適用区分 = 99 AND 応援区分 = 1 THEN 0 ELSE SVB_勤怠集計表_従業員.ｶｳﾝﾄ金額合計 END AS ｶｳﾝﾄ金額合計_集計用
  , CASE WHEN SVB_勤怠集計表_従業員.適用区分 = 99 AND 応援区分 = 1 THEN 0 ELSE SVB_勤怠集計表_従業員.交通費 END AS 交通費_集計用
  , CASE WHEN SVB_勤怠集計表_従業員.適用区分 = 0 THEN SVB_勤怠集計表_従業員.勤怠申請件数 ELSE 0 END AS 勤怠申請件数_表示集計用
FROM SVB_勤怠集計表_従業員 WITH(NOLOCK)
  LEFT JOIN (
    SELECT
      作成日時
      , AspitID
      , 改ページキー
      , 社員CD
      , 社員区分
      , SUM(CASE WHEN 適用区分 = 99 AND 応援区分 = 2 THEN 0 ELSE 1 END) AS rowSpan_社員
      , SUM(CASE WHEN 適用区分 = 99 THEN 0 ELSE 1 END) AS rowSpan_適用区分
    FROM SVB_勤怠集計表_従業員 WITH(NOLOCK)
    GROUP BY
      作成日時
      , AspitID
      , 改ページキー
      , 社員CD
      , 社員区分
  ) AS WK
    ON SVB_勤怠集計表_従業員.作成日時 = WK.作成日時
    AND SVB_勤怠集計表_従業員.AspitID = WK.AspitID
    AND SVB_勤怠集計表_従業員.改ページキー = WK.改ページキー
    AND SVB_勤怠集計表_従業員.社員CD = WK.社員CD
    AND SVB_勤怠集計表_従業員.社員区分 = WK.社員区分
WHERE
  SVB_勤怠集計表_従業員.作成日時 = :createDateTime
  AND SVB_勤怠集計表_従業員.AspitID = :aspitID
  AND SVB_勤怠集計表_従業員.改ページキー = :newPageKey
ORDER BY
  CASE WHEN SVB_勤怠集計表_従業員.企業CD = :kigyoCode THEN 0 ELSE SVB_勤怠集計表_従業員.企業CD END
  , SVB_勤怠集計表_従業員.店舗CD
  , 応援出力区分
SQL;
        switch ($criteria['sortList']) {
            case self::SORT_TENPO_SHAIN_KUBUN:
                //ソート(改頁)順：店舗(改頁), 従業員区分
                $sql .= ' , SVB_勤怠集計表_従業員.社員区分, SVB_勤怠集計表_従業員.表示用社員CD';
                break;
            case self::SORT_TENPO_SHAIN_CODE:
                //ソート(改頁)順：店舗(改頁), 従業員コード
                $sql .= ' , SVB_勤怠集計表_従業員.表示用社員CD';
                break;
            case self::SORT_TENPO_BUSHO_SHAIN_KUBUN:
                //ソート(改頁)順：店舗, 部署(改頁), 従業員区分
                $sql .= ' , SVB_勤怠集計表_従業員.部署表示順, SVB_勤怠集計表_従業員.部署CD, SVB_勤怠集計表_従業員.社員区分, SVB_勤怠集計表_従業員.表示用社員CD';
                break;
            case self::SORT_TENPO_BUSHO_SHAIN_CODE:
                //ソート(改頁)順：店舗, 部署(改頁), 従業員コード
                $sql .= ' , SVB_勤怠集計表_従業員.部署表示順, SVB_勤怠集計表_従業員.部署CD, SVB_勤怠集計表_従業員.表示用社員CD';
                break;
            case self::SORT_TENPO_BUSHO_KANRI_SHAIN_KUBUN:
                //ソート(改頁)順：店舗, 部署, 管理区分(改頁), 従業員区分
                $sql .= ' , SVB_勤怠集計表_従業員.部署表示順, SVB_勤怠集計表_従業員.部署CD, SVB_勤怠集計表_従業員.管理区分, SVB_勤怠集計表_従業員.社員区分, SVB_勤怠集計表_従業員.表示用社員CD';
                break;
            case self::SORT_TENPO_BUSHO_KANRI_SHAIN_CODE:
                //ソート(改頁)順：店舗, 部署, 管理区分(改頁), 従業員コード
                $sql .= ' , SVB_勤怠集計表_従業員.部署表示順, SVB_勤怠集計表_従業員.部署CD, SVB_勤怠集計表_従業員.管理区分, SVB_勤怠集計表_従業員.表示用社員CD';
                break;
        }
        $sql .= ' , 適用区分';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $criteria['createDateTime']);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindStrValue('newPageKey', $newPageKey);
        $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * [SVB_勤怠集計表_従業員_検索条件]の削除処理。
     *
     * @param string $createDateTime 作成日時
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteKintaiTotal_shain_searchConditions(string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].SVB_勤怠集計表_従業員_検索条件
WHERE [dbo].SVB_勤怠集計表_従業員_検索条件.作成日時 = :createDateTime
AND [dbo].SVB_勤怠集計表_従業員_検索条件.AspitID = :aspitID
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        //DELETE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [SVB_勤怠集計表_従業員_検索条件]の登録処理。
     *
     * @param array $criteria 検索条件
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertKintaiTotal_shain_searchConditions(array $criteria): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO SVB_勤怠集計表_従業員_検索条件 (
作成日時
, AspitID
, 日付指定
, 月度
, 日付From
, 日付To
, 企業CD
, 管理区分条件
, 管理区分1
, 管理区分2
, 管理区分3
, 従業員区分
, 応援表示区分
, 表示検索データ
, 交通費表示区分
, カウント金額表示区分
, 人件費警告表示区分
, 人件費警告金額入力
, 人件費警告金額From
, 人件費警告金額To
, ソート順
, 帳票出力フォーマット
, 出力項目1
, 出力項目2
, 出力項目3
) VALUES (
:createDateTime
, :aspitID
, :dateMethod
, :getsudo
, :dateFrom
, :dateTo
, :kigyoCode
, :kanriKubunConditions
, :kanriKubun1
, :kanriKubun2
, :kanriKubun3
, :shainKubun
, :ouen
, :displayTargetData
, :trafficCost
, :countKingaku
, :personalCostWarning
, :personalCostKingakuInput
, :personalCostKingakuFrom
, :personalCostKingakuTo
, :sortList
, :pdfFormatList
, :itemName1
, :itemName2
, :itemName3
)
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $criteria['createDateTime']);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindIntValue('dateMethod', $criteria['dateMethod']);
        $stmt->bindStrValue('getsudo', $criteria['targetGetsudo']);
        $stmt->bindStrValue('dateFrom', $criteria['targetDateFrom']);
        $stmt->bindStrValue('dateTo', $criteria['targetDateTo']);
        $stmt->bindIntValue('kigyoCode', $criteria['kigyo']);
        $stmt->bindIntValue('kanriKubunConditions', $criteria['kanriKubunConditions']);
        $stmt->bindIntValue('kanriKubun1', $criteria['kanriKubun1']);
        $stmt->bindIntValue('kanriKubun2', $criteria['kanriKubun2']);
        $stmt->bindIntValue('kanriKubun3', $criteria['kanriKubun3']);
        $stmt->bindIntValue('shainKubun', $criteria['shainKubun']);
        $stmt->bindIntValue('ouen', $criteria['ouen']);
        $stmt->bindIntValue('displayTargetData', $criteria['displayTargetData']);
        $stmt->bindIntValue('trafficCost', $criteria['trafficCost']);
        $stmt->bindIntValue('countKingaku', $criteria['countKingaku']);
        $stmt->bindIntValue('displayTargetData', $criteria['displayTargetData']);
        $stmt->bindIntValue('personalCostWarning', $criteria['personalCostWarning']);
        $stmt->bindIntValue('personalCostKingakuInput', $criteria['personalCostKingakuInput']);
        $stmt->bindIntValue('personalCostKingakuFrom', $criteria['personalCostKingakuFrom']);
        $stmt->bindIntValue('personalCostKingakuTo', $criteria['personalCostKingakuTo']);
        $stmt->bindIntValue('sortList', $criteria['sortList']);
        $stmt->bindIntValue('pdfFormatList', $criteria['pdfFormatList']);
        $stmt->bindStrValue('itemName1', $criteria['itemName1']);
        $stmt->bindStrValue('itemName2', $criteria['itemName2']);
        $stmt->bindStrValue('itemName3', $criteria['itemName3']);
        //INSERT実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [W_抽出条件_選択店舗]の削除処理。
     *
     * @param string $createDateTime 作成日時
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteWorkCriteriaSearchTenpo(string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].W_抽出条件_選択店舗
WHERE [dbo].W_抽出条件_選択店舗.作成日時 = :createDateTime
AND [dbo].W_抽出条件_選択店舗.AspitID = :aspitID
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        //DELETE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [W_抽出条件_選択店舗]の登録処理。
     *
     * @param string $kigyoCode      企業CD
     * @param string $tenpoCode      店舗CD
     * @param string $createDateTime 作成日時
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function insertWorkCriteriaSearchTenpo(string $kigyoCode, string $tenpoCode, string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO W_抽出条件_選択店舗 (
作成日時
, AspitID
, 選択企業CD
, 選択店舗CD
) VALUES (
:createDateTime
, :aspitID
, :kigyoCode
, :tenpoCode
)
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        //INSERT実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [W_抽出条件_選択部署]の削除処理。
     *
     * @param string $createDateTime 作成日時
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteWorkCriteriaSearchBusho(string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].W_抽出条件_選択部署
WHERE [dbo].W_抽出条件_選択部署.作成日時 = :createDateTime
AND [dbo].W_抽出条件_選択部署.AspitID = :aspitID
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        //DELETE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [W_抽出条件_選択部署]の登録処理。
     *
     * @param string $kigyoCode      企業CD
     * @param string $bushoCode      部署CD
     * @param string $createDateTime 作成日時
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function insertWorkCriteriaSearchBusho(string $kigyoCode, string $bushoCode, string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO W_抽出条件_選択部署 (
作成日時
, AspitID
, 選択企業CD
, 選択部署CD
) VALUES (
:createDateTime
, :aspitID
, :kigyoCode
, :bushoCode
)
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('bushoCode', $bushoCode);
        //INSERT実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [W_抽出条件_選択管理区分]の削除処理。
     *
     * @param string $createDateTime 作成日時
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteWorkCriteriaSearchKanriKubun(string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].W_抽出条件_選択管理区分
WHERE [dbo].W_抽出条件_選択管理区分.作成日時 = :createDateTime
AND [dbo].W_抽出条件_選択管理区分.AspitID = :aspitID
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        //DELETE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [W_抽出条件_選択管理区分]の登録処理。
     *
     * @param string $kigyoCode      企業CD
     * @param string $kanriKubunCode 管理区分CD
     * @param string $createDateTime 作成日時
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function insertWorkCriteriaSearchKanriKubun(string $kigyoCode, string $kanriKubunCode, string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO W_抽出条件_選択管理区分 (
作成日時
, AspitID
, 選択企業CD
, 選択管理区分
) VALUES (
:createDateTime
, :aspitID
, :kigyoCode
, :kanriKubunCode
)
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('kanriKubunCode', $kanriKubunCode);
        //INSERT実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [L_勤怠集計表_従業員_履歴ログ]の登録処理。
     *
     * @param string $fcMode         FCﾓｰﾄﾞ
     * @param string $executeKubun   実行区分
     * @param string $createDateTime 作成日時
     * @param string $aspitID        AspitID
     * @param string $newPageKey     検索改ページキー
     * @param array  $outputFormat   出力形式
     * @return string [L_勤怠集計表_従業員_履歴ログ].[処理ID]
     * @throws AspitDatabaseArgumentException
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitUnexpectedException
     */
    public function insertKintaiTotal_shain_log(string $fcMode, string $executeKubun, string $createDateTime, array $outputFormat, string $aspitID = '', string $newPageKey = ''): string
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO L_勤怠集計表_従業員_履歴ログ (
作成日時
, AspitID
, ProgramId
, 実行ﾕｰｻﾞID
, 起動元
, ComType
, WkComType
, WkComCD
, WkBrcCD
, 処理ｽﾃｰﾀｽ
, 処理ｽﾃｰﾀｽ名称
, ﾌｧｲﾙ名称
, 保存先ﾌｧｲﾙﾊﾟｽ
, 実行区分
, 検索改ページキー
, 出力形式_ページ番号
, 出力形式_日付
, 出力形式_時刻
) VALUES (
:createDateTime
, :aspitID
, :programId
, :userId
, :fcMode
, :logonUserType
, :workUserType
, :workComCode
, :workBrcCode
, :shoriStatus
, :shoriStatusName
, :file_Name
, :file_Path
, :executeKubun
, :newPageKey
, :outputFormatPageNumber
, :outputFormatDate
, :outputFormatTime
)
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        if ($aspitID === '') {
            $stmt->bindStrValue('aspitID', $this->getAspitID());
        } else {
            $stmt->bindStrValue('aspitID', $aspitID);
        }
        $stmt->bindStrValue('programId', $this->programId);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindIntValue('fcMode', $fcMode);
        $stmt->bindIntValue('logonUserType', $this->getAspitSession()->logonUserType());
        $stmt->bindIntValue('workUserType', $this->getAspitSession()->workUserType());
        $stmt->bindIntValue('workComCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('workBrcCode', $this->getAspitSession()->workBrcCode());
        $stmt->bindStrValue('shoriStatusName', '処理開始');
        $stmt->bindIntValue('shoriStatus', self::SHORI_STATUS_START);
        $stmt->bindStrValue('file_Name', '');
        $stmt->bindStrValue('file_Path', '');
        $stmt->bindIntValue('executeKubun', $executeKubun);
        $stmt->bindStrValue('newPageKey', $newPageKey);
        $stmt->bindStrValue('outputFormatPageNumber', $outputFormat['出力形式_ページ番号']);
        $stmt->bindStrValue('outputFormatDate', $outputFormat['出力形式_日付']);
        $stmt->bindStrValue('outputFormatTime', $outputFormat['出力形式_時刻']);
        //INSERT実行
        $rowCount = $stmt->executeSql();
        if ($rowCount > 0) {
            //処理IDの取得
            $shoriId = $this->conn->lastInsertId();
            $stmt = NULL;
            return $shoriId;
        } else {
            throw new AspitUnexpectedException();
        }
    }

    /**
     * [L_出力履歴ログ_検索条件F]の登録処理。
     *
     * @param string $shoriId        処理ID
     * @param string $displayOrder   表示順
     * @param string $createDateTime 作成日時
     * @param array  $searchData     検索条件
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function insertKintaiTotal_shain_log_searchConditions(string $shoriId, string $displayOrder, string $createDateTime, array $searchData): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO L_出力履歴ログ_検索条件F (
処理ID
, ProgramId
, 表示順
, 検索条件名
, 検索条件値
, 作成日時
) VALUES (
:shoriId
, :programId
, :displayOrder
, :searchName
, :searchValue
, :createDateTime
)
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        $stmt->bindStrValue('programId', $this->programId);
        $stmt->bindIntValue('displayOrder', $displayOrder);
        $stmt->bindStrValue('searchName', $searchData['検索条件名']);
        $stmt->bindStrValue('searchValue', $searchData['検索条件値']);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        //INSERT実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [L_勤怠集計表_従業員_履歴ログ]の取得処理。
     *
     * @param string $createDateTime 作成日時
     * @return array
     * @throws AspitDatabaseException
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function selectSearchLog(string $createDateTime): array
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT
 処理ID
,実行区分
,作成日時
,実行ﾕｰｻﾞID
,処理ｽﾃｰﾀｽ名称
,処理ｽﾃｰﾀｽ
,ﾌｧｲﾙ名称
,保存先ﾌｧｲﾙﾊﾟｽ
 FROM L_勤怠集計表_従業員_履歴ログ WITH(NOLOCK)
WHERE 作成日時 >= :createDateTime
 AND 実行区分 <> :executeKubun
 AND WkComCD = :wkComCD
 AND WkBrcCD = :wkBrcCD
SQL;
        if ($aspitSession->logonUserType() === UserType::ASPIT) {
            //管理者ログオン
            $sql .= ' AND WkComType = :wkComType';
        } else {
            $sql .= ' AND ComType = :comType';
        }
        $sql .= ' ORDER BY 作成日時 DESC';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        if ($aspitSession->logonUserType() === UserType::ASPIT) {
            //管理者ログオン
            $stmt->bindIntValue('wkComType', $aspitSession->workUserType());
        } else {
            $stmt->bindIntValue('comType', $aspitSession->logonUserType());
        }
        $stmt->bindIntValue('wkComCD', $aspitSession->workComCode());
        $stmt->bindIntValue('wkBrcCD', $aspitSession->workBrcCode());
        $stmt->bindIntValue('executeKubun', self::EXECUTE_KUBUN_SEARCH_EXECUTE);
        return $stmt->selectArrayData();
    }

    /**
     * [L_出力履歴ログ_検索条件F]の取得処理。
     *
     * @param string $createDateTime 作成日時
     * @return array
     * @throws AspitDatabaseException
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function selectSearchCondition(string $createDateTime): array
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT
 処理ID
,表示順
,検索条件名
,検索条件値
 FROM L_出力履歴ログ_検索条件F WITH(NOLOCK)
SQL;
        $sql .= ' WHERE EXISTS';
        $sql .= '   (SELECT * FROM  L_勤怠集計表_従業員_履歴ログ WITH(NOLOCK)';
        $sql .= '      WHERE 処理ID = L_出力履歴ログ_検索条件F.処理ID';
        $sql .= '      AND ProgramId = L_出力履歴ログ_検索条件F.ProgramId';
        $sql .= '      AND 作成日時 >= :createDateTime';
        $sql .= '      AND 実行区分 <> :executeKubun';
        if ($aspitSession->logonUserType() === UserType::ASPIT) {
            //管理者ログオン
            $sql .= ' AND WkComType = :wkComType';
        } else {
            $sql .= ' AND ComType = :comType';
        }
        $sql .= '      AND WkComCD = :wkComCD';
        $sql .= '      AND WkBrcCD = :wkBrcCD';
        $sql .= '   )';
        $sql .= ' ORDER BY 処理ID DESC, 表示順';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        if ($aspitSession->logonUserType() === UserType::ASPIT) {
            //管理者ログオン
            $stmt->bindIntValue('wkComType', $aspitSession->workUserType());
        } else {
            $stmt->bindIntValue('comType', $aspitSession->logonUserType());
        }
        $stmt->bindIntValue('wkComCD', $aspitSession->workComCode());
        $stmt->bindIntValue('wkBrcCD', $aspitSession->workBrcCode());
        $stmt->bindIntValue('executeKubun', self::EXECUTE_KUBUN_SEARCH_EXECUTE);
        return $stmt->selectArrayData();
    }

    /**
     * [L_勤怠集計表_従業員_履歴ログ].[処理ｽﾃｰﾀｽ]の取得処理。
     *
     * @param string $shoriId [L_勤怠集計表_従業員_履歴ログ].[処理ID]
     * @return string          処理ｽﾃｰﾀｽ
     * @throws AspitDatabaseException
     * @throws AspitNoRecordException
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function selectShoriStatus(string $shoriId): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT
処理ｽﾃｰﾀｽ
 FROM L_勤怠集計表_従業員_履歴ログ WITH(NOLOCK)
 WHERE 処理ID = :shoriId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        return $stmt->selectFirstData();
    }

    /**
     * [SVB_勤怠実績一覧表_検索条件]の削除処理。
     *
     * @param string $createDateTime 作成日時
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteKintaiResultList_searchConditions(string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].SVB_勤怠実績一覧表_検索条件
WHERE [dbo].SVB_勤怠実績一覧表_検索条件.作成日時 = :createDateTime
AND [dbo].SVB_勤怠実績一覧表_検索条件.AspitID = :aspitID
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        //DELETE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [SVB_勤怠実績一覧表_検索条件]の登録処理。
     *
     * @param array $criteria 検索条件
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertKintaiResultList_searchConditions(array $criteria): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO SVB_勤怠実績一覧表_検索条件 (
作成日時
, AspitID
, 起動元
, WkComType
, WkComCD
, WkBrcCD
, 検索条件
, 月度
, 日付From
, 日付To
, 企業CD
, 表示用社員CD
) VALUES (
:createDateTime
, :aspitID
, :fcMode
, :workUserType
, :workComCode
, :workBrcCode
, :searchConditions
, :getsudo
, :dateFrom
, :dateTo
, :kigyoCode
, :displayShainCode
)
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $criteria['createDateTime']);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindIntValue('fcMode', $criteria['fcMode']);
        $stmt->bindIntValue('workUserType', $this->getAspitSession()->workUserType());
        $stmt->bindIntValue('workComCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('workBrcCode', $this->getAspitSession()->workBrcCode());
        $stmt->bindIntValue('searchConditions', $criteria['searchConditions']);
        $stmt->bindStrValue('getsudo', $criteria['targetGetsudo']);
        $stmt->bindStrValue('dateFrom', $criteria['targetDateFrom']);
        $stmt->bindStrValue('dateTo', $criteria['targetDateTo']);
        $stmt->bindIntValue('kigyoCode', $criteria['kigyoCode']);
        $stmt->bindIntValue('displayShainCode', $criteria['displayShainCode']);
        //INSERT実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [L_勤怠実績一覧表_履歴ログ]の登録処理。
     *
     * @param string $fcMode         FCﾓｰﾄﾞ
     * @param string $executeKubun   実行区分
     * @param string $createDateTime 作成日時
     * @param array  $outputFormat   出力形式
     * @return string [L_勤怠実績一覧表_履歴ログ].[処理ID]
     * @throws AspitDatabaseArgumentException
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitUnexpectedException
     */
    public function insertKintaiResultList_log(string $fcMode, string $executeKubun, string $createDateTime, array $outputFormat): string
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO L_勤怠実績一覧表_履歴ログ (
作成日時
, AspitID
, ProgramId
, 実行ﾕｰｻﾞID
, 起動元
, ComType
, WkComType
, WkComCD
, WkBrcCD
, 処理ｽﾃｰﾀｽ
, 処理ｽﾃｰﾀｽ名称
, ﾌｧｲﾙ名称
, 保存先ﾌｧｲﾙﾊﾟｽ
, 実行区分
, 出力形式_ページ番号
, 出力形式_日付
, 出力形式_時刻
) VALUES (
:createDateTime
, :aspitID
, :programId
, :userId
, :fcMode
, :logonUserType
, :workUserType
, :workComCode
, :workBrcCode
, :shoriStatus
, :shoriStatusName
, :file_Name
, :file_Path
, :executeKubun
, :outputFormatPageNumber
, :outputFormatDate
, :outputFormatTime
)
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindStrValue('programId', $this->programId);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindIntValue('fcMode', $fcMode);
        $stmt->bindIntValue('logonUserType', $this->getAspitSession()->logonUserType());
        $stmt->bindIntValue('workUserType', $this->getAspitSession()->workUserType());
        $stmt->bindIntValue('workComCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('workBrcCode', $this->getAspitSession()->workBrcCode());
        $stmt->bindStrValue('shoriStatusName', '処理開始');
        $stmt->bindIntValue('shoriStatus', self::SHORI_STATUS_START);
        $stmt->bindStrValue('file_Name', '');
        $stmt->bindStrValue('file_Path', '');
        $stmt->bindIntValue('executeKubun', $executeKubun);
        $stmt->bindStrValue('outputFormatPageNumber', $outputFormat['出力形式_ページ番号']);
        $stmt->bindStrValue('outputFormatDate', $outputFormat['出力形式_日付']);
        $stmt->bindStrValue('outputFormatTime', $outputFormat['出力形式_時刻']);
        //INSERT実行
        $rowCount = $stmt->executeSql();
        if ($rowCount > 0) {
            //処理IDの取得
            $shoriId = $this->conn->lastInsertId();
            $stmt = NULL;
            return $shoriId;
        } else {
            throw new AspitUnexpectedException();
        }
    }

    /**
     * [L_勤怠実績一覧表_履歴ログ_検索条件]の登録処理。
     *
     * @param string $shoriId        処理ID
     * @param string $displayOrder   表示順
     * @param string $createDateTime 作成日時
     * @param array  $searchData     検索条件
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function insertKintaiResultList_log_searchConditions(string $shoriId, string $displayOrder, string $createDateTime, array $searchData): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO L_勤怠実績一覧表_履歴ログ_検索条件 (
処理ID
, 表示順
, 検索条件名
, 検索条件値
, 作成日時
) VALUES (
:shoriId
, :displayOrder
, :searchName
, :searchValue
, :createDateTime
)
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        $stmt->bindIntValue('displayOrder', $displayOrder);
        $stmt->bindStrValue('searchName', $searchData['検索条件名']);
        $stmt->bindStrValue('searchValue', $searchData['検索条件値']);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        //INSERT実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [L_勤怠集計表_従業員_履歴ログ]レコード取得処理。
     * @param string $shoriId
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException
     */
    public function selectKintaiTotal_shain_log(string $shoriId): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  ﾌｧｲﾙ名称
  , 作成日時 
  , 処理ｽﾃｰﾀｽ
FROM L_勤怠集計表_従業員_履歴ログ WITH(NOLOCK)
WHERE
  処理ID = :shoriId 
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('shoriId', $shoriId);
        return $stmt->selectFirstRow();
    }

    /**
     * [L_勤怠実績一覧表_履歴ログ]レコード取得処理。
     * @param string $shoriId
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException
     */
    public function selectKintaiResultList_log(string $shoriId): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  ﾌｧｲﾙ名称
  , 作成日時 
  , 処理ｽﾃｰﾀｽ
FROM L_勤怠実績一覧表_履歴ログ WITH(NOLOCK)
WHERE
  処理ID = :shoriId 
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('shoriId', $shoriId);
        return $stmt->selectFirstRow();
    }

    /**
     * [L_出力履歴ログ_検索条件F]の登録処理。
     *
     * @param string $shoriId_insert 登録用の処理ID
     * @param string $shoriId_search 検索時の処理ID
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function insertDataOutputLog(string $shoriId_insert, string $shoriId_search): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO L_出力履歴ログ_検索条件F (
  処理ID
  , ProgramId
  , 表示順
  , 検索条件名
  , 検索条件値 
) SELECT
  :shoriId_insert AS 処理ID
  , ProgramId
  , 表示順
  , 検索条件名
  , 検索条件値 
FROM L_出力履歴ログ_検索条件F WITH (NOLOCK) 
WHERE
  処理ID = :shoriId_search
  AND ProgramId = :programId
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId_insert', $shoriId_insert);
        $stmt->bindIntValue('shoriId_search', $shoriId_search);
        $stmt->bindStrValue('programId', $this->programId);
        //INSERT実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [L_出力履歴ログ_検索条件F]の取得処理。
     *
     * @param string $shoriId
     * @return array [id => varcharValue] とした形式の配列
     * @throws AspitDatabaseException DBエラー発生時。
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function selectSearchData(string $shoriId): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  検索条件名
  , 検索条件値 
FROM L_出力履歴ログ_検索条件F WITH (NOLOCK) 
WHERE
  処理ID = :shoriId
  AND ProgramId = :programId
ORDER BY
  表示順
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        $stmt->bindStrValue('programId', $this->programId);
        //key-value取得
        return $stmt->selectKeyValueData();
    }

    /**
     * [L_出力履歴ログ_検索条件F]の更新処理。
     *
     * @param string $shoriId      処理ID
     * @param string $displayOrder 表示順
     * @param string $searchValue  検索条件値
     * @return int
     * @throws AspitDatabaseArgumentException
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateKintaiTotal_shain_log_searchConditions(string $shoriId, string $displayOrder, string $searchValue): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE L_出力履歴ログ_検索条件F SET
検索条件値 = :searchValue
WHERE 処理ID = :shoriId
  AND ProgramId = :programId
  AND 表示順 = :displayOrder
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('searchValue', $searchValue);
        $stmt->bindIntValue('shoriId', $shoriId);
        $stmt->bindStrValue('programId', $this->programId);
        $stmt->bindIntValue('displayOrder', $displayOrder);
        //UPDATE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [M_ユーザ別画面別帳票表示設定]の取得処理。
     *
     * @param string $programId ProgramID
     * @return array [M_ユーザ別画面別帳票表示設定]のデータ
     * @throws AspitDatabaseArgumentException
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException データ無し時
     */
    public function selectOutputFormat(string $programId): array
    {
        $sql = <<<SQL
SELECT
  出力形式_ページ番号
  , 出力形式_日付
  , 出力形式_時刻
FROM M_ユーザ別画面別帳票表示設定 WITH (NOLOCK)
WHERE
  企業CD = :workComCode
  AND ﾕｰｻﾞID = :userId
  AND ProgramID = :programId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('programId', $programId);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindIntValue('workComCode', $this->getAspitSession()->workComCode());
        return $stmt->selectFirstRow();
    }

    /**
     * [SVB_勤怠集計表_従業員_検索条件]の取得処理。
     *
     * @param string $createDateTime 作成日時
     * @param string $aspitID        AspitID
     * @return array [SVB_勤怠集計表_従業員_検索条件]のデータ
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException データ無し時
     */
    public function selectSearchDataDefault(string $createDateTime, string $aspitID): array
    {
        $sql = <<<SQL
SELECT
  *
FROM SVB_勤怠集計表_従業員_検索条件 WITH (NOLOCK)
WHERE
  作成日時 = :createDateTime
  AND AspitID = :aspitID
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $aspitID);
        return $stmt->selectFirstRow();
    }
}