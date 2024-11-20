<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Dao;

//インポート
use App\Common\Dao\AspitStatement;
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Enum\ConnectionNo;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\KigyoTenpoSelection;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\Food\Kintai\KintaiMaster;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;


/**
 * 「勤怠基本マスタ」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 * @version  Rev 20.6.30  No.167 【保守】勤怠一覧表で人件費が表示されない（月給）(help-5716) by 松尾
 * @version  Rev 21.8.12  No.230 シフト管理表示用社員CD使用可能対応（s-1101） by 倉元
 * @version  Rev 21.9.29  No.243 勤怠シフトアプリ by 川上
 * @version  Rev 22.2.2   No.332 勤怠基本マスタ画面で更新時にエラー（help-7474） by 松尾
 * @version  Rev 23.10.23 V2A9-512 時間外計算機能の機能向上（s-1216） by 松本
 * @version  Rev 24.1.26  V2A9-276 有休管理新機能の追加（s-1106） by 松本
 * @version  Rev 24.6.19  V2A9-1023 有休管理新機能の追加（2次）（s-1106） by 松本
 * @version  Rev 24.11.20 V2A9-1157 勤怠シフトアプリの申請機能強化_フェーズ１（s-1176） by 吉村
 */
class Tmf590Dao extends BaseAspitFoodDao
{
    private const RE_CALCULATE_KUBUN_PERSONAL_COST = '1'; //再計算対象 人件費
    private const RE_CALCULATE_KUBUN_TRAFFIC_COST  = '10'; //再計算対象 交通費

    private const SALARY_KUBUN_SALARY_OF_MONTH = '0'; //給与区分 月給
    private const SALARY_KUBUN_SALARY_OF_DAY   = '1'; //給与区分 日給
    private const SALARY_KUBUN_SALARY_OF_HOUR  = '2'; //給与区分 時給

    private const RECORD_TYPE_GYOTAI = '1';
    private const RECORD_TYPE_TENPO  = '3';

    /** 日付切替。 */
    private const TENPO_SETTING_DATE_CHANGE_SETTING = '1';
    /** 日付切替。 */
    private const TENPO_SETTING_KINTAI_DATA_RETOUCH = '2';
    /** 単価時間帯名称。 */
    private const TENPO_SETTING_TANKA_TIME_RANGE_NAME = '3';
    /** カウント名称。 */
    private const TENPO_SETTING_COUNT_NAME = '4';
    /** 人件費表示。 */
    private const TENPO_SETTING_PERSONAL_COST_DISPLAY = '5';
    /** 交通費上限。 */
    private const TENPO_SETTING_TRAFFIC_COST_LIMIT = '6';
    /** 休憩打刻支援。 */
    private const TENPO_SETTING_REST_DAKOKU_SUPPORT = '7';
    /** シフト時間。 */
    private const TENPO_SETTING_SHIFT_TIME = '8';
    /** シフト申請設定。 */
    private const TENPO_SETTING_SHIFT_APPLY_SETTING = '9';

    /** 店舗別登録削除モード*/
    /** 1:登録更新 */
    private const TENPO_SETTING_INSERT = '1';

    /**
     * コンストラクタ。
     *
     * @param AspitItem $info Aspit基盤情報。
     */
    public function __construct(AspitItem $info)
    {
        parent::__construct($info, ConnectionNo::KINTAI);
    }

#region 初期表示処理

    /**
     * 勤怠基本マスタ「基本情報」取得処理
     *
     * @return array
     * @throws AspitDatabaseException
     */
    public function selectKintaiMasterBaseInformation(): array
    {
        //SQL構築
        //画面上での項目並びに準拠
        $sql = <<<SQL
SELECT
  CASE WHEN ISNULL(M_勤怠基本.企業CD,0) = 0 THEN 1 ELSE 0 END AS 勤怠基本初期登録ﾌﾗｸﾞ --初期登録か判断(店舗設定などが可能か判断する)
  --***********************************
  --             基本情報
  --***********************************
, ISNULL(M_勤怠基本.締日,99) AS 締日
, ISNULL(M_勤怠基本.月度ﾌﾗｸﾞ,0) AS 月度ﾌﾗｸﾞ
, ISNULL(M_勤怠基本.締日PA,99) AS 締日PA
, ISNULL(M_勤怠基本.月度ﾌﾗｸﾞPA,0) AS 月度ﾌﾗｸﾞPA
, ISNULL(M_勤怠基本.人件費累計開始日,1) AS 人件費累計開始日
, ISNULL(M_勤怠基本.人件費累計開始日PA ,1) AS 人件費累計開始日PA
, ISNULL(M_勤怠基本.日付切替時刻,'00:00') AS 日付切替時刻
, ISNULL(M_勤怠基本.日付切替区分,0) AS 日付切替区分
, ISNULL(M_勤怠基本.部署管理単位 ,0) AS 部署管理単位
, ISNULL(M_勤怠基本.本部承認区分,0) AS 従業員登録確認機能
, ISNULL(M_勤怠基本.入社前猶予期間,7) AS 入社前猶予期間
, ISNULL(M_勤怠基本.退社後猶予期間,7) AS 退社後猶予期間
, ISNULL(M_勤怠基本.WEB修正区分,0) AS WEB修正区分
, ISNULL(M_勤怠基本.勤怠実績修正区分,0) AS 勤怠修正区分 --[M_企業修正]にも更新する
, ISNULL(M_企業修正.勤怠確認区分,0) AS 勤怠確認区分
, ISNULL(M_勤怠基本.勤怠確認ｴﾗｰﾌﾗｸﾞ,0) AS 勤怠確認ｴﾗｰﾌﾗｸﾞ
, ISNULL(M_勤怠基本.出勤時間,1) AS 出勤時間まるめ分
, ISNULL(M_勤怠基本.退勤時間,1) AS 退勤時間まるめ分
, ISNULL(M_勤怠基本.休憩時間,1) AS 休憩時間まるめ分
, ISNULL(M_勤怠基本.休憩時間まるめ区分,0) AS 休憩時間まるめ区分
, ISNULL(M_勤怠基本.時間表示方法 ,1) AS 時間表示方法
, ISNULL(M_勤怠基本.応援時間まるめ適用区分 ,1) AS 応援時端数処理
, ISNULL(M_勤怠基本.有休管理設定ﾌﾗｸﾞ ,0) AS 年次有給休暇管理
, ISNULL(M_勤怠基本.有休取得目標警告月数,3) AS 有休取得状況検索条件
, ISNULL(M_勤怠基本.単価時間帯使用数 ,4) AS 単価時間帯使用数
, ISNULL(M_勤怠基本.単価時間帯1名称 ,'') AS 単価時間帯1名称
, ISNULL(M_勤怠基本.単価時間帯2名称 ,'') AS 単価時間帯2名称
, ISNULL(M_勤怠基本.単価時間帯3名称 ,'') AS 単価時間帯3名称
, ISNULL(M_勤怠基本.単価時間帯4名称 ,'') AS 単価時間帯4名称
, ISNULL(M_勤怠基本.カウント使用数 ,3) AS カウント使用数
, ISNULL(M_勤怠基本.ｶｳﾝﾄ1名称,'') AS ｶｳﾝﾄ1名称
, ISNULL(M_勤怠基本.ｶｳﾝﾄ2名称,'') AS ｶｳﾝﾄ2名称
, ISNULL(M_勤怠基本.ｶｳﾝﾄ3名称,'') AS ｶｳﾝﾄ3名称
, ISNULL(M_勤怠基本.ｶｳﾝﾄ4名称,'') AS ｶｳﾝﾄ4名称
, ISNULL(M_勤怠基本.ｶｳﾝﾄ5名称,'') AS ｶｳﾝﾄ5名称
, ISNULL(M_勤怠基本.ｶｳﾝﾄ1単価,0) * CASE WHEN ISNULL(M_勤怠基本.ｶｳﾝﾄ1計上区分,0) = 0 THEN 1 ELSE -1 END AS ｶｳﾝﾄ1単価 --[M_勤怠基本ｶｳﾝﾄ単価設定]にも更新する
, ISNULL(M_勤怠基本.ｶｳﾝﾄ2単価,0) * CASE WHEN ISNULL(M_勤怠基本.ｶｳﾝﾄ2計上区分,0) = 0 THEN 1 ELSE -1 END AS ｶｳﾝﾄ2単価 --[M_勤怠基本ｶｳﾝﾄ単価設定]にも更新する
, ISNULL(M_勤怠基本.ｶｳﾝﾄ3単価,0) * CASE WHEN ISNULL(M_勤怠基本.ｶｳﾝﾄ3計上区分,0) = 0 THEN 1 ELSE -1 END AS ｶｳﾝﾄ3単価 --[M_勤怠基本ｶｳﾝﾄ単価設定]にも更新する
, ISNULL(M_勤怠基本.ｶｳﾝﾄ4単価,0) * CASE WHEN ISNULL(M_勤怠基本.ｶｳﾝﾄ4計上区分,0) = 0 THEN 1 ELSE -1 END AS ｶｳﾝﾄ4単価
, ISNULL(M_勤怠基本.ｶｳﾝﾄ5単価,0) * CASE WHEN ISNULL(M_勤怠基本.ｶｳﾝﾄ5計上区分,0) = 0 THEN 1 ELSE -1 END AS ｶｳﾝﾄ5単価
, ISNULL(M_勤怠基本.ｶｳﾝﾄ1計上区分,0) AS ｶｳﾝﾄ1計上区分 --[M_勤怠基本ｶｳﾝﾄ単価設定]にも更新する
, ISNULL(M_勤怠基本.ｶｳﾝﾄ2計上区分,0) AS ｶｳﾝﾄ2計上区分 --[M_勤怠基本ｶｳﾝﾄ単価設定]にも更新する
, ISNULL(M_勤怠基本.ｶｳﾝﾄ3計上区分,0) AS ｶｳﾝﾄ3計上区分 --[M_勤怠基本ｶｳﾝﾄ単価設定]にも更新する
, ISNULL(M_勤怠基本.ｶｳﾝﾄ4計上区分,0) AS ｶｳﾝﾄ4計上区分
, ISNULL(M_勤怠基本.ｶｳﾝﾄ5計上区分,0) AS ｶｳﾝﾄ5計上区分
, ISNULL(M_勤怠基本.勤怠実績警告使用ﾌﾗｸﾞ,0) AS 警告使用ﾌﾗｸﾞ --[M_環境設定_勤怠_基本設定]にも更新する
, ISNULL(M_勤怠基本.再計算区分,1) AS 再計算タイミング
, ISNULL(M_勤怠基本.再計算時刻,'06:30') AS 再計算時刻
, ISNULL(M_勤怠基本.遅刻早退計算区分,0) AS 遅刻早退計算区分
, ISNULL(M_勤怠基本.遅刻早退計算区分P,0) AS 遅刻早退計算区分P
, ISNULL(M_勤怠基本.遅刻早退計算区分A,0) AS 遅刻早退計算区分A
, ISNULL(M_勤怠基本.個人情報入力区分,1) AS 個人情報入力区分
, ISNULL(M_勤怠基本.法定内残業区分,1) AS 法定内残業区分

, ISNULL(M_企業修正.ＦＣ店舗設定,0) AS ＦＣ店舗設定

  --***********************************
  --           人件費・研修
  --***********************************
, ISNULL(M_勤怠基本.人件費適用区分,0) AS 人件費適用区分
, ISNULL(M_勤怠基本.人件費まるめ区分,0) AS 人件費まるめ区分
, ISNULL(M_勤怠基本.金額計算端数,0) AS 人件費端数
, ISNULL(M_勤怠基本.単価まるめ区分,3) AS 単価まるめ区分
, ISNULL(M_勤怠基本.時間外休出深夜計算順,1) AS 時間外休出深夜計算順
, ISNULL(M_勤怠基本.曜日計算順,2) AS 曜日計算順
, ISNULL(M_勤怠基本.応援計算順,3) AS 応援計算順
, ISNULL(M_勤怠基本.人件費表示時給者,1) AS 人件費表示時給者
, ISNULL(M_勤怠基本.人件費表示日給者,1) AS 人件費表示日給者
, ISNULL(M_勤怠基本.人件費表示月給者,1) AS 人件費表示月給者
, ISNULL(M_勤怠基本.月給計上,0) AS 月給計上
, ISNULL(M_勤怠基本.月給変動単価算出区分,1) AS 月給変動単価算出区分
, ISNULL(M_勤怠基本.時間外区分,1) AS 人件費計算対象時間外区分
, ISNULL(M_勤怠基本.週40時間超過ﾌﾗｸﾞ,0) AS 人件費計算対象週40時間超過ﾌﾗｸﾞ
, ISNULL(M_勤怠基本.休出加算ありﾌﾗｸﾞ,1) AS 週40時間計算対象休出加算ありﾌﾗｸﾞ
, ISNULL(M_勤怠基本.深夜時間ﾌﾗｸﾞ,0) AS 人件費計算対象深夜時間ﾌﾗｸﾞ
, ISNULL(M_勤怠基本.休日出勤ﾌﾗｸﾞ,0) AS 人件費計算対象休日出勤ﾌﾗｸﾞ
, ISNULL(M_勤怠基本.欠勤適用ﾌﾗｸﾞ,0) AS 人件費計算対象欠勤適用ﾌﾗｸﾞ
, ISNULL(M_勤怠基本.休暇適用ﾌﾗｸﾞ,0) AS 人件費計算対象休暇適用ﾌﾗｸﾞ
, ISNULL(M_勤怠基本.調整人件費使用数,0) AS 調整人件費使用数
, ISNULL(M_勤怠基本.調整人件費1名称,'') AS 調整人件費1名称
, ISNULL(M_勤怠基本.調整人件費2名称,'') AS 調整人件費2名称
, ISNULL(M_勤怠基本.調整人件費3名称,'') AS 調整人件費3名称
, ISNULL(M_勤怠基本.手当1名称,'') AS 手当1名称
, ISNULL(M_勤怠基本.手当2名称,'') AS 手当2名称
, ISNULL(M_勤怠基本.手当3名称,'') AS 手当3名称
, ISNULL(M_勤怠基本.手当4名称,'') AS 手当4名称
, ISNULL(M_勤怠基本.手当5名称,'') AS 手当5名称
, ISNULL(M_勤怠基本.控除1名称,'') AS 控除1名称
, ISNULL(M_勤怠基本.控除2名称,'') AS 控除2名称
, ISNULL(M_勤怠基本.控除3名称,'') AS 控除3名称
, ISNULL(M_勤怠基本.控除4名称,'') AS 控除4名称
, ISNULL(M_勤怠基本.控除5名称,'') AS 控除5名称
, ISNULL(M_勤怠基本.交通費計上,0) AS 交通費計上
, ISNULL(M_勤怠基本.企業交通費上限,0) AS 交通費上限 --[M_勤怠基本交通費]にも更新する
, ISNULL(M_勤怠基本.交通費加算区分 ,1) AS 交通費加算区分
, ISNULL(M_勤怠基本.交通費支払元 ,0) AS 交通費支払元
, CASE WHEN ISNULL(M_勤怠基本.ﾏｲｶｰ交通費単価切替日 ,'9999/99/99') = '9999/99/99' THEN '' ELSE M_勤怠基本.ﾏｲｶｰ交通費単価切替日 END  AS ﾏｲｶｰ交通費単価切替日
, ISNULL(M_勤怠基本.ﾘｯﾀｰ旧単価 ,0) AS ﾘｯﾀｰ旧単価
, ISNULL(M_勤怠基本.ﾘｯﾀｰ新単価 ,0) AS ﾘｯﾀｰ新単価
, ISNULL(M_勤怠基本.走行距離 ,0) AS 走行距離
, ISNULL(M_勤怠基本.社員研修期間区分,0) AS 社員研修期間区分
, ISNULL(M_勤怠基本.社員研修在籍期間月日区分,0) AS 社員研修在籍期間月日区分
, ISNULL(M_勤怠基本.社員研修期間,0) AS 社員研修期間
, ISNULL(M_勤怠基本.ﾊﾟｰﾄ研修期間区分,0) AS パート研修期間区分
, ISNULL(M_勤怠基本.ﾊﾟｰﾄ研修在籍期間月日区分,0) AS パート研修在籍期間月日区分
, ISNULL(M_勤怠基本.ﾊﾟｰﾄ研修期間,0) AS パート研修期間
, ISNULL(M_勤怠基本.ｱﾙﾊﾞｲﾄ研修期間区分,0) AS アルバイト研修期間区分
, ISNULL(M_勤怠基本.ｱﾙﾊﾞｲﾄ研修在籍期間月日区分,0) AS アルバイト研修在籍期間月日区分
, ISNULL(M_勤怠基本.ｱﾙﾊﾞｲﾄ研修期間,0) AS アルバイト研修期間
, ISNULL(M_勤怠基本.研修終了通知ﾌﾗｸﾞ,0) AS 研修終了通知ﾌﾗｸﾞ

  --***********************************
  --          タイムレコーダー
  --***********************************
, ISNULL(M_勤怠基本.打刻まるめ区分,1) AS 打刻まるめ区分
, ISNULL(M_勤怠基本.勤怠実績応援区分,1) AS 勤怠応援区分 --[企業修正]にも更新する
, ISNULL(M_勤怠基本.勤怠実績応援区分PA,1) AS 勤怠応援区分PA
, ISNULL(M_勤怠基本.休憩打刻区分,0) AS 休憩打刻支援区分
, ISNULL(M_勤怠基本.休憩設定時間1,'00') AS 休憩設定時間1
, ISNULL(M_勤怠基本.休憩設定時間2,'00') AS 休憩設定時間2
, ISNULL(M_勤怠基本.休憩ﾎﾞﾀﾝ表示区分,3) AS 休憩ﾎﾞﾀﾝ表示区分
, ISNULL(M_勤怠基本.退勤時間設定区分,0) AS 退勤時間設定区分

  --***********************************
  --             シフト
  --***********************************
, ISNULL(M_ｼﾌﾄ基本.出力時間区分,0) AS 出力時間区分
, ISNULL(M_ｼﾌﾄ基本.分析時間単位,0) AS 分析時間単位
, ISNULL(M_ｼﾌﾄ基本.開始時間,'00:00') AS シフト開始時間
, ISNULL(M_ｼﾌﾄ基本.終了時間,'00:00') AS シフト終了時間
, ISNULL(M_ｼﾌﾄ基本.必要人数区分,0) AS 必要人数区分
, ISNULL(M_ｼﾌﾄ基本.申請開始区分,0) AS 申請開始区分
, ISNULL(M_ｼﾌﾄ基本.申請期間区分,0) AS 申請期間区分
, ISNULL(M_ｼﾌﾄ基本.週初曜日,0) AS 週初曜日
, ISNULL(M_ｼﾌﾄｺﾝﾄﾛｰﾙ.ｼﾌﾄ申請締,0) AS ｼﾌﾄ申請締
, ISNULL(M_ｼﾌﾄｺﾝﾄﾛｰﾙ.ｼﾌﾄ申請締区分,0) AS ｼﾌﾄ申請締区分
, ISNULL(M_勤怠基本.ｼﾌﾄ反映ﾌﾗｸﾞ,0) AS ｼﾌﾄ反映ﾌﾗｸﾞ
, ISNULL(M_企業修正.合計ｼﾌﾄ人数表示区分,0) AS 合計ｼﾌﾄ人数表示区分
, ISNULL(M_ｼﾌﾄ基本.ｺﾒﾝﾄ入力方法,0) AS ｺﾒﾝﾄ入力方法
, ISNULL(M_ｼﾌﾄ基本.ﾒｰﾙﾊﾟｽﾜｰﾄﾞ,0) AS ﾒｰﾙﾊﾟｽﾜｰﾄﾞ

, ISNULL(M_勤怠基本.ｼﾌﾄ使用区分,0) AS シフト使用区分

  --***********************************
  --             アプリ
  --***********************************
, ISNULL(M_勤怠基本.勤怠シフトアプリ使用フラグ,0) AS 勤怠シフトアプリ使用フラグ
, ISNULL(M_勤怠基本.概算給与表示フラグ,0) AS 概算給与表示フラグ
, ISNULL(M_勤怠基本.勤怠申請使用フラグ,0) AS 勤怠申請使用フラグ
, ISNULL(M_勤怠基本.シフト申請使用フラグ,0) AS シフト申請使用フラグ
, ISNULL(M_勤怠基本.休暇申請使用フラグ,0) AS 休暇申請使用フラグ
, ISNULL(M_勤怠基本.通知送信前シフトデータ取扱区分,1) AS 通知送信前シフトデータ取扱区分
, ISNULL(M_勤怠基本.次回勤務日表示区分,1) AS 次回勤務日表示区分

 FROM M_企業 WITH(NOLOCK)
 LEFT JOIN M_勤怠基本 WITH(NOLOCK)
 ON M_勤怠基本.企業CD = M_企業.企業CD
 LEFT JOIN M_ｼﾌﾄ基本 WITH(NOLOCK)
 ON M_ｼﾌﾄ基本.企業CD = M_企業.企業CD
 LEFT JOIN M_企業修正 WITH(NOLOCK)
 ON M_企業修正.企業CD = M_企業.企業CD
 LEFT JOIN M_ｼﾌﾄｺﾝﾄﾛｰﾙ WITH(NOLOCK)
 ON M_ｼﾌﾄｺﾝﾄﾛｰﾙ.企業CD = M_企業.企業CD
 AND M_ｼﾌﾄｺﾝﾄﾛｰﾙ.店舗CD = 0
 WHERE M_企業.企業CD = :kigyoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());
        //複数項目取得
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseException('企業マスタ設定なし');
        }
    }

    /**
     * FC店舗設定表示フラグ取得処理。
     *
     * @return bool 存在する場合、true
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectExistFcSetting(): bool
    {
        //SQL構築

        $sql = <<<SQL
SELECT 店舗CD
FROM M_店舗 WITH(NOLOCK)
WHERE 企業CD <> :kigyoCode1
  AND FCｵｰﾅｰ企業CD = :kigyoCode2
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode1', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('kigyoCode2', $this->getAspitSession()->workComCode());
        //存在チェック
        return $stmt->selectExistData();
    }

#endregion

#region 登録更新処理

    #region [M_社員]

    /**
     * 社員マスタに「社員CD<>表示用社員CD」が存在する
     *
     * @return bool 存在する場合、true
     * @throws AspitDatabaseException
     */
    public function selectExistSyainMasterDifferentDisplayShainCode(): bool
    {
        //SQL構築
        $sql = <<<SQL
 SELECT TOP 1 社員CD
  FROM M_社員 WITH(NOLOCK)
 WHERE 企業CD = :kigyoCode
   AND 社員CD <> 表示用社員CD
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());
        //存在チェック
        return $stmt->selectExistData();
    }


    #endregion

    #region [M_勤怠基本]

    /**
     * [M_勤怠基本]更新処理
     *
     * @param array $dataList 更新用データ
     * @return int 更新数
     * @throws AspitDatabaseException
     */
    public function updateKintaiMaster(array $dataList): int
    {
        $sql = <<<SQL
UPDATE M_勤怠基本
SET
  ﾕｰｻﾞID = :userId
  , 更新日付 = :updateDatetime

  --***********************************
  --             基本情報
  --***********************************

  , 締日 = :shimeDayShain
  , 月度ﾌﾗｸﾞ = :getsudoFlag
  , 締日PA = :shimeDayPA
  , 月度ﾌﾗｸﾞPA = :getsudoFlagPA
  , 人件費累計開始日 = :personalCostTotalStartDayShain
  , 人件費累計開始日PA = :personalCostTotalStartDayPA
  , 日付切替時刻 = :dateChangeTime
  , 日付切替区分 = :dateChangeKubun
  , 部署管理単位 = :bushoControlUnit
  , 本部承認区分 = :employeeInsertCheckAction
  , 入社前猶予期間 = :enterCompanyWaitTerm
  , 退社後猶予期間 = :leaveCompanyWaitTerm
  , WEB修正区分 = :kintaiDataRetouchWeb
  , 勤怠実績修正区分 = :kintaiDataRetouchShainDisplay
  , 勤怠確認ｴﾗｰﾌﾗｸﾞ = :kintaiDataCheckUnit_Error
  , 出勤時間 = :hasuShoriWorkStart
  , 退勤時間 = :hasuShoriWorkEnd
  , 休憩時間 = :hasuShoriRestTime
  , 休憩時間まるめ区分 = :hasuShoriRestTimeKubun
  , 時間表示方法 = :timeDisplayMethod
  , 応援時間まるめ適用区分 = :ouenRoundKubun
  , 有休管理設定ﾌﾗｸﾞ = :gainfulControlSettingFlag
  , 有休取得目標警告月数 = :monthsForEmployeeFilter
  , 単価時間帯使用数 = :tankaTimeRangeUsingCount
  , 単価時間帯1名称 = :tankaTimeRangeName1
  , 単価時間帯2名称 = :tankaTimeRangeName2
  , 単価時間帯3名称 = :tankaTimeRangeName3
  , 単価時間帯4名称 = :tankaTimeRangeName4
  , カウント使用数 = :countUsingCount
  , ｶｳﾝﾄ1名称 = :countName1
  , ｶｳﾝﾄ2名称 = :countName2
  , ｶｳﾝﾄ3名称 = :countName3
  , ｶｳﾝﾄ4名称 = :countName4
  , ｶｳﾝﾄ5名称 = :countName5
  , ｶｳﾝﾄ1単価 = :countTanka1
  , ｶｳﾝﾄ2単価 = :countTanka2
  , ｶｳﾝﾄ3単価 = :countTanka3
  , ｶｳﾝﾄ4単価 = :countTanka4
  , ｶｳﾝﾄ5単価 = :countTanka5
  , ｶｳﾝﾄ1計上区分 = :countCalculateMethod1
  , ｶｳﾝﾄ2計上区分 = :countCalculateMethod2
  , ｶｳﾝﾄ3計上区分 = :countCalculateMethod3
  , ｶｳﾝﾄ4計上区分 = :countCalculateMethod4
  , ｶｳﾝﾄ5計上区分 = :countCalculateMethod5
  , 勤怠実績警告使用ﾌﾗｸﾞ = :warningSystem
  , 再計算区分 = :recalculateTimingKubun
  , 再計算時刻 = :recalculateTime
  , 遅刻早退計算区分 = :lateEarlyCalculateMethodShain
  , 遅刻早退計算区分P = :lateEarlyCalculateMethodPart
  , 遅刻早退計算区分A = :lateEarlyCalculateMethodArbeit
  , 個人情報入力区分 = :personalInformationInputKubun
  , 法定内残業区分 = :legalOvertimeWorkKubun

  --***********************************
  --           人件費・研修
  --***********************************

  , 人件費適用区分 = :personalCostApply
  , 人件費まるめ区分 = :personalCostRound
  , 金額計算端数 = :personalCostHasu
  , 単価まるめ区分 = :tankaRound
  , 時間外休出深夜計算順 = :tankaCalculatePriorityTimeRange
  , 曜日計算順 = :tankaCalculatePriorityWeek
  , 応援計算順 = :tankaCalculatePriorityOuen
  , 人件費表示時給者 = :personalCostDisplaySalaryOfHour
  , 人件費表示日給者 = :personalCostDisplaySalaryOfDay
  , 人件費表示月給者 = :personalCostDisplaySalaryOfMonth
  , 月給計上 = :salaryOfMonthCalculateMethod
  , 月給変動単価算出区分 = :salaryOfMonthTankaCalculate
  , 時間外区分 = :calculateTargetOvertimeWork
  , 週40時間超過ﾌﾗｸﾞ = :overtimeWork40HourOver
  , 休出加算ありﾌﾗｸﾞ = :holidayShiftIn40Hour
  , 深夜時間ﾌﾗｸﾞ = :calculateTargetMidnightTime
  , 休日出勤ﾌﾗｸﾞ = :calculateTargetHolidayShift
  , 欠勤適用ﾌﾗｸﾞ = :calculateTargetAbsence
  , 休暇適用ﾌﾗｸﾞ = :calculateTargetHoliday
  , 調整人件費使用数 = :controlPersonalCostUsingCount
  , 調整人件費1名称 = :controlPersonalCostName1
  , 調整人件費2名称 = :controlPersonalCostName2
  , 調整人件費3名称 = :controlPersonalCostName3
  , 手当1名称 = :teateName1
  , 手当2名称 = :teateName2
  , 手当3名称 = :teateName3
  , 手当4名称 = :teateName4
  , 手当5名称 = :teateName5
  , 控除1名称 = :koujoName1
  , 控除2名称 = :koujoName2
  , 控除3名称 = :koujoName3
  , 控除4名称 = :koujoName4
  , 控除5名称 = :koujoName5
  , 交通費計上 = :trafficCostCalculateMethod
  , 企業交通費上限 = :trafficCostKigyoLimitSetting
  , 交通費加算区分 = :trafficCostOuenAddKubun
  , 交通費支払元 = :trafficCostOuenPayer
  , ﾏｲｶｰ交通費単価切替日 = :myCarTankaChangeDate
  , ﾘｯﾀｰ旧単価 = :myCarLitterTanka
  , ﾘｯﾀｰ新単価 = :myCarLitterNewTanka
  , 走行距離 = :mileagePerLiter
  , 社員研修期間区分 = :trainTermKubunShain
  , 社員研修在籍期間月日区分 = :trainTermUnitShain
  , 社員研修期間 = :trainTermValueShain
  , ﾊﾟｰﾄ研修期間区分 = :trainTermKubunPart
  , ﾊﾟｰﾄ研修在籍期間月日区分 = :trainTermUnitPart
  , ﾊﾟｰﾄ研修期間 = :trainTermValuePart
  , ｱﾙﾊﾞｲﾄ研修期間区分 = :trainTermKubunArbeit
  , ｱﾙﾊﾞｲﾄ研修在籍期間月日区分 = :trainTermUnitArbeit
  , ｱﾙﾊﾞｲﾄ研修期間 = :trainTermValueArbeit
  , 研修終了通知ﾌﾗｸﾞ = :trainFinishMailKubun

  --***********************************
  --          タイムレコーダー
  --***********************************

  , 打刻まるめ区分 = :controlSecond
  , 勤怠実績応援区分 = :tenpoDakokuByMultiShain
  , 勤怠実績応援区分PA = :tenpoDakokuByMultiPA
  , 休憩打刻区分 = :restDakokuSupportKubun
  , 休憩設定時間1 = :restDakokuSupportMinuteSetting1
  , 休憩設定時間2 = :restDakokuSupportMinuteSetting2
  , 休憩ﾎﾞﾀﾝ表示区分 = :restButtonDisplayKubun
  , 退勤時間設定区分 = :workStartControllerWorkEndSetting

  --***********************************
  --             シフト
  --***********************************

  , ｼﾌﾄ反映ﾌﾗｸﾞ = :shiftDataKintaiReflect

  , ｼﾌﾄ使用区分 = :shiftUseKubun

  --***********************************
  --             アプリ
  --***********************************

  , 概算給与表示フラグ = :gaisanKyuyoHyoji
  , 勤怠申請使用フラグ = :kintaiShinsei
  , シフト申請使用フラグ = :shiftShinsei
  , 休暇申請使用フラグ = :kyukaShinsei
  , 通知送信前シフトデータ取扱区分 = :provisionalDataHandling
  , 次回勤務日表示区分 = :showNextWorkDate

WHERE 企業CD = :kigyoCode

SQL;

        $stmt = $this->prepare($sql);
        $stmt = $this->bindKintaiMasterParameter($stmt, $dataList);
        //SQL実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    /**
     * [M_勤怠基本]登録処理
     *
     * @param array $dataList 登録用データ
     * @return int 登録数
     * @throws AspitDatabaseException
     */
    public function insertKintaiMaster(array $dataList): int
    {
        $sql = <<<SQL
INSERT INTO M_勤怠基本
( 企業CD
, ﾕｰｻﾞID
, 更新日付

  --***********************************
  --              固定値
  --***********************************

, 深夜残業率
, 休出残業率
, 出勤まるめ
, 遅刻時間
, 遅刻まるめ
, 早退時間
, 早退まるめ
, 休憩まるめ
, 普通残業上限
, 深夜残業上限
, 休出残業上限
, 普通残業端数
, 普通残業まるめ
, 深夜残業端数
, 深夜残業まるめ
, 休出残業端数
, 休出残業まるめ
, 新旧勤怠管理区分
, 勤怠使用区分

  --***********************************
  --             基本情報
  --***********************************

, 締日
, 月度ﾌﾗｸﾞ
, 締日PA
, 月度ﾌﾗｸﾞPA
, 人件費累計開始日
, 人件費累計開始日PA
, 日付切替時刻
, 日付切替区分
, 部署管理単位
, 本部承認区分
, 入社前猶予期間
, 退社後猶予期間
, WEB修正区分
, 勤怠実績修正区分
, 勤怠確認ｴﾗｰﾌﾗｸﾞ
, 出勤時間
, 退勤時間
, 休憩時間
, 休憩時間まるめ区分
, 時間表示方法
, 応援時間まるめ適用区分
, 有休管理設定ﾌﾗｸﾞ
, 有休取得目標警告月数
, 単価時間帯使用数
, 単価時間帯1名称
, 単価時間帯2名称
, 単価時間帯3名称
, 単価時間帯4名称
, カウント使用数
, ｶｳﾝﾄ1名称
, ｶｳﾝﾄ2名称
, ｶｳﾝﾄ3名称
, ｶｳﾝﾄ4名称
, ｶｳﾝﾄ5名称
, ｶｳﾝﾄ1単価
, ｶｳﾝﾄ2単価
, ｶｳﾝﾄ3単価
, ｶｳﾝﾄ4単価
, ｶｳﾝﾄ5単価
, ｶｳﾝﾄ1計上区分
, ｶｳﾝﾄ2計上区分
, ｶｳﾝﾄ3計上区分
, ｶｳﾝﾄ4計上区分
, ｶｳﾝﾄ5計上区分
, 勤怠実績警告使用ﾌﾗｸﾞ
, 再計算区分
, 再計算時刻
, 遅刻早退計算区分
, 遅刻早退計算区分P
, 遅刻早退計算区分A
, 個人情報入力区分
, 法定内残業区分

  --***********************************
  --           人件費・研修
  --***********************************

, 人件費適用区分
, 人件費まるめ区分
, 金額計算端数
, 単価まるめ区分
, 時間外休出深夜計算順
, 曜日計算順
, 応援計算順
, 人件費表示時給者
, 人件費表示日給者
, 人件費表示月給者
, 月給計上
, 月給変動単価算出区分
, 時間外区分
, 週40時間超過ﾌﾗｸﾞ
, 休出加算ありﾌﾗｸﾞ
, 深夜時間ﾌﾗｸﾞ
, 休日出勤ﾌﾗｸﾞ
, 欠勤適用ﾌﾗｸﾞ
, 休暇適用ﾌﾗｸﾞ
, 調整人件費使用数
, 調整人件費1名称
, 調整人件費2名称
, 調整人件費3名称
, 手当1名称
, 手当2名称
, 手当3名称
, 手当4名称
, 手当5名称
, 控除1名称
, 控除2名称
, 控除3名称
, 控除4名称
, 控除5名称
, 交通費計上
, 企業交通費上限
, 交通費加算区分
, 交通費支払元
, ﾏｲｶｰ交通費単価切替日
, ﾘｯﾀｰ旧単価
, ﾘｯﾀｰ新単価
, 走行距離
, 社員研修期間区分
, 社員研修在籍期間月日区分
, 社員研修期間
, ﾊﾟｰﾄ研修期間区分
, ﾊﾟｰﾄ研修在籍期間月日区分
, ﾊﾟｰﾄ研修期間
, ｱﾙﾊﾞｲﾄ研修期間区分
, ｱﾙﾊﾞｲﾄ研修在籍期間月日区分
, ｱﾙﾊﾞｲﾄ研修期間
, 研修終了通知ﾌﾗｸﾞ

  --***********************************
  --          タイムレコーダー
  --***********************************

, 打刻まるめ区分
, 勤怠実績応援区分
, 勤怠実績応援区分PA
, 休憩打刻区分
, 休憩設定時間1
, 休憩設定時間2
, 休憩ﾎﾞﾀﾝ表示区分
, 退勤時間設定区分

  --***********************************
  --             シフト
  --***********************************

, ｼﾌﾄ反映ﾌﾗｸﾞ

, ｼﾌﾄ使用区分

  --***********************************
  --            　アプリ
  --***********************************

, 概算給与表示フラグ
, 勤怠申請使用フラグ
, シフト申請使用フラグ
, 休暇申請使用フラグ
, 通知送信前シフトデータ取扱区分
, 次回勤務日表示区分

)
VALUES(
:kigyoCode
, :userId
, :updateDatetime

  --***********************************
  --              固定値
  --***********************************

, 0  --深夜残業率
, 0  --休出残業率
, 0  --出勤まるめ
, 15 --遅刻時間
, 0  --遅刻まるめ
, 15 --早退時間
, 0  --早退まるめ
, 0  --休憩まるめ
, 0  --普通残業上限
, 0  --深夜残業上限
, 0  --休出残業上限
, 0  --普通残業端数
, 0  --普通残業まるめ
, 0  --深夜残業端数
, 0  --深夜残業まるめ
, 0  --休出残業端数
, 0  --休出残業まるめ
, 1  --新旧勤怠管理区分(1:新勤怠)
, 2  --勤怠使用区分(2:勤怠2018移行済み)

  --***********************************
  --             基本情報
  --***********************************

, :shimeDayShain
, :getsudoFlag
, :shimeDayPA
, :getsudoFlagPA
, :personalCostTotalStartDayShain
, :personalCostTotalStartDayPA
, :dateChangeTime
, :dateChangeKubun
, :bushoControlUnit
, :employeeInsertCheckAction
, :enterCompanyWaitTerm
, :leaveCompanyWaitTerm
, :kintaiDataRetouchWeb
, :kintaiDataRetouchShainDisplay
, :kintaiDataCheckUnit_Error
, :hasuShoriWorkStart
, :hasuShoriWorkEnd
, :hasuShoriRestTime
, :hasuShoriRestTimeKubun
, :timeDisplayMethod
, :ouenRoundKubun
, :gainfulControlSettingFlag
, :monthsForEmployeeFilter
, :tankaTimeRangeUsingCount
, :tankaTimeRangeName1
, :tankaTimeRangeName2
, :tankaTimeRangeName3
, :tankaTimeRangeName4
, :countUsingCount
, :countName1
, :countName2
, :countName3
, :countName4
, :countName5
, :countTanka1
, :countTanka2
, :countTanka3
, :countTanka4
, :countTanka5
, :countCalculateMethod1
, :countCalculateMethod2
, :countCalculateMethod3
, :countCalculateMethod4
, :countCalculateMethod5
, :warningSystem
, :recalculateTimingKubun
, :recalculateTime
, :lateEarlyCalculateMethodShain
, :lateEarlyCalculateMethodPart
, :lateEarlyCalculateMethodArbeit
, :personalInformationInputKubun
, :legalOvertimeWorkKubun

  --***********************************
  --           人件費・研修
  --***********************************

  , :personalCostApply
  , :personalCostRound
  , :personalCostHasu
  , :tankaRound
  , :tankaCalculatePriorityTimeRange
  , :tankaCalculatePriorityWeek
  , :tankaCalculatePriorityOuen
  , :personalCostDisplaySalaryOfHour
  , :personalCostDisplaySalaryOfDay
  , :personalCostDisplaySalaryOfMonth
  , :salaryOfMonthCalculateMethod
  , :salaryOfMonthTankaCalculate
  , :calculateTargetOvertimeWork
  , :overtimeWork40HourOver
  , :holidayShiftIn40Hour
  , :calculateTargetMidnightTime
  , :calculateTargetHolidayShift
  , :calculateTargetAbsence
  , :calculateTargetHoliday
  , :controlPersonalCostUsingCount
  , :controlPersonalCostName1
  , :controlPersonalCostName2
  , :controlPersonalCostName3
  , :teateName1
  , :teateName2
  , :teateName3
  , :teateName4
  , :teateName5
  , :koujoName1
  , :koujoName2
  , :koujoName3
  , :koujoName4
  , :koujoName5
  , :trafficCostCalculateMethod
  , :trafficCostKigyoLimitSetting
  , :trafficCostOuenAddKubun
  , :trafficCostOuenPayer
  , :myCarTankaChangeDate
  , :myCarLitterTanka
  , :myCarLitterNewTanka
  , :mileagePerLiter
  , :trainTermKubunShain
  , :trainTermUnitShain
  , :trainTermValueShain
  , :trainTermKubunPart
  , :trainTermUnitPart
  , :trainTermValuePart
  , :trainTermKubunArbeit
  , :trainTermUnitArbeit
  , :trainTermValueArbeit
  , :trainFinishMailKubun

  --***********************************
  --          タイムレコーダー
  --***********************************

  , :controlSecond
  , :tenpoDakokuByMultiShain
  , :tenpoDakokuByMultiPA
  , :restDakokuSupportKubun
  , :restDakokuSupportMinuteSetting1
  , :restDakokuSupportMinuteSetting2
  , :restButtonDisplayKubun
  , :workStartControllerWorkEndSetting

  --***********************************
  --             シフト
  --***********************************

  , :shiftDataKintaiReflect

  , :shiftUseKubun

  --***********************************
  --             アプリ
  --***********************************

  , :gaisanKyuyoHyoji
  , :kintaiShinsei
  , :shiftShinsei
  , :kyukaShinsei
  , :provisionalDataHandling
  , :showNextWorkDate

)
SQL;

        $stmt = $this->prepare($sql);
        $stmt = $this->bindKintaiMasterParameter($stmt, $dataList);

        //SQL実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    /**
     * [勤怠基本マスタ]登録更新用パラメータ
     *
     * @param AspitStatement $stmt     ステートメントクラス
     * @param array          $dataList 登録更新値
     * @return AspitStatement
     * @throws AspitDatabaseException
     */
    public function bindKintaiMasterParameter(AspitStatement $stmt, array $dataList): AspitStatement
    {
        $stmt->bindDecValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDatetime', $dataList['updateDatetime']);

        //***********************************
        //             基本情報
        //***********************************

        $stmt->bindDecValue('shimeDayShain', $dataList['shimeDayShain']);
        $stmt->bindDecValue('getsudoFlag', $dataList['getsudoFlag']);
        $stmt->bindDecValue('shimeDayPA', $dataList['shimeDayPA']);
        $stmt->bindDecValue('getsudoFlagPA', $dataList['getsudoFlagPA']);
        $stmt->bindDecValue('personalCostTotalStartDayShain', $dataList['personalCostTotalStartDayShain']);
        $stmt->bindDecValue('personalCostTotalStartDayPA', $dataList['personalCostTotalStartDayPA']);
        $dateChangeTime = $dataList['dateChangeTimeHour'] . ':' . $dataList['dateChangeTimeMinute'];
        $stmt->bindStrValue('dateChangeTime', $dateChangeTime);
        $stmt->bindDecValue('dateChangeKubun', $dateChangeTime !== '00:00' ? $dataList['dateChangeKubun'] : '0');
        $stmt->bindDecValue('bushoControlUnit', $dataList['bushoControlUnit']);
        $stmt->bindDecValue('employeeInsertCheckAction', $dataList['employeeInsertCheckAction']);
        $stmt->bindDecValue('enterCompanyWaitTerm', $dataList['enterCompanyWaitTerm']);
        $stmt->bindDecValue('leaveCompanyWaitTerm', $dataList['leaveCompanyWaitTerm']);
        $stmt->bindDecValue('kintaiDataRetouchWeb', $dataList['kintaiDataRetouchWeb']);
        $stmt->bindDecValue('kintaiDataRetouchShainDisplay', $dataList['kintaiDataRetouchShainDisplay']);
        $stmt->bindDecValue('kintaiDataCheckUnit_Error', $dataList['kintaiDataCheckUnit_Error']);
        $stmt->bindDecValue('hasuShoriWorkStart', $dataList['hasuShoriWorkStart']);
        $stmt->bindDecValue('hasuShoriWorkEnd', $dataList['hasuShoriWorkEnd']);
        $stmt->bindDecValue('hasuShoriRestTime', $dataList['hasuShoriRestTime']);
        $stmt->bindDecValue('hasuShoriRestTimeKubun', $dataList['hasuShoriRestTimeKubun']);
        $stmt->bindDecValue('timeDisplayMethod', $dataList['timeDisplayMethod']);
        $stmt->bindDecValue('ouenRoundKubun', $dataList['ouenRoundKubun']);
        $stmt->bindDecValue('gainfulControlSettingFlag', $dataList['gainfulControlSettingFlag']);
        $stmt->bindDecValue('monthsForEmployeeFilter', $dataList['gainfulControlSettingFlag'] ? $dataList['monthsForEmployeeFilter'] : '3');
        $stmt->bindDecValue('tankaTimeRangeUsingCount', $dataList['tankaTimeRangeUsingCount']);
        $stmt->bindStrValue('tankaTimeRangeName1', $dataList['tankaTimeRangeName1']);
        $stmt->bindStrValue('tankaTimeRangeName2', $dataList['tankaTimeRangeName2']);
        $stmt->bindStrValue('tankaTimeRangeName3', $dataList['tankaTimeRangeName3']);
        $stmt->bindStrValue('tankaTimeRangeName4', $dataList['tankaTimeRangeName4']);
        $stmt->bindDecValue('countUsingCount', $dataList['countUsingCount']);
        $stmt->bindStrValue('countName1', $dataList['countName1']);
        $stmt->bindStrValue('countName2', $dataList['countName2']);
        $stmt->bindStrValue('countName3', $dataList['countName3']);
        $stmt->bindStrValue('countName4', $dataList['countName4']);
        $stmt->bindStrValue('countName5', $dataList['countName5']);
        $stmt->bindDecValue('countTanka1', $dataList['countTanka1'] !== '' ? bcmul($dataList['countTanka1'], $dataList['countCalculateMethod1'] === '0' ? '1' : '-1') : '0');
        $stmt->bindDecValue('countTanka2', $dataList['countTanka2'] !== '' ? bcmul($dataList['countTanka2'], $dataList['countCalculateMethod2'] === '0' ? '1' : '-1') : '0');
        $stmt->bindDecValue('countTanka3', $dataList['countTanka3'] !== '' ? bcmul($dataList['countTanka3'], $dataList['countCalculateMethod3'] === '0' ? '1' : '-1') : '0');
        $stmt->bindDecValue('countTanka4', $dataList['countTanka4'] !== '' ? bcmul($dataList['countTanka4'], $dataList['countCalculateMethod4'] === '0' ? '1' : '-1') : '0');
        $stmt->bindDecValue('countTanka5', $dataList['countTanka5'] !== '' ? bcmul($dataList['countTanka5'], $dataList['countCalculateMethod5'] === '0' ? '1' : '-1') : '0');
        $stmt->bindDecValue('countCalculateMethod1', $dataList['countCalculateMethod1']);
        $stmt->bindDecValue('countCalculateMethod2', $dataList['countCalculateMethod2']);
        $stmt->bindDecValue('countCalculateMethod3', $dataList['countCalculateMethod3']);
        $stmt->bindDecValue('countCalculateMethod4', $dataList['countCalculateMethod4']);
        $stmt->bindDecValue('countCalculateMethod5', $dataList['countCalculateMethod5']);
        $stmt->bindDecValue('warningSystem', $dataList['warningSystem']);
        $stmt->bindDecValue('recalculateTimingKubun', $dataList['recalculateTimingKubun']);
        if ($dataList['recalculateTimingKubun'] === KintaiMaster::RECALCULATE_KUBUN_BY_DAY) {
            $stmt->bindStrValue('recalculateTime', $dataList['recalculateTimeHour'] . ':' . $dataList['recalculateTimeMinute']);
        } else {
            $stmt->bindStrValue('recalculateTime', '');
        }
        $stmt->bindDecValue('lateEarlyCalculateMethodShain', $dataList['lateEarlyCalculateMethodShain']);
        $stmt->bindDecValue('lateEarlyCalculateMethodPart', $dataList['lateEarlyCalculateMethodPart']);
        $stmt->bindDecValue('lateEarlyCalculateMethodArbeit', $dataList['lateEarlyCalculateMethodArbeit']);
        $stmt->bindDecValue('personalInformationInputKubun', $dataList['personalInformationInputKubun']);
        $stmt->bindDecValue('legalOvertimeWorkKubun', $dataList['legalOvertimeWorkKubun']);

        //***********************************
        //           人件費・研修
        //***********************************

        $stmt->bindDecValue('personalCostApply', $dataList['personalCostApply']);
        $stmt->bindDecValue('personalCostRound', $dataList['personalCostRound']);
        $stmt->bindDecValue('personalCostHasu', $dataList['personalCostHasu']);
        $stmt->bindDecValue('tankaRound', $dataList['tankaRound']);
        $stmt->bindDecValue('tankaCalculatePriorityTimeRange', $dataList['tankaCalculatePriorityTimeRange']);
        $stmt->bindDecValue('tankaCalculatePriorityWeek', $dataList['tankaCalculatePriorityWeek']);
        $stmt->bindDecValue('tankaCalculatePriorityOuen', $dataList['tankaCalculatePriorityOuen']);
        $stmt->bindDecValue('personalCostDisplaySalaryOfHour', $dataList['personalCostDisplaySalaryOfHour'] ? '1' : '0');
        $stmt->bindDecValue('personalCostDisplaySalaryOfDay', $dataList['personalCostDisplaySalaryOfDay'] ? '1' : '0');
        $stmt->bindDecValue('personalCostDisplaySalaryOfMonth', $dataList['personalCostDisplaySalaryOfMonth'] ? '1' : '0');
        $stmt->bindDecValue('salaryOfMonthCalculateMethod', $dataList['salaryOfMonthCalculateMethod']);
        $stmt->bindDecValue('salaryOfMonthTankaCalculate', $dataList['salaryOfMonthTankaCalculate']);
        $stmt->bindDecValue('calculateTargetOvertimeWork', $dataList['calculateTargetOvertimeWork']);
        $stmt->bindDecValue('overtimeWork40HourOver', $dataList['overtimeWork40HourOver']);
        $stmt->bindDecValue('holidayShiftIn40Hour', $dataList['holidayShiftIn40Hour']);
        $stmt->bindDecValue('calculateTargetMidnightTime', $dataList['calculateTargetMidnightTime']);
        $stmt->bindDecValue('calculateTargetHolidayShift', $dataList['calculateTargetHolidayShift']);
        $stmt->bindDecValue('calculateTargetAbsence', $dataList['calculateTargetAbsence']);
        $stmt->bindDecValue('calculateTargetHoliday', $dataList['calculateTargetHoliday']);
        $stmt->bindDecValue('controlPersonalCostUsingCount', $dataList['controlPersonalCostUsingCount']);
        $stmt->bindStrValue('controlPersonalCostName1', $dataList['controlPersonalCostName1']);
        $stmt->bindStrValue('controlPersonalCostName2', $dataList['controlPersonalCostName2']);
        $stmt->bindStrValue('controlPersonalCostName3', $dataList['controlPersonalCostName3']);
        $stmt->bindStrValue('teateName1', $dataList['teateName1']);
        $stmt->bindStrValue('teateName2', $dataList['teateName2']);
        $stmt->bindStrValue('teateName3', $dataList['teateName3']);
        $stmt->bindStrValue('teateName4', $dataList['teateName4']);
        $stmt->bindStrValue('teateName5', $dataList['teateName5']);
        $stmt->bindStrValue('koujoName1', $dataList['koujoName1']);
        $stmt->bindStrValue('koujoName2', $dataList['koujoName2']);
        $stmt->bindStrValue('koujoName3', $dataList['koujoName3']);
        $stmt->bindStrValue('koujoName4', $dataList['koujoName4']);
        $stmt->bindStrValue('koujoName5', $dataList['koujoName5']);
        $stmt->bindDecValue('trafficCostCalculateMethod', $dataList['trafficCostCalculateMethod']);
        $stmt->bindDecValue('trafficCostKigyoLimitSetting', $dataList['trafficCostKigyoLimitSetting'] !== '' ? $dataList['trafficCostKigyoLimitSetting'] : '0');
        $stmt->bindDecValue('trafficCostOuenAddKubun', $dataList['trafficCostOuenAddKubun']);
        $stmt->bindDecValue('trafficCostOuenPayer', $dataList['trafficCostOuenPayer']);
        $stmt->bindStrValue('myCarTankaChangeDate', $dataList['myCarTankaChangeDate'] !== '' ? $dataList['myCarTankaChangeDate'] : '9999/99/99');
        $stmt->bindDecValue('myCarLitterTanka', $dataList['myCarLitterTanka'] !== '' ? $dataList['myCarLitterTanka'] : '0');
        if (isset($dataList['myCarLitterNewTanka'])) {
            $stmt->bindDecValue('myCarLitterNewTanka', $dataList['myCarLitterNewTanka'] !== '' ? $dataList['myCarLitterNewTanka'] : '0');
        } else {
            $stmt->bindDecValue('myCarLitterNewTanka', '0');
        }
        $stmt->bindDecValue('mileagePerLiter', $dataList['mileagePerLiter'] !== '' ? $dataList['mileagePerLiter'] : '0');

        $stmt->bindDecValue('trainTermKubunShain', $dataList['trainTermKubunShain']);
        if ($dataList['trainTermKubunShain'] === '0') {
            //研修期間区分が0(在籍期間)の場合、月日区分を使用
            $stmt->bindDecValue('trainTermUnitShain', $dataList['trainTermUnitShain']);
        } else {
            //研修期間区分が0(在籍期間)以外の場合、月日区分は0固定
            $stmt->bindDecValue('trainTermUnitShain', '0');
        }
        if ($dataList['trainTermValueShain'] !== '') {
            $stmt->bindDecValue('trainTermValueShain', $dataList['trainTermValueShain']);
        } else {
            //空文字の場合、0で更新
            $stmt->bindDecValue('trainTermValueShain', '0');
        }

        $stmt->bindDecValue('trainTermKubunPart', $dataList['trainTermKubunPart']);
        if ($dataList['trainTermKubunPart'] === '0') {
            //研修期間区分が0(在籍期間)の場合、月日区分を使用
            $stmt->bindDecValue('trainTermUnitPart', $dataList['trainTermUnitPart']);
        } else {
            //研修期間区分が0(在籍期間)以外の場合、月日区分は0固定
            $stmt->bindDecValue('trainTermUnitPart', '0');
        }
        if ($dataList['trainTermValuePart'] !== '') {
            $stmt->bindDecValue('trainTermValuePart', $dataList['trainTermValuePart']);
        } else {
            //空文字の場合、0で更新
            $stmt->bindDecValue('trainTermValuePart', '0');
        }

        $stmt->bindDecValue('trainTermKubunArbeit', $dataList['trainTermKubunArbeit']);
        if ($dataList['trainTermKubunArbeit'] === '0') {
            //研修期間区分が0(在籍期間)の場合、月日区分を使用
            $stmt->bindDecValue('trainTermUnitArbeit', $dataList['trainTermUnitArbeit']);
        } else {
            //研修期間区分が0(在籍期間)以外の場合、月日区分は0固定
            $stmt->bindDecValue('trainTermUnitArbeit', '0');
        }
        if ($dataList['trainTermValueArbeit'] !== '') {
            $stmt->bindDecValue('trainTermValueArbeit', $dataList['trainTermValueArbeit']);
        } else {
            //空文字の場合、0で更新
            $stmt->bindDecValue('trainTermValueArbeit', '0');
        }

        $stmt->bindDecValue('trainFinishMailKubun', $dataList['trainFinishMailKubun']);

        //***********************************
        //          タイムレコーダー
        //***********************************

        $stmt->bindDecValue('controlSecond', $dataList['controlSecond']);
        $stmt->bindDecValue('tenpoDakokuByMultiShain', $dataList['tenpoDakokuByMultiShain']);
        $stmt->bindDecValue('tenpoDakokuByMultiPA', $dataList['tenpoDakokuByMultiPA']);
        $stmt->bindDecValue('restDakokuSupportKubun', $dataList['restDakokuSupportKubun']);
        if ($dataList['restDakokuSupportKubun'] === '1') {
            $stmt->bindDecValue('restDakokuSupportMinuteSetting1', $dataList['restDakokuSupportMinuteSetting1']);
            $stmt->bindDecValue('restDakokuSupportMinuteSetting2', $dataList['restDakokuSupportMinuteSetting2']);
        } else {
            $stmt->bindDecValue('restDakokuSupportMinuteSetting1', '0');
            $stmt->bindDecValue('restDakokuSupportMinuteSetting2', '0');
        }
        $stmt->bindDecValue('restButtonDisplayKubun', $dataList['restButtonDisplayKubun']);
        $stmt->bindDecValue('workStartControllerWorkEndSetting', $dataList['workStartControllerWorkEndSetting']);

        //***********************************
        //              シフト
        //***********************************

        $stmt->bindDecValue('shiftDataKintaiReflect', $dataList['shiftDataKintaiReflect']);
        $stmt->bindIntValue('shiftUseKubun', $dataList['shiftUseKubun']);

        //***********************************
        //              アプリ
        //***********************************

        $stmt->bindDecValue('gaisanKyuyoHyoji', $dataList['gaisanKyuyoHyoji']);
        $stmt->bindIntValue('kintaiShinsei', $dataList['kintaiShinsei']);
        $stmt->bindDecValue('shiftShinsei', $dataList['shiftShinsei']);
        $stmt->bindIntValue('kyukaShinsei', $dataList['kyukaShinsei']);
        $stmt->bindIntValue('provisionalDataHandling', $dataList['provisionalDataHandling']);
        $stmt->bindIntValue('showNextWorkDate', $dataList['showNextWorkDate']);


        return $stmt;
    }

    #endregion

    #region [M_ｼﾌﾄ基本]
    /**
     * [M_ｼﾌﾄ基本]存在チェック処理。
     * @return bool True : 存在する(更新する) False:存在しない(登録する)
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistsShiftBaseMaster(): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
FROM M_ｼﾌﾄ基本 WITH(NOLOCK)
WHERE 企業CD = :kigyoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * [M_ｼﾌﾄ基本]更新処理
     *
     * @param array $dataList 更新用データ
     * @return int 更新数
     * @throws AspitDatabaseException
     */
    public function updateShiftBaseMaster(array $dataList): int
    {
        $sql = <<<SQL
UPDATE M_ｼﾌﾄ基本
SET
  ﾕｰｻﾞID = :userId
  , 更新日付 = :updateDatetime

  --***********************************
  --             シフト
  --***********************************

, 出力時間区分 = :timeUnitOutput
, 分析時間単位 = :timeUnitAnalysis
, 開始時間 = :shiftTimeFrom
, 終了時間 = :shiftTimeTo
, 必要人数区分 = :needPeopleCountCalculateKubun
, 申請開始区分 = :shiftApplyFrom
, 申請期間区分 = :shiftApplyTo
, 週初曜日 = :weekStartDay
, ｺﾒﾝﾄ入力方法 = :commentInputMethod
, ﾒｰﾙﾊﾟｽﾜｰﾄﾞ = :mailPasswordUseKubun
WHERE 企業CD = :kigyoCode

SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindDecValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDatetime', $dataList['updateDatetime']);

        //***********************************
        //              シフト
        //***********************************

        $stmt->bindDecValue('timeUnitOutput', $dataList['timeUnitOutput']);
        $stmt->bindDecValue('timeUnitAnalysis', $dataList['timeUnitAnalysis']);
        if ($dataList['timeUnitAnalysis'] === '0') {
            $dataList['shiftTimeMinuteFrom'] = '00';
            $dataList['shiftTimeMinuteTo'] = '00';
        }
        $stmt->bindStrValue('shiftTimeFrom', $dataList['shiftTimeHourFrom'] . ':' . $dataList['shiftTimeMinuteFrom']);
        $stmt->bindStrValue('shiftTimeTo', $dataList['shiftTimeHourTo'] . ':' . $dataList['shiftTimeMinuteTo']);
        $stmt->bindDecValue('needPeopleCountCalculateKubun', $dataList['needPeopleCountCalculateKubun']);
        $stmt->bindDecValue('shiftApplyFrom', $dataList['shiftApplyFrom']);
        //
        switch ($dataList['shiftApplyFrom']) {
            case '0':
                $stmt->bindDecValue('shiftApplyTo', $dataList['shiftApplyToNone']);
                break;
            case '1':
            case '2':
                $stmt->bindDecValue('shiftApplyTo', $dataList['shiftApplyToWeek']);
                break;
            case '3':
                $stmt->bindDecValue('shiftApplyTo', $dataList['shiftApplyToMonth']);
                break;
        }
        $stmt->bindDecValue('weekStartDay', $dataList['weekStartDay']);
        $stmt->bindDecValue('commentInputMethod', $dataList['commentInputMethod']);
        $stmt->bindDecValue('mailPasswordUseKubun', $dataList['mailPasswordUseKubun']);

        //SQL実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    /**
     * [M_ｼﾌﾄ基本]登録処理
     *
     * @param array $dataList 登録用データ
     * @return int 登録数
     * @throws AspitDatabaseException
     */
    public function insertShiftBaseMaster(array $dataList): int
    {
        $sql = <<<SQL
INSERT INTO M_ｼﾌﾄ基本
(企業CD
, ﾕｰｻﾞID
, 更新日付

  --***********************************
  --             シフト
  --***********************************

, 出力時間区分
, 分析時間単位
, 開始時間
, 終了時間
, 必要人数区分
, 申請開始区分
, 申請期間区分
, 週初曜日
, ｺﾒﾝﾄ入力方法
, ﾒｰﾙﾊﾟｽﾜｰﾄﾞ
)
VALUES(
:kigyoCode
, :userId
, :updateDatetime

  --***********************************
  --             シフト
  --***********************************

, :timeUnitOutput
, :timeUnitAnalysis
, :shiftTimeFrom
, :shiftTimeTo
, :needPeopleCountCalculateKubun
, :shiftApplyFrom
, :shiftApplyTo
, :weekStartDay
, :commentInputMethod
, :mailPasswordUseKubun

)
SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindDecValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDatetime', $dataList['updateDatetime']);

        //***********************************
        //              シフト
        //***********************************

        $stmt->bindDecValue('timeUnitOutput', $dataList['timeUnitOutput']);
        $stmt->bindDecValue('timeUnitAnalysis', $dataList['timeUnitAnalysis']);
        if ($dataList['timeUnitAnalysis'] === '0') {
            $dataList['shiftTimeMinuteFrom'] = '00';
            $dataList['shiftTimeMinuteTo'] = '00';
        }
        $stmt->bindStrValue('shiftTimeFrom', $dataList['shiftTimeHourFrom'] . ':' . $dataList['shiftTimeMinuteFrom']);
        $stmt->bindStrValue('shiftTimeTo', $dataList['shiftTimeHourTo'] . ':' . $dataList['shiftTimeMinuteTo']);
        $stmt->bindDecValue('needPeopleCountCalculateKubun', $dataList['needPeopleCountCalculateKubun']);
        $stmt->bindDecValue('shiftApplyFrom', $dataList['shiftApplyFrom']);
        //
        switch ($dataList['shiftApplyFrom']) {
            case '0':
                $stmt->bindDecValue('shiftApplyTo', $dataList['shiftApplyToNone']);
                break;
            case '1':
            case '2':
                $stmt->bindDecValue('shiftApplyTo', $dataList['shiftApplyToWeek']);
                break;
            case '3':
                $stmt->bindDecValue('shiftApplyTo', $dataList['shiftApplyToMonth']);
                break;
        }
        $stmt->bindDecValue('weekStartDay', $dataList['weekStartDay']);
        $stmt->bindDecValue('commentInputMethod', $dataList['commentInputMethod']);
        $stmt->bindDecValue('mailPasswordUseKubun', $dataList['mailPasswordUseKubun']);
        //SQL実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    #endregion

    #region [M_企業修正]
    /**
     * [M_企業修正]存在チェック処理。
     * @return bool True : 存在する(更新する) False:存在しない(登録する)
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistsKigyoRetouchMaster(): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
FROM M_企業修正 WITH(NOLOCK)
WHERE 企業CD = :kigyoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * [M_企業修正]更新処理
     *
     * @param array $dataList 更新用データ
     * @return int 更新数
     * @throws AspitDatabaseException
     */
    public function updateKigyoRetouchMaster(array $dataList): int
    {
        $sql = <<<SQL
        UPDATE M_企業修正
SET

  --***********************************
  --             基本情報
  --***********************************

  勤怠修正区分 = :kintaiDataRetouchShainDisplay
  , 勤怠確認区分 = :kintaiDataCheckUnit_Unit
  , ＦＣ店舗設定 = :fcTenpoSetting

  --***********************************
  --          タイムレコーダー
  --***********************************

  , 勤怠応援区分 = :tenpoDakokuByMultiShain

  --***********************************
  --             シフト
  --***********************************

  , 合計ｼﾌﾄ人数表示区分 = :shiftPeopleCountTotalDisplay
WHERE 企業CD = :kigyoCode
SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindDecValue('kigyoCode', $this->getAspitSession()->workComCode());

        $stmt->bindDecValue('kintaiDataRetouchShainDisplay', $dataList['kintaiDataRetouchShainDisplay']);
        $stmt->bindDecValue('kintaiDataCheckUnit_Unit', $dataList['kintaiDataCheckUnit_Unit']);
        $stmt->bindDecValue('fcTenpoSetting', $dataList['fcTenpoSetting'] ? '1' : '0');
        $stmt->bindDecValue('tenpoDakokuByMultiShain', $dataList['tenpoDakokuByMultiShain']);
        $stmt->bindDecValue('shiftPeopleCountTotalDisplay', $dataList['shiftPeopleCountTotalDisplay']);

        //SQL実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    /**
     * [M_企業修正]登録処理
     *
     * @param array $dataList 登録用データ
     * @return int 登録数
     * @throws AspitDatabaseException
     */
    public function insertKigyoRetouchMaster(array $dataList): int
    {
        $sql = <<<SQL
        INSERT INTO M_企業修正
(企業CD
  --***********************************
  --             基本情報
  --***********************************

, 勤怠修正区分
, 勤怠確認区分
, ＦＣ店舗設定

  --***********************************
  --          タイムレコーダー
  --***********************************

, 勤怠応援区分

  --***********************************
  --             シフト
  --***********************************

, 勤怠応援区分
)
VALUES(
:kigyoCode
, :kintaiDataRetouchShainDisplay
, :kintaiDataCheckUnit_Unit
, :fcTenpoSetting
, :tenpoDakokuByMultiShain
, :shiftPeopleCountTotalDisplay
)
SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindDecValue('kigyoCode', $this->getAspitSession()->workComCode());

        $stmt->bindDecValue('kintaiDataRetouchShainDisplay', $dataList['kintaiDataRetouchShainDisplay']);
        $stmt->bindDecValue('kintaiDataCheckUnit_Unit', $dataList['kintaiDataCheckUnit_Unit']);
        $stmt->bindDecValue('fcTenpoSetting', $dataList['fcTenpoSetting'] ? '1' : '0');
        $stmt->bindDecValue('tenpoDakokuByMultiShain', $dataList['tenpoDakokuByMultiShain']);
        $stmt->bindDecValue('shiftPeopleCountTotalDisplay', $dataList['shiftPeopleCountTotalDisplay']);
        //SQL実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    #endregion

    #region [M_ｼﾌﾄｺﾝﾄﾛｰﾙ]
    /**
     * [M_ｼﾌﾄｺﾝﾄﾛｰﾙ]存在チェック処理。
     * @return bool True : 存在する(更新する) False:存在しない(登録する)
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistsShiftControlMaster(): bool
    {
        //SQL構築
        $sql = <<<SQL

SELECT *
FROM M_ｼﾌﾄｺﾝﾄﾛｰﾙ WITH(NOLOCK)
WHERE 企業CD = :kigyoCode
  AND 店舗CD = 0
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * [M_ｼﾌﾄｺﾝﾄﾛｰﾙ]更新処理
     *
     * @param array $dataList 更新用データ
     * @return int 更新数
     * @throws AspitDatabaseException
     */
    public function updateShiftControlMaster(array $dataList): int
    {
        $sql = <<<SQL
        UPDATE M_ｼﾌﾄｺﾝﾄﾛｰﾙ
SET
  ﾕｰｻﾞID = :userId
  , 更新日付 = :updateDatetime

  --***********************************
  --               シフト
  --***********************************

  , ｼﾌﾄ申請締 = :shiftApplyLimit
  , ｼﾌﾄ申請締区分 = :shiftApplyLimitKubun
WHERE 企業CD = :kigyoCode
  AND 店舗CD = 0
SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindDecValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDatetime', $dataList['updateDatetime']);

        $stmt->bindDecValue('shiftApplyLimit', $dataList['shiftApplyLimit']);
        $stmt->bindDecValue('shiftApplyLimitKubun', $dataList['shiftApplyLimitKubun']);
        //SQL実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    /**
     * [M_ｼﾌﾄｺﾝﾄﾛｰﾙ]登録処理
     *
     * @param array $dataList 登録用データ
     * @return int 登録数
     * @throws AspitDatabaseException
     */
    public function insertShiftControlMaster(array $dataList): int
    {
        $sql = <<<SQL
        INSERT INTO M_ｼﾌﾄｺﾝﾄﾛｰﾙ
(企業CD
, 店舗CD
, ﾕｰｻﾞID
, 更新日付

  --***********************************
  --             シフト
  --***********************************

, ｼﾌﾄ申請締
, ｼﾌﾄ申請締区分
)
VALUES(
:kigyoCode
, 0
, :userId
, :updateDatetime

  --***********************************
  --             シフト
  --***********************************

, :shiftApplyLimit
, :shiftApplyLimitKubun

)
SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindDecValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDatetime', $dataList['updateDatetime']);

        $stmt->bindDecValue('shiftApplyLimit', $dataList['shiftApplyLimit']);
        $stmt->bindDecValue('shiftApplyLimitKubun', $dataList['shiftApplyLimitKubun']);
        //SQL実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    #endregion

    #region [M_単価時間設定]

    /**
     * [M_単価時間設定]存在チェック処理。
     * @return bool True : 存在する(更新する) False:存在しない(登録する)
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistsTankaTimeSettingMaster(): bool
    {
        //SQL構築
        $sql = <<<SQL

SELECT *
FROM M_単価時間設定 WITH(NOLOCK)
WHERE 企業CD = :kigyoCode
  AND 店舗CD = 0
  AND 業態CD = 0
  AND 適用区分 = 0
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * [M_単価時間設定]登録処理
     *
     * @param array $dataList 登録用データ
     * @return int 登録数
     * @throws AspitDatabaseException
     */
    public function insertTankaTimeSettingMaster(array $dataList): int
    {
        $sql = <<<SQL
INSERT INTO [M_単価時間設定] (
  企業CD
  , [業態CD]
  , [店舗CD]
  , [適用区分]
  , [単価1開始時間]
  , [単価1UP設定]
  , [単価1UP設定区分]
  , [深夜区分1]
  , [単価2開始時間]
  , [単価2UP設定]
  , [単価2UP設定区分]
  , [深夜区分2]
  , [単価3開始時間]
  , [単価3UP設定]
  , [単価3UP設定区分]
  , [深夜区分3]
  , [単価4開始時間]
  , [単価4UP設定]
  , [単価4UP設定区分]
  , [深夜区分4]
  , [残業UP設定]
  , [残業UP設定区分]
  , [基本単価UP設定]
  , [基本単価UP設定区分]
  , [特定単価UP区分]
  , [特殊日付FROM]
  , [特殊日付TO]
  , [適用区分名]
  , [適用区分略称]
  , [優先順位]
  , [適用対象月曜]
  , [適用対象火曜]
  , [適用対象水曜]
  , [適用対象木曜]
  , [適用対象金曜]
  , [適用対象土曜]
  , [適用対象日曜]
  , [適用対象祝前日]
  , [適用対象祝日]
  , [適用対象期間区分]
  , [ﾕｰｻﾞID]
  , [更新日付]
)
VALUES (
  :kigyoCode
  , 0
  , 0
  , 0
  , '05:00'
  , 0
  , 1
  , 0
  , '22:00'
  , 0.25
  , 1
  , 1
  , ''
  , 0
  , 1
  , 0
  , ''
  , 0
  , 1
  , 0
  , 0.25
  , 1
  , 0
  , 1
  , 0
  , ''
  , ''
  , '基本設定'
  , '基本'
  , 99
  , 0
  , 0
  , 0
  , 0
  , 0
  , 0
  , 0
  , 0
  , 0
  , 0
  , :userId
  , :updateDatetime
)

SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindDecValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDatetime', $dataList['updateDatetime']);
        //SQL実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    #endregion

    #region [M_勤怠基本交通費]

    /**
     * [M_勤怠基本交通費]削除処理
     *
     * 交通費上限が0の場合、削除する
     *
     * @param string $tenpoCode 店舗CD
     * @return int 削除数
     * @throws AspitDatabaseException
     */
    public function deleteKintaiBaseTrafficCostMaster(string $tenpoCode): int
    {
        $sql = <<<SQL
DELETE FROM [dbo].M_勤怠基本交通費
WHERE [dbo].M_勤怠基本交通費.企業CD = :kigyoCode
  AND [dbo].M_勤怠基本交通費.店舗CD = :tenpoCode
SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('tenpoCode', $tenpoCode);
        //SQL実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    /**
     * [M_勤怠基本交通費]存在チェック処理。
     * @param string $tenpoCode 店舗CD
     * @return bool True : 存在する(更新する) False:存在しない(登録する)
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistsKintaiBaseTrafficCostMaster(string $tenpoCode): bool
    {
        //SQL構築
        $sql = <<<SQL

SELECT *
FROM M_勤怠基本交通費 WITH(NOLOCK)
WHERE 企業CD = :kigyoCode
  AND 店舗CD = :tenpoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('tenpoCode', $tenpoCode);
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * [M_勤怠基本交通費]更新処理
     *
     * @param array  $dataList  更新用データ
     * @param string $tenpoCode 店舗CD
     * @return int 更新数
     * @throws AspitDatabaseException
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function updateKintaiBaseTrafficCostMaster(array $dataList, string $tenpoCode): int
    {
        $sql = <<<SQL
        UPDATE M_勤怠基本交通費
SET
  ﾕｰｻﾞID = :userId
  , 更新日付 = :updateDatetime

  --***********************************
  --          人件費・研修
  --***********************************

  , 交通費 = :trafficCostKigyoLimitSetting

WHERE 企業CD = :kigyoCode
  AND 店舗CD = :tenpoCode
SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindDecValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDatetime', $dataList['updateDatetime']);
        $stmt->bindStrValue('tenpoCode', $tenpoCode);

        $stmt->bindDecValue('trafficCostKigyoLimitSetting', $dataList['trafficCostKigyoLimitSetting'] !== '' ? $dataList['trafficCostKigyoLimitSetting'] : '0');

        //SQL実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    /**
     * [M_勤怠基本交通費]登録処理
     *
     * @param array  $dataList  登録用データ
     * @param string $tenpoCode 店舗CD
     * @return int 登録数
     * @throws AspitDatabaseException
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function insertKintaiBaseTrafficCostMaster(array $dataList, string $tenpoCode): int
    {
        $sql = <<<SQL
        INSERT INTO M_勤怠基本交通費
(企業CD
, 店舗CD
, ﾕｰｻﾞID
, 更新日付

  --***********************************
  --          人件費・研修
  --***********************************

, 交通費
)
VALUES(
:kigyoCode
, :tenpoCode
, :userId
, :updateDatetime

  --***********************************
  --          人件費・研修
  --***********************************

, :trafficCostKigyoLimitSetting

)
SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindDecValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDatetime', $dataList['updateDatetime']);
        $stmt->bindStrValue('tenpoCode', $tenpoCode);

        $stmt->bindDecValue('trafficCostKigyoLimitSetting', $dataList['trafficCostKigyoLimitSetting'] !== '' ? $dataList['trafficCostKigyoLimitSetting'] : '0');

        //SQL実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    #endregion

    #region [M_勤怠基本ｶｳﾝﾄ単価設定]

    /**
     * [M_勤怠基本ｶｳﾝﾄ単価設定]削除処理
     *
     * ｶｳﾝﾄ単価1～3が0の場合、削除する
     *
     * @param string $tenpoCode 店舗CD
     * @return int 削除数
     * @throws AspitDatabaseException
     */
    public function deleteConfigKintaiBaseSetting(string $tenpoCode): int
    {
        $sql = <<<SQL
DELETE FROM [dbo].M_勤怠基本ｶｳﾝﾄ単価設定
WHERE [dbo].M_勤怠基本ｶｳﾝﾄ単価設定.企業CD = :kigyoCode
  AND [dbo].M_勤怠基本ｶｳﾝﾄ単価設定.店舗CD = :tenpoCode
SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('tenpoCode', $tenpoCode);
        //SQL実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    /**
     * [M_勤怠基本ｶｳﾝﾄ単価設定]存在チェック処理。
     * @param string $tenpoCode 店舗CD
     * @return bool True : 存在する(更新する) False:存在しない(登録する)
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistsKintaiBaseCountTankaSettingMaster(string $tenpoCode): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
FROM M_勤怠基本ｶｳﾝﾄ単価設定 WITH(NOLOCK)
WHERE 企業CD = :kigyoCode
  AND 店舗CD = :tenpoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('tenpoCode', $tenpoCode);
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * [M_勤怠基本ｶｳﾝﾄ単価設定]更新処理
     *
     * @param array  $dataList  更新用データ
     * @param string $tenpoCode 店舗CD
     * @return int 更新数
     * @throws AspitDatabaseException
     */
    public function updateKintaiBaseCountTankaSettingMaster(array $dataList, string $tenpoCode): int
    {
        $sql = <<<SQL
        UPDATE M_勤怠基本ｶｳﾝﾄ単価設定
SET
  ﾕｰｻﾞID = :userId
  , 更新日付 = :updateDatetime

  --***********************************
  --             基本情報
  --***********************************

  , ｶｳﾝﾄ1単価 = :countTanka1
  , ｶｳﾝﾄ2単価 = :countTanka2
  , ｶｳﾝﾄ3単価 = :countTanka3

  , ｶｳﾝﾄ1計上区分 = :countCalculateMethod1
  , ｶｳﾝﾄ2計上区分 = :countCalculateMethod2
  , ｶｳﾝﾄ3計上区分 = :countCalculateMethod3

WHERE 企業CD = :kigyoCode
  AND 店舗CD = :tenpoCode
SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindDecValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDatetime', $dataList['updateDatetime']);
        $stmt->bindStrValue('tenpoCode', $tenpoCode);

        $stmt->bindDecValue('countTanka1', $dataList['countTanka1'] !== '' ? bcmul($dataList['countTanka1'], $dataList['countCalculateMethod1'] === '0' ? '1' : '-1') : '0');
        $stmt->bindDecValue('countTanka2', $dataList['countTanka2'] !== '' ? bcmul($dataList['countTanka2'], $dataList['countCalculateMethod2'] === '0' ? '1' : '-1') : '0');
        $stmt->bindDecValue('countTanka3', $dataList['countTanka3'] !== '' ? bcmul($dataList['countTanka3'], $dataList['countCalculateMethod3'] === '0' ? '1' : '-1') : '0');

        $stmt->bindDecValue('countCalculateMethod1', $dataList['countCalculateMethod1']);
        $stmt->bindDecValue('countCalculateMethod2', $dataList['countCalculateMethod2']);
        $stmt->bindDecValue('countCalculateMethod3', $dataList['countCalculateMethod3']);
        //SQL実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    /**
     * [M_勤怠基本ｶｳﾝﾄ単価設定]登録処理
     *
     * @param array  $dataList  登録用データ
     * @param string $tenpoCode 店舗CD
     * @return int 登録数
     * @throws AspitDatabaseException
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function insertKintaiBaseCountTankaSettingMaster(array $dataList, string $tenpoCode): int
    {
        $sql = <<<SQL
        INSERT INTO M_勤怠基本ｶｳﾝﾄ単価設定
(企業CD
, 店舗CD
, ﾕｰｻﾞID
, 更新日付

  --***********************************
  --             基本情報
  --***********************************
  , ｶｳﾝﾄ1単価
  , ｶｳﾝﾄ2単価
  , ｶｳﾝﾄ3単価

  , ｶｳﾝﾄ1計上区分
  , ｶｳﾝﾄ2計上区分
  , ｶｳﾝﾄ3計上区分
)
VALUES(
:kigyoCode
, :tenpoCode
, :userId
, :updateDatetime

  --***********************************
  --             基本情報
  --***********************************

, :countTanka1
, :countTanka2
, :countTanka3

, :countCalculateMethod1
, :countCalculateMethod2
, :countCalculateMethod3

)
SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindDecValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDatetime', $dataList['updateDatetime']);
        $stmt->bindStrValue('tenpoCode', $tenpoCode);

        $stmt->bindDecValue('countTanka1', $dataList['countTanka1'] !== '' ? bcmul($dataList['countTanka1'], $dataList['countCalculateMethod1'] === '0' ? '1' : '-1') : '0');
        $stmt->bindDecValue('countTanka2', $dataList['countTanka2'] !== '' ? bcmul($dataList['countTanka2'], $dataList['countCalculateMethod2'] === '0' ? '1' : '-1') : '0');
        $stmt->bindDecValue('countTanka3', $dataList['countTanka3'] !== '' ? bcmul($dataList['countTanka3'], $dataList['countCalculateMethod3'] === '0' ? '1' : '-1') : '0');

        $stmt->bindDecValue('countCalculateMethod1', $dataList['countCalculateMethod1']);
        $stmt->bindDecValue('countCalculateMethod2', $dataList['countCalculateMethod2']);
        $stmt->bindDecValue('countCalculateMethod3', $dataList['countCalculateMethod3']);
        //SQL実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    #endregion

    #region [M_環境設定_勤怠_基本設定]
    /**
     * [M_環境設定_勤怠_基本設定]存在チェック処理。
     * @return bool True : 存在する(更新する) False:存在しない(登録する)
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistsConfigKintaiBaseSetting(): bool
    {
        //SQL構築
        $sql = <<<SQL

SELECT *
FROM M_環境設定_勤怠_基本設定 WITH(NOLOCK)
WHERE 企業CD = :kigyoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * [M_環境設定_勤怠_基本設定]更新処理
     *
     * @param array $dataList 更新用データ
     * @return int 更新数
     * @throws AspitDatabaseException
     */
    public function updateConfigKintaiBaseSetting(array $dataList): int
    {
        $sql = <<<SQL
        UPDATE M_環境設定_勤怠_基本設定
SET
  ﾕｰｻﾞID = :userId
  , 更新日付 = :updateDatetime

  --***********************************
  --             単価設定
  --***********************************

  , 労働時間警告使用ﾌﾗｸﾞ = :warningSystem

WHERE 企業CD = :kigyoCode
SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindDecValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDatetime', $dataList['updateDatetime']);

        $stmt->bindDecValue('warningSystem', $dataList['warningSystem']);
        //SQL実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    /**
     * [M_環境設定_勤怠_基本設定]登録処理
     *
     * @param array $dataList 登録用データ
     * @return int 登録数
     * @throws AspitDatabaseException
     */
    public function insertConfigKintaiBaseSetting(array $dataList): int
    {
        $sql = <<<SQL
INSERT INTO [M_環境設定_勤怠_基本設定] (
  企業CD
  , [表示項目1]
  , [表示項目2]
  , [勤怠応援ｴﾗｰ画像]
  , [勤怠応援ｴﾗｰ表示ﾌﾗｸﾞ]
  , [労働時間警告画像]
  , [労働時間警告使用ﾌﾗｸﾞ]
  , [機能ID]
  , [ﾕｰｻﾞID]
  , [更新日付]
)
VALUES (
  :kigyoCode
  , 1
  , 2
  , 'error.gif'
  , 0
  , 'warning.gif'
  , :warningSystem
  , ''
  , :userId
  , :updateDatetime
)


SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindDecValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDatetime', $dataList['updateDatetime']);
        $stmt->bindDecValue('warningSystem', $dataList['warningSystem']);

        //SQL実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    #endregion

    #region [Z_従業員情報更新管理]

    /**
     * [Z_従業員情報更新管理]更新処理
     *
     * @param array $dataList 更新用データ
     * @return int 更新数
     * @throws AspitDatabaseException
     */
    public function updateEmployeeInformationUpdateControl(array $dataList): int
    {
        $sql = <<<SQL
UPDATE Z_従業員情報更新管理
SET ﾕｰｻﾞID = :userId
, 更新日付 = :updateDatetime
FROM VM_店舗別勤怠設定
WHERE VM_店舗別勤怠設定.参照企業CD = :kigyoCode
AND VM_店舗別勤怠設定.企業CD = Z_従業員情報更新管理.企業CD
AND VM_店舗別勤怠設定.店舗CD = Z_従業員情報更新管理.店舗CD
SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindDecValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDatetime', $dataList['updateDatetime']);

        //SQL実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    /**
     * [Z_従業員情報更新管理]登録処理
     *
     * @param array $dataList 登録用データ
     * @return int 登録数
     * @throws AspitDatabaseException
     */
    public function insertEmployeeInformationUpdateControl(array $dataList): int
    {
        $sql = <<<SQL
INSERT INTO Z_従業員情報更新管理
(
企業CD
, 店舗CD
, ﾕｰｻﾞID
, 更新日付
)
SELECT 企業CD
  , 店舗CD
  , :userId
  , :updateDatetime
FROM
  (
    SELECT 企業CD
      , 店舗CD
    FROM VM_店舗別勤怠設定
    WHERE 参照企業CD = :kigyoCode
  ) AS TMP_店舗別勤怠設定
WHERE
  NOT EXISTS (
    SELECT *
    FROM Z_従業員情報更新管理
    WHERE Z_従業員情報更新管理.企業CD = TMP_店舗別勤怠設定.企業CD
      AND Z_従業員情報更新管理.店舗CD = TMP_店舗別勤怠設定.店舗CD
  )

SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindDecValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDatetime', $dataList['updateDatetime']);

        //SQL実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    #endregion

    #region [TMP_店舗別勤怠基本]

    /**
     * [TMP_店舗別勤怠基本]削除処理
     *
     * @return int 削除数
     * @throws AspitDatabaseException
     */
    public function deleteTmpKintaiMasterByTenpo(): int
    {
        $sql = <<<SQL
DELETE FROM [dbo].TMP_店舗別勤怠基本
WHERE [dbo].TMP_店舗別勤怠基本.企業CD = :kigyoCode1
    OR EXISTS (SELECT *
     FROM M_店舗
    WHERE M_店舗.企業CD = [dbo].TMP_店舗別勤怠基本.企業CD
      AND M_店舗.店舗CD = [dbo].TMP_店舗別勤怠基本.店舗CD
      AND M_店舗.FCｵｰﾅｰ企業CD = :kigyoCode2
    )

SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode1', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('kigyoCode2', $this->getAspitSession()->workComCode());
        //SQL実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    #endregion

#endregion

#region 再計算対象

    /**
     * 再計算対象企業取得処理。
     * @param string $createDateTime 作成日時
     * @return array 再計算対象企業リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectWorkReCalculateTargetKigyo(string $createDateTime): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT DISTINCT [企業CD]
FROM [WM_勤怠実績再計算対象社員] WITH(NOLOCK)
WHERE [AspitID]  = :aspitId
  AND [作成日時] = :createDateTime
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        //存在チェック
        return $stmt->selectFirstCol();
    }

    /**
     * [WM_勤怠実績再計算対象勤怠実績]削除処理
     *
     * @param array $dataList 更新値
     * @return int
     * @throws AspitDatabaseException
     */
    public function deleteWM_KintaiReCalculate(array $dataList)
    {

        $sql = <<<SQL
DELETE FROM [dbo].[WM_勤怠実績再計算対象勤怠実績]
WHERE [dbo].[WM_勤怠実績再計算対象勤怠実績].作成日時 = :createDatetime
AND [dbo].[WM_勤怠実績再計算対象勤怠実績].AspitID = :aspitId
SQL;


        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitSession()->aspitId());
        $stmt->bindStrValue('createDatetime', $dataList['updateDatetime']);

        //SQL実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    /**
     * [WM_勤怠実績再計算対象勤怠実績]登録処理
     *
     * @param array  $dataList     更新値
     * @param string $nengappiFrom 年月日From
     * @param string $nengappiTo   年月日To
     * @return int
     * @throws AspitDatabaseException
     */
    public function insertWM_KintaiReCalculate(array $dataList, string $nengappiFrom, string $nengappiTo)
    {

        $sql = <<<SQL
INSERT INTO [WM_勤怠実績再計算対象勤怠実績] (
  作成日時
  , [AspitID]
  , [企業CD]
  , [年月日]
  , [社員CD]
  , [勤務区分]
  , [給与区分]
  , [勤務区分種別]
  , [勤務区分分類]
  , [残業時間ﾌﾗｸﾞ]
  , [深夜時間ﾌﾗｸﾞ]
  , [ｶｳﾝﾄ1]
  , [ｶｳﾝﾄ2]
  , [ｶｳﾝﾄ3]
  , [ｶｳﾝﾄ4]
  , [ｶｳﾝﾄ5]
)
SELECT
  :createDatetime
  , :aspitId
  , B_勤怠実績F.[企業CD]
  , B_勤怠実績F.[年月日]
  , B_勤怠実績F.[社員CD]
  , B_勤怠実績F.[勤務区分]
  , M_社員.[給与区分]
  , VM_勤怠基本勤務区分設定2018.種別 AS [勤務区分種別]
  , VM_勤怠基本勤務区分設定2018.分類 AS [勤務区分分類]
  , CASE WHEN ISNULL(B_勤怠実績F.残業時間, 0) > 0 THEN 1 ELSE 0 END AS [残業時間ﾌﾗｸﾞ]
  , CASE WHEN ISNULL(B_勤怠実績F.深夜時間, 0) > 0 THEN 1 ELSE 0 END AS [深夜時間ﾌﾗｸﾞ]
  , B_勤怠実績F.[ｶｳﾝﾄ1]
  , B_勤怠実績F.[ｶｳﾝﾄ2]
  , B_勤怠実績F.[ｶｳﾝﾄ3]
  , B_勤怠実績F.[ｶｳﾝﾄ4]
  , B_勤怠実績F.[ｶｳﾝﾄ5]
  FROM B_勤怠実績F WITH(NOLOCK)
  INNER JOIN VM_勤怠基本勤務区分設定2018 WITH(NOLOCK)
  ON VM_勤怠基本勤務区分設定2018.企業CD = B_勤怠実績F.企業CD
  AND VM_勤怠基本勤務区分設定2018.店舗CD = B_勤怠実績F.店舗CD
  AND VM_勤怠基本勤務区分設定2018.区分 = B_勤怠実績F.勤務区分
  INNER JOIN M_社員 WITH(NOLOCK)
  ON M_社員.企業CD = B_勤怠実績F.企業CD
  AND M_社員.社員CD = B_勤怠実績F.社員CD
  INNER JOIN M_店舗 WITH(NOLOCK)
  ON M_店舗.企業CD = B_勤怠実績F.企業CD
  AND M_店舗.店舗CD = B_勤怠実績F.店舗CD
  WHERE (M_店舗.企業CD = :kigyoCode1
     OR M_店舗.FCｵｰﾅｰ企業CD = :kigyoCode2)
  AND 年月日 BETWEEN :nengappiFrom AND :nengappiTo
SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindDecValue('kigyoCode1', $this->getAspitSession()->workComCode());
        $stmt->bindDecValue('kigyoCode2', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('aspitId', $this->getAspitSession()->aspitId());
        $stmt->bindStrValue('createDatetime', $dataList['updateDatetime']);
        $stmt->bindStrValue('nengappiFrom', $nengappiFrom);
        $stmt->bindStrValue('nengappiTo', $nengappiTo);

        //SQL実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    /**
     * [WM_勤怠実績再計算対象社員]削除処理
     *
     * @param string $createDatetime 作成日時
     * @throws AspitDatabaseException
     */
    public function deleteKintaiReCalculatePersonalCost_Work(string $createDatetime)
    {

        $sql = <<<SQL
DELETE FROM [dbo].WM_勤怠実績再計算対象社員
WHERE [dbo].WM_勤怠実績再計算対象社員.作成日時 = :createDatetime
  AND [dbo].WM_勤怠実績再計算対象社員.AspitID = :aspitId
SQL;
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDatetime', $createDatetime);
        $stmt->bindStrValue('aspitId', $this->getAspitSession()->aspitId());

        //SQL実行
        $stmt->executeSql();

    }

    /**
     * 再計算対象ワーク登録処理
     *
     * @param array  $baseInformationDataList 更新値
     * @param array  $kintaiMasterDataList    マスタ値
     * @param string $getsudo                 月度
     * @param array  $getsudoDate             'from' -> 月度開始日 'to' -> 月度終了日
     * @param bool   $isShain                 true:社員 false:PA
     * @throws AspitDatabaseException
     */
    public function insertKintaiReCalculatePersonalCost_Work(array  $baseInformationDataList,
                                                             array  $kintaiMasterDataList,
                                                             string $getsudo,
                                                             array  $getsudoDate,
                                                             bool   $isShain)
    {

        if ($kintaiMasterDataList['ＦＣ店舗設定'] !== $baseInformationDataList['fcTenpoSetting']) {
            $isFcChange = true;
        } else {
            $isFcChange = false;
        }

        if ($isShain) {
            $sqlShainKubun = ' AND [TMP_社員].[社員区分] = 0';
        } else {
            $sqlShainKubun = ' AND [TMP_社員].[社員区分] <> 0';
        }

        //ＦＣ店舗設定のみ変更があった場合
        $sqlOnlyFcSettingChange = false;
        if ($kintaiMasterDataList['締日'] === $baseInformationDataList['shimeDayShain'] &&
            $kintaiMasterDataList['月度ﾌﾗｸﾞ'] === $baseInformationDataList['getsudoFlag'] &&
            $kintaiMasterDataList['締日PA'] === $baseInformationDataList['shimeDayPA'] &&
            $kintaiMasterDataList['月度ﾌﾗｸﾞPA'] === $baseInformationDataList['getsudoFlagPA'] &&
            $kintaiMasterDataList['出勤時間まるめ分'] === $baseInformationDataList['hasuShoriWorkStart'] &&
            $kintaiMasterDataList['退勤時間まるめ分'] === $baseInformationDataList['hasuShoriWorkEnd'] &&
            $kintaiMasterDataList['休憩時間まるめ分'] === $baseInformationDataList['hasuShoriRestTime'] &&
            $kintaiMasterDataList['休憩時間まるめ区分'] === $baseInformationDataList['hasuShoriRestTimeKubun'] &&
            (double)$kintaiMasterDataList['ｶｳﾝﾄ1単価'] === (double)$baseInformationDataList['countTanka1'] &&
            (double)$kintaiMasterDataList['ｶｳﾝﾄ2単価'] === (double)$baseInformationDataList['countTanka2'] &&
            (double)$kintaiMasterDataList['ｶｳﾝﾄ3単価'] === (double)$baseInformationDataList['countTanka3'] &&
            (double)$kintaiMasterDataList['ｶｳﾝﾄ4単価'] === (double)$baseInformationDataList['countTanka4'] &&
            (double)$kintaiMasterDataList['ｶｳﾝﾄ5単価'] === (double)$baseInformationDataList['countTanka5'] &&
            $kintaiMasterDataList['ｶｳﾝﾄ1計上区分'] === $baseInformationDataList['countCalculateMethod1'] &&
            $kintaiMasterDataList['ｶｳﾝﾄ2計上区分'] === $baseInformationDataList['countCalculateMethod2'] &&
            $kintaiMasterDataList['ｶｳﾝﾄ3計上区分'] === $baseInformationDataList['countCalculateMethod3'] &&
            $kintaiMasterDataList['ｶｳﾝﾄ4計上区分'] === $baseInformationDataList['countCalculateMethod4'] &&
            $kintaiMasterDataList['ｶｳﾝﾄ5計上区分'] === $baseInformationDataList['countCalculateMethod5'] &&
            $kintaiMasterDataList['ＦＣ店舗設定'] !== $baseInformationDataList['fcTenpoSetting'] &&

            $kintaiMasterDataList['単価まるめ区分'] === $baseInformationDataList['tankaRound'] &&
            $kintaiMasterDataList['時間外休出深夜計算順'] === $baseInformationDataList['tankaCalculatePriorityTimeRange'] &&
            $kintaiMasterDataList['曜日計算順'] === $baseInformationDataList['tankaCalculatePriorityWeek'] &&
            $kintaiMasterDataList['応援計算順'] === $baseInformationDataList['tankaCalculatePriorityOuen'] &&
            $kintaiMasterDataList['人件費計算対象時間外区分'] === $baseInformationDataList['calculateTargetOvertimeWork'] &&
            $kintaiMasterDataList['人件費計算対象週40時間超過ﾌﾗｸﾞ'] === $baseInformationDataList['overtimeWork40HourOver'] &&
            $kintaiMasterDataList['週40時間計算対象休出加算ありﾌﾗｸﾞ'] === $baseInformationDataList['holidayShiftIn40Hour'] &&
            $kintaiMasterDataList['人件費計算対象深夜時間ﾌﾗｸﾞ'] === $baseInformationDataList['calculateTargetMidnightTime'] &&
            $kintaiMasterDataList['人件費計算対象休日出勤ﾌﾗｸﾞ'] === $baseInformationDataList['calculateTargetHolidayShift'] &&
            $kintaiMasterDataList['人件費計算対象欠勤適用ﾌﾗｸﾞ'] === $baseInformationDataList['calculateTargetAbsence'] &&
            $kintaiMasterDataList['人件費計算対象休暇適用ﾌﾗｸﾞ'] === $baseInformationDataList['calculateTargetHoliday'] &&

            $kintaiMasterDataList['人件費適用区分'] === $baseInformationDataList['personalCostApply'] &&
            $kintaiMasterDataList['人件費まるめ区分'] === $baseInformationDataList['personalCostRound'] &&
            $kintaiMasterDataList['人件費端数'] === $baseInformationDataList['personalCostHasu'] &&
            $kintaiMasterDataList['月給計上'] === $baseInformationDataList['salaryOfMonthCalculateMethod'] &&
            $kintaiMasterDataList['月給変動単価算出区分'] === $baseInformationDataList['salaryOfMonthTankaCalculate'] &&
            $kintaiMasterDataList['交通費計上'] === $baseInformationDataList['trafficCostCalculateMethod'] &&
            number_format((double)$kintaiMasterDataList['交通費上限'], 4) === number_format((double)$baseInformationDataList['trafficCostKigyoLimitSetting'], 4)) {

            $sqlOnlyFcSettingChange = true;
        }

        //給与区分が月給、日給に関わる項目のみ変更があった場合
        $sqlOnlySalaryOfMonthAndDayColumnChange = false;
        if (($kintaiMasterDataList['時間外区分'] !== $baseInformationDataList['calculateTargetOvertimeWork']) &&

            $kintaiMasterDataList['締日'] === $baseInformationDataList['shimeDayShain'] &&
            $kintaiMasterDataList['月度ﾌﾗｸﾞ'] === $baseInformationDataList['getsudoFlag'] &&
            $kintaiMasterDataList['締日PA'] === $baseInformationDataList['shimeDayPA'] &&
            $kintaiMasterDataList['月度ﾌﾗｸﾞPA'] === $baseInformationDataList['getsudoFlagPA'] &&
            $kintaiMasterDataList['月給計上'] === $baseInformationDataList['salaryOfMonthCalculateMethod'] &&
            $kintaiMasterDataList['月給変動単価算出区分'] === $baseInformationDataList['salaryOfMonthTankaCalculate'] &&

            $kintaiMasterDataList['出勤時間まるめ分'] === $baseInformationDataList['hasuShoriWorkStart'] &&
            $kintaiMasterDataList['退勤時間まるめ分'] === $baseInformationDataList['hasuShoriWorkEnd'] &&
            $kintaiMasterDataList['休憩時間まるめ分'] === $baseInformationDataList['hasuShoriRestTime'] &&
            $kintaiMasterDataList['休憩時間まるめ区分'] === $baseInformationDataList['hasuShoriRestTimeKubun'] &&
            (double)$kintaiMasterDataList['ｶｳﾝﾄ1単価'] === (double)$baseInformationDataList['countTanka1'] &&
            (double)$kintaiMasterDataList['ｶｳﾝﾄ2単価'] === (double)$baseInformationDataList['countTanka2'] &&
            (double)$kintaiMasterDataList['ｶｳﾝﾄ3単価'] === (double)$baseInformationDataList['countTanka3'] &&
            (double)$kintaiMasterDataList['ｶｳﾝﾄ4単価'] === (double)$baseInformationDataList['countTanka4'] &&
            (double)$kintaiMasterDataList['ｶｳﾝﾄ5単価'] === (double)$baseInformationDataList['countTanka5'] &&
            $kintaiMasterDataList['ｶｳﾝﾄ1計上区分'] === $baseInformationDataList['countCalculateMethod1'] &&
            $kintaiMasterDataList['ｶｳﾝﾄ2計上区分'] === $baseInformationDataList['countCalculateMethod2'] &&
            $kintaiMasterDataList['ｶｳﾝﾄ3計上区分'] === $baseInformationDataList['countCalculateMethod3'] &&
            $kintaiMasterDataList['ｶｳﾝﾄ4計上区分'] === $baseInformationDataList['countCalculateMethod4'] &&
            $kintaiMasterDataList['ｶｳﾝﾄ5計上区分'] === $baseInformationDataList['countCalculateMethod5'] &&
            $kintaiMasterDataList['ＦＣ店舗設定'] !== $baseInformationDataList['fcTenpoSetting'] &&

            $kintaiMasterDataList['単価まるめ区分'] === $baseInformationDataList['tankaRound'] &&
            $kintaiMasterDataList['時間外休出深夜計算順'] === $baseInformationDataList['tankaCalculatePriorityTimeRange'] &&
            $kintaiMasterDataList['曜日計算順'] === $baseInformationDataList['tankaCalculatePriorityWeek'] &&
            $kintaiMasterDataList['応援計算順'] === $baseInformationDataList['tankaCalculatePriorityOuen'] &&
            $kintaiMasterDataList['人件費計算対象時間外区分'] === $baseInformationDataList['calculateTargetOvertimeWork'] &&
            $kintaiMasterDataList['人件費計算対象週40時間超過ﾌﾗｸﾞ'] === $baseInformationDataList['overtimeWork40HourOver'] &&
            $kintaiMasterDataList['週40時間計算対象休出加算ありﾌﾗｸﾞ'] === $baseInformationDataList['holidayShiftIn40Hour'] &&
            $kintaiMasterDataList['人件費計算対象深夜時間ﾌﾗｸﾞ'] === $baseInformationDataList['calculateTargetMidnightTime'] &&
            $kintaiMasterDataList['人件費計算対象休日出勤ﾌﾗｸﾞ'] === $baseInformationDataList['calculateTargetHolidayShift'] &&
            $kintaiMasterDataList['人件費計算対象欠勤適用ﾌﾗｸﾞ'] === $baseInformationDataList['calculateTargetAbsence'] &&
            $kintaiMasterDataList['人件費計算対象休暇適用ﾌﾗｸﾞ'] === $baseInformationDataList['calculateTargetHoliday'] &&

            $kintaiMasterDataList['人件費適用区分'] === $baseInformationDataList['personalCostApply'] &&
            $kintaiMasterDataList['人件費まるめ区分'] === $baseInformationDataList['personalCostRound'] &&
            $kintaiMasterDataList['人件費端数'] === $baseInformationDataList['personalCostHasu'] &&
            $kintaiMasterDataList['交通費計上'] === $baseInformationDataList['trafficCostCalculateMethod'] &&
            number_format((double)$kintaiMasterDataList['交通費上限'], 4) === number_format((double)$baseInformationDataList['trafficCostKigyoLimitSetting'], 4)) {

            $sqlOnlySalaryOfMonthAndDayColumnChange = true;
        }

        //給与区分が月給に関わる項目のみ変更があった場合
        $sqlOnlySalaryOfMonthColumnChange = false;
        if (($kintaiMasterDataList['締日'] !== $baseInformationDataList['shimeDayShain'] ||
                $kintaiMasterDataList['月度ﾌﾗｸﾞ'] !== $baseInformationDataList['getsudoFlag'] ||
                $kintaiMasterDataList['締日PA'] !== $baseInformationDataList['shimeDayPA'] ||
                $kintaiMasterDataList['月度ﾌﾗｸﾞPA'] !== $baseInformationDataList['getsudoFlagPA'] ||
                $kintaiMasterDataList['月給計上'] !== $baseInformationDataList['salaryOfMonthCalculateMethod'] ||
                $kintaiMasterDataList['月給変動単価算出区分'] !== $baseInformationDataList['salaryOfMonthTankaCalculate']) &&

            $kintaiMasterDataList['出勤時間まるめ分'] === $baseInformationDataList['hasuShoriWorkStart'] &&
            $kintaiMasterDataList['退勤時間まるめ分'] === $baseInformationDataList['hasuShoriWorkEnd'] &&
            $kintaiMasterDataList['休憩時間まるめ分'] === $baseInformationDataList['hasuShoriRestTime'] &&
            $kintaiMasterDataList['休憩時間まるめ区分'] === $baseInformationDataList['hasuShoriRestTimeKubun'] &&
            (double)$kintaiMasterDataList['ｶｳﾝﾄ1単価'] === (double)$baseInformationDataList['countTanka1'] &&
            (double)$kintaiMasterDataList['ｶｳﾝﾄ2単価'] === (double)$baseInformationDataList['countTanka2'] &&
            (double)$kintaiMasterDataList['ｶｳﾝﾄ3単価'] === (double)$baseInformationDataList['countTanka3'] &&
            (double)$kintaiMasterDataList['ｶｳﾝﾄ4単価'] === (double)$baseInformationDataList['countTanka4'] &&
            (double)$kintaiMasterDataList['ｶｳﾝﾄ5単価'] === (double)$baseInformationDataList['countTanka5'] &&
            $kintaiMasterDataList['ｶｳﾝﾄ1計上区分'] === $baseInformationDataList['countCalculateMethod1'] &&
            $kintaiMasterDataList['ｶｳﾝﾄ2計上区分'] === $baseInformationDataList['countCalculateMethod2'] &&
            $kintaiMasterDataList['ｶｳﾝﾄ3計上区分'] === $baseInformationDataList['countCalculateMethod3'] &&
            $kintaiMasterDataList['ｶｳﾝﾄ4計上区分'] === $baseInformationDataList['countCalculateMethod4'] &&
            $kintaiMasterDataList['ｶｳﾝﾄ5計上区分'] === $baseInformationDataList['countCalculateMethod5'] &&
            $kintaiMasterDataList['ＦＣ店舗設定'] !== $baseInformationDataList['fcTenpoSetting'] &&

            $kintaiMasterDataList['単価まるめ区分'] === $baseInformationDataList['tankaRound'] &&
            $kintaiMasterDataList['時間外休出深夜計算順'] === $baseInformationDataList['tankaCalculatePriorityTimeRange'] &&
            $kintaiMasterDataList['曜日計算順'] === $baseInformationDataList['tankaCalculatePriorityWeek'] &&
            $kintaiMasterDataList['応援計算順'] === $baseInformationDataList['tankaCalculatePriorityOuen'] &&
            $kintaiMasterDataList['人件費計算対象時間外区分'] === $baseInformationDataList['calculateTargetOvertimeWork'] &&
            $kintaiMasterDataList['人件費計算対象週40時間超過ﾌﾗｸﾞ'] === $baseInformationDataList['overtimeWork40HourOver'] &&
            $kintaiMasterDataList['週40時間計算対象休出加算ありﾌﾗｸﾞ'] === $baseInformationDataList['holidayShiftIn40Hour'] &&
            $kintaiMasterDataList['人件費計算対象深夜時間ﾌﾗｸﾞ'] === $baseInformationDataList['calculateTargetMidnightTime'] &&
            $kintaiMasterDataList['人件費計算対象休日出勤ﾌﾗｸﾞ'] === $baseInformationDataList['calculateTargetHolidayShift'] &&
            $kintaiMasterDataList['人件費計算対象欠勤適用ﾌﾗｸﾞ'] === $baseInformationDataList['calculateTargetAbsence'] &&
            $kintaiMasterDataList['人件費計算対象休暇適用ﾌﾗｸﾞ'] === $baseInformationDataList['calculateTargetHoliday'] &&

            $kintaiMasterDataList['人件費適用区分'] === $baseInformationDataList['personalCostApply'] &&
            $kintaiMasterDataList['人件費まるめ区分'] === $baseInformationDataList['personalCostRound'] &&
            $kintaiMasterDataList['人件費端数'] === $baseInformationDataList['personalCostHasu'] &&
            $kintaiMasterDataList['交通費計上'] === $baseInformationDataList['trafficCostCalculateMethod'] &&
            number_format((double)$kintaiMasterDataList['交通費上限'], 4) === number_format((double)$baseInformationDataList['trafficCostKigyoLimitSetting'], 4)) {

            $sqlOnlySalaryOfMonthColumnChange = true;
        }

        //端数処理の項目に変更があった場合 ※のみではない
        $timeRoundReCalculateFlag = '0';
        if ($kintaiMasterDataList['出勤時間まるめ分'] !== $baseInformationDataList['hasuShoriWorkStart'] ||
            $kintaiMasterDataList['退勤時間まるめ分'] !== $baseInformationDataList['hasuShoriWorkEnd'] ||
            $kintaiMasterDataList['休憩時間まるめ分'] !== $baseInformationDataList['hasuShoriRestTime'] ||
            $kintaiMasterDataList['休憩時間まるめ区分'] !== $baseInformationDataList['hasuShoriRestTimeKubun']) {
            $timeRoundReCalculateFlag = '1';
        }

        $tankaRoundChangeFlag = '0';
        $overtimeWorkChangeFlag = '0';
        $midnightTimeChangeFlag = '0';
        $holidayShiftChangeFlag = '0';
        $absenceChangeFlag = '0';
        $holidayApplyChangeFlag = '0';
        $countChangeFlag = false;
        $countColumnChangeFlag[0] = '0';
        $countColumnChangeFlag[1] = '0';
        $countColumnChangeFlag[2] = '0';
        $countColumnChangeFlag[3] = '0';
        $countColumnChangeFlag[4] = '0';
        if ($kintaiMasterDataList['締日'] === $baseInformationDataList['shimeDayShain'] &&
            $kintaiMasterDataList['月度ﾌﾗｸﾞ'] === $baseInformationDataList['getsudoFlag'] &&
            $kintaiMasterDataList['締日PA'] === $baseInformationDataList['shimeDayPA'] &&
            $kintaiMasterDataList['月度ﾌﾗｸﾞPA'] === $baseInformationDataList['getsudoFlagPA'] &&
            $kintaiMasterDataList['月給計上'] === $baseInformationDataList['salaryOfMonthCalculateMethod'] &&
            $kintaiMasterDataList['月給変動単価算出区分'] === $baseInformationDataList['salaryOfMonthTankaCalculate'] &&
            $kintaiMasterDataList['出勤時間まるめ分'] === $baseInformationDataList['hasuShoriWorkStart'] &&
            $kintaiMasterDataList['退勤時間まるめ分'] === $baseInformationDataList['hasuShoriWorkEnd'] &&
            $kintaiMasterDataList['休憩時間まるめ分'] === $baseInformationDataList['hasuShoriRestTime'] &&
            $kintaiMasterDataList['休憩時間まるめ区分'] === $baseInformationDataList['hasuShoriRestTimeKubun'] &&
            $kintaiMasterDataList['ＦＣ店舗設定'] === $baseInformationDataList['fcTenpoSetting'] &&

            $kintaiMasterDataList['人件費適用区分'] === $baseInformationDataList['personalCostApply'] &&
            $kintaiMasterDataList['人件費まるめ区分'] === $baseInformationDataList['personalCostRound'] &&
            $kintaiMasterDataList['人件費端数'] === $baseInformationDataList['personalCostHasu'] &&
            $kintaiMasterDataList['交通費計上'] === $baseInformationDataList['trafficCostCalculateMethod'] &&
            number_format((double)$kintaiMasterDataList['交通費上限'], 4) === number_format((double)$baseInformationDataList['trafficCostKigyoLimitSetting'], 4)) {

            //単価まるめ 計算順の項目に変更があった場合
            if ($kintaiMasterDataList['単価まるめ区分'] !== $baseInformationDataList['tankaRound'] ||
                $kintaiMasterDataList['時間外休出深夜計算順'] !== $baseInformationDataList['tankaCalculatePriorityTimeRange'] ||
                $kintaiMasterDataList['曜日計算順'] !== $baseInformationDataList['tankaCalculatePriorityWeek'] ||
                $kintaiMasterDataList['応援計算順'] !== $baseInformationDataList['tankaCalculatePriorityOuen']) {
                //時間外　～　休暇　のいずれかのフラグがたっている
                if ($kintaiMasterDataList['人件費計算対象時間外区分'] === '1' ||
                    $kintaiMasterDataList['人件費計算対象週40時間超過ﾌﾗｸﾞ'] === '1' ||
                    $kintaiMasterDataList['人件費計算対象深夜時間ﾌﾗｸﾞ'] === '1' ||
                    $kintaiMasterDataList['人件費計算対象休日出勤ﾌﾗｸﾞ'] === '1' ||
                    $kintaiMasterDataList['人件費計算対象欠勤適用ﾌﾗｸﾞ'] === '1' ||
                    $kintaiMasterDataList['人件費計算対象休暇適用ﾌﾗｸﾞ'] === '1') {
                    $tankaRoundChangeFlag = '1';
                }
            }

            //時間外区分の項目に変更があった場合
            if ($kintaiMasterDataList['人件費計算対象時間外区分'] !== $baseInformationDataList['calculateTargetOvertimeWork']) {
                $overtimeWorkChangeFlag = '1';
            }
            //深夜時間ﾌﾗｸﾞ'の項目に変更があった場合
            if ($kintaiMasterDataList['人件費計算対象深夜時間ﾌﾗｸﾞ'] !== $baseInformationDataList['calculateTargetMidnightTime']) {
                $midnightTimeChangeFlag = '1';
            }

            //休日出勤ﾌﾗｸﾞの項目に変更があった場合
            if ($kintaiMasterDataList['人件費計算対象休日出勤ﾌﾗｸﾞ'] !== $baseInformationDataList['calculateTargetHolidayShift']) {
                $holidayShiftChangeFlag = '1';
            }

            //欠勤適用ﾌﾗｸﾞの項目に変更があった場合
            if ($kintaiMasterDataList['人件費計算対象欠勤適用ﾌﾗｸﾞ'] !== $baseInformationDataList['calculateTargetAbsence']) {
                $absenceChangeFlag = '1';
            }

            //休暇適用ﾌﾗｸﾞの項目に変更があった場合
            if ($kintaiMasterDataList['人件費計算対象休暇適用ﾌﾗｸﾞ'] !== $baseInformationDataList['calculateTargetHoliday']) {
                $holidayApplyChangeFlag = '1';
            }

            //ｶｳﾝﾄ項目に変更があった場合
            for ($idx = 1; $idx <= 5; $idx++) {
                if ((double)$kintaiMasterDataList['ｶｳﾝﾄ' . $idx . '単価'] !== (double)$baseInformationDataList['countTanka' . $idx] ||
                    $kintaiMasterDataList['ｶｳﾝﾄ' . $idx . '計上区分'] !== $baseInformationDataList['countCalculateMethod' . $idx]) {
                    $countColumnChangeFlag[$idx - 1] = '1';
                    $countChangeFlag = true;
                }
            }

        }

        //研修期間の項目に変更があった場合
        $trainingShainFlag = false;
        $trainingPartFlag = false;
        $trainingArbeitFlag = false;
        if ($kintaiMasterDataList['締日'] === $baseInformationDataList['shimeDayShain'] &&
            $kintaiMasterDataList['月度ﾌﾗｸﾞ'] === $baseInformationDataList['getsudoFlag'] &&
            $kintaiMasterDataList['締日PA'] === $baseInformationDataList['shimeDayPA'] &&
            $kintaiMasterDataList['月度ﾌﾗｸﾞPA'] === $baseInformationDataList['getsudoFlagPA'] &&
            $kintaiMasterDataList['出勤時間まるめ分'] === $baseInformationDataList['hasuShoriWorkStart'] &&
            $kintaiMasterDataList['退勤時間まるめ分'] === $baseInformationDataList['hasuShoriWorkEnd'] &&
            $kintaiMasterDataList['休憩時間まるめ分'] === $baseInformationDataList['hasuShoriRestTime'] &&
            $kintaiMasterDataList['休憩時間まるめ区分'] === $baseInformationDataList['hasuShoriRestTimeKubun'] &&
            (double)$kintaiMasterDataList['ｶｳﾝﾄ1単価'] === (double)$baseInformationDataList['countTanka1'] &&
            (double)$kintaiMasterDataList['ｶｳﾝﾄ2単価'] === (double)$baseInformationDataList['countTanka2'] &&
            (double)$kintaiMasterDataList['ｶｳﾝﾄ3単価'] === (double)$baseInformationDataList['countTanka3'] &&
            (double)$kintaiMasterDataList['ｶｳﾝﾄ4単価'] === (double)$baseInformationDataList['countTanka4'] &&
            (double)$kintaiMasterDataList['ｶｳﾝﾄ5単価'] === (double)$baseInformationDataList['countTanka5'] &&
            $kintaiMasterDataList['ｶｳﾝﾄ1計上区分'] === $baseInformationDataList['countCalculateMethod1'] &&
            $kintaiMasterDataList['ｶｳﾝﾄ2計上区分'] === $baseInformationDataList['countCalculateMethod2'] &&
            $kintaiMasterDataList['ｶｳﾝﾄ3計上区分'] === $baseInformationDataList['countCalculateMethod3'] &&
            $kintaiMasterDataList['ｶｳﾝﾄ4計上区分'] === $baseInformationDataList['countCalculateMethod4'] &&
            $kintaiMasterDataList['ｶｳﾝﾄ5計上区分'] === $baseInformationDataList['countCalculateMethod5'] &&
            $kintaiMasterDataList['ＦＣ店舗設定'] === $baseInformationDataList['fcTenpoSetting'] &&

            $kintaiMasterDataList['単価まるめ区分'] === $baseInformationDataList['tankaRound'] &&
            $kintaiMasterDataList['時間外休出深夜計算順'] === $baseInformationDataList['tankaCalculatePriorityTimeRange'] &&
            $kintaiMasterDataList['曜日計算順'] === $baseInformationDataList['tankaCalculatePriorityWeek'] &&
            $kintaiMasterDataList['応援計算順'] === $baseInformationDataList['tankaCalculatePriorityOuen'] &&
            $kintaiMasterDataList['人件費計算対象時間外区分'] === $baseInformationDataList['calculateTargetOvertimeWork'] &&
            $kintaiMasterDataList['人件費計算対象週40時間超過ﾌﾗｸﾞ'] === $baseInformationDataList['overtimeWork40HourOver'] &&
            $kintaiMasterDataList['週40時間計算対象休出加算ありﾌﾗｸﾞ'] === $baseInformationDataList['holidayShiftIn40Hour'] &&
            $kintaiMasterDataList['人件費計算対象深夜時間ﾌﾗｸﾞ'] === $baseInformationDataList['calculateTargetMidnightTime'] &&
            $kintaiMasterDataList['人件費計算対象休日出勤ﾌﾗｸﾞ'] === $baseInformationDataList['calculateTargetHolidayShift'] &&
            $kintaiMasterDataList['人件費計算対象欠勤適用ﾌﾗｸﾞ'] === $baseInformationDataList['calculateTargetAbsence'] &&
            $kintaiMasterDataList['人件費計算対象休暇適用ﾌﾗｸﾞ'] === $baseInformationDataList['calculateTargetHoliday'] &&

            $kintaiMasterDataList['人件費適用区分'] === $baseInformationDataList['personalCostApply'] &&
            $kintaiMasterDataList['人件費まるめ区分'] === $baseInformationDataList['personalCostRound'] &&
            $kintaiMasterDataList['人件費端数'] === $baseInformationDataList['personalCostHasu'] &&
            $kintaiMasterDataList['月給計上'] === $baseInformationDataList['salaryOfMonthCalculateMethod'] &&
            $kintaiMasterDataList['月給変動単価算出区分'] === $baseInformationDataList['salaryOfMonthTankaCalculate'] &&
            $kintaiMasterDataList['交通費計上'] === $baseInformationDataList['trafficCostCalculateMethod'] &&
            number_format((double)$kintaiMasterDataList['交通費上限'], 4) === number_format((double)$baseInformationDataList['trafficCostKigyoLimitSetting'], 4)) {

            if ($kintaiMasterDataList['社員研修期間区分'] !== $baseInformationDataList['trainTermKubunShain'] ||
                $kintaiMasterDataList['社員研修在籍期間月日区分'] !== $baseInformationDataList['trainTermUnitShain'] ||
                $kintaiMasterDataList['社員研修期間'] !== $baseInformationDataList['trainTermValueShain']) {
                $trainingShainFlag = true;
            }
            if ($kintaiMasterDataList['パート研修期間区分'] !== $baseInformationDataList['trainTermKubunPart'] ||
                $kintaiMasterDataList['パート研修在籍期間月日区分'] !== $baseInformationDataList['trainTermUnitPart'] ||
                $kintaiMasterDataList['パート研修期間'] !== $baseInformationDataList['trainTermValuePart']) {
                $trainingPartFlag = true;
            }
            if ($kintaiMasterDataList['アルバイト研修期間区分'] !== $baseInformationDataList['trainTermKubunArbeit'] ||
                $kintaiMasterDataList['アルバイト研修在籍期間月日区分'] !== $baseInformationDataList['trainTermUnitArbeit'] ||
                $kintaiMasterDataList['アルバイト研修期間'] !== $baseInformationDataList['trainTermValueArbeit']) {
                $trainingArbeitFlag = true;
            }
        }

        /** @noinspection SqlResolve */
        $sql = <<<SQL
INSERT INTO WM_勤怠実績再計算対象社員
(
 [作成日時]
,[AspitID]
,[企業CD]
,[社員CD]
,[対象月度]
,[入力元区分]
,[再計算対象区分]
,[対象月度開始日]
,[対象月度終了日]
,[給与区分]
,[時間まるめ再計算ﾌﾗｸﾞ]
)
SELECT
  :createDatetime1
, :aspitId1
, [TMP_社員].[企業CD]
, [TMP_社員].[社員CD]
, :targetGetsudo
, 1 --勤怠基本マスタ
, :reCalculateTargetKubun
, :targetDateFrom1
, :targetDateTo1
, [TMP_社員].[給与区分]
, :timeRoundReCalculateFlag1
FROM (
{$this->createSQLReCalculateTargetShainInformation(true, $isFcChange, '', '')}
) AS TMP_社員

SQL;

        if ($countChangeFlag) {
            $sql .= ' LEFT JOIN ( ';
            $sql .= '  SELECT [M_勤怠基本_業態店舗].[企業CD] ';
            $sql .= '       , [M_勤怠基本_業態店舗].[店舗CD] ';
            $sql .= '       , CASE WHEN ISNULL([M_勤怠基本_業態店舗].[ｶｳﾝﾄ設定ﾌﾗｸﾞ], 0) <> 0 THEN 1 ELSE 0 END AS ｶｳﾝﾄ設定ﾌﾗｸﾞ ';
            $sql .= '  FROM [M_勤怠基本_業態店舗] WITH(NOLOCK) ';
            $sql .= ' ) TMP_店舗別勤怠 ';
            $sql .= ' ON [TMP_社員].[企業CD] = [TMP_店舗別勤怠].[企業CD] ';
            $sql .= ' AND [TMP_社員].[現店舗CD] = [TMP_店舗別勤怠].[店舗CD] ';
        }

        /** @noinspection SqlResolve */
        $sql .= <<<SQL

 WHERE [TMP_社員].[参照企業CD] = :kigyoCode
{$sqlShainKubun}

--B_勤怠実績締集計Fに存在しない
AND NOT EXISTS(
 SELECT *
 FROM [B_勤怠実績締集計F] WITH(NOLOCK)
 WHERE [B_勤怠実績締集計F].[企業CD]  =[TMP_社員].[企業CD]
 AND [B_勤怠実績締集計F].[社員CD] = [TMP_社員].[社員CD]
 AND [B_勤怠実績締集計F].[年月] =  :createSQLKintaiShimeTotalNengetsu
)

--B_勤怠再計算対象Fに存在しない
AND NOT EXISTS(
 SELECT *
 FROM [B_勤怠実績再計算対象] WITH(NOLOCK)
 WHERE [B_勤怠実績再計算対象].[企業CD]  =[TMP_社員].[企業CD]
 AND [B_勤怠実績再計算対象].[社員CD] = [TMP_社員].[社員CD]
 AND [B_勤怠実績再計算対象].[対象月度] = :createSQLReCalculateTargetGetsudo
 AND [B_勤怠実績再計算対象].[入力元区分] = 1
 AND [B_勤怠実績再計算対象].[時間まるめ再計算ﾌﾗｸﾞ] >= :timeRoundReCalculateFlag2 --[時間まるめ再計算ﾌﾗｸﾞ]が1の場合、0のレコードは必要なし
 AND [B_勤怠実績再計算対象].[再計算対象区分] = :createSQLReCalculateTargetReCalculateTargetKubun
)
SQL;


        if ($timeRoundReCalculateFlag === '1' ||
            $tankaRoundChangeFlag === '1' ||
            $overtimeWorkChangeFlag === '1' ||
            $midnightTimeChangeFlag === '1' ||
            $holidayShiftChangeFlag === '1' ||
            $absenceChangeFlag === '1' ||
            $holidayApplyChangeFlag === '1' ||
            $countColumnChangeFlag[0] === '1' ||
            $countColumnChangeFlag[1] === '1' ||
            $countColumnChangeFlag[2] === '1' ||
            $countColumnChangeFlag[3] === '1' ||
            $countColumnChangeFlag[4] === '1') {

            $sql .= 'AND EXISTS ';
            $sql .= ' (SELECT * ';
            $sql .= 'FROM [WM_勤怠実績再計算対象勤怠実績] WITH(NOLOCK) ';
            $sql .= 'WHERE [WM_勤怠実績再計算対象勤怠実績].[企業CD]  =[TMP_社員].[企業CD]  ';
            $sql .= 'AND [WM_勤怠実績再計算対象勤怠実績].[社員CD] = [TMP_社員].[社員CD]';
            $sql .= 'AND 作成日時 = :createDatetime2 ';
            $sql .= 'AND AspitID = :aspitId2 ';
            $sql .= 'AND 年月日 BETWEEN :targetDateFrom2 AND :targetDateTo2 ';
            $sql .= 'AND ( 1 = 0 ';
            if ($timeRoundReCalculateFlag === '1' || $tankaRoundChangeFlag === '1') {
                $sql .= ' OR 勤務区分種別 = 0  '; //出勤
            }
            if ($overtimeWorkChangeFlag === '1') {
                $sql .= ' OR 残業時間ﾌﾗｸﾞ = 1 ';
            }
            if ($midnightTimeChangeFlag === '1') {
                $sql .= ' OR 深夜時間ﾌﾗｸﾞ = 1 ';
            }
            if ($holidayShiftChangeFlag === '1') {
                $sql .= ' OR 勤務区分分類 IN (2, 3) '; //休出
            }
            if ($absenceChangeFlag === '1') {
                $sql .= ' OR (勤務区分分類 = 9  '; //欠勤
                $sql .= '  AND 給与区分 = 0) '; //月給者
            }
            if ($holidayApplyChangeFlag === '1') {
                $sql .= ' OR 勤務区分分類 IN (5, 6) '; //有休(管理あり/なし)
            }

            if ($countChangeFlag) {
                $sql .= 'OR ( 1 = 0 ';
                for ($idx = 1; $idx <= 5; $idx++) {
                    if ($countColumnChangeFlag[$idx - 1] === '1') {
                        $sql .= ' OR ｶｳﾝﾄ' . $idx . ' > 0 ';
                    }
                }
                $sql .= '   ) ';
            }
            $sql .= '  )  ';

            $sql .= ' ) ';

        }

        if ($countChangeFlag) {
            //ｶｳﾝﾄの変更があった場合
            $sql .= '    AND ISNULL([TMP_店舗別勤怠].[ｶｳﾝﾄ設定ﾌﾗｸﾞ], 0) = 0 '; //店舗で設定されていない
        }

        if ($sqlOnlyFcSettingChange) {
            $sql .= ' AND [TMP_社員].[参照企業CD] <> [TMP_社員].[企業CD] ';
        }

        if ($sqlOnlySalaryOfMonthAndDayColumnChange) {
            $sql .= ' AND [TMP_社員].[給与区分] IN (0, 1) ';
        } elseif ($sqlOnlySalaryOfMonthColumnChange) {
            $sql .= ' AND [TMP_社員].[給与区分] = 0 ';
        }

        if ($trainingShainFlag === true or $trainingPartFlag === true or $trainingArbeitFlag === true) {
            $sql .= 'AND [TMP_社員].[研修単価区分] > 1 ';
            $sql .= 'AND [TMP_社員].[研修期間設定区分] = 0 ';
            $shainKubunList = array();
            if ($trainingShainFlag === true) {
                $shainKubunList[] = '[TMP_社員].[社員区分] = 0 ';
            }
            if ($trainingPartFlag === true) {
                $shainKubunList[] = '[TMP_社員].[社員区分] = 1 ';
            }
            if ($trainingArbeitFlag === true) {
                $shainKubunList[] = '[TMP_社員].[社員区分] = 2 ';
            }
            $shainKubun = implode(' OR ', $shainKubunList);

            $sql .= 'AND ( ';
            $sql .= $shainKubun;
            $sql .= ')';
        }

        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDatetime1', $baseInformationDataList['updateDatetime']);
        $stmt->bindStrValue('aspitId1', $this->getAspitSession()->aspitId());
        $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('targetGetsudo', $getsudo);
        $stmt->bindDecValue('reCalculateTargetKubun', self::RE_CALCULATE_KUBUN_PERSONAL_COST);
        $stmt->bindStrValue('targetDateFrom1', $getsudoDate['from']);
        $stmt->bindStrValue('targetDateTo1', $getsudoDate['to']);
        if ($timeRoundReCalculateFlag === '1' ||
            $tankaRoundChangeFlag === '1' ||
            $overtimeWorkChangeFlag === '1' ||
            $midnightTimeChangeFlag === '1' ||
            $holidayShiftChangeFlag === '1' ||
            $absenceChangeFlag === '1' ||
            $holidayApplyChangeFlag === '1' ||
            $countColumnChangeFlag[0] === '1' ||
            $countColumnChangeFlag[1] === '1' ||
            $countColumnChangeFlag[2] === '1' ||
            $countColumnChangeFlag[3] === '1' ||
            $countColumnChangeFlag[4] === '1') {

            $stmt->bindStrValue('aspitId2', $this->getAspitSession()->aspitId());
            $stmt->bindStrValue('createDatetime2', $baseInformationDataList['updateDatetime']);
            $stmt->bindStrValue('targetDateFrom2', $getsudoDate['from']);
            $stmt->bindStrValue('targetDateTo2', $getsudoDate['to']);
        }

        $stmt->bindStrValue('reCalculateTargetShainInformationUpdateDatetime', $baseInformationDataList['updateDatetime']);
        $stmt->bindStrValue('reCalculateTargetShainInformationDate', $getsudoDate['from']);

        $stmt->bindStrValue('createSQLKintaiShimeTotalNengetsu', $getsudo);

        $stmt->bindStrValue('createSQLReCalculateTargetGetsudo', $getsudo);
        $stmt->bindDecValue('createSQLReCalculateTargetReCalculateTargetKubun', self::RE_CALCULATE_KUBUN_PERSONAL_COST);

        $stmt->bindDecValue('timeRoundReCalculateFlag1', $timeRoundReCalculateFlag);
        $stmt->bindDecValue('timeRoundReCalculateFlag2', $timeRoundReCalculateFlag);

        //SQL実行
        $stmt->executeSql();

    }

    /**
     * 再計算対象ワーク登録処理
     *
     * @param array  $baseInformationDataList 更新値
     * @param array  $kintaiMasterDataList    マスタ値
     * @param string $getsudo                 月度
     * @param array  $getsudoDate             'from' -> 月度開始日 'to' -> 月度終了日
     * @param bool   $isShain                 true:社員 false:PA
     * @throws AspitDatabaseException
     */
    public function insertKintaiReCalculateTrafficCost_Work(array  $baseInformationDataList,
                                                            array  $kintaiMasterDataList,
                                                            string $getsudo,
                                                            array  $getsudoDate,
                                                            bool   $isShain)
    {

        if ($kintaiMasterDataList['ＦＣ店舗設定'] !== $baseInformationDataList['fcTenpoSetting']) {
            $isFcChange = true;
        } else {
            $isFcChange = false;
        }

        if ($isShain) {
            $sqlShainKubun = ' AND [TMP_社員].[社員区分] = 0';
        } else {
            $sqlShainKubun = ' AND [TMP_社員].[社員区分] <> 0';
        }

        //マイカー交通費の項目のみ変更があった場合
        $myCarTrafficCostChangeFlag = '0';
        if ($kintaiMasterDataList['締日'] === $baseInformationDataList['shimeDayShain'] &&
            $kintaiMasterDataList['月度ﾌﾗｸﾞ'] === $baseInformationDataList['getsudoFlag'] &&
            $kintaiMasterDataList['締日PA'] === $baseInformationDataList['shimeDayPA'] &&
            $kintaiMasterDataList['月度ﾌﾗｸﾞPA'] === $baseInformationDataList['getsudoFlagPA'] &&
            $kintaiMasterDataList['ＦＣ店舗設定'] === $baseInformationDataList['fcTenpoSetting'] &&
            $kintaiMasterDataList['交通費計上'] === $baseInformationDataList['trafficCostCalculateMethod'] &&
            number_format((double)$kintaiMasterDataList['交通費上限'], 4) === number_format((double)$baseInformationDataList['trafficCostKigyoLimitSetting'], 4) &&
            ($kintaiMasterDataList['ﾏｲｶｰ交通費単価切替日'] !== $baseInformationDataList['myCarTankaChangeDate'] ||
                (double)$kintaiMasterDataList['ﾘｯﾀｰ旧単価'] !== (double)$baseInformationDataList['myCarLitterTanka'] ||
                (double)$kintaiMasterDataList['ﾘｯﾀｰ新単価'] !== (double)$baseInformationDataList['myCarLitterNewTanka'] ||
                (double)$kintaiMasterDataList['走行距離'] !== (double)$baseInformationDataList['mileagePerLiter'])) {
            $myCarTrafficCostChangeFlag = '1';
        }

        /** @noinspection SqlResolve */
        $sql = <<<SQL
INSERT INTO WM_勤怠実績再計算対象社員
(
 [作成日時]
,[AspitID]
,[企業CD]
,[社員CD]
,[対象月度]
,[入力元区分]
,[再計算対象区分]
,[対象月度開始日]
,[対象月度終了日]
,[給与区分]
)
SELECT
  :updateDatetime
, :aspitId
, [TMP_社員].[企業CD]
, [TMP_社員].[社員CD]
, :targetGetsudo
, 1 --勤怠基本マスタ
, :reCalculateTargetKubun
, :targetDateFrom
, :targetDateTo
, [TMP_社員].[給与区分]
FROM (
{$this->createSQLReCalculateTargetShainInformation(true, $isFcChange, '', '')}
) AS TMP_社員
SQL;
        if (number_format((double)$kintaiMasterDataList['交通費上限'], 4) !== number_format((double)$baseInformationDataList['trafficCostKigyoLimitSetting'], 4)) {
            //M_勤怠基本交通費.交通費変更有
            $sql .= ' LEFT JOIN ( ';
            $sql .= '  SELECT [M_勤怠基本].[企業CD] ';
            $sql .= '       , [M_勤怠基本].[企業交通費上限] ';
            $sql .= '  FROM [M_勤怠基本] WITH(NOLOCK) ';
            $sql .= ' ) TMP_交通費企業 ';
            $sql .= ' ON [TMP_社員].[参照企業CD] = [TMP_交通費企業].[企業CD] ';
            $sql .= ' LEFT JOIN ( ';
            $sql .= '  SELECT [M_勤怠基本_業態店舗].[企業CD] ';
            $sql .= '       , [M_勤怠基本_業態店舗].[店舗CD] ';
            $sql .= '       , [M_勤怠基本_業態店舗].[交通費上限] ';
            $sql .= '       , CASE WHEN ISNULL([M_勤怠基本_業態店舗].[交通費設定ﾌﾗｸﾞ], 0) <> 0 THEN 1 ELSE 0 END AS 交通費設定ﾌﾗｸﾞ ';
            $sql .= '  FROM [M_勤怠基本_業態店舗] WITH(NOLOCK) ';
            $sql .= ' ) TMP_交通費店舗 ';
            $sql .= ' ON [TMP_社員].[企業CD] = [TMP_交通費店舗].[企業CD] ';
            $sql .= ' AND [TMP_社員].[現店舗CD] = [TMP_交通費店舗].[店舗CD] ';
        }

        /** @noinspection SqlResolve */
        $sql .= <<<SQL
 WHERE [TMP_社員].[参照企業CD] = :kigyoCode
{$sqlShainKubun}

--B_勤怠実績締集計Fに存在しない
AND NOT EXISTS(
 SELECT *
 FROM [B_勤怠実績締集計F] WITH(NOLOCK)
 WHERE [B_勤怠実績締集計F].[企業CD]  =[TMP_社員].[企業CD]
 AND [B_勤怠実績締集計F].[社員CD] = [TMP_社員].[社員CD]
 AND [B_勤怠実績締集計F].[年月] =  :createSQLKintaiShimeTotalNengetsu
)

--B_勤怠再計算対象Fに存在しない
AND NOT EXISTS(
 SELECT *
 FROM [B_勤怠実績再計算対象] WITH(NOLOCK)
 WHERE [B_勤怠実績再計算対象].[企業CD]  =[TMP_社員].[企業CD]
 AND [B_勤怠実績再計算対象].[社員CD] = [TMP_社員].[社員CD]
 AND [B_勤怠実績再計算対象].[対象月度] = :createSQLReCalculateTargetGetsudo
 AND [B_勤怠実績再計算対象].[入力元区分] = 1
 AND [B_勤怠実績再計算対象].[再計算対象区分] = :createSQLReCalculateTargetReCalculateTargetKubun
)
SQL;

        //マイカー交通費項目のみ変更時
        if ($myCarTrafficCostChangeFlag === '1') {
            $sql .= ' AND [TMP_社員].交通費適用区分 = 2 ';
        }

        //ＦＣ店舗設定のみ変更があった場合
        //交通費区分が月単位に関わる項目、もしくは交通費(上限)に変更があった場合
        if ($kintaiMasterDataList['締日'] === $baseInformationDataList['shimeDayShain'] &&
            $kintaiMasterDataList['月度ﾌﾗｸﾞ'] === $baseInformationDataList['getsudoFlag'] &&
            $kintaiMasterDataList['締日PA'] === $baseInformationDataList['shimeDayPA'] &&
            $kintaiMasterDataList['月度ﾌﾗｸﾞPA'] === $baseInformationDataList['getsudoFlagPA'] &&
            $kintaiMasterDataList['出勤時間まるめ分'] === $baseInformationDataList['hasuShoriWorkStart'] &&
            $kintaiMasterDataList['退勤時間まるめ分'] === $baseInformationDataList['hasuShoriWorkEnd'] &&
            $kintaiMasterDataList['休憩時間まるめ分'] === $baseInformationDataList['hasuShoriRestTime'] &&
            $kintaiMasterDataList['ＦＣ店舗設定'] !== $baseInformationDataList['fcTenpoSetting'] &&

            $kintaiMasterDataList['ﾏｲｶｰ交通費単価切替日'] === $baseInformationDataList['myCarTankaChangeDate'] &&
            $kintaiMasterDataList['ﾘｯﾀｰ旧単価'] === $baseInformationDataList['myCarLitterTanka'] &&
            $kintaiMasterDataList['ﾘｯﾀｰ新単価'] === $baseInformationDataList['myCarLitterNewTanka'] &&
            $kintaiMasterDataList['走行距離'] === $baseInformationDataList['mileagePerLiter'] &&

            $kintaiMasterDataList['人件費適用区分'] === $baseInformationDataList['personalCostApply'] &&
            $kintaiMasterDataList['人件費まるめ区分'] === $baseInformationDataList['personalCostRound'] &&
            $kintaiMasterDataList['人件費端数'] === $baseInformationDataList['personalCostHasu'] &&
            $kintaiMasterDataList['月給計上'] === $baseInformationDataList['salaryOfMonthCalculateMethod'] &&
            $kintaiMasterDataList['交通費計上'] === $baseInformationDataList['trafficCostCalculateMethod'] &&
            number_format((double)$kintaiMasterDataList['交通費上限'], 4) === number_format((double)$baseInformationDataList['trafficCostKigyoLimitSetting'], 4)) {

            $sql .= ' AND [TMP_社員].[参照企業CD] <> [TMP_社員].[企業CD] ';
        } else {
            $sqlWork = '';

            if ($kintaiMasterDataList['締日'] !== $baseInformationDataList['shimeDayShain'] ||
                $kintaiMasterDataList['月度ﾌﾗｸﾞ'] !== $baseInformationDataList['getsudoFlag'] ||
                $kintaiMasterDataList['締日PA'] !== $baseInformationDataList['shimeDayPA'] ||
                $kintaiMasterDataList['月度ﾌﾗｸﾞPA'] !== $baseInformationDataList['getsudoFlagPA'] ||
                $kintaiMasterDataList['交通費計上'] !== $baseInformationDataList['trafficCostCalculateMethod']) {
                //交通費区分が月単位に関わる項目の変更があった場合

                $sqlWork .= '      [TMP_社員].[交通費区分] = 0 ';
            }

            if (number_format((double)$kintaiMasterDataList['交通費上限'], 4) !== number_format((double)$baseInformationDataList['trafficCostKigyoLimitSetting'], 4)) {
                //交通費(上限)の変更があった場合
                if ($sqlWork !== '') {
                    $sqlWork .= '      OR ';
                }
                $sqlWork .= '      [TMP_社員].[交通費区分] = 2 ';
                $sqlWork .= '    AND  [TMP_社員].[交通費上限] = 0 ';
                $sqlWork .= '    AND ([TMP_社員].[交通費] > 0 ';
                $sqlWork .= '      OR [TMP_社員].[新交通費] > 0 ';
                $sqlWork .= '    ) ';
                $sqlWork .= '    AND [TMP_交通費店舗].[交通費設定ﾌﾗｸﾞ] = 0 '; //店舗で設定されていない

            }
            if ($sqlWork !== '') {
                $sql .= ' AND (' . $sqlWork . ') ';
            }
        }


        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('updateDatetime', $baseInformationDataList['updateDatetime']);
        $stmt->bindStrValue('aspitId', $this->getAspitSession()->aspitId());
        $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('targetGetsudo', $getsudo);
        $stmt->bindDecValue('reCalculateTargetKubun', self::RE_CALCULATE_KUBUN_TRAFFIC_COST);
        $stmt->bindStrValue('targetDateFrom', $getsudoDate['from']);
        $stmt->bindStrValue('targetDateTo', $getsudoDate['to']);

        $stmt->bindStrValue('reCalculateTargetShainInformationUpdateDatetime', $baseInformationDataList['updateDatetime']);
        $stmt->bindStrValue('reCalculateTargetShainInformationDate', $getsudoDate['from']);

        $stmt->bindStrValue('createSQLKintaiShimeTotalNengetsu', $getsudo);

        $stmt->bindStrValue('createSQLReCalculateTargetGetsudo', $getsudo);
        $stmt->bindDecValue('createSQLReCalculateTargetReCalculateTargetKubun', self::RE_CALCULATE_KUBUN_TRAFFIC_COST);

        //SQL実行
        $stmt->executeSql();

    }

    /**
     * 再計算対象ワーク登録処理
     *
     * @param array  $dataList    ['マスタ']マスタ値 ['更新値']更新値
     * @param string $getsudo     月度
     * @param array  $getsudoDate 'from' -> 月度開始日 'to' -> 月度終了日
     * @param bool   $isShain     true:社員 false:PA
     * @throws AspitDatabaseException
     */
    public function insertKintaiReCalculatePersonalCost_WorkByTenpo(array  $dataList,
                                                                    string $getsudo,
                                                                    array  $getsudoDate,
                                                                    bool   $isShain)
    {
        if ($isShain) {
            $sqlShainKubun = ' AND [TMP_社員].[社員区分] = 0';
        } else {
            $sqlShainKubun = ' AND [TMP_社員].[社員区分] <> 0';
        }

        $countColumnChangeFlag[0] = '0';
        $countColumnChangeFlag[1] = '0';
        $countColumnChangeFlag[2] = '0';
        $countColumnChangeFlag[3] = '0';
        $countColumnChangeFlag[4] = '0';
        //ｶｳﾝﾄ項目に変更があった場合
        for ($idx = 1; $idx <= 5; $idx++) {
            if (number_format((double)$dataList['マスタ']['ｶｳﾝﾄ単価' . $idx], 4) !== number_format((double)$dataList['更新値']['ｶｳﾝﾄ単価' . $idx], 4) ||
                $dataList['マスタ']['ｶｳﾝﾄ計上区分' . $idx] !== $dataList['更新値']['ｶｳﾝﾄ計上区分' . $idx]) {
                $countColumnChangeFlag[$idx - 1] = '1';
            }
        }

        /** @noinspection SqlResolve */
        $sql = <<<SQL
INSERT INTO WM_勤怠実績再計算対象社員
(
 [作成日時]
,[AspitID]
,[企業CD]
,[社員CD]
,[対象月度]
,[入力元区分]
,[再計算対象区分]
,[対象月度開始日]
,[対象月度終了日]
,[給与区分]
,[時間まるめ再計算ﾌﾗｸﾞ]
)
SELECT
  :createDatetime1
, :aspitId1
, [TMP_社員].[企業CD]
, [TMP_社員].[社員CD]
, :targetGetsudo
, 1 --勤怠基本マスタ
, :reCalculateTargetKubun
, :targetDateFrom1
, :targetDateTo1
, [TMP_社員].[給与区分]
, :timeRoundReCalculateFlag1
FROM (
{$this->createSQLReCalculateTargetShainInformation(true, false, '', '')}
) AS TMP_社員

 WHERE [TMP_社員].[参照企業CD] = :kigyoCode
{$sqlShainKubun}

--B_勤怠実績締集計Fに存在しない
AND NOT EXISTS(
 SELECT *
 FROM [B_勤怠実績締集計F] WITH(NOLOCK)
 WHERE [B_勤怠実績締集計F].[企業CD]  =[TMP_社員].[企業CD]
 AND [B_勤怠実績締集計F].[社員CD] = [TMP_社員].[社員CD]
 AND [B_勤怠実績締集計F].[年月] =  :createSQLKintaiShimeTotalNengetsu
)

--B_勤怠再計算対象Fに存在しない
AND NOT EXISTS(
 SELECT *
 FROM [B_勤怠実績再計算対象] WITH(NOLOCK)
 WHERE [B_勤怠実績再計算対象].[企業CD]  =[TMP_社員].[企業CD]
 AND [B_勤怠実績再計算対象].[社員CD] = [TMP_社員].[社員CD]
 AND [B_勤怠実績再計算対象].[対象月度] = :createSQLReCalculateTargetGetsudo
 AND [B_勤怠実績再計算対象].[入力元区分] = 1
 AND [B_勤怠実績再計算対象].[時間まるめ再計算ﾌﾗｸﾞ] >= :timeRoundReCalculateFlag2 --[時間まるめ再計算ﾌﾗｸﾞ]が1の場合、0のレコードは必要なし
 AND [B_勤怠実績再計算対象].[再計算対象区分] = :createSQLReCalculateTargetReCalculateTargetKubun
)

SQL;

        if ($countColumnChangeFlag[0] === '1' ||
            $countColumnChangeFlag[1] === '1' ||
            $countColumnChangeFlag[2] === '1' ||
            $countColumnChangeFlag[3] === '1' ||
            $countColumnChangeFlag[4] === '1') {

            $sql .= 'AND EXISTS ';
            $sql .= ' (SELECT * ';
            $sql .= 'FROM [WM_勤怠実績再計算対象勤怠実績] WITH(NOLOCK) ';
            $sql .= 'WHERE [WM_勤怠実績再計算対象勤怠実績].[企業CD]  =[TMP_社員].[企業CD]  ';
            $sql .= 'AND [WM_勤怠実績再計算対象勤怠実績].[社員CD] = [TMP_社員].[社員CD]';
            $sql .= 'AND 作成日時 = :createDatetime2 ';
            $sql .= 'AND AspitID = :aspitId2 ';
            $sql .= 'AND 年月日 BETWEEN :targetDateFrom2 AND :targetDateTo2 ';
            $sql .= 'AND ( 1 = 0';
            $sql .= 'OR ( 1 = 0 ';
            for ($idx = 1; $idx <= 5; $idx++) {
                if ($countColumnChangeFlag[$idx - 1] === '1') {
                    $sql .= 'OR ｶｳﾝﾄ' . $idx . ' > 0 ';
                }
            }
            $sql .= '     ) ';

            $sql .= '   )  ';

            $sql .= ' ) ';
        }


        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDatetime1', $dataList['updateDatetime']);
        $stmt->bindStrValue('aspitId1', $this->getAspitSession()->aspitId());
        $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('targetGetsudo', $getsudo);
        $stmt->bindDecValue('reCalculateTargetKubun', self::RE_CALCULATE_KUBUN_PERSONAL_COST);
        $stmt->bindStrValue('targetDateFrom1', $getsudoDate['from']);
        $stmt->bindStrValue('targetDateTo1', $getsudoDate['to']);
        if ($countColumnChangeFlag[0] === '1' ||
            $countColumnChangeFlag[1] === '1' ||
            $countColumnChangeFlag[2] === '1' ||
            $countColumnChangeFlag[3] === '1' ||
            $countColumnChangeFlag[4] === '1') {

            $stmt->bindStrValue('aspitId2', $this->getAspitSession()->aspitId());
            $stmt->bindStrValue('createDatetime2', $dataList['updateDatetime']);
            $stmt->bindStrValue('targetDateFrom2', $getsudoDate['from']);
            $stmt->bindStrValue('targetDateTo2', $getsudoDate['to']);
        }

        $stmt->bindStrValue('reCalculateTargetShainInformationUpdateDatetime', $dataList['updateDatetime']);
        $stmt->bindStrValue('reCalculateTargetShainInformationDate', $getsudoDate['from']);

        $stmt->bindStrValue('createSQLKintaiShimeTotalNengetsu', $getsudo);

        $stmt->bindStrValue('createSQLReCalculateTargetGetsudo', $getsudo);
        $stmt->bindDecValue('createSQLReCalculateTargetReCalculateTargetKubun', self::RE_CALCULATE_KUBUN_PERSONAL_COST);

        $stmt->bindDecValue('timeRoundReCalculateFlag1', '0');
        $stmt->bindDecValue('timeRoundReCalculateFlag2', '0');

        //SQL実行
        $stmt->executeSql();

    }

    /**
     * 再計算対象ワーク登録処理
     *
     * @param array  $dataList    ['マスタ']マスタ値 ['更新値']更新値
     * @param string $getsudo     月度
     * @param array  $getsudoDate 'from' -> 月度開始日 'to' -> 月度終了日
     * @param bool   $isShain     true:社員 false:PA
     * @throws AspitDatabaseException
     */
    public function insertKintaiReCalculateTrafficCost_WorkByTenpo(array  $dataList,
                                                                   string $getsudo,
                                                                   array  $getsudoDate,
                                                                   bool   $isShain)
    {

        if ($isShain) {
            $sqlShainKubun = ' AND [TMP_社員].[社員区分] = 0';
        } else {
            $sqlShainKubun = ' AND [TMP_社員].[社員区分] <> 0';
        }

        /** @noinspection SqlResolve */
        $sql = <<<SQL
INSERT INTO WM_勤怠実績再計算対象社員
(
 [作成日時]
,[AspitID]
,[企業CD]
,[社員CD]
,[対象月度]
,[入力元区分]
,[再計算対象区分]
,[対象月度開始日]
,[対象月度終了日]
,[給与区分]
)
SELECT
  :updateDatetime
, :aspitId
, [TMP_社員].[企業CD]
, [TMP_社員].[社員CD]
, :targetGetsudo
, 1 --勤怠基本マスタ
, :reCalculateTargetKubun
, :targetDateFrom
, :targetDateTo
, [TMP_社員].[給与区分]
FROM (
{$this->createSQLReCalculateTargetShainInformation(true, false, '', '')}
) AS TMP_社員
SQL;
        if ($dataList['マスタ']['交通費上限'] !== $dataList['更新値']['trafficCostKigyoLimitSetting']) {
            //M_勤怠基本交通費.交通費変更有
            $sql .= ' LEFT JOIN ( ';
            $sql .= '  SELECT [M_勤怠基本].[企業CD] ';
            $sql .= '       , [M_勤怠基本].[企業交通費上限] ';
            $sql .= '  FROM [M_勤怠基本] WITH(NOLOCK) ';
            $sql .= ' ) TMP_交通費企業 ';
            $sql .= ' ON [TMP_社員].[参照企業CD] = [TMP_交通費企業].[企業CD] ';
            $sql .= ' LEFT JOIN ( ';
            $sql .= '  SELECT [M_勤怠基本_業態店舗].[企業CD] ';
            $sql .= '       , [M_勤怠基本_業態店舗].[店舗CD] ';
            $sql .= '       , [M_勤怠基本_業態店舗].[交通費上限] ';
            $sql .= '  FROM [M_勤怠基本_業態店舗] WITH(NOLOCK) ';
            $sql .= ' ) TMP_交通費店舗 ';
            $sql .= ' ON [TMP_社員].[企業CD] = [TMP_交通費店舗].[企業CD] ';
            $sql .= ' AND [TMP_社員].[現店舗CD] = [TMP_交通費店舗].[店舗CD] ';
        }

        /** @noinspection SqlResolve */
        $sql .= <<<SQL
 WHERE [TMP_社員].[参照企業CD] = :kigyoCode
{$sqlShainKubun}

--B_勤怠実績締集計Fに存在しない
AND NOT EXISTS(
 SELECT *
 FROM [B_勤怠実績締集計F] WITH(NOLOCK)
 WHERE [B_勤怠実績締集計F].[企業CD]  =[TMP_社員].[企業CD]
 AND [B_勤怠実績締集計F].[社員CD] = [TMP_社員].[社員CD]
 AND [B_勤怠実績締集計F].[年月] =  :createSQLKintaiShimeTotalNengetsu
)

--B_勤怠再計算対象Fに存在しない
AND NOT EXISTS(
 SELECT *
 FROM [B_勤怠実績再計算対象] WITH(NOLOCK)
 WHERE [B_勤怠実績再計算対象].[企業CD]  =[TMP_社員].[企業CD]
 AND [B_勤怠実績再計算対象].[社員CD] = [TMP_社員].[社員CD]
 AND [B_勤怠実績再計算対象].[対象月度] = :createSQLReCalculateTargetGetsudo
 AND [B_勤怠実績再計算対象].[入力元区分] = 1
 AND [B_勤怠実績再計算対象].[再計算対象区分] = :createSQLReCalculateTargetReCalculateTargetKubun
)
SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('updateDatetime', $dataList['updateDatetime']);
        $stmt->bindStrValue('aspitId', $this->getAspitSession()->aspitId());
        $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('targetGetsudo', $getsudo);
        $stmt->bindDecValue('reCalculateTargetKubun', self::RE_CALCULATE_KUBUN_TRAFFIC_COST);
        $stmt->bindStrValue('targetDateFrom', $getsudoDate['from']);
        $stmt->bindStrValue('targetDateTo', $getsudoDate['to']);

        $stmt->bindStrValue('reCalculateTargetShainInformationUpdateDatetime', $dataList['updateDatetime']);
        $stmt->bindStrValue('reCalculateTargetShainInformationDate', $getsudoDate['from']);

        $stmt->bindStrValue('createSQLKintaiShimeTotalNengetsu', $getsudo);

        $stmt->bindStrValue('createSQLReCalculateTargetGetsudo', $getsudo);
        $stmt->bindDecValue('createSQLReCalculateTargetReCalculateTargetKubun', self::RE_CALCULATE_KUBUN_TRAFFIC_COST);

        //SQL実行
        $stmt->executeSql();

    }

    /**
     * 社員情報取得ＳＱＬ作成
     *
     * @param bool   $fcFlag   ＦＣフラグ
     * @param bool   $fcChange ＦＣ設定変更フラグ
     * @param string $optionSelect
     * @param string $optionWhere
     * @return string
     */
    public function createSQLReCalculateTargetShainInformation(bool $fcFlag, bool $fcChange, string $optionSelect, string $optionWhere): string
    {
        $sql = '';
        $sql .= '  SELECT ';
        $sql .= '    [M_社員].[企業CD] ';
        $sql .= '  , [M_社員].[社員CD] ';
        $sql .= '  , [M_社員].[社員区分] ';
        $sql .= '  , [M_社員].[給与区分] ';
        $sql .= '  , [M_社員].[交通費区分] ';
        $sql .= '  , [M_社員].[交通費上限] ';
        $sql .= '  , [M_社員].[交通費] ';
        $sql .= '  , [M_社員].[新交通費] ';
        $sql .= '  , CASE WHEN [M_社員].[新店舗開始日] <= :reCalculateTargetShainInformationUpdateDatetime ';
        $sql .= '      THEN [M_社員].[新店舗CD] ';
        $sql .= '      ELSE [M_社員].[店舗CD] ';
        $sql .= '    END AS 現店舗CD ';
        $sql .= '  , [M_社員].[交通費適用区分] ';
        $sql .= '  , [M_社員].[研修単価区分] ';
        $sql .= '  , [M_社員].[研修期間設定区分] ';

        if ($fcFlag) {
            $sql .= '  , IsNull([M_企業修正].[企業CD], [M_店舗].[企業CD]) AS 参照企業CD ';
            $sql .= '  , [M_店舗].[業態CD] ';
        }
        if ($optionSelect <> '') {
            $sql .= $optionSelect;
        }

        $sql .= '  FROM [M_社員] WITH(NOLOCK) ';
        if ($fcFlag) {
            $sql .= '    LEFT JOIN  [M_店舗] WITH(NOLOCK) ';
            $sql .= '  ON [M_社員].[企業CD] = [M_店舗].[企業CD] ';
            $sql .= '  AND CASE WHEN [M_社員].[新店舗開始日] <= :reCalculateTargetShainInformationDate ';
            $sql .= '      THEN [M_社員].[新店舗CD] ';
            $sql .= '      ELSE [M_社員].[店舗CD] ';
            $sql .= '    END = [M_店舗].[店舗CD] ';
            $sql .= '  LEFT JOIN [M_企業修正] WITH(NOLOCK) ';
            $sql .= '  ON [M_店舗].[FCｵｰﾅｰ企業CD] = [M_企業修正].[企業CD] ';
            if ($fcChange) {
                $sql .= '      AND [M_企業修正].[FC店舗設定] = 1 '; //FC設定あり
            }
        }
        if ($optionWhere <> '') {
            $sql .= $optionWhere;
        }
        return $sql;
    }

    /**
     * [B_勤怠実績再計算対象]登録処理 人件費
     *
     * @param array  $baseInformationDataList 更新値
     * @param array  $kintaiMasterDataList    マスタ値
     * @param string $kigyoCode               企業CD
     * @return int 登録数
     * @throws AspitDatabaseException
     */
    public function insertKintaiReCalculatePersonalCost(array  $baseInformationDataList,
                                                        array  $kintaiMasterDataList,
                                                        string $kigyoCode)
    {
        /** @noinspection SqlResolve */
        $sql = <<<SQL
INSERT INTO [B_勤怠実績再計算対象]
([企業CD]
,[社員CD]
,[対象月度]
,[入力元区分]
,[再計算対象区分]
,[時間まるめ再計算ﾌﾗｸﾞ])
 SELECT
  [WM_勤怠実績再計算対象社員].[企業CD]
, [WM_勤怠実績再計算対象社員].[社員CD]
, [WM_勤怠実績再計算対象社員].[対象月度]
, [WM_勤怠実績再計算対象社員].[入力元区分]
, [WM_勤怠実績再計算対象社員].[再計算対象区分]
, [WM_勤怠実績再計算対象社員].[時間まるめ再計算ﾌﾗｸﾞ]
 FROM [WM_勤怠実績再計算対象社員] WITH(NOLOCK)
 WHERE [WM_勤怠実績再計算対象社員].[AspitID] = :aspitId
 AND [WM_勤怠実績再計算対象社員].[作成日時] = :updateDatetime
 AND [WM_勤怠実績再計算対象社員].[企業CD]   = :kigyoCode
 AND [WM_勤怠実績再計算対象社員].[入力元区分] = 1 --勤怠基本マスタ
 AND [WM_勤怠実績再計算対象社員].[再計算対象区分] = :reCalculateTargetKubun
 AND
  EXISTS (
    SELECT *
    FROM [B_勤怠実績F] WITH(NOLOCK)
    INNER JOIN [VM_勤怠基本勤務区分設定2018] WITH(NOLOCK)
    ON [VM_勤怠基本勤務区分設定2018].[企業CD]  = [B_勤怠実績F].[企業CD]
    AND [VM_勤怠基本勤務区分設定2018].[店舗CD] = [B_勤怠実績F].[店舗CD]
    AND [VM_勤怠基本勤務区分設定2018].[区分]   = [B_勤怠実績F].[勤務区分]
    WHERE [B_勤怠実績F].[企業CD]  =[WM_勤怠実績再計算対象社員].[企業CD]
    AND [B_勤怠実績F].[社員CD] = [WM_勤怠実績再計算対象社員].[社員CD]
    AND [B_勤怠実績F].[年月日] BETWEEN [WM_勤怠実績再計算対象社員].[対象月度開始日] AND [WM_勤怠実績再計算対象社員].[対象月度終了日]
    AND ([B_勤怠実績F].[実労働時間] > 0
         OR [VM_勤怠基本勤務区分設定2018].[分類] IN (5, 6, 9)) --有休、欠勤
  )
 AND
  NOT EXISTS (
    SELECT *
    FROM [B_勤怠実績再計算対象] WITH(NOLOCK)
    WHERE [B_勤怠実績再計算対象].[企業CD]  =[WM_勤怠実績再計算対象社員].[企業CD]
    AND [B_勤怠実績再計算対象].[社員CD] = [WM_勤怠実績再計算対象社員].[社員CD]
    AND [B_勤怠実績再計算対象].[対象月度] = [WM_勤怠実績再計算対象社員].[対象月度]
    AND [B_勤怠実績再計算対象].[入力元区分] = [WM_勤怠実績再計算対象社員].[入力元区分]
    AND [B_勤怠実績再計算対象].[再計算対象区分] = [WM_勤怠実績再計算対象社員].[再計算対象区分]
  )
SQL;

        //人件費適用区分のみに変更があった場合
        if ($kintaiMasterDataList['締日'] === $baseInformationDataList['shimeDayShain'] &&
            $kintaiMasterDataList['月度ﾌﾗｸﾞ'] === $baseInformationDataList['getsudoFlag'] &&
            $kintaiMasterDataList['締日PA'] === $baseInformationDataList['shimeDayPA'] &&
            $kintaiMasterDataList['月度ﾌﾗｸﾞPA'] === $baseInformationDataList['getsudoFlagPA'] &&
            $kintaiMasterDataList['出勤時間まるめ分'] === $baseInformationDataList['hasuShoriWorkStart'] &&
            $kintaiMasterDataList['退勤時間まるめ分'] === $baseInformationDataList['hasuShoriWorkEnd'] &&
            $kintaiMasterDataList['休憩時間まるめ分'] === $baseInformationDataList['hasuShoriRestTime'] &&
            $kintaiMasterDataList['ＦＣ店舗設定'] === $baseInformationDataList['fcTenpoSetting'] &&

            $kintaiMasterDataList['人件費適用区分'] !== $baseInformationDataList['personalCostApply'] &&
            $kintaiMasterDataList['人件費まるめ区分'] === $baseInformationDataList['personalCostRound'] &&
            $kintaiMasterDataList['人件費端数'] === $baseInformationDataList['personalCostHasu'] &&
            $kintaiMasterDataList['月給計上'] === $baseInformationDataList['salaryOfMonthCalculateMethod'] &&
            $kintaiMasterDataList['交通費計上'] === $baseInformationDataList['trafficCostCalculateMethod'] &&
            number_format((double)$kintaiMasterDataList['交通費上限'], 4) === number_format((double)$baseInformationDataList['trafficCostKigyoLimitSetting'], 4)) {

            $sql .= ' AND EXISTS ( ';
            $sql .= '    SELECT * ';
            $sql .= '    FROM [B_応援実績F] WITH(NOLOCK) ';
            $sql .= '    WHERE [B_応援実績F].[企業CD]  =[WM_勤怠実績再計算対象社員].[企業CD] ';
            $sql .= '    AND [B_応援実績F].[社員CD] = [WM_勤怠実績再計算対象社員].[社員CD] ';
            $sql .= '    AND [B_応援実績F].[年月日] BETWEEN [WM_勤怠実績再計算対象社員].[対象月度開始日] AND [WM_勤怠実績再計算対象社員].[対象月度終了日] ';
            $sql .= '  ) ';

        }

        //給与費区分が日給に関わる項目の変更があった場合
        if (($kintaiMasterDataList['人件費端数'] !== $baseInformationDataList['personalCostHasu'] ||
                $kintaiMasterDataList['人件費まるめ区分'] !== $baseInformationDataList['personalCostRound']) &&
            $kintaiMasterDataList['締日'] === $baseInformationDataList['shimeDayShain'] &&
            $kintaiMasterDataList['月度ﾌﾗｸﾞ'] === $baseInformationDataList['getsudoFlag'] &&
            $kintaiMasterDataList['締日PA'] === $baseInformationDataList['shimeDayPA'] &&
            $kintaiMasterDataList['月度ﾌﾗｸﾞPA'] === $baseInformationDataList['getsudoFlagPA'] &&
            $kintaiMasterDataList['出勤時間まるめ分'] === $baseInformationDataList['hasuShoriWorkStart'] &&
            $kintaiMasterDataList['退勤時間まるめ分'] === $baseInformationDataList['hasuShoriWorkEnd'] &&
            $kintaiMasterDataList['休憩時間まるめ分'] === $baseInformationDataList['hasuShoriRestTime'] &&
            $kintaiMasterDataList['ＦＣ店舗設定'] === $baseInformationDataList['fcTenpoSetting'] &&

            $kintaiMasterDataList['人件費適用区分'] !== $baseInformationDataList['personalCostApply'] &&
            $kintaiMasterDataList['月給計上'] === $baseInformationDataList['salaryOfMonthCalculateMethod'] &&
            $kintaiMasterDataList['交通費計上'] === $baseInformationDataList['trafficCostCalculateMethod'] &&
            number_format((double)$kintaiMasterDataList['交通費上限'], 4) === number_format((double)$baseInformationDataList['trafficCostKigyoLimitSetting'], 4)) {

            $sql .= ' AND ( [WM_勤怠実績再計算対象社員].[給与区分] IN (:salaryOfMonth,salaryOfHour ) ';
            $sql .= '   OR ( [WM_勤怠実績再計算対象社員].[給与区分] = :salaryOfDay';
            $sql .= '   AND EXISTS ( ';
            $sql .= '       SELECT * ';
            $sql .= '       FROM [B_応援実績F] WITH(NOLOCK) ';
            $sql .= '       WHERE [B_応援実績F].[企業CD]  =[WM_勤怠実績再計算対象社員].[企業CD] ';
            $sql .= '       AND [B_応援実績F].[社員CD] = [WM_勤怠実績再計算対象社員].[社員CD] ';
            $sql .= '       AND [B_応援実績F].[年月日] BETWEEN [WM_勤怠実績再計算対象社員].[対象月度開始日] AND [WM_勤怠実績再計算対象社員].[対象月度終了日] ';
            $sql .= '     ) ';
            $sql .= '   ) ';
            $sql .= ' ) ';

        }

        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('updateDatetime', $baseInformationDataList['updateDatetime']);
        $stmt->bindStrValue('aspitId', $this->getAspitSession()->aspitId());
        $stmt->bindDecValue('kigyoCode', $kigyoCode);
        $stmt->bindDecValue('reCalculateTargetKubun', self::RE_CALCULATE_KUBUN_PERSONAL_COST);

        if (($kintaiMasterDataList['人件費端数'] !== $baseInformationDataList['personalCostHasu'] ||
                $kintaiMasterDataList['人件費まるめ区分'] !== $baseInformationDataList['personalCostRound']) &&
            $kintaiMasterDataList['締日'] === $baseInformationDataList['shimeDayShain'] &&
            $kintaiMasterDataList['月度ﾌﾗｸﾞ'] === $baseInformationDataList['getsudoFlag'] &&
            $kintaiMasterDataList['締日PA'] === $baseInformationDataList['shimeDayPA'] &&
            $kintaiMasterDataList['月度ﾌﾗｸﾞPA'] === $baseInformationDataList['getsudoFlagPA'] &&
            $kintaiMasterDataList['出勤時間まるめ分'] === $baseInformationDataList['hasuShoriWorkStart'] &&
            $kintaiMasterDataList['退勤時間まるめ分'] === $baseInformationDataList['hasuShoriWorkEnd'] &&
            $kintaiMasterDataList['休憩時間まるめ分'] === $baseInformationDataList['hasuShoriRestTime'] &&
            $kintaiMasterDataList['ＦＣ店舗設定'] === $baseInformationDataList['fcTenpoSetting'] &&

            $kintaiMasterDataList['人件費適用区分'] !== $baseInformationDataList['personalCostApply'] &&
            $kintaiMasterDataList['月給計上'] === $baseInformationDataList['salaryOfMonthCalculateMethod'] &&
            $kintaiMasterDataList['交通費計上'] === $baseInformationDataList['trafficCostCalculateMethod'] &&
            number_format((double)$kintaiMasterDataList['交通費上限'], 4) === number_format((double)$baseInformationDataList['trafficCostKigyoLimitSetting'], 4)) {

            $stmt->bindDecValue('salaryOfMonth', self::SALARY_KUBUN_SALARY_OF_MONTH);
            $stmt->bindDecValue('salaryOfDay', self::SALARY_KUBUN_SALARY_OF_DAY);
            $stmt->bindDecValue('salaryOfHour', self::SALARY_KUBUN_SALARY_OF_HOUR);
        }

        //SQL実行
        return $stmt->executeSql();
    }

    /**
     * [B_勤怠実績再計算対象]更新処理 人件費
     *
     * @param array  $baseInformationDataList 更新値
     * @param string $kigyoCode               企業CD
     * @return int 登録数
     * @throws AspitDatabaseException
     */
    public function updateKintaiReCalculatePersonalCost(array  $baseInformationDataList,
                                                        string $kigyoCode)
    {
        /** @noinspection SqlResolve */
        $sql = <<<SQL
UPDATE [B_勤怠実績再計算対象]
SET 時間まるめ再計算ﾌﾗｸﾞ = [WM_勤怠実績再計算対象社員].[時間まるめ再計算ﾌﾗｸﾞ]
FROM [B_勤怠実績再計算対象] WITH(NOLOCK)
INNER JOIN [WM_勤怠実績再計算対象社員] WITH(NOLOCK)
ON [B_勤怠実績再計算対象].[企業CD]  =[WM_勤怠実績再計算対象社員].[企業CD]
AND [B_勤怠実績再計算対象].[社員CD] = [WM_勤怠実績再計算対象社員].[社員CD]
AND [B_勤怠実績再計算対象].[対象月度] = [WM_勤怠実績再計算対象社員].[対象月度]
AND [B_勤怠実績再計算対象].[入力元区分] = [WM_勤怠実績再計算対象社員].[入力元区分]
AND [B_勤怠実績再計算対象].[再計算対象区分] = [WM_勤怠実績再計算対象社員].[再計算対象区分]
 WHERE [WM_勤怠実績再計算対象社員].[AspitID] = :aspitId
 AND [WM_勤怠実績再計算対象社員].[作成日時] = :updateDatetime
 AND [WM_勤怠実績再計算対象社員].[企業CD]   = :kigyoCode
 AND [WM_勤怠実績再計算対象社員].[入力元区分] = 1 --勤怠基本マスタ
 AND [WM_勤怠実績再計算対象社員].[再計算対象区分] = :reCalculateTargetKubun
 AND
  EXISTS (
    SELECT *
    FROM [B_勤怠実績F] WITH(NOLOCK)
    INNER JOIN [VM_勤怠基本勤務区分設定2018] WITH(NOLOCK)
    ON [VM_勤怠基本勤務区分設定2018].[企業CD]  = [B_勤怠実績F].[企業CD]
    AND [VM_勤怠基本勤務区分設定2018].[店舗CD] = [B_勤怠実績F].[店舗CD]
    AND [VM_勤怠基本勤務区分設定2018].[区分]   = [B_勤怠実績F].[勤務区分]
    WHERE [B_勤怠実績F].[企業CD]  =[WM_勤怠実績再計算対象社員].[企業CD]
    AND [B_勤怠実績F].[社員CD] = [WM_勤怠実績再計算対象社員].[社員CD]
    AND [B_勤怠実績F].[年月日] BETWEEN [WM_勤怠実績再計算対象社員].[対象月度開始日] AND [WM_勤怠実績再計算対象社員].[対象月度終了日]
    AND ([B_勤怠実績F].[実労働時間] > 0
         OR [VM_勤怠基本勤務区分設定2018].[分類] IN (5, 6, 9)) --有休、欠勤
  )
SQL;
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('updateDatetime', $baseInformationDataList['updateDatetime']);
        $stmt->bindStrValue('aspitId', $this->getAspitSession()->aspitId());
        $stmt->bindDecValue('kigyoCode', $kigyoCode);
        $stmt->bindDecValue('reCalculateTargetKubun', self::RE_CALCULATE_KUBUN_PERSONAL_COST);

        //SQL実行
        return $stmt->executeSql();
    }

    /**
     * [B_勤怠実績再計算対象]店舗別 登録処理 人件費
     *
     * @param string $createDatetime 作成日時
     * @param string $tenpoCode      店舗CD
     * @return int 登録数
     * @throws AspitDatabaseException
     */
    public function insertKintaiReCalculatePersonalCostByTenpo(string $createDatetime, string $tenpoCode)
    {
        /** @noinspection SqlResolve */
        $sql = <<<SQL
INSERT INTO [B_勤怠実績再計算対象]
([企業CD]
,[社員CD]
,[対象月度]
,[入力元区分]
,[再計算対象区分]
,[時間まるめ再計算ﾌﾗｸﾞ])
 SELECT
  [WM_勤怠実績再計算対象社員].[企業CD]
, [WM_勤怠実績再計算対象社員].[社員CD]
, [WM_勤怠実績再計算対象社員].[対象月度]
, [WM_勤怠実績再計算対象社員].[入力元区分]
, [WM_勤怠実績再計算対象社員].[再計算対象区分]
, [WM_勤怠実績再計算対象社員].[時間まるめ再計算ﾌﾗｸﾞ]
 FROM [WM_勤怠実績再計算対象社員] WITH(NOLOCK)
 WHERE [WM_勤怠実績再計算対象社員].[AspitID] = :aspitId
 AND [WM_勤怠実績再計算対象社員].[作成日時] = :updateDatetime
 AND [WM_勤怠実績再計算対象社員].[入力元区分] = 1 --勤怠基本マスタ
 AND [WM_勤怠実績再計算対象社員].[再計算対象区分] = :reCalculateTargetKubun
 AND
  EXISTS (
    SELECT *
    FROM [B_勤怠実績F] WITH(NOLOCK)
    INNER JOIN [VM_勤怠基本勤務区分設定2018] WITH(NOLOCK)
    ON [VM_勤怠基本勤務区分設定2018].[企業CD]  = [B_勤怠実績F].[企業CD]
    AND [VM_勤怠基本勤務区分設定2018].[店舗CD] = [B_勤怠実績F].[店舗CD]
    AND [VM_勤怠基本勤務区分設定2018].[区分]   = [B_勤怠実績F].[勤務区分]
    WHERE [B_勤怠実績F].[企業CD]  =[WM_勤怠実績再計算対象社員].[企業CD]
    AND [B_勤怠実績F].[社員CD] = [WM_勤怠実績再計算対象社員].[社員CD]
    AND [B_勤怠実績F].[店舗CD] = :tenpoCode
    AND [B_勤怠実績F].[年月日] BETWEEN [WM_勤怠実績再計算対象社員].[対象月度開始日] AND [WM_勤怠実績再計算対象社員].[対象月度終了日]
    AND ([B_勤怠実績F].[実労働時間] > 0
         OR [VM_勤怠基本勤務区分設定2018].[分類] IN (5, 6, 9)) --有休、欠勤（店舗別設定のあるカウント設定、交通費上限は影響しないが、類似処理の横展開）
  )
 AND
  NOT EXISTS (
    SELECT *
    FROM [B_勤怠実績再計算対象] WITH(NOLOCK)
    WHERE [B_勤怠実績再計算対象].[企業CD]  =[WM_勤怠実績再計算対象社員].[企業CD]
    AND [B_勤怠実績再計算対象].[社員CD] = [WM_勤怠実績再計算対象社員].[社員CD]
    AND [B_勤怠実績再計算対象].[対象月度] = [WM_勤怠実績再計算対象社員].[対象月度]
    AND [B_勤怠実績再計算対象].[入力元区分] = [WM_勤怠実績再計算対象社員].[入力元区分]
    AND [B_勤怠実績再計算対象].[再計算対象区分] = [WM_勤怠実績再計算対象社員].[再計算対象区分]
  )
SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('updateDatetime', $createDatetime);
        $stmt->bindStrValue('aspitId', $this->getAspitSession()->aspitId());
        $stmt->bindDecValue('reCalculateTargetKubun', self::RE_CALCULATE_KUBUN_PERSONAL_COST);
        $stmt->bindDecValue('tenpoCode', $tenpoCode);

        //SQL実行
        return $stmt->executeSql();
    }

    /**
     * [B_勤怠実績再計算対象]登録処理 交通費
     *
     * @param array  $baseInformationDataList 更新値
     * @param string $kigyoCode               企業CD
     * @param string $tenpoCode               店舗CD
     * @return int 登録数
     * @throws AspitDatabaseException
     */
    public function insertKintaiReCalculateTrafficCost(array $baseInformationDataList, string $kigyoCode, string $tenpoCode)
    {
        /** @noinspection SqlResolve */
        $sql = <<<SQL
INSERT INTO [B_勤怠実績再計算対象]
([企業CD]
,[社員CD]
,[対象月度]
,[入力元区分]
,[再計算対象区分])
 SELECT
  [WM_勤怠実績再計算対象社員].[企業CD]
, [WM_勤怠実績再計算対象社員].[社員CD]
, [WM_勤怠実績再計算対象社員].[対象月度]
, [WM_勤怠実績再計算対象社員].[入力元区分]
, [WM_勤怠実績再計算対象社員].[再計算対象区分]
 FROM [WM_勤怠実績再計算対象社員] WITH(NOLOCK)
 WHERE [WM_勤怠実績再計算対象社員].[AspitID] = :aspitId
 AND [WM_勤怠実績再計算対象社員].[作成日時] = :updateDatetime
 AND [WM_勤怠実績再計算対象社員].[企業CD]   = :kigyoCode
 AND [WM_勤怠実績再計算対象社員].[入力元区分] = 1 --勤怠基本マスタ
 AND [WM_勤怠実績再計算対象社員].[再計算対象区分] = :reCalculateTargetKubun
 AND EXISTS (
    SELECT *
    FROM [B_勤怠実績F] WITH(NOLOCK)
    WHERE [B_勤怠実績F].[企業CD]  =[WM_勤怠実績再計算対象社員].[企業CD]
    AND [B_勤怠実績F].[社員CD] = [WM_勤怠実績再計算対象社員].[社員CD]
    AND [B_勤怠実績F].[店舗CD] = :tenpoCode
    AND [B_勤怠実績F].[年月日] BETWEEN [WM_勤怠実績再計算対象社員].[対象月度開始日] AND [WM_勤怠実績再計算対象社員].[対象月度終了日]
    AND [B_勤怠実績F].[実労働時間] > 0
  )
SQL;

        if ($tenpoCode === '0') {
            //店舗設定ではない場合、削除
            $search = 'AND [B_勤怠実績F].[店舗CD] = :tenpoCode';
            $replace = '';
            $sql = str_replace($search, $replace, $sql);
        }

        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('updateDatetime', $baseInformationDataList['updateDatetime']);
        $stmt->bindStrValue('aspitId', $this->getAspitSession()->aspitId());
        $stmt->bindDecValue('reCalculateTargetKubun', self::RE_CALCULATE_KUBUN_TRAFFIC_COST);
        $stmt->bindDecValue('kigyoCode', $kigyoCode);
        if ($tenpoCode !== '0') {
            $stmt->bindDecValue('tenpoCode', $tenpoCode);
        }

        //SQL実行
        return $stmt->executeSql();
    }

#endregion

#region 検索レイヤ

    /**
     * @param array      $criteria
     * @param PagingItem $pagingData
     * @param string     $mode
     * @return PagingItem
     * @throws AspitDatabaseException
     */
    public function selectSearchLayerPageData(array $criteria, PagingItem $pagingData, string $mode): PagingItem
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

        //SQL構築
        $sql = <<<SQL
SELECT
 [M_店舗].[企業CD]
,[M_店舗].[店舗CD]
,[M_店舗].[店舗名称]
,[M_店舗].[業態CD]
,[M_店舗].[地区CD]
,ISNULL([M_業態].[業態名称], '') AS 業態名称
,ISNULL([M_地区].[地区名称], '') AS 地区名称
,ISNULL(対象設定.設定フラグ, 0) AS 設定フラグ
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
  (SELECT 0 AS 設定フラグ, 0 AS 企業CD, 0 AS 店舗CD) AS 対象設定
 ON 対象設定.企業CD = [M_店舗].企業CD
 AND 対象設定.店舗CD = [M_店舗].店舗CD
 WHERE [M_店舗].[店舗CD] BETWEEN :tenpoSearchCodeFrom AND :tenpoSearchCodeTo
 AND [M_店舗].[店舗名称] LIKE :tenpoSearchNameLike
 AND [M_店舗].[企業CD] = :tenpoSearchKigyoCode
 AND [対象設定].[設定フラグ] IN (1, 0)
 ORDER BY
 抽出店舗.[ソート用企業]
SQL;
        switch ($criteria['displayOrder']) {
            case '1':
                $sql .= ',M_店舗.[業態CD]';
                break;
            case '2':
                $sql .= ',M_店舗.[地区CD]';
                break;
        }
        $sql .= ',抽出店舗.[店舗CD]';

        //抽出店舗　置換処理
        $search = '(SELECT 0 AS 企業CD, 0 AS 店舗CD, 0 AS 店舗区分, \'\' AS 店舗名称, 0 AS ソート用企業) AS 抽出店舗';
        $replace = '(' . $this->getSelectedTenpoSubQuery_kigyo($criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix') . ') AS 抽出店舗';
        $sql = str_replace($search, $replace, $sql);

        //検索名称　置換処理※なければ条件削除
        if ($criteria['name'] === '') {
            $sql = str_replace(' AND [M_店舗].[店舗名称] LIKE :tenpoSearchNameLike', '', $sql);
        }

        //設定対象　置換処理
        $search = '(SELECT 0 AS 設定フラグ, 0 AS 企業CD, 0 AS 店舗CD) AS 対象設定';
        $replace = '(' . $this->getTenpoSettingSubQuery($mode) . ') AS 対象設定';
        $sql = str_replace($search, $replace, $sql);

        //設定対象ありなし条件　置換処理
        $search = 'AND [対象設定].[設定フラグ] IN (1, 0)';
        switch ($criteria['settingMethod']) {
            case '1':
                $replace = 'AND ISNULL([対象設定].[設定フラグ], 0) = 1 ';
                break;
            case '2':
                $replace = 'AND ISNULL([対象設定].[設定フラグ], 0) = 0 ';
                break;
            default:
                $replace = '';
                break;
        }
        $sql = str_replace($search, $replace, $sql);
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('tenpoSearchCodeFrom', $criteria['codeFrom']);
        $stmt->bindIntValue('tenpoSearchCodeTo', $criteria['codeTo']);
        if ($criteria['name'] !== '') {
            $stmt->bindStrValue('tenpoSearchNameLike', $criteria['name']);
        }
        $this->bindSelectedTenpoValue($stmt, $criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix');
        if ($criteria['kigyoCode'] !== 0) {
            $stmt->bindIntValue('tenpoSearchKigyoCode', $criteria['kigyoCode']);
        }
        //複数項目取得
        return $stmt->selectPageData($pagingData);
    }

    /**
     * 店舗設定存在確認用サブクエリ
     *
     * @param string $mode 設定対象のモード
     * @return string
     */
    public function getTenpoSettingSubQuery(string $mode): string
    {

        $targetTableKubun = '1'; //1:[M_勤怠基本_業態店舗] 2:[M_ｼﾌﾄ基本_業態店舗]
        //・SQL構築
        $sql = ' SELECT ISNULL(';
        switch ($mode) {
            case self::TENPO_SETTING_DATE_CHANGE_SETTING:
                $sql .= ' M_勤怠基本_業態店舗.日付切替設定ﾌﾗｸﾞ ';
                break;
            case self::TENPO_SETTING_KINTAI_DATA_RETOUCH:
                $sql .= ' M_勤怠基本_業態店舗.勤怠ﾃﾞｰﾀ修正設定ﾌﾗｸﾞ ';
                break;
            case self::TENPO_SETTING_TANKA_TIME_RANGE_NAME:
                $sql .= ' M_勤怠基本_業態店舗.単価時間名称設定ﾌﾗｸﾞ ';
                break;
            case self::TENPO_SETTING_COUNT_NAME:
                $sql .= ' M_勤怠基本_業態店舗.ｶｳﾝﾄ設定ﾌﾗｸﾞ ';
                break;
            case self::TENPO_SETTING_PERSONAL_COST_DISPLAY:
                $sql .= ' M_勤怠基本_業態店舗.人件費表示設定ﾌﾗｸﾞ ';
                break;
            case self::TENPO_SETTING_TRAFFIC_COST_LIMIT:
                $sql .= ' M_勤怠基本_業態店舗.交通費設定ﾌﾗｸﾞ ';
                break;
            case self::TENPO_SETTING_REST_DAKOKU_SUPPORT:
                $sql .= ' M_勤怠基本_業態店舗.休憩打刻支援設定ﾌﾗｸﾞ ';
                break;
            case self::TENPO_SETTING_SHIFT_TIME:
                $targetTableKubun = '2'; //[M_ｼﾌﾄ基本_業態店舗]なので
                $sql .= ' M_ｼﾌﾄ基本_業態店舗.ｼﾌﾄ時間設定ﾌﾗｸﾞ ';
                break;
            case self::TENPO_SETTING_SHIFT_APPLY_SETTING:
                $targetTableKubun = '2'; //[M_ｼﾌﾄ基本_業態店舗]なので
                $sql .= ' M_ｼﾌﾄ基本_業態店舗.ｼﾌﾄ申請設定ﾌﾗｸﾞ ';
                break;
        }

        $sql .= ' , 0)  AS 設定フラグ ';
        switch ($targetTableKubun) {
            case '1':
                $sql .= '   , M_勤怠基本_業態店舗.企業CD ';
                $sql .= '   , M_勤怠基本_業態店舗.店舗CD ';
                $sql .= ' FROM M_勤怠基本_業態店舗 WITH(NOLOCK) ';
                break;
            case '2':
                $sql .= '   , M_ｼﾌﾄ基本_業態店舗.企業CD ';
                $sql .= '   , M_ｼﾌﾄ基本_業態店舗.店舗CD ';
                $sql .= ' FROM M_ｼﾌﾄ基本_業態店舗 WITH(NOLOCK) ';
                break;
        }

        return $sql;
    }


#endregion

#region 店舗別設定

    #region 取得処理

    /**
     * [M_勤怠基本_業態店舗]取得処理
     *
     * @param string $tenpoSettingMode 設定を行う対象機能
     * @param string $inputValueType   対象CDの種類(1:業態CD, 2:地区CD, 3:店舗CD)※今は店舗CDのみ
     * @param string $inputValue       対象CD ※今は店舗CDのみ
     * @return array
     * @throws AspitDatabaseException
     */
    public function selectKintaiMasterByTenpo(string $tenpoSettingMode, string $inputValueType, string $inputValue): array
    {
        $targetTableKubun = '1'; //1:[M_勤怠基本_業態店舗] 2:[M_ｼﾌﾄ基本_業態店舗]
        switch ($tenpoSettingMode) {
            case self::TENPO_SETTING_SHIFT_TIME:
            case self::TENPO_SETTING_SHIFT_APPLY_SETTING:
                $targetTableKubun = '2'; //[M_ｼﾌﾄ基本_業態店舗]
                break;
        }

        //SQL構築
        /** @noinspection SqlResolve */
        $sql = <<<SQL
SELECT
  M_企業.企業CD
, 設定対象.設定対象CD
, 設定対象.設定対象名称
, 設定対象.店舗CD
, 設定対象.業態CD
, M_勤怠基本.締日
, M_勤怠基本.締日PA
, M_勤怠基本.月度ﾌﾗｸﾞ
, M_勤怠基本.月度ﾌﾗｸﾞPA
, M_企業.年度ﾌﾗｸﾞ
{$this->createSQLTargetColumn($targetTableKubun)}
FROM M_企業 WITH(NOLOCK)
 INNER JOIN (SELECT 0 AS 企業CD, 0 AS 設定対象CD, '' AS 設定対象名称, 0 AS 店舗CD, 0 AS 業態CD) AS 設定対象
 ON 設定対象.企業CD = M_企業.企業CD
 LEFT JOIN M_店舗 WITH(NOLOCK)
 ON M_店舗.企業CD = M_企業.企業CD
 AND M_店舗.店舗CD = 設定対象.店舗CD
 LEFT JOIN M_企業修正 WITH(NOLOCK)
 ON M_企業修正.企業CD = M_店舗.FCｵｰﾅｰ企業CD
 LEFT JOIN M_勤怠基本 WITH(NOLOCK)
 ON M_勤怠基本.企業CD = CASE WHEN ISNULL(M_企業修正.ＦＣ店舗設定, 0) = 0 OR 設定対象.店舗CD = 0
                              THEN M_企業.企業CD
                              ELSE M_店舗.FCｵｰﾅｰ企業CD
                        END
 LEFT JOIN M_ｼﾌﾄ基本 WITH(NOLOCK)
 ON M_ｼﾌﾄ基本.企業CD = CASE WHEN ISNULL(M_企業修正.ＦＣ店舗設定, 0) = 0 OR 設定対象.店舗CD = 0
                              THEN M_企業.企業CD
                              ELSE M_店舗.FCｵｰﾅｰ企業CD
                        END
 LEFT JOIN M_勤怠基本_業態店舗 WITH(NOLOCK)
 ON M_勤怠基本_業態店舗.企業CD = M_企業.企業CD
 AND M_勤怠基本_業態店舗.店舗CD = 設定対象.店舗CD
 AND M_勤怠基本_業態店舗.業態CD = 設定対象.業態CD
 LEFT JOIN M_ｼﾌﾄ基本_業態店舗 WITH(NOLOCK)
 ON M_ｼﾌﾄ基本_業態店舗.企業CD = M_企業.企業CD
 AND M_ｼﾌﾄ基本_業態店舗.店舗CD = 設定対象.店舗CD
 AND M_ｼﾌﾄ基本_業態店舗.業態CD = 設定対象.業態CD

SQL;
        $search = '(SELECT 0 AS 企業CD, 0 AS 設定対象CD, \'\' AS 設定対象名称, 0 AS 店舗CD, 0 AS 業態CD) AS 設定対象';
        switch ($inputValueType) {
            case self::RECORD_TYPE_GYOTAI:
                //業態設定用 未実装
                break;
            case self::RECORD_TYPE_TENPO:
                //店舗設定 ※店舗設定の場合、業態CDは0
                $replace = '(SELECT M_店舗.企業CD AS 企業CD, M_店舗.店舗CD AS 設定対象CD, M_店舗.店舗名称 AS 設定対象名称, M_店舗.店舗CD, 0 AS 業態CD FROM M_店舗 WITH(NOLOCK) WHERE M_店舗.企業CD = :kigyoCode AND M_店舗.店舗CD = :targetCode ) AS 設定対象';
                $sql = str_replace($search, $replace, $sql);
                break;
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindDecValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindDecValue('targetCode', $inputValue);
        //複数項目取得
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseException('企業マスタ設定なし');
        }
    }

    /**
     * 各機能毎の取得項目SQL作成関数
     *
     * @param string $targetTableKubun テーブル項目区分(1:M_勤怠基本_業態店舗 2:M_ｼﾌﾄ基本_業態店舗)
     * @return string
     */
    public function createSQLTargetColumn(string $targetTableKubun): string
    {
        $sql = '';
        switch ($targetTableKubun) {
            case '1':
                //日付切替
                $sql .= ' , CASE WHEN ISNULL(M_勤怠基本_業態店舗.日付切替時刻, \'\') = \'\' THEN \'00:00\' ELSE M_勤怠基本_業態店舗.日付切替時刻 END AS 日付切替時刻 ';
                $sql .= ' , ISNULL(M_勤怠基本_業態店舗.日付切替区分, 0) AS 日付切替区分 ';
                $sql .= ' , ISNULL(M_勤怠基本_業態店舗.日付切替設定ﾌﾗｸﾞ, 0) AS 日付切替設定ﾌﾗｸﾞ ';

                $sql .= ' , CASE WHEN M_ｼﾌﾄ基本_業態店舗.ｼﾌﾄ時間設定ﾌﾗｸﾞ = 1 THEN ISNULL(M_ｼﾌﾄ基本_業態店舗.開始時間, \'\') ELSE ISNULL(M_ｼﾌﾄ基本.開始時間, \'\') END AS シフト開始時間 ';
                $sql .= ' , CASE WHEN M_ｼﾌﾄ基本_業態店舗.ｼﾌﾄ時間設定ﾌﾗｸﾞ = 1 THEN ISNULL(M_ｼﾌﾄ基本_業態店舗.終了時間, \'\') ELSE ISNULL(M_ｼﾌﾄ基本.終了時間, \'\') END AS シフト終了時間 ';
                //勤怠ﾃﾞｰﾀ修正設定
                $sql .= ' , ISNULL(M_勤怠基本_業態店舗.WEB修正区分, 0) AS 修正区分 ';
                $sql .= ' , ISNULL(M_勤怠基本_業態店舗.勤怠修正区分, 0) AS 勤怠修正区分 ';
                $sql .= ' , ISNULL(M_勤怠基本_業態店舗.勤怠ﾃﾞｰﾀ修正設定ﾌﾗｸﾞ, 0) AS 勤怠ﾃﾞｰﾀ修正設定ﾌﾗｸﾞ ';
                //単価時間名称
                $sql .= ' , ISNULL(M_勤怠基本.単価時間帯使用数, 4) AS 単価時間帯使用数 ';
                $sql .= ' , ISNULL(M_勤怠基本_業態店舗.単価時間帯1名称, \'\') AS 単価時間帯1名称 ';
                $sql .= ' , ISNULL(M_勤怠基本_業態店舗.単価時間帯2名称, \'\') AS 単価時間帯2名称 ';
                $sql .= ' , ISNULL(M_勤怠基本_業態店舗.単価時間帯3名称, \'\') AS 単価時間帯3名称 ';
                $sql .= ' , ISNULL(M_勤怠基本_業態店舗.単価時間帯4名称, \'\') AS 単価時間帯4名称 ';
                $sql .= ' , ISNULL(M_勤怠基本_業態店舗.単価時間名称設定ﾌﾗｸﾞ, 0) AS 単価時間名称設定ﾌﾗｸﾞ ';
                //ｶｳﾝﾄ設定
                $sql .= ' , ISNULL(M_勤怠基本.カウント使用数, 3) AS カウント使用数 ';
                $sql .= ' , ISNULL(M_勤怠基本_業態店舗.ｶｳﾝﾄ1名称, \'\') AS ｶｳﾝﾄ1名称 ';
                $sql .= ' , ISNULL(M_勤怠基本_業態店舗.ｶｳﾝﾄ2名称, \'\') AS ｶｳﾝﾄ2名称 ';
                $sql .= ' , ISNULL(M_勤怠基本_業態店舗.ｶｳﾝﾄ3名称, \'\') AS ｶｳﾝﾄ3名称 ';
                $sql .= ' , ISNULL(M_勤怠基本_業態店舗.ｶｳﾝﾄ4名称, \'\') AS ｶｳﾝﾄ4名称 ';
                $sql .= ' , ISNULL(M_勤怠基本_業態店舗.ｶｳﾝﾄ5名称, \'\') AS ｶｳﾝﾄ5名称 ';
                $sql .= ' , ISNULL(M_勤怠基本_業態店舗.ｶｳﾝﾄ1単価, 0) * CASE WHEN ISNULL(M_勤怠基本_業態店舗.ｶｳﾝﾄ1計上区分,0) = 0 THEN 1 ELSE -1 END AS ｶｳﾝﾄ1単価 ';
                $sql .= ' , ISNULL(M_勤怠基本_業態店舗.ｶｳﾝﾄ2単価, 0) * CASE WHEN ISNULL(M_勤怠基本_業態店舗.ｶｳﾝﾄ2計上区分,0) = 0 THEN 1 ELSE -1 END AS ｶｳﾝﾄ2単価 ';
                $sql .= ' , ISNULL(M_勤怠基本_業態店舗.ｶｳﾝﾄ3単価, 0) * CASE WHEN ISNULL(M_勤怠基本_業態店舗.ｶｳﾝﾄ3計上区分,0) = 0 THEN 1 ELSE -1 END AS ｶｳﾝﾄ3単価 ';
                $sql .= ' , ISNULL(M_勤怠基本_業態店舗.ｶｳﾝﾄ4単価, 0) * CASE WHEN ISNULL(M_勤怠基本_業態店舗.ｶｳﾝﾄ4計上区分,0) = 0 THEN 1 ELSE -1 END AS ｶｳﾝﾄ4単価 ';
                $sql .= ' , ISNULL(M_勤怠基本_業態店舗.ｶｳﾝﾄ5単価, 0) * CASE WHEN ISNULL(M_勤怠基本_業態店舗.ｶｳﾝﾄ5計上区分,0) = 0 THEN 1 ELSE -1 END AS ｶｳﾝﾄ5単価 ';
                $sql .= ' , ISNULL(M_勤怠基本_業態店舗.ｶｳﾝﾄ1計上区分, 0) AS ｶｳﾝﾄ1計上区分 ';
                $sql .= ' , ISNULL(M_勤怠基本_業態店舗.ｶｳﾝﾄ2計上区分, 0) AS ｶｳﾝﾄ2計上区分 ';
                $sql .= ' , ISNULL(M_勤怠基本_業態店舗.ｶｳﾝﾄ3計上区分, 0) AS ｶｳﾝﾄ3計上区分 ';
                $sql .= ' , ISNULL(M_勤怠基本_業態店舗.ｶｳﾝﾄ4計上区分, 0) AS ｶｳﾝﾄ4計上区分 ';
                $sql .= ' , ISNULL(M_勤怠基本_業態店舗.ｶｳﾝﾄ5計上区分, 0) AS ｶｳﾝﾄ5計上区分 ';
                $sql .= ' , ISNULL(M_勤怠基本_業態店舗.ｶｳﾝﾄ設定ﾌﾗｸﾞ, 0) AS ｶｳﾝﾄ設定ﾌﾗｸﾞ ';
                //人件費表示
                $sql .= ' , ISNULL(M_勤怠基本_業態店舗.人件費表示時給者, 1) AS 人件費表示時給者 ';
                $sql .= ' , ISNULL(M_勤怠基本_業態店舗.人件費表示日給者, 1) AS 人件費表示日給者 ';
                $sql .= ' , ISNULL(M_勤怠基本_業態店舗.人件費表示月給者, 1) AS 人件費表示月給者 ';
                $sql .= ' , ISNULL(M_勤怠基本_業態店舗.人件費表示設定ﾌﾗｸﾞ, 0) AS 人件費表示設定ﾌﾗｸﾞ ';
                //交通費上限
                $sql .= ' , ISNULL(M_勤怠基本_業態店舗.交通費上限, 0) AS 交通費上限 ';
                $sql .= ' , ISNULL(M_勤怠基本_業態店舗.交通費設定ﾌﾗｸﾞ, 0) AS 交通費設定ﾌﾗｸﾞ ';
                //休憩打刻支援
                $sql .= ' , ISNULL(M_勤怠基本_業態店舗.休憩打刻区分, 0) AS 休憩打刻区分 ';
                $sql .= ' , ISNULL(M_勤怠基本_業態店舗.休憩ﾎﾞﾀﾝ表示区分, 1) AS 休憩ﾎﾞﾀﾝ表示区分 ';
                $sql .= ' , ISNULL(M_勤怠基本_業態店舗.休憩設定時間1, 0) AS 休憩設定時間1 ';
                $sql .= ' , ISNULL(M_勤怠基本_業態店舗.休憩設定時間2, 0) AS 休憩設定時間2 ';
                $sql .= ' , ISNULL(M_勤怠基本_業態店舗.休憩打刻支援設定ﾌﾗｸﾞ, 0) AS 休憩打刻支援設定ﾌﾗｸﾞ ';

                break;
            case '2':
                //ｼﾌﾄ時間
                $sql .= ' , ISNULL(M_ｼﾌﾄ基本_業態店舗.開始時間, \'\') AS 開始時間 ';
                $sql .= ' , ISNULL(M_ｼﾌﾄ基本_業態店舗.終了時間, \'\') AS 終了時間 ';
                $sql .= ' , ISNULL(M_ｼﾌﾄ基本_業態店舗.ｼﾌﾄ時間設定ﾌﾗｸﾞ, 0) AS ｼﾌﾄ時間設定ﾌﾗｸﾞ ';

                $sql .= ' , CASE WHEN M_勤怠基本_業態店舗.日付切替設定ﾌﾗｸﾞ = 1 THEN ISNULL(M_勤怠基本_業態店舗.日付切替時刻, \'\') ELSE ISNULL(M_勤怠基本.日付切替時刻, \'\') END AS 日付切替時刻 '; //チェック用
                //ｼﾌﾄ申請
                $sql .= ' , ISNULL(M_ｼﾌﾄ基本_業態店舗.申請開始区分, 0) AS 申請開始区分 ';
                $sql .= ' , ISNULL(M_ｼﾌﾄ基本_業態店舗.申請期間区分, 0) AS 申請期間区分 ';
                $sql .= ' , ISNULL(M_ｼﾌﾄ基本_業態店舗.週初曜日, 0) AS 週初曜日 ';
                $sql .= ' , ISNULL(M_ｼﾌﾄ基本_業態店舗.ｼﾌﾄ申請締, 0) AS ｼﾌﾄ申請締 ';
                $sql .= ' , ISNULL(M_ｼﾌﾄ基本_業態店舗.ｼﾌﾄ申請締区分, 0) AS ｼﾌﾄ申請区分 ';
                $sql .= ' , ISNULL(M_ｼﾌﾄ基本_業態店舗.ｼﾌﾄ申請設定ﾌﾗｸﾞ, 0) AS ｼﾌﾄ申請設定ﾌﾗｸﾞ ';

                break;
        }

        return $sql;
    }

    #endregion

    #region 登録更新処理

    /**
     * [M_勤怠基本_業態店舗]存在チェック処理。
     * @param array $dataList 更新値
     * @return bool True : 存在する(更新する) False:存在しない(登録する)
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistsKintaiMasterByTenpo(array $dataList): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
FROM M_勤怠基本_業態店舗 WITH(NOLOCK)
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
     * [M_勤怠基本_業態店舗]更新処理
     *
     * @param array  $dataList         更新用データ
     * @param string $tenpoSettingMode 設定を行う対象機能
     * @param string $updateMode       1:update 2:delete
     * @return int 更新数
     * @throws AspitDatabaseException
     */
    public function updateKintaiMasterByTenpo(array $dataList, string $tenpoSettingMode, string $updateMode): int
    {
        $sql = <<<PARATS
UPDATE M_勤怠基本_業態店舗
SET
  ﾕｰｻﾞID = :userId
  , 更新日付 = :updateDatetime
PARATS;

        switch ($tenpoSettingMode) {
            case self::TENPO_SETTING_DATE_CHANGE_SETTING:
                $sql .= '   , 日付切替時刻 = :dateChangeTime ';
                $sql .= '   , 日付切替区分 = :dateChangeKubun ';
                $sql .= '   , 日付切替設定ﾌﾗｸﾞ = :updateMode ';
                break;
            case self::TENPO_SETTING_KINTAI_DATA_RETOUCH:
                $sql .= ' , WEB修正区分 = :webRetouchKubun ';
                $sql .= ' , 勤怠修正区分 = :kintaiRetouchKubun ';
                $sql .= ' , 勤怠ﾃﾞｰﾀ修正設定ﾌﾗｸﾞ = :updateMode ';

                break;
            case self::TENPO_SETTING_TANKA_TIME_RANGE_NAME:
                $sql .= ' , 単価時間帯1名称 = :tankaTimeRangeName1 ';
                $sql .= ' , 単価時間帯2名称 = :tankaTimeRangeName2 ';
                $sql .= ' , 単価時間帯3名称 = :tankaTimeRangeName3 ';
                $sql .= ' , 単価時間帯4名称 = :tankaTimeRangeName4 ';
                $sql .= ' , 単価時間名称設定ﾌﾗｸﾞ = :updateMode ';
                break;
            case self::TENPO_SETTING_COUNT_NAME:
                $sql .= ' , ｶｳﾝﾄ1名称 = :countName1 ';
                $sql .= ' , ｶｳﾝﾄ2名称 = :countName2 ';
                $sql .= ' , ｶｳﾝﾄ3名称 = :countName3 ';
                $sql .= ' , ｶｳﾝﾄ4名称 = :countName4 ';
                $sql .= ' , ｶｳﾝﾄ5名称 = :countName5 ';
                $sql .= ' , ｶｳﾝﾄ1単価 = :countTanka1 ';
                $sql .= ' , ｶｳﾝﾄ2単価 = :countTanka2 ';
                $sql .= ' , ｶｳﾝﾄ3単価 = :countTanka3 ';
                $sql .= ' , ｶｳﾝﾄ4単価 = :countTanka4 ';
                $sql .= ' , ｶｳﾝﾄ5単価 = :countTanka5 ';
                $sql .= ' , ｶｳﾝﾄ1計上区分 = :countCalculateMethod1 ';
                $sql .= ' , ｶｳﾝﾄ2計上区分 = :countCalculateMethod2 ';
                $sql .= ' , ｶｳﾝﾄ3計上区分 = :countCalculateMethod3 ';
                $sql .= ' , ｶｳﾝﾄ4計上区分 = :countCalculateMethod4 ';
                $sql .= ' , ｶｳﾝﾄ5計上区分 = :countCalculateMethod5 ';
                $sql .= ' , ｶｳﾝﾄ設定ﾌﾗｸﾞ = :updateMode ';
                break;
            case self::TENPO_SETTING_PERSONAL_COST_DISPLAY:
                $sql .= ' , 人件費表示時給者 = :personalCostDisplaySalaryOfHour ';
                $sql .= ' , 人件費表示日給者 = :personalCostDisplaySalaryOfDay ';
                $sql .= ' , 人件費表示月給者 = :personalCostDisplaySalaryOfMonth ';
                $sql .= ' , 人件費表示設定ﾌﾗｸﾞ = :updateMode ';
                break;
            case self::TENPO_SETTING_TRAFFIC_COST_LIMIT:
                $sql .= ' , 交通費上限 = :trafficCostLimit ';
                $sql .= ' , 交通費設定ﾌﾗｸﾞ = :updateMode ';
                break;
            case self::TENPO_SETTING_REST_DAKOKU_SUPPORT:
                $sql .= ' , 休憩打刻区分 = :restDakokuKubun ';
                $sql .= ' , 休憩ﾎﾞﾀﾝ表示区分 = :restButtonDisplayKubun ';
                $sql .= ' , 休憩設定時間1 = :restSettingTime1 ';
                $sql .= ' , 休憩設定時間2 = :restSettingTime2 ';
                $sql .= ' , 休憩打刻支援設定ﾌﾗｸﾞ = :updateMode ';
                break;
        }


        //条件句
        $sql .= ' WHERE 企業CD = :kigyoCode ';
        $sql .= '   AND 店舗CD = :tenpoCode ';
        $sql .= '   AND 業態CD = :gyotaiCode ';


        $stmt = $this->prepare($sql);
        $stmt->bindDecValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDatetime', $dataList['updateDatetime']);
        $stmt->bindDecValue('tenpoCode', $dataList['tenpoCode']);
        $stmt->bindDecValue('gyotaiCode', $dataList['gyotaiCode']);

        $stmt->bindIntValue('updateMode', $updateMode === self::TENPO_SETTING_INSERT ? '1' : '0');
        //SQL実行
        $stmt = $this->bindKintaiMasterByTenpoParameter($stmt, $dataList, $tenpoSettingMode);
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    /**
     * [M_勤怠基本_業態店舗]登録処理
     *
     * @param array  $dataList         登録用データ
     * @param string $tenpoSettingMode 設定を行う対象機能
     * @return int 登録数
     * @throws AspitDatabaseException
     */
    public function insertKintaiMasterByTenpo(array $dataList, string $tenpoSettingMode): int
    {

        $sql = '';
        $sql .= ' INSERT ';
        $sql .= ' INTO M_勤怠基本_業態店舗 ';
        $sql .= ' ( 企業CD ';
        $sql .= ' , 店舗CD ';
        $sql .= ' , 業態CD ';
        $sql .= ' , ﾕｰｻﾞID ';
        $sql .= ' , 更新日付 ';

        switch ($tenpoSettingMode) {
            case self::TENPO_SETTING_DATE_CHANGE_SETTING:
                $sql .= ' , 日付切替時刻 ';
                $sql .= ' , 日付切替区分 ';
                $sql .= ' , 日付切替設定ﾌﾗｸﾞ ';
                break;
            case self::TENPO_SETTING_KINTAI_DATA_RETOUCH:
                $sql .= ' , WEB修正区分 ';
                $sql .= ' , 勤怠修正区分 ';
                $sql .= ' , 勤怠ﾃﾞｰﾀ修正設定ﾌﾗｸﾞ ';
                break;
            case self::TENPO_SETTING_TANKA_TIME_RANGE_NAME:
                $sql .= ' , 単価時間帯1名称 ';
                $sql .= ' , 単価時間帯2名称 ';
                $sql .= ' , 単価時間帯3名称 ';
                $sql .= ' , 単価時間帯4名称 ';
                $sql .= ' , 単価時間名称設定ﾌﾗｸﾞ ';
                break;
            case self::TENPO_SETTING_COUNT_NAME:
                $sql .= ' , ｶｳﾝﾄ1名称 ';
                $sql .= ' , ｶｳﾝﾄ2名称 ';
                $sql .= ' , ｶｳﾝﾄ3名称 ';
                $sql .= ' , ｶｳﾝﾄ4名称 ';
                $sql .= ' , ｶｳﾝﾄ5名称 ';
                $sql .= ' , ｶｳﾝﾄ1単価 ';
                $sql .= ' , ｶｳﾝﾄ2単価 ';
                $sql .= ' , ｶｳﾝﾄ3単価 ';
                $sql .= ' , ｶｳﾝﾄ4単価 ';
                $sql .= ' , ｶｳﾝﾄ5単価 ';
                $sql .= ' , ｶｳﾝﾄ1計上区分 ';
                $sql .= ' , ｶｳﾝﾄ2計上区分 ';
                $sql .= ' , ｶｳﾝﾄ3計上区分 ';
                $sql .= ' , ｶｳﾝﾄ4計上区分 ';
                $sql .= ' , ｶｳﾝﾄ5計上区分 ';
                $sql .= ' , ｶｳﾝﾄ設定ﾌﾗｸﾞ ';
                break;
            case self::TENPO_SETTING_PERSONAL_COST_DISPLAY:
                $sql .= ' , 人件費表示時給者 ';
                $sql .= ' , 人件費表示日給者 ';
                $sql .= ' , 人件費表示月給者 ';
                $sql .= ' , 人件費表示設定ﾌﾗｸﾞ ';
                break;
            case self::TENPO_SETTING_TRAFFIC_COST_LIMIT:
                $sql .= ' , 交通費上限 ';
                $sql .= ' , 交通費設定ﾌﾗｸﾞ ';
                break;
            case self::TENPO_SETTING_REST_DAKOKU_SUPPORT:
                $sql .= ' , 休憩打刻区分 ';
                $sql .= ' , 休憩ﾎﾞﾀﾝ表示区分 ';
                $sql .= ' , 休憩設定時間1 ';
                $sql .= ' , 休憩設定時間2 ';
                $sql .= ' , 休憩打刻支援設定ﾌﾗｸﾞ ';
                break;
        }

        $sql .= ' ) ';


        $sql .= ' VALUES( ';
        $sql .= ' :kigyoCode ';
        $sql .= ' , :tenpoCode ';
        $sql .= ' , :gyotaiCode ';
        $sql .= ' , :userId ';
        $sql .= ' , :updateDatetime ';

        switch ($tenpoSettingMode) {
            case self::TENPO_SETTING_DATE_CHANGE_SETTING:
                $sql .= ' , :dateChangeTime ';
                $sql .= ' , :dateChangeKubun ';
                break;
            case self::TENPO_SETTING_KINTAI_DATA_RETOUCH:
                $sql .= ' , :webRetouchKubun ';
                $sql .= ' , :kintaiRetouchKubun ';
                break;
            case self::TENPO_SETTING_TANKA_TIME_RANGE_NAME:
                $sql .= ' , :tankaTimeRangeName1 ';
                $sql .= ' , :tankaTimeRangeName2 ';
                $sql .= ' , :tankaTimeRangeName3 ';
                $sql .= ' , :tankaTimeRangeName4 ';
                break;
            case self::TENPO_SETTING_COUNT_NAME:
                $sql .= ' , :countName1 ';
                $sql .= ' , :countName2 ';
                $sql .= ' , :countName3 ';
                $sql .= ' , :countName4 ';
                $sql .= ' , :countName5 ';
                $sql .= ' , :countTanka1 ';
                $sql .= ' , :countTanka2 ';
                $sql .= ' , :countTanka3 ';
                $sql .= ' , :countTanka4 ';
                $sql .= ' , :countTanka5 ';
                $sql .= ' , :countCalculateMethod1 ';
                $sql .= ' , :countCalculateMethod2 ';
                $sql .= ' , :countCalculateMethod3 ';
                $sql .= ' , :countCalculateMethod4 ';
                $sql .= ' , :countCalculateMethod5 ';
                break;
            case self::TENPO_SETTING_PERSONAL_COST_DISPLAY:
                $sql .= ' , :personalCostDisplaySalaryOfHour ';
                $sql .= ' , :personalCostDisplaySalaryOfDay ';
                $sql .= ' , :personalCostDisplaySalaryOfMonth ';
                break;
            case self::TENPO_SETTING_TRAFFIC_COST_LIMIT:
                $sql .= ' , :trafficCostLimit ';
                break;
            case self::TENPO_SETTING_REST_DAKOKU_SUPPORT:
                $sql .= ' , :restDakokuKubun ';
                $sql .= ' , :restButtonDisplayKubun ';
                $sql .= ' , :restSettingTime1 ';
                $sql .= ' , :restSettingTime2 ';
                break;
        }
        $sql .= ' , 1 '; //各フラグ用
        $sql .= ' ) ';


        $stmt = $this->prepare($sql);
        $stmt->bindDecValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDatetime', $dataList['updateDatetime']);
        $stmt->bindStrValue('tenpoCode', $dataList['tenpoCode']);
        $stmt->bindStrValue('gyotaiCode', $dataList['gyotaiCode']);

        $stmt = $this->bindKintaiMasterByTenpoParameter($stmt, $dataList, $tenpoSettingMode);

        //SQL実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    /**
     * [M_勤怠基本_業態店舗]登録更新パラメータ宣言用
     *
     * @param AspitStatement $stmt             ステートメントクラス
     * @param array          $dataList         更新値
     * @param string         $tenpoSettingMode 設定を行う対象機能
     * @return AspitStatement
     * @throws AspitDatabaseException
     */
    public function bindKintaiMasterByTenpoParameter(AspitStatement $stmt, array $dataList, string $tenpoSettingMode): AspitStatement
    {
        switch ($tenpoSettingMode) {
            case self::TENPO_SETTING_DATE_CHANGE_SETTING:
                $dateChangeTime = $dataList['dateChangeTimeHour_loadLayerDateChangeTimeSetting'] . ':' . $dataList['dateChangeTimeMinute_loadLayerDateChangeTimeSetting'];
                $stmt->bindStrValue('dateChangeTime', $dateChangeTime);
                $stmt->bindDecValue('dateChangeKubun', $dateChangeTime !== '00:00' ? $dataList['dateChangeTimeKubun_loadLayerDateChangeTimeSetting'] : '0');
                break;
            case self::TENPO_SETTING_KINTAI_DATA_RETOUCH:
                $stmt->bindDecValue('webRetouchKubun', $dataList['webRetouch_loadLayerKintaiDataRetouchSetting']);
                $stmt->bindDecValue('kintaiRetouchKubun', $dataList['shainDisplay_loadLayerKintaiDataRetouchSetting']);
                break;
            case self::TENPO_SETTING_TANKA_TIME_RANGE_NAME:
                $stmt->bindStrValue('tankaTimeRangeName1', $dataList['tankaTimeName1_loadLayerTankaTimeNameSetting']);
                $stmt->bindStrValue('tankaTimeRangeName2', $dataList['tankaTimeName2_loadLayerTankaTimeNameSetting']);
                $stmt->bindStrValue('tankaTimeRangeName3', $dataList['tankaTimeName3_loadLayerTankaTimeNameSetting']);
                $stmt->bindStrValue('tankaTimeRangeName4', $dataList['tankaTimeName4_loadLayerTankaTimeNameSetting']);
                break;
            case self::TENPO_SETTING_COUNT_NAME:
                $stmt->bindStrValue('countName1', $dataList['countTankaName1_loadLayerCountSetting']);
                $stmt->bindStrValue('countName2', $dataList['countTankaName2_loadLayerCountSetting']);
                $stmt->bindStrValue('countName3', $dataList['countTankaName3_loadLayerCountSetting']);
                $stmt->bindStrValue('countName4', $dataList['countTankaName4_loadLayerCountSetting']);
                $stmt->bindStrValue('countName5', $dataList['countTankaName5_loadLayerCountSetting']);
                $stmt->bindDecValue('countTanka1', $dataList['countTanka1_loadLayerCountSetting'] !== '' ? bcmul($dataList['countTanka1_loadLayerCountSetting'], $dataList['calculateMethodKubunCount1_loadLayerCountSetting'] === '0' ? '1' : '-1') : '0');
                $stmt->bindDecValue('countTanka2', $dataList['countTanka2_loadLayerCountSetting'] !== '' ? bcmul($dataList['countTanka2_loadLayerCountSetting'], $dataList['calculateMethodKubunCount2_loadLayerCountSetting'] === '0' ? '1' : '-1') : '0');
                $stmt->bindDecValue('countTanka3', $dataList['countTanka3_loadLayerCountSetting'] !== '' ? bcmul($dataList['countTanka3_loadLayerCountSetting'], $dataList['calculateMethodKubunCount3_loadLayerCountSetting'] === '0' ? '1' : '-1') : '0');
                $stmt->bindDecValue('countTanka4', $dataList['countTanka4_loadLayerCountSetting'] !== '' ? bcmul($dataList['countTanka4_loadLayerCountSetting'], $dataList['calculateMethodKubunCount4_loadLayerCountSetting'] === '0' ? '1' : '-1') : '0');
                $stmt->bindDecValue('countTanka5', $dataList['countTanka5_loadLayerCountSetting'] !== '' ? bcmul($dataList['countTanka5_loadLayerCountSetting'], $dataList['calculateMethodKubunCount5_loadLayerCountSetting'] === '0' ? '1' : '-1') : '0');
                $stmt->bindDecValue('countCalculateMethod1', $dataList['calculateMethodKubunCount1_loadLayerCountSetting']);
                $stmt->bindDecValue('countCalculateMethod2', $dataList['calculateMethodKubunCount2_loadLayerCountSetting']);
                $stmt->bindDecValue('countCalculateMethod3', $dataList['calculateMethodKubunCount3_loadLayerCountSetting']);
                $stmt->bindDecValue('countCalculateMethod4', $dataList['calculateMethodKubunCount4_loadLayerCountSetting']);
                $stmt->bindDecValue('countCalculateMethod5', $dataList['calculateMethodKubunCount5_loadLayerCountSetting']);
                break;
            case self::TENPO_SETTING_PERSONAL_COST_DISPLAY:
                $stmt->bindDecValue('personalCostDisplaySalaryOfHour', $dataList['salaryOfHour_loadLayerPersonalCostDisplaySetting'] ? '1' : '0');
                $stmt->bindDecValue('personalCostDisplaySalaryOfDay', $dataList['salaryOfDay_loadLayerPersonalCostDisplaySetting'] ? '1' : '0');
                $stmt->bindDecValue('personalCostDisplaySalaryOfMonth', $dataList['salaryOfMonth_loadLayerPersonalCostDisplaySetting'] ? '1' : '0');

                break;
            case self::TENPO_SETTING_TRAFFIC_COST_LIMIT:
                $stmt->bindDecValue('trafficCostLimit', $dataList['trafficCostLimit_loadLayerTrafficCostLimit'] !== '' ? $dataList['trafficCostLimit_loadLayerTrafficCostLimit'] : '0');
                break;
            case self::TENPO_SETTING_REST_DAKOKU_SUPPORT:
                $stmt->bindDecValue('restDakokuKubun', $dataList['restDakokuSupportExists_loadLayerRestDakokuSupportSetting']);
                $stmt->bindDecValue('restButtonDisplayKubun', $dataList['restButtonDisplayKubun_loadLayerRestDakokuSupportSetting']);
                if ($dataList['restDakokuSupportExists_loadLayerRestDakokuSupportSetting'] === '1') {
                    $stmt->bindDecValue('restSettingTime1', $dataList['restDakokuSupportSetting1_loadLayerRestDakokuSupportSetting']);
                    $stmt->bindDecValue('restSettingTime2', $dataList['restDakokuSupportSetting2_loadLayerRestDakokuSupportSetting']);
                } else {
                    $stmt->bindDecValue('restSettingTime1', '0');
                    $stmt->bindDecValue('restSettingTime2', '0');
                }
                break;
        }

        return $stmt;
    }


    /**
     * [M_ｼﾌﾄ基本_業態店舗]存在チェック処理。
     * @param array $dataList 更新値
     * @return bool True : 存在する(更新する) False:存在しない(登録する)
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistsShiftBaseMasterByTenpo(array $dataList): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
FROM M_ｼﾌﾄ基本_業態店舗 WITH(NOLOCK)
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
     * [M_ｼﾌﾄ基本_業態店舗]更新処理
     *
     * @param array  $dataList         更新用データ
     * @param string $tenpoSettingMode 設定を行う対象機能
     * @param string $updateMode       1:update 2:delete
     * @return int 更新数
     * @throws AspitDatabaseException
     */
    public function updateShiftBaseMasterByTenpo(array $dataList, string $tenpoSettingMode, string $updateMode): int
    {
        $sql = <<<PARATS
UPDATE M_ｼﾌﾄ基本_業態店舗
SET
  ﾕｰｻﾞID = :userId
  , 更新日付 = :updateDatetime
PARATS;

        switch ($tenpoSettingMode) {
            case self::TENPO_SETTING_SHIFT_TIME:
                $sql .= ' , 開始時間 = :shiftTimeFrom ';
                $sql .= ' , 終了時間 = :shiftTimeTo ';
                $sql .= ' , ｼﾌﾄ時間設定ﾌﾗｸﾞ = :updateMode ';
                break;
            case self::TENPO_SETTING_SHIFT_APPLY_SETTING:
                $sql .= ' , 申請開始区分 = :shiftApplyFrom ';
                $sql .= ' , 申請期間区分 = :shiftApplyTo ';
                $sql .= ' , 週初曜日 = :weekStartDay ';
                $sql .= ' , ｼﾌﾄ申請締 = :shiftApplyLimit ';
                $sql .= ' , ｼﾌﾄ申請締区分 = :shiftApplyLimitKubun ';
                $sql .= ' , ｼﾌﾄ申請設定ﾌﾗｸﾞ = :updateMode ';
                break;
        }

        //条件句
        $sql .= ' WHERE 企業CD = :kigyoCode ';
        $sql .= '   AND 店舗CD = :tenpoCode ';
        $sql .= '   AND 業態CD = :gyotaiCode ';


        $stmt = $this->prepare($sql);
        $stmt->bindDecValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDatetime', $dataList['updateDatetime']);
        $stmt->bindDecValue('tenpoCode', $dataList['tenpoCode']);
        $stmt->bindDecValue('gyotaiCode', $dataList['gyotaiCode']);

        $stmt->bindIntValue('updateMode', $updateMode === self::TENPO_SETTING_INSERT ? '1' : '0');

        //SQL実行
        $stmt = $this->bindShiftBaseMasterByTenpoParameter($stmt, $dataList, $tenpoSettingMode);
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    /**
     * [M_ｼﾌﾄ基本_業態店舗]登録処理
     *
     * @param array  $dataList         登録用データ
     * @param string $tenpoSettingMode 設定を行う対象機能
     * @return int 登録数
     * @throws AspitDatabaseException
     */
    public function insertShiftBaseMasterByTenpo(array $dataList, string $tenpoSettingMode): int
    {

        $sql = '';
        $sql .= ' INSERT ';
        $sql .= ' INTO M_ｼﾌﾄ基本_業態店舗 ';
        $sql .= ' ( 企業CD ';
        $sql .= ' , 店舗CD ';
        $sql .= ' , 業態CD ';
        $sql .= ' , ﾕｰｻﾞID ';
        $sql .= ' , 更新日付 ';

        switch ($tenpoSettingMode) {
            case self::TENPO_SETTING_SHIFT_TIME:
                $sql .= ' , 開始時間 ';
                $sql .= ' , 終了時間 ';
                $sql .= ' , ｼﾌﾄ時間設定ﾌﾗｸﾞ ';
                break;
            case self::TENPO_SETTING_SHIFT_APPLY_SETTING:
                $sql .= ' , 申請開始区分 ';
                $sql .= ' , 申請期間区分 ';
                $sql .= ' , 週初曜日 ';
                $sql .= ' , ｼﾌﾄ申請締 ';
                $sql .= ' , ｼﾌﾄ申請締区分 ';
                $sql .= ' , ｼﾌﾄ申請設定ﾌﾗｸﾞ ';
                break;
        }

        $sql .= ' ) ';


        $sql .= ' VALUES( ';
        $sql .= ' :kigyoCode ';
        $sql .= ' , :tenpoCode ';
        $sql .= ' , :gyotaiCode ';
        $sql .= ' , :userId ';
        $sql .= ' , :updateDatetime ';

        switch ($tenpoSettingMode) {
            case self::TENPO_SETTING_SHIFT_TIME:
                $sql .= ' , :shiftTimeFrom ';
                $sql .= ' , :shiftTimeTo ';
                break;
            case self::TENPO_SETTING_SHIFT_APPLY_SETTING:
                $sql .= ' , :shiftApplyFrom ';
                $sql .= ' , :shiftApplyTo ';
                $sql .= ' , :weekStartDay ';
                $sql .= ' , :shiftApplyLimit ';
                $sql .= ' , :shiftApplyLimitKubun ';
                break;
        }

        $sql .= ' , 1 '; //各フラグ用
        $sql .= ' ) ';


        $stmt = $this->prepare($sql);
        $stmt->bindDecValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDatetime', $dataList['updateDatetime']);
        $stmt->bindStrValue('tenpoCode', $dataList['tenpoCode']);
        $stmt->bindStrValue('gyotaiCode', $dataList['gyotaiCode']);
        $stmt = $this->bindShiftBaseMasterByTenpoParameter($stmt, $dataList, $tenpoSettingMode);

        //SQL実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    /**
     * [M_ｼﾌﾄ基本_業態店舗]登録更新パラメータ宣言用
     *
     * @param AspitStatement $stmt             ステートメントクラス
     * @param array          $dataList         更新値
     * @param string         $tenpoSettingMode 設定を行う対象機能
     * @return AspitStatement
     * @throws AspitDatabaseException
     */
    public function bindShiftBaseMasterByTenpoParameter(AspitStatement $stmt, array $dataList, string $tenpoSettingMode): AspitStatement
    {
        switch ($tenpoSettingMode) {
            case self::TENPO_SETTING_SHIFT_TIME:
                $stmt->bindStrValue('shiftTimeFrom', $dataList['shiftStartTimeHour_loadLayerShiftTimeSetting'] . ':' . $dataList['shiftStartTimeMinute_loadLayerShiftTimeSetting']);
                $stmt->bindStrValue('shiftTimeTo', $dataList['shiftEndTimeHour_loadLayerShiftTimeSetting'] . ':' . $dataList['shiftEndTimeMinute_loadLayerShiftTimeSetting']);
                break;
            case self::TENPO_SETTING_SHIFT_APPLY_SETTING:
                $stmt->bindDecValue('shiftApplyFrom', $dataList['shiftApplyFrom_loadLayerShiftApplySetting']);
                switch ($dataList['shiftApplyFrom_loadLayerShiftApplySetting']) {
                    case '0':
                        $stmt->bindDecValue('shiftApplyTo', $dataList['shiftApplyToNone_loadLayerShiftApplySetting']);
                        break;
                    case '1':
                    case '2':
                        $stmt->bindDecValue('shiftApplyTo', $dataList['shiftApplyToWeek_loadLayerShiftApplySetting']);
                        break;
                    case '3':
                        $stmt->bindDecValue('shiftApplyTo', $dataList['shiftApplyToMonth_loadLayerShiftApplySetting']);
                        break;
                }
                $stmt->bindDecValue('weekStartDay', $dataList['weekStartDay_loadLayerShiftApplySetting']);
                $stmt->bindDecValue('shiftApplyLimit', $dataList['applyLimit_loadLayerShiftApplySetting']);
                $stmt->bindDecValue('shiftApplyLimitKubun', $dataList['shiftApplyLimitKubun_loadLayerShiftApplySetting']);
                break;
        }

        return $stmt;
    }

    #endregion

#endregion

}
