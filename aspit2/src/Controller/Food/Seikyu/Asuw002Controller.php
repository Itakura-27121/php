<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Seikyu;

//インポート
use Cake\Event\Event;
use App\Common\Enum\ConnectionNo;
use App\Controller\Food\BaseAspitSeikyuController;
use App\Controller\Food\Seikyu\Dao\Asuw002Dao;
use App\Common\Item\PagingItem;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitException;

/**
 * 請求書受取個別設定マスタ一覧
 *
 * @category Controller
 * @version  Rev 0.0.1   作成 by 野島
 */
class Asuw002Controller extends BaseAspitSeikyuController
{
    /** 画面Revision */
    const REVISION = '22.3.10';
    /** 表示件数初期値 */
    const PAGE_LIMIT_DEFAULT = 10;

    /** @var string FCMode */
    private $fcMode = NULL;
    /** @var string 閉店基点日 */
    private $baseDate = NULL;


    // エラー情報：他メソッドと連携用にクラスで定義
    private $arrErrorList = [
        // ＊TODO）エラーを表示場所で分ける
        // 'area' => [], //エラーエリアで出すエラー
        // 'fields' => [], //各項目（単項目）エラー '[フィールド名]' => ['エラーメッセージ'[, 'エラーメッセージ']...],
    ];

    private $arrRegistStatusParams = [
        0 => '未登録',
        1 => '登録済'
    ];

   // 検索項目：他メソッドと連携用にクラスで定義
   private $arrSearchParams = [
        'searched' => false,    // リクエストを処理したらtrue
        'blnFirstDisp' => true, // 初期表示の場合はtrue
        'sel_DispNum' => 1,     // ここはフォーム用にIDをセット　$objPagingData->limitに値をセット
        'sel_Hakkou' => '',
        'sel_regist_status' => ''
    ];

    // 請求書受取個別設定登録済の階層1CDリスト
    private $arrKobetsuKaisouCDList;

    /**
     * 請求受取一覧表示
     */
    public function index()
    {
        // オペレーションログ　規定
        $this->logger->operation('ASUW002画面初期表示');

        // 規定
        parent::initializeForIndexPage(10002, 0);

        // ページング初期情報
        $objPagingData = new PagingItem();

        $this->arrKobetsuKaisouCDList = array();

        // 検索項目取得
        $objDao = new Asuw002Dao($this);
        $arrKeiyakuList = $objDao->getKeiyakuList();

        // 受取個別設定マスタの情報取得
        $this->arrKobetsuKaisouCDList = $objDao->getSeikyusyoUketoriKobetsuList();

        //一覧表示行数クッキー読み出し 
        if ($this->Cookie->check('seikyu.asuw002.search.sel_DispNum'))
        {
            $this->arrSearchParams['sel_DispNum'] = $this->Cookie->read('seikyu.asuw002.search.sel_DispNum');
        }

        // エラーリスト：クラスで定義した変数をセット
        $arrErrorList = $this->arrErrorList;

        // リクエスト取得：リクエストが無い場合は初期設定としてデータを取得しない
        if( $this->request->is('post') ){
            $arrPostParams = $this->request->getData();
            //一覧表示行数が-1ならデフォルト
            if($arrPostParams['sel_DispNum'] === '-1')
            {
                $arrPostParams['sel_DispNum'] = $this->arrSearchParams['sel_DispNum'];
            }

            // $arrPostParams['strFormType']に応じて、フォームデータ処理メソッドに飛ばしてCrud処理を行う。
            $strFormType = (empty($arrPostParams['strFormType']) ? "": $arrPostParams['strFormType']);
            switch( $strFormType ){
                default:
                    $objPagingData = $this->search($arrPostParams, $objPagingData, $arrKeiyakuList);
                    break;
            }
            $arrSearchParams = $this->arrSearchParams;

        } else {
            $objPagingData = $this->firstDisp($objPagingData);
            $arrSearchParams = $this->arrSearchParams;
            $arrErrorList = $this->arrErrorList;

        }
        //一覧表示行数クッキー記録
        $this->Cookie->write('seikyu.asuw002.search.sel_DispNum', $arrSearchParams['sel_DispNum']);

        // 検索項目：クラスで定義した変数をセット
        $headerTitle = "請求書受取設定一覧";    // タイトル
        $headerLink = "up";                    // タイトルリンク top、またはup

        $blnSeikyusyoKbnNoExist = false;

        $arrRegistStatusList = $this->arrRegistStatusParams;
        $arrKobetsuKaisouCDList = $this->arrKobetsuKaisouCDList;

        if( !isset($arrSearchParams['sel_regist_status']) ){
            $arrSearchParams['sel_regist_status'] = 0;
        }

        $this->set(compact('blnSeikyusyoKbnNoExist', 'objPagingData', 'arrSearchParams', 'arrErrorList', 'arrRegistStatusList', 'arrKeiyakuList', 'arrKobetsuKaisouCDList'));
        $this->set(compact('headerTitle', 'headerLink'));
    }

    /**
     * 請求書詳細一覧　検索処理
     * 
     * @param array $arrPostParams フォームデータ配列
     * @param PagingItem $objPagingData ページ設定配列
     * @param array $arrKeiyakuList 契約リスト配列
     * @return PagingItem ページング情報
     */
    private function search(array $arrPostParams, PagingItem $objPagingData, array $arrKeiyakuList): PagingItem
    {
        // 検索項目取得
        $objDao = new Asuw002Dao($this);
        $arrKeiyakuList = $objDao->getKeiyakuList();

        // エラー
        $blnErrorFlg = false;
        $arrErrorList = $this->arrErrorList;

        // 検索設定取得
        $arrSearchParams = $this->arrSearchParams;

        // 現在ページ
        if( $arrPostParams['now_page'] ){
            $objPagingData->page = (int)$arrPostParams['now_page'];
        }
        // 表示件数
        if( $arrPostParams['sel_DispNum'] && !array_key_exists($arrPostParams['sel_DispNum'], $objPagingData->limitList) ){
            $arrErrorList['fields']['search']['sel_DispNum'][] = "内容が不正です。";
            $blnErrorFlg = true;
        } else {
            $objPagingData->limit = (int)$objPagingData->limitList[$arrPostParams['sel_DispNum']]; //値
            $arrSearchParams['sel_DispNum'] = (int)$arrPostParams['sel_DispNum']; //ID
        }

        // 発行先
        if( $arrPostParams['sel_Hakkou'] && !array_key_exists($arrPostParams['sel_Hakkou'], $arrKeiyakuList) ){
            $arrErrorList['fields']['search']['sel_Hakkou'][] = "内容が不正です。";
            $blnErrorFlg = true;
        } else {
            if( $arrPostParams['sel_Hakkou'] === '' ){
                $arrSearchParams['sel_Hakkou'] = $arrPostParams['sel_Hakkou'];
            } else {
                $arrSearchParams['sel_Hakkou'] = (int)$arrPostParams['sel_Hakkou'];
            }
        }

        // 個別設定登録状態
        if( $arrPostParams['sel_regist_status'] !== "" ){
            $arrSearchParams['sel_regist_status'] = (int)$arrPostParams['sel_regist_status'];
        }

        // エラーならtrueを返す
        if( $blnErrorFlg ){
            $this->arrErrorList = $arrErrorList;
            return $objPagingData;
        }

        $arrSearchKaisou1CD = array();
        $blnIsSearch = true;

        // 個別設定登録状態が選択されている
        if( $arrPostParams['sel_regist_status'] !== "" ){

            $arrKobetsuList = $this->arrKobetsuKaisouCDList;

            // 未登録
            if( $arrPostParams['sel_regist_status'] === '0' ){
                $arrBuffKeiyakuList = array();
                foreach( $arrKeiyakuList as $key => $val ){
                    $arrBuffKeiyakuList[] = $key;
                }

                // 請求書受取個別設定マスタが1件以上登録済の場合
                if( !empty($arrKobetsuList) ){
                    $arrBuffKobetsuList = array();
                    foreach( $arrKobetsuList as $key => $val ){
                        $arrBuffKobetsuList[] = $key;
                    }

                    // 契約マスタに存在し、かつ受取個別設定に登録済の企業を検索対象から除外
                    $arrSearchList = array_diff($arrBuffKeiyakuList, $arrBuffKobetsuList);

                    // 全て登録済だった場合は検索対象無し
                    if( empty($arrSearchList) ){
                        $blnIsSearch = false;

                    } else {    // 未登録のデータがある

                        $arrSearchKeyList = array();
                        foreach( $arrSearchList as $Key => $val ){
                            $arrSearchKeyList[$val] = $val;
                        }

                        // 発行側が選択されている
                        if( isset($arrSearchParams['sel_Hakkou']) && $arrSearchParams['sel_Hakkou'] !== '' ){
                            // 発行側の選択対象が含まれている場合は、発行側の選択対象のみを検索対象する
                            if( array_key_exists($arrSearchParams['sel_Hakkou'], $arrSearchKeyList) ){
                                $arrSearchKaisou1CD[] = $arrSearchParams['sel_Hakkou'];
                            } else {    // 発行側の選択対象が登録済の場合は、検索対象無し
                                $blnIsSearch = false;
                            }
                        } else {    // 発行側が未選択の場合
                            foreach( $arrSearchKeyList as $key => $val ){
                                $arrSearchKaisou1CD[] = $key;
                            }
                        }
                    }
                } else {    // 請求書受取個別設定マスタが未登録の場合

                    // 発行側が選択されている
                    if( isset($arrSearchParams['sel_Hakkou']) && $arrSearchParams['sel_Hakkou'] !== '' ){
                        $arrSearchKaisou1CD[] = $arrSearchParams['sel_Hakkou'];
                    }

                }

            } else {    // 登録済

                if( empty($arrKobetsuList) ){
                    $blnIsSearch = false;

                } else {
                    // 発行側が選択されている
                    if( isset($arrSearchParams['sel_Hakkou']) && $arrSearchParams['sel_Hakkou'] !== '' ){
                        // 発行側の選択対象が含まれている場合は、発行側の選択対象のみを検索対象する
                        if( array_key_exists($arrSearchParams['sel_Hakkou'], $arrKobetsuList) ){
                            $arrSearchKaisou1CD[] = $arrSearchParams['sel_Hakkou'];
                        } else {    // 発行側の選択対象が未登録の場合は、検索対象無し
                            $blnIsSearch = false;

                        }
                    } else {    // 発行側が未選択の場合
                        foreach( $arrKobetsuList as $key => $val ){
                            $arrSearchKaisou1CD[] = $key;
                        }
                    }
                }
            }

        } else {    // 個別設定登録状態が未選択
            // 発行側が選択されている場合は、検索対象とする
            if( isset($arrSearchParams['sel_Hakkou']) && $arrSearchParams['sel_Hakkou'] !== '' ){
                $arrSearchKaisou1CD[] = $arrSearchParams['sel_Hakkou'];
            }

        }

        // 表示データ取得　＊POSTリクエストの時のみ、リストデータを取得する。
        // データ取得時のView：検索枠をしまう。検索結果を表示する。
        // 送信後、ローディングのぐるぐるを表示。
        if( $blnIsSearch ){
            $objPagingData = $objDao->getSeikyusyoKihonList($objPagingData, $arrSearchKaisou1CD);
        }

        // 結果をセット
        $arrSearchParams['searched'] = true;

        // 初期表示フラグをセット
        $arrSearchParams['blnFirstDisp'] = false;

        // ページング処理
        $this->setPagingData($objPagingData);

        $this->arrSearchParams = $arrSearchParams;
        return $objPagingData;
    }

    /**
     * 請求書詳細一覧（初期表示）　検索処理
     * 
     * @param PagingItem $objPagingData ページング情報
     * @return PagingItem ページング情報
     */
    private function firstDisp(PagingItem $objPagingData): PagingItem
    {
        // オペレーションログ
        $this->logger->operation('ASHW002/insert 「S_請求システム連携_買掛締」データ登録');

        // 検索項目取得
        $objDao = new Asuw002Dao($this);

        $arrSearchParams = $this->arrSearchParams;

        // 結果をセット
        $arrSearchParams['searched'] = false;
        // 初期表示フラグをセット
        $arrSearchParams['blnFirstDisp'] = true;

        // 表示データ取得　＊POSTリクエストの時のみ、リストデータを取得する。
        // データ取得時のView：検索枠をしまう。検索結果を表示する。
        // 送信後、ローディングのぐるぐるを表示。
        $objPagingData = $objDao->getSeikyusyoKihonList($objPagingData, array());

        // ページング処理
        $this->setPagingData($objPagingData);

        $arrSearchParams['sel_Hakkou'] = '';

        $this->arrSearchParams = $arrSearchParams;
        return $objPagingData;
    }

    // ↓以下の３つは各画面で個別に実装する事

    /**
     * FCModeの返却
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
     * 抽出店舗区分の返却
     *
     * @return string 抽出店舗区分
     * @see BaseAspitFoodController
     */
    public function getTenpoKubun(): string
    {
        return TenpoKubun::ALL;
    }

    /**
     * 閉店基点日の返却
     *
     * @return string 閉店基点日
     * @throws AspitException DBエラー発生時
     * @see BaseAspitFoodController
     */
    public function getBaseDate(): string
    {
        if ($this->baseDate === NULL) {
            // ・発注想定日を基点日とする
        //    $thf020dao = new Thf020Dao($this);
        //    $this->baseDate = $thf020dao->selectHacchuSouteiDate();
            $this->baseDate = "a";
        }
        return $this->baseDate;
    }

}
