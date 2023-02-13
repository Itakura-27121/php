<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Seikyu\Dao;

//インポート
use App\Common\Dao\Food\Seikyu\BaseSeikyuDao;

/**
 * 請求書受取基本設定のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 0.0.1   作成 by 野島
 */
class Asuw001Dao extends BaseSeikyuDao
{
    /**
     * M_請求書受取基本設定 取得処理
     *
     *
     * @return array 受取基本設定
     * @throws AspitException DBエラー発生時
     */
    public function getSeikyusyoUketoriKihon():array
    {
        // SQL構築
        $sql = <<<SQL
SELECT
    CASE WHEN [K].[承認ﾌﾛｰ利用有無] = 1 THEN '利用する'
        ELSE '利用しない'
     END AS '承認ﾌﾛｰ'
FROM
    [dbo].[M_請求書受取基本設定] AS [K] WITH(NOLOCK)
WHERE
    [K].[利用者区分] = :userType
AND [K].[階層1CD] = :kigyouCD
SQL;

        // プリペアドステートメント
        $stmt = $this->prepare($sql);
        // ログインユーザで企業CD制限
        $stmt->bindIntValue('userType', $this->getAspitSession()->workUserType());
        $stmt->bindIntValue('kigyouCD', $this->getAspitSession()->workComCode());

        return $stmt->selectArrayData();
    }

    /**
     * M_請求書受取基本設定 作成処理
     *
     * @param int $intSyoninFlg 承認ﾌﾛｰ利用有無
     * @return int 登録件数
     * @throws AspitException DBエラー発生時
     */
    public function insertSeikyusyoUketoriKihon(int $intSyoninFlg ):int
    {
        // SQL構築
        $sql = <<<SQL
INSERT INTO [M_請求書受取基本設定]
([利用者区分]
,[階層1CD]
,[承認ﾌﾛｰ利用有無]
,[登録ﾕｰｻﾞID]
,[登録日時]
,[更新ﾕｰｻﾞID]
,[更新日時]
)
VALUES
(:userType
,:kigyouCD
,:syouninFlg
,:insertUser
,getDate()
,:updateUser
,getDate()
)
SQL;

        // プリペアドステートメント
        $stmt = $this->prepare($sql);

        $stmt->bindIntValue('userType', $this->getAspitSession()->workUserType());
        $stmt->bindIntValue('kigyouCD', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('syouninFlg', $intSyoninFlg);
        $stmt->bindStrValue('insertUser', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateUser', $this->getAspitSession()->logonUserId());

        $intRowCount = $stmt->executeSql();
        $stmt = NULL;
        return $intRowCount;
    }

    /**
     * M_請求書受取基本設定 更新処理
     *
     * @param int $intSyoninFlg 承認ﾌﾛｰ利用有無
     * @return int
     * @throws AspitException DBエラー発生時
     */
    public function updateSeikyusyoUketoriKihon(int $intSyoninFlg ):int
    {
        // SQL構築
        $sql = <<<SQL
UPDATE [M_請求書受取基本設定] SET
    [承認ﾌﾛｰ利用有無] = :syouninFlg,
    [更新ﾕｰｻﾞID] = :updateUser,
    [更新日時] = getDate()
WHERE [利用者区分] = :userType
    AND [階層1CD] = :kigyouCD
SQL;

        // プリペアドステートメント
        $stmt = $this->prepare($sql);

        $stmt->bindIntValue('userType', $this->getAspitSession()->workUserType());
        $stmt->bindIntValue('kigyouCD', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('syouninFlg', $intSyoninFlg);
        $stmt->bindStrValue('updateUser', $this->getAspitSession()->logonUserId());

        $intRowCount = $stmt->executeSql();
        $stmt = NULL;
        return $intRowCount;
    }

    /*
    * M_請求書契約 取得処理
    *
    * ＊TODO）現在仕様不明のため、将来取得方法が変更されます。
    *
    * @return array 仕入先CD=>仕入先略称のリスト
    * @throws AspitException DBエラー発生時
    */
    public function getUketoriList(): array
    {
       // SQL構築
       $sql = <<<SQL

SELECT
    [K].[受取先階層1CD]
   ,[M].[名称]
FROM [dbo].[M_請求書契約] K WITH (NOLOCK)
INNER JOIN [dbo].[M_請求階層1] M
ON [K].[受取先利用者区分] = [M].[利用者区分]
AND [K].[受取先階層1CD] = [M].[階層1CD]
WHERE [K].[利用者区分] = :userType
AND [K].[階層1CD] = :kigyouCD
SQL;
        // プリペアドステートメント
        $stmt = $this->prepare($sql);
        // ログインユーザで企業CD制限
        $stmt->bindIntValue('userType', $this->getAspitSession()->workUserType());
        $stmt->bindStrValue('kigyouCD', $this->getAspitSession()->workComCode());

        // データ取得
        $arrData = $stmt->selectArrayData();
        $arrRet = [];
        foreach($arrData as $item) {
            $arrRet[$item['受取先階層1CD']] = $item['名称'];
        }
        return $arrRet;
    }

}