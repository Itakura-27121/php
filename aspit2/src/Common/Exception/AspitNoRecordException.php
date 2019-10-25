<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Exception;

/**
 * データ無しエラーの例外クラス。
 *
 * @category Exception
 */
class AspitNoRecordException extends AspitException
{
    /**
     * コンストラクタ。
     */
    public function __construct()
    {
        $code = CODE_NO_RECORD;
        parent::__construct(getAspitMessage($code), $code);
    }
}
