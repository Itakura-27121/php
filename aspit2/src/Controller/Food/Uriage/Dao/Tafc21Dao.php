<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Uriage\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;

/**
 * 「売上データアップロード - フォーマット設定」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 18.3.28  No.17_016 売上データアップロード(s-582) 新規作成 by 藤本
 */
class Tafc21Dao extends BaseAspitFoodDao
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

    /**
     * ログオン企業CDの返却。
     *
     * @return string ログオン企業CD。
     */
    public function getWorkComCode(): string
    {
        return $this->getAspitSession()->workComCode();
    }

    /**
     * ログオンユーザIDの返却。
     *
     * @return string ログオンユーザID。
     */
    public function getLogonUserId(): string
    {
        return $this->getAspitSession()->logonUserId();
    }

    /**
     * [MNT_売上ﾃﾞｰﾀUL_ﾃﾞｰﾀ種別]レコード取得処理
     *
     * @return array
     * @throws AspitException DBエラー発生時および、他ユーザ更新時
     */
    public function selectMNT_uriageUL_dataKind(): array
    {
        //SQL構築(表示用リスト取得)
        $sql = <<<SQL
SELECT
  ﾃﾞｰﾀ種別
  , ﾃﾞｰﾀ種別名
  , 省略時説明表示区分
FROM MNT_売上ﾃﾞｰﾀUL_ﾃﾞｰﾀ種別
ORDER BY 表示順
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * [M_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ]の取得
     *
     * @param string $dataKind データ種別
     * @return array [M_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ]のレコード(1レコードのみ)
     * @throws AspitNoRecordException レコード無しの場合
     * @throws AspitException DBエラー発生時および、他ユーザ更新時
     */
    public function selectMUriageDataULPattern(string $dataKind): array
    {
        //SQL構築(表示用リスト取得)
        $sql = <<<SQL
SELECT TOP 1 企業CD , ﾍｯﾀﾞ出力有無
FROM M_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ
WHERE 企業CD IN ( 0, :kigyoCode)
  AND ﾃﾞｰﾀ種別 = :dataKind
ORDER BY 企業CD DESC
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getWorkComCode());
        $stmt->bindIntValue('dataKind', $dataKind);
        //複数項目取得
        return $stmt->selectFirstRow();
    }

    /**
     * [WTA_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ詳細]レコード削除処理。
     *
     * @param string $createDateTime 作成日時
     * @return int
     * @throws AspitException DBエラー発生時
     */
    public function deleteWA_UriageDataULPatternDetail(string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[WTA_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ詳細]
WHERE [dbo].[WTA_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ詳細].[作成日時] = :createDateTime
  AND [dbo].[WTA_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ詳細].[AspitID] = :aspitID
  AND [dbo].[WTA_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ詳細].[企業CD] = :kigyoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $this->getWorkComCode());
        //DELETE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [WTA_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ詳細]レコード登録処理。
     *
     * @param string $createDateTime 作成日時
     * @param string $kigyoCode      企業CD
     * @param string $dataKind       データ種別
     * @return int
     * @throws AspitException DBエラー発生時
     */
    public function insertWA_UriageDataULPatternDetail(string $createDateTime, string $kigyoCode, string $dataKind): int
    {
        //SQL構築
        /* ※[ﾍｯﾀﾞ項目名] SELECT部分について */
        /*   →標準ﾌｫｰﾏｯﾄ取得時(CASE WHEN :kigyoCodeForPatternDetail = 0)の場合は設定の無い項目はMNT_売上ﾃﾞｰﾀUL項目情報.[取込先項目名]をヘッダ項目名として表示したい */
        $sql = <<<SQL
INSERT INTO [WTA_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ詳細] (
  [作成日時]
  , [AspitID]
  , [企業CD]
  , [ﾃﾞｰﾀ種別]
  , [項目ID]
  , [取込先項目名]
  , [ﾍｯﾀﾞ項目名]
  , [列番号]
  , [変換区分]
  , [ﾌｫｰﾏｯﾄ形式区分]
  , [入力ﾌｫｰﾏｯﾄ]
  , [必須項目ﾌﾗｸﾞ]
  , [ﾀﾞﾌﾞﾙｺｰﾃｰｼｮﾝ有無]
  , [備考]
)
SELECT
  :createDateTime AS [作成日時]
  , :aspitID AS [AspitID]
  , :logonKigyoCode AS [企業CD]
  , MNT_売上ﾃﾞｰﾀUL項目情報.[ﾃﾞｰﾀ種別]
  , MNT_売上ﾃﾞｰﾀUL項目情報.[項目ID]
  , MNT_売上ﾃﾞｰﾀUL項目情報.[取込先項目名]
  , CASE WHEN :kigyoCodeForPatternDetail = 0
          THEN ISNULL(M_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ詳細.[ﾍｯﾀﾞ項目名] , MNT_売上ﾃﾞｰﾀUL項目情報.[取込先項目名])
          ELSE ISNULL(M_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ詳細.[ﾍｯﾀﾞ項目名] ,'')END AS [ﾍｯﾀﾞ項目名]
  , ISNULL(CONVERT(NUMERIC(4,0),M_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ詳細.[列番号]), 9999) AS [列番号]
  , ISNULL(M_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ詳細.[変換区分], '') AS [変換区分]
  , MNT_売上ﾃﾞｰﾀUL項目情報.[ﾌｫｰﾏｯﾄ形式区分]
  , ISNULL(M_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ詳細.[入力ﾌｫｰﾏｯﾄ], 0) AS [入力ﾌｫｰﾏｯﾄ]
  , MNT_売上ﾃﾞｰﾀUL項目情報.[必須項目ﾌﾗｸﾞ]
  , ISNULL(M_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ詳細.[ﾀﾞﾌﾞﾙｺｰﾃｰｼｮﾝ有無], 0) AS [ﾀﾞﾌﾞﾙｺｰﾃｰｼｮﾝ有無]
  , MNT_売上ﾃﾞｰﾀUL項目情報.[備考]
FROM MNT_売上ﾃﾞｰﾀUL項目情報 WITH (NOLOCK)
  LEFT JOIN M_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ詳細 WITH (NOLOCK)
    ON M_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ詳細.[企業CD]   = :kigyoCodeForPatternDetail_2
   AND M_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ詳細.[ﾃﾞｰﾀ種別] = MNT_売上ﾃﾞｰﾀUL項目情報.[ﾃﾞｰﾀ種別]
   AND M_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ詳細.[項目ID]   = MNT_売上ﾃﾞｰﾀUL項目情報.[項目ID]
WHERE MNT_売上ﾃﾞｰﾀUL項目情報.[ﾃﾞｰﾀ種別] = :dataKind

SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindIntValue('logonKigyoCode', $this->getWorkComCode());
        $stmt->bindIntValue('kigyoCodeForPatternDetail', $kigyoCode);
        $stmt->bindIntValue('kigyoCodeForPatternDetail_2', $kigyoCode);
        $stmt->bindIntValue('dataKind', $dataKind);
        //INSERT実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * 売上ﾃﾞｰﾀUL変換区分データの取得処理
     *
     * @return array 売上データUL変換区分のレコード
     * @throws AspitException DBエラー発生時
     */

    public function insertWA_UriageDataULPatternDetail_HihyojiKoumoku(string $createDateTime, string $kigyoCode, string $dataKind): int
    {
        //SQL構築
        /* ※[ﾍｯﾀﾞ項目名] SELECT部分について */
        /*   →標準ﾌｫｰﾏｯﾄ取得時(CASE WHEN :kigyoCodeForPatternDetail = 0)の場合は設定の無い項目はMNT_売上ﾃﾞｰﾀUL項目情報.[取込先項目名]をヘッダ項目名として表示したい */
        $sql = <<<SQL
INSERT INTO [WTA_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ詳細] (
  [作成日時]
  , [AspitID]
  , [企業CD]
  , [ﾃﾞｰﾀ種別]
  , [項目ID]
  , [取込先項目名]
  , [ﾍｯﾀﾞ項目名]
  , [列番号]
  , [変換区分]
  , [ﾌｫｰﾏｯﾄ形式区分]
  , [入力ﾌｫｰﾏｯﾄ]
  , [必須項目ﾌﾗｸﾞ]
  , [ﾀﾞﾌﾞﾙｺｰﾃｰｼｮﾝ有無]
  , [備考]
)
VALUES
  ('2021/06/23 11:22:00'
  , '0'
  , '99000000'
  , '7'
  , '89'
  , '計43回数'
  , '計43回数'
  , '0'
  , '0'
  , '0'
  , '0'
  , '0'
  , '0'
  , 'test2')

SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindIntValue('logonKigyoCode', $this->getWorkComCode());
        $stmt->bindIntValue('kigyoCodeForPatternDetail', $kigyoCode);
        $stmt->bindIntValue('kigyoCodeForPatternDetail_2', $kigyoCode);
        $stmt->bindIntValue('dataKind', $dataKind);
        //INSERT実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * 売上ﾃﾞｰﾀUL変換区分データの取得処理
     *
     * @return array 売上データUL変換区分のレコード
     * @throws AspitException DBエラー発生時
     */

    public function selectUriageDataULHenkanKubunList(): array
    {
        $sql = <<<SQL
SELECT TOP 1
  '99999' AS 変換区分
  , '店舗CD-自社店舗CD変換' AS 変換区分名
FROM M_店舗詳細 WITH (NOLOCK)
WHERE 企業CD = :kigyoCode_1
  AND 自社管理店舗CD <> 0
UNION ALL
SELECT
  M_売上ﾃﾞｰﾀUL変換区分表.変換区分
  , M_売上ﾃﾞｰﾀUL変換区分表.変換区分名
FROM M_売上ﾃﾞｰﾀUL変換区分表 WITH (NOLOCK)
WHERE M_売上ﾃﾞｰﾀUL変換区分表.企業CD = :kigyoCode_2
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $this->getWorkComCode());
        $stmt->bindIntValue('kigyoCode_2', $this->getWorkComCode());
        return $stmt->selectKeyValueData();
    }

    /**
     * MT_ﾌｫｰﾏｯﾄ形式を形式区分=8(日付フォーマット)で抽出し取得する
     *
     * @return array MT_ﾌｫｰﾏｯﾄ形式のレコード
     * @throws AspitException DBエラー発生時
     */
    public function selectMTFormat(): array
    {
        $sql = <<<SQL
SELECT
    形式CD
  , 形式名
FROM MT_ﾌｫｰﾏｯﾄ形式
WHERE MT_ﾌｫｰﾏｯﾄ形式.形式区分 = 8
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        return $stmt->selectKeyValueData();
    }

    /**
     * [WTA_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ詳細]の取得処理
     *
     * @param string $createDateTime   作成日時
     * @param string $dataKind         データ種別
     * @param bool   $flgRowNumberSort 「列番号順並び替え」時はtrue、それ以外はfalse
     * @return array WTA_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ詳細のレコード
     * @throws AspitException DBエラー発生時
     */
    public function selectWAUriageDataPatternDetail(string $createDateTime, string $dataKind, bool $flgRowNumberSort): array
    {
        $sql = <<<SQL
SELECT
  作成日時
  , AspitID
  , 企業CD
  , ﾃﾞｰﾀ種別
  , 項目ID
  , 取込先項目名
  , ﾍｯﾀﾞ項目名
  , 列番号
  , 変換区分
  , ﾌｫｰﾏｯﾄ形式区分
  , 入力ﾌｫｰﾏｯﾄ
  , 必須項目ﾌﾗｸﾞ
  , ﾀﾞﾌﾞﾙｺｰﾃｰｼｮﾝ有無
  , 備考
FROM WTA_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ詳細 WITH(NOLOCK)
WHERE 作成日時 = :createDateTime
  AND AspitID = :aspitID
  AND 企業CD = :kigyoCode
  AND ﾃﾞｰﾀ種別 = :dataKind
SQL;
        $sql .= " ORDER BY " . ($flgRowNumberSort ? " 列番号 , " : "") . " 項目ID ";
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $this->getWorkComCode());
        $stmt->bindIntValue('dataKind', $dataKind);
        return $stmt->selectArrayData();
    }

    /**
     * [WTA_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ詳細]レコード更新処理。
     *
     * @param array $data 明細データ
     * @param int   $key  処理対象行識別用
     * @return int
     * @throws AspitException DBエラー発生時
     */
    public function updateWA_UriageDataULPatternDetail(array $data, int $key = -1): int
    {
        /* 関数呼び出し初回($key===-1)の際に、自関数を明細行数分、再帰的に呼び出す。 */
        if ($key === -1) {
            $maxKey = (int)$data['detailCount'] - 1;
            $result = 0;
            for ($key = 0; $key <= $maxKey; $key++) {
                $result += $this->updateWA_UriageDataULPatternDetail($data, $key);
            }
            return $result;
        }

        //それぞれデフォルト値をマージする
        //   :: format(フォーマット)はセレクトボックス非存在時にデフォルト値
        //   :: rowNumber(行番号)は空白時にデフォルト値
        $data += ['format_' . $key => '0', 'rowNumber_' . $key => '9999'];

        //入力値の取得
        $itemId = $data['itemId_' . $key];
        $headerItemName = $data['headerItemName_' . $key];
        $rowNumber = ($data['rowNumber_' . $key] !== "" ? $data['rowNumber_' . $key] : 9999);
        $henkanKubun = $data['henkanKubun_' . $key];
        $inputFormat = $data['format_' . $key];
        $doubleQuoteExist = $data['doubleQuotesExist_' . $key];

        //SQL構築
        $sql = <<<SQL
UPDATE [WTA_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ詳細]
SET
    [ﾍｯﾀﾞ項目名] = :headerItemName
  , [列番号] = :rowNumber
  , [変換区分] = :henkanKubun
  , [入力ﾌｫｰﾏｯﾄ] = :inputFormat
  , [ﾀﾞﾌﾞﾙｺｰﾃｰｼｮﾝ有無] = :doubleQuoteExist
WHERE [作成日時] = :createDateTime
  AND [AspitID] = :aspitID
  AND [企業CD] = :kigyoCode
  AND [ﾃﾞｰﾀ種別] = :dataKind
  AND [項目ID] = :itemId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $data['createDateTime']);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $this->getWorkComCode());
        $stmt->bindIntValue('dataKind', $data['dataKind']);

        $stmt->bindIntValue('itemId', $itemId);
        $stmt->bindStrValue('headerItemName', $headerItemName);
        $stmt->bindIntValue('rowNumber', $rowNumber);
        $stmt->bindStrValue('henkanKubun', $henkanKubun);
        $stmt->bindIntValue('inputFormat', $inputFormat);
        $stmt->bindIntValue('doubleQuoteExist', $doubleQuoteExist);
        //INSERT実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

# region updateTranByWork ([M_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ]および[M_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ詳細]の登録/更新処理)関連Dao

    /**
     * [M_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ]レコード削除処理。
     *
     * @param string $dataKind [M_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ].[ﾃﾞｰﾀ種別]
     * @return int
     * @throws AspitException DBエラー発生時および、他ユーザ更新時
     */
    public function deletePatternTranByKey(string $dataKind): int
    {
        //レコード削除処理
        $this->logger->debug('Tafc21Dao->deletePatternTranByWork：[M_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ]レコード削除処理');
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[M_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ]
 WHERE [dbo].[M_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ].[企業CD] = :kigyoCode
   AND [dbo].[M_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ].[ﾃﾞｰﾀ種別] = :dataKind
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getWorkComCode());
        $stmt->bindIntValue('dataKind', $dataKind);
        //DELETE実行
        return $stmt->executeSql();
    }

    /**
     * [M_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ]レコード登録処理。
     *
     * @param array $rowData   登録対象データ
     *                         ["dataKind"          : データ種別
     *                         "headerOutputOnOff"  : ヘッダ出力有無
     *                         "updateDate"         : 更新日時 ]
     * @return int
     * @throws AspitException DBエラー発生時および、他ユーザ更新時
     */
    public function insertPatternTranByMeisaiData(array $rowData): int
    {
        //レコード更新処理
        $this->logger->debug('Tafc21Dao->insertPatternTranByWork：[M_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ]レコード登録処理');
        //SQL構築
        $sql = <<<SQL
INSERT INTO [M_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ]
([企業CD]
, [ﾃﾞｰﾀ種別]
, [ﾍｯﾀﾞ出力有無]
, [ﾕｰｻﾞID]
, [更新日時]
)
VALUES (
:kigyoCode
, :dataKind
, :headerOutputOnOff
, :userId
, :updateDate
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getWorkComCode());
        $stmt->bindIntValue('dataKind', $rowData['dataKind']);
        $stmt->bindIntValue('headerOutputOnOff', $rowData['headerOutputOnOff']);
        $stmt->bindStrValue('userId', $this->getLogonUserId());
        $stmt->bindStrValue('updateDate', $rowData['updateDate']);
        //INSERT実行
        return $stmt->executeSql();
    }

    /**
     * [M_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ詳細]レコード削除処理。
     *
     * @param string $dataKind [M_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ詳細].[ﾃﾞｰﾀ種別]
     * @return int
     * @throws AspitException DBエラー発生時および、他ユーザ更新時
     */
    public function deletePatternDetailTranByKey(string $dataKind): int
    {
        //レコード削除処理
        $this->logger->debug('Tafc21Dao->deletePatternDetailTranByWork：[M_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ詳細]レコード削除処理');
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[M_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ詳細]
 WHERE [dbo].[M_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ詳細].[企業CD] = :kigyoCode
   AND [dbo].[M_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ詳細].[ﾃﾞｰﾀ種別] = :dataKind
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getWorkComCode());
        $stmt->bindIntValue('dataKind', $dataKind);
        //DELETE実行
        return $stmt->executeSql();
    }

    /**
     * [WTA_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ詳細]を元にした[M_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ詳細]レコード更新処理。
     *
     * @param string $createDateTime [WTA_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ詳細].[作成日時]
     * @param string $dataKind       [WTA_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ詳細].[ﾃﾞｰﾀ種別]
     * @param string $updateDate     [WTA_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ詳細].[更新日時]
     * @return int
     * @throws AspitException DBエラー発生時および、他ユーザ更新時
     */
    public function insertPatternDetailTranByWork(string $createDateTime, string $dataKind, string $updateDate): int
    {
        //レコード更新処理
        $this->logger->debug('Tafc21Dao->insertPatternDetailTranByWork：[M_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ詳細]レコード登録処理');
        //SQL構築
        $sql = <<<SQL
INSERT INTO [M_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ詳細] (
  [企業CD]
  , [ﾃﾞｰﾀ種別]
  , [項目ID]
  , [ﾍｯﾀﾞ項目名]
  , [列番号]
  , [変換区分]
  , [入力ﾌｫｰﾏｯﾄ]
  , [ﾀﾞﾌﾞﾙｺｰﾃｰｼｮﾝ有無]
  , [ﾕｰｻﾞID]
  , [更新日付]
)
SELECT
   [企業CD]
  , [ﾃﾞｰﾀ種別]
  , [項目ID]
  , [ﾍｯﾀﾞ項目名]
  , [列番号]
  , [変換区分]
  , [入力ﾌｫｰﾏｯﾄ]
  , [ﾀﾞﾌﾞﾙｺｰﾃｰｼｮﾝ有無]
  , :userId
  , :updateDate
FROM [WTA_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ詳細]
WHERE [作成日時] = :createDateTime
  AND [AspitID] = :aspitID
  AND [企業CD] = :kigyoCode
  AND [ﾃﾞｰﾀ種別] = :dataKind
  AND [列番号] <> 9999
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userId', $this->getLogonUserId());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $this->getWorkComCode());
        $stmt->bindIntValue('dataKind', $dataKind);
        $stmt->bindStrValue('updateDate', $updateDate);
        //INSERT実行
        return $stmt->executeSql();
    }

# endregion

}
