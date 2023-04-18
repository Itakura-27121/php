<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Uriage;

//インポート
use App\Common\Dao\Food\MKigyoDao;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitException;
use App\Common\Exception\UnauthorizedAccessException;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitUriageController;
use App\Controller\Food\Uriage\Dao\Tafd02Dao;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「販売チャネル別利益管理　科目設定」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/uriage/tafd02/ と対応。
 *
 * @category Controller
 * @version  Rev 22.8.26  No.293 販売チャネル別利益管理機能の作成について（s-1135） 新規作成 by 白水
 */
class Tafd02Controller extends BaseAspitUriageController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = 'YY.M.D';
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
        if ($this->isPopupRequest()) {
            $this->setIsPopup();
        }
    }


    /**
     * 販売チャネル別利益管理　科目設定初期表示。
     *
     * URL:/ASPIT_BASE/food/uriage/tafd02/index で呼ばれる。
     */
    public function index()
    {
        // 本部以外のユーザの場合、メッセージ部に表示して終了
        if ($this->getAspitSession()->workUserType() !== UserType::HONBU) {
            throw new UnauthorizedAccessException(AspitPath::getMenuUrl(self::getAspitSession()->workUserType()));
        }
        $this->logger->operation('販売チャネル別利益管理　科目設定初期表示');
        $this->logger->debug('Tafd02Controller->index：販売チャネル別利益管理　科目設定初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(1013, 2);
            $this->mainTitle = '販売チャネル別利益管理　科目設定';

            //・変数初期化処理
            $dao = new Tafd02Dao($this);
            $kigyoCode = $this->getWorkComCode();
            //販売チャネル　科目データ取得
            $saleChannelKamokuHyo = $dao->selectsSaleChannelKamokuHyo($kigyoCode);

            //販売チャネル　データ取得
            $saleChannelList = $dao->selectsSaleChannelData($kigyoCode);

            //分析帳票出力項目　データ作成(セレクトボックス用)
            $analysisReportOutputItems = [
                '0' => '選択なし',
            ];
            foreach ($saleChannelList as $item) {
                $id = '1' . sprintf('%04d', $item['販売チャネルCD']);
                $value = $item['販売チャネル名称'] . ' 販売手数料';
                $analysisReportOutputItems += [
                    $id => $value,
                ];
            }
            $analysisReportOutputItems += [
                '20000' => '家賃',
                '30000' => '減価償却費',
                '40000' => '諸経費',
            ];

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_UPDATE', 'tafd02', 'update');

            //・画面固有View変数の初期化
            $this->set(compact('saleChannelKamokuHyo', 'analysisReportOutputItems'));
        } catch (AspitException $e) {
            $this->logger->error('Tafd02Controller->index：販売チャネル別利益管理　科目設定初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 明細更新処理。
     *
     * URL:/ASPIT_BASE/food/uriage/tafd02/update で呼ばれる。
     *
     */
    public function update()
    {
        $this->logger->operation('更新処理実行');
        $this->logger->debug('Tafd02Controller->update：更新処理実行：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tafd02Dao($this);
        $requestData = $this->request->getData();
        //[M_科目_販売チャネル別損益管理設定]データ更新
        try {
            $this->transaction(function () use ($dao, $requestData) {
                $kigyoCode = $this->getWorkComCode();
                $userId = $this->getLogonUserId();
                $updateDateTime = date_create('now')->format(DateTimeUtility::DATE_TIME);
                $selectCount = (int)$requestData['selectCount'];

                //☆登録されているデータの個数(行数)分ループ
                for ($i = 0; $i < $selectCount; $i++) {
                    //分析帳票出力項目セレクトボックスを値を分割（頭1文字:出力項目区分、後4文字：販売チャネルCD）
                    $analysisReportOutputItem = $requestData['analysisReportOutputItem_' . $i];
                    $data = [
                        'kigyoCode'             => $kigyoCode,
                        'selectKamokuCode'      => $requestData['saleChannelKamokuCode_' . $i],
                        'outputItemKubun'       => substr($analysisReportOutputItem, 0, 1),
                        'selectSaleChannelCode' => substr($analysisReportOutputItem, 1, 4) - 0,
                        'userId'                => $userId,
                        'updateDateTime'        => $updateDateTime,
                    ];

                    //データの存在チェック
                    $this->logger->debug('Tafd02Controller->update：存在チェック');
                    if ($dao->selectExistSaleChannelKamoku($data['kigyoCode'], $data['selectKamokuCode'])) {                        //元々登録されていたデータのupdate処理
                        //更新処理
                        $this->logger->debug('Tafd02Controller->update：更新');
                        $dao->updateSaleChannelKamokuHyo($data);
                    } else {
                        //登録処理
                        $this->logger->debug('Tafd02Controller->update：登録');
                        $dao->insertSaleChannelKamokuHyo($data);
                    }
                }
            }, $dao->getConnectionNo());
            //更新成功
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);;
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tafd02Controller->update：dao->失敗：' . strval($e));
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * コントローラーのアクションロジックの後、ビューが描画される前に発動する Controller.beforeRender イベント中に呼ばれる。
     *
     * @param Event $event The beforeRender event.
     * @return Response|null
     */
    public function beforeRender(Event $event)
    {
        return parent::beforeRender($event);
    }

    //region 画面の仕様に合わせて実装が必要な３～４メソッド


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
            //・決算日・月度フラグから起点日取得
            $dao = new MKigyoDao($this);
            $this->baseDate = $dao->selectBaseDateByKessanDay($this->getFCMode(), $this->getTenpoKubun());
        }
        return $this->baseDate;
    }

    //endregion
}
