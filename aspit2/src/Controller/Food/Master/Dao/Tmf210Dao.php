<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\Food\Master\ShokuzaiRuleMasterDao;
use App\Common\Dao\Food\MControlDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\KigyoTenpoSelection;
use App\Common\Enum\Food\Master\ShokuzaiMasterShoriMode;
use App\Common\Enum\Food\Master\ShoninStatus;
use App\Common\Enum\Food\Master\SoubahinKubun;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseArgumentException;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\Food\Master\ShokuzaiRuleMaster;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Master\Item\Tmf210ShokuzaiData;
use App\Controller\Food\Master\Item\Tmf212Define;

/**
 * 「仕入先食材マスタ」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 18.9.14  No.18_041  食材マスタ関連機能改修 新規作成 by 田原
 * @version  Rev 20.4.24  No.110  食材マスタの配送パターンの変更処理の改修（s-1027） by 松尾
 * @version  Rev 20.4.27  No.126  FTP連携時の仕入先食材コード上書き対応（s-1046）transactionForUpdate()に関数コメント追加 by 川村
 * @version  Rev 20.9.24  No.177 新規食材承認時の食材コード自動採番エラーチェック処理改修（s-1074） by 松尾
 * @version  Rev 23.4.24  V2A9-98  食の安心情報サービスリニューアル（ｓ-1162） by 村山
 * @version  Rev 23.6.20  V2A9-488 トーホー様買掛システム（1次フェーズ） by 川村
 * @version  Rev 24.2.6   V2A9-861 トーホー様買掛システム（2次フェーズ）（s-1263） by 川村
 */
class Tmf210Dao extends BaseAspitFoodDao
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

#region "起動時食材情報取得系"

    /**
     * 食材の仕入先CD取得処理
     *
     * - 新規登録時：作業ユーザ企業CD
     * - 更新時：[M_業者企業食材].[業者CD]
     *
     * @param array $requestData リクエストデータ
     * @return string 食材の仕入先CD
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectShiiresakiCodeByShokuzaiId(array $requestData): string
    {
        if ($this->notEmpty($requestData['shokuzaiId'])) {
            //SQL構築
            $sql = <<<SQL
SELECT [業者CD]
FROM [M_業者企業食材] WITH(NOLOCK)
WHERE [食材ID] = :shokuzaiId
SQL;
            //SQL実行
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('shokuzaiId', $requestData['shokuzaiId']);
            //単一項目取得
            try {
                return $stmt->selectFirstData();
            } catch (AspitNoRecordException $e) {
                //何もしない
            }
        }
        //存在しない場合は新規登録とみなし、作業ユーザ企業CDを返却
        return $this->getAspitSession()->workComCode();
    }

    /**
     * 初期表示時の企業CD取得処理（事前のマスタ取得のため、引継食材IDから企業CDのみ取得。）
     * @param array $requestData リクエストデータ
     * @return string 該当食材の企業CD
     * @throws AspitDatabaseException DBエラー発生時。
     * @throws AspitNoRecordException レコード無し時。
     */
    public function selectKigyoCodeFromShokuzaiId(array $requestData): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT 企業CD
FROM M_業者企業食材 WITH(NOLOCK)
WHERE 食材ID = :shokuzaiId
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shokuzaiId', $requestData['shokuzaiId']);
        return $stmt->selectFirstData();
    }

    /**
     * 初期表示時用の食材データ取得処理。
     *
     * @param array  $requestData リクエストデータ
     * @param string $useFDBKubun FDB使用区分
     * @return array 食材データ
     * @throws AspitDatabaseException DBエラー発生時。
     * @throws AspitNoRecordException レコード無し時。
     */
    public function selectShokuzaiData(array $requestData, string $useFDBKubun): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT M_業者企業食材.業者CD AS 仕入先CD
       ,M_業者企業食材.業者食材CD AS 仕入先食材CD
       ,M_業者企業食材.企業CD AS 企業CD
       ,M_企業.企業略称 AS 企業名称
       ,M_業者企業食材.企業食材CD AS 企業食材CD
       ,M_業者企業食材.業者食材名称 AS 業者食材名称
       ,M_業者企業食材.業者食材ｶﾅ名称 AS 業者食材ｶﾅ名称
       ,M_業者企業食材.企業食材名称 AS 企業食材名称
       ,M_業者企業食材.企業食材ｶﾅ名称 AS 企業食材ｶﾅ名称
       ,M_業者企業食材.規格 AS 規格
       ,M_業者企業食材.規格ｶﾅ名称 AS 規格ｶﾅ名称
       ,M_業者企業食材.大分類CD AS 大分類CD
       ,M_業者企業食材.中分類CD AS 中分類CD
       ,M_業者企業食材.業者取扱開始日 AS 業者取扱開始日
       ,M_業者企業食材.業者取扱終了日 AS 業者取扱終了日
       ,M_業者企業食材.取扱開始日 AS 取扱開始日
       ,M_業者企業食材.取扱終了日 AS 取扱終了日
       ,M_業者企業食材.配送ﾊﾟﾀｰﾝCD AS 配送ﾊﾟﾀｰﾝCD
       ,M_仕入先追加配送ﾊﾟﾀｰﾝ.配送ﾊﾟﾀｰﾝCD AS 追加配送ﾊﾟﾀｰﾝCD
       ,ISNULL(M_業者企業食材.温度帯,0) AS 温度帯
       ,M_業者企業食材.商品情報管理区分 AS 商品情報管理区分
       ,M_業者企業食材.食材承認ﾙｰﾄCD AS 食材承認ﾙｰﾄCD
       ,M_業者企業食材.業者本部旧売価 AS 業者本部旧売価
       ,M_業者企業食材.業者店舗旧売価 AS 業者店舗旧売価
       ,M_業者企業食材.業者店舗旧単価適用区分 AS 業者店舗旧単価適用区分
       ,M_業者企業食材.業者新単価開始日 AS 業者新単価開始日
       ,M_業者企業食材.業者本部新売価 AS 業者本部新売価
       ,M_業者企業食材.業者店舗新売価 AS 業者店舗新売価
       ,M_業者企業食材.業者店舗新単価適用区分 AS 業者店舗新単価適用区分
       ,M_業者企業食材.業者発注単位 AS 業者発注単位
       ,M_業者企業食材.業者発注入数 AS 業者発注入数
       ,M_業者企業食材.本部旧売価 AS 企業本部旧売価
       ,M_業者企業食材.店舗旧売価 AS 企業店舗旧売価
       ,M_業者企業食材.店舗旧単価適用区分 AS 企業店舗単価適用区分
       ,M_業者企業食材.新単価開始日 AS 企業新単価開始日
       ,M_業者企業食材.本部新売価 AS 企業本部新単価
       ,M_業者企業食材.店舗新売価 AS 企業店舗新単価
       ,M_業者企業食材.店舗新単価適用区分 AS 企業店舗新単価適用区分
       ,M_業者企業食材.発注単位 AS 企業発注単位
       ,M_業者企業食材.発注入数 AS 企業発注入数
       ,M_業者企業食材.業者備考 AS 備考
       ,M_業者企業食材.備考 AS 企業備考
       ,M_業者企業食材.業者単価単位 AS 業者単価単位
       ,M_業者企業食材.単価単位 AS 単価単位
       ,M_業者企業食材.業者小数発注 AS 業者小数発注
       ,M_業者企業食材.小数発注 AS 企業小数発注
       ,M_業者企業食材.消費税率区分 AS 消費税率区分
       ,M_業者企業食材.業者消費税区分 AS 業者消費税区分
       ,M_業者企業食材.消費税区分 AS 消費税区分
       ,CASE WHEN ISNULL(M_業者企業食材.業者新消費税区分開始日, '') = '' THEN '9999/99/99' ELSE M_業者企業食材.業者新消費税区分開始日 END AS 業者新消費税区分開始日
       ,CASE WHEN ISNULL(M_業者企業食材.新消費税区分開始日, '') = '' THEN '9999/99/99' ELSE M_業者企業食材.新消費税区分開始日 END AS 新消費税区分開始日
       ,M_業者企業食材.業者新消費税区分 AS 業者新消費税区分
       ,M_業者企業食材.新消費税区分 AS 新消費税区分
       ,M_業者企業食材.業者発注区分 AS 業者発注区分
       ,M_業者企業食材.発注区分 AS 発注区分
       ,M_業者企業食材.業者物流区分 AS 業者物流区分
       ,M_業者企業食材.物流区分 AS 物流区分
       ,M_業者企業食材.諸口区分 AS 諸口区分
       ,M_業者企業食材.業者相場品区分 AS 業者相場品区分
       ,M_業者企業食材.相場品区分 AS 相場品区分
       ,M_業者企業食材.不定貫対象区分 AS 不定貫対象区分
       ,M_業者企業食材.伝票明細入力対象区分 AS 伝票明細入力対象区分
      ,ISNULL(M_業者企業食材.添付ﾌｧｲﾙID1,0) AS 添付ﾌｧｲﾙID1
      ,ISNULL(M_業者企業食材.添付ﾌｧｲﾙID2,0) AS 添付ﾌｧｲﾙID2
      ,ISNULL(M_業者企業食材.添付ﾌｧｲﾙID3,0) AS 添付ﾌｧｲﾙID3
       ,M_業者企業食材.削除予定日付 AS 削除予定日付
       ,M_業者企業食材.企業更新ﾌﾗｸﾞ AS 企業更新ﾌﾗｸﾞ
       ,M_業者企業食材.JANCD AS JANCD
       ,M_業者企業食材.業者JANCD AS 業者JANCD
       ,CASE WHEN 承認履歴.ステータス IS NULL
           THEN (
               CASE WHEN M_業者企業食材.企業反映日付 IS NULL THEN 0
               WHEN M_業者企業食材.企業反映日付 < ISNULL(M_業者企業食材.修正日付,M_業者企業食材.登録日付)
               THEN 1 ELSE 2 END)
           ELSE 承認履歴.ステータス
        END AS 承認ステータス
       ,'FDB関連情報取得'
FROM M_業者企業食材 WITH(NOLOCK)
  LEFT JOIN M_企業 WITH(NOLOCK)
    ON M_企業.企業CD = M_業者企業食材.企業CD
  LEFT JOIN M_仕入先追加配送ﾊﾟﾀｰﾝ WITH(NOLOCK)
    ON M_仕入先追加配送ﾊﾟﾀｰﾝ.食材ID = M_業者企業食材.食材ID
  LEFT JOIN (SELECT * FROM M_業者企業食材_承認履歴
              WHERE NOT EXISTS (
                SELECT * FROM M_業者企業食材_承認履歴 TMP
                 WHERE TMP.食材ID = M_業者企業食材_承認履歴.食材ID
                   AND TMP.更新日時 > M_業者企業食材_承認履歴.更新日時
              )
       ) AS 承認履歴
    ON 承認履歴.食材ID = M_業者企業食材.食材ID

  LEFT JOIN M_FDB商品関連 AS 食材企業FDB商品関連 ON M_業者企業食材.業者食材CD=食材企業FDB商品関連.業者食材CD
WHERE M_業者企業食材.食材ID = :shokuzaiId
SQL;
        // FDB使用区分が1の場合、FDB関連情報を取得する
        if ($useFDBKubun === "1") {
            $replace = <<<PARTS
       ,ISNULL(ISNULL(食材企業FDB商品情報_商品基本他.商品名・長, 全企業FDB商品情報_商品基本他.商品名・長),'') AS FDB商品名称
       ,ISNULL(食材企業FDB商品関連.企業CD, 全企業FDB商品関連.企業CD) AS FDB企業CD
       ,ISNULL(食材企業FDB商品関連.FDBFLG, 全企業FDB商品関連.FDBFLG) AS FDBFLG
       ,ISNULL(ISNULL(食材企業FDB商品情報_商品基本他.メーカーコード, 全企業FDB商品情報_商品基本他.メーカーコード),'') AS メーカーコード
       ,ISNULL(ISNULL(食材企業FDB商品情報_商品基本他.メーカープライベートコード, 全企業FDB商品情報_商品基本他.メーカープライベートコード),'') AS メーカープライベートコード
       ,ISNULL(ISNULL(食材企業FDB商品情報_商品基本他.共通商品コード, 全企業FDB商品情報_商品基本他.共通商品コード),'') AS 共通商品コード
       ,ISNULL(食材企業FDB商品関連.ITFコード, 全企業FDB商品関連.ITFコード) AS ITFコード
PARTS;
            $sql = str_replace(",'FDB関連情報取得'", $replace, $sql);

            $search = 'LEFT JOIN M_FDB商品関連 AS 食材企業FDB商品関連 ON M_業者企業食材.業者食材CD=食材企業FDB商品関連.業者食材CD';
            $replace = <<<PARTS
  LEFT JOIN M_FDB商品関連 AS 食材企業FDB商品関連
    ON M_業者企業食材.業者食材CD=食材企業FDB商品関連.業者食材CD
   AND M_業者企業食材.業者CD=食材企業FDB商品関連.業者CD
   AND M_業者企業食材.企業CD=食材企業FDB商品関連.企業CD
  LEFT JOIN M_FDB商品関連 AS 全企業FDB商品関連
    ON M_業者企業食材.業者食材CD=全企業FDB商品関連.業者食材CD
   AND M_業者企業食材.業者CD=全企業FDB商品関連.業者CD
   AND 全企業FDB商品関連.企業CD=0
  LEFT JOIN M_FDB商品情報_商品基本他 AS 食材企業FDB商品情報_商品基本他
    ON 食材企業FDB商品情報_商品基本他.業者CD= ( CASE WHEN 食材企業FDB商品関連.FDBFLG=1 THEN 0 ELSE 食材企業FDB商品関連.業者CD END )
   AND 食材企業FDB商品関連.メーカーコード=食材企業FDB商品情報_商品基本他.メーカーコード
   AND 食材企業FDB商品関連.メーカープライベートコード=食材企業FDB商品情報_商品基本他.メーカープライベートコード
   AND 食材企業FDB商品関連.共通商品コード=食材企業FDB商品情報_商品基本他.共通商品コード
  LEFT JOIN M_FDB商品情報_商品基本他 AS 全企業FDB商品情報_商品基本他
    ON 全企業FDB商品情報_商品基本他.業者CD= ( CASE WHEN 全企業FDB商品関連.FDBFLG=1 THEN 0 ELSE 全企業FDB商品関連.業者CD END )
   AND 全企業FDB商品関連.メーカーコード=全企業FDB商品情報_商品基本他.メーカーコード
   AND 全企業FDB商品関連.メーカープライベートコード=全企業FDB商品情報_商品基本他.メーカープライベートコード
   AND 全企業FDB商品関連.共通商品コード=全企業FDB商品情報_商品基本他.共通商品コード
PARTS;
            $sql = str_replace($search, $replace, $sql);
        } else {
            // FDB使用区分が0の場合、FDB関連情報を取得する処理の部分を削除する
            $sql = str_replace(",'FDB関連情報取得'", '', $sql);
            $search = 'LEFT JOIN M_FDB商品関連 AS 食材企業FDB商品関連 ON M_業者企業食材.業者食材CD=食材企業FDB商品関連.業者食材CD';
            $sql = str_replace($search, '', $sql);
            $search = ",M_業者企業食材.JANCD AS JANCD";
            $sql = str_replace($search, '', $sql);
            $search = ",M_業者企業食材.業者JANCD AS 業者JANCD";
            $sql = str_replace($search, '', $sql);
        }

        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shokuzaiId', $requestData['shokuzaiId']);
        return $stmt->selectFirstRow();
    }

    /**
     * 初期表示時用の食材データ取得処理。（追加配送パターン情報）
     * @param array $requestData リクエストデータ
     * @return array 追加配送パターン情報
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectOptionalDeliveryPatternData(array $requestData): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT M_仕入先追加配送ﾊﾟﾀｰﾝ.配送ﾊﾟﾀｰﾝCD
       ,M_仕入先配送ﾊﾟﾀｰﾝ.配送ﾊﾟﾀｰﾝ名称
FROM M_仕入先追加配送ﾊﾟﾀｰﾝ WITH(NOLOCK)
  LEFT JOIN M_仕入先配送ﾊﾟﾀｰﾝ WITH(NOLOCK)
    ON M_仕入先配送ﾊﾟﾀｰﾝ.企業CD = M_仕入先追加配送ﾊﾟﾀｰﾝ.企業CD
   AND M_仕入先配送ﾊﾟﾀｰﾝ.仕入先CD = M_仕入先追加配送ﾊﾟﾀｰﾝ.仕入先CD
   AND M_仕入先配送ﾊﾟﾀｰﾝ.配送ﾊﾟﾀｰﾝCD = M_仕入先追加配送ﾊﾟﾀｰﾝ.配送ﾊﾟﾀｰﾝCD
WHERE M_仕入先追加配送ﾊﾟﾀｰﾝ.食材ID = :shokuzaiId
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shokuzaiId', $requestData['shokuzaiId']);
        return $stmt->selectArrayData();
    }

    /**
     * 初期表示時用の食材データ取得処理。（N価情報）
     * @param array  $requestData  リクエストデータ
     * @param string $branchNumber 枝番
     * @return array N価情報
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectGyoshaShokuzaiData_TankaN(array $requestData, string $branchNumber): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT M_業者企業食材_単価.業者本部旧売価
       ,M_業者企業食材_単価.業者店舗旧売価
       ,M_業者企業食材_単価.業者店舗旧単価適用区分
       ,M_業者企業食材_単価.業者新単価開始日
       ,M_業者企業食材_単価.業者本部新売価
       ,M_業者企業食材_単価.業者店舗新売価
       ,M_業者企業食材_単価.業者店舗新単価適用区分
       ,M_業者企業食材_単価.業者発注単位
       ,M_業者企業食材_単価.業者発注入数
       ,M_業者企業食材_単価.業者備考
       ,M_業者企業食材_単価.業者前回本部旧売価
       ,M_業者企業食材_単価.業者前回店舗旧売価
       ,M_業者企業食材_単価.業者前回新単価開始日
       ,M_業者企業食材_単価.業者前回本部新売価
       ,M_業者企業食材_単価.業者前回店舗新売価
       ,M_業者企業食材_単価.本部旧売価
       ,M_業者企業食材_単価.店舗旧売価
       ,M_業者企業食材_単価.店舗旧単価適用区分
       ,M_業者企業食材_単価.新単価開始日
       ,M_業者企業食材_単価.本部新売価
       ,M_業者企業食材_単価.店舗新売価
       ,M_業者企業食材_単価.店舗新単価適用区分
       ,M_業者企業食材_単価.発注単位
       ,M_業者企業食材_単価.発注入数
       ,M_業者企業食材_単価.備考
       ,M_業者企業食材_単価.前回本部旧売価
       ,M_業者企業食材_単価.前回店舗旧売価
       ,M_業者企業食材_単価.前回新単価開始日
       ,M_業者企業食材_単価.前回本部新売価
       ,M_業者企業食材_単価.前回店舗新売価
FROM M_業者企業食材_単価 WITH(NOLOCK)
WHERE M_業者企業食材_単価.食材ID = :shokuzaiId
  AND M_業者企業食材_単価.食材ID枝番 = :branchNumber
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shokuzaiId', $requestData['shokuzaiId']);
        $stmt->bindIntValue('branchNumber', $branchNumber);
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            return [];
        }
    }

    /**
     * 初期表示時用の食材データ取得処理。（N価使用中情報）(店舗設定チェック)
     * @param int    $shokuzaiId   食材ID
     * @param string $branchNumber 枝番
     * @param string $baseDate     閉店基点日
     * @return bool 存在する場合、true
     * @throws AspitDatabaseException DBエラー発生時。
     * @throws AspitDatabaseArgumentException
     */
    public function selectGyoshaShokuzaiData_useTankaN_Tenpo(int $shokuzaiId, string $branchNumber, string $baseDate): bool
    {
        $option = [];
        $kigyoTenpo = KigyoTenpoSelection::KIGYO_SELECTION;
        $tenpoKubun = TenpoKubun::ALL;
        $selectedTenpoSubQuery_shiiresaki = $this->getSelectedTenpoSubQuery_shiiresaki($kigyoTenpo, $tenpoKubun, $baseDate, '', $option);
        //SQL構築
        $sql = <<<SQL
SELECT *
FROM M_業者企業食材_単価
  INNER JOIN M_食材店舗単価
    ON M_業者企業食材_単価.食材ID =
       CASE WHEN M_食材店舗単価.新仕入先開始日 >= :currentDate1
       THEN M_食材店舗単価.新食材ID
       ELSE M_食材店舗単価.旧食材ID
       END
    AND M_業者企業食材_単価.食材ID枝番 =
      CASE WHEN M_食材店舗単価.新仕入先開始日 >= :currentDate2
      THEN M_食材店舗単価.新食材ID枝番
      ELSE M_食材店舗単価.旧食材ID枝番
      END
  INNER JOIN (SELECT 0 AS 企業CD, 0 AS 店舗CD) AS WK_店舗
     ON WK_店舗.企業CD = M_食材店舗単価.企業CD
    AND WK_店舗.店舗CD = M_食材店舗単価.店舗CD
WHERE M_業者企業食材_単価.食材ID = :shokuzaiId
   AND M_業者企業食材_単価.食材ID枝番 = :branchNumber
SQL;
        //置換
        $search = "INNER JOIN (SELECT 0 AS 企業CD, 0 AS 店舗CD) AS WK_店舗";
        $replace = "INNER JOIN ($selectedTenpoSubQuery_shiiresaki) AS WK_店舗";
        $sql = str_replace($search, $replace, $sql);
        //SQL実行
        $currentDate = date_create_immutable('today')->format(DateTimeUtility::DATE);

        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('baseDate', $baseDate);
        $stmt->bindStrValue('workComCode_1', $this->getAspitSession()->workComCode());

        $stmt->bindStrValue('currentDate1', $currentDate);
        $stmt->bindStrValue('currentDate2', $currentDate);
        $stmt->bindIntValue('shokuzaiId', $shokuzaiId);
        $stmt->bindIntValue('branchNumber', (int)$branchNumber);
        return $stmt->selectExistData();
    }

    /**
     * 初期表示時用の食材データ取得処理。（N価使用中情報）(地区設定チェック)
     * @param int    $shokuzaiId   食材ID
     * @param string $branchNumber 枝番
     * @param string $baseDate     閉店基点日
     * @return bool 存在する場合、true
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectGyoshaShokuzaiData_useTankaN_Area(int $shokuzaiId, string $branchNumber, string $baseDate): bool
    {
        $option = [];
        $kigyoTenpo = KigyoTenpoSelection::KIGYO_SELECTION;
        $tenpoKubun = TenpoKubun::ALL;
        $selectedTenpoSubQuery_shiiresaki = $this->getSelectedTenpoSubQuery_shiiresaki($kigyoTenpo, $tenpoKubun, $baseDate, '', $option);
        //SQL構築
        $sql = <<<SQL
SELECT *
FROM M_業者企業食材_単価
  INNER JOIN M_食材地区単価
     ON M_業者企業食材_単価.食材ID =
        CASE WHEN M_食材地区単価.新仕入先開始日 >= :currentDate1
        THEN M_食材地区単価.新食材ID
        ELSE M_食材地区単価.旧食材ID
       END
    AND M_業者企業食材_単価.食材ID枝番 =
       CASE WHEN M_食材地区単価.新仕入先開始日 >= :currentDate2
      THEN M_食材地区単価.新食材ID枝番
      ELSE M_食材地区単価.旧食材ID枝番
      END
  INNER JOIN M_店舗
     ON M_店舗.企業CD = M_食材地区単価.企業CD
    AND M_店舗.地区CD = M_食材地区単価.地区CD
  INNER JOIN (SELECT 0 AS 企業CD, 0 AS 店舗CD) AS WK_店舗
     ON WK_店舗.企業CD = M_店舗.企業CD
    AND WK_店舗.店舗CD = M_店舗.店舗CD
WHERE M_業者企業食材_単価.食材ID = :shokuzaiId
   AND M_業者企業食材_単価.食材ID枝番 = :branchNumber
SQL;
        //置換
        $search = "INNER JOIN (SELECT 0 AS 企業CD, 0 AS 店舗CD) AS WK_店舗";
        $replace = "INNER JOIN ($selectedTenpoSubQuery_shiiresaki) AS WK_店舗";
        $sql = str_replace($search, $replace, $sql);
        //SQL実行
        $currentDate = date_create_immutable('today')->format(DateTimeUtility::DATE);

        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('baseDate', $baseDate);
        $stmt->bindStrValue('workComCode_1', $this->getAspitSession()->workComCode());

        $stmt->bindStrValue('currentDate1', $currentDate);
        $stmt->bindStrValue('currentDate2', $currentDate);
        $stmt->bindIntValue('shokuzaiId', $shokuzaiId);
        $stmt->bindIntValue('branchNumber', $branchNumber);
        return $stmt->selectExistData();
    }

    /**
     * 初期表示時用の食材データ取得処理。（企業マスタ情報・業者委任不可の場合に表示する情報）
     * @param array  $requestData リクエストデータ
     * @param string $kigyoCode   企業CD
     * @return array 企業食材マスタデータ
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectKigyoShokuzaiMasterData(array $requestData, string $kigyoCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT M_企業食材.企業食材名称
       ,M_企業食材.企業食材ｶﾅ名称
       ,M_企業食材.大分類CD
       ,M_企業食材.中分類CD
FROM M_企業食材 WITH(NOLOCK)
WHERE (M_企業食材.旧食材ID = :shokuzaiId1
   OR M_企業食材.新食材ID = :shokuzaiId2)
  AND M_企業食材.企業CD = :kigyoCode
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shokuzaiId1', $requestData['shokuzaiId']);
        $stmt->bindIntValue('shokuzaiId2', $requestData['shokuzaiId']);
        $stmt->bindIntValue('kigyoCode', (int)$kigyoCode);
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            return [];
        }
    }

    /**
     * 初期表示時用の食材データ取得処理。（却下理由）
     * @param array $requestData リクエストデータ
     * @return string 却下理由
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectRejectReasonData(array $requestData): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT M_業者企業食材_承認履歴.却下理由
FROM M_業者企業食材_承認履歴 WITH (NOLOCK)
WHERE NOT EXISTS (
  SELECT * FROM M_業者企業食材_承認履歴 TMP
  WHERE TMP.食材ID = M_業者企業食材_承認履歴.食材ID
    AND TMP.更新日時 > M_業者企業食材_承認履歴.更新日時
  )
  AND M_業者企業食材_承認履歴.食材ID = :shokuzaiId
  AND M_業者企業食材_承認履歴.ステータス IN  (:rejected_insert, :rejected_update)
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shokuzaiId', $requestData['shokuzaiId']);
        $stmt->bindIntValue('rejected_insert', ShoninStatus::REJECTED_INSERT);
        $stmt->bindIntValue('rejected_update', ShoninStatus::REJECTED_UPDATE);

        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return '';
        }
    }

    /**
     * 初期表示時用の[WJ_食材登録依頼一覧]データ取得処理。
     *
     * @param array $requestData リクエストデータ
     * @return array [WJ_食材登録依頼一覧]データ
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectFoodRegisterRequestData(array $requestData): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT 企業CD
       ,企業食材CD
       ,企業食材名称
       ,企業食材ｶﾅ名称
       ,規格
       ,大分類CD
       ,本部単価
       ,店舗単価
       ,発注単位CD
FROM WJ_食材登録依頼一覧 WITH(NOLOCK)
WHERE SESSIONID = :sessionId
  AND 作成日時 = :workCreateDate
  AND サーバー名 = :serverName
  AND ID = :keyId
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('sessionId', $requestData['sessionId']);
        $stmt->bindStrValue('workCreateDate', $requestData['workCreateDate']);
        $stmt->bindStrValue('serverName', $requestData['serverName']);
        $stmt->bindIntValue('keyId', $requestData['keyId']);
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            return [
                '企業CD'         => 0,
                '企業食材CD'     => '',
                '企業食材名称'   => '',
                '企業食材ｶﾅ名称' => '',
                '規格'           => '',
                '大分類CD'       => 0,
                '本部単価'       => 0,
                '店舗単価'       => 0,
                '発注単位CD'     => 0,
            ];
        }
    }

    /**
     * 初期表示時用の[WJ_見積依頼一覧]データ取得処理。
     *
     * @param array  $requestData リクエストデータ
     * @param string $maxLength   指定最大値
     * @return array [WJ_見積依頼一覧]データ
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectEstimateRequestData(array $requestData, string $maxLength): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT WJ_見積依頼一覧.単価開始日
       ,WJ_見積依頼一覧.単価終了日
 ,CASE WHEN DATALENGTH(CONVERT(VARCHAR(100), M_業者企業食材.業者備考)) > :maxLength THEN 1 ELSE 0 END AS 備考文字数超過ﾌﾗｸﾞ
FROM WJ_見積依頼一覧 WITH(NOLOCK)
  INNER JOIN M_業者企業食材 WITH(NOLOCK)
    ON WJ_見積依頼一覧.食材ID = M_業者企業食材.食材ID
WHERE WJ_見積依頼一覧.SESSIONID = :sessionId
  AND WJ_見積依頼一覧.作成日時 = :workCreateDate
  AND WJ_見積依頼一覧.サーバー名 = :serverName
  AND WJ_見積依頼一覧.ID = :keyId
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('maxLength', $maxLength);
        $stmt->bindStrValue('sessionId', $requestData['sessionId']);
        $stmt->bindStrValue('workCreateDate', $requestData['workCreateDate']);
        $stmt->bindStrValue('serverName', $requestData['serverName']);
        $stmt->bindIntValue('keyId', $requestData['keyId']);
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            return [
                '単価開始日' => '',
                '単価終了日' => '',
            ];
        }
    }

#endregion

#region "マスタ設定取得系"
    /**
     * コントロールマスタデータ取得処理。
     *
     * @return array コントロールマスタデータ
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectControlMaster(): array
    {
        $MControlDao = new MControlDao($this->info);
        //コントロールマスタ情報の取得
        return $MControlDao->selectData();
    }

    /**
     * 仕入先マスタデータ取得処理。
     *
     * @param string $shiiresakiCode 仕入先CD
     * @return array 仕入先マスタデータ
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectShiiresakiMaster(string $shiiresakiCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT FDB使用区分
       ,消費税率区分
FROM M_仕入先 WITH(NOLOCK)
WHERE 仕入先CD = :shiiresakiCode
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', (int)$shiiresakiCode);
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }

    /**
     * 食材ルールマスタ情報の取得処理。
     *
     * @param string $kigyoCode      企業CD
     * @param string $shiiresakiCode 仕入先CD
     * @return ShokuzaiRuleMaster 食材ルールマスタ情報
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectShokuzaiRuleMaster(string $kigyoCode, string $shiiresakiCode): ShokuzaiRuleMaster
    {
        if ($kigyoCode) {
            $ruleMasterDao = new ShokuzaiRuleMasterDao($this->info);
            //食材ルールマスタ情報の取得
            return $ruleMasterDao->selectShokuzaiRuleMaster($kigyoCode, $shiiresakiCode);
        } else {
            //食材ルールマスタ情報を既定値で初期化
            return new ShokuzaiRuleMaster([]);
        }
    }

    /**
     * 企業食材の自動付番コード取得処理。
     *
     * @param string                  $kigyoCode          企業CD
     * @param string                  $shiiresakiCode     仕入先CD
     * @param string                  $gyoshaShokuzaiCode 業者食材CD
     * @param ShokuzaiRuleMaster|null $shokuzaiRuleMaster [M_食材登録ﾙｰﾙ] のアイテムクラス（省略した場合は企業CD、仕入先CDをもとに取得）
     * @return array                                  [
     *                                                    'shokuzaiRuleMaster'    => {ShokuzaiRuleMaster} 食材登録ルールマスタ,
     *                                                    'autoKigyoShokuzaiCode' => {string} 自動付番された企業食材CD（付番失敗時は空文字）
     *                                                    'errorMessage'          => {string} エラーメッセージ（付番成功時は空文字）
     *                                                    ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectRuleAndAutoKigyoShokuzaiCode(string $kigyoCode, string $shiiresakiCode, string $gyoshaShokuzaiCode, ShokuzaiRuleMaster $shokuzaiRuleMaster = null): array
    {
        if ($kigyoCode) {
            $ruleMasterDao = new ShokuzaiRuleMasterDao($this->info);
            //食材ルールマスタと自動付番結果の企業食材CDを取得
            return $ruleMasterDao->selectRuleAndAutoKigyoShokuzaiCode($kigyoCode, $shiiresakiCode, $gyoshaShokuzaiCode, '', $shokuzaiRuleMaster);
        } else {
            //初期値で取得
            return [
                'autoKigyoShokuzaiCode' => '',
                'errorMessage'          => '',
            ];
        }
    }

    /**
     * その他マスタ情報の取得処理。
     *
     * @param string $kigyoCode      企業CD
     * @param string $shiiresakiCode 仕入先CD
     * @return array その他マスタ情報
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectOtherMaster(string $kigyoCode, string $shiiresakiCode): array
    {
        $otherMaster = [];
        $otherMaster['発注ｺﾝﾄﾛｰﾙ存在ﾌﾗｸﾞ'] = $this->selectExistHacchuControl($kigyoCode);
        $otherMaster['中分類マスタ存在ﾌﾗｸﾞ'] = $this->selectExistChubunrui($kigyoCode);
        $otherMaster['仕入先配ﾊﾟﾀｰﾝマスタ存在ﾌﾗｸﾞ'] = $this->selectExistShiiresakiDeliveryPattern($kigyoCode, $shiiresakiCode);
        $tradeSettingData = $this->selectTradeSettingData($kigyoCode, $shiiresakiCode);
        $otherMaster['N価使用区分'] = $tradeSettingData['N価使用区分'];
        $otherMaster['消費税率区分初期値'] = $tradeSettingData['消費税率区分'];
        $kigyoShiiresakiData = $this->selectKigyoShiiresakiData($kigyoCode, $shiiresakiCode);
        $otherMaster['企業仕入先マスタ存在ﾌﾗｸﾞ'] = $kigyoShiiresakiData['企業仕入先マスタ存在ﾌﾗｸﾞ'];
        $otherMaster['業者委任ﾌﾗｸﾞ'] = $kigyoShiiresakiData['業者委任ﾌﾗｸﾞ'];
        $otherMaster['店舗単価強制自動反映区分'] = $kigyoShiiresakiData['店舗単価強制自動反映区分'];
        $otherMaster['食材自動承認区分'] = $kigyoShiiresakiData['食材自動承認区分'];
        $otherMaster['食材自動切換区分'] = $kigyoShiiresakiData['食材自動切換区分'];
        $otherMaster['承認ﾙｰﾄ使用区分'] = $kigyoShiiresakiData['食材承認ルート使用有無区分'];
        $otherMaster['相場品使用区分'] = $kigyoShiiresakiData['相場品使用区分'];
        $otherMaster['店舗毎単価使用区分'] = $kigyoShiiresakiData['店舗毎単価使用区分'];

        return $otherMaster;
    }

    /**
     * その他マスタ情報をJSON用にkey変更する
     *
     * @param array $otherMaster_raw その他マスタ情報（key日本語）
     * @return array その他マスタ情報（key英語）
     */
    public function convertOtherMaster(array $otherMaster_raw): array
    {
        $otherMaster = [];
        $otherMaster['hacchuControlFlag'] = $otherMaster_raw['発注ｺﾝﾄﾛｰﾙ存在ﾌﾗｸﾞ'];
        $otherMaster['existChubunruiMasterFlag'] = $otherMaster_raw['中分類マスタ存在ﾌﾗｸﾞ'];
        $otherMaster['existShiiresakiDeliveryPatternMasterFlag'] = $otherMaster_raw['仕入先配ﾊﾟﾀｰﾝマスタ存在ﾌﾗｸﾞ'];
        $otherMaster['useTankaNKubun'] = $otherMaster_raw['N価使用区分'];
        $otherMaster['taxRateKubunDefault'] = $otherMaster_raw['消費税率区分初期値'];
        $otherMaster['existKigyoShiiresakiMasterFlag'] = $otherMaster_raw['企業仕入先マスタ存在ﾌﾗｸﾞ'];
        $otherMaster['gyoshaDelegationFlag'] = $otherMaster_raw['業者委任ﾌﾗｸﾞ'];
        $otherMaster['tenpoTankaAutoReflectionKubun'] = $otherMaster_raw['店舗単価強制自動反映区分'];
        $otherMaster['shokuzaiAutoShoninKubun'] = $otherMaster_raw['食材自動承認区分'];
        $otherMaster['shokuzaiAutoSwitchKubun'] = $otherMaster_raw['食材自動切換区分'];
        $otherMaster['useShoninRouteKubun'] = $otherMaster_raw['承認ﾙｰﾄ使用区分'];
        $otherMaster['useSoubahinKubun'] = $otherMaster_raw['相場品使用区分'];
        $otherMaster['perTenpoTankaKubun'] = $otherMaster_raw['店舗毎単価使用区分'];
        return $otherMaster;
    }

    /**
     * 企業リスト取得処理。
     *
     * @param string $shiiresakiCode 仕入先コード
     * @return array 企業リスト
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectKigyo(string $shiiresakiCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
   M_企業選択.企業CD AS 企業CD
 , M_企業.企業略称 AS 企業略称
FROM M_企業選択 WITH(NOLOCK)
  INNER JOIN M_企業
    ON M_企業.企業CD = M_企業選択.企業CD
  LEFT JOIN M_食材登録ﾙｰﾙ AS 企業ルール WITH(NOLOCK)
    ON M_企業選択.企業CD = 企業ルール.企業CD AND 企業ルール.仕入先CD = 0
  LEFT JOIN M_食材登録ﾙｰﾙ AS 仕入ルール WITH(NOLOCK)
    ON M_企業選択.企業CD = 企業ルール.企業CD AND 企業ルール.仕入先CD = M_企業選択.仕入先CD
WHERE M_企業選択.仕入先CD = :shiiresakiCode
  AND ISNULL(企業ルール.新規登録権限区分,ISNULL(仕入ルール.新規登録権限区分,3)) <> 1
ORDER BY M_企業選択.企業CD
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', (int)$shiiresakiCode);
        return $stmt->selectArrayData();
    }

    /**
     * 取引設定マスタデータ取得処理。
     *
     * @param string $kigyoCode      企業コード
     * @param string $shiiresakiCode 仕入先コード
     * @return array 取引設定マスタデータ
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectTradeSettingData(string $kigyoCode, string $shiiresakiCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT ISNULL(N価使用区分, 0) AS N価使用区分
       ,CASE WHEN M_取引設定.消費税率区分 IS NULL
             THEN ISNULL(M_仕入先.消費税率区分, 0)
             ELSE M_取引設定.消費税率区分 END AS 消費税率区分
  FROM M_仕入先 WITH(NOLOCK)
  LEFT JOIN M_取引設定 WITH(NOLOCK)
    ON M_取引設定.仕入先CD = M_仕入先.仕入先CD
   AND M_取引設定.企業CD = :kigyoCode
 WHERE M_仕入先.仕入先CD = :shiiresakiCode
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', (int)$kigyoCode);
        $stmt->bindIntValue('shiiresakiCode', (int)$shiiresakiCode);
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            return [
                'N価使用区分'  => '0',
                '消費税率区分' => '0',
            ];
        }
    }

    /**
     * 企業仕入先マスタデータ取得処理。
     *
     * @param string $kigyoCode      企業コード
     * @param string $shiiresakiCode 仕入先コード
     * @return array 企業仕入先マスタデータ
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectKigyoShiiresakiData(string $kigyoCode, string $shiiresakiCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT 業者委任ﾌﾗｸﾞ
       ,店舗単価強制自動反映区分
       ,食材自動承認区分
       ,食材自動切換区分
       ,食材承認ルート使用有無区分
       ,相場品使用区分
       ,店舗毎単価使用区分
FROM M_企業仕入先 WITH(NOLOCK)
WHERE 企業CD = :kigyoCode
  AND 仕入先CD = :shiiresakiCode
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', (int)$kigyoCode);
        $stmt->bindIntValue('shiiresakiCode', (int)$shiiresakiCode);
        try {
            $result = $stmt->selectFirstRow();
            $result += ['企業仕入先マスタ存在ﾌﾗｸﾞ' => '1'];
            return $result;
        } catch (AspitNoRecordException $e) {
            return [
                '業者委任ﾌﾗｸﾞ'             => '0',
                '店舗単価強制自動反映区分' => '0',
                '食材自動承認区分'         => '0',
                '食材自動切換区分'         => '0',
                '食材承認ルート使用有無区分'  => '0',
                '相場品使用区分'           => '0',
                '店舗毎単価使用区分'       => '0',
                '企業仕入先マスタ存在ﾌﾗｸﾞ'    => '0'
            ];
        }
    }

    /**
     * 追加配送パターン設定レイヤの表示用情報取得
     * @param string $shiiresakiCode 仕入先コード
     * @param string $kigyoCode      企業コード
     * @return array 追加配送パターン設定レイヤ表示用情報
     * @throws AspitDatabaseException
     * @throws AspitDatabaseArgumentException
     */
    public function selectShiiresakiDeliveryPatternData(string $shiiresakiCode, string $kigyoCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT 配送ﾊﾟﾀｰﾝCD
       ,配送ﾊﾟﾀｰﾝ名称
FROM M_仕入先配送ﾊﾟﾀｰﾝ
WHERE 仕入先CD = :shiiresakiCode
  AND 企業CD = :kigyoCode
ORDER BY 配送ﾊﾟﾀｰﾝCD
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', (int)$kigyoCode);
        $stmt->bindIntValue('shiiresakiCode', (int)$shiiresakiCode);
        return $stmt->selectArrayData();
    }
#endregion

#region "確認処理系"
    /**
     * M_発注ｺﾝﾄﾛｰﾙ存在チェック
     *
     * @param string $kigyoCode 企業コード
     * @return bool 存在する場合、true
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectExistHacchuControl(string $kigyoCode): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
FROM M_発注ｺﾝﾄﾛｰﾙ WITH(NOLOCK)
WHERE 企業CD = :kigyoCode
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', (int)$kigyoCode);
        return $stmt->selectExistData();
    }

    /**
     * M_中分類存在チェック
     *
     * @param string $kigyoCode 企業コード
     * @return bool 存在する場合、true
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectExistChubunrui(string $kigyoCode): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
FROM M_中分類 WITH(NOLOCK)
WHERE 企業CD = :kigyoCode
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', (int)$kigyoCode);
        return $stmt->selectExistData();
    }

    /**
     * M_仕入先配送ﾊﾟﾀｰﾝ存在チェック
     *
     * @param string $kigyoCode      企業コード
     * @param string $shiiresakiCode 仕入先コード
     * @return bool 存在する場合、true
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectExistShiiresakiDeliveryPattern(string $kigyoCode, string $shiiresakiCode): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
FROM M_仕入先配送ﾊﾟﾀｰﾝ WITH(NOLOCK)
WHERE 企業CD = :kigyoCode
  AND 仕入先CD = :shiiresakiCode
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', (int)$kigyoCode);
        $stmt->bindIntValue('shiiresakiCode', (int)$shiiresakiCode);
        return $stmt->selectExistData();
    }

    /**
     * M_企業食材の存在チェック
     * @param string $kigyoCode         企業コード
     * @param string $kigyoShokuzaiCode 企業食材コード
     * @return bool 存在する場合、true
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectExistKigyoShokuzai(string $kigyoCode, string $kigyoShokuzaiCode): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
FROM M_企業食材
WHERE 企業CD = :kigyoCode
  AND 企業食材CD = :kigyoShokuzaiCode
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', (int)$kigyoCode);
        $stmt->bindStrValue('kigyoShokuzaiCode', $kigyoShokuzaiCode);
        return $stmt->selectExistData();
    }

    /**
     * M_業者企業食材の存在チェック（仕入先食材CD重複チェック用：重複は更新NG）
     * @param string $gyoshaCode         業者コード
     * @param string $gyoshaShokuzaiCode 業者食材コード
     * @param string $kigyoCode          企業コード
     * @return bool 存在する場合、true
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectExistGyoshaShokuzai(string $gyoshaCode, string $gyoshaShokuzaiCode, string $kigyoCode): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
FROM M_業者企業食材
WHERE 業者CD = :gyoshaCode
  AND 業者食材CD = :gyoshaShokuzaiCode
  AND 企業CD = :kigyoCode
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('gyoshaCode', (int)$gyoshaCode);
        $stmt->bindStrValue('gyoshaShokuzaiCode', $gyoshaShokuzaiCode);
        $stmt->bindIntValue('kigyoCode', (int)$kigyoCode);
        return $stmt->selectExistData();
    }

    /**
     * M_業者企業食材の存在チェック（企業食材CD重複チェック用：重複したらその旨をメッセージ表示する（更新NGにはしない））
     * @param int    $shokuzaiId        食材ID
     * @param string $gyoshaCode        業者コード
     * @param string $kigyoShokuzaiCode 企業食材コード
     * @param string $kigyoCode         企業コード
     * @return bool 存在する場合、true
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectExistKigyoShokuzaiCode_Gyosha(int $shokuzaiId, string $gyoshaCode, string $kigyoShokuzaiCode, string $kigyoCode): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
FROM M_業者企業食材
WHERE 業者CD = :gyoshaCode
  AND 企業食材CD = :kigyoShokuzaiCode
  AND 企業CD = :kigyoCode
  AND 食材ID <> :shokuzaiId
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('gyoshaCode', (int)$gyoshaCode);
        $stmt->bindStrValue('kigyoShokuzaiCode', $kigyoShokuzaiCode);
        $stmt->bindIntValue('kigyoCode', (int)$kigyoCode);
        $stmt->bindIntValue('shokuzaiId', $shokuzaiId);
        return $stmt->selectExistData();
    }

    /**
     * M_業者企業食材の存在チェック（データ削除チェック用：食材IDで判断）
     * @param int $shokuzaiId 食材ID
     * @return array データ削除チェック用データ
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectExistGyoshaShokuzaiByShokuzaiId(int $shokuzaiId): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT 業者食材CD
       ,削除予定日付
FROM M_業者企業食材
WHERE 食材ID = :shokuzaiId
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shokuzaiId', $shokuzaiId);
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            return [];
        }
    }


    /**
     * M_業者企業食材の存在チェック（企自動切替可否による企業食材自動切替DB処理区分の判断）
     * @param array  $kigyoShokuzai 企業食材
     * @param string $gyoshaCode    業者コード
     * @param string $handlingDateStart
     * @return bool 存在する場合、true
     * @throws AspitDatabaseException DBエラー発生時。
     * @throws AspitDatabaseArgumentException
     */
    public function selectExistGyoshaShokuzai_autoSwitch(array $kigyoShokuzai, string $gyoshaCode, string $handlingDateStart): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
FROM M_業者企業食材
WHERE 業者CD = :gyoshaCode
  AND 食材ID = :shokuzaiId
SQL;
        if (!empty($kigyoShokuzai['新食材ID'])) {
            $sql = str_replace('AND 食材ID = :shokuzaiId', 'AND 食材ID in (:oldShokuzaiId, :newShokuzaiId)', $sql);
        }
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('gyoshaCode', (int)$gyoshaCode);
        if (!empty($kigyoShokuzai['新食材ID'])) {
            $stmt->bindIntValue('oldShokuzaiId', (int)$kigyoShokuzai['旧食材ID']);
            $stmt->bindIntValue('newShokuzaiId', (int)$kigyoShokuzai['新食材ID']);
            $result = $stmt->selectArrayData();
            return (count($result) === 2) && ($handlingDateStart < $kigyoShokuzai['新仕入先開始日']);
        } else {
            $stmt->bindIntValue('shokuzaiId', (int)$kigyoShokuzai['旧食材ID']);
            return $stmt->selectExistData();
        }
    }

    /**
     * 企業更新チェック（企業側で承認されていたら更新NG）
     * @param string $gyoshaCode         業者コード
     * @param string $kigyoCode          企業コード
     * @param string $gyoshaShokuzaiCode 業者食材コード
     * @return bool 存在する場合、true
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectValidateKigyoUpdate(string $gyoshaCode, string $kigyoCode, string $gyoshaShokuzaiCode): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT 業者食材CD
FROM M_業者企業食材
WHERE 業者CD = :gyoshaCode
  AND 企業CD = :kigyoCode
  AND 業者食材CD = :gyoshaShokuzaiCode
  AND ISNULL(企業反映日付,'') <> ''
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('gyoshaCode', (int)$gyoshaCode);
        $stmt->bindIntValue('kigyoCode', (int)$kigyoCode);
        $stmt->bindStrValue('gyoshaShokuzaiCode', $gyoshaShokuzaiCode);
        return $stmt->selectExistData();
    }

    /**
     * 配送パターン実績チェック（発注締前のデータが存在するかどうか）
     *
     * トランザクション前のデータチェック時は結果をJSONで返却することになるので、エイリアス名を英語にしておく
     * @param string $kigyoCode         企業コード
     * @param string $shiiresakiCode    仕入先コード
     * @param string $kigyoShokuzaiCode 企業食材コード
     * @param array  $patternCode       配送パターンコード
     * @return array                   配送パターン
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectValidateRemovedDeliveryPatternNoUsed(string $kigyoCode, string $shiiresakiCode, string $kigyoShokuzaiCode, array $patternCode): array
    {
        if (empty($patternCode)) {
            return [];
        }
        //SQL構築
        $sql = <<<SQL
SELECT
 実績データ.店舗CD AS tenpoCode
,実績データ.納品日 AS nouhinDate
,実績データ.配送ﾊﾟﾀｰﾝCD AS deliveryPatternCode
,CASE 実績データ.配送ﾊﾟﾀｰﾝCD WHEN 0 THEN '基本配送' ELSE ISNULL(M_仕入先配送ﾊﾟﾀｰﾝ.配送ﾊﾟﾀｰﾝ名称,'') END AS deliveryPatternName
FROM (
  SELECT
   企業CD
  ,仕入先CD
  ,店舗CD
  ,納品日
  ,企業食材CD
  ,配送ﾊﾟﾀｰﾝCD
  FROM H_発注F
  WHERE H_発注F.企業CD = :kigyoCode_01
    AND H_発注F.仕入先CD = :shiiresakiCode_01
    AND H_発注F.企業食材CD = :kigyoShokuzaiCode_01
    AND H_発注F.発注締ﾌﾗｸﾞ = 0
    AND H_発注F.発注数量 <> 0
  UNION
  SELECT
   企業CD
  ,仕入先CD
  ,店舗CD
  ,納品日
  ,企業食材CD
  ,配送ﾊﾟﾀｰﾝCD
  FROM H_発注予定F
  WHERE H_発注予定F.企業CD = :kigyoCode_02
    AND H_発注予定F.仕入先CD = :shiiresakiCode_02
    AND H_発注予定F.企業食材CD = :kigyoShokuzaiCode_02
    AND ISNULL(H_発注予定F.発注日,'') = ''
    AND H_発注予定F.発注予定数量 <> 0
) AS 実績データ
  LEFT JOIN M_仕入先配送ﾊﾟﾀｰﾝ WITH(NOLOCK)
    ON M_仕入先配送ﾊﾟﾀｰﾝ.企業CD = 実績データ.企業CD
   AND M_仕入先配送ﾊﾟﾀｰﾝ.仕入先CD = 実績データ.仕入先CD
   AND M_仕入先配送ﾊﾟﾀｰﾝ.配送ﾊﾟﾀｰﾝCD = 実績データ.配送ﾊﾟﾀｰﾝCD
  WHERE 実績データ.企業CD = :kigyoCode_03
    AND 実績データ.企業食材CD = :kigyoShokuzaiCode_03
    AND 実績データ.配送ﾊﾟﾀｰﾝCD IN (:deliveryPatternCode)
  ORDER BY tenpoCode,nouhinDate,deliveryPatternCode
SQL;

        $replace = 'AND 実績データ.配送ﾊﾟﾀｰﾝCD IN (';
        foreach ($patternCode as $index => $code) {
            if ($index > 0) {
                $replace .= ',';
            }
            $replace .= ":deliveryPatternCode_$index";
        }
        $replace .= ')';
        $sql = str_replace('AND 実績データ.配送ﾊﾟﾀｰﾝCD IN (:deliveryPatternCode)', $replace, $sql);

        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_01', (int)$kigyoCode);
        $stmt->bindIntValue('shiiresakiCode_01', (int)$shiiresakiCode);
        $stmt->bindStrValue('kigyoShokuzaiCode_01', $kigyoShokuzaiCode);
        $stmt->bindIntValue('kigyoCode_02', (int)$kigyoCode);
        $stmt->bindIntValue('shiiresakiCode_02', (int)$shiiresakiCode);
        $stmt->bindStrValue('kigyoShokuzaiCode_02', $kigyoShokuzaiCode);
        $stmt->bindIntValue('kigyoCode_03', (int)$kigyoCode);
        $stmt->bindStrValue('kigyoShokuzaiCode_03', $kigyoShokuzaiCode);
        foreach ($patternCode as $index => $code) {
            $stmt->bindIntValue("deliveryPatternCode_$index", (int)$code);
        }
        return $stmt->selectArrayData();
    }

    /**
     * 配送パターン変更制御設定の有無
     *
     * @param string $kigyoCode      企業コード
     * @param string $shiiresakiCode 仕入先コード
     * @return bool                  設定が存在するときTrue
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectExistsDeliveryPatternChangeControl(string $kigyoCode, string $shiiresakiCode): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT * FROM [MNT_食材マスタ配送パターン変更制御]
 WHERE [企業CD]   = :kigyoCode
   AND [仕入先CD] = :shiiresakiCode
SQL;

        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
        return $stmt->selectExistData();
    }

    /**
     * 企業データ更新区分の取得
     * @param Tmf210ShokuzaiData $shokuzaiData 食材データ
     * @return array 取得データ
     * @throws AspitDatabaseException DBエラー発生時。
     * @throws AspitDatabaseArgumentException
     * @throws AspitNoRecordException
     *
     */
    public function selectKigyoDataUpdateKubun(Tmf210ShokuzaiData $shokuzaiData): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT 相場品区分
       ,ISNULL(企業反映日付,'') AS 企業反映日付
       ,ISNULL(企業食材.企業CD, 0) AS 企業食材企業CD
       ,ISNULL(現地区食材.企業CD, 0) AS 地区企業CD
       ,ISNULL(現店舗食材.企業CD, 0) AS 店舗企業CD
FROM M_業者企業食材
  LEFT JOIN M_企業食材 AS 現食材
    ON 現食材.企業CD = M_業者企業食材.企業CD
   AND 現食材.企業食材CD = M_業者企業食材.企業食材CD
  LEFT JOIN M_企業食材 AS 企業食材
    ON 企業食材.新食材ID = M_業者企業食材.食材ID
    OR 企業食材.旧食材ID = M_業者企業食材.食材ID
  LEFT JOIN M_食材地区単価 AS 現地区食材
    ON 現地区食材.新食材ID = M_業者企業食材.食材ID
    OR 現地区食材.旧食材ID = M_業者企業食材.食材ID
  LEFT JOIN M_食材店舗単価 AS 現店舗食材
    ON 現店舗食材.新食材ID = M_業者企業食材.食材ID
    OR 現店舗食材.旧食材ID = M_業者企業食材.食材ID
  LEFT JOIN M_企業仕入先
    ON M_企業仕入先.企業CD = M_業者企業食材.企業CD
  AND M_企業仕入先.仕入先CD = M_業者企業食材.業者CD
WHERE 食材ID = :shokuzaiId
SQL;

        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shokuzaiId', $shokuzaiData->getShokuzaiId());
        return $stmt->selectFirstRow();
    }

    /**
     * 企業データ更新区分の判断
     * @param Tmf210ShokuzaiData $shokuzaiData 食材データ
     * @param array              $otherMaster  その他マスタ
     * @param ShokuzaiRuleMaster $shokuzaiRule 食材登録ルール設定データ
     * @return string 企業データ更新区分
     * @throws AspitDatabaseException
     * @throws AspitNoRecordException
     * @throws AspitDatabaseArgumentException
     */
    public function getKigyoDataUpdateKubun(Tmf210ShokuzaiData $shokuzaiData, array $otherMaster, ShokuzaiRuleMaster $shokuzaiRule): string
    {
        $result = $this->selectKigyoDataUpdateKubun($shokuzaiData);
        if ($result['企業反映日付'] === '' || ($result['企業食材企業CD'] === '0' && $result['地区企業CD'] === '0' && $result['店舗企業CD'] === '0')) {
            return Tmf210ShokuzaiData::KIGYO_DATA_UPDATE_KUBUN_INSERT;
        }
        if ($shokuzaiData->isAutoShonin($otherMaster['食材自動承認区分'])) {
            return Tmf210ShokuzaiData::KIGYO_DATA_UPDATE_KUBUN_UPDATE_AUTO_APPROVED;
        }
        if ($result['相場品区分'] === SoubahinKubun::SOUBAHIN && $shokuzaiData->getValue('soubahinKubun') === SoubahinKubun::SOUBAHIN && $shokuzaiRule->isApprovalNotice_soubahinTankaChange()) {
            return Tmf210ShokuzaiData::KIGYO_DATA_UPDATE_KUBUN_UPDATE_SOUBAHIN;
        }
        return Tmf210ShokuzaiData::KIGYO_DATA_UPDATE_KUBUN_UPDATE_NORMAL;
    }

    /**
     * 更新対象項目の確認（変更する項目があるかどうか）
     * @param Tmf210ShokuzaiData $shokuzaiData         食材データ
     * @param array              $otherMaster          その他マスタ
     * @param string             $useFDBKubun          FDB使用区分
     * @param string             $createDateTime       ワークテーブル作成日時
     * @param string             $kigyoDataUpdateKubun 企業データ更新区分
     * @return bool
     * @throws AspitDatabaseException
     */
    public function selectExistChangedColumn(Tmf210ShokuzaiData $shokuzaiData, array $otherMaster, string $useFDBKubun, string $createDateTime, string $kigyoDataUpdateKubun): bool
    {
        $AddedOptionalDeliveryPatternCodeArray = $shokuzaiData->getOptionalDeliveryPatternCodeArrayAdded();
        //SQL構築
        $sql = <<<SQL
SELECT *
FROM M_業者企業食材
WHERE 食材ID = :shokuzaiId
  AND '更新対象項目が変更されている場合'
SQL;
        $search = "AND '更新対象項目が変更されている場合'";
        $replace = <<<PARTS
  AND (M_業者企業食材.業者食材CD <> :shiiresakiShokuzaiCode
   OR M_業者企業食材.企業食材CD <> :kigyoShokuzaiCode
   OR M_業者企業食材.業者食材名称 <> :shiiresakiShokuzaiName
   OR M_業者企業食材.業者食材ｶﾅ名称 <> :shiiresakiShokuzaiKana
   OR M_業者企業食材.規格 <> :kikaku_00
   OR M_業者企業食材.規格ｶﾅ名称 <> :kikakuKana
   OR M_業者企業食材.業者取扱開始日 <> :handlingDateStart_00
   OR M_業者企業食材.業者取扱終了日 <> :handlingDateEnd_00
   OR M_業者企業食材.配送ﾊﾟﾀｰﾝCD <> :deliveryPatternCode_00
   OR M_業者企業食材.温度帯 <> :temperatureZone
   OR M_業者企業食材.商品情報管理区分 <> :itemInfoKanriKubun
   OR M_業者企業食材.食材承認ﾙｰﾄCD <> :shokuzaiShoninRouteCode
   OR M_業者企業食材.業者新単価開始日 <> :newTankaBeginDate_00
   OR M_業者企業食材.業者本部旧売価 <> :honbuTanka_00
   OR M_業者企業食材.業者本部新売価 <> :newHonbuTanka_00
   OR M_業者企業食材.業者店舗旧売価 <> :tenpoTanka_00
   OR M_業者企業食材.業者店舗新売価 <> :newTenpoTanka_00
   OR M_業者企業食材.業者店舗旧単価適用区分 <> :tenpoTankaKubun_00
   OR M_業者企業食材.業者店舗新単価適用区分 <> :newTenpoTankaKubun_00
   OR M_業者企業食材.業者発注単位 <> :hacchuTani_00
   OR M_業者企業食材.業者発注入数 <> :hacchuIrisu_00
   OR M_業者企業食材.業者備考 <> :memo_00
   OR M_業者企業食材.業者単価単位 <> :tankaTani_00
   OR M_業者企業食材.業者小数発注 <> :decimalHacchu_00
   OR M_業者企業食材.消費税率区分 <> :taxRateKubun
   OR M_業者企業食材.業者消費税区分 <> :taxKubun_00
   OR CASE WHEN ISNULL(M_業者企業食材.業者新消費税区分開始日, '') = '' THEN '9999/99/99' ELSE M_業者企業食材.業者新消費税区分開始日 END <> :newTaxKubunBeginDate_00
   OR M_業者企業食材.業者新消費税区分 <> :newTaxKubun_00
   OR M_業者企業食材.業者発注区分 <> :hacchuKubun_00
   OR M_業者企業食材.業者物流区分 <> :butsuryuKubun_00
   OR M_業者企業食材.諸口区分 <> :shokuchiKubun
   OR M_業者企業食材.業者相場品区分 <> :soubahinKubun_00
   OR M_業者企業食材.業者JANCD <> :JANCode
   OR M_業者企業食材.不定貫対象区分 <> :futeikanTargetKubun
   OR M_業者企業食材.伝票明細入力対象区分 <> :denpyoMeisaiInputTargetKubun
   OR ISNULL(M_業者企業食材.添付ﾌｧｲﾙID1,0) <> :attachmentFile1
   OR ISNULL(M_業者企業食材.添付ﾌｧｲﾙID2,0) <> :attachmentFile2
   OR ISNULL(M_業者企業食材.添付ﾌｧｲﾙID3,0) <> :attachmentFile3
PARTS;
        if (($otherMaster['業者委任ﾌﾗｸﾞ'] === '1') || ($shokuzaiData->isUnapprovedInsert())) {
            // 企業管理項目（業者委任項目）
            $replace .= <<<PARTS
   OR M_業者企業食材.企業食材名称 <> :kigyoShokuzaiName
   OR M_業者企業食材.企業食材ｶﾅ名称 <> :kigyoShokuzaiKana
   OR M_業者企業食材.大分類CD <> :daibunruiCode
   OR M_業者企業食材.中分類CD <> :chubunruiCode
PARTS;
        }
        if ($shokuzaiData->isAutoShonin($otherMaster['食材自動承認区分'])) {
            // 企業情報（単価情報以外）
            $replace .= <<<PARTS
   OR M_業者企業食材.取扱開始日 <> :handlingDateStart_kigyo
   OR M_業者企業食材.取扱終了日 <> :handlingDateEnd_kigyo
   OR M_業者企業食材.企業更新ﾌﾗｸﾞ = 1
PARTS;
        }
        if ($kigyoDataUpdateKubun !== Tmf210ShokuzaiData::KIGYO_DATA_UPDATE_KUBUN_UPDATE_NORMAL) {
            // 企業情報(単価情報）
            $replace .= <<<PARTS
   OR M_業者企業食材.新単価開始日 <> :newTankaBeginDate_kigyo
   OR M_業者企業食材.本部旧売価 <> :honbuTanka_kigyo
   OR M_業者企業食材.本部新売価 <> :newHonbuTanka_kigyo
   OR M_業者企業食材.店舗旧売価 <> :tenpoTanka_kigyo
   OR M_業者企業食材.店舗新売価 <> :newTenpoTanka_kigyo
   OR M_業者企業食材.店舗旧単価適用区分 <> :tenpoTankaKubun_kigyo
   OR M_業者企業食材.店舗新単価適用区分 <> :newTenpoTankaKubun_kigyo
   OR M_業者企業食材.発注単位 <> :hacchuTani_kigyo
   OR M_業者企業食材.発注入数 <> :hacchuIrisu_kigyo
   OR M_業者企業食材.備考 <> :memo_kigyo
   OR M_業者企業食材.単価単位 <> :tankaTani_kigyo
   OR M_業者企業食材.小数発注 <> :decimalHacchu_kigyo
   OR M_業者企業食材.消費税区分 <> :taxKubun_kigyo
   OR CASE WHEN ISNULL(M_業者企業食材.新消費税区分開始日, '') = '' THEN '9999/99/99' ELSE M_業者企業食材.新消費税区分開始日 END <> :newTaxKubunBeginDate_kigyo
   OR M_業者企業食材.新消費税区分 <> :newTaxKubun_kigyo
   OR M_業者企業食材.発注区分 <> :hacchuKubun_kigyo
   OR M_業者企業食材.物流区分 <> :butsuryuKubun_kigyo
   OR M_業者企業食材.相場品区分 <> :soubahinKubun_kigyo
PARTS;
        }
        if ($shokuzaiData->hasPrevTankaInfo()) {
            // 前回単価情報
            $replace .= <<<PARTS
   OR M_業者企業食材.業者前回新単価開始日 <> M_業者企業食材.業者新単価開始日
   OR M_業者企業食材.業者前回本部旧売価 <> M_業者企業食材.業者本部旧売価
   OR M_業者企業食材.業者前回本部新売価 <> M_業者企業食材.業者本部新売価
   OR M_業者企業食材.業者前回店舗旧売価 <> M_業者企業食材.業者店舗旧売価
   OR M_業者企業食材.業者前回店舗新売価 <> M_業者企業食材.業者店舗新売価
PARTS;
        }
        if ($shokuzaiData->hasPrevTankaInfo() &&
            $kigyoDataUpdateKubun !== Tmf210ShokuzaiData::KIGYO_DATA_UPDATE_KUBUN_UPDATE_NORMAL) {
            // 企業前回単価情報
            $replace .= <<<PARTS
   OR M_業者企業食材.前回新単価開始日 <> M_業者企業食材.新単価開始日
   OR M_業者企業食材.前回本部旧売価 <> M_業者企業食材.本部旧売価
   OR M_業者企業食材.前回本部新売価 <> M_業者企業食材.本部新売価
   OR M_業者企業食材.前回店舗旧売価 <> M_業者企業食材.店舗旧売価
   OR M_業者企業食材.前回店舗新売価 <> M_業者企業食材.店舗新売価
PARTS;
        }

        if ($shokuzaiData->isTankaExist(2)) {
            // 2価設定がある場合
            $replace .= <<<PARTS
   OR NOT EXISTS
       (SELECT * FROM M_業者企業食材_単価 WITH(NOLOCK)
         WHERE M_業者企業食材_単価.食材ID = M_業者企業食材.食材ID
           AND M_業者企業食材_単価.食材ID枝番 = 2
           AND M_業者企業食材_単価.業者本部旧売価 = :honbuTanka_2
           AND M_業者企業食材_単価.業者店舗旧売価 = :tenpoTanka_2
           AND M_業者企業食材_単価.業者店舗旧単価適用区分 = :tenpoTankaKubun_2
           AND M_業者企業食材_単価.業者新単価開始日 = :newTankaBeginDate_2
           AND M_業者企業食材_単価.業者本部新売価 = :newHonbuTanka_2
           AND M_業者企業食材_単価.業者店舗新売価 = :newTenpoTanka_2
           AND M_業者企業食材_単価.業者店舗新単価適用区分 = :newTenpoTankaKubun_2
           AND M_業者企業食材_単価.業者発注単位 = :hacchuTani_2
           AND M_業者企業食材_単価.業者発注入数 = :hacchuIrisu_2
       )
PARTS;
        } else {
            //2価設定が無い場合
            $replace .= <<<PARTS
   OR EXISTS
       (SELECT * FROM M_業者企業食材_単価 WITH(NOLOCK)
         WHERE M_業者企業食材_単価.食材ID = M_業者企業食材.食材ID
           AND M_業者企業食材_単価.食材ID枝番 = 2
       )
PARTS;
        }
        if ($shokuzaiData->isTankaExist(3)) {
            // 3価設定がある場合
            $replace .= <<<PARTS
   OR NOT EXISTS
       (SELECT * FROM M_業者企業食材_単価 WITH(NOLOCK)
        WHERE M_業者企業食材_単価.食材ID = M_業者企業食材.食材ID
           AND M_業者企業食材_単価.食材ID枝番 = 3
           AND M_業者企業食材_単価.業者本部旧売価 = :honbuTanka_3
           AND M_業者企業食材_単価.業者店舗旧売価 = :tenpoTanka_3
           AND M_業者企業食材_単価.業者店舗旧単価適用区分 = :tenpoTankaKubun_3
           AND M_業者企業食材_単価.業者新単価開始日 = :newTankaBeginDate_3
           AND M_業者企業食材_単価.業者本部新売価 = :newHonbuTanka_3
           AND M_業者企業食材_単価.業者店舗新売価 = :newTenpoTanka_3
           AND M_業者企業食材_単価.業者店舗新単価適用区分 = :newTenpoTankaKubun_3
           AND M_業者企業食材_単価.業者発注単位 = :hacchuTani_3
           AND M_業者企業食材_単価.業者発注入数 = :hacchuIrisu_3
       )
PARTS;
        } else {
            //3価設定が無い場合
            $replace .= <<<PARTS
   OR EXISTS
       (SELECT * FROM M_業者企業食材_単価 WITH(NOLOCK)
         WHERE M_業者企業食材_単価.食材ID = M_業者企業食材.食材ID
           AND M_業者企業食材_単価.食材ID枝番 = 3
       )
PARTS;
        }

        if (!empty($AddedOptionalDeliveryPatternCodeArray)) {
            //仕入先追加配送パターンが存在する場合
            $replace .= <<<PARTS
   OR NOT EXISTS
       (SELECT * FROM M_仕入先追加配送ﾊﾟﾀｰﾝ WITH(NOLOCK)
         WHERE M_仕入先追加配送ﾊﾟﾀｰﾝ.食材ID = M_業者企業食材.食材ID
           AND M_仕入先追加配送ﾊﾟﾀｰﾝ.配送ﾊﾟﾀｰﾝCD IN (
PARTS;
            foreach ($AddedOptionalDeliveryPatternCodeArray as $index => $code) {
                if ($index > 0) {
                    $replace .= ',';
                }
                $replace .= ":optionalDeliveryPatternCode_1_$index";
            }
            $replace .= ') ) ';
        }
        $replace .= <<<PARTS
    OR EXISTS
       (SELECT * FROM M_仕入先追加配送ﾊﾟﾀｰﾝ WITH(NOLOCK)
         WHERE M_仕入先追加配送ﾊﾟﾀｰﾝ.食材ID = M_業者企業食材.食材ID
PARTS;
        if ($shokuzaiData->getValue('optionalDeliveryPatternCodeList') !== '') {
            //仕入先追加配送パターンが存在する場合
            $replace .= ' AND M_仕入先追加配送ﾊﾟﾀｰﾝ.配送ﾊﾟﾀｰﾝCD NOT IN ( ';
            foreach ($shokuzaiData->getOptionalDeliveryPatternCodeArray() as $index => $code) {
                if ($index > 0) {
                    $replace .= ',';
                }
                $replace .= ":optionalDeliveryPatternCode_2_$index";
            }
            $replace .= ') ';
        }
        $replace .= ')';

        if ($otherMaster['店舗毎単価使用区分'] === '1') {
            //店舗毎単価設定をしている場合
            $replace .= <<<PARTS
   OR EXISTS
       (SELECT * FROM WM_業者企業食材_店舗毎_対象店舗 WITH(NOLOCK)
        LEFT JOIN M_業者企業食材_店舗毎 WITH(NOLOCK)
           ON WM_業者企業食材_店舗毎_対象店舗.食材ID = M_業者企業食材_店舗毎.食材ID
          AND WM_業者企業食材_店舗毎_対象店舗.店舗CD = M_業者企業食材_店舗毎.店舗CD
        WHERE WM_業者企業食材_店舗毎_対象店舗.作成日時 = :createDateTime_perTenpo
          AND WM_業者企業食材_店舗毎_対象店舗.AspitID = :aspitId_perTenpo
          AND WM_業者企業食材_店舗毎_対象店舗.企業CD = :kigyoCode_perTenpo
          AND WM_業者企業食材_店舗毎_対象店舗.食材ID = M_業者企業食材.食材ID
          AND (M_業者企業食材_店舗毎.食材ID IS NULL
           OR WM_業者企業食材_店舗毎_対象店舗.設定区分 = :settingDelete_perTenpo
           OR WM_業者企業食材_店舗毎_対象店舗.適用開始日 <> M_業者企業食材_店舗毎.業者適用開始日
           OR WM_業者企業食材_店舗毎_対象店舗.適用終了日 <> M_業者企業食材_店舗毎.業者適用終了日
           OR WM_業者企業食材_店舗毎_対象店舗.新単価開始日 <> M_業者企業食材_店舗毎.業者新単価開始日
           OR WM_業者企業食材_店舗毎_対象店舗.本部旧売価 <> M_業者企業食材_店舗毎.業者本部旧売価
           OR WM_業者企業食材_店舗毎_対象店舗.本部新売価 <> M_業者企業食材_店舗毎.業者本部新売価
           OR WM_業者企業食材_店舗毎_対象店舗.店舗旧売価 <> M_業者企業食材_店舗毎.業者店舗旧売価
           OR WM_業者企業食材_店舗毎_対象店舗.店舗新売価 <> M_業者企業食材_店舗毎.業者店舗新売価
           OR WM_業者企業食材_店舗毎_対象店舗.店舗旧単価適用区分 <> M_業者企業食材_店舗毎.業者店舗旧単価適用区分
           OR WM_業者企業食材_店舗毎_対象店舗.店舗新単価適用区分 <> M_業者企業食材_店舗毎.業者店舗新単価適用区分
PARTS;
            if ($shokuzaiData->isAutoShonin($otherMaster['食材自動承認区分'])) {
                // 企業情報
                $replace .= <<<PARTS
           OR WM_業者企業食材_店舗毎_対象店舗.適用開始日 <> M_業者企業食材_店舗毎.適用開始日
           OR WM_業者企業食材_店舗毎_対象店舗.適用終了日 <> M_業者企業食材_店舗毎.適用終了日
PARTS;
            }
            if ($kigyoDataUpdateKubun !== Tmf210ShokuzaiData::KIGYO_DATA_UPDATE_KUBUN_UPDATE_NORMAL) {
                $replace .= <<<PARTS
           OR WM_業者企業食材_店舗毎_対象店舗.新単価開始日 <> M_業者企業食材_店舗毎.新単価開始日
           OR WM_業者企業食材_店舗毎_対象店舗.本部旧売価 <> M_業者企業食材_店舗毎.本部旧売価
           OR WM_業者企業食材_店舗毎_対象店舗.本部新売価 <> M_業者企業食材_店舗毎.本部新売価
           OR WM_業者企業食材_店舗毎_対象店舗.店舗旧売価 <> M_業者企業食材_店舗毎.店舗旧売価
           OR WM_業者企業食材_店舗毎_対象店舗.店舗新売価 <> M_業者企業食材_店舗毎.店舗新売価
           OR WM_業者企業食材_店舗毎_対象店舗.店舗旧単価適用区分 <> M_業者企業食材_店舗毎.店舗旧単価適用区分
           OR WM_業者企業食材_店舗毎_対象店舗.店舗新単価適用区分 <> M_業者企業食材_店舗毎.店舗新単価適用区分
PARTS;
            }
            $replace .= ') )';
        }

        $replace .= ')'; // 全体の括弧閉じ
        $sql = str_replace($search, $replace, $sql);

        // FDB使用区分 = 0 の場合
        if ($useFDBKubun === '0') {
            $search = 'OR M_業者企業食材.業者JANCD <> :JANCode';
            $sql = str_replace($search, '', $sql);
        }

        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('shiiresakiShokuzaiCode', $shokuzaiData->getValue('shiiresakiShokuzaiCode'));
        $stmt->bindStrValue('kigyoShokuzaiCode', $shokuzaiData->getValue('kigyoShokuzaiCode'));
        $stmt->bindStrValue('shiiresakiShokuzaiName', $shokuzaiData->getValue('shiiresakiShokuzaiName'));
        $stmt->bindStrValue('shiiresakiShokuzaiKana', $shokuzaiData->getValue('shiiresakiShokuzaiKana'));
        $stmt->bindStrValue('kikaku_00', $shokuzaiData->getValue('kikaku'));
        $stmt->bindStrValue('kikakuKana', $shokuzaiData->getValue('kikakuKana'));
        $stmt->bindStrValue('handlingDateStart_00', $shokuzaiData->getValue('handlingDateStart'));
        $stmt->bindStrValue('handlingDateEnd_00', $shokuzaiData->getValue('handlingDateEnd'));
        if ($shokuzaiData->isAutoShonin($otherMaster['食材自動承認区分'])) {
            $stmt->bindStrValue('handlingDateStart_kigyo', $shokuzaiData->getValue('handlingDateStart'));
            $stmt->bindStrValue('handlingDateEnd_kigyo', $shokuzaiData->getValue('handlingDateEnd'));
        }
        if ($kigyoDataUpdateKubun !== Tmf210ShokuzaiData::KIGYO_DATA_UPDATE_KUBUN_UPDATE_NORMAL) {
            $stmt->bindStrValue('newTankaBeginDate_kigyo', $shokuzaiData->getValue('newTankaBeginDate'));
            $stmt->bindDecValue('honbuTanka_kigyo', $shokuzaiData->getValue('honbuTanka'));
            $stmt->bindDecValue('newHonbuTanka_kigyo', $shokuzaiData->getValue('newHonbuTanka'));
            $stmt->bindDecValue('tenpoTanka_kigyo', $shokuzaiData->getValue('tenpoTanka'));
            $stmt->bindDecValue('newTenpoTanka_kigyo', $shokuzaiData->getValue('newTenpoTanka'));
            $stmt->bindIntValue('tenpoTankaKubun_kigyo', (int)$shokuzaiData->getValue('tenpoTankaKubun'));
            $stmt->bindIntValue('newTenpoTankaKubun_kigyo', (int)$shokuzaiData->getValue('newTenpoTankaKubun'));
            $stmt->bindIntValue('hacchuTani_kigyo', (int)$shokuzaiData->getValue('hacchuTani'));
            $stmt->bindDecValue('hacchuIrisu_kigyo', $shokuzaiData->getValue('hacchuIrisu'));
            $stmt->bindStrValue('memo_kigyo', $shokuzaiData->getValue('memo'));
            $stmt->bindIntValue('tankaTani_kigyo', (int)$shokuzaiData->getValue('tankaTani'));
            $stmt->bindIntValue('decimalHacchu_kigyo', (int)$shokuzaiData->getValue('decimalHacchu'));
            $stmt->bindIntValue('taxKubun_kigyo', (int)$shokuzaiData->getValue('taxKubun'));
            $stmt->bindStrValue('newTaxKubunBeginDate_kigyo', $shokuzaiData->getValue('newTaxKubunBeginDate'));
            $stmt->bindIntValue('newTaxKubun_kigyo', (int)$shokuzaiData->getValue('newTaxKubun'));
            $stmt->bindIntValue('hacchuKubun_kigyo', (int)$shokuzaiData->getValue('hacchuKubun'));
            $stmt->bindIntValue('butsuryuKubun_kigyo', (int)$shokuzaiData->getValue('butsuryuKubun'));
            if ($shokuzaiData->getValue('shokuchiKubun') === '1') {
                $stmt->bindIntValue('soubahinKubun_kigyo', 2);
            } else {
                $stmt->bindIntValue('soubahinKubun_kigyo', (int)$shokuzaiData->getValue('soubahinKubun'));
            }
        }
        $stmt->bindIntValue('deliveryPatternCode_00', (int)$shokuzaiData->getValue('deliveryPatternCode'));
        $stmt->bindIntValue('temperatureZone', (int)$shokuzaiData->getValue('temperatureZone'));
        if ($useFDBKubun === '0') {
            $stmt->bindIntValue('itemInfoKanriKubun', 0);
        } else {
            $stmt->bindIntValue('itemInfoKanriKubun', (int)$shokuzaiData->getValue('itemInfoKanriKubun'));
            $stmt->bindStrValue('JANCode', $shokuzaiData->getValue('JANCode'));
        }
        $stmt->bindIntValue('shokuzaiShoninRouteCode', (int)$shokuzaiData->getValue('shokuzaiShoninRouteCode'));
        $stmt->bindStrValue('newTankaBeginDate_00', $shokuzaiData->getValue('newTankaBeginDate'));
        $stmt->bindDecValue('honbuTanka_00', $shokuzaiData->getValue('honbuTanka'));
        $stmt->bindDecValue('newHonbuTanka_00', $shokuzaiData->getValue('newHonbuTanka'));
        $stmt->bindDecValue('tenpoTanka_00', $shokuzaiData->getValue('tenpoTanka'));
        $stmt->bindDecValue('newTenpoTanka_00', $shokuzaiData->getValue('newTenpoTanka'));
        $stmt->bindIntValue('tenpoTankaKubun_00', (int)$shokuzaiData->getValue('tenpoTankaKubun'));
        $stmt->bindIntValue('newTenpoTankaKubun_00', (int)$shokuzaiData->getValue('newTenpoTankaKubun'));
        $stmt->bindIntValue('hacchuTani_00', (int)$shokuzaiData->getValue('hacchuTani'));
        $stmt->bindDecValue('hacchuIrisu_00', $shokuzaiData->getValue('hacchuIrisu'));
        $stmt->bindStrValue('memo_00', $shokuzaiData->getValue('memo'));
        $stmt->bindIntValue('tankaTani_00', (int)$shokuzaiData->getValue('tankaTani'));
        $stmt->bindIntValue('decimalHacchu_00', (int)$shokuzaiData->getValue('decimalHacchu'));
        $stmt->bindIntValue('taxRateKubun', (int)$shokuzaiData->getValue('taxRateKubun'));
        $stmt->bindIntValue('taxKubun_00', (int)$shokuzaiData->getValue('taxKubun'));
        $stmt->bindStrValue('newTaxKubunBeginDate_00', $shokuzaiData->getValue('newTaxKubunBeginDate'));
        $stmt->bindIntValue('newTaxKubun_00', (int)$shokuzaiData->getValue('newTaxKubun'));
        $stmt->bindIntValue('hacchuKubun_00', (int)$shokuzaiData->getValue('hacchuKubun'));
        $stmt->bindIntValue('butsuryuKubun_00', (int)$shokuzaiData->getValue('butsuryuKubun'));
        $stmt->bindIntValue('shokuchiKubun', (int)$shokuzaiData->getValue('shokuchiKubun'));
        if ($shokuzaiData->getValue('shokuchiKubun') === '1') {
            $stmt->bindIntValue('soubahinKubun_00', 2);
        } else {
            $stmt->bindIntValue('soubahinKubun_00', (int)$shokuzaiData->getValue('soubahinKubun'));
        }
        $stmt->bindIntValue('futeikanTargetKubun', (int)$shokuzaiData->getValue('futeikanTargetKubun'));
        $stmt->bindIntValue('denpyoMeisaiInputTargetKubun', (int)$shokuzaiData->getValue('denpyoMeisaiInputTargetKubun'));
        $stmt->bindIntValue('attachmentFile1', (int)$shokuzaiData->getValue('attachmentFile1'));
        $stmt->bindIntValue('attachmentFile2', (int)$shokuzaiData->getValue('attachmentFile2'));
        $stmt->bindIntValue('attachmentFile3', (int)$shokuzaiData->getValue('attachmentFile3'));

        if (($otherMaster['業者委任ﾌﾗｸﾞ'] === '1') || ($shokuzaiData->isUnapprovedInsert())) {
            $stmt->bindStrValue('kigyoShokuzaiName', $shokuzaiData->getValue('kigyoShokuzaiName'));
            $stmt->bindStrValue('kigyoShokuzaiKana', $shokuzaiData->getValue('kigyoShokuzaiKana'));
            $stmt->bindIntValue('daibunruiCode', (int)$shokuzaiData->getValue('daibunruiCode'));
            $stmt->bindIntValue('chubunruiCode', (int)$shokuzaiData->getValue('chubunruiCode'));
        }


        $stmt->bindIntValue('shokuzaiId', $shokuzaiData->getShokuzaiId());
        if ($shokuzaiData->isTankaExist(2)) {
            $stmt->bindDecValue('honbuTanka_2', $shokuzaiData->getValue('honbuTanka_2'));
            $stmt->bindDecValue('tenpoTanka_2', $shokuzaiData->getValue('tenpoTanka_2'));
            $stmt->bindIntValue('tenpoTankaKubun_2', (int)$shokuzaiData->getValue('tenpoTankaKubun_2'));
            $stmt->bindStrValue('newTankaBeginDate_2', $shokuzaiData->getValue('newTankaBeginDate'));
            $stmt->bindDecValue('newHonbuTanka_2', ($shokuzaiData->getValue('newHonbuTanka_2') !== '' ? $shokuzaiData->getValue('newHonbuTanka_2') : '0'));
            $stmt->bindDecValue('newTenpoTanka_2', ($shokuzaiData->getValue('newTenpoTanka_2') !== '' ? $shokuzaiData->getValue('newTenpoTanka_2') : '0'));
            $stmt->bindIntValue('newTenpoTankaKubun_2', (int)$shokuzaiData->getValue('newTenpoTankaKubun_2'));
            $stmt->bindIntValue('hacchuTani_2', (int)$shokuzaiData->getValue('hacchuTani_2'));
            $stmt->bindDecValue('hacchuIrisu_2', $shokuzaiData->getValue('hacchuIrisu_2'));
        }
        if ($shokuzaiData->isTankaExist(3)) {
            $stmt->bindDecValue('honbuTanka_3', $shokuzaiData->getValue('honbuTanka_3'));
            $stmt->bindDecValue('tenpoTanka_3', $shokuzaiData->getValue('tenpoTanka_3'));
            $stmt->bindIntValue('tenpoTankaKubun_3', (int)$shokuzaiData->getValue('tenpoTankaKubun_3'));
            $stmt->bindStrValue('newTankaBeginDate_3', $shokuzaiData->getValue('newTankaBeginDate'));
            $stmt->bindDecValue('newHonbuTanka_3', ($shokuzaiData->getValue('newHonbuTanka_3') !== '' ? $shokuzaiData->getValue('newHonbuTanka_3') : '0'));
            $stmt->bindDecValue('newTenpoTanka_3', ($shokuzaiData->getValue('newTenpoTanka_3') !== '' ? $shokuzaiData->getValue('newTenpoTanka_3') : '0'));
            $stmt->bindIntValue('newTenpoTankaKubun_3', (int)$shokuzaiData->getValue('newTenpoTankaKubun_3'));
            $stmt->bindIntValue('hacchuTani_3', (int)$shokuzaiData->getValue('hacchuTani_3'));
            $stmt->bindDecValue('hacchuIrisu_3', $shokuzaiData->getValue('hacchuIrisu_3'));
        }
        // 仕入先追加配送パターンが存在する場合
        if (!empty($AddedOptionalDeliveryPatternCodeArray)) {
            foreach ($AddedOptionalDeliveryPatternCodeArray as $index => $code) {
                $stmt->bindIntValue("optionalDeliveryPatternCode_1_$index", (int)$code);
            }
        }
        if ($shokuzaiData->getValue('optionalDeliveryPatternCodeList') !== '') {
            foreach ($shokuzaiData->getOptionalDeliveryPatternCodeArray() as $index => $code) {
                $stmt->bindIntValue("optionalDeliveryPatternCode_2_$index", (int)$code);
            }
        }
        if ($otherMaster['店舗毎単価使用区分'] === '1') {
            $stmt->bindStrValue('createDateTime_perTenpo', $createDateTime);
            $stmt->bindStrValue('aspitId_perTenpo', $this->getAspitID());
            $stmt->bindIntValue('kigyoCode_perTenpo', (int)$shokuzaiData->getValue('kigyoCode'));
            $stmt->bindIntValue('settingDelete_perTenpo', Tmf212Define::SETTING_DELETE);
        }
        return $stmt->selectExistData();
    }

    /**
     * 更新項目が承認が必要な項目かどうかを判断する
     * @param Tmf210ShokuzaiData $shokuzaiData         食材データ
     * @param array              $otherMaster          その他マスタ
     * @param ShokuzaiRuleMaster $shokuzaiRule         食材登録ルール設定データ
     * @param string             $kigyoDataUpdateKubun 企業データ更新区分
     * @param string             $useFDBKubun          FDB使用区分
     * @return bool
     * @throws AspitDatabaseException
     */
    public function selectExistUpdateShoninRequiredItem(Tmf210ShokuzaiData $shokuzaiData, array $otherMaster, ShokuzaiRuleMaster $shokuzaiRule, string $kigyoDataUpdateKubun, string $useFDBKubun): bool
    {
        $AddedOptionalDeliveryPatternCodeArray = $shokuzaiData->getOptionalDeliveryPatternCodeArrayAdded();
        if ($shokuzaiData->isAutoShonin($otherMaster['食材自動承認区分'])) {
            //自動承認の場合はどの項目を変更しても承認不要
            return false;
        }
        //SQL構築
        $sql = <<<SQL
SELECT *
FROM M_業者企業食材
WHERE 食材ID = :shokuzaiId
  AND ('承認必要項目が変更されている場合')
SQL;
        $search = "'承認必要項目が変更されている場合'";
        $replace = "";

        //登録ルールに関連する条件(本来承認不要な項目の更新チェック）
        if ($shokuzaiRule->isApprovalNotice_GyoshaShokuzaiCode()) {
            // 【登録ルール】業者食材CD承認通知=2：通知あり
            $replace .= 'M_業者企業食材.業者食材CD <> :shiiresakiShokuzaiCode';
        }
        if ($shokuzaiRule->isApprovalNotice_GyoshaShokuzaiName()) {
            // 【登録ルール】業者食材名称承認通知=2：通知あり
            $replace .= ($replace !== '' ? ' OR ' : '') . 'M_業者企業食材.業者食材名称 <> :shiiresakiShokuzaiName';
        }
        if ($shokuzaiRule->isApprovalNotice_GyoshaShokuzaiKana()) {
            // 【登録ルール】業者食材ｶﾅ名称承認通知=2：通知あり
            $replace .= ($replace !== '' ? ' OR ' : '') . 'M_業者企業食材.業者食材ｶﾅ名称 <> :shiiresakiShokuzaiKana';
        }
        if ($shokuzaiRule->isApprovalNotice_Kikaku()) {
            // 【登録ルール】規格承認通知=2：通知あり
            $replace .= ($replace !== '' ? ' OR ' : '') . 'M_業者企業食材.規格 <> :kikakuName';
        }
        if ($shokuzaiRule->isApprovalNotice_KikakuKana()) {
            // 【登録ルール】規格ｶﾅ承認通知=2：通知あり
            $replace .= ($replace !== '' ? ' OR ' : '') . 'M_業者企業食材.規格ｶﾅ名称 <> :kikakuKana';
        }
        if ($shokuzaiRule->isApprovalNotice_DeliveryPattern()) {
            // 【登録ルール】配送ﾊﾟﾀｰﾝ承認通知=2：通知あり
            $replace .= ($replace !== '' ? ' OR ' : '') . 'M_業者企業食材.配送パターンCD <> :deliveryPatternCode_00';
            //　OR 現在情報で設定されていない配送パターンCDの追加がある
            if (!empty($AddedOptionalDeliveryPatternCodeArray)) {
                $replace .= ($replace !== '' ? ' OR ' : '');
                $replace .= <<<PARTS
   NOT EXISTS
       (SELECT * FROM M_仕入先追加配送ﾊﾟﾀｰﾝ WITH(NOLOCK)
         WHERE M_仕入先追加配送ﾊﾟﾀｰﾝ.食材ID = M_業者企業食材.食材ID
           AND M_仕入先追加配送ﾊﾟﾀｰﾝ.配送ﾊﾟﾀｰﾝCD IN (
PARTS;
                foreach ($AddedOptionalDeliveryPatternCodeArray as $index => $code) {
                    if ($index > 0) {
                        $replace .= ',';
                    }
                    $replace .= ":optionalDeliveryPatternCode_1_$index";
                }
                $replace .= ') ) ';
            }
            if ($shokuzaiData->getValue('optionalDeliveryPatternCodeList')) {
                //　OR 現在情報で設定されている配送パターンCDの削除がある
                $replace .= <<<PARTS
    OR EXISTS
       (SELECT * FROM M_仕入先追加配送ﾊﾟﾀｰﾝ WITH(NOLOCK)
         WHERE M_仕入先追加配送ﾊﾟﾀｰﾝ.食材ID = M_業者企業食材.食材ID
PARTS;
                $replace .= ' AND M_仕入先追加配送ﾊﾟﾀｰﾝ.配送ﾊﾟﾀｰﾝCD NOT IN ( ';
                foreach ($shokuzaiData->getOptionalDeliveryPatternCodeArray() as $index => $code) {
                    if ($index > 0) {
                        $replace .= ',';
                    }
                    $replace .= ":optionalDeliveryPatternCode_2_$index";
                }
                $replace .= ') ) ';
            }
        }

        //売価項目のチェック(登録ルールの相場品の売価変更通知はこちらで考慮することになる）
        if ($kigyoDataUpdateKubun === Tmf210ShokuzaiData::KIGYO_DATA_UPDATE_KUBUN_UPDATE_NORMAL) {
            $replace .= ($replace !== '' ? ' OR ' : '');
            $replace .= <<<PARTS
       M_業者企業食材.業者本部旧売価 <> :honbuTanka_00
    OR M_業者企業食材.業者店舗旧売価 <> :tenpoTanka_00
    OR M_業者企業食材.業者店舗旧単価適用区分 <> :tenpoTankaKubun_00
    OR M_業者企業食材.業者新単価開始日 <> :newTankaBeginDate_00
    OR M_業者企業食材.業者本部新売価 <> :newHonbuTanka_00
    OR M_業者企業食材.業者店舗新売価 <> :newTenpoTanka_00
    OR M_業者企業食材.業者店舗新単価適用区分 <> :newTenpoTankaKubun_00
    OR M_業者企業食材.業者発注単位 <> :hacchuTani_00
    OR M_業者企業食材.業者発注入数 <> :hacchuIrisu_00
    OR M_業者企業食材.業者備考 <> :memo_00
    OR M_業者企業食材.業者単価単位 <> :tankaTani_00
    OR M_業者企業食材.業者小数発注 <> :decimalHacchu_00
    OR M_業者企業食材.業者消費税区分 <> :taxKubun_00
    OR CASE WHEN ISNULL(M_業者企業食材.業者新消費税区分開始日, '') = '' THEN '9999/99/99' ELSE M_業者企業食材.業者新消費税区分開始日 END <> :newTaxKubunBeginDate_00
    OR M_業者企業食材.業者新消費税区分 <> :newTaxKubun_00
    OR M_業者企業食材.業者発注区分 <> :hacchuKubun_00
    OR M_業者企業食材.業者物流区分 <> :butsuryuKubun_00
PARTS;
            if ($shokuzaiData->isTankaExist(2)) {
                // 2価設定が有る場合
                $replace .= ($replace !== '' ? ' OR ' : '');
                $replace .= <<<PARTS
   NOT EXISTS
       (SELECT * FROM M_業者企業食材_単価 WITH(NOLOCK)
         WHERE M_業者企業食材_単価.食材ID = M_業者企業食材.食材ID
           AND M_業者企業食材_単価.食材ID枝番 = 2
           AND M_業者企業食材_単価.業者本部旧売価 = :honbuTankaNormal_2
           AND M_業者企業食材_単価.業者店舗旧売価 = :tenpoTankaNormal_2
           AND M_業者企業食材_単価.業者店舗旧単価適用区分 = :tenpoTankaKubun_2
           AND M_業者企業食材_単価.業者新単価開始日 = :newTankaBeginDate_2
           AND M_業者企業食材_単価.業者本部新売価 = :newHonbuTanka_2
           AND M_業者企業食材_単価.業者店舗新売価 = :newTenpoTanka_2
           AND M_業者企業食材_単価.業者店舗新単価適用区分 = :newTenpoTankaKubun_2
           AND M_業者企業食材_単価.業者発注単位 = :hacchuTani_2
           AND M_業者企業食材_単価.業者発注入数 = :hacchuIrisu_2
           AND M_業者企業食材_単価.業者備考 <> :memo_2
           AND M_業者企業食材_単価.業者前回本部旧売価 = M_業者企業食材.業者新単価開始日
           AND M_業者企業食材_単価.業者前回店舗旧売価 = M_業者企業食材.業者本部旧売価
           AND M_業者企業食材_単価.業者前回新単価開始日 = M_業者企業食材.業者本部新売価
           AND M_業者企業食材_単価.業者前回本部新売価 = M_業者企業食材.業者店舗旧売価
           AND M_業者企業食材_単価.業者前回店舗新売価 = M_業者企業食材.業者店舗新売価
       )
PARTS;
                if (!$shokuzaiData->hasPrevTankaInfo()) {
                    $searchElement = 'AND M_業者企業食材_単価.業者前回本部旧売価 = M_業者企業食材.業者新単価開始日';
                    $replace = str_replace($searchElement, '', $replace);
                    $searchElement = 'AND M_業者企業食材_単価.業者前回店舗旧売価 = M_業者企業食材.業者本部旧売価';
                    $replace = str_replace($searchElement, '', $replace);
                    $searchElement = 'AND M_業者企業食材_単価.業者前回新単価開始日 = M_業者企業食材.業者本部新売価';
                    $replace = str_replace($searchElement, '', $replace);
                    $searchElement = 'AND M_業者企業食材_単価.業者前回本部新売価 = M_業者企業食材.業者店舗旧売価';
                    $replace = str_replace($searchElement, '', $replace);
                    $searchElement = 'AND M_業者企業食材_単価.業者前回店舗新売価 = M_業者企業食材.業者店舗新売価';
                    $replace = str_replace($searchElement, '', $replace);
                }
            } else {
                //2価設定が無い場合
                $replace .= <<<PARTS
   OR EXISTS
       (SELECT * FROM M_業者企業食材_単価 WITH(NOLOCK)
         WHERE M_業者企業食材_単価.食材ID = M_業者企業食材.食材ID
           AND M_業者企業食材_単価.食材ID枝番 = 2
       )
PARTS;
            }

            if ($shokuzaiData->isTankaExist(3)) {
                // 3価設定の有無が変わった場合
                $replace .= ($replace !== '' ? ' OR ' : '');
                $replace .= <<<PARTS
   NOT EXISTS
       (SELECT * FROM M_業者企業食材_単価 WITH(NOLOCK)
         WHERE M_業者企業食材_単価.食材ID = M_業者企業食材.食材ID
           AND M_業者企業食材_単価.食材ID枝番 = 3
           AND M_業者企業食材_単価.業者本部旧売価 = :honbuTankaNormal_3
           AND M_業者企業食材_単価.業者店舗旧売価 = :tenpoTankaNormal_3
           AND M_業者企業食材_単価.業者店舗旧単価適用区分 = :tenpoTankaKubun_3
           AND M_業者企業食材_単価.業者新単価開始日 = :newTankaBeginDate_3
           AND M_業者企業食材_単価.業者本部新売価 = :newHonbuTanka_3
           AND M_業者企業食材_単価.業者店舗新売価 = :newTenpoTanka_3
           AND M_業者企業食材_単価.業者店舗新単価適用区分 = :newTenpoTankaKubun_3
           AND M_業者企業食材_単価.業者発注単位 = :hacchuTani_3
           AND M_業者企業食材_単価.業者発注入数 = :hacchuIrisu_3
           AND M_業者企業食材_単価.業者備考 <> :memo_3
           AND M_業者企業食材_単価.業者前回本部旧売価 = M_業者企業食材.業者新単価開始日
           AND M_業者企業食材_単価.業者前回店舗旧売価 = M_業者企業食材.業者本部旧売価
           AND M_業者企業食材_単価.業者前回新単価開始日 = M_業者企業食材.業者本部新売価
           AND M_業者企業食材_単価.業者前回本部新売価 = M_業者企業食材.業者店舗旧売価
           AND M_業者企業食材_単価.業者前回店舗新売価 = M_業者企業食材.業者店舗新売価
       )
PARTS;
                if (!$shokuzaiData->hasPrevTankaInfo()) {
                    $searchElement = 'AND M_業者企業食材_単価.業者前回本部旧売価 = M_業者企業食材.業者新単価開始日';
                    $replace = str_replace($searchElement, '', $replace);
                    $searchElement = 'AND M_業者企業食材_単価.業者前回店舗旧売価 = M_業者企業食材.業者本部旧売価';
                    $replace = str_replace($searchElement, '', $replace);
                    $searchElement = 'AND M_業者企業食材_単価.業者前回新単価開始日 = M_業者企業食材.業者本部新売価';
                    $replace = str_replace($searchElement, '', $replace);
                    $searchElement = 'AND M_業者企業食材_単価.業者前回本部新売価 = M_業者企業食材.業者店舗旧売価';
                    $replace = str_replace($searchElement, '', $replace);
                    $searchElement = 'AND M_業者企業食材_単価.業者前回店舗新売価 = M_業者企業食材.業者店舗新売価';
                    $replace = str_replace($searchElement, '', $replace);
                }
            } else {
                //3価設定が無い場合
                $replace .= <<<PARTS
   OR EXISTS
       (SELECT * FROM M_業者企業食材_単価 WITH(NOLOCK)
         WHERE M_業者企業食材_単価.食材ID = M_業者企業食材.食材ID
           AND M_業者企業食材_単価.食材ID枝番 = 3
       )
PARTS;
            }
        }

        //その他承認必要項目のチェック
        $replace .= ($replace !== '' ? ' OR ' : '');
        $replace .= <<<PARTS
       M_業者企業食材.諸口区分 <> :shokuchiKubun
    OR M_業者企業食材.業者相場品区分 <> :soubahinKubun
    OR M_業者企業食材.業者取扱開始日 <> :handlingDateStart
    OR M_業者企業食材.業者取扱終了日 <> :handlingDateEnd
    OR M_業者企業食材.食材承認ルートCD <> :shokuzaiShoninRouteCode
PARTS;
        if ($useFDBKubun === '1') {
            $replace .= ($replace !== '' ? ' OR ' : '');
            $replace .= <<<PARTS
        M_業者企業食材.業者JANCD <> :JANCode
PARTS;
        }

//業者委任項目のチェック
        if ($otherMaster['業者委任ﾌﾗｸﾞ'] === '1') {
            // 業者委任ﾌﾗｸﾞ = 1(業者委任可）
            $replace .= ($replace !== '' ? ' OR ' : '');
            $replace .= <<<PARTS
       M_業者企業食材.企業食材名称 <> :kigyoShokuzaiName
    OR M_業者企業食材.企業食材ｶﾅ名称 <> :kigyoShokuzaiKana
    OR M_業者企業食材.大分類CD <> :daibunruiCode
    OR M_業者企業食材.中分類CD <> :chubunruiCode
PARTS;
        }
        $sql = str_replace($search, $replace, $sql);

//SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shokuzaiId', $shokuzaiData->getShokuzaiId());
        if ($shokuzaiRule->isApprovalNotice_GyoshaShokuzaiCode()) {
            $stmt->bindStrValue('shiiresakiShokuzaiCode', $shokuzaiData->getValue('shiiresakiShokuzaiCode'));
        }
        if ($shokuzaiRule->isApprovalNotice_GyoshaShokuzaiName()) {
            $stmt->bindStrValue('shiiresakiShokuzaiName', $shokuzaiData->getValue('shiiresakiShokuzaiName'));
        }
        if ($shokuzaiRule->isApprovalNotice_GyoshaShokuzaiKana()) {
            $stmt->bindStrValue('shiiresakiShokuzaiKana', $shokuzaiData->getValue('shiiresakiShokuzaiKana'));
        }
        if ($shokuzaiRule->isApprovalNotice_Kikaku()) {
            $stmt->bindStrValue('kikakuName', $shokuzaiData->getValue('kikaku'));
        }
        if ($shokuzaiRule->isApprovalNotice_KikakuKana()) {
            $stmt->bindStrValue('kikakuKana', $shokuzaiData->getValue('kikakuKana'));
        }
        if ($shokuzaiRule->isApprovalNotice_DeliveryPattern()) {
            $stmt->bindIntValue('deliveryPatternCode_00', (int)$shokuzaiData->getValue('deliveryPatternCode'));
        }
        if ($kigyoDataUpdateKubun === Tmf210ShokuzaiData::KIGYO_DATA_UPDATE_KUBUN_UPDATE_NORMAL) {
            $stmt->bindDecValue('honbuTanka_00', $shokuzaiData->getValue('honbuTanka'));
            $stmt->bindDecValue('tenpoTanka_00', $shokuzaiData->getValue('tenpoTanka'));
            $stmt->bindIntValue('tenpoTankaKubun_00', (int)$shokuzaiData->getValue('tenpoTankaKubun'));
            $stmt->bindStrValue('newTankaBeginDate_00', $shokuzaiData->getValue('newTankaBeginDate'));
            $stmt->bindDecValue('newHonbuTanka_00', $shokuzaiData->getValue('newHonbuTanka'));
            $stmt->bindDecValue('newTenpoTanka_00', $shokuzaiData->getValue('newTenpoTanka'));
            $stmt->bindIntValue('newTenpoTankaKubun_00', (int)$shokuzaiData->getValue('newTenpoTankaKubun'));
            $stmt->bindIntValue('hacchuTani_00', (int)$shokuzaiData->getValue('hacchuTani'));
            $stmt->bindDecValue('hacchuIrisu_00', $shokuzaiData->getValue('hacchuIrisu'));
            $stmt->bindStrValue('memo_00', $shokuzaiData->getValue('memo'));
            $stmt->bindIntValue('tankaTani_00', (int)$shokuzaiData->getValue('tankaTani'));
            $stmt->bindIntValue('decimalHacchu_00', (int)$shokuzaiData->getValue('decimalHacchu'));
            $stmt->bindIntValue('taxKubun_00', (int)$shokuzaiData->getValue('taxKubun'));
            /* ※2019/04/16※
             * 新消費税区分使用ﾌﾗｸﾞ = False で新消費税区分が非表示のとき、
             * 業者新消費税区分開始日が空文字となってしまい、常に承認に上がる状態になっていたので応急的に空文字の考慮を追加
             * （本来なら非表示のときも 9999/99/99 で比較できるべき）
             */
            $newTaxKubunBeginDate = $shokuzaiData->getValue('newTaxKubunBeginDate');
            $stmt->bindStrValue('newTaxKubunBeginDate_00', $newTaxKubunBeginDate === '' ? '9999/99/99' : $newTaxKubunBeginDate);
            $stmt->bindIntValue('newTaxKubun_00', (int)$shokuzaiData->getValue('newTaxKubun'));
            $stmt->bindIntValue('hacchuKubun_00', (int)$shokuzaiData->getValue('hacchuKubun'));
            $stmt->bindIntValue('butsuryuKubun_00', (int)$shokuzaiData->getValue('butsuryuKubun'));

            if ($shokuzaiData->isTankaExist(2)) {
                $stmt->bindDecValue('honbuTankaNormal_2', $shokuzaiData->getValue('honbuTanka_2'));
                $stmt->bindDecValue('tenpoTankaNormal_2', $shokuzaiData->getValue('tenpoTanka_2'));
                $stmt->bindIntValue('tenpoTankaKubun_2', (int)$shokuzaiData->getValue('tenpoTankaKubun_2'));
                $stmt->bindStrValue('newTankaBeginDate_2', $shokuzaiData->getValue('newTankaBeginDate'));
                $stmt->bindDecValue('newHonbuTanka_2', $shokuzaiData->getValue('newHonbuTanka_2'));
                $stmt->bindDecValue('newTenpoTanka_2', $shokuzaiData->getValue('newTenpoTanka_2'));
                $stmt->bindIntValue('newTenpoTankaKubun_2', (int)$shokuzaiData->getValue('newTenpoTankaKubun_2'));
                $stmt->bindIntValue('hacchuTani_2', (int)$shokuzaiData->getValue('hacchuTani_2'));
                $stmt->bindDecValue('hacchuIrisu_2', $shokuzaiData->getValue('hacchuIrisu_2'));
                $stmt->bindStrValue('memo_2', $shokuzaiData->getValue('memo_2'));
            }
            if ($shokuzaiData->isTankaExist(3)) {
                $stmt->bindDecValue('honbuTankaNormal_3', $shokuzaiData->getValue('honbuTanka_3'));
                $stmt->bindDecValue('tenpoTankaNormal_3', $shokuzaiData->getValue('tenpoTanka_3'));
                $stmt->bindIntValue('tenpoTankaKubun_3', (int)$shokuzaiData->getValue('tenpoTankaKubun_3'));
                $stmt->bindStrValue('newTankaBeginDate_3', $shokuzaiData->getValue('newTankaBeginDate'));
                $stmt->bindDecValue('newHonbuTanka_3', $shokuzaiData->getValue('newHonbuTanka_3'));
                $stmt->bindDecValue('newTenpoTanka_3', $shokuzaiData->getValue('newTenpoTanka_3'));
                $stmt->bindIntValue('newTenpoTankaKubun_3', (int)$shokuzaiData->getValue('newTenpoTankaKubun_3'));
                $stmt->bindIntValue('hacchuTani_3', (int)$shokuzaiData->getValue('hacchuTani_3'));
                $stmt->bindDecValue('hacchuIrisu_3', $shokuzaiData->getValue('hacchuIrisu_3'));
                $stmt->bindStrValue('memo_3', $shokuzaiData->getValue('memo_3'));
            }
        }
        if (!$shokuzaiData->isAutoShonin($otherMaster['食材自動承認区分'])) {
            $stmt->bindIntValue('shokuchiKubun', (int)$shokuzaiData->getValue('shokuchiKubun'));
            if ($shokuzaiData->getValue('shokuchiKubun') === '1') {
                $stmt->bindIntValue('soubahinKubun', 2);
            } else {
                $stmt->bindIntValue('soubahinKubun', (int)$shokuzaiData->getValue('soubahinKubun'));
            }
            $stmt->bindStrValue('handlingDateStart', $shokuzaiData->getValue('handlingDateStart'));
            $stmt->bindStrValue('handlingDateEnd', $shokuzaiData->getValue('handlingDateEnd'));
            $stmt->bindIntValue('shokuzaiShoninRouteCode', (int)$shokuzaiData->getValue('shokuzaiShoninRouteCode'));
            if ($useFDBKubun === '1') {
                $stmt->bindStrValue('JANCode', $shokuzaiData->getValue('JANCode'));
            }
        }
        if (!$shokuzaiData->isAutoShonin($otherMaster['食材自動承認区分']) && $otherMaster['業者委任ﾌﾗｸﾞ'] === '1') {
            $stmt->bindStrValue('kigyoShokuzaiName', $shokuzaiData->getValue('kigyoShokuzaiName'));
            $stmt->bindStrValue('kigyoShokuzaiKana', $shokuzaiData->getValue('kigyoShokuzaiKana'));
            $stmt->bindIntValue('daibunruiCode', (int)$shokuzaiData->getValue('daibunruiCode'));
            $stmt->bindIntValue('chubunruiCode', (int)$shokuzaiData->getValue('chubunruiCode'));
        }
        if ($shokuzaiRule->isApprovalNotice_DeliveryPattern()) {
            if (!empty($AddedOptionalDeliveryPatternCodeArray)) {
                foreach ($AddedOptionalDeliveryPatternCodeArray as $index => $code) {
                    $stmt->bindIntValue("optionalDeliveryPatternCode_1_$index", (int)$code);
                }
            }
            foreach ($shokuzaiData->getOptionalDeliveryPatternCodeArray() as $index => $code) {
                $stmt->bindIntValue("optionalDeliveryPatternCode_2_$index", (int)$code);
            }
        }
        return $stmt->selectExistData();
    }


    /**
     * 企業食材マスタで使用中チェック(使用中であれば削除NG）
     * @param int $shokuzaiId 食材ID
     * @return bool                   存在する場合、true
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectValidateDeleteKigyoShokuzai(int $shokuzaiId): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
FROM M_企業食材
WHERE 旧食材ID = :shokuzaiId_01
   OR 新食材ID = :shokuzaiId_02
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shokuzaiId_01', $shokuzaiId);
        $stmt->bindIntValue('shokuzaiId_02', $shokuzaiId);
        return $stmt->selectExistData();
    }

    /**
     * 食材地区単価マスタで使用中チェック(使用中であれば削除NG）
     * @param int $shokuzaiId 食材ID
     * @return bool                   存在する場合、true
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectValidateDeleteShokuzaiChikuTanka(int $shokuzaiId): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
FROM M_食材地区単価
WHERE 旧食材ID = :shokuzaiId_01
   OR 新食材ID = :shokuzaiId_02
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shokuzaiId_01', $shokuzaiId);
        $stmt->bindIntValue('shokuzaiId_02', $shokuzaiId);
        return $stmt->selectExistData();
    }

    /**
     * 食材店舗単価マスタで使用中チェック(使用中であれば削除NG）
     * @param int $shokuzaiId 食材ID
     * @return bool                   存在する場合、true
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectValidateDeleteShokuzaiTenpoTanka(int $shokuzaiId): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
FROM M_食材店舗単価
WHERE 旧食材ID = :shokuzaiId_01
   OR 新食材ID = :shokuzaiId_02
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shokuzaiId_01', $shokuzaiId);
        $stmt->bindIntValue('shokuzaiId_02', $shokuzaiId);
        return $stmt->selectExistData();
    }

    /**
     * 一次承認済みデータの存在チェック(データが存在すれば削除NG）
     * @param int $shokuzaiId 食材ID
     * @return bool                   存在する場合、true
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectValidateDeleteTMPShiiresakiShokuzaiMasterFirstApproved(int $shokuzaiId): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
FROM TMP_M_業者企業食材_1次承認
WHERE 食材ID = :shokuzaiId
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shokuzaiId', $shokuzaiId);
        return $stmt->selectExistData();
    }

    /**
     * 登録済みの企業食材CDの最大値を取得（自動付番用）
     * @param string             $kigyoCode 企業コード
     * @param ShokuzaiRuleMaster $shokuzaiRuleMaster
     * @return int 登録済企業食材CD最大値
     * @throws AspitDatabaseException
     * @throws AspitNoRecordException
     * @throws AspitDatabaseArgumentException
     */
    public function selectMaxCodeData(string $kigyoCode, ShokuzaiRuleMaster $shokuzaiRuleMaster): int
    {
        //SQL構築
        $sql = <<<SQL
SELECT MAX(SUBSTRING(企業食材CD, LEN(:kigyoShokuzaiCodePrefix)+1, :kigyoShokuzaiCodeDigit))
FROM M_企業食材
WHERE 企業CD = :kigyoCode
  AND 企業食材CD BETWEEN :useCodeRangeFrom AND :useCodeRangeTo
  AND 企業食材CD LIKE ':kigyoShokuzaiCodePrefix%'
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoShokuzaiCodePrefix', (int)$shokuzaiRuleMaster->get('kigyoShokuzaiCodePrefix'));
        $stmt->bindIntValue('kigyoShokuzaiCodeDigit', (int)$shokuzaiRuleMaster->get('kigyoShokuzaiCodeDigit'));
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindStrValue('useCodeRangeFrom', $shokuzaiRuleMaster->get('useCodeRangeFrom'));
        $stmt->bindStrValue('useCodeRangeTo', $shokuzaiRuleMaster->get('useCodeRangeTo'));
        $stmt->bindStrValue('kigyoShokuzaiCodePrefix', $shokuzaiRuleMaster->get('kigyoShokuzaiCodePrefix'));
        return $stmt->selectCaluculateFirst();
    }

    /**
     * FDB関連付け企業情報取得
     * @param string $gyoshaCode         業者コード
     * @param string $kigyoCode          企業コード
     * @param string $gyoshaShokuzaiCode 業者食材コード
     * @param string $relatedItemInfo    関連商品情報区分（0：企業毎 1：全企業）
     * @return bool 存在する場合、true
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectValidateFDBShohinRelationData(string $gyoshaCode, string $kigyoCode, string $gyoshaShokuzaiCode, string $relatedItemInfo): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
FROM M_FDB商品関連
WHERE 業者CD = :gyoshaCode
  AND 業者食材CD = :gyoshaShokuzaiCode
  AND 企業CD = :kigyoCode
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('gyoshaCode', (int)$gyoshaCode);
        if ($relatedItemInfo === Tmf210ShokuzaiData::RELATED_ITEM_INFO_ALL) {
            $stmt->bindIntValue('kigyoCode', 0);
        } else {
            $stmt->bindIntValue('kigyoCode', (int)$kigyoCode);
        }
        $stmt->bindStrValue('gyoshaShokuzaiCode', $gyoshaShokuzaiCode);
        return $stmt->selectExistData();
    }

    /**
     * FDB商品情報の存在チェック
     * @param string             $gyoshaCode   業者コード
     * @param Tmf210ShokuzaiData $shokuzaiData 食材データ
     * @return bool
     * @throws AspitDatabaseException
     * @throws AspitDatabaseArgumentException
     */
    public function selectValidateFDBShohinInfo(string $gyoshaCode, Tmf210ShokuzaiData $shokuzaiData): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
FROM M_FDB商品情報_商品基本他
WHERE 業者CD = :gyoshaCode
  AND メーカーコード =:makerCode
  AND メーカープライベートコード =:makerPrivateCode
  AND 共通商品コード =:commonShohinCode
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('gyoshaCode', (int)$gyoshaCode);
        $stmt->bindStrValue('makerCode', $shokuzaiData->getValue('shohinInfo_makerCode'));
        $stmt->bindStrValue('makerPrivateCode', $shokuzaiData->getValue('shohinInfo_makerPrivateCode'));
        $stmt->bindStrValue('commonShohinCode', $shokuzaiData->getValue('shohinInfo_commonShohinCode'));
        return $stmt->selectExistData();
    }

    /**
     * 企業公開商品存在チェック
     * @param Tmf210ShokuzaiData $shokuzaiData   食材データ
     * @param string             $shiiresakiCode 仕入先CD
     * @return bool 存在する場合はtrue
     * @throws AspitDatabaseException
     * @throws AspitDatabaseArgumentException
     */
    public function selectValidateExistKigyoReleaseItem(Tmf210ShokuzaiData $shokuzaiData, string $shiiresakiCode): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT TOP 1 指定業者CD
FROM VM_FDBﾒｰｶｰ登録商品
WHERE 指定業者CD = :shiiresakiCode
  AND メーカーコード = :makerCode
  AND メーカープライベートコード = :makerPrivateCode
  AND 共通商品コード = :commonShohinCode
  AND 企業公開商品ﾌﾗｸﾞ = 1
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', (int)$shiiresakiCode);
        $stmt->bindStrValue('makerCode', $shokuzaiData->getValue('shohinInfo_makerCode'));
        $stmt->bindStrValue('makerPrivateCode', $shokuzaiData->getValue('shohinInfo_makerPrivateCode'));
        $stmt->bindStrValue('commonShohinCode', $shokuzaiData->getValue('shohinInfo_commonShohinCode'));
        return $stmt->selectExistData();
    }

    /**
     * 企業公開商品設定存在チェック
     * @param Tmf210ShokuzaiData $shokuzaiData 食材データ
     * @param string             $kigyoCode    企業コード
     * @return bool 存在する場合はtrue
     * @throws AspitDatabaseException
     * @throws AspitDatabaseArgumentException
     */
    public function selectValidateExistKigyoReleaseItemConfig(Tmf210ShokuzaiData $shokuzaiData, string $kigyoCode): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT TOP 1 仕入先CD
FROM M_FDB公開商品設定 WITH(NOLOCK)
WHERE 企業CD = :kigyoCode
  AND メーカーコード = :makerCode
  AND メーカープライベートコード = :makerPrivateCode
  AND 共通商品コード = :commonShohinCode
  AND 仕入先CD = 0
  AND 業者CD = 0
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', (int)$kigyoCode);
        $stmt->bindStrValue('makerCode', $shokuzaiData->getValue('shohinInfo_makerCode'));
        $stmt->bindStrValue('makerPrivateCode', $shokuzaiData->getValue('shohinInfo_makerPrivateCode'));
        $stmt->bindStrValue('commonShohinCode', $shokuzaiData->getValue('shohinInfo_commonShohinCode'));
        return $stmt->selectExistData();
    }

    /**
     * M_企業食材に設定済みの食材ID情報の取得
     * @param string $kigyoCode
     * @param string $kigyoShokuzaiCode
     * @return array
     * @throws AspitDatabaseException
     * @throws AspitDatabaseArgumentException
     */
    public function selectValidateShoninData(string $kigyoCode, string $kigyoShokuzaiCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT 旧食材ID
       ,ISNULL(新食材ID, 0) AS 新食材ID
       ,REPLACE(ISNULL(新仕入先開始日,'0000/00/00'),'/','') AS 新仕入先開始日
FROM M_企業食材
WHERE 企業CD = :kigyoCode
  AND 企業食材CD = :kigyoShokuzaiCode
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', (int)$kigyoCode);
        $stmt->bindStrValue('kigyoShokuzaiCode', $kigyoShokuzaiCode);
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            return [];
        }
    }

#endregion

#region "データ更新系"

    /**
     * データベーストランザクション処理：新規登録時
     *
     * @param Tmf210ShokuzaiData $shokuzaiData     食材データ
     * @param array              $shiiresakiMaster 仕入先マスタデータ取得処理。
     * @param array              $otherMaster      その他マスタ情報
     * @param string             $createDateTime   ワークテーブル作成日時
     * @param bool               $shoninAlertFlag
     * @return int 更新件数
     * @throws AspitDatabaseException
     * @throws AspitNoRecordException
     * @throws AspitDatabaseArgumentException
     */
    public function transactionForInsert(Tmf210ShokuzaiData $shokuzaiData, array $shiiresakiMaster, array $otherMaster, string $createDateTime, bool $shoninAlertFlag): int
    {
        $updateInfo = [
            'logonUserId'      => $this->getAspitSession()->logonUserId(),
            'logonUserType'    => $this->getAspitSession()->logonUserType(),
            'updateDateTime'   => date_create()->format('Y/m/d H:i:s'),
            'lastUpdateStatus' => '10',
            'SessionId'        => $this->getAspitSession()->aspitId(),
        ];

        // FDB情報の紐づけ処理
        if ($shokuzaiData->getValue('shohinInfo_shohinName') !== '') {
            $this->updateFDBShohinRelationMaster($this->getAspitSession()->workComCode(), $shokuzaiData, $updateInfo);
        }
        // 仕入先食材マスタの登録
        $shokuzaiId = $this->insertGyoshaKigyoShokuzaiMaster($shokuzaiData, $this->getAspitSession()->workComCode(), $shoninAlertFlag, $updateInfo, $shiiresakiMaster['FDB使用区分']);
        $shokuzaiData->setShokuzaiId((int)$shokuzaiId);
        // N価情報の更新
        if ($shokuzaiId !== '') {
            for ($i = 2; $i <= 3; $i++) {
                if ($shokuzaiData->isTankaExist($i)) {
                    // 登録
                    $this->insertGyoshaKigyoShokuzaiTankaMaster($i, $shokuzaiData, $updateInfo);
                }
            }
        }
        // 追加配送パターン設定の更新
        $this->deleteOptionalShiiresakiDeliveryPattern($shokuzaiData);
        if ($shokuzaiData->getValue('optionalDeliveryPatternCodeList') !== '') {
            $optionalDeliveryPatternCodeArray = explode(",", $shokuzaiData->getValue('optionalDeliveryPatternCodeList'));
            foreach ($optionalDeliveryPatternCodeArray as $optionalDeliveryPatternCode) {
                $this->insertOptionalShiiresakiDeliveryPattern($shokuzaiData, $this->getAspitSession()->workComCode(), (int)$optionalDeliveryPatternCode, $updateInfo);
            }
        }
        // 企業食材マスタの更新
        switch ($shokuzaiData->getValue('kigyoDataAutoSwitchDBKubun')) {
            case 0: // NOT_UPDATE
                // M_企業食材は更新しない
                break;
            case 1: // INSERT_AUTO_APPROVED
                $this->insertKigyoShokuzai($shokuzaiData, $updateInfo);
                break;
            case 2: // UPDATE_AUTO_APPROVED
                $this->updateKigyoShokuzaiApproved($shokuzaiData, $updateInfo);
                break;
            case 3: // UPDATE_AUTO_SWITCHED
                $this->updateKigyoShokuzaiSwitched($shokuzaiData, $updateInfo);
                break;
        }
        // 承認履歴の登録
        $this->executePMGyoshaKigyoShokuzaiShoninHistoryUpdate($shokuzaiData->getValue('shoriMode'), 'commandRequest', (int)$shokuzaiId, $shoninAlertFlag);
        // 店舗毎単価の登録
        if ($otherMaster['店舗毎単価使用区分'] === '1') {
            $this->insertGyoshaKigyoShokuzaiPerTenpo($shokuzaiData, $otherMaster, $createDateTime, $updateInfo, $shoninAlertFlag);
        }
        return 1;
    }

    /**
     * データベーストランザクション処理：更新時
     *
     * ※現在、業者食材コード変更時に以下のテーブル更新を行っていない。GMP330では更新が行われている。
     *   ・M_食材在庫情報_卸
     *
     * ・DB登録内容が Tmf212Dao と同じであること。（店舗毎単価のみ変更した挙動を踏襲する）
     *
     * @param Tmf210ShokuzaiData $shokuzaiData     食材データ
     * @param array              $shiiresakiMaster 仕入先マスタデータ取得処理。
     * @param array              $otherMaster      その他マスタ情報
     * @param string             $createDateTime   ワークテーブル作成日時
     * @param bool               $shoninAlertFlag
     * @return int  更新完了件数
     * @throws AspitDatabaseException
     * @throws AspitDatabaseArgumentException
     * @see Tmf212Dao::updateRecordsByWork
     */
    public function transactionForUpdate(Tmf210ShokuzaiData $shokuzaiData, array $shiiresakiMaster, array $otherMaster, string $createDateTime, bool $shoninAlertFlag): int
    {
        $shokuzaiId = $shokuzaiData->getShokuzaiId();
        $updateInfo = [
            'logonUserId'      => $this->getAspitSession()->logonUserId(),
            'logonUserType'    => $this->getAspitSession()->logonUserType(),
            'updateDateTime'   => date_create()->format('Y/m/d H:i:s'),
            'lastUpdateStatus' => '10',
        ];

        // FDB情報の紐づけ解除処理
        if ($shokuzaiData->getValue('shohinInfo_shohinName') === '' && $shokuzaiData->getValue('shohinInfo_shohinNameOriginal') !== '') {
            // FDB企業コードが設定されていた場合のみ削除処理を行う（商品情報登録から遷移して関連削除を行った場合は削除処理を行わない）
            if ($shokuzaiData->getValue('shohinInfo_kigyoCode') !== '') {
                if ($shokuzaiData->getValue('itemInfoKanriKubun') === '0') {
                    // 商品情報管理区分が対象の場合⇒「関連削除」ボタンでの紐づけ削除なのでFDB企業CDの設定を削除する
                    $this->deleteFDBItemRelationMaster($this->getAspitSession()->workComCode(), $shokuzaiData->getValue('shohinInfo_kigyoCode'), $shokuzaiData->getValue('shiiresakiShokuzaiCode'), Tmf210ShokuzaiData::RELATED_ITEM_INFO_KIGYO);
                } else {
                    // 商品情報管理区分が対象外の場合⇒対象食材の商品情報管理区分の変更なので、対象食材の企業CDの設定を削除する
                    $this->deleteFDBItemRelationMaster($this->getAspitSession()->workComCode(), $shokuzaiData->getValue('kigyoCode'), $shokuzaiData->getValue('shiiresakiShokuzaiCode'), Tmf210ShokuzaiData::RELATED_ITEM_INFO_KIGYO);
                }
            }
        }
        // FDB情報の紐づけ処理
        if ($shokuzaiData->getValue('shohinInfo_shohinName') !== '') {
            $this->updateFDBShohinRelationMaster($this->getAspitSession()->workComCode(), $shokuzaiData, $updateInfo);
        }
        // 仕入先食材マスタの更新
        $count = $this->updateGyoshaKigyoShokuzaiMaster($shokuzaiData, $otherMaster, $createDateTime, $updateInfo, $shiiresakiMaster['FDB使用区分'], $shoninAlertFlag, $shokuzaiData->getValue('kigyoDataUpdateKubun'));
        //以降は「updateGyoshaKigyoShokuzaiMaster」で更新対象が存在した場合のみ処理を行う（無駄なSQLが走るのを防ぐのと承認履歴が不正にできるのを防ぐため）
        if ($count > 0) {
            //一次承認データの削除
            $this->deleteTMPShiiresakiShokuzaiMasterFirstApproved($shokuzaiData->getShokuzaiId());

            // N価情報の更新
            for ($i = 2; $i <= 3; $i++) {
                if ($shokuzaiData->isTankaExist($i)) {
                    // 登録・更新
                    if ($this->selectExistGyoshaKigyoShokuzaiTanka($shokuzaiData->getShokuzaiId(), $i)) {
                        // 更新
                        $this->updateGyoshaKigyoShokuzaiTankaMaster($i, $shokuzaiData, $updateInfo);
                    } else {
                        // 登録
                        $this->insertGyoshaKigyoShokuzaiTankaMaster($i, $shokuzaiData, $updateInfo);
                    }
                } else {
                    // 削除
                    $this->deleteGyoshaKigyoShokuzaiTankaMaster($shokuzaiData, $i);
                }
            }
            //一次承認データの削除（N価情報）
            if ($otherMaster['N価使用区分'] === '1') {
                $this->deleteTMPGyoshaKigyoShokuzaiTankaMasterFirstApproved($shokuzaiData->getShokuzaiId());
            }

            // 追加配送パターン設定の更新
            $this->deleteOptionalShiiresakiDeliveryPattern($shokuzaiData);
            if ($shokuzaiData->getValue('optionalDeliveryPatternCodeList') !== '') {
                $optionalDeliveryPatternCodeArray = explode(",", $shokuzaiData->getValue('optionalDeliveryPatternCodeList'));
                foreach ($optionalDeliveryPatternCodeArray as $optionalDeliveryPatternCode) {
                    $this->insertOptionalShiiresakiDeliveryPattern($shokuzaiData, $this->getAspitSession()->workComCode(), (int)$optionalDeliveryPatternCode, $updateInfo);
                }
            }
            // 企業食材マスタの更新
            switch ($shokuzaiData->getValue('kigyoDataAutoSwitchDBKubun')) {
                case 0: // NOT_UPDATE
                    // M_企業食材は更新しない
                    break;
                case 1: // INSERT_AUTO_APPROVED
                    $this->insertKigyoShokuzai($shokuzaiData, $updateInfo);
                    break;
                case 2: // UPDATE_AUTO_APPROVED
                    $this->updateKigyoShokuzaiApproved($shokuzaiData, $updateInfo);
                    break;
                case 3: // UPDATE_AUTO_SWITCHED
                    $this->updateKigyoShokuzaiSwitched($shokuzaiData, $updateInfo);
                    break;
            }
            // 承認履歴の登録
            $this->executePMGyoshaKigyoShokuzaiShoninHistoryUpdate($shokuzaiData->getValue('shoriMode'), 'commandRequest', $shokuzaiId, $shoninAlertFlag);
            // 店舗毎単価のマージ
            if ($otherMaster['店舗毎単価使用区分'] === '1') {
                $this->mergeGyoshaKigyoShokuzaiPerTenpo($shokuzaiData, $otherMaster, $createDateTime, $updateInfo, $shoninAlertFlag);
            }
        }

        return $count;

    }

    /**
     * データベーストランザクション処理：削除
     *
     * @param Tmf210ShokuzaiData $shokuzaiData 食材データ
     * @return int  更新完了件数
     * @throws AspitDatabaseException
     * @throws AspitDatabaseArgumentException
     */
    public function transactionForDelete(Tmf210ShokuzaiData $shokuzaiData): int
    {
        $shokuzaiId = $shokuzaiData->getShokuzaiId();

        // 仕入先食材マスタの削除
        $count = $this->deleteShiiresakiShokuzaiMaster($shokuzaiId);
        // N価設定の削除
        $this->deleteGyoshaKigyoShokuzaiTankaMaster($shokuzaiData, 2);
        $this->deleteGyoshaKigyoShokuzaiTankaMaster($shokuzaiData, 3);
        // 追加配送パターン設定の削除
        $this->deleteOptionalShiiresakiDeliveryPattern($shokuzaiData);
        // FDB関連の削除
        $this->deleteFDBItemRelationMaster($this->getAspitSession()->workComCode(), $shokuzaiData->getValue('kigyoCode'), $shokuzaiData->getValue('shiiresakiShokuzaiCode'), Tmf210ShokuzaiData::RELATED_ITEM_INFO_KIGYO, true);
        $this->deleteFDBItemRelationMaster($this->getAspitSession()->workComCode(), $shokuzaiData->getValue('kigyoCode'), $shokuzaiData->getValue('shiiresakiShokuzaiCode'), Tmf210ShokuzaiData::RELATED_ITEM_INFO_ALL, true);
        // 店舗毎単価の削除
        $this->deleteGyoshaKigyoShokuzaiPerTenpo($shokuzaiId);
        return $count;
    }

    /**
     * データベーストランザクション処理：削除予定解除
     *
     * @param Tmf210ShokuzaiData $shokuzaiData 食材データ
     * @return int  更新完了件数
     * @throws AspitDatabaseException
     * @throws AspitDatabaseArgumentException
     */
    public function transactionForCancelDelete(Tmf210ShokuzaiData $shokuzaiData): int
    {
        $updateInfo = [
            'logonUserId'      => $this->getAspitSession()->logonUserId(),
            'logonUserType'    => $this->getAspitSession()->logonUserType(),
            'updateDateTime'   => date_create()->format('Y/m/d H:i:s'),
            'lastUpdateStatus' => '10',
        ];

        return $this->updateDeleteDate($shokuzaiData, $updateInfo);
    }


    /**
     * データベーストランザクション処理：企業情報上書更新
     *
     * @param Tmf210ShokuzaiData $shokuzaiData 食材データ
     * @return int  更新完了件数
     * @throws AspitDatabaseException
     * @throws AspitDatabaseArgumentException
     */
    public function transactionForUpdateKigyo(Tmf210ShokuzaiData $shokuzaiData): int
    {
        $shokuzaiId = $shokuzaiData->getShokuzaiId();
        $updateInfo = [
            'logonUserId'      => $this->getAspitSession()->logonUserId(),
            'logonUserType'    => $this->getAspitSession()->logonUserType(),
            'updateDateTime'   => date_create()->format('Y/m/d H:i:s'),
            'lastUpdateStatus' => '10',
        ];

        //仕入先食材マスタの更新
        $count = $this->updateGyoshaKigyoShokuzaiMasterByKigyoInfo($shokuzaiData, $this->getAspitSession()->workComCode(), $updateInfo);
        //N価設定の更新
        $this->updateGyoshaKigyoShokuzaiTankaMasterByKigyoInfo($shokuzaiData, $this->getAspitSession()->workComCode(), '2', $updateInfo);
        $this->updateGyoshaKigyoShokuzaiTankaMasterByKigyoInfo($shokuzaiData, $this->getAspitSession()->workComCode(), '3', $updateInfo);
        // 承認履歴の登録
        $this->executePMGyoshaKigyoShokuzaiShoninHistoryUpdate($shokuzaiData->getValue('shoriMode'), 'commandUpdateKigyoInfo', $shokuzaiId, false);
        // 店舗毎単価の更新
        $this->updateGyoshaKigyoShokuzaiPerTenpoByKigyoInfo($shokuzaiData, $updateInfo);
        return $count;

    }

    /**
     * M_FDB商品関連 設定処理（関連付けする時の一連の処理）
     * @param string             $gyoshaCode   業者コード
     * @param Tmf210ShokuzaiData $shokuzaiData 食材データ
     * @param array              $updateInfo   更新情報
     * @return int 登録件数
     * @throws AspitDatabaseException
     * @throws AspitDatabaseArgumentException
     */
    public function updateFDBShohinRelationMaster(string $gyoshaCode, Tmf210ShokuzaiData $shokuzaiData, array $updateInfo): int
    {
        //事前削除
        //画面の企業設定の関連付け情報を削除
        $count = $this->deleteFDBItemRelationMaster($gyoshaCode, $shokuzaiData->getValue('kigyoCode'), $shokuzaiData->getValue('shiiresakiShokuzaiCode'), Tmf210ShokuzaiData::RELATED_ITEM_INFO_KIGYO);
        if ($shokuzaiData->getValue('relatedItemInfo') === Tmf210ShokuzaiData::RELATED_ITEM_INFO_ALL) {
            //全企業設定の場合は全企業の関連付け情報も削除
            $this->deleteFDBItemRelationMaster($gyoshaCode, $shokuzaiData->getValue('kigyoCode'), $shokuzaiData->getValue('shiiresakiShokuzaiCode'), Tmf210ShokuzaiData::RELATED_ITEM_INFO_ALL);
        }

        //FDB関連付け企業の情報を取得
        if ($this->selectValidateFDBShohinRelationData($gyoshaCode, $shokuzaiData->getValue('kigyoCode'), $shokuzaiData->getValue('shiiresakiShokuzaiCode'), $shokuzaiData->getValue('relatedItemInfo'))) {
            //設定済のデータがあれば何もしない
            return $count;
        }
        //商品情報の存在チェック
        $shohinInfoGyoshaCode = $gyoshaCode;
        if ($shokuzaiData->getValue('shohinInfo_FDBFLG') === '1') {
            $shohinInfoGyoshaCode = '0';
        }

        if ($this->selectValidateFDBShohinInfo($shohinInfoGyoshaCode, $shokuzaiData)) {
            //関連付けマスタの登録処理
            return $this->insertFDBShohinRelationMaster($gyoshaCode, $shokuzaiData, $updateInfo, $shokuzaiData->getValue('relatedItemInfo'));
        } else {
            //関連商品情報が存在しないのでマスタ登録しない旨をログ出力
            return $count;
        }

    }

    /**
     * M_FDB商品関連 登録
     * @param string             $gyoshaCode      業者コード
     * @param Tmf210ShokuzaiData $shokuzaiData    食材データ
     * @param array              $updateInfo      更新情報
     * @param string             $relatedItemInfo 関連商品情報区分（0：企業毎 1：全企業）
     * @return int 登録件数
     * @throws AspitDatabaseException
     * @throws AspitDatabaseArgumentException
     */
    public function insertFDBShohinRelationMaster(string $gyoshaCode, Tmf210ShokuzaiData $shokuzaiData, array $updateInfo, string $relatedItemInfo): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO M_FDB商品関連
(業者CD
,企業CD
,業者食材CD
,メーカーコード
,メーカープライベートコード
,共通商品コード
,ITFコード
,FDBFLG
,ﾕｰｻﾞID
,更新日付
) VALUES (
  :gyoshaCode
 ,:kigyoCode
 ,:shiiresakiShokuzaiCode
 ,:makerCode
 ,:makerPrivateCode
 ,:commonShohinCode
 ,:ITFCode
 ,:FDBFLG
 ,:userId
 ,:updateDateTime)
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('gyoshaCode', (int)$gyoshaCode);
        if ($relatedItemInfo === Tmf210ShokuzaiData::RELATED_ITEM_INFO_KIGYO) {
            $stmt->bindIntValue('kigyoCode', (int)$shokuzaiData->getValue('kigyoCode'));
        } else {
            $stmt->bindIntValue('kigyoCode', 0);
        }
        $stmt->bindStrValue('shiiresakiShokuzaiCode', $shokuzaiData->getValue('shiiresakiShokuzaiCode'));
        $stmt->bindStrValue('makerCode', $shokuzaiData->getValue('shohinInfo_makerCode'));
        $stmt->bindStrValue('makerPrivateCode', $shokuzaiData->getValue('shohinInfo_makerPrivateCode'));
        $stmt->bindStrValue('commonShohinCode', $shokuzaiData->getValue('shohinInfo_commonShohinCode'));
        $stmt->bindStrValue('ITFCode', $shokuzaiData->getValue('shohinInfo_ITFCode'));
        $stmt->bindIntValue('FDBFLG', (int)$shokuzaiData->getValue('shohinInfo_FDBFLG'));
        $stmt->bindStrValue('userId', $updateInfo['logonUserId']);
        $stmt->bindStrValue('updateDateTime', $updateInfo['updateDateTime']);
        return $stmt->executeSql();
    }

    /**
     * M_業者企業食材の登録（登録後に食材IDを取得しておく）
     * @param Tmf210ShokuzaiData $shokuzaiData    食材データ
     * @param string             $gyoshaCode      業者コード
     * @param bool               $shoninAlertFlag 承認通知フラグ
     * @param array              $updateInfo      更新情報
     * @param string             $useFDBKubun     FDB使用区分
     * @return string 食材ID
     * @throws AspitDatabaseException
     * @throws AspitNoRecordException
     * @throws AspitDatabaseArgumentException
     */
    public function insertGyoshaKigyoShokuzaiMaster(Tmf210ShokuzaiData $shokuzaiData, string $gyoshaCode, bool $shoninAlertFlag, array $updateInfo, string $useFDBKubun): string
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO M_業者企業食材
(業者CD
,業者食材CD
,企業CD
,企業食材CD
,業者食材名称
,業者食材ｶﾅ名称
,企業食材名称
,企業食材ｶﾅ名称
,規格
,規格ｶﾅ名称
,大分類CD
,中分類CD
,業者取扱開始日
,業者取扱終了日
,取扱開始日
,取扱終了日
,配送ﾊﾟﾀｰﾝCD
,温度帯
,商品情報管理区分
,食材承認ﾙｰﾄCD
,業者新単価開始日
,業者本部旧売価
,業者本部新売価
,業者店舗旧売価
,業者店舗新売価
,業者前回新単価開始日
,業者店舗旧単価適用区分
,業者店舗新単価適用区分
,新単価開始日
,本部旧売価
,本部新売価
,店舗旧売価
,店舗新売価
,前回新単価開始日
,店舗旧単価適用区分
,店舗新単価適用区分
,業者発注単位
,業者発注入数
,業者備考
,発注単位
,発注入数
,備考
,業者単価単位
,業者小数発注
,消費税率区分
,業者消費税区分
,業者新消費税区分開始日
,業者新消費税区分
,業者発注区分
,業者物流区分
,諸口区分
,業者相場品区分
,不定貫対象区分
,伝票明細入力対象区分
,添付ﾌｧｲﾙID1
,添付ﾌｧｲﾙID2
,添付ﾌｧｲﾙID3
,業者新二次店開始日
,単価単位
,小数発注
,消費税区分
,新消費税区分開始日
,新消費税区分
,発注区分
,物流区分
,相場品区分
,新二次店開始日
,登録ﾕｰｻﾞID
,登録日付
,企業反映ﾕｰｻﾞID
,企業反映日付
,企業更新ﾌﾗｸﾞ
,SESSIONID
,新規作成日時
,最終更新ﾕｰｻﾞID
,最終更新日付
,最終更新利用者区分
,最終更新ｽﾃｰﾀｽ
,JANCD
,業者JANCD)
    SELECT :gyoshaCode_01 AS 業者CD
    ,:shiiresakiShokuzaiCode AS 業者食材CD
    ,:kigyoCode AS 企業CD
    ,:kigyoShokuzaiCode AS 企業食材CD
    ,:shiiresakiShokuzaiName AS 業者食材名称
    ,:shiiresakiShokuzaiKana AS 業者食材ｶﾅ名称
    ,:kigyoShokuzaiName AS 企業食材名称
    ,:kigyoShokuzaiKana AS 企業食材ｶﾅ名称
    ,:kikaku_00 AS 規格
    ,:kikakuKana AS 規格ｶﾅ名称
    ,:daibunruiCode AS 大分類CD
    ,:chubunruiCode AS 中分類CD
    ,:handlingDateStart_00 AS 業者取扱開始日
    ,:handlingDateEnd_00 AS 業者取扱終了日
    ,:handlingDateStart_kigyo AS 取扱開始日
    ,:handlingDateEnd_kigyo AS 取扱終了日
    ,:deliveryPatternCode AS 配送ﾊﾟﾀｰﾝCD
    ,:temperatureZone AS 温度帯
    ,:itemInfoKanriKubun AS 商品情報管理区分
    ,:shokuzaiShoninRouteCode AS 食材承認ﾙｰﾄCD
    ,:newTankaBeginDate_00 AS 業者新単価開始日
    ,:honbuTanka_00 AS 業者本部旧売価
    ,:newHonbuTanka_00 AS 業者本部新売価
    ,:tenpoTanka_00 AS 業者店舗旧売価
    ,:newTenpoTanka_00 AS 業者店舗新売価
    ,'9999/99/99'  AS 業者前回新単価開始日
    ,:tenpoTankaKubun_00 AS 業者店舗旧単価適用区分
    ,:newTenpoTankaKubun_00 AS 業者店舗新単価適用区分
    ,:newTankaBeginDate_kigyo AS 新単価開始日
    ,:honbuTanka_kigyo AS 本部旧売価
    ,:newHonbuTanka_kigyo AS 本部新売価
    ,:tenpoTanka_kigyo_kigyo AS 店舗旧売価
    ,:newTenpoTanka_kigyo AS 店舗新売価
    ,'9999/99/99'  AS 前回新単価開始日
    ,:tenpoTankaKubun_kigyo AS 店舗旧単価適用区分
    ,:newTenpoTankaKubun_kigyo AS 店舗新単価適用区分
    ,:hacchuTani_00 AS 業者発注単位
    ,:hacchuIrisu_00 AS 業者発注入数
    ,:memo_00 AS 業者備考
    ,:hacchuTani_kigyo AS 発注単位
    ,:hacchuIrisu_kigyo AS 発注入数
    ,:memo_kigyo AS 備考
    ,:tankaTani_00 AS 業者単価単位
    ,:decimalHacchu_00 AS 業者小数発注
    ,:taxRateKubun AS 消費税率区分
    ,:taxKubun_00 AS 業者消費税区分
    ,:newTaxKubunBeginDate_00 AS 業者新消費税区分開始日
    ,:newTaxKubun_00 AS 業者新消費税区分
    ,:hacchuKubun_00 AS 業者発注区分
    ,:butsuryuKubun_00 AS 業者物流区分
    ,:shokuchiKubun AS 諸口区分
    ,:soubahinKubun_00 AS 業者相場品区分
    ,:futeikanTargetKubun AS 不定貫対象区分
    ,:denpyoMeisaiInputTargetKubun AS 伝票明細入力対象区分
    ,:attachmentFile1 AS 添付ﾌｧｲﾙID1
    ,:attachmentFile2 AS 添付ﾌｧｲﾙID2
    ,:attachmentFile3 AS 添付ﾌｧｲﾙID3
    ,'9999/99/99'  AS 業者新二次店開始日
    ,:tankaTani_kigyo AS 単価単位
    ,:decimalHacchu_kigyo AS 小数発注
    ,:taxKubun_kigyo AS 消費税区分
    ,:newTaxKubunBeginDate_kigyo AS 新消費税区分開始日
    ,:newTaxKubun_kigyo AS 新消費税区分
    ,:hacchuKubun_kigyo AS 発注区分
    ,:butsuryuKubun_kigyo AS 物流区分
    ,:soubahinKubun_kigyo AS 相場品区分
    ,'9999/99/99'  AS 新二次店開始日
    ,:registerUserId AS 登録ﾕｰｻﾞID
    ,:registerDateTime AS 登録日付
    ,:kigyoReflectUserId AS 企業反映ﾕｰｻﾞID
    ,:kigyoReflectDateTime AS 企業反映日付
    ,:kigyoUpdateFlag AS 企業更新ﾌﾗｸﾞ
    ,:SessionId AS SESSIONID
    ,:inputDateTime AS 新規作成日時
    ,:lastUpdateUserId AS 最終更新ﾕｰｻﾞID
    ,:lastUpdateDateTime AS 最終更新日付
    ,:lastUpdateUserType AS 最終更新利用者区分
    ,:lastUpdateStatus AS 最終更新ｽﾃｰﾀｽ
    ,:JANCode_kigyo AS JANCD
    ,:JANCode AS 業者JANCD
    FROM M_仕入先
    WHERE 仕入先CD = :gyoshaCode_02
SQL;
        if ($shoninAlertFlag) {
            //承認通知する（自動承認でない）場合は登録対象から企業反映ﾕｰｻﾞID、企業反映日付を除外
            $search = ',企業反映ﾕｰｻﾞID';
            $sql = str_replace($search, '', $sql);
            $search = ',企業反映日付';
            $sql = str_replace($search, '', $sql);
            $search = ',:kigyoReflectUserId AS 企業反映ﾕｰｻﾞID';
            $sql = str_replace($search, '', $sql);
            $search = ',:kigyoReflectDateTime AS 企業反映日付';
            $sql = str_replace($search, '', $sql);
        }

        // FDB使用区分 = 0 の場合
        if ($useFDBKubun === '0') {
            $search = ',JANCD';
            $sql = str_replace($search, '', $sql);
            $search = ',業者JANCD';
            $sql = str_replace($search, '', $sql);
            $search = ',:JANCode_kigyo AS JANCD';
            $sql = str_replace($search, '', $sql);
            $search = ',:JANCode AS 業者JANCD';
            $sql = str_replace($search, '', $sql);
        }

        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('gyoshaCode_01', (int)$gyoshaCode);
        $stmt->bindStrValue('shiiresakiShokuzaiCode', $shokuzaiData->getValue('shiiresakiShokuzaiCode'));
        $stmt->bindIntValue('kigyoCode', (int)$shokuzaiData->getValue('kigyoCode'));
        $stmt->bindStrValue('kigyoShokuzaiCode', $shokuzaiData->getValue('kigyoShokuzaiCode'));
        $stmt->bindStrValue('shiiresakiShokuzaiName', $shokuzaiData->getValue('shiiresakiShokuzaiName'));
        $stmt->bindStrValue('shiiresakiShokuzaiKana', $shokuzaiData->getValue('shiiresakiShokuzaiKana'));
        $stmt->bindStrValue('kigyoShokuzaiName', $shokuzaiData->getValue('kigyoShokuzaiName'));
        $stmt->bindStrValue('kigyoShokuzaiKana', $shokuzaiData->getValue('kigyoShokuzaiKana'));
        $stmt->bindStrValue('kikaku_00', $shokuzaiData->getValue('kikaku'));
        $stmt->bindStrValue('kikakuKana', $shokuzaiData->getValue('kikakuKana'));
        $stmt->bindIntValue('daibunruiCode', (int)$shokuzaiData->getValue('daibunruiCode'));
        $stmt->bindIntValue('chubunruiCode', (int)$shokuzaiData->getValue('chubunruiCode'));
        $stmt->bindStrValue('handlingDateStart_00', $shokuzaiData->getValue('handlingDateStart'));
        $stmt->bindStrValue('handlingDateEnd_00', $shokuzaiData->getValue('handlingDateEnd'));
        $stmt->bindStrValue('handlingDateStart_kigyo', $shokuzaiData->getValue('handlingDateStart'));
        $stmt->bindStrValue('handlingDateEnd_kigyo', $shokuzaiData->getValue('handlingDateEnd'));
        $stmt->bindIntValue('deliveryPatternCode', (int)$shokuzaiData->getValue('deliveryPatternCode'));
        $stmt->bindIntValue('temperatureZone', (int)$shokuzaiData->getValue('temperatureZone'));
        if ($useFDBKubun === '0') {
            $stmt->bindIntValue('itemInfoKanriKubun', 0);
        } else {
            $stmt->bindIntValue('itemInfoKanriKubun', (int)$shokuzaiData->getValue('itemInfoKanriKubun'));
            $stmt->bindStrValue('JANCode_kigyo', $shokuzaiData->getValue('JANCode'));
            $stmt->bindStrValue('JANCode', $shokuzaiData->getValue('JANCode'));
        }
        $stmt->bindIntValue('shokuzaiShoninRouteCode', (int)$shokuzaiData->getValue('shokuzaiShoninRouteCode'));
        $stmt->bindStrValue('newTankaBeginDate_00', $shokuzaiData->getValue('newTankaBeginDate'));
        $stmt->bindDecValue('honbuTanka_00', $shokuzaiData->getValue('honbuTanka'));
        $stmt->bindDecValue('newHonbuTanka_00', $shokuzaiData->getValue('newHonbuTanka'));
        $stmt->bindDecValue('tenpoTanka_00', $shokuzaiData->getValue('tenpoTanka'));
        $stmt->bindDecValue('newTenpoTanka_00', $shokuzaiData->getValue('newTenpoTanka'));
        $stmt->bindIntValue('tenpoTankaKubun_00', (int)$shokuzaiData->getValue('tenpoTankaKubun'));
        $stmt->bindIntValue('newTenpoTankaKubun_00', (int)$shokuzaiData->getValue('newTenpoTankaKubun'));
        $stmt->bindStrValue('newTankaBeginDate_kigyo', $shokuzaiData->getValue('newTankaBeginDate'));
        $stmt->bindDecValue('honbuTanka_kigyo', $shokuzaiData->getValue('honbuTanka'));
        $stmt->bindDecValue('newHonbuTanka_kigyo', $shokuzaiData->getValue('newHonbuTanka'));
        $stmt->bindDecValue('tenpoTanka_kigyo_kigyo', $shokuzaiData->getValue('tenpoTanka'));
        $stmt->bindDecValue('newTenpoTanka_kigyo', $shokuzaiData->getValue('newTenpoTanka'));
        $stmt->bindIntValue('tenpoTankaKubun_kigyo', (int)$shokuzaiData->getValue('tenpoTankaKubun'));
        $stmt->bindIntValue('newTenpoTankaKubun_kigyo', (int)$shokuzaiData->getValue('newTenpoTankaKubun'));
        $stmt->bindIntValue('hacchuTani_00', (int)$shokuzaiData->getValue('hacchuTani'));
        $stmt->bindDecValue('hacchuIrisu_00', $shokuzaiData->getValue('hacchuIrisu'));
        $stmt->bindStrValue('memo_00', $shokuzaiData->getValue('memo'));
        $stmt->bindIntValue('hacchuTani_kigyo', (int)$shokuzaiData->getValue('hacchuTani'));
        $stmt->bindDecValue('hacchuIrisu_kigyo', $shokuzaiData->getValue('hacchuIrisu'));
        $stmt->bindStrValue('memo_kigyo', $shokuzaiData->getValue('memo'));
        $stmt->bindIntValue('tankaTani_00', (int)$shokuzaiData->getValue('tankaTani'));
        $stmt->bindIntValue('decimalHacchu_00', (int)$shokuzaiData->getValue('decimalHacchu'));
        $stmt->bindIntValue('taxRateKubun', (int)$shokuzaiData->getValue('taxRateKubun'));
        $stmt->bindIntValue('taxKubun_00', (int)$shokuzaiData->getValue('taxKubun'));
        $stmt->bindStrValue('newTaxKubunBeginDate_00', $shokuzaiData->getValue('newTaxKubunBeginDate'));
        $stmt->bindIntValue('newTaxKubun_00', (int)$shokuzaiData->getValue('newTaxKubun'));
        $stmt->bindIntValue('hacchuKubun_00', (int)$shokuzaiData->getValue('hacchuKubun'));
        $stmt->bindIntValue('butsuryuKubun_00', (int)$shokuzaiData->getValue('butsuryuKubun'));
        $stmt->bindIntValue('shokuchiKubun', (int)$shokuzaiData->getValue('shokuchiKubun'));
        if ($shokuzaiData->getValue('shokuchiKubun') === '1') {
            $stmt->bindIntValue('soubahinKubun_00', 2);
        } else {
            $stmt->bindIntValue('soubahinKubun_00', (int)$shokuzaiData->getValue('soubahinKubun'));
        }
        $stmt->bindIntValue('futeikanTargetKubun', (int)$shokuzaiData->getValue('futeikanTargetKubun'));
        $stmt->bindIntValue('denpyoMeisaiInputTargetKubun', (int)$shokuzaiData->getValue('denpyoMeisaiInputTargetKubun'));
        $stmt->bindIntValue('attachmentFile1', (int)$shokuzaiData->getValue('attachmentFile1'));
        $stmt->bindIntValue('attachmentFile2', (int)$shokuzaiData->getValue('attachmentFile2'));
        $stmt->bindIntValue('attachmentFile3', (int)$shokuzaiData->getValue('attachmentFile3'));
        $stmt->bindIntValue('tankaTani_kigyo', (int)$shokuzaiData->getValue('tankaTani'));
        $stmt->bindIntValue('decimalHacchu_kigyo', (int)$shokuzaiData->getValue('decimalHacchu'));
        $stmt->bindIntValue('taxKubun_kigyo', (int)$shokuzaiData->getValue('taxKubun'));
        $stmt->bindStrValue('newTaxKubunBeginDate_kigyo', $shokuzaiData->getValue('newTaxKubunBeginDate'));
        $stmt->bindIntValue('newTaxKubun_kigyo', (int)$shokuzaiData->getValue('newTaxKubun'));
        $stmt->bindIntValue('hacchuKubun_kigyo', (int)$shokuzaiData->getValue('hacchuKubun'));
        $stmt->bindIntValue('butsuryuKubun_kigyo', (int)$shokuzaiData->getValue('butsuryuKubun'));
        if ($shokuzaiData->getValue('shokuchiKubun') === '1') {
            $stmt->bindIntValue('soubahinKubun_kigyo', 2);
        } else {
            $stmt->bindIntValue('soubahinKubun_kigyo', (int)$shokuzaiData->getValue('soubahinKubun'));
        }
        $stmt->bindStrValue('registerUserId', $updateInfo['logonUserId']);
        $stmt->bindStrValue('registerDateTime', $updateInfo['updateDateTime']);
        if (!$shoninAlertFlag) {
            $stmt->bindStrValue('kigyoReflectUserId', 'aspit');
            $stmt->bindStrValue('kigyoReflectDateTime', $updateInfo['updateDateTime']);
        }
        $stmt->bindIntValue('kigyoUpdateFlag', (int)$shokuzaiData->getValue('kigyoUpdateFlag'));
        $stmt->bindStrValue('SessionId', $updateInfo['SessionId']);
        $stmt->bindStrValue('inputDateTime', $updateInfo['updateDateTime']);
        $stmt->bindStrValue('lastUpdateUserId', $updateInfo['logonUserId']);
        $stmt->bindStrValue('lastUpdateDateTime', $updateInfo['updateDateTime']);
        $stmt->bindIntValue('lastUpdateUserType', $updateInfo['logonUserType']);
        $stmt->bindIntValue('lastUpdateStatus', $updateInfo['lastUpdateStatus']);
        $stmt->bindIntValue('gyoshaCode_02', (int)$gyoshaCode);
        $stmt->executeSql();
        //SQL構築
        $sql = <<<SQL
SELECT 食材ID
FROM M_業者企業食材
WHERE SESSIONID = :SessionId
  AND 新規作成日時 = :inputDateTime
  AND 業者CD = :gyoshaCode
  AND 業者食材CD = :shiiresakiShokuzaiCode
  AND 企業CD = :kigyoCode
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('SessionId', $updateInfo['SessionId']);
        $stmt->bindStrValue('inputDateTime', $updateInfo['updateDateTime']);
        $stmt->bindIntValue('gyoshaCode', (int)$gyoshaCode);
        $stmt->bindStrValue('shiiresakiShokuzaiCode', $shokuzaiData->getValue('shiiresakiShokuzaiCode'));
        $stmt->bindIntValue('kigyoCode', (int)$shokuzaiData->getValue('kigyoCode'));
        return $stmt->selectFirstData();
    }

    /**
     * M_業者企業食材の更新
     * @param Tmf210ShokuzaiData $shokuzaiData         食材データ
     * @param array              $otherMaster          その他マスタ
     * @param string             $createDateTime       ワークテーブル作成日時
     * @param array              $updateInfo           更新情報
     * @param string             $useFDBKubun          FDB使用区分
     * @param bool               $shoninAlertFlag      承認通知フラグ
     * @param string             $kigyoDataUpdateKubun 企業データ更新区分
     * @return int 更新件数
     * @throws AspitDatabaseException
     * @throws AspitDatabaseArgumentException
     */
    public function updateGyoshaKigyoShokuzaiMaster(Tmf210ShokuzaiData $shokuzaiData, array $otherMaster, string $createDateTime, array $updateInfo, string $useFDBKubun, bool $shoninAlertFlag, string $kigyoDataUpdateKubun): int
    {
        $AddedOptionalDeliveryPatternCodeArray = $shokuzaiData->getOptionalDeliveryPatternCodeArrayAdded();
        //SQL構築
        $sql = 'UPDATE M_業者企業食材 ';
        $sql .= <<<PARTS
SET 業者食材CD = :shiiresakiShokuzaiCode_update
   ,企業食材CD = :kigyoShokuzaiCode_update
   ,業者食材名称 = :shiiresakiShokuzaiName_update
   ,業者食材ｶﾅ名称 = :shiiresakiShokuzaiKana_update
   ,企業食材名称 = :kigyoShokuzaiName_update
   ,企業食材ｶﾅ名称 = :kigyoShokuzaiKana_update
   ,規格 = :kikaku_update
   ,規格ｶﾅ名称 = :kikakuKana_update
   ,大分類CD = :daibunruiCode_update
   ,中分類CD = :chubunruiCode_update
   ,業者取扱開始日 = :handlingDateStart_update
   ,業者取扱終了日 = :handlingDateEnd_update
   ,取扱開始日 = :handlingDateStart_kigyo_update
   ,取扱終了日 = :handlingDateEnd_kigyo_update
   ,配送ﾊﾟﾀｰﾝCD = :deliveryPatternCode_update
   ,温度帯 = :temperatureZone_update
   ,商品情報管理区分 = :itemInfoKanriKubun_update
   ,食材承認ﾙｰﾄCD = :shokuzaiShoninRouteCode_update
   ,業者新単価開始日 = :newTankaBeginDate_update
   ,業者本部旧売価 = :honbuTanka_update
   ,業者本部新売価 = :newHonbuTanka_update
   ,業者店舗旧売価 = :tenpoTanka_update
   ,業者店舗新売価 = :newTenpoTanka_update
PARTS;
        if ($shokuzaiData->hasPrevTankaInfo()) {
            $sql .= <<<PARTS
   ,業者前回新単価開始日 = M_業者企業食材.業者新単価開始日
   ,業者前回本部旧売価 = M_業者企業食材.業者本部旧売価
   ,業者前回本部新売価 = M_業者企業食材.業者本部新売価
   ,業者前回店舗旧売価 = CASE M_業者企業食材.業者店舗旧単価適用区分
                              WHEN 0 THEN ROUND(M_業者企業食材.業者本部旧売価 + M_業者企業食材.業者本部旧売価 * M_業者企業食材.業者店舗旧売価 / 100, 2)
                              WHEN 1 THEN M_業者企業食材.業者本部旧売価 + M_業者企業食材.業者店舗旧売価
                              ELSE        M_業者企業食材.業者店舗旧売価
                         END
   ,業者前回店舗新売価 = CASE M_業者企業食材.業者店舗新単価適用区分
                              WHEN 0 THEN ROUND(M_業者企業食材.業者本部新売価 + M_業者企業食材.業者本部新売価 * M_業者企業食材.業者店舗新売価 / 100, 2)
                              WHEN 1 THEN M_業者企業食材.業者本部新売価 + M_業者企業食材.業者店舗新売価
                              ELSE        M_業者企業食材.業者店舗新売価
                         END
PARTS;
        }
        $sql .= <<<PARTS
   ,業者店舗旧単価適用区分 = :tenpoTankaKubun_update
   ,業者店舗新単価適用区分 = :newTenpoTankaKubun_update
   ,新単価開始日 = :newTankaBeginDate_kigyo_update
   ,本部旧売価 = :honbuTanka_kigyo_update_00
   ,本部新売価 = :newHonbuTanka_kigyo_update
   ,店舗旧売価 = :tenpoTanka_kigyo_update_00
   ,店舗新売価 = :newTenpoTanka_kigyo_update
PARTS;
        if ($shokuzaiData->hasPrevTankaInfo() && $kigyoDataUpdateKubun !== Tmf210ShokuzaiData::KIGYO_DATA_UPDATE_KUBUN_UPDATE_NORMAL) {
            $sql .= <<<PARTS
   ,前回新単価開始日 = M_業者企業食材.新単価開始日
   ,前回本部旧売価 = M_業者企業食材.本部旧売価
   ,前回本部新売価 = M_業者企業食材.本部新売価
   ,前回店舗旧売価 = CASE M_業者企業食材.店舗旧単価適用区分
                          WHEN 0 THEN ROUND(M_業者企業食材.本部旧売価 + M_業者企業食材.本部旧売価 * M_業者企業食材.店舗旧売価 / 100, 2)
                          WHEN 1 THEN M_業者企業食材.本部旧売価 + M_業者企業食材.店舗旧売価
                          ELSE        M_業者企業食材.店舗旧売価
                     END
   ,前回店舗新売価 = CASE M_業者企業食材.店舗新単価適用区分
                          WHEN 0 THEN ROUND(M_業者企業食材.本部新売価 + M_業者企業食材.本部新売価 * M_業者企業食材.店舗新売価 / 100, 2)
                          WHEN 1 THEN M_業者企業食材.本部新売価 + M_業者企業食材.店舗新売価
                          ELSE        M_業者企業食材.店舗新売価
                     END
PARTS;
        }
        $sql .= <<<PARTS
   ,店舗旧単価適用区分 = :tenpoTankaKubun_kigyo_update_00
   ,店舗新単価適用区分 = :newTenpoTankaKubun_kigyo_update
   ,業者発注単位 = :hacchuTani_update
   ,業者発注入数 = :hacchuIrisu_update
   ,業者備考 = :memo_update
   ,発注単位 = :hacchuTani_kigyo_update
   ,発注入数 = :hacchuIrisu_kigyo_update
   ,備考 = :memo_kigyo_update
   ,業者単価単位 = :tankaTani_update
   ,業者小数発注 = :decimalHacchu_update
   ,消費税率区分 = :taxRateKubun_update
   ,業者消費税区分 = :taxKubun_update
   ,業者新消費税区分開始日 = :newTaxKubunBeginDate_update
   ,業者新消費税区分 = :newTaxKubun_update
   ,業者発注区分 = :hacchuKubun_update
   ,業者物流区分 = :butsuryuKubun_update
   ,諸口区分 = :shokuchiKubun_update
   ,業者相場品区分 = :soubahinKubun_update
   ,不定貫対象区分 = :futeikanTargetKubun_update
   ,伝票明細入力対象区分 = :denpyoMeisaiInputTargetKubun_update
   ,添付ﾌｧｲﾙID1 = :attachmentFile1_update
   ,添付ﾌｧｲﾙID2 = :attachmentFile2_update
   ,添付ﾌｧｲﾙID3 = :attachmentFile3_update
   ,業者新二次店開始日 = '9999/99/99'
   ,単価単位 = :tankaTani_kigyo_update
   ,小数発注 = :decimalHacchu_kigyo_update
   ,消費税区分 = :taxKubun_kigyo_update_00
   ,新消費税区分開始日 = :newTaxKubunBeginDate_kigyo_update
   ,新消費税区分 = :newTaxKubun_kigyo_update
   ,発注区分 = :hacchuKubun_kigyo_update
   ,物流区分 = :butsuryuKubun_kigyo_update
   ,相場品区分 = :soubahinKubun_kigyo_update
   ,新二次店開始日 = '9999/99/99'
   ,登録ﾕｰｻﾞID = CASE WHEN 登録ﾕｰｻﾞID IS NULL THEN :registerUserId_update ELSE 登録ﾕｰｻﾞID END
   ,登録日付 = CASE WHEN 登録日付 IS NULL THEN :registerDateTime_update ELSE 登録日付 END
   ,修正ﾕｰｻﾞID = CASE WHEN 登録ﾕｰｻﾞID IS NULL AND 修正日付 IS NULL THEN 修正ﾕｰｻﾞID ELSE :modifyUserId_update END
   ,修正日付 = CASE WHEN 登録日付 IS NULL AND 修正日付 IS NULL THEN 修正日付 ELSE :modifyDateTime_update END
   ,企業反映ﾕｰｻﾞID = :kigyoReflectUserId
   ,企業反映日付 = :kigyoReflectDateTime
   ,企業更新ﾌﾗｸﾞ = 0
   ,最終更新ﾕｰｻﾞID = :lastUpdateUserId_update
   ,最終更新日付 = :lastUpdateDateTime_update
   ,最終更新利用者区分 = :lastUpdateUserType_update
   ,最終更新ｽﾃｰﾀｽ = :lastUpdateStatus_update
   ,業者JANCD = :JANCode_update
   ,JANCD = :JANCode_kigyo_update
WHERE 食材ID = :shokuzaiId
  AND '更新対象項目が変更されている場合'
PARTS;

        // 企業情報（単価情報以外）
        if (!$shokuzaiData->isAutoShonin($otherMaster['食材自動承認区分']) && !$shokuzaiData->isUnapprovedInsert()) {
            $search = ',取扱開始日 = :handlingDateStart_kigyo_update';
            $sql = str_replace($search, '', $sql);
            $search = ',取扱終了日 = :handlingDateEnd_kigyo_update';
            $sql = str_replace($search, '', $sql);
        }

        // 企業情報(単価情報）
        if ($kigyoDataUpdateKubun === Tmf210ShokuzaiData::KIGYO_DATA_UPDATE_KUBUN_UPDATE_NORMAL) {
            $search = ',新単価開始日 = :newTankaBeginDate_kigyo_update';
            $sql = str_replace($search, '', $sql);
            $search = ',本部旧売価 = :honbuTanka_kigyo_update_00';
            $sql = str_replace($search, '', $sql);
            $search = ',本部新売価 = :newHonbuTanka_kigyo_update';
            $sql = str_replace($search, '', $sql);
            $search = ',店舗旧売価 = :tenpoTanka_kigyo_update_00';
            $sql = str_replace($search, '', $sql);
            $search = ',店舗新売価 = :newTenpoTanka_kigyo_update';
            $sql = str_replace($search, '', $sql);
            $search = ',店舗旧単価適用区分 = :tenpoTankaKubun_kigyo_update_00';
            $sql = str_replace($search, '', $sql);
            $search = ',店舗新単価適用区分 = :newTenpoTankaKubun_kigyo_update';
            $sql = str_replace($search, '', $sql);
            $search = ',発注単位 = :hacchuTani_kigyo_update';
            $sql = str_replace($search, '', $sql);
            $search = ',発注入数 = :hacchuIrisu_kigyo_update';
            $sql = str_replace($search, '', $sql);
            $search = ',備考 = :memo_kigyo_update';
            $sql = str_replace($search, '', $sql);
            $search = ',単価単位 = :tankaTani_kigyo_update';
            $sql = str_replace($search, '', $sql);
            $search = ',小数発注 = :decimalHacchu_kigyo_update';
            $sql = str_replace($search, '', $sql);
            $search = ',消費税区分 = :taxKubun_kigyo_update_00';
            $sql = str_replace($search, '', $sql);
            $search = ',新消費税区分開始日 = :newTaxKubunBeginDate_kigyo_update';
            $sql = str_replace($search, '', $sql);
            $search = ',新消費税区分 = :newTaxKubun_kigyo_update';
            $sql = str_replace($search, '', $sql);
            $search = ',発注区分 = :hacchuKubun_kigyo_update';
            $sql = str_replace($search, '', $sql);
            $search = ',物流区分 = :butsuryuKubun_kigyo_update';
            $sql = str_replace($search, '', $sql);
            $search = ',相場品区分 = :soubahinKubun_kigyo_update';
            $sql = str_replace($search, '', $sql);
        }

        // 承認済み情報
        if ($shoninAlertFlag) {
            $search = ',企業反映ﾕｰｻﾞID = :kigyoReflectUserId';
            $sql = str_replace($search, '', $sql);
            $search = ',企業反映日付 = :kigyoReflectDateTime';
            $sql = str_replace($search, '', $sql);
        }

        // FDB使用区分 = 0 の場合
        if ($useFDBKubun === '0') {
            $search = ',業者JANCD = :JANCode_update';
            $sql = str_replace($search, '', $sql);
            $search = ',JANCD = :JANCode_kigyo_update';
            $sql = str_replace($search, '', $sql);
        } else {
            if (!$shokuzaiData->isAutoShonin($otherMaster['食材自動承認区分'])) {
                $search = ',JANCD = :JANCode_kigyo_update';
                $sql = str_replace($search, '', $sql);
            }
        }

        // 更新対象項目変更チェック
        $search = "AND '更新対象項目が変更されている場合'";
        $replace = <<<PARTS
  AND (   M_業者企業食材.業者食材CD <> :shiiresakiShokuzaiCode_compare
       OR M_業者企業食材.企業食材CD <> :kigyoShokuzaiCode_compare
       OR M_業者企業食材.業者食材名称 <> :shiiresakiShokuzaiName_compare
       OR M_業者企業食材.業者食材ｶﾅ名称 <> :shiiresakiShokuzaiKana_compare
       OR M_業者企業食材.規格 <> :kikaku_compare
       OR M_業者企業食材.規格ｶﾅ名称 <> :kikakuKana_compare
       OR M_業者企業食材.業者取扱開始日 <> :handlingDateStart_compare
       OR M_業者企業食材.業者取扱終了日 <> :handlingDateEnd_compare
       OR M_業者企業食材.配送ﾊﾟﾀｰﾝCD <> :deliveryPatternCode_compare
       OR M_業者企業食材.温度帯 <> :temperatureZone_compare
       OR M_業者企業食材.商品情報管理区分 <> :itemInfoKanriKubun_compare
       OR M_業者企業食材.食材承認ﾙｰﾄCD <> :shokuzaiShoninRouteCode_compare
       OR M_業者企業食材.業者新単価開始日 <> :newTankaBeginDate_compare
       OR M_業者企業食材.業者本部旧売価 <> :honbuTanka_compare
       OR M_業者企業食材.業者本部新売価 <> :newHonbuTanka_compare
       OR M_業者企業食材.業者店舗旧売価 <> :tenpoTanka_compare
       OR M_業者企業食材.業者店舗新売価 <> :newTenpoTanka_compare
       OR M_業者企業食材.業者店舗旧単価適用区分 <> :tenpoTankaKubun_compare
       OR M_業者企業食材.業者店舗新単価適用区分 <> :newTenpoTankaKubun_compare
       OR M_業者企業食材.業者発注単位 <> :hacchuTani_compare
       OR M_業者企業食材.業者発注入数 <> :hacchuIrisu_compare
       OR M_業者企業食材.業者備考 <> :memo_compare
       OR M_業者企業食材.業者単価単位 <> :tankaTani_compare
       OR M_業者企業食材.業者小数発注 <> :decimalHacchu_compare
       OR M_業者企業食材.消費税率区分 <> :taxRateKubun_compare
       OR M_業者企業食材.業者消費税区分 <> :taxKubun_compare
       OR CASE WHEN ISNULL(M_業者企業食材.業者新消費税区分開始日, '') = '' THEN '9999/99/99' ELSE M_業者企業食材.業者新消費税区分開始日 END <> :newTaxKubunBeginDate_compare
       OR M_業者企業食材.業者新消費税区分 <> :newTaxKubun_compare
       OR M_業者企業食材.業者発注区分 <> :hacchuKubun_compare
       OR M_業者企業食材.業者物流区分 <> :butsuryuKubun_compare
       OR M_業者企業食材.諸口区分 <> :shokuchiKubun_compare
       OR M_業者企業食材.業者相場品区分 <> :soubahinKubun_compare
       OR M_業者企業食材.業者JANCD <> :JANCode_compare
       OR M_業者企業食材.不定貫対象区分 <> :futeikanTargetKubun_compare
       OR M_業者企業食材.伝票明細入力対象区分 <> :denpyoMeisaiInputTargetKubun_compare
       OR ISNULL(M_業者企業食材.添付ﾌｧｲﾙID1,0) <> :attachmentFile1_compare
       OR ISNULL(M_業者企業食材.添付ﾌｧｲﾙID2,0) <> :attachmentFile2_compare
       OR ISNULL(M_業者企業食材.添付ﾌｧｲﾙID3,0) <> :attachmentFile3_compare
PARTS;
        if (($otherMaster['業者委任ﾌﾗｸﾞ'] === '1') || ($shokuzaiData->isUnapprovedInsert())) {
            // 企業管理項目（業者委任項目）
            $replace .= <<<PARTS
       OR M_業者企業食材.企業食材名称 <> :kigyoShokuzaiName_compare
       OR M_業者企業食材.企業食材ｶﾅ名称 <> :kigyoShokuzaiKana_compare
       OR M_業者企業食材.大分類CD <> :daibunruiCode_compare
       OR M_業者企業食材.中分類CD <> :chubunruiCode_compare
PARTS;
        }
        if ($shokuzaiData->isAutoShonin($otherMaster['食材自動承認区分'])) {
            // 企業情報（単価情報以外）
            $replace .= <<<PARTS
       OR M_業者企業食材.取扱開始日 <> :handlingDateStart_kigyo_compare
       OR M_業者企業食材.取扱終了日 <> :handlingDateEnd_kigyo_compare
       OR M_業者企業食材.企業更新ﾌﾗｸﾞ = 1
PARTS;
        }
        if ($kigyoDataUpdateKubun !== Tmf210ShokuzaiData::KIGYO_DATA_UPDATE_KUBUN_UPDATE_NORMAL) {
            // 企業情報(単価情報）
            $replace .= <<<PARTS
       OR M_業者企業食材.新単価開始日 <> :newTankaBeginDate_kigyo_compare
       OR M_業者企業食材.本部旧売価 <> :honbuTanka_kigyo_compare
       OR M_業者企業食材.本部新売価 <> :newHonbuTanka_kigyo_compare
       OR M_業者企業食材.店舗旧売価 <> :tenpoTanka_kigyo_compare
       OR M_業者企業食材.店舗新売価 <> :newTenpoTanka_kigyo_compare
       OR M_業者企業食材.店舗旧単価適用区分 <> :tenpoTankaKubun_kigyo_compare
       OR M_業者企業食材.店舗新単価適用区分 <> :newTenpoTankaKubun_kigyo_compare
       OR M_業者企業食材.発注単位 <> :hacchuTani_kigyo_compare
       OR M_業者企業食材.発注入数 <> :hacchuIrisu_kigyo_compare
       OR M_業者企業食材.備考 <> :memo_kigyo_compare
       OR M_業者企業食材.単価単位 <> :tankaTani_kigyo_compare
       OR M_業者企業食材.小数発注 <> :decimalHacchu_kigyo_compare
       OR M_業者企業食材.消費税区分 <> :taxKubun_kigyo_compare
       OR CASE WHEN ISNULL(M_業者企業食材.新消費税区分開始日, '') = '' THEN '9999/99/99' ELSE M_業者企業食材.新消費税区分開始日 END <> :newTaxKubunBeginDate_kigyo_compare
       OR M_業者企業食材.新消費税区分 <> :newTaxKubun_kigyo_compare
       OR M_業者企業食材.発注区分 <> :hacchuKubun_kigyo_compare
       OR M_業者企業食材.物流区分 <> :butsuryuKubun_kigyo_compare
       OR M_業者企業食材.相場品区分 <> :soubahinKubun_kigyo_compare
PARTS;
        }
        if ($shokuzaiData->hasPrevTankaInfo()) {
            // 前回単価情報
            $replace .= <<<PARTS
       OR M_業者企業食材.業者前回新単価開始日 <> M_業者企業食材.業者新単価開始日
       OR M_業者企業食材.業者前回本部旧売価 <> M_業者企業食材.業者本部旧売価
       OR M_業者企業食材.業者前回本部新売価 <> M_業者企業食材.業者本部新売価
       OR M_業者企業食材.業者前回店舗旧売価 <> M_業者企業食材.業者店舗旧売価
       OR M_業者企業食材.業者前回店舗新売価 <> M_業者企業食材.業者店舗新売価
PARTS;
        }
        if ($shokuzaiData->hasPrevTankaInfo() &&
            $kigyoDataUpdateKubun !== Tmf210ShokuzaiData::KIGYO_DATA_UPDATE_KUBUN_UPDATE_NORMAL) {

            // 企業前回単価情報
            $replace .= <<<PARTS
       OR M_業者企業食材.前回新単価開始日 <> M_業者企業食材.新単価開始日
       OR M_業者企業食材.前回本部旧売価 <> M_業者企業食材.本部旧売価
       OR M_業者企業食材.前回本部新売価 <> M_業者企業食材.本部新売価
       OR M_業者企業食材.前回店舗旧売価 <> M_業者企業食材.店舗旧売価
       OR M_業者企業食材.前回店舗新売価 <> M_業者企業食材.店舗新売価
PARTS;
        }

        if ($shokuzaiData->isTankaExist(2)) {
            // 2価設定がある場合
            $replace .= <<<PARTS
       OR NOT EXISTS
           (SELECT * FROM M_業者企業食材_単価 WITH(NOLOCK)
             WHERE M_業者企業食材_単価.食材ID = M_業者企業食材.食材ID
               AND M_業者企業食材_単価.食材ID枝番 = 2
               AND M_業者企業食材_単価.業者本部旧売価 = :honbuTanka_2
               AND M_業者企業食材_単価.業者店舗旧売価 = :tenpoTanka_2
               AND M_業者企業食材_単価.業者店舗旧単価適用区分 = :tenpoTankaKubun_2
               AND M_業者企業食材_単価.業者新単価開始日 = :newTankaBeginDate_2
               AND M_業者企業食材_単価.業者本部新売価 = :newHonbuTanka_2
               AND M_業者企業食材_単価.業者店舗新売価 = :newTenpoTanka_2
               AND M_業者企業食材_単価.業者店舗新単価適用区分 = :newTenpoTankaKubun_2
               AND M_業者企業食材_単価.業者発注単位 = :hacchuTani_2
               AND M_業者企業食材_単価.業者発注入数 = :hacchuIrisu_2
               AND M_業者企業食材_単価.業者前回新単価開始日 = M_業者企業食材_単価.業者新単価開始日
               AND M_業者企業食材_単価.業者前回本部旧売価 = M_業者企業食材_単価.業者本部旧売価
               AND M_業者企業食材_単価.業者前回本部新売価 = M_業者企業食材_単価.業者本部新売価
               AND M_業者企業食材_単価.業者前回店舗旧売価 = M_業者企業食材_単価.業者店舗旧売価
               AND M_業者企業食材_単価.業者前回店舗新売価 = M_業者企業食材_単価.業者店舗新売価
           )
PARTS;
            if (!$shokuzaiData->hasPrevTankaInfo()) {
                $str = 'AND M_業者企業食材_単価.業者前回新単価開始日 = M_業者企業食材_単価.業者新単価開始日';
                $sql = str_replace($str, '', $sql);
                $str = 'AND M_業者企業食材_単価.業者前回本部旧売価 = M_業者企業食材_単価.業者本部旧売価';
                $sql = str_replace($str, '', $sql);
                $str = 'AND M_業者企業食材_単価.業者前回本部新売価 = M_業者企業食材_単価.業者本部新売価';
                $sql = str_replace($str, '', $sql);
                $str = 'AND M_業者企業食材_単価.業者前回店舗旧売価 = M_業者企業食材_単価.業者店舗旧売価';
                $sql = str_replace($str, '', $sql);
                $str = ',AND M_業者企業食材_単価.業者前回店舗新売価 = M_業者企業食材_単価.業者店舗新売価';
                $sql = str_replace($str, '', $sql);
            }
        } else {
            //2価設定が無い場合
            $replace .= <<<PARTS
       OR EXISTS
           (SELECT * FROM M_業者企業食材_単価 WITH(NOLOCK)
             WHERE M_業者企業食材_単価.食材ID = M_業者企業食材.食材ID
               AND M_業者企業食材_単価.食材ID枝番 = 2
           )
PARTS;
        }
        if ($shokuzaiData->isTankaExist(3)) {
            // 3価設定がある場合
            $replace .= <<<PARTS
       OR NOT EXISTS
           (SELECT * FROM M_業者企業食材_単価 WITH(NOLOCK)
             WHERE M_業者企業食材_単価.食材ID = M_業者企業食材.食材ID
               AND M_業者企業食材_単価.食材ID枝番 = 3
               AND M_業者企業食材_単価.業者本部旧売価 = :honbuTanka_3
               AND M_業者企業食材_単価.業者店舗旧売価 = :tenpoTanka_3
               AND M_業者企業食材_単価.業者店舗旧単価適用区分 = :tenpoTankaKubun_3
               AND M_業者企業食材_単価.業者新単価開始日 = :newTankaBeginDate_3
               AND M_業者企業食材_単価.業者本部新売価 = :newHonbuTanka_3
               AND M_業者企業食材_単価.業者店舗新売価 = :newTenpoTanka_3
               AND M_業者企業食材_単価.業者店舗新単価適用区分 = :newTenpoTankaKubun_3
               AND M_業者企業食材_単価.業者発注単位 = :hacchuTani_3
               AND M_業者企業食材_単価.業者発注入数 = :hacchuIrisu_3
               AND M_業者企業食材_単価.業者前回新単価開始日 = M_業者企業食材_単価.業者新単価開始日
               AND M_業者企業食材_単価.業者前回本部旧売価 = M_業者企業食材_単価.業者本部旧売価
               AND M_業者企業食材_単価.業者前回本部新売価 = M_業者企業食材_単価.業者本部新売価
               AND M_業者企業食材_単価.業者前回店舗旧売価 = M_業者企業食材_単価.業者店舗旧売価
               AND M_業者企業食材_単価.業者前回店舗新売価 = M_業者企業食材_単価.業者店舗新売価
           )
PARTS;
            if (!$shokuzaiData->hasPrevTankaInfo()) {
                $str = 'AND M_業者企業食材_単価.業者前回新単価開始日 = M_業者企業食材_単価.業者新単価開始日';
                $sql = str_replace($str, '', $sql);
                $str = 'AND M_業者企業食材_単価.業者前回本部旧売価 = M_業者企業食材_単価.業者本部旧売価';
                $sql = str_replace($str, '', $sql);
                $str = 'AND M_業者企業食材_単価.業者前回本部新売価 = M_業者企業食材_単価.業者本部新売価';
                $sql = str_replace($str, '', $sql);
                $str = 'AND M_業者企業食材_単価.業者前回店舗旧売価 = M_業者企業食材_単価.業者店舗旧売価';
                $sql = str_replace($str, '', $sql);
                $str = ',AND M_業者企業食材_単価.業者前回店舗新売価 = M_業者企業食材_単価.業者店舗新売価';
                $sql = str_replace($str, '', $sql);
            }
        } else {
            //3価設定が無い場合
            $replace .= <<<PARTS
       OR EXISTS
           (SELECT * FROM M_業者企業食材_単価 WITH(NOLOCK)
             WHERE M_業者企業食材_単価.食材ID = M_業者企業食材.食材ID
               AND M_業者企業食材_単価.食材ID枝番 = 3
           )
PARTS;
        }
        if (!empty($AddedOptionalDeliveryPatternCodeArray)) {
            //仕入先追加配送パターンが存在する場合
            $replace .= <<<PARTS
        OR NOT EXISTS
           (SELECT * FROM M_仕入先追加配送ﾊﾟﾀｰﾝ WITH(NOLOCK)
             WHERE M_仕入先追加配送ﾊﾟﾀｰﾝ.食材ID = M_業者企業食材.食材ID
               AND M_仕入先追加配送ﾊﾟﾀｰﾝ.配送ﾊﾟﾀｰﾝCD IN (
PARTS;
            foreach ($AddedOptionalDeliveryPatternCodeArray as $index => $code) {
                if ($index > 0) {
                    $replace .= ',';
                }
                $replace .= ":optionalDeliveryPatternCode_1_$index";
            }
            $replace .= ') ) ';
        }
        $replace .= <<<PARTS
        OR EXISTS
           (SELECT * FROM M_仕入先追加配送ﾊﾟﾀｰﾝ WITH(NOLOCK)
             WHERE M_仕入先追加配送ﾊﾟﾀｰﾝ.食材ID = M_業者企業食材.食材ID
PARTS;
        if ($shokuzaiData->getValue('optionalDeliveryPatternCodeList') !== '') {
            //仕入先追加配送パターンが存在する場合
            $replace .= ' AND M_仕入先追加配送ﾊﾟﾀｰﾝ.配送ﾊﾟﾀｰﾝCD NOT IN ( ';
            foreach ($shokuzaiData->getOptionalDeliveryPatternCodeArray() as $index => $code) {
                if ($index > 0) {
                    $replace .= ',';
                }
                $replace .= ":optionalDeliveryPatternCode_2_$index";
            }
            $replace .= ') ';
        }
        $replace .= ') ';

        if ($otherMaster['店舗毎単価使用区分'] === '1') {
            //店舗毎単価設定をしている場合
            $replace .= <<<PARTS
   OR EXISTS
       (SELECT * FROM WM_業者企業食材_店舗毎_対象店舗 WITH(NOLOCK)
        LEFT JOIN M_業者企業食材_店舗毎 WITH(NOLOCK)
           ON WM_業者企業食材_店舗毎_対象店舗.食材ID = M_業者企業食材_店舗毎.食材ID
          AND WM_業者企業食材_店舗毎_対象店舗.店舗CD = M_業者企業食材_店舗毎.店舗CD
        WHERE WM_業者企業食材_店舗毎_対象店舗.作成日時 = :createDateTime_perTenpo
          AND WM_業者企業食材_店舗毎_対象店舗.AspitID = :aspitId_perTenpo
          AND WM_業者企業食材_店舗毎_対象店舗.企業CD = :kigyoCode_perTenpo
          AND WM_業者企業食材_店舗毎_対象店舗.食材ID = M_業者企業食材.食材ID
          AND (M_業者企業食材_店舗毎.食材ID IS NULL
           OR WM_業者企業食材_店舗毎_対象店舗.設定区分 = :settingDelete_perTenpo
           OR WM_業者企業食材_店舗毎_対象店舗.適用開始日 <> M_業者企業食材_店舗毎.業者適用開始日
           OR WM_業者企業食材_店舗毎_対象店舗.適用終了日 <> M_業者企業食材_店舗毎.業者適用終了日
           OR WM_業者企業食材_店舗毎_対象店舗.新単価開始日 <> M_業者企業食材_店舗毎.業者新単価開始日
           OR WM_業者企業食材_店舗毎_対象店舗.本部旧売価 <> M_業者企業食材_店舗毎.業者本部旧売価
           OR WM_業者企業食材_店舗毎_対象店舗.本部新売価 <> M_業者企業食材_店舗毎.業者本部新売価
           OR WM_業者企業食材_店舗毎_対象店舗.店舗旧売価 <> M_業者企業食材_店舗毎.業者店舗旧売価
           OR WM_業者企業食材_店舗毎_対象店舗.店舗新売価 <> M_業者企業食材_店舗毎.業者店舗新売価
           OR WM_業者企業食材_店舗毎_対象店舗.店舗旧単価適用区分 <> M_業者企業食材_店舗毎.業者店舗旧単価適用区分
           OR WM_業者企業食材_店舗毎_対象店舗.店舗新単価適用区分 <> M_業者企業食材_店舗毎.業者店舗新単価適用区分
PARTS;
            if ($shokuzaiData->isAutoShonin($otherMaster['食材自動承認区分'])) {
                // 企業情報
                $replace .= <<<PARTS
           OR WM_業者企業食材_店舗毎_対象店舗.適用開始日 <> M_業者企業食材_店舗毎.適用開始日
           OR WM_業者企業食材_店舗毎_対象店舗.適用終了日 <> M_業者企業食材_店舗毎.適用終了日
PARTS;
            }
            if ($kigyoDataUpdateKubun !== Tmf210ShokuzaiData::KIGYO_DATA_UPDATE_KUBUN_UPDATE_NORMAL) {
                $replace .= <<<PARTS
           OR WM_業者企業食材_店舗毎_対象店舗.新単価開始日 <> M_業者企業食材_店舗毎.新単価開始日
           OR WM_業者企業食材_店舗毎_対象店舗.本部旧売価 <> M_業者企業食材_店舗毎.本部旧売価
           OR WM_業者企業食材_店舗毎_対象店舗.本部新売価 <> M_業者企業食材_店舗毎.本部新売価
           OR WM_業者企業食材_店舗毎_対象店舗.店舗旧売価 <> M_業者企業食材_店舗毎.店舗旧売価
           OR WM_業者企業食材_店舗毎_対象店舗.店舗新売価 <> M_業者企業食材_店舗毎.店舗新売価
           OR WM_業者企業食材_店舗毎_対象店舗.店舗旧単価適用区分 <> M_業者企業食材_店舗毎.店舗旧単価適用区分
           OR WM_業者企業食材_店舗毎_対象店舗.店舗新単価適用区分 <> M_業者企業食材_店舗毎.店舗新単価適用区分
PARTS;
            }
            $replace .= ') )';
        }

        $replace .= ')'; // 全体の括弧閉じ
        $sql = str_replace($search, $replace, $sql);

        // FDB使用区分 = 0 の場合
        if ($useFDBKubun === '0') {
            $search = 'OR M_業者企業食材.業者JANCD <> :JANCode_compare';
            $sql = str_replace($search, '', $sql);
        }

        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('shiiresakiShokuzaiCode_update', $shokuzaiData->getValue('shiiresakiShokuzaiCode'));
        $stmt->bindStrValue('kigyoShokuzaiCode_update', $shokuzaiData->getValue('kigyoShokuzaiCode'));
        $stmt->bindStrValue('shiiresakiShokuzaiName_update', $shokuzaiData->getValue('shiiresakiShokuzaiName'));
        $stmt->bindStrValue('shiiresakiShokuzaiKana_update', $shokuzaiData->getValue('shiiresakiShokuzaiKana'));
        $stmt->bindStrValue('kigyoShokuzaiName_update', $shokuzaiData->getValue('kigyoShokuzaiName'));
        $stmt->bindStrValue('kigyoShokuzaiKana_update', $shokuzaiData->getValue('kigyoShokuzaiKana'));
        $stmt->bindStrValue('kikaku_update', $shokuzaiData->getValue('kikaku'));
        $stmt->bindStrValue('kikakuKana_update', $shokuzaiData->getValue('kikakuKana'));
        $stmt->bindStrValue('kikaku_update', $shokuzaiData->getValue('kikaku'));
        $stmt->bindStrValue('kikakuKana_update', $shokuzaiData->getValue('kikakuKana'));
        $stmt->bindIntValue('daibunruiCode_update', (int)$shokuzaiData->getValue('daibunruiCode'));
        $stmt->bindIntValue('chubunruiCode_update', (int)$shokuzaiData->getValue('chubunruiCode'));
        $stmt->bindStrValue('handlingDateStart_update', $shokuzaiData->getValue('handlingDateStart'));
        $stmt->bindStrValue('handlingDateEnd_update', $shokuzaiData->getValue('handlingDateEnd'));
        $stmt->bindIntValue('deliveryPatternCode_update', (int)$shokuzaiData->getValue('deliveryPatternCode'));
        $stmt->bindIntValue('temperatureZone_update', (int)$shokuzaiData->getValue('temperatureZone'));
        if ($useFDBKubun === '0') {
            $stmt->bindIntValue('itemInfoKanriKubun_update', 0);
        } else {
            $stmt->bindIntValue('itemInfoKanriKubun_update', (int)$shokuzaiData->getValue('itemInfoKanriKubun'));
            $stmt->bindStrValue('JANCode_update', $shokuzaiData->getValue('JANCode'));
        }
        $stmt->bindIntValue('shokuzaiShoninRouteCode_update', (int)$shokuzaiData->getValue('shokuzaiShoninRouteCode'));
        $stmt->bindStrValue('newTankaBeginDate_update', $shokuzaiData->getValue('newTankaBeginDate'));
        $stmt->bindDecValue('honbuTanka_update', $shokuzaiData->getValue('honbuTanka'));
        $stmt->bindDecValue('newHonbuTanka_update', $shokuzaiData->getValue('newHonbuTanka'));
        $stmt->bindDecValue('tenpoTanka_update', $shokuzaiData->getValue('tenpoTanka'));
        $stmt->bindDecValue('newTenpoTanka_update', $shokuzaiData->getValue('newTenpoTanka'));
        $stmt->bindIntValue('tenpoTankaKubun_update', (int)$shokuzaiData->getValue('tenpoTankaKubun'));
        $stmt->bindIntValue('newTenpoTankaKubun_update', (int)$shokuzaiData->getValue('newTenpoTankaKubun'));
        $stmt->bindIntValue('hacchuTani_update', (int)$shokuzaiData->getValue('hacchuTani'));
        $stmt->bindDecValue('hacchuIrisu_update', $shokuzaiData->getValue('hacchuIrisu'));
        $stmt->bindStrValue('memo_update', $shokuzaiData->getValue('memo'));
        $stmt->bindIntValue('tankaTani_update', (int)$shokuzaiData->getValue('tankaTani'));
        $stmt->bindIntValue('decimalHacchu_update', (int)$shokuzaiData->getValue('decimalHacchu'));
        $stmt->bindIntValue('taxRateKubun_update', (int)$shokuzaiData->getValue('taxRateKubun'));
        $stmt->bindIntValue('taxKubun_update', (int)$shokuzaiData->getValue('taxKubun'));
        $stmt->bindStrValue('newTaxKubunBeginDate_update', $shokuzaiData->getValue('newTaxKubunBeginDate'));
        $stmt->bindIntValue('newTaxKubun_update', (int)$shokuzaiData->getValue('newTaxKubun'));
        $stmt->bindIntValue('hacchuKubun_update', (int)$shokuzaiData->getValue('hacchuKubun'));
        $stmt->bindIntValue('butsuryuKubun_update', (int)$shokuzaiData->getValue('butsuryuKubun'));
        $stmt->bindIntValue('shokuchiKubun_update', (int)$shokuzaiData->getValue('shokuchiKubun'));
        if ($shokuzaiData->getValue('shokuchiKubun') === '1') {
            $stmt->bindIntValue('soubahinKubun_update', 2);
        } else {
            $stmt->bindIntValue('soubahinKubun_update', (int)$shokuzaiData->getValue('soubahinKubun'));
        }
        $stmt->bindIntValue('futeikanTargetKubun_update', (int)$shokuzaiData->getValue('futeikanTargetKubun'));
        $stmt->bindIntValue('denpyoMeisaiInputTargetKubun_update', (int)$shokuzaiData->getValue('denpyoMeisaiInputTargetKubun'));
        $stmt->bindIntValue('attachmentFile1_update', (int)$shokuzaiData->getValue('attachmentFile1'));
        $stmt->bindIntValue('attachmentFile2_update', (int)$shokuzaiData->getValue('attachmentFile2'));
        $stmt->bindIntValue('attachmentFile3_update', (int)$shokuzaiData->getValue('attachmentFile3'));
        $stmt->bindStrValue('registerUserId_update', $updateInfo['logonUserId']);
        $stmt->bindStrValue('registerDateTime_update', $updateInfo['updateDateTime']);
        $stmt->bindStrValue('modifyUserId_update', $updateInfo['logonUserId']);
        $stmt->bindStrValue('modifyDateTime_update', $updateInfo['updateDateTime']);
        $stmt->bindStrValue('lastUpdateUserId_update', $updateInfo['logonUserId']);
        $stmt->bindStrValue('lastUpdateDateTime_update', $updateInfo['updateDateTime']);
        $stmt->bindIntValue('lastUpdateUserType_update', $updateInfo['logonUserType']);
        $stmt->bindIntValue('lastUpdateStatus_update', $updateInfo['lastUpdateStatus']);
        $stmt->bindIntValue('shokuzaiId', $shokuzaiData->getShokuzaiId());
        if ($shokuzaiData->isAutoShonin($otherMaster['食材自動承認区分']) || $shokuzaiData->isUnapprovedInsert()) {
            $stmt->bindStrValue('handlingDateStart_kigyo_update', $shokuzaiData->getValue('handlingDateStart'));
            $stmt->bindStrValue('handlingDateEnd_kigyo_update', $shokuzaiData->getValue('handlingDateEnd'));
        }
        // 企業情報(単価情報）
        if ($kigyoDataUpdateKubun !== Tmf210ShokuzaiData::KIGYO_DATA_UPDATE_KUBUN_UPDATE_NORMAL) {
            $stmt->bindStrValue('newTankaBeginDate_kigyo_update', $shokuzaiData->getValue('newTankaBeginDate'));
            $stmt->bindDecValue('honbuTanka_kigyo_update_00', $shokuzaiData->getValue('honbuTanka'));
            $stmt->bindDecValue('newHonbuTanka_kigyo_update', $shokuzaiData->getValue('newHonbuTanka'));
            $stmt->bindDecValue('tenpoTanka_kigyo_update_00', $shokuzaiData->getValue('tenpoTanka'));
            $stmt->bindDecValue('newTenpoTanka_kigyo_update', $shokuzaiData->getValue('newTenpoTanka'));
            $stmt->bindIntValue('tenpoTankaKubun_kigyo_update_00', (int)$shokuzaiData->getValue('tenpoTankaKubun'));
            $stmt->bindIntValue('newTenpoTankaKubun_kigyo_update', (int)$shokuzaiData->getValue('newTenpoTankaKubun'));
            $stmt->bindIntValue('hacchuTani_kigyo_update', (int)$shokuzaiData->getValue('hacchuTani'));
            $stmt->bindDecValue('hacchuIrisu_kigyo_update', $shokuzaiData->getValue('hacchuIrisu'));
            $stmt->bindStrValue('memo_kigyo_update', $shokuzaiData->getValue('memo'));
            $stmt->bindIntValue('tankaTani_kigyo_update', (int)$shokuzaiData->getValue('tankaTani'));
            $stmt->bindIntValue('decimalHacchu_kigyo_update', (int)$shokuzaiData->getValue('decimalHacchu'));
            $stmt->bindIntValue('taxKubun_kigyo_update_00', (int)$shokuzaiData->getValue('taxKubun'));
            $stmt->bindStrValue('newTaxKubunBeginDate_kigyo_update', $shokuzaiData->getValue('newTaxKubunBeginDate'));
            $stmt->bindIntValue('newTaxKubun_kigyo_update', (int)$shokuzaiData->getValue('newTaxKubun'));
            $stmt->bindIntValue('hacchuKubun_kigyo_update', (int)$shokuzaiData->getValue('hacchuKubun'));
            $stmt->bindIntValue('butsuryuKubun_kigyo_update', (int)$shokuzaiData->getValue('butsuryuKubun'));
            if ($shokuzaiData->getValue('shokuchiKubun') === '1') {
                $stmt->bindIntValue('soubahinKubun_kigyo_update', 2);
            } else {
                $stmt->bindIntValue('soubahinKubun_kigyo_update', (int)$shokuzaiData->getValue('soubahinKubun'));
            }
        }
        if ($useFDBKubun === '1' && $shokuzaiData->isAutoShonin($otherMaster['食材自動承認区分'])) {
            $stmt->bindStrValue('JANCode_kigyo_update', $shokuzaiData->getValue('JANCode'));
        }
        if (!$shoninAlertFlag) {
            $stmt->bindStrValue('kigyoReflectUserId', 'aspit');
            $stmt->bindStrValue('kigyoReflectDateTime', $updateInfo['updateDateTime']);
        }
        $stmt->bindStrValue('shiiresakiShokuzaiCode_compare', $shokuzaiData->getValue('shiiresakiShokuzaiCode'));
        $stmt->bindStrValue('kigyoShokuzaiCode_compare', $shokuzaiData->getValue('kigyoShokuzaiCode'));
        $stmt->bindStrValue('shiiresakiShokuzaiName_compare', $shokuzaiData->getValue('shiiresakiShokuzaiName'));
        $stmt->bindStrValue('shiiresakiShokuzaiKana_compare', $shokuzaiData->getValue('shiiresakiShokuzaiKana'));
        $stmt->bindStrValue('kikaku_compare', $shokuzaiData->getValue('kikaku'));
        $stmt->bindStrValue('kikakuKana_compare', $shokuzaiData->getValue('kikakuKana'));
        $stmt->bindStrValue('handlingDateStart_compare', $shokuzaiData->getValue('handlingDateStart'));
        $stmt->bindStrValue('handlingDateEnd_compare', $shokuzaiData->getValue('handlingDateEnd'));
        $stmt->bindIntValue('deliveryPatternCode_compare', (int)$shokuzaiData->getValue('deliveryPatternCode'));
        $stmt->bindIntValue('temperatureZone_compare', (int)$shokuzaiData->getValue('temperatureZone'));
        if ($useFDBKubun === '0') {
            $stmt->bindIntValue('itemInfoKanriKubun_compare', 0);
        } else {
            $stmt->bindIntValue('itemInfoKanriKubun_compare', (int)$shokuzaiData->getValue('itemInfoKanriKubun'));
            $stmt->bindStrValue('JANCode_compare', $shokuzaiData->getValue('JANCode'));
        }
        $stmt->bindIntValue('shokuzaiShoninRouteCode_compare', (int)$shokuzaiData->getValue('shokuzaiShoninRouteCode'));
        $stmt->bindStrValue('newTankaBeginDate_compare', $shokuzaiData->getValue('newTankaBeginDate'));
        $stmt->bindDecValue('honbuTanka_compare', $shokuzaiData->getValue('honbuTanka'));
        $stmt->bindDecValue('newHonbuTanka_compare', $shokuzaiData->getValue('newHonbuTanka'));
        $stmt->bindDecValue('tenpoTanka_compare', $shokuzaiData->getValue('tenpoTanka'));
        $stmt->bindDecValue('newTenpoTanka_compare', $shokuzaiData->getValue('newTenpoTanka'));
        $stmt->bindIntValue('tenpoTankaKubun_compare', (int)$shokuzaiData->getValue('tenpoTankaKubun'));
        $stmt->bindIntValue('newTenpoTankaKubun_compare', (int)$shokuzaiData->getValue('newTenpoTankaKubun'));
        $stmt->bindIntValue('hacchuTani_compare', (int)$shokuzaiData->getValue('hacchuTani'));
        $stmt->bindDecValue('hacchuIrisu_compare', $shokuzaiData->getValue('hacchuIrisu'));
        $stmt->bindStrValue('memo_compare', $shokuzaiData->getValue('memo'));
        $stmt->bindIntValue('tankaTani_compare', (int)$shokuzaiData->getValue('tankaTani'));
        $stmt->bindIntValue('decimalHacchu_compare', (int)$shokuzaiData->getValue('decimalHacchu'));
        $stmt->bindIntValue('taxRateKubun_compare', (int)$shokuzaiData->getValue('taxRateKubun'));
        $stmt->bindIntValue('taxKubun_compare', (int)$shokuzaiData->getValue('taxKubun'));
        $stmt->bindStrValue('newTaxKubunBeginDate_compare', $shokuzaiData->getValue('newTaxKubunBeginDate'));
        $stmt->bindIntValue('newTaxKubun_compare', (int)$shokuzaiData->getValue('newTaxKubun'));
        $stmt->bindIntValue('hacchuKubun_compare', (int)$shokuzaiData->getValue('hacchuKubun'));
        $stmt->bindIntValue('butsuryuKubun_compare', (int)$shokuzaiData->getValue('butsuryuKubun'));
        $stmt->bindIntValue('shokuchiKubun_compare', (int)$shokuzaiData->getValue('shokuchiKubun'));
        $stmt->bindIntValue('soubahinKubun_compare', (int)$shokuzaiData->getValue('soubahinKubun'));
        $stmt->bindIntValue('futeikanTargetKubun_compare', (int)$shokuzaiData->getValue('futeikanTargetKubun'));
        $stmt->bindIntValue('denpyoMeisaiInputTargetKubun_compare', (int)$shokuzaiData->getValue('denpyoMeisaiInputTargetKubun'));
        $stmt->bindIntValue('attachmentFile1_compare', (int)$shokuzaiData->getValue('attachmentFile1'));
        $stmt->bindIntValue('attachmentFile2_compare', (int)$shokuzaiData->getValue('attachmentFile2'));
        $stmt->bindIntValue('attachmentFile3_compare', (int)$shokuzaiData->getValue('attachmentFile3'));
        if (($otherMaster['業者委任ﾌﾗｸﾞ'] === '1') || ($shokuzaiData->isUnapprovedInsert())) {
            $stmt->bindStrValue('kigyoShokuzaiName_compare', $shokuzaiData->getValue('kigyoShokuzaiName'));
            $stmt->bindStrValue('kigyoShokuzaiKana_compare', $shokuzaiData->getValue('kigyoShokuzaiKana'));
            $stmt->bindIntValue('daibunruiCode_compare', (int)$shokuzaiData->getValue('daibunruiCode'));
            $stmt->bindIntValue('chubunruiCode_compare', (int)$shokuzaiData->getValue('chubunruiCode'));
        }
        if ($shokuzaiData->isAutoShonin($otherMaster['食材自動承認区分'])) {
            $stmt->bindStrValue('handlingDateStart_kigyo_compare', $shokuzaiData->getValue('handlingDateStart'));
            $stmt->bindStrValue('handlingDateEnd_kigyo_compare', $shokuzaiData->getValue('handlingDateEnd'));
        }
        if ($kigyoDataUpdateKubun !== Tmf210ShokuzaiData::KIGYO_DATA_UPDATE_KUBUN_UPDATE_NORMAL) {
            $stmt->bindStrValue('newTankaBeginDate_kigyo_compare', $shokuzaiData->getValue('newTankaBeginDate'));
            $stmt->bindDecValue('honbuTanka_kigyo_compare', $shokuzaiData->getValue('honbuTanka'));
            $stmt->bindDecValue('newHonbuTanka_kigyo_compare', $shokuzaiData->getValue('newHonbuTanka'));
            $stmt->bindDecValue('tenpoTanka_kigyo_compare', $shokuzaiData->getValue('tenpoTanka'));
            $stmt->bindDecValue('newTenpoTanka_kigyo_compare', $shokuzaiData->getValue('newTenpoTanka'));
            $stmt->bindIntValue('tenpoTankaKubun_kigyo_compare', (int)$shokuzaiData->getValue('tenpoTankaKubun'));
            $stmt->bindIntValue('newTenpoTankaKubun_kigyo_compare', (int)$shokuzaiData->getValue('newTenpoTankaKubun'));
            $stmt->bindIntValue('hacchuTani_kigyo_compare', (int)$shokuzaiData->getValue('hacchuTani'));
            $stmt->bindDecValue('hacchuIrisu_kigyo_compare', $shokuzaiData->getValue('hacchuIrisu'));
            $stmt->bindStrValue('memo_kigyo_compare', $shokuzaiData->getValue('memo'));
            $stmt->bindIntValue('tankaTani_kigyo_compare', (int)$shokuzaiData->getValue('tankaTani'));
            $stmt->bindIntValue('decimalHacchu_kigyo_compare', (int)$shokuzaiData->getValue('decimalHacchu'));
            $stmt->bindIntValue('taxKubun_kigyo_compare', (int)$shokuzaiData->getValue('taxKubun'));
            $stmt->bindStrValue('newTaxKubunBeginDate_kigyo_compare', $shokuzaiData->getValue('newTaxKubunBeginDate'));
            $stmt->bindIntValue('newTaxKubun_kigyo_compare', (int)$shokuzaiData->getValue('newTaxKubun'));
            $stmt->bindIntValue('hacchuKubun_kigyo_compare', (int)$shokuzaiData->getValue('hacchuKubun'));
            $stmt->bindIntValue('butsuryuKubun_kigyo_compare', (int)$shokuzaiData->getValue('butsuryuKubun'));
            $stmt->bindIntValue('soubahinKubun_kigyo_compare', (int)$shokuzaiData->getValue('soubahinKubun'));
        }
        if ($shokuzaiData->isTankaExist(2)) {
            $stmt->bindDecValue('honbuTanka_2', $shokuzaiData->getValue('honbuTanka_2'));
            $stmt->bindDecValue('tenpoTanka_2', $shokuzaiData->getValue('tenpoTanka_2'));
            $stmt->bindIntValue('tenpoTankaKubun_2', (int)$shokuzaiData->getValue('tenpoTankaKubun_2'));
            $stmt->bindStrValue('newTankaBeginDate_2', $shokuzaiData->getValue('newTankaBeginDate'));
            $stmt->bindDecValue('newHonbuTanka_2', $shokuzaiData->getValue('newHonbuTanka_2'));
            $stmt->bindDecValue('newTenpoTanka_2', $shokuzaiData->getValue('newTenpoTanka_2'));
            $stmt->bindIntValue('newTenpoTankaKubun_2', (int)$shokuzaiData->getValue('newTenpoTankaKubun_2'));
            $stmt->bindIntValue('hacchuTani_2', (int)$shokuzaiData->getValue('hacchuTani_2'));
            $stmt->bindDecValue('hacchuIrisu_2', $shokuzaiData->getValue('hacchuIrisu_2'));
        }
        if ($shokuzaiData->isTankaExist(3)) {
            $stmt->bindDecValue('honbuTanka_3', $shokuzaiData->getValue('honbuTanka_3'));
            $stmt->bindDecValue('tenpoTanka_3', $shokuzaiData->getValue('tenpoTanka_3'));
            $stmt->bindIntValue('tenpoTankaKubun_3', (int)$shokuzaiData->getValue('tenpoTankaKubun_3'));
            $stmt->bindStrValue('newTankaBeginDate_3', $shokuzaiData->getValue('newTankaBeginDate'));
            $stmt->bindDecValue('newHonbuTanka_3', $shokuzaiData->getValue('newHonbuTanka_3'));
            $stmt->bindDecValue('newTenpoTanka_3', $shokuzaiData->getValue('newTenpoTanka_3'));
            $stmt->bindIntValue('newTenpoTankaKubun_3', (int)$shokuzaiData->getValue('newTenpoTankaKubun_3'));
            $stmt->bindIntValue('hacchuTani_3', (int)$shokuzaiData->getValue('hacchuTani_3'));
            $stmt->bindDecValue('hacchuIrisu_3', $shokuzaiData->getValue('hacchuIrisu_3'));
        }
        if (!empty($AddedOptionalDeliveryPatternCodeArray)) {
            foreach ($AddedOptionalDeliveryPatternCodeArray as $index => $code) {
                $stmt->bindIntValue("optionalDeliveryPatternCode_1_$index", (int)$code);
            }
        }
        if ($shokuzaiData->getValue('optionalDeliveryPatternCodeList') !== '') {
            foreach ($shokuzaiData->getOptionalDeliveryPatternCodeArray() as $index => $code) {
                $stmt->bindIntValue("optionalDeliveryPatternCode_2_$index", (int)$code);
            }
        }
        if ($otherMaster['店舗毎単価使用区分'] === '1') {
            $stmt->bindStrValue('createDateTime_perTenpo', $createDateTime);
            $stmt->bindStrValue('aspitId_perTenpo', $this->getAspitID());
            $stmt->bindIntValue('kigyoCode_perTenpo', (int)$shokuzaiData->getValue('kigyoCode'));
            $stmt->bindIntValue('settingDelete_perTenpo', Tmf212Define::SETTING_DELETE);
        }
        return $stmt->executeSql();
    }

    /**
     * 登録済みデータ存在チェック
     * @param int $shokuzaiId
     * @param int $branchNumber 食材ID枝番
     * @return bool 登録件数
     * @throws AspitDatabaseException
     */
    public function selectExistGyoshaKigyoShokuzaiTanka(int $shokuzaiId, int $branchNumber): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
FROM M_業者企業食材_単価
WHERE 食材ID = :shokuzaiId
  AND 食材ID枝番 = :branchNumber
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue("shokuzaiId", $shokuzaiId);
        $stmt->bindIntValue("branchNumber", $branchNumber);
        return $stmt->selectExistData();
    }

    /**
     * M_業者企業食材_単価の登録
     * @param int                $branchNumber 食材ID枝番
     * @param Tmf210ShokuzaiData $shokuzaiData 食材データ
     * @param array              $updateInfo   更新情報
     * @return int 登録件数
     * @throws AspitDatabaseException
     * @throws AspitDatabaseArgumentException
     */
    public function insertGyoshaKigyoShokuzaiTankaMaster(int $branchNumber, Tmf210ShokuzaiData $shokuzaiData, array $updateInfo): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO M_業者企業食材_単価
(食材ID
,食材ID枝番
,規格
,規格ｶﾅ名称
,取扱開始日
,取扱終了日
,業者取扱開始日
,業者取扱終了日
,業者新単価開始日
,業者本部旧売価
,業者本部新売価
,業者店舗旧売価
,業者店舗新売価
,業者店舗旧単価適用区分
,業者店舗新単価適用区分
,業者前回新単価開始日
,新単価開始日
,本部旧売価
,本部新売価
,店舗旧売価
,店舗新売価
,店舗旧単価適用区分
,店舗新単価適用区分
,前回新単価開始日
,業者発注入数
,業者発注単位
,業者備考
,発注入数
,発注単位
,備考
,最終更新ﾕｰｻﾞID
,最終更新日付
,最終更新利用者区分
,最終更新ｽﾃｰﾀｽ)
  SELECT 食材ID
    ,:branchNumber AS 食材ID枝番
    ,規格
    ,規格ｶﾅ名称
    ,取扱開始日
    ,取扱終了日
    ,業者取扱開始日
    ,業者取扱終了日
    ,:newTankaBeginDate_shiiresaki AS 業者新単価開始日
    ,:honbuTanka_shiiresaki AS 業者本部旧売価
    ,:newHonbuTanka_shiiresaki AS 業者本部新売価
    ,:tenpoTanka_shiiresaki AS 業者店舗旧売価
    ,:newTenpoTanka_shiiresaki AS 業者店舗新売価
    ,:tenpoTankaKubun_shiiresaki AS 業者店舗旧単価適用区分
    ,:newTenpoTankaKubun_shiiresaki AS 業者店舗新単価適用区分
    ,'9999/99/99' AS 業者前回新単価開始日
    ,:newTankaBeginDate_kigyo AS 新単価開始日
    ,:honbuTanka_kigyo AS 本部旧売価
    ,:newHonbuTanka_kigyo AS 本部新売価
    ,:tenpoTanka_kigyo AS 店舗旧売価
    ,:newTenpoTanka_kigyo AS 店舗新売価
    ,:tenpoTankaKubun_kigyo AS 店舗旧単価適用区分
    ,:newTenpoTankaKubun_kigyo AS 店舗新単価適用区分
    ,'9999/99/99' AS 前回新単価開始日
    ,:hacchuIrisu_shiiresaki AS 業者発注入数
    ,:hacchuTani_shiiresaki AS 業者発注単位
    ,:memo_shiiresaki AS 業者備考
    ,:hacchuIrisu_kigyo AS 発注入数
    ,:hacchuTani_kigyo AS 発注単位
    ,:memo_kigyo AS 備考
    ,:lastUpdateUserId AS 最終更新ﾕｰｻﾞID
    ,:lastUpdateDateTime AS 最終更新日付
    ,:lastUpdateUserType AS 最終更新利用者区分
    ,:lastUpdateStatus AS 最終更新ｽﾃｰﾀｽ
  FROM M_業者企業食材
  WHERE 食材ID = :shokuzaiId
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('branchNumber', $branchNumber);
        $stmt->bindStrValue("newTankaBeginDate_shiiresaki", $shokuzaiData->getValue("newTankaBeginDate"));
        $stmt->bindDecValue("honbuTanka_shiiresaki", $shokuzaiData->getValue("honbuTanka_$branchNumber"));
        $stmt->bindDecValue("newHonbuTanka_shiiresaki", $shokuzaiData->getValue("newHonbuTanka_$branchNumber"));
        $stmt->bindDecValue("tenpoTanka_shiiresaki", $shokuzaiData->getValue("tenpoTanka_$branchNumber"));
        $stmt->bindDecValue("newTenpoTanka_shiiresaki", $shokuzaiData->getValue("newTenpoTanka_$branchNumber"));
        $stmt->bindIntValue("tenpoTankaKubun_shiiresaki", (int)$shokuzaiData->getValue("tenpoTankaKubun_$branchNumber"));
        $stmt->bindIntValue("newTenpoTankaKubun_shiiresaki", (int)$shokuzaiData->getValue("newTenpoTankaKubun_$branchNumber"));
        $stmt->bindStrValue("newTankaBeginDate_kigyo", $shokuzaiData->getValue("newTankaBeginDate"));
        $stmt->bindDecValue("honbuTanka_kigyo", $shokuzaiData->getValue("honbuTanka_$branchNumber"));
        $stmt->bindDecValue("newHonbuTanka_kigyo", $shokuzaiData->getValue("newHonbuTanka_$branchNumber"));
        $stmt->bindDecValue("tenpoTanka_kigyo", $shokuzaiData->getValue("tenpoTanka_$branchNumber"));
        $stmt->bindDecValue("newTenpoTanka_kigyo", $shokuzaiData->getValue("newTenpoTanka_$branchNumber"));
        $stmt->bindIntValue("tenpoTankaKubun_kigyo", (int)$shokuzaiData->getValue("tenpoTankaKubun_$branchNumber"));
        $stmt->bindIntValue("newTenpoTankaKubun_kigyo", (int)$shokuzaiData->getValue("newTenpoTankaKubun_$branchNumber"));
        $stmt->bindDecValue("hacchuIrisu_shiiresaki", $shokuzaiData->getValue("hacchuIrisu_$branchNumber"));
        $stmt->bindIntValue("hacchuTani_shiiresaki", (int)$shokuzaiData->getValue("hacchuTani_$branchNumber"));
        $stmt->bindStrValue("memo_shiiresaki", $shokuzaiData->getValue("memo_$branchNumber"));
        $stmt->bindDecValue("hacchuIrisu_kigyo", $shokuzaiData->getValue("hacchuIrisu_$branchNumber"));
        $stmt->bindIntValue("hacchuTani_kigyo", (int)$shokuzaiData->getValue("hacchuTani_$branchNumber"));
        $stmt->bindStrValue("memo_kigyo", $shokuzaiData->getValue("memo_$branchNumber"));
        $stmt->bindStrValue('lastUpdateUserId', $updateInfo['logonUserId']);
        $stmt->bindStrValue('lastUpdateDateTime', $updateInfo['updateDateTime']);
        $stmt->bindIntValue('lastUpdateUserType', $updateInfo['logonUserType']);
        $stmt->bindIntValue('lastUpdateStatus', $updateInfo['lastUpdateStatus']);
        $stmt->bindIntValue('shokuzaiId', $shokuzaiData->getShokuzaiId());
        return $stmt->executeSql();
    }

    /**
     * M_業者企業食材_単価の更新
     * @param int                $branchNumber 食材ID枝番
     * @param Tmf210ShokuzaiData $shokuzaiData 食材データ
     * @param array              $updateInfo   更新情報
     * @return int 更新件数
     * @throws AspitDatabaseException
     * @throws AspitDatabaseArgumentException
     */
    public function updateGyoshaKigyoShokuzaiTankaMaster(int $branchNumber, Tmf210ShokuzaiData $shokuzaiData, array $updateInfo): int
    {
        //SQL構築
        $sql = 'UPDATE M_業者企業食材_単価 ';
        $sql .= <<<PARTS
SET 規格 = M_業者企業食材.規格
   ,規格ｶﾅ名称 = M_業者企業食材.規格ｶﾅ名称
   ,取扱開始日 = M_業者企業食材.取扱開始日
   ,取扱終了日 = M_業者企業食材.取扱終了日
   ,業者取扱開始日 = M_業者企業食材.業者取扱開始日
   ,業者取扱終了日 = M_業者企業食材.業者取扱終了日
   ,業者新単価開始日 = :newTankaBeginDate_01
   ,業者本部旧売価 = :honbuTankaNormal_01
   ,業者本部新売価 = :newHonbuTanka_01
   ,業者店舗旧売価 = :tenpoTanka_01
   ,業者店舗新売価 = :newTenpoTanka_01
   ,業者店舗旧単価適用区分 = :tenpoTankaKubun_01
   ,業者店舗新単価適用区分 = :newTenpoTankaKubun_01
PARTS;
        if ($shokuzaiData->hasPrevTankaInfo()) {
            //新単価設定レイヤで単価設定した場合のみ
            $sql .= <<<PARTS
   ,業者前回新単価開始日 = M_業者企業食材_単価.業者新単価開始日
   ,業者前回本部旧売価 = M_業者企業食材_単価.業者本部旧売価
   ,業者前回本部新売価 = M_業者企業食材_単価.業者本部新売価
   ,業者前回店舗旧売価 = CASE M_業者企業食材_単価 . 業者店舗旧単価適用区分
                              WHEN 0 THEN ROUND(M_業者企業食材_単価 . 業者本部旧売価 + M_業者企業食材_単価 . 業者本部旧売価 * M_業者企業食材_単価 . 業者店舗旧売価 / 100, 2)
                              WHEN 1 THEN M_業者企業食材_単価 . 業者本部旧売価 + M_業者企業食材_単価 . 業者店舗旧売価
                              ELSE        M_業者企業食材_単価 . 業者店舗旧売価
                         END
   ,業者前回店舗新売価 = CASE M_業者企業食材_単価 . 業者店舗新単価適用区分
                              WHEN 0 THEN ROUND(M_業者企業食材_単価 . 業者本部新売価 + M_業者企業食材_単価 . 業者本部新売価 * M_業者企業食材_単価 . 業者店舗新売価 / 100, 2)
                              WHEN 1 THEN M_業者企業食材_単価 . 業者本部新売価 + M_業者企業食材_単価 . 業者店舗新売価
                              ELSE        M_業者企業食材_単価 . 業者店舗新売価
                         END
PARTS;
        }
        $sql .= <<<PARTS
   ,新単価開始日 = :newTankaBeginDate_02
   ,本部旧売価 = :honbuTankaNormal_02
   ,本部新売価 = :newHonbuTanka_02
   ,店舗旧売価 = :tenpoTanka_02
   ,店舗新売価 = :newTenpoTanka_02
   ,店舗旧単価適用区分 = :tenpoTankaKubun_02
   ,店舗新単価適用区分 = :newTenpoTankaKubun_02
PARTS;
        if ($shokuzaiData->hasPrevTankaInfo() && $shokuzaiData->getValue("kigyoDataUpdateKubun") !== Tmf210ShokuzaiData::KIGYO_DATA_UPDATE_KUBUN_UPDATE_NORMAL) {
            //新単価設定レイヤで単価設定した かつ 企業項目が更新対象である場合のみ
            $sql .= <<<PARTS
   ,前回新単価開始日 = M_業者企業食材_単価.新単価開始日
   ,前回本部旧売価 = M_業者企業食材_単価.本部旧売価
   ,前回本部新売価 = M_業者企業食材_単価.本部新売価
   ,前回店舗旧売価 = CASE M_業者企業食材_単価.店舗旧単価適用区分
                          WHEN 0 THEN ROUND(M_業者企業食材_単価.本部旧売価 + M_業者企業食材_単価.本部旧売価 * M_業者企業食材_単価.店舗旧売価 / 100, 2)
                          WHEN 1 THEN M_業者企業食材_単価.本部旧売価 + M_業者企業食材_単価.店舗旧売価
                          ELSE        M_業者企業食材_単価.店舗旧売価
                     END
   ,前回店舗新売価 = CASE M_業者企業食材_単価.店舗新単価適用区分
                          WHEN 0 THEN ROUND(M_業者企業食材_単価.本部新売価 + M_業者企業食材_単価.本部新売価 * M_業者企業食材_単価.店舗新売価 / 100, 2)
                          WHEN 1 THEN M_業者企業食材_単価.本部新売価 + M_業者企業食材_単価.店舗新売価
                          ELSE        M_業者企業食材_単価.店舗新売価
                     END
PARTS;
        }
        $sql .= <<<PARTS
   ,業者発注入数 = :hacchuIrisu_01
   ,業者発注単位 = :hacchuTani_01
   ,業者備考 = :memo_01
   ,発注入数 = :hacchuIrisu_02
   ,発注単位 = :hacchuTani_02
   ,備考 = :memo_02
   ,最終更新ﾕｰｻﾞID = :lastUpdateUserId
   ,最終更新日付 = :lastUpdateDateTime
   ,最終更新利用者区分 = :lastUpdateUserType
   ,最終更新ｽﾃｰﾀｽ = :lastUpdateStatus
FROM M_業者企業食材
WHERE M_業者企業食材_単価.食材ID = :shokuzaiId
  AND M_業者企業食材_単価.食材ID枝番 = :branchNumber
  AND M_業者企業食材.食材ID = M_業者企業食材_単価.食材ID
PARTS;

        // 企業情報(単価情報）
        if ($shokuzaiData->getValue("kigyoDataUpdateKubun") === Tmf210ShokuzaiData::KIGYO_DATA_UPDATE_KUBUN_UPDATE_NORMAL) {
            $search = ',新単価開始日 = :newTankaBeginDate_02';
            $sql = str_replace($search, '', $sql);
            $search = ',本部旧売価 = :honbuTankaNormal_02';
            $sql = str_replace($search, '', $sql);
            $search = ',本部新売価 = :newHonbuTanka_02';
            $sql = str_replace($search, '', $sql);
            $search = ',店舗旧売価 = :tenpoTanka_02';
            $sql = str_replace($search, '', $sql);
            $search = ',店舗新売価 = :newTenpoTanka_02';
            $sql = str_replace($search, '', $sql);
            $search = ',店舗旧単価適用区分 = :tenpoTankaKubun_02';
            $sql = str_replace($search, '', $sql);
            $search = ',店舗新単価適用区分 = :newTenpoTankaKubun_02';
            $sql = str_replace($search, '', $sql);
            $search = ',発注入数 = :hacchuIrisu_02';
            $sql = str_replace($search, '', $sql);
            $search = ',発注単位 = :hacchuTani_02';
            $sql = str_replace($search, '', $sql);
            $search = ',備考 = :memo_02';
            $sql = str_replace($search, '', $sql);
        }

        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue("newTankaBeginDate_01", $shokuzaiData->getValue("newTankaBeginDate"));
        $stmt->bindDecValue("honbuTankaNormal_01", $shokuzaiData->getValue("honbuTanka_$branchNumber"));
        $stmt->bindDecValue("newHonbuTanka_01", $shokuzaiData->getValue("newHonbuTanka_$branchNumber"));
        $stmt->bindDecValue("tenpoTanka_01", $shokuzaiData->getValue("tenpoTanka_$branchNumber"));
        $stmt->bindDecValue("newTenpoTanka_01", $shokuzaiData->getValue("newTenpoTanka_$branchNumber"));
        $stmt->bindIntValue("tenpoTankaKubun_01", (int)$shokuzaiData->getValue("tenpoTankaKubun_$branchNumber"));
        $stmt->bindIntValue("newTenpoTankaKubun_01", (int)$shokuzaiData->getValue("newTenpoTankaKubun_$branchNumber"));
        $stmt->bindDecValue("hacchuIrisu_01", $shokuzaiData->getValue("hacchuIrisu_$branchNumber"));
        $stmt->bindIntValue("hacchuTani_01", $shokuzaiData->getValue("hacchuTani_$branchNumber"));
        $stmt->bindStrValue("memo_01", $shokuzaiData->getValue("memo_$branchNumber"));
        if ($shokuzaiData->getValue("kigyoDataUpdateKubun") !== Tmf210ShokuzaiData::KIGYO_DATA_UPDATE_KUBUN_UPDATE_NORMAL) {
            $stmt->bindStrValue("newTankaBeginDate_02", $shokuzaiData->getValue("newTankaBeginDate"));
            $stmt->bindDecValue("honbuTankaNormal_02", $shokuzaiData->getValue("honbuTanka_$branchNumber"));
            $stmt->bindDecValue("newHonbuTanka_02", $shokuzaiData->getValue("newHonbuTanka_$branchNumber"));
            $stmt->bindDecValue("tenpoTanka_02", $shokuzaiData->getValue("tenpoTanka_$branchNumber"));
            $stmt->bindDecValue("newTenpoTanka_02", $shokuzaiData->getValue("newTenpoTanka_$branchNumber"));
            $stmt->bindIntValue("tenpoTankaKubun_02", $shokuzaiData->getValue("tenpoTankaKubun_$branchNumber"));
            $stmt->bindIntValue("newTenpoTankaKubun_02", $shokuzaiData->getValue("newTenpoTankaKubun_$branchNumber"));
            $stmt->bindDecValue("hacchuIrisu_02", $shokuzaiData->getValue("hacchuIrisu_$branchNumber"));
            $stmt->bindIntValue("hacchuTani_02", $shokuzaiData->getValue("hacchuTani_$branchNumber"));
            $stmt->bindStrValue("memo_02", $shokuzaiData->getValue("memo_$branchNumber"));
        }
        $stmt->bindStrValue('lastUpdateUserId', $updateInfo['logonUserId']);
        $stmt->bindStrValue('lastUpdateDateTime', $updateInfo['updateDateTime']);
        $stmt->bindIntValue('lastUpdateUserType', $updateInfo['logonUserType']);
        $stmt->bindIntValue('lastUpdateStatus', $updateInfo['lastUpdateStatus']);
        $stmt->bindIntValue('shokuzaiId', $shokuzaiData->getShokuzaiId());
        $stmt->bindIntValue('branchNumber', $branchNumber);
        return $stmt->executeSql();
    }

    /**
     * M_仕入先追加配送パターンの登録
     * @param Tmf210ShokuzaiData $shokuzaiData        食材データ
     * @param string             $gyoshaCode          業者コード
     * @param int                $deliveryPatternCode 追加配送パターンコード
     * @param array              $updateInfo          更新情報
     * @return int 登録件数
     * @throws AspitDatabaseException
     * @throws AspitDatabaseArgumentException
     */
    public function insertOptionalShiiresakiDeliveryPattern(Tmf210ShokuzaiData $shokuzaiData, string $gyoshaCode, int $deliveryPatternCode, array $updateInfo): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO M_仕入先追加配送ﾊﾟﾀｰﾝ
(食材ID
,配送ﾊﾟﾀｰﾝCD
,仕入先CD
,業者食材CD
,企業CD
,企業食材CD
,ﾕｰｻﾞID
,更新日付
) VALUES (
  :shokuzaiId
 ,:deliveryPatternCode
 ,:shiiresakiCode
 ,:shiiresakiShokuzaiCode
 ,:kigyoCode
 ,:kigyoShokuzaiCode
 ,:UserId
 ,:updateDateTime)
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shokuzaiId', $shokuzaiData->getShokuzaiId());
        $stmt->bindIntValue('deliveryPatternCode', $deliveryPatternCode);
        $stmt->bindIntValue('shiiresakiCode', (int)$gyoshaCode);
        $stmt->bindStrValue('shiiresakiShokuzaiCode', $shokuzaiData->getValue('shiiresakiShokuzaiCode'));
        $stmt->bindIntValue('kigyoCode', (int)$shokuzaiData->getValue('kigyoCode'));
        $stmt->bindStrValue('kigyoShokuzaiCode', $shokuzaiData->getValue('kigyoShokuzaiCode'));
        $stmt->bindStrValue('UserId', $updateInfo['logonUserId']);
        $stmt->bindStrValue('updateDateTime', $updateInfo['updateDateTime']);
        return $stmt->executeSql();
    }

    /**
     * M_企業食材の登録
     * @param Tmf210ShokuzaiData $shokuzaiData 食材データ
     * @param array              $updateInfo   更新情報
     * @return int 登録件数
     * @throws AspitDatabaseException
     * @throws AspitDatabaseArgumentException
     */
    public function insertKigyoShokuzai(Tmf210ShokuzaiData $shokuzaiData, array $updateInfo): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO M_企業食材
(企業CD
,企業食材CD
,企業食材名称
,企業食材ｶﾅ名称
,半製品区分
,新仕入先開始日
,旧食材ID
,新食材ID
,大分類CD
,中分類CD
,配送区分
,配送部門CD
,調理単位CD
,調理倍率
,廃棄率
,仕入区分
,経費区分
,棚番CD
,本部在庫単位
,本部発注単位
,本部入数
,新振替単価開始日
,振替単価適用区分
,振替単価
,新振替単価適用区分
,新振替単価
,半製品原価
,本部配送ﾊﾟﾀｰﾝCD
,商品区分
,自社管理項目
,ロス管理対象区分
,新半製品開始日
,新半製品原価
,食材親CD
,ﾕｰｻﾞID
,更新日付
,最終更新ﾕｰｻﾞID
,最終更新日付
,最終更新利用者区分
,最終更新ｽﾃｰﾀｽ
) VALUES (
  :kigyoCode
 ,:kigyoShokuzaiCode
 ,:kigyoShokuzaiName
 ,:kigyoShokuzaiKana
 ,0
 ,'9999/99/99'
 ,:shokuzaiId
 ,'0'
 ,:daibunruiCode
 ,:chubunruiCode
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
 ,:UserId
 ,:updateDateTime
 ,:lastUpdateUserId
 ,:lastUpdateDateTime
 ,:lastUpdateUserType
 ,:lastUpdateStatus)
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', (int)$shokuzaiData->getValue('kigyoCode'));
        $stmt->bindStrValue('kigyoShokuzaiCode', $shokuzaiData->getValue('kigyoShokuzaiCode'));
        $stmt->bindStrValue('kigyoShokuzaiName', $shokuzaiData->getValue('kigyoShokuzaiName'));
        $stmt->bindStrValue('kigyoShokuzaiKana', $shokuzaiData->getValue('kigyoShokuzaiKana'));
        $stmt->bindIntValue('shokuzaiId', $shokuzaiData->getShokuzaiId());
        $stmt->bindIntValue('daibunruiCode', (int)$shokuzaiData->getValue('daibunruiCode'));
        $stmt->bindIntValue('chubunruiCode', (int)$shokuzaiData->getValue('chubunruiCode'));
        $stmt->bindStrValue('UserId', $updateInfo['logonUserId']);
        $stmt->bindStrValue('updateDateTime', $updateInfo['updateDateTime']);
        $stmt->bindStrValue('lastUpdateUserId', $updateInfo['logonUserId']);
        $stmt->bindStrValue('lastUpdateDateTime', $updateInfo['updateDateTime']);
        $stmt->bindIntValue('lastUpdateUserType', (int)$updateInfo['logonUserType']);
        $stmt->bindIntValue('lastUpdateStatus', (int)$updateInfo['lastUpdateStatus']);
        return $stmt->executeSql();
    }

    /**
     * M_企業食材の更新（承認済みの状態）
     * @param Tmf210ShokuzaiData $shokuzaiData 食材データ
     * @param array              $updateInfo   更新情報
     * @return int 更新件数
     * @throws AspitDatabaseException
     * @throws AspitDatabaseArgumentException
     */
    public function updateKigyoShokuzaiApproved(Tmf210ShokuzaiData $shokuzaiData, array $updateInfo): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE M_企業食材
SET 企業食材名称 = :kigyoShokuzaiName
   ,企業食材ｶﾅ名称 = :kigyoShokuzaiKana
   ,大分類CD = :daibunruiCode
   ,中分類CD = :chubunruiCode
   ,ﾕｰｻﾞID = :UserId
   ,更新日付 = :updateDateTime
   ,最終更新ﾕｰｻﾞID = :lastUpdateUserId
   ,最終更新日付 = :lastUpdateDateTime
   ,最終更新利用者区分 = :lastUpdateUserType
   ,最終更新ｽﾃｰﾀｽ = :lastUpdateStatus
WHERE 企業CD = :kigyoCode
  AND 企業食材CD = :kigyoShokuzaiCode
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoShokuzaiName', $shokuzaiData->getValue('kigyoShokuzaiName'));
        $stmt->bindStrValue('kigyoShokuzaiKana', $shokuzaiData->getValue('kigyoShokuzaiKana'));
        $stmt->bindIntValue('daibunruiCode', (int)$shokuzaiData->getValue('daibunruiCode'));
        $stmt->bindIntValue('chubunruiCode', (int)$shokuzaiData->getValue('chubunruiCode'));
        $stmt->bindStrValue('UserId', $updateInfo['logonUserId']);
        $stmt->bindStrValue('updateDateTime', $updateInfo['updateDateTime']);
        $stmt->bindStrValue('lastUpdateUserId', $updateInfo['logonUserId']);
        $stmt->bindStrValue('lastUpdateDateTime', $updateInfo['updateDateTime']);
        $stmt->bindIntValue('lastUpdateUserType', (int)$updateInfo['logonUserType']);
        $stmt->bindIntValue('lastUpdateStatus', $updateInfo['lastUpdateStatus']);
        $stmt->bindIntValue('kigyoCode', (int)$shokuzaiData->getValue('kigyoCode'));
        $stmt->bindStrValue('kigyoShokuzaiCode', $shokuzaiData->getValue('kigyoShokuzaiCode'));
        return $stmt->executeSql();
    }

    /**
     * M_企業食材の更新（切替済みの状態）
     * @param Tmf210ShokuzaiData $shokuzaiData 食材データ
     * @param array              $updateInfo   更新情報
     * @return int 更新件数
     * @throws AspitDatabaseException
     * @throws AspitDatabaseArgumentException
     */
    public function updateKigyoShokuzaiSwitched(Tmf210ShokuzaiData $shokuzaiData, array $updateInfo): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE M_企業食材
SET 新仕入先開始日 = :handlingDateStart
   ,旧食材ID = CASE WHEN 新食材ID=0 THEN 旧食材ID ELSE 新食材ID END
   ,新食材ID = :shokuzaiId
   ,ﾕｰｻﾞID = :UserId
   ,更新日付 = :updateDateTime
   ,最終更新ﾕｰｻﾞID = :lastUpdateUserId
   ,最終更新日付 = :lastUpdateDateTime
   ,最終更新利用者区分 = :lastUpdateUserType
   ,最終更新ｽﾃｰﾀｽ = :lastUpdateStatus
WHERE 企業CD = :kigyoCode
  AND 企業食材CD = :kigyoShokuzaiCode
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('handlingDateStart', $shokuzaiData->getValue('handlingDateStart'));
        $stmt->bindIntValue('shokuzaiId', $shokuzaiData->getShokuzaiId());
        $stmt->bindStrValue('UserId', $updateInfo['logonUserId']);
        $stmt->bindStrValue('updateDateTime', $updateInfo['updateDateTime']);
        $stmt->bindStrValue('lastUpdateUserId', $updateInfo['logonUserId']);
        $stmt->bindStrValue('lastUpdateDateTime', $updateInfo['updateDateTime']);
        $stmt->bindIntValue('lastUpdateUserType', $updateInfo['logonUserType']);
        $stmt->bindIntValue('lastUpdateStatus', $updateInfo['lastUpdateStatus']);
        $stmt->bindIntValue('kigyoCode', (int)$shokuzaiData->getValue('kigyoCode'));
        $stmt->bindStrValue('kigyoShokuzaiCode', $shokuzaiData->getValue('kigyoShokuzaiCode'));
        return $stmt->executeSql();
    }

    /**
     * M_業者企業食材_店舗毎の登録
     * @param Tmf210ShokuzaiData $shokuzaiData    食材データ
     * @param array              $otherMaster     その他マスタ
     * @param string             $createDateTime  ワークテーブル作成日時
     * @param array              $updateInfo      更新情報
     * @param bool               $shoninAlertFlag 承認通知フラグ
     * @return int 更新件数
     * @throws AspitDatabaseException
     * @throws AspitDatabaseArgumentException
     */
    public function insertGyoshaKigyoShokuzaiPerTenpo(Tmf210ShokuzaiData $shokuzaiData, array $otherMaster, string $createDateTime, array $updateInfo, bool $shoninAlertFlag): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO M_業者企業食材_店舗毎
(食材ID
,店舗CD
,業者適用開始日
,業者適用終了日
,業者新単価開始日
,業者本部旧売価
,業者本部新売価
,業者店舗旧売価
,業者店舗新売価
,業者店舗旧単価適用区分
,業者店舗新単価適用区分
,業者前回新単価開始日
,前回新単価開始日
,登録ﾕｰｻﾞID
,登録日付

,適用開始日
,適用終了日
,新単価開始日
,本部旧売価
,本部新売価
,店舗旧売価
,店舗新売価
,店舗旧単価適用区分
,店舗新単価適用区分
,企業反映ﾕｰｻﾞID
,企業反映日付
)
SELECT
 :shokuzaiId AS 食材ID
,店舗CD
,適用開始日 AS 業者適用開始日
,適用終了日 AS 業者適用終了日
,新単価開始日 AS 業者新単価開始日
,本部旧売価 AS 業者本部旧売価
,本部新売価 AS 業者本部新売価
,店舗旧売価 AS 業者店舗旧売価
,店舗新売価 AS 業者店舗新売価
,店舗旧単価適用区分 AS 業者店舗旧単価適用区分
,店舗新単価適用区分 AS 業者店舗新単価適用区分
,'9999/99/99' AS 業者前回新単価開始日
,'9999/99/99' AS 前回新単価開始日
,:registerUserId AS 登録ﾕｰｻﾞID
,:registerDateTime AS 登録日付

,適用開始日 AS 企業適用開始日
,適用終了日 AS 企業適用終了日
,新単価開始日 AS 企業新単価開始日
,本部旧売価 AS 企業本部旧売価
,本部新売価 AS 企業本部新売価
,店舗旧売価 AS 企業店舗旧売価
,店舗新売価 AS 企業店舗新売価
,店舗旧単価適用区分 AS 企業店舗旧単価適用区分
,店舗新単価適用区分 AS 企業店舗新単価適用区分
,:kigyoReflectUserId AS 企業反映ﾕｰｻﾞID
,:kigyoReflectDateTime AS 企業反映日付
FROM WM_業者企業食材_店舗毎_対象店舗 WITH(NOLOCK)
WHERE 作成日時 = :createDateTime
AND AspitID = :aspitId
AND 企業CD = :kigyoCode
SQL;
        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addIntValue('shokuzaiId', $shokuzaiData->getShokuzaiId());
        $parameterInfoList->addStrValue('registerUserId', $updateInfo['logonUserId']);
        $parameterInfoList->addStrValue('registerDateTime', $updateInfo['updateDateTime']);
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());
        $parameterInfoList->addIntValue('kigyoCode', (int)$shokuzaiData->getValue('kigyoCode'));

        //自動承認しない場合、企業情報は登録対象外とする
        if (!$shokuzaiData->isAutoShonin($otherMaster['食材自動承認区分'])) {
            //企業情報が登録対象外でも初期値以外を設定する項目
            // ・新単価開始日：'9999/99/99'
            $search = <<<PARTS
,適用開始日
,適用終了日
,新単価開始日
,本部旧売価
,本部新売価
,店舗旧売価
,店舗新売価
,店舗旧単価適用区分
,店舗新単価適用区分
PARTS;
            $replace = <<<PARTS
,新単価開始日
PARTS;
            $sql = str_replace($search, $replace, $sql);
            $search = <<<PARTS
,適用開始日 AS 企業適用開始日
,適用終了日 AS 企業適用終了日
,新単価開始日 AS 企業新単価開始日
,本部旧売価 AS 企業本部旧売価
,本部新売価 AS 企業本部新売価
,店舗旧売価 AS 企業店舗旧売価
,店舗新売価 AS 企業店舗新売価
,店舗旧単価適用区分 AS 企業店舗旧単価適用区分
,店舗新単価適用区分 AS 企業店舗新単価適用区分
PARTS;
            $replace = <<<PARTS
,'9999/99/99' AS 企業新単価開始日
PARTS;
            $sql = str_replace($search, $replace, $sql);
        }

        //承認通知する（自動承認でない）場合は登録対象から企業反映ﾕｰｻﾞID、企業反映日付を除外
        // ※M_業者企業食材の登録処理と同様
        if ($shoninAlertFlag) {
            $search = <<<PARTS
,企業反映ﾕｰｻﾞID
,企業反映日付
PARTS;
            $sql = str_replace($search, '', $sql);
            $search = <<<PARTS
,:kigyoReflectUserId AS 企業反映ﾕｰｻﾞID
,:kigyoReflectDateTime AS 企業反映日付
PARTS;
            $sql = str_replace($search, '', $sql);
        } else {
            $parameterInfoList->addStrValue('kigyoReflectUserId', 'aspit');
            $parameterInfoList->addStrValue('kigyoReflectDateTime', $updateInfo['updateDateTime']);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        return $stmt->executeSql();
    }

    /**
     * M_業者企業食材_店舗毎のマージ
     *
     * 店舗毎単価設定画面での操作により、登録・更新・削除を実行する。
     *  - 登録：店舗毎単価を追加した場合
     *  - 更新：店舗毎単価を変更した場合
     *  - 削除：店舗毎単価をキャンセルした場合
     *
     * @param Tmf210ShokuzaiData $shokuzaiData    食材データ
     * @param array              $otherMaster     その他マスタ
     * @param string             $createDateTime  ワークテーブル作成日時
     * @param array              $updateInfo      更新情報
     * @param bool               $shoninAlertFlag 承認通知フラグ
     * @return int 更新件数
     * @throws AspitDatabaseException
     * @throws AspitDatabaseArgumentException
     */
    public function mergeGyoshaKigyoShokuzaiPerTenpo(Tmf210ShokuzaiData $shokuzaiData, array $otherMaster, string $createDateTime, array $updateInfo, bool $shoninAlertFlag): int
    {
        //定数を展開する
        $def = function ($s) {
            return $s;
        };

        $count = 0;
        //---------------------------------------------------------
        // 削除
        //  ・WM_業者企業食材_店舗毎_対象店舗.設定区分＝削除
        //---------------------------------------------------------
        $sql = <<<SQL
DELETE FROM M_業者企業食材_店舗毎
WHERE 食材ID = :shokuzaiId
AND EXISTS(
    SELECT *
    FROM WM_業者企業食材_店舗毎_対象店舗 WITH(NOLOCK)
    WHERE 作成日時 = :createDateTime
    AND AspitID = :aspitId
    AND 企業CD = :kigyoCode
    AND 設定区分 = {$def(Tmf212Define::SETTING_DELETE)}
    AND WM_業者企業食材_店舗毎_対象店舗.食材ID = M_業者企業食材_店舗毎.食材ID
    AND WM_業者企業食材_店舗毎_対象店舗.店舗CD = M_業者企業食材_店舗毎.店舗CD
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shokuzaiId', $shokuzaiData->getShokuzaiId());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', (int)$shokuzaiData->getValue('kigyoCode'));
        //SQL実行
        $count += $stmt->executeSql();

        //---------------------------------------------------------
        // 更新
        //  ・WM_業者企業食材_店舗毎_対象店舗.設定区分＝設定有り、削除可能
        //  ・M_業者企業食材_店舗毎が存在する
        //  ・変更があるレコードのみ
        //---------------------------------------------------------
        $sql = <<<SQL
UPDATE M_業者企業食材_店舗毎 SET
 業者適用開始日 = WM_業者企業食材_店舗毎_対象店舗.適用開始日
,業者適用終了日 = WM_業者企業食材_店舗毎_対象店舗.適用終了日
,業者新単価開始日 = WM_業者企業食材_店舗毎_対象店舗.新単価開始日
,業者本部旧売価 = WM_業者企業食材_店舗毎_対象店舗.本部旧売価
,業者本部新売価 = WM_業者企業食材_店舗毎_対象店舗.本部新売価
,業者店舗旧売価 = WM_業者企業食材_店舗毎_対象店舗.店舗旧売価
,業者店舗新売価 = WM_業者企業食材_店舗毎_対象店舗.店舗新売価
,業者店舗旧単価適用区分 = WM_業者企業食材_店舗毎_対象店舗.店舗旧単価適用区分
,業者店舗新単価適用区分 = WM_業者企業食材_店舗毎_対象店舗.店舗新単価適用区分
,業者前回新単価開始日 = M_業者企業食材_店舗毎.業者新単価開始日
,業者前回本部旧売価 = M_業者企業食材_店舗毎.業者本部旧売価
,業者前回本部新売価 = M_業者企業食材_店舗毎.業者本部新売価
,業者前回店舗旧売価 = CASE M_業者企業食材_店舗毎.業者店舗旧単価適用区分
                    WHEN 0 THEN ROUND(M_業者企業食材_店舗毎.業者本部旧売価 + M_業者企業食材_店舗毎.業者本部旧売価 * M_業者企業食材_店舗毎.業者店舗旧売価 / 100, 2)
                    WHEN 1 THEN M_業者企業食材_店舗毎.業者本部旧売価 + M_業者企業食材_店舗毎.業者店舗旧売価
                    ELSE M_業者企業食材_店舗毎.業者店舗旧売価 END
,業者前回店舗新売価 = CASE M_業者企業食材_店舗毎.業者店舗新単価適用区分
                    WHEN 0 THEN ROUND(M_業者企業食材_店舗毎.業者本部新売価 + M_業者企業食材_店舗毎.業者本部新売価 * M_業者企業食材_店舗毎.業者店舗新売価 / 100, 2)
                    WHEN 1 THEN M_業者企業食材_店舗毎.業者本部新売価 + M_業者企業食材_店舗毎.業者店舗新売価
                    ELSE M_業者企業食材_店舗毎.業者店舗新売価 END
,適用開始日 = WM_業者企業食材_店舗毎_対象店舗.適用開始日
,適用終了日 = WM_業者企業食材_店舗毎_対象店舗.適用終了日
,新単価開始日 = WM_業者企業食材_店舗毎_対象店舗.新単価開始日
,本部旧売価 = WM_業者企業食材_店舗毎_対象店舗.本部旧売価
,本部新売価 = WM_業者企業食材_店舗毎_対象店舗.本部新売価
,店舗旧売価 = WM_業者企業食材_店舗毎_対象店舗.店舗旧売価
,店舗新売価 = WM_業者企業食材_店舗毎_対象店舗.店舗新売価
,店舗旧単価適用区分 = WM_業者企業食材_店舗毎_対象店舗.店舗旧単価適用区分
,店舗新単価適用区分 = WM_業者企業食材_店舗毎_対象店舗.店舗新単価適用区分
,前回新単価開始日 = M_業者企業食材_店舗毎.新単価開始日
,前回本部旧売価 = M_業者企業食材_店舗毎.本部旧売価
,前回本部新売価 = M_業者企業食材_店舗毎.本部新売価
,前回店舗旧売価 = CASE M_業者企業食材_店舗毎.店舗旧単価適用区分
                WHEN 0 THEN ROUND(M_業者企業食材_店舗毎.本部旧売価 + M_業者企業食材_店舗毎.本部旧売価 * M_業者企業食材_店舗毎.店舗旧売価 / 100, 2)
                WHEN 1 THEN M_業者企業食材_店舗毎.本部旧売価 + M_業者企業食材_店舗毎.店舗旧売価
                ELSE M_業者企業食材_店舗毎.店舗旧売価 END
,前回店舗新売価 = CASE M_業者企業食材_店舗毎.店舗新単価適用区分
                WHEN 0 THEN ROUND(M_業者企業食材_店舗毎.本部新売価 + M_業者企業食材_店舗毎.本部新売価 * M_業者企業食材_店舗毎.店舗新売価 / 100, 2)
                WHEN 1 THEN M_業者企業食材_店舗毎.本部新売価 + M_業者企業食材_店舗毎.店舗新売価
                ELSE M_業者企業食材_店舗毎.店舗新売価 END
,登録ﾕｰｻﾞID = CASE WHEN 登録ﾕｰｻﾞID IS NULL THEN :registerUserId ELSE 登録ﾕｰｻﾞID END
,登録日付 = CASE WHEN 登録日付 IS NULL THEN :registerDateTime ELSE 登録日付 END
,修正ﾕｰｻﾞID = CASE WHEN 登録ﾕｰｻﾞID IS NULL AND 修正日付 IS NULL THEN 修正ﾕｰｻﾞID ELSE :modifyUserId END
,修正日付 = CASE WHEN 登録日付 IS NULL AND 修正日付 IS NULL THEN 修正日付 ELSE :modifyDateTime END
,企業反映ﾕｰｻﾞID = :kigyoReflectUserId
,企業反映日付 = :kigyoReflectDateTime
FROM WM_業者企業食材_店舗毎_対象店舗
WHERE WM_業者企業食材_店舗毎_対象店舗.作成日時 = :createDateTime
AND WM_業者企業食材_店舗毎_対象店舗.AspitID = :aspitId
AND WM_業者企業食材_店舗毎_対象店舗.企業CD = :kigyoCode
AND WM_業者企業食材_店舗毎_対象店舗.設定区分 IN (
    {$def(Tmf212Define::SETTING_EXISTS)}
   ,{$def(Tmf212Define::SETTING_DELETABLE)}
)
AND WM_業者企業食材_店舗毎_対象店舗.食材ID = M_業者企業食材_店舗毎.食材ID
AND WM_業者企業食材_店舗毎_対象店舗.店舗CD = M_業者企業食材_店舗毎.店舗CD
AND (WM_業者企業食材_店舗毎_対象店舗.適用開始日 <> M_業者企業食材_店舗毎.業者適用開始日
 OR WM_業者企業食材_店舗毎_対象店舗.適用終了日 <> M_業者企業食材_店舗毎.業者適用終了日
 OR WM_業者企業食材_店舗毎_対象店舗.新単価開始日 <> M_業者企業食材_店舗毎.業者新単価開始日
 OR WM_業者企業食材_店舗毎_対象店舗.本部旧売価 <> M_業者企業食材_店舗毎.業者本部旧売価
 OR WM_業者企業食材_店舗毎_対象店舗.本部新売価 <> M_業者企業食材_店舗毎.業者本部新売価
 OR WM_業者企業食材_店舗毎_対象店舗.店舗旧売価 <> M_業者企業食材_店舗毎.業者店舗旧売価
 OR WM_業者企業食材_店舗毎_対象店舗.店舗新売価 <> M_業者企業食材_店舗毎.業者店舗新売価
 OR WM_業者企業食材_店舗毎_対象店舗.店舗旧単価適用区分 <> M_業者企業食材_店舗毎.業者店舗旧単価適用区分
 OR WM_業者企業食材_店舗毎_対象店舗.店舗新単価適用区分 <> M_業者企業食材_店舗毎.業者店舗新単価適用区分
 OR WM_業者企業食材_店舗毎_対象店舗.適用開始日 <> M_業者企業食材_店舗毎.適用開始日
 OR WM_業者企業食材_店舗毎_対象店舗.適用終了日 <> M_業者企業食材_店舗毎.適用終了日
 OR WM_業者企業食材_店舗毎_対象店舗.新単価開始日 <> M_業者企業食材_店舗毎.新単価開始日
 OR WM_業者企業食材_店舗毎_対象店舗.本部旧売価 <> M_業者企業食材_店舗毎.本部旧売価
 OR WM_業者企業食材_店舗毎_対象店舗.本部新売価 <> M_業者企業食材_店舗毎.本部新売価
 OR WM_業者企業食材_店舗毎_対象店舗.店舗旧売価 <> M_業者企業食材_店舗毎.店舗旧売価
 OR WM_業者企業食材_店舗毎_対象店舗.店舗新売価 <> M_業者企業食材_店舗毎.店舗新売価
 OR WM_業者企業食材_店舗毎_対象店舗.店舗旧単価適用区分 <> M_業者企業食材_店舗毎.店舗旧単価適用区分
 OR WM_業者企業食材_店舗毎_対象店舗.店舗新単価適用区分 <> M_業者企業食材_店舗毎.店舗新単価適用区分
)
SQL;
        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('registerUserId', $updateInfo['logonUserId']);
        $parameterInfoList->addStrValue('registerDateTime', $updateInfo['updateDateTime']);
        $parameterInfoList->addStrValue('modifyUserId', $updateInfo['logonUserId']);
        $parameterInfoList->addStrValue('modifyDateTime', $updateInfo['updateDateTime']);
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());
        $parameterInfoList->addIntValue('kigyoCode', (int)$shokuzaiData->getValue('kigyoCode'));

        // 企業情報（単価情報以外）
        if (!$shokuzaiData->isAutoShonin($otherMaster['食材自動承認区分'])) {
            $search = <<<PARTS
,適用開始日 = WM_業者企業食材_店舗毎_対象店舗.適用開始日
,適用終了日 = WM_業者企業食材_店舗毎_対象店舗.適用終了日
PARTS;
            $sql = str_replace($search, '', $sql);
            $search = <<<PARTS
 OR WM_業者企業食材_店舗毎_対象店舗.適用開始日 <> M_業者企業食材_店舗毎.適用開始日
 OR WM_業者企業食材_店舗毎_対象店舗.適用終了日 <> M_業者企業食材_店舗毎.適用終了日
PARTS;
            $sql = str_replace($search, '', $sql);
        }

        // 企業情報(単価情報）
        if ($shokuzaiData->getValue("kigyoDataUpdateKubun") === Tmf210ShokuzaiData::KIGYO_DATA_UPDATE_KUBUN_UPDATE_NORMAL) {
            $search = <<<PARTS
,新単価開始日 = WM_業者企業食材_店舗毎_対象店舗.新単価開始日
,本部旧売価 = WM_業者企業食材_店舗毎_対象店舗.本部旧売価
,本部新売価 = WM_業者企業食材_店舗毎_対象店舗.本部新売価
,店舗旧売価 = WM_業者企業食材_店舗毎_対象店舗.店舗旧売価
,店舗新売価 = WM_業者企業食材_店舗毎_対象店舗.店舗新売価
,店舗旧単価適用区分 = WM_業者企業食材_店舗毎_対象店舗.店舗旧単価適用区分
,店舗新単価適用区分 = WM_業者企業食材_店舗毎_対象店舗.店舗新単価適用区分
,前回新単価開始日 = M_業者企業食材_店舗毎.新単価開始日
,前回本部旧売価 = M_業者企業食材_店舗毎.本部旧売価
,前回本部新売価 = M_業者企業食材_店舗毎.本部新売価
,前回店舗旧売価 = CASE M_業者企業食材_店舗毎.店舗旧単価適用区分
                WHEN 0 THEN ROUND(M_業者企業食材_店舗毎.本部旧売価 + M_業者企業食材_店舗毎.本部旧売価 * M_業者企業食材_店舗毎.店舗旧売価 / 100, 2)
                WHEN 1 THEN M_業者企業食材_店舗毎.本部旧売価 + M_業者企業食材_店舗毎.店舗旧売価
                ELSE M_業者企業食材_店舗毎.店舗旧売価 END
,前回店舗新売価 = CASE M_業者企業食材_店舗毎.店舗新単価適用区分
                WHEN 0 THEN ROUND(M_業者企業食材_店舗毎.本部新売価 + M_業者企業食材_店舗毎.本部新売価 * M_業者企業食材_店舗毎.店舗新売価 / 100, 2)
                WHEN 1 THEN M_業者企業食材_店舗毎.本部新売価 + M_業者企業食材_店舗毎.店舗新売価
                ELSE M_業者企業食材_店舗毎.店舗新売価 END
PARTS;
            $sql = str_replace($search, '', $sql);
            $search = <<<PARTS
 OR WM_業者企業食材_店舗毎_対象店舗.新単価開始日 <> M_業者企業食材_店舗毎.新単価開始日
 OR WM_業者企業食材_店舗毎_対象店舗.本部旧売価 <> M_業者企業食材_店舗毎.本部旧売価
 OR WM_業者企業食材_店舗毎_対象店舗.本部新売価 <> M_業者企業食材_店舗毎.本部新売価
 OR WM_業者企業食材_店舗毎_対象店舗.店舗旧売価 <> M_業者企業食材_店舗毎.店舗旧売価
 OR WM_業者企業食材_店舗毎_対象店舗.店舗新売価 <> M_業者企業食材_店舗毎.店舗新売価
 OR WM_業者企業食材_店舗毎_対象店舗.店舗旧単価適用区分 <> M_業者企業食材_店舗毎.店舗旧単価適用区分
 OR WM_業者企業食材_店舗毎_対象店舗.店舗新単価適用区分 <> M_業者企業食材_店舗毎.店舗新単価適用区分
PARTS;
            $sql = str_replace($search, '', $sql);
        }

        //承認通知する（自動承認でない）場合は登録対象から企業反映ﾕｰｻﾞID、企業反映日付を除外
        // ※M_業者企業食材の更新処理と同様
        if ($shoninAlertFlag) {
            $search = <<<PARTS
,企業反映ﾕｰｻﾞID = :kigyoReflectUserId
,企業反映日付 = :kigyoReflectDateTime
PARTS;
            $sql = str_replace($search, '', $sql);
        } else {
            $parameterInfoList->addStrValue('kigyoReflectUserId', 'aspit');
            $parameterInfoList->addStrValue('kigyoReflectDateTime', $updateInfo['updateDateTime']);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        $count += $stmt->executeSql();

        //---------------------------------------------------------
        // 登録
        //  ・WM_業者企業食材_店舗毎_対象店舗.設定区分＝キャンセル
        //  ・M_業者企業食材_店舗毎が存在しない
        //---------------------------------------------------------
        $sql = <<<SQL
INSERT INTO M_業者企業食材_店舗毎
(食材ID
,店舗CD
,業者適用開始日
,業者適用終了日
,業者新単価開始日
,業者本部旧売価
,業者本部新売価
,業者店舗旧売価
,業者店舗新売価
,業者店舗旧単価適用区分
,業者店舗新単価適用区分
,登録ﾕｰｻﾞID
,登録日付

,適用開始日
,適用終了日
,新単価開始日
,本部旧売価
,本部新売価
,店舗旧売価
,店舗新売価
,店舗旧単価適用区分
,店舗新単価適用区分
,企業反映ﾕｰｻﾞID
,企業反映日付
)
SELECT
 食材ID
,店舗CD
,適用開始日 AS 業者適用開始日
,適用終了日 AS 業者適用終了日
,新単価開始日 AS 業者新単価開始日
,本部旧売価 AS 業者本部旧売価
,本部新売価 AS 業者本部新売価
,店舗旧売価 AS 業者店舗旧売価
,店舗新売価 AS 業者店舗新売価
,店舗旧単価適用区分 AS 業者店舗旧単価適用区分
,店舗新単価適用区分 AS 業者店舗新単価適用区分
,:registerUserId AS 登録ﾕｰｻﾞID
,:registerDateTime AS 登録日付

,適用開始日 AS 企業適用開始日
,適用終了日 AS 企業適用終了日
,新単価開始日 AS 企業新単価開始
,本部旧売価 AS 企業本部旧売価
,本部新売価 AS 企業本部新売価
,店舗旧売価 AS 企業店舗旧売価
,店舗新売価 AS 企業店舗新売価
,店舗旧単価適用区分 AS 企業店舗旧単価
,店舗新単価適用区分 AS 企業店舗新単価
,:kigyoReflectUserId AS 企業反映ﾕｰｻﾞID
,:kigyoReflectDateTime AS 企業反映日付
 FROM WM_業者企業食材_店舗毎_対象店舗 WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [企業CD] = :kigyoCode
 AND [設定区分] = {$def(Tmf212Define::SETTING_CANCEL)}
 AND NOT EXISTS (
     SELECT *
     FROM M_業者企業食材_店舗毎 WITH(NOLOCK)
     WHERE M_業者企業食材_店舗毎.食材ID = WM_業者企業食材_店舗毎_対象店舗.食材ID
     AND M_業者企業食材_店舗毎.店舗CD = WM_業者企業食材_店舗毎_対象店舗.店舗CD
 )
SQL;
        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('registerUserId', $updateInfo['logonUserId']);
        $parameterInfoList->addStrValue('registerDateTime', $updateInfo['updateDateTime']);
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());
        $parameterInfoList->addIntValue('kigyoCode', (int)$shokuzaiData->getValue('kigyoCode'));

        //自動承認しない場合、企業情報（単価情報以外）は登録対象外
        if (!$shokuzaiData->isAutoShonin($otherMaster['食材自動承認区分'])) {
            $search = <<<PARTS
,適用開始日
,適用終了日
PARTS;
            $sql = str_replace($search, '', $sql);
            $search = <<<PARTS
,適用開始日 AS 企業適用開始日
,適用終了日 AS 企業適用終了日
PARTS;
            $sql = str_replace($search, '', $sql);
        }

        //企業データ更新区分=通常 の場合、企業情報（単価情報）は登録対象外
        if ($shokuzaiData->getValue("kigyoDataUpdateKubun") === Tmf210ShokuzaiData::KIGYO_DATA_UPDATE_KUBUN_UPDATE_NORMAL) {
            $search = <<<PARTS
,本部旧売価
,本部新売価
,店舗旧売価
,店舗新売価
,店舗旧単価適用区分
,店舗新単価適用区分
PARTS;
            $sql = str_replace($search, '', $sql);
            $search = <<<PARTS
,新単価開始日 AS 企業新単価開始
,本部旧売価 AS 企業本部旧売価
,本部新売価 AS 企業本部新売価
,店舗旧売価 AS 企業店舗旧売価
,店舗新売価 AS 企業店舗新売価
,店舗旧単価適用区分 AS 企業店舗旧単価
,店舗新単価適用区分 AS 企業店舗新単価
PARTS;
            $replace = <<<PARTS
,'9999/99/99' AS 企業新単価開始
PARTS;
            $sql = str_replace($search, $replace, $sql);
        }

        //承認通知する（自動承認でない）場合は登録対象から企業反映ﾕｰｻﾞID、企業反映日付を除外
        // ※M_業者企業食材の更新処理と同様
        if ($shoninAlertFlag) {
            $search = <<<PARTS
,企業反映ﾕｰｻﾞID
,企業反映日付
PARTS;
            $sql = str_replace($search, '', $sql);
            $search = <<<PARTS
,:kigyoReflectUserId AS 企業反映ﾕｰｻﾞID
,:kigyoReflectDateTime AS 企業反映日付
PARTS;
            $sql = str_replace($search, '', $sql);
        } else {
            $parameterInfoList->addStrValue('kigyoReflectUserId', 'aspit');
            $parameterInfoList->addStrValue('kigyoReflectDateTime', $updateInfo['updateDateTime']);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        return $count + $stmt->executeSql();
    }

    /**
     * 仕入先食材マスタの削除
     * @param int $shokuzaiId 食材ID
     * @return int 削除件数
     * @throws AspitDatabaseException
     * @throws AspitDatabaseArgumentException
     */
    public function deleteShiiresakiShokuzaiMaster(int $shokuzaiId): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM dbo.[M_業者企業食材]
WHERE dbo.[M_業者企業食材].[食材ID] = :shokuzaiId
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shokuzaiId', $shokuzaiId);
        return $stmt->executeSql();
    }

    /**
     * M_業者企業食材の削除予定解除処理
     * @param Tmf210ShokuzaiData $shokuzaiData 食材データ
     * @param array              $updateInfo   更新情報
     * @return int 削除予定解除件数
     * @throws AspitDatabaseException
     * @throws AspitDatabaseArgumentException
     */
    public function updateDeleteDate(Tmf210ShokuzaiData $shokuzaiData, array $updateInfo): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE M_業者企業食材
SET 削除予定日付 = '9999/99/99'
   ,最終更新ﾕｰｻﾞID = :lastUpdateUserId
   ,最終更新日付 = :lastUpdateDateTime
   ,最終更新利用者区分 = :lastUpdateUserType
   ,最終更新ｽﾃｰﾀｽ = :lastUpdateStatus
WHERE 食材ID = :shokuzaiId
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('lastUpdateUserId', $updateInfo['logonUserId']);
        $stmt->bindStrValue('lastUpdateDateTime', $updateInfo['updateDateTime']);
        $stmt->bindIntValue('lastUpdateUserType', $updateInfo['logonUserType']);
        $stmt->bindIntValue('lastUpdateStatus', $updateInfo['lastUpdateStatus']);
        $stmt->bindIntValue('shokuzaiId', $shokuzaiData->getShokuzaiId());
        return $stmt->executeSql();
    }

    /**
     * N価設定の削除
     * @param Tmf210ShokuzaiData $shokuzaiData 食材データ
     * @param int                $branchNumber 食材ID枝番
     * @return int 削除件数
     * @throws AspitDatabaseException
     * @throws AspitDatabaseArgumentException
     */
    public function deleteGyoshaKigyoShokuzaiTankaMaster(Tmf210ShokuzaiData $shokuzaiData, int $branchNumber): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM dbo.[M_業者企業食材_単価]
WHERE dbo.[M_業者企業食材_単価].[食材ID] = :shokuzaiId
  AND dbo.[M_業者企業食材_単価].[食材ID枝番] = :branchNumber
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shokuzaiId', $shokuzaiData->getShokuzaiId());
        $stmt->bindIntValue('branchNumber', $branchNumber);
        return $stmt->executeSql();
    }

    /**
     * 一次承認データの削除（TMP_M_業者企業食材_1次承認）
     * @param int $shokuzaiId 食材ID
     * @return int 削除件数
     * @throws AspitDatabaseException
     * @throws AspitDatabaseArgumentException
     */
    public function deleteTMPShiiresakiShokuzaiMasterFirstApproved(int $shokuzaiId): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM dbo.[TMP_M_業者企業食材_1次承認]
WHERE dbo.[TMP_M_業者企業食材_1次承認].[食材ID] = :shokuzaiId
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shokuzaiId', $shokuzaiId);
        return $stmt->executeSql();
    }

    /**
     * 一次承認データの削除（TMP_M_業者企業食材_単価_1次承認）
     *  仕入先からの更新時に企業の一次承認データの履歴を作成するための処理なので食材ID単位で削除する（2価3価共に削除する）
     * @param int $shokuzaiId 食材ID
     * @return int 削除件数
     * @throws AspitDatabaseException
     * @throws AspitDatabaseArgumentException
     */
    public function deleteTMPGyoshaKigyoShokuzaiTankaMasterFirstApproved(int $shokuzaiId): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM dbo.[TMP_M_業者企業食材_単価_1次承認]
WHERE dbo.[TMP_M_業者企業食材_単価_1次承認].[食材ID] = :shokuzaiId
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shokuzaiId', $shokuzaiId);
        return $stmt->executeSql();
    }

    /**
     * M_仕入先追加配送パターンの削除
     * @param Tmf210ShokuzaiData $shokuzaiData 食材データ
     * @return int 削除件数
     * @throws AspitDatabaseException
     * @throws AspitDatabaseArgumentException
     */
    public function deleteOptionalShiiresakiDeliveryPattern(Tmf210ShokuzaiData $shokuzaiData): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM dbo.[M_仕入先追加配送ﾊﾟﾀｰﾝ]
WHERE dbo.[M_仕入先追加配送ﾊﾟﾀｰﾝ].[食材ID] = :shokuzaiId
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shokuzaiId', $shokuzaiData->getShokuzaiId());
        return $stmt->executeSql();
    }

    /**
     * FDB関連の削除
     * @param string $gyoshaCode         業者コード
     * @param string $kigyoCode          企業コード
     * @param string $gyoshaShokuzaiCode 業者食材コード
     * @param string $relatedItemInfo    関連商品情報区分（0：企業毎 1：全企業）
     * @param bool   $deleteFlag         食材の削除処理の場合:true 規定値：false
     * @return int 削除件数
     * @throws AspitDatabaseException
     * @throws AspitDatabaseArgumentException
     */
    public function deleteFDBItemRelationMaster(string $gyoshaCode, string $kigyoCode, string $gyoshaShokuzaiCode, string $relatedItemInfo, bool $deleteFlag = false): int
    {
        $count = 0;
        if ($relatedItemInfo === Tmf210ShokuzaiData::RELATED_ITEM_INFO_ALL && $deleteFlag) {
            //「全企業」の食材を削除しようとしている時は他企業の設定が無いかを確認
            //SQL構築
            $sql = <<<SQL
SELECT *
FROM M_業者企業食材 WITH(NOLOCK)
WHERE 業者CD = :gyoshaCode
  AND 業者食材CD = :gyoshaShokuzaiCode
SQL;
            //SQL実行
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('gyoshaCode', (int)$gyoshaCode);
            $stmt->bindStrValue('gyoshaShokuzaiCode', $gyoshaShokuzaiCode);
            if ($stmt->selectExistData()) {
                //別企業に同一業者食材CDのデータが存在するので、削除不可
                $count = 1;
            }

        }

        if ($count === 0) {
            //SQL構築
            $sql = <<<SQL
DELETE FROM dbo.[M_FDB商品関連]
WHERE dbo.[M_FDB商品関連].[業者CD] = :gyoshaCode
  AND dbo.[M_FDB商品関連].[企業CD] = :kigyoCode
  AND dbo.[M_FDB商品関連].[業者食材CD] = :gyoshaShokuzaiCode
SQL;
            //SQL実行
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('gyoshaCode', (int)$gyoshaCode);
            if ($relatedItemInfo === Tmf210ShokuzaiData::RELATED_ITEM_INFO_ALL) {
                $stmt->bindIntValue('kigyoCode', 0);
            } else {
                $stmt->bindIntValue('kigyoCode', (int)$kigyoCode);
            }
            $stmt->bindStrValue('gyoshaShokuzaiCode', $gyoshaShokuzaiCode);
            return $stmt->executeSql();
        } else {
            return $count;
        }
    }

    /**
     * M_業者企業食材_店舗毎の削除
     * @param int $shokuzaiId 食材ID
     * @return int 削除件数
     * @throws AspitDatabaseException
     * @throws AspitDatabaseArgumentException
     */
    public function deleteGyoshaKigyoShokuzaiPerTenpo(int $shokuzaiId): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM dbo.[M_業者企業食材_店舗毎]
WHERE dbo.[M_業者企業食材_店舗毎].[食材ID] = :shokuzaiId
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shokuzaiId', $shokuzaiId);
        return $stmt->executeSql();
    }

    /**
     * M_業者企業食材 企業情報上書更新
     * @param Tmf210ShokuzaiData $shokuzaiData 食材データ
     * @param string             $gyoshaCode   業者コード
     * @param array              $updateInfo   更新情報
     * @return int 更新件数
     * @throws AspitDatabaseException
     * @throws AspitDatabaseArgumentException
     */
    public function updateGyoshaKigyoShokuzaiMasterByKigyoInfo(Tmf210ShokuzaiData $shokuzaiData, string $gyoshaCode, array $updateInfo): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE M_業者企業食材
SET 企業更新ﾌﾗｸﾞ = 0
   ,業者新単価開始日 = M_業者企業食材.新単価開始日
   ,業者本部旧売価 = M_業者企業食材.本部旧売価
   ,業者本部新売価 = M_業者企業食材.本部新売価
   ,業者店舗旧売価 = M_業者企業食材.店舗旧売価
   ,業者店舗新売価 = M_業者企業食材.店舗新売価
   ,業者店舗旧単価適用区分 = M_業者企業食材.店舗旧単価適用区分
   ,業者店舗新単価適用区分 = M_業者企業食材.店舗新単価適用区分
   ,業者相場品区分 = M_業者企業食材.相場品区分
   ,業者単価単位 = M_業者企業食材.単価単位
   ,業者発注入数 = M_業者企業食材.発注入数
   ,業者発注単位 = M_業者企業食材.発注単位
   ,業者小数発注 = M_業者企業食材.小数発注
   ,業者消費税区分 = M_業者企業食材.消費税区分
   ,業者発注区分 = M_業者企業食材.発注区分
   ,業者物流区分 = M_業者企業食材.物流区分
   ,企業食材名称 = CASE WHEN M_企業仕入先.業者委任ﾌﾗｸﾞ = 1 AND M_企業食材.企業食材名称 IS NOT NULL THEN M_企業食材.企業食材名称 ELSE M_業者企業食材.企業食材名称 END
   ,企業食材ｶﾅ名称 = CASE WHEN M_企業仕入先.業者委任ﾌﾗｸﾞ = 1 AND M_企業食材.企業食材ｶﾅ名称 IS NOT NULL THEN M_企業食材.企業食材ｶﾅ名称 ELSE M_業者企業食材.企業食材ｶﾅ名称 END
   ,大分類CD = CASE WHEN M_企業仕入先.業者委任ﾌﾗｸﾞ = 1 AND M_企業食材.大分類CD IS NOT NULL THEN M_企業食材.大分類CD ELSE M_業者企業食材.大分類CD END
   ,中分類CD = CASE WHEN M_企業仕入先.業者委任ﾌﾗｸﾞ = 1 AND M_企業食材.中分類CD IS NOT NULL THEN M_企業食材.中分類CD ELSE M_業者企業食材.中分類CD END
   ,業者取扱開始日 = M_業者企業食材.取扱開始日
   ,業者取扱終了日 = M_業者企業食材.取扱終了日
   ,業者備考 = M_業者企業食材.備考
   ,業者新消費税区分開始日 = M_業者企業食材.新消費税区分開始日
   ,業者新消費税区分 = M_業者企業食材.新消費税区分
   ,登録ﾕｰｻﾞID = CASE WHEN 登録ﾕｰｻﾞID IS NULL THEN :registerUserId ELSE 登録ﾕｰｻﾞID END
   ,登録日付 = CASE WHEN 登録日付 IS NULL THEN 企業反映日付 ELSE 登録日付 END
   ,修正ﾕｰｻﾞID = CASE WHEN 登録ﾕｰｻﾞID IS NULL AND 修正日付 IS NULL THEN NULL ELSE :modifyUserId END
   ,修正日付 = CASE WHEN 登録日付 IS NULL AND 修正日付 IS NULL THEN NULL ELSE 企業反映日付 END
   ,最終更新ﾕｰｻﾞID = :lastUpdateUserId
   ,最終更新日付 = :lastUpdateDateTime
   ,最終更新利用者区分 = :lastUpdateUserType
   ,最終更新ｽﾃｰﾀｽ = :lastUpdateStatus
FROM M_業者企業食材
  LEFT JOIN M_企業食材
    ON M_企業食材.企業CD = M_業者企業食材.企業CD
   AND M_企業食材.企業食材CD = M_業者企業食材.企業食材CD
  LEFT JOIN M_企業仕入先
    ON M_企業仕入先.企業CD = M_業者企業食材.企業CD
   AND M_企業仕入先.仕入先CD = M_業者企業食材.業者CD
WHERE 業者CD = :gyoshaCode
  AND 食材ID = :shokuzaiId
  AND 企業更新ﾌﾗｸﾞ = 1
  AND ISNULL(業者食材CD,'') <> ''
  AND ISNULL(業者食材名称,'') <> ''
  AND ISNULL(業者食材ｶﾅ名称,'') <> ''
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('registerUserId', $updateInfo['logonUserId']);
        $stmt->bindStrValue('modifyUserId', $updateInfo['logonUserId']);
        $stmt->bindStrValue('lastUpdateUserId', $updateInfo['logonUserId']);
        $stmt->bindStrValue('lastUpdateDateTime', $updateInfo['updateDateTime']);
        $stmt->bindIntValue('lastUpdateUserType', $updateInfo['logonUserType']);
        $stmt->bindIntValue('lastUpdateStatus', $updateInfo['lastUpdateStatus']);
        $stmt->bindIntValue('gyoshaCode', (int)$gyoshaCode);
        $stmt->bindIntValue('shokuzaiId', $shokuzaiData->getShokuzaiId());
        return $stmt->executeSql();
    }

    /**
     * M_業者企業食材_単価 企業情報上書更新
     * @param Tmf210ShokuzaiData $shokuzaiData 食材データ
     * @param string             $gyoshaCode   業者コード
     * @param string             $branchNumber 食材ID枝番
     * @param array              $updateInfo   更新情報
     * @return int 更新件数
     * @throws AspitDatabaseException
     * @throws AspitDatabaseArgumentException
     */
    public function updateGyoshaKigyoShokuzaiTankaMasterByKigyoInfo(Tmf210ShokuzaiData $shokuzaiData, string $gyoshaCode, string $branchNumber, array $updateInfo): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE M_業者企業食材_単価
SET 業者新単価開始日 = M_業者企業食材_単価.新単価開始日
   ,業者本部旧売価 = M_業者企業食材_単価.本部旧売価
   ,業者本部新売価 = M_業者企業食材_単価.本部新売価
   ,業者店舗旧売価 = M_業者企業食材_単価.店舗旧売価
   ,業者店舗新売価 = M_業者企業食材_単価.店舗新売価
   ,業者店舗旧単価適用区分 = M_業者企業食材_単価.店舗旧単価適用区分
   ,業者店舗新単価適用区分 = M_業者企業食材_単価.店舗新単価適用区分
   ,業者発注入数 = M_業者企業食材_単価.発注入数
   ,業者発注単位 = M_業者企業食材_単価.発注単位
   ,業者取扱開始日 = M_業者企業食材_単価.取扱開始日
   ,業者取扱終了日 = M_業者企業食材_単価.取扱終了日
   ,業者備考 = M_業者企業食材_単価.備考
   ,最終更新ﾕｰｻﾞID = :lastUpdateUserId
   ,最終更新日付 = :lastUpdateDateTime
   ,最終更新利用者区分 = :lastUpdateUserType
   ,最終更新ｽﾃｰﾀｽ = :lastUpdateStatus
FROM M_業者企業食材_単価
  LEFT JOIN M_業者企業食材
    ON M_業者企業食材.食材ID = M_業者企業食材_単価.食材ID
WHERE M_業者企業食材_単価.食材ID = :shokuzaiId
  AND 食材ID枝番 = :branchNumber
  AND 業者CD = :gyoshaCode
  AND ISNULL(業者食材CD,'') <> ''
  AND ISNULL(業者食材名称,'') <> ''
  AND ISNULL(業者食材ｶﾅ名称,'') <> ''
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('lastUpdateUserId', $updateInfo['logonUserId']);
        $stmt->bindStrValue('lastUpdateDateTime', $updateInfo['updateDateTime']);
        $stmt->bindIntValue('lastUpdateUserType', $updateInfo['logonUserType']);
        $stmt->bindIntValue('lastUpdateStatus', $updateInfo['lastUpdateStatus']);
        $stmt->bindIntValue('shokuzaiId', $shokuzaiData->getShokuzaiId());
        $stmt->bindIntValue('branchNumber', $branchNumber);
        $stmt->bindIntValue('gyoshaCode', (int)$gyoshaCode);
        return $stmt->executeSql();
    }

    /**
     * M_業者企業食材_店舗毎 企業情報上書更新
     * @param Tmf210ShokuzaiData $shokuzaiData 食材データ
     * @param array              $updateInfo   更新情報
     * @return int 更新件数
     * @throws AspitDatabaseException
     * @throws AspitDatabaseArgumentException
     */
    public function updateGyoshaKigyoShokuzaiPerTenpoByKigyoInfo(Tmf210ShokuzaiData $shokuzaiData, array $updateInfo): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE M_業者企業食材_店舗毎 SET
 業者新単価開始日 = 新単価開始日
,業者本部旧売価 = 本部旧売価
,業者本部新売価 = 本部新売価
,業者店舗旧売価 = 店舗旧売価
,業者店舗新売価 = 店舗新売価
,業者店舗旧単価適用区分 = 店舗旧単価適用区分
,業者店舗新単価適用区分 = 店舗新単価適用区分
,業者適用開始日 = 適用開始日
,業者適用終了日 = 適用終了日
,登録ﾕｰｻﾞID = ISNULL(登録ﾕｰｻﾞID, :registerUserId)
,登録日付 = ISNULL(登録日付, 企業反映日付)
,修正ﾕｰｻﾞID = CASE WHEN 登録ﾕｰｻﾞID IS NULL AND 修正日付 IS NULL THEN NULL ELSE :modifyUserId END
,修正日付 = CASE WHEN 登録日付 IS NULL AND 修正日付 IS NULL THEN NULL ELSE 企業反映日付 END
WHERE 食材ID = :shokuzaiId
  AND ISNULL(適用開始日,'') <> ''
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('registerUserId', $updateInfo['logonUserId']);
        $stmt->bindStrValue('modifyUserId', $updateInfo['logonUserId']);
        $stmt->bindIntValue('shokuzaiId', $shokuzaiData->getShokuzaiId());
        return $stmt->executeSql();
    }

#endregion

#region "名称取得系"
    /**
     * 単位名称取得処理。
     * @param string $unitCode 単位コード
     * @return string 単位名称データ
     * @throws AspitDatabaseException
     * @throws AspitDatabaseArgumentException
     */
    public function selectUnitName(string $unitCode): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT 単位名称
FROM M_単位 WITH(NOLOCK)
WHERE 単位CD = :unitCode
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('unitCode', (int)$unitCode);
        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return '';
        }
    }

    /**
     * 大分類名称取得処理。
     * @param string $kigyoCode     企業コード
     * @param string $daibunruiCode 大分類コード
     * @return string 大分類名称データ
     * @throws AspitDatabaseException
     * @throws AspitDatabaseArgumentException
     */
    public function selectDaibunruiName(string $kigyoCode, string $daibunruiCode): string
    {
        if ($daibunruiCode === "0") {
            return '選択無し';
        }
        //SQL構築
        $sql = <<<SQL
SELECT 大分類名称
FROM M_大分類
WHERE 企業CD = :kigyoCode
  AND 大分類CD = :daibunruiCode
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', (int)$kigyoCode);
        $stmt->bindIntValue('daibunruiCode', (int)$daibunruiCode);
        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return '';
        }
    }

    /**
     * 中分類名称取得処理。
     * @param string $kigyoCode     企業コード
     * @param string $daibunruiCode 大分類コード
     * @param string $chubunruiCode 中分類コード
     * @return string 中分類名称データ
     * @throws AspitDatabaseException
     * @throws AspitDatabaseArgumentException
     */
    public function selectChubunruiName(string $kigyoCode, string $daibunruiCode, string $chubunruiCode): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT 中分類名称
FROM M_中分類
WHERE 企業CD = :kigyoCode
  AND 大分類CD = :daibunruiCode
  AND 中分類CD = :chubunruiCode
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', (int)$kigyoCode);
        $stmt->bindIntValue('daibunruiCode', (int)$daibunruiCode);
        $stmt->bindIntValue('chubunruiCode', (int)$chubunruiCode);
        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return '選択無し';
        }
    }

    /**
     * 配送パターン名称取得処理。
     * @param string $kigyoCode           企業コード
     * @param string $shiiresakiCode      仕入先コード
     * @param string $deliveryPatternCode 配送パターンコード
     * @return string 配送パターン名称
     * @throws AspitDatabaseException
     * @throws AspitDatabaseArgumentException
     */
    public function selectDeliveryPatternName(string $kigyoCode, string $shiiresakiCode, string $deliveryPatternCode): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT 配送ﾊﾟﾀｰﾝ名称
FROM M_仕入先配送ﾊﾟﾀｰﾝ WITH(NOLOCK)
WHERE 企業CD = :kigyoCode
  AND 仕入先CD = :shiiresakiCode
  AND 配送ﾊﾟﾀｰﾝCD = :deliveryPatternCode
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', (int)$kigyoCode);
        $stmt->bindIntValue('shiiresakiCode', (int)$shiiresakiCode);
        $stmt->bindIntValue('deliveryPatternCode', (int)$deliveryPatternCode);
        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return '基本配送';
        }
    }

    /**
     * 添付ファイル名称取得処理
     * @param string $attachmentFileID 添付ﾌｧｲﾙID
     * @return string 添付ファイル名称
     * @throws AspitDatabaseException
     */
    public function selectAttachmentFileName(string $attachmentFileID): string
    {
        if ($attachmentFileID === '0') {
            return '';
        }
        //SQL構築
        $sql = <<<SQL
SELECT 表示ファイル名
FROM M_食材添付ﾌｧｲﾙ WITH(NOLOCK)
WHERE 添付ファイルID = :attachmentFileID
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('attachmentFileID', (int)$attachmentFileID);
        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return '';
        }
    }

    /**
     * 承認ルート名称取得処理。
     * @param string $kigyoCode
     * @param string $shoninRouteCode 承認ルートコード
     * @return string 承認ルート名称データ
     * @throws AspitDatabaseException
     * @throws AspitDatabaseArgumentException
     */
    public function selectShoninRouteName(string $kigyoCode, string $shoninRouteCode): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT 食材承認ﾙｰﾄ名
FROM M_食材承認ルート
WHERE 企業CD = :kigyoCode
 AND 食材承認ﾙｰﾄCD = :shoninRouteCode
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', (int)$kigyoCode);
        $stmt->bindIntValue('shoninRouteCode', (int)$shoninRouteCode);
        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return '選択無し';
        }
    }

#endregion

#region "ストアド"
    /**
     * ストアド「PM_業者企業食材_承認履歴_登録更新」の実行。
     * @param string $shoriMode       処理モード
     * @param string $commandId       遷移前押下ボタン
     * @param int    $shokuzaiId      食材ID
     * @param bool   $shoninAlertFlag 承認通知フラグ
     * @throws AspitDatabaseException
     * @throws AspitDatabaseArgumentException
     */
    public function executePMGyoshaKigyoShokuzaiShoninHistoryUpdate(string $shoriMode, string $commandId, int $shokuzaiId, bool $shoninAlertFlag)
    {
        $sql = 'EXECUTE :intError = [dbo].[PM_業者企業食材_承認履歴_登録更新] ';
        $sql .= ':intActionType, :numShokuzaiId, :varProgramId, :varUserId, :varUpdateDate';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('intActionType', $shoriMode === ShokuzaiMasterShoriMode::SHONIN ? '12' : '11');
        if ($commandId === "commandUpdateKigyoInfo") {
            $intActionType = 3;
        } else {
            if ($shoninAlertFlag) {
                $intActionType = 1;
            } else {
                $intActionType = 2;
            }
        }
        $stmt->bindIntValue('intActionType', $intActionType);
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
#endregion
}
