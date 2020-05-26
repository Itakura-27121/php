<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Api\Dao;

//インポート
use App\Common\Dao\AspitStatement;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitUnexpectedException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;

/**
 * 「銀行支店」セレクトボックス・検索レイヤ用のDAOクラス。
 *
 * このクラスの修正時は以下ファイルも更新すること！！
 * ・doc\セレクトボックス・検索レイヤ共通部品の個別パラメータ\bankBranch.md
 *
 * @category DataAccessObject
 * @version  Rev 20.5.21  No.72 FC請求の適格請求書対応（s-1017） 新規作成 by 川村
 */
class SelectboxBankBranchDao extends BaseSelectboxDao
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
     * 「銀行支店」リストデータ存在チェック処理。
     *
     * @param array $criteria 検索条件
     *                        共通項目：
     *                        [
     *                        'bankCode' => '銀行CD'　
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
     * 「銀行支店」セレクトボックス用リストデータ取得処理。
     *
     * @param array $criteria 検索条件
     *                        共通項目：
     *                        [
     *                        'bankCode' => '銀行CD'　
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
                'pkey' => str_pad($row['銀行CD'], 4, '0', STR_PAD_LEFT) . str_pad($row['銀行支店CD'], 4, '0', STR_PAD_LEFT),
                'code' => $row['銀行支店CD'],
                'name' => $row['支店名'],
            ];
            $data[] = $item;
        }
        return $data;
    }

    /**
     * 「銀行支店」検索レイヤ用リストデータ取得処理。
     *
     * @param array      $criteria   検索条件
     *                               共通項目：
     *                               [
     *                               'bankCode' => '銀行CD'　
     *                               'codeFrom' => '銀行支店CD(From)',
     *                               'codeTo'   => '銀行支店CD(To)',
     *                               'name'     => '支店名',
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
                'pkey' => str_pad($row['銀行CD'], 4, '0', STR_PAD_LEFT) . str_pad($row['銀行支店CD'], 4, '0', STR_PAD_LEFT),
                'code' => $row['銀行支店CD'],
                'name' => $row['支店名'],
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
     *                        共通項目：
     *                        [
     *                        'bankCode' => '銀行CD'　
     *                        'codeFrom' => '銀行支店CD(From)',
     *                        'codeTo'   => '銀行支店CD(To)',
     *                        'name'     => '支店名',
     *                        ]
     * @return AspitStatement プリペアドステートメントクラスのオブジェクト。
     * @throws AspitUnexpectedException 未サポートの呼び出しが実行された場合
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function createStatement(array $criteria): AspitStatement
    {
        //条件のデフォルト値をマージ
        $criteria += [
            'codeFrom' => 0,
            'codeTo'   => 9999,
            'name'     => '',
            'bankCode' => 0,
        ];

        //利用可否確認
        $aspitSession = $this->getAspitSession();
        switch ($aspitSession->workUserType()) {
            case UserType::HONBU:
            case UserType::TENPO:
            case UserType::SVR:
            case UserType::SHIIRE:
                //OK（Rev 20.5.25に実装）
                break;
            default:
                //他（管理者・メーカー）はサポート無し
                throw new AspitUnexpectedException();
        }

        //条件の詳細確認
        //・コード（From・To）
        $criteria['codeFrom'] = ctype_digit($criteria['codeFrom']) ? (int)$criteria['codeFrom'] : 0;
        $criteria['codeTo'] = ctype_digit($criteria['codeTo']) ? (int)$criteria['codeTo'] : 9999;
        //・銀行CD
        $criteria['bankCode'] = ctype_digit($criteria['bankCode']) ? (int)$criteria['bankCode'] : 0;

        //SQL構築
        $sql = <<<SQL
SELECT
 [M_銀行支店].[銀行CD]
,[M_銀行支店].[銀行支店CD]
,[M_銀行支店].[支店名]
 FROM [M_銀行支店] WITH(NOLOCK)
 WHERE [M_銀行支店].[銀行支店CD] BETWEEN :codeFrom AND :codeTo
 AND [M_銀行支店].[支店名] LIKE :nameLike
 AND [M_銀行支店].[銀行CD] = :bankCode
 ORDER BY
 [M_銀行支店].[銀行CD]
,[M_銀行支店].[銀行支店CD]
SQL;

        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addIntValue('codeFrom', $criteria['codeFrom']);
        $parameterInfoList->addIntValue('codeTo', $criteria['codeTo']);

        //支店名の指定チェック
        if ($this->notEmpty($criteria['name'])) {
            $nameLike = $this->formatToFuzzySearch($criteria['name']);
            $parameterInfoList->addStrValue('nameLike', $nameLike);
        } else {
            $sql = str_replace('AND [M_銀行支店].[支店名] LIKE :nameLike', '', $sql);
        }

        //銀行の指定チェック
        if ($criteria['bankCode'] > 0) {
            $parameterInfoList->addIntValue('bankCode', $criteria['bankCode']);
        } else {
            $sql = str_replace('AND [M_銀行支店].[銀行CD] = :bankCode', '', $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        return $stmt;
    }
}
