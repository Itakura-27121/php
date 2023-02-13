<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Seikyu;

//インポート
use App\Controller\Food\BaseAspitSeikyuController;
use App\Controller\Food\Seikyu\Dao\Ashw010Dao;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\Food\Seikyu\InputKb;
use App\Common\Enum\Food\Seikyu\HakkoStatus;
use App\Common\Enum\Food\Seikyu\UketoriStatus;
use App\Common\Enum\UserType;

/**
 * 発行TOP
 *
 * URL:/ASPIT2/food/seikyu/ashw010/ と対応。
 *
 * @category Controller
 * @version  Rev 0.0.1   作成 by 村上瑞那(SYSCON)
 */
class Ashw010Controller extends BaseAspitSeikyuController
{
    /** 画面Revision。 */
    const REVISION = '22.3.10';

    /** @var string FCMode。 */
    private $fcMode = NULL;
    /** @var string 閉店基点日。 */
    private $baseDate = NULL;

    //検索項目：他メソッドと連携用にクラスで定義
    private $arrSearchParams = [
    ];

    //データ項目：他メソッドと連携用にクラスで定義
    private $arrDataParams = [
        'TaishoKikan_S' => '',                                      //メニューに表示する   対象期間(開始)
        'TaishoKikan_E' => '',                                      //メニューに表示する   対象期間(終了)
        'TaishoKikan' => '',                                        //メニューに表示する   対象期間
        'Count_Error_KaikakeShime_S' => '0',                        //メニューに表示する   エラー件数(買掛締:対象期間開始月)
        'Count_Error_KaikakeShime_E' => '0',                        //メニューに表示する   エラー件数(買掛締:対象期間終了月)
        'Count_Error_GaibuSeikyu' => '0',                           //メニューに表示する   エラー件数(外部請求取込)
        'Count_Data_SeikyuDataTorikomi_KaikakeShime' => '0',        //メニューに表示する   データ件数(請求データ取込 - 買掛締請求)
        'Count_Data_SeikyuDataTorikomi_GaibuSeikyu' => '0',         //メニューに表示する   データ件数(請求データ取込 - 外部請求)
        'Count_Data_Shonin_Machi_NewsYou' => '0',                   //メニューに表示する   データ件数(承認状況 - 承認待ち - あなたへのお知らせ)
        'Count_Data_Shonin_Machi_NewsAll' => '0',                   //メニューに表示する   データ件数(承認状況 - 承認待ち - 全量分のお知らせ)
        'Count_Data_Shonin_Modoshi_NewsYou' => '0',                 //メニューに表示する   データ件数(承認状況 - 差戻 - あなたへのお知らせ)
        'Count_Data_Shonin_Modoshi_NewsAll' => '0',                 //メニューに表示する   データ件数(承認状況 - 差戻 - 全量分のお知らせ)
        'Count_Data_Kokai_Mi_NewsAll' => '0',                       //メニューに表示する   データ件数(公開状況 - 未公開 - 全量分のお知らせ)
        'Count_Data_Kokai_Machi_NewsAll' => '0',                    //メニューに表示する   データ件数(公開状況 - 公開待ち - 全量分のお知らせ)
        'Count_Data_Kokai_Kanryo_NewsAll' => '0',                   //メニューに表示する   データ件数(公開状況 - 公開完了 - 全量分のお知らせ)
        'Count_Data_UketoriKakunin_Mi_NewsAll' => '0',              //メニューに表示する   データ件数(受取側確認状況 - 未読 - 全量分のお知らせ)
        'Count_Data_UketoriKakunin_Ki_NewsAll' => '0',              //メニューに表示する   データ件数(受取側確認状況 - 既読 - 全量分のお知らせ)
        'Count_Data_UketoriKakunin_Modoshi_NewsAll' => '0',         //メニューに表示する   データ件数(受取側確認状況 - 差戻 - 全量分のお知らせ)
        'Search_Kinds_Shonin_Machi_NewsYou' => '',                  //承認状況 - 承認待ち - あなたへのお知らせ検索条件
        'Search_Kind_NewsYou' => '',                                //あなたへのお知らせ検索条件
        'Search_Kinds_Shonin_Machi_NewsAll' => '',                  //承認状況 - 承認待ち - 全量分のお知らせ検索条件
        'Search_Kinds_Shonin_Modoshi_NewsYou' => '',                //承認状況 - 差戻 - あなたへのお知らせ検索条件
        'Search_Kinds_Shonin_Modoshi_NewsAll' => '',                //承認状況 - 差戻 - 全量分のお知らせ検索条件
        'Search_Kinds_Kokai_Mi_NewsAll' => '',                      //公開状況 - 未公開 - 全量分のお知らせ検索条件
        'Search_Kinds_Kokai_Machi_NewsAll' => '',                   //公開状況 - 公開待ち - 全量分のお知らせ検索条件
        'Search_Kinds_Kokai_Kanryo_NewsAll' => '',                  //公開状況 - 公開完了 - 全量分のお知らせ検索条件
        'Search_Kinds_UketoriKakunin_Mi_NewsAll' => '',             //受取側確認状況 - 未読 - 全量分のお知らせ検索条件
        'Search_Kinds_UketoriKakunin_Ki_NewsAll' => '',             //受取側確認状況 - 既読 - 全量分のお知らせ検索条件
        'Search_Kinds_UketoriKakunin_Modoshi_NewsAll' => '',        //受取側確認状況 - 差戻 - 全量分のお知らせ検索条件
        'Syounin_Area_ShowFlg' => '1',                              //承認状況表示フラグ
    ];

    /**
     * 発行TOP表示
     */
    public function index()
    {
        //オペレーションログ　規定
        $this->logger->operation('ASHW010画面初期表示');

        //規定
        parent::initializeForIndexPage(10002, 0);

        $objDao = new Ashw010Dao($this);

        //検索項目：クラスで定義した変数をセット
        $arrSearchParams = $this->arrSearchParams;

        //データ項目：クラスで定義した変数をセット
        $arrDataParams = $this->arrDataParams;

        //メニューに表示する件数を取得する
        $arrGetData = $objDao->getTaishoKikan();
        $arrDataParams['TaishoKikan_S'] = $arrGetData[0]['対象期間_開始'];
        $arrDataParams['TaishoKikan_E'] = $arrGetData[0]['対象期間_終了'];
        $arrDataParams['TaishoKikan'] = $arrDataParams['TaishoKikan_S'] ."～" .$arrDataParams['TaishoKikan_E'];

        //利用者区分が「2：仕入先」の場合のみ
        if ($this->getAspitSession()->workSeikyuUserType() === UserType::SHIIRE){
            //エラー件数(買掛締:対象開始年月-対象開始年月の月末日)
            $strSearchSt = $arrDataParams['TaishoKikan_S'];
            $strSearchEd = date('Y/m/d', mktime(0,0,0,(int)substr($strSearchSt,5,2)+1,0,(int)substr($strSearchSt,0,4)));

            $arrGetData = $objDao->getErrorCountKaikakeShime($arrSearchParams, $strSearchSt, $strSearchEd);
            $arrDataParams['Count_Error_KaikakeShime_S'] = $arrGetData[0]['件数'];

            //エラー件数(買掛締:対象終了年月の月初-対象終了年月日)
            if( substr($arrDataParams['TaishoKikan_S'],0,7) !== substr($arrDataParams['TaishoKikan_E'],0,7) ){
                $strSearchSt = "".substr($arrDataParams['TaishoKikan_E'],0,8)."01";
                $strSearchEd = $arrDataParams['TaishoKikan_E'];
                $arrGetData = $objDao->getErrorCountKaikakeShime($arrSearchParams, $strSearchSt, $strSearchEd);
                $arrDataParams['Count_Error_KaikakeShime_E'] = $arrGetData[0]['件数'];
            }
        }
        //エラー件数(外部請求取込)
        $arrGetData = $objDao->getErrorCountGaibuSeikyuTorikomi($arrSearchParams);
        $arrDataParams['Count_Error_GaibuSeikyu'] = $arrGetData[0]['件数'];

        //データ件数(請求データ取込)
        //買掛締請求
        $arrGetData = $objDao->getDataCountSeikyuDataTorikomi($arrSearchParams, InputKb::ASPIT_ORDERING_LINKAGE);
        $arrDataParams['Count_Data_SeikyuDataTorikomi_KaikakeShime'] = $arrGetData[0]['件数'];
        //外部請求
        $arrGetData = $objDao->getDataCountSeikyuDataTorikomi($arrSearchParams, InputKb::EXTERNAL_CSV_IMPORT);
        $arrDataParams['Count_Data_SeikyuDataTorikomi_GaibuSeikyu'] = $arrGetData[0]['件数'];

        //データ件数(承認状況-承認待ち)
        //あなたへのお知らせ
        $arrParams = array(HakkoStatus::UNTREATED, HakkoStatus::APPROVAL);
        $arrGetData = $objDao->getDataCountSyoninJokyoNewsYou($arrSearchParams, $arrParams);
        $arrDataParams['Count_Data_Shonin_Machi_NewsYou'] = $arrGetData[0]['件数'];
        $arrDataParams['Search_Kinds_Shonin_Machi_NewsYou'] = implode(",",$arrParams);
        $arrDataParams['Search_Kind_NewsYou'] = $this->getAspitSession()->logonUserId();
        //全量分へのお知らせ
        $arrParams = array(HakkoStatus::UNTREATED, HakkoStatus::APPROVAL);
        $arrGetData = $objDao->getDataCountSyoninJokyoNewsAll($arrSearchParams, $arrParams);
        $arrDataParams['Count_Data_Shonin_Machi_NewsAll'] = $arrGetData[0]['件数'];
        $arrDataParams['Search_Kinds_Shonin_Machi_NewsAll'] = implode(",",$arrParams);
        //データ件数(承認状況-差戻)
        //あなたへのお知らせ
        $arrParams = array(HakkoStatus::SEND_BACK);
        $arrGetData = $objDao->getDataCountSyoninJokyoNewsYou($arrSearchParams, $arrParams);
        $arrDataParams['Count_Data_Shonin_Modoshi_NewsYou'] = $arrGetData[0]['件数'];
        $arrDataParams['Search_Kinds_Shonin_Modoshi_NewsYou'] = HakkoStatus::SEND_BACK;
        //全量分へのお知らせ
        $arrParams = array(HakkoStatus::SEND_BACK);
        $arrGetData = $objDao->getDataCountSyoninJokyoNewsAll($arrSearchParams, $arrParams);
        $arrDataParams['Count_Data_Shonin_Modoshi_NewsAll'] = $arrGetData[0]['件数'];
        $arrDataParams['Search_Kinds_Shonin_Modoshi_NewsAll'] = HakkoStatus::SEND_BACK;

        // 承認状況のあなたへのお知らせ件数(承認待ち、差戻)がいずれも0件の場合は承認状況欄を非表示にする
        if( $arrDataParams['Count_Data_Shonin_Machi_NewsYou'] <= 0 && $arrDataParams['Count_Data_Shonin_Modoshi_NewsYou'] <= 0 ){
            $arrDataParams['Syounin_Area_ShowFlg'] = 0;
        }
        //データ件数(公開状況)
        //未公開
        $arrGetData = $objDao->getDataCountKokaiJokyo($arrSearchParams, HakkoStatus::APPROVED);
        $arrDataParams['Count_Data_Kokai_Mi_NewsAll'] = $arrGetData[0]['件数'];
        $arrDataParams['Search_Kinds_Kokai_Mi_NewsAll'] = HakkoStatus::APPROVED;
        //公開待ち
        $arrGetData = $objDao->getDataCountKokaiJokyo($arrSearchParams, HakkoStatus::RELEASE_WAIT);
        $arrDataParams['Count_Data_Kokai_Machi_NewsAll'] = $arrGetData[0]['件数'];
        $arrDataParams['Search_Kinds_Kokai_Machi_NewsAll'] = HakkoStatus::RELEASE_WAIT;
        //公開
        $arrGetData = $objDao->getDataCountKokaiJokyo($arrSearchParams, HakkoStatus::RELEASE);
        $arrDataParams['Count_Data_Kokai_Kanryo_NewsAll'] = $arrGetData[0]['件数'];
        $arrDataParams['Search_Kinds_Kokai_Kanryo_NewsAll'] = HakkoStatus::RELEASE;

        //データ件数(受取側確認)
        //未読
        $arrConditinos = [
            UketoriStatus::UNTREATED,
            UketoriStatus::RELEASE_UNREAD,
        ];
        $arrGetData = $objDao->getDataCountUketoriKakuninJokyo($arrSearchParams, $arrConditinos);
        $arrDataParams['Count_Data_UketoriKakunin_Mi_NewsAll'] = $arrGetData[0]['件数'];
        $arrDataParams['Search_Kinds_UketoriKakunin_Mi_NewsAll'] = implode (',', $arrConditinos);
        //既読
        $arrConditinos = [
            UketoriStatus::RELEASE_READ,
            UketoriStatus::APPROVAL,
            UketoriStatus::APPROVED,
            UketoriStatus::SEND_BACK_UKETORI,
        ];
        $arrGetData = $objDao->getDataCountUketoriKakuninJokyo($arrSearchParams, $arrConditinos);
        $arrDataParams['Count_Data_UketoriKakunin_Ki_NewsAll'] = $arrGetData[0]['件数'];
        $arrDataParams['Search_Kinds_UketoriKakunin_Ki_NewsAll'] = implode (',', $arrConditinos);
        //差戻
        $arrConditinos = [
            UketoriStatus::SEND_BACK_HAKKO,
        ];
        $arrGetData = $objDao->getDataCountUketoriKakuninJokyo($arrSearchParams, $arrConditinos);
        $arrDataParams['Count_Data_UketoriKakunin_Modoshi_NewsAll'] = $arrGetData[0]['件数'];
        $arrDataParams['Search_Kinds_UketoriKakunin_Modoshi_NewsAll'] = implode (',', $arrConditinos);

        //リクエスト取得：リクエストが無い場合は初期設定としてデータを取得しない
        if ($this->request->is('post'))
        {
            $arrPostParams = $this->request->getData();
            $arrDataParams = $arrPostParams;

            //$arrPostParams['form_type']に応じて、フォームデータ処理メソッドに飛ばしてCrud処理を行う。
            $strFormType = (empty($arrPostParams['form_type']) ? "": $arrPostParams['form_type']);

            switch($strFormType)
            {
                case 'xxx': //xxx
                    break;
                default:
            }
        }

        //View用変数を渡す
        $this->set(compact('arrDataParams', 'arrSearchParams'));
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
