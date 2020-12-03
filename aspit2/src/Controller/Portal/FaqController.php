<?php

namespace app\Controller\Portal;

use App\Controller\Portal\BaseAspitPortalController;
use App\Controller\Portal\Dao\Faq\FaqDao;
use Cake\Event\Event;
use Cake\Utility\Hash;
use App\Common\Enum\UserType;
use App\Common\Exception\UnauthorizedAccessException;
use App\Common\Utility\AspitPath;
use Cake\Routing\Router;

class FaqController extends BaseAspitPortalController {

	public function beforeFilter(Event $event){

		return parent::beforeFilter($event);
	}

	/**
	 * 画面初期表示処理用の共通処理。
	 *
	 * index()アクションの中で呼び出されることを想定。
	 *
	 * @param string $browserTitle ブラウザタイトル
	 */
	protected function initializeForPortalIndex(string $browserTitle, bool $needPortalCss = true)
	{
		parent::initializeForPortalIndex($browserTitle);
		$this->viewBuilder()->setLayout('aspit_portal_faq');
		$this->set(compact('needPortalCss'));
	}

	/**
	 * FAQトップ・一覧画面
	 */
	public function index(){
		$this->logger->debug('FAQ一覧覧画面');
		$this->logger->debug('FaqController->index：FAQ一覧画面');
		$this->initializeForPortalIndex('ASPIT ヘルプ', false);

		$dao = new FaqDao($this);

		$masterCount = $this->commonAsideMasterMenu(new FaqDao($this));

		$data = $this->request->getData();
		$data += [
			'selCategory' => $data['hidHoziCategory'] ?? key($this->viewVars['aside_FaqMasterList']),
			'txtKeyword' => $data['hidHoziKeywordTitle'] ?? '',
			'rdoAndOr' => $data['hidHoziAndOr'] ?? 0,
			'dispFlg' => $data['hidHozidispFlg'] ?? 0,
			'ref' => $data['ref'] ?? [],
			'chkSearchAgain' => $data['chkSearchAgain'] ?? false,
		];

		// 絞り込み検索用パラメーターのセット
		$refineParam = [
			'selCategory' => $data['selCategory'],
			'txtKeyword' => $data['txtKeyword'],
			'rdoAndOr' => $data['rdoAndOr'],
			'dispFlg' => $data['dispFlg'],
		];

		$refineDataArray = [];
		if($data['chkSearchAgain']){
			$refineDataArray = $data['ref'];
			$refineDataArray[] = $refineParam;
		}else{
			$refineDataArray = [$refineParam];
		}

		$this->request = $this->request->withParsedBody($data);

		$hikitugiData = [
			'hidHoziCategory' => $data['selCategory'],
			'hidHoziKeywordTitle' => $data['txtKeyword'],
			'hidHoziAndOr' => $data['rdoAndOr'],
			'hidHozidispFlg' => $data['dispFlg'],
			'chkSearchAgain' => $data['chkSearchAgain'],
			'ref' =>  $data['ref'],
		];
		
		$this->set('data', $masterCount ? $dao->indexSerchFaqList($this->request->getData()) : []);
		$this->set('suggest',  addslashes(json_encode( $masterCount ? $dao->indexGetFaqSearchSuggest($this->request->getData()) : [],JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS |JSON_HEX_QUOT)));
		$this->set('hikitugiData', $hikitugiData);
		$this->set('refineDataArray', $refineDataArray);

		$dao->indexInsertSearchHistory($this->request->getData());

	}

	//ダミー
	public function touroku(){

	}

	//ダミー
	public function kakunin(){
		$this->logger->debug('FAQ投稿登録／更新／削除確認画面');
		$this->logger->debug('FaqController->kakunin：FAQ投稿登録／更新／削除確認画面');
		$this->initializeForPortalIndex('ヘルプ');

		// 権限チェック
		if(!in_array($this->getAspitSession()->logonUserType(), [UserType::ASPIT])){
			$portalUrl = AspitPath::getPortalUrl($this->Cookie->read($this->AspitAuth::COOKIE_LOGON_PAGE_TYPE));
			throw new UnauthorizedAccessException($portalUrl);
		}

		$data = $this->request->getData();
		$data += [
			'hidPhase' => $data['hidPhase'] ?? '',
			'hidToukouNo' => $data['hidToukouNo'] ?? '',
			'hidfaqCode' => $data['hidfaqCode'] ?? '',
			'hiddispNo' => $data['hiddispNo'] ?? '',
			'hidCategory' => $data['hidCategory'] ?? '',
			'hiddispFlg' => $data['hiddispFlg'] ?? '',
			'hidtxtTitle' => $data['hidtxtTitle'] ?? '',
			'hidtxtKeyword' => $data['hidtxtKeyword'] ?? '',
			'hidComment' => $data['hidComment'] ?? '',
			'faqCode' => $data['faqCode'] ?? '',
			'dispNo' => $data['dispNo'] ?? '',
			'selCategory' => $data['selCategory'] ?? '',
			'txtTitle' => $data['txtTitle'] ?? '',
			'txtKeyword' => $data['txtKeyword'] ?? '',
			'comment' => $data['comment'] ?? '',
			'hiddispFlg' => $data['dispFlg'] ?? '',
			'hidSubmit' => $data['hidSubmit'] ?? '0',
			'hidSysDate' => $data['hidSysDate'] ?? '',
		];

		$dao = new FaqDao($this);
		$this->commonAsideMasterMenu($dao);
		$faqMaster = $dao->toukouGetFaqMaster();
		switch ($data['hidPhase']) {
			case '0':
			case '1':
				$data['procType'] = '登録';
				if ($data['hidSubmit'] == '1') {
					$data['hidToukouNo'] = $dao->kakuninInsert($data);
					$this->set(compact('data'));
					$this->render("kanryo");
				} else {
					$faqTourokuFaqMaster = $data['selCategory'];
				}
				break;
			case '2':
				$data['procType'] = '修正';
				if ($data['hidSubmit'] == '1') {
					$dao->kakuninUpdate($data);
					$this->set(compact('data'));
					$this->render("kanryo");
				} else {
					$faqTourokuFaqMaster = $data['selCategory'];
				}
				break;
			case '3':
				$data['procType'] = '削除';
				if ($data['hidSubmit'] == '1') {
					$dao->kakuninDelete($data);
					$this->set(compact('data'));
					$this->render("kanryo");
				} else {
					$faqData = $dao->commonGetFaqData($data);
					$data['faqCode'] = trim($faqData[0]['FAQコード']);
					$data['dispNo'] = $faqData[0]['表示順'];
					$data['txtTitle'] = $faqData[0]['タイトル'];
					$data['txtKeyword'] = $faqData[0]['検索キーワード'];
					$data['comment'] = $faqData[0]['内容'];
					$data['dispFlg'] = $faqData[0]['未公開'];
					$rows = $dao->commonGetFaqToukouFaqMasterData($data);
					foreach ($rows as $row) {
						$faqTourokuFaqMaster[] = $row['FAQマスタ番号'];
						$data['selCategory'] = $faqTourokuFaqMaster;
					}
				}
				break;
		}
		$this->set(compact('data', 'faqMaster', 'faqTourokuFaqMaster'));
	}

	//ダミー
	public function itiran(){

	}

	//ダミー
	public function kensaku(){

	}
	
	//ダミー
	public function toukou(){
		$this->logger->debug('FAQ投稿登録／更新画面');
		$this->logger->debug('FaqController->toukou：FAQ投稿登録／更新画面');
		$this->initializeForPortalIndex('ヘルプ');

		// 権限チェック
		if(!in_array($this->getAspitSession()->logonUserType(), [UserType::ASPIT])){
			$portalUrl = AspitPath::getPortalUrl($this->Cookie->read($this->AspitAuth::COOKIE_LOGON_PAGE_TYPE));
			throw new UnauthorizedAccessException($portalUrl);
		}

		$data = $this->request->getData();
		$data += [
			'hidPhase' => $data['hidPhase'] ?? '0',
			'hidToukouNo' => $data['hidToukouNo'] ?? '',
			'hidfaqCode' => $data['hidfaqCode'] ?? '',
			'hiddispNo' => $data['hiddispNo'] ?? '',
			'hidCategory' => $data['hidCategory'] ?? '',
			'hiddispFlg' => $data['hiddispFlg'] ?? '',
			'hidtxtTitle' => $data['hidtxtTitle'] ?? '',
			'hidtxtKeyword' => $data['hidtxtKeyword'] ?? '',
			'hidComment' => $data['hidComment'] ?? '',
			'faqCode' => $data['faqCode'] ?? '',
			'dispNo' => $data['dispNo'] ?? '',
			'selCategory' => $data['selCategory'] ?? '',
			'txtTitle' => $data['txtTitle'] ?? '',
			'txtKeyword' => $data['txtKeyword'] ?? '',
			'comment' => $data['comment'] ?? '',
			'dispFlg' => $data['dispFlg'] ?? '',
		];

		$dao = new FaqDao($this);
		$faqMaster = $dao->toukouGetFaqMaster();
		$session = $this->request->session();
		$faqData = [];
		$faqTourokuFaqMaster = [];
		if ($data['hidPhase'] == '1' || $data['hidPhase'] == '2') {
			//新規以外はFAQデータ読み込み
			$faqData = $dao->commonGetFaqData($data);
			$data['faqCode'] = trim($faqData[0]['FAQコード']);
			$data['dispNo'] = $faqData[0]['表示順'];
			$data['txtTitle'] = $faqData[0]['タイトル'];
			$data['txtKeyword'] = $faqData[0]['検索キーワード'];
			$data['comment'] = $faqData[0]['内容'];
			$data['dispFlg'] = $faqData[0]['未公開'];
			$rows = $dao->commonGetFaqToukouFaqMasterData($data);
			foreach ($rows as $row) {
				$faqTourokuFaqMaster[] = $row['FAQマスタ番号'];
			}
		}
		if ($data['hidPhase'] == '3') {
			$data['hidPhase'] = $session->read('hidPhase');
			$data['faqCode'] = $data['hidfaqCode'];
			$data['dispNo'] = $data['hiddispNo'];
			$data['selCategory'] = $data['hidCategory'];
			$data['dispFlg'] = $data['hiddispFlg'];
			$data['txtTitle'] = $data['hidtxtTitle'];
			$data['txtKeyword'] = $data['hidtxtKeyword'];
			$data['comment'] = $data['hidComment'];
			$faqTourokuFaqMaster = $data['hidCategory'];
		} else {
			$session->write('hidPhase', $data['hidPhase']);
		}
		$this->commonAsideMasterMenu($dao);

		$this->set(compact(
			'data',
			'faqMaster',
			'faqData',
			'faqTourokuFaqMaster'
			));
		$this->set(['notViewTop' =>true]);
	}

	public function meisai(){
		$this->logger->debug('FAQ詳細画面');
		$this->logger->debug('FaqController->meisai：FAQ詳細画面');
		$this->initializeForPortalIndex('ヘルプ');

		$data = $this->request->getData() + [
				'hidPhase' => 0,
				'hidToukouNo' => '',
				'hidSysDate' => date('Y/m/d H:i:s')
		];

		$this->request = $this->request->withParsedBody($data);

		$dao = new FaqDao($this);
		$this->set('faqData', $dao->meisaiGetFaq($this->request->getData('hidToukouNo')));
		$dao->meisaiSaveAggregate(
			$this->request->getData()
			,current($this->request->getHeader('User-Agent'))
		);
		$message = '';
		switch($data['hidPhase']) {
			case 0;
				$message = 'この情報はお役に立ちましたか？';
				break;
			case 1:
				$message = 'ありがとうございます。さらなるサービス向上にむけ、わかりやすかった点、わかりにくかった点をお聞かせください。';
				break;
			case 2:
				$message = 'ありがとうございます。わかり辛かった点やご意見をお聞かせください。サービス改善に活かさせていただきます。';
				break;
			case 3:
				$message = 'ありがとうございます。サービス向上に活かさせていただきます。';
				break;
		}
		$this->set(compact('data','message'));
		$this->commonAsideMasterMenu($dao);
	}

	//ダミー
	public function download(){
	}

	public function masterList(){
		$this->logger->debug('FAQマスタ一覧画面');
		$this->logger->debug('FaqController->masterList：FAQマスタ一覧画面');
		$this->initializeForPortalIndex('ヘルプマスタ');

		if($this->getAspitSession()->logonUserType() != UserType::ASPIT){
			$portalUrl = AspitPath::getPortalUrl($this->Cookie->read($this->AspitAuth::COOKIE_LOGON_PAGE_TYPE));
			throw new UnauthorizedAccessException($portalUrl);
		}

		$dao = new FaqDao($this);
		$this->set(['FaqMasterList' => $dao->commonGetAllFaqMaster()]);
		$this->commonAsideMasterMenu($dao);
	}

	public function masterConfirm(){
		$this->logger->debug('FAQマスタ登録／更新／削除確認画面');
		$this->logger->debug('FaqController->masterConfirm：FAQマスタ登録／更新／削除確認画面');
		$this->initializeForPortalIndex('ヘルプマスタ');

		if($this->getAspitSession()->logonUserType() != UserType::ASPIT){
			$portalUrl = AspitPath::getPortalUrl($this->Cookie->read($this->AspitAuth::COOKIE_LOGON_PAGE_TYPE));
			throw new UnauthorizedAccessException($portalUrl);
		}

		$dao = new FaqDao($this);

		if($this->request->getData('hidSubmit', false)){
			$resultCode = $this->transaction(function() use ($dao){
				if($this->request->getData('hidDelFlg',false)){
					return $dao->masterConfirmDeleteFaqMaster($this->request->getData('faqMasterNo'));
				}else{
					return $dao->masterConfirmSaveFaqMaster($this->request->getData());
				}
			});
			$resultMessage = '';
			switch ($resultCode){
				case CODE_INSERT_SUCCESSFUL:
					$resultMessage = '登録';
					break;
				case CODE_UPDATE_SUCCESSFUL:
					$resultMessage = '修正';
					break;
				case CODE_DELETE_SUCCESSFUL:
					$resultMessage = '削除';
			}
			$this->set(compact('resultMessage'));
			$this->commonAsideMasterMenu($dao);
			$this->viewBuilder()->setTemplate('master_confirm_complete');
			return;
		}

		if($this->request->getData('hidDelFlg',false)){
			$this->request = $this->request->withParsedBody($this->request->getData() + $dao->commonGetFaqMaster($this->request->getData('faqMasterNo')));
		}

		$this->commonAsideMasterMenu($dao);
		$this->set('packages', Hash::combine($dao->commonGetPackages(),'{n}.ｼｽﾃﾑID','{n}.ｼｽﾃﾑ略称'));

	}

	public function masterInput(){
		$this->logger->debug('FAQマスタ登録／更新入力画面');
		$this->logger->debug('FaqController->masterInput：FAQマスタ登録／更新入力画面');
		$this->initializeForPortalIndex('ヘルプマスタ');
		$dao = new FaqDao($this);

		if($this->getAspitSession()->logonUserType() != UserType::ASPIT){
			$portalUrl = AspitPath::getPortalUrl($this->Cookie->read($this->AspitAuth::COOKIE_LOGON_PAGE_TYPE));
			throw new UnauthorizedAccessException($portalUrl);
		}

		$data = $this->request->getData();

		$this->set('packages', Hash::combine($dao->commonGetPackages(),'{n}.ｼｽﾃﾑID','{n}.ｼｽﾃﾑ略称'));
			if(isset($data['faqMasterNo'])){
				$this->request = $this->request->withParsedBody($data + $dao->commonGetFaqMaster($data['faqMasterNo']));
			}else{
				$this->request = $this->request->withParsedBody($data);
			}

		$this->commonAsideMasterMenu($dao);
	}

	public function toukouList(){
		$this->logger->debug('FAQ投稿一覧画面');
		$this->logger->debug('FaqController->masterList：FAQ投稿一覧画面');
		$this->initializeForPortalIndex('ヘルプ投稿一覧',false);

		$dao = new FaqDao($this);
		$data = $this->request->getData();
		$data += [
			'selCategory' => $data['hidHoziCategory'] ?? 0,
			'txtKeyword' => $data['hidHoziKeywordTitle'] ?? '',
			'rdoAndOr' => $data['hidHoziAndOr'] ?? 0,
			'dispFlg' => $data['hidHozidispFlg'] ?? 0,
			'ref' => $data['ref'] ?? [],
			'chkSearchAgain' => $data['chkSearchAgain'] ?? false,
		];

		// 絞り込み検索用パラメーターのセット
		$refineParam = [
			'selCategory' => $data['selCategory'],
			'txtKeyword' => $data['txtKeyword'],
			'rdoAndOr' => $data['rdoAndOr'],
			'dispFlg' => $data['dispFlg'],
		];

		$refineDataArray = [];
		if($data['chkSearchAgain']){
			$refineDataArray = $data['ref'];
			$refineDataArray[] = $refineParam;
		}else{
			$refineDataArray = [$refineParam];
		}

		$this->request = $this->request->withParsedBody($data);

		$hikitugiData = [
			'hidHoziCategory' => $data['selCategory'],
			'hidHoziKeywordTitle' => $data['txtKeyword'],
			'hidHoziAndOr' => $data['rdoAndOr'],
			'hidHozidispFlg' => $data['dispFlg'],
			'chkSearchAgain' => $data['chkSearchAgain'],
			'ref' =>  $data['ref'],
		];

		$this->set('data',$dao->indexSerchFaqList($this->request->getData()));
		$this->set('suggest', json_encode($dao->indexGetFaqSearchSuggest($this->request->getData()),JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS |JSON_HEX_QUOT));
		$this->set('hikitugiData', $hikitugiData);
		$this->set('refineDataArray', $refineDataArray);

		$dao->indexInsertSearchHistory($this->request->getData());

		$this->commonAsideMasterMenu(new FaqDao($this));
	}

	private function commonAsideMasterMenu(FaqDao $dao){
		$masterList = $dao->commonGetAllFaqMaster();
		$this->set('aside_FaqMasterList', Hash::combine($masterList, '{n}.FAQマスタ番号', '{n}.FAQマスタ名'));
		return count($masterList);
	}

	public function fileupload() {

		$this->logger->debug('Wysiwyg file upload');
		$this->logger->debug('WysiwygController->fileupload：Wysiwyg アップロード');


		$data = $this->request->getData();
		
		$dao = new FaqDao($this);
		$id =$dao->fileUploadInsertData($data);

		$res = array("data" => array("link"  =>Router::url(['controller' => 'faq', 'action' => 'image', $id])));

		$this->autoRender = false;
		echo json_encode($res);
	}
	
	public function image($id){
		$dao = new FaqDao($this);
		
		$filePath = $dao->imageGetData($id);
		
		return $this->response->withFile(AspitPath::getPathOfFileServerUpload().$filePath);
	}
}

