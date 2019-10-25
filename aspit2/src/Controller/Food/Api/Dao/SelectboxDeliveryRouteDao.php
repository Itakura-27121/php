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
 * 「配送ルート」セレクトボックス・検索レイヤ用のDAOクラス。
 *
 * このクラスの修正時は以下ファイルも更新すること！！
 * ・doc\セレクトボックス・検索レイヤ共通部品の個別パラメータ\deliveryRoute.md
 *
 * @category DataAccessObject
 * @version  Rev 19.4.22  No.18_015 軽減税率対応(s-57) 新規作成 by 松尾
 * @version  Rev 19.6.24  No.18_044 食材別出荷入力の機能追加(s-858) 検索条件の「eigyoshoCode」を修正 by 吉村
 */
class SelectboxDeliveryRouteDao extends BaseSelectboxDao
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
     * 「配送ルート」リストデータ存在チェック処理。
     *
     * @param array $criteria 検索条件
     *                        企業本部・店舗・SVRユーザログオン時：未サポート
     *                        仕入先ユーザログオン時：
     *                        [
     *                        'eigyoshoCode' => '指定営業所CD（※通常は指定しないこと。'':デフォルト（ログオン情報依存)、0:営業所未設定、99999:全ての営業所）',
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
     * 「配送ルート」セレクトボックス用リストデータ取得処理。
     *
     * @param array $criteria 検索条件
     *                        企業本部・店舗・SVRユーザログオン時：未サポート
     *                        仕入先ユーザログオン時：
     *                        [
     *                        'eigyoshoCode'           => '指定営業所CD（※通常は指定しないこと。'':デフォルト（ログオン情報依存)、0:営業所未設定、99999:全ての営業所）',
     *                        'deliveryRouteGroupCode' => '配送ﾙｰﾄｸﾞﾙｰﾌﾟCD',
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
        foreach ($rows as &$row) {
            $row['pkey'] = str_pad($row['仕入先CD'], 8, '0', STR_PAD_LEFT)
                . str_pad($row['営業所CD'], 3, '0', STR_PAD_LEFT)
                . str_pad($row['配送ﾙｰﾄCD'], 4, '0', STR_PAD_LEFT);
            $row['code'] = $row['配送ﾙｰﾄCD'];
            $row['name'] = $row['配送ﾙｰﾄ名称'];
        }
        return $rows;
    }

    /**
     * 「配送ルート」検索レイヤ用リストデータ取得処理。
     *
     * @param array      $criteria   検索条件
     *                               企業本部・店舗・SVRユーザログオン時：未サポート
     *                               仕入先ユーザログオン時：
     *                               [
     *                               'eigyoshoCode'           => '指定営業所CD（※通常は指定しないこと。'':デフォルト（ログオン情報依存)、0:営業所未設定、99999:全ての営業所）',
     *                               'deliveryRouteGroupCode' => '配送ﾙｰﾄｸﾞﾙｰﾌﾟCD',
     *                               'codeFrom'               => '配送ﾙｰﾄCD(From)',
     *                               'codeTo'                 => '配送ﾙｰﾄCD(To)',
     *                               'name'                   => '配送ﾙｰﾄ名称',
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
                'pkey' => str_pad($row['仕入先CD'], 8, '0', STR_PAD_LEFT)
                    . str_pad($row['営業所CD'], 3, '0', STR_PAD_LEFT)
                    . str_pad($row['配送ﾙｰﾄCD'], 4, '0', STR_PAD_LEFT),
                'code' => $row['配送ﾙｰﾄCD'],
                'name' => $row['配送ﾙｰﾄ名称'],
            ];
            $data[] = $item;
        }
        $pagingData->data = $data;
        return $pagingData;
    }

    /**
     * プリペアドステートメントの作成処理。
     *
     * @param array $criteria  検索条件
     *                         企業本部・店舗・SVRユーザログオン時：未サポート
     *                         仕入先ユーザログオン時：
     *                         [
     *                         'eigyoshoCode'           => '指定営業所CD（※通常は指定しないこと。'':デフォルト（ログオン情報依存)、0:営業所未設定、99999:全ての営業所）',
     *                         'deliveryRouteGroupCode' => '配送ﾙｰﾄｸﾞﾙｰﾌﾟCD',
     *                         'codeFrom'               => '配送ﾙｰﾄCD(From)',
     *                         'codeTo'                 => '配送ﾙｰﾄCD(To)',
     *                         'name'                   => '配送ﾙｰﾄ名称',
     *                         ]
     * @return AspitStatement プリペアドステートメントクラスのオブジェクト。
     * @throws AspitUnexpectedException 未サポートの呼び出しが実行された場合
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function createStatement(array $criteria): AspitStatement
    {
        $aspitSession = $this->getAspitSession();
        //条件のデフォルト値をマージ
        $criteria += [
            'shiiresakiCode'         => 0,
            'eigyoshoCode'           => '',
            'deliveryRouteGroupCode' => 0,
            'codeFrom'               => 0,
            'codeTo'                 => 9999,
            'name'                   => '',
        ];

        //利用可否確認
        switch ($aspitSession->workUserType()) {
            case UserType::SHIIRE:
                //OK（Rev 19.4.22に実装）
                $criteria['shiiresakiCode'] = $aspitSession->workComCode();
                if ($criteria['eigyoshoCode'] === '') {
                    $criteria['eigyoshoCode'] = $aspitSession->workBrcCode();
                }
                break;
            default:
                //他（管理者・企業・メーカー）はサポート無し
                throw new AspitUnexpectedException();
        }

        //条件の詳細確認
        //・コード（From・To）
        $criteria['codeFrom'] = ctype_digit($criteria['codeFrom']) ? (int)$criteria['codeFrom'] : 0;
        $criteria['codeTo'] = ctype_digit($criteria['codeTo']) ? (int)$criteria['codeTo'] : 9999;
        //・仕入先CD
        $criteria['shiiresakiCode'] = ctype_digit($criteria['shiiresakiCode']) ? (int)$criteria['shiiresakiCode'] : 0;
        //・営業所CD
        $criteria['eigyoshoCode'] = ctype_digit($criteria['eigyoshoCode']) ? (int)$criteria['eigyoshoCode'] : 0;
        //・配送ﾙｰﾄｸﾞﾙｰﾌﾟCD
        $criteria['deliveryRouteGroupCode'] = ctype_digit($criteria['deliveryRouteGroupCode']) ? (int)$criteria['deliveryRouteGroupCode'] : 0;

        //SQL構築
        $sql = <<<SQL
SELECT [M_配送ﾙｰﾄ].[配送ﾙｰﾄCD]
      ,[M_配送ﾙｰﾄ].[配送ﾙｰﾄ名称]
      ,[M_配送ﾙｰﾄ].[仕入先CD]
      ,[M_配送ﾙｰﾄ].[営業所CD]
  FROM [M_配送ﾙｰﾄ] WITH(NOLOCK)
 INNER JOIN [M_配送ﾙｰﾄ設定] WITH(NOLOCK)
    ON [M_配送ﾙｰﾄ設定].[仕入先CD] = [M_配送ﾙｰﾄ].[仕入先CD]
   AND [M_配送ﾙｰﾄ設定].[営業所CD] = [M_配送ﾙｰﾄ].[営業所CD]
   AND [M_配送ﾙｰﾄ設定].[配送ﾙｰﾄCD] = [M_配送ﾙｰﾄ].[配送ﾙｰﾄCD]
 WHERE [M_配送ﾙｰﾄ].[配送ﾙｰﾄCD] BETWEEN :codeFrom AND :codeTo
   AND [M_配送ﾙｰﾄ].[配送ﾙｰﾄ名称] LIKE :nameLike
   AND [M_配送ﾙｰﾄ].[仕入先CD] = :shiiresakiCode
   AND [M_配送ﾙｰﾄ].[営業所CD] = :eigyoshoCode
   AND [M_配送ﾙｰﾄ設定].[配送ﾙｰﾄｸﾞﾙｰﾌﾟCD] = :deliveryRouteGroupCode
 ORDER BY
       [M_配送ﾙｰﾄ].[配送ﾙｰﾄCD]
SQL;
        if ($criteria['name'] === '') {
            $sql = str_replace(' AND [M_配送ﾙｰﾄ].[配送ﾙｰﾄ名称] LIKE :nameLike', '', $sql);
        }
        if ($criteria['deliveryRouteGroupCode'] === 0) {
            $sql = str_replace(' AND [M_配送ﾙｰﾄ設定].[配送ﾙｰﾄｸﾞﾙｰﾌﾟCD] = :deliveryRouteGroupCode', '', $sql);
        }
        if ($criteria['eigyoshoCode'] === 99999) {
            $sql = str_replace(' AND [M_配送ﾙｰﾄ].[営業所CD] = :eigyoshoCode', '', $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('codeFrom', $criteria['codeFrom']);
        $stmt->bindIntValue('codeTo', $criteria['codeTo']);
        if ($criteria['name'] !== '') {
            $nameLike = $this->formatToFuzzySearch($criteria['name']);
            $stmt->bindStrValue('nameLike', $nameLike);
        }
        //仕入先の指定
        $stmt->bindIntValue('shiiresakiCode', $criteria['shiiresakiCode']);
        //営業所の指定
        if ($criteria['eigyoshoCode'] !== 99999) {
            $stmt->bindIntValue('eigyoshoCode', $criteria['eigyoshoCode']);
        }

        //配送ルートグループの指定（配送ﾙｰﾄｸﾞﾙｰﾌﾟCD = 99999 の場合、配送ルートグループ未設定のものに絞り込む）
        if ($criteria['deliveryRouteGroupCode'] !== 0) {
            $stmt->bindIntValue('deliveryRouteGroupCode', $criteria['deliveryRouteGroupCode'] === 99999 ? 0 : $criteria['deliveryRouteGroupCode']);
        }

        return $stmt;
    }
}