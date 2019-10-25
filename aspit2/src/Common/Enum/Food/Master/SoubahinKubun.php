<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum\Food\Master;

use App\Common\Enum\BaseEnumTrait;

/**
 * 相場品区分の定数クラス。
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * @version  Rev 18.12.12 No.18_041  食材マスタ関連機能改修 新規作成 by 松尾
 * @category Enum
 */
final class SoubahinKubun
{

    /* 通常品 */
    Const NORMAL = "0";
    /* 相場品（通常） */
    Const SOUBAHIN_NORMAL = "1";
    /* 相場品 */
    Const SOUBAHIN = "2";

    /**
     * 「値 => テキスト」の一覧の返却（食材マスタ画面用・※相場品（通常）を含まない）。
     *
     * 食材マスタのセレクトボックス用。
     *
     * @return array 「値 => テキスト」の一覧。
     */
    public static function getLimitedList(): array
    {
        return [
            self::NORMAL   => "",
            self::SOUBAHIN => "相場品",
        ];
    }

    /**
     * 「値 => テキスト」の一覧の返却。（相場品（通常）を含む）
     *
     * 相場品（通常）は使用しなくなったが、データ自体は存在する可能性があるため
     *
     * @return array 「値 => テキスト」の一覧。
     */
    public static function getList(): array
    {
        return [
            self::NORMAL          => "通常品",
            self::SOUBAHIN_NORMAL => "相場品（通常）",
            self::SOUBAHIN        => "相場品",
        ];
    }

    //getValueList()とgetTextList()とgetReverseList()とgetText($value)を追加
    use BaseEnumTrait;
}
