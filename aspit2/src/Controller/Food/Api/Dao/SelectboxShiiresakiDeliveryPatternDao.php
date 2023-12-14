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
 * 「仕入先配送パターン」セレクトボックス・検索レイヤ用のDAOクラス。
 *
 * このクラスの修正時は以下ファイルも更新すること！！
 * ・doc\セレクトボックス・検索レイヤ共通部品の個別パラメータ\shiiresakiDeliveryPattern.md
 *
 * ★「配送パターン」の注意事項：「基本配送」は[配送ﾊﾟﾀｰﾝCD]=0
 *
 * メモ：配送部門が混ざった「配送パターン」は「SelectboxDeliveryPatternDao」。
 *
 * @category DataAccessObject
 * @version  Rev 18.10.4  No.18_041 食材マスタ関連機能改修(s-715,s-756,s-798,s-797,s-802,s-847,s-859,s-873) 新規作成 by 吉村
 * @version  Rev 18.11.27 No.18_041 食材マスタ関連機能改修(s-715,s-756,s-798,s-797,s-802,s-847,s-859,s-873) 検索条件に仕入先CDを追加 by 松尾
 * @version  Rev 19.2.13  No.18_041 食材マスタ関連機能改修(s-715,s-756,s-798,s-797,s-802,s-847,s-859,s-873) selectList()が必ず「0:基本配送」を返すように修正 by 吉村
 * @version  Rev 19.6.21  No.18_044 食材別出荷入力の機能追加(s-858) 検索条件に「eigyoshoCode」を追加 by 吉村
 * @version  Rev 19.7.23  No.18_015 軽減税率対応(s-57) selectIsAppendBaseDeliveryPattern()を追加 by 川村
 * @version  Rev 23.4.28  V2A9-488 トーホー様買掛システム（1次フェーズ）（s-1190） 「eigyoshoCode」に「9999:全ての営業所」を追加 by 吉村
 * @version  Rev 23.12.4  V2A9-861 トーホー様買掛システム（2次フェーズ）（s-1263） 検索条件に「isChoai」を追加 by 廣瀬
 */
class SelectboxShiiresakiDeliveryPatternDao extends BaseSelectboxDao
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
     * 「仕入先配送パターン」リストデータ存在チェック処理。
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
     *                        'eigyoshoCode'    => '指定営業所CD（※通常は指定しないこと。'':デフォルト（ログオン情報依存)、0:営業所未設定、9999:全ての営業所）',
     *                        'isChoai'         => '0 or 1（帳合先用モジュールからの呼出の場合1）',
     *                        （※共通項目）
     *                        ]
     *                        共通項目：
     *                        [
     *                        'requireHacchuControl' => 0 or 1（[M_発注ｺﾝﾄﾛｰﾙ]必須フラグ）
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
     * 「仕入先配送パターン」セレクトボックス用リストデータ取得処理。
     *
     * @param array $criteria 検索条件
     *                        企業本部・店舗・SVRユーザログオン時：
     *                        [
     *                        'fcmode'         => 'FCMode',
     *                        'shiiresakiCode' => '仕入先CD',
     *                        'tenpoKubun'     => '抽出店舗区分',
     *                        'baseDate'       => '閉店基点日(yyyy/MM/dd)',
     *                        'shiiresakiCode' => '仕入先CD',
     *                        （※共通項目）
     *                        ]
     *                        仕入先ユーザログオン時：
     *                        [
     *                        'kigyoTenpo'      => '企業店舗選択',
     *                        'tenpoKubun'      => '抽出店舗区分',
     *                        'baseDate'        => '閉店基点日(yyyy/MM/dd)',
     *                        'maintenanceOnly' => 0 or 1（メンテナンス企業限定フラグ・企業店舗選択＝1の場合のみ有効）
     *                        'eigyoshoCode'    => '指定営業所CD（※通常は指定しないこと。'':デフォルト（ログオン情報依存)、0:営業所未設定、9999:全ての営業所）',
     *                        'isChoai'         => '0 or 1（帳合先用モジュールからの呼出の場合1）',
     *                        （※共通項目）
     *                        ]
     *                        共通項目：
     *                        [
     *                        'requireHacchuControl' => 0 or 1（[M_発注ｺﾝﾄﾛｰﾙ]必須フラグ）
     *                        'kigyoCode'            => '企業CD',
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
        if ($this->selectIsAppendBaseDeliveryPattern($criteria)) {
            $data[] = [
                'pkey' => '0',
                'code' => '0',
                'name' => '基本配送',
            ];
        }
        foreach ($rows as $row) {
            $item = [
                'pkey' => str_pad($row['企業CD'], 8, '0', STR_PAD_LEFT)
                    . str_pad($row['仕入先CD'], 8, '0', STR_PAD_LEFT)
                    . str_pad($row['配送ﾊﾟﾀｰﾝCD'], 4, '0', STR_PAD_LEFT),
                'code' => $row['配送ﾊﾟﾀｰﾝCD'],
                'name' => $row['配送ﾊﾟﾀｰﾝ名称'],
            ];
            $data[] = $item;
        }
        return $data;
    }

    /**
     * 「仕入先配送パターン」検索レイヤ用リストデータ取得処理。
     *
     * ※「配送パターン」では、仕入先CDまたは配送部門CDが事実上必須となることに注意。
     *
     * @param array      $criteria   検索条件
     *                               企業本部・店舗・SVRユーザログオン時：
     *                               [
     *                               'fcmode'         => 'FCMode',
     *                               'shiiresakiCode' => '仕入先CD',
     *                               'tenpoKubun'     => '抽出店舗区分',
     *                               'baseDate'       => '閉店基点日(yyyy/MM/dd)',
     *                               'shiiresakiCode' => '仕入先CD',
     *                               （※共通項目）
     *                               ]
     *                               仕入先ユーザログオン時：
     *                               [
     *                               'kigyoTenpo'      => '企業店舗選択',
     *                               'tenpoKubun'      => '抽出店舗区分',
     *                               'baseDate'        => '閉店基点日(yyyy/MM/dd)',
     *                               'maintenanceOnly' => 0 or 1（メンテナンス企業限定フラグ・企業店舗選択＝1の場合のみ有効）
     *                               'eigyoshoCode'    => '指定営業所CD（※通常は指定しないこと。'':デフォルト（ログオン情報依存)、0:営業所未設定、9999:全ての営業所）',
     *                               'isChoai'         => '0 or 1（帳合先用モジュールからの呼出の場合1）',
     *                               ]
     *                               共通項目：
     *                               [
     *                               'codeFrom'             =>'配送ﾊﾟﾀｰﾝCD(From)',
     *                               'codeTo'               =>'配送ﾊﾟﾀｰﾝCD(To)',
     *                               'name'                 =>'配送ﾊﾟﾀｰﾝ名称',
     *                               'requireHacchuControl' => 0 or 1（[M_発注ｺﾝﾄﾛｰﾙ]必須フラグ）
     *                               'kigyoCode'            => '企業CD',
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
                    . str_pad($row['仕入先CD'], 8, '0', STR_PAD_LEFT)
                    . str_pad($row['配送ﾊﾟﾀｰﾝCD'], 4, '0', STR_PAD_LEFT),
                'code' => $row['配送ﾊﾟﾀｰﾝCD'],
                'name' => $row['配送ﾊﾟﾀｰﾝ名称'],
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
     *                        'fcmode'         => 'FCMode',
     *                        'shiiresakiCode' => '仕入先CD',
     *                        'tenpoKubun'     => '抽出店舗区分',
     *                        'baseDate'       => '閉店基点日(yyyy/MM/dd)',
     *                        'shiiresakiCode' => '仕入先CD',
     *                        （※共通項目）
     *                        ]
     *                        仕入先ユーザログオン時：
     *                        [
     *                        'kigyoTenpo'      => '企業店舗選択',
     *                        'tenpoKubun'      => '抽出店舗区分',
     *                        'baseDate'        => '閉店基点日(yyyy/MM/dd)',
     *                        'maintenanceOnly' => 0 or 1（メンテナンス企業限定フラグ・企業店舗選択＝1の場合のみ有効）
     *                        'eigyoshoCode'    => '指定営業所CD（※通常は指定しないこと。'':デフォルト（ログオン情報依存)、0:営業所未設定、9999:全ての営業所）',
     *                        'isChoai'         => '0 or 1（帳合先用モジュールからの呼出の場合1）',
     *                        ]
     *                        共通項目：
     *                        [
     *                        'codeFrom'             =>'配送ﾊﾟﾀｰﾝCD(From)',
     *                        'codeTo'               =>'配送ﾊﾟﾀｰﾝCD(To)',
     *                        'name'                 =>'配送ﾊﾟﾀｰﾝ名称',
     *                        'requireHacchuControl' => 0 or 1（[M_発注ｺﾝﾄﾛｰﾙ]必須フラグ）
     *                        'kigyoCode'            => '企業CD',
     *                        ]
     * @return AspitStatement プリペアドステートメントクラスのオブジェクト。
     * @throws AspitUnexpectedException 未サポートの呼び出しが実行された場合
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function createStatement(array $criteria): AspitStatement
    {
        //条件のデフォルト値をマージ
        $criteria += [
            'fcmode'               => FcMode::NORMAL,
            'kigyoTenpo'           => KigyoTenpoSelection::KIGYO_SELECTION,
            'tenpoKubun'           => TenpoKubun::ALL,
            'baseDate'             => '',
            'maintenanceOnly'      => 0,
            'codeFrom'             => 0,
            'codeTo'               => 9999,
            'name'                 => '',
            'requireHacchuControl' => 0,
            'kigyoCode'            => 0,
            'shiiresakiCode'       => 0,
            'eigyoshoCode'         => '',
            'isChoai'              => 0,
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
                //OK（Rev 18.10.4に実装）
                break;
            case UserType::SHIIRE:
                //OK（Rev 18.10.4に実装）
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
        //・仕入先CD
        $criteria['shiiresakiCode'] = ctype_digit($criteria['shiiresakiCode']) ? (int)$criteria['shiiresakiCode'] : 0;
        //・[M_発注ｺﾝﾄﾛｰﾙ]必須フラグ
        $criteria['requireHacchuControl'] = ctype_digit($criteria['requireHacchuControl']) ? (int)$criteria['requireHacchuControl'] : 0;

        //SQL構築
        $sql = <<<SQL
SELECT
 [M_仕入先配送ﾊﾟﾀｰﾝ].[企業CD]
,[M_仕入先配送ﾊﾟﾀｰﾝ].[仕入先CD]
,[M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD]
,[M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝ名称]
FROM [M_仕入先配送ﾊﾟﾀｰﾝ] WITH(NOLOCK)
 INNER JOIN (
   SELECT 企業CD,ソート用企業
   FROM (SELECT 0 AS 企業CD, '' AS 企業名称, '' AS 企業略称, 0 AS ソート用企業) AS 抽出企業
   GROUP BY 企業CD,ソート用企業
 ) AS WK_企業
 ON WK_企業.企業CD = [M_仕入先配送ﾊﾟﾀｰﾝ].[企業CD]
WHERE [M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD] BETWEEN :codeFrom AND :codeTo
  AND [M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝ名称] LIKE :nameLike
  AND [M_仕入先配送ﾊﾟﾀｰﾝ].[企業CD] = :kigyoCode
  AND [M_仕入先配送ﾊﾟﾀｰﾝ].[仕入先CD] = :shiiresakiCode
  AND EXISTS (SELECT * FROM [M_発注ｺﾝﾄﾛｰﾙ] WHERE [企業CD] = [M_仕入先配送ﾊﾟﾀｰﾝ].[企業CD])
ORDER BY
 WK_企業.ソート用企業
,[M_仕入先配送ﾊﾟﾀｰﾝ].[仕入先CD]
,[M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD]
SQL;
        $search = "(SELECT 0 AS 企業CD, '' AS 企業名称, '' AS 企業略称, 0 AS ソート用企業) AS 抽出企業";
        switch ($aspitSession->workUserType()) {
            case UserType::HONBU:
            case UserType::TENPO:
            case UserType::SVR:
                $replace = '(' . $this->getSelectedKigyoSubQuery_kigyo($criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix') . ') AS 抽出企業';
                break;
            case UserType::SHIIRE:
                if ($criteria['isChoai']) {
                    $replace = '(' . $this->getSelectedKigyoSubQuery_choai($criteria['tenpoKubun'], $criteria['baseDate'], 'prefix') . ') AS 抽出店舗';
                } else {
                    $replace = '(' . $this->getSelectedKigyoSubQuery_shiiresaki($criteria['kigyoTenpo'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix', $option) . ') AS 抽出店舗';
                }
                break;
            default:
                //他（管理者・メーカー）はサポート無し
                throw new AspitUnexpectedException();
        }
        $sql = str_replace($search, $replace, $sql);
        if ($criteria['name'] === '') {
            $sql = str_replace('  AND [M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝ名称] LIKE :nameLike', '', $sql);
        }
        if ($criteria['kigyoCode'] === 0) {
            $sql = str_replace('  AND [M_仕入先配送ﾊﾟﾀｰﾝ].[企業CD] = :kigyoCode', '', $sql);
        }
        if ($aspitSession->workUserType() !== UserType::SHIIRE && $criteria['shiiresakiCode'] === 0) {
            $sql = str_replace('  AND [M_仕入先配送ﾊﾟﾀｰﾝ].[仕入先CD] = :shiiresakiCode', '', $sql);
        }
        if ($criteria['requireHacchuControl'] === 0) {
            $sql = str_replace('  AND EXISTS (SELECT * FROM [M_発注ｺﾝﾄﾛｰﾙ] WHERE [企業CD] = [M_仕入先配送ﾊﾟﾀｰﾝ].[企業CD])', '', $sql);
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
                if ($criteria['isChoai']) {
                    $this->bindSelectedKigyoValue_choai($stmt, $criteria['baseDate'], 'prefix', (string)$criteria['shiiresakiCode']);
                } else {
                    $this->bindSelectedKigyoValue_shiiresaki($stmt, $criteria['kigyoTenpo'], $criteria['baseDate'], 'prefix', (string)$criteria['shiiresakiCode'], $criteria['eigyoshoCode']);
                }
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
        if ($aspitSession->workUserType() === UserType::SHIIRE) {
            $stmt->bindIntValue('shiiresakiCode', $this->info->getAspitSession()->workComCode());
        } elseif ($criteria['shiiresakiCode'] !== 0) {
            $stmt->bindIntValue('shiiresakiCode', $criteria['shiiresakiCode']);
        }
        return $stmt;
    }

    /**
     * 基本配送の追加判定処理。
     *
     * @param array $criteria        検索条件
     *                               企業本部・店舗・SVRユーザログオン時：
     *                               [
     *                               'fcmode'         => 'FCMode',
     *                               'shiiresakiCode' => '仕入先CD',
     *                               'tenpoKubun'     => '抽出店舗区分',
     *                               'baseDate'       => '閉店基点日(yyyy/MM/dd)',
     *                               'shiiresakiCode' => '仕入先CD',
     *                               （※共通項目）
     *                               ]
     *                               仕入先ユーザログオン時：
     *                               [
     *                               'kigyoTenpo'      => '企業店舗選択',
     *                               'tenpoKubun'      => '抽出店舗区分',
     *                               'baseDate'        => '閉店基点日(yyyy/MM/dd)',
     *                               'maintenanceOnly' => 0 or 1（メンテナンス企業限定フラグ・企業店舗選択＝1の場合のみ有効）
     *                               'eigyoshoCode'    => '指定営業所CD（※通常は指定しないこと。'':デフォルト（ログオン情報依存)、0:営業所未設定、9999:全ての営業所）',
     *                               ]
     *                               共通項目：
     *                               [
     *                               'codeFrom'             =>'配送ﾊﾟﾀｰﾝCD(From)',
     *                               'codeTo'               =>'配送ﾊﾟﾀｰﾝCD(To)',
     *                               'name'                 =>'配送ﾊﾟﾀｰﾝ名称',
     *                               'requireHacchuControl' => 0 or 1（[M_発注ｺﾝﾄﾛｰﾙ]必須フラグ）
     *                               'kigyoCode'            => '企業CD',
     *                               ]
     * @return bool 追加する場合true
     * @throws AspitUnexpectedException 未サポートの呼び出しが実行された場合
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectIsAppendBaseDeliveryPattern(array $criteria): bool
    {
        //条件のデフォルト値をマージ
        $criteria += [
            'requireHacchuControl' => 0,
            'kigyoCode'            => 0,
            'fcmode'               => FcMode::NORMAL,
        ];

        //利用可否確認
        $aspitSession = $this->getAspitSession();
        switch ($aspitSession->workUserType()) {
            case UserType::HONBU:
            case UserType::TENPO:
            case UserType::SVR:
                if ($criteria['fcmode'] === FcMode::NORMAL) {
                    $criteria['kigyoCode'] = $aspitSession->workComCode();
                }
                break;
            case UserType::SHIIRE:
                break;
            default:
                //他（管理者・メーカー）はサポート無し
                throw new AspitUnexpectedException();
        }

        //条件の詳細確認
        //・企業CD
        $criteria['kigyoCode'] = ctype_digit($criteria['kigyoCode']) ? (int)$criteria['kigyoCode'] : 0;
        //・[M_発注ｺﾝﾄﾛｰﾙ]必須フラグ
        $criteria['requireHacchuControl'] = ctype_digit($criteria['requireHacchuControl']) ? (int)$criteria['requireHacchuControl'] : 0;

        if ($criteria['kigyoCode'] === 0) {
            return true;
        }

        if ($criteria['requireHacchuControl'] === 0) {
            return true;
        }

        //M_発注ｺﾝﾄﾛｰﾙの存在チェック
        $sql = "SELECT * FROM [M_発注ｺﾝﾄﾛｰﾙ] WITH(NOLOCK) WHERE [企業CD] = :kigyoCode";
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $criteria['kigyoCode']);
        return $stmt->selectExistData();
    }
}
