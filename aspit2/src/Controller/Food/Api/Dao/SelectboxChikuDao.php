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
 * 「地区」セレクトボックス・検索レイヤ用のDAOクラス。
 *
 * このクラスの修正時は以下ファイルも更新すること！！
 * ・doc\セレクトボックス・検索レイヤ共通部品の個別パラメータ\chiku.md
 *
 * @category DataAccessObject
 * @version  Rev 18.4.24  No.17_001 勤怠大改修PJ（s-682） 新規作成 by 吉村
 */
class SelectboxChikuDao extends BaseSelectboxDao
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
     * 「地区」リストデータ存在チェック処理。
     *
     * @param array $criteria 検索条件
     *                        [
     *                        'fcmode'     => 'FCMode',
     *                        'tenpoKubun' => '抽出店舗区分',
     *                        'baseDate'   => '閉店基点日(yyyy/MM/dd)',
     *                        'kigyoCode'  => '企業CD',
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
     * 「地区」セレクトボックス用リストデータ取得処理。
     *
     * @param array $criteria 検索条件
     *                        [
     *                        'fcmode'     => 'FCMode',
     *                        'tenpoKubun' => '抽出店舗区分',
     *                        'baseDate'   => '閉店基点日(yyyy/MM/dd)',
     *                        'kigyoCode'  => '企業CD',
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
                'pkey' => str_pad($row['企業CD'], 8, '0', STR_PAD_LEFT)
                    . str_pad($row['地区CD'], 4, '0', STR_PAD_LEFT),
                'code' => $row['地区CD'],
                'name' => $row['地区名称'],
            ];
            $data[] = $item;
        }
        return $data;
    }

    /**
     * 「地区」検索レイヤ用リストデータ取得処理。
     *
     * @param array      $criteria   検索条件
     *                               [
     *                               'fcmode'     => 'FCMode',
     *                               'tenpoKubun' => '抽出店舗区分',
     *                               'baseDate'   => '閉店基点日(yyyy/MM/dd)',
     *                               'kigyoCode'  => '企業CD',
     *                               'codeFrom'   => '地区CD(From)',
     *                               'codeTo'     => '地区CD(To)',
     *                               'name'       => '地区名称',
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
                'pkey' => str_pad($row['企業CD'], 8, '0', STR_PAD_LEFT)
                    . str_pad($row['地区CD'], 4, '0', STR_PAD_LEFT),
                'code' => $row['地区CD'],
                'name' => $row['地区名称'],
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
     *                         [
     *                         'fcmode'     => 'FCMode',
     *                         'tenpoKubun' => '抽出店舗区分',
     *                         'baseDate'   => '閉店基点日(yyyy/MM/dd)',
     *                         'kigyoCode'  => '企業CD',
     *                         'codeFrom'   => '地区CD(From)',
     *                         'codeTo'     => '地区CD(To)',
     *                         'name'       => '地区名称',
     *                         ]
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
            'kigyoCode'  => '',
            'codeFrom'   => '0',
            'codeTo'     => '9999',
            'name'       => '',
        ];

        //利用可否確認
        switch ($this->getAspitSession()->workUserType()) {
            case UserType::HONBU:
            case UserType::TENPO:
            case UserType::SVR:
                //OK（Rev 18.4.24に実装）
                break;
            default:
                //他（管理者・仕入先・メーカー）はサポート無し
                throw new AspitUnexpectedException();
        }

        //条件の詳細確認
        //・コード（From・To）
        $criteria['codeFrom'] = ctype_digit($criteria['codeFrom']) ? (int)$criteria['codeFrom'] : 0;
        $criteria['codeTo'] = ctype_digit($criteria['codeTo']) ? (int)$criteria['codeTo'] : 9999;

        //SQL構築
        $sql = <<<SQL
SELECT
 [M_地区].[地区CD]
,[M_地区].[地区名称]
,[M_地区].[企業CD]
,抽出企業.ソート用企業
 FROM [M_地区] WITH(NOLOCK)
 INNER JOIN 
 (SELECT 0 AS 企業CD, 0 AS ソート用企業) AS 抽出企業
 ON 抽出企業.[企業CD] = [M_地区].[企業CD]
 WHERE [M_地区].[地区CD] BETWEEN :codeFrom AND :codeTo
 AND [M_地区].[地区名称] LIKE :nameLike
 AND [M_地区].[企業CD] = :kigyoCode
 AND 'FC向け店舗条件' = ''
 ORDER BY
 抽出企業.ソート用企業
,[M_地区].[地区CD]
SQL;
        $search = '(SELECT 0 AS 企業CD, 0 AS ソート用企業) AS 抽出企業';
        $replace = '(' . $this->getSelectedKigyoSubQuery($criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix') . ') AS 抽出企業';
        $sql = str_replace($search, $replace, $sql);
        //企業の指定チェック
        if (!$criteria['kigyoCode']) {
            $search = 'AND [M_地区].[企業CD] = :kigyoCode';
            $replace = '';
            $sql = str_replace($search, $replace, $sql);
        }
        if ($criteria['name'] === '') {
            $sql = str_replace('AND [M_地区].[地区名称] LIKE :nameLike', '', $sql);
        }
        //FCジー/FCザー/SVRは表示対象店舗の地区CDのみ抽出
        $search = "AND 'FC向け店舗条件' = ''";
        if ($criteria['fcmode'] === FcMode::NORMAL) {
            $replace = '';
        } else {
            $replace = ' AND EXISTS 
 (SELECT * FROM [M_店舗] WITH(NOLOCK)
  INNER JOIN (' . $this->getSelectedTenpoSubQuery($criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'tenpo_') . ') AS 抽出店舗
     ON 抽出店舗.企業CD = [M_店舗].[企業CD]
    AND 抽出店舗.店舗CD = [M_店舗].[店舗CD]
  WHERE [M_店舗].[企業CD] = [M_地区].[企業CD]
    AND [M_店舗].[地区CD] = [M_地区].[地区CD]
 )';
        }
        $sql = str_replace($search, $replace, $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $this->bindSelectedKigyoValue($stmt, $criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix');
        $stmt->bindIntValue('codeFrom', $criteria['codeFrom']);
        $stmt->bindIntValue('codeTo', $criteria['codeTo']);
        if ($criteria['name'] !== '') {
            $nameLike = $this->formatToFuzzySearch($criteria['name']);
            $stmt->bindStrValue('nameLike', $nameLike);
        }
        //企業の指定
        if ($criteria['kigyoCode']) {
            $stmt->bindIntValue('kigyoCode', $criteria['kigyoCode']);
        }
        //FCジー/FCザー/SVRは表示対象店舗の地区CDのみ抽出
        if ($criteria['fcmode'] !== FcMode::NORMAL) {
            $this->bindSelectedTenpoValue($stmt, $criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'tenpo_');
        }
        return $stmt;
    }
}