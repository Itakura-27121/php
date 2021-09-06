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
 * 「仕入先＋配送部門」セレクトボックス・検索レイヤ用のDAOクラス。
 *
 * このクラスの修正時は以下ファイルも更新すること！！
 * ・doc\セレクトボックス・検索レイヤ共通部品の個別パラメータ\shiiresakiAndDeliveryBumon.md
 *
 * @category DataAccessObject
 * @version  Rev 18.2.6   No.17_086  発注支援機能改修(s-822) 新規作成 by 吉村
 * @version  Rev 20.5.27  No.134 配送確認カレンダー画面のタブレット対応（s-1057） パラメータに「fcmode」「tenpoKubun」「kigyoCode」を追加 by 吉村
 * @version  Rev 20.9.30  No.129 入荷予定／発注実績一覧画面の数量金額一覧表示（s-1059） by 松尾
 * @version  Rev 21.9.6   No.253 接続APサーバー切替り対応_ASP発注入力（s-1112） by 鈴木
 */
class SelectboxShiiresakiAndDeliveryBumonDao extends BaseSelectboxDao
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
     * 「仕入先＋配送部門」リストデータ存在チェック処理。
     *
     * @param array $criteria 検索条件
     *                        [
     *                        'fcmode'                 =>'FCMode',
     *                        'tenpoKubun'             =>'抽出店舗区分',
     *                        'baseDate'               =>'基準日（発注想定日）(yyyy/MM/dd)',
     *                        'kigyoCode'              =>'企業CD',
     *                        'tenpoCode'              =>'店舗CD',
     *                        'deliveryType'           =>'1:仕入先配送 or 2:配送部門配送 or 9:全て'
     *                        'shiiresakiGroup'        =>'仕入先グループCD',
     *                        'createDateTimeOfThf100' =>'発注状況一覧作成日時'
     *                        'aspSessionID' =>'発注状況一覧参照用SESSIONID'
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
     * 「仕入先＋配送部門」セレクトボックス用リストデータ取得処理。
     *
     * @param array $criteria 検索条件
     *                        [
     *                        'fcmode'                 =>'FCMode',
     *                        'tenpoKubun'             =>'抽出店舗区分',
     *                        'baseDate'               =>'基準日（発注想定日）(yyyy/MM/dd)',
     *                        'kigyoCode'              =>'企業CD',
     *                        'tenpoCode'              =>'店舗CD',
     *                        'deliveryType'           =>'1:仕入先配送 or 2:配送部門配送 or 9:全て'
     *                        'shiiresakiGroup'        =>'仕入先グループCD',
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
     * 「仕入先＋配送部門」検索レイヤ用リストデータ取得処理。
     *
     * @param array      $criteria   検索条件
     *                               [
     *                               'fcmode'                 =>'FCMode',
     *                               'tenpoKubun'             =>'抽出店舗区分',
     *                               'baseDate'               =>'基準日（発注想定日）(yyyy/MM/dd)',
     *                               'kigyoCode'              =>'企業CD',
     *                               'tenpoCode'              =>'店舗CD',
     *                               'deliveryType'           =>'1:仕入先配送 or 2:配送部門配送 or 9:全て'
     *                               'codeFrom'               =>'仕入先CD or 配送部門CD(From)',
     *                               'codeTo'                 =>'仕入先CD or 配送部門CD(To)',
     *                               'name'                   =>'仕入先名称 or 配送部門名称',
     *                               'shiiresakiGroup'        =>'仕入先グループCD',
     *                               'createDateTimeOfThf100' =>'発注状況一覧作成日時'
     *                               'aspSessionID'           =>'発注状況一覧参照用SESSIONID'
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
     * @param array $criteria 検索条件
     *                        [
     *                        'fcmode'                 =>'FCMode',
     *                        'tenpoKubun'             =>'抽出店舗区分',
     *                        'baseDate'               =>'基準日（発注想定日）(yyyy/MM/dd)',
     *                        'kigyoCode'              =>'企業CD',
     *                        'tenpoCode'              =>'店舗CD',
     *                        'deliveryType'           =>'1:仕入先配送 or 2:配送部門配送 or 9:全て'
     *                        'codeFrom'               =>'仕入先CD or 配送部門CD(From)',
     *                        'codeTo'                 =>'仕入先CD or 配送部門CD(To)',
     *                        'name'                   =>'仕入先名称 or 配送部門名称',
     *                        'shiiresakiGroup'        =>'仕入先グループCD',
     *                        'createDateTimeOfThf100' =>'発注状況一覧作成日時'
     *                        'aspSessionID'           =>'発注状況一覧参照用SESSIONID'
     *                        'checkTrueFcKubun'       =>'0 or 1（真FC区分を条件に含めるかどうか。0:条件に含めない、1:条件に含める）',
     *                        'checkTradeEndDate'      =>'0 or 1（取引終了日を条件に含めるかどうか。0:条件に含めない、1:条件に含める）',
     *                        ]
     * @return AspitStatement プリペアドステートメントクラスのオブジェクト。
     * @throws AspitUnexpectedException 未サポートの呼び出しが実行された場合
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function createStatement(array $criteria): AspitStatement
    {
        //条件のデフォルト値をマージ
        $criteria += [
            'baseDate'               => '9999/99/99',
            'kigyoCode'              => 0,
            'tenpoCode'              => 0,
            'deliveryType'           => DeliveryType::ALL,
            'codeFrom'               => 0,
            'codeTo'                 => 99999999,
            'name'                   => '',
            'shiiresakiGroup'        => 0,
            'createDateTimeOfThf100' => '',
            'aspSessionID'           => '',
            'checkTrueFcKubun'       => 1,
            'checkTradeEndDate'      => 1,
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
        //・店舗CD
        $criteria['tenpoCode'] = ctype_digit($criteria['tenpoCode']) ? (int)$criteria['tenpoCode'] : 0;
        //・コード（From・To）
        $criteria['codeFrom'] = ctype_digit($criteria['codeFrom']) ? (int)$criteria['codeFrom'] : 0;
        $criteria['codeTo'] = ctype_digit($criteria['codeTo']) ? (int)$criteria['codeTo'] : 99999999;
        //・仕入先グループCD
        $criteria['shiiresakiGroup'] = ctype_digit($criteria['shiiresakiGroup']) ? (int)$criteria['shiiresakiGroup'] : 0;

        //SQL構築
        $sql = '';
        if ($criteria['deliveryType'] === DeliveryType::ALL || $criteria['deliveryType'] === DeliveryType::SHIIRESAKI) {
            //仕入先
            $sql .= $this->createSelectSqlShiiresaki($criteria);
        }
        if ($criteria['deliveryType'] === DeliveryType::ALL) {
            $sql .= ' UNION ';
        }
        if ($criteria['deliveryType'] === DeliveryType::ALL || $criteria['deliveryType'] === DeliveryType::DELIVERY_BUMON) {
            //配送部門
            $sql .= $this->createSelectSqlDeliveryBumon($criteria);
        }
        $sql .= <<<PARTS
 ORDER BY
  deliveryType
, 優先順位
, value
PARTS;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        if ($criteria['deliveryType'] === DeliveryType::ALL || $criteria['deliveryType'] === DeliveryType::SHIIRESAKI) {
            $this->bindSelectedTenpoValue($stmt, $criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix_01');
            //仕入先
            if ($criteria['kigyoCode']) {
                $stmt->bindIntValue('kigyoCode_01', $criteria['kigyoCode']);
            }
            if ($criteria['tenpoCode']) {
                $stmt->bindIntValue('tenpoCode_01', $criteria['tenpoCode']);
            }
            if ($criteria['checkTradeEndDate'] === 1) {
                $stmt->bindStrValue('baseDate_01', $criteria['baseDate']);
            }
            $stmt->bindIntValue('codeFrom_01', $criteria['codeFrom']);
            $stmt->bindIntValue('codeTo_01', $criteria['codeTo']);
            if ($criteria['name'] !== '') {
                $nameLike = $this->formatToFuzzySearch($criteria['name']);
                $stmt->bindStrValue('nameLike_01', $nameLike);
            }
            if ($criteria['shiiresakiGroup']) {
                $stmt->bindIntValue('shiiresakiGroupCode_01', $criteria['shiiresakiGroup']);
            }
            if ($criteria['createDateTimeOfThf100']) {
                $stmt->bindStrValue('createDateTimeOfThf100_01', $criteria['createDateTimeOfThf100']);
                $stmt->bindStrValue('aspitId_01', $this->getAspitID());
                $stmt->bindStrValue('hacchuDate_01', $criteria['baseDate']);
            }
        }
        if ($criteria['deliveryType'] === DeliveryType::ALL || $criteria['deliveryType'] === DeliveryType::DELIVERY_BUMON) {
            //配送部門（配送店舗設定 と 企業食材で配送部門設定ありの両方）
            $this->bindSelectedTenpoValue($stmt, $criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix_11');
            $this->bindSelectedKigyoValue($stmt, $criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix_21');
            $this->bindSelectedTenpoValue($stmt, $criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix_22');
            if ($criteria['kigyoCode']) {
                $stmt->bindIntValue('kigyoCode_11', $criteria['kigyoCode']);
                $stmt->bindIntValue('kigyoCode_21', $criteria['kigyoCode']);
            }
            if ($criteria['tenpoCode']) {
                $stmt->bindIntValue('tenpoCode_11', $criteria['tenpoCode']);
                $stmt->bindIntValue('tenpoCode_12', $criteria['tenpoCode']);
                $stmt->bindIntValue('tenpoCode_21', $criteria['tenpoCode']);
                $stmt->bindIntValue('tenpoCode_22', $criteria['tenpoCode']);
                $stmt->bindIntValue('tenpoCode_23', $criteria['tenpoCode']);
            }
            $stmt->bindIntValue('codeFrom_11', $criteria['codeFrom']);
            $stmt->bindIntValue('codeFrom_21', $criteria['codeFrom']);
            $stmt->bindIntValue('codeTo_11', $criteria['codeTo']);
            $stmt->bindIntValue('codeTo_21', $criteria['codeTo']);
            if ($criteria['name'] !== '') {
                $nameLike = $this->formatToFuzzySearch($criteria['name']);
                $stmt->bindStrValue('nameLike_11', $nameLike);
                $stmt->bindStrValue('nameLike_21', $nameLike);
            }
            if ($criteria['shiiresakiGroup']) {
                $stmt->bindIntValue('shiiresakiGroupCode_11', $criteria['shiiresakiGroup']);
                $stmt->bindIntValue('shiiresakiGroupCode_21', $criteria['shiiresakiGroup']);
                $stmt->bindIntValue('tenpoCode_24', $criteria['tenpoCode']);
            }
            if ($criteria['createDateTimeOfThf100']) {
                $stmt->bindStrValue('createDateTimeOfThf100_11', $criteria['createDateTimeOfThf100']);
                $stmt->bindStrValue('createDateTimeOfThf100_21', $criteria['createDateTimeOfThf100']);
                $stmt->bindStrValue('aspitId_11', $this->getAspitID());
                $stmt->bindStrValue('aspitId_21', $this->getAspitID());
                $stmt->bindStrValue('hacchuDate_11', $criteria['baseDate']);
                $stmt->bindStrValue('hacchuDate_21', $criteria['baseDate']);
                $stmt->bindIntValue('tenpoCode_13', $criteria['tenpoCode']);
                $stmt->bindIntValue('tenpoCode_25', $criteria['tenpoCode']);
            }
        }
        return $stmt;
    }

    /**
     * 仕入先を抽出するSQLを返却する。
     *
     * @param array $criteria 検索条件
     *                        [
     *                        'fcmode'                 =>'FCMode',
     *                        'tenpoKubun'             =>'抽出店舗区分',
     *                        'baseDate'               =>'基準日（発注想定日）(yyyy/MM/dd)',
     *                        'kigyoCode'              =>'企業CD',
     *                        'tenpoCode'              =>'店舗CD',
     *                        'deliveryType'           =>'1:仕入先配送 or 2:配送部門配送 or 9:全て'
     *                        'codeFrom'               =>'仕入先CD or 配送部門CD(From)',
     *                        'codeTo'                 =>'仕入先CD or 配送部門CD(To)',
     *                        'name'                   =>'仕入先名称 or 配送部門名称',
     *                        'shiiresakiGroup'        =>'仕入先グループCD',
     *                        'createDateTimeOfThf100' =>'発注状況一覧作成日時'
     *                        'aspSessionID'           =>'発注状況一覧参照用SESSIONID'
     *                        ]
     * @return string 仕入先を抽出するSQL
     */
    private function createSelectSqlShiiresaki(array $criteria): string
    {
        $option = [
            'checkTrueFcKubun' => $criteria['checkTrueFcKubun'],
        ];

        $sql = <<<SQL
SELECT DISTINCT
  [M_店舗仕入先選択].[仕入先CD] AS [code]
, 100000000 + [M_店舗仕入先選択].[仕入先CD] AS [value]
, [M_企業仕入先].[仕入先略称] AS [name]
, [M_店舗仕入先選択].[優先順位]
, 1 AS deliveryType
  FROM [M_店舗仕入先選択] WITH(NOLOCK)
 INNER JOIN [M_企業仕入先] WITH(NOLOCK)
    ON [M_企業仕入先].[企業CD] = [M_店舗仕入先選択].[企業CD]
   AND [M_企業仕入先].[仕入先CD] = [M_店舗仕入先選択].[仕入先CD]
   AND [M_企業仕入先].[発注未使用区分] = 0
 WHERE EXISTS (SELECT * FROM (SELECT 0 AS 企業CD, 0 AS 店舗CD) AS 抽出店舗 WHERE 抽出店舗.企業CD = [M_店舗仕入先選択].[企業CD] AND 抽出店舗.店舗CD = [M_店舗仕入先選択].[店舗CD])
   AND [M_店舗仕入先選択].[企業CD] = :kigyoCode_01
   AND [M_店舗仕入先選択].[店舗CD] = :tenpoCode_01
   AND [M_店舗仕入先選択].[取引終了日] >= :baseDate_01
   AND [M_店舗仕入先選択].[仕入先CD] BETWEEN :codeFrom_01 AND :codeTo_01
   AND [M_企業仕入先].[仕入先略称] LIKE :nameLike_01
   AND EXISTS
   (SELECT * FROM [M_配送基本2014] WITH(NOLOCK)
     WHERE [M_配送基本2014].[企業CD] = [M_店舗仕入先選択].[企業CD]
       AND [M_配送基本2014].[仕入先CD] = [M_店舗仕入先選択].[仕入先CD]
   )
   AND '仕入先グループ' = :shiiresakiGroupCode_01
   AND '発注状況一覧' = :createDateTimeOfThf100_01
SQL;
        $sql = str_replace("SELECT 0 AS 企業CD, 0 AS 店舗CD", $this->getSelectedTenpoSubQuery_kigyo($criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix_01', $option), $sql);
        //$criteriaによる判断
        if (!$criteria['kigyoCode']) {
            $sql = str_replace('AND [M_店舗仕入先選択].[企業CD] = :kigyoCode_01', '', $sql);
        }
        if (!$criteria['tenpoCode']) {
            $sql = str_replace('AND [M_店舗仕入先選択].[店舗CD] = :tenpoCode_01', '', $sql);
            $sql = str_replace(', [M_店舗仕入先選択].[優先順位]', ', 1 AS 優先順位', $sql);
        }
        if ($criteria['name'] === '') {
            $sql = str_replace('AND [M_企業仕入先].[仕入先略称] LIKE :nameLike_01', '', $sql);
        }
        if ($criteria['checkTradeEndDate'] !== 1) {
            $sql = str_replace('AND [M_店舗仕入先選択].[取引終了日] >= :baseDate_01', '', $sql);
        }
        if ($criteria['shiiresakiGroup']) {
            $sql = str_replace("AND '仕入先グループ' = :shiiresakiGroupCode_01", <<<'PARTS'
   AND EXISTS
   (SELECT * FROM [M_発注用仕入先ｸﾞﾙｰﾌﾟ] WITH(NOLOCK)
     WHERE [M_発注用仕入先ｸﾞﾙｰﾌﾟ].[企業CD] = [M_店舗仕入先選択].[企業CD]
       AND [M_発注用仕入先ｸﾞﾙｰﾌﾟ].[店舗CD] = [M_店舗仕入先選択].[店舗CD]
       AND [M_発注用仕入先ｸﾞﾙｰﾌﾟ].[仕入先ｸﾞﾙｰﾌﾟCD] = :shiiresakiGroupCode_01
       AND [M_発注用仕入先ｸﾞﾙｰﾌﾟ].[仕入先CD] = [M_店舗仕入先選択].[仕入先CD]
       AND [M_発注用仕入先ｸﾞﾙｰﾌﾟ].[仕入先区分] = 1
   )
PARTS
                , $sql);
        } else {
            $sql = str_replace("AND '仕入先グループ' = :shiiresakiGroupCode_01", '', $sql);
        }
        if ($criteria['createDateTimeOfThf100']) {
            $sql = str_replace("AND '発注状況一覧' = :createDateTimeOfThf100_01", <<<'PARTS'
   AND EXISTS
   (SELECT * FROM [WH_発注状況一覧2014] WITH(NOLOCK)
     WHERE [WH_発注状況一覧2014].[作成日時] = :createDateTimeOfThf100_01
       AND [WH_発注状況一覧2014].[AspitID] = :aspitId_01
       AND [WH_発注状況一覧2014].[発注日] = :hacchuDate_01
       AND [WH_発注状況一覧2014].[仕入先CD] = [M_店舗仕入先選択].[仕入先CD]
       AND [WH_発注状況一覧2014].[仕入先CD] <> 999999999
       AND [WH_発注状況一覧2014].[選択] = 1
   )
PARTS
                , $sql);
        } else {
            $sql = str_replace("AND '発注状況一覧' = :createDateTimeOfThf100_01", '', $sql);
        }
        return $sql;
    }

    /**
     * 配送部門を抽出するSQLを返却する。
     *
     * @param array $criteria 検索条件
     *                        [
     *                        'fcmode'                 =>'FCMode',
     *                        'tenpoKubun'             =>'抽出店舗区分',
     *                        'baseDate'               =>'基準日（発注想定日）(yyyy/MM/dd)',
     *                        'kigyoCode'              =>'企業CD',
     *                        'tenpoCode'              =>'店舗CD',
     *                        'deliveryType'           =>'1:仕入先配送 or 2:配送部門配送 or 9:全て'
     *                        'codeFrom'               =>'仕入先CD or 配送部門CD(From)',
     *                        'codeTo'                 =>'仕入先CD or 配送部門CD(To)',
     *                        'name'                   =>'仕入先名称 or 配送部門名称',
     *                        'shiiresakiGroup'        =>'仕入先グループCD',
     *                        'createDateTimeOfThf100' =>'発注状況一覧作成日時'
     *                        'aspSessionID'           =>'発注状況一覧参照用SESSIONID'
     *                        ]
     * @return string 配送部門を抽出するSQL
     */
    private function createSelectSqlDeliveryBumon(array $criteria): string
    {
        $sql = '';
        $sql .= $this->createSelectSqlDeliveryBumon_tenpo($criteria);
        $sql .= ' UNION ';
        $sql .= $this->createSelectSqlDeliveryBumon_shokuzai($criteria);
        return $sql;
    }

    /**
     * 配送部門(配送店舗設定)を抽出するSQLを返却する。
     *
     * @param array $criteria 検索条件
     *                        [
     *                        'fcmode'                 =>'FCMode',
     *                        'tenpoKubun'             =>'抽出店舗区分',
     *                        'baseDate'               =>'基準日（発注想定日）(yyyy/MM/dd)',
     *                        'kigyoCode'              =>'企業CD',
     *                        'tenpoCode'              =>'店舗CD',
     *                        'deliveryType'           =>'1:仕入先配送 or 2:配送部門配送 or 9:全て'
     *                        'codeFrom'               =>'仕入先CD or 配送部門CD(From)',
     *                        'codeTo'                 =>'仕入先CD or 配送部門CD(To)',
     *                        'name'                   =>'仕入先名称 or 配送部門名称',
     *                        'shiiresakiGroup'        =>'仕入先グループCD',
     *                        'createDateTimeOfThf100' =>'発注状況一覧作成日時'
     *                        'aspSessionID'           =>'発注状況一覧参照用SESSIONID'
     *                        ]
     * @return string 配送部門を抽出するSQL
     */
    private function createSelectSqlDeliveryBumon_tenpo(array $criteria): string
    {
        $option = [
            'checkTrueFcKubun' => $criteria['checkTrueFcKubun'],
        ];

        //配送部門(配送店舗設定)
        $sql = <<<SQL
SELECT
  [M_店舗].[店舗CD] AS [code]
, 200000000 + [M_店舗].[店舗CD] AS [value]
, '(配送)' + [M_店舗].[店舗名称] AS [name]
, 0 AS 優先順位
, 2 AS deliveryType
  FROM [M_店舗] WITH(NOLOCK)
 INNER JOIN [M_配送店舗設定] WITH(NOLOCK)
    ON [M_配送店舗設定].[企業CD] = [M_店舗].[企業CD]
   AND [M_配送店舗設定].[配送部門CD] = [M_店舗].[店舗CD]
   AND [M_配送店舗設定].[店舗CD] = :tenpoCode_11 AND [M_配送店舗設定].[配送部門CD] <> [M_配送店舗設定].[店舗CD]
   AND '仕入先グループ' = :shiiresakiGroupCode_11
 WHERE EXISTS (SELECT * FROM (SELECT 0 AS 企業CD, 0 AS 店舗CD) AS 抽出店舗 WHERE 抽出店舗.企業CD = [M_店舗].[企業CD] AND 抽出店舗.店舗CD <> [M_店舗].[店舗CD] AND 抽出店舗.店舗CD = [M_配送店舗設定].[店舗CD])
   AND [M_店舗].[企業CD] = :kigyoCode_11
   AND [M_店舗].[店舗区分] = 2
   AND [M_店舗].[店舗CD] BETWEEN :codeFrom_11 AND :codeTo_11
   AND [M_店舗].[店舗名称] LIKE :nameLike_11
   AND [M_店舗].[店舗CD] <> :tenpoCode_12
   AND '発注状況一覧' = :createDateTimeOfThf100_11
SQL;
        $sql = str_replace("SELECT 0 AS 企業CD, 0 AS 店舗CD", $this->getSelectedTenpoSubQuery_kigyo($criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix_11', $option), $sql);
        //$criteriaによる判断
        if (!$criteria['kigyoCode']) {
            $sql = str_replace('AND [M_店舗].[企業CD] = :kigyoCode_11', '', $sql);
        }
        if (!$criteria['tenpoCode']) {
            $sql = str_replace('AND [M_配送店舗設定].[店舗CD] = :tenpoCode_11 AND [M_配送店舗設定].[配送部門CD] <> [M_配送店舗設定].[店舗CD]', '', $sql);
            $sql = str_replace('AND [M_店舗].[店舗CD] <> :tenpoCode_12', '', $sql);
        }
        if ($criteria['name'] === '') {
            $sql = str_replace('AND [M_店舗].[店舗名称] LIKE :nameLike_11', '', $sql);
        }
        if ($criteria['shiiresakiGroup']) {
            $sql = str_replace("AND '仕入先グループ' = :shiiresakiGroupCode_11", <<<'PARTS'
   AND EXISTS
   (SELECT * FROM [M_発注用仕入先ｸﾞﾙｰﾌﾟ] WITH(NOLOCK)
     WHERE [M_発注用仕入先ｸﾞﾙｰﾌﾟ].[企業CD] = [M_配送店舗設定].[企業CD]
       AND [M_発注用仕入先ｸﾞﾙｰﾌﾟ].[店舗CD] = [M_配送店舗設定].[店舗CD]
       AND [M_発注用仕入先ｸﾞﾙｰﾌﾟ].[仕入先ｸﾞﾙｰﾌﾟCD] = :shiiresakiGroupCode_11
       AND [M_発注用仕入先ｸﾞﾙｰﾌﾟ].[仕入先CD] = [M_配送店舗設定].[配送部門CD]
       AND [M_発注用仕入先ｸﾞﾙｰﾌﾟ].[仕入先区分] = 2
   )
PARTS
                , $sql);
        } else {
            $sql = str_replace("AND '仕入先グループ' = :shiiresakiGroupCode_11", '', $sql);
        }
        if ($criteria['createDateTimeOfThf100']) {
            $sql = str_replace("AND '発注状況一覧' = :createDateTimeOfThf100_11", <<<'PARTS'
   AND EXISTS
   (SELECT * FROM [WH_発注状況一覧2014] WITH(NOLOCK)
     WHERE [WH_発注状況一覧2014].[作成日時] = :createDateTimeOfThf100_11
       AND [WH_発注状況一覧2014].[AspitID] = :aspitId_11
       AND [WH_発注状況一覧2014].[発注日] = :hacchuDate_11
       AND [WH_発注状況一覧2014].[仕入先CD] = 999999999
       AND [WH_発注状況一覧2014].[配送部門CD] = [M_店舗].[店舗CD]
       AND [WH_発注状況一覧2014].[配送部門CD] <> :tenpoCode_13
       AND [WH_発注状況一覧2014].[選択] = 1
   )
PARTS
                , $sql);
        } else {
            $sql = str_replace("AND '発注状況一覧' = :createDateTimeOfThf100_11", '', $sql);
        }

        return $sql;
    }

    /**
     * 配送部門(企業食材で配送部門設定あり)を抽出するSQLを返却する。
     *
     * @param array $criteria 検索条件
     *                        [
     *                        'fcmode'                 =>'FCMode',
     *                        'tenpoKubun'             =>'抽出店舗区分',
     *                        'baseDate'               =>'基準日（発注想定日）(yyyy/MM/dd)',
     *                        'kigyoCode'              =>'企業CD',
     *                        'tenpoCode'              =>'店舗CD',
     *                        'deliveryType'           =>'1:仕入先配送 or 2:配送部門配送 or 9:全て'
     *                        'codeFrom'               =>'仕入先CD or 配送部門CD(From)',
     *                        'codeTo'                 =>'仕入先CD or 配送部門CD(To)',
     *                        'name'                   =>'仕入先名称 or 配送部門名称',
     *                        'shiiresakiGroup'        =>'仕入先グループCD',
     *                        'createDateTimeOfThf100' =>'発注状況一覧作成日時'
     *                        'aspSessionID'           =>'発注状況一覧参照用SESSIONID'
     *                        ]
     * @return string 配送部門を抽出するSQL
     */
    private function createSelectSqlDeliveryBumon_shokuzai(array $criteria): string
    {
        $option = [
            'checkTrueFcKubun' => $criteria['checkTrueFcKubun'],
        ];

        //配送部門(企業食材で配送部門設定あり)
        $sql = <<<SQL
SELECT
  配送部門.[配送部門CD] AS [code]
, 200000000 + 配送部門.[配送部門CD] AS [value]
, '(配送)' + [M_店舗].[店舗名称] AS [name]
, 0 AS 優先順位
, 2 AS deliveryType
  FROM
  (SELECT DISTINCT
    [企業CD]
  , [配送部門CD]
    FROM [M_企業食材] WITH(NOLOCK)
   WHERE EXISTS (SELECT * FROM (SELECT 1 AS 企業CD) AS 抽出企業 WHERE 抽出企業.企業CD = [M_企業食材].[企業CD])
     AND [企業CD] = :kigyoCode_21
     AND [配送部門CD] <> 0
     AND '店舗CD' = :tenpoCode_21
     AND '仕入先グループ' = :shiiresakiGroupCode_21
  ) AS 配送部門
 INNER JOIN [M_店舗] WITH(NOLOCK)
    ON [M_店舗].[企業CD] = 配送部門.[企業CD]
   AND [M_店舗].[店舗CD] = 配送部門.[配送部門CD]
   AND [M_店舗].[店舗区分] = 2
 WHERE EXISTS (SELECT * FROM (SELECT 2 AS 企業CD, 2 AS 店舗CD) AS 抽出店舗 WHERE 抽出店舗.企業CD = 配送部門.[企業CD] AND 抽出店舗.店舗CD = 配送部門.[配送部門CD])
   AND 配送部門.[配送部門CD] BETWEEN :codeFrom_21 AND :codeTo_21
   AND [M_店舗].[店舗名称] LIKE :nameLike_21
   AND '発注状況一覧' = :createDateTimeOfThf100_21
SQL;
        $sql = str_replace("SELECT 1 AS 企業CD", $this->getSelectedKigyoSubQuery($criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix_21', $option), $sql);
        $sql = str_replace("SELECT 2 AS 企業CD, 2 AS 店舗CD", $this->getSelectedTenpoSubQuery_kigyo($criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix_22', $option), $sql);
        //$criteriaによる判断
        if (!$criteria['kigyoCode']) {
            $sql = str_replace('AND [企業CD] = :kigyoCode_21', '', $sql);
        }
        if ($criteria['tenpoCode']) {
            $sql = str_replace("AND '店舗CD' = :tenpoCode_21", <<<'PARTS'
     AND NOT EXISTS
     (SELECT * FROM [M_使用食材選択] WITH(NOLOCK)
      WHERE [M_使用食材選択].[企業CD] = [M_企業食材].[企業CD]
      AND [M_使用食材選択].[KeyCD] = (SELECT [業態CD] FROM [M_店舗] WITH(NOLOCK) WHERE [M_店舗].[企業CD] = [M_使用食材選択].[企業CD] AND [M_店舗].[店舗CD] = :tenpoCode_21)
      AND [M_使用食材選択].[区分] = 0
      AND [M_使用食材選択].[企業食材CD] = [M_企業食材].[企業食材CD]
     )
     AND NOT EXISTS
     (SELECT * FROM [M_使用食材選択] WITH(NOLOCK)
      WHERE [M_使用食材選択].[企業CD] = [M_企業食材].[企業CD]
      AND [M_使用食材選択].[KeyCD] = :tenpoCode_22
      AND [M_使用食材選択].[区分] = 1
      AND [M_使用食材選択].[企業食材CD] = [M_企業食材].[企業食材CD]
     )
     AND [配送部門CD] <> :tenpoCode_23
PARTS
                , $sql);
        } else {
            $sql = str_replace("AND '店舗CD' = :tenpoCode_21", '', $sql);
        }
        if ($criteria['name'] === '') {
            $sql = str_replace('AND [M_店舗].[店舗名称] LIKE :nameLike_21', '', $sql);
        }
        if ($criteria['shiiresakiGroup']) {
            $sql = str_replace("AND '仕入先グループ' = :shiiresakiGroupCode_21", <<<'PARTS'
     AND EXISTS
   (SELECT * FROM [M_発注用仕入先ｸﾞﾙｰﾌﾟ] WITH(NOLOCK)
     WHERE [M_発注用仕入先ｸﾞﾙｰﾌﾟ].[企業CD] = [M_企業食材].[企業CD]
       AND [M_発注用仕入先ｸﾞﾙｰﾌﾟ].[店舗CD] = :tenpoCode_24
       AND [M_発注用仕入先ｸﾞﾙｰﾌﾟ].[仕入先ｸﾞﾙｰﾌﾟCD] = :shiiresakiGroupCode_21
       AND [M_発注用仕入先ｸﾞﾙｰﾌﾟ].[仕入先CD] = [M_企業食材].[配送部門CD]
       AND [M_発注用仕入先ｸﾞﾙｰﾌﾟ].[仕入先区分] = 2
   )
PARTS
                , $sql);
        } else {
            $sql = str_replace("AND '仕入先グループ' = :shiiresakiGroupCode_21", '', $sql);
        }
        if ($criteria['createDateTimeOfThf100']) {
            $sql = str_replace("AND '発注状況一覧' = :createDateTimeOfThf100_21", <<<'PARTS'
   AND EXISTS
   (SELECT * FROM [WH_発注状況一覧2014] WITH(NOLOCK)
     WHERE [WH_発注状況一覧2014].[作成日時] = :createDateTimeOfThf100_21
       AND [WH_発注状況一覧2014].[AspitID] = :aspitId_21
       AND [WH_発注状況一覧2014].[発注日] = :hacchuDate_21
       AND [WH_発注状況一覧2014].[仕入先CD] = 999999999
       AND [WH_発注状況一覧2014].[配送部門CD] = 配送部門.[配送部門CD]
       AND [WH_発注状況一覧2014].[配送部門CD] <> :tenpoCode_25
       AND [WH_発注状況一覧2014].[選択] = 1
   )
PARTS
                , $sql);
        } else {
            $sql = str_replace("AND '発注状況一覧' = :createDateTimeOfThf100_21", '', $sql);
        }

        return $sql;
    }
}
