<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Seikyu;

//インポート
use App\Controller\Food\BaseAspitSeikyuController;
use App\Controller\Food\Seikyu\Dao\Asuw005Dao;
use App\Common\Enum\Food\TenpoKubun;

/**
 * 承認ルートマスタ設定
 *
 * @category Controller
 * @version  Rev 0.0.1   作成 by 金城栄志郎
 */
class Asuw005Controller extends BaseAspitSeikyuController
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

    //データパラム
    private $arrDataParams = [];

    /**
     * 承認ルートマスタ設定
     */
    public function index()
    {
        //オペレーションログ　規定
        $this->logger->operation('ASHW007画面初期表示');

        //規定
        parent::initializeForIndexPage(10002, 0);


        $objDao = new Asuw005Dao($this);
        //エラーリスト：クラスで定義した変数をセット
        $arrErrorList = $this->arrErrorList;
        $arrDataParams = $this->arrDataParams;
        // 承認者リスト
        $arrShouninsha1 = [
            "0" => "未設定",
        ];
        $arrShouninsha2 = $objDao->getShouninUserData();
        $arrShouninsha = $arrShouninsha1 + $arrShouninsha2;

        // 成功リスト
        $arrSuccessList = array();

        //リクエスト取得：リクエストが無い場合は初期設定としてデータを取得しない
        if ($this->request->is('post'))
        {
            $arrPostParams = $this->request->getData();
            $strFormType = (empty($arrPostParams['strFormType']) ? "": $arrPostParams['strFormType']);
            $strStatus = $arrPostParams['state'];
            switch($strFormType)
            {
                case 'insert': //登録
                    switch($strStatus)
                    {
                        case 'new': //新規登録
                            if($this->insertShouninRoute($arrPostParams))
                            {
                                $arrErrorList = $this->arrErrorList;
                                //View用変数を渡す
                                $arrDataParams = $arrPostParams;
                            }
                            else
                            {
                                $arrSuccessList[] = "データを登録しました";
                            }
                            break;

                        case 'add': //追加
                            if($this->addShouninRoute($arrPostParams))
                            {
                                $arrErrorList = $this->arrErrorList;
                                //View用変数を渡す
                                $arrDataParams = $arrPostParams;
                            }
                            else
                            {
                                $arrSuccessList[] = "データを登録しました";
                            }
                            break;

                        case 'update': //更新
                            if($this->updateShouninRoute($arrPostParams))
                            {
                                $arrErrorList = $this->arrErrorList;
                                //View用変数を渡す
                                $arrDataParams = $arrPostParams;
                            }
                            else
                            {
                                //View用変数を渡す
                                $arrDataParams = $arrPostParams;
                                $arrSuccessList[] = "データを登録しました";
                            }
                            break;
                    }
                    break;

                default:
                    if($strStatus === 'update')
                    {
                        $intRouteId = (int)$arrPostParams['routeid'];
                        // 承認ﾙｰﾄデータ取得
                        $arrDataParams = $objDao->getShoninRoute($intRouteId);
                        $arrDataParams = $arrDataParams[0];
                    }

                    $arrErrorList = $this->arrErrorList;
            }
        }
        //View用変数を渡す
        $this->set(compact('arrShouninsha', 'arrDataParams', 'arrSuccessList', 'arrErrorList'));
    }

    /**
     * 「M_承認ﾙｰﾄ」データ登録処理
     *
     * @param array $arrPostParams ポストデータ配列
     * @return bool true/エラーあり、false/登録成功
     */
    private function insertShouninRoute(array $arrPostParams): bool
    {
        //オペレーションログ
        $this->logger->operation('ASHW007/insert 「M_承認ﾙｰﾄ」データ登録処理');

        $objDao = new Asuw005Dao($this);

        //エラー
        $bolErrorFlg = false;
        $arrErrorList = $this->arrErrorList;

        //データフォーム
        //承認フロー名 txt_ShouninFlowName
        if(empty($arrPostParams['txt_ShouninFlowName']))
        {
            $arrErrorList['fields']['insert']['txt_ShouninFlowName'][] = "入力してください。";
            $bolErrorFlg = true;
        }
        //承認者1 txt_Shouninsha1
        if($arrPostParams['sel_Shouninsha1'] === "0")
        {
            $arrErrorList['fields']['insert']['sel_Shouninsha1'][] = "選択してください。";
            $bolErrorFlg = true;
        }
        //承認者2 txt_Shouninsha3
        if($arrPostParams['sel_Shouninsha2'] === "0")
        {
            if($arrPostParams['sel_Shouninsha3'] !== "0") {
                $arrErrorList['fields']['insert']['sel_Shouninsha3'][] = "承認者2を選択してください。";
                $bolErrorFlg = true;
            }
            if($arrPostParams['sel_Shouninsha4'] !== "0") {
                $arrErrorList['fields']['insert']['sel_Shouninsha4'][] = "承認者2を選択してください。";
                $bolErrorFlg = true;
            }
            if($arrPostParams['sel_Shouninsha5'] !== "0") {
                $arrErrorList['fields']['insert']['sel_Shouninsha5'][] = "承認者2を選択してください。";
                $bolErrorFlg = true;
            }
        }
        //承認者3 txt_Shouninsha3
        if($arrPostParams['sel_Shouninsha2'] !== "0" && $arrPostParams['sel_Shouninsha3'] === "0")
        {

            if($arrPostParams['sel_Shouninsha4'] !== "0") {
                $arrErrorList['fields']['insert']['sel_Shouninsha4'][] = "承認者3を選択してください。";
                $bolErrorFlg = true;
            }
            if($arrPostParams['sel_Shouninsha5'] !== "0") {
                $arrErrorList['fields']['insert']['sel_Shouninsha5'][] = "承認者3を選択してください。";
                $bolErrorFlg = true;
            }
        }
        //承認者4 txt_Shouninsha4
        if($arrPostParams['sel_Shouninsha2'] !== "0" && $arrPostParams['sel_Shouninsha3'] !== "0" && $arrPostParams['sel_Shouninsha4'] === "0")
        {
            if($arrPostParams['sel_Shouninsha5'] !== "0") {
                $arrErrorList['fields']['insert']['sel_Shouninsha5'][] = "承認者4を選択してください。";
                $bolErrorFlg = true;
            }
        }

        //エラーならtrueを返す
        if($bolErrorFlg)
        {
            $this->arrErrorList = $arrErrorList;
            return true;

        }
        //M_承認ﾙｰﾄ 登録
        if(!$objDao->insertShouninRoute($arrPostParams))
        {
            $arrErrorList['area'][] = "登録に失敗しました。";
            $this->arrErrorList = $arrErrorList;
            return true;

        }
        //新規登録のﾙｰﾄID取得
        $strInsertRouteId = $objDao->getinsertRouteId();

        //M_承認ﾌﾛｰ条件設定 登録
        if(!$objDao->insertShouninBasic($strInsertRouteId))
        {
            $arrErrorList['area'][] = "登録に失敗しました。";
            $this->arrErrorList = $arrErrorList;
            return true;
        }

        //M_承認ﾌﾛｰ条件設定 登録
        if(!$objDao->insertShouninJouken($strInsertRouteId))
        {
            $arrErrorList['area'][] = "登録に失敗しました。";
            $this->arrErrorList = $arrErrorList;
            return true;
        }

        return false;
    }

    /**
     * 「M_承認ﾙｰﾄ」データ更新処理
     *
     * @param array $arrPostParams ポストデータ配列
     * @return bool true/エラーあり、false/登録成功
     */
    private function updateShouninRoute(array $arrPostParams): bool
    {
        //オペレーションログ
        $this->logger->operation('ASHW007/update 「M_承認ﾙｰﾄ」データ更新処理');

        $objDao = new Asuw005Dao($this);

        //エラー
        $bolErrorFlg = false;
        $arrErrorList = $this->arrErrorList;

        //データフォーム
        //承認フロー名 txt_ShouninFlowName
        if(empty($arrPostParams['txt_ShouninFlowName']))
        {
            $arrErrorList['fields']['insert']['txt_ShouninFlowName'][] = "入力してください。";
            $bolErrorFlg = true;
        }
        //承認者1 txt_Shouninsha1
        if($arrPostParams['sel_Shouninsha1'] === "0")
        {
            $arrErrorList['fields']['insert']['sel_Shouninsha1'][] = "選択してください。";
            $bolErrorFlg = true;
        }
        //承認者2 txt_Shouninsha3
        if($arrPostParams['sel_Shouninsha2'] === "0")
        {
            if($arrPostParams['sel_Shouninsha3'] !== "0") {
                $arrErrorList['fields']['insert']['sel_Shouninsha3'][] = "承認者2を選択してください。";
                $bolErrorFlg = true;
            }
            if($arrPostParams['sel_Shouninsha4'] !== "0") {
                $arrErrorList['fields']['insert']['sel_Shouninsha4'][] = "承認者2を選択してください。";
                $bolErrorFlg = true;
            }
            if($arrPostParams['sel_Shouninsha5'] !== "0") {
                $arrErrorList['fields']['insert']['sel_Shouninsha5'][] = "承認者2を選択してください。";
                $bolErrorFlg = true;
            }
        }
        //承認者3 txt_Shouninsha3
        if($arrPostParams['sel_Shouninsha2'] !== "0" && $arrPostParams['sel_Shouninsha3'] === "0")
        {

            if($arrPostParams['sel_Shouninsha4'] !== "0") {
                $arrErrorList['fields']['insert']['sel_Shouninsha4'][] = "承認者3を選択してください。";
                $bolErrorFlg = true;
            }
            if($arrPostParams['sel_Shouninsha5'] !== "0") {
                $arrErrorList['fields']['insert']['sel_Shouninsha5'][] = "承認者3を選択してください。";
                $bolErrorFlg = true;
            }
        }
        //承認者4 txt_Shouninsha4
        if($arrPostParams['sel_Shouninsha2'] !== "0" && $arrPostParams['sel_Shouninsha3'] !== "0" && $arrPostParams['sel_Shouninsha4'] === "0")
        {
            if($arrPostParams['sel_Shouninsha5'] !== "0") {
                $arrErrorList['fields']['insert']['sel_Shouninsha5'][] = "承認者4を選択してください。";
                $bolErrorFlg = true;
            }
        }

        //エラーならtrueを返す
        if($bolErrorFlg)
        {
            $this->arrErrorList = $arrErrorList;
            return true;
        }

        //M_承認ﾙｰﾄ 登録
        if(!$objDao->updateShouninRoute($arrPostParams))
        {
            $arrErrorList['area'][] = "登録に失敗しました。";
            $this->arrErrorList = $arrErrorList;
            return true;
        }

        return false;
    }

    /**
     * 「M_承認ﾙｰﾄ」データ追加登録処理
     *
     * @param array $arrPostParams ポストデータ配列
     * @return bool true/エラーあり、false/登録成功
     */
    private function addShouninRoute(array $arrPostParams): bool
    {
        //オペレーションログ
        $this->logger->operation('ASHW007/add 「M_承認ﾙｰﾄ」データ追加登録処理');

        $objDao = new Asuw005Dao($this);

        //エラー
        $bolErrorFlg = false;
        $arrErrorList = $this->arrErrorList;


        //データフォーム
        //承認フロー名 txt_ShouninFlowName
        if(empty($arrPostParams['txt_ShouninFlowName']))
        {
            $arrErrorList['fields']['insert']['txt_ShouninFlowName'][] = "入力してください。";
            $bolErrorFlg = true;
        }
        //承認者1 txt_Shouninsha1
        if($arrPostParams['sel_Shouninsha1'] === "0")
        {
            $arrErrorList['fields']['insert']['sel_Shouninsha1'][] = "選択してください。";
            $bolErrorFlg = true;
        }
        //承認者2 txt_Shouninsha3
        if($arrPostParams['sel_Shouninsha2'] === "0")
        {
            if($arrPostParams['sel_Shouninsha3'] !== "0") {
                $arrErrorList['fields']['insert']['sel_Shouninsha3'][] = "承認者2を選択してください。";
                $bolErrorFlg = true;
            }
            if($arrPostParams['sel_Shouninsha4'] !== "0") {
                $arrErrorList['fields']['insert']['sel_Shouninsha4'][] = "承認者2を選択してください。";
                $bolErrorFlg = true;
            }
            if($arrPostParams['sel_Shouninsha5'] !== "0") {
                $arrErrorList['fields']['insert']['sel_Shouninsha5'][] = "承認者2を選択してください。";
                $bolErrorFlg = true;
            }
        }
        //承認者3 txt_Shouninsha3
        if($arrPostParams['sel_Shouninsha2'] !== "0" && $arrPostParams['sel_Shouninsha3'] === "0")
        {

            if($arrPostParams['sel_Shouninsha4'] !== "0") {
                $arrErrorList['fields']['insert']['sel_Shouninsha4'][] = "承認者3を選択してください。";
                $bolErrorFlg = true;
            }
            if($arrPostParams['sel_Shouninsha5'] !== "0") {
                $arrErrorList['fields']['insert']['sel_Shouninsha5'][] = "承認者3を選択してください。";
                $bolErrorFlg = true;
            }
        }
        //承認者4 txt_Shouninsha4
        if($arrPostParams['sel_Shouninsha2'] !== "0" && $arrPostParams['sel_Shouninsha3'] !== "0" && $arrPostParams['sel_Shouninsha4'] === "0")
        {
            if($arrPostParams['sel_Shouninsha5'] !== "0") {
                $arrErrorList['fields']['insert']['sel_Shouninsha5'][] = "承認者4を選択してください。";
                $bolErrorFlg = true;
            }
        }

        //エラーならtrueを返す
        if($bolErrorFlg)
        {
            $this->arrErrorList = $arrErrorList;
            return true;

        }

        //M_承認ﾙｰﾄ 登録
        if(!$objDao->insertShouninRoute($arrPostParams))
        {
            $arrErrorList['area'][] = "登録に失敗しました。";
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
