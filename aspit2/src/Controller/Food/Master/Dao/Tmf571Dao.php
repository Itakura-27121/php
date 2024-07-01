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
use App\Controller\Food\Api\Dao\SelectboxMenuBumonDao;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;
use PDO;


/**
 * 「メニューマスタ詳細」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 24.1.31  V2A9-514 メニューマスタ内における「レシピ原価反映」の改修（s-1209） 新規作成 by 山下
 * @version  Rev 24.2.27  V2A9-514 メニューマスタ内における「レシピ原価反映」の改修（s-1209） by 鈴木隆士
 * @version  Rev 24.4.1   V2A9-492 メニューマスタ画面統合と原価小数点対応（s-1223） by 伊藤
 */
class Tmf571Dao extends BaseAspitFoodDao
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
     * 店舗リストの存在チェック処理。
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
    public function selectExistTenpoList(array $criteria): bool
    {
        $dao = new SelectboxTenpoDao($this->info);
        // 検索条件不足分を追加
        $criteria += [
            'kigyoCode'    => $this->getAspitSession()->workComCode(),
            'hasMenuBumon' => 1,
        ];
        return $dao->selectExistList($criteria);
    }

    /**
     * 店舗メニュー部門の存在チェック処理
     *
     * @param array $criteria     検索条件<br>
     *                            [<br>
     *                            'fcmode'           => 'FCMode',<br>
     *                            'tenpoKubun'       => '抽出店舗区分',<br>
     *                            'baseDate'         => '閉店基点日(yyyy/MM/dd)',<br>
     *                            ]
     * @param array $requestData  TMF570から渡ってきたデータ
     * @returns bool 存在する場合：True
     * @throws AspitException DBエラー発生時
     */
    public function selectExistTenpoMenuBumon(array $criteria, array $requestData): bool
    {
        $dao = new SelectboxMenuBumonDao($this->info);

        // 検索条件不足分を追加
        $criteria += [
            'kigyoCode'        => $this->getAspitSession()->workComCode(),
            'gyotaiTenpoKubun' => SelectboxMenuBumonDao::GYOTAI_TENPO_KUBUN_TENPO,
            'tenpoCode'        => $requestData['tenpoCode'],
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
                $menuData = $this->selectMenuMaster($requestData['tenpoCode'], $requestData['menuCode']);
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
     * @param string $tenpoCode 店舗CD
     * @param string $menuCode  メニューCD
     * @return array メニューデータ
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException データなし時
     */
    private function selectMenuMaster(string $tenpoCode, string $menuCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT メニュー.[企業CD] AS kigyoCode
      ,メニュー.[業態CD] AS gyotaiCode
      ,メニュー.[店舗CD] AS tenpoCode
      ,[M_店舗].[店舗名称] AS tenpoName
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
      ,メニュー.[新消費税区分] AS taxKubunNew
      ,メニュー.[新消費税率区分] AS taxRateKubunNew
      ,メニュー.[販売チャネルCD] AS saleChannel
      ,[M_販売チャネル].[販売チャネル名称] AS saleChannelName
      ,メニュー.[包材代] AS packingMaterialFee
      ,[M_企業修正].[ﾒﾆｭｰ原価小数入力ﾌﾗｸﾞ] AS menuGenkaDecimalFlg
  FROM [VM_店舗ﾒﾆｭｰ_項目追加] AS メニュー WITH(NOLOCK)
  LEFT JOIN [M_店舗] WITH(NOLOCK)
         ON [M_店舗].[企業CD] = メニュー.[企業CD]
        AND [M_店舗].[店舗CD] = メニュー.[店舗CD]
  LEFT JOIN [M_店舗ﾒﾆｭｰ部門] AS 現メニュー部門 WITH(NOLOCK)
         ON 現メニュー部門.[企業CD]     = メニュー.[企業CD]
        AND 現メニュー部門.[店舗CD]     = メニュー.[店舗CD]
        AND 現メニュー部門.[ﾒﾆｭｰ部門CD] = メニュー.[ﾒﾆｭｰ部門CD]
       LEFT JOIN [M_店舗ﾒﾆｭｰ部門] AS 新メニュー部門 WITH(NOLOCK)
         ON 新メニュー部門.[企業CD]     = メニュー.[企業CD]
        AND 新メニュー部門.[店舗CD]     = メニュー.[店舗CD]
        AND 新メニュー部門.[ﾒﾆｭｰ部門CD] = メニュー.[新ﾒﾆｭｰ部門CD]
  LEFT JOIN [M_販売チャネル] WITH(NOLOCK)
         ON [M_販売チャネル].[企業CD]         = メニュー.[企業CD]
        AND [M_販売チャネル].[販売チャネルCD] = メニュー.[販売チャネルCD]
  LEFT JOIN [M_企業修正] WITH(NOLOCK)
         ON [M_企業修正].[企業CD] = メニュー.[企業CD]
 WHERE メニュー.[企業CD] = :kigyoCode
   AND メニュー.[店舗CD] = :tenpoCode
   AND メニュー.[ﾒﾆｭｰCD] = :menuCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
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
                'tenpoCode'             => null,
                'tenpoName'             => '',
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
     * @param string $tenpoCode 店舗CD
     * @return string 分類選択区分（
     *                          Key区分 = 1 のレコードが存在せず、Key区分 = 2 のレコードが存在する場合：2
     *                          上記以外の場合：1
     *                          ）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectMenuBunruiSettingByMenuCode(string $menuCode, string $tenpoCode): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT TOP 1 *
  FROM [M_ﾒﾆｭｰ分類選択] WITH(NOLOCK)
 WHERE [企業CD]  = :kigyoCode_1
   AND [ﾒﾆｭｰCD]  = :menuCode_1
   AND [KeyCD] = (SELECT [業態CD] FROM [M_店舗] WITH(NOLOCK) WHERE [企業CD] = :kigyoCode_2 AND [店舗CD] = :tenpoCode_1)
   AND [Key区分] = 2
   AND NOT EXISTS
      (SELECT *
         FROM [M_ﾒﾆｭｰ分類選択] WITH(NOLOCK)
        WHERE [企業CD]  = :kigyoCode_3
          AND [ﾒﾆｭｰCD]  = :menuCode_2
          AND [KeyCD] = :tenpoCode_2
          AND [Key区分] = 1
      )
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('kigyoCode_2', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('kigyoCode_3', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode_1', $tenpoCode);
        $stmt->bindIntValue('tenpoCode_2', $tenpoCode);
        $stmt->bindStrValue('menuCode_1', $menuCode);
        $stmt->bindStrValue('menuCode_2', $menuCode);

        if ($stmt->selectExistData()) {
            return '2';
        } else {
            return '1';
        }
    }

    /**
     * 指定メニューの分類情報取得処理
     *
     * @param int    $menuBunruiKubun メニュー分類区分（1 or 2）
     * @param string $menuCode        メニューCD
     * @param string $keyKubun        Key区分：分類設定区分（1：店舗 or 2：共通）
     * @param string $tenpoCode       店舗CD
     * @return array メニュー分類情報の配列
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectMenuBunruiByMenuCode(int    $menuBunruiKubun,
                                               string $menuCode,
                                               string $keyKubun,
                                               string $tenpoCode): array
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
          AND [M_ﾒﾆｭｰ分類選択].[企業CD]       = :kigyoCode_1
          AND [M_ﾒﾆｭｰ分類選択].[ﾒﾆｭｰ分類区分] = :menuBunruiKubun
          AND [M_ﾒﾆｭｰ分類選択].[ﾒﾆｭｰCD]       = :menuCode
          AND [M_ﾒﾆｭｰ分類選択].[Key区分]      = :keyKubun
          AND [M_ﾒﾆｭｰ分類選択].[KeyCD]        = :keyCode
      )
SQL;

        if ($keyKubun === "2") {
            //共通選択時、KeyCD＝業態CD
            $search = ":keyCode";
            $replace = '(SELECT [業態CD] FROM [M_店舗] WHERE [企業CD] = :kigyoCode_2 AND [店舗CD] = :tenpoCode)';
            $sql = str_replace($search, $replace, $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('menuBunruiKubun', $menuBunruiKubun);
        $stmt->bindStrValue('menuCode', $menuCode);
        $stmt->bindIntValue('keyKubun', $keyKubun);
        if ($keyKubun === "1") {
            $stmt->bindIntValue('keyCode', $tenpoCode);
        } else {
            $stmt->bindIntValue('kigyoCode_2', $this->getAspitSession()->workComCode());
            $stmt->bindIntValue('tenpoCode', $tenpoCode);
        }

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
                if ($this->selectExistMenuMaster($requestData['tenpoCode'], $requestData['menuCode'])) {
                    throw new AspitArgumentException("メニューCD重複エラー：店舗CD「{$requestData['tenpoCode']}」、メニューCD「{$requestData['menuCode']}」");
                }
                break;

            case 'update':
                if (!$this->selectExistMenuMaster($requestData['tenpoCode'], $requestData['menuCode'])) {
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
            $requestData['tenpoCode'],
            $requestData['menuCode'],
            $updateDateTime
        );
        $count += $this->mergeMenuBunruiSelectionMaster(
            $requestData['menuBunrui_2'],
            2,
            $requestData['menuBunruiSetting'],
            $requestData['tenpoCode'],
            $requestData['menuCode'],
            $updateDateTime
        );
        return $count;
    }

    /**
     * 指定メニューの存在チェック処理
     *
     * @param string $tenpoCode 店舗CD
     * @param string $menuCode  メニューCD
     * @return bool 対象のメニューが存在する場合：True
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistMenuMaster(string $tenpoCode, string $menuCode): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT TOP 1 *
  FROM [M_店舗ﾒﾆｭｰ]
 WHERE [企業CD] = :kigyoCode
   AND [店舗CD] = :tenpoCode
   AND [ﾒﾆｭｰCD] = :menuCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        $stmt->bindStrValue('menuCode', $menuCode);

        return $stmt->selectExistData();
    }

    /**
     * レシピ情報／調理工程表／生産計画／生産実績の存在チェック処理
     *
     * @param array $criteria   削除条件<br>
     *                          [<br>
     *                          'tenpoCode' => '店舗CD',<br>
     *                          'menuCode'  => 'メニューCD',<br>
     *                          ]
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
     * M_店舗ﾒﾆｭｰ マージ処理
     * @param array  $inputData      マージするデータ（画面からの入力値など）
     *                               [
     *                               'tenpoCode'         => '店舗CD'
     *                               'menuCode'          => 'メニューCD'
     *                               'menuBumonOld'      => '現メニュー部門CD'
     *                               'menuNameOld'       => '現メニュー名称'
     *                               'baikaOld'          => '現売価'
     *                               'genkaOld'          => '現原価'
     *                               'genkaRateOld'      => '現原価率'
     *                               'hacchuLeadTimeOld' => '現発注リードタイム'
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
  MERGE INTO [M_店舗ﾒﾆｭｰ]
  USING(
 SELECT :kigyoCode_1        AS 企業CD
       ,(SELECT [業態CD] FROM [M_店舗] WITH(NOLOCK) WHERE [企業CD] = :kigyoCode_2 AND [店舗CD] = :tenpoCode_2) AS 業態CD
       ,:tenpoCode_1        AS 店舗CD
       ,:menuCode           AS ﾒﾆｭｰCD
       ,:menuBumonOld       AS ﾒﾆｭｰ部門CD
       ,:menuNameOld        AS ﾒﾆｭｰ名称
       ,:baikaOld           AS 売価
       ,:genkaOld           AS 原価
       ,:genkaRateOld       AS 原価率
       ,:hacchuLeadTimeOld  AS 発注ﾘｰﾄﾞﾀｲﾑ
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
       ,:taxKubunNew        AS 新消費税区分
       ,:userId             AS ﾕｰｻﾞID
       ,:updateDateTime     AS 更新日付
       ,:taxRateKubunOld    AS 消費税率区分
       ,:taxRateKubunNew    AS 新消費税率区分
       ) AS WORK
     ON WORK.[企業CD] = [M_店舗ﾒﾆｭｰ].[企業CD]
    AND WORK.[店舗CD] = [M_店舗ﾒﾆｭｰ].[店舗CD]
    AND WORK.[ﾒﾆｭｰCD] = [M_店舗ﾒﾆｭｰ].[ﾒﾆｭｰCD]
   WHEN MATCHED THEN
 UPDATE
    SET [業態CD]         = WORK.[業態CD]
       ,[ﾒﾆｭｰ部門CD]     = WORK.[ﾒﾆｭｰ部門CD]
       ,[ﾒﾆｭｰ名称]       = WORK.[ﾒﾆｭｰ名称]
       ,[売価]           = WORK.[売価]
       ,[原価]           = WORK.[原価]
       ,[原価率]         = WORK.[原価率]
       ,[発注ﾘｰﾄﾞﾀｲﾑ]    = WORK.[発注ﾘｰﾄﾞﾀｲﾑ]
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
       ,[新消費税区分]   = WORK.[新消費税区分]
       ,[ﾕｰｻﾞID]         = WORK.[ﾕｰｻﾞID]
       ,[更新日付]       = WORK.[更新日付]
       ,[消費税率区分]   = WORK.[消費税率区分]
       ,[新消費税率区分] = WORK.[新消費税率区分]
   WHEN NOT MATCHED THEN
 INSERT
       ([企業CD]
       ,[業態CD]
       ,[店舗CD]
       ,[ﾒﾆｭｰCD]
       ,[ﾒﾆｭｰ部門CD]
       ,[ﾒﾆｭｰ名称]
       ,[売価]
       ,[原価]
       ,[原価率]
       ,[発注ﾘｰﾄﾞﾀｲﾑ]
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
       ,[新消費税区分]
       ,[ﾕｰｻﾞID]
       ,[更新日付]
       ,[消費税率区分]
       ,[新消費税率区分]
       )
 VALUES
       (WORK.[企業CD]
       ,WORK.[業態CD]
       ,WORK.[店舗CD]
       ,WORK.[ﾒﾆｭｰCD]
       ,WORK.[ﾒﾆｭｰ部門CD]
       ,WORK.[ﾒﾆｭｰ名称]
       ,WORK.[売価]
       ,WORK.[原価]
       ,WORK.[原価率]
       ,WORK.[発注ﾘｰﾄﾞﾀｲﾑ]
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
       ,WORK.[ﾕｰｻﾞID]
       ,WORK.[更新日付]
       ,WORK.[消費税率区分]
       ,NULL
       );
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode_1', $inputData['tenpoCode']);
        $stmt->bindIntValue('kigyoCode_2', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode_2', $inputData['tenpoCode']);
        $stmt->bindStrValue('menuCode', $inputData['menuCode']);
        $stmt->bindIntValue('menuBumonOld', $inputData['menuBumonOld']);
        $stmt->bindStrValue('menuNameOld', $inputData['menuNameOld']);
        $stmt->bindIntValue('baikaOld', $inputData['baikaOld']);
        $stmt->bindDecValue('genkaOld', $inputData['genkaOld']);
        $stmt->bindDecValue('genkaRateOld', $inputData['genkaRateOld']);
        $stmt->bindIntValue('hacchuLeadTimeOld', $inputData['hacchuLeadTimeOld']);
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
     * M_店舗ﾒﾆｭｰ_販売チャネル マージ処理
     *
     * @param array  $inputData      マージするデータ（画面からの入力値など）
     *                               [
     *                               'tenpoCode'          => '店舗CD'
     *                               'menuBumonOld'       => 'メニュー部門CD'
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
  MERGE INTO [M_店舗ﾒﾆｭｰ_販売チャネル]
  USING(
 SELECT :kigyoCode_1        AS 企業CD
       ,(SELECT [業態CD] FROM [M_店舗] WITH(NOLOCK) WHERE [企業CD] = :kigyoCode_2 AND [店舗CD] = :tenpoCode_2) AS 業態CD
       ,:tenpoCode_1        AS 店舗CD
       ,:menuBumonCode      AS ﾒﾆｭｰ部門CD
       ,:menuCode           AS ﾒﾆｭｰCD
       ,:saleChannel        AS 販売チャネルCD
       ,:packingMaterialFee AS 包材代
       ,:userId             AS ﾕｰｻﾞID
       ,:updateDateTime     AS 更新日付
       ) AS WORK
     ON WORK.[企業CD] = [M_店舗ﾒﾆｭｰ_販売チャネル].[企業CD]
    AND WORK.[業態CD] = [M_店舗ﾒﾆｭｰ_販売チャネル].[業態CD]
    AND WORK.[店舗CD] = [M_店舗ﾒﾆｭｰ_販売チャネル].[店舗CD]
    AND WORK.[ﾒﾆｭｰ部門CD] = [M_店舗ﾒﾆｭｰ_販売チャネル].[ﾒﾆｭｰ部門CD]
    AND WORK.[ﾒﾆｭｰCD] = [M_店舗ﾒﾆｭｰ_販売チャネル].[ﾒﾆｭｰCD]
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
       ,[店舗CD]
       ,[ﾒﾆｭｰ部門CD]
       ,[ﾒﾆｭｰCD]
       ,[販売チャネルCD]
       ,[包材代]
       ,[ﾕｰｻﾞID]
       ,[更新日付]
       )
 VALUES
       (WORK.[企業CD]
       ,WORK.[業態CD]
       ,WORK.[店舗CD]
       ,WORK.[ﾒﾆｭｰ部門CD]
       ,WORK.[ﾒﾆｭｰCD]
       ,WORK.[販売チャネルCD]
       ,WORK.[包材代]
       ,WORK.[ﾕｰｻﾞID]
       ,WORK.[更新日付]
       );
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode_1', $inputData['tenpoCode']);
        $stmt->bindIntValue('kigyoCode_2', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode_2', $inputData['tenpoCode']);
        $stmt->bindStrValue('menuBumonCode', $inputData['menuBumonOld']);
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
     * @param string $keyKubun           Key区分：分類設定区分（1：店舗 or 2：共通）
     * @param string $tenpoCode          店舗CD
     * @param string $menuCode           メニューCD
     * @param string $updateDateTime     更新日時（'yyyy/MM/dd HH:mm:ss'）
     * @return int 登録件数
     * @throws AspitDatabaseException
     */
    private function mergeMenuBunruiSelectionMaster(array $menuBunruiCodeList, int $menuBunruiKubun, string $keyKubun, string $tenpoCode, string $menuCode, string $updateDateTime): int
    {
        $result = 0;
        // 事前削除
        $this->deleteMenuBunruiSelectionMaster($tenpoCode, $menuCode, $menuBunruiKubun, '1');
        if ($keyKubun == 2) {
            $this->deleteMenuBunruiSelectionMaster($tenpoCode, $menuCode, $menuBunruiKubun, '2');
        }

        // 登録処理
        // {選択なし／共通に準ずる} が選択されていない場合のみ登録を行う
        if (!in_array('0', $menuBunruiCodeList)) {
            $result = $this->insertMenuBunruiSelectionMaster($menuBunruiCodeList, $menuBunruiKubun, $keyKubun, $tenpoCode, $menuCode, $updateDateTime);
        }

        if ($keyKubun == 1) {
            //[M_ﾒﾆｭｰ]でも[M_店舗ﾒﾆｭｰ]でも未使用ならKey区分＝2のDELETEを実行
            $this->deleteCommMenuBunruiSelectionMaster($tenpoCode, $menuCode);
        }
        return $result;
    }

    /**
     * M_ﾒﾆｭｰ分類選択 登録処理
     *
     * @param array  $menuBunruiCodeList メニュー分類CDの配列
     * @param int    $menuBunruiKubun    メニュー分類区分（1 or 2）
     * @param string $keyKubun           Key区分：分類設定区分（1：店舗 or 2：共通）
     * @param string $tenpoCode          店舗CD
     * @param string $menuCode           メニューCD
     * @param string $updateDateTime     更新日時（'yyyy/MM/dd HH:mm:ss'）
     * @return int 登録件数
     * @throws AspitDatabaseException
     */
    private function insertMenuBunruiSelectionMaster(array $menuBunruiCodeList, int $menuBunruiKubun, string $keyKubun, string $tenpoCode, string $menuCode, string $updateDateTime): int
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
           (:kigyoCode_1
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

        if ($keyKubun === "2") {
            //共通選択時、KeyCD＝業態CD
            $search = ":keyCode";
            $replace = '(SELECT [業態CD] FROM [M_店舗] WHERE [企業CD] = :kigyoCode_2 AND [店舗CD] = :tenpoCode)';
            $sql = str_replace($search, $replace, $sql);
        }

        foreach ($menuBunruiCodeList as $menuBunruiCode) {
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode_1', $this->getAspitSession()->workComCode());
            $stmt->bindIntValue('menuBunruiKubun', $menuBunruiKubun);
            $stmt->bindIntValue('menuBunrui', $menuBunruiCode);
            $stmt->bindIntValue('keyKubun', $keyKubun);
            if ($keyKubun === "1") {
                $stmt->bindIntValue('keyCode', $tenpoCode);
            } else {
                $stmt->bindIntValue('kigyoCode_2', $this->getAspitSession()->workComCode());
                $stmt->bindIntValue('tenpoCode', $tenpoCode);
            }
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
     * [M_店舗ﾚｼﾋﾟ]<br>
     * [C_調理工程表]<br>
     * [C_日別生産計画F]<br>
     * [C_日別生産実績F]
     *
     * @param array $criteria  削除条件<br>
     *                         [<br>
     *                         'tenpoCode'         => '店舗CD',<br>
     *                         'menuCode'          => 'メニューCD',<br>
     *                         ]
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitException 削除可能条件違反時
     */
    public function deleteMenu(array $criteria)
    {
        $tenpoCode = $criteria['tenpoCode'];
        $menuCode = $criteria['menuCode'];

        // 削除可否チェック
        if ($this->selectExistRecipeMasterByMenu($criteria)) {
            throw new AspitException('店舗レシピが存在するため削除できません', CODE_DELETE_FAILED);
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
        $this->deleteTenpoMenuSalesChannelFromMaster($criteria);
        $this->deleteMenuBunruiSelectionMaster($tenpoCode, $menuCode, 1, '1');
        $this->deleteMenuBunruiSelectionMaster($tenpoCode, $menuCode, 2, '1');

        // メニュー分類選択（共通）を必要な場合に限り削除
        $this->deleteCommMenuBunruiSelectionMaster($tenpoCode, $menuCode);
    }

    /**
     * 指定メニューの店舗レシピ存在チェック処理
     *
     * @param array $criteria 削除条件<br>
     *                        [<br>
     *                        'tenpoCode'         => '店舗CD',<br>
     *                        'menuCode'          => 'メニューCD',<br>
     *                        ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectExistRecipeMasterByMenu(array $criteria): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT TOP 1 *
  FROM [M_店舗ﾚｼﾋﾟ] WITH(NOLOCK)
 WHERE [企業CD]   = :kigyoCode
   AND [店舗CD]   = :tenpoCode
   AND [ﾒﾆｭｰCD]   = :menuCode
   AND [ﾒﾆｭｰ区分] = 0
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $criteria['tenpoCode']);
        $stmt->bindStrValue('menuCode', $criteria['menuCode']);

        return $stmt->selectExistData();
    }

    /**
     * 指定メニューの調理工程表存在チェック処理
     *
     * @param array $criteria 削除条件<br>
     *                        [<br>
     *                        'tenpoCode'         => '店舗CD',<br>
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
   AND [店舗CD]   = :tenpoCode
   AND [ﾒﾆｭｰCD]   = :menuCode
   AND [ﾒﾆｭｰ区分] = 0
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $criteria['tenpoCode']);
        $stmt->bindStrValue('menuCode', $criteria['menuCode']);

        return $stmt->selectExistData();
    }

    /**
     * 指定メニューの生産計画存在チェック処理
     *
     * @param array $criteria 削除条件<br>
     *                        [<br>
     *                        'tenpoCode'         => '店舗CD',<br>
     *                        'menuCode'          => 'メニューCD',<br>
     *                        ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectExistProductionPlanningByMenu(array $criteria): bool
    {
        //SQL構築
        $sql = <<<SQL
 SELECT TOP 1 *
   FROM C_日別生産計画F WITH(NOLOCK)
  WHERE C_日別生産計画F.企業CD = :kigyoCode
    AND C_日別生産計画F.店舗CD = :tenpoCode
    AND C_日別生産計画F.ﾒﾆｭｰCD = :menuCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $criteria['tenpoCode']);
        $stmt->bindStrValue('menuCode', $criteria['menuCode']);

        return $stmt->selectExistData();
    }

    /**
     * 指定メニューの生産実績存在チェック処理
     *
     * @param array $criteria 削除条件<br>
     *                        [<br>
     *                        'tenpoCode'         => '店舗CD',<br>
     *                        'menuCode'          => 'メニューCD',<br>
     *                        ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectExistActualProductionByMenu(array $criteria): bool
    {
        //SQL構築
        $sql = <<<SQL
 SELECT TOP 1 *
   FROM C_日別生産実績F WITH(NOLOCK)
  WHERE C_日別生産実績F.企業CD = :kigyoCode
    AND C_日別生産実績F.店舗CD = :tenpoCode
    AND C_日別生産実績F.ﾒﾆｭｰCD = :menuCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $criteria['tenpoCode']);
        $stmt->bindStrValue('menuCode', $criteria['menuCode']);

        return $stmt->selectExistData();
    }

    /**
     * M_店舗ﾒﾆｭｰから対象データ削除処理
     *
     * @param array $criteria 削除条件<br>
     *                        [<br>
     *                        'tenpoCode'         => '店舗CD',<br>
     *                        'menuCode'          => 'メニューCD',<br>
     *                        ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteMenuFromMaster(array $criteria)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [M_店舗ﾒﾆｭｰ]
      WHERE [企業CD] = :kigyoCode
        AND [店舗CD] = :tenpoCode
        AND [ﾒﾆｭｰCD] = :menuCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $criteria['tenpoCode']);
        $stmt->bindStrValue('menuCode', $criteria['menuCode']);

        $stmt->executeSql();
    }

    /**
     * M_店舗ﾒﾆｭｰ_販売チャネルから対象データ削除処理
     *
     * @param array $criteria 削除条件<br>
     *                        [<br>
     *                        'tenpoCode'         => '店舗CD',<br>
     *                        'menuCode'          => 'メニューCD',<br>
     *                        ]
     * @throws AspitDatabaseException
     */
    private function deleteTenpoMenuSalesChannelFromMaster(array $criteria)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [M_店舗ﾒﾆｭｰ_販売チャネル]
      WHERE [企業CD] = :kigyoCode
        AND [店舗CD] = :tenpoCode
        AND [ﾒﾆｭｰCD] = :menuCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $criteria['tenpoCode']);
        $stmt->bindStrValue('menuCode', $criteria['menuCode']);

        $stmt->executeSql();
    }

    /**
     * M_ﾒﾆｭｰ分類選択から対象データ削除処理
     *
     * @param string $tenpoCode       店舗CD
     * @param string $menuCode        メニューCD
     * @param int    $menuBunruiKubun メニュー分類区分（1 or 2）
     * @param string $keyKubun        Key区分：分類設定区分（1 or 2）
     * @throws AspitDatabaseException
     */
    private function deleteMenuBunruiSelectionMaster(string $tenpoCode, string $menuCode, int $menuBunruiKubun, string $keyKubun)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [M_ﾒﾆｭｰ分類選択]
      WHERE [企業CD]       = :kigyoCode_01
        AND [ﾒﾆｭｰ分類区分] = :menuBunruiKubun
        AND [ﾒﾆｭｰCD]       = :menuCode
        AND [Key区分]      = :keyKubun
        AND [KeyCD]        = :keyCode
SQL;

        if ($keyKubun === "2") {
            //共通選択時、KeyCD＝業態CD
            $search = ":keyCode";
            $replace = '(SELECT [業態CD] FROM [M_店舗] WHERE [企業CD] = :kigyoCode_2 AND [店舗CD] = :tenpoCode)';
            $sql = str_replace($search, $replace, $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_01', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('menuBunruiKubun', $menuBunruiKubun);
        $stmt->bindStrValue('menuCode', $menuCode);
        $stmt->bindIntValue('keyKubun', $keyKubun);
        if ($keyKubun === "1") {
            $stmt->bindIntValue('keyCode', $tenpoCode);
        } else {
            $stmt->bindIntValue('kigyoCode_2', $this->getAspitSession()->workComCode());
            $stmt->bindIntValue('tenpoCode', $tenpoCode);
        }

        $stmt->executeSql();
    }

    /**
     * M_ﾒﾆｭｰ分類選択から[Key区分] = 2(共通)のデータ削除
     *
     * @param string $tenpoCode 店舗CD
     * @param string $menuCode  メニューCD
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteCommMenuBunruiSelectionMaster(string $tenpoCode, string $menuCode)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [M_ﾒﾆｭｰ分類選択]
      WHERE [企業CD]       = :kigyoCode_1
        AND [ﾒﾆｭｰ分類区分] IN (1,2)
        AND [ﾒﾆｭｰCD]       = :menuCode
        AND [Key区分]      = 2
        AND [KeyCD]        = (SELECT [業態CD] FROM [M_店舗] WHERE [企業CD] = :kigyoCode_2 AND [店舗CD] = :tenpoCode)
        AND (SELECT COUNT(*)
                FROM [M_ﾒﾆｭｰ]
                WHERE [M_ﾒﾆｭｰ].企業CD = [M_ﾒﾆｭｰ分類選択].[企業CD]
                 AND [M_ﾒﾆｭｰ].業態CD = [M_ﾒﾆｭｰ分類選択].[KeyCD]
                 AND [M_ﾒﾆｭｰ].ﾒﾆｭｰCD = [M_ﾒﾆｭｰ分類選択].[ﾒﾆｭｰCD]
            ) = (SELECT COUNT(DISTINCT TMP.[KeyCD])
                    FROM [M_ﾒﾆｭｰ分類選択] AS TMP
                    WHERE TMP.[企業CD] = [M_ﾒﾆｭｰ分類選択].[企業CD]
                     AND TMP.[ﾒﾆｭｰCD] = [M_ﾒﾆｭｰ分類選択].[ﾒﾆｭｰCD]
                     AND TMP.[KeyCD] = [M_ﾒﾆｭｰ分類選択].[KeyCD]
                     AND TMP.[Key区分] = 0
                )
            AND (SELECT COUNT(*)
                FROM [M_店舗ﾒﾆｭｰ]
                WHERE [M_店舗ﾒﾆｭｰ].企業CD = [M_ﾒﾆｭｰ分類選択].[企業CD]
                 AND [M_店舗ﾒﾆｭｰ].業態CD = [M_ﾒﾆｭｰ分類選択].[KeyCD]
                 AND [M_店舗ﾒﾆｭｰ].ﾒﾆｭｰCD = [M_ﾒﾆｭｰ分類選択].[ﾒﾆｭｰCD]
                 ) = (SELECT COUNT(DISTINCT TMP.[KeyCD])
                        FROM [M_ﾒﾆｭｰ分類選択] AS TMP
                        INNER JOIN [M_店舗ﾒﾆｭｰ]
                            ON [M_店舗ﾒﾆｭｰ].企業CD = TMP.企業CD
                            AND [M_店舗ﾒﾆｭｰ].ﾒﾆｭｰCD = TMP.ﾒﾆｭｰCD
                            AND [M_店舗ﾒﾆｭｰ].店舗CD = TMP.KeyCD
                            AND [M_店舗ﾒﾆｭｰ].業態CD = [M_ﾒﾆｭｰ分類選択].[KeyCD]
                        WHERE TMP.[企業CD] = [M_ﾒﾆｭｰ分類選択].[企業CD]
                         AND TMP.[ﾒﾆｭｰCD] = [M_ﾒﾆｭｰ分類選択].[ﾒﾆｭｰCD]
                         AND TMP.[Key区分] = 1
                    )
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('kigyoCode_2', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('menuCode', $menuCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);

        $stmt->executeSql();
    }

//endregion

//region レシピ展開DLLバッチ起動関連メソッド

    /**
     * レシピ展開DLLバッチ（TWP320）で計算された原価取得処理
     *
     * @param string $createDateTime 作成日時
     * @param string $tenpoCode      店舗CD
     * @param string $menuCode       メニューCD
     * @return array 原価と新原価の連想配列
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException データなし時
     */
    public function selectCalculatedGenka(string $createDateTime, string $tenpoCode, string $menuCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT CONVERT(INT, FLOOR([原価])) AS recipeGenkaOld
      ,CONVERT(INT, FLOOR([新原価])) AS recipeGenkaNew
  FROM [WM_原価更新対象]
      WHERE [SESSIONID]      = :aspitId
        AND [作成日時]       = :createDateTime
        AND [企業CD]         = :kigyoCode
        AND [業態CD]         = 0
        AND [店舗CD]         = :tenpoCode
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
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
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
 WHERE [処理ID]    = :shoriId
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
