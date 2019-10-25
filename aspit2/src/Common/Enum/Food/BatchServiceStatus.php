<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum\Food;

//インポート
use App\Common\Enum\BaseEnumTrait;


/**
 * 帳票出力の「出力形式(日付)」について、取りうる値を取得するためのクラス。
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * @category Enum
 */
final class BatchServiceStatus
{
    /** コマンド受信前 */
    const BEFORE_SEND = '0';
    /** コマンド受信済 */
    const COMMAND_RECEIVED = '1';
    /** 外部処理開始済 */
    const EXECUTE_STARTED = '2';
    /** 外部処理終了 */
    const EXECUTE_FINISHED = '3';
    /** コマンドエラー */
    const PARAMETER_ERROR = '8';
    /** 起動失敗 */
    const EXECUTE_ERROR = '9';

    /**
     * 「値 => テキスト」の一覧の返却。
     *
     * ラジオボタンなどでHelperに渡す目的で使用可能。
     *
     * @return array 「値 => テキスト」の一覧。
     */
    public static function getList(): array
    {
        return [
            self::BEFORE_SEND      => 'コマンド受信前',
            self::COMMAND_RECEIVED => 'コマンド受信済',
            self::EXECUTE_STARTED  => '外部処理開始済',
            self::EXECUTE_FINISHED => '外部処理終了',
            self::PARAMETER_ERROR  => 'コマンドエラー',
            self::EXECUTE_ERROR    => '起動失敗',
        ];
    }

    //getValueList()とgetTextList()とgetReverseList()を追加
    use BaseEnumTrait;
}
