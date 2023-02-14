<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Seikyu\Dao;

//インポート
use App\Common\Dao\Food\Seikyu\BaseSeikyuDao;
use App\Common\Enum\Food\Seikyu\OnOff;
use App\Common\Enum\Food\Seikyu\TorikomiStatus;

/**
 * 外部請求データ取込のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 0.0.1   作成 by 田井中
 */
class Ashw013Dao extends BaseSeikyuDao
{
    /**
     * 請求書書式 取得処理
     *
     * @return array 請求書書式リスト
     */
    public function getSeikyukbnList(): array
    {
        //SQL構築
        $strSql = <<<SQL
SELECT
     [請求書書式]
    ,[請求書書式名]
FROM [dbo].[M_請求書発行基本設定] WITH (NOLOCK)
WHERE [M_請求書発行基本設定].[利用者区分] = :riyoshaKBN
AND [M_請求書発行基本設定].[階層1CD] = :kigyouCD
AND [請求書書式] > 0
SQL;
        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //ログインユーザで利用者CD制限
        $objStmt->bindStrValue('riyoshaKBN', $this->getAspitSession()->workSeikyuUserType());
        //ログインユーザで企業CD制限
        $objStmt->bindStrValue('kigyouCD', $this->getAspitSession()->workComCode());

        //データ取得
        $arrData = $objStmt->selectArrayData();
        $arrRet = [];
        foreach($arrData as $item) {
            $arrRet[$item['請求書書式']] = $item['請求書書式名'];
        }
        return $arrRet;
    }

    /**
     * T_外部請求取込 PKチェック
     *
     * @param int $intRiyoshaKbn 利用者区分
     * @param int $intKigyouCd   企業CD
     * @param string $strUuid    UUID
     * @return bool true/エラー、または登録あり、false/登録無し
     */
    public function checkGaibuSeikyuTorikomi(int $intRiyoshaKbn, int $intKigyouCd, string $strUuid): bool
    {
        //パラメータチェック
        if(empty($intRiyoshaKbn) || empty($intKigyouCd) || empty($strUuid)) return true;

        //SQL構築
        $strSql = <<<SQL
SELECT
    [利用者区分]
    ,[階層1CD]
    ,[UUID]
FROM [dbo].[T_外部請求取込] AS [外部請求取込] WITH (NOLOCK)
WHERE [外部請求取込].[利用者区分] = :riyoshaKBN
    AND [外部請求取込].[階層1CD] = :kigyouCD
    AND [外部請求取込].[UUID] = :uuid
SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //利用者区分CD制限
        $objStmt->bindIntValue('riyoshaKBN', $intRiyoshaKbn);
        //企業CD制限
        $objStmt->bindIntValue('kigyouCD', $intKigyouCd);
        //UUID
        $objStmt->bindStrValue('uuid', $strUuid);

        //データ取得
        return $objStmt->selectExistData();
    }

    /**
     * T_外部請求取込 登録処理
     *
     * @param array $dataParam 登録データ配列
     * @return int 登録件数
     */
    public function insertGaibuSeikyuTorikomi(array $arrDataParam): int
    {
        //SQL構築
        $strSql = <<<SQL
INSERT INTO [dbo].[T_外部請求取込] (
     [利用者区分]
    ,[階層1CD]
    ,[UUID]
    ,[請求書書式]
    ,[取込ﾌｧｲﾙ名]
    ,[取込ﾌｧｲﾙﾊﾟｽ]
    ,[取込開始日時]
    ,[取込終了日時]
    ,[取込ｽﾃｰﾀｽ]
    ,[ｴﾗｰﾌｧｲﾙ名]
    ,[ｴﾗｰﾌｧｲﾙﾊﾟｽ]
    ,[ｴﾗｰ確認ﾌﾗｸﾞ]
    ,[登録ﾕｰｻﾞID]
    ,[登録日時]
    ,[更新ﾕｰｻﾞID]
    ,[更新日時]
) VALUES (
      :num_RiyoshaKBN
    , :num_KigyoCD
    , :str_Uuid
    , :sel_SeikyuShoshiki
    , :txt_UploadfileName
    , :str_Uuid_path
    , NULL
    , NULL
    , :torikomi_status
    , NULL
    , NULL
    , :flg
    , :str_InsLoingID
    , getDate()
    , :str_UpdLoingID
    , getDate()
)
SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //ログインユーザで利用者区分CD制限
        $objStmt->bindIntValue('num_RiyoshaKBN', $this->getAspitSession()->workSeikyuUserType());
        //ログインユーザで企業CD制限
        $objStmt->bindIntValue('num_KigyoCD', (int)$this->getAspitSession()->workComCode());
        //UUID
        $objStmt->bindStrValue('str_Uuid', $arrDataParam['upfile_uuid']);
        //請求書書式
        $objStmt->bindIntValue('sel_SeikyuShoshiki', $arrDataParam['sel_SeikyuShoshiki']);
        //取込ﾌｧｲﾙ名
        $objStmt->bindStrValue('txt_UploadfileName', $arrDataParam['txt_UploadfileName']);
        //取込ﾌｧｲﾙﾊﾟｽ
        $objStmt->bindStrValue('str_Uuid_path', $arrDataParam['uuid_path'].DS);
        //取込ｽﾃｰﾀｽ
        $objStmt->bindIntValue('torikomi_status', TorikomiStatus::NOT_IMPORTED);
        //ｴﾗｰ確認ﾌﾗｸﾞ
        $objStmt->bindIntValue('flg', OnOff::OFF);
        //登録ﾕｰｻﾞID
        $objStmt->bindStrValue('str_InsLoingID', $this->getAspitSession()->logonUserId());
        //更新ﾕｰｻﾞID
        $objStmt->bindStrValue('str_UpdLoingID', $this->getAspitSession()->logonUserId());

        //INSERT実行
        return $objStmt->executeSql();
    }
}