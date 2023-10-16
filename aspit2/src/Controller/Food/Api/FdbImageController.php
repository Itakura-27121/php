<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Api;

//インポート
use App\Common\Enum\ConnectionNo;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Controller\BaseAspitController;
use App\Controller\Food\Api\Dao\FdbInfoDao;


/**
 * FDB画像表示処理用のコントローラー。
 *
 * マスタ用。Master/ShokuzaiFileUploadControllerで使われている。
 *
 * URL:/ASPIT_BASE/food/api/fdb-image/ と対応。
 *
 * @category Controller
 * @version  Rev 19.1.9   No.18_041 食材マスタ関連機能改修(s-715,s-756,s-798,s-797,s-802,s-847,s-859,s-873) 新規作成 by 吉村
 */
class FdbImageController extends BaseAspitController
{
    /**
     * 初期処理。
     */
    public function initialize()
    {
        //・BaseAspitControllerの処理を呼ぶ
        parent::initialize();
        //・画面利用可否チェック無効
        $this->AspitAuth->disableAuthorizeValidator();
    }

    /**
     * URL:/ASPIT_BASE/food/api/fdb-image/index はshowと同じ。
     */
    public function index()
    {
        return $this->show();
    }

    /**
     * FDB画像表示処理。
     *
     * URL:/ASPIT_BASE/food/api/fdb-image/show で呼ばれる。
     */
    public function show()
    {
        $requestData = $this->request->getQuery() + ['kigyoCode' => 0, 'shiiresakiCode' => 0, 'shiiresakiShokuzaiCode' => ''];
        $this->logger->debug('FdbImageController->index：FDB画像表示処理' . var_export($requestData, TRUE));

        try {
            $dao = new FdbInfoDao($this);
            //・FDB情報の取得
            $fdbInfo = $dao->selectFdbInfo($requestData);
            $contentType = $dao->selectContentType($fdbInfo);
            if (in_array($contentType, FdbInfoDao::IMAGE_TYPE_LIST)) {
                //・添付ファイル情報の取得（PDOでは取得できないため、SQLSrvドライバーを使用する）
                $connectionInformation = ConnectionNo::getConnectionInformation(ConnectionNo::STANDARD);
                $dsnInfo = array_reduce(explode(';', $connectionInformation['dsn']),
                    function (array $carry, string $item) {
                        $array = explode('=', $item);
                        if (count($array) >= 2) {
                            if (strContains($array[0], 'server')) {
                                $carry['server'] = $array[1];
                            } else if (strContains($array[0], 'database')) {
                                $carry['database'] = $array[1];
                            }
                        }
                        return $carry;
                    }, []);
                $serverName = $dsnInfo['server'];
                $connectionInfo = [
                    'Database' => $dsnInfo['database'],
                    'UID'      => $connectionInformation['user'],
                    'PWD'      => $connectionInformation['pass'],
                ];
                $image = $dao->selectFdbImage($serverName, $connectionInfo, $fdbInfo);
                //レスポンス設定
                $this->autoRender = false;
                $response = $this->response;
                $response = $response->withType($contentType);
                return $response->withStringBody($image);
            } else {
                return $this->response;
            }
        } catch (AspitNoRecordException $e) {
            $this->logger->error('FdbImageController->index：FDB画像レコード無し');
            return $this->response;
        } catch (AspitException $e) {
            $this->logger->error('FdbImageController->index：FDB画像ロード失敗：' . strval($e));
            return $this->response;
        }
    }
}
