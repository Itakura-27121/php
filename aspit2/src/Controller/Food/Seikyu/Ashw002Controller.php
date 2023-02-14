<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Seikyu;

//インポート
use App\Controller\Food\BaseAspitSeikyuController;
use App\Controller\Food\Seikyu\Dao\Ashw002Dao;
use App\Common\Item\PagingItem;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Utility\Food\Seikyu\ParamsHandoverTrait;

/**
 * 請求書発行個別設定一覧
 *
 * URL:/ASPIT2/food/seikyu/ashw002 と対応。
 *
 * @category Controller
 * @version  Rev 0.0.1   作成 by 金城栄志郎
 */
class Ashw002Controller extends BaseAspitSeikyuController
{
    use ParamsHandoverTrait;
    /** 画面Revision。 */
    const REVISION = '22.3.10';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;

    /** @var string FCMode。 */
    private $fcMode = NULL;
    /** @var string 閉店基点日。 */
    private $baseDate = NULL;

    //エラー情報：他メソッドと連携用にクラスで定義
    private $arrErrorList = [
        //＊TODO）エラーを表示場所で分ける
        //'area' => [], //エラーエリアで出すエラー
        //'fields' => [], //各項目（単項目）エラー '[フィールド名]' => ['エラーメッセージ'[, 'エラーメッセージ']...],
    ];

    //検索項目：他メソッドと連携用にクラスで定義
    private $arrSearchParams = [
        'bol_searched' => false, //リクエストを処理したらtrue
        'sel_DispNum' => 1, //ここはフォーム用にIDをセット　$objPagingData->limitに値をセット
        'sel_Syoshiki' => '',
        'sel_Uketori' => ''
    ];
    private $arrDelKeys = [
        'uketoriUsertype',
        'uketoriKaisouCD',
        'syoshiki'
     ];

    //引継ぎ検索条件リスト
    private $arrHandoverListSearchParams = [
        'hid_Ashw002_now_page' => ['now_page', 'ashw002', ''],
        'hid_Ashw002_DispNum' => ['sel_DispNum', 'ashw002', ''],
        'hid_Ashw002_Syoshiki' => ['sel_Syoshiki', 'ashw002', ''],
        'hid_Ashw002_Uketori' => ['sel_Uketori', 'ashw002', ''],
    ];

    /**
     * 請求書発行個別設定一覧表示
     */
    public function index()
    {
        //オペレーションログ　規定
        $this->logger->operation('ASHW002画面初期表示');

        //規定
        parent::initializeForIndexPage(10002, 0);

        //ページング初期情報
        $objPagingData = new PagingItem(); //ページング情報

        //検索項目取得
        $objDao = new Ashw002Dao($this);
        $arrUketoriList = $objDao->getUketoriList();
        $arrSyoshikiList = $objDao->getSyoshikiList();

        //検索項目：クラスで定義した変数をセット
        $arrSearchParams = $this->arrSearchParams;
        if ($this->Cookie->check('seikyu.ashw002.search.sel_DispNum'))
        {
            $arrSearchParams['sel_DispNum'] = $this->Cookie->read('seikyu.ashw002.search.sel_DispNum');
        }


        //引継ぎ検索条件リスト
        $arrHandoverListSearchParams = $this->arrHandoverListSearchParams;

        //請求書基本設定情報の有無
        $bolSeikyusyoKbnNoExist = empty($arrSyoshikiList);

        //エラーリスト：クラスで定義した変数をセット
        $arrErrorList = $this->arrErrorList;

        // 成功リスト
        $arrSuccessList = array();

        //リクエスト取得：リクエストが無い場合は初期設定としてデータを取得しない
        if ($this->request->is('post') && !$bolSeikyusyoKbnNoExist)
        {
            $arrPostParams = $this->request->getData();

            //$arrPostParams['form_type']に応じて、フォームデータ処理メソッドに飛ばしてCrud処理を行う。
            $strFormType = (empty($arrPostParams['form_type']) ? "": $arrPostParams['form_type']);

            //検索条件再取得
            if ($strFormType === 'back' or $strFormType === 'back_insert' or $strFormType === 'back_update'){
                $arrHandoverListSearchParams = $this->setParams_PostToHandover($arrPostParams, $arrHandoverListSearchParams);
                $arrPostParams = $this->setParams_PostEdit($arrPostParams, $arrHandoverListSearchParams);
                $this->arrHandoverListSearchParams = $arrHandoverListSearchParams;
            }

            switch($strFormType)
            {
                case 'delete': //削除
                    if(!empty($arrPostParams['chk_Select']))
                    {
                        $arrDelKeys = $this->arrDelKeys;
                        $blnDeleted = true;
                        foreach( $arrPostParams['chk_Select'] as $value ) {
                            $arrCheckValue = $this->setCsvToMap($value, $arrDelKeys);
                            if(!$objDao->deleteSeikyusyoKihon($arrCheckValue))
                            {
                                $blnDeleted = false;
                                break;
                            }
                        }

                        if($blnDeleted) {
                            $arrSuccessList[] = "データを削除しました";
                        }
                        else
                        {
                            $arrErrorList['area'][] = "データを削除できませんでした";
                        }
                    }
                    else
                    {
                        $arrErrorList['area'][] = "※一か所以上をチェックしてください";
                    }
                    $this->arrErrorList = $arrErrorList;
                    break;
                case 'back_insert': //詳細画面（登録ボタン）からの遷移
                case 'back_update':
                    $arrSuccessList[] = "登録が完了しました";
                    $this->arrErrorList = $arrErrorList;
                    break;
                case 'back': //詳細画面（戻るボタン）からの遷移
                    $this->arrErrorList = $arrErrorList;
                    break;
            }
            $objPagingData = $this->search($arrPostParams, $objPagingData);
            $arrErrorList = $this->arrErrorList;
            $arrSearchParams = $this->arrSearchParams;
            $this->Cookie->write('seikyu.ashw002.search.sel_DispNum', $arrSearchParams['sel_DispNum']);
        }

        //ページング処理
        $this->setPagingData($objPagingData);
        $this->set(compact('objPagingData', 'arrSearchParams', 'arrSuccessList', 'arrErrorList', 'arrUketoriList', 'arrSyoshikiList', 'bolSeikyusyoKbnNoExist', 'arrHandoverListSearchParams'));
    }

    /**
     * 請求書発行個別設定マスタ一覧　検索処理
     *
     * @param array $arrPostParams フォームデータ配列
     * @param PagingItem $objPagingData ページ設定配列
     * @return PagingItem ページング情報
     */
    private function search(array $arrPostParams, PagingItem $objPagingData): PagingItem
    {

        //検索項目取得
        $objDao = new Ashw002Dao($this);
        $arrUketoriList = $objDao->getUketoriList();
        $arrSyoshikiList = $objDao->getSyoshikiList();
        //エラー
        $blnErrorFlg = false;
        $arrErrorList = $this->arrErrorList;

        //検索設定取得
        $arrSearchParams = $this->arrSearchParams;

        //引継ぎ検索条件リスト取得
        $arrHandoverListSearchParams = $this->arrHandoverListSearchParams;

        //現在ページ
        if($arrPostParams['now_page'])
        {
            $objPagingData->page = (int)$arrPostParams['now_page'];
        }
        //表示件数
        if($arrPostParams['sel_DispNum'] && !array_key_exists($arrPostParams['sel_DispNum'], $objPagingData->limitList))
        {
            $arrErrorList['fields']['search']['sel_DispNum'][] = "内容が不正です。";
            $blnErrorFlg = true;
        }
        else
        {
            $objPagingData->limit = (int)$objPagingData->limitList[$arrPostParams['sel_DispNum']]; //値
            $arrSearchParams['sel_DispNum'] = (int)$arrPostParams['sel_DispNum']; //ID
        }
        //請求書区分
        if($arrPostParams['sel_Syoshiki'] && !array_key_exists($arrPostParams['sel_Syoshiki'], $arrSyoshikiList))
        {
            $arrErrorList['fields']['search']['sel_Syoshiki'][] = "内容が不正です。";
            $blnErrorFlg = true;
        }
        else
        {
            if($arrPostParams['sel_Syoshiki'] === '')
            {
                $arrSearchParams['sel_Syoshiki'] = $arrPostParams['sel_Syoshiki'];
            }
            else
            {
                $arrSearchParams['sel_Syoshiki'] = (int)$arrPostParams['sel_Syoshiki'];
            }
        }
        //発行先
        if($arrPostParams['sel_Uketori'] && !array_key_exists($arrPostParams['sel_Uketori'], $arrUketoriList))
        {
            $arrErrorList['fields']['search']['sel_Uketori'][] = "内容が不正です。";
            $blnErrorFlg = true;
        }
        else
        {
            if($arrPostParams['sel_Uketori'] === '')
            {
                $arrSearchParams['sel_Uketori'] = $arrPostParams['sel_Uketori'];
            }
            else
            {
                $arrSearchParams['sel_Uketori'] = (int)$arrPostParams['sel_Uketori'];
            }
        }

        //検索条件情報を引継ぎ検索条件リストに設定する
        $arrHandoverListSearchParams = $this->setParams_HandoverToSearch($arrPostParams, $objPagingData->page, $arrHandoverListSearchParams);
        $this->arrHandoverListSearchParams = $arrHandoverListSearchParams;

        //エラーならtrueを返す
        if($blnErrorFlg)
        {
            $this->arrErrorList = $arrErrorList;
            $this->arrHandoverListSearchParams = $arrHandoverListSearchParams;
            return $objPagingData;
        }

        //表示データ取得　＊POSTリクエストの時のみ、リストデータを取得する。
        //データ取得時のView：検索枠をしまう。検索結果を表示する。
        //送信後、ローディングのぐるぐるを表示。
        $objPagingData = $objDao->getSeikyusyoKihonList($arrSearchParams, $objPagingData);

        //結果をセット
        $arrSearchParams['bol_searched'] = true;

        $this->arrHandoverListSearchParams = $arrHandoverListSearchParams;

        //ページング処理
        $this->setPagingData($objPagingData);

        $this->arrSearchParams = $arrSearchParams;
        return $objPagingData;
    }

    /**
     * チェックボックスから取得したカンマ区切りデータを連想配列に置換
     *
     * @param string $strCsv
     * @param array $arrKey
     * @return array
     * @see BaseAspitFoodController
     */
    private function setCsvToMap(string $strCsv, array $arrKey): array
    {
        $arrCsvList = explode(',', $strCsv);
        $arrMap = array_combine($arrKey, $arrCsvList);
        return $arrMap;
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
