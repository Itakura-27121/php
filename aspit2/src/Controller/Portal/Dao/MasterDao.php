<?php
namespace App\Controller\Portal\Dao;

use App\Common\Utility\Food\GetsudoTrait;
use App\Common\Dao\Portal\BaseAspitPortalDao;
use App\Common\Utility\Portal\CountUpIdx;

/**
 * マスター設定取得用Dao
 */
class MasterDao extends BaseAspitPortalDao {

    /**
     * M_企業より、月度取得に必要な情報（決算日、月度フラグ）を取得する
     * @param int $comCd    企業CD
     * @return array    決算日、月度フラグ
     */
    public function getKigyoGetsudoInfo($comCd) : array
    {
        $i = new CountUpIdx();

        $sql = <<<SQL
        select
             企業CD
            ,決算日
            ,月度ﾌﾗｸﾞ
        from
            M_企業
        where
            企業CD = :comCd{$i}int
SQL;
        return $this->prepareAndBindValueArray($sql, compact('comCd'))->selectFirstRow();
    }

    /**
     * 入力日付に対する、月度を取得する
     * @param int $comCd    企業CD
     * @param string $date  入力日付。'today'でシステム日付。
     * @return string   月度(yyyy/MM)
     */
    public function getKigyoGetsudo($comCd,$date) : string
    {
            $result = $this->getKigyoGetsudoInfo($comCd);
            return $this->getGetsudo($date, $result['決算日'], $result['月度ﾌﾗｸﾞ']);
    }
    /**
     * 月度開始日、月度終了日(yyyy/MM/dd)の取得処理。
     * @param int $comCd    企業CD
     * @param string $getsudo  月度
     * @return array ['from': 月度開始日(yyyy/MM/dd), 'to': 月度終了日(yyyy/MM/dd)]。
     */
    public function getKigyoGetsudoDate($comCd,$getsudo) : array
    {
        $result = $this->getKigyoGetsudoInfo($comCd);
        return $this->getGetsudoDate($getsudo, $result['決算日'], $result['月度ﾌﾗｸﾞ']);
    }

    public function getGyotaiList($comCd) {
        $i = new CountUpIdx();

        $sql = <<<SQL
        select
             業態CD
            ,業態名称
        from
            M_業態
        where
            企業CD = :comCd{$i}int
SQL;
        return $this->prepareAndBindValueArray($sql, compact('comCd'))->selectArrayData();
    }

    public function getChikuList($comCd) {
        $i = new CountUpIdx();

        $sql = <<<SQL
        select
             地区CD
            ,地区名称
        from
            M_地区
        where
            企業CD = :comCd{$i}int
SQL;
        return $this->prepareAndBindValueArray($sql, compact('comCd'))->selectArrayData();
    }

    // 月度取得を追加
    use GetsudoTrait;
}