<?php
/**
 * Aspit
 */
declare(strict_types = 1);

namespace App\Controller\Portal;

use App\Common\Enum\UserType;
use App\Common\Enum\Portal\FileExtentionsImageType;
use App\Common\Enum\Portal\FileExtentionsPdfType;
use App\Common\Exception\AspitException;
use App\Common\Exception\UnauthorizedAccessException;
use App\Common\Utility\AspitPath;
use App\Common\Utility\Mail;
use App\Common\Utility\StringUtility;
use App\Controller\Portal\Dao\Top\TopDao;
use App\Controller\Portal\Dao\BbsInt\BbsIntDao;
use Cake\Network\Exception\BadRequestException;
use Cake\Utility\Hash;

/**
 * 掲示板画面コントローラー
 *
 * PHP版の暫定版。
 * URL:/ASPIT_BASE/portal/bbs と対応
 *
 * @category Controller
 */
class BbsIntController extends BaseAspitPortalController {

	/** 画面Revision。 */
	const REVISION = '17.8.7';

	/** メール送信元。 */
	Const MAIL_ADDRESS_FROM = "aspit@cosmicb.co.jp";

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
		$this->viewBuilder()->setClassName('AspitPortalBbsInt');
	}

	public function index(){

		$this->logger->debug('社内掲示板トップ画面');
		$this->logger->debug('BbsIntController->index：トップ');
		$this->initializeForPortalIndex('社内掲示板トップ');

		// 権限チェック
		if(!in_array($this->getAspitSession()->logonUserType(), [UserType::HONBU, UserType::TENPO, UserType::SHIIRE])){
			$portalUrl = AspitPath::getPortalUrl($this->Cookie->read($this->AspitAuth::COOKIE_LOGON_PAGE_TYPE));
			throw new UnauthorizedAccessException($portalUrl);
		}

		$data = $this->request->getData();
		//ワーク操作用に作成日時を取得
		If (empty($data["sysDate"])) {
			$data["sysDate"] = date("Y/m/d");
		}

		$topDao = new TopDao($this);
		// ポータル設定の取得
		$portalControl = $topDao->commonGetPortalcontrol();
		// 企業設定の取得
		$kigyoSetting = $topDao->commonGetItiranInfo($portalControl);
		$kigyoSetting['NEW表示期間'] = $portalControl['NEW表示期間'];

		$dao = new BbsIntDao($this);
		// サイドバー用投稿データ取得
		$aside = array();
		$toukouDataAside = $dao->indexGetBbsIntraList($aside);
		// サイドバー用掲示板カテゴリリスト、掲示板マスタリスト取得
		$categoryAsideList = array();
		foreach($toukouDataAside as $key => $val){
			$categoryAsideList[$val['掲示板カテゴリCD']] = NULL;
		}
		foreach($toukouDataAside as $key => $val){
			foreach($categoryAsideList as $k => $v){
				if($k == $val['掲示板カテゴリCD']){
					$categoryAsideList[$k]['apintCategoryCd'] = $val['掲示板カテゴリCD'];
					$categoryAsideList[$k]['掲示板カテゴリ名称'] = $val['掲示板ｶﾃｺﾞﾘ名称'];
				}
			}
		}
		$masterAsideList = self::getMasterDataList($toukouDataAside);

		// ディレクトリ容量取得
		$dirCapacity = $dao->getFileuploadCapacity();

		// 設定情報の取得
		$defaultConfigData = $dao->commonFindPortalControl(); // 初期設定データ取得
		$portalConfigData = $dao->commonPortalConfigData(); // ﾎﾟｰﾀﾙ設定データ取得
		if(!isset($portalConfigData['表示行数_社内掲示板'])){
			$portalConfigData['表示行数_社内掲示板'] = $defaultConfigData['ｲﾝﾄﾗ表示件数'];
		}else if($portalConfigData['表示行数_社内掲示板']== 0){
			$portalConfigData['表示行数_社内掲示板'] = 3;
		}
		$portalConfigData['NEW表示期間'] = $defaultConfigData['NEW表示期間'];

		// 投稿情報取得
		$toukouData = $dao->indexGetBbsIntraList($data);
		// 掲示板マスタリスト（ループ用）取得
		$masterList = self::getMasterDataList($toukouData);
		// ビュー側変数のセット
		$this->set(
			compact(
				'portalControl', 'kigyoSetting', 'data', 'toukouData',
				'categoryAsideList', 'masterAsideList', 'masterList', 'categoryList', 'dirCapacity', 'portalConfigData',
				'masterList', 'toukouData'
				)
		);

	}

	public function kensaku(){
		$this->logger->debug('社内掲示板検索画面');
		$this->logger->debug('BbsIntController->kensaku：検索画面表示');
		$this->initializeForPortalIndex('社内掲示板');

		if(!in_array($this->getAspitSession()->logonUserType(), [UserType::HONBU, UserType::TENPO, UserType::SHIIRE])){
			$portalUrl = AspitPath::getPortalUrl($this->Cookie->read($this->AspitAuth::COOKIE_LOGON_PAGE_TYPE));
			throw new UnauthorizedAccessException($portalUrl);
		}

		//◆ 引継値を取得
		$data = $this->request->getData();

		$data += [
			// 引き継ぎパラメーターの復帰処理
			'apintDispNum' => $data['hidDispNum'] ?? 10,
			'hidMovePage' => ($data['hidMovePage'] ?? 1)?:1,
			'apstrKeyword' => $data['hidSrcKeyWord'] ?? '',
			'apintKeywordRdoAnd' => $data['hidSrcKeyWordRdoAnd'] ?? 0,
			'apintCategoryCd' => $data['hidSrcSelCategory'] ?? 0,
			'apintBbsCd' => $data['hidSrcSelBbs'] ?? 0,
			'apblnKeywordChkTitle' => $data['hidSrcKeyWordChkTitle'] ?? true,
			'apblnKeywordChkNaiyou' => $data['hidSrcKeyWordChkNaiyou'] ?? false,
			'apblnKeywordChkToukou' => $data['hidSrcKeyWordChkToukou'] ?? false,
			"apintFrom_Y" => $data["hidSrcFromYear"] ?? date('Y'),
			"apintFrom_M" => $data["hidSrcFromMonth"] ?? date('m'),
			"apintFrom_D" => $data["hidSrcFromDay"] ?? date('d'),
			"apintTo_Y" => $data["hidSrcToYear"] ?? date('Y'),
			"apintTo_M" => $data["hidSrcToMonth"] ?? date('m'),
			"apintTo_D" => $data["hidSrcToDay"] ?? date('d'),
			'apblnSearchChkImportant' => $data['hidSrcChkImportant'] ?? false,
			'apblnSearchChkFile' => $data['hidSrcChkFile'] ?? false,
			'apblnSearchChkUnread' => $data['hidSrcChkUnread'] ?? false,
			'apblnSearchChkUnanswer' => $data['hidSrcChkUnanswer'] ?? false,
			'apblnSearchChkWait' => $data['hidSrcChkWait'] ?? false,
			'chkSearchAgain' => $data['again'] ?? false,
		];

		if(array_key_exists('selBbs', $data)){
			$data['apintBbsCd'] = $data['selBbs'];
		}

		// 絞り込み検索用パラメーターのセット
		$refineParam = [
			'txtKeyword' => $data['apstrKeyword'],
			'keywordRdoAnd' => $data['apintKeywordRdoAnd'],
			'categoryCd' => $data['apintCategoryCd'],
			'bbsCd' => $data['apintBbsCd'],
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
			'hidDispNum' => $data['apintDispNum'],
			'hidMovePage' => $data['hidMovePage'],
			'hidSrcKeyWord' => $data['apstrKeyword'],
			'hidSrcKeyWordRdoAnd' => $data['apintKeywordRdoAnd'],
			'hidSrcSelCategory' => $data['apintCategoryCd'],
			'hidSrcSelBbs' => $data['apintBbsCd'],
			'hidSrcKeyWordChkTitle' => $data['apblnKeywordChkTitle'],
			'hidSrcKeyWordChkNaiyou' => $data['apblnKeywordChkNaiyou'],
			'hidSrcKeyWordChkToukou' => $data['apblnKeywordChkToukou'],
			"hidSrcFromYear" => $data["apintFrom_Y"],
			"hidSrcFromMonth" => $data["apintFrom_M"],
			"hidSrcFromDay" => $data["apintFrom_D"],
			"hidSrcToYear" => $data["apintTo_Y"],
			"hidSrcToMonth" => $data["apintTo_M"],
			"hidSrcToDay" => $data["apintTo_D"],
			'hidSrcChkImportant' => $data['apblnSearchChkImportant'],
			'hidSrcChkFile' => $data['apblnSearchChkFile'],
			'hidSrcChkUnread' => $data['apblnSearchChkUnread'],
			'hidSrcChkUnanswer' => $data['apblnSearchChkUnanswer'],
			'hidSrcChkWait' => $data['apblnSearchChkWait'],
			'ref' => $refineDataArray,
			'hidSessionID' => substr($this->getAspitSession()->aspitId(),0,20),
			'hidSysDate' => $data['hidSysDate'] ?? '',
		];
		$kensakuData = [
			'dispNum' => $data['apintDispNum'],
			'hidMovePage' => $data['hidMovePage'],
			'hidBBSAllCd' => $data['hidBBSAllCd'] ?? false,
			'txtKeyword' => $data['apstrKeyword'],
			'keywordRdoAnd' => $data['apintKeywordRdoAnd'],
			'categoryCd' => $data['apintCategoryCd'],
			'bbsCd' => $data['apintBbsCd'],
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
		];
		$session = $this->request->session();
		//表示モードフラグ
		$apintDispMode = $data['hidDispMode'] ?? 1 ?: 1;

		//◆ 未回答・回答待ち件数を求める
		if ($this->getAspitSession()->logonUserType() <> UserType::ASPIT ){
			//ASPIT管理者以外のみ実行
			$apintAmountUnanswer = 0;
			$apintAmountWait = 0;
			$dao = new BbsIntDao($this);
			list($apintAmountUnanswer, $apintAmountWait) = $dao->kensakuMikaitouKensu($this->getAspitSession()->logonUserType());
		}

		//$apintDispNum		= $data['selDispNum'];		//１ページの投稿表示数
		//$apstrSysDate		= $data['hidSysDate'];
		$apstrSqlWhere = '';							//今回実行SQL文の抽出条件
		$apintKjCntAll = '';							//抽出対象の掲示板数

		$category = Hash::combine($dao->commonCategoryList(), '{n}.cd', '{n}.name');
		$keiziban = Hash::combine($dao->kensakuKeizibanMasterList($data['apintCategoryCd'] ?? ''), '{n}.cd', '{n}.name');

		//◆ 表示リストの検索
		$dao = new BbsIntDao($this);
		list($aparrKtData, $apintKjCntAll, $apstgrCsv) = $dao->kensakuKeizibanData($apintDispMode, $kensakuData);

		// サイドメニュー表示用データをセット
		$this->setAsideMenu();

		// 掲載日の年の範囲
		$minYear = date_create(date('Y'))->modify('-2 year')->format('Y');
		$maxYear = date_create(date('Y'))->modify('+1 year')->format('Y');
		$this->addJsNumberParameter('MIN_YEAR', $minYear);
		$this->addJsNumberParameter('MAX_YEAR', $maxYear);

		$this->set(
			compact(
				'apintAmountUnanswer',
				'apintAmountWait',
				'aparrKtData',
				'apintKjCntAll',
				'category',
				'keiziban',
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
	 * URL:/ASPIT_BASE/bbs/touroku で呼ばれる
	 */
	public function touroku() {
		$this->logger->debug('社内掲示板投稿画面');
		$this->logger->debug('BbsController->meisai：投稿画面表示');
		$this->initializeForPortalIndex('社内掲示板');

		if(!in_array($this->getAspitSession()->logonUserType(), [UserType::HONBU, UserType::TENPO, UserType::SHIIRE])){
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

		//ワーク操作用に作成日時を取得
		If (empty($data["hidSysDate"])) {
			$data["hidSysDate"] = date("Y/m/d H:i:s");
		}

		$apstrtSessionId	 = $data["hidSessionID"];	//SessionIDを取得

		//◆ 引継値を取得 ◆
		//表示切替フラグ
		$apintDispMode = 1;
		if ($data["hidDispMode"] <> "") {
			$data['apintDispMode'] = intval($data["hidDispMode"]);
		}

		//投稿番号 (hidDispModeが２　＝　修正)
		If ($apintDispMode == 2) {
			$apstrToukouCd = $data["hidToukouCd"];
		}

		//ログイン種別
		//$apintLoginType = intval($comType); 使ってないぽい

		$dao = new BbsIntDao($this);
		//◆ 表示初期値を取得 ◆
		$toukouData = $dao->tourokuInitData($data);
		$hikitugiData = [
				'hidDispNum' => $data['apintDispNum'] ?? 10,
				'hidMovePage' => $data['hidMovePage'] ?? 1,
				'hidSrcKeyWord' => $data['hidSrcKeyWord'] ?? '',
				'hidSrcKeyWordRdoAnd' => $data['hidSrcKeyWordRdoAnd'] ?? '',
				'hidSrcSelCategory' => $data['hidSrcSelCategory'] ?? '',
				'hidSrcSelBbs' => $data['hidSrcSelBbs'] ?? '',
				'hidSrcKeyWordChkTitle' => $data['hidSrcKeyWordChkTitle'] ?? '',
				'hidSrcKeyWordChkNaiyou' => $data['hidSrcKeyWordChkNaiyou'] ?? '',
				'hidSrcKeyWordChkToukou' => $data['hidSrcKeyWordChkToukou'] ?? '',
				'hidSrcFromYear' => $data['hidSrcFromYear'] ?? '',
				'hidSrcFromMonth' => $data['hidSrcFromMonth'] ?? '',
				'hidSrcFromDay' => $data['hidSrcFromDay'] ?? '',
				'hidSrcToYear' => $data['hidSrcToYear'] ?? '',
				'hidSrcToMonth' => $data['hidSrcToMonth'] ?? '',
				'hidSrcToDay' => $data['hidSrcToDay'] ?? '',
				'hidSrcChkImportant' => $data['hidSrcChkImportant'] ?? '',
				'hidSrcChkFile' => $data['hidSrcChkFile'] ?? '',
				'hidSrcChkUnread' => $data['hidSrcChkUnread'] ?? '',
				'hidSrcChkUnanswer' => $data['hidSrcChkUnanswer'] ?? '',
				'hidSrcChkWait' => $data['hidSrcChkWait'] ?? '',
				'hidSrcPrevSqlWhere' => $data['hidSrcPrevSqlWhere'] ?? '',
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
				'rdoAccessOk' => $toukouData['apblnAccessOk'],
				'rdoToukouSbt' => $toukouData['apintToukouSbt'],
				'selToukouPtn' => $toukouData['apintToukouPtn'],
				'txtToukouInf' => $toukouData['apintToukouInf'] ?? "",
				'selToukouLst' => $toukouData['selToukouLst'],
				'chkUseKigyo' => $toukouData['apblnChkKigyo'],
				'chkUseShiire' => $toukouData['apblnChkShiire'],
				'chkUseMaker' => $toukouData['apblnChkMaker'],
				'selKigyo' => $toukouData['apstrSelKigyo'],
				'selShiire' => $toukouData['apstrSelShiire'],
				'selMaker' => $toukouData['apstrSelMaker'],
				'hidToukouSha' => $toukouData['apstrToukouSha'],
				'hidToukouCd' => $toukouData['apstrToukouCd'],
				'hidChikuList' => $toukouData['apstrChikuList'],
				'hidGyotaiList' => $toukouData['apstrGyotaiList'],
		        'hidToukouDay' => $toukouData['apstrToukouDay'] ?? null, //20190315追加
		] + $data;
		$this->request = $this->request->withParsedBody($data);

		$category = Hash::combine($dao->commonCategoryList(), '{n}.cd', '{n}.name');
		if(empty($category)){
			// TODO エラー処理
			//return;
		}

		$wkFiles = $toukouData['wkFiles'];

		$keiziban = Hash::combine($dao->kensakuKeizibanMasterList($data['selCategory'] ?: key($category)), '{n}.cd', '{n}.name');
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
		if ($toukouData['apintToukouPtn'] == '0') {
			$tourokuKigyouList = explode(',',$data['selKigyo']);
			$tourokuShiireList = explode(',', $data['selShiire']);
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
				} else if ($key == 2) {
					// 仕入先
					foreach($value as $toukousaki) {
						$selected = in_array($toukousaki['ｺｰﾄﾞ'], $tourokuShiireList);
						$selToukouLstShiire[] = array(
							'text' => $toukousaki['名称'],
							'value' => $toukousaki['ｺｰﾄﾞ'],
							'selected' => $selected);
					}
				}
			}
		} else {
			// 投稿先パターンごとのリスト
			$data['patternCd'] = $toukouData['apintToukouPtn'];
			$patternData = $dao->kensakuSelectPattern($data);	// 投稿先パターンの設定方法、投稿先リスト
			$data['hidSelectMode'] = $patternData[0];
			$data += [
				'txtMeisho' => "",
				'txtTenpoMeisho' => ""
			];
			$toukousakis = $dao->kensakuToukousaki($data);
			// 全ての追加
			$selToukouLstShiire[] = array('text' => '全て', 'value' => "0-999999999-99999", 'selected' => false);
			$selToukouLstKigyou[] = array('text' => '全て', 'value' => "0-999999999-99999", 'selected' => false);
			foreach($toukousakis as $toukousaki) {
				// 投稿先パターンデータの選択チェック
				$kigyoCd = $toukousaki['企業CD'];
				$cd = $toukousaki['CD'];
				$tempoCd = $toukousaki['店舗CD'];
				// 店舗CDが一致するリストを抽出
				$tempoArray = array_filter($patternData[1], function($row) use ($tempoCd) {
					return $row['投稿先店舗CD'] == $tempoCd;
				});
				// (業態/地区/仕入先)CDの検索
				$selected = (array_search($cd, array_column($tempoArray, 'CD')) !== false);
				// セレクトボックスのデータ作成
				if ($data['hidSelectMode'] == '2') {
					if ($toukousaki['店舗CD'] =='0') {
						$selToukouLstShiire[] = array(
							'text' => $toukousaki['名称'],
							'value' => $toukousaki['CD']."-".$toukousaki['企業CD']."-".$toukousaki['店舗CD'],
							'selected' => $selected);
					} else {
						$selToukouLstShiire[] = array(
							'text' => $toukousaki['名称']."(".$toukousaki['店舗名称'].")",
							'value' => $toukousaki['CD']."-".$toukousaki['企業CD']."-".$toukousaki['店舗CD'],
							'selected' => $selected);
					}
				} else {
					$selToukouLstKigyou[] = array(
						'text' => $toukousaki['名称']."(".$toukousaki['店舗名称'].")",
						'value' => $toukousaki['CD']."-".$toukousaki['企業CD']."-".$toukousaki['店舗CD'],
						'selected' => $selected);
				}
			}
		}

		// サイドメニュー表示用データをセット
		$this->setAsideMenu();

		// 掲載期間、回答期限の年の範囲
		$minYear = date_create(date('Y'))->modify('-2 year')->format('Y');
		$maxYear = date_create(date('Y'))->modify('+1 year')->format('Y');
		$this->addJsNumberParameter('MIN_YEAR', $minYear);
		$this->addJsNumberParameter('MAX_YEAR', $maxYear);

		$this->set(compact('category', 'keiziban', 'hikitugiData', 'patterns', 'wkFiles', 'comType', 'selToukouLstKigyou', 'selToukouLstShiire', 'minYear', 'maxYear'));
	}

	public function getKeizibanSelect($category = 0){
		$this->viewBuilder()->enableAutoLayout(false);
		$dao = new BbsIntDao($this);
		$keiziban = Hash::combine($dao->kensakuKeizibanMasterList($category), '{n}.cd', '{n}.name');
		$this->set(['keiziban' => $keiziban, 'category' => $category]);
	}

	/**
	 * (掲示板登録/訂正画面)投稿先パターンリストの再作成
	 */
	public function reloadSelToukouPtn($patternCd = '00000000') {
		$this->viewBuilder()->enableAutoLayout(false);
		$dao = new BbsIntDao($this);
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
		$this->render('/Element/portal/BbsInt/toukousaki_pattern_selectBox');
	}

	/**
	 * (掲示板登録/訂正画面)投稿先リストの再作成
	 */
	public function reloadSelTargets($patternCd = '00000000') {
		$this->viewBuilder()->enableAutoLayout(false);
		$comType = $this->getAspitSession()->logonUserType();
		$data['patternCd'] = $patternCd;
		$dao = new BbsIntDao($this);

		$selToukouLstKigyou = [];
		$selToukouLstShiire = [];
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
				}
				// メーカーは無い
			}
		} else if ($data['patternCd'] == '99999999') {
			// 全て
		} else {
			// 投稿先パターンごとのリスト
			$patternData = $dao->kensakuSelectPattern($data);	// 投稿先パターンの設定方法、投稿先リスト
			$data['hidSelectMode'] = $patternData[0];
			$data += [
				'txtMeisho' => "",
				'txtTenpoMeisho' => ""
			];
			$toukousakis = $dao->kensakuToukousaki($data);
			// 全ての追加
			$selToukouLstShiire[] = array('text' => '全て', 'value' => "0-999999999-99999", 'selected' => false);
			$selToukouLstKigyou[] = array('text' => '全て', 'value' => "0-999999999-99999", 'selected' => false);
			foreach($toukousakis as $toukousaki) {
				// 投稿先パターンデータの選択チェック
				$kigyoCd = $toukousaki['企業CD'];
				$cd = $toukousaki['CD'];
				$tempoCd = $toukousaki['店舗CD'];
				// 店舗CDが一致するリストを抽出
				$tempoArray = array_filter($patternData[1], function($row) use ($tempoCd) {
					return $row['投稿先店舗CD'] == $tempoCd;
				});
				// (業態/地区/仕入先)CDの検索
				$selected = (array_search($cd, array_column($tempoArray, 'CD')) !== false);
				// セレクトボックスのデータ作成
				if ($data['hidSelectMode'] == '2') {
					if ($toukousaki['店舗CD'] =='0') {
						$selToukouLstShiire[] = array(
							'text' => $toukousaki['名称'],
							'value' => $toukousaki['CD']."-".$toukousaki['企業CD']."-".$toukousaki['店舗CD'],
							'selected' => $selected);
					} else {
						$selToukouLstShiire[] = array(
							'text' => $toukousaki['名称']."(".$toukousaki['店舗名称'].")",
							'value' => $toukousaki['CD']."-".$toukousaki['企業CD']."-".$toukousaki['店舗CD'],
							'selected' => $selected);
					}
				} else {
					$selToukouLstKigyou[] = array(
						'text' => $toukousaki['名称']."(".$toukousaki['店舗名称'].")",
						'value' => $toukousaki['CD']."-".$toukousaki['企業CD']."-".$toukousaki['店舗CD'],
						'selected' => $selected);
				}
			}
		}
		$this->set(compact('selToukouLstKigyou','selToukouLstShiire','comType'));
		$this->render('/Element/portal/BbsInt/toukousaki_selectBox');
	}

	/**
	 * (掲示板登録/訂正画面)投稿先リストの再作成(店舗一覧選択有り)
	 */
	public function reloadSelTargetsWithSelect() {
		$this->viewBuilder()->enableAutoLayout(false);
		$comType = $this->getAspitSession()->logonUserType();
		$data = $this->request->getData();
		// JSONのdecode
		$toukousakiData = json_decode($data['hidToukouList'], true);
		$tempoList = $toukousakiData['tempos'];
		$tourokuKigyouList = [];
		$tourokuShiireList = [];
		$tourokuList = [];
		foreach($tempoList as $tempo) {
			if ($comType == UserType::SHIIRE) {
				// 営業所データ
				$tourokuShiireList[] = sprintf("%09d", $tempo['kcd']).sprintf("%05d", $tempo['tcd']);
			} else {
				// 店舗データ
				$tourokuKigyouList[] = sprintf("%09d", $tempo['kcd']).sprintf("%05d", $tempo['tcd']);
			}
		}
		$dao = new BbsIntDao($this);
		// 投稿先パターン選択無しパターン(店舗一覧、初期表示と同じ)
		$data['patternCd'] = '00000000';
		$toukousakis = $dao->tourokuToukousakiList($data);
		$selToukouLstKigyou = [];
		$selToukouLstShiire = [];
		foreach($toukousakis as $key => $value) {
			// セレクトボックスのデータ作成
			if ($key == 3) {
				// 企業
				foreach($value as $toukousaki) {
					// セレクトボックスのデータ作成
					$selected = in_array($toukousaki['ｺｰﾄﾞ'], $tourokuKigyouList);
					$selToukouLstKigyou[] = array(
								'text' => $toukousaki['名称'],
								'value' => $toukousaki['ｺｰﾄﾞ'],
								'selected' => $selected);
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
			}
			// メーカーは無い
		}
		$this->set(compact('selToukouLstKigyou','selToukouLstShiire','comType'));
		$this->render('/Element/portal/BbsInt/toukousaki_selectBox');
	}

	public function detail(){
		$this->logger->debug('社内掲示板詳細画面');
		$this->logger->debug('BbsIntController->detail：詳細');
		$this->initializeForPortalIndex('社内掲示板');

		if(!in_array($this->getAspitSession()->logonUserType(), [UserType::SHIIRE, UserType::HONBU, UserType::TENPO])){
			$portalUrl = AspitPath::getPortalUrl($this->Cookie->read($this->AspitAuth::COOKIE_LOGON_PAGE_TYPE));
			throw new UnauthorizedAccessException($portalUrl);
		}

		$aspitSession = $this->getAspitSession();
		$logonComCode = $aspitSession->logonComCode();		// 企業CD
		$logonBrcCode = $aspitSession->logonBrcCode();		// 店舗CD取得
		$logonUserType = $aspitSession->logonUserType();	// 利用者区分

		$data = $this->request->getData() + [
			'hidSrcSelCategory' => '',
			'hidSrcSelBbs' => '',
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
			'hidDispMode' => '',
			'hidSeqNo' => '',
			//'hidToukouCd' => 'KEI075204  ',
			'hidToukouCd' => '',
			//'hidToukouCdCsv' => 'KEI075204  ,KEI075205  ,KEI075206  ,KEI075207  ,KEI075208  ,KEI075209  ,KEI075210  ,KEI075211  ,KEI075212  ,KEI075213  ,KEI075214  ,KEI075215  ',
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

		$dao = new BbsIntDao($this);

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
			$dao->detailCreateStatus($data['hidToukouCd']);

			//掲示板投稿データ取得
			$detailGetBbsIntData = $dao->commonGetBBSDataSingleRecord($data);

			//連番取得
			$detailGetRenbanKaitou = $dao->detailGetRenbanKaitou($data);

			//掲示板回答データ取得
			if ($data['selHyoujiKensuList'] != 0) {
				//全件以外の場合はまず全件件数を取得
				$kept = $data['selHyoujiKensuList'];
				$data['selHyoujiKensuList'] = 0;
				$detailGetKaitouList = $dao->detailGetKaitouList($data);
				$data['hidMaxCount'] = count($detailGetKaitouList);	//全件件数
				$data['selHyoujiKensuList'] = $kept;
				if($data['hidMaxCount'] && $data['hidPageNo'] > ceil($data['hidMaxCount'] / $data['selHyoujiKensuList'])){
					$data['hidPageNo'] = ceil($data['hidMaxCount'] / $data['selHyoujiKensuList']);
				}
			}

			$detailGetKaitouList = $dao->detailGetKaitouList($data);
			$detailGetKaitouListCount = count($detailGetKaitouList);	//件数
			if ($data['selHyoujiKensuList'] == 0) {
				$data['hidMaxCount'] = $detailGetKaitouListCount;
				$data['hidMaxPage'] = 1;
			} else {
				$data['hidMaxPage'] = ceil($data['hidMaxCount'] / $data['selHyoujiKensuList']);
			}

			$dao->detailAsRead($data['hidToukouCd']);

			$files = $dao->detailGetFileList($data);

			$detailGetToukouNo = explode(',', str_replace("'", "", $data['hidToukouCdCsv']));
			$this->setAsideMenu();

			$this->set(
				compact(
					'data',
					'detailGetBbsIntData',
					'detailGetRenbanKaitou',
					'detailGetKaitouList',
					'detailGetKaitouListCount',
					'detailGetToukouNo',
					'files'
					)
				);
		}
	}

	public function kakunin(){
		$this->logger->debug('社内掲示板確認画面');
		$this->logger->debug('BbsController->meisai：確認画面表示');

		if(!in_array($this->getAspitSession()->logonUserType(), [UserType::HONBU, UserType::TENPO, UserType::SHIIRE])){
			$portalUrl = AspitPath::getPortalUrl($this->Cookie->read($this->AspitAuth::COOKIE_LOGON_PAGE_TYPE));
			throw new UnauthorizedAccessException($portalUrl);
		}

		$this->initializeForPortalIndex('社内掲示板');

		$comType = $this->getAspitSession()->logonUserType();
		$data = $this->request->getData();
		$dao = new BbsIntDao($this);
		$isUpdate = $this->request->getData('hidToukouCd', false);

		$hikitugiData = [
				//'hidDispNum' => $data['apintDispNum'],
				//'hidMovePage' => $data['hidMovePage'],
				'hidSrcKeyWord' => $data['hidSrcKeyWord'] ?? '',
				'hidSrcKeyWordRdoAnd' => $data['hidSrcKeyWordRdoAnd'] ?? '',
				'hidSrcSelCategory' => $data['hidSrcSelCategory'] ?? '',
				'hidSrcSelBbs' => $data['hidSrcSelBbs'] ?? '',
				'hidSrcKeyWordChkTitle' => $data['hidSrcKeyWordChkTitle'] ?? '',
				'hidSrcKeyWordChkNaiyou' => $data['hidSrcKeyWordChkNaiyou'] ?? '',
				'hidSrcKeyWordChkToukou' => $data['hidSrcKeyWordChkToukou'] ?? '',
				'hidSrcFromYear' => $data['hidSrcFromYear'] ?? '',
				'hidSrcFromMonth' => $data['hidSrcFromMonth'] ?? '',
				'hidSrcFromDay' => $data['hidSrcFromDay'] ?? '',
				'hidSrcToYear' => $data['hidSrcToYear'] ?? '',
				'hidSrcToMonth' => $data['hidSrcToMonth'] ?? '',
				'hidSrcToDay' => $data['hidSrcToDay'] ?? '',
				'hidSrcChkImportant' => $data['hidSrcChkImportant'] ?? '',
				'hidSrcChkFile' => $data['hidSrcChkFile'] ?? '',
				'hidSrcChkUnread' => $data['hidSrcChkUnread'] ?? '',
				'hidSrcChkUnanswer' => $data['hidSrcChkUnanswer'] ?? '',
				'hidSrcChkWait' => $data['hidSrcChkWait'] ?? '',
				'hidSrcPrevSqlWhere' => $data['hidSrcPrevSqlWhere'] ?? '',
		        'hidToukouDay' => $data['hidToukouDay'] ?? null//20190315追加
		];


		$this->setAsideMenu();
		if($this->request->getData('hidSubmit', false)){
			if(!$isUpdate){
				$data['hidToukouCd'] = $dao->kakuninGetToukouNo();
			}
			$isHukkatu = $this->transaction(function () use ($dao, $isUpdate, $data){
				return $dao->kakuninKeizibanTouroku($data, (bool)$isUpdate);
			});
			$this->set(compact('isHukkatu', 'isUpdate', 'hikitugiData'));
			$this->viewBuilder()->setTemplate('kanryo');
			return;
		} else {

			$toukouData = array();
			$toukouData['selToukouLst'] = $dao->tourokuToukousakiList($data);
			// 投稿先リスト
			$selToukouLstKigyou = [];
			$selToukouLstShiire = [];
			$checkKigyouList = [];
			$checkShiireList = [];
			if (isset($data['selTargetKigyo'])) {
				foreach($data['selTargetKigyo'] as $value) {
					if(strpos($value,'-') === false) {
						$checkKigyouList = $data['selTargetKigyo'];
					} else {
						$tmpArray = explode('-', $value);
						$checkKigyouList[] = sprintf('%09d', $tmpArray[1]) . sprintf('%05d', $tmpArray[2]);
					}
				}
			}
			if (isset($data['selTargetShiire'])) {
				foreach($data['selTargetShiire'] as $value) {
					if(strpos($value,'-') === false) {
						$checkShiireList = $data['selTargetShiire'];
					} else {
						$tmpArray = explode('-', $value);
						$checkShiireList[] = sprintf('%09d', $tmpArray[1]) . sprintf('%05d', $tmpArray[2]);
					}
				}
			}
			foreach($toukouData['selToukouLst'] as $key => $value) {
				if ($key == 3) {
					// 企業
					if (isset($checkKigyouList)) {
						foreach($value as $toukousaki) {
							// $data['selTargetKigyo'] 選んだ投稿先企業
							if(in_array($toukousaki['ｺｰﾄﾞ'], $checkKigyouList)){
								$tmpCode = $toukousaki['ｺｰﾄﾞ'];
								if ($tmpCode == '99999999999999'){
									// tmpCode = '';
									// 全ては、全てのみ
									$selToukouLstKigyou[] = array(
										'名称' => $toukousaki['名称'],
										'ｺｰﾄﾞ' => $toukousaki['ｺｰﾄﾞ'],
										'選択ﾌﾗｸﾞ' => $toukousaki['選択ﾌﾗｸﾞ']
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
										'名称' => $tmpCode . $toukousaki['名称'],
										'ｺｰﾄﾞ' => $toukousaki['ｺｰﾄﾞ'],
										'選択ﾌﾗｸﾞ' => $toukousaki['選択ﾌﾗｸﾞ']
								);
							}
						}
					}
				} else if ($key == 2) {
					// 仕入先
					if (isset($checkShiireList)) {
						foreach($value as $toukousaki) {
							// $data['selTargetShiire'] 選んだ投稿先仕入先
							if(in_array($toukousaki['ｺｰﾄﾞ'], $checkShiireList)){
								$tmpCode = $toukousaki['ｺｰﾄﾞ'];
								if ($tmpCode == '99999999999999'){
									// $tmpCode = '';
									// 全ては、全てのみ
									$selToukouLstShiire[] = array(
										'名称' => $toukousaki['名称'],
										'ｺｰﾄﾞ' => $toukousaki['ｺｰﾄﾞ'],
										'選択ﾌﾗｸﾞ' => $toukousaki['選択ﾌﾗｸﾞ']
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
										'名称' => $tmpCode . $toukousaki['名称'],
										'ｺｰﾄﾞ' => $toukousaki['ｺｰﾄﾞ'],
										'選択ﾌﾗｸﾞ' => $toukousaki['選択ﾌﾗｸﾞ']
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
				'hidCategory' => $data['selCategory'],
				'hidBbs' => $data['selBbs'],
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
				'hidToukouSbt' => $data['hidToukouSbt'] ?? 0,
				'hidToukouPtn' => $data['selToukouPtn'] ?? '',
				'hidToukouInf' => $data['txtToukouInf'] ?? '',
				'hidChikuList' => $data['hidChikuList'],
				'hidGyotaiList' => $data['hidGyotaiList'],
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

		$keiziban = Hash::combine($dao->kensakuKeizibanMasterList($data['selCategory'] ?? key($category)), '{n}.cd', '{n}.name');
		$category = Hash::combine($dao->commonCategoryList(), '{n}.cd', '{n}.name');
		$pattern = Hash::combine($dao->commonPatternList(), '{n}.cd', '{n}.name');

		if ($submitParam['hidToukouPtn'] == '00000000') {
			$data['sbt'] = '個別';
			$submitParam['hidToukouSbt'] = 1;
		// } elseif ($submitParam['hidToukouPtn'] == '99999999') {
		// 	$data['sbt'] = '全て';
		// 	$submitParam['hidToukouSbt'] = 0;
		} else {
			$data['sbt'] = $pattern[$submitParam['hidToukouPtn']];
			$submitParam['hidToukouSbt'] = 2;
		}

		$data['categoryName'] = $category[$data['selCategory']];
		$data['bbsName'] = $keiziban[$data['selBbs']];

		$fileList = $dao->commonFileNames($data['hidSysDate']);

		$this->set(
			compact(
				'submitParam',
				'data',
				'hikitugiData',
				'hidSysDate',
				'fileList',
				'comType',
				'selToukouLstKigyou',
				'selToukouLstShiire'
			)
		);
	}

	public function fileUpload(){
		$this->autoRender = false;
		$this->viewBuilder()->enableAutoLayout(false);

		$dao = new BbsIntDao($this);
		$data = $this->request->getData()
		+ $this->request->getQuery();
		$this->response = $this->response->withType('text');

		try{
			$this->transaction(function () use ($data) {
				$dao = new BbsIntDao($this);
				if(!empty($data['hidDelFlg'])){
					$dao->fileUploadDeleteFile($data);
				}

				if($data['fileInput']['error'] == UPLOAD_ERR_NO_FILE){
					return;
				}

				if(!empty(array_filter($data['fileInput'] ?? [])) && !$dao->fileUploadIsUploadable($data)){
					throw new AspitException("空き容量がありません。\n添付ファイルを登録するには、過去の添付ファイルを削除して空き容量を作ってください。");
				}

				if(($data['fileInput']['error'] ?? false) && $data['fileInput']['error'] != UPLOAD_ERR_NO_FILE){
					throw new AspitException('ファイル容量が越えています。');
				}

				if(!empty($data['fileInput']['tmp_name'])){
					$dao->fileUploadInsertWKFile($data);
				}
			});
		}catch(AspitException $e){
			if($e->getCode() == CODE_SQL_DUPLICATE_KEY){
				echo json_encode(['success' => false, 'message' => '同じ名前のファイルは登録できません。' ]);
			}else{
				echo json_encode(['success' => false, 'message' => $e->getMessage() ]);
			}
			return;
		}


		echo json_encode(['success' => true, 'message' => '' ]);
	}

	public function wkFileDownload(){
		$this->autoRender = false;
		$this->viewBuilder()->enableAutoLayout(false);

		$data = $this->request->getQuery();

		$dao = new BbsIntDao($this);
		$file = $dao->WKfileDownloadGetFile($data['fileName'], $data['sysDate'], $data['seqNo'] ?? 0, $data['toukouCd'] ?? '');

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

		$dao = new BbsIntDao($this);
		$dao->commonDeleteWkFiles($data);
	}

	/**
	 *
	 */
	public function delete() {
		$this->logger->debug('社内掲示板記事削除確認画面');
		$this->logger->debug('BbsIntController->delete：記事削除確認');
		$this->initializeForPortalIndex('社内掲示板');

		if(!in_array($this->getAspitSession()->logonUserType(), [UserType::SHIIRE, UserType::HONBU, UserType::TENPO])){
			$portalUrl = AspitPath::getPortalUrl($this->Cookie->read($this->AspitAuth::COOKIE_LOGON_PAGE_TYPE));
			throw new UnauthorizedAccessException($portalUrl);
		}

		$aspitSession = $this->getAspitSession();
		$logonComCode = $aspitSession->logonComCode();		// 企業CD
		$logonBrcCode = $aspitSession->logonBrcCode();		// 店舗CD取得
		$logonUserType = $aspitSession->logonUserType();	// 利用者区分
		$comType = $logonUserType;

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

		$dao = new BbsIntDao($this);

		$resultMessage = "";
		if ($data['hidFlgDel'] == 1) {
			//hidFlgDel=1の場合削除処理
			$dao->deleteDeleteData($data);

			$resultMessage = "削除が完了しました。";
		}else{
			$afGetBbsIntData = $dao->commonGetBBSDataSingleRecord($data);
			$files = $dao->detailGetFileList($data);

			$data['apintDispMode'] = 2;

			$toukouData = $dao->tourokuInitData($data);
			if ($afGetBbsIntData[0]['投稿先パターン名'] == '') {
				// パターン名が取得出来ていない場合、個別
				$afGetBbsIntData[0]['投稿先パターン名'] = $toukouData['apintToukouInf'];
			}

			// 投稿先リスト
			$selToukouLstKigyou = [];
			$selToukouLstShiire = [];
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
										'名称' => $toukousaki['名称'],
										'ｺｰﾄﾞ' => $toukousaki['ｺｰﾄﾞ'],
										'選択ﾌﾗｸﾞ' => $toukousaki['選択ﾌﾗｸﾞ']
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
										'名称' => $tmpCode . $toukousaki['名称'],
										'ｺｰﾄﾞ' => $toukousaki['ｺｰﾄﾞ'],
										'選択ﾌﾗｸﾞ' => $toukousaki['選択ﾌﾗｸﾞ']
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
										'名称' => $toukousaki['名称'],
										'ｺｰﾄﾞ' => $toukousaki['ｺｰﾄﾞ'],
										'選択ﾌﾗｸﾞ' => $toukousaki['選択ﾌﾗｸﾞ']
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
										'名称' => $tmpCode . $toukousaki['名称'],
										'ｺｰﾄﾞ' => $toukousaki['ｺｰﾄﾞ'],
										'選択ﾌﾗｸﾞ' => $toukousaki['選択ﾌﾗｸﾞ']
								);
							}
						}
					}
				}
			}
			// if (count($selToukouLstKigyou) > 0) {
			// 	$toukouData['selToukouLst'] = array(3, $selToukouLstKigyou);
			// 	$selToukouLst = array_column($selToukouLstKigyou, '名称');
			// } else {
			// 	$toukouData['selToukouLst'] = array(2, $selToukouLstShiire);
			// 	$selToukouLst = array_column($selToukouLstShiire, '名称');
			// }
		}

		$this->setAsideMenu();
		$this->set(
			compact(
				'data',
				'afGetBbsIntData',
				'resultMessage',
				'comType',
				'files',
				'selToukouLstKigyou',
				'selToukouLstShiire'
				)
		);
	}

	/**
	 * 画像表示部分の処理
	 */
	public function filedownload()
	{
		$this->logger->debug('社内掲示板ファイル読み込み');
		$this->logger->debug('BbsIntController->filedownload：ファイル読み込み表示');

		$this->initializeForPortalIndex('社内掲示板');

		$data = array();
		$data = $this->request->getQuery();

		$dao = new BbsIntDao($this);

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
	 * 画像表示部分の処理
	 */
	public function filedownloadkaito()
	{
		$this->logger->debug('社内掲示板ファイル読み込み');
		$this->logger->debug('BbsIntController->filedownloadKaito：ファイル読み込み表示');

		$this->initializeForPortalIndex('社内掲示板');

		$data = array();
		$data = $this->request->getQuery()
		+ [
			'hidToukouCd' => '',
			'hidImageFlg' => '',
			'hidPdfFlg' => '',
			'hidFileRealOld' => ''
		];

		$dao = new BbsIntDao($this);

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
	 * 社内掲示板投稿先一覧（AJAX専用）
	 * @throws BadRequestException
	 */
	public function sendList() {
		if(!$this->request->is('ajax')) {
			throw new BadRequestException();
		}
		$this->logger->debug('社内掲示板投稿先一覧');
		$this->logger->debug('BbsIntController->sendList：社内掲示板投稿先一覧処理');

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

		$dao = new BbsIntDao($this);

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
	 * 社内掲示板返信削除確認（AJAX専用）
	 * @throws BadRequestException
	 */
	public function henshinDel() {
		if(!$this->request->is('ajax')) {
			throw new BadRequestException();
		}
		$this->logger->debug('社内掲示板返信削除確認');
		$this->logger->debug('BbsIntController->henshinDel：社内掲示板返信削除確認処理');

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

		$dao = new BbsIntDao($this);
		if ($data['hidFlgDel'] == 1) {
			//1の場合削除処理
			if ($dao->henshinDelGetKaitouFlagString($data) == '1') {
				//回答ﾌﾗｸﾞが'1'の場合、削除不可
				throw new BadRequestException();
			}

			$this->autoRender = false;
			$this->viewBuilder()->enableAutoLayout(false);
			//回答データの削除
			$dao->henshinDelDeleteKaitou($data);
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
	 * 社内掲示板回答返信画面（ajax専用）
	 * @throws BadRequestException
	 */
	public function kaitou() {
		if(!$this->request->is('ajax')) {
			throw new BadRequestException();
		}
		$this->logger->debug('社内掲示板回答返信');
		$this->logger->debug('BbsIntController->kaitou：社内掲示板回答返信処理');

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

		$dao = new BbsIntDao($this);


		if($data['hidSeqNo'] == 0) {
			// 掲示板情報取得
			$bbsData = $dao->kaitouGetBbsInfomations($data);
			$kaitouData = ['txtTitle' => "Re:" . $bbsData[0]['ﾀｲﾄﾙ']];
		} else {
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
		if($data['hidSeqNo'] == 0 || $data['hidUpdFlg'] == 1 &&  $data['hidParentSeqNo'] == 0) {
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
			$dispData['file'] = $bbsData[0]['ファイル'];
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
			$dispData['file'] = $bbsData[0]['ファイル'] ?? [];
			$dispData['youkaito'] = ($bbsData[0]['要回答ﾌﾗｸﾞ'] == '1') ? '有り' : 'なし';
			$dispData['juyo'] = $bbsData[0]['重要ﾌﾗｸﾞ'];
			$dispData['keisaifrom'] = '';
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
	 * 社内掲示板回答返信確認画面(ajax専用)
	 * @throws BadRequestException
	 */
	public function kaitouKakunin() {
		if(!$this->request->is('ajax')) {
			throw new BadRequestException();
		}
		$this->logger->debug('社内掲示板回答返信確認');
		$this->logger->debug('BbsIntController->kaitouKakunin：社内掲示板回答返信確認処理');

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

		$dao = new BbsIntDao($this);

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
			// 前画面で回答から遷移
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
	 * (社内掲示板回答返信確認画面)回答内容メール送信処理
	 * @param array $data
	 */
	private function kaitouKakuninSendKaitouMail($data) {

		$aspitSession = $this->getAspitSession();
		$comType = $aspitSession->logonUserType();

		if(($comType == UserType::HONBU) Or ($comType == UserType::TENPO)) {

			$dao = new BbsIntDao($this);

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
			$vKigyoName = $xData[0]['企業略称'];
			$vTenpoName = $xData[0]['店舗名称'];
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
				$vstrTargetKigyo = $xData[$xIdx]['仕入先CD'];
				$vstrTargetTenpo = $xData[$xIdx]['営業所CD'];
				$vblnAllTargetFlg = ($xData[$xIdx]['営業所CD'] == "99999");

				//SQL実行
				$xTmpData = $dao->kaitouKakuninGetMailContents($vstrTargetKigyo, $vstrTargetTenpo, $vblnAllTargetFlg);

				//データ件数分、メール送信処理
				For ($xTmpIdx = 0; $xTmpIdx < count($xTmpData); $xTmpIdx++) {
					$vMailSendAddress = $xTmpData[$xTmpIdx]['ﾒｰﾙｱﾄﾞﾚｽ'];
					$xkigyoCd = $xTmpData[$xTmpIdx]['仕入先CD'];
					$xTenpoCd = $xTmpData[$xTmpIdx]['営業所CD'];
					If (!$this->kaitouKakuninSendMail($vMailSendAddress, $xSubject, $xBody)) {
						//メール送信失敗
						$xErrorLogTxt = "";
						$xErrorLogTxt .= "【投稿番号】" . $data['hidToukouCd'];
						$xErrorLogTxt .= "【メールアドレス】" . $vMailSendAddress;
						$xErrorLogTxt .= "【仕入先CD】" . $xkigyoCd;
						$xErrorLogTxt .= "【営業所CD】" . $xTenpoCd;
						//Call csOutputLogTxt(Err.Number, "afSendMail(kakunin.asp):メール送信失敗" . xErrorLogTxt, "Error",$apstrtProcid)
					}
				}
			}
		}
	}

	/**
	 * (社内掲示板回答返信確認画面)メール件名作成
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
		$xSubject .= "【社内掲示板】";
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
	 * (社内掲示板回答返信確認画面)メール本文作成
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
		// $xFrom_Mail = "<" . self::MAIL_ADDRESS_FROM . ">";
		// $xRply_To   = "<" . self::MAIL_ADDRESS_FROM . ">";

		//////// ②メール送信処理 //////

		//署名の設定
		$xMailSign = "";
		$xMailSign .= "ご利用ありがとうございました\r\n";
		$xMailSign .= "*********************************************************\r\n";
		$xMailSign .= "** 株式会社ＡＳＰＩＴ" . "\r\n";
		$xMailSign .= "** 問合せURL : https://*******/+++++++/\r\n";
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

	//////////////////////////////////////////////////////////////////////////////////
	//////////////////////////////////////////////////////////////////////////////////
	/////これよりカテゴリマスタ部分/////////////////////////////////////////////////////////////
	//////////////////////////////////////////////////////////////////////////////////
	//////////////////////////////////////////////////////////////////////////////////

	/**
	 * カテゴリマスタ検索一覧画面
	 *
	 * URL:/ASPIT_BASE/bbs/catetop で呼ばれる
	 */
	public function categoryTop(){
	    $this->logger->debug('社内掲示板カテゴリマスタ検索画面');
	    $this->logger->debug('BBSIntController->catetop：検索画面表示');
	    $this->initializeForPortalIndex('社内掲示板カテゴリマスタ');

	    //本部、仕入先のみ使用可能
	    if(!in_array($this->getAspitSession()->logonUserType(), [UserType::HONBU,UserType::SHIIRE])){
	        $portalUrl = AspitPath::getPortalUrl($this->Cookie->read($this->AspitAuth::COOKIE_LOGON_PAGE_TYPE));
	        throw new UnauthorizedAccessException($portalUrl);
	    }
	    $dao = new BbsIntDao($this);
	    $data = $this->request->getData();

	    //echo '<pre>'.print_r($data,true).'</pre>';
	    //初期化処理
	    $data += [
	        // 引き継ぎパラメーターの復帰処理
	        'apintDispNum' => $data['hidDispNum2'] ?? $data['hidDispNum'] ?? 10,
	        'hidMovePage' => 1,
	        'apintcodeFrom' => $data['hidintcodeFrom'] ?? '',
	        'apintcodeTo' => $data['hidintcodeTo'] ?? '',
	        'apstrKeyword' => $data['hidstrKeyword'] ?? '',
	        'apintHyoujijunjo' => $data['hidintHyoujijunjo'] ?? '1'
	    ];
	    //ここで上の処理の上書きをしている
	    $this->request = $this->request->withParsedBody($data);

        //引継ぎデータ積込
	    $hikitugiData = [
	        'hidDispNum' => $data['hidDispNum2'] ?? $data['apintDispNum'],//件数用
	        'hidMovePage' => $data['hidMovePage2'] ?? $data['hidMovePage'],//ページングセレクト用
	        'hidintcodeFrom' => $data['apintcodeFrom'],
	        'hidintcodeTo' => $data['apintcodeTo'],
	        'hidstrKeyword' => $data['apstrKeyword'],
	        'hidintHyoujijunjo' => $data['apintHyoujijunjo']
	    ];

	    $kensakuData = [
	        'dispNum' => $data['hidDispNum2'] ?? $data['apintDispNum'] ?? 10,//件数用
	        'hidMovePage' => $data['hidMovePage2'] ?? $data['hidMovePage'] ?? 1,//ページングセレクト用
	        'selcodeFrom' => $data['apintcodeFrom'],
	        'selcodeTo' => $data['apintcodeTo'],
	        'txtKeyword' => $data['apstrKeyword'],
	        'apintHyoujijunjo' => $data['apintHyoujijunjo']
	    ];

	    //表示モードフラグ
	    $DispDispMode = $data['hidDispMode'] ?? 1 ?: 1;

	    list($afGetCateMasData,$SearchDataCount) = $dao->afGetCateMasData($kensakuData,$DispDispMode);

	    $this->setAsideMenu();
	    //表示用変数のセット
	    $this->set(compact( 'data',
	        'afGetCateMasData',
	        'SearchDataCount',
	        'hikitugiData'
	        ));

	}

	/**
	 * カテゴリマスタ登録画面
	 *
	 * URL:/ASPIT_BASE/bbs/cateTouroku で呼ばれる
	 */
	public function categoryTouroku(){
	    $this->logger->debug('社内掲示板カテゴリマスタ登録画面');
	    $this->logger->debug('BBSIntController->cateTouroku：登録画面表示');
	    $this->initializeForPortalIndex('社内掲示板カテゴリマスタ');

	    //本部、仕入先のみ使用可能
	    if(!in_array($this->getAspitSession()->logonUserType(), [UserType::HONBU,UserType::SHIIRE])){
	        $portalUrl = AspitPath::getPortalUrl($this->Cookie->read($this->AspitAuth::COOKIE_LOGON_PAGE_TYPE));
	        throw new UnauthorizedAccessException($portalUrl);
	    }
	    $dao = new BbsIntDao($this);
	    $data = $this->request->getData();

	    //検索画面でわたってきたhidを受け取り詰め替え
	    $hikitugiData = [
	        'hidDispNum' => $data['hidDispNum'] ?? '10',
	        'hidMovePage' => $data['hidMovePage'] ?? '1',
	        'hidintcodeFrom' => $data['hidintcodeFrom'] ?? '',
	        'hidintcodeTo' => $data['hidintcodeTo'] ?? '' ,
	        'hidstrKeyword' => $data['hidstrKeyword'] ?? '' ,
	        'hidintHyoujijunjo' => (int)($data['hidintHyoujijunjo'] ?? '1'),
	        'hidcateCd' => $data['hidcateCd'] ?? ""
	    ];
	    //引継ぎデータ確認用
	    //echo '<pre>'.print_r($data,true).'</pre>';

	    //カテゴリCDがわたってきた場合(一覧編集押下時)
	    if (!empty($data["hidcateCd"])){
	        //◆ 投稿画面での入力初期値を取得 ◆
	        $toukouData = $dao->afGetCateToukouInitData($data);

	        $data += [
	            // 初期値の表示
	            'apintcode' => $toukouData['掲示板ｶﾃｺﾞﾘCD'] ?? '',
	            'apstrMeishou' => $toukouData['掲示板ｶﾃｺﾞﾘ名称'] ?? '',
	            'apintHyoujijun' => $toukouData['表示順'] ?? 0,
	        ];
	        $this->request = $this->request->withParsedBody($data);
	    }

	    $this->setAsideMenu();
	    //表示用変数のセット
	    $this->set(compact( 'data',
	        'afGetTopMessageSearchData',
	        'toukouData',
	        'hikitugiData'
	        ));
	}

	/**
	 * カテゴリマスタ登録確認画面
	 *
	 * URL:/ASPIT_BASE/bbs/cateKakunin で呼ばれる
	 */
	public function categoryKakunin(){
	    $this->logger->debug('社内掲示板カテゴリマスタ登録確認画面');
	    $this->logger->debug('BBSIntController->cateKakunin：登録確認画面表示');
	    $this->initializeForPortalIndex('社内掲示板カテゴリマスタ');

	    //本部、仕入先のみ使用可能
	    if(!in_array($this->getAspitSession()->logonUserType(), [UserType::HONBU,UserType::SHIIRE])){
	        $portalUrl = AspitPath::getPortalUrl($this->Cookie->read($this->AspitAuth::COOKIE_LOGON_PAGE_TYPE));
	        throw new UnauthorizedAccessException($portalUrl);
	    }
	    $dao = new BbsIntDao($this);
	    $data = $this->request->getData();

	    //検索画面でわたってきたhidを受け取り詰め替え
	    $hikitugiData = [
	        'hidDispNum' => $data['hidDispNum'] ?? '',
	        'hidMovePage' => $data['hidMovePage'] ?? '',
	        'hidintcodeFrom' => $data['hidintcodeFrom'] ?? '',
	        'hidintcodeTo' => $data['hidintcodeTo'] ?? '' ,
	        'hidstrKeyword' => $data['hidstrKeyword'] ?? '' ,
	        'hidintHyoujijunjo' => $data['hidintHyoujijunjo'] ?? '1',
	        'hidcateCd' => $data['hidcateCd'],
	      //入力内容
	        'apintcode' => $data['apintcode'] ?? '',
	        'apstrMeishou' => $data['apstrMeishou'] ?? '',
	        'apintHyoujijun' => $data['apintHyoujijun'] ?? 0,
	    ];

	    //引継ぎデータ確認用
	    //echo '<pre>'.print_r($data,true).'</pre>';

        //hidDelete2がある場合削除処理を行う
	    if(!empty($data['hidDelete2'])){

	        //削除前最終紐づきチェック
	        $hidcateCd = $this->request->getData('hidcateCd');

	        $Delchk = $dao->afCateDeleteChk($hidcateCd);

	        if($Delchk >= 1){
	            $Message = "掲示板マスタが登録されているため削除できませんでした。";
	        }else{
	            //削除実行
	            $DeleteCount = $dao->afCateDelete($data);
	            $Message = "削除が完了しました。";
	        }
	        $this->setAsideMenu();
            //表示
            $this->set(compact('data', 'DeleteCount', 'hikitugiData','Message'));
            $this->viewBuilder()->setTemplate('category_kanryou');
            return;
	    }

	    //更新の場合
	    if(!empty($data['hidUpdate'])){
            //登録用データ
    	    $SubmitData = [
    	        'cateCd' => $hikitugiData['hidcateCd'] ?? '' ,
    	        'meishou' => $hikitugiData['apstrMeishou'] ?? '' ,
    	        'hyoujijun' => $hikitugiData['apintHyoujijun'] ?? '' ,
    	    ];
    	    //echo '<pre>'.print_r($data,true).'</pre>';

    	        //更新実行
    	        $UpdateCount = $dao->afCateUpdate($SubmitData);
    	        $Message = "修正が完了しました。";
    	    $this->setAsideMenu();
    	    //表示
    	    $this->set(compact('data', 'UpdateCount', 'hikitugiData','Message'));
    	    $this->viewBuilder()->setTemplate('category_kanryou');
    	    return;
	    }

	    //新規の場合
	    if(!empty($data['hidShinki'])){
	        //登録用データ
	        $SubmitData = [
	            'cateCd' => $hikitugiData['apintcode'] ?? '' ,
	            'meishou' => $hikitugiData['apstrMeishou'] ?? '' ,
	            'hyoujijun' => $hikitugiData['apintHyoujijun'] ?? '' ,
	        ];
	        //echo '<pre>'.print_r($data,true).'</pre>';
	        //登録前最終コード重複チェック
	        $apintcatecd = $this->request->getData('apintcode');

	        $Subchk =  $dao->afGetCatecodeChk($apintcatecd);

	        //重複している　かつ　更新前と更新後が自身のコードでない場合    (自身の更新は重複していても問題ないため)
	        if($Subchk == 1){
	            $Message = "指定されたコードは既に使用されていたため登録できませんでした。";
	        }else{
	            //新規登録実行
	            $SubmitCount = $dao->afShinkiCate($SubmitData);
	            $Message = "登録が完了しました。";
	        }
	        $this->setAsideMenu();
	        //表示
	        $this->set(compact('data', 'SubmitCount', 'hikitugiData','Message'));
	        $this->viewBuilder()->setTemplate('category_kanryou');
	        return;
	    }
	    $this->setAsideMenu();
	    //表示用変数のセット
	    $this->set(compact( 'data',
	        'hikitugiData'
	        ));
	}


	/**
	 * カテゴリマスタコード重複チェック
	 *
	 */
	public function ajaxCodeChk(){
	    if(!$this->request->is('ajax')) {
	        throw new BadRequestException();
	    }
	    $this->viewBuilder()->enableAutoLayout(false);

	    $dao = new BbsIntDao($this);
	    $apintcode = $this->request->getData('apintcode');
        //重複チェック実行
	    $Catemasuchk = $dao->afGetCatecodeChk($apintcode);

    	    $data = [
    	        'success' => true
    	    ];

	    $this->viewBuilder()->setClassName('Json');
	    $this->set([
	        'data' => $Catemasuchk,
	        '_serialize' => ['data']
	    ]);
	}


	/**
	 * 掲示板マスタ紐づきチェック
	 *
	 */
	public function ajaxMasterChk(){
	    if(!$this->request->is('ajax')) {
	        throw new BadRequestException();
	    }
	    $this->viewBuilder()->enableAutoLayout(false);
	    // 	    $this->autoRender = false;
	    $dao = new BbsIntDao($this);
	    $hidcateCd = $this->request->getData('hidcateCd');
	    //紐づけチェック実行
	    $Sonzaichk = $dao->afCateDeleteChk($hidcateCd);

	    $data = [
	        'success' => true
	    ];

	    $this->viewBuilder()->setClassName('Json');
	    $this->set([
	        'data' => $Sonzaichk,
	        '_serialize' => ['data']
	    ]);
	}



	//////////////////////////////////////////////////////////////////////////////////
	//////////////////////////////////////////////////////////////////////////////////
	/////これより掲示板マスタ部分////////////////////////////////////////////////////////////
	//////////////////////////////////////////////////////////////////////////////////
	//////////////////////////////////////////////////////////////////////////////////


	/**
	 * 掲示板マスタ検索一覧画面
	 *
	 * URL:/ASPIT_BASE/bbs/masterTop で呼ばれる
	 */
	public function masterTop(){
	    $this->logger->debug('社内掲示板マスタ検索画面');
	    $this->logger->debug('BBSIntController->masterTop：検索画面表示');
	    $this->initializeForPortalIndex('社内掲示板マスタ');

	    //本部、仕入先のみ使用可能
	    if(!in_array($this->getAspitSession()->logonUserType(), [UserType::HONBU,UserType::SHIIRE])){
	        $portalUrl = AspitPath::getPortalUrl($this->Cookie->read($this->AspitAuth::COOKIE_LOGON_PAGE_TYPE));
	        throw new UnauthorizedAccessException($portalUrl);
	    }
	    $dao = new BbsIntDao($this);
	    $data = $this->request->getData();

	    // 初期化処理
	    $data += [
	        // 引き継ぎパラメーターの復帰処理
	        'apintDispNum' => $data['hidDispNum2'] ?? $data['hidDispNum'] ?? 10,
	        'hidMovePage' => 1,
	        'apintcodeFrom' => $data['hidintcodeFrom'] ?? '',
	        'apintcodeTo' => $data['hidintcodeTo'] ?? '',
	        'apstrKeyword' => $data['hidstrKeyword'] ?? '',
	        'apintSCateCd' => $data['hidSCateCd'] ?? '',
	        'apintHyoujijunjo' => $data['hidintHyoujijunjo'] ?? '1'
	    ];
	    //ここで上の処理の上書きをしている
	    $this->request = $this->request->withParsedBody($data);

	    //引継ぎデータ積込
	    $hikitugiData = [
	        'hidDispNum' => $data['hidDispNum2'] ?? $data['apintDispNum'] ?? 10,
	        'hidMovePage' =>  $data['hidMovePage2'] ?? $data['hidMovePage'] ?? 1,
	        'hidintcodeFrom' => $data['apintcodeFrom'],
	        'hidintcodeTo' => $data['apintcodeTo'],
	        'hidstrKeyword' => $data['apstrKeyword'],
	        'hidSCateCd' => $data['apintSCateCd'],
	        'hidintHyoujijunjo' => $data['apintHyoujijunjo']
	    ];

	    $kensakuData = [
	        'dispNum' => $data['hidDispNum2'] ?? $data['apintDispNum'] ?? 10,
	        'hidMovePage' =>  $data['hidMovePage2'] ?? $data['hidMovePage'] ?? 1,
	        'selcodeFrom' => $data['apintcodeFrom'],
	        'selcodeTo' => $data['apintcodeTo'],
	        'txtKeyword' => $data['apstrKeyword'],
	        'selCateCd' => $data['apintSCateCd'],
	        'apintHyoujijunjo' => $data['apintHyoujijunjo']
	    ];

	    //表示モードフラグ
	    $DispDispMode = $data['hidDispMode'] ?? 1 ?: 1;

        //セレクタ）カテゴリマスタ名称取得
	    $category = Hash::combine($dao->commonCategoryList(), '{n}.cd', '{n}.name');

	    list($afGetMasterData,$SearchDataCount) = $dao->afGetMasterData($kensakuData,$DispDispMode);

	    $this->setAsideMenu();
	    //表示用変数のセット
	    $this->set(compact( 'data',
	        'category',
	        'afGetMasterData',
	        'SearchDataCount',
	        'hikitugiData'
	        ));

	}

	/**
	 * 掲示板マスタ登録画面
	 *
	 * URL:/ASPIT_BASE/bbs/masterTouroku で呼ばれる
	 */
	public function masterTouroku(){
	    $this->logger->debug('掲示板マスタ登録画面');
	    $this->logger->debug('BBSIntController->masterTouroku：登録画面表示');
	    $this->initializeForPortalIndex('社内掲示板マスタ');

	    //本部、仕入先のみ使用可能
	    if(!in_array($this->getAspitSession()->logonUserType(), [UserType::HONBU,UserType::SHIIRE])){
	        $portalUrl = AspitPath::getPortalUrl($this->Cookie->read($this->AspitAuth::COOKIE_LOGON_PAGE_TYPE));
	        throw new UnauthorizedAccessException($portalUrl);
	    }
	    $dao = new BbsIntDao($this);
	    $data = $this->request->getData();

	    //検索画面でわたってきたhidを受け取り詰め替え
	    $hikitugiData = [
	        //検索用
	        'hidDispNum' => $data['hidDispNum'] ?? '10',
	        'hidMovePage' => $data['hidMovePage'] ?? '1',
	        'hidintcodeFrom' => $data['hidintcodeFrom'] ?? '',
	        'hidintcodeTo' => $data['hidintcodeTo'] ?? '' ,
	        'hidSCateCd' => $data['hidSCateCd'] ?? '',
	        'hidstrKeyword' => $data['hidstrKeyword'] ?? '' ,
	        'hidintHyoujijunjo' => $data['hidintHyoujijunjo'] ?? '1',
            //編修・削除用
	        'hidCateCd' => $data['hidCateCd'] ?? "",
	        'hidMasterCd' => $data['hidMasterCd'] ?? ""

	    ];
	    //引継ぎデータ確認用
	    //echo '<pre>'.print_r($data,true).'</pre>';

	    //セレクトボックス）カテゴリマスタ名称取得
	    $category = Hash::combine($dao->commonCategoryList(), '{n}.cd', '{n}.name');

	    //カテゴリCD、マスタCDがわたってきた場合(一覧編集押下時)
	    if (!empty($data["hidCateCd"]) ){
	        //◆ 登録画面での入力初期値を取得 ◆
	        $toukouData = $dao->afGetMasterTourokuInitData($data);

	        $data += [
	            // 初期値の表示
	            'apintCateCd' => $toukouData['掲示板ｶﾃｺﾞﾘCD'] ?? '',
	            'apstrMeishou' => $toukouData['掲示板名称'] ?? '',
	            'apintHyoujijun' => $toukouData['表示順'] ?? 0,
	        ];
	        $this->request = $this->request->withParsedBody($data);
	    }

	    $this->setAsideMenu();
	    //表示用変数のセット
	    $this->set(compact( 'data',
	        'category',
	        'toukouData',
	        'hikitugiData'
	        ));
	}

	/**
	 * 掲示板マスタ登録確認画面
	 *
	 * URL:/ASPIT_BASE/bbs/masterKakunin で呼ばれる
	 */
	public function masterKakunin(){
	    $this->logger->debug('掲示板マスタ登録確認画面');
	    $this->logger->debug('BBSIntController->masterKakunin：登録確認画面表示');
	    $this->initializeForPortalIndex('社内掲示板マスタ');

	    //本部、仕入先のみ使用可能
	    if(!in_array($this->getAspitSession()->logonUserType(), [UserType::HONBU,UserType::SHIIRE])){
	        $portalUrl = AspitPath::getPortalUrl($this->Cookie->read($this->AspitAuth::COOKIE_LOGON_PAGE_TYPE));
	        throw new UnauthorizedAccessException($portalUrl);
	    }
	    $dao = new BbsIntDao($this);
	    $data = $this->request->getData();

	    //検索画面でわたってきたhidを受け取り詰め替え
	    $hikitugiData = [
	        //検索用
	        'hidDispNum' => $data['hidDispNum'] ?? '10',
	        'hidMovePage' => $data['hidMovePage'] ?? '1',
	        'hidintcodeFrom' => $data['hidintcodeFrom'] ?? '',
	        'hidintcodeTo' => $data['hidintcodeTo'] ?? '' ,
	        'hidSCateCd' => $data['hidSCateCd'],
	        'hidstrKeyword' => $data['hidstrKeyword'] ?? '' ,
	        'hidintHyoujijunjo' => $data['hidintHyoujijunjo'] ?? '1',
	        //編修・削除用
	        'hidCateCd' => $data['hidCateCd'] ?? "",
	        'hidMasterCd' => $data['hidMasterCd'] ?? "",

	        //入力内容
	        'apintcode' => $data['apintcode'] ?? '',
	        'apstrMeishou' => $data['apstrMeishou'] ?? '',
	        'apintCateCd' => $data['apintCateCd'] ?? 0,
	        'apintHyoujijun' => (int)($data['apintHyoujijun'] ?? 0)
	    ];

	    //引継ぎデータ確認用
	    //echo '<pre>'.print_r($data,true).'</pre>';

	    //カテゴリ名称表示用
	    $category = Hash::combine($dao->commonCategoryList(), '{n}.cd', '{n}.name');
	    $data['categoryName'] = $category[$data['apintCateCd']];

	    //削除の場合（hidDelete2がある場合削除処理を行う）
	    if(!empty($data['hidDelete2'])){

	        //削除前最終紐づきチェック
	        $hidmasterCd = $this->request->getData('hidMasterCd');
	        $hidcateCd = $this->request->getData('hidCateCd');

	        $Delchk = $dao->afMasterDeleteChk($hidcateCd,$hidmasterCd);

	        if($Delchk == 1){
                $Message = "掲示板が投稿されているため削除できませんでした。";
	        }else{
    	        //削除実行
    	        $DeleteCount = $dao->afMasterDelete($data);
    	        $Message = "削除が完了しました。";
	        }
	        $this->setAsideMenu();
	        //表示
	        $this->set(compact('data', 'hikitugiData' ,'Message'));
	        $this->viewBuilder()->setTemplate('master_kanryou');
	        return;
	    }

	    //更新の場合
	    if(!empty($data['hidUpdate'])){
	        //登録用データ
	        $SubmitData = [
	            'CateCd' => $hikitugiData['apintCateCd'] ?? '',
	            'hidCateCd' => $hikitugiData['hidCateCd'] ?? '' ,
	            'hidMasterCd' => $hikitugiData['hidMasterCd'] ?? '' ,
	            'meishou' => $hikitugiData['apstrMeishou'] ?? '' ,
	            'hyoujijun' => $hikitugiData['apintHyoujijun'] ?? '' ,
	        ];
	        //echo '<pre>'.print_r($data,true).'</pre>';

    	        //登録前最終コード重複チェック
    	        $apintcode = $this->request->getData('hidMasterCd');
    	        $apintcatecd = $this->request->getData('apintCateCd');

    	        $Subchk =  $dao->afGetMastercodeChk($apintcode,$apintcatecd);

    	    //重複している　かつ　更新前と更新後が自身のコードでない場合　　(自身の更新は重複していても問題ないため)
    	    if($Subchk == 1 && $data['hidCateCd'] != $data['apintCateCd']){
	            $Message = "指定されたコードは既に使用されていたため更新できませんでした。";
	        }else{
            //更新実行
    	        $UpdateCount = $dao->afMasterUpdate($SubmitData);
    	        $Message = "修正が完了しました。";
	        }
	        $this->setAsideMenu();
	        //表示
	        $this->set(compact('data', 'UpdateCount', 'hikitugiData' ,'Message'));
	        $this->viewBuilder()->setTemplate('master_kanryou');
	        return;
	    }

	    //新規の場合
	    if(!empty($data['hidShinki'])){
	        //登録用データ
	        $SubmitData = [
	            'MasterCd' => $hikitugiData['apintcode'] ?? '' ,
	            'meishou' => $hikitugiData['apstrMeishou'] ?? '' ,
	            'CateCd' => $hikitugiData['apintCateCd'] ?? '' ,
	            'hyoujijun' => $hikitugiData['apintHyoujijun'] ?? ''
	        ];
	        //echo '<pre>'.print_r($data,true).'</pre>';

	        //登録前最終コード重複チェック
	        $apintcode = $this->request->getData('apintcode');
	        $apintcatecd = $this->request->getData('apintCateCd');

	        $Subchk =  $dao->afGetMastercodeChk($apintcode,$apintcatecd);

	        if($Subchk == 1){
	            $Message = "指定されたコードは既に使用されていたため登録できませんでした。";
	        }else{
	            //登録実行
    	        $SubmitCount = $dao->afShinkiMaster($SubmitData);
    	        $Message = "登録が完了しました。";
	        }
	        $this->setAsideMenu();
	        //表示
	        $this->set(compact('data', 'SubmitCount', 'hikitugiData' ,'Message'));
	        $this->viewBuilder()->setTemplate('master_kanryou');
	        return;
	    }
	    $this->setAsideMenu();
	    //表示用変数のセット
	    $this->set(compact( 'data',
	        'hikitugiData'
	        ));
	}

	/**
	 * 掲示板紐づきチェック
	 *
	 */
	public function ajaxKeijibanChk(){
	    if(!$this->request->is('ajax')) {
	        throw new BadRequestException();
	    }
	    $this->viewBuilder()->enableAutoLayout(false);
	    // 	    $this->autoRender = false;
	    $dao = new BbsIntDao($this);
	    $hidmasterCd = $this->request->getData('hidMasterCd');
	    $hidcateCd = $this->request->getData('hidCateCd');
	    //紐づけチェック実行
	    $Sonzaichk = $dao->afMasterDeleteChk($hidcateCd,$hidmasterCd);

	    $data = [
	        'success' => true
	    ];

	    $this->viewBuilder()->setClassName('Json');
	    $this->set([
	        'data' => $Sonzaichk,
	        '_serialize' => ['data']
	    ]);
	}


	/**
	 * マスタコード重複チェック
	 *
	 */
	public function ajaxKeijibanCodeChk(){
	    if(!$this->request->is('ajax')) {
	        throw new BadRequestException();
	    }
	    $this->viewBuilder()->enableAutoLayout(false);

	    $dao = new BbsIntDao($this);
	    $apintcode = $this->request->getData('apintcode');
	    $apintcatecd = $this->request->getData('apintCateCd');
	    //重複チェック実行
	    $MasterCodechk = $dao->afGetMastercodeChk($apintcode,$apintcatecd);

	    $data = [
	        'success' => true
	    ];

	    $this->viewBuilder()->setClassName('Json');
	    $this->set([
	        'data' => $MasterCodechk,
	        '_serialize' => ['data']
	    ]);
	}

	/**
	 * 投稿先選択
	 */
	function pop(){

		if(!$this->request->is('ajax')) {
			throw new BadRequestException();
		}
		$this->logger->debug('社内掲示板：投稿先選択');
		$this->logger->debug('InfController->pop：投稿先選択');

		$data = $this->request->getData();
		$data += [
			// 引き継ぎパラメーターの復帰処理
			'apintDispNum' => $data['hidDispNum'] ?? 10, // 表示件数
			'hidMovePage' => 1,
			'apintPhase' => $data['hidPhase'] ?? false,
			'apintMotoGamen' => $data['hidMotoGamen'] ?? 0,
			'apintSelectMode' => $data['hidSelectMode'] ?? 0, // 初期値は0：業態表示、１：地区
			'apintToukouList' => $data['hidToukouList'] ?? false,
			'apintCodeFrom' => $data['hidCodeFrom'], // コード
			'apintCodeTo' => $data['hidCodeTo'], // コード
			'apstrMeisho' => $data['hidMeisho'] ?? false // 業態/地区名称
		];
		if(empty($data['apintSelectMode'])){
			$data['apintSelectMode'] = 0;
		}
		// 引き継ぎパラメータのセット
		$hikitugiData = [
			'hidDispNum' => $data['apintDispNum'],
			'hidMovePage' => $data['hidMovePage'],
			'hidDispMode' => $data['hidDispMode'],
			'hidToukouCd' => $data['apintToukouCd'],
			'hidPhase' => $data['apintPhase'],
			'hidMotoGamen' => $data['apintMotoGamen'],
			'hidSelectMode' => $data['apintSelectMode'],
			'hidToukouList' => $data['apintToukouList'],
			'hidCodeFrom' => $data['apintCodeFrom'],
			'hidCodeTo' => $data['apintCodeTo'],
			'hidMeisho' => $data['apstrMeisho'],
			'hidSysDate' => $data['hidSysDate'] ?? '',
		];
		// 検索用の変数セット
		$kensakuData = [
			'apintDispNum' => $data['apintDispNum'],
			'hidMovePage' => $data['hidMovePage'],
			'hidSelectMode' => $data['apintSelectMode'] ?? 0,
			'txtCodeFrom' => $data['apintCodeFrom'],
			'txtCodeTo' => $data['apintCodeTo'],
			'txtMeisho' => $data['apstrMeisho']
		];


		$aspitId = substr($this->getAspitSession()->aspitId(), 0,20);
		if ($data['hidSessionId'] == '') {
			$data['hidSessionId'] = $aspitId;
		}
		$userType = $this->getAspitSession()->logonUserType();

		$dao = new BbsIntDao($this);
		$rows = $dao->kensakuToukousaki($kensakuData);
		$toukousakiList = $rows[0];
		$searchDataCount = $rows[1];

 		$gyoutaiList = array();
 		$i = 0;
 		foreach($toukousakiList as $key => $val){
 			$gyoutaiList[$val['CD']] = $val['名称'];
			$i++;
		}

		$this->set(compact('kensakuData', 'toukousakiList', 'searchDataCount', 'gyoutaiList', 'hikitugiData'));

		$this->render('pop1');
	}

	/**
	 *	掲示板カテゴリ-掲示板マスタリストの取得
	 *	@param array $data 投稿データ
	 *  @return array		掲示板カテゴリ-掲示板マスタリストを返す
	 */
	private function getMasterDataList($data){

		if(empty($data)){
			return false;
		}
		// カテゴリ・マスタリスト整形部分
		$masterList = array();
		foreach($data as $key => $val){
			$masterList[$val['掲示板カテゴリCD']] = NULL;
		}
		foreach($data as $key => $val){
			foreach($masterList as $k => $v){
				if($k == $val['掲示板カテゴリCD']){
					$masterList[$k][$val['掲示板CD']] = NULL;
				}
			}
			$masterList[$val['掲示板カテゴリCD']][$val['掲示板CD']]['apintCategoryCd'] = $val['掲示板カテゴリCD'];
			$masterList[$val['掲示板カテゴリCD']][$val['掲示板CD']]['掲示板カテゴリ名称'] = $val['掲示板ｶﾃｺﾞﾘ名称'];
			$masterList[$val['掲示板カテゴリCD']][$val['掲示板CD']]['apintBbsCd'] = $val['掲示板CD'];
			$masterList[$val['掲示板カテゴリCD']][$val['掲示板CD']]['掲示板名称'] = $val['掲示板名称'];
			$masterList[$val['掲示板カテゴリCD']][$val['掲示板CD']]['hidDispMode'] = 2;
			//$masterList[$val['掲示板カテゴリCD']][$val['掲示板CD']]['全未読総数'] += $val['未読総数'];
		}
		foreach($masterList as $key => $masterLoop){
			foreach($masterLoop as $k => $master){
				foreach($data as $num => $toukou){
					if($master['apintBbsCd'] == $toukou['掲示板CD'] && $master['apintCategoryCd'] == $toukou['掲示板カテゴリCD']){
						if(!isset($masterList[$key][$toukou['掲示板CD']]['全未読総数'])){
							$masterList[$key][$toukou['掲示板CD']]['全未読総数'] = 0;
						}
						$masterList[$key][$toukou['掲示板CD']]['全未読総数'] += $toukou['未読総数'];
					}
				}
			}
		}
		return $masterList;
	}

	private function setAsideMenu(){
		$topDao = new TopDao($this);
		// ポータル設定の取得
		$portalControl = $topDao->commonGetPortalcontrol();
		// 企業設定の取得
		$kigyoSetting = $topDao->commonGetItiranInfo($portalControl);
		$kigyoSetting['NEW表示期間'] = $portalControl['NEW表示期間'];

		$dao = new BbsIntDao($this);
		// サイドバー用投稿データ取得
		$aside = array();
		$toukouDataAside = $dao->indexGetBbsIntraList($aside);
		// サイドバー用掲示板カテゴリリスト、掲示板マスタリスト取得
		$categoryAsideList = array();
		foreach($toukouDataAside as $key => $val){
			$categoryAsideList[$val['掲示板カテゴリCD']] = NULL;
		}
		foreach($toukouDataAside as $key => $val){
			foreach($categoryAsideList as $k => $v){
				if($k == $val['掲示板カテゴリCD']){
					$categoryAsideList[$k]['apintCategoryCd'] = $val['掲示板カテゴリCD'];
					$categoryAsideList[$k]['掲示板カテゴリ名称'] = $val['掲示板ｶﾃｺﾞﾘ名称'];
				}
			}
		}
		// 設定情報の取得
		$defaultConfigData = $dao->commonFindPortalControl(); // 初期設定データ取得
		$portalConfigData = $dao->commonPortalConfigData(); // ﾎﾟｰﾀﾙ設定データ取得
		if(empty($portalConfigData['表示行数_社内掲示板'])){
			$portalConfigData['表示行数_社内掲示板'] = $defaultConfigData['ｲﾝﾄﾗ表示件数'];
		}
		$portalConfigData['NEW表示期間'] = $defaultConfigData['NEW表示期間'];

		$masterAsideList = self::getMasterDataList($toukouDataAside);
		$this->set(compact('kigyoSetting','categoryAsideList', 'masterAsideList'));
	}

	/**
	 * 社内掲示板投稿先選択画面(ajax専用)
	 * @throws BadRequestException
	 */
	function toukousakiSentaku(){
		if(!$this->request->is('ajax')) {
			throw new BadRequestException();
		}
		$this->logger->debug('社内掲示板：投稿先選択');
		$this->logger->debug('BbsIntController->toukousakiSentaku：投稿先選択');

		$data = $this->request->getData();
		$data += [
			// パラメータ設定
			'hidMotoGamen' => $data['hidMotoGamen'] ?? 0,				// 呼出し元画面、0:登録／修正画面、1:パターン修正
			'hidSelectMode' => $data['hidSelectMode'] ?? 0, 			// 初期値は0：業態表示、１:地区、2:企業、3:仕入先
			'hidToukouList' => $data['hidToukouList'] ?? false,			// 投稿先の選択リスト
			'hidLayerDispNum' => $data['hidLayerDispNum'] ?? 10, 		// 表示件数
			'hidLayerDataCount' => $data['hidLayerDataCount'] ?? 1,		// データ件数
			'hidLayerMovePage' => $data['hidLayerMovePage'] ?? 1,		// ページ番号
			'hidLayerMaxPage' => $data['hidLayerMaxPage'] ?? 1,			// 最大ページ番号
			// 業態/地区
			'apintCodeFrom' => $data['apintCodeFrom'] ?? '',			// コードFrom
			'apintCodeTo' => $data['apintCodeTo'] ?? '', 				// コードTo
			'apstrMeisho' => $data['apstrMeisho'] ?? false, 			// 名称
			// 店舗/営業所
			'apintTenpoCodeFrom' => $data['apintTenpoCodeFrom'] ?? '',	// 店舗／営業所コードFrom
			'apintTenpoCodeTo' => $data['apintTenpoCodeTo'] ?? '',		// 店舗／営業所コードTo
			'apstrTenpoMeisho' => $data['apstrTenpoMeisho'] ?? false,	// 店舗／営業所名称
			'hidSessionId' => $data['hidSessionId'] ?? '', 				// SessionId
			// パターン登録する
			'chkRegist' => $data['chkRegist'] ?? ''
		];
		// 共通処理
		self::toukousakiSentaku_Sub($data);
	}

	/**
	 * 社内掲示板投稿先選択画面再表示(ajax専用)
	 * @throws BadRequestException
	 */
	function toukousakiSentakuReloaded(){
		if(!$this->request->is('ajax')) {
			throw new BadRequestException();
		}
		$this->logger->debug('社内掲示板：投稿先選択再表示');
		$this->logger->debug('BbsIntController->toukousakiSentakuReloaded：投稿先選択再表示');

		$data = $this->request->getData();

		// 前回の検索条件復帰

		// 業態/地区
		$data['apintCodeFrom'] = $data['txtCodeFrom'];				// コードFrom
		$data['apintCodeTo'] = $data['txtCodeTo'];	 				// コードTo
		$data['apstrMeisho'] = $data['txtMeisho']; 					// 名称
		// 店舗/営業所
		$data['apintTenpoCodeFrom'] = $data['txtTenpoCodeFrom'];	// 店舗／営業所コードFrom
		$data['apintTenpoCodeTo'] = $data['txtTenpoCodeTo'];		// 店舗／営業所コードTo
		$data['apstrTenpoMeisho'] = $data['txtTenpoMeisho'];		// 店舗／営業所名称

		// 共通処理
		self::toukousakiSentaku_Sub($data);
		// レンダー
		$this->render('/portal/BbsInt/toukousaki_sentaku');
	}

	/**
	 * 社内掲示板投稿先選択画面共通共通処理
	 */
	private function toukousakiSentaku_Sub($data){
		$comType = $this->getAspitSession()->logonUserType();
		if($comType == UserType::SHIIRE) {	// 仕入先
			$data['hidSelectMode'] = 2;
		}
		// 検索用の変数セット
		$kensakuData = [
			'hidSelectMode' => $data['hidSelectMode'] ?? 0,
			'txtCodeFrom' => $data['apintCodeFrom'],
			'txtCodeTo' => $data['apintCodeTo'],
			'txtMeisho' => $data['apstrMeisho'],
			'txtTenpoCodeFrom' => $data['apintTenpoCodeFrom'],
			'txtTenpoCodeTo' => $data['apintTenpoCodeTo'],
			'txtTenpoMeisho' => $data['apstrTenpoMeisho']
		];

		$dao = new BbsIntDao($this);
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
				// 上位のチェック済みリストが有る場合のみ
				foreach($rows as $key => $val) {
					if (in_array($val['CD'], $cdList)) {
						$tempoList[] = [
							'cd' => intval($val['CD']),
							'nm' => $val['名称'],
							'kcd' => intval($val['企業CD']),
							'tcd' => intval($val['店舗CD']),
							'tnm' => $val['店舗名称']
						];
					}
				}
			} else {
				foreach($tempoList as $key => $tmp) {
					if ($tmp['cd'] == '') {
						// 上位CDが無い場合、パターン選択していないので、業態を調べて格納する
						$rowkey = array_search($tmp['tcd'], array_column($rows, '店舗CD'));
						$tempoList[$key]['cd'] = intval($rows[$rowkey]['CD']);
						$tempoList[$key]['nm'] = $rows[$rowkey]['名称'];
					}
				}
			}
			$toukousakiData['tempos'] = array_merge(array_unique($tempoList, SORT_REGULAR));
			$data['hidToukouList'] = json_encode($toukousakiData, JSON_NUMERIC_CHECK);
		}

 		$gyoutaiList = array();
 		$i = 0;
 		foreach($toukousakiList as $key => $val){
 			$gyoutaiList[$val['CD']] = array('NM' => $val['名称']);
			$i++;
		}

		$this->set(compact('data', 'toukousakiList', 'gyoutaiList', 'comType', 'kensakuData'));
	}

	/**
	 * 社内掲示板投稿先パターン登録画面(ajax専用)
	 * @throws BadRequestException
	 */
	function patternTouroku(){
		if(!$this->request->is('ajax')) {
			throw new BadRequestException();
		}
		$this->logger->debug('社内掲示板：投稿先パターン登録');
		$this->logger->debug('BbsIntController->patternTouroku：投稿先パターン登録');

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
				if (in_array($tempo['cd'], $cdList)) {
					// 上位のチェック有りデータ
					$tourokuList[] = array(
						'cd' => $tempo['cd'],
						'kcd' => $tempo['kcd'],
						'tcd' => 99999);
				} else {
					// 上位のチェック無しデータ
					$tourokuList[] = array(
						'cd' => $tempo['cd'],
						'kcd' => $tempo['kcd'],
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
			if ($data['comType'] == '2') {
				$tourokuData['selectMode'] = 2;
			}
			$dao = new BbsIntDao($this);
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
				$gyoutaiList[$val['cd']] = array('NM' => $val['nm']);
				$i++;
			}
		}

		$this->set(compact('data', 'toukousakiList', 'gyoutaiList', 'cdList', 'comType'));
	}

	/**
	 * 社内掲示板投稿先パターン修正画面(ajax専用)
	 * @throws BadRequestException
	 */
	function patternTeisei(){
		if(!$this->request->is('ajax')) {
			throw new BadRequestException();
		}
		$this->logger->debug('社内掲示板：投稿先パターン修正');
		$this->logger->debug('BbsIntController->patternTeisei：社内掲示板：投稿先パターン修正');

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
				if (in_array($tempo['cd'], $cdList)) {
					// 上位のチェック有りデータ
					$tourokuList[] = array(
						'cd' => $tempo['cd'],
						'kcd' => $tempo['kcd'],
						'tcd' => 99999);
				} else {
					// 上位のチェック無しデータ
					$tourokuList[] = array(
						'cd' => $tempo['cd'],
						'kcd' => $tempo['kcd'],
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

			$dao = new BbsIntDao($this);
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

			$dao = new BbsIntDao($this);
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
				$dao = new BbsIntDao($this);
				$toukousakis = $dao->kensakuSelectPattern($kensakuData);
				$data['hidSelectMode'] = $toukousakis[0];
				$cdList = [];
				foreach($toukousakis[1] as $key => $val){
					$tempoList[] = array(
						'cd' => $val['CD'],
						'nm' => $val['名称'],
						'kcd' => $val['投稿先企業CD'],
						'tcd' => $val['投稿先店舗CD'],
						'tnm' => $val['店舗名称']
					);
					if ($val['全ﾌﾗｸﾞ'] == 1) {
						$cdList[] = array(
							'cd' => $val['CD'],
							'nm' => $val['名称']);
					}
				}
				$toukousakiData['cds'] = array_merge(array_unique($cdList, SORT_REGULAR));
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
				$gyoutaiList[$val['cd']] = array('NM' => $val['nm']);
				$i++;
			}
		}

		$this->set(compact('data', 'toukousakiList', 'gyoutaiList', 'cdList', 'comType'));
	}
}
