<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Seikyu;

use App\Controller\Food\BaseAspitSeikyuController;
use App\Controller\Food\Seikyu\Dao\Asuw008Dao;
use App\Common\Dao\Food\Seikyu\ParameterDao;
use App\Common\Item\PagingItem;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\Food\Seikyu\PdfPreview;
use App\Common\Enum\Food\Seikyu\OnOff;
use App\Common\Enum\Food\Seikyu\UketoriStatus;
use App\Common\Exception\AspitException;
use App\Common\Utility\Food\Seikyu\DownloadTrait;
use App\Common\Utility\Food\Seikyu\ParamsHandoverTrait;
use App\Common\Utility\AspitPath;
/**
 * 請求書一覧
 *
 * @category Controller
 * @version  Rev 0.0.1   作成 by 田井中
 */
class Asuw008Controller extends BaseAspitSeikyuController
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

    private $strHakkoKaiso2Cd = '';

    //ページ選択リスト
    private $arrPageLimitList = [5, 10, 15, 20, 25, 50, 100];

    private $arrSeikyuKeys = [
        '利用者区分',
        '階層1CD',
        '請求書番号',
     ];


    /**
     * 共通で呼び出される初期処理。
     */
    public function initialize() {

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
        'sel_Kaiso2Cd' => "",
        'sel_HakkoKaiso1Cd' => "",
        'sel_HakkoKaiso2Cd' => "",
        'sel_Tanto' => "",
        'sel_SyoninUmu' => "",
        'txt_ShimeTsuki' => "",
        'txt_HakkouDateSt' => "",
        'txt_HakkouDateEd' => "",
        'txt_ShimeDateSt' => "",
        'txt_ShimeDateEd' => "",
        'txt_NyukinlimDateSt' => "",
        'txt_NyukinlimDateEd' => "",
        'txt_SeikyuNoSt' => "",
        'txt_SeikyuNoEd' => "",
        'txt_SeikyukinSt' => "",
        'txt_SeikyukinEd' => "",
        'chk_kakunin_st' => false,
        'chk_syonin_st' => false,
        'chk_sakujo_flg' => false,
        'json_arrCheckedList' => "",
    ];

    //データ項目：他メソッドと連携用にクラスで定義
    private $arrDataParams = [
        'bol_searched' => false, //リクエストを処理したらtrue
        'sel_DispNum'  => self::PAGE_LIMIT_SELECT_DEFAULT,
        'sel_Kaiso2Cd' => "",
        'sel_HakkoKaiso1Cd' => "",
        'sel_HakkoKaiso2Cd' => "",
        'sel_Tanto' => "",
        'sel_SyoninUmu' => "",
        'txt_ShimeTsuki' => "",
        'txt_HakkouDateSt' => "",
        'txt_HakkouDateEd' => "",
        'txt_ShimeDateSt' => "",
        'txt_ShimeDateEd' => "",
        'txt_NyukinlimDateSt' => "",
        'txt_NyukinlimDateEd' => "",
        'txt_SeikyuNoSt' => "",
        'txt_SeikyuNoEd' => "",
        'txt_SeikyukinSt' => "",
        'txt_SeikyukinEd' => "",
        'chk_kakunin_st' => false,
        'chk_syonin_st' => false,
        'chk_sakujo_flg' => false,
        'json_arrCheckedList' => "",
    ];


    //承認状況リスト
    private $arrKakuninStList = [
        UketoriStatus::RELEASE_UNREAD => '未読',
        UketoriStatus::RELEASE_READ => '既読',
        UketoriStatus::SEND_BACK_HAKKO => '差戻（発行側）',
    ];

    //確認状況リスト
    private $arrSyoninStList = [
        UketoriStatus::UNTREATED.",".UketoriStatus::RELEASE_UNREAD.",".UketoriStatus::RELEASE_READ => '未処理',
        UketoriStatus::APPROVAL => '承認中',
        UketoriStatus::APPROVED => '承認完了',
        UketoriStatus::SEND_BACK_UKETORI => '差戻',
    ];

    //受取ｽﾃｰﾀｽリスト
    private $arrSyoninUmuList = [
        "1" => '有',
        "0" => '無',
    ];

    //引継ぎ検索条件リスト
    private $arrHandoverListSearchParams = [
        'hid_Asuw008_now_page' => ['now_page', 'asuw008', '1'],
        'hid_Asuw008_DispNum' => ['sel_DispNum', 'asuw008', ''],
        'hid_Asuw008_Kaiso2Cd' => ['sel_Kaiso2Cd', 'asuw008', ''],
        'hid_Asuw008_HakkoKaiso1Cd' => ['sel_HakkoKaiso1Cd', 'asuw008', ''],
        'hid_Asuw008_HakkoKaiso2Cd' => ['sel_HakkoKaiso2Cd', 'asuw008', ''],
        'hid_Asuw008_HakkouDateSt' => ['txt_HakkouDateSt', 'asuw008', ''],
        'hid_Asuw008_HakkouDateEd' => ['txt_HakkouDateEd', 'asuw008', ''],
        'hid_Asuw008_ShimeDateSt' => ['txt_ShimeDateSt', 'asuw008', ''],
        'hid_Asuw008_ShimeDateEd' => ['txt_ShimeDateEd', 'asuw008', ''],
        'hid_Asuw008_NyukinlimDateSt' => ['txt_NyukinlimDateSt', 'asuw008', ''],
        'hid_Asuw008_NyukinlimDateEd' => ['txt_NyukinlimDateEd', 'asuw008', ''],
        'hid_Asuw008_SeikyuNoSt' => ['txt_SeikyuNoSt', 'asuw008', ''],
        'hid_Asuw008_SeikyuNoEd' => ['txt_SeikyuNoEd', 'asuw008', ''],
        'hid_Asuw008_SeikyukinSt' => ['txt_SeikyukinSt', 'asuw008', ''],
        'hid_Asuw008_SeikyukinEd' => ['txt_SeikyukinEd', 'asuw008', ''],
        'hid_Asuw008_kakunin_st' => ['chk_kakunin_st', 'asuw008', ''],
        'hid_Asuw008_syonin_st' => ['chk_syonin_st', 'asuw008', ''],
        'hid_Asuw008_Tanto' => ['sel_Tanto', 'asuw008', ''],
        'hid_Asuw008_SyoninUmu' => ['sel_SyoninUmu', 'asuw008', ''],
        'hid_Asuw008_sakujo_flg' => ['chk_sakujo_flg', 'asuw008', ''],
        'hid_Asuw008_arrCheckedList' => ['json_arrCheckedList', 'asuw008', ''],
    ];

    //CSVヘッダー
    private $arrCsvHead = array(
        "請求書番号"
        ,"改訂番号"
        ,"階層2コード"
        ,"発行側階層1コード"
        ,"発行側階層2コード"
        ,"発行側階層3コード"
        ,"階層2名称"
        ,"発行側階層1名称"
        ,"発行側階層2名称"
        ,"発行側階層3名称"
        ,"発行日"
        ,"締日"
        ,"入金期限"
        ,"ご請求金額（税込）"
        ,"確認状況"
        ,"承認状況"
        ,"承認担当"
        ,"添付資料（発行側）"
        ,"添付資料"
    );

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
        $this->logger->operation('Asuw008画面初期表示');

        //規定
        parent::initializeForIndexPage(10002, 0);

        //ページング初期情報
        $objPagingData = new PagingItem(); //ページング情報
        $objPagingData->limitList = $this->arrPageLimitList; //１ページ表示件数リスト
        $objPagingData->limit = $this->arrPageLimitList[$this->arrSearchParams['sel_DispNum']]; //1ページ表示件数
        $objPagingData->page = (int)self::INITIAL_PAGE; //現在ページ

        //全階層閲覧フラグ
        $bolAllKaisoFlg = $this->chkAuthAcl();

        //全階層閲覧フラグがfalseの場合、階層2CDの検索条件を保持しない
        if(!$bolAllKaisoFlg){
            unset($this->arrHandoverListSearchParams['hid_Asuw008_Kaiso2Cd']);
        }

        $arrDataParams = $this->arrDataParams;

        $objDao = new Asuw008Dao($this);

        //営業所コードリスト
        $arrKaiso2CDList =$objDao->getKaiso2CdList();

        //階層1CDリスト
        $arrHakkoKaiso1CdList = $objDao->getHakkoKaiso1CdList();

        //階層2CDリスト
        $arrHakkoKaiso2Cd = $objDao->getHakkoKaiso2CdList();

        $arrHakkoKaiso2CdList = [];
        foreach($arrHakkoKaiso2Cd as $array) {
            $arrHakkoKaiso2CdList[$array['階層1CD']][$array['階層2CD']] = $array['名称'];
        }


        //ﾕｰｻﾞｰリスト
        $arrUserList = $objDao->getUserList($bolAllKaisoFlg);

        //請求合計金額
        $strKingakuSum = 0;

        //発行ステータスリスト
        $arrKakuninStList = $this->arrKakuninStList;

        //受取ステータスリスト
        $arrSyoninStList = $this->arrSyoninStList;

        //承認有無リスト
        $arrSyoninUmuList = $this->arrSyoninUmuList;

        //削除フラグ
        $arrSakujoFlg = $this->arrSakujoFlg;

        //チェックボックス状態保持用（JSON形式）
        $arrCheckedList = $this->arrCheckedList;

        //エラーリスト：クラスで定義した変数をセット
        $arrErrorList = $this->arrErrorList;

        //検索条件保持用
        $strHakkoKaiso2Cd = $this->strHakkoKaiso2Cd;

        //デフォルトメッセージ取得
        $objParameterDao = new ParameterDao($this);
        $arrDefaultSyoninMsg = $objParameterDao->getParameterData('uketori_default_msg',"1");
        $strDefaultSyoninMsg = (empty($arrDefaultSyoninMsg[0]['ﾊﾟﾗﾒｰﾀ1'])? '': $arrDefaultSyoninMsg[0]['ﾊﾟﾗﾒｰﾀ1']);

        //引継ぎ検索条件リスト
        $arrHandoverListSearchParams = $this->arrHandoverListSearchParams;

        //検索項目：クラス変数をセット
        $arrSearchParams = $this->arrSearchParams;
        if ($this->Cookie->check('seikyu.Asuw008.search.sel_DispNum'))
        {
            $arrSearchParams['sel_DispNum'] = $this->Cookie->read('seikyu.Asuw008.search.sel_DispNum');
        }

        // 成功リスト
        $arrSuccessList = array();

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
            if($strFormType !== "" && $strFormType !== "pdf")
            {
                $arrCheckedList= json_decode($arrPostParams['json_arrCheckedList'],true);
                $arrSeikyuKeys = $this->arrSeikyuKeys;
                $blnErrorFlg = true;
            }
            if($strFormType !== "pdf")
            {
                $strHakkoKaiso2Cd = (empty($arrPostParams['sel_HakkoKaiso2Cd'])? '': $arrPostParams['sel_HakkoKaiso2Cd']);
            }
            switch($strFormType)
            {
                case 'confirm': //一括確認
                    $blnErrorFlg = $this->transaction(function () use ($arrCheckedList, $arrSeikyuKeys, $blnErrorFlg) {
                        foreach ($arrCheckedList as $strSeikyuRow) {
                            if((int)$strSeikyuRow['check'] === 0)
                            {
                                continue;
                            }
                            //チェックされた項目の情報を連想配列化
                            $arrSeikyu = $this->setCSVtoMap($strSeikyuRow['data'], $arrSeikyuKeys);
                            if(!$this->setConfirmlAll($arrSeikyu))
                            {
                                $blnErrorFlg = false;
                            }
                        }
                        return $blnErrorFlg;
                    }, $objDao->getConnectionNo());
                    if($blnErrorFlg)
                    {
                        $arrErrorList = $this->arrErrorList;
                        $arrErrorList['area'][] = '確認可能なデータが1件もありません';
                        //View用変数を渡す
                        $arrDataParams = $arrPostParams;
                    }
                    else
                    {
                        $arrErrorList = $this->arrErrorList;
                        $arrSuccessList[] = "データを一括確認しました";
                    }
                    $this->arrErrorList = $arrErrorList;

                    break;

                case 'approval': //一括承認
                    $blnErrorFlg = $this->transaction(function () use ($arrCheckedList, $arrSeikyuKeys, $arrPostParams, $blnErrorFlg) {
                        foreach ($arrCheckedList as $strSeikyuRow) {
                            if((int)$strSeikyuRow['check'] === 0)
                            {
                                continue;
                            }
                            //チェックされた項目の情報を連想配列化
                            $arrSeikyu = $this->setCSVtoMap($strSeikyuRow['data'], $arrSeikyuKeys);
                            if(!$this->setApprovalAll($arrSeikyu, $arrPostParams['txt_approval_message']))
                            {
                                $blnErrorFlg = false;
                            }
                        }
                        return $blnErrorFlg;
                    }, $objDao->getConnectionNo());
                    if($blnErrorFlg)
                    {
                        $arrErrorList = $this->arrErrorList;
                        $arrErrorList['area'][] = '承認可能なデータが1件もありません';
                        //View用変数を渡す
                        $arrDataParams = $arrPostParams;
                    }
                    else
                    {
                        $arrErrorList = $this->arrErrorList;
                        $arrSuccessList[] = "データを一括承認しました";
                    }
                    $this->arrErrorList = $arrErrorList;
                    break;

                case 'csv':
                    $strCSVPath = $this->getCSVFilePath($arrPostParams);
                    $objResponse = $this->fileDownload($strCSVPath);
                    unlink($strCSVPath);
                    return $objResponse;
                    break;

                case 'tenpu_download':
                    $strFilePath = $this->getTenpuFilePath($arrPostParams);
                    $objResponse = $this->fileDownload($strFilePath);
                    unlink($strFilePath);
                    return $objResponse;
                    break;

                //pdfプレビュー（Ajax処理）
                case 'pdf':
                    $strPdfPath = $this->getPreviewPdfPath($arrPostParams);
                    return $this->response->withType('application/json')->withStringBody($strPdfPath);
                    break;

                default: //検索
                    $arrErrorList = $this->arrErrorList;
            }
            //請求合計金額
            $strKingakuSum = $objDao->getSeikyuKingakuSum($arrPostParams, $bolAllKaisoFlg);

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

            $this->Cookie->write('seikyu.Asuw008.search.sel_DispNum', $arrSearchParams['sel_DispNum']);

        }

        //ページング処理
        $this->setPagingData($objPagingData);

        //View用変数を渡す
        $this->set(compact('objPagingData', 'arrSearchParams', 'arrHandoverListSearchParams', 'arrKaiso2CDList', 'arrHakkoKaiso1CdList', 'arrHakkoKaiso2CdList', 'arrUserList', 'arrKakuninStList', 'arrSyoninStList', 'arrSyoninUmuList', 'arrSuccessList', 'arrErrorList','arrDataParams', 'strKingakuSum','arrSakujoFlg', 'arrCheckedList', 'strHakkoKaiso2Cd', 'bolAllKaisoFlg', 'strDefaultSyoninMsg'));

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
        $this->logger->operation('Asuw008/search 「請求書一覧」検索');

        //全階層閲覧フラグ
        $bolAllKaisoFlg = $this->chkAuthAcl();

        //検索項目取得
        $objDao = new Asuw008Dao($this);

        //営業所コードリスト
        $arrKaiso2CDList =$objDao->getKaiso2CdList();

        //発行先リスト
        $arrHakkoKaiso1CdList = $objDao->getHakkoKaiso1CdList();

        //店舗コードリスト
        $arrHakkoKaiso2CdList = $objDao->getHakkoKaiso2CdList();

        //ﾕｰｻﾞｰリスト
        $arrUserList = $objDao->getUserList($bolAllKaisoFlg);

        //承認有無リスト
        $arrSyoninUmuList = $this->arrSyoninUmuList;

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

        if($bolAllKaisoFlg){
            //階層２
            if(!empty($arrPostParams['sel_Kaiso2Cd']) && !array_key_exists($arrPostParams['sel_Kaiso2Cd'], $arrKaiso2CDList))
            {
                $arrErrorList['fields']['search']['sel_Kaiso2Cd'][] = "内容が不正です。";
                $bolErrorFlg = true;
            }
            else
            {
                $arrSearchParams['sel_Kaiso2Cd'] = isset($arrPostParams['sel_Kaiso2Cd']) ? (int) $arrPostParams['sel_Kaiso2Cd'] : 0;
            }
        }

        //発行側　階層１
        $strKaiso1Cd = !empty($arrPostParams['sel_HakkoKaiso1Cd']) ? explode(',',$arrPostParams['sel_HakkoKaiso1Cd'])[0] : null;
        if($strKaiso1Cd && array_search( $strKaiso1Cd, array_column( $arrHakkoKaiso1CdList, '階層1CD') ) === false )
        {
            $arrErrorList['fields']['search']['sel_HakkoKaiso1Cd'][] = "内容が不正です。";
            $bolErrorFlg = true;
        }
        else
        {
            $arrSearchParams['sel_HakkoKaiso1Cd'] = (empty($arrPostParams['sel_HakkoKaiso1Cd'])? '': $arrPostParams['sel_HakkoKaiso1Cd']);
        }

        //発行側　階層２
        $arrCheckKaiso2Cd = array_filter( $arrHakkoKaiso2CdList, function($row) use($strKaiso1Cd,$arrPostParams) {
            if ( $strKaiso1Cd === $row['階層1CD'] && $arrPostParams['sel_HakkoKaiso2Cd'] === $row['階層2CD'] ) {
                return true;

            } else {
                return false;
            }
        });
        if( !empty($arrPostParams['sel_HakkoKaiso2Cd']) && empty($arrCheckKaiso2Cd) )
        {
            $arrErrorList['fields']['search']['sel_HakkoKaiso2Cd'][] = "内容が不正です。";
            $bolErrorFlg = true;
        }
        else
        {
            $arrSearchParams['sel_HakkoKaiso2Cd'] = (int)(empty($arrPostParams['sel_HakkoKaiso2Cd'])? 0: $arrPostParams['sel_HakkoKaiso2Cd']);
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
        if(!empty($arrPostParams['txt_HakkouDateEd']) && !empty($arrPostParams['txt_HakkouDateSt']))
        {
            $intHakkoDateSt = (int)str_replace('/', '', trim($arrPostParams['txt_HakkouDateSt']));
            $intHakkoDateEd = (int)str_replace('/', '', trim($arrPostParams['txt_HakkouDateEd']));
            if((int)$intHakkoDateSt > (int)$intHakkoDateEd)
            {
                $arrErrorList['fields']['search']['txt_HakkouDateSt'][] = "発行日の日付の範囲指定が誤っています。";
                $bolErrorFlg = true;
            }
        }
        //締日開始
        if(!empty($arrPostParams['txt_ShimeDateSt']))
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
        if(!empty($arrPostParams['txt_ShimeDateEd']))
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
        if(!empty($arrPostParams['txt_ShimeDateSt']) && !empty($arrPostParams['txt_ShimeDateEd']))
        {
            $intShimeDateSt = (int)str_replace('/', '', trim($arrPostParams['txt_ShimeDateSt']));
            $intShimeDateEd = (int)str_replace('/', '', trim($arrPostParams['txt_ShimeDateEd']));
            if((int)$intShimeDateSt > (int)$intShimeDateEd)
            {
                $arrErrorList['fields']['search']['txt_ShimeDateSt'][] = "締日の日付の範囲指定が誤っています。";
                $bolErrorFlg = true;
            }
        }
        //入金期限開始
        if(!empty($arrPostParams['txt_NyukinlimDateSt']))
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
        if(!empty($arrPostParams['txt_NyukinlimDateEd']))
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
        if(!empty($arrPostParams['txt_NyukinlimDateSt']) && !empty($arrPostParams['txt_NyukinlimDateEd']))
        {
            $intNyukinlimDateSt = (int)str_replace('/', '', trim($arrPostParams['txt_NyukinlimDateSt']));
            $intNyukinlimDateEd = (int)str_replace('/', '', trim($arrPostParams['txt_NyukinlimDateEd']));
            if((int)$intNyukinlimDateSt > (int)$intNyukinlimDateEd)
            {
                $arrErrorList['fields']['search']['txt_NyukinlimDateSt'][] = "入金期限の日付の範囲指定が誤っています。";
                $bolErrorFlg = true;
            }
        }
        //請求書番号開始
        if(!empty($arrPostParams['txt_SeikyuNoSt']))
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
        if(!empty($arrPostParams['txt_SeikyuNoEd']))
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
        //請求書番号範囲
        if(!empty($arrPostParams['txt_SeikyuNoSt']) && !empty($arrPostParams['txt_SeikyuNoEd']))
        {
            $intSeikyuNoSt = (int)trim($arrPostParams['txt_SeikyuNoSt']);
            $intSeikyuNoEd = (int)trim($arrPostParams['txt_SeikyuNoEd']);
            if((int)$intSeikyuNoSt > (int)$intSeikyuNoEd)
            {
                $arrErrorList['fields']['search']['txt_SeikyuNoSt'][] = "請求書番号の範囲指定が誤っています。";
                $bolErrorFlg = true;
            }
        }
        //請求金額開始
        if(!empty($arrPostParams['txt_SeikyukinSt']))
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
        if(!empty($arrPostParams['txt_SeikyukinEd']))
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
        //請求書番号範囲
        if(!empty($arrPostParams['txt_SeikyukinSt']) && !empty($arrPostParams['txt_SeikyukinEd']))
        {
            $intSeikyuKingakuSt = (int)str_replace(',', '', trim($arrPostParams['txt_SeikyukinSt']));
            $intSeikyuKingakuEd = (int)str_replace(',', '', trim($arrPostParams['txt_SeikyukinEd']));
            if((int)$intSeikyuKingakuSt > (int)$intSeikyuKingakuEd)
            {
                $arrErrorList['fields']['search']['txt_SeikyukinSt'][] = "請求金額の範囲指定が誤っています。";
                $bolErrorFlg = true;
            }
        }
        //確認状況
        if(!empty($arrPostParams['chk_kakunin_st']))
        {
            $arrSearchParams['chk_kakunin_st'] = $arrPostParams['chk_kakunin_st'];
        }
        //承認状況
        if(!empty($arrPostParams['chk_syonin_st']))
        {
            $arrSearchParams['chk_syonin_st'] = $arrPostParams['chk_syonin_st'];
        }
        //処理担当者
        if(!empty($arrPostParams['sel_Tanto']) && !array_key_exists($arrPostParams['sel_Tanto'], $arrUserList))
        {
            $arrErrorList['fields']['search']['sel_Tanto'][] = "承認担当者が登録されていません。";
            $bolErrorFlg = true;
        }
        else
        {
            $arrSearchParams['sel_Tanto'] = $arrPostParams['sel_Tanto'];
        }
        //承認有無
        if(!empty($arrPostParams['sel_SyoninUmu']) && !array_key_exists($arrPostParams['sel_SyoninUmu'], $arrSyoninUmuList))
        {
            $arrErrorList['fields']['search']['sel_SyoninUmu'][] = "内容が不正です。";
            $bolErrorFlg = true;
        }
        else
        {
            $arrSearchParams['sel_SyoninUmu'] = (empty($arrPostParams['sel_SyoninUmu'])? '': $arrPostParams['sel_SyoninUmu']);
        }
        //削除済データ
        $arrSearchParams['chk_sakujo_flg'] = (empty($arrPostParams['chk_sakujo_flg'])? '': $arrPostParams['chk_sakujo_flg']);

        //エラーならtrueを返す
        if ($bolErrorFlg)
        {
            $this->arrErrorList = $arrErrorList;

            return $objPagingData;
        }

        //検索条件情報を引継ぎ検索条件リストに設定する
        $arrHandoverListSearchParams = $this->setParams_HandoverToSearch($arrPostParams, $objPagingData->page, $arrHandoverListSearchParams);
        $this->arrHandoverListSearchParams = $arrHandoverListSearchParams;

        //結果をセット
        $arrSearchParams['bol_searched'] = true;

        //表示データ取得　＊POSTリクエストの時のみ、リストデータを取得する。
        //データ取得時のView：検索枠をしまう。検索結果を表示する。
        //送信後、ローディングのぐるぐるを表示。
         $objPagingData = $objDao->selectKoukaiSeikyuData($arrSearchParams, $objPagingData, $bolAllKaisoFlg);

         $this->arrSearchParams = $arrSearchParams;
         return $objPagingData;

    }
    /**
     * 一括公開ボタン押下時処理
     *
     * @param array $arrSeikyu T_請求公開データキー情報
     * @return bool true/エラーあり、false/登録成功
     */
    private function setConfirmlAll(array $arrSeikyu): bool
    {
        //オペレーションログ
        $this->logger->operation('Asuw008/insert');

        $bolError = false;
        $objDao = new Asuw008Dao($this);


        //請求データ更新
        $objDao->updateSeikyu($arrSeikyu);

         //更新
         if(!$objDao->updateKoukaiSeikyu($arrSeikyu))
         {
             $this->arrDataParams[] = "登録に失敗しました。";
             $bolError = true;
         }

        return $bolError;

    }


    /**
     * 一括承認ボタン押下時処理
     *
     * @param array $arrSeikyu T_請求データキー情報
     * @param string $strApprovalMessage 承認メッセージ
     * @return bool true/エラーあり、false/登録成功
     */
    private function setApprovalAll(array $arrSeikyu, string $strApprovalMessage): bool
    {
        //オペレーションログ
        $this->logger->operation('Asuw008/insert');

        $bolError = false;
        $objDao = new Asuw008Dao($this);

        //承認ユーザー情報取得
        $arrSyoninUser = $objDao->selectSyoninUserInfo($arrSeikyu);

        if($arrSyoninUser['ログインユーザ承認順'] === 0 && $arrSyoninUser['階層1CD'] === '')
        {
            return true;
        }
        //公開請求データ更新
        $objDao->updateKoukaiSeikyuApproval($arrSeikyu, $arrSyoninUser);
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
     * チェックボックスの状態の保持
     *
     * @param array $arrPostParams T_請求データキー情報
     * @return array
     */
    private function getCheckBoxSt(array $arrPostParams): array
    {;

        $objDao = new Asuw008Dao($this);
        //全階層閲覧フラグ
        $bolAllKaisoFlg = $this->chkAuthAcl();

        $arrSeikyuRows = $objDao->selectKoukaiSeikyuDataCheck($arrPostParams,$bolAllKaisoFlg);
        $arrCheckedList = array();
        foreach($arrSeikyuRows as $row) {
            $arrCheckedList[$row['請求書番号']] = array( 'check' => 0, 'data' => $row['利用者区分'].','.$row['階層1CD'].','.$row['請求書番号'] );
        }

        return $arrCheckedList;

    }


    /**
     * 指定ファイルのダウンロード。
     *
     * @param array $arrPostParams T_請求データキー情報
     * @return string ダウンロードパス
     */
    public function getCSVFilePath($arrPostParams): string
    {
        // $this->logger->operation('指定ファイルのダウンロード');

        $objDao = new Asuw008Dao($this);

        //全階層閲覧フラグ
        $bolAllKaisoFlg = $this->chkAuthAcl();

        $arrSeikyuRows =$objDao->selectKoukaiSeikyuDataCSV($arrPostParams,$bolAllKaisoFlg);

        $strFolderPath = AspitPath::getPathOfPdf().DS;
        $strFileName = '請求書一覧(受取)_'.date('Ymd_his').'.csv';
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
     * 指定ファイルのダウンロード。
     *
     * @param array $arrPostParams T_請求データキー情報
     * @return string ダウンロードパス
     */
    public function getTenpuFilePath(array $arrPostParams): string
    {
        // $this->logger->operation('指定ファイルのダウンロード');

        $objDao = new Asuw008Dao($this);

        $strFolderPath = AspitPath::getPathOfPdf().DS;
        //ファイルデータ取得
        $arrFileDataRows =$objDao->selectFileData($arrPostParams['hid_tenpu_download_uuid']);
        //ファイルサーバ（localはtemprdf）にファイルを保存
        file_put_contents($strFolderPath.$arrFileDataRows['ﾌｧｲﾙ名称'],$arrFileDataRows['添付ﾌｧｲﾙ']);
        $strFileName = $strFolderPath.$arrFileDataRows['ﾌｧｲﾙ名称'];

        //ファイルパスを返す
        return $strFileName;

    }



    /**
     * プレビュー用PDFデータ取得
     *
     * @param array $arrPostParams
     * @return string ダウンロードパス
     */
    public function getPreviewPdfPath(array $arrPostParams): string
    {
        $objDao = new Asuw008Dao($this);

        $strFolderPath = AspitPath::getPathOfPdf();
        $strFileName = date('Ymd_His').'_'.$this->getAspitSession()->logonUserId().'_.pdf';

        $arrFileDataRows =$objDao->getPdfFileData($arrPostParams);
        if(empty($arrFileDataRows)){
            $strReturn = PdfPreview::NOT_FOUND;
        } else {
            if( $arrFileDataRows['作成ｽﾃｰﾀｽ'] === OnOff::OFF ){
                $strReturn = PdfPreview::COMING_SOON;
                //該当データのPDF作成の優先順位を上げる
                $objDao->updateSeikyuImage($arrPostParams);
            } else {
                //データ取得時はデータ作成し、ファイルパスを返す
                file_put_contents($strFolderPath . DS .$strFileName ,$arrFileDataRows['PDFﾌｧｲﾙ']);
                $strReturn = PdfPreview::RETURN_PATH.$strFileName;
            }
        }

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
