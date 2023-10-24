<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Safety;

//インポート
use App\Common\Enum\Food\KigyoTenpoSelection;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitSafetyController;
use App\Controller\Food\Safety\Dao\Fmf021Dao;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「商品情報変更履歴（商品情報登録）」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/safety/fmf021/ と対応。
 *
 * TODO: 次にやるべきこと
 * TODO: ３．ＵＲＬアクセスによる画面表示確認（レイアウトはまだ修正しないでください）
 *
 * TODO: 以降は、以下の手順での作業を「推奨」します
 * TODO: ・「CTPファイル＆CSSファイル」だけを修正し、CTPファイルに書いたダミー値で見た目だけ作成 → コミット
 * TODO: ・「CTPファイル＆CSSファイル＆JSファイル」だけを修正し、見た目の動きを作成＆修正 → コミット
 * TODO: ・「CTPファイル＆Controller」だけを修正し、CTPファイルに書いたダミー値をController側へ引っ越し＆簡単なController処理を実装 → コミット
 * TODO: ・「JSファイル＆Controller」だけを修正し、JSファイルとControllerの入出力を定義 → コミット
 * TODO: ・「Controller＆Dao」だけを修正し、ＤＢ呼び出しの入出力を作成（※ＳＱＬはまだ書かずダミー処理とする） → コミット
 * TODO: ・「Dao」だけを修正し、ＳＱＬを実装 → コミット
 * TODO: ・何かしら実装漏れやミスがあるはずなので修正 → コミット
 * TODO: ※プログラム内の画面数が多い場合は、一度に実装せずに上記の流れを複数回繰り返すこと
 * TODO: ※PHPエラーや警告が無い状態であれば、画面が完成していなくてもマージしても良い。
 * TODO: ※コミットが重なると差分が大きくなるため、適切な頻度でプッシュ～マージを心がける。
 *
 * TODO: 製造に取り掛かる前に…
 * TODO: ・以下のURLから、ソースコードやコメントなどのルールを確認しておくこと
 * TODO:   https://cosmicb-2s.backlog.com/alias/wiki/239299 - コーディング規約/PHP
 * TODO:   https://cosmicb-2s.backlog.com/alias/wiki/242436 - サンプルコード/PHP
 *
 * @category Controller
 * @version  Rev 23.9.19  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 川村
 */
class Fmf021Controller extends BaseAspitSafetyController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '23.9.19';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;
    //endregion

    /** @var string FCMode。 */
    private $fcMode = NULL;
    /** @var string 閉店基点日。 */
    private $baseDate = NULL;

    /**
     * 共通で呼び出される初期処理。
     */
    public function initialize()
    {
        //Aspit業務基盤コントローラーの初期処理を呼ぶ
        parent::initialize();
        //画面Revisionの設定
        $this->revision = self::REVISION;
        $this->AspitAuth->disableSmartphone();
        $this->AspitAuth->disableAuthorizeValidator();
        $this->setIsPopup();
    }


    /**
     * 検索条件画面初期表示。
     *
     * URL:/ASPIT_BASE/food/safety/fmf021/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('商品情報変更履歴画面初期表示');
        $this->logger->debug('Fmf021Controller->index：商品情報変更履歴画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(22010, 1);

            //・変数初期化処理
            //TODO: 落ち着いたら初期値を空文字にする
            $requestData = $this->request->getData() + [
                    'dataType'         => '2',
                    'comCode'          => '0',
                    'makerCode'        => '5252611',
                    'makerPrivateCode' => '185003F000',
                    'commonItemCode'   => '4901001019700',
                ];
            //未指定チェック
            if (!$this->notEmpty($requestData['dataType'])
                || !$this->notEmpty($requestData['comCode'])
                || !$this->notEmpty($requestData['makerCode'])
                || !$this->notEmpty($requestData['makerPrivateCode'])
                || !$this->notEmpty($requestData['commonItemCode'])) {
                //未指定は見つからない扱い
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_NO_RECORD));
                return;
            }

            try {
                $dao = new Fmf021Dao($this);
                //ヘッダ表示用の情報を取得
                $headerData = $dao->selectHeaderData($requestData);
                //ITFコード/内訳商品のメーカープライベートコード/画像区分のリスト取得
                $itfCodeList = ['' => ''];
                $uchiwakeCodeList = ['' => ''];
                $imageKubunList = ['' => ''];
                if ($headerData['ITF情報有無']) {
                    $itfCodeList += $dao->selectItfCodeList($requestData);
                }
                if ($headerData['内訳情報有無']) {
                    $uchiwakeCodeList += $dao->selectUchiwakeCodeList($requestData);
                }
                if ($headerData['画像情報有無']) {
                    $imageKubunList += $dao->selectImageKubunList($requestData);
                }
            } catch (AspitNoRecordException $e) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_NO_RECORD));
                return;
            }

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'fmf021', 'loadMeisai');
            $this->addJsUrlParameter('URL_GET_MEISAI_DATA', 'fmf021', 'getMeisaiData');

            //・画面固有View変数の初期化
            $this->set(compact('requestData', 'headerData', 'itfCodeList', 'uchiwakeCodeList', 'imageKubunList'));
        } catch (AspitException $e) {
            $this->logger->error('Fmf021Controller->index：商品情報変更履歴画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 明細画面HTML読み込み処理。
     *
     * 明細枠（行・列）と現在の設定内容の表示までとし、履歴の中身はgetMeisaiData()に任せる
     *
     * URL:/ASPIT_BASE/food/safety/fmf021/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->operation('明細画面HTML読み込み処理');
        $this->logger->debug('Fmf021Controller->loadMeisai：明細画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData() + ['dataType' => '', 'comCode' => '', 'makerCode' => '', 'makerPrivateCode' => '', 'commonItemCode' => '', 'masterIdCode' => '0', 'itfCode' => '', 'uchiwakeCode' => '', 'imageKubun' => ''];
        $dao = new Fmf021Dao($this);
        $masterColumnList = [];
        $historyList = [];
        $currentData = [];

        try {
            $this->logger->debug('Fmf021Controller->loadMeisai：明細表示用のデータを取得');

            //・[M_FDBﾏｽﾀ項目名管理]のレコードリストを取得
            $masterColumnList = $dao->selectMasterColumnList($requestData);
            //・[変更日付],[ﾕｰｻﾞID]のリストを取得
            $historyList = $dao->selectHistoryList($requestData, $masterColumnList);
            //・現在の設定内容のレコードを取得
            $currentData = $dao->selectCurrentData($requestData, $masterColumnList);
            if ($currentData) {
                $resultCode = CODE_SUCCESSFUL;
            } else {
                $resultCode = CODE_NO_RECORD;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Fmf021Controller->loadMeisai：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'masterColumnList', 'historyList', 'currentData'));
    }

    /**
     * 明細データ取得処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf021/getMeisaiData で呼ばれる。
     */
    public function getMeisaiData()
    {
        $this->logger->operation('明細データ取得処理');
        $this->logger->debug('Fmf021Controller->getMeisaiData：明細データ取得処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData() + ['dataType' => '', 'comCode' => '', 'makerCode' => '', 'makerPrivateCode' => '', 'commonItemCode' => '', 'masterIdCode' => '', 'itfCode' => '', 'uchiwakeCode' => '', 'imageKubun' => ''];
        $dao = new Fmf021Dao($this);
        $data = [];

        try {
            $this->logger->debug('Fmf021Controller->getMeisaiData：明細データ取得処理');

            //・[M_FDBﾏｽﾀ項目名管理]のレコードリストを取得
            $masterColumnList = $dao->selectMasterColumnList($requestData);

            //・履歴データの取得
            $data = $dao->selectHistoryData($requestData, $masterColumnList);

            $resultCode = CODE_SUCCESSFUL;
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Fmf021Controller->getMeisaiData：明細データ取得処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'data'));
    }

    /**
     * コントローラーのアクションロジックの後、ビューが描画される前に発動する Controller.beforeRender イベント中に呼ばれる。
     *
     * @param Event $event The beforeRender event.
     * @return Response|null
     */
    public function beforeRender(Event $event): ?Response
    {
        //・BaseAspitFoodController.phpの処理を呼ぶ
        return parent::beforeRender($event);
    }

    //region 画面の仕様に合わせて実装が必要な４メソッド

    /**
     * 企業店舗選択の返却。
     *
     * ※[M_企業選択]を参照。
     *
     * @return string 企業店舗選択。
     * @see BaseAspitFoodController
     */
    public function getKigyoTenpo(): string
    {
        return KigyoTenpoSelection::KIGYO_SELECTION;
    }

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
     * @see BaseAspitFoodController
     */
    public function getBaseDate(): string
    {
        if ($this->baseDate === NULL) {
            $this->baseDate = date_create_immutable()->format(DateTimeUtility::DATE);
        }
        return $this->baseDate;
    }

    //endregion
}
