<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Utility\DateTimeUtility;
use DateTimeImmutable;


/**
 * 「変換表設定」画面のDAOクラス。
 *
 * TODO: DAOのテンプレートについては、全てSQL記述のサンプルなので、製造完了前に使用しないメソッドを「全て」削除すること
 * TODO: サンプルメソッドをそのままないしは改変して利用する場合、「region」によるグループ分けは再構成すること
 * TODO: 「プロトタイプ」「proto」と言ったサンプルの残骸が残らないようにしてください
 *
 * TODO: ソースコードのルールについて
 * TODO: ・以下のURLを確認しておくこと
 * TODO:   https://cosmicb-2s.backlog.com/alias/wiki/239299 - コーディング規約/PHP
 * TODO:   https://cosmicb-2s.backlog.com/alias/wiki/239310 - コーディング規約/SQL
 *
 * @category DataAccessObject
 * @version  Rev 25.2.5   V2A9-1011 売上報告メールの機能追加（s-1302） 新規作成 by 川上
 */
class Tmfj61Dao extends BaseAspitFoodDao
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

    //region index等での利用を想定したサンプルメソッド群

    /**
     * [M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_変換区分表]レコード取得処理。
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
,(SELECT COUNT(*) FROM M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_変換表 WITH(NOLOCK)
  WHERE M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_変換表.企業CD = M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_変換区分表.企業CD
  AND M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_変換表.変換区分 = M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_変換区分表.変換区分) AS 変換設定件数
FROM M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_変換区分表 WITH(NOLOCK)
WHERE 企業CD = :kigyoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        return $stmt->selectArrayData();
    }
    //endregion

    //region getメソッドでの利用を想定したサンプルメソッド
    /**
     * DBシステム日時の取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @return DateTimeImmutable DBシステム日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDatabaseTime(): DateTimeImmutable
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 FORMAT(GETDATE(), 'yyyy/MM/dd HH:mm:ss.fff') AS currentDateTime
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);

        try {
            //単一項目取得
            return date_create_immutable($stmt->selectFirstData());
        } catch (AspitNoRecordException $e) {
            //TODO: あり得ないパターンのAspitNoRecordExceptionはAspitDatabaseUnexpectedExceptionを投げるようにするとよい
            throw new AspitDatabaseUnexpectedException();
        }
    }
    //endregion


    //region loadLayerConversionSettingでの利用を想定したサンプルメソッド群

    /**
     * [M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_変換表]レコード取得処理。
     *
     * @param string $convertKubun [M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_変換表].[変換区分]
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
FROM M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_変換表 WITH(NOLOCK)
WHERE 企業CD = :kigyoCode
AND 変換区分 = :convertKubun
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        $stmt->bindStrValue('convertKubun', $convertKubun);
        return $stmt->selectArrayData();
    }

    //endregion

    //region updateメソッドでの利用を想定したサンプルメソッド

    /**
     * 更新処理。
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
            $this->logger->debug('Tmfj61Dao->selectExistConvertKubunList：存在チェック');
            $existConvertKubunList = $this->selectExistConvertKubunList($convertKubun);
            if (!$existConvertKubunList) {
                //[M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_変換区分表]の登録処理
                $this->logger->debug('Tmfj61Dao->insertConvertKubunList：[M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_変換区分表]登録');
                $this->insertConvertKubunList($convertKubun, $updateData['convertKubunName']);
            } else {
                //登録済みの変換区分の場合はエラー
                throw new AspitException('変換区分「' . $convertKubun . '」は既に登録済みです。');
            }
        } else {
            //更新
            //変換区分を取得
            $convertKubun = $updateData['hidConvertKubun'];
            //[M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_変換区分表]の更新処理
            $this->logger->debug('Tmfj61Dao->updateConvertKubun：[M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_変換区分表]更新');
            $this->updateConvertKubun($convertKubun, $updateData['convertKubunName']);
        }
        //[M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_変換表]の登録処理（DELETE-INSERT）
        $this->logger->debug('Tmfj61Dao->deleteConvertList：[M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_変換表]削除');
        $this->deleteConvertList($convertKubun);
        $keys = explode(',', $updateData['keys']);
        foreach ($keys as $key) {
            if ($this->notEmpty($updateData['convertMotoCode_' . $key])) {
                //ASPITコードが空でない場合、[M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_変換表]を登録する
                $this->logger->debug('Tmfj61Dao->insertConvertList：[M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_変換表]登録');
                $this->insertConvertList($convertKubun, $updateData['convertMotoCode_' . $key], $updateData['convertSakiCode_' . $key]);
            }
        }
    }


    /**
     * [M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_変換区分表]存在チェック。
     * 指定したキーの存在チェック。
     *
     * @param string $convertKubun [M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_変換区分表].[変換区分]
     * @return bool
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectExistConvertKubunList(string $convertKubun): bool
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT *
FROM M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_変換区分表 WITH(NOLOCK)
WHERE 企業CD = :kigyoCode
AND 変換区分 = :convertKubun
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        $stmt->bindStrValue('convertKubun', $convertKubun);
        return $stmt->selectExistData();
    }


    /**
     * [M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_変換区分表]レコード登録処理。
     *
     * @param string $convertKubun     [M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_変換区分表].[変換区分]
     * @param string $convertKubunName [M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_変換区分表].[変換区分名]
     * @throws AspitDatabaseException DBエラー発生時
     *
     */
    private function insertConvertKubunList(string $convertKubun, string $convertKubunName)
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
INSERT INTO M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_変換区分表 (
企業CD
, 変換区分
, 変換区分名
, ﾕｰｻﾞID
, 更新日付
) VALUES (
:kigyoCode
, :convertKubun
, :convertKubunName
, :userId
, :updateDate
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        $stmt->bindStrValue('convertKubun', $convertKubun);
        $stmt->bindStrValue('convertKubunName', $convertKubunName);
        $stmt->bindStrValue('userId', $aspitSession->logonUserId());
        $stmt->bindStrValue('updateDate', date_create_immutable('now')->format(DateTimeUtility::DATE_TIME));
        //INSERT実行
        $stmt->executeSql();
    }

    /**
     * [M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_変換区分表]レコード更新処理。
     *
     * @param string $convertKubun
     * @param string $convertKubunName
     * @throws AspitDatabaseException DBエラー発生時
     *
     */
    private function updateConvertKubun(string $convertKubun, string $convertKubunName)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_変換区分表 SET
変換区分名 = :convertKubunName
, ﾕｰｻﾞID = :userId
, 更新日付 = :createDateTime
WHERE
  M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_変換区分表.企業CD = :kigyoCode
  AND M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_変換区分表.変換区分 = :convertKubun
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('convertKubunName', $convertKubunName);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('createDateTime', date_create_immutable('now')->format(DateTimeUtility::DATE_TIME));
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('convertKubun', $convertKubun);
        //UPDATE実行
        $stmt->executeSql();
    }

    /**
     * [M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_変換表]レコード登録処理。
     *
     * @param string $convertKubun    [M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_変換表].[変換区分]
     * @param string $convertMotoCode [M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_変換表].[変換元CD]
     * @param string $convertSakiCode [M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_変換表].[変換先CD]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertConvertList(string $convertKubun, string $convertMotoCode, string $convertSakiCode)
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
INSERT INTO M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_変換表 (
企業CD
, 変換区分
, 変換元CD
, 変換先CD
, ﾕｰｻﾞID
, 更新日付
) VALUES (
:kigyoCode
, :convertKubun
, :convertMotoCode
, :convertSakiCode
, :userId
, :updateDate
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        $stmt->bindStrValue('convertKubun', $convertKubun);
        $stmt->bindStrValue('convertMotoCode', $convertMotoCode);
        $stmt->bindStrValue('convertSakiCode', $convertSakiCode);
        $stmt->bindStrValue('userId', $aspitSession->logonUserId());
        $stmt->bindStrValue('updateDate', date_create_immutable('now')->format(DateTimeUtility::DATE_TIME));
        //INSERT実行
        $stmt->executeSql();
    }

    //endregion

    //region deleteメソッドでの利用を想定したサンプルメソッド

    /**
     * [M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_変換区分表]の削除処理。
     *
     * @param array $deleteData
     * @return void
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteConvertData(array $deleteData)
    {
        //[M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_変換区分表]削除
        $this->logger->debug('Tmfj61Dao->deleteConvertKubunList：[M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_変換区分表]削除');
        $this->deleteConvertKubunList($deleteData['convertKubun']);
        //[M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_変換表]削除
        $this->logger->debug('Tmfj61Dao->deleteConvertList：[M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_変換表]削除');
        $this->deleteConvertList($deleteData['convertKubun']);
    }

    /**
     * [M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_変換区分表]レコード削除処理。
     *
     * @param string $convertKubun [M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_変換区分表].[変換区分]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteConvertKubunList(string $convertKubun)
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_変換区分表]
WHERE [dbo].[M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_変換区分表].[企業CD] = :kigyoCode
AND [dbo].[M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_変換区分表].[変換区分] = :convertKubun
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        $stmt->bindStrValue('convertKubun', $convertKubun);
        //DELETE実行
        $stmt->executeSql();
    }

    /**
     * [M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_変換表]レコード削除処理。
     *
     * @param string $convertKubun [M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_変換表].[変換区分]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteConvertList(string $convertKubun)
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_変換表]
WHERE [dbo].[M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_変換表].[企業CD] = :kigyoCode
AND [dbo].[M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_変換表].[変換区分] = :convertKubun
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        $stmt->bindStrValue('convertKubun', $convertKubun);
        //DELETE実行
        $stmt->executeSql();
    }


    //endregion

}
