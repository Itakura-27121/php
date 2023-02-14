<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Seikyu;

use App\Controller\Food\BaseAspitSeikyuController;
use App\Controller\Food\Seikyu\Dao\Ashw014Dao;
use App\Common\Item\PagingItem;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Utility\Food\Seikyu\DownloadTrait;
use App\Common\Utility\Food\Seikyu\ParamsHandoverTrait;
use App\Common\Dao\Food\Seikyu\ParameterDao;
use App\Common\Enum\Food\Seikyu\TorikomiStatus;

/**
 * 外部請求取込一覧
 *
 * URL:/aspit2/food/seikyu/ashw014/ と対応。
 *
 * @category Controller
 * @version  Rev 0.0.1   作成 by 中村憲一
 */
class Ashw014Controller extends BaseAspitSeikyuController
{
    //ダウンロード処理
    use DownloadTrait;

    //パラメータ引継ぎ処理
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
        'area' => [], //相関エラー：画面上部で出すエラー
        'fields' => [], //各項目（単項目）エラー：各項目で出すエラー '[search|insert]''[フィールド名]' => ['エラーメッセージ'[, 'エラーメッセージ']...],
    ];

    //検索項目：他メソッドと連携用にクラスで定義
    private $arrSearchParams = [
        'bol_searched' => false, //リクエストを処理したらtrue
        'sel_DispNum' => 1, //ここはフォーム用にIDをセット　$objPagingData->limitに値をセット
        'sel_Seikyushoshiki' => 0,
        'sel_InportSt' => TorikomiStatus::NOT_IMPORTED,
        'sel_ErrorCheckFlgSt' => 0,
    ];

    //引継ぎ検索条件リスト
    private $arrHandoverListSearchParams = [
        'hid_Ashw014_now_page' => ['now_page', 'ashw014', '1'],
        'hid_Ashw014_DispNum' => ['sel_DispNum', 'ashw014', ''],
        'hid_Ashw014_Seikyushoshiki' => ['sel_Seikyushoshiki', 'ashw014', ''],
        'hid_Ashw014_InportSt' => ['sel_InportSt', 'ashw014', ''],
        'hid_Ashw014_ErrorCheckFlgSt' => ['sel_ErrorCheckFlgSt', 'ashw014', ''],
    ];

    //取込ステータスリスト
    private $arrInportStList = [
        -1 => '全て',
    ];

    //エラー確認フラグリスト
    private $arrErrorCheckFlgList = [
        -1 => '全て',
        0  => '未確認',
        1  => '確認済'
    ];

    /**
     * 外部請求取込一覧表示
     */
    public function index()
    {
        //オペレーションログ　規定
        $this->logger->operation('ASHW014画面初期表示');

        //規定
        parent::initializeForIndexPage(10002, 0);

        //ページング初期情報
        $objPagingData = new PagingItem(); //ページング情報

        //発行先リスト
        $objAshw014Dao = new Ashw014Dao($this);
        $arrSeikyushosikimeiList = $objAshw014Dao->getSeikyushosikimeiList();

        //取込ステータスリスト
        $objParameterDao = new ParameterDao($this);
        $arrInportStList = $this->arrInportStList + $objParameterDao->getParameterList('torikomi_status');
        $this->arrInportStList = $arrInportStList;

        $arrErrorCheckFlgList = $this->arrErrorCheckFlgList;

        //エラーリスト：クラスで定義した変数をセット
        $arrErrorList = $this->arrErrorList;

        //検索項目：クラス変数をセット
        $arrSearchParams = $this->arrSearchParams;
        $objSession = $this->request->session();
        if ($this->Cookie->check('seikyu.ashw014.search.sel_DispNum'))
        {
            $arrSearchParams['sel_DispNum'] = $this->Cookie->read('seikyu.ashw014.search.sel_DispNum');
        }

        //引継ぎ検索条件リスト
        $arrHandoverListSearchParams = $this->arrHandoverListSearchParams;

        //リクエスト取得
        if ($this->request->is('post'))
        {
            $arrPostParams = $this->request->getData();

            //連携戻りパラメータ取得
            if(isset($arrPostParams['hid_Ashw014_now_page']))
            {
                $arrPostParams['now_page']            = $arrPostParams['hid_Ashw014_now_page'];
                $arrPostParams['sel_DispNum']         = $arrPostParams['hid_Ashw014_DispNum'];
                $arrPostParams['sel_Seikyushoshiki']  = $arrPostParams['hid_Ashw014_Seikyushoshiki'];
                $arrPostParams['sel_InportSt']        = $arrPostParams['hid_Ashw014_InportSt'];
                $arrPostParams['sel_ErrorCheckFlgSt'] = $arrPostParams['hid_Ashw014_ErrorCheckFlgSt'];
            }

            //ダウンロードリクエスト処理
            if(!empty($arrPostParams['dlfUID']) && !empty($arrPostParams['dlfSDT']))
            {
                $this->layout = false;
                $strDLFile = $objAshw014Dao->downloadCheck($arrPostParams['dlfUID'], $arrPostParams['dlfSDT']);

                //ファイルダウンロード
                return $this->fileDownload($strDLFile);
            }

            $objPagingData = $this->search($arrPostParams, $objPagingData);
            $arrSearchParams = $this->arrSearchParams;
            $this->Cookie->write('seikyu.ashw014.search.sel_DispNum', $arrSearchParams['sel_DispNum']);
            $arrErrorList = $this->arrErrorList;
        }

        //ページング処理
        $this->setPagingData($objPagingData);

        //他画面連携項目
        $arrHandoverListSearchParams = [
            'hid_Ashw014_now_page'        => $objPagingData->page,
            'hid_Ashw014_DispNum'         => $arrSearchParams['sel_DispNum'],
            'hid_Ashw014_Seikyushoshiki'  => $arrSearchParams['sel_Seikyushoshiki'],
            'hid_Ashw014_InportSt'        => $arrSearchParams['sel_InportSt'],
            'hid_Ashw014_ErrorCheckFlgSt' => $arrSearchParams['sel_ErrorCheckFlgSt'],
            'hid_Ashw014_test'            => '',
        ];


        //View用変数を渡す
        $this->set(compact('objPagingData', 'arrSearchParams', 'arrSeikyushosikimeiList', 'arrErrorList', 'arrInportStList', 'arrErrorCheckFlgList', 'arrHandoverListSearchParams'));
    }

    /**
     * 外部請求取込一覧　検索処理
     *
     * @param array $arrPostParams フォームデータ配列
     * @param PagingItem $objPagingData ページング情報
     * @return PagingItem ページング情報
     */
    private function search(array $arrPostParams, PagingItem $objPagingData): PagingItem
    {
        //オペレーションログ
        $this->logger->operation('ASHW014/insert 「S_請求システム連携_買掛締」データ登録');

        //検索項目取得
        $objAshw014Dao = new Ashw014Dao($this);
        $arrSeikyushosikimeiList = $objAshw014Dao->getSeikyushosikimeiList();

        //エラー
        $bolErrorFlg = false;
        $arrErrorList = $this->arrErrorList;

        //検索設定取得
        $arrSearchParams = $this->arrSearchParams;

        //引継ぎ検索条件リスト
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
            $bolErrorFlg = true;
        }
        else
        {
            $objPagingData->limit = (int)$objPagingData->limitList[$arrPostParams['sel_DispNum']]; //値
            $arrSearchParams['sel_DispNum'] = (int)$arrPostParams['sel_DispNum']; //ID
        }
        //請求書式
        if($arrPostParams['sel_Seikyushoshiki'] && !array_key_exists($arrPostParams['sel_Seikyushoshiki'], $arrSeikyushosikimeiList))
        {
            $arrErrorList['fields']['search']['sel_Seikyushoshiki'][] = "内容が不正です。";
            $bolErrorFlg = true;
        }
        else
        {
            $arrSearchParams['sel_Seikyushoshiki'] = (int)$arrPostParams['sel_Seikyushoshiki'];
        }
        //取込ステータス
        if($arrPostParams['sel_InportSt'] && !array_key_exists($arrPostParams['sel_InportSt'], $this->arrInportStList))
        {
            $arrErrorList['fields']['search']['sel_InportSt'][] = "内容が不正です。";
            $bolErrorFlg = true;
        }
        else
        {
            $arrSearchParams['sel_InportSt'] = (int)$arrPostParams['sel_InportSt'];
        }
        //エラーフラグ確認
        if($arrPostParams['sel_ErrorCheckFlgSt'])
        {
            $arrSearchParams['sel_ErrorCheckFlgSt'] = (int)$arrPostParams['sel_ErrorCheckFlgSt'];
        }

        $this->arrSearchParams = $arrSearchParams;

        //検索条件情報を引継ぎ検索条件リストに設定する
        $arrHandoverListSearchParams = $this->setParams_HandoverToSearch($arrPostParams, $objPagingData->page, $arrHandoverListSearchParams);
        $this->arrHandoverListSearchParams = $arrHandoverListSearchParams;

        //エラーならtrueを返す
        if($bolErrorFlg)
        {
            $this->arrErrorList = $arrErrorList;
            return $objPagingData;
        }

        //結果をセット
        $arrSearchParams['bol_searched'] = true;

        //表示データ取得　＊POSTリクエストの時のみ、リストデータを取得する。
        //データ取得時のView：検索枠をしまう。検索結果を表示する。
        //送信後、ローディングのぐるぐるを表示。
        $objPagingData = $objAshw014Dao->selectGaibuSeikyuDataTorikomi($arrSearchParams, $objPagingData);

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
