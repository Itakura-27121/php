<?php
namespace app\Controller\Portal;

use App\Controller\Portal\BaseAspitPortalFastController;
use App\Controller\Portal\Dao\Shushi\ShushiDao;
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

class ShushiController extends BaseAspitPortalFastController {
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
     * 収支集計画面
     */
    public function index(){
        $this->logger->debug('収支集計画面');
        $this->logger->debug('ShushiController->index：トップ');
        $this->initializeForPortalFastIndex(30002,0);

        $comCd=$this->getAspitSession()->workComCode();
        $userType = $this->getAspitSession()->workUserType();
        $brcCd = $this->getAspitSession()->workBrcCode();
        $usrId = $this->getAspitSession()->logonUserId();

        // マスター値取得Dao
        $masterDao = new MasterDao($this);
        // 前日日付
        $lastDay = date_create('today')->modify('-1 day')->format('Y/m/d');
        // 当月度の取得(前日実績なので、前日日付の月度)
        $togetsudo =$masterDao->getKigyoGetsudo($comCd, $lastDay);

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

        if($this->request->is('post')) {
            // 検索条件の編集
            $data['shimeYM'] =sprintf("%04d/%02d",$data['shimeYM_Y'],$data['shimeYM_M']);
            $data['isPost'] = true;
        } else {
            // 初期表示時（ファーストビュー）
            $data['shimeYM'] = $togetsudo;
            $data['shimeYM_Y'] = substr($togetsudo,0,4);
            $data['shimeYM_M'] = substr($togetsudo,-2);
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
            
            ,'rdoYosanKbn' => 0               // 0:一括表示、1:日割表示
            
        ];

        // 初期化
        $exeStsMsg = "";
        $shukeiYmdhm = "";
        $isRunning = 0;
        $kamokuList = [];
        $resultList = [];
        $dispRowCnt = 0;
        // 棚卸設定
        $TanaoroshiFlg = 0;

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
        $shushiDao = new ShushiDao($this);
        $cellInfos = [];
        // 収支集計項目の取得
        $cellInfos = $shushiDao->commonGetCellInfoList($comCd);
        $isNoMaster = false;
        if(count($cellInfos)==0) {
            $exeStsMsg = "収支集計マスタに必要なデータが存在しませんでした。";
            $isNoMaster = true;
        }
        
        
        // 棚卸設定有無の取得
        $TanaoroshiFlg = $shushiDao->commonIsTanaoroshi($comCd);
        
        $this->set(compact('data','exeStsMsg','gyotaiList','chikuList','minYear','maxYear','isNoMaster','TanaoroshiFlg'));


        // 以下はPOSTまたは、ポップアップ起動時のみ検索実行
        if(!$isNoMaster && ($data['isPost'] || (isset($data['popup']) && $data['popup'] == 1))) {
            // 存在確認(前月より前)
            $isExist = true;

            // 集計日時の取得
            $shukeiYmdhmRow = $shushiDao->commonGetShukeiYmdhm($data);
            if(count($shukeiYmdhmRow) > 0) {
                $shukeiYmdhm =$shukeiYmdhmRow[0]['集計日時'];
                $isRunning = $shukeiYmdhmRow[0]['処理中ﾌﾗｸﾞ'];
            }

            // 前月より前データが存在しない場合
            $zengetsudo =date_create(strtotime($togetsudo))->modify('-1 month')->format('Y/m');
            if($zengetsudo > $data['shimeYM'] ) {
                // データ存在確認
                $isExist = $shushiDao->commonIsExistShushiData($comCd, $data['shimeYM']);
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
                // 列ヘッダ出力用の科目マスタ情報取得
                $kamokuList = $shushiDao->getHeaderKamokuList($data);

                // 収支集計の取得
                $resultList = $shushiDao->commonGetShushiList($data);
                $dispRowCnt = count($resultList);

                // 店舗単位
                $unitCols = array_filter(($resultList ?? []),function($v) {return($v['科目CD'] == 10001);});

                // 実行中メッセージ
                if($dispRowCnt>0 && $isRunning==1) {
                    $exeStsMsg = "現在、最新データ作成処理中です。直近の作成データを表示します。";
                }
                elseif($dispRowCnt==0 && $isRunning==1) {
                    $exeStsMsg = "現在、最新データ作成処理中です。しばらく時間をあけてから、検索してください。";
                }
            }

            $this->set(compact('data','exeStsMsg','dispRowCnt','cellInfos','shukeiYmdhm','kamokuList','resultList','unitCols'));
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
        $shushiDao = new ShushiDao($this);
        if($shushiDao->commonIsBatchRunning($comCd, $shimeYM)) {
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

    /**
     * (共通)バッチ起動
     * @return int
     */
    private function callBatch($comCd, $shimeYM) : array
    {
        //バッチ起動
        // debug
        $command = Configure::read('AspitPortal.path.batch.dotNet') . '\Shushi\batShushi.exe ' . $comCd . ' ' . $shimeYM;
        $result = $this->requestBatchCommand($command);
        return $result;
    }
}