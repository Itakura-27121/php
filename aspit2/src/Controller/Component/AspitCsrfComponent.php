<?php
/**
 * Aspit
 * @noinspection PhpDeprecationInspection CsrfComponentが非推奨なのでいずれ差し替えを考える必要あり
 */
declare(strict_types=1);

namespace App\Controller\Component;

//インポート

use Cake\Controller\Component\CsrfComponent;
use Cake\Controller\Controller;
use Cake\Core\Configure;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * CakePHPのCSRFコンポーネントのカスタマイズ版。
 *
 * @category Component
 * @version  Rev 17.7.20  No.17_034 PHP共通処理 新規作成 by 吉村
 * @version  Rev 20.2.12  No.80 ＰＨＰバージョンアップ対応（検証フェーズ） CakePHP3.7移行対応 by 吉村
 * @noinspection PhpDeprecationInspection CsrfComponentが非推奨なのでいずれ差し替えを考える必要あり。
 */
class AspitCsrfComponent extends CsrfComponent
{

    /** コンポーネント名 */
    public $name = 'AspitCsrf';

    /**
     * CakePHPのCsrfComponentの処理を基本とし、「無効化指定コントローラーではチェックしない」「ASPから来た場合はチェックしない」ようにカスタマイズ。
     *
     * @param Event $event Event instance.
     * @return Response|void
     */
    public function startup(Event $event)
    {
        /** @var Controller $controller */
        $controller = $event->getSubject();
        $request = $controller->getRequest();
        $response = $controller->getResponse();
        $cookieName = $this->_config['cookieName'];

        $cookieData = $request->getCookie($cookieName);
        if ($cookieData) {
            $request = $request->withParam('_csrfToken', $cookieData);
        }

        if ($request->is('requested')) {
            $controller->setRequest($request);

            return;
        }

        if ($request->is('get') && $cookieData === null) {
            list($request, $response) = $this->_setCookie($request, $response);
            $controller->setResponse($response);
        }
        if (in_array(get_class($controller), Configure::read('Aspit.inner.disableControllerCsrfValidator'))) {
            //コントローラークラスがCSRFチェック無効化対象の場合はチェックしない
            $controller->setRequest($request);
            return;
        }
        $referer = env('HTTP_REFERER');
        if ($referer && strContains($referer, '.asp')) {
            //ASPから来た場合はチェックしない
            $controller->setRequest($request);
            return;
        }
        if ($request->is(['put', 'post', 'delete', 'patch']) || $request->getData()) {
            $this->_validateToken($request);
            $request = $request->withoutData($this->_config['field']);
        }
        $controller->setRequest($request);
    }
}
