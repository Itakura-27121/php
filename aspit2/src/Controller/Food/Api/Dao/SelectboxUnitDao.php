<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Api\Dao;

//インポート
use App\Common\Dao\AspitStatement;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;

/**
 * 「単位」セレクトボックス・検索レイヤ用のDAOクラス。
 *
 * このクラスの修正時は以下ファイルも更新すること！！
 * ・doc\テキスト型の検索レイヤについて\unit.md
 *
 * @category DataAccessObject
 * @version  Rev 18.12.11 No.18_041 食材マスタ関連機能改修 新規作成 by 松尾
 */
class SelectboxUnitDao extends BaseSelectboxDao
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
     * 「単位」リストデータ存在チェック処理。
     *
     * @param array $criteria 検索条件 = [無し]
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
     * 「単位」セレクトボックス用リストデータ取得処理。
     *
     * @param array $criteria 検索条件 = [無し]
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
                'pkey' => $row['単位CD'],
                'code' => $row['単位CD'],
                'name' => $row['単位名称'],
            ];
            $data[] = $item;
        }
        return $data;
    }

    /**
     * 「単位」検索レイヤ用リストデータ取得処理。
     *
     * @param array      $criteria   検索条件
     *                               [
     *                               'codeFrom'             =>'単位CD(From)',
     *                               'codeTo'               =>'単位CD(To)',
     *                               'name'                 =>'単位名称',
     *                               ]
     * @param PagingItem $pagingData ページネーション用
     * @return PagingItem
     * @throws AspitException DBエラー発生時
     */
    public function selectPageData(array $criteria, PagingItem $pagingData): PagingItem
    {
        //プリペアドステートメント
        $stmt = $this->createStatement($criteria);

        //ページ制御取得
        $pagingData = $stmt->selectPageData($pagingData);
        $stmt = NULL;

        //結果データ編集
        $data = [];
        foreach ($pagingData->data as $row) {
            $item = [
                'pkey' => $row['単位CD'],
                'code' => $row['単位CD'],
                'name' => $row['単位名称'],
            ];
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
     *                        'codeFrom'             =>'単位CD(From)',
     *                        'codeTo'               =>'単位CD(To)',
     *                        'name'                 =>'単位名称',
     *                        ]
     * @return AspitStatement プリペアドステートメントクラスのオブジェクト。
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function createStatement(array $criteria): AspitStatement
    {
        //条件のデフォルト値をマージ
        $criteria += [
            'codeFrom' => 0,
            'codeTo'   => 9999,
            'name'     => '',
        ];

        //条件の詳細確認
        //・コード（From・To）
        $criteria['codeFrom'] = ctype_digit($criteria['codeFrom']) ? (int)$criteria['codeFrom'] : 0;
        $criteria['codeTo'] = ctype_digit($criteria['codeTo']) ? (int)$criteria['codeTo'] : 9999;

        //SQL構築
        $sql = <<<SQL
SELECT
 M_単位.[単位CD]
,M_単位.[単位名称]
FROM M_単位 WITH(NOLOCK)
 WHERE [M_単位].[単位CD] BETWEEN :codeFrom AND :codeTo
SQL;

        if ($criteria['name'] !== '') {
            $sql .= ' AND [M_単位].[単位名称] LIKE :nameLike';
        }
        $sql .= " ORDER BY ";
        $sql .= "  M_単位.[単位CD]  ";
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('codeFrom', $criteria['codeFrom']);
        $stmt->bindIntValue('codeTo', $criteria['codeTo']);
        if ($criteria['name'] !== '') {
            $nameLike = $this->formatToFuzzySearch($criteria['name']);
            $stmt->bindStrValue('nameLike', $nameLike);
        }
        return $stmt;
    }
}