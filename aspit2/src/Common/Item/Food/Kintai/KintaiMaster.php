<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Item\Food\Kintai;

//インポート


/**
 * [TMP_店舗別勤怠基本]のレコードデータのクラス。
 *
 * @category Item
 * @version  Rev 18.4.16  No.17_001 勤怠大改修PJ（s-682） 新規作成 by 吉村
 */
class KintaiMaster
{
    //必要ならば定数追加

    //[部署管理単位]
    /** @var string [部署管理単位]：企業単位で管理 */
    const BUSHO_KANRI_UNIT_KIGYO = '0';
    /** @var string [部署管理単位]：店舗単位で管理 */
    const BUSHO_KANRI_UNIT_TENPO = '1';

    //[時間表示方法]
    /** @var string [時間表示方法]：10進表示 */
    const TIME_DISPLAY_METHOD_TEN = '1';
    /** @var string [時間表示方法]：60進表示 */
    const TIME_DISPLAY_METHOD_SIXTY = '2';

    //[応援時間まるめ適用区分]
    /** @var string [応援時間まるめ適用区分]：出退勤まるめ適用 */
    const OUEN_ROUND_KUBUN_WORK = '1';
    /** @var string [応援時間まるめ適用区分]：休憩まるめ適用 */
    const OUEN_ROUND_KUBUN_REST = '2';

    //[勤怠応援区分]
    /** @var string [勤怠応援区分]：最新応援ﾃﾞｰﾀ優先 */
    const KINTAI_OUEN_KUBUN_OUEN_NEW = '0';
    /** @var string [勤怠応援区分]：勤怠休憩含 */
    const KINTAI_OUEN_KUBUN_KINTAI_REST = '1';
    /** @var string [勤怠応援区分]：前応援込 */
    const KINTAI_OUEN_KUBUN_OUEN_BEFORE = '2';
    /** @var string [勤怠応援区分]：後応援込 */
    const KINTAI_OUEN_KUBUN_OUEN_AFTER = '3';

    //[勤怠修正区分]
    /** @var string [勤怠修正区分]：修正可 */
    const KINTAI_MODIFY_KUBUN_MODIFIABLE = '0';
    /** @var string [勤怠修正区分]：修正不可 */
    const KINTAI_MODIFY_KUBUN_UNMODIFIABLE = '1';

    //[時間外区分]
    /** @var string [時間外区分]：人件費に含まない */
    const OVERTIME_KUBUN_NOT_INCLUDED_PERSONAL_COST = '1';
    /** @var string [時間外区分]：残業時間から計算 */
    const OVERTIME_KUBUN_OVERTIME = '2';
    /** @var string [時間外区分]：定額残業から計算 */
    const OVERTIME_KUBUN_FIXED_OVERTIME = '3';

    //[再計算区分]
    /** @var string [再計算区分]：日次 */
    const RECALCULATE_KUBUN_BY_DAY = '1';
    /** @var string [再計算区分]：リアルタイム */
    const RECALCULATE_KUBUN_REAL_TIME = '2';

    //[WEB修正区分]
    /** @var string [WEB修正区分]：全員修正可 */
    const WEB_MODIFY_KUBUN_MODIFIABLE_ALL = '0';
    /** @var string [WEB修正区分]：P/Aのみ修正可 */
    const WEB_MODIFY_KUBUN_MODIFIABLE_PA = '1';
    /** @var string [WEB修正区分]：全員修正不可 */
    const WEB_MODIFY_KUBUN_UNMODIFIABLE_ALL = '2';

    //[日付切替区分]
    /** @var string [日付切替区分]：日付切替時刻までを前日として扱う */
    const DATE_CHANGE_KUBUN_PREVIOUS_DAY = '0';
    /** @var string [日付切替区分]：日付切替時刻までを当日として扱う */
    const DATE_CHANGE_KUBUN_TODAY = '1';

    //[ｼﾌﾄ使用区分]
    /** @var string [ｼﾌﾄ使用区分]：未使用 */
    const SHIFT_USE_KUBUN_UNUSED = '0';
    /** @var string [ｼﾌﾄ使用区分]：ｼﾌﾄ2012 */
    const SHIFT_USE_KUBUN_BEFORE_2012 = '1';
    /** @var string [ｼﾌﾄ使用区分]：ｼﾌﾄ2012以降 */
    const SHIFT_USE_KUBUN_AFTER_2012 = '2';

    //[有休管理設定ﾌﾗｸﾞ]
    /** @var string [有休管理設定ﾌﾗｸﾞ]：管理しない */
    const PAID_HOLIDAY_KANRI_UNUSED = '0';
    /** @var string [有休管理設定ﾌﾗｸﾞ]：管理する(自動付与なし) */
    const PAID_HOLIDAY_KANRI_MANUAL = '1';
    /** @var string [有休管理設定ﾌﾗｸﾞ]：管理する(自動付与あり) */
    const PAID_HOLIDAY_KANRI_AUTOMATIC = '2';

    /** @var array [TMP_店舗別勤怠基本]のレコードデータ */
    private $item;

    /**
     * コンストラクタ。
     *
     * @param array $item [TMP_店舗別勤怠基本]のレコードデータ
     */
    public function __construct(array $item = [])
    {
        $item += [
            'FC企業CD'           => '',
            '締日'               => '',
            '月度ﾌﾗｸﾞ'           => '',
            '締日PA'             => '',
            '月度ﾌﾗｸﾞPA'         => '',
            '日付切替時刻'           => '',
            '日付切替区分'           => '',
            '単価時間帯1名称'         => '',
            '単価時間帯2名称'         => '',
            '単価時間帯3名称'         => '',
            '単価時間帯4名称'         => '',
            '金額計算端数'           => '',
            '出勤時間まるめ分'         => '',
            '休憩時間まるめ分'         => '',
            'WEB修正区分'          => '',
            '勤怠確認区分'           => '',
            '退勤時間設定区分'         => '',
            '人件費まるめ区分'         => '',
            '人件費適用区分'          => '',
            'ｼﾌﾄ反映ﾌﾗｸﾞ'        => '',
            'ｶｳﾝﾄ1名称'          => '',
            'ｶｳﾝﾄ2名称'          => '',
            'ｶｳﾝﾄ3名称'          => '',
            'ｶｳﾝﾄ4名称'          => '',
            'ｶｳﾝﾄ5名称'          => '',
            'ｶｳﾝﾄ1単価'          => '',
            'ｶｳﾝﾄ2単価'          => '',
            'ｶｳﾝﾄ3単価'          => '',
            'ｶｳﾝﾄ4単価'          => '',
            'ｶｳﾝﾄ5単価'          => '',
            'ｶｳﾝﾄ1計上区分'        => '',
            'ｶｳﾝﾄ2計上区分'        => '',
            'ｶｳﾝﾄ3計上区分'        => '',
            'ｶｳﾝﾄ4計上区分'        => '',
            'ｶｳﾝﾄ5計上区分'        => '',
            '本部承認区分'           => '',
            '新旧勤怠管理区分'         => '',
            '休憩打刻区分'           => '',
            '休憩ﾎﾞﾀﾝ表示区分'       => '',
            '休憩設定時間1'          => '',
            '休憩設定時間2'          => '',
            '静紋最大登録数'          => '',
            '休憩時間まるめ区分'        => '',
            '人件費表示時給者'         => '',
            '人件費表示日給者'         => '',
            '人件費表示月給者'         => '',
            '月給計上'             => '',
            '交通費計上'            => '',
            '退勤時間まるめ分'         => '',
            '研修完了時処理区分'        => '',
            '社員研修期間区分'         => '',
            '社員研修在籍期間月日区分'     => '',
            '社員研修期間'           => '',
            'ﾊﾟｰﾄ研修期間区分'       => '',
            'ﾊﾟｰﾄ研修在籍期間月日区分'   => '',
            'ﾊﾟｰﾄ研修期間'         => '',
            'ｱﾙﾊﾞｲﾄ研修期間区分'     => '',
            'ｱﾙﾊﾞｲﾄ研修在籍期間月日区分' => '',
            'ｱﾙﾊﾞｲﾄ研修期間'       => '',
            '人件費累計開始日'         => '',
            '人件費累計開始日PA'       => '',
            '交通費加算区分'          => '',
            '交通費支払元'           => '',
            '部署管理単位'           => '',
            '時間表示方法'           => '',
            '勤怠修正区分'           => '',
            '勤怠応援区分'           => '',
            '勤怠応援区分PA'         => '',
            '入社前猶予期間'          => '',
            '退社後猶予期間'          => '',
            '勤怠確認ｴﾗｰﾌﾗｸﾞ'      => '',
            '応援時間まるめ適用区分'      => '',
            '有休管理設定ﾌﾗｸﾞ'       => '',
            '単価時間帯使用数'         => '',
            'カウント使用数'          => '',
            '警告使用ﾌﾗｸﾞ'         => '',
            '再計算区分'            => '',
            '再計算時刻'            => '',
            '遅刻早退計算区分'         => '',
            '遅刻早退計算区分P'        => '',
            '遅刻早退計算区分A'        => '',
            '個人情報入力区分'         => '',
            '法定内残業区分'          => '',
            '単価まるめ区分'          => '',
            '時間外休出深夜計算順'       => '',
            '曜日計算順'            => '',
            '応援計算順'            => '',
            '月給変動単価算出区分'       => '',
            '時間外区分'            => '',
            '週40時間超過ﾌﾗｸﾞ'      => '',
            '深夜時間ﾌﾗｸﾞ'         => '',
            '休日出勤ﾌﾗｸﾞ'         => '',
            '欠勤適用ﾌﾗｸﾞ'         => '',
            '休暇適用ﾌﾗｸﾞ'         => '',
            '調整人件費使用数'         => '',
            '調整人件費1名称'         => '',
            '調整人件費2名称'         => '',
            '調整人件費3名称'         => '',
            '交通費上限'            => '',
            '手当1名称'            => '',
            '手当2名称'            => '',
            '手当3名称'            => '',
            '手当4名称'            => '',
            '手当5名称'            => '',
            '控除1名称'            => '',
            '控除2名称'            => '',
            '控除3名称'            => '',
            '控除4名称'            => '',
            '控除5名称'            => '',
            'ﾏｲｶｰ交通費単価切替日'     => '',
            'ﾘｯﾀｰ旧単価'          => '',
            'ﾘｯﾀｰ新単価'          => '',
            '走行距離'             => '',
            '研修終了通知ﾌﾗｸﾞ'       => '',
            '打刻まるめ区分'          => '',
            '出力時間区分'           => '',
            '分析時間単位'           => '',
            '開始時間'             => '',
            '終了時間'             => '',
            '単価1時間'            => '',
            '単価2時間'            => '',
            '単価3時間'            => '',
            '単価4時間'            => '',
            '必要人数区分'           => '',
            '申請開始区分'           => '',
            '申請期間区分'           => '',
            '週初曜日'             => '',
            'ｺﾒﾝﾄ入力方法'         => '',
            'ﾒｰﾙﾊﾟｽﾜｰﾄﾞ'       => '',
            'ｼﾌﾄ申請締'           => '',
            'ｼﾌﾄ申請締区分'         => '',
        ];
        $this->item = $item;
    }

    /**
     * [TMP_店舗別勤怠基本]の汎用getter
     *
     * @param string $colName [TMP_店舗別勤怠基本]の項目名
     * @return string $colNameで指定された項目の値
     */
    public function getByColName(string $colName): string
    {
        return $this->item[$colName];
    }

    //region 個別のgetterが必要な場合こんな感じ
    //（必要に応じて判定処理などを行うメソッドを実装してもよい）
//    /**
//     * @return string 日付切替時刻
//     */
//    public function getSwitchTime(): string
//    {
//        return $this->item['日付切替時刻'];
//    }
    //endregion

}