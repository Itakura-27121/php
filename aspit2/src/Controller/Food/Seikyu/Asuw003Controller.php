<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Seikyu;

// インポート
use Cake\Event\Event;
use App\Common\Enum\ConnectionNo;
use App\Controller\Food\BaseAspitSeikyuController;
use App\Controller\Food\Seikyu\Dao\Asuw003Dao;
use App\Common\Dao\Food\Seikyu\ParameterDao;
use App\Common\Item\PagingItem;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitException;

/**
 * 請求書受取個別設定マスタ詳細
 *
 * @category Controller
 * @version  Rev 0.0.1   作成 by 野島
 */
class Asuw003Controller extends BaseAspitSeikyuController
{
    /** 画面Revision。 */
    const REVISION = '22.3.10';

    /** @var string FCMode。 */
    private $fcMode = NULL;
    /** @var string 閉店基点日。 */
    private $baseDate = NULL;

    // エラー情報：他メソッドと連携用にクラスで定義
    private $arrErrorList = [
        //＊TODO）エラーを表示場所で分ける
        //'area' => [], //エラーエリアで出すエラー
        //'fields' => [], //各項目（単項目）エラー '[フィールド名]' => ['エラーメッセージ'[, 'エラーメッセージ']...],
    ];

    // 入力項目：他メソッドと連携用にクラスで定義
    private $arrDataParams = [
        'form_type' => '', //新規登録⇒insert 更新⇒update
        'sel_DispNum' => 1, //ここはフォーム用にIDをセット　$pagingData->limitに値をセット
        'txt_mailaddress_1' => '',
        'txt_mailaddress_2' => '',
        'txt_mailaddress_3' => '',
        'txt_mailaddress_4' => '',
        'txt_mailaddress_5' => '',
        'sel_syonin_flow' => 0
    ];

    private $arrSyoninFlowParams = [
        0 => '利用しない',
        1 => '利用する'
    ];

    /**
     * 請求詳細表示
     */
    public function index()
    {
        // オペレーションログ　規定
        $this->logger->operation('ASUW003画面初期表示');

        // 規定
        parent::initializeForIndexPage(10002, 0);


        if( !$this->request->is('post') ){
            return $this->redirect(
                ['controller' => 'Asuw002', 'action' => 'index']
            );
            exit();
        }

        // 検索項目取得
        $objDao = new Asuw003Dao($this);

        // エラーリスト：クラスで定義した変数をセット
        $arrErrorList = $this->arrErrorList;

        // 登録完了フラグ
        $blnComplete = 0;

        // リクエスト取得
        if( $this->request->is('post') ){
            $arrPostParams = $this->request->getData();
            $blnSuccses = true;

            $objKaisou1Data = $objDao->getSeikyuKaisou1Data((int)$arrPostParams['riyousyaKubun'], (int)$arrPostParams['kaisou1CD']);

            if( empty($objKaisou1Data) ){
                return $this->redirect(
                    ['controller' => 'Asuw002', 'action' => 'index']
                );
                exit();
            }
            $strKaisou1Name = $objKaisou1Data[0]['名称'];

            // 請求書受取個別設定マスタ取得
            $seikyuUketoriKobetsu = $objDao->getSeikyuUketoriKobetsu((int)$arrPostParams['riyousyaKubun'], (int)$arrPostParams['kaisou1CD']);
            
            if( !isset($arrPostParams['registFlg']) ){
                if( !empty($seikyuUketoriKobetsu) ){
                    $arrPostParams['sel_syonin_flow'] = (int)$seikyuUketoriKobetsu[0]['承認ﾌﾛｰ利用有無'];
                    $arrPostParams['txt_mailaddress_1'] = $seikyuUketoriKobetsu[0]['ﾒｰﾙｱﾄﾞﾚｽ1'];
                    $arrPostParams['txt_mailaddress_2'] = $seikyuUketoriKobetsu[0]['ﾒｰﾙｱﾄﾞﾚｽ2'];
                    $arrPostParams['txt_mailaddress_3'] = $seikyuUketoriKobetsu[0]['ﾒｰﾙｱﾄﾞﾚｽ3'];
                    $arrPostParams['txt_mailaddress_4'] = $seikyuUketoriKobetsu[0]['ﾒｰﾙｱﾄﾞﾚｽ4'];
                    $arrPostParams['txt_mailaddress_5'] = $seikyuUketoriKobetsu[0]['ﾒｰﾙｱﾄﾞﾚｽ5'];
                }
            }

            // 登録ボタンが押されている
            if( isset($arrPostParams['registFlg']) && $arrPostParams['registFlg'] === '1' ){
                // バリデーションチェック
                // 承認ﾌﾛｰ利用フラグ
                if( $arrPostParams['sel_syonin_flow'] === ""){
                    $blnSuccses = false;
                    $arrErrorList['fields']['search']['sel_syonin_flow'][] = "承認ﾌﾛｰ機能利用が未選択です";
                }
                // メールアドレス1
                if( $arrPostParams['txt_mailaddress_1'] !== "" ){
                    if( !preg_match("/^([a-zA-Z0-9])+([a-zA-Z0-9\._-])*@([a-zA-Z0-9_-])+([a-zA-Z0-9\._-]+)+$/", $arrPostParams['txt_mailaddress_1'])) {
                        $blnSuccses = false;
                        $arrErrorList['fields']['search']['txt_mailaddress_1'][] = "メールアドレスの形式が不正です";
                    }
                }
                // メールアドレス2
                if( $arrPostParams['txt_mailaddress_2'] !== "" ){
                    if( !preg_match("/^([a-zA-Z0-9])+([a-zA-Z0-9\._-])*@([a-zA-Z0-9_-])+([a-zA-Z0-9\._-]+)+$/", $arrPostParams['txt_mailaddress_2'])) {
                        $blnSuccses = false;
                        $arrErrorList['fields']['search']['txt_mailaddress_2'][] = "メールアドレスの形式が不正です";
                    }
                }
                // メールアドレス3
                if( $arrPostParams['txt_mailaddress_3'] !== "" ){
                    if( !preg_match("/^([a-zA-Z0-9])+([a-zA-Z0-9\._-])*@([a-zA-Z0-9_-])+([a-zA-Z0-9\._-]+)+$/", $arrPostParams['txt_mailaddress_3'])) {
                        $blnSuccses = false;
                        $arrErrorList['fields']['search']['txt_mailaddress_3'][] = "メールアドレスの形式が不正です";
                    }
                }
                // メールアドレス4
                if( $arrPostParams['txt_mailaddress_4'] !== "" ){
                    if( !preg_match("/^([a-zA-Z0-9])+([a-zA-Z0-9\._-])*@([a-zA-Z0-9_-])+([a-zA-Z0-9\._-]+)+$/", $arrPostParams['txt_mailaddress_4'])) {
                        $blnSuccses = false;
                        $arrErrorList['fields']['search']['txt_mailaddress_4'][] = "メールアドレスの形式が不正です";
                    }
                }
                // メールアドレス5
                if( $arrPostParams['txt_mailaddress_5'] !== "" ){
                    if( !preg_match("/^([a-zA-Z0-9])+([a-zA-Z0-9\._-])*@([a-zA-Z0-9_-])+([a-zA-Z0-9\._-]+)+$/", $arrPostParams['txt_mailaddress_5'])) {
                        $blnSuccses = false;
                        $arrErrorList['fields']['search']['txt_mailaddress_5'][] = "メールアドレスの形式が不正です";
                    }
                }

                if( $blnSuccses ){
                    if( empty($seikyuUketoriKobetsu) ){ // insert
                        $ret = $objDao->insertSeikyusyoUketori($arrPostParams);

                    } else {                            // update
                        $ret = $objDao->updateSeikyusyoUketori($arrPostParams);
                    }

                    if( $blnSuccses ){
                        $blnComplete = 1;
                    }
                }
            } 

            if( !isset($arrPostParams['registFlg']) ){
                $arrDataParams = $this->arrDataParams;

            }
            foreach( $arrPostParams as $key => $val ){
                $arrDataParams[$key] = $arrPostParams[$key];
            }
        }

        $headerTitle = "請求書受取個別設定詳細"; // タイトル
        $headerLink = "up"; // タイトルリンク top、またはup

        $arrSyoninFlowList = $this->arrSyoninFlowParams;
        $this->set(compact('arrSyoninFlowList'));

        $this->set(compact('arrDataParams', 'arrErrorList', 'strKaisou1Name', 'blnComplete'));
        $this->set(compact('headerTitle', 'headerLink'));
    }

    // ↓以下の３つは各画面で個別に実装する事。

    /**
     * FCModeの返却。
     *
     * @return string FCMode
     * @see BaseAspitFoodController
     */
    public function getFCMode(): string
    {
        if( $this->fcMode === NULL ){
            $this->fcMode = $this->getFCModeByRequest();
        }
        return $this->fcMode;
    }

    /**
     * 抽出店舗区分の返却
     *
     * @return string 抽出店舗区分。
     * @see BaseAspitFoodController
     */
    public function getTenpoKubun(): string
    {
        return TenpoKubun::ALL;
    }

    /**
     * 閉店基点日の返却
     *
     * @return string 閉店基点日。
     * @throws AspitException DBエラー発生時
     * @see BaseAspitFoodController
     */
    public function getBaseDate(): string
    {
        if( $this->baseDate === NULL ){
            // ・発注想定日を基点日とする
        //    $thf020dao = new Thf020Dao($this);
        //    $this->baseDate = $thf020dao->selectHacchuSouteiDate();
            $this->baseDate = "a";
        }
        return $this->baseDate;
    }

}
