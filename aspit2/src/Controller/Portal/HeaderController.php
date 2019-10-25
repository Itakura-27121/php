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
		
		$this->set ( compact(
				'portalSetting',
				'menus',
				'useMyMenu',
				'myMenuImage',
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

		$this->set ( compact(
				'portalSetting',
				'menus',
				'logOffRedirect',
				'useLogonHistry'
		) );
	}
}
