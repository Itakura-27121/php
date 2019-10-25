<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Api\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;

/**
 * 帳票表示設定用のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 18.4.12  No.17_081 新サーバー移行作業 (s-823) 新規作成 by 吉村
 */
class ConfigurePdfDao extends BaseAspitFoodDao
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
     * [M_ユーザ別画面別帳票表示設定]のレコード取得処理。
     * @param string $kigyoCode 企業CD
     * @param string $userId    ﾕｰｻﾞID
     * @param string $programId ProgramID
     * @return array [M_ユーザ別画面別帳票表示設定]のレコードデータ
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectData(string $kigyoCode, string $userId, string $programId): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [企業CD] AS kigyoCode
,[ﾕｰｻﾞID] AS userId
,[ProgramID] AS programId
,[出力形式_ページ番号] AS formatPage
,[出力形式_日付] AS formatDate
,[出力形式_時刻] AS formatTime
 FROM [M_ユーザ別画面別帳票表示設定] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
 AND [ﾕｰｻﾞID] = :userId
 AND [ProgramID] = :programId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindStrValue('userId', $userId);
        $stmt->bindStrValue('programId', $programId);
        //１行を[項目名 => 値]形式の１次元配列で読み込む
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            return [
                'kigyoCode'  => $kigyoCode,
                'userId'     => $userId,
                'programId'  => $programId,
                'formatPage' => '2',
                'formatDate' => '3',
                'formatTime' => '1',
            ];
        }
    }

    /**
     * [M_ユーザ別画面別帳票表示設定]のレコード更新処理。
     *
     * @param array $requestData リクエストデータ
     * @return int 更新レコード数
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function updateData(array $requestData): int
    {
        //SQL構築
        $sql = <<<SQL
MERGE INTO [M_ユーザ別画面別帳票表示設定] USING 
(SELECT
 :kigyoCode AS [企業CD]
,:userId AS [ﾕｰｻﾞID]
,:programId AS [ProgramID]
,:formatPage AS [出力形式_ページ番号]
,:formatDate AS [出力形式_日付]
,:formatTime AS [出力形式_時刻]
,Replace(CONVERT(VARCHAR,GetDate(),120),'-','/') AS [更新日付]
) AS WORK
 ON WORK.[企業CD] = [M_ユーザ別画面別帳票表示設定].[企業CD]
 AND WORK.[ﾕｰｻﾞID] = [M_ユーザ別画面別帳票表示設定].[ﾕｰｻﾞID]
 AND WORK.[ProgramID] = [M_ユーザ別画面別帳票表示設定].[ProgramID]
 WHEN MATCHED
 THEN
     UPDATE SET
     [出力形式_ページ番号] = WORK.出力形式_ページ番号
    ,[出力形式_日付] = WORK.出力形式_日付
    ,[出力形式_時刻] = WORK.出力形式_時刻
    ,[更新日付] = WORK.更新日付
 WHEN NOT MATCHED THEN
 INSERT 
([企業CD]
,[ﾕｰｻﾞID]
,[ProgramID]
,[出力形式_ページ番号]
,[出力形式_日付]
,[出力形式_時刻]
,[更新日付]
) VALUES 
(WORK.[企業CD]
,WORK.[ﾕｰｻﾞID]
,WORK.[ProgramID]
,WORK.[出力形式_ページ番号]
,WORK.[出力形式_日付]
,WORK.[出力形式_時刻]
,WORK.[更新日付]
);
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('formatPage', $requestData['configurePdf_formatPage']);
        $stmt->bindIntValue('formatDate', $requestData['configurePdf_formatDate']);
        $stmt->bindIntValue('formatTime', $requestData['configurePdf_formatTime']);
        $stmt->bindIntValue('kigyoCode', $requestData['configurePdf_kigyoCode']);
        $stmt->bindStrValue('userId', $requestData['configurePdf_userId']);
        $stmt->bindStrValue('programId', $requestData['configurePdf_programId']);//UPDATE実行
        return $stmt->executeSql();
    }
}