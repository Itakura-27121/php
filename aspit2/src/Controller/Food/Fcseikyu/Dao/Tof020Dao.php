<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Fcseikyu\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Exception\AspitDatabaseArgumentException;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;

/**
 * 「FC入金入力」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 23.4.27  V2A9-72 FC請求の適格請求書対応 新規作成 by 鷺山
 */
class Tof020Dao extends BaseAspitFoodDao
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

    //region 初期表示用

    /**
     * [M_FC管理].[残高管理区分]が「1.あり」のFCｼﾞｰ企業の存在チェック処理。
     *
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectFCSeeList(): array
    {
            //SQL構築
            $sql = <<<SQL
SELECT
 DISTINCT FCｼﾞｰ企業.FCｵｰﾅｰ企業CD
,[M_企業].[企業略称]
 FROM
    (SELECT [M_店舗].[企業CD], [M_店舗].[FCｵｰﾅｰ企業CD]
     FROM [dbo].[M_店舗] WITH(NOLOCK) LEFT JOIN [dbo].[M_企業] WITH(NOLOCK)
     ON [M_店舗].[FCｵｰﾅｰ企業CD] = [M_企業].[企業CD]
     WHERE [M_店舗].[企業CD] = :kigyoCode01
     AND [FCｵｰﾅｰ企業CD] <> 0
     UNION
     SELECT [M_店舗].[FCｻﾞｰ企業CD] AS 企業CD, [M_店舗].[企業CD] AS FCｵｰﾅｰ企業CD
     FROM [M_店舗] WITH(NOLOCK) LEFT JOIN [M_企業] WITH(NOLOCK)
     ON [M_店舗].[企業CD] =  [M_企業].[企業CD]
     WHERE [M_店舗].[FCｻﾞｰ企業CD] = :kigyoCode02
     ) AS FCｼﾞｰ企業
 LEFT JOIN M_企業 WITH(NOLOCK)
 ON FCｼﾞｰ企業.FCｵｰﾅｰ企業CD = M_企業.企業CD
 LEFT JOIN [M_FC管理] WITH(NOLOCK)
 ON FCｼﾞｰ企業.企業CD = [M_FC管理].[企業CD]
 AND FCｼﾞｰ企業.FCｵｰﾅｰ企業CD = [M_FC管理].[FCｵｰﾅｰ企業CD]
 LEFT JOIN [M_FC管理2023] WITH(NOLOCK)
 ON  FCｼﾞｰ企業.企業CD = [M_FC管理2023].[企業CD]
 AND FCｼﾞｰ企業.FCｵｰﾅｰ企業CD = [M_FC管理2023].[FCｵｰﾅｰ企業CD]
 WHERE
[M_FC管理2023].[残高管理区分] = 1
OR ([M_FC管理].[残高管理区分] = 1
    AND NOT EXISTS ( SELECT * FROM  [M_FC管理2023]
                              WHERE FCｼﾞｰ企業.企業CD = [M_FC管理2023].[企業CD]
                                AND FCｼﾞｰ企業.FCｵｰﾅｰ企業CD = [M_FC管理2023].[FCｵｰﾅｰ企業CD]  AND 残高管理区分 = 0)
    )
 ORDER BY FCｼﾞｰ企業.FCｵｰﾅｰ企業CD
SQL;


        //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('kigyoCode01', $this->getAspitSession()->workComCode());
            $stmt->bindStrValue('kigyoCode02', $this->getAspitSession()->workComCode());
            //複数項目取得
            return $stmt->selectKeyValueData();
    }

    //endregion

    //region 明細画面用

    /**
     * 今回の入金予定額計算用項目の取得処理。
     *
     * @param array $criteria         リクエストデータ
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitDatabaseArgumentException
     * @throws AspitDatabaseException
     */
    public function selectCalcItem(array $criteria):array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [企業CD]
,[FCｵｰﾅｰ企業CD]
,[請求ｻｲﾄ]
,[締日]
 FROM [M_FC管理2023] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCd
SQL;

        //プリペアドステートメント
        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addIntValue('kigyoCd', $this->getAspitSession()->workComCode());
        //企業絞込
        if ($criteria['kigyo'][0] !== '0') {
            $parameterList = [];
            for ($idx = 0; $idx < count($criteria['kigyo']); $idx++) {
                $parameter = 'kigyo_' . str_pad((string)$idx, 4, '0', STR_PAD_LEFT);
                $parameterList[] = ':' . $parameter;
                $parameterInfoList->addIntValue($parameter, $criteria['kigyo'][$idx]);
            }
            $sql .= ' AND [FCｵｰﾅｰ企業CD] IN (' . implode(',', $parameterList) . ')';
        }
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);

        return $stmt->selectArrayData();
    }

    /**
     * 今回残高・請求日取得処理。
     *
     * @param array $criteria  リクエストデータ
     * @param array $calcItem  今回の入金予定額計算用項目
     * @return array
     * @throws AspitDatabaseArgumentException
     * @throws AspitDatabaseException
     * @throws AspitDatabaseUnexpectedException
     */
    public function selectZandaka(array $criteria, array $calcItem):array
    {
        //SQL構築
        $sql = <<<SQL
SELECT TOP 1
 ISNULL((今回請求額合計 + 前回残高), 0) AS 今回残高
,請求締日
,RIGHT(請求締日, 2) AS 締日
 FROM (
 SELECT
 [今回請求額合計]
,[前回残高]
,[請求締日]
 FROM [O_FC請求書] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCd01
 AND [FCｵｰﾅｰ企業CD] = :ownerKigyoCd01
 UNION ALL
 SELECT
 [今回請求額合計]
,[前回残高]
,[請求締日]
 FROM [O_FC請求書2023] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCd02
 AND [FCｵｰﾅｰ企業CD] = :ownerKigyoCd02
 ) AS O_FC請求書
 WHERE
 請求締日 <= LEFT(FORMAT(DateAdd(M,:seikyuSite*-1,:nyukinYoteiDate),'yyyy/MM/dd'),8) + :shimeDate
 ORDER BY 請求締日 DESC
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCd01', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('kigyoCd02', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('ownerKigyoCd01', $calcItem[$criteria['idx']]['FCｵｰﾅｰ企業CD']);
        $stmt->bindIntValue('ownerKigyoCd02', $calcItem[$criteria['idx']]['FCｵｰﾅｰ企業CD']);
        $stmt->bindStrValue('seikyuSite', $calcItem[$criteria['idx']]['請求ｻｲﾄ']);
        $stmt->bindStrValue('nyukinYoteiDate', $criteria['nyukinDate']);
        $stmt->bindStrValue('shimeDate', str_pad($calcItem[$criteria['idx']]['締日'], 2, '0', STR_PAD_LEFT));

        try {
            //複数項目取得
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            return [];
        }
    }

    /**
     * 入金金額の取得処理。
     *
     * @param array $criteria
     * @param array $calcItem
     * @param array $zandakaSeikyu
     * @return string
     * @throws AspitDatabaseArgumentException
     * @throws AspitDatabaseException
     * @throws AspitDatabaseUnexpectedException
     */
    public function selectNyukinKingaku(array $criteria, array $calcItem, array $zandakaSeikyu):string
    {
        //SQL構築
        $sql = <<<SQL
SELECT ISNULL(SUM([入金金額] + [振込手数料] + [調整金額]) , 0) AS 入金金額
 FROM [O_入金] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCd
 AND [FCｵｰﾅｰ企業CD] = :ownerKigyoCd
 AND [入金日付] > :seikyuShimeDate
 AND [入金日付] < :nyukinYoteiDate
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCd', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('ownerKigyoCd', $calcItem[$criteria['idx']]['FCｵｰﾅｰ企業CD']);
        $stmt->bindStrValue('seikyuShimeDate', $zandakaSeikyu['請求締日']);
        $stmt->bindStrValue('nyukinYoteiDate', $criteria['nyukinDate']);

        try {
            //単一項目取得
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }

    /**
     * [WO_入金2023]レコード取得処理（ページネーションあり）。
     *
     * @param string     $createDateTime [WO_入金2023].[作成日時]
     * @param PagingItem $pagingData     ページネーション用
     * @return PagingItem 検索結果
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSearchMeisai(string $createDateTime, PagingItem $pagingData): PagingItem
    {
        //SQL構築(件数取得)
        $sql = <<<SQL
SELECT COUNT(*)
 FROM [WO_入金2023] WITH(NOLOCK)
 WHERE [AspitID] = :aspitId
 AND [作成日時] = :createDateTime
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        try {
            //集約結果取得
            $pagingData->total = $stmt->selectCaluculateFirst();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
        if ($pagingData->total === 0) {
            return $pagingData;
        }

        //SQL構築(表示用リスト取得)
        $sql = <<<SQL
SELECT
 [AspitID]
,[作成日時]
,[企業CD]
,[FCｵｰﾅｰ企業CD]
,[企業名]
,[入金日付]
,[入金予定残額]
,[入金金額]
,[振込手数料]
,[調整金額]
,[締区分]
,[入金予定額合計]
 FROM [WO_入金2023] WITH(NOLOCK)
 WHERE [AspitID] = :aspitId
 AND [作成日時] = :createDateTime
 ORDER BY [FCｵｰﾅｰ企業CD]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());

        return $stmt->selectPageData($pagingData);
    }

    //endregion

    //region [WO_入金2023]操作関連

    /**
     * ワークテーブル登録処理。
     *
     * @param string $createDateTime [WO_入金2023].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkTable(string $createDateTime, array $criteria): int
    {
        //事前削除
        $this->deleteWorkTable($createDateTime);
        //INSERT実行
        return $this->insertWorkByCriteria($createDateTime, $criteria);
    }

    /**
     * ワークテーブル事前削除
     *
     * @param string $createDateTime [WO_入金2023].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkTable(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [WO_入金2023]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * 検索条件指定によるワークテーブル登録処理。
     *
     * @param string $createDateTime [WO_入金2023].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkByCriteria(string $createDateTime, array $criteria): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WO_入金2023](
 [作成日時]
,[AspitID]
,[企業CD]
,[FCｵｰﾅｰ企業CD]
,[企業名]
,[入金日付]
,[入金予定残額]
,[入金金額]
,[振込手数料]
,[調整金額]
,[締区分]
,[入金予定額合計]
)
SELECT
 :createDateTime AS [作成日時]
,:aspitId AS [AspitID]
,FCｼﾞｰ企業.企業CD AS [企業CD]
,FCｼﾞｰ企業.FCｵｰﾅｰ企業CD AS [FCｵｰﾅｰ企業CD]
,M_企業.企業略称 AS [企業名]
,:nyukinDate01 AS [入金日付]
,0 AS [入金予定残額]
,CASE WHEN [O_入金].[入金金額] IS NULL THEN 0 ELSE [O_入金].[入金金額] END AS [入金金額]
,CASE WHEN [O_入金].[振込手数料] IS NULL THEN 0 ELSE [O_入金].[振込手数料] END AS [振込手数料]
,CASE WHEN [O_入金].[調整金額] IS NULL THEN 0 ELSE [O_入金].[調整金額] END AS [調整金額]
,CASE WHEN [請求締日] >= :nyukinDate02 THEN 1 ELSE 0 END AS [締区分]
,CASE WHEN [O_入金].[入金金額] IS NULL THEN 0 ELSE [O_入金].[入金金額] END AS [入金予定額合計]
 FROM
 (SELECT [M_店舗].[企業CD] AS 企業CD ,[M_店舗].[FCｵｰﾅｰ企業CD] AS FCｵｰﾅｰ企業CD
 FROM [M_店舗] WITH(NOLOCK)
 LEFT JOIN [M_企業] WITH(NOLOCK)
 ON [M_店舗].[FCｵｰﾅｰ企業CD] = [M_企業].[企業CD]
 WHERE [M_店舗].[企業CD] = :kigyoCd01
 AND [FCｵｰﾅｰ企業CD] <> 0
 UNION
 SELECT [M_店舗].[FCｻﾞｰ企業CD] AS 企業CD ,[M_店舗].[企業CD] AS FCｵｰﾅｰ企業CD
 FROM [M_店舗] WITH(NOLOCK)
 LEFT JOIN [M_企業] WITH(NOLOCK)
 ON [M_店舗].[企業CD] =  [M_企業].[企業CD]
 WHERE [FCｻﾞｰ企業CD] = :kigyoCd02
 ) AS FCｼﾞｰ企業
 LEFT JOIN [M_企業] WITH(NOLOCK)
 ON FCｼﾞｰ企業.FCｵｰﾅｰ企業CD = [M_企業].[企業CD]
 LEFT JOIN (SELECT * FROM [O_入金] WITH(NOLOCK) WHERE [O_入金].[入金日付] = :nyukinDate03) AS O_入金
 ON FCｼﾞｰ企業.企業CD = O_入金.企業CD
 AND FCｼﾞｰ企業.FCｵｰﾅｰ企業CD = O_入金.FCｵｰﾅｰ企業CD
 LEFT JOIN (
 SELECT 企業CD, FCｵｰﾅｰ企業CD, Max(請求締日) AS 請求締日 FROM (
 SELECT [企業CD], [FCｵｰﾅｰ企業CD], [請求締日] FROM [O_FC請求書] WITH(NOLOCK) WHERE [締区分] = 1
 UNION ALL
 SELECT [企業CD], [FCｵｰﾅｰ企業CD], [請求締日] FROM [O_FC請求書2023] WITH(NOLOCK) WHERE [締区分] = 1
 ) AS TMP_O_FC請求書
 GROUP BY 企業CD, FCｵｰﾅｰ企業CD
 ) AS O_FC請求書
 ON FCｼﾞｰ企業.企業CD = O_FC請求書.企業CD
 AND FCｼﾞｰ企業.FCｵｰﾅｰ企業CD = O_FC請求書.FCｵｰﾅｰ企業CD
 LEFT JOIN [M_FC管理] WITH(NOLOCK)
 ON FCｼﾞｰ企業.企業CD = [M_FC管理].[企業CD]
 AND FCｼﾞｰ企業.FCｵｰﾅｰ企業CD = [M_FC管理].[FCｵｰﾅｰ企業CD]
 LEFT JOIN [M_FC管理2023] WITH(NOLOCK)
 ON  FCｼﾞｰ企業.企業CD = [M_FC管理2023].[企業CD]
 AND FCｼﾞｰ企業.FCｵｰﾅｰ企業CD = [M_FC管理2023].[FCｵｰﾅｰ企業CD]
 WHERE
([M_FC管理2023].[残高管理区分] = 1
OR ([M_FC管理].[残高管理区分] = 1
    AND NOT EXISTS ( SELECT * FROM  [M_FC管理2023]
                              WHERE FCｼﾞｰ企業.企業CD = [M_FC管理2023].[企業CD]
                                AND FCｼﾞｰ企業.FCｵｰﾅｰ企業CD = [M_FC管理2023].[FCｵｰﾅｰ企業CD]  AND 残高管理区分 = 0)
    )
)
SQL;

        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());
        $parameterInfoList->addStrValue('nyukinDate01', $criteria['nyukinDate']);
        $parameterInfoList->addStrValue('nyukinDate02', $criteria['nyukinDate']);
        $parameterInfoList->addStrValue('nyukinDate03', $criteria['nyukinDate']);
        $parameterInfoList->addStrValue('kigyoCd01', $this->getAspitSession()->workComCode());
        $parameterInfoList->addStrValue('kigyoCd02', $this->getAspitSession()->workComCode());

        //企業絞込
        if ($criteria['kigyo'][0] !== '0') {
            $parameterList = [];
            for ($idx = 0; $idx < count($criteria['kigyo']); $idx++) {
                $parameter = 'kigyo_' . str_pad((string)$idx, 4, '0', STR_PAD_LEFT);
                $parameterList[] = ':' . $parameter;
                $parameterInfoList->addIntValue($parameter, $criteria['kigyo'][$idx]);
            }
            $sql .= ' AND FCｼﾞｰ企業.FCｵｰﾅｰ企業CD IN (' . implode(',', $parameterList) . ')';
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        return $stmt->executeSql();
    }

    /**
     * リクエストデータによるワークテーブル更新処理。
     *
     * @param string $createDateTime [WO_入金2023].[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWorkByRequestData(string $createDateTime, array $requestData)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WO_入金2023] SET
 [入金金額] = :nyukinKingaku
,[振込手数料] = :furikomiTesuryo
,[調整金額] = :choseiKingaku
 WHERE
 [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [FCｵｰﾅｰ企業CD] = :ownerKigyoCd
 AND [入金日付] = :nyukinDate
SQL;
        if (array_key_exists('key', $requestData)) {
            $maxKey = (int)$requestData['key'];
            for ($key = 0; $key <= $maxKey; $key++) {
                //レコードを１行ずつ更新する
                $requestData += [
                    'nyukinKingaku_' . $key       => '',
                    'furikomiTesuryo_' . $key       => '',
                    'choseiKingaku_' . $key      => '',
                    'hidOwnerKigyoCd_' . $key     => '',
                ];
                if ($this->notEmpty($requestData['hidOwnerKigyoCd_' . $key])) {
                    //プリペアドステートメント
                    $stmt = $this->prepare($sql);
                    $stmt->bindIntValue('nyukinKingaku', $requestData['nyukinKingaku_' . $key] ?? 0);
                    $stmt->bindIntValue('furikomiTesuryo', $requestData['furikomiTesuryo_' . $key] ?? 0);
                    $stmt->bindStrValue('choseiKingaku', $requestData['choseiKingaku_' . $key] ?? 0);
                    $stmt->bindStrValue('createDateTime', $createDateTime);
                    $stmt->bindStrValue('aspitId', $this->getAspitID());
                    $stmt->bindIntValue('ownerKigyoCd', $requestData['hidOwnerKigyoCd_' . $key]);
                    $stmt->bindStrValue('nyukinDate', $requestData['nyukinDate']);

                    //更新処理
                    $stmt->executeSql();
                }
            }
        }
    }

    /**
     * 今回の入金金額取得によるワークテーブル更新処理。
     *
     * @param string $createDateTime   [WO_入金2023].[作成日時]
     * @param array  $calcItem        今回の入金金額取得用項目
     * @param array  $criteria        リクエストデータ
     * @param int    $nyukinYoteiGaku 今回入金予定額
     * @throws AspitDatabaseArgumentException
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWorkByNyukinYoteiGaku(String $createDateTime, array $calcItem, array $criteria, int $nyukinYoteiGaku)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WO_入金2023] SET
 [入金予定残額] = :nyukinYoteiGaku01
,[入金予定額合計] =  [入金金額] + [振込手数料] + [調整金額] + :nyukinYoteiGaku02
 WHERE [AspitID] = :aspitId
 AND [作成日時] = :createDateTime
 AND [企業CD] = :KigyoCd
 AND [FCｵｰﾅｰ企業CD] = :ownerKigyoCd
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('nyukinYoteiGaku01', $nyukinYoteiGaku);
        $stmt->bindIntValue('nyukinYoteiGaku02', $nyukinYoteiGaku);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('KigyoCd', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('ownerKigyoCd', $calcItem[$criteria['idx']]['FCｵｰﾅｰ企業CD']);

        //更新処理
        $stmt->executeSql();
    }


    //endregion

    //region 更新処理用

    /**
     * [WO_入金2023]による[O_入金]のレコード更新処理。
     *
     * @param array $criteria         リクエストデータ
     * @param string $updateDateTime  更新日付（システム日付）
     * @return array 削除処理結果と登録処理結果の配列
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateNyukin(array $criteria, string $updateDateTime): array
    {
        $deleteCount = $this->deleteNyukin($criteria);
        $insertCount = $this->insertNyukin($criteria, $updateDateTime);
        return [$deleteCount, $insertCount];
    }

    /**
     * [O_入金]のレコード削除処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteNyukin(array $requestData):int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [O_入金]
WHERE EXISTS (SELECT * FROM [WO_入金2023] WITH(NOLOCK)
                WHERE [O_入金].企業CD = [WO_入金2023].[企業CD]
                AND [O_入金].[FCｵｰﾅｰ企業CD] = [WO_入金2023].[FCｵｰﾅｰ企業CD]
                AND [O_入金].[入金日付] = [WO_入金2023].[入金日付]
                AND [WO_入金2023].[AspitID] = :aspitId
                AND [WO_入金2023].[作成日時] = :createDateTime
                AND [WO_入金2023].[締区分] = 0
    );
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $requestData['createDateTime']);

        //更新処理
        return $stmt->executeSql();
    }

    /**
     * [O_入金]のレコード登録処理。
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $updateDateTime 更新日付（システム日付）
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertNyukin(array $requestData, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [O_入金]
( [企業CD]
,[FCｵｰﾅｰ企業CD]
,[入金日付]
,[入金金額]
,[振込手数料]
,[調整金額]
,[ﾕｰｻﾞID]
,[更新日付]
) SELECT [企業CD]
,[FCｵｰﾅｰ企業CD]
,[入金日付]
,[入金金額]
,[振込手数料]
,[調整金額]
,:logonUserId AS ﾕｰｻﾞID
,:updateDateTime AS 更新日付
FROM [WO_入金2023] WITH(NOLOCK)
WHERE [AspitID] = :aspitId
AND [作成日時] = :createDateTime
AND ( [入金金額] <> 0 OR [振込手数料] <> 0 OR [調整金額] <> 0 )
;
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $requestData['createDateTime']);

        //登録処理
        return $stmt->executeSql();
    }

    //endregion
}
