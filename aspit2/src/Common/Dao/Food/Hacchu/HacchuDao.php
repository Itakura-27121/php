<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Dao\Food\Hacchu;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\Hacchu\DeliveryType;
use App\Common\Enum\RecompileOption;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Exception\AspitRecordLimitOverException;
use App\Common\Item\AspitItem;
use App\Common\Item\Food\Hacchu\DeliveryPatternCriteria;
use App\Common\Item\Food\Hacchu\DeliveryPatternData;
use App\Common\Item\Food\Hacchu\DeliveryPatternDataInterface;
use App\Common\Item\Food\Hacchu\DeliveryPossibleData;
use App\Common\Item\Food\Hacchu\DeliverySetting;
use App\Common\Item\Food\Hacchu\HacchuShimeTimeCriteria;
use App\Common\Item\Food\Hacchu\ShokuzaiCriteria;
use App\Common\Item\Food\Hacchu\SpecialSettingData;
use App\Common\Utility\DateTimeUtility;
use DateTimeImmutable;

/**
 * 発注系機能共通用のDAOクラス。
 *
 * 主にASPのvbs_order_cpt.aspからI/Fを変更して移植。
 *
 * @category DataAccessObject
 * @version  Rev 18.1.23  No.17_086 発注支援機能改修(s-822) 新規作成 by 吉村
 * @version  Rev 18.4.23  No.18_011  棚卸数の原価への反映と食材管理マスタの改修(s-833) selectDefaultHacchuSetting()をThf460Daoから移動 by 吉村
 * @version  Rev 18.5.28  No.18_027 【ウオクニ】小分け可否設定、発注入力画面のPHP対応(s-845、s-857) ASPから必要処理を移植 by 鈴木
 * @version  Rev 21.9.6   No.253 接続APサーバー切替り対応_ASP発注入力（s-1112） by 鈴木
 */
class HacchuDao extends BaseAspitFoodDao
{
    //region 定数
    /** 中分類名を示す、MNT_発注表示項目.項目IDのリスト  */
    private const ID_LIST_OF_CHU_BUNRUI = [25, 75];
    /** 発注単位名称を示す、MNT_発注表示項目.項目IDのリスト  */
    private const ID_LIST_OF_HACCHU_UNIT = [12, 63];
    /** 単価単位名称を示す、MNT_発注表示項目.項目IDのリスト  */
    private const ID_LIST_OF_TANKA_UNIT = [27, 66];
    //endregion

    //region 内部ロジック用のフィールド
    /** @var string 企業CD */
    private $kigyoCode;
    /** @var string 発注日切替時間 */
    private $switchTime = '';
    /** @var string DBシステム日時 */
    private $currentDateTime = '';
    /** @var array 祝祭日キャッシュ['Y(年)' => [(年月日の配列)]] */
    private $listOfPublicHoliday = [];
    /** @var array 店休日キャッシュ['T(店舗CD)-'Y(年)' => [(年月日の配列)]] */
    private $listOfTenpoHoliday = [];
    //endregion

    /**
     * コンストラクタ。
     *
     * @param AspitItem $info Aspit基盤情報。
     */
    public function __construct(AspitItem $info)
    {
        parent::__construct($info);
        $this->kigyoCode = $this->getAspitSession()->workComCode();
    }

    /**
     * （内部用部品）発注日切替時間とDBシステム日時を取得し、キャッシュする。
     *
     * 取得済みの場合、再取得は行わない。
     * ただし、DAOのインスタンスが別なら再取得するため、キャッシュのクリアは実装しない。
     *
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectSwitchTimeAndCurrentDateTime()
    {
        if ($this->switchTime && $this->currentDateTime) {
            //取得済
            return;
        }
        //SQL構築
        $sql = <<<SQL
SELECT
 [M_ｺﾝﾄﾛｰﾙ].[発注日切替時間] AS switchTime
,REPLACE(CONVERT(VARCHAR, GETDATE(), 121), '-', '/') AS currentDateTime
 FROM [M_ｺﾝﾄﾛｰﾙ] WITH(NOLOCK)
 WHERE [ID] = 1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //１行を[項目名 => 値]形式の１次元配列で読み込む
        try {
            $row = $stmt->selectFirstRow();
            $this->switchTime = $row['switchTime'];
            $this->currentDateTime = $row['currentDateTime'];
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }


    //region DBシステム日時の取得

    /**
     * DBシステム日時の取得処理。
     *
     * @return DateTimeImmutable 現在のDB日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDatabaseTime(): DateTimeImmutable
    {
        //発注日切替時間とDBシステム日時を取得
        $this->selectSwitchTimeAndCurrentDateTime();

        return new DateTimeImmutable($this->currentDateTime);
    }
    //endregion


    //region 発注想定日の取得
    /**
     * 発注日切替時間と比較し、発注想定日を返す処理。
     *
     * ※[M_ｺﾝﾄﾛｰﾙ].[発注日切替時間] と GETDATE() のキャッシュを利用する。
     *
     * @return string 発注想定日(yyyy/MM/dd)
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectHacchuSouteiDate(): string
    {
        //発注日切替時間とDBシステム日時を取得
        $this->selectSwitchTimeAndCurrentDateTime();

        if ($this->switchTime <= date_create($this->currentDateTime)->format('H:i')) {
            //発注日切替時間 ≦ DBシステム時刻 ・・・ DBシステム日時の日付
            return date_create($this->currentDateTime)->format(DateTimeUtility::DATE);
        } else {
            //発注日切替時間 ＞ DBシステム時刻 ・・・ DBシステム日時の前日の日付
            return date_create($this->currentDateTime)->modify('-1 day')->format(DateTimeUtility::DATE);
        }
    }
    //endregion


    //region 切替時刻加味の変換
    /**
     * 発注日切替時間と比較し、変換された日時を返す処理。
     *
     * ※[M_ｺﾝﾄﾛｰﾙ].[発注日切替時間] のキャッシュを利用する。
     *
     * @param string $dateTime 変換する日時(yyyy/MM/dd HH:mm:ss)
     * @return string 変換された日時（例：2018/01/22 26:43:12）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectConvertTimeBySwitchTime(string $dateTime): string
    {
        //発注日切替時間を取得
        $this->selectSwitchTimeAndCurrentDateTime();

        if ($this->switchTime >= date_create($dateTime)->format('H:i')) {
            //発注日切替時間 ≧ 指定時刻 ・・・ 日付を前日に、時間は+24hour
            return date_create($dateTime)->modify('-1 day')->format(DateTimeUtility::DATE) . ' ' . (date_create($dateTime)->format('H') + 24) . (date_create($dateTime)->format(':i:s') + 24);
        } else {
            //発注日切替時間 ＜ 指定時刻 ・・・ 変換なし
            return $dateTime;
        }
    }
    //endregion


    //region 通常発注方法データの取得
    /**
     * 通常発注方法データの取得処理。
     *
     * @param string $tenpoCode     店舗CD
     * @return array                通常発注方法データ
     *                              [
     *                              '店舗CD'               => '[M_店舗].[店舗CD]',
     *                              '店舗名称'             => '[M_店舗].[店舗名称]',
     *                              '既定部門CD'           => '通常発注方法の部門CD',
     *                              '部門別入力区分'       => '0:しない 1:する',
     *                              '既定発注分類種別'     => '0:ｵｰﾀﾞﾌﾞｯｸ 1:業態ｵｰﾀﾞﾌﾞｯｸ',
     *                              '既定発注分類'         => '発注分類セレクトのvalue値の形式',
     *                              '既定前週実績表示区分' => '1:前週発注実績を発注数量入力テキストに自動表示する',
     *                              '既定自動表示区分'     => '1:発注(週間発注)入力画面で、明細(入力情報)データを自動表示する',
     *                              '既定表示順'           => '[MNT_発注入力表示順].[表示順CD]',
     *                              '発注分類表示区分'     => '1:発注分類',
     *                              '仕入先表示区分'       => '1:仕入先',
     *                              '配送ﾊﾟﾀｰﾝ表示区分'    => '1:配送パターン',
     *                              '食材大分類表示区分'   => '1:食材大分類',
     *                              '食材中分類表示区分'   => '1:食材中分類',
     *                              '食材コード表示区分'   => '1:食材コード',
     *                              '食材名称表示区分'     => '1:食材名称',
     *                              ]
     * @throws AspitNoRecordException 取得データなしの場合
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDefaultHacchuSetting(string $tenpoCode): array
    {
        //SQL構築
        //・既定発注分類は発注分類セレクトのvalue値の形式にする
        //・既定前週実績表示区分～食材名称表示区分は、発注基本設定で『発注条件設定画面での以下項目の設定変更を許可する』になっているかどうかを参照
        //・[設定ﾕｰｻﾞID]=''は古いデータに存在
        $sql = <<<SQL
SELECT TOP 1
      [M_店舗].[店舗CD]
    , [M_店舗].[店舗名称]
    , ISNULL([H_発注方法管理F].[規定部門CD], 0) AS 既定部門CD
    , ISNULL([H_発注方法管理F].[部門別入力区分], 0) AS 部門別入力区分
    , ISNULL([H_発注方法管理F].[既定発注分類種別], 0) AS 既定発注分類種別
    , CASE WHEN [H_発注方法管理F].[規定発注分類] IS NULL
      THEN ''
      ELSE
        CASE [H_発注方法管理F].[規定発注分類]
        WHEN 0 THEN '0'
        WHEN 99998 THEN '0999998'
        WHEN 99999 THEN '0999999'
        ELSE 
          CASE ISNULL([H_発注方法管理F].[既定発注分類種別], 0)
          WHEN 0 THEN '0' + CONVERT(VARCHAR, ISNULL(CASE WHEN [M_発注分類制御_店舗].[OB制御区分] = 2 THEN 9 ELSE [M_発注分類制御_店舗].[OB制御区分] END, 0))
          WHEN 1 THEN '19'
          END + RIGHT('0000' + CONVERT(VARCHAR, [H_発注方法管理F].[規定発注分類]),5)
        END
      END AS 既定発注分類
    , CASE WHEN [M_発注ｺﾝﾄﾛｰﾙ].[店舗設定許可] = 0
      THEN [M_発注ｺﾝﾄﾛｰﾙ].[前週実績表示]
      ELSE ISNULL([H_発注方法管理F].[規定発注区分], 0)
      END AS 既定前週実績表示区分
    , CASE WHEN [M_発注ｺﾝﾄﾛｰﾙ].[店舗設定許可] = 0
      THEN [M_発注ｺﾝﾄﾛｰﾙ].[明細自動表示]
      ELSE ISNULL([H_発注方法管理F].[初期表示], 0)
      END AS 既定自動表示区分
    , ISNULL([H_発注方法管理F].[既定表示順], 0) AS 既定表示順
    , CASE WHEN [M_発注ｺﾝﾄﾛｰﾙ].[店舗設定許可] = 0
      THEN [M_発注ｺﾝﾄﾛｰﾙ].[表示検索項目_発注分類]
      ELSE ISNULL([H_発注方法管理F].[表示検索項目_発注分類], 1)
      END AS 発注分類表示区分
    , CASE WHEN [M_発注ｺﾝﾄﾛｰﾙ].[店舗設定許可] = 0
      THEN [M_発注ｺﾝﾄﾛｰﾙ].[表示検索項目_仕入先]
      ELSE ISNULL([H_発注方法管理F].[表示検索項目_仕入先], 1)
      END AS 仕入先表示区分
    , CASE WHEN [M_発注ｺﾝﾄﾛｰﾙ].[店舗設定許可] = 0
      THEN [M_発注ｺﾝﾄﾛｰﾙ].[表示検索項目_配送ﾊﾟﾀｰﾝ]
      ELSE ISNULL([H_発注方法管理F].[表示検索項目_配送ﾊﾟﾀｰﾝ], 0)
      END AS 配送ﾊﾟﾀｰﾝ表示区分
    , CASE WHEN [M_発注ｺﾝﾄﾛｰﾙ].[店舗設定許可] = 0
      THEN [M_発注ｺﾝﾄﾛｰﾙ].[表示検索項目_食材大分類]
      ELSE ISNULL([H_発注方法管理F].[表示検索項目_食材大分類], 1)
      END AS 食材大分類表示区分
    , CASE WHEN [M_発注ｺﾝﾄﾛｰﾙ].[店舗設定許可] = 0
      THEN [M_発注ｺﾝﾄﾛｰﾙ].[表示検索項目_食材中分類]
      ELSE ISNULL([H_発注方法管理F].[表示検索項目_食材中分類], 0)
      END AS 食材中分類表示区分
    , CASE WHEN [M_発注ｺﾝﾄﾛｰﾙ].[店舗設定許可] = 0
      THEN [M_発注ｺﾝﾄﾛｰﾙ].[表示検索項目_食材ｺｰﾄﾞ]
      ELSE ISNULL([H_発注方法管理F].[表示検索項目_食材ｺｰﾄﾞ], 0)
      END AS 食材コード表示区分
    , CASE WHEN [M_発注ｺﾝﾄﾛｰﾙ].[店舗設定許可] = 0
      THEN [M_発注ｺﾝﾄﾛｰﾙ].[表示検索項目_食材名称]
      ELSE ISNULL([H_発注方法管理F].[表示検索項目_食材名称], 1)
      END AS 食材名称表示区分
 FROM [M_店舗] WITH(NOLOCK)
INNER JOIN [M_発注ｺﾝﾄﾛｰﾙ] WITH(NOLOCK)
   ON [M_発注ｺﾝﾄﾛｰﾙ].[企業CD] = [M_店舗].[企業CD]
 LEFT JOIN [H_発注方法管理F] WITH(NOLOCK)
   ON [H_発注方法管理F].[企業CD] = [M_店舗].[企業CD]
  AND [H_発注方法管理F].[店舗CD] = [M_店舗].[店舗CD]
  AND [H_発注方法管理F].[設定ﾕｰｻﾞID] IN ('', :userId)
 LEFT JOIN [M_発注分類制御_店舗] WITH(NOLOCK)
   ON [M_発注分類制御_店舗].[企業CD] = [M_店舗].[企業CD]
  AND [M_発注分類制御_店舗].[店舗CD] = [M_店舗].[店舗CD]
  AND [M_発注分類制御_店舗].[発注分類CD] = [H_発注方法管理F].[規定発注分類]
  AND [H_発注方法管理F].[既定発注分類種別] = 0
WHERE [M_店舗].[企業CD] = :kigyoCode
  AND [M_店舗].[店舗CD] = :tenpoCode
ORDER BY
 [H_発注方法管理F].[設定ﾕｰｻﾞID] DESC
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        //１行を[項目名 => 値]形式の１次元配列で読み込む
        return $stmt->selectFirstRow();
    }
    //endregion


    //region 表示順マスタデータの取得
    /**
     * 表示順マスタデータのリスト取得処理。
     *
     * @return array 表示順マスタデータの[表示順CD => 表示順名称]形式のリスト
     * @throws AspitNoRecordException 取得データなしの場合
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSortOrderList(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [表示順CD]
,[表示順名称]
 FROM [MNT_発注入力表示順] WITH(NOLOCK)
 WHERE [企業CD] IN (0, :kigyoCode)
 ORDER BY
 [企業CD] DESC
,[表示順CD]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        //key-value取得
        $list = $stmt->selectKeyValueData();
        if ($list) {
            return $list;
        } else {
            throw new AspitNoRecordException();
        }
    }
    //endregion


    //region 発注可能食材の取得処理
    /**
     * 指定条件を満たす発注可能食材の取得処理。
     *
     * ※注意：発注入力済み検索の場合、基準日～基準日+28日に[H_発注F]が存在する食材に絞り込まれるが、
     * これだけでは条件として足りないため、後続処理でさらに絞り込むこと。
     *
     * @param ShokuzaiCriteria $criteria       発注可能食材の抽出条件。
     * @param array[]          $choiceItemList 明細表示項目。['項目ID' => MNT_発注表示項目.項目ID]の配列。
     *                                         （※配列要素は項目IDのみ使用）
     * @param int              $limit          最大表示件数。
     * @return array[] 食材データ。2次元配列。要素のキーは以下の通り。
     *                                         ・'企業食材CD'
     *                                         ・'業者食材CD'
     *                                         ・'企業食材名称'
     *                                         ・'企業食材ｶﾅ名称'
     *                                         ・'規格'
     *                                         ・'入数'
     *                                         ・'発注単位'
     *                                         ・'単価単位'
     *                                         ・'発注単価'
     *                                         ・'単価'
     *                                         ・'仕入先CD'
     *                                         ・'配送部門CD'
     *                                         ・'仕入先名'
     *                                         ・'営業所CD'
     *                                         ・'大分類CD'
     *                                         ・'大分類名称'
     *                                         ・'科目CD'
     *                                         ・'中分類CD'
     *                                         ・'中分類名称'
     *                                         ・'発注分類CD'
     *                                         ・'優先順位'
     *                                         ・'食材表示指定色'
     *                                         ・'配送ﾊﾟﾀｰﾝCD'
     *                                         ・'配送ﾊﾟﾀｰﾝ名称'
     *                                         ・'開始日'
     *                                         ・'終了日'
     *                                         ・'半製品区分'
     *                                         ・'店舗単価適用ﾌﾗｸﾞ'
     *                                         ・'店舗売価'
     *                                         ・'本部売価'
     *                                         ・'新振替単価開始日'
     *                                         ・'振替単価適用区分'
     *                                         ・'振替単価'
     *                                         ・'新振替単価適用区分'
     *                                         ・'新振替単価'
     *                                         ・'新半製品開始日'
     *                                         ・'半製品原価'
     *                                         ・'新半製品原価'
     *                                         ・'発注量制限数'
     *                                         ・'週間発注量制限数'
     *                                         ・'小分け入力ﾌﾗｸﾞ'
     *                                         ・'小数発注ﾌﾗｸﾞ_ﾃｷｽﾄﾎﾞｯｸｽ'
     *                                         ・'小数発注ﾌﾗｸﾞ_部門集計'
     * @throws AspitNoRecordException        データ無し時
     * @throws AspitRecordLimitOverException 最大表示件数超過時
     * @throws AspitDatabaseException        DBエラー発生時
     */
    public function selectShokuzaiDataList(ShokuzaiCriteria $criteria, array $choiceItemList, int $limit = 10000): array
    {
        //・[M_発注ｺﾝﾄﾛｰﾙ]の情報を先行取得
        $hacchuControlList = $this->selectHacchuIsRestricted();

        //・[M_科目変換設定]の有無情報を先行取得
        $existsList = $this->selectRecordExistsListOfKamokuConvert($criteria->getBumonCode());


        //あとで一気にbindするために使う
        $parameterKeyList = [
            'kigyoCode'             => [],
            'tenpoCode'             => [],
            'bumonCode'             => [],
            'baseDate'              => [],
            'hacchuBunruiCode'      => [],
            'daiBunruiCode'         => [],
            'chuBunruiCode'         => [],
            'shiiresakiCode'        => [],
            'deliveryBumonCode'     => [],
            'deliveryPatternCode'   => [],
            'kigyoShokuzaiCodeFrom' => [],
            'kigyoShokuzaiCodeTo'   => [],
            'kigyoShokuzaiCodeLike' => [],
            'kigyoShokuzaiNameLike' => [],
        ];
        $kigyoShokuzaiCodeList = [];
        $limitPlus1 = $limit + 1;
        //SQL構築
        $sql = "SELECT TOP {$limitPlus1} 
                       TEMP_食材.企業食材CD
                     , CASE TEMP_食材.半製品区分 WHEN 0 THEN TEMP_食材.業者食材CD WHEN 1 THEN '' END AS 業者食材CD
                     , TEMP_食材.企業食材名称
                     , TEMP_食材.企業食材ｶﾅ名称
                     , ISNULL(TEMP_食材.規格, '') AS 規格
                     , CASE TEMP_食材.配送部門CD WHEN 0 THEN TEMP_食材.発注入数 ELSE TEMP_食材.本部入数 END AS 入数";
        //・発注単位
        if ($this->containsItem($choiceItemList, self::ID_LIST_OF_HACCHU_UNIT)) {
            $sql .= ", (SELECT M_単位.単位名称
                          FROM M_単位 WITH(NOLOCK)
                         WHERE M_単位.単位CD = (CASE TEMP_食材.配送部門CD WHEN 0 THEN TEMP_食材.発注単位 ELSE TEMP_食材.本部発注単位 END) 
                       ) AS 発注単位";
        } else {
            $sql .= ", '' AS 発注単位";
        }
        //・単価単位
        if ($this->containsItem($choiceItemList, self::ID_LIST_OF_TANKA_UNIT)) {
            $sql .= ", (SELECT M_単位.単位名称
                          FROM M_単位 WITH(NOLOCK)
                         WHERE M_単位.単位CD = (CASE TEMP_食材.配送部門CD WHEN 0 THEN TEMP_食材.単価単位 ELSE TEMP_食材.本部在庫単位 END)
                       ) AS 単価単位";
        } else {
            $sql .= ", '' AS 単価単位";
        }
        //・発注単価 （※単価 * 入数）
        $sql .= "    , ROUND(
                         ISNULL(
                           CASE TEMP_食材.半製品区分
                           WHEN 0
                           THEN
                             CASE TEMP_食材.配送部門CD
                             WHEN 0
                             THEN
                               (CASE TEMP_食材.店舗単価適用ﾌﾗｸﾞ WHEN 1 THEN TEMP_食材.店舗売価 ELSE TEMP_食材.本部売価 END)
                             ELSE
                               CASE WHEN :baseDate_01 < TEMP_食材.新振替単価開始日
                               THEN
                                 CASE TEMP_食材.振替単価適用区分
                                 WHEN 0
                                 THEN (CASE TEMP_食材.店舗単価適用ﾌﾗｸﾞ WHEN 1 THEN TEMP_食材.店舗売価 ELSE TEMP_食材.本部売価 END) * (1 + TEMP_食材.振替単価 * 0.01)
                                 WHEN 1
                                 THEN (CASE TEMP_食材.店舗単価適用ﾌﾗｸﾞ WHEN 1 THEN TEMP_食材.店舗売価 ELSE TEMP_食材.本部売価 END) + TEMP_食材.振替単価
                                 WHEN 2
                                 THEN TEMP_食材.振替単価
                                 END
                               ELSE
                                 CASE TEMP_食材.新振替単価適用区分
                                 WHEN 0
                                 THEN (CASE TEMP_食材.店舗単価適用ﾌﾗｸﾞ WHEN 1 THEN TEMP_食材.店舗売価 ELSE TEMP_食材.本部売価 END) * (1 + TEMP_食材.新振替単価 * 0.01)
                                 WHEN 1
                                 THEN (CASE TEMP_食材.店舗単価適用ﾌﾗｸﾞ WHEN 1 THEN TEMP_食材.店舗売価 ELSE TEMP_食材.本部売価 END) + TEMP_食材.新振替単価
                                 WHEN 2
                                 THEN TEMP_食材.新振替単価
                                 END
                               END
                             END
                           WHEN 1
                           THEN
                             CASE WHEN :baseDate_02 < TEMP_食材.新半製品開始日
                             THEN
                               CASE WHEN :baseDate_03 < TEMP_食材.新振替単価開始日
                               THEN
                                 CASE TEMP_食材.振替単価適用区分
                                 WHEN 0 THEN TEMP_食材.半製品原価 * (1 + TEMP_食材.振替単価 * 0.01)
                                 WHEN 1 THEN TEMP_食材.半製品原価 + TEMP_食材.振替単価
                                 WHEN 2 THEN TEMP_食材.振替単価
                                 END
                               ELSE
                                 CASE TEMP_食材.新振替単価適用区分
                                 WHEN 0 THEN TEMP_食材.半製品原価 * (1 + TEMP_食材.新振替単価 * 0.01)
                                 WHEN 1 THEN TEMP_食材.半製品原価 + TEMP_食材.新振替単価
                                 WHEN 2 THEN TEMP_食材.新振替単価
                                 END
                               END
                             ELSE
                               CASE WHEN :baseDate_04 < TEMP_食材.新振替単価開始日
                               THEN
                                 CASE TEMP_食材.振替単価適用区分
                                 WHEN 0 THEN TEMP_食材.新半製品原価 * (1 + TEMP_食材.振替単価 * 0.01)
                                 WHEN 1 THEN TEMP_食材.新半製品原価 + TEMP_食材.振替単価
                                 WHEN 2 THEN TEMP_食材.振替単価
                                 END
                               ELSE
                                 CASE TEMP_食材.新振替単価適用区分
                                 WHEN 0 THEN TEMP_食材.新半製品原価 * (1 + TEMP_食材.新振替単価 * 0.01)
                                 WHEN 1 THEN TEMP_食材.新半製品原価 + TEMP_食材.新振替単価
                                 WHEN 2 THEN TEMP_食材.新振替単価
                                 END
                               END
                             END
                           END
                         , 0)
                       , 2) * (CASE TEMP_食材.配送部門CD WHEN 0 THEN TEMP_食材.発注入数 ELSE TEMP_食材.本部入数 END) AS 発注単価";
        $parameterKeyList['baseDate'][] = 'baseDate_01';
        $parameterKeyList['baseDate'][] = 'baseDate_02';
        $parameterKeyList['baseDate'][] = 'baseDate_03';
        $parameterKeyList['baseDate'][] = 'baseDate_04';
        //・単価
        $sql .= "    , ROUND(
                         ISNULL(
                           CASE TEMP_食材.半製品区分
                           WHEN 0
                           THEN
                             CASE TEMP_食材.配送部門CD
                             WHEN 0
                             THEN
                               (CASE TEMP_食材.店舗単価適用ﾌﾗｸﾞ WHEN 1 THEN TEMP_食材.店舗売価 ELSE TEMP_食材.本部売価 END)
                             ELSE
                               CASE WHEN :baseDate_11 < TEMP_食材.新振替単価開始日
                               THEN
                                 CASE TEMP_食材.振替単価適用区分
                                 WHEN 0
                                 THEN (CASE TEMP_食材.店舗単価適用ﾌﾗｸﾞ WHEN 1 THEN TEMP_食材.店舗売価 ELSE TEMP_食材.本部売価 END) * (1 + TEMP_食材.振替単価 * 0.01)
                                 WHEN 1
                                 THEN (CASE TEMP_食材.店舗単価適用ﾌﾗｸﾞ WHEN 1 THEN TEMP_食材.店舗売価 ELSE TEMP_食材.本部売価 END) + TEMP_食材.振替単価
                                 WHEN 2 THEN TEMP_食材.振替単価
                                 END
                               ELSE
                                 CASE TEMP_食材.新振替単価適用区分
                                 WHEN 0
                                 THEN (CASE TEMP_食材.店舗単価適用ﾌﾗｸﾞ WHEN 1 THEN TEMP_食材.店舗売価 ELSE TEMP_食材.本部売価 END) * (1 + TEMP_食材.新振替単価 * 0.01)
                                 WHEN 1
                                 THEN (CASE TEMP_食材.店舗単価適用ﾌﾗｸﾞ WHEN 1 THEN TEMP_食材.店舗売価 ELSE TEMP_食材.本部売価 END) + TEMP_食材.新振替単価
                                 WHEN 2
                                 THEN TEMP_食材.新振替単価
                                 END
                               END
                             END
                           WHEN 1
                           THEN
                             CASE WHEN :baseDate_12 < TEMP_食材.新半製品開始日
                             THEN
                               CASE WHEN :baseDate_13 < TEMP_食材.新振替単価開始日
                               THEN
                                 CASE TEMP_食材.振替単価適用区分
                                 WHEN 0 THEN TEMP_食材.半製品原価 * (1 + TEMP_食材.振替単価 * 0.01)
                                 WHEN 1 THEN TEMP_食材.半製品原価 + TEMP_食材.振替単価
                                 WHEN 2 THEN TEMP_食材.振替単価
                                 END
                               ELSE
                                 CASE TEMP_食材.新振替単価適用区分
                                 WHEN 0 THEN TEMP_食材.半製品原価 * (1 + TEMP_食材.新振替単価 * 0.01)
                                 WHEN 1 THEN TEMP_食材.半製品原価 + TEMP_食材.新振替単価
                                 WHEN 2 THEN TEMP_食材.新振替単価
                                 END
                               END
                             ELSE
                               CASE WHEN :baseDate_14 < TEMP_食材.新振替単価開始日
                               THEN
                                 CASE TEMP_食材.振替単価適用区分
                                 WHEN 0 THEN TEMP_食材.新半製品原価 * (1 + TEMP_食材.振替単価 * 0.01)
                                 WHEN 1 THEN TEMP_食材.新半製品原価 + TEMP_食材.振替単価
                                 WHEN 2 THEN TEMP_食材.振替単価
                                 END
                               ELSE
                                 CASE TEMP_食材.新振替単価適用区分
                                 WHEN 0 THEN TEMP_食材.新半製品原価 * (1 + TEMP_食材.新振替単価 * 0.01)
                                 WHEN 1 THEN TEMP_食材.新半製品原価 + TEMP_食材.新振替単価
                                 WHEN 2 THEN TEMP_食材.新振替単価
                                 END
                               END
                             END
                           END
                         , 0)
                       , 2) AS 単価";
        $parameterKeyList['baseDate'][] = 'baseDate_11';
        $parameterKeyList['baseDate'][] = 'baseDate_12';
        $parameterKeyList['baseDate'][] = 'baseDate_13';
        $parameterKeyList['baseDate'][] = 'baseDate_14';
        $sql .= "    , ISNULL(CONVERT(VARCHAR, TEMP_食材.仕入先CD), '999999999') AS 仕入先CD
                     , CASE WHEN TEMP_食材.配送部門CD = :tenpoCode_01 THEN 0 ELSE TEMP_食材.配送部門CD END AS 配送部門CD
                     , ISNULL(M_仕入先.仕入先略称, '') AS 仕入先名
                     , TEMP_食材.配送部門名称 AS 配送部門名
                     , CASE WHEN TEMP_食材.配送部門CD = 0 THEN M_仕入先.仕入先略称 ELSE TEMP_食材.配送部門名称 END AS 仕入先配送部門名称
                     , ISNULL([M_仕入先営業所設定].[営業所CD], 0) AS 営業所CD
                     , TEMP_食材.大分類CD
                     , M_大分類.大分類名称";
        $parameterKeyList['tenpoCode'][] = 'tenpoCode_01';
        //・科目CD
        $sqlKamokuCode = "M_大分類.科目CD";
        if ($existsList['全店舗全中分類']) {
            $sqlKamokuCode = "ISNULL(M_科目変換設定_全店舗全中分類.変換後科目CD, $sqlKamokuCode)";
        }
        if ($existsList['全店舗指定中分類']) {
            $sqlKamokuCode = "ISNULL(M_科目変換設定_全店舗指定中分類.変換後科目CD, $sqlKamokuCode)";
        }
        if ($existsList['指定店舗全中分類']) {
            $sqlKamokuCode = "ISNULL(M_科目変換設定_指定店舗全中分類.変換後科目CD, $sqlKamokuCode)";
        }
        if ($existsList['指定店舗指定中分類']) {
            $sqlKamokuCode = "ISNULL(M_科目変換設定_指定店舗指定中分類.変換後科目CD, $sqlKamokuCode)";
        }
        $sql .= "    , $sqlKamokuCode AS 科目CD
                     , TEMP_食材.中分類CD";
        if ($this->containsItem($choiceItemList, self::ID_LIST_OF_CHU_BUNRUI)) {
            $sql .= ", M_中分類.中分類名称";
        } else {
            $sql .= ", '' AS 中分類名称";
        }
        if ($criteria->getHacchuBunruiCode() === '0' || $criteria->getHacchuBunruiCode() === '99998' || $criteria->getHacchuBunruiCode() === '99999') {
            $sql .= ", 0 AS 発注分類CD
                     , 0 AS 優先順位
                     , '' AS 食材表示指定色";
        } else {
            $sql .= ", オーダーブック.発注分類CD
                     , ISNULL(オーダーブック.優先順位, 0) AS 優先順位
                     , ISNULL(MNT_OB色設定.色ｺｰﾄﾞ, '') AS 食材表示指定色";
        }
        $sql .= "    , TEMP_食材.配送ﾊﾟﾀｰﾝCD
                     , TEMP_食材.配送ﾊﾟﾀｰﾝ名称
                     , CASE WHEN TEMP_食材.開始日 < TEMP_食材.取扱開始日
                       THEN TEMP_食材.取扱開始日
                       ELSE TEMP_食材.開始日
                       END AS 開始日
                     , CASE WHEN TEMP_食材.終了日 <= TEMP_食材.取扱終了日 OR IsDate(TEMP_食材.取扱終了日) = 0 OR TEMP_食材.取扱終了日 > '2099/12/31'
                       THEN TEMP_食材.終了日
                       ELSE CONVERT(VARCHAR, DateAdd(Day, 1, TEMP_食材.取扱終了日),111)
                       END AS 終了日
                     , TEMP_食材.半製品区分
                     , TEMP_食材.店舗単価適用ﾌﾗｸﾞ
                     , ISNULL(TEMP_食材.店舗売価, 0) AS 店舗売価
                     , ISNULL(TEMP_食材.本部売価, 0) AS 本部売価
                     , ISNULL(TEMP_食材.新振替単価開始日, '9999/99/99') AS 新振替単価開始日
                     , TEMP_食材.振替単価適用区分
                     , TEMP_食材.振替単価
                     , TEMP_食材.新振替単価適用区分
                     , TEMP_食材.新振替単価
                     , ISNULL(TEMP_食材.新半製品開始日, '9999/99/99') AS 新半製品開始日
                     , TEMP_食材.半製品原価
                     , ISNULL(TEMP_食材.新半製品原価, 0) AS 新半製品原価
                     , TEMP_食材.発注量制限数
                     , TEMP_食材.週間発注量制限数";
        //・小分け入力ﾌﾗｸﾞ
        if ($hacchuControlList['小分け入力利用区分'] === '0') {
            $sql .= ", 0 AS 小分け入力ﾌﾗｸﾞ";
        } elseif ($hacchuControlList['小分け入力利用区分'] === '1') {
            $sql .= ", TEMP_食材.小分け対象ﾌﾗｸﾞ AS 小分け入力ﾌﾗｸﾞ";
        } else {
            $sql .= ", 1 AS 小分け入力ﾌﾗｸﾞ";
        }
        //・小数発注ﾌﾗｸﾞ_ﾃｷｽﾄﾎﾞｯｸｽ
        if ($hacchuControlList['小数発注区分_項目単位'] === '0') {
            $sql .= ", 0 AS 小数発注ﾌﾗｸﾞ_ﾃｷｽﾄﾎﾞｯｸｽ";
        } elseif ($hacchuControlList['小数発注区分_項目単位'] === '1') {
            $sql .= ", CASE TEMP_食材.半製品区分 WHEN 0 THEN TEMP_食材.小数発注 WHEN 1 THEN 1 END AS 小数発注ﾌﾗｸﾞ_ﾃｷｽﾄﾎﾞｯｸｽ";
        } else {
            $sql .= ", 1 AS 小数発注ﾌﾗｸﾞ_ﾃｷｽﾄﾎﾞｯｸｽ";
        }
        //・小数発注ﾌﾗｸﾞ_部門集計
        if ($hacchuControlList['小数発注区分_部門集計単位'] === '0') {
            $sql .= ", 0 AS 小数発注ﾌﾗｸﾞ_部門集計";
        } elseif ($hacchuControlList['小数発注区分_部門集計単位'] === '1') {
            $sql .= ", CASE TEMP_食材.半製品区分 WHEN 0 THEN TEMP_食材.小数発注 WHEN 1 THEN 1 END AS 小数発注ﾌﾗｸﾞ_部門集計";
        } else {
            $sql .= ", 1 AS 小数発注ﾌﾗｸﾞ_部門集計";
        }
        //-------------------------------//
        // FROM句
        // ・「TEMP_食材」サブクエリ
        // ・「オーダーブック」
        // ・「MNT_OB色設定」
        // ・「M_仕入先」
        // ・「M_大分類」
        // ・「M_中分類」
        // ・[M_科目変換設定] AS 「M_科目変換設定_全店舗全中分類」
        // ・[M_科目変換設定] AS 「M_科目変換設定_全店舗指定中分類」
        // ・[M_科目変換設定] AS 「M_科目変換設定_指定店舗全中分類」
        // ・[M_科目変換設定] AS 「M_科目変換設定_指定店舗指定中分類」
        //-------------------------------//
        $tenpoUsableShokuzaiSubQuery = $this->getTenpoUsableShokuzaiSubQuery($this->kigyoCode, $criteria->getTenpoCode(), [
            'kigyo'                => true,
            'shiiresaki'           => true,
            'deliveryPatten'       => true,
            'baika'                => true,
            'hacchuAmountLimit'    => true,
            'disableAddedDelivery' => $criteria->isDisableAddedDelivery(),
        ]);
        $sql .= "  FROM ( $tenpoUsableShokuzaiSubQuery ) AS TEMP_食材";
        if ($criteria->getHacchuBunruiCode() === '0' || $criteria->getHacchuBunruiCode() === '99998' || $criteria->getHacchuBunruiCode() === '99999') {
            //発注分類(選択無し)
        } else {
            switch ($criteria->getTenGyoKubunOfHacchuBunrui()) {
                case ShokuzaiCriteria::HACCHU_BUNRUI_TENPO:
                    //発注分類(店舗発注分類)
                    $sql .= " INNER JOIN M_ｵｰﾀﾞﾌﾞｯｸ AS オーダーブック WITH (NOLOCK)
                                 ON オーダーブック.企業CD = TEMP_食材.企業CD
                                AND オーダーブック.店舗CD = TEMP_食材.店舗CD
                                AND オーダーブック.食材CD = TEMP_食材.企業食材CD
                                AND オーダーブック.発注分類CD = :hacchuBunruiCode_01";
                    break;
                case ShokuzaiCriteria::HACCHU_BUNRUI_GYOTAI:
                    //発注分類(業態発注分類)
                    $sql .= " INNER JOIN M_業態ｵｰﾀﾞﾌﾞｯｸ AS オーダーブック
                                 ON オーダーブック.企業CD = TEMP_食材.企業CD
                                AND オーダーブック.業態CD = TEMP_食材.業態CD
                                AND オーダーブック.食材CD = TEMP_食材.企業食材CD
                                AND オーダーブック.発注分類CD = :hacchuBunruiCode_01";
                    break;
            }
            $parameterKeyList['hacchuBunruiCode'][] = 'hacchuBunruiCode_01';
            $sql .= "  LEFT JOIN MNT_OB色設定 WITH (NOLOCK)
                         ON MNT_OB色設定.色ID = オーダーブック.表示色";
        }
        //・仕入先名用（※項目ID指定に依らず、エラー時も必要） ＆ 営業所CD用 ＆ 大分類名称用
        $sql .= "      LEFT JOIN M_仕入先 WITH (NOLOCK)
                         ON M_仕入先.仕入先CD = TEMP_食材.仕入先CD
                       LEFT JOIN M_仕入先営業所設定 WITH(NOLOCK)
                         ON M_仕入先営業所設定.企業CD = TEMP_食材.企業CD
                        AND M_仕入先営業所設定.仕入先CD = TEMP_食材.仕入先CD
                        AND M_仕入先営業所設定.店舗CD = TEMP_食材.店舗CD
                       LEFT JOIN M_大分類 WITH (NOLOCK)
                         ON M_大分類.企業CD = TEMP_食材.企業CD
                        AND M_大分類.大分類CD = TEMP_食材.大分類CD";
        if ($this->containsItem($choiceItemList, self::ID_LIST_OF_CHU_BUNRUI)) {
            //・中分類名称
            $sql .= "  LEFT JOIN M_中分類 WITH (NOLOCK)
                         ON M_中分類.企業CD = TEMP_食材.企業CD
                        AND M_中分類.大分類CD = TEMP_食材.大分類CD
                        AND M_中分類.中分類CD = TEMP_食材.中分類CD";
        }

        //・[M_科目変換設定]関連テーブル
        if ($existsList['全店舗全中分類']) {
            $sql .= "  LEFT JOIN
                       (
                           SELECT * FROM M_科目変換設定 WITH(NOLOCK)
                            WHERE 部門CD = :bumonCode_00
                              AND 店舗CD = 0
                              AND 中分類CD = 0
                       ) AS M_科目変換設定_全店舗全中分類
                         ON TEMP_食材.企業CD = M_科目変換設定_全店舗全中分類.企業CD
                        AND TEMP_食材.大分類CD = M_科目変換設定_全店舗全中分類.大分類CD";
            $parameterKeyList['bumonCode'][] = 'bumonCode_00';
        }
        if ($existsList['全店舗指定中分類']) {
            $sql .= "  LEFT JOIN
                       (
                           SELECT * FROM M_科目変換設定 WITH(NOLOCK)
                            WHERE 部門CD = :bumonCode_01
                              AND 店舗CD = 0
                       ) AS M_科目変換設定_全店舗指定中分類
                         ON TEMP_食材.企業CD = M_科目変換設定_全店舗指定中分類.企業CD
                        AND TEMP_食材.大分類CD = M_科目変換設定_全店舗指定中分類.大分類CD
                        AND TEMP_食材.中分類CD = M_科目変換設定_全店舗指定中分類.中分類CD";
            $parameterKeyList['bumonCode'][] = 'bumonCode_01';
        }
        if ($existsList['指定店舗全中分類']) {
            $sql .= "  LEFT JOIN
                       (
                           SELECT * FROM M_科目変換設定 WITH(NOLOCK)
                            WHERE 部門CD = :bumonCode_10
                              AND 中分類CD = 0
                       ) AS M_科目変換設定_指定店舗全中分類
                         ON TEMP_食材.企業CD = M_科目変換設定_指定店舗全中分類.企業CD
                        AND TEMP_食材.大分類CD = M_科目変換設定_指定店舗全中分類.大分類CD
                        AND TEMP_食材.店舗CD = M_科目変換設定_指定店舗全中分類.店舗CD";
            $parameterKeyList['bumonCode'][] = 'bumonCode_10';
        }
        if ($existsList['指定店舗指定中分類']) {
            $sql .= "  LEFT JOIN
                       (
                           SELECT * FROM M_科目変換設定 WITH(NOLOCK)
                            WHERE 部門CD = :bumonCode_11
                       ) AS M_科目変換設定_指定店舗指定中分類
                         ON TEMP_食材.企業CD = M_科目変換設定_指定店舗指定中分類.企業CD
                        AND TEMP_食材.大分類CD = M_科目変換設定_指定店舗指定中分類.大分類CD
                        AND TEMP_食材.店舗CD = M_科目変換設定_指定店舗指定中分類.店舗CD
                        AND TEMP_食材.中分類CD = M_科目変換設定_指定店舗指定中分類.中分類CD";
            $parameterKeyList['bumonCode'][] = 'bumonCode_11';

        }
        //-------------------------------//
        // WHERE句
        // ※1：[M_大分類]が削除された場合、締処理時に科目CDが取得できなくなるので[M_大分類]が存在する食材のみ取得する
        // ※2：週間発注入力(thf110)にて、取扱開始日と新単価開始日が同じ食材を検索した際に[WH_週間発注入力2014]のPKEY違反が起こるので
        //     開始日と終了日が同じ日になる食材を取得しないことで、取扱開始日と新単価開始日が同じ食材が1レコードしか取得されないようにする。
        //-------------------------------//
        $sql .= " WHERE TEMP_食材.企業CD = :kigyoCode_21
                    AND TEMP_食材.店舗CD = :tenpoCode_21
                    AND (TEMP_食材.半製品区分 = 0 OR (TEMP_食材.半製品区分 = 1 AND (TEMP_食材.配送部門CD <> 0 OR TEMP_食材.配送区分 <> 0 )))
                    AND TEMP_食材.終了日 > :baseDate_21
                    AND TEMP_食材.取扱終了日 >= :baseDate_22
                    AND ISNULL(M_大分類.大分類CD,0) <> 0
                    AND (CASE WHEN TEMP_食材.開始日 < TEMP_食材.取扱開始日
                         THEN TEMP_食材.取扱開始日
                         ELSE TEMP_食材.開始日
                         END)
                     <> (CASE WHEN TEMP_食材.終了日 <= TEMP_食材.取扱終了日 OR IsDATE(TEMP_食材.取扱終了日) = 0 OR TEMP_食材.取扱終了日 > '2099/12/31'
                         THEN TEMP_食材.終了日
                         ELSE CONVERT(VARCHAR, DATEADD(DAY, 1, TEMP_食材.取扱終了日), 111)
                         END)";
        $parameterKeyList['kigyoCode'][] = 'kigyoCode_21';
        $parameterKeyList['tenpoCode'][] = 'tenpoCode_21';
        $parameterKeyList['baseDate'][] = 'baseDate_21';
        $parameterKeyList['baseDate'][] = 'baseDate_22';
        if ($criteria->getHacchuBunruiCode() === '99998' || $criteria->getHacchuBunruiCode() === '99999') {
            if ($criteria->getHacchuBunruiCode() === '99999') {
                //オーダーブックに登録済みの全食材を抽出
                $sql .= '   AND ';
            } else {
                //オーダーブックに未登録の食材を抽出
                $sql .= '   AND NOT ';
            }

            $sql .= " EXISTS
                      (SELECT * FROM M_ｵｰﾀﾞﾌﾞｯｸ WITH (NOLOCK)
                        WHERE M_ｵｰﾀﾞﾌﾞｯｸ.企業CD = TEMP_食材.企業CD
                          AND M_ｵｰﾀﾞﾌﾞｯｸ.店舗CD = TEMP_食材.店舗CD
                          AND M_ｵｰﾀﾞﾌﾞｯｸ.食材CD = TEMP_食材.企業食材CD
                       UNION ALL
                       SELECT * FROM M_業態ｵｰﾀﾞﾌﾞｯｸ WITH (NOLOCK)
                       WHERE M_業態ｵｰﾀﾞﾌﾞｯｸ.企業CD = TEMP_食材.企業CD
                         AND M_業態ｵｰﾀﾞﾌﾞｯｸ.業態CD = TEMP_食材.業態CD
                         AND M_業態ｵｰﾀﾞﾌﾞｯｸ.食材CD = TEMP_食材.企業食材CD
                      )";
        }
        //-------------------------------//
        // $criteria 依存の条件・ココカラ
        //-------------------------------//
        //・仕入先CD
        if ($criteria->getShiiresakiCode() && !$criteria->getDeliveryBumonCode()) {
            $sql .= " AND TEMP_食材.仕入先CD = :shiiresakiCode
                      AND TEMP_食材.発注配送部門CD IN (0, :tenpoCode_22)";
            $parameterKeyList['shiiresakiCode'][] = 'shiiresakiCode';
            $parameterKeyList['tenpoCode'][] = 'tenpoCode_22';
        }

        //・配送部門CD
        if ($criteria->getDeliveryBumonCode()) {
            $sql .= " AND TEMP_食材.配送部門CD = :deliveryBumonCode";
            $parameterKeyList['deliveryBumonCode'][] = 'deliveryBumonCode';
        }

        //・配送パターンCD（※注意事項：「基本配送」は[配送ﾊﾟﾀｰﾝCD]=0）
        if ($this->notEmpty($criteria->getDeliveryPatternCode())) {
            $sql .= " AND TEMP_食材.配送パターンCD = :deliveryPatternCode";
            $parameterKeyList['deliveryPatternCode'][] = 'deliveryPatternCode';
        }

        //・大分類CD
        if ($criteria->getDaiBunruiCode()) {
            $sql .= " AND TEMP_食材.大分類CD = :daiBunruiCode";
            $parameterKeyList['daiBunruiCode'][] = 'daiBunruiCode';
        }

        //・中分類CD
        if ($criteria->getChuBunruiCode()) {
            $sql .= " AND TEMP_食材.中分類CD = :chuBunruiCode";
            $parameterKeyList['chuBunruiCode'][] = 'chuBunruiCode';
        }

        //・企業食材CD
        switch ($criteria->getKigyoShokuzaiCodeMethod()) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($criteria->getKigyoShokuzaiCodeFrom())) {
                    $sql .= " AND TEMP_食材.企業食材CD = :kigyoShokuzaiCodeFrom";
                    $parameterKeyList['kigyoShokuzaiCodeFrom'][] = 'kigyoShokuzaiCodeFrom';
                }
                break;
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($criteria->getKigyoShokuzaiCodeFrom())) {
                    $sql .= " AND TEMP_食材.企業食材CD LIKE :kigyoShokuzaiCodeLike";
                    $parameterKeyList['kigyoShokuzaiCodeLike'][] = 'kigyoShokuzaiCodeLike';
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($criteria->getKigyoShokuzaiCodeFrom())) {
                    $sql .= " AND TEMP_食材.企業食材CD >= :kigyoShokuzaiCodeFrom";
                    $parameterKeyList['kigyoShokuzaiCodeFrom'][] = 'kigyoShokuzaiCodeFrom';
                }
                if ($this->notEmpty($criteria->getKigyoShokuzaiCodeTo())) {
                    $sql .= " AND TEMP_食材.企業食材CD <= :kigyoShokuzaiCodeTo";
                    $parameterKeyList['kigyoShokuzaiCodeTo'][] = 'kigyoShokuzaiCodeTo';
                }
                break;
            case CodeMethod::MULTIPLE:
                if ($criteria->getKigyoShokuzaiCodeList()) {
                    $parameterList = [];
                    foreach ($criteria->getKigyoShokuzaiCodeList() as $idx => $kigyoShokuzaiCode) {
                        $parameterKey = 'kigyoShokuzaiCode_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                        $kigyoShokuzaiCodeList[$parameterKey] = $kigyoShokuzaiCode;
                        $parameterList[] = ':' . $parameterKey;
                    }
                    $sql .= " AND TEMP_食材.企業食材CD IN (" . implode(',', $parameterList) . ")";
                }
                break;
        }

        //・食材名称（半角スペースで区切られていた場合は AND で結合して絞り込む）
        $kigyoShokuzaiNameLikeList = explode(' ', $criteria->getKigyoShokuzaiName());
        if ($kigyoShokuzaiNameLikeList) {
            foreach ($kigyoShokuzaiNameLikeList as $keyNumber => $nameLike) {
                $sql .= " AND (TEMP_食材.企業食材名称 LIKE :kigyoShokuzaiNameLike_" . str_pad((string)($keyNumber * 2), 2, '0', STR_PAD_LEFT);
                $sql .= " OR TEMP_食材.企業食材ｶﾅ名称 LIKE :kigyoShokuzaiNameLike_" . str_pad((string)($keyNumber * 2 + 1), 2, '0', STR_PAD_LEFT) . ")";
                $parameterKeyList['kigyoShokuzaiNameLike'][] = 'kigyoShokuzaiNameLike_' . str_pad((string)($keyNumber * 2), 2, '0', STR_PAD_LEFT);
                $parameterKeyList['kigyoShokuzaiNameLike'][] = 'kigyoShokuzaiNameLike_' . str_pad((string)($keyNumber * 2 + 1), 2, '0', STR_PAD_LEFT);
            }
        }

        //・発注入力済検索
        if ($criteria->isRegistered()) {
            $sql .= " AND EXISTS
                      (SELECT * FROM H_発注F WITH (NOLOCK)
                        WHERE H_発注F.企業CD = TEMP_食材.企業CD
                          AND H_発注F.店舗CD = TEMP_食材.店舗CD ";
            if (!$criteria->isAllBumon()) {
                $sql .= " AND H_発注F . 部門CD = :bumonCode_21 ";
                $parameterKeyList['bumonCode'][] = 'bumonCode_21';
            }
            $sql .= " AND H_発注F.納品日 BETWEEN :baseDate_23 AND :endDate
                          AND H_発注F.企業食材CD = TEMP_食材.企業食材CD
                          AND H_発注F.発注数量 > 0
                      )";
            $parameterKeyList['baseDate'][] = 'baseDate_23';
        }


        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //$parameterKeyListと$kigyoShokuzaiCodeListを元にパラメータをバインド
        if ($parameterKeyList['kigyoCode']) {
            foreach ($parameterKeyList['kigyoCode'] as $parameter) {
                $stmt->bindIntValue($parameter, $this->getAspitSession()->workComCode());
            }
        }
        if ($parameterKeyList['tenpoCode']) {
            foreach ($parameterKeyList['tenpoCode'] as $parameter) {
                $stmt->bindIntValue($parameter, $criteria->getTenpoCode());
            }
        }
        if ($parameterKeyList['bumonCode']) {
            foreach ($parameterKeyList['bumonCode'] as $parameter) {
                $stmt->bindIntValue($parameter, $criteria->getBumonCode());
            }
        }
        if ($parameterKeyList['baseDate']) {
            foreach ($parameterKeyList['baseDate'] as $parameter) {
                $stmt->bindStrValue($parameter, $criteria->getBaseDate());
            }
        }
        if ($criteria->isRegistered()) {
            $endDate = date_create($criteria->getBaseDate())->modify('+28 day')->format(DateTimeUtility::DATE);
            $stmt->bindStrValue('endDate', $endDate);

        }
        if ($parameterKeyList['hacchuBunruiCode']) {
            foreach ($parameterKeyList['hacchuBunruiCode'] as $parameter) {
                $stmt->bindIntValue($parameter, $criteria->getHacchuBunruiCode());
            }
        }
        if ($parameterKeyList['daiBunruiCode']) {
            foreach ($parameterKeyList['daiBunruiCode'] as $parameter) {
                $stmt->bindIntValue($parameter, $criteria->getDaiBunruiCode());
            }
        }
        if ($parameterKeyList['chuBunruiCode']) {
            foreach ($parameterKeyList['chuBunruiCode'] as $parameter) {
                $stmt->bindIntValue($parameter, $criteria->getChuBunruiCode());
            }
        }
        if ($parameterKeyList['shiiresakiCode']) {
            foreach ($parameterKeyList['shiiresakiCode'] as $parameter) {
                $stmt->bindIntValue($parameter, $criteria->getShiiresakiCode());
            }
        }
        if ($parameterKeyList['deliveryBumonCode']) {
            foreach ($parameterKeyList['deliveryBumonCode'] as $parameter) {
                $stmt->bindIntValue($parameter, $criteria->getDeliveryBumonCode());
            }
        }
        if ($parameterKeyList['deliveryPatternCode']) {
            foreach ($parameterKeyList['deliveryPatternCode'] as $parameter) {
                $stmt->bindIntValue($parameter, $criteria->getDeliveryPatternCode());
            }
        }
        if ($parameterKeyList['kigyoShokuzaiCodeFrom']) {
            foreach ($parameterKeyList['kigyoShokuzaiCodeFrom'] as $parameter) {
                $stmt->bindStrValue($parameter, $criteria->getKigyoShokuzaiCodeFrom());
            }
        }
        if ($parameterKeyList['kigyoShokuzaiCodeTo']) {
            foreach ($parameterKeyList['kigyoShokuzaiCodeTo'] as $parameter) {
                $stmt->bindStrValue($parameter, $criteria->getKigyoShokuzaiCodeTo());
            }
        }
        if ($parameterKeyList['kigyoShokuzaiCodeLike']) {
            $kigyoShokuzaiCodeLike = $this->formatToForwardMatch($criteria->getKigyoShokuzaiCodeFrom());
            foreach ($parameterKeyList['kigyoShokuzaiCodeLike'] as $parameter) {
                $stmt->bindStrValue($parameter, $kigyoShokuzaiCodeLike);
            }
        }
        if ($parameterKeyList['kigyoShokuzaiNameLike']) {
            foreach ($kigyoShokuzaiNameLikeList as $keyNumber => $nameLike) {
                $kigyoShokuzaiNameLike = $this->formatToFuzzySearch($nameLike);
                $kigyoShokuzaiKanaNameLike = $this->formatToFuzzySearch(mb_convert_kana($nameLike, 'kha'));
                $stmt->bindStrValue('kigyoShokuzaiNameLike_' . str_pad((string)($keyNumber * 2), 2, '0', STR_PAD_LEFT), $kigyoShokuzaiNameLike);
                $stmt->bindStrValue('kigyoShokuzaiNameLike_' . str_pad((string)($keyNumber * 2 + 1), 2, '0', STR_PAD_LEFT), $kigyoShokuzaiKanaNameLike);
            }
        }
        if ($kigyoShokuzaiCodeList) {
            foreach ($kigyoShokuzaiCodeList as $key => $value) {
                $stmt->bindStrValue($key, $value);
            }
        }

        //複数項目取得
        $shokuzaiDataList = $stmt->selectArrayData();
        if (!$shokuzaiDataList) {
            throw new AspitNoRecordException();
        }
        if (count($shokuzaiDataList) > $limit) {
            throw new AspitRecordLimitOverException($limit);
        }
        return $shokuzaiDataList;
    }

    /**
     * （内部用部品）[M_発注ｺﾝﾄﾛｰﾙ].[発注入力制限機能]の取得処理。
     *
     * @return array [M_発注ｺﾝﾄﾛｰﾙ]の情報。
     *                          [
     *                          '小分け入力利用区分' => '0' or '1' or '2',
     *                          '小数発注区分_項目単位' => '0' or '1' or '2,
     *                          '小数発注区分_部門集計単位' => '0' or '1' or '2,
     *                          ]
     * @throws AspitDatabaseException DBエラー発生時、およびレコードなし時。
     */
    private function selectHacchuIsRestricted()
    {
        //SQL構築
        $sql = 'SELECT [小分け入力利用区分], [小数発注区分_項目単位], [小数発注区分_部門集計単位] FROM [M_発注ｺﾝﾄﾛｰﾙ] WITH(NOLOCK) WHERE [企業CD] = :kigyoCode';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->kigyoCode);
        //単一項目取得
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseException($e->getMessage(), $e->getCode());
        }
    }

    /**
     * [M_科目変換設定]の有無情報の取得処理。
     *
     * @param string $bumonCode 部門CD
     * @return array [M_科目変換設定]の有無情報。
     *                          [
     *                          '全店舗全中分類' => '0' or '1',
     *                          '全店舗指定中分類' => '0' or '1',
     *                          '指定店舗全中分類' => '0' or '1',
     *                          '指定店舗指定中分類' => '0' or '1',
     *                          ]
     * @throws AspitDatabaseException DBエラー発生時、およびレコードなし時。
     */
    private function selectRecordExistsListOfKamokuConvert(string $bumonCode)
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 CASE WHEN EXISTS (SELECT * FROM M_科目変換設定 WITH (NOLOCK) WHERE 企業CD = :kigyoCode_1 AND 部門CD = :bumonCode_1 AND 店舗CD = 0 AND 中分類CD = 0)
 THEN 1
 ELSE 0
 END AS 全店舗全中分類
,CASE WHEN EXISTS (SELECT * FROM M_科目変換設定 WITH (NOLOCK) WHERE 企業CD = :kigyoCode_2 AND 部門CD = :bumonCode_2 AND 店舗CD = 0 AND 中分類CD > 0)
 THEN 1
 ELSE 0
 END AS 全店舗指定中分類
,CASE WHEN EXISTS (SELECT * FROM M_科目変換設定 WITH (NOLOCK) WHERE 企業CD = :kigyoCode_3 AND 部門CD = :bumonCode_3 AND 店舗CD > 0 AND 中分類CD = 0)
 THEN 1
 ELSE 0
 END AS 指定店舗全中分類
,CASE WHEN EXISTS (SELECT * FROM M_科目変換設定 WITH (NOLOCK) WHERE 企業CD = :kigyoCode_4 AND 部門CD = :bumonCode_4 AND 店舗CD > 0 AND 中分類CD > 0)
 THEN 1
 ELSE 0
 END AS 指定店舗指定中分類
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $this->kigyoCode);
        $stmt->bindIntValue('kigyoCode_2', $this->kigyoCode);
        $stmt->bindIntValue('kigyoCode_3', $this->kigyoCode);
        $stmt->bindIntValue('kigyoCode_4', $this->kigyoCode);
        $stmt->bindIntValue('bumonCode_1', $bumonCode);
        $stmt->bindIntValue('bumonCode_2', $bumonCode);
        $stmt->bindIntValue('bumonCode_3', $bumonCode);
        $stmt->bindIntValue('bumonCode_4', $bumonCode);
        //１行を[項目名 => 値]形式の１次元配列で読み込む
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseException($e->getMessage(), $e->getCode());
        }
    }

    /**
     * （内部用部品）指定された項目IDのリスト$idListのいずれかが、明細表示項目$choiceItemListに含まれているかどうかを返却する。
     *
     * @param array[] $choiceItemList 明細表示項目。['項目ID' => MNT_発注表示項目.項目ID]の配列。
     *                                （※配列要素は項目IDのみ使用）
     * @param int[]   $idList         MNT_発注表示項目.項目IDのリスト
     * @return bool 含まれている場合true
     */
    private function containsItem(array $choiceItemList, array $idList): bool
    {
        foreach ($choiceItemList as $choiceItem) {
            if (in_array($choiceItem['項目ID'], $idList)) {
                return true;
            }
        }
        return false;
    }
    //endregion


    //region 配送パターンの取得処理
    /**
     * 指定店舗の配送パターンの取得処理。
     *
     * @param DeliveryPatternCriteria $criteria               配送パターンの抽出条件。
     * @param bool                    $useWorkOfThf100        [WH_発注状況一覧2014]参照フラグ（※遷移元画面ID = "THF100_Input"の場合trueを渡すこと）。
     * @param string                  $createDateTimeOfThf100 発注状況一覧作成日時       （※$useWorkOfThf100がtrueの場合のみ必須）
     * @param string                  $aspSessionID           発注状況一覧参照用SESSIONID（※$useWorkOfThf100がtrueの場合のみ必須）
     * @return DeliveryPatternData[] 配送パターンデータのリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDeliveryPatternList(DeliveryPatternCriteria $criteria, bool $useWorkOfThf100 = false, string $createDateTimeOfThf100 = '', string $aspSessionID = ''): array
    {
        switch ($criteria->getDeliveryType()) {
            case DeliveryType::SHIIRESAKI:
                return $this->selectDeliveryPatternList_ForShiiresaki($criteria, $useWorkOfThf100, $createDateTimeOfThf100, $aspSessionID);
            case DeliveryType::DELIVERY_BUMON:
                return $this->selectDeliveryPatternList_ForDeliveryBumon($criteria, $useWorkOfThf100, $createDateTimeOfThf100, $aspSessionID);
            default:
                throw new AspitDatabaseUnexpectedException();
        }
    }

    /**
     * 指定店舗の配送パターンの取得処理（仕入先配送用）。
     *
     * @param DeliveryPatternCriteria $criteria               配送パターンの抽出条件。
     * @param bool                    $useWorkOfThf100        [WH_発注状況一覧2014]参照フラグ（※遷移元画面ID = "THF100_Input"の場合trueを渡すこと）。
     * @param string                  $createDateTimeOfThf100 発注状況一覧作成日時       （※$useWorkOfThf100がtrueの場合のみ必須）
     * @param string                  $aspSessionID           発注状況一覧参照用SESSIONID（※$useWorkOfThf100がtrueの場合のみ必須）
     * @return DeliveryPatternData[] 配送パターンデータのリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectDeliveryPatternList_ForShiiresaki(DeliveryPatternCriteria $criteria, bool $useWorkOfThf100, string $createDateTimeOfThf100, string $aspSessionID): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
      M_店舗仕入先選択.[店舗CD]
     ,配送基本.[配送ﾊﾟﾀｰﾝCD] AS 配送ﾊﾟﾀｰﾝCD
     ,配送基本.[仕入先CD] AS 仕入先CD
     ,[M_企業仕入先].[仕入先略称] AS 仕入先名
     ,配送基本.[店舗営業所CD] AS 営業所CD
     ,[M_店舗仕入先選択].[優先順位]
FROM
     (SELECT *
      FROM [M_企業仕入先]
      WHERE [企業CD] = :kigyoCode_1
      AND   [発注未使用区分] <> 1
     ) AS M_企業仕入先
INNER JOIN
     (SELECT *
      FROM [M_店舗仕入先選択]
      WHERE [企業CD] = :kigyoCode_2
      AND   [店舗CD] = :tenpoCode_2
      AND   [取引終了日] >= :hacchuDate_2
     ) AS M_店舗仕入先選択
     ON  [M_企業仕入先].[企業CD] = [M_店舗仕入先選択].[企業CD]
     AND [M_企業仕入先].[仕入先CD] = [M_店舗仕入先選択].[仕入先CD]
INNER JOIN
     (SELECT DISTINCT
          [M_配送基本2014].[企業CD]
         ,[M_配送基本2014].[仕入先CD]
         ,[M_配送基本2014].[配送ﾊﾟﾀｰﾝCD]
         ,ISNULL([M_仕入先営業所設定].[営業所CD], 0) AS 店舗営業所CD
      FROM [M_配送基本2014]
      LEFT JOIN [M_仕入先営業所設定]
         ON  [M_配送基本2014].[企業CD] = [M_仕入先営業所設定].[企業CD]
         AND [M_配送基本2014].[仕入先CD] = [M_仕入先営業所設定].[仕入先CD]
         AND [M_仕入先営業所設定].[企業CD] = :kigyoCode_3
         AND [M_仕入先営業所設定].[店舗CD] = :tenpoCode_3
      WHERE [M_配送基本2014].[企業CD] = :kigyoCode_4
      AND   [M_配送基本2014].[店舗CD] IN (:tenpoCode_4, 0)
      AND   [M_配送基本2014].[営業所CD] IN (ISNULL([M_仕入先営業所設定].[営業所CD], 0), 0)
      AND   [M_配送基本2014].[仕入先CD] = :shiiresakiCode_5
      AND   [M_配送基本2014].[配送ﾊﾟﾀｰﾝCD] = :deliveryPatternCode_6
     ) AS 配送基本
     ON  [M_店舗仕入先選択].[企業CD] = 配送基本.[企業CD]
     AND [M_店舗仕入先選択].[仕入先CD] = 配送基本.[仕入先CD]
ORDER BY
  配送基本.[仕入先CD]
, 配送基本.[配送ﾊﾟﾀｰﾝCD]
SQL;
        if (!is_numeric($criteria->getShiiresakiCode())) {
            //仕入先CDが非数値（空文字）の場合
            $sql = str_replace('      AND   [M_配送基本2014].[仕入先CD] = :shiiresakiCode_5', '', $sql);
        }
        if (is_numeric($criteria->getShiiresakiCode()) && $useWorkOfThf100 && $createDateTimeOfThf100) {
            //発注状況一覧で発注入力ボタン押下時
            $sql = str_replace('      AND   [M_配送基本2014].[配送ﾊﾟﾀｰﾝCD] = :deliveryPatternCode_6', <<<PART
AND [M_配送基本2014].[配送ﾊﾟﾀｰﾝCD] IN (
    SELECT [配送ﾊﾟﾀｰﾝCD]
    FROM [WH_発注状況一覧2014]
    WHERE [作成日時] = :createDateTimeOfThf100_6
    AND   [AspitID] = :aspitId_6
    AND   [企業CD] = :kigyoCode_6
    AND   [仕入先CD] = :shiiresakiCode_6
    AND   [発注日] = :hacchuDate_6
    AND   [選択] = 1
)
PART
                , $sql);
        } else {
            if (!is_numeric($criteria->getDeliveryPatternCode())) {
                //配送パターンCDが非数値（空文字）の場合
                $sql = str_replace('      AND   [M_配送基本2014].[配送ﾊﾟﾀｰﾝCD] = :deliveryPatternCode_6', '', $sql);
            }
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $this->kigyoCode);
        $stmt->bindIntValue('kigyoCode_2', $this->kigyoCode);
        $stmt->bindIntValue('kigyoCode_3', $this->kigyoCode);
        $stmt->bindIntValue('kigyoCode_4', $this->kigyoCode);
        $stmt->bindIntValue('tenpoCode_2', $criteria->getTenpoCode());
        $stmt->bindIntValue('tenpoCode_3', $criteria->getTenpoCode());
        $stmt->bindIntValue('tenpoCode_4', $criteria->getTenpoCode());
        $stmt->bindStrValue('hacchuDate_2', $criteria->getHacchuDate());
        if (is_numeric($criteria->getShiiresakiCode())) {
            $stmt->bindIntValue('shiiresakiCode_5', $criteria->getShiiresakiCode());
        }
        if (is_numeric($criteria->getShiiresakiCode()) && $useWorkOfThf100 && $createDateTimeOfThf100) {
            $stmt->bindStrValue('createDateTimeOfThf100_6', $createDateTimeOfThf100);
            $stmt->bindStrValue('aspitId_6', $this->getAspitID());
            $stmt->bindIntValue('kigyoCode_6', $this->kigyoCode);
            $stmt->bindIntValue('shiiresakiCode_6', $criteria->getShiiresakiCode());
            $stmt->bindStrValue('hacchuDate_6', $criteria->getHacchuDate());
        } else {
            if (is_numeric($criteria->getDeliveryPatternCode())) {
                $stmt->bindIntValue('deliveryPatternCode_6', $criteria->getDeliveryPatternCode());
            }
        }
        //複数項目取得
        $list = $stmt->selectArrayData();

        $resultList = [];
        foreach ($list as $item) {
            $deliveryPatternData = new DeliveryPatternData(DeliveryType::SHIIRESAKI, $item);
            //配送ﾊﾟﾀｰﾝ営業所CD・配送ﾊﾟﾀｰﾝ店舗CD・祝祭日休業設定の取得
            //SQL構築
            $sql = <<<SQL
SELECT TOP 1
  [営業所CD]
, [店舗CD]
, [祝祭日休業設定]
FROM [M_配送基本2014]
WHERE [企業CD] = :kigyoCode
 AND  [店舗CD] IN (:tenpoCode, 0)
 AND  [仕入先CD] = :shiiresakiCode
 AND  [営業所CD] IN (:eigyoshoCode, 0)
 AND  [配送ﾊﾟﾀｰﾝCD] = :deliveryPatternCode
ORDER BY
  [店舗CD] DESC
, [営業所CD] DESC
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $this->kigyoCode);
            $stmt->bindIntValue('tenpoCode', $criteria->getTenpoCode());
            $stmt->bindIntValue('shiiresakiCode', $deliveryPatternData->getShiiresakiCode());
            $stmt->bindIntValue('eigyoshoCode', $deliveryPatternData->getEigyoshoCode());
            $stmt->bindIntValue('deliveryPatternCode', $deliveryPatternData->getDeliveryPatternCode());
            //１行の全項目取得用
            try {
                $row = $stmt->selectFirstRow();
            } catch (AspitNoRecordException $e) {
                throw new AspitDatabaseException($e->getMessage(), $e->getCode());
            }
            $deliveryPatternData->setDeliveryPatternEigyoshoCode($row['営業所CD']);
            $deliveryPatternData->setDeliveryPatternTenpoCode($row['店舗CD']);
            $deliveryPatternData->setHolidaysClosed($row['祝祭日休業設定']);
            $resultList[] = $deliveryPatternData;
        }
        return $resultList;
    }

    /**
     * 指定店舗の配送パターンの取得処理（配送部門配送用）。
     *
     * @param DeliveryPatternCriteria $criteria               配送パターンの抽出条件。
     * @param bool                    $useWorkOfThf100        [WH_発注状況一覧2014]参照フラグ（※遷移元画面ID = "THF100_Input"の場合trueを渡すこと）。
     * @param string                  $createDateTimeOfThf100 発注状況一覧作成日時       （※$useWorkOfThf100がtrueの場合のみ必須）
     * @param string                  $aspSessionID           発注状況一覧参照用SESSIONID（※$useWorkOfThf100がtrueの場合のみ必須）
     * @return DeliveryPatternData[] 配送パターンデータのリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectDeliveryPatternList_ForDeliveryBumon(DeliveryPatternCriteria $criteria, bool $useWorkOfThf100, string $createDateTimeOfThf100, string $aspSessionID): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
      :tenpoCode_1 AS 店舗CD
     ,配送基本.[配送ﾊﾟﾀｰﾝCD] AS 配送ﾊﾟﾀｰﾝCD
     ,配送基本.[配送部門CD] AS 配送部門CD
     ,[M_店舗].[店舗名称] AS 配送部門名
     ,配送基本.[地区CD] AS 地区CD
FROM
     (SELECT [M_店舗].*
      FROM [M_店舗]
      LEFT JOIN [M_店舗詳細]
         ON  [M_店舗詳細].[企業CD] = [M_店舗].[企業CD]
         AND [M_店舗詳細].[店舗CD] = [M_店舗].[店舗CD]
      WHERE [M_店舗].[企業CD] = :kigyoCode_1
      AND   [M_店舗].[店舗区分] = 2
      AND   [M_店舗詳細].[ASPITﾃﾞｰﾀ終了日付] >= :hacchuDate_1
     ) AS M_店舗
INNER JOIN
     (SELECT DISTINCT
          [M_配送部門用配送基本2014].[企業CD]
         ,[M_配送部門用配送基本2014].[配送部門CD]
         ,[M_配送部門用配送基本2014].[配送ﾊﾟﾀｰﾝCD]
         ,[M_店舗].[地区CD]
      FROM [M_配送部門用配送基本2014]
      LEFT JOIN [M_店舗]
         ON  [M_配送部門用配送基本2014].[企業CD] = [M_店舗].[企業CD]
         AND [M_店舗].[企業CD] = :kigyoCode_2
         AND [M_店舗].[店舗CD] = :tenpoCode_2
      WHERE [M_配送部門用配送基本2014].[企業CD] = :kigyoCode_3
      AND   [M_配送部門用配送基本2014].[店舗CD] IN (:tenpoCode_3, 0)
      AND   [M_配送部門用配送基本2014].[地区CD] IN ([M_店舗].[地区CD], 0)
      AND   [M_配送部門用配送基本2014].[配送部門CD] = :deliveryBumonCode_3
      AND   [M_配送部門用配送基本2014].[配送ﾊﾟﾀｰﾝCD] = :deliveryPatternCode_4
     ) AS 配送基本
     ON  配送基本.[企業CD] = [M_店舗].[企業CD]
     AND 配送基本.[配送部門CD] = [M_店舗].[店舗CD]
WHERE [M_店舗].[店舗CD] =
     ISNULL((SELECT [配送部門CD]
             FROM [M_配送店舗設定]
             WHERE [企業CD] = :kigyoCode_5
             AND   [店舗CD] = :tenpoCode_5), 0)
OR    [M_店舗].[店舗CD] IN (
         SELECT [M_企業食材].[配送部門CD]
         FROM [M_企業食材]
         LEFT JOIN [M_使用食材選択] AS 業態食材
             ON  [M_企業食材].[企業CD] = 業態食材.[企業CD]
             AND 業態食材.[区分] = 0
             AND 業態食材.[KeyCD] =
                     (SELECT [業態CD]
                      FROM [M_店舗]
                      WHERE [企業CD] = :kigyoCode_6
                      AND   [店舗CD] = :tenpoCode_6)
             AND [M_企業食材].[企業食材CD] = 業態食材.[企業食材CD]
         LEFT JOIN [M_使用食材選択] AS 店舗食材
             ON  [M_企業食材].[企業CD] = 店舗食材.[企業CD]
             AND 店舗食材.[区分] = 1
             AND 店舗食材.[KeyCD] = :tenpoCode_7
             AND [M_企業食材].[企業食材CD] = 店舗食材.[企業食材CD]
         WHERE [M_企業食材].[企業CD] = :kigyoCode_7
         AND   業態食材.[企業食材CD] IS NULL
         AND   店舗食材.[企業食材CD] IS NULL)
ORDER BY
  配送基本.[配送部門CD]
, 配送基本.[配送ﾊﾟﾀｰﾝCD]
SQL;
        if (!is_numeric($criteria->getDeliveryBumonCode())) {
            //配送部門CDが非数値（空文字）の場合
            $sql = str_replace('      AND   [M_配送部門用配送基本2014].[配送部門CD] = :deliveryBumonCode_3', '', $sql);
        }
        if (is_numeric($criteria->getShiiresakiCode()) && $useWorkOfThf100 && $createDateTimeOfThf100) {
            //発注状況一覧で発注入力ボタン押下時
            $sql = str_replace('      AND   [M_配送部門用配送基本2014].[配送ﾊﾟﾀｰﾝCD] = :deliveryPatternCode_4', <<<PART
AND [M_配送部門用配送基本2014].[配送ﾊﾟﾀｰﾝCD] IN (
    SELECT [配送ﾊﾟﾀｰﾝCD]
    FROM [WH_発注状況一覧2014]
    WHERE [作成日時] = :createDateTimeOfThf100_4
    AND   [AspitID] = :aspitId_4
    AND   [企業CD] = :kigyoCode_4
    AND   [配送部門CD] = :deliveryBumonCode_4
    AND   [発注日] = :hacchuDate_4
    AND   [選択] = 1
)
PART
                , $sql);
        } else {
            if (!is_numeric($criteria->getDeliveryPatternCode())) {
                //配送パターンCDが非数値（空文字）の場合
                $sql = str_replace('      AND   [M_配送部門用配送基本2014].[配送ﾊﾟﾀｰﾝCD] = :deliveryPatternCode_4', '', $sql);
            }
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $this->kigyoCode);
        $stmt->bindIntValue('kigyoCode_2', $this->kigyoCode);
        $stmt->bindIntValue('kigyoCode_3', $this->kigyoCode);
        $stmt->bindIntValue('kigyoCode_5', $this->kigyoCode);
        $stmt->bindIntValue('kigyoCode_6', $this->kigyoCode);
        $stmt->bindIntValue('kigyoCode_7', $this->kigyoCode);
        $stmt->bindIntValue('tenpoCode_1', $criteria->getTenpoCode());
        $stmt->bindIntValue('tenpoCode_2', $criteria->getTenpoCode());
        $stmt->bindIntValue('tenpoCode_3', $criteria->getTenpoCode());
        $stmt->bindIntValue('tenpoCode_5', $criteria->getTenpoCode());
        $stmt->bindIntValue('tenpoCode_6', $criteria->getTenpoCode());
        $stmt->bindIntValue('tenpoCode_7', $criteria->getTenpoCode());
        $stmt->bindStrValue('hacchuDate_1', $criteria->getHacchuDate());
        if (is_numeric($criteria->getDeliveryBumonCode())) {
            $stmt->bindIntValue('deliveryBumonCode_3', $criteria->getDeliveryBumonCode());
        }
        if (is_numeric($criteria->getShiiresakiCode()) && $useWorkOfThf100 && $createDateTimeOfThf100) {
            $stmt->bindStrValue('createDateTimeOfThf100_4', $createDateTimeOfThf100);
            $stmt->bindStrValue('aspitId_4', $this->getAspitID());
            $stmt->bindIntValue('kigyoCode_4', $this->kigyoCode);
            $stmt->bindIntValue('deliveryBumonCode_4', $criteria->getDeliveryBumonCode());
            $stmt->bindStrValue('hacchuDate_4', $criteria->getHacchuDate());
        } else {
            if (is_numeric($criteria->getDeliveryPatternCode())) {
                $stmt->bindIntValue('deliveryPatternCode_4', $criteria->getDeliveryPatternCode());
            }
        }
        //複数項目取得
        $list = $stmt->selectArrayData();

        $resultList = [];
        foreach ($list as $item) {
            $deliveryPatternData = new DeliveryPatternData(DeliveryType::DELIVERY_BUMON, $item);
            //配送ﾊﾟﾀｰﾝ地区CD・配送ﾊﾟﾀｰﾝ店舗CD・祝祭日休業設定の取得
            //SQL構築
            $sql = <<<SQL
SELECT TOP 1
  [地区CD]
, [店舗CD]
, [祝祭日休業設定]
FROM [M_配送部門用配送基本2014]
WHERE [企業CD] = :kigyoCode
 AND  [配送部門CD] = :deliveryBumonCode
 AND  [店舗CD] IN (:tenpoCode, 0)
 AND  [地区CD] IN (:chikuCode, 0)
 AND  [配送ﾊﾟﾀｰﾝCD] = :deliveryPatternCode
ORDER BY
  [店舗CD] DESC
, [地区CD] DESC
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $this->kigyoCode);
            $stmt->bindIntValue('tenpoCode', $criteria->getTenpoCode());
            $stmt->bindIntValue('deliveryBumonCode', $deliveryPatternData->getDeliveryBumonCode());
            $stmt->bindIntValue('chikuCode', $deliveryPatternData->getChikuCode());
            $stmt->bindIntValue('deliveryPatternCode', $deliveryPatternData->getDeliveryPatternCode());
            //１行の全項目取得用
            try {
                $row = $stmt->selectFirstRow();
            } catch (AspitNoRecordException $e) {
                throw new AspitDatabaseException($e->getMessage(), $e->getCode());
            }
            $deliveryPatternData->setDeliveryPatternChikuCode($row['地区CD']);
            $deliveryPatternData->setDeliveryPatternTenpoCode($row['店舗CD']);
            $deliveryPatternData->setHolidaysClosed($row['祝祭日休業設定']);
            $resultList[] = $deliveryPatternData;
        }
        return $resultList;
    }
    //endregion


    //region 発注締時間＆臨時締時間設定区分の取得処理
    /**
     * 発注締時間の取得処理。
     *
     * @param HacchuShimeTimeCriteria $criteria 発注締時間の抽出条件。
     * @param bool                    $isAdded  追加配送の場合true。false指定時・省略時は通常。
     * @return string 発注締時間（HH:mm）。データなし時は空文字。
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectHacchuShimeTime(HacchuShimeTimeCriteria $criteria, bool $isAdded = false): string
    {
        if ($isAdded) {
            //追加配送版
            $item = $this->selectHacchuShimeTime_added($criteria);
            if ($item) {
                return $item['発注締時間'];
            } else {
                return '';
            }
        } else {
            //通常配送版
            $item = $this->selectHacchuShimeTime_normal($criteria);
            if ($item) {
                return $item['発注締時間'];
            } else {
                return '';
            }
        }
    }

    /**
     * 発注締時間＆臨時締時間設定区分の取得処理（通常配送版）。
     *
     * @param HacchuShimeTimeCriteria $criteria 発注締時間の抽出条件。
     * @return array ['発注締時間' => 'HH:mm', '臨時締時間設定区分' => '0' or '2']。データなし時は空配列。
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectHacchuShimeTime_normal(HacchuShimeTimeCriteria $criteria): array
    {
        $weekdayNumber = DateTimeUtility::getWeekdayNumber(date_create($criteria->getHacchuDate()));
        switch ($criteria->getDeliveryType()) {
            case DeliveryType::SHIIRESAKI:
                //SQL構築
                $sql = <<<SQL
SELECT TOP 1
  [発注締時間]
, CASE WHEN [発注日] = '9999/99/99' THEN 0 ELSE 2 END AS 臨時締時間設定区分
FROM [M_発注締時間] WITH(NOLOCK)
WHERE [企業CD] IN (0, :kigyoCode)
  AND [店舗CD] IN (0, :tenpoCode)
  AND [仕入先CD] = :shiiresakiCode
  AND [営業所CD] IN (0, :eigyoshoCode)
  AND ([発注曜日] = :hacchuWeekdayNumber OR [発注日] = :hacchuDate)
  AND [当日納品区分] = 0
  AND [配送ﾊﾟﾀｰﾝCD] IN (99999, :deliveryPatternCode)
ORDER BY
  [発注日]
, [店舗CD] DESC
, [営業所CD] DESC
, [企業CD] DESC
, [配送ﾊﾟﾀｰﾝCD]
SQL;
                //プリペアドステートメント
                $stmt = $this->prepare($sql, 0, RecompileOption::NONE);
                $stmt->bindIntValue('kigyoCode', $this->kigyoCode);
                $stmt->bindIntValue('tenpoCode', $criteria->getTenpoCode());
                $stmt->bindIntValue('shiiresakiCode', $criteria->getShiiresakiCode());
                $stmt->bindIntValue('eigyoshoCode', $criteria->getEigyoshoCode());
                $stmt->bindIntValue('hacchuWeekdayNumber', $weekdayNumber);
                $stmt->bindStrValue('hacchuDate', $criteria->getHacchuDate());
                $stmt->bindIntValue('deliveryPatternCode', $criteria->getDeliveryPatternCode());
                break;
            case DeliveryType::DELIVERY_BUMON:
                //SQL構築
                $sql = <<<SQL
SELECT TOP 1
  [発注締時間]
, CASE WHEN [発注日] = '9999/99/99' THEN 0 ELSE 2 END AS 臨時締時間設定区分
FROM [M_発注締時間配送] WITH(NOLOCK)
WHERE [企業CD] = :kigyoCode_1
  AND [地区CD] IN (0, (SELECT [地区CD] FROM [M_店舗] WITH(NOLOCK) WHERE [企業CD] = :kigyoCode_2 AND [店舗CD] = :tenpoCode_2))
  AND [店舗CD] IN (0, :tenpoCode_1)
  AND [配送部門CD] = :deliveryBumonCode
  AND ([発注曜日] = :hacchuWeekdayNumber OR [発注日] = :hacchuDate)
  AND [配送ﾊﾟﾀｰﾝCD] IN (99999, :deliveryPatternCode)
ORDER BY
  [発注日]
, [店舗CD] DESC
, [地区CD] DESC
, [配送ﾊﾟﾀｰﾝCD]
SQL;
                //プリペアドステートメント
                $stmt = $this->prepare($sql, 0, RecompileOption::NONE);
                $stmt->bindIntValue('kigyoCode_1', $this->kigyoCode);
                $stmt->bindIntValue('kigyoCode_2', $this->kigyoCode);
                $stmt->bindIntValue('tenpoCode_1', $criteria->getTenpoCode());
                $stmt->bindIntValue('tenpoCode_2', $criteria->getTenpoCode());
                $stmt->bindIntValue('deliveryBumonCode', $criteria->getDeliveryBumonCode());
                $stmt->bindIntValue('hacchuWeekdayNumber', $weekdayNumber);
                $stmt->bindStrValue('hacchuDate', $criteria->getHacchuDate());
                $stmt->bindIntValue('deliveryPatternCode', $criteria->getDeliveryPatternCode());
                break;
            default:
                throw new AspitDatabaseUnexpectedException();
        }
        //１行の全項目取得用
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            return [];
        }
    }

    /**
     * 発注締時間＆臨時締時間設定区分の取得処理（追加配送版）。
     *
     * @param HacchuShimeTimeCriteria $criteria 発注締時間の抽出条件。
     * @return array ['発注締時間' => 'HH:mm', '臨時締時間設定区分' => '0' or '2']。データなし時は空配列。
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectHacchuShimeTime_added(HacchuShimeTimeCriteria $criteria): array
    {
        switch ($criteria->getDeliveryType()) {
            case DeliveryType::SHIIRESAKI:
                throw new AspitDatabaseUnexpectedException('今回は追加配送版は未実装');
            case DeliveryType::DELIVERY_BUMON:
                throw new AspitDatabaseUnexpectedException('今回は追加配送版は未実装');
            default:
                throw new AspitDatabaseUnexpectedException();
        }
    }
    //endregion


    //region 最終発注日締時間＆臨時設定情報の取得処理
    /**
     * 最終発注日締時間＆臨時設定情報の取得処理。
     *
     * @param DeliveryPatternDataInterface $deliveryPatternData 配送パターンデータ。
     * @param string                       $nouhinDate          納品日（yyyy/MM/dd）。
     * @param bool                         $isAdded             追加配送の場合true。false指定時・省略時は通常。
     * @return SpecialSettingData 臨時設定情報。
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSpecialSettingData(DeliveryPatternDataInterface $deliveryPatternData, string $nouhinDate, bool $isAdded = false): SpecialSettingData
    {
        switch ($deliveryPatternData->getDeliveryType()) {
            case DeliveryType::SHIIRESAKI:
                //仕入先配送
                break;
            case DeliveryType::DELIVERY_BUMON:
                //配送部門配送
                break;
            default:
                throw new AspitDatabaseUnexpectedException();
        }
        if ($isAdded) {
            return $this->selectSpecialSettingData_added($deliveryPatternData, $nouhinDate);
        } else {
            return $this->selectSpecialSettingData_normal($deliveryPatternData, $nouhinDate);
        }
    }

    /**
     * 最終発注日締時間＆臨時設定情報の取得処理（通常配送版）。
     *
     * @param DeliveryPatternDataInterface $deliveryPatternData 配送パターンデータ。
     * @param string                       $nouhinDate          納品日（yyyy/MM/dd）。
     * @return SpecialSettingData 臨時設定情報。
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectSpecialSettingData_normal(DeliveryPatternDataInterface $deliveryPatternData, string $nouhinDate): SpecialSettingData
    {
        //・指定納品日は店休日か？
        if ($this->selectExistTenpoHoliday($deliveryPatternData->getTenpoCode(), $nouhinDate)) {
            //納品日は店休日
            return new SpecialSettingData('', '', SpecialSettingData::NORMAL, SpecialSettingData::NORMAL, $this->switchTime);
        }

        //・指定納品日による臨時配送の発注日取得
        $hacchuDateOfSpecialDelivery = $this->selectHacchuDateOfSpecialDelivery($deliveryPatternData, $nouhinDate);
        if ($hacchuDateOfSpecialDelivery === '') {
            //臨時設定無し
            if ($deliveryPatternData->getHolidaysClosed() === '1') {
                //祝祭日が休業の設定 ＝＞ 納品日が祝祭日か？
                if ($this->selectExistPublicHoliday($nouhinDate)) {
                    //納品日は祝祭日
                    return new SpecialSettingData('', '', SpecialSettingData::SPECIAL_HOLIDAY, SpecialSettingData::SPECIAL, $this->switchTime);
                }
            }

            //・基本の配送設定（リードタイム情報・特殊休日設定）を取得する。
            $deliverySetting = $this->selectDeliverySetting_normal($deliveryPatternData, DateTimeUtility::getWeekdayNumber(date_create($nouhinDate)));
            if ($deliverySetting->isSpecialHoliday($nouhinDate)) {
                //納品日は配送特殊休日
                return new SpecialSettingData('', '', SpecialSettingData::SPECIAL_HOLIDAY, SpecialSettingData::SPECIAL, $this->switchTime);
            }
            if ($deliverySetting->isNormalHoliday()) {
                //配送設定無し
                return new SpecialSettingData('', '', SpecialSettingData::NORMAL, SpecialSettingData::NORMAL, $this->switchTime);
            }
            //通常設定
            $specialDeliveryKubun = SpecialSettingData::NORMAL;
            $hacchuDate = $deliverySetting->getHacchuDateByNouhinDate($nouhinDate);
        } else {
            if ($hacchuDateOfSpecialDelivery === '0000/00/00') {
                //納品日は臨時の休日設定
                return new SpecialSettingData('', '', SpecialSettingData::SPECIAL_HOLIDAY, SpecialSettingData::SPECIAL, $this->switchTime);
            }
            //臨時配送設定あり
            $specialDeliveryKubun = SpecialSettingData::SPECIAL_CHANGED;
            $hacchuDate = $hacchuDateOfSpecialDelivery;
        }

        //ここまでで発注日と臨時設定区分が決定、発注日の締時間と臨時締時間設定区分を求める
        $criteria = new HacchuShimeTimeCriteria();
        $criteria->setDeliveryType($deliveryPatternData->getDeliveryType());
        $criteria->setTenpoCode($deliveryPatternData->getTenpoCode());
        $criteria->setDeliveryPatternCode($deliveryPatternData->getDeliveryPatternCode());
        $criteria->setHacchuDate($hacchuDate);
        $criteria->setShiiresakiCode($deliveryPatternData->getShiiresakiCode());
        $criteria->setEigyoshoCode($deliveryPatternData->getEigyoshoCode());
        $criteria->setDeliveryBumonCode($deliveryPatternData->getDeliveryBumonCode());
        $item = $this->selectHacchuShimeTime_normal($criteria);

        if ($item) {
            //締時間取得成功
            return new SpecialSettingData($hacchuDate, $item['発注締時間'], $specialDeliveryKubun, $item['臨時締時間設定区分'], $this->switchTime);
        } else {
            //締時間データ無し
            return new SpecialSettingData('', '', $specialDeliveryKubun, SpecialSettingData::NORMAL, $this->switchTime);
        }
    }

    /**
     * 最終発注日締時間＆臨時設定情報の取得処理（追加配送版）。
     *
     * @param DeliveryPatternDataInterface $deliveryPatternData 配送パターンデータ。
     * @param string                       $nouhinDate          納品日（yyyy/MM/dd）。
     * @return SpecialSettingData 臨時設定情報。
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectSpecialSettingData_added(DeliveryPatternDataInterface $deliveryPatternData, string $nouhinDate): SpecialSettingData
    {
        $this->logger->debug('警告回避用：' . $nouhinDate);
        switch ($deliveryPatternData->getDeliveryType()) {
            case DeliveryType::SHIIRESAKI:
                throw new AspitDatabaseUnexpectedException('今回は追加配送版は未実装');
            case DeliveryType::DELIVERY_BUMON:
                throw new AspitDatabaseUnexpectedException('今回は追加配送版は未実装');
            default:
                throw new AspitDatabaseUnexpectedException();
        }
    }

    /**
     * （内部用部品）指定納品日による臨時配送の発注日取得処理。
     *
     * @param DeliveryPatternDataInterface $deliveryPatternData 配送パターンデータ。
     * @param string                       $nouhinDate          納品日（yyyy/MM/dd）。
     * @return string 発注日(YYYY/MM/DD)。ただし、休日の場合は'0000/00/00'、データなし時は空文字''。
     * @throws AspitDatabaseException DBエラー発生時。
     */
    private function selectHacchuDateOfSpecialDelivery(DeliveryPatternDataInterface $deliveryPatternData, string $nouhinDate): string
    {
        switch ($deliveryPatternData->getDeliveryType()) {
            case DeliveryType::SHIIRESAKI:
                //SQL構築
                $sql = <<<SQL
SELECT TOP 1
  [発注日]
, [休日区分]
FROM [M_仕入先ｶﾚﾝﾀﾞ] WITH(NOLOCK)
WHERE [仕入先CD] = :shiiresakiCode
AND   [日付] = :nouhinDate
AND   [配送ﾊﾟﾀｰﾝCD] IN (:deliveryPatternCode, 99999)
AND   [営業所CD] IN (:eigyoshoCode, 0)
AND   [店舗CD] IN (:tenpoCode, 0)
AND   [企業CD] IN (:kigyoCode, 0)
ORDER BY
  [店舗CD] DESC
, [営業所CD] DESC
, [企業CD] DESC
, [配送ﾊﾟﾀｰﾝCD]
, [休日区分] DESC
SQL;
                //プリペアドステートメント
                $stmt = $this->prepare($sql, 0, RecompileOption::NONE);
                $stmt->bindIntValue('shiiresakiCode', $deliveryPatternData->getShiiresakiCode());
                $stmt->bindStrValue('nouhinDate', $nouhinDate);
                $stmt->bindIntValue('deliveryPatternCode', $deliveryPatternData->getDeliveryPatternCode());
                $stmt->bindIntValue('eigyoshoCode', $deliveryPatternData->getEigyoshoCode());
                $stmt->bindIntValue('tenpoCode', $deliveryPatternData->getTenpoCode());
                $stmt->bindIntValue('kigyoCode', $this->kigyoCode);
                break;
            case DeliveryType::DELIVERY_BUMON:
                //SQL構築
                $sql = <<<SQL
SELECT TOP 1
  [発注日]
 ,CASE WHEN [発注日] = '' THEN 0 ELSE 1 END AS 休日区分
FROM [M_配送ｶﾚﾝﾀﾞ]
WHERE [企業CD] = :kigyoCode
AND   [納品日] = :nouhinDate
AND   [配送部門CD] = :deliveryBumonCode
AND   [配送ﾊﾟﾀｰﾝCD] IN (:deliveryPatternCode, 99999)
AND   [地区CD] IN (:chikuCode, 0)
AND   [店舗CD] IN (:tenpoCode, 0)
ORDER BY
  [店舗CD] DESC
, [地区CD] DESC
, [配送ﾊﾟﾀｰﾝCD]
, [休日区分] DESC
SQL;
                //プリペアドステートメント
                $stmt = $this->prepare($sql, 0, RecompileOption::NONE);
                $stmt->bindIntValue('kigyoCode', $this->kigyoCode);
                $stmt->bindStrValue('nouhinDate', $nouhinDate);
                $stmt->bindIntValue('deliveryBumonCode', $deliveryPatternData->getDeliveryBumonCode());
                $stmt->bindIntValue('deliveryPatternCode', $deliveryPatternData->getDeliveryPatternCode());
                $stmt->bindIntValue('chikuCode', $deliveryPatternData->getChikuCode());
                $stmt->bindIntValue('tenpoCode', $deliveryPatternData->getTenpoCode());
                break;
            default:
                throw new AspitDatabaseUnexpectedException();
        }

        //１行の全項目取得用
        try {
            $item = $stmt->selectFirstRow();
            if ($item['休日区分'] === '0') {
                //休日
                return '0000/00/00';
            } else {
                return $item['発注日'];
            }
        } catch (AspitNoRecordException $e) {
            return '';
        }
    }

    /**
     * （内部用部品）特定曜日の配送設定情報の取得処理（通常配送版）。
     *
     * @param DeliveryPatternDataInterface $deliveryPatternData 配送パターンデータ。
     * @param string                       $weekdayNumber       曜日番号（1:日～7:土）
     * @return DeliverySetting 特定曜日の配送設定情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectDeliverySetting_normal(DeliveryPatternDataInterface $deliveryPatternData, string $weekdayNumber): DeliverySetting
    {
        switch ($deliveryPatternData->getDeliveryType()) {
            case DeliveryType::SHIIRESAKI:
                //SQL構築
                $sql = <<<SQL
SELECT
  [M_配送基本2014].[納品日1]
 ,[M_配送基本2014].[納品日2]
 ,[M_配送基本2014].[納品日3]
 ,[M_配送基本2014].[納品日4]
 ,[M_配送基本2014].[納品日5]
 ,[M_配送基本2014].[納品日6]
 ,[M_配送基本2014].[納品日7]
 ,ISNULL([M_配送休日設定].[第何曜日], 0) AS 第何曜日
FROM [M_配送基本2014]
LEFT JOIN [M_配送休日設定]
     ON  [M_配送基本2014].[企業CD] = [M_配送休日設定].[企業CD]
     AND [M_配送基本2014].[仕入先CD] = [M_配送休日設定].[仕入先CD]
     AND [M_配送基本2014].[配送ﾊﾟﾀｰﾝCD] = [M_配送休日設定].[配送ﾊﾟﾀｰﾝCD]
     AND [M_配送基本2014].[営業所CD] = [M_配送休日設定].[営業所CD]
     AND [M_配送基本2014].[店舗CD] = [M_配送休日設定].[店舗CD]
     AND [M_配送休日設定].[曜日] = :weekdayNumber
WHERE [M_配送基本2014].[企業CD] = :kigyoCode
AND   [M_配送基本2014].[仕入先CD] = :shiiresakiCode
AND   [M_配送基本2014].[配送ﾊﾟﾀｰﾝCD] = :deliveryPatternCode
AND   [M_配送基本2014].[営業所CD] = :eigyoshoCode
AND   [M_配送基本2014].[店舗CD] = :tenpoCode
SQL;
                //プリペアドステートメント
                $stmt = $this->prepare($sql, 0, RecompileOption::NONE);
                $stmt->bindIntValue('weekdayNumber', $weekdayNumber);
                $stmt->bindIntValue('kigyoCode', $this->kigyoCode);
                $stmt->bindIntValue('shiiresakiCode', $deliveryPatternData->getShiiresakiCode());
                $stmt->bindIntValue('deliveryPatternCode', $deliveryPatternData->getDeliveryPatternCode());
                $stmt->bindIntValue('eigyoshoCode', $deliveryPatternData->getDeliveryPatternEigyoshoCode());
                $stmt->bindIntValue('tenpoCode', $deliveryPatternData->getDeliveryPatternTenpoCode());
                break;
            case DeliveryType::DELIVERY_BUMON:
                //SQL構築
                $sql = <<<SQL
SELECT
  [M_配送部門用配送基本2014].[納品日1]
 ,[M_配送部門用配送基本2014].[納品日2]
 ,[M_配送部門用配送基本2014].[納品日3]
 ,[M_配送部門用配送基本2014].[納品日4]
 ,[M_配送部門用配送基本2014].[納品日5]
 ,[M_配送部門用配送基本2014].[納品日6]
 ,[M_配送部門用配送基本2014].[納品日7]
 ,ISNULL([M_配送部門用配送休日設定].[第何曜日], 0) AS 第何曜日
FROM [M_配送部門用配送基本2014]
LEFT JOIN [M_配送部門用配送休日設定]
     ON  [M_配送部門用配送基本2014].[企業CD] = [M_配送部門用配送休日設定].[企業CD]
     AND [M_配送部門用配送基本2014].[配送部門CD] = [M_配送部門用配送休日設定].[配送部門CD]
     AND [M_配送部門用配送基本2014].[配送ﾊﾟﾀｰﾝCD] = [M_配送部門用配送休日設定].[配送ﾊﾟﾀｰﾝCD]
     AND [M_配送部門用配送基本2014].[地区CD] = [M_配送部門用配送休日設定].[地区CD]
     AND [M_配送部門用配送基本2014].[店舗CD] = [M_配送部門用配送休日設定].[店舗CD]
     AND [M_配送部門用配送休日設定].[曜日] = :weekdayNumber
WHERE [M_配送部門用配送基本2014].[企業CD] = :kigyoCode
AND   [M_配送部門用配送基本2014].[配送部門CD] = :deliveryBumonCode
AND   [M_配送部門用配送基本2014].[配送ﾊﾟﾀｰﾝCD] = :deliveryPatternCode
AND   [M_配送部門用配送基本2014].[地区CD] = :chikuCode
AND   [M_配送部門用配送基本2014].[店舗CD] = :tenpoCode
SQL;
                //プリペアドステートメント
                $stmt = $this->prepare($sql, 0, RecompileOption::NONE);
                $stmt->bindIntValue('weekdayNumber', $weekdayNumber);
                $stmt->bindIntValue('kigyoCode', $this->kigyoCode);
                $stmt->bindIntValue('deliveryBumonCode', $deliveryPatternData->getDeliveryBumonCode());
                $stmt->bindIntValue('deliveryPatternCode', $deliveryPatternData->getDeliveryPatternCode());
                $stmt->bindIntValue('chikuCode', $deliveryPatternData->getDeliveryPatternChikuCode());
                $stmt->bindIntValue('tenpoCode', $deliveryPatternData->getDeliveryPatternTenpoCode());
                break;
            default:
                throw new AspitDatabaseUnexpectedException();
        }
        //複数項目取得
        $list = $stmt->selectArrayData();

        $leadTime = '';
        $deliveryHoliday = [];
        if ($list) {
            foreach ($list as $item) {
                if (!$leadTime) {
                    $leadTime = $item['納品日' . $weekdayNumber];
                }
                if ($item['第何曜日'] > 0) {
                    $deliveryHoliday[] = $item['第何曜日'];
                }
            }
        }
        return new DeliverySetting($weekdayNumber, $leadTime, $deliveryHoliday);
    }
    //endregion


    //region 指定納品日での配送可否情報＆臨時設定情報の取得処理
    /**
     * 指定納品日で配送可否情報と臨時設定情報の取得処理。
     *
     * @param DeliveryPatternDataInterface $deliveryPatternData      配送パターンデータ。
     * @param string                       $hacchuDate               発注日（yyyy/MM/dd）。
     * @param string                       $nouhinDate               チェック用納品日（yyyy/MM/dd）。
     * @param bool                         $requireCheckMostRecently 直近納品日チェックフラグ（※遷移元画面ID = "THF100_Input"の場合trueを渡すこと）。
     * @param string                       $createDateTimeOfThf100   発注状況一覧作成日時       （※$requireIsMostRecentlyがtrueの場合のみ必須）
     * @param string                       $aspSessionID             発注状況一覧参照用SESSIONID（※$requireIsMostRecentlyがtrueの場合のみ必須）
     * @return DeliveryPossibleData 配送可否情報。臨時設定情報も含む。
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDeliveryPossibleData(DeliveryPatternDataInterface $deliveryPatternData, string $hacchuDate, string $nouhinDate, bool $requireCheckMostRecently = false, string $createDateTimeOfThf100 = '', string $aspSessionID = ''): DeliveryPossibleData
    {
        if ($requireCheckMostRecently) {
            //・遷移元画面ID = "THF100_Input"のパターンの場合、直近納品日チェックを実施
            $mostRecentlyNouhinDateInfo = $this->selectMostRecentlyNouhinDateInfo($deliveryPatternData, $hacchuDate, $nouhinDate, $createDateTimeOfThf100, $aspSessionID);
            if (!($mostRecentlyNouhinDateInfo === 'To' || $mostRecentlyNouhinDateInfo === 'RTo')) {
                //取得値 = "To"(指定発注日での納品日） OR  = "Rto"(臨時配送設定での納品日） 以外の場合、配送不可
                return new DeliveryPossibleData(false);
            }
        }

        //・指定納品日の最終発注締日時を取得
        $specialSettingData = $this->selectSpecialSettingData($deliveryPatternData, $nouhinDate);
        $hacchuDateTime = $specialSettingData->getLastHacchuShimeDateTime();
        if ($hacchuDateTime === '') {
            //休日など ＝＞ 配送不可
            return new DeliveryPossibleData(false);
        }
        if ($specialSettingData->getLastHacchuDate() < $hacchuDate) {
            //最終発注日＜発注日 ＝＞ 配送不可
            return new DeliveryPossibleData(false);
        }
        if ($hacchuDateTime <= date_create($this->currentDateTime)->format('Y/m/d H:i')) {
            //最終発注締日時≦システム日時 ＝＞ 配送不可
            return new DeliveryPossibleData(false);
        }

        //配送可能
        return new DeliveryPossibleData(true, $specialSettingData, $deliveryPatternData, $this->selectHacchuSouteiDate(), $nouhinDate);
    }

    /**
     * 直近納品日情報の取得処理。
     *
     * @param DeliveryPatternDataInterface $deliveryPatternData    配送パターンデータ。
     * @param string                       $hacchuDate             発注日（yyyy/MM/dd）。
     * @param string                       $nouhinDate             チェック用納品日（yyyy/MM/dd）。
     * @param string                       $createDateTimeOfThf100 発注状況一覧作成日時       （※$requireIsMostRecentlyがtrueの場合のみ必須）
     * @param string                       $aspSessionID           発注状況一覧参照用SESSIONID（※$requireIsMostRecentlyがtrueの場合のみ必須）
     * @return string 直近納品日情報（"o":通常納品日、"x":通常納品日(締済)、"To":指定発注日に発注すべき納品日、"So":即受け設定納品日、"h":特殊休日、"Ro":特殊納品日、"Rx":特殊納品日取り消し、"RTo":指定発注日に発注すべき特殊納品日、"":その他）
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectMostRecentlyNouhinDateInfo(DeliveryPatternDataInterface $deliveryPatternData, string $hacchuDate, string $nouhinDate, string $createDateTimeOfThf100, string $aspSessionID): string
    {
        $dayDiff = date_create($hacchuDate)->diff(date_create($nouhinDate))->d;
        if ($dayDiff === 0) {
            $column = '当日納品日';
        } else {
            $column = '納品日' . $dayDiff;
        }
        switch ($deliveryPatternData->getDeliveryType()) {
            case DeliveryType::SHIIRESAKI:
                //SQL構築
                $sql = <<<SQL
SELECT
  $column
FROM
  WH_発注状況一覧2014 WITH(NOLOCK)
WHERE 
  作成日時 = :createDateTime
  AND AspitID = :aspitId
  AND 仕入先CD = :shiiresakiCode
  AND 配送ﾊﾟﾀｰﾝCD = :deliveryPatternCode
  AND 発注日 = :hacchuDate
  AND 配送部門CD = 0
SQL;
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindStrValue('createDateTime', $createDateTimeOfThf100);
                $stmt->bindStrValue('aspitId', $this->getAspitID());
                $stmt->bindStrValue('shiiresakiCode', $deliveryPatternData->getShiiresakiCode());
                $stmt->bindStrValue('deliveryPatternCode', $deliveryPatternData->getDeliveryPatternCode());
                $stmt->bindStrValue('hacchuDate', $hacchuDate);
                break;
            case DeliveryType::DELIVERY_BUMON:
                //SQL構築
                $sql = <<<SQL
SELECT
  $column
FROM
  WH_発注状況一覧2014 WITH(NOLOCK)
WHERE 
  作成日時 = :createDateTime
  AND AspitID = :aspitId
  AND 配送部門CD = :deliveryBumonCode
  AND 配送ﾊﾟﾀｰﾝCD = :deliveryPatternCode
  AND 発注日 = :hacchuDate
SQL;
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindStrValue('createDateTime', $createDateTimeOfThf100);
                $stmt->bindStrValue('aspitId', $this->getAspitID());
                $stmt->bindStrValue('deliveryBumonCode', $deliveryPatternData->getDeliveryBumonCode());
                $stmt->bindStrValue('deliveryPatternCode', $deliveryPatternData->getDeliveryPatternCode());
                $stmt->bindStrValue('hacchuDate', $hacchuDate);
                break;
            default:
                throw new AspitDatabaseUnexpectedException();
        }
        //単一項目取得
        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseException($e->getMessage(), $e->getCode());
        }
    }
    //endregion


    //------------------------------------------------------------------------------------------------------------------

    //region チェック処理系メソッド
    /**
     * 日付跨ぎチェックを行う処理。
     *
     * @param string $dateTime 日時(yyyy/MM/dd HH:mm:ss)
     * @return bool 日付を跨いでいない場合true
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function checkDateOver(string $dateTime): bool
    {
        $convertedDate = substr($this->selectConvertTimeBySwitchTime($dateTime), 0, 10);
        return ($convertedDate === $this->selectHacchuSouteiDate());
    }

    /**
     * 締時間を跨いでいるかチェックする処理。
     *
     * @param string $shimeTime      締時間（HH:mm）
     * @param string $createDateTime ワーク作成日時（yyyy/MM/dd HH:mm:ss）
     * @param string $updateDateTime データ更新日時（yyyy/MM/dd HH:mm:ss）
     * @return bool 締時間跨ぎ無しの場合true
     */
    public function checkShimeTimeOver(string $shimeTime, string $createDateTime, string $updateDateTime): bool
    {
        //チェック用締日時の初期化
        $createTime = substr($createDateTime, 11, 5);
        if ($shimeTime < $createTime) {
            //ワーク作成日時が締時間を過ぎている場合、翌日の締日時
            $tempDateTimeForCheck = date_create($createDateTime)->modify('+1 day')->format(DateTimeUtility::DATE) . ' ' . $shimeTime;
        } else {
            //ワーク作成日時が締時間を過ぎていない場合、同日の締日時
            $tempDateTimeForCheck = date_create($createDateTime)->format(DateTimeUtility::DATE) . ' ' . $shimeTime;
        }
        //更新日時がチェック用締日時を過ぎている場合、締時間を跨いでいる
        return !($tempDateTimeForCheck > $createDateTime && $tempDateTimeForCheck <= $updateDateTime);
    }

    /**
     * 締済みデータの存在チェックを行う処理。
     *
     * ※週間発注・売上予測発注などテーブルが違う場合は画面別DAOで実装する。
     *
     * @param string $tenpoCode           店舗CD。
     * @param bool   $allBumon            全部門の場合true。
     * @param string $bumonCode           部門CD。
     * @param string $shiiresakiCode      仕入先CD。
     * @param string $deliveryBumonCode   配送部門CD。
     * @param string $deliveryPatternCode 配送パターンCD。
     * @param string $nouhinDate          納品日（yyyy/MM/dd）。
     * @param string $createDateTime      ワーク作成日時（yyyy/MM/dd HH:mm:ss）。
     * @return bool 締済みデータ有りの場合true
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistShimeFinished(string $tenpoCode, bool $allBumon, string $bumonCode, string $shiiresakiCode, string $deliveryBumonCode, string $deliveryPatternCode, string $nouhinDate, string $createDateTime): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT TOP 1
    'X'
FROM
    H_発注F
WHERE 
    H_発注F.企業CD = :kigyoCode
    AND H_発注F.店舗CD = :tenpoCode
    AND H_発注F.部門CD = :bumonCode
    AND H_発注F.仕入先CD = :shiiresakiCode
    AND H_発注F.本部配送部門CD = :deliveryBumonCode
    AND H_発注F.配送ﾊﾟﾀｰﾝCD = :deliveryPatternCode
    AND H_発注F.納品日 = :nouhinDate
    AND H_発注F.締日時 <> ''
    AND H_発注F.ID IN 
    (
        SELECT 発注ID
          FROM WH_発注入力更新2018_実績 WITH(NOLOCK)
         WHERE 作成日時 = :createDate1
           AND AspitID = :aspitId1
           AND 発注ID <> -1
           AND (   (更新ﾌﾗｸﾞ = 1)
                 OR (摘要更新ﾌﾗｸﾞ = 1)
                 OR (使用日 <> [検索時使用日])
                )  
         UNION ALL
        SELECT 発注ID
          FROM WH_発注入力更新2018_小分け追加行 WITH(NOLOCK)
         WHERE 作成日時 = :createDate2
            AND AspitID = :aspitId2
            AND 発注ID <> -1
            AND (   (更新ﾌﾗｸﾞ = 1)
                 OR (摘要更新ﾌﾗｸﾞ = 1)
                 OR (使用日 <> [検索時使用日])
                )
    )
SQL;
        if ($allBumon) {
            //全部門の場合
            $sql = str_replace('    AND H_発注F.部門CD = :bumonCode', '', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->kigyoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        if (!$allBumon) {
            $stmt->bindIntValue('bumonCode', $bumonCode);
        }
        $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
        $stmt->bindIntValue('deliveryBumonCode', $deliveryBumonCode);
        $stmt->bindIntValue('deliveryPatternCode', $deliveryPatternCode);
        $stmt->bindStrValue('nouhinDate', $nouhinDate);
        $stmt->bindStrValue('createDate1', $createDateTime);
        $stmt->bindStrValue('createDate2', $createDateTime);
        $stmt->bindStrValue('aspitId1', $this->getAspitID());
        $stmt->bindStrValue('aspitId2', $this->getAspitID());
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * 他ユーザ更新有無チェック処理。
     *
     * 検索実行日時以降に、今回更新対象の食材がH_発注Fに更新されていないかチェック。
     * 「ワーク作成日時 < H_発注F．更新日時」 の場合、同食材に対して他ユーザが更新処理を行ったとみなす。
     *
     * ※週間発注・売上予測発注などテーブルが違う場合は画面別DAOで実装する。
     *
     * @param string $tenpoCode           店舗CD。
     * @param bool   $allBumon            全部門の場合true。
     * @param string $bumonCode           部門CD。
     * @param string $shiiresakiCode      仕入先CD。
     * @param string $deliveryBumonCode   配送部門CD。
     * @param string $deliveryPatternCode 配送パターンCD。
     * @param string $nouhinDate          納品日（yyyy/MM/dd）。
     * @param string $createDateTime      ワーク作成日時（yyyy/MM/dd HH:mm:ss）。
     * @return bool 他ユーザ更新有りの場合true
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistUpdatedOther(string $tenpoCode, bool $allBumon, string $bumonCode, string $shiiresakiCode, string $deliveryBumonCode, string $deliveryPatternCode, string $nouhinDate, string $createDateTime): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT TOP 1
    'X'
FROM
    H_発注F 
WHERE
    H_発注F.企業CD = :kigyoCode
    AND H_発注F.店舗CD = :tenpoCode
    AND H_発注F.部門CD = :bumonCode
    AND H_発注F.仕入先CD = :shiiresakiCode
    AND H_発注F.本部配送部門CD = :deliveryBumonCode
    AND H_発注F.配送ﾊﾟﾀｰﾝCD = :deliveryPatternCode
    AND H_発注F.納品日 = :nouhinDate
    AND H_発注F.発注締ﾌﾗｸﾞ = 0 
    AND H_発注F.更新日付 > :createDate_1
    AND (
         EXISTS ( 
         SELECT *
           FROM WH_発注入力更新2018_実績 AS WORK WITH(NOLOCK)
          WHERE WORK.作成日時 = :createDate_2
            AND WORK.AspitID = :aspitId_1
            AND (  ([発注ID] = -1 AND [発注量] <> 0)
                 OR ([発注ID] <> -1 AND [更新ﾌﾗｸﾞ] = 1)
                 OR ([発注ID] <> -1 AND [摘要更新ﾌﾗｸﾞ] = 1)
                 OR ([発注ID] <> -1 AND [使用日] <> [検索時使用日])
                )
            AND WORK.企業CD = H_発注F.企業CD 
            AND WORK.店舗CD = H_発注F.店舗CD 
            AND WORK.部門CD = H_発注F.部門CD 
            AND WORK.仕入先CD = H_発注F.仕入先CD 
            AND WORK.配送部門CD = H_発注F.本部配送部門CD 
            AND WORK.配送ﾊﾟﾀｰﾝCD = H_発注F.配送ﾊﾟﾀｰﾝCD 
            AND WORK.納品日 = H_発注F.納品日
            AND WORK.企業食材CD = H_発注F.企業食材CD
         )
         OR 
         EXISTS ( 
         SELECT *
           FROM WH_発注入力更新2018_小分け追加行 AS WORK2 WITH(NOLOCK)
          WHERE WORK2.作成日時 = :createDate_3
            AND WORK2.AspitID = :aspitId_2
            AND (  ([発注ID] = -1 AND [発注量] <> 0)
                 OR ([発注ID] <> -1 AND [更新ﾌﾗｸﾞ] = 1)
                 OR ([発注ID] <> -1 AND [摘要更新ﾌﾗｸﾞ] = 1)
                 OR ([発注ID] <> -1 AND [使用日] <> [検索時使用日])
                )
            AND WORK2.企業CD = H_発注F.企業CD 
            AND WORK2.店舗CD = H_発注F.店舗CD 
            AND WORK2.部門CD = H_発注F.部門CD 
            AND WORK2.仕入先CD = H_発注F.仕入先CD 
            AND WORK2.配送部門CD = H_発注F.本部配送部門CD 
            AND WORK2.配送ﾊﾟﾀｰﾝCD = H_発注F.配送ﾊﾟﾀｰﾝCD 
            AND WORK2.納品日 = H_発注F.納品日
            AND WORK2.企業食材CD = H_発注F.企業食材CD
         )
    ) 
SQL;
        if ($allBumon) {
            //全部門の場合
            $sql = str_replace('    AND H_発注F.部門CD = :bumonCode', '', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->kigyoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        if (!$allBumon) {
            $stmt->bindIntValue('bumonCode', $bumonCode);
        }
        $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
        $stmt->bindIntValue('deliveryBumonCode', $deliveryBumonCode);
        $stmt->bindIntValue('deliveryPatternCode', $deliveryPatternCode);
        $stmt->bindStrValue('nouhinDate', $nouhinDate);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('aspitId_2', $this->getAspitID());
        $stmt->bindStrValue('createDate_1', $createDateTime);
        $stmt->bindStrValue('createDate_2', $createDateTime);
        $stmt->bindStrValue('createDate_3', $createDateTime);
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * 店休日レコード存在チェック処理（店休日か否かの判定用）。
     *
     * @param string $tenpoCode  店舗CD
     * @param string $targetDate 指定年月日（yyyy/MM/dd）
     * @return bool [M_店休日]にレコードが存在する場合true
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistTenpoHoliday(string $tenpoCode, string $targetDate): bool
    {
        $targetYear = date_create_immutable($targetDate)->format('Y');
        $key = 'T' . $tenpoCode . '-Y' . $targetYear;
        if (array_key_exists($key, $this->listOfTenpoHoliday)) {
            $listOfTenpoHoliday = $this->listOfTenpoHoliday[$key];
        } else {
            //キャッシュ追加必要
            //SQL構築
            $sql = <<<SQL
SELECT [年月日] FROM [M_店休日] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
 AND [店舗CD] = :tenpoCode
 AND [年月日] BETWEEN :targetDateF AND :targetDateT
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $this->kigyoCode);
            $stmt->bindIntValue('tenpoCode', $tenpoCode);
            $stmt->bindStrValue('targetDateF', $targetYear . '/01/01');
            $stmt->bindStrValue('targetDateT', $targetYear . '/12/31');
            //１項目の全行取得
            $listOfTenpoHoliday = $stmt->selectFirstCol();
            //キャッシュに保持
            $this->listOfTenpoHoliday[$key] = $listOfTenpoHoliday;
        }
        //キャッシュを元に判定
        return in_array($targetDate, $listOfTenpoHoliday);
    }

    /**
     * 祝祭日レコード存在チェック処理（祝祭日か否かの判定用）。
     *
     * @param string $targetDate 指定年月日（yyyy/MM/dd）
     * @return bool [M_祝祭日]にレコードが存在する場合true
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistPublicHoliday(string $targetDate)
    {
        $targetYear = date_create_immutable($targetDate)->format('Y');
        $key = 'Y' . $targetYear;
        if (array_key_exists($key, $this->listOfPublicHoliday)) {
            $listOfPublicHoliday = $this->listOfPublicHoliday[$key];
        } else {
            //キャッシュ追加必要
            //SQL構築
            $sql = <<<SQL
SELECT [年月日] FROM [M_祝祭日] WITH(NOLOCK)
 WHERE [年月日] BETWEEN :targetDateF AND :targetDateT
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('targetDateF', $targetYear . '/01/01');
            $stmt->bindStrValue('targetDateT', $targetYear . '/12/31');
            //１項目の全行取得
            $listOfPublicHoliday = $stmt->selectFirstCol();
            //キャッシュに保持
            $this->listOfPublicHoliday[$key] = $listOfPublicHoliday;
        }
        //キャッシュを元に判定
        return in_array($targetDate, $listOfPublicHoliday);
    }
    //endregion

    //region 更新系処理メソッド
    /**
     * [WH_発注入力更新2018]による[H_発注F]の更新処理。
     *
     * ※週間発注・売上予測発注などテーブルが違う場合は画面別DAOで実装する。
     *
     * @param string $tenpoCode           店舗CD。
     * @param bool   $allBumon            全部門の場合true。
     * @param string $bumonCode           部門CD。
     * @param string $shiiresakiCode      仕入先CD。
     * @param string $deliveryBumonCode   配送部門CD。
     * @param string $deliveryPatternCode 配送パターンCD。
     * @param string $nouhinDate          納品日（yyyy/MM/dd）。
     * @param string $createDateTime      ワーク作成日時（yyyy/MM/dd HH:mm:ss）。
     * @param string $updateDateTime      データ更新日時（yyyy/MM/dd HH:mm:ss）。
     * @return int 更新レコード数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateHacchuF(string $tenpoCode, bool $allBumon, string $bumonCode, string $shiiresakiCode, string $deliveryBumonCode, string $deliveryPatternCode, string $nouhinDate, string $createDateTime, string $updateDateTime): int
    {

        //更新対象データ取得
        $sql = <<<SQL
MERGE INTO H_発注F AS A
 USING (SELECT WK_実績.発注ID AS ID
             , WK.営業所CD
        	 , CASE WHEN WK.指定科目CD = WK.科目CD
        	        THEN 0
        			ELSE WK.指定科目CD
        	    END AS 科目CD
        	 , WK_実績.企業食材CD
        	 , WK_実績.発注量 AS 発注数量
        	 , CEILING(WK.単価 * WK.入数 * WK_実績.発注量) AS 発注金額
        	 , WK_実績.摘要CD
        	 , WK_実績.摘要文言
        	 , WK_実績.部門CD
        	 , WK.発注日
        	 , WK_実績.使用日
        	 , WK_実績.小分け行番号
          FROM (SELECT 発注ID
                     , 部門CD
                     , 使用日
                	 , 指定科目CD
                     , 企業食材CD
                     , ISNULL(発注量, 0) AS [発注量]
                     , 摘要CD
                	 , 摘要文言
                	 , 1 AS 小分け行番号
                  FROM WH_発注入力更新2018_実績
                 WHERE 作成日時 = :createDate_1
                   AND AspitID = :aspitId_1
                   AND 企業CD = :kigyoCode_1
                   AND 店舗CD = :tenpoCode_1
                   AND 部門CD = CASE WHEN :zenBumonFlag_1 = 0 THEN :bumonCode_1 ELSE 部門CD END
                   AND 納品日 = :nouhinDate_1
                   AND 仕入先CD = :shiiresakiCode_1
                   AND 配送部門CD = :deliveryBumonCode_1
                   AND 配送ﾊﾟﾀｰﾝCD = :deliveryPatternCode_1
                   AND (   ([発注ID] = -1 AND [発注量] <> 0)
                        OR ([発注ID] <> -1 AND [更新ﾌﾗｸﾞ] = 1)
                        OR ([発注ID] <> -1 AND [摘要更新ﾌﾗｸﾞ] = 1)
                        OR ([発注ID] <> -1 AND [使用日] <> [検索時使用日])
                       )
                 UNION 
                SELECT 発注ID
                     , 部門CD
                     , 使用日
                	 , 指定科目CD
                     , 企業食材CD
                     , ISNULL(発注量, 0) AS [発注量]
                     , 摘要CD
                	 , 摘要文言
                	 , 小分け行番号
                  FROM WH_発注入力更新2018_小分け追加行
                 WHERE 作成日時 = :createDate_2
                   AND AspitID = :aspitId_2
                   AND 企業CD = :kigyoCode_2
                   AND 店舗CD = :tenpoCode_2
                   AND 部門CD = CASE WHEN :zenBumonFlag_2 = 0 THEN :bumonCode_2 ELSE 部門CD END
                   AND 納品日 = :nouhinDate_2
                   AND 仕入先CD = :shiiresakiCode_2
                   AND 配送部門CD = :deliveryBumonCode_2
                   AND 配送ﾊﾟﾀｰﾝCD = :deliveryPatternCode_2
                   AND (   ([発注ID] = -1 AND [発注量] <> 0)
                        OR ([発注ID] <> -1 AND [更新ﾌﾗｸﾞ] = 1)
                        OR ([発注ID] <> -1 AND [摘要更新ﾌﾗｸﾞ] = 1)
                        OR ([発注ID] <> -1 AND [使用日] <> [検索時使用日])
                       )
               ) WK_実績
          LEFT JOIN
               WH_発注入力更新2018 AS WK
            ON WK.作成日時 = :createDate_3
           AND WK.AspitID = :aspitId_3
           AND WK.企業CD = :kigyoCode_3
           AND WK.店舗CD = :tenpoCode_3
           AND WK.部門CD = WK_実績.部門CD
           AND WK.納品日 = :nouhinDate_3
           AND WK.指定科目CD = WK_実績.指定科目CD
           AND WK.企業食材CD = WK_実績.企業食材CD
           AND WK.仕入先CD = :shiiresakiCode_3
           AND WK.配送部門CD = :deliveryBumonCode_3
           AND WK.配送ﾊﾟﾀｰﾝCD = :deliveryPatternCode_3
	   ) AS B
    ON A.ID = B.ID
  WHEN MATCHED THEN
UPDATE
   SET 発注日 = B.発注日
     , 実施日 = B.使用日
	 , 発注数量 = B.発注数量
	 , 発注金額 = B.発注金額
	 , 摘要CD = B.摘要CD
	 , 摘要文言 = B.摘要文言
	 , ﾕｰｻﾞID = :userId_1
	 , 更新日付 = :updateDate_1
  WHEN NOT MATCHED THEN
INSERT 
     ( [企業CD]
     , [店舗CD]
     , [部門CD]
     , [仕入先CD]
     , [営業所CD]
     , [本部配送部門CD]
     , [配送ﾊﾟﾀｰﾝCD]
     , [発注日]
     , [納品日]
	 , [実施日]
     , [科目CD]
     , [企業食材CD]
     , [発注数量]
     , [発注金額]
     , [摘要CD]
     , [摘要文言]
     , [ﾕｰｻﾞID]
     , [更新日付]
     , [小分け行番号]
	 )
VALUES
	 ( :kigyoCode_4
     , :tenpoCode_4
     , B.[部門CD]
     , :shiiresakiCode_4
     , B.[営業所CD]
     , :deliveryBumonCode_4
     , :deliveryPatternCode_4
     , B.[発注日]
     , :nouhinDate_4
     , B.[使用日]
     , B.[科目CD]
     , B.[企業食材CD]
     , B.[発注数量]
     , B.[発注金額]
     , B.[摘要CD]
     , B.[摘要文言]
     , :userId_2
     , :updateDate_2
     , B.[小分け行番号]
	 );
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDate_1', $createDateTime);
        $stmt->bindStrValue('createDate_2', $createDateTime);
        $stmt->bindStrValue('createDate_3', $createDateTime);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('aspitId_2', $this->getAspitID());
        $stmt->bindStrValue('aspitId_3', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode_1', $this->kigyoCode);
        $stmt->bindIntValue('kigyoCode_2', $this->kigyoCode);
        $stmt->bindIntValue('kigyoCode_3', $this->kigyoCode);
        $stmt->bindIntValue('kigyoCode_4', $this->kigyoCode);
        $stmt->bindIntValue('tenpoCode_1', $tenpoCode);
        $stmt->bindIntValue('tenpoCode_2', $tenpoCode);
        $stmt->bindIntValue('tenpoCode_3', $tenpoCode);
        $stmt->bindIntValue('tenpoCode_4', $tenpoCode);
        $stmt->bindIntValue('zenBumonFlag_1', $allBumon ? 1 : 0);
        $stmt->bindIntValue('zenBumonFlag_2', $allBumon ? 1 : 0);
        $stmt->bindIntValue('bumonCode_1', $bumonCode);
        $stmt->bindIntValue('bumonCode_2', $bumonCode);
        $stmt->bindStrValue('nouhinDate_1', $nouhinDate);
        $stmt->bindStrValue('nouhinDate_2', $nouhinDate);
        $stmt->bindStrValue('nouhinDate_3', $nouhinDate);
        $stmt->bindStrValue('nouhinDate_4', $nouhinDate);
        $stmt->bindIntValue('shiiresakiCode_1', $shiiresakiCode);
        $stmt->bindIntValue('shiiresakiCode_2', $shiiresakiCode);
        $stmt->bindIntValue('shiiresakiCode_3', $shiiresakiCode);
        $stmt->bindIntValue('shiiresakiCode_4', $shiiresakiCode);
        $stmt->bindIntValue('deliveryBumonCode_1', $deliveryBumonCode);
        $stmt->bindIntValue('deliveryBumonCode_2', $deliveryBumonCode);
        $stmt->bindIntValue('deliveryBumonCode_3', $deliveryBumonCode);
        $stmt->bindIntValue('deliveryBumonCode_4', $deliveryBumonCode);
        $stmt->bindIntValue('deliveryPatternCode_1', $deliveryPatternCode);
        $stmt->bindIntValue('deliveryPatternCode_2', $deliveryPatternCode);
        $stmt->bindIntValue('deliveryPatternCode_3', $deliveryPatternCode);
        $stmt->bindIntValue('deliveryPatternCode_4', $deliveryPatternCode);
        $stmt->bindStrValue('userId_1', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('userId_2', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDate_1', $updateDateTime);
        $stmt->bindStrValue('updateDate_2', $updateDateTime);

        //SQL実行
        return $stmt->executeSql();
    }
    //endregion
}
