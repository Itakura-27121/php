<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Seikyu;

//インポート
use App\Controller\Food\BaseAspitSeikyuController;
use App\Controller\Food\Seikyu\Dao\Ashw018Dao;
use App\Common\Dao\Food\Seikyu\ParameterDao;
use App\Common\Item\PagingItem;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\ConnectionNo;
use App\Common\Enum\Food\Seikyu\OnOff;
use App\Common\Enum\Food\Seikyu\PdfPreview;
use App\Common\Utility\AspitPath;
use App\Common\Exception\AspitException;
use App\Common\Enum\Food\Seikyu\TenpuFileUpload;
use App\Common\Utility\Food\Seikyu\DownloadTrait;
use App\Common\Utility\Food\Seikyu\ParamsHandoverTrait;

/**
 * 請求詳細
 *
 * @category Controller
 * @version  Rev 0.0.1   作成 by 金城栄志郎
 */
class Ashw018Controller extends BaseAspitSeikyuController
{
    //ダウンロード処理
    use DownloadTrait;

    //パラメータ引継ぎ処理
    use ParamsHandoverTrait;

    /** 画面Revision。 */
    const REVISION = '22.3.10';
    /** 表示件数選択初期値。 */
    const PAGE_LIMIT_SELECT_DEFAULT = 1;
    /** 現在ページ初期値。 */
    const NOW_PAGE_DEFAULT = 1;
    /** 金額の最大桁数 */
    const KINGAKU_MAX_LENGTH = 11;
    /** 備考の最大文字数 */
    const BIKO_MAX_LENGTH = 500;

    //上位画面
    private $arrReternProgramId = ['controller' => 'ashw017'];

    //ページ選択リスト
    private $arrPageLimitList = [5, 10, 15, 20, 25, 50, 100];

    /** @var string FCMode。 */
    private $fcMode = NULL;
    /** @var string 閉店基点日。 */
    private $baseDate = NULL;

    //エラー情報：他メソッドと連携用にクラスで定義
    private $arrErrorList = [
        'area' => [], //相関エラー：画面上部で出すエラー
        'fields' => [], //各項目（単項目）エラー：各項目で出すエラー '[search|insert]''[フィールド名]' => ['エラーメッセージ'[, 'エラーメッセージ']...],
    ];

    //フォーム項目　全て持ち回る
    private $arrPostParams = [
        'sel_DispNum1'     => self::PAGE_LIMIT_SELECT_DEFAULT, //一覧表示行数 おもて
        'sel_DispNum2'     => self::PAGE_LIMIT_SELECT_DEFAULT, //一覧表示行数 店舗・部門
        'sel_DispNum3'     => self::PAGE_LIMIT_SELECT_DEFAULT, //一覧表示行数 商品
        'sel_DispNum4'     => self::PAGE_LIMIT_SELECT_DEFAULT, //一覧表示行数 改訂履歴
        'str_NowPage1'     => self::NOW_PAGE_DEFAULT, //現在ページ おもて
        'str_NowPage2'     => self::NOW_PAGE_DEFAULT, //現在ページ 店舗・部門
        'str_NowPage3'     => self::NOW_PAGE_DEFAULT, //現在ページ 商品
        'str_NowPage4'     => self::NOW_PAGE_DEFAULT, //現在ページ 改訂履歴
        'str_formtype'     => 'omote', //初期画面
        'hid_seikyusyo_no' => '', //請求書番号
        'hid_kaitei_no'    => '', //改訂番号
    ];

    //時選択リスト
    private $arrHourList = [];
    //分選択リスト
    private $arrMinitsList = [];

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

    //バリデーションチェックエラー時のデータ一時保存リスト
    private $arrDataParams = [
        '前回ご請求金額' => 0,
        '前回ご入金額' => 0,
        '調整金額' => 0,
        'その他金額１' => 0,
        'その他金額２' => 0,
        'その他金額３' => 0,
        'その他金額４' => 0,
        'その他金額５' => 0,
        'その他金額６' => 0,
        '備考' => '',
    ];

    /**
     * 請求詳細表示
     */
    public function index()
    {
        //オペレーションログ　規定
        $this->logger->operation('ASHW018画面初期表示');

        //規定
        parent::initializeForIndexPage(10002, 0);

        //DAO
        $objAshw18Dao = new Ashw018Dao($this);

        //エラーリスト：クラスで定義した変数をセット
        $arrErrorList = $this->arrErrorList;

        //アップロードサイズ取得
        $objParamDao = new ParameterDao($this);
        $arrUploadSizeData = $objParamDao->getParameterData('upload_size', '1');
        $strUploadSizeData = $arrUploadSizeData[0]['ﾊﾟﾗﾒｰﾀ1'];
        $this->set(compact('strUploadSizeData'));

        //クッキーに一覧表示行数があればセット
        if($this->Cookie->check('seikyu.ashw018.search.sel_DispNum1')) $this->arrPostParams['sel_DispNum1'] = (int)$this->Cookie->read('seikyu.ashw018.search.sel_DispNum1');
        if($this->Cookie->check('seikyu.ashw018.search.sel_DispNum2')) $this->arrPostParams['sel_DispNum2'] = (int)$this->Cookie->read('seikyu.ashw018.search.sel_DispNum2');
        if($this->Cookie->check('seikyu.ashw018.search.sel_DispNum3')) $this->arrPostParams['sel_DispNum3'] = (int)$this->Cookie->read('seikyu.ashw018.search.sel_DispNum3');
        if($this->Cookie->check('seikyu.ashw018.search.sel_DispNum4')) $this->arrPostParams['sel_DispNum4'] = (int)$this->Cookie->read('seikyu.ashw018.search.sel_DispNum4');

        //ページング初期情報
        $objPagingData = new PagingItem(); //ページング情報
        $objPagingData->limitList = $this->arrPageLimitList; //１ページ表示件数リスト
        $objPagingData->limit = $this->arrPageLimitList[$this->arrPostParams['sel_DispNum1']]; //1ページ表示件数
        $objPagingData->page = (int)$this->arrPostParams['str_NowPage1']; //現在ページ

        //ページング処理 ＊AspitSeikyuHelper->viewPageIndex()で参照変数が固定なのでここでセット
        $arrSearchParams['sel_DispNum'] = (int)$this->arrPostParams['sel_DispNum1'];
        $this->set(compact('arrSearchParams'));
        $this->setPagingData($objPagingData, '行');

        //引継ぎ検索条件リスト
        $arrHandoverListSearchParams = $this->arrHandoverListSearchParams;

        /*
         * 時分リスト作成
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

        // 成功リスト
        $arrSuccessList = array();

        //POSTリクエスト
        if($this->request->is('post'))
        {
            //POSTリクエスト取得
            $arrPostParams = $this->request->getData();

            //メンバ変数パラメータ更新
            foreach($this->arrPostParams as $strKey => $strValue)
            {
                if(isset($arrPostParams[$strKey])) $this->arrPostParams[$strKey] = $arrPostParams[$strKey];
            }

            //引き継いだ前画面の検索状態の情報を取得
            $arrHandoverListSearchParams = $this->setParams_PostToHandover($arrPostParams, $arrHandoverListSearchParams);
            $this->arrHandoverListSearchParams = $arrHandoverListSearchParams;
            $this->set(compact('arrHandoverListSearchParams'));

            //上位リクエスト確認：請求書番号、改訂番号
            if(!isset($this->arrPostParams['hid_seikyusyo_no']) || !isset($this->arrPostParams['hid_kaitei_no']))
            {
                //無ければ上位に戻す
                return $this->redirect($this->arrReternProgramId);
            }

            //承認・差戻
            if(isset($arrPostParams['hid_shoninmodoshi']))
            {
                switch($arrPostParams['hid_shoninmodoshi'])
                {
                    case 1: //承認処理
                        // バリデーションチェック
                        if($this->chkValidation($arrPostParams)){
                            $arrErrorList = $this->arrErrorList;
                        } else {
                            if($objAshw18Dao->shounin($arrPostParams))
                            {
                                $this->arrErrorList['area'][] = "承認に失敗しました。";
                            }
                        }
                        break;
                    case 2: //差戻処理
                        if($objAshw18Dao->sashimodoshi($arrPostParams))
                        {
                            $this->arrErrorList['area'][] = "差戻に失敗しました。";
                        }
                        break;
                }
            }
            //請求書公開・取消処理
            if(isset($arrPostParams['hid_seikyushoKokai']))
            {
                switch($arrPostParams['hid_seikyushoKokai'])
                {
                    case 1: //公開処理
                        // バリデーションチェック
                        if($this->chkValidation($arrPostParams)){
                            $arrErrorList = $this->arrErrorList;
                        } else {
                            if($objAshw18Dao->seikyushoKoukai($arrPostParams))
                            {
                                $this->arrErrorList['area'][] = "請求書公開処理に失敗しました。";
                            }
                        }
                        break;
                    case 2: //取消処理
                        if($objAshw18Dao->seikyushoTorikeshi($arrPostParams))
                        {
                            $this->arrErrorList['area'][] = "請求書公開取消処理に失敗しました。";
                        }
                        break;
                }
            }

            //添付ファイルアップロード
            if(isset($arrPostParams['hid_fileUpload']))
            {
                if($arrPostParams['hid_fileUpload'] == 1)
                {
                    //ファイルサイズオーバーチェック
                    if($this->checkTenpuFile($arrPostParams))
                    {
                        if($this->uploadTenpuShiryo($arrPostParams))
                        {
                            $arrErrorList['area'][] = "添付ファイルの登録に失敗しました。";
                        }
                        else
                        {
                            $arrSuccessList[] = "添付ファイルを登録（削除）しました。";
                        }
                    }
                    else
                    {
                        $arrErrorList = $this->arrErrorList;
                    }

                }
            }

            //添付ファイルダウンロード
            if(!empty($arrPostParams['hid_tenpu_download_uuid']))
            {
                $strFilePath = $this->getTenpuFilePath($arrPostParams);
                $objResponse = $this->fileDownload($strFilePath);
                unlink($strFilePath);
                return $objResponse;
            }

            //担当者変更処理
            if($this->chkAuthTyle("ashw018", "app")
                && isset($arrPostParams['hid_tantosha_henko_no'])
                && isset($arrPostParams['hid_tantosha_henko_id'])
            )
            {
                //担当者変更
                if($objAshw18Dao->shouninTantouEntry($arrPostParams))
                {
                    $this->arrErrorList['area'][] = "担当者の設定に失敗しました。";
                }

            }

            //エラーリストを更新
            $this->arrErrorList = $arrErrorList;

            //各処理呼び出し
            $str_formtype = $this->arrPostParams['str_formtype'];
            if($this->$str_formtype())
            {
                //エラーがあれば請求書一覧に戻す
                return $this->redirect($this->arrReternProgramId);
            }

            //一覧表示行数クッキー記録
            $this->Cookie->write('seikyu.ashw018.search.sel_DispNum1', $this->arrPostParams['sel_DispNum1']);
            $this->Cookie->write('seikyu.ashw018.search.sel_DispNum2', $this->arrPostParams['sel_DispNum2']);
            $this->Cookie->write('seikyu.ashw018.search.sel_DispNum3', $this->arrPostParams['sel_DispNum3']);
            $this->Cookie->write('seikyu.ashw018.search.sel_DispNum4', $this->arrPostParams['sel_DispNum4']);
            $this->Cookie->write('ashw018_sel_DispNum1', 'hogehoge');

            //View用変数を渡す
            $this->set('arrPostParams', $this->arrPostParams);
            $this->set('arrDataParams', $this->arrDataParams);
            $this->set('arrSuccessList', $arrSuccessList);
            $this->set('arrErrorList', $this->arrErrorList);

            //表示
            $this->render($this->arrPostParams['str_formtype']);
        }
        else
        {
            //請求書一覧からのPOSTリクエストが前提なのでリクエストが無ければ請求書一覧に戻す
            return $this->redirect($this->arrReternProgramId);
        }
    }

    /**
     * 請求詳細表示　請求書詳細(おもて)
     *
     * @return bool false/成功、true/失敗
     */
    public function omote(): bool
    {
        //オペレーションログ　規定
        $this->logger->operation('ASHW018：請求書詳細(おもて)');

        //タイトル設定
        $this->set('strTitleName', "請求書詳細(おもて)");

        //ページング初期情報
        $objPagingData = new PagingItem(); //ページング情報
        $objPagingData->limitList = $this->arrPageLimitList; //１ページ表示件数リスト
        $objPagingData->limit = $this->arrPageLimitList[$this->arrPostParams['sel_DispNum1']]; //1ページ表示件数
        $objPagingData->page = (int)$this->arrPostParams['str_NowPage1']; //現在ページ

        //デフォルトメッセージ取得
        $objParameterDao = new ParameterDao($this);
        $arrDefaultSyoninMsg = $objParameterDao->getParameterData('hakko_default_msg',"1");
        $strDefaultSyoninMsg = (empty($arrDefaultSyoninMsg[0]['ﾊﾟﾗﾒｰﾀ3'])? '': $arrDefaultSyoninMsg[0]['ﾊﾟﾗﾒｰﾀ3']);
        $arrDefaultKoukaiMsg = $objParameterDao->getParameterData('hakko_default_msg',"1");
        $strDefaultKoukaiMsg = (empty($arrDefaultSyoninMsg[0]['ﾊﾟﾗﾒｰﾀ4'])? '': $arrDefaultSyoninMsg[0]['ﾊﾟﾗﾒｰﾀ4']);

        //リクエストバリデーション

        //DAO
        $objAshw18Dao = new Ashw018Dao($this);

        //請求書おもてリスト取得
        $objPagingData = $objAshw18Dao->selectSeikyuKagamiList($this->arrPostParams, $objPagingData);

        //ページを再設定（変わってるかもなので）
        $this->arrPostParams['str_NowPage1'] = $objPagingData->page;

        //請求書おもて取得
        $arrOmoteData = $objAshw18Dao->selectSeikyuKagami($this->arrPostParams);
        if(count($arrOmoteData))
        {
            //あれば最初の1行を抜き出し
            $arrOmoteData = $arrOmoteData[0];
            //改訂番号をセット
            $this->arrPostParams['hid_kaitei_no'] = $arrOmoteData['改訂番号'];
        }
        else
        {
            //無ければエラー
            return true;
        }
        $this->set(compact('arrOmoteData'));

        //承認ﾌﾛｰ利用あり
        if($arrOmoteData['承認ﾌﾛｰ利用有無'] == 1)
        {
            //ログオンユーザ承認チェック
            $shouninUserChk = $objAshw18Dao->chkShouninUser($this->arrPostParams);

            //承認ルート一覧取得
            $arrShoninRoot = $objAshw18Dao->selectShoninRoot($this->arrPostParams['hid_seikyusyo_no']);

            //担当者変更リスト
            $arrTantoshaList = $objAshw18Dao->selectTantoshaList($this->arrPostParams['hid_seikyusyo_no']);

            //ビューにセット
            $this->set(compact('shouninUserChk', 'arrShoninRoot', 'arrTantoshaList'));
        }

        /*
         * 添付ファイル
         * 既存添付ファイルを添付ファイルダイアログに追加する
         * HTMLの追加と、ファイル数分ダイアログを拡張する処理をashw018.js「//添付ファイルダイアログサイズ調整」で実行
         */
        $arrTenpuFileList = ['添付資料１名称','添付資料２名称','添付資料３名称','添付資料４名称','添付資料５名称'];
        $intFileCounter = 0;
        $strFileInfo = "";
        foreach($arrTenpuFileList as $strTenpuFile)
        {
            if(!empty($arrOmoteData[$strTenpuFile]))
            {
            $intFileCounter++;
            $strFileInfo .= '
            <div name="filedata" class="filedata data_no' . $intFileCounter . '">
                <input type="hidden" name="obj_tempfile[]" value="' . $intFileCounter . '">
                <input type="hidden" name="txt_tempfile_name[]" value="' . $arrOmoteData[$strTenpuFile] . '">
                <a href="javascript:del_filedata(' . $intFileCounter . ');" class="btn modal_btn_del no_loading" innerhtml="削除">削除</a>
                <span class="filedata_name">' . $arrOmoteData[$strTenpuFile] . '</span>
            </div>';
            }
        }
        $strFileInfo =
            '<input type="hidden" name="file_data_no" id="file_data_no" value="' . $intFileCounter . '">' //ファイル数
           .'<temp_object_list>' . $strFileInfo . '</temp_object_list>' //ファイル情報
        ;
        $this->set(compact('intFileCounter', 'strFileInfo'));

        //ページング処理 ＊AspitSeikyuHelper->viewPageIndex()で参照変数が固定なのでここでセット
        $arrSearchParams['sel_DispNum'] = (int)$this->arrPostParams['sel_DispNum1'];
        $this->set(compact('arrSearchParams','strDefaultSyoninMsg','strDefaultKoukaiMsg'));
        $this->setPagingData($objPagingData, '行');

        //時分選択リスト
        $this->set('arrHourList', $this->arrHourList);
        $this->set('arrMinitsList', $this->arrMinitsList);

        return false;
    }

    /**
     * 請求詳細表示　請求書詳細(店舗・部門明細)
     *
     * @return bool false/成功、true/失敗
     */
    public function tenpo(): bool
    {
        //オペレーションログ　規定
        $this->logger->operation('ASHW018：請求書詳細(店舗・部門明細)');

        //タイトル設定
        $this->set('strTitleName', "請求書詳細(店舗・部門明細)");

        //ページング初期情報
        $objPagingData = new PagingItem(); //ページング情報
        $objPagingData->limitList = $this->arrPageLimitList; //１ページ表示件数リスト
        $objPagingData->limit = $this->arrPageLimitList[$this->arrPostParams['sel_DispNum2']]; //1ページ表示件数
        $objPagingData->page = (int)$this->arrPostParams['str_NowPage2']; //現在ページ

        //リクエストバリデーション

        //DAO
        $objAshw18Dao = new Ashw018Dao($this);

        //請求書詳細（店舗・部門明細）リスト取得
        $objPagingData = $objAshw18Dao->selectSeikyuTenpoList($this->arrPostParams, $objPagingData);

        //ページを再設定（変わってるかもなので）
        $this->arrPostParams['str_NowPage2'] = $objPagingData->page;

        //請求書詳細（店舗・部門明細）取得
        //$arrTenpoData = $objAshw18Dao->selectSeikyuTenpo($this->arrPostParams);
        $arrTenpoData = $objAshw18Dao->selectSeikyuKagami($this->arrPostParams);
        if(count($arrTenpoData))
        {
            //あれば最初の1行を抜き出し
            $arrTenpoData = $arrTenpoData[0];
        }
        else
        {
            //無ければエラー
            return true;
        }
        $this->set(compact('arrTenpoData'));

        //ページング処理 ＊AspitSeikyuHelper->viewPageIndex()で参照変数が固定なのでここでセット
        $arrSearchParams['sel_DispNum'] = (int)$this->arrPostParams['sel_DispNum2'];
        $this->set(compact('arrSearchParams'));
        $this->setPagingData($objPagingData, '行');

        return false;
    }

    /**
     * 請求詳細表示　請求書詳細(商品明細)
     *
     * @return bool false/成功、true/失敗
     */
    public function shohin(): bool
    {
        //オペレーションログ　規定
        $this->logger->operation('ASHW018：請求書詳細(商品明細)');

        //タイトル設定
        $this->set('strTitleName', "請求書詳細(商品明細)");

        //ページング初期情報
        $objPagingData = new PagingItem(); //ページング情報
        $objPagingData->limitList = $this->arrPageLimitList; //１ページ表示件数リスト
        $objPagingData->limit = $this->arrPageLimitList[$this->arrPostParams['sel_DispNum3']]; //1ページ表示件数
        $objPagingData->page = (int)$this->arrPostParams['str_NowPage3']; //現在ページ

        //リクエストバリデーション

        //DAO
        $objAshw18Dao = new Ashw018Dao($this);

        //請求書詳細（商品明細）リスト取得
        $objPagingData = $objAshw18Dao->selectSeikyuShohinList($this->arrPostParams, $objPagingData);

        //ページを再設定（変わってるかもなので）
        $this->arrPostParams['str_NowPage3'] = $objPagingData->page;

        //請求書詳細（商品明細）取得
        //$arrShohinData = $objAshw18Dao->selectSeikyuShohin($this->arrPostParams);
        $arrShohinData = $objAshw18Dao->selectSeikyuKagami($this->arrPostParams);
        if(count($arrShohinData))
        {
            //あれば最初の1行を抜き出し
            $arrShohinData = $arrShohinData[0];
        }
        else
        {
            //無ければエラー
            return true;
        }
        $this->set(compact('arrShohinData'));

        //ページング処理 ＊AspitSeikyuHelper->viewPageIndex()で参照変数が固定なのでここでセット
        $arrSearchParams['sel_DispNum'] = (int)$this->arrPostParams['sel_DispNum3'];
        $this->set(compact('arrSearchParams'));
        $this->setPagingData($objPagingData, '行');

        return false;
    }

    /**
     * 請求詳細表示　請求書詳細(改訂履歴)
     *
     * @return bool false/成功、true/失敗
     */
    public function rireki(): bool
    {
        //オペレーションログ　規定
        $this->logger->operation('ASHW018：請求書詳細(改訂履歴)');

        //タイトル設定
        $this->set('strTitleName', "請求書詳細(改訂履歴)");

        //ページング初期情報
        $objPagingData = new PagingItem(); //ページング情報
        $objPagingData->limitList = $this->arrPageLimitList; //１ページ表示件数リスト
        $objPagingData->limit = $this->arrPageLimitList[$this->arrPostParams['sel_DispNum4']]; //1ページ表示件数
        $objPagingData->page = (int)$this->arrPostParams['str_NowPage4']; //現在ページ

        //リクエストバリデーション

        //DAO
        $objAshw18Dao = new Ashw018Dao($this);

        //請求書詳細（商品明細）リスト取得
        $objPagingData = $objAshw18Dao->selectSeikyuRirekiList($this->arrPostParams, $objPagingData);

        //ページを再設定（変わってるかもなので）
        $this->arrPostParams['str_NowPage4'] = $objPagingData->page;

        //請求書詳細（商品明細）取得
        // $arrRirekiData = $objAshw18Dao->selectSeikyuRireki($this->arrPostParams);
        $arrRirekiData = $objAshw18Dao->selectSeikyuKagami($this->arrPostParams);
        if(count($arrRirekiData))
        {
            //あれば最初の1行を抜き出し
            $arrRirekiData = $arrRirekiData[0];
        }
        else
        {
            //無ければエラー
            return true;
        }
        $this->set(compact('arrRirekiData'));

        //ページング処理 ＊AspitSeikyuHelper->viewPageIndex()で参照変数が固定なのでここでセット
        $arrSearchParams['sel_DispNum'] = (int)$this->arrPostParams['sel_DispNum4'];
        $this->set(compact('arrSearchParams'));
        $this->setPagingData($objPagingData, '行');

        return false;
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
        if(in_array('obj_tempfile_size', $arrPostParams)){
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
                $intCnt++;

            }
        }
        //エラーメッセージセット
        $this->arrErrorList = $arrErrorList;

        return $bolReturn;
    }


    /**
     * 資料添付ボタン押下時処理
     *
     * @param array $arrPostParams ポストデータ配列
     * @return bool true/エラーあり、false/登録成功
     */
    private function uploadTenpuShiryo(array $arrPostParams): bool
    {
        // $arrPostParams['hid_seikyusyo_no'] ：請求書番号
        // $arrPostParams['hid_kaitei_no']    ：改訂番号
        // $arrPostParams['obj_tempfile']     ：ファイルデータ 既存：枠番号、新規：object
        // $arrPostParams['txt_tempfile_name']：ファイル名.拡張子
        // 既存ファイルがなければ除去
        // 新規添付ファイルは追加登録する

        $bolError = false;
        $objAshw018Dao = new Ashw018Dao($this);

        //既存添付ファイルUUID取得
        $arrUUIDList = $objAshw018Dao->setUUIDList($arrPostParams);
        //アップロードファイル数
        $intPostFileCnt = empty($arrPostParams['obj_tempfile'])? 0: Count($arrPostParams['obj_tempfile']);

        $arrNewFileList  = []; //登録UUIDリスト
        $arrTempFile     = []; //アップロードファイルリスト
        $arrTempFileName = []; //アップロードファイル名リスト

        if($intPostFileCnt)
        {
            foreach($arrPostParams['obj_tempfile'] as $intKey => $obj_tempfile)
            {
                //1-6は枠番号
                if($obj_tempfile > 0 && $obj_tempfile < 6)
                {
                    //既存ファイルなら添付ファイルリストに既存UUIDを追加
                    if(!empty($arrUUIDList[$obj_tempfile - 1])) $arrNewFileList[] = $arrUUIDList[$obj_tempfile - 1];
                }
                else
                {
                    //新規ファイルならアップロードファイルリストに追加
                    // base64デコード
                    $arrBase64 = explode(',', $obj_tempfile);
                    $objFileData = '0x'.bin2hex(base64_decode($arrBase64[1]));
                    $arrTempFile[] = $objFileData;
                    $arrTempFileName[] = $arrPostParams['txt_tempfile_name'][$intKey];
                }
            }
        }

        //新規ファイルを登録
        foreach($arrTempFile as $intKey => $strTempfile)
        {
            $strUUID = $objAshw018Dao->insertTenpuFile($arrTempFileName[$intKey], $strTempfile);
            //空ならエラーで処理終了
            if(empty($strUUID)) return true;
            $arrNewFileList[] = $strUUID;
        }

        //UUIDリストを5つに整形
        $intCnt = 5 - count($arrNewFileList);
        for($i = 0; $i < $intCnt; $i++)
        {
            $arrNewFileList[] = "";
        }

        //UUIDリストを登録
        $intRet = $objAshw018Dao->updateTenpuFile($arrNewFileList, $arrPostParams['hid_seikyusyo_no'], (int)$arrPostParams['hid_kaitei_no']);
        //エラー
        if(!$intRet) return true;

        //エラーなし
        return false;

    }

    /**
     * 帳票出力要求処理。
     *
     * URL:/ASPIT_BASE/food/seikyu/ashw018/preview で呼ばれる。
     */
    public function preview()
    {
        $this->logger->operation('帳票出力要求処理');
        $this->autoRender = false;

        $requestData = $this->request->getData();

        // 変数初期化処理
        $objAshw018Dao = new Ashw018Dao($this);

        // PDFイメージ取得
        $objPdf = $objAshw018Dao->getPdfFileData($requestData);
        $strReturn = "";
        if( empty($objPdf) ){   // PDFイメージが存在しなかった場合は作成
            // 請求書情報取得
            $arrSeikyuInfo = $objAshw018Dao->selectSeikyuInfo($requestData);

            if( count($arrSeikyuInfo) === 0)
            {
                $strRet = "error";
            }
            else
            {
                // 印刷データ作成
                $objAshw018Dao->executePSeikyuPrintTranCreate($requestData);

                // イメージデータ取得
                $arrImageData = $objAshw018Dao->getImageFileData($requestData);

                // ロゴイメージファイル出力
                if(!empty($arrImageData['ﾛｺﾞﾌｧｲﾙﾊﾟｽ'])){
                    file_put_contents( $arrImageData['ﾛｺﾞﾌｧｲﾙﾊﾟｽ'] , $arrImageData['ﾛｺﾞｲﾒｰｼﾞ'] );
                }

                // 印鑑イメージファイル出力
                if(!empty($arrImageData['印鑑ﾌｧｲﾙﾊﾟｽ'])){
                    file_put_contents( $arrImageData['印鑑ﾌｧｲﾙﾊﾟｽ'] , $arrImageData['印鑑ｲﾒｰｼﾞ'] );
                }

                // SVFレイアウトファイルパラメータ取得
                $objParamDao = new ParameterDao($this);
                $arrSvfLayoutData = $objParamDao->getParameterData('seikyu_svf', null, $arrSeikyuInfo["消費税計算単位"]);

                // ﾊﾟﾗﾒｰﾀ2の昇順にソート
                $arrParam2 = array();
                foreach( $arrSvfLayoutData as $key => $row ){
                    $arrParam2[$key] = $row['ﾊﾟﾗﾒｰﾀ2'];
                }
                array_multisort($arrParam2, SORT_ASC, $arrSvfLayoutData);

                $arrLayoutList = array();
                for( $i=0; $i<count($arrSvfLayoutData); $i++ ){
                    $arrLayoutList[$i]['layout'] = $arrSvfLayoutData[$i]['ﾊﾟﾗﾒｰﾀ4'];
                    $arrLayoutList[$i]['sql'] = $objAshw018Dao->getSvfPdfSql( $requestData, $arrSvfLayoutData[$i]['ﾊﾟﾗﾒｰﾀ3'] );
                }

                // 帳票出力要求の送信→処理IDの取得
                $result = $this->requestPdfMulti(ConnectionNo::SEIKYU, $arrLayoutList, '0', '0', '0');

                // 結果返却
                $strRet = "1";
                $strRet .= ",".$result['batchId']."";
                $strRet .= ",".$result['fileName']."";
            }
        } else {

            if( $objPdf['作成ｽﾃｰﾀｽ'] === OnOff::OFF ){
                $strReturn = PdfPreview::COMING_SOON;
                $objAshw018Dao->updateSeikyuImage($requestData);
            } else {

                // PDFファイル生成
                $strFolderPath = AspitPath::getPathOfPdf();
                $strFileName = date('Ymd_His').'_'.$this->getAspitSession()->logonUserId().'_.pdf';
                // PDFファイルパス
                file_put_contents( $strFolderPath . DS .$strFileName , $objPdf['PDFﾌｧｲﾙ'] );
                $strReturn = PdfPreview::RETURN_PATH.$strFileName;
            }
            $strRet = "2";
            $strRet .= ",".$strReturn."";
        }

        echo $strRet;
    }

    /**
     * 帳票待ち合わせ処理。
     *
     * URL:/ASPIT_BASE/food/seikyu/ashw018/waitpdf で呼ばれる。
     */
    public function waitpdf()
    {
        $this->logger->operation('帳票待ち合わせ処理');
        //$this->logger->debug('Ashw018Controller->waitPdf：帳票待ち合わせ処理：' . var_export($this->request->getData(), TRUE));

        $this->autoRender = false;
        //終了判定処理
        $requestData = $this->request->getData();
        //$result = $this->selectBatchStatusAndCheckPdf($requestData['batchId'], $requestData['fileName']);

        //結果返却
        //$this->set($result);
        echo "success";
    }

    /**
     * バリデーションチェック
     *
     * @return bool false/成功、true/失敗
     */
    public function chkValidation(array $arrPostParams): bool
    {
        //一時保存用の配列
        $arrDataParams = $this->arrDataParams;
        //エラー
        $bolErrorFlg = false;
        $arrErrorList = $this->arrErrorList;

        // 金額が１１桁以上だとエラー
        if(isset($arrPostParams['hid_goseikyu_kingaku']) && strlen($arrPostParams['hid_goseikyu_kingaku']) > self::KINGAKU_MAX_LENGTH){
            $arrErrorList['area'][] = "ご請求金額（税込）は" . self::KINGAKU_MAX_LENGTH . "桁を超えている為、保存できません。";
            $bolErrorFlg = true;
        }
        if(isset($arrPostParams['hid_zenkai_goseikyu']) && strlen($arrPostParams['hid_zenkai_goseikyu']) > self::KINGAKU_MAX_LENGTH){
            $arrErrorList['fields']['insert']['hid_zenkai_goseikyu'][] = "金額は" . self::KINGAKU_MAX_LENGTH ."桁以内で入力してください";
            $bolErrorFlg = true;
        }
        if(isset($arrPostParams['hid_zenkai_gonyukin']) && strlen($arrPostParams['hid_zenkai_gonyukin']) > self::KINGAKU_MAX_LENGTH){
            $arrErrorList['fields']['insert']['hid_zenkai_gonyukin'][] = "金額は" . self::KINGAKU_MAX_LENGTH ."桁以内で入力してください";
            $bolErrorFlg = true;
        }
        if(isset($arrPostParams['hid_tyosei_kingaku']) && strlen($arrPostParams['hid_tyosei_kingaku']) > self::KINGAKU_MAX_LENGTH){
            $arrErrorList['fields']['insert']['hid_tyosei_kingaku'][] = "金額は" . self::KINGAKU_MAX_LENGTH ."桁以内で入力してください";
            $bolErrorFlg = true;
        }
        if(isset($arrPostParams['hid_kurikoshi_kingaku']) && strlen($arrPostParams['hid_kurikoshi_kingaku']) > self::KINGAKU_MAX_LENGTH){
            $arrErrorList['fields']['insert']['hid_kurikoshi_kingaku'][] = "金額は" . self::KINGAKU_MAX_LENGTH ."桁以内で入力してください";
            $bolErrorFlg = true;
        }
        if(isset($arrPostParams['hid_sonota1']) && strlen($arrPostParams['hid_sonota1']) > self::KINGAKU_MAX_LENGTH){
            $arrErrorList['fields']['insert']['hid_sonota1'][] = "金額は" . self::KINGAKU_MAX_LENGTH ."桁以内で入力してください";
            $bolErrorFlg = true;
        }
        if(isset($arrPostParams['hid_sonota2']) && strlen($arrPostParams['hid_sonota2']) > self::KINGAKU_MAX_LENGTH){
            $arrErrorList['fields']['insert']['hid_sonota2'][] = "金額は" . self::KINGAKU_MAX_LENGTH ."桁以内で入力してください";
            $bolErrorFlg = true;
        }
        if(isset($arrPostParams['hid_sonota3']) && strlen($arrPostParams['hid_sonota3']) > self::KINGAKU_MAX_LENGTH){
            $arrErrorList['fields']['insert']['hid_sonota3'][] = "金額は" . self::KINGAKU_MAX_LENGTH ."桁以内で入力してください";
            $bolErrorFlg = true;
        }
        if(isset($arrPostParams['hid_sonota4']) && strlen($arrPostParams['hid_sonota4']) > self::KINGAKU_MAX_LENGTH){
            $arrErrorList['fields']['insert']['hid_sonota4'][] = "金額は" . self::KINGAKU_MAX_LENGTH ."桁以内で入力してください";
            $bolErrorFlg = true;
        }
        if(isset($arrPostParams['hid_sonota5']) && strlen($arrPostParams['hid_sonota5']) > self::KINGAKU_MAX_LENGTH){
            $arrErrorList['fields']['insert']['hid_sonota5'][] = "金額は" . self::KINGAKU_MAX_LENGTH ."桁以内で入力してください";
            $bolErrorFlg = true;
        }
        if(isset($arrPostParams['hid_sonota6']) && strlen($arrPostParams['hid_sonota6']) > self::KINGAKU_MAX_LENGTH){
            $arrErrorList['fields']['insert']['hid_sonota6'][] = "金額は" . self::KINGAKU_MAX_LENGTH . "桁以内で入力してください";
            $bolErrorFlg = true;
        }

        //備考が500文字以上ならエラー
        $strBiko = trim($arrPostParams['hid_biko']);
        if(mb_strlen($strBiko) > self::BIKO_MAX_LENGTH)
        {
            $arrErrorList['fields']['insert']['hid_biko'][] = self::BIKO_MAX_LENGTH . "文字以内で入力してください";
            $bolErrorFlg = true;
        }

        $arrDataParams['ご請求金額（税込）'] = $arrPostParams['hid_goseikyu_kingaku'];
        $arrDataParams['前回ご請求金額'] = $arrPostParams['hid_zenkai_goseikyu'];
        $arrDataParams['前回ご入金額'] = $arrPostParams['hid_zenkai_gonyukin'];
        $arrDataParams['調整金額'] = $arrPostParams['hid_tyosei_kingaku'];
        $arrDataParams['差引繰越金額'] = $arrPostParams['hid_kurikoshi_kingaku'];
        $arrDataParams['その他金額１'] = $arrPostParams['hid_sonota1'];
        $arrDataParams['その他金額２'] = $arrPostParams['hid_sonota2'];
        $arrDataParams['その他金額３'] = $arrPostParams['hid_sonota3'];
        $arrDataParams['その他金額４'] = $arrPostParams['hid_sonota4'];
        $arrDataParams['その他金額５'] = $arrPostParams['hid_sonota5'];
        $arrDataParams['その他金額６'] = $arrPostParams['hid_sonota6'];
        $arrDataParams['備考'] = $arrPostParams['hid_biko'];

        //エラーならtrueを返す
        if($bolErrorFlg)
        {
            $this->arrErrorList = $arrErrorList;
            $this->arrDataParams = $arrDataParams;
            return true;
        }
        return false;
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

    /**
     * 指定ファイルのダウンロード。
     *
     * @param array $arrPostParams T_請求データキー情報
     * @return string ダウンロードパス
     */
    public function getTenpuFilePath(array $arrPostParams): string
    {
        // $this->logger->operation('指定ファイルのダウンロード');
        $objAshw018Dao = new Ashw018Dao($this);
        $strFolderPath = AspitPath::getPathOfFileServerPdf().DS;

        //ファイルデータ取得
        $arrFileDataRows = $objAshw018Dao->selectFileData($arrPostParams['hid_tenpu_download_uuid']);
        if(empty($arrFileDataRows)) return "";

        //ファイルサーバ（localはtemprdf）にファイルを保存
        file_put_contents($strFolderPath . $arrFileDataRows['ﾌｧｲﾙ名称'], $arrFileDataRows['添付ﾌｧｲﾙ']);
        $strFileName = $strFolderPath . $arrFileDataRows['ﾌｧｲﾙ名称'];

        //ファイルパスを返す
        return $strFileName;
    }

}