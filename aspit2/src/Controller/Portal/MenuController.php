<?php
namespace App\Controller\Portal;

use App\Common\Dao\AspitAuthDao;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitUnexpectedException;
use App\Common\Exception\UnauthorizedAccessException;
use App\Common\Item\AspitSession;
use App\Common\Utility\AspitPath;
use App\Controller\Component\AspitAuthComponent;
use App\Controller\Portal\Dao\Menu\MenuDao;
use App\Controller\Portal\Dao\Switching\SwitchingDao;
use Cake\Core\Configure;
use Cake\Network\Exception\BadRequestException;
use Cake\Utility\Hash;

/**
 * メニュー用controller
 *
 * @category Controller
 */
class MenuController extends BaseAspitPortalController
{
	/**
	 * 画面Revision。
	 */
	const REVISION = '17.8.7';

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

	/**
	 * 画面初期表示処理用の共通処理。
	 *
	 * index()アクションの中で呼び出されることを想定。
	 *
	 * @param string $browserTitle ブラウザタイトル
	 */
	protected function initializeForPortalIndex(string $browserTitle)
	{
		parent::initializeForPortalIndex($browserTitle);
		//・AspitPortalViewとaspit_portalレイアウトを指定
	}
	

	/**
	 * メニュー一覧・設定画面
	 */
	public function index(){
		// 画面タイトル設定
		parent::initializeForPortalIndex('ASPIT管理用メニュー');
		Configure::load('aspit-environment-portal');

		$menuType = $this->request->getData('hidMenuType', $this->request->getQuery('hidMenuType'));
		$comType = '';
		if(empty($menuType) || $this->getAspitSession()->logonUserType() != UserType::ASPIT){
			$comType = $this->getAspitSession()->logonUserType();
		}else{
			$comType = $menuType;
		}
		$befoertype = $this->getAspitSession()->workUserType();
		
		if(empty($menuType)){
			$this->getAspitSession()->setWorkUserType($this->getAspitSession()->logonUserType());
		}else{
			$this->getAspitSession()->setWorkUserType($menuType);
		}

		if($befoertype != $this->getAspitSession()->workUserType()){
			$this->updateSession();
		}

		if($this->getAspitSession()->logonUserType() != UserType::ASPIT){
			$oldSession = $this->request->session()->read([
					AspitSession::WORK_USER_TYPE
					,AspitSession::WORK_COM_CODE
					,AspitSession::WORK_COM_NAME
					,AspitSession::WORK_BRC_CODE
					,AspitSession::WORK_BRC_NAME
			]);

			
			$aspitSession = $this->getAspitSession();

			$aspitSession->setWorkBrcCode($aspitSession->logonBrcCode());
			$aspitSession->setWorkComCode($aspitSession->logonComCode());
			$aspitSession->setWorkUserType($aspitSession->logonUserType());
			$aspitSession->setWorkBrcName($aspitSession->logonBrcName());
			$aspitSession->setWorkComName($aspitSession->logonComName());

			$newSession = $this->request->session()->read([
					AspitSession::WORK_USER_TYPE
					,AspitSession::WORK_COM_CODE
					,AspitSession::WORK_COM_NAME
					,AspitSession::WORK_BRC_CODE
					,AspitSession::WORK_BRC_NAME
			]);

			if($oldSession != $newSession){
				//・[Z_ログオン情報]を更新
				$this->updateSession();
			}
		}

		
		if($this->getAspitSession()->logonUserType() == UserType::ASPIT 
			&& $this->getAspitSession()->workUserType() != UserType::ASPIT
			||( // ユーザー切り替え・ユーザーログオンから戻ってきた場合
				$this->getAspitSession()->logonUserType() == UserType::ASPIT 
				&& $this->getAspitSession()->workUserType() == UserType::ASPIT
				&& $this->getAspitSession()->logonComCode() == $this->getAspitSession()->workComCode()
			)){
			$this->getAspitSession()->write('Portal.hidType', $this->getAspitSession()->workUserType());
		}

		$reqMenuId = $this->request->getData('MenuId', $this->request->getQuery('MenuId', ''));
		$sessionMenuId = $this->getAspitSession()->menuId();

		if(($this->isSmartphone() || $this->isTablet()) 
			&& (
				$this->getAspitSession()->logonUserType() != UserType::ASPIT
				&& $comType != UserType::ASPIT
			) 
		){
			$var = ['controller' => 'top', 'action' => 'index'];
			if(($menuId = $this->request->session()->read('portal.TopMenuId'))== null){
			    $var['MenuId'] = $menuId;
			}
			return $this->redirect($var);
   		}

		$dao = new MenuDao($this);
		$menuId = '';


		if($reqMenuId === '' && $sessionMenuId !== ""){
			if($reqMenuId === '0'){
				$menuId = '';
			}else{
				$menuId = $sessionMenuId;
			}
		}else{
			if($reqMenuId === '0'){
				$menuId = '';
			}else{
				$menuId = $reqMenuId;
			}
			$this->getAspitSession()->setMenuId($this->request->getData('MenuId', $this->request->getQuery('MenuId', '')));
			$this->Cookie->write($this->AspitAuth::COOKIE_MENU_ID, $this->getAspitSession()->menuId());
		}


		$kobetsuMenu = false;
		if ($this->getAspitSession()->logonUserType() != UserType::ASPIT && ($kobetsuMenu = $dao->menuCheck())) {
			$this->viewBuilder()->enableAutoLayout(false);
			$this->render('/Portal/Menu/menu_kobetsu');

			$this->set($kobetsuMenu);

			return;
		}

		$menuList = [];

		if ($menuId == 'MyMenu') {
			$menuList = $dao->getMenuTitlesAsMyMenu();
		} else {
			$menuList = $dao->getMenuTitles($menuId, $this->request->getQuery('hidDispType'), $comType);
		}

		if($comType != UserType::ASPIT && $this->getAspitSession()->logonUserType() == UserType::ASPIT){
			$this->set('headerParam', ['isViewLogon' => 1]);
		}

		if($this->getAspitSession()->workUserType() == UserType::SHIIRE
			&& $comType == UserType::SHIIRE
			&& $menuId != "820"){
			$this->set('onload', 'ajPopShime()');
			$this->set('onunload', 'ajPopClose()');
		}

		$this->set(compact('menuList', 'comType', 'menuType', 'menuId'));
	}

	/**
	 * 作業ユーザを設定する
	 */
	public function setWorkUser(){
		if (!$this->request->is('ajax')) {
			throw new BadRequestException();
		}
		if($this->getAspitSession()->logonUserType() != UserType::ASPIT){
			throw new AspitUnexpectedException();
		}

		$result = '';

		switch($this->request->getData('userType')){
			case UserType::HONBU:
			case UserType::TENPO:
				$result = $this->AspitAuth->changeWorkUser_Kigyo(
					$this
					,$this->request->getData('comCd')
					,$this->request->getData('brcCd', '')
				);
				break;
			case UserType::SHIIRE:
				$result = $this->AspitAuth->changeWorkUser_Shiiresaki(
					$this
					,$this->request->getData('comCd')
					,$this->request->getData('brcCd', '')
				);
				break;
			case UserType::MAKER:
				$result = $this->AspitAuth->changeWorkUser_Maker(
					$this
					,$this->request->getData('comCd')
				);
				break;
		}
		$this->getAspitSession()->write('Portal.hidType', $this->request->getData('userType'));

		$this->viewBuilder()->enableAutoLayout(false);
		
		$this->viewBuilder()->setClassName('Json');
		$this->set([
			'data' => $result ,
			'_serialize' => ['data']
		]);
	}

	/**
	 * 企業リストを取得する
	 */
	public function getComList(){

		if (!$this->request->is('ajax')) {
			throw new BadRequestException();
		}
		if($this->getAspitSession()->logonUserType() != UserType::ASPIT){
			throw new AspitUnexpectedException();
		}

		$this->viewBuilder()->enableAutoLayout(false);

		$menuDao = new MenuDao($this);

		$list = $menuDao->getComList($this->request->getData()); 
		
		$this->viewBuilder()->setClassName('Json');
		$this->set([
			'data' => $list,
			'_serialize' => ['data']
		]);
	}

	/**
	 * 店舗リストを取得する
	 */
	public function getBrcList(){
		if (!$this->request->is('ajax')) {
			throw new BadRequestException();
		}
		if($this->getAspitSession()->logonUserType() != UserType::ASPIT){
			throw new AspitUnexpectedException();
		}

		$this->viewBuilder()->enableAutoLayout(false);

		$menuDao = new MenuDao($this);

		$list = $menuDao->getBrkList($this->request->getData()); 
		
		$this->viewBuilder()->setClassName('Json');
		$this->set([
			'data' => $list,
			'_serialize' => ['data']
		]);
	}

	/**
	 * 仕入先リストを取得する
	 */
	public function getShiireList(){
		if (!$this->request->is('ajax')) {
			throw new BadRequestException();
		}
		if($this->getAspitSession()->logonUserType() != UserType::ASPIT){
			throw new AspitUnexpectedException();
		}

		$this->viewBuilder()->enableAutoLayout(false);

		$menuDao = new MenuDao($this);

		$list = $menuDao->getShiireList($this->request->getData()); 
		
		$this->viewBuilder()->setClassName('Json');
		$this->set([
			'data' => $list,
			'_serialize' => ['data']
		]);

	}

	/**
	 * 営業所リストを取得する
	 */
	public function getEigyoList(){
		if (!$this->request->is('ajax')) {
			throw new BadRequestException();
		}
		if($this->getAspitSession()->logonUserType() != UserType::ASPIT){
			throw new AspitUnexpectedException();
		}

		$this->viewBuilder()->enableAutoLayout(false);

		$menuDao = new MenuDao($this);

		$list = $menuDao->getEigyoshoList($this->request->getData()); 
		
		$this->viewBuilder()->setClassName('Json');
		$this->set([
			'data' => $list,
			'_serialize' => ['data']
		]);
	}

	/**
	 * メーカーリストを取得する
	 */
	public function getMakerList(){
		if (!$this->request->is('ajax')) {
			throw new BadRequestException();
		}
		if($this->getAspitSession()->logonUserType() != UserType::ASPIT){
			throw new AspitUnexpectedException();
		}

		$this->viewBuilder()->enableAutoLayout(false);

		$menuDao = new MenuDao($this);

		$list = $menuDao->getMakerList($this->request->getData()); 
		
		$this->viewBuilder()->setClassName('Json');
		$this->set([
			'data' => $list,
			'_serialize' => ['data']
		]);
	}

	/**
	 * セッション確認用ダミー
	 */
	public function dummy(){
		if (!$this->request->is('ajax')) {
			throw new BadRequestException();
		}
		
		$this->viewBuilder()->setClassName('Json');
		$this->set([
			'data' => [true],
			'_serialize' => ['data']
		]);
	}

	/**
	 * セッション更新処理
	 */
	private function updateSession(){

		$authDao = new AspitAuthDao($this);
		//・[Z_ログオン情報]を更新
		$authDao->updateSessionValuesLogonTable();
		//・ドメインクッキーとSessionのLogonSessionUpdateTime更新
		$sessionUpdate = date_create('now')->format('YmdHis');
		$this->getAspitSession()->setSessionUpdate($sessionUpdate);
		$this->Cookie->write(AspitAuthComponent::COOKIE_SESSION_UPDATE, $sessionUpdate);
	} 
}
