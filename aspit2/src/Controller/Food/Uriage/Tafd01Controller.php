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
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitUriageController;
use App\Controller\Food\Uriage\Dao\Tafd01Dao;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「販売チャネル別利益管理　販売チャネル設定」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/uriage/tafd01/ と対応。
 *
 * @category Controller
 * @version  Rev 22.8.26  No.293 販売チャネル別利益管理機能の作成について（s-1135） 新規作成 by 白水
 */
class Tafd01Controller extends BaseAspitUriageController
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
     * 販売チャネル別利益管理　販売チャネル設定初期表示。
     *
     * URL:/ASPIT_BASE/food/uriage/tafd01/index で呼ばれる。
     */
    public function index()
    {
        // 本部以外のユーザの場合、メッセージ部に表示して終了
        if ($this->getAspitSession()->workUserType() !== UserType::HONBU) {
            throw new UnauthorizedAccessException(AspitPath::getMenuUrl(self::getAspitSession()->workUserType()));
        }
        $this->logger->operation('販売チャネル別利益管理　販売チャネル設定初期表示');
        $this->logger->debug('Tafd01Controller->index：販売チャネル別利益管理　販売チャネル設定初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(1013, 1);

            //・変数初期化処理
            $dao = new Tafd01Dao($this);

            //販売チャネルデータ取得
            $saleChannelHyo = $dao->selectsSaleChannelHyo($this->getWorkComCode());

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_UPDATE', 'tafd01', 'update');

            //・画面固有View変数の初期化
            $this->set(compact('saleChannelHyo'));
        } catch (AspitException $e) {
            $this->logger->error('Tafd01Controller->index：販売チャネル別利益管理　販売チャネル設定初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 明細更新処理。
     *
     * URL:/ASPIT_BASE/food/uriage/tafd01/update で呼ばれる。
     *
     */
    public function update()
    {
        $this->logger->operation('更新処理実行');
        $this->logger->debug('Tafd01Controller->update：更新処理実行：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tafd01Dao($this);
        $data = $this->request->getData();
        $data['userId'] = $this->getLogonUserId();
        $data['updateDateTime'] = date_create('now')->format('Y/m/d H:i:s');
        $data['kigyoCode'] = $this->getWorkComCode();
        //[M_売上ﾃﾞｰﾀUL変換区分表]データ更新
        try {
            $this->transaction(function () use ($dao, $data) {
                $addRowCount = (int)$data['addRowCount'];
                $selectCount = (int)$data['selectCount'];
                $checkSaleChannelCode = [];
                $ngMessage = [];
                $errorMessage = [];

                //元々登録されていたデータの削除があるか確認する
                for ($i = 0; $i < $selectCount; $i++) {
                    $data['selectSaleChannelCode'] = $data['saleChannelCode_' . $i];
                    $data['selectDeleteCheckbox'] = $data['deleteCheckbox_' . $i];
                    if ($data['selectDeleteCheckbox'] === "1") {
                        $checkSaleChannelCode[] = $data['saleChannelCode_' . $i];
                    }
                }

                //削除データがある場合、メニューマスタ存在チェック
                if ($checkSaleChannelCode) {
                    $ngData = $dao->selectExistMenuMaster($data, $checkSaleChannelCode);
                    //メニューマスタに存在した場合、エラーメッセージ作成
                    if ($ngData) {
                        $selectSaleChannelCode = [];
                        foreach ($ngData as $ngDataList) {
                            $ngMessage[] = '';
                            $ngMessage[] = '■' . $ngDataList['table'];
                            $kubunCode = '';
                            foreach ($ngDataList['selectData'] as $selectDataList) {
                                if ($selectDataList['区分'] <> $kubunCode) {
                                    $ngMessage[] = '';
                                    $ngMessage[] = $ngDataList['kubunName'] . ' : ' . $selectDataList['区分'];
                                }
                                $ngMessage[] = $selectDataList['コード'] . ' : ' . $selectDataList['名称'];//.' 販売チャネルCD：'.$selectDataList['販売チャネルCD'];
                                $kubunCode = $selectDataList['区分'];
                                //メニューマスタ存在した販売チャネルCD取得
                                $selectSaleChannelCode[] = $selectDataList['販売チャネルCD'];
                            }
                        }
                        $errorMessage[] = '販売チャネルCD：' . implode(",", array_unique($selectSaleChannelCode)) . 'は';
                        $errorMessage[] = '以下マスタで使用されているため削除できません。';
                        $errorMessage[] = implode("\n", $ngMessage);
                        throw new AspitException(implode("\n", $errorMessage), CODE_UPDATED);
                    }
                }

                //☆行追加された個数(行数)分ループ
                for ($i = 0; $i < $addRowCount; $i++) {
                    $data['addSaleChannelCode'] = $data['addSaleChannelCode_' . $i];
                    $data['addSaleChannelName'] = $data['addSaleChannelName_' . $i];
                    $data['addProvisionalSalesCommissionRate'] = $data['addProvisionalSalesCommissionRate_' . $i];
                    $data['addDeleteCheckbox'] = $data['addDeleteCheckbox_' . $i];
                    //削除にチェックしたものは無視する
                    if ($data['addDeleteCheckbox'] !== "1") {
                        //行追加分の存在チェック→登録処理をする
                        $dao->selectExistAndInsertSaleChannel($data);
                    }
                }

                //☆元々登録されていたデータの個数(行数)分ループ
                for ($i = 0; $i < $selectCount; $i++) {
                    $data['selectSaleChannelCode'] = $data['saleChannelCode_' . $i];
                    $data['selectSaleChannelName'] = $data['saleChannelName_' . $i];
                    $data['selectProvisionalSalesCommissionRate'] = $data['provisionalSalesCommissionRate_' . $i];
                    $data['selectDeleteCheckbox'] = $data['deleteCheckbox_' . $i];
                    //元々登録されていたデータのDELETE→INSERT処理
                    $dao->deleteInsertSaleChannelHyo($data);
                }
            }, $dao->getConnectionNo());
            //更新成功
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);;
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tafd01Controller->update：dao->失敗：' . strval($e));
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
