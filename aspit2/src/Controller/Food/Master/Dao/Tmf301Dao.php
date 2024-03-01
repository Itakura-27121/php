<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\Food\LDownloadLogDao;
use App\Common\Dao\Food\LPreviewLogDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\EnableFilter;
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use App\Controller\Food\Api\Dao\ConfigurePdfDao;
use App\Controller\Food\Api\Dao\SelectboxGyotaiDao;
use App\Controller\Food\Api\Dao\SelectboxMenuBumonDao;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;
use DateTimeImmutable;


/**
 * 「メニューマスタ詳細」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 24.1.31  V2A9-514 メニューマスタ内における「レシピ原価反映」の改修（s-1209） 新規作成 by 山下
 * @version  Rev 24.2.27  V2A9-514 メニューマスタ内における「レシピ原価反映」の改修（s-1209） by 鈴木隆士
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
     * @param array $criteria 検索条件 TODO: 仮設定
     *                        [
     *                        'gyotaiCode' => '業態CD'
     *                        ]
     * @returns bool 存在する場合：True
     * @throws AspitException DBエラー発生時
     */
    public function selectExistMenuBumon(array $criteria): bool
    {
        $dao = new SelectboxMenuBumonDao($this->info);
        return $dao->selectExistList($criteria);
    }

    //endregion

    //region メニューデータ取得メソッド（[ﾒﾆｭｰCD]に紐づく参照処理）

    /**
     * メニューマスタのデータを取得する
     *
     * @param array $criteria 取得条件
     *                        [
     *                        'gyotaiCode' => '業態CD'
     *                        'menuCode'   => 'メニューCD'
     *                        ]
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException データなし時
     */
    public function selectTenpoMenuMaster(array $criteria): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT メニュー.[企業CD]
      ,メニュー.[業態CD]
      ,メニュー.[ﾒﾆｭｰ部門CD]
      ,メニュー.[ﾒﾆｭｰCD]
      ,メニュー.[ﾒﾆｭｰ名称]
      ,メニュー.[売価]
      ,メニュー.[原価]
      ,メニュー.[原価率]
      ,メニュー.[発注ﾘｰﾄﾞﾀｲﾑ]
      ,メニュー.[ABC区分]
      ,メニュー.[消費税区分]
      ,メニュー.[消費税率区分]
      ,メニュー.[終了日]
      ,メニュー.[予約日]
      ,メニュー.[新予約日]
      ,メニュー.[新ﾒﾆｭｰ部門CD]
      ,メニュー.[新ﾒﾆｭｰ名称]
      ,メニュー.[新売価]
      ,メニュー.[新原価]
      ,メニュー.[新原価率]
      ,メニュー.[新発注ﾘｰﾄﾞﾀｲﾑ]
      ,メニュー.[新ABC区分]
      ,メニュー.[新消費税区分]
      ,メニュー.[新消費税率区分]
      ,メニュー.[販売チャネルCD]
      ,メニュー.[包材代]
  FROM VM_ﾒﾆｭｰ_項目追加 AS メニュー
 WHERE メニュー.[企業CD] = :kigyoCode
   AND メニュー.[業態CD] = :gyotaiCode
   AND メニュー.[ﾒﾆｭｰCD] = :menuCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('gyotaiCode', $criteria['gyotaiCode']);
        $stmt->bindIntValue('menuCode', $criteria['menuCode']);

        //１行の全項目取得
        return $stmt->selectFirstRow();
    }

    /**
     * 指定メニューの分類選択区分取得処理
     *
     * @param int $menuCode     'メニューCD'
     * @return int 分類選択区分（
     *                          Key区分 = 0 のレコードが存在せず、Key区分 = 2 のレコードが存在する場合：2
     *                          上記以外の場合：0
     *                          ）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectMenuBunruiSettingByMenuCode(int $menuCode): int
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
  FROM [M_ﾒﾆｭｰ分類選択]
 WHERE [企業CD]  = :kigyoCode
   AND [ﾒﾆｭｰCD]  = :menuCode
   AND [Key区分] = 2
   AND NOT EXISTS
      (SELECT *
         FROM [M_ﾒﾆｭｰ分類選択]
        WHERE [企業CD]  = :kigyoCode
          AND [ﾒﾆｭｰCD]  = :menuCode
          AND [Key区分] = 0
      )
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('menuCode', $menuCode);

        if ($stmt->selectExistData()) {
            return 2;
        } else {
            return 0;
        }
    }

    /**
     * 指定メニューの分類情報取得処理
     *
     * @param int $menuBunruiKubun ﾒﾆｭｰ分類区分：0 or 2
     * @param int $menuCode        ﾒﾆｭｰCD
     * @param int $keyKubun        Key区分：分類設定区分
     * @param int $gyotaiCode      業態CD
     * @return array メニュー分類情報の配列
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectMenuCategoryByMenuCode(int $menuBunruiKubun,
                                                 int $menuCode,
                                                 int $keyKubun,
                                                 int $gyotaiCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT [M_ﾒﾆｭｰ分類].[ﾒﾆｭｰ分類CD]
      ,[M_ﾒﾆｭｰ分類].[ﾒﾆｭｰ分類名称]
  FROM [M_ﾒﾆｭｰ分類] WITH (NOLOCK)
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
        $stmt->bindIntValue('menuCode', $menuCode);
        $stmt->bindIntValue('keyKubun', $keyKubun);
        $stmt->bindIntValue('keyCode', $gyotaiCode);

        return $stmt->selectArrayData();
    }

    //endregion

    //region その他 編集画面表示用メソッド（[ﾒﾆｭｰCD]に紐づかない参照処理）

    /**
     * メニュー分類の取得処理
     *
     * @param int $menuBunruiKubun ﾒﾆｭｰ分類区分
     * @return array メニュー分類の連想配列
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectMenuCategoryList(int $menuBunruiKubun): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT [ﾒﾆｭｰ分類CD]
      ,[ﾒﾆｭｰ分類名称]
  FROM [M_ﾒﾆｭｰ分類] WITH (NOLOCK)
 WHERE [企業CD] = :kigyoCode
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
     * 指定メニューの存在チェック処理
     *
     * @param array $criteria 検索条件
     *                        [
     *                        'gyotaiCode' => '業態CD'
     *                        'menuCode'   => 'メニューCD'
     *                        ]
     * @return bool 対象のメニューが存在する場合：True
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistMenuMaster(array $criteria): bool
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
        $stmt->bindIntValue('gyotaiCode', $criteria['gyotaiCode']);
        $stmt->bindIntValue('menuCode', $criteria['menuCode']);

        return $stmt->selectExistData();
    }

    /**
     * M_ﾒﾆｭｰ マージ処理
     * @param array  $inputData      マージするデータ（画面からの入力値など）
     *                               [
     *                               'gyotaiCode'        => '業態CD'
     *                               'menuCode'          => 'メニューCD'
     *                               'menuCodeX'         => 'メニューCDX'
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
     * @return int                    マージ件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function mergeTenpoMenuMaster(array $inputData, string $updateDateTime): int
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
       ,:reservationDateOld AS 予約日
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
       ,:taxRateKubun       AS 消費税率区分
       ,:taxRateKubunNew    AS 新消費税率区分
       ) AS WORK
     ON WORK.[企業CD] = [M_ﾒﾆｭｰ].[企業CD]
    AND WORK.[業態CD] = [M_ﾒﾆｭｰ].[業態CD]
    AND WORK.[ﾒﾆｭｰCD] = [M_ﾒﾆｭｰ].[ﾒﾆｭｰCD]
   WHEN MATCHED THEN
 UPDATE
    SET [企業CD]         = WORK.[企業CD]
       ,[業態CD]         = WORK.[業態CD]
       ,[ﾒﾆｭｰCD]         = WORK.[ﾒﾆｭｰCD]
       ,[ﾒﾆｭｰCDX]        = WORK.[ﾒﾆｭｰCDX]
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
       ,NULL
       ,NULL
       ,NULL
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
        $stmt->bindIntValue('menuCode', $inputData['menuCode']);
        $stmt->bindIntValue('menuCodeX', $inputData['menuCodeX']);
        $stmt->bindIntValue('menuBumonOld', $inputData['menuBumonOld']);
        $stmt->bindStrValue('menuNameOld', $inputData['menuNameOld']);
        $stmt->bindIntValue('baikaOld', $inputData['baikaOld']);
        $stmt->bindIntValue('genkaOld', $inputData['genkaOld']);
        $stmt->bindDecValue('genkaRateOld', $inputData['genkaRateOld']);
        $stmt->bindIntValue('hacchuLeadTimeOld', $inputData['hacchuLeadTimeOld']);
        $stmt->bindDecValue('abcKubunOld', $inputData['abcKubunOld']);
        $stmt->bindIntValue('taxKubunOld', $inputData['taxKubunOld']);
        $stmt->bindStrValue('endDate', $inputData['endDate']);
        $stmt->bindStrValue('reserveDateOld', $inputData['reserveDateOld']);
        $stmt->bindStrValue('reserveDateNew', $inputData['reserveDateNew']);
        $stmt->bindIntValue('menuBumonNew', $inputData['menuBumonNew']);
        $stmt->bindStrValue('menuNameNew', $inputData['menuNameNew']);
        $stmt->bindIntValue('baikaNew', $inputData['baikaNew']);
        $stmt->bindIntValue('genkaNew', $inputData['genkaNew']);
        $stmt->bindDecValue('genkaRateNew', $inputData['genkaRateNew']);
        $stmt->bindIntValue('hacchuLeadTimeNew', $inputData['hacchuLeadTimeNew']);
        $stmt->bindDecValue('abcKubunNew', $inputData['abcKubunNew']);
        $stmt->bindIntValue('taxKubunNew', $inputData['taxKubunNew']);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindIntValue('taxRateKubunOld', $inputData['taxRateKubunOld']);
        $stmt->bindIntValue('taxRateKubunNew', $inputData['taxRateKubunNew']);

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
     * @return int                    マージ件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function mergeTenpoMenuSalesChannelMaster(array $inputData, string $updateDateTime): int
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
    SET [企業CD]         = WORK.[企業CD]
       ,[業態CD]         = WORK.[業態CD]
       ,[ﾒﾆｭｰCD]         = WORK.[ﾒﾆｭｰCD]
       ,[販売チャネルCD] = WORK.[販売チャネルCD]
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
        $stmt->bindIntValue('menuCode', $inputData['menuCode']);
        $stmt->bindIntValue('saleChannel', $inputData['saleChannel']);
        $stmt->bindIntValue('packingMaterialFee', $inputData['packingMaterialFee']);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);

        return $stmt->executeSql();
    }

    /**
     * @param string $gyotaiCode
     * @param string $menuCode
     * @param int    $menuBunruiKubun
     * @param int    $keyKubun
     * @param array  $menuCategoryCodeList
     * @param string $updateDateTime
     * @return void
     * @throws AspitDatabaseException
     */
    public function mergeMenuCategorySelectionMaster(string $gyotaiCode, string $menuCode, int $menuBunruiKubun, int $keyKubun, array $menuCategoryCodeList, string $updateDateTime)
    {
        //事前削除
        $this->deleteMenuCategorySelectionMaster($gyotaiCode, $menuCode, $menuBunruiKubun);

        //登録処理
        $this->insertMenuCategorySelectionMaster($gyotaiCode, $menuCode, $menuBunruiKubun, $keyKubun, $menuCategoryCodeList, $updateDateTime);
    }

    /**
     * M_ﾒﾆｭｰ分類選択登録処理
     *
     * @param string $gyotaiCode           業態CD
     * @param string $menuCode             メニューCD
     * @param int    $menuBunruiKubun      メニュー分類1 or メニュー分類2
     * @param int    $keyKubun             0（業態） or 2（共通） 'Key区分：分類設定区分'
     * @param array  $menuCategoryCodeList メニュー分類CDの配列
     * @param string $updateDateTime       更新日時（'yyyy/MM/dd HH:mm:ss'）
     * @throws AspitDatabaseException
     */
    private function insertMenuCategorySelectionMaster(string $gyotaiCode, string $menuCode, int $menuBunruiKubun, int $keyKubun, array $menuCategoryCodeList, string $updateDateTime)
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
           ,:menuCategory
           ,:keyKubun
           ,:keyCode
           ,:menuCode
           ,:userId
           ,:createDateTime
           )
SQL;

        foreach ($menuCategoryCodeList as $menuCategoryCode) {
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
            $stmt->bindIntValue('menuBunruiKubun', $menuBunruiKubun);
            $stmt->bindIntValue('menuCategory', $menuCategoryCode);
            $stmt->bindIntValue('keyKubun', $keyKubun);
            $stmt->bindIntValue('keyCode', $gyotaiCode);
            $stmt->bindIntValue('menuCode', $menuCode);
            $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
            $stmt->bindStrValue('createDateTime', $updateDateTime);

            $stmt->executeSql();
        }
    }

    //endregion

    //region メニュー削除用メソッド

    /**
     * 指定メニューのレシピ存在チェック処理
     *
     * @param array $criteria 検索条件
     *                        [
     *                        'gyotaiCode' => '業態CD'
     *                        'menuCode'   => 'メニューCD'
     *                        ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistTenpoRecipeMasterByMenu(array $criteria): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT TOP 1 *
  FROM [M_ﾚｼﾋﾟ] WITH (NOLOCK)
 WHERE [企業CD]   = :kigyoCode
   AND [業態CD]   = :gyotaiCode
   AND [ﾒﾆｭｰCD]   = :menuCode
   AND [ﾒﾆｭｰ区分] = 0
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('gyotaiCode', $criteria['gyotaiCode']);
        $stmt->bindIntValue('menuCode', $criteria['menuCode']);

        //１行の全項目取得
        return $stmt->selectExistData();
    }

    /**
     * 指定メニューの調理工程表存在チェック処理
     *
     * @param array $criteria 検索条件
     *                        [
     *                        'gyotaiCode' => '業態CD'
     *                        'menuCode'   => 'メニューCD'
     *                        ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistCookingProcessCartByMenu(array $criteria): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT TOP 1 *
  FROM [C_調理工程表] WITH (NOLOCK)
 WHERE [企業CD]   = :kigyoCode
   AND [業態CD]   = :gyotaiCode
   AND [ﾒﾆｭｰCD]   = :menuCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('gyotaiCode', $criteria['gyotaiCode']);
        $stmt->bindIntValue('menuCode', $criteria['menuCode']);

        //１行の全項目取得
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
     * @throws AspitException DBエラー発生時
     */
    public function selectExistProductionPlanningByMenu(array $criteria): bool
    {
        //SQL構築
        $sql = <<<SQL
 SELECT TOP 1 *
   FROM C_日別生産計画F WITH(NOLOCK)
  INNER JOIN M_店舗 WITH(NOLOCK)
          ON M_店舗.企業CD = C_日別生産計画F.企業CD
         AND M_店舗.店舗CD = C_日別生産計画F.店舗CD
         AND M_店舗.業態CD = :gyotaiCode_1
  WHERE C_日別生産計画F.企業CD = :kigyoCode
    AND C_日別生産計画F.ﾒﾆｭｰCD = :menuCode
    AND NOT EXISTS (
        SELECT *
          FROM M_店舗ﾒﾆｭｰ WITH(NOLOCK)
         WHERE M_店舗ﾒﾆｭｰ.企業CD = C_日別生産計画F.企業CD
           AND M_店舗ﾒﾆｭｰ.店舗CD = C_日別生産計画F.店舗CD
           AND EXISTS (
               SELECT *
                 FROM M_店舗 WITH(NOLOCK)
                WHERE M_店舗.企業CD = M_店舗ﾒﾆｭｰ.企業CD
                  AND M_店舗.店舗CD = M_店舗ﾒﾆｭｰ.店舗CD
                  AND M_店舗.業態CD = :gyotaiCode_2
                      )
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
        $stmt->bindIntValue('gyotaiCode_1', $criteria['gyotaiCode']);
        $stmt->bindIntValue('gyotaiCode_2', $criteria['gyotaiCode']);
        $stmt->bindIntValue('menuCode', $criteria['menuCode']);
        $this->bindSelectedTenpoValue($stmt, $criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix_01');

        //１行の全項目取得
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
     * @throws AspitException DBエラー発生時
     */
    public function selectExistActualProductionByMenu(array $criteria): bool
    {
        //SQL構築
        $sql = <<<SQL
 SELECT TOP 1 *
   FROM C_日別生産実績F WITH(NOLOCK)
  INNER JOIN M_店舗 WITH(NOLOCK)
          ON M_店舗.企業CD = C_日別生産実績F.企業CD
         AND M_店舗.店舗CD = C_日別生産実績F.店舗CD
         AND M_店舗.業態CD = :gyotaiCode_1
  WHERE C_日別生産実績F.企業CD = :kigyoCode
    AND C_日別生産実績F.ﾒﾆｭｰCD = :menuCode
    AND NOT EXISTS (
        SELECT *
          FROM M_店舗ﾒﾆｭｰ WITH(NOLOCK)
         WHERE M_店舗ﾒﾆｭｰ.企業CD = C_日別生産実績F.企業CD
           AND M_店舗ﾒﾆｭｰ.店舗CD = C_日別生産実績F.店舗CD
           AND EXISTS (
               SELECT *
                 FROM M_店舗 WITH(NOLOCK)
                WHERE M_店舗.企業CD = M_店舗ﾒﾆｭｰ.企業CD
                  AND M_店舗.店舗CD = M_店舗ﾒﾆｭｰ.店舗CD
                  AND M_店舗.業態CD = :gyotaiCode_2
                      )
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
        $stmt->bindIntValue('gyotaiCode_1', $criteria['gyotaiCode']);
        $stmt->bindIntValue('gyotaiCode_2', $criteria['gyotaiCode']);
        $stmt->bindIntValue('menuCode', $criteria['menuCode']);
        $this->bindSelectedTenpoValue($stmt, $criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix_01');

        //１行の全項目取得
        return $stmt->selectExistData();
    }

    /**
     * M_ﾒﾆｭｰ分類選択から対象データ削除処理
     *
     * @param string $gyotaiCode 業態CD
     * @param string $menuCode   メニューCD
     * @param int    $keyKubun   Key区分：分類設定区分
     * @throws AspitDatabaseException
     */
    public function deleteMenuCategorySelectionMaster(string $gyotaiCode, string $menuCode, int $keyKubun)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [M_ﾒﾆｭｰ分類選択]
      WHERE [企業CD]  = :kigyoCode
        AND [ﾒﾆｭｰCD]  = :menuCode
        AND [Key区分] = :keyKubun
        AND [KeyCD] = :keyCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('menuCode', $menuCode);
        $stmt->bindIntValue('keyKubun', $keyKubun);
        $stmt->bindIntValue('keyCode', $gyotaiCode);

        $stmt->executeSql();
    }

    //endregion


    //region index等での利用を想定したサンプルメソッド群

    /**
     * 店舗リストの存在チェック処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistTenpoList(array $criteria): bool
    {
        //TODO: このサンプルのようにＤＡＯから他のＤＡＯのメソッドを呼んでもよい。
        $dao = new SelectboxTenpoDao($this->info);
        return $dao->selectExistList($criteria);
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
 FORMAT(GETDATE(), 'yyyy/MM/dd HH:mm:ss.fff') AS currentDateTime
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
        $sql = <<<SQL
DELETE FROM [WZ_PHPプロトタイプ用]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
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
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        return $stmt->executeSql();
    }

    /**
     * ワークテーブルの行番号更新処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     * TODO: 並び替えを動的に変更する場合、このメソッドに引数を増やして対応することを想定
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkRowNumber(string $createDateTime)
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

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        $stmt->executeSql();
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
    public function updateRecord(array $requestData, string $updateDateTime): int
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
    public function insertRecord(array $requestData, string $updateDateTime): int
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
        return $stmt->executeSql();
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

    //region kickExePreviewメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_プレビューログF]・[L_プレビュー検索条件F] への登録処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @param array  $settingList    設定リスト
     * @param string $programId      プログラムID
     * @return string [L_プレビューログF].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertPreviewLogTables(string $createDateTime, array $requestData, array $settingList, string $programId): string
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


        $dao = new LPreviewLogDao($this->info);
        $shoriId = $dao->insertPreviewLog($createDateTime, $programId, '');
        $dao->insertPreviewCriteria($shoriId, $createDateTime, $criteriaList);
        return $shoriId;
    }

    /**
     * [L_プレビューログF]と[L_プレビュー検索条件F] の削除処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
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

    /**
     * [M_ユーザ別画面別帳票表示設定]のレコード取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @return array [出力形式(ページ番号), 出力形式(出力日付), 出力形式(出力時間)]
     * @throws AspitDatabaseException
     */
    public function selectConfigurePdfData(): array
    {
        $dao = new ConfigurePdfDao($this->info);
        $result = $dao->selectData($this->getAspitSession()->workComCode(), $this->getAspitSession()->logonUserId(), $this->programId);
        return [$result['formatPage'], $result['formatDate'], $result['formatTime']];
    }
    //endregion

    //region waitPreviewメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_プレビューログF].[処理ｽﾃｰﾀｽ] の取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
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
     * TODO: 使用しない場合サンプルメソッドは削除すること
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
    public function selectDownloadStatus(string $shoriId): string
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
    public function updateDownloadLogStatus_ProcessingToFailed(string $shoriId): int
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
    public function selectUploadLogStatus(string $shoriId): string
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
    public function updateUploadLogStatus_ProcessingToFailed(string $shoriId): int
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
        $sql = str_replace('TOP 100', "TOP $limitCount", $sql);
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
     * [L_プレビューログF] の取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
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
     * TODO: 使用しない場合サンプルメソッドは削除すること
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
}
