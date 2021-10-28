<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Kaikake\Dao;

//App\Common
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Dao\Food\MControlDao;

//App\Controller

/**
 * 「買掛締」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 17.12.5  No.17_002 電子帳簿保存（s-599） 新規作成 by 松尾
 * @version  Rev 19.5.27  No.18_015 軽減税率対応(s-57) - ②受発注：入力機能 新規作成 by 松尾み
 * @version  Rev 21.10.28 No.299 【保守対応】不参加仕入先に違算が発生している不具合 by 松尾
 */
class Tkf110Dao extends BaseAspitFoodDao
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
     * [WK_買掛締仕入先明細]に対する検索条件を使用したワークデータ作成処理。
     *
     * @param string $createDateTime [WK_買掛締仕入先明細].[作成日時]
     * @param array  $criteria       検索条件
     * @return void
     * @throws AspitException DBエラー発生時
     */
    public function insertWorkBySearchCriteria(string $createDateTime, array $criteria)
    {
        // ワークテーブル内のデータ事前削除
        $this->logger->debug('Tkf110Dao->deleteWorkByKey：ワークテーブル内のデータ事前削除');
        $this->deleteWorkByKey($createDateTime);
        // 検索結果を全てワークテーブルに登録
        $this->logger->debug('Tkf110Dao->insertWorkByCriteria：検索結果を全てワークテーブルに登録');
        $this->insertWorkByCriteria($createDateTime, $criteria);
        // ワークテーブルの行番号を更新
        $this->logger->debug('Tkf110Dao->updateWorkRowNumber：ワークテーブルの行番号を更新');
        $this->updateWorkRowNumber($createDateTime);
    }

    /**
     * [WK_買掛締仕入先明細]レコード削除処理。
     *
     * @param string $createDateTime [WK_買掛締仕入先明細].[作成日時]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function deleteWorkByKey(string $createDateTime): int
    {
        //SQL構築
        $sql = <<< SQL
DELETE FROM [dbo].[WK_買掛締仕入先明細]
 WHERE [dbo].[WK_買掛締仕入先明細].[AspitID] = :aspitId
   AND [dbo].[WK_買掛締仕入先明細].[作成日時] = :createDateTime 
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //DELETE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [WK_買掛締仕入先明細]レコード登録処理
     *
     * @param string $createDateTime [WK_買掛締仕入先明細].[作成日時]
     * @param array  $criteria       検索条件
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function insertWorkByCriteria(string $createDateTime, array $criteria): int
    {
        //SQL構築
        $sql = <<< SQL
INSERT INTO [WK_買掛締仕入先明細]
       ([作成日時]
       ,[AspitID]
       ,[企業CD]
       ,[仕入先CD]
       ,[仕入先名]
       ,[違算区分]
       ,[選択区分]
       ,[締状況]
       ,[締日]
       ,[処理日時]
       ,[備考]
       ,[通知区分]
       ,[締年月日Start]
       ,[締年月日End]
       ,[締区分]
       ,[処理区分]
       )
 SELECT :createDateTime AS [作成日時]
       ,:aspitId AS [AspitID]
       ,[パラメータ].[企業CD] AS [企業CD]
       ,[M_企業仕入先].[仕入先CD]
	   ,[M_企業仕入先].[仕入先略称] [仕入先名]
	   ,CASE WHEN ([パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2)) < :ReducedTaxRateStartDay  THEN
	      CASE WHEN ISNULL([仕入伝票].[仕入金額], 0) <> ISNULL([売上伝票].[売上金額], 0) AND NOT [M_仕入先].[発注区分] IN (3, 4) THEN 1 ELSE 0 END 
	    ELSE 
	      CASE WHEN (ISNULL([仕入伝票].[違算フラグ],0) = 0 AND ISNULL([売上伝票].[違算フラグ],0) = 0) OR [M_仕入先].[発注区分] IN (3, 4) THEN 0 ELSE 1 END
	    END AS 違算区分
	   ,CASE CONVERT(VARCHAR, [パラメータ].[締区分]) + CONVERT(VARCHAR, [パラメータ].[処理区分])
        WHEN '00' THEN CASE WHEN CONVERT(VARCHAR, GETDATE(), 111) <= [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) THEN 2
                            WHEN ISNULL([最大買掛締データ].[最大買掛締年月日], CASE WHEN ISNULL([最大最小仕入伝票データ].[最小精算仕入日], '9999/99/99') < ISNULL([最大最小支払伝票データ].[最小支払日], '9999/99/99') THEN LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小仕入伝票データ].[最小精算仕入日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小仕入伝票データ].[最小精算仕入日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) ELSE LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小支払伝票データ].[最小支払日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小支払伝票データ].[最小支払日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) END) >= [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) THEN 2
                            WHEN ISNULL([最大買掛締データ].[最大買掛締年月日], CASE WHEN ISNULL([最大最小仕入伝票データ].[最小精算仕入日], '9999/99/99') < ISNULL([最大最小支払伝票データ].[最小支払日], '9999/99/99') THEN LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小仕入伝票データ].[最小精算仕入日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小仕入伝票データ].[最小精算仕入日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) ELSE LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小支払伝票データ].[最小支払日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小支払伝票データ].[最小支払日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) END) < LEFT(CONVERT(VARCHAR, DATEADD(M, -1, [パラメータ].[締年月] + '/01'), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2)
                                 AND (ISNULL([最大最小仕入伝票データ].[最大精算仕入日], '') > ISNULL([最大買掛締データ].[最大買掛締年月日], CASE WHEN ISNULL([最大最小仕入伝票データ].[最小精算仕入日], '9999/99/99') < ISNULL([最大最小支払伝票データ].[最小支払日], '9999/99/99') THEN LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小仕入伝票データ].[最小精算仕入日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小仕入伝票データ].[最小精算仕入日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) ELSE LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小支払伝票データ].[最小支払日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小支払伝票データ].[最小支払日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) END) OR ISNULL([最大最小支払伝票データ].[最大支払日], '') > ISNULL([最大買掛締データ].[最大買掛締年月日], CASE WHEN ISNULL([最大最小仕入伝票データ].[最小精算仕入日], '9999/99/99') < ISNULL([最大最小支払伝票データ].[最小支払日], '9999/99/99') THEN LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小仕入伝票データ].[最小精算仕入日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小仕入伝票データ].[最小精算仕入日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) ELSE LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小支払伝票データ].[最小支払日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小支払伝票データ].[最小支払日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) END)) THEN 2
                            WHEN ISNULL([最大買掛締データ].[最大買掛締年月日], CASE WHEN ISNULL([最大最小仕入伝票データ].[最小精算仕入日], '9999/99/99') < ISNULL([最大最小支払伝票データ].[最小支払日], '9999/99/99') THEN LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小仕入伝票データ].[最小精算仕入日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小仕入伝票データ].[最小精算仕入日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) ELSE LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小支払伝票データ].[最小支払日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小支払伝票データ].[最小支払日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) END) = LEFT(CONVERT(VARCHAR, DATEADD(M, -1, [パラメータ].[締年月] + '/01'), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) AND [M_企業仕入先].[買掛締承認区分] <> 0 AND ISNULL([最大買掛仮締データ].[最大買掛仮締年月日], '') < [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) THEN 2
                            WHEN ISNULL([最大買掛締データ].[最大買掛締年月日], CASE WHEN ISNULL([最大最小仕入伝票データ].[最小精算仕入日], '9999/99/99') < ISNULL([最大最小支払伝票データ].[最小支払日], '9999/99/99') THEN LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小仕入伝票データ].[最小精算仕入日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小仕入伝票データ].[最小精算仕入日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) ELSE LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小支払伝票データ].[最小支払日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小支払伝票データ].[最小支払日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) END) = LEFT(CONVERT(VARCHAR, DATEADD(M, -1, [パラメータ].[締年月] + '/01'), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) AND [M_企業仕入先].[買掛締承認区分] = 1 AND ISNULL([最大買掛仮締データ].[最大買掛仮締年月日], '') = [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) AND ISNULL([S_買掛仮締F].[仮締承認日時], '') = '' THEN 2
                            ELSE 0 END
        WHEN '10' THEN CASE WHEN CONVERT(VARCHAR, GETDATE(), 111) <= [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) THEN 2
                            WHEN ISNULL([最大買掛締データ].[最大買掛締年月日], CASE WHEN ISNULL([最大最小仕入伝票データ].[最小精算仕入日], '9999/99/99') < ISNULL([最大最小支払伝票データ].[最小支払日], '9999/99/99') THEN LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小仕入伝票データ].[最小精算仕入日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小仕入伝票データ].[最小精算仕入日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) ELSE LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小支払伝票データ].[最小支払日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小支払伝票データ].[最小支払日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) END) >= [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) THEN 2
                            WHEN ISNULL([最大買掛締データ].[最大買掛締年月日], CASE WHEN ISNULL([最大最小仕入伝票データ].[最小精算仕入日], '9999/99/99') < ISNULL([最大最小支払伝票データ].[最小支払日], '9999/99/99') THEN LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小仕入伝票データ].[最小精算仕入日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小仕入伝票データ].[最小精算仕入日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) ELSE LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小支払伝票データ].[最小支払日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小支払伝票データ].[最小支払日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) END) < LEFT(CONVERT(VARCHAR, DATEADD(M, -1, [パラメータ].[締年月] + '/01'), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2)
                                 AND (ISNULL([最大最小仕入伝票データ].[最大精算仕入日], '') > ISNULL([最大買掛締データ].[最大買掛締年月日], CASE WHEN ISNULL([最大最小仕入伝票データ].[最小精算仕入日], '9999/99/99') < ISNULL([最大最小支払伝票データ].[最小支払日], '9999/99/99') THEN LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小仕入伝票データ].[最小精算仕入日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小仕入伝票データ].[最小精算仕入日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) ELSE LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小支払伝票データ].[最小支払日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小支払伝票データ].[最小支払日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) END) OR ISNULL([最大最小支払伝票データ].[最大支払日], '') > ISNULL([最大買掛締データ].[最大買掛締年月日], CASE WHEN ISNULL([最大最小仕入伝票データ].[最小精算仕入日], '9999/99/99') < ISNULL([最大最小支払伝票データ].[最小支払日], '9999/99/99') THEN LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小仕入伝票データ].[最小精算仕入日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小仕入伝票データ].[最小精算仕入日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) ELSE LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小支払伝票データ].[最小支払日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小支払伝票データ].[最小支払日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) END)) THEN 2
                            WHEN ISNULL([最大買掛仮締データ].[最大買掛仮締年月日], '') >= [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) AND [M_企業仕入先].[買掛締承認区分] = 1 AND ISNULL([S_買掛仮締F].[仮締承認日時], '') <> '' THEN 2
                            WHEN ISNULL([最大買掛仮締データ].[最大買掛仮締年月日], '') >= [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) THEN 2
                            ELSE 0 END
        WHEN '11' THEN CASE WHEN ISNULL([最大買掛仮締データ].[最大買掛仮締年月日], '') < [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) THEN 2
                            WHEN ISNULL([最大買掛締データ].[最大買掛締年月日], CASE WHEN ISNULL([最大最小仕入伝票データ].[最小精算仕入日], '9999/99/99') < ISNULL([最大最小支払伝票データ].[最小支払日], '9999/99/99') THEN LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小仕入伝票データ].[最小精算仕入日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小仕入伝票データ].[最小精算仕入日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) ELSE LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小支払伝票データ].[最小支払日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小支払伝票データ].[最小支払日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) END) >= [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) THEN 2
                            ELSE 0 END
        WHEN '01' THEN CASE WHEN ISNULL([最大買掛締データ].[最大買掛締年月日], CASE WHEN ISNULL([最大最小仕入伝票データ].[最小精算仕入日], '9999/99/99') < ISNULL([最大最小支払伝票データ].[最小支払日], '9999/99/99') THEN LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小仕入伝票データ].[最小精算仕入日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小仕入伝票データ].[最小精算仕入日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) ELSE LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小支払伝票データ].[最小支払日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小支払伝票データ].[最小支払日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) END) < [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) THEN 2
                            WHEN ISNULL([最大買掛締データ].[最大買掛締年月日], CASE WHEN ISNULL([最大最小仕入伝票データ].[最小精算仕入日], '9999/99/99') < ISNULL([最大最小支払伝票データ].[最小支払日], '9999/99/99') THEN LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小仕入伝票データ].[最小精算仕入日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小仕入伝票データ].[最小精算仕入日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) ELSE LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小支払伝票データ].[最小支払日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小支払伝票データ].[最小支払日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) END) > [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) AND [パラメータ].[在庫締年月日] < [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) THEN 2
                            WHEN LEFT(CONVERT(VARCHAR, DATEADD(M, 1, [パラメータ].[締年月] + '/01'), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) = [最大買掛仮締データ].[最大買掛仮締年月日] AND [パラメータ].[在庫締年月日] < [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) THEN 2
                            WHEN [パラメータ].[在庫締年月日] >= [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) THEN 2
                            ELSE 0 END
        END AS [選択区分]
	   ,CASE CONVERT(VARCHAR, [パラメータ].[締区分]) + CONVERT(VARCHAR, [パラメータ].[処理区分])
        WHEN '00' THEN CASE WHEN CONVERT(VARCHAR, GETDATE(), 111) <= [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) THEN ''
                            WHEN ISNULL([最大買掛締データ].[最大買掛締年月日], CASE WHEN ISNULL([最大最小仕入伝票データ].[最小精算仕入日], '9999/99/99') < ISNULL([最大最小支払伝票データ].[最小支払日], '9999/99/99') THEN LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小仕入伝票データ].[最小精算仕入日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小仕入伝票データ].[最小精算仕入日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) ELSE LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小支払伝票データ].[最小支払日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小支払伝票データ].[最小支払日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) END) >= [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) THEN '締済'
                            WHEN ISNULL([最大買掛締データ].[最大買掛締年月日], CASE WHEN ISNULL([最大最小仕入伝票データ].[最小精算仕入日], '9999/99/99') < ISNULL([最大最小支払伝票データ].[最小支払日], '9999/99/99') THEN LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小仕入伝票データ].[最小精算仕入日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小仕入伝票データ].[最小精算仕入日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) ELSE LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小支払伝票データ].[最小支払日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小支払伝票データ].[最小支払日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) END) < LEFT(CONVERT(VARCHAR, DATEADD(M, -1, [パラメータ].[締年月] + '/01'), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2)
                                 AND (ISNULL([最大最小仕入伝票データ].[最大精算仕入日], '') > ISNULL([最大買掛締データ].[最大買掛締年月日], CASE WHEN ISNULL([最大最小仕入伝票データ].[最小精算仕入日], '9999/99/99') < ISNULL([最大最小支払伝票データ].[最小支払日], '9999/99/99') THEN LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小仕入伝票データ].[最小精算仕入日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小仕入伝票データ].[最小精算仕入日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) ELSE LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小支払伝票データ].[最小支払日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小支払伝票データ].[最小支払日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) END) OR ISNULL([最大最小支払伝票データ].[最大支払日], '') > ISNULL([最大買掛締データ].[最大買掛締年月日], CASE WHEN ISNULL([最大最小仕入伝票データ].[最小精算仕入日], '9999/99/99') < ISNULL([最大最小支払伝票データ].[最小支払日], '9999/99/99') THEN LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小仕入伝票データ].[最小精算仕入日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小仕入伝票データ].[最小精算仕入日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) ELSE LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小支払伝票データ].[最小支払日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小支払伝票データ].[最小支払日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) END)) THEN '前月無'
                            WHEN ISNULL([最大買掛締データ].[最大買掛締年月日], CASE WHEN ISNULL([最大最小仕入伝票データ].[最小精算仕入日], '9999/99/99') < ISNULL([最大最小支払伝票データ].[最小支払日], '9999/99/99') THEN LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小仕入伝票データ].[最小精算仕入日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小仕入伝票データ].[最小精算仕入日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) ELSE LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小支払伝票データ].[最小支払日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小支払伝票データ].[最小支払日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) END) = LEFT(CONVERT(VARCHAR, DATEADD(M, -1, [パラメータ].[締年月] + '/01'), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) AND [M_企業仕入先].[買掛締承認区分] <> 0 AND ISNULL([最大買掛仮締データ].[最大買掛仮締年月日], '') < [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) THEN '仮締未'
                            WHEN ISNULL([最大買掛締データ].[最大買掛締年月日], CASE WHEN ISNULL([最大最小仕入伝票データ].[最小精算仕入日], '9999/99/99') < ISNULL([最大最小支払伝票データ].[最小支払日], '9999/99/99') THEN LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小仕入伝票データ].[最小精算仕入日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小仕入伝票データ].[最小精算仕入日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) ELSE LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小支払伝票データ].[最小支払日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小支払伝票データ].[最小支払日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) END) = LEFT(CONVERT(VARCHAR, DATEADD(M, -1, [パラメータ].[締年月] + '/01'), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) AND [M_企業仕入先].[買掛締承認区分] = 1 AND ISNULL([最大買掛仮締データ].[最大買掛仮締年月日], '') = [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) AND ISNULL([S_買掛仮締F].[仮締承認日時], '') = '' THEN '未承認'
                            ELSE '' END
        WHEN '10' THEN CASE WHEN CONVERT(VARCHAR, GETDATE(), 111) <= [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) THEN ''
                            WHEN ISNULL([最大買掛締データ].[最大買掛締年月日], CASE WHEN ISNULL([最大最小仕入伝票データ].[最小精算仕入日], '9999/99/99') < ISNULL([最大最小支払伝票データ].[最小支払日], '9999/99/99') THEN LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小仕入伝票データ].[最小精算仕入日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小仕入伝票データ].[最小精算仕入日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) ELSE LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小支払伝票データ].[最小支払日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小支払伝票データ].[最小支払日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) END) >= [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) THEN '締済'
                            WHEN ISNULL([最大買掛締データ].[最大買掛締年月日], CASE WHEN ISNULL([最大最小仕入伝票データ].[最小精算仕入日], '9999/99/99') < ISNULL([最大最小支払伝票データ].[最小支払日], '9999/99/99') THEN LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小仕入伝票データ].[最小精算仕入日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小仕入伝票データ].[最小精算仕入日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) ELSE LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小支払伝票データ].[最小支払日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小支払伝票データ].[最小支払日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) END) < LEFT(CONVERT(VARCHAR, DATEADD(M, -1, [パラメータ].[締年月] + '/01'), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2)
                                 AND (ISNULL([最大最小仕入伝票データ].[最大精算仕入日], '') > ISNULL([最大買掛締データ].[最大買掛締年月日], CASE WHEN ISNULL([最大最小仕入伝票データ].[最小精算仕入日], '9999/99/99') < ISNULL([最大最小支払伝票データ].[最小支払日], '9999/99/99') THEN LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小仕入伝票データ].[最小精算仕入日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小仕入伝票データ].[最小精算仕入日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) ELSE LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小支払伝票データ].[最小支払日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小支払伝票データ].[最小支払日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) END) OR ISNULL([最大最小支払伝票データ].[最大支払日], '') > ISNULL([最大買掛締データ].[最大買掛締年月日], CASE WHEN ISNULL([最大最小仕入伝票データ].[最小精算仕入日], '9999/99/99') < ISNULL([最大最小支払伝票データ].[最小支払日], '9999/99/99') THEN LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小仕入伝票データ].[最小精算仕入日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小仕入伝票データ].[最小精算仕入日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) ELSE LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小支払伝票データ].[最小支払日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小支払伝票データ].[最小支払日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) END)) THEN '前月無'
                            WHEN ISNULL([最大買掛仮締データ].[最大買掛仮締年月日], '') >= [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) AND [M_企業仕入先].[買掛締承認区分] = 1 AND ISNULL([S_買掛仮締F].[仮締承認日時], '') <> '' THEN '承認済'
                            WHEN ISNULL([最大買掛仮締データ].[最大買掛仮締年月日], '') >= [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) THEN '仮締済'
                            ELSE '' END
        WHEN '11' THEN CASE WHEN ISNULL([最大買掛仮締データ].[最大買掛仮締年月日], '') < [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) THEN '未締'
                            WHEN ISNULL([最大買掛締データ].[最大買掛締年月日], CASE WHEN ISNULL([最大最小仕入伝票データ].[最小精算仕入日], '9999/99/99') < ISNULL([最大最小支払伝票データ].[最小支払日], '9999/99/99') THEN LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小仕入伝票データ].[最小精算仕入日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小仕入伝票データ].[最小精算仕入日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) ELSE LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小支払伝票データ].[最小支払日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小支払伝票データ].[最小支払日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) END) >= [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) THEN '締済'
                            ELSE '' END
        WHEN '01' THEN CASE WHEN ISNULL([最大買掛締データ].[最大買掛締年月日], CASE WHEN ISNULL([最大最小仕入伝票データ].[最小精算仕入日], '9999/99/99') < ISNULL([最大最小支払伝票データ].[最小支払日], '9999/99/99') THEN LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小仕入伝票データ].[最小精算仕入日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小仕入伝票データ].[最小精算仕入日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) ELSE LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小支払伝票データ].[最小支払日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小支払伝票データ].[最小支払日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) END) < [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) THEN '未締'
                            WHEN ISNULL([最大買掛締データ].[最大買掛締年月日], CASE WHEN ISNULL([最大最小仕入伝票データ].[最小精算仕入日], '9999/99/99') < ISNULL([最大最小支払伝票データ].[最小支払日], '9999/99/99') THEN LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小仕入伝票データ].[最小精算仕入日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小仕入伝票データ].[最小精算仕入日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) ELSE LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小支払伝票データ].[最小支払日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小支払伝票データ].[最小支払日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) END) > [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) AND [パラメータ].[在庫締年月日] < [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) THEN '締済'
                            WHEN LEFT(CONVERT(VARCHAR, DATEADD(M, 1, [パラメータ].[締年月] + '/01'), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) = [最大買掛仮締データ].[最大買掛仮締年月日] AND [パラメータ].[在庫締年月日] < [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) THEN '仮締済'
                            WHEN [パラメータ].[在庫締年月日] >= [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) THEN '在庫締済'
                            ELSE '' END
        END AS [締状況]
	   ,[M_企業仕入先].[締日]
	   ,CASE CONVERT(VARCHAR, [パラメータ].[締区分]) + CONVERT(VARCHAR, [パラメータ].[処理区分])
        WHEN '00' THEN CASE WHEN CONVERT(VARCHAR, GETDATE(), 111) <= [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) THEN ''
                            WHEN ISNULL([最大買掛締データ].[最大買掛締年月日], CASE WHEN ISNULL([最大最小仕入伝票データ].[最小精算仕入日], '9999/99/99') < ISNULL([最大最小支払伝票データ].[最小支払日], '9999/99/99') THEN LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小仕入伝票データ].[最小精算仕入日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小仕入伝票データ].[最小精算仕入日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) ELSE LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小支払伝票データ].[最小支払日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小支払伝票データ].[最小支払日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) END) >= [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) THEN ISNULL([S_買掛締F].[更新日付], '')
                            ELSE '' END
        WHEN '10' THEN CASE WHEN CONVERT(VARCHAR, GETDATE(), 111) <= [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) THEN ''
                            WHEN ISNULL([最大買掛締データ].[最大買掛締年月日], CASE WHEN ISNULL([最大最小仕入伝票データ].[最小精算仕入日], '9999/99/99') < ISNULL([最大最小支払伝票データ].[最小支払日], '9999/99/99') THEN LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小仕入伝票データ].[最小精算仕入日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小仕入伝票データ].[最小精算仕入日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) ELSE LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小支払伝票データ].[最小支払日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小支払伝票データ].[最小支払日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) END) >= [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) THEN ISNULL([S_買掛締F].[更新日付], '')
                            WHEN ISNULL([最大買掛締データ].[最大買掛締年月日], CASE WHEN ISNULL([最大最小仕入伝票データ].[最小精算仕入日], '9999/99/99') < ISNULL([最大最小支払伝票データ].[最小支払日], '9999/99/99') THEN LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小仕入伝票データ].[最小精算仕入日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小仕入伝票データ].[最小精算仕入日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) ELSE LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小支払伝票データ].[最小支払日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小支払伝票データ].[最小支払日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) END) < LEFT(CONVERT(VARCHAR, DATEADD(M, -1, [パラメータ].[締年月] + '/01'), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2)
                                 AND (ISNULL([最大最小仕入伝票データ].[最大精算仕入日], '') > ISNULL([最大買掛締データ].[最大買掛締年月日], CASE WHEN ISNULL([最大最小仕入伝票データ].[最小精算仕入日], '9999/99/99') < ISNULL([最大最小支払伝票データ].[最小支払日], '9999/99/99') THEN LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小仕入伝票データ].[最小精算仕入日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小仕入伝票データ].[最小精算仕入日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) ELSE LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小支払伝票データ].[最小支払日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小支払伝票データ].[最小支払日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) END) OR ISNULL([最大最小支払伝票データ].[最大支払日], '') > ISNULL([最大買掛締データ].[最大買掛締年月日], CASE WHEN ISNULL([最大最小仕入伝票データ].[最小精算仕入日], '9999/99/99') < ISNULL([最大最小支払伝票データ].[最小支払日], '9999/99/99') THEN LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小仕入伝票データ].[最小精算仕入日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小仕入伝票データ].[最小精算仕入日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) ELSE LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小支払伝票データ].[最小支払日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小支払伝票データ].[最小支払日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) END)) THEN ''
                            WHEN ISNULL([最大買掛仮締データ].[最大買掛仮締年月日], '') >= [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) AND [M_企業仕入先].[買掛締承認区分] = 1 AND ISNULL([S_買掛仮締F].[仮締承認日時], '') <> '' THEN ISNULL([S_買掛仮締F].[仮締承認日時], '')
                            WHEN ISNULL([最大買掛仮締データ].[最大買掛仮締年月日], '') >= [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) THEN ISNULL([S_買掛仮締F].[仮締処理日時], '')
                            ELSE '' END
        ELSE ''
        END AS [処理日時]
	   ,CASE CONVERT(VARCHAR, [パラメータ].[締区分]) + CONVERT(VARCHAR, [パラメータ].[処理区分])
        WHEN '00' THEN CASE WHEN CONVERT(VARCHAR, GETDATE(), 111) <= [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) THEN '当日を含む締年月の処理は行えません'
                            WHEN ISNULL([最大買掛締データ].[最大買掛締年月日], '') >= [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) THEN ISNULL([買掛締め管理データ].[処理ﾒｯｾｰｼﾞ], '')
                            WHEN ISNULL([最大買掛締データ].[最大買掛締年月日], CASE WHEN ISNULL([最大最小仕入伝票データ].[最小精算仕入日], '9999/99/99') < ISNULL([最大最小支払伝票データ].[最小支払日], '9999/99/99') THEN LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小仕入伝票データ].[最小精算仕入日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小仕入伝票データ].[最小精算仕入日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) ELSE LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小支払伝票データ].[最小支払日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小支払伝票データ].[最小支払日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) END) < LEFT(CONVERT(VARCHAR, DATEADD(M, -1, [パラメータ].[締年月] + '/01'), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2)
                                 AND (ISNULL([最大最小仕入伝票データ].[最大精算仕入日], '') > ISNULL([最大買掛締データ].[最大買掛締年月日], CASE WHEN ISNULL([最大最小仕入伝票データ].[最小精算仕入日], '9999/99/99') < ISNULL([最大最小支払伝票データ].[最小支払日], '9999/99/99') THEN LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小仕入伝票データ].[最小精算仕入日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小仕入伝票データ].[最小精算仕入日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) ELSE LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小支払伝票データ].[最小支払日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小支払伝票データ].[最小支払日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) END) OR ISNULL([最大最小支払伝票データ].[最大支払日], '') > ISNULL([最大買掛締データ].[最大買掛締年月日], CASE WHEN ISNULL([最大最小仕入伝票データ].[最小精算仕入日], '9999/99/99') < ISNULL([最大最小支払伝票データ].[最小支払日], '9999/99/99') THEN LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小仕入伝票データ].[最小精算仕入日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小仕入伝票データ].[最小精算仕入日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) ELSE LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小支払伝票データ].[最小支払日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小支払伝票データ].[最小支払日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) END)) THEN CASE WHEN ISNULL([最大買掛締データ].[最大買掛締年月日], '') = '' THEN CASE WHEN ISNULL([最大最小仕入伝票データ].[最小精算仕入日], '9999/99/99') < ISNULL([最大最小支払伝票データ].[最小支払日], '9999/99/99') THEN '買掛締処理は一度も行われていません。（最小精算仕入日：' + ISNULL([最大最小仕入伝票データ].[最小精算仕入日], '') + '）' ELSE '買掛締処理は一度も行われていません。（最小支払日：' + ISNULL([最大最小支払伝票データ].[最小支払日], '') + '）' END ELSE '最終買掛締日：' + ISNULL(LEFT([最大買掛締データ].[最大買掛締年月日], 4), '') + '年' + ISNULL(SUBSTRING([最大買掛締データ].[最大買掛締年月日], 6, 2), '') + '月度' END
                            WHEN ISNULL([最大買掛締データ].[最大買掛締年月日], CASE WHEN ISNULL([最大最小仕入伝票データ].[最小精算仕入日], '9999/99/99') < ISNULL([最大最小支払伝票データ].[最小支払日], '9999/99/99') THEN LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小仕入伝票データ].[最小精算仕入日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小仕入伝票データ].[最小精算仕入日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) ELSE LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小支払伝票データ].[最小支払日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小支払伝票データ].[最小支払日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) END) = LEFT(CONVERT(VARCHAR, DATEADD(M, -1, [パラメータ].[締年月] + '/01'), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) AND [M_企業仕入先].[買掛締承認区分] <> 0 AND ISNULL([最大買掛仮締データ].[最大買掛仮締年月日], '') < [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) THEN '仮締処理を行ってください。'
                            WHEN ISNULL([最大買掛締データ].[最大買掛締年月日], CASE WHEN ISNULL([最大最小仕入伝票データ].[最小精算仕入日], '9999/99/99') < ISNULL([最大最小支払伝票データ].[最小支払日], '9999/99/99') THEN LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小仕入伝票データ].[最小精算仕入日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小仕入伝票データ].[最小精算仕入日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) ELSE LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小支払伝票データ].[最小支払日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小支払伝票データ].[最小支払日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) END) = LEFT(CONVERT(VARCHAR, DATEADD(M, -1, [パラメータ].[締年月] + '/01'), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) AND [M_企業仕入先].[買掛締承認区分] = 1 AND ISNULL([最大買掛仮締データ].[最大買掛仮締年月日], '') = [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) AND ISNULL([S_買掛仮締F].[仮締承認日時], '') = '' THEN '仕入先へ承認処理を依頼してください。'
                            ELSE '' END
        WHEN '10' THEN CASE WHEN CONVERT(VARCHAR, GETDATE(), 111) <= [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) THEN '当日を含む締年月の処理は行えません'
                            WHEN ISNULL([最大買掛締データ].[最大買掛締年月日], CASE WHEN ISNULL([最大最小仕入伝票データ].[最小精算仕入日], '9999/99/99') < ISNULL([最大最小支払伝票データ].[最小支払日], '9999/99/99') THEN LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小仕入伝票データ].[最小精算仕入日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小仕入伝票データ].[最小精算仕入日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) ELSE LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小支払伝票データ].[最小支払日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小支払伝票データ].[最小支払日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) END) >= [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) THEN ISNULL([買掛締め管理データ].[処理ﾒｯｾｰｼﾞ], '')
                            WHEN ISNULL([最大買掛締データ].[最大買掛締年月日], CASE WHEN ISNULL([最大最小仕入伝票データ].[最小精算仕入日], '9999/99/99') < ISNULL([最大最小支払伝票データ].[最小支払日], '9999/99/99') THEN LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小仕入伝票データ].[最小精算仕入日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小仕入伝票データ].[最小精算仕入日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) ELSE LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小支払伝票データ].[最小支払日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小支払伝票データ].[最小支払日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) END) < LEFT(CONVERT(VARCHAR, DATEADD(M, -1, [パラメータ].[締年月] + '/01'), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2)
                                 AND (ISNULL([最大最小仕入伝票データ].[最大精算仕入日], '') > ISNULL([最大買掛締データ].[最大買掛締年月日], CASE WHEN ISNULL([最大最小仕入伝票データ].[最小精算仕入日], '9999/99/99') < ISNULL([最大最小支払伝票データ].[最小支払日], '9999/99/99') THEN LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小仕入伝票データ].[最小精算仕入日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小仕入伝票データ].[最小精算仕入日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) ELSE LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小支払伝票データ].[最小支払日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小支払伝票データ].[最小支払日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) END) OR ISNULL([最大最小支払伝票データ].[最大支払日], '') > ISNULL([最大買掛締データ].[最大買掛締年月日], CASE WHEN ISNULL([最大最小仕入伝票データ].[最小精算仕入日], '9999/99/99') < ISNULL([最大最小支払伝票データ].[最小支払日], '9999/99/99') THEN LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小仕入伝票データ].[最小精算仕入日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小仕入伝票データ].[最小精算仕入日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) ELSE LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小支払伝票データ].[最小支払日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小支払伝票データ].[最小支払日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) END)) THEN CASE WHEN ISNULL([最大買掛締データ].[最大買掛締年月日], '') = '' THEN '買掛締処理は一度も行われていません。（最小精算仕入日：' + ISNULL([最大最小仕入伝票データ].[最小精算仕入日], '') + '）' ELSE '最終買掛締日：' + ISNULL(LEFT([最大買掛締データ].[最大買掛締年月日], 4), '') + '年' + ISNULL(SUBSTRING([最大買掛締データ].[最大買掛締年月日], 6, 2), '') + '月度' END
                            WHEN ISNULL([最大買掛仮締データ].[最大買掛仮締年月日], '') >= [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) AND [M_企業仕入先].[買掛締承認区分] = 1 AND ISNULL([S_買掛仮締F].[仮締承認日時], '') <> '' THEN '仕入先の承認処理済みです。'
                            WHEN ISNULL([最大買掛仮締データ].[最大買掛仮締年月日], '') >= [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) THEN ISNULL([買掛仮締め管理データ].[処理ﾒｯｾｰｼﾞ], '')
                            ELSE '' END
        WHEN '11' THEN CASE WHEN ISNULL([最大買掛仮締データ].[最大買掛仮締年月日], '') < [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) THEN '買掛仮締め処理が行われていません。'
                            WHEN ISNULL([最大買掛締データ].[最大買掛締年月日], CASE WHEN ISNULL([最大最小仕入伝票データ].[最小精算仕入日], '9999/99/99') < ISNULL([最大最小支払伝票データ].[最小支払日], '9999/99/99') THEN LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小仕入伝票データ].[最小精算仕入日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小仕入伝票データ].[最小精算仕入日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) ELSE LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小支払伝票データ].[最小支払日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小支払伝票データ].[最小支払日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) END) >= [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) THEN '最終買掛締日：' + ISNULL(LEFT([最大買掛締データ].[最大買掛締年月日], 4), '') + '年' + ISNULL(SUBSTRING([最大買掛締データ].[最大買掛締年月日], 6, 2), '') + '月度'
                            ELSE '' END
        WHEN '01' THEN CASE WHEN ISNULL([最大買掛締データ].[最大買掛締年月日], CASE WHEN ISNULL([最大最小仕入伝票データ].[最小精算仕入日], '9999/99/99') < ISNULL([最大最小支払伝票データ].[最小支払日], '9999/99/99') THEN LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小仕入伝票データ].[最小精算仕入日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小仕入伝票データ].[最小精算仕入日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) ELSE LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小支払伝票データ].[最小支払日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小支払伝票データ].[最小支払日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) END) < [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) THEN '買掛締め処理が行われていません。'
                            WHEN ISNULL([最大買掛締データ].[最大買掛締年月日], CASE WHEN ISNULL([最大最小仕入伝票データ].[最小精算仕入日], '9999/99/99') < ISNULL([最大最小支払伝票データ].[最小支払日], '9999/99/99') THEN LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小仕入伝票データ].[最小精算仕入日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小仕入伝票データ].[最小精算仕入日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) ELSE LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小支払伝票データ].[最小支払日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小支払伝票データ].[最小支払日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) END) > [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) AND [パラメータ].[在庫締年月日] < [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) THEN '最終買掛締日：' + ISNULL(LEFT([最大買掛締データ].[最大買掛締年月日], 4), '') + '年' + ISNULL(SUBSTRING([最大買掛締データ].[最大買掛締年月日], 6, 2), '') + '月度'
                            WHEN LEFT(CONVERT(VARCHAR, DATEADD(M, 1, [パラメータ].[締年月] + '/01'), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) = [最大買掛仮締データ].[最大買掛仮締年月日] AND [パラメータ].[在庫締年月日] < [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) THEN '最終買掛仮締日：' + ISNULL(LEFT([最大買掛仮締データ].[最大買掛仮締年月日], 4), '') + '年' + ISNULL(SUBSTRING([最大買掛仮締データ].[最大買掛仮締年月日], 6, 2), '') + '月度'
                            WHEN [パラメータ].[在庫締年月日] >= [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) THEN '在庫締年月：' + ISNULL(LEFT([最大買掛締データ].[最大買掛締年月日], 4), '') + '年' + ISNULL(SUBSTRING([最大買掛締データ].[最大買掛締年月日], 6, 2), '') + '月度'
                            ELSE '' END
        END AS [備考]
	   ,CASE CONVERT(VARCHAR, [パラメータ].[締区分]) + CONVERT(VARCHAR, [パラメータ].[処理区分])
        WHEN '00' THEN CASE WHEN CONVERT(VARCHAR, GETDATE(), 111) <= [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) THEN 2
                            WHEN ISNULL([最大買掛締データ].[最大買掛締年月日], CASE WHEN ISNULL([最大最小仕入伝票データ].[最小精算仕入日], '9999/99/99') < ISNULL([最大最小支払伝票データ].[最小支払日], '9999/99/99') THEN LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小仕入伝票データ].[最小精算仕入日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小仕入伝票データ].[最小精算仕入日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) ELSE LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小支払伝票データ].[最小支払日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小支払伝票データ].[最小支払日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) END) >= [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) THEN 2
                            WHEN ISNULL([最大買掛締データ].[最大買掛締年月日], CASE WHEN ISNULL([最大最小仕入伝票データ].[最小精算仕入日], '9999/99/99') < ISNULL([最大最小支払伝票データ].[最小支払日], '9999/99/99') THEN LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小仕入伝票データ].[最小精算仕入日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小仕入伝票データ].[最小精算仕入日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) ELSE LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小支払伝票データ].[最小支払日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小支払伝票データ].[最小支払日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) END) < LEFT(CONVERT(VARCHAR, DATEADD(M, -1, [パラメータ].[締年月] + '/01'), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2)
                                 AND (ISNULL([最大最小仕入伝票データ].[最大精算仕入日], '') > ISNULL([最大買掛締データ].[最大買掛締年月日], CASE WHEN ISNULL([最大最小仕入伝票データ].[最小精算仕入日], '9999/99/99') < ISNULL([最大最小支払伝票データ].[最小支払日], '9999/99/99') THEN LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小仕入伝票データ].[最小精算仕入日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小仕入伝票データ].[最小精算仕入日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) ELSE LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小支払伝票データ].[最小支払日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小支払伝票データ].[最小支払日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) END) OR ISNULL([最大最小支払伝票データ].[最大支払日], '') > ISNULL([最大買掛締データ].[最大買掛締年月日], CASE WHEN ISNULL([最大最小仕入伝票データ].[最小精算仕入日], '9999/99/99') < ISNULL([最大最小支払伝票データ].[最小支払日], '9999/99/99') THEN LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小仕入伝票データ].[最小精算仕入日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小仕入伝票データ].[最小精算仕入日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) ELSE LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小支払伝票データ].[最小支払日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小支払伝票データ].[最小支払日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) END)) THEN 2
                            WHEN ISNULL([最大買掛締データ].[最大買掛締年月日], CASE WHEN ISNULL([最大最小仕入伝票データ].[最小精算仕入日], '9999/99/99') < ISNULL([最大最小支払伝票データ].[最小支払日], '9999/99/99') THEN LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小仕入伝票データ].[最小精算仕入日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小仕入伝票データ].[最小精算仕入日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) ELSE LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小支払伝票データ].[最小支払日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小支払伝票データ].[最小支払日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) END) = LEFT(CONVERT(VARCHAR, DATEADD(M, -1, [パラメータ].[締年月] + '/01'), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) AND [M_企業仕入先].[買掛締承認区分] <> 0 AND ISNULL([最大買掛仮締データ].[最大買掛仮締年月日], '') < [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) THEN 2
                            WHEN ISNULL([最大買掛締データ].[最大買掛締年月日], CASE WHEN ISNULL([最大最小仕入伝票データ].[最小精算仕入日], '9999/99/99') < ISNULL([最大最小支払伝票データ].[最小支払日], '9999/99/99') THEN LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小仕入伝票データ].[最小精算仕入日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小仕入伝票データ].[最小精算仕入日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) ELSE LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小支払伝票データ].[最小支払日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小支払伝票データ].[最小支払日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) END) = LEFT(CONVERT(VARCHAR, DATEADD(M, -1, [パラメータ].[締年月] + '/01'), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) AND [M_企業仕入先].[買掛締承認区分] = 1 AND ISNULL([最大買掛仮締データ].[最大買掛仮締年月日], '') = [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) AND ISNULL([S_買掛仮締F].[仮締承認日時], '') = '' THEN 2
                            ELSE 0 END
        WHEN '10' THEN CASE WHEN CONVERT(VARCHAR, GETDATE(), 111) <= [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) THEN 2
                            WHEN ISNULL([最大買掛締データ].[最大買掛締年月日], CASE WHEN ISNULL([最大最小仕入伝票データ].[最小精算仕入日], '9999/99/99') < ISNULL([最大最小支払伝票データ].[最小支払日], '9999/99/99') THEN LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小仕入伝票データ].[最小精算仕入日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小仕入伝票データ].[最小精算仕入日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) ELSE LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小支払伝票データ].[最小支払日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小支払伝票データ].[最小支払日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) END) >= [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) THEN 2
                            WHEN ISNULL([最大買掛締データ].[最大買掛締年月日], CASE WHEN ISNULL([最大最小仕入伝票データ].[最小精算仕入日], '9999/99/99') < ISNULL([最大最小支払伝票データ].[最小支払日], '9999/99/99') THEN LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小仕入伝票データ].[最小精算仕入日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小仕入伝票データ].[最小精算仕入日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) ELSE LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小支払伝票データ].[最小支払日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小支払伝票データ].[最小支払日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) END) < LEFT(CONVERT(VARCHAR, DATEADD(M, -1, [パラメータ].[締年月] + '/01'), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2)
                                 AND (ISNULL([最大最小仕入伝票データ].[最大精算仕入日], '') > ISNULL([最大買掛締データ].[最大買掛締年月日], CASE WHEN ISNULL([最大最小仕入伝票データ].[最小精算仕入日], '9999/99/99') < ISNULL([最大最小支払伝票データ].[最小支払日], '9999/99/99') THEN LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小仕入伝票データ].[最小精算仕入日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小仕入伝票データ].[最小精算仕入日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) ELSE LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小支払伝票データ].[最小支払日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小支払伝票データ].[最小支払日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) END) OR ISNULL([最大最小支払伝票データ].[最大支払日], '') > ISNULL([最大買掛締データ].[最大買掛締年月日], CASE WHEN ISNULL([最大最小仕入伝票データ].[最小精算仕入日], '9999/99/99') < ISNULL([最大最小支払伝票データ].[最小支払日], '9999/99/99') THEN LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小仕入伝票データ].[最小精算仕入日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小仕入伝票データ].[最小精算仕入日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) ELSE LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小支払伝票データ].[最小支払日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小支払伝票データ].[最小支払日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) END)) THEN 2
                            WHEN ISNULL([最大買掛仮締データ].[最大買掛仮締年月日], '') >= [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) AND [M_企業仕入先].[買掛締承認区分] = 1 AND ISNULL([S_買掛仮締F].[仮締承認日時], '') <> '' THEN 2
                            WHEN ISNULL([最大買掛仮締データ].[最大買掛仮締年月日], '') >= [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) THEN 2
                            ELSE 0 END
        WHEN '11' THEN CASE WHEN ISNULL([最大買掛仮締データ].[最大買掛仮締年月日], '') < [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) THEN 2
                            WHEN ISNULL([最大買掛締データ].[最大買掛締年月日], CASE WHEN ISNULL([最大最小仕入伝票データ].[最小精算仕入日], '9999/99/99') < ISNULL([最大最小支払伝票データ].[最小支払日], '9999/99/99') THEN LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小仕入伝票データ].[最小精算仕入日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小仕入伝票データ].[最小精算仕入日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) ELSE LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小支払伝票データ].[最小支払日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小支払伝票データ].[最小支払日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) END) >= [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) THEN 2
                            ELSE 0 END
        WHEN '01' THEN CASE WHEN ISNULL([最大買掛締データ].[最大買掛締年月日], CASE WHEN ISNULL([最大最小仕入伝票データ].[最小精算仕入日], '9999/99/99') < ISNULL([最大最小支払伝票データ].[最小支払日], '9999/99/99') THEN LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小仕入伝票データ].[最小精算仕入日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小仕入伝票データ].[最小精算仕入日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) ELSE LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小支払伝票データ].[最小支払日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小支払伝票データ].[最小支払日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) END) < [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) THEN 2
                            WHEN ISNULL([最大買掛締データ].[最大買掛締年月日], CASE WHEN ISNULL([最大最小仕入伝票データ].[最小精算仕入日], '9999/99/99') < ISNULL([最大最小支払伝票データ].[最小支払日], '9999/99/99') THEN LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小仕入伝票データ].[最小精算仕入日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小仕入伝票データ].[最小精算仕入日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) ELSE LEFT(CONVERT(VARCHAR, DATEADD(M, CASE WHEN RIGHT([最大最小支払伝票データ].[最小支払日], 2) <= [M_企業仕入先].[締日] THEN -1 ELSE 0 END, [最大最小支払伝票データ].[最小支払日]), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) END) > [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) AND [パラメータ].[在庫締年月日] < [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) THEN 2
                            WHEN LEFT(CONVERT(VARCHAR, DATEADD(M, 1, [パラメータ].[締年月] + '/01'), 111), 8) + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) = [最大買掛仮締データ].[最大買掛仮締年月日] AND [パラメータ].[在庫締年月日] < [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) THEN 2
                            WHEN [パラメータ].[在庫締年月日] >= [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) THEN 2
                            ELSE 0 END
        END AS [通知区分]
       ,CASE [M_企業仕入先].[締日]
        WHEN 99 THEN [パラメータ].[締年月] + '/01'
                ELSE CONVERT(VARCHAR, DATEADD(D, 1, DATEADD(M, -1, [パラメータ].[締年月] + '/' + CONVERT(VARCHAR, [M_企業仕入先].[締日]))), 111)
        END AS [締年月Start]
	   ,[パラメータ].[締年月] + '/' + RIGHT('0'+ CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) AS [締年月日End]
	   ,[パラメータ].[締区分] AS [締区分]
       ,[パラメータ].[処理区分] AS [処理区分]
   FROM [M_企業仕入先] WITH(NOLOCK)
  INNER JOIN [M_仕入先] WITH(NOLOCK)
     ON [M_仕入先].[仕入先CD] = [M_企業仕入先].[仕入先CD]
  INNER JOIN (SELECT :paramShimeYM AS [締年月]
                    ,:paramKigyoCode AS [企業CD]
                    ,:paramZaikoShimeYMD AS [在庫締年月日]
                    ,:paramShimeKubun AS [締区分]
                    ,:paramShoriKubun AS [処理区分]) AS [パラメータ]
     ON [パラメータ].[企業CD] = [M_企業仕入先].[企業CD]
   LEFT JOIN (	---------------------------------最終買掛締取得
 	   SELECT [S_買掛締F].[企業CD]
 	         ,[S_買掛締F].[仕入先CD]
 			 ,MAX([買掛締年月日]) AS 最大買掛締年月日
 		 FROM [S_買掛締F] WITH(NOLOCK)
 		INNER JOIN [M_企業仕入先] WITH(NOLOCK)
 		   ON [S_買掛締F].[企業CD] = [M_企業仕入先].[企業CD]
 		  AND [S_買掛締F].[仕入先CD] = [M_企業仕入先].[仕入先CD]
 		WHERE [S_買掛締F].[企業CD] = :kigyoCode_1
 		GROUP BY [S_買掛締F].[企業CD], [S_買掛締F].[仕入先CD], [M_企業仕入先].[締日]
 	   ) AS [最大買掛締データ]
 	ON [M_企業仕入先].[企業CD] = [最大買掛締データ].[企業CD]
    AND [M_企業仕入先].[仕入先CD] = [最大買掛締データ].[仕入先CD]
   LEFT JOIN (	---------------------------------最終買掛仮締取得
        SELECT [S_買掛仮締F].[企業CD]
 	         ,[S_買掛仮締F].[仕入先CD]
 			 ,MAX([買掛締年月日]) AS 最大買掛仮締年月日
 	     FROM [S_買掛仮締F] WITH(NOLOCK)
 		INNER JOIN [M_企業仕入先] WITH(NOLOCK)
 		   ON [S_買掛仮締F].[企業CD] = [M_企業仕入先].[企業CD]
 		  AND [S_買掛仮締F].[仕入先CD] = [M_企業仕入先].[仕入先CD]
 		WHERE [S_買掛仮締F].[企業CD] = :kigyoCode_2
 		GROUP BY [S_買掛仮締F].[企業CD], [S_買掛仮締F].[仕入先CD], [M_企業仕入先].[締日]
        ) AS [最大買掛仮締データ]
 	ON [M_企業仕入先].[企業CD] = [最大買掛仮締データ].[企業CD]
    AND [M_企業仕入先].[仕入先CD] = [最大買掛仮締データ].[仕入先CD]
   LEFT JOIN  ---------------------------------買掛締の処理結果取得
        [WS_買掛締め管理] AS [買掛締め管理データ] WITH(NOLOCK)
 	 ON [買掛締め管理データ].[企業CD] = [パラメータ].[企業CD]
 	AND [買掛締め管理データ].[仕入先CD] = [M_企業仕入先].[仕入先CD]
 	AND [買掛締め管理データ].[締年月日] = [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2)
   LEFT JOIN [S_買掛締F] WITH(NOLOCK)
     ON [買掛締め管理データ].[企業CD] = [S_買掛締F].[企業CD]
    AND [買掛締め管理データ].[仕入先CD] = [S_買掛締F].[仕入先CD]
    AND [買掛締め管理データ].[締年月日] = [S_買掛締F].[買掛締年月日]
   LEFT JOIN  ---------------------------------買掛仮締の処理結果取得
        [WS_買掛仮締め管理] AS [買掛仮締め管理データ] WITH(NOLOCK)
     ON [買掛仮締め管理データ].[企業CD] = [パラメータ].[企業CD]
    AND [買掛仮締め管理データ].[仕入先CD] = [M_企業仕入先].[仕入先CD]
    AND [買掛仮締め管理データ].[締年月日] = [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2)
   LEFT JOIN [S_買掛仮締F] WITH(NOLOCK)
     ON [買掛仮締め管理データ].[企業CD] = [S_買掛仮締F].[企業CD]
    AND [買掛仮締め管理データ].[仕入先CD] = [S_買掛仮締F].[仕入先CD]
    AND [買掛仮締め管理データ].[締年月日] = [S_買掛仮締F].[買掛締年月日]
   LEFT JOIN (	---------------------------------最大最小仕入伝票取得
        SELECT [S_仕入伝票HF].[企業CD]
 	         ,[S_仕入伝票HF].[仕入先CD]
 			 ,MIN([精算仕入日]) AS 最小精算仕入日
 			 ,MAX([精算仕入日]) AS 最大精算仕入日
 		 FROM [S_仕入伝票HF] WITH(NOLOCK)
 		INNER JOIN [M_企業仕入先] WITH(NOLOCK)
 		   ON [S_仕入伝票HF].[企業CD] = [M_企業仕入先].[企業CD]
 		  AND [S_仕入伝票HF].[仕入先CD] = [M_企業仕入先].[仕入先CD]
 		WHERE [S_仕入伝票HF].[企業CD] = :kigyoCode_3
 		  AND [精算仕入日] <= :shimeYM_1 + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2)
 		GROUP BY [S_仕入伝票HF].[企業CD], [S_仕入伝票HF].[仕入先CD]
 	   ) AS [最大最小仕入伝票データ]
     ON [M_企業仕入先].[企業CD] = [パラメータ].[企業CD]
    AND [M_企業仕入先].[仕入先CD] = [最大最小仕入伝票データ].[仕入先CD]
   LEFT JOIN (	---------------------------------最大最小支払伝票取得
        SELECT [K_支払伝票HF].[企業CD]
 	         ,[K_支払伝票HF].[仕入先CD]
 			 ,MIN([K_支払伝票HF].[支払日]) AS [最小支払日]
 			 ,MAX([K_支払伝票HF].[支払日]) AS [最大支払日]
 	    FROM [K_支払伝票HF] WITH(NOLOCK)
 	   INNER JOIN [M_企業仕入先] WITH(NOLOCK)
 		  ON [K_支払伝票HF].[企業CD] = [M_企業仕入先].[企業CD]
 		 AND [K_支払伝票HF].[仕入先CD] = [M_企業仕入先].[仕入先CD]
 	    WHERE [K_支払伝票HF].[企業CD] = :kigyoCode_4
 		  AND [K_支払伝票HF].[支払日] <= :shimeYM_2 + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2)
 		GROUP BY [K_支払伝票HF].[企業CD], [K_支払伝票HF].[仕入先CD]
 	   ) AS [最大最小支払伝票データ]
 	ON [M_企業仕入先].[企業CD] = [最大最小支払伝票データ].[企業CD]
    AND [M_企業仕入先].[仕入先CD] = [最大最小支払伝票データ].[仕入先CD]
   LEFT JOIN (	---------------------------------取引終了仕入先情報取得
        SELECT [企業CD]
 	         ,[仕入先CD]
 			 ,MAX([取引終了日]) AS [最終取引日]
 		 FROM [M_店舗仕入先選択] WITH(NOLOCK)
 		WHERE [企業CD] = :kigyoCode_5
 	    GROUP BY [企業CD], [仕入先CD]
 	   ) AS [企業仕入先最終取引終了日]
 	ON [M_企業仕入先].[企業CD] = [企業仕入先最終取引終了日].[企業CD]
    AND [M_企業仕入先].[仕入先CD] = [企業仕入先最終取引終了日].[仕入先CD]
   LEFT JOIN (	---------------------------------指定年月度期間の仕入金額取得
        SELECT [S_仕入伝票HF].[企業CD]
 	         ,[S_仕入伝票HF].[仕入先CD]
 			 ,SUM([伝票合計金額]) AS [仕入金額]
 			 ,CASE WHEN SUM(CASE WHEN [違算伝票].[企業CD] IS NULL THEN 0 ELSE 1 END) = 0 THEN 0 ELSE 1 END AS [違算フラグ]
 		 FROM [S_仕入伝票HF] WITH(NOLOCK)
 		INNER JOIN [M_企業仕入先] WITH(NOLOCK)
 		   ON [S_仕入伝票HF].[企業CD] = [M_企業仕入先].[企業CD]
 		  AND [S_仕入伝票HF].[仕入先CD] = [M_企業仕入先].[仕入先CD]
 		 LEFT JOIN(
 		          SELECT DISTINCT 企業CD,企業伝票番号
 		          FROM [S_違算伝票明細] WITH(NOLOCK)
 		        ) AS [違算伝票]
 		   ON [S_仕入伝票HF].[企業CD] = [違算伝票].[企業CD]
 		  AND [S_仕入伝票HF].[企業伝票番号] = [違算伝票].[企業伝票番号]
 		WHERE [S_仕入伝票HF].[企業CD] = :kigyoCode_6
 		  AND [精算仕入日] >= CASE [M_企業仕入先].[締日]
 		                      WHEN 99 THEN :shimeYM_3 + '/01'
 							          ELSE CONVERT(VARCHAR, DATEADD(D, 1, DATEADD(M, -1, :shimeYM_4 + '/' + CONVERT(VARCHAR, [M_企業仕入先].[締日]))), 111)
 							  END
 		  AND [精算仕入日] <= :shimeYM_5 + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2)
 		  AND [伝票区分] <> 2
 		GROUP BY [S_仕入伝票HF].[企業CD], [S_仕入伝票HF].[仕入先CD]
 	   ) AS [仕入伝票]
 	ON [M_企業仕入先].[企業CD] = [仕入伝票].[企業CD]
    AND [M_企業仕入先].[仕入先CD] = [仕入伝票].[仕入先CD]
   LEFT JOIN (	---------------------------------指定年月度期間の売上金額取得
        SELECT [S_売上伝票HF].[企業CD]
 	         ,[S_売上伝票HF].[仕入先CD]
 			 ,SUM([伝票合計金額]) AS [売上金額]
 			 ,CASE WHEN SUM(CASE WHEN [違算伝票].[企業CD] IS NULL THEN 0 ELSE 1 END) = 0 THEN 0 ELSE 1 END AS [違算フラグ]
 		 FROM [S_売上伝票HF] WITH(NOLOCK)
 		INNER JOIN [M_企業仕入先] WITH(NOLOCK)
 		   ON [S_売上伝票HF].[企業CD] = [M_企業仕入先].[企業CD]
 		  AND [S_売上伝票HF].[仕入先CD] = [M_企業仕入先].[仕入先CD]
 		  LEFT JOIN(
 		          SELECT DISTINCT 企業CD,企業伝票番号
 		          FROM [S_違算伝票明細] WITH(NOLOCK)
 		        ) AS [違算伝票]
 		   ON [S_売上伝票HF].[企業CD] = [違算伝票].[企業CD]
 		  AND [S_売上伝票HF].[企業伝票番号] = [違算伝票].[企業伝票番号]
 		WHERE [S_売上伝票HF].[企業CD] = :kigyoCode_7
 		  AND [売上日] >= CASE [M_企業仕入先].[締日]
 		                  WHEN 99 THEN :shimeYM_6 + '/01'
 						          ELSE CONVERT(VARCHAR, DATEADD(D, 1, DATEADD(M, -1, :shimeYM_7 + '/' + CONVERT(VARCHAR, [M_企業仕入先].[締日]))), 111)
 						  END
 		  AND [売上日] <= :shimeYM_8 + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2)
 		GROUP BY [S_売上伝票HF].[企業CD], [S_売上伝票HF].[仕入先CD]
 	   ) AS [売上伝票]
 	ON [M_企業仕入先].[企業CD] = [売上伝票].[企業CD]
    AND [M_企業仕入先].[仕入先CD] = [売上伝票].[仕入先CD]
 --▼WHERE句
  WHERE [M_企業仕入先].[企業CD] = [パラメータ].[企業CD]
    AND (ISNULL([最大最小仕入伝票データ].[最小精算仕入日], '9999/99/99') <= [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2)
 	     OR ISNULL([最大最小支払伝票データ].[最小支払日], '9999/99/99') <= [パラメータ].[締年月] + '/' + RIGHT('0'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2))
SQL;
        //締日をカンマ区切り文字列から配列に変換
        $shimeDList = explode(',', $criteria['shimeD']);

        if (substr($criteria['shimeD'], 0, 1) !== '0') {
            /* 全ての締日を選択していない場合 */
            $sql .= ' AND [M_企業仕入先].[締日] IN (';
            $index = count($shimeDList);
            while ($index--) {
                $sql .= ':shimeD_' . $index;
                if ($index > 0) {
                    $sql .= ',';
                } else {
                    break;
                }
            }
            $sql .= ') ';
        }

        if ($criteria['shimeKubun'] === '1') {
            //締区分 = 仮締 の場合
            $sql .= ' AND [M_企業仕入先].[買掛締承認区分] <> 0 ';
        }
        $sql .= ' AND ( DATEADD(m, [M_企業仕入先].[支払サイト], CASE WHEN [企業仕入先最終取引終了日].[最終取引日] = \'9999/99/99\' THEN \'2998/12/31\' ELSE [最終取引日] END) ';
        $sql .= ' >= CONVERT(VARCHAR, DATEADD(M, -1, CASE [M_企業仕入先].[締日] WHEN 99 THEN DATEADD(M, 1, DATEADD(D, -1, [パラメータ].[締年月] + \'/01\')) ELSE [パラメータ].[締年月] + \'/\' + RIGHT(\'0\'+CONVERT(VARCHAR, [M_企業仕入先].[締日]),2) END), 111)';

        if ($criteria['shimeKubun'] === '0' && $criteria['shoriKubun'] === '1') {
            //締区分 = 本締 かつ 処理区分 = 締解除処理 の場合
            $sql .= ' OR [S_買掛締F].[買掛締年月日] IS NOT NULL ';
        } elseif ($criteria['shimeKubun'] === '1' && $criteria['shimeKubun'] === '1') {
            //締区分 = 仮締 かつ 処理区分 = 締解除処理 の場合
            $sql .= ' OR [S_買掛仮締F].[買掛締年月日] IS NOT NULL';
        }
        $sql .= ')';
        //クエリタイムアウト時間を120秒に設定
        $queryTimeoutSecond = 120;
        //プリペアドステートメント
        $stmt = $this->prepare($sql,$queryTimeoutSecond);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('paramShimeYM', $criteria['shimeY'] . '/' . $criteria['shimeM']);
        $stmt->bindIntValue('paramKigyoCode', $criteria['kigyoCd']);
        $stmt->bindStrValue('paramZaikoShimeYMD', $criteria['zaikoShimeYMD']);
        $stmt->bindIntValue('paramShimeKubun', $criteria['shimeKubun']);
        $stmt->bindIntValue('paramShoriKubun', $criteria['shoriKubun']);
        $stmt->bindStrValue('ReducedTaxRateStartDay', $this->selectReducedTaxRateStartDay());

        $index = 8;
        while ($index > 0) {
            $stmt->bindStrValue('shimeYM_' . $index, $criteria['shimeY'] . '/' . $criteria['shimeM']);
            $index -= 1;
        }
        $index = 7;
        while ($index > 0) {
            $stmt->bindIntValue('kigyoCode_' . $index, $criteria['kigyoCd']);
            $index -= 1;
        }

        if (substr($criteria['shimeD'], 0, 1) !== '0') {
            $index = count($shimeDList);
            while ($index--) {
                $stmt->bindstrValue('shimeD_' . $index, $shimeDList[$index]);
            }
        }

        //INSERT実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [WK_買掛締仕入先明細]行番号の更新処理。
     *
     * @param string $createDateTime [WK_買掛締仕入先明細].[作成日時]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function updateWorkRowNumber(string $createDateTime): int
    {
        //SQL構築
        $sql = '';
        $sql .= 'UPDATE [WK_買掛締仕入先明細] SET';
        $sql .= ' [行番号] = TMP.行番号';
        $sql .= ' FROM';
        $sql .= '(SELECT';
        $sql .= ' [WK_買掛締仕入先明細].[作成日時]';
        $sql .= ',[WK_買掛締仕入先明細].[AspitID]';
        $sql .= ',[WK_買掛締仕入先明細].[仕入先CD]';
        $sql .= ',ROW_NUMBER() OVER ';
        $sql .= '(ORDER BY';
        $sql .= ' [WK_買掛締仕入先明細].[締日], [WK_買掛締仕入先明細].[仕入先CD]';
        $sql .= ') AS 行番号';
        $sql .= ' FROM [WK_買掛締仕入先明細]';
        $sql .= ' WHERE [WK_買掛締仕入先明細].[作成日時] = :createDateTime';
        $sql .= ' AND [WK_買掛締仕入先明細].[AspitID] = :aspitID';
        $sql .= ') AS TMP';
        $sql .= ' WHERE TMP.[作成日時] = [WK_買掛締仕入先明細].[作成日時]';
        $sql .= ' AND TMP.[AspitID] = [WK_買掛締仕入先明細].[AspitID]';
        $sql .= ' AND TMP.[仕入先CD] = [WK_買掛締仕入先明細].[仕入先CD]';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        //UPDATE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [WK_買掛締仕入先明細]レコードの違算データ存在チェック
     *
     * @param string $createDateTime [WK_買掛締仕入先明細].[作成日時]
     * @return bool （true:違算あり  false:違算なし）
     * @throws AspitException DBエラー発生時および、他ユーザ更新時
     */
    public function checkIsanExists(string $createDateTime): bool
    {
        //SQL構築(件数取得)
        $sql = <<< SQL
SELECT *
  FROM [WK_買掛締仕入先明細] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
   AND [AspitID] = :aspitID
   AND [違算区分] = 1
   AND [選択区分] = 1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        //集約結果取得
        $existFlag = $stmt->selectExistData();
        $stmt = NULL;

        return $existFlag;
    }


    /**
     * 明細データによる[WK_買掛締仕入先明細]更新処理。
     *
     * @param string $createDateTime [WK_買掛締仕入先明細].[作成日時]
     * @param array  $data           明細データ
     * @param int    $key            処理対象行識別用
     * @return int
     * @throws AspitException DBエラー発生時
     */
    public function updateWorkByMeisaiData(string $createDateTime, array $data, int $key = -1): int
    {
        if ($key === -1) {
            $maxKey = (int)$data['key'];
            $result = 0;
            for ($key = 0; $key <= $maxKey; $key++) {
                $result += $this->updateWorkByMeisaiData($createDateTime, $data, $key);
            }
            return $result;
        }

        //選択・通知区分にチェックが入っていないとき、値を 0 とする
        $data += [
            'selectKubun_' . $key => '0',
            'alertKubun_' . $key  => '0',
        ];

        //入力値の取得
        $selectKubun = $data['selectKubun_' . $key];
        $alertKubun = $data['alertKubun_' . $key];
        $shiiresakiCd = $data['shiiresakiCode_' . $key];

        //SQL構築
        $sql = <<< SQL
UPDATE [WK_買掛締仕入先明細]
   SET [選択区分] = :selectKubun
      ,[通知区分] = :alertKubun
 WHERE [作成日時] = :createDateTime
   AND [AspitID] = :aspitID
   AND [企業CD] = :kigyoCode
   AND [仕入先CD] = :shiiresakiCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('selectKubun', $selectKubun);
        $stmt->bindIntValue('alertKubun', $alertKubun);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $data['kigyoCd']);
        $stmt->bindIntValue('shiiresakiCode', $shiiresakiCd);
        //UPDATE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * 選択区分全選択 / 選択解除ボタン押下による[WK_買掛締仕入先明細]更新処理。
     *
     * @param array $data 明細データ
     * @return int
     * @throws AspitException DBエラー発生時
     */
    public function updateWorkBySelectAllSelectKubun(array $data): int
    {
        //全選択か全選択解除かの判定
        if ($data['selectKubunAllCheck'] === 'add') {
            $selectKubunCheckFlag = 1;
        } elseif ($data['selectKubunAllCheck'] === 'remove') {
            $selectKubunCheckFlag = 0;
        } else {
            return 0;
        }

        //SQL構築
        $sql = <<< SQL
UPDATE [WK_買掛締仕入先明細]
   SET [選択区分] = :selectKubun
 WHERE [作成日時] = :createDateTime
   AND [AspitID] = :aspitID
   AND [選択区分] <> 2
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('selectKubun', $selectKubunCheckFlag);
        $stmt->bindStrValue('createDateTime', $data['createDateTime']);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        //UPDATE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * 通知区分全選択 / 選択解除ボタン押下による[WK_買掛締仕入先明細]更新処理。
     *
     * @param array $data 明細データ
     * @return int
     * @throws AspitException DBエラー発生時
     */
    public function updateWorkBySelectAllAlertKubun(array $data): int
    {
        //全選択か全選択解除かの判定
        if ($data['alertKubunAllCheck'] === 'add') {
            $alertKubunCheckFlag = 1;
        } elseif ($data['alertKubunAllCheck'] === 'remove') {
            $alertKubunCheckFlag = 0;
        } else {
            return 0;
        }

        //SQL構築
        $sql = <<< SQL
UPDATE [WK_買掛締仕入先明細]
   SET [通知区分] = :alertKubun
 WHERE [作成日時] = :createDateTime
   AND [AspitID] = :aspitID
   AND [通知区分] <> 2
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('alertKubun', $alertKubunCheckFlag);
        $stmt->bindStrValue('createDateTime', $data['createDateTime']);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        //UPDATE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [WK_買掛締仕入先明細]レコード取得処理（ページネーションあり）。
     *
     * @param string     $createDateTime [WK_買掛締仕入先明細].[作成日時]
     * @param PagingItem $pagingData     ページネーション用
     * @return array
     * @throws AspitException DBエラー発生時および、他ユーザ更新時
     */
    public function selectWorkPagingItem(string $createDateTime, PagingItem $pagingData): array
    {
        //SQL構築(件数取得)
        $sql = <<< SQL
SELECT COUNT(*) AS 件数
      ,SUM(CASE WHEN [選択区分] = 2 THEN 0 ELSE 1 END) AS 対象件数
  FROM [WK_買掛締仕入先明細] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
   AND [AspitID] = :aspitID
   AND [行番号] > 0
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        //集約結果取得
        $numberOfRowData = $stmt->selectFirstRow();
        $pagingData->total = (int)$numberOfRowData['件数'];
        $numberOfTarget = (int)$numberOfRowData['対象件数'];
        $stmt = NULL;

        //SQL構築(表示用リスト取得)
        $sql = <<< SQL
SELECT [選択区分]
      ,[違算区分]
      ,[仕入先CD]
      ,[仕入先名]
      ,[締状況]
      ,[締日]
      ,[処理日時]
      ,[備考]
      ,[通知区分]
      ,[行番号]
  FROM [WK_買掛締仕入先明細]
 WHERE [作成日時] = :createDateTime
   AND [AspitID] = :aspitID
   AND [行番号] BETWEEN :rowNumberFrom AND :rowNumberTo
 ORDER BY [行番号]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindIntValue('rowNumberFrom', $pagingData->rowNumberFrom());
        $stmt->bindIntValue('rowNumberTo', $pagingData->rowNumberTo());
        //複数項目取得
        $pagingData->data = $stmt->selectArrayData();
        $stmt = NULL;

        $result = [
            'pagingData'     => $pagingData,
            'numberOfTarget' => $numberOfTarget,
        ];
        return $result;
    }

    /**
     * [WS_買掛締め管理] / [WS_買掛仮締め管理]、[L_買掛締処理ログ] レコード登録処理。
     *
     * @param array $data 明細フォームのリクエストデータ
     * @return string 処理ID
     * @throws AspitException DBエラー発生時
     */
    public function insertShimeData(array $data): string
    {
        //▼[WS_買掛締め管理] / [WS_買掛仮締め管理]
        //SQL構築（DELETE）
        if ($data['shimeKubun'] === '0') {
            $sql = <<< SQL
DELETE [WS_買掛締め管理] FROM [dbo].[WS_買掛締め管理]
 INNER JOIN [WK_買掛締仕入先明細] [買掛締仕入先明細]
    ON [買掛締仕入先明細].[企業CD]      = [WS_買掛締め管理].[企業CD]
   AND [買掛締仕入先明細].[仕入先CD]    = [WS_買掛締め管理].[仕入先CD]
   AND [買掛締仕入先明細].[締年月日End] = [WS_買掛締め管理].[締年月日]
 WHERE [買掛締仕入先明細].[AspitID]  = :aspitId
   AND [買掛締仕入先明細].[作成日時] = :createDateTime
   AND [買掛締仕入先明細].[選択区分] = 1
SQL;
        } else {
            $sql = <<< SQL
DELETE [WS_買掛仮締め管理] FROM [dbo].[WS_買掛仮締め管理]
 INNER JOIN [WK_買掛締仕入先明細] [買掛締仕入先明細]
    ON [買掛締仕入先明細].[企業CD]      = [WS_買掛仮締め管理].[企業CD]
   AND [買掛締仕入先明細].[仕入先CD]    = [WS_買掛仮締め管理].[仕入先CD]
   AND [買掛締仕入先明細].[締年月日End] = [WS_買掛仮締め管理].[締年月日]
 WHERE [買掛締仕入先明細].[AspitID]  = :aspitId
   AND [買掛締仕入先明細].[作成日時] = :createDateTime
   AND [買掛締仕入先明細].[選択区分] = 1
SQL;
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $data['createDateTime']);
        //DELETE実行
        $stmt->executeSql();
        $stmt = NULL;

        //SQL構築（INSERT）
        if ($data['shimeKubun'] === '0') {
            $sql = <<< SQL
INSERT INTO [WS_買掛締め管理] (
       [企業CD]
      ,[仕入先CD]
      ,[締年月日]
      ,[処理回]
      ,[処理ｽﾃｰﾀｽ]
      ,[処理区分]
      ,[結果通知区分]
)
SELECT [企業CD]
      ,[仕入先CD]
      ,[締年月日End]
      ,1
      ,0
      ,[処理区分]
      ,[通知区分]
  FROM [WK_買掛締仕入先明細]
 WHERE [WK_買掛締仕入先明細].[AspitID]  = :aspitId
   AND [WK_買掛締仕入先明細].[作成日時] = :createDateTime
   AND [WK_買掛締仕入先明細].[選択区分] = 1
SQL;
        } else {
            $sql = <<< SQL
INSERT INTO [WS_買掛仮締め管理] (
       [企業CD]
      ,[仕入先CD]
      ,[締年月日]
      ,[処理回]
      ,[処理ｽﾃｰﾀｽ]
      ,[処理区分]
      ,[結果通知区分]
)
SELECT [企業CD]
      ,[仕入先CD]
      ,[締年月日End]
      ,1
      ,0
      ,[処理区分]
      ,[通知区分]
  FROM [WK_買掛締仕入先明細]
 WHERE [WK_買掛締仕入先明細].[AspitID]  = :aspitId
   AND [WK_買掛締仕入先明細].[作成日時] = :createDateTime
   AND [WK_買掛締仕入先明細].[選択区分] = 1
SQL;
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $data['createDateTime']);
        //INSERT実行
        $stmt->executeSql();
        $stmt = NULL;

        //▼[L_買掛締処理ログ]
        //SQL構築（INSERT）
        $sql = <<< SQL
INSERT INTO [L_買掛締処理ログ] (
       [AspitID]
      ,[作成日時]
      ,[企業CD]
      ,[実行ﾕｰｻﾞID]
      ,[締年月]
      ,[締区分]
      ,[処理区分]
      ,[処理対象仕入先総数]
      ,[処理済件数]
      ,[処理ｴﾗｰ件数]
      ,[処理中仕入先CD]
      ,[処理中仕入先名]
      ,[処理ｽﾃｰﾀｽ]
      ,[メッセージ]
      ,[処理開始日時]
      ,[処理終了日時]
) 
SELECT :aspitId_1
      ,:createDateTime_1
      ,:kigyoCode
      ,:userId
      ,:shimeYM
      ,:shimeKubun
      ,:shoriKubun
      ,COUNT([WK_買掛締仕入先明細].[仕入先CD])
      ,0
      ,0
      ,0
      ,''
      ,0
      ,''
      ,:nowDateTime
      ,''
  FROM [WK_買掛締仕入先明細]
 WHERE [WK_買掛締仕入先明細].[AspitID]  = :aspitId_2
   AND [WK_買掛締仕入先明細].[作成日時] = :createDateTime_2
   AND [WK_買掛締仕入先明細].[選択区分] = 1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId_1', $data['aspitId']);
        $stmt->bindStrValue('aspitId_2', $data['aspitId']);
        $stmt->bindStrValue('createDateTime_1', $data['createDateTime']);
        $stmt->bindStrValue('createDateTime_2', $data['createDateTime']);
        $stmt->bindIntValue('kigyoCode', $data['kigyoCd']);
        $stmt->bindStrValue('userId', $data['userId']);
        $stmt->bindStrValue('shimeYM', $data['shimeY'] . '/' . $data['shimeM']);
        $stmt->bindIntValue('shimeKubun', $data['shimeKubun']);
        $stmt->bindIntValue('shoriKubun', $data['shoriKubun']);
        $stmt->bindStrValue('nowDateTime', date_create('now')->format('Y/m/d H:i:s'));
        //INSERT実行
        $stmt->executeSql();
        $stmt = NULL;

        return $this->conn->lastInsertId();
    }

    /**
     * バッチ起動失敗時、[L_買掛締処理ログ] の処理ｽﾃｰﾀｽを更新
     *
     * @param string $shoriId 処理ID
     * @throws AspitException DBエラー発生時
     */
    public function updateShoriLogToError(string $shoriId)
    {
        //SQL構築
        $sql = <<< SQL
UPDATE [L_買掛締処理ログ]
   SET [処理ｽﾃｰﾀｽ] = 999
 WHERE [処理ID] = :shoriId
SQL;
        try {
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('shoriId', (int)$shoriId);
            //UPDATE実行
            $stmt->executeSql();
            $stmt = NULL;
        } catch (AspitException $e) {
            throw $e;
        }

        return;
    }

    /**
     * [M_企業]・[M_仕入企業]のデータを取得する
     *
     * @param int $kigyoCd ログオン企業CD
     * @return array
     * @throws AspitException DBエラー発生時および、他ユーザ更新時
     */
    public function selectShiiresakiDataList(int $kigyoCd): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [M_企業仕入先].[締日]
,MAX([M_企業仕入先].[買掛締承認区分]) AS [買掛締承認区分]
,[M_企業修正].[電子帳簿利用区分]
,[M_企業修正].[電子帳簿利用開始年月]
  FROM [M_企業仕入先] WITH(NOLOCK)
 INNER JOIN [M_企業修正]
    ON [M_企業仕入先].[企業CD] = [M_企業修正].[企業CD]
 WHERE [M_企業仕入先].[企業CD] = :kigyoCode
 GROUP BY [M_企業仕入先].[締日]
         ,[M_企業修正].[電子帳簿利用区分]
         ,[M_企業修正].[電子帳簿利用開始年月]
 ORDER BY [M_企業仕入先].[締日]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCd);
        //仕入先データリスト取得
        return $stmt->selectArrayData();
    }

    /**
     * 処理中の買掛締データの取得
     *
     * @param int $kigyoCd ログオン企業CD
     * @return array
     * @throws AspitException DBエラー発生時および、他ユーザ更新時
     */
    public function selectKaikakeShimeData(int $kigyoCd): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT 1 AS 区分
      ,[処理ｽﾃｰﾀｽ]
      ,[締年月]
      ,[締区分]
      ,[処理区分]
      ,[処理対象仕入先総数]
      ,[処理済件数]
  FROM [L_買掛締処理ログ]
 WHERE [企業CD] = :kigyoCode_1
   AND [処理ｽﾃｰﾀｽ] < 100
   AND [作成日時] >= :nowDateTime_1
 UNION
(SELECT 2 AS 区分
      ,[処理ｽﾃｰﾀｽ]
      ,''
      ,0
      ,0
      ,0
      ,0
  FROM [WS_買掛締め管理]
 WHERE [企業CD] = :kigyoCode_2
   AND [処理ｽﾃｰﾀｽ] = 1
   AND [処理開始日] >= :nowDateTime_2)
 UNION
(SELECT 3 AS 区分
      ,[処理ｽﾃｰﾀｽ]
      ,''
      ,0
      ,0
      ,0
      ,0
  FROM [WS_買掛仮締め管理]
 WHERE [企業CD] = :kigyoCode_3
   AND [処理ｽﾃｰﾀｽ] = 1
   AND [処理開始日] >= :nowDateTime_3)
 ORDER BY 区分
SQL;
        //プリペアドステートメント
        $nowDateTime = date_create('now')->modify('-1 hour')->format('Y/m/d H:i:s');
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $kigyoCd);
        $stmt->bindIntValue('kigyoCode_2', $kigyoCd);
        $stmt->bindIntValue('kigyoCode_3', $kigyoCd);
        $stmt->bindStrValue('nowDateTime_1', $nowDateTime);
        $stmt->bindStrValue('nowDateTime_2', $nowDateTime);
        $stmt->bindStrValue('nowDateTime_3', $nowDateTime);
        //仕入先データリスト取得
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            return array();
        }
    }

    /**
     * 再検索時、処理件数を取得する
     *
     * @param string $shoriId 処理ID
     * @return array
     * @throws AspitException DBエラー発生時および、他ユーザ更新時
     */
    public function selectKaikakeShimeForSearchAgain(string $shoriId): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT [処理済件数]
      ,[処理ｴﾗｰ件数]
  FROM [L_買掛締処理ログ]
 WHERE [処理ID] = :shoriId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', (int)$shoriId);
        //仕入先データリスト取得
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            return array();
        }
    }

    /**
     * [L_買掛締処理ログ]のデータを取得する
     *
     * @param string $shoriId 処理ID
     * @return array
     * @throws AspitException DBエラー発生時および、他ユーザ更新時
     */
    public function selectKaikakeShimeShoriLogData(string $shoriId): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT [処理対象仕入先総数]
      ,[処理済件数]
      ,[処理ｴﾗｰ件数]
      ,[処理中仕入先CD]
      ,[処理中仕入先名]
      ,[処理ｽﾃｰﾀｽ]
  FROM [L_買掛締処理ログ]
 WHERE [処理ID] = :shoriId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', (int)$shoriId);
        //仕入先データリスト取得
        return $stmt->selectFirstRow();
    }

    /**
     * 検索実行～実行ボタン押下までの間に完了した[L_買掛締処理ログ]のデータの存在チェック
     *
     * @param int    $kigyoCd        ログオン企業CD
     * @param string $createDateTime [WK_買掛締仕入先明細].[作成日時]
     * @return bool （true:該当データあり  false:該当データなし）
     * @throws AspitException DBエラー発生時および、他ユーザ更新時
     */
    public function selectExistShimeShoriLog_Complete(int $kigyoCd, string $createDateTime): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
  FROM [L_買掛締処理ログ]
 WHERE [企業CD] = :kigyoCode
   AND [処理開始日時] >= :createDateTime
   AND [処理ｽﾃｰﾀｽ] = 100
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCd);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        //仕入先データリスト取得
        return $stmt->selectExistData();
    }

    /**
     * 電子帳簿保存データの存在チェック
     *
     * @param int    $kigyoCd ログオン企業CD
     * @param string $shimeYM 画面指定月度（yyyy/MM）
     * @return bool (true: 存在する, false: 存在しない)
     * @throws AspitException DBエラー発生時および、他ユーザ更新時
     */
    public function checkDenshiChoboExists(int $kigyoCd, string $shimeYM): bool
    {
        //SQL構築
        $sql = <<< SQL
SELECT *
  FROM [S_買掛電子帳簿_買掛締F]
 WHERE [企業CD] = :kigyoCode
   AND [月度] >= :targetGetsudo
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCd);
        $stmt->bindStrValue('targetGetsudo', $shimeYM);
        //電子帳簿保存データの存在チェック
        return $stmt->selectExistData();
    }

    /**
     * 在庫締情報の取得
     *
     * @param int $kigyoCd ログオン企業CD
     * @return array
     * @throws AspitException DBエラー発生時および、他ユーザ更新時
     */
    public function selectZaikoShimeData(int $kigyoCd): array
    {
        //SQL構築
        $sql = <<< SQL
SELECT [M_企業].[決算日]
      ,[M_企業].[月度ﾌﾗｸﾞ]
      ,[M_在庫ｺﾝﾄﾛｰﾙ].[締年月]
  FROM [M_企業]
 INNER JOIN [M_在庫ｺﾝﾄﾛｰﾙ]
    ON [M_企業].[企業CD] = [M_在庫ｺﾝﾄﾛｰﾙ].[企業CD]
 WHERE [M_企業].[企業CD] = :kigyoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCd);
        //在庫締データの取得
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            return array();
        }
    }

    /**
     * 軽減税率開始日の取得
     *
     * @return string 軽減税率開始日
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectReducedTaxRateStartDay(): string
    {
        $mControlDao = new MControlDao($this->info);
        $data = $mControlDao->selectData();
        return $data['軽減税率開始日'];
    }


}
