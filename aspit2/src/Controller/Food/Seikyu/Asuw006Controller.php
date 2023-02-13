<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Seikyu;

//インポート
use App\Controller\Food\BaseAspitSeikyuController;
use App\Controller\Food\Seikyu\Dao\Asuw006Dao;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\Food\Seikyu\UketoriStatus;

/**
 * 受取TOP
 *
 * URL:/aspit2/food/seikyu/asuw006/ と対応
 *
 * @category Controller
 * @version  Rev 0.0.1   作成 by 村上瑞那
 */
class Asuw006Controller extends BaseAspitSeikyuController
{
    /** 画面Revision */
    const REVISION = '22.3.10';

    /** @var string FCMode */
    private $fcMode = NULL;
    /** @var string 閉店基点日 */
    private $baseDate = NULL;

    // 検索項目：他メソッドと連携用にクラスで定義
    private $arrSearchParams = [
    ];

    // データ項目：他メソッドと連携用にクラスで定義
    private $arrDataParams = [
        'TaishoKikan_S' => '',                                      // メニューに表示する   対象期間(開始)
        'TaishoKikan_E' => '',                                      // メニューに表示する   対象期間(終了)
        'TaishoKikan' => '',                                        // メニューに表示する   対象期間
        'Count_Data_SeikyuDataStatus_Mi_NewsAll' => '0',            // メニューに表示する   データ件数(請求書状況 - 未処理 - 全量分のお知らせ)
        'Count_Data_SeikyuDataStatus_Kanryo_NewsAll' => '0',        // メニューに表示する   データ件数(請求書状況 - 確認済 - 全量分のお知らせ)
        'Count_Data_SeikyuDataStatus_Modoshi_NewsAll' => '0',       // メニューに表示する   データ件数(請求書状況 - 差戻修正中 - 全量分のお知らせ)
        'Count_Data_Syounin_Machi_NewsYou' => '0',                  // メニューに表示する   データ件数(承認状況 - 承認待ち - あなたへのお知らせ)
        'Count_Data_Syounin_Machi_NewsAll' => '0',                  // メニューに表示する   データ件数(承認状況 - 承認待ち - 全量分のお知らせ)
        'Count_Data_Syounin_Modoshi_NewsYou' => '0',                // メニューに表示する   データ件数(承認状況 - 差戻 - あなたへのお知らせ)
        'Count_Data_Syounin_Modoshi_NewsAll' => '0',                // メニューに表示する   データ件数(承認状況 - 差戻 - 全量分のお知らせ)
        'Search_Kinds_SeikyuDataStatus_Mi_NewsAll' => '0',          // 請求書状況 - 未処理 - 全量分のお知らせ検索条件
        'Search_Kinds_SeikyuDataStatus_Kanryo_NewsAll' => '0',      // 請求書状況 - 確認済 - 全量分のお知らせ検索条件
        'Search_Kinds_SeikyuDataStatus_Modoshi_NewsAll' => '0',     // 請求書状況 - 差戻修正中 - 全量分のお知らせ検索条件
        'Search_Kind_NewsYou' => '',                                // あなたへのお知らせ検索条件
        'Search_Kinds_Syounin_Machi_NewsYou' => '0',                // 承認状況 - 承認待ち - あなたへのお知らせ検索条件
        'Search_Kinds_Syounin_Machi_NewsAll' => '0',                // 承認状況 - 承認待ち - 全量分のお知らせ検索条件
        'Search_Kinds_Syounin_Modoshi_NewsYou' => '0',              // 承認状況 - 差戻 - あなたへのお知らせ検索条件
        'Search_Kinds_Syounin_Modoshi_NewsAll' => '0',              // 承認状況 - 差戻 - 全量分のお知らせ検索条件
    ];

    /**
     * 受取TOP表示
     */
    public function index()
    {
        // オペレーションログ　規定
        $this->logger->operation('Asuw006画面初期表示');

        // 規定
        parent::initializeForIndexPage(10002, 0);

        $objDao = new Asuw006Dao($this);

        // 検索項目：クラスで定義した変数をセット
        $arrSearchParams = $this->arrSearchParams;

        // データ項目：クラスで定義した変数をセット
        $arrDataParams = $this->arrDataParams;

        // メニューに表示する件数を取得
        $arrGetData = $objDao->getTaishoKikan();
        $arrDataParams['TaishoKikan_S'] = $arrGetData[0]['対象期間_開始'];
        $arrDataParams['TaishoKikan_E'] = $arrGetData[0]['対象期間_終了'];
        $arrDataParams['TaishoKikan'] = $arrDataParams['TaishoKikan_S'] ."～" .$arrDataParams['TaishoKikan_E'];

        // 全階層閲覧フラグ
        $bolAllKaisoFlg = $this->chkAuthAcl();

        // 請求書状況
        // 請求書状況－未読－全量分のお知らせ件数の取得
        $arrParams = array(UketoriStatus::UNTREATED, UketoriStatus::RELEASE_UNREAD);
        $arrGetData = $objDao->getDataCountSeikyuDataSelectUketoriStatusAll($arrSearchParams, $arrParams, $bolAllKaisoFlg);
        $arrDataParams['Count_Data_SeikyuDataStatus_Mi_NewsAll'] = $arrGetData[0]['件数'];
        $arrDataParams['Search_Kinds_SeikyuDataStatus_Mi_NewsAll'] = UketoriStatus::RELEASE_UNREAD;     // 確認状況:未読

        // 請求書状況－確認済－全量分のお知らせ
        $arrParams = array(UketoriStatus::RELEASE_READ, UketoriStatus::APPROVAL, UketoriStatus::APPROVED, UketoriStatus::SEND_BACK_UKETORI);
        $arrGetData = $objDao->getDataCountSeikyuDataSelectUketoriStatusAll($arrSearchParams, $arrParams, $bolAllKaisoFlg);
        $arrDataParams['Count_Data_SeikyuDataStatus_Kanryo_NewsAll'] = $arrGetData[0]['件数'];
        $arrDataParams['Search_Kinds_SeikyuDataStatus_Kanryo_NewsAll'] = UketoriStatus::RELEASE_READ;   // 確認状況:既読

        // 請求書状況－差戻修正中－全量分のお知らせ
        $arrParams = array(UketoriStatus::SEND_BACK_HAKKO);
        $arrGetData = $objDao->getDataCountSeikyuDataSelectUketoriStatusAll($arrSearchParams, $arrParams, $bolAllKaisoFlg);
        $arrDataParams['Count_Data_SeikyuDataStatus_Modoshi_NewsAll'] = $arrGetData[0]['件数'];
        $arrDataParams['Search_Kinds_SeikyuDataStatus_Modoshi_NewsAll'] = UketoriStatus::SEND_BACK_HAKKO;   // 確認状況:差戻(発行)

        // 承認状況－承認待ち－あなたへのお知らせ
        $arrParams = array(UketoriStatus::UNTREATED, UketoriStatus::RELEASE_UNREAD, UketoriStatus::RELEASE_READ, UketoriStatus::APPROVAL);
        $arrGetData = $objDao->getDataCountSyouninJokyoNewsYou($arrSearchParams, $arrParams, $bolAllKaisoFlg);
        $arrDataParams['Count_Data_Syounin_Machi_NewsYou'] = $arrGetData[0]['件数'];
        $arrDataParams['Search_Kinds_Syounin_Machi_NewsYou'] = implode(",",$arrParams);
        $arrDataParams['Search_Kind_NewsYou'] = $this->getAspitSession()->logonUserId();

        // 承認状況－承認待ち－全量分のお知らせ
        $arrParams = array(UketoriStatus::UNTREATED, UketoriStatus::RELEASE_UNREAD, UketoriStatus::RELEASE_READ, UketoriStatus::APPROVAL);
        $arrGetData = $objDao->getDataCountSyouninJokyoNewsAll($arrSearchParams, $arrParams, $bolAllKaisoFlg);
        $arrDataParams['Count_Data_Syounin_Machi_NewsAll'] = $arrGetData[0]['件数'];
        $arrDataParams['Search_Kinds_Syounin_Machi_NewsAll'] = implode(",",$arrParams);

        // 承認状況－差戻－あなたへのお知らせ
        $arrParams = array(UketoriStatus::SEND_BACK_UKETORI);
        $arrGetData = $objDao->getDataCountSyouninJokyoNewsYou($arrSearchParams, $arrParams, $bolAllKaisoFlg);
        $arrDataParams['Count_Data_Syounin_Modoshi_NewsYou'] = $arrGetData[0]['件数'];
        $arrDataParams['Search_Kinds_Syounin_Modoshi_NewsYou'] = UketoriStatus::SEND_BACK_UKETORI;

        // 承認状況－差戻－全量分のお知らせ
        $arrParams = array(UketoriStatus::SEND_BACK_UKETORI);
        $arrGetData = $objDao->getDataCountSyouninJokyoNewsAll($arrSearchParams, $arrParams, $bolAllKaisoFlg);
        $arrDataParams['Count_Data_Syounin_Modoshi_NewsAll'] = $arrGetData[0]['件数'];
        $arrDataParams['Search_Kinds_Syounin_Modoshi_NewsAll'] = UketoriStatus::SEND_BACK_UKETORI;

        // View用変数を渡す
        $this->set(compact('arrDataParams', 'arrSearchParams'));
    }


    // ↓以下の３つは各画面で個別に実装する事
    /**
     * FCModeの返却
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
        if( $this->baseDate === NULL ){
            // ・発注想定日を基点日とする
        //    $thf020dao = new Thf020Dao($this);
        //    $this->baseDate = $thf020dao->selectHacchuSouteiDate();
            $this->baseDate = "a";
        }
        return $this->baseDate;
    }
}
