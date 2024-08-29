<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Api\Dao;

//インポート
use App\Common\Dao\AspitStatement;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitUnexpectedException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;

/**
 * 「メーカー」セレクトボックス用のDAOクラス。
 *
 * このクラスの修正時は以下ファイルも更新すること！！
 * ・doc\セレクトボックス・検索レイヤ共通部品の個別パラメータ\maker.md
 *
 * @category DataAccessObject
 * @version  Rev 23.8.8   V2A9-98 食の安心情報サービスリニューアル（ｓ-1162）新規作成 by 徳永
 * @version  Rev 24.8.29  V2A9-1114 【保守対応】メーカー名検索について（help-12261） by 川村
 */
class SelectboxMakerDao extends BaseSelectboxDao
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
     * 「メーカー」リストデータ存在チェック処理。
     *
     * @param array $criteria 検索条件
     *                        [
     *                        'fcmode'                     => 'FCMode',
     *                        'baseDate'                   => '閉店基点日(yyyy/MM/dd)',
     *                        'shiiresakiCode'             => '仕入先CD',
     *                        'codeFrom'                   => 'ASPITﾒｰｶｰCD(From)',
     *                        'codeTo'                     => 'ASPITﾒｰｶｰCD(To)',
     *                        'name'                       => 'ﾒｰｶｰ略称',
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
     * 「メーカー」セレクトボックス用リストデータ取得処理。
     *
     * @param array $criteria 検索条件
     *                        [
     *                        'fcmode'                     => 'FCMode',
     *                        'baseDate'                   => '閉店基点日(yyyy/MM/dd)',
     *                        'shiiresakiCode'             => '仕入先CD',
     *                        'codeFrom'                   => 'ASPITﾒｰｶｰCD(From)',
     *                        'codeTo'                     => 'ASPITﾒｰｶｰCD(To)',
     *                        'name'                       => 'ﾒｰｶｰ略称',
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
                'pkey' => $row['ﾒｰｶｰCD'],
                'code' => $row['ﾒｰｶｰCD'],
                'name' => $row['ﾒｰｶｰ略称'],
            ];
            $data[] = $item;
        }
        return $data;
    }

    /**
     * 「メーカー」検索レイヤ用リストデータ取得処理。
     *
     * @param array      $criteria   検索条件
     *                               [
     *                               'fcmode'    　　　=> 'FCMode',
     *                               'baseDate'  　　　=> '閉店基点日(yyyy/MM/dd)',
     *                               'shiiresakiCode' => '仕入先CD',
     *                               'codeFrom'  　　　=> 'ASPITﾒｰｶｰCD(From)',
     *                               'codeTo'    　　　=> 'ASPITﾒｰｶｰCD(To)',
     *                               'name'      　　　=> 'ﾒｰｶｰ略称',
     *                               ]
     *
     *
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
                'pkey' => $row['ﾒｰｶｰCD'],
                'code' => $row['ﾒｰｶｰCD'],
                'name' => $row['ﾒｰｶｰ略称'],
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
     *                        'fcmode'                     => 'FCMode',
     *                        'baseDate'                   => '閉店基点日(yyyy/MM/dd)',
     *                        'shiiresakiCode'             => '仕入先CD',
     *                        'codeFrom'                   => 'ASPITﾒｰｶｰCD(From)',
     *                        'codeTo'                     => 'ASPITﾒｰｶｰCD(To)',
     *                        'name'                       => 'ﾒｰｶｰ略称',
     *                        ]
     * @return AspitStatement プリペアドステートメントクラスのオブジェクト。
     * @throws AspitUnexpectedException 未サポートの呼び出しが実行された場合
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function createStatement(array $criteria): AspitStatement
    {
        //条件のデフォルト値をマージ
        $criteria += [
            'fcmode'         => FcMode::NORMAL,
            'baseDate'       => '',
            'shiiresakiCode' => 0,
            'codeFrom'       => 0,
            'codeTo'         => 99999999,
            'name'           => '',
        ];

        //利用可否確認
        $aspitSession = $this->getAspitSession();
        switch ($aspitSession->workUserType()) {
            case UserType::SHIIRE:
                if (!($criteria['shiiresakiCode'])) {
                    $criteria['shiiresakiCode'] = $aspitSession->workComCode();
                }
                break;
            default:
                //他（管理者・企業・メーカー）はサポート無し
                throw new AspitUnexpectedException();
        }

        //条件の詳細確認
        $criteria['codeFrom'] = ctype_digit($criteria['codeFrom']) ? (int)$criteria['codeFrom'] : 0;
        $criteria['codeTo'] = ctype_digit($criteria['codeTo']) ? (int)$criteria['codeTo'] : 99999999;

        //SQL構築
        $sql = <<<SQL
SELECT DISTINCT
 [M_ﾒｰｶｰ].[ASPITﾒｰｶｰCD] AS ﾒｰｶｰCD
,[M_ﾒｰｶｰ].[ﾒｰｶｰ略称]
FROM [M_ﾒｰｶｰ仕入先]
  LEFT JOIN [M_ﾒｰｶｰ]
  ON [M_ﾒｰｶｰ].[ASPITﾒｰｶｰCD] = [M_ﾒｰｶｰ仕入先].[AspitﾒｰｶｰCD]
WHERE [M_ﾒｰｶｰ仕入先].[関連仕入先CD] = :shiiresakiCode
AND [M_ﾒｰｶｰ].[ASPITﾒｰｶｰCD] BETWEEN :codeFrom AND :codeTo
SQL;

        if ($criteria['name'] !== '') {
            $sql .= ' AND ([M_ﾒｰｶｰ].[ﾒｰｶｰ名称] LIKE :nameLike_1 OR [M_ﾒｰｶｰ].[ﾒｰｶｰ略称] LIKE :nameLike_2)';
        }
        $sql .= ' ORDER BY [M_ﾒｰｶｰ].[ASPITﾒｰｶｰCD]';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $criteria['shiiresakiCode']);
        if ($criteria['name'] !== '') {
            $nameLike = $this->formatToFuzzySearch($criteria['name']);
            $stmt->bindStrValue('nameLike_1', $nameLike);
            $stmt->bindStrValue('nameLike_2', $nameLike);
        }
        $stmt->bindIntValue('codeFrom', $criteria['codeFrom']);
        $stmt->bindIntValue('codeTo', $criteria['codeTo']);
        return $stmt;
    }
}
