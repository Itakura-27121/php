<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Component;

//インポート
use Cake\Controller\Component\CsrfComponent;
use Cake\Core\Configure;
use Cake\Event\Event;


/**
 * CakePHPのCSRFコンポーネントのカスタマイズ版。
 *
 * @category Component
 * @version  Rev 17.7.20  No.17_034 PHP共通処理 新規作成 by 吉村
 */
class AspitCsrfComponent extends CsrfComponent
{

    /** コンポーネント名 */
    public $name = 'AspitCsrf';

    /**
     * CakePHPのCsrfComponentの処理を基本とし、「無効化指定コントローラーではチェックしない」「ASPから来た場合はチェックしない」ようにカスタマイズ。
     *
     * @param \Cake\Event\Event $event Event instance.
     * @return \Cake\Http\Response|void
     */
    public function startup(Event $event)
    {
        $controller = $event->getSubject();
        /* @var \Cake\Controller\Controller $controller */
        $request = $controller->request;
        $response = $controller->response;
        $cookieName = $this->_config['cookieName'];
        $cookieData = $request->getCookie($cookieName);
        if ($cookieData) {
            /* @noinspection PhpDeprecationInspection 他に手がない */
            $request->params['_csrfToken'] = $cookieData;
        }

        if ($request->is('requested')) {
            return;
        }

        if ($request->is('get') && $cookieData === NULL) {
            $this->_setCookie($request, $response);
        }

        if (in_array(get_class($controller), Configure::read('Aspit.inner.disableControllerCsrfValidator'))) {
            //コントローラークラスがCSRFチェック無効化対象の場合はチェックしない
            return;
        }
        $referer = env('HTTP_REFERER');
        if ($referer && strContains($referer, '.asp')) {
            //ASPから来た場合はチェックしない
            return;
        }
        if ($request->is(['put', 'post', 'delete', 'patch']) || $request->getData()) {
            $this->_validateToken($request);
            /* @noinspection PhpDeprecationInspection 他に手がない */
            unset($request->data[$this->_config['field']]);
        }
    }
}
