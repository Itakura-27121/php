<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Seikyu;

use App\Controller\Food\BaseAspitSeikyuController;
use App\Controller\Food\Seikyu\Dao\Ashw012Dao;
use App\Common\Item\PagingItem;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Utility\Food\Seikyu\DownloadTrait;
use App\Common\Dao\Food\Seikyu\ParameterDao;
use App\Common\Enum\Food\Seikyu\ShimeJyokyoKb;
use App\Common\Enum\Food\Seikyu\OnOff;

/**
 * 買掛締状況一覧
 *
 * URL:/aspit2/food/seikyu/ashw012/ と対応。
 *
 * @category Controller
 * @version  Rev 0.0.1   作成 by 中村憲一
 */
class Ashw012Controller extends BaseAspitSeikyuController
{
    //ダウンロード処理
    use DownloadTrait;

    /** 画面Revision。 */
    const REVISION = '22.3.10';
    /** 表示件数選択初期値。 */
    const PAGE_LIMIT_SELECT_DEFAULT = 1;
    /** ページ初期値 */
    const INITIAL_PAGE = '1';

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

    //検索項目：他メソッドと連携用にクラスで定義
    private $arrSearchParams = [
        'bol_searched' => false, //リクエストを処理したらtrue
        'sel_DispNum'  => self::PAGE_LIMIT_SELECT_DEFAULT,
        'txt_ShimeTsuki' => "",
        'txt_TourokuDateSt' => "",
        'txt_TourokuDateEd' => "",
        'sel_HakkoSaki' => null,
        'sel_ShimeSt'   => ShimeJyokyoKb::CLOSE,
        'sel_InportSt'  => null,
        'sel_ErrorCheckFlgSt' => OnOff::OFF,
    ];

    //締状況区分リスト
    private $arrShimeStList = [
        -1 => "全て",
        ShimeJyokyoKb::NOT_CLOSE => "未締",
    ];

    //取込ステータスリスト
    private $arrInportStList = [
        -1 => "全て",
    ];

    //エラー確認フラグリスト
    private $arrErrorCheckFlgList = [
        -1 => '全て',
        OnOff::OFF  => '未確認',
        OnOff::ON  => '確認済'
    ];

    /**
     * 買掛締状況一覧表示
     */
    public function index()
    {
        //オペレーションログ　規定
        $this->logger->operation('ASHW012画面初期表示');

        //規定
        parent::initializeForIndexPage(10002, 0);

        //ページング初期情報
        $objPagingData = new PagingItem(); //ページング情報
        $objPagingData->limitList = $this->arrPageLimitList; //１ページ表示件数リスト
        $objPagingData->limit = $this->arrPageLimitList[$this->arrSearchParams['sel_DispNum']]; //1ページ表示件数
        $objPagingData->page = (int)self::INITIAL_PAGE; //現在ページ

        //発行先リスト
        $objAshw012Dao = new Ashw012Dao($this);
        $arrHakkousakiList = $objAshw012Dao->getHakkousakiList();

        //パラメータ取得DAO
        $objParameterDao = new ParameterDao($this);

        //締状況リスト取得
        $arrShimeStList = $this->arrShimeStList + $objParameterDao->getParameterList('shime_jyokyo_kb');
        $this->arrShimeStList = $arrShimeStList;

        //取込ステータスリスト
        $arrInportStList = $this->arrInportStList + $objParameterDao->getParameterList('torikomi_status');
        $this->arrInportStList = $arrInportStList;

        //エラー確認フラグリスト
        $arrErrorCheckFlgList = $this->arrErrorCheckFlgList;

        //エラーリスト：クラスで定義した変数をセット
        $arrErrorList = $this->arrErrorList;

        //検索項目：クラス変数をセット
        $arrSearchParams = $this->arrSearchParams;
        if ($this->Cookie->check('seikyu.ashw012.search.sel_DispNum'))
        {
            $arrSearchParams['sel_DispNum'] = $this->Cookie->read('seikyu.ashw012.search.sel_DispNum');
        }

        //リクエスト取得
        if ($this->request->is('post'))
        {
            $arrPostParams = $this->request->getData();

            //ダウンロードリクエスト処理
            if (!empty($arrPostParams['dlfHS1']) && !empty($arrPostParams['dlfSDT']))
            {
                $this->layout = false;

                //ダウンロードフラグチェック
                $strDlFile = $objAshw012Dao->downloadCheck($arrPostParams['dlfHS1'], $arrPostParams['dlfSDT']);

                //ダウンロード
                return $this->fileDownload($strDlFile);
            }

            $objPagingData = $this->search($arrPostParams, $objPagingData);
            $arrSearchParams = $this->arrSearchParams;
            $this->Cookie->write('seikyu.ashw012.search.sel_DispNum', $arrSearchParams['sel_DispNum']);
            $arrErrorList = $this->arrErrorList;
        }

        //ページング処理
        $this->setPagingData($objPagingData);

        //View用変数を渡す
        $this->set(compact('objPagingData', 'arrSearchParams', 'arrHakkousakiList', 'arrShimeStList', 'arrErrorList', 'arrInportStList', 'arrErrorCheckFlgList'));
    }

    /**
     * 買掛締状況一覧　検索処理
     *
     * @param array $arrPostParams フォームデータ配列
     * @param PagingItem $objPagingData ページング情報
     * @return PagingItem ページング情報
     */
    private function search(array $arrPostParams, PagingItem $objPagingData): PagingItem
    {
        //オペレーションログ
        $this->logger->operation('ASHW012/insert 「S_請求システム連携_買掛締」データ登録');

        //検索項目取得
        $objAshw012Dao = new Ashw012Dao($this);
        $arrHakkousakiList = $objAshw012Dao->getHakkousakiList();

        //エラー
        $bolErrorFlg = false;
        $arrErrorList = $this->arrErrorList;

        //検索設定取得
        $arrSearchParams = $this->arrSearchParams;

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
        //締年月
        if (empty($arrPostParams['txt_ShimeTsuki']))
        {
            $arrErrorList['fields']['search']['txt_ShimeTsuki'][] = "入力必須項目です。";
            $bolErrorFlg = true;
        }
        else
        {
            $strTmpShimeTsuki = trim($arrPostParams['txt_ShimeTsuki']);
            $strShimeTsuki = explode("/", $strTmpShimeTsuki);
            if (count($strShimeTsuki) !== 2 || !checkdate((int)$strShimeTsuki[1], 1, (int)$strShimeTsuki[0]))
            {
                $arrErrorList['fields']['search']['txt_ShimeTsuki'][] = "内容が不正です。";
                $bolErrorFlg = true;
            }
            else
            {
                $arrSearchParams['txt_ShimeTsuki'] = $strTmpShimeTsuki;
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
        //受取側
        if ($arrPostParams['sel_HakkoSaki'] && !array_key_exists($arrPostParams['sel_HakkoSaki'], $arrHakkousakiList))
        {
            $arrErrorList['fields']['search']['sel_HakkoSaki'][] = "内容が不正です。";
            $bolErrorFlg = true;
        }
        else
        {
            $arrSearchParams['sel_HakkoSaki'] = (int)$arrPostParams['sel_HakkoSaki'];
        }
        //締状況　＊TODO）仕様不明につきこの取得は暫定
        if ($arrPostParams['sel_ShimeSt'] && !array_key_exists($arrPostParams['sel_ShimeSt'], $this->arrShimeStList))
        {
            $arrErrorList['fields']['search']['sel_ShimeSt'][] = "内容が不正です。";
            $bolErrorFlg = true;
        }
        else
        {
            $arrSearchParams['sel_ShimeSt'] = $arrPostParams['sel_ShimeSt'];
        }
        //取込ステータス
        if ($arrPostParams['sel_InportSt'] && !array_key_exists($arrPostParams['sel_InportSt'], $this->arrInportStList))
        {
            $arrErrorList['fields']['search']['sel_InportSt'][] = "内容が不正です。";
            $bolErrorFlg = true;
        }
        else
        {
            $arrSearchParams['sel_InportSt'] = $arrPostParams['sel_InportSt'];
        }
        //エラーフラグ確認
        if($arrPostParams['sel_ErrorCheckFlgSt'])
        {
            $arrSearchParams['sel_ErrorCheckFlgSt'] = (int)$arrPostParams['sel_ErrorCheckFlgSt'];
        }

        $this->arrSearchParams = $arrSearchParams;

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
        $objPagingData = $objAshw012Dao->selectKaikakeshime($arrSearchParams, $objPagingData);

        $this->arrSearchParams = $arrSearchParams;
        return $objPagingData;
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
