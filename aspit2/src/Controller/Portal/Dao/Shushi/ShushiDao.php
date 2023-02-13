<?php
namespace App\Controller\Portal\Dao\Shushi;

use App\Common\Dao\Portal\BaseAspitPortalDao;
use App\Common\Utility\Portal\CountUpIdx;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitException;
use Cake\Utility\Hash;
use Cake\Utility\Text;
use App\Common\Utility\AspitPath;
use App\Common\Exception\AspitNoRecordException;

class ShushiDao extends BaseAspitPortalDao {

    /**
     * 収支集計項目の取得
     * @param int $comCd   企業CD
     * @return string   収支集計項目
     */
    public function commonGetCellInfoList($comCd) : array
    {
        $i = new CountUpIdx();

        $sql=<<<SQL
select
	 企業CD AS 企業CD
	,項目連番 AS 項目連番
	,項目名称 AS 項目名称
	,項目区分 AS 項目区分
	,閾値 AS 閾値
	,閾値比較区分 AS 閾値比較区分
	,表示位置区分 AS 表示位置区分
	,CASE
	WHEN 項目区分 = 2 OR 項目区分 = 4 THEN 1
	ELSE 0
	END AS isPercent
from
	PO_M_収支集計項目
where
	企業CD = :comCd{$i}int
SQL;

        return $this->prepareAndBindValueArray($sql, compact('comCd','isKako'))->selectArrayData();
    }

    /**
     * 列ヘッダ出力用の、科目マスタ情報リストを取得する
     * @param array $data   リクエスト
     * @return array    列ヘッダ出力用 科目マスタ情報リスト
     */
    public function getHeaderKamokuList($data) : array
    {
        $i = new CountUpIdx();
        $sql=<<<SQL
select
	 PO_収支集計.科目CD AS 科目CD
	,CASE
	WHEN PO_収支集計.科目CD>=10001 THEN '【'+PO_収支集計.科目名称+'】'
	ELSE
		CASE
		WHEN PO_収支集計.集計区分 = 1 AND M_科目.経費区分 IN (0,2) AND M_科目.科目名称='売上原価' THEN '【売上原価】'
		WHEN PO_収支集計.集計区分 = 1 THEN '['+PO_収支集計.科目名称+']'
		ELSE PO_収支集計.科目名称
		END
	END AS 科目名称
	,PO_収支集計.行番号 AS 行番号
	,CASE WHEN PO_収支集計.集計区分 = 1 THEN
		CASE
		WHEN EXISTS (
			select 1
			from
			PO_収支集計 SB
			where
			SB.企業CD = PO_収支集計.企業CD
			AND SB.集計対象年月度 = PO_収支集計.集計対象年月度
			AND SB.店舗CD = PO_収支集計.店舗CD
			AND SB.集計科目CD = PO_収支集計.科目CD
		) THEN 1
		ELSE 0
		END
	ELSE 0
	END AS 子科目有無
	,PO_収支集計.集計区分 AS 集計区分
	,PO_収支集計.集計科目CD AS 集計科目CD
	,CASE
	WHEN 親科目.集計科目CD IS NOT NULL THEN 2
	WHEN PO_収支集計.集計科目CD IS NOT NULL THEN 1
	ELSE 0
	END AS 階層
from
	PO_収支集計
	left join M_科目
		on (PO_収支集計.企業CD = M_科目.企業CD
		and PO_収支集計.科目CD = M_科目.科目CD)
	left join PO_収支集計 AS 親科目
		on (PO_収支集計.企業CD = 親科目.企業CD
		and PO_収支集計.集計対象年月度 = 親科目.集計対象年月度
		and PO_収支集計.店舗CD = 親科目.店舗CD
		and PO_収支集計.集計科目CD = 親科目.科目CD)
where
	PO_収支集計.企業CD=:comCd{$i}int
	and PO_収支集計.集計対象年月度=:shimeYM{$i}str
	and PO_収支集計.店舗CD =
		(select top 1
		店舗CD
		from
		PO_収支集計
		where
		企業CD=:comCd{$i}int
		and 集計対象年月度=:shimeYM{$i}str)
order by
	PO_収支集計.行番号
	, 科目CD
SQL;
        return $this->prepareAndBindValueArray($sql, $data)->selectArrayData();
    }

    /**
     * 収支集計項目より検索対象を動的に作成
     * @param array $data    リクエスト
     * @param array $colgrps    「収支集計項目グループの取得」結果
     * @param array $isSum    true...合計取得
     * @return string   動的クエリ
     */
    private function makeSqlStmtShushi($data,$isSum) : string
    {
        $sql ="";
        $hibetsuSql= "";
        
        //日割の場合文字列を結合し取得項目変更
        if($data['rdoYosanKbn']){
        	$hibetsuSql = "_日割";
        }

        // sql群取得
        $hashsql=array();
        if($isSum) {
            if($data['userType']==UserType::TENPO) {
                $sql = <<<SQL
	,SUM(PO_収支集計.予算{$hibetsuSql}) AS 予算
	,CASE
	WHEN SUM(売上金額.予算{$hibetsuSql}) = 0 THEN 0
	ELSE
		ROUND(SUM(PO_収支集計.予算{$hibetsuSql}) / SUM(売上金額.予算{$hibetsuSql}),4) * 100
	END AS 構成比予算
	
	
	
	,SUM(PO_収支集計.実績_TP{$hibetsuSql}) AS 実績
	,CASE
	WHEN SUM(売上金額.実績_TP{$hibetsuSql}) = 0 THEN 0
	ELSE
		ROUND(SUM(PO_収支集計.実績_TP{$hibetsuSql}) / SUM(売上金額.実績_TP{$hibetsuSql}),4) * 100
	END AS 構成比実績
	,CASE
	WHEN SUM(PO_収支集計.予算{$hibetsuSql}) = 0 THEN 0
	ELSE
		ROUND(SUM(PO_収支集計.実績_TP{$hibetsuSql}) / SUM(PO_収支集計.予算{$hibetsuSql}),4) * 100
	END AS 予実比
SQL;
            } else {
                $sql = <<<SQL
	,SUM(PO_収支集計.予算{$hibetsuSql}) AS 予算
	,CASE
	WHEN SUM(売上金額.予算{$hibetsuSql}) = 0 THEN 0
	ELSE
		ROUND(SUM(PO_収支集計.予算{$hibetsuSql}) / SUM(売上金額.予算{$hibetsuSql}),4) * 100
	END AS 構成比予算
	
	,SUM(PO_収支集計.実績{$hibetsuSql}) AS 実績
	,CASE
	WHEN SUM(売上金額.実績{$hibetsuSql}) = 0 THEN 0
	ELSE
		ROUND(SUM(PO_収支集計.実績{$hibetsuSql}) / SUM(売上金額.実績{$hibetsuSql}),4) * 100
	END AS 構成比実績
	,CASE
	WHEN SUM(PO_収支集計.予算{$hibetsuSql}) = 0 THEN 0
	ELSE
		ROUND(SUM(PO_収支集計.実績{$hibetsuSql}) / SUM(PO_収支集計.予算{$hibetsuSql}),4) * 100
	END AS 予実比
SQL;
            }
        } else {
            if($data['userType']==UserType::TENPO) {
                $sql = <<<SQL
	,PO_収支集計.予算{$hibetsuSql} AS 予算
	,CASE
	WHEN 売上金額.予算{$hibetsuSql} = 0 THEN 0
	ELSE
		ROUND(PO_収支集計.予算{$hibetsuSql} / 売上金額.予算{$hibetsuSql},4) * 100
	END AS 構成比予算
	
	,PO_収支集計.実績_TP{$hibetsuSql} AS 実績
	,CASE
	WHEN 売上金額.実績_TP{$hibetsuSql} = 0 THEN 0
	ELSE
		ROUND(PO_収支集計.実績_TP{$hibetsuSql} / 売上金額.実績_TP{$hibetsuSql},4) * 100
	END AS 構成比実績
	,CASE
	WHEN PO_収支集計.予算{$hibetsuSql} = 0 THEN 0
	ELSE
		ROUND(PO_収支集計.実績_TP{$hibetsuSql} / PO_収支集計.予算{$hibetsuSql},4) * 100
	END AS 予実比
SQL;
            } else {
                $sql = <<<SQL
	,PO_収支集計.予算{$hibetsuSql} AS 予算
	,CASE
	WHEN 売上金額.予算{$hibetsuSql} = 0 THEN 0
	ELSE
		ROUND(PO_収支集計.予算{$hibetsuSql} / 売上金額.予算{$hibetsuSql},4) * 100
	END AS 構成比予算
	
	,PO_収支集計.実績{$hibetsuSql} AS 実績
	,CASE
	WHEN 売上金額.実績{$hibetsuSql} = 0 THEN 0
	ELSE
		ROUND(PO_収支集計.実績{$hibetsuSql} / 売上金額.実績{$hibetsuSql},4) * 100
	END AS 構成比実績
	,CASE
	WHEN PO_収支集計.予算{$hibetsuSql} = 0 THEN 0
	ELSE
		ROUND(PO_収支集計.実績{$hibetsuSql} / PO_収支集計.予算{$hibetsuSql},4) * 100
	END AS 予実比
SQL;
            }
        }
        return $sql ;
    }
    /**
     * Where句作成
     * @param array $data リクエスト
     * @return string   where句文字列
     */
    private function getWhere($data,$i) : string
    {
        $strwhere = "";
        $strwhere = "    PO_収支集計.企業CD=:comCd{$i}int ";
        $strwhere .= "and PO_収支集計.集計対象年月度 = :shimeYM{$i}str ";
        if(!empty($data['selGyotai'])) {
            $strwhere .= "and PO_収支集計.業態CD = :selGyotai{$i}int ";
        }
        if(!empty($data['selChiku'])) {
            $strwhere .= "and PO_収支集計.地区CD = :selChiku{$i}int ";
        }
        // 店舗区分：全て／既存店舗／新規店舗
        switch ($data['rdoTenpoKbn']) {
            case 0:
                // ・既存店舗    (開店1年以上)⇒1年前の月度以上 に仕様変更
                $strwhere .= "and PO_収支集計.開店日 < :tenpoKbnDate{$i}str ";
                break;
            case 1:
                // ・新規店舗     (開店1年未満)⇒1年前の月度未満 に仕様変更
                $strwhere .= "and PO_収支集計.開店日 >= :tenpoKbnDate{$i}str ";
                break;
        }
        // FC区分：全て／直営店／FC店
        if($data['rdoFcKbn']>=0) {
            $strwhere .= "and PO_収支集計.真FC区分 = :rdoFcKbn{$i}int ";
        }
        if($data['userType'] ==UserType::TENPO){
            // 店舗の場合
            $strwhere .= "and PO_収支集計.店舗CD = :brcCd{$i}int";
        }
        elseif($data['userType'] ==UserType::SVR){
            // SVの場合
            $strwhere .= <<<SQL
    and exists (
        select 'X'
        from
        M_SVR担当店舗 SV WITH (NOLOCK)
        where
        PO_収支集計.企業CD = SV.企業CD
        and PO_収支集計.店舗CD = SV.店舗CD
        and SV.ﾛｸﾞｲﾝ企業CD = :comCd{$i}int
        and SV.ﾛｸﾞｲﾝﾕｰｻﾞID = :usrId{$i}str
    )
SQL;
        }
        return $strwhere . PHP_EOL;
    }
    /**
     * @param array $data       リクエスト
     * @return string   クエリ文字列
     */
    public function getShushiSql($data) : string
    {
        $i = new CountUpIdx();
        $JissekiSql = "";
        
        //店舗の場合実績表示区分に_TPを追加
        if($data['userType']==UserType::TENPO){
        	$JissekiSql = "_TP";
        }

        $sql="";
        // 店舗別  ----------------------
        $sql =<<<SQL
        select
             PO_収支集計.企業CD AS 企業CD
            ,PO_収支集計.店舗CD AS 店舗CD
            ,M_店舗.店舗名称 AS 店舗名称
        	,PO_収支集計.集計対象年月度 AS 集計対象年月度
        	,PO_収支集計.科目CD AS 科目CD
        	,PO_収支集計.科目名称 AS 科目名称
        	,PO_収支集計.行番号 AS 行番号
            ,2 AS sortKeiKbn
            

            ,CASE
			WHEN PO_収支集計.実績表示区分{$JissekiSql} = 1 THEN 1
			ELSE 0
			END AS isJisseki
	
SQL;
        //
        switch ($data['rdoDisp']) {
            case 1:
                //表示形式＝「業態一覧」の場合
                $sql .= ",PO_収支集計.業態CD AS sortGrpKey" . PHP_EOL;
                break;
            case 2:
                //表示形式＝「地区一覧」の場合
                $sql .= ",PO_収支集計.地区CD AS sortGrpKey" . PHP_EOL;
                break;
            default:
                //表示形式＝「店舗一覧」または店舗ログインの場合
                $sql .= ",0 AS sortGrpKey" . PHP_EOL;
                break;
        }

        $sql .= $this->makeSqlStmtShushi($data,false);
        $sql .= <<<SQL
        	,CASE WHEN PO_収支集計.集計区分 = 1 THEN
        		CASE
        		WHEN EXISTS (
        			select 1
        			from
        			PO_収支集計 SB
        			where
        			SB.企業CD = PO_収支集計.企業CD
        			AND SB.集計対象年月度 = PO_収支集計.集計対象年月度
        			AND SB.店舗CD = PO_収支集計.店舗CD
        			AND SB.集計科目CD = PO_収支集計.科目CD
        		) THEN 1
        		ELSE 0
        		END
        	ELSE 0
        	END AS 子科目有無
        	,PO_収支集計.集計区分 AS 集計区分
        	,PO_収支集計.集計科目CD AS 集計科目CD
        from
        	PO_収支集計
        	inner join M_店舗 WITH (NOLOCK)
        			on (PO_収支集計.企業CD = M_店舗.企業CD
        			and PO_収支集計.店舗CD = M_店舗.店舗CD)
        	left join PO_収支集計 AS 売上金額
        			on (PO_収支集計.企業CD = 売上金額.企業CD
        			and PO_収支集計.店舗CD = 売上金額.店舗CD
        			and PO_収支集計.集計対象年月度 = 売上金額.集計対象年月度
        			and 売上金額.科目CD = 10001)
        where
SQL;
        $sql .= $this->getWhere($data,$i);

        if($data['rdoDisp']==0) {
            //表示形式＝「店舗一覧」の場合…企業計  ----------------------
            $sql .= "union all " . PHP_EOL;
            $sql .=<<<SQL
        select
        	 PO_収支集計.企業CD AS 企業CD
        	,0 AS 店舗CD
        	,'全体（企業計）' AS 店舗名称
        	,PO_収支集計.集計対象年月度 AS 集計対象年月度
        	,PO_収支集計.科目CD AS 科目CD
            ,PO_収支集計.科目名称 AS 科目名称
        	,PO_収支集計.行番号 AS 行番号
            ,1 AS sortKeiKbn
            ,0 AS sortGrpKey
            ,0 AS isJisseki
SQL;
            $sql .= $this->makeSqlStmtShushi($data,true);
            $sql .= <<<SQL
        	,CASE WHEN PO_収支集計.集計区分 = 1 THEN
        		CASE
        		WHEN EXISTS (
        			select 1
        			from
        			PO_収支集計 SB
        			where
        			SB.企業CD = PO_収支集計.企業CD
        			AND SB.集計対象年月度 = PO_収支集計.集計対象年月度
        			AND SB.集計科目CD = PO_収支集計.科目CD
        		) THEN 1
        		ELSE 0
        		END
        	ELSE 0
        	END AS 子科目有無
        	,PO_収支集計.集計区分 AS 集計区分
        	,PO_収支集計.集計科目CD AS 集計科目CD
        from
        	PO_収支集計
        	left join PO_収支集計 AS 売上金額
        			on (PO_収支集計.企業CD = 売上金額.企業CD
        			and PO_収支集計.店舗CD = 売上金額.店舗CD
        			and PO_収支集計.集計対象年月度 = 売上金額.集計対象年月度
        			and 売上金額.科目CD = 10001)
        where
SQL;
            $sql .= $this->getWhere($data,$i);
            $sql .= <<<SQL
        group by
        	 PO_収支集計.企業CD
        	,PO_収支集計.集計対象年月度
        	,PO_収支集計.科目CD
        	,PO_収支集計.科目名称
        	,PO_収支集計.行番号
        	,PO_収支集計.集計区分
        	,PO_収支集計.集計科目CD
SQL;
        }
        elseif($data['rdoDisp']==1) {
            //表示形式＝「業態一覧」の場合…業態計  ----------------------
            $sql .= "union all " . PHP_EOL;
            $sql .=<<<SQL
        select
        	 PO_収支集計.企業CD AS 企業CD
        	,0 AS 店舗CD
        	,M_業態.業態名称 + '　計' AS 店舗名称
        	,PO_収支集計.集計対象年月度 AS 集計対象年月度
        	,PO_収支集計.科目CD AS 科目CD
            ,PO_収支集計.科目名称 AS 科目名称
        	,PO_収支集計.行番号 AS 行番号
            ,1 AS sortKeiKbn
            ,0 AS isJisseki
            ,PO_収支集計.業態CD AS sortGrpKey
SQL;
            $sql .= $this->makeSqlStmtShushi($data,true);
            $sql .= <<<SQL
        	,CASE WHEN PO_収支集計.集計区分 = 1 THEN
        		CASE
        		WHEN EXISTS (
        			select 1
        			from
        			PO_収支集計 SB
        			where
        			SB.企業CD = PO_収支集計.企業CD
        			AND SB.集計対象年月度 = PO_収支集計.集計対象年月度
        			AND SB.集計科目CD = PO_収支集計.科目CD
        		) THEN 1
        		ELSE 0
        		END
        	ELSE 0
        	END AS 子科目有無
        	,PO_収支集計.集計区分 AS 集計区分
        	,PO_収支集計.集計科目CD AS 集計科目CD
        from
        	PO_収支集計
        	inner join M_業態 WITH (NOLOCK)
        			on (PO_収支集計.企業CD = M_業態.企業CD
        			and PO_収支集計.業態CD = M_業態.業態CD)
        	left join PO_収支集計 AS 売上金額
        			on (PO_収支集計.企業CD = 売上金額.企業CD
        			and PO_収支集計.店舗CD = 売上金額.店舗CD
        			and PO_収支集計.集計対象年月度 = 売上金額.集計対象年月度
        			and 売上金額.科目CD = 10001)
        where
SQL;
            $sql .= $this->getWhere($data,$i);
            $sql .= <<<SQL
        group by
        	 PO_収支集計.企業CD
        	,PO_収支集計.集計対象年月度
        	,PO_収支集計.科目CD
        	,PO_収支集計.科目名称
        	,PO_収支集計.行番号
        	,PO_収支集計.集計区分
        	,PO_収支集計.集計科目CD
        	,PO_収支集計.業態CD
        	,M_業態.業態名称
SQL;
        }
        elseif($data['rdoDisp']==2) {
            //表示形式＝「地区一覧」の場合…地区計  ----------------------
            $sql .= "union all " . PHP_EOL;
            $sql .=<<<SQL
        select
        	 PO_収支集計.企業CD AS 企業CD
        	,0 AS 店舗CD
        	,M_地区.地区名称 + '　計' AS 店舗名称
        	,PO_収支集計.集計対象年月度 AS 集計対象年月度
        	,PO_収支集計.科目CD AS 科目CD
            ,PO_収支集計.科目名称 AS 科目名称
        	,PO_収支集計.行番号 AS 行番号
            ,1 AS sortKeiKbn
            ,0 AS isJisseki
            ,PO_収支集計.地区CD AS sortGrpKey
SQL;
            $sql .= $this->makeSqlStmtShushi($data,true);
            $sql .= <<<SQL
        	,CASE WHEN PO_収支集計.集計区分 = 1 THEN
        		CASE
        		WHEN EXISTS (
        			select 1
        			from
        			PO_収支集計 SB
        			where
        			SB.企業CD = PO_収支集計.企業CD
        			AND SB.集計対象年月度 = PO_収支集計.集計対象年月度
        			AND SB.集計科目CD = PO_収支集計.科目CD
        		) THEN 1
        		ELSE 0
        		END
        	ELSE 0
        	END AS 子科目有無
        	,PO_収支集計.集計区分 AS 集計区分
        	,PO_収支集計.集計科目CD AS 集計科目CD
        from
        	PO_収支集計
        	inner join M_地区 WITH (NOLOCK)
        			on (PO_収支集計.企業CD = M_地区.企業CD
        			and PO_収支集計.地区CD = M_地区.地区CD)
        	left join PO_収支集計 AS 売上金額
        			on (PO_収支集計.企業CD = 売上金額.企業CD
        			and PO_収支集計.店舗CD = 売上金額.店舗CD
        			and PO_収支集計.集計対象年月度 = 売上金額.集計対象年月度
        			and 売上金額.科目CD = 10001)
        where
SQL;
            $sql .= $this->getWhere($data,$i);
            $sql .= <<<SQL
        group by
        	 PO_収支集計.企業CD
        	,PO_収支集計.集計対象年月度
        	,PO_収支集計.科目CD
        	,PO_収支集計.科目名称
        	,PO_収支集計.行番号
        	,PO_収支集計.集計区分
        	,PO_収支集計.集計科目CD
        	,PO_収支集計.地区CD
        	,M_地区.地区名称
SQL;
        }
        // order by
        $sql .= PHP_EOL . <<<SQL
        order by
        	 sortGrpKey
        	,sortKeiKbn
        	,店舗CD
        	,行番号
			, 科目CD
SQL;

        return $sql;
    }

    /**
     * 収支集計の取得
     * @param array $data       リクエスト
     */
    public function commonGetShushiList($data) : array
    {
        $sql = $this->getShushiSql($data);

        //var_dump($sql);

        return $this->prepareAndBindValueArray($sql, $data)->selectArrayData();

    }
    
    
    /**
     * 棚卸設定有無の取得
     * @param int $comCd   企業CD
     * @return string   
     */
    public function commonIsTanaoroshi($comCd) : string
    {
        $sql=<<<SQL
select
    棚卸設定
from
	PO_M_収支集計企業設定
where
	企業CD = :comCd
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('comCd', $comCd);
		
		try{
			return $stmt->selectFirstData();
		}catch(\App\Common\Exception\AspitNoRecordException $e){
			return false;
		}
    }
    

    /**
     * 集計日時の取得
     * @param array $data
     * @return array
     */
    public function commonGetShukeiYmdhm($data) : array
    {
        $i = new CountUpIdx();
        $sql=<<<SQL
select
	FORMAT(処理開始時刻,'yyyy年MM月dd日') +
	CASE DATEPART(WEEKDAY,処理開始時刻)
	WHEN 1 THEN '(日)'
	WHEN 2 THEN '(月)'
	WHEN 3 THEN '(火)'
	WHEN 4 THEN '(水)'
	WHEN 5 THEN '(木)'
	WHEN 6 THEN '(金)'
	WHEN 7 THEN '(土)'
	END + ' ' +
	FORMAT(処理開始時刻,'HH:mm') + '時点' AS 集計日時
    ,処理中ﾌﾗｸﾞ AS 処理中ﾌﾗｸﾞ
from
	PO_収支集計実行管理
where
	企業CD = :comCd{$i}int
	and 集計対象年月度 = :shimeYM{$i}str
SQL;
        return $this->prepareAndBindValueArray($sql, $data)->selectArrayData();
    }
    /**
     * バッチが実行中チェック
     * @param int $comCd
     * @param string $shimeYM
     * @return bool true...実行中
     */
    public function commonIsBatchRunning($comCd,$shimeYM) : bool
    {
        $sql=<<<SQL
select top 1
    処理中ﾌﾗｸﾞ
from
	PO_収支集計実行管理
where
	企業CD = :comCd
	and 集計対象年月度 = :shimeYM
    and 処理中ﾌﾗｸﾞ=1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('comCd', $comCd);
        $stmt->bindStrValue('shimeYM', $shimeYM);

        return $stmt->selectExistData();
    }

    /**
     * 収支集計データ存在チェック（過去データ存在チェック）
     * @param int $comCd
     * @param string $shimeYM
     * @param string $lastDay
     * @return bool true=データあり
     */
    public function commonIsExistShushiData($comCd,$shimeYM) : bool {
        $sql=<<<SQL
select top 1
    企業CD
from
	PO_収支集計
where
	企業CD = :comCd
	and 集計対象年月度 = :shimeYM
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('comCd', $comCd);
        $stmt->bindStrValue('shimeYM', $shimeYM);

        return $stmt->selectExistData();
    }

}
