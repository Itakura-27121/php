<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Portal;

use App\Common\Enum\UserType;
use App\Common\Exception\UnauthorizedAccessException;
use App\Common\Utility\AspitPath;
use App\Controller\Portal\Dao\Top\TopDao;
use App\Controller\Portal\Dao\HeaderDao;
use Cake\Core\Configure;
use Cake\Network\Exception\BadRequestException;
use Cake\Routing\Router;
use Cake\Utility\Hash;
use App\Common\Utility\Portal\LinkConverter;


/**
 * ログオン後のトップ画面コントローラー。
 *
 * PHP版の暫定版。
 * URL:/ASPIT_BASE/portal/top と対応
 *
 * @category Controller
 */
class HeaderController extends BaseAspitPortalController {

	/** 画面Revision。 */
	const REVISION = '17.8.7';
	CONST LOAD_MAPPATH = "/aspit";			//本番サーバ(aspit)

	/**
	 * 初期処理
	 */
	public function initialize()
	{
		// ・BaseAspitPortalControllerの処理を呼ぶ
		parent::initialize ();
		// 画面Revisionの設定
		$this->revision = self::REVISION;
	}
	
	public function index(){
		//・CSS・JS・ブラウザタイトル初期化
		$programSubPath = str_replace('Controller', '', substr(get_class($this), 15));
		$programAction = $this->request->getParam('action');
		$this->programCss = str_replace(DS, '/', $programSubPath.'/'.$programAction) . '.css';
		$this->programJs= str_replace(DS, '/', $programSubPath.'/'.$programAction) . '.js';

		//・AspitPortalViewとレイアウトを指定
		$this->viewBuilder()->setClassName('AspitPortal');
		$this->viewBuilder()->enableAutoLayout(false);
		$session = $this->getAspitSession();
		$dao = new TopDao($this);

		$portalSetting = $dao->headerGetPortalLogo();
		$menus = $dao->headerMenuInf();
		if($useMyMenu = ($this->isPc() && $dao->afIsUseMyMenu() != 1 && $dao->afExistMyMenu())){
			$myMenuImage = $dao->afGetMyMenuImageFileName();
		}
		
		$logOffRedirect = $dao->headerGetLogoffRedirect();
		$topMessages = [];
		
		$headerdao = new HeaderDao($this);
		//ユーザ切替状態を取得
		$switchingUserState = $headerdao->afGetSwitchUser();
		
		//切替ユーザ一覧取得
		$switchingUserList = $headerdao->afGetSwitchUsersList($switchingUserState);
		
		
		$this->set ( compact(
				'portalSetting',
				'menus',
				'useMyMenu',
				'myMenuImage',
				'switchingUserState',
				'switchingUserList',
				'logOffRedirect',
				'userSelect',
				'useLogonHistry'
		) );
	}
	
	public function indexS(){
		//・CSS・JS・ブラウザタイトル初期化
		$programSubPath = str_replace('Controller', '', substr(get_class($this), 15));
		$programAction = $this->request->getParam('action');
		$this->programCss = str_replace(DS, '/', $programSubPath.'/'.$programAction) . '.css';
		$this->programJs= str_replace(DS, '/', $programSubPath.'/'.$programAction) . '.js';
		
		//・AspitPortalViewとレイアウトを指定
		$this->viewBuilder()->setClassName('AspitPortal');
		$this->viewBuilder()->enableAutoLayout(false);
		$session = $this->getAspitSession();
		$dao = new TopDao($this);

		$portalSetting = $dao->headerGetPortalLogo();
		$menus = $dao->headerMenuInf();
		if($this->isPc() && $dao->afIsUseMyMenu() && $dao->afExistMyMenu()){
			$menus[] = [
					'ﾒﾆｭｰ画像フルパス' => $dao->afGetMyMenuImageFileName()
					,'ﾒﾆｭｰ情報1' => '/'. AspitPath::getBasePathOfAsp(). '/food/menu/default.asp?MenuID=MyMenu'
					,'ﾒﾆｭｰ名' => 'マイメニュー'
			];
		}
		$logOffRedirect = $dao->headerGetLogoffRedirect();
		$topMessages = [];
		if(in_array($session->logonUserType(),[UserType::HONBU, UserType::TENPO])){
			$topMessages = $dao->indexGetTopMessages();
		}
		
		$headerdao = new HeaderDao($this);
		//ユーザ切替状態を取得
		$switchingUserState = $headerdao->afGetSwitchUser();
		
		//切替ユーザ一覧取得
		$switchingUserList = $headerdao->afGetSwitchUsersList($switchingUserState);

		$this->set ( compact(
				'portalSetting',
				'menus',
				'switchingUserState',
				'switchingUserList',
				'logOffRedirect',
				'useLogonHistry'
		) );
	}
	
	
	
	
	/**
	 * ユーザ切替実行
	 *
	 */
	public function ajaxSwitchingChk(){
	    if(!$this->request->is('ajax')) {
	        throw new BadRequestException();
	    }
	    $this->viewBuilder()->enableAutoLayout(false);

		$dao = new HeaderDao($this);
		$userSwitchResult = false;
	    
	    $switchKigyoCd = $this->request->getData('kigyoCd');
	    $switchUserId = $this->request->getData('userId');
	    $switchKubun = $this->request->getData('kubun');
	    
        //スイッチング可否チェック
        
        $switchingChk = $dao->ajaxSwitchingChk($switchKigyoCd, $switchUserId, $switchKubun);
        
	    if($switchingChk){
	    
	    //現セッション情報をユーザ切替前に一時退避
		    $aspitId = $this->getAspitSession()->aspitId();
		    $comCd = $this->getAspitSession()->logonComCode();
		    $userId = $this->getAspitSession()->logonUserId();
		    $userType = $this->getAspitSession()->logonUserType();
	    
	    	//ユーザ切替実行
	    	$userSwitchResult = $this->AspitAuth->switchUser($this, $switchKigyoCd, $switchUserId);
		    
		    //ユーザ切替成功時
		    if($userSwitchResult){
		    	if(!$dao->afGetSwitchUser()){
				    	//実行管理に登録
				    	$swichingReg = $dao->afUserSwitchRegister($aspitId, $comCd, $userId, $userType);
						//ﾒﾆｭｰセッション情報の削除
						$this->getAspitSession()->write('Portal.hidType', '');
			    	}
	    	}
	    }

	    $this->viewBuilder()->setClassName('Json');
	    $this->set([
	        'data' => $userSwitchResult,
	        '_serialize' => ['data']
	    ]);
	}
	


	/**
	 * ユーザ切替終了
	 *
	 */
	public function ajaxSwitchingEnd(){
	    if(!$this->request->is('ajax')) {
	        throw new BadRequestException();
	    }
	    $this->viewBuilder()->enableAutoLayout(false);
	    
	    $dao = new HeaderDao($this);
	    
	    //退避(切替元)ユーザ情報取得
	    $originUser = $dao->afGetSwitchUser();
	    
        //切替元ユーザにユーザ切替
	    if($originUser){
	    
	    	$originUserKigyoCd =  $originUser['企業CD'];
	    	$originUserUserId =  $originUser['ﾕｰｻﾞID'];
	    	
	    	//ユーザ切替終了実行
	    	$userSwitchEndResult = $this->AspitAuth->switchUser($this, $originUserKigyoCd, $originUserUserId);
		    
		    //ユーザ切替終了成功時
		    if($userSwitchEndResult){
		    	//実行管理から削除
				$swichingDel = $dao->afUserSwitchDelete();
				//ﾒﾆｭｰセッション情報の削除
				$this->getAspitSession()->write('Portal.hidType', '');
	    	}
	    }else{
	    	 $data = [
    	        'userSwitchEndResult' => false
    	    ];
	    }

	    $this->viewBuilder()->setClassName('Json');
	    $this->set([
	        'data' => $userSwitchEndResult,
	        '_serialize' => ['data']
	    ]);
	}
	

	
	
}
