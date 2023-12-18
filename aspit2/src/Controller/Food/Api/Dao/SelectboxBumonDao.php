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
 * 「部門」セレクトボックス・検索レイヤ用のDAOクラス。
 *
 * このクラスの修正時は以下ファイルも更新すること！！
 * ・doc\セレクトボックス・検索レイヤ共通部品の個別パラメータ\bumon.md
 *
 * ★「部門」の注意事項：デフォルトでは[部門CD],[部門名称]単位でDISTINCT。
 *
 * @category DataAccessObject
 * @version  Rev 18.2.6   No.17_086  発注支援機能改修(s-822) 新規作成 by 藤本
 * @version  Rev 18.7.10  No.18_030 【ウオクニ様対応含】検収記録表機能追加(s-846) 仕入先ログオンに対応および、'nameOnly'を追加 by 吉村
 * @version  Rev 19.6.18  No.18_015 軽減税率対応(s-57) 店舗ユーザの場合、店舗CD＝0または未指定時はセッションの作業ユーザ店舗CDを使用するように修正 by 吉村
 * @version  Rev 19.6.21  No.18_044 食材別出荷入力の機能追加(s-858) 検索条件に「eigyoshoCode」を追加 by 吉村
 * @version  Rev 20.9.30  No.129 入荷予定／発注実績一覧画面の数量金額一覧表示（s-1059） by 松尾
 * @version  Rev 23.4.28  V2A9-488 トーホー様買掛システム（1次フェーズ）（s-1190） 「eigyoshoCode」に「9999:全ての営業所」を追加 by 吉村
 * @version  Rev 23.12.4  V2A9-861 トーホー様買掛システム（2次フェーズ）（s-1263） 検索条件に「isChoai」を追加 by 廣瀬
 */
class SelectboxBumonDao extends BaseSelectboxDao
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
     * 「部門」リストデータ存在チェック処理。
     *
     * @param array $criteria 検索条件
     *                        企業本部・店舗・SVRユーザログオン時：
     *                        [
     *                        'fcmode'          => 'FCMode',
     *                        'tenpoKubun'      => '抽出店舗区分',
     *                        'baseDate'        => '閉店基点日(yyyy/MM/dd)',
     *                        （※共通項目）
     *                        ]
     *                        仕入先ユーザログオン時：
     *                        [
     *                        'kigyoTenpo'      => '企業店舗選択',
     *                        'tenpoKubun'      => '抽出店舗区分',
     *                        'baseDate'        => '閉店基点日(yyyy/MM/dd)',
     *                        'maintenanceOnly' =>  0 or 1（メンテナンス企業限定フラグ・企業店舗選択＝1の場合のみ有効）
     *                        'eigyoshoCode'    =>'指定営業所CD（※通常は指定しないこと。'':デフォルト（ログオン情報依存)、0:営業所未設定、9999:全ての営業所）',
     *                        'isChoai'         => '0 or 1（帳合先用モジュールからの呼出の場合1）',
     *                        （※共通項目）
     *                        ]
     *                        共通項目：
     *                        [
     *                        'bumonBaseDate' => '部門基点日',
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
     * 「部門」セレクトボックス用リストデータ取得処理。
     *
     * @param array $criteria 検索条件
     *                        企業本部・店舗・SVRユーザログオン時：
     *                        [
     *                        'fcmode'          => 'FCMode',
     *                        'tenpoKubun'      => '抽出店舗区分',
     *                        'baseDate'        => '閉店基点日(yyyy/MM/dd)',
     *                        （※共通項目）
     *                        ]
     *                        仕入先ユーザログオン時：
     *                        [
     *                        'kigyoTenpo'      => '企業店舗選択',
     *                        'tenpoKubun'      => '抽出店舗区分',
     *                        'baseDate'        => '閉店基点日(yyyy/MM/dd)',
     *                        'maintenanceOnly' =>  0 or 1（メンテナンス企業限定フラグ・企業店舗選択＝1の場合のみ有効）
     *                        'eigyoshoCode'    =>'指定営業所CD（※通常は指定しないこと。'':デフォルト（ログオン情報依存)、0:営業所未設定、9999:全ての営業所）',
     *                        'isChoai'         => '0 or 1（帳合先用モジュールからの呼出の場合1）',
     *                        （※共通項目）
     *                        ]
     *                        共通項目：
     *                        [
     *                        'kigyoCode'     => '企業CD',
     *                        'tenpoCode'     => '店舗CD（※単一指定・tenpoPKeyより優先）',
     *                        'tenpoPKey'     => '企業CD8桁+店舗CD4桁（※カンマ区切りで複数指定可）',
     *                        'bumonBaseDate' => '部門基点日',
     *                        'pkey'          => '1(true):主キー単位でレコード取得、0(false):コード単位でレコード取得',
     *                        'nameOnly'      => '1(true):名称単位でレコード取得（※pkeyより優先）、0(false):pkey指定に従う',
     *                        ]
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectList(array $criteria): array
    {
        //条件のデフォルト値をマージ
        $criteria += [
            'pkey'     => 0,
            'nameOnly' => 0,
        ];
        //プリペアドステートメント
        $stmt = $this->createStatement($criteria);

        //複数項目取得
        $rows = $stmt->selectArrayData();
        $stmt = NULL;

        //結果データ作成
        $data = [];
        foreach ($rows as $row) {
            if ($criteria['nameOnly']) {
                $item = [
                    'name' => $row['部門名称'],
                ];
            } else if ($criteria['pkey']) {
                $item = [
                    'pkey' => str_pad($row['企業CD'], 8, '0', STR_PAD_LEFT)
                        . str_pad($row['店舗CD'], 4, '0', STR_PAD_LEFT)
                        . str_pad($row['部門CD'], 4, '0', STR_PAD_LEFT),
                    'code' => $row['部門CD'],
                    'name' => $row['部門名称'],
                ];
            } else {
                $item = [
                    'code'     => $row['部門CD'],
                    'codeName' => str_pad($row['部門CD'], 4, '0', STR_PAD_LEFT) . $row['部門名称'],
                    'name'     => $row['部門名称'],
                ];
            }
            $data[] = $item;
        }
        return $data;
    }

    /**
     * 「部門」検索レイヤ用リストデータ取得処理。
     *
     * @param array      $criteria   検索条件
     *                               企業本部・店舗・SVRユーザログオン時：
     *                               [
     *                               'fcmode'          => 'FCMode',
     *                               'tenpoKubun'      => '抽出店舗区分',
     *                               'baseDate'        => '閉店基点日(yyyy/MM/dd)',
     *                               （※共通項目）
     *                               ]
     *                               仕入先ユーザログオン時：
     *                               [
     *                               'kigyoTenpo'      => '企業店舗選択',
     *                               'tenpoKubun'      => '抽出店舗区分',
     *                               'baseDate'        => '閉店基点日(yyyy/MM/dd)',
     *                               'maintenanceOnly' =>  0 or 1（メンテナンス企業限定フラグ・企業店舗選択＝1の場合のみ有効）
     *                               'eigyoshoCode'    =>'指定営業所CD（※通常は指定しないこと。'':デフォルト（ログオン情報依存)、0:営業所未設定、9999:全ての営業所）',
     *                               'isChoai'         => '0 or 1（帳合先用モジュールからの呼出の場合1）',
     *                               （※共通項目）
     *                               ]
     *                               共通項目：
     *                               [
     *                               'codeFrom'      => '部門CD(From)',
     *                               'codeTo'        => '部門CD(To)',
     *                               'name'          => '部門名称',
     *                               'kigyoCode'     => '企業CD',
     *                               'tenpoCode'     => '店舗CD（※単一指定・tenpoPKeyより優先）',
     *                               'tenpoPKey'     => '企業CD8桁+店舗CD4桁（※カンマ区切りで複数指定可）',
     *                               'bumonBaseDate' => '部門基点日',
     *                               'pkey'          => '1(true):主キー単位でレコード取得、0(false):コード単位でレコード取得',
     *                               'nameOnly'      => '1(true):名称単位でレコード取得（※pkeyより優先）、0(false):pkey指定に従う',
     *                               ]
     * @param PagingItem $pagingData ページネーション用
     * @return PagingItem
     * @throws AspitException DBエラー発生時
     */
    public function selectPageData(array $criteria, PagingItem $pagingData): PagingItem
    {
        //条件のデフォルト値をマージ
        $criteria += [
            'pkey'     => 0,
            'nameOnly' => 0,
        ];
        //プリペアドステートメント
        $stmt = $this->createStatement($criteria);

        //ページ制御取得
        $pagingData = $stmt->selectPageData($pagingData);
        $stmt = NULL;

        //結果データ編集
        $data = [];
        foreach ($pagingData->data as $row) {
            if ($criteria['nameOnly']) {
                $item = [
                    'name' => $row['部門名称'],
                ];
            } else if ($criteria['pkey']) {
                $item = [
                    'pkey' => str_pad($row['企業CD'], 8, '0', STR_PAD_LEFT)
                        . str_pad($row['店舗CD'], 4, '0', STR_PAD_LEFT)
                        . str_pad($row['部門CD'], 4, '0', STR_PAD_LEFT),
                    'code' => $row['部門CD'],
                    'name' => $row['部門名称'],
                ];
            } else {
                $item = [
                    'code'     => $row['部門CD'],
                    'codeName' => str_pad($row['部門CD'], 4, '0', STR_PAD_LEFT) . $row['部門名称'],
                    'name'     => $row['部門名称'],
                ];
            }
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
     *                        'fcmode'           => 'FCMode',
     *                        'tenpoKubun'       => '抽出店舗区分',
     *                        'baseDate'         => '閉店基点日(yyyy/MM/dd)',
     *                        'checkTrueFcKubun' => '0 or 1（真FC区分を条件に含めるかどうか。0:条件に含めない、1:条件に含める）',
     *                        （※共通項目）
     *                        ]
     *                        仕入先ユーザログオン時：
     *                        [
     *                        'kigyoTenpo'      => '企業店舗選択',
     *                        'tenpoKubun'      => '抽出店舗区分',
     *                        'baseDate'        => '閉店基点日(yyyy/MM/dd)',
     *                        'maintenanceOnly' =>  0 or 1（メンテナンス企業限定フラグ・企業店舗選択＝1の場合のみ有効）
     *                        'eigyoshoCode'    =>'指定営業所CD（※通常は指定しないこと。'':デフォルト（ログオン情報依存)、0:営業所未設定、9999:全ての営業所）',
     *                        'isChoai'         => '0 or 1（帳合先用モジュールからの呼出の場合1）',
     *                        （※共通項目）
     *                        ]
     *                        共通項目：
     *                        [
     *                        'codeFrom'      => '部門CD(From)',
     *                        'codeTo'        => '部門CD(To)',
     *                        'name'          => '部門名称',
     *                        'kigyoCode'     => '企業CD',
     *                        'tenpoCode'     => '店舗CD（※単一指定・tenpoPKeyより優先）',
     *                        'tenpoPKey'     => '企業CD8桁+店舗CD4桁（※カンマ区切りで複数指定可）',
     *                        'bumonBaseDate' => '部門基点日',
     *                        'pkey'          => '1(true):主キー単位でレコード取得、0(false):コード単位でレコード取得',
     *                        'nameOnly'      => '1(true):名称単位でレコード取得（※pkeyより優先）、0(false):pkey指定に従う',
     *                        ]
     * @return AspitStatement プリペアドステートメントクラスのオブジェクト。
     * @throws AspitUnexpectedException 未サポートの呼び出しが実行された場合
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function createStatement(array $criteria): AspitStatement
    {
        //条件のデフォルト値をマージ
        $criteria += [
            'fcmode'           => FcMode::NORMAL,
            'kigyoTenpo'       => KigyoTenpoSelection::KIGYO_SELECTION,
            'tenpoKubun'       => TenpoKubun::ALL,
            'baseDate'         => '',
            'maintenanceOnly'  => 0,
            'codeFrom'         => 0,
            'codeTo'           => 99999999,
            'name'             => '',
            'kigyoCode'        => 0,
            'tenpoCode'        => 0,
            'tenpoPKey'        => '',
            'eigyoshoCode'     => '',
            'bumonBaseDate'    => '',
            'pkey'             => 0,
            'nameOnly'         => 0,
            'checkTrueFcKubun' => 1,
            'isChoai'          => 0,
        ];
        $option = [
            'checkTrueFcKubun' => $criteria['checkTrueFcKubun'],
            'maintenanceOnly'  => $criteria['maintenanceOnly'],
            'eigyoshoCode'     => '',
        ];

        //利用可否確認
        $aspitSession = $this->getAspitSession();
        switch ($aspitSession->workUserType()) {
            case UserType::HONBU:
            case UserType::SVR:
                //OK（Rev 18.2.6に実装）
                break;
            case UserType::TENPO:
                //OK（Rev 18.2.6に実装）
                if (!($criteria['tenpoCode'])) {
                    $criteria['tenpoCode'] = $aspitSession->workBrcCode();
                }
                break;
            case UserType::SHIIRE:
                //OK（Rev 18.7.10に実装）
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
        $criteria['codeTo'] = ctype_digit($criteria['codeTo']) ? (int)$criteria['codeTo'] : 99999999;
        //・企業CD
        $criteria['kigyoCode'] = ctype_digit($criteria['kigyoCode']) ? (int)$criteria['kigyoCode'] : 0;
        //・店舗CD
        $criteria['tenpoCode'] = ctype_digit($criteria['tenpoCode']) ? (int)$criteria['tenpoCode'] : 0;
        $tenpoPKeyList = explode(',', $criteria['tenpoPKey']);
        $tenpoPKeyList = array_values(array_diff($tenpoPKeyList, ['']));
        if (in_array('0', $tenpoPKeyList)) {
            $tenpoPKeyList = [];
        }

        //SQL構築
        if ($criteria['nameOnly']) {
            $sql = <<<SQL
SELECT DISTINCT
 [M_部門].[部門名称]
FROM [M_部門] WITH(NOLOCK)
 WHERE [M_部門].[部門CD] BETWEEN :codeFrom AND :codeTo
SQL;
        } else if ($criteria['pkey']) {
            $sql = <<<SQL
SELECT
 M_部門.[部門CD]
,M_部門.[部門名称]
,M_部門.[企業CD]
,M_部門.[店舗CD]
FROM M_部門 WITH(NOLOCK)
 WHERE [M_部門].[部門CD] BETWEEN :codeFrom AND :codeTo
SQL;
        } else {
            $sql = <<<SQL
SELECT DISTINCT
 M_部門.[部門CD]
,M_部門.[部門名称]
FROM M_部門 WITH(NOLOCK)
 WHERE [M_部門].[部門CD] BETWEEN :codeFrom AND :codeTo
SQL;
        }

        switch ($aspitSession->workUserType()) {
            case UserType::HONBU:
            case UserType::TENPO:
            case UserType::SVR:
                $subQuery = $this->getSelectedTenpoSubQuery_kigyo($criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix', $option);
                break;
            case UserType::SHIIRE:
                if ($criteria['isChoai']) {
                    $subQuery = $this->getSelectedTenpoSubQuery_choai($criteria['tenpoKubun'], $criteria['baseDate'], 'prefix');
                } else {
                    $subQuery = $this->getSelectedTenpoSubQuery_shiiresaki($criteria['kigyoTenpo'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix', $option);
                }
                break;
            default:
                //他（管理者・メーカー）はサポート無し
                throw new AspitUnexpectedException();
        }

        $sql .= " AND EXISTS "
            . "   (SELECT * FROM ($subQuery) AS 抽出店舗"
            . "    WHERE 抽出店舗.企業CD = [M_部門].[企業CD] "
            . "      AND 抽出店舗.店舗CD = [M_部門].[店舗CD] "
            . "   ) ";
        if ($criteria['kigyoCode'] > 0) {
            $sql .= ' AND [M_部門].[企業CD] = :kigyoCode';
        }
        if ($criteria['tenpoCode'] > 0) {
            $sql .= ' AND [M_部門].[店舗CD] = :tenpoCode';
        } elseif ($tenpoPKeyList) {
            $partsList = [];
            foreach ($tenpoPKeyList as $idx => $tenpoPKey) {
                $kigyoCodeKey = 'kigyoPCode_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                $tenpoCodeKey = 'tenpoPCode_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                $partsList[] = "([M_部門].[企業CD] = :$kigyoCodeKey AND [M_部門].[店舗CD] = :$tenpoCodeKey)";
            }
            $sql .= ' AND (' . implode(' OR ', $partsList) . ')';
        }
        if ($criteria['name'] !== '') {
            $sql .= ' AND [M_部門].[部門名称] LIKE :nameLike';
        }
        if ($criteria['bumonBaseDate'] || $criteria['baseDate']) {
            $sql .= ' AND [M_部門].[終了日付] >= :bumonBaseDate';
        }
        if ($criteria['nameOnly']) {
            $sql .= ' ORDER BY '
                . '  [M_部門].[部門名称]';
        } else if ($criteria['pkey']) {
            $sql .= ' ORDER BY '
                . '  [M_部門].[企業CD]'
                . ', [M_部門].[店舗CD]'
                . ', [M_部門].[部門CD]';
        } else {
            $sql .= ' ORDER BY '
                . '  [M_部門].[部門CD]';
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        switch ($aspitSession->workUserType()) {
            case UserType::HONBU:
            case UserType::TENPO:
            case UserType::SVR:
                $this->bindSelectedTenpoValue($stmt, $criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix');
                break;
            case UserType::SHIIRE:
                if ($criteria['isChoai']) {
                    $this->bindSelectedTenpoValue_choai($stmt, $criteria['baseDate'], 'prefix', $criteria['shiiresakiCode']);
                } else {
                    $this->bindSelectedTenpoValue_shiiresaki($stmt, $criteria['kigyoTenpo'], $criteria['baseDate'], 'prefix', $criteria['shiiresakiCode'], $criteria['eigyoshoCode']);
                }
                break;
            default:
                //他（管理者・メーカー）はサポート無し
                throw new AspitUnexpectedException();
        }
        $stmt->bindIntValue('codeFrom', $criteria['codeFrom']);
        $stmt->bindIntValue('codeTo', $criteria['codeTo']);
        if ($criteria['kigyoCode'] > 0) {
            $stmt->bindIntValue('kigyoCode', $criteria['kigyoCode']);
        }
        if ($criteria['tenpoCode'] > 0) {
            $stmt->bindIntValue('tenpoCode', $criteria['tenpoCode']);
        } elseif ($tenpoPKeyList) {
            foreach ($tenpoPKeyList as $idx => $tenpoPKey) {
                $kigyoCodeKey = 'kigyoPCode_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                $tenpoCodeKey = 'tenpoPCode_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                $stmt->bindIntValue($kigyoCodeKey, intval(substr($tenpoPKey, 0, 8)));
                $stmt->bindIntValue($tenpoCodeKey, intval(substr($tenpoPKey, 8, 4)));
            }
        }
        if ($criteria['name'] !== '') {
            $nameLike = $this->formatToFuzzySearch($criteria['name']);
            $stmt->bindStrValue('nameLike', $nameLike);
        }
        if ($criteria['bumonBaseDate'] || $criteria['baseDate']) {
            $stmt->bindStrValue('bumonBaseDate', ($criteria['bumonBaseDate'] ?: $criteria['baseDate']));
        }
        return $stmt;
    }
}
