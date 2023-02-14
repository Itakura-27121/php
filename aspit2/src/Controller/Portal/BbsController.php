<?php
/**
 * Aspit
 */
declare(strict_types = 1);

namespace App\Controller\Portal;

use App\Controller\Portal\Dao\Bbs\BbsDao;
use App\Controller\Portal\Dao\Top\TopDao;
use App\Common\Dao\Portal\PortalCommonDao;
use App\Common\Exception\UnauthorizedAccessException;
use Cake\Network\Exception\BadRequestException;
use Cake\Utility\Hash;
use App\Common\Exception\AspitException;
use App\Common\Enum\UserType;
use App\Common\Enum\Portal\FileExtentionsImageType;
use App\Common\Enum\Portal\FileExtentionsPdfType;
use App\Common\Utility\AspitPath;
use App\Common\Utility\Mail;
use App\Common\Utility\StringUtility;

/**
 * 掲示板画面コントローラー
 *
 * PHP版の暫定版。
 * URL:/ASPIT_BASE/portal/bbs と対応
 *
 * @category Controller
 */
class BbsController extends BaseAspitPortalController {
	/**
	 * 画面Revision。
	 */
	const REVISION = '17.8.7';
	const CON_ASPIT = "1";
	const CON_SHIIRE_CD   = 0;
	const CON_EIGYO_CD    = 1;
	const CON_KIGYO_NM    = 2;
	const CON_TENPO_NM    = 3;
	const CON_TOUKOU_DATE = 4;
	const CON_TITLE       = 5;
	const CON_KAITOU_DATE = 6;
	const CON_NAIYOU      = 7;
	const CON_KAITOU_FLG  = 8;
	const CON_JUYO_FLG    = 9;
	const CON_START_DATE  = 10;
	const CON_END_DATE    = 11;
	const CON_FILE_FLG    = 12;
	const MAIL_ADDRESS_FROM = "aspit@cosmicb.co.jp";

	private $hikitugidata = array(
			'hidMovePage' => '',
			'hidDispNum' => '',
			"hidSrcKeyWord" => '',
			"hidSrcKeyWordRdoAnd" => '',
			"hidSrcChkJitoukou" => '',
			"hidSrcChkShiiresaki" => '',
			"hidSrcChkFc" => '',
			"hidSrcChkGaishoku" => '',
			"hidSrcChkMaker" => '',
			"hidSrcChkTorihikisaki" => '',
			"hidSrcKeyWordChkTitle" => '',
			"hidSrcKeyWordChkNaiyou" => '',
			"hidSrcKeyWordChkToukou" =>  '',
			"hidSrcFromYear" => '',
			"hidSrcFromMonth" => '',
			"hidSrcFromDay" => '',
			"hidSrcToYear" => '',
			"hidSrcToMonth" => '',
			"hidSrcToDay" => '',
			"hidSrcChkImportant" => '',
			"hidSrcChkFile" => '',
			"hidSrcChkUnread" => '',
			"hidSrcChkUnanswer" => '',
			"hidSrcChkWait" => '',
			'chkSearchAgain' => '',
			'ref' => '',
	);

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
	 * 画面初期表示処理用の共通処理。（未稿）
	 *
	 * index()アクションの中で呼び出されることを想定。
	 * 今は仮にUNDER CONSTRUCTIONページに遷移するようにしてある。
	 *
	 * @param string $browserTitle ブラウザタイトル
	 */
	protected function initializeForPortalIndex(string $browserTitle)
	{
		parent::initializeForPortalIndex($browserTitle);

		//・AspitPortalViewとaspit_portalレイアウトを指定
		$this->viewBuilder()->setClassName('AspitPortalBbs');
	}

	public function index(){

		$this->logger->debug('社外掲示板トップ画面');
		$this->logger->debug('BbsController->index：トップ');
		$this->initializeForPortalIndex('社外掲示板トップ');

		// ASPIT管理者は詳細検索画面へリダイレクト
		if(in_array($this->getAspitSession()->logonUserType(), [UserType::ASPIT])){
			return $this->redirect(['controller' => 'Bbs', 'action' => 'kensaku']);
		}

		// 権限チェック
		if(!in_array($this->getAspitSession()->logonUserType(), [UserType::HONBU, UserType::TENPO, UserType::SHIIRE, UserType::MAKER])){
			$portalUrl = AspitPath::getPortalUrl($this->Cookie->read($this->AspitAuth::COOKIE_LOGON_PAGE_TYPE));
			throw new UnauthorizedAccessException($portalUrl);
		}

		$data = array();
		// 初期値のセット
		$data = $this->request->getData();

		$topDao = new TopDao($this);

		// ポータル設定の取得
		$portalControl = $topDao->commonGetPortalcontrol();

		// 企業設定の取得
		$kigyoSetting = $topDao->commonGetItiranInfo($portalControl);
		$kigyoSetting['NEW表示期間'] = $portalControl['NEW表示期間'];

		$showBbs = !$this->isUserType(UserType::ASPIT, UserType::SVR);
		$bbs = [];
		$bbsCountList = [];
		if($showBbs){
			// 掲示板情報の取得
			$bbs = $this->genelateBbs($topDao, $kigyoSetting);
		}
		// サイドバー部分の一覧取得
		$bbsMenu = self::generateBbsMenuItem($topDao);

		// ビュー側変数のセット
		$this->set(compact('bbsMenu', 'data', 'bbs', 'hikitugiData', 'kigyoSetting'));
	}

	/**
	 * 詳細画面
	 *
	 * URL:/ASPIT_BASE/bbs/detail で呼ばれる
	 */
	public function detail(){
		$this->logger->debug('社外掲示板詳細画面');
		$this->logger->debug('BbsController->detail：詳細');
		$this->initializeForPortalIndex('社外掲示板');

		if(!in_array($this->getAspitSession()->logonUserType(), [UserType::ASPIT, UserType::SHIIRE, UserType::HONBU, UserType::TENPO, UserType::MAKER])){
			$portalUrl = AspitPath::getPortalUrl($this->Cookie->read($this->AspitAuth::COOKIE_LOGON_PAGE_TYPE));
			throw new UnauthorizedAccessException($portalUrl);
		}

		$aspitSession = $this->getAspitSession();
		$logonComCode = $aspitSession->logonComCode();		// 企業CD
		$logonBrcCode = $aspitSession->logonBrcCode();		// 店舗CD取得
		$logonUserType = $aspitSession->logonUserType();	// 利用者区分

		$data = $this->request->getData() + [
			'hidMovePage' => 1,
			'hidDispNum' => 10,
			'hidSrcKeyWord' => '',
			'hidSrcKeyWordRdoAnd' => '',
			'hidSrcKeyWordChkTitle' => '',
			'hidSrcKeyWordChkNaiyou' => '',
			'hidSrcKeyWordChkToukou' => '',
			'hidSrcFromYear' => '',
			'hidSrcFromMonth' => '',
			'hidSrcFromDay' => '',
			'hidSrcToYear' => '',
			'hidSrcToMonth' => '',
			'hidSrcToDay' => '',
			'hidSrcChkImportant' => '',
			'hidSrcChkFile' => '',
			'hidSrcChkUnread' => '',
			'hidSrcChkUnanswer' => '',
			'hidSrcChkWait' => '',
			'hidSrcPrevSqlWhere' => '',
			'hidSrcChkFc' => '',
			'hidSrcChkGaishoku' => '',
			'hidSrcChkJitoukou' => '',
			'hidSrcChkMaker' => '',
			'hidSrcChkShiiresaki' => '',
			'hidSrcChkTorihikisaki' => '',
			'chkSearchAgain' => '',
			'hidDispMode' => '',
			'hidSeqNo' => '',
			//'hidToukouCd' => 'KEI075204  ',
			'hidToukouCd' => '',
			//'hidToukouCdCsv' => 'KEI075204  ,KEI075205  ,KEI075206  ,KEI075207  ,KEI075208  ,KEI075209  ,KEI075210  ,KEI075211  ,KEI075212  ,KEI075213  ,KEI075214  ',
			'hidToukouCdCsv' => '',
			'hidSysDate' => '',
			'hidSessionID' => '',
			'hidFlgDel' => '',
			'hidDispMode' => '',
			'hidProcid' => '',
			'hidKaisou' => '0',
			'hidUpdFlg' => '',
			'hidParentSeqNo' => '',
			'chkUnReaded' => '',
			'apblnUnAnswered' => '',
			'selHyoujiKensuList' => 0,
			'selPageNo' => 1,
			'hidPageNo' => 1,
			'hidMaxCount' => 0,
			'hidMaxPage' => 1
		];

		$data['selPageNo'] = $data['hidPageNo'];

		$dao = new BbsDao($this);

		if ($data['hidFlgDel'] == 1) {
			//1の場合削除処理
			$this->set(
				compact(
					'data'
					)
				);
		} else {
			//1以外の場合読込処理
			$data['comCd'] = $logonComCode;
			$data['brcCd'] = $logonBrcCode;
			$data['userType'] = $logonUserType;
			if ($logonUserType == '4') {
				$data['xintComType'] = '3';
			} else {
				$data['xintComType'] = $logonUserType;
			}

			if($logonUserType != UserType::ASPIT){
				$dao->detailCreateStatus($data['hidToukouCd']);
			}

			//掲示板投稿データ取得
			$afGetBBSData = $dao->commonGetBBSDataSingleRecord($data);

			//連番取得
			$afGetRenbanKaitou = $dao->detailGetRenbanKaitou($data);

			//掲示板回答データ取得
			if ($data['selHyoujiKensuList'] != 0) {
				//全件以外の場合はまず全件件数を取得
				$kept = $data['selHyoujiKensuList'];
				$data['selHyoujiKensuList'] = 0;
				$afGetKaitouList = $dao->detailGetKaitouList($data);
				$data['hidMaxCount'] = count($afGetKaitouList);	//全件件数
				$data['selHyoujiKensuList'] = $kept;
				if($data['hidMaxCount'] && $data['hidPageNo'] > ceil($data['hidMaxCount'] / $data['selHyoujiKensuList'])){
					$data['hidPageNo'] = ceil($data['hidMaxCount'] / $data['selHyoujiKensuList']);
				}
			}
			$afGetKaitouList = $dao->detailGetKaitouList($data);
			$afGetKaitouListCount = count($afGetKaitouList);	//件数
			if ($data['selHyoujiKensuList'] == 0) {
				$data['hidMaxCount'] = $afGetKaitouListCount;
				$data['hidMaxPage'] = 1;
			} else {
				$data['hidMaxPage'] = ceil($data['hidMaxCount'] / $data['selHyoujiKensuList']);
			}

			$dao->detailAsRead($data['hidToukouCd']);

			$afGetToukouNo = explode(',', str_replace("'", "", $data['hidToukouCdCsv']));


			// サイドバー部分の一覧取得
			$bbsMenu = self::generateBbsMenuItem(new TopDao($this));

			$this->set(
				compact(
					'data',
					'bbsMenu',
					'afGetBBSData',
					'afGetRenbanKaitou',
					'afGetKaitouList',
					'afGetKaitouListCount',
					'afGetToukouNo'
					)
				);
		}
	}

	/**
	 * 画像表示部分の処理
	 */
	public function filedownload()
	{
		$this->logger->debug('社外掲示板ファイル読み込み');
		$this->logger->debug('BbsController->filedownload：ファイル読み込み表示');

		$this->initializeForPortalIndex('社外掲示板');

		$data = array();
		$data = $this->request->getQuery();

		$dao = new BbsDao($this);

		$file = $dao->filedownloadGetFile($data);

		$this->autoRender = false;
		$this->viewBuilder()->enableAutoLayout(false);

		// ファイルの拡張子取得
		$ext = substr($file['ﾌｧｲﾙ名'], strrpos($file['ﾌｧｲﾙ名'], '.') + 1);

		if(in_array(strtolower($ext), array_map('strtolower', FileExtentionsImageType::getList())) && $this->response->getMimeType($ext)){
			$type=$ext; // 画像ファイル
		}
		elseif(in_array(strtolower($ext), array_map('strtolower', FileExtentionsPdfType::getList () ) )) {
			$type = 'pdf'; // PDFファイル
		}
		else{
			$type = 'bin';
		}

		if(isset($file['ﾌｧｲﾙ'])){
			// ドライバが古かった場合、16進数で返る為変換処理を行う
			if(ctype_xdigit($file['ﾌｧｲﾙ'])){
				$file['ﾌｧｲﾙ'] = hex2bin($file['ﾌｧｲﾙ']);
			}
			if($type == 'bin'){
				return $this->response->withType($type)->withStringBody(($file['ﾌｧｲﾙ']))->withDownload($file['ﾌｧｲﾙ名']);
			}
			return $this->response->withType($type)->withStringBody(($file['ﾌｧｲﾙ']))->withHeader('Content-Disposition', 'inline; filename="' . $file['ﾌｧｲﾙ名'] . '"');
		}else{
			$res = $this->response->withType($type)->withFile(AspitPath::getPathOfFileServerUpload().$file['フルパス'], ['download' => $type == 'bin', 'name' => $file['ﾌｧｲﾙ名']]);
			if($type != 'bin'){
				$res= $res->withHeader('Content-Disposition', 'inline; filename="' . $file['ﾌｧｲﾙ名'] . '"');
			}
			return $res;
		}
	}

	/**
	 * 社外掲示板回答返信画面（ajax専用）
	 * @throws BadRequestException
	 */
	public function kaitou(){
		if(!$this->request->is('ajax')) {
			throw new BadRequestException();
		}
		$this->logger->debug('社外掲示板回答返信');
		$this->logger->debug('BbsController->kaitou：社外掲示板回答返信処理');

		// リクエストパラメータ値の取得、セット
		$data = $this->request->getData() + [
			'hidToukouCd' => '',
			'hidSeqNo' => '',
			'hidParentSeqNo' => '',
			'hidKaisou' => '',
			'hidUpdFlg' => '',
			'hidProcid' => '',
			'hidSessionID' => '',
			'hidPhase' => '0',
			'hidMode' => '0'
		];
		//ワーク操作用に作成日時を取得
		if($data['hidSysDate'] == '') {
			$data['hidSysDate'] = date('Y/m/d H:i:s');
		}
		if($data['hidKaisou'] >= 98){
			return $this->response->withStatus(405, 'limit-response');
		}

		$dao = new BbsDao($this);
		if($data['hidSeqNo'] == 0) {
			// 掲示板情報取得
			$bbsData = $dao->kaitouGetBbsInfomations($data);
			$kaitouData = ['txtTitle' => "Re:" . $bbsData[0]['ﾀｲﾄﾙ']];
		} else {
			// 回答情報取得
			if($data['hidUpdFlg'] == 1){
				if($data['hidParentSeqNo'] != 0){
					$bbsData = $dao->kaitouGetKaitouInfomations($data);
				}else{
					$bbsData = $dao->kaitouGetBbsInfomations($data);
				}
				$kaitou = $dao->kaitouGetKaitouInfomations(['hidUpdFlg' => 0] + $data);
				$kaitouData = [
						'txtTitle' => $kaitou[0]['ﾀｲﾄﾙ'],
						'chkMustRes' => $kaitou[0]['要回答ﾌﾗｸﾞ'],
						'chkImportant' => $kaitou[0]['重要ﾌﾗｸﾞ'],
						'txtNaiyou' => $kaitou[0]['内容'],
				];
			}else{
				// 回答情報取得
				$bbsData = $dao->kaitouGetKaitouInfomations($data);
				$kaitouData = ['txtTitle' => "Re:" . $bbsData[0]['ﾀｲﾄﾙ']];
			}
		}

		// 画面モードの判定を行う
		if($bbsData[0]['要回答ﾌﾗｸﾞ'] == 1) {
			// 回答モード
			$data['hidMode'] = 0;
			$modeData['title'] = '回答';
		} else {
			// 返信モード
			$data['hidMode'] = 1;
			$modeData['title'] = '返信';
		}

		// 画面表示一覧
		if($data['hidSeqNo'] == 0 || $data['hidUpdFlg'] == 1 && $data['hidParentSeqNo'] == 0) {
			// 掲示板情報の表示
			$dispData['title'] = $bbsData[0]['ﾀｲﾄﾙ'];
			$dispData['userHeader'] = '投稿者';
			$dispData['user'] = $bbsData[0]['名称'];
			$dispData['email'] = trim(($bbsData[0]['ﾒｰﾙｱﾄﾞﾚｽ']) ?? ""); //NULL処理追加
			$dispData['dateHeader'] = '投稿日';
			$dispData['date'] = StringUtility::formatYMDWHMjp($bbsData[0]['投稿日']);
			$dispData['contents'] = $bbsData[0]['内容'];
			if($bbsData[0]['回答期限日']){
				$dispData['kigen'] = StringUtility::formatYMDWjp($bbsData[0]['回答期限日']);
			}
			$dispData['file'] = array_filter(['ﾌｧｲﾙ名' => $bbsData[0]['ﾌｧｲﾙ名'], 'ファイルサイズ' => $bbsData[0]['ファイルサイズ']]);
			$dispData['youkaito'] = ($bbsData[0]['要回答ﾌﾗｸﾞ'] == '1') ? '有り' : 'なし';
			$dispData['juyo'] = $bbsData[0]['重要ﾌﾗｸﾞ'];
			$dispData['keisaifrom'] = $bbsData[0]['掲載期間開始日'];
			$dispData['keisaito'] = $bbsData[0]['掲載期間終了日'];
		} else {
			// 回答/返信情報の表示
			$dispData['title'] = $bbsData[0]['ﾀｲﾄﾙ'];
			$dispData['userHeader'] = '回答者';
			$dispData['user'] = $bbsData[0]['回答者名称'];
			$dispData['email'] = trim(($bbsData[0]['ﾒｰﾙｱﾄﾞﾚｽ']) ?? ""); //NULL処理追加
			$dispData['dateHeader'] = '最終更新日時';
			$dispData['date'] = StringUtility::formatYMDWHMjp($bbsData[0]['更新日付']);
			$dispData['contents'] = $bbsData[0]['内容'];
			$dispData['kigen'] = '';
			$dispData['file'] = array_filter(['ﾌｧｲﾙ名' => $bbsData[0]['ﾌｧｲﾙ名'], 'ファイルサイズ' => $bbsData[0]['ファイルサイズ']]);
			$dispData['youkaito'] = ($bbsData[0]['要回答ﾌﾗｸﾞ'] == '1') ? '有り' : 'なし';
			$dispData['keisaifrom'] = '';
			$dispData['juyo'] = $bbsData[0]['重要ﾌﾗｸﾞ'];
			$dispData['keisaito'] = '';
			$dispData['seqNo'] = $bbsData[0]['連番'];
		}

		if($data['hidSeqNo'] != 0 && $data['hidUpdFlg'] == 1) {
			// ファイル情報取得
			$this->getConn()->beginTransaction();
			try {
				$wkFiles = $dao->kaitouGetFileInfomations($data);

				$this->getConn()->commit();

			} catch (AspitException $e) {
				$wkFiles = Null;
				$this->getConn()->rollback();
				$this->set('resultMessage', $e->getMessage());
				$this->viewBuilder()->setTemplate('error_kaitou');
			}
		}

		$this->request = $this->request->withParsedBody($kaitouData + $data);

		$this->set(
			compact(
				'modeData',
				'dispData',
				'wkFiles'
			)
		);
		$this->set('hidUpdFlg',$data['hidUpdFlg']);
	}

	/**
	 * 社外掲示板回答返信確認画面(ajax専用)
	 * @throws BadRequestException
	 */
	public function kaitouKakunin() {
		if(!$this->request->is('ajax')) {
			throw new BadRequestException();
		}
		$this->logger->debug('社外掲示板回答返信確認');
		$this->logger->debug('BbsController->kaitouKakunin：社外掲示板回答返信確認処理');

		// リクエストパラメータ値の取得
		$data = $this->request->getData() + [
			'hidToukouCd' => '',
			'hidSeqNo' => '',
			'hidKaisou' => '0',
			'hidUpdFlg' => '',
			'hidSessionID' => '',
			'hidPhase' => '0',
			'hidSysDate' => '',
			'hidMode' => '0',
			'txtTitle' => '',
			'chkMustRes' => '',
			'chkImportant' => '',
			'txtNaiyou' => ''
		];
		if($data['hidKaisou'] >= 98){
			return $this->response->withStatus(405, 'limit-response');
		}

		$dao = new BbsDao($this);

		// フェーズ別の処理実行
		if(($data["hidPhase"] ?? 0) == 0) {
			// 画面表示時
			// ワークテーブルの取得
			$wkFiles = $dao->kaitouKakuninGetWkTableFileInfomations($data);
			// ユーザ情報の取得
			$userData = $dao->kaitouKakuninGetUserInfomations($data);
			if (empty($userData)) {
				$data['user'] = "";
				$data['email'] = "";
			} else {
				$data['user'] = $userData[0]['名称'];
				$data['email'] = trim(($userData[0]['ﾒｰﾙｱﾄﾞﾚｽ']) ?? ""); //NULL処理追加
			}

			// 画面項目設定
			// 画面モードの判定を行う
			if($data['hidMode'] == 0) {
				// 回答/返信に対する回答モード
				$modeData['title'] = '回答';
				$modeData['userHeader'] = '回答者';
			} else {
				// 回答/返信に対する返信モード
				$modeData['title'] = '返信';
				$modeData['userHeader'] = '返信者';
			}
		} else {
			// 投稿ボタン押下時、投稿処理
			$this->getConn()->beginTransaction();
			try {
				if($data["hidUpdFlg"] == 0) {
					// 回答の登録処理
					$data["newSeqNo"] = $dao->kaitouKakuninInsertKaitou($data);
				} else {
					// 回答の修正処理
					$dao->kaitouKakuninUpdateKaitou($data);
					$data["newSeqNo"] = $data["hidSeqNo"] ;
				}
				// 添付ファイルの登録、更新処理
				$dao->kaitouKakuninInsertAttachFile($data);

				$this->getConn()->commit();

			} catch (AspitException $e) {
				$this->getConn()->rollback();
				$this->set('resultMessage', $e->getMessage());
				$this->viewBuilder()->setTemplate('error_kaitouKakunin');
			}

			//メール送信
			$this->kaitouKakuninSendKaitouMail($data);
		}

		$this->set(
			compact(
				'data',
				'modeData',
				'wkFiles'
				)
			);
	}

	/**
	 * 結果表示画面を表示する
	 */
	public function kekka(){
		$this->logger->debug('結果画面');
		$this->logger->debug('BbsController->kekka：結果画面表示');

		$data = $this->request->getData();
		$apstrMsg =$this->getMessage((int)$data['resultCd']);
		$this->set($data);
		$this->set(compact('apstrMsg'));
	}

// 	private function afSendKaitouMail($data){
// 		$userType = $this->getAspitSession()->logonUserType();
// 		if(!data['hidProcid'] != 'bbs' || !in_array($userType, [UserType::TENPO, UserType::HONBU, UserType::SHIIRE])) {
// 			return true;
// 		}
// 		$isUpdate = ($data['hidMode'] ?? 1) != 2;

// 		If ($userType == UserType::SHIIRE) {
// 			$userType = BbsDao::P_CON_USER_TYPE_KIGYO;
// 			$xKigyoColumn = "企業";
// 			$xTenpoColumn = "店舗";
// 		} else {
// 			$userType = BbsDao::P_CON_USER_TYPE_SHIIRESAKI;
// 			$xKigyoColumn = "仕入先";
// 			$xTenpoColumn = "営業所";
// 		}

// 		$dao = new BbsDao($this);

// 		$toukousakis = $dao->afCreateSQLKaitouToukousakiData($data, $isUpdate, $userType);
// 		$errorShiireEigyo = [];

// 		//新規・修正チェック
// 		If (!$isUpdate) {
// 			$xToukouTxt = "新規投稿";
// 		} else {
// 			$xToukouTxt = "修正投稿";
// 		}

// 		foreach ($toukousakis as $toukousaki){
// 			$dao->afCreateSQLMailContent($userType, $toukousaki[$xKigyoColumn.'CD'], $toukousaki[$xTenpoColumn.'CD'], false);
// 			$subject = $this->afMakeMailSubject($toukousaki[$xKigyoColumn.'CD'], $toukousaki[$xTenpoColumn.'CD'], $vToukouText, $toukousaki['重要ﾌﾗｸﾞ']);
// 			$body = $this->afMakeMailBody(1, $toukousaki['ﾀｲﾄﾙ'], $toukousaki['内容'], $toukousaki['要回答ﾌﾗｸﾞ'], '', $toukousaki['添付ﾌﾗｸﾞ'], '', $toukousaki['回答日']);

// 			if(!$this->afSendMail($vMailSendAddress, $vSubject, $vBody)){
// 				//メール送信失敗
// 				$xErrorLogTxt = "";
// 				$xErrorLogTxt .= "【投稿番号】" . $apstrToukouCd;
// 				$xErrorLogTxt .= "【メールアドレス】" . $vMailSendAddress;
// 				$xErrorLogTxt .= "【" . $xKigyoColumn . "CD】" . $code1;
// 				$xErrorLogTxt .= "【" . $xTenpoColumn . "CD】" . $code2;
// 				$errorShiireEigyo[]
// 					=  "【" . $xKigyoColumn . "】".$toukousaki[$xKigyoColumn.'略称']."【" . $xTenpoColumn . "名】".$toukousaki[$xTenpoColumn.'名称'];
// 				//Call csOutputLogTxt(Err.Number, "afSendMail(kakunin.asp):メール送信失敗" . xErrorLogTxt, "Error",$apstrtProcid)
// 			}
// 		}

// 		if(empty($errorShiireEigyo)){
// 			return true;
// 		}

// 		$this->set('resultShiireEigyoCsv', implode("." ,$errorShiireEigyo));
// 		return false;
// 	}

	public function file(){
		$data = $this->request->getData()
				+ $this->request->getQuery();
		$dao = new BbsDao($this);
		$data['hidFileName'] = $dao->commonGetFileName($data['hidSysDate']);

		$this->set($data);
	}

	public function fileupload(){
		$this->autoRender = false;
		$this->viewBuilder()->enableAutoLayout(false);
		$this->response = $this->response->withType('text');

		$data = $this->request->getData()
				+ $this->request->getQuery();

		if(($data['fileInput']['error'] ?? false) && $data['fileInput']['error'] != UPLOAD_ERR_NO_FILE){
			echo json_encode(['success' => false, 'message' => 'ファイルアップロードに失敗しました。' ]);
			return;
		}

		$dao = new BbsDao($this);
		if(!empty($data['hidDelFlg'])){
			$dao->fileUploadDeleteFile($data);
		}else{
			$dao->fileUploadInsertFile($data);
		}

		echo json_encode(['success' => true, 'message' => '' ]);
	}

	public function wkFileDownload(){
		$this->autoRender = false;
		$this->viewBuilder()->enableAutoLayout(false);

		$data = $this->request->getQuery();

		$dao = new BbsDao($this);
		$file = $dao->wkFileDownloadGetWKfile($data['fileName'], $data['sysDate'], $data['seqNo'] ?? 0, $data['toukouCd'] ?? '');

		// ファイルの拡張子取得
		$ext = substr($file['ﾌｧｲﾙ名'], strrpos($file['ﾌｧｲﾙ名'], '.') + 1);

		if(in_array(strtolower($ext), array_map('strtolower', FileExtentionsImageType::getList())) && $this->response->getMimeType($ext)){
			$type=$ext; // 画像ファイル
		}
		elseif(in_array(strtolower($ext), array_map('strtolower', FileExtentionsPdfType::getList () ) )) {
			$type = 'pdf'; // PDFファイル
		}
		else{
			$type = 'bin';
		}

		if(isset($file['ﾌｧｲﾙ'])){
			// ドライバが古かった場合、16進数で返る為変換処理を行う
			if(ctype_xdigit($file['ﾌｧｲﾙ'])){
				$file['ﾌｧｲﾙ'] = hex2bin($file['ﾌｧｲﾙ']);
			}
			if($type == 'bin'){
				return $this->response->withType($type)->withStringBody(($file['ﾌｧｲﾙ']))->withDownload($file['ﾌｧｲﾙ名']);
			}
			return $this->response->withType($type)->withStringBody(($file['ﾌｧｲﾙ']))->withHeader('Content-Disposition', 'inline; filename="' . $file['ﾌｧｲﾙ名'] . '"');
		}else{
			$res = $this->response->withType($type)->withFile(AspitPath::getPathOfFileServerUpload().$file['フルパス'], ['download' => $type == 'bin', 'name' => $file['ﾌｧｲﾙ名']]);
			if($type != 'bin'){
				$res= $res->withHeader('Content-Disposition', 'inline; filename="' . $file['ﾌｧｲﾙ名'] . '"');
			}
			return $res;
		}
	}

	/**
	 * ワークテーブルのファイル情報を削除する
	 */
	public function wkFileDelete(){
		$this->autoRender = false;
		$this->viewBuilder()->enableAutoLayout(false);

		$data = $this->request->getData();

		$dao = new BbsDao($this);
		$dao->commonDeleteWkFiles($data);
	}

	/**
	 * エラー画面を表示する
	 * @param string: $resultMessage エラーメッセージ
	 */
	private function commonAsError($resultMessage){
		$this->viewBuilder()->setTemplate('error');
		$data = $this->request->getData();
		$this->set($data);

		$apstrtProcid = $data['hidProcid'];

		if ($this->request->getData('hidIntraFlg', -1) == 0) {
			$apstrtProcid = 'bbs';
		}
		if($this->request->getData('hidIntraFlg', -1) == 1){
			$apstrtProcid = 'Intra';
		}
		$this->set(compact('apstrtProcid', 'resultMessage'));
	}

	/**
	 * 検索画面
	 *
	 * URL:/ASPIT_BASE/bbs/kunsaku で呼ばれる
	 */
	public function kensaku() {
		$this->logger->debug('社外掲示板検索条件画面');
		$this->logger->debug('BbsController->kensaku：検索画面表示');

		$this->initializeForPortalIndex('社外掲示板');



		if(!in_array($this->getAspitSession()->logonUserType(), [UserType::HONBU, UserType::TENPO, UserType::SHIIRE, UserType::ASPIT, UserType::MAKER])){
			$portalUrl = AspitPath::getPortalUrl($this->Cookie->read($this->AspitAuth::COOKIE_LOGON_PAGE_TYPE));
			throw new UnauthorizedAccessException($portalUrl);
		}

		//◆ 引継値を取得
		$data = $this->request->getData();
		$data += [
			'apintDispNum' => $data['hidDispNum'] ?? 10,
			'hidMovePage' => ($data['hidMovePage'] ?? 1)?:1,
			"apstrKeyword" => $data["hidSrcKeyWord"] ?? '',
			"apintKeywordRdoAnd" => $data["hidSrcKeyWordRdoAnd"] ?? 0,
			"apblnChkJitoukou" => $data["hidSrcChkJitoukou"] ?? 0,
			"apblnChkShiiresaki" => $data["hidSrcChkShiiresaki"] ?? 0,
			"apblnChkFc" => $data["hidSrcChkFc"] ?? 0,
			"apblnChkGaishoku" => $data["hidSrcChkGaishoku"] ?? 0,
			"apblnChkMaker" => $data["hidSrcChkMaker"] ?? 0,
			"apblnChkTorihikisaki" => $data["hidSrcChkTorihikisaki"] ?? 0,
			"apblnKeywordChkTitle" => $data["hidSrcKeyWordChkTitle"] ?? true,
			"apblnKeywordChkNaiyou" => $data["hidSrcKeyWordChkNaiyou"] ?? 0,
			"apblnKeywordChkToukou" => $data["hidSrcKeyWordChkToukou"] ?? 0,
			"apintFrom_Y" => $data["hidSrcFromYear"] ?? date('Y'),
			"apintFrom_M" => $data["hidSrcFromMonth"] ?? date('m'),
			"apintFrom_D" => $data["hidSrcFromDay"] ?? date('d'),
			"apintTo_Y" => $data["hidSrcToYear"] ?? date('Y'),
			"apintTo_M" => $data["hidSrcToMonth"] ?? date('m'),
			"apintTo_D" => $data["hidSrcToDay"] ?? date('d'),
			"apblnSearchChkImportant" => $data["hidSrcChkImportant"]?? 0,
			"apblnSearchChkFile" => $data["hidSrcChkFile"]?? 0,
			"apblnSearchChkUnread" => $data["hidSrcChkUnread"]?? 0,
			"apblnSearchChkUnanswer" => $data["hidSrcChkUnanswer"]?? 0,
			"apblnSearchChkWait" => $data["hidSrcChkWait"]?? 0,
			'chkSearchAgain' => $data['again'] ?? false,
			'ref' => $data['ref'] ?? [],
		];
		if(!($data['apblnChkJitoukou']
				|| $data['apblnChkShiiresaki']
				|| $data['apblnChkFc']
				|| $data['apblnChkGaishoku']
				|| $data['apblnChkMaker']
				|| $data['apblnChkTorihikisaki'])){
			$data['apblnChkJitoukou'] = 1;
			$data['apblnChkShiiresaki'] = 1;
			$data['apblnChkFc'] = 1;
			$data['apblnChkGaishoku'] = 1;
			$data['apblnChkMaker'] = 1;
			$data['apblnChkTorihikisaki'] = 1;
		}

		// 絞り込み検索用パラメーターのセット
		$refineParam = [
				'txtKeyword' => $data['apstrKeyword'],
				'keywordRdoAnd' => $data['apintKeywordRdoAnd'],
				'chkKeywordTitle' => $data['apblnKeywordChkTitle'],
				'chkKeywordNaiyou' => $data['apblnKeywordChkNaiyou'],
				'chkKeywordToukou' => $data['apblnKeywordChkToukou'],
				'selFromYear' => $data['apintFrom_Y'],
				'selFromMonth' => $data['apintFrom_M'],
				'selFromDay' => $data['apintFrom_D'],
				'selToYear' => $data['apintTo_Y'],
				'selToMonth' => $data['apintTo_M'],
				'selToDay' => $data['apintTo_D'],
				'chkSearchImportant' => $data['apblnSearchChkImportant'],
				'chkSearchFile' => $data['apblnSearchChkFile'],
				'chkSearchUnread' => $data['apblnSearchChkUnread'],
				'chkSearchUnanswer' => $data['apblnSearchChkUnanswer'],
				'chkSearchWait' => $data['apblnSearchChkWait'],
		];

		$refineDataArray = [];
		if($data['chkSearchAgain']){
			$refineDataArray = $data['ref'];
			$refineDataArray[] = $refineParam;
		}else{
			$refineDataArray = [$refineParam];
		}

		$this->request = $this->request->withParsedBody($data);
		// 引き継ぎパラメーターのセット
		$hikitugiData = [
				'hidMovePage' => $data['hidMovePage'],
				'hidDispNum' => $data['apintDispNum'],
				"hidSrcKeyWord" => $data["apstrKeyword"],
				"hidSrcKeyWordRdoAnd" => $data["apintKeywordRdoAnd"],
				"hidSrcChkJitoukou" => $data["apblnChkJitoukou"],
				"hidSrcChkShiiresaki" => $data["apblnChkShiiresaki"],
				"hidSrcChkFc" => $data["apblnChkFc"],
				"hidSrcChkGaishoku" => $data["apblnChkGaishoku"],
				"hidSrcChkMaker" => $data["apblnChkMaker"],
				"hidSrcChkTorihikisaki" => $data["apblnChkTorihikisaki"],
				"hidSrcKeyWordChkTitle" => $data["apblnKeywordChkTitle"],
				"hidSrcKeyWordChkNaiyou" => $data["apblnKeywordChkNaiyou"],
				"hidSrcKeyWordChkToukou" => $data["apblnKeywordChkToukou"],
				"hidSrcFromYear" => $data["apintFrom_Y"],
				"hidSrcFromMonth" => $data["apintFrom_M"],
				"hidSrcFromDay" => $data["apintFrom_D"],
				"hidSrcToYear" => $data["apintTo_Y"],
				"hidSrcToMonth" => $data["apintTo_M"],
				"hidSrcToDay" => $data["apintTo_D"],
				"hidSrcChkImportant" => $data["apblnSearchChkImportant"],
				"hidSrcChkFile" => $data["apblnSearchChkFile"],
				"hidSrcChkUnread" => $data["apblnSearchChkUnread"],
				"hidSrcChkUnanswer" => $data["apblnSearchChkUnanswer"],
				"hidSrcChkWait" => $data["apblnSearchChkWait"],
				'chkSearchAgain' => $data['chkSearchAgain'],
				'ref' => $data['ref'],
		];

		$kensakuData = [
				'dispNum' => $data['apintDispNum'],
				'hidMovePage' => $data['hidMovePage'],
				'hidBBSAllCd' => $data['hidBBSAllCd'] ?? false,
				'txtKeyword' => $data['apstrKeyword'],
				'keywordRdoAnd' => $data['apintKeywordRdoAnd'],
				'chkKeywordTitle' => $data['apblnKeywordChkTitle'],
				'chkKeywordNaiyou' => $data['apblnKeywordChkNaiyou'],
				'chkKeywordToukou' => $data['apblnKeywordChkToukou'],
				'selFromYear' => $data['apintFrom_Y'],
				'selFromMonth' => $data['apintFrom_M'],
				'selFromDay' => $data['apintFrom_D'],
				'selToYear' => $data['apintTo_Y'],
				'selToMonth' => $data['apintTo_M'],
				'selToDay' => $data['apintTo_D'],
				'chkSearchImportant' => $data['apblnSearchChkImportant'],
				'chkSearchFile' => $data['apblnSearchChkFile'],
				'chkSearchUnread' => $data['apblnSearchChkUnread'],
				'chkSearchUnanswer' => $data['apblnSearchChkUnanswer'],
				'chkSearchWait' => $data['apblnSearchChkWait'],
				'ref' => $data['ref'] ?? [],
				'chkSearchAgain' => $data['chkSearchAgain'],
				"chkJitoukou" => $data["apblnChkJitoukou"],
				"chkShiiresaki" => $data["apblnChkShiiresaki"],
				"chkFc" => $data["apblnChkFc"],
				"chkGaishoku" => $data["apblnChkGaishoku"],
				"chkMaker" => $data["apblnChkMaker"],
				"chkTorihikisaki" => $data["apblnChkTorihikisaki"],
		];
		$session = $this->request->session();
		//表示モードフラグ
		$apintDispMode = $data['hidDispMode'] ?? 1 ?: 1;

		//◆ 未回答・回答待ち件数を求める
		if ($this->getAspitSession()->logonUserType() <> UserType::ASPIT){
			//ASPIT管理者以外のみ実行
			$apintAmountUnanswer = 0;
			$apintAmountWait = 0;
			$dao = new BBSDao($this);
			list($apintAmountUnanswer, $apintAmountWait) = $dao->kensakuGetAnswerAmount($this->getAspitSession()->logonUserType());
		}

		//◆ 表示リストの検索
		$dao = new BBSDao($this);
		list($aparrKtData, $apintKjCntAll, $apstgrCsv) = $dao->commonGetListData($apintDispMode, $kensakuData);


		// サイドバー部分の一覧取得
		$bbsMenu = self::generateBbsMenuItem(new TopDao($this));

		// 掲載日の年の範囲
		$minYear = date_create(date('Y'))->modify('-2 year')->format('Y');
		$maxYear = date_create(date('Y'))->modify('+1 year')->format('Y');
		$this->addJsNumberParameter('MIN_YEAR', $minYear);
		$this->addJsNumberParameter('MAX_YEAR', $maxYear);

		$this->set(
				compact(
						'bbsMenu',
						'apintAmountUnanswer',
						'apintAmountWait',
						'aparrKtData',
						'apintKjCntAll',
						'hikitugiData',
						'apstgrCsv',
						'refineDataArray',
						'minYear',
						'maxYear'
						)
				);
	}

	/**
	 * 投稿画面
	 *
	 * URL:/ASPIT_BASE/bbs/toukou で呼ばれる
	 */
	public function touroku() {
		$this->logger->debug('社外掲示板投稿画面');
		$this->logger->debug('BbsController->meisai：投稿画面表示');

		$this->initializeForPortalIndex('社外掲示板');

		if(!in_array($this->getAspitSession()->logonUserType(), [UserType::HONBU, UserType::TENPO, UserType::SHIIRE, UserType::MAKER])){
			$portalUrl = AspitPath::getPortalUrl($this->Cookie->read($this->AspitAuth::COOKIE_LOGON_PAGE_TYPE));
			throw new UnauthorizedAccessException($portalUrl);
		}

		$data = $this->request->getData() + [
				'hidSysDate' => '',
				'hidSessionID' => '',
				'hidDispMode' => 1,
		];
		// $session = $this->request->session();
		// $comType = $session->read("ComType");
		$comType = $this->getAspitSession()->logonUserType();
		$comCd = $this->getAspitSession()->logonComCode();

		//ワーク操作用に作成日時を取得
		If ($data["hidSysDate"] == "") {
			$data["hidSysDate"] = date("Y/m/d H:i:s");
		}

		$apstrtSessionId	 = $data["hidSessionID"];	//SessionIDを取得

		//◆ 引継値を取得 ◆
		//表示切替フラグ
		if ($data["hidDispMode"] <> "") {
			$data['apintDispMode'] = intval($data["hidDispMode"]);
		}

		//ログイン種別
		//$apintLoginType = intval($comType); 使ってないぽい

		$dao = new BbsDao($this);
		//◆ 表示初期値を取得 ◆
		$toukouData = $dao->tourokuInitData($data);
		$hikitugiData = [
				'hidDispNum' => $data['apintDispNum'] ?? 10,
				'hidMovePage' => $data['hidMovePage'] ?? 1,
				"hidSrcKeyWord" => $data["hidSrcKeyWord"] ?? '',
				"hidSrcKeyWordRdoAnd" => $data["hidSrcKeyWordRdoAnd"] ?? 0,
				"hidSrcChkJitoukou" => $data["hidSrcChkJitoukou"] ?? 0,
				"hidSrcChkShiiresaki" => $data["hidSrcChkShiiresaki"] ?? 0,
				"hidSrcChkFc" => $data["hidSrcChkFc"] ?? 0,
				"hidSrcChkGaishoku" => $data["hidSrcChkGaishoku"] ?? 0,
				"hidSrcChkMaker" => $data["hidSrcChkMaker"] ?? 0,
				"hidSrcChkTorihikisaki" => $data["hidSrcChkTorihikisaki"] ?? 0,
				"hidSrcKeyWordChkTitle" => $data["hidSrcKeyWordChkTitle"] ?? 0,
				"hidSrcKeyWordChkNaiyou" => $data["hidSrcKeyWordChkNaiyou"] ?? '',
				"hidSrcKeyWordChkToukou" => $data["hidSrcKeyWordChkToukou"] ?? '',
				"hidSrcFromYear" => $data["hidSrcFromYear"] ??'',
				"hidSrcFromMonth" => $data["hidSrcFromMonth"] ??'',
				"hidSrcFromDay" => $data["hidSrcFromDay"] ??'',
				"hidSrcToYear" => $data["hidSrcToYear"] ??'',
				"hidSrcToMonth" => $data["hidSrcToMonth"] ??'',
				"hidSrcToDay" => $data["hidSrcToDay"] ??'',
				"hidSrcChkImportant" => $data["hidSrcChkImportant"] ??'',
				"hidSrcChkFile" => $data["hidSrcChkFile"] ??'',
				"hidSrcChkUnread" => $data["hidSrcChkUnread"] ??'',
				"hidSrcChkUnanswer" => $data["hidSrcChkUnanswer"] ??'',
				"hidSrcChkWait" => $data["hidSrcChkWait"] ??'',
				'chkSearchAgain' => $data['chkSearchAgain'] ??'',
				'ref' => $data['ref'] ?? [],
		        'hidToukouDay' => $data['hidToukouDay'] ?? null, //20190315追加
		];
		$data = [
				'selCategory' => $toukouData['apintCategory'] ?? null,
				'selBbs' => $toukouData['apintBbs'] ?? null,
				'txtTitle' => $toukouData['apstrTitle'],
				'chkMustRes' => $toukouData['apblnMustRes'],
				'chkImportant' => $toukouData['apblnImportant'],
				'txtNaiyou' => $toukouData['apstrNaiyou'],
				'txtEMail' => $toukouData['apstrEMail'],
				'selFrom_Y' => $toukouData['apintFromYear'],
				'selFrom_M' => $toukouData['apintFromMonth'],
				'selFrom_D' => $toukouData['apintFromDay'],
				'selTo_Y' => $toukouData['apintToYear'],
				'selTo_M' => $toukouData['apintToMonth'],
				'selTo_D' => $toukouData['apintToDay'],
				'selLimit_Y' => $toukouData['apintLimitYear'],
				'selLimit_M' => $toukouData['apintLimitMonth'],
				'selLimit_D' => $toukouData['apintLimitDay'],
				'rdoToukouSbt' => $toukouData['apintToukouSbt'],
				'rdoAccessOk' => $toukouData['apblnAccessOk'],
				'selToukouPtn' => $toukouData['apintToukouPtn'],
				'selToukouLst' => $toukouData['selToukouLst'],
				'chkUseKigyo' => $toukouData['apblnChkKigyo'],
				'chkUseShiire' => $toukouData['apblnChkShiire'],
				'chkUseMaker' => $toukouData['apblnChkMaker'],
				'selKigyo' => $toukouData['apstrSelKigyo'],
				'selShiire' => $toukouData['apstrSelShiire'],
				'selMaker' => $toukouData['apstrSelMaker'],
				'hidToukouSha' => $toukouData['apstrToukouSha'],
				'hidToukouCd' => $toukouData['apstrToukouCd'],
		        'hidToukouDay' => $toukouData['apstrToukouDay'] ?? null, //20190315追加
		] + $data;
		$this->request = $this->request->withParsedBody($data);

		$wkFile = $toukouData['wkFile'];

		// 投稿先パターン
		// $pattern = Hash::combine($dao->commonPatternList(), '{n}.cd', '{n}.name');
		$patternDeleteFlag = true;
		$patternList = $dao->commonPatternList();
		foreach($patternList as $pattern) {
			$temp = array(
						'value' => $pattern['cd'],
						'text' => $pattern['name'],
						'data-mode' => $pattern['method']);
			$patterns[] = $temp;
			if ($toukouData['apintToukouPtn'] == $pattern['cd']){
				$patternDeleteFlag = false;
			}
		}
		// 削除時は、パターン選択無し
		if ($patternDeleteFlag) {
			$toukouData['apintToukouPtn'] = '0';
		}
		// 投稿先リスト
		$selToukouLstKigyou = [];
		$selToukouLstShiire = [];
		$selToukouLstMaker = [];

		if ($toukouData['apintToukouPtn'] == '0') {
			$tourokuKigyouList = explode(',',$data['selKigyo']);
			$tourokuShiireList = explode(',', $data['selShiire']);
			$tourokuMakerList = explode(',', $data['selMaker']);
			foreach($toukouData['selToukouLst'] as $key => $value) {
				if ($key == 3) {
					// 企業
					foreach($value as $toukousaki) {
						$selected = in_array($toukousaki['ｺｰﾄﾞ'], $tourokuKigyouList);
						$selToukouLstKigyou[] = array(
							'text' => $toukousaki['名称'],
							'value' => $toukousaki['ｺｰﾄﾞ'],
							'selected' => $selected);
					}
					if (count($selToukouLstKigyou) == 1) {
						$selToukouLstKigyou = [];
					}
				} else if ($key == 2) {
					// 仕入先
					foreach($value as $toukousaki) {
						$selected = in_array($toukousaki['ｺｰﾄﾞ'], $tourokuShiireList);
						$selToukouLstShiire[] = array(
							'text' => $toukousaki['名称'],
							'value' => $toukousaki['ｺｰﾄﾞ'],
							'selected' => $selected);
					}
					if (count($selToukouLstShiire) == 1) {
						$selToukouLstShiire = [];
					}
				} else if ($key == 6) {
					// メーカー
					foreach($value as $toukousaki) {
						$selected = in_array($toukousaki['ｺｰﾄﾞ'], $tourokuMakerList);
						$selToukouLstMaker[] = array(
							'text' => $toukousaki['名称'],
							'value' => $toukousaki['ｺｰﾄﾞ'],
							'selected' => $selected);
					}
					if (count($selToukouLstMaker) == 1) {
						$selToukouLstMaker = [];
					}
				}
			}
		} else {
			// 投稿先パターンごとのリスト
			$data['patternCd'] = $toukouData['apintToukouPtn'];
			if($comType == UserType::HONBU) {	// 企業本部
				$data['hidSelectMode'] = 0;
				$data['chkFCKigyou'] = '1';
				$data['chkShiire'] = '1';
				$data['chkTorihiki'] = '0';
			} else if($comType == UserType::TENPO) {	// 企業店舗
				$data['hidSelectMode'] = 1;
				$data['chkTorihiki'] = '0';
			} else if($comType == UserType::SHIIRE) {	// 仕入先
				$data['hidSelectMode'] = 2;
				$data['chkKigyou'] = '1';
				$data['chkMaker'] = '1';
			} else if($comType == UserType::MAKER) {	// メーカー
				$data['hidSelectMode'] = 3;
			}
			$data += [
				'txtKigyouMeisho' => "",
				'txtTenpoMeisho' => "",
				'txtShiireMeisho' => "",
				'txtEigyoushoMeisho' => "",
				'txtMakerMeisho' => ""
			];
			$patternData = $dao->kensakuSelectPattern($data);	// 投稿先パターンの投稿先リスト
			$shiireArray = [];
			$kigyouArray = [];
			$makerArray = [];
			foreach($patternData as $val){
				if ($val['投稿先企業区分'] == '3') {
					$kigyouArray[] = $val['投稿先企業CD'].'-'.$val['投稿先店舗CD'];
				} elseif ($val['投稿先企業区分'] == '2') {
					$shiireArray[] = $val['投稿先企業CD'].'-'.$val['投稿先店舗CD'];
				} elseif ($val['投稿先企業区分'] == '6') {
					$makerArray[] = $val['投稿先企業CD'];
				}
			}
			$toukousakis = $dao->kensakuToukousaki($data);
			// 全ての追加
			$selToukouLstShiire[] = array('text' => '全て', 'value' => "99999999999999", 'selected' => false);
			$selToukouLstKigyou[] = array('text' => '全て', 'value' => "99999999999999", 'selected' => false);
			$selToukouLstMaker[] = array('text' => '全て', 'value' => "99999999999999", 'selected' => false);
			foreach($toukousakis as $toukousaki) {
				// 投稿先パターンデータの選択チェック
				$kubun = $toukousaki['企業区分'];
				$kigyoCd = $toukousaki['CD'];
				$tempoCd = $toukousaki['店舗CD'];
				if ($kubun == '3') {
					$selected = (array_search($kigyoCd.'-'.$tempoCd, $kigyouArray) !== false);
					if ($toukousaki['CD'] == $comCd) {
						$selToukouLstKigyou[] = array(
							'text' => $toukousaki['店舗名称'],
							'value' => sprintf('%09d', $toukousaki['CD']).sprintf('%05d', $toukousaki['店舗CD']),
							'selected' => $selected);
					} else {
						$selToukouLstKigyou[] = array(
							'text' => $toukousaki['店舗名称']."(".$toukousaki['名称'].")",
							'value' => sprintf('%09d', $toukousaki['CD']).sprintf('%05d', $toukousaki['店舗CD']),
							'selected' => $selected);
					}
				} elseif ($kubun == '2') {
					$selected = (array_search($kigyoCd.'-'.$tempoCd, $shiireArray) !== false);
					if ($toukousaki['店舗CD'] == 0) {
						$selToukouLstShiire[] = array(
							'text' => $toukousaki['名称'],
							'value' => sprintf('%09d', $toukousaki['CD']).sprintf('%05d', $toukousaki['店舗CD']),
							'selected' => $selected);
					} else {
						$selToukouLstShiire[] = array(
							'text' => $toukousaki['名称']."(".$toukousaki['店舗名称'].")",
							'value' => sprintf('%09d', $toukousaki['CD']).sprintf('%05d', $toukousaki['店舗CD']),
							'selected' => $selected);
					}
				} elseif ($kubun == '6') {
					$selected = (array_search($kigyoCd, $makerArray) !== false);
					$selToukouLstMaker[] = array(
						'text' => $toukousaki['名称'],
						'value' => sprintf('%09d', $toukousaki['CD']).'00000',
						'selected' => $selected);
				}
			}
		}

		// サイドバー部分の一覧取得
		$bbsMenu = self::generateBbsMenuItem(new TopDao($this));

		// 掲載期間、回答期限の年の範囲
		$minYear = date_create(date('Y'))->modify('-2 year')->format('Y');
		$maxYear = date_create(date('Y'))->modify('+1 year')->format('Y');
		$this->addJsNumberParameter('MIN_YEAR', $minYear);
		$this->addJsNumberParameter('MAX_YEAR', $maxYear);

		$this->set(compact('hikitugiData', 'patterns', 'wkFile', 'comType', 'selToukouLstKigyou', 'selToukouLstShiire', 'selToukouLstMaker', 'bbsMenu', 'minYear', 'maxYear'));
	}

	/**
	 * (掲示板登録/訂正画面)投稿先パターンリストの再作成
	 */
	public function reloadSelToukouPtn($patternCd = '00000000') {
		$this->viewBuilder()->enableAutoLayout(false);
		$dao = new BbsDao($this);
		$patternList = $dao->commonPatternList();
		foreach($patternList as $pattern) {
			$selected = ($pattern['cd'] == $patternCd);
			$patterns[] = array(
				'value' => $pattern['cd'],
				'text' => $pattern['name'],
				'data-mode' => $pattern['method'],
				'selected' => $selected);
		}
		$this->set(['patterns' => $patterns]);
		$this->render('/Element/portal/Bbs/toukousaki_pattern_selectBox');
	}

	/**
	 * (掲示板登録/訂正画面)投稿先リストの再作成
	 */
	public function reloadSelTargets($patternCd = '00000000') {
		$this->viewBuilder()->enableAutoLayout(false);
		$comType = $this->getAspitSession()->logonUserType();
		$comCd = $this->getAspitSession()->logonComCode();
		$data['patternCd'] = $patternCd;
		$dao = new BbsDao($this);

		$selToukouLstKigyou = [];
		$selToukouLstShiire = [];
		$selToukouLstMaker = [];
		if ($data['patternCd'] == '00000000') {
			// 投稿先パターン選択無しパターン(店舗一覧、初期表示と同じ)
			$toukousakis = $dao->tourokuToukousakiList($data);
			foreach($toukousakis as $key => $value) {
				if ($key == 3) {
					// 企業
					foreach($value as $toukousaki) {
						$selToukouLstKigyou[] = array(
							'text' => $toukousaki['名称'],
							'value' => $toukousaki['ｺｰﾄﾞ'],
							'selected' => ($toukousaki['ｺｰﾄﾞ'] == '99999999999999'));
					}
				} else if ($key == 2) {
					// 仕入先
					foreach($value as $toukousaki) {
						$selToukouLstShiire[] = array(
							'text' => $toukousaki['名称'],
							'value' => $toukousaki['ｺｰﾄﾞ'],
							'selected' => ($toukousaki['ｺｰﾄﾞ'] == '99999999999999'));
					}
				} else if ($key == 6) {
					// メーカー
					foreach($value as $toukousaki) {
						$selToukouLstMaker[] = array(
							'text' => $toukousaki['名称'],
							'value' => $toukousaki['ｺｰﾄﾞ'],
							'selected' => ($toukousaki['ｺｰﾄﾞ'] == '99999999999999'));
					}
				}
			}
		} else {
			// 投稿先パターンごとのリスト
			if($comType == UserType::HONBU) {	// 企業本部
				$data['hidSelectMode'] = 0;
				$data['chkFCKigyou'] = '1';
				$data['chkShiire'] = '1';
				$data['chkTorihiki'] = '0';
			} else if($comType == UserType::TENPO) {	// 企業店舗
				$data['hidSelectMode'] = 1;
				$data['chkTorihiki'] = '0';
			} else if($comType == UserType::SHIIRE) {	// 仕入先
				$data['hidSelectMode'] = 2;
				$data['chkKigyou'] = '1';
				$data['chkMaker'] = '1';
			} else if($comType == UserType::MAKER) {	// メーカー
				$data['hidSelectMode'] = 3;
			}
			$data += [
				'txtKigyouMeisho' => "",
				'txtTenpoMeisho' => "",
				'txtShiireMeisho' => "",
				'txtEigyoushoMeisho' => "",
				'txtMakerMeisho' => ""
			];
			$patternData = $dao->kensakuSelectPattern($data);	// 投稿先パターンの投稿先リスト
			$shiireArray = [];
			$kigyouArray = [];
			$makerArray = [];
			foreach($patternData as $val){
				if ($val['投稿先企業区分'] == '3') {
					$kigyouArray[] = $val['投稿先企業CD'].'-'.$val['投稿先店舗CD'];
				} elseif ($val['投稿先企業区分'] == '2') {
					$shiireArray[] = $val['投稿先企業CD'].'-'.$val['投稿先店舗CD'];
				} elseif ($val['投稿先企業区分'] == '6') {
					$makerArray[] = $val['投稿先企業CD'];
				}
			}
			$toukousakis = $dao->kensakuToukousaki($data);
			// 全ての追加
			$selToukouLstShiire[] = array('text' => '全て', 'value' => "99999999999999", 'selected' => false);
			$selToukouLstKigyou[] = array('text' => '全て', 'value' => "99999999999999", 'selected' => false);
			$selToukouLstMaker[] = array('text' => '全て', 'value' => "99999999999999", 'selected' => false);
			foreach($toukousakis as $toukousaki) {
				// 投稿先パターンデータの選択チェック
				$kubun = $toukousaki['企業区分'];
				$kigyoCd = $toukousaki['CD'];
				$tempoCd = $toukousaki['店舗CD'];
				// // 店舗CDが一致するリストを抽出
				// $tempoArray = array_filter($patternData, function($row) use ($tempoCd) {
				// 	return $row['投稿先店舗CD'] == $tempoCd;
				// });
				// // (企業/仕入先/メーカー)CDの検索
				// $selected = (array_search($kigyoCd, array_column($tempoArray, '投稿先企業CD')) !== false);
				// セレクトボックスのデータ作成
				if ($kubun == '3') {
					$selected = (array_search($kigyoCd.'-'.$tempoCd, $kigyouArray) !== false);
					if ($toukousaki['CD'] == $comCd) {
						$selToukouLstKigyou[] = array(
							'text' => $toukousaki['店舗名称'],
							'value' => sprintf('%09d', $toukousaki['CD']).sprintf('%05d', $toukousaki['店舗CD']),
							'selected' => $selected);
					} else {
						$selToukouLstKigyou[] = array(
							'text' => $toukousaki['店舗名称']."(".$toukousaki['名称'].")",
							'value' => sprintf('%09d', $toukousaki['CD']).sprintf('%05d', $toukousaki['店舗CD']),
							'selected' => $selected);
					}
				} elseif ($kubun == '2') {
					$selected = (array_search($kigyoCd.'-'.$tempoCd, $shiireArray) !== false);
					if ($toukousaki['店舗CD'] == 0) {
						$selToukouLstShiire[] = array(
							'text' => $toukousaki['名称'],
							'value' => sprintf('%09d', $toukousaki['CD']).sprintf('%05d', $toukousaki['店舗CD']),
							'selected' => $selected);
					} else {
						$selToukouLstShiire[] = array(
							'text' => $toukousaki['名称']."(".$toukousaki['店舗名称'].")",
							'value' => sprintf('%09d', $toukousaki['CD']).sprintf('%05d', $toukousaki['店舗CD']),
							'selected' => $selected);
					}
				} elseif ($kubun == '6') {
					$selected = (array_search($kigyoCd, $makerArray) !== false);
					$selToukouLstMaker[] = array(
						'text' => $toukousaki['名称'],
						'value' => sprintf('%09d', $toukousaki['CD']).'00000',
						'selected' => $selected);
				}
			}
		}
		$this->set(compact('selToukouLstKigyou','selToukouLstShiire','selToukouLstMaker','comType'));
		$this->set(['toukouChkHidden' => false]);
		$this->render('/Element/portal/Bbs/toukousaki_selectBox');
	}

	/**
	 * (掲示板登録/訂正画面)投稿先リストの再作成(店舗一覧選択有り)
	 */
	public function reloadSelTargetsWithSelect() {
		$this->viewBuilder()->enableAutoLayout(false);
		$comType = $this->getAspitSession()->logonUserType();
		$brcCode = $this->getAspitSession()->logonBrcCode();
		$data = $this->request->getData();
		// JSONのdecode
		$toukousakiData = json_decode($data['hidToukouList'], true);
		$tempoList = $toukousakiData['tempos'];
		$tourokuKigyouList = [];
		$tourokuShiireList = [];
		$tourokuMakerList = [];
		foreach($tempoList as $tempo) {
			// 店舗データ
			if ($tempo['kbn'] == '3') {
				$tourokuKigyouList[] = sprintf("%09d", $tempo['cd']).sprintf("%05d", $tempo['tcd']);
			} else if ($tempo['kbn'] == '2') {
				$tourokuShiireList[] = sprintf("%09d", $tempo['cd']).sprintf("%05d", $tempo['tcd']);
			} else if ($tempo['kbn'] == '6') {
				$tourokuMakerList[] = sprintf("%09d", $tempo['cd']).sprintf("%05d", $tempo['tcd']);
			}
		}
		if ($comType == UserType::SHIIRE && $brcCode == "0"){
			foreach($toukousakiData['cds'] as $cd) {
				// 店舗データ
				if (mb_substr($cd['cd'],0 ,1) == '3') {
					$tourokuKigyouList[] = sprintf("%09d", mb_substr($cd['cd'],2)).'99999';
				}
			}
		} else if ($comType == UserType::HONBU || $comType == UserType::MAKER) {
			foreach($toukousakiData['cds'] as $cd) {
				// 店舗データ
				if (mb_substr($cd['cd'],0 ,1) == '2') {
					$tourokuShiireList[] = sprintf("%09d", mb_substr($cd['cd'],2)).'99999';
				}
			}
		}

		$dao = new BbsDao($this);
		// 投稿先パターン選択無しパターン(店舗一覧、初期表示と同じ)
		$data['patternCd'] = '00000000';
		$toukousakis = $dao->tourokuToukousakiList($data);
		$selToukouLstKigyou = [];
		$selToukouLstShiire = [];
		$selToukouLstMaker = [];
		foreach($toukousakis as $key => $value) {
			// セレクトボックスのデータ作成
			if ($key == 3) {
				// 企業
				foreach($value as $toukousaki) {
					$selected = in_array($toukousaki['ｺｰﾄﾞ'], $tourokuKigyouList);
					$isAll = in_array(mb_substr($toukousaki['ｺｰﾄﾞ'],0,9).'99999', $tourokuKigyouList);
					$selected &= $isAll ? mb_substr($toukousaki['ｺｰﾄﾞ'],0,9).'99999' == $toukousaki['ｺｰﾄﾞ'] : $selected;
					$selToukouLstKigyou[] = array(
						'text' => $toukousaki['名称'],
						'value' => $toukousaki['ｺｰﾄﾞ'],
						'selected' => $selected);
				}
			} else if ($key == 2) {
				// 仕入先
				foreach($value as $toukousaki) {
					$selected = in_array($toukousaki['ｺｰﾄﾞ'], $tourokuShiireList);
					$isAll = in_array(mb_substr($toukousaki['ｺｰﾄﾞ'],0,9).'99999', $tourokuShiireList);
					$selected &= $isAll ? mb_substr($toukousaki['ｺｰﾄﾞ'],0,9).'99999' == $toukousaki['ｺｰﾄﾞ'] : $selected;
					$selToukouLstShiire[] = array(
						'text' => $toukousaki['名称'],
						'value' => $toukousaki['ｺｰﾄﾞ'],
						'selected' => $selected);
				}
			} else if ($key == 6) {
				// メーカー
				foreach($value as $toukousaki) {
					$selected = in_array($toukousaki['ｺｰﾄﾞ'], $tourokuMakerList);
					// メーカーは、全て(99999)が存在しない
					// $isAll = in_array(mb_substr($toukousaki['ｺｰﾄﾞ'],0,9).'99999', $tourokuMakerList);
					// $selected &= $isAll ? mb_substr($toukousaki['ｺｰﾄﾞ'],0,9).'99999' == $toukousaki['ｺｰﾄﾞ'] : $selected;
					$selToukouLstMaker[] = array(
						'text' => $toukousaki['名称'],
						'value' => $toukousaki['ｺｰﾄﾞ'],
						'selected' => $selected);
				}
			}

		}
		$this->set(compact('selToukouLstKigyou','selToukouLstShiire','selToukouLstMaker','comType'));
		$this->set(['toukouChkHidden' => false]);
		$this->render('/Element/portal/Bbs/toukousaki_selectBox');
	}

	/**
	 * 確認画面
	 *
	 * URL:/ASPIT_BASE/bbs/kakunin で呼ばれる
	 */
	public function kakunin() {
		$this->logger->debug('社外掲示板確認画面');
		$this->logger->debug('BbsController->meisai：確認画面表示');

		$this->initializeForPortalIndex('社外掲示板');

		if(!in_array($this->getAspitSession()->logonUserType(), [UserType::HONBU, UserType::TENPO, UserType::SHIIRE, UserType::MAKER])){
			$portalUrl = AspitPath::getPortalUrl($this->Cookie->read($this->AspitAuth::COOKIE_LOGON_PAGE_TYPE));
			throw new UnauthorizedAccessException($portalUrl);
		}
		$comType = $this->getAspitSession()->logonUserType();
		$data = $this->request->getData();
		$dao = new BBSDao($this);
		$isUpdate = $this->request->getData('hidToukouCd', false);

		$hikitugiData = [
				//'hidDispNum' => $data['apintDispNum'],
				//'hidMovePage' => $data['hidMovePage'],
				"hidSrcKeyWord" => $data["hidSrcKeyWord"],
				"hidSrcKeyWordRdoAnd" => $data["hidSrcKeyWordRdoAnd"],
				"hidSrcChkJitoukou" => $data["hidSrcChkJitoukou"],
				"hidSrcChkShiiresaki" => $data["hidSrcChkShiiresaki"],
				"hidSrcChkFc" => $data["hidSrcChkFc"],
				"hidSrcChkGaishoku" => $data["hidSrcChkGaishoku"],
				"hidSrcChkMaker" => $data["hidSrcChkMaker"],
				"hidSrcChkTorihikisaki" => $data["hidSrcChkTorihikisaki"],
				"hidSrcKeyWordChkTitle" => $data["hidSrcKeyWordChkTitle"],
				"hidSrcKeyWordChkNaiyou" => $data["hidSrcKeyWordChkNaiyou"],
				"hidSrcKeyWordChkToukou" => $data["hidSrcKeyWordChkToukou"],
				"hidSrcFromYear" => $data["hidSrcFromYear"],
				"hidSrcFromMonth" => $data["hidSrcFromMonth"],
				"hidSrcFromDay" => $data["hidSrcFromDay"],
				"hidSrcToYear" => $data["hidSrcToYear"],
				"hidSrcToMonth" => $data["hidSrcToMonth"],
				"hidSrcToDay" => $data["hidSrcToDay"],
				"hidSrcChkImportant" => $data["hidSrcChkImportant"],
				"hidSrcChkFile" => $data["hidSrcChkFile"],
				"hidSrcChkUnread" => $data["hidSrcChkUnread"],
				"hidSrcChkUnanswer" => $data["hidSrcChkUnanswer"],
				"hidSrcChkWait" => $data["hidSrcChkWait"],
				'chkSearchAgain' => $data['chkSearchAgain'],
				'ref' => $data['ref'],
		        'hidToukouDay' => $data['hidToukouDay'] ?? null//20190315追加
		];

		// サイドバー部分の一覧取得
		$bbsMenu = self::generateBbsMenuItem(new TopDao($this));

		if($this->request->getData('hidSubmit', false)){
				
			if(!$isUpdate){
				$data['hidToukouCd'] = $dao->kakuninGetToukouNo();
			}

			list($isHukkatu, $toukouCd) = $this->transaction(function () use ($dao, $isUpdate, $data){
				return $dao->kakuninTouroku($data, (bool)$isUpdate);
			});
			$this->commonSendToukouMail($toukouCd, $isUpdate);
			$this->set(compact('isHukkatu', 'isUpdate', 'hikitugiData', 'bbsMenu'));
			$this->viewBuilder()->setTemplate('kanryo');
			return;
		} else {

			$toukouData = array();
			$toukouData['selToukouLst'] = $dao->tourokuToukousakiList($data);
			// 投稿先リスト
			$selToukouLstKigyou = [];
			$selToukouLstShiire = [];
			$selToukouLstMaker = [];
			foreach($toukouData['selToukouLst'] as $key => $value) {
				if ($key == 3) {
					// 企業
					if (isset($data['selTargetKigyo'])) {
						foreach($value as $toukousaki) {
							// $data['selTargetKigyo'] 選んだ投稿先企業
							if(in_array($toukousaki['ｺｰﾄﾞ'], $data['selTargetKigyo'])){
								$tmpCode = $toukousaki['ｺｰﾄﾞ'];
								if ($tmpCode == '99999999999999'){
									// tmpCode = '';
									// 全ては、全てのみ
									$selToukouLstKigyou[] = array(
										'text' => $toukousaki['名称'],
										'value' => $toukousaki['ｺｰﾄﾞ'],
										'selected' => false
									);
									break;
								} else if (intval(substr($tmpCode, 9, 5)) == 0) {
									$tmpCode = intval(substr($tmpCode, 1, 8)) . ':';
								} else if (intval(substr($tmpCode, 9, 5)) == 99999) {
									$tmpCode = intval(substr($tmpCode, 1, 8)) . ':';
								} else {
									$tmpCode = intval(substr($tmpCode, 1, 8)) . ':' . intval(substr($tmpCode, 10, 4)) . ':';
								}
								$selToukouLstKigyou[] = array(
										'text' => $tmpCode . $toukousaki['名称'],
										'value' => $toukousaki['ｺｰﾄﾞ'],
										'selected' => false
								);
							}
						}
					}
				} else if ($key == 2) {
					// 仕入先
					if (isset($data['selTargetShiire'])) {
						foreach($value as $toukousaki) {
							// $data['selTargetShiire'] 選んだ投稿先仕入先
							if(in_array($toukousaki['ｺｰﾄﾞ'], $data['selTargetShiire'])){
								$tmpCode = $toukousaki['ｺｰﾄﾞ'];
								if ($tmpCode == '99999999999999'){
									// $tmpCode = '';
									// 全ては、全てのみ
									$selToukouLstShiire[] = array(
										'text' => $toukousaki['名称'],
										'value' => $toukousaki['ｺｰﾄﾞ'],
										'selected' => false
									);
									break;
								} else if (intval(substr($tmpCode, 9, 5)) == 0) {
									$tmpCode = intval(substr($tmpCode, 1, 8)) . ':';
								} else if (intval(substr($tmpCode, 9, 5)) == 99999) {
									$tmpCode = intval(substr($tmpCode, 1, 8)) . ':';
								} else {
									$tmpCode = intval(substr($tmpCode, 1, 8)) . ':' . intval(substr($tmpCode, 10, 4)) . ':';
								}
								$selToukouLstShiire[] = array(
										'text' => $tmpCode . $toukousaki['名称'],
										'value' => $toukousaki['ｺｰﾄﾞ'],
										'selected' => false
								);
							}
						}
					}
				} else if ($key == 6) {
					// メーカー
					if (isset($data['selTargetMaker'])) {
						foreach($value as $toukousaki) {
							// $data['selTargetShiire'] 選んだ投稿先メーカー
							if(in_array($toukousaki['ｺｰﾄﾞ'], $data['selTargetMaker'])){
								$tmpCode = $toukousaki['ｺｰﾄﾞ'];
								if ($tmpCode == '99999999999999'){
									$tmpCode = '';
									// 全ては、全てのみ
									$selToukouLstMaker[] = array(
										'text' => $toukousaki['名称'],
										'value' => $toukousaki['ｺｰﾄﾞ'],
										'selected' => false
									);
									break;
								} else {
									$tmpCode = intval(substr($tmpCode, 1, 8)) . ':';
								}
								$selToukouLstMaker[] = array(
										'text' => $tmpCode . $toukousaki['名称'],
										'value' => $toukousaki['ｺｰﾄﾞ'],
										'selected' => false
								);
							}
						}
					}
				}
			}
		}

		// 送信用パラメーターの設定
		$submitParam = [
				'hidDispMode' => "3",
				'hidSubmit' => "1",
				'hidToukouSha' => $data['hidToukouSha'],
				'hidToukouCd' => $data['hidToukouCd'],
				'hidSysDate' => $data['hidSysDate'],
				'hidTitle' => $data['txtTitle'],
				'hidMustRes' => $data['chkMustRes'],
				'hidImportant' => $data['chkImportant'],
				'hidNaiyou' => $data['txtNaiyou'],
				'hidFromYear' => $data['selFrom_Y'],
				'hidFromMonth' => $data['selFrom_M'],
				'hidFromDay' => $data['selFrom_D'],
				'hidToYear' => $data['selTo_Y'],
				'hidToMonth' => $data['selTo_M'],
				'hidToDay' => $data['selTo_D'],
				'hidLimitYear' => $data['selLimit_Y'],
				'hidLimitMonth' => $data['selLimit_M'],
				'hidLimitDay' => $data['selLimit_D'],
				'hidAccessOk' => $data['rdoAccessOk'],
				'hidEMail' => $data['txtEMail'],
				'hidToukouSbt' => $data['hidToukouSbt'] ?? '0',
				'hidToukouPtn' => $data['selToukouPtn'] ?? '',
				'hidToukouList' => $data['selToukouList'],
				'hidSelKigyo' => $data['selKigyo'],
				'hidUseKigyo' => $data['chkUseKigyo'],
				'hidSelShiire' => $data['selShiire'],
				'hidUseShiire' => $data['chkUseShiire'],
				'hidSelMaker' => $data['selMaker'],
				'hidUseMaker' => $data['chkUseMaker'],
				'hidExistFile' => $apblnExistFile ?? false,
				'hidSessionID' => $data['hidSessionID'],
		];

		$pattern = Hash::combine($dao->commonPatternList(), '{n}.cd', '{n}.name');

		if ($submitParam['hidToukouPtn'] == '00000000') {
			$data['sbt'] = '個別';
			$submitParam['hidToukouSbt'] = 1;
		} else {
			$data['sbt'] = $pattern[$submitParam['hidToukouPtn']];
			$submitParam['hidToukouSbt'] = 2;
		}

		$file = $dao->commonGetFileName($data['hidSysDate']);

		$this->set(
			compact(
				'submitParam',
				'data',
				'hikitugiData',
				'hidSysDate',
				'bbsMenu',
				'file',
				'comType',
				'selToukouLstKigyou',
				'selToukouLstShiire',
				'selToukouLstMaker'
			)
		);
	}

	/**
	 * 投稿内容メール送信処理
	 */
	private function commonSendToukouMail($toukouCd,$apblnUpdFlg) {
		$comType = $this->getAspitSession()->logonUserType();
		//////// ①掲示板使用の場合 And (店舗ﾛｸﾞｲﾝ時 Or 本部ﾛｸﾞｲﾝ ) 処理実行 //////
		if(in_array($comType,[UserType::TENPO, UserType::HONBU, UserType::SHIIRE])) {

			If ($comType == UserType::SHIIRE) {
				$xUserType = UserType::SHIIRE;
				$xKigyoColumn = "企業";
				$xTenpoColumn = "営業所";
				$fromKigyoColumn = "仕入先";
				$fromTenpoColumn = "営業所略称";
			} else {
				$xUserType = UserType::HONBU;
				$xKigyoColumn = "仕入先";
				$xTenpoColumn = "営業所";
				$fromKigyoColumn = "企業";
				$fromTenpoColumn = "店舗名称";
			}

			//////// ②今回投稿先分のデータを取得 //////
			$dao = new BbsDao($this);

			//SQL実行
			$xData = $dao->commonCreateSQLToukousakiData($xUserType, $toukouCd);
			if(!$xData) return;
			//////// ③メール送信文を作成 //////
			//新規・修正チェック
			If (!$apblnUpdFlg) {
				$xToukouTxt = "新規投稿";
			} else {
				$xToukouTxt = "修正投稿";
			}
			//回答期限
			$xMstAnsDate = "";
			$xWorkDate = $xData[0]['回答期限日'];
			If ($xWorkDate <> "") {
				$xMstAnsDate .= substr($xWorkDate, 0, 4) . "年";
				$xMstAnsDate .= substr($xWorkDate, 5, 2) . "月";
				$xMstAnsDate .= substr($xWorkDate, -2) . "日";
			}
			//掲載期間
			$xKikan = "";
			$xWorkDate = $xData[0]['掲載期間開始日'];
			$xKikan .= substr($xWorkDate, 0, 4) . "年";
			$xKikan .= substr($xWorkDate, 5, 2) . "月";
			$xKikan .= substr($xWorkDate, -2) . "日";
			$xKikan .= "～";

			$xWorkDate = $xData[0]['掲載期間終了日'];
			$xKikan .= substr($xWorkDate, 0, 4) . "年";
			$xKikan .= substr($xWorkDate, 5, 2) . "月";
			$xKikan .= substr($xWorkDate, -2) . "日";
			//*** 件名 ***
			$vKigyoName = $xData[0][$fromKigyoColumn.'略称'];
			$vTenpoName = $xData[0][$fromTenpoColumn];
			$vJuuyou = $xData[0]['重要ﾌﾗｸﾞ'];
			$xSubject = $this->commonMakeMailSubject($vKigyoName, $vTenpoName, $xToukouTxt, $vJuuyou);
			//*** 本文 ***
			$vTitle = $xData[0]['ﾀｲﾄﾙ'];
			$vNaiyou = $xData[0]['内容'];
			$vKaitou = $xData[0]['要回答ﾌﾗｸﾞ'];
			$vTenp = $xData[0]['添付ﾌﾗｸﾞ'];
			$vToukouDate = stringUtility::formatYMDWHMjp($xData[0]['投稿日']);
			$xBody = $this->commonMakeMailBody(0, $vTitle, $vNaiyou, $vKaitou, $xMstAnsDate, $vTenp, $xKikan, $vToukouDate);

			//////// ④取得件数分、メール送信処理 //////
			For ($xIdx = 0; $xIdx < count($xData); $xIdx++) {
				//処理対象の投稿先企業、投稿先店舗に対してメール送信設定があるか
				$vstrTargetKigyo = $xData[$xIdx][$xKigyoColumn.'CD'];
				$vstrTargetTenpo = $xData[$xIdx][$xTenpoColumn.'CD'];
				$vblnAllTargetFlg = ($xData[$xIdx][$xTenpoColumn.'CD'] == "99999");

				//SQL実行
				$xTmpData = $dao->commonCreateSQLMailContent($xUserType, $vstrTargetKigyo, $vstrTargetTenpo, $vblnAllTargetFlg);

				//データ件数分、メール送信処理
				For ($xTmpIdx = 0; $xTmpIdx < count($xTmpData); $xTmpIdx++) {
					$vMailSendAddress = $xTmpData[$xTmpIdx]['ﾒｰﾙｱﾄﾞﾚｽ'];
					$code1 = $xTmpData[$xTmpIdx][$xKigyoColumn.'CD'];
					$code2 = $xTmpData[$xTmpIdx][$xTenpoColumn.'CD'];
					If (!$this->commonSendMail($vMailSendAddress, $xSubject, $xBody)) {
						//メール送信失敗
						$xErrorLogTxt = "";
						$xErrorLogTxt .= "【投稿番号】" . $toukouCd;
						$xErrorLogTxt .= "【メールアドレス】" . $vMailSendAddress;
						$xErrorLogTxt .= "【" . $xKigyoColumn . "CD】" . $code1;
						$xErrorLogTxt .= "【" . $xTenpoColumn . "CD】" . $code2;
						//Call csOutputLogTxt(Err.Number, "afSendMail(kakunin.asp):メール送信失敗" . xErrorLogTxt, "Error",$apstrtProcid)
					}
				}
			}
		}
	}

	/**
	 * メール件名作成
	 */
	private function commonMakeMailSubject($vKigyoName, $vTenpoName, $vToukouText, $vJuuyou): string {

		//***** 件名 *****
		$xSubject = "";
		If ($vJuuyou == "1") {
			$xSubject = $xSubject . "【重要】";
		}
		$xSubject .= "【ASPIT掲示板】";
		$xSubject .= $vKigyoName;
		$xSubject .= "　";
		$xSubject .= $vTenpoName;
		$xSubject .= "からの投稿";
		$xSubject .= "(";
		$xSubject .= $vToukouText;
		$xSubject .= ")";

		return $xSubject;
	}

	/**
	 * メール本文作成
	 */
	private function commonMakeMailBody($vToukouKbn, $vTitle, $vNaiyou, $vKaitou, $vKaitouDate, $vTenp, $vKikan, $vToukouDate) {

		//***** 本文 *****
		$xBody = "";
		$xBody .= "■タイトル\n";
		$xBody .= "　" . $vTitle . "\n";
		$xBody .= "\n";
		$xBody .= "■内容\n";
		$xBody .= "　" . $vNaiyou . "\n";
		$xBody .= "\n";
		$xBody .= "■回答要求\n";
		$xBody .= "　";
		If ($vKaitou == "1") {
			$xBody .= "有り";
			If ($vToukouKbn <> "1") {
				If ($vKaitouDate == "") {
					$xBody .= " (回答期限：指定無し)\n\n";
				} else {
					$xBody .= " (回答期限：" . $vKaitouDate . ")\n";
				}
			}
		} else {
			$xBody .= "無し\n";
		}
		$xBody .= "\n";
		$xBody .= "■添付ファイル\n";
		$xBody .= "　";
		If ($vTenp == "1") {
			$xBody .= "有り\n";
		} else {
			$xBody .= "無し\n";
		}
		$xBody .= "\n";
		If ($vToukouKbn <> "1") {
			$xBody .= "■掲載期間\n";
			$xBody .= "　" . $vKikan . "\n";
			$xBody .= "\n";
		}
		If ($vToukouKbn <> "1") {
			$xBody .= "■投稿日時\n";
		} else {
			$xBody .= "■回答日時\n";
		}
		$xBody .= "　" . $vToukouDate . "\n";

		return $xBody;

	}

	/**
	 * 投稿内容メール送信処理
	 */
	private function commonSendMail($vMailSendAddress, $vSubject, $vBody) {

		//////// ①メール送信元をセット //////
		// $xFrom_Mail = "<" . self::MAIL_ADDRESS_FROM . ">";
		// $xRply_To   = "<" . self::MAIL_ADDRESS_FROM . ">";

		//////// ②メール送信処理 //////

		//署名の設定
		$xMailSign = "";
		$xMailSign .= "ご利用ありがとうございました\r\n";
		$xMailSign .= "*********************************************************\r\n";
		$xMailSign .= "** お問い合わせにつきましては、\r\n";
		$xMailSign .= "** 株式会社アスピット" . "\r\n";
		$xMailSign .= "** aspit.ml@f-aspit.com　までお問い合わせ下さい\r\n";
		$xMailSign .= "*********************************************************\r\n";

		$xBodyText = "";
		$xBodyText .= $vBody;
		$xBodyText .= "\r\n";
		$xBodyText .= "\r\n";
		$xBodyText .= $xMailSign;

		// $xHeaders = "From: " . $xFrom_Mail . "\r\n";
		// $xHeaders .= "Reply-to: " . $xRply_To . "\r\n";
		//$xHeaders .= "Return-Path: <" . MAIL_ADDRESS_FROM . ">\r\n";
		//$xHeaders .= "X-Mailer: PHP/". phpversion();

		//メール送信
		// mb_language("Japanese");
		// mb_internal_encoding("UTF-8");
		// return mb_send_mail($vMailSendAddress, $vSubject, $xBodyText, $xHeaders);
		return Mail::from(self::MAIL_ADDRESS_FROM, 'ASPIT管理者')
			->replyTo(self::MAIL_ADDRESS_FROM, 'ASPIT管理者')
			->to($vMailSendAddress)
			->subject($vSubject)
			->send($xBodyText);
	}

	/**
	 * 記事削除確認画面
	 *
	 * URL:/ASPIT_BASE/bbs/delete で呼ばれる
	 */
	public function delete() {
		$this->logger->debug('掲示板記事削除確認画面');
		$this->logger->debug('BbsController->detail：記事削除確認');
		$this->initializeForPortalIndex('社外掲示板');

		if(!in_array($this->getAspitSession()->logonUserType(), [UserType::SHIIRE, UserType::HONBU, UserType::TENPO, UserType::MAKER])){
			$portalUrl = AspitPath::getPortalUrl($this->Cookie->read($this->AspitAuth::COOKIE_LOGON_PAGE_TYPE));
			throw new UnauthorizedAccessException($portalUrl);
		}

		$aspitSession = $this->getAspitSession();
		$logonComCode = $aspitSession->logonComCode();		// 企業CD
		$logonBrcCode = $aspitSession->logonBrcCode();		// 店舗CD取得
		$logonUserType = $aspitSession->logonUserType();	// 利用者区分
		$comType = $logonUserType;

		// 初期値はダミーデータ
		// ToDo: ダミーを空文字列に修正
		$data = $this->request->getData() + [
				'hidDispMode' => '',
				'hidSeqNo' => '',
				'hidToukouCd' => '',
				'hidToukouCdCsv' => '',
				'hidSysDate' => '',
				'hidSessionID' => '',
				'hidFlgDel' => '',
				'hidSrcKeyWord' => '',
				'hidSrcKeyWordRdoAnd' => '',
				'hidSrcKeyWordChkTitle' => '',
				'hidSrcKeyWordChkNaiyou' => '',
				'hidSrcKeyWordChkToukou' => '',
				'hidSrcFromYear' => '',
				'hidSrcFromMonth' => '',
				'hidSrcFromDay' => '',
				'hidSrcToYear' => '',
				'hidSrcToMonth' => '',
				'hidSrcToDay' => '',
				'hidSrcChkImportant' => '',
				'hidSrcChkFile' => '',
				'hidSrcChkUnread' => '',
				'hidSrcChkUnanswer' => '',
				'hidSrcChkWait' => '',
				'hidSrcPrevSqlWhere' => '',
		];

		$data['comCd'] = $logonComCode;
		$data['brcCd'] = $logonBrcCode;
		$data['userType'] = $logonUserType;
		if ($logonUserType == '4') {
			$data['xintComType'] = '3';
		} else {
			$data['xintComType'] = $logonUserType;
		}

		$dao = new BbsDao($this);

		// サイドバー部分の一覧取得
		$bbsMenu = self::generateBbsMenuItem(new TopDao($this));

		$resultMessage = "";
		if($data['hidFlgDel'] == 1){
			//hidFlgDel=1の場合削除処理
			if ($dao->deleteDeleteData($data)) {
				$resultMessage = "削除が完了しました。";
			} else {
				$resultMessage = "既に回答が投稿されているため削除できません。";
			}
		}else{
			$afGetBBSData = $dao->commonGetBBSDataSingleRecord($data);

			if ($data["hidDispMode"] <> "") {
				$data['apintDispMode'] = intval($data["hidDispMode"]);
			}
			$toukouData = $dao->tourokuInitData($data);
			if ($afGetBBSData[0]['投稿先パターン名'] == '') {
				// パターン名が取得出来ていない場合、個別
				$afGetBBSData[0]['投稿先パターン名'] = $toukouData['apintToukouInf'];
			}

			// 投稿先リスト
			$selToukouLstKigyou = [];
			$selToukouLstShiire = [];
			$selToukouLstMaker = [];
			foreach($toukouData['selToukouLst'] as $key => $value) {
				if ($key == 3) {
					// 企業
					if (isset($toukouData['apstrSelKigyo'])) {
						$toukouData['selTargetKigyo'] = explode(',', $toukouData['apstrSelKigyo']);
						foreach($value as $toukousaki) {
							// $data['selTargetKigyo'] 選んだ投稿先企業
							if(in_array($toukousaki['ｺｰﾄﾞ'], $toukouData['selTargetKigyo'])){
								$tmpCode = $toukousaki['ｺｰﾄﾞ'];
								if ($tmpCode == '99999999999999'){
									// tmpCode = '';
									// 全ては、全てのみ
									$selToukouLstKigyou[] = array(
										'text' => $toukousaki['名称'],
										'value' => $toukousaki['ｺｰﾄﾞ'],
										'selected' => true
									);
									break;
								} else if (intval(substr($tmpCode, 9, 5)) == 0) {
									$tmpCode = intval(substr($tmpCode, 1, 8)) . ':';
								} else if (intval(substr($tmpCode, 9, 5)) == 99999) {
									$tmpCode = intval(substr($tmpCode, 1, 8)) . ':';
								} else {
									$tmpCode = intval(substr($tmpCode, 1, 8)) . ':' . intval(substr($tmpCode, 10, 4)) . ':';
								}
								$selToukouLstKigyou[] = array(
										'text' => $tmpCode . $toukousaki['名称'],
										'value' => $toukousaki['ｺｰﾄﾞ'],
										'selected' => true
								);
							}
						}
					}
				} else if ($key == 2) {
					// 仕入先
					if (isset($toukouData['apstrSelShiire'])) {
						$toukouData['selTargetShiire'] = explode(',', $toukouData['apstrSelShiire']);
						foreach($value as $toukousaki) {
							// $data['selTargetShiire'] 選んだ投稿先仕入先
							if(in_array($toukousaki['ｺｰﾄﾞ'], $toukouData['selTargetShiire'])){
								$tmpCode = $toukousaki['ｺｰﾄﾞ'];
								if ($tmpCode == '99999999999999'){
									// $tmpCode = '';
									// 全ては、全てのみ
									$selToukouLstShiire[] = array(
										'text' => $toukousaki['名称'],
										'value' => $toukousaki['ｺｰﾄﾞ'],
										'selected' => true
									);
									break;
								} else if (intval(substr($tmpCode, 9, 5)) == 0) {
									$tmpCode = intval(substr($tmpCode, 1, 8)) . ':';
								} else if (intval(substr($tmpCode, 9, 5)) == 99999) {
									$tmpCode = intval(substr($tmpCode, 1, 8)) . ':';
								} else {
									$tmpCode = intval(substr($tmpCode, 1, 8)) . ':' . intval(substr($tmpCode, 10, 4)) . ':';
								}
								$selToukouLstShiire[] = array(
										'text' => $tmpCode . $toukousaki['名称'],
										'value' => $toukousaki['ｺｰﾄﾞ'],
										'selected' => true
								);
							}
						}
					}
				} else if ($key == 6) {
					// メーカー
					if (isset($toukouData['apstrSelMaker'])) {
						$toukouData['selTargetMaker'] = explode(',', $toukouData['apstrSelMaker']);
						foreach($value as $toukousaki) {
							// $data['selTargetShiire'] 選んだ投稿先仕入先
							if(in_array($toukousaki['ｺｰﾄﾞ'], $toukouData['selTargetMaker'])){
								$tmpCode = $toukousaki['ｺｰﾄﾞ'];
								if ($tmpCode == '99999999999999'){
									$tmpCode = '';
									// 全ては、全てのみ
									$selToukouLstMaker[] = array(
										'text' => $toukousaki['名称'],
										'value' => $toukousaki['ｺｰﾄﾞ'],
										'selected' => true
									);
									break;
								} else {
									$tmpCode = intval(substr($tmpCode, 1, 8)) . ':';
								}
								$selToukouLstMaker[] = array(
										'text' => $tmpCode . $toukousaki['名称'],
										'value' => $toukousaki['ｺｰﾄﾞ'],
										'selected' => true
								);
							}
						}
					}
				}
			}

		}
		$this->set(
				compact(
						'data',
						'afGetBBSData',
						'resultMessage',
						'bbsMenu',
						'comType',
						'selToukouLstKigyou',
						'selToukouLstShiire',
						'selToukouLstMaker'
						)
				);
	}


	/**
	 * 画像表示部分の処理
	 */
	public function filedownloadkaito()
	{
		$this->logger->debug('社外掲示板ファイル読み込み');
		$this->logger->debug('BbsController->filedownloadKaito：ファイル読み込み表示');

		$this->initializeForPortalIndex('社外掲示板');

		$data = array();
		$data = $this->request->getQuery()
		+ [
			'hidToukouCd' => '',
			'hidImageFlg' => '',
			'hidPdfFlg' => '',
			'hidFileRealOld' => ''
		];

		$dao = new BbsDao($this);

		$row = $dao->filedownloadKaitoGetFile($data);
		$data['fileData'] = $row['添付ﾌｧｲﾙ'];

		$this->autoRender = false;
		$this->viewBuilder()->enableAutoLayout(false);

		// ファイルタイプ毎にContentTypeを設定
		if($data['hidImageFlg'] == 1 || $data['hidPdfFlg'] == 1){
			return $this->response
			->withType(mb_strtolower(substr($data['hidFileRealOld'], strrpos($data['hidFileRealOld'], '.') + 1)))
			->withHeader('Content-Disposition', 'inline; filename="' . $data['hidFileRealOld'] . '"')
			->withStringBody(($data['fileData']));
		} else {
			return $this->response
			->withType('bin')
			->withDownload($data['hidFileRealOld'])
			->withStringBody(($data['fileData']));
		}
	}

	/**
	 * 社外掲示板投稿先一覧（AJAX専用）
	 * @throws BadRequestException
	 */
	public function sendList() {
		if(!$this->request->is('ajax')) {
			throw new BadRequestException();
		}
		$this->logger->debug('社外掲示板投稿先一覧');
		$this->logger->debug('BbsController->sendList：社外掲示板投稿先一覧処理');

		$aspitSession = $this->getAspitSession();
		$logonComCode = $aspitSession->logonComCode();		// 企業CD
		$logonBrcCode = $aspitSession->logonBrcCode();		// 店舗CD取得
		$logonUserType = $aspitSession->logonUserType();	// 利用者区分

		$data = $this->request->getData() + [
			'hidDispMode' => '',
			'hidSeqNo' => '',
			'hidToukouCd' => 'KEI00075212',
			'hidToukouCdCsv' => '',
			'hidSysDate' => '',
			'hidSessionID' => '',
			'hidFlgDel' => '',
			'chkUnReaded' => '',
			'apblnUnAnswered' => ''
		];

		$data['comCd'] = $logonComCode;
		$data['brcCd'] = $logonBrcCode;
		$data['userType'] = $logonUserType;
		if ($logonUserType == '4') {
			$data['xintComType'] = '3';
		} else {
			$data['xintComType'] = $logonUserType;
		}

		$dao = new BbsDao($this);

		//投稿先取得
		$afGetToukousakiList = $dao->sendListGetToukousakiList($data);

		$this->set(
			compact(
				'data',
				'afGetToukousakiList'
				)
			);
	}

	/**
	 * 社外掲示板返信削除確認（AJAX専用）
	 * @throws BadRequestException
	 */
	public function henshinDel() {
		if(!$this->request->is('ajax')) {
			throw new BadRequestException();
		}
		$this->logger->debug('社外掲示板返信削除確認');
		$this->logger->debug('BbsController->henshinDel：社外掲示板返信削除確認処理');

		$aspitSession = $this->getAspitSession();
		$logonComCode = $aspitSession->logonComCode();		// 企業CD
		$logonBrcCode = $aspitSession->logonBrcCode();		// 店舗CD取得
		$logonUserType = $aspitSession->logonUserType();	// 利用者区分

		$data = $this->request->getData() + [
			'hidDispMode' => '',
			'hidSeqNo' => '',
			'hidToukouCd' => '',
			'hidToukouCdCsv' => '',
			'hidSysDate' => '',
			'hidSessionID' => '',
			'hidFlgDel' => ''
		];

		$dao = new BbsDao($this);
		if ($data['hidFlgDel'] == 1) {
			//1の場合削除処理
			if ($dao->henshinDelGetKaitouFlagString($data) == '1') {
				//回答ﾌﾗｸﾞが'1'の場合、削除不可
				throw new BadRequestException();
			}
			$this->autoRender = false;
			$this->viewBuilder()->enableAutoLayout(false);

			//回答データの削除
			$dao->deleteKaitou($data);

		} else {
			//1以外の場合、取得処理
			//投稿先取得
			$afGetKaitouData = $dao->henshinDelGetKaitouDataSingleRecord($data);

			$this->set(
				compact(
					'data',
					'afGetKaitouData'
					)
				);
		}
	}


	/**
	 *
	 * Asideに表示するメニュー用変数を返す
	 * @param TopDao $dao
	 * @return asideメニューに表示するデータの配列
	 */
	private function generateBbsMenuItem(TopDao $topDao):array{

		$bbsMenu = [];
		// ポータル設定の取得
		$portalControl = $topDao->commonGetPortalcontrol();
		// 企業設定の取得
		$kigyoSetting = $topDao->commonGetItiranInfo($portalControl);
		// メニュー情報の取得
		$bbsMenu = self::genelateBbs($topDao, $kigyoSetting);

		return $bbsMenu;
	}



	/**
	 * (社外掲示板回答返信確認画面)回答内容メール送信処理
	 * @param array $data
	 */
	private function kaitouKakuninSendKaitouMail($data) {

		$aspitSession = $this->getAspitSession();
		$comType = $aspitSession->logonUserType();

		if(in_array($comType,[UserType::TENPO, UserType::HONBU, UserType::SHIIRE])) {

			If ($comType == UserType::SHIIRE) {
				$xUserType = UserType::SHIIRE;
				$xKigyoColumn = "企業";
				$xTenpoColumn = "店舗";
				$fromKigyoColumn = "仕入先";
				$fromTenpoColumn = "営業所";
			} else {
				$xUserType = UserType::HONBU;
				$xKigyoColumn = "仕入先";
				$xTenpoColumn = "営業所";
				$fromKigyoColumn = "企業";
				$fromTenpoColumn = "店舗";
			}

			$dao = new BbsDao($this);

			//SQL実行
			$xData = $dao->kaitouKakuninGetToukousakiData($data);

			if (empty($xData)) return;

			//新規・修正チェック
			If ($data['hidUpdFlg'] == 0) {
				$xToukouTxt = "新規回答";
			} else {
				$xToukouTxt = "修正回答";
			}

			//*** 件名 ***
			$vKigyoName = $xData[0][$fromKigyoColumn.'略称'];
			$vTenpoName = $xData[0][$fromTenpoColumn.'名称'];
			$vJuuyou = $xData[0]['重要ﾌﾗｸﾞ'];
			$xSubject = $this->kaitouKakuninMakeMailSubject($vKigyoName, $vTenpoName, $xToukouTxt, $vJuuyou);
			//*** 本文 ***
			$vTitle = $xData[0]['ﾀｲﾄﾙ'];
			$vNaiyou = $xData[0]['内容'];
			$vKaitou = $xData[0]['要回答ﾌﾗｸﾞ'];
			$vTenp = $xData[0]['添付ﾌﾗｸﾞ'];
			$vToukouDate = stringUtility::formatYMDWHMjp($xData[0]['回答日']);
			$xBody = $this->kaitouKakuninMakeMailBody($vTitle, $vNaiyou, $vKaitou, $vTenp, $vToukouDate);

			//////// ④取得件数分、メール送信処理 //////
			For ($xIdx = 0; $xIdx < count($xData); $xIdx++) {
				//処理対象の投稿先企業、投稿先店舗に対してメール送信設定があるか
				$vstrTargetKigyo = $xData[$xIdx][$xKigyoColumn.'CD'];
				$vstrTargetTenpo = $xData[$xIdx][$xTenpoColumn.'CD'];
				$vblnAllTargetFlg = ($xData[$xIdx][$xTenpoColumn.'CD'] == "99999");

				//SQL実行
				$xTmpData = $dao->commonCreateSQLMailContent($xUserType, $vstrTargetKigyo, $vstrTargetTenpo, $vblnAllTargetFlg);

				//データ件数分、メール送信処理
				For ($xTmpIdx = 0; $xTmpIdx < count($xTmpData); $xTmpIdx++) {
					$vMailSendAddress = $xTmpData[$xTmpIdx]['ﾒｰﾙｱﾄﾞﾚｽ'];
					$xkigyoCd = $xTmpData[$xTmpIdx][$xKigyoColumn.'CD'];
					$xTenpoCd = $xTmpData[$xTmpIdx][$xTenpoColumn.'CD'];
					If (!$this->kaitouKakuninSendMail($vMailSendAddress, $xSubject, $xBody)) {
						//メール送信失敗
						$xErrorLogTxt = "";
						$xErrorLogTxt .= "【投稿番号】" . $apstrToukouCd;
						$xErrorLogTxt .= "【メールアドレス】" . $vMailSendAddress;
						$xErrorLogTxt .= "【" . $xKigyoColumn . "CD】" . $xkigyoCd;
						$xErrorLogTxt .= "【" . $xTenpoColumn . "CD】" . $xTenpoCd;
						//Call csOutputLogTxt(Err.Number, "afSendMail(kakunin.asp):メール送信失敗" . xErrorLogTxt, "Error",$apstrtProcid)
					}
				}
			}
		}
	}

	/**
	 * (社外掲示板回答返信確認画面)メール件名作成
	 * @param $vKigyoName
	 * @param $vTenpoName
	 * @param $vToukouText
	 * @param $vJuuyou
	 * @return string
	 */
	private function kaitouKakuninMakeMailSubject($vKigyoName, $vTenpoName, $vToukouText, $vJuuyou): string {

		//***** 件名 *****
		$xSubject = "";
		If ($vJuuyou == "1") {
			$xSubject = $xSubject . "【重要】";
		}
		$xSubject .= "【ASPIT掲示板】";
		$xSubject .= $vKigyoName;
		$xSubject .= "　";
		$xSubject .= $vTenpoName;
		$xSubject .= "からの投稿";
		$xSubject .= "(";
		$xSubject .= $vToukouText;
		$xSubject .= ")";

		return $xSubject;
	}

	/**
	 * (社外掲示板回答返信確認画面)メール本文作成
	 * @param $vTitle
	 * @param $vNaiyou
	 * @param $vKaitou
	 * @param $vTenp
	 * @param $vToukouDate
	 * @return string
	 */
	private function kaitouKakuninMakeMailBody($vTitle, $vNaiyou, $vKaitou, $vTenp, $vToukouDate): string {

		//***** 本文 *****
		$xBody = "";
		$xBody .= "■タイトル\n";
		$xBody .= "　" . $vTitle . "\n";
		$xBody .= "\n";
		$xBody .= "■内容\n";
		$xBody .= "　" . $vNaiyou . "\n";
		$xBody .= "\n";
		$xBody .= "■回答要求\n";
		$xBody .= "　";
		If ($vKaitou == "1") {
			$xBody .= "あり（回答期限：指定なし）";
		} else {
			$xBody .= "なし\n";
		}
		$xBody .= "\n";
		$xBody .= "■添付ファイル\n";
		$xBody .= "　";
		If ($vTenp == "1") {
			$xBody .= "あり\n";
		} else {
			$xBody .= "なし\n";
		}
		$xBody .= "\n";
		$xBody .= "■回答日時\n";
		$xBody .= "　" . $vToukouDate . "\n";

		return $xBody;
	}

	/**
	 * 投稿内容メール送信処理
	 * @param $vMailSendAddress
	 * @param $vSubject
	 * @param $vBody
	 */
	private function kaitouKakuninSendMail($vMailSendAddress, $vSubject, $vBody) {

		//////// ①メール送信元をセット //////
		$xFrom_Mail = "<" . self::MAIL_ADDRESS_FROM . ">";
		$xRply_To   = "<" . self::MAIL_ADDRESS_FROM . ">";

		//////// ②メール送信処理 //////

		//署名の設定
		$xMailSign = "";
		$xMailSign .= "ご利用ありがとうございました\r\n";
		$xMailSign .= "*********************************************************\r\n";
		$xMailSign .= "** お問い合わせにつきましては、\r\n";
		$xMailSign .= "** 株式会社アスピット" . "\r\n";
		$xMailSign .= "** aspit.ml@f-aspit.com　までお問い合わせ下さい\r\n";
		$xMailSign .= "*********************************************************\r\n";


		$xBodyText = "";
		$xBodyText .= $vBody;
		$xBodyText .= "\r\n";
		$xBodyText .= "\r\n";
		$xBodyText .= $xMailSign;

		$xHeaders = "From: " . $xFrom_Mail . "\r\n";
		$xHeaders .= "Reply-to: " . $xRply_To . "\r\n";
		//$xHeaders .= "Return-Path: <" . MAIL_ADDRESS_FROM . ">\r\n";
		//$xHeaders .= "X-Mailer: PHP/". phpversion();

		//メール送信
		return Mail::from(self::MAIL_ADDRESS_FROM, 'ASPIT管理者')
			->replyTo(self::MAIL_ADDRESS_FROM, 'ASPIT管理者')
			->to($vMailSendAddress)
			->subject($vSubject)
			->send($xBodyText);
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
	 * 社外掲示板トップページの一覧取得
	 * @param TopDao $dao
	 * @param unknown $kigyoSetting
	 * @return array
	 */
	private function genelateBbs(TopDao $dao, $kigyoSetting){

		$bbs = [];
		if(!$this->isUserType(UserType::ASPIT)){
			$bbs['自投稿'] = $dao->indexGetBbsList();
			if(!empty($bbs['自投稿'])){
				$bbs['自投稿']['表示行数'] = $kigyoSetting['表示行数_社外掲示板_自投稿'];
				// 各投稿の未読総数を取得、保持
				$bbs['自投稿'] = self::getTotalUnreadCount($bbs['自投稿']);
			}
		}
		if($dao->indexGetIsViewBbsGaisyoku()){
				$bbs['外食企業'] = $dao->indexGetBbsListGaisyoku();
				if(!empty($bbs['外食企業'])){
					$bbs['外食企業']['表示行数'] = $kigyoSetting['表示行数_社外掲示板_外食企業'];
					$bbs['外食企業'] = self::getTotalUnreadCount($bbs['外食企業']);
				}
		}
		if($dao->indexGetIsViewBbsMaker()){
				$bbs['メーカー'] = $dao->indexGetBbsListMaker();
				if(!empty($bbs['メーカー'])){
					$bbs['メーカー']['表示行数'] = $kigyoSetting['表示行数_社外掲示板_ﾒｰｶｰ'];
					$bbs['メーカー'] = self::getTotalUnreadCount($bbs['メーカー']);
				}
		}
		if($dao->indexGetBbsTorihikisakiShiire()){
				$bbs['仕入先'] = $dao->indexGetBbsListShiire();
				if(!empty($bbs['仕入先'])){
					$bbs['仕入先']['表示行数'] = $kigyoSetting['表示行数_社外掲示板_仕入先'];
					$bbs['仕入先'] = self::getTotalUnreadCount($bbs['仕入先']);
				}
		}

		if($dao->indexGetBbsTorihikisakiFcKigyo()){
				$bbs['FC企業'] = $dao->indexGetBbsListFc();
				if(!empty($bbs['FC企業'])){
					$bbs['FC企業']['表示行数'] = $kigyoSetting['表示行数_社外掲示板_FC企業'];
					$bbs['FC企業'] = self::getTotalUnreadCount($bbs['FC企業']);
				}
		}
		if($dao->indexGetBbsTorihikisaki()){
				$bbs['取引先'] = $dao->indexGetBbsListTorihikisaki();
				if(!empty($bbs['取引先'])){
					$bbs['取引先']['表示行数'] = $kigyoSetting['表示行数_社外掲示板_取引先'];
					$bbs['取引先'] = self::getTotalUnreadCount($bbs['取引先']);
				}
		}
		return array_filter($bbs);
	}

	/**
	 * 各投稿区分毎の未読総数を取得、保持
	 * @param $list 各掲示板マスタ毎の掲示板情報リスト
	 * @return array
	 */
	private function getTotalUnreadCount($list){
		$list['未読総数'] = 0;
		if(!empty($list)){
			$list['hidToukouCdCsv'] = "";
			foreach($list as $key => $row){
				$list['未読総数'] += !empty($row['未読投稿数ｽﾃｰﾀｽ有']) ? (int)$row['未読投稿数ｽﾃｰﾀｽ有'] : 0;
				$list['未読総数'] += !empty($row['未読回答数']) ? (int)$row['未読回答数'] : 0;
				if(is_int($key)){
					if($key == reset($list)){
						$list['hidToukouCdCsv'] .= ",";
					}
					$list['hidToukouCdCsv'] .= "'". trim($row['投稿番号']). "'";
					if(next($list)){
						$list['hidToukouCdCsv'] .= ",";
					}
				}
			}
		}
		return $list;
	}

	/**
	 *
	 */
	private function kigyoSettingRename($kigyoSetting){
		$result = array();
		foreach($kigyoSetting as $key => $val){
			switch($key){
				case '表示行数_社外掲示板_自投稿':
					$result['自投稿'] = $val;
					break;
				case '表示行数_社外掲示板_外食企業':
					$result['外食企業'] = $val;
					break;
				case '表示行数_社外掲示板_ﾒｰｶｰ':
					$result['ﾒｰｶｰ'] = $val;
					break;
				case '表示行数_社外掲示板_仕入先':
					$result['仕入先'] = $val;
					break;
				case '表示行数_社外掲示板_FC企業':
					$result['仕入先'] = $val;
					break;
			}
		}
		return $kigyoSetting;
	}

	/**
	 * 社外掲示板投稿先選択画面(ajax専用)
	 * @throws BadRequestException
	 */
	function toukousakiSentaku(){
		if(!$this->request->is('ajax')) {
			throw new BadRequestException();
		}
		$this->logger->debug('社外掲示板：投稿先選択');
		$this->logger->debug('BbsController->toukousakiSentaku：投稿先選択');

		$data = $this->request->getData();
		$data += [
			// パラメータ設定
			'hidMotoGamen' => $data['hidMotoGamen'] ?? 0,				// 呼出し元画面、0:登録／修正画面、1:パターン修正
			'hidSelectMode' => $data['hidSelectMode'] ?? 0, 			// 0:企業本部、1:企業店舗、2:仕入先、3:メーカー
			'hidToukouList' => $data['hidToukouList'] ?? false,			// 投稿先の選択リスト
			'hidLayerDispNum' => $data['hidLayerDispNum'] ?? 10, 		// 表示件数
			'hidLayerDataCount' => $data['hidLayerDataCount'] ?? 1,		// データ件数
			'hidLayerMovePage' => $data['hidLayerMovePage'] ?? 1,		// ページ番号
			'hidLayerMaxPage' => $data['hidLayerMaxPage'] ?? 1,			// 最大ページ番号
			// 設定方法
			'apbolFCKigyou' => $data['apbolFCKigyou'] ?? '1',			// FC企業
			'apbolShiire' => $data['apbolShiire'] ?? '1', 				// 仕入先
			'apbolKigyou' => $data['apbolKigyou'] ?? '1', 				// 企業
			'apbolMaker' => $data['apbolMaker'] ?? '1', 				// メーカー
			// FC企業/企業
			'apintKigyouCodeFrom' => $data['apintKigyouCodeFrom'] ?? '',	// 企業コードFrom
			'apintKigyouCodeTo' => $data['apintKigyouCodeTo'] ?? '',		// 企業コードTo
			'apstrKigyouMeisho' => $data['apstrKigyouMeisho'] ?? false, 	// 企業名称
			// 店舗
			'apintTenpoCodeFrom' => $data['apintTenpoCodeFrom'] ?? '',	// 店舗コードFrom
			'apintTenpoCodeTo' => $data['apintTenpoCodeTo'] ?? '',		// 店舗コードTo
			'apstrTenpoMeisho' => $data['apstrTenpoMeisho'] ?? false,	// 店舗名称
			// 仕入先
			'apintShiireCodeFrom' => $data['apintShiireCodeFrom'] ?? '',	// 仕入先コードFrom
			'apintShiireCodeTo' => $data['apintShiireCodeTo'] ?? '', 		// 仕入先コードTo
			'apstrShiireMeisho' => $data['apstrShiireMeisho'] ?? false,		// 仕入先名称
			// 営業所
			'apintEigyoushoCodeFrom' => $data['apintEigyoushoCodeFrom'] ?? '',	// 営業所コードFrom
			'apintEigyoushoCodeTo' => $data['apintEigyoushoCodeTo'] ?? '', 		// 営業所コードTo
			'apstrEigyoushoMeisho' => $data['apstrEigyoushoMeisho'] ?? false,	// 営業所名称
			// メーカー
			'apintMakerCodeFrom' => $data['apintMakerCodeFrom'] ?? '', 	// メーカーコードFrom
			'apintMakerCodeTo' => $data['apintMakerCodeTo'] ?? '', 		// メーカーコードTo
			'apstrMakerMeisho' => $data['apstrMakerMeisho'] ?? false,	// メーカー名称
			// 絞り込み
			'apbolTorihiki' => $data['apbolTorihiki'] ?? '0',			// 自社と取引のある営業所のみ
			'hidSessionId' => $data['hidSessionId'] ?? '', 				// SessionId
			// パターン登録する
			'chkRegist' => $data['chkRegist'] ?? ''
		];
		// 共通処理
		self::toukousakiSentaku_Sub($data);
	}

	/**
	 * 社外掲示板投稿先選択画面再表示(ajax専用)
	 * @throws BadRequestException
	 */
	function toukousakiSentakuReloaded(){
		if(!$this->request->is('ajax')) {
			throw new BadRequestException();
		}
		$this->logger->debug('社外掲示板：投稿先選択再表示');
		$this->logger->debug('BbsController->toukousakiSentakuReloaded：投稿先選択再表示');

		$data = $this->request->getData();

		// 前回の検索条件復帰

		// 設定方法
		$data['apbolFCKigyou'] = $data['chkFCKigyou'];						// FC企業
		$data['apbolShiire'] = $data['chkShiire'];							// 仕入先
		$data['apbolKigyou'] = $data['chkKigyou'];							// 企業
		$data['apbolMaker'] = $data['chkMaker'];							// メーカー
		// FC企業/企業
		$data['apintKigyouCodeFrom'] = $data['txtKigyouCodeFrom'];			// 企業コードFrom
		$data['apintKigyouCodeTo'] = $data['txtKigyouCodeTo'];				// 企業コードTo
		$data['apstrKigyouMeisho'] = $data['txtKigyouMeisho']; 				// 企業名称
		// 店舗
		$data['apintTenpoCodeFrom'] = $data['txtTenpoCodeFrom'];			// 店舗コードFrom
		$data['apintTenpoCodeTo'] = $data['txtTenpoCodeTo'];				// 店舗コードTo
		$data['apstrTenpoMeisho'] = $data['txtTenpoMeisho'];				// 店舗名称
		// 仕入先
		$data['apintShiireCodeFrom'] = $data['txtShiireCodeFrom'];			// 仕入先コードFrom
		$data['apintShiireCodeTo'] = $data['txtShiireCodeTo']; 				// 仕入先コードTo
		$data['apstrShiireMeisho'] = $data['txtShiireMeisho'];				// 仕入先名称
		// 営業所
		$data['apintEigyoushoCodeFrom'] = $data['txtEigyoushoCodeFrom'];	// 営業所コードFrom
		$data['apintEigyoushoCodeTo'] = $data['txtEigyoushoCodeTo']; 		// 営業所コードTo
		$data['apstrEigyoushoMeisho'] = $data['txtEigyoushoMeisho'];		// 営業所名称
		// メーカー
		$data['apintMakerCodeFrom'] = $data['txtMakerCodeFrom']; 			// メーカーコードFrom
		$data['apintMakerCodeTo'] = $data['txtMakerCodeTo']; 				// メーカーコードTo
		$data['apstrMakerMeisho'] = $data['txtMakerMeisho'];				// メーカー名称
		// 絞り込み
		$data['apbolTorihiki'] = $data['chkTorihiki'];       				// 自社と取引のある営業所のみ

		// 共通処理
		self::toukousakiSentaku_Sub($data);
		// レンダー
		$this->render('/portal/Bbs/toukousaki_sentaku');
	}

	/**
	 * 社外掲示板投稿先選択画面共通処理
	 */
	private function toukousakiSentaku_Sub($data){
		$comType = $this->getAspitSession()->logonUserType();
		if($comType == UserType::HONBU) {	// 企業本部
			$data['hidSelectMode'] = 0;
		} else if($comType == UserType::TENPO) {	// 企業店舗
			$data['hidSelectMode'] = 1;
		} else if($comType == UserType::SHIIRE) {	// 仕入先
			$data['hidSelectMode'] = 2;
		} else if($comType == UserType::MAKER) {	// メーカー
			$data['hidSelectMode'] = 3;
		}
		// 検索用の変数セット
		$kensakuData = [
			'hidSelectMode' => $data['hidSelectMode'] ?? 0,
			'txtKigyouCodeFrom' => $data['apintKigyouCodeFrom'],
			'txtKigyouCodeTo' => $data['apintKigyouCodeTo'],
			'txtKigyouMeisho' => $data['apstrKigyouMeisho'],
			'txtTenpoCodeFrom' => $data['apintTenpoCodeFrom'],
			'txtTenpoCodeTo' => $data['apintTenpoCodeTo'],
			'txtTenpoMeisho' => $data['apstrTenpoMeisho'],
			'txtShiireCodeFrom' => $data['apintShiireCodeFrom'],
			'txtShiireCodeTo' => $data['apintShiireCodeTo'],
			'txtShiireMeisho' => $data['apstrShiireMeisho'],
			'txtEigyoushoCodeFrom' => $data['apintEigyoushoCodeFrom'],
			'txtEigyoushoCodeTo' => $data['apintEigyoushoCodeTo'],
			'txtEigyoushoMeisho' => $data['apstrEigyoushoMeisho'],
			'txtMakerCodeFrom' => $data['apintMakerCodeFrom'],
			'txtMakerCodeTo' => $data['apintMakerCodeTo'],
			'txtMakerMeisho' => $data['apstrMakerMeisho'],
			'chkFCKigyou' => $data['apbolFCKigyou'],
			'chkShiire' => $data['apbolShiire'],
			'chkKigyou' => $data['apbolKigyou'],
			'chkMaker' => $data['apbolMaker'],
			'chkTorihiki' => $data['apbolTorihiki']
		];

		$dao = new BbsDao($this);
		$rows = $dao->kensakuToukousaki($kensakuData);

		//抽出総件数を保持
		$data['hidLayerDataCount'] = count($rows);
		//表示件数によって検索結果の1ページを切り抜く
		$from = $data["hidLayerDispNum"] * (($data["hidLayerMovePage"] ?? 1) -1);
		$toukousakiList = array_slice($rows, $from, $data["hidLayerDispNum"]);
		$data['hidLayerMaxPage'] = floor(((int)count($rows)-1) / (int)$data['hidLayerDispNum']) + 1;

		// 上位チェックされている店舗/営業所をチェックする
		// JSONのdecode
		$toukousakiData = json_decode($data['hidToukouList'], true);
		if ($toukousakiData != null) {
			$cdList = array_column($toukousakiData['cds'], 'cd');	// 上位のチェック済みリスト
			$tempoList = $toukousakiData['tempos'];
			if (count($cdList) > 0) {
				foreach($rows as $key => $val) {
					if (in_array($val['企業区分'].'-'.$val['CD'], $cdList)) {
						$tempoList[] = [
							'cd' => intval($val['CD']),
							'nm' => $val['名称'],
							'kbn' => intval($val['企業区分']),
							'tcd' => intval($val['店舗CD']),
							'tnm' => $val['店舗名称']
						];
					}
				}
			}
			$toukousakiData['tempos'] = array_merge(array_unique($tempoList, SORT_REGULAR));
			$data['hidToukouList'] = json_encode($toukousakiData, JSON_NUMERIC_CHECK);
		}

 		$gyoutaiList = array();
 		$i = 0;
 		foreach($toukousakiList as $key => $val){
			$gyoutaiList[$val['企業区分'].'-'.$val['CD']] = array('KUBUN' => $val['企業区分'],
												'NM' => $val['名称']);
			$i++;
		}

		$this->set(compact('data', 'toukousakiList', 'gyoutaiList', 'comType', 'kensakuData'));
	}

	/**
	 * 社外掲示板投稿先パターン登録画面(ajax専用)
	 * @throws BadRequestException
	 */
	function patternTouroku() {
		if(!$this->request->is('ajax')) {
			throw new BadRequestException();
		}
		$this->logger->debug('社外掲示板投稿先パターン登録');
		$this->logger->debug('BbsController->patternTouroku：社外掲示板投稿先パターン登録');

		$data = $this->request->getData();
		$data += [
			// パラメータ設定
			'hidMotoGamen' => $data['hidMotoGamen'] ?? 0,				// 呼出し元画面、0:登録、1:パターン修正
			'hidLayer2DispNum' => $data['hidLayer2DispNum'] ?? 10, 		// 表示件数
			'hidLayer2DataCount' => $data['hidLayer2DataCount'] ?? 1,	// データ件数
			'hidLayer2MovePage' => $data['hidLayer2MovePage'] ?? 1,		// ページ番号
			'hidLayer2MaxPage' => $data['hidLayer2MaxPage'] ?? 1,		// 最大ページ番号
			'hidLayerPhase' => $data['hidLayerPhase'] ?? 0,				// フェーズ、0:初期表示、1:登録、2:削除、3:修正
			'hidPatternName' => $data['hidPatternName']	?? '',			// 投稿先パターン名称
			'hidPatternCd' => $data['hidPatternCd']	?? '00000000'		// 投稿先パターンCD
		];

		$comType = $this->getAspitSession()->logonUserType();
		$data['comType'] = $comType;
		//ログイン企業区分の設定
		If ($data['comType'] == UserType::TENPO) {
			//企業店舗ログイン時は企業本部ログインと同じ区分にする
			$data['comType'] = UserType::HONBU;
		}

		if ($data['hidLayerPhase'] == '1') {
			// パターン登録
			// JSONのdecode
			$toukousakiData = json_decode($data['hidToukouList'], true);
			$cdList = array_column($toukousakiData['cds'], 'cd');	// 上位のチェック済みリスト
			$tempoList = $toukousakiData['tempos'];
			foreach($tempoList as $tempo) {
				if (in_array($tempo['kbn'].'-'.$tempo['cd'], $cdList)) {
					// 上位のチェック有りデータ
					if ($tempo['kbn'] == 6) {
						$tourokuList[] = array(
							'cd' => $tempo['cd'],
							'kbn' => $tempo['kbn'],
							'tcd' => 0);
					} else  {
						$tourokuList[] = array(
							'cd' => $tempo['cd'],
							'kbn' => $tempo['kbn'],
							'tcd' => 99999);
					}
				} else {
					// 上位のチェック無しデータ
					$tourokuList[] = array(
						'cd' => $tempo['cd'],
						'kbn' => $tempo['kbn'],
						'tcd' => $tempo['tcd']);

				}
			}
			// 登録用の変数セット
			$tourokuData = [
				'patternCd' => $data['hidPatternCd'],
				'selectMode' => $data['hidSelectMode'] ?? 0,
				'patternName' => $data['apstrPatternName'],
				'kubun' => $data['comType'],
				'toukousakiList' => array_unique($tourokuList, SORT_REGULAR)
			];
			if($comType == UserType::HONBU) {	// 企業本部
				$tourokuData['selectMode'] = 0;
			} else if($comType == UserType::TENPO) {	// 企業店舗
				$tourokuData['selectMode'] = 1;
			} else if($comType == UserType::SHIIRE) {	// 仕入先
				$tourokuData['selectMode'] = 2;
			} else if($comType == UserType::MAKER) {	// メーカー
				$tourokuData['selectMode'] = 3;
			}
			$dao = new BbsDao($this);
			$this->getConn()->beginTransaction();
			try {
				$data['hidPatternCd'] = $dao->patternTourokuInsertPattern($tourokuData);

				$this->getConn()->commit();

			} catch (AspitException $e) {
				$this->getConn()->rollback();
				$this->set('resultMessage', $e->getMessage());
				$this->viewBuilder()->setTemplate('error_pattern_touroku');
			}
			// 登録時は、投稿先パターンCDを返す
			$this->viewBuilder()->autoLayout(false);
			$this->autoRender = false;
			$this->response->charset('UTF-8');
			$this->response->type('json');
			$this->response->body(json_encode(array('patternCd' => $data['hidPatternCd'])));
			return;
		} else {
			// 初期表示

			// JSONのdecode
			$toukousakiData = json_decode($data['hidToukouList'], true);
			// 投稿先リストの再設定
			$tempoList = $toukousakiData['tempos'];
			$cdList = $toukousakiData['cds'];

			// 投稿先パターン名称
			$data['apstrPatternName'] = $data['hidPatternName'];

			// 総件数を保持
			$data['hidLayer2DataCount'] = count($tempoList);
			// 表示件数によって投稿先の1ページを切り抜く
			$from = $data["hidLayer2DispNum"] * (($data["hidLayer2MovePage"] ?? 1) -1);
			$toukousakiList = array_slice($tempoList, $from, $data["hidLayer2DispNum"]);
			// 最大ページを算出
			$data['hidLayer2MaxPage'] = floor((count($tempoList)-1) / (int)$data['hidLayer2DispNum']) + 1;

			// 上位のリスト作成
			$gyoutaiList = array();
			$i = 0;
			foreach($toukousakiList as $key => $val){
				$gyoutaiList[$val['kbn'].'-'.$val['cd']] = array('KUBUN' => $val['kbn'],
													'NM' => $val['nm']);
				$i++;
			}
		}

		$this->set(compact('data', 'toukousakiList', 'gyoutaiList', 'cdList', 'comType'));
	}

	/**
	 * 社外掲示板投稿先パターン修正画面(ajax専用)
	 * @throws BadRequestException
	 */
	function patternTeisei(){
		if(!$this->request->is('ajax')) {
			throw new BadRequestException();
		}
		$this->logger->debug('社外掲示板：投稿先パターン修正');
		$this->logger->debug('BbsController->patternTeisei：社外掲示板：投稿先パターン修正');

		$data = $this->request->getData();
		$data += [
			// パラメータ設定
			'hidMotoGamen' => $data['hidMotoGamen'] ?? 1,				// 呼出し元画面、0:登録、1:パターン修正
			'hidLayer3DispNum' => $data['hidLayer3DispNum'] ?? 10, 		// 表示件数
			'hidLayer3DataCount' => $data['hidLayer3DataCount'] ?? 1,	// データ件数
			'hidLayer3MovePage' => $data['hidLayer3MovePage'] ?? 1,		// ページ番号
			'hidLayer3MaxPage' => $data['hidLayer3MaxPage'] ?? 1,		// 最大ページ番号
			'hidLayerPhase' => $data['hidLayerPhase'] ?? 0,				// フェーズ、0:初期表示、1:登録、2:削除、3:修正
			'hidPatternName' => $data['hidPatternName']	?? '',			// 投稿先パターン名称
			'hidPatternCd' => $data['hidPatternCd']	?? '00000000'		// 投稿先パターンCD
		];

		$comType = $this->getAspitSession()->logonUserType();
		$data['comType'] = $comType;
		//ログイン企業区分の設定
		If ($data['comType'] == UserType::TENPO) {
			//企業店舗ログイン時は企業本部ログインと同じ区分にする
			$data['comType'] = UserType::HONBU;
		}

		if ($data['hidLayerPhase'] == '3') {
			// パターン修正
			// JSONのdecode
			$toukousakiData = json_decode($data['hidTeiseiList'], true);
			$cdList = array_column($toukousakiData['cds'], 'cd');	// 上位のチェック済みリスト
			$tempoList = $toukousakiData['tempos'];
			foreach($tempoList as $tempo) {
				if (in_array($tempo['kbn'].'-'.$tempo['cd'], $cdList)) {
					if ($tempo['kbn'] == 6) {
						$tourokuList[] = array(
							'cd' => $tempo['cd'],
							'kbn' => $tempo['kbn'],
							'tcd' => 0);
					} else  {
						$tourokuList[] = array(
							'cd' => $tempo['cd'],
							'kbn' => $tempo['kbn'],
							'tcd' => 99999);
					}
				} else {
					// 上位のチェック無しデータ
					$tourokuList[] = array(
						'cd' => $tempo['cd'],
						'kbn' => $tempo['kbn'],
						'tcd' => $tempo['tcd']);

				}
			}
			// 修正用の変数セット
			$teiseiData = [
				'patternCd' => $data['hidPatternCd'],
				'selectMode' => $data['hidSelectMode'] ?? 0,
				'patternName' => $data['apstrPatternName'],
				'kubun' => $data['comType'],
				'toukousakiList' => array_unique($tourokuList, SORT_REGULAR)
			];

			$dao = new BbsDao($this);
			$this->getConn()->beginTransaction();
			try {
				$dao->patternTeiseiUpdatePattern($teiseiData);

				$this->getConn()->commit();

			} catch (AspitException $e) {
				$this->getConn()->rollback();
				$this->set('resultMessage', $e->getMessage());
				$this->viewBuilder()->setTemplate('error_pattern_teisei');
			}
			// 修正時は、投稿先パターンCDを返す
			$this->viewBuilder()->autoLayout(false);
			$this->autoRender = false;
			$this->response->charset('UTF-8');
			$this->response->type('json');
			$this->response->body(json_encode(array('patternCd' => $data['hidPatternCd'])));
			return;
		} elseif ($data['hidLayerPhase'] == '2') {
			// 削除
			$sakujoData = [
				'patternCd' => $data['hidPatternCd']
			];

			$dao = new BbsDao($this);
			$this->getConn()->beginTransaction();
			try {
				$dao->patternTeiseiDeletePattern($sakujoData);

				$this->getConn()->commit();

			} catch (AspitException $e) {
				$this->getConn()->rollback();
				$this->set('resultMessage', $e->getMessage());
				$this->viewBuilder()->setTemplate('error_pattern_teisei');
			}
		} else {
			// 初期表示
			if ($data['hidLayerPhase'] == '4') {
				// 投稿先選択画面より
				// JSONのdecode
				$toukousakiData = json_decode($data['hidTeiseiList'], true);
				// 投稿先リストの再設定
				$tempoList = $toukousakiData['tempos'];
				$cdList = $toukousakiData['cds'];
			} else {
				// 登録/訂正画面より(パターン修正)
				$kensakuData['patternCd'] = $data['hidPatternCd'];
				$dao = new BbsDao($this);
				$toukousakis = $dao->kensakuSelectPattern($kensakuData);
				$cdList = [];
				foreach($toukousakis as $key => $val){
					$tempoList[] = array(
						'cd' => $val['投稿先企業CD'],
						'nm' => $val['企業名称'],
						'kbn' => $val['投稿先企業区分'],
						'tcd' => $val['投稿先店舗CD'],
						'tnm' => $val['店舗名称']
					);
					if ($val['全ﾌﾗｸﾞ'] == 1) {
						$cdList[] = array(
							'cd' => $val['投稿先企業区分'].'-'.$val['投稿先企業CD'],
							'nm' => $val['企業名称']);
					} else if($val['投稿先企業区分'] == 6) {
						$cdList[] = array(
							'cd' => $val['投稿先企業区分'].'-'.$val['投稿先企業CD'],
							'nm' => $val['企業名称']);
					}
				}
				$toukousakiData['cds'] =  array_merge(array_unique($cdList, SORT_REGULAR));
				$toukousakiData['tempos'] = $tempoList;
				$data['hidTeiseiList'] = json_encode($toukousakiData, JSON_NUMERIC_CHECK);
			}
			// 投稿先パターン名称
			$data['apstrPatternName'] = $data['hidPatternName'];

			// 総件数を保持
			$data['hidLayer3DataCount'] = count($tempoList);
			// 表示件数によって投稿先の1ページを切り抜く
			$from = $data["hidLayer3DispNum"] * (($data["hidLayer3MovePage"] ?? 1) -1);
			$toukousakiList = array_slice($tempoList, $from, $data["hidLayer3DispNum"]);
			// 最大ページを算出
			$data['hidLayer3MaxPage'] = floor((count($tempoList)-1) / (int)$data['hidLayer3DispNum']) + 1;

			// 上位のリスト作成
			$gyoutaiList = array();
			$i = 0;
			foreach($toukousakiList as $key => $val){
				$gyoutaiList[$val['kbn'].'-'.$val['cd']] = array('KUBUN' => $val['kbn'],
													'NM' => $val['nm']);
				$i++;
			}
		}

		$this->set(compact('data', 'toukousakiList', 'gyoutaiList', 'cdList', 'comType'));
	}
}
