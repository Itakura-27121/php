<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Dao\Food\Seikyu;

//インポート
use App\Common\Dao\Food\Seikyu\BaseSeikyuDao;
use App\Common\Item\AspitItem;
use App\Common\Enum\Food\Seikyu\ModuleKind;

/**
 * 権限処理用のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 0.0.1   作成 by 中村憲一
 */
class roleDao extends BaseSeikyuDao
{
    // 定数
    const DISABLED_USER_TYPE = 0;
    const DISABLED_HIERARCHY_1_CD = 0;

    /**
     * 権限取得、設定
     * 現在のログインユーザの権限設定を取得
     * 
     * @return array 権限データ
     */
    public function getFncAuth(): array
    {
        //SQL構築
        $strSql = <<<SQL
SELECT
    [M_ﾛｰﾙ].[種別],
    ISNULL([M_ﾛｰﾙ].[全階層閲覧ﾌﾗｸﾞ], 0) AS [全階層閲覧ﾌﾗｸﾞ],
    [機能ID],
    [参照ﾌﾗｸﾞ],
    [登録ﾌﾗｸﾞ],
    [承認ﾌﾗｸﾞ],
    [公開ﾌﾗｸﾞ],
    [DLﾌﾗｸﾞ]
FROM [M_ﾕｰｻﾞ×ﾛｰﾙ] WITH (NOLOCK)
INNER JOIN [M_ﾛｰﾙ] WITH (NOLOCK)
    ON [M_ﾕｰｻﾞ×ﾛｰﾙ].[利用者区分] = [M_ﾛｰﾙ].[利用者区分]
    AND [M_ﾕｰｻﾞ×ﾛｰﾙ].[階層1CD] = [M_ﾛｰﾙ].[階層1CD]
    AND [M_ﾕｰｻﾞ×ﾛｰﾙ].[ﾛｰﾙCD] = [M_ﾛｰﾙ].[ﾛｰﾙCD]
INNER JOIN [M_ﾛｰﾙ設定] WITH (NOLOCK)
    ON [M_ﾛｰﾙ].[利用者区分] = [M_ﾛｰﾙ設定].[利用者区分]
    AND [M_ﾛｰﾙ].[階層1CD] = [M_ﾛｰﾙ設定].[階層1CD]
    AND [M_ﾛｰﾙ].[ﾛｰﾙCD] = [M_ﾛｰﾙ設定].[ﾛｰﾙCD]
WHERE   [M_ﾕｰｻﾞ×ﾛｰﾙ].[ﾕｰｻﾞ企業CD] = :ComCode
    AND [M_ﾕｰｻﾞ×ﾛｰﾙ].[ﾕｰｻﾞ店舗CD] = :BrcCode
    AND [M_ﾕｰｻﾞ×ﾛｰﾙ].[ﾕｰｻﾞID]     = :UserId
SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //ログインユーザで企業CD制限
        $objStmt->bindStrValue('ComCode', $this->getAspitSession()->logonComCode());
        $objStmt->bindStrValue('BrcCode', $this->getAspitSession()->logonBrcCode());
        $objStmt->bindStrValue('UserId', $this->getAspitSession()->logonUserId());

        //データ取得
        $arrData = $objStmt->selectArrayData();
        $arrRet[ModuleKind::HAKKOU]['acl'] = false;
        $arrRet[ModuleKind::UKETORI]['acl'] = false;
        foreach($arrData as $arrItem) {
            //全階層閲覧フラグ
            if($arrItem['全階層閲覧ﾌﾗｸﾞ']) $arrRet[$arrItem['種別']]['acl'] = true;
            //各権限フラグ
            if(isset($arrRet[$arrItem['機能ID']]))
            {
                //重複はor演算
                $arrRet[$arrItem['機能ID']] = [
                    'ref' => (bool)($arrRet[$arrItem['機能ID']]['ref'] or $arrItem['参照ﾌﾗｸﾞ']),
                    'reg' => (bool)($arrRet[$arrItem['機能ID']]['reg'] or $arrItem['登録ﾌﾗｸﾞ']),
                    'app' => (bool)($arrRet[$arrItem['機能ID']]['app'] or $arrItem['承認ﾌﾗｸﾞ']),
                    'rel' => (bool)($arrRet[$arrItem['機能ID']]['rel'] or $arrItem['公開ﾌﾗｸﾞ']),
                    'dl'  => (bool)($arrRet[$arrItem['機能ID']]['dl']  or $arrItem['DLﾌﾗｸﾞ']),
                ];
            }
            else
            {
                //新規
                $arrRet[$arrItem['機能ID']] = [
                    'ref' => (bool)$arrItem['参照ﾌﾗｸﾞ'],
                    'reg' => (bool)$arrItem['登録ﾌﾗｸﾞ'],
                    'app' => (bool)$arrItem['承認ﾌﾗｸﾞ'],
                    'rel' => (bool)$arrItem['公開ﾌﾗｸﾞ'],
                    'dl' => (bool)$arrItem['DLﾌﾗｸﾞ'],
                ];
            }
        }
        return $arrRet;
    }

}