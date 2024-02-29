<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Api\Dao;

//インポート
use App\Common\Dao\AspitStatement;
use App\Common\Enum\Food\FcMode;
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
 * @version  Rev 24.2.29 V2A9-514 メニューマスタ内におけるレシピ原価反映の改修 by 鈴木隆士
 */
class SelectboxMenuBumonDao extends BaseSelectboxDao
{
    // TODO: Enumクラスを用意した方が良い？
    /**
     * 業態店舗区分 [
     *              'UNION'   => 0 業態メニュー部門と店舗メニュー部門のUNION
     *              'GYOTAI'  => 1 業態メニュー部門
     *              'TENPO'   => 2 店舗メニュー部門
     *              'ANALYZE' => 3 業態メニュー使用か店舗メニュー使用かを判断
     *              ]
     */
    const GYOTAI_TENPO_KUBUN = [
        'UNION'   => 0,
        'GYOTAI'  => 1,
        'TENPO'   => 2,
        'ANALYZE' => 3,
    ];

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
     *                        'tenpoCode'    => '店舗CD',
     *                        'isSafety'     => '1 :食の安心機能(FMR060)で使用 0:通常使用'
     *                        'tenpoMenuFlg' => '1 :店舗絞込を行う 0: 行わない ※isSafetyが1の場合のみ有効',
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
     *                        'tenpoCode'    => '店舗CD',
     *                        'isSafety'     => '1 :食の安心機能(FMR060)で使用 0:通常使用',
     *                        'tenpoMenuFlg' => '1 :店舗絞込を行う 0: 行わない ※isSafetyが1の場合のみ有効'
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
     *                               'tenpoCode'    => '店舗CD',
     *                               'isSafety'     => '1 :食の安心機能(FMR060)で使用 0:通常使用',
     *                               'tenpoMenuFlg' => '1 :店舗絞込を行う 0: 行わない ※isSafetyが1の場合のみ有効'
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
     * @param array $criteria        検索条件
     *                               [
     *                               'tenpoCode'    => '店舗CD',
     *                               'isSafety'     => '1 :食の安心機能(FMR060)で使用 0:通常使用',
     *                               'tenpoMenuFlg' => '1 :店舗絞込を行う 0: 行わない ※isSafetyが1の場合のみ有効'
     *                               ]
     * @return AspitStatement プリペアドステートメントクラスのオブジェクト。
     * @throws AspitUnexpectedException 未サポートの呼び出しが実行された場合
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function createStatement(array $criteria): AspitStatement
    {
        //条件のデフォルト値をマージ
        $criteria += [
            'tenpoCode'    => '0',
            'isSafety'     => '0',
            'tenpoMenuFlg' => '0'
        ];

        //食の安心機能(FMR060)で使用
        if ($criteria['isSafety']) {
            return $this->selectSafetyMenuBumon($criteria);
        } else {
            return $this->selectMenuBumon($criteria);
        }

        //標準実装は未実装
        throw new AspitUnexpectedException();
    }

    /**
     * メニュー部門取得処理。
     * TODO: 製造予定
     * @param array $criteria 取得条件
     * @throws AspitDatabaseException
     */
    private function selectMenuBumon(array $criteria): AspitStatement
    {
        return $this->prepare('');
    }

    /**
     * 店舗メニューの存在チェック処理。
     * gyotaiTenpoKubun == GYOTAI_TENPO_KUBUN['ANALYZE'] の場合に使用。
     * 業態メニュー使用か店舗メニュー使用かを判断。
     *
     * @param array $criteria          検索条件
     *                                 [
     *                                 'fcmode'     => 'FCモード' FcModeクラス
     *                                 'tenpoKubun' => '店舗区分' TenpoKubunクラス
     *                                 'baseDate'   => '開店基点日'
     *                                 ]
     * @throws AspitDatabaseException
     */
    private function selectExistTenpoMenu(array $criteria)
    {
        $sql = '';
        if ($criteria['fcmode'] == FcMode::NORMAL && $this->getAspitSession()->workUserType() == UserType::TENPO) {
            $sql .= <<<SQL
SELECT TOP 1 *
  FROM [M_店舗ﾒﾆｭｰ] WITH(NOLOCK)
 WHERE [M_店舗ﾒﾆｭｰ].[企業CD] = :kigyoCode
   AND [M_店舗ﾒﾆｭｰ].[店舗CD] = :tenpoCode
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
            $stmt->bindIntValue('tenpoCode', $this->getAspitSession()->workBrcCode());
        } else {
            $sql .= <<<SQL
SELECT TOP 1 *
  FROM [M_店舗ﾒﾆｭｰ] WITH(NOLOCK)
 WHERE EXISTS
       (SELECT *
          FROM (SELECT 0 AS 企業CD, 0 AS 店舗CD
               ) AS WK_店舗
         WHERE WK_店舗.[企業CD] = [M_店舗ﾒﾆｭｰ].[企業CD]
           AND WK_店舗.[店舗CD] = [M_店舗ﾒﾆｭｰ].[店舗CD]
       )
SQL;
            $sql = str_replace("SELECT 0 AS 企業CD, 0 AS 店舗CD",
                $this->getSelectedTenpoSubQuery_kigyo($criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix_01'), $sql);

            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $this->bindSelectedTenpoValue($stmt, $criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix_01');
        }
        return $stmt->selectExistData();
    }

    /**
     * 食の安心機能(FMR060)用のメニュー部門の取得処理。
     *
     * @param array $criteria 検索条件
     *
     * @return AspitStatement プリペアドステートメントクラスのオブジェクト。
     * @throws AspitUnexpectedException 未サポートの呼び出しが実行された場合
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectSafetyMenuBumon(array $criteria): AspitStatement
    {

        $aspitSession = $this->getAspitSession();

        //利用可否確認
        switch ($aspitSession->workUserType()) {
            case UserType::HONBU:
            case UserType::TENPO:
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
        AND TMP.[店舗CD] = :tenpoCode_1
        AND NOT EXISTS (
            SELECT
                [店舗CD]
            FROM
                [M_店舗ﾒﾆｭｰ] WITH (NOLOCK)
            WHERE
                [企業CD] = :kigyoCode_main_2
                AND [M_店舗ﾒﾆｭｰ].[店舗CD] = TMP.[店舗CD]
            GROUP BY
                [店舗CD]
        )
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
        AND TMP.[店舗CD] = :tenpoCode_2
        AND EXISTS (
            SELECT
                [店舗CD]
            FROM
                [M_店舗ﾒﾆｭｰ] WITH (NOLOCK)
            WHERE
                [企業CD] = :kigyoCode_main_4
                AND [M_店舗ﾒﾆｭｰ].[店舗CD] = TMP.[店舗CD]
            GROUP BY
                [店舗CD]
        )
)
ORDER BY
    1, 2
SQL;

        if (!$criteria['tenpoMenuFlg']) {
            // [M_店舗ﾒﾆｭｰ部門]を考慮しないSQLのステートメントを返却
            $stmt = $this->prepare($sql_1);
            $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        } else {
            $sql_2 = str_replace("SELECT 1 AS [企業CD], 1 AS [店舗CD], 1 AS [業態CD]", $this->createSafetySubQuery("1"), $sql_2);
            $sql_2 = str_replace("SELECT 2 AS [企業CD], 2 AS [店舗CD], 2 AS [業態CD]", $this->createSafetySubQuery("2"), $sql_2);
            //プリペアドステートメント
            $stmt = $this->prepare($sql_2);
            $stmt->bindIntValue('kigyoCode_sub_1', $aspitSession->workComCode());
            $stmt->bindIntValue('kigyoCode_sub_2', $aspitSession->workComCode());
            $stmt->bindIntValue('kigyoCode_main_1', $aspitSession->workComCode());
            $stmt->bindIntValue('kigyoCode_main_2', $aspitSession->workComCode());
            $stmt->bindIntValue('kigyoCode_main_3', $aspitSession->workComCode());
            $stmt->bindIntValue('kigyoCode_main_4', $aspitSession->workComCode());
            $stmt->bindIntValue('tenpoCode_1', $criteria['tenpoCode']);
            $stmt->bindIntValue('tenpoCode_2', $criteria['tenpoCode']);
            $stmt->bindStrValue('baseDate_1', $criteria['baseDate']);
            $stmt->bindStrValue('baseDate_2', $criteria['baseDate']);
            if ($stmt->selectExistData()) {
                // [M_店舗ﾒﾆｭｰ部門]を考慮したレコードが存在する場合はこのステートメントを返却
                return $stmt;
            } else {
                // レコードが存在しなかった場合は[M_店舗ﾒﾆｭｰ部門]を考慮しないSQLのステートメントを返却
                $stmt = $this->prepare($sql_1);
                $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
            }
        }
        return $stmt;
    }

    /**
     * 食の安心機能(FMR060)メニュー部門取得用のサブクエリの作成処理。
     *
     * @param string $suffix
     * @return string サブクエリ
     */
    private function createSafetySubQuery(string $suffix): string
    {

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
                THEN CONVERT(VARCHAR, DATEADD(MONTH, [M_企業修正].[終了店舗表示期間], [M_店舗詳細].[aspitﾃﾞｰﾀ終了日付]), 111)
            ELSE '9999/99/99'
            END
    ) >= :baseDate
GROUP BY
    [M_店舗].[企業CD]
    , [M_店舗].[店舗CD]
    , [M_店舗].[店舗名称]
    , [M_店舗].[業態CD]
SQL;
        $sql = str_replace("baseDate", "baseDate_" . $suffix, $sql);
        return str_replace("kigyoCode_sub", "kigyoCode_sub_" . $suffix, $sql);
    }
}
