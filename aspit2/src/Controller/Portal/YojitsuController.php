<?php
namespace app\Controller\Portal;

use App\Controller\Portal\BaseAspitPortalFastController;
use App\Controller\Portal\Dao\Yojitsu\YojitsuDao;
use App\Controller\Portal\Dao\MasterDao;
use Cake\Event\Event;
use Cake\Utility\Hash;
use App\Common\Enum\UserType;
use App\Common\Exception\UnauthorizedAccessException;
use App\Common\Utility\AspitPath;
use Cake\Routing\Router;
use Cake\Network\Exception\BadRequestException;
use Cake\Core\Configure;
use App\Common\Exception\AspitNoRecordException;

class YojitsuController extends BaseAspitPortalFastController {
    /**
     * 画面Revision。
     */
    const REVISION = '1.0.0';

    /**
     * 初期処理
     */
    public function initialize()
    {
        // ・BaseAspitPortalControllerの処理を呼ぶ
        parent::initialize ();
        // 画面Revisionの設定
        $this->revision = self::REVISION;
        Configure::load('aspit-environment-portal');

		if($this->isSmartphone() || $this->isTablet()){
			$this->viewBuilder()->setTheme('Smartphone');
		}
    }

    /**
     * 画面初期表示処理用の共通処理。
     *
     * index()アクションの中で呼び出されることを想定。
     *
     * @param string $browserTitle ブラウザタイトル
     */
    protected function initializeForPortalFastIndex(int $titleId, int $titleNo)
    {
        parent::initializeForPortalFastIndex($titleId,$titleNo);
        $this->viewBuilder()->setClassName('AspitPortal');
        $this->viewBuilder()->setLayout('aspit_portal_fast');
    }
    /**
     * 予実一覧画面
     */
    public function index(){
        $this->logger->debug('予実一覧画面');
        $this->logger->debug('YojitsuController->index：トップ');
        $this->initializeForPortalFastIndex(30001,0);

        $comCd=$this->getAspitSession()->workComCode();
        $userType = $this->getAspitSession()->workUserType();
        $brcCd = $this->getAspitSession()->workBrcCode();
        $usrId = $this->getAspitSession()->logonUserId();

        // マスター値取得Dao
        $masterDao = new MasterDao($this);
        // 前日日付
        $lastDay = date_create('today')->modify('-1 day')->format('Y/m/d');
        // 当月度の取得(前日実績なので、前日日付の月度)
        //$togetsudo =$masterDao->getKigyoGetsudo($comCd, "today");
        $togetsudo =$masterDao->getKigyoGetsudo($comCd, $lastDay);

        $isKako = 0;
        $data = $this->request->getData();
        // タイトル
        $data['mainTitle'] = $this->mainTitle;
        $data['subTitle'] = $this->subTitle;
        // ログイン情報
        $data['comCd'] = $comCd;
        $data['userType'] = $userType;
        if($userType==UserType::TENPO){
            // 店舗の場合
            $data['brcCd'] =$brcCd;
        } elseif($userType==UserType::SVR){
            //SVの場合
            $data['usrId']= $usrId;
        }
        // popupはクエリストリングより
        $data['popup'] = $this->request->getQuery('popup');
        // 店舗区分(既存／新規)基準日付
        $tenKbnGetsudo =date_create(strtotime($togetsudo))->modify('-12 month')->format('Y/m');
        $tenKbnDateArr = $masterDao->getKigyoGetsudoDate($comCd, $tenKbnGetsudo);
        $data['tenpoKbnDate'] = $tenKbnDateArr['from'];

        //if($this->request->is('post') && !isset($data['popup'])) {
        if($this->request->is('post')) {
            // 検索条件の編集
            $data['shimeYM'] =sprintf("%04d/%02d",$data['shimeYM_Y'],$data['shimeYM_M']);
            // 過去月度判定
            $isKako = $togetsudo > $data['shimeYM'] ? 1 : 0;
            if($isKako==1) {
                // 過去月度の場合は、月末日取得
                $lastDay = date('Y/m/d', strtotime('last day of' . str_replace('/','-',$data['shimeYM'])));
                //date('Y年m月d日 H:i',strtotime($time_value))
            }
            $data['lastDay'] = $lastDay;
            $data['isPost'] = true;
        } else {
            // 初期表示時（ファーストビュー）
            $data['shimeYM'] = $togetsudo;
            $data['shimeYM_Y'] = substr($togetsudo,0,4);
            $data['shimeYM_M'] = substr($togetsudo,-2);
            $data['lastDay'] = $lastDay;
            $data['isPost'] = false;
        }
        // 店舗ログインの場合は、年月以外の検索条件なし、合計もなし
        $data += [
            // 0:店舗一覧、1:業態一覧、2:地区一覧,(-1:合計無し)
             'rdoDisp' => $userType==UserType::SVR || $userType==UserType::HONBU ? 0 : -1
            ,'selGyotai' => ""
            ,'selChiku' => ""
            ,'rdoTenpoKbn' => -1          // -1:全て、0:既存店舗、1:新規店舗
            ,'rdoFcKbn' => -1               // -1:全て、0:直営店、1:FC店
            // ソート状態、表示・非表示状態
            ,'sortCol' => ""
            ,'sortAscDesc' => ""
            ,'isDetailShow' => false
        ];
        // debug
        //$data['sortCol']="col12";
        //$data['sortAscDesc']="desc";
        //$data['isDetailShow']=true;

        // 初期化
        $exeStsMsg = "";
        $dispDtlCnt = 0;
        $dispColCnt = 0;
        $shukeiYmdhm = "";
        $isRunning = 0;
        $resultList = [];
        $dispRowCnt = 0;
        $jsVal = "";

        // 業態一覧(セレクトボックス)
        $gyotaiList = $masterDao->getGyotaiList($comCd);
        // 地区一覧(セレクトボックス)
        $chikuList = $masterDao->getChikuList($comCd);
        // 掲載日の年の範囲
        $minYear = date_create(date('Y'))->modify('-2 year')->format('Y');
        $maxYear = date_create(date('Y'))->format('Y');
        $this->addJsNumberParameter('MIN_YEAR', $minYear);
        $this->addJsNumberParameter('MAX_YEAR', $maxYear);

        // 予実マスタ確認
        $yojitsuDao = new YojitsuDao($this);
        $colgrps = [];
        $cellInfos = [];
        $yojitsuConfig = $yojitsuDao->commonGetYojitsuConfig($comCd);
        // 予実一覧項目グループの取得
        $colgrps =$yojitsuDao->commonGetColGroupInfoList($comCd,$isKako);
        // 予実一覧項目の取得
        $cellInfos = $yojitsuDao->commonGetCellInfoList($comCd,$isKako);
        $isNoMaster = false;
        if(count($yojitsuConfig)==0 || count($colgrps)==0 || count($cellInfos)==0) {
            $exeStsMsg = "予実一覧マスタに必要なデータが存在しませんでした。";
            $isNoMaster = true;
        }
        $this->set(compact('data','exeStsMsg','gyotaiList','chikuList','minYear','maxYear','isNoMaster'));

        // 以下はPOSTまたは、ポップアップ起動時のみ検索実行
        if(!$isNoMaster && ($data['isPost'] || (isset($data['popup']) && $data['popup'] == 1))) {
            // 存在確認(前月より前)
            $isExist = true;

            // 集計日時の取得
            $shukeiYmdhmRow = $yojitsuDao->commonGetShukeiYmdhm($data);
            if(count($shukeiYmdhmRow) > 0) {
                $shukeiYmdhm =$shukeiYmdhmRow[0]['集計日時'];
                $isRunning = $shukeiYmdhmRow[0]['処理中ﾌﾗｸﾞ'];
            }

            // 前月より前データが存在しない場合
            $zengetsudo =date_create(strtotime($togetsudo))->modify('-1 month')->format('Y/m');
            if($zengetsudo > $data['shimeYM'] ) {
                // データ存在確認
                $isExist = $yojitsuDao->commonIsExistYojitsuData($comCd, $data['shimeYM'], $lastDay);
                if(!$isExist) {
                    if($isRunning == 1) {
                        $exeStsMsg = "現在、最新データ作成処理中です。しばらく時間をあけてから、検索してください。";
                    } else {
                        $exeStsMsg = "データを再作成する必要がありますので「最新データ作成」ボタンを押してください。";
                    }
                }
            }
            // 前月より前でない、または、 前月より前過去データが存在する
            if($isExist) {
                $dispDtlCnt = count(array_filter($cellInfos,function($v) {return($v['詳細項目区分'] == 1);}));
                $dispColCnt = count($cellInfos) - $dispDtlCnt;

                // 画面Javascript初期化用変数設定
                $jsVal = "'colHdr1','sortKeiKbn','sortGrpKey','" . implode("','", array_column($cellInfos, "colkey")) . "'";

                // 予実一覧集計の取得
                $resultList = $yojitsuDao->commonGetYojitsuList($data, $colgrps);
                $dispRowCnt = count($resultList);

                // 実行中メッセージ
                if($dispRowCnt>0 && $isRunning==1) {
                    $exeStsMsg = "現在、最新データ作成処理中です。直近の作成データを表示します。";
                }
                elseif($dispRowCnt==0 && $isRunning==1) {
                    $exeStsMsg = "現在、最新データ作成処理中です。しばらく時間をあけてから、検索してください。";
                }
            }

            $this->set(compact('data','exeStsMsg','dispColCnt','dispDtlCnt','dispRowCnt','jsVal','colgrps','cellInfos','shukeiYmdhm','resultList'));
        }
    }

    /**
     * 最新データ作成（バッチ起動）
     */
    public function createdata() {
        if(!$this->request->is('ajax')) {
            throw new BadRequestException();
        }
        $this->viewBuilder()->enableAutoLayout(false);
        $comCd=$this->getAspitSession()->workComCode();
        $data = $this->request->getData();
        $shimeYM=sprintf("%04d/%02d",$data['shimeYM_Y'],$data['shimeYM_M']);

        //起動中チェック
        $yojitsuDao = new YojitsuDao($this);
        if($yojitsuDao->commonIsBatchRunning($comCd, $shimeYM)) {
            $resultCode = 1;
            $resultMessage = "現在、最新データ作成処理中です。<br>しばらく時間をあけてから、検索してください。";
            $batchId = 0;
        } else {
            //バッチ起動
            $result = $this->callBatch($comCd, $shimeYM);
            if($result['resultCode']==CODE_SUCCESSFUL) {
                $resultMessage = "最新データ作成処理を開始しました。<br>しばらく時間をあけてから、検索してください。";
            } else {
                $resultMessage = $result['resultMessage'];
            }
            $batchId = $result['batchId'];
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'batchId'));
        return;
    }

    public function timeline() {

        $this->logger->debug('予実一覧時系列画面');
        $this->logger->debug('YojitsuController->timeline：時系列');
        $this->initializeForPortalFastIndex(30001,1);

        $this->set('mainTitle', $this->mainTitle);
        $this->set('subTitle', $this->subTitle);

        $data = $this->request->getData();

        $dao = new YojitsuDao($this);
        try {
        	list($kakoKoumoku, $koumoku, $koumokuGroup, $koumokuDatas) = $dao->findYojitsuTimeline($this->request->getData());
        }catch (AspitNoRecordException $e) {
        	$this->set('exMessage', '予実一覧マスタに必要なデータが存在しませんでした。');
        	return;
        }
        $shimeYM = date('Y/m', strtotime($data['targetYear'].'/'.$data['targetMonth'].'/01'));

        $config = $dao->commonGetYojitsuConfig($this->getAspitSession()->workComCode());
        if(!empty($data)){
	        $createDate =  $dao->commonGetShukeiYmdhm(
	        		[
	        				'comCd' => $this->getAspitSession()->workComCode()
	        				, 'shimeYM' => $shimeYM
	        		]);
        }
        $shukeiNm = $dao->findSyukeiName($data);
    	$isYoubi = current($config)['前年実績比較区分'] == 2;

        $this->set(compact('kakoKoumoku', 'koumoku', 'koumokuGroup', 'koumokuDatas', 'createDate','isYoubi', 'shukeiNm', 'shimeYM'));
    }

    /**
     * (共通)バッチ起動
     * @return int
     */
    private function callBatch($comCd, $shimeYM) : array
    {
        //バッチ起動
        // debug
        $command = Configure::read('AspitPortal.path.batch.dotNet') . '\Yojitsu\batYojitsu.exe ' . $comCd . ' ' . $shimeYM;
        $result = $this->requestBatchCommand($command);
        return $result;
    }
}