<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Dao\Food;

//インポート
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Item\AspitItem;

/**
 * [L_画面アクセス回数]のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 24.8.19  V2A9-956 ASPITシステム 画面毎の利用頻度収集機能追加の件（s-1288） by 吉村
 */
class LPageAccessCountDao extends BaseAspitFoodDao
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
     * [L_画面アクセス回数]の更新処理。
     *
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function update()
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
MERGE INTO [L_画面アクセス回数] WITH(ROWLOCK, UPDLOCK) USING (
 SELECT
 :url AS [URL]
,FORMAT(GETDATE(), 'yyyy/MM/dd') AS [年月日]
,:isAspit AS [管理者アクセスフラグ]
,2 AS [プログラム区分]
,FORMAT(GETDATE(), 'HH:mm:ss') AS [最終アクセス時刻]
) AS WORK
 ON [L_画面アクセス回数].[URL] = WORK.[URL]
 AND [L_画面アクセス回数].[年月日] = WORK.[年月日]
 AND [L_画面アクセス回数].[管理者アクセスフラグ] = WORK.[管理者アクセスフラグ]
 WHEN MATCHED THEN
 UPDATE SET
 [最終アクセス時刻] = WORK.[最終アクセス時刻]
,[回数] = [L_画面アクセス回数].[回数] + 1
 WHEN NOT MATCHED THEN
 INSERT (
 [URL]
,[年月日]
,[管理者アクセスフラグ]
,[プログラム区分]
,[最終アクセス時刻]
,[回数]
) VALUES (
 WORK.[URL]
,WORK.[年月日]
,WORK.[管理者アクセスフラグ]
,WORK.[プログラム区分]
,WORK.[最終アクセス時刻]
,1
);
SQL;
        //プリペアドステートメント（タイムアウト３秒）
        $stmt = $this->prepare($sql, 3);
        $url = $_SERVER['REQUEST_URI'];
        if (($pos = strpos($url, '?')) !== false) {
            //「?」以降の文字列を削除
            $url = substr($url, 0, $pos);
        }
        $stmt->bindStrValue('url', $url);
        $stmt->bindBoolValue('isAspit', ($aspitSession->logonUserType() === UserType::ASPIT || $aspitSession->adminUserType() === UserType::ASPIT));
        //MERGE実行
        $stmt->executeSql();
    }
}
