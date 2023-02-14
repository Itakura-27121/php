<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Seikyu\Dao;

//インポート
use App\Common\Dao\Food\Seikyu\BaseSeikyuDao;

/**
 * 請求書受取設定一覧のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 0.0.1   作成 by 野島
 */
class Asuw003Dao extends BaseSeikyuDao
{
    /**
     * M_請求階層1 取得処理
     *
     * @param int $intRiyousyaKubun 利用者区分
     * @param int $intKaisou1CD 階層1CD
     * @return array 表示用データ
     * @throws AspitException DBエラー発生時
     */
    public function getSeikyuKaisou1Data(int $intRiyousyaKubun, int $intKaisou1CD): array
    {
        // SQL構築
        $strSql = <<<SQL
SELECT
    [名称]
FROM
    [dbo].[M_請求階層1] WITH(NOLOCK)
WHERE
    [利用者区分] = :userType
AND [階層1CD] = :kigyoCD
SQL;

        // プリペアドステートメント
        $objStmt = $this->prepare($strSql);

        $objStmt->bindIntValue('userType', $intRiyousyaKubun);
        $objStmt->bindIntValue('kigyoCD', $intKaisou1CD);
        /*
        echo "intRiyousyaKubun::".$intRiyousyaKubun."<br>\n";
        echo "kigyoCD::".$intKaisou1CD."<br>\n";
        $a = $objStmt->selectArrayData();
        var_dump($a);
        exit;
        */
        return $objStmt->selectArrayData();
        //return $objStmt->selectFirstRow();
    }

    /**
     * M_請求書受取個別設定 取得処理
     *
     * @param int $intRiyousyaKubun 発行利用者区分
     * @param int $intKaisou1CD 発行階層1CD
     * @return array 表示用データ
     * @throws AspitException DBエラー発生時
     */
    public function getSeikyuUketoriKobetsu(int $intRiyousyaKubun, int $intKaisou1CD): array
    {
        // SQL構築
        $strSql = <<<SQL
SELECT
    [ﾒｰﾙｱﾄﾞﾚｽ1]
    ,[ﾒｰﾙｱﾄﾞﾚｽ2]
    ,[ﾒｰﾙｱﾄﾞﾚｽ3]
    ,[ﾒｰﾙｱﾄﾞﾚｽ4]
    ,[ﾒｰﾙｱﾄﾞﾚｽ5]
    ,[承認ﾌﾛｰ利用有無]
FROM
    [dbo].[M_請求書受取個別設定] WITH(NOLOCK)
WHERE
    [利用者区分] = :userType
AND [階層1CD] = :kigyoCD
AND [発行利用者区分] = :hakkouUserType
AND [発行階層1CD] = :hakkouKigyoCD
SQL;

        // プリペアドステートメント
        $objStmt = $this->prepare($strSql);

        $objStmt->bindIntValue('userType', $this->getAspitSession()->workUserType());
        $objStmt->bindIntValue('kigyoCD', $this->getAspitSession()->workComCode());
        $objStmt->bindIntValue('hakkouUserType', $intRiyousyaKubun);
        $objStmt->bindIntValue('hakkouKigyoCD', $intKaisou1CD);

        return $objStmt->selectArrayData();
    }

    /**
     * M_請求書受取個別設定 登録処理
     *
     * @param array $arrDataParams 入力項目配列
     * @return int SQL実行結果
     * @throws AspitException DBエラー発生時
     */
    function insertSeikyusyoUketori(array $arrDataParams): int
    {
        // SQL構築
        $strSql = <<<SQL
INSERT INTO [M_請求書受取個別設定]
           ([利用者区分]
           ,[階層1CD]
           ,[発行利用者区分]
           ,[発行階層1CD]
           ,[ﾒｰﾙｱﾄﾞﾚｽ1]
           ,[ﾒｰﾙｱﾄﾞﾚｽ2]
           ,[ﾒｰﾙｱﾄﾞﾚｽ3]
           ,[ﾒｰﾙｱﾄﾞﾚｽ4]
           ,[ﾒｰﾙｱﾄﾞﾚｽ5]
           ,[承認ﾌﾛｰ利用有無]
           ,[登録ﾕｰｻﾞID]
           ,[登録日時]
           ,[更新ﾕｰｻﾞID]
           ,[更新日時])
     VALUES
           (:userType
           ,:kigyoCD
           ,:hakkouUserType
           ,:hakkouKigyoCD
           ,:mailaddress1
           ,:mailaddress2
           ,:mailaddress3
           ,:mailaddress4
           ,:mailaddress5
           ,:syoninFlow
           ,:insertUser
           ,getDate()
           ,:updateUser
           ,getDate())
SQL;
        // プリペアドステートメント
        $objStmt = $this->prepare($strSql);

        $objStmt->bindIntValue('userType', $this->getAspitSession()->workUserType());
        $objStmt->bindStrValue('kigyoCD', $this->getAspitSession()->workComCode());
        $objStmt->bindIntValue('hakkouUserType', $arrDataParams['riyousyaKubun']);
        $objStmt->bindIntValue('hakkouKigyoCD', $arrDataParams['kaisou1CD']);

        // 入力内容セット
        $objStmt->bindStrValue('mailaddress1', $arrDataParams['txt_mailaddress_1']);
        $objStmt->bindStrValue('mailaddress2', $arrDataParams['txt_mailaddress_2']);
        $objStmt->bindStrValue('mailaddress3', $arrDataParams['txt_mailaddress_3']);
        $objStmt->bindStrValue('mailaddress4', $arrDataParams['txt_mailaddress_4']);
        $objStmt->bindStrValue('mailaddress5', $arrDataParams['txt_mailaddress_5']);
        $objStmt->bindIntValue('syoninFlow', $arrDataParams['sel_syonin_flow']);
        $objStmt->bindStrValue('insertUser', $this->getAspitSession()->logonUserId());
        $objStmt->bindStrValue('updateUser', $this->getAspitSession()->logonUserId());

        // INSERT実行
        return $objStmt->executeSql();
    }

    /**
     * M_請求書受取個別設定 更新処理
     *
     * @param array $arrDataParams 入力項目配列
     * @return int SQL実行結果
     * @throws AspitException DBエラー発生時
     */
    function updateSeikyusyoUketori(array $arrDataParams): int
    {
        // SQL構築
        $strSql = <<<SQL
UPDATE [dbo].[M_請求書受取個別設定]
   SET [ﾒｰﾙｱﾄﾞﾚｽ1] = :mailaddress1
      ,[ﾒｰﾙｱﾄﾞﾚｽ2] = :mailaddress2
      ,[ﾒｰﾙｱﾄﾞﾚｽ3] = :mailaddress3
      ,[ﾒｰﾙｱﾄﾞﾚｽ4] = :mailaddress4
      ,[ﾒｰﾙｱﾄﾞﾚｽ5] = :mailaddress5
      ,[承認ﾌﾛｰ利用有無] = :syoninFlow
      ,[更新ﾕｰｻﾞID] = :updateUser
      ,[更新日時] = getDate()
 WHERE      [利用者区分] = :userType
        AND [階層1CD] = :kigyoCD
        AND [発行利用者区分] = :hakkouUserType
        AND [発行階層1CD] = :hakkouKigyoCD

SQL;

        // プリペアドステートメント
        $objStmt = $this->prepare($strSql);

        // 入力内容セット
        $objStmt->bindStrValue('mailaddress1', $arrDataParams['txt_mailaddress_1']);
        $objStmt->bindStrValue('mailaddress2', $arrDataParams['txt_mailaddress_2']);
        $objStmt->bindStrValue('mailaddress3', $arrDataParams['txt_mailaddress_3']);
        $objStmt->bindStrValue('mailaddress4', $arrDataParams['txt_mailaddress_4']);
        $objStmt->bindStrValue('mailaddress5', $arrDataParams['txt_mailaddress_5']);
        $objStmt->bindIntValue('syoninFlow', $arrDataParams['sel_syonin_flow']);
        $objStmt->bindStrValue('updateUser', $this->getAspitSession()->logonUserId());

        // 条件セット
        $objStmt->bindIntValue('userType', $this->getAspitSession()->workUserType());
        $objStmt->bindStrValue('kigyoCD', $this->getAspitSession()->workComCode());
        $objStmt->bindIntValue('hakkouUserType', $arrDataParams['riyousyaKubun']);
        $objStmt->bindIntValue('hakkouKigyoCD', $arrDataParams['kaisou1CD']);

        // UPDATE実行
        return $objStmt->executeSql(); 
    }

}