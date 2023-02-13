<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller;

//インポート
use App\Common\Enum\Device;
use App\Common\Exception\AspitException;
use App\Common\Exception\LogonInitializeException;
use App\Common\Item\AspitSession;
use App\Common\Utility\AspitPath;
use App\Common\Utility\BookmarkEncoder;
use App\Controller\Logon\Dao\LogonDao;
use Cake\Core\Configure;
use Cake\Event\Event;


/**
 * ログオン画面コントローラー。
 *
 * PHP版の暫定版。
 * URL:/ASPIT_BASE/logon/ と対応
 *
 * @category Controller
 * @version  Rev 17.7.20  No.17_034 PHP共通処理 新規作成 by 吉村
 */
class LogonController extends BaseAspitController
{
    /** Revision。 */
    const REVISION = '17.7.20';

    /**
     * 初期処理
     */
    public function initialize()
    {
        //・BaseAspitControllerの処理を呼ぶ
        parent::initialize();
        //画面Revisionの設定
        $this->revision = self::REVISION;

        //・ログオンチェック無効・画面利用可否チェック無効
        $this->AspitAuth->disableLogonValidator();
        $this->AspitAuth->disableAuthorizeValidator();
        
        
    }

    /**
     * ComponentのbeforeFilter()の後、Componentのstartup()の前に呼ばれる処理。
     *
     * アクションが存在しない場合でも呼ばれる。
     *
     * @param Event $event イベントオブジェクト
     * @return \Cake\Http\Response|null
     * @see BaseAspitController
     *
     */
    public function beforeFilter(Event $event)
    {
        try {
            //・BaseAspitControllerの処理を呼ぶ（DB接続）
            return parent::beforeFilter($event);
        } catch (AspitException $e) {
            //ログオン画面エラー用のページを表示する
            throw new LogonInitializeException('データベースエラー(管理者に問い合わせてください)', 0, $e);
        } catch (\PDOException $e) {
            //ログオン画面エラー用のページを表示する
            throw new LogonInitializeException('データベースエラー(管理者に問い合わせてください)', 0, $e);
        }
    }

    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/logon/index で呼ばれる
     */
    public function index()
    {

        try {
        	Configure::write('Asset.timestamp', 'force');
            $this->logger->debug('LogonController->index：ログオン画面初期表示');
            //・証明書チェック済みかチェック
            if (!$this->AspitAuth->clientCheck($this->request->getData('client_check'))) {
                // 証明書チェックＵＲＬへリダイレクト
                $this->redirect(AspitPath::getClientCheckUrl());
                return;
            }
            $session = $this->request->session();
            if (!$session->started()) {
                $this->logger->debug('LogonController->index：$session->start()');
                $session->start();
            }
            $dao = new LogonDao($this);
            //・ドメインクッキーからAspitID取得
            $aspitID = $this->Cookie->read($this->AspitAuth::COOKIE_ASPIT_ID);
            //・ドメインクッキーのAspitIDクリア
            $this->Cookie->write($this->AspitAuth::COOKIE_ASPIT_ID, '');
            $errorMessage = $this->AspitAuth->getResultMessage($aspitID . '');
            //デバイス情報取得
            $userAgent = env('HTTP_USER_AGENT');
            if ($userAgent) {
                $clientDeviceNumber = $dao->selectAndGetDeviceNumber($userAgent);
            } else {
                $clientDeviceNumber = Device::PC;
            }
            $aspitSession = new AspitSession($this->request->session());
            $aspitSession->setDeviceNumber((string)$clientDeviceNumber);
            //ブラウザ情報取得
            $browserInfo = $this->getBrowserInfo();
            //メンテナンスメッセージ取得
            $maintenance = $dao->selectMaintenanceMessage();
            if ($maintenance) {
                $logonForm = NULL;
            } else {
                //・簡単ログオンブックマーク対応
                $logonForm = BookmarkEncoder::decode('' . $this->request->getData('kuValue'));
                //・メンテナンスメッセージ取得
                $maintenance = $dao->selectNormalMessage();
            }
            //・AspitLogonViewを指定
            $this->viewBuilder()->setClassName('AspitLogon');
            
            // 動作確認画面処理
            $userAgent = $this->request->getHeaderLine('User-Agent');
            
            $dao = new \App\Controller\Portal\Dao\Logon\LogonDao($this);
            
            $browser = $this->getSimpleBrowserInfo($userAgent);
            $deviceInfo = $this->getSimpleDeviceInfo($userAgent);
            if(!in_array($deviceInfo['name'], ['Android', 'iPhone', 'iPad'])){
            	$osInfo = $this->getSimpleOsInfo($userAgent);
            	$supportOs = $dao->getSupportOs($deviceInfo['kubun']);
            	$isOsSupport = $this->isContain($supportOs, $userAgent);
            }
            $supportBr = $dao->getSupportBrowser($deviceInfo['kubun']);
            $isBrowserSupport = $this->isContain($supportBr, $browser);
            // 動作確認ここまで
            $this->set(compact('supportOs', 'supportBr', 'maintenance', 'errorMessage', 'logonForm', 'browserInfo', 'browser','deviceInfo', 'userAgent', 'osInfo', 'isBrowserSupport', 'isOsSupport'));
        } catch (AspitException $e) {
            //ログオン画面エラー用のページを表示する
            throw new LogonInitializeException('データベースエラー(管理者に問い合わせてください)', 0, $e);
        }
    }
    
    public function helpPdf(){
        Configure::write('Asset.timestamp', 'force');
    }
    
    public function helpPopup(){
        Configure::write('Asset.timestamp', 'force');
    }
    
    public function helpCookie(){
       	Configure::write('Asset.timestamp', 'force');
    }
    
    /**
     * FDB専用ログオン画面
     *
     * URL:/ASPIT_BASE/logon/tfs で呼ばれる
     */
    public function tfs()
    {
        try {
            $this->logger->debug('LogonController->tfs：FDB専用ログオン画面初期表示');
            $session = $this->request->session();
            if (!$session->started()) {
                $this->logger->debug('LogonController->tfs：$session->start()');
                $session->start();
            }
            //・ドメインクッキーからAspitID取得
            $aspitID = $this->Cookie->read($this->AspitAuth::COOKIE_ASPIT_ID);
            //・ドメインクッキーのAspitIDクリア
            $this->Cookie->write($this->AspitAuth::COOKIE_ASPIT_ID, '');
            $errorMessage = $this->AspitAuth->getResultMessage($aspitID . '');
            //デバイス情報取得
            $dao = new LogonDao($this);
            $clientDeviceNumber = $dao->selectAndGetDeviceNumber(env('HTTP_USER_AGENT'));
            $aspitSession = new AspitSession($this->request->session());
            $aspitSession->setDeviceNumber((string)$clientDeviceNumber);
            //・AspitLogonViewを指定
            $this->viewBuilder()->setClassName('AspitLogon');
            $this->set(compact('errorMessage'));
        } catch (AspitException $e) {
            //ログオン画面エラー用のページを表示する
            throw new LogonInitializeException('データベースエラー(管理者に問い合わせてください)', 0, $e);
        }
    }

    /**
     * ポケットフーズログオン画面用
     *
     * URL:/ASPIT_BASE/logon/pocket で呼ばれる
     */
    public function pocket()
    {
        try {
            $this->logger->debug('LogonController->pocket：ポケットフーズログオン画面初期表示');
            $session = $this->request->session();
            if (!$session->started()) {
                $this->logger->debug('LogonController->pocket：$session->start()');
                $session->start();
            }
            //・ドメインクッキーからAspitID取得
            $aspitID = $this->Cookie->read($this->AspitAuth::COOKIE_ASPIT_ID);
            //・ドメインクッキーのAspitIDクリア
            $this->Cookie->write($this->AspitAuth::COOKIE_ASPIT_ID, '');
            $errorMessage = $this->AspitAuth->getResultMessage($aspitID . '');
            //デバイス情報取得
            $dao = new LogonDao($this);
            $clientDeviceNumber = $dao->selectAndGetDeviceNumber(env('HTTP_USER_AGENT'));
            $aspitSession = new AspitSession($this->request->session());
            $aspitSession->setDeviceNumber((string)$clientDeviceNumber);
            //・AspitLogonViewを指定
            $this->viewBuilder()->setClassName('AspitLogon');
            $this->set(compact('errorMessage'));
        } catch (AspitException $e) {
            //ログオン画面エラー用のページを表示する
            throw new LogonInitializeException('データベースエラー(管理者に問い合わせてください)', 0, $e);
        }
    }

    /**
     * ユーザエージェントより、ブラウザ情報を返却する。
     *
     * @return array {'text' => ブラウザ名, 'supported' => 動作確認ブラウザの場合TRUE}
     */
    private function getBrowserInfo(): array
    {
        $userAgent = env('HTTP_USER_AGENT');

        //・ブラウザ名称＆バージョン（＆IEの場合は32bit/64bit）取得
        //・動作保証外ブラウザかどうか取得
        $text = '不明';
        $supported = FALSE;

        if (!$userAgent) {
            return compact('text', 'supported');
        }

        if (!$this->isPc()) {
            $supported = TRUE;
        }
        if (strContains($userAgent, 'Edge')) {
            $text = 'Microsoft Edge ';
            $start = strpos($userAgent, 'Edge');
            $len = 5; //「Edge」＋「/」
            $text .= substr($userAgent, $start + $len);
            $supported = TRUE;
        } else if (strContains($userAgent, 'Edg')) {
            $text = 'Microsoft Edge ';
            $start = strpos($userAgent, 'Edg');
            $len = 4; //「Edg」＋「/」
            $text .= substr($userAgent, $start + $len);
            $supported = TRUE;
        } else if (strContains($userAgent, 'MSIE') || strContains($userAgent, 'Trident')) {
            $text = 'Internet Explorer ';
            $start = strpos($userAgent, 'MSIE');
            if ($start !== FALSE) {
                $len = 5; //「MSIE」＋半角スペース
                $end = strpos($userAgent, ';', $start);
                $ieVersion = substr($userAgent, $start + $len, $end - $start - $len);
            } else {
                $start = strpos($userAgent, 'rv');
                $len = 3; //「rv」＋「:」
                $end = strpos($userAgent, ')', $start + $len);
                $end2 = strpos($userAgent, ';', $start + $len);
                if ($end2 !== FALSE && $end2 < $end) {
                    $end = $end2;
                }
                $ieVersion = substr($userAgent, $start + $len, $end - $start - $len);
            }
            if ((int)$ieVersion == 11) {
                $supported = TRUE;
            }
            $text .= $ieVersion;
            if (strContains($userAgent, 'Win64')) {
                $text .= ' 64bit版';
            } else {
                $text .= ' 32bit版';
            }
        } else if (strContains($userAgent, 'Firefox')) {
            $text = 'FireFox ';
            $start = strpos($userAgent, 'Firefox');
            $len = 8; //「Firefox」＋「/」
            $text .= substr($userAgent, $start + $len);
        } else if (strContains($userAgent, 'Opera') || strContains($userAgent, 'OPR')) {
            $text = 'Opera ';
            $start = strpos($userAgent, 'Version');
            if ($start !== FALSE) {
                $len = 8; //「Version」＋「/」
                $text .= substr($userAgent, $start + $len);
            } else {
                $start = strpos($userAgent, 'OPR');
                $len = 4; //「OPR」＋「/」
                $text .= substr($userAgent, $start + $len);
            }
        } else if (strContains($userAgent, 'Safari')) {
            if (strContains($userAgent, 'Chrome') || strContains($userAgent, 'CriOS')) {
                $text = 'Google Chrome ';
                $start = strpos($userAgent, 'Chrome') ?: strpos($userAgent, 'CriOS');
                $len = strpos($userAgent, 'Chrome') ? 7 : 6; //「Chrome」＋「/」
                $end = strpos($userAgent, ' ', $start);
                $text .= substr($userAgent, $start + $len, $end - $start - $len);
                $supported = TRUE;
            } else {
                $text = 'Safari ';
                if ($this->isPc()) {
                    $start = strpos($userAgent, 'Version');
                    $len = 8; //「Version」＋「/」
                    $end = strpos($userAgent, ' ', $start);
                    $text .= substr($userAgent, $start + $len, $end - $start - $len);
                } else {
                    $start = strpos($userAgent, 'Safari');
                    $len = 7; //「Safari」＋「/」
                    $text .= substr($userAgent, $start + $len);
                }
            }
        }
        return compact('text', 'supported');
    }
    
    /**
     * ユーザーエージェントからdevice情報と区分を取得する
     * @return string[]|number[]
     */
    private function getSimpleDeviceInfo($userAgent){
    	if(!$userAgent){
    		return ['name' => '','kubun' => 0];
    	}
    	
    	if(strpos($userAgent, 'Android')){
    		return ['name' => 'Android', 'kubun' => 2];
    	}
    	
    	if(strpos($userAgent, 'iPad')){
    		return ['name' => 'iPad', 'kubun' => 1];
    	}
    	
    	if(strpos($userAgent, 'iPhone')){
    		return ['name' => 'iPhone', 'kubun' => 1];
    	}
    	    	
    	return ['name' => '','kubun' => 0];
    }
    
    /**
     * ユーザーエージェントからブラウザ情報を取得する（簡易版）
     * @param string $userAgent
     * @return string
     */
    private function getSimpleBrowserInfo($userAgent){
    	if(!$userAgent){
    		return 'ー';
    	}
    	
    	if(strpos($userAgent, 'Edge')){
    		return 'Edge';
    	}
  		if(strpos($userAgent, 'Edg')){
    		return 'Edge';
    	}
    	if(strpos($userAgent, 'Trident/7')){
    		return 'Internet Explorer 11';
    	}
    	if(!strpos($userAgent, 'opera') && strpos($userAgent, 'MSIE')){
    		if(strpos($userAgent, 'MSIE 6.')){
    			return 'Internet Explorer 6';
    		}
    		if(strpos($userAgent, 'MSIE 7.')){
    			return 'Internet Explorer 7';
    		}
    		if(strpos($userAgent, 'MSIE 8.')){
    			return 'Internet Explorer 8';
    		}
    		if(strpos($userAgent, 'MSIE 9.')){
    			return 'Internet Explorer 9';
    		}
    		if(strpos($userAgent, 'MSIE 10.')){
    			return 'Internet Explorer 10';
    		}
    	}
    	if(strpos($userAgent, 'Chrome') || strpos($userAgent, 'CriOS')){
    		return 'Google Chrome';
    	}
    	if(strpos($userAgent, 'Safari')){
    		return 'Safari';
    	}
    	
    	return 'その他ブラウザ';
    }
    
    /**
     * ユーザーエージェントからOS情報を取得する
     * @param string $userAgent
     * @return string
     */
    private function getSimpleOsInfo($userAgent){
    	if(!$userAgent){
    		return '';
    	}
		if (preg_match ( '/Windows NT 10.0/', $userAgent )) {
			return 'Windows 10';
		}
		if (preg_match ( '/Windows NT 6.3/', $userAgent )) {
			return 'Windows 8.1';
		}
		if (preg_match ( '/Windows NT 6.2/', $userAgent )) {
			return 'Windows 8';
		}
		if (preg_match ( '/Windows NT 6.1/', $userAgent )) {
			return 'Windows 7';
		}
		if (preg_match ( '/Windows NT 6.0/', $userAgent )) {
			return 'Windows Vista';
		}
		if (preg_match ( '/Windows NT 5.2/', $userAgent )) {
			return 'Windows XP x64 Edition';
		}
		if (preg_match ( '/Windows NT 5.1/', $userAgent )) {
			return 'Windows XP';
		}
		if (preg_match ( '/Windows NT 5.0/', $userAgent )) {
			return 'Windows 2000';
		}
		if (preg_match ( '/Windows NT 4.0/', $userAgent )) {
			return 'Microsoft Windows NT 4.0';
		}
		if (preg_match ( '/Mac OS X ([0-9\._]+)/', $userAgent, $matches )) {
			return 'Macintosh Intel ' . str_replace ( '_', '.', $matches [1] );
		}
		if (preg_match ( '/OS ([a-z0-9_]+)/', $userAgent, $matches )) {
			return 'iOS ' . str_replace ( '_', '.', $matches [1] );
		}
		if (preg_match ( '/Android ([a-z0-9\.]+)/', $userAgent, $matches )) {
			return 'Android ' . $matches [1];
		}
		if (preg_match ( '/Linux ([a-z0-9_]+)/', $userAgent, $matches )) {
			return 'Linux ' . $matches [1];
		}
		return '';
		
    }

    /**
     * 戻るボタン押下時処理。
     * Aspitホームへ移動。
     *
     * URL:/ASPIT_BASE/logon/back-to-aspit-home で呼ばれる
     */
    public function backToAspitHome()
    {
        //TopPageへリダイレクト
        $this->redirect(Configure::read('Aspit.url.home'));
    }
    
    /**
     * ポップアップ検証用の自動で閉じるリンク
     */
    public function kensyo(){	
    	$this->viewBuilder()->enableAutoLayout(false);
    }
    
    /**
     * ユーザーエージェント内に指定した文字列が存在するかを返す
     * 
     * @param array $needArray ['文字列'=>'判定文字列']の配列
     * @param string $userAgent
     * @return boolean
     */
    private function isContain($needArray, $userAgent){
    	if(!$userAgent){
    		return false;
    	}
    	if(!$needArray){
    		return true;
    	}
    	
    	foreach ($needArray as $need){
    		if(strpos($userAgent, $need['文字列']) !== false){
    			return true;
    		}
    	}
    	
    	return false;
    }
}
