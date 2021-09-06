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
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;

/**
 * 「配送パターン」セレクトボックス・検索レイヤ用のDAOクラス。
 *
 * このクラスの修正時は以下ファイルも更新すること！！
 * ・doc\セレクトボックス・検索レイヤ共通部品の個別パラメータ\deliveryPattern.md
 *
 * ★「配送パターン」の注意事項：「基本配送」は[配送ﾊﾟﾀｰﾝCD]=0
 *
 * メモ：現状、発注入力系のみから使用されることを想定している。
 * 「仕入先配送パターン」のみは「SelectboxShiiresakiDeliveryPatternDao」。
 *
 * @category DataAccessObject
 * @version  Rev 18.2.6   No.17_086  発注支援機能改修(s-822) 新規作成 by 吉村
 * @version  Rev 21.9.6   No.253 接続APサーバー切替り対応_ASP発注入力（s-1112） by 鈴木
 */
class SelectboxDeliveryPatternDao extends BaseSelectboxDao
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
     * 「配送パターン」リストデータ存在チェック処理。
     *
     * @param array $criteria 検索条件
     *                        [
     *                        'tenpoCode'              =>'店舗CD',
     *                        'deliveryType'           =>'1:仕入先配送 or 2:配送部門配送 or 9:全て'
     *                        'shiiresakiCode'         =>'仕入先CD',
     *                        'deliveryBumonCode'      =>'配送部門CD',
     *                        'baseDate'               =>'基準日（発注想定日）(yyyy/MM/dd)',
     *                        'createDateTimeOfThf100' =>'発注状況一覧作成日時'
     *                        'aspSessionID'           =>'発注状況一覧参照用SESSIONID'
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
     * 「配送パターン」セレクトボックス用リストデータ取得処理。
     *
     * ※「配送パターン」では、仕入先CDまたは配送部門CDが事実上必須となることに注意。
     *
     * @param array $criteria 検索条件
     *                        [
     *                        'tenpoCode'              =>'店舗CD',
     *                        'deliveryType'           =>'1:仕入先配送 or 2:配送部門配送 or 9:全て'
     *                        'shiiresakiCode'         =>'仕入先CD',
     *                        'deliveryBumonCode'      =>'配送部門CD',
     *                        'baseDate'               =>'基準日（発注想定日）(yyyy/MM/dd)',
     *                        'createDateTimeOfThf100' =>'発注状況一覧作成日時'
     *                        'aspSessionID'           =>'発注状況一覧参照用SESSIONID'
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
     * 「配送パターン」検索レイヤ用リストデータ取得処理。
     *
     * ※「配送パターン」では、仕入先CDまたは配送部門CDが事実上必須となることに注意。
     *
     * @param array      $criteria   検索条件
     *                               [
     *                               'tenpoCode'              =>'店舗CD',
     *                               'deliveryType'           =>'1:仕入先配送 or 2:配送部門配送 or 9:全て'
     *                               'shiiresakiCode'         =>'仕入先CD',
     *                               'deliveryBumonCode'      =>'配送部門CD',
     *                               'baseDate'               =>'基準日（発注想定日）(yyyy/MM/dd)',
     *                               'createDateTimeOfThf100' =>'発注状況一覧作成日時'
     *                               'aspSessionID'           =>'発注状況一覧参照用SESSIONID'
     *                               'codeFrom'               =>'配送ﾊﾟﾀｰﾝCD(From)',
     *                               'codeTo'                 =>'配送ﾊﾟﾀｰﾝCD(To)',
     *                               'name'                   =>'配送ﾊﾟﾀｰﾝ名称',
     *                               ]
     * @param PagingItem $pagingData ページネーション用
     * @return PagingItem
     * @throws AspitException DBエラー発生時
     */
    public function selectPageData(array $criteria, PagingItem $pagingData): PagingItem
    {
        //プリペアドステートメント
        $stmt = $this->createStatement($criteria);

        //ページ制御取得（※結果データの詰め替え無し）
        return $stmt->selectPageData($pagingData);
    }

    /**
     * プリペアドステートメントの作成処理。
     *
     * @param array $criteria        検索条件
     *                               [
     *                               'tenpoCode'              =>'店舗CD',
     *                               'deliveryType'           =>'1:仕入先配送 or 2:配送部門配送 or 9:全て'
     *                               'shiiresakiCode'         =>'仕入先CD',
     *                               'deliveryBumonCode'      =>'配送部門CD',
     *                               'baseDate'               =>'基準日（発注想定日）(yyyy/MM/dd)',
     *                               'createDateTimeOfThf100' =>'発注状況一覧作成日時'
     *                               'aspSessionID'           =>'発注状況一覧参照用SESSIONID'
     *                               'codeFrom'               =>'配送ﾊﾟﾀｰﾝCD(From)',
     *                               'codeTo'                 =>'配送ﾊﾟﾀｰﾝCD(To)',
     *                               'name'                   =>'配送ﾊﾟﾀｰﾝ名称',
     *                               ]
     * @return AspitStatement プリペアドステートメントクラスのオブジェクト。
     * @throws AspitUnexpectedException 未サポートの呼び出しが実行された場合
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function createStatement(array $criteria): AspitStatement
    {
        //条件のデフォルト値をマージ
        $criteria += [
            'tenpoCode'              => 0,
            'deliveryType'           => DeliveryType::ALL,
            'shiiresakiCode'         => 0,
            'deliveryBumonCode'      => 0,
            'baseDate'               => '9999/99/99',
            'createDateTimeOfThf100' => '',
            'aspSessionID'           => '',
            'codeFrom'               => 0,
            'codeTo'                 => 99999999,
            'name'                   => '',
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
        $sql = '';
        if ($criteria['deliveryType'] === DeliveryType::ALL || $criteria['deliveryType'] === DeliveryType::SHIIRESAKI) {
            //仕入先
            $sql .= $this->createSelectSqlShiiresaki($criteria);
        }
        if ($criteria['deliveryType'] === DeliveryType::ALL) {
            $sql .= ' UNION ALL ';
        }
        if ($criteria['deliveryType'] === DeliveryType::ALL || $criteria['deliveryType'] === DeliveryType::DELIVERY_BUMON) {
            //配送部門
            $sql .= $this->createSelectSqlDeliveryBumon($criteria);
        }
        $sql .= <<<PARTS
 ORDER BY
  deliveryType
, parentCode
, code
PARTS;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $aspitSession = $this->getAspitSession();
        if ($criteria['deliveryType'] === DeliveryType::ALL || $criteria['deliveryType'] === DeliveryType::SHIIRESAKI) {
            //仕入先配送パターン
            $stmt->bindIntValue('kigyoCode_01', $aspitSession->workComCode());
            $stmt->bindIntValue('kigyoCode_03', $aspitSession->workComCode());
            $stmt->bindIntValue('tenpoCode_01', $criteria['tenpoCode']);
            $stmt->bindIntValue('tenpoCode_02', $criteria['tenpoCode']);
            $stmt->bindIntValue('tenpoCode_03', $criteria['tenpoCode']);
            if ($criteria['shiiresakiCode'] > 0 && $criteria['shiiresakiCode'] < 999999999) {
                $stmt->bindIntValue('shiiresakiCode_01', $criteria['shiiresakiCode']);
            } else {
                $stmt->bindStrValue('baseDate_01', $criteria['baseDate']);
            }
            $stmt->bindIntValue('codeFrom_01', $criteria['codeFrom']);
            $stmt->bindIntValue('codeTo_01', $criteria['codeTo']);
            if ($criteria['name'] !== '') {
                $nameLike = $this->formatToFuzzySearch($criteria['name']);
                $stmt->bindStrValue('nameLike_01', $nameLike);
            }
            if ($criteria['createDateTimeOfThf100']) {
                $stmt->bindStrValue('createDateTimeOfThf100_04', $criteria['createDateTimeOfThf100']);
                $stmt->bindStrValue('aspitId_4', $this->getAspitID());
            }
        }
        if ($criteria['deliveryType'] === DeliveryType::ALL || $criteria['deliveryType'] === DeliveryType::DELIVERY_BUMON) {
            //配送部門配送パターン
            $stmt->bindIntValue('kigyoCode_11', $aspitSession->workComCode());
            if ($criteria['deliveryBumonCode'] > 0 && $criteria['deliveryBumonCode'] < 999999999) {
                $stmt->bindIntValue('deliveryBumonCode_01', $criteria['deliveryBumonCode']);
            }
            $stmt->bindIntValue('codeFrom_11', $criteria['codeFrom']);
            $stmt->bindIntValue('codeTo_11', $criteria['codeTo']);
            if ($criteria['name'] !== '') {
                $nameLike = $this->formatToFuzzySearch($criteria['name']);
                $stmt->bindStrValue('nameLike_11', $nameLike);
            }
            if ($criteria['createDateTimeOfThf100']) {
                $stmt->bindStrValue('createDateTimeOfThf100_11', $criteria['createDateTimeOfThf100']);
                $stmt->bindStrValue('aspitId_11', $this->getAspitID());
            }
        }
        return $stmt;
    }

    /**
     * 仕入先配送パターンを抽出するSQLを返却する。
     *
     * @param array $criteria        検索条件
     *                               [
     *                               'tenpoCode'              =>'店舗CD',
     *                               'shiiresakiCode'         =>'仕入先CD',
     *                               'baseDate'               =>'基準日（発注想定日）(yyyy/MM/dd)',
     *                               'createDateTimeOfThf100' =>'発注状況一覧作成日時'
     *                               'aspSessionID'           =>'発注状況一覧参照用SESSIONID'
     *                               'codeFrom'               =>'配送ﾊﾟﾀｰﾝCD(From)',
     *                               'codeTo'                 =>'配送ﾊﾟﾀｰﾝCD(To)',
     *                               'name'                   =>'配送ﾊﾟﾀｰﾝ名称',
     *                               ]
     * @return string 仕入先配送パターンを抽出するSQL
     */
    protected function createSelectSqlShiiresaki(array $criteria): string
    {

        $sql = <<<SQL
SELECT DISTINCT
  [M_配送基本2014].[配送ﾊﾟﾀｰﾝCD] AS [code]
, ISNULL([M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝ名称], '基本配送') AS [name]
, 1 AS deliveryType
, [M_配送基本2014].[仕入先CD] AS parentCode
  FROM [M_配送基本2014] WITH(NOLOCK)
  LEFT JOIN [M_仕入先配送ﾊﾟﾀｰﾝ] WITH(NOLOCK)
    ON [M_仕入先配送ﾊﾟﾀｰﾝ].[企業CD] = [M_配送基本2014].[企業CD]
   AND [M_仕入先配送ﾊﾟﾀｰﾝ].[仕入先CD] = [M_配送基本2014].[仕入先CD]
   AND [M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD] = [M_配送基本2014].[配送ﾊﾟﾀｰﾝCD]
 WHERE EXISTS
   (SELECT * FROM [M_企業仕入先] WITH(NOLOCK)
     WHERE [M_企業仕入先].[企業CD] = [M_配送基本2014].[企業CD]
       AND [M_企業仕入先].[仕入先CD] = [M_配送基本2014].[仕入先CD]
   )
   AND EXISTS
   (SELECT * FROM [M_店舗仕入先選択] WITH(NOLOCK)
     WHERE [M_店舗仕入先選択].[企業CD] = [M_配送基本2014].[企業CD]
       AND [M_店舗仕入先選択].[仕入先CD] = [M_配送基本2014].[仕入先CD]
       AND [M_店舗仕入先選択].[企業CD] = :kigyoCode_01
       AND [M_店舗仕入先選択].[店舗CD] = :tenpoCode_01
       AND [M_店舗仕入先選択].[取引終了日] >= :baseDate_01
   )
   AND (
     ([M_配送基本2014].[営業所CD] = 0 AND [M_配送基本2014].[店舗CD] = 0)
     OR
      [M_配送基本2014].[店舗CD] = :tenpoCode_02
     OR
      EXISTS 
      (SELECT * FROM [M_仕入先営業所設定] WITH(NOLOCK)
       WHERE [M_仕入先営業所設定].[企業CD] = [M_配送基本2014].[企業CD]
         AND [M_仕入先営業所設定].[仕入先CD] = [M_配送基本2014].[仕入先CD]
         AND [M_仕入先営業所設定].[営業所CD] = [M_配送基本2014].[営業所CD]
         AND [M_仕入先営業所設定].[企業CD] = :kigyoCode_03
         AND [M_仕入先営業所設定].[店舗CD] = :tenpoCode_03
      )
   )
   AND [M_配送基本2014].[配送ﾊﾟﾀｰﾝCD] BETWEEN :codeFrom_01 AND :codeTo_01
   AND [M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝ名称] LIKE :nameLike_01
   AND '発注状況一覧' = :createDateTimeOfThf100_04
SQL;
        //$criteriaによる判断
        if ($criteria['shiiresakiCode'] > 0 && $criteria['shiiresakiCode'] < 999999999) {
            $sql = str_replace('AND [M_店舗仕入先選択].[取引終了日] >= :baseDate_01', 'AND [M_店舗仕入先選択].[仕入先CD] = :shiiresakiCode_01', $sql);
        }
        if ($criteria['name'] === '') {
            $sql = str_replace('AND [M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝ名称] LIKE :nameLike_01', '', $sql);
        }
        if ($criteria['createDateTimeOfThf100']) {
            $sql = str_replace("AND '発注状況一覧' = :createDateTimeOfThf100_04", <<<'PARTS'
   AND EXISTS
   (SELECT * FROM [WH_発注状況一覧2014] WITH(NOLOCK)
     WHERE [WH_発注状況一覧2014].[作成日時] = :createDateTimeOfThf100_04
       AND [WH_発注状況一覧2014].[AspitID] = :aspitId_4
       AND [WH_発注状況一覧2014].[仕入先CD] = [M_配送基本2014].[仕入先CD]
       AND [WH_発注状況一覧2014].[配送ﾊﾟﾀｰﾝCD] = [M_配送基本2014].[配送ﾊﾟﾀｰﾝCD]
       AND [WH_発注状況一覧2014].[選択] = 1
   )
PARTS
                , $sql);
        } else {
            $sql = str_replace("AND '発注状況一覧' = :createDateTimeOfThf100_04", '', $sql);
        }
        return $sql;
    }

    /**
     * 配送部門配送パターンを抽出するSQLを返却する。
     *
     * @param array $criteria        検索条件
     *                               [
     *                               'deliveryBumonCode'      =>'配送部門CD',
     *                               'createDateTimeOfThf100' =>'発注状況一覧作成日時'
     *                               'aspSessionID'           =>'発注状況一覧参照用SESSIONID'
     *                               'codeFrom'               =>'配送ﾊﾟﾀｰﾝCD(From)',
     *                               'codeTo'                 =>'配送ﾊﾟﾀｰﾝCD(To)',
     *                               'name'                   =>'配送ﾊﾟﾀｰﾝ名称',
     *                               ]
     * @return string 配送部門配送パターンを抽出するSQL
     */
    protected function createSelectSqlDeliveryBumon(array $criteria): string
    {

        $sql = <<<SQL
SELECT DISTINCT
  [M_配送部門用配送基本2014].[配送ﾊﾟﾀｰﾝCD] AS [code]
, ISNULL([M_配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝ名称], '基本配送') AS [name]
, 2 AS deliveryType
, [M_配送部門用配送基本2014].[配送部門CD] AS parentCode
  FROM [M_配送部門用配送基本2014] WITH(NOLOCK)
  LEFT JOIN [M_配送ﾊﾟﾀｰﾝ] WITH(NOLOCK)
    ON [M_配送ﾊﾟﾀｰﾝ].[企業CD] = [M_配送部門用配送基本2014].[企業CD]
   AND [M_配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD] = [M_配送部門用配送基本2014].[配送ﾊﾟﾀｰﾝCD]
 WHERE [M_配送部門用配送基本2014].[企業CD] = :kigyoCode_11
   AND [M_配送部門用配送基本2014].[配送部門CD] = :deliveryBumonCode_01
   AND [M_配送部門用配送基本2014].[配送ﾊﾟﾀｰﾝCD] BETWEEN :codeFrom_11 AND :codeTo_11
   AND [M_配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝ名称] LIKE :nameLike_11
   AND '発注状況一覧' = :createDateTimeOfThf100_11
SQL;
        //$criteriaによる判断
        if (!($criteria['deliveryBumonCode'] > 0 && $criteria['deliveryBumonCode'] < 999999999)) {
            $sql = str_replace('AND [M_配送部門用配送基本2014].[配送部門CD] = :deliveryBumonCode_01', '', $sql);
        }
        if ($criteria['name'] === '') {
            $sql = str_replace('AND [M_配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝ名称] LIKE :nameLike_11', '', $sql);
        }
        if ($criteria['createDateTimeOfThf100']) {
            $sql = str_replace("AND '発注状況一覧' = :createDateTimeOfThf100_11", <<<'PARTS'
   AND EXISTS
   (SELECT * FROM [WH_発注状況一覧2014] WITH(NOLOCK)
     WHERE [WH_発注状況一覧2014].[作成日時] = :createDateTimeOfThf100_11
       AND [WH_発注状況一覧2014].[AspitID] = :aspitId_11
       AND [WH_発注状況一覧2014].[企業CD] = [M_配送部門用配送基本2014].[企業CD]
       AND [WH_発注状況一覧2014].[配送部門CD] = [M_配送部門用配送基本2014].[配送部門CD]
       AND [WH_発注状況一覧2014].[配送ﾊﾟﾀｰﾝCD] = [M_配送部門用配送基本2014].[配送ﾊﾟﾀｰﾝCD]
       AND [WH_発注状況一覧2014].[選択] = 1
   )
PARTS
                , $sql);
        } else {
            $sql = str_replace("AND '発注状況一覧' = :createDateTimeOfThf100_11", '', $sql);
        }
        return $sql;
    }
}