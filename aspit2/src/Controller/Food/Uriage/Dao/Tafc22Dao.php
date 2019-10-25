<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Uriage\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Exception\AspitException;

/**
 * 「売上データアップロード変換表設定」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 18.3.15  No.17_016 売上データアップロード(s-582) 新規作成 by 矢俣
 */
class Tafc22Dao extends BaseAspitFoodDao
{

    /**
     * 売上ﾃﾞｰﾀUL変換区分データの取得処理
     *
     * @param string $kigyoCode ﾛｸﾞｵﾝ企業CD
     * @return array 売上データUL変換区分明細情報
     * @throws AspitException DBエラー発生時
     */
    public function selectUriageDataULHenkanKubunHyo(string $kigyoCode): array
    {
        $sql = <<<SQL
SELECT DISTINCT
  '99999' AS 変換区分
  , '店舗CD-自社店舗CD変換' AS 変換区分名
  , ( 
    SELECT
      COUNT(*) 
    FROM
      ( 
        SELECT  
          企業CD
          , 自社管理店舗CD 
        FROM [M_店舗詳細] WITH(NOLOCK)
        WHERE
          企業CD = :kigyoCode_1 
          AND 自社管理店舗CD <> 0 
        GROUP BY
          企業CD
          , 自社管理店舗CD
      ) AS 店舗詳細件数
  ) AS 変換設定件数 
  FROM [M_店舗詳細] WITH(NOLOCK)
  WHERE
           企業CD = :kigyoCode_2 
          AND 自社管理店舗CD <> 0 
UNION ALL 
SELECT
  [M_売上ﾃﾞｰﾀUL変換区分表].変換区分
  , [M_売上ﾃﾞｰﾀUL変換区分表].変換区分名
  , Isnull(変換表.変換設定件数, 0) AS 変換設定件数
FROM [M_売上ﾃﾞｰﾀUL変換区分表] WITH(NOLOCK)
  LEFT JOIN ( 
    SELECT
      企業CD
      , 変換区分
      , COUNT(*) AS 変換設定件数 
    FROM [M_売上ﾃﾞｰﾀUL変換表] WITH(NOLOCK)
    GROUP BY
      企業CD
      , 変換区分
  ) AS 変換表 
    ON [M_売上ﾃﾞｰﾀUL変換区分表].企業CD = 変換表.企業CD 
    AND [M_売上ﾃﾞｰﾀUL変換区分表].変換区分 = 変換表.変換区分 
WHERE
  [M_売上ﾃﾞｰﾀUL変換区分表].企業CD = :kigyoCode_3

SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
        $stmt->bindIntValue('kigyoCode_2', $kigyoCode);
        $stmt->bindIntValue('kigyoCode_3', $kigyoCode);
        $array = $stmt->selectArrayData();
        $stmt = NULL;
        return $array;
    }


    /**
     * M_売上ﾃﾞｰﾀUL変換区分表の削除処理
     *
     * @param array $data   [
     *                      kigyoCode              => ﾛｸﾞｲﾝ企業CD
     *                      deleteHenkanKubun      => 削除実行する変換区分(文字列)
     *                      henkanKubun_*          => 変換区分
     *                      henkanKubunName_*      => 変換区分名
     *                      deleteCheckbox_*       => 削除チェックボックスの押下判別フラグ
     *                      selectCount            => マスタから取得できたデータの総数
     *                      addHenkanKubun_*       => 行追加分の変換区分
     *                      addHenkanKubunName_*   => 行追加分の変換区分名
     *                      addRowCount            => 行追加した総数
     *                      ]
     * @return int $rowCount 削除された件数
     * @throws AspitException DBエラー発生時
     */

    public function deleteUriageULHenkanKubun(array $data): int
    {
        $deleteCount = 0;
        $targetHenkanKubunList = [];
        for ($i = 0; $i < (int)$data['selectCount']; $i++) {
            //削除チェックボックスがチェックされているものだけを抽出
            if ($data['deleteCheckbox_' . $i] === "1") {
                $targetHenkanKubunList[] = $data['henkanKubun_' . $i];
                $deleteCount++;
            }
        }
        if ($deleteCount === 0) {
            //削除対象無しとして処理を抜ける
            $this->logger->debug('Tafc22Dao->deleteUriageULHenkanKubun：変換区分 レコード削除対象なし');
            return 0;
        } else {
            $parameterList = [];
            for ($idx = 0; $idx < $deleteCount; $idx++) {
                //henkanKubun_1,2...のパラメータを作成
                $parameterList[] = ':henkanKubun_' . $idx;
            }
        }

        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[M_売上ﾃﾞｰﾀUL変換区分表]
WHERE [dbo].[M_売上ﾃﾞｰﾀUL変換区分表].[企業CD] = :kigyoCode
SQL;
        $sql .= ' AND [変換区分] IN (' . implode(',', $parameterList) . ')';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $data['kigyoCode']);
        for ($idx = 0; $idx < $deleteCount; $idx++) {
            $parameter = ':henkanKubun_' . $idx;
            //プリペアドステートメントを削除する変換区分数ずつ作成していく
            $stmt->bindStrValue($parameter, $targetHenkanKubunList[$idx]);
        }
        //DELETE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        $this->logger->debug('Tafc22Dao->deleteUriageULHenkanKubun：変換区分 レコード削除処理');

        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[M_売上ﾃﾞｰﾀUL変換表]
WHERE [dbo].[M_売上ﾃﾞｰﾀUL変換表].[企業CD] = :kigyoCode
SQL;
        $sql .= ' AND [変換区分] IN (' . implode(',', $parameterList) . ')';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $data['kigyoCode']);
        for ($idx = 0; $idx < $deleteCount; $idx++) {
            $parameter = ':henkanKubun_' . $idx;
            //プリペアドステートメントを削除する変換区分数ずつ作成していく
            $stmt->bindStrValue($parameter, $targetHenkanKubunList[$idx]);
        }
        //DELETE実行
        $rowCount += $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }


    /**
     * 売上ﾃﾞｰﾀUL変換区分表へ変更追加前処理(存在チェック)
     *
     * @param array $data [
     *                    kigyoCode = ﾛｸﾞｵﾝ企業CD
     *                    addHenkanKubun = 変換区分
     *                    ]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    public function selectExistAndInsertHenkanKubun(array $data): int
    {
        $sql = <<<SQL
SELECT
  企業CD 
FROM
  [M_売上ﾃﾞｰﾀUL変換区分表]
WHERE
  企業CD = :kigyoCode
  AND 変換区分 = :henkanKubun
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $data['kigyoCode']);
        $stmt->bindStrValue('henkanKubun', $data['addHenkanKubun']);
        //存在チェック処理
        $rowCount = $stmt->selectExistData();
        if ($rowCount) {
            throw new AspitException('変換区分「' . $data['addHenkanKubun'] . '」は既に登録済みです', CODE_UPDATED);
        }
        $stmt = NULL;

        $sql = <<<SQL
INSERT INTO [M_売上ﾃﾞｰﾀUL変換区分表]
(
企業CD
,変換区分
,変換区分名
,ﾕｰｻﾞID
,更新日付
)
SELECT
 :kigyoCode AS [企業CD]
,:henkanKubun AS [変換区分]
,:henkanKubunName AS [変換区分名]
,:userId AS [ﾕｰｻﾞID]
,:updateDateTime AS [更新日付]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $data['kigyoCode']);
        $stmt->bindStrValue('henkanKubun', $data['addHenkanKubun']);
        $stmt->bindStrValue('henkanKubunName', $data['addHenkanKubunName']);
        $stmt->bindStrValue('userId', $data['userId']);
        $stmt->bindStrValue('updateDateTime', $data['updateDateTime']);
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }


    /**
     * 売上ﾃﾞｰﾀUL変換区分表へ登録処理(DELETE-INSERT)
     *
     * @param array $data [
     *                    kigyoCode             = ﾛｸﾞｵﾝ企業CD
     *                    selectHenkanKubun     = 変換区分
     *                    selectHenkanKubunName = 変換区分名
     *                    userId                = ユーザID
     *                    updateDateTime        = 更新日付
     *                    ]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    public function deleteInsertUriageULHenkanKubunHyo(array $data): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[M_売上ﾃﾞｰﾀUL変換区分表]
 WHERE [dbo].[M_売上ﾃﾞｰﾀUL変換区分表].[企業CD] = :kigyoCode
 AND [dbo].[M_売上ﾃﾞｰﾀUL変換区分表].[変換区分] = :henkanKubun

SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $data['kigyoCode']);
        $stmt->bindStrValue('henkanKubun', $data['selectHenkanKubun']);
        //DELETE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        //レコード更新処理
        $this->logger->debug('Tafc22Dao->deleteInsertUriageULHenkanKubunHyo：[M_売上ﾃﾞｰﾀUL変換区分表]レコード削除処理完了');

        //SQL構築
        $sql = <<<SQL
INSERT INTO [M_売上ﾃﾞｰﾀUL変換区分表]
(
企業CD
,変換区分
,変換区分名
,ﾕｰｻﾞID
,更新日付
)
SELECT
 :kigyoCode AS [企業CD]
,:henkanKubun AS [変換区分]
,:henkanKubunName AS [変換区分名]
,:userId AS [ﾕｰｻﾞID]
,:updateDateTime AS [更新日付]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $data['kigyoCode']);
        $stmt->bindStrValue('henkanKubun', $data['selectHenkanKubun']);
        $stmt->bindStrValue('henkanKubunName', $data['selectHenkanKubunName']);
        $stmt->bindStrValue('userId', $data['userId']);
        $stmt->bindStrValue('updateDateTime', $data['updateDateTime']);
        $rowCount += $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * 変換表設定リンク押下時(明細確認リンク押下時)
     *
     * @param string kigyoCode = ﾛｸﾞｲﾝ企業CD
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectKanriTenpoHenkanHyo(string $kigyoCode): array
    {
        $sql = <<<SQL
    SELECT
          自社管理店舗CD AS 変換元CD
          , MIN(店舗CD) AS 変換先CD
    FROM [M_店舗詳細]
    WHERE 企業CD = :kigyoCode
    AND 自社管理店舗CD <> 0
    GROUP BY 企業CD
    , 自社管理店舗CD
    ORDER BY 変換元CD
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $array = $stmt->selectArrayData();
        $stmt = NULL;
        return $array;
    }

    /**
     * 変換表設定リンク押下時(明細設定リンク押下時)
     *
     * @param array [
     *               kigyoCode   = ﾛｸﾞｲﾝ企業CD
     *               henkanKubun = 変換区分
     *               ]
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectUriageDataULHenkanHyo(array $data): array
    {
        $sql = <<<SQL
SELECT [変換元CD],[変換先CD]
FROM [M_売上ﾃﾞｰﾀUL変換表]
WHERE [企業CD] = :kigyoCode
AND [変換区分] = :henkanKubun
ORDER BY [変換元CD]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $data['kigyoCode']);
        $stmt->bindStrValue('henkanKubun', $data['linkTargetHenkanKubun']);
        $array = $stmt->selectArrayData();
        $stmt = NULL;
        return $array;
    }


    /**
     * 変換表リンク内保存ボタン押下時(DELETE)
     *
     * @param array [
     *               kigyoCode   = ﾛｸﾞｲﾝ企業CD
     *               henkanKubun = 変換区分
     *               ]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    public function deleteUriageDataULHenkanHyo(array $data): int
    {
        $sql = <<<SQL
DELETE FROM [dbo].[M_売上ﾃﾞｰﾀUL変換表]
 WHERE [dbo].[M_売上ﾃﾞｰﾀUL変換表].[企業CD] = :kigyoCode
 AND [dbo].[M_売上ﾃﾞｰﾀUL変換表].[変換区分] = :henkanKubun
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $data['kigyoCode']);
        $stmt->bindStrValue('henkanKubun', $data['layerHenkanKubun']);
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }


    /**
     * 変換表リンク内保存ボタン押下時(INSERT)
     *
     * @param array [
     *               kigyoCode   = ﾛｸﾞｲﾝ企業CD
     *               henkanKubun = 変換区分
     *               targetHenkanMotoCode  = 変換元CD
     *               targetHenkanSakiCode  = 変換先CD
     *               userId  = ユーザID
     *               updateDateTime  = 更新日付
     *               ]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    public function insertUriageDataULHenkanHyo(array $data): int
    {
        $sql = <<<SQL
INSERT INTO [M_売上ﾃﾞｰﾀUL変換表]
(
企業CD
,変換区分
,変換元CD
,変換先CD
,ﾕｰｻﾞID
,更新日付
)
SELECT
 :kigyoCode AS [企業CD]
,:henkanKubun AS [変換区分]
,:henkanMotoCode AS [変換元CD]
,:henkanSakiCode AS [変換先CD]
,:userId AS [ﾕｰｻﾞID]
,:updateDateTime AS [更新日付]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $data['kigyoCode']);
        $stmt->bindStrValue('henkanKubun', $data['layerHenkanKubun']);
        $stmt->bindStrValue('henkanMotoCode', $data['targetHenkanMotoCode']);
        $stmt->bindStrValue('henkanSakiCode', $data['targetHenkanSakiCode']);
        $stmt->bindStrValue('userId', $data['userId']);
        $stmt->bindStrValue('updateDateTime', $data['updateDateTime']);
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * 変換表リンク内保存ボタン押下時(登録後、明細設定件数表示用)
     *
     * @param string $kigyoCode   = ﾛｸﾞｲﾝ企業CD
     * @param string $henkanKubun = 変換区分
     * @return int
     * @throws AspitException DBエラー発生時
     */
    public function selectCountUriageULDataHenkanHyo(string $kigyoCode, string $henkanKubun): int
    {
        $sql = <<<SQL
    
SELECT COUNT(*)
FROM M_売上ﾃﾞｰﾀUL変換表
WHERE 企業CD = :kigyoCode
AND 変換区分 = :henkanKubun
SQL;

//プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindStrValue('henkanKubun', $henkanKubun);
        $rowCount = $stmt->selectCaluculateFirst();
        $stmt = NULL;
        return $rowCount;
    }
}
