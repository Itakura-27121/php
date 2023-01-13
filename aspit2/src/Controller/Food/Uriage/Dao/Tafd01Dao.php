<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Uriage\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Item\AspitItem;

/**
 * 「販売チャネル別利益管理　販売チャネル設定」画面のDAOクラス。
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

    //region indexで利用するメソッド群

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
    //endregion

    //region updateで利用するメソッド群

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

    /**
     * メニューマスタ関連の存在チェック処理。
     *
     * @param array $data [
     *                    kigyoCode             = ﾛｸﾞｵﾝ企業CD
     *                    selectSaleChannelCode = 販売チャネルCD
     *                    ]
     * @param array $ngSaleChannelCode
     * @return array
     */
    public function selectExistMenuMaster(array $data, array $ngSaleChannelCode): array
    {
        $ngData = [];
        //存在チェックするテーブル
        $existCheckTables = [
            [
                'tableName'        => '[VM_ﾒﾆｭｰ_項目追加]',
                'column'           => '業態CD AS 区分,ﾒﾆｭｰCD AS コード,ﾒﾆｭｰ名称 AS 名称,販売チャネルCD',
                'order'            => '業態CD,ﾒﾆｭｰCD',
                'displayTableName' => 'メニューマスタ',
                'displayKubunName' => '業態CD',
            ],
            [
                'tableName'        => '[VM_店舗ﾒﾆｭｰ_項目追加]',
                'column'           => '店舗CD AS 区分,ﾒﾆｭｰCD AS コード,ﾒﾆｭｰ名称 AS 名称,販売チャネルCD',
                'order'            => '店舗CD,ﾒﾆｭｰCD',
                'displayTableName' => '店舗メニューマスタ',
                'displayKubunName' => '店舗CD',
            ],
            [
                'tableName'        => '[VM_ﾒﾆｭｰ部門_項目追加]',
                'column'           => '業態CD AS 区分,ﾒﾆｭｰ部門CD AS コード,ﾒﾆｭｰ部門名称 AS 名称,販売チャネルCD',
                'order'            => '業態CD,ﾒﾆｭｰ部門CD',
                'displayTableName' => 'メニュー部門マスタ',
                'displayKubunName' => '業態CD',
            ],
            [
                'tableName'        => '[VM_店舗ﾒﾆｭｰ部門_項目追加]',
                'column'           => '店舗CD AS 区分,ﾒﾆｭｰ部門CD AS コード,ﾒﾆｭｰ部門名称 AS 名称,販売チャネルCD',
                'order'            => '店舗CD,ﾒﾆｭｰ部門CD',
                'displayTableName' => '店舗メニュー部門マスタ',
                'displayKubunName' => '店舗CD',
            ],
            [
                'tableName'        => '[VM_ﾒﾆｭｰｸﾞﾙｰﾌﾟ_項目追加]',
                'column'           => '業態CD AS 区分,ﾒﾆｭｰｸﾞﾙｰﾌﾟCD AS コード,ﾒﾆｭｰｸﾞﾙｰﾌﾟ名称 AS 名称,販売チャネルCD',
                'order'            => '業態CD,ﾒﾆｭｰｸﾞﾙｰﾌﾟCD',
                'displayTableName' => 'メニューグループマスタ',
                'displayKubunName' => '業態CD',
            ],
        ];

        //パラメータリスト作成
        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addIntValue('kigyoCode', $data['kigyoCode']);
        $parameterList = [];
        for ($idx = 0; $idx < count($ngSaleChannelCode); $idx++) {
            $parameter = 'ngSaleChannelCode_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
            $parameterList[] = ':' . $parameter;
            $parameterInfoList->addIntValue($parameter, $ngSaleChannelCode[$idx]);
        }

        foreach ($existCheckTables as $existCheckTable) {

            //SQL構築
            $sql = ' SELECT ' . $existCheckTable['column'] . ' FROM ' . $existCheckTable['tableName'];
            $sql .= ' WHERE [企業CD] = :kigyoCode ';
            $sql .= ' AND [販売チャネルCD] IN (' . implode(',', $parameterList) . ')';
            $sql .= ' ORDER BY ' . $existCheckTable['order'] . ' ,販売チャネルCD ';

            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindParameterInfoList($parameterInfoList);
            //複数項目取得
            $selectData = $stmt->selectArrayData();
            if ($selectData) {
                $ngData[] = [
                    'table'      => $existCheckTable['displayTableName'],
                    'kubunName'  => $existCheckTable['displayKubunName'],
                    'selectData' => $selectData,
                ];
            }
        }
        return $ngData;
    }

    //endregion
}
