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
 * 「企業」セレクトボックス・検索レイヤ用のDAOクラス。
 *
 * このクラスの修正時は以下ファイルも更新すること！！
 * ・doc\セレクトボックス・検索レイヤ共通部品の個別パラメータ\kigyo.md
 *
 * @category DataAccessObject
 * @version  Rev 17.7.20  No.17_034 PHP共通処理 新規作成 by 吉村
 * @version  Rev 18.7.10  No.18_030 【ウオクニ様対応含】検収記録表機能追加(s-846) 仕入先ログオンに対応 by 吉村
 * @version  Rev 19.2.1   No.18_041  食材マスタ関連機能改修(s-715,s-756,s-798,s-797,s-802,s-847,s-859,s-873) 検索条件に「hasAuthorityInsertShokuzai」を追加 by 吉村
 * @version  Rev 19.6.21  No.18_044 食材別出荷入力の機能追加(s-858) 検索条件に「eigyoshoCode」を追加 by 吉村
 * @version  Rev 19.8.20  No.18_044 食材別出荷入力の機能追加(s-858) 検索条件に「excludeSoftMerit」を追加 by 吉村
 * @version  Rev 20.9.30  No.129 入荷予定／発注実績一覧画面の数量金額一覧表示（s-1059） by 松尾
 * @version  Rev 23.4.28  V2A9-488 トーホー様買掛システム（1次フェーズ）（s-1190） 「eigyoshoCode」に「9999:全ての営業所」を追加 by 吉村
 * @version  Rev 23.6.26  V2A9-72 FC請求の適格請求書対応（s-1017） 「excludeSelf」「includeOwner」を追加 by 吉村
 * @version  Rev 23.10.18 V2A9-98 食の安心情報サービス リニューアル(s-1162) 検索条件に「useSafety」を追加 by 村山
 * @version  Rev 23.12.4  V2A9-861 トーホー様買掛システム（2次フェーズ）（s-1263） 検索条件に「isChoai」「excludeUnavailable」を追加 by 廣瀬
 * @version  Rev 24.7.8  V2A9-984 店舗価格マスタの機能追加（s-1291） 検索条件に「fcOwner」「tankaKubunFilter」を追加。 by 中間
 * @version  Rev 25.5.30  V2A9-1036 「ASPIT」売上管理システム　データ出力用API公開の件（s-1325） by 高柳
 * @version  Rev 25.5.30  V2A9-415 得意先特別条件設定を利用したリベート管理機能開発（s-1179） 新規作成 by 山下
 */
class SelectboxKigyoDao extends BaseSelectboxDao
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
     * 「企業」リストデータ存在チェック処理。
     *
     * @param array $criteria 検索条件
     *                        企業本部・店舗・SVRユーザログオン時：
     *                        [
     *                        'fcmode'     =>'FCMode',
     *                        'tenpoKubun' =>'抽出店舗区分',
     *                        'baseDate'   =>'閉店基点日(yyyy/MM/dd)',
     *                        'checkTrueFcKubun' => 0 or 1（真FC区分を条件に含めるかどうか。0:条件に含めない、1:条件に含める）,
     *                        'excludeSelf'      => 0 or 1（自分自身を除外するかどうか。0:除外しない、1:除外する）,
     *                        'includeOwner'     => 0 or 1（FCザー時のみ有効・[FCｵｰﾅｰ企業CD]を含めるかどうか。0:含めない、1:含める）,
     *                        'fcOwner'          => '0 or 1（M_店舗.FCｵｰﾅｰ企業CD に一致する企業の取得・※本部でのみ有効・このオプションの指定時、他のオプションが無効）',
     *                        'tankaKubunFilter' => '絞込用店舗単価適用区分（0:店舗単価適用しない店舗のみ、1:店舗単価適用する店舗のみ、9:全て(※規定値) ※fcOwnerオプション指定時のみ有効）',
     *                        ]
     *                        仕入先ユーザログオン時：
     *                        [
     *                        'kigyoTenpo'                 =>'企業店舗選択',
     *                        'tenpoKubun'                 =>'抽出店舗区分',
     *                        'baseDate'                   =>'閉店基点日(yyyy/MM/dd)',
     *                        'maintenanceOnly'            => 0 or 1（メンテナンス企業限定フラグ・企業店舗選択＝1の場合のみ有効）
     *                        'hasAuthorityInsertShokuzai' =>'0:絞り込み無し 1:仕入先が食材登録権限を有している企業のみに絞り込む',
     *                        'eigyoshoCode'               =>'指定営業所CD（※通常は指定しないこと。'':デフォルト（ログオン情報依存)、0:営業所未設定、9999:全ての営業所）',
     *                        'excludeSoftMerit'           =>'0:絞り込み無し 1:「[M_発注ｺﾝﾄﾛｰﾙ].[ｿﾌﾒﾘ使用ﾌﾗｸﾞ] = 0」の企業のみにする（※ソフメリ企業の除外）',
     *                        'useSafety'                  =>'0:絞り込み無し 1:「[M_企業修正].[食の安心情報ｻｰﾋﾞｽ使用区分] = 1(使用する)」の企業のみ抽出',
     *                        'isChoai'                    =>'0 or 1（帳合先用モジュールからの呼出の場合1）',
     *                        'excludeUnavailable'         =>'0 or 1（参照不可店舗を省く場合1）',
     *                        'requireTohoRebateModule'    =>'0 or 1（得意先特別条件モジュールを使う企業に絞り込む場合1）',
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
     * 「企業」セレクトボックス用リストデータ取得処理。
     *
     * @param array $criteria 検索条件
     *                        企業本部・店舗・SVRユーザログオン時：
     *                        [
     *                        'fcmode'     =>'FCMode',
     *                        'tenpoKubun' =>'抽出店舗区分',
     *                        'baseDate'   =>'閉店基点日(yyyy/MM/dd)',
     *                        'checkTrueFcKubun' => 0 or 1（真FC区分を条件に含めるかどうか。0:条件に含めない、1:条件に含める）,
     *                        'excludeSelf'      => 0 or 1（自分自身を除外するかどうか。0:除外しない、1:除外する）,
     *                        'includeOwner'     => 0 or 1（FCザー時のみ有効・[FCｵｰﾅｰ企業CD]を含めるかどうか。0:含めない、1:含める）,
     *                        'fcOwner'          => '0 or 1（M_店舗.FCｵｰﾅｰ企業CD に一致する企業の取得・※本部でのみ有効・このオプションの指定時、他のオプションが無効）',
     *                        'tankaKubunFilter' => '絞込用店舗単価適用区分（0:店舗単価適用しない店舗のみ、1:店舗単価適用する店舗のみ、9:全て(※規定値) ※fcOwnerオプション指定時のみ有効）',
     *                        ]
     *                        仕入先ユーザログオン時：
     *                        [
     *                        'kigyoTenpo'                 =>'企業店舗選択',
     *                        'tenpoKubun'                 =>'抽出店舗区分',
     *                        'baseDate'                   =>'閉店基点日(yyyy/MM/dd)',
     *                        'maintenanceOnly'            => 0 or 1（メンテナンス企業限定フラグ・企業店舗選択＝1の場合のみ有効）
     *                        'hasAuthorityInsertShokuzai' =>'0:絞り込み無し 1:仕入先が食材登録権限を有している企業のみに絞り込む',
     *                        'eigyoshoCode'               =>'指定営業所CD（※通常は指定しないこと。'':デフォルト（ログオン情報依存)、0:営業所未設定、9999:全ての営業所）',
     *                        'excludeSoftMerit'           =>'0:絞り込み無し 1:「[M_発注ｺﾝﾄﾛｰﾙ].[ｿﾌﾒﾘ使用ﾌﾗｸﾞ] = 0」の企業のみにする（※ソフメリ企業の除外）',
     *                        'useSafety'                  =>'0:絞り込み無し 1:「[M_企業修正].[食の安心情報ｻｰﾋﾞｽ使用区分] = 1(使用する)」の企業のみ抽出',
     *                        'isChoai'                    =>'0 or 1（帳合先用モジュールからの呼出の場合1）',
     *                        'excludeUnavailable'         =>'0 or 1（参照不可店舗を省く場合1）',
     *                        'requireTohoRebateModule'    =>'0 or 1（得意先特別条件モジュールを使う企業に絞り込む場合1）',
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
                'pkey' => $row['企業CD'],
                'code' => $row['企業CD'],
                'name' => $row['企業略称'],
            ];
            if ($criteria['fcmode'] == FcMode::FC_SER) {
                if ($item['code'] === $this->getAspitSession()->workComCode()) {
                    $item['name'] = '自企業';
                }
            }
            $data[] = $item;
        }
        return $data;
    }

    /**
     * 「企業」検索レイヤ用リストデータ取得処理。
     *
     * @param array      $criteria   検索条件
     *                               企業本部・店舗・SVRユーザログオン時：
     *                               [
     *                               'fcmode'     =>'FCMode',
     *                               'tenpoKubun' =>'抽出店舗区分',
     *                               'baseDate'   =>'閉店基点日(yyyy/MM/dd)',
     *                               'codeFrom'   =>'企業CD(From)',
     *                               'codeTo'     =>'企業CD(To)',
     *                               'name'       =>'企業名称',
     *                               'checkTrueFcKubun' => 0 or 1（真FC区分を条件に含めるかどうか。0:条件に含めない、1:条件に含める）,
     *                               'excludeSelf'      => 0 or 1（自分自身を除外するかどうか。0:除外しない、1:除外する）,
     *                               'includeOwner'     => 0 or 1（FCザー時のみ有効・[FCｵｰﾅｰ企業CD]を含めるかどうか。0:含めない、1:含める）,
     *                               'fcOwner'          => '0 or 1（M_店舗.FCｵｰﾅｰ企業CD に一致する企業の取得・※本部でのみ有効・このオプションの指定時、他のオプションが無効）',
     *                               'tankaKubunFilter' => '絞込用店舗単価適用区分（0:店舗単価適用しない店舗のみ、1:店舗単価適用する店舗のみ、9:全て(※規定値) ※fcOwnerオプション指定時のみ有効）',
     *                               ]
     *                               仕入先ユーザログオン時：
     *                               [
     *                               'kigyoTenpo'                 =>'企業店舗選択',
     *                               'tenpoKubun'                 =>'抽出店舗区分',
     *                               'baseDate'                   =>'閉店基点日(yyyy/MM/dd)',
     *                               'codeFrom'                   =>'企業CD(From)',
     *                               'codeTo'                     =>'企業CD(To)',
     *                               'name'                       =>'企業名称',
     *                               'maintenanceOnly'            => 0 or 1（メンテナンス企業限定フラグ・企業店舗選択＝1の場合のみ有効）
     *                               'hasAuthorityInsertShokuzai' =>'0:絞り込み無し 1:仕入先が食材登録権限を有している企業のみに絞り込む',
     *                               'eigyoshoCode'               =>'指定営業所CD（※通常は指定しないこと。'':デフォルト（ログオン情報依存)、0:営業所未設定、9999:全ての営業所）',
     *                               'excludeSoftMerit'           =>'0:絞り込み無し 1:「[M_発注ｺﾝﾄﾛｰﾙ].[ｿﾌﾒﾘ使用ﾌﾗｸﾞ] = 0」の企業のみにする（※ソフメリ企業の除外）',
     *                               'useSafety'                  =>'0:絞り込み無し 1:「[M_企業修正].[食の安心情報ｻｰﾋﾞｽ使用区分] = 1(使用する)」の企業のみ抽出',
     *                               'isChoai'                    =>'0 or 1（帳合先用モジュールからの呼出の場合1）',
     *                               'excludeUnavailable'         =>'0 or 1（参照不可店舗を省く場合1）',
     *                               'requireTohoRebateModule'    =>'0 or 1（得意先特別条件モジュールを使う企業に絞り込む場合1）',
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
                'pkey' => $row['企業CD'],
                'code' => $row['企業CD'],
                'name' => $row['企業略称'],
            ];
            if ($criteria['fcmode'] == FcMode::FC_SER) {
                if ($item['code'] === $this->getAspitSession()->workComCode()) {
                    $item['name'] = '自企業';
                }
            }
            $data[] = $item;
        }
        $pagingData->data = $data;
        return $pagingData;
    }

    /**
     * プリペアドステートメントの作成処理。
     *
     * 既存の条件のうち、以下はRev 18.7.10では保留。
     * ・データ絞込区分
     *
     * @param array $criteria 検索条件
     *                        企業本部・店舗・SVRユーザログオン時：
     *                        [
     *                        'fcmode'           =>'FCMode',
     *                        'tenpoKubun'       =>'抽出店舗区分',
     *                        'baseDate'         =>'閉店基点日(yyyy/MM/dd)',
     *                        'codeFrom'         =>'企業CD(From)',
     *                        'codeTo'           =>'企業CD(To)',
     *                        'name'             =>'企業名称',
     *                        'checkTrueFcKubun' => 0 or 1（真FC区分を条件に含めるかどうか。0:条件に含めない、1:条件に含める）,
     *                        'excludeSelf'      => 0 or 1（自分自身を除外するかどうか。0:除外しない、1:除外する）,
     *                        'includeOwner'     => 0 or 1（FCザー時のみ有効・[FCｵｰﾅｰ企業CD]を含めるかどうか。0:含めない、1:含める）,
     *                        'fcOwner'          => '0 or 1（M_店舗.FCｵｰﾅｰ企業CD に一致する企業の取得・※本部でのみ有効・このオプションの指定時、他のオプションが無効）',
     *                        'tankaKubunFilter' => '絞込用店舗単価適用区分（0:店舗単価適用しない店舗のみ、1:店舗単価適用する店舗のみ、9:全て(※規定値) ※fcOwnerオプション指定時のみ有効）',
     *                        ]
     *                        仕入先ユーザログオン時：
     *                        [
     *                        'kigyoTenpo'                 =>'企業店舗選択',
     *                        'tenpoKubun'                 =>'抽出店舗区分',
     *                        'baseDate'                   =>'閉店基点日(yyyy/MM/dd)',
     *                        'codeFrom'                   =>'企業CD(From)',
     *                        'codeTo'                     =>'企業CD(To)',
     *                        'name'                       =>'企業名称',
     *                        'maintenanceOnly'            => 0 or 1（メンテナンス企業限定フラグ・企業店舗選択＝1の場合のみ有効）
     *                        'hasAuthorityInsertShokuzai' =>'0:絞り込み無し 1:仕入先が食材登録権限を有している企業のみに絞り込む',
     *                        'eigyoshoCode'               =>'指定営業所CD（※通常は指定しないこと。'':デフォルト（ログオン情報依存)、0:営業所未設定、9999:全ての営業所）',
     *                        'excludeSoftMerit'           =>'0:絞り込み無し 1:「[M_発注ｺﾝﾄﾛｰﾙ].[ｿﾌﾒﾘ使用ﾌﾗｸﾞ] = 0」の企業のみにする（※ソフメリ企業の除外）',
     *                        'useSafety'                  =>'0:絞り込み無し 1:「[M_企業修正].[食の安心情報ｻｰﾋﾞｽ使用区分] = 1(使用する)」の企業のみ抽出',
     *                        'isChoai'                    =>'0 or 1（帳合先用モジュールからの呼出の場合1）',
     *                        'excludeUnavailable'         =>'0 or 1（参照不可店舗を省く場合1）',
     *                        'requireTohoRebateModule'    =>'0 or 1（得意先特別条件モジュールを使う企業に絞り込む場合1）',
     *                        ]
     *                        管理者ユーザログオン時
     *                        [
     *                        'codeFrom'                   =>'企業CD(From)',
     *                        'codeTo'                     =>'企業CD(To)',
     *                        'name'                       =>'企業名称',
     *                        'uriageModuleFilter'         =>'0 or 1 (売上モジュール利用企業で絞り込みの場合1)',
     *                        ]
     * @return AspitStatement プリペアドステートメントクラスのオブジェクト。
     * @throws AspitUnexpectedException 未サポートの呼び出しが実行された場合
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function createStatement(array $criteria): AspitStatement
    {
        //条件のデフォルト値をマージ
        $criteria += [
            'fcmode'                     => FcMode::NORMAL,
            'kigyoTenpo'                 => KigyoTenpoSelection::KIGYO_SELECTION,
            'tenpoKubun'                 => TenpoKubun::ALL,
            'baseDate'                   => '',
            'codeFrom'                   => 0,
            'codeTo'                     => 99999999,
            'name'                       => '',
            'checkTrueFcKubun'           => 1,
            'excludeSelf'                => 0,
            'maintenanceOnly'            => 0,
            'hasAuthorityInsertShokuzai' => 0,
            'eigyoshoCode'               => '',
            'excludeSoftMerit'           => 0,
            'includeOwner'               => 0,
            'useSafety'                  => 0,
            'isChoai'                    => 0,
            'excludeUnavailable'         => 0,
            'fcOwner'                    => 0,
            'tankaKubunFilter'           => 9,
            'uriageModuleFilter'         => 0,
            'requireTohoRebateModule'    => 0,
        ];
        $option = [
            'checkTrueFcKubun'   => $criteria['checkTrueFcKubun'],
            'includeOwner'       => $criteria['includeOwner'],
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
            case UserType::ASPIT:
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
                //他（メーカー）はサポート無し
                throw new AspitUnexpectedException();
        }

        //条件の詳細確認
        //・コード（From・To）
        $criteria['codeFrom'] = ctype_digit($criteria['codeFrom']) ? (int)$criteria['codeFrom'] : 0;
        $criteria['codeTo'] = ctype_digit($criteria['codeTo']) ? (int)$criteria['codeTo'] : 99999999;
        //・0:絞り込み無し 1:仕入先が食材登録権限を有している企業のみに絞り込む
        $criteria['hasAuthorityInsertShokuzai'] = ($criteria['hasAuthorityInsertShokuzai'] === "1" && $aspitSession->workUserType() === UserType::SHIIRE);

        if ($criteria['fcOwner'] === '1') {
            //FCオーナー企業の抽出時は「抽出企業」の部分が邪魔なので別のSQLをベースにする
            return $this->createStatement_fcOwner($criteria);
        }

        if ($aspitSession->workUserType() === UserType::ASPIT) {
            //管理者の場合、別のSQLベース
            return $this->createStatement_administrator($criteria);
        }

        //SQL構築
        $sql = <<<SQL
SELECT
 [M_企業].[企業CD]
,[M_企業].[企業略称]
,[M_企業].[企業名称]
 FROM [M_企業] WITH(NOLOCK)
 INNER JOIN
 (SELECT 0 AS 企業CD, '' AS 企業名称, '' AS 企業略称, 0 AS ソート用企業) AS 抽出企業
 ON 抽出企業.[企業CD] = [M_企業].[企業CD]
 WHERE [M_企業].[企業CD] BETWEEN :codeFrom AND :codeTo
 AND ([M_企業].[企業名称] LIKE :nameLike_01 OR [M_企業].[企業略称] LIKE :nameLike_02)
 AND '__excludeSelf__'
 AND '__hasAuthorityInsertShokuzai__'
 AND '__excludeSoftMerit__'
 AND '__useSafety__'
 AND '__tohoRebateFilter__'
 ORDER BY
 抽出企業.[ソート用企業]
SQL;
        $search = "(SELECT 0 AS 企業CD, '' AS 企業名称, '' AS 企業略称, 0 AS ソート用企業) AS 抽出企業";
        switch ($aspitSession->workUserType()) {
            case UserType::HONBU:
            case UserType::TENPO:
            case UserType::SVR:
                $replace = '(' . $this->getSelectedKigyoSubQuery_kigyo($criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix', $option) . ') AS 抽出企業';
                break;
            case UserType::SHIIRE:
                if ($criteria['isChoai']) {
                    $replace = '(' . $this->getSelectedKigyoSubQuery_choai($criteria['tenpoKubun'], $criteria['baseDate'], 'prefix', $option) . ') AS 抽出企業';
                } else {
                    $replace = '(' . $this->getSelectedKigyoSubQuery_shiiresaki($criteria['kigyoTenpo'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix', $option) . ') AS 抽出企業';
                }
                break;
            default:
                //他（管理者・メーカー）はサポート無し
                throw new AspitUnexpectedException();
        }
        $sql = str_replace($search, $replace, $sql);
        if ($criteria['name'] === '') {
            $sql = str_replace(' AND ([M_企業].[企業名称] LIKE :nameLike_01 OR [M_企業].[企業略称] LIKE :nameLike_02)', '', $sql);
        }
        $search = " AND '__excludeSelf__'";
        if ($criteria['excludeSelf']) {
            $replace = ' AND [M_企業].[企業CD] <> :kigyoCode_1';
        } else {
            $replace = '';
        }
        $sql = str_replace($search, $replace, $sql);

        $search = " AND '__hasAuthorityInsertShokuzai__'";
        if ($criteria['hasAuthorityInsertShokuzai']) {
            $replace = <<<PARTS
 AND NOT EXISTS
 (SELECT * FROM [M_食材登録ﾙｰﾙ] WITH(NOLOCK)
  WHERE [M_食材登録ﾙｰﾙ].[企業CD] = [M_企業].[企業CD]
    AND [M_食材登録ﾙｰﾙ].[仕入先CD] = :shiiresakiCode_1
    AND [M_食材登録ﾙｰﾙ].[新規登録権限区分] = 1
 )
 AND NOT EXISTS
 (SELECT * FROM [M_食材登録ﾙｰﾙ] WITH(NOLOCK)
  WHERE [M_食材登録ﾙｰﾙ].[企業CD] = [M_企業].[企業CD]
    AND [M_食材登録ﾙｰﾙ].[仕入先CD] = 0
    AND [M_食材登録ﾙｰﾙ].[新規登録権限区分] = 1
    AND NOT EXISTS
        (SELECT * FROM [M_食材登録ﾙｰﾙ] WITH(NOLOCK)
         WHERE [M_食材登録ﾙｰﾙ].[企業CD] = [M_企業].[企業CD]
           AND [M_食材登録ﾙｰﾙ].[仕入先CD] = :shiiresakiCode_2
        )
 )
PARTS;
        } else {
            $replace = '';
        }
        $sql = str_replace($search, $replace, $sql);

        $search = " AND '__excludeSoftMerit__'";
        if ($criteria['excludeSoftMerit']) {
            $replace = <<<PARTS
 AND EXISTS
 (SELECT * FROM [M_発注ｺﾝﾄﾛｰﾙ] WITH(NOLOCK)
  WHERE [M_発注ｺﾝﾄﾛｰﾙ].[企業CD] = [M_企業].[企業CD]
    AND [M_発注ｺﾝﾄﾛｰﾙ].[ｿﾌﾒﾘ使用ﾌﾗｸﾞ] = 0
 )
PARTS;
        } else {
            $replace = '';
        }
        $sql = str_replace($search, $replace, $sql);

        $search = " AND '__useSafety__'";
        if ($aspitSession->workUserType() === UserType::SHIIRE && $criteria['useSafety'] === '1') {
            $replace = <<<PARTS
 AND EXISTS
 (SELECT * FROM [M_企業修正] WITH(NOLOCK)
  WHERE [M_企業修正].[企業CD] = [M_企業].[企業CD]
    AND [M_企業修正].[食の安心情報ｻｰﾋﾞｽ使用区分] = 1
 )
PARTS;
        } else {
            $replace = '';
        }
        $sql = str_replace($search, $replace, $sql);

        $search = " AND '__tohoRebateFilter__'";
        if ($criteria["requireTohoRebateModule"] === "1") {
            //得意先特別条件の[M_ﾒﾆｭｰ管理].[ﾒﾆｭｰ番号]＝880
            $replace = <<<PARTS
  AND EXISTS (
      SELECT * FROM [M_ユーザ] WITH(NOLOCK)
      WHERE [M_ユーザ].[企業CD] = [M_企業].[企業CD]
      AND [M_ユーザ].[利用者区分] IN (3, 4)
      AND EXISTS
        (SELECT * FROM [M_ﾒﾆｭｰ管理] WITH(NOLOCK)
         WHERE [M_ﾒﾆｭｰ管理].[企業CD] = [M_ユーザ].[企業CD]
         AND [M_ﾒﾆｭｰ管理].[ﾕｰｻﾞID] = [M_ユーザ].[ﾕｰｻﾞID]
         AND [M_ﾒﾆｭｰ管理].[ﾒﾆｭｰ番号] = 880
        )
      )
PARTS;
        } else {
            $replace = "";
        }
        $sql = str_replace($search, $replace, $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        switch ($aspitSession->workUserType()) {
            case UserType::HONBU:
            case UserType::TENPO:
            case UserType::SVR:
                $this->bindSelectedKigyoValue($stmt, $criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix', $option);
                break;
            case UserType::SHIIRE:
                if ($criteria['isChoai']) {
                    $this->bindSelectedKigyoValue_choai($stmt, $criteria['baseDate'], 'prefix', $criteria['shiiresakiCode'], $option);
                } else {
                    $this->bindSelectedKigyoValue_shiiresaki($stmt, $criteria['kigyoTenpo'], $criteria['baseDate'], 'prefix', $criteria['shiiresakiCode'], $criteria['eigyoshoCode'], $option);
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
            $stmt->bindStrValue('nameLike_01', $nameLike);
            $stmt->bindStrValue('nameLike_02', $nameLike);
        }
        if ($criteria['excludeSelf']) {
            $stmt->bindIntValue('kigyoCode_1', $aspitSession->workComCode());
        }
        if ($criteria['hasAuthorityInsertShokuzai']) {
            $stmt->bindIntValue('shiiresakiCode_1', $aspitSession->workComCode());
            $stmt->bindIntValue('shiiresakiCode_2', $aspitSession->workComCode());
        }
        return $stmt;
    }

    /**
     * プリペアドステートメントの作成処理（FCオーナー企業の抽出時）。
     *
     * FCオーナー企業の抽出時は、企業本部のみサポート。また、関係あるオプション以外は無効。
     *
     * @param array $criteria 検索条件
     *                        [
     *                        'tenpoKubun'       =>'抽出店舗区分',
     *                        'baseDate'         =>'閉店基点日(yyyy/MM/dd)',
     *                        'codeFrom'         =>'企業CD(From)',
     *                        'codeTo'           =>'企業CD(To)',
     *                        'name'             =>'企業名称',
     *                        ]
     * @return AspitStatement プリペアドステートメントクラスのオブジェクト。
     * @throws AspitUnexpectedException 未サポートの呼び出しが実行された場合
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function createStatement_fcOwner(array $criteria): AspitStatement
    {
        //利用可否確認
        $aspitSession = $this->getAspitSession();
        if ($aspitSession->workUserType() !== UserType::HONBU) {
            throw new AspitUnexpectedException();
        }

        //SQL構築
        $sql = <<<SQL
SELECT
 [M_企業].[企業CD]
,[M_企業].[企業略称]
,[M_企業].[企業名称]
 FROM [M_企業] WITH(NOLOCK)
 WHERE [M_企業].[企業CD] BETWEEN :codeFrom AND :codeTo
 AND ([M_企業].[企業名称] LIKE :nameLike_01 OR [M_企業].[企業略称] LIKE :nameLike_02)
 AND EXISTS
 (SELECT * FROM [M_店舗] WITH (NOLOCK)
  WHERE [M_店舗].[企業CD] = :kigyoCode_2
    AND [M_店舗].[FCｵｰﾅｰ企業CD] > 0
    AND [M_企業].[企業CD] = [M_店舗].[FCｵｰﾅｰ企業CD]
    AND '__tankaKubunFilter__'
    AND '__tenpoKubun__'
    AND '__baseDate__'
 )
SQL;
        if ($criteria['name'] === '') {
            $sql = str_replace(' AND ([M_企業].[企業名称] LIKE :nameLike_01 OR [M_企業].[企業略称] LIKE :nameLike_02)', '', $sql);
        }

        // 店舗単価適用区分
        $search = " AND '__tankaKubunFilter__'";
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
        $sql = str_replace($search, $replace, $sql);

        // 抽出店舗区分
        $search = " AND '__tenpoKubun__'";
        switch ($criteria['tenpoKubun']) {
            case TenpoKubun::TENPO:
                $replace = " AND [M_店舗].[店舗区分] = 0";
                break;
            case TenpoKubun::TENPO_HONBU:
                $replace = " AND [M_店舗].[店舗区分] IN (0, 1)";
                break;
            case TenpoKubun::TENPO_HAISOU:
                $replace = " AND [M_店舗].[店舗区分] IN (0, 2)";
                break;
            case TenpoKubun::HONBU_HAISOU:
                $replace = " AND [M_店舗].[店舗区分] IN (1, 2)";
                break;
            case TenpoKubun::HAISOU:
                $replace = " AND [M_店舗].[店舗区分] = 2";
                break;
            default:
                $replace = '';
        }
        $sql = str_replace($search, $replace, $sql);

        // 閉店基点日(yyyy/MM/dd)
        $search = " AND '__baseDate__'";
        if ($criteria['baseDate'] !== '') {
            $replace = <<<PARTS
 AND NOT EXISTS
 (SELECT * FROM [M_店舗詳細] WITH(NOLOCK)
  LEFT JOIN [M_企業修正] WITH(NOLOCK)
   ON [M_企業修正].[企業CD] = [M_店舗詳細].[企業CD]
  WHERE [M_店舗詳細].[企業CD] = [M_店舗].[企業CD]
   AND [M_店舗詳細].[店舗CD] = [M_店舗].[店舗CD]
   AND CASE WHEN [M_店舗詳細].[aspitデータ終了日付] < '9999/99/99'
       THEN CONVERT(VARCHAR, DATEADD(MONTH, [M_企業修正].[終了店舗表示期間], [M_店舗詳細].[aspitデータ終了日付]), 111)
       ELSE '9999/99/99'
       END < CONVERT(VARCHAR, :baseDate, 111)
 )
PARTS;
        } else {
            $replace = '';
        }
        $sql = str_replace($search, $replace, $sql);

        // プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('codeFrom', $criteria['codeFrom']);
        $stmt->bindIntValue('codeTo', $criteria['codeTo']);
        if ($criteria['name'] !== '') {
            $nameLike = $this->formatToFuzzySearch($criteria['name']);
            $stmt->bindStrValue('nameLike_01', $nameLike);
            $stmt->bindStrValue('nameLike_02', $nameLike);
        }
        $stmt->bindIntValue('kigyoCode_2', $aspitSession->workComCode());

        if ($criteria['baseDate'] !== '') {
            $stmt->bindStrValue('baseDate', $criteria['baseDate']);
        }

        return $stmt;
    }

    /**
     * プリペアドステートメントの作成処理（管理者で企業の抽出時）。
     *
     *
     * @param array $criteria 検索条件
     *                        [
     *                        'codeFrom'            =>'企業CD(From)',
     *                        'codeTo'              =>'企業CD(To)',
     *                        'name'                =>'企業名称',
     *                        'uriageModuleFilter'  =>'売上モジュール利用企業で絞りこみ',
     *                        ]
     * @return AspitStatement プリペアドステートメントクラスのオブジェクト。
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function createStatement_administrator(array $criteria): AspitStatement
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [M_企業].[企業CD]
,[M_企業].[企業略称]
,[M_企業].[企業名称]
 FROM [M_企業] WITH(NOLOCK)
 WHERE [M_企業].[企業CD] BETWEEN :codeFrom AND :codeTo
 AND ([M_企業].[企業名称] LIKE :nameLike_01 OR [M_企業].[企業略称] LIKE :nameLike_02)
 AND '__uriageModuleFilter__'
SQL;
        if ($criteria['name'] === '') {
            $sql = str_replace(' AND ([M_企業].[企業名称] LIKE :nameLike_01 OR [M_企業].[企業略称] LIKE :nameLike_02)', '', $sql);
        }
        // 売上モジュール
        $search = " AND '__uriageModuleFilter__'";
        if ($criteria['uriageModuleFilter'] == '1') {
            $replace = <<<PARTS
  AND EXISTS (
      SELECT *
      FROM [M_ﾕｰｻﾞ] WITH(NOLOCK)
      INNER JOIN [M_ﾒﾆｭｰ管理] WITH(NOLOCK)
      ON [M_ﾒﾆｭｰ管理].[企業CD] = [M_ﾕｰｻﾞ].[企業CD]
      AND [M_ﾒﾆｭｰ管理].[ﾕｰｻﾞID] = [M_ﾕｰｻﾞ].[ﾕｰｻﾞID]
      AND EXISTS (
          SELECT *
          FROM [M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ] WITH(NOLOCK)
          WHERE [ｼｽﾃﾑID] = 1
          AND [M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ].[ﾒﾆｭｰ番号] = [M_ﾒﾆｭｰ管理].[ﾒﾆｭｰ番号]
      )
      WHERE [M_ﾕｰｻﾞ].[利用者区分] IN (3,4)
      AND [M_ﾕｰｻﾞ].[企業CD] = [M_企業].[企業CD]
  )
PARTS;
        } else {
            $replace = '';
        }
        $sql = str_replace($search, $replace, $sql);
        $sql .= ' ORDER BY [M_企業].[企業CD]';

        // プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('codeFrom', $criteria['codeFrom']);
        $stmt->bindIntValue('codeTo', $criteria['codeTo']);
        if ($criteria['name'] !== '') {
            $nameLike = $this->formatToFuzzySearch($criteria['name']);
            $stmt->bindStrValue('nameLike_01', $nameLike);
            $stmt->bindStrValue('nameLike_02', $nameLike);
        }

        return $stmt;
    }
}
