<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Seikyu\Dao;

//インポート
use App\Common\Dao\Food\Seikyu\BaseSeikyuDao;
use App\Common\Enum\Food\Seikyu\ModuleKind;

/**
 * 承認フロー設定マスタ詳細のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 0.0.1   作成 by 村上瑞那
 */
class Asuw005Dao extends BaseSeikyuDao
{

    /**
     * M_ユーザマスタ データ取得
     *
     * @return array M_承認ﾌﾛｰ条件設定マスタ データ配列
     */
    public function getShouninUserData(): array
    {
        //SQL構築
        $strSql = <<<SQL
SELECT
         [ﾕｰｻﾞID]
        ,[ﾕｰｻﾞ名]
FROM [dbo].[M_ユーザ] WITH (NOLOCK)
WHERE   [企業CD] = :kigyouCD
ORDER BY [ﾕｰｻﾞID]
SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //ログインユーザで企業CD制限
        $objStmt->bindStrValue('kigyouCD', $this->getAspitSession()->workComCode());

        //データ取得
        $arrData = $objStmt->selectArrayData();

        $arrRet = [];
        foreach($arrData as $item) {
            $arrRet[$item['ﾕｰｻﾞID']] = $item['ﾕｰｻﾞID'] . "　" . $item['ﾕｰｻﾞ名'];
        }
        return $arrRet;
    }

    /**
     * M_承認ﾙｰﾄマスタ データ取得
     *
     * @param int $intRouteId
     * @return array M_承認ﾙｰﾄマスタ データ配列
     */
    public function getShoninRoute(int $intRouteId): array
    {
        //SQL構築
        $strSql = <<<SQL
SELECT [承認ﾙｰﾄID] AS hid_RouteId
    ,[承認ﾙｰﾄ名] AS txt_ShouninFlowName
    ,[ﾕｰｻﾞID_1] AS sel_Shouninsha1
    ,ISNULL([ﾕｰｻﾞID_2], 0) AS sel_Shouninsha2
    ,ISNULL([ﾕｰｻﾞID_3], 0) AS sel_Shouninsha3
    ,ISNULL([ﾕｰｻﾞID_4], 0) AS sel_Shouninsha4
    ,ISNULL([ﾕｰｻﾞID_5], 0) AS sel_Shouninsha5
FROM [dbo].[M_承認ﾙｰﾄ] WITH (NOLOCK)
WHERE [承認ﾙｰﾄID] = $intRouteId
SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //データ取得
        return $objStmt->selectArrayData();
    }

    /**
     * 直前に採番されたﾙｰﾄID取得
     *
     * @return string
     */
    public function getinsertRouteId(): string
    {
        //SQL構築
        $strSql = <<<SQL
SELECT @@IDENTITY
SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //データ取得
        return $objStmt->selectFirstData();
    }

    /**
     * M_承認ﾙｰﾄ 登録 新規登録
     *
     * @param array $arrDataParam 登録データ配列
     * @return int 登録件数
     */
    public function insertShouninRoute(array $arrPostParams): int
    {
        //SQL構築
        $strSql = <<<SQL
INSERT INTO [dbo].[M_承認ﾙｰﾄ] (
    [種別]
    ,[階層1CD]
    ,[利用者区分]
    ,[承認ﾙｰﾄ名]
    ,[ﾕｰｻﾞID_1]
    ,[階層1CD_1]
    ,[階層2CD_1]
    ,[ﾕｰｻﾞID_2]
    ,[階層1CD_2]
    ,[階層2CD_2]
    ,[ﾕｰｻﾞID_3]
    ,[階層1CD_3]
    ,[階層2CD_3]
    ,[ﾕｰｻﾞID_4]
    ,[階層1CD_4]
    ,[階層2CD_4]
    ,[ﾕｰｻﾞID_5]
    ,[階層1CD_5]
    ,[階層2CD_5]
    ,[登録ﾕｰｻﾞID]
    ,[登録日時]
    ,[更新ﾕｰｻﾞID]
    ,[更新日時]
) VALUES (
    :kind
    , :kigyouCD
    , :riyouKbn
    , :routeName
    , :userId_1
    , :kaisou1Cd_1
    , :kaisou2Cd_1
SQL;
    if(!empty($arrPostParams['sel_Shouninsha2'])) {
        $strSql .= " , :userId_2";
        $strSql .= " , :kaisou1Cd_2";
        $strSql .= " , :kaisou2Cd_2";
    } else {
        $strSql .= " , NULL";
        $strSql .= " , NULL";
        $strSql .= " , NULL";
    }
    if(!empty($arrPostParams['sel_Shouninsha3'])) {
        $strSql .= " , :userId_3";
        $strSql .= " , :kaisou1Cd_3";
        $strSql .= " , :kaisou2Cd_3";
    } else {
        $strSql .= " , NULL";
        $strSql .= " , NULL";
        $strSql .= " , NULL";
    }
    if(!empty($arrPostParams['sel_Shouninsha4'])) {
        $strSql .= " , :userId_4";
        $strSql .= " , :kaisou1Cd_4";
        $strSql .= " , :kaisou2Cd_4";
    } else {
        $strSql .= " , NULL";
        $strSql .= " , NULL";
        $strSql .= " , NULL";
    }
    if(!empty($arrPostParams['sel_Shouninsha5'])) {
        $strSql .= " , :userId_5";
        $strSql .= " , :kaisou1Cd_5";
        $strSql .= " , :kaisou2Cd_5";
    } else {
        $strSql .= " , NULL";
        $strSql .= " , NULL";
        $strSql .= " , NULL";
    }
$strSql .= <<<SQL
    , :insertUserId
    , GetDate()
    , :updateUserId
    , GetDate()
)
SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //種別
        $objStmt->bindIntValue('kind', ModuleKind::UKETORI);
        //ログインユーザで企業CD制限
        $objStmt->bindStrValue('kigyouCD', $this->getAspitSession()->workComCode());
        //ログインユーザで利用者区分制限
        $objStmt->bindIntValue('riyouKbn', $this->getAspitSession()->workSeikyuUserType());
        // 承認フロー名
        $objStmt->bindStrValue('routeName', $arrPostParams['txt_ShouninFlowName']);

        // 承認者1のid
        $objStmt->bindStrValue('userId_1', $arrPostParams['sel_Shouninsha1']);
        // 承認者1の階層1コード
        $objStmt->bindStrValue('kaisou1Cd_1', $this->getAspitSession()->workComCode());
        // 承認者1の階層2コード
        $objStmt->bindIntValue('kaisou2Cd_1', $this->getAspitSession()->workBrcCode());

        // 承認者2
        if(!empty($arrPostParams['sel_Shouninsha2'])) {
            $objStmt->bindStrValue('userId_2', $arrPostParams['sel_Shouninsha2']);
            // 承認者2の階層1コード
            $objStmt->bindStrValue('kaisou1Cd_2', $this->getAspitSession()->workComCode());
            // 承認者2の階層2コード
            $objStmt->bindIntValue('kaisou2Cd_2', $this->getAspitSession()->workBrcCode());
        }

        // 承認者3
        if(!empty($arrPostParams['sel_Shouninsha3'])) {
            $objStmt->bindStrValue('userId_3', $arrPostParams['sel_Shouninsha3']);
            // 承認者3の階層1コード
            $objStmt->bindStrValue('kaisou1Cd_3', $this->getAspitSession()->workComCode());
            // 承認者3の階層2コード
            $objStmt->bindIntValue('kaisou2Cd_3', $this->getAspitSession()->workBrcCode());
        }

        // 承認者4
        if(!empty($arrPostParams['sel_Shouninsha4'])) {
            $objStmt->bindStrValue('userId_4', $arrPostParams['sel_Shouninsha4']);
            // 承認者4の階層1コード
            $objStmt->bindStrValue('kaisou1Cd_4', $this->getAspitSession()->workComCode());
            // 承認者4の階層2コード
            $objStmt->bindIntValue('kaisou2Cd_4', $this->getAspitSession()->workBrcCode());
        }

        // 承認者5
        if(!empty($arrPostParams['sel_Shouninsha5'])) {
            $objStmt->bindStrValue('userId_5', $arrPostParams['sel_Shouninsha5']);
            // 承認者5の階層1コード
            $objStmt->bindStrValue('kaisou1Cd_5', $this->getAspitSession()->workComCode());
            // 承認者5の階層2コード
            $objStmt->bindIntValue('kaisou2Cd_5', $this->getAspitSession()->workBrcCode());
        }

        //登録ユーザID
        $objStmt->bindStrValue('insertUserId', $this->getAspitSession()->logonUserId());
        //更新ユーザID
        $objStmt->bindStrValue('updateUserId', $this->getAspitSession()->logonUserId());

        // INSERT実行
        return $objStmt->executeSql();
    }

    /**
     * M_承認ﾌﾛｰ条件設定 登録 新規登録
     *
     * @param string $strInsertRouteId 直前に採番されたﾙｰﾄID取得
     * @return int 登録件数
     */
    public function insertShouninJouken(string $strInsertRouteId): int
    {
        //SQL構築
        $strSql = <<<SQL
INSERT INTO [dbo].[M_承認ﾌﾛｰ条件設定] (
    [種別]
    ,[階層1CD]
    ,[利用者区分]
    ,[行No]
    ,[承認利用者区分]
    ,[発行種別]
    ,[承認階層1CD]
    ,[承認階層2CD]
    ,[承認階層3CD]
    ,[評価順]
    ,[承認ﾙｰﾄID]
    ,[登録ﾕｰｻﾞID]
    ,[登録日時]
    ,[更新ﾕｰｻﾞID]
    ,[更新日時]
) VALUES (
    :kind
    , :kigyouCD
    , :riyouKbn
    , 1
    , :shouninRiyouKbn
    , :hakkokind
    , :kaisou1Cd
    , :kaisou2Cd
    , 0
    , 1
    , $strInsertRouteId
    , :insertUserId
    , GetDate()
    , :updateUserId
    , GetDate()
)
SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //種別
        $objStmt->bindIntValue('kind', ModuleKind::UKETORI);
        //ログインユーザで企業CD制限
        $objStmt->bindStrValue('kigyouCD', $this->getAspitSession()->workComCode());
        //ログインユーザで利用者区分制限
        $objStmt->bindIntValue('riyouKbn', $this->getAspitSession()->workSeikyuUserType());
        //承認利用者区分
        $objStmt->bindIntValue('shouninRiyouKbn', $this->getAspitSession()->workSeikyuUserType());
        //発行種別
        $objStmt->bindIntValue('hakkokind', ModuleKind::UKETORI);
        //承認階層1CD
        $objStmt->bindStrValue('kaisou1Cd', $this->getAspitSession()->workComCode());
        //承認階層2CD
        $objStmt->bindIntValue('kaisou2Cd', $this->getAspitSession()->workBrcCode());
        //登録ユーザID
        $objStmt->bindStrValue('insertUserId', $this->getAspitSession()->logonUserId());
        //更新ユーザID
        $objStmt->bindStrValue('updateUserId', $this->getAspitSession()->logonUserId());

        //INSERT実行
        return $objStmt->executeSql();
    }

    /**
     * M_承認ﾌﾛｰ条件設定 全ての条件に当てはまらない場合の承認ﾙｰﾄ登録 新規登録
     *
     * @param string $strInsertRouteId 直前に採番されたﾙｰﾄID取得
     * @return int 登録件数
     */
    public function insertShouninBasic(string $strInsertRouteId): int
    {
        //SQL構築
        $strSql = <<<SQL
INSERT INTO [dbo].[M_承認ﾌﾛｰ条件設定] (
    [種別]
    ,[階層1CD]
    ,[利用者区分]
    ,[行No]
    ,[承認利用者区分]
    ,[発行種別]
    ,[承認階層1CD]
    ,[承認階層2CD]
    ,[承認階層3CD]
    ,[評価順]
    ,[承認ﾙｰﾄID]
    ,[登録ﾕｰｻﾞID]
    ,[登録日時]
    ,[更新ﾕｰｻﾞID]
    ,[更新日時]
) VALUES (
    :kind
    , :kigyouCD
    , :riyouKbn
    , 2
    , NULL
    , NULL
    , NULL
    , NULL
    , NULL
    , 2
    , $strInsertRouteId
    , :insertUserId
    , GetDate()
    , :updateUserId
    , GetDate()
)
SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //種別
        $objStmt->bindIntValue('kind', ModuleKind::UKETORI);
        //ログインユーザで企業CD制限
        $objStmt->bindStrValue('kigyouCD', $this->getAspitSession()->workComCode());
        //ログインユーザで利用者区分制限
        $objStmt->bindIntValue('riyouKbn', $this->getAspitSession()->workSeikyuUserType());
        //登録ユーザID
        $objStmt->bindStrValue('insertUserId', $this->getAspitSession()->logonUserId());
        //更新ユーザID
        $objStmt->bindStrValue('updateUserId', $this->getAspitSession()->logonUserId());

        //INSERT実行
        return $objStmt->executeSql();
    }

    /**
     * M_承認ﾙｰﾄマスタ データ　更新
     *
     * @param array $arrDataParam
     * @return int 更新件数
     */
    public function updateShouninRoute(array $arrPostParams): int
    {
        //SQL構築
        $strSql = <<<SQL
UPDATE [dbo].[M_承認ﾙｰﾄ]
SET [種別] = :kind
    ,[承認ﾙｰﾄ名] = :routeName
    ,[ﾕｰｻﾞID_1] = :userId_1
    ,[階層1CD_1] = :kaisou1Cd_1
    ,[階層2CD_1] = :kaisou2Cd_1
    ,[ﾕｰｻﾞID_2]
SQL;
        if(!empty($arrPostParams['sel_Shouninsha2'])) {
            $strSql .= " = :userId_2";
        } else {
            $strSql .= " = NULL";
        }
$strSql .= <<<SQL
    ,[階層1CD_2]
SQL;
        if(!empty($arrPostParams['sel_Shouninsha2'])) {
            $strSql .= " = :kaisou1Cd_2";
        } else {
            $strSql .= " = NULL";
        }
$strSql .= <<<SQL
    ,[階層2CD_2]
SQL;
        if(!empty($arrPostParams['sel_Shouninsha2'])) {
            $strSql .= " = :kaisou2Cd_2";
        } else {
            $strSql .= " = NULL";
        }
$strSql .= <<<SQL
    ,[ﾕｰｻﾞID_3]
SQL;
        if(!empty($arrPostParams['sel_Shouninsha3'])) {
            $strSql .= " = :userId_3";
        } else {
            $strSql .= " = NULL";
        }
$strSql .= <<<SQL
    ,[階層1CD_3]
SQL;
        if(!empty($arrPostParams['sel_Shouninsha3'])) {
            $strSql .= " = :kaisou1Cd_3";
        } else {
            $strSql .= " = NULL";
        }
$strSql .= <<<SQL
    ,[階層2CD_3]
SQL;
        if(!empty($arrPostParams['sel_Shouninsha3'])) {
            $strSql .= " = :kaisou2Cd_3";
        } else {
            $strSql .= " = NULL";
        }
$strSql .= <<<SQL
    ,[ﾕｰｻﾞID_4]
SQL;
        if(!empty($arrPostParams['sel_Shouninsha4'])) {
            $strSql .= " = :userId_4";
        } else {
            $strSql .= " = NULL";
        }
$strSql .= <<<SQL
    ,[階層1CD_4]
SQL;
        if(!empty($arrPostParams['sel_Shouninsha4'])) {
            $strSql .= " = :kaisou1Cd_4";
        } else {
            $strSql .= " = NULL";
        }
$strSql .= <<<SQL
    ,[階層2CD_4]
SQL;
        if(!empty($arrPostParams['sel_Shouninsha4'])) {
            $strSql .= " = :kaisou2Cd_4";
        } else {
            $strSql .= " = NULL";
        }
$strSql .= <<<SQL
    ,[ﾕｰｻﾞID_5]
SQL;
        if(!empty($arrPostParams['sel_Shouninsha5'])) {
            $strSql .= " = :userId_5";
        } else {
            $strSql .= " = NULL";
        }
$strSql .= <<<SQL
    ,[階層1CD_5]
SQL;
        if(!empty($arrPostParams['sel_Shouninsha5'])) {
            $strSql .= " = :kaisou1Cd_5";
        } else {
            $strSql .= " = NULL";
        }
$strSql .= <<<SQL
    ,[階層2CD_5]
SQL;
        if(!empty($arrPostParams['sel_Shouninsha5'])) {
            $strSql .= " = :kaisou2Cd_5";
        } else {
            $strSql .= " = NULL";
        }
$strSql .= <<<SQL
    ,[更新ﾕｰｻﾞID] = :updateUserId
    ,[更新日時] = GetDate()
WHERE [承認ﾙｰﾄID] = :routeId
SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);

        // 種別
        $objStmt->bindIntValue('kind', ModuleKind::UKETORI);
        // 承認フロー名
        $objStmt->bindStrValue('routeName', $arrPostParams['txt_ShouninFlowName']);

        // 承認者1のid
        $objStmt->bindStrValue('userId_1', $arrPostParams['sel_Shouninsha1']);
        // 承認者1の階層1コード
        $objStmt->bindStrValue('kaisou1Cd_1', $this->getAspitSession()->workComCode());
        // 承認者1の階層2コード
        $objStmt->bindIntValue('kaisou2Cd_1', $this->getAspitSession()->workBrcCode());

        // 承認者2
        if(!empty($arrPostParams['sel_Shouninsha2'])) {
            $objStmt->bindStrValue('userId_2', $arrPostParams['sel_Shouninsha2']);
            // 承認者2の階層1コード
            $objStmt->bindStrValue('kaisou1Cd_2', $this->getAspitSession()->workComCode());
            // 承認者2の階層2コード
            $objStmt->bindIntValue('kaisou2Cd_2', $this->getAspitSession()->workBrcCode());
        }

        // 承認者3
        if(!empty($arrPostParams['sel_Shouninsha3'])) {
            $objStmt->bindStrValue('userId_3', $arrPostParams['sel_Shouninsha3']);
            // 承認者3の階層1コード
            $objStmt->bindStrValue('kaisou1Cd_3', $this->getAspitSession()->workComCode());
            // 承認者3の階層2コード
            $objStmt->bindIntValue('kaisou2Cd_3', $this->getAspitSession()->workBrcCode());
        }

        // 承認者4
        if(!empty($arrPostParams['sel_Shouninsha4'])) {
            $objStmt->bindStrValue('userId_4', $arrPostParams['sel_Shouninsha4']);
            // 承認者4の階層1コード
            $objStmt->bindStrValue('kaisou1Cd_4', $this->getAspitSession()->workComCode());
            // 承認者4の階層2コード
            $objStmt->bindIntValue('kaisou2Cd_4', $this->getAspitSession()->workBrcCode());
        }

        // 承認者5
        if(!empty($arrPostParams['sel_Shouninsha5'])) {
            $objStmt->bindStrValue('userId_5', $arrPostParams['sel_Shouninsha5']);
            // 承認者5の階層1コード
            $objStmt->bindStrValue('kaisou1Cd_5', $this->getAspitSession()->workComCode());
            // 承認者5の階層2コード
            $objStmt->bindIntValue('kaisou2Cd_5', $this->getAspitSession()->workBrcCode());
        }

        // 更新ユーザ
        $objStmt->bindStrValue('updateUserId', $this->getAspitSession()->logonUserId());
        // 承認ﾙｰﾄID
        $objStmt->bindStrValue('routeId', $arrPostParams['routeid']);

        //UPDATE実行
        return $objStmt->executeSql();
    }
}
