<?php
namespace App\Controller\Portal;


use App\Controller\Portal\Dao\Logon\LogonDao;
use App\Common\Enum\UserType;
use App\Controller\Component\AspitAuthComponent;

/**
 * portalログオン用controller
 *
 * PHP版の暫定版。
 * URL:/ASPIT_BASE/portal/logon と対応
 *
 * @category Controller
 */
class UserLogonController extends BaseAspitPortalController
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
	
	private function indexGetErrMsgBy($errCd){
		return [
			    /** ユーザログオンのエラーコード・データベースエラー */
			    AspitAuthComponent::USER_LOGON_CODE_DATABASE_ERROR => 'データベースエラー(管理者に問い合わせてください)',
			    /** ユーザログオンのエラーコード・入力値不正 */
			    AspitAuthComponent::USER_LOGON_CODE_INVALID_VALUE => "企業コード・会員様コードのいずれかが間違っている為、ログオンに失敗しました。\nログオンし直してください。",
			    /** ユーザログオンのエラーコード・ASPIT管理者ＮＧ */
			    AspitAuthComponent::USER_LOGON_CODE_ASPIT_USER => "ASPIT管理者でのユーザログオンは禁止されています。\nログオンし直してください。",
		][$errCd] ?? false;
	}

	public function index(){
		if(!$this->getAspitSession()->logonComCode()){
			$this->viewBuilder()->setTemplate('error');
			$this->set('errMsg', "セッション情報が不正です。\n管理者に問い合わせてください。");
			return;
		}
		if(!$this->getAspitSession()->logonUserId()){
			$this->viewBuilder()->setTemplate('error');
			$this->set('errMsg', "セッション情報が不正です。\n管理者に問い合わせてください。");
			return;
		}
		if($this->getAspitSession()->logonUserType() != UserType::ASPIT){
			$this->viewBuilder()->setTemplate('error');
			$this->set('errMsg', "表示権限がありません。\n管理者にてログイン後、表示してください。");
			return;
		}

		$dao = new LogonDao($this);

		if(!$dao->afIsAdmin()){
			$this->viewBuilder()->setTemplate('error');
			$this->set('errMsg', "表示権限がありません。\n管理者にてログイン後、表示してください。");
			return;
		}
		
		if($errCd = $this->request->getQuery('errCd')){
			$this->set('errMsg', $this->indexGetErrMsgBy($errCd));
		}
		
		$this->Cookie->write('portal_TopDispUserLogon', '');
	}
}
