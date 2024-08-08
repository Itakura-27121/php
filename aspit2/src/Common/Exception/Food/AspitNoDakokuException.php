<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Exception\Food;

//インポート
use App\Common\Exception\AspitException;

/**
 * 打刻失敗時の例外クラス。
 *
 * @category Exception
 * @version  Rev 24.7.29  【保守対応】V2A9-1030 タイムレコーダー打刻処理の改修の件（s-1321）・help-11995 【少し急ぎ】退勤打刻反映チェック by 吉村
 */
class AspitNoDakokuException extends AspitException
{
    public function __construct(AspitException $ex)
    {
        parent::__construct($ex->getMessage(), $ex->getCode(), $ex);
    }
}
