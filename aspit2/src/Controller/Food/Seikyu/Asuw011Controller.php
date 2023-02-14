<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Seikyu;

//インポート
use App\Controller\Food\BaseAspitSeikyuController;
use App\Controller\Food\Seikyu\Dao\Asuw011Dao;
use App\Common\Item\PagingItem;
use App\Common\Enum\Food\TenpoKubun;

/**
 * 【受取】CSVダウンロード
 *
 * URL:/aspit2/food/seikyu/Asuw011/ と対応。
 *
 * @category Controller
 * @version  Rev 0.0.1   作成 by 堀脇浩二
 */
class Asuw011Controller extends BaseAspitSeikyuController
{
    /** 画面Revision。 */
    const REVISION = '22.3.10';

    /** @var string FCMode。 */
    private $fcMode = NULL;
    /** @var string 閉店基点日。 */
    private $baseDate = NULL;

    //エラー情報：他メソッドと連携用にクラスで定義
    private $errorList = [
        'area' => [], //相関エラー：画面上部で出すエラー
        'fields' => [], //各項目（単項目）エラー：各項目で出すエラー '[search|insert]''[フィールド名]' => ['エラーメッセージ'[, 'エラーメッセージ']...],
    ];

    //検索項目：他メソッドと連携用にクラスで定義
    private $searchParams = [
        'searched' => false, //リクエストを処理したらtrue
        'sel_LayoutName' => "",
        'txt_HakkoDate_S' => "",
        'txt_HakkoDate_E' => "",
        'sel_HakkoMoto' => "",
    ];

    //データ項目：他メソッドと連携用にクラスで定義
    private $dataParams = [
    ];

    /**
     * CSVダウンロード
     */
    public function index()
    {
        //オペレーションログ　規定
        $this->logger->operation('ASUW011画面初期表示');

        //規定
        parent::initializeForIndexPage(10002, 0);

        //ページング初期情報
        $pagingData = new PagingItem(); //ページング情報
        $pagingData->limitList = [5, 10, 15, 20, 25, 50, 100]; //１ページ表示件数リスト
        $pagingData->limit = 10; //1ページ表示件数
        $pagingData->page = 1; //現在ページ

        $dao = new Asuw011Dao($this);

        //レイアウト名称リスト
        $layoutnameList = $dao->getLayoutNameList();
        
        //発行元コードリスト
        $hakkoumotoList = $dao->getHakkoMotoList();
        
        //エラーリスト：クラスで定義した変数をセット
        $errorList = $this->errorList;

        //検索項目：クラスで定義した変数をセット
        $searchParams = $this->searchParams;

        //データ項目：クラスで定義した変数をセット
        $dataParams = $this->dataParams;

        //リクエスト取得：リクエストが無い場合は初期設定としてデータを取得しない
        if ($this->request->is('post'))
        {
            $postParams = $this->request->getData();

            //$postParams['form_type']に応じて、フォームデータ処理メソッドに飛ばしてCrud処理を行う。
            $form_type = (empty($postParams['form_type']) ? "": $postParams['form_type']);
            switch($form_type)
            {
                default: //検索
                    $pagingData = $this->search($postParams, $pagingData);
                    $searchParams = $this->searchParams;
                    $errorList = $this->errorList;
            }
        }

        //View用変数を渡す
        $this->set(compact('pagingData', 'searchParams', 'dataParams', 'layoutnameList', 'hakkoumotoList', 'errorList'));
    }

    /**
     * CSVダウンロード　検索処理
     * 
     * @param array $postParams フォームデータ配列
     * @param PagingItem $pagingData ページング情報
     * @return PagingItem ページング情報
     */
    private function search(array $postParams, PagingItem $pagingData): PagingItem
    {
        //オペレーションログ
        $this->logger->operation('ASUW011/search 「CSVダウンロード」データ登録検索');

        //検索項目取得
        $dao = new Asuw011Dao($this);

        //レイアウト名称リスト
        $layoutnameList = $dao->getLayoutNameList();
        
        //発行元コードリスト
        $hakkoumotoList = $dao->getHakkoMotoList();

        //エラー
        $errorFlg = false;
        $errorList = $this->errorList;

        //検索設定取得
        $searchParams = $this->searchParams;

        //レイアウト名称　＊TODO）仕様不明につきこの取得は暫定
        if($postParams['sel_LayoutName'] == "")
        {
            $errorList['fields']['search']['sel_LayoutName'][] = "必須入力です。";
            $errorFlg = true;
        }
        else
        {
            if($postParams['sel_LayoutName'] && !array_key_exists($postParams['sel_LayoutName'], $layoutnameList))
            {
                $errorList['fields']['search']['sel_LayoutName'][] = "内容が不正です。";
                $errorFlg = true;
            }
            else
            {
                $searchParams['sel_LayoutName'] = (int)$postParams['sel_LayoutName'];
            }
        }

        //発行日(開始)　＊TODO）年月日のデートピッカーに変更
        if($postParams['txt_HakkoDate_S'] == "")
        {
            $errorList['fields']['search']['txt_HakkoDate_S'][] = "必須入力です。";
            $errorFlg = true;
        }
        else
        {
            $w_txt_HakkoDate_S = trim($postParams['txt_HakkoDate_S']);
           if(strlen($w_txt_HakkoDate_S) > 10) $w_txt_HakkoDate_S = substr($w_txt_HakkoDate_S, 0, 10);
            $txt_HakkoDate_S = explode("/", $w_txt_HakkoDate_S);
            //var_dump($txt_HakkoDate_S[1]);
            if(count($txt_HakkoDate_S) != 3 || !checkdate((int)$txt_HakkoDate_S[1], (int)$txt_HakkoDate_S[2], (int)$txt_HakkoDate_S[0]))
            {
                $errorList['fields']['search']['txt_HakkoDate_S'][] = "内容が不正です。";
                $errorFlg = true;
            }
            else
            {
                $searchParams['txt_HakkoDate_S'] = $w_txt_HakkoDate_S;
            }
        }

        //発行日(終了)　＊TODO）年月日のデートピッカーに変更
        if($postParams['txt_HakkoDate_E'] == "")
        {
            $errorList['fields']['search']['txt_HakkoDate_E'][] = "必須入力です。";
            $errorFlg = true;
        }
        else
        {
            $w_txt_HakkoDate_E = trim($postParams['txt_HakkoDate_E']);
            if(strlen($w_txt_HakkoDate_E) > 10) $w_txt_HakkoDate_E = substr($w_txt_HakkoDate_E, 0, 10);
            $txt_HakkoDate_E = explode("/", $w_txt_HakkoDate_E);
            if(count($txt_HakkoDate_E) != 3 || !checkdate((int)$txt_HakkoDate_E[1], (int)$txt_HakkoDate_E[2], (int)$txt_HakkoDate_E[0]))
            {
                $errorList['fields']['search']['txt_HakkoDate_E'][] = "内容が不正です。";
                $errorFlg = true;
            }
            else
            {
                $searchParams['txt_HakkoDate_E'] = $w_txt_HakkoDate_E;
            }
        }

        //発行元コード　＊TODO）仕様不明につきこの取得は暫定
        if($postParams['sel_HakkoMoto'] == "0")
        {
            $errorList['fields']['search']['sel_HakkoMoto'][] = "必須入力です。";
            $errorFlg = true;
        }
        else
        {
            if($postParams['sel_HakkoMoto'] && !array_key_exists($postParams['sel_HakkoMoto'], $hakkoumotoList))
            {
                $errorList['fields']['search']['sel_HakkoMoto'][] = "内容が不正です。";
                $errorFlg = true;
            }
            else
            {
                $searchParams['sel_HakkoMoto'] = (int)$postParams['sel_HakkoMoto'];
            }
        }

        //エラーならtrueを返す
        if($errorFlg)
        {
            $this->errorList = $errorList;
            $this->searchParams = $searchParams;
            return $pagingData;
        }

        //結果をセット
        $searchParams['searched'] = true;

        //表示データ取得　＊POSTリクエストの時のみ、リストデータを取得する。
        //データ取得時のView：検索枠をしまう。検索結果を表示する。
        //送信後、ローディングのぐるぐるを表示。
        $pagingData = $dao->selectDispData($searchParams, $pagingData);

        $this->searchParams = $searchParams;
        return $pagingData;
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
