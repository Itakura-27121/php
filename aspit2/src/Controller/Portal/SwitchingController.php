<?php
namespace App\Controller\Portal;


use App\Common\Enum\UserType;
use App\Common\Exception\AspitException;
use App\Common\Exception\UnauthorizedAccessException;
use App\Common\Utility\AspitPath;
use App\Controller\Portal\Dao\Switching\SwitchingDao;
use Cake\Utility\Hash;
use App\Common\Enum\Device;

/**
 * ユーザースイッチング用controller
 *
 * PHP版の暫定版。
 * URL:/ASPIT_BASE/portal/logon と対応
 *
 * @category Controller
 */
class SwitchingController extends BaseAspitPortalController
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
	 * 利用者区分を企業区分に変換する。
	 * 
	 * @param 利用者区分
	 * @return 企業区分
	 */
	private function userType2ComType($userType){
		return [
			UserType::ASPIT => UserType::ASPIT,
			UserType::SHIIRE => UserType::SHIIRE,
			UserType::HONBU => UserType::HONBU,
			UserType::TENPO => UserType::HONBU,
			UserType::SVR => UserType::HONBU,
			UserType::MAKER => UserType::MAKER,
		][$userType];
	}

	/**
	 * 紐付け一覧・設定画面
	 */
	public function index(){
		if($this->getAspitSession()->logonUserType() != UserType::ASPIT){
			$portalUrl = AspitPath::getPortalUrl($this->Cookie->read($this->AspitAuth::COOKIE_LOGON_PAGE_TYPE));
			throw new UnauthorizedAccessException($portalUrl);
		}

		// 画面タイトル設定
		if($this->getAspitSession()->adminUserType() == UserType::ASPIT){
			parent::initializeForPortalIndex('ユーザー・企業紐付け設定');
		}else {
			parent::initializeForPortalIndex('ユーザー紐付け設定');
		}

		$dao = new SwitchingDao($this);

		if($dao->isUserSwitching()){
			$this->set(
				'errMessage'
				, 'ユーザースイッチング中は当機能を利用することはできません。'
			);
			return;
		}

		$comRelation = false;
		$reSettingComplete = false;


		// リクエスト情報取得
		$isAdmin = $this->getAspitSession()->logonUserType() == UserType::ASPIT;

		$motoComCd = $this->request->getData('comSelect.motoComCd', '');
		$motoComType = $this->request->getData('comSelect.motoComType','');

		if(!$isAdmin){
			$motoComCd = $this->getAspitSession()->logonComCode();
			$motoComType = $this->userType2ComType($this->getAspitSession()->logonUserType());
		}

		$sakiComCd = $this->request->getData('comSelect.sakiComCd', $isAdmin ? '' : $this->getAspitSession()->logonComCode());
		$sakiComType = $this->request->getData('comSelect.sakiComType', $isAdmin ? '' : $this->userType2ComType($this->getAspitSession()->logonUserType()));
		$users = [];
		$sakiUserList = [];

		if($motoComCd){
			$motoComName = $dao->getComName($motoComCd, $motoComType);
		}
		if($sakiComCd){
			$sakiComName = $dao->getComName($sakiComCd, $sakiComType);
		}
		
		// 端末情報取得
		$isTabletOrSmartphone = $this->eqDeviceType(Device::TABLET) ||  $this->eqDeviceType(Device::SMARTPHONE);

		// 企業紐付け変更リクエストがある場合
		if($isAdmin && $this->request->getData('comSetting') && $this->request->getData('reSetting.update')){
			$dao->setComRel($sakiComCd, $sakiComType, $motoComCd, $motoComType, $this->request->getData('comSetting') == 'delete');
			if($this->request->getData('comSetting') == 'delete'){
				$this->request = $this->request->withParsedBody(
					Hash::remove($this->request->getData(), 'reSetting')
				);
			}
			
			$reSettingComplete = true;
		}

		// 企業紐付けの取得
		$dispComRel = $motoComType != UserType::ASPIT && ($motoComCd != $sakiComCd || $motoComType != $sakiComType);

		if(!empty($sakiComCd) && !empty($motoComCd)){
			$comRelation = $dao->isComRelation($sakiComCd, $sakiComType, $motoComCd, $motoComType);

			if(!$isAdmin && ($motoComCd != $sakiComCd || $motoComType != $sakiComType) && !$comRelation){
				throw new AspitException('企業紐付けがありません。');
			}
		}

		// ユーザ紐付け更新リクエストがあった場合
		if($this->request->getData('reSetting.update')){
			$dao->removeRelationUser(
				$motoComCd
				, $this->request->getdata('userSelect.motoUserId')
				, $this->request->getdata('userSelect.motoUserType')
				, $this->request->getData('reSetting')
			);
			$dao->setRelationUser(
				$sakiComCd
				, $motoComCd
				, $this->request->getdata('userSelect.motoUserId')
				, $this->request->getdata('userSelect.motoUserType')
				, $this->request->getData('reSetting')
			);

			$reSettingComplete = true;
		}

		// 切替元・切替先企業が選択されている場合
		if($this->request->getData('comSelected')){
			$userSettei = $this->request->getData('userSelect.userSettei', '9');
			$motoUserList = [];

			$motoUserList = $dao->getMotoUserList($motoComCd, $motoComType);

			$motoUserId = $this->request->getdata('userSelect.motoUserId', current($motoUserList)['value']);
			$motoUserType = $this->request->getdata('userSelect.motoUserType', current($motoUserList)['data-kbn']);

			if($motoUserId){
				$sakiUserList = $dao->getSakiUserList($sakiComCd, $sakiComType, $motoComCd, $motoUserId, $motoUserType, $userSettei);
				
				$motoUserName =$dao->getUserName($motoComCd, $motoUserId) ;
				$users =  $dao->getRelationUserList($motoComCd, $motoUserId, $motoUserType);
			}
		}

		$this->set(
			compact(
				'motoComName'
				, 'motoComCd'
				, 'motoComType'
				, 'motoUserType'
				, 'sakiComName'
				, 'sakiComCd'
				, 'sakiComType'
				, 'sakiUserType'
				, 'motoUserList'
				, 'sakiUserList'
				, 'comRelation'
				, 'dispComRel'
				, 'motoUserId'
				, 'motoUserName'
				, 'users'
				, 'reSettingComplete'
				, 'isTabletOrSmartphone'
			)
		);
	}

	/**
	 * 企業検索結果画面
	 */
	public function comList(){
		$this->viewBuilder()->autoLayout(false);

		$dao = new SwitchingDao($this);
		
		$this->set('comList',
			$dao->getComList(
				$this->getAspitSession()->logonComCode()
				, $this->userType2ComType($this->getAspitSession()->logonUserType())
				, $this->request->getData()
			)
		);
	}

	/**
	 * CSVダウンロード
	 */
	public function csvDownload(){
		
		if($this->getAspitSession()->logonUserType() != UserType::ASPIT
			&& $this->request->getData('motoComCd') != $this->getAspitSession()->logonComCode()){
			throw new AspitException('企業コードが異なります。');
		}

		$dao = new SwitchingDao($this);

		$motoComCd = $this->request->getData('motoComCd');
		$motoUserType = $this->request->getData('motoUserType');
		$motoUserId = $this->request->getData('motoUserId');
		$motoComName = $dao->getComName($motoComCd, $this->userType2ComType($motoUserType));
		$motoUserName =$dao->getUserName($motoComCd, $motoUserId) ;

		$users =  $dao->getRelationUserList($motoComCd, $motoUserId, $motoUserType);

		$csvBody = implode(
			','
			,[
				'切替元企業コード'
				, '切替元企業名'
				, '切替元会員様コード'
				, '切替元ユーザー名'
				, '切替先企業コード'
				, '切替先企業名'
				, '切替先会員様コード'
				, '切替先ユーザー名'
				, '紐付け操作ユーザーID'
				, '紐付け操作日時'
			]
		)."\r\n";

		$csvBody .= implode(
			array_map(
				function($user) use($motoComCd,$motoUserId,$motoComName,$motoUserName) {
					return implode(
						','
						,[
							$motoComCd
							,$motoComName
							,$motoUserId
							,$motoUserName
							,$user['sakiComCd']
							,$user['sakiComName']
							,$user['sakiUserId']
							,$user['sakiUserName']
							,$user['contUserId']
							,$user['updated']
						]
					)."\r\n";
				}
				, $users
			)
		);
		;
		return $this->getDownloadResponseByString($csvBody,date('Ymd').'_'.$motoUserId.'_ユーザスイッチングDL.csv','csv');
	}
}
