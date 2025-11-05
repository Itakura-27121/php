<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Enum\Food\Master\ShokuchiKubun;
use App\Common\Enum\Food\Master\ShokuzaiMasterShoriMode as ShoriMode;
use App\Common\Enum\Food\Master\ShoninStatus;
use App\Common\Enum\Food\Master\SoubahinKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Master\Item\Tmf430DataMode as DataMode;


/**
 * 「企業食材マスタ」画面のDAOクラス。
 * @category DataAccessObject
 * @version  Rev 18.9.12  No.18_041  食材マスタ関連機能改修 新規作成 by 松尾
 * @version  Rev 20.4.24  No.110  食材マスタの配送パターンの変更処理の改修（s-1027） by 松尾
 * @version  Rev 23.4.24  V2A9-98  食の安心情報サービスリニューアル（ｓ-1162） by 村山
 * @version  Rev 24.6.04  V2A9-846 大分類削除における食材マスタの内部エラー解消について（ｓ-1260） by メーダーヴィ
 * @version  Rev 25.9.16  V2A9-1040 SVRの食材マスタ編集権限付与対応（s-1324） by 藤原
 */
class Tmf430Dao extends BaseAspitFoodDao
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
     * 企業マスタのデータ取得処理
     *
     * @param string $kigyoCode 企業CD
     * @param bool   $isSVR     True:SVR FALSE:SVR以外
     * @return array 使用食材設定区分、食の安心情報ｻｰﾋﾞｽ使用区分
     * @throws AspitDatabaseException DBエラー発生時、レコード無し時
     */
    public function selectKigyoMasterData(string $kigyoCode, bool $isSVR): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT [M_企業修正].[使用食材設定区分]
      ,[M_企業修正].[食の安心情報ｻｰﾋﾞｽ使用区分]
      ,[M_企業修正].[食材承認ルート設定使用段階]
      ,[M_企業修正].[引上げ承認使用有無]
  FROM [M_企業修正] WITH(NOLOCK)
 WHERE [M_企業修正].[企業CD] = :kigyoCode
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        if ($isSVR) {
            $stmt->bindIntValue('kigyoCode', $kigyoCode);
        } else {
            $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        }
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            return [
                '使用食材設定区分'         => '0',
                '食の安心情報ｻｰﾋﾞｽ使用区分' => '0',
                '食材承認ルート設定使用段階'  => '0',
                '引上げ承認使用有無'        => '0',
            ];
        }
    }

    /**
     * M_食材承認ルートから使用承認段階を取得する
     *
     * @param string $shokuzaiId 食材ID
     * @return string 使用承認段階
     * @throws AspitDatabaseException DBエラー発生時、レコード無し時
     */
    public function selectShoninRouteData(string $shokuzaiId): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT MAX(ISNULL([M_食材承認ルート設定].[承認段階], 0))
  FROM [M_業者企業食材] WITH(NOLOCK)
 INNER JOIN [M_食材承認ルート] WITH(NOLOCK)
    ON [M_食材承認ルート].[企業CD] = [M_業者企業食材].[企業CD]
   AND [M_食材承認ルート].[食材承認ﾙｰﾄCD] = [M_業者企業食材].[食材承認ﾙｰﾄCD]
 INNER JOIN [M_食材承認ルート設定] WITH(NOLOCK)
    ON [M_食材承認ルート設定].[企業CD] = [M_食材承認ルート].[企業CD]
   AND [M_食材承認ルート設定].[食材承認ﾙｰﾄCD] = [M_食材承認ルート].[食材承認ﾙｰﾄCD]
 WHERE [M_業者企業食材].[食材ID] = :shokuzaiId
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shokuzaiId', $shokuzaiId);
        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return '0';
        }
    }

    /**
     * [M_発注基本] のデータ取得処理
     *
     * @param string $kigyoCode 企業CD
     * @param bool   $isSVR     True:SVR FALSE:SVR以外
     * @return array 食材特殊フォーマット使用フラグ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDefaultHacchuData(string $kigyoCode, bool $isSVR): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT [M_発注基本].[食材特殊フォーマット使用フラグ]
  FROM [M_発注基本] WITH(NOLOCK)
 WHERE [M_発注基本].[企業CD] = :kigyoCode
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        if ($isSVR) {
            $stmt->bindIntValue('kigyoCode', $kigyoCode);
        } else {
            $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        }
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            return [
                '食材特殊フォーマット使用フラグ' => '0',
            ];
        }
    }

    /**
     * [M_発注ｺﾝﾄﾛｰﾙ] のデータ取得処理
     *
     * @param string $kigyoCode 企業CD
     * @param bool   $isSVR     True:SVR FALSE:SVR以外
     * @return array 存在フラグ、小分け入力利用区分
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectHacchuControlData(string $kigyoCode, bool $isSVR): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT 1 AS [存在ﾌﾗｸﾞ]
      ,[M_発注ｺﾝﾄﾛｰﾙ].[小分け入力利用区分]
  FROM [M_発注ｺﾝﾄﾛｰﾙ] WITH(NOLOCK)
 WHERE [M_発注ｺﾝﾄﾛｰﾙ].[企業CD] = :kigyoCode
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        if ($isSVR) {
            $stmt->bindIntValue('kigyoCode', $kigyoCode);
        } else {
            $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        }
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            return [
                '存在ﾌﾗｸﾞ'          => '0',
                '小分け入力利用区分' => '0',
            ];
        }
    }

    /**
     * [M_取引設定] のデータ取得処理
     *
     * @param string $shokuzaiId     食材ID
     * @param string $shiiresakiCode 仕入先CD
     * @param string $kigyoCode      企業CD
     * @param bool   $isSVR          True:SVR FALSE:SVR以外
     * @return array N価使用区分、消費税率区分（取引設定が無ければ [M_仕入先] から取得）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectTradeSettingData(string $shokuzaiId, string $shiiresakiCode, string $kigyoCode, bool $isSVR): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT [M_仕入先].[仕入先CD] AS shiiresakiCode
      ,CASE WHEN [M_業者企業食材].[登録日付] IS NULL THEN 5 ELSE [M_仕入先].[発注区分] END AS hacchuKubun
      ,ISNULL([M_取引設定].[N価使用区分], 0) AS nPriceUseKubun
      ,CASE WHEN [M_取引設定].[消費税率区分] IS NULL
            THEN ISNULL([M_仕入先].[消費税率区分], 0)
            ELSE [M_取引設定].[消費税率区分] END AS taxRateKubun
  FROM [M_仕入先] WITH(NOLOCK)
  LEFT JOIN [M_業者企業食材] WITH(NOLOCK)
    ON [M_業者企業食材].[食材ID] = :shokuzaiId
  LEFT JOIN [M_取引設定] WITH(NOLOCK)
    ON [M_取引設定].[企業CD] = :kigyoCode
   AND [M_取引設定].[仕入先CD] = [M_仕入先].[仕入先CD]
 WHERE [M_仕入先].[仕入先CD] = :shiiresakiCode
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shokuzaiId', $shokuzaiId);
        if ($isSVR) {
            $stmt->bindIntValue('kigyoCode', $kigyoCode);
        } else {
            $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        }
        $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            return [
                'shiiresakiCode' => '0',
                'hacchuKubun'    => '0',
                'nPriceUseKubun' => '0',
                'taxRateKubun'   => '0',
            ];
        }
    }

    /**
     * [M_企業仕入先] のデータ取得処理
     *
     * @param string $shiiresakiCode 仕入先CD
     * @param string $kigyoCode      企業CD
     * @param bool   $isSVR          True:SVR FALSE:SVR以外
     * @return array 店舗単価強制自動反映区分
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectKigyoShiiresakiData(string $shiiresakiCode, string $kigyoCode, bool $isSVR): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT [M_企業仕入先].[店舗単価強制自動反映区分] AS tenpoTankaForceApplyKubun
      ,[M_企業仕入先].[相場品使用区分] AS soubahinUseKubun
      ,[M_企業仕入先].[食材承認ルート使用有無区分] AS shoninRouteUseKubun
  FROM [M_企業仕入先] WITH(NOLOCK)
 WHERE [M_企業仕入先].[企業CD] = :kigyoCode
   AND [M_企業仕入先].[仕入先CD] = :shiiresakiCode
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        if ($isSVR) {
            $stmt->bindIntValue('kigyoCode', $kigyoCode);
        } else {
            $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        }
        $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            return [
                'tenpoTankaForceApplyKubun' => '',
                'soubahinUseKubun'          => '',
                'shoninRouteUseKubun'       => '',
            ];
        }
    }

    /**
     * [M_企業規格委任] のデータ取得処理
     *
     * @param string $shiiresakiCode 仕入先CD
     * @param string $kigyoCode      企業CD
     * @param bool   $isSVR          True:SVR FALSE:SVR以外
     * @return string 規格編集可否フラグ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectKigyoKikakuTrustFlag(string $shiiresakiCode, string $kigyoCode, bool $isSVR): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT * FROM [M_企業規格委任] WITH(NOLOCK)
 WHERE [M_企業規格委任].[企業CD] = :kigyoCode
   AND [M_企業規格委任].[仕入先CD] = :shiiresakiCode
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        if ($isSVR) {
            $stmt->bindIntValue('kigyoCode', $kigyoCode);
        } else {
            $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        }
        $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
        return $stmt->selectExistData() ? '1' : '0';
    }

    /**
     * [M_食材承認担当] のデータ取得処理
     *
     * @return array [食材承認担当CD => ['食材承認担当名' => 食材承認担当名,
     *                                   '関連付けﾕｰｻﾞ    => [関連付けﾕｰｻﾞID => ﾕｰｻﾞ名]]]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectShonintantoList(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT [M_食材承認担当].[食材承認担当CD]
      ,[M_食材承認担当].[食材承認担当名]
      ,[M_食材承認担当ユーザ関連付け].[関連付けﾕｰｻﾞID]
      ,[M_ユーザ].[ﾕｰｻﾞ名]
  FROM [M_食材承認担当] WITH(NOLOCK)
 INNER JOIN [M_食材承認担当ユーザ関連付け] WITH(NOLOCK)
    ON [M_食材承認担当ユーザ関連付け].[企業CD]         = [M_食材承認担当].[企業CD]
   AND [M_食材承認担当ユーザ関連付け].[食材承認担当CD] = [M_食材承認担当].[食材承認担当CD]
 INNER JOIN [M_ユーザ] WITH(NOLOCK)
    ON [M_ユーザ].[企業CD] = [M_食材承認担当].[企業CD]
   AND [M_ユーザ].[ﾕｰｻﾞID] = [M_食材承認担当ユーザ関連付け].[関連付けﾕｰｻﾞID]
 WHERE [M_食材承認担当].[企業CD] = :kigyoCode
   AND [M_ユーザ].[利用者区分] = 3
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $tempResult = $stmt->selectArrayData();

        //返却データの整形
        $result = [];
        foreach ($tempResult as $data) {
            if (!array_key_exists($data['食材承認担当CD'], $result)) {
                $result[$data['食材承認担当CD']] = [
                    '食材承認担当名' => $data['食材承認担当名'],
                    '関連付けﾕｰｻﾞ'    => []
                ];
            }
            $result[$data['食材承認担当CD']]['関連付けﾕｰｻﾞ'] += [
                $data['関連付けﾕｰｻﾞID'] => $data['ﾕｰｻﾞ名']
            ];
        }
        return $result;
    }

    /**
     * [M_食材承認ルート] のデータ取得処理
     *
     * @return array [食材承認ﾙｰﾄCD => 食材承認ﾙｰﾄ名]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectShoninRouteList(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT DISTINCT
       [M_食材承認ルート].[食材承認ﾙｰﾄCD]
      ,[M_食材承認ルート].[食材承認ﾙｰﾄ名]
  FROM [M_食材承認ルート] WITH(NOLOCK)
 INNER JOIN [M_食材承認ルート設定] WITH(NOLOCK)
    ON [M_食材承認ルート設定].[企業CD]        = [M_食材承認ルート].[企業CD]
   AND [M_食材承認ルート設定].[食材承認ﾙｰﾄCD] = [M_食材承認ルート].[食材承認ﾙｰﾄCD]
 WHERE [M_食材承認ルート].[企業CD] = :kigyoCode
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        return $stmt->selectKeyValueData();
    }

    /**
     * 食材IDから企業食材CDを取得する
     *
     * @param string $shokuzaiId 食材ID
     * @return string 企業食材CD
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function getKigyoShokuzaiCodeByShokuzaiId(string $shokuzaiId): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT [企業食材CD]
  FROM [M_業者企業食材] WITH(NOLOCK)
 WHERE [食材ID] = :shokuzaiId
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shokuzaiId', $shokuzaiId);
        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return '0';
        }
    }

    /**
     * [M_業者企業食材_承認履歴] から最新の承認ステータスを取得
     *
     * @param string $shokuzaiId 食材ID
     * @return array 承認データ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectShoninStatus(string $shokuzaiId): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT TOP 1
       [ステータス]
      ,[差し戻しID]
      ,[差し戻し理由]
      ,[更新日時]
  FROM [M_業者企業食材_承認履歴] WITH(NOLOCK)
 WHERE [食材ID] = :shokuzaiId
 ORDER BY [更新日時] DESC
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shokuzaiId', $shokuzaiId);
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            return [
                'ステータス'      => '0',
                '差し戻しID'   => '',
                '差し戻し理由' => '',
                '更新日時'   => '',
            ];
        }
    }

    /**
     * 検証用の承認状態の取得
     *
     * @param string $shokuzaiId 食材ID
     * @return string 承認状態
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectValidateShoninStatus(string $shokuzaiId): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT CASE WHEN ISNULL([修正日付], [登録日付]) <= ISNULL([企業反映日付], '') THEN 1 ELSE 0 END AS 承認状態
  FROM [M_業者企業食材] WITH(NOLOCK)
 WHERE [食材ID] = :shokuzaiId
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shokuzaiId', $shokuzaiId);
        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return '0';
        }
    }

    /**
     * 検証用の承認状態の取得
     *
     * @param string $shokuzaiId     食材ID
     * @param string $updateDateTime 画面起動時に取得した更新日時
     * @return bool  画面起動時より新しい承認履歴があればTrue
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistsNewShoninHistory(string $shokuzaiId, string $updateDateTime): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT * FROM [M_業者企業食材_承認履歴] WITH(NOLOCK)
 WHERE [食材ID] = :shokuzaiId
   AND [更新日時] > :updateDateTime
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shokuzaiId', $shokuzaiId);
        $stmt->bindStrValue('updateDateTime', $updateDateTime);

        return $stmt->selectExistData();
    }

    /**
     * 企業食材（食材）データの取得処理
     *
     * @param string $shokuzaiId      食材ID
     * @param bool   $firstShoninFlag 承認モード かつ (承認ｽﾃｰﾀｽが 一次承認済 または 差し戻し ) のとき TRUE
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectKigyoShokuzaiData(string $shokuzaiId, bool $firstShoninFlag): array
    {
        //SQL構築（食材データ）
        $sql = <<<SQL
SELECT ISNULL([M_企業食材].[企業CD], WK_業者企業食材.[企業CD]) AS kigyoCode
      ,[M_企業].[企業略称] AS kigyoName
      ,ISNULL([M_企業食材].[企業食材CD], WK_業者企業食材.[企業食材CD]) AS kigyoShokuzaiCode
      ,ISNULL([M_企業食材].[企業食材名称], WK_業者企業食材.[企業食材名称]) AS kigyoShokuzaiName
      ,ISNULL([M_企業食材].[企業食材ｶﾅ名称], WK_業者企業食材.[企業食材ｶﾅ名称]) AS kigyoShokuzaiKana
      ,ISNULL([M_企業食材].[半製品区分], 0) AS hanseihinKubun
      ,WK_業者企業食材.[取扱開始日] AS handlingDateStart
      ,WK_業者企業食材.[取扱終了日] AS handlingDateEnd
      ,ISNULL([M_企業食材].[大分類CD], WK_業者企業食材.[大分類CD]) AS daibunruiCode
      ,[M_大分類].[大分類名称] AS daibunruiName
      ,ISNULL([M_企業食材].[中分類CD], WK_業者企業食材.[中分類CD]) AS chubunruiCode
      ,[M_中分類].[中分類名称] AS chubunruiName
      ,ISNULL([M_企業食材].[仕入区分], 0) AS shiireKubun
      ,ISNULL([M_企業食材].[経費区分], 0) AS expensesKubun
      ,WK_業者企業食材.[商品情報管理区分] AS infoKanriKubun
      ,[M_企業食材].[棚番CD] AS tanabanCode
      ,[M_企業食材].[商品区分] AS brandKubun
      ,[M_企業食材].[自社管理項目] AS jishaKanriItem
      ,[M_企業食材].[ロス管理対象区分] AS lossKanriTargetKubun
      ,WK_業者企業食材.[業者CD] AS shiiresakiCode
      ,[M_企業仕入先].[仕入先略称] AS shiiresakiName
      ,WK_業者企業食材.[規格] AS kikakuName
      ,WK_業者企業食材.[規格ｶﾅ名称] AS kikakuKana
      ,[M_企業食材].[調理単位CD] AS cookUnitCode
      ,ISNULL([M_企業食材].[調理倍率], 1) AS cookRate
      ,ISNULL([M_企業食材].[廃棄率], 0) AS lossRate
      ,[M_企業食材].[配送区分] AS deliveryKubun
      ,[M_企業食材].[配送部門CD] AS deliveryBumonCode
      ,[M_店舗].[店舗名称] AS deliveryBumonName
      ,[M_企業食材].[本部発注単位] AS honbuHacchuUnit
      ,ISNULL([M_企業食材].[本部配送ﾊﾟﾀｰﾝCD], 0) AS honbuDeliveryPatternCode
      ,CASE WHEN ISNULL([M_企業食材].[本部配送ﾊﾟﾀｰﾝCD], 0) = 0 THEN '基本配送' ELSE ISNULL([M_配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝ名称], '') END AS honbuDeliveryPatternName
      ,ISNULL([M_企業食材].[本部入数], 0) AS honbuIrisu
      ,[M_企業食材].[本部在庫単位] AS zaikoUnit
      ,[M_企業食材].[新振替単価開始日] AS newChangePriceBeginDate
      ,ISNULL([M_企業食材].[振替単価], 0) AS changePrice
      ,[M_企業食材].[振替単価適用区分] AS changePriceKubun
      ,ISNULL([M_企業食材].[新振替単価], 0) AS newChangePrice
      ,[M_企業食材].[新振替単価適用区分] AS newChangePriceKubun
      ,WK_業者企業食材.[修正日付] AS modifyDate
      ,WK_業者企業食材.[企業反映日付] AS kigyoReflectDate
      ,[M_企業食材].[小分け対象ﾌﾗｸﾞ] AS kowakeTargetFlag
      ,WK_業者企業食材.[不定貫対象区分] AS futeikanTargetKubun
      ,WK_業者企業食材.[伝票明細入力対象区分] AS denpyoMeisaiInputTargetKubun
      ,WK_業者企業食材.[消費税率区分] AS taxRateKubun
      ,ISNULL(WK_業者企業食材.[新消費税区分開始日], '') AS newTaxKubunBeginDate
      ,WK_業者企業食材.[新消費税区分] AS newTaxKubun
      ,ISNULL(WK_業者企業食材.[業者新消費税区分開始日], '') AS newTaxKubunBeginDate_Gyosha
      ,WK_業者企業食材.[業者新消費税区分] AS newTaxKubun_Gyosha
      ,ISNULL(WK_業者企業食材.[食材承認ﾙｰﾄCD], 0) AS shoninRouteCode
      ,ISNULL(WK_業者企業食材.[前回食材承認ﾙｰﾄCD], 0) AS prevShoninRouteCode
      ,ISNULL(WK_業者企業食材.[添付ﾌｧｲﾙID1], 0) AS fileId1
      ,ISNULL(WK_業者企業食材.[添付ﾌｧｲﾙID2], 0) AS fileId2
      ,ISNULL(WK_業者企業食材.[添付ﾌｧｲﾙID3], 0) AS fileId3
      ,ISNULL([M_業者企業食材].[添付ﾌｧｲﾙID1], 0) AS fileId1_Gyosha, ISNULL([M_業者企業食材].[添付ﾌｧｲﾙID2], 0) AS fileId2_Gyosha, ISNULL([M_業者企業食材].[添付ﾌｧｲﾙID3], 0) AS fileId3_Gyosha
      ,[M_企業食材].[削除予定日付] AS deleteDate
      ,CASE WHEN ISNULL([M_企業食材].[削除予定日付], '9999/99/99') = '9999/99/99' THEN 0 ELSE 1 END AS deleteFlag
      ,[M_企業食材].[相場品初期単価] AS soubahinInitialTanka
      ,[M_企業食材].[調理単位2使用区分] AS cookUnitUseKubun2
      ,[M_企業食材].[調理単位2CD] AS cookUnitCode2
      ,[M_企業食材].[調理倍率2] AS cookRate2
      ,[M_企業食材].[廃棄率2] AS lossRate2
      ,[M_企業食材].[調理単位3使用区分] AS cookUnitUseKubun3
      ,[M_企業食材].[調理単位3CD] AS cookUnitCode3
      ,[M_企業食材].[調理倍率3] AS cookRate3
      ,[M_企業食材].[廃棄率3] AS lossRate3
      ,CASE WHEN [M_企業食材].[企業CD] IS NULL THEN 0 ELSE 1 END AS 企業食材存在フラグ
      ,[WK_業者企業食材].[JANCD] AS JANCode
      ,[WK_業者企業食材].[業者JANCD] AS shiiresakiJANCode
  FROM (SELECT * FROM [M_業者企業食材]) AS WK_業者企業食材
 INNER JOIN [M_業者企業食材] WITH(NOLOCK) ON [M_業者企業食材].[食材ID] = WK_業者企業食材.[食材ID]
  LEFT JOIN [M_企業食材] WITH(NOLOCK)
    ON [M_企業食材].[企業CD]     = WK_業者企業食材.[企業CD]
   AND [M_企業食材].[企業食材CD] = WK_業者企業食材.[企業食材CD]
  LEFT JOIN [M_企業] WITH(NOLOCK)
      ON [M_企業].[企業CD]   = [M_企業食材].[企業CD]
  LEFT JOIN [M_大分類] WITH(NOLOCK)
    ON [M_大分類].[企業CD]   = [M_企業食材].[企業CD]
   AND [M_大分類].[大分類CD] = [M_企業食材].[大分類CD]
  LEFT JOIN [M_中分類] WITH(NOLOCK)
    ON [M_中分類].[企業CD]   = [M_企業食材].[企業CD]
   AND [M_中分類].[大分類CD] = [M_企業食材].[大分類CD]
   AND [M_中分類].[中分類CD] = [M_企業食材].[中分類CD]
  LEFT JOIN [M_店舗] WITH(NOLOCK)
    ON [M_店舗].[企業CD] = [M_企業食材].[企業CD]
   AND [M_店舗].[店舗CD] = [M_企業食材].[配送部門CD]
  LEFT JOIN [M_配送ﾊﾟﾀｰﾝ] WITH(NOLOCK)
    ON [M_配送ﾊﾟﾀｰﾝ].[企業CD]      = [M_企業食材].[企業CD]
   AND [M_配送ﾊﾟﾀｰﾝ].[配送部門CD]  = 0
   AND [M_配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD] = [M_企業食材].[本部配送ﾊﾟﾀｰﾝCD]
  LEFT JOIN [M_企業仕入先] WITH(NOLOCK)
    ON [M_企業仕入先].[企業CD]   = WK_業者企業食材.[企業CD]
   AND [M_企業仕入先].[仕入先CD] = WK_業者企業食材.[業者CD]
 WHERE ([M_企業仕入先].[企業CD] IS NOT NULL OR [M_企業食材].[半製品区分] = 1)
   AND WK_業者企業食材.[食材ID] = :shokuzaiId
SQL;
        //テーブル名の置換
        if ($firstShoninFlag) {
            $mainTableName = 'TMP_M_業者企業食材_1次承認';
            $search = 'ISNULL([M_企業食材].[企業食材CD], WK_業者企業食材.[企業食材CD])';
            $replace = 'WK_業者企業食材.[企業食材CD]';
            $sql = str_replace($search, $replace, $sql);
            $search = 'ISNULL([M_企業食材].[企業食材名称], WK_業者企業食材.[企業食材名称])';
            $replace = 'WK_業者企業食材.[企業食材名称]';
            $sql = str_replace($search, $replace, $sql);
            $search = 'ISNULL([M_企業食材].[企業食材ｶﾅ名称], WK_業者企業食材.[企業食材ｶﾅ名称])';
            $replace = 'WK_業者企業食材.[企業食材ｶﾅ名称]';
            $sql = str_replace($search, $replace, $sql);
            $search = 'ISNULL([M_企業食材].[大分類CD], WK_業者企業食材.[大分類CD])';
            $replace = 'WK_業者企業食材.[大分類CD]';
            $sql = str_replace($search, $replace, $sql);
            $search = 'ISNULL([M_企業食材].[中分類CD], WK_業者企業食材.[中分類CD])';
            $replace = 'WK_業者企業食材.[中分類CD]';
            $sql = str_replace($search, $replace, $sql);
        } else {
            $mainTableName = 'M_業者企業食材';
            $search = ',ISNULL([M_業者企業食材].[添付ﾌｧｲﾙID1], 0) AS fileId1_Gyosha, ISNULL([M_業者企業食材].[添付ﾌｧｲﾙID2], 0) AS fileId2_Gyosha, ISNULL([M_業者企業食材].[添付ﾌｧｲﾙID3], 0) AS fileId3_Gyosha';
            $sql = str_replace($search, '', $sql);
            $search = 'INNER JOIN [M_業者企業食材] WITH(NOLOCK) ON [M_業者企業食材].[食材ID] = WK_業者企業食材.[食材ID]';
            $sql = str_replace($search, '', $sql);
        }
        $search = '(SELECT * FROM [M_業者企業食材]) AS WK_業者企業食材';
        $replace = "[$mainTableName] AS WK_業者企業食材 WITH(NOLOCK)";
        $sql = str_replace($search, $replace, $sql);
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shokuzaiId', $shokuzaiId);
        try {
            $result = $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            $result = [];
        }

        //SQL構築（使用区分）
        $sql = <<<SQL
SELECT TOP 1
       CASE WHEN (ISNULL(旧企業食材.[半製品区分], 0) <> 0 OR ISNULL(新企業食材.[半製品区分], 0) <> 0)
               OR 旧企業食材.[企業CD] IS NOT NULL
               OR 新企業食材.[企業CD] IS NOT NULL
               OR EXISTS (
                          SELECT 'X' FROM [M_食材地区単価] AS WK_地区食材 WITH(NOLOCK)
                           WHERE WK_地区食材.[旧食材ID] = WK_業者企業食材.[食材ID]
                              OR WK_地区食材.[新食材ID] = WK_業者企業食材.[食材ID]
                           UNION ALL
                          SELECT 'X' FROM [M_食材店舗単価] AS WK_店舗食材 WITH(NOLOCK)
                           WHERE WK_店舗食材.[旧食材ID] = WK_業者企業食材.[食材ID]
                              OR WK_店舗食材.[新食材ID] = WK_業者企業食材.[食材ID]
                         )
            THEN 1 ELSE 0 END AS useKubun,
       CASE WHEN (ISNULL(旧企業食材.[半製品区分], 0) <> 0 OR ISNULL(新企業食材.[半製品区分], 0) <> 0)
               OR ISNULL(旧企業食材.[新仕入先開始日], '0000/00/00') > REPLACE(CONVERT(VARCHAR, GETDATE(), 120), '-', '/')
               OR ISNULL(新企業食材.[新仕入先開始日], '9999/99/99') < REPLACE(CONVERT(VARCHAR, GETDATE(), 120), '-', '/')
            THEN 1 ELSE 0 END AS currentUseKubun
  FROM (SELECT * FROM [M_業者企業食材]) AS WK_業者企業食材
  LEFT JOIN [M_企業食材] AS 旧企業食材
    ON WK_業者企業食材.[食材ID] = 旧企業食材.[旧食材ID]
  LEFT JOIN [M_企業食材] AS 新企業食材
    ON WK_業者企業食材.[食材ID] = 旧企業食材.[新食材ID]
 WHERE WK_業者企業食材.[食材ID]     = :shokuzaiId
SQL;
        //テーブル名の置換
        if ($firstShoninFlag) {
            $mainTableName = 'TMP_M_業者企業食材_1次承認';
        } else {
            $mainTableName = 'M_業者企業食材';
        }
        $search = '(SELECT * FROM [M_業者企業食材]) AS WK_業者企業食材';
        $replace = "[$mainTableName] AS WK_業者企業食材 WITH(NOLOCK)";
        $sql = str_replace($search, $replace, $sql);
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shokuzaiId', $shokuzaiId);
        try {
            $result += $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            $result += [];
        }

        return $result;
    }

    /**
     * 企業食材（半製品）データの取得処理
     *
     * @param string $kigyoShokuzaiCode 企業食材CD
     * @param string $kigyoCode         企業CD
     * @param bool   $isSVR             True:SVR FALSE:SVR以外
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectHanseihinData(string $kigyoShokuzaiCode, string $kigyoCode, bool $isSVR): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT [M_企業食材].[企業CD] AS kigyoCode
      ,[M_企業].[企業略称] AS kigyoName
      ,[M_企業食材].[企業食材CD] AS kigyoShokuzaiCode
      ,[M_企業食材].[企業食材名称] AS kigyoShokuzaiName
      ,[M_企業食材].[企業食材ｶﾅ名称] AS kigyoShokuzaiKana
      ,[M_企業食材].[半製品区分] AS hanseihinKubun
      ,[M_企業食材].[大分類CD] AS daibunruiCode
      ,[M_大分類].[大分類名称] AS daibunruiName
      ,[M_企業食材].[中分類CD] AS chubunruiCode
      ,[M_中分類].[中分類名称] AS chubunruiName
      ,[M_企業食材].[仕入区分] AS shiireKubun
      ,[M_企業食材].[経費区分] AS expensesKubun
      ,[M_企業食材].[棚番CD] AS tanabanCode
      ,[M_企業食材].[商品区分] AS brandKubun
      ,[M_企業食材].[自社管理項目] AS jishaKanriItem
      ,[M_企業食材].[ロス管理対象区分] AS lossKanriTargetKubun
      ,[M_企業食材].[新半製品開始日] AS newPriceBeginDateHanseihin
      ,[M_企業食材].[半製品原価] AS tankaHanseihin
      ,[M_企業食材].[新半製品原価] AS newTankaHanseihin
      ,[M_企業食材].[調理単位CD] AS cookUnitCode
      ,[M_企業食材].[調理倍率] AS cookRate
      ,[M_企業食材].[廃棄率] AS lossRate
      ,[M_企業食材].[配送区分] AS deliveryKubun
      ,[M_企業食材].[配送部門CD] AS deliveryBumonCode
      ,[M_店舗].[店舗名称] AS deliveryBumonName
      ,[M_企業食材].[本部発注単位] AS honbuHacchuUnit
      ,[M_企業食材].[本部配送ﾊﾟﾀｰﾝCD] AS honbuDeliveryPatternCode
      ,CASE WHEN ISNULL([M_企業食材].[本部配送ﾊﾟﾀｰﾝCD], 0) = 0 THEN '基本配送' ELSE ISNULL([M_配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝ名称], '') END AS honbuDeliveryPatternName
      ,ISNULL([M_企業食材].[本部入数], 0) AS honbuIrisu
      ,[M_企業食材].[本部在庫単位] AS zaikoUnit
      ,[M_企業食材].[新振替単価開始日] AS newChangePriceBeginDate
      ,[M_企業食材].[振替単価] AS changePrice
      ,[M_企業食材].[振替単価適用区分] AS changePriceKubun
      ,[M_企業食材].[新振替単価] AS newChangePrice
      ,[M_企業食材].[新振替単価適用区分] AS newChangePriceKubun
      ,[M_企業食材].[半製品取扱開始日] AS handlingDateStartHanseihin
      ,[M_企業食材].[半製品取扱終了日] AS handlingDateEndHanseihin
      ,[M_企業食材].[小分け対象ﾌﾗｸﾞ] AS kowakeTargetFlag
      ,[M_企業食材].[相場品初期単価] AS soubahinInitialTanka
      ,[M_企業食材].[調理単位2使用区分] AS cookUnitUseKubun2
      ,[M_企業食材].[調理単位2CD] AS cookUnitCode2
      ,[M_企業食材].[調理倍率2] AS cookRate2
      ,[M_企業食材].[廃棄率2] AS lossRate2
      ,[M_企業食材].[調理単位3使用区分] AS cookUnitUseKubun3
      ,[M_企業食材].[調理単位3CD] AS cookUnitCode3
      ,[M_企業食材].[調理倍率3] AS cookRate3
      ,[M_企業食材].[廃棄率3] AS lossRate3
      ,ISNULL([M_企業食材].[半製品添付ﾌｧｲﾙID1], 0) AS fileId1
      ,ISNULL([M_企業食材].[半製品添付ﾌｧｲﾙID2], 0) AS fileId2
      ,ISNULL([M_企業食材].[半製品添付ﾌｧｲﾙID3], 0) AS fileId3
      ,[M_企業食材].[削除予定日付] AS deleteDate
      ,CASE WHEN [M_企業食材].[削除予定日付] = '9999/99/99' THEN 0 ELSE 1 END AS deleteFlag
  FROM [M_企業食材] WITH(NOLOCK)
  LEFT JOIN [M_企業] WITH(NOLOCK)
    ON [M_企業].[企業CD]   = [M_企業食材].[企業CD]
  LEFT JOIN [M_大分類] WITH(NOLOCK)
    ON [M_大分類].[企業CD]   = [M_企業食材].[企業CD]
   AND [M_大分類].[大分類CD] = [M_企業食材].[大分類CD]
  LEFT JOIN [M_中分類] WITH(NOLOCK)
    ON [M_中分類].[企業CD]   = [M_企業食材].[企業CD]
   AND [M_中分類].[大分類CD] = [M_企業食材].[大分類CD]
   AND [M_中分類].[中分類CD] = [M_企業食材].[中分類CD]
  LEFT JOIN [M_店舗] WITH(NOLOCK)
    ON [M_店舗].[企業CD] = [M_企業食材].[企業CD]
   AND [M_店舗].[店舗CD] = [M_企業食材].[配送部門CD]
  LEFT JOIN [M_配送ﾊﾟﾀｰﾝ] WITH(NOLOCK)
    ON [M_配送ﾊﾟﾀｰﾝ].[企業CD]      = [M_企業食材].[企業CD]
   AND [M_配送ﾊﾟﾀｰﾝ].[配送部門CD]  = 0
   AND [M_配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD] = [M_企業食材].[本部配送ﾊﾟﾀｰﾝCD]
 WHERE [M_企業食材].[企業CD] = :kigyoCode
   AND [M_企業食材].[企業食材CD] = :kigyoShokuzaiCode
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        if ($isSVR) {
            $stmt->bindIntValue('kigyoCode', $kigyoCode);
        } else {
            $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        }
        $stmt->bindStrValue('kigyoShokuzaiCode', $kigyoShokuzaiCode);
        try {
            $result = $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            $result = [];
        }
        return $result;
    }

    /**
     * 大・中分類のデータをTMP_M_業者企業食材_1次承認から取得する
     *
     * @param string $shokuzaiId 食材ID
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectBunruiDataByFirstShoninData(string $shokuzaiId): array
    {
        //SQL構築（使用区分）
        $sql = <<<SQL
SELECT [TMP_M_業者企業食材_1次承認].[大分類CD] AS daibunruiCode
      ,[M_大分類].[大分類名称] AS daibunruiName
      ,[TMP_M_業者企業食材_1次承認].[中分類CD] AS chubunruiCode
      ,[M_中分類].[中分類名称] AS chubunruiName
  FROM [TMP_M_業者企業食材_1次承認] WITH(NOLOCK)
 INNER JOIN [M_大分類] WITH(NOLOCK)
    ON [M_大分類].[企業CD] = [TMP_M_業者企業食材_1次承認].[企業CD]
   AND [M_大分類].[大分類CD] = [TMP_M_業者企業食材_1次承認].[大分類CD]
  LEFT JOIN [M_中分類] WITH(NOLOCK)
    ON [M_中分類].[企業CD] = [TMP_M_業者企業食材_1次承認].[企業CD]
   AND [M_大分類].[大分類CD] = [TMP_M_業者企業食材_1次承認].[大分類CD]
   AND [M_中分類].[中分類CD] = [TMP_M_業者企業食材_1次承認].[中分類CD]
 WHERE [TMP_M_業者企業食材_1次承認].[食材ID]     = :shokuzaiId
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shokuzaiId', $shokuzaiId);
        try {
            $result = $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            $result = [
                'daibunruiCode' => '0',
                'daibunruiName' => '',
                'chubunruiCode' => '0',
                'chubunruiName' => '',
            ];
        }

        return $result;
    }

    /**
     * 仕入先側からの申請時点での配送ﾊﾟﾀｰﾝCDを取得する
     *
     * @param string $shokuzaiId 食材ID
     * @return string
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDeliveryPatternByBeforeShonin(string $shokuzaiId): string
    {
        //SQL構築（配送ﾊﾟﾀｰﾝ）
        $sql = <<<SQL
SELECT [M_業者企業食材].[配送ﾊﾟﾀｰﾝCD] AS deliveryPatternCode
  FROM [M_業者企業食材] WITH(NOLOCK)
 WHERE [M_業者企業食材].[食材ID] = :shokuzaiId
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shokuzaiId', $shokuzaiId);
        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return '0';
        }
    }


    /**
     * 業者食材データの取得処理（企業食材無しの場合）
     *
     * @param string   $shokuzaiId      食材ID
     * @param string   $useNPriceKubun  N価使用区分
     * @param DataMode $dataMode        データモード
     * @param bool     $firstShoninFlag 承認モード かつ (承認ｽﾃｰﾀｽが 一次承認済 または 差し戻し ) のとき TRUE
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitException 抽出レコード無し時
     */
    public function selectInsertGyoshaShokuzaiData(string $shokuzaiId, string $useNPriceKubun, DataMode $dataMode, bool $firstShoninFlag): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT WK_業者企業食材.[企業食材名称] AS kigyoShokuzaiName_Gyosha
      ,WK_業者企業食材.[企業食材ｶﾅ名称] AS kigyoShokuzaiKana_Gyosha
      ,WK_業者企業食材.[業者取扱開始日] AS handlingDateStart_Gyosha
      ,WK_業者企業食材.[業者取扱終了日] AS handlingDateEnd_Gyosha
      ,ISNULL([M_大分類].[大分類CD], 0) AS daibunruiCode_Gyosha
      ,ISNULL([M_大分類].[大分類名称], '') AS daibunruiName_Gyosha
      ,ISNULL([M_中分類].[中分類CD], 0) AS chubunruiCode_Gyosha
      ,ISNULL([M_中分類].[中分類名称], '') AS chubunruiName_Gyosha
      ,ISNULL(VM_企業仕入先.[仕入先CD], 0) AS shiiresakiCode_Gyosha
      ,VM_企業仕入先.[仕入先略称] AS shiiresakiName_Gyosha
      ,WK_業者企業食材.[業者食材CD] AS gyoshaShokuzaiCode
      ,WK_業者企業食材.[業者食材名称] AS gyoshaShokuzaiName
      ,WK_業者企業食材.[業者食材ｶﾅ名称] AS gyoshaShokuzaiKana
      ,ISNULL(WK_業者企業食材.[配送ﾊﾟﾀｰﾝCD], 0) AS deliveryPatternCode
      ,CASE WHEN ISNULL(WK_業者企業食材.[配送ﾊﾟﾀｰﾝCD], 0) = 0 THEN '基本配送' ELSE ISNULL([M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝ名称], '') END AS deliveryPatternName
      ,WK_業者企業食材.[温度帯] AS temperatureZone
      ,ISNULL(WK_業者企業食材.[単価単位], 0) AS tankaUnit
      ,ISNULL(WK_業者企業食材.[小数発注], 1) AS decimalHacchu
      ,ISNULL(WK_業者企業食材.[消費税区分], 0) AS taxKubun
      ,ISNULL(WK_業者企業食材.[発注区分], 0) AS hacchuKubun
      ,ISNULL(WK_業者企業食材.[物流区分], 0) AS butsuryuKubun
      ,ISNULL(WK_業者企業食材.[諸口区分], 0) AS shokuchiKubun
      ,ISNULL(WK_業者企業食材.[相場品区分], 0) AS soubahinKubun
      ,ISNULL(WK_業者企業食材.[業者単価単位], 0) AS tankaUnit_Gyosha
      ,ISNULL(WK_業者企業食材.[業者小数発注], 1) AS decimalHacchu_Gyosha
      ,ISNULL(WK_業者企業食材.[業者消費税区分], 0) AS taxKubun_Gyosha
      ,ISNULL(WK_業者企業食材.[業者発注区分], 0) AS hacchuKubun_Gyosha
      ,ISNULL(WK_業者企業食材.[業者物流区分], 0) AS butsuryuKubun_Gyosha
      ,ISNULL(WK_業者企業食材.[業者相場品区分], 0) AS soubahinKubun_Gyosha
      ,CASE WHEN WK_業者企業食材.[登録日付] IS NULL THEN 5 ELSE ISNULL(VM_企業仕入先.発注区分, 0) END AS shiiresakiHacchuKubun
      ,ISNULL(VM_企業仕入先.[業者委任ﾌﾗｸﾞ], 0) AS trustFlag
      ,ISNULL(WK_業者企業食材.[本部旧売価], 0) AS honbuTanka
      ,ISNULL(WK_業者企業食材.[店舗旧売価], 0) AS tenpoTanka
      ,ISNULL(WK_業者企業食材.[店舗旧単価適用区分], 2) AS tenpoTankaKubun
      ,WK_業者企業食材.[新単価開始日] AS newPriceBeginDate
      ,ISNULL(WK_業者企業食材.[業者本部旧売価], 0) AS honbuTanka_Gyosha
      ,ISNULL(WK_業者企業食材.[業者店舗旧売価], 0) AS tenpoTanka_Gyosha
      ,ISNULL(WK_業者企業食材.[業者店舗旧単価適用区分], 2) AS tenpoTankaKubun_Gyosha
      ,WK_業者企業食材.[業者新単価開始日] AS newPriceBeginDate_Gyosha
      ,ISNULL(WK_業者企業食材.[本部新売価], 0) AS newHonbuTanka
      ,ISNULL(WK_業者企業食材.[店舗新売価], 0) AS newTenpoTanka
      ,ISNULL(WK_業者企業食材.[店舗新単価適用区分], 2) AS newTenpoTankaKubun
      ,ISNULL(WK_業者企業食材.[業者本部新売価], 0) AS newHonbuTanka_Gyosha
      ,ISNULL(WK_業者企業食材.[業者店舗新売価], 0) AS newTenpoTanka_Gyosha
      ,ISNULL(WK_業者企業食材.[業者店舗新単価適用区分], 2) AS newTenpoTankaKubun_Gyosha
      ,ISNULL(WK_業者企業食材.[発注単位], 0) AS hacchuUnit
      ,ISNULL(WK_業者企業食材.[発注入数], 1) AS irisu
      ,ISNULL(WK_業者企業食材.[業者発注単位], 0) AS hacchuUnit_Gyosha
      ,ISNULL(WK_業者企業食材.[業者発注入数], 1) AS irisu_Gyosha
      ,WK_業者企業食材.[備考] AS memo
      ,WK_業者企業食材.[業者備考] AS memo_Gyosha
      ,WK_業者企業食材.[前回本部旧売価] AS prevHonbuTanka
      ,WK_業者企業食材.[前回店舗旧売価] AS prevTenpoTanka
      ,WK_業者企業食材.[前回新単価開始日] AS prevNewPriceBeginDate
      ,WK_業者企業食材.[前回本部新売価] AS prevNewHonbuTanka
      ,WK_業者企業食材.[前回店舗新売価] AS prevNewTenpoTanka
      ,WK_業者企業食材.[業者前回本部旧売価] AS prevHonbuTanka_Gyosha
      ,WK_業者企業食材.[業者前回店舗旧売価] AS prevTenpoTanka_Gyosha
      ,WK_業者企業食材.[業者前回新単価開始日] AS prevNewPriceBeginDate_Gyosha
      ,WK_業者企業食材.[業者前回本部新売価] AS prevNewHonbuTanka_Gyosha
      ,WK_業者企業食材.[業者前回店舗新売価] AS prevNewTenpoTanka_Gyosha
      ,0 AS addNewPriceFlag
      ,[WK_業者企業食材].[JANCD] AS JANCode
      ,[WK_業者企業食材].[業者JANCD] AS shiiresakiJANCode
  FROM (SELECT * FROM [M_業者企業食材]) AS WK_業者企業食材
 INNER JOIN (SELECT 0 AS SUB, * FROM [M_業者企業食材]) AS WK_業者企業食材_Sub ON WK_業者企業食材.食材ID = WK_業者企業食材_Sub.食材ID
 INNER JOIN VM_企業仕入先
    ON VM_企業仕入先.[企業CD]   = WK_業者企業食材.[企業CD]
   AND VM_企業仕入先.[仕入先CD] = WK_業者企業食材.[業者CD]
  LEFT JOIN (SELECT 0 AS 大分類CD, 0 AS 大分類名称) AS M_大分類 ON 1 = 1 LEFT JOIN (SELECT 0 AS 中分類CD, 0 AS 中分類名称) AS M_中分類 ON 1 = 1
  LEFT JOIN [M_仕入先配送ﾊﾟﾀｰﾝ] WITH(NOLOCK)
    ON [M_仕入先配送ﾊﾟﾀｰﾝ].[企業CD]      = WK_業者企業食材.[企業CD]
   AND [M_仕入先配送ﾊﾟﾀｰﾝ].[仕入先CD]    = WK_業者企業食材.[業者CD]
   AND [M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD] = WK_業者企業食材.[配送ﾊﾟﾀｰﾝCD]
 WHERE WK_業者企業食材.[食材ID] = :shokuzaiId
SQL;
        //テーブル名と新単価追加フラグの取得値、分類情報の取得元の置換
        if ($firstShoninFlag) {
            $mainTableName = 'TMP_M_業者企業食材_1次承認';
            $search = ',0 AS addNewPriceFlag';
            $replace = ',WK_業者企業食材.[新単価作成フラグ] AS addNewPriceFlag';
            $sql = str_replace($search, $replace, $sql);
            $search = 'LEFT JOIN (SELECT 0 AS 大分類CD, 0 AS 大分類名称) AS M_大分類 ON 1 = 1 LEFT JOIN (SELECT 0 AS 中分類CD, 0 AS 中分類名称) AS M_中分類 ON 1 = 1';
            $bunruiSql = <<<PARTS
  LEFT JOIN [M_大分類] WITH(NOLOCK)
    ON [M_大分類].[企業CD]   = WK_業者企業食材_Sub.[企業CD]
   AND [M_大分類].[大分類CD] = WK_業者企業食材_Sub.[大分類CD]
  LEFT JOIN [M_中分類] WITH(NOLOCK)
    ON [M_中分類].[企業CD]   = WK_業者企業食材_Sub.[企業CD]
   AND [M_中分類].[大分類CD] = WK_業者企業食材_Sub.[大分類CD]
   AND [M_中分類].[中分類CD] = WK_業者企業食材_Sub.[中分類CD]
PARTS;
            $sql = str_replace($search, $bunruiSql, $sql);
        } else {
            $mainTableName = 'M_業者企業食材';
            //WK_業者企業食材_Subは不要（Subでない方が既にM_業者企業食材のため）
            $search = 'INNER JOIN (SELECT 0 AS SUB, * FROM [M_業者企業食材]) AS WK_業者企業食材_Sub ON WK_業者企業食材.食材ID = WK_業者企業食材_Sub.食材ID';
            $sql = str_replace($search, '', $sql);
            $search = 'LEFT JOIN (SELECT 0 AS 大分類CD, 0 AS 大分類名称) AS M_大分類 ON 1 = 1 LEFT JOIN (SELECT 0 AS 中分類CD, 0 AS 中分類名称) AS M_中分類 ON 1 = 1';
            $bunruiSql = <<<PARTS
  LEFT JOIN [M_大分類] WITH(NOLOCK)
    ON [M_大分類].[企業CD]   = WK_業者企業食材.[企業CD]
   AND [M_大分類].[大分類CD] = WK_業者企業食材.[大分類CD]
  LEFT JOIN [M_中分類] WITH(NOLOCK)
    ON [M_中分類].[企業CD]   = WK_業者企業食材.[企業CD]
   AND [M_中分類].[大分類CD] = WK_業者企業食材.[大分類CD]
   AND [M_中分類].[中分類CD] = WK_業者企業食材.[中分類CD]
PARTS;
            $sql = str_replace($search, $bunruiSql, $sql);
        }
        $search = '(SELECT * FROM [M_業者企業食材]) AS WK_業者企業食材';
        $replace = "[$mainTableName] AS WK_業者企業食材 WITH(NOLOCK)";
        $sql = str_replace($search, $replace, $sql);
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shokuzaiId', $shokuzaiId);
        try {
            $result = $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            throw new AspitException('該当の食材は、他のユーザーによりデータが削除されています。');
        }

        if ($useNPriceKubun) {
            $result += $this->selectNPriceData($shokuzaiId, $firstShoninFlag, $dataMode);
        }
        return $result;
    }

    /**
     * 業者食材データの取得処理（企業食材データ有りの場合）
     *
     * @param string   $shokuzaiId      食材ID
     * @param string   $useNPriceKubun  N価使用区分
     * @param DataMode $dataMode        データモード
     * @param bool     $firstShoninFlag 承認モード かつ (承認ｽﾃｰﾀｽが 一次承認済 または 差し戻し ) のとき TRUE
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitException 抽出レコード無し時
     */
    public function selectUpdateGyoshaShokuzaiData(string $shokuzaiId, string $useNPriceKubun, DataMode $dataMode, bool $firstShoninFlag): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT CASE WHEN VM_企業仕入先.[業者委任ﾌﾗｸﾞ] = 1 THEN WK_業者企業食材.[企業食材名称] ELSE [M_企業食材].[企業食材名称] END AS kigyoShokuzaiName_Gyosha
      ,CASE WHEN VM_企業仕入先.[業者委任ﾌﾗｸﾞ] = 1 THEN WK_業者企業食材.[企業食材ｶﾅ名称] ELSE [M_企業食材].[企業食材ｶﾅ名称] END AS kigyoShokuzaiKana_Gyosha
      ,WK_業者企業食材.[業者取扱開始日] AS handlingDateStart_Gyosha, WK_業者企業食材.[業者取扱終了日] AS handlingDateEnd_Gyosha
      ,CASE WHEN VM_企業仕入先.[業者委任ﾌﾗｸﾞ] = 1 THEN WK_業者企業食材.[大分類CD] ELSE [M_企業食材].[大分類CD] END AS daibunruiCode_Gyosha
      ,[M_大分類].[大分類名称] AS daibunruiName_Gyosha
      ,CASE WHEN VM_企業仕入先.[業者委任ﾌﾗｸﾞ] = 1 THEN WK_業者企業食材.[中分類CD] ELSE [M_企業食材].[中分類CD] END AS chubunruiCode_Gyosha
      ,[M_中分類].[中分類名称] AS chubunruiName_Gyosha
      ,ISNULL(VM_企業仕入先.[仕入先CD], 0) AS shiiresakiCode_Gyosha
      ,VM_企業仕入先.[仕入先略称] AS shiiresakiName_Gyosha
      ,WK_業者企業食材.[業者食材CD] AS gyoshaShokuzaiCode
      ,WK_業者企業食材.[業者食材名称] AS gyoshaShokuzaiName
      ,WK_業者企業食材.[業者食材ｶﾅ名称] AS gyoshaShokuzaiKana
      ,ISNULL(WK_業者企業食材.[配送ﾊﾟﾀｰﾝCD], 0) AS deliveryPatternCode
      ,CASE WHEN ISNULL(WK_業者企業食材.[配送ﾊﾟﾀｰﾝCD], 0) = 0 THEN '基本配送' ELSE ISNULL([M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝ名称], '') END AS deliveryPatternName
      ,WK_業者企業食材.[温度帯] AS temperatureZone
      ,ISNULL(WK_業者企業食材.[単価単位], 0) AS tankaUnit_1st
      ,ISNULL(WK_業者企業食材.[小数発注], 1) AS decimalHacchu_1st
      ,ISNULL(WK_業者企業食材.[消費税区分], 0) AS taxKubun_1st
      ,ISNULL(WK_業者企業食材.[発注区分], 0) AS hacchuKubun_1st
      ,ISNULL(WK_業者企業食材.[物流区分], 0) AS butsuryuKubun_1st
      ,ISNULL(WK_業者企業食材.[相場品区分], 0) AS soubahinKubun_1st
      ,ISNULL(WK_業者企業食材.[本部旧売価], 0) AS honbuTanka_1st
      ,ISNULL(WK_業者企業食材.[店舗旧売価], 0) AS tenpoTanka_1st
      ,ISNULL(WK_業者企業食材.[店舗旧単価適用区分], 2) AS tenpoTankaKubun_1st
      ,WK_業者企業食材.[新単価開始日] AS newPriceBeginDate_1st
      ,ISNULL(WK_業者企業食材.[本部新売価], 0) AS newHonbuTanka_1st
      ,ISNULL(WK_業者企業食材.[店舗新売価], 0) AS newTenpoTanka_1st
      ,ISNULL(WK_業者企業食材.[店舗新単価適用区分], 2) AS newTenpoTankaKubun_1st
      ,ISNULL(WK_業者企業食材.[発注単位], 0) AS hacchuUnit_1st
      ,ISNULL(WK_業者企業食材.[発注入数], 1) AS irisu_1st
      ,WK_業者企業食材.[備考] AS memo_1st
      ,WK_業者企業食材.[前回本部旧売価] AS prevHonbuTanka_1st
      ,WK_業者企業食材.[前回店舗旧売価] AS prevTenpoTanka_1st
      ,WK_業者企業食材.[前回新単価開始日] AS prevNewPriceBeginDate_1st
      ,WK_業者企業食材.[前回本部新売価] AS prevNewHonbuTanka_1st
      ,WK_業者企業食材.[前回店舗新売価] AS prevNewTenpoTanka_1st
      ,ISNULL(WK_業者企業食材.[諸口区分], 0) AS shokuchiKubun
      ,CASE WHEN WK_業者企業食材.[登録日付] IS NULL THEN 5 ELSE ISNULL(VM_企業仕入先.発注区分, 0) END AS shiiresakiHacchuKubun
      ,ISNULL(VM_企業仕入先.[業者委任ﾌﾗｸﾞ], 0) AS trustFlag
      ,0 AS 単価情報
      ,WK_業者企業食材.[業者前回本部旧売価] AS prevHonbuTanka_2nd
      ,WK_業者企業食材.[業者前回店舗旧売価] AS prevTenpoTanka_2nd
      ,WK_業者企業食材.[業者前回新単価開始日] AS prevNewPriceBeginDate_2nd
      ,WK_業者企業食材.[業者前回本部新売価] AS prevNewHonbuTanka_2nd
      ,WK_業者企業食材.[業者前回店舗新売価] AS prevNewTenpoTanka_2nd
      ,0 AS addNewPriceFlag
      ,[WK_業者企業食材].[JANCD] AS JANCode
      ,[WK_業者企業食材].[業者JANCD] AS shiiresakiJANCode
  FROM (SELECT * FROM [M_業者企業食材]) AS WK_業者企業食材
 INNER JOIN (SELECT 0 AS SUB, * FROM [M_業者企業食材]) AS WK_業者企業食材_Sub ON WK_業者企業食材.食材ID = WK_業者企業食材_Sub.食材ID
 INNER JOIN [M_企業食材] WITH(NOLOCK)
    ON [M_企業食材].[企業CD]     = WK_業者企業食材.[企業CD]
   AND [M_企業食材].[企業食材CD] = WK_業者企業食材.[企業食材CD]
 INNER JOIN VM_企業仕入先
    ON VM_企業仕入先.[企業CD]   = WK_業者企業食材.[企業CD]
   AND VM_企業仕入先.[仕入先CD] = WK_業者企業食材.[業者CD]
  LEFT JOIN [M_大分類] WITH(NOLOCK)
    ON [M_大分類].[企業CD]   = WK_業者企業食材.[企業CD]
   AND [M_大分類].[大分類CD] = CASE WHEN VM_企業仕入先.[業者委任ﾌﾗｸﾞ] = 1 THEN WK_業者企業食材.[大分類CD] ELSE [M_企業食材].[大分類CD] END
  LEFT JOIN [M_中分類] WITH(NOLOCK)
    ON [M_中分類].[企業CD]   = WK_業者企業食材.[企業CD]
   AND [M_中分類].[大分類CD] = CASE WHEN VM_企業仕入先.[業者委任ﾌﾗｸﾞ] = 1 THEN WK_業者企業食材.[大分類CD] ELSE [M_企業食材].[大分類CD] END
   AND [M_中分類].[中分類CD] = CASE WHEN VM_企業仕入先.[業者委任ﾌﾗｸﾞ] = 1 THEN WK_業者企業食材.[中分類CD] ELSE [M_企業食材].[中分類CD] END
  LEFT JOIN [M_仕入先配送ﾊﾟﾀｰﾝ] WITH(NOLOCK)
    ON [M_仕入先配送ﾊﾟﾀｰﾝ].[企業CD]      = WK_業者企業食材.[企業CD]
   AND [M_仕入先配送ﾊﾟﾀｰﾝ].[仕入先CD]    = WK_業者企業食材.[業者CD]
   AND [M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD] = WK_業者企業食材.[配送ﾊﾟﾀｰﾝCD]
 WHERE WK_業者企業食材.[食材ID] = :shokuzaiId
SQL;
        //テーブル名と新単価追加フラグの取得値の置換
        if ($firstShoninFlag) {
            //新単価作成フラグの取得が必要
            $search = ',0 AS addNewPriceFlag';
            $replace = ',WK_業者企業食材.[新単価作成フラグ] AS addNewPriceFlag';
            $sql = str_replace($search, $replace, $sql);
            //[M_業者企業食材].[＊＊＊]を現在の単価情報として扱う
            $search = ',0 AS 単価情報';
            $tankaSql = <<<PARTS
      ,ISNULL(WK_業者企業食材_Sub.[単価単位], 0) AS tankaUnit_2nd
      ,ISNULL(WK_業者企業食材_Sub.[小数発注], 1) AS decimalHacchu_2nd
      ,ISNULL(WK_業者企業食材_Sub.[消費税区分], 0) AS taxKubun_2nd
      ,ISNULL(WK_業者企業食材_Sub.[発注区分], 0) AS hacchuKubun_2nd
      ,ISNULL(WK_業者企業食材_Sub.[物流区分], 0) AS butsuryuKubun_2nd
      ,ISNULL(WK_業者企業食材_Sub.[相場品区分], 0) AS soubahinKubun_2nd
      ,ISNULL(WK_業者企業食材_Sub.[本部旧売価], 0) AS honbuTanka_2nd
      ,ISNULL(WK_業者企業食材_Sub.[店舗旧売価], 0) AS tenpoTanka_2nd
      ,ISNULL(WK_業者企業食材_Sub.[店舗旧単価適用区分], 2) AS tenpoTankaKubun_2nd
      ,WK_業者企業食材_Sub.[新単価開始日] AS newPriceBeginDate_2nd
      ,ISNULL(WK_業者企業食材_Sub.[本部新売価], 0) AS newHonbuTanka_2nd
      ,ISNULL(WK_業者企業食材_Sub.[店舗新売価], 0) AS newTenpoTanka_2nd
      ,ISNULL(WK_業者企業食材_Sub.[店舗新単価適用区分], 2) AS newTenpoTankaKubun_2nd
      ,ISNULL(WK_業者企業食材_Sub.[発注単位], 0) AS hacchuUnit_2nd
      ,ISNULL(WK_業者企業食材_Sub.[発注入数], 1) AS irisu_2nd
      ,WK_業者企業食材_Sub.[備考] AS memo_2nd
PARTS;
            $sql = str_replace($search, $tankaSql, $sql);
            $search = ',WK_業者企業食材.[業者取扱開始日] AS handlingDateStart_Gyosha, WK_業者企業食材.[業者取扱終了日] AS handlingDateEnd_Gyosha';
            $replace = ',WK_業者企業食材_Sub.[取扱開始日] AS handlingDateStart_Gyosha, WK_業者企業食材_Sub.[取扱終了日] AS handlingDateEnd_Gyosha';
            $sql = str_replace($search, $replace, $sql);
            $mainTableName = 'TMP_M_業者企業食材_1次承認';
        } else {
            //WK_業者企業食材_Subは不要（Subでない方が既にM_業者企業食材のため）
            $search = 'INNER JOIN (SELECT 0 AS SUB, * FROM [M_業者企業食材]) AS WK_業者企業食材_Sub ON WK_業者企業食材.食材ID = WK_業者企業食材_Sub.食材ID';
            $sql = str_replace($search, '', $sql);
            //[M_業者企業食材].[業者＊＊＊]を業者側の単価情報として扱う
            $search = ',0 AS 単価情報';
            $tankaSql = <<<PARTS
      ,ISNULL(WK_業者企業食材.[業者単価単位], 0) AS tankaUnit_2nd
      ,ISNULL(WK_業者企業食材.[業者小数発注], 1) AS decimalHacchu_2nd
      ,ISNULL(WK_業者企業食材.[業者消費税区分], 0) AS taxKubun_2nd
      ,ISNULL(WK_業者企業食材.[業者発注区分], 0) AS hacchuKubun_2nd
      ,ISNULL(WK_業者企業食材.[業者物流区分], 0) AS butsuryuKubun_2nd
      ,ISNULL(WK_業者企業食材.[業者相場品区分], 0) AS soubahinKubun_2nd
      ,ISNULL(WK_業者企業食材.[業者本部旧売価], 0) AS honbuTanka_2nd
      ,ISNULL(WK_業者企業食材.[業者店舗旧売価], 0) AS tenpoTanka_2nd
      ,ISNULL(WK_業者企業食材.[業者店舗旧単価適用区分], 2) AS tenpoTankaKubun_2nd
      ,WK_業者企業食材.[業者新単価開始日] AS newPriceBeginDate_2nd
      ,ISNULL(WK_業者企業食材.[業者本部新売価], 0) AS newHonbuTanka_2nd
      ,ISNULL(WK_業者企業食材.[業者店舗新売価], 0) AS newTenpoTanka_2nd
      ,ISNULL(WK_業者企業食材.[業者店舗新単価適用区分], 2) AS newTenpoTankaKubun_2nd
      ,ISNULL(WK_業者企業食材.[業者発注単位], 0) AS hacchuUnit_2nd
      ,ISNULL(WK_業者企業食材.[業者発注入数], 1) AS irisu_2nd
      ,WK_業者企業食材.[業者備考] AS memo_2nd
PARTS;
            $sql = str_replace($search, $tankaSql, $sql);
            $mainTableName = 'M_業者企業食材';
        }
        $search = '(SELECT * FROM [M_業者企業食材]) AS WK_業者企業食材';
        $replace = "[$mainTableName] AS WK_業者企業食材 WITH(NOLOCK)";
        $sql = str_replace($search, $replace, $sql);
        //SQL置換
        if (in_array($dataMode->getOriginalDataMode(), [DataMode::INSERT_EXISTS, DataMode::UPDATE]) && !$firstShoninFlag) {
            //承認（企業食材あり）の場合、業者設定が入力（左側）、企業設定が設定値（右側）になる
            $sql = str_replace('_1st', '_Gyosha', $sql);
            $sql = str_replace('_2nd', '', $sql);
        } else {
            //上記以外の場合、企業設定が入力（左側）、業者設定が設定値（右側）になる
            $sql = str_replace('_1st', '', $sql);
            $sql = str_replace('_2nd', '_Gyosha', $sql);
            //承認でなければ業者委任フラグの考慮は必要無い
            $search = 'CASE WHEN VM_企業仕入先.[業者委任ﾌﾗｸﾞ] = 1 THEN WK_業者企業食材.[企業食材名称] ELSE [M_企業食材].[企業食材名称] END';
            $replace = '[M_企業食材].[企業食材名称]';
            $sql = str_replace($search, $replace, $sql);
            $search = 'CASE WHEN VM_企業仕入先.[業者委任ﾌﾗｸﾞ] = 1 THEN WK_業者企業食材.[企業食材ｶﾅ名称] ELSE [M_企業食材].[企業食材ｶﾅ名称] END';
            $replace = '[M_企業食材].[企業食材ｶﾅ名称]';
            $sql = str_replace($search, $replace, $sql);
            $search = 'CASE WHEN VM_企業仕入先.[業者委任ﾌﾗｸﾞ] = 1 THEN WK_業者企業食材.[大分類CD] ELSE [M_企業食材].[大分類CD] END';
            $replace = '[M_企業食材].[大分類CD]';
            $sql = str_replace($search, $replace, $sql);
            $search = 'CASE WHEN VM_企業仕入先.[業者委任ﾌﾗｸﾞ] = 1 THEN WK_業者企業食材.[中分類CD] ELSE [M_企業食材].[中分類CD] END';
            $replace = '[M_企業食材].[中分類CD]';
            $sql = str_replace($search, $replace, $sql);
        }
        if ($dataMode->getCurrentDataMode() === DataMode::UPDATE) {
            $search = 'ISNULL([M_業者企業食材].[店舗旧単価適用区分], 2)';
            $replace = 'ISNULL([M_業者企業食材].[業者店舗旧単価適用区分], 2)';
            $sql = str_replace($search, $replace, $sql);
            $search = 'ISNULL([M_業者企業食材].[店舗新単価適用区分], 2)';
            $replace = 'ISNULL([M_業者企業食材].[業者店舗新単価適用区分], 2)';
            $sql = str_replace($search, $replace, $sql);
        }
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shokuzaiId', $shokuzaiId);
        try {
            $result = $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            throw new AspitException('該当の食材は、他のユーザーによりデータが削除されています。');
        }

        if ($useNPriceKubun) {
            $result += $this->selectNPriceData($shokuzaiId, $firstShoninFlag, $dataMode);
        }
        return $result;
    }

    /**
     * 業者食材データの存在チェック
     *
     * @param string $shokuzaiId 食材ID
     * @return bool
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistsGyoshaShokuzaiData(string $shokuzaiId): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT * FROM [M_業者企業食材] WITH(NOLOCK)
 WHERE [食材ID] = :shokuzaiId
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shokuzaiId', $shokuzaiId);
        return $stmt->selectExistData();
    }

    /**
     * 業者の更新食材データの取得処理（N価データ）
     *
     * @param string   $shokuzaiId      食材ID
     * @param bool     $firstShoninFlag 承認モード かつ (承認ｽﾃｰﾀｽが 一次承認済 または 差し戻し ) のとき TRUE
     * @param DataMode $dataMode        データモード
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitException 抽出レコード無し時
     */
    private function selectNPriceData(string $shokuzaiId, bool $firstShoninFlag, DataMode $dataMode): array
    {
        $result = [];
        //SQL構築
        $sql = <<<SQL
SELECT 1 AS settingFlag2
      ,ISNULL(WK_業者企業食材_単価.[本部旧売価], 0) AS honbuTanka_1st2
      ,ISNULL(WK_業者企業食材_単価.[店舗旧売価], 0) AS tenpoTanka_1st2
      ,ISNULL(WK_業者企業食材_単価.[店舗旧単価適用区分], 2) AS tenpoTankaKubun_1st2
      ,ISNULL(WK_業者企業食材_単価.[本部新売価], 0) AS newHonbuTanka_1st2
      ,ISNULL(WK_業者企業食材_単価.[店舗新売価], 0) AS newTenpoTanka_1st2
      ,ISNULL(WK_業者企業食材_単価.[店舗新単価適用区分], 2) AS newTenpoTankaKubun_1st2
      ,ISNULL(WK_業者企業食材_単価.[発注単位], 0) AS hacchuUnit_1st2
      ,ISNULL(WK_業者企業食材_単価.[発注入数], 1) AS irisu_1st2
      ,WK_業者企業食材_単価.[備考] AS memo_1st2
      ,WK_業者企業食材_単価.[前回本部旧売価] AS prevHonbuTanka_1st2
      ,WK_業者企業食材_単価.[前回店舗旧売価] AS prevTenpoTanka_1st2
      ,WK_業者企業食材_単価.[前回本部新売価] AS prevNewHonbuTanka_1st2
      ,WK_業者企業食材_単価.[前回店舗新売価] AS prevNewTenpoTanka_1st2
      ,0 AS 単価情報
      ,WK_業者企業食材_単価.[業者前回本部旧売価] AS prevHonbuTanka_2nd2
      ,WK_業者企業食材_単価.[業者前回店舗旧売価] AS prevTenpoTanka_2nd2
      ,WK_業者企業食材_単価.[業者前回本部新売価] AS prevNewHonbuTanka_2nd2
      ,WK_業者企業食材_単価.[業者前回店舗新売価] AS prevNewTenpoTanka_2nd2
  FROM (SELECT * FROM [M_業者企業食材_単価]) AS WK_業者企業食材_単価
 INNER JOIN (SELECT 0 AS SUB, * FROM [M_業者企業食材_単価]) AS WK_業者企業食材_単価_Sub ON WK_業者企業食材_単価.食材ID = WK_業者企業食材_単価_Sub.食材ID
 WHERE WK_業者企業食材_単価.[食材ID] = :shokuzaiId
   AND WK_業者企業食材_単価.[食材ID枝番] = :NPriceIndex
SQL;
        //テーブル名の置換
        if ($firstShoninFlag) {
            //[M_業者企業食材].[＊＊＊]を現在の単価情報として扱う
            $search = ',0 AS 単価情報';
            $tankaSql = <<<PARTS
      ,ISNULL(WK_業者企業食材_単価_Sub.[本部旧売価], 0) AS honbuTanka_2nd2
      ,ISNULL(WK_業者企業食材_単価_Sub.[店舗旧売価], 0) AS tenpoTanka_2nd2
      ,ISNULL(WK_業者企業食材_単価_Sub.[店舗旧単価適用区分], 2) AS tenpoTankaKubun_2nd2
      ,ISNULL(WK_業者企業食材_単価_Sub.[本部新売価], 0) AS newHonbuTanka_2nd2
      ,ISNULL(WK_業者企業食材_単価_Sub.[店舗新売価], 0) AS newTenpoTanka_2nd2
      ,ISNULL(WK_業者企業食材_単価_Sub.[店舗新単価適用区分], 2) AS newTenpoTankaKubun_2nd2
      ,ISNULL(WK_業者企業食材_単価_Sub.[発注単位], 0) AS hacchuUnit_2nd2
      ,ISNULL(WK_業者企業食材_単価_Sub.[発注入数], 1) AS irisu_2nd2
      ,WK_業者企業食材_単価_Sub.[備考] AS memo_2nd2
PARTS;
            $sql = str_replace($search, $tankaSql, $sql);
            $mainTableName = 'TMP_M_業者企業食材_単価_1次承認';
        } else {
            //WK_業者企業食材_単価_Subは不要（Subでない方が既にM_業者企業食材のため）
            $search = 'INNER JOIN (SELECT 0 AS SUB, * FROM [M_業者企業食材_単価]) AS WK_業者企業食材_単価_Sub ON WK_業者企業食材_単価.食材ID = WK_業者企業食材_単価_Sub.食材ID';
            $sql = str_replace($search, '', $sql);
            //[M_業者企業食材_単価].[業者＊＊＊]を業者側の単価情報として扱う
            $search = ',0 AS 単価情報';
            $tankaSql = <<<PARTS
      ,ISNULL(WK_業者企業食材_単価.[業者本部旧売価], 0) AS honbuTanka_2nd2
      ,ISNULL(WK_業者企業食材_単価.[業者店舗旧売価], 0) AS tenpoTanka_2nd2
      ,ISNULL(WK_業者企業食材_単価.[業者店舗旧単価適用区分], 2) AS tenpoTankaKubun_2nd2
      ,ISNULL(WK_業者企業食材_単価.[業者本部新売価], 0) AS newHonbuTanka_2nd2
      ,ISNULL(WK_業者企業食材_単価.[業者店舗新売価], 0) AS newTenpoTanka_2nd2
      ,ISNULL(WK_業者企業食材_単価.[業者店舗新単価適用区分], 2) AS newTenpoTankaKubun_2nd2
      ,ISNULL(WK_業者企業食材_単価.[業者発注単位], 0) AS hacchuUnit_2nd2
      ,ISNULL(WK_業者企業食材_単価.[業者発注入数], 1) AS irisu_2nd2
      ,WK_業者企業食材_単価.[業者備考] AS memo_2nd2
PARTS;
            $sql = str_replace($search, $tankaSql, $sql);
            $mainTableName = 'M_業者企業食材_単価';
        }
        $search = '(SELECT * FROM [M_業者企業食材_単価]) AS WK_業者企業食材_単価';
        $replace = "[$mainTableName] AS WK_業者企業食材_単価 WITH(NOLOCK)";
        $sql = str_replace($search, $replace, $sql);
        //SQL置換
        if (in_array($dataMode->getOriginalDataMode(), [DataMode::INSERT_EXISTS, DataMode::UPDATE]) && !$firstShoninFlag) {
            //承認（企業食材あり）の場合、業者設定が入力（左側）、企業設定が設定値（右側）になる
            $sql = str_replace('_1st', '_Gyosha', $sql);
            $sql = str_replace('_2nd', '', $sql);
        } else {
            //上記以外の場合、企業設定が入力（左側）、業者設定が設定値（右側）になる
            $sql = str_replace('_1st', '', $sql);
            $sql = str_replace('_2nd', '_Gyosha', $sql);
        }
        //SQL実行（2価）
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shokuzaiId', $shokuzaiId);
        $stmt->bindIntValue('NPriceIndex', 2);
        try {
            $result += $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            $result += [];
        }
        //SQL構築
        $sql = <<<SQL
SELECT 1 AS settingFlag3
      ,ISNULL(WK_業者企業食材_単価.[本部旧売価], 0) AS honbuTanka_1st3
      ,ISNULL(WK_業者企業食材_単価.[店舗旧売価], 0) AS tenpoTanka_1st3
      ,ISNULL(WK_業者企業食材_単価.[店舗旧単価適用区分], 3) AS tenpoTankaKubun_1st3
      ,ISNULL(WK_業者企業食材_単価.[本部新売価], 0) AS newHonbuTanka_1st3
      ,ISNULL(WK_業者企業食材_単価.[店舗新売価], 0) AS newTenpoTanka_1st3
      ,ISNULL(WK_業者企業食材_単価.[店舗新単価適用区分], 3) AS newTenpoTankaKubun_1st3
      ,ISNULL(WK_業者企業食材_単価.[発注単位], 0) AS hacchuUnit_1st3
      ,ISNULL(WK_業者企業食材_単価.[発注入数], 1) AS irisu_1st3
      ,WK_業者企業食材_単価.[備考] AS memo_1st3
      ,WK_業者企業食材_単価.[前回本部旧売価] AS prevHonbuTanka_1st3
      ,WK_業者企業食材_単価.[前回店舗旧売価] AS prevTenpoTanka_1st3
      ,WK_業者企業食材_単価.[前回本部新売価] AS prevNewHonbuTanka_1st3
      ,WK_業者企業食材_単価.[前回店舗新売価] AS prevNewTenpoTanka_1st3
      ,0 AS 単価情報
      ,WK_業者企業食材_単価.[業者前回本部旧売価] AS prevHonbuTanka_2nd3
      ,WK_業者企業食材_単価.[業者前回店舗旧売価] AS prevTenpoTanka_2nd3
      ,WK_業者企業食材_単価.[業者前回本部新売価] AS prevNewHonbuTanka_2nd3
      ,WK_業者企業食材_単価.[業者前回店舗新売価] AS prevNewTenpoTanka_2nd3
  FROM (SELECT * FROM [M_業者企業食材_単価]) AS WK_業者企業食材_単価
 INNER JOIN (SELECT 0 AS SUB, * FROM [M_業者企業食材_単価]) AS WK_業者企業食材_単価_Sub ON WK_業者企業食材_単価.食材ID = WK_業者企業食材_単価_Sub.食材ID AND WK_業者企業食材_単価.食材ID枝番 = WK_業者企業食材_単価_Sub.食材ID枝番
 WHERE WK_業者企業食材_単価.[食材ID] = :shokuzaiId
   AND WK_業者企業食材_単価.[食材ID枝番] = :NPriceIndex
SQL;
        //テーブル名の置換
        if ($firstShoninFlag) {
            //[M_業者企業食材].[＊＊＊]を現在の単価情報として扱う
            $search = ',0 AS 単価情報';
            $tankaSql = <<<PARTS
      ,ISNULL(WK_業者企業食材_単価_Sub.[本部旧売価], 0) AS honbuTanka_2nd3
      ,ISNULL(WK_業者企業食材_単価_Sub.[店舗旧売価], 0) AS tenpoTanka_2nd3
      ,ISNULL(WK_業者企業食材_単価_Sub.[店舗旧単価適用区分], 3) AS tenpoTankaKubun_2nd3
      ,ISNULL(WK_業者企業食材_単価_Sub.[本部新売価], 0) AS newHonbuTanka_2nd3
      ,ISNULL(WK_業者企業食材_単価_Sub.[店舗新売価], 0) AS newTenpoTanka_2nd3
      ,ISNULL(WK_業者企業食材_単価_Sub.[店舗新単価適用区分], 3) AS newTenpoTankaKubun_2nd3
      ,ISNULL(WK_業者企業食材_単価_Sub.[発注単位], 0) AS hacchuUnit_2nd3
      ,ISNULL(WK_業者企業食材_単価_Sub.[発注入数], 1) AS irisu_2nd3
      ,WK_業者企業食材_単価_Sub.[備考] AS memo_2nd3
PARTS;
            $sql = str_replace($search, $tankaSql, $sql);
            $mainTableName = 'TMP_M_業者企業食材_単価_1次承認';
        } else {
            //WK_業者企業食材_単価_Subは不要（Subでない方が既にM_業者企業食材のため）
            $search = 'INNER JOIN (SELECT 0 AS SUB, * FROM [M_業者企業食材_単価]) AS WK_業者企業食材_単価_Sub ON WK_業者企業食材_単価.食材ID = WK_業者企業食材_単価_Sub.食材ID AND WK_業者企業食材_単価.食材ID枝番 = WK_業者企業食材_単価_Sub.食材ID枝番';
            $sql = str_replace($search, '', $sql);
            //[M_業者企業食材].[業者＊＊＊]を業者側の単価情報として扱う
            $search = ',0 AS 単価情報';
            $tankaSql = <<<PARTS
      ,ISNULL(WK_業者企業食材_単価.[業者本部旧売価], 0) AS honbuTanka_2nd3
      ,ISNULL(WK_業者企業食材_単価.[業者店舗旧売価], 0) AS tenpoTanka_2nd3
      ,ISNULL(WK_業者企業食材_単価.[業者店舗旧単価適用区分], 3) AS tenpoTankaKubun_2nd3
      ,ISNULL(WK_業者企業食材_単価.[業者本部新売価], 0) AS newHonbuTanka_2nd3
      ,ISNULL(WK_業者企業食材_単価.[業者店舗新売価], 0) AS newTenpoTanka_2nd3
      ,ISNULL(WK_業者企業食材_単価.[業者店舗新単価適用区分], 3) AS newTenpoTankaKubun_2nd3
      ,ISNULL(WK_業者企業食材_単価.[業者発注単位], 0) AS hacchuUnit_2nd3
      ,ISNULL(WK_業者企業食材_単価.[業者発注入数], 1) AS irisu_2nd3
      ,WK_業者企業食材_単価.[業者備考] AS memo_2nd3
PARTS;
            $sql = str_replace($search, $tankaSql, $sql);
            $mainTableName = 'M_業者企業食材_単価';
        }
        $search = '(SELECT * FROM [M_業者企業食材_単価]) AS WK_業者企業食材_単価';
        $replace = "[$mainTableName] AS WK_業者企業食材_単価 WITH(NOLOCK)";
        $sql = str_replace($search, $replace, $sql);
        //SQL置換
        if (in_array($dataMode->getOriginalDataMode(), [DataMode::INSERT_EXISTS, DataMode::UPDATE]) && !$firstShoninFlag) {
            //承認（企業食材あり）の場合、業者設定が入力（左側）、企業設定が設定値（右側）になる
            $sql = str_replace('_1st', '_Gyosha', $sql);
            $sql = str_replace('_2nd', '', $sql);
        } else {
            //上記以外の場合、企業設定が入力（左側）、業者設定が設定値（右側）になる
            $sql = str_replace('_1st', '', $sql);
            $sql = str_replace('_2nd', '_Gyosha', $sql);
        }
        //SQL実行（3価）
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shokuzaiId', $shokuzaiId);
        $stmt->bindIntValue('NPriceIndex', 3);
        try {
            $result += $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            $result += [];
        }
        return $result;
    }

    /**
     * FDB関連データの取得処理
     *
     * @param string $shiiresakiCode     仕入先CD
     * @param string $gyoshaShokuzaiCode 業者食材CD
     * @param string $kigyoCode          企業CD
     * @param bool   $isSVR              True:SVR FALSE:SVR以外
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public
    function selectFDBData(string $shiiresakiCode, string $gyoshaShokuzaiCode, string $kigyoCode, bool $isSVR): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT [M_FDB商品関連_企業].[メーカーコード] AS makerCode
      ,[M_FDB商品関連_企業].[メーカープライベートコード] AS makerPrivateCode
      ,[M_FDB商品関連_企業].[共通商品コード] AS commonShohinCode
      ,[M_FDB商品関連_企業].[ITFコード] AS ITFCode
      ,[M_FDB商品関連_企業].[FDBFLG] AS FDBFLG
      ,[M_FDB商品関連_企業].[TBLFLG] AS TBLFLG
      ,0 AS qualityNonPublicFlag
      ,0 AS priceNonPublicFlag
      ,CASE WHEN [M_FDB商品関連_企業].[TBLFLG] = 0 THEN 1 ELSE 0 END AS showItemInfoDisplayFlag
  FROM [M_FDB商品関連_企業]
 WHERE [M_FDB商品関連_企業].[企業CD] = :kigyoCode
   AND [M_FDB商品関連_企業].[業者CD] = :shiiresakiCode
   AND [M_FDB商品関連_企業].[業者食材CD] = :gyoshaShokuzaiCode
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        if ($isSVR) {
            $stmt->bindIntValue('kigyoCode', $kigyoCode);
        } else {
            $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        }
        $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
        $stmt->bindStrValue('gyoshaShokuzaiCode', $gyoshaShokuzaiCode);
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //SQL構築（上記SQLで取得レコードが無かった場合のみ）
            $sql = <<<SQL
SELECT [M_FDB商品関連].[メーカーコード] AS makerCode
      ,[M_FDB商品関連].[メーカープライベートコード] AS makerPrivateCode
      ,[M_FDB商品関連].[共通商品コード] AS commonShohinCode
      ,[M_FDB商品関連].[ITFコード] AS ITFCode
      ,[M_FDB商品関連].[FDBFLG] AS FDBFLG
      ,0 AS TBLFLG
      ,[M_FDB公開商品].[品質非公開ﾌﾗｸﾞ] AS qualityNonPublicFlag
      ,[M_FDB公開商品].[価格非公開ﾌﾗｸﾞ] AS priceNonPublicFlag
      ,1 AS showItemInfoDisplayFlag
  FROM [M_FDB公開商品] WITH(NOLOCK)
 INNER JOIN (
       SELECT [M_FDB商品関連].*
         FROM [M_FDB商品関連] WITH(NOLOCK)
        WHERE EXISTS (
              SELECT * FROM [M_FDB商品関連] AS WK_TBL WITH(NOLOCK)
               WHERE [M_FDB商品関連].[業者CD] = WK_TBL.[業者CD]
                 AND [M_FDB商品関連].[業者食材CD] = WK_TBL.[業者食材CD]
                 AND (   WK_TBL.[企業CD] = :kigyoCode_1
                      OR WK_TBL.[企業CD] = 0)
              HAVING [M_FDB商品関連].[企業CD] = MAX(WK_TBL.[企業CD])
        )
          AND [M_FDB商品関連].[業者CD] = :shiiresakiCode
          AND [M_FDB商品関連].[業者食材CD] = :gyoshaShokuzaiCode
 )  AS [M_FDB商品関連]
    ON [M_FDB公開商品].[業者CD] = CASE WHEN [M_FDB商品関連].[FDBFLG] = 1 THEN 0 ELSE [M_FDB商品関連].[業者CD] END
   AND [M_FDB公開商品].[メーカーコード] = [M_FDB商品関連].[メーカーコード]
   AND [M_FDB公開商品].[メーカープライベートコード] = [M_FDB商品関連].[メーカープライベートコード]
   AND [M_FDB公開商品].[共通商品コード] = [M_FDB商品関連].[共通商品コード]
  LEFT JOIN [M_FDBASPIT使用期間] WITH(NOLOCK)
    ON [M_FDB公開商品].[業者CD] = [M_FDBASPIT使用期間].[業者CD]
   AND [M_FDB公開商品].[メーカーコード] = [M_FDBASPIT使用期間].[メーカーコード]
   AND [M_FDB公開商品].[メーカープライベートコード] = [M_FDBASPIT使用期間].[メーカープライベートコード]
   AND [M_FDB公開商品].[共通商品コード] = [M_FDBASPIT使用期間].[共通商品コード]
 WHERE (   [M_FDB公開商品].[企業CD] = 0
        OR [M_FDB公開商品].[企業CD] = :kigyoCode_2)
   AND CASE WHEN ISNULL([M_FDBASPIT使用期間].[ASPIT使用開始日], '') = '' THEN '0000/00/00' ELSE [M_FDBASPIT使用期間].[ASPIT使用開始日] END <= :dateTimeNow
   AND CASE WHEN ISNULL([M_FDBASPIT使用期間].[ASPIT使用終了日], '') = '' THEN '9999/99/99' ELSE [M_FDBASPIT使用期間].[ASPIT使用終了日] END >= :dateTimeOneYearAgo
SQL;
            //SQL実行
            $now = date_create_immutable('today')->format(DateTimeUtility::DATE);
            $oneYearAgo = DateTimeUtility::modifySameDay('today', '-1 year')->format(DateTimeUtility::DATE);
            $stmt = $this->prepare($sql);
            if ($isSVR) {
                $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
                $stmt->bindIntValue('kigyoCode_2', $kigyoCode);
            } else {
                $stmt->bindIntValue('kigyoCode_1', $this->getAspitSession()->workComCode());
                $stmt->bindIntValue('kigyoCode_2', $this->getAspitSession()->workComCode());
            }
            $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
            $stmt->bindStrValue('gyoshaShokuzaiCode', $gyoshaShokuzaiCode);
            $stmt->bindStrValue('dateTimeNow', $now);
            $stmt->bindStrValue('dateTimeOneYearAgo', $oneYearAgo);
            try {
                return $stmt->selectFirstRow();
            } catch (AspitNoRecordException $e) {
                return [];
            }
        }
    }

    /**
     * 仕入先追加配送パターンの取得
     *
     * @param string $shokuzaiId      食材ID
     * @param bool   $firstShoninFlag 承認モード かつ (承認ｽﾃｰﾀｽが 一次承認済 または 差し戻し ) のとき TRUE
     * @param string $kigyoCode       企業CD
     * @param bool   $isSVR           True:SVR FALSE:SVR以外
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public
    function selectShiiresakiAddedDeliveryPatternList(string $shokuzaiId, bool $firstShoninFlag, string $kigyoCode, bool $isSVR): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT [M_仕入先追加配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD]
      ,CASE WHEN [M_仕入先追加配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD] = 0 THEN '基本配送' ELSE ISNULL([M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝ名称], '') END AS [配送ﾊﾟﾀｰﾝ名称]
  FROM [M_仕入先追加配送ﾊﾟﾀｰﾝ] WITH(NOLOCK)
  LEFT JOIN [M_仕入先配送ﾊﾟﾀｰﾝ] WITH(NOLOCK)
    ON [M_仕入先配送ﾊﾟﾀｰﾝ].[企業CD] = :kigyoCode
   AND [M_仕入先配送ﾊﾟﾀｰﾝ].[仕入先CD] = [M_仕入先追加配送ﾊﾟﾀｰﾝ].[仕入先CD]
   AND [M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD] = [M_仕入先追加配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD]
 WHERE [M_仕入先追加配送ﾊﾟﾀｰﾝ].[食材ID] = :shokuzaiId
SQL;
        if ($firstShoninFlag) {
            $search = '[M_仕入先追加配送ﾊﾟﾀｰﾝ]';
            $replace = '[TMP_M_仕入先追加配送ﾊﾟﾀｰﾝ_1次承認]';
            $sql = str_replace($search, $replace, $sql);
        }
        //SQL実行
        $stmt = $this->prepare($sql);
        if ($isSVR) {
            $stmt->bindIntValue('kigyoCode', $kigyoCode);
        } else {
            $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        }
        $stmt->bindIntValue('shokuzaiId', $shokuzaiId);
        return $stmt->selectArrayData();
    }

    /**
     * 配送部門追加配送パターンの取得
     *
     * @param string $kigyoShokuzaiCode 企業食材CD
     * @param string $kigyoCode         企業CD
     * @param bool   $isSVR             True:SVR FALSE:SVR以外
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public
    function selectDeliveryBumonAddedDeliveryPatternList(string $kigyoShokuzaiCode, string $kigyoCode, bool $isSVR): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT DISTINCT
       [M_配送部門追加配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD]
      ,CASE WHEN [M_配送部門追加配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD] = 0 THEN '基本配送' ELSE ISNULL([M_配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝ名称], '') END AS [配送ﾊﾟﾀｰﾝ名称]
  FROM [M_配送部門追加配送ﾊﾟﾀｰﾝ] WITH(NOLOCK)
  LEFT JOIN [M_配送ﾊﾟﾀｰﾝ] WITH(NOLOCK)
    ON [M_配送ﾊﾟﾀｰﾝ].[企業CD] = [M_配送部門追加配送ﾊﾟﾀｰﾝ].[企業CD]
   AND [M_配送ﾊﾟﾀｰﾝ].[配送部門CD] = 0
   AND [M_配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD] = [M_配送部門追加配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD]
 WHERE [M_配送部門追加配送ﾊﾟﾀｰﾝ].[企業CD] = :kigyoCode
   AND [M_配送部門追加配送ﾊﾟﾀｰﾝ].[企業食材CD] = :kigyoShokuzaiCode
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        if ($isSVR) {
            $stmt->bindIntValue('kigyoCode', $kigyoCode);
        } else {
            $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        }
        $stmt->bindStrValue('kigyoShokuzaiCode', $kigyoShokuzaiCode);
        return $stmt->selectArrayData();
    }

    /**
     * 配送部門追加配送パターンの取得（セレクトボックス生成用）
     *
     * @param bool   $layerFlag 追加配送パターンレイヤからの呼び出し時 true
     * @param string $kigyoCode 企業CD
     * @param bool   $isSVR     True:SVR FALSE:SVR以外
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDeliveryBumonAddedDeliveryPatternListForSelectbox(bool $layerFlag, string $kigyoCode, bool $isSVR): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT DISTINCT
       [配送ﾊﾟﾀｰﾝCD] AS code
      ,[配送ﾊﾟﾀｰﾝ名称] AS name
  FROM [M_配送ﾊﾟﾀｰﾝ] WITH(NOLOCK)
 WHERE [M_配送ﾊﾟﾀｰﾝ].[企業CD] = :kigyoCode
   AND [M_配送ﾊﾟﾀｰﾝ].[配送部門CD] = 0
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        if ($isSVR) {
            $stmt->bindIntValue('kigyoCode', $kigyoCode);
        } else {
            $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        }
        if ($layerFlag) {
            $return = [0 => ['code' => '0', 'name' => '基本配送']];
            return array_merge($return, $stmt->selectArrayData());
        } else {
            $return = [0 => '基本配送'];
            foreach ($stmt->selectArrayData() as $data) {
                $return[$data['code']] = $data['name'];
            }
            return $return;
        }
    }

    /**
     * 添付ファイル名取得
     *
     * @param array $shokuzaiData 食材データ
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public
    function selectFileName(array $shokuzaiData): array
    {
        $fileId1 = (int)$shokuzaiData['企業食材']['fileId1'];
        $fileId2 = (int)$shokuzaiData['企業食材']['fileId2'];
        $fileId3 = (int)$shokuzaiData['企業食材']['fileId3'];
        $fileId1_Gyosha = (int)$shokuzaiData['企業食材']['fileId1_Gyosha'];
        $fileId2_Gyosha = (int)$shokuzaiData['企業食材']['fileId2_Gyosha'];
        $fileId3_Gyosha = (int)$shokuzaiData['企業食材']['fileId3_Gyosha'];
        //SQL構築
        $sql = <<<SQL
SELECT ISNULL([M_食材添付ﾌｧｲﾙ].[添付ファイルID], 0)
      ,ISNULL([M_食材添付ﾌｧｲﾙ].[表示ファイル名], '')
  FROM [M_食材添付ﾌｧｲﾙ] WITH(NOLOCK)
 WHERE [M_食材添付ﾌｧｲﾙ].[添付ファイルID] IN (:fileId1, :fileId2, :fileId3, :fileId1_Gyosha, :fileId2_Gyosha, :fileId3_Gyosha)
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('fileId1', $fileId1);
        $stmt->bindIntValue('fileId2', $fileId2);
        $stmt->bindIntValue('fileId3', $fileId3);
        $stmt->bindIntValue('fileId1_Gyosha', $fileId1_Gyosha);
        $stmt->bindIntValue('fileId2_Gyosha', $fileId2_Gyosha);
        $stmt->bindIntValue('fileId3_Gyosha', $fileId3_Gyosha);

        $result = $stmt->selectKeyValueData();
        if ($result) {
            return [
                'fileName1'        => key_exists($fileId1, $result) ? $result[$fileId1] : '',
                'fileName2'        => key_exists($fileId2, $result) ? $result[$fileId2] : '',
                'fileName3'        => key_exists($fileId3, $result) ? $result[$fileId3] : '',
                'fileName1_Gyosha' => key_exists($fileId1_Gyosha, $result) ? $result[$fileId1_Gyosha] : '',
                'fileName2_Gyosha' => key_exists($fileId2_Gyosha, $result) ? $result[$fileId2_Gyosha] : '',
                'fileName3_Gyosha' => key_exists($fileId3_Gyosha, $result) ? $result[$fileId3_Gyosha] : '',
            ];
        } else {
            return [];
        }
    }

    /**
     * 仕入先データ取得
     *
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public
    function selectShiiresakiData(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT [仕入先CD]
      ,[仕入先略称]
  FROM [M_企業仕入先] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
   AND NOT EXISTS (
                   SELECT * FROM [M_食材登録ﾙｰﾙ] WITH(NOLOCK)
                    WHERE [M_食材登録ﾙｰﾙ].[企業CD]   = [M_企業仕入先].[企業CD]
                      AND [M_食材登録ﾙｰﾙ].[仕入先CD] = [M_企業仕入先].[仕入先CD]
                      AND [M_食材登録ﾙｰﾙ].[新規登録権限区分] = 2
                    UNION ALL
                   SELECT * FROM [M_食材登録ﾙｰﾙ] WITH(NOLOCK)
                    WHERE [M_食材登録ﾙｰﾙ].[企業CD]   = [M_企業仕入先].[企業CD]
                      AND [M_食材登録ﾙｰﾙ].[仕入先CD] = 0
                      AND [M_食材登録ﾙｰﾙ].[新規登録権限区分] = 2
                      AND NOT EXISTS (
                                      SELECT * FROM [M_食材登録ﾙｰﾙ] AS 特定ﾙｰﾙ WITH(NOLOCK)
                                       WHERE 特定ﾙｰﾙ.[企業CD]   = [M_企業仕入先].[企業CD]
                                         AND 特定ﾙｰﾙ.[仕入先CD] = [M_企業仕入先].[仕入先CD]
                                     )
                  )
 ORDER BY [仕入先CD]
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        return $stmt->selectKeyValueData();
    }

    /**
     * 承認ルート設定から承認権限の有無を取得する
     *
     * @param string $shoninRouteCode  承認ﾙｰﾄCD
     * @param int    $shoninRouteKubun 承認段階
     * @param string $kigyoCode        企業CD
     * @param bool   $isSVR            True:SVR FALSE:SVR以外
     * @return string 0:承認権限無し、1:承認権限あり
     * @throws AspitDatabaseException DBエラー発生時
     */
    public
    function selectShoninAuthority(string $shoninRouteCode, int $shoninRouteKubun, string $kigyoCode, bool $isSVR): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT * FROM [M_食材承認ルート設定] WITH(NOLOCK)
 INNER JOIN [M_食材承認担当ユーザ関連付け] WITH(NOLOCK)
    ON [M_食材承認担当ユーザ関連付け].[企業CD]         = [M_食材承認ルート設定].[企業CD]
   AND [M_食材承認担当ユーザ関連付け].[食材承認担当CD] = [M_食材承認ルート設定].[食材承認担当CD]
 WHERE [M_食材承認ルート設定].[企業CD]                 = :kigyoCode
   AND [M_食材承認ルート設定].[食材承認ﾙｰﾄCD]          = :shoninRouteCode
   AND [M_食材承認ルート設定].[承認段階]               = :shoninRouteKubun
   AND [M_食材承認担当ユーザ関連付け].[関連付けﾕｰｻﾞID] = :userId
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        if ($isSVR) {
            $stmt->bindIntValue('kigyoCode', $kigyoCode);
        } else {
            $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        }
        $stmt->bindIntValue('shoninRouteCode', $shoninRouteCode);
        $stmt->bindIntValue('shoninRouteKubun', $shoninRouteKubun);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        return $stmt->selectExistData() ? '1' : '0';
    }

    /**
     * 棚番データ取得
     *
     * @param string $kigyoCode 企業CD
     * @param bool   $isSVR     True:SVR FALSE:SVR以外
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public
    function selectTanabanData(string $kigyoCode, bool $isSVR): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT [棚番CD]
      ,[棚番名称]
  FROM [M_棚番] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
 ORDER BY [棚番CD]
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        if ($isSVR) {
            $stmt->bindIntValue('kigyoCode', $kigyoCode);
        } else {
            $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        }
        return $stmt->selectKeyValueData();
    }

    /**
     * 却下理由テンプレートの取得
     *
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectRejectedReasonTemplate(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT [却下理由全文]
      ,[却下理由省略表示]
  FROM [M_却下理由テンプレート] WITH(NOLOCK)
 ORDER BY [却下理由CD]
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        return $stmt->selectKeyValueData();
    }

    /**
     * 各種処理前の入力チェック処理
     *
     * @param array    $requestData                  画面引継値
     * @param array    $shokuzaiData                 食材データ
     * @param DataMode $dataMode                     データモード
     * @param array    $errorDeliveryPatternList     配送パターン変更時の発注締前データあり配送パターンのリスト（参照渡し）
     * @param array    $multiGyoshaKigyoShokuzaiData 複数業者CD、業者食材CD登録データ（参照渡し）
     * @param bool     $isSVR                        True:SVR FALSE:SVR以外
     * @param bool     $isAutoNumberRange            範囲にしたがって自動付番するか（承認処理時のみ必要。規定値False）
     * @return DataMode $dataMode 変更後のDataMode
     * @throws AspitDatabaseException DBエラー時
     * @throws AspitException         入力チェックNG時（エラーコードからjs側でメッセージを決定するのでメッセージは空）
     * @see BaseAspitFoodController
     */
    public function validateInputData(array $requestData, array $shokuzaiData, DataMode $dataMode, array &$errorDeliveryPatternList,
                                      array &$multiGyoshaKigyoShokuzaiData, bool $isSVR, bool $isAutoNumberRange = false): DataMode
    {
        if ($requestData['hidShokuzaiId'] !== '0') {
            //M_業者企業食材の存在チェック
            if (!$this->selectExistsGyoshaShokuzaiData($requestData['hidShokuzaiId'])) {
                throw new AspitException('', CODE_TMF430_ERROR_DELETED_SHIIRE_SHOKUZAI);
            }
        }
        switch ($requestData['hidShoriMode']) {
            case ShoriMode::SHONIN:
                //承認ステータスの再取得
                $tempShoninData = $this->selectShoninStatus($requestData['hidShokuzaiId']);
                //（承認時）１．企業食材の存在チェック
                if ($this->selectExistsKigyoShokuzai($shokuzaiData['企業食材']['kigyoShokuzaiCode'], $requestData['hidShokuzaiId'], $isAutoNumberRange)) {
                    if ($isAutoNumberRange && !in_array($requestData['executeButtonId'], ['commandRemand', 'commandReject']) &&
                        ($dataMode->getCurrentDataMode() === DataMode::INSERT_NOT_EXISTS)) {
                        //範囲指定による自動付番時に企業食材CDの重複となった場合、再付番を実施（却下、差し戻し時は処理不要）
                        throw new AspitException('', CODE_TMF430_ERROR_REGISTERED_KIGYO_SHOKUZAI);
                    } elseif ($dataMode->getCurrentDataMode() === DataMode::INSERT_NOT_EXISTS) {
                        //新規登録（企業食材有り）に変更
                        $dataMode->setDataMode(DataMode::INSERT_EXISTS);
                    }
                } else {
                    if ($dataMode->getCurrentDataMode() !== DataMode::INSERT_NOT_EXISTS) {
                        //削除済みエラー
                        throw new AspitException('', CODE_TMF430_ERROR_DELETED);
                    }
                }
                //（承認時）２．承認状態検証
                switch ($tempShoninData['ステータス']) {
                    case ShoninStatus::REJECTED_INSERT:
                    case ShoninStatus::REJECTED_UPDATE:
                        //却下済みエラー
                        throw new AspitException('', CODE_TMF430_ERROR_REJECTED);
                    case ShoninStatus::UNAPPROVED_INSERT:
                    case ShoninStatus::UNAPPROVED_UPDATE:
                        //エラー無し
                        break;
                    case ShoninStatus::FIRST_APPROVED_INSERT:
                    case ShoninStatus::FIRST_APPROVED_UPDATE:
                        if ($requestData['executeButtonId'] === 'commandConfirmFirstShonin' || $requestData['executeButtonId'] === 'commandFirstShonin') {
                            //一次承認済みの場合、一次承認処理は承認済みエラー
                            throw new AspitException('', CODE_TMF430_ERROR_FIRST_APPROVED);
                        }
                        //上記以外はエラー無し
                        break;
                    case ShoninStatus::REMANDED_INSERT:
                    case ShoninStatus::REMANDED_UPDATE:
                        if ($requestData['executeButtonId'] === 'commandConfirmRemand' || $requestData['executeButtonId'] === 'commandRemand') {
                            //差し戻し済みの場合、差し戻し処理は差し戻し済みエラー
                            throw new AspitException('', CODE_TMF430_ERROR_REMANDED);
                        }
                        //上記以外はエラー無し
                        break;
                    default:
                        //承認済みエラー
                        throw new AspitException('', CODE_TMF430_ERROR_APPROVED);
                }
                switch ($this->selectValidateShoninStatus($requestData['hidShokuzaiId'])) {
                    case '1':
                        //承認済みエラー
                        throw new AspitException('', CODE_TMF430_ERROR_APPROVED);
                    case '':
                        //仕入先食材削除エラー
                        throw new AspitException('', CODE_TMF430_ERROR_DELETED_SHIIRE_SHOKUZAI);
                }
                //（承認時）３．承認履歴の更新日付チェック
                if ($this->selectExistsNewShoninHistory($requestData['hidShokuzaiId'], $requestData['updateDateTime'])) {
                    throw new AspitException('', CODE_TMF430_ERROR_NEW_SHONIN_HISTORY);
                }
                //（承認時）３．相場品使用区分チェック
                if ($shokuzaiData['業者企業食材']['shokuchiKubun'] === ShokuchiKubun::NORMAL &&
                    $shokuzaiData['業者企業食材']['soubahinKubun'] !== SoubahinKubun::NORMAL) {
                    //諸口区分が 一般 または 相場品区分が 相場品 の場合チェック実施
                    $kigyoShiiresaki = $this->selectKigyoShiiresakiData($shokuzaiData['企業食材']['shiiresakiCode']);
                    switch ($kigyoShiiresaki['soubahinUseKubun']) {
                        case '0':
                            //相場品使用不可エラー
                            throw new AspitException('', CODE_TMF430_ERROR_DISABLED_SOUBAHIN);
                        case '':
                            //仕入先削除エラー
                            throw new AspitException('', CODE_TMF430_ERROR_DELETED_SHIIRESAKI);
                    }
                }
                //（承認時）４．業者企業食材の存在チェック
                if ((int)$shokuzaiData['業者企業食材']['shiiresakiHacchuKubun'] > 2) {
                    //仕入先発注区分が FAX or 未参加 の場合チェック実施
                    if ($this->selectExistsGyoshaKigyoShokuzai($shokuzaiData, $requestData['hidShokuzaiId'])) {
                        //重複エラー
                        throw new AspitException('', CODE_TMF430_ERROR_REGISTERED_SHIIRE_SHOKUZAI);
                    }
                }
                //（承認時）５．N価設定チェック
                if ($requestData['defaultSettingFlag2'] === '1' && $requestData['settingFlag2'] === '0') {
                    if ($this->selectExistsNPriceData($requestData['hidShokuzaiId'], '2')) {
                        //設定有り
                        throw new AspitException('', CODE_TMF430_ERROR_SET_N_PRICE);
                    }
                }
                if ($requestData['defaultSettingFlag3'] === '1' && $requestData['settingFlag3'] === '0') {
                    if ($this->selectExistsNPriceData($requestData['hidShokuzaiId'], '3')) {
                        //設定有り
                        throw new AspitException('', CODE_TMF430_ERROR_SET_N_PRICE);
                    }
                }
                if (in_array($requestData['executeButtonId'], ['commandConfirmShonin', 'commandConfirmFinalShonin'])) {
                    //（承認時）６．複数業者CD、業者食材CD登録チェック
                    $multiGyoshaKigyoShokuzaiData = $this->selectExistsMultiGyoshaKigyoShokuzaiCode($shokuzaiData,
                        $dataMode->getCurrentDataMode() === DataMode::INSERT_EXISTS || $dataMode->getCurrentDataMode() === DataMode::UPDATE);
                }
                //（承認時）７．発注締前の配送パターンの存在チェック
                $existsHonbuDeliveryPattern = false;
                $errorDeliveryPatternList = $this->selectExistsNotHacchuShimeDeliveryPattern($shokuzaiData, $existsHonbuDeliveryPattern);
                if ($errorDeliveryPatternList) {
                    if (!$existsHonbuDeliveryPattern && $this->selectExistsDeliveryPatternChangeControl($this->getAspitSession()->workComCode(), $shokuzaiData['企業食材']['shiiresakiCode'])) {
                        //対象に本部配送パターンが含まれない かつ 設定から外した配送パターンに、発注締前の配送パターンのデータが存在（承認可能）
                        // ⇒ このエラーによる警告画面から遷移してきている場合は正常扱いとする。そうでない場合、警告画面を表示する。
                        if ($requestData['isDeliveryPatternChangeControl'] !== "1") {
                            throw new AspitException('', CODE_TMF430_WARNING_DELIVERY_PATTERN);
                        }
                    } else {
                        //設定から外した配送パターンに、発注締前の配送パターンのデータが存在（承認不可）
                        $multiGyoshaKigyoShokuzaiData = []; //承認不可のため、複数業者CD、業者食材登録の警告表示は不要なので無効化する
                        throw new AspitException('', CODE_TMF430_ERROR_DELIVERY_PATTERN);
                    }
                }
                break;
            case ShoriMode::UPDATE_SHOKUZAI:
                //（食材更新時）１．企業食材の存在チェック
                if ($this->selectExistsKigyoShokuzai($shokuzaiData['企業食材']['kigyoShokuzaiCode'], $requestData['hidShokuzaiId'], $isAutoNumberRange)) {
                    if ($dataMode->getCurrentDataMode() === DataMode::INSERT_NOT_EXISTS_FROM_TMF480) {
                        //重複エラー
                        throw new AspitException('', CODE_TMF430_ERROR_REGISTERED_KIGYO_SHOKUZAI);
                    }
                } else {
                    if ($dataMode->getCurrentDataMode() !== DataMode::INSERT_NOT_EXISTS_FROM_TMF480) {
                        //削除済みエラー
                        throw new AspitException('', CODE_TMF430_ERROR_DELETED);
                    }
                }
                //（食材更新時）２．相場品使用区分チェック
                if ($shokuzaiData['業者企業食材']['shokuchiKubun'] === ShokuchiKubun::NORMAL &&
                    $shokuzaiData['業者企業食材']['soubahinKubun'] !== SoubahinKubun::NORMAL) {
                    //諸口区分が 一般 または 相場品区分が 相場品 の場合チェック実施
                    $kigyoShiiresaki = $this->selectKigyoShiiresakiData($shokuzaiData['企業食材']['shiiresakiCode']);
                    switch ($kigyoShiiresaki['soubahinUseKubun']) {
                        case '0':
                            //相場品使用不可エラー
                            throw new AspitException('', CODE_TMF430_ERROR_DISABLED_SOUBAHIN);
                        case '':
                            //仕入先割込み削除エラー
                            throw new AspitException('', CODE_TMF430_ERROR_DELETED_SHIIRESAKI);
                    }
                }
                //（食材更新時）３．業者企業食材の存在チェック
                if ((int)$shokuzaiData['業者企業食材']['shiiresakiHacchuKubun'] > 2) {
                    //仕入先発注区分が FAX or 未参加 の場合チェック実施
                    if ($this->selectExistsGyoshaKigyoShokuzai($shokuzaiData, $requestData['hidShokuzaiId'])) {
                        //重複エラー
                        throw new AspitException('', CODE_TMF430_ERROR_REGISTERED_SHIIRE_SHOKUZAI);
                    }
                }
                //（食材更新時）４．食材地区単価、食材店舗単価設定チェック
                if ($requestData['executeButtonId'] === 'commandConfirmDelete' || $requestData['executeButtonId'] === 'commandDelete') {
                    //削除処理の場合のみチェック実施
                    if ($this->selectExistsShokuzaiTanka($shokuzaiData)) {
                        //設定有り
                        throw new AspitException('', CODE_TMF430_ERROR_SET_PRICE);
                    }
                    //（食材更新時）５．企業食材の使用実績存在チェック
                    if ($this->selectExistsKigyoShokuzaiUsingData($shokuzaiData)) {
                        //使用実績有り
                        throw new AspitException('', CODE_TMF430_ERROR_USED);
                    }
                } else {
                    //（食材更新時）６．N価設定チェック（削除時は４でチェック済みなので、削除以外の場合のみ）
                    if ($requestData['defaultSettingFlag2'] === '1' && $requestData['settingFlag2'] === '0') {
                        if ($this->selectExistsNPriceData($requestData['hidShokuzaiId'], '2')) {
                            //設定有り
                            throw new AspitException('', CODE_TMF430_ERROR_SET_N_PRICE);
                        }
                    }
                    if ($requestData['defaultSettingFlag3'] === '1' && $requestData['settingFlag3'] === '0') {
                        if ($this->selectExistsNPriceData($requestData['hidShokuzaiId'], '3')) {
                            //設定有り
                            throw new AspitException('', CODE_TMF430_ERROR_SET_N_PRICE);
                        }
                    }
                }
                //（食材更新時）７．発注締前の配送パターンの存在チェック
                $existsHonbuDeliveryPattern = false;
                $errorDeliveryPatternList = $this->selectExistsNotHacchuShimeDeliveryPattern($shokuzaiData, $existsHonbuDeliveryPattern);
                if ($errorDeliveryPatternList) {
                    if (!$existsHonbuDeliveryPattern && $this->selectExistsDeliveryPatternChangeControl($this->getAspitSession()->workComCode(), $shokuzaiData['企業食材']['shiiresakiCode'])) {
                        //対象に本部配送パターンが含まれない かつ 設定から外した配送パターンに、発注締前の配送パターンのデータが存在（更新可能）
                        // ⇒ このエラーによる警告画面から遷移してきている場合は正常扱いとする。そうでない場合、警告画面を表示する。
                        if ($requestData['isDeliveryPatternChangeControl'] !== "1") {
                            throw new AspitException('', CODE_TMF430_WARNING_DELIVERY_PATTERN);
                        }
                    } else {
                        //設定から外した配送パターンに、発注締前の配送パターンのデータが存在（更新不可）
                        throw new AspitException('', CODE_TMF430_ERROR_DELIVERY_PATTERN);
                    }
                }
                break;
            case ShoriMode::UPDATE_HANSEIHIN:
                //（半製品更新時）１．企業食材の存在チェック
                if (!$this->selectExistsKigyoShokuzai($shokuzaiData['企業食材']['kigyoShokuzaiCode'], $requestData['hidShokuzaiId'], $isAutoNumberRange)) {
                    //削除済みエラー
                    throw new AspitException('', CODE_TMF430_ERROR_DELETED);
                }
                if ($requestData['executeButtonId'] === 'commandConfirmDelete' || $requestData['executeButtonId'] === 'commandDelete') {
                    //（半製品更新時）２．企業食材の使用実績存在チェック
                    if ($this->selectExistsKigyoShokuzaiUsingData($shokuzaiData)) {
                        //使用実績有り
                        throw new AspitException('', CODE_TMF430_ERROR_USED);
                    }
                }
                //（半製品更新時）３．発注締前の配送パターンの存在チェック
                $errorDeliveryPatternList = $this->selectExistsNotHacchuShimeDeliveryPattern($shokuzaiData);
                if ($errorDeliveryPatternList) {
                    //設定から外した配送パターンに、発注締前の配送パターンのデータが存在
                    throw new AspitException('', CODE_TMF430_ERROR_DELIVERY_PATTERN);
                }
                break;
            case
            ShoriMode::INSERT:
            case ShoriMode::INSERT_WITH_FDB:
                //（新規登録時）１．企業食材の存在チェック
                if ($this->selectExistsKigyoShokuzai($shokuzaiData['企業食材']['kigyoShokuzaiCode'], $requestData['hidShokuzaiId'], $isAutoNumberRange, $shokuzaiData['企業食材']['kigyoCode'], $isSVR)) {
                    //重複エラー
                    throw new AspitException('', CODE_TMF430_ERROR_REGISTERED_KIGYO_SHOKUZAI);
                }
                if ($shokuzaiData['企業食材']['hanseihinKubun'] !== '1') {
                    //以下のチェックは半製品でない場合のみ実施
                    //（新規登録時）２．相場品使用区分チェック
                    if ($shokuzaiData['業者企業食材']['shokuchiKubun'] === ShokuchiKubun::NORMAL &&
                        $shokuzaiData['業者企業食材']['soubahinKubun'] !== SoubahinKubun::NORMAL) {
                        //諸口区分が 一般 または 相場品区分が 相場品 の場合チェック実施
                        $kigyoShiiresaki = $this->selectKigyoShiiresakiData($shokuzaiData['企業食材']['shiiresakiCode'], $shokuzaiData['企業食材']['kigyoCode'], $isSVR);
                        switch ($kigyoShiiresaki['soubahinUseKubun']) {
                            case '0':
                                //相場品使用不可エラー
                                throw new AspitException('', CODE_TMF430_ERROR_DISABLED_SOUBAHIN);
                            case '':
                                //仕入先割込み削除エラー
                                throw new AspitException('', CODE_TMF430_ERROR_DELETED_SHIIRESAKI);
                        }
                    }
                    //（新規登録時）３．業者企業食材の存在チェック
                    if ($this->selectExistsGyoshaKigyoShokuzai($shokuzaiData, $requestData['hidShokuzaiId'], $shokuzaiData['企業食材']['kigyoCode'], $isSVR)) {
                        //重複エラー
                        throw new AspitException('', CODE_TMF430_ERROR_REGISTERED_SHIIRE_SHOKUZAI);
                    }
                }
                break;
            case ShoriMode::SHIIRESAKI_KIGYO_SHOKUZAI:
                //（仕入先企業食材時）１．相場品使用区分チェック
                if ($shokuzaiData['業者企業食材']['shokuchiKubun'] === ShokuchiKubun::NORMAL &&
                    $shokuzaiData['業者企業食材']['soubahinKubun'] !== SoubahinKubun::NORMAL) {
                    //諸口区分が 一般 または 相場品区分が 相場品 の場合チェック実施
                    $kigyoShiiresaki = $this->selectKigyoShiiresakiData($shokuzaiData['企業食材']['shiiresakiCode'], $shokuzaiData['企業食材']['kigyoCode'], $isSVR);
                    switch ($kigyoShiiresaki['soubahinUseKubun']) {
                        case '0':
                            //相場品使用不可エラー
                            throw new AspitException('', CODE_TMF430_ERROR_DISABLED_SOUBAHIN);
                        case '':
                            //仕入先割込み削除エラー
                            throw new AspitException('', CODE_TMF430_ERROR_DELETED_SHIIRESAKI);
                    }
                }
                //（仕入先企業食材時）２．業者企業食材の存在チェック
                if ($this->selectExistsGyoshaKigyoShokuzai($shokuzaiData, $requestData['hidShokuzaiId'], $shokuzaiData['企業食材']['kigyoCode'], $isSVR)) {
                    //重複エラー
                    throw new AspitException('', CODE_TMF430_ERROR_REGISTERED_SHIIRE_SHOKUZAI);
                }
                //（仕入先企業食材時）３．発注締前の配送パターンの存在チェック
                $errorDeliveryPatternList = $this->selectExistsNotHacchuShimeDeliveryPattern($shokuzaiData, $shokuzaiData['企業食材']['kigyoCode'], $isSVR);
                if ($errorDeliveryPatternList) {
                    //設定から外した配送パターンに、発注締前の配送パターンのデータが存在
                    throw new AspitException('', CODE_TMF430_ERROR_DELIVERY_PATTERN);
                }
        }
        return $dataMode;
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
     * [M_企業食材] の存在チェック
     *
     * @param string $kigyoShokuzaiCode 企業食材CD
     * @param string $shokuzaiId        食材ID
     * @param bool   $isAutoNumberRange 範囲指定による自動付番であるかどうか
     * @param string $kigyoCode         企業CD
     * @param bool   $isSVR             True:SVR FALSE:SVR以外
     * @return bool レコード存在有無
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistsKigyoShokuzai(string $kigyoShokuzaiCode, string $shokuzaiId, bool $isAutoNumberRange, string $kigyoCode, bool $isSVR): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT 'X' FROM [M_企業食材] WITH(NOLOCK)
 WHERE [M_企業食材].[企業CD] = :kigyoCode_1
   AND [M_企業食材].[企業食材CD] = :kigyoShokuzaiCode_1
SQL;
        if ($isAutoNumberRange) {
            //範囲指定による自動付番時は、1次承認中の企業食材CDも登録済みとして扱う
            $sql .= <<<PARTS
 UNION ALL
SELECT 'X' FROM [TMP_M_業者企業食材_1次承認] WITH(NOLOCK)
 WHERE [TMP_M_業者企業食材_1次承認].[企業CD] = :kigyoCode_2
   AND [TMP_M_業者企業食材_1次承認].[企業食材CD] = :kigyoShokuzaiCode_2
   AND [TMP_M_業者企業食材_1次承認].[食材ID] <> :shokuzaiId
PARTS;

        }
        //SQL実行
        $stmt = $this->prepare($sql);
        if ($isSVR) {
            $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
        } else {
            $stmt->bindIntValue('kigyoCode_1', $this->getAspitSession()->workComCode());
        }
        $stmt->bindStrValue('kigyoShokuzaiCode_1', $kigyoShokuzaiCode);
        if ($isAutoNumberRange) {
            if ($isSVR) {
                $stmt->bindIntValue('kigyoCode_2', $kigyoCode);
            } else {
                $stmt->bindIntValue('kigyoCode_2', $this->getAspitSession()->workComCode());
            }
            $stmt->bindStrValue('kigyoShokuzaiCode_2', $kigyoShokuzaiCode);
            $stmt->bindStrValue('shokuzaiId', $shokuzaiId);
        }
        return $stmt->selectExistData();
    }

    /**
     * [M_業者企業食材] の重複チェック
     *
     * @param array  $shokuzaiData 食材データ
     * @param string $shokuzaiId   食材ID
     * @param string $kigyoCode    企業CD
     * @param bool   $isSVR        True:SVR FALSE:SVR以外
     * @return bool レコード存在有無
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistsGyoshaKigyoShokuzai(array $shokuzaiData, string $shokuzaiId, string $kigyoCode, bool $isSVR): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT * FROM [M_業者企業食材]
 WHERE [業者CD] = :shiiresakiCode
   AND [業者食材CD] = :gyoshaShokuzaiCode
   AND [企業CD] = :kigyoCode
   AND [食材ID] <> :shokuzaiId
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $shokuzaiData['企業食材']['shiiresakiCode']);
        $stmt->bindStrValue('gyoshaShokuzaiCode', $shokuzaiData['業者企業食材']['gyoshaShokuzaiCode']);
        if ($isSVR) {
            $stmt->bindIntValue('kigyoCode', $kigyoCode);
        } else {
            $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        }
        $stmt->bindIntValue('shokuzaiId', $shokuzaiId);
        return $stmt->selectExistData();
    }

    /**
     * 設定から外した配送ﾊﾟﾀｰﾝに、発注締前の配送ﾊﾟﾀｰﾝが存在するかチェックする
     *
     * @param array  $shokuzaiData               食材データ
     * @param string $kigyoCode                  企業CD
     * @param bool   $isSVR                      True:SVR FALSE:SVR以外
     * @param bool   $existsHonbuDeliveryPattern (OUT) 未締の仕入先配送パターンが存在する場合Trueとする
     * @return array エラーとすべき配送パターンデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistsNotHacchuShimeDeliveryPattern(array $shokuzaiData, string $kigyoCode, bool $isSVR, bool &$existsHonbuDeliveryPattern = false): array
    {
        //戻り値の規定値
        $return = [];

        //設定から外した配送ﾊﾟﾀｰﾝを取得する
        $addDeliveryPatternList = [];
        if ($shokuzaiData['業者企業食材']['oldDeliveryPatternCode'] !== $shokuzaiData['業者企業食材']['deliveryPatternCode'] &&
            !in_array($shokuzaiData['業者企業食材']['oldDeliveryPatternCode'], $shokuzaiData['追加配送ﾊﾟﾀｰﾝCDﾘｽﾄ'])) {
            array_push($addDeliveryPatternList, $shokuzaiData['業者企業食材']['oldDeliveryPatternCode']);
        }
        foreach ($shokuzaiData['old追加配送ﾊﾟﾀｰﾝCDﾘｽﾄ'] as $oldCode) {
            if (!in_array($oldCode, $shokuzaiData['追加配送ﾊﾟﾀｰﾝCDﾘｽﾄ']) && $oldCode !== $shokuzaiData['業者企業食材']['deliveryPatternCode']) {
                array_push($addDeliveryPatternList, $oldCode);
            }
        }
        //設定から外した本部配送ﾊﾟﾀｰﾝを取得する
        $addHonbuDeliveryPatternList = [];
        if ($shokuzaiData['企業食材']['oldHonbuDeliveryPatternCode'] !== $shokuzaiData['企業食材']['honbuDeliveryPatternCode'] &&
            !in_array($shokuzaiData['企業食材']['oldHonbuDeliveryPatternCode'], $shokuzaiData['本部追加配送ﾊﾟﾀｰﾝCDﾘｽﾄ'])) {
            array_push($addHonbuDeliveryPatternList, $shokuzaiData['企業食材']['oldHonbuDeliveryPatternCode']);
        }
        foreach ($shokuzaiData['old本部追加配送ﾊﾟﾀｰﾝCDﾘｽﾄ'] as $oldCode) {
            if (!in_array($oldCode, $shokuzaiData['本部追加配送ﾊﾟﾀｰﾝCDﾘｽﾄ']) && $oldCode !== $shokuzaiData['企業食材']['honbuDeliveryPatternCode']) {
                array_push($addHonbuDeliveryPatternList, $oldCode);
            }
        }
        if ($addDeliveryPatternList) {
            //設定から外した配送ﾊﾟﾀｰﾝが存在する場合のみチェック実施
            $sql = <<<SQL
SELECT DISTINCT
       実績データ.[店舗CD] AS tenpoCode
      ,実績データ.[納品日] AS nouhinDate
      ,実績データ.[配送ﾊﾟﾀｰﾝCD] AS deliveryPatternCode
      ,CASE 実績データ.[配送ﾊﾟﾀｰﾝCD] WHEN 0 THEN '基本配送' ELSE ISNULL([M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝ名称],'') END AS deliveryPatternName
  FROM (
        SELECT [企業CD]
              ,[仕入先CD]
              ,[店舗CD]
              ,[納品日]
              ,[企業食材CD]
              ,[配送ﾊﾟﾀｰﾝCD]
          FROM [H_発注F]
         WHERE [発注締ﾌﾗｸﾞ] = 0
           AND [発注数量] <> 0
       ) AS 実績データ
  LEFT JOIN [M_仕入先配送ﾊﾟﾀｰﾝ] WITH(NOLOCK)
    ON [M_仕入先配送ﾊﾟﾀｰﾝ].[企業CD] = 実績データ.[企業CD]
   AND [M_仕入先配送ﾊﾟﾀｰﾝ].[仕入先CD] = 実績データ.[仕入先CD]
   AND [M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD] = 実績データ.[配送ﾊﾟﾀｰﾝCD]
 WHERE 実績データ.[企業CD] = :kigyoCode
   AND 実績データ.[企業食材CD] = :kigyoShokuzaiCode
   AND 実績データ.[配送ﾊﾟﾀｰﾝCD] IN ('dummy')
 ORDER BY 実績データ.[店舗CD], 実績データ.[納品日], 実績データ.[配送ﾊﾟﾀｰﾝCD]
SQL;
            //SQL置換
            $search = "'dummy'";
            $replace = '';
            foreach ($addDeliveryPatternList as $key => $code) {
                if ($key > 0) {
                    $replace .= ',';
                }
                $replace .= ":deliveryPatternCode_$key";
            }
            $sql = str_replace($search, $replace, $sql);
            //SQL実行
            $stmt = $this->prepare($sql);
            if ($isSVR) {
                $stmt->bindIntValue('kigyoCode', $kigyoCode);
            } else {
                $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
            }
            $stmt->bindStrValue('kigyoShokuzaiCode', $shokuzaiData['企業食材']['kigyoShokuzaiCode']);
            foreach ($addDeliveryPatternList as $key => $code) {
                $stmt->bindIntValue("deliveryPatternCode_$key", $code);
            }
            foreach ($stmt->selectArrayData() as $item) {
                array_push($return, $item);
            }
        }
        if ($addHonbuDeliveryPatternList) {
            //SQL構築
            $sql = <<<SQL
SELECT DISTINCT
       実績データ.[店舗CD] AS tenpoCode
      ,実績データ.[納品日] AS nouhinDate
      ,実績データ.[配送ﾊﾟﾀｰﾝCD] AS deliveryPatternCode
      ,CASE 実績データ.[配送ﾊﾟﾀｰﾝCD] WHEN 0 THEN '基本配送' ELSE ISNULL([M_配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝ名称],'') END AS deliveryPatternName
  FROM (
        SELECT [企業CD]
              ,[本部配送部門CD]
              ,[店舗CD]
              ,[納品日]
              ,[企業食材CD]
              ,[配送ﾊﾟﾀｰﾝCD]
          FROM [H_発注F]
         WHERE [発注締ﾌﾗｸﾞ] = 0
           AND [発注数量] <> 0
       ) AS 実績データ
  LEFT JOIN [M_配送ﾊﾟﾀｰﾝ] WITH(NOLOCK)
    ON [M_配送ﾊﾟﾀｰﾝ].[企業CD] = 実績データ.[企業CD]
   AND [M_配送ﾊﾟﾀｰﾝ].[配送部門CD] = 0
   AND [M_配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD] = 実績データ.[配送ﾊﾟﾀｰﾝCD]
 WHERE 実績データ.[企業CD] = :kigyoCode
   AND 実績データ.[企業食材CD] = :kigyoShokuzaiCode
   AND 実績データ.[配送ﾊﾟﾀｰﾝCD] IN ('dummy')
 ORDER BY 実績データ.[店舗CD], 実績データ.[納品日], 実績データ.[配送ﾊﾟﾀｰﾝCD]
SQL;
            //SQL置換
            $search = "'dummy'";
            $replace = '';
            foreach ($addHonbuDeliveryPatternList as $key => $code) {
                if ($key > 0) {
                    $replace .= ',';
                }
                $replace .= ":deliveryPatternCode_$key";
            }
            $sql = str_replace($search, $replace, $sql);
            //SQL実行
            $stmt = $this->prepare($sql);
            if ($isSVR) {
                $stmt->bindIntValue('kigyoCode', $kigyoCode);
            } else {
                $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
            }
            $stmt->bindStrValue('kigyoShokuzaiCode', $shokuzaiData['企業食材']['kigyoShokuzaiCode']);
            foreach ($addHonbuDeliveryPatternList as $key => $code) {
                $stmt->bindIntValue("deliveryPatternCode_$key", $code);
            }
            foreach ($stmt->selectArrayData() as $item) {
                array_push($return, $item);
                $existsHonbuDeliveryPattern = true;
            }
        }

        return $return;
    }

    /**
     * 複数業者CD、業者食材CDの存在チェック
     *
     * @param array $shokuzaiData 食材データ
     * @param bool  $existsFlag   企業食材が登録済みかどうか
     * @return array 重複データ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistsMultiGyoshaKigyoShokuzaiCode(array $shokuzaiData, bool $existsFlag): array
    {
        if (!$existsFlag) {
            //企業食材が未登録ならチェック不要
            return [];
        }
        //SQL構築
        $sql = <<<SQL
SELECT MIN([業者CD]) AS shiiresakiCode
      ,MIN([仕入先略称]) AS shiiresakiName
      ,MIN([業者食材CD]) AS gyoshaShokuzaiCode
      ,MIN([業者食材名称]) AS gyoshaShokuzaiName
      ,MIN([企業食材名称]) AS kigyoShokuzaiName
  FROM [M_業者企業食材] WITH(NOLOCK)
  LEFT JOIN [M_企業仕入先] WITH(NOLOCK)
    ON [M_企業仕入先].[企業CD] = [M_業者企業食材].[企業CD]
   AND [M_企業仕入先].[仕入先CD] = [M_業者企業食材].[業者CD]
 WHERE [M_業者企業食材].[企業CD] = :kigyoCode
   AND [M_業者企業食材].[企業食材CD] = :kigyoShokuzaiCode
   AND ([M_業者企業食材].[業者CD] <> :shiiresakiCode OR [M_業者企業食材].[業者食材CD] <> :gyoshaShokuzaiCode)
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('kigyoShokuzaiCode', $shokuzaiData['企業食材']['kigyoShokuzaiCode']);
        $stmt->bindIntValue('shiiresakiCode', $shokuzaiData['企業食材']['shiiresakiCode']);
        $stmt->bindStrValue('gyoshaShokuzaiCode', $shokuzaiData['業者企業食材']['gyoshaShokuzaiCode']);
        try {
            $result = $stmt->selectFirstRow();
            if (is_null($result['shiiresakiCode'])) {
                return [];
            } else {
                return $result;
            }
        } catch (AspitNoRecordException $e) {
            return [];
        }
    }

    /**
     * [M_食材地区単価]、[M_食材店舗単価] の存在チェック
     *
     * @param array $shokuzaiData 食材データ
     * @return bool レコード存在有無
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistsShokuzaiTanka(array $shokuzaiData): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT 'X' FROM [M_食材地区単価] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode_1
   AND [企業食材CD] = :kigyoShokuzaiCode_1
 UNION ALL
SELECT 'X' FROM [M_食材店舗単価] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode_2
   AND [企業食材CD] = :kigyoShokuzaiCode_2
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('kigyoShokuzaiCode_1', $shokuzaiData['企業食材']['kigyoShokuzaiCode']);
        $stmt->bindIntValue('kigyoCode_2', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('kigyoShokuzaiCode_2', $shokuzaiData['企業食材']['kigyoShokuzaiCode']);
        return $stmt->selectExistData();
    }

    /**
     * 企業仕入先 の使用実績存在チェック
     *
     * @param array $shokuzaiData 食材データ
     * @return bool レコード存在有無
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistsKigyoShokuzaiUsingData(array $shokuzaiData): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT TOP 1 [企業食材CD] FROM [G_在庫F] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode_1
   AND [企業食材CD] = :kigyoShokuzaiCode_1
 UNION ALL
SELECT TOP 1 [企業食材CD] FROM [H_発注F] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode_2
   AND [企業食材CD] = :kigyoShokuzaiCode_2
 UNION ALL
SELECT TOP 1 [企業食材CD] FROM [H_発注予定F] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode_3
   AND [企業食材CD] = :kigyoShokuzaiCode_3
 UNION ALL
SELECT TOP 1 [企業食材CD] FROM [S_仕入伝票HF] WITH(NOLOCK)
 INNER JOIN [S_仕入伝票MF] WITH(NOLOCK)
    ON [S_仕入伝票MF].[企業CD] = [S_仕入伝票HF].[企業CD]
   AND [S_仕入伝票MF].[企業伝票番号] = [S_仕入伝票HF].[企業伝票番号]
 WHERE [S_仕入伝票MF].[企業CD] = :kigyoCode_4
   AND [S_仕入伝票MF].[企業食材CD] = :kigyoShokuzaiCode_4
 UNION ALL
SELECT TOP 1 [企業食材CD] FROM [G_入荷予定F] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode_5
   AND [企業食材CD] = :kigyoShokuzaiCode_5
 UNION ALL
SELECT TOP 1 [企業食材CD] FROM [S_入出荷予定伝票HF] WITH(NOLOCK)
 INNER JOIN [S_入出荷予定伝票MF] WITH(NOLOCK)
    ON [S_入出荷予定伝票MF].[企業CD] = [S_入出荷予定伝票HF].[企業CD]
   AND [S_入出荷予定伝票MF].[企業伝票番号] = [S_入出荷予定伝票HF].[企業伝票番号]
 WHERE [S_入出荷予定伝票MF].[企業CD] = :kigyoCode_6
   AND [S_入出荷予定伝票MF].[企業食材CD] = :kigyoShokuzaiCode_6
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('kigyoShokuzaiCode_1', $shokuzaiData['企業食材']['kigyoShokuzaiCode']);
        $stmt->bindIntValue('kigyoCode_2', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('kigyoShokuzaiCode_2', $shokuzaiData['企業食材']['kigyoShokuzaiCode']);
        $stmt->bindIntValue('kigyoCode_3', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('kigyoShokuzaiCode_3', $shokuzaiData['企業食材']['kigyoShokuzaiCode']);
        $stmt->bindIntValue('kigyoCode_4', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('kigyoShokuzaiCode_4', $shokuzaiData['企業食材']['kigyoShokuzaiCode']);
        $stmt->bindIntValue('kigyoCode_5', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('kigyoShokuzaiCode_5', $shokuzaiData['企業食材']['kigyoShokuzaiCode']);
        $stmt->bindIntValue('kigyoCode_6', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('kigyoShokuzaiCode_6', $shokuzaiData['企業食材']['kigyoShokuzaiCode']);
        return $stmt->selectExistData();
    }

    /**
     * N価設定チェック
     *
     * @param string $shokuzaiId  食材ID
     * @param string $nPriceIndex 食材ID枝番
     * @return bool レコード存在有無
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistsNPriceData(string $shokuzaiId, string $nPriceIndex): bool
    {
        if ($shokuzaiId !== '') {
            //SQL構築
            $sql = <<<SQL
SELECT 'X' FROM [M_食材店舗単価] WITH(NOLOCK)
 INNER JOIN [M_業者企業食材_単価] WITH(NOLOCK)
    ON CASE WHEN [M_食材店舗単価].[新仕入先開始日] < REPLACE(CONVERT(VARCHAR, GETDATE(), 120), '-', '/')
            THEN [M_食材店舗単価].[新食材ID] ELSE [M_食材店舗単価].[旧食材ID] END = [M_業者企業食材_単価].[食材ID]
   AND CASE WHEN [M_食材店舗単価].[新仕入先開始日] < REPLACE(CONVERT(VARCHAR, GETDATE(), 120), '-', '/')
            THEN [M_食材店舗単価].[新食材ID枝番] ELSE [M_食材店舗単価].[旧食材ID枝番] END = [M_業者企業食材_単価].[食材ID枝番]
 INNER JOIN [M_店舗] WITH(NOLOCK)
    ON [M_店舗].[企業CD] = [M_食材店舗単価].[企業CD]
   AND [M_店舗].[店舗CD] = [M_食材店舗単価].[店舗CD]
 INNER JOIN [M_店舗詳細] WITH(NOLOCK)
    ON [M_店舗詳細].[企業CD] = [M_食材店舗単価].[企業CD]
   AND [M_店舗詳細].[店舗CD] = [M_食材店舗単価].[店舗CD]
   AND [M_店舗詳細].[ASPITﾃﾞｰﾀ終了日付] > REPLACE(CONVERT(VARCHAR, GETDATE(), 120), '-', '/')
 WHERE CASE WHEN [M_食材店舗単価].[新仕入先開始日] < REPLACE(CONVERT(VARCHAR, GETDATE(), 120), '-', '/')
            THEN [M_食材店舗単価].[新食材ID] ELSE [M_食材店舗単価].[旧食材ID] END = :shokuzaiId_1
   AND CASE WHEN [M_食材店舗単価].[新仕入先開始日] < REPLACE(CONVERT(VARCHAR, GETDATE(), 120), '-', '/')
            THEN [M_食材店舗単価].[新食材ID枝番] ELSE [M_食材店舗単価].[旧食材ID枝番] END = :nPriceIndex_1
 UNION
SELECT 'X' FROM [M_食材地区単価] WITH(NOLOCK)
 INNER JOIN [M_業者企業食材_単価] WITH(NOLOCK)
    ON CASE WHEN [M_食材地区単価].[新仕入先開始日] < REPLACE(CONVERT(VARCHAR, GETDATE(), 120), '-', '/')
            THEN [M_食材地区単価].[新食材ID] ELSE [M_食材地区単価].[旧食材ID] END = [M_業者企業食材_単価].[食材ID]
   AND CASE WHEN [M_食材地区単価].[新仕入先開始日] < REPLACE(CONVERT(VARCHAR, GETDATE(), 120), '-', '/')
            THEN [M_食材地区単価].[新食材ID枝番] ELSE [M_食材地区単価].[旧食材ID枝番] END = [M_業者企業食材_単価].[食材ID枝番]
 INNER JOIN [M_地区] WITH(NOLOCK)
    ON [M_地区].[企業CD] = [M_食材地区単価].[企業CD]
   AND [M_地区].[地区CD] = [M_食材地区単価].[地区CD]
 WHERE CASE WHEN [M_食材地区単価].[新仕入先開始日] < REPLACE(CONVERT(VARCHAR, GETDATE(), 120), '-', '/')
            THEN [M_食材地区単価].[新食材ID] ELSE [M_食材地区単価].[旧食材ID] END = :shokuzaiId_2
   AND CASE WHEN [M_食材地区単価].[新仕入先開始日] < REPLACE(CONVERT(VARCHAR, GETDATE(), 120), '-', '/')
            THEN [M_食材地区単価].[新食材ID枝番] ELSE [M_食材地区単価].[旧食材ID枝番] END = :nPriceIndex_2
SQL;
            //SQL実行
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('shokuzaiId_1', $shokuzaiId);
            $stmt->bindIntValue('nPriceIndex_1', $nPriceIndex);
            $stmt->bindIntValue('shokuzaiId_2', $shokuzaiId);
            $stmt->bindIntValue('nPriceIndex_2', $nPriceIndex);
            return $stmt->selectExistData();
        } else {
            return false;
        }
    }

    /**
     * 業者企業食材の登録処理。
     *
     * @param array  $shokuzaiData      食材データ
     * @param string $shiiresakiCode    仕入先CD
     * @param string $finalUpdateStatus 最終更新ステータス
     * @param string $updateDateTime    作成日時
     * @param bool   $isSVR             True:SVR FALSE:SVR以外
     * @return string 登録した食材ID
     * @throws AspitDatabaseException DBエラー発生時
     */
    public
    function insertGyoshaKigyoShokuzai(array $shokuzaiData, string $shiiresakiCode, string $finalUpdateStatus, string $updateDateTime, bool $isSVR): string
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [M_業者企業食材]
       ([業者CD]
       ,[業者食材CD]
       ,[企業CD]
       ,[企業食材CD]
       ,[業者食材名称]
       ,[業者食材ｶﾅ名称]
       ,[企業食材名称]
       ,[企業食材ｶﾅ名称]
       ,[規格]
       ,[規格ｶﾅ名称]
       ,[大分類CD]
       ,[中分類CD]
       ,[温度帯]
       ,[取扱開始日]
       ,[取扱終了日]
       ,[業者新単価開始日]
       ,[業者本部旧売価]
       ,[業者本部新売価]
       ,[業者店舗旧売価]
       ,[業者店舗新売価]
       ,[業者前回新単価開始日]
       ,[業者店舗旧単価適用区分]
       ,[業者店舗新単価適用区分]
       ,[新単価開始日]
       ,[本部旧売価]
       ,[本部新売価]
       ,[店舗旧売価]
       ,[店舗新売価]
       ,[店舗旧単価適用区分]
       ,[店舗新単価適用区分]
       ,[前回新単価開始日]
       ,[単価単位]
       ,[発注入数]
       ,[発注単位]
       ,[消費税区分]
       ,[発注区分]
       ,[物流区分]
       ,[新二次店開始日]
       ,[業者単価単位]
       ,[業者発注入数]
       ,[業者発注単位]
       ,[業者消費税区分]
       ,[業者発注区分]
       ,[業者物流区分]
       ,[業者新二次店開始日]
       ,[諸口区分]
       ,[業者相場品区分]
       ,[相場品区分]
       ,[配送ﾊﾟﾀｰﾝCD]
       ,[商品情報管理区分]
       ,[企業反映ﾕｰｻﾞID]
       ,[企業反映日付]
       ,[企業更新ﾌﾗｸﾞ]
       ,[業者取扱開始日]
       ,[業者取扱終了日]
       ,[SESSIONID]
       ,[新規作成日時]
       ,[小数発注]
       ,[業者小数発注]
       ,[備考]
       ,[業者備考]
       ,[不定貫対象区分]
       ,[伝票明細入力対象区分]
       ,[消費税率区分]
       ,[新消費税区分開始日]
       ,[新消費税区分]
       ,[食材承認ﾙｰﾄCD]
       ,[添付ﾌｧｲﾙID1]
       ,[添付ﾌｧｲﾙID2]
       ,[添付ﾌｧｲﾙID3]
       ,[業者新消費税区分開始日]
       ,[業者新消費税区分]
       ,[最終更新ﾕｰｻﾞID]
       ,[最終更新日付]
       ,[最終更新利用者区分]
       ,[最終更新ｽﾃｰﾀｽ]
       ,[JANCD]
       ,[業者JANCD]
)
SELECT :gyoshaCode
      ,:gyoshaShokuzaiCode
      ,:kigyoCode
      ,:kigyoShokuzaiCode
      ,:gyoshaShokuzaiName
      ,:gyoshaShokuzaiKana
      ,:kigyoShokuzaiName
      ,:kigyoShokuzaiKana
      ,:kikakuName
      ,:kikakuKana
      ,:daibunruiCode
      ,:chubunruiCode
      ,:temperatureZone
      ,:handlingDateStart
      ,:handlingDateEnd
      ,:newPriceBeginDate_Gyosha
      ,:honbuTanka_Gyosha
      ,:newHonbuTanka_Gyosha
      ,:tenpoTanka_Gyosha
      ,:newTenpoTanka_Gyosha
      ,'9999/99/99'
      ,:tenpoTankaKubun_Gyosha
      ,:newTenpoTankaKubun_Gyosha
      ,:newPriceBeginDate
      ,:honbuTanka
      ,:newHonbuTanka
      ,:tenpoTanka
      ,:newTenpoTanka
      ,:tenpoTankaKubun
      ,:newTenpoTankaKubun
      ,'9999/99/99'
      ,:tankaUnit
      ,:irisu
      ,:hacchuUnit
      ,:taxKubun
      ,:hacchuKubun
      ,:butsuryuKubun
      ,'9999/99/99'
      ,:tankaUnit_Gyosha
      ,:irisu_Gyosha
      ,:hacchuUnit_Gyosha
      ,:taxKubun_Gyosha
      ,:hacchuKubun_Gyosha
      ,:butsuryuKubun_Gyosha
      ,'9999/99/99'
      ,:shokuchiKubun
      ,:soubahinKubun_Gyosha
      ,:soubahinKubun
      ,:deliveryPatternCode
      ,:infoKanriKubun
      ,:logonUserId_1
      ,:createDateTime_1
      ,CASE [M_仕入先].[発注区分] WHEN 3 THEN 0 WHEN 4 THEN 0 ELSE 1 END
      ,:handlingDateStart_Gyosha
      ,:handlingDateEnd_Gyosha
      ,:SessionId
      ,:createDateTime_2
      ,:decimalHacchu
      ,:decimalHacchu_Gyosha
      ,:memo
      ,:memo_Gyosha
      ,:futeikanTargetKubun
      ,:denpyoMeisaiInputTargetKubun
      ,:taxRateKubun
      ,:newTaxKubunBeginDate_1
      ,:newTaxKubun_1
      ,:shoninRouteCode
      ,:fileId1
      ,:fileId2
      ,:fileId3
      ,:newTaxKubunBeginDate_2
      ,:newTaxKubun_2
      ,:logonUserId_2
      ,:createDateTime_3
      ,:userType
      ,:finalUpdateStatus
      ,:JANCode
      ,:JANCode_Gyosha
  FROM [M_仕入先] WITH(NOLOCK)
 WHERE [M_仕入先].[仕入先CD] = :shiiresakiCode
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        //ログが正しく出ないので、「〇〇_Gyosha」と「〇〇TankaKubun」は先にセットする（動作上はどちらにしろ問題なし
        $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
        $stmt->bindStrValue('newPriceBeginDate_Gyosha', $shokuzaiData['業者企業食材']['newPriceBeginDate']);
        $stmt->bindDecValue('honbuTanka_Gyosha', $shokuzaiData['業者企業食材']['honbuTanka']);
        $stmt->bindDecValue('newHonbuTanka_Gyosha', $shokuzaiData['業者企業食材']['newHonbuTanka']);
        $stmt->bindDecValue('tenpoTanka_Gyosha', $shokuzaiData['業者企業食材']['tenpoTanka']);
        $stmt->bindDecValue('newTenpoTanka_Gyosha', $shokuzaiData['業者企業食材']['newTenpoTanka']);
        $stmt->bindIntValue('tenpoTankaKubun_Gyosha', $shokuzaiData['業者企業食材']['tenpoTankaKubun']);
        $stmt->bindIntValue('newTenpoTankaKubun_Gyosha', $shokuzaiData['業者企業食材']['newTenpoTankaKubun']);
        $stmt->bindIntValue('tankaUnit_Gyosha', $shokuzaiData['業者企業食材']['tankaUnit']);
        $stmt->bindDecValue('irisu_Gyosha', $shokuzaiData['業者企業食材']['irisu']);
        $stmt->bindIntValue('hacchuUnit_Gyosha', $shokuzaiData['業者企業食材']['hacchuUnit']);
        $stmt->bindIntValue('taxKubun_Gyosha', $shokuzaiData['業者企業食材']['taxKubun']);
        $stmt->bindIntValue('hacchuKubun_Gyosha', $shokuzaiData['業者企業食材']['hacchuKubun']);
        $stmt->bindIntValue('butsuryuKubun_Gyosha', $shokuzaiData['業者企業食材']['butsuryuKubun']);
        if ($shokuzaiData['業者企業食材']['shokuchiKubun'] === '1') {
            $stmt->bindIntValue('soubahinKubun_Gyosha', '2');
        } else {
            $stmt->bindIntValue('soubahinKubun_Gyosha', $shokuzaiData['業者企業食材']['soubahinKubun']);
        }
        $stmt->bindIntValue('deliveryPatternCode', $shokuzaiData['業者企業食材']['deliveryPatternCode']);
        $stmt->bindStrValue('handlingDateStart_Gyosha', $shokuzaiData['企業食材']['handlingDateStart']);
        $stmt->bindStrValue('handlingDateEnd_Gyosha', $shokuzaiData['企業食材']['handlingDateEnd']);
        $stmt->bindIntValue('decimalHacchu_Gyosha', $shokuzaiData['業者企業食材']['decimalHacchu']);
        $stmt->bindStrValue('memo_Gyosha', $shokuzaiData['業者企業食材']['memo']);
        $stmt->bindIntValue('tenpoTankaKubun', $shokuzaiData['業者企業食材']['tenpoTankaKubun']);
        $stmt->bindIntValue('newTenpoTankaKubun', $shokuzaiData['業者企業食材']['newTenpoTankaKubun']);
        $stmt->bindIntValue('gyoshaCode', $shokuzaiData['企業食材']['shiiresakiCode']);
        $stmt->bindStrValue('gyoshaShokuzaiCode', $shokuzaiData['業者企業食材']['gyoshaShokuzaiCode']);
        if ($isSVR) {
            $stmt->bindIntValue('kigyoCode', $shokuzaiData['企業食材']['kigyoCode']);
        } else {
            $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        }
        $stmt->bindStrValue('kigyoShokuzaiCode', $shokuzaiData['企業食材']['kigyoShokuzaiCode']);
        $stmt->bindStrValue('gyoshaShokuzaiName', $shokuzaiData['業者企業食材']['gyoshaShokuzaiName']);
        $stmt->bindStrValue('gyoshaShokuzaiKana', $shokuzaiData['業者企業食材']['gyoshaShokuzaiKana']);
        $stmt->bindStrValue('kigyoShokuzaiName', $shokuzaiData['企業食材']['kigyoShokuzaiName']);
        $stmt->bindStrValue('kigyoShokuzaiKana', $shokuzaiData['企業食材']['kigyoShokuzaiKana']);
        $stmt->bindStrValue('kikakuName', $shokuzaiData['企業食材']['kikakuName']);
        $stmt->bindStrValue('kikakuKana', $shokuzaiData['企業食材']['kikakuKana']);
        $stmt->bindIntValue('daibunruiCode', $shokuzaiData['企業食材']['daibunruiCode']);
        $stmt->bindIntValue('chubunruiCode', $shokuzaiData['企業食材']['chubunruiCode']);
        $stmt->bindIntValue('temperatureZone', $shokuzaiData['業者企業食材']['temperatureZone']);
        $stmt->bindStrValue('handlingDateStart', $shokuzaiData['企業食材']['handlingDateStart']);
        $stmt->bindStrValue('handlingDateEnd', $shokuzaiData['企業食材']['handlingDateEnd']);
        $stmt->bindStrValue('newPriceBeginDate', $shokuzaiData['業者企業食材']['newPriceBeginDate']);
        $stmt->bindDecValue('honbuTanka', $shokuzaiData['業者企業食材']['honbuTanka']);
        $stmt->bindDecValue('newHonbuTanka', $shokuzaiData['業者企業食材']['newHonbuTanka']);
        $stmt->bindDecValue('tenpoTanka', $shokuzaiData['業者企業食材']['tenpoTanka']);
        $stmt->bindDecValue('newTenpoTanka', $shokuzaiData['業者企業食材']['newTenpoTanka']);
        $stmt->bindIntValue('tankaUnit', $shokuzaiData['業者企業食材']['tankaUnit']);
        $stmt->bindDecValue('irisu', $shokuzaiData['業者企業食材']['irisu']);
        $stmt->bindIntValue('hacchuUnit', $shokuzaiData['業者企業食材']['hacchuUnit']);
        $stmt->bindIntValue('taxKubun', $shokuzaiData['業者企業食材']['taxKubun']);
        $stmt->bindIntValue('hacchuKubun', $shokuzaiData['業者企業食材']['hacchuKubun']);
        $stmt->bindIntValue('butsuryuKubun', $shokuzaiData['業者企業食材']['butsuryuKubun']);
        $stmt->bindIntValue('shokuchiKubun', $shokuzaiData['業者企業食材']['shokuchiKubun']);
        if ($shokuzaiData['業者企業食材']['shokuchiKubun'] === '1') {
            $stmt->bindIntValue('soubahinKubun', '2');
        } else {
            $stmt->bindIntValue('soubahinKubun', $shokuzaiData['業者企業食材']['soubahinKubun']);
        }
        $stmt->bindIntValue('infoKanriKubun', $shokuzaiData['企業食材']['infoKanriKubun']);
        $stmt->bindStrValue('logonUserId_1', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('createDateTime_1', $updateDateTime);
        $stmt->bindStrValue('SessionId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime_2', $updateDateTime);
        $stmt->bindIntValue('decimalHacchu', $shokuzaiData['業者企業食材']['decimalHacchu']);
        $stmt->bindStrValue('memo', $shokuzaiData['業者企業食材']['memo']);
        $stmt->bindIntValue('futeikanTargetKubun', $shokuzaiData['企業食材']['futeikanTargetKubun']);
        $stmt->bindIntValue('denpyoMeisaiInputTargetKubun', $shokuzaiData['企業食材']['denpyoMeisaiInputTargetKubun']);
        $stmt->bindIntValue('taxRateKubun', $shokuzaiData['企業食材']['taxRateKubun']);
        $stmt->bindStrValue('newTaxKubunBeginDate_1', $shokuzaiData['企業食材']['newTaxKubunBeginDate']);
        $stmt->bindIntValue('newTaxKubun_1', $shokuzaiData['企業食材']['newTaxKubun']);
        $stmt->bindIntValue('shoninRouteCode', $shokuzaiData['企業食材']['shoninRouteCode']);
        $stmt->bindIntValue('fileId1', $shokuzaiData['企業食材']['fileId1']);
        $stmt->bindIntValue('fileId2', $shokuzaiData['企業食材']['fileId2']);
        $stmt->bindIntValue('fileId3', $shokuzaiData['企業食材']['fileId3']);
        $stmt->bindStrValue('newTaxKubunBeginDate_2', $shokuzaiData['企業食材']['newTaxKubunBeginDate']);
        $stmt->bindIntValue('newTaxKubun_2', $shokuzaiData['企業食材']['newTaxKubun']);
        $stmt->bindStrValue('logonUserId_2', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('createDateTime_3', $updateDateTime);
        $stmt->bindIntValue('userType', $this->getAspitSession()->logonUserType());
        $stmt->bindIntValue('finalUpdateStatus', $finalUpdateStatus);
        $stmt->bindStrValue('JANCode', $shokuzaiData['業者企業食材']['JANCode']);
        $stmt->bindStrValue('JANCode_Gyosha', $shokuzaiData['業者企業食材']['JANCode']);

        $stmt->executeSql();
        $shokuzaiId = $this->conn->lastInsertId();
        if (!$shokuzaiId) {
            throw new AspitDatabaseUnexpectedException();
        }
        return $shokuzaiId;
    }

    /**
     * TMP_M_業者企業食材_1次承認の登録処理。
     *
     * @param array  $shokuzaiData      食材データ
     * @param string $finalUpdateStatus 最終更新ステータス
     * @param string $shokuzaiId        食材ID
     * @param string $updateDateTime    更新日時
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertFirstGyoshaKigyoShokuzai(array $shokuzaiData, string $finalUpdateStatus, string $shokuzaiId, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [TMP_M_業者企業食材_1次承認] (
        [食材ID]
       ,[業者CD]
       ,[業者食材CD]
       ,[企業CD]
       ,[企業食材CD]
       ,[業者食材名称]
       ,[業者食材ｶﾅ名称]
       ,[企業食材名称]
       ,[企業食材ｶﾅ名称]
       ,[規格]
       ,[規格ｶﾅ名称]
       ,[大分類CD]
       ,[中分類CD]
       ,[取扱開始日]
       ,[取扱終了日]
       ,[業者新単価開始日]
       ,[業者本部旧売価]
       ,[業者本部新売価]
       ,[業者店舗旧売価]
       ,[業者店舗新売価]
       ,[業者前回新単価開始日]
       ,[業者前回本部旧売価]
       ,[業者前回本部新売価]
       ,[業者前回店舗旧売価]
       ,[業者前回店舗新売価]
       ,[業者店舗旧単価適用区分]
       ,[業者店舗新単価適用区分]
       ,[新単価開始日]
       ,[本部旧売価]
       ,[本部新売価]
       ,[店舗旧売価]
       ,[店舗新売価]
       ,[店舗旧単価適用区分]
       ,[店舗新単価適用区分]
       ,[前回新単価開始日]
       ,[前回本部旧売価]
       ,[前回本部新売価]
       ,[前回店舗旧売価]
       ,[前回店舗新売価]
       ,[単価単位]
       ,[発注入数]
       ,[発注単位]
       ,[消費税区分]
       ,[発注区分]
       ,[物流区分]
       ,[新二次店開始日]
       ,[二次店仕入先CD]
       ,[新二次店仕入先CD]
       ,[業者単価単位]
       ,[業者発注入数]
       ,[業者発注単位]
       ,[業者消費税区分]
       ,[業者発注区分]
       ,[業者物流区分]
       ,[業者新二次店開始日]
       ,[業者二次店仕入先CD]
       ,[業者新二次店仕入先CD]
       ,[諸口区分]
       ,[業者相場品区分]
       ,[相場品区分]
       ,[配送ﾊﾟﾀｰﾝCD]
       ,[登録ﾕｰｻﾞID]
       ,[登録日付]
       ,[商品情報管理区分]
       ,[修正ﾕｰｻﾞID]
       ,[修正日付]
       ,[企業反映ﾕｰｻﾞID]
       ,[企業反映日付]
       ,[企業更新ﾌﾗｸﾞ]
       ,[業者取扱開始日]
       ,[業者取扱終了日]
       ,[SESSIONID]
       ,[新規作成日時]
       ,[確認ﾕｰｻﾞID]
       ,[確認日付]
       ,[小数発注]
       ,[業者小数発注]
       ,[備考]
       ,[業者備考]
       ,[温度帯]
       ,[不定貫対象区分]
       ,[伝票明細入力対象区分]
       ,[消費税率区分]
       ,[新消費税区分開始日]
       ,[業者新消費税区分開始日]
       ,[新消費税区分]
       ,[業者新消費税区分]
       ,[食材承認ﾙｰﾄCD]
       ,[前回食材承認ﾙｰﾄCD]
       ,[添付ﾌｧｲﾙID1]
       ,[添付ﾌｧｲﾙID2]
       ,[添付ﾌｧｲﾙID3]
       ,[最終更新ﾕｰｻﾞID]
       ,[最終更新日付]
       ,[最終更新利用者区分]
       ,[最終更新ｽﾃｰﾀｽ]
       ,[削除予定日付]
       ,[新単価作成フラグ]
       ,[JANCD]
       ,[業者JANCD]
)
SELECT [食材ID]
      ,[業者CD]
      ,[業者食材CD]
      ,[企業CD]
      ,:kigyoShokuzaiCode AS [企業食材CD]
      ,:gyoshaShokuzaiName AS [業者食材名称]
      ,:gyoshaShokuzaiKana AS [業者食材ｶﾅ名称]
      ,:kigyoShokuzaiName AS [企業食材名称]
      ,:kigyoShokuzaiKana AS [企業食材ｶﾅ名称]
      ,:kikakuName AS [規格]
      ,:kikakuKana AS [規格ｶﾅ名称]
      ,:daibunruiCode AS [大分類CD]
      ,:chubunruiCode AS [中分類CD]
      ,:handlingDateStart AS [取扱開始日]
      ,:handlingDateEnd AS [取扱終了日]
      ,[業者新単価開始日]
      ,[業者本部旧売価]
      ,[業者本部新売価]
      ,[業者店舗旧売価]
      ,[業者店舗新売価]
      ,[業者前回新単価開始日]
      ,[業者前回本部旧売価]
      ,[業者前回本部新売価]
      ,[業者前回店舗旧売価]
      ,[業者前回店舗新売価]
      ,[業者店舗旧単価適用区分]
      ,[業者店舗新単価適用区分]
      ,:newPriceBeginDate AS [新単価開始日]
      ,:honbuTanka AS [本部旧売価]
      ,:newHonbuTanka AS [本部新売価]
      ,:tenpoTanka AS [店舗旧売価]
      ,:newTenpoTanka AS [店舗新売価]
      ,:tenpoTankaKubun AS [店舗旧単価適用区分]
      ,:newTenpoTankaKubun AS [店舗新単価適用区分]
      ,:prevNewPriceBeginDate AS [前回新単価開始日]
      ,:prevHonbuTanka AS [前回本部旧売価]
      ,:prevNewHonbuTanka AS [前回本部新売価]
      ,:prevTenpoTanka AS [前回店舗旧売価]
      ,:prevNewTenpoTanka AS [前回店舗新売価]
      ,:tankaUnit AS [単価単位]
      ,:irisu AS [発注入数]
      ,:hacchuUnit AS [発注単位]
      ,:taxKubun AS [消費税区分]
      ,:hacchuKubun AS [発注区分]
      ,:butsuryuKubun AS [物流区分]
      ,[新二次店開始日]
      ,[二次店仕入先CD]
      ,[新二次店仕入先CD]
      ,[業者単価単位]
      ,[業者発注入数]
      ,[業者発注単位]
      ,[業者消費税区分]
      ,[業者発注区分]
      ,[業者物流区分]
      ,[業者新二次店開始日]
      ,[業者二次店仕入先CD]
      ,[業者新二次店仕入先CD]
      ,[諸口区分]
      ,[業者相場品区分]
      ,:soubahinKubun AS [相場品区分]
      ,:deliveryPatternCode AS [配送ﾊﾟﾀｰﾝCD]
      ,[登録ﾕｰｻﾞID]
      ,[登録日付]
      ,:infoKanriKubun AS [商品情報管理区分]
      ,[修正ﾕｰｻﾞID]
      ,[修正日付]
      ,:userId_1 AS [企業反映ﾕｰｻﾞID]
      ,:updateDateTime_1 AS [企業反映日付]
      ,[企業更新ﾌﾗｸﾞ]
      ,[業者取扱開始日]
      ,[業者取扱終了日]
      ,[SESSIONID]
      ,[新規作成日時]
      ,[確認ﾕｰｻﾞID]
      ,[確認日付]
      ,:decimalHacchu AS [小数発注]
      ,[業者小数発注]
      ,:memo AS [備考]
      ,[業者備考]
      ,[温度帯]
      ,[不定貫対象区分]
      ,[伝票明細入力対象区分]
      ,:taxRateKubun AS [消費税率区分]
      ,:newTaxKubunBeginDate AS [新消費税区分開始日]
      ,[業者新消費税区分開始日]
      ,:newTaxKubun AS [新消費税区分]
      ,[業者新消費税区分]
      ,[食材承認ﾙｰﾄCD]
      ,[前回食材承認ﾙｰﾄCD]
      ,:fileId1 AS [添付ﾌｧｲﾙID1]
      ,:fileId2 AS [添付ﾌｧｲﾙID2]
      ,:fileId3 AS [添付ﾌｧｲﾙID3]
      ,:userId_2 AS [最終更新ﾕｰｻﾞID]
      ,:updateDateTime_2 AS [最終更新日付]
      ,:userType AS [最終更新利用者区分]
      ,:finalUpdateStatus AS [最終更新ｽﾃｰﾀｽ]
      ,[削除予定日付]
      ,:addNewPriceFlag AS [新単価作成フラグ]
      ,:JANCode AS [JANCD]
      ,[業者JANCD]
  FROM [M_業者企業食材]
 WHERE [M_業者企業食材].[食材ID] = :shokuzaiId
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoShokuzaiCode', $shokuzaiData['企業食材']['kigyoShokuzaiCode']);
        $stmt->bindStrValue('gyoshaShokuzaiName', $shokuzaiData['業者企業食材']['gyoshaShokuzaiName']);
        $stmt->bindStrValue('gyoshaShokuzaiKana', $shokuzaiData['業者企業食材']['gyoshaShokuzaiKana']);
        $stmt->bindStrValue('kigyoShokuzaiName', $shokuzaiData['企業食材']['kigyoShokuzaiName']);
        $stmt->bindStrValue('kigyoShokuzaiKana', $shokuzaiData['企業食材']['kigyoShokuzaiKana']);
        $stmt->bindStrValue('kikakuName', $shokuzaiData['企業食材']['kikakuName']);
        $stmt->bindStrValue('kikakuKana', $shokuzaiData['企業食材']['kikakuKana']);
        $stmt->bindIntValue('daibunruiCode', $shokuzaiData['企業食材']['daibunruiCode']);
        $stmt->bindIntValue('chubunruiCode', $shokuzaiData['企業食材']['chubunruiCode']);
        $stmt->bindStrValue('handlingDateStart', $shokuzaiData['企業食材']['handlingDateStart']);
        $stmt->bindStrValue('handlingDateEnd', $shokuzaiData['企業食材']['handlingDateEnd']);
        $stmt->bindStrValue('newPriceBeginDate', $shokuzaiData['業者企業食材']['newPriceBeginDate']);
        $stmt->bindDecValue('honbuTanka', $shokuzaiData['業者企業食材']['honbuTanka']);
        $stmt->bindDecValue('newHonbuTanka', $shokuzaiData['業者企業食材']['newHonbuTanka']);
        $stmt->bindIntValue('tenpoTankaKubun', $shokuzaiData['業者企業食材']['tenpoTankaKubun']);
        $stmt->bindIntValue('newTenpoTankaKubun', $shokuzaiData['業者企業食材']['newTenpoTankaKubun']);
        $stmt->bindDecValue('tenpoTanka', $shokuzaiData['業者企業食材']['tenpoTanka']);
        $stmt->bindDecValue('newTenpoTanka', $shokuzaiData['業者企業食材']['newTenpoTanka']);
        $stmt->bindStrValue('prevNewPriceBeginDate', $shokuzaiData['業者企業食材']['prevNewPriceBeginDate']);
        $stmt->bindDecValue('prevHonbuTanka', $shokuzaiData['業者企業食材']['prevHonbuTanka']);
        $stmt->bindDecValue('prevNewHonbuTanka', $shokuzaiData['業者企業食材']['prevNewHonbuTanka']);
        $stmt->bindDecValue('prevTenpoTanka', $shokuzaiData['業者企業食材']['prevTenpoTanka']);
        $stmt->bindDecValue('prevNewTenpoTanka', $shokuzaiData['業者企業食材']['prevNewTenpoTanka']);
        $stmt->bindIntValue('tankaUnit', $shokuzaiData['業者企業食材']['tankaUnit']);
        $stmt->bindDecValue('irisu', $shokuzaiData['業者企業食材']['irisu']);
        $stmt->bindIntValue('hacchuUnit', $shokuzaiData['業者企業食材']['hacchuUnit']);
        $stmt->bindIntValue('taxKubun', $shokuzaiData['業者企業食材']['taxKubun']);
        $stmt->bindIntValue('hacchuKubun', $shokuzaiData['業者企業食材']['hacchuKubun']);
        $stmt->bindIntValue('butsuryuKubun', $shokuzaiData['業者企業食材']['butsuryuKubun']);
        if ($shokuzaiData['業者企業食材']['shokuchiKubun'] === '1') {
            $stmt->bindIntValue('soubahinKubun', '2');
        } else {
            $stmt->bindIntValue('soubahinKubun', $shokuzaiData['業者企業食材']['soubahinKubun']);
        }
        $stmt->bindIntValue('deliveryPatternCode', $shokuzaiData['業者企業食材']['deliveryPatternCode']);
        $stmt->bindIntValue('infoKanriKubun', $shokuzaiData['企業食材']['infoKanriKubun']);
        $stmt->bindStrValue('userId_1', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime_1', $updateDateTime);
        $stmt->bindIntValue('decimalHacchu', $shokuzaiData['業者企業食材']['decimalHacchu']);
        $stmt->bindStrValue('memo', $shokuzaiData['業者企業食材']['memo']);
        $stmt->bindIntValue('taxRateKubun', $shokuzaiData['企業食材']['taxRateKubun']);
        $stmt->bindStrValue('newTaxKubunBeginDate', $shokuzaiData['企業食材']['newTaxKubunBeginDate']);
        $stmt->bindIntValue('newTaxKubun', $shokuzaiData['企業食材']['newTaxKubun']);
        $stmt->bindIntValue('fileId1', $shokuzaiData['企業食材']['fileId1']);
        $stmt->bindIntValue('fileId2', $shokuzaiData['企業食材']['fileId2']);
        $stmt->bindIntValue('fileId3', $shokuzaiData['企業食材']['fileId3']);
        $stmt->bindStrValue('userId_2', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime_2', $updateDateTime);
        $stmt->bindIntValue('userType', $this->getAspitSession()->logonUserType());
        $stmt->bindIntValue('finalUpdateStatus', $finalUpdateStatus);
        $stmt->bindIntValue('addNewPriceFlag', $shokuzaiData['業者企業食材']['addNewPriceFlag']);
        $stmt->bindStrValue('JANCode', $shokuzaiData['業者企業食材']['JANCode']);
        $stmt->bindIntValue('shokuzaiId', $shokuzaiId);

        return $stmt->executeSql();
    }

    /**
     * [業者企業食材_単価] の登録処理。
     *
     * @param array  $shokuzaiData 食材データ
     * @param string $shokuzaiId   食材ID
     * @param string $nPriceIndex  食材ID枝番
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertGyoshaKigyoShokuzaiTanka(array $shokuzaiData, string $shokuzaiId, string $nPriceIndex): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [M_業者企業食材_単価]
       ([食材ID]
       ,[食材ID枝番]
       ,[規格]
       ,[規格ｶﾅ名称]
       ,[取扱開始日]
       ,[取扱終了日]
       ,[業者取扱開始日]
       ,[業者取扱終了日]
       ,[本部旧売価]
       ,[店舗旧売価]
       ,[店舗旧単価適用区分]
       ,[新単価開始日]
       ,[本部新売価]
       ,[店舗新売価]
       ,[店舗新単価適用区分]
       ,[発注単位]
       ,[発注入数]
       ,[備考]
       ,[前回本部旧売価]
       ,[前回店舗旧売価]
       ,[前回新単価開始日]
       ,[前回本部新売価]
       ,[前回店舗新売価]
       ,[業者本部旧売価]
       ,[業者店舗旧売価]
       ,[業者店舗旧単価適用区分]
       ,[業者新単価開始日]
       ,[業者本部新売価]
       ,[業者店舗新売価]
       ,[業者店舗新単価適用区分]
       ,[業者発注単位]
       ,[業者発注入数]
       ,[業者備考]
       ,[業者前回本部旧売価]
       ,[業者前回店舗旧売価]
       ,[業者前回新単価開始日]
       ,[業者前回本部新売価]
       ,[業者前回店舗新売価]
       ,[最終更新ﾕｰｻﾞID]
       ,[最終更新日付]
       ,[最終更新利用者区分]
       ,[最終更新ｽﾃｰﾀｽ]
)
SELECT  [食材ID]
       ,:nPriceIndex
       ,[規格]
       ,[規格ｶﾅ名称]
       ,[取扱開始日]
       ,[取扱終了日]
       ,[業者取扱開始日]
       ,[業者取扱終了日]
       ,:honbuTanka
       ,:tenpoTanka
       ,:tenpoTankaKubun
       ,:newPriceBeginDate
       ,:newHonbuTanka
       ,:newTenpoTanka
       ,:newTenpoTankaKubun
       ,:hacchuUnit
       ,:irisu
       ,:memo
       ,0
       ,0
       ,'9999/99/99'
       ,0
       ,0
       ,:honbuTanka_Gyosha
       ,:tenpoTanka_Gyosha
       ,:tenpoTankaKubun_Gyosha
       ,:newPriceBeginDate_Gyosha
       ,:newHonbuTanka_Gyosha
       ,:newTenpoTanka_Gyosha
       ,:newTenpoTankaKubun_Gyosha
       ,:hacchuUnit_Gyosha
       ,:irisu_Gyosha
       ,:memo_Gyosha
       ,0
       ,0
       ,'9999/99/99'
       ,0
       ,0
       ,[M_業者企業食材].[最終更新ﾕｰｻﾞID]
       ,[M_業者企業食材].[最終更新日付]
       ,[M_業者企業食材].[最終更新利用者区分]
       ,[M_業者企業食材].[最終更新ｽﾃｰﾀｽ]
  FROM [M_業者企業食材]
 WHERE [M_業者企業食材].[食材ID] = :shokuzaiId
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        //ログが正しく出ないので、「〇〇_Gyosha」と「〇〇TankaKubun」は先にセットする（動作上はどちらにしろ問題なし
        $stmt->bindDecValue('honbuTanka_Gyosha', $shokuzaiData['業者企業食材']['honbuTanka' . $nPriceIndex]);
        $stmt->bindDecValue('tenpoTanka_Gyosha', $shokuzaiData['業者企業食材']['tenpoTanka' . $nPriceIndex]);
        $stmt->bindIntValue('tenpoTankaKubun_Gyosha', $shokuzaiData['業者企業食材']['tenpoTankaKubun' . $nPriceIndex]);
        $stmt->bindStrValue('newPriceBeginDate_Gyosha', $shokuzaiData['業者企業食材']['newPriceBeginDate']);
        $stmt->bindDecValue('newHonbuTanka_Gyosha', $shokuzaiData['業者企業食材']['newHonbuTanka' . $nPriceIndex]);
        $stmt->bindDecValue('newTenpoTanka_Gyosha', $shokuzaiData['業者企業食材']['newTenpoTanka' . $nPriceIndex]);
        $stmt->bindIntValue('newTenpoTankaKubun_Gyosha', $shokuzaiData['業者企業食材']['newTenpoTankaKubun' . $nPriceIndex]);
        $stmt->bindIntValue('hacchuUnit_Gyosha', $shokuzaiData['業者企業食材']['hacchuUnit' . $nPriceIndex]);
        $stmt->bindDecValue('irisu_Gyosha', $shokuzaiData['業者企業食材']['irisu' . $nPriceIndex]);
        $stmt->bindStrValue('memo_Gyosha', $shokuzaiData['業者企業食材']['memo' . $nPriceIndex]);
        $stmt->bindIntValue('tenpoTankaKubun', $shokuzaiData['業者企業食材']['tenpoTankaKubun' . $nPriceIndex]);
        $stmt->bindIntValue('newTenpoTankaKubun', $shokuzaiData['業者企業食材']['newTenpoTankaKubun' . $nPriceIndex]);
        $stmt->bindIntValue('shokuzaiId', $shokuzaiId);
        $stmt->bindIntValue('nPriceIndex', $nPriceIndex);
        $stmt->bindDecValue('honbuTanka', $shokuzaiData['業者企業食材']['honbuTanka' . $nPriceIndex]);
        $stmt->bindDecValue('tenpoTanka', $shokuzaiData['業者企業食材']['tenpoTanka' . $nPriceIndex]);
        $stmt->bindStrValue('newPriceBeginDate', $shokuzaiData['業者企業食材']['newPriceBeginDate']);
        $stmt->bindDecValue('newHonbuTanka', $shokuzaiData['業者企業食材']['newHonbuTanka' . $nPriceIndex]);
        $stmt->bindDecValue('newTenpoTanka', $shokuzaiData['業者企業食材']['newTenpoTanka' . $nPriceIndex]);
        $stmt->bindIntValue('hacchuUnit', $shokuzaiData['業者企業食材']['hacchuUnit' . $nPriceIndex]);
        $stmt->bindDecValue('irisu', $shokuzaiData['業者企業食材']['irisu' . $nPriceIndex]);
        $stmt->bindStrValue('memo', $shokuzaiData['業者企業食材']['memo' . $nPriceIndex]);
        return $stmt->executeSql();
    }

    /**
     * [TMP_M_業者企業食材_単価_1次承認] の登録処理。
     *
     * @param array  $shokuzaiData 食材データ
     * @param string $shokuzaiId   食材ID
     * @param string $nPriceIndex  食材ID枝番
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertFirstGyoshaKigyoShokuzaiTanka(array $shokuzaiData, string $shokuzaiId, string $nPriceIndex): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [TMP_M_業者企業食材_単価_1次承認] (
        [食材ID]
       ,[食材ID枝番]
       ,[規格]
       ,[規格ｶﾅ名称]
       ,[取扱開始日]
       ,[取扱終了日]
       ,[本部旧売価]
       ,[店舗旧売価]
       ,[店舗旧単価適用区分]
       ,[新単価開始日]
       ,[本部新売価]
       ,[店舗新売価]
       ,[店舗新単価適用区分]
       ,[前回本部旧売価]
       ,[前回店舗旧売価]
       ,[前回新単価開始日]
       ,[前回本部新売価]
       ,[前回店舗新売価]
       ,[発注入数]
       ,[発注単位]
       ,[業者取扱開始日]
       ,[業者取扱終了日]
       ,[業者本部旧売価]
       ,[業者店舗旧売価]
       ,[業者店舗旧単価適用区分]
       ,[業者新単価開始日]
       ,[業者本部新売価]
       ,[業者店舗新売価]
       ,[業者店舗新単価適用区分]
       ,[業者前回本部旧売価]
       ,[業者前回店舗旧売価]
       ,[業者前回新単価開始日]
       ,[業者前回本部新売価]
       ,[業者前回店舗新売価]
       ,[業者発注入数]
       ,[業者発注単位]
       ,[備考]
       ,[業者備考]
       ,[最終更新ﾕｰｻﾞID]
       ,[最終更新日付]
       ,[最終更新利用者区分]
       ,[最終更新ｽﾃｰﾀｽ]
)
SELECT  [M_業者企業食材].[食材ID]
       ,[M_業者企業食材_単価].[食材ID枝番]
       ,[M_業者企業食材].[規格]
       ,[M_業者企業食材].[規格ｶﾅ名称]
       ,[M_業者企業食材].[取扱開始日]
       ,[M_業者企業食材].[取扱終了日]
       ,:honbuTanka AS [本部旧売価]
       ,:tenpoTanka AS [店舗旧売価]
       ,:tenpoTankaKubun AS [店舗旧単価適用区分]
       ,:newPriceBeginDate AS [新単価開始日]
       ,:newHonbuTanka AS [本部新売価]
       ,:newTenpoTanka AS [店舗新売価]
       ,:newTenpoTankaKubun AS [店舗新単価適用区分]
       ,:prevHonbuTanka AS [前回本部旧売価]
       ,:prevTenpoTanka AS [前回店舗旧売価]
       ,:prevNewPriceBeginDate AS [前回新単価開始日]
       ,:prevNewHonbuTanka AS [前回本部新売価]
       ,:prevNewTenpoTanka AS [前回店舗新売価]
       ,:irisu AS [発注入数]
       ,:hacchuUnit AS [発注単位]
       ,[M_業者企業食材_単価].[業者取扱開始日]
       ,[M_業者企業食材_単価].[業者取扱終了日]
       ,[M_業者企業食材_単価].[業者本部旧売価]
       ,[M_業者企業食材_単価].[業者店舗旧売価]
       ,[M_業者企業食材_単価].[業者店舗旧単価適用区分]
       ,[M_業者企業食材_単価].[業者新単価開始日]
       ,[M_業者企業食材_単価].[業者本部新売価]
       ,[M_業者企業食材_単価].[業者店舗新売価]
       ,[M_業者企業食材_単価].[業者店舗新単価適用区分]
       ,[M_業者企業食材_単価].[業者前回本部旧売価]
       ,[M_業者企業食材_単価].[業者前回店舗旧売価]
       ,[M_業者企業食材_単価].[業者前回新単価開始日]
       ,[M_業者企業食材_単価].[業者前回本部新売価]
       ,[M_業者企業食材_単価].[業者前回店舗新売価]
       ,[M_業者企業食材_単価].[業者発注入数]
       ,[M_業者企業食材_単価].[業者発注単位]
       ,:memo AS [備考]
       ,[M_業者企業食材_単価].[業者備考]
       ,[M_業者企業食材].[最終更新ﾕｰｻﾞID]
       ,[M_業者企業食材].[最終更新日付]
       ,[M_業者企業食材].[最終更新利用者区分]
       ,[M_業者企業食材].[最終更新ｽﾃｰﾀｽ]
  FROM [M_業者企業食材]
 INNER JOIN [M_業者企業食材_単価]
    ON [M_業者企業食材_単価].[食材ID] = [M_業者企業食材].[食材ID]
   AND [M_業者企業食材_単価].[食材ID枝番] = :nPriceIndex
 WHERE [M_業者企業食材].[食材ID] = :shokuzaiId
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindDecValue('honbuTanka', $shokuzaiData['業者企業食材']['honbuTanka' . $nPriceIndex]);
        $stmt->bindIntValue('tenpoTankaKubun', $shokuzaiData['業者企業食材']['tenpoTankaKubun' . $nPriceIndex]);
        $stmt->bindDecValue('tenpoTanka', $shokuzaiData['業者企業食材']['tenpoTanka' . $nPriceIndex]);
        $stmt->bindStrValue('newPriceBeginDate', $shokuzaiData['業者企業食材']['newPriceBeginDate']);
        $stmt->bindDecValue('newHonbuTanka', $shokuzaiData['業者企業食材']['newHonbuTanka' . $nPriceIndex]);
        $stmt->bindIntValue('newTenpoTankaKubun', $shokuzaiData['業者企業食材']['newTenpoTankaKubun' . $nPriceIndex]);
        $stmt->bindDecValue('newTenpoTanka', $shokuzaiData['業者企業食材']['newTenpoTanka' . $nPriceIndex]);
        $stmt->bindDecValue('prevHonbuTanka', $shokuzaiData['業者企業食材']['prevHonbuTanka' . $nPriceIndex]);
        $stmt->bindDecValue('prevTenpoTanka', $shokuzaiData['業者企業食材']['prevTenpoTanka' . $nPriceIndex]);
        $stmt->bindStrValue('prevNewPriceBeginDate', $shokuzaiData['業者企業食材']['prevNewPriceBeginDate']);
        $stmt->bindDecValue('prevNewHonbuTanka', $shokuzaiData['業者企業食材']['prevNewHonbuTanka' . $nPriceIndex]);
        $stmt->bindDecValue('prevNewTenpoTanka', $shokuzaiData['業者企業食材']['prevNewTenpoTanka' . $nPriceIndex]);
        $stmt->bindDecValue('irisu', $shokuzaiData['業者企業食材']['irisu' . $nPriceIndex]);
        $stmt->bindIntValue('hacchuUnit', $shokuzaiData['業者企業食材']['hacchuUnit' . $nPriceIndex]);
        $stmt->bindStrValue('memo', $shokuzaiData['業者企業食材']['memo' . $nPriceIndex]);
        $stmt->bindIntValue('shokuzaiId', $shokuzaiId);
        $stmt->bindIntValue('nPriceIndex', $nPriceIndex);

        return $stmt->executeSql();
    }

    /**
     * 仕入先追加配送ﾊﾟﾀｰﾝ_1次承認の登録
     *
     * @param string $shokuzaiId     食材ID
     * @param array  $shokuzaiData   食材データ
     * @param string $updateDateTime 更新日時
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertFirstAddDeliveryPattern(string $shokuzaiId, array $shokuzaiData, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE dbo.[TMP_M_仕入先追加配送ﾊﾟﾀｰﾝ_1次承認]
 WHERE dbo.[TMP_M_仕入先追加配送ﾊﾟﾀｰﾝ_1次承認].[食材ID] = :shokuzaiId
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shokuzaiId', $shokuzaiId);

        $stmt->executeSql();

        $result = 0;
        foreach ($shokuzaiData['追加配送ﾊﾟﾀｰﾝCDﾘｽﾄ'] as $code) {
            //SQL構築
            $sql = <<<SQL
INSERT INTO [TMP_M_仕入先追加配送ﾊﾟﾀｰﾝ_1次承認]
      ([食材ID]
      ,[配送ﾊﾟﾀｰﾝCD]
      ,[仕入先CD]
      ,[業者食材CD]
      ,[企業CD]
      ,[企業食材CD]
      ,[ﾕｰｻﾞID]
      ,[更新日付]
      )
VALUES(:shokuzaiId
      ,:deliveryPatternCode
      ,:shiiresakiCode
      ,:gyoshaShokuzaiCode
      ,:kigyoCode
      ,:kigyoShokuzaiCode
      ,:userId
      ,:updateDateTime
)
SQL;
            //SQL実行
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('shokuzaiId', $shokuzaiId);
            $stmt->bindIntValue('deliveryPatternCode', $code);
            $stmt->bindIntValue('shiiresakiCode', $shokuzaiData['企業食材']['shiiresakiCode']);
            $stmt->bindStrValue('gyoshaShokuzaiCode', $shokuzaiData['業者企業食材']['gyoshaShokuzaiCode']);
            $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
            $stmt->bindStrValue('kigyoShokuzaiCode', $shokuzaiData['企業食材']['kigyoShokuzaiCode']);
            $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
            $stmt->bindStrValue('updateDateTime', $updateDateTime);
            $result += $stmt->executeSql();
        }
        return $result;
    }

    /**
     * [M_業者企業食材]、[M_業者企業食材_承認履歴] の更新処理。
     *
     * @param string $shoriType         処理タイプ（reject:却下 or remand:差し戻し）
     * @param string $reason            差し戻し/却下理由
     * @param string $shoninStatus      承認ステータス
     * @param string $shokuzaiId        食材ID
     * @param string $updateDateTime    更新日付
     * @param string $finalUpdateStatus 最終更新ステータス
     * @return int 更新件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public
    function updateGyoshaKigyoShokuzaiForShonin(string $shoriType, string $reason, string $shoninStatus, string $shokuzaiId, string $updateDateTime, string $finalUpdateStatus): int
    {
        $return = 0;
        //SQL構築
        $sql = <<<SQL
UPDATE [M_業者企業食材]
   SET [最終更新ﾕｰｻﾞID] = :userId
      ,[最終更新日付] = :updateDateTime
      ,[最終更新利用者区分] = :userType
      ,[最終更新ｽﾃｰﾀｽ] = :finalUpdateStatus
      ,[企業更新ﾌﾗｸﾞ] = :kigyoUpdateFlag
 WHERE [食材ID] = :shokuzaiId
SQL;
        //差し戻し時は [TMP_M_業者企業食材_1次承認] を更新対象テーブルとする
        if ($shoriType === 'remand') {
            $search = '[M_業者企業食材]';
            $replace = '[TMP_M_業者企業食材_1次承認]';
            $sql = str_replace($search, $replace, $sql);
            $search = ',[企業更新ﾌﾗｸﾞ] = :kigyoUpdateFlag';
            $sql = str_replace($search, '', $sql);
        }
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindIntValue('userType', $this->getAspitSession()->logonUserType());
        $stmt->bindIntValue('finalUpdateStatus', $finalUpdateStatus);
        if ($shoriType !== 'remand') {
            $stmt->bindIntValue('kigyoUpdateFlag',
                in_array($shoninStatus, [ShoninStatus::UNAPPROVED_INSERT, ShoninStatus::FIRST_APPROVED_INSERT, ShoninStatus::REMANDED_INSERT]) ? '0' : '1');
        }
        $stmt->bindIntValue('shokuzaiId', $shokuzaiId);
        $return += $stmt->executeSql();

        //SQL構築
        $sql = <<<SQL
UPDATE [M_業者企業食材_承認履歴]
   SET [ステータス] = :shoninStatus
      ,[却下ID] = :userId
      ,[却下日時] = :updateDateTime_1
      ,[却下理由] = :reason
      ,[プログラムID] = 'TMF430'
      ,[更新日時] = :updateDateTime_2
 WHERE [食材ID] = :shokuzaiId_1
   AND [更新日時] = (SELECT TOP 1 [更新日時]
                       FROM [M_業者企業食材_承認履歴]
                      WHERE [食材ID] = :shokuzaiId_2
                      ORDER BY [更新日時] DESC)
SQL;
        //差し戻し時は項目名を置換
        if ($shoriType === 'remand') {
            $search = '却下';
            $replace = '差し戻し';
            $sql = str_replace($search, $replace, $sql);
        }
        //SQL実行
        $stmt = $this->prepare($sql);
        if ($shoriType === 'remand') {
            $stmt->bindIntValue('shoninStatus',
                $shoninStatus === ShoninStatus::FIRST_APPROVED_INSERT ? ShoninStatus::REMANDED_INSERT : ShoninStatus::REMANDED_UPDATE);
        } else {
            $stmt->bindIntValue('shoninStatus',
                in_array($shoninStatus, [ShoninStatus::UNAPPROVED_INSERT, ShoninStatus::FIRST_APPROVED_INSERT, ShoninStatus::REMANDED_INSERT]) ? ShoninStatus::REJECTED_INSERT : ShoninStatus::REJECTED_UPDATE);
        }
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('reason', $reason);
        $stmt->bindStrValue('updateDateTime_1', $updateDateTime);
        $stmt->bindStrValue('updateDateTime_2', $updateDateTime);
        $stmt->bindIntValue('shokuzaiId_1', $shokuzaiId);
        $stmt->bindIntValue('shokuzaiId_2', $shokuzaiId);
        $return += $stmt->executeSql();

        return $return;
    }

    /**
     * M_FDB商品関連_企業の登録処理。
     *
     * @param array  $shokuzaiData   食材データ
     * @param array  $requestData    画面引継値
     * @param string $updateDateTime 更新日時
     * @param bool   $isSVR          True:SVR FALSE:SVR以外
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public
    function insertFdbInformation(array $shokuzaiData, array $requestData, string $updateDateTime, bool $isSVR): int
    {
        //SQL構築（事前削除）
        $sql = <<<SQL
DELETE FROM dbo.[M_FDB商品関連_企業]
 WHERE dbo.[M_FDB商品関連_企業].[業者CD]     = :shiiresakiCode
   AND dbo.[M_FDB商品関連_企業].[企業CD]     = :kigyoCode
   AND dbo.[M_FDB商品関連_企業].[業者食材CD] = :gyoshaShokuzaiCode
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $shokuzaiData['企業食材']['shiiresakiCode']);
        if ($isSVR) {
            $stmt->bindIntValue('kigyoCode', $shokuzaiData['企業食材']['kigyoCode']);
        } else {
            $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        }
        $stmt->bindStrValue('gyoshaShokuzaiCode', $shokuzaiData['業者企業食材']['gyoshaShokuzaiCode']);
        $stmt->executeSql();

        //SQL構築（登録）
        $sql = <<<SQL
INSERT INTO [M_FDB商品関連_企業]
      (業者CD
      ,企業CD
      ,業者食材CD
      ,メーカーコード
      ,メーカープライベートコード
      ,共通商品コード
      ,ITFコード
      ,FDBFLG
      ,TBLFLG
      ,ﾕｰｻﾞID
      ,更新日付
      )
VALUES(:shiiresakiCode
      ,:kigyoCode
      ,:gyoshaShokuzaiCode
      ,:makerCode
      ,:makerPrivateCode
      ,:commonShohinCode
      ,:ITFCode
      ,:FDBFLG
      ,:TBLFLG
      ,:userId
      ,:updateDateTime
)
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $shokuzaiData['企業食材']['shiiresakiCode']);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('gyoshaShokuzaiCode', $shokuzaiData['業者企業食材']['gyoshaShokuzaiCode']);
        $stmt->bindStrValue('makerCode', $requestData['makerCode']);
        $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
        $stmt->bindStrValue('commonShohinCode', $requestData['kyotuShohinCode']);
        $stmt->bindStrValue('ITFCode', '');
        $stmt->bindIntValue('FDBFLG', $requestData['FDBFLG']);
        $stmt->bindIntValue('TBLFLG', $requestData['TBLFLG']);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        return $stmt->executeSql();
    }

    /**
     * 企業食材の登録処理。
     *
     * @param array  $shokuzaiData      食材データ
     * @param string $shokuzaiId        食材ID
     * @param string $finalUpdateStatus 最終更新ｽﾃｰﾀｽ
     * @param string $updateDateTime    更新日時
     * @param bool   $isSVR             True:SVR FALSE:SVR以外
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public
    function insertKigyoShokuzai(array $shokuzaiData, string $shokuzaiId, string $finalUpdateStatus, string $updateDateTime, bool $isSVR): int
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
       ,[振替単価]
       ,[振替単価適用区分]
       ,[新振替単価]
       ,[新振替単価適用区分]
       ,[半製品原価]
       ,[本部配送ﾊﾟﾀｰﾝCD]
       ,[商品区分]
       ,[自社管理項目]
       ,[ロス管理対象区分]
       ,[新半製品開始日]
       ,[新半製品原価]
       ,[半製品取扱開始日]
       ,[半製品取扱終了日]
       ,[ﾕｰｻﾞID]
       ,[更新日付]
       ,[小分け対象ﾌﾗｸﾞ]
       ,[相場品初期単価]
       ,[調理単位2使用区分], [調理単位2CD], [調理倍率2], [廃棄率2]
       ,[調理単位3使用区分], [調理単位3CD], [調理倍率3], [廃棄率3]
       ,[半製品添付ﾌｧｲﾙID1]
       ,[半製品添付ﾌｧｲﾙID2]
       ,[半製品添付ﾌｧｲﾙID3]
       ,[最終更新ﾕｰｻﾞID]
       ,[最終更新日付]
       ,[最終更新利用者区分]
       ,[最終更新ｽﾃｰﾀｽ]
)
VALUES (:kigyoCode
       ,:kigyoShokuzaiCode
       ,:kigyoShokuzaiName
       ,:kigyoShokuzaiKana
       ,:hanseihinKubun
       ,'9999/99/99'
       ,:shokuzaiId
       ,0
       ,:daibunruiCode
       ,:chubunruiCode
       ,:deliveryKubun
       ,:deliveryBumonCode
       ,:cookUnitCode1
       ,:cookRate1
       ,:lossRate1
       ,:shiireKubun
       ,:expensesKubun
       ,:tanabanCode
       ,:zaikoUnit
       ,:honbuHacchuUnit
       ,:honbuIrisu
       ,:newChangePriceBeginDate
       ,:changePrice
       ,:changePriceKubun
       ,:newChangePrice
       ,:newChangePriceKubun
       ,:tankaHanseihin
       ,:deliveryPatternCode
       ,:brandKubun
       ,:jishaKanriItem
       ,:lossKanriTargetKubun
       ,:newPriceBeginDateHanseihin
       ,:newTankaHanseihin
       ,:handlingDateStartHanseihin
       ,:handlingDateEndHanseihin
       ,:userId_1
       ,:updateDateTime_1
       ,:kowakeTargetFlag
       ,:soubahinInitialTanka
       ,:cookUnitUseKubun2, :cookUnitCode2, :cookRate2, :lossRate2
       ,:cookUnitUseKubun3, :cookUnitCode3, :cookRate3, :lossRate3
       ,:fileId1
       ,:fileId2
       ,:fileId3
       ,:userId_2
       ,:updateDateTime_2
       ,:userType
       ,:finalUpdateStatus
)
SQL;
        //使用しない調理単位はセット不要
        if ($shokuzaiData['企業食材']['cookUnitUseKubun2'] !== '1') {
            $search = ',[調理単位2使用区分], [調理単位2CD], [調理倍率2], [廃棄率2]';
            $sql = str_replace($search, '', $sql);
            $search = ',:cookUnitUseKubun2, :cookUnitCode2, :cookRate2, :lossRate2';
            $sql = str_replace($search, '', $sql);
        }
        if ($shokuzaiData['企業食材']['cookUnitUseKubun3'] !== '1') {
            $search = ',[調理単位3使用区分], [調理単位3CD], [調理倍率3], [廃棄率3]';
            $sql = str_replace($search, '', $sql);
            $search = ',:cookUnitUseKubun3, :cookUnitCode3, :cookRate3, :lossRate3';
            $sql = str_replace($search, '', $sql);
        }

        if ($shokuzaiData['企業食材']['soubahinInitialTanka'] === "") {
            //相場品初期単価は指定無しの場合セットしない
            $sql = str_replace(',[相場品初期単価]', '', $sql);
            $sql = str_replace(',:soubahinInitialTanka', '', $sql);
        }

        //SQL実行
        $stmt = $this->prepare($sql);
        if ($isSVR) {
            $stmt->bindIntValue('kigyoCode', $shokuzaiData['企業食材']['kigyoCode']);
        } else {
            $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        }
        $stmt->bindStrValue('kigyoShokuzaiCode', $shokuzaiData['企業食材']['kigyoShokuzaiCode']);
        $stmt->bindStrValue('kigyoShokuzaiName', $shokuzaiData['企業食材']['kigyoShokuzaiName']);
        $stmt->bindStrValue('kigyoShokuzaiKana', $shokuzaiData['企業食材']['kigyoShokuzaiKana']);
        $stmt->bindIntValue('hanseihinKubun', $shokuzaiData['企業食材']['hanseihinKubun']);
        $stmt->bindIntValue('shokuzaiId', $shokuzaiId);
        $stmt->bindIntValue('daibunruiCode', $shokuzaiData['企業食材']['daibunruiCode']);
        $stmt->bindIntValue('chubunruiCode', $shokuzaiData['企業食材']['chubunruiCode']);
        $stmt->bindIntValue('deliveryKubun', $shokuzaiData['企業食材']['deliveryKubun']);
        $stmt->bindIntValue('deliveryBumonCode', $shokuzaiData['企業食材']['deliveryBumonCode']);
        $stmt->bindIntValue('cookUnitCode1', $shokuzaiData['企業食材']['cookUnitCode']);
        $stmt->bindDecValue('cookRate1', $shokuzaiData['企業食材']['cookRate']);
        $stmt->bindDecValue('lossRate1', $shokuzaiData['企業食材']['lossRate']);
        $stmt->bindIntValue('shiireKubun', $shokuzaiData['企業食材']['shiireKubun']);
        $stmt->bindIntValue('expensesKubun', $shokuzaiData['企業食材']['expensesKubun']);
        $stmt->bindIntValue('tanabanCode', $shokuzaiData['企業食材']['tanabanCode']);
        $stmt->bindIntValue('zaikoUnit', $shokuzaiData['企業食材']['zaikoUnit']);
        $stmt->bindIntValue('honbuHacchuUnit', $shokuzaiData['企業食材']['honbuHacchuUnit']);
        $stmt->bindDecValue('honbuIrisu', $shokuzaiData['企業食材']['honbuIrisu']);
        $stmt->bindStrValue('newChangePriceBeginDate', $shokuzaiData['企業食材']['newChangePriceBeginDate']);
        $stmt->bindIntValue('changePriceKubun', $shokuzaiData['企業食材']['changePriceKubun']);
        $stmt->bindDecValue('changePrice', $shokuzaiData['企業食材']['changePrice']);
        $stmt->bindIntValue('newChangePriceKubun', $shokuzaiData['企業食材']['newChangePriceKubun']);
        $stmt->bindDecValue('newChangePrice', $shokuzaiData['企業食材']['newChangePrice']);
        $stmt->bindDecValue('tankaHanseihin', $shokuzaiData['企業食材']['tankaHanseihin']);
        $stmt->bindIntValue('deliveryPatternCode', $shokuzaiData['企業食材']['honbuDeliveryPatternCode']);
        $stmt->bindIntValue('brandKubun', $shokuzaiData['企業食材']['brandKubun']);
        $stmt->bindStrValue('jishaKanriItem', $shokuzaiData['企業食材']['jishaKanriItem']);
        $stmt->bindIntValue('lossKanriTargetKubun', $shokuzaiData['企業食材']['lossKanriTargetKubun']);
        $stmt->bindStrValue('newPriceBeginDateHanseihin', $shokuzaiData['企業食材']['newPriceBeginDateHanseihin']);
        $stmt->bindDecValue('newTankaHanseihin', $shokuzaiData['企業食材']['newTankaHanseihin']);
        $stmt->bindStrValue('handlingDateStartHanseihin', $shokuzaiData['企業食材']['handlingDateStartHanseihin']);
        $stmt->bindStrValue('handlingDateEndHanseihin', $shokuzaiData['企業食材']['handlingDateEndHanseihin']);
        $stmt->bindStrValue('userId_1', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime_1', $updateDateTime);
        $stmt->bindIntValue('kowakeTargetFlag', $shokuzaiData['企業食材']['kowakeTargetFlag']);
        if ($shokuzaiData['企業食材']['soubahinInitialTanka'] !== "") {
            $stmt->bindDecValue('soubahinInitialTanka', $shokuzaiData['企業食材']['soubahinInitialTanka']);
        }
        if ($shokuzaiData['企業食材']['cookUnitUseKubun2'] === '1') {
            $stmt->bindIntValue('cookUnitUseKubun2', $shokuzaiData['企業食材']['cookUnitUseKubun2']);
            $stmt->bindIntValue('cookUnitCode2', $shokuzaiData['企業食材']['cookUnitCode2']);
            $stmt->bindDecValue('cookRate2', $shokuzaiData['企業食材']['cookRate2']);
            $stmt->bindDecValue('lossRate2', $shokuzaiData['企業食材']['lossRate2']);
        }
        if ($shokuzaiData['企業食材']['cookUnitUseKubun3'] === '1') {
            $stmt->bindIntValue('cookUnitUseKubun3', $shokuzaiData['企業食材']['cookUnitUseKubun3']);
            $stmt->bindIntValue('cookUnitCode3', $shokuzaiData['企業食材']['cookUnitCode3']);
            $stmt->bindDecValue('cookRate3', $shokuzaiData['企業食材']['cookRate3']);
            $stmt->bindDecValue('lossRate3', $shokuzaiData['企業食材']['lossRate3']);
        }
        if ($shokuzaiData['企業食材']['hanseihinKubun'] === "1") {
            //半製品の場合のみセット
            $stmt->bindIntValue('fileId1', $shokuzaiData['企業食材']['fileId1']);
            $stmt->bindIntValue('fileId2', $shokuzaiData['企業食材']['fileId2']);
            $stmt->bindIntValue('fileId3', $shokuzaiData['企業食材']['fileId3']);
        } else {
            //半製品でなければ 0 をセット
            $stmt->bindIntValue('fileId1', "0");
            $stmt->bindIntValue('fileId2', "0");
            $stmt->bindIntValue('fileId3', "0");
        }
        $stmt->bindStrValue('userId_2', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime_2', $updateDateTime);
        $stmt->bindIntValue('userType', $this->getAspitSession()->logonUserType());
        $stmt->bindIntValue('finalUpdateStatus', $finalUpdateStatus);

        return $stmt->executeSql();
    }

    /**
     * 仕入先追加配送ﾊﾟﾀｰﾝの削除
     *
     * @param string $shokuzaiId 食材ID
     * @return int 削除件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public
    function deleteAddDeliveryPattern(string $shokuzaiId): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE dbo.[M_仕入先追加配送ﾊﾟﾀｰﾝ]
 WHERE dbo.[M_仕入先追加配送ﾊﾟﾀｰﾝ].[食材ID] = :shokuzaiId
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shokuzaiId', $shokuzaiId);

        return $stmt->executeSql();
    }

    /**
     * 仕入先追加配送ﾊﾟﾀｰﾝの登録
     *
     * @param string $shokuzaiId     食材ID
     * @param array  $shokuzaiData   食材データ
     * @param string $updateDateTime 更新日時
     * @param bool   $isSVR          True:SVR FALSE:SVR以外
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public
    function insertAddDeliveryPattern(string $shokuzaiId, array $shokuzaiData, string $updateDateTime, bool $isSVR): int
    {
        $result = 0;
        foreach ($shokuzaiData['追加配送ﾊﾟﾀｰﾝCDﾘｽﾄ'] as $code) {
            //SQL構築
            $sql = <<<SQL
INSERT INTO [M_仕入先追加配送ﾊﾟﾀｰﾝ]
      ([食材ID]
      ,[配送ﾊﾟﾀｰﾝCD]
      ,[仕入先CD]
      ,[業者食材CD]
      ,[企業CD]
      ,[企業食材CD]
      ,[ﾕｰｻﾞID]
      ,[更新日付]
      )
VALUES(:shokuzaiId
      ,:deliveryPatternCode
      ,:shiiresakiCode
      ,:gyoshaShokuzaiCode
      ,:kigyoCode
      ,:kigyoShokuzaiCode
      ,:userId
      ,:updateDateTime
)
SQL;
            //SQL実行
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('shokuzaiId', $shokuzaiId);
            $stmt->bindIntValue('deliveryPatternCode', $code);
            $stmt->bindIntValue('shiiresakiCode', $shokuzaiData['企業食材']['shiiresakiCode']);
            $stmt->bindStrValue('gyoshaShokuzaiCode', $shokuzaiData['業者企業食材']['gyoshaShokuzaiCode']);
            if ($isSVR) {
                $stmt->bindIntValue('kigyoCode', $shokuzaiData['企業食材']['kigyoCode']);
            } else {
                $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
            }
            $stmt->bindStrValue('kigyoShokuzaiCode', $shokuzaiData['企業食材']['kigyoShokuzaiCode']);
            $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
            $stmt->bindStrValue('updateDateTime', $updateDateTime);
            $result += $stmt->executeSql();
        }
        return $result;
    }

    /**
     * 配送部門追加配送ﾊﾟﾀｰﾝの削除
     *
     * @param array $shokuzaiData 食材データ
     * @param bool  $isSVR        True:SVR FALSE:SVR以外
     * @return int 削除件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public
    function deleteAddHonbuDeliveryPattern(array $shokuzaiData, $isSVR): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE dbo.[M_配送部門追加配送ﾊﾟﾀｰﾝ]
 WHERE dbo.[M_配送部門追加配送ﾊﾟﾀｰﾝ].[企業CD]     = :kigyoCode
   AND dbo.[M_配送部門追加配送ﾊﾟﾀｰﾝ].[企業食材CD] = :kigyoShokuzaiCode
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        if ($isSVR) {
            $stmt->bindIntValue('kigyoCode', $shokuzaiData['企業食材']['kigyoCode']);
        } else {
            $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        }
        $stmt->bindStrValue('kigyoShokuzaiCode', $shokuzaiData['企業食材']['kigyoShokuzaiCode']);

        return $stmt->executeSql();
    }

    /**
     * 配送部門追加配送ﾊﾟﾀｰﾝの登録
     *
     * @param array  $shokuzaiData   食材データ
     * @param string $updateDateTime 更新日時
     * @param bool   $isSVR          True:SVR FALSE:SVR以外
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public
    function insertAddHonbuDeliveryPattern(array $shokuzaiData, string $updateDateTime, bool $isSVR): int
    {
        $result = 0;
        foreach ($shokuzaiData['本部追加配送ﾊﾟﾀｰﾝCDﾘｽﾄ'] as $code) {
            //SQL構築
            $sql = <<<SQL
INSERT INTO [M_配送部門追加配送ﾊﾟﾀｰﾝ]
      ([食材ID]
      ,[企業CD]
      ,[企業食材CD]
      ,[配送ﾊﾟﾀｰﾝCD]
      ,[配送部門CD]
      ,[業者食材CD]
      ,[ﾕｰｻﾞID]
      ,[更新日付]
      )
VALUES(0
      ,:kigyoCode
      ,:kigyoShokuzaiCode
      ,:deliveryPatternCode
      ,:deliveryBumonCode
      ,:gyoshaShokuzaiCode
      ,:userId
      ,:updateDateTime
)
SQL;
            //SQL実行
            $stmt = $this->prepare($sql);
            if ($isSVR) {
                $stmt->bindIntValue('kigyoCode', $shokuzaiData['企業食材']['kigyoCode']);
            } else {
                $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
            }
            $stmt->bindStrValue('kigyoShokuzaiCode', $shokuzaiData['企業食材']['kigyoShokuzaiCode']);
            $stmt->bindIntValue('deliveryPatternCode', $code);
            $stmt->bindIntValue('deliveryBumonCode', $shokuzaiData['企業食材']['deliveryBumonCode']);
            $stmt->bindStrValue('gyoshaShokuzaiCode', $shokuzaiData['業者企業食材']['gyoshaShokuzaiCode']);
            $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
            $stmt->bindStrValue('updateDateTime', $updateDateTime);
            $result += $stmt->executeSql();
        }
        return $result;
    }

    /**
     * [M_業者企業食材] の更新処理
     *
     * @param string $updateDateTime    企業反映日付
     * @param array  $requestData       引継値
     * @param array  $shokuzaiData      食材データ
     * @param array  $masterSettingData マスタ設定データ
     * @param string $finalUpdateStatus 最終更新ステータス
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public
    function updateGyoshaKigyoShokuzai(string $updateDateTime, array $requestData, array $shokuzaiData, array $masterSettingData, string $finalUpdateStatus): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [M_業者企業食材] SET
       [業者食材CD] = :gyoshaShokuzaiCode_1
      ,[業者食材名称] = :gyoshaShokuzaiName_1
      ,[業者食材ｶﾅ名称] = :gyoshaShokuzaiKana_1
      ,[規格] = :kikakuName_1
      ,[規格ｶﾅ名称] = :kikakuKana_1
      ,[取扱開始日] = :handlingDateStart_1
      ,[取扱終了日] = :handlingDateEnd_1
      ,[単価単位] = :tankaUnit_1
      ,[消費税区分] = :taxKubun_1
      ,[発注区分] = :hacchuKubun_1
      ,[物流区分] = :butsuryuKubun_1
      ,[小数発注] = :decimalHacchu_1
      ,[備考] = :memo_1
      ,[相場品区分] = :soubahinKubun_1
      ,[配送ﾊﾟﾀｰﾝCD] = :deliveryPatternCode_1
      ,[商品情報管理区分] = :infoKanriKubun_1
      ,[本部旧売価] = :honbuTanka_1
      ,[店舗旧売価] = :tenpoTanka_1
      ,[店舗旧単価適用区分] = :tenpoTankaKubun_1
      ,[新単価開始日] = :newPriceBeginDate_1
      ,[本部新売価] = :newHonbuTanka_1
      ,[店舗新売価] = :newTenpoTanka_1
      ,[店舗新単価適用区分] = :newTenpoTankaKubun_1
      ,[発注単位] = :hacchuUnit_1
      ,[発注入数] = :irisu_1
      ,[新消費税区分開始日] = :newTaxKubunBeginDate_1
      ,[新消費税区分] = :newTaxKubun_1
      ,[前回本部旧売価] = :prevHonbuTanka_1
      ,[前回店舗旧売価] = :prevTenpoTanka_1
      ,[前回新単価開始日] = :prevNewPriceBeginDate_1
      ,[前回本部新売価] = :prevNewHonbuTanka_1
      ,[前回店舗新売価] = :prevNewTenpoTanka_1
      ,[新二次店開始日] = [業者新二次店開始日]
      ,[二次店仕入先CD] = [業者二次店仕入先CD]
      ,[新二次店仕入先CD] = [業者新二次店仕入先CD]
      ,[企業反映ﾕｰｻﾞID] = :userId_1
      ,[企業反映日付] = :updateDateTime_1
      ,[企業食材CD] = :kigyoShokuzaiCode
      ,[食材承認ﾙｰﾄCD] = :shoninRouteCode
      ,[消費税率区分] = :taxRateKubun_1
      ,[添付ﾌｧｲﾙID1] = :fileId1
      ,[添付ﾌｧｲﾙID2] = :fileId2
      ,[添付ﾌｧｲﾙID3] = :fileId3
      ,[最終更新ﾕｰｻﾞID] = :userId_2
      ,[最終更新日付] = :updateDateTime_2
      ,[最終更新利用者区分] = :userType
      ,[最終更新ｽﾃｰﾀｽ] = :finalUpdateStatus
      ,[JANCD] = :JANCode
      ,[大分類CD] = :daibunruiCode_1
      ,[中分類CD] = :chubunruiCode_1
SQL;
        if ($requestData['hidShoriMode'] !== ShoriMode::SHONIN) {
            //以下項目は承認以外のときのみ更新対象
            $sql .= <<<PARTS
      ,[企業食材名称] = CASE WHEN [M_仕入先].[発注区分] > 2 OR [登録日付] IS NULL THEN :kigyoShokuzaiName_1 ELSE [企業食材名称] END
      ,[企業食材ｶﾅ名称] = CASE WHEN [M_仕入先].[発注区分] > 2 OR [登録日付] IS NULL THEN :kigyoShokuzaiKana_1 ELSE [企業食材ｶﾅ名称] END
      ,[温度帯] = CASE WHEN [M_仕入先].[発注区分] > 2 OR [登録日付] IS NULL THEN :temperatureZone_1 ELSE [温度帯] END
      ,[不定貫対象区分] = CASE WHEN [M_仕入先].[発注区分] > 2 OR [登録日付] IS NULL THEN :futeikanTargetKubun_1 ELSE [不定貫対象区分] END
      ,[伝票明細入力対象区分] = CASE WHEN [M_仕入先].[発注区分] > 2 OR [登録日付] IS NULL THEN :denpyoMeisaiInputTargetKubun_1 ELSE [伝票明細入力対象区分] END
      ,[業者単価単位] = CASE WHEN [M_仕入先].[発注区分] > 2 OR [登録日付] IS NULL THEN :tankaUnit_2 ELSE [業者単価単位] END
      ,[業者消費税区分] = CASE WHEN [M_仕入先].[発注区分] > 2 OR [登録日付] IS NULL THEN :taxKubun_2 ELSE [業者消費税区分] END
      ,[業者発注区分] = CASE WHEN [M_仕入先].[発注区分] > 2 OR [登録日付] IS NULL THEN :hacchuKubun_2 ELSE [業者発注区分] END
      ,[業者物流区分] = CASE WHEN [M_仕入先].[発注区分] > 2 OR [登録日付] IS NULL THEN :butsuryuKubun_2 ELSE [業者物流区分] END
      ,[業者小数発注] = CASE WHEN [M_仕入先].[発注区分] > 2 OR [登録日付] IS NULL THEN :decimalHacchu_2 ELSE [業者小数発注] END
      ,[業者備考] = CASE WHEN [M_仕入先].[発注区分] > 2 OR [登録日付] IS NULL THEN :memo_2 ELSE [業者備考] END
      ,[業者相場品区分] = CASE WHEN [M_仕入先].[発注区分] > 2 OR [登録日付] IS NULL THEN :soubahinKubun_2 ELSE [業者相場品区分] END
      ,[業者本部旧売価] = CASE WHEN [M_仕入先].[発注区分] > 2 OR [登録日付] IS NULL THEN :honbuTanka_2 ELSE [業者本部旧売価] END
      ,[業者店舗旧売価] = CASE WHEN [M_仕入先].[発注区分] > 2 OR [登録日付] IS NULL THEN :tenpoTanka_2 ELSE [業者店舗旧売価] END
      ,[業者店舗旧単価適用区分] = CASE WHEN [M_仕入先].[発注区分] > 2 OR [登録日付] IS NULL THEN :tenpoTankaKubun_2 ELSE [業者店舗旧単価適用区分] END
      ,[業者新単価開始日] = CASE WHEN [M_仕入先].[発注区分] > 2 OR [登録日付] IS NULL THEN :newPriceBeginDate_2 ELSE [業者新単価開始日] END
      ,[業者本部新売価] = CASE WHEN [M_仕入先].[発注区分] > 2 OR [登録日付] IS NULL THEN :newHonbuTanka_2 ELSE [業者本部新売価] END
      ,[業者店舗新売価] = CASE WHEN [M_仕入先].[発注区分] > 2 OR [登録日付] IS NULL THEN :newTenpoTanka_2 ELSE [業者店舗新売価] END
      ,[業者店舗新単価適用区分] = CASE WHEN [M_仕入先].[発注区分] > 2 OR [登録日付] IS NULL THEN :newTenpoTankaKubun_2 ELSE [業者店舗新単価適用区分] END
      ,[業者発注単位] = CASE WHEN [M_仕入先].[発注区分] > 2 OR [登録日付] IS NULL THEN :hacchuUnit_2 ELSE [業者発注単位] END
      ,[業者発注入数] = CASE WHEN [M_仕入先].[発注区分] > 2 OR [登録日付] IS NULL THEN :irisu_2 ELSE [業者発注入数] END
      ,[業者新消費税区分開始日] = CASE WHEN [M_仕入先].[発注区分] > 2 OR [登録日付] IS NULL THEN :newTaxKubunBeginDate_2 ELSE [業者新消費税区分開始日] END
      ,[業者新消費税区分] = CASE WHEN [M_仕入先].[発注区分] > 2 OR [登録日付] IS NULL THEN :newTaxKubun_2 ELSE [業者新消費税区分] END
      ,[業者前回本部旧売価] = CASE WHEN [M_仕入先].[発注区分] > 2 OR [登録日付] IS NULL THEN :prevHonbuTanka_2 ELSE [業者前回本部旧売価] END
      ,[業者前回店舗旧売価] = CASE WHEN [M_仕入先].[発注区分] > 2 OR [登録日付] IS NULL THEN :prevTenpoTanka_2 ELSE [業者前回店舗旧売価] END
      ,[業者前回新単価開始日] = CASE WHEN [M_仕入先].[発注区分] > 2 OR [登録日付] IS NULL THEN :prevNewPriceBeginDate_2 ELSE [業者前回新単価開始日] END
      ,[業者前回本部新売価] = CASE WHEN [M_仕入先].[発注区分] > 2 OR [登録日付] IS NULL THEN :prevNewHonbuTanka_2 ELSE [業者前回本部新売価] END
      ,[業者前回店舗新売価] = CASE WHEN [M_仕入先].[発注区分] > 2 OR [登録日付] IS NULL THEN :prevNewTenpoTanka_2 ELSE [業者前回店舗新売価] END
      ,[業者取扱開始日] = CASE WHEN [M_仕入先].[発注区分] > 2 OR [登録日付] IS NULL THEN :handlingDateStart_2 ELSE [業者取扱開始日] END
      ,[業者取扱終了日] = CASE WHEN [M_仕入先].[発注区分] > 2 OR [登録日付] IS NULL THEN :handlingDateEnd_2 ELSE [業者取扱終了日] END
      ,[業者JANCD] = CASE WHEN [M_仕入先].[発注区分] > 2 OR [登録日付] IS NULL THEN :JANCode_2 ELSE [業者JANCD] END
PARTS;
        }
        $sql .= <<<PARTS
      ,[企業更新ﾌﾗｸﾞ] = CASE WHEN [M_仕入先].[発注区分] > 2 THEN 0 ELSE 1 END
  FROM [M_業者企業食材]
 INNER JOIN [M_仕入先]
    ON [M_仕入先].[仕入先CD] = [M_業者企業食材].[業者CD]
 INNER JOIN [M_企業仕入先]
    ON [M_企業仕入先].[企業CD] = [M_業者企業食材].[企業CD]
   AND [M_企業仕入先].[仕入先CD] = [M_業者企業食材].[業者CD]
 WHERE [食材ID] = :shokuzaiId
PARTS;
        if ($masterSettingData['企業修正']['食の安心情報ｻｰﾋﾞｽ使用区分'] !== '1') {
            //食の安心情報サービスを使用しない場合は更新対象から除外
            $search = ',[商品情報管理区分] = :infoKanriKubun_1';
            $sql = str_replace($search, '', $sql);
        }
        if ($requestData['originalDataMode'] !== DataMode::INSERT_NOT_EXISTS) {
            //仕入先からの申請時点で企業食材が存在していた場合は更新対象から除外
            $search = ',[企業食材CD] = :kigyoShokuzaiCode';
            $sql = str_replace($search, '', $sql);
        }
        if ($requestData['hidShoriMode'] === ShoriMode::SHONIN) {
            //承認モードの場合は食材承認ﾙｰﾄCDを更新対象から除外
            $search = ',[食材承認ﾙｰﾄCD] = :shoninRouteCode';
            $sql = str_replace($search, '', $sql);
        }
        if (in_array($shokuzaiData['業者企業食材']['shiiresakiHacchuKubun'], ['0', '1'])) {
            //仕入先発注区分が FAX or 未参加 の場合
            if ($requestData['hidShoriMode'] !== ShoriMode::SHONIN) {
                //承認モード以外
                $search = ',[業者取扱開始日] = CASE WHEN [M_仕入先].[発注区分] > 2 OR [登録日付] IS NULL THEN :handlingDateStart_2 ELSE [業者取扱開始日] END';
                $replace = ',[業者取扱開始日] = CASE WHEN [登録日付] IS NULL THEN :handlingDateStart_2 ELSE [業者取扱開始日] END';
                $sql = str_replace($search, $replace, $sql);
                $search = ',[業者取扱終了日] = CASE WHEN [M_仕入先].[発注区分] > 2 OR [登録日付] IS NULL THEN :handlingDateEnd_2 ELSE [業者取扱終了日] END';
                $replace = ',[業者取扱終了日] = CASE WHEN [登録日付] IS NULL THEN :handlingDateEnd_2 ELSE [業者取扱終了日] END';
                $sql = str_replace($search, $replace, $sql);
            }
        }
        if ($requestData['hidShoriMode'] === ShoriMode::SHONIN) {
            //承認モードのとき
            $search = ',[企業更新ﾌﾗｸﾞ] = CASE WHEN [M_仕入先].[発注区分] > 2 THEN 0 ELSE 1 END';
            $replace = <<<PARTS
,[企業更新ﾌﾗｸﾞ] = CASE WHEN
                      [企業食材名称] = CASE WHEN [M_企業仕入先].[業者委任ﾌﾗｸﾞ] = 1 THEN :kigyoShokuzaiName_2 ELSE [企業食材名称] END
                  AND [企業食材ｶﾅ名称] = CASE WHEN [M_企業仕入先].[業者委任ﾌﾗｸﾞ] = 1 THEN :kigyoShokuzaiKana_2 ELSE [企業食材ｶﾅ名称] END
                  AND [大分類CD] = CASE WHEN [M_企業仕入先].[業者委任ﾌﾗｸﾞ] = 1 THEN :daibunruiCode_2 ELSE [大分類CD] END
                  AND [中分類CD] = CASE WHEN [M_企業仕入先].[業者委任ﾌﾗｸﾞ] = 1 THEN :chubunruiCode_2 ELSE [中分類CD] END
                  AND [業者単価単位] = :tankaUnit_3
                  AND [業者消費税区分] = :taxKubun_3
                  AND [業者発注区分] = :hacchuKubun_3
                  AND [業者物流区分] = :butsuryuKubun_3
                  AND [業者小数発注] = :decimalHacchu_3
                  AND [業者備考] = :memo_3
                  AND [業者相場品区分] = :soubahinKubun_3
                  AND [業者本部旧売価] = :honbuTanka_3
                  AND [業者店舗旧売価] = :tenpoTanka_3
                  AND [業者店舗旧単価適用区分] = :tenpoTankaKubun_3
                  AND [業者新単価開始日] = :newPriceBeginDate_3
                  AND [業者本部新売価] = :newHonbuTanka_3
                  AND [業者店舗新売価] = :newTenpoTanka_3
                  AND [業者店舗新単価適用区分] = :newTenpoTankaKubun_3
                  AND [業者発注単位] = :hacchuUnit_3
                  AND [業者発注入数] = :irisu_3
                  AND CASE WHEN ISNULL([業者新消費税区分開始日], '') = '' THEN '9999/99/99' ELSE [業者新消費税区分開始日] END = :newTaxKubunBeginDate_3
                  AND [業者新消費税区分] = :newTaxKubun_3
                  THEN 0 ELSE 1 END
PARTS;
            $sql = str_replace($search, $replace, $sql);
        } else if ($requestData['modifiedFlagGyosha'] === '0') {
            //承認モードでない かつ 業者項目が存在する項目に対して変更が無かった場合、企業更新ﾌﾗｸﾞは更新対象外
            $search = ',[企業更新ﾌﾗｸﾞ] = CASE WHEN [M_仕入先].[発注区分] > 2 THEN 0 ELSE 1 END';
            $sql = str_replace($search, '', $sql);
        }
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('gyoshaShokuzaiCode_1', $shokuzaiData['業者企業食材']['gyoshaShokuzaiCode']);
        $stmt->bindStrValue('gyoshaShokuzaiName_1', $shokuzaiData['業者企業食材']['gyoshaShokuzaiName']);
        $stmt->bindStrValue('gyoshaShokuzaiKana_1', $shokuzaiData['業者企業食材']['gyoshaShokuzaiKana']);
        $stmt->bindStrValue('kikakuName_1', $shokuzaiData['企業食材']['kikakuName']);
        $stmt->bindStrValue('kikakuKana_1', $shokuzaiData['企業食材']['kikakuKana']);
        $stmt->bindStrValue('handlingDateStart_1', $shokuzaiData['企業食材']['handlingDateStart']);
        $stmt->bindStrValue('handlingDateEnd_1', $shokuzaiData['企業食材']['handlingDateEnd']);
        $stmt->bindIntValue('tankaUnit_1', $shokuzaiData['業者企業食材']['tankaUnit']);
        $stmt->bindIntValue('taxKubun_1', $shokuzaiData['業者企業食材']['taxKubun']);
        $stmt->bindIntValue('hacchuKubun_1', $shokuzaiData['業者企業食材']['hacchuKubun']);
        $stmt->bindIntValue('butsuryuKubun_1', $shokuzaiData['業者企業食材']['butsuryuKubun']);
        $stmt->bindIntValue('decimalHacchu_1', $shokuzaiData['業者企業食材']['decimalHacchu']);
        $stmt->bindStrValue('memo_1', $shokuzaiData['業者企業食材']['memo']);
        if ($shokuzaiData['業者企業食材']['shokuchiKubun'] === '1') {
            $stmt->bindIntValue('soubahinKubun_1', '2');
        } else {
            $stmt->bindIntValue('soubahinKubun_1', $shokuzaiData['業者企業食材']['soubahinKubun']);
        }
        $stmt->bindIntValue('deliveryPatternCode_1', $shokuzaiData['業者企業食材']['deliveryPatternCode']);
        if ($masterSettingData['企業修正']['食の安心情報ｻｰﾋﾞｽ使用区分'] === '1') {
            //食の安心情報サービスを使用する場合
            $stmt->bindIntValue('infoKanriKubun_1', $shokuzaiData['企業食材']['infoKanriKubun']);
        }
        $stmt->bindStrValue('JANCode', $shokuzaiData['業者企業食材']['JANCode']);
        $stmt->bindIntValue('daibunruiCode_1', $shokuzaiData['企業食材']['daibunruiCode']);
        $stmt->bindIntValue('chubunruiCode_1', $shokuzaiData['企業食材']['chubunruiCode']);
        $stmt->bindDecValue('honbuTanka_1', $shokuzaiData['業者企業食材']['honbuTanka']);
        $stmt->bindDecValue('tenpoTanka_1', $shokuzaiData['業者企業食材']['tenpoTanka']);
        $stmt->bindIntValue('tenpoTankaKubun_1', $shokuzaiData['業者企業食材']['tenpoTankaKubun']);
        $stmt->bindStrValue('newPriceBeginDate_1', $shokuzaiData['業者企業食材']['newPriceBeginDate']);
        $stmt->bindDecValue('newHonbuTanka_1', $shokuzaiData['業者企業食材']['newHonbuTanka']);
        $stmt->bindDecValue('newTenpoTanka_1', $shokuzaiData['業者企業食材']['newTenpoTanka']);
        $stmt->bindIntValue('newTenpoTankaKubun_1', $shokuzaiData['業者企業食材']['newTenpoTankaKubun']);
        $stmt->bindIntValue('hacchuUnit_1', $shokuzaiData['業者企業食材']['hacchuUnit']);
        $stmt->bindDecValue('irisu_1', $shokuzaiData['業者企業食材']['irisu']);
        $stmt->bindStrValue('newTaxKubunBeginDate_1', $shokuzaiData['企業食材']['newTaxKubunBeginDate']);
        $stmt->bindIntValue('newTaxKubun_1', $shokuzaiData['企業食材']['newTaxKubun']);
        $stmt->bindDecValue('prevHonbuTanka_1', $shokuzaiData['業者企業食材']['prevHonbuTanka']);
        $stmt->bindDecValue('prevTenpoTanka_1', $shokuzaiData['業者企業食材']['prevTenpoTanka']);
        $stmt->bindStrValue('prevNewPriceBeginDate_1', $shokuzaiData['業者企業食材']['prevNewPriceBeginDate']);
        $stmt->bindDecValue('prevNewHonbuTanka_1', $shokuzaiData['業者企業食材']['prevNewHonbuTanka']);
        $stmt->bindDecValue('prevNewTenpoTanka_1', $shokuzaiData['業者企業食材']['prevNewTenpoTanka']);
        $stmt->bindStrValue('userId_1', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime_1', $updateDateTime);
        if ($requestData['originalDataMode'] === DataMode::INSERT_NOT_EXISTS) {
            //仕入先からの申請時点で企業食材が存在していた場合
            $stmt->bindStrValue('kigyoShokuzaiCode', $shokuzaiData['企業食材']['kigyoShokuzaiCode']);
        }
        if ($requestData['hidShoriMode'] !== ShoriMode::SHONIN) {
            $stmt->bindIntValue('shoninRouteCode', $shokuzaiData['企業食材']['shoninRouteCode']);
        }
        $stmt->bindIntValue('taxRateKubun_1', $shokuzaiData['企業食材']['taxRateKubun']);
        $stmt->bindIntValue('fileId1', $shokuzaiData['企業食材']['fileId1']);
        $stmt->bindIntValue('fileId2', $shokuzaiData['企業食材']['fileId2']);
        $stmt->bindIntValue('fileId3', $shokuzaiData['企業食材']['fileId3']);
        $stmt->bindStrValue('userId_2', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime_2', $updateDateTime);
        $stmt->bindIntValue('userType', $this->getAspitSession()->logonUserType());
        $stmt->bindIntValue('finalUpdateStatus', $finalUpdateStatus);
        if ($requestData['hidShoriMode'] !== ShoriMode::SHONIN) {
            $stmt->bindStrValue('kigyoShokuzaiName_1', $shokuzaiData['企業食材']['kigyoShokuzaiName']);
            $stmt->bindStrValue('kigyoShokuzaiKana_1', $shokuzaiData['企業食材']['kigyoShokuzaiKana']);
            $stmt->bindIntValue('daibunruiCode_1', $shokuzaiData['企業食材']['daibunruiCode']);
            $stmt->bindIntValue('chubunruiCode_1', $shokuzaiData['企業食材']['chubunruiCode']);
            $stmt->bindIntValue('temperatureZone_1', $shokuzaiData['業者企業食材']['temperatureZone']);
            $stmt->bindIntValue('futeikanTargetKubun_1', $shokuzaiData['企業食材']['futeikanTargetKubun']);
            $stmt->bindIntValue('denpyoMeisaiInputTargetKubun_1', $shokuzaiData['企業食材']['denpyoMeisaiInputTargetKubun']);
            $stmt->bindIntValue('tankaUnit_2', $shokuzaiData['業者企業食材']['tankaUnit']);
            $stmt->bindIntValue('taxKubun_2', $shokuzaiData['業者企業食材']['taxKubun']);
            $stmt->bindIntValue('hacchuKubun_2', $shokuzaiData['業者企業食材']['hacchuKubun']);
            $stmt->bindIntValue('butsuryuKubun_2', $shokuzaiData['業者企業食材']['butsuryuKubun']);
            $stmt->bindIntValue('decimalHacchu_2', $shokuzaiData['業者企業食材']['decimalHacchu']);
            $stmt->bindStrValue('memo_2', $shokuzaiData['業者企業食材']['memo']);
            if ($shokuzaiData['業者企業食材']['shokuchiKubun'] === '1') {
                $stmt->bindIntValue('soubahinKubun_2', '2');
            } else {
                $stmt->bindIntValue('soubahinKubun_2', $shokuzaiData['業者企業食材']['soubahinKubun']);
            }
            $stmt->bindDecValue('honbuTanka_2', $shokuzaiData['業者企業食材']['honbuTanka']);
            $stmt->bindDecValue('tenpoTanka_2', $shokuzaiData['業者企業食材']['tenpoTanka']);
            $stmt->bindIntValue('tenpoTankaKubun_2', $shokuzaiData['業者企業食材']['tenpoTankaKubun']);
            $stmt->bindStrValue('newPriceBeginDate_2', $shokuzaiData['業者企業食材']['newPriceBeginDate']);
            $stmt->bindDecValue('newHonbuTanka_2', $shokuzaiData['業者企業食材']['newHonbuTanka']);
            $stmt->bindDecValue('newTenpoTanka_2', $shokuzaiData['業者企業食材']['newTenpoTanka']);
            $stmt->bindIntValue('newTenpoTankaKubun_2', $shokuzaiData['業者企業食材']['newTenpoTankaKubun']);
            $stmt->bindIntValue('hacchuUnit_2', $shokuzaiData['業者企業食材']['hacchuUnit']);
            $stmt->bindDecValue('irisu_2', $shokuzaiData['業者企業食材']['irisu']);
            $stmt->bindStrValue('newTaxKubunBeginDate_2', $shokuzaiData['企業食材']['newTaxKubunBeginDate']);
            $stmt->bindIntValue('newTaxKubun_2', $shokuzaiData['企業食材']['newTaxKubun']);
            $stmt->bindDecValue('prevHonbuTanka_2', $shokuzaiData['業者企業食材']['prevHonbuTanka']);
            $stmt->bindDecValue('prevTenpoTanka_2', $shokuzaiData['業者企業食材']['prevTenpoTanka']);
            $stmt->bindStrValue('prevNewPriceBeginDate_2', $shokuzaiData['業者企業食材']['prevNewPriceBeginDate']);
            $stmt->bindDecValue('prevNewHonbuTanka_2', $shokuzaiData['業者企業食材']['prevNewHonbuTanka']);
            $stmt->bindDecValue('prevNewTenpoTanka_2', $shokuzaiData['業者企業食材']['prevNewTenpoTanka']);
            if (in_array($shokuzaiData['業者企業食材']['shiiresakiHacchuKubun'], ['0', '1'])) {
                //仕入先発注区分が FAX or 未参加 の場合
                $stmt->bindStrValue('handlingDateStart_2', $shokuzaiData['企業食材']['handlingDateStart']);
                $stmt->bindStrValue('handlingDateEnd_2', $shokuzaiData['企業食材']['handlingDateEnd']);
            } else {
                //それ以外
                $stmt->bindStrValue('handlingDateStart_2', $shokuzaiData['業者企業食材']['handlingDateStart_Gyosha']);
                $stmt->bindStrValue('handlingDateEnd_2', $shokuzaiData['業者企業食材']['handlingDateEnd_Gyosha']);
            }
            $stmt->bindStrValue('JANCode_2', $shokuzaiData['業者企業食材']['JANCode']);
        }
        $stmt->bindIntValue('shokuzaiId', $requestData['hidShokuzaiId']);
        if ($requestData['hidShoriMode'] === ShoriMode::SHONIN) {
            //承認モードのとき
            $stmt->bindStrValue('kigyoShokuzaiName_2', $shokuzaiData['企業食材']['kigyoShokuzaiName']);
            $stmt->bindStrValue('kigyoShokuzaiKana_2', $shokuzaiData['企業食材']['kigyoShokuzaiKana']);
            $stmt->bindIntValue('daibunruiCode_2', $shokuzaiData['企業食材']['daibunruiCode']);
            $stmt->bindIntValue('chubunruiCode_2', $shokuzaiData['企業食材']['chubunruiCode']);
            $stmt->bindIntValue('tankaUnit_3', $shokuzaiData['業者企業食材']['tankaUnit']);
            $stmt->bindIntValue('taxKubun_3', $shokuzaiData['業者企業食材']['taxKubun']);
            $stmt->bindIntValue('hacchuKubun_3', $shokuzaiData['業者企業食材']['hacchuKubun']);
            $stmt->bindIntValue('butsuryuKubun_3', $shokuzaiData['業者企業食材']['butsuryuKubun']);
            $stmt->bindIntValue('decimalHacchu_3', $shokuzaiData['業者企業食材']['decimalHacchu']);
            $stmt->bindStrValue('memo_3', $shokuzaiData['業者企業食材']['memo']);
            if ($shokuzaiData['業者企業食材']['shokuchiKubun'] === '1') {
                $stmt->bindIntValue('soubahinKubun_3', '2');
            } else {
                $stmt->bindIntValue('soubahinKubun_3', $shokuzaiData['業者企業食材']['soubahinKubun']);
            }
            $stmt->bindDecValue('honbuTanka_3', $shokuzaiData['業者企業食材']['honbuTanka']);
            $stmt->bindDecValue('tenpoTanka_3', $shokuzaiData['業者企業食材']['tenpoTanka']);
            $stmt->bindIntValue('tenpoTankaKubun_3', $shokuzaiData['業者企業食材']['tenpoTankaKubun']);
            $stmt->bindStrValue('newPriceBeginDate_3', $shokuzaiData['業者企業食材']['newPriceBeginDate']);
            $stmt->bindDecValue('newHonbuTanka_3', $shokuzaiData['業者企業食材']['newHonbuTanka']);
            $stmt->bindDecValue('newTenpoTanka_3', $shokuzaiData['業者企業食材']['newTenpoTanka']);
            $stmt->bindIntValue('newTenpoTankaKubun_3', $shokuzaiData['業者企業食材']['newTenpoTankaKubun']);
            $stmt->bindIntValue('hacchuUnit_3', $shokuzaiData['業者企業食材']['hacchuUnit']);
            $stmt->bindDecValue('irisu_3', $shokuzaiData['業者企業食材']['irisu']);
            $stmt->bindStrValue('newTaxKubunBeginDate_3', $shokuzaiData['企業食材']['newTaxKubunBeginDate']);
            $stmt->bindDecValue('newTaxKubun_3', $shokuzaiData['企業食材']['newTaxKubun']);
        }
        return $stmt->executeSql();
    }

    /**
     * [M_業者企業食材] の更新有無チェック
     *
     * @param string $shokuzaiId     食材ID
     * @param string $updateDateTime 企業反映日付
     * @return bool 更新有無
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function isUpdateGyoshaKigyoShokuzai(string $shokuzaiId, string $updateDateTime): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT * FROM [M_業者企業食材]
 WHERE [食材ID] = :shokuzaiId
   AND [企業反映ﾕｰｻﾞID] = :userId
   AND [企業反映日付] = :updateDateTime
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shokuzaiId', $shokuzaiId);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        return $stmt->selectExistData();
    }

    /**
     * [M_業者企業食材_単価] の更新処理
     *
     * @param string $shokuzaiId     食材ID
     * @param string $nPriceIndex    食材ID枝番
     * @param string $updateDateTime 企業反映日付
     * @param array  $shokuzaiData   食材データ
     * @return int 処理件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateGyoshaKigyoShokuzaiTanka(string $shokuzaiId, string $nPriceIndex, string $updateDateTime, array $shokuzaiData): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [M_業者企業食材_単価] SET
       [規格] = [M_業者企業食材].[規格]
      ,[規格ｶﾅ名称] = [M_業者企業食材].[規格ｶﾅ名称]
      ,[取扱開始日] = [M_業者企業食材].[取扱開始日]
      ,[取扱終了日] = [M_業者企業食材].[取扱終了日]
      ,[業者取扱開始日] = [M_業者企業食材].[業者取扱開始日]
      ,[業者取扱終了日] = [M_業者企業食材].[業者取扱終了日]
      ,[本部旧売価] = :honbuTanka_1
      ,[店舗旧売価] = :tenpoTanka_1
      ,[店舗旧単価適用区分] = :tenpoTankaKubun_1
      ,[新単価開始日] = :newPriceBeginDate_1
      ,[本部新売価] = :newHonbuTanka_1
      ,[店舗新売価] = :newTenpoTanka_1
      ,[店舗新単価適用区分] = :newTenpoTankaKubun_1
      ,[発注単位] = :hacchuUnit_1
      ,[発注入数] = :irisu_1
      ,[備考] = :memo_1
      ,[前回本部旧売価] = :prevHonbuTanka_1
      ,[前回店舗旧売価] = :prevTenpoTanka_1
      ,[前回新単価開始日] = :prevNewPriceBeginDate_1
      ,[前回本部新売価] = :prevNewHonbuTanka_1
      ,[前回店舗新売価] = :prevNewTenpoTanka_1
      ,[業者本部旧売価] = CASE WHEN [M_仕入先].[発注区分] > 2 OR [M_業者企業食材].[登録日付] IS NULL THEN :honbuTanka_2 ELSE [M_業者企業食材_単価].[業者本部旧売価] END
      ,[業者店舗旧売価] = CASE WHEN [M_仕入先].[発注区分] > 2 OR [M_業者企業食材].[登録日付] IS NULL THEN :tenpoTanka_2 ELSE [M_業者企業食材_単価].[業者店舗旧売価] END
      ,[業者店舗旧単価適用区分] = CASE WHEN [M_仕入先].[発注区分] > 2 OR [M_業者企業食材].[登録日付] IS NULL THEN :tenpoTankaKubun_2 ELSE [M_業者企業食材_単価].[業者店舗旧単価適用区分] END
      ,[業者新単価開始日] = CASE WHEN [M_仕入先].[発注区分] > 2 OR [M_業者企業食材].[登録日付] IS NULL THEN :newPriceBeginDate_2 ELSE [M_業者企業食材_単価].[業者新単価開始日] END
      ,[業者本部新売価] = CASE WHEN [M_仕入先].[発注区分] > 2 OR [M_業者企業食材].[登録日付] IS NULL THEN :newHonbuTanka_2 ELSE [M_業者企業食材_単価].[業者本部新売価] END
      ,[業者店舗新売価] = CASE WHEN [M_仕入先].[発注区分] > 2 OR [M_業者企業食材].[登録日付] IS NULL THEN :newTenpoTanka_2 ELSE [M_業者企業食材_単価].[業者店舗新売価] END
      ,[業者店舗新単価適用区分] = CASE WHEN [M_仕入先].[発注区分] > 2 OR [M_業者企業食材].[登録日付] IS NULL THEN :newTenpoTankaKubun_2 ELSE [M_業者企業食材_単価].[業者店舗新単価適用区分] END
      ,[業者発注単位] = CASE WHEN [M_仕入先].[発注区分] > 2 OR [M_業者企業食材].[登録日付] IS NULL THEN :hacchuUnit_2 ELSE [M_業者企業食材_単価].[業者発注単位] END
      ,[業者発注入数] = CASE WHEN [M_仕入先].[発注区分] > 2 OR [M_業者企業食材].[登録日付] IS NULL THEN :irisu_2 ELSE [M_業者企業食材_単価].[業者発注入数] END
      ,[業者備考] = CASE WHEN [M_仕入先].[発注区分] > 2 OR [M_業者企業食材].[登録日付] IS NULL THEN :memo_2 ELSE [M_業者企業食材_単価].[業者備考] END
      ,[業者前回本部旧売価] = CASE WHEN [M_仕入先].[発注区分] > 2 OR [M_業者企業食材].[登録日付] IS NULL THEN :prevHonbuTanka_2 ELSE [M_業者企業食材_単価].[業者前回本部旧売価] END
      ,[業者前回店舗旧売価] = CASE WHEN [M_仕入先].[発注区分] > 2 OR [M_業者企業食材].[登録日付] IS NULL THEN :prevTenpoTanka_2 ELSE [M_業者企業食材_単価].[業者前回店舗旧売価] END
      ,[業者前回新単価開始日] = CASE WHEN [M_仕入先].[発注区分] > 2 OR [M_業者企業食材].[登録日付] IS NULL THEN :prevNewPriceBeginDate_2 ELSE [M_業者企業食材_単価].[業者前回新単価開始日] END
      ,[業者前回本部新売価] = CASE WHEN [M_仕入先].[発注区分] > 2 OR [M_業者企業食材].[登録日付] IS NULL THEN :prevNewHonbuTanka_2 ELSE [M_業者企業食材_単価].[業者前回本部新売価] END
      ,[業者前回店舗新売価] = CASE WHEN [M_仕入先].[発注区分] > 2 OR [M_業者企業食材].[登録日付] IS NULL THEN :prevNewTenpoTanka_2 ELSE [M_業者企業食材_単価].[業者前回店舗新売価] END
      ,[最終更新ﾕｰｻﾞID] = [M_業者企業食材].[最終更新ﾕｰｻﾞID]
      ,[最終更新日付] = [M_業者企業食材].[最終更新日付]
      ,[最終更新利用者区分] = [M_業者企業食材].[最終更新利用者区分]
      ,[最終更新ｽﾃｰﾀｽ] = [M_業者企業食材].[最終更新ｽﾃｰﾀｽ]
  FROM [M_業者企業食材]
 INNER JOIN [M_仕入先]
    ON [M_仕入先].[仕入先CD] = [M_業者企業食材].[業者CD]
 WHERE [M_業者企業食材_単価].[食材ID] = :shokuzaiId
   AND [M_業者企業食材_単価].[食材ID枝番] = :nPriceIndex
   AND [M_業者企業食材].[食材ID] = [M_業者企業食材_単価].[食材ID]
   AND [M_業者企業食材].[企業反映ﾕｰｻﾞID] = :userId
   AND [M_業者企業食材].[企業反映日付] = :updateDateTime
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindDecValue('honbuTanka_1', $shokuzaiData['業者企業食材']["honbuTanka$nPriceIndex"]);
        $stmt->bindDecValue('tenpoTanka_1', $shokuzaiData['業者企業食材']["tenpoTanka$nPriceIndex"]);
        $stmt->bindIntValue('tenpoTankaKubun_1', $shokuzaiData['業者企業食材']["tenpoTankaKubun$nPriceIndex"]);
        $stmt->bindStrValue('newPriceBeginDate_1', $shokuzaiData['業者企業食材']["newPriceBeginDate"]);
        $stmt->bindDecValue('newHonbuTanka_1', $shokuzaiData['業者企業食材']["newHonbuTanka$nPriceIndex"]);
        $stmt->bindDecValue('newTenpoTanka_1', $shokuzaiData['業者企業食材']["newTenpoTanka$nPriceIndex"]);
        $stmt->bindIntValue('newTenpoTankaKubun_1', $shokuzaiData['業者企業食材']["newTenpoTankaKubun$nPriceIndex"]);
        $stmt->bindIntValue('hacchuUnit_1', $shokuzaiData['業者企業食材']["hacchuUnit$nPriceIndex"]);
        $stmt->bindDecValue('irisu_1', $shokuzaiData['業者企業食材']["irisu$nPriceIndex"]);
        $stmt->bindStrValue('memo_1', $shokuzaiData['業者企業食材']["memo$nPriceIndex"]);
        $stmt->bindDecValue('prevHonbuTanka_1', $shokuzaiData['業者企業食材']["prevHonbuTanka$nPriceIndex"]);
        $stmt->bindDecValue('prevTenpoTanka_1', $shokuzaiData['業者企業食材']["prevTenpoTanka$nPriceIndex"]);
        $stmt->bindStrValue('prevNewPriceBeginDate_1', $shokuzaiData['業者企業食材']["prevNewPriceBeginDate"]);
        $stmt->bindDecValue('prevNewHonbuTanka_1', $shokuzaiData['業者企業食材']["prevNewHonbuTanka$nPriceIndex"]);
        $stmt->bindDecValue('prevNewTenpoTanka_1', $shokuzaiData['業者企業食材']["prevNewTenpoTanka$nPriceIndex"]);
        $stmt->bindDecValue('honbuTanka_2', $shokuzaiData['業者企業食材']["honbuTanka$nPriceIndex"]);
        $stmt->bindDecValue('tenpoTanka_2', $shokuzaiData['業者企業食材']["tenpoTanka$nPriceIndex"]);
        $stmt->bindIntValue('tenpoTankaKubun_2', $shokuzaiData['業者企業食材']["tenpoTankaKubun$nPriceIndex"]);
        $stmt->bindStrValue('newPriceBeginDate_2', $shokuzaiData['業者企業食材']["newPriceBeginDate"]);
        $stmt->bindDecValue('newHonbuTanka_2', $shokuzaiData['業者企業食材']["newHonbuTanka$nPriceIndex"]);
        $stmt->bindDecValue('newTenpoTanka_2', $shokuzaiData['業者企業食材']["newTenpoTanka$nPriceIndex"]);
        $stmt->bindIntValue('newTenpoTankaKubun_2', $shokuzaiData['業者企業食材']["newTenpoTankaKubun$nPriceIndex"]);
        $stmt->bindIntValue('hacchuUnit_2', $shokuzaiData['業者企業食材']["hacchuUnit$nPriceIndex"]);
        $stmt->bindDecValue('irisu_2', $shokuzaiData['業者企業食材']["irisu$nPriceIndex"]);
        $stmt->bindStrValue('memo_2', $shokuzaiData['業者企業食材']["memo$nPriceIndex"]);
        $stmt->bindDecValue('prevHonbuTanka_2', $shokuzaiData['業者企業食材']["prevHonbuTanka$nPriceIndex"]);
        $stmt->bindDecValue('prevTenpoTanka_2', $shokuzaiData['業者企業食材']["prevTenpoTanka$nPriceIndex"]);
        $stmt->bindStrValue('prevNewPriceBeginDate_2', $shokuzaiData['業者企業食材']["prevNewPriceBeginDate"]);
        $stmt->bindDecValue('prevNewHonbuTanka_2', $shokuzaiData['業者企業食材']["prevNewHonbuTanka$nPriceIndex"]);
        $stmt->bindDecValue('prevNewTenpoTanka_2', $shokuzaiData['業者企業食材']["prevNewTenpoTanka$nPriceIndex"]);
        $stmt->bindIntValue('shokuzaiId', $shokuzaiId);
        $stmt->bindIntValue('nPriceIndex', $nPriceIndex);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        return $stmt->executeSql();
    }

    /**
     * 企業食材の更新処理。
     *
     * @param array  $shokuzaiData      食材データ
     * @param string $finalUpdateStatus 最終承認ステータス
     * @param string $updateDateTime    更新日時
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public
    function updateKigyoShokuzai(array $shokuzaiData, string $finalUpdateStatus, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [M_企業食材] SET
       [企業食材名称] = :kigyoShokuzaiName
      ,[企業食材ｶﾅ名称] = :kigyoShokuzaiKana
      ,[大分類CD] = :daibunruiCode
      ,[中分類CD] = :chubunruiCode
      ,[配送区分] = :deliveryKubun
      ,[配送部門CD] = :deliveryBumonCode
      ,[調理単位CD] = :cookUnitCode1
      ,[調理倍率] = :cookRate1
      ,[廃棄率] = :lossRate1
      ,[仕入区分] = :shiireKubun
      ,[経費区分] = :expensesKubun
      ,[棚番CD] = :tanabanCode
      ,[本部在庫単位] = :zaikoUnit
      ,[本部発注単位] = :honbuHacchuUnit
      ,[本部入数] = :honbuIrisu
      ,[新振替単価開始日] = :newChangePriceBeginDate
      ,[振替単価] = :changePrice
      ,[振替単価適用区分] = :changePriceKubun
      ,[新振替単価] = :newChangePrice
      ,[新振替単価適用区分] = :newChangePriceKubun
      ,[本部配送ﾊﾟﾀｰﾝCD] = :deliveryPatternCode
      ,[商品区分] = :brandKubun
      ,[自社管理項目] = :jishaKanriItem
      ,[ロス管理対象区分] = :lossKanriTargetKubun
      ,[新半製品開始日] = :newPriceBeginDateHanseihin
      ,[ﾕｰｻﾞID] = :userId_1
      ,[更新日付] = :updateDateTime_1
      ,[小分け対象ﾌﾗｸﾞ] = :kowakeTargetFlag
      ,[相場品初期単価] = :soubahinInitialTanka
      ,[調理単位2使用区分] = :cookUnitUseKubun2, [調理単位2CD] = :cookUnitCode2, [調理倍率2] = :cookRate2, [廃棄率2] = :lossRate2
      ,[調理単位3使用区分] = :cookUnitUseKubun3, [調理単位3CD] = :cookUnitCode3, [調理倍率3] = :cookRate3, [廃棄率3] = :lossRate3
      ,[半製品添付ﾌｧｲﾙID1] = :fileId1
      ,[半製品添付ﾌｧｲﾙID2] = :fileId2
      ,[半製品添付ﾌｧｲﾙID3] = :fileId3
      ,[最終更新ﾕｰｻﾞID] = :userId_2
      ,[最終更新日付] = :updateDateTime_2
      ,[最終更新利用者区分] = :userType
      ,[最終更新ｽﾃｰﾀｽ] = :finalUpdateStatus
 WHERE [企業CD] = :kigyoCode
   AND [企業食材CD] = :kigyoShokuzaiCode
SQL;
        $search = ',[新半製品開始日] = :newPriceBeginDateHanseihin';
        if ($shokuzaiData['企業食材']['hanseihinKubun'] === '1') {
            //半製品項目を更新対象に含める
            $replace = <<<PARTS
      ,[新半製品開始日] = :newPriceBeginDateHanseihin
      ,[半製品原価] = :tankaHanseihin
      ,[新半製品原価] = :newTankaHanseihin
      ,[半製品取扱開始日] = :handlingDateStartHanseihin
      ,[半製品取扱終了日] = :handlingDateEndHanseihin
PARTS;
        } else {
            //半製品項目を更新対象から除外する
            $replace = '';
        }
        $sql = str_replace($search, $replace, $sql);

        if ($shokuzaiData['企業食材']['soubahinInitialTanka'] === "") {
            //相場品初期単価は設定無しの場合、NULLをセット
            $search = ',[相場品初期単価] = :soubahinInitialTanka';
            $replace = ',[相場品初期単価] = NULL';
            $sql = str_replace($search, $replace, $sql);
        }

        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoShokuzaiName', $shokuzaiData['企業食材']['kigyoShokuzaiName']);
        $stmt->bindStrValue('kigyoShokuzaiKana', $shokuzaiData['企業食材']['kigyoShokuzaiKana']);
        $stmt->bindIntValue('daibunruiCode', $shokuzaiData['企業食材']['daibunruiCode']);
        $stmt->bindIntValue('chubunruiCode', $shokuzaiData['企業食材']['chubunruiCode']);
        $stmt->bindIntValue('deliveryKubun', $shokuzaiData['企業食材']['deliveryKubun']);
        $stmt->bindIntValue('deliveryBumonCode', $shokuzaiData['企業食材']['deliveryBumonCode']);
        $stmt->bindIntValue('cookUnitCode1', $shokuzaiData['企業食材']['cookUnitCode']);
        $stmt->bindDecValue('cookRate1', $shokuzaiData['企業食材']['cookRate']);
        $stmt->bindDecValue('lossRate1', $shokuzaiData['企業食材']['lossRate']);
        $stmt->bindIntValue('shiireKubun', $shokuzaiData['企業食材']['shiireKubun']);
        $stmt->bindIntValue('expensesKubun', $shokuzaiData['企業食材']['expensesKubun']);
        $stmt->bindIntValue('tanabanCode', $shokuzaiData['企業食材']['tanabanCode']);
        $stmt->bindIntValue('zaikoUnit', $shokuzaiData['企業食材']['zaikoUnit']);
        $stmt->bindIntValue('honbuHacchuUnit', $shokuzaiData['企業食材']['honbuHacchuUnit']);
        $stmt->bindDecValue('honbuIrisu', $shokuzaiData['企業食材']['honbuIrisu']);
        $stmt->bindStrValue('newChangePriceBeginDate', $shokuzaiData['企業食材']['newChangePriceBeginDate']);
        $stmt->bindIntValue('changePriceKubun', $shokuzaiData['企業食材']['changePriceKubun']);
        $stmt->bindDecValue('changePrice', $shokuzaiData['企業食材']['changePrice']);
        $stmt->bindIntValue('newChangePriceKubun', $shokuzaiData['企業食材']['newChangePriceKubun']);
        $stmt->bindDecValue('newChangePrice', $shokuzaiData['企業食材']['newChangePrice']);
        $stmt->bindIntValue('deliveryPatternCode', $shokuzaiData['企業食材']['honbuDeliveryPatternCode']);
        $stmt->bindIntValue('brandKubun', $shokuzaiData['企業食材']['brandKubun']);
        $stmt->bindStrValue('jishaKanriItem', $shokuzaiData['企業食材']['jishaKanriItem']);
        $stmt->bindIntValue('lossKanriTargetKubun', $shokuzaiData['企業食材']['lossKanriTargetKubun']);
        if ($shokuzaiData['企業食材']['hanseihinKubun'] === '1') {
            $stmt->bindStrValue('newPriceBeginDateHanseihin', $shokuzaiData['企業食材']['newPriceBeginDateHanseihin']);
            $stmt->bindDecValue('tankaHanseihin', $shokuzaiData['企業食材']['tankaHanseihin']);
            $stmt->bindDecValue('newTankaHanseihin', $shokuzaiData['企業食材']['newTankaHanseihin']);
            $stmt->bindStrValue('handlingDateStartHanseihin', $shokuzaiData['企業食材']['handlingDateStartHanseihin']);
            $stmt->bindStrValue('handlingDateEndHanseihin', $shokuzaiData['企業食材']['handlingDateEndHanseihin']);
        }
        $stmt->bindStrValue('userId_1', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime_1', $updateDateTime);
        $stmt->bindIntValue('kowakeTargetFlag', $shokuzaiData['企業食材']['kowakeTargetFlag']);
        if ($shokuzaiData['企業食材']['soubahinInitialTanka'] !== "") {
            $stmt->bindDecValue('soubahinInitialTanka', $shokuzaiData['企業食材']['soubahinInitialTanka']);
        }
        if ($shokuzaiData['企業食材']['cookUnitUseKubun2'] === '1') {
            $stmt->bindIntValue('cookUnitUseKubun2', $shokuzaiData['企業食材']['cookUnitUseKubun2']);
            $stmt->bindIntValue('cookUnitCode2', $shokuzaiData['企業食材']['cookUnitCode2']);
            $stmt->bindDecValue('cookRate2', $shokuzaiData['企業食材']['cookRate2']);
            $stmt->bindDecValue('lossRate2', $shokuzaiData['企業食材']['lossRate2']);
        } else {
            //調理単位を使用しない場合、初期値をセット
            $stmt->bindIntValue('cookUnitUseKubun2', 0);
            $stmt->bindIntValue('cookUnitCode2', 0);
            $stmt->bindDecValue('cookRate2', '0');
            $stmt->bindDecValue('lossRate2', '0');
        }
        if ($shokuzaiData['企業食材']['cookUnitUseKubun3'] === '1') {
            $stmt->bindIntValue('cookUnitUseKubun3', $shokuzaiData['企業食材']['cookUnitUseKubun3']);
            $stmt->bindIntValue('cookUnitCode3', $shokuzaiData['企業食材']['cookUnitCode3']);
            $stmt->bindDecValue('cookRate3', $shokuzaiData['企業食材']['cookRate3']);
            $stmt->bindDecValue('lossRate3', $shokuzaiData['企業食材']['lossRate3']);
        } else {
            //調理単位を使用しない場合、初期値をセット
            $stmt->bindIntValue('cookUnitUseKubun3', 0);
            $stmt->bindIntValue('cookUnitCode3', 0);
            $stmt->bindDecValue('cookRate3', '0');
            $stmt->bindDecValue('lossRate3', '0');
        }
        if ($shokuzaiData['企業食材']['hanseihinKubun'] === "1") {
            //半製品の場合のみセット
            $stmt->bindIntValue('fileId1', $shokuzaiData['企業食材']['fileId1']);
            $stmt->bindIntValue('fileId2', $shokuzaiData['企業食材']['fileId2']);
            $stmt->bindIntValue('fileId3', $shokuzaiData['企業食材']['fileId3']);
        } else {
            //半製品でなければ 0 をセット
            $stmt->bindIntValue('fileId1', "0");
            $stmt->bindIntValue('fileId2', "0");
            $stmt->bindIntValue('fileId3', "0");
        }
        $stmt->bindStrValue('userId_2', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime_2', $updateDateTime);
        $stmt->bindIntValue('userType', $this->getAspitSession()->logonUserType());
        $stmt->bindIntValue('finalUpdateStatus', $finalUpdateStatus);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('kigyoShokuzaiCode', $shokuzaiData['企業食材']['kigyoShokuzaiCode']);

        return $stmt->executeSql();
    }

    /**
     * [M_業者企業食材] の更新処理（２回目）
     *
     * @param string $updateDateTime    更新日付
     * @param string $kigyoShokuzaiCode 企業食材CD
     * @return int 処理件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateGyoshaKigyoShokuzai_2nd(string $updateDateTime, string $kigyoShokuzaiCode): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [M_業者企業食材] SET
       [企業反映ﾕｰｻﾞID] = :userId
      ,[企業反映日付] = :updateDateTime
      ,[企業更新ﾌﾗｸﾞ] = 1
  FROM [M_業者企業食材]
 INNER JOIN [M_企業食材]
    ON [M_企業食材].[新食材ID] = [M_業者企業食材].[食材ID]
    OR [M_企業食材].[旧食材ID] = [M_業者企業食材].[食材ID]
 INNER JOIN [VM_企業仕入先]
    ON [VM_企業仕入先].[企業CD] = [M_業者企業食材].[企業CD]
   AND [VM_企業仕入先].[仕入先CD] = [M_業者企業食材].[業者CD]
 WHERE [M_企業食材].[企業CD] = :kigyoCode
   AND [M_企業食材].[企業食材CD] = :kigyoShokuzaiCode
   AND [VM_企業仕入先].[業者委任ﾌﾗｸﾞ] = 1
   AND (   [M_企業食材].[大分類CD] <> [M_業者企業食材].[大分類CD]
        OR [M_企業食材].[中分類CD] <> [M_業者企業食材].[中分類CD]
        OR [M_企業食材].[企業食材名称] <> [M_業者企業食材].[企業食材名称]
        OR [M_企業食材].[企業食材ｶﾅ名称] <> [M_業者企業食材].[企業食材ｶﾅ名称]
       )
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('kigyoShokuzaiCode', $kigyoShokuzaiCode);
        return $stmt->executeSql();
    }

    /**
     * [M_業者企業食材] の更新処理（最終更新情報のみ）
     *
     * @param string $updateDateTime    更新日付
     * @param string $shokuzaiId        食材ID
     * @param string $finalUpdateStatus 最終承認ステータス
     * @return int 処理件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateGyoshaKigyoShokuzai_finalOnly(string $updateDateTime, string $shokuzaiId, string $finalUpdateStatus): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [M_業者企業食材] SET
       [最終更新ﾕｰｻﾞID] = :userId
      ,[最終更新日付] = :updateDateTime
      ,[最終更新利用者区分] = :userType
      ,[最終更新ｽﾃｰﾀｽ] = :finalUpdateStatus
 WHERE [食材ID] = :shokuzaiId
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindIntValue('userType', $this->getAspitSession()->logonUserType());
        $stmt->bindIntValue('finalUpdateStatus', $finalUpdateStatus);
        $stmt->bindStrValue('shokuzaiId', $shokuzaiId);
        return $stmt->executeSql();
    }

    /**
     * [M_業者企業食材_単価] の削除処理
     *
     * @param string $shokuzaiId  食材ID
     * @param string $nPriceIndex 食材ID枝番
     * @return int 処理件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteGyoshaKigyoShokuzaiTanka(string $shokuzaiId, string $nPriceIndex): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM dbo.[M_業者企業食材_単価]
 WHERE dbo.[M_業者企業食材_単価].[食材ID] = :shokuzaiId
   AND dbo.[M_業者企業食材_単価].[食材ID枝番] = :nPriceIndex
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shokuzaiId', $shokuzaiId);
        $stmt->bindIntValue('nPriceIndex', $nPriceIndex);
        return $stmt->executeSql();
    }

    /**
     * [TMP_M_業者企業食材_1次承認]、[TMP_M_業者企業食材_単価_1次承認] の削除処理
     *
     * @param string $shokuzaiId 食材ID
     * @return int 処理件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteGyoshaKigyoShokuzai_FirstShonin(string $shokuzaiId): int
    {
        $return = 0;
        //SQL構築
        $sql = <<<SQL
DELETE FROM dbo.[TMP_M_業者企業食材_1次承認]
 WHERE dbo.[TMP_M_業者企業食材_1次承認].[食材ID] = :shokuzaiId
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shokuzaiId', $shokuzaiId);
        $return += $stmt->executeSql();

        //SQL構築
        $sql = <<<SQL
DELETE FROM dbo.[TMP_M_業者企業食材_単価_1次承認]
 WHERE dbo.[TMP_M_業者企業食材_単価_1次承認].[食材ID] = :shokuzaiId
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shokuzaiId', $shokuzaiId);
        $return += $stmt->executeSql();

        return $return;
    }

    /**
     * [M_企業食材].[削除予定日付] の設定解除処理
     *
     * @param string $kigyoShokuzaiCode 企業食材CD
     * @param string $finalUpdateStatus 最終更新ステータス
     * @param string $updateDateTime    更新日時
     * @return int 処理件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateDeleteFlag(string $kigyoShokuzaiCode, string $finalUpdateStatus, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [M_企業食材]
   SET [削除予定日付] = '9999/99/99'
      ,[最終更新ﾕｰｻﾞID] = :userId
      ,[最終更新日付] = :updateDateTime
      ,[最終更新利用者区分] = :userType
      ,[最終更新ｽﾃｰﾀｽ] = :shoninStatus
 WHERE [企業CD]     = :kigyoCode
   AND [企業食材CD] = :kigyoShokuzaiCode
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindIntValue('userType', $this->getAspitSession()->logonUserType());
        $stmt->bindIntValue('shoninStatus', $finalUpdateStatus);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('kigyoShokuzaiCode', $kigyoShokuzaiCode);
        return $stmt->executeSql();
    }

    /**
     * [M_FDB商品関連] の削除処理
     *
     * @param array $shokuzaiData 食材データ
     * @return int 処理件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteFDBItemRelationMaster(array $shokuzaiData): int
    {
        $return = 0;

        //SQL構築
        $sql = <<<SQL
DELETE FROM dbo.[M_FDB商品関連]
 WHERE dbo.[M_FDB商品関連].[業者CD] = :shiiresakiCode
   AND dbo.[M_FDB商品関連].[企業CD] = :kigyoCode
   AND dbo.[M_FDB商品関連].[業者食材CD] = :gyoshaShokuzaiCode
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $shokuzaiData['企業食材']['shiiresakiCode']);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('gyoshaShokuzaiCode', $shokuzaiData['業者企業食材']['gyoshaShokuzaiCode']);
        $return += $stmt->executeSql();

        //SQL構築
        $sql = <<<SQL
DELETE FROM dbo.[M_FDB商品関連_企業]
 WHERE dbo.[M_FDB商品関連_企業].[業者CD] = :shiiresakiCode
   AND dbo.[M_FDB商品関連_企業].[企業CD] = :kigyoCode
   AND dbo.[M_FDB商品関連_企業].[業者食材CD] = :gyoshaShokuzaiCode
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $shokuzaiData['企業食材']['shiiresakiCode']);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('gyoshaShokuzaiCode', $shokuzaiData['業者企業食材']['gyoshaShokuzaiCode']);
        $return += $stmt->executeSql();

        return $return;
    }

    /**
     * [M_仕入先追加配送ﾊﾟﾀｰﾝ] の削除処理
     *
     * @param string $shokuzaiId 食材ID
     * @return int 処理件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteDeliveryPattern(string $shokuzaiId): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM dbo.[M_仕入先追加配送ﾊﾟﾀｰﾝ]
 WHERE dbo.[M_仕入先追加配送ﾊﾟﾀｰﾝ].[食材ID] = :shokuzaiId
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shokuzaiId', $shokuzaiId);
        return $stmt->executeSql();
    }

    /**
     * [M_配送部門追加配送ﾊﾟﾀｰﾝ] の削除処理
     *
     * @param string $kigyoShokuzaiCode 企業食材CD
     * @return int 処理件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteHonbuDeliveryPattern(string $kigyoShokuzaiCode): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM dbo.[M_配送部門追加配送ﾊﾟﾀｰﾝ]
 WHERE dbo.[M_配送部門追加配送ﾊﾟﾀｰﾝ].[企業CD] = :kigyoCode
   AND dbo.[M_配送部門追加配送ﾊﾟﾀｰﾝ].[企業食材CD] = :kigyoShokuzaiCode
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('kigyoShokuzaiCode', $kigyoShokuzaiCode);
        return $stmt->executeSql();
    }

    /**
     * [M_企業食材] の削除処理
     *
     * @param string $kigyoShokuzaiCode 企業食材CD
     * @return int 処理件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteKigyoShokuzai(string $kigyoShokuzaiCode): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM dbo.[M_企業食材]
 WHERE dbo.[M_企業食材].[企業CD] = :kigyoCode
   AND dbo.[M_企業食材].[企業食材CD] = :kigyoShokuzaiCode
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('kigyoShokuzaiCode', $kigyoShokuzaiCode);
        return $stmt->executeSql();
    }

    /**
     * レシピ更新要否判定処理
     *
     * @param array $shokuzaiData 食材データ
     * @return bool レシピ更新が必要な場合は true
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectUpdateRecipeFlag(array $shokuzaiData): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT CASE WHEN [新半製品開始日] = :newPriceBeginDateHanseihin AND
                 CASE WHEN [配送区分] = 1 THEN 99999 ELSE [配送部門CD] END = :deliveryBumonCode AND
                 [ロス管理対象区分] = :lossKanriTargetKubun AND
                 [調理倍率] = :cookRate AND
                 [廃棄率] = :lossRate THEN 0 ELSE 1 END AS レシピ更新要否
  FROM [M_企業食材]
 WHERE [企業CD] = :kigyoCode
   AND [企業食材CD] = :kigyoShokuzaiCode
SQL;
        //半製品でない場合、半製品に関する条件を除外
        if ($shokuzaiData['企業食材']['hanseihinKubun'] !== '1') {
            $search = '[新半製品開始日] = :newPriceBeginDateHanseihin AND';
            $sql = str_replace($search, '', $sql);
        }
        //SQL実行
        try {
            $stmt = $this->prepare($sql);
            if ($shokuzaiData['企業食材']['hanseihinKubun'] === '1') {
                $stmt->bindStrValue('newPriceBeginDateHanseihin', $shokuzaiData['企業食材']['newPriceBeginDateHanseihin']);
            }
            $stmt->bindIntValue('deliveryBumonCode', $shokuzaiData['企業食材']['deliveryBumonCode']);
            $stmt->bindIntValue('lossKanriTargetKubun', $shokuzaiData['企業食材']['lossKanriTargetKubun']);
            $stmt->bindDecValue('cookRate', $shokuzaiData['企業食材']['cookRate']);
            $stmt->bindDecValue('lossRate', $shokuzaiData['企業食材']['lossRate']);
            $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
            $stmt->bindStrValue('kigyoShokuzaiCode', $shokuzaiData['企業食材']['kigyoShokuzaiCode']);
            return $stmt->selectFirstData() === '1';
        } catch (AspitNoRecordException $e) {
            return false;
        }
    }

    /**
     * ストアド「PM_業者企業食材_承認履歴_登録更新」の実行。
     *
     * @param string $shoriMode      処理モード
     * @param string $shokuzaiId     食材ID
     * @param string $updateDateTime 更新日時
     * @param bool   $isFirstShonin  1次承認フラグ（規定値 false）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function executePMGyoshaKigyoShokuzaiShoninHistoryUpdate(string $shoriMode, string $shokuzaiId, string $updateDateTime, bool $isFirstShonin = false)
    {
        $sql = 'EXECUTE :intError = [dbo].[PM_業者企業食材_承認履歴_登録更新] ';
        $sql .= ':actionType, :shokuzaiId, :programId, :userId, :updateDate';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('actionType', $shoriMode === ShoriMode::SHONIN ? ($isFirstShonin ? '14' : '12') : '11');
        $stmt->bindIntValue('shokuzaiId', $shokuzaiId);
        $stmt->bindStrValue('programId', $this->programId);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDate', $updateDateTime);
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

    /**
     * ストアド「PM_レシピ関連食材設定変更」の実行。
     *
     * @param string $updateDateTime 処理モード
     * @param array  $shokuzaiData   食材データ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public
    function executePMUpdateRecipeShokuzaiSetting(string $updateDateTime, array $shokuzaiData)
    {
        $sql = 'EXECUTE :intError = [dbo].[PM_レシピ関連食材設定変更] ';
        $sql .= ':aspitId, :kigyoCode, :tenpoCode, :kigyoShokuzaiCode, :hanseihinKubun, :updateDateTime, :changeKubun';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', '0');
        $stmt->bindStrValue('kigyoShokuzaiCode', $shokuzaiData['企業食材']['kigyoShokuzaiCode']);
        $stmt->bindIntValue('hanseihinKubun', $shokuzaiData['企業食材']['hanseihinKubun']);
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindIntValue('changeKubun', '0');
        $stmt->getPDOStatement()->bindParam('intError', $intError);
        //ストアドプロシージャの実行
        $stmt->executeSql();
        if ($intError != 0) {
            //ストアドプロシージャの内部エラー
            $message = sprintf('PM_レシピ関連食材設定変更:プロシージャ内部エラー：[%s]', $intError);
            $this->logger->error($message);
            throw new AspitDatabaseException($message);
        }
    }
}
