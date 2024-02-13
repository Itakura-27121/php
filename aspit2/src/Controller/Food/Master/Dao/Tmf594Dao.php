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
 * 「勤怠基本マスタ ﾀｲﾑﾚｺｰﾀﾞｰ入力制御」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 * @version  Rev 22.5.30   V2A9-196 (株)トリプルアイズ顔認証システム連携機能追加(s-1083) by 川上
 * @version  Rev 24.2.13   V2A9-1026 【保守対応】タイムレコーダー入力制御設定の表示内容修正(help-10993) by 西野
  */
class Tmf594Dao extends BaseAspitFoodDao
{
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
     * タイムレコーダー設定一覧画面取得
     *
     * @param array      $criteria
     * @param PagingItem $pagingData
     * @param array      $requestData
     * @return PagingItem
     * @throws AspitDatabaseException
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     * @throws \App\Common\Exception\AspitDatabaseUnexpectedException
     */
    public function selectSearchTimeRecorderPageData(array $criteria, PagingItem $pagingData, array $requestData): PagingItem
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
        $criteria['codeTo'] = ctype_digit($criteria['codeTo']) || $requestData['type'] === '4' ? (int)$criteria['codeTo'] : 9999;

        $sql = '';
        $sql .= ' SELECT *  ';
        $sql .= ' FROM ( ';
        //企業設定

        if ($requestData['type'] !== '3') {
            //店舗絞込では使用しない
            $sql .= ' SELECT ';
            $sql .= '  M_企業.[企業CD] ';
            $sql .= '   , 0 AS [店舗CD] ';
            $sql .= '   , \'企業基本設定\' AS 設定名称 ';
            $sql .= ' , CASE WHEN ISNULL(CONVERT(VARCHAR,M_ﾀｲﾑﾚｺｰﾀﾞｰ.[従業員表示区分]), \'\') = \'\' THEN  \'入力\' ';
            $sql .= '         WHEN M_ﾀｲﾑﾚｺｰﾀﾞｰ.[従業員表示区分] = 0 THEN \'入力\' ';
            $sql .= '         ELSE \'一覧\' ';
            $sql .= '   END AS 従業員表示区分 ';
            $sql .= ' , CASE WHEN ISNULL(CONVERT(VARCHAR,M_ﾀｲﾑﾚｺｰﾀﾞｰ.[個人認証方式ﾌﾗｸﾞ]), \'\') = \'\' THEN  \'なし\' ';
            $sql .= '         WHEN M_ﾀｲﾑﾚｺｰﾀﾞｰ.[個人認証方式ﾌﾗｸﾞ] = 0 THEN \'なし\' ';
            $sql .= '         WHEN M_ﾀｲﾑﾚｺｰﾀﾞｰ.[個人認証方式ﾌﾗｸﾞ] = 1 THEN \'パスワード\' ';
            $sql .= '         WHEN M_ﾀｲﾑﾚｺｰﾀﾞｰ.[個人認証方式ﾌﾗｸﾞ] = 2 THEN \'静紋\' ';
            $sql .= '         WHEN M_ﾀｲﾑﾚｺｰﾀﾞｰ.[個人認証方式ﾌﾗｸﾞ] = 3 THEN \'静紋（常時）\' ';
            $sql .= '         WHEN M_ﾀｲﾑﾚｺｰﾀﾞｰ.[個人認証方式ﾌﾗｸﾞ] = 4 THEN \'顔認証\' ';
            $sql .= '         ELSE \'顔認証（常時）\' ';
            $sql .= '   END AS 個人認証方式ﾌﾗｸﾞ ';
            $sql .= ' , CASE WHEN M_ﾀｲﾑﾚｺｰﾀﾞｰ.[入店ﾎﾞﾀﾝ名称] IS NULL THEN \'入店：\' ';
            $sql .= '         WHEN M_ﾀｲﾑﾚｺｰﾀﾞｰ.[入店ﾎﾞﾀﾝ名称] = \'\' THEN \'入店：\' ';
            $sql .= '         ELSE \'入店：\' + M_ﾀｲﾑﾚｺｰﾀﾞｰ.[入店ﾎﾞﾀﾝ名称] + \'／\' ';
            $sql .= '   END AS 入店ﾎﾞﾀﾝ名称 ';
            $sql .= ' , CASE WHEN M_ﾀｲﾑﾚｺｰﾀﾞｰ.[退店ﾎﾞﾀﾝ名称] IS NULL THEN \'退店：\' ';
            $sql .= '         WHEN M_ﾀｲﾑﾚｺｰﾀﾞｰ.[退店ﾎﾞﾀﾝ名称] = \'\' THEN \'退店：\' ';
            $sql .= '         ELSE \'退店：\' + M_ﾀｲﾑﾚｺｰﾀﾞｰ.[退店ﾎﾞﾀﾝ名称] + \'／\' ';
            $sql .= '   END AS 退店ﾎﾞﾀﾝ名称 ';
            $sql .= ' , CASE WHEN ISNULL(CONVERT(VARCHAR,M_ﾀｲﾑﾚｺｰﾀﾞｰ.[入店ﾎﾞﾀﾝ表示区分]), \'\') = \'\' THEN \'表示\' ';
            $sql .= '         WHEN M_ﾀｲﾑﾚｺｰﾀﾞｰ.[入店ﾎﾞﾀﾝ表示区分] = 0 THEN \'非表示\' ';
            $sql .= '         ELSE \'表示\' ';
            $sql .= '   END AS 入店ﾎﾞﾀﾝ表示区分 ';
            $sql .= ' , CASE WHEN ISNULL(CONVERT(VARCHAR,M_ﾀｲﾑﾚｺｰﾀﾞｰ.[退店ﾎﾞﾀﾝ表示区分]), \'\') = \'\' THEN  \'表示\' ';
            $sql .= '         WHEN M_ﾀｲﾑﾚｺｰﾀﾞｰ.[退店ﾎﾞﾀﾝ表示区分] = 0 THEN \'非表示\' ';
            $sql .= '         ELSE \'表示\' ';
            $sql .= '   END AS 退店ﾎﾞﾀﾝ表示区分 ';
            $sql .= ' , CASE WHEN ISNULL(CONVERT(VARCHAR,M_ﾀｲﾑﾚｺｰﾀﾞｰ.[ｶｳﾝﾄ1表示区分]), \'\') = \'\' THEN \'表示\' ';
            $sql .= '         WHEN M_ﾀｲﾑﾚｺｰﾀﾞｰ.[ｶｳﾝﾄ1表示区分] = 0 THEN \'非表示\' ';
            $sql .= '         ELSE \'表示\' ';
            $sql .= '   END AS ｶｳﾝﾄ1表示区分 ';
            $sql .= ' , CASE WHEN ISNULL(CONVERT(VARCHAR,M_ﾀｲﾑﾚｺｰﾀﾞｰ.[ｶｳﾝﾄ2表示区分]), \'\') = \'\' THEN \'表示\' ';
            $sql .= '         WHEN M_ﾀｲﾑﾚｺｰﾀﾞｰ.[ｶｳﾝﾄ2表示区分] = 0 THEN \'非表示\' ';
            $sql .= '         ELSE \'表示\' ';
            $sql .= '   END AS ｶｳﾝﾄ2表示区分 ';
            $sql .= ' , CASE WHEN ISNULL(CONVERT(VARCHAR,M_ﾀｲﾑﾚｺｰﾀﾞｰ.[ｶｳﾝﾄ3表示区分]), \'\') = \'\' THEN \'表示\' ';
            $sql .= '         WHEN M_ﾀｲﾑﾚｺｰﾀﾞｰ.[ｶｳﾝﾄ3表示区分] = 0 THEN \'非表示\' ';
            $sql .= '         ELSE \'表示\' ';
            $sql .= '   END AS ｶｳﾝﾄ3表示区分 ';
            $sql .= ' , CASE WHEN ISNULL(CONVERT(VARCHAR,M_ﾀｲﾑﾚｺｰﾀﾞｰ.[利用ﾓｰﾄﾞ区分]), \'\') = \'\' THEN \'通常モード\' ';
            $sql .= '         WHEN M_ﾀｲﾑﾚｺｰﾀﾞｰ.[利用ﾓｰﾄﾞ区分] = 1 THEN \'通常モード\' ';
            $sql .= '         WHEN M_ﾀｲﾑﾚｺｰﾀﾞｰ.[利用ﾓｰﾄﾞ区分] = 2 THEN \'簡易ﾓｰﾄﾞ（確定ボタンあり）\' ';
            $sql .= '         ELSE \'簡易ﾓｰﾄﾞ（確定ボタンなし）\' ';
            $sql .= '   END AS タイムレコーダーパターン ';
            $sql .= ' , CASE WHEN ISNULL(CONVERT(VARCHAR,M_ﾀｲﾑﾚｺｰﾀﾞｰ.[部署移動区分]), \'\') = \'\' THEN \'使用しない\' ';
            $sql .= '         WHEN M_ﾀｲﾑﾚｺｰﾀﾞｰ.[部署移動区分] = 1 THEN \'使用しない\' ';
            $sql .= '         WHEN M_ﾀｲﾑﾚｺｰﾀﾞｰ.[部署移動区分] = 2 THEN \'使用する（必須）\' ';
            $sql .= '         ELSE \'使用する（任意）\' ';
            $sql .= '   END AS 部署移動区分 ';
            $sql .= ' , CASE WHEN ISNULL(CONVERT(VARCHAR,M_ﾀｲﾑﾚｺｰﾀﾞｰ.[勤怠一覧出力区分]), \'\') = \'\' THEN \'使用しない\' ';
            $sql .= '         WHEN M_ﾀｲﾑﾚｺｰﾀﾞｰ.[勤怠一覧出力区分] = 1 THEN \'使用しない\' ';
            $sql .= '         ELSE \'使用する\' ';
            $sql .= '   END AS 勤怠一覧出力区分 ';
            $sql .= ' , CASE WHEN ISNULL(CONVERT(VARCHAR,M_ﾀｲﾑﾚｺｰﾀﾞｰ.[勤怠申請区分]), \'\') = \'\' THEN \'使用しない\' ';
            $sql .= '         WHEN M_ﾀｲﾑﾚｺｰﾀﾞｰ.[勤怠申請区分] = 1 THEN \'使用しない\' ';
            $sql .= '         ELSE \'使用する\' ';
            $sql .= '   END AS 勤怠申請区分 ';
            $sql .= ' , 0 AS 静紋ﾊﾟｽﾜｰﾄﾞ存在ﾌﾗｸﾞ ';
            $sql .= ' , \'\' AS 静紋ﾊﾟｽﾜｰﾄﾞ ';

            $sql .= ' , 4 AS 企業業態店舗区分 '; //企業設定
            $sql .= ' FROM M_企業 WITH(NOLOCK) ';
            $sql .= ' LEFT JOIN B_勤怠実績締F AS B_勤怠実績締F WITH(NOLOCK) ';
            $sql .= ' ON B_勤怠実績締F.企業CD = M_企業.企業CD ';
            $sql .= ' AND B_勤怠実績締F.店舗CD = 0 ';
            $sql .= ' LEFT JOIN M_ﾀｲﾑﾚｺｰﾀﾞｰ  WITH(NOLOCK) ';
            $sql .= ' ON M_ﾀｲﾑﾚｺｰﾀﾞｰ.企業CD = M_企業.企業CD ';
            $sql .= ' AND M_ﾀｲﾑﾚｺｰﾀﾞｰ.店舗CD = 0 ';
            $sql .= ' WHERE M_企業.企業CD = :tenpoSearchKigyoCode4 ';

            $sql .= ' UNION ';
        }

        //SQL構築
        $sql .= <<<SQL
SELECT
 [M_店舗].[企業CD]
,[M_店舗].[店舗CD]
,[M_店舗].[店舗名称] AS 設定名称
, CASE WHEN ISNULL(CONVERT(VARCHAR,M_ﾀｲﾑﾚｺｰﾀﾞｰ.[従業員表示区分]), '') = '' THEN  ''
        WHEN M_ﾀｲﾑﾚｺｰﾀﾞｰ.[従業員表示区分] = 0 THEN '入力'
        ELSE '一覧'
  END AS 従業員表示区分
, CASE WHEN ISNULL(CONVERT(VARCHAR,M_ﾀｲﾑﾚｺｰﾀﾞｰ.[個人認証方式ﾌﾗｸﾞ]), '') = '' THEN  ''
        WHEN M_ﾀｲﾑﾚｺｰﾀﾞｰ.[個人認証方式ﾌﾗｸﾞ] = 0 THEN 'なし'
        WHEN M_ﾀｲﾑﾚｺｰﾀﾞｰ.[個人認証方式ﾌﾗｸﾞ] = 1 THEN 'パスワード'
        WHEN M_ﾀｲﾑﾚｺｰﾀﾞｰ.[個人認証方式ﾌﾗｸﾞ] = 2 THEN '静紋'
        WHEN M_ﾀｲﾑﾚｺｰﾀﾞｰ.[個人認証方式ﾌﾗｸﾞ] = 3 THEN '静紋（常時）'
        WHEN M_ﾀｲﾑﾚｺｰﾀﾞｰ.[個人認証方式ﾌﾗｸﾞ] = 4 THEN '顔認証'
        ELSE '顔認証（常時）'
  END AS 個人認証方式ﾌﾗｸﾞ
, CASE WHEN M_ﾀｲﾑﾚｺｰﾀﾞｰ.[入店ﾎﾞﾀﾝ名称] IS NULL THEN ''
        WHEN M_ﾀｲﾑﾚｺｰﾀﾞｰ.[入店ﾎﾞﾀﾝ名称] = '' THEN '入店：'
        ELSE '入店：' + M_ﾀｲﾑﾚｺｰﾀﾞｰ.[入店ﾎﾞﾀﾝ名称] + '／'
  END AS 入店ﾎﾞﾀﾝ名称
, CASE WHEN M_ﾀｲﾑﾚｺｰﾀﾞｰ.[退店ﾎﾞﾀﾝ名称] IS NULL THEN ''
        WHEN M_ﾀｲﾑﾚｺｰﾀﾞｰ.[退店ﾎﾞﾀﾝ名称] = '' THEN '退店：'
        ELSE '退店：' + M_ﾀｲﾑﾚｺｰﾀﾞｰ.[退店ﾎﾞﾀﾝ名称] + '／'
  END AS 退店ﾎﾞﾀﾝ名称
, CASE WHEN ISNULL(CONVERT(VARCHAR,M_ﾀｲﾑﾚｺｰﾀﾞｰ.[入店ﾎﾞﾀﾝ表示区分]), '') = '' THEN ''
        WHEN M_ﾀｲﾑﾚｺｰﾀﾞｰ.[入店ﾎﾞﾀﾝ表示区分] = 0 THEN '非表示'
        ELSE '表示'
  END AS 入店ﾎﾞﾀﾝ表示区分
, CASE WHEN ISNULL(CONVERT(VARCHAR,M_ﾀｲﾑﾚｺｰﾀﾞｰ.[退店ﾎﾞﾀﾝ表示区分]), '') = '' THEN  ''
        WHEN M_ﾀｲﾑﾚｺｰﾀﾞｰ.[退店ﾎﾞﾀﾝ表示区分] = 0 THEN '非表示'
        ELSE '表示'
  END AS 退店ﾎﾞﾀﾝ表示区分
, CASE WHEN ISNULL(CONVERT(VARCHAR,M_ﾀｲﾑﾚｺｰﾀﾞｰ.[ｶｳﾝﾄ1表示区分]), '') = '' THEN ''
        WHEN M_ﾀｲﾑﾚｺｰﾀﾞｰ.[ｶｳﾝﾄ1表示区分] = 0 THEN '非表示'
        ELSE '表示'
  END AS ｶｳﾝﾄ1表示区分
, CASE WHEN ISNULL(CONVERT(VARCHAR,M_ﾀｲﾑﾚｺｰﾀﾞｰ.[ｶｳﾝﾄ2表示区分]), '') = '' THEN ''
        WHEN M_ﾀｲﾑﾚｺｰﾀﾞｰ.[ｶｳﾝﾄ2表示区分] = 0 THEN '非表示'
        ELSE '表示'
  END AS ｶｳﾝﾄ2表示区分
, CASE WHEN ISNULL(CONVERT(VARCHAR,M_ﾀｲﾑﾚｺｰﾀﾞｰ.[ｶｳﾝﾄ3表示区分]), '') = '' THEN ''
        WHEN M_ﾀｲﾑﾚｺｰﾀﾞｰ.[ｶｳﾝﾄ3表示区分] = 0 THEN '非表示'
        ELSE '表示'
  END AS ｶｳﾝﾄ3表示区分
, CASE WHEN ISNULL(CONVERT(VARCHAR,M_ﾀｲﾑﾚｺｰﾀﾞｰ.[利用ﾓｰﾄﾞ区分]), '') = '' THEN ''
        WHEN M_ﾀｲﾑﾚｺｰﾀﾞｰ.[利用ﾓｰﾄﾞ区分] = 1 THEN '通常モード'
        WHEN M_ﾀｲﾑﾚｺｰﾀﾞｰ.[利用ﾓｰﾄﾞ区分] = 2 THEN '簡易ﾓｰﾄﾞ（確定ボタンあり）'
        ELSE '簡易ﾓｰﾄﾞ（確定ボタンなし）'
  END AS タイムレコーダーパターン
, CASE WHEN ISNULL(CONVERT(VARCHAR,M_ﾀｲﾑﾚｺｰﾀﾞｰ.[部署移動区分]), '') = '' THEN ''
        WHEN M_ﾀｲﾑﾚｺｰﾀﾞｰ.[部署移動区分] = 1 THEN '使用しない'
        WHEN M_ﾀｲﾑﾚｺｰﾀﾞｰ.[部署移動区分] = 2 THEN '使用する（必須）'
        ELSE '使用する（任意）'
  END AS 部署移動区分
, CASE WHEN ISNULL(CONVERT(VARCHAR,M_ﾀｲﾑﾚｺｰﾀﾞｰ.[勤怠一覧出力区分]), '') = '' THEN ''
        WHEN M_ﾀｲﾑﾚｺｰﾀﾞｰ.[勤怠一覧出力区分] = 1 THEN '使用しない'
        ELSE '使用する'
  END AS 勤怠一覧出力区分
, CASE WHEN ISNULL(CONVERT(VARCHAR,M_ﾀｲﾑﾚｺｰﾀﾞｰ.[勤怠申請区分]), '') = '' THEN ''
        WHEN M_ﾀｲﾑﾚｺｰﾀﾞｰ.[勤怠申請区分] = 1 THEN '使用しない'
        ELSE '使用する'
  END AS 勤怠申請区分
, CASE WHEN ISNULL(M_静紋ﾊﾟｽﾜｰﾄﾞ.[企業CD], 0) = 0 THEN 0
        ELSE 1
  END AS 静紋ﾊﾟｽﾜｰﾄﾞ存在ﾌﾗｸﾞ
, CASE WHEN ISNULL(M_静紋ﾊﾟｽﾜｰﾄﾞ.[ﾊﾟｽﾜｰﾄﾞ], '') = '' THEN ''
        ELSE M_静紋ﾊﾟｽﾜｰﾄﾞ.[ﾊﾟｽﾜｰﾄﾞ]
  END AS 静紋ﾊﾟｽﾜｰﾄﾞ
, 3 AS 企業業態店舗区分
 FROM [M_店舗] WITH(NOLOCK)
 INNER JOIN
 (SELECT 0 AS 企業CD, 0 AS 店舗CD, 0 AS 店舗区分, '' AS 店舗名称, 0 AS ソート用企業) AS 抽出店舗
 ON 抽出店舗.[企業CD] = [M_店舗].[企業CD]
 AND 抽出店舗.[店舗CD] = [M_店舗].[店舗CD]
 LEFT JOIN M_静紋ﾊﾟｽﾜｰﾄﾞ WITH(NOLOCK)
 ON M_静紋ﾊﾟｽﾜｰﾄﾞ.企業CD = M_店舗.企業CD
 AND M_静紋ﾊﾟｽﾜｰﾄﾞ.店舗CD = M_店舗.店舗CD
LEFT JOIN M_ﾀｲﾑﾚｺｰﾀﾞｰ WITH(NOLOCK)
ON M_ﾀｲﾑﾚｺｰﾀﾞｰ.企業CD = M_店舗.企業CD
AND M_ﾀｲﾑﾚｺｰﾀﾞｰ.店舗CD = M_店舗.店舗CD
 WHERE [M_店舗].[店舗CD] BETWEEN :tenpoSearchCodeFrom3 AND :tenpoSearchCodeTo3
 AND [M_店舗].[企業CD] = :tenpoSearchKigyoCode3

SQL;
        $sql .= ' ) AS 全検索設定 ';
        $sql .= ' WHERE 1 = 1 ';

        $sql .= ' ORDER BY 全検索設定.[企業CD]';
        $sql .= ',全検索設定.[店舗CD]';

        //抽出店舗　置換処理
        $search = '(SELECT 0 AS 企業CD, 0 AS 店舗CD, 0 AS 店舗区分, \'\' AS 店舗名称, 0 AS ソート用企業) AS 抽出店舗';
        $replace = '(' . $this->getSelectedTenpoSubQuery_kigyo($criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix3') . ') AS 抽出店舗';
        $sql = str_replace($search, $replace, $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);

        $stmt->bindIntValue('tenpoSearchCodeFrom3', $criteria['codeFrom']); //店舗
        $stmt->bindIntValue('tenpoSearchCodeTo3', $criteria['codeTo']); //店舗

        if ($criteria['kigyoCode'] !== 0) {
            if ($requestData['type'] !== '3') {
                $stmt->bindIntValue('tenpoSearchKigyoCode4', $criteria['kigyoCode']); //企業
            }
            $stmt->bindIntValue('tenpoSearchKigyoCode3', $criteria['kigyoCode']); //店舗
        }

        $this->bindSelectedTenpoValue($stmt, $criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix3');

        //複数項目取得
        return $stmt->selectPageData($pagingData);
    }

    /**
     * [M_ﾀｲﾑﾚｺｰﾀﾞｰ]取得
     *
     * @param string $tenpoCode 店舗CD
     * @return array
     * @throws AspitDatabaseException
     */
    public function selectTimeRecorderInputControl(string $tenpoCode)
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  M_企業.[企業CD]
, ISNULL(M_店舗.[店舗CD], 0) AS 店舗CD
, ISNULL(M_店舗.[店舗名称], '企業基本設定') AS 設定対象
, ISNULL(M_ﾀｲﾑﾚｺｰﾀﾞｰ.[企業CD], 1) AS 新規登録フラグ
, ISNULL(M_ﾀｲﾑﾚｺｰﾀﾞｰ.[従業員表示区分], 0) AS 従業員表示区分
, ISNULL(M_ﾀｲﾑﾚｺｰﾀﾞｰ.[個人認証方式ﾌﾗｸﾞ], 0) AS 個人認証方式ﾌﾗｸﾞ
, ISNULL(M_ﾀｲﾑﾚｺｰﾀﾞｰ.[入店ﾎﾞﾀﾝ名称], '') AS 入店ﾎﾞﾀﾝ名称
, ISNULL(M_ﾀｲﾑﾚｺｰﾀﾞｰ.[退店ﾎﾞﾀﾝ名称], '') AS 退店ﾎﾞﾀﾝ名称
, ISNULL(M_ﾀｲﾑﾚｺｰﾀﾞｰ.[入店ﾎﾞﾀﾝ表示区分], 1) AS 入店ﾎﾞﾀﾝ表示区分
, ISNULL(M_ﾀｲﾑﾚｺｰﾀﾞｰ.[退店ﾎﾞﾀﾝ表示区分], 1) AS 退店ﾎﾞﾀﾝ表示区分
, ISNULL(M_ﾀｲﾑﾚｺｰﾀﾞｰ.[ｶｳﾝﾄ1表示区分], 1) AS ｶｳﾝﾄ1表示区分
, ISNULL(M_ﾀｲﾑﾚｺｰﾀﾞｰ.[ｶｳﾝﾄ2表示区分], 1) AS ｶｳﾝﾄ2表示区分
, ISNULL(M_ﾀｲﾑﾚｺｰﾀﾞｰ.[ｶｳﾝﾄ3表示区分], 1) AS ｶｳﾝﾄ3表示区分
, ISNULL(M_ﾀｲﾑﾚｺｰﾀﾞｰ.[利用ﾓｰﾄﾞ区分], 1) AS タイムレコーダーパターン
, ISNULL(M_ﾀｲﾑﾚｺｰﾀﾞｰ.[部署移動区分], 1) AS 部署移動区分
, ISNULL(M_ﾀｲﾑﾚｺｰﾀﾞｰ.[勤怠一覧出力区分], 1) AS 勤怠一覧出力区分
, ISNULL(M_ﾀｲﾑﾚｺｰﾀﾞｰ.[勤怠申請区分], 1) AS 勤怠申請区分
, ISNULL(MNT_AIZE_API管理.[最大パターン登録数], 1) AS 最大パターン登録数
FROM [M_企業] WITH(NOLOCK)
LEFT JOIN M_店舗 WITH(NOLOCK)
ON M_店舗.企業CD = M_企業.企業CD
AND M_店舗.店舗CD = :tenpoCode
LEFT JOIN M_ﾀｲﾑﾚｺｰﾀﾞｰ  WITH(NOLOCK)
ON M_ﾀｲﾑﾚｺｰﾀﾞｰ.企業CD = M_企業.企業CD
AND M_ﾀｲﾑﾚｺｰﾀﾞｰ.店舗CD = ISNULL(M_店舗.店舗CD, 0)
LEFT JOIN MNT_AIZE_API管理  WITH(NOLOCK)
ON MNT_AIZE_API管理.企業CD = M_企業.企業CD
WHERE M_企業.企業CD = :kigyoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            Throw new AspitDatabaseException($this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '企業'));
        }
    }

    /**
     * [MNT_AIZE_API管理]存在チェック
     *
     * @return bool 存在する場合、true
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectExistMntAizeApiKanri(): bool
    {
        //SQL構築

        $sql = <<<SQL
SELECT *
FROM MNT_AIZE_API管理 WITH(NOLOCK)
WHERE 企業CD = :kigyoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * [M_マスタ顔画像]登録数取得
     *
     * @return int マックス値
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectPatternCount(): int
    {
        //SQL構築

        $sql = <<<SQL
  SELECT ISNULL(MAX(count),0)
    FROM (  SELECT COUNT(*) AS count
              FROM M_マスタ顔画像 WITH(NOLOCK)
             WHERE 企業CD = :kigyoCode
          GROUP BY 企業CD,社員CD
         )maxCount
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        //存在チェック
        return $stmt->selectCaluculateFirst();
    }

    /**
     * [M_ﾀｲﾑﾚｺｰﾀﾞｰ]削除処理
     *
     * @param array $dataList 更新値
     * @return int 削除数
     * @throws AspitDatabaseException
     */
    public function deleteTimeRecorderInputControl(array $dataList): int
    {
        $sql = <<<SQL
DELETE FROM [dbo].M_ﾀｲﾑﾚｺｰﾀﾞｰ
WHERE [dbo].M_ﾀｲﾑﾚｺｰﾀﾞｰ.企業CD = :kigyoCode
  AND [dbo].M_ﾀｲﾑﾚｺｰﾀﾞｰ.店舗CD = :tenpoCode
SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $dataList['tenpoCode']);
        //SQL実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    /**
     * [M_ﾀｲﾑﾚｺｰﾀﾞｰ]登録処理
     *
     * @param array  $dataList       登録用データ
     * @return int 登録数
     * @throws AspitDatabaseException
     */
    public function insertTimeRecorderInputControl(array $dataList): int
    {
        $sql = <<<SQL
INSERT INTO [M_ﾀｲﾑﾚｺｰﾀﾞｰ] (
  企業CD
  , [店舗CD]
  , [従業員表示区分]
  , [個人認証方式ﾌﾗｸﾞ]
  , [入店ﾎﾞﾀﾝ名称]
  , [退店ﾎﾞﾀﾝ名称]
  , [入店ﾎﾞﾀﾝ表示区分]
  , [退店ﾎﾞﾀﾝ表示区分]
  , [ｶｳﾝﾄ1表示区分]
  , [ｶｳﾝﾄ2表示区分]
  , [ｶｳﾝﾄ3表示区分]
  , [利用ﾓｰﾄﾞ区分]
  , [部署移動区分]
  , [勤怠一覧出力区分]
  --, [勤怠申請区分]
  , [ﾕｰｻﾞID]
  , [更新日付]
)
VALUES (
  :kigyoCode
  , :tenpoCode
  , :employeeSelect
  , :ownerCertificationMethod
  , :buttonNameEntry
  , :buttonNameLeave
  , :buttonDisplayEntry
  , :buttonDisplayLeave
  , :countDisplay_1
  , :countDisplay_2
  , :countDisplay_3
  , :timeRecorderPattern
  , :bushoChangeKubun
  , :kintaiListOutputKubun
  --, :勤怠申請区分
  , :userId
  , :updateDatetime
)


SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDatetime', $dataList['updateDatetime']);
        $stmt->bindIntValue('tenpoCode', $dataList['tenpoCode']);

        $stmt->bindStrValue('employeeSelect', $dataList['employeeSelect']);
        $stmt->bindStrValue('ownerCertificationMethod', $dataList['ownerCertificationMethod']);
        $stmt->bindStrValue('buttonNameEntry', $dataList['buttonNameEntry']);
        $stmt->bindStrValue('buttonNameLeave', $dataList['buttonNameLeave']);
        $stmt->bindStrValue('buttonDisplayEntry', $dataList['buttonDisplayEntry']);
        $stmt->bindStrValue('buttonDisplayLeave', $dataList['buttonDisplayLeave']);
        $stmt->bindStrValue('countDisplay_1', $dataList['countDisplay_1']);
        $stmt->bindStrValue('countDisplay_2', $dataList['countDisplay_2']);
        $stmt->bindStrValue('countDisplay_3', $dataList['countDisplay_3']);
        $stmt->bindStrValue('timeRecorderPattern', $dataList['timeRecorderPattern']);
        $stmt->bindStrValue('bushoChangeKubun', $dataList['bushoChangeKubun']);
        $stmt->bindStrValue('kintaiListOutputKubun', $dataList['kintaiListOutputKubun']);

        //SQL実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    /**
     * [MNT_AIZE_API管理]更新処理
     *
     * @param array  $dataList      更新用データ
     * @return int 更新数
     * @throws AspitDatabaseException
     */
    public function updateMntAizeApiKanri(array $dataList): int
    {
        $sql = <<<SQL
UPDATE [MNT_AIZE_API管理]
   SET [最大パターン登録数] = :maxPatternCount
 WHERE [企業CD] = :kigyoCode

SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('maxPatternCount', $dataList['maxPatternCount']);

        //SQL実行
        return $stmt->executeSql();
    }

    /**
     * [M_マスタ顔画像]更新処理
     *
     * @throws AspitDatabaseException
     */
    public function updateKaoGazouMaster()
    {
        $sql = <<<SQL
UPDATE [M_マスタ顔画像]
   SET [パターンID] = '1'
 WHERE [企業CD] = :kigyoCode

SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());

        //SQL実行
        $stmt->executeSql();
    }

    /**
     * 静紋ﾊﾟｽﾜｰﾄﾞ削除処理
     *
     * @param array $dataList 更新値
     * @return int 削除数
     * @throws AspitDatabaseException
     */
    public function deleteStaticCrestPassWord(array $dataList): int
    {
        $sql = <<<SQL
DELETE FROM [dbo].M_静紋ﾊﾟｽﾜｰﾄﾞ
WHERE [dbo].M_静紋ﾊﾟｽﾜｰﾄﾞ.企業CD = :kigyoCode
  AND [dbo].M_静紋ﾊﾟｽﾜｰﾄﾞ.店舗CD = :tenpoCode
SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $dataList['tenpoCode']);
        //SQL実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    #region 検索レイヤ

    /**
     * 検索店舗取得
     *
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
        $sql .= ' LEFT JOIN M_ﾀｲﾑﾚｺｰﾀﾞｰ AS 対象設定 WITH(NOLOCK) ';
        $sql .= ' ON 対象設定.企業CD = M_企業.企業CD ';
        $sql .= ' AND 対象設定.店舗CD = 0 ';
        $sql .= ' WHERE M_企業.企業CD = :tenpoSearchKigyoCode4 ';

        $sql .= ' UNION ';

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

        if ($criteria['name'] !== '') {
            $stmt->bindStrValue('tenpoSearchNameLike3', $criteria['name']); //店舗
        }

        if ($criteria['kigyoCode'] !== 0) {
            $stmt->bindIntValue('tenpoSearchKigyoCode4', $criteria['kigyoCode']); //企業
            $stmt->bindIntValue('tenpoSearchKigyoCode3', $criteria['kigyoCode']); //店舗
        }

        $this->bindSelectedTenpoValue($stmt, $criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix3');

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
        $sql = ' SELECT CASE WHEN ISNULL(M_ﾀｲﾑﾚｺｰﾀﾞｰ.企業CD , 0) = 0 THEN 0 ELSE 1 END AS 設定フラグ ';
        $sql .= '       , M_ﾀｲﾑﾚｺｰﾀﾞｰ.企業CD ';
        $sql .= '       , M_ﾀｲﾑﾚｺｰﾀﾞｰ.店舗CD ';
        $sql .= ' FROM M_ﾀｲﾑﾚｺｰﾀﾞｰ WITH(NOLOCK) ';
        $sql .= '  GROUP BY ';
        $sql .= '   M_ﾀｲﾑﾚｺｰﾀﾞｰ . 企業CD ';
        $sql .= '   , M_ﾀｲﾑﾚｺｰﾀﾞｰ . 店舗CD ';

        return $sql;
    }

    #endregion

}
