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
 * 「仕入先」セレクトボックス・検索レイヤ用のDAOクラス。
 *
 * このクラスの修正時は以下ファイルも更新すること！！
 * ・doc\セレクトボックス・検索レイヤ共通部品の個別パラメータ\shiiresaki.md
 *
 * @category DataAccessObject
 * @version  Rev 17.7.20  No.17_034 PHP共通処理 新規作成 by 吉村、藤本
 * @version  Rev 18.7.12  企業CD、店舗CD指定が効いていなかったので修正 by 吉村
 * @version  Rev 18.12.11 $criteria要素に「hasAuthorityInsertShokuzai」を追加 by 松尾
 * @version  Rev 19.6.18  No.18_015 軽減税率対応(s-57) 店舗ユーザの場合、店舗CD＝0または未指定時はセッションの作業ユーザ店舗CDを使用するように修正 by 吉村
 * @version  Rev 19.7.4   No.18_015 軽減税率対応(s-57) 検索条件パラメータに「hasAuthorityInsertDenpyo」・「excludeKenpinTrust」を追加 by 吉村
 * @version  Rev 19.8.23  No.18_015 軽減税率対応(s-57) 検索条件パラメータに「hasShokuzaiZaiko」を追加 by 吉村
 * @version  Rev 20.9.30  No.129 入荷予定／発注実績一覧画面の数量金額一覧表示（s-1059） by 松尾
 * @version  Rev 23.10.5  No.509 未取引企業名の非表示対応について（s-1222） by 鷺山
 * @version  Rev 23.12.4  V2A9-861 トーホー様買掛システム（2次フェーズ）（s-1263） 帳合仕入先用の取得処理を追加 by 廣瀬
 */
class SelectboxShiiresakiDao extends BaseSelectboxDao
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
     * 「仕入先」リストデータ存在チェック処理。
     *
     * @param array $criteria 検索条件
     *                        [
     *                        'fcmode'                     => 'FCMode',
     *                        'tenpoKubun'                 => '抽出店舗区分',
     *                        'baseDate'                   => '閉店基点日(yyyy/MM/dd)',
     *                        'flagRefineOnlyKigyo'        => '絞り込み条件企業限定フラグ(0:店舗でも絞り込む 1:企業のみで絞り込む)',
     *                        'hasAuthorityInsertShokuzai' => '0:絞り込み無し 1:企業が食材登録権限を有している仕入先のみに絞り込む',
     *                        'hasAuthorityInsertDenpyo'   => '0:絞り込み無し 1:店舗が伝票登録権限を有している仕入先のみに絞り込む',
     *                        'excludeKenpinTrust'         => '0:絞り込み無し 1:「自動検品区分＝1:委任」の仕入先を除外する（※flagRefineOnlyKigyo＝1の場合無効）',
     *                        'hasShokuzaiZaiko'           => '0:絞り込み無し 1:[M_食材在庫情報_卸]あり仕入先に絞り込む）',
     *                        'showNotTraded'              => '未取引表示フラグ（0:未取引の場合表示しない、1:未取引でも表示する）',
     *                        'isChoai'                    => '0 or 1（帳合先用モジュールからの呼出の場合1）',
     *                        'isSelectboxChoai'           => '0 or 1（帳合先セレクトボックスを生成する場合1）',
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
     * 「仕入先」セレクトボックス用リストデータ取得処理。
     *
     * @param array $criteria 検索条件
     *                        [
     *                        'fcmode'                     => 'FCMode',
     *                        'tenpoKubun'                 => '抽出店舗区分',
     *                        'baseDate'                   => '閉店基点日(yyyy/MM/dd)',
     *                        'flagRefineOnlyKigyo'        => '絞り込み条件企業限定フラグ(0:店舗でも絞り込む 1:企業のみで絞り込む)',
     *                        'hasAuthorityInsertShokuzai' => '0:絞り込み無し 1:企業が食材登録権限を有している仕入先のみに絞り込む',
     *                        'hasAuthorityInsertDenpyo'   => '0:絞り込み無し 1:店舗が伝票登録権限を有している仕入先のみに絞り込む',
     *                        'excludeKenpinTrust'         => '0:絞り込み無し 1:「自動検品区分＝1:委任」の仕入先を除外する（※flagRefineOnlyKigyo＝1の場合無効）',
     *                        'hasShokuzaiZaiko'           => '0:絞り込み無し 1:[M_食材在庫情報_卸]あり仕入先に絞り込む）',
     *                        'showNotTraded'              => '未取引表示フラグ（0:未取引の場合表示しない、1:未取引でも表示する）',
     *                        'kigyoCode'                  => '企業CD',
     *                        'tenpoCode'                  => '店舗CD',
     *                        'isChoai'                    => '0 or 1（帳合先用モジュールからの呼出の場合1）',
     *                        'isSelectboxChoai'           => '0 or 1（帳合先セレクトボックスを生成する場合1）',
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
                'pkey' => $row['仕入先CD'],
                'code' => $row['仕入先CD'],
                'name' => $row['仕入先略称'],
            ];
            $data[] = $item;
        }
        return $data;
    }

    /**
     * 「仕入先」検索レイヤ用リストデータ取得処理。
     *
     * @param array      $criteria   検索条件
     *                               [
     *                               'fcmode'                     => 'FCMode',
     *                               'tenpoKubun'                 => '抽出店舗区分',
     *                               'baseDate'                   => '閉店基点日(yyyy/MM/dd)',
     *                               'flagRefineOnlyKigyo'        => '絞り込み条件企業限定フラグ(0:店舗でも絞り込む 1:企業のみで絞り込む)',
     *                               'hasAuthorityInsertShokuzai' => '0:絞り込み無し 1:企業が食材登録権限を有している仕入先のみに絞り込む',
     *                               'hasAuthorityInsertDenpyo'   => '0:絞り込み無し 1:店舗が伝票登録権限を有している仕入先のみに絞り込む',
     *                               'excludeKenpinTrust'         => '0:絞り込み無し 1:「自動検品区分＝1:委任」の仕入先を除外する（※flagRefineOnlyKigyo＝1の場合無効）',
     *                               'hasShokuzaiZaiko'           => '0:絞り込み無し 1:[M_食材在庫情報_卸]あり仕入先に絞り込む）',
     *                               'showNotTraded'              => '未取引表示フラグ（0:未取引の場合表示しない、1:未取引でも表示する）',
     *                               'kigyoCode'                  => '企業CD',
     *                               'tenpoCode'                  => '店舗CD',
     *                               'codeFrom'                   => '仕入先CD(From)',
     *                               'codeTo'                     => '仕入先CD(To)',
     *                               'name'                       => '仕入先名称',
     *                               'isChoai'                    => '0 or 1（帳合先用モジュールからの呼出の場合1）',
     *                               'isSelectboxChoai'           => '0 or 1（帳合先セレクトボックスを生成する場合1）',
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
                'pkey' => $row['仕入先CD'],
                'code' => $row['仕入先CD'],
                'name' => $row['仕入先略称'],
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
     *                        'fcmode'                     => 'FCMode',
     *                        'tenpoKubun'                 => '抽出店舗区分',
     *                        'baseDate'                   => '閉店基点日(yyyy/MM/dd)',
     *                        'flagRefineOnlyKigyo'        => '絞り込み条件企業限定フラグ(0:店舗でも絞り込む 1:企業のみで絞り込む)',
     *                        'hasAuthorityInsertShokuzai' => '0:絞り込み無し 1:企業が食材登録権限を有している仕入先のみに絞り込む',
     *                        'hasAuthorityInsertDenpyo'   => '0:絞り込み無し 1:店舗が伝票登録権限を有している仕入先のみに絞り込む',
     *                        'excludeKenpinTrust'         => '0:絞り込み無し 1:「自動検品区分＝1:委任」の仕入先を除外する（※flagRefineOnlyKigyo＝1の場合無効）',
     *                        'hasShokuzaiZaiko'           => '0:絞り込み無し 1:[M_食材在庫情報_卸]あり仕入先に絞り込む）',
     *                        'showNotTraded'              => '未取引表示フラグ（0:未取引の場合表示しない、1:未取引でも表示する）',
     *                        'checkTrueFcKubun'           => '0 or 1（真FC区分を条件に含めるかどうか。0:条件に含めない、1:条件に含める）',
     *                        'kigyoCode'                  => '企業CD',
     *                        'tenpoCode'                  => '店舗CD',
     *                        'codeFrom'                   => '仕入先CD(From)',
     *                        'codeTo'                     => '仕入先CD(To)',
     *                        'name'                       => '仕入先名称',
     *                        'isChoai'                    => '0 or 1（帳合先用モジュールからの呼出の場合1）',
     *                        'isSelectboxChoai'           => '0 or 1（帳合先セレクトボックスを生成する場合1）',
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
            'tenpoKubun'                 => TenpoKubun::ALL,
            'baseDate'                   => '',
            'codeFrom'                   => 0,
            'codeTo'                     => 99999999,
            'name'                       => '',
            'kigyoCode'                  => 0,
            'tenpoCode'                  => 0,
            'flagRefineOnlyKigyo'        => False,
            'hasAuthorityInsertShokuzai' => False,
            'hasAuthorityInsertDenpyo'   => False,
            'excludeKenpinTrust'         => False,
            'hasShokuzaiZaiko'           => False,
            'showNotTraded'              => False,
            'checkTrueFcKubun'           => 1,
            'isChoai'                    => 0,
            'isSelectboxChoai'           => 0,
        ];
        $option = [
            'checkTrueFcKubun' => $criteria['checkTrueFcKubun'],
        ];

        //利用可否確認
        $aspitSession = $this->getAspitSession();
        switch ($aspitSession->workUserType()) {
            case UserType::SVR:
            case UserType::HONBU:
                //OK（Rev 18.3.28に実装）
                break;
            case UserType::TENPO:
                //OK（Rev 18.3.28に実装）
                if (!($criteria['tenpoCode'])) {
                    $criteria['tenpoCode'] = $aspitSession->workBrcCode();
                }
                break;
            case UserType::SHIIRE:
                //帳合仕入先モジュールまたはメーカー仕入先の帳合先セレクトのみサポート
                if ($criteria['isChoai'] || $criteria['isSelectboxChoai']) {
                    break;
                }
            default:
                //他（管理者・仕入先・メーカー）はサポート無し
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
        //・絞り込み条件企業限定フラグ(0:店舗でも絞り込む 1:企業のみで絞り込む)
        $criteria['flagRefineOnlyKigyo'] = ($criteria['flagRefineOnlyKigyo'] === "1");
        //・0:絞り込み無し 1:企業が食材登録権限を有している仕入先のみに絞り込む
        $criteria['hasAuthorityInsertShokuzai'] = ($criteria['hasAuthorityInsertShokuzai'] === "1");
        //・0:絞り込み無し 1:店舗が伝票登録権限を有している仕入先のみに絞り込む
        $criteria['hasAuthorityInsertDenpyo'] = ($criteria['hasAuthorityInsertDenpyo'] === "1");
        //・0:絞り込み無し 1:「自動検品区分＝1:委任」の仕入先を除外する
        $criteria['excludeKenpinTrust'] = ($criteria['excludeKenpinTrust'] === "1");
        //・未取引表示フラグ（0:未取引の場合表示しない、1:未取引でも表示する）
        $criteria['showNotTraded'] = ($criteria['showNotTraded'] === "1");

        //SQL構築
        if ($aspitSession->workUserType() === UserType::SHIIRE) {
            $sql = <<<SQL
SELECT DISTINCT
 [M_仕入先].[仕入先CD]
,[M_仕入先].[仕入先略称]
FROM [M_仕入先] WITH(NOLOCK)
SQL;
            if ($criteria['isChoai']) {
                $sql .= <<<PARTS
 INNER JOIN [M_ﾄｰﾎｰ取引帳合先店舗関連]
ON [M_仕入先].[仕入先CD] = [M_ﾄｰﾎｰ取引帳合先店舗関連].[メーカー仕入先CD]
WHERE [M_ﾄｰﾎｰ取引帳合先店舗関連].[企業CD] = :kigyoCode
  AND [M_ﾄｰﾎｰ取引帳合先店舗関連].[店舗CD] = :tenpoCode
  AND [M_ﾄｰﾎｰ取引帳合先店舗関連].[帳合仕入先CD] = :shiiresakiCode
ORDER BY [M_仕入先].[仕入先CD]
PARTS;
            } else {
                $sql .= <<<PARTS
 INNER JOIN [M_ﾄｰﾎｰ取引帳合先店舗関連]
ON [M_仕入先].[仕入先CD] = [M_ﾄｰﾎｰ取引帳合先店舗関連].[帳合仕入先CD]
WHERE [M_ﾄｰﾎｰ取引帳合先店舗関連].[企業CD] = :kigyoCode
  AND [M_ﾄｰﾎｰ取引帳合先店舗関連].[店舗CD] = :tenpoCode
  AND [M_ﾄｰﾎｰ取引帳合先店舗関連].[メーカー仕入先CD] = :shiiresakiCode
ORDER BY [M_仕入先].[仕入先CD]
PARTS;
            }
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $criteria['kigyoCode']);
            $stmt->bindIntValue('tenpoCode', $criteria['tenpoCode']);
            $stmt->bindIntValue('shiiresakiCode', $aspitSession->workComCode());
        } else {
            $sql = <<<SQL
    SELECT DISTINCT
    M_企業仕入先.[仕入先CD]
    ,M_企業仕入先.[仕入先略称]
    FROM M_企業仕入先 WITH(NOLOCK)
    WHERE [M_企業仕入先].[仕入先CD] BETWEEN :codeFrom AND :codeTo
    SQL;

            if ($criteria['kigyoCode'] > 0) {
                $sql .= ' AND [M_企業仕入先].[企業CD] = :kigyoCode';
            }
            if ($criteria['flagRefineOnlyKigyo']) {
                if ($criteria['isChoai']) {
                    $selectedKigyoSubQuery = $this->getSelectedKigyoSubQuery_choai($criteria['tenpoKubun'], $criteria['baseDate'], 'prefix');
                } else {
                    $selectedKigyoSubQuery = $this->getSelectedKigyoSubQuery($criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix', $option);
                }
                $sql .= " AND EXISTS "
                    . "   (SELECT * FROM ($selectedKigyoSubQuery) AS 抽出企業"
                    . "    WHERE 抽出企業.企業CD = [M_企業仕入先].[企業CD] "
                    . "   ) ";
                if (!$criteria['showNotTraded']) {
                $sql .= " AND EXISTS "
                    . "   ( SELECT * FROM [M_店舗仕入先選択] WITH(NOLOCK) "
                    . "      WHERE [M_店舗仕入先選択].[企業CD]   = [M_企業仕入先].[企業CD] "
                    . "        AND [M_店舗仕入先選択].[仕入先CD] = [M_企業仕入先].[仕入先CD] "
                    . "        AND [M_店舗仕入先選択].[取引終了日] >= :baseDate "
                    . " ) ";
                }
            } else {
                if ($criteria['isChoai']) {
                    $selectedTenpoSubQuery = $this->getSelectedTenpoSubQuery_choai($criteria['tenpoKubun'], $criteria['baseDate'], 'prefix');
                } else {
                    $selectedTenpoSubQuery = $this->getSelectedTenpoSubQuery($criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix', $option);
                }
                $sql .= " AND EXISTS "
                    . "   ( SELECT * FROM [M_店舗仕入先選択] WITH(NOLOCK) "
                    . "      WHERE [M_店舗仕入先選択].[企業CD]   = [M_企業仕入先].[企業CD] "
                    . "        AND [M_店舗仕入先選択].[仕入先CD] = [M_企業仕入先].[仕入先CD] "
                    . "        AND EXISTS "
                    . "           (SELECT * FROM ($selectedTenpoSubQuery) AS 抽出店舗"
                    . "             WHERE 抽出店舗.企業CD = [M_店舗仕入先選択].[企業CD] "
                    . "               AND 抽出店舗.店舗CD = [M_店舗仕入先選択].[店舗CD] "
                    . "           ) ";
                if ($criteria['tenpoCode'] > 0) {
                    $sql .= ' AND [M_店舗仕入先選択].[店舗CD] = :tenpoCode';
                }
                if ($criteria['excludeKenpinTrust']) {
                    //「自動検品区分＝1:委任」の仕入先を除外する
                    $sql .= ' AND [M_店舗仕入先選択].[自動検品区分] <> 1 ';
                }
                if (!$criteria['showNotTraded']) {
                    $sql .= ' AND [M_店舗仕入先選択].[取引終了日] >= :baseDate ';
                }
                $sql .= " ) ";
            }
            if ($criteria['hasAuthorityInsertShokuzai']) {
                //企業が食材登録権限を有している仕入先のみに絞り込む
                $sql .= " AND NOT EXISTS ( "
                    . "      ( SELECT * FROM [M_食材登録ﾙｰﾙ] WITH(NOLOCK) "
                    . "         WHERE [M_食材登録ﾙｰﾙ].[企業CD]   = [M_企業仕入先].[企業CD] "
                    . "           AND [M_食材登録ﾙｰﾙ].[仕入先CD] = [M_企業仕入先].[仕入先CD] "
                    . "           AND [M_食材登録ﾙｰﾙ].[新規登録権限区分] = 2 "
                    . "      ) "
                    . "      UNION ALL "
                    . "      ( SELECT * FROM [M_食材登録ﾙｰﾙ] WITH(NOLOCK) "
                    . "         WHERE [M_食材登録ﾙｰﾙ].[企業CD]   = [M_企業仕入先].[企業CD] "
                    . "           AND [M_食材登録ﾙｰﾙ].[仕入先CD] = 0 "
                    . "           AND [M_食材登録ﾙｰﾙ].[新規登録権限区分] = 2 "
                    . "           AND NOT EXISTS "
                    . "           ( SELECT * FROM [M_食材登録ﾙｰﾙ] AS 特定ﾙｰﾙ WITH(NOLOCK) "
                    . "              WHERE 特定ﾙｰﾙ.[企業CD]   = [M_企業仕入先].[企業CD] "
                    . "                AND 特定ﾙｰﾙ.[仕入先CD] = [M_企業仕入先].[仕入先CD] "
                    . "           ) "
                    . "      ) "
                    . " )";
            }
            if ($criteria['hasAuthorityInsertDenpyo']) {
                if ($aspitSession->workUserType() === UserType::TENPO) {
                    //店舗ユーザが新規伝票登録可
                    $sql .= ' AND [M_企業仕入先].[新規伝票登録制御区分] = 0';
                } else {
                    //本部ユーザが新規伝票登録可
                    $sql .= ' AND [M_企業仕入先].[新規伝票登録制御区分] IN (0, 1)';
                }
            }

            if ($criteria['hasShokuzaiZaiko']) {
                //[M_食材在庫情報_卸]あり仕入先に絞り込む
                $sql .= <<<PARTS
 AND EXISTS
(SELECT * FROM [M_食材在庫情報_卸] WITH(NOLOCK)
 WHERE [M_食材在庫情報_卸].[業者CD] = [M_企業仕入先].[仕入先CD]
 AND [M_食材在庫情報_卸].[企業CD] = [M_企業仕入先].[企業CD]
)
PARTS;
            }

            if ($criteria['name'] !== '') {
                $sql .= ' AND [M_企業仕入先].[仕入先略称] LIKE :nameLike';
            }

            if ($criteria['isChoai']) {
                //[M_ﾄｰﾎｰ取引帳合先店舗関連]あり仕入先に絞り込む
                $sql .= <<<PARTS
 AND EXISTS
(SELECT * FROM [M_ﾄｰﾎｰ取引帳合先店舗関連] WITH(NOLOCK)
 WHERE [M_ﾄｰﾎｰ取引帳合先店舗関連].[帳合仕入先CD] = :choaiShiiresakiCode
 AND [M_ﾄｰﾎｰ取引帳合先店舗関連].[企業CD] = [M_企業仕入先].[企業CD]
 AND [M_ﾄｰﾎｰ取引帳合先店舗関連].[メーカー仕入先CD] = [M_企業仕入先].[仕入先CD]
)
PARTS;
            }

            $sql .= " ORDER BY ";
            $sql .= "  M_企業仕入先.[仕入先CD]  ";
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            if ($criteria['isChoai']) {
                $workComCode = $aspitSession->workComCode();
                if ($criteria['flagRefineOnlyKigyo']) {
                    $this->bindSelectedKigyoValue_choai($stmt, $criteria['baseDate'], 'prefix', $workComCode);
                } else {
                    $this->bindSelectedTenpoValue_choai($stmt, $criteria['baseDate'], 'prefix', $workComCode);
                }
                $stmt->bindIntValue('choaiShiiresakiCode', $workComCode);
                if (!$criteria['showNotTraded']) {
                    $stmt->bindStrValue('baseDate', $criteria['baseDate']);
                }
            } else {
                if ($criteria['flagRefineOnlyKigyo']) {
                    $this->bindSelectedKigyoValue($stmt, $criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix');
                } else {
                    $this->bindSelectedTenpoValue($stmt, $criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix');
                }
                if (!$criteria['showNotTraded']) {
                    $stmt->bindStrValue('baseDate', $criteria['baseDate']);
                }
            }
            $stmt->bindIntValue('codeFrom', $criteria['codeFrom']);
            $stmt->bindIntValue('codeTo', $criteria['codeTo']);
            if ($criteria['kigyoCode'] > 0) {
                $stmt->bindIntValue('kigyoCode', $criteria['kigyoCode']);
            }
            if (!$criteria['flagRefineOnlyKigyo']) {
                if ($criteria['tenpoCode'] > 0) {
                    $stmt->bindIntValue('tenpoCode', $criteria['tenpoCode']);
                }
            }
            if ($criteria['name'] !== '') {
                $nameLike = $this->formatToFuzzySearch($criteria['name']);
                $stmt->bindStrValue('nameLike', $nameLike);
            }
        }
        return $stmt;
    }
}
