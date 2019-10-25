<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Exception;

//インポート
use Cake\Core\Exception\Exception AS CakeException;

/**
 * ログオンチェック失敗を示す例外クラス。
 *
 * @category Exception
 */
class SessionTimeoutException extends CakeException
{
    /** @var string ログオン画面へのURL。 */
    private $_actionUrl;

    /**
     * コンストラクタ。
     *
     * @param string $actionUrl ログオン画面へのURL。
     */
    public function __construct(string $actionUrl)
    {
        parent::__construct('ログオンチェック失敗');
        $this->_actionUrl = $actionUrl;
    }

    /**
     * ログオン画面へのURLの取得。
     *
     * @return string ログオン画面へのURL
     */
    public function getActionUrl(): string
    {
        return $this->_actionUrl;
    }
}
