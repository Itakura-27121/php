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
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitUnexpectedException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;

/**
 * 「FCオーナー管理店舗」セレクトボックス・検索レイヤ用のDAOクラス。
 *
 * ※2024/06/25記載：今後新規でこれを使わない事。「店舗」セレクトボックスにオプション指定するのが妥当な実装方法
 *
 * 企業本部のみサポート。
 *
 * @deprecated 「店舗」セレクトはSelectboxTenpoDaoを使う事
 * @category   DataAccessObject
 * @version    Rev 18.9.20   No.17_088 勤怠大改修PJ_2次 新規作成 by 吉村み
 */
class SelectboxFcOwnerTenpoDao extends BaseSelectboxDao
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
     * 「FCオーナー管理店舗」リストデータ存在チェック処理。
     *
     * @param array $criteria 検索条件
     *                        [
     *                        'fcmode'     =>'FCMode',
     *                        'tenpoKubun' =>'抽出店舗区分',
     *                        'baseDate'   =>'閉店基点日(yyyy/MM/dd)',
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
     * 「FCオーナー管理店舗」セレクトボックス用リストデータ取得処理。
     *
     * @param array $criteria 検索条件
     *                        [
     *                        'fcmode'     =>'FCMode',
     *                        'tenpoKubun' =>'抽出店舗区分',
     *                        'baseDate'   =>'閉店基点日(yyyy/MM/dd)',
     *                        'kigyoCode'  =>'企業CD(''(空文字)：FCオーナー企業による絞込み無し, 0：直営店のみ)',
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
        foreach ($rows as &$row) {
            $item = [
                'pkey' => str_pad($row['企業CD'], 8, '0', STR_PAD_LEFT) . str_pad($row['店舗CD'], 4, '0', STR_PAD_LEFT),
                'code' => $row['店舗CD'],
                'name' => $row['店舗名称'],
            ];
            $data[] = $item;
        }
        return $data;
    }

    /**
     * 「FCオーナー管理店舗」検索レイヤ用リストデータ取得処理。
     *
     * @param array      $criteria   検索条件
     *                               [
     *                               'fcmode'     =>'FCMode',
     *                               'tenpoKubun' =>'抽出店舗区分',
     *                               'baseDate'   =>'閉店基点日(yyyy/MM/dd)',
     *                               'kigyoCode'  =>'企業CD(''(空文字)：FCオーナー企業による絞込み無し, 0：直営店のみ)',
     *                               'codeFrom'   =>'企業CD(From)',
     *                               'codeTo'     =>'企業CD(To)',
     *                               'name'       =>'企業名称',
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
                'pkey' => str_pad($row['企業CD'], 8, '0', STR_PAD_LEFT) . str_pad($row['店舗CD'], 4, '0', STR_PAD_LEFT),
                'code' => $row['店舗CD'],
                'name' => $row['店舗名称'],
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
     *                        'fcmode'     =>'FCMode',
     *                        'tenpoKubun' =>'抽出店舗区分',
     *                        'baseDate'   =>'閉店基点日(yyyy/MM/dd)',
     *                        'kigyoCode'  =>'企業CD(''(空文字)：FCオーナー企業による絞込み無し, 0：直営店のみ)',
     *                        'codeFrom'   =>'企業CD(From)',
     *                        'codeTo'     =>'企業CD(To)',
     *                        'name'       =>'企業名称',
     *                        ]
     * @return AspitStatement プリペアドステートメントクラスのオブジェクト。
     * @throws AspitException DBエラー発生時
     */
    private function createStatement(array $criteria): AspitStatement
    {
        if ($this->getAspitSession()->workUserType() !== UserType::HONBU) {
            //本部ログオン以外はサポート無し
            throw new AspitUnexpectedException();
        }
        //条件のデフォルト値をマージ
        $criteria += [
            'fcmode'     => FcMode::NORMAL,
            'tenpoKubun' => TenpoKubun::ALL,
            'baseDate'   => '',
            'kigyoCode'  => '',
            'codeFrom'   => 0,
            'codeTo'     => 9999,
            'name'       => '',
        ];
        //利用可否確認
        if ($criteria['fcmode'] !== FcMode::NORMAL) {
            //通常の企業本部以外はサポート無し
            throw new AspitUnexpectedException();
        }
        //条件の詳細確認
        //・コード（From・To）
        $criteria['codeFrom'] = ctype_digit($criteria['codeFrom']) ? (int)$criteria['codeFrom'] : 0;
        $criteria['codeTo'] = ctype_digit($criteria['codeTo']) ? (int)$criteria['codeTo'] : 9999;

        //SQL構築
        $sql = <<<SQL
SELECT
 [M_店舗].[企業CD]
,[M_店舗].[店舗CD]
,[M_店舗].[店舗名称]
 FROM [M_店舗] WITH(NOLOCK)
 INNER JOIN
 (SELECT 0 AS 企業CD, 0 AS 店舗CD, 0 AS 店舗区分, '' AS 店舗名称, 0 AS ソート用企業) AS 抽出店舗
 ON 抽出店舗.[企業CD] = [M_店舗].[企業CD]
 AND 抽出店舗.[店舗CD] = [M_店舗].[店舗CD]
 WHERE [M_店舗].[店舗CD] BETWEEN :codeFrom AND :codeTo
 AND [M_店舗].[店舗名称] LIKE :nameLike
 AND [M_店舗].[FCｵｰﾅｰ企業CD] = :kigyoCode
 ORDER BY
 抽出店舗.[ソート用企業]
,抽出店舗.[店舗CD]
SQL;
        $search = '(SELECT 0 AS 企業CD, 0 AS 店舗CD, 0 AS 店舗区分, \'\' AS 店舗名称, 0 AS ソート用企業) AS 抽出店舗';
        $replace = '(' . $this->getSelectedTenpoSubQuery_kigyo($criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix') . ') AS 抽出店舗';
        $sql = str_replace($search, $replace, $sql);
        if ($criteria['name'] === '') {
            $sql = str_replace(' AND [M_店舗].[店舗名称] LIKE :nameLike', '', $sql);
        }
        if ($criteria['kigyoCode'] === '') {
            $sql = str_replace(' AND [M_店舗].[FCｵｰﾅｰ企業CD] = :kigyoCode', '', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $this->bindSelectedTenpoValue($stmt, $criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix');
        $stmt->bindIntValue('codeFrom', $criteria['codeFrom']);
        $stmt->bindIntValue('codeTo', $criteria['codeTo']);
        if ($criteria['name'] !== '') {
            $nameLike = $this->formatToFuzzySearch($criteria['name']);
            $stmt->bindStrValue('nameLike', $nameLike);
        }
        if ($criteria['kigyoCode'] !== '') {
            $stmt->bindIntValue('kigyoCode', $criteria['kigyoCode']);
        }
        return $stmt;
    }
}
