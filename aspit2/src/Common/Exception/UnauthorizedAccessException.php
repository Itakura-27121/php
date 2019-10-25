<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Exception;

//インポート
use Cake\Core\Exception\Exception AS CakeException;

/**
 * 画面使用不可を示す例外クラス。
 *
 * @category Exception
 */
class UnauthorizedAccessException extends CakeException
{
    /** @var string ポータル画面へのURL。 */
    private $_actionUrl;

    /**
     * コンストラクタ。
     *
     * @param string $actionUrl ポータル画面へのURL。
     */
    public function __construct(string $actionUrl)
    {
        parent::__construct('使用不可画面呼出エラー');
        $this->_actionUrl = $actionUrl;
    }

    /**
     * メニュー画面へのURLの取得。
     *
     * @return string メニュー画面へのURL
     */
    public function getActionUrl(): string
    {
        return $this->_actionUrl;
    }
}
