<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Xxx03test;

//インポート
use App\Common\Exception\AspitException;

/**
 * 画面遷移のテスト用コントローラー（画面２）。
 *
 * URL:/ASPIT_BASE/food/xxx03test/pageMoveTest2/ と対応
 *
 * @category Controller
 */
class PageMoveTest2Controller extends BaseAspitTestController
{
    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/xxx03test/pageMoveTest2/index で呼ばれる
     *
     * TODO: 画面遷移がかかわるときはこのメソッドでデータ引継が必要
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        $this->logger->debug('画面遷移のテスト用画面（画面２）初期表示');
        $this->logger->debug('PageMoveTest2Controller->index：画面表示');

        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(0, 0);
        $this->browserTitle = '画面遷移テスト（画面２）';
        $this->mainTitle = '画面遷移テスト（画面２）';

        //・変数初期化処理
        $initializeSearchFlag = false; //初期表示時に検索するかどうか
        $searchFormData = [
            'numberValue'   => 1,
            'textValue'     => '',
            'boolValue'     => false,
            'returnToTest1' => false,
        ];
        $requestData = $this->request->getData() + [
                'isReturnToThis' => 0, //戻る遷移かどうか
                'moveFrom'       => '', //遷移元プログラムID
                'criteriaJson'   => '', //戻る遷移用の情報
            ];

        // TODO: 画面遷移かどうかの判断が必要。「戻る」遷移は特別扱い。
        if ($requestData['isReturnToThis']) {
            // TODO: 「戻る」遷移の場合、次画面で仕込んだ情報を復元する。
            // 戻るボタンにより遷移してきた－＞検索条件を復元して、初期表示時に検索する
            $pageMoveTest1Criteria = json_decode($requestData['criteriaJson'], true);
            $searchFormData = $pageMoveTest1Criteria + $searchFormData;
            $initializeSearchFlag = true;
        } else {
            // TODO: 「戻る」遷移でない場合は、遷移元画面によって処理を変えることが可能
            switch ($requestData['moveFrom']) {
                case 'pageMoveTest1':
                    // 画面１からの遷移－＞numberValueとtextValueとboolValueを引き継いで、初期表示時に検索する
                    $searchFormData['returnToTest1'] = true;
                    $searchFormData['criteriaJson'] = $requestData['criteriaJson'];
                    if (array_key_exists('numberValue', $requestData)) {
                        $searchFormData['numberValue'] = $requestData['numberValue'];
                    }
                    if (array_key_exists('textValue', $requestData)) {
                        $searchFormData['textValue'] = $requestData['textValue'];
                    }
                    if (array_key_exists('boolValue', $requestData)) {
                        $searchFormData['boolValue'] = $requestData['boolValue'];
                    }
                    $initializeSearchFlag = true;
                    break;
                default:
                    // データ引継なし
                    break;
            }
        }


        //・画面JavaScriptの変数初期化用配列への追加
        $this->addJsBoolParameter('INITIALIZE_SEARCH_FLAG', $initializeSearchFlag);
        $this->addJsUrlParameter('URL_LOAD_VIEW02', 'pageMoveTest2', 'loadView02');

        //・画面固有View変数の初期化
        $this->set(compact('searchFormData'));
    }

    /**
     * 明細表示処理。
     *
     * URL:/ASPIT_BASE/food/xxx03test/page-move-test2/load-view02 で呼ばれる。
     */
    public function loadView02()
    {
        $this->logger->operation('明細表示処理');
        $this->logger->debug('PageMoveTest2Controller->loadView02：明細表示処理：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $meisaiFormData = $this->request->getData()
            + [
                'numberValue' => '1',
                'textValue'   => '',
                'boolValue'   => false,
            ];

        //View変数の初期化
        $this->set(compact('meisaiFormData'));
    }
}
