<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Xxx01sample;

//インポート
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitException;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitXxx01sampleController;

/**
 * 「サンプル画面(JS通信確認)」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/xxx01sample/spl120/ と対応。
 *
 * @category Controller
 * @version  Rev YY.M.D   No.YY_nnn ＸＸＸＸＸ 新規作成 by ＸＸ
 */
class Spl120Controller extends BaseAspitXxx01sampleController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = 'YY.M.D';
    //endregion

    /**
     * 共通で呼び出される初期処理。
     */
    public function initialize()
    {
        //Aspit業務基盤コントローラーの初期処理を呼ぶ
        parent::initialize();
        //画面Revisionの設定
        $this->revision = self::REVISION;
        if ($this->isPopupRequest()) {
            $this->setIsPopup();
        }
    }

    /**
     * サンプル画面初期表示。
     *
     * URL:/ASPIT_BASE/food/xxx01sample/spl120/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('サンプル画面（JS通信確認）初期表示');
        $this->logger->debug('Spl120Controller->index：サンプル画面（JS通信確認）初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(99999, 1);
            $this->mainTitle = 'サンプル画面(JS通信確認)';

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_UPDATE', 'spl120', 'update');

        } catch (AspitException $e) {
            $this->logger->error('Spl120Controller->index：サンプル画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 更新処理。とおもいきや、単にJSON通信のテスト
     *
     * URL:/ASPIT_BASE/food/xxx01sample/spl120/update で呼ばれる。
     */
    public function update()
    {
        $this->logger->operation('更新処理');

        //・変数初期化処理
        $requestData = $this->request->getData();
        $this->logger->debug('Spl120Controller->update：更新処理' . var_export($requestData, TRUE));

        //★判明したこと★
        //普通のキーでJS側の配列を渡すと、PHP側でカンマ区切りで受け取れる
        //・"test": [1, 2, 3]ならば、"test" => "1,2,3"で受け取れる
        //
        //一方、普通のキーで空文字、及び、[]付きキーで複数の値を渡すとPHP側で配列で受け取れる
        //・"test"：""
        //・"test[]" : "2"
        //・"test[]" : "4"
        //・"test[]" : "6"
        //ならば、"test" => [2, 4, 6]で受け取れる

        //・JSON形式で結果返却
        $this->set($requestData);
    }


    //region 画面の仕様に合わせて実装が必要な３メソッド

    /**
     * FCModeの返却。
     *
     * @return string FCMode。
     * @see BaseAspitFoodController
     */
    public function getFCMode(): string
    {
        return FcMode::NORMAL;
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
     * @see BaseAspitFoodController
     */
    public function getBaseDate(): string
    {
        return date_create_immutable('today')->format(DateTimeUtility::DATE);
    }

    //endregion
}
