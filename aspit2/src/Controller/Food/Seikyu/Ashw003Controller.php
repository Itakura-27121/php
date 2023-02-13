<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Seikyu;

//インポート
use App\Controller\Food\BaseAspitSeikyuController;
use App\Controller\Food\Seikyu\Dao\Ashw003Dao;
use App\Common\Dao\Food\Seikyu\ParameterDao;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\Food\Seikyu\OnOff;
use App\Common\Enum\Food\Seikyu\ZeiCalcKb;
use App\Common\Utility\Food\Seikyu\ParamsHandoverTrait;

/**
 * 請求書発行個別設定入力
 *
 * URL:/ASPIT2/food/seikyu/ashw003 と対応。
 *
 * @category Controller
 * @version  Rev 0.0.1   作成 by 金城栄志郎
 */
class Ashw003Controller extends BaseAspitSeikyuController
{
    use ParamsHandoverTrait;
    /** 画面Revision。 */
    const REVISION = '22.3.10';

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

    //引継ぎ検索条件リスト
    private $arrHandoverListSearchParams = [
        'hid_Ashw002_now_page' => ['now_page', 'ashw002', ''],
        'hid_Ashw002_DispNum' => ['sel_DispNum', 'ashw002', ''],
        'hid_Ashw002_Syoshiki' => ['sel_Syoshiki', 'ashw002', ''],
        'hid_Ashw002_Uketori' => ['sel_Uketori', 'ashw002', ''],
    ];

   //入力項目：他メソッドと連携用にクラスで定義
    private $arrDataParams = [
        'form_type' => '', //新規登録⇒insert 更新⇒update
        'sel_DispNum' => 1, //ここはフォーム用にIDをセット
        'sel_Syoshiki' => '',
        'sel_Uketori' => '',
        'sel_seikyu_tax_unit' => 0,
        'sel_seikyu_pattern' => '',
        'sel_zei_calc_kb' => ZeiCalcKb::OUTSIDE_TAX,
        'sel_zei_marume_kb' => 0,
        'sel_zei_hasu_kb' => 0,
        'sel_nyukin_hoho' => 0,
        'sel_seikyu_shime_kb' => 0,
        'txt_shimebi' => '',
        'sel_nyukin_site_kb' => 0,
        'txt_nyukin_site_dt' => 0,
        'sel_syonin_flow' => 0
    ];

    /**
     * 請求書発行個別設定入力表示
     */
    public function index()
    {
        //オペレーションログ　規定
        $this->logger->operation('ASHW003画面初期表示');

        //規定
        parent::initializeForIndexPage(10002, 0);

        define("INT_SHIME_KBN_SHIMEJI", 2);

        //検索項目取得
        $objDao = new Ashw003Dao($this);
        $arrUketoriList = $objDao->getUketoriList();
        $arrSyoshikiList = $objDao->getSeikyusyoKbnList();

        $objParameterDao = new ParameterDao($this);
        $arrTaxUnitList = $objParameterDao->getParameterList('seikyu_tax_unit');
        $arrSeikyuPatternList = $objParameterDao->getParameterList('seikyu_pattern');
        $arrZeiCalcList = $objParameterDao->getParameterList('zei_calc_kb');
        $arrZeiMarumeList = $objParameterDao->getParameterList('zei_marume_kb');
        $arrZeiHasuList = $objParameterDao->getParameterList('zei_hasu_kb');
        $arrNyukinHohoList = $objParameterDao->getParameterList('nyukin_hoho');
        $arrShimeKbList = $objParameterDao->getParameterList('seikyu_shime_kb');
        $arrNyukinSiteList = $objParameterDao->getParameterList('nyukin_site_kb');
        $arrSyoninFlowList = OnOff::getList();
        $this->set(compact('arrTaxUnitList', 'arrSeikyuPatternList', 'arrZeiCalcList', 'arrZeiMarumeList', 'arrZeiHasuList', 'arrNyukinHohoList', 'arrShimeKbList', 'arrNyukinSiteList', 'arrSyoninFlowList'));

        //エラーリスト：クラスで定義した変数をセット
        $arrErrorList = $this->arrErrorList;

        //引継ぎ検索条件リスト
        $arrHandoverListSearchParams = $this->arrHandoverListSearchParams;

        $arrDataParams = $this->arrDataParams;
        //リクエスト取得：リクエストが無い場合は初期設定としてデータを取得しない
        if ($this->request->is('post'))
        {
            $arrPostParams = $this->request->getData();
            //intJumpToAshw002 0:Ashw002に遷移しない 1:遷移する
            $intJumpToAshw002 = 1;

            //$arrPostParams['form_type']に応じて、フォームデータ処理メソッドに飛ばしてCrud処理を行う。
            $strFormType = (empty($arrPostParams['form_type']) ? "": $arrPostParams['form_type']);

            //Ajax処理以外は検索条件をセットする
            if ($strFormType !== '' && $strFormType !== 'to_insert_syoshiki_change'){
                $arrHandoverListSearchParams = $this->setParams_PostToHandover($arrPostParams, $arrHandoverListSearchParams);
            }

            switch($strFormType)
            {
                case 'to_insert': //登録ボタン（明細画面）からの画面遷移
                    $arrDataParams = $objDao->getSeikyusyoKihonData($arrDataParams);
                    $intJumpToAshw002 = 0;
                    break;

                case 'to_insert_syoshiki_change': //書式変更時
                    $arrSyoshikiData = $objDao->getSeikyusyoKihonData($arrDataParams,$arrPostParams);
                    return $this->getResponse()->withType('json')->withStringBody(json_encode($arrSyoshikiData));
                    break;

                case 'to_update': //明細からの画面遷移
                    $arrDataParams = $objDao->getSeikyusyoHakkoData($arrDataParams,$arrPostParams);
                    $intJumpToAshw002 = 0;
                    break;

                case 'insert': //登録処理
                    $arrErrorList = $this->checkPostParams($arrPostParams, $arrErrorList, $strFormType);
                    if(!empty($arrErrorList))
                    {
                        $intJumpToAshw002 = 0;
                    }
                    else
                    {
                        $this->transaction(function () use ($objDao, $arrPostParams) {
                            if(!$objDao->insertSeikyusyoHakko($arrPostParams))
                            {
                                $arrErrorList['area'][] = "データを登録できませんでした";
                                $intJumpToAshw002 = 0;
                            }
                        }, $objDao->getConnectionNo());
                    }
                    $this->arrErrorList = $arrErrorList;
                    $arrDataParams = $arrPostParams;
                    //階層1CDを抽出
                    if(empty($arrPostParams['sel_Uketori']))
                    {
                        $arrDataParams['sel_Uketori'] = "";
                    }
                    else
                    {
                        $arrDataParams['sel_Uketori'] = explode(',',$arrPostParams['sel_Uketori'])[0];
                    }
                    break;

                case 'update': //更新
                    $arrErrorList = $this->checkPostParams($arrPostParams, $arrErrorList, $strFormType);
                    if(!empty($arrErrorList))
                    {
                        $intJumpToAshw002 = 0;
                    }
                    else
                    {
                        $this->transaction(function () use ($objDao, $arrPostParams) {
                            if(!$objDao->updateSeikyusyoHakko($arrPostParams))
                            {
                                $arrErrorList['area'][] = "データを登録できませんでした";
                                $intJumpToAshw002 = 0;
                            }
                        }, $objDao->getConnectionNo());

                    }
                    $this->arrErrorList = $arrErrorList;
                    $arrDataParams = $arrPostParams;
                    //階層1CDを抽出
                    if(empty($arrPostParams['sel_Uketori']))
                    {
                        $arrDataParams['sel_Uketori'] = "";
                    }
                    else
                    {
                        $arrDataParams['sel_Uketori'] = explode(',',$arrPostParams['sel_Uketori'])[0];
                    }

                    break;
            }
            $arrErrorList = $this->arrErrorList;
        }

        $this->set(compact('arrDataParams', 'arrErrorList', 'arrUketoriList', 'arrSyoshikiList', 'intJumpToAshw002', 'arrHandoverListSearchParams'));
    }

    /**
     * バリデーションチェック
     *
     * @param array $arrPostParams フォームデータ配列(前画面からPOSTされた内容)
     * @param array $arrErrorList エラーリスト
     * @param string $strFormType
     * @return array $arrErrorList エラーリスト
     */
    private function checkPostParams(array $arrPostParams, array $arrErrorList, string $strFormType): array
    {
        //必須入力チェック
        if($arrPostParams['sel_Syoshiki'] === '')
        {
            $arrErrorList['fields']['search']['sel_Syoshiki'][] = "書式は必須入力です。";
        }
        if(empty($arrPostParams['sel_Uketori']) || $arrPostParams['sel_Uketori'] === '')
        {
            $arrErrorList['fields']['search']['sel_Uketori'][] = "受取側は必須入力です。";
        }
        if($arrPostParams['sel_seikyu_tax_unit'] === '')
        {
            $arrErrorList['fields']['search']['sel_seikyu_tax_unit'][] = "消費税計算単位は必須入力です。";
        }
        if($arrPostParams['sel_seikyu_pattern'] === '')
        {
            $arrErrorList['fields']['search']['sel_seikyu_pattern'][] = "請求書出力パターンは必須入力です。";
        }
        if($arrPostParams['sel_zei_calc_kb'] === '')
        {
            $arrErrorList['fields']['search']['sel_zei_calc_kb'][] = "消費税計算区分は必須入力です。";
        }
        if($arrPostParams['sel_zei_marume_kb'] === '')
        {
            $arrErrorList['fields']['search']['sel_zei_marume_kb'][] = "消費税丸め単位は必須入力です。";
        }
        if($arrPostParams['sel_zei_hasu_kb'] === '')
        {
            $arrErrorList['fields']['search']['sel_zei_hasu_kb'][] = "消費税端数処理は必須入力です。";
        }

        //数値チェック
        if(!empty($arrPostParams['txt_shimebi']))
        {
            if(!is_numeric($arrPostParams['txt_shimebi']))
            {
                $arrErrorList['fields']['search']['txt_shimebi'][] = "締日は2桁の半角数字で入力してください。";
            }
        }
        if(!empty($arrPostParams['txt_nyukin_site_dt']))
        {
            if(!is_numeric($arrPostParams['txt_nyukin_site_dt']))
            {
                $arrErrorList['fields']['search']['txt_nyukin_site_dt'][] = "入金サイト（日付）は2桁の半角数字で入力してください。";
            }
        }

        //重複チェック
        if($strFormType === 'insert' && empty($arrErrorList)){
            $objDao = new Ashw003Dao($this);
            if(!$objDao ->checkDupe($arrPostParams)){
                $arrErrorList['area'][] = "既に存在するデータです。";
            }
        }

        return $arrErrorList;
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
