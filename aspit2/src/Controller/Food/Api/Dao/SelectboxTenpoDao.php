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
 * 「店舗」セレクトボックス・検索レイヤ用のDAOクラス。
 *
 * このクラスの修正時は以下ファイルも更新すること！！
 * ・doc\セレクトボックス・検索レイヤ共通部品の個別パラメータ\tenpo.md
 *
 * @category DataAccessObject
 * @version  Rev 17.7.20  No.17_034 PHP共通処理 新規作成 by 吉村
 * @version  Rev 18.7.10  No.18_030 【ウオクニ様対応含】検収記録表機能追加(s-846) 仕入先ログオンに対応 by 吉村
 * @version  Rev 19.2.27  No.17_088 勤怠大改修PJ_2次 SVRログイン時の店舗名称に企業名を追加 by 岩武
 * @version  Rev 19.4.22  No.18_015 軽減税率対応(s-57) 地区CDをパラメータに追加 by 松尾
 * @version  Rev 19.6.21  No.18_044 食材別出荷入力の機能追加(s-858) 検索条件に「eigyoshoCode」を追加 by 吉村
 * @version  Rev 20.9.30  No.129 入荷予定／発注実績一覧画面の数量金額一覧表示（s-1059） by 松尾
 * @version  Rev 23.4.28  V2A9-488 トーホー様買掛システム（1次フェーズ）（s-1190） 「eigyoshoCode」に「9999:全ての営業所」を追加 by 吉村
 * @version  Rev 23.10.19 V2A9-98 食の安心情報サービス リニューアル(s-1162) 「gyotaiCode、chikuCode」の複数指定に対応 by 村山
 * @version  Rev 23.12.4  V2A9-861 トーホー様買掛システム（2次フェーズ）（s-1263） 検索条件に「isChoai」「excludeUnavailable」を追加 by 廣瀬
 * @version  Rev 24.1.26  V2A9-862 FC請求の適格請求書対応（２次）（s-1264）by 横尾
 * @version  Rev 24.3.19  V2A9-861 業態・地区に「全て」が選択されたときの考慮漏れを対応 by 廣瀬
 * @version  Rev 24.3.19  V2A9-514 メニューマスタ内におけるレシピ原価反映の改修 by 山下
 * @version  Rev 24.5.24  V2A9-984 店舗価格マスタの機能追加（s-1291） by 川上
 */
class SelectboxTenpoDao extends BaseSelectboxDao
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
     * 「店舗」リストデータ存在チェック処理。
     *
     * @param array $criteria 検索条件
     *                        企業本部・店舗・SVRユーザログオン時：
     *                        [
     *                        'fcmode'           => 'FCMode',
     *                        'shiiresakiFilter' =>  0 or 1'[M_店舗仕入先選択]絞込有無',
     *                        'hasMenuBumon'     => '0:絞り込み無し 1:[M_店舗メニュー部門]に存在する店舗のみ抽出',
     *                        'tankaKubunFilter' => '絞込用店舗単価適用区分（0:店舗単価適用しない店舗のみ、1:店舗単価適用する店舗のみ、9:全て(※規定値)）',
     *                        ]
     *                        仕入先ユーザログオン時：
     *                        [
     *                        'kigyoTenpo'         => '企業店舗選択',
     *                        'maintenanceOnly'    =>  0 or 1（メンテナンス企業限定フラグ・企業店舗選択＝1の場合のみ有効）
     *                        'eigyoshoCode'       =>'指定営業所CD（※通常は指定しないこと。'':デフォルト（ログオン情報依存)、0:営業所未設定、9999:全ての営業所）',
     *                        'isChoai'            => '0 or 1（帳合先用モジュールからの呼出の場合1）',
     *                        'excludeUnavailable' => '0 or 1（参照不可店舗を省く場合1）',
     *                        ]
     *                        共通項目：
     *                        [
     *                        'tenpoKubun'       => '抽出店舗区分',
     *                        'baseDate'         => '閉店基点日(yyyy/MM/dd)',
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
     * 「店舗」セレクトボックス用リストデータ取得処理。
     *
     * @param array $criteria 検索条件
     *                        企業本部・店舗・SVRユーザログオン時：
     *                        [
     *                        'fcmode'           => 'FCMode',
     *                        'gyotaiCode'       => '業態CD',
     *                        'chikuCode'        => '地区CD',
     *                        'shiiresakiCode'   => '仕入先CD',
     *                        'shiiresakiFilter' =>  0 or 1'[M_店舗仕入先選択]絞込有無',
     *                        'hasMenuBumon'     => '0:絞り込み無し 1:[M_店舗メニュー部門]に存在する店舗のみ抽出',
     *                        'tankaKubunFilter' => '絞込用店舗単価適用区分（0:店舗単価適用しない店舗のみ、1:店舗単価適用する店舗のみ、9:全て(※規定値)）',
     *                        ]
     *                        仕入先ユーザログオン時：
     *                        [
     *                        'kigyoTenpo'         => '企業店舗選択',
     *                        'maintenanceOnly'    =>  0 or 1（メンテナンス企業限定フラグ・企業店舗選択＝1の場合のみ有効）
     *                        'eigyoshoCode'       => '指定営業所CD（※通常は指定しないこと。'':デフォルト（ログオン情報依存)、0:営業所未設定、9999:全ての営業所）',
     *                        'isChoai'            => '0 or 1（帳合先用モジュールからの呼出の場合1）',
     *                        'excludeUnavailable' => '0 or 1（参照不可店舗を省く場合1）',
     *                        ]
     *                        共通項目：
     *                        [
     *                        'tenpoKubun'       => '抽出店舗区分',
     *                        'baseDate'         => '閉店基点日(yyyy/MM/dd)',
     *                        'kigyoCode'        => '企業CD',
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
                'pkey' => str_pad($row['企業CD'], 8, '0', STR_PAD_LEFT) . str_pad($row['店舗CD'], 4, '0', STR_PAD_LEFT),
                'code' => $row['店舗CD'],
                'name' => $row['店舗名称'],
            ];
            $data[] = $item;
        }
        return $data;
    }

    /**
     * 「店舗」検索レイヤ用リストデータ取得処理。
     *
     * @param array      $criteria   検索条件
     *                               企業本部・店舗・SVRユーザログオン時：
     *                               [
     *                               'fcmode'           => 'FCMode',
     *                               'gyotaiCode'       => '業態CD',
     *                               'chikuCode'        => '地区CD',
     *                               'shiiresakiCode'   => '仕入先CD',
     *                               'shiiresakiFilter' =>  0 or 1'[M_店舗仕入先選択]絞込有無',
     *                               'hasMenuBumon'     => '0:絞り込み無し 1:[M_店舗メニュー部門]に存在する店舗のみ抽出',
     *                               'tankaKubunFilter' => '絞込用店舗単価適用区分（0:店舗単価適用しない店舗のみ、1:店舗単価適用する店舗のみ、9:全て(※規定値)）',
     *                               ]
     *                               仕入先ユーザログオン時：
     *                               [
     *                               'kigyoTenpo'         => '企業店舗選択',
     *                               'maintenanceOnly'    =>  0 or 1（メンテナンス企業限定フラグ・企業店舗選択＝1の場合のみ有効）
     *                               'eigyoshoCode'       => '指定営業所CD（※通常は指定しないこと。'':デフォルト（ログオン情報依存)、0:営業所未設定、9999:全ての営業所）',
     *                               'isChoai'            => '0 or 1（帳合先用モジュールからの呼出の場合1）',
     *                               'excludeUnavailable' => '0 or 1（参照不可店舗を省く場合1）',
     *                               ]
     *                               共通項目：
     *                               [
     *                               'tenpoKubun'       => '抽出店舗区分',
     *                               'baseDate'         => '閉店基点日(yyyy/MM/dd)',
     *                               'kigyoCode'        => '企業CD',
     *                               'codeFrom'         => '店舗CD(From)',
     *                               'codeTo'           => '店舗CD(To)',
     *                               'name'             => '店舗名称',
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
     * 既存の条件のうち、以下はRev 18.7.10では保留。
     * ・分析グループ
     * ・絞込用店舗単価適用区分
     * ・発注分類必須フラグ
     * ・企業データ絞込区分
     *
     * @param array $criteria 検索条件
     *                        企業本部・店舗・SVRユーザログオン時：
     *                        [
     *                        'fcmode'           => 'FCMode',
     *                        'gyotaiCode'       => '業態CD（※カンマ区切りで複数指定可）',
     *                        'chikuCode'        => '地区CD（※カンマ区切りで複数指定可）',
     *                        'shiiresakiCode'   => '仕入先CD',
     *                        'shiiresakiFilter' =>  0 or 1'[M_店舗仕入先選択]絞込有無',
     *                        'checkTrueFcKubun' => '0 or 1（真FC区分を条件に含めるかどうか。0:条件に含めない、1:条件に含める）',
     *                        'fcSeikyuTenpo'    => '0 or 1（M_FC管理2023.請求書出力単位が店舗単位の店舗のみ表示する場合1）',
     *                        'fcKigyoCode'      => 'FC企業CD（※カンマ区切りで複数指定可）',
     *                        'hasMenuBumon'     => '0:絞り込み無し 1:[M_店舗メニュー部門]に存在する店舗のみ抽出',
     *                        'tankaKubunFilter' => '絞込用店舗単価適用区分（0:店舗単価適用しない店舗のみ、1:店舗単価適用する店舗のみ、9:全て(※規定値)）',
     *                        ]
     *                        仕入先ユーザログオン時：
     *                        [
     *                        'kigyoTenpo'         => '企業店舗選択',
     *                        'maintenanceOnly'    =>  0 or 1（メンテナンス企業限定フラグ・企業店舗選択＝1の場合のみ有効）
     *                        'eigyoshoCode'       => '指定営業所CD（※通常は指定しないこと。'':デフォルト（ログオン情報依存)、0:営業所未設定、9999:全ての営業所）',
     *                        'isChoai'            => '0 or 1（帳合先用モジュールからの呼出の場合1）',
     *                        'excludeUnavailable' => '0 or 1（参照不可店舗を省く場合1）',
     *                        ]
     *                        共通項目：
     *                        [
     *                        'tenpoKubun'       => '抽出店舗区分',
     *                        'baseDate'         => '閉店基点日(yyyy/MM/dd)',
     *                        'kigyoCode'        => '企業CD（※カンマ区切りで複数指定可）',
     *                        'codeFrom'         => '店舗CD(From)',
     *                        'codeTo'           => '店舗CD(To)',
     *                        'name'             => '店舗名称',
     *                        ]
     * @return AspitStatement プリペアドステートメントクラスのオブジェクト。
     * @throws AspitUnexpectedException 未サポートの呼び出しが実行された場合
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function createStatement(array $criteria): AspitStatement
    {
        //条件のデフォルト値をマージ
        $criteria += [
            'fcmode'             => FcMode::NORMAL,
            'kigyoTenpo'         => KigyoTenpoSelection::KIGYO_SELECTION,
            'tenpoKubun'         => TenpoKubun::ALL,
            'baseDate'           => '',
            'maintenanceOnly'    => 0,
            'codeFrom'           => 0,
            'codeTo'             => 9999,
            'name'               => '',
            'kigyoCode'          => '0',
            'gyotaiCode'         => '',
            'chikuCode'          => '',
            'shiiresakiCode'     => 0,
            'shiiresakiFilter'   => 0,
            'eigyoshoCode'       => '',
            'checkTrueFcKubun'   => 1,
            'fcSeikyuTenpo'      => 0,
            'isChoai'            => 0,
            'excludeUnavailable' => 0,
            'fcKigyoCode'        => '0',
            'hasMenuBumon'       => False,
            'tankaKubunFilter'   => 9,
        ];
        $option = [
            'checkTrueFcKubun'   => $criteria['checkTrueFcKubun'],
            'maintenanceOnly'    => $criteria['maintenanceOnly'],
            'eigyoshoCode'       => '',
            'excludeUnavailable' => $criteria['excludeUnavailable'],
        ];

        //利用可否確認
        $aspitSession = $this->getAspitSession();
        switch ($aspitSession->workUserType()) {
            case UserType::HONBU:
            case UserType::TENPO:
            case UserType::SVR:
                //OK（Rev 17.7.20に実装）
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
        $criteria['codeTo'] = ctype_digit($criteria['codeTo']) ? (int)$criteria['codeTo'] : 9999;

        //SQL構築
        $sql = <<<SQL
SELECT
 [M_店舗].[企業CD]
,[M_店舗].[店舗CD]
,抽出店舗.[店舗名称]
 FROM [M_店舗] WITH(NOLOCK)
 INNER JOIN
 (SELECT 0 AS 企業CD, 0 AS 店舗CD, 0 AS 店舗区分, '' AS 店舗名称, 0 AS ソート用企業) AS 抽出店舗
 ON 抽出店舗.[企業CD] = [M_店舗].[企業CD]
 AND 抽出店舗.[店舗CD] = [M_店舗].[店舗CD]
 WHERE [M_店舗].[店舗CD] BETWEEN :codeFrom AND :codeTo
 AND [M_店舗].[店舗名称] LIKE :nameLike
 AND '__kigyoCodeFilter__'
 AND '__gyotaiCode__'
 AND '__chikuCode__'
 AND '__shiiresakiFilter__'
 AND '__fcSeikyuTenpoFilter__'
 AND '__fcKigyoCodeFilter__'
 AND '__hasMenuBumon__'
 AND '__tankaKubunFilter__'
 ORDER BY
 抽出店舗.[ソート用企業]
,抽出店舗.[店舗CD]
SQL;
        $parameterInfoList = new ParameterInfoList();
        $search = '(SELECT 0 AS 企業CD, 0 AS 店舗CD, 0 AS 店舗区分, \'\' AS 店舗名称, 0 AS ソート用企業) AS 抽出店舗';
        switch ($aspitSession->workUserType()) {
            case UserType::HONBU:
            case UserType::TENPO:
            case UserType::SVR:
                $replace = '(' . $this->getSelectedTenpoSubQuery_kigyo($criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix', $option) . ') AS 抽出店舗';
                break;
            case UserType::SHIIRE:
                if ($criteria['isChoai']) {
                    $replace = '(' . $this->getSelectedTenpoSubQuery_choai($criteria['tenpoKubun'], $criteria['baseDate'], 'prefix', $option) . ') AS 抽出店舗';
                } else {
                    $replace = '(' . $this->getSelectedTenpoSubQuery_shiiresaki($criteria['kigyoTenpo'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix', $option) . ') AS 抽出店舗';
                }
                break;
            default:
                //他（管理者・メーカー）はサポート無し
                throw new AspitUnexpectedException();
        }
        $sql = str_replace($search, $replace, $sql);

        $search = " AND '__fcSeikyuTenpoFilter__'";
        if ($criteria['fcSeikyuTenpo'] == 1) {
            $replace = <<<PARTS
 AND EXISTS
(SELECT * FROM [M_FC管理2023] WITH(NOLOCK)
 WHERE [M_FC管理2023].[企業CD] = :workComCode1
 AND ([M_FC管理2023].[FCｵｰﾅｰ企業CD] = [M_店舗].[企業CD] OR [M_FC管理2023].[FCｵｰﾅｰ企業CD] = [M_店舗].[FCｵｰﾅｰ企業CD])
 AND [M_FC管理2023].[請求書出力単位] = 1
)
PARTS;
            $parameterInfoList->addIntValue('workComCode1', $aspitSession->workComCode());
        } else {
            $replace = '';
        }
        $sql = str_replace($search, $replace, $sql);

        $search = "AND '__shiiresakiFilter__'";
        $replace = '';
        if ($aspitSession->workUserType() === UserType::HONBU && $criteria['shiiresakiFilter']) {
            if ($criteria['shiiresakiCode'] > 0) {
                $replace = <<<PARTS
AND EXISTS
(SELECT * FROM [M_店舗仕入先選択] WITH(NOLOCK)
 WHERE [M_店舗仕入先選択].[企業CD] = [M_店舗].[企業CD]
 AND [M_店舗仕入先選択].[店舗CD] = [M_店舗].[店舗CD]
 AND [M_店舗仕入先選択].[仕入先CD] = :shiiresakiCode
)
PARTS;
            } else {
                $replace = <<<PARTS
AND EXISTS
(SELECT * FROM [M_店舗仕入先選択] WITH(NOLOCK)
 WHERE [M_店舗仕入先選択].[企業CD] = [M_店舗].[企業CD]
 AND [M_店舗仕入先選択].[店舗CD] = [M_店舗].[店舗CD]
)
PARTS;
            }
        }
        $sql = str_replace($search, $replace, $sql);

        if ($criteria['name'] === '') {
            $sql = str_replace(' AND [M_店舗].[店舗名称] LIKE :nameLike', '', $sql);
        }

        $search = " AND '__kigyoCodeFilter__'";
        $replace = '';
        $kigyoCodeList = explode(',', $criteria['kigyoCode']);
        if ($kigyoCodeList && !in_array('0', $kigyoCodeList)) {
            $parameterList = [];
            for ($idx = 0; $idx < count($kigyoCodeList); $idx++) {
                $parameter = 'kigyoCode_' . str_pad((string)$idx, 1, '0', STR_PAD_LEFT);
                $parameterList[] = ':' . $parameter;
                $parameterInfoList->addIntValue($parameter, $kigyoCodeList[$idx]);
            }
            $replace = ' AND [M_店舗].[企業CD] IN (' . implode(',', $parameterList) . ')';
        }
        $sql = str_replace($search, $replace, $sql);

        $search = " AND '__fcKigyoCodeFilter__'";
        $replace = '';
        $kigyoCodeList = explode(',', $criteria['fcKigyoCode']);
        if ($kigyoCodeList && !in_array('0', $kigyoCodeList)) {
            $kigyoParameterList = [];
            $ownerKigyoParameterList = [];
            for ($idx = 0; $idx < count($kigyoCodeList); $idx++) {
                $kigyoParameter = 'fcKigyoCode_' . str_pad((string)$idx, 1, '0', STR_PAD_LEFT);
                $kigyoParameterList[] = ':' . $kigyoParameter;
                $parameterInfoList->addIntValue($kigyoParameter, $kigyoCodeList[$idx]);
                $ownerKigyoParameter = 'fcOwnerKigyoCode_' . str_pad((string)$idx, 1, '0', STR_PAD_LEFT);
                $ownerKigyoParameterList[] = ':' . $ownerKigyoParameter;
                $parameterInfoList->addIntValue($ownerKigyoParameter, $kigyoCodeList[$idx]);
            }
            $replace = ' AND ([M_店舗].[企業CD] IN (' . implode(',', $kigyoParameterList) . ' ) OR [M_店舗].[FCオーナー企業CD] IN (' . implode(',', $ownerKigyoParameterList) . ' ))';
        }
        $sql = str_replace($search, $replace, $sql);

        $replace = '';
        if ($criteria['gyotaiCode'] !== '') {
            $gyotaiCodeList = explode(',', $criteria['gyotaiCode']);
            if (!in_array('0', $gyotaiCodeList)) {
                $parameterList = [];
                for ($idx = 0; $idx < count($gyotaiCodeList); $idx++) {
                    $parameter = 'gyotaiCode_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                    $parameterList[] = ':' . $parameter;
                    $parameterInfoList->addIntValue($parameter, $gyotaiCodeList[$idx]);
                }
                $replace = ' AND [M_店舗].[業態CD] IN (' . implode(',', $parameterList) . ')';
            }
        }
        $sql = str_replace(" AND '__gyotaiCode__'", $replace, $sql);

        $replace = '';
        if ($criteria['chikuCode'] !== '') {
            $chikuCodeList = explode(',', $criteria['chikuCode']);
            if (!in_array('0', $chikuCodeList)) {
                $parameterList = [];
                for ($idx = 0; $idx < count($chikuCodeList); $idx++) {
                    $parameter = 'chikuCode_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                    $parameterList[] = ':' . $parameter;
                    $parameterInfoList->addIntValue($parameter, $chikuCodeList[$idx]);
                }
                $replace = ' AND [M_店舗].[地区CD] IN (' . implode(',', $parameterList) . ')';
            }
        }
        $sql = str_replace(" AND '__chikuCode__'", $replace, $sql);

        $replace = '';
        if ($criteria['hasMenuBumon']) {
            $replace = <<<PARTS
 AND EXISTS
(SELECT * FROM [M_店舗ﾒﾆｭｰ部門] WITH(NOLOCK)
 WHERE [M_店舗ﾒﾆｭｰ部門].[企業CD] = [M_店舗].[企業CD]
 AND [M_店舗ﾒﾆｭｰ部門].[店舗CD] = [M_店舗].[店舗CD]
)
PARTS;
        }
        $sql = str_replace(" AND '__hasMenuBumon__'", $replace, $sql);

        //絞込用店舗単価適用区分
        switch ($criteria['tankaKubunFilter']) {
            case 0:
                $replace = ' AND [M_店舗].[FC区分] = 0';
                break;
            case 1:
                $replace = ' AND [M_店舗].[FC区分] = 1';
                break;
            default:
                $replace = '';
                break;
        }
        $sql = str_replace(" AND '__tankaKubunFilter__'", $replace, $sql);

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
                    $this->bindSelectedTenpoValue_choai($stmt, $criteria['baseDate'], 'prefix', $criteria['shiiresakiCode'], $option);
                } else {
                    $this->bindSelectedTenpoValue_shiiresaki($stmt, $criteria['kigyoTenpo'], $criteria['baseDate'], 'prefix', $criteria['shiiresakiCode'], $criteria['eigyoshoCode'], $option);
                }
                break;
            default:
                //他（管理者・メーカー）はサポート無し
                throw new AspitUnexpectedException();
        }
        if ($aspitSession->workUserType() === UserType::HONBU && $criteria['shiiresakiFilter']) {
            if ($criteria['shiiresakiCode'] > 0) {
                $stmt->bindIntValue('shiiresakiCode', $criteria['shiiresakiCode']);
            }
        }
        $stmt->bindIntValue('codeFrom', $criteria['codeFrom']);
        $stmt->bindIntValue('codeTo', $criteria['codeTo']);
        if ($criteria['name'] !== '') {
            $nameLike = $this->formatToFuzzySearch($criteria['name']);
            $stmt->bindStrValue('nameLike', $nameLike);
        }
        $stmt->bindParameterInfoList($parameterInfoList);
        return $stmt;
    }
}
