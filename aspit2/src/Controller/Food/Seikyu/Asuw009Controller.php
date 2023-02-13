<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Seikyu;

//インポート
use App\Controller\Food\BaseAspitSeikyuController;
use App\Controller\Food\Seikyu\Dao\Asuw009Dao;
use App\Common\Item\PagingItem;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\Food\Seikyu\PdfPreview;
use App\Common\Enum\Food\Seikyu\OnOff;
use App\Common\Enum\Food\Seikyu\UketoriStatus;
use App\Common\Exception\AspitException;
use App\Common\Dao\Food\Seikyu\ParameterDao;
use App\Common\Utility\AspitPath;
use App\Common\Exception\UnauthorizedAccessException;
use App\Common\Utility\Food\Seikyu\DownloadTrait;
use App\Common\Utility\Food\Seikyu\ParamsHandoverTrait;

/**
 * 受取　請求詳細
 *
 * @category Controller
 * @version  Rev 0.0.1   作成 by 村上瑞那
 */
class Asuw009Controller extends BaseAspitSeikyuController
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
    /** コメントの最大文字数 */
    const COMMENT_MAX_LENGTH = 50;

    //上位画面
    private $arrReternProgramId = ['controller' => 'asuw008'];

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
        'hid_kaiso1_cd'    => '', //階層1CD
        'hid_riyosya_kbn'  => '', //利用者区分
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

    /**
     * 請求詳細表示
     */
    public function index()
    {
        //オペレーションログ　規定
        $this->logger->operation('ASUW009/omote画面初期表示');

        //規定
        parent::initializeForIndexPage(10002, 0);

        $objDao = new Asuw009Dao($this);

        //エラーリスト：クラスで定義した変数をセット
        $arrErrorList = $this->arrErrorList;

        //クッキーに一覧表示行数があればセット
        if($this->Cookie->check('seikyu.asuw009.search.sel_DispNum1')) $this->arrPostParams['sel_DispNum1'] = (int)$this->Cookie->read('seikyu.asuw009.search.sel_DispNum1');
        if($this->Cookie->check('seikyu.asuw009.search.sel_DispNum2')) $this->arrPostParams['sel_DispNum2'] = (int)$this->Cookie->read('seikyu.asuw009.search.sel_DispNum2');
        if($this->Cookie->check('seikyu.asuw009.search.sel_DispNum3')) $this->arrPostParams['sel_DispNum3'] = (int)$this->Cookie->read('seikyu.asuw009.search.sel_DispNum3');
        if($this->Cookie->check('seikyu.asuw009.search.sel_DispNum4')) $this->arrPostParams['sel_DispNum4'] = (int)$this->Cookie->read('seikyu.asuw009.search.sel_DispNum4');

        //ページング初期情報
        $objPagingData = new PagingItem(); //ページング情報
        $objPagingData->limitList = $this->arrPageLimitList; //１ページ表示件数リスト
        $objPagingData->limit = $this->arrPageLimitList[$this->arrPostParams['sel_DispNum1']]; //1ページ表示件数
        $objPagingData->page = (int)$this->arrPostParams['str_NowPage1']; //現在ページ

        //デフォルトメッセージ取得
        $objParameterDao = new ParameterDao($this);
        $arrDefaultSyoninMsg = $objParameterDao->getParameterData('uketori_default_msg',"1");
        $strDefaultSyoninMsg = (empty($arrDefaultSyoninMsg[0]['ﾊﾟﾗﾒｰﾀ3'])? '': $arrDefaultSyoninMsg[0]['ﾊﾟﾗﾒｰﾀ3']);

        //ページング処理 ＊AspitSeikyuHelper->viewPageIndex()で参照変数が固定なのでここでセット
        $arrSearchParams['sel_DispNum'] = (int)$this->arrPostParams['sel_DispNum2'];
        $this->set(compact('arrSearchParams'));
        $this->setPagingData($objPagingData, '行');

        //引継ぎ検索条件リスト
        $arrHandoverListSearchParams = $this->arrHandoverListSearchParams;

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

            //既読処理（「受取ｽﾃｰﾀｽ=1」で承認担当者の時 ）
            $objDao->kidoku($arrPostParams);

            //承認・差戻
            if(!empty($arrPostParams['hid_shoninmodoshi']))
            {
                if(isset($arrPostParams['txt_shonin_comment']) && strlen($arrPostParams['txt_shonin_comment']) > self::COMMENT_MAX_LENGTH)
                {
                    $arrErrorList['area'][] = "コメントの文字数が多すぎます。";
                    $this->arrPostParams['txt_shonin_comment'] = $arrPostParams['txt_shonin_comment'];
                }
                else
                {
                    switch($arrPostParams['hid_shoninmodoshi'])
                    {
                        case 1: //承認処理
                            //トランザクション処理
                            $bolRetFlg = true;
                            try {
                                $this->transaction(function () use ($objDao, $arrPostParams, &$bolRetFlg) {
                                    $bolRetFlg = $objDao->shounin($arrPostParams);
                                }, $objDao->getConnectionNo());
                            } catch (AspitException $e) {
                                $bolRetFlg = true;
                            }

                            if($bolRetFlg)
                            {
                                $arrErrorList['area'][] = "承認に失敗しました。";
                            }
                            break;
                        case 2: //差戻処理
                            // 公開請求情報を取得
                            $arrKoukaiSeikyuData = $objDao->getKoukaiSeikyu($arrPostParams);

                            //トランザクション処理
                            $bolRetFlg = true;
                            try {
                                $this->transaction(function () use ($objDao, $arrPostParams, $arrKoukaiSeikyuData, &$bolRetFlg) {
                                    if (
                                        (int) $arrKoukaiSeikyuData[0]['受取先承認ﾌﾛｰ利用有無'] === OnOff::OFF &&
                                        in_array(
                                            $arrKoukaiSeikyuData[0]['受取ｽﾃｰﾀｽ'],
                                            [
                                                UketoriStatus::UNTREATED,
                                                UketoriStatus::RELEASE_UNREAD,
                                                UketoriStatus::RELEASE_READ
                                            ]
                                        )
                                    ) {
                                        // 承認フロー使用しない場合
                                        $bolRetFlg = $objDao->toHakkoSashimodoshi($arrPostParams, $arrKoukaiSeikyuData);
                                    } elseif (
                                        (int) $arrKoukaiSeikyuData[0]['受取先承認ﾌﾛｰ利用有無'] === OnOff::ON
                                    ) {
                                        // 承認フロー使用する場合
                                        //承認ﾕｰｻﾞでなければエラー
                                        if(
                                            count($arrKoukaiSeikyuData) === 0 ||
                                            !$objDao->chkShouninUser([
                                                'user_type' => $arrKoukaiSeikyuData[0]['利用者区分'],
                                                'com_code' => $arrKoukaiSeikyuData[0]['階層1CD'],
                                                'hid_seikyusyo_no' => $arrKoukaiSeikyuData[0]['請求書番号'],
                                            ])
                                        ) {
                                            $bolRetFlg = true;
                                        }else{
                                            // 何番目の承認者か取得
                                            //次のユーザチェック
                                            $arrNextShouninUser = $objDao->nextShouninUser([
                                                'user_type' => $arrKoukaiSeikyuData[0]['利用者区分'],
                                                'com_code' => $arrKoukaiSeikyuData[0]['階層1CD'],
                                                'seikyusyo_no' => $arrKoukaiSeikyuData[0]['請求書番号'],
                                            ]);
                                            //次のNoが0ならエラー
                                            if(empty($arrNextShouninUser[0])){
                                                $bolRetFlg = true;
                                            }else{
                                                //現在No
                                                $intNowNo = $arrNextShouninUser[0] - 1;
                                                if($intNowNo === 1){
                                                    // 初期承認者の場合
                                                    // 発行側への差戻
                                                    $bolRetFlg = $objDao->toHakkoSashimodoshi($arrPostParams, $arrKoukaiSeikyuData);
                                                } else {
                                                    // 初期承認者でない場合
                                                    // 受取側内での差戻
                                                    $bolRetFlg = $objDao->toUketoriSashimodoshi($arrPostParams, $arrKoukaiSeikyuData);
                                                }
                                            }
                                        }
                                    }
                                }, $objDao->getConnectionNo());
                            } catch (AspitException $e) {
                                $bolRetFlg = true;
                            }

                            if($bolRetFlg)
                            {
                                $arrErrorList['area'][] = "差戻に失敗しました。";
                            }
                            break;
                    }
                }
            }

            //添付ファイルアップロード
            if(!empty($arrPostParams['hid_fileUpload']))
            {
                if($arrPostParams['hid_fileUpload'] == 1)
                {
                    //アップロード処理
                    //post['obj_tempfile']：既存：枠番号、新規：object
                    //post['txt_tempfile_name']：ファイル名.拡張子
                    if($this->uploadTenpuShiryo($arrPostParams))
                    {
                        $arrErrorList['area'][] = "添付ファイルの登録に失敗しました。";
                    }
                    else
                    {
                        $arrSuccessList[] = "添付ファイルを登録（削除）しました。";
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
            if($this->chkAuthTyle("asuw009", "app")
                && !empty($arrPostParams['hid_tantosha_henko_no'])
                && !empty($arrPostParams['hid_tantosha_henko_id'])
            )
            {
                //担当者変更
                if($objDao->shouninTantouEntry($arrPostParams))
                {
                    $arrErrorList['area'][] = "担当者の設定に失敗しました。";
                }

            }

            //エラーリストを更新
            $this->arrErrorList = $arrErrorList;

            //各処理呼び出し
            $str_formtype = $this->arrPostParams['str_formtype'];
            if($this->$str_formtype())
            {
                //エラー
                throw new UnauthorizedAccessException('asuw008');
            }

            //一覧表示行数クッキー記録
            $this->Cookie->write('seikyu.asuw009.search.sel_DispNum1', $this->arrPostParams['sel_DispNum1']);
            $this->Cookie->write('seikyu.asuw009.search.sel_DispNum2', $this->arrPostParams['sel_DispNum2']);
            $this->Cookie->write('seikyu.asuw009.search.sel_DispNum3', $this->arrPostParams['sel_DispNum3']);
            $this->Cookie->write('seikyu.asuw009.search.sel_DispNum4', $this->arrPostParams['sel_DispNum4']);

            //View用変数を渡す
            $this->set('arrPostParams', $this->arrPostParams);
            $this->set('strDefaultSyoninMsg', $strDefaultSyoninMsg);

            //表示
            $this->render($str_formtype);
        }
        else
        {
            //請求書一覧からのPOSTリクエストが前提なのでリクエストが無ければエラー
            //return $this->redirect($this->arrReternProgramId);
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
        $this->logger->operation('ASUW009：請求書詳細(おもて)');

        //タイトル設定
        $this->set('strTitleName', "請求書詳細(おもて)");

        //ページング初期情報
        $objPagingData = new PagingItem(); //ページング情報
        $objPagingData->limitList = $this->arrPageLimitList; //１ページ表示件数リスト
        $objPagingData->limit = $this->arrPageLimitList[$this->arrPostParams['sel_DispNum1']]; //1ページ表示件数
        $objPagingData->page = (int)$this->arrPostParams['str_NowPage1']; //現在ページ

        //DAO
        $objDao = new Asuw009Dao($this);
        //請求書おもてリスト取得
        $objPagingData = $objDao->selectSeikyuKagamiList($this->arrPostParams, $objPagingData);

        //ページを再設定（変わってるかもなので）
        $this->arrPostParams['str_NowPage1'] = $objPagingData->page;

        //請求書おもて取得
        $arrOmoteData = $objDao->selectSeikyuKagami($this->arrPostParams);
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

        // 承認ﾌﾛｰ利用有無をint型に変換
        $arrOmoteData['承認ﾌﾛｰ利用有無'] = (int)$arrOmoteData['承認ﾌﾛｰ利用有無'];
        $this->set(compact('arrOmoteData'));

        //承認ﾌﾛｰ利用あり
        if($arrOmoteData['承認ﾌﾛｰ利用有無'] === OnOff::ON)
        {
            //ログオンユーザ承認チェック
            $shouninUserChk = $objDao->chkShouninUser([
                'user_type' => $arrOmoteData['発行側利用者区分'],
                'com_code' => $arrOmoteData['発行側　階層１CD'],
                'hid_seikyusyo_no' => $this->arrPostParams['hid_seikyusyo_no']
            ]);

            //承認ルート一覧取得
            $arrShoninRoot = $objDao->selectShoninRoot($this->arrPostParams);

            //担当者変更リスト
            $arrTantoshaList = $objDao->selectTantoshaList($this->arrPostParams['hid_seikyusyo_no']);

            //ビューにセット
            $this->set(compact('shouninUserChk', 'arrShoninRoot', 'arrTantoshaList'));

        }

        /*
         * 添付ファイル
         * 既存添付ファイルを添付ファイルダイアログに追加する
         * HTMLの追加と、ファイル数分ダイアログを拡張する処理をasuw009.js「//添付ファイルダイアログサイズ調整」で実行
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
                <a href="javascript:del_filedata(' . $intFileCounter . ');" class="btn no_loading modal_btn_del" innerhtml="削除">削除</a>
                <span class="filedata_name">' . $arrOmoteData[$strTenpuFile] . '</span>
            </div>';
            }
        }
        $this->set(compact('intFileCounter', 'strFileInfo'));

        //アップロードサイズ取得
        $objParamDao = new ParameterDao($this);
        $arrUploadSizeData = $objParamDao->getParameterData('upload_size', '1');
        $strUploadSizeData = $arrUploadSizeData[0]['ﾊﾟﾗﾒｰﾀ1'];
        $this->set(compact('strUploadSizeData'));

        //ページング処理 ＊AspitSeikyuHelper->viewPageIndex()で参照変数が固定なのでここでセット
        $arrSearchParams['sel_DispNum'] = (int)$this->arrPostParams['sel_DispNum1'];
        $this->set(compact('arrSearchParams'));
        $this->setPagingData($objPagingData, '行');

        return false;

    }

    /**
     * 請求詳細表示　請求書詳細(店舗・部門明細)
     *
     * @return bool false/正常、true/エラー
     */
    public function tenpo(): bool
    {
        //オペレーションログ　規定
        $this->logger->operation('ASUW009：請求書詳細(店舗・部門明細)');

        //タイトル設定
        $this->set('strTitleName', "請求書詳細(店舗・部門明細)");

        //ページング初期情報
        $objPagingData = new PagingItem(); //ページング情報
        $objPagingData->limitList = $this->arrPageLimitList; //１ページ表示件数リスト
        $objPagingData->limit = $this->arrPageLimitList[$this->arrPostParams['sel_DispNum2']]; //1ページ表示件数
        $objPagingData->page = (int)$this->arrPostParams['str_NowPage2']; //現在ページ

        //DAO
        $objDao = new Asuw009Dao($this);

        //請求書詳細（店舗・部門明細）リスト取得
        $objPagingData = $objDao->selectSeikyuTenpoList($this->arrPostParams, $objPagingData);
        //ページを再設定（変わってるかもなので）
        $this->arrPostParams['str_NowPage2'] = $objPagingData->page;

        //請求書詳細（店舗・部門明細）取得
        $arrTenpoData = $objDao->selectSeikyuKagami($this->arrPostParams);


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
        $this->logger->operation('ASUW009：請求書詳細(商品明細)');

        //タイトル設定
        $this->set('strTitleName', "請求書詳細(商品明細)");

        //ページング初期情報
        $objPagingData = new PagingItem(); //ページング情報
        $objPagingData->limitList = $this->arrPageLimitList; //１ページ表示件数リスト
        $objPagingData->limit = $this->arrPageLimitList[$this->arrPostParams['sel_DispNum3']]; //1ページ表示件数
        $objPagingData->page = (int)$this->arrPostParams['str_NowPage3']; //現在ページ

        //DAO
        $objDao = new Asuw009Dao($this);

        //請求書詳細（商品明細）リスト取得
        $objPagingData = $objDao->selectSeikyuShohinList($this->arrPostParams, $objPagingData);

        //ページを再設定（変わってるかもなので）
        $this->arrPostParams['str_NowPage3'] = $objPagingData->page;

        //請求書詳細（商品明細）取得
        $arrShohinData = $objDao->selectSeikyuKagami($this->arrPostParams);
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
        $this->logger->operation('ASUW009：請求書詳細(改訂履歴)');

        //タイトル設定
        $this->set('strTitleName', "請求書詳細(改訂履歴)");

        //ページング初期情報
        $objPagingData = new PagingItem(); //ページング情報
        $objPagingData->limitList = $this->arrPageLimitList; //１ページ表示件数リスト
        $objPagingData->limit = $this->arrPageLimitList[$this->arrPostParams['sel_DispNum4']]; //1ページ表示件数
        $objPagingData->page = (int)$this->arrPostParams['str_NowPage4']; //現在ページ

        //DAO
        $objDao = new Asuw009Dao($this);

        //請求書詳細（商品明細）リスト取得
        $objPagingData = $objDao->selectSeikyuRirekiList($this->arrPostParams, $objPagingData);

        //ページを再設定（変わってるかもなので）
        $this->arrPostParams['str_NowPage4'] = $objPagingData->page;

        //請求書詳細（商品明細）取得
        $arrRirekiData = $objDao->selectSeikyuKagami($this->arrPostParams);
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
        $objDao = new Asuw009Dao($this);

        //既存添付ファイルUUID取得
        $arrUUIDList = $objDao->setUUIDList($arrPostParams);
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
                    $arrNewFileList[] = $arrUUIDList[$obj_tempfile - 1];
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
            $strUUID = $objDao->insertTenpuFile($arrTempFileName[$intKey], $strTempfile);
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
        $intRet = $objDao->updateTenpuFile($arrNewFileList, $arrPostParams);
        //エラー
        if(!$intRet) return true;

        //エラーなし
        return false;

    }

    /**
     * 帳票出力要求処理。
     *
     * URL:/ASPIT_BASE/food/seikyu/asuw009/preview で呼ばれる。
     */
    public function preview()
    {
        $this->logger->operation('帳票出力要求処理');
        $this->autoRender = false;

        $requestData = $this->request->getData();

        // 変数初期化処理
        $objAsuw009Dao = new Asuw009Dao($this);
        $strReturn = "";

        // PDFイメージ取得
        $objPdf = $objAsuw009Dao->getPdfFileData($requestData);
        if( empty($objPdf) ){
            $strReturn = PdfPreview::NOT_FOUND;
        } else {
            if( $objPdf['作成ｽﾃｰﾀｽ'] === OnOff::OFF ){
                $strReturn = PdfPreview::COMING_SOON;
                //該当データのPDF作成の優先順位を上げる
                $objAsuw009Dao->updateSeikyuImage($requestData);
            } else {
                // PDFファイル生成
                $strFolderPath = AspitPath::getPathOfPdf();
                $strFileName = date('Ymd_His').'_'.$this->getAspitSession()->logonUserId().'_.pdf';
                // PDFファイルパス
                file_put_contents( $strFolderPath . DS .$strFileName , $objPdf['PDFﾌｧｲﾙ'] );
                $strReturn = PdfPreview::RETURN_PATH.$strFileName;
            }
        }

        echo $strReturn;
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
        $objAsuw009Dao = new Asuw009Dao($this);
        $strFolderPath = AspitPath::getPathOfFileServerPdf().DS;

        //ファイルデータ取得
        $arrFileDataRows =$objAsuw009Dao->selectFileData($arrPostParams['hid_tenpu_download_uuid']);

        //ファイルサーバ（localはtemprdf）にファイルを保存
        file_put_contents($strFolderPath . $arrFileDataRows['ﾌｧｲﾙ名称'], $arrFileDataRows['添付ﾌｧｲﾙ']);
        $strFileName = $strFolderPath . $arrFileDataRows['ﾌｧｲﾙ名称'];

        //ファイルパスを返す
        return $strFileName;
    }

}
