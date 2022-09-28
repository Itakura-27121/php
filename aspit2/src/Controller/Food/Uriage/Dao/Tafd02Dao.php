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
 * 「販売チャネル別利益管理　科目設定」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 22.8.26  No.293 販売チャネル別利益管理機能の作成について（s-1135） 新規作成 by 白水
 */
class Tafd02Dao extends BaseAspitFoodDao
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
     * 科目リストの取得処理。
     *
     * @param string $kigyoCode ﾛｸﾞｵﾝ企業CD
     * @return array 科目リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectsSaleChannelKamokuHyo(string $kigyoCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [M_科目].[科目CD]
,[M_科目].[科目名称]
,ISNULL([M_科目_販売チャネル別損益管理設定].[出力項目区分],0) AS 出力項目区分
,ISNULL([M_科目_販売チャネル別損益管理設定].[販売チャネルCD],0) AS 販売チャネルCD
  FROM [M_科目] WITH(NOLOCK)
  LEFT JOIN [M_科目_販売チャネル別損益管理設定] WITH(NOLOCK)
  ON [M_科目].[企業CD] = [M_科目_販売チャネル別損益管理設定].[企業CD]
  AND  [M_科目].[科目CD] = [M_科目_販売チャネル別損益管理設定].[科目CD]
  WHERE [M_科目].[企業CD] = :kigyoCode
  AND [M_科目].[集計区分] = 0
  AND [M_科目].[経費区分] = 1
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        return $stmt->selectArrayData();
    }

    /**
     * [M_販売チャネル]　レコード取得処理
     *
     * @param string $kigyoCode ﾛｸﾞｵﾝ企業CD
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectsSaleChannelData(string $kigyoCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [販売チャネルCD]
,[販売チャネル名称]
  FROM [M_販売チャネル] WITH(NOLOCK)
  WHERE [企業CD] = :kigyoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        return $stmt->selectArrayData();
    }

    /**
     * M_科目_販売チャネル別損益管理設定(存在チェック)
     *
     * @param array $data [
     *                    kigyoCode = ﾛｸﾞｵﾝ企業CD
     *                    selectKamokuCode = 科目CD
     *                    ]
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistSaleChannelKamoku(array $data): bool
    {
        $sql = <<<SQL
SELECT
 [企業CD]
 FROM [M_科目_販売チャネル別損益管理設定]
 WHERE [企業CD] = :kigyoCode
 AND [科目CD] = :kamokuCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $data['kigyoCode']);
        $stmt->bindIntValue('kamokuCode', $data['selectKamokuCode']);

        return $stmt->selectExistData();
    }

    /**
     * M_科目_販売チャネル別損益管理設定(登録処理)
     *
     * @param array $data [
     *                    kigyoCode = ﾛｸﾞｵﾝ企業CD
     *                    selectKamokuCode = 科目CD
     *                    OutputItemKubun = 出力項目区分
     *                    selectSaleChannelCode = 販売チャネルCD
     *                    userId = ﾕｰｻﾞID
     *                    updateDateTime = 更新日付
     *                    ]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    public function insertSaleChannelKamokuHyo(array $data): int
    {
        $sql = <<<SQL
INSERT INTO [M_科目_販売チャネル別損益管理設定]
(
[企業CD]
,[科目CD]
,[出力項目区分]
,[販売チャネルCD]
,[ﾕｰｻﾞID]
,[更新日付]
)
SELECT
 :kigyoCode AS [企業CD]
,:saleChannelKamokuCode AS [科目CD]
,:OutputItemKubun AS [出力項目区分]
,:saleChannelCode AS [販売チャネルCD]
,:userId AS [ﾕｰｻﾞID]
,:updateDateTime AS [更新日付]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $data['kigyoCode']);
        $stmt->bindIntValue('saleChannelKamokuCode', $data['selectKamokuCode']);
        $stmt->bindIntValue('OutputItemKubun', $data['OutputItemKubun']);
        $stmt->bindIntValue('saleChannelCode', $data['selectSaleChannelCode']);
        $stmt->bindStrValue('userId', $data['userId']);
        $stmt->bindStrValue('updateDateTime', $data['updateDateTime']);

        //登録処理
        return $stmt->executeSql();
    }

    /**
     * M_科目_販売チャネル別損益管理設定(更新処理)
     *
     * @param array $data [
     *                    kigyoCode = ﾛｸﾞｵﾝ企業CD
     *                    selectKamokuCode = 科目CD
     *                    OutputItemKubun = 出力項目区分
     *                    selectSaleChannelCode = 販売チャネルCD
     *                    userId = ﾕｰｻﾞID
     *                    updateDateTime = 更新日付
     *                    ]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    public function updateSaleChannelKamokuHyo(array $data): int
    {
        $sql = <<<SQL
UPDATE [M_科目_販売チャネル別損益管理設定] SET
 [出力項目区分]= :OutputItemKubun
,[販売チャネルCD]= :saleChannelCode
,[更新日付]= :updateDateTime
,[ﾕｰｻﾞID]= :userId
 WHERE [企業CD] = :kigyoCode
 AND [科目CD] = :saleChannelKamokuCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('OutputItemKubun', $data['OutputItemKubun']);
        $stmt->bindIntValue('saleChannelCode', $data['selectSaleChannelCode']);
        $stmt->bindStrValue('updateDateTime', $data['updateDateTime']);
        $stmt->bindStrValue('userId', $data['userId']);
        $stmt->bindIntValue('kigyoCode', $data['kigyoCode']);
        $stmt->bindIntValue('saleChannelKamokuCode', $data['selectKamokuCode']);

        //登録処理
        return $stmt->executeSql();
    }
}
