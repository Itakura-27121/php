<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Api\Dao;

//インポート
use App\Common\Dao\AspitStatement;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitUnexpectedException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;

/**
 * 「メニュー部門」セレクトボックス・検索レイヤ用のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 23.9.26 V2A9-98 食の安心情報サービス リニューアル 新規作成 by 村山
 */
class SelectboxMenuBumonDao extends BaseSelectboxDao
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
     * 「メニュー部門」リストデータ存在チェック処理。
     *
     * @param array $criteria 検索条件
     *                        [
     *                        'tenpoCode'                  => '店舗CD',
     *                        'displayUnit'                => '表示単位',
     *                        'getsudoFrom'                => '月度開始日',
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
     * 「メニュー部門」セレクトボックス用リストデータ取得処理。
     *
     * @param array $criteria 検索条件
     *                        [
     *                        'tenpoCode'                  => '店舗CD',
     *                        'displayUnit'                => '表示単位',
     *                        'getsudoFrom'                => '月度開始日',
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
                'code' => $row['ﾒﾆｭｰ部門CD'],
                'name' => $row['ﾒﾆｭｰ部門名称'],
            ];
            $data[] = $item;
        }
        return $data;
    }

    /**
     * 「メニュー部門」検索レイヤ用リストデータ取得処理。
     *
     * @param array      $criteria   検索条件
     *                               [
     *                               'tenpoCode'                  => '店舗CD',
     *                               'displayUnit'                => '表示単位',
     *                               'getsudoFrom'                => '月度開始日',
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
                'code' => $row['ﾒﾆｭｰ部門CD'],
                'name' => $row['ﾒﾆｭｰ部門名称'],
            ];
            $data[] = $item;
        }
        $pagingData->data = $data;
        return $pagingData;
    }

    /**
     * プリペアドステートメントの作成処理。
     *
     * @param array      $criteria   検索条件
     *                               [
     *                               'tenpoCode'                  => '店舗CD',
     *                               'displayUnit'                => '表示単位',
     *                               'getsudoFrom'                => '月度開始日',
     *                               ]
     * @return AspitStatement プリペアドステートメントクラスのオブジェクト。
     * @throws AspitUnexpectedException 未サポートの呼び出しが実行された場合
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function createStatement(array $criteria): AspitStatement
    {
        $aspitSession = $this->getAspitSession();

        //条件のデフォルト値をマージ
        $criteria += [
            'kigyoCode'     => $aspitSession->workComCode(),
            'tenpoCode'     => $aspitSession->workBrcCode(),
        ];

        //利用可否確認
        switch ($aspitSession->workUserType()) {
            case UserType::HONBU:
                $criteria['kigyoCode'] = $aspitSession->workComCode();
                break;
            case UserType::TENPO:
                $criteria['kigyoCode'] = $aspitSession->workComCode();
                $criteria['tenpoCode'] = $aspitSession->workBrcCode();
                break;
            default:
                //他（管理者・仕入先・メーカー）はサポート無し
                throw new AspitUnexpectedException();
        }

            //店舗絞込が無い場合のSQL構築
            $sql_1 = <<<SQL
SELECT
    [M_ﾒﾆｭｰ部門].[ﾒﾆｭｰ部門CD]
    , [M_ﾒﾆｭｰ部門].[ﾒﾆｭｰ部門名称]
FROM
    [M_ﾒﾆｭｰ部門] WITH (NOLOCK)
WHERE
    [M_ﾒﾆｭｰ部門].[企業CD] = :kigyoCode
SQL;
            //店舗絞込がある場合のSQL構築
            $sql_2 = <<<SQL
(
    SELECT
        [M_ﾒﾆｭｰ部門].[ﾒﾆｭｰ部門CD]
        , [M_ﾒﾆｭｰ部門].[ﾒﾆｭｰ部門名称]
    FROM
        (SELECT 1 AS [企業CD], 1 AS [店舗CD], 1 AS [業態CD]) AS TMP
        INNER JOIN [M_ﾒﾆｭｰ部門] WITH (NOLOCK)
            ON TMP.[企業CD] = [M_ﾒﾆｭｰ部門].[企業CD]
            AND TMP.[業態CD] = [M_ﾒﾆｭｰ部門].[業態CD]
    WHERE
        TMP.[企業CD] = :kigyoCode_main_1
        AND [店舗CD] NOT IN (
            SELECT
                [店舗CD]
            FROM
                [M_店舗ﾒﾆｭｰ] WITH (NOLOCK)
            WHERE
                [企業CD] = :kigyoCode_main_2
            GROUP BY
                [店舗CD]
        )
        AND TMP.[店舗CD] = :tenpoCode_1
    UNION
    SELECT
        [M_店舗ﾒﾆｭｰ部門].[ﾒﾆｭｰ部門CD]
        , [M_店舗ﾒﾆｭｰ部門].[ﾒﾆｭｰ部門名称]
    FROM
        (SELECT 2 AS [企業CD], 2 AS [店舗CD], 2 AS [業態CD]) AS TMP
        INNER JOIN [M_店舗ﾒﾆｭｰ部門] WITH (NOLOCK)
            ON TMP.[企業CD] = [M_店舗ﾒﾆｭｰ部門].[企業CD]
            AND TMP.[店舗CD] = [M_店舗ﾒﾆｭｰ部門].[店舗CD]
    WHERE
        TMP.[企業CD] = :kigyoCode_main_3
        AND TMP.[店舗CD] IN (
            SELECT
                [店舗CD]
            FROM
                [M_店舗ﾒﾆｭｰ] WITH (NOLOCK)
            WHERE
                [企業CD] = :kigyoCode_main_4
            GROUP BY
                [店舗CD]
        )
        AND TMP.[店舗CD] = :tenpoCode_2
)
ORDER BY
    1, 2
SQL;

        if ($criteria['displayUnit'] === '1') {
            //プリペアドステートメント
            $stmt = $this->prepare($sql_1);
            $stmt->bindIntValue('kigyoCode', $criteria['kigyoCode']);
        } else {
            $sql_2 = str_replace("SELECT 1 AS [企業CD], 1 AS [店舗CD], 1 AS [業態CD]", $this->createSubQuery("1"), $sql_2);
            $sql_2 = str_replace("SELECT 2 AS [企業CD], 2 AS [店舗CD], 2 AS [業態CD]", $this->createSubQuery("2"), $sql_2);
            //プリペアドステートメント
            $stmt = $this->prepare($sql_2);
            $stmt->bindIntValue('kigyoCode_sub_1', $criteria['kigyoCode']);
            $stmt->bindIntValue('kigyoCode_sub_2', $criteria['kigyoCode']);
            $stmt->bindIntValue('kigyoCode_main_1', $criteria['kigyoCode']);
            $stmt->bindIntValue('kigyoCode_main_2', $criteria['kigyoCode']);
            $stmt->bindIntValue('kigyoCode_main_3', $criteria['kigyoCode']);
            $stmt->bindIntValue('kigyoCode_main_4', $criteria['kigyoCode']);
            $stmt->bindIntValue('tenpoCode_1', $criteria['tenpoCode']);
            $stmt->bindIntValue('tenpoCode_2', $criteria['tenpoCode']);
            $stmt->bindStrValue('getsudoFrom_1', $criteria['getsudoFrom']);
            $stmt->bindStrValue('getsudoFrom_2', $criteria['getsudoFrom']);
            if ($stmt->selectExistData()) {
                return $stmt;
            } else {
                //プリペアドステートメント
                $stmt = $this->prepare($sql_1);
                $stmt->bindIntValue('kigyoCode', $criteria['kigyoCode']);
            }
        }
        return $stmt;
    }

    /**
     * サブクエリの作成処理。
     *
     * @param string $suffix
     * @return string サブクエリ
     */
    private function createSubQuery(string $suffix): string {

        $sql = <<<SQL
SELECT
    [M_店舗].[企業CD]
    , [M_店舗].[店舗CD]
    , [M_店舗].[業態CD]
FROM
    [M_店舗] WITH (NOLOCK)
    LEFT JOIN [M_店舗詳細] WITH (NOLOCK)
        ON [M_店舗].[企業CD] = [M_店舗詳細].[企業CD]
        AND [M_店舗].[店舗CD] = [M_店舗詳細].[店舗CD]
    LEFT JOIN [M_企業修正] WITH (NOLOCK)
        ON [M_店舗].[企業CD] = [M_企業修正].[企業CD]
WHERE
    [M_店舗].[企業CD] = :kigyoCode_sub
    AND [M_店舗].[店舗区分] = 0
    AND (
        CASE
            WHEN [M_店舗詳細].[aspitﾃﾞｰﾀ終了日付] <> '9999/99/99'
                THEN CONVERT(
                VARCHAR
                , DATEADD(MONTH, [M_企業修正].[終了店舗表示期間], [M_店舗詳細].[aspitﾃﾞｰﾀ終了日付])
                , 111
            )
            ELSE '9999/99/99'
            END
    ) >= :getsudoFrom
GROUP BY
    [M_店舗].[企業CD]
    , [M_店舗].[店舗CD]
    , [M_店舗].[店舗名称]
    , [M_店舗].[業態CD]
SQL;
        if ($suffix === '1') {
            $sql = str_replace("getsudoFrom", "getsudoFrom_1", $sql);
            $sql = str_replace("kigyoCode_sub", "kigyoCode_sub_1", $sql);
        } else {
            $sql = str_replace("getsudoFrom", "getsudoFrom_2", $sql);
            $sql = str_replace("kigyoCode_sub", "kigyoCode_sub_2", $sql);
        }

        return $sql;
    }
}
