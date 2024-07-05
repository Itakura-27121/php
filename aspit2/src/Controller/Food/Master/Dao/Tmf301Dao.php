<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\Food\MControlDao;
use App\Common\Enum\Food\LStatusCode;
use App\Common\Exception\AspitArgumentException;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Controller\Food\Api\Dao\SelectboxGyotaiDao;
use App\Controller\Food\Api\Dao\SelectboxMenuBumonDao;
use PDO;


/**
 * 「メニューマスタ詳細」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 24.1.31  V2A9-514 メニューマスタ内における「レシピ原価反映」の改修（s-1209） 新規作成 by 山下
 * @version  Rev 24.2.27  V2A9-514 メニューマスタ内における「レシピ原価反映」の改修（s-1209） by 鈴木隆士
 * @version  Rev 24.3.25  V2A9-492 メニューマスタ画面統合と原価小数点対応（s-1223） by 伊藤
 */
class Tmf301Dao extends BaseAspitFoodDao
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

    //region 画面初期表示用 存在チェックメソッド

    /**
     * 業態の存在チェック処理
     *
     * @param array $criteria 検索条件
     *                        [
     *                        'fcmode'     => 'FcMode'
     *                        'tenpoKubun' => '抽出店舗区分'
     *                        'baseDate'   => '閉店基点日'（'yyyy/MM/dd'）
     *                        ]
     * @returns bool 存在する場合：True
     * @throws AspitException DBエラー発生時
     */
    public function selectExistGyotai(array $criteria): bool
    {
        $dao = new selectboxGyotaiDao($this->info);
        return $dao->selectExistList($criteria);
    }

    /**
     * メニュー部門の存在チェック処理
     *
     * @param array $criteria 検索条件<br>
     *                        [<br>
     *                        'fcmode'           => 'FCMode',<br>
     *                        'tenpoKubun'       => '抽出店舗区分',<br>
     *                        'baseDate'         => '閉店基点日(yyyy/MM/dd)',<br>
     *                        ]
     * @returns bool 存在する場合：True
     * @throws AspitException DBエラー発生時
     */
    public function selectExistMenuBumon(array $criteria, array $requestData): bool
    {
        $dao = new SelectboxMenuBumonDao($this->info);

        // 検索条件不足分を追加
        $criteria += [
            'kigyoCode'        => $this->getAspitSession()->workComCode(),
            'gyotaiTenpoKubun' => $dao::GYOTAI_TENPO_KUBUN_GYOTAI,
            'gyotaiCode'       => $requestData['gyotaiCode'],
        ];
        return $dao->selectExistList($criteria);
    }

    /**
     * コントロールマスタデータ取得処理
     *
     * @throws AspitDatabaseException
     */
    public function selectControlMaster(): array
    {
        $dao = new MControlDao($this->info);
        return $dao->selectData();
    }

    /**
     * [M_企業修正].[ﾒﾆｭｰ原価小数入力ﾌﾗｸﾞ] の取得処理
     *
     * @return string ﾒﾆｭｰ原価小数入力ﾌﾗｸﾞ
     * @throws AspitNoRecordException
     * @throws AspitDatabaseException
     */
    public function selectGenkaDecimalFlg(): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT ﾒﾆｭｰ原価小数入力ﾌﾗｸﾞ AS menuGenkaDecimalFlg
  FROM [M_企業修正] WITH (NOLOCK)
 WHERE 企業CD = :kigyoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        return $stmt->selectFirstData();
    }

    //endregion

    //region メニューデータ取得メソッド（[ﾒﾆｭｰCD]に紐づく参照処理）

    /**
     * メニューデータ取得処理
     *
     * 登録・更新確認時はリクエストデータを、それ以外の時はデータベースから取得したデータを戻す
     *
     * @param array $requestData 参照画面表示時：業態CD、メニューCD<br>
     *                           編集・確認画面表示時：画面から取得したデータ
     * @return array メニューデータ
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException データなし時
     */
    public function selectMenuData(array $requestData): array
    {
        switch ($requestData['nextMode']) {
            case 'confirmDelete':
            case 'confirmData':
            case 'showRefer':
            case 'showUpdate':
            case 'showCopy':
            case 'cancelDelete':
            case 'update':
            case 'insert':
                $menuData = $this->selectMenuMaster($requestData['gyotaiCode'], $requestData['menuCode']);
                break;
            default:
                $menuData = $this->getMenuDataByRequestData($requestData);
        }

        // 小数点以下の不要な0を削除
        $menuData['genkaOld'] = (string)($menuData['genkaOld'] - 0);
        // 原価率を小数点2桁に修正
        $menuData['genkaRateOld'] = round($menuData['genkaRateOld'], 2);
        if ($this->notEmpty($menuData['menuNameNew'])) {
            $menuData['genkaNew'] = (string)($menuData['genkaNew'] - 0);
            $menuData['genkaRateNew'] = round($menuData['genkaRateNew'], 2);
        }

        // 名称を設定
        $menuData['abcKubunOldName'] = $menuData['abcKubunOld'] === "1" ? "単価別集計" : "商品別集計";
        $menuData['abcKubunNewName'] = $menuData['abcKubunNew'] === "1" ? "単価別集計" : "商品別集計";
        switch ($menuData['taxKubunOld']) {
            case "0":
                $menuData['taxKubunOldName'] = "外税";
                break;
            case "1":
                $menuData['taxKubunOldName'] = "内税";
                break;
            case "2":
                $menuData['taxKubunOldName'] = "非課税";
                break;
        }
        switch ($menuData['taxKubunNew']) {
            case "0":
                $menuData['taxKubunNewName'] = "外税";
                break;
            case "1":
                $menuData['taxKubunNewName'] = "内税";
                break;
            case "2":
                $menuData['taxKubunNewName'] = "非課税";
                break;
        }
        $menuData['taxRateKubunOldName'] = $menuData['taxRateKubunOld'] === "1" ? "標準税率" : "軽減税率";
        $menuData['taxRateKubunNewName'] = $menuData['taxRateKubunNew'] === "1" ? "標準税率" : "軽減税率";

        if (empty($menuData['reserveDateNew']) ||
            $requestData['nextMode'] == 'showCopy') {
            // 新情報が設定されていない場合、または複写登録する場合、空文字で上書きする
            $menuData['menuNameNew'] = '';
            $menuData['reserveDateNew'] = '';
            $menuData['menuBumonNew'] = '';
            $menuData['menuBumonNewName'] = '';
            $menuData['baikaNew'] = '';
            $menuData['genkaNew'] = '';
            $menuData['genkaRateNew'] = '';
            $menuData['hacchuLeadTimeNew'] = '';
            $menuData['abcKubunNew'] = '';
            $menuData['taxKubunNew'] = '';
            $menuData['taxRateKubunNew'] = '';
            $menuData['abcKubunNewName'] = '';
            $menuData['taxKubunNewName'] = '';
            $menuData['taxRateKubunNewName'] = '';
        }

        return $menuData;
    }

    /**
     * メニューマスタのデータを取得する
     *
     * @param string $gyotaiCode 業態CD
     * @param string $menuCode   メニューCD
     * @return array メニューデータ
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException データなし時
     */
    private function selectMenuMaster(string $gyotaiCode, string $menuCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT メニュー.[企業CD] AS kigyoCode
      ,メニュー.[業態CD] AS gyotaiCode
      ,[M_業態].[業態名称] AS gyotaiName
      ,メニュー.[ﾒﾆｭｰ部門CD] AS menuBumonOld
      ,現メニュー部門.[ﾒﾆｭｰ部門名称] AS menuBumonOldName
      ,メニュー.[ﾒﾆｭｰCD] AS menuCode
      ,メニュー.[ﾒﾆｭｰ名称] AS menuNameOld
      ,メニュー.[売価] AS baikaOld
      ,CASE [M_企業修正].[ﾒﾆｭｰ原価小数入力ﾌﾗｸﾞ]
         WHEN 1 THEN ROUND(メニュー.[原価], 2, 1)
         ELSE FLOOR(メニュー.[原価])
         END AS genkaOld
      ,メニュー.[原価率] AS genkaRateOld
      ,メニュー.[発注ﾘｰﾄﾞﾀｲﾑ] AS hacchuLeadTimeOld
      ,メニュー.[ABC区分] AS abcKubunOld
      ,メニュー.[消費税区分] AS taxKubunOld
      ,メニュー.[消費税率区分] AS taxRateKubunOld
      ,NULLIF(メニュー.[終了日], '9999/99/99') AS endDate
      ,NULLIF(メニュー.[予約日], '0000/00/00') AS reserveDateOld
      ,NULLIF(メニュー.[新予約日], '9999/99/99') AS reserveDateNew
      ,メニュー.[新ﾒﾆｭｰ部門CD] AS menuBumonNew
      ,新メニュー部門.[ﾒﾆｭｰ部門名称] AS menuBumonNewName
      ,メニュー.[新ﾒﾆｭｰ名称] AS menuNameNew
      ,メニュー.[新売価] AS baikaNew
      ,CASE [M_企業修正].[ﾒﾆｭｰ原価小数入力ﾌﾗｸﾞ]
         WHEN 1 THEN ROUND(メニュー.[新原価], 2, 1)
         ELSE FLOOR(メニュー.[新原価])
         END AS genkaNew
      ,メニュー.[新原価率] AS genkaRateNew
      ,メニュー.[新発注ﾘｰﾄﾞﾀｲﾑ] AS hacchuLeadTimeNew
      ,メニュー.[新ABC区分] AS abcKubunNew
      ,メニュー.[新消費税区分] AS taxKubunNew
      ,メニュー.[新消費税率区分] AS taxRateKubunNew
      ,メニュー.[販売チャネルCD] AS saleChannel
      ,[M_販売チャネル].[販売チャネル名称] AS saleChannelName
      ,メニュー.[包材代] AS packingMaterialFee
      ,[M_企業修正].[ﾒﾆｭｰ原価小数入力ﾌﾗｸﾞ] AS menuGenkaDecimalFlg
  FROM [VM_ﾒﾆｭｰ_項目追加] AS メニュー WITH(NOLOCK)
  LEFT JOIN [M_業態] WITH(NOLOCK)
         ON [M_業態].[企業CD] = メニュー.[企業CD]
        AND [M_業態].[業態CD] = メニュー.[業態CD]
  LEFT JOIN [M_ﾒﾆｭｰ部門] AS 現メニュー部門 WITH(NOLOCK)
         ON 現メニュー部門.[企業CD]     = メニュー.[企業CD]
        AND 現メニュー部門.[業態CD]     = メニュー.[業態CD]
        AND 現メニュー部門.[ﾒﾆｭｰ部門CD] = メニュー.[ﾒﾆｭｰ部門CD]
       LEFT JOIN [M_ﾒﾆｭｰ部門] AS 新メニュー部門 WITH(NOLOCK)
         ON 新メニュー部門.[企業CD]     = メニュー.[企業CD]
        AND 新メニュー部門.[業態CD]     = メニュー.[業態CD]
        AND 新メニュー部門.[ﾒﾆｭｰ部門CD] = メニュー.[新ﾒﾆｭｰ部門CD]
  LEFT JOIN [M_販売チャネル] WITH(NOLOCK)
         ON [M_販売チャネル].[企業CD]         = メニュー.[企業CD]
        AND [M_販売チャネル].[販売チャネルCD] = メニュー.[販売チャネルCD]
  LEFT JOIN [M_企業修正] WITH(NOLOCK)
         ON [M_企業修正].[企業CD] = メニュー.[企業CD]
 WHERE メニュー.[企業CD] = :kigyoCode
   AND メニュー.[業態CD] = :gyotaiCode
   AND メニュー.[ﾒﾆｭｰCD] = :menuCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('gyotaiCode', $gyotaiCode);
        $stmt->bindStrValue('menuCode', $menuCode);

        //１行の全項目取得
        return $stmt->selectFirstRow();
    }

    /**
     * 確認画面表示用データ返却処理
     *
     * @param array $requestData リクエストデータ
     * @return array メニューデータ
     */
    private function getMenuDataByRequestData(array $requestData): array
    {
        // $requestDataにデフォルト値をマージしたものを作成
        return $requestData + [
                'kigyoCode'             => $this->getAspitSession()->workComCode(),
                'gyotaiCode'            => null,
                'gyotaiName'            => '',
                'menuBumonOld'          => '',
                'menuBumonOldName'      => '',
                'menuCode'              => '',
                'menuNameOld'           => '',
                'baikaOld'              => null,
                'genkaOld'              => null,
                'genkaRateOld'          => null,
                'hacchuLeadTimeOld'     => null,
                'abcKubunOld'           => null,
                'taxKubunOld'           => null,
                'taxRateKubunOld'       => null,
                'endDate'               => null,
                'reserveDateOld'        => null,
                'reserveDateNew'        => null,
                'menuBumonNew'          => null,
                'menuNameNew'           => '',
                'baikaNew'              => null,
                'genkaNew'              => null,
                'genkaRateNew'          => null,
                'hacchuLeadTimeNew'     => null,
                'abcKubunNew'           => null,
                'taxKubunNew'           => null,
                'taxRateKubunNew'       => null,
                'saleChannel'           => null,
                'saleChannelName'       => '',
                'packingMaterialFee'    => null,
                'menuBunruiSettingName' => null,
                'abcKubunOldName'       => null,
                'abcKubunNewName'       => null,
                'taxKubunOldName'       => null,
                'taxKubunNewName'       => null,
                'taxRateKubunOldName'   => null,
                'taxRateKubunNewName'   => null,
            ];
    }

    /**
     * 指定メニューの分類選択区分取得処理
     *
     * @param string $menuCode  メニューCD
     * @return string 分類選択区分（
     *                          Key区分 = 0 のレコードが存在せず、Key区分 = 2 のレコードが存在する場合：2
     *                          上記以外の場合：0
     *                          ）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectMenuBunruiSettingByMenuCode(string $menuCode): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT TOP 1 *
  FROM [M_ﾒﾆｭｰ分類選択] WITH(NOLOCK)
 WHERE [企業CD]  = :kigyoCode_1
   AND [ﾒﾆｭｰCD]  = :menuCode_1
   AND [Key区分] = 2
   AND NOT EXISTS
      (SELECT *
         FROM [M_ﾒﾆｭｰ分類選択] WITH(NOLOCK)
        WHERE [企業CD]  = :kigyoCode_2
          AND [ﾒﾆｭｰCD]  = :menuCode_2
          AND [Key区分] = 0
      )
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('kigyoCode_2', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('menuCode_1', $menuCode);
        $stmt->bindStrValue('menuCode_2', $menuCode);

        if ($stmt->selectExistData()) {
            return '2';
        } else {
            return '0';
        }
    }

    /**
     * 指定メニューの分類情報取得処理
     *
     * @param int    $menuBunruiKubun メニュー分類区分（1 or 2）
     * @param string $menuCode        メニューCD
     * @param string $keyKubun        Key区分：分類設定区分（0：業態 or 2：共通）
     * @param string $gyotaiCode      業態CD
     * @return array メニュー分類情報の配列
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectMenuBunruiByMenuCode(int    $menuBunruiKubun,
                                               string $menuCode,
                                               string $keyKubun,
                                               string $gyotaiCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT [M_ﾒﾆｭｰ分類].[ﾒﾆｭｰ分類CD]
      ,[M_ﾒﾆｭｰ分類].[ﾒﾆｭｰ分類名称]
  FROM [M_ﾒﾆｭｰ分類] WITH(NOLOCK)
 WHERE EXISTS
      (SELECT * FROM [M_ﾒﾆｭｰ分類選択] WITH(NOLOCK)
        WHERE [M_ﾒﾆｭｰ分類選択].[企業CD]       = [M_ﾒﾆｭｰ分類].[企業CD]
          AND [M_ﾒﾆｭｰ分類選択].[ﾒﾆｭｰ分類区分] = [M_ﾒﾆｭｰ分類].[ﾒﾆｭｰ分類区分]
          AND [M_ﾒﾆｭｰ分類選択].[ﾒﾆｭｰ分類CD]   = [M_ﾒﾆｭｰ分類].[ﾒﾆｭｰ分類CD]
          AND [M_ﾒﾆｭｰ分類選択].[企業CD]       = :kigyoCode
          AND [M_ﾒﾆｭｰ分類選択].[ﾒﾆｭｰ分類区分] = :menuBunruiKubun
          AND [M_ﾒﾆｭｰ分類選択].[ﾒﾆｭｰCD]       = :menuCode
          AND [M_ﾒﾆｭｰ分類選択].[Key区分]      = :keyKubun
          AND [M_ﾒﾆｭｰ分類選択].[KeyCD]        = :keyCode
      )
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('menuBunruiKubun', $menuBunruiKubun);
        $stmt->bindStrValue('menuCode', $menuCode);
        $stmt->bindIntValue('keyKubun', $keyKubun);
        $stmt->bindIntValue('keyCode', $gyotaiCode);

        return $stmt->selectArrayData();
    }

    //endregion

    //region その他 編集画面表示用メソッド（[ﾒﾆｭｰCD]に紐づかない参照処理）

    /**
     * メニュー分類の取得処理
     *
     * @param int $menuBunruiKubun メニュー分類区分
     * @return array メニュー分類の連想配列
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectMenuBunruiList(int $menuBunruiKubun): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT [ﾒﾆｭｰ分類CD]
      ,[ﾒﾆｭｰ分類名称]
  FROM [M_ﾒﾆｭｰ分類] WITH(NOLOCK)
 WHERE [企業CD]       = :kigyoCode
   AND [ﾒﾆｭｰ分類区分] = :menuBunruiKubun
 ORDER BY [ﾒﾆｭｰ分類CD]
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('menuBunruiKubun', $menuBunruiKubun);

        return $stmt->selectKeyValueData();
    }

    /**
     * メニュー分類（レイヤー用）の取得処理
     *
     * 'menuBunruiCheck' => リクエストデータで受け取った選択済みメニュー分類の場合：true
     *
     * @param array $requestData リクエストデータ
     * @return array メニュー分類情報の配列
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectMenuBunruiListForLayer(array $requestData): array
    {
        $array = [];

        for ($index = 1; $index <= 2; $index++) {
            foreach ($this->selectMenuBunruiList($index) as $key => $value) {
                $array[] = [
                    'menuBunrui'      => "メニュー分類$index",
                    'menuBunruiCheck' => in_array($key, $requestData["menuBunrui_$index"]),
                    'bunruiCode'      => $key,
                    'bunruiName'      => $value,
                ];
            }
        }
        return $array;
    }

    /**
     * 「販売チャネル」セレクトボックス用リストデータ取得処理
     *
     * @returns array 販売チャネルCDと販売チャネル名称の連想配列
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSalesChannelList(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT [販売チャネルCD]
      ,ISNULL([販売チャネル名称], '') AS 販売チャネル名称
  FROM [M_販売チャネル] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());

        return $stmt->selectKeyValueData();
    }

    //endregion

    //region メニュー登録・更新用メソッド

    /**
     * メニュー登録・更新処理
     *
     * [M_ﾒﾆｭｰ]、[M_ﾒﾆｭｰ_販売チャネル]、[M_ﾒﾆｭｰ分類選択]に対してリクエストデータをマージする
     *
     * @param array  $requestData    リクエストデータ
     * @param string $updateDateTime 更新日時
     * @return int 登録／更新レコード件数
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitArgumentException メニューCD重複エラー時
     */
    public function mergeMenuData(array $requestData, string $updateDateTime): int
    {
        // 初期値をマージ
        $requestData += [
            'gyotaiCode'        => '0',
            'menuCode'          => '',
            'menuBumonOld'      => '0',
            'menuNameOld'       => '',
            'baikaOld'          => '0',
            'genkaOld'          => '0',
            'genkaRateOld'      => '0',
            'hacchuLeadTimeOld' => '0',
            'abcKubunOld'       => '0',
            'taxKubunOld'       => '0',
            'endDate'           => '9999/99/99',
            'reserveDateOld'    => '0000/00/00',
            'reserveDateNew'    => '9999/99/99',
            'menuBumonNew'      => null,
            'menuNameNew'       => null,
            'baikaNew'          => null,
            'genkaNew'          => null,
            'genkaRateNew'      => null,
            'hacchuLeadTimeNew' => null,
            'abcKubunNew'       => null,
            'taxKubunNew'       => null,
            'taxRateKubunOld'   => 1,
            'taxRateKubunNew'   => 1,
        ];


        // 排他制御
        switch ($requestData['nextMode']) {
            case 'insert':
                if ($this->selectExistMenuMaster($requestData['gyotaiCode'], $requestData['menuCode'])) {
                    throw new AspitArgumentException("メニューCD重複エラー：業態CD「{$requestData['gyotaiCode']}」、メニューCD「{$requestData['menuCode']}」");
                }
                break;

            case 'update':
                if (!$this->selectExistMenuMaster($requestData['gyotaiCode'], $requestData['menuCode'])) {
                    return 0;
                }
                break;
        }

        // 登録／更新件数のカウンター
        $count = 0;

        // 登録／更新処理
        $count += $this->mergeMenuMaster($requestData, $updateDateTime);
        $count += $this->mergeMenuSalesChannelMaster($requestData, $updateDateTime);
        $count += $this->mergeMenuBunruiSelectionMaster(
            $requestData['menuBunrui_1'],
            1,
            $requestData['menuBunruiSetting'],
            $requestData['gyotaiCode'],
            $requestData['menuCode'],
            $updateDateTime
        );
        $count += $this->mergeMenuBunruiSelectionMaster(
            $requestData['menuBunrui_2'],
            2,
            $requestData['menuBunruiSetting'],
            $requestData['gyotaiCode'],
            $requestData['menuCode'],
            $updateDateTime
        );
        return $count;
    }

    /**
     * 指定メニューの存在チェック処理
     *
     * @param string $gyotaiCode 業態CD
     * @param string $menuCode   メニューCD
     * @return bool 対象のメニューが存在する場合：True
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistMenuMaster(string $gyotaiCode, string $menuCode): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT TOP 1 *
  FROM [M_ﾒﾆｭｰ]
 WHERE [企業CD] = :kigyoCode
   AND [業態CD] = :gyotaiCode
   AND [ﾒﾆｭｰCD] = :menuCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('gyotaiCode', $gyotaiCode);
        $stmt->bindStrValue('menuCode', $menuCode);

        return $stmt->selectExistData();
    }

    /**
     * レシピ情報／調理工程表／生産計画／生産実績の存在チェック処理
     *
     * @param array $criteria 店舗CD
     * @return bool 対象のメニューが存在する場合：True
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistDeleteMaster(array $criteria): bool
    {
        // 削除可否チェック
        $result = $this->selectExistRecipeMasterByMenu($criteria);
        if (!$result) {
            $result = $this->selectExistCookingProcessChartByMenu($criteria);
        }
        if (!$result) {
            $result = $this->selectExistProductionPlanningByMenu($criteria);
        }
        if (!$result) {
            $result = $this->selectExistActualProductionByMenu($criteria);
        }
        return $result;
    }

    /**
     * M_ﾒﾆｭｰ マージ処理
     * @param array  $inputData      マージするデータ（画面からの入力値など）
     *                               [
     *                               'gyotaiCode'        => '業態CD'
     *                               'menuCode'          => 'メニューCD'
     *                               'menuBumonOld'      => '現メニュー部門CD'
     *                               'menuNameOld'       => '現メニュー名称'
     *                               'baikaOld'          => '現売価'
     *                               'genkaOld'          => '現原価'
     *                               'genkaRateOld'      => '現原価率'
     *                               'hacchuLeadTimeOld' => '現発注リードタイム'
     *                               'abcKubunOld'       => '現ABC区分'
     *                               'taxKubunOld'       => '現消費税区分'
     *                               'endDate'           => '終了日'
     *                               'reserveDateOld'    => '現予約日'
     *                               'reserveDateNew'    => '新予約日'
     *                               'menuBumonNew'      => '新メニュー部門CD'
     *                               'menuNameNew'       => '新メニュー名称'
     *                               'baikaNew'          => '新売価'
     *                               'genkaNew'          => '新原価'
     *                               'genkaRateNew'      => '新原価率'
     *                               'hacchuLeadTimeNew' => '新発注リードタイム'
     *                               'abcKubunNew'       => '新ABC区分'
     *                               'taxKubunNew'       => '新消費税区分'
     *                               'taxRateKubunOld'   => '現消費税率区分'
     *                               'taxRateKubunNew'   => '新消費税率区分'
     *                               ]
     * @param string $updateDateTime 更新日時（'yyyy/MM/dd HH:mm:ss'）
     * @return int マージ件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function mergeMenuMaster(array $inputData, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
  MERGE INTO [M_ﾒﾆｭｰ]
  USING(
 SELECT :kigyoCode          AS 企業CD
       ,:gyotaiCode         AS 業態CD
       ,:menuCode           AS ﾒﾆｭｰCD
       ,:menuCodeX          AS ﾒﾆｭｰCDX
       ,:menuBumonOld       AS ﾒﾆｭｰ部門CD
       ,:menuNameOld        AS ﾒﾆｭｰ名称
       ,:baikaOld           AS 売価
       ,:genkaOld           AS 原価
       ,:genkaRateOld       AS 原価率
       ,:hacchuLeadTimeOld  AS 発注ﾘｰﾄﾞﾀｲﾑ
       ,:abcKubunOld        AS ABC区分
       ,:taxKubunOld        AS 消費税区分
       ,:endDate            AS 終了日
       ,:reserveDateOld     AS 予約日
       ,:reserveDateNew     AS 新予約日
       ,:menuBumonNew       AS 新ﾒﾆｭｰ部門CD
       ,:menuNameNew        AS 新ﾒﾆｭｰ名称
       ,:baikaNew           AS 新売価
       ,:genkaNew           AS 新原価
       ,:genkaRateNew       AS 新原価率
       ,:hacchuLeadTimeNew  AS 新発注ﾘｰﾄﾞﾀｲﾑ
       ,:abcKubunNew        AS 新ABC区分
       ,:taxKubunNew        AS 新消費税区分
       ,:userId             AS ﾕｰｻﾞID
       ,:updateDateTime     AS 更新日付
       ,:taxRateKubunOld    AS 消費税率区分
       ,:taxRateKubunNew    AS 新消費税率区分
       ) AS WORK
     ON WORK.[企業CD] = [M_ﾒﾆｭｰ].[企業CD]
    AND WORK.[業態CD] = [M_ﾒﾆｭｰ].[業態CD]
    AND WORK.[ﾒﾆｭｰCD] = [M_ﾒﾆｭｰ].[ﾒﾆｭｰCD]
   WHEN MATCHED THEN
 UPDATE
    SET [ﾒﾆｭｰCDX]        = WORK.[ﾒﾆｭｰCDX]
       ,[ﾒﾆｭｰ部門CD]     = WORK.[ﾒﾆｭｰ部門CD]
       ,[ﾒﾆｭｰ名称]       = WORK.[ﾒﾆｭｰ名称]
       ,[売価]           = WORK.[売価]
       ,[原価]           = WORK.[原価]
       ,[原価率]         = WORK.[原価率]
       ,[発注ﾘｰﾄﾞﾀｲﾑ]    = WORK.[発注ﾘｰﾄﾞﾀｲﾑ]
       ,[ABC区分]        = WORK.[ABC区分]
       ,[消費税区分]     = WORK.[消費税区分]
       ,[終了日]         = WORK.[終了日]
       ,[予約日]         = WORK.[予約日]
       ,[新予約日]       = WORK.[新予約日]
       ,[新ﾒﾆｭｰ部門CD]   = WORK.[新ﾒﾆｭｰ部門CD]
       ,[新ﾒﾆｭｰ名称]     = WORK.[新ﾒﾆｭｰ名称]
       ,[新売価]         = WORK.[新売価]
       ,[新原価]         = WORK.[新原価]
       ,[新原価率]       = WORK.[新原価率]
       ,[新発注ﾘｰﾄﾞﾀｲﾑ]  = WORK.[新発注ﾘｰﾄﾞﾀｲﾑ]
       ,[新ABC区分]      = WORK.[新ABC区分]
       ,[新消費税区分]   = WORK.[新消費税区分]
       ,[ﾕｰｻﾞID]         = WORK.[ﾕｰｻﾞID]
       ,[更新日付]       = WORK.[更新日付]
       ,[消費税率区分]   = WORK.[消費税率区分]
       ,[新消費税率区分] = WORK.[新消費税率区分]
   WHEN NOT MATCHED THEN
 INSERT
       ([企業CD]
       ,[業態CD]
       ,[ﾒﾆｭｰCD]
       ,[ﾒﾆｭｰCDX]
       ,[ﾒﾆｭｰ部門CD]
       ,[ﾒﾆｭｰ名称]
       ,[売価]
       ,[原価]
       ,[原価率]
       ,[発注ﾘｰﾄﾞﾀｲﾑ]
       ,[ABC区分]
       ,[消費税区分]
       ,[終了日]
       ,[予約日]
       ,[新予約日]
       ,[新ﾒﾆｭｰ部門CD]
       ,[新ﾒﾆｭｰ名称]
       ,[新売価]
       ,[新原価]
       ,[新原価率]
       ,[新発注ﾘｰﾄﾞﾀｲﾑ]
       ,[新ABC区分]
       ,[新消費税区分]
       ,[ﾕｰｻﾞID]
       ,[更新日付]
       ,[消費税率区分]
       ,[新消費税率区分]
       )
 VALUES
       (WORK.[企業CD]
       ,WORK.[業態CD]
       ,WORK.[ﾒﾆｭｰCD]
       ,WORK.[ﾒﾆｭｰCDX]
       ,WORK.[ﾒﾆｭｰ部門CD]
       ,WORK.[ﾒﾆｭｰ名称]
       ,WORK.[売価]
       ,WORK.[原価]
       ,WORK.[原価率]
       ,WORK.[発注ﾘｰﾄﾞﾀｲﾑ]
       ,WORK.[ABC区分]
       ,WORK.[消費税区分]
       ,WORK.[終了日]
       ,WORK.[予約日]
       ,'9999/99/99'
       ,NULL
       ,''
       ,NULL
       ,NULL
       ,NULL
       ,NULL
       ,NULL
       ,NULL
       ,WORK.[ﾕｰｻﾞID]
       ,WORK.[更新日付]
       ,WORK.[消費税率区分]
       ,NULL
       );
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('gyotaiCode', $inputData['gyotaiCode']);
        $stmt->bindStrValue('menuCode', $inputData['menuCode']);
        $stmt->bindStrValue('menuCodeX', $inputData['menuCode']);
        $stmt->bindIntValue('menuBumonOld', $inputData['menuBumonOld']);
        $stmt->bindStrValue('menuNameOld', $inputData['menuNameOld']);
        $stmt->bindIntValue('baikaOld', $inputData['baikaOld']);
        $stmt->bindDecValue('genkaOld', $inputData['genkaOld']);
        $stmt->bindDecValue('genkaRateOld', $inputData['genkaRateOld']);
        $stmt->bindIntValue('hacchuLeadTimeOld', $inputData['hacchuLeadTimeOld']);
        $stmt->bindIntValue('abcKubunOld', $inputData['abcKubunOld']);
        $stmt->bindIntValue('taxKubunOld', $inputData['taxKubunOld']);
        $stmt->bindStrValue('endDate', $inputData['endDate'] ?: '9999/99/99');
        $stmt->bindStrValue('reserveDateOld', $inputData['reserveDateOld'] ?: '0000/00/00');
        $stmt->bindStrValue('reserveDateNew', $inputData['reserveDateNew'] ?: '9999/99/99');
        if ($inputData['menuBumonNew'] == '') {
            $stmt->getPDOStatement()->bindValue('menuBumonNew', null, PDO::PARAM_NULL);
        } else {
            $stmt->bindIntValue('menuBumonNew', $inputData['menuBumonNew']);
        }
        $stmt->bindStrValue('menuNameNew', $inputData['menuNameNew']);
        if ($inputData['baikaNew'] == '') {
            $stmt->getPDOStatement()->bindValue('baikaNew', null, PDO::PARAM_NULL);
        } else {
            $stmt->bindIntValue('baikaNew', $inputData['baikaNew']);
        }
        if ($inputData['genkaNew'] == '') {
            $stmt->getPDOStatement()->bindValue('genkaNew', null, PDO::PARAM_NULL);
        } else {
            $stmt->bindDecValue('genkaNew', $inputData['genkaNew']);
        }
        if ($inputData['genkaRateNew'] == '') {
            $stmt->getPDOStatement()->bindValue('genkaRateNew', null, PDO::PARAM_NULL);
        } else {
            $stmt->bindDecValue('genkaRateNew', $inputData['genkaRateNew']);
        }
        if ($inputData['hacchuLeadTimeNew'] == '') {
            $stmt->getPDOStatement()->bindValue('hacchuLeadTimeNew', null, PDO::PARAM_NULL);
        } else {
            $stmt->bindIntValue('hacchuLeadTimeNew', $inputData['hacchuLeadTimeNew']);
        }
        if ($inputData['abcKubunNew'] == '') {
            $stmt->getPDOStatement()->bindValue('abcKubunNew', null, PDO::PARAM_NULL);
        } else {
            $stmt->bindIntValue('abcKubunNew', $inputData['abcKubunNew']);
        }
        if ($inputData['taxKubunNew'] == '') {
            $stmt->getPDOStatement()->bindValue('taxKubunNew', null, PDO::PARAM_NULL);
        } else {
            $stmt->bindIntValue('taxKubunNew', $inputData['taxKubunNew']);
        }
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindIntValue('taxRateKubunOld', $inputData['taxRateKubunOld']);
        if ($inputData['taxRateKubunNew'] == '') {
            $stmt->getPDOStatement()->bindValue('taxRateKubunNew', null, PDO::PARAM_NULL);
        } else {
            $stmt->bindIntValue('taxRateKubunNew', $inputData['taxRateKubunNew']);
        }

        return $stmt->executeSql();
    }

    /**
     * M_ﾒﾆｭｰ_販売チャネル マージ処理
     *
     * @param array  $inputData      マージするデータ（画面からの入力値など）
     *                               [
     *                               'gyotaiCode'         => '業態CD'
     *                               'menuCode'           => 'メニューCD'
     *                               'saleChannel'        => '販売チャネルCD'
     *                               'packingMaterialFee' => '包材代'
     *                               ]
     * @param string $updateDateTime 更新日時（'yyyy/MM/dd HH:mm:ss'）
     * @return int マージ件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function mergeMenuSalesChannelMaster(array $inputData, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
  MERGE INTO [M_ﾒﾆｭｰ_販売チャネル]
  USING(
 SELECT :kigyoCode          AS 企業CD
       ,:gyotaiCode         AS 業態CD
       ,:menuCode           AS ﾒﾆｭｰCD
       ,:saleChannel        AS 販売チャネルCD
       ,:packingMaterialFee AS 包材代
       ,:userId             AS ﾕｰｻﾞID
       ,:updateDateTime     AS 更新日付
       ) AS WORK
     ON WORK.[企業CD] = [M_ﾒﾆｭｰ_販売チャネル].[企業CD]
    AND WORK.[業態CD] = [M_ﾒﾆｭｰ_販売チャネル].[業態CD]
    AND WORK.[ﾒﾆｭｰCD] = [M_ﾒﾆｭｰ_販売チャネル].[ﾒﾆｭｰCD]
   WHEN MATCHED THEN
 UPDATE
    SET [販売チャネルCD] = WORK.[販売チャネルCD]
       ,[包材代]         = WORK.[包材代]
       ,[ﾕｰｻﾞID]         = WORK.[ﾕｰｻﾞID]
       ,[更新日付]       = WORK.[更新日付]
   WHEN NOT MATCHED THEN
 INSERT
       ([企業CD]
       ,[業態CD]
       ,[ﾒﾆｭｰCD]
       ,[販売チャネルCD]
       ,[包材代]
       ,[ﾕｰｻﾞID]
       ,[更新日付]
       )
 VALUES
       (WORK.[企業CD]
       ,WORK.[業態CD]
       ,WORK.[ﾒﾆｭｰCD]
       ,WORK.[販売チャネルCD]
       ,WORK.[包材代]
       ,WORK.[ﾕｰｻﾞID]
       ,WORK.[更新日付]
       );
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('gyotaiCode', $inputData['gyotaiCode']);
        $stmt->bindStrValue('menuCode', $inputData['menuCode']);
        $stmt->bindIntValue('saleChannel', $inputData['saleChannel']);
        $stmt->bindIntValue('packingMaterialFee', $inputData['packingMaterialFee']);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);

        return $stmt->executeSql();
    }

    /**
     * M_ﾒﾆｭｰ分類選択 登録処理
     *
     * @param array  $menuBunruiCodeList メニュー分類CDの配列
     * @param int    $menuBunruiKubun    メニュー分類区分（1 or 2）
     * @param string $keyKubun           Key区分：分類設定区分（0：業態 or 2：共通）
     * @param string $gyotaiCode         業態CD
     * @param string $menuCode           メニューCD
     * @param string $updateDateTime     更新日時（'yyyy/MM/dd HH:mm:ss'）
     * @return int 登録件数
     * @throws AspitDatabaseException
     */
    private function mergeMenuBunruiSelectionMaster(array $menuBunruiCodeList, int $menuBunruiKubun, string $keyKubun, string $gyotaiCode, string $menuCode, string $updateDateTime): int
    {
        $result = 0;

        // 事前削除
        $this->deleteMenuBunruiSelectionMaster($gyotaiCode, $menuCode, $menuBunruiKubun, '0');
        if ($keyKubun == 2) {
            $this->deleteMenuBunruiSelectionMaster($gyotaiCode, $menuCode, $menuBunruiKubun, '2');
        }

        // 登録処理
        // {選択なし／共通に準ずる} が選択されていない場合のみ登録を行う
        if (!in_array('0', $menuBunruiCodeList)) {
            $result = $this->insertMenuBunruiSelectionMaster($menuBunruiCodeList, $menuBunruiKubun, $keyKubun, $gyotaiCode, $menuCode, $updateDateTime);
        }

        if ($keyKubun == 0) {
            //[M_店舗ﾒﾆｭｰ]で未使用ならKey区分＝2のDELETEを実行
            $this->deleteCommMenuBunruiSelectionMaster($gyotaiCode, $menuCode);
        }

        return $result;
    }

    /**
     * M_ﾒﾆｭｰ分類選択 登録処理
     *
     * @param array  $menuBunruiCodeList メニュー分類CDの配列
     * @param int    $menuBunruiKubun    メニュー分類区分（1 or 2）
     * @param string $keyKubun           Key区分：分類設定区分（0：業態 or 2：共通）
     * @param string $gyotaiCode         業態CD
     * @param string $menuCode           メニューCD
     * @param string $updateDateTime     更新日時（'yyyy/MM/dd HH:mm:ss'）
     * @return int 登録件数
     * @throws AspitDatabaseException
     */
    private function insertMenuBunruiSelectionMaster(array $menuBunruiCodeList, int $menuBunruiKubun, string $keyKubun, string $gyotaiCode, string $menuCode, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [M_ﾒﾆｭｰ分類選択]
           ([企業CD]
           ,[ﾒﾆｭｰ分類区分]
           ,[ﾒﾆｭｰ分類CD]
           ,[Key区分]
           ,[KeyCD]
           ,[ﾒﾆｭｰCD]
           ,[ﾕｰｻﾞID]
           ,[更新日付]
           )
     VALUES
           (:kigyoCode
           ,:menuBunruiKubun
           ,:menuBunrui
           ,:keyKubun
           ,:keyCode
           ,:menuCode
           ,:userId
           ,:createDateTime
           )

SQL;

        $insertedRecordsCount = 0;

        foreach ($menuBunruiCodeList as $menuBunruiCode) {
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
            $stmt->bindIntValue('menuBunruiKubun', $menuBunruiKubun);
            $stmt->bindIntValue('menuBunrui', $menuBunruiCode);
            $stmt->bindIntValue('keyKubun', $keyKubun);
            $stmt->bindIntValue('keyCode', $gyotaiCode);
            $stmt->bindStrValue('menuCode', $menuCode);
            $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
            $stmt->bindStrValue('createDateTime', $updateDateTime);

            $insertedRecordsCount += $stmt->executeSql();
        }
        return $insertedRecordsCount;
    }

    //endregion

    //region メニュー削除用メソッド

    /**
     * メニュー削除処理
     *
     * 削除対象メニューが下記テーブルのいずれかに登録されている場合、削除不可<br>
     * [M_ﾚｼﾋﾟ]<br>
     * [C_調理工程表]<br>
     * [C_日別生産計画F]<br>
     * [C_日別生産実績F]
     *
     * @param array $criteria  削除条件<br>
     *                         [<br>
     *                         'gyotaiCode'        => '業態CD',<br>
     *                         'menuCode'          => 'メニューCD',<br>
     *                         'menuBunruiSetting' => '分類設定区分：Key区分',<br>
     *                         'fcmode'            => FcMode::NORMAL（FCモード）,<br>
     *                         'tenpoKubun'        => TenpoKubun::TENPO（店舗区分）,<br>
     *                         'baseDate'          => '開店基点日'（'yyyy/MM/dd'）,<br>
     *                         ]
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitException 削除可能条件違反時
     */
    public function deleteMenu(array $criteria)
    {
        $gyotaiCode = $criteria['gyotaiCode'];
        $menuCode = $criteria['menuCode'];

        // 削除可否チェック
        if ($this->selectExistRecipeMasterByMenu($criteria)) {
            throw new AspitException('レシピが存在するため削除できません', CODE_DELETE_FAILED);
        }
        if ($this->selectExistCookingProcessChartByMenu($criteria)) {
            throw new AspitException('調理工程表が存在するため削除できません', CODE_DELETE_FAILED);
        }
        if ($this->selectExistProductionPlanningByMenu($criteria)) {
            throw new AspitException('日別生産計画が存在するため削除できません', CODE_DELETE_FAILED);
        }
        if ($this->selectExistActualProductionByMenu($criteria)) {
            throw new AspitException('生産実績が存在するため削除できません', CODE_DELETE_FAILED);
        }

        // 削除処理
        $this->deleteMenuFromMaster($criteria);
        $this->deleteMenuSalesChannelFromMaster($criteria);
        $this->deleteMenuBunruiSelectionMaster($gyotaiCode, $menuCode, 1, '0');
        $this->deleteMenuBunruiSelectionMaster($gyotaiCode, $menuCode, 2, '0');

        // メニュー分類選択（共通）を必要な場合に限り削除
        $this->deleteCommMenuBunruiSelectionMaster($gyotaiCode, $menuCode);
    }

    /**
     * 指定メニューのレシピ存在チェック処理
     *
     * @param array $criteria 検索条件<br>
     *                        [<br>
     *                        'gyotaiCode'        => '業態CD',<br>
     *                        'menuCode'          => 'メニューCD',<br>
     *                        ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectExistRecipeMasterByMenu(array $criteria): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT TOP 1 *
  FROM [M_ﾚｼﾋﾟ] WITH(NOLOCK)
 WHERE [企業CD]   = :kigyoCode
   AND [業態CD]   = :gyotaiCode
   AND [ﾒﾆｭｰCD]   = :menuCode
   AND [ﾒﾆｭｰ区分] = 0
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('gyotaiCode', $criteria['gyotaiCode']);
        $stmt->bindStrValue('menuCode', $criteria['menuCode']);

        return $stmt->selectExistData();
    }

    /**
     * 指定メニューの調理工程表存在チェック処理
     *
     * @param array $criteria 検索条件<br>
     *                        [<br>
     *                        'gyotaiCode'        => '業態CD',<br>
     *                        'menuCode'          => 'メニューCD',<br>
     *                        ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectExistCookingProcessChartByMenu(array $criteria): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT TOP 1 *
  FROM [C_調理工程表] WITH(NOLOCK)
 WHERE [企業CD]   = :kigyoCode
   AND [業態CD]   = :gyotaiCode
   AND [ﾒﾆｭｰCD]   = :menuCode
   AND [ﾒﾆｭｰ区分]  = 0
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('gyotaiCode', $criteria['gyotaiCode']);
        $stmt->bindStrValue('menuCode', $criteria['menuCode']);

        return $stmt->selectExistData();
    }

    /**
     * 指定メニューの生産計画存在チェック処理
     *
     * @param array $criteria 検索条件
     *                        [
     *                        'gyotaiCode' => '業態CD'
     *                        'menuCode'   => 'メニューCD'
     *                        'fcmode'     => FcMode::NORMAL（FCモード）
     *                        'tenpoKubun' => TenpoKubun::TENPO（店舗区分）
     *                        'baseDate'   => '開店基点日'（'yyyy/MM/dd'）
     *                        ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectExistProductionPlanningByMenu(array $criteria): bool
    {
        //SQL構築
        $sql = <<<SQL
 SELECT TOP 1 *
   FROM C_日別生産計画F WITH(NOLOCK)
  INNER JOIN M_店舗 WITH(NOLOCK)
          ON M_店舗.企業CD = C_日別生産計画F.企業CD
         AND M_店舗.店舗CD = C_日別生産計画F.店舗CD
         AND M_店舗.業態CD = :gyotaiCode
  WHERE C_日別生産計画F.企業CD = :kigyoCode
    AND C_日別生産計画F.ﾒﾆｭｰCD = :menuCode
    AND NOT EXISTS (
        SELECT *
          FROM M_店舗ﾒﾆｭｰ WITH(NOLOCK)
         WHERE M_店舗ﾒﾆｭｰ.企業CD = C_日別生産計画F.企業CD
           AND M_店舗ﾒﾆｭｰ.店舗CD = C_日別生産計画F.店舗CD
                   )
    AND EXISTS (
        SELECT * FROM (SELECT 0 AS 企業CD, 0 AS 店舗CD
          ) AS 店舗サブクエリ
         WHERE 店舗サブクエリ.企業CD = C_日別生産計画F.企業CD
           AND 店舗サブクエリ.店舗CD = C_日別生産計画F.店舗CD
               )
SQL;
        $sql = str_replace("SELECT 0 AS 企業CD, 0 AS 店舗CD", $this->getSelectedTenpoSubQuery_kigyo($criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix_01'), $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('gyotaiCode', $criteria['gyotaiCode']);
        $stmt->bindStrValue('menuCode', $criteria['menuCode']);
        $this->bindSelectedTenpoValue($stmt, $criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix_01');

        return $stmt->selectExistData();
    }

    /**
     * 指定メニューの生産実績存在チェック処理
     *
     * @param array $criteria 検索条件
     *                        [
     *                        'gyotaiCode' => '業態CD'
     *                        'menuCode'   => 'メニューCD'
     *                        'fcmode'     => FcMode::NORMAL（FCモード）
     *                        'tenpoKubun' => TenpoKubun::TENPO（店舗区分）
     *                        'baseDate'   => '開店基点日'（'yyyy/MM/dd'）
     *                        ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectExistActualProductionByMenu(array $criteria): bool
    {
        //SQL構築
        $sql = <<<SQL
 SELECT TOP 1 *
   FROM C_日別生産実績F WITH(NOLOCK)
  INNER JOIN M_店舗 WITH(NOLOCK)
          ON M_店舗.企業CD = C_日別生産実績F.企業CD
         AND M_店舗.店舗CD = C_日別生産実績F.店舗CD
         AND M_店舗.業態CD = :gyotaiCode
  WHERE C_日別生産実績F.企業CD = :kigyoCode
    AND C_日別生産実績F.ﾒﾆｭｰCD = :menuCode
    AND NOT EXISTS (
        SELECT *
          FROM M_店舗ﾒﾆｭｰ WITH(NOLOCK)
         WHERE M_店舗ﾒﾆｭｰ.企業CD = C_日別生産実績F.企業CD
           AND M_店舗ﾒﾆｭｰ.店舗CD = C_日別生産実績F.店舗CD
                   )
    AND EXISTS (
        SELECT * FROM (SELECT 0 AS 企業CD, 0 AS 店舗CD
          ) AS 店舗サブクエリ
         WHERE 店舗サブクエリ.企業CD = C_日別生産実績F.企業CD
           AND 店舗サブクエリ.店舗CD = C_日別生産実績F.店舗CD
               )
SQL;
        $sql = str_replace("SELECT 0 AS 企業CD, 0 AS 店舗CD", $this->getSelectedTenpoSubQuery_kigyo($criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix_01'), $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('gyotaiCode', $criteria['gyotaiCode']);
        $stmt->bindStrValue('menuCode', $criteria['menuCode']);
        $this->bindSelectedTenpoValue($stmt, $criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix_01');

        return $stmt->selectExistData();
    }

    /**
     * M_ﾒﾆｭｰから対象データ削除処理
     *
     * @param array $criteria 削除条件<br>
     *                        [<br>
     *                        'gyotaiCode'        => '業態CD',<br>
     *                        'menuCode'          => 'メニューCD',<br>
     *                        ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteMenuFromMaster(array $criteria)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [M_ﾒﾆｭｰ]
      WHERE [企業CD]     = :kigyoCode
        AND [業態CD]     = :gyotaiCode
        AND [ﾒﾆｭｰCD]     = :menuCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('gyotaiCode', $criteria['gyotaiCode']);
        $stmt->bindStrValue('menuCode', $criteria['menuCode']);

        $stmt->executeSql();
    }

    /**
     * M_ﾒﾆｭｰ_販売チャネルから対象データ削除処理
     *
     * @param array $criteria 削除条件<br>
     *                        [<br>
     *                        'gyotaiCode'        => '業態CD',<br>
     *                        'menuCode'          => 'メニューCD',<br>
     *                        ]
     * @throws AspitDatabaseException
     */
    private function deleteMenuSalesChannelFromMaster(array $criteria)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [M_ﾒﾆｭｰ_販売チャネル]
      WHERE [企業CD]     = :kigyoCode
        AND [業態CD]     = :gyotaiCode
        AND [ﾒﾆｭｰCD]     = :menuCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('gyotaiCode', $criteria['gyotaiCode']);
        $stmt->bindStrValue('menuCode', $criteria['menuCode']);

        $stmt->executeSql();
    }

    /**
     * M_ﾒﾆｭｰ分類選択から対象データ削除処理
     *
     * @param string $gyotaiCode      業態CD
     * @param string $menuCode        メニューCD
     * @param int    $menuBunruiKubun メニュー分類区分（1 or 2）
     * @param string $keyKubun        Key区分：分類設定区分（0 or 2）
     * @throws AspitDatabaseException
     */
    private function deleteMenuBunruiSelectionMaster(string $gyotaiCode, string $menuCode, int $menuBunruiKubun, string $keyKubun)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [M_ﾒﾆｭｰ分類選択]
      WHERE [企業CD]       = :kigyoCode
        AND [ﾒﾆｭｰ分類区分] = :menuBunruiKubun
        AND [ﾒﾆｭｰCD]       = :menuCode
        AND [Key区分]      = :keyKubun
        AND [KeyCD]        = :keyCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('menuBunruiKubun', $menuBunruiKubun);
        $stmt->bindStrValue('menuCode', $menuCode);
        $stmt->bindIntValue('keyKubun', $keyKubun);
        $stmt->bindIntValue('keyCode', $gyotaiCode);

        $stmt->executeSql();
    }

    /**
     * M_ﾒﾆｭｰ分類選択から[Key区分] = 2(共通)のデータ削除
     *
     * @param string $gyotaiCode 業態CD
     * @param string $menuCode   メニューCD
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteCommMenuBunruiSelectionMaster(string $gyotaiCode, string $menuCode)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [M_ﾒﾆｭｰ分類選択]
      WHERE [企業CD]       = :kigyoCode
        AND [ﾒﾆｭｰ分類区分] IN (1,2)
        AND [ﾒﾆｭｰCD]       = :menuCode
        AND [Key区分]      = 2
        AND [KeyCD]        = :keyCode
        AND NOT EXISTS
       (SELECT * FROM [M_店舗ﾒﾆｭｰ]
         INNER JOIN [M_店舗]
            ON [M_店舗].[企業CD] = [M_店舗ﾒﾆｭｰ].[企業CD]
           AND [M_店舗].[店舗CD] = [M_店舗ﾒﾆｭｰ].[店舗CD]
         WHERE [M_ﾒﾆｭｰ分類選択].[企業CD] = [M_店舗ﾒﾆｭｰ].[企業CD]
           AND [M_ﾒﾆｭｰ分類選択].[KeyCD] = [M_店舗].[業態CD]
           AND [M_ﾒﾆｭｰ分類選択].[ﾒﾆｭｰCD] = [M_店舗ﾒﾆｭｰ].[ﾒﾆｭｰCD]
           AND NOT EXISTS
               (SELECT * FROM [M_ﾒﾆｭｰ分類選択] AS TMP
                 WHERE TMP.[企業CD] = [M_ﾒﾆｭｰ分類選択].[企業CD]
                   AND TMP.[ﾒﾆｭｰ分類区分] = [M_ﾒﾆｭｰ分類選択].[ﾒﾆｭｰ分類区分]
                   AND TMP.[ﾒﾆｭｰCD] = [M_ﾒﾆｭｰ分類選択].[ﾒﾆｭｰCD]
                   AND TMP.[Key区分] = 1
                   AND TMP.[KeyCD] = [M_店舗ﾒﾆｭｰ].[店舗CD]
               )
       )
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('menuCode', $menuCode);
        $stmt->bindIntValue('keyCode', $gyotaiCode);

        $stmt->executeSql();
    }

    //endregion

    //region レシピ展開DLLバッチ起動関連メソッド

    /**
     * レシピ展開DLLバッチ（TWP320）で計算された原価取得処理
     *
     * @param string $createDateTime 作成日時
     * @param string $gyotaiCode     業態CD
     * @param string $menuCode       メニューCD
     * @return array 原価と新原価の連想配列
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException データなし時
     */
    public function selectCalculatedGenka(string $createDateTime, string $gyotaiCode, string $menuCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT CONVERT(INT, FLOOR([原価])) AS recipeGenkaOld
      ,CONVERT(INT, FLOOR([新原価])) AS recipeGenkaNew
  FROM [WM_原価更新対象]
      WHERE [SESSIONID]      = :aspitId
        AND [作成日時]       = :createDateTime
        AND [企業CD]         = :kigyoCode
        AND [業態CD]         = :gyotaiCode
        AND [店舗CD]         = 0
        AND [メニューCD]     = :menuCode
        AND [メニュー区分]   = 0
        AND [事前登録フラグ] = 0
        AND [サーバー名]     = ''
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitSession()->aspitId());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('gyotaiCode', $gyotaiCode);
        $stmt->bindStrValue('menuCode', $menuCode);

        return $stmt->selectFirstRow();
    }

    /**
     * [L_原価更新ﾛｸﾞF] 登録処理
     *
     * @param string $createDateTime 作成日時
     * @return int 処理ID
     * @throws AspitDatabaseException
     * @throws AspitNoRecordException
     */
    public function insertGenkaUpdateLog(string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [L_原価更新ﾛｸﾞF]
           ([企業CD]
           ,[処理ｽﾃｰﾀｽ]
           ,[ﾊﾞｯﾁ起動日時]
           ,[ﾊﾞｯﾁ終了日時]
           ,[ﾊﾞｯﾁ最新更新日時]
           ,[実行ﾕｰｻﾞID])
     VALUES
           (:kigyoCode
           ,:shoriStatus
           ,:batchStartDateTime
           ,NULL
           ,:batchLatestUpdateDateTime
           ,:userId
           )
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('shoriStatus', 1);
        $stmt->bindStrValue('batchStartDateTime', $createDateTime);
        $stmt->bindStrValue('batchLatestUpdateDateTime', $createDateTime);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());

        if ($stmt->executeSql()) {
            return $this->selectShoriId();
        } else {
            return -1;
        }
    }

    /**
     * [L_原価更新ﾛｸﾞF].[処理ID] 取得処理
     *
     * @return int 処理ID
     * @throws AspitNoRecordException
     * @throws AspitDatabaseException
     */
    private function selectShoriId(): int
    {
        //SQL構築
        $sql = <<<SQL
SELECT IDENT_CURRENT ('[L_原価更新ﾛｸﾞF]') AS 処理ID
SQL;
        $stmt = $this->prepare($sql);
        return $stmt->selectCaluculateFirst();
    }

    /**
     * [L_原価更新ﾛｸﾞF].[処理ｽﾃｰﾀｽ] の取得処理
     *
     * @param string $shoriId 処理ID
     * @return string [L_原価更新ﾛｸﾞF].[処理ｽﾃｰﾀｽ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectBatchProgressStatus(string $shoriId): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT [処理ｽﾃｰﾀｽ]
  FROM [L_原価更新ﾛｸﾞF] WITH(NOLOCK)
 WHERE [処理ID] = :shoriId
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);

        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return LStatusCode::NG;
        }
    }

    /**
     * [L_原価更新ﾛｸﾞF].[処理ｽﾃｰﾀｽ]が100未満だった場合に、999(異常終了)に更新する処理
     *
     * バッチ起動処理で起動エラーが発生した際に、処理中のレコードを異常終了にするために使用する<br>
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない
     *
     * @param string $shoriId [L_原価更新ﾛｸﾞF].[処理ID]
     * @return int 更新成功時：1、失敗時：0
     */
    public function updateBatchProgressLogStatus_ProcessingToFailed(string $shoriId): int
    {
        try {
            //SQL構築
            $sql = <<<SQL
UPDATE [L_原価更新ﾛｸﾞF]
   SET [処理ｽﾃｰﾀｽ] = 999
 WHERE [処理ID] = :shoriId
   AND [処理ｽﾃｰﾀｽ] < 100
SQL;

            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('shoriId', $shoriId);

            return $stmt->executeSql();
        } catch (AspitDatabaseException $e) {
            return 0;
        }
    }

    //endregion
}
