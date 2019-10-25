<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Portal;

use App\Common\Enum\UserType;
use App\Common\Exception\AspitException;
use App\Common\Exception\UnauthorizedAccessException;
use App\Common\Item\AspitSession;
use App\Common\Utility\AspitPath;
use App\Common\Utility\Portal\PortalUtilTrait;

use App\Controller\Portal\Dao\Inf\InfDao;
use Cake\Network\Exception\BadRequestException;



/**
 * ASPITからのお知らせコントローラ
 *
 * PHP版の暫定版。
 * URL:/ASPIT_BASE/Inf と対応
 *
 * @category Controller
 */
class InfController extends BaseAspitPortalController
{
	/** 画面Revision。 */
	const REVISION = '17.8.7';
	/**
	 * 初期処理
	 */
	public function initialize()
	{
		//・BaseAspitPortalControllerの処理を呼ぶ
		parent::initialize();
		//画面Revisionの設定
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
		$this->viewBuilder()->setClassName('AspitPortalInf');
	}

	/**
	 * 初期表示処理
	 *
	 * URL:/ASPIT_BASE/inf/index で呼ばれる
	 */
	public function index()
	{
		$this->logger->debug('ASPITからのお知らせ画面初期検索画面表示');
		$this->logger->debug('InfController->index：初期検索画面表示');
		//・ポータル基盤コントローラーの初期表示用処理を呼ぶ
		//（ポータル基盤変数初期化・AspitInfViewとaspit_infレイアウトの指定）
		$this->initializeForPortalIndex('ASPITからのお知らせ');

		$apintErrCD = "";
		// 初期化処理
		$data = $this->request->getData();
		$data += [
			'selHyoujiKensuList' => '10',
			'selCategory' => '0',
			'selToukoutaishou' => '0',
			'txtKeyword' => '',
			'rdoAndOr' => '0',
			'chkTitle' => '1',
			'chkNaiyou' => "0",
			'selKeisaiFrom_Y' => date('Y'),
			'selKeisaiFrom_M' => date('m'),
			'selKeisaiFrom_D' => date('d'),
			'selKeisaiTo_Y' => date('Y'),
			'selKeisaiTo_M' => date('m'),
			'selKeisaiTo_D' => date('d'),
			'rdoTemp' => '2',
			'chkJuyo' => '0',
			'chkExtraSearch' => '0',
			'hidPhase' => '',
			'hidKensakuFlg' => '',
			'hidListPhase' => '',
			'hidHoziJouken' => '',
			'hidHoziKensu' => '10',
			'hidHoziCategory' => '0',
			'hidHoziToukouTaishou' => '',
			'hidHoziKeyword' => '',
			'hidHoziAndOr' => '1',
			'hidHoziDateFromY' => '',
			'hidHoziDateFromM' => '',
			'hidHoziDateFromD' => '',
			'hidHoziDateToY' => '',
			'hidHoziDateToM' => '',
			'hidHoziDateToD' => '',
			'hidHoziTemp' => '2',
			'hidHoziJuyo' => '0',
			'hidHoziSentaku' => '',
			'hidKensakuHoukou' => '',
			'hidRcdNumber' => 0,
			'ref' => $data['ref'] ?? [],
		];
		$this->request = $this->request->withParsedBody($data);

		$refParam = [
			'selHyoujiKensuList' => $data['selHyoujiKensuList'],
			'selCategory' => $data['selCategory'],
			'selToukoutaishou' => $data['selToukoutaishou'],
			'txtKeyword' => $data['txtKeyword'],
			'rdoAndOr' => $data['rdoAndOr'],
			'chkTitle' => $data['chkTitle'],
			'chkNaiyou' => $data['chkNaiyou'],
			'selKeisaiFrom_Y' => $data['selKeisaiFrom_Y'],
			'selKeisaiFrom_M' => $data['selKeisaiFrom_M'],
			'selKeisaiFrom_D' => $data['selKeisaiFrom_D'],
			'selKeisaiTo_Y' => $data['selKeisaiTo_Y'],
			'selKeisaiTo_M' => $data['selKeisaiTo_M'],
			'selKeisaiTo_D' => $data['selKeisaiTo_D'],
			'rdoTemp' => $data['rdoTemp'],
			'chkJuyo' => $data['chkJuyo'],
		];

		$refDataArray = [];
		if($data['chkExtraSearch']){
			$refDataArray = $data['ref'];
			$refDataArray[] = $refParam;
		}else{
			$refDataArray = [$refParam];
		}
		$data['hidHoziTemp'] = $data['rdoTemp'];
		$data['hidHoziJuyo'] = $data['chkJuyo'];

		$dao = new InfDao($this);
		// お知らせ全件数取得
		$apintOmCount = $dao->indexGetOshiraseListCount($data);
		// お知らせ取得
		$aparrOmData = $dao->indexGetOshiraseListData($data);
		// ページ数
		$iniRcd = $data['hidRcdNumber'];
		$apintNowPage = ($data['hidRcdNumber'] / $data['hidHoziKensu']) + 1;

		if ($apintOmCount < $data['hidHoziKensu']) {
			$apintMaxPage = 1;
		} else {
			$apintMaxPage = ceil(($apintOmCount / $data['hidHoziKensu']));
		}
		if ($apintOmCount > ($apintNowPage * $data['hidHoziKensu'])) {
			$data['hidRcdNumber'] = $apintNowPage * $data['hidHoziKensu'];
		}

		// お知らせｶﾃｺﾞﾘマスタ情報取得
		$aparrCategoryData = $dao->commonGetCategoryData();

		if ($data['chkExtraSearch'] == '1') {
			$data['hidPhase'] == '';
		}

		// 検索部の掲載日の年の範囲
		$minYear = date_create(date('Y'))->modify('-2 year')->format('Y');
		$maxYear = date_create(date('Y'))->modify('+1 year')->format('Y');
		$this->addJsNumberParameter('MIN_YEAR', $minYear);
		$this->addJsNumberParameter('MAX_YEAR', $maxYear);

		$this->set(compact( 'data',
			'aparrOmData',
			'aparrCategoryData',
			'apintOmCount',
			'apintNowPage',
			'apintMaxPage',
			'refDataArray',
			'iniRcd',
			'minYear',
			'maxYear'
			));
	}

	/**
	 * 投稿画面
	 *
	 * URL:/ASPIT_BASE/inf/toukou で呼ばれる
	 */
	public function toukou()
	{
		$this->logger->debug('ASPITからのお知らせ画面：投稿画面');
		$this->logger->debug('InfController->toukou：投稿画面');

		$this->initializeForPortalIndex('ASPITからのお知らせ');

		if(!in_array($this->getAspitSession()->logonUserType(), [UserType::ASPIT])){
			$portalUrl = AspitPath::getPortalUrl($this->Cookie->read($this->AspitAuth::COOKIE_LOGON_PAGE_TYPE));
			throw new UnauthorizedAccessException($portalUrl);
		}
		$agstrOshirase = array();
		$data = $this->request->getData()
		+ [
			'hidPhase' => 0,
			'hidKensakuFlg' => 0,
			'hidSessionId' => '',
			'hidCreateDate' => date("Y/m/d H:i:s"),
			'hidListPhase' => '',
			'hidHoziJouken' => '',
			'hidHoziKensu' => 10,
			'hidHoziCategory' => 0,
			'hidHoziToukouTaishou' => '',
			'hidHoziKeyword' => '',
			'hidHoziAndOr' => 1,
			'hidHoziDateFromY' => '',
			'hidHoziDateFromM' => '',
			'hidHoziDateFromD' => '',
			'hidHoziDateToY' => '',
			'hidHoziDateToM' => '',
			'hidHoziDateToD' => '',
			'hidHoziTemp' => 2,
			'hidHoziJuyo' => 0,
			'hidHoziSentaku' => '',
			'hidKensakuHoukou' => '',
			'hidRcdNumber' => 0,
			'hidDtlFlg' => '',
			'hidSetteiFlg' => '',
			'hidChangeFlg' => '',
			'hidCategoryNm' => '',
			'hidFileRealOld' => '',
			'chkJuyo' => '',
			'chkJuyo2' => '',
			'chkPopupDisp' => '',
			'selCategory' => '',
			'selToukoutaishou' => '',
			'selHyoujiKensuList' => '',
			'txtTitle' => '',
			'txtGaiyou' => '',
			'txtKeyword' => '',
			'rdoAndOr' => 0,
			'txtNaiyou' => '',
			'chkSoushin' => '',
			'chkGaishoku' => '1',
			'chkTorihikisaki' => '1',
			'chkMaker' => '1',
			'chkGaishokuHonbu' => '1',
			'chkGaishokuTenpo' => '1',
			'chkTorihikisakiEigyo' => '1',
			'chkKeyGaishoku' => '0',
			'chkKeyTenpo' => '0',
			'chkKeyUser' => '0',
			'chkTitle' => '',
			'chkNaiyou' => '',
			'chkExtraSearch' => 0,
			'rdoTemp' => '',
			'rdoAndOr3' => '1',
			'rdoAndOr4' => '1',
			'rdoAndOr5' => '1',
			'fileName' => ''
		];

		// 投稿番号
		$data['hidToukouNo'] = !empty($data['hidToukouNo']) ? $data['hidToukouNo'] : "";
		// TOP明細からの遷移 （getパラメータ）
		// $data['hidDtlFlg'] = !empty($data['hidDtlFlg']) ? $data['hidDtlFlg'] : "";
		// セッションID
		$aspitSession = new AspitSession($this->request->session());
		$aspitId = $aspitSession->aspitId();
		$data['hidSessionId'] = substr($aspitId, 0, 20);
		// システム日付取得(初期値）
		//$date = new DateTime();
		//$agstrCreateDate = $date->format('Y/m/d H:i:s');
		$date = date_create();
		$agstrCreateDate = date('Y/m/d H:i:s');
		$nowDate = date('Y/m/d', strtotime($agstrCreateDate));
		$data['selToukouKikanFrom_Y'] = date('Y', strtotime($agstrCreateDate));
		$data['selToukouKikanFrom_M'] = date('m', strtotime($agstrCreateDate));
		$data['selToukouKikanFrom_D'] = date('d', strtotime($agstrCreateDate));

		// システム日付 + 1ヶ月 - 1日取得
		$agstrCreateDate2 = $date->modify('+1 months')->modify('-1 days')->format('Y/m/d H:i:s');
		$data['selToukouKikanTo_Y'] = date('Y', strtotime($agstrCreateDate2));
		$data['selToukouKikanTo_M'] = date('m', strtotime($agstrCreateDate2));
		$data['selToukouKikanTo_D'] = date('d', strtotime($agstrCreateDate2));

		// 保持条件取得:保持条件はなくす
		//$agstrHoziJouken = $data['hidHoziJouken'];
		$agintShokiFlg = 0; // 修正初期モードではない

		$dao = new InfDao($this);
		// フェーズにより処理を分岐
		switch($data['hidPhase']){
			case 1: // 修正
				// WMポータル投稿先の登録
				$this->getConn()->beginTransaction();
				try {
					$dao->toukouInsToukousakiWk($data['hidToukouNo'], $data['hidCreateDate']);
					//更新成功
					$this->getConn()->commit();
					$resultCode = 0;
					$resultMessage = $this->getMessage(CODE_INSERT_SUCCESSFUL);
				} catch (AspitException $e) {
					$this->getConn()->rollback();
					$resultCode = $e->getCode();
					$resultMessage = $e->getMessage();
					$this->logger->error('InfController->insert：dao->fInsToukousakiWk失敗：' . strval($e));
				}
				// WM_ファイルアップロードの登録
				$this->getConn()->beginTransaction();
				try {
					$dao->toukouInsFileUploadWk($data['hidToukouNo'], $data['hidCreateDate']);
					//更新成功
					$this->getConn()->commit();
					$resultCode = 0;
					$resultMessage = $this->getMessage(CODE_INSERT_SUCCESSFUL);
				} catch (AspitException $e) {
					$this->getConn()->rollback();
					$resultCode = $e->getCode();
					$resultMessage = $e->getMessage();
					$this->logger->error('InfController->insert：dao->afInsFileUploadWk失敗：' . strval($e));
				}
				// お知らせ情報取得
				$agstrOshirase = $dao->commonGetOshiraseMeisaiData($data['hidToukouNo']);
				//ファイル名1Kとファイル名1をtrim
				$agstrOshirase['ﾌｧｲﾙ名1K'] = trim($agstrOshirase['ﾌｧｲﾙ名1K']);
				$agstrOshirase['ﾌｧｲﾙ名1'] = trim($agstrOshirase['ﾌｧｲﾙ名1']);
				$afGetWKUploadFileData['file'] = $agstrOshirase['ﾌｧｲﾙ名1K'];
				$data['chkJuyo2'] = $agstrOshirase['重要ﾌﾗｸﾞ'];
				$data['chkPopupDisp'] = $agstrOshirase['ﾎﾟｯﾌﾟｱｯﾌﾟﾌﾗｸﾞ'];
				$data['selToukoutaishou'] = $agstrOshirase['投稿対象区分'];
				$data['chkSoushin'] = $agstrOshirase['ﾒｰﾙ送信ﾌﾗｸﾞ'];
				$data['txtEmail'] = $agstrOshirase['ﾒｰﾙｱﾄﾞﾚｽ'];

				$data['selToukouKikanFrom_Y'] = date('Y', strtotime($agstrOshirase['掲載開始日']));
				$data['selToukouKikanFrom_M'] = date('m', strtotime($agstrOshirase['掲載開始日']));
				$data['selToukouKikanFrom_D'] = date('d', strtotime($agstrOshirase['掲載開始日']));

				$data['selToukouKikanTo_Y'] = date('Y', strtotime($agstrOshirase['掲載終了日']));
				$data['selToukouKikanTo_M'] = date('m', strtotime($agstrOshirase['掲載終了日']));
				$data['selToukouKikanTo_D'] = date('d', strtotime($agstrOshirase['掲載終了日']));

				$data['hidSetteiFlg'] = '1';
				$agintShokiFlg = 1;
				break;
			case 2:  //添付ファイル削除
				$agstrCreateDate = $data['hidCreateDate'];
				$dao->commonDeleteUploadFileData($agstrCreateDate);
				$afGetWKUploadFileData['file'] = "";
				break;
			case 4: // 確認からの戻り
			case 5:
				// システム日付
				$agstrCreateDate = $data['hidCreateDate'];
 				$data['selToukouKikanFrom_Y'] = $data['hidToukouKikanYFrom'];
 				$data['selToukouKikanFrom_M'] = $data['hidToukouKikanMFrom'];
 				$data['selToukouKikanFrom_D'] = $data['hidToukouKikanDFrom'];
 				$data['selToukouKikanTo_Y'] = $data['hidToukouKikanYTo'];
 				$data['selToukouKikanTo_M'] = $data['hidToukouKikanMTo'];
 				$data['selToukouKikanTo_D'] = $data['hidToukouKikanDTo'];
				$data['txtTitle'] = $data['hidTitle'];
				$data['txtGaiyou'] = $data['hidGaiyou'];
				$data['txtNaiyou'] = $data['hidNaiyou'];
				$data['txtEmail'] = $data['hidEMail'];
				$data['selCategory'] = $data['hidCategoryCd'];
				$data['chkJuyo'] = $data['hidJuyo'];
				$data['chkPopupDisp'] = $data['hidPopupDisp'];
				$data['chkSoushin'] = $data['hidSoushin'];
				$data['filSansho'] = $data['hidFileNmOld'];
				if($data['hidPhase'] == 5){
					$data['hidPhase'] = 1; // 更新モード
				} else {
					$data['hidPhase'] = 0; // 登録モード
				}
				$agstrOshirase['重要ﾌﾗｸﾞ'] = $data['chkJuyo2'];
				$agstrOshirase['ﾎﾟｯﾌﾟｱｯﾌﾟﾌﾗｸﾞ'] = $data['chkPopupDisp'];
				$agstrOshirase['ﾒｰﾙ送信ﾌﾗｸﾞ'] = $data['chkSoushin'];
				$afGetWKUploadFileData['file'] = $data['fileName'];
				$data['hidSetteiFlg'] = '1';
				break;
			case 6: // 複写
				$agstrSessionIDBefore = $aspitId;
				// システム日付
				$toukouCdBefore = $data['hidToukouNo'];
				$data['hidToukouNo'] = '';
				$data['selToukouKikanFrom_Y'] = $data['selToukouKikanFrom_Y'];
				$data['selToukouKikanFrom_M'] = $data['selToukouKikanFrom_M'];
				$data['selToukouKikanFrom_D'] = $data['selToukouKikanFrom_D'];
				$data['selToukouKikanTo_Y'] = $data['selToukouKikanTo_Y'];
				$data['selToukouKikanTo_M'] = $data['selToukouKikanTo_M'];
				$data['selToukouKikanTo_D'] = $data['selToukouKikanTo_D'];
				$data['hidSetteiFlg'] = '1';
				$agstrOshirase['ﾀｲﾄﾙ'] = $data['txtTitle'];
				$agstrOshirase['ｻﾌﾞﾀｲﾄﾙ'] = $data['txtGaiyou'];
				$agstrOshirase['内容'] = $data['txtNaiyou'];
				$agstrOshirase['ﾒｰﾙｱﾄﾞﾚｽ'] = $data['txtEmail'];
				$agstrOshirase['ｶﾃｺﾞﾘCD'] = $data['hidCategory'];
				$agstrOshirase['重要ﾌﾗｸﾞ'] = $data['chkJuyo2'];
				$agstrOshirase['ﾎﾟｯﾌﾟｱｯﾌﾟﾌﾗｸﾞ'] = $data['chkPopupDisp'];
				$agstrOshirase['ﾒｰﾙ送信ﾌﾗｸﾞ'] = $data['hidSoushin'];
				$agstrOshirase['投稿対象区分'] = $data['selToukoutaishou'];
				$agstrOshirase['ｶﾃｺﾞﾘ名称'] = $data['hidCategoryNm'];
				$agstrOshirase['ﾌｧｲﾙ名1K'] = "";
				$agstrOshirase['ﾌｧｲﾙ名1'] = "";
				$afGetWKUploadFileData['file'] = "";
				// WMﾎﾟｰﾀﾙ投稿先の登録
				$this->getConn()->beginTransaction();
				try {
					$toukouTaishou = $data['selToukoutaishou'];
					$dao->toukouInsToukousakiWk($toukouCdBefore, $agstrCreateDate);
					//登録成功
					$this->getConn()->commit();
					$resultCode = 0;
					$resultMessage = $this->getMessage(CODE_INSERT_SUCCESSFUL);
				} catch (AspitException $e) {
					$this->getConn()->rollback();
					$resultCode = $e->getCode();
					$resultMessage = $e->getMessage();
					$this->logger->error('InfController->insert：dao->afInsToukousakiWk2失敗：' . strval($e));
				}
				break;
			default: // 新規
				// ログインユーザアドレス情報取得
				$agstrUserAdress = $dao->toukouGetUserAdressData();
				// お知らせ情報配列セット
				$agstrOshirase['掲載開始日'] = "";
				$agstrOshirase['掲載終了日'] = "";
				$agstrOshirase['ﾀｲﾄﾙ'] = "";
				$agstrOshirase['ｻﾌﾞﾀｲﾄﾙ'] = "";
				$agstrOshirase['内容'] = "";
				$agstrOshirase['ﾒｰﾙｱﾄﾞﾚｽ'] = !empty($agstrUserAdress['ﾒｰﾙｱﾄﾞﾚｽ']) ? $agstrUserAdress['ﾒｰﾙｱﾄﾞﾚｽ'] : "";
				$data['txtEmail'] = $agstrOshirase['ﾒｰﾙｱﾄﾞﾚｽ'];
				$agstrOshirase['ｶﾃｺﾞﾘCD'] = 0;
				$agstrOshirase['重要ﾌﾗｸﾞ'] = 0;
				$agstrOshirase['ﾎﾟｯﾌﾟｱｯﾌﾟﾌﾗｸﾞ'] = 0;
				$agstrOshirase['ﾒｰﾙ送信ﾌﾗｸﾞ'] = 0;
				$agstrOshirase['投稿対象区分'] = 0;
				$agstrOshirase['ｶﾃｺﾞﾘ名称'] = "";
				$agstrOshirase['ﾌｧｲﾙ名1K'] = "";
				$agstrOshirase['ﾌｧｲﾙ名1'] = "";
				$afGetWKUploadFileData['file'] = '';
				break;
		}
		$this->request = $this->request->withParsedBody($data);
		// お知らせｶﾃｺﾞﾘマスタ情報取得
		$agstrCategory = $dao->commonGetCategoryData();

		// 投稿先件数取得
		$toukousakiKensu = 0;
		$commonGetToukousakiKensu = $dao->commonGetToukousakiKensu($agstrCreateDate);
		if (isset($commonGetToukousakiKensu[0]['投稿対象区分件数'])) {
			$toukousakiKensu = $commonGetToukousakiKensu[0]['投稿対象区分件数'];
		}

		// 投稿期間の年の範囲
		$minYear = date_create(date('Y'))->modify('-2 year')->format('Y');
		$maxYear = date_create(date('Y'))->modify('+1 year')->format('Y');
		$this->addJsNumberParameter('MIN_YEAR', $minYear);
		$this->addJsNumberParameter('MAX_YEAR', $maxYear);

		$this->set(compact('data',
							'agstrCategory',
							'agstrOshirase',
							'agstrCreateDate',
							'agstrCreateDate2',
							'agstrUserAdress',
							'agintShokiFlg',
							'toukousakiKensu',
							'nowDate',
							'afGetWKUploadFileData',
							'minYear',
							'maxYear'));
	}

	/**
	 * 明細画面
	 *
	 * URL:/ASPIT_BASE/inf/meisai で呼ばれる
	 */
	public function meisai()
	{
		$this->logger->debug('ASPITからのお知らせ明細画面読み込み');
		$this->logger->debug('InfController->meisai：明細画面表示');

		$this->initializeForPortalIndex('ASPITからのお知らせ');
 		$data = $this->request->getData()
		+ [
			'hidDtlFlg' => '0',
			'hidToukouNo' => '',
			'hidPhase' => '',
			'selHyoujiKensuList' => '',
			'selCategory' => '',
			'selToukoutaishou' => '',
			'txtKeyword' => '',
			'rdoAndOr' => '',
			'chkTitle' => '',
			'chkNaiyou' => '',
			'selKeisaiFrom_Y' => '',
			'selKeisaiFrom_M' => '',
			'selKeisaiFrom_D' => '',
			'selKeisaiTo_Y' => '',
			'selKeisaiTo_M' => '',
			'selKeisaiTo_D' => '',
			'rdoTemp' => '',
			'chkJuyo' => '',
			'chkExtraSearch' => '',
			'hidFileRealOld' => '',
			'hidKensakuHoukou' => '',
			'hidKensakuFlg' => '',
			'hidListPhase' => '',
			'hidHoziSentaku' => '',
			'hidRcdNumber' => '0'
		];

		$agstrPhase = $data['hidPhase'];
		// 保持条件は使わない方向・・
		//$agstrHoziJouken = !empty($data['hidHoziJouken']) ? str_replace("％", "%", $data['hidHoziJouken']) : "";

		// TOP画面表示のASPITからお知らせからの遷移
		if($data['hidDtlFlg']==""){
			$queryData = $this->request->getQuery()
			+ [
				'hidDtlFlg' => '',
			];
			if($queryData['hidDtlFlg']!=""){
				$agstrPhase = 1;
				$data['hidDtlFlg'] = $queryData['hidDtlFlg'];
				$data['hidToukouNo'] = $queryData['hidToukouNo'];
			}
		}
		$agstrToukouNumber = $data['hidToukouNo'];

		$dao = new InfDao($this);
		switch($agstrPhase){
			case 1: // 一覧からの遷移
			case 3: // 次へ・前へ
				// お知らせマスタ情報取得
				$afGetOshiraseData = $dao->commonGetOshiraseMeisaiData($agstrToukouNumber);
				// お知らせマスタ情報（ファイル）
				$meisaiGetOshiraseFileData = $dao->meisaiGetOshiraseFileData($agstrToukouNumber);
				if ($meisaiGetOshiraseFileData['ファイル名1K'] != "") {
					$data['hidFileRealOld'] = $meisaiGetOshiraseFileData['ファイル名1K'];
				}
				// 投稿先情報取得
				$meisaiGetDataToukousaki = $dao->meisaiGetDataToukousaki($agstrToukouNumber, $afGetOshiraseData);
				// 投稿番号配列取得
				$meisaiGetToukouNo = $dao->meisaiGetToukouNo($data);
				break;
			case 2: // 削除
				// お知らせマスタ情報取得
				$afGetOshiraseData = $dao->commonGetOshiraseMeisaiData($agstrToukouNumber);
				// お知らせマスタ情報（ファイル）
				$meisaiGetOshiraseFileData = $dao->meisaiGetOshiraseFileData($agstrToukouNumber);
				// 投稿先情報取得
				$meisaiGetDataToukousaki = $dao->meisaiGetDataToukousaki($agstrToukouNumber, $afGetOshiraseData);
				// 投稿番号配列取得
				$meisaiGetToukouNo = $dao->meisaiGetToukouNo($data);

				// お知らせデータ削除処理
				$this->logger->debug('InfController->meisai：[ASPITからのお知らせ]お知らせデータ削除処理');
				$this->getConn()->beginTransaction();
				try {
					$dao->meisaiDeleteOshiraseData($agstrToukouNumber);
					//更新成功
					$this->getConn()->commit();
					$resultCode = 0;
					$resultMessage = $this->getMessage(CODE_DELETE_SUCCESSFUL);
					//結果返却
					$procType = '2';
					return $this->redirect(['controller' => 'Inf', 'action' => 'kanryo', $procType]);
				} catch (AspitException $e) {
					$this->getConn()->rollback();
					$resultCode = $e->getCode();
					$resultMessage = $e->getMessage();
					$this->logger->error('InfController->delete：dao->meisaiDeleteOshiraseData失敗：' . strval($e));
					$this->set(compact('resultMessage'));
				}
				break;
			default:
				return $this->redirect(['controller' => 'Inf', 'action' => 'index']);
				break;
		}

		//結果返却
		$this->set(compact('agstrPhase',
							'agstrToukouNumber',
							'afGetOshiraseData',
							'meisaiGetOshiraseFileData',
							'meisaiGetDataToukousaki',
							'meisaiGetToukouNo',
							'data'));

	}

	/**
	 * 確認画面
	 *
	 * URL:/ASPIT_BASE/inf/kakunin で呼ばれる
	 */
	public function kakunin()
	{
		$this->logger->debug('ASPITからのお知らせ確認画面読み込み');
		$this->logger->debug('InfController->kakunin：確認画面表示');

		$this->initializeForPortalIndex('ASPITからのお知らせ');

		if(!in_array($this->getAspitSession()->logonUserType(), [UserType::ASPIT])){
			$portalUrl = AspitPath::getPortalUrl($this->Cookie->read($this->AspitAuth::COOKIE_LOGON_PAGE_TYPE));
			throw new UnauthorizedAccessException($portalUrl);
		}

		$data = $this->request->getData()
		+ [
			'selKeisaiFrom_Y' => '',
			'selKeisaiFrom_M' => '',
			'selKeisaiFrom_D' => '',
			'selKeisaiTo_Y' => '',
			'selKeisaiTo_M' => '',
			'selKeisaiTo_D' => '',
			'fileName' => '',
			'hidFileRealOld' => '',
			'chkJuyo2' => '0',
			'chkPopupDisp' => '0',
			'chkSoushin' => '0',
			'fileInput' => '',
		];

		//アップロードファイルを登録する
/* 		if ($data['hidPhase'] == 1 && $data['fileInput']['tmp_name'] != "") {
			$afGetWKUploadFileData = $this->fileupload();
			$data['hidFileRealOld'] = $afGetWKUploadFileData['file'];
		} */

		$aspitSession = new AspitSession($this->request->session());
		$aspitId = $aspitSession->aspitId();
		// $agStrSessionId = $data['hidSessionId']; // セッションIDは持ち回りしない方向
		$agStrCreateDate = $data['hidCreateDate'];
		$agStrToukoutaishou = $data['selToukoutaishou'];
		$dao = new InfDao($this);
		// ワークデータの取得
		$afWKDataToukousaki = $dao->kakuninGetWKDataToukousaki($agStrToukoutaishou, $agStrCreateDate);

		// fileNameをPOSTせず				$data['fileData'] = $dao->fileDownloadGetWmFile($data['hidCreateDate']);
		//		で取得
		// 取得関数↓とcommonGetWmFileNameと間違えてる？
		//		$data['fileName'] = $dao->fileDownloadGetWmFile($data['hidCreateDate']);
		//$file = $dao->commonGetWmFileName($data['hidCreateDate']);

		/** fileNameをPOSTするかたちに修正 **/
		$afWKDataFileUpload = array();
		if($data['fileName'] != ""){
			$afWKDataFileUpload = $dao->commonGetWmFileName($agStrCreateDate);
		}
		// 新ファイル形式の場合
		$afWKDataFileUpload += [
			'agstrImageFlg' => 0,
			'agstrPdfFlg' => 0
		];

		// 登録更新処理
		$resultMessage = "";
		if(in_array($data['hidPhase'], [2,3,4,5])){
			$data['chkSoushin'] = $data['hidSoushin'];

			$this->getConn()->beginTransaction();
			$addressSql = "";

			try{
				if($data['hidSoushin'] == 1){
					$addressSql = $dao->kakuninMailSend($data);
				}
			}catch (AspitException $e){
				$this->logger->error('InfController->delete：dao->kakuninMailSend失敗：' . strval($e));
				$resultMessage = $e->getMessage();
				$this->set(compact('resultMessage', 'data'));
				return;
			}
			try{
				$dao->kakuninInsert($data, $addressSql);
				$this->getConn()->commit();
				$resultMessage = $this->getMessage(CODE_INSERT_SUCCESSFUL);
				if($data['hidPhase']=="2"){
					$procType = '0';
				} else {
					$procType = '1';
				}
				return $this->redirect(['controller' => 'Inf', 'action' => 'kanryo', $procType]);
			}catch (AspitException $e){

				$this->logger->error('InfController->delete：dao->kakuninInsert失敗：' . strval($e));
				$resultMessage = $e->getMessage();
				$this->set(compact('resultMessage', 'data'));
				return;
			}
		}
		$this->set(compact('data',
							'resultMessage',
							'agStrCreateDate',
							'afWKDataToukousaki',
							'afWKDataFileUpload',
							'afGetWKUploadFileData'));
	}

	/**
	 * 完了画面
	 */
	public function kanryo($procType)
	{
		$this->logger->debug('ASPITからのお知らせ完了画面読み込み');
		$this->logger->debug('InfController->kanryo：完了画面表示');

		$this->initializeForPortalIndex('ASPITからのお知らせ');
		$procType = ['投稿', '修正', '削除'][$procType];

		if(!empty($procType)){
			$this->set(compact('procType'));
		} else {
			return $this->redirect(['controller' => 'Inf', 'action' => 'index']);
		}
	}

	/**
	 * アップロードファイルを登録する部分
	 */
	public function fileupload()
	{
		$this->autoRender = false;
		$this->viewBuilder()->enableAutoLayout(false);
		$this->response = $this->response->withType('text');

		$dao = new InfDao($this);
		$data = $this->request->getData();
		if($data['fileInput']['error'] == UPLOAD_ERR_OK){
			$dao->fileuploadInsert($data);
			$hidCreateDate = $data['hidCreateDate'];
			$afGetWKUploadFileData['file'] = $data['fileInput']['name'];

			echo json_encode(['success'=> true, 'message' => '']);
			return;
		}


		echo json_encode(['success'=> false, 'message' => 'ファイルアップロードに失敗しました']);
	}

	/**
	 * 画像表示部分の処理
	 */
	public function filedownload()
	{
		$this->logger->debug('ASPITからのお知らせファイル読み込み');
		$this->logger->debug('InfController->meisai：明細画面ファイル読み込み表示');

		$this->initializeForPortalIndex('ASPITからのお知らせ');

		$data = array();
		$data = $this->request->getQuery()
		+ [
			'hidOldFlg' => '0',
			'hidFileNm' => '',
			'hidImageFlg' => '',
			'hidPdfFlg' => '',
			'hidFileRealOld' => ''
		];
		$this->autoRender = false;
		$data['Expires'] = 0;
		$data['Buffer'] = true;
		$dao = new InfDao($this);

		// 添付ファイルの取得
		if($data['hidGamenFlg'] == 0){
			// 添付ファイル情報を取得する。
			$data['fileData'] = $dao->fileDownloadGetFile($data);
		} else {
			// WM_ファイルアップロードから取得
			$data['fileData'] = $dao->fileDownloadGetWmFile($data['hidCreateDate']);
		}
		// ドライバが古かった場合、16進数で返る為変換処理を行う
		if(ctype_xdigit($data['fileData'])){
			$data['fileData'] = hex2bin($data['fileData']);
		}

		$this->autoRender = false;
		$this->viewBuilder()->enableAutoLayout(false);


		// ファイルタイプ毎にContentTypeを設定
		if(($data['hidImageFlg'] == 1 || $data['hidPdfFlg'] == 1 ) && $this->response->getMimeType(mb_strtolower(substr($data['hidFileRealOld'], strrpos($data['hidFileRealOld'], '.') + 1)))){
			return $this->response
					->withType(mb_strtolower(substr($data['hidFileRealOld'], strrpos($data['hidFileRealOld'], '.') + 1)))
					->withStringBody($data['fileData'])
					->withHeader('Content-Disposition', 'inline; filename="' . $data['hidFileRealOld'] . '"');
		} else {
			return $this->response
					->withType('bin')
					->withDownload($data['hidFileRealOld'])
					->withStringBody($data['fileData']);
		}

		$this->set(compact('data'));
	}

	/**
	 * 投稿先選択
	 */
	function pop(){
		if(!$this->request->is('ajax')) {
			throw new BadRequestException();
		}
		$this->logger->debug('ASPITからのお知らせ画面：投稿先選択画面');
		$this->logger->debug('InfController->pop：投稿先選択画面');

		//$this->initializeForPortalIndex('ASPITからのお知らせ');

		$data = $this->request->getData()
		+ [
			'hidSessionId' => '',
			'hidToukouNo' => '',
			'hidCreateDate' => date("Y/m/d H:i:s"),
			'hidPhase' => '0',
			'hidToukoutaishou' => '',
			'hidSetteiFlg' => '0',
			'hidChangeFlg' => '0',
			'chkSoushin' => '',
			'txtKeyword3' => '',
			'rdoAndOr3' => '1',
			'txtKeyword4' => '',
			'rdoAndOr4' => '1',
			'txtKeyword5' => '',
			'rdoAndOr5' => '1',
			'select2check1' => '',
			'select2check2' => '',
			'select2check3' => '',
			'select2check4' => '',
			'select2check5' => '',
			'select2check6' => '',
			'chkGaishoku' => '1',
			'chkTorihikisaki' => '1',
			'chkMaker' => '1',
			'chkGaishokuHonbu' => '1',
			'chkGaishokuTenpo' => '1',
			'chkTorihikisakiEigyo' => '1',
			'chkKeyGaishoku' => '0',
			'chkKeyTenpo' => '0',
			'chkKeyUser' => '0'
		];
		$this->request = $this->request->withParsedBody($data);

		$aspitSession = new AspitSession($this->request->session());
		$aspitId = substr($aspitSession->aspitId(),0,20);
		if ($data['hidSessionId'] == '') {
			$data['hidSessionId'] = $aspitId;
		}

		$dao = new InfDao($this);
		$result = $dao->popMeisaiAsMailn($data);

		//処理日次（キー）
		$agstrCreateDate = $data['hidCreateDate'];

		// お知らせマスタ情報取得
		//$agstrOshirase = $dao->commonGetOshiraseMeisaiData($data['hidToukouNo']);
		// お知らせｶﾃｺﾞﾘマスタ情報取得
		$agstrCategory = $dao->commonGetCategoryData();
		$afGetWKUploadFileData['file'] = '';
		$agintShokiFlg = 0; // 修正初期モードではない

		// 投稿先件数取得
		$toukousakiKensu = 0;
		$commonGetToukousakiKensu = $dao->commonGetToukousakiKensu($agstrCreateDate);
		if (isset($commonGetToukousakiKensu[0]['投稿対象区分件数'])) {
			$toukousakiKensu = $commonGetToukousakiKensu[0]['投稿対象区分件数'];
		}
		if (isset($result['agstrWkDataRight'])) {
			if (count($result['agstrWkDataRight']) == 0) {
				$data['hidSetteiFlg'] = '0';
				$data['hidSetteiKensu'] = '0';
			} else {
				$data['hidSetteiFlg'] = '1';
				$data['hidSetteiKensu'] = count($result['agstrWkDataRight']);
			}
		}
		switch ($data['hidPhase']){
			case 0:		//初期表示
				$data['hidChangeFlg'] = '0';
				break;
			case 1:		//設定
				$data['hidSetteiFlg'] = '0';
				$data['hidChangeFlg'] = '0';
				break;
			case 2:		//検索
				break;
			case 10:	//全削除
			case 11:	//削除
			case 20:	//全選択
			case 21:	//選択
				$data['hidChangeFlg'] = '1';
				break;
		}

		$this->set(compact('data',
			'agstrOshirase',
			'agstrCategory',
			'afGetWKUploadFileData',
			'agintShokiFlg',
			'toukousakiKensu',
			'result'));

		$this->render('pop' . $data['hidToukoutaishou']);
	}

	use PortalUtilTrait;
}
