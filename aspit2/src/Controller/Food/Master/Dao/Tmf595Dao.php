<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Enum\ConnectionNo;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\KigyoTenpoSelection;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;


/**
 * 「勤怠基本マスタ 勤怠ｼﾌﾄ時間帯」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
class Tmf595Dao extends BaseAspitFoodDao
{

    const RECORD_TYPE_GYOTAI = '1';
    const RECORD_TYPE_AREA   = '2';
    const RECORD_TYPE_TENPO  = '3';
    const RECORD_TYPE_KIGYO  = '4';

    /**
     * コンストラクタ。
     *
     * @param AspitItem $info Aspit基盤情報。
     */
    public function __construct(AspitItem $info)
    {
        parent::__construct($info, ConnectionNo::KINTAI);
    }

    /**
     * [M_勤怠基本](自企業)取得
     *
     * @return array
     * @throws AspitDatabaseException
     */
    public function selectMKintaiMasterOwnKigyo():array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  [企業CD]
  , [締日]
  , [月度ﾌﾗｸﾞ]
  , [締日PA]
  , [月度ﾌﾗｸﾞPA]
  , [日付切替時刻]
  , [単価1開始時間]
  , [深夜区分1]
  , [単価2開始時間]
  , [深夜区分2]
  , [単価3開始時間]
  , [深夜区分3]
  , [単価4開始時間]
  , [深夜区分4]
  , [金額計算端数]
  , [深夜残業率]
  , [休出残業率]
  , [出勤時間]
  , [出勤まるめ]
  , [遅刻時間]
  , [遅刻まるめ]
  , [早退時間]
  , [早退まるめ]
  , [休憩時間]
  , [休憩まるめ]
  , [普通残業上限]
  , [深夜残業上限]
  , [休出残業上限]
  , [普通残業端数]
  , [普通残業まるめ]
  , [深夜残業端数]
  , [深夜残業まるめ]
  , [休出残業端数]
  , [休出残業まるめ]
  , [WEB修正区分]
  , [EXE修正区分]
  , [退勤時間設定区分]
  , [人件費まるめ区分]
  , [人件費適用区分]
  , [ｼﾌﾄ反映ﾌﾗｸﾞ]
  , [ｶｳﾝﾄ1名称]
  , [ｶｳﾝﾄ2名称]
  , [ｶｳﾝﾄ3名称]
  , [ｶｳﾝﾄ4名称]
  , [ｶｳﾝﾄ5名称]
  , [ｶｳﾝﾄ1単価]
  , [ｶｳﾝﾄ2単価]
  , [ｶｳﾝﾄ3単価]
  , [ｶｳﾝﾄ4単価]
  , [ｶｳﾝﾄ5単価]
  , [ｶｳﾝﾄ1計上区分]
  , [ｶｳﾝﾄ2計上区分]
  , [ｶｳﾝﾄ3計上区分]
  , [ｶｳﾝﾄ4計上区分]
  , [ｶｳﾝﾄ5計上区分]
  , [本部承認区分]
  , [新旧勤怠管理区分]
  , [休憩打刻区分]
  , [休憩ﾎﾞﾀﾝ表示区分]
  , [休憩設定時間1]
  , [休憩設定時間2]
  , [静紋最大登録数]
  , [休憩時間まるめ区分]
  , [人件費表示時給者]
  , [人件費表示日給者]
  , [人件費表示月給者]
  , [月給計上]
  , [交通費計上]
  , [人件費表示区分]
  , [日付切替区分]
  , [退勤時間]
  , [研修完了時処理区分]
  , [社員研修期間区分]
  , [社員研修在籍期間月日区分]
  , [社員研修期間]
  , [ﾊﾟｰﾄ研修期間区分]
  , [ﾊﾟｰﾄ研修在籍期間月日区分]
  , [ﾊﾟｰﾄ研修期間]
  , [ｱﾙﾊﾞｲﾄ研修期間区分]
  , [ｱﾙﾊﾞｲﾄ研修在籍期間月日区分]
  , [ｱﾙﾊﾞｲﾄ研修期間]
  , [人件費累計開始日]
  , [人件費累計開始日PA]
  , [交通費加算区分]
  , [交通費支払元]
  , [部署管理単位]
  , [時間表示方法]
  , [勤怠実績修正区分]
  , [勤怠実績応援区分]
  , [勤怠実績応援区分PA]
  , [入社前猶予期間]
  , [退社後猶予期間]
  , [勤怠確認ｴﾗｰﾌﾗｸﾞ]
  , [応援時間まるめ適用区分]
  , [有休管理設定ﾌﾗｸﾞ]
  , [単価時間帯使用数]
  , [カウント使用数]
  , [勤怠実績警告使用ﾌﾗｸﾞ]
  , [再計算区分]
  , [再計算時刻]
  , [遅刻早退計算区分]
  , [遅刻早退計算区分P]
  , [遅刻早退計算区分A]
  , [個人情報入力区分]
  , [法定内残業区分]
  , [単価まるめ区分]
  , [時間外休出深夜計算順]
  , [曜日計算順]
  , [応援計算順]
  , [月給変動単価算出区分]
  , [時間外区分]
  , [週40時間超過ﾌﾗｸﾞ]
  , [深夜時間ﾌﾗｸﾞ]
  , [休日出勤ﾌﾗｸﾞ]
  , [欠勤適用ﾌﾗｸﾞ]
  , [休暇適用ﾌﾗｸﾞ]
  , [調整人件費使用数]
  , [調整人件費1名称]
  , [調整人件費2名称]
  , [調整人件費3名称]
  , [単価時間帯1名称]
  , [単価時間帯2名称]
  , [単価時間帯3名称]
  , [単価時間帯4名称]
  , [企業交通費上限]
  , [手当1名称]
  , [手当2名称]
  , [手当3名称]
  , [手当4名称]
  , [手当5名称]
  , [控除1名称]
  , [控除2名称]
  , [控除3名称]
  , [控除4名称]
  , [控除5名称]
  , [ﾏｲｶｰ交通費単価切替日]
  , [ﾘｯﾀｰ旧単価]
  , [ﾘｯﾀｰ新単価]
  , [走行距離]
  , [研修終了通知ﾌﾗｸﾞ]
  , [打刻まるめ区分]
  , [勤怠使用区分]
  , [データ移行中ﾌﾗｸﾞ]
  , [ｼﾌﾄ使用区分]
 FROM M_勤怠基本 WITH(NOLOCK)
 WHERE M_勤怠基本.企業CD = :kigyoCode
 
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindDecValue('kigyoCode', $this->getAspitSession()->workComCode());
        //SQL実行
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseException('企業マスタ設定なし');
        }

    }

    /**
     * [M_勤怠ｼﾌﾄ時間帯設定]取得
     *
     * @param string $gyotaiCode  業態CD
     * @param string $tenpoCode   店舗CD
     * @param string $selectKubun 1:業態 3:店舗 4:企業
     * @return array
     * @throws AspitDatabaseException
     */
    public function selectKintaiShiftTimeRangeSetting(string $gyotaiCode, string $tenpoCode, string $selectKubun)
    {
        //SQL構築
        $sql = "SELECT ";
        $sql .= "[企業CD] ";
        $sql .= ",[業態CD] ";
        $sql .= ",[店舗CD] ";
        $sql .= ",[時間帯名称1] ";
        $sql .= ",[時間帯略称1] ";
        $sql .= ",[開始時刻1] ";
        $sql .= ",[終了時刻1] ";
        $sql .= ",[時間帯名称2] ";
        $sql .= ",[時間帯略称2] ";
        $sql .= ",[開始時刻2] ";
        $sql .= ",[終了時刻2] ";
        $sql .= ",[時間帯名称3] ";
        $sql .= ",[時間帯略称3] ";
        $sql .= ",[開始時刻3] ";
        $sql .= ",[終了時刻3] ";
        $sql .= ",[時間帯名称4] ";
        $sql .= ",[時間帯略称4] ";
        $sql .= ",[開始時刻4] ";
        $sql .= ",[終了時刻4] ";
        $sql .= ",[時間帯名称5] ";
        $sql .= ",[時間帯略称5] ";
        $sql .= ",[開始時刻5] ";
        $sql .= ",[終了時刻5] ";
        $sql .= ",[時間帯名称6] ";
        $sql .= ",[時間帯略称6] ";
        $sql .= ",[開始時刻6] ";
        $sql .= ",[終了時刻6] ";
        $sql .= ",[時間帯名称7] ";
        $sql .= ",[時間帯略称7] ";
        $sql .= ",[開始時刻7] ";
        $sql .= ",[終了時刻7] ";
        $sql .= ",[時間帯名称8] ";
        $sql .= ",[時間帯略称8] ";
        $sql .= ",[開始時刻8] ";
        $sql .= ",[終了時刻8] ";
        $sql .= ",[時間帯名称9] ";
        $sql .= ",[時間帯略称9] ";
        $sql .= ",[開始時刻9] ";
        $sql .= ",[終了時刻9] ";
        $sql .= ",[時間帯名称10] ";
        $sql .= ",[時間帯略称10] ";
        $sql .= ",[開始時刻10] ";
        $sql .= ",[終了時刻10] ";
        $sql .= ",[ﾕｰｻﾞID] ";
        $sql .= ",[更新日付] ";
        $sql .= ",[優先順位] ";
        $sql .= ",[自設定ﾌﾗｸﾞ] ";
        $sql .= "FROM ( ";
        $sql .= "  SELECT ";
        $sql .= "    * ,4 AS 優先順位";
        if ($selectKubun === self::RECORD_TYPE_KIGYO) {
            $sql .= "   , 1 AS 自設定ﾌﾗｸﾞ ";
        } else {
            $sql .= "   , 0 AS 自設定ﾌﾗｸﾞ ";
        }
        $sql .= "  FROM M_勤怠ｼﾌﾄ時間帯設定 WITH(NOLOCK) ";
        $sql .= "  WHERE ";
        $sql .= "    M_勤怠ｼﾌﾄ時間帯設定.企業CD = :kigyoCode1 ";
        $sql .= "    AND M_勤怠ｼﾌﾄ時間帯設定.業態CD = 0  ";
        $sql .= "    AND M_勤怠ｼﾌﾄ時間帯設定.店舗CD = 0 ";
        $sql .= "  ) 自企業設定 ";
        if ($selectKubun === self::RECORD_TYPE_GYOTAI || $selectKubun === self::RECORD_TYPE_TENPO) {
            $sql .= "UNION ALL(  ";
            $sql .= "    SELECT ";
            $sql .= "      M_勤怠ｼﾌﾄ時間帯設定.* ,3 AS 優先順位 ";
            if ($selectKubun === self::RECORD_TYPE_GYOTAI) {
                $sql .= "   , 1 AS 自設定ﾌﾗｸﾞ ";
            } else {
                $sql .= "   , 0 AS 自設定ﾌﾗｸﾞ ";
            }

            $sql .= "    FROM M_勤怠ｼﾌﾄ時間帯設定 WITH(NOLOCK) ";
            if (($selectKubun === self::RECORD_TYPE_TENPO)) {
                $sql .= "    LEFT JOIN M_店舗 WITH(NOLOCK) ";
                $sql .= "      ON M_店舗.企業CD = :kigyoCode2 ";
                $sql .= "     AND M_店舗.店舗CD = :tenpoCode1 ";
            }
            $sql .= "    WHERE ";
            $sql .= "      M_勤怠ｼﾌﾄ時間帯設定.企業CD = :kigyoCode3 ";
            if (($selectKubun === self::RECORD_TYPE_TENPO)) {
                $sql .= "      AND M_勤怠ｼﾌﾄ時間帯設定.業態CD = M_店舗.業態CD ";
            } else {
                $sql .= "      AND M_勤怠ｼﾌﾄ時間帯設定.業態CD = :gyotaiCode1";
            }
            $sql .= "      AND M_勤怠ｼﾌﾄ時間帯設定.店舗CD = 0 ";
            $sql .= ") ";
            if (($selectKubun === self::RECORD_TYPE_TENPO)) {
                $sql .= "UNION ALL(  ";
                $sql .= "    SELECT ";
                $sql .= "      * ,1 AS 優先順位 ";
                $sql .= "   , 1 AS 自設定ﾌﾗｸﾞ ";
                $sql .= "    FROM M_勤怠ｼﾌﾄ時間帯設定 WITH(NOLOCK) ";
                $sql .= "    WHERE ";
                $sql .= "      企業CD = :kigyoCode4 ";
                $sql .= "      AND M_勤怠ｼﾌﾄ時間帯設定.業態CD = 0  ";
                $sql .= "      AND M_勤怠ｼﾌﾄ時間帯設定.店舗CD = :tenpoCode2 ";
                $sql .= ") ";
                $sql .= "UNION ALL(  ";
                $sql .= "  SELECT ";
                $sql .= "    M_勤怠ｼﾌﾄ時間帯設定.* ,2 AS 優先順位 ";
                $sql .= "   , 0 AS 自設定ﾌﾗｸﾞ ";
                $sql .= "  FROM M_店舗 WITH(NOLOCK) ";
                $sql .= "    INNER JOIN M_企業修正 WITH(NOLOCK) ";
                $sql .= "      ON M_店舗.FCｵｰﾅｰ企業CD = M_企業修正.企業CD  ";
                $sql .= "      AND M_企業修正.FC店舗設定 = 1 ";
                $sql .= "    INNER JOIN M_勤怠ｼﾌﾄ時間帯設定 WITH(NOLOCK)";
                $sql .= "      ON M_企業修正.企業CD = M_勤怠ｼﾌﾄ時間帯設定.企業CD";
                $sql .= "    AND M_勤怠ｼﾌﾄ時間帯設定.店舗CD = 0 ";
                $sql .= "    AND M_勤怠ｼﾌﾄ時間帯設定.業態CD = 0 ";
                $sql .= "  WHERE ";
                $sql .= "    M_店舗.企業CD = :kigyoCode5 ";
                $sql .= "    AND M_店舗.店舗CD = :tenpoCode3 ";
                $sql .= ")  ";
            }
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode1', $this->getAspitSession()->workComCode());

        if ($selectKubun === self::RECORD_TYPE_GYOTAI || $selectKubun === self::RECORD_TYPE_TENPO) {
            if (($selectKubun === self::RECORD_TYPE_GYOTAI)) {
                $stmt->bindIntValue('gyotaiCode1', $gyotaiCode);
            }

            if (($selectKubun === self::RECORD_TYPE_TENPO)) {
                $stmt->bindIntValue('kigyoCode2', $this->getAspitSession()->workComCode());
                $stmt->bindIntValue('kigyoCode4', $this->getAspitSession()->workComCode());
                $stmt->bindIntValue('kigyoCode5', $this->getAspitSession()->workComCode());
                $stmt->bindIntValue('tenpoCode1', $tenpoCode);
                $stmt->bindIntValue('tenpoCode2', $tenpoCode);
                $stmt->bindIntValue('tenpoCode3', $tenpoCode);
            }
            $stmt->bindIntValue('kigyoCode3', $this->getAspitSession()->workComCode());
        }

        $tempList = $stmt->selectArrayData();

        $resultList['優先順位'] = '9999';
        foreach ($tempList as $key => $row) {
            //優先順位の低いものを優先
            if ($resultList['優先順位'] > $row['優先順位']) {
                $resultList = $row;
            }
        }

        return $resultList;
    }

    /**
     * 売上時間帯設定取得
     *
     * @param string $gyotaiCode  業態CD
     * @param string $tenpoCode   店舗CD
     * @param string $selectKubun 1:業態 3:店舗 4:企業
     * @return array
     * @throws AspitDatabaseException
     */
    public function selectUriageTimeRangeSetting(string $gyotaiCode, string $tenpoCode, string $selectKubun)
    {
        //SQL構築
        $sql = ' SELECT  ';
        $sql .= '   [企業CD]  ';
        $sql .= '   , [出力順]  ';
        $sql .= '   , [開始時間]  ';
        $sql .= '   , [終了時間]  ';
        $sql .= '   , [開始分]  ';
        $sql .= '   , [終了分]  ';
        $sql .= '   , [時間帯名称]  ';
        $sql .= '   , 最終優先順位   ';
        $sql .= '   , ﾃｰﾌﾞﾙﾀｲﾄﾙ  ';
        $sql .= ' FROM (  ';
        $sql .= '     SELECT  ';
        $sql .= '       [企業CD]  ';
        $sql .= '       , [出力順]  ';
        $sql .= '       , [開始時間]  ';
        $sql .= '       , [終了時間]  ';
        $sql .= '       , [開始分]  ';
        $sql .= '       , [終了分]  ';
        $sql .= '       , [時間帯名称]  ';
        $sql .= '       , 優先順位  ';
        $sql .= '       , DENSE_RANK() OVER (ORDER BY 優先順位) as 最終優先順位   ';
        $sql .= '       ,ﾃｰﾌﾞﾙﾀｲﾄﾙ  ';
        $sql .= '     FROM (  ';
        $sql .= '         SELECT  ';
        $sql .= '           [企業CD]  ';
        $sql .= '           , [出力順]  ';
        $sql .= '           , [開始時間]  ';
        $sql .= '           , [終了時間]  ';
        $sql .= '           , [開始分]  ';
        $sql .= '           , [終了分]  ';
        $sql .= '           , [時間帯名称]  ';
        $sql .= '           , 優先順位   ';
        $sql .= '           , ﾃｰﾌﾞﾙﾀｲﾄﾙ  ';
        $sql .= '         FROM (  ';
        $sql .= '             SELECT  ';
        $sql .= '               [企業CD]  ';
        $sql .= '               , [出力順]  ';
        $sql .= '               , [開始時間]  ';
        $sql .= '               , [終了時間]  ';
        $sql .= '               , [開始分]  ';
        $sql .= '               , [終了分]  ';
        $sql .= '               , [時間帯名称]  ';
        $sql .= '               , 3 AS 優先順位   ';
        $sql .= '               , \'企業基本\' AS ﾃｰﾌﾞﾙﾀｲﾄﾙ  ';
        $sql .= '             FROM [M_時間帯]  ';
        $sql .= '             WHERE  ';
        $sql .= '               [企業CD] =  :kigyoCode1 ';
        $sql .= '           ) 自企業設定   ';

        switch ($selectKubun) {
            Case self::RECORD_TYPE_GYOTAI:
            Case self::RECORD_TYPE_TENPO:
                //業態設定、店舗設定のとき
                $sql .= '         UNION ALL (   ';
                $sql .= '           SELECT  ';
                $sql .= '             M_時間帯業態.[企業CD]  ';
                $sql .= '             , [出力順]  ';
                $sql .= '             , [開始時間]  ';
                $sql .= '             , [終了時間]  ';
                $sql .= '             , [開始分]  ';
                $sql .= '             , [終了分]  ';
                $sql .= '             , [時間帯名称]  ';
                $sql .= '             , 2 AS 優先順位   ';
                $sql .= '             , M_業態.業態名称 AS ﾃｰﾌﾞﾙﾀｲﾄﾙ  ';
                $sql .= '           FROM M_時間帯業態  ';
                if ($selectKubun === self::RECORD_TYPE_TENPO) {
                    $sql .= '           LEFT JOIN M_店舗  ';
                    $sql .= '           ON M_店舗.企業CD = M_時間帯業態.企業CD ';
                    $sql .= '           AND M_店舗.業態CD = M_時間帯業態.業態CD  ';
                    $sql .= '           LEFT JOIN M_業態  ';
                    $sql .= '           ON M_業態.企業CD = M_店舗.企業CD  ';
                    $sql .= '           AND M_業態.業態CD = M_店舗.業態CD  ';
                    $sql .= '           WHERE  ';
                    $sql .= '             M_時間帯業態.[企業CD] =  :kigyoCode2 ';
                    $sql .= '             AND [店舗CD] =  :tenpoCode1 ';
                } else {
                    $sql .= '           LEFT JOIN M_業態  ';
                    $sql .= '           ON M_業態.企業CD = M_時間帯業態.企業CD  ';
                    $sql .= '           AND M_業態.業態CD = M_時間帯業態.業態CD  ';
                    $sql .= '           WHERE  ';
                    $sql .= '             M_時間帯業態.[企業CD] =  :kigyoCode3 ';
                    $sql .= '             AND M_時間帯業態.[業態CD] =  :gyotaiCode1 ';
                }
                $sql .= '         )   ';

                switch ($selectKubun) {
                    Case self::RECORD_TYPE_TENPO:
                        //店舗設定のとき
                        $sql .= '         UNION ALL (   ';
                        $sql .= '           SELECT  ';
                        $sql .= '             [M_時間帯].企業CD  ';
                        $sql .= '             , [出力順]  ';
                        $sql .= '             , [開始時間]  ';
                        $sql .= '             , [終了時間]  ';
                        $sql .= '             , [開始分]  ';
                        $sql .= '             , [終了分]  ';
                        $sql .= '             , [時間帯名称]  ';
                        $sql .= '             , 1 AS 優先順位   ';
                        $sql .= '             , \'企業基本設定\' AS ﾃｰﾌﾞﾙﾀｲﾄﾙ  ';
                        $sql .= '           FROM [M_店舗]  ';
                        $sql .= '             INNER JOIN M_企業修正 FC判定用企業修正   ';
                        $sql .= '               ON M_店舗.FCｵｰﾅｰ企業CD = FC判定用企業修正.企業CD   ';
                        $sql .= '               AND FC判定用企業修正.FC店舗設定 = 1   ';
                        $sql .= '             INNER JOIN [M_時間帯]   ';
                        $sql .= '               ON [M_時間帯].企業CD = FC判定用企業修正.企業CD   ';
                        $sql .= '           WHERE  ';
                        $sql .= '             [M_店舗].[企業CD] =  :kigyoCode4 ';
                        $sql .= '             AND [M_店舗].店舗CD =  :tenpoCode2 ';
                        $sql .= '         )  ';
                        break;
                }
                break;
        }
        $sql .= '       ) 全優先順位付けテーブル  ';
        $sql .= '   ) 最優先順位付けテーブル   ';
        $sql .= ' WHERE  ';
        $sql .= '   最終優先順位 = 1  ';
        $sql .= ' ORDER BY 企業CD,出力順  ';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);

        $stmt->bindIntValue('kigyoCode1', $this->getAspitSession()->workComCode());

        switch ($selectKubun) {
            case self::RECORD_TYPE_GYOTAI:
                $stmt->bindIntValue('kigyoCode3', $this->getAspitSession()->workComCode());
                $stmt->bindIntValue('gyotaiCode1', $gyotaiCode);
                break;
            case self::RECORD_TYPE_TENPO:
                $stmt->bindIntValue('kigyoCode2', $this->getAspitSession()->workComCode());
                $stmt->bindIntValue('kigyoCode4', $this->getAspitSession()->workComCode());
                $stmt->bindIntValue('tenpoCode1', $tenpoCode);
                $stmt->bindIntValue('tenpoCode2', $tenpoCode);
                break;
        }

        return $stmt->selectArrayData();
    }

    /**
     * [M_勤怠ｼﾌﾄ時間帯設定]存在チェック処理。
     * @param array $dataList 更新値
     * @return bool True : 存在する(更新する) False:存在しない(登録する)
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistsKintaiShiftTimeRange(array $dataList): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT * 
FROM M_勤怠ｼﾌﾄ時間帯設定
WHERE 企業CD = :kigyoCode
AND 店舗CD = :tenpoCode
AND 業態CD = :gyotaiCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('tenpoCode', $dataList['tenpoCode']);
        $stmt->bindStrValue('gyotaiCode', $dataList['gyotaiCode']);
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * [M_勤怠ｼﾌﾄ時間帯設定]更新処理
     *
     * @param array $dataList 更新用データ
     * @return int 更新数
     * @throws AspitDatabaseException
     */
    public function updateKintaiShiftTimeRange(array $dataList): int
    {
        $sql = <<<SQL
        UPDATE M_勤怠ｼﾌﾄ時間帯設定 
SET   [時間帯名称1] = :timeRangeName_1
  , [時間帯略称1] = :timeRangeShortName_1
  , [開始時刻1] = :startTime_1
  , [終了時刻1] = :endTime_1
  , [時間帯名称2] = :timeRangeName_2
  , [時間帯略称2] = :timeRangeShortName_2
  , [開始時刻2] = :startTime_2
  , [終了時刻2] = :endTime_2
  , [時間帯名称3] = :timeRangeName_3
  , [時間帯略称3] = :timeRangeShortName_3
  , [開始時刻3] = :startTime_3
  , [終了時刻3] = :endTime_3
  , [時間帯名称4] = :timeRangeName_4
  , [時間帯略称4] = :timeRangeShortName_4
  , [開始時刻4] = :startTime_4
  , [終了時刻4] = :endTime_4
  , [時間帯名称5] = :timeRangeName_5
  , [時間帯略称5] = :timeRangeShortName_5
  , [開始時刻5] = :startTime_5
  , [終了時刻5] = :endTime_5
  , [時間帯名称6] = :timeRangeName_6
  , [時間帯略称6] = :timeRangeShortName_6
  , [開始時刻6] = :startTime_6
  , [終了時刻6] = :endTime_6
  , [時間帯名称7] = :timeRangeName_7
  , [時間帯略称7] = :timeRangeShortName_7
  , [開始時刻7] = :startTime_7
  , [終了時刻7] = :endTime_7
  , [時間帯名称8] = :timeRangeName_8
  , [時間帯略称8] = :timeRangeShortName_8
  , [開始時刻8] = :startTime_8
  , [終了時刻8] = :endTime_8
  , [時間帯名称9] = :timeRangeName_9
  , [時間帯略称9] = :timeRangeShortName_9
  , [開始時刻9] = :startTime_9
  , [終了時刻9] = :endTime_9
  , [時間帯名称10] = :timeRangeName_10
  , [時間帯略称10] = :timeRangeShortName_10
  , [開始時刻10] = :startTime_10
  , [終了時刻10] = :endTime_10
  , [ﾕｰｻﾞID] = :userId
  , [更新日付] = :updateDatetime   
WHERE 企業CD = :kigyoCode
AND 店舗CD = :tenpoCode
AND 業態CD = :gyotaiCode
SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindDecValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDatetime', $dataList['updateDatetime']);
        $stmt->bindStrValue('tenpoCode', $dataList['tenpoCode']);
        $stmt->bindStrValue('gyotaiCode', $dataList['gyotaiCode']);

        for ($idx = 1; $idx <= 10; $idx++) {
            if ($dataList['timeRangeName_' . $idx] !== '' &&
                $dataList['timeRangeShortName_' . $idx] !== '' &&
                $dataList['startTimeHour_' . $idx] !== '' &&
                $dataList['startTimeMinute_' . $idx] !== '') {
                $stmt->bindStrValue('timeRangeName_' . $idx, $dataList['timeRangeName_' . $idx]);
                $stmt->bindStrValue('timeRangeShortName_' . $idx, $dataList['timeRangeShortName_' . $idx]);
                $stmt->bindStrValue('startTime_' . $idx, $dataList['startTimeHour_' . $idx] . ':' . $dataList['startTimeMinute_' . $idx]);
                $stmt->bindStrValue('endTime_' . $idx, $dataList['hidEndTime_' . $idx]);
            } else {
                $stmt->bindStrValue('timeRangeName_' . $idx, '');
                $stmt->bindStrValue('timeRangeShortName_' . $idx, '');
                $stmt->bindStrValue('startTime_' . $idx, '');
                $stmt->bindStrValue('endTime_' . $idx, '');
            }
        }


        //SQL実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    /**
     * [M_勤怠ｼﾌﾄ時間帯設定]登録処理
     *
     * @param array $dataList 登録用データ
     * @return int 登録数
     * @throws AspitDatabaseException
     */
    public function insertKintaiShiftTimeRange(array $dataList): int
    {
        $sql = <<<SQL
INSERT INTO [M_勤怠ｼﾌﾄ時間帯設定] ( 
  企業CD
  , [業態CD]
  , [店舗CD]
  , [時間帯名称1]
  , [時間帯略称1]
  , [開始時刻1]
  , [終了時刻1]
  , [時間帯名称2]
  , [時間帯略称2]
  , [開始時刻2]
  , [終了時刻2]
  , [時間帯名称3]
  , [時間帯略称3]
  , [開始時刻3]
  , [終了時刻3]
  , [時間帯名称4]
  , [時間帯略称4]
  , [開始時刻4]
  , [終了時刻4]
  , [時間帯名称5]
  , [時間帯略称5]
  , [開始時刻5]
  , [終了時刻5]
  , [時間帯名称6]
  , [時間帯略称6]
  , [開始時刻6]
  , [終了時刻6]
  , [時間帯名称7]
  , [時間帯略称7]
  , [開始時刻7]
  , [終了時刻7]
  , [時間帯名称8]
  , [時間帯略称8]
  , [開始時刻8]
  , [終了時刻8]
  , [時間帯名称9]
  , [時間帯略称9]
  , [開始時刻9]
  , [終了時刻9]
  , [時間帯名称10]
  , [時間帯略称10]
  , [開始時刻10]
  , [終了時刻10]
  , [ﾕｰｻﾞID]
  , [更新日付]
) 
VALUES ( 
  :kigyoCode
  , :gyotaiCode
  , :tenpoCode
  , :timeRangeName_1
  , :timeRangeShortName_1
  , :startTime_1
  , :endTime_1
  , :timeRangeName_2
  , :timeRangeShortName_2
  , :startTime_2
  , :endTime_2
  , :timeRangeName_3
  , :timeRangeShortName_3
  , :startTime_3
  , :endTime_3
  , :timeRangeName_4
  , :timeRangeShortName_4
  , :startTime_4
  , :endTime_4
  , :timeRangeName_5
  , :timeRangeShortName_5
  , :startTime_5
  , :endTime_5
  , :timeRangeName_6
  , :timeRangeShortName_6
  , :startTime_6
  , :endTime_6
  , :timeRangeName_7
  , :timeRangeShortName_7
  , :startTime_7
  , :endTime_7
  , :timeRangeName_8
  , :timeRangeShortName_8
  , :startTime_8
  , :endTime_8
  , :timeRangeName_9
  , :timeRangeShortName_9
  , :startTime_9
  , :endTime_9
  , :timeRangeName_10
  , :timeRangeShortName_10
  , :startTime_10
  , :endTime_10
  , :userId
  , :updateDatetime
) 

SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDatetime', $dataList['updateDatetime']);
        $stmt->bindStrValue('tenpoCode', $dataList['tenpoCode']);
        $stmt->bindStrValue('gyotaiCode', $dataList['gyotaiCode']);

        for ($idx = 1; $idx <= 10; $idx++) {
            if ($dataList['timeRangeName_' . $idx] !== '' &&
                $dataList['timeRangeShortName_' . $idx] !== '' &&
                $dataList['startTimeHour_' . $idx] !== '' &&
                $dataList['startTimeMinute_' . $idx] !== '') {
                $stmt->bindStrValue('timeRangeName_' . $idx, $dataList['timeRangeName_' . $idx]);
                $stmt->bindStrValue('timeRangeShortName_' . $idx, $dataList['timeRangeShortName_' . $idx]);
                $stmt->bindStrValue('startTime_' . $idx, $dataList['startTimeHour_' . $idx] . ':' . $dataList['startTimeMinute_' . $idx]);
                $stmt->bindStrValue('endTime_' . $idx, $dataList['hidEndTime_' . $idx]);
            } else {
                $stmt->bindStrValue('timeRangeName_' . $idx, '');
                $stmt->bindStrValue('timeRangeShortName_' . $idx, '');
                $stmt->bindStrValue('startTime_' . $idx, '');
                $stmt->bindStrValue('endTime_' . $idx, '');
            }
        }


        //SQL実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    /**
     * [M_勤怠ｼﾌﾄ時間帯設定]削除処理
     *
     * @param array $dataList 登録用データ
     * @return int 登録数
     * @throws AspitDatabaseException
     */
    public function deleteKintaiShiftTimeRange(array $dataList): int
    {
        $sql = <<<SQL
DELETE FROM dbo.[M_勤怠ｼﾌﾄ時間帯設定]
WHERE dbo.[M_勤怠ｼﾌﾄ時間帯設定].企業CD = :kigyoCode
  AND dbo.[M_勤怠ｼﾌﾄ時間帯設定].[業態CD] = :gyotaiCode
  AND dbo.[M_勤怠ｼﾌﾄ時間帯設定].[店舗CD] = :tenpoCode

SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('tenpoCode', $dataList['tenpo']);
        $stmt->bindStrValue('gyotaiCode', $dataList['gyotai']);

        //SQL実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

#region 検索レイヤ

    /**
     * @param array      $criteria
     * @param PagingItem $pagingData
     * @return PagingItem
     * @throws AspitDatabaseException
     */
    public function selectSearchLayerPageData(array $criteria, PagingItem $pagingData): PagingItem
    {
        //条件のデフォルト値をマージ
        $criteria += [
            'fcmode'        => FcMode::NORMAL,
            'kigyoTenpo'    => KigyoTenpoSelection::KIGYO_SELECTION,
            'tenpoKubun'    => TenpoKubun::ALL,
            'baseDate'      => date_create('now')->format(DateTimeUtility::DATE),
            'codeFrom'      => 0,
            'codeTo'        => 9999,
            'name'          => '',
            'kigyoCode'     => 0,
            'settingMethod' => 3,
        ];

        //条件の詳細確認
        //・コード（From・To）
        $criteria['codeFrom'] = ctype_digit($criteria['codeFrom']) ? (int)$criteria['codeFrom'] : 0;
        $criteria['codeTo'] = ctype_digit($criteria['codeTo']) ? (int)$criteria['codeTo'] : 9999;

        $sql = '';
        $sql .= ' SELECT *  ';
        $sql .= ' FROM ( ';
        //企業設定

        $sql .= ' SELECT ';
        $sql .= '  M_企業.[企業CD] ';
        $sql .= ' , 0 AS [店舗CD] ';
        $sql .= ' , \'\' AS [店舗名称] ';
        $sql .= ' , 0 AS [業態CD] ';
        $sql .= ' , 0 AS [地区CD] ';
        $sql .= ' , \'\' AS 業態名称 ';
        $sql .= ' , \'\' AS 地区名称 ';
        $sql .= ' , CASE WHEN ISNULL(対象設定.企業CD, 0) = 0 THEN 0 ELSE 1 END AS 設定フラグ ';
        $sql .= ' , 4 AS 企業業態店舗区分 '; //企業設定
        $sql .= ' FROM M_企業 WITH(NOLOCK) ';
        $sql .= ' LEFT JOIN M_勤怠ｼﾌﾄ時間帯設定 AS 対象設定 WITH(NOLOCK) ';
        $sql .= ' ON 対象設定.企業CD = M_企業.企業CD ';
        $sql .= ' AND 対象設定.店舗CD = 0 ';
        $sql .= ' AND 対象設定.業態CD = 0 ';
        $sql .= ' WHERE M_企業.企業CD = :tenpoSearchKigyoCode4 ';

        $sql .= ' UNION ';

        if ($criteria['displayOrder'] === '1') {
            //業態設定
            $sql .= ' SELECT ';
            $sql .= '  M_企業.[企業CD] ';
            $sql .= ' , 0 AS [店舗CD] ';
            $sql .= ' , \'\' AS [店舗名称] ';
            $sql .= ' ,[M_業態].[業態CD] ';
            $sql .= ' , 0 AS [地区CD] ';
            $sql .= ' ,ISNULL([M_業態].[業態名称], \'\') AS 業態名称 ';
            $sql .= ' , \'\' AS 地区名称 ';
            $sql .= ' , CASE WHEN ISNULL(対象設定.企業CD, 0) = 0 THEN 0 ELSE 1 END AS 設定フラグ ';
            $sql .= ' , 1 AS 企業業態店舗区分 '; //業態設定
            $sql .= ' FROM M_企業 WITH(NOLOCK) ';
            $sql .= ' INNER JOIN M_業態 WITH(NOLOCK) ';
            $sql .= ' ON M_業態.企業CD = M_企業.企業CD ';
            $sql .= ' LEFT JOIN M_勤怠ｼﾌﾄ時間帯設定 AS 対象設定 WITH(NOLOCK) ';
            $sql .= ' ON 対象設定.企業CD = M_業態.企業CD ';
            $sql .= ' AND 対象設定.店舗CD = 0 ';
            $sql .= ' AND 対象設定.業態CD = M_業態.業態CD ';

            $sql .= ' WHERE M_企業.企業CD = :tenpoSearchKigyoCode1 ';

            $sql .= '   AND EXISTS ( ';
            $sql .= '               SELECT 0 AS 企業CD, 0 AS 店舗CD, 0 AS 店舗区分, \'\' AS 店舗名称, 0 AS ソート用企業 '; //店舗置換用
            $sql .= '               AND [M_店舗].[店舗CD] BETWEEN :tenpoSearchCodeFrom1 AND :tenpoSearchCodeTo1 ';
            $sql .= '               AND [M_店舗].[店舗名称] LIKE :tenpoSearchNameLike1';
            $sql .= '               AND M_店舗.企業CD = M_業態.企業CD ';
            $sql .= '               AND M_店舗.業態CD = M_業態.業態CD) ';

            $sql .= ' UNION ';
        }

        //SQL構築
        $sql .= <<<SQL
SELECT
 [M_店舗].[企業CD]
,[M_店舗].[店舗CD]
,[M_店舗].[店舗名称]
,[M_店舗].[業態CD]
,[M_店舗].[地区CD]
,ISNULL([M_業態].[業態名称], '') AS 業態名称
,ISNULL([M_地区].[地区名称], '') AS 地区名称
,ISNULL(対象設定.設定フラグ, 0) AS 設定フラグ
, 3 AS 企業業態店舗区分
 FROM [M_店舗] WITH(NOLOCK) 
 INNER JOIN  
 (SELECT 0 AS 企業CD, 0 AS 店舗CD, 0 AS 店舗区分, '' AS 店舗名称, 0 AS ソート用企業) AS 抽出店舗
 ON 抽出店舗.[企業CD] = [M_店舗].[企業CD]
 AND 抽出店舗.[店舗CD] = [M_店舗].[店舗CD]
 LEFT JOIN M_業態 WITH(NOLOCK)
 ON M_業態.企業CD = M_店舗.企業CD
 AND M_業態.業態CD = M_店舗.業態CD
 LEFT JOIN M_地区 WITH(NOLOCK)
 ON M_地区.企業CD = M_店舗.企業CD
 AND M_地区.地区CD = M_店舗.地区CD
 LEFT JOIN
  (SELECT 0 AS 設定フラグ, 0 AS 企業CD, 0 AS 業態CD, 0 AS 店舗CD) AS 対象設定
 ON 対象設定.企業CD = [M_店舗].企業CD
 AND 対象設定.店舗CD = [M_店舗].店舗CD 
 AND 対象設定.業態CD = 0
 WHERE [M_店舗].[店舗CD] BETWEEN :tenpoSearchCodeFrom3 AND :tenpoSearchCodeTo3
 AND [M_店舗].[店舗名称] LIKE :tenpoSearchNameLike3
 AND [M_店舗].[企業CD] = :tenpoSearchKigyoCode3
 
SQL;
        $sql .= ' ) AS 全検索設定 ';
        $sql .= ' WHERE 1 = 1 ';
        $sql .= ' AND [全検索設定].[設定フラグ] IN (1, 0) ';

        $sql .= ' ORDER BY 全検索設定.[企業CD]';
        switch ($criteria['displayOrder']) {
            case '1':
                $sql .= ',全検索設定.[業態CD]';
                break;
            case '2':
                $sql .= ',全検索設定.[地区CD]';
                break;
        }
        $sql .= ',全検索設定.[店舗CD]';

        //抽出店舗　置換処理
        $search = '(SELECT 0 AS 企業CD, 0 AS 店舗CD, 0 AS 店舗区分, \'\' AS 店舗名称, 0 AS ソート用企業) AS 抽出店舗';
        $replace = '(' . $this->getSelectedTenpoSubQuery_kigyo($criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix3') . ') AS 抽出店舗';
        $sql = str_replace($search, $replace, $sql);

        if ($criteria['displayOrder'] === '1') { //業態
            $search = 'SELECT 0 AS 企業CD, 0 AS 店舗CD, 0 AS 店舗区分, \'\' AS 店舗名称, 0 AS ソート用企業';
            $replace = $this->getSelectedTenpoSubQuery_kigyo($criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix1');
            $sql = str_replace($search, $replace, $sql);
        }

        //検索名称　置換処理※なければ条件削除
        if ($criteria['name'] === '') {
            $sql = str_replace(' AND [M_店舗].[店舗名称] LIKE :tenpoSearchNameLike1', '', $sql);
            $sql = str_replace(' AND [M_店舗].[店舗名称] LIKE :tenpoSearchNameLike3', '', $sql);
        }

        //設定対象　置換処理
        $search = '(SELECT 0 AS 設定フラグ, 0 AS 企業CD, 0 AS 業態CD, 0 AS 店舗CD) AS 対象設定';
        $replace = '(' . $this->getTenpoSettingSubQuery() . ') AS 対象設定';
        $sql = str_replace($search, $replace, $sql);

        //設定対象ありなし条件　置換処理
        $search = 'AND [全検索設定].[設定フラグ] IN (1, 0)';
        switch ($criteria['settingMethod']) {
            case '1':
                $replace = 'AND [全検索設定].[設定フラグ]= 1 ';
                break;
            case '2':
                $replace = 'AND [全検索設定].[設定フラグ] = 0 ';
                break;
            default:
                $replace = '';
                break;
        }
        $sql = str_replace($search, $replace, $sql);
        //プリペアドステートメント
        $stmt = $this->prepare($sql);

        $stmt->bindIntValue('tenpoSearchCodeFrom3', $criteria['codeFrom']); //店舗
        $stmt->bindIntValue('tenpoSearchCodeTo3', $criteria['codeTo']); //店舗
        if ($criteria['displayOrder'] === '1') {
            $stmt->bindIntValue('tenpoSearchCodeFrom1', $criteria['codeFrom']); //業態
            $stmt->bindIntValue('tenpoSearchCodeTo1', $criteria['codeTo']); //業態
        }

        if ($criteria['name'] !== '') {
            if ($criteria['displayOrder'] === '1') {
                $stmt->bindStrValue('tenpoSearchNameLike1', $criteria['name']); //業態
            }
            $stmt->bindStrValue('tenpoSearchNameLike3', $criteria['name']); //店舗
        }

        if ($criteria['kigyoCode'] !== 0) {
            $stmt->bindIntValue('tenpoSearchKigyoCode4', $criteria['kigyoCode']); //企業
            if ($criteria['displayOrder'] === '1') {
                $stmt->bindIntValue('tenpoSearchKigyoCode1', $criteria['kigyoCode']); //業態
            }
            $stmt->bindIntValue('tenpoSearchKigyoCode3', $criteria['kigyoCode']); //店舗
        }

        $this->bindSelectedTenpoValue($stmt, $criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix3');

        if ($criteria['displayOrder'] === '1') { //業態
            $this->bindSelectedTenpoValue($stmt, $criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix1');
        }
        //複数項目取得
        return $stmt->selectPageData($pagingData);
    }

    /**
     * 店舗設定存在確認用サブクエリ
     *
     * @return string
     */
    public function getTenpoSettingSubQuery(): string
    {
        //・SQL構築
        $sql = ' SELECT CASE WHEN ISNULL(M_勤怠ｼﾌﾄ時間帯設定.企業CD , 0) = 0 THEN 0 ELSE 1 END AS 設定フラグ ';
        $sql .= '       , M_勤怠ｼﾌﾄ時間帯設定.企業CD ';
        $sql .= '       , M_勤怠ｼﾌﾄ時間帯設定.店舗CD ';
        $sql .= '       , M_勤怠ｼﾌﾄ時間帯設定.業態CD ';
        $sql .= ' FROM M_勤怠ｼﾌﾄ時間帯設定 WITH(NOLOCK) ';
        $sql .= '  GROUP BY ';
        $sql .= '   M_勤怠ｼﾌﾄ時間帯設定 . 企業CD ';
        $sql .= '   , M_勤怠ｼﾌﾄ時間帯設定 . 店舗CD ';
        $sql .= '   , M_勤怠ｼﾌﾄ時間帯設定 . 業態CD ';

        return $sql;
    }

#endregion


}
