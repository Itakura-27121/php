<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Api\Dao;

//インポート
use App\Common\Dao\AspitStatement;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitUnexpectedException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;

/**
 * 「帳合先」セレクトボックス用のDAOクラス。
 *
 * このクラスの修正時は以下ファイルも更新すること！！
 * ・doc\セレクトボックス・検索レイヤ共通部品の個別パラメータ\choaiSaki.md
 *
 * @category DataAccessObject
 * @version  Rev 24.1.22  V2A9-861 トーホー様買掛システム（2次フェーズ）（s-1263） 新規作成 by 廣瀬
 */
class SelectboxChoaiSakiDao extends BaseSelectboxDao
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
     * 「帳合先」リストデータ存在チェック処理。
     *
     * @param array $criteria 検索条件
     *                        [
     *                        現状なし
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
     * 「帳合先」セレクトボックス用リストデータ取得処理。
     *
     * @param array $criteria 検索条件
     *                        [
     *                        'kigyoCode'                  => '企業CD',
     *                        'tenpoCode'                  => '店舗CD',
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
                'pkey' => $row['仕入先CD'],
                'code' => $row['仕入先CD'],
                'name' => $row['仕入先略称'],
            ];
            $data[] = $item;
        }
        return $data;
    }

    /**
     * 「帳合先」検索レイヤ用リストデータ取得処理。
     * 現時点では非対応(2024.01.22)
     *
     * @param array      $criteria   検索条件
     *                               [
     *                               'kigyoCode'                  => '企業CD',
     *                               'tenpoCode'                  => '店舗CD',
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
                'pkey' => $row['仕入先CD'],
                'code' => $row['仕入先CD'],
                'name' => $row['仕入先略称'],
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
     *                        'kigyoCode'                  => '企業CD',
     *                        'tenpoCode'                  => '店舗CD',
     *                        ]
     * @return AspitStatement プリペアドステートメントクラスのオブジェクト。
     * @throws AspitUnexpectedException 未サポートの呼び出しが実行された場合
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function createStatement(array $criteria): AspitStatement
    {
        //条件のデフォルト値をマージ
        $criteria += [
            'kigyoCode'                  => 0,
            'tenpoCode'                  => 0,
        ];

        //利用可否確認
        $aspitSession = $this->getAspitSession();
        switch ($aspitSession->workUserType()) {
            case UserType::SHIIRE:
                //仕入先のみサポート
                break;
            default:
                //他（管理者・企業・メーカー）はサポート無し
                throw new AspitUnexpectedException();
        }

        //条件の詳細確認
        //・企業CD
        $criteria['kigyoCode'] = ctype_digit($criteria['kigyoCode']) ? (int)$criteria['kigyoCode'] : 0;
        //・店舗CD
        $criteria['tenpoCode'] = ctype_digit($criteria['tenpoCode']) ? (int)$criteria['tenpoCode'] : 0;

        //SQL構築
        $sql = <<<SQL
SELECT DISTINCT
 [M_仕入先].[仕入先CD]
,[M_仕入先].[仕入先略称]
FROM [M_仕入先] WITH(NOLOCK)
SQL;

        $sql .= <<<PARTS
 WHERE EXISTS (
    SELECT * FROM [M_ﾄｰﾎｰ取引帳合先店舗関連] WITH(NOLOCK)
    WHERE [M_ﾄｰﾎｰ取引帳合先店舗関連].[帳合仕入先CD] = [M_仕入先].[仕入先CD]
    AND [M_ﾄｰﾎｰ取引帳合先店舗関連].[メーカー仕入先CD] = :shiiresakiCode
PARTS;

        if ($criteria['kigyoCode'] > 0) {
            $sql .= <<<PARTS
 AND [M_ﾄｰﾎｰ取引帳合先店舗関連].[企業CD] = :kigyoCode
AND [M_ﾄｰﾎｰ取引帳合先店舗関連].[店舗CD] = :tenpoCode
PARTS;
        }

        $sql .= <<<PARTS
)
ORDER BY [M_仕入先].[仕入先CD]
PARTS;

        $stmt = $this->prepare($sql);
        $this->logger->debug($sql);
        $stmt->bindIntValue('shiiresakiCode', $aspitSession->workComCode());
        if ($criteria['kigyoCode'] > 0) {
            $stmt->bindIntValue('kigyoCode', $criteria['kigyoCode']);
            $stmt->bindIntValue('tenpoCode', $criteria['tenpoCode']);
        }
        return $stmt;
    }
}
