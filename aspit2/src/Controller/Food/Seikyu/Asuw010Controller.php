<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Seikyu;

//インポート

use App\Controller\Food\BaseAspitSeikyuController;
use App\Controller\Food\Seikyu\Dao\Asuw010Dao;
use App\Common\Item\PagingItem;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitException;


/**
 * 請求書受取利用件数一覧
 *
 * URL:/ASPIT2/FOOD/SEIKYU/ASUW010 と対応。
 *
 * @category Controller
 * @version  Rev 0.0.1   作成 by 村上瑞那
 */
class Asuw010Controller extends BaseAspitSeikyuController
{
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
        'area' => [], //相関エラー：画面上部で出すエラー
        'fields' => [], //各項目（単項目）エラー：各項目で出すエラー '[search|insert]''[フィールド名]' => ['エラーメッセージ'[, 'エラーメッセージ']...],
    ];

    //検索項目：他メソッドと連携用にクラスで定義
    private $arrSearchParams = [
        'searched' => false, //リクエストを処理したらtrue
        'sel_DispNum' => 1, //ここはフォーム用にIDをセット　$arrPagingData->limitに値をセット
        'txt_ShoriTsuki' => "",
        'sel_HakkoGawa' => 0,
        'chk_UketoriKakin' => 0,
    ];

    // 請求書受取利用件数合計格納配列
    private $arrSeikyuUsedSum = [];

    /**
     * 請求書受取利用件数一覧　表示
     */
    public function index()
    {
        //オペレーションログ　規定
        $this->logger->operation('ASUW010画面初期表示');

        //規定
        parent::initializeForIndexPage(10002, 0);

        //ページング初期情報
        $arrPagingData = new PagingItem(); //ページング情報
        $arrPagingData->limitList = [5, 10, 15, 20, 25, 50, 100]; //１ページ表示件数リスト
        $arrPagingData->limit = 10; //1ページ表示件数
        $arrPagingData->page = 1; //現在ページ

        //発行側リスト
        $objDao = new Asuw010Dao($this);
        $arrSeikyuKaisou1List = $objDao->getSeikyuKaisou1List();
        $arrHakkoGawaName[0] = "";
        foreach($arrSeikyuKaisou1List as $array) {
            $arrHakkoGawaName[$array['階層1CD']] = $array['階層1CD'] . " " .  $array['名称'];
        }

        //エラーリスト：クラスで定義した変数をセット
        $arrErrorList = $this->arrErrorList;

        //一覧表示行数クッキー読み出し 
        if ($this->Cookie->check('seikyu.asuw010.search.sel_DispNum'))
        {
            $this->arrSearchParams['sel_DispNum'] = $this->Cookie->read('seikyu.asuw010.search.sel_DispNum');
        }

        //検索項目：クラスで定義した変数をセット
        $arrSearchParams = $this->arrSearchParams;

        //請求書受取利用件数合計格納配列セット
        $arrSeikyuUsedSum = $this->arrSeikyuUsedSum;

        //リクエスト取得：リクエストが無い場合は初期設定としてデータを取得しない
        if ($this->request->is('post'))
        {
            $arrPostParams = $this->request->getData();
            $arrPagingData = $this->search($arrPostParams, $arrPagingData);
            $arrSearchParams = $this->arrSearchParams;
            //一覧表示行数クッキー記録
            $this->Cookie->write('seikyu.asuw010.search.sel_DispNum', $arrSearchParams['sel_DispNum']);
            $arrErrorList = $this->arrErrorList;
            $arrSeikyuUsedSum = $this->arrSeikyuUsedSum;
        }
        //ページング処理
        $this->setPagingData($arrPagingData);
        //View用変数
        $this->set(compact('arrPagingData', 'arrSearchParams', 'arrHakkoGawaName', 'arrSeikyuUsedSum', 'arrErrorList'));
    }

    /**
     * 請求書受取利用件数一覧 検索処理
     *
     * @param array $arrPostParams パラメータ
     * @param PagingItem $arrPagingData ページング情報
     * @return PagingItem ページング情報
     */
    private function search(array $arrPostParams, PagingItem $arrPagingData): PagingItem
    {
        //オペレーションログ
        $this->logger->operation('ASUW010/search 「請求書受取利用件数一覧」検索処理');

        //検索項目取得
        $objDao = new Asuw010Dao($this);
        $arrSeikyuKaisou1List = $objDao->getSeikyuKaisou1List();
        $arrHakkoGawaName[0] = "";
        foreach($arrSeikyuKaisou1List as $array) {
            $arrHakkoGawaName[$array['階層1CD']] = $array['階層1CD'] . " " .  $array['名称'];
        }

        //エラー
        $errorFlg = false;
        $arrErrorList = $this->arrErrorList;

        //検索設定取得
        $arrSearchParams = $this->arrSearchParams;

        // 課金対象
        $arrSearchParams['chk_UketoriKakin'] = isset($arrPostParams['chk_UketoriKakin']) ? $arrPostParams['chk_UketoriKakin'] : null;

        //現在ページ
        if($arrPostParams['now_page'])
        {
            $arrPagingData->page = (int)$arrPostParams['now_page'];
        }
        //表示件数
        if($arrPostParams['sel_DispNum'] && !array_key_exists($arrPostParams['sel_DispNum'], $arrPagingData->limitList))
        {
            $arrErrorList['fields']['search']['sel_DispNum'][] = "内容が不正です。";
            $errorFlg = true;
        }
        else
        {
            $arrPagingData->limit = (int)$arrPagingData->limitList[$arrPostParams['sel_DispNum']]; //値
            $arrSearchParams['sel_DispNum'] = (int)$arrPostParams['sel_DispNum']; //ID
        }
        //発行年月　
        if($arrPostParams['txt_ShoriTsuki'] != "")
        {
            $txt_ShoriTsuki = explode("/", $arrPostParams['txt_ShoriTsuki']);
            if(count($txt_ShoriTsuki) != 2 || !checkdate((int)$txt_ShoriTsuki[1], 1, (int)$txt_ShoriTsuki[0]))
            {
                $arrErrorList['fields']['search']['txt_ShoriTsuki'][] = "内容が不正です。";
                $errorFlg = true;
            }
            else
            {
                $arrSearchParams['txt_ShoriTsuki'] = $arrPostParams['txt_ShoriTsuki'];
                $arrSearchParams['txt_ShoriTsukiHi'] = $arrPostParams['txt_ShoriTsuki'] . "/01";
            }
            //発行側
            if($arrPostParams['sel_HakkoGawa'] && !array_key_exists($arrPostParams['sel_HakkoGawa'], $arrHakkoGawaName))
            {
                $arrErrorList['fields']['search']['sel_HakkoGawa'][] = "内容が不正です。";
                $errorFlg = true;
            }
            else
            {
                $arrSearchParams['sel_HakkoGawa'] = $arrPostParams['sel_HakkoGawa'];
            }
        }
        else
        {
            $arrErrorList['fields']['search']['txt_ShoriTsuki'][] = "発行年月を入力してください";
            $errorFlg = true;
        }

        //エラーならtrueを返す
        if($errorFlg)
        {
            $this->arrErrorList = $arrErrorList;
            $this->arrSearchParams = $arrSearchParams;
            return $arrPagingData;
        }

        //結果をセット
        $arrSearchParams['searched'] = true;
        //表示データ取得
        $arrPagingData = $objDao->selectSeikyuUsednumber($arrSearchParams, $arrPagingData);
        $arrSeikyuUsedSum = $objDao->selectSeikyuUsedSum($arrSearchParams);
        $this->arrSeikyuUsedSum = $arrSeikyuUsedSum;
        $this->arrSearchParams = $arrSearchParams;
        return $arrPagingData;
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
        //    $thf020objDao = new Thf020Dao($this);
        //    $this->baseDate = $thf020objDao->selectHacchuSouteiDate();
            $this->baseDate = "a";
        }
        return $this->baseDate;
    }
}
