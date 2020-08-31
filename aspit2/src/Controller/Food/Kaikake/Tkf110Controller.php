<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Kaikake;

//インポート
use App\Common\Dao\Food\MKigyoDao;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitException;
use App\Common\Item\PagingItem;
use App\Common\Utility\AspitPath;
use App\Controller\Food\BaseAspitKaikakeController;
use App\Controller\Food\Kaikake\Dao\Tkf110Dao;
use Cake\Core\Configure;
use Cake\Event\Event;


/**
 * 「買掛締」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/kaikake/tkf110/ と対応。
 *
 * @category Controller
 * @version  Rev 17.12.5  No.17_002 電子帳簿保存（s-599） 新規作成 by 松尾
 * @version  Rev 18.6.1   月度判定不具合対応・初期値を修正 by 吉村
 * @version  Rev 20.8.27  No.152 PHPバージョンアップ（s-1065） by 髙橋
 */
class Tkf110Controller extends BaseAspitKaikakeController
{
    /** 画面Revision。 */
    const REVISION = '20.8.27';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;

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
    }

    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/kaikake/tkf110/index で呼ばれる。
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        $this->logger->debug('買掛締画面初期表示');
        $this->logger->debug('Tkf110Controller->index：検索画面');
        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(11002, 0);

        //・変数初期化処理
        $minYear = date_create('now')->modify('-2 year')->format('Y');
        $maxYear = date_create('now')->modify('+1 year')->format('Y');
        $defaultYM = date_create_immutable('first day of +1 month');
        $defaultYear = $defaultYM->format('Y');
        $defaultMonth = $defaultYM->format('n');
        $now = date_create('now');
        $urlGKF120 = '/' . Configure::read('Aspit.path.base.asp') . '/food/gk/gkf120/default.asp';

        $searchFormData = [
            'rangeOfUpdateDate' => 0,
            'updateDateFrom'    => '',
            'updateDateTo'      => $now->format('Y/m/d'),
            'rangeDateFrom'     => $now->format('Y/m/d'),
            'rangeDateDays'     => $now->format('t'),
            'pageLimit'         => self::PAGE_LIMIT_DEFAULT,
            'shimeKubun'        => 0,
            'shoriKubun'        => 0,
            'shimeY'            => 0,
            'shimeM'            => 0,
            'shimeD'            => 0,
        ];

        $dao = new Tkf110Dao($this);
        //企業仕入先マスタからデータを取得する
        $shiiresakiDataList = $dao->selectShiiresakiDataList($this->getLogonKigyoCode());
        $shiiresakiFirstData = $shiiresakiDataList['0'];
        if (count($shiiresakiDataList) < 1) {
            //取得データ無しのときエラー画面に遷移
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', '買掛締対象となる仕入先は存在しません。');
            return;
        }

        //締日リストの生成
        $shimeDList = ['0' => '全ての締日'];
        foreach ($shiiresakiDataList as $data) {
            if ($data['締日'] === '99') {
                $shimeDList += ['99' => '月末'];
            } else {
                $shimeDList += [$data['締日'] => $data['締日'] . '日'];
            }
        }

        //処理中の買掛締データの存在チェックを行う
        $shimeShoriLogData = $dao->selectKaikakeShimeData($this->getLogonKigyoCode());
        if (count($shimeShoriLogData) > 0) {
            //待機画面に遷移
            $this->viewBuilder()->setTemplate('waiting');
            $this->set('resultMessage', $this->getWaitingMessage($shimeShoriLogData));
            return;
        }

        //仮締運用企業であるかの判断
        $isKariShimeKigyo = false;
        foreach ($shiiresakiDataList as $shiiresakiData) {
            if ($shiiresakiData['買掛締承認区分'] > 0) {
                $isKariShimeKigyo = true;
                break;
            }
        }

        //・画面JavaScriptの変数初期化用配列への追加
        $this->addJsUrlParameter('URL_LOAD_VIEW02', 'tkf110', 'loadView02');
        $this->addJsUrlParameter('URL_LOAD_VIEW03', 'tkf110', 'loadView03');
        $this->addJsUrlParameter('URL_UPDATE_CHECK', 'tkf110', 'updateCheck');
        $this->addJsUrlParameter('URL_UPDATE', 'tkf110', 'update');
        $this->addJsUrlParameter('URL_INSERT', 'tkf110', 'insert');
        $this->addJsNumberParameter('MIN_YEAR', $minYear);
        $this->addJsNumberParameter('MAX_YEAR', $maxYear);
        //・画面固有View変数の初期化
        $this->set(compact('minYear', 'maxYear', 'defaultYear', 'defaultMonth', 'searchFormData', 'shimeDList', 'shiiresakiFirstData', 'isKariShimeKigyo', 'urlGKF120'));
    }

    /**
     * 処理待機メッセージの生成
     *
     * @param array $shimeShoriLogData
     * @return string
     */
    private function getWaitingMessage(array $shimeShoriLogData): string
    {
        if ($shimeShoriLogData['区分'] === '1') {
            $Message = substr($shimeShoriLogData['締年月'], 0, 4) . '年';
            $Message .= substr($shimeShoriLogData['締年月'], 5, 2) . '月度の';
            if ($shimeShoriLogData['締区分'] === '0') {
                $Message .= '本';
            } else {
                $Message .= '仮';
            }
            if ($shimeShoriLogData['処理区分'] == 0) {
                $Message .= '締処理';
            } else {
                $Message .= '締解除処理';
            }
            $Message .= 'を実行中です。';
            $Message .= '（' . $shimeShoriLogData['処理済件数'] . ' / ' . $shimeShoriLogData['処理対象仕入先総数'] . '）';
            $Message .= '処理が終了するまでしばらくお待ちください。';
        } elseif ($shimeShoriLogData['区分'] === '2') {
            $Message = '買掛締め処理を実行中です。処理が終了するまでしばらくお待ちください。';
        } else {
            $Message = '買掛仮締め処理を実行中です。処理が終了するまでしばらくお待ちください。';
        }
        return $Message;
    }

    /**
     * 明細表示処理。
     *
     * URL:/ASPIT_BASE/food/kaikake/tkf110/loadView02 で呼ばれる。
     */
    public function loadView02()
    {
        $this->logger->operation('明細表示処理');
        $this->logger->debug('Tkf110Controller->loadView02：明細表示処理：' . var_export($this->request->getData(), TRUE));

        $resultMessage = '';
        $dao = new Tkf110Dao($this);

        try {
            //締解除処理のとき、在庫締年月チェック
            $zaikoShimeDataList = $dao->selectZaikoShimeData($this->getLogonKigyoCode());
            if ($zaikoShimeDataList && $this->request->getData('shoriKubun') === '1') {
                $zaikoShimeYMD = $this->getGetsudoDate($zaikoShimeDataList['締年月'], $zaikoShimeDataList['決算日'], $zaikoShimeDataList['月度ﾌﾗｸﾞ'])['to'];
                $zaikoShimeYMD = substr($zaikoShimeYMD, 0, 8) . $zaikoShimeDataList['決算日'];
            } else {
                $zaikoShimeYMD = '0000/00/00';
            }

            //・変数初期化処理
            $searchFormData = $this->request->getData()
                + [
                    'shimeKubun'          => '0',
                    'shoriKubun'          => '0',
                    'shimeY'              => '0',
                    'shimeM'              => '0',
                    'shimeD'              => '0',
                    'denshiChoboUseKubun' => '0',
                    'searchAgainFlag'     => 'false',
                    'pageLimit'           => '10',
                    'createDateTime'      => '',
                    'selectKubunAllCheck' => '',
                    'alertKubunAllCheck'  => '',
                    'kigyoCd'             => $this->getLogonKigyoCode(),
                    'zaikoShimeYMD'       => $zaikoShimeYMD,
                ];
            $searchFormData['shimeM'] = str_pad($searchFormData['shimeM'], 2, '0', STR_PAD_LEFT);

            //電子帳簿利用時の締解除チェック
            $validateDenshiChoboData = 'true';
            if ($searchFormData['shimeKubun'] === '0' && $searchFormData['shoriKubun'] === '1') {
                if ($dao->checkDenshiChoboExists($this->getLogonKigyoCode(), $searchFormData['shimeY'] . '/' . $searchFormData['shimeM'])) {
                    $resultMode = '';
                    $resultMessage = '';
                    $pagingData = new PagingItem();
                    $validateDenshiChoboData = 'false';
                    $this->set(compact('pagingData', 'resultMode', 'resultMessage', 'validateDenshiChoboData'));
                    return;
                }
            }

            //処理中の買掛締データの存在チェックを行う
            $shimeShoriLogData = $dao->selectKaikakeShimeData($this->getLogonKigyoCode());
            if (count($shimeShoriLogData) > 0) {
                //待機画面に遷移
                $this->viewBuilder()->setTemplate('waiting');
                $this->set('resultMessage', $this->getWaitingMessage($shimeShoriLogData));
                return;
            }

            $pagingData = new PagingItem();
            if ($searchFormData['createDateTime'] === '') {
                $searchFormData['createDateTime'] = date_create('now')->format('Y/m/d H:i:s');
                //[WK_買掛締仕入先明細]ワークデータを作成
                $this->logger->debug('Tkf110Controller->loadView02：[WK_買掛締仕入先明細]ワークデータを作成');
                $dao->insertWorkBySearchCriteria($searchFormData['createDateTime'], $searchFormData);
                //初回は１ページ目を表示
                $pagingData->limit = (int)$searchFormData['pageLimit'];
                $pagingData->page = 1;
            } else {
                //[WK_買掛締仕入先明細]ワークデータ更新
                $this->logger->debug('Tkf110Controller->loadView02：[WK_買掛締仕入先明細]ワークデータ更新');
                $dao->updateWorkByMeisaiData($searchFormData['createDateTime'], $searchFormData);
                if ($searchFormData['selectKubunAllCheck']) {
                    $dao->updateWorkBySelectAllSelectKubun($searchFormData);
                }
                if ($searchFormData['alertKubunAllCheck']) {
                    $dao->updateWorkBySelectAllAlertKubun($searchFormData);
                }
                //指定ページへのページネーション
                $pagingData->limit = (int)$searchFormData['limit'];
                $pagingData->page = (int)$searchFormData['page'];
            }
            //[WK_買掛締仕入先明細]ワークデータのレコードを取得
            $this->logger->debug('Tkf110Controller->loadView02：[WK_買掛締仕入先明細]ワークデータのレコードを取得');
            $arrayData = $dao->selectWorkPagingItem($searchFormData['createDateTime'], $pagingData);
            $pagingData = $arrayData['pagingData'];
            $numberOfTarget = $arrayData['numberOfTarget'];
            if ($pagingData->total === 0) {
                $resultMode = 'error';
                $resultMessage = $this->getMessage(CODE_NO_RECORD);
            } else {
                $resultMode = '';
            }
            //再検索のとき、L_買掛締処理ログからデータを取得
            if ($searchFormData['searchAgainFlag'] === 'true') {
                $shimeResultData = $dao->selectKaikakeShimeForSearchAgain($searchFormData['shoriId']);
                if ((int)$shimeResultData['処理ｴﾗｰ件数'] > 0) {
                    $resultMode = 'again';
                    $resultMessage = ($shimeResultData['処理済件数'] + $shimeResultData['処理ｴﾗｰ件数']) . ' 件中、'
                        . ($shimeResultData['処理ｴﾗｰ件数'])
                        . ' 件の仕入先処理でエラーとなりました。処理が完了していない仕入先については、再度処理を行ってください。';
                }
            }
        } catch (AspitException $e) {
            $resultMode = 'error';
            $resultMessage = $e->getMessage();
        }

        //View変数の初期化
        $this->set(compact('pagingData', 'resultMode', 'resultMessage', 'searchFormData', 'validateDenshiChoboData', 'numberOfTarget'));
    }

    /**
     * バッチ処理待機画面表示処理。
     *
     * URL:/ASPIT_BASE/food/kaikake/tkf110/loadView03 で呼ばれる。
     */
    public
    function loadView03()
    {
        $this->logger->operation('バッチ処理待機画面表示');
        $this->logger->debug('Tkf110Controller->loadView03：バッチ処理待機画面表示処理');

        $dao = new Tkf110Dao($this);
        //・変数初期化処理
        $meisaiFormData = $this->request->getData()
            + [
                'shoriId' => 0,
                'batchId' => '0',
            ];
        $meisaiFormData['retryCount'] = $meisaiFormData['retryCount'] === null ? 0 : (int)$meisaiFormData['retryCount'];
        try {
            $batchStatus = $this->selectBatchStatus($meisaiFormData['batchId']);
            if ($batchStatus['resultCode'] === CODE_COMMAND_ERROR) {
                //バッチ起動失敗
                if ($meisaiFormData['retryCount'] >= 3) {
                    $dao->updateShoriLogToError($meisaiFormData['shoriId']);
                    $resultMessage = $batchStatus['resultMessage'];
                    $exeStatusFlag = 'error';
                    //View変数の初期化
                    $this->set(compact('resultMessage', 'exeStatusFlag'));
                    return;
                } else {
                    $resultMessage = '';
                    $exeStatusFlag = 'retry';
                    //View変数の初期化
                    $this->set(compact('resultMessage', 'exeStatusFlag'));
                    return;
                }
            }
            //買掛締バッチの処理状況を取得する
            $kaikakeShimeShoriLogData = $dao->selectKaikakeShimeShoriLogData($meisaiFormData['shoriId']);
        } catch (AspitException $e) {
            $this->logger->error('Tkf110Controller->update：dao->updateByWork失敗：' . strval($e));
            $resultMessage = $e->getMessage();
            $exeStatusFlag = 'error';
            //View変数の初期化
            $this->set(compact('resultMessage', 'exeStatusFlag'));
            return;
        }

        //データチェック
        if ($kaikakeShimeShoriLogData['処理ｽﾃｰﾀｽ'] >= 100) {
            if ($kaikakeShimeShoriLogData['処理ｽﾃｰﾀｽ'] === '999') {
                $exeStatusFlag = 'error';
                $resultMessage = '買掛締め処理中にエラーが発生しました。再度 「検索」 ボタン押下してやり直してください。';
            } else {
                $exeStatusFlag = 'success';
                $resultMessage = '';
            }
        } else {
            $exeStatusFlag = 'process';
            if ($kaikakeShimeShoriLogData['処理中仕入先名'] === '') {
                $resultMessage = '処理開始準備中です・・・・・・';
            } else {
                $resultMessage = $kaikakeShimeShoriLogData['処理中仕入先名'] . 'の処理中です。';
                $resultMessage .= '（' . ($kaikakeShimeShoriLogData['処理済件数'] + $kaikakeShimeShoriLogData['処理ｴﾗｰ件数']);
                $resultMessage .= '／' . $kaikakeShimeShoriLogData['処理対象仕入先総数'] . '）  ※当画面を閉じても処理は続行されます。';
            }
        }
        //View変数の初期化
        $this->set(compact('resultMessage', 'exeStatusFlag'));
    }

    /**
     * 明細更新処理。
     *
     * URL:/ASPIT_BASE/food/kaikake/tkf110/updateCheck で呼ばれる。
     */
    public
    function updateCheck()
    {
        $this->logger->operation('明細更新前処理');
        $this->logger->debug('Tkf110Controller->updateCheck：明細更新前処理：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $meisaiFormData = $this->request->getData()
            + [
                'kigyoCd' => $this->getLogonKigyoCode(),
                'userId'  => $this->getAspitSession()->logonUserId(),
                'aspitId' => $this->getAspitSession()->aspitId(),
            ];
        $dao = new Tkf110Dao($this);

        try {
            //[WK_買掛締仕入先明細]ワークデータ更新
            $this->logger->debug('Tkf110Controller->update：[WK_買掛締仕入先明細]ワークデータ更新');
            $dao->updateWorkByMeisaiData($meisaiFormData['createDateTime'], $meisaiFormData);
            //明細更新前チェック
            $resultFlag = $dao->checkIsanExists($meisaiFormData['createDateTime']);
        } catch (AspitException $e) {
            //返却形式をJSON指定
            $this->response->type('json');
            //結果返却
            $resultFlag = false;
            $resultCode = $e->getCode();
            $this->set(compact('resultFlag', 'resultCode'));
            return;
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $resultCode = CODE_SUCCESSFUL;
        $this->set(compact('resultFlag', 'resultCode'));
    }

    /**
     * 明細更新処理。
     *
     * URL:/ASPIT_BASE/food/kaikake/tkf110/update で呼ばれる。
     */
    public
    function update()
    {
        $this->logger->operation('登録処理');
        $this->logger->debug('Tkf110Controller->update：登録処理：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $exeStatusFlag = false;
        $session = $this->getAspitSession();
        $meisaiFormData = $this->request->getData()
            + [
                'kigyoCd' => $this->getLogonKigyoCode(),
                'userId'  => $session->logonUserId(),
                'aspitId' => $session->aspitId(),
            ];
        str_pad($meisaiFormData['shimeM'], 2, '0', STR_PAD_LEFT);
        $dao = new Tkf110Dao($this);
        $result = [];
        $shoriId = 0;

        try {
            //処理中の買掛締データの存在チェックを行う
            $shimeShoriLogData = $dao->selectKaikakeShimeData($this->getLogonKigyoCode());
            if (count($shimeShoriLogData) > 0) {
                $exeStatusFlag = true;
            }

            if (!$exeStatusFlag) {
                //検索実行～実行ボタン押下までの間に処理が完了したレコードが無いかチェック
                if (!$dao->selectExistShimeShoriLog_Complete($this->getLogonKigyoCode(), $meisaiFormData['createDateTime'])) {
                    //ワークデータの更新と処理IDの取得
                    $shoriId = $dao->insertShimeData($meisaiFormData);
                    //バッチ起動
                    $command = AspitPath::getPathOfBatchDotNet() . '\TKP110\TKP110.exe ' . $shoriId;
                    $result = $this->requestBatchCommand($command);
                    if ($result['batchId'] === '') {
                        $dao->updateShoriLogToError($shoriId);
                    }
                } else {
                    $result = [
                        'resultMessage' => '他ユーザにより処理が実行されました。再度 「検索」 ボタン押下してやり直してください。',
                    ];
                }
            }
        } catch (AspitException $e) {
            $result = [
                'resultCode'    => $e->getCode(),
                'resultMessage' => $e->getMessage(),
            ];
            $this->logger->error('Tkf110Controller->update：' . strval($e));
        }
        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $result += ['exeStatusFlag' => $exeStatusFlag, 'shoriId' => $shoriId];
        $this->set($result);
    }

    /**
     * コントローラーのアクションロジックの後、ビューが描画される前に発動する Controller.beforeRender イベント中に呼ばれる。
     *
     * @param \Cake\Event\Event $event The beforeRender event.
     * @return \Cake\Http\Response|null
     */
    public
    function beforeRender(Event $event)
    {
        //・テーマを指定
        $requireSmartphone = False;
        $requireTablet = False;
        if ($requireSmartphone && $this->isSmartphone()) {
            $this->viewBuilder()->setTheme('Smartphone');
        }
        if ($requireTablet && $this->isTablet()) {
            $this->viewBuilder()->setTheme('Tablet');
        }
        //・BaseAspitFoodController.phpの処理を呼ぶ
        return parent::beforeRender($event);
    }

//↓以下の３つは各画面で個別に実装する事。

    /**
     * FCModeの返却。
     *
     * @return string FCMode。
     * @see \App\Controller\Food\BaseAspitFoodController
     */
    public
    function getFCMode(): string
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
     * @see \App\Controller\Food\BaseAspitFoodController
     */
    public
    function getTenpoKubun(): string
    {
        return TenpoKubun::ALL;
    }

    /**
     * 閉店基点日の返却。
     *
     * @return string 閉店基点日。
     * @throws AspitException DBエラー発生時
     * @see \App\Controller\Food\BaseAspitFoodController
     */
    public
    function getBaseDate(): string
    {
        if ($this->baseDate === NULL) {
            //・決算日・月度フラグから起点日取得
            $dao = new MKigyoDao($this);
            $this->baseDate = $dao->selectBaseDateByKessanDay($this->getFCMode(), $this->getTenpoKubun());
        }
        return $this->baseDate;
    }
}
