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
 * 「営業所」セレクトボックス・検索レイヤ用のDAOクラス。
 *
 * このクラスの修正時は以下ファイルも更新すること！！
 * ・doc\セレクトボックス・検索レイヤ共通部品の個別パラメータ\eigyosho.md
 *
 * @category DataAccessObject
 * @version  Rev 18.11.13 No.18_044 食材別出荷入力の機能追加(s-858) 新規作成 by 川村
 * @version  Rev 19.6.3   No.18_044 食材別出荷入力の機能追加(s-858) オプション「kigyoTenpoMode」を追加 by 吉村
 * @version  Rev 19.6.26  No.18_044 食材別出荷入力の機能追加(s-858) オプション「appendZeroValue」、「zeroValueText」を追加 by 吉村
 * @version  Rev 23.4.28  V2A9-488 トーホー様買掛システム（1次フェーズ）（s-1190） 「append9999All」を追加 by 吉村
 * @version  Rev 23.12.4  V2A9-861 トーホー様買掛システム（2次フェーズ）（s-1263） 「shiiresakiCode」を追加 by 廣瀬
 * @version  Rev 24.11.6  V2A9-1056 売掛照合と買掛照合のPHP化対応（s-1333） 『KIGYO_SELECTION_KIGYO_SHIIRESAKIを追加』 by 吉村
 */
class SelectboxEigyoshoDao extends BaseSelectboxDao
{
    /**
     * 「全ての営業所」用の値
     */
    public const ALL_EIGYOSHO = "9999";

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
     * 「営業所」リストデータ存在チェック処理。
     *
     * 'appendZeroValue'＝1の場合は、'kigyoTenpoMode'＞0でないと常にtrueとなることに注意。
     *
     * @param array $criteria 検索条件
     *                        企業本部・店舗・SVRユーザログオン時：未サポート
     *                        仕入先ユーザログオン時：
     *                        [
     *                        'kigyoTenpo'      => '企業店舗選択',
     *                        'tenpoKubun'      => '抽出店舗区分',
     *                        'baseDate'        => '閉店基点日(yyyy/MM/dd)',
     *                        'maintenanceOnly' => 0 or 1（メンテナンス企業限定フラグ・企業店舗選択＝1の場合のみ有効）
     *                        'appendZeroValue' => 0 or 1（値「0」の追加可否）
     *                        'zeroValueText'   => '値「0」の指定テキスト。既定値は「営業所未設定」。appendZeroValue＝1の場合のみ有効'
     *                        'append9999All'   => '0 or 1（:条件を満たすユーザの場合、「9999:全ての営業所」を追加する。条件を満たさないユーザならば無効）'
     *                        'kigyoTenpoMode'  => 0 or 1 or 2 （企業店舗選択モード・1:企業店舗選択で指定のマスタで企業が必須、2:企業店舗選択で指定のマスタで企業店舗が必須）
     *                        'shiiresakiCode'  => '仕入先CD（未指定の場合、ログイン仕入先CDで置き換える）'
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
     * 「営業所」セレクトボックス用リストデータ取得処理。
     *
     * @param array $criteria 検索条件
     *                        企業本部・店舗・SVRユーザログオン時：未サポート
     *                        仕入先ユーザログオン時：
     *                        [
     *                        'kigyoTenpo'      => '企業店舗選択',
     *                        'tenpoKubun'      => '抽出店舗区分',
     *                        'baseDate'        => '閉店基点日(yyyy/MM/dd)',
     *                        'maintenanceOnly' => 0 or 1（メンテナンス企業限定フラグ・企業店舗選択＝1の場合のみ有効）
     *                        'appendZeroValue' => 0 or 1（値「0」の追加可否）
     *                        'zeroValueText'   => '値「0」の指定テキスト。既定値は「営業所未設定」。appendZeroValue＝1の場合のみ有効'
     *                        'append9999All'   => '0 or 1（:条件を満たすユーザの場合、「9999:全ての営業所」を追加する。条件を満たさないユーザならば無効）'
     *                        'kigyoTenpoMode'  => 0 or 1 or 2 （企業店舗選択モード・1:企業店舗選択で指定のマスタで企業が必須、2:企業店舗選択で指定のマスタで企業店舗が必須）
     *                        'shiiresakiCode'  => '仕入先CD（未指定の場合、ログイン仕入先CDで置き換える）'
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
                'pkey' => str_pad($row['仕入先CD'], 8, '0', STR_PAD_LEFT) . str_pad($row['営業所CD'], 3, '0', STR_PAD_LEFT),
                'code' => $row['営業所CD'],
                'name' => $row['営業所名称'],
            ];
            $data[] = $item;
        }
        return $data;
    }

    /**
     * 「営業所」検索レイヤ用リストデータ取得処理。
     *
     * @param array      $criteria   検索条件
     *                               企業本部・店舗・SVRユーザログオン時：未サポート
     *                               仕入先ユーザログオン時：
     *                               [
     *                               'kigyoTenpo'      => '企業店舗選択',
     *                               'tenpoKubun'      => '抽出店舗区分',
     *                               'baseDate'        => '閉店基点日(yyyy/MM/dd)',
     *                               'maintenanceOnly' => 0 or 1（メンテナンス企業限定フラグ・企業店舗選択＝1の場合のみ有効）
     *                               'appendZeroValue' => 0 or 1（値「0」の追加可否）
     *                               'zeroValueText'   => '値「0」の指定テキスト。既定値は「営業所未設定」。appendZeroValue＝1の場合のみ有効'
     *                               'append9999All'   => '0 or 1（:条件を満たすユーザの場合、「9999:全ての営業所」を追加する。条件を満たさないユーザならば無効）'
     *                               'kigyoTenpoMode'  => 0 or 1 or 2 （企業店舗選択モード・1:企業店舗選択で指定のマスタで企業が必須、2:企業店舗選択で指定のマスタで企業店舗が必須）
     *                               'codeFrom'        => '営業所CD(From)',
     *                               'codeTo'          => '営業所CD(To)',
     *                               'name'            => '営業所名称',
     *                               'shiiresakiCode'  => '仕入先CD（未指定の場合、ログイン仕入先CDで置き換える）'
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
                'pkey' => str_pad($row['仕入先CD'], 8, '0', STR_PAD_LEFT) . str_pad($row['営業所CD'], 3, '0', STR_PAD_LEFT),
                'code' => $row['営業所CD'],
                'name' => $row['営業所名称'],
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
     *                        企業本部・店舗・SVRユーザログオン時：未サポート
     *                        仕入先ユーザログオン時：
     *                        [
     *                        'kigyoTenpo'      => '企業店舗選択',
     *                        'tenpoKubun'      => '抽出店舗区分',
     *                        'baseDate'        => '閉店基点日(yyyy/MM/dd)',
     *                        'maintenanceOnly' => 0 or 1（メンテナンス企業限定フラグ・企業店舗選択＝1の場合のみ有効）
     *                        'appendZeroValue' => 0 or 1（値「0」の追加可否）
     *                        'zeroValueText'   => '値「0」の指定テキスト。既定値は「営業所未設定」。appendZeroValue＝1の場合のみ有効'
     *                        'append9999All'   => '0 or 1（:条件を満たすユーザの場合、「9999:全ての営業所」を追加する。条件を満たさないユーザならば無効）'
     *                        'kigyoTenpoMode'  => 0 or 1 or 2 （企業店舗選択モード・1:企業店舗選択で指定のマスタで企業が必須、2:企業店舗選択で指定のマスタで企業店舗が必須）
     *                        'codeFrom'        => '営業所CD(From)',
     *                        'codeTo'          => '営業所CD(To)',
     *                        'name'            => '営業所名称',
     *                        'shiiresakiCode'  => '仕入先CD（未指定の場合、ログイン仕入先CDで置き換える）'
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
            'appendZeroValue' => 0,
            'zeroValueText'   => '営業所未設定',
            'append9999All'   => 0,
            'kigyoTenpoMode'  => 0,
            'codeFrom'        => 0,
            'codeTo'          => 9999,
            'name'            => '',
            'kigyoCode'       => 0,
            'shiiresakiCode'  => 0,
        ];

        //利用可否確認
        $aspitSession = $this->getAspitSession();
        switch ($aspitSession->workUserType()) {
            case UserType::HONBU:
            case UserType::TENPO:
            case UserType::SVR:
                //企業本部・店舗・SVRはサポート無し
                throw new AspitUnexpectedException();
            case UserType::SHIIRE:
                //OK
                break;
            default:
                //他（管理者・メーカー）はサポート無し
                throw new AspitUnexpectedException();
        }

        //仕入先CD未指定時はログイン仕入先CDで置き換える
        if (!$criteria['shiiresakiCode']) {
            $criteria['shiiresakiCode'] = $aspitSession->workComCode();
        }

        //条件の詳細確認
        //・コード（From・To）
        $criteria['codeFrom'] = ctype_digit($criteria['codeFrom']) ? (int)$criteria['codeFrom'] : 0;
        $criteria['codeTo'] = ctype_digit($criteria['codeTo']) ? (int)$criteria['codeTo'] : 999;
        //・append9999Allは「（ログオン営業所CD = 0 かつ [M_仕入先].[営業所無しユーザ全営業所操作フラグ] = 1）
        //  または [M_企業仕入先].[ﾄｰﾎｰ発注グループ利用フラグ] = 1 の企業仕入先が存在する」の場合のみ有効
        if ($criteria['append9999All']) {
            $tmpAppend9999All = FALSE;
            if ($aspitSession->workBrcCode() === '0') {
                $sql = 'SELECT * FROM [M_仕入先] WITH(NOLOCK) WHERE [仕入先CD] = :shiiresakiCode AND [営業所無しユーザ全営業所操作フラグ] = 1';
                $stmt = $this->prepare($sql);
                $stmt->bindIntValue('shiiresakiCode', $criteria['shiiresakiCode']);
                if ($stmt->selectExistData()) {
                    //OK
                    $tmpAppend9999All = TRUE;
                }
            }
            if (!$tmpAppend9999All) {
                $sql = 'SELECT * FROM [M_企業仕入先] WITH(NOLOCK) WHERE [仕入先CD] = :shiiresakiCode AND [ﾄｰﾎｰ発注グループ利用フラグ] = 1';
                $stmt = $this->prepare($sql);
                $stmt->bindIntValue('shiiresakiCode', $criteria['shiiresakiCode']);
                if ($stmt->selectExistData()) {
                    //OK
                    $tmpAppend9999All = TRUE;
                }
            }
            if (!$tmpAppend9999All) {
                $criteria['append9999All'] = 0;
            }
        }

        //SQL構築
        $sql = <<<SQL
SELECT
 [仕入先CD]
,[営業所CD]
,[営業所名称]
,[営業所略称]
 FROM [M_仕入先営業所] WITH(NOLOCK)
 WHERE [営業所CD] BETWEEN :codeFrom AND :codeTo
 AND [営業所名称] LIKE :nameLike
 AND [仕入先CD] = :shiiresakiCode_0
 AND '企業店舗選択条件'
 ORDER BY [営業所CD]
SQL;
        if ($criteria['append9999All']) {
            if ($criteria['appendZeroValue']) {
                $replace = <<<REPLACE
FROM
(SELECT :shiiresakiCode_1 AS [仕入先CD],9999 AS [営業所CD],'全ての営業所' AS [営業所名称],'全ての営業所' AS [営業所略称]
 UNION ALL
 SELECT :shiiresakiCode_2 AS [仕入先CD],0 AS [営業所CD],:zeroValueText01 AS [営業所名称],:zeroValueText02 AS [営業所略称]
 UNION ALL
 SELECT [仕入先CD],[営業所CD],[営業所名称],[営業所略称] FROM [M_仕入先営業所] WITH(NOLOCK)
) AS [M_仕入先営業所]
REPLACE;
            } else {
                $replace = <<<REPLACE
FROM
(SELECT :shiiresakiCode_1 AS [仕入先CD],9999 AS [営業所CD],'全ての営業所' AS [営業所名称],'全ての営業所' AS [営業所略称]
 UNION ALL
 SELECT [仕入先CD],[営業所CD],[営業所名称],[営業所略称] FROM [M_仕入先営業所] WITH(NOLOCK)
) AS [M_仕入先営業所]
REPLACE;
            }
            $sql = str_replace('FROM [M_仕入先営業所] WITH(NOLOCK)', $replace, $sql);
            $replace = 'ORDER BY CASE WHEN [営業所CD] = 9999 THEN -1 ELSE [営業所CD] END';
            $sql = str_replace('ORDER BY [営業所CD]', $replace, $sql);
        } else {
            if ($criteria['appendZeroValue']) {
                $replace = <<<REPLACE
FROM
(SELECT :shiiresakiCode_2 AS [仕入先CD],0 AS [営業所CD],:zeroValueText01 AS [営業所名称],:zeroValueText02 AS [営業所略称]
 UNION ALL
 SELECT [仕入先CD],[営業所CD],[営業所名称],[営業所略称] FROM [M_仕入先営業所] WITH(NOLOCK)
) AS [M_仕入先営業所]
REPLACE;
                $sql = str_replace('FROM [M_仕入先営業所] WITH(NOLOCK)', $replace, $sql);
            }
        }


        if ($criteria['name'] === '') {
            $sql = str_replace(' AND [営業所名称] LIKE :nameLike', '', $sql);
        }

        //'企業店舗選択条件'の指定
        $search = " AND '企業店舗選択条件'";
        $replace = '';
        $useBaseDate = false;
        if ($criteria['kigyoTenpoMode'] > 0) {
            switch ($criteria['kigyoTenpo']) {
                case KigyoTenpoSelection::KIGYO_SELECTION:
                    //・[M_企業選択]を参照＝＞営業所の絞り込みは無いので無効
                    break;
                case KigyoTenpoSelection::KIGYO_SHIIRESAKI:
                    //・[M_企業仕入先]を参照＝＞営業所の絞り込みは無いので無効
                    break;
                case KigyoTenpoSelection::SHIIRE_EIGYOSHO:
                    //・[M_仕入先営業所設定]を参照＝＞営業所の絞り込みは無いので無効
                    //（※マスタには営業所CDがあるが、使用しない設定）
                    break;
                case KigyoTenpoSelection::TENPO_SHIIRE_SELECTION:
                    //・[M_店舗仕入先選択]を参照＝＞営業所の絞り込みは無いので無効
                    break;
                case KigyoTenpoSelection::TENPO_SHIIRE_SELECTION_SHIIRE_EIGYOSHO:
                    //・[M_店舗仕入先選択]と[M_仕入先営業所設定]を参照
                    $replace .= " AND EXISTS ";
                    $replace .= "(SELECT * FROM [M_店舗仕入先選択] WITH(NOLOCK)";
                    $replace .= " LEFT JOIN [M_仕入先営業所設定] WITH(NOLOCK)";
                    $replace .= " ON [M_仕入先営業所設定].[企業CD] = [M_店舗仕入先選択].[企業CD]";
                    $replace .= " AND [M_仕入先営業所設定].[仕入先CD] = [M_店舗仕入先選択].[仕入先CD]";
                    $replace .= " AND [M_仕入先営業所設定].[店舗CD] = [M_店舗仕入先選択].[店舗CD]";
                    if ($criteria['kigyoTenpoMode'] >= 2) {
                        $replace .= " LEFT JOIN [M_店舗] WITH(NOLOCK)";
                        $replace .= " ON [M_店舗].[企業CD] = [M_店舗仕入先選択].[企業CD]";
                        $replace .= " AND [M_店舗].[店舗CD] = [M_店舗仕入先選択].[店舗CD]";
                    }
                    $replace .= " WHERE [M_店舗仕入先選択].[仕入先CD] = [M_仕入先営業所].[仕入先CD]";
                    $replace .= " AND [M_店舗仕入先選択].[店舗CD] > 0";
                    $replace .= " AND ISNULL([M_仕入先営業所設定].[営業所CD], 0) = [M_仕入先営業所].[営業所CD]";
                    if ($criteria['kigyoTenpoMode'] >= 2) {
                        $replace .= " AND '店舗選択条件'";
                    }
                    $replace .= ")";
                    break;
                case KigyoTenpoSelection::TENPO_SHIIRE_SELECTION_SHIIRE_EIGYOSHO_WITH_KIGYO_SHIIRESAKI:
                    //・[M_店舗仕入先選択]と[M_仕入先営業所設定]を参照([M_企業仕入先]必須)
                    $replace .= " AND EXISTS ";
                    $replace .= "(SELECT * FROM [M_店舗仕入先選択] WITH(NOLOCK)";
                    $replace .= " INNER JOIN [M_企業仕入先] WITH(NOLOCK)";
                    $replace .= " ON [M_企業仕入先].[企業CD] = [M_店舗仕入先選択].[企業CD]";
                    $replace .= " AND [M_企業仕入先].[仕入先CD] = [M_店舗仕入先選択].[仕入先CD]";
                    $replace .= " LEFT JOIN [M_仕入先営業所設定] WITH(NOLOCK)";
                    $replace .= " ON [M_仕入先営業所設定].[企業CD] = [M_店舗仕入先選択].[企業CD]";
                    $replace .= " AND [M_仕入先営業所設定].[仕入先CD] = [M_店舗仕入先選択].[仕入先CD]";
                    $replace .= " AND [M_仕入先営業所設定].[店舗CD] = [M_店舗仕入先選択].[店舗CD]";
                    if ($criteria['kigyoTenpoMode'] >= 2) {
                        $replace .= " LEFT JOIN [M_店舗] WITH(NOLOCK)";
                        $replace .= " ON [M_店舗].[企業CD] = [M_店舗仕入先選択].[企業CD]";
                        $replace .= " AND [M_店舗].[店舗CD] = [M_店舗仕入先選択].[店舗CD]";
                    }
                    $replace .= " WHERE [M_店舗仕入先選択].[仕入先CD] = [M_仕入先営業所].[仕入先CD]";
                    $replace .= " AND [M_店舗仕入先選択].[店舗CD] > 0";
                    $replace .= " AND ISNULL([M_仕入先営業所設定].[営業所CD], 0) = [M_仕入先営業所].[営業所CD]";
                    if ($criteria['kigyoTenpoMode'] >= 2) {
                        $replace .= " AND '店舗選択条件'";
                    }
                    $replace .= ")";
                    break;
                case KigyoTenpoSelection::KIGYO_SELECTION_KIGYO_SHIIRESAKI:
                    //・[M_企業選択]と[M_企業仕入先]を参照＝＞営業所の絞り込みは無いので無効
                    break;
            }
            if ($replace) {
                if ($criteria['kigyoTenpoMode'] >= 2) {
                    $tenpoParts = "";
                    switch ($criteria['tenpoKubun']) {
                        case TenpoKubun::TENPO:
                            $tenpoParts .= " AND [M_店舗].[店舗区分] = 0";
                            break;
                        case TenpoKubun::TENPO_HONBU:
                            $tenpoParts .= " AND [M_店舗].[店舗区分] IN (0, 1)";
                            break;
                        case TenpoKubun::TENPO_HAISOU:
                            $tenpoParts .= " AND [M_店舗].[店舗区分] IN (0, 2)";
                            break;
                        case TenpoKubun::HONBU_HAISOU:
                            $tenpoParts .= " AND [M_店舗].[店舗区分] IN (1, 2)";
                            break;
                        case TenpoKubun::HAISOU:
                            $tenpoParts .= " AND [M_店舗].[店舗区分] = 2";
                            break;
                    }
                    if ($criteria['baseDate']) {
                        $tenpoParts .= " AND NOT EXISTS";
                        $tenpoParts .= "(SELECT * FROM [M_店舗詳細] WITH(NOLOCK)";
                        $tenpoParts .= " LEFT JOIN [M_企業修正] WITH(NOLOCK)";
                        $tenpoParts .= " ON [M_企業修正].[企業CD] = [M_店舗詳細].[企業CD]";
                        $tenpoParts .= " WHERE [M_店舗詳細].[企業CD] = [M_店舗].[企業CD]";
                        $tenpoParts .= " AND [M_店舗詳細].[店舗CD] = [M_店舗].[店舗CD]";
                        $tenpoParts .= " AND CASE WHEN [M_店舗詳細].[aspitデータ終了日付] < '9999/99/99'";
                        $tenpoParts .= "     THEN CONVERT(VARCHAR, DATEADD(MONTH, [M_企業修正].[終了店舗表示期間], [M_店舗詳細].[aspitデータ終了日付]), 111)";
                        $tenpoParts .= "     ELSE '9999/99/99'";
                        $tenpoParts .= "     END < CONVERT(VARCHAR, :baseDate, 111)";
                        $tenpoParts .= ")";
                        $useBaseDate = true;
                    }
                    $replace = str_replace(" AND '店舗選択条件'", $tenpoParts, $replace);
                }
            }
        }
        $sql = str_replace($search, $replace, $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        if ($criteria['appendZeroValue']) {
            $stmt->bindStrValue('zeroValueText01', $criteria['zeroValueText']);
            $stmt->bindStrValue('zeroValueText02', $criteria['zeroValueText']);
        }
        $stmt->bindIntValue('codeFrom', $criteria['codeFrom']);
        $stmt->bindIntValue('codeTo', $criteria['codeTo']);
        if ($criteria['name'] !== '') {
            $nameLike = $this->formatToFuzzySearch($criteria['name']);
            $stmt->bindStrValue('nameLike', $nameLike);
        }
        $stmt->bindIntValue('shiiresakiCode_0', $criteria['shiiresakiCode']);
        if ($criteria['append9999All']) {
            $stmt->bindIntValue('shiiresakiCode_1', $criteria['shiiresakiCode']);
        }
        if ($criteria['appendZeroValue']) {
            $stmt->bindIntValue('shiiresakiCode_2', $criteria['shiiresakiCode']);
        }
        if ($useBaseDate) {
            $stmt->bindStrValue('baseDate', $criteria['baseDate']);
        }

        return $stmt;
    }
}
