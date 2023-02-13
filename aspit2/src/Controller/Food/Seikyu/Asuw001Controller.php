<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Seikyu;

//インポート
use Cake\Event\Event;
use App\Controller\Food\BaseAspitSeikyuController;
use App\Controller\Food\Seikyu\Dao\Asuw001Dao;
use App\Common\Enum\Food\TenpoKubun;

/**
 * 請求書受取基本設定マスタ一覧
 *
 * @category Controller
 * @version  Rev 0.0.1   作成 by 野島
 */
class Asuw001Controller extends BaseAspitSeikyuController
{
    /** 画面Revision */
    const REVISION = '22.3.10';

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

    private $arrSyoninFlowParams = [
        0 => '利用しない',
        1 => '利用する'
    ];

    /**
     * 請求書受取基本設定表示
     */
    public function index()
    {
        // オペレーションログ　規定
        $this->logger->operation('ASUW001画面初期表示');

        // 規定
        parent::initializeForIndexPage(10002, 0);

        // 成功リスト
        $arrSuccessList = array();

        $objDao = new Asuw001Dao($this);
        $arrDataParams = $objDao->getSeikyusyoUketoriKihon();   // 請求受取基本マスタ取得

        if( !empty($arrDataParams) ){
            $arrDataParams['sel_syonin_flow'] = 0;
            if( $arrDataParams[0]['承認ﾌﾛｰ'] === "利用する"){
                $arrDataParams['sel_syonin_flow'] = 1;
            }
        } else {
            $arrDataParams['sel_syonin_flow'] = 0;
        }

        // リクエスト取得：リクエストが無い場合は初期設定としてデータを取得しない
        if( $this->request->is('post')) {
            $arrPostParams = $this->request->getData();

            // 承認ﾌﾛｰ利用有無が選択中の時のみ処理
            if( $arrPostParams['sel_syonin_flow'] !== "" ){
                $intSelSyoninFlow = (int)$arrPostParams['sel_syonin_flow'];

                if( empty($arrDataParams) ){
                    $objDao->insertSeikyusyoUketoriKihon( $intSelSyoninFlow );

                } else {
                    $objDao->updateSeikyusyoUketoriKihon( $intSelSyoninFlow );

                }
                $arrDataParams['sel_syonin_flow'] = $intSelSyoninFlow;
                $arrSuccessList[] = "登録しました";

            } else {
                $arrErrorList['fields']['search']['sel_syonin_flow'][] = "承認ﾌﾛｰ機能利用が未選択です";
            }

        } else {
            $arrErrorList = $this->arrErrorList;

        }
        // 検索項目：クラスで定義した変数をセット
        $headerTitle = "請求書基本受取設定"; // タイトル
        $headerLink = "up"; // タイトルリンク top、またはup

        $arrSyoninFlowList = $this->arrSyoninFlowParams;
        $this->set(compact('arrDataParams', 'arrSyoninFlowList', 'arrSuccessList', 'arrErrorList'));
        $this->set(compact('headerTitle', 'headerLink'));
    }

    // ↓以下の３つは各画面で個別に実装する事

    /**
     * FCModeの返却。
     *
     * @return string FCMode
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
            //・発注想定日を基点日とする
        //    $thf020dao = new Thf020Dao($this);
        //    $this->baseDate = $thf020dao->selectHacchuSouteiDate();
            $this->baseDate = "a";
        }
        return $this->baseDate;
    }

}
