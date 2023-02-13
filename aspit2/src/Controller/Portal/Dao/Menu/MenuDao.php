<?php
/**
 * Aspit
 */
declare(strict_types = 1);

namespace App\Controller\Portal\Dao\Menu;

//App\Common
use App\Common\Dao\Portal\BaseAspitPortalDao;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Utility\Portal\CountUpIdx;

/**
 * ユーザースイッチング用のDAOクラス。
 *
 * @category DataAccessObject
 */
class MenuDao extends BaseAspitPortalDao
{

    /**
     * 個別メニューの存在を確認する
     * 
     * @return array|false 個別メニューが存在する場合、配列。存在しない場合false
     */
    function menuCheck(){
        $sql = <<< SQL
            SELECT
                FRAME_TOP
                , FRAME_CONTENTS
                , FRAME_MENU
                , FRAME_BOTTOM 
            FROM
                M_個別ﾒﾆｭｰ 
            WHERE
                (企業CD = :comCd1 AND ﾕｰｻﾞID = :logonId ) 
                OR (企業CD = :comCd2 and ﾕｰｻﾞID = '0') 
            ORDER BY
                ﾕｰｻﾞID
SQL;
        
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('comCd1', $this->getAspitSession()->logonComCode());
        $stmt->bindStrValue('comCd2', $this->getAspitSession()->logonComCode());
        $stmt->bindStrValue('logonId', $this->getAspitSession()->logonUserId());
        
        try{
            return $stmt->selectFirstData();
        }catch(AspitNoRecordException $e){
            return false;
        }
    }

    /**
     * ﾒﾆｭｰ一覧を取得する
     */
    function getMenuTitles($menuId, $dispType, $comType){
        $menuKanriJoin =
            $comType != UserType::ASPIT
            && $dispType != 9
            && $this->isWkUserExist();

        $xSql = <<< SQL
            SELECT
                M_ﾒﾆｭｰ定義.ｻﾌﾞﾒﾆｭｰID as subId
                , M_ﾒﾆｭｰ定義.表示順位 as dispOrder
                , M_ﾒﾆｭｰ定義.ﾀｲﾄﾙ as title
                , M_ﾒﾆｭｰ定義.LinkURL as linkUrl
                , M_ﾒﾆｭｰ定義.ｺﾒﾝﾄ as comment
                , M_ﾒﾆｭｰ定義.GPID as gpid
                , M_ﾒﾆｭｰ定義.ｻﾌﾞｸﾞﾙｰﾌﾟ名称 as subTitle
                , M_ﾒﾆｭｰ定義.ﾒﾆｭｰID as id
                , M_ﾒﾆｭｰ定義.ｼｽﾃﾑID as sysId
                , M_ﾒﾆｭｰ定義.ｼｽﾃﾑﾒﾆｭｰID as sysMenuId
                , M_ﾒﾆｭｰ定義.ｻﾌﾞﾒﾆｭｰID as subMenuIdentity
                , MNT_ｼｽﾃﾑｻﾌﾞﾒﾆｭｰ設定.ｺﾒﾝﾄ as subComment
            FROM
                M_ﾒﾆｭｰ定義 
                LEFT JOIN ( 
                    SELECT
                        * 
                    FROM
                        M_未使用PGﾒﾆｭｰ 
                    WHERE
                        企業CD = :comCd 
                        AND ﾕｰｻﾞID = :logonID
                ) WK_未使用ﾒﾆｭｰ 
                    ON M_ﾒﾆｭｰ定義.GPID = WK_未使用ﾒﾆｭｰ.GPID 
                    AND M_ﾒﾆｭｰ定義.ﾒﾆｭｰID = WK_未使用ﾒﾆｭｰ.ﾒﾆｭｰID 
                    AND M_ﾒﾆｭｰ定義.ｻﾌﾞﾒﾆｭｰID = WK_未使用ﾒﾆｭｰ.ｻﾌﾞﾒﾆｭｰID 
                    AND M_ﾒﾆｭｰ定義.LinkURL = WK_未使用ﾒﾆｭｰ.LinkURL 
                LEFT JOIN M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ 
                    ON M_ﾒﾆｭｰ定義.ﾒﾆｭｰID = M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ﾒﾆｭｰ番号 
                LEFT JOIN MNT_ｼｽﾃﾑｻﾌﾞﾒﾆｭｰ設定
                    ON M_ﾒﾆｭｰ定義.ｼｽﾃﾑID = MNT_ｼｽﾃﾑｻﾌﾞﾒﾆｭｰ設定.ｼｽﾃﾑID 
                    AND M_ﾒﾆｭｰ定義.ｼｽﾃﾑﾒﾆｭｰID = MNT_ｼｽﾃﾑｻﾌﾞﾒﾆｭｰ設定.ｼｽﾃﾑﾒﾆｭｰID 
                    AND M_ﾒﾆｭｰ定義.ｻﾌﾞﾒﾆｭｰID = MNT_ｼｽﾃﾑｻﾌﾞﾒﾆｭｰ設定.ｼｽﾃﾑｻﾌﾞﾒﾆｭｰID 
            WHERE
                M_ﾒﾆｭｰ定義.GPID = :wkComType 
                AND WK_未使用ﾒﾆｭｰ.ﾒﾆｭｰID Is Null 
SQL;
        if(!empty($menuId)){
            $xSql .= <<< SQL
                AND M_ﾒﾆｭｰ定義.ﾒﾆｭｰID = :agMenuId 
SQL;
        }

        if($menuKanriJoin){
            $xSql .= <<< SQL
                AND M_ﾒﾆｭｰ定義.ﾒﾆｭｰID IN ( 
                    SELECT
                        ﾒﾆｭｰ番号 
                    FROM
                        M_ユーザ 
                        INNER JOIN M_ﾒﾆｭｰ管理 
                            ON M_ユーザ.企業CD = M_ﾒﾆｭｰ管理.企業CD 
                            AND M_ユーザ.ﾕｰｻﾞID = M_ﾒﾆｭｰ管理.ﾕｰｻﾞID 
                    WHERE
                        M_ユーザ.企業CD = :wkComCd 
                        AND M_ユーザ.店舗CD = :wkBrcCd
                ) 
SQL;
        }
        $xSql .= <<< SQL
                AND ISNULL(M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.FDBﾒﾆｭｰﾌﾗｸﾞ, 0) <> 1 
                AND ISNULL(M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.携帯ﾒﾆｭｰﾌﾗｸﾞ, 0) <> 1 
            ORDER BY
                M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.表示順
                , M_ﾒﾆｭｰ定義.ﾒﾆｭｰID
                , M_ﾒﾆｭｰ定義.ｻﾌﾞﾒﾆｭｰID
                , M_ﾒﾆｭｰ定義.表示順位
SQL;

        $stmt = $this->prepare($xSql);
        $stmt->bindStrValue('comCd', $this->getAspitSession()->logonComCode());
        $stmt->bindStrValue('logonID', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('wkComType', $comType);
        
        if(!empty($menuId)){
            $stmt->bindStrValue('agMenuId', $menuId);
        }

        if($menuKanriJoin){
            $stmt->bindStrValue('wkComCd', $this->getAspitSession()->workComCode());
            $stmt->bindStrValue('wkBrcCd', $this->getAspitSession()->workBrcCode() ?: '0');
        }

        return $stmt->selectArrayData();
    }

    function getMenuTitlesAsMyMenu(){

        $xSql = <<< SQL
            SELECT
                ｶﾃｺﾞﾘID as subId
                , 表示順 as dispOrder
                , M_ﾒﾆｭｰ定義.ﾀｲﾄﾙ as title
                , M_ﾏｲﾒﾆｭｰ設定.LinkURL as linkUrl
                , M_ﾒﾆｭｰ定義.ｺﾒﾝﾄ as comment
                , 0 as gpid
                , ｶﾃｺﾞﾘ名称 as subTitle
                , 0 as id
                , '' as subComment
            FROM
                M_マイメニュー設定 
                INNER JOIN M_ﾒﾆｭｰ定義 
                    ON M_ﾏｲﾒﾆｭｰ設定.ﾒﾆｭｰID = M_ﾒﾆｭｰ定義.ﾒﾆｭｰID 
                    AND M_ﾏｲﾒﾆｭｰ設定.ｻﾌﾞﾒﾆｭｰID = M_ﾒﾆｭｰ定義.ｻﾌﾞﾒﾆｭｰID 
                    AND M_ﾏｲﾒﾆｭｰ設定.LinkURL = M_ﾒﾆｭｰ定義.LinkURL 
                LEFT JOIN ( 
                    SELECT
                        * 
                    FROM
                        M_未使用PGﾒﾆｭｰ 
                    WHERE
                        企業CD = :comCd1 
                        AND ユーザID = :logonID1
                ) TMP 
                    ON M_ﾏｲﾒﾆｭｰ設定.企業CD = TMP.企業CD 
                    AND M_ﾏｲﾒﾆｭｰ設定.ﾕｰｻﾞID = TMP.ﾕｰｻﾞID 
                    AND M_ﾏｲﾒﾆｭｰ設定.ﾒﾆｭｰID = TMP.ﾒﾆｭｰID 
                    AND M_ﾏｲﾒﾆｭｰ設定.ｻﾌﾞﾒﾆｭｰID = TMP.ｻﾌﾞﾒﾆｭｰID 
                    AND M_ﾏｲﾒﾆｭｰ設定.LinkURL = TMP.LinkURL 
            WHERE
                M_ﾏｲﾒﾆｭｰ設定.企業CD = :comCd2 
                AND M_ﾏｲﾒﾆｭｰ設定.ﾕｰｻﾞID = :logonID2 
                AND M_ﾒﾆｭｰ定義.GPID = :comType 
                AND TMP.ﾒﾆｭｰID IS Null
            
SQL;

        if ($this->getAspitSession()->logonUserType() != UserType::ASPIT) {
            $xSql .= <<< SQL
                AND M_ﾏｲﾒﾆｭｰ設定.ﾒﾆｭｰID IN ( 
                    select
                        ﾒﾆｭｰ番号 
                    from
                        M_ユーザ 
                        inner join M_ﾒﾆｭｰ管理 
                            on M_ユーザ.企業CD = M_ﾒﾆｭｰ管理.企業CD 
                            AND M_ユーザ.ﾕｰｻﾞID = M_ﾒﾆｭｰ管理.ﾕｰｻﾞID 
                    where
                        M_ユーザ.企業CD = :comCd3
                        AND M_ユーザ.店舗CD = :brkCd
                )
SQL;
        }
        $xSql .= <<< SQL
            ORDER BY ｶﾃｺﾞﾘ表示順,ｶﾃｺﾞﾘID,表示順
SQL;
        $stmt = $this->prepare($xSql);
        $stmt->bindStrValue('comCd1', $this->getAspitSession()->logonComCode());
        $stmt->bindStrValue('comCd2', $this->getAspitSession()->logonComCode());
        
        if ($this->getAspitSession()->logonUserType() != UserType::ASPIT) {
            $stmt->bindStrValue('comCd3', $this->getAspitSession()->logonComCode());
            $stmt->bindStrValue('brkCd', $this->getAspitSession()->logonBrcCode());
        }
        $stmt->bindStrValue('logonID1', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('logonID2', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('comType', $this->getAspitSession()->logonUserType());

        return $stmt->selectArrayData();
    }

    function isWkUserExist() {
        $sql = <<< SQL
            SELECT
                * 
            FROM
                M_ユーザ 
            WHERE
                企業CD = :wkComCd 
                AND 店舗CD = :wkBrcCd
SQL;

        $stmt = $this->prepare($sql);

        $stmt->bindStrValue('wkComCd', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('wkBrcCd', $this->getAspitSession()->workBrcCode() ?: '0');

        return $stmt->selectExistData();
    }

    function getComList($data) {
        $where = '';
        $wheres = [];
        $i = new CountUpIdx();

        if($data['comCd'] ?? false){
            $wheres[] = "M_企業.[企業CD] = :comCd{$i} ";
        }

        if($data['comCdFrom'] ?? false){
            $wheres[] = " :comCdFrom{$i} <= M_企業.[企業CD] ";
        }

        if($data['comCdTo'] ?? false){
            $wheres[] = " M_企業.[企業CD] <= :comCdTo{$i} ";
        }

        if($data['comNm'] !== ''){
            $data['comNm'] = '%'.$data['comNm'].'%';
            $wheres[] = <<< SQL
                M_企業.企業略称 LIKE :comNm{$i}
                OR M_企業.企業名称 LIKE	:comNm{$i}
                OR M_企業.企業ｶﾅ名称 LIKE :comNm{$i}
SQL;
        }

        if($data['brkCd'] ?? false){
            $wheres[] = "M_店舗.[店舗CD] = :brkCd{$i} ";
        }

        if($data['brkCdFrom'] ?? false){
            $wheres[] = " :brkCdFrom{$i} <= M_店舗.[店舗CD] ";
        }

        if($data['brkCdTo'] ?? false){
            $wheres[] = " M_店舗.[店舗CD] <= :brkCdTo{$i} ";
        }

        if($data['brkNm'] !== ''){
            $data['brkNm'] = '%'.$data['brkNm'].'%';
            $wheres[] = <<< SQL
                M_店舗.店舗名称 LIKE	:brkNm{$i}
                OR M_店舗.店舗ｶﾅ名称 LIKE :brkNm{$i}
SQL;
        }

        if(isset($data['brcKbn']) && $data['brcKbn'] != 4){
            $wheres[] = "M_店舗.[店舗区分] = :brcKbn{$i} ";
        }

        if($wheres) {
            $where = ' WHERE ( ' . implode(' ) AND ( ', $wheres) . ' ) ';
        }


        $sql = <<< SQL
            SELECT DISTINCT
                M_企業.[企業CD] AS comCd
                , RIGHT('00000000' + CONVERT(varchar,M_企業.[企業CD]),8) + ' : ' + M_企業.[企業略称] as dispNm
                , M_企業.[企業略称] AS comNm
            FROM
                M_企業 
            LEFT JOIN
                M_店舗
                ON M_企業.[企業CD] = M_店舗.[企業CD] 
            {$where}
            ORDER BY M_企業.[企業CD]
SQL;
        $stmt = $this->prepareAndBindValueArray($sql, $data);

        return $stmt->selectArrayData();
    }

    function getShiireList($data) {

        $where = '';
        $wheres = [];
        $i = new CountUpIdx();

        if($data['comCd'] ?? false){
            $wheres[] = "M_仕入先.[仕入先CD] = :comCd{$i} ";
        }

        if($data['comCdFrom'] ?? false){
            $wheres[] = " :comCdFrom{$i} <= M_仕入先.[仕入先CD] ";
        }

        if($data['comCdTo'] ?? false){
            $wheres[] = " M_仕入先.[仕入先CD] <= :comCdTo{$i} ";
        }

        if($data['comNm'] !== ''){
            $data['comNm'] = '%'.$data['comNm'].'%';
            $wheres[] = <<< SQL
                M_仕入先.仕入先略称 LIKE :comNm{$i}
                OR M_仕入先.仕入先名称 LIKE	:comNm{$i}
                OR M_仕入先.仕入先ｶﾅ名称 LIKE :comNm{$i}
SQL;
        }

        if($data['brkCd'] ?? false){
            $wheres[] = "M_仕入先営業所.[営業所CD] = :brkCd{$i} ";
        }

        if($data['brkCdFrom'] ?? false){
            $wheres[] = " :brkCdFrom{$i} <= M_仕入先営業所.[営業所CD] ";
        }

        if($data['brkCdTo'] ?? false){
            $wheres[] = " M_仕入先営業所.[営業所CD] <= :brkCdTo{$i} ";
        }

        if($data['brkNm'] !== ''){
            $data['brkNm'] = '%'.$data['brkNm'].'%';
            $wheres[] = <<< SQL
                M_仕入先営業所.営業所名称 LIKE	:brkNm{$i}
                OR M_仕入先営業所.営業所ｶﾅ名称 LIKE :brkNm{$i}
SQL;
        }

        if($wheres) {
            $where = ' WHERE ( ' . implode(' ) AND ( ', $wheres) . ' ) ';
        }

        $sql = <<< SQL
            SELECT DISTINCT
                M_仕入先.[仕入先CD] AS comCd
                , RIGHT('00000000' + CONVERT(varchar,M_仕入先.[仕入先CD]),8) + ' : ' + [仕入先略称]  as dispNm
                , [仕入先略称] AS comNm
            FROM
                M_仕入先 
            LEFT JOIN
                M_仕入先営業所
                ON M_仕入先.[仕入先CD] = M_仕入先営業所.[仕入先CD] 
            {$where}
            ORDER BY M_仕入先.[仕入先CD]
SQL;
        $stmt = $this->prepareAndBindValueArray($sql, $data);

        return $stmt->selectArrayData();
    }

    function getMakerList($data) {
        $where = '';
        $wheres = [];
        $i = new CountUpIdx();

        if($data['comCd'] ?? false){
            $wheres[] = "M_ﾒｰｶｰ.[ASPITﾒｰｶｰCD] = :comCd{$i} ";
        }

        if($data['comCdFrom'] ?? false){
            $wheres[] = " :comCdFrom{$i} <= M_ﾒｰｶｰ.[ASPITﾒｰｶｰCD] ";
        }

        if($data['comCdTo'] ?? false){
            $wheres[] = " M_ﾒｰｶｰ.[ASPITﾒｰｶｰCD] <= :comCdTo{$i} ";
        }

        if($data['comNm'] !== ''){
            $data['comNm'] = '%'.$data['comNm'].'%';
            $wheres[] = <<< SQL
                M_ﾒｰｶｰ.ﾒｰｶｰ略称 LIKE :comNm{$i}
                OR M_ﾒｰｶｰ.ﾒｰｶｰ名称 LIKE	:comNm{$i}
                OR M_ﾒｰｶｰ.ﾒｰｶｰｶﾅ名称 LIKE :comNm{$i}
                OR M_ﾒｰｶｰ.ﾒｰｶｰ略称ｶﾅ名称 LIKE :comNm{$i}
SQL;
        }


        if($wheres) {
            $where = ' WHERE (' . implode(' ) AND ( ', $wheres) . ' ) ';
        }

        $sql = <<< SQL
            SELECT
                [ASPITﾒｰｶｰCD] as comCd
                , RIGHT('00000000' + CONVERT(varchar,[ASPITﾒｰｶｰCD]),8) + ' : ' + [ﾒｰｶｰ略称]  as dispNm
                , [ﾒｰｶｰ略称] as comNm
            FROM
                M_ﾒｰｶｰ 
            {$where}
            ORDER BY [ASPITﾒｰｶｰCD]
SQL;

        $stmt = $this->prepareAndBindValueArray($sql, $data);

        return $stmt->selectArrayData();
    }

    function getBrkList($data) {
        $where = '';
        $wheres = [];
        $i = new CountUpIdx();


        if($data['brkCd'] ?? false){
            $wheres[] = "M_店舗.[店舗CD] = :brkCd{$i} ";
        }

        if($data['brkCdFrom'] ?? false){
            $wheres[] = " :brkCdFrom{$i} <= M_店舗.[店舗CD] ";
        }

        if($data['brkCdTo'] ?? false){
            $wheres[] = " M_店舗.[店舗CD] <= :brkCdTo{$i} ";
        }

        if($data['brkNm'] !== ''){
            $data['brkNm'] = '%'.$data['brkNm'].'%';
            $wheres[] = <<< SQL
                M_店舗.店舗名称 LIKE	:brkNm{$i}
                OR M_店舗.店舗ｶﾅ名称 LIKE :brkNm{$i}
SQL;
        }


        if(isset($data['brcKbn']) && $data['brcKbn'] != 4){
            $wheres[] = "M_店舗.[店舗区分] = :brcKbn{$i} ";
        }

        if($wheres) {
            $where = ' AND ( ' . implode(' ) AND ( ', $wheres) . ' ) ';
        }


        $sql = <<< SQL
            SELECT
                [店舗CD] as brcCd
                , RIGHT('000' + CONVERT(varchar,[M_店舗].[店舗CD]),4) + ' : ' + [M_店舗].[店舗名称] as dispNm
                , [M_店舗].[店舗名称] as brcNm
                , case when [M_店舗].[店舗区分] = 1 then 3
                    else 4
                END as kbn
            FROM
                M_店舗 
            WHERE
                M_店舗.企業CD = :comCd{$i}
            {$where}
            ORDER BY CASE WHEN [M_店舗].[店舗区分] = 1 THEN -1 ELSE [M_店舗].[店舗区分] END
                ,[M_店舗].[店舗CD]
SQL;

        $stmt = $this->prepareAndBindValueArray($sql, $data);
        
        $list = $stmt->selectArrayData();

        if(count($list) == 0){
            array_unshift($list, ['brcCd' => '', 'dispNm' => '選択なし', 'brcNm' => '選択なし', 'kbn' => 3]);
        }

        return $list;
    }

    function getEigyoshoList($data) {

        $where = '';
        $wheres = [];
        $i = new CountUpIdx();

        if($data['brkCd'] ?? false){
            $wheres[] = "M_仕入先営業所.[営業所CD] = :brkCd{$i} ";
        }

        if($data['brkCdFrom'] ?? false){
            $wheres[] = " :brkCdFrom{$i} <= M_仕入先営業所.[営業所CD] ";
        }

        if($data['brkCdTo'] ?? false){
            $wheres[] = " M_仕入先営業所.[営業所CD] <= :brkCdTo{$i} ";
        }

        if($data['brkNm'] !== ''){
            $data['brkNm'] = '%'.$data['brkNm'].'%';
            $wheres[] = <<< SQL
                M_仕入先営業所.営業所名称 LIKE	:brkNm{$i}
                OR M_仕入先営業所.営業所ｶﾅ名称 LIKE :brkNm{$i}
SQL;
        }

        if($wheres) {
            $where = ' AND ( ' . implode(' ) AND ( ', $wheres) . ' ) ';
        }

        $sql = <<< SQL
            SELECT
                [営業所CD] as brcCd
                , RIGHT('000' + CONVERT(varchar,[M_仕入先営業所].[営業所CD]),3) + ' : ' + [M_仕入先営業所].[営業所名称] as dispNm
                , [M_仕入先営業所].[営業所名称] as brcNm
            FROM  
                M_仕入先営業所 
            WHERE
                M_仕入先営業所.仕入先CD = :comCd{$i}
            {$where}
            ORDER BY [M_仕入先営業所].[営業所CD]
SQL;

        $stmt = $this->prepareAndBindValueArray($sql, $data);
        $list = $stmt->selectArrayData();
        array_unshift($list, ['brcCd' => '', 'dispNm' => '選択なし', 'brcNm' => '選択なし']);
        return  $list;
    }

}
