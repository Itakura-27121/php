<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Api\Dao;

//インポート
use App\Common\Dao\AspitStatement;
use App\Common\Enum\Food\Hacchu\DeliveryType;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitUnexpectedException;
use App\Common\Exception\AspitUnimplementedException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;


/**
 * 「発注分類」セレクトボックス・検索レイヤ用のDAOクラス。
 *
 * このクラスの修正時は以下ファイルも更新すること！！
 * ・doc\セレクトボックス・検索レイヤ共通部品の個別パラメータ\hacchuBunrui.md
 *
 * メモ：現状、発注入力系のみから使用されることを想定している。
 * 店舗発注分類や業態発注分類が必要になった場合、
 * SelectboxHacchuBunruiDaoをextendsして「SelectboxTenpoHacchuBunruiDao」のように作成すること。
 *
 * @category DataAccessObject
 * @version  Rev 18.2.6   No.17_086  発注支援機能改修(s-822) 新規作成 by 吉村
 */
class SelectboxHacchuBunruiDao extends BaseSelectboxDao
{
    /** 全て(選択無し、店舗発注分類、業態発注分類、オーダーブック未登録食材、オーダーブック登録済み食材) */
    protected const OUTPUT_TYPE_ALL = '0';
    /** オーダーブック追加用 */
    protected const OUTPUT_TYPE_ADD_ORDER_BOOK = '1';
    /** オーダーブック関連項目出力なし(選択無し、店舗発注分類、業態発注分類) */
    protected const OUTPUT_TYPE_NO_ORDER_BOOK = '2';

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
     * 「発注分類」リストデータ存在チェック処理。
     *
     * @param array $criteria 検索条件
     *                        [
     *                        'outputType'           =>'0：全て、1：オーダーブック追加用、2：オーダーブック関連項目出力なし'
     *                        'contentNoSelect'      =>'1:「全ての発注分類」を出力（[M_発注ｺﾝﾄﾛｰﾙ].[発注分類表示内容_選択なし]）',
     *                        'contentRegistered'    =>'1:「オーダーブック未登録食材」を出力（[M_発注ｺﾝﾄﾛｰﾙ].[発注分類表示内容_未登録]）',
     *                        'contentUnregistered'  =>'1:「オーダーブック登録済み全食材」を出力（[M_発注ｺﾝﾄﾛｰﾙ].[発注分類表示内容_全食材]）',
     *                        'contentPerShiiresaki' =>'1:仕入先ごとの発注分類表示（[M_発注ｺﾝﾄﾛｰﾙ].[発注分類表示制御使用ﾌﾗｸﾞ_仕入先]）',
     *                        'contentPerBumon'      =>'1:部門ごとの発注分類表示  （[M_発注ｺﾝﾄﾛｰﾙ].[発注分類表示制御使用ﾌﾗｸﾞ_部門]）',
     *                        'tenpoCode'            =>'店舗CD',
     *                        'bumonCode'            =>'部門CD',
     *                        'shiiresakiCode'       =>'仕入先CD',
     *                        'deliveryType'         =>'1:仕入先配送 or 2:配送部門配送 or 9:全て'
     *                        ]
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistList(array $criteria): bool
    {
        //プリペアドステートメント
        $stmt = $this->createStatement($criteria);

        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * 「発注分類」セレクトボックス用リストデータ取得処理。
     *
     * @param array $criteria 検索条件
     *                        [
     *                        'outputType'           =>'0：全て、1：オーダーブック追加用、2：オーダーブック関連項目出力なし'
     *                        'contentNoSelect'      =>'1:「全ての発注分類」を出力（[M_発注ｺﾝﾄﾛｰﾙ].[発注分類表示内容_選択なし]）',
     *                        'contentRegistered'    =>'1:「オーダーブック未登録食材」を出力（[M_発注ｺﾝﾄﾛｰﾙ].[発注分類表示内容_未登録]）',
     *                        'contentUnregistered'  =>'1:「オーダーブック登録済み全食材」を出力（[M_発注ｺﾝﾄﾛｰﾙ].[発注分類表示内容_全食材]）',
     *                        'contentPerShiiresaki' =>'1:仕入先ごとの発注分類表示（[M_発注ｺﾝﾄﾛｰﾙ].[発注分類表示制御使用ﾌﾗｸﾞ_仕入先]）',
     *                        'contentPerBumon'      =>'1:部門ごとの発注分類表示  （[M_発注ｺﾝﾄﾛｰﾙ].[発注分類表示制御使用ﾌﾗｸﾞ_部門]）',
     *                        'tenpoCode'            =>'店舗CD',
     *                        'bumonCode'            =>'部門CD',
     *                        'shiiresakiCode'       =>'仕入先CD',
     *                        'deliveryType'         =>'1:仕入先配送 or 2:配送部門配送 or 9:全て'
     *                        ]
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectList(array $criteria): array
    {
        //プリペアドステートメント
        $stmt = $this->createStatement($criteria);

        //複数項目取得（※結果データの詰め替え無し）
        return $stmt->selectArrayData();
    }

    /**
     * 「発注分類」検索レイヤ用リストデータ取得処理。
     *
     * @param array      $criteria   検索条件
     *                               [
     *                               'outputType'           =>'0：全て、1：オーダーブック追加用、2：オーダーブック関連項目出力なし'
     *                               'contentNoSelect'      =>'1:「全ての発注分類」を出力（[M_発注ｺﾝﾄﾛｰﾙ].[発注分類表示内容_選択なし]）',
     *                               'contentRegistered'    =>'1:「オーダーブック未登録食材」を出力（[M_発注ｺﾝﾄﾛｰﾙ].[発注分類表示内容_未登録]）',
     *                               'contentUnregistered'  =>'1:「オーダーブック登録済み全食材」を出力（[M_発注ｺﾝﾄﾛｰﾙ].[発注分類表示内容_全食材]）',
     *                               'contentPerShiiresaki' =>'1:仕入先ごとの発注分類表示（[M_発注ｺﾝﾄﾛｰﾙ].[発注分類表示制御使用ﾌﾗｸﾞ_仕入先]）',
     *                               'contentPerBumon'      =>'1:部門ごとの発注分類表示  （[M_発注ｺﾝﾄﾛｰﾙ].[発注分類表示制御使用ﾌﾗｸﾞ_部門]）',
     *                               'tenpoCode'            =>'店舗CD',
     *                               'bumonCode'            =>'部門CD',
     *                               'shiiresakiCode'       =>'仕入先CD',
     *                               'deliveryType'         =>'1:仕入先配送 or 2:配送部門配送 or 9:全て'
     *                               ]
     * @param PagingItem $pagingData ページネーション用
     * @return PagingItem
     * @throws AspitException DBエラー発生時
     */
    public function selectPageData(array $criteria, PagingItem $pagingData): PagingItem
    {
        //当面未実装
        throw new AspitUnimplementedException();
    }

    /**
     * プリペアドステートメントの作成処理。
     *
     * @param array $criteria 検索条件
     *                        [
     *                        'outputType'           =>'0：全て、1：オーダーブック追加用、2：オーダーブック関連項目出力なし'
     *                        'contentNoSelect'      =>'1:「指定なし」を出力、2:「全ての発注分類」を出力（[M_発注ｺﾝﾄﾛｰﾙ].[発注分類表示内容_選択なし]）',
     *                        'contentRegistered'    =>'1:「オーダーブック未登録食材」を出力（[M_発注ｺﾝﾄﾛｰﾙ].[発注分類表示内容_未登録]）',
     *                        'contentUnregistered'  =>'1:「オーダーブック登録済み全食材」を出力（[M_発注ｺﾝﾄﾛｰﾙ].[発注分類表示内容_全食材]）',
     *                        'contentPerShiiresaki' =>'1:仕入先ごとの発注分類表示（[M_発注ｺﾝﾄﾛｰﾙ].[発注分類表示制御使用ﾌﾗｸﾞ_仕入先]）',
     *                        'contentPerBumon'      =>'1:部門ごとの発注分類表示  （[M_発注ｺﾝﾄﾛｰﾙ].[発注分類表示制御使用ﾌﾗｸﾞ_部門]）',
     *                        'tenpoCode'            =>'店舗CD',
     *                        'bumonCode'            =>'部門CD',
     *                        'shiiresakiCode'       =>'仕入先CD',
     *                        'deliveryType'         =>'1:仕入先配送 or 2:配送部門配送 or 9:全て'
     *                        ]
     * @return AspitStatement プリペアドステートメントクラスのオブジェクト。
     * @throws AspitUnexpectedException 未サポートの呼び出しが実行された場合
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function createStatement(array $criteria): AspitStatement
    {
        //条件のデフォルト値をマージ
        $criteria += [
            'outputType'           => '0',
            'contentNoSelect'      => '1',
            'contentUnregistered'  => '1',
            'contentRegistered'    => '1',
            'contentPerBumon'      => '0',
            'contentPerShiiresaki' => '0',
            'tenpoCode'            => 0,
            'bumonCode'            => 0,
            'shiiresakiCode'       => 0,
            'deliveryType'         => DeliveryType::ALL,
        ];

        //利用可否確認
        switch ($this->getAspitSession()->workUserType()) {
            case UserType::HONBU:
            case UserType::TENPO:
            case UserType::SVR:
                //OK（Rev 18.2.6に実装）
                break;
            default:
                //他（管理者・仕入先・メーカー）はサポート無し
                throw new AspitUnexpectedException();
        }

        //条件の詳細確認

        //SQL構築
        $sqlList = [];
        if ($criteria['contentNoSelect'] && $criteria['outputType'] !== self::OUTPUT_TYPE_ADD_ORDER_BOOK) {
            //『選択無し』
            $sqlList[] = <<<SQL
SELECT
  0 AS [code]
, '0' AS [value]
, CASE WHEN :contentNoSelect = 1 THEN '指定なし' ELSE '全ての発注分類' END AS [name]
, 0 AS sortOrder
SQL;
        }
        {
            //『店舗発注分類』
            $sqlList[] = $this->createStatementHacchuBunruiOfTenpo($criteria);
        }
        if ($criteria['outputType'] !== self::OUTPUT_TYPE_ADD_ORDER_BOOK) {
            //『業態発注分類』
            $sqlList[] = $this->createStatementHacchuBunruiOfGyotai($criteria);
        }
        if ($criteria['contentUnregistered'] && $criteria['outputType'] !== self::OUTPUT_TYPE_ADD_ORDER_BOOK && $criteria['outputType'] !== self::OUTPUT_TYPE_NO_ORDER_BOOK) {
            //『オーダーブック未登録食材』
            $sqlList[] = <<<SQL
SELECT
  99998 AS [code]
, '0999998' AS [value]
, 'オーダーブック未登録食材' AS [name]
, 3099998 AS sortOrder
SQL;
        }
        if ($criteria['contentRegistered'] && $criteria['outputType'] !== self::OUTPUT_TYPE_ADD_ORDER_BOOK && $criteria['outputType'] !== self::OUTPUT_TYPE_NO_ORDER_BOOK) {
            //『オーダーブック未登録食材』
            $sqlList[] = <<<SQL
SELECT
  99999 AS [code]
, '0999999' AS [value]
, 'オーダーブック登録済み食材' AS [name]
, 4099999 AS sortOrder
SQL;
        }
        $sql = implode(' UNION ALL ', $sqlList) . ' ORDER BY sortOrder';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        if ($criteria['contentNoSelect'] && $criteria['outputType'] !== self::OUTPUT_TYPE_ADD_ORDER_BOOK) {
            $stmt->bindIntValue('contentNoSelect', $criteria['contentNoSelect']);
        }
        $aspitSession = $this->getAspitSession();
        {
            //『店舗発注分類』
            $stmt->bindIntValue('kigyoCode_11', $aspitSession->workComCode());
            if ($criteria['tenpoCode'] > 0) {
                $stmt->bindIntValue('tenpoCode_11', $criteria['tenpoCode']);
            }
            if ($criteria['contentPerBumon'] && $criteria['bumonCode'] > 0 && $criteria['bumonCode'] < 10000) {
                $stmt->bindIntValue('bumonCode_11', $criteria['bumonCode']);
            }
            if ($criteria['contentPerShiiresaki'] && $criteria['deliveryType'] === DeliveryType::SHIIRESAKI && $criteria['shiiresakiCode'] > 0) {
                $stmt->bindIntValue('shiiresakiCode_11', $criteria['shiiresakiCode']);
            }
        }
        if ($criteria['outputType'] !== self::OUTPUT_TYPE_ADD_ORDER_BOOK) {
            //『業態発注分類』
            $stmt->bindIntValue('kigyoCode_21', $aspitSession->workComCode());
            if ($criteria['tenpoCode'] > 0) {
                $stmt->bindIntValue('tenpoCode_21', $criteria['tenpoCode']);
            }
            if ($criteria['contentPerBumon'] && $criteria['bumonCode'] > 0 && $criteria['bumonCode'] < 10000) {
                $stmt->bindIntValue('bumonCode_21', $criteria['bumonCode']);
            }
            if ($criteria['contentPerShiiresaki'] && $criteria['deliveryType'] === DeliveryType::SHIIRESAKI && $criteria['shiiresakiCode'] > 0) {
                $stmt->bindIntValue('shiiresakiCode_21', $criteria['shiiresakiCode']);
            }
        }
        return $stmt;
    }

    /**
     * 店舗発注分類を抽出するSQLを返却する。
     *
     * @param array $criteria 検索条件
     *                        [
     *                        'outputType'           =>'0：全て、1：オーダーブック追加用、2：オーダーブック関連項目出力なし'
     *                        'contentPerBumon'      =>'1:部門ごとの発注分類表示  （[M_発注ｺﾝﾄﾛｰﾙ].[発注分類表示制御使用ﾌﾗｸﾞ_部門]）',
     *                        'contentPerShiiresaki' =>'1:仕入先ごとの発注分類表示（[M_発注ｺﾝﾄﾛｰﾙ].[発注分類表示制御使用ﾌﾗｸﾞ_仕入先]）',
     *                        'tenpoCode'            =>'店舗CD',
     *                        'bumonCode'            =>'部門CD',
     *                        'shiiresakiCode'       =>'仕入先CD',
     *                        'deliveryType'         =>'1:仕入先配送 or 2:配送部門配送 or 9:全て'
     *                        ]
     * @return string 店舗発注分類を抽出するSQL
     */
    protected function createStatementHacchuBunruiOfTenpo(array $criteria): string
    {
        $sql = <<<SQL
SELECT
  発注分類マスタ.[発注分類CD] AS [code]
, '0' + CONVERT(VARCHAR, ISNULL(CASE WHEN [M_発注分類制御_店舗].[OB制御区分] = 2 THEN 9 ELSE [M_発注分類制御_店舗].[OB制御区分] END, 0)) + RIGHT('0000' + CONVERT(VARCHAR, 発注分類マスタ.[発注分類CD]),5) AS [value]
, 発注分類マスタ.[発注分類名称] AS [name]
, 1000000 + 発注分類マスタ.[発注分類CD] AS sortOrder
  FROM [M_発注分類] AS 発注分類マスタ WITH(NOLOCK)
  LEFT JOIN [M_発注分類制御_店舗] WITH(NOLOCK)
    ON [M_発注分類制御_店舗].[企業CD] = 発注分類マスタ.[企業CD]
   AND [M_発注分類制御_店舗].[店舗CD] = 発注分類マスタ.[店舗CD]
   AND [M_発注分類制御_店舗].[発注分類CD] = 発注分類マスタ.[発注分類CD]
 WHERE 発注分類マスタ.[企業CD] = :kigyoCode_11
   AND 発注分類マスタ.[店舗CD] = :tenpoCode_11
   AND 発注分類マスタ.[使用開始日] <= CONVERT(VARCHAR, GETDATE(), 111)
   AND 発注分類マスタ.[使用終了日] >= CONVERT(VARCHAR, GETDATE(), 111)
   AND 発注分類マスタ.[使用区分] IN (0, 1)
SQL;

        if (!($criteria['tenpoCode'] > 0)) {
            $sql = str_replace('AND 発注分類マスタ.[店舗CD] = :tenpoCode_11', '', $sql);
        }
        if ($criteria['outputType'] === self::OUTPUT_TYPE_ADD_ORDER_BOOK && $this->getAspitSession()->workUserType() === UserType::TENPO) {
            $sql .= ' AND ISNULL([M_発注分類制御_店舗].[OB制御区分], 0) = 0';
        }
        if ($criteria['contentPerBumon'] && $criteria['bumonCode'] > 0 && $criteria['bumonCode'] < 10000) {
            //「部門ごとの発注分類表示:あり」かつ部門CDの指定がある場合、『部門別表示制御』を加味する
            $sql .= <<<PARTS
   AND EXISTS
   (SELECT * FROM [M_部門発注分類選択] WITH(NOLOCK)
    WHERE [M_部門発注分類選択].[企業CD] = 発注分類マスタ.[企業CD]
      AND [M_部門発注分類選択].[店舗CD] = 発注分類マスタ.[店舗CD]
      AND [M_部門発注分類選択].[発注分類CD] = 発注分類マスタ.[発注分類CD]
      AND [M_部門発注分類選択].[業店判断ﾌﾗｸﾞ] = 1
      AND [M_部門発注分類選択].[部門CD] = :bumonCode_11
   )
PARTS;
        }
        if ($criteria['contentPerShiiresaki'] && $criteria['deliveryType'] === DeliveryType::SHIIRESAKI && $criteria['shiiresakiCode'] > 0) {
            //「仕入先ごとの発注分類表示:あり」かつ仕入先CDの指定がある場合、『仕入先別表示制御』を加味する
            $sql .= <<<PARTS
   AND EXISTS 
   (SELECT * FROM [M_発注分類選択] WITH(NOLOCK)
    WHERE [M_発注分類選択].[企業CD] = 発注分類マスタ.[企業CD]
      AND [M_発注分類選択].[店舗CD] = 発注分類マスタ.[店舗CD]
      AND [M_発注分類選択].[発注分類CD] = 発注分類マスタ.[発注分類CD]
      AND [M_発注分類選択].[業店判断ﾌﾗｸﾞ] = 1
      AND [M_発注分類選択].[仕入先CD] = :shiiresakiCode_11
   )
PARTS;
        }
        return $sql;
    }

    /**
     * 業態発注分類を抽出するSQLを返却する。
     *
     * @param array $criteria 検索条件
     *                        [
     *                        'outputType'           =>'0：全て、1：オーダーブック追加用、2：オーダーブック関連項目出力なし'
     *                        'contentPerShiiresaki' =>'1:仕入先ごとの発注分類表示（[M_発注ｺﾝﾄﾛｰﾙ].[発注分類表示制御使用ﾌﾗｸﾞ_仕入先]）',
     *                        'contentPerBumon'      =>'1:部門ごとの発注分類表示  （[M_発注ｺﾝﾄﾛｰﾙ].[発注分類表示制御使用ﾌﾗｸﾞ_部門]）',
     *                        'tenpoCode'            =>'店舗CD',
     *                        'bumonCode'            =>'部門CD',
     *                        'shiiresakiCode'       =>'仕入先CD',
     *                        'deliveryType'         =>'1:仕入先配送 or 2:配送部門配送 or 9:全て'
     *                        ]
     * @return string 業態発注分類を抽出するSQL
     */
    protected function createStatementHacchuBunruiOfGyotai(array $criteria)
    {
        $sql = <<<SQL
SELECT DISTINCT
  発注分類マスタ.[発注分類CD] AS [code]
, '19' + RIGHT('0000' + CONVERT(VARCHAR, 発注分類マスタ.[発注分類CD]),5) AS [value]
, '(業態)' + 発注分類マスタ.[発注分類名称] AS [name]
, 2000000 + 発注分類マスタ.[発注分類CD] AS sortOrder
  FROM [M_業態発注分類] AS 発注分類マスタ WITH(NOLOCK)
 INNER JOIN [M_店舗] WITH(NOLOCK)
    ON [M_店舗].[企業CD] = 発注分類マスタ.[企業CD]
   AND [M_店舗].[業態CD] = 発注分類マスタ.[業態CD]
 WHERE [M_店舗].[企業CD] = :kigyoCode_21
   AND [M_店舗].[店舗CD] = :tenpoCode_21
   AND 発注分類マスタ.[使用開始日] <= CONVERT(VARCHAR, GETDATE(), 111)
   AND 発注分類マスタ.[使用終了日] >= CONVERT(VARCHAR, GETDATE(), 111)
   AND 発注分類マスタ.[使用区分] IN (0, 1)
SQL;

        if ($criteria['tenpoCode'] > 0) {
            $sql = str_replace('SELECT DISTINCT', 'SELECT', $sql);
        } else {
            $sql = str_replace('AND [M_店舗].[店舗CD] = :tenpoCode_21', '', $sql);
        }
        if ($criteria['contentPerBumon'] && $criteria['bumonCode'] > 0 && $criteria['bumonCode'] < 10000) {
            //「部門ごとの発注分類表示:あり」かつ部門CDの指定がある場合、『部門別表示制御』を加味する
            $sql .= <<<PARTS
   AND EXISTS
   (SELECT * FROM [M_部門発注分類選択] WITH(NOLOCK)
    WHERE [M_部門発注分類選択].[企業CD] = [M_店舗].[企業CD]
      AND [M_部門発注分類選択].[店舗CD] = [M_店舗].[店舗CD]
      AND [M_部門発注分類選択].[発注分類CD] = 発注分類マスタ.[発注分類CD]
      AND [M_部門発注分類選択].[業店判断ﾌﾗｸﾞ] = 0
      AND [M_部門発注分類選択].[部門CD] = :bumonCode_21
   )
PARTS;
        }
        if ($criteria['contentPerShiiresaki'] && $criteria['deliveryType'] === DeliveryType::SHIIRESAKI && $criteria['shiiresakiCode'] > 0) {
            //「仕入先ごとの発注分類表示:あり」かつ仕入先CDの指定がある場合、『仕入先別表示制御』を加味する
            $sql .= <<<PARTS
   AND EXISTS 
   (SELECT * FROM [M_発注分類選択] WITH(NOLOCK)
    WHERE [M_発注分類選択].[企業CD] = [M_店舗].[企業CD]
      AND [M_発注分類選択].[店舗CD] = [M_店舗].[店舗CD]
      AND [M_発注分類選択].[発注分類CD] = 発注分類マスタ.[発注分類CD]
      AND [M_発注分類選択].[業店判断ﾌﾗｸﾞ] = 0
      AND [M_発注分類選択].[仕入先CD] = :shiiresakiCode_21
   )
PARTS;
        }
        return $sql;
    }


    /**
     * セレクトボックス用デフォルト値取得処理。
     *
     * @param array $criteria 検索条件
     *                        [
     *                        'outputType'           =>'0：全て、1：オーダーブック追加用、2：オーダーブック関連項目出力なし'
     *                        'contentNoSelect'      =>'1:「全ての発注分類」を出力（[M_発注ｺﾝﾄﾛｰﾙ].[発注分類表示内容_選択なし]）',
     *                        'contentRegistered'    =>'1:「オーダーブック未登録食材」を出力（[M_発注ｺﾝﾄﾛｰﾙ].[発注分類表示内容_未登録]）',
     *                        'contentUnregistered'  =>'1:「オーダーブック登録済み全食材」を出力（[M_発注ｺﾝﾄﾛｰﾙ].[発注分類表示内容_全食材]）',
     *                        'contentPerShiiresaki' =>'1:仕入先ごとの発注分類表示（[M_発注ｺﾝﾄﾛｰﾙ].[発注分類表示制御使用ﾌﾗｸﾞ_仕入先]）',
     *                        'contentPerBumon'      =>'1:部門ごとの発注分類表示  （[M_発注ｺﾝﾄﾛｰﾙ].[発注分類表示制御使用ﾌﾗｸﾞ_部門]）',
     *                        'defaultValue'         =>'発注分類CD初期値'
     *                        'beforeValue'          =>'発注分類CD前回選択値'
     *                        'defaultSavedValue'    =>'既定発注分類CD'
     *                        'tenpoCode'            =>'店舗CD',
     *                        'bumonCode'            =>'部門CD',
     *                        'shiiresakiCode'       =>'仕入先CD',
     *                        'deliveryType'         =>'1:仕入先配送 or 2:配送部門配送 or 9:全て'
     *                        ]
     * @param array $data     セレクトボックス用リストデータ
     * @return string デフォルト値の指定がある場合、'null'以外。
     */
    public function selectDefaultValue(array $criteria, array $data): string
    {
        if (!$data) {
            return 'null';
        }
        if (count($data) === 1) {
            return 'null';
        }
        //条件のデフォルト値をマージ
        $criteria += [
            'outputType'           => '0',
            'contentNoSelect'      => '1',
            'contentUnregistered'  => '1',
            'contentRegistered'    => '1',
            'contentPerBumon'      => '0',
            'contentPerShiiresaki' => '0',
            'defaultValue'         => '',
            'beforeValue'          => '',
            'defaultSavedValue'    => '',
            'tenpoCode'            => 0,
            'bumonCode'            => 0,
            'shiiresakiCode'       => 0,
            'deliveryType'         => DeliveryType::ALL,
        ];
        if ($criteria['contentPerShiiresaki'] && $criteria['deliveryType'] === DeliveryType::SHIIRESAKI && $criteria['shiiresakiCode'] > 0 && $criteria['tenpoCode'] > 0) {
            //１．仕入先別設定の規定値を取得できれば、優先順位１
            $defaultValue = $this->selectDefaultValueForShiiresaki($criteria['tenpoCode'], $criteria['shiiresakiCode']);
            if ($defaultValue !== '') {
                foreach ($data as $item) {
                    if ($item['value'] === $defaultValue) {
                        return $defaultValue;
                    }
                }
            }
        }
        if ($criteria['beforeValue'] === '') {
            //２．初期処理の場合、発注分類CD初期値指定（０以外）があれば、優先順位２
            $defaultValue = $criteria['defaultValue'];
            if ($defaultValue > 0) {
                foreach ($data as $item) {
                    if ($item['value'] === $defaultValue) {
                        return $defaultValue;
                    }
                }
            }
        }
        {
            //３．既定発注分類CD指定（０以外）があれば、優先順位３
            $defaultValue = $criteria['defaultSavedValue'];
            if ($defaultValue > 0) {
                foreach ($data as $item) {
                    if ($item['value'] === $defaultValue) {
                        return $defaultValue;
                    }
                }
            }
        }
        if ($criteria['contentPerBumon'] && $criteria['bumonCode'] > 0 && $criteria['bumonCode'] < 10000 && $criteria['tenpoCode'] > 0) {
            //４．部門別設定の規定値を取得できれば、優先順位４
            $defaultValue = $this->selectDefaultValueForBumon($criteria['tenpoCode'], $criteria['bumonCode']);
            if ($defaultValue !== '') {
                foreach ($data as $item) {
                    if ($item['value'] === $defaultValue) {
                        return $defaultValue;
                    }
                }
            }
        }
        {
            //５．発注分類CD前回選択値があれば、優先順位５
            $defaultValue = $criteria['beforeValue'];
            if ($defaultValue !== '') {
                foreach ($data as $item) {
                    if ($item['value'] === $defaultValue) {
                        return $defaultValue;
                    }
                }
            }
        }
        //ここまでで初期値が定まらない場合、規定値を指定しない（セレクトボックスの先頭項目）

        return 'null';
    }

    /**
     * 仕入先別設定の規定値の取得処理。
     *
     * @param string $tenpoCode      店舗CD
     * @param string $shiiresakiCode 仕入先CD
     * @return string 仕入先別設定の規定値
     */
    private function selectDefaultValueForShiiresaki(string $tenpoCode, string $shiiresakiCode): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 CASE 発注分類選択.[業店判断ﾌﾗｸﾞ]
 WHEN 1
 THEN '0'
 + CONVERT(VARCHAR, ISNULL(CASE WHEN [M_発注分類制御_店舗].[OB制御区分] = 2 THEN 9 ELSE [M_発注分類制御_店舗].[OB制御区分] END, 0))
 + RIGHT('0000' + CONVERT(VARCHAR, 発注分類選択.[発注分類CD]),5)
 WHEN 0
 THEN '19' + RIGHT('0000' + CONVERT(VARCHAR, 発注分類選択.[発注分類CD]),5)
 ELSE ''
 END AS 既定値
 FROM [M_発注分類選択] AS 発注分類選択 WITH(NOLOCK)
 LEFT JOIN [M_発注分類制御_店舗] WITH(NOLOCK)
 ON [M_発注分類制御_店舗].[企業CD] = 発注分類選択.[企業CD]
 AND [M_発注分類制御_店舗].[店舗CD] = 発注分類選択.[店舗CD]
 AND [M_発注分類制御_店舗].[発注分類CD] = 発注分類選択.[発注分類CD]
 WHERE 発注分類選択.[企業CD] = :kigyoCode
 AND 発注分類選択.[店舗CD] = :tenpoCode
 AND 発注分類選択.[仕入先CD] = :shiiresakiCode
 AND 発注分類選択.[規定値ﾌﾗｸﾞ] = 1
SQL;
        try {//プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $aspitSession = $this->getAspitSession()->workComCode());
            $stmt->bindIntValue('tenpoCode', $tenpoCode);
            $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
            return $stmt->selectFirstData();
        } catch (AspitException $e) {
            return 'null';
        }
    }

    /**
     * 部門別設定の規定値の取得処理。
     *
     * @param string $tenpoCode 店舗CD
     * @param string $bumonCode 部門CD
     * @return string 部門別設定の規定値
     */
    private function selectDefaultValueForBumon(string $tenpoCode, string $bumonCode): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 CASE 発注分類選択.[業店判断ﾌﾗｸﾞ]
 WHEN 1
 THEN '0'
 + CONVERT(VARCHAR, ISNULL(CASE WHEN [M_発注分類制御_店舗].[OB制御区分] = 2 THEN 9 ELSE [M_発注分類制御_店舗].[OB制御区分] END, 0))
 + RIGHT('0000' + CONVERT(VARCHAR, 発注分類選択.[発注分類CD]),5)
 WHEN 0
 THEN '19' + RIGHT('0000' + CONVERT(VARCHAR, 発注分類選択.[発注分類CD]),5)
 ELSE ''
 END AS 既定値
 FROM [M_部門発注分類選択] AS 発注分類選択 WITH(NOLOCK)
 LEFT JOIN [M_発注分類制御_店舗] WITH(NOLOCK)
 ON [M_発注分類制御_店舗].[企業CD] = 発注分類選択.[企業CD]
 AND [M_発注分類制御_店舗].[店舗CD] = 発注分類選択.[店舗CD]
 AND [M_発注分類制御_店舗].[発注分類CD] = 発注分類選択.[発注分類CD]
 WHERE 発注分類選択.[企業CD] = :kigyoCode
 AND 発注分類選択.[店舗CD] = :tenpoCode
 AND 発注分類選択.[部門CD] = :bumonCode
 AND 発注分類選択.[規定値ﾌﾗｸﾞ] = 1
SQL;
        try {//プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $aspitSession = $this->getAspitSession()->workComCode());
            $stmt->bindIntValue('tenpoCode', $tenpoCode);
            $stmt->bindIntValue('bumonCode', $bumonCode);
            return $stmt->selectFirstData();
        } catch (AspitException $e) {
            return 'null';
        }
    }
}