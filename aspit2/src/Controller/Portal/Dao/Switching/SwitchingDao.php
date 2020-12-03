<?php
/**
 * Aspit
 */
declare(strict_types = 1);

namespace App\Controller\Portal\Dao\Switching;

//App\Common
use App\Common\Dao\Portal\BaseAspitPortalDao;
use App\Common\Enum\UserType;
use App\Common\Utility\Portal\CountUpIdx;
use Cake\Utility\Hash;

/**
 * ユーザースイッチング用のDAOクラス。
 *
 * @category DataAccessObject
 */
class SwitchingDao extends BaseAspitPortalDao
{

    /**
     * 企業・仕入先・メーカー全体を取得するWITH句を返す
     * 
     * @param comWhere 企業絞込み条件
     * @param shiWhere 仕入先絞込み条件
     * @param mkWhere メーカー絞込み条件
     */
    private function textWithComList($comWhere = '', $shiWhere = '', $mkWhere = ''){
        if($comWhere){
            $comWhere = ' WHERE '. $comWhere;
        }
        if($shiWhere){
            $shiWhere = ' WHERE '. $shiWhere;
        }
        if($mkWhere){
            $mkWhere = ' WHERE '. $mkWhere;
        }

        return <<< SQL
            WITH ALL_COM AS (
                SELECT
                    [企業CD] AS [企業CD]
                    , 'ASPIT' AS [企業名称]
                    , 1 AS [企業区分] 
                FROM
                    M_ユーザ
                WHERE
                    利用者区分 = 1
                GROUP BY
                    企業CD
                UNION ALL 
                SELECT
                    [企業CD] AS [企業CD]
                    , [企業略称] AS [企業名称]
                    , 3 AS [企業区分] 
                FROM
                    M_企業  
                    ${comWhere}
                UNION ALL 
                SELECT
                    [仕入先CD] AS [企業CD]
                    , [仕入先略称] AS [企業名称]
                    , 2 AS [企業区分] 
                FROM
                    M_仕入先 
                    ${shiWhere}
                UNION ALL 
                SELECT
                    [ASPITﾒｰｶｰCD] AS [企業CD]
                    , [ﾒｰｶｰ略称] AS [企業名称]
                    , 6 AS [企業区分] 
                FROM
                    M_ﾒｰｶｰ
                    ${mkWhere}
            )
SQL;
    }

    /**
     * 企業名称を取得する
     * 
     * @param comCd 企業コード
     * @param comType 企業区分
     */
    public function getComName($comCd, $comType) {
        $i = new CountUpIdx();

        $sql = <<< SQL
            SELECT
                [企業名称]
            FROM
                ALL_COM
            WHERE
                [企業区分] = :comType{$i}
SQL;

        $stmt = $this->prepareAndBindValueArray($this->textWithComList(
            " [企業CD] = :comCd{$i}",
            " [仕入先CD] = :comCd{$i}",
            " [ASPITﾒｰｶｰCD] = :comCd{$i}"
        ).$sql, compact('comCd', 'comType'));
        return $stmt->selectFirstData();
    }


    /**
     * 設定可能な企業リストを取得する
     * 
     * @param sessionComCd セッションの企業CD
     * @param sessionComType セッションの企業区分
     * @param data 検索条件
     */
    public function getComList($sessionComCd, $sessionComType, $data){
        
        $i = new CountUpIdx();

        $wheres = [];
        $where = '';

        $isAdmin = $sessionComType == UserType::ASPIT;
        $isContainAdmin = ($data['isSaki'] ?? 0) == 0 && $isAdmin;

        if(!$isContainAdmin) {
            $wheres[] = '[企業区分] <> 1';
        }

        if(($data['comType'] ?? 9) != 9){
            $wheres[] = " [企業区分] = :comType{$i} ";
        }

        if($this->getAspitSession()->logonUserType() != UserType::ASPIT) {
            $wheres[] = " ( [切替先企業区分] IS NOT NULL OR ( [企業区分] = :sessionComType{$i} AND [企業CD] = :sessionComCd{$i} ) ) ";
        }

        if($wheres){
            $where = ' WHERE ' . implode(' AND ', $wheres);
        }

        $sql = <<< SQL
            SELECT 
                [企業CD]
                , [企業区分]
                , [企業名称]
            FROM ALL_COM
            LEFT JOIN PO_M_ユーザスイッチング企業
                ON 切替先企業区分 = 企業区分
                AND 切替先企業CD = 企業CD
                AND 切替元企業区分 = :sessionComType{$i}
                AND 切替元企業CD = :sessionComCd{$i}
            INNER JOIN ( 
                VALUES (1, 1)
                , (2, 3)
                , (3, 2)
                , (6, 6)
            ) AS 順序表(区分, 表示順) 
                ON [企業区分] = 順序表.区分 
            {$where}
            ORDER BY
                表示順, 企業CD
SQL;

        $comWhere = [];
        $shiWhere = [];
        $mkWhere = [];

        if($data['comCdTo']){
            $comWhere[] = " [企業CD] <= :comCdTo{$i} ";
            $shiWhere[] = " [仕入先CD] <= :comCdTo{$i} ";
            $mkWhere[] = " [ASPITﾒｰｶｰCD] <= :comCdTo{$i} ";
        } 
        
        if($data['comCdFrom']){
            $comWhere[] = " :comCdFrom{$i} <= [企業CD] ";
            $shiWhere[] = " :comCdFrom{$i} <= [仕入先CD] ";
            $mkWhere[] = " :comCdFrom{$i} <= [ASPITﾒｰｶｰCD] ";
        } 

        $sql = $this->textWithComList(implode(' AND ',$comWhere), implode(' AND ', $shiWhere), implode(' AND ', $mkWhere)).$sql;

        $stmt = $this->prepareAndBindValueArray($sql, compact('sessionComCd', 'sessionComType') + $data);
        return $stmt->selectArrayData();
    }

    /**
     * 指定した企業コードに紐づくユーザを取得する
     * 
     * @param comCd 企業コード
     * @param comType 企業区分
     */
    public function getMotoUserList($comCd, $comType){
        $i = new CountUpIdx();
        
        $sql = <<<  SQL
        SELECT
            M_ユーザ.[ﾕｰｻﾞID] AS [value]
            , M_ユーザ.[ﾕｰｻﾞ名] + '（' + M_ユーザ.[ﾕｰｻﾞID] + '）' AS [text]
            , M_ユーザ.[利用者区分]  AS [data-kbn]
        FROM
            M_ユーザ 
            INNER JOIN ( 
                VALUES (1, 1)
                , (2, 2)
                , (3, 3)
                , (4, 3)
                , (5, 3)
                , (6, 6)
            ) AS 区分表(利用者区分, 企業区分) 
                ON M_ユーザ.利用者区分 = 区分表.利用者区分 
        WHERE
                区分表.企業区分 = :comType{$i}
                AND M_ユーザ.企業CD = :comCd{$i}
        ORDER BY
            [ﾕｰｻﾞID]
SQL;

        $stmt = $this->prepareAndBindValueArray($sql, compact('comCd', 'comType'));
        return $stmt->selectArrayData();
    }

    /**
     * 紐付け先のユーザーリストを取得する
     */
    public function getSakiUserList($sakiComCd, $sakiComType, $motoComCd, $motoUserId, $motoUserType, $userSettei = '9'){

        $i = new CountUpIdx();
        $where = '';

        if($userSettei == '1'){
            $where = 'AND 切替先企業CD IS NOT NULL';
        }else if ($userSettei == '0'){
            $where = 'AND 切替先企業CD IS NULL';
        }

        $sql = <<<  SQL
            SELECT
                M_ユーザ.[ﾕｰｻﾞID] AS [id]
                , M_ユーザ.[ﾕｰｻﾞ名] AS [name]
                , M_ユーザ.[利用者区分]  AS [kbn]
                , IsNull(ID, 0 ) AS [sw_id]
                , case 
                    when 表示順 < 0 
                        then null 
                    else 表示順 
                end AS [order]
            FROM
                M_ユーザ 
                LEFT JOIN PO_M_ユーザスイッチングユーザ 
                    ON 切替元ユーザID = :motoUserId{$i}
                    AND 切替元企業CD = :motoComCd{$i}
                    AND 切替元利用者区分 = :motoUserType{$i} 
                    AND M_ユーザ.ﾕｰｻﾞID = 切替先ユーザID 
                    AND M_ユーザ.企業CD = 切替先企業CD 
                    AND M_ユーザ.利用者区分 = 切替先利用者区分 
                INNER JOIN ( 
                    VALUES (1, 1)
                    , (2, 2)
                    , (3, 3)
                    , (4, 3)
                    , (5, 3)
                    , (6, 6)
                ) AS 区分表(利用者区分, 企業区分) 
                    ON M_ユーザ.利用者区分 = 区分表.利用者区分 
            WHERE
                区分表.企業区分 = :sakiComType{$i}
                AND M_ユーザ.企業CD = :sakiComCd{$i}
                AND NOT (
                    M_ユーザ.ﾕｰｻﾞID = :motoUserId{$i}
                    AND M_ユーザ.企業CD = :motoComCd{$i}
                    AND M_ユーザ.利用者区分 = :motoUserType{$i}
                )
                {$where}
            ORDER BY
                case 
                    when 表示順 is null 
                        then 1 
                    else 0 
                    end
                ,
                case 
                    when 表示順 < 0 
                        then 1 
                    else 0 
                    end
                ,表示順, M_ユーザ.[ﾕｰｻﾞID]
SQL;

        $stmt = $this->prepareAndBindValueArray($sql, compact('sakiComCd', 'sakiComType', 'motoComCd', 'motoUserId', 'motoUserType'));
        return $stmt->selectArrayData();
    }

    /**
     * 企業紐付け状態を返す
     */
    public function isComRelation($sakiComCd, $sakiComType, $motoComCd, $motoComType){

        $i = new CountUpIdx();

        $sql = <<<  SQL
            SELECT
                [切替元企業CD]
            FROM
                PO_M_ユーザスイッチング企業 
            WHERE
                [切替先企業CD] = :sakiComCd{$i}
                and [切替先企業区分] = :sakiComType{$i} 
                and [切替元企業CD] = :motoComCd{$i} 
                and [切替元企業区分] = :motoComType{$i}
SQL;

        $stmt = $this->prepareAndBindValueArray($sql, compact('sakiComCd', 'sakiComType', 'motoComCd', 'motoComType'));
        return $stmt->selectExistData();
    }

    /**
     * 企業紐付けを設定する
     */
    public function setComRel($sakiComCd, $sakiComType, $motoComCd, $motoComType, $comDelete){
        $sql = '';
        $i = new CountUpIdx();

        if($comDelete){
            $sql = <<< SQL
                DELETE 
                FROM
                    PO_M_ユーザスイッチング企業 
                WHERE
                    [切替先企業CD] = :sakiComCd{$i}
                    and [切替先企業区分] = :sakiComType{$i} 
                    and [切替元企業CD] = :motoComCd{$i} 
                    and [切替元企業区分] = :motoComType{$i};
                
                DELETE  PO_M_ユーザスイッチングユーザ
                FROM
                    PO_M_ユーザスイッチングユーザ AS PO_M_ユーザスイッチングユーザ
                INNER JOIN ( 
                    VALUES (1, 1)
                    , (2, 2)
                    , (3, 3)
                    , (4, 3)
                    , (5, 3)
                    , (6, 6)
                ) AS 切替元区分(利用者区分, 企業区分) 
                    ON PO_M_ユーザスイッチングユーザ.切替元利用者区分 = 切替元区分.利用者区分 
                INNER JOIN ( 
                    VALUES (1, 1)
                    , (2, 2)
                    , (3, 3)
                    , (4, 3)
                    , (5, 3)
                    , (6, 6)
                ) AS 切替先区分(利用者区分, 企業区分) 
                    ON PO_M_ユーザスイッチングユーザ.切替先利用者区分 = 切替先区分.利用者区分 
                WHERE
                    [切替先企業CD] = :sakiComCd{$i}
                    and 切替先区分.企業区分 = :sakiComType{$i} 
                    and [切替元企業CD] = :motoComCd{$i} 
                    and 切替元区分.企業区分 = :motoComType{$i};
SQL;
        }else{
            $sql = <<< SQL
                INSERT 
                INTO PO_M_ユーザスイッチング企業( 
                    [切替元企業CD]
                    , [切替元企業区分]
                    , [切替先企業CD]
                    , [切替先企業区分]
                    , [ﾕｰｻﾞID]
                ) 
                VALUES (:motoComCd{$i} , :motoComType{$i}, :sakiComCd{$i}, :sakiComType{$i} , :userId{$i}); 
SQL;
        }
        
        $stmt = $this->prepareAndBindValueArray(
            $sql
            , compact(
                'sakiComCd'
                , 'sakiComType'
                , 'motoComCd'
                , 'motoComType'
            ) + [
                'userId' => $this->getAspitSession()->logonUserId()
            ]
        );
        $stmt->executeSql();
    }

    /**
     * ユーザー紐付けを設定する。
     */
    public function setRelationUser($sakiComCd, $motoComCd , $motoUserId, $motoUserType ,$data){
        $sws = Hash::extract($data, '{*}[isRel=1]');

        if(empty($sws)){
            return;
        }

        $values = [];
        $valueSql = '';

        foreach($sws as $key => $sw){
            $values[] = <<< SQL
                ( 
                    :us{$key}id
                    , :us{$key}motoComCd
                    , :us{$key}sakiComCd
                    , :us{$key}motoUserId
                    , :us{$key}sakiUserId
                    , :us{$key}sesUser1
                    , :us{$key}motoUserType
                    , :us{$key}sakiUserType
                    , :us{$key}sesUser2
                    , :us{$key}order
                )
SQL;
        }

        $valueSql = implode(',', $values);

        $sql = <<< SQL
            MERGE INTO PO_M_ユーザスイッチングユーザ AS TRG USING (
                SELECT
                    *
                FROM
                    (
                        VALUES
                            {$valueSql}
                    ) AS 挿入データ (
                        [ID],
                        [切替元企業CD],
                        [切替先企業CD],
                        [切替元ユーザID],
                        [切替先ユーザID],
                        [紐付け操作ﾕｰｻﾞID],
                        [切替元利用者区分],
                        [切替先利用者区分],
                        [ﾕｰｻﾞID],
                        [表示順]
                    )
            ) AS SRC ON (
                (
                    SRC.[ID] = TRG.[ID]
                    AND SRC.[ID] <> 0
                )
                OR
                (
                    SRC.[切替元企業CD] = TRG.[切替元企業CD]
                    AND SRC.[切替先企業CD] = TRG.[切替先企業CD]
                    AND SRC.[切替元ユーザID] = TRG.[切替元ユーザID]
                    AND SRC.[切替先ユーザID] = TRG.[切替先ユーザID]
                )
            )
            WHEN MATCHED THEN
            UPDATE
            SET
                TRG.[表示順] = SRC.[表示順]
                WHEN NOT MATCHED THEN
            INSERT
                (
                    [切替元企業CD],
                    [切替先企業CD],
                    [切替元ユーザID],
                    [切替先ユーザID],
                    [紐付け操作ﾕｰｻﾞID],
                    [切替元利用者区分],
                    [切替先利用者区分],
                    [ﾕｰｻﾞID],
                    [表示順]
                )
            VALUES
                (
                    SRC.[切替元企業CD],
                    SRC.[切替先企業CD],
                    SRC.[切替元ユーザID],
                    SRC.[切替先ユーザID],
                    SRC.[紐付け操作ﾕｰｻﾞID],
                    SRC.[切替元利用者区分],
                    SRC.[切替先利用者区分],
                    SRC.[ﾕｰｻﾞID],
                    SRC.[表示順]
                );
SQL;


        $stmt = $this->prepare($sql);
        foreach($sws as $key => $sw){
            $stmt->bindIntValue(":us{$key}id", $sw["id"]);
            $stmt->bindIntValue(":us{$key}motoComCd", $motoComCd);
            $stmt->bindIntValue(":us{$key}sakiComCd", $sakiComCd);
            $stmt->bindStrValue(":us{$key}motoUserId", $motoUserId);
            $stmt->bindStrValue(":us{$key}sakiUserId", $sw["userId"]);
            $stmt->bindStrValue(":us{$key}sesUser1", $this->getAspitSession()->logonUserId());
            $stmt->bindIntValue(":us{$key}motoUserType", $motoUserType);
            $stmt->bindIntValue(":us{$key}sakiUserType", $sw["userType"]);
            $stmt->bindStrValue(":us{$key}sesUser2", $this->getAspitSession()->logonUserId());
            $stmt->bindIntValue(":us{$key}order", ($sw["order"] === "" ? "-1" : $sw["order"]));
        }

        $stmt->executeSql();
    }

    /**
     * ユーザー紐付けを解除する
     */
    public function removeRelationUser($motoComCd , $motoUserId, $motoUserType, $data){
        $removeIds = Hash::combine($data , [':id%s', '{*}[id>0][isRel=0].id'], '{*}[id>0][isRel=0].id');

        $removeIds = array_filter($removeIds);
        if(empty($removeIds)){
            return;
        }

        $ids = implode(',', array_keys($removeIds));

        $sql = <<< SQL
            DELETE 
            FROM
                PO_M_ユーザスイッチングユーザ 
            WHERE
                ID IN ({$ids})
                AND [切替元企業CD] = :motoComCd 
                AND [切替元ユーザID] = :motoUserId
                AND [切替元利用者区分] = :motoUserType
SQL;

        $stmt = $this->prepare($sql);
        foreach($removeIds as $key => $id){
            $stmt->bindIntValue($key, $id);
        }
        $stmt->bindStrValue('motoComCd', $motoComCd);
        $stmt->bindStrValue('motoUserId', $motoUserId);
        $stmt->bindStrValue('motoUserType', $motoUserType);

        $stmt->executeSql();
    }

    /**
     * 紐付け中のユーザ一覧を返す
     */
    public function getRelationUserList($motoComCd, $motoUserId, $motoUserType){

        $i = new CountUpIdx();

        $sql = <<<  SQL
            SELECT
                M_ユーザ.[ﾕｰｻﾞ名] AS [sakiUserName]
                , M_ユーザ.[ﾕｰｻﾞID] AS [sakiUserId]
                , 切替先企業CD AS [sakiComCd]
                , ALL_COM.企業名称 AS [sakiComName]
                , 紐付け操作ﾕｰｻﾞID AS [contUserId]
                , PO_M_ユーザスイッチングユーザ.更新日付 AS [updated]
            FROM
                PO_M_ユーザスイッチングユーザ
                INNER JOIN  M_ユーザ
                    ON  M_ユーザ.ﾕｰｻﾞID = 切替先ユーザID 
                    AND M_ユーザ.企業CD = 切替先企業CD 
                    AND M_ユーザ.利用者区分 = 切替先利用者区分 
                INNER JOIN ( 
                    VALUES (1, 1)
                    , (2, 2)
                    , (3, 3)
                    , (4, 3)
                    , (5, 3)
                    , (6, 6)
                ) AS 区分表(利用者区分, 企業区分) 
                    ON M_ユーザ.利用者区分 = 区分表.利用者区分 
                INNER JOIN ALL_COM
                    ON ALL_COM.企業区分 = 区分表.企業区分
                    AND ALL_COM.企業CD = 切替先企業CD 
            WHERE
                切替元ユーザID = :motoUserId{$i}
                AND 切替元企業CD = :motoComCd{$i}
                AND 切替元利用者区分 = :motoUserType{$i} 
            ORDER BY
                case 
                    when 表示順 is null 
                        then 1 
                    else 0 
                    end
                ,
                case 
                    when 表示順 < 0 
                        then 1 
                    else 0 
                    end
                ,表示順, M_ユーザ.[ﾕｰｻﾞID]
SQL;

        $stmt = $this->prepareAndBindValueArray(
            $this->textWithComList().$sql
            , compact(
                'motoComCd'
                , 'motoUserId'
                , 'motoUserType'
            )
        );
        return $stmt->selectArrayData();
    }

    /**
     * ユーザ名を取得する
     */
    function getUserName($comCd, $userId) {
        
        $i = new CountUpIdx();

        $sql = <<< SQL
            SELECT
                [ﾕｰｻﾞ名]
            FROM
                M_ユーザ
            WHERE
                [企業CD] = :comCd{$i}
                AND [ﾕｰｻﾞID] = :userId{$i}
SQL;

        $stmt = $this->prepareAndBindValueArray($this->textWithComList().$sql, compact('comCd', 'userId'));
        return $stmt->selectFirstData();
    }

    /**
     * ユーザ切替中かを取得する
     */
    function isUserSwitching(){
        $i = new CountUpIdx();

        $sql = <<< SQL
            SELECT
                [AspitID]
            FROM
                PO_スイッチング状況管理 
            WHERE
                [AspitID] LIKE :AspitID
SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindStrValue(':AspitID', $this->getAspitSession()->aspitId());
        return $stmt->selectExistData();
    }


}
