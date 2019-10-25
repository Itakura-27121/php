<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Exception;

/**
 * 最大件数超過エラーの例外クラス。
 *
 * @category Exception
 */
class AspitRecordLimitOverException extends AspitException
{
    /**
     * コンストラクタ。
     * @param int $limit 抽出最大件数
     */
    public function __construct(int $limit)
    {
        $code = CODE_SEARCHED_RECORD_LIMIT_OVER;
        parent::__construct(getAspitMessage($code, $limit), $code);
    }
}
