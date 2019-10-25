<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Kintai\Dao;

//インポート
use App\Common\Dao\Food\Kintai\BaseKintaiDao;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Item\AspitItem;
use App\Common\Utility\DateTimeUtility;


/**
 * 「勤怠データダウンロード(変換表設定)」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 18.8.27  No.17_088 勤怠大改修PJ_2次 新規作成 by 岩武
 * @version  Rev 18.11.1  No.17_088 勤怠大改修PJ_2次 新規作成 by 吉村み
 */
class Tbf202Dao extends BaseKintaiDao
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
     * [M_勤怠データ_変換区分表]レコード取得処理。
     *
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectConvertKubunList(): array
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT
 変換区分
,変換区分名
,(SELECT COUNT(*) FROM M_勤怠データ_変換表 WITH(NOLOCK)
  WHERE M_勤怠データ_変換表.企業CD = M_勤怠データ_変換区分表.企業CD
  AND M_勤怠データ_変換表.変換区分 = M_勤怠データ_変換区分表.変換区分) AS 変換設定件数
FROM M_勤怠データ_変換区分表 WITH(NOLOCK)
WHERE 企業CD = :kigyoCode_1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $aspitSession->workComCode());
        return $stmt->selectArrayData();
    }

    /**
     * [M_勤怠データ_変換区分表]レコード取得処理。
     * 指定したキーの存在チェック。
     *
     * @param string $convertKubun [M_勤怠データ_変換区分表].[変換区分]
     * @return bool
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectExistConvertKubunList(string $convertKubun): bool
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT * 
FROM M_勤怠データ_変換区分表 WITH(NOLOCK)
WHERE 企業CD = :kigyoCode_1
AND 変換区分 = :convertKubun_1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $aspitSession->workComCode());
        $stmt->bindStrValue('convertKubun_1', $convertKubun);
        return $stmt->selectExistData();
    }

    /**
     * [M_勤怠データ_変換区分表]の削除処理。
     *
     * @param array $deleteData
     * @return void
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteConvertData(array $deleteData)
    {
        //[M_勤怠データ_変換区分表]削除
        $this->logger->debug('Tbf202Dao->deleteConvertKubunList：[M_勤怠データ_変換区分表]削除');
        $this->deleteConvertKubunList($deleteData['convertKubun']);
        //[M_勤怠データ_変換表]削除
        $this->logger->debug('Tbf202Dao->deleteConvertList：[M_勤怠データ_変換表]削除');
        $this->deleteConvertList($deleteData['convertKubun']);
    }

    /**
     * [M_勤怠データ_変換区分表]レコード削除処理。
     *
     * @param string $convertKubun [M_勤怠データ_変換区分表].[変換区分]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteConvertKubunList(string $convertKubun): int
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[M_勤怠データ_変換区分表]
WHERE [dbo].[M_勤怠データ_変換区分表].[企業CD] = :kigyoCode_1
AND [dbo].[M_勤怠データ_変換区分表].[変換区分] = :convertKubun_1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $aspitSession->workComCode());
        $stmt->bindStrValue('convertKubun_1', $convertKubun);
        //DELETE実行
        return $stmt->executeSql();
    }

    /**
     * [M_勤怠データ_変換区分表]レコード登録処理。
     *
     * @param string $convertKubun     [M_勤怠データ_変換区分表].[変換区分]
     * @param string $convertKubunName [M_勤怠データ_変換区分表].[変換区分名]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertConvertKubunList(string $convertKubun, string $convertKubunName): int
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
INSERT INTO M_勤怠データ_変換区分表 (
企業CD
, 変換区分
, 変換区分名
, ﾕｰｻﾞID
, 更新日付
) VALUES (
:kigyoCode_1
, :convertKubun_1
, :convertKubunName_1
, :userId_1
, :updateDate_1
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $aspitSession->workComCode());
        $stmt->bindStrValue('convertKubun_1', $convertKubun);
        $stmt->bindStrValue('convertKubunName_1', $convertKubunName);
        $stmt->bindStrValue('userId_1', $aspitSession->logonUserId());
        $stmt->bindStrValue('updateDate_1', date_create_immutable('now')->format(DateTimeUtility::DATE_TIME));
        //INSERT実行
        return $stmt->executeSql();
    }

    /**
     * [M_勤怠データ_変換区分表]の更新処理。
     *
     * @param array $updateData
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitException 登録済みの変換区分の場合はエラー
     */
    public function updateConvertData(array $updateData)
    {
        if (array_key_exists("newConvertKubun", $updateData)) {
            //新規登録
            //変換区分を取得
            $convertKubun = $updateData['newConvertKubun'];
            //存在チェック
            $this->logger->debug('Tbf202Dao->selectExistConvertKubunList：存在チェック');
            $existConvertKubunList = $this->selectExistConvertKubunList($convertKubun);
            if (!$existConvertKubunList) {
                //[M_勤怠データ_変換区分表]の登録処理
                $this->logger->debug('Tbf202Dao->insertConvertKubunList：[M_勤怠データ_変換区分表]登録');
                $this->insertConvertKubunList($convertKubun, $updateData['convertKubunName']);
            } else {
                //登録済みの変換区分の場合はエラー
                throw new AspitException('変換区分「' . $convertKubun . '」は既に登録済みです。');
            }
        } else {
            //更新
            //変換区分を取得
            $convertKubun = $updateData['hidConvertKubun'];
            //[M_勤怠データ_変換区分表]の更新処理
            $this->logger->debug('Tbf202Dao->updateConvertKubun：[M_勤怠データ_変換区分表]更新');
            $this->updateConvertKubun($convertKubun, $updateData['convertKubunName']);
        }
        //[M_勤怠データ_変換表]の登録処理（DELETE-INSERT）
        $this->logger->debug('Tbf202Dao->deleteConvertList：[M_勤怠データ_変換表]削除');
        $this->deleteConvertList($convertKubun);
        $keys = explode(',', $updateData['keys']);
        foreach ($keys as $key) {
            if ($this->notEmpty($updateData['convertMotoCode_' . $key])) {
                //ASPITコードが空でない場合、[M_勤怠データ_変換表]を登録する
                $this->logger->debug('Tbf202Dao->insertConvertList：[M_勤怠データ_変換表]登録');
                $this->insertConvertList($convertKubun, $updateData['convertMotoCode_' . $key], $updateData['convertSakiCode_' . $key]);
            }
        }
    }

    /**
     * [M_勤怠データ_変換区分表]レコード更新処理。
     *
     * @param string $convertKubun
     * @param string $convertKubunName
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateConvertKubun(string $convertKubun, string $convertKubunName): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE M_勤怠データ_変換区分表 SET
変換区分名 = :convertKubunName
, ﾕｰｻﾞID = :userId
, 更新日付 = :createDateTime
WHERE
  M_勤怠データ_変換区分表.企業CD = :kigyoCode
  AND M_勤怠データ_変換区分表.変換区分 = :convertKubun
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('convertKubunName', $convertKubunName);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('createDateTime', date_create_immutable('now')->format(DateTimeUtility::DATE_TIME));
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('convertKubun', $convertKubun);
        //UPDATE実行
        return $stmt->executeSql();
    }

    /**
     * [M_勤怠データ_変換表]レコード取得処理。
     *
     * @param string $convertKubun [M_勤怠データ_変換表].[変換区分]
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectConvertList(string $convertKubun): array
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT
 変換元CD
,変換先CD
FROM M_勤怠データ_変換表 WITH(NOLOCK)
WHERE 企業CD = :kigyoCode_1
AND 変換区分 = :convertKubun_1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $aspitSession->workComCode());
        $stmt->bindStrValue('convertKubun_1', $convertKubun);
        return $stmt->selectArrayData();
    }

    /**
     * [M_勤怠データ_変換表]レコード削除処理。
     *
     * @param string $convertKubun [M_勤怠データ_変換表].[変換区分]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteConvertList(string $convertKubun): int
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[M_勤怠データ_変換表]
WHERE [dbo].[M_勤怠データ_変換表].[企業CD] = :kigyoCode_1
AND [dbo].[M_勤怠データ_変換表].[変換区分] = :convertKubun_1
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $aspitSession->workComCode());
        $stmt->bindStrValue('convertKubun_1', $convertKubun);
        //DELETE実行
        return $stmt->executeSql();
    }

    /**
     * [M_勤怠データ_変換表]レコード登録処理。
     *
     * @param string $convertKubun    [M_勤怠データ_変換表].[変換区分]
     * @param string $convertMotoCode [M_勤怠データ_変換表].[変換元CD]
     * @param string $convertSakiCode [M_勤怠データ_変換表].[変換先CD]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertConvertList(string $convertKubun, string $convertMotoCode, string $convertSakiCode): int
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
INSERT INTO M_勤怠データ_変換表 (
企業CD
, 変換区分
, 変換元CD
, 変換先CD
, ﾕｰｻﾞID
, 更新日付
) VALUES (
:kigyoCode_1
, :convertKubun_1
, :convertMotoCode_1
, :convertSakiCode_1
, :userId_1
, :updateDate_1
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $aspitSession->workComCode());
        $stmt->bindStrValue('convertKubun_1', $convertKubun);
        $stmt->bindStrValue('convertMotoCode_1', $convertMotoCode);
        $stmt->bindStrValue('convertSakiCode_1', $convertSakiCode);
        $stmt->bindStrValue('userId_1', $aspitSession->logonUserId());
        $stmt->bindStrValue('updateDate_1', date_create_immutable('now')->format(DateTimeUtility::DATE_TIME));
        //INSERT実行
        return $stmt->executeSql();
    }
}
