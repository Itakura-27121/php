<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Api\Dao;

//インポート
use App\Common\Dao\AspitStatement;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitUnexpectedException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;

/**
 * 「管理区分」セレクトボックス・検索レイヤ用のDAOクラス。
 *
 * このクラスの修正時は以下ファイルも更新すること！！
 * ・doc\セレクトボックス・検索レイヤ共通部品の個別パラメータ\kanriKubun.md
 *
 * ★「管理区分」の注意事項：デフォルトでは[管理区分CD],[管理区分名称]単位でDISTINCT。
 *
 * @category DataAccessObject
 * @version  Rev 18.3.28  No.17_001 勤怠大改修PJ（s-682） 新規作成 by 吉村
 */
class SelectboxKanriKubunDao extends BaseSelectboxDao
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
     * 「管理区分」リストデータ存在チェック処理。
     *
     * @param array $criteria 検索条件
     *                        [
     *                        'fcmode'        => 'FCMode',
     *                        'tenpoKubun'    => '抽出店舗区分',
     *                        'baseDate'      => '閉店基点日(yyyy/MM/dd)',
     *                        'kigyoCode'     => '企業CD',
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
     * 「管理区分」セレクトボックス用リストデータ取得処理。
     *
     * @param array $criteria 検索条件
     *                        [
     *                        'fcmode'        => 'FCMode',
     *                        'tenpoKubun'    => '抽出店舗区分',
     *                        'baseDate'      => '閉店基点日(yyyy/MM/dd)',
     *                        'kigyoCode'     => '企業CD',
     *                        'pkey'          => '1(true):主キー単位でレコード取得、0(false):コード単位でレコード取得',
     *                        ]
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectList(array $criteria): array
    {
        //条件のデフォルト値をマージ
        $criteria += [
            'pkey' => 0,
        ];
        //プリペアドステートメント
        $stmt = $this->createStatement($criteria);

        //複数項目取得
        $rows = $stmt->selectArrayData();
        $stmt = NULL;

        //結果データ作成
        $data = [];
        foreach ($rows as $row) {
            if ($criteria['pkey']) {
                $item = [
                    'pkey' => str_pad($row['企業CD'], 8, '0', STR_PAD_LEFT)
                        . str_pad($row['管理区分CD'], 2, '0', STR_PAD_LEFT),
                    'code' => $row['管理区分CD'],
                    'name' => $row['管理区分名称'],
                ];
            } else {
                $item = [
                    'code' => $row['管理区分CD'],
                    'name' => $row['管理区分名称'],
                ];
            }
            $data[] = $item;
        }
        return $data;
    }

    /**
     * 「管理区分」検索レイヤ用リストデータ取得処理。
     *
     * @param array      $criteria   検索条件
     *                               [
     *                               'fcmode'        => 'FCMode',
     *                               'tenpoKubun'    => '抽出店舗区分',
     *                               'baseDate'      => '閉店基点日(yyyy/MM/dd)',
     *                               'codeFrom'      => '管理区分CD(From)',
     *                               'codeTo'        => '管理区分CD(To)',
     *                               'name'          => '管理区分名称',
     *                               'kigyoCode'     => '企業CD',
     *                               'pkey'          => '1(true):主キー単位でレコード取得、0(false):コード単位でレコード取得',
     *                               ]
     * @param PagingItem $pagingData ページネーション用
     * @return PagingItem
     * @throws AspitException DBエラー発生時
     */
    public function selectPageData(array $criteria, PagingItem $pagingData): PagingItem
    {
        //条件のデフォルト値をマージ
        $criteria += [
            'pkey' => 0,
        ];
        //プリペアドステートメント
        $stmt = $this->createStatement($criteria);

        //ページ制御取得
        $pagingData = $stmt->selectPageData($pagingData);
        $stmt = NULL;

        //結果データ編集
        $data = [];
        foreach ($pagingData->data as $row) {
            if ($criteria['pkey']) {
                $item = [
                    'pkey' => str_pad($row['企業CD'], 8, '0', STR_PAD_LEFT)
                        . str_pad($row['管理区分CD'], 2, '0', STR_PAD_LEFT),
                    'code' => $row['管理区分CD'],
                    'name' => $row['管理区分名称'],
                ];
            } else {
                $item = [
                    'code' => $row['管理区分CD'],
                    'name' => $row['管理区分名称'],
                ];
            }
            $data[] = $item;
        }
        $pagingData->data = $data;
        return $pagingData;
    }

    /**
     * プリペアドステートメントの作成処理。
     *
     * @param array $criteria 検索条件
     *                        [
     *                        'fcmode'        => 'FCMode',
     *                        'tenpoKubun'    => '抽出店舗区分',
     *                        'baseDate'      => '閉店基点日(yyyy/MM/dd)',
     *                        'codeFrom'      => '管理区分CD(From)',
     *                        'codeTo'        => '管理区分CD(To)',
     *                        'name'          => '管理区分名称',
     *                        'kigyoCode'     => '企業CD',
     *                        'pkey'          => '1(true):主キー単位でレコード取得、0(false):コード単位でレコード取得',
     *                        ]
     * @return AspitStatement プリペアドステートメントクラスのオブジェクト。
     * @throws AspitUnexpectedException 未サポートの呼び出しが実行された場合
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function createStatement(array $criteria): AspitStatement
    {
        //条件のデフォルト値をマージ
        $criteria += [
            'fcmode'     => FcMode::NORMAL,
            'tenpoKubun' => TenpoKubun::ALL,
            'baseDate'   => '',
            'codeFrom'   => 0,
            'codeTo'     => 99,
            'name'       => '',
            'kigyoCode'  => 0,
            'pkey'       => 0,
        ];

        //利用可否確認
        switch ($this->getAspitSession()->workUserType()) {
            case UserType::HONBU:
            case UserType::TENPO:
            case UserType::SVR:
                //OK（Rev 18.3.28に実装）
                break;
            default:
                //他（管理者・仕入先・メーカー）はサポート無し
                throw new AspitUnexpectedException();
        }

        //条件の詳細確認
        //・コード（From・To）
        $criteria['codeFrom'] = ctype_digit($criteria['codeFrom']) ? (int)$criteria['codeFrom'] : 0;
        $criteria['codeTo'] = ctype_digit($criteria['codeTo']) ? (int)$criteria['codeTo'] : 99;
        //・企業CD
        $criteria['kigyoCode'] = ctype_digit($criteria['kigyoCode']) ? (int)$criteria['kigyoCode'] : 0;

        //SQL構築
        if ($criteria['pkey']) {
            $sql = <<<SQL
SELECT
 M_管理区分.[企業CD]
,M_管理区分.[管理区分CD]
,M_管理区分.[管理区分名称]
FROM [M_管理区分] WITH(NOLOCK)
SQL;
        } else {
            $sql = <<<SQL
SELECT DISTINCT
 M_管理区分.[管理区分CD]
,M_管理区分.[管理区分名称]
FROM [M_管理区分] WITH(NOLOCK)
SQL;
        }
        $sql .= <<<PARTS
 INNER JOIN (
   SELECT 企業CD,ソート用企業
   FROM (SELECT 0 AS 企業CD, '' AS 企業名称, '' AS 企業略称, 0 AS ソート用企業) AS 抽出企業
   GROUP BY 企業CD,ソート用企業
 ) AS WK_企業
 ON WK_企業.企業CD = [M_管理区分].[企業CD]
WHERE M_管理区分.[管理区分CD] BETWEEN :codeFrom AND :codeTo
  AND M_管理区分.[管理区分名称] LIKE :nameLike
  AND M_管理区分.[企業CD] = :kigyoCode
PARTS;
        if ($criteria['pkey']) {
            $sql .= <<<'PARTS'
 ORDER BY 
 WK_企業.ソート用企業
,M_管理区分.[管理区分CD]
,M_管理区分.[管理区分名称]
PARTS;
        } else {
            $sql .= <<<'PARTS'
 ORDER BY 
 M_管理区分.[管理区分CD]
,M_管理区分.[管理区分名称]
PARTS;
        }
        $search = '(SELECT 0 AS 企業CD, \'\' AS 企業名称, \'\' AS 企業略称, 0 AS ソート用企業) AS 抽出企業';
        $replace = '(' . $this->getSelectedKigyoSubQuery($criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix') . ') AS 抽出企業';
        $sql = str_replace($search, $replace, $sql);
        if ($criteria['name'] === '') {
            $sql = str_replace(' AND M_管理区分.[管理区分名称] LIKE :nameLike', '', $sql);
        }
        if ($criteria['kigyoCode'] === 0) {
            $sql = str_replace(' AND M_管理区分.[企業CD] = :kigyoCode', '', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $this->bindSelectedKigyoValue($stmt, $criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix');
        $stmt->bindIntValue('codeFrom', $criteria['codeFrom']);
        $stmt->bindIntValue('codeTo', $criteria['codeTo']);
        if ($criteria['name'] !== '') {
            $nameLike = $this->formatToFuzzySearch($criteria['name']);
            $stmt->bindStrValue('nameLike', $nameLike);
        }
        if ($criteria['kigyoCode'] !== 0) {
            $stmt->bindIntValue('kigyoCode', $criteria['kigyoCode']);
        }
        return $stmt;
    }
}