<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Seikyu;

//インポート
use App\Controller\Food\BaseAspitSeikyuController;
use App\Controller\Food\Seikyu\Dao\Asuw004Dao;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\Food\Seikyu\ModuleKind;

/**
 * 承認フローマスタ一覧
 *
 * @category Controller
 * @version  Rev 0.0.1   作成 by 金城栄志郎
 */
class Asuw004Controller extends BaseAspitSeikyuController
{
    /** 画面Revision。 */
    const REVISION = '22.3.10';

    /** @var string FCMode。 */
    private $fcMode = NULL;
    /** @var string 閉店基点日。 */
    private $baseDate = NULL;

    //エラー情報：他メソッドと連携用にクラスで定義
    private $arrErrorList = [
        'area' => [], //相関エラー：画面上部で出すエラー
        'fields' => [], //各項目（単項目）エラー：各項目で出すエラー '[search|insert]''[フィールド名]' => ['エラーメッセージ'[, 'エラーメッセージ']...],
    ];

    /**
     * M_承認ﾌﾛｰ条件設定　一覧
     */
    public function index()
    {
        //オペレーションログ　規定
        $this->logger->operation('ASUW004画面初期表示');

        //規定
        parent::initializeForIndexPage(10002, 0);

        $objDao = new Asuw004Dao($this);

        // 承認フロー条件設定マスタ　データ取得
        $arrShoninFlowJoukenData = [];
        $arrShoninFlowJoukenData = $objDao->getShoninFlowJouken();

        $blnShoninFlowJoukenData = $objDao->chkRouteBasic();

        // 発行種別
        $arrShubetsu = [
            ModuleKind::HAKKOU => '発行元',
            ModuleKind::UKETORI => '受取先',
        ];

        // 成功リスト
        $arrSuccessList = array();

        // 受取先企業CD取得
        $arrHakkoKigyoData = $objDao->getKigyoData();
        // 自企業の情報
        $arrMyKigyoData = $objDao->getMyKigyoData();
        // 承認ルートマスタ　データ取得
        $arrShoninRoute = $objDao->getShoninRoute();

        // 全ての条件に当てはまらない場合の承認ﾙｰﾄID
        if($arrShoninRoute) {
            $strRouteBasic = $objDao->getRouteBasic();
        }else {
            $strRouteBasic = 1;
        }

        // 受取先店舗CD取得
        $arrTempo = $objDao->getTempoData();
        $arrMyTempo = $objDao->getMyTempoData();
        $arrHakkoTempoData = [];
        foreach($arrTempo as $array) {
            $arrHakkoTempoData[$array['階層1CD']][$array['階層2CD']] = $array['名称'];
        }
        $arrMyTempoData = [];
        foreach($arrMyTempo as $array) {
            $arrMyTempoData[$array['階層1CD']][$array['階層2CD']] = $array['名称'];
        }
        $arrHakkoTempoData = $arrMyTempoData + $arrHakkoTempoData;

        $arrKigyoTempo = [];
        foreach($arrTempo as $array) {
            $arrKigyoTempo[$array['階層1CD']][$array['階層2CD']] = $array['階層2CD'];
        }
        $arrMyKigyoTempo = [];
        foreach($arrMyTempo as $array) {
            $arrMyKigyoTempo[$array['階層1CD']][$array['階層2CD']] = $array['階層2CD'];
        }
        $arrKigyoTempo = $arrMyKigyoTempo + $arrKigyoTempo;


        $arrHakkoBumonData = [];
        if($arrKigyoTempo) {
            // 受取先部門CD
            $arrBumon = $objDao->getBumonData();
            foreach($arrBumon as $array) {
                $arrHakkoBumonData[$array['階層1CD']][$array['階層2CD']][$array['階層3CD']] = $array['名称'];
            }
        }
        $arrMyBumonData = [];
        if($arrMyKigyoTempo) {
            // 発行元部門CD
            $arrMyBumon = $objDao->getMyBumonData();
            foreach($arrMyBumon as $array) {
                $arrMyBumonData[$array['階層1CD']][$array['階層2CD']][$array['階層3CD']] = $array['名称'];
            }
        }
        $arrHakkoBumonData = $arrMyBumonData + $arrHakkoBumonData;

        //エラーリスト：クラスで定義した変数をセット
        $arrErrorList = $this->arrErrorList;
        $blnErrorFlg = false;

        //リクエスト取得：リクエストが無い場合は初期設定としてデータを取得しない
        if ($this->request->is('post'))
        {
            $arrPostParams = $this->request->getData();
            $strFormType = (empty($arrPostParams['strFormType']) ? "": $arrPostParams['strFormType']);
            switch($strFormType)
            {
                case 'insert': //登録
                    $blnErrorFlg = $this->transaction(function () use ($arrPostParams, $blnErrorFlg) {
                        if($this->insertShouninJouken($arrPostParams))
                        {
                            $blnErrorFlg = true;
                        }
                        return $blnErrorFlg;
                    }, $objDao->getConnectionNo());
                    if($blnErrorFlg){
                        $arrErrorList = $this->arrErrorList;
                    } else {
                        //View用変数を渡す
                        $arrShoninFlowJoukenData = $objDao->getShoninFlowJouken();
                        $strRouteBasic = $objDao->getRouteBasic();
                        $arrSuccessList[] = "データを更新しました";
                    }
                    break;
                case 'delete': //削除
                    $blnErrorFlg = $this->transaction(function () use ($arrPostParams, $blnErrorFlg) {
                        if($this->delteShouninData($arrPostParams))
                        {
                            $blnErrorFlg = true;
                        }
                        return $blnErrorFlg;
                    }, $objDao->getConnectionNo());
                    if($blnErrorFlg){
                        $arrErrorList = $this->arrErrorList;
                    }else {
                        //View用変数を渡す
                        $arrShoninFlowJoukenData = $objDao->getShoninFlowJouken();
                        // 承認ルートマスタ　データ取得
                        $arrShoninRoute = $objDao->getShoninRoute();
                        // 全ての条件に当てはまらない場合の承認ﾙｰﾄID
                        if($arrShoninRoute) {
                            $strRouteBasic = $objDao->getRouteBasic();
                        }else {
                            $strRouteBasic = 1;
                        }
                        $arrSuccessList[] = "データを更新しました";
                    }
                    break;
                default:
                    $arrErrorList = $this->arrErrorList;
            }

        }
        //View用変数を渡す
        $this->set(compact('arrShoninFlowJoukenData', 'arrSuccessList', 'arrErrorList', 'arrShoninRoute',
            'arrHakkoTempoData', 'arrHakkoBumonData', 'arrShubetsu', 'arrHakkoKigyoData', 'strRouteBasic', 'arrMyKigyoData', 'blnShoninFlowJoukenData'
        ));
    }

    /**
     * 「M_承認条件」データ登録処理
     *
     * @param array $arrPostParams ポストデータ配列
     * @return bool true/エラーあり、false/登録成功
     */
    private function insertShouninJouken(array $arrPostParams): bool
    {
        //オペレーションログ
        $this->logger->operation('ASUW004/insert 「M_承認ﾌﾛｰ条件設定」データ登録処理');

        $objDao = new Asuw004Dao($this);

        //エラーリスト：クラスで定義した変数をセット
        $arrErrorList = $this->arrErrorList;

        //M_承認ﾌﾛｰ条件設定 登録
        $i = 0;
        $arrInsertData = [];
        $strRouteNameBasic = $arrPostParams['sel_RouteNameBasic'];
        $intNumberOfLine = (int)$arrPostParams['number_of_line'];
        array_shift($arrPostParams);
        array_shift($arrPostParams);
        array_shift($arrPostParams);
        $strLastKey = '';
        for ($i=0; $i < $intNumberOfLine; $i++) {
            $strFirstKey = array_key_first($arrPostParams);
            $intNum = (int)ltrim($strFirstKey, 'sel_Shubetsu');

            $arrInsertData[$i] = [
                'sel_Shubetsu' => $arrPostParams['sel_Shubetsu'.$intNum],
                'sel_Kigyo' => $arrPostParams['sel_Kigyo'.$intNum],
                'sel_Tempo' => $arrPostParams['sel_Tempo'.$intNum],
                'sel_Bumon' => $arrPostParams['sel_Bumon'.$intNum],
                'sel_RouteName' => $arrPostParams['sel_RouteName'.$intNum],
                'sel_Hyouka' => (string)($i+1),
                'sel_UketoriRiyouKbn' => (int) $arrPostParams['sel_Shubetsu'.$intNum] === ModuleKind::HAKKOU ?
                    $objDao->getUketoriKigyoKubun($arrPostParams, $intNum) :
                    $this->getAspitSession()->workSeikyuUserType()
            ];

            array_shift($arrPostParams);
            array_shift($arrPostParams);
            array_shift($arrPostParams);
            array_shift($arrPostParams);
            array_shift($arrPostParams);
            $strLastKey = (string)($i+2);
        }

        // DELETE実行
        if(!$objDao->deleteShouninJouken())
        {
            $arrErrorList['area'][] = "登録に失敗しました。";
            $this->arrErrorList = $arrErrorList;
            return true;
        }
        // INSERT実行
        foreach($arrInsertData as $array) {
            if(!$objDao->insertShouninJouken($array))
            {
                $arrErrorList['area'][] = "登録に失敗しました。";
                $this->arrErrorList = $arrErrorList;
                return true;
            }
        }

        if(!$objDao->insertShouninJoukenBasic($strLastKey, $strRouteNameBasic))
        {
            $arrErrorList['area'][] = "登録に失敗しました。";
            $this->arrErrorList = $arrErrorList;
            return true;
        }
        return false;
    }

    /**
     * 「M_承認条件」データ削除処理
     *
     * @param array $arrPostParams ポストデータ配列
     * @return bool true/エラーあり、false/登録成功
     */
    private function delteShouninData(array $arrPostParams): bool
    {

        //オペレーションログ
        $this->logger->operation('ASUW004/delete 「M_承認ﾌﾛｰ条件設定」データ削除処理');

        $objDao = new Asuw004Dao($this);
        $strRouteNameBasic = $arrPostParams['sel_RouteNameBasic'];

        //エラーリスト：クラスで定義した変数をセット
        $arrErrorList = $this->arrErrorList;

        // 承認ﾌﾛｰ条件設定マスタのデータDELETE実行
        if($objDao->deleteAllShouninJouken($strRouteNameBasic))
        {
            $arrErrorList['area'][] = "削除に失敗しました。";
            $this->arrErrorList = $arrErrorList;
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
        //    $thf020objDao = new Thf020Dao($this);
        //    $this->baseDate = $thf020objDao->selectHacchuSouteiDate();
            $this->baseDate = "a";
        }
        return $this->baseDate;
    }

}
