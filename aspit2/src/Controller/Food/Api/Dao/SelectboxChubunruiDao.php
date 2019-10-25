<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Api\Dao;

//インポート
use App\Common\Dao\AspitStatement;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\KigyoTenpoSelection;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitUnexpectedException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;

/**
 * 「中分類」セレクトボックス・検索レイヤ用のDAOクラス。
 *
 * このクラスの修正時は以下ファイルも更新すること！！
 * ・doc\セレクトボックス・検索レイヤ共通部品の個別パラメータ\chubunrui.md
 *
 * @category DataAccessObject
 * @version  Rev 18.2.6   No.17_086  発注支援機能改修(s-822) 新規作成 by 藤本
 * @version  Rev 18.10.3  No.18_041 食材マスタ関連機能改修(s-715,s-756,s-798,s-797,s-802,s-847,s-859,s-873) 仕入先ログオンに対応 by 吉村
 * @version  Rev 19.6.21  No.18_044 食材別出荷入力の機能追加(s-858) 検索条件に「eigyoshoCode」を追加 by 吉村
 */
class SelectboxChubunruiDao extends BaseSelectboxDao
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
     * 「中分類」リストデータ存在チェック処理。
     *
     * @param array $criteria 検索条件
     *                        企業本部・店舗・SVRユーザログオン時：
     *                        [
     *                        'fcmode'     => 'FCMode',
     *                        'tenpoKubun' => '抽出店舗区分',
     *                        'baseDate'   => '閉店基点日(yyyy/MM/dd)',
     *                        ]
     *                        仕入先ユーザログオン時：
     *                        [
     *                        'kigyoTenpo'      => '企業店舗選択',
     *                        'tenpoKubun'      => '抽出店舗区分',
     *                        'baseDate'        => '閉店基点日(yyyy/MM/dd)',
     *                        'maintenanceOnly' => 0 or 1（メンテナンス企業限定フラグ・企業店舗選択＝1の場合のみ有効）
     *                        'eigyoshoCode'    =>'指定営業所CD（※通常は指定しないこと。'':デフォルト（ログオン情報依存)、0:営業所未設定。※「全ての営業所」という指定はない）',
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
     * 「中分類」セレクトボックス用リストデータ取得処理。
     *
     * @param array $criteria 検索条件
     *                        企業本部・店舗・SVRユーザログオン時：
     *                        [
     *                        'fcmode'     => 'FCMode',
     *                        'tenpoKubun' => '抽出店舗区分',
     *                        'baseDate'   => '閉店基点日(yyyy/MM/dd)',
     *                        （※共通項目）
     *                        ]
     *                        仕入先ユーザログオン時：
     *                        [
     *                        'kigyoTenpo'      => '企業店舗選択',
     *                        'tenpoKubun'      => '抽出店舗区分',
     *                        'baseDate'        => '閉店基点日(yyyy/MM/dd)',
     *                        'maintenanceOnly' => 0 or 1（メンテナンス企業限定フラグ・企業店舗選択＝1の場合のみ有効）
     *                        'eigyoshoCode'    =>'指定営業所CD（※通常は指定しないこと。'':デフォルト（ログオン情報依存)、0:営業所未設定。※「全ての営業所」という指定はない）',
     *                        （※共通項目）
     *                        ]
     *                        共通項目：
     *                        [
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
                'pkey' => str_pad($row['企業CD'], 8, '0', STR_PAD_LEFT)
                    . str_pad($row['大分類CD'], 4, '0', STR_PAD_LEFT)
                    . str_pad($row['中分類CD'], 4, '0', STR_PAD_LEFT),
                'code' => $row['中分類CD'],
                'name' => $row['中分類名称'],
            ];
            $data[] = $item;
        }
        return $data;
    }

    /**
     * 「中分類」検索レイヤ用リストデータ取得処理。
     *
     * @param array      $criteria   検索条件
     *                               企業本部・店舗・SVRユーザログオン時：
     *                               [
     *                               'fcmode'        => 'FCMode',
     *                               'tenpoKubun'    => '抽出店舗区分',
     *                               'baseDate'      => '閉店基点日(yyyy/MM/dd)',
     *                               （※共通項目）
     *                               ]
     *                               仕入先ユーザログオン時：
     *                               [
     *                               'kigyoTenpo'      => '企業店舗選択',
     *                               'tenpoKubun'      => '抽出店舗区分',
     *                               'baseDate'        => '閉店基点日(yyyy/MM/dd)',
     *                               'maintenanceOnly' => 0 or 1（メンテナンス企業限定フラグ・企業店舗選択＝1の場合のみ有効）
     *                               'eigyoshoCode'    =>'指定営業所CD（※通常は指定しないこと。'':デフォルト（ログオン情報依存)、0:営業所未設定。※「全ての営業所」という指定はない）',
     *                               （※共通項目）
     *                               ]
     *                               共通項目：
     *                               [
     *                               'codeFrom'      => '中分類CD(From)',
     *                               'codeTo'        => '中分類CD(To)',
     *                               'name'          => '中分類名称',
     *                               'kigyoCode'     => '企業CD',
     *                               'daibunruiCode' => '大分類CD',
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
                    . str_pad($row['大分類CD'], 4, '0', STR_PAD_LEFT)
                    . str_pad($row['中分類CD'], 4, '0', STR_PAD_LEFT),
                'code' => $row['中分類CD'],
                'name' => $row['中分類名称'],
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
     *                        企業本部・店舗・SVRユーザログオン時：
     *                        [
     *                        'fcmode'        => 'FCMode',
     *                        'tenpoKubun'    => '抽出店舗区分',
     *                        'baseDate'      => '閉店基点日(yyyy/MM/dd)',
     *                        （※共通項目）
     *                        ]
     *                        仕入先ユーザログオン時：
     *                        [
     *                        'kigyoTenpo'      => '企業店舗選択',
     *                        'tenpoKubun'      => '抽出店舗区分',
     *                        'baseDate'        => '閉店基点日(yyyy/MM/dd)',
     *                        'maintenanceOnly' => 0 or 1（メンテナンス企業限定フラグ・企業店舗選択＝1の場合のみ有効）
     *                        'eigyoshoCode'    => '指定営業所CD（※通常は指定しないこと。'':デフォルト（ログオン情報依存)、0:営業所未設定。※「全ての営業所」という指定はない）',
     *                        （※共通項目）
     *                        ]
     *                        共通項目：
     *                        [
     *                        'codeFrom'      => '中分類CD(From)',
     *                        'codeTo'        => '中分類CD(To)',
     *                        'name'          => '中分類名称',
     *                        'kigyoCode'     => '企業CD',
     *                        'daibunruiCode' => '大分類CD',
     *                        ]
     * @return AspitStatement プリペアドステートメントクラスのオブジェクト。
     * @throws AspitUnexpectedException 未サポートの呼び出しが実行された場合
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function createStatement(array $criteria): AspitStatement
    {
        //条件のデフォルト値をマージ
        $criteria += [
            'fcmode'          => FcMode::NORMAL,
            'kigyoTenpo'      => KigyoTenpoSelection::KIGYO_SELECTION,
            'tenpoKubun'      => TenpoKubun::ALL,
            'baseDate'        => '',
            'maintenanceOnly' => 0,
            'codeFrom'        => 0,
            'codeTo'          => 9999,
            'name'            => '',
            'kigyoCode'       => 0,
            'daibunruiCode'   => 0,
            'eigyoshoCode'    => '',
        ];
        $option = [
            'maintenanceOnly' => $criteria['maintenanceOnly'],
            'eigyoshoCode'    => '',
        ];

        //利用可否確認
        $aspitSession = $this->getAspitSession();
        switch ($aspitSession->workUserType()) {
            case UserType::HONBU:
            case UserType::TENPO:
            case UserType::SVR:
                //OK（Rev 18.2.6に実装）
                break;
            case UserType::SHIIRE:
                //OK（Rev 18.10.3に実装）
                $criteria['shiiresakiCode'] = $aspitSession->workComCode();
                if ($criteria['eigyoshoCode'] > '') {
                    $option['eigyoshoCode'] = $criteria['eigyoshoCode'];
                } else {
                    $criteria['eigyoshoCode'] = $aspitSession->workBrcCode();
                }
                break;
            default:
                //他（管理者・メーカー）はサポート無し
                throw new AspitUnexpectedException();
        }

        //条件の詳細確認
        //・コード（From・To）
        $criteria['codeFrom'] = ctype_digit($criteria['codeFrom']) ? (int)$criteria['codeFrom'] : 0;
        $criteria['codeTo'] = ctype_digit($criteria['codeTo']) ? (int)$criteria['codeTo'] : 9999;
        //・企業CD
        $criteria['kigyoCode'] = ctype_digit($criteria['kigyoCode']) ? (int)$criteria['kigyoCode'] : 0;
        //・大分類CD
        $criteria['daibunruiCode'] = ctype_digit($criteria['daibunruiCode']) ? (int)$criteria['daibunruiCode'] : 0;

        //SQL構築
        $sql = <<<SQL
SELECT 
 M_中分類.[企業CD]
,M_中分類.[大分類CD]
,M_中分類.[中分類CD]
,M_中分類.[中分類名称]
FROM [M_中分類] WITH(NOLOCK) 
 INNER JOIN (
   SELECT 企業CD,ソート用企業
   FROM (SELECT 0 AS 企業CD, '' AS 企業名称, '' AS 企業略称, 0 AS ソート用企業) AS 抽出企業
   GROUP BY 企業CD,ソート用企業
 ) AS WK_企業
 ON WK_企業.企業CD = [M_中分類].[企業CD]
WHERE M_中分類.[中分類CD] BETWEEN :codeFrom AND :codeTo
  AND M_中分類.[中分類名称] LIKE :nameLike
  AND M_中分類.[企業CD] = :kigyoCode
  AND M_中分類.[大分類CD] = :daibunruiCode
ORDER BY 
 WK_企業.ソート用企業
,M_中分類.[大分類CD]
,M_中分類.[中分類CD]
SQL;
        $search = "(SELECT 0 AS 企業CD, '' AS 企業名称, '' AS 企業略称, 0 AS ソート用企業) AS 抽出企業";
        switch ($aspitSession->workUserType()) {
            case UserType::HONBU:
            case UserType::TENPO:
            case UserType::SVR:
                $replace = '(' . $this->getSelectedKigyoSubQuery_kigyo($criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix') . ') AS 抽出企業';
                break;
            case UserType::SHIIRE:
                $replace = '(' . $this->getSelectedKigyoSubQuery_shiiresaki($criteria['kigyoTenpo'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix', $option) . ') AS 抽出企業';
                break;
            default:
                //他（管理者・メーカー）はサポート無し
                throw new AspitUnexpectedException();
        }
        $sql = str_replace($search, $replace, $sql);
        if ($criteria['name'] === '') {
            $sql = str_replace(' AND M_中分類.[中分類名称] LIKE :nameLike', '', $sql);
        }
        if ($criteria['kigyoCode'] === 0) {
            $sql = str_replace(' AND M_中分類.[企業CD] = :kigyoCode', '', $sql);
        }
        if ($criteria['daibunruiCode'] === 0) {
            $sql = str_replace(' AND M_中分類.[大分類CD] = :daibunruiCode', '', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        switch ($aspitSession->workUserType()) {
            case UserType::HONBU:
            case UserType::TENPO:
            case UserType::SVR:
                $this->bindSelectedKigyoValue($stmt, $criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix');
                break;
            case UserType::SHIIRE:
                $this->bindSelectedKigyoValue_shiiresaki($stmt, $criteria['kigyoTenpo'], $criteria['baseDate'], 'prefix', $criteria['shiiresakiCode'], $criteria['eigyoshoCode']);
                break;
            default:
                //他（管理者・メーカー）はサポート無し
                throw new AspitUnexpectedException();
        }
        $stmt->bindIntValue('codeFrom', $criteria['codeFrom']);
        $stmt->bindIntValue('codeTo', $criteria['codeTo']);
        if ($criteria['name'] !== '') {
            $nameLike = $this->formatToFuzzySearch($criteria['name']);
            $stmt->bindStrValue('nameLike', $nameLike);
        }
        if ($criteria['kigyoCode'] !== 0) {
            $stmt->bindIntValue('kigyoCode', $criteria['kigyoCode']);
        }
        if ($criteria['daibunruiCode'] !== 0) {
            $stmt->bindIntValue('daibunruiCode', $criteria['daibunruiCode']);
        }
        return $stmt;
    }
}