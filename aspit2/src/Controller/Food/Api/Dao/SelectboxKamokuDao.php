<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Api\Dao;

//インポート
use App\Common\Dao\AspitStatement;
use App\Common\Dao\ParameterInfoList;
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
 * 「科目」セレクトボックス・検索レイヤ用のDAOクラス。
 *
 * このクラスの修正時は以下ファイルも更新すること！！
 * ・doc\セレクトボックス・検索レイヤ共通部品の個別パラメータ\kamoku.md
 *
 * @category DataAccessObject
 * @version  Rev 18.11.13 No.18_044  食材別出荷入力の機能追加(s-858) 新規作成 by 川村
 * @version  Rev 19.4.5   科目検索レイヤのバグ修正 by 吉村
 * @version  Rev 19.6.21  No.18_044 食材別出荷入力の機能追加(s-858) 検索条件に「eigyoshoCode」を追加 by 吉村
 * @version  Rev 19.7.3   No.18_015 軽減税率対応(s-57) 企業ユーザをサポート by 吉村
 * @version  Rev 20.9.30  No.129 入荷予定／発注実績一覧画面の数量金額一覧表示（s-1059） by 松尾
 * @version  Rev 23.4.28  V2A9-488 トーホー様買掛システム（1次フェーズ）（s-1190） 「eigyoshoCode」に「9999:全ての営業所」を追加 by 吉村
 * @version  Rev 23.12.4  V2A9-861 トーホー様買掛システム（2次フェーズ）（s-1263） 検索条件に「isChoai」を追加 by 廣瀬
 */
class SelectboxKamokuDao extends BaseSelectboxDao
{
    // 集計区分
    /** @var int 集計区分：集計科目以外 */
    const SUMMARY_KUBUN_NOT_SUM = 0;
    /** @var int 集計区分：集計科目 */
    const SUMMARY_KUBUN_SUMMARY = 1;
    /** @var int 集計区分：全て */
    const SUMMARY_KUBUN_ALL = 9;

    // 経費区分
    /** @var int 経費区分：仕入 */
    const COST_KUBUN_SHIIRE = 0;
    /** @var int 経費区分：経費科目 */
    const COST_KUBUN_KEIHI = 1;
    /** @var int 経費区分：原価科目 */
    const COST_KUBUN_GENKA = 2;
    /** @var int 経費区分：全て */
    const COST_KUBUN_ALL = 9;

    // 表示業務区分
    /** @var int 表示業務区分：全てで使用 */
    const DISPLAY_GYOMU_KUBUN_ALL_GYOMU = 0;
    /** @var int 表示業務区分：発注・仕入・在庫管理のみで使用 */
    const DISPLAY_GYOMU_KUBUN_HACCHU_SHIIRE_ZAIKO = 1;
    /** @var int 表示業務区分：全て(絞り込みなし) */
    const DISPLAY_GYOMU_KUBUN_ALL = 9;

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
     * 「科目」リストデータ存在チェック処理。
     *
     * @param array $criteria 検索条件
     *                        企業本部・店舗・SVRユーザログオン時：
     *                        [
     *                        'fcmode'            => 'FCMode',
     *                        'tenpoKubun'        => '抽出店舗区分',
     *                        'baseDate'          => '閉店基点日(yyyy/MM/dd)',
     *                        ]
     *                        仕入先ユーザログオン時：
     *                        [
     *                        'kigyoTenpo'        => '企業店舗選択',
     *                        'tenpoKubun'        => '抽出店舗区分',
     *                        'baseDate'          => '閉店基点日(yyyy/MM/dd)',
     *                        'maintenanceOnly'   => 0 or 1（メンテナンス企業限定フラグ・企業店舗選択＝1の場合のみ有効）
     *                        'eigyoshoCode'      => '指定営業所CD（※通常は指定しないこと。'':デフォルト（ログオン情報依存)、0:営業所未設定、9999:全ての営業所）',
     *                        'isChoai'           => '0 or 1（帳合先用モジュールからの呼出の場合1）',
     *                        ]
     *                        共通項目：
     *                        [
     *                        'summaryKubun'      => '集計区分'　    0:集計科目以外、1:集計科目、9:全て
     *                        'costKubun'         => '経費区分'      0:仕入、1:経費科目、2:原価科目、9:全て （※カンマ区切りで複数指定可）
     *                        'displayGyomuKubun' => '表示業務区分'  0:全てで使用、1:発注・仕入・在庫管理のみで使用、9:全て（※カンマ区切りで複数指定可）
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
     * 「科目」セレクトボックス用リストデータ取得処理。
     *
     * @param array $criteria 検索条件
     *                        企業本部・店舗・SVRユーザログオン時：
     *                        [
     *                        'fcmode'            => 'FCMode',
     *                        'tenpoKubun'        => '抽出店舗区分',
     *                        'baseDate'          => '閉店基点日(yyyy/MM/dd)',
     *                        ]
     *                        仕入先ユーザログオン時：
     *                        [
     *                        'kigyoTenpo'        => '企業店舗選択',
     *                        'tenpoKubun'        => '抽出店舗区分',
     *                        'baseDate'          => '閉店基点日(yyyy/MM/dd)',
     *                        'maintenanceOnly'   => 0 or 1（メンテナンス企業限定フラグ・企業店舗選択＝1の場合のみ有効）
     *                        'eigyoshoCode'      => '指定営業所CD（※通常は指定しないこと。'':デフォルト（ログオン情報依存)、0:営業所未設定、9999:全ての営業所）',
     *                        'isChoai'           => '0 or 1（帳合先用モジュールからの呼出の場合1）',
     *                        ]
     *                        共通項目：
     *                        [
     *                        'summaryKubun'      => '集計区分'　    0:集計科目以外、1:集計科目、9:全て
     *                        'costKubun'         => '経費区分'      0:仕入、1:経費科目、2:原価科目、9:全て （※カンマ区切りで複数指定可）
     *                        'displayGyomuKubun' => '表示業務区分'  0:全てで使用、1:発注・仕入・在庫管理のみで使用、9:全て（※カンマ区切りで複数指定可）
     *                        'kigyoCode'         => '企業CD',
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
                'pkey' => str_pad($row['企業CD'], 8, '0', STR_PAD_LEFT) . str_pad($row['科目CD'], 4, '0', STR_PAD_LEFT),
                'code' => $row['科目CD'],
                'name' => $row['科目名称'],
            ];
            $data[] = $item;
        }
        return $data;
    }

    /**
     * 「科目」検索レイヤ用リストデータ取得処理。
     *
     * @param array      $criteria   検索条件
     *                               企業本部・店舗・SVRユーザログオン時：未サポート
     *                               仕入先ユーザログオン時：
     *                               [
     *                               'kigyoTenpo'        => '企業店舗選択',
     *                               'tenpoKubun'        => '抽出店舗区分',
     *                               'baseDate'          => '閉店基点日(yyyy/MM/dd)',
     *                               'maintenanceOnly'   => 0 or 1（メンテナンス企業限定フラグ・企業店舗選択＝1の場合のみ有効）
     *                               'eigyoshoCode'      => '指定営業所CD（※通常は指定しないこと。'':デフォルト（ログオン情報依存)、0:営業所未設定、9999:全ての営業所）',
     *                               'kigyoCode'         => '企業CD',
     *                               'summaryKubun'      => '集計区分'　    0:集計科目以外、1:集計科目、9:全て
     *                               'costKubun'         => '経費区分'      0:仕入、1:経費科目、2:原価科目、9:全て （※カンマ区切りで複数指定可）
     *                               'displayGyomuKubun' => '表示業務区分'  0:全てで使用、1:発注・仕入・在庫管理のみで使用、9:全て（※カンマ区切りで複数指定可）
     *                               'isChoai'           => '0 or 1（帳合先用モジュールからの呼出の場合1）',
     *                               ]
     *                               共通項目：
     *                               [
     *                               'codeFrom' => '科目CD(From)',
     *                               'codeTo'   => '科目CD(To)',
     *                               'name'     => '科目名称',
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
                'pkey' => str_pad($row['企業CD'], 8, '0', STR_PAD_LEFT) . str_pad($row['科目CD'], 4, '0', STR_PAD_LEFT),
                'code' => $row['科目CD'],
                'name' => $row['科目名称'],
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
     *                        'fcmode'            => 'FCMode',
     *                        'tenpoKubun'        => '抽出店舗区分',
     *                        'baseDate'          => '閉店基点日(yyyy/MM/dd)',
     *                        'checkTrueFcKubun'  => '0 or 1（真FC区分を条件に含めるかどうか。0:条件に含めない、1:条件に含める）',
     *                        ]
     *                        仕入先ユーザログオン時：
     *                        [
     *                        'kigyoTenpo'        => '企業店舗選択',
     *                        'tenpoKubun'        => '抽出店舗区分',
     *                        'baseDate'          => '閉店基点日(yyyy/MM/dd)',
     *                        'maintenanceOnly'   => 0 or 1（メンテナンス企業限定フラグ・企業店舗選択＝1の場合のみ有効）
     *                        'eigyoshoCode'      => '指定営業所CD（※通常は指定しないこと。'':デフォルト（ログオン情報依存)、0:営業所未設定、9999:全ての営業所）',
     *                        'isChoai'           => '0 or 1（帳合先用モジュールからの呼出の場合1）',
     *                        ]
     *                        共通項目：
     *                        [
     *                        'summaryKubun'      => '集計区分'　    0:集計科目以外、1:集計科目、9:全て
     *                        'costKubun'         => '経費区分'      0:仕入、1:経費科目、2:原価科目、9:全て （※カンマ区切りで複数指定可）
     *                        'displayGyomuKubun' => '表示業務区分'  0:全てで使用、1:発注・仕入・在庫管理のみで使用、9:全て（※カンマ区切りで複数指定可）
     *                        'kigyoCode'         => '企業CD',
     *                        'codeFrom'          => '科目CD(From)',
     *                        'codeTo'            => '科目CD(To)',
     *                        'name'              => '科目名称',
     *                        ]
     * @return AspitStatement プリペアドステートメントクラスのオブジェクト。
     * @throws AspitUnexpectedException 未サポートの呼び出しが実行された場合
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function createStatement(array $criteria): AspitStatement
    {
        //条件のデフォルト値をマージ
        $criteria += [
            'fcmode'            => FcMode::NORMAL,
            'kigyoTenpo'        => KigyoTenpoSelection::KIGYO_SELECTION,
            'tenpoKubun'        => TenpoKubun::ALL,
            'baseDate'          => '',
            'maintenanceOnly'   => 0,
            'codeFrom'          => 0,
            'codeTo'            => 9999,
            'name'              => '',
            'kigyoCode'         => 0,
            'summaryKubun'      => self::SUMMARY_KUBUN_ALL,
            'costKubun'         => '',
            'displayGyomuKubun' => '',
            'eigyoshoCode'      => '',
            'checkTrueFcKubun'  => 1,
            'isChoai'           => 0,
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
            case UserType::TENPO:
            case UserType::SVR:
                //OK（Rev 19.7.3に実装）
                break;
            case UserType::SHIIRE:
                //OK（Rev 18.11.13に実装）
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
        //・集計区分
        $criteria['summaryKubun'] = ctype_digit($criteria['summaryKubun']) ? (int)$criteria['summaryKubun'] : self::SUMMARY_KUBUN_ALL;
        //・経費区分
        $costKubunList = explode(',', str_replace(' ', '', $criteria['costKubun']));
        $costKubunList = array_values(array_diff($costKubunList, ['']));
        if (in_array(self::COST_KUBUN_ALL, $costKubunList)) {
            $costKubunList = [];
        }
        //・表示業務区分
        $displayGyomuKubunList = explode(',', str_replace(' ', '', $criteria['displayGyomuKubun']));
        $displayGyomuKubunList = array_values(array_diff($displayGyomuKubunList, ['']));
        if (in_array(self::DISPLAY_GYOMU_KUBUN_ALL, $displayGyomuKubunList)) {
            $displayGyomuKubunList = [];
        }

        //SQL構築
        $sql = <<<SQL
SELECT
 [M_科目].[企業CD]
,[M_科目].[科目CD]
,[M_科目].[科目名称]
,抽出企業.ソート用企業
 FROM [M_科目] WITH(NOLOCK)
 INNER JOIN
 (SELECT 0 AS 企業CD, 0 AS ソート用企業) AS 抽出企業
 ON 抽出企業.[企業CD] = [M_科目].[企業CD]
 WHERE [M_科目].[科目CD] BETWEEN :codeFrom AND :codeTo
 AND [M_科目].[科目名称] LIKE :nameLike
 AND [M_科目].[企業CD] = :kigyoCode
 AND [M_科目].[集計区分] =:summaryKubun
 AND [M_科目].[経費区分] IN (:costKubun)
 AND [M_科目].[表示業務区分] IN (:displayGyomuKubun)
 ORDER BY
 抽出企業.ソート用企業
,[M_科目].[科目CD]
SQL;
        $search = '(SELECT 0 AS 企業CD, 0 AS ソート用企業) AS 抽出企業';
        switch ($aspitSession->workUserType()) {
            case UserType::HONBU:
            case UserType::TENPO:
            case UserType::SVR:
                //企業本部・店舗・SVR
                $replace = '(' . $this->getSelectedKigyoSubQuery_kigyo($criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix', $option) . ') AS 抽出企業';
                break;
            case UserType::SHIIRE:
                if ($criteria['isChoai']) {
                    $replace = '(' . $this->getSelectedKigyoSubQuery_choai($criteria['tenpoKubun'], $criteria['baseDate'], 'prefix') . ') AS 抽出企業';
                } else {
                    $replace = '(' . $this->getSelectedKigyoSubQuery_shiiresaki($criteria['kigyoTenpo'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix', $option) . ') AS 抽出企業';
                }
                break;
            default:
                //他（管理者・メーカー）はサポート無し
                throw new AspitUnexpectedException();
        }
        $sql = str_replace($search, $replace, $sql);

        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addIntValue('codeFrom', $criteria['codeFrom']);
        $parameterInfoList->addIntValue('codeTo', $criteria['codeTo']);

        //科目名称の指定チェック
        if ($this->notEmpty($criteria['name'])) {
            $nameLike = $this->formatToFuzzySearch($criteria['name']);
            $parameterInfoList->addStrValue('nameLike', $nameLike);
        } else {
            $sql = str_replace('AND [M_科目].[科目名称] LIKE :nameLike', '', $sql);
        }

        //企業の指定チェック
        if ($criteria['kigyoCode'] > 0) {
            $parameterInfoList->addIntValue('kigyoCode', $criteria['kigyoCode']);
        } else {
            $sql = str_replace('AND [M_科目].[企業CD] = :kigyoCode', '', $sql);
        }

        //集計区分の指定チェック
        if ($criteria['summaryKubun'] === self::SUMMARY_KUBUN_ALL) {
            $sql = str_replace('AND [M_科目].[集計区分] =:summaryKubun', '', $sql);
        } else {
            $parameterInfoList->addIntValue('summaryKubun', $criteria['summaryKubun']);
        }

        //経費区分の指定チェック
        if ($costKubunList) {
            $parameterList = [];
            foreach ($costKubunList as $idx => $costKubun) {
                $parameter = 'costKubun_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                $parameterList[] = ':' . $parameter;
                $parameterInfoList->addIntValue($parameter, $costKubun);
            }
            $sql = str_replace(':costKubun', implode(',', $parameterList), $sql);
        } else {
            $sql = str_replace('AND [M_科目].[経費区分] IN (:costKubun)', '', $sql);
        }

        //表示業務区分の指定チェック
        if ($displayGyomuKubunList) {
            $parameterList = [];
            foreach ($displayGyomuKubunList as $idx => $displayGyomuKubun) {
                $parameter = 'displayGyomuKubun_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                $parameterList[] = ':' . $parameter;
                $parameterInfoList->addIntValue($parameter, $displayGyomuKubun);
            }
            $sql = str_replace(':displayGyomuKubun', implode(',', $parameterList), $sql);
        } else {
            $sql = str_replace('AND [M_科目].[表示業務区分] IN (:displayGyomuKubun)', '', $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        switch ($aspitSession->workUserType()) {
            case UserType::HONBU:
            case UserType::TENPO:
            case UserType::SVR:
                //企業本部・店舗・SVR
                $this->bindSelectedKigyoValue($stmt, $criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix');
                break;
            case UserType::SHIIRE:
                if ($criteria['isChoai']) {
                    $this->bindSelectedKigyoValue_choai($stmt, $criteria['baseDate'], 'prefix', $criteria['shiiresakiCode']);
                } else {
                    $this->bindSelectedKigyoValue_shiiresaki($stmt, $criteria['kigyoTenpo'], $criteria['baseDate'], 'prefix', $criteria['shiiresakiCode'], $criteria['eigyoshoCode']);
                }
                break;
        }

        return $stmt;
    }
}
