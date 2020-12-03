<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Portal;

//CakePHP
use Cake\Core\Configure;
use Cake\Event\Event;

//App\Common
use App\Common\Exception\AspitException;

//App\Controller
use App\Controller\BaseAspitController;
use App\Controller\Portal\Dao\HeaderDao;
use App\Common\Enum\UserType;
use Cake\Routing\Router;
use App\Common\Utility\AspitPath;
use App\Common\Utility\Portal\PortalResponse;

/**
 * Aspitポータル基盤コントローラー。
 *
 * PHP版の暫定版。
 *
 * @category Controller
 */
abstract class BaseAspitPortalController extends BaseAspitController
{
    /** @var string プログラムCSSファイル */
    protected $programCss = '';
    /** @var string プログラムJSファイル */
    protected $programJs = '';
    /** @var string ブラウザタイトル */
    protected $browserTitle = '';
    /** @var array 画面JavaScriptの変数初期化用配列。 */
    private $jsParameters = [];

    /**
	 * {@inheritDoc}
	 * @see \Cake\Controller\Controller::__construct()
	 */
	public function __construct(\Cake\Http\ServerRequest $request = null, \Cake\Http\Response $response = null, $name = null, $eventManager = null, $components = null) {
		// TODO 自動生成されたメソッド・スタブ
		$response = new PortalResponse();

		parent::__construct($request, $response, $name, $eventManager, $components);
	}

    /**
     * Aspitポータル基盤コントローラーの初期処理。
     */
    public function initialize()
    {
        //・BaseAspitControllerの処理を呼ぶ
        parent::initialize();
        //・画面利用可否チェック無効
        $this->AspitAuth->disableAuthorizeValidator();
        Configure::write('Asset.timestamp', 'force');

        $portMap = Configure::read('Aspit.url.portMap');
        $port = $_SERVER['SERVER_PORT'];
        if (array_key_exists($port, $portMap)) {
            $base = $portMap[$port];
        } else {
            $base = Router::fullBaseUrl();
        }
        Configure::write('App.fullBaseUrl', $base);
        
        
        $this->Cookie->configKey('portal_TopDispAspitID', ['expires' => 0, 'path' => '/', 'secure' => false, 'httpOnly' => TRUE, 'encryption' => FALSE]);
        $this->Cookie->configKey('portal_TopDispUserLogon', ['expires' => 0, 'path' => '/', 'secure' => FALSE, 'httpOnly' => TRUE, 'encryption' => FALSE]);
        $this->Cookie->configKey('portal_closed_alert', ['expires' => 0, 'path' => '/', 'secure' => false, 'httpOnly' => TRUE, 'encryption' => FALSE]);
       
    }

    /**
     * ComponentのbeforeFilter()の後、Componentのstartup()の前に呼ばれる処理。
     *
     * アクションが存在しない場合でも呼ばれる。
     *
     * @param Event $event イベントオブジェクト
     * @return \Cake\Http\Response|null
     * @throws AspitException DBエラー発生時
     */
    public function beforeFilter(Event $event)
    {
    	//TODO デバッグ用コードの削除
    	//旧ﾌｧｲﾙの使用を確認したい場合は以下1行のコメントアウトを解除してください
    	//$this->viewBuilder()->setTemplatePath($this->_viewPath().'/ord');
        //・BaseAspitControllerの処理を呼ぶ（DB接続）
        return parent::beforeFilter($event);
    }

    /**
     * 画面初期表示処理用の共通処理。
     *
     * index()アクションの中で呼び出されることを想定。
     *
     * @param string $browserTitle ブラウザタイトル
     */
    protected function initializeForPortalIndex(string $browserTitle)
    {
        //・CSS・JS・ブラウザタイトル初期化
        $programSubPath = str_replace('Controller', '', substr(get_class($this), 15));
        $programAction = $this->request->getParam('action');
        $this->programCss = str_replace(DS, '/', $programSubPath.'/'.$programAction) . '.css';
        $this->programJs= str_replace(DS, '/', $programSubPath.'/'.$programAction) . '.js';
        $this->browserTitle = $browserTitle;

        //・AspitPortalViewとaspit_portalレイアウトを指定
        $this->viewBuilder()->setClassName('AspitPortal');
        $this->viewBuilder()->setLayout('aspit_portal');
    }

    /**
     * コントローラーのアクションロジックの後、ビューが描画される前に発動する Controller.beforeRender イベント中に呼ばれる。
     *
     * @param Event $event イベントオブジェクト
     * @return \Cake\Http\Response|null
     */
    public function beforeRender(Event $event)
    {
        /* @noinspection PhpUndefinedFieldInspection */
        //・ポータル基盤View変数の設定
        $this->set('programcss', $this->programCss);
        $this->set('programjs', $this->programJs);
        $this->set('revision', $this->revision);
        $this->set('browserTitle', $this->browserTitle);
        $this->set('jsParameters', $this->jsParameters);
        //・BaseAspitControllerの処理を呼ぶ
        return parent::beforeRender($event);
    }


    /**
     * 画面JavaScriptの数値変数初期化用パラメータ追加処理。
     * Foodよりコピー
     *
     * @param string $parameterName JavaScript変数名
     * @param mixed  $value         値
     */
    protected function addJsNumberParameter(string $parameterName, $value)
    {
        if ($this->validateJsParameterName($parameterName)) {
            $this->jsParameters['number'][] = ['const' => $parameterName, 'value' => $value];
        }
    }

    /**
     * JavaScript変数名の命名チェック
     * Foodよりコピー
     *
     * @param string $parameterName JavaScript変数名
     * @return bool ＮＧの場合false
     */
    private function validateJsParameterName(string $parameterName): bool
    {
        //先頭数字はＮＧ
        if (preg_match('/^\d/', $parameterName)) {
            return false;
        }
        //スペース、コンマ、疑問符、引用符はＮＧ
        if (preg_match('/[\s,\?\'"]/', $parameterName)) {
            return false;
        }
        //予約語チェック
        if (in_array($parameterName, ['abstract', 'boolean', 'break', 'byte', 'case', 'catch', 'char', 'class', 'const', 'continue', 'default', 'delete', 'do', 'double', 'else', 'extends', 'false', 'final', 'finally', 'float', 'for', 'function', 'goto', 'if', 'implements', 'import', 'in', 'instanceof', 'int', 'interface', 'long', 'native', 'new', 'null', 'package', 'private', 'protected', 'public', 'return', 'short', 'static', 'super', 'switch', 'synchronized', 'this', 'throw', 'throws', 'transient', 'true', 'try', 'typeof', 'var', 'void', 'while', 'with',])) {
            return false;
        }
        return true;
    }

    
    /**
     * 指定した文字列・ファイル名・コンテンツタイプでダウンロードさせる。
     *
     * @param string $string      ダウンロード内容の文字列。
     * @param string $fileName    ファイル名。
     * @param string $contentType コンテンツタイプ（csvなど）
     * @return Response|null|static ダウンロード用のレスポンス。
     */
    protected function getDownloadResponseByString(string $string, string $fileName, string $contentType)
    {
        $response = $this->response;
        $response = $response->withType($contentType);
        // ボディーをセット
        /* @var Response $response */
        $response = $response->withStringBody(mb_convert_encoding($string, "SJIS", "UTF-8"));
        // ダウンロードファイル名をセット
        $response = $response->withDownload($fileName);
        return $response;
    }

}
