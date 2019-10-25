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
use App\Common\Exception\AspitUnimplementedException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;

/**
 * 「食材承認担当」セレクトボックス・検索レイヤ用のDAOクラス。
 *
 * このクラスの修正時は以下ファイルも更新すること！！
 * ・doc\セレクトボックス・検索レイヤ共通部品の個別パラメータ\shonintanto.md
 *
 * @category DataAccessObject
 * @version  Rev 18.12.25 No.18_041 食材マスタ関連機能改修(s-715,s-756,s-798,s-797,s-802,s-847,s-859,s-873) 新規作成 by 吉村
 */
class SelectboxShonintantoDao extends BaseSelectboxDao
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
     * 「食材承認担当」リストデータ存在チェック処理。
     *
     * @param array $criteria 検索条件
     *                        企業本部・店舗・SVRユーザログオン時：
     *                        [
     *                        'fcmode'     => 'FCMode',
     *                        'tenpoKubun' => '抽出店舗区分',
     *                        'baseDate'   => '閉店基点日(yyyy/MM/dd)',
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
     * 「食材承認担当」セレクトボックス用リストデータ取得処理。
     *
     * @param array $criteria 検索条件
     *                        企業本部・店舗・SVRユーザログオン時：
     *                        [
     *                        'fcmode'     => 'FCMode',
     *                        'tenpoKubun' => '抽出店舗区分',
     *                        'baseDate'   => '閉店基点日(yyyy/MM/dd)',
     *                        'kigyoCode' => '企業CD',
     *                        ]
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectList(array $criteria): array
    {
        //プリペアドステートメント
        $stmt = $this->createStatement($criteria);

        //複数項目取得
        $rows = $stmt->selectArrayData();
        $stmt = NULL;

        //結果データ作成
        $data = [];
        foreach ($rows as $row) {
            $item = [
                'pkey' => str_pad($row['企業CD'], 8, '0', STR_PAD_LEFT) . str_pad($row['食材承認担当CD'], 4, '0', STR_PAD_LEFT),
                'code' => $row['食材承認担当CD'],
                'name' => $row['食材承認担当名'],
            ];
            $data[] = $item;
        }
        return $data;
    }

    /**
     * 「食材承認担当」検索レイヤ用リストデータ取得処理。
     *
     * @param array      $criteria   検索条件
     *                               企業本部・店舗・SVRユーザログオン時：
     *                               [
     *                               'fcmode'     => 'FCMode',
     *                               'tenpoKubun' => '抽出店舗区分',
     *                               'baseDate'   => '閉店基点日(yyyy/MM/dd)',
     *                               'kigyoCode'  => '企業CD',
     *                               'codeFrom'   => '食材承認担当CD(From)',
     *                               'codeTo'     => '食材承認担当CD(To)',
     *                               'name'       => '食材承認担当名',
     *                               ]
     * @param PagingItem $pagingData ページネーション用
     * @return PagingItem
     * @throws AspitException DBエラー発生時
     */
    public function selectPageData(array $criteria, PagingItem $pagingData): PagingItem
    {
        //サポート無し
        throw new AspitUnimplementedException();
    }

    /**
     * プリペアドステートメントの作成処理。
     *
     * @param array $criteria 検索条件
     *                        企業本部・店舗・SVRユーザログオン時：
     *                        [
     *                        'fcmode'     => 'FCMode',
     *                        'tenpoKubun' => '抽出店舗区分',
     *                        'baseDate'   => '閉店基点日(yyyy/MM/dd)',
     *                        'kigyoCode'  => '企業CD',
     *                        'codeFrom'   => '食材承認担当CD(From)',
     *                        'codeTo'     => '食材承認担当CD(To)',
     *                        'name'       => '食材承認担当名',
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
            'kigyoCode'  => 0,
            'codeFrom'   => 0,
            'codeTo'     => 9999,
            'name'       => '',
        ];

        //利用可否確認
        switch ($this->getAspitSession()->workUserType()) {
            case UserType::HONBU:
            case UserType::TENPO:
            case UserType::SVR:
                //OK（Rev 17.7.20に実装）
                break;
            default:
                //他（仕入先・管理者・メーカー）はサポート無し
                throw new AspitUnexpectedException();
        }

        //条件の詳細確認
        //・コード（From・To）
        $criteria['codeFrom'] = ctype_digit($criteria['codeFrom']) ? (int)$criteria['codeFrom'] : 0;
        $criteria['codeTo'] = ctype_digit($criteria['codeTo']) ? (int)$criteria['codeTo'] : 9999;
        //・企業CD
        $criteria['kigyoCode'] = ctype_digit($criteria['kigyoCode']) ? (int)$criteria['kigyoCode'] : 0;

        //SQL構築
        $sql = <<<SQL
SELECT 
 [M_食材承認担当].[企業CD]
,[M_食材承認担当].[食材承認担当CD]
,[M_食材承認担当].[食材承認担当名]
FROM [M_食材承認担当] WITH(NOLOCK) 
 INNER JOIN (
   SELECT 企業CD,ソート用企業
   FROM (SELECT 0 AS 企業CD, '' AS 企業名称, '' AS 企業略称, 0 AS ソート用企業) AS 抽出企業
   GROUP BY 企業CD,ソート用企業
 ) AS WK_企業
 ON WK_企業.企業CD = [M_食材承認担当].[企業CD]
WHERE [M_食材承認担当].[食材承認担当CD] BETWEEN :codeFrom AND :codeTo
  AND [M_食材承認担当].[食材承認担当名] LIKE :nameLike
  AND [M_食材承認担当].[企業CD] = :kigyoCode
  AND EXISTS 
(SELECT * FROM [M_食材承認担当ユーザ関連付け] WITH(NOLOCK) 
 WHERE [M_食材承認担当ユーザ関連付け].[企業CD] = [M_食材承認担当].[企業CD]
   AND [M_食材承認担当ユーザ関連付け].[食材承認担当CD] = [M_食材承認担当].[食材承認担当CD]
)
ORDER BY 
 WK_企業.ソート用企業
,M_食材承認担当.[食材承認担当CD]
SQL;
        $search = "(SELECT 0 AS 企業CD, '' AS 企業名称, '' AS 企業略称, 0 AS ソート用企業) AS 抽出企業";
        $replace = '(' . $this->getSelectedKigyoSubQuery_kigyo($criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix') . ') AS 抽出企業';
        $sql = str_replace($search, $replace, $sql);
        if ($criteria['name'] === '') {
            $sql = str_replace(' AND [M_食材承認担当].[食材承認担当名] LIKE :nameLike', '', $sql);
        }
        if ($criteria['kigyoCode'] === 0) {
            $sql = str_replace(' AND [M_食材承認担当].[企業CD] = :kigyoCode', '', $sql);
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