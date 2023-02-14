<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Seikyu;

use App\Controller\Food\BaseAspitSeikyuController;
use App\Controller\Food\Seikyu\Dao\Ashw017Dao;
use App\Common\Dao\Food\Seikyu\ParameterDao;
use App\Common\Item\PagingItem;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\Food\Seikyu\HakkoStatus;
use App\Common\Enum\Food\Seikyu\UketoriStatus;
use App\Common\Enum\Food\Seikyu\TenpuFileUpload;
use App\Common\Exception\AspitException;
use App\Common\Utility\Food\Seikyu\DownloadTrait;
use App\Common\Utility\Food\Seikyu\ParamsHandoverTrait;
use App\Common\Utility\AspitPath;

/**
 * 請求書一覧
 *
 * @category Controller
 * @version
 */
class Ashw017Controller extends BaseAspitSeikyuController
{
    use DownloadTrait;
    use ParamsHandoverTrait;

    /** 画面Revision。 */
    const REVISION = '22.3.10';
    /** 表示件数選択初期値。 */
    const PAGE_LIMIT_SELECT_DEFAULT = 1;
    /** ページ初期値 */
    const INITIAL_PAGE = '1';

    /** @var string FCMode。 */
    private $fcMode = NULL;
    /** @var string 閉店基点日。 */
    private $baseDate = NULL;

    //ページ選択リスト
    private $arrPageLimitList = [5, 10, 15, 20, 25, 50, 100];

    private $strHakkoKaiso2Cd = '';

    private $strHakkoKaiso3Cd = '';

    private $arrSeikyuKeys = [
        '利用者区分',
        '階層1CD',
        '階層2CD',
        '階層3CD',
        '請求書番号',
        '改訂番号'
     ];

    private $arrHourList = array();
    private $arrMinitsList = array();

    /**
     * 共通で呼び出される初期処理。
     */
    public function initialize() {
        /*
         * 日時関連の配列作成
         */
        $arrHourList = array();
        $arrMinitsList = array();
        for($i = 0; $i < 25; $i++){
            $arrHourList[] =  sprintf( '%02d', $i);
        }
        for($i = 0; $i < 61; $i++){
            $arrMinitsList[] =  sprintf( '%02d', $i);
        }
        $this->arrHourList = $arrHourList;
        $this->arrMinitsList = $arrMinitsList;

        //Aspit業務基盤コントローラーの初期処理を呼ぶ
        parent::initialize();
    }

    //エラー情報：他メソッドと連携用にクラスで定義
    private $arrErrorList = [
        'area' => [], //相関エラー：画面上部で出すエラー
        'fields' => [], //各項目（単項目）エラー：各項目で出すエラー '[search|insert]''[フィールド名]' => ['エラーメッセージ'[, 'エラーメッセージ']...],
    ];

    //検索項目：他メソッドと連携用にクラスで定義
    private $arrSearchParams = [
        'bol_searched' => false, //リクエストを処理したらtrue
        'sel_DispNum'  => self::PAGE_LIMIT_SELECT_DEFAULT,
        'sel_EigyoshoCd' => "",
        'sel_Uketori' => "",
        'sel_TenpoCd' => "",
        'sel_BumonCd' => "",
        'sel_Tanto' => "",
        'sel_SyoninRoot' => "",
        'txt_ShimeTsuki' => "",
        'txt_HakkouDateSt' => "",
        'txt_HakkouDateEd' => "",
        'txt_ShimeDateSt' => "",
        'txt_ShimeDateEd' => "",
        'txt_NyukinlimDateSt' => "",
        'txt_NyukinlimDateEd' => "",
        'txt_TourokuDateSt' => "",
        'txt_TourokuDateEd' => "",
        'txt_SeikyuNoSt' => "",
        'txt_SeikyuNoEd' => "",
        'txt_SeikyukinSt' => "",
        'txt_SeikyukinEd' => "",
        'chk_hakko_st' => false,
        'chk_uketori_st' => false,
        'chk_sakujo_flg' => false,
        'json_arrCheckedList' => "",
    ];

    //データ項目：他メソッドと連携用にクラスで定義
    private $arrDataParams = [
        'bol_searched' => false, //リクエストを処理したらtrue
        'sel_DispNum'  => self::PAGE_LIMIT_SELECT_DEFAULT,
        'sel_EigyoshoCd' => "",
        'sel_Uketori' => "",
        'sel_TenpoCd' => "",
        'sel_BumonCd' => "",
        'sel_Tanto' => "",
        'sel_SyoninRoot' => "",
        'txt_ShimeTsuki' => "",
        'txt_HakkouDateSt' => "",
        'txt_HakkouDateEd' => "",
        'txt_ShimeDateSt' => "",
        'txt_ShimeDateEd' => "",
        'txt_NyukinlimDateSt' => "",
        'txt_NyukinlimDateEd' => "",
        'txt_TourokuDateSt' => "",
        'txt_TourokuDateEd' => "",
        'txt_SeikyuNoSt' => "",
        'txt_SeikyuNoEd' => "",
        'txt_SeikyukinSt' => "",
        'txt_SeikyukinEd' => "",
        'chk_hakko_st' => false,
        'chk_uketori_st' => false,
        'chk_sakujo_flg' => false,
        'json_arrCheckedList' => "",
    ];

    //承認ルートリスト
    private $arrSyoninRoot = [
        1 => '全て',
        2 => '有',
        3 => '無'
    ];
    //発行ｽﾃｰﾀｽリスト
    private $arrHakkoStList = [
        HakkoStatus::UNTREATED => '未処理',
        HakkoStatus::APPROVAL => '承認中',
        HakkoStatus::APPROVED => '承認完了',
        HakkoStatus::RELEASE_WAIT => '公開待ち',
        HakkoStatus::RELEASE => '公開',
        HakkoStatus::SEND_BACK => '差戻',
    ];

    //受取ｽﾃｰﾀｽリスト
    private $arrUketoriStList = [
        UketoriStatus::UNTREATED.",".UketoriStatus::RELEASE_UNREAD => '未読',
        UketoriStatus::RELEASE_READ.",".UketoriStatus::APPROVAL.",".UketoriStatus::APPROVED.",".UketoriStatus::SEND_BACK_UKETORI => '既読',
        UketoriStatus::SEND_BACK_HAKKO => '発行元へ差戻',
    ];

    //CSVヘッダー
    private $arrCsvHead = array(
        "請求書番号"
        ,"改訂番号"
        ,"営業所コード"
        ,"受取側 発行先コード"
        ,"受取側 店舗コード"
        ,"受取側 部門コード"
        ,"営業所名"
        ,"受取側"
        ,"店舗名"
        ,"部門名"
        ,"発行日"
        ,"締日"
        ,"入金期限"
        ,"ご請求金額（税込）"
        ,"発行処理状況"
        ,"受取処理状況"
        ,"添付資料有無"
    );

    //引継ぎ検索条件リスト
    private $arrHandoverListSearchParams = [
        'hid_Ashw017_now_page' => ['now_page', 'ashw017', '1'],
        'hid_Ashw017_DispNum' => ['sel_DispNum', 'ashw017', ''],
        'hid_Ashw017_EigyoshoCd' => ['sel_EigyoshoCd', 'ashw017', ''],
        'hid_Ashw017_Uketori' => ['sel_Uketori', 'ashw017', ''],
        'hid_Ashw017_TenpoCd' => ['sel_TenpoCd', 'ashw017', ''],
        'hid_Ashw017_BumonCd' => ['sel_BumonCd', 'ashw017', ''],
        'hid_Ashw017_HakkouDateSt' => ['txt_HakkouDateSt', 'ashw017', ''],
        'hid_Ashw017_HakkouDateEd' => ['txt_HakkouDateEd', 'ashw017', ''],
        'hid_Ashw017_ShimeDateSt' => ['txt_ShimeDateSt', 'ashw017', ''],
        'hid_Ashw017_ShimeDateEd' => ['txt_ShimeDateEd', 'ashw017', ''],
        'hid_Ashw017_NyukinlimDateSt' => ['txt_NyukinlimDateSt', 'ashw017', ''],
        'hid_Ashw017_NyukinlimDateEd' => ['txt_NyukinlimDateEd', 'ashw017', ''],
        'hid_Ashw017_TourokuDateSt' => ['txt_TourokuDateSt', 'ashw017', ''],
        'hid_Ashw017_TourokuDateEd' => ['txt_TourokuDateEd', 'ashw017', ''],
        'hid_Ashw017_SeikyuNoSt' => ['txt_SeikyuNoSt', 'ashw017', ''],
        'hid_Ashw017_SeikyuNoEd' => ['txt_SeikyuNoEd', 'ashw017', ''],
        'hid_Ashw017_SeikyukinSt' => ['txt_SeikyukinSt', 'ashw017', ''],
        'hid_Ashw017_SeikyukinEd' => ['txt_SeikyukinEd', 'ashw017', ''],
        'hid_Ashw017_hakko_st' => ['chk_hakko_st', 'ashw017', ''],
        'hid_Ashw017_uketori_st' => ['chk_uketori_st', 'ashw017', ''],
        'hid_Ashw017_Tanto' => ['sel_Tanto', 'ashw017', ''],
        'hid_Ashw017_SyoninRoot' => ['sel_SyoninRoot', 'ashw017', ''],
        'hid_Ashw017_sakujo_flg' => ['chk_sakujo_flg', 'ashw017', ''],
        'hid_Ashw017_arrCheckedList' => ['json_arrCheckedList', 'ashw017', ''],
    ];

    //削除フラグ
    private $arrSakujoFlg = [
        1 => '表示'
    ];

    //チェックボックス状態保持
    private $arrCheckedList = [];

    /**
     * 請求書一覧表示
     */
    public function index()
    {
        //オペレーションログ　規定
        $this->logger->operation('ASHW017画面初期表示');

        //規定
        parent::initializeForIndexPage(10002, 0);

        //ページング初期情報
        $objPagingData = new PagingItem(); //ページング情報
        $objPagingData->limitList = $this->arrPageLimitList; //１ページ表示件数リスト
        $objPagingData->limit = $this->arrPageLimitList[$this->arrSearchParams['sel_DispNum']]; //1ページ表示件数
        $objPagingData->page = (int)self::INITIAL_PAGE; //現在ページ

        $arrDataParams = $this->arrDataParams;

        $objDao = new Ashw017Dao($this);

        //営業所コードリスト
        $arrEigyosyoCDList =$objDao->getEigyosyoList();

        //発行先リスト
        $arrUketoriList = $objDao->getUketoriList();

        //店舗コードリスト
        $arrTenpoCDList = $objDao->getTenpoList();

        $arrHakkoKaiso2CdList = [];
        foreach($arrTenpoCDList as $array) {
            $arrHakkoKaiso2CdList[$array['階層1CD']][$array['階層2CD']] = $array['名称'];
        }

        //部門コードリスト
        $arrBumonCDList = $objDao->getBumonList();

        $arrHakkoKaiso3CdList = [];
        foreach($arrBumonCDList as $array) {
            $arrHakkoKaiso3CdList[$array['階層2CD']][$array['階層3CD']] = $array['名称'];
        }

        //アップロードサイズ取得
        $objParamDao = new ParameterDao($this);
        $arrUploadSizeData = $objParamDao->getParameterData('upload_size', '1');
        $strUploadSizeData = $arrUploadSizeData[0]['ﾊﾟﾗﾒｰﾀ1'];

        //ﾕｰｻﾞｰリスト
        $arrUserList = $objDao->geUserList();

        //承認ルートリスト
        $arrSyoninRoot = $this->arrSyoninRoot;

        //発行ステータスリスト
        $arrHakkoStList = $this->arrHakkoStList;

        //受取ステータスリスト
        $arrUketoriStList = $this->arrUketoriStList;

        //削除フラグ
        $arrSakujoFlg = $this->arrSakujoFlg;

        //チェックボックス状態保持用（JSON形式）
        $arrCheckedList = $this->arrCheckedList;

        //エラーリスト：クラスで定義した変数をセット
        $arrErrorList = $this->arrErrorList;

        //検索条件保持用
        $strHakkoKaiso2Cd = $this->strHakkoKaiso2Cd;
        //検索条件保持用
        $strHakkoKaiso3Cd = $this->strHakkoKaiso3Cd;

        //デフォルトメッセージ取得
        $objParameterDao = new ParameterDao($this);
        $arrDefaultSyoninMsg = $objParameterDao->getParameterData('hakko_default_msg',"1");
        $strDefaultSyoninMsg = (empty($arrDefaultSyoninMsg[0]['ﾊﾟﾗﾒｰﾀ1'])? '': $arrDefaultSyoninMsg[0]['ﾊﾟﾗﾒｰﾀ1']);
        $arrDefaultKoukaiMsg = $objParameterDao->getParameterData('hakko_default_msg',"1");
        $strDefaultKoukaiMsg = (empty($arrDefaultSyoninMsg[0]['ﾊﾟﾗﾒｰﾀ2'])? '': $arrDefaultSyoninMsg[0]['ﾊﾟﾗﾒｰﾀ2']);

        //引継ぎ検索条件リスト
        $arrHandoverListSearchParams = $this->arrHandoverListSearchParams;

        //検索項目：クラス変数をセット
        $arrSearchParams = $this->arrSearchParams;
        if ($this->Cookie->check('seikyu.ashw017.search.sel_DispNum'))
        {
            $arrSearchParams['sel_DispNum'] = $this->Cookie->read('seikyu.ashw017.search.sel_DispNum');
        }

        //時間
        $arrHourList = $this->arrHourList;
        //分
        $arrMinitsList = $this->arrMinitsList;

        // 成功リスト
        $arrSuccessList = array();

        $i = 0;
        //リクエスト取得：リクエストが無い場合は初期設定としてデータを取得しない
        if ($this->request->is('post'))
        {
            $arrPostParams = $this->request->getData();

            //$arrPostParams['form_type']に応じて、フォームデータ処理メソッドに飛ばしてCrud処理を行う。
            $strFormType = (empty($arrPostParams['form_type']) ? "": $arrPostParams['form_type']);

            if ($strFormType === 'back'){
                $arrHandoverListSearchParams = $this->setParams_PostToHandover($arrPostParams, $arrHandoverListSearchParams);
                $arrPostParams = $this->setParams_PostEdit($arrPostParams, $arrHandoverListSearchParams);
                $this->arrHandoverListSearchParams = $arrHandoverListSearchParams;
            }

            if($strFormType !== ""){
                $arrCheckedList= json_decode($arrPostParams['json_arrCheckedList'],true);
                $arrSeikyuKeys = $this->arrSeikyuKeys;
                $blnErrorFlg = true;
            }

            //Select絞り込み用
            $strHakkoKaiso2Cd = isset($arrPostParams['sel_TenpoCd']) ? $arrPostParams['sel_TenpoCd'] : '';
            $strHakkoKaiso3Cd = isset($arrPostParams['sel_BumonCd']) ? $arrPostParams['sel_BumonCd'] : '';

            switch($strFormType)
            {
                case 'upload': //資料添付
                    //ファイルサイズオーバーチェック
                    if($this->checkTenpuFile($arrPostParams))
                    {
                        $blnErrorFlg = $this->transaction(function () use ($arrCheckedList, $arrSeikyuKeys, $arrPostParams, $blnErrorFlg) {
                            foreach ($arrCheckedList as $strSeikyuRow) {
                                if((int)$strSeikyuRow['check'] === 0)
                                {
                                    continue;
                                }
                                $arrSeikyu = $this->setCSVtoMap($strSeikyuRow['data'], $arrSeikyuKeys);
                                if(!$this->uploadTenpuShiryo($arrSeikyu,$arrPostParams))
                                {
                                    $blnErrorFlg = false;
                                }
                            }
                            return $blnErrorFlg;
                        }, $objDao->getConnectionNo());
                        if($blnErrorFlg)
                        {
                            $arrErrorList['area'][] = 'ファイルの登録に失敗しました';
                            $this->arrErrorList = $arrErrorList;
                            //View用変数を渡す
                            $arrDataParams = $arrPostParams;
                        }
                        else
                        {
                            $arrSuccessList[] = "ファイルを登録しました";
                            $this->arrErrorList = $arrErrorList;
                        }

                    }
                    break;

                case 'approval': //一括承認
                    $blnErrorFlg = $this->transaction(function () use ($arrCheckedList, $arrSeikyuKeys, $arrPostParams, $blnErrorFlg) {
                        foreach ($arrCheckedList as $strSeikyuRow) {
                            if((int)$strSeikyuRow['check'] === 0)
                            {
                                continue;
                            }
                            $arrSeikyu = $this->setCSVtoMap($strSeikyuRow['data'], $arrSeikyuKeys);
                            if(!$this->setApprovalAll($arrSeikyu,$arrPostParams['txt_approval_message']))
                            {
                                $blnErrorFlg = false;
                            }
                        }
                        return $blnErrorFlg;
                    }, $objDao->getConnectionNo());
                    if($blnErrorFlg)
                    {
                        $arrErrorList['area'][] = '承認可能なデータが1件もありません';
                        $this->arrErrorList = $arrErrorList;
                        //View用変数を渡す
                        $arrDataParams = $arrPostParams;
                    }
                    else
                    {
                        $arrSuccessList[] = "データを一括承認しました";
                        $this->arrErrorList = $arrErrorList;
                    }
                    break;

                case 'release': //一括公開
                    //入力チェック
                    if($this->checkReleaseInput($arrPostParams))
                    {
                        $blnErrorFlg = $this->transaction(function () use ($arrCheckedList, $arrSeikyuKeys, $arrPostParams, $blnErrorFlg) {
                            foreach ($arrCheckedList as $strSeikyuRow) {
                                if((int)$strSeikyuRow['check'] === 0)
                                {
                                    continue;
                                }
                                $arrSeikyu = $this->setCSVtoMap($strSeikyuRow['data'], $arrSeikyuKeys);
                                //公開日時の設定
                                switch($arrPostParams['reception_status']){
                                    case '1':
                                        $strReleaseDate = date('Y/m/d H:i:s');
                                        break;
                                    case '2':
                                        $strReleaseDate = $arrPostParams['txt_KoukaiDate'] . ' ' . $arrPostParams['sel_Hour'] . ':' . $arrPostParams['sel_Minits'] . ':00';
                                        break;
                                    default:
                                        $strReleaseDate = date('Y/m/d H:i:s');
                                        break;
                                }

                                if(!$this->setReleaseAll($arrSeikyu, $strReleaseDate, $arrPostParams['txt_release_message']))
                                {
                                    $blnErrorFlg = false;
                                }
                            }
                            return $blnErrorFlg;
                        }, $objDao->getConnectionNo());
                        if($blnErrorFlg)
                        {
                            $arrErrorList['area'][] = '公開可能なデータが1件もありません';
                            $this->arrErrorList = $arrErrorList;
                            //View用変数を渡す
                            $arrDataParams = $arrPostParams;
                        }
                        else
                        {
                            $arrSuccessList[] = "データを一括公開しました";
                            $this->arrErrorList = $arrErrorList;
                        }

                    }
                    break;

                case 'csv':
                    $strCSVPath = $this->getCSVFilePath($arrPostParams);
                    $objResponse = $this->fileDownload($strCSVPath);
                    unlink($strCSVPath);
                    return $objResponse;
                    break;

                default: //検索
                    $arrErrorList = $this->arrErrorList;
            }
            $objPagingData = $this->search($arrPostParams, $objPagingData);
            $arrErrorList = $this->arrErrorList;

            //一覧部チェックボックスのチェック状態保持
            if(!empty($arrPostParams['json_arrCheckedList'])){
                $arrCheckedList= json_decode($arrPostParams['json_arrCheckedList'],true);
            }else{
                //チェックボックスの情報保持用の連想配列保持
                $arrCheckedList= $this->getCheckBoxSt($arrPostParams);
            }
            $arrSearchParams = $this->arrSearchParams;
            $this->Cookie->write('seikyu.ashw017.search.sel_DispNum', $arrSearchParams['sel_DispNum']);
        }

        //ページング処理
        $this->setPagingData($objPagingData);
        //View用変数を渡す
        $this->set(compact('objPagingData','arrCheckedList','strHakkoKaiso2Cd','strHakkoKaiso3Cd', 'arrHakkoKaiso2CdList', 'arrHakkoKaiso3CdList', 'arrSearchParams', 'arrEigyosyoCDList', 'arrUketoriList', 'arrTenpoCDList', 'arrBumonCDList', 'arrUserList', 'arrSyoninRoot', 'arrHakkoStList', 'arrUketoriStList', 'arrSuccessList', 'arrErrorList', 'arrHourList', 'arrMinitsList','arrDataParams', 'arrSakujoFlg', 'strUploadSizeData', 'strDefaultSyoninMsg', 'strDefaultKoukaiMsg'));
    }

    /**
     * 請求書一覧　検索処理
     *
     * @param array $arrPostParams フォームデータ配列
     * @param PagingItem $objPagingData ページング情報
     * @return PagingItem ページング情報
     */
    private function search(array $arrPostParams, PagingItem $objPagingData): PagingItem
    {
        //オペレーションログ
        $this->logger->operation('ASHW017/search 「請求書一覧」検索');

        //検索項目取得
        $objDao = new Ashw017Dao($this);

        //営業所コードリスト
        $arrEigyosyoCDList =$objDao->getEigyosyoList();

        //発行先リスト
        $arrUketoriList = $objDao->getUketoriList();

        //店舗コードリスト
        $arrTenpoCDList = $objDao->getTenpoList();

        $arrHakkoKaiso2CdList = [];
        foreach($arrTenpoCDList as $array) {
            $arrHakkoKaiso2CdList[$array['階層2CD']] = $array['名称'];
        }

        //部門コードリスト
        $arrBumonCDList = $objDao->getBumonList();

        $arrHakkoKaiso3CdList = [];
        foreach($arrBumonCDList as $array) {
            $arrHakkoKaiso3CdList[$array['階層3CD']] = $array['名称'];
        }


        //ﾕｰｻﾞｰリスト
        $arrUserList = $objDao->geUserList();

        //承認ルートリスト
        $arrSyoninRoot = $this->arrSyoninRoot;

        //エラー
        $bolErrorFlg = false;
        $arrErrorList = $this->arrErrorList;

        //検索設定取得
        $arrSearchParams = $this->arrSearchParams;

        //引継ぎ検索条件リスト
        $arrHandoverListSearchParams = $this->arrHandoverListSearchParams;

        //現在ページ
        if ($arrPostParams['now_page'])
        {
            $objPagingData->page = (int)$arrPostParams['now_page'];
        }
        //表示件数
        if ($arrPostParams['sel_DispNum'] && !array_key_exists($arrPostParams['sel_DispNum'], $objPagingData->limitList))
        {
            $arrErrorList['fields']['search']['sel_DispNum'][] = "内容が不正です。";
            $bolErrorFlg = true;
        }
        else
        {
            $objPagingData->limit = (int)$objPagingData->limitList[$arrPostParams['sel_DispNum']]; //値
            $arrSearchParams['sel_DispNum'] = (int)$arrPostParams['sel_DispNum']; //ID
        }

        //営業所
        if(!empty($arrPostParams['sel_EigyoshoCd']) && !array_key_exists($arrPostParams['sel_EigyoshoCd'], $arrEigyosyoCDList))
        {
            $arrErrorList['fields']['search']['sel_EigyoshoCd'][] = "内容が不正です。";
            $bolErrorFlg = true;
        }
        else
        {
            $arrSearchParams['sel_EigyoshoCd'] = isset($arrPostParams['sel_EigyoshoCd']) ? (int) $arrPostParams['sel_EigyoshoCd'] : 0;
        }

        //発行先
        if(!empty($arrPostParams['sel_Uketori']) && !array_key_exists($arrPostParams['sel_Uketori'], $arrUketoriList))
        {
            $arrErrorList['fields']['search']['sel_Uketori'][] = "内容が不正です。";
            $bolErrorFlg = true;
        }
        else
        {
            $arrSearchParams['sel_Uketori'] = isset($arrPostParams['sel_Uketori']) ? (int) $arrPostParams['sel_Uketori'] : 0;
        }

        //店舗
        if(!empty($arrPostParams['sel_TenpoCd']) && !array_key_exists($arrPostParams['sel_TenpoCd'], $arrHakkoKaiso2CdList))
        {
            $arrErrorList['fields']['search']['sel_TenpoCd'][] = "内容が不正です。";
            $bolErrorFlg = true;
        }
        else
        {
            $arrSearchParams['sel_TenpoCd'] = isset($arrPostParams['sel_TenpoCd']) ? (int) $arrPostParams['sel_TenpoCd'] : 0;
        }

        //部門
        if(!empty($arrPostParams['sel_BumonCd']) && !array_key_exists($arrPostParams['sel_BumonCd'], $arrHakkoKaiso3CdList))
        {
            $arrErrorList['fields']['search']['sel_BumonCd'][] = "内容が不正です。";
            $bolErrorFlg = true;
        }
        else
        {
            $arrSearchParams['sel_BumonCd'] = isset($arrPostParams['sel_BumonCd']) ? (int) $arrPostParams['sel_BumonCd'] : 0;
        }

        //発行日開始
        if($arrPostParams['txt_HakkouDateSt'] != "")
        {
            $w_txt_HakkouDateSt = trim($arrPostParams['txt_HakkouDateSt']);
            if(strlen($w_txt_HakkouDateSt) > 10) $w_txt_HakkouDateSt = substr($w_txt_HakkouDateSt, 0, 10);
            $txt_HakkouDateSt = explode("/", $w_txt_HakkouDateSt);
            if(count($txt_HakkouDateSt) != 3 || !checkdate((int)$txt_HakkouDateSt[1], (int)$txt_HakkouDateSt[2], (int)$txt_HakkouDateSt[0]))
            {
                $arrErrorList['fields']['search']['txt_HakkouDateSt'][] = "内容が不正です。";
                $bolErrorFlg = true;
            }
            else
            {
                $arrSearchParams['txt_HakkouDateSt'] = $w_txt_HakkouDateSt;
            }
        }
        //発行日終了
        if($arrPostParams['txt_HakkouDateEd'] != "")
        {
            $w_txt_HakkouDateEd = trim($arrPostParams['txt_HakkouDateEd']);
            if(strlen($w_txt_HakkouDateEd) > 10) $w_txt_HakkouDateEd = substr($w_txt_HakkouDateEd, 0, 10);
            $txt_HakkouDateEd = explode("/", $w_txt_HakkouDateEd);
            if(count($txt_HakkouDateEd) != 3 || !checkdate((int)$txt_HakkouDateEd[1], (int)$txt_HakkouDateEd[2], (int)$txt_HakkouDateEd[0]))
            {
                $arrErrorList['fields']['search']['txt_HakkouDateEd'][] = "内容が不正です。";
                $bolErrorFlg = true;
            }
            else
            {
                $arrSearchParams['txt_HakkouDateEd'] = $w_txt_HakkouDateEd;
            }
        }
        if($arrPostParams['txt_HakkouDateEd'] != "" && $arrPostParams['txt_HakkouDateSt'] != "")
        {
            $intHakkoDateSt = (int)str_replace('/', '', trim($arrPostParams['txt_HakkouDateSt']));
            $intHakkoDateEd = (int)str_replace('/', '', trim($arrPostParams['txt_HakkouDateEd']));
            if((int)$intHakkoDateSt > (int)$intHakkoDateEd)
            {
                $arrErrorList['fields']['search']['txt_HakkouDateSt'][] = "発行日の開始日が終了日よりも後です。";
                $bolErrorFlg = true;
            }
        }
        //締日開始
        if(isset($arrPostParams['txt_ShimeDateSt']) && $arrPostParams['txt_ShimeDateSt'] != "")
        {
            $w_txt_ShimeDateSt = trim($arrPostParams['txt_ShimeDateSt']);
            if(strlen($w_txt_ShimeDateSt) > 10) $w_txt_ShimeDateSt = substr($w_txt_ShimeDateSt, 0, 10);
            $txt_ShimeDateSt = explode("/", $w_txt_ShimeDateSt);
            if(count($txt_ShimeDateSt) != 3 || !checkdate((int)$txt_ShimeDateSt[1], (int)$txt_ShimeDateSt[2], (int)$txt_ShimeDateSt[0]))
            {
                $arrErrorList['fields']['search']['txt_ShimeDateSt'][] = "内容が不正です。";
                $bolErrorFlg = true;
            }
            else
            {
                $arrSearchParams['txt_ShimeDateSt'] = $w_txt_ShimeDateSt;
            }
        }
        //締日終了
        if(isset($arrPostParams['txt_ShimeDateEd']) && $arrPostParams['txt_ShimeDateEd'] != "")
        {
            $w_txt_ShimeDateEd = trim($arrPostParams['txt_ShimeDateEd']);
            if(strlen($w_txt_ShimeDateEd) > 10) $w_txt_ShimeDateEd = substr($w_txt_ShimeDateEd, 0, 10);
            $txt_ShimeDateEd = explode("/", $w_txt_ShimeDateEd);
            if(count($txt_ShimeDateEd) != 3 || !checkdate((int)$txt_ShimeDateEd[1], (int)$txt_ShimeDateEd[2], (int)$txt_ShimeDateEd[0]))
            {
                $arrErrorList['fields']['search']['txt_ShimeDateEd'][] = "内容が不正です。";
                $bolErrorFlg = true;
            }
            else
            {
                $arrSearchParams['txt_ShimeDateEd'] = $w_txt_ShimeDateEd;
            }
        }
        if(
            isset($arrPostParams['txt_ShimeDateSt']) &&
            isset($arrPostParams['txt_ShimeDateEd']) &&
            $arrPostParams['txt_ShimeDateSt'] != "" &&
            $arrPostParams['txt_ShimeDateEd'] != ""
        )
        {
            $intShimeDateSt = (int)str_replace('/', '', trim($arrPostParams['txt_ShimeDateSt']));
            $intShimeDateEd = (int)str_replace('/', '', trim($arrPostParams['txt_ShimeDateEd']));
            if((int)$intShimeDateSt > (int)$intShimeDateEd)
            {
                $arrErrorList['fields']['search']['txt_ShimeDateSt'][] = "締日の開始日が終了日よりも後です。";
                $bolErrorFlg = true;
            }
        }
        //入金期限開始
        if(isset($arrPostParams['txt_NyukinlimDateSt']) && $arrPostParams['txt_NyukinlimDateSt'] != "")
        {
            $w_txt_NyukinlimDateSt = trim($arrPostParams['txt_NyukinlimDateSt']);
            if(strlen($w_txt_NyukinlimDateSt) > 10) $w_txt_NyukinlimDateSt = substr($w_txt_NyukinlimDateSt, 0, 10);
            $txt_NyukinlimDateSt = explode("/", $w_txt_NyukinlimDateSt);
            if(count($txt_NyukinlimDateSt) != 3 || !checkdate((int)$txt_NyukinlimDateSt[1], (int)$txt_NyukinlimDateSt[2], (int)$txt_NyukinlimDateSt[0]))
            {
                $arrErrorList['fields']['search']['txt_NyukinlimDateSt'][] = "内容が不正です。";
                $bolErrorFlg = true;
            }
            else
            {
                $arrSearchParams['txt_NyukinlimDateSt'] = $w_txt_NyukinlimDateSt;
            }
        }
        //入金期限終了
        if(isset($arrPostParams['txt_NyukinlimDateEd']) && $arrPostParams['txt_NyukinlimDateEd'] != "")
        {
            $w_txt_NyukinlimDateEd = trim($arrPostParams['txt_NyukinlimDateEd']);
            if(strlen($w_txt_NyukinlimDateEd) > 10) $w_txt_NyukinlimDateEd = substr($w_txt_NyukinlimDateEd, 0, 10);
            $txt_NyukinlimDateEd = explode("/", $w_txt_NyukinlimDateEd);
            if(count($txt_NyukinlimDateEd) != 3 || !checkdate((int)$txt_NyukinlimDateEd[1], (int)$txt_NyukinlimDateEd[2], (int)$txt_NyukinlimDateEd[0]))
            {
                $arrErrorList['fields']['search']['txt_NyukinlimDateEd'][] = "内容が不正です。";
                $bolErrorFlg = true;
            }
            else
            {
                $arrSearchParams['txt_NyukinlimDateEd'] = $w_txt_NyukinlimDateEd;
            }
        }
        if(
            isset($arrPostParams['txt_NyukinlimDateSt']) &&
            isset($arrPostParams['txt_NyukinlimDateEd']) &&
            $arrPostParams['txt_NyukinlimDateSt'] != "" &&
            $arrPostParams['txt_NyukinlimDateEd'] != ""
        )
        {
            $intNyukinlimDateSt = (int)str_replace('/', '', trim($arrPostParams['txt_NyukinlimDateSt']));
            $intNyukinlimDateEd = (int)str_replace('/', '', trim($arrPostParams['txt_NyukinlimDateEd']));
            if((int)$intNyukinlimDateSt > (int)$intNyukinlimDateEd)
            {
                $arrErrorList['fields']['search']['txt_NyukinlimDateSt'][] = "入金期限の開始日が終了日よりも後です。";
                $bolErrorFlg = true;
            }
        }
        //登録日開始
        if($arrPostParams['txt_TourokuDateSt'] != "")
        {
            $w_txt_TourokuDateSt = trim($arrPostParams['txt_TourokuDateSt']);
            if(strlen($w_txt_TourokuDateSt) > 10) $w_txt_TourokuDateSt = substr($w_txt_TourokuDateSt, 0, 10);
            $txt_TourokuDateSt = explode("/", $w_txt_TourokuDateSt);
            if(count($txt_TourokuDateSt) != 3 || !checkdate((int)$txt_TourokuDateSt[1], (int)$txt_TourokuDateSt[2], (int)$txt_TourokuDateSt[0]))
            {
                $arrErrorList['fields']['search']['txt_TourokuDateSt'][] = "内容が不正です。";
                $bolErrorFlg = true;
            }
            else
            {
                $arrSearchParams['txt_TourokuDateSt'] = $w_txt_TourokuDateSt;
            }
        }
        //登録日終了
        if($arrPostParams['txt_TourokuDateEd'] != "")
        {
            $w_txt_TourokuDateEd = trim($arrPostParams['txt_TourokuDateEd']);
            if(strlen($w_txt_TourokuDateEd) > 10) $w_txt_TourokuDateEd = substr($w_txt_TourokuDateEd, 0, 10);
            $txt_TourokuDateEd = explode("/", $w_txt_TourokuDateEd);
            if(count($txt_TourokuDateEd) != 3 || !checkdate((int)$txt_TourokuDateEd[1], (int)$txt_TourokuDateEd[2], (int)$txt_TourokuDateEd[0]))
            {
                $arrErrorList['fields']['search']['txt_TourokuDateEd'][] = "内容が不正です。";
                $bolErrorFlg = true;
            }
            else
            {
                $arrSearchParams['txt_TourokuDateEd'] = $w_txt_TourokuDateEd;
            }
        }
        if($arrPostParams['txt_TourokuDateEd'] != "" && $arrPostParams['txt_TourokuDateSt'] != "")
        {
            $intTourokuDateSt = (int)str_replace('/', '', trim($arrPostParams['txt_TourokuDateSt']));
            $intTourokuDateEd = (int)str_replace('/', '', trim($arrPostParams['txt_TourokuDateEd']));
            if((int)$intTourokuDateSt > (int)$intTourokuDateEd)
            {
                $arrErrorList['fields']['search']['txt_TourokuDateSt'][] = "登録日の開始日が終了日よりも後です。";
                $bolErrorFlg = true;
            }
        }
        //請求書番号開始
        if(isset($arrPostParams['txt_SeikyuNoSt']) && $arrPostParams['txt_SeikyuNoSt'] != "")
        {
            $w_txt_SeikyuNoSt = trim($arrPostParams['txt_SeikyuNoSt']);
            if(strlen($w_txt_SeikyuNoSt) > 20)
            {
                $arrErrorList['fields']['search']['txt_SeikyuNoSt'][] = "内容が不正です。";
                $bolErrorFlg = true;
            }
            else
            {
                $arrSearchParams['txt_SeikyuNoSt'] = $arrPostParams['txt_SeikyuNoSt'];
            }
        }
        //請求書番号終了
        if(isset($arrPostParams['txt_SeikyuNoEd']) && $arrPostParams['txt_SeikyuNoEd'] != "")
        {
            $w_txt_SeikyuNoEd = trim($arrPostParams['txt_SeikyuNoEd']);
            if(strlen($w_txt_SeikyuNoEd) > 20)
            {
                $arrErrorList['fields']['search']['txt_SeikyuNoEd'][] = "内容が不正です。";
                $bolErrorFlg = true;
            }
            else
            {
                $arrSearchParams['txt_SeikyuNoEd'] = $arrPostParams['txt_SeikyuNoEd'];
            }
        }
        //請求金額開始
        if(isset($arrPostParams['txt_SeikyukinSt']) && $arrPostParams['txt_SeikyukinSt'] != "")
        {
            $w_txt_SeikyukinSt = trim($arrPostParams['txt_SeikyukinSt']);
            $w_txt_SeikyukinSt = str_replace(',', '', $w_txt_SeikyukinSt);
            switch (true) {
                case !is_numeric($w_txt_SeikyukinSt):
                    $arrErrorList['fields']['search']['txt_SeikyukinSt'][] = "内容が不正です。";
                    $bolErrorFlg = true;
                    break;
                case strlen($w_txt_SeikyukinSt) > 14:
                    $arrErrorList['fields']['search']['txt_SeikyukinSt'][] = "内容が不正です。";
                    $bolErrorFlg = true;
                    break;
                default:
                    $arrSearchParams['txt_SeikyukinSt'] = $arrPostParams['txt_SeikyukinSt'];
            }
        }
        //請求金額終了
        if(isset($arrPostParams['txt_SeikyukinEd']) && $arrPostParams['txt_SeikyukinEd'] != "")
        {
            $w_txt_SeikyukinSt = trim($arrPostParams['txt_SeikyukinEd']);
            $w_txt_SeikyukinSt = str_replace(',', '', $w_txt_SeikyukinSt);
            switch (true) {
                case !is_numeric($w_txt_SeikyukinSt):
                    $arrErrorList['fields']['search']['txt_SeikyukinEd'][] = "内容が不正です。";
                    $bolErrorFlg = true;
                    break;
                case strlen($w_txt_SeikyukinSt) > 14:
                    $arrErrorList['fields']['search']['txt_SeikyukinEd'][] = "内容が不正です。";
                    $bolErrorFlg = true;
                    break;
                default:
                    $arrSearchParams['txt_SeikyukinEd'] = $arrPostParams['txt_SeikyukinEd'];
            }
        }
        //発行処理状況
        if($arrPostParams['chk_hakko_st'])
        {
            $arrSearchParams['chk_hakko_st'] = $arrPostParams['chk_hakko_st'];
        }
        //受取処理状況
        if($arrPostParams['chk_uketori_st'])
        {
            $arrSearchParams['chk_uketori_st'] = $arrPostParams['chk_uketori_st'];
        }
        //処理担当者
        if($arrPostParams['sel_Tanto'] && !array_key_exists($arrPostParams['sel_Tanto'], $arrUserList))
        {
            $arrErrorList['fields']['search']['sel_Tanto'][] = "承認担当者が登録されていません。";
            $bolErrorFlg = true;
        }
        else
        {
            $arrSearchParams['sel_Tanto'] = $arrPostParams['sel_Tanto'];
        }
        //承認ルート設定
        if(!empty($arrPostParams['sel_SyoninRoot']) && !array_key_exists($arrPostParams['sel_SyoninRoot'], $arrSyoninRoot))
        {
            $arrErrorList['fields']['search']['sel_SyoninRoot'][] = "内容が不正です。";
            $bolErrorFlg = true;
        }
        else
        {
            $arrSearchParams['sel_SyoninRoot'] = isset($arrPostParams['sel_SyoninRoot']) ? (int) $arrPostParams['sel_SyoninRoot'] : 0;
        }
        //削除済データ
        $arrSearchParams['chk_sakujo_flg'] = isset($arrPostParams['chk_sakujo_flg']) ? $arrPostParams['chk_sakujo_flg'] : null;

        //検索条件情報を引継ぎ検索条件リストに設定する
        $arrHandoverListSearchParams = $this->setParams_HandoverToSearch($arrPostParams, $objPagingData->page, $arrHandoverListSearchParams);
        $this->arrHandoverListSearchParams = $arrHandoverListSearchParams;

        //エラーならtrueを返す
        if ($bolErrorFlg)
        {
            $this->arrErrorList = $arrErrorList;
            return $objPagingData;
        }

        //結果をセット
        $arrSearchParams['bol_searched'] = true;

        //表示データ取得　＊POSTリクエストの時のみ、リストデータを取得する。
        //データ取得時のView：検索枠をしまう。検索結果を表示する。
        //送信後、ローディングのぐるぐるを表示。
         $objPagingData = $objDao->selectSeikyuData($arrSearchParams, $objPagingData);

         $this->arrSearchParams = $arrSearchParams;
         return $objPagingData;
    }


    /**
     * 資料添付ボタン押下時チェック処理
     *
     * @param array $arrPostParams ポストデータ配列
     * @return bool true/正常、false/エラー
     */
    private function checkTenpuFile(array $arrPostParams): bool
    {
        $bolReturn = true;

        //エラーメッセージリスト取得
        $arrErrorList = $this->arrErrorList;

        //ファイル数チェック
        if(Count($arrPostParams['obj_tempfile']) > TenpuFileUpload::MAX_FILE_COUNT){
            $arrErrorList['area'][] = "添付できるファイル数は5件までです。";
            $bolReturn = false;
        };

        //アップロードサイズ取得
        $objParamDao = new ParameterDao($this);
        $arrUploadSizeData = $objParamDao->getParameterData('upload_size', '1');

        //アップロードファイル数
        $intPostFileCnt = Count($arrPostParams['obj_tempfile_size']);
        $intCnt = 0;

        //取得したUUIDを元にファイル登録
        foreach ($arrPostParams['obj_tempfile_size'] as $strFileSize) {
            if($intCnt === $intPostFileCnt){
                break;
            }

            // ファイルサイズチェック
            if((int)$strFileSize > (int)$arrUploadSizeData[0]['ﾊﾟﾗﾒｰﾀ1'] )
            {
                $arrErrorList['area'][] = "取込ファイルのサイズが5MBを超えています。";
                $bolReturn = false;
                break;
            }
            // ファイルサイズチェック（0バイト）
            if((int)$strFileSize === 0 )
            {
                $arrErrorList['area'][] = "取込ファイルのサイズが0バイトです。";
                $bolReturn = false;
                break;
            }
            $intCnt++;

        }

        //エラーメッセージセット
        $this->arrErrorList = $arrErrorList;

        return $bolReturn;
    }

    /**
     * 一括公開時の入力チェック
     *
     * @param array $arrPostParams ポストデータ配列
     * @return bool true/正常、false/エラー
     */
    private function checkReleaseInput(array $arrPostParams): bool
    {
        $bolReturn = true;

        //エラーメッセージリスト取得
        $arrErrorList = $this->arrErrorList;

        //公開日時ラジオボタンチェック
        if(empty($arrPostParams['reception_status'])){
            $arrErrorList['area'][] = "即時公開か公開日時指定かのどちらかを選択してください";
            $bolReturn = false;
        }else if($arrPostParams['reception_status'] === "2"){
            //必須入力チェック
            if(empty($arrPostParams['txt_KoukaiDate'])){
                $arrErrorList['area'][] = "公開日を入力してください";
                $bolReturn = false;
            }
            if(empty($arrPostParams['sel_Hour'])){
                if($arrPostParams['sel_Hour'] !== '0'){
                    $arrErrorList['area'][] = "公開日時（時間）を入力してください";
                    $bolReturn = false;

                }
            }
            if(empty($arrPostParams['sel_Minits'])){
                if($arrPostParams['sel_Minits'] !== '0'){
                    $arrErrorList['area'][] = "公開日時（分）を入力してください";
                    $bolReturn = false;
                }
            }
        }
        if($bolReturn && $arrPostParams['reception_status'] === "2"){
            $strYYYYMMDD = str_pad(str_replace('/', '', $arrPostParams['txt_KoukaiDate']), 4, '0', STR_PAD_LEFT);
            $strHour = str_pad($arrPostParams['sel_Hour'], 2, '0', STR_PAD_LEFT);
            $strMinits = str_pad($arrPostParams['sel_Minits'], 2, '0', STR_PAD_LEFT);
            $strInputReleaseDate = (int)($strYYYYMMDD .$strHour . $strMinits. '00');
            $strNowDate = (int)date('Ymdhis');

            if($strNowDate > $strInputReleaseDate){
                $arrErrorList['area'][] = "公開日時は現在時刻より後の時刻で入力してください";
                $bolReturn = false;
            }
        }

        //エラーメッセージセット
        $this->arrErrorList = $arrErrorList;

        return $bolReturn;
    }

    /**
     * 資料添付ボタン押下時処理
     *
     * @param array $arrSeikyu T_請求データキー情報
     * @param array $arrPostParams ポストデータ配列
     * @return bool true/エラーあり、false/登録成功
     */
    private function uploadTenpuShiryo(array $arrSeikyu,array $arrPostParams): bool
    {
        //オペレーションログ
        $this->logger->operation('ASHW017/insert');

        $bolError = false;
        $objDao = new Ashw017Dao($this);

        $arrUUIDList = $objDao->setUUIDList($arrSeikyu);
        //アップロードファイル数
        $intPostFileCnt = Count($arrPostParams['obj_tempfile']);
        $intCnt = 0;
        $intFileCnt = 1;

        $objFileData = '0x';
        //取得したUUIDを元にファイル登録
        foreach ($arrUUIDList as $strUUID) {
            if($intCnt === $intPostFileCnt){
                break;
            }

             // base64デコード
             $arrBase64 = explode(',', $arrPostParams['obj_tempfile'][$intCnt]);
             $objFileData = '0x'.bin2hex(base64_decode($arrBase64[1]));

             //MIMEタイプから拡張子を選択してファイル名を作成
             $strFileName = $arrPostParams['txt_tempfile_name'][$intCnt];

            if(empty($strUUID))
            {
                //登録（添付ﾌｧｲﾙUUIDの
                if(!$objDao->insertTenpuFile($arrSeikyu,$objFileData,$strFileName,$intFileCnt))
                {
                    $this->arrDataParams[] = "登録に失敗しました。";
                    $bolError = true;
                    break;
                }
            }
            else
            {
                //更新
                if(!$objDao->updateTenpuFile($strUUID,$objFileData,$strFileName))
                {
                    $this->arrDataParams[] = "登録に失敗しました。";
                    $bolError = true;
                    break;
                }
            }
            $intCnt++;
            $intFileCnt++;

        }

        return $bolError;

    }
    /**
     * 一括承認ボタン押下時処理
     *
     * TODO）エラー表示を単項目に設定
     * TODO）ルート処理は仕様策定後変更される可能性がある
     *
     * @param array $arrSeikyu T_請求データキー情報
     * @param string $strApprovalMessage 承認メッセージ
     * @return bool true/エラーあり、false/登録成功
     */
    private function setApprovalAll(array $arrSeikyu, string $strApprovalMessage): bool
    {
        $bolError = false;
        $objDao = new Ashw017Dao($this);


        //承認ユーザー情報取得
        $arrSyoninUser = $objDao->selectSyoninUserInfo($arrSeikyu);

        if($arrSyoninUser['ログインユーザ承認順'] === 0 && $arrSyoninUser['階層1CD'] === '')
        {
            return true;
        }
        
        //請求データ更新
        $objDao->updateSeikyuApproval($arrSeikyu, $arrSyoninUser);

         //更新
         if(!$objDao->updateSyoninFlow($arrSeikyu, $arrSyoninUser, $strApprovalMessage))
         {
             $this->arrDataParams[] = "登録に失敗しました。";
             $bolError = true;
         }

        return $bolError;

    }
    /**
     * 一括承認ボタン押下時処理
     *
     * TODO）エラー表示を単項目に設定
     * TODO）ルート処理は仕様策定後変更される可能性がある
     *
     * @param array $arrSeikyu T_請求データキー情報
     * @param string $strReleaseDate 公開日時
     * @param string $strReleaseMessage 公開メッセージ
     * @return bool true/エラーあり、false/登録成功
     */
    private function setReleaseAll(array $arrSeikyu,string $strReleaseDate, string $strReleaseMessage): bool
    {
        $bolError = false;
        $objDao = new Ashw017Dao($this);

         //更新
         if(!$objDao->updateSeikyuTran($arrSeikyu, $strReleaseDate, $strReleaseMessage))
         {
             $this->arrDataParams[] = "登録に失敗しました。";
             $bolError = true;
         }

        return $bolError;

    }


    /**
     * チェックボックスの状態の保持
     *
     * TODO）エラー表示を単項目に設定
     * TODO）ルート処理は仕様策定後変更される可能性がある
     *
     * @param array $arrPostParams T_請求データキー情報
     * @return array
     */
    private function getCheckBoxSt(array $arrPostParams): array
    {

        $objDao = new Ashw017Dao($this);

        $arrSeikyuRows = $objDao->selectSeikyuDataCheck($arrPostParams);
        $arrCheckedList = array();
        foreach($arrSeikyuRows as $row) {
            $arrCheckedList[$row['請求書番号']] = array( 'check' => 0, 'data' => $row['利用者区分'].','.$row['階層1CD'].','.$row['階層2CD'].','.$row['階層3CD'].','.$row['請求書番号'].','.$row['改訂番号'] );
        }

        return $arrCheckedList;

    }



    /**
     * 指定ファイルのダウンロード。
     *
     * @param array $arrPostParams
     * @return string ダウンロードパス
     */
    public function getCSVFilePath(array $arrPostParams): string
    {
        // $this->logger->operation('指定ファイルのダウンロード');

        $objDao = new Ashw017Dao($this);

        $arrSeikyuRows =$objDao->selectSeikyuDataCSV($arrPostParams);

        $strFolderPath = AspitPath::getPathOfFileServerPdf().DS;
        $strFileName = '請求書一覧(発行)_'.date('Ymd_his').'.csv';
        $strReturn = $strFolderPath.$strFileName;

        $res = fopen($strReturn, 'w');
        if ($res === FALSE) {
            throw new Exception('ファイルの書き込みに失敗しました。');
        }

        //CSVファイルさ屈性
        $arrCsvHead = $this->arrCsvHead;
        mb_convert_variables('SJIS', 'UTF-8', $arrCsvHead);
        fputcsv($res, $arrCsvHead);
        foreach ($arrSeikyuRows as $arrRow) {
            mb_convert_variables('SJIS', 'UTF-8', $arrRow);
            fputcsv($res, $arrRow);
        }

        // ファイルを閉じる
        fclose($res);
        //用意した文字列でダウンロードさせる
        return $strReturn;

    }


    /**
     * csvとKey情報で連想配列化
     *
     * @param string $csv
     * @param array $key
     * @return array
     */
    private function setCSVtoMap(string $csv, array $key): array
    {
        //オペレーションログ
        $csvList = explode(',', $csv);
        $map = array_combine($key, $csvList);
        return $map;
    }


    //↓以下の３つは各画面で個別に実装する事。
    /**
     * FCModeの返却。
     *
     * @return string FCMode。
     * @see BaseAspitFoodController
     */
    public function getFCMode(): string
    {
        if ($this->fcMode === NULL) {
            $this->fcMode = $this->getFCModeByRequest();
        }
        return $this->fcMode;
    }

    /**
     * 抽出店舗区分の返却。
     *
     * @return string 抽出店舗区分。
     * @see BaseAspitFoodController
     */
    public function getTenpoKubun(): string
    {
        return TenpoKubun::ALL;
    }

    /**
     * 閉店基点日の返却。
     *
     * @return string 閉店基点日。
     * @throws AspitException DBエラー発生時
     * @see BaseAspitFoodController
     */
    public function getBaseDate(): string
    {
        if ($this->baseDate === NULL) {
            //・発注想定日を基点日とする
        //    $thf020dao = new Thf020Dao($this);
        //    $this->baseDate = $thf020dao->selectHacchuSouteiDate();
            $this->baseDate = "a";
        }
        return $this->baseDate;
    }
}
