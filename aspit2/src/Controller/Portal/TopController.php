<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Portal;

use App\Common\Enum\UserType;
use App\Common\Item\AspitSession;
use App\Controller\Component\AspitAuthComponent;
use App\Controller\Portal\Dao\BbsInt\BbsIntDao;
use App\Controller\Portal\Dao\Top\TopDao;
use Cake\Network\Exception\BadRequestException;
use Cake\Utility\Hash;
use App\Common\Utility\AspitPath;
use App\Common\Exception\AspitNoRecordException;
use Cake\Routing\Router;
use App\Common\Enum\Device;
use Cake\Core\Configure;


/**
 * ログオン後のトップ画面コントローラー。
 *
 * PHP版の暫定版。
 * URL:/ASPIT_BASE/portal/top と対応
 *
 * @category Controller
 */
class TopController extends BaseAspitPortalController {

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
		$this->viewBuilder()->setClassName('AspitPortalTop');
	}

	/**
	 * 初期表示処理。
	 *
	 * URL:/ASPIT_BASE/portal/top/index で呼ばれる
	 */
	public function index($menuId = '')
	{
		$this->logger->debug('トップ画面初期表示');
		$this->logger->debug('TopController->index：検索画面');
		//・ポータル基盤コントローラーの初期表示用処理を呼ぶ
		//（ポータル基盤変数初期化・AspitPortalViewとaspit_portalレイアウトの指定）
		parent::initializeForPortalIndex('ASPIT ポータルトップ');
		Configure::load('aspit-environment-portal');

		$dao = new TopDao($this);

		////////////////////////////
		// 簡単ログオン設定の場合 //
		////////////////////////////
		if(($this->request->getQuery('ku') !== null) && (strContains($this->referer(), 'tmfk70'))){
			$this->browserTitle = 'ポータル';
			$startMode = $this->request->getData('hidStartMode', '0');
			$data['hidStartMode'] = $startMode;
			$data["cfSetDatetime"] = date("Y/m/d H:i:s");
			if ($this->eqDeviceType(Device::SMARTPHONE) || $this->eqDeviceType(Device::TABLET)) {
				$data['device'] = '0';
			} else {
				$data['device'] = '1';
			}
			$this->set(compact('data','browserTitle'));
			$this->viewBuilder()->enableAutoLayout(false);
			$this->render('/portal/Top/simpleLogon');
			return;
		}

		// メニューIDをセッションとCookieに保存
		if($this->request->getData('MenuId', false)){
			if($this->request->getData('TopMenuId', false)){
				$this->getAspitSession()->write('portal.TopMenuId', $this->request->getData('TopMenuId', false));
			}

			$oldSession = $this->request->session()->read([
					AspitSession::WORK_USER_TYPE
					,AspitSession::WORK_COM_CODE
					,AspitSession::WORK_COM_NAME
					,AspitSession::WORK_BRC_CODE
					,AspitSession::WORK_BRC_NAME
			]);

			$this->Cookie->write(AspitAuthComponent::COOKIE_MENU_ID, $this->request->getData('MenuId'));

			$aspitSession = $this->getAspitSession();
			$aspitSession->setMenuId($this->request->getData('MenuId'));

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
				$this->updateAspitSession();
			}
			if ($this->request->getData ('isPost', false)) {
				$this->viewBuilder()->enableAutoLayout(false);
				$this->viewBuilder()->setTemplate('post_form');
				return;
			} else {
				return $this->redirect ( Configure::read ( 'AspitPortal.rootUrl' ) . $this->request->getData ( 'strPath' ), 302, true );
			}
		}

		if($this->isSmartphone() || $this->isTablet()){
			$this->viewBuilder()->setTheme('Smartphone');
			if($shortcutEnable = $dao->indexGetUserShortcut()){
				$shortcutMenu = $dao->afGetShortcutForSp();
			}
			$tabMenu = $dao->afGetMenuForSp();
			$quickViewMenu = $dao->indexFindQuickViewMenuForSp();
			$this->set(compact('shortcutMenu' , 'tabMenu','shortcutEnable', 'quickViewMenu'));
		}

		$menus = [];

		$popUpImp = $this->isUserType(UserType::ASPIT) ? [] : $dao->indexGetPopupImportantNewsList();;
		$popUpInf = $this->isUserType(UserType::ASPIT) ? [] : $dao->indexGetPopupNewsList();

		// パスワード有効状態の取得
		$password = $dao->indexGetPasswordEnabled();

		// トップメッセージの取得
		if($this->isUserType(UserType::TENPO, UserType::HONBU)){
			$topMessages = $dao->indexGetTopMessages();
		}

		// 緊急連絡先登録状況の取得
		$kinkyuExist = $dao->indexIsUpdatableUserData() && !$dao->indexGetKinkyuRenrakusakiExist();
		// ポータル設定の取得
		$portalControl = $dao->commonGetPortalcontrol();
		// 企業設定の取得
		$kigyoSetting = $dao->commonGetItiranInfo($portalControl);

		// 未処理データの取得
		$showUnProgData = $this->isUserType(UserType::SHIIRE, UserType::HONBU, UserType::TENPO);
		if ($showUnProgData){
			$unProgData = $dao->indexGetUnProgData($portalControl);
		}

		$bbs = [];
		$showBbs = !$this->isUserType(UserType::ASPIT, UserType::SVR);
		if($showBbs){
			$bbs = $this->indexGenelateBbs($dao, $kigyoSetting);
		}

		$nomalInf = $dao->indexGetInfList();

		$bbsInt = [];
		$showBbsIntra = !$this->isUserType(UserType::ASPIT, UserType::SVR, UserType::MAKER) && $kigyoSetting['表示行数_社内掲示板'];

		if($showBbsIntra){
			$bbsInt = $dao->indexGetBbsIntraList();
		}
		
		
		$portalMenu = [];

		$portalMenu = $this->generatePcMenuItem($dao);
		
		//ユーザスイッチング設定画面
		if($this->isUserType(UserType::ASPIT, UserType::HONBU, UserType::SHIIRE, UserType::MAKER)){
		
			$portalMenu['switchingChkS'] = $dao->afGetSwitchUser();
		
		}
		
		$showModals = $this->indexIsShowModal();
		if($showModals){
			$this->Cookie->delete('portal_closed_alert');
		}
		
		$this->Cookie->write('portal_TopDispAspitID', $this->Cookie->read(AspitAuthComponent::COOKIE_ASPIT_ID));
		$this->Cookie->write('portal_TopDispUserLogon', 1);
		
		$menuId = $menuId ? explode(':', $menuId) : '';
		$topMenuId = $menuId ? end($menuId) : $this->request->getQuery('MenuId', '');
		$this->request->session()->write('portal.TopMenuId', '');
		$this->set(
				compact(
						'showUnProgData'
						,'portalControl'
						,'showBbs'
						,'showBbsIntra'
						,'nomalInf'
						,'bbs'
						,'bbsInt'
						,'popUpInf'
						, 'popUpImp'
						,'kinkyuExist'
						,'password'
						,'portalMenu'
						,'showModals'
						, 'topMessages'
						, 'shortcutEnable'
						. 'shortcutMenu'
						, 'useMyMenu'
						, 'menuInf'
						, 'useLogonHis'
						, 'kigyoSetting'
						, 'unProgData'
						, 'topMenuId'
				)
		);
		$this->set('closedAlert', $this->Cookie->read('portal_closed_alert') ?? []);
	}
	
	private function indexIsShowModal(){
		return 
			$this->request->getCookie('portal_TopDispAspitID') == null 
			|| $this->Cookie->read('portal_TopDispAspitID') != $this->Cookie->read(AspitAuthComponent::COOKIE_ASPIT_ID)
			|| $this->getAspitSession()->adminUserType() == UserType::ASPIT && !$this->Cookie->read('portal_TopDispUserLogon');
	}
	
	public function ajaxCloseAlert($id){
		$this->viewBuilder()->enableAutoLayout(false);
		$this->autoRender = false;
		
		$this->Cookie->write('portal_closed_alert',array_merge($this->Cookie->read('portal_closed_alert') ?? [],[$id]));

	}

	public function ajaxShowInf(){
		if(!$this->request->is('ajax')) {
			throw new BadRequestException();
		}

		$this->viewBuilder()->enableAutoLayout(false);
		$this->autoRender = false;

		$toukouCd = $this->request->getData('hidToukouCd');

		$dao = new TopDao($this);
		$dao->ajaxShowInfDeleteReadInf($toukouCd);
		$dao->ajaxShowInfCreateReadInf($toukouCd);


		$data = [
				'success' => true
		];

		$this->viewBuilder()->setClassName('Json');
		$this->set([
				'data' => $data,
				'_serialize' => ['data']
		]);
	}


	public function ajaxShowInfImp(){
		if(!$this->request->is('ajax')) {
			throw new BadRequestException();
		}

		$this->viewBuilder()->enableAutoLayout(false);
		$this->autoRender = false;

		$toukouCd = $this->request->getData('hidToukouCd');

		$dao = new TopDao($this);
		$dao->ajaxShowInfImpDeleteReadInfImp($toukouCd);
		$dao->ajaxShowInfImpCreateReadInfImp($toukouCd);


		$data = [
				'success' => true
		];

		$this->viewBuilder()->setClassName('Json');
		$this->set([
				'data' => $data,
				'_serialize' => ['data']
		]);
	}

	public function ajaxChangePassword(){
		if(!$this->request->is('ajax')) {
			throw new BadRequestException();
		}
		$this->viewBuilder()->setClassName('Json');

		$data = [
				'success' => true,
				'message' => ''
		];

		$ordPass = $this->request->getData('ord_password');
		$newPass = $this->request->getData('password');
		$newPassConf = $this->request->getData('confirm_password');

		$dao = new TopDao($this);
		if($dao->ajaxChangePasswordGetOrdPassword() != $ordPass){
			$data['success'] = false;
			$data['message'] = '現在のパスワードが間違っています。再度入力してください。';
		}else if($newPass != $newPassConf){
			$data['success'] = false;
			$data['message'] = 'パスワードが一致しません。再度入力してください。';
		}else{
			$dao->ajaxChangePasswordUpdatePassword($newPass);
			$dao->ajaxChangePasswordUpdatePasswordValid();
		}

		$this->set([
				'data' => $data,
				'_serialize' => ['data']
		]);
	}

	/**
	 * ユーザー区分と一致するか返す
	 * @param UserType $type
	 * @return bool
	 */
	private function isUserType(string ... $types) :bool{
		return in_array($this->getAspitSession()->logonUserType(), $types);
	}

	/**
	 * Asideに表示するメニュー用変数を返す
	 * @param TopDao $dao
	 * @return asideメニューに表示するデータの配列
	 */
	private function generatePcMenuItem(TopDao $dao):array{
		$portalMenu = [];
		$portalMenu['quickView'] = $dao->indexFindQuickViewMenu();
		
		// ショートカットメニューの取得
		$portalMenu['shortcutEnable'] = $this->isPc() && $dao->indexGetUserShortcut();
		if($portalMenu['shortcutEnable']){
			foreach ($dao->indexGetShortcutList() as $item){
				$portalMenu['shortcutMenu'][] = [
						'title' =>  $item['ﾀｲﾄﾙ']
						, 'link' => $item['LinkURL']
						,'id' =>$item['ﾒﾆｭｰID']
						, 'isPopUp' => $item['isPopUp']
						, 'isPost' => $item['isPost']
				];
			}
		}

		// メニュー情報の取得
		$portalMenu['useMyMenu'] = $this->isPc() && $dao->indexGetUseMyMenu() != 1;
		$portalMenu['menuInf'] = $this->isPc() ? $dao->indexGetMenuInf() : [];

		$portalMenu['showBbs'] = $dao->indexGetIsBbsEnable();
		if($portalMenu['showBbs'] && !$this->isUserType(UserType::ASPIT)){
			$bbs = $this->indexGenelateBbs($dao);
			$portalMenu['bbsUnRead'] = array_sum(Hash::extract($bbs, '{*}.{n}.未読投稿数ｽﾃｰﾀｽ有')) + array_sum(Hash::extract($bbs, '{*}.{n}.未読回答数'));
		}

		$portalMenu['showBbsInt'] = !$this->isUserType(UserType::ASPIT, UserType::SVR, UserType::MAKER);
		if($portalMenu['showBbsInt']){
			$bbsInt = $dao->indexGetBbsIntraList();
			$portalMenu['bbsIntUnRead'] = array_sum(array_column($bbsInt, '未読投稿数ｽﾃｰﾀｽ有')) + array_sum(array_column($bbsInt, '未読回答数'));
		}

		// ログオン履歴使用の取得
		$portalMenu['useLogonHis'] = $dao->indexGetUseLogonHistry();
		
		//ユーザスイッチング設定画面

		if($this->isUserType(UserType::ASPIT, UserType::HONBU, UserType::SHIIRE, UserType::MAKER)){
		
			$portalMenu['switchingChk'] = $dao->afGetSwitchUser();
			
		}

		return $portalMenu;
	}


	private function indexGenelateBbs(TopDao $dao){
		$bbs = [];
		$bbs['自投稿'] = $dao->indexGetBbsList();

		if($dao->indexGetIsViewBbsGaisyoku()){
			$bbs['外食企業様からのメッセージ'] = $dao->indexGetBbsListGaisyoku();
		}
		if($dao->indexGetIsViewBbsMaker()){
			$bbs['メーカー様からのメッセージ'] = $dao->indexGetBbsListMaker();
		}

		if($dao->indexGetBbsTorihikisakiShiire()){
			$bbs['仕入先様からのメッセージ'] = $dao->indexGetBbsListShiire();
		}
		if($dao->indexGetBbsTorihikisakiFcKigyo()){
			$bbs['ＦＣ企業様からのメッセージ'] = $dao->indexGetBbsListFc();
		}
		if($dao->indexGetBbsTorihikisaki()){
			$bbs['取引先様からのメッセージ'] = $dao->indexGetBbsListTorihikisaki();
		}

		return array_filter($bbs);
	}

	public function shortcut() {
		$this->logger->debug('ショートカット設定画面初期表示');
		$this->logger->debug('TopController->shortcut：ショートカット設定画面');
		//・ポータル基盤コントローラーの初期表示用処理を呼ぶ
		//（ポータル基盤変数初期化・AspitPortalViewとaspit_portalレイアウトの指定）
		$this->initializeForPortalIndex('ショートカット設定');

		$aspitSession = new AspitSession($this->request->session());

		$data = $this->request->getData()
		+ [
			'delFlag' => '0',
			'arr_menuId' => [],
			'arr_submenuId' => [],
			'arr_linkUrl' => [],
			'arr_dispNum' => []
		];

		$data['userId'] = $aspitSession->logonUserId();
		$data['userType'] = $aspitSession->logonUserType();	// 利用者区分
		$data['comCd'] = $aspitSession->logonComCode();
		$data['brcCd'] = $aspitSession->logonBrcCode();

		$dao = new TopDao($this);

		$resultMessage = "";
		if ($data['delFlag'] == 1) {
			$dao->shortcutUpdateShortcutSettei($data);
			$data['delFlag'] = 0;
			$resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
		}

		$shortcutList = $dao->shortcutGetShortcutSettei($data);
		$menuList = $dao->shortcutGetMenuList($data);

		$portalMenu = [];
		$portalMenu = $this->generatePcMenuItem($dao);

		$this->set(
			compact(
				 'data'
				,'shortcutList'
				,'menuList'
				,'resultMessage'
				,'portalMenu'
				)
			);
	}

	/**
	 * ポータル設定画面
	 * @param
	 * @return
	 */
	public function setting(){
		$this->logger->debug ( 'ポータル設定画面初期表示' );
		$this->logger->debug ( 'TopController->setting：ショートカット設定画面' );
		$this->initializeForPortalIndex ( 'ポータル設定' );
		$dao = new TopDao ( $this );
		$data = $this->request->getData();
		$isUserLogon = !empty($this->getAspitSession()->adminUserId());

		$portalMenu = $this->generatePcMenuItem($dao);

		// ﾕｰｻﾞ設定を取得
		$userSettingExist = true;
		try{
			$userPortalSetting = ['user' => ['useShortcut' => $dao->afGetUserPortalSetting()]];
		}catch (AspitNoRecordException $e){
			$userSettingExist = false;
			$userPortalSetting = ['user' => ['useShortcut' => 0]];
		}

		// デフォルト表示件数を取得
		// 企業別ポータル設定情報を取得
		$portalSettingExist = true;
		try{
			$comPortalSetting = $dao->afGetComPortalSetting ();
		}catch (AspitNoRecordException $e){
			$portalSettingExist = false;
			$comPortalSetting = $dao->afGetDefaultKensu();
		}

		// ポータル設定登録処理
		if($this->request->is('post')){
			$this->viewBuilder()->enableAutoLayout(false);
			$this->autoRender = false;
			if(isset($data['logo'])){
				if(($data['logo']['file']['size'] ?? 0) > 0){
					$data['logo']['filePath'] = $this->settingUploadFile($data['logo']['file'], $comPortalSetting['logo']);
				}else if(empty($data['logo']['fileName']) && !empty($comPortalSetting['logo']['filePath'])){
					$this->settingDeleteFile($comPortalSetting['logo']['filePath']);
					$data['logo']['filePath'] = "";
				}else{
					$data['logo']['filePath'] = $comPortalSetting['logo']['filePath'];
				}
				unset($data['logo']['file']);
			}

			if(isset($data['logo']) || isset($data['row']) || isset($data['order']) || isset($data['limit'])){
				if($portalSettingExist){
					$dao->settingUpdatePortal($data);
				}else{
					$mergedSetting = Hash::expand(Hash::flatten($data) + Hash::flatten($comPortalSetting));
					$dao->settingInsertPortal($mergedSetting);
				}
			}

			if(isset($data['user'])){
				if($userSettingExist){
					$dao->settingUpdateShortcut($data['user']);
				}else{
					$dao->settingInsertShortcut($data['user']);
				}
			}

			if(isset($data['misyori'])){
				$dao->settingSaveMisyori($data['misyori']);
			}
			return;
		}

		// 容量取得
		if($isUserLogon && $this->isUserType(UserType::SHIIRE, UserType::HONBU)){
			$BbsIntTotalFileSize = $dao->afGetBbsIntTotalFileSize ();
			$BbsIntAllComTotalFileSize = $dao->afGetBbsIntAllComTotalFileSize ();
			$BbsIntAllComTotalFileSizeSetting = $dao->afGetBbsIntAllComTotalFileSizeSetting ();
		}


		$this->request = $this->request->withParsedBody ($data + $comPortalSetting + $userPortalSetting);

		// ///////更新後表示用//////////////////////////////////////////////////////////////////////////

		// 未処理データ取得//仕,本のみ
		if($this->isUserType(UserType::SHIIRE, UserType::HONBU)){
			$availableUnprocess = $dao->afGetAvailableUnProcessData ();
		// 利用可能な未処理データを取得
		}
		// 画面に///////////////////////////////////////////////////////////////////////////////////////
		$this->set (
				compact (
						'portalMenu'
						,'availableUnprocess'
						,'comPortalSetting'
						,'BbsIntTotalFileSize'
						,'BbsIntAllComTotalFileSize'
						,'BbsIntAllComTotalFileSizeSetting'
						)
				);
	}

	private function settingUploadFile($file, $logoSetting){
		$root = AspitPath::getPathOfFileServerUpload();
		if(!empty($logoSetting['filePath'])){
			$this->settingDeleteFile($logoSetting['filePath']);
		}
		$kubun = $this->isUserType(UserType::TENPO, UserType::SVR) ? UserType::HONBU : $this->getAspitSession()->logonUserType();
		$subDir = DS.'portal'.DS.'logo'.DS.$kubun.DS.$this->getAspitSession()->logonComCode();
		if(!file_exists($root.$subDir)){
			mkdir($root.$subDir, 777, true);
		}

		move_uploaded_file($file['tmp_name'], $root.$subDir.DS.$file['name']);
		return $subDir.DS.$file['name'];
	}

	private function settingDeleteFile($filePath){
		$root = AspitPath::getPathOfFileServerUpload();
		if(file_exists($root.$filePath)){
			unlink($root.$filePath);
		}
	}

	public function logo(){
		$dao = new TopDao($this);

		$this->autoRender = false;
		$this->viewBuilder()->enableAutoLayout(false);

		$logo = $dao->headerGetPortalLogo();

		if(!$logo['企業ﾛｺﾞﾌｧｲﾙ名ﾌﾙﾊﾟｽ']){
			return;
		}

		return $this->response->withFile(AspitPath::getPathOfFileServerUpload().$logo['企業ﾛｺﾞﾌｧｲﾙ名ﾌﾙﾊﾟｽ']);
	}

}
