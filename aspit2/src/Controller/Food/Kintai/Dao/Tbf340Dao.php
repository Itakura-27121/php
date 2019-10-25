<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Kintai\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Exception\AspitException;
use App\Common\Item\AspitItem;


/**
 * 「勤怠データ移行」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 18.11.1  No.18_046 勤怠データ移行プログラム構築 新規作成 by 岩武
 */
class Tbf340Dao extends BaseAspitFoodDao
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
     * [M_営業担当者]レコード取得処理。
     *
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectSalesMaster(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 担当者CD
,担当者氏名
FROM M_営業担当者 WITH(NOLOCK)
ORDER BY 担当者CD
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);

        return $stmt->selectKeyValueData();
    }

    /**
     * [B_勤怠移行管理2018]レコード取得処理。
     *
     * @param array $criteria 検索条件
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectMigrationReserveList(array $criteria): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT DISTINCT
 B_勤怠移行管理2018.予約番号
,M_営業担当者.担当者氏名 AS 営業担当
,M_営業担当者.担当者CD
,M_企業.企業CD AS 企業コード
,M_企業.企業名称
,CASE WHEN B_勤怠移行管理2018.直近ﾃﾞｰﾀ移行ｽﾃｰﾀｽ IS NULL THEN ''
       WHEN B_勤怠移行管理2018.直近ﾃﾞｰﾀ移行ｽﾃｰﾀｽ = 1 THEN '移行完了'
       WHEN B_勤怠移行管理2018.直近ﾃﾞｰﾀ移行ｽﾃｰﾀｽ = 9 THEN '移行失敗'
       WHEN B_勤怠移行管理2018.直近ﾃﾞｰﾀ移行ｽﾃｰﾀｽ = 0 AND B_勤怠移行管理2018.過去ﾃﾞｰﾀ移行ｽﾃｰﾀｽ = 9 THEN '過去データ移行失敗'
       WHEN B_勤怠移行管理2018.直近ﾃﾞｰﾀ移行ｽﾃｰﾀｽ = 0 AND B_勤怠移行管理2018.過去ﾃﾞｰﾀ移行ｽﾃｰﾀｽ = 1 THEN '過去データ移行済み'
       WHEN B_勤怠移行管理2018.直近ﾃﾞｰﾀ移行ｽﾃｰﾀｽ = 0 AND B_勤怠移行管理2018.過去ﾃﾞｰﾀ移行ｽﾃｰﾀｽ = 0 THEN ''
       ELSE '' END AS 移行状況
,B_勤怠移行管理2018.予約日
,B_勤怠移行管理2018.予約時刻
,B_勤怠移行管理2018.直近ﾃﾞｰﾀ移行処理終了日時 AS 移行完了日時
,B_勤怠移行管理2018.直近ﾃﾞｰﾀ移行ｽﾃｰﾀｽ
,B_勤怠移行管理2018.過去ﾃﾞｰﾀ移行ｽﾃｰﾀｽ
,M_勤怠基本.勤怠使用区分
FROM M_企業 WITH(NOLOCK)
INNER JOIN M_勤怠基本 WITH(NOLOCK)
ON M_企業.企業CD = M_勤怠基本.企業CD
INNER JOIN M_ﾒﾆｭｰ管理 WITH(NOLOCK)
ON M_企業.企業CD = M_ﾒﾆｭｰ管理.企業CD
INNER JOIN M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ WITH(NOLOCK)
ON M_ﾒﾆｭｰ管理.ﾒﾆｭｰ番号 = M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ﾒﾆｭｰ番号
AND M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ｼｽﾃﾑID = 2
INNER JOIN
(SELECT ﾕｰｻﾞID, 企業CD
 FROM M_ユーザ WITH(NOLOCK)
 WHERE NOT EXISTS
 (SELECT * FROM M_利用停止ﾕｰｻﾞ WITH(NOLOCK)
  WHERE M_利用停止ﾕｰｻﾞ.ﾕｰｻﾞID = M_ユーザ.ﾕｰｻﾞID
  AND M_利用停止ﾕｰｻﾞ.企業CD = M_ユーザ.企業CD
  AND M_利用停止ﾕｰｻﾞ.店舗CD = M_ユーザ.店舗CD)) AS 利用ﾕｰｻﾞ
ON M_ﾒﾆｭｰ管理.ﾕｰｻﾞID = 利用ﾕｰｻﾞ.ﾕｰｻﾞID
AND M_ﾒﾆｭｰ管理.企業CD = 利用ﾕｰｻﾞ.企業CD
LEFT JOIN M_企業営業担当者 WITH(NOLOCK)
ON M_企業.企業CD = M_企業営業担当者.企業CD
LEFT JOIN M_営業担当者 WITH(NOLOCK)
ON M_企業営業担当者.担当者CD = M_営業担当者.担当者CD
LEFT JOIN B_勤怠移行管理2018 WITH(NOLOCK)
ON M_企業.企業CD = B_勤怠移行管理2018.企業CD
WHERE M_企業.企業CD IS NOT NULL
SQL;
        if ($criteria['kigyoCodeMethod'] === CodeMethod::VALUE) {
            if ($this->notEmpty($criteria['kigyoCodeFrom'])) {
                $sql .= ' AND M_企業.企業CD = :kigyoCodeFrom';
            }
        } else {
            if ($this->notEmpty($criteria['kigyoCodeFrom'])) {
                $sql .= ' AND M_企業.企業CD >= :kigyoCodeFrom';
            }
            if ($this->notEmpty($criteria['kigyoCodeTo'])) {
                $sql .= ' AND M_企業.企業CD <= :kigyoCodeTo';
            }
        }
        if ($this->notEmpty($criteria['kigyoName'])) {
            $sql .= ' AND (M_企業.企業名称 LIKE :kigyoName_1';
            $sql .= ' OR M_企業.企業略称 LIKE :kigyoName_2';
            $sql .= ' OR M_企業.企業ｶﾅ名称 LIKE :kigyoName_3)';
        }
        if ($this->notEmpty($criteria['targetDate'])) {
            $sql .= ' AND B_勤怠移行管理2018.予約日 = :reserveDate';
        }
        if ($this->notEmpty($criteria['targetTime'])) {
            $sql .= ' AND B_勤怠移行管理2018.予約時刻 = :reserveTime';
        }
        if ($criteria['migrationCondition'] === '1') {
            //移行未完了※移行失敗含む
            if ($criteria['reserved'] === '1' && $criteria['unreserved'] === '1') {
                //予約済み＆予約なし
                $sql .= ' AND (B_勤怠移行管理2018.直近ﾃﾞｰﾀ移行ｽﾃｰﾀｽ <> 1 AND B_勤怠移行管理2018.予約日 IS NOT NULL';
                $sql .= ' OR B_勤怠移行管理2018.予約日 IS NULL)';
            } elseif ($criteria['reserved'] === '1') {
                //予約済み
                $sql .= ' AND B_勤怠移行管理2018.直近ﾃﾞｰﾀ移行ｽﾃｰﾀｽ <> 1';
                $sql .= ' AND B_勤怠移行管理2018.予約日 IS NOT NULL';
            } elseif ($criteria['unreserved'] === '1') {
                //予約なし
                $sql .= ' AND B_勤怠移行管理2018.予約日 IS NULL';
            }
        } elseif ($criteria['migrationCondition'] === '2') {
            //移行完了
            $sql .= ' AND B_勤怠移行管理2018.直近ﾃﾞｰﾀ移行ｽﾃｰﾀｽ = 1';
        }
        if ($criteria['salesStaff'] !== '0') {
            $sql .= ' AND M_営業担当者.担当者CD = :salesStaff';
        }
        $sql .= ' ORDER BY';
        switch ($criteria['displayOrder']) {
            case '0':
                $sql .= ' M_企業.企業CD';
                break;
            case '1':
                $sql .= ' B_勤怠移行管理2018.予約日 DESC, B_勤怠移行管理2018.予約時刻 DESC';
                break;
            case '2':
                $sql .= ' M_営業担当者.担当者CD, M_企業.企業CD';
                break;
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        if ($criteria['kigyoCodeMethod'] === CodeMethod::VALUE) {
            if ($this->notEmpty($criteria['kigyoCodeFrom'])) {
                $stmt->bindIntValue('kigyoCodeFrom', $criteria['kigyoCodeFrom']);
            }
        } else {
            if ($this->notEmpty($criteria['kigyoCodeFrom'])) {
                $stmt->bindIntValue('kigyoCodeFrom', $criteria['kigyoCodeFrom']);
            }
            if ($this->notEmpty($criteria['kigyoCodeTo'])) {
                $stmt->bindIntValue('kigyoCodeTo', $criteria['kigyoCodeTo']);
            }
        }
        if ($this->notEmpty($criteria['kigyoName'])) {
            $stmt->bindStrValue('kigyoName_1', '%' . $criteria['kigyoName'] . '%');
            $stmt->bindStrValue('kigyoName_2', '%' . $criteria['kigyoName'] . '%');
            $stmt->bindStrValue('kigyoName_3', '%' . $criteria['kigyoName'] . '%');
        }
        if ($this->notEmpty($criteria['targetDate'])) {
            $stmt->bindStrValue('reserveDate', $criteria['targetDate']);
        }
        if ($this->notEmpty($criteria['targetTime'])) {
            $stmt->bindIntValue('reserveTime', $criteria['targetTime']);
        }
        if ($criteria['salesStaff'] !== '0') {
            $stmt->bindIntValue('salesStaff', $criteria['salesStaff']);
        }

        return $stmt->selectArrayData();
    }

    /**
     * FCｵｰﾅｰ企業の一覧を取得。
     *
     * @param string $kigyoCode 企業CD
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectFcOwnerKigyoList(string $kigyoCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT DISTINCT
 FCｵｰﾅｰ企業CD
,FCｵｰﾅｰ企業名称
,CASE WHEN FCｵｰﾅｰ企業CD = LAG(FCｵｰﾅｰ企業CD, 1) OVER(ORDER BY FCｵｰﾅｰ企業CD, 移行企業CD) OR FCｵｰﾅｰ企業CD = LAG(FCｵｰﾅｰ企業CD, 1) OVER(ORDER BY FCｵｰﾅｰ企業CD DESC, 移行企業CD DESC) THEN '※' ELSE '' END AS 複数跨ぎ
FROM
(SELECT DISTINCT 
  M_店舗.企業CD AS 移行企業CD
 ,CASE WHEN M_店舗.FCｵｰﾅｰ企業CD = M_店舗.企業CD THEN 999999999 ELSE M_店舗.FCｵｰﾅｰ企業CD END AS FCｵｰﾅｰ企業CD
 ,CASE WHEN M_店舗.FCｵｰﾅｰ企業CD = M_店舗.企業CD THEN '-' ELSE FCｵｰﾅｰ企業.企業名称 END AS FCｵｰﾅｰ企業名称
 FROM M_店舗 WITH(NOLOCK)
 LEFT JOIN M_企業 AS 移行企業 WITH(NOLOCK)
 ON 移行企業.企業CD = M_店舗.企業CD
 LEFT JOIN M_企業 AS FCｵｰﾅｰ企業 WITH(NOLOCK)
 ON FCｵｰﾅｰ企業.企業CD = M_店舗.FCｵｰﾅｰ企業CD
 WHERE M_店舗.FCｵｰﾅｰ企業CD <> 0
 AND M_店舗.企業CD = :kigyoCode_1
 UNION
 SELECT DISTINCT 
  M_店舗.企業CD AS 移行企業CD
 ,CASE WHEN M_店舗.FCｻﾞｰ企業CD = M_店舗.企業CD THEN 999999999 ELSE M_店舗.FCｻﾞｰ企業CD END AS FCｵｰﾅｰ企業CD
 ,CASE WHEN M_店舗.FCｻﾞｰ企業CD = M_店舗.企業CD THEN '-' ELSE FCｻﾞｰ企業.企業名称 END AS FCｵｰﾅｰ企業名称
 FROM M_店舗 WITH(NOLOCK)
 LEFT JOIN M_企業 AS 移行企業 WITH(NOLOCK)
 ON 移行企業.企業CD = M_店舗.企業CD
 LEFT JOIN M_企業 AS FCｻﾞｰ企業 WITH(NOLOCK)
 ON FCｻﾞｰ企業.企業CD = M_店舗.FCｻﾞｰ企業CD
 WHERE M_店舗.FCｻﾞｰ企業CD <> 0
 AND M_店舗.企業CD = :kigyoCode_2
 ) AS TMP
 ORDER BY FCｵｰﾅｰ企業CD
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
        $stmt->bindIntValue('kigyoCode_2', $kigyoCode);

        return $stmt->selectArrayData();
    }

    /**
     * SVRユーザーの一覧を取得。
     *
     * @param string $kigyoCode 企業CD
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectSvrUserList(string $kigyoCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT DISTINCT 
 ﾛｸﾞｲﾝ企業CD
,企業名称
,ﾛｸﾞｲﾝﾕｰｻﾞID
FROM M_SVR担当店舗 WITH(NOLOCK)
LEFT JOIN M_企業 WITH(NOLOCK)
ON M_企業.企業CD = M_SVR担当店舗.ﾛｸﾞｲﾝ企業CD
WHERE M_SVR担当店舗.企業CD = :kigyoCode
ORDER BY ﾛｸﾞｲﾝ企業CD
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);

        return $stmt->selectArrayData();
    }

    /**
     * 同一日時のデータ移行予約件数を取得。
     *
     * @param string $reserveDate 予約日
     * @param string $reserveTime 予約時刻
     *
     * @return int
     * @throws AspitException DBエラー発生時
     */
    public function selectReserveCount(string $reserveDate, string $reserveTime): int
    {
        //SQL構築
        $sql = <<<SQL
SELECT COUNT(*)
FROM B_勤怠移行管理2018 WITH(NOLOCK)
WHERE 予約日 = :reserveDate
AND 予約時刻 = :reserveTime
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('reserveDate', $reserveDate);
        $stmt->bindIntValue('reserveTime', $reserveTime);

        return $stmt->selectCaluculateFirst();
    }

    /**
     * データ移行予約登録処理。
     *
     * @param array $insertData 登録データ
     * @throws AspitException DBエラー発生時
     */
    public function insertKintaiMigrationReservation(array $insertData)
    {
        //[B_勤怠移行管理2018]登録
        $this->logger->debug('Tbf340Dao->insertKintaiMigrationManagement：[B_勤怠移行管理2018]登録');
        $this->insertKintaiMigrationManagement($insertData['kigyoCode'], $insertData['targetDateForInsertForm'], $insertData['targetTimeForInsertForm']);
    }

    /**
     * データ移行予約更新処理。
     *
     * @param array $updateData 更新データ
     * @throws AspitException DBエラー発生時
     */
    public function updateKintaiMigrationReservation(array $updateData)
    {
        //[B_履歴_勤怠移行管理2018]登録
        $this->logger->debug('Tbf340Dao->insertKintaiMigrationManagementHistory：[B_履歴_勤怠移行管理2018]登録');
        $this->insertKintaiMigrationManagementHistory($updateData['reserveNo']);

        //[B_勤怠移行管理2018]更新
        $this->logger->debug('Tbf340Dao->updateKintaiMigrationManagement：[B_勤怠移行管理2018]更新');
        $this->updateKintaiMigrationManagement($updateData['reserveNo'], $updateData['targetDateForInsertForm'], $updateData['targetTimeForInsertForm']);
    }

    /**
     * データ移行予約削除処理。
     *
     * @param array $deleteData 更新データ
     * @throws AspitException DBエラー発生時
     */
    public function deleteKintaiMigrationReservation(array $deleteData)
    {
        //[B_履歴_勤怠移行管理2018]登録
        $this->logger->debug('Tbf340Dao->insertKintaiMigrationManagementHistory：[B_履歴_勤怠移行管理2018]登録');
        $this->insertKintaiMigrationManagementHistory($deleteData['reserveNo']);

        //[B_勤怠移行管理2018]削除
        $this->logger->debug('Tbf340Dao->deleteKintaiMigrationManagement：[B_勤怠移行管理2018]削除');
        $this->deleteKintaiMigrationManagement($deleteData['reserveNo']);
    }

    /**
     * [B_勤怠移行管理2018]レコード登録処理
     *
     * @param string $kigyoCode   [B_勤怠移行管理2018].[企業CD]
     * @param string $reserveDate [B_勤怠移行管理2018].[予約日]
     * @param string $reserveTime [B_勤怠移行管理2018].[予約時刻]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function insertKintaiMigrationManagement(string $kigyoCode, string $reserveDate, string $reserveTime): int
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
INSERT INTO B_勤怠移行管理2018
(企業CD
,予約日
,予約時刻
,過去ﾃﾞｰﾀ移行ｽﾃｰﾀｽ
,過去ﾃﾞｰﾀ移行処理終了日時
,直近ﾃﾞｰﾀ移行ｽﾃｰﾀｽ
,直近ﾃﾞｰﾀ移行処理終了日時
,ﾕｰｻﾞID
,更新日付
)
 VALUES 
(:kigyoCode
,:reserveDate
,:reserveTime
,0
,''
,0
,''
,:userId
,replace(CONVERT(VARCHAR, GETDATE(), 120), '-', '/')
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindStrValue('reserveDate', $reserveDate);
        $stmt->bindIntValue('reserveTime', $reserveTime);
        $stmt->bindStrValue('userId', $aspitSession->logonUserId());

        //INSERT実行
        return $stmt->executeSql();
    }

    /**
     * [B_履歴_勤怠移行管理2018]レコード登録処理
     *
     * @param string $reserveNo [B_履歴_勤怠移行管理2018].[予約番号]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function insertKintaiMigrationManagementHistory(string $reserveNo): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO B_履歴_勤怠移行管理2018
(変更日付
,予約番号
,企業CD
,予約日
,予約時刻
,過去ﾃﾞｰﾀ移行ｽﾃｰﾀｽ
,過去ﾃﾞｰﾀ移行処理終了日時
,直近ﾃﾞｰﾀ移行ｽﾃｰﾀｽ
,直近ﾃﾞｰﾀ移行処理終了日時
,ﾕｰｻﾞID
,更新日付
)
SELECT
 replace(CONVERT(VARCHAR, GETDATE(), 120), '-', '/')
,予約番号
,企業CD
,予約日
,予約時刻
,過去ﾃﾞｰﾀ移行ｽﾃｰﾀｽ
,過去ﾃﾞｰﾀ移行処理終了日時
,直近ﾃﾞｰﾀ移行ｽﾃｰﾀｽ
,直近ﾃﾞｰﾀ移行処理終了日時
,ﾕｰｻﾞID
,更新日付
FROM B_勤怠移行管理2018 WITH(NOLOCK)
WHERE 予約番号 = :reserveNo

SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('reserveNo', $reserveNo);

        //INSERT実行
        return $stmt->executeSql();
    }

    /**
     * [B_勤怠移行管理2018]レコード更新処理
     *
     * @param string $reserveNo   [B_勤怠移行管理2018].[予約番号]
     * @param string $reserveDate [B_勤怠移行管理2018].[予約日]
     * @param string $reserveTime [B_勤怠移行管理2018].[予約時刻]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function updateKintaiMigrationManagement(string $reserveNo, string $reserveDate, string $reserveTime): int
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
UPDATE B_勤怠移行管理2018 SET 
 予約日 = :reserveDate_1
,予約時刻 = :reserveTime
,過去ﾃﾞｰﾀ移行ｽﾃｰﾀｽ = CASE WHEN 予約日 = :reserveDate_2 THEN 過去ﾃﾞｰﾀ移行ｽﾃｰﾀｽ ELSE 0 END
,過去ﾃﾞｰﾀ移行処理終了日時 = CASE WHEN 予約日 = :reserveDate_3 THEN 過去ﾃﾞｰﾀ移行処理終了日時 ELSE '' END
,直近ﾃﾞｰﾀ移行ｽﾃｰﾀｽ = 0
,直近ﾃﾞｰﾀ移行処理終了日時 = ''
,ﾕｰｻﾞID = :userId
,更新日付 = replace(CONVERT(VARCHAR, GETDATE(), 120), '-', '/')
WHERE 予約番号 = :reserveNo
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('reserveDate_1', $reserveDate);
        $stmt->bindStrValue('reserveDate_2', $reserveDate);
        $stmt->bindStrValue('reserveDate_3', $reserveDate);
        $stmt->bindIntValue('reserveTime', $reserveTime);
        $stmt->bindStrValue('userId', $aspitSession->logonUserId());
        $stmt->bindIntValue('reserveNo', $reserveNo);

        //UPDATE実行
        return $stmt->executeSql();
    }

    /**
     * [B_勤怠移行管理2018]レコード削除処理。
     *
     * @param string $reserveNo [B_勤怠移行管理2018].[予約番号]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function deleteKintaiMigrationManagement(string $reserveNo): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[B_勤怠移行管理2018]
WHERE [dbo].[B_勤怠移行管理2018].[予約番号] = :reserveNo
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('reserveNo', $reserveNo);

        //DELETE実行
        return $stmt->executeSql();
    }

}
