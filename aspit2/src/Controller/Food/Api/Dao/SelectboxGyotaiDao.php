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
 * 「業態」セレクトボックス・検索レイヤ用のDAOクラス。
 *
 * このクラスの修正時は以下ファイルも更新すること！！
 * ・doc\セレクトボックス・検索レイヤ共通部品の個別パラメータ\gyotai.md
 *
 * 既存の条件のうち、以下はRev 18.4.24では保留。
 * ・発注分類必須フラグ（※ASPではtmfe00(オーダーブック作成支援)でのみ有効）
 *
 * @category DataAccessObject
 * @version  Rev 18.4.24  No.17_001 勤怠大改修PJ（s-682） 新規作成 by 吉村
 * @version  Rev 19.4.22  No.18_015 業態検索レイヤの実装 by 松尾
 * @version  Rev 24.3.19  V2A9-514 メニューマスタ内におけるレシピ原価反映の改修 by 山下
 */
class SelectboxGyotaiDao extends BaseSelectboxDao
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
     * 「業態」リストデータ存在チェック処理。
     *
     * @param array $criteria 検索条件
     *                        [
     *                        'fcmode'         => 'FCMode',
     *                        'tenpoKubun'     => '抽出店舗区分',
     *                        'baseDate'       => '閉店基点日(yyyy/MM/dd)',
     *                        'kigyoCode'      => '企業CD',
     *                        'hasMenuBumon'   => '0:絞り込み無し 1:[M_メニュー部門]に存在する業態のみ抽出',
     *                        'hasMenuGroup'   => '0:絞り込み無し 1:[M_メニューグループ]に存在する業態のみ抽出'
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
     * 「業態」セレクトボックス用リストデータ取得処理。
     *
     * @param array $criteria 検索条件
     *                        [
     *                        'fcmode'         => 'FCMode',
     *                        'tenpoKubun'     => '抽出店舗区分',
     *                        'baseDate'       => '閉店基点日(yyyy/MM/dd)',
     *                        'kigyoCode'      => '企業CD',
     *                        'hasMenuBumon'   => '0:絞り込み無し 1:[M_メニュー部門]に存在する業態のみ抽出',
     *                        'hasMenuGroup'   => '0:絞り込み無し 1:[M_メニューグループ]に存在する業態のみ抽出'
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
                    . str_pad($row['業態CD'], 4, '0', STR_PAD_LEFT),
                'code' => $row['業態CD'],
                'name' => $row['業態名称'],
            ];
            $data[] = $item;
        }
        return $data;
    }

    /**
     * 「業態」検索レイヤ用リストデータ取得処理。
     *
     * @param array      $criteria   検索条件
     *                               [
     *                               'fcmode'         => 'FCMode',
     *                               'tenpoKubun'     => '抽出店舗区分',
     *                               'baseDate'       => '閉店基点日(yyyy/MM/dd)',
     *                               'kigyoCode'      => '企業CD',
     *                               'codeFrom'       => '業態CD(From)',
     *                               'codeTo'         => '業態CD(To)',
     *                               'name'           => '業態名称',
     *                               'hasMenuBumon'   => '0:絞り込み無し 1:[M_メニュー部門]に存在する業態のみ抽出',
     *                               'hasMenuGroup'   => '0:絞り込み無し 1:[M_メニューグループ]に存在する業態のみ抽出'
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
                    . str_pad($row['業態CD'], 4, '0', STR_PAD_LEFT),
                'code' => $row['業態CD'],
                'name' => $row['業態名称'],
            ];
            $data[] = $item;
        }
        $pagingData->data = $data;
        return $pagingData;
    }

    /**
     * プリペアドステートメントの作成処理。
     *
     * 既存の条件のうち、以下はRev 18.4.24では保留。
     * ・発注分類必須フラグ
     *
     * @param array $criteria  検索条件
     *                         [
     *                         'fcmode'         => 'FCMode',
     *                         'tenpoKubun'     => '抽出店舗区分',
     *                         'baseDate'       => '閉店基点日(yyyy/MM/dd)',
     *                         'kigyoCode'      => '企業CD',
     *                         'codeFrom'       => '業態CD(From)',
     *                         'codeTo'         => '業態CD(To)',
     *                         'name'           => '業態名称',
     *                         'hasMenuBumon'   => '0:絞り込み無し 1:[M_メニュー部門]に存在する業態のみ抽出',
     *                         'hasMenuGroup'   => '0:絞り込み無し 1:[M_メニューグループ]に存在する業態のみ抽出'
     *                         ]
     * @return AspitStatement プリペアドステートメントクラスのオブジェクト。
     * @throws AspitUnexpectedException 未サポートの呼び出しが実行された場合
     * @throws AspitUnimplementedException 未実装の呼び出しが実行された場合
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function createStatement(array $criteria): AspitStatement
    {
        //条件のデフォルト値をマージ
        $criteria += [
            'fcmode'       => FcMode::NORMAL,
            'tenpoKubun'   => TenpoKubun::ALL,
            'baseDate'     => '',
            'kigyoCode'    => 0,
            'codeFrom'     => 0,
            'codeTo'       => 9999,
            'name'         => '',
            'hasMenuBumon' => False,
            'hasMenuGroup' => False,
        ];

        //利用可否確認
        switch ($this->getAspitSession()->workUserType()) {
            case UserType::HONBU:
            case UserType::TENPO:
            case UserType::SVR:
                //OK（Rev 18.4.24に実装）
                break;
            case UserType::SHIIRE:
                //仕入先は当面未実装
                throw new AspitUnimplementedException();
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

        //SQL構築
        $sql = <<<SQL
SELECT
 [M_業態].[業態CD]
,[M_業態].[業態名称]
,[M_業態].[企業CD]
,抽出企業.ソート用企業
 FROM [M_業態] WITH(NOLOCK)
 INNER JOIN
 (SELECT 0 AS 企業CD, 0 AS ソート用企業) AS 抽出企業
 ON 抽出企業.[企業CD] = [M_業態].[企業CD]
 WHERE [M_業態].[業態CD] BETWEEN :codeFrom AND :codeTo
 AND [M_業態].[業態名称] LIKE :nameLike
 AND [M_業態].[企業CD] = :kigyoCode
 AND 'FC向け店舗条件' = ''
 AND 'M_メニュー部門絞込条件' = ''
 AND 'M_メニューグループ絞込条件' = ''
 ORDER BY
 抽出企業.ソート用企業
,[M_業態].[業態CD]
SQL;
        $search = '(SELECT 0 AS 企業CD, 0 AS ソート用企業) AS 抽出企業';
        $replace = '(' . $this->getSelectedKigyoSubQuery($criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'kigyo_') . ') AS 抽出企業';
        $sql = str_replace($search, $replace, $sql);
        //企業の指定チェック
        if ($criteria['kigyoCode'] === 0) {
            $search = 'AND [M_業態].[企業CD] = :kigyoCode';
            $replace = '';
            $sql = str_replace($search, $replace, $sql);
        }
        if ($criteria['name'] === '') {
            $sql = str_replace('AND [M_業態].[業態名称] LIKE :nameLike', '', $sql);
        }
        //FCジー/FCザー/SVRは表示対象店舗の業態CDのみ抽出
        $search = "AND 'FC向け店舗条件' = ''";
        if ($criteria['fcmode'] === FcMode::NORMAL) {
            $replace = '';
        } else {
            $replace = ' AND EXISTS
 (SELECT * FROM [M_店舗] WITH(NOLOCK)
  INNER JOIN (' . $this->getSelectedTenpoSubQuery($criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'tenpo_') . ') AS 抽出店舗
     ON 抽出店舗.企業CD = [M_店舗].[企業CD]
    AND 抽出店舗.店舗CD = [M_店舗].[店舗CD]
  WHERE [M_店舗].[企業CD] = [M_業態].[企業CD]
    AND [M_店舗].[業態CD] = [M_業態].[業態CD]
 )';
        }
        $sql = str_replace($search, $replace, $sql);

        //[M_メニュー部門]に存在する業態のみ抽出
        $search = "AND 'M_メニュー部門絞込条件' = ''";
        if ($criteria['hasMenuBumon']) {
            $replace = <<<PARTS
 AND EXISTS
(SELECT * FROM [M_ﾒﾆｭｰ部門] WITH(NOLOCK)
 WHERE [M_ﾒﾆｭｰ部門].[企業CD] = [M_業態].[企業CD]
 AND [M_ﾒﾆｭｰ部門].[業態CD] = [M_業態].[業態CD]
)
PARTS;
        } else {
            $replace = '';
        }
        $sql = str_replace($search, $replace, $sql);

        //[M_メニューグループ]に存在する業態のみ抽出
        $search = "AND 'M_メニューグループ絞込条件' = ''";
        if ($criteria['hasMenuGroup']) {
            $replace = <<<PARTS
 AND EXISTS
(SELECT * FROM [M_ﾒﾆｭｰｸﾞﾙｰﾌﾟ] WITH(NOLOCK)
 WHERE [M_ﾒﾆｭｰｸﾞﾙｰﾌﾟ].[企業CD] = [M_業態].[企業CD]
 AND [M_ﾒﾆｭｰｸﾞﾙｰﾌﾟ].[業態CD] = [M_業態].[業態CD]
)
PARTS;
        } else {
            $replace = '';
        }
        $sql = str_replace($search, $replace, $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $this->bindSelectedKigyoValue($stmt, $criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'kigyo_');
        $stmt->bindIntValue('codeFrom', $criteria['codeFrom']);
        $stmt->bindIntValue('codeTo', $criteria['codeTo']);
        if ($criteria['name'] !== '') {
            $nameLike = $this->formatToFuzzySearch($criteria['name']);
            $stmt->bindStrValue('nameLike', $nameLike);
        }
        //企業の指定
        if ($criteria['kigyoCode'] !== 0) {
            $stmt->bindIntValue('kigyoCode', $criteria['kigyoCode']);
        }
        //FCジー/FCザー/SVRは表示対象店舗の業態CDのみ抽出
        if ($criteria['fcmode'] !== FcMode::NORMAL) {
            $this->bindSelectedTenpoValue($stmt, $criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'tenpo_');
        }
        return $stmt;
    }
}
