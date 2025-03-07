<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum\Food\Kintai;

/**
 * 内部管理用の打刻処理結果コードを取得するためのクラス。
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * 打刻処理だけの内部管理用なので、他の勤怠処理とは無関係。
 *
 * @category Enum
 * @version  Rev 25.3.5   V2A9-1094 勤怠打刻の反映処理改修の件（s-1357） by 吉村
 */
final class DakokuResultCode
{
    /** 正常終了 */
    const SUCCESS = '0';

    /** 二重打刻 */
    const DOUBLE_STAMPING = '3';

    /** 不正パラメータ */
    const INVALID_PARAMETER = '4';

    /** DBエラー(1) */
    const DB_ERROR_STEP_1 = '5';

    /** DBエラー(2) */
    const DB_ERROR_STEP_2 = '6';

    /** 勤怠締済 */
    const INVALID_DAKOKU_SHIME_FINISHED = '7';

    /** 勤怠確認済 */
    const INVALID_DAKOKU_CONFIRMED = '8';

    /** 非最新打刻エラー */
    const INVALID_DAKOKU_NOT_LATEST = '9';

    /** 不正な出勤打刻 */
    const INVALID_START_WORK_DAKOKU = '10';

    /** 不正な退勤打刻 */
    const INVALID_FINISH_WORK_DAKOKU = '11';

    /** まるめによる不正な退勤打刻データ */
    const INVALID_FINISH_WORK_DAKOKU_ROUNDING = '12';

    /** 事前打刻のない入店打刻 */
    const INVALID_STORE_IN_DAKOKU_WITHOUT_BEFOREHAND = '13';

    /** 出店打刻のない入店打刻 */
    const INVALID_STORE_IN_DAKOKU_WITHOUT_STORE_OUT = '14';

    /** 不正な入店打刻データ(1) ※出店店舗と同一店舗 */
    const INVALID_STORE_IN_DAKOKU_SAME_STORE = '15';

    /** 不正な入店打刻データ(2) ※出店打刻が未処理以外 */
    const INVALID_STORE_IN_DAKOKU_BAD_STORE_OUT = '16';

    /** 休憩時間の重複による入店打刻不可 */
    const INVALID_STORE_IN_DAKOKU_TIME_OVERLAP = '17';

    /** 休憩回数上限による入店打刻不可 */
    const INVALID_STORE_IN_DAKOKU_REST_COUNT_LIMIT_OVER = '18';

    /** 前回打刻と異なる店舗での休憩 */
    const INVALID_REST_DAKOKU_DIFFERENT_STORE = '19';

    /** 休憩時間の重複 */
    const INVALID_REST_DAKOKU_TIME_OVERLAP = '20';

    /** 休憩回数上限による休憩打刻不可 */
    const INVALID_REST_DAKOKU_REST_COUNT_LIMIT_OVER = '21';

    /** 対になる休憩開始打刻無し */
    const INVALID_REST_DAKOKU_WITHOUT_REST_START = '22';

    /** カウント打刻の連打 */
    const INVALID_COUNT_DAKOKU_REPEATED = '23';

    /** 前回打刻と異なる店舗での部署移動 */
    const INVALID_BUSHO_DAKOKU_DIFFERENT_STORE = '24';

    /** 出店打刻と同一店舗での部署移動 */
    const INVALID_BUSHO_DAKOKU_SAME_STORE = '25';

    /** 事前打刻のない部署移動打刻 */
    const INVALID_BUSHO_DAKOKU_WITHOUT_BEFOREHAND = '26';

    /** 不正な部署移動打刻データ */
    const INVALID_BUSHO_DAKOKU_SAME_BUSHO = '27';

    /** DBエラー(3) */
    const DB_ERROR_STEP_3 = '28';

    /** DBエラー(4) */
    const DB_ERROR_STEP_4 = '29';

    /** DBエラー(5) */
    const DB_ERROR_STEP_5 = '30';

    /** 人件費計算処理起動失敗 */
    const KICK_EXE_ERROR = '31';

}
