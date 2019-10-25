<?php
/**
 * Aspit
 */
declare(strict_types = 1);

namespace App\Controller\Portal;

use App\Controller\Portal\Dao\BbsInt\BbsIntDao;
use App\Controller\Portal\Dao\Top\TopDao;
use App\Controller\Portal\Dao\TopMessage\TopMessageDao;
use App\Common\Exception\UnauthorizedAccessException;
use App\Common\Utility\AspitPath;
use App\Common\Item\AspitItem;
use App\Common\Exception\AspitException;
use App\Common\Dao\Portal\BaseAspitPortalDao;
use Cake\Event\Event;
use Cake\Utility\Hash;
use App\Common\Enum\UserType;


class TopMessageController extends BaseAspitPortalController {
    /** 画面Revision。 */
    const REVISION = '17.8.7';

	public function beforeFilter(Event $event){
		$this->initializeForPortalIndex("トップメッセージ");//ブラウザタイトル
		return parent::beforeFilter($event);
	}
	/**
	 * 初期表示処理
	 */
	/**
	 * トップメッセージ検索結果一覧表示
	 *
	 * URL:/ASPIT_BASE/TopMessage/
	 */
	public function index()
	{
	    $this->logger->debug('トップメッセージ検索結果一覧');
	    $this->logger->debug('TopMessageController->list：トップメッセージ検索結果画面表示');
        //本部、店舗のみ利用可能にする制御 他ユーザからはURL直たたきでもアクセスできない
	    if(!in_array($this->getAspitSession()->logonUserType(), [UserType::HONBU, UserType::TENPO])){
	        $portalUrl = AspitPath::getPortalUrl($this->Cookie->read($this->AspitAuth::COOKIE_LOGON_PAGE_TYPE));
	        throw new UnauthorizedAccessException($portalUrl);
	    }

	    $logonUserType = $this->getAspitSession()->logonUserType(); //利用者区分取得
	    $data = $this->request->getData();

	    $this->setAsideMenu();

	    //引継ぎデータ確認用


	    if($logonUserType == 3){
	        // 初期化処理(本部)
            $data += [
                // 引き継ぎパラメーターの復帰処理
                'apintDispNum' => $data['hidDispNum2'] ?? $data['hidDispNum'] ?? 10,
                'hidMovePage' => 1,
                'apstrKensakuNaiyou' => $data['hidSrcKensakuNaiyou'] ?? '',
                'apintFrom_Y' => $data['hidSrcFromYear'] ?? date('Y'),
                'apintFrom_M' => $data['hidSrcFromMonth'] ?? date('m'),
                'apintFrom_D' => $data['hidSrcFromDay'] ?? date('d'),
                'apintTo_Y' => $data['hidSrcToYear'] ?? date(''),
                'apintTo_M' => $data['hidSrcToMonth'] ?? date(''),
                'apintTo_D' => $data['hidSrcToDay'] ?? date(''),
                'apintKensakuTaisyo' => $data['hidSrcKensakuTaisyo'] ?? 0,
            ];
	    }
	    else
	    {
    	    // 初期化処理(店舗)
    	    $data += [
    	        // 引き継ぎパラメーターの復帰処理
    	        'apintDispNum' => $data['hidDispNum2'] ?? $data['hidDispNum'] ?? 10,
    	        'hidMovePage' => 1,
    	        'apstrKensakuNaiyou' => $data['hidSrcKensakuNaiyou'] ?? '',
    	        'apintFrom_Y' => $data['hidSrcFromYear'] ?? date('Y'),
    	        'apintFrom_M' => $data['hidSrcFromMonth'] ?? date('m'),
    	        'apintFrom_D' => $data['hidSrcFromDay'] ?? date('d'),
    	        'apintTo_Y' => $data['hidSrcToYear'] ?? date('Y'),
    	        'apintTo_M' => $data['hidSrcToMonth'] ?? date('m'),
    	        'apintTo_D' => $data['hidSrcToDay'] ?? date('d'),
    	        'apintKensakuTaisyo' => $data['hidSrcKensakuTaisyo'] ?? 0,
    	    ];
	    }
	    //ここで上の処理の上書きをしている
	    $this->request = $this->request->withParsedBody($data);

	    $hikitugiData = [
	        'hidDispNum' => $data['hidDispNum2'] ?? $data['apintDispNum'],
	        'hidMovePage' => $data['hidMovePage2'] ?? $data['hidMovePage'],
	        'hidSrcKensakuNaiyou' => $data['apstrKensakuNaiyou'],
	        'hidSrcFromYear' => $data['apintFrom_Y'],
	        'hidSrcFromMonth' => $data['apintFrom_M'],
	        'hidSrcFromDay' => $data['apintFrom_D'],
	        'hidSrcToYear' => $data['apintTo_Y'],
	        'hidSrcToMonth' => $data['apintTo_M'],
	        'hidSrcToDay' => $data['apintTo_D'],
	        'hidSrcKensakuTaisyo' => $data['apintKensakuTaisyo'],
	    ];
	    //検索に必要な情報を画面側から左の変数に
	    $kensakuData = [
	        'dispNum' => $data['hidDispNum2'] ?? $data['apintDispNum'],
	        'hidMovePage' => $data['hidMovePage2'] ?? $data['hidMovePage'],
	        'txtKeyword' => $data['apstrKensakuNaiyou'],
	        'selFromYear' => $data['apintFrom_Y'],
	        'selFromMonth' => $data['apintFrom_M'],
	        'selFromDay' => $data['apintFrom_D'],
	        'selToYear' => $data['apintTo_Y'],
	        'selToMonth' => $data['apintTo_M'],
	        'selToDay' => $data['apintTo_D'],
	        'apintKensakuTaisyo' => $data['apintKensakuTaisyo'],
	    ];

	    //表示モードフラグ
	    $DispDispMode = $data['hidDispMode'] ?? 1 ?: 1;

	    $dao = new TopMessageDao($this);
        //検索用CD取得
	    $afGetKensakuCD = $dao->afGetKensakuCD();

	    //検索結果表示トップメッセージ取得(切り出し後) ※ここでは$kensakuDataの$dataしか渡していない　検索に必要なもののみ
	    //戻り値は$viewRows,$SearchDataCount
	    list($afGetTopMessageSearchData,$SearchDataCount) = $dao->afGetTopMessageListData($kensakuData,$afGetKensakuCD,$DispDispMode);

		// 検索部の掲載日の年の範囲
		$minYear = date_create(date('Y'))->modify('-2 year')->format('Y');
		$maxYear = date_create(date('Y'))->modify('+1 year')->format('Y');
		if($this->getAspitSession()->logonUserType() == UserType::TENPO){
			$maxYear = date_create(date('Y'))->format('Y');
		}
		
		$this->addJsNumberParameter('MIN_YEAR', $minYear);
		$this->addJsNumberParameter('MAX_YEAR', $maxYear);

	    //表示用変数のセット
	    $this->set(compact( 'data',
	        'afGetTopMessageSearchData',
	        'afGetKensakuCD',
	        'SearchDataCount',
			'hikitugiData',
			'minYear',
			'maxYear'
	        ));
	}

	/**
	 * 投稿画面
	 *
	 * URL:/ASPIT_BASE/Topmessage/touroku
	 */
	public function touroku(){
	    $this->logger->debug('トップメッセージ投稿画面');
	    $this->logger->debug('TopMessageController->touroku：投稿画面表示');
	    $this->initializeForPortalIndex('トップメッセージ');
	    $dao = new TopMessageDao($this);

	    if(!in_array($this->getAspitSession()->logonUserType(), [UserType::HONBU])){
	        $portalUrl = AspitPath::getPortalUrl($this->Cookie->read($this->AspitAuth::COOKIE_LOGON_PAGE_TYPE));
	        throw new UnauthorizedAccessException($portalUrl);
	    }
	    $this->setAsideMenu();

	    $data = $this->request->getData() + [
	    ];
	    //投稿画面側で検索画面でわたってきたhidを受け取り詰め替え
	    $hikitugiData = [
	        'hidDispNum' => $data['hidDispNum'] ?? '',
	        'hidMovePage' => $data['hidMovePage'] ?? '',
	        'hidSrcKensakuNaiyou' => $data['hidSrcKensakuNaiyou'] ?? '',
	        'hidSrcFromYear' => $data['hidSrcFromYear'] ?? '',
	        'hidSrcFromMonth' => $data['hidSrcFromMonth'] ?? '',
	        'hidSrcFromDay' => $data['hidSrcFromDay'] ?? '',
	        'hidSrcToYear' => $data['hidSrcToYear'] ?? '',
	        'hidSrcToMonth' => $data['hidSrcToMonth'] ?? '',
	        'hidSrcToDay' => $data['hidSrcToDay'] ?? '',
	        'hidSrcKensakuTaisyo' => $data['hidSrcKensakuTaisyo'] ?? '',
	        'toukouNo' => $data['toukouNo'] ?? ""
	    ];

	    //引継ぎデータ確認用


	    //直営店舗以外が存在するか
	    $chokueichk = $dao->afGetChokueichk();

	    //投稿番号がわたってきた場合(編集押下時)
	    if (!empty($data["toukouNo"])){
    	        //◆ 投稿画面での入力初期値を取得 ◆
    	        $toukouData = $dao->afGetInitData($data);

        	    // 取得した時間を切り出す 2018-01-01 なので
        	    list($fy, $fm, $fd) = explode('/', $toukouData['投稿開始日']); // 文字列の分解
        	    list($ty, $tm, $td) = explode('/', $toukouData['投稿終了日']); // 文字列の分解

        	    $data += [
        	        // 初期値の表示
        	        'apstrTourokuNaiyou1' => $toukouData['内容1'] ?? '',
        	        'apstrTourokuNaiyou2' => $toukouData['内容2'] ?? '',
        	        'selFrom_Y' => $fy,'selFrom_M' => $fm,'selFrom_D' => $fd,
        	        'selTo_Y' => $ty,'selTo_M' => $tm,'selTo_D' => $td,
        	        'apintToukouTaisyo' => $toukouData['検索対象'] ?? 0,
        	        'toukouNo' => $toukouData['投稿番号']
        	    ];
        	    $this->request = $this->request->withParsedBody($data);
	    }else{
	    	$to_day = strtotime('next month previous day');
	    	$data += [
					'selFrom_Y' => date('Y')
					,'selFrom_M' => date('m')
					,'selFrom_D' => date('d')
					,'selTo_Y' => date('Y', $to_day)
					,'selTo_M' => date('m', $to_day)
					,'selTo_D' => date('d', 	$to_day),
			];
        	$this->request = $this->request->withParsedBody($data);
	    }

		// 掲載日の年の範囲
		$minYear = date_create(date('Y'))->modify('-2 year')->format('Y');
		$maxYear = date_create(date('Y'))->modify('+1 year')->format('Y');
		$this->addJsNumberParameter('MIN_YEAR', $minYear);
		$this->addJsNumberParameter('MAX_YEAR', $maxYear);

	    //表示用変数のセット
	    $this->set(compact( 'data',
	        'chokueichk',
	        'afGetTopMessageSearchData',
	        'afGetKensakuCD',
	        'toukouData',
	        'hikitugiData',
			'minYear',
			'maxYear'
	        ));
	}

	/**
	 * 確認画面
	 *
	 * URL:/ASPIT_BASE/Topmessage/kakunin
	 */
	public function kakunin(){
	    $this->logger->debug('トップメッセージ確認画面');
	    $this->logger->debug('TopMessageController->touroku：確認画面表示');
	    $this->initializeForPortalIndex('トップメッセージ');
	    $dao = new TopMessageDao($this);

	    if(!in_array($this->getAspitSession()->logonUserType(), [UserType::HONBU])){
	        $portalUrl = AspitPath::getPortalUrl($this->Cookie->read($this->AspitAuth::COOKIE_LOGON_PAGE_TYPE));
	        throw new UnauthorizedAccessException($portalUrl);
	    }

	    $this->setAsideMenu();
        $data = $this->request->getData();

        //投稿画面側で検索画面でわたってきたhidを受け取り詰め替え
        $hikitugiData = [
            'hidDispNum' => $data['hidDispNum'] ?? '',
            'hidMovePage' => $data['hidMovePage'] ?? '',
            'hidSrcKensakuNaiyou' => $data['hidSrcKensakuNaiyou'] ?? '',
            'hidSrcFromYear' => $data['hidSrcFromYear'] ?? '',
            'hidSrcFromMonth' => $data['hidSrcFromMonth'] ?? '',
            'hidSrcFromDay' => $data['hidSrcFromDay'] ?? '',
            'hidSrcToYear' => $data['hidSrcToYear'] ?? '',
            'hidSrcToMonth' => $data['hidSrcToMonth'] ?? '',
            'hidSrcToDay' => $data['hidSrcToDay'] ?? '',
            'hidSrcKensakuTaisyo' => $data['hidSrcKensakuTaisyo'] ?? '',
            'toukouNo' => $data['toukouNo'] ?? '',
            'hidDelete' => $data['hidDelete'] ?? '',
         //入力内容
            'apstrTourokuNaiyou1' => $data['apstrTourokuNaiyou1'] ?? '',
            'apstrTourokuNaiyou2' => $data['apstrTourokuNaiyou2'] ?? '',
            'selFrom_Y' => $data['selFrom_Y'] ?? '',
            'selFrom_M' => $data['selFrom_M'] ?? '',
            'selFrom_D' => $data['selFrom_D'] ?? '',
            'selTo_Y' => $data['selTo_Y'] ?? '',
            'selTo_M' => $data['selTo_M'] ?? '',
            'selTo_D' => $data['selTo_D'] ?? '',
            'apintToukouTaisyo' => $data['apintToukouTaisyo'] ?? 0,
            'toukouNo' => $data['toukouNo'] ?? ''
        ];

        if(empty($data['hidDelete'])){
            //編集・登録用データ(リネーム)&表示
            $data += [
                'apstrTourokuNaiyou1' => $data['apstrTourokuNaiyou1'] ?? '',
                'apstrTourokuNaiyou2' => $data['apstrTourokuNaiyou2'] ?? '',
                'apintTKFromYear' => $data['selFrom_Y'] ?? '',
                'apintTKFromMonth' => $data['selFrom_M'] ?? '',
                'apintTKFromDay' => $data['selFrom_D'] ?? '',
                'apintTKToYear' => $data['selTo_Y'] ?? '',
                'apintTKToMonth' => $data['selTo_M'] ?? '',
                'apintTKToDay' => $data['selTo_D'] ?? '',
                'apintToukouTaisyo' => $data['apintToukouTaisyo'] ?? 0,
                'toukouNo' => $data['toukouNo'] ?? ''
            ];
        }


        //削除モード
	    if(!empty($data['hidDelete'])){
	        //◆ トップメッセージ投稿内容を取得 ◆
	        $DeleteData = $dao->afGetInitData($data);
	        // 取得した時間を切り出す 2018-01-01 なので
	        list($fy, $fm, $fd) = explode('/', $DeleteData['投稿開始日']); // 文字列の分解
	        list($ty, $tm, $td) = explode('/', $DeleteData['投稿終了日']); // 文字列の分解

	        $data += [
	            // 初期値の表示
	            'apstrTourokuNaiyou1' => $DeleteData['内容1'] ?? '',
	            'apstrTourokuNaiyou2' => $DeleteData['内容2'] ?? '',
	            'selFrom_Y' => $fy,'selFrom_M' => $fm,'selFrom_D' => $fd,
	            'selTo_Y' => $ty,'selTo_M' => $tm,'selTo_D' => $td,
	            'apintToukouTaisyo' => $DeleteData['検索対象'] ?? 0,
	            'toukouNo' => $DeleteData['投稿番号']
	        ];
	        $this->request = $this->request->withParsedBody($data);

	    }

	    //◆投稿先データ取得◆
	    $Toukousaki = $dao->afGetToukousakiData($data);

	    //表示用変数のセット
	    $this->set(compact( 'data',
	        'SubmitData',
	        'Toukousaki',
	        'toukouData',
	        'hikitugiData'
	        ));
	 }

	/**
	 * 完了画面
	 *
	 * URL:/ASPIT_BASE/Topmessage/kanryou
	 */
	public function kanryou(){
	    $this->logger->debug('トップメッセージ確認画面');
	    $this->logger->debug('TopMessageController->touroku：確認画面表示');
	    $this->initializeForPortalIndex('トップメッセージ');
	    $dao = new TopMessageDao($this);
	    $data = $this->request->getData();

	    if(!in_array($this->getAspitSession()->logonUserType(), [UserType::HONBU])){
	        $portalUrl = AspitPath::getPortalUrl($this->Cookie->read($this->AspitAuth::COOKIE_LOGON_PAGE_TYPE));
	        throw new UnauthorizedAccessException($portalUrl);
	    }


	    $this->setAsideMenu();

	    //hidを受け取り詰め替え
	    $hikitugiData = [
	        'hidDispNum' => $data['hidDispNum'] ?? '',
	        'hidMovePage' => $data['hidMovePage'] ?? '',
	        'hidSrcKensakuNaiyou' => $data['hidSrcKensakuNaiyou'] ?? '',
	        'hidSrcFromYear' => $data['hidSrcFromYear'] ?? '',
	        'hidSrcFromMonth' => $data['hidSrcFromMonth'] ?? '',
	        'hidSrcFromDay' => $data['hidSrcFromDay'] ?? '',
	        'hidSrcToYear' => $data['hidSrcToYear'] ?? '',
	        'hidSrcToMonth' => $data['hidSrcToMonth'] ?? '',
	        'hidSrcToDay' => $data['hidSrcToDay'] ?? '',
	        'hidSrcKensakuTaisyo' => $data['hidSrcKensakuTaisyo'] ?? '',
	        'toukouNo' => $data['toukouNo'] ?? ""
	    ];

	    //削除処理
	    if(!empty($data['hidDelete'])){
	        //削除SQL
	        $DeleteCount = $dao->afTopMessageDelete($data);

	    }
	    //更新処理
	    elseif (!empty($data['toukouNo'])){
	        //更新SQL
            $UpdateCount = $dao->afTopMessageUpdate($data);

	    }else{
        //新規登録処理
            //新規登録
	        $CurrentSaiban = $dao->afShinki($data);

        }

	    //表示用変数のセット
	    $this->set(compact( 'data',
	        'DeleteCount',//削除件数
	        'UpdateCount',//更新件数
	        'hikitugiData'
	        ));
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

}

