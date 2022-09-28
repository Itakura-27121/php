<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Uriage\Dao;

//インポート
use App\Common\Dao\AspitStatementForBatch;
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\Food\LDownloadLogDao;
use App\Common\Dao\Food\LPreviewLogDao;
use App\Common\Dao\Food\ZBatchSqlDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\EnableFilter;
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use App\Controller\Food\Api\Dao\ConfigurePdfDao;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;
use DateTimeImmutable;


/**
 * 「販売チャネル別利益管理　販売チャネル設定」画面のDAOクラス。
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
 * @version  Rev 22.8.26  No.293 販売チャネル別利益管理機能の作成について（s-1135） 新規作成 by 白水
 */
class Tafd01Dao extends BaseAspitFoodDao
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
     * 店舗リストの存在チェック処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistTenpoList(array $criteria)
    {
        //TODO: このサンプルのようにＤＡＯから他のＤＡＯのメソッドを呼んでもよい。
        $dao = new SelectboxTenpoDao($this->info);
        return $dao->selectExistList($criteria);
    }

    /**
     * 販売チャネルリストの取得処理。
     *
     * @param string $kigyoCode ﾛｸﾞｵﾝ企業CD
     * @return array 販売チャネルリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectsSaleChannelHyo(string $kigyoCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [販売チャネルCD]
,[販売チャネル名称]
,[暫定販売手数料率]
  FROM [M_販売チャネル] WITH(NOLOCK)
  WHERE [企業CD] = :kigyoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        return $stmt->selectArrayData();
    }

    /**
     * 販売チャネル設定表へ変更追加処理(存在チェック)
     *
     * @param array $data [
     *                    kigyoCode = ﾛｸﾞｵﾝ企業CD
     *                    addSaleChannelCode = 販売チャネルCD
     *                    addSaleChannelName = 販売チャネル名称
     *                    addProvisionalSalesCommissionRate = 暫定販売手数料率
     *                    userId = ﾕｰｻﾞID
     *                    updateDateTime = 更新日付
     *                    ]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    public function selectExistAndInsertSaleChannel(array $data): int
    {
        $sql = <<<SQL
SELECT
 [企業CD]
 FROM [M_販売チャネル]
 WHERE [企業CD] = :kigyoCode
 AND [販売チャネルCD] = :saleChannelCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $data['kigyoCode']);
        $stmt->bindStrValue('saleChannelCode', $data['addSaleChannelCode']);
        //存在チェック処理
        if ($stmt->selectExistData()) {
            throw new AspitException('販売チャネル「' . $data['addSaleChannelCode'] . '」は既に登録済みです', CODE_UPDATED);
        }

        $sql = <<<SQL
INSERT INTO [M_販売チャネル]
(
[企業CD]
,[販売チャネルCD]
,[販売チャネル名称]
,[暫定販売手数料率]
,[ﾕｰｻﾞID]
,[更新日付]
)
SELECT
 :kigyoCode AS [企業CD]
,:saleChannelCode AS [販売チャネルCD]
,:saleChannelName AS [販売チャネル名称]
,:provisionalSalesCommissionRate AS [暫定販売手数料率]
,:userId AS [ﾕｰｻﾞID]
,:updateDateTime AS [更新日付]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $data['kigyoCode']);
        $stmt->bindStrValue('saleChannelCode', $data['addSaleChannelCode']);
        $stmt->bindStrValue('saleChannelName', $data['addSaleChannelName']);
        $stmt->bindStrValue('provisionalSalesCommissionRate', $data['addProvisionalSalesCommissionRate']);
        $stmt->bindStrValue('userId', $data['userId']);
        $stmt->bindStrValue('updateDateTime', $data['updateDateTime']);

        //登録処理
        return $stmt->executeSql();
    }

    /**
     * 販売チャネル設定表へ登録処理(DELETE-INSERT)
     *
     * @param array $data [
     *                    kigyoCode             = ﾛｸﾞｵﾝ企業CD
     *                    selectSaleChannelCode = 販売チャネルCD
     *                    selectSaleChannelName = 販売チャネル名称
     *                    selectProvisionalSalesCommissionRate = 暫定販売手数料率
     *                    userId                = ユーザID
     *                    updateDateTime        = 更新日付
     *                    ]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    public function deleteInsertSaleChannelHyo(array $data): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[M_販売チャネル]
 WHERE [dbo].[M_販売チャネル].[企業CD] = :kigyoCode
 AND [dbo].[M_販売チャネル].[販売チャネルCD] = :saleChannelCode

SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $data['kigyoCode']);
        $stmt->bindStrValue('saleChannelCode', $data['selectSaleChannelCode']);
        //DELETE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        //レコード更新処理
        $this->logger->debug('Tafd01Dao->deleteInsertSaleChannelHyo：[M_販売チャネル]レコード削除処理完了');

        //削除にチェックしたものは無視する
        if ($data['selectDeleteCheckbox'] !== "1") {

            //SQL構築
            $sql = <<<SQL
INSERT INTO [M_販売チャネル]
(
[企業CD]
,[販売チャネルCD]
,[販売チャネル名称]
,[暫定販売手数料率]
,[ﾕｰｻﾞID]
,[更新日付]
)
SELECT
 :kigyoCode AS [企業CD]
,:saleChannelCode AS [販売チャネルCD]
,:saleChannelName AS [販売チャネル名称]
,:provisionalSalesCommissionRate AS [暫定販売手数料率]
,:userId AS [ﾕｰｻﾞID]
,:updateDateTime AS [更新日付]
SQL;

            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $data['kigyoCode']);
            $stmt->bindStrValue('saleChannelCode', $data['selectSaleChannelCode']);
            $stmt->bindStrValue('saleChannelName', $data['selectSaleChannelName']);
            $stmt->bindStrValue('provisionalSalesCommissionRate', $data['selectProvisionalSalesCommissionRate']);
            $stmt->bindStrValue('userId', $data['userId']);
            $stmt->bindStrValue('updateDateTime', $data['updateDateTime']);
            $rowCount += $stmt->executeSql();
            $stmt = NULL;
        }
        return $rowCount;
    }

    //endregion
}
