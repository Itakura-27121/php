<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\WebApi\Sales;

//インポート
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitWebApiException;
use App\Common\Utility\DateTimeUtility;
use App\Controller\WebApi\Sales\Dao\ByMinuteAndCustomerBaseDao;
use App\Controller\WebApi\Validator\DateStringValidator;
use App\Controller\WebApi\Validator\FiscalMonthStringValidator;
use App\Controller\WebApi\Validator\NumericStringValidator;
use App\Controller\WebApi\Validator\NumericValidator;
use App\Controller\WebApi\Validator\WebApiValidator;
use Cake\Http\Response;
use Throwable;

/**
 * WebAPI（客層時間別集計データ）のコントローラー。
 *
 * URL:/ASPIT_BASE/webapi/sales/by-minute-and-customer-base と対応。
 *
 * @category Controller
 * @version  Rev 25.6.9  V2A9-1036 「ASPIT」売上管理システム　データ出力用API公開の件（s-1325） by 川﨑
 */
class ByMinuteAndCustomerBaseController extends BaseSalesController
{
    //region 定数
    /** 実験用API『version』が返却する定数。リビジョンと課題キーの数字を組み合わせている */
    private const VERSION = '250526.1036';
    //endregion

    //region WebAPIのメソッド
    /**
     * 客層時間別集計データの取得用API。
     *
     * URL:/ASPIT_BASE/webapi/sales/by-minute-and-customer-base と対応。
     *
     * @return Response
     */
    public function index(): Response
    {
        $this->request->allowMethod(['get']);
        $requestData = $this->getRequest()->getQuery();
        $this->logger->debug('ByMinuteAndCustomerBaseController->index : GET DATA＝' . var_export($requestData, true));

        try {
            //客層時間別集計データの取得メイン
            $data = $this->listLogicMain($requestData);
            //正常終了
            $statusCode = 200;
            $stringBody = json_encode($data, JSON_UNESCAPED_UNICODE);
        } catch (AspitWebApiException $e) {
            //リクエストパラメータ検証結果NG時
            $this->logger->debug($e->getTraceAsString());
            $statusCode = 400;
            $stringBody = $e->getStringBody();
        } catch (Throwable $e) {
            //DBエラー等
            $this->logger->error('ByMinuteAndCustomerBaseController->index：サーバ処理エラー', $e);
            $statusCode = 500;
            if ($e instanceof AspitException) {
                $message = $e->getMessage();
            } else {
                $message = getAspitMessage(CODE_UNEXPECTED_ERROR);
            }
            $stringBody = json_encode(['messages' => [$message]], JSON_UNESCAPED_UNICODE);
        }

        //JSONで結果返却
        $this->disableAutoRender();
        $this->response = $this->response->withType('application/json')->withStatus($statusCode)->withStringBody($stringBody);
        return $this->response;
    }

    /**
     * 客層時間別集計データの件数の取得用API。
     *
     * URL:/ASPIT_BASE/webapi/sales/by-minute-and-customer-base/count と対応。
     *
     * @return Response
     */
    public function count(): Response
    {
        $this->request->allowMethod(['get']);
        $requestData = $this->getRequest()->getQuery();
        $this->logger->debug('ByMinuteAndCustomerBaseController->count : GET DATA＝' . var_export($requestData, true));

        try {
            //客層時間別集計データの件数取得メイン
            $data = $this->listLogicMain($requestData, true);
            //正常終了
            $statusCode = 200;
            $stringBody = json_encode($data, JSON_UNESCAPED_UNICODE);
        } catch (AspitWebApiException $e) {
            //リクエストパラメータ検証結果NG時
            $this->logger->debug($e->getTraceAsString());
            $statusCode = 400;
            $stringBody = $e->getStringBody();
        } catch (Throwable $e) {
            //DBエラー等
            $this->logger->error('ByMinuteAndCustomerBaseController->count：サーバ処理エラー', $e);
            $statusCode = 500;
            if ($e instanceof AspitException) {
                $message = $e->getMessage();
            } else {
                $message = getAspitMessage(CODE_UNEXPECTED_ERROR);
            }
            $stringBody = json_encode(['messages' => [$message]], JSON_UNESCAPED_UNICODE);
        }

        //JSONで結果返却
        $this->disableAutoRender();
        $this->response = $this->response->withType('application/json')->withStatus($statusCode)->withStringBody($stringBody);
        return $this->response;
    }

    /**
     * 客層時間別集計データの取得処理メイン。
     *
     * @param array $requestData リクエストデータ
     * @param bool  $isCount     件数取得の場合true
     * @return array 取得結果データ
     * @throws AspitWebApiException リクエストパラメータ検証結果NG時
     * @throws AspitDatabaseException データベースエラー時
     */
    private function listLogicMain(array $requestData, bool $isCount = false): array
    {
        //リクエストパラメータ検証
        $validators = [
            new NumericValidator('company_code', false, 0, 1, 99999999),
            new NumericValidator('store_code', false, 0, 1, 9999),
            new NumericStringValidator('company_store_code', false, 12),
            new NumericValidator('fiscal_year_from', false, 0, intval(DateTimeUtility::MIN_YEAR), intval(DateTimeUtility::MAX_YEAR)),
            new NumericValidator('fiscal_year_to', false, 0, intval(DateTimeUtility::MIN_YEAR), intval(DateTimeUtility::MAX_YEAR)),
            new FiscalMonthStringValidator('fiscal_month_from', false),
            new FiscalMonthStringValidator('fiscal_month_to', false),
            new DateStringValidator('date_from', false),
            new DateStringValidator('date_to', false),
        ];
        $requestData += ['company_code' => '', 'store_code' => [], 'company_store_code' => [], 'fiscal_year_from' => '', 'fiscal_year_to' => '', 'fiscal_month_from' => '', 'fiscal_month_to' => '', 'date_from' => '', 'date_to' => ''];
        if (!$isCount) {
            if (!isset($requestData['count']) || $requestData['count'] === '') {
                $requestData['count'] = '20';
            }
            if (!isset($requestData['offset']) || $requestData['offset'] === '') {
                $requestData['offset'] = '0';
            }
            $validators[] = new NumericValidator('offset', true, 0, 0, PHP_INT_MAX);
            $validators[] = new NumericValidator('count', true, 0, 1, 100);
        }
        WebApiValidator::validateAll($requestData, $validators, $this->logger, 'ByMinuteAndCustomerBaseController->listLogicMain : ');

        //テーブルの値を参照
        $dao = new ByMinuteAndCustomerBaseDao($this);
        if ($isCount) {
            //件数取得処理
            $count = $dao->selectCount($requestData);
            return compact('count');
        } else {
            //リスト取得処理
            $count = intval($requestData['count']);
            $offset = intval($requestData['offset']);
            $list = $dao->selectList($requestData, $offset, $count + 1);
            if (count($list) > $count) {
                $hasNext = true;
                array_pop($list);
            } else {
                $hasNext = false;
            }
            return compact('list', 'hasNext');
        }
    }


    /**
     * WebAPIの動作確認用API。
     *
     * URL:/ASPIT_BASE/webapi/sales/by-minute-and-customer-base/version と対応。
     *
     * @return Response
     */
    public function version(): Response
    {
        $this->request->allowMethod(['get']);
        $this->logger->debug('ByMinuteAndCustomerBaseController->version : GET DATA＝' . var_export($this->getRequest()->getQuery(), true));

        $data = ['version' => self::VERSION];

        //JSONで結果返却
        $this->autoRender = false;
        $this->response = $this->response->withType('application/json')->withStringBody(json_encode($data, JSON_UNESCAPED_UNICODE));
        return $this->response;
    }
    //endregion
}
