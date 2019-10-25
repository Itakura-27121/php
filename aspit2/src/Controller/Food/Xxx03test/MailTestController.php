<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Xxx03test;

//インポート
use App\Common\Exception\AspitException;
use App\Common\Utility\Mail;

/**
 * メール送信のテスト用コントローラー。
 *
 * URL:/ASPIT_BASE/food/xxx03test/mailTest/ と対応
 *
 * @category Controller
 */
class MailTestController extends BaseAspitTestController
{
    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/xxx03test/mailTest/index で呼ばれる
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        $this->logger->debug('メール送信のテスト用画面初期表示');
        $this->logger->debug('MailTestController->index：画面表示');

        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(0, 0);
        $this->browserTitle = 'メール送信テスト';
        $this->mainTitle = 'メール送信テスト';

        //・画面JavaScriptの変数初期化用配列への追加
        $this->addJsUrlParameter('URL_GET_MAIL_RESULT', 'mailTest', 'getMailResult');
    }


    /**
     * メール送信処理。
     *
     * URL:/ASPIT_BASE/food/xxx03test/mailTest/getMailResult で呼ばれる。
     */
    public function getMailResult()
    {
        $this->logger->operation('メール送信処理');
        $this->logger->debug('MailTestController->getMailResult：メール送信処理：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();


        //・メール送信
        $this->logger->debug('MailTestController->getMailResult：メール送信');
        try {
            if ($requestData['replyTo']) {
                if ($requestData['to']) {
                    if ($requestData['cc']) {
                        if ($requestData['bcc']) {
                            //ReplyTo・TO・CC・BCC…全部指定パターン
                            Mail::from($requestData['from'], $requestData['fromName'])
                                ->replyTo($requestData['replyTo'], $requestData['replyToName'])
                                ->to($requestData['to'], $requestData['toName'])
                                ->cc($requestData['cc'], $requestData['ccName'])
                                ->bcc($requestData['bcc'], $requestData['bccName'])
                                ->subject($requestData['subject'])
                                ->send($requestData['body']);
                        } else {
                            //ReplyTo・TO・CC
                            Mail::from($requestData['from'], $requestData['fromName'])
                                ->replyTo($requestData['replyTo'], $requestData['replyToName'])
                                ->to($requestData['to'], $requestData['toName'])
                                ->cc($requestData['cc'], $requestData['ccName'])
                                ->subject($requestData['subject'])
                                ->send($requestData['body']);
                        }
                    } else {
                        if ($requestData['bcc']) {
                            //ReplyTo・TO・BCC
                            Mail::from($requestData['from'], $requestData['fromName'])
                                ->replyTo($requestData['replyTo'], $requestData['replyToName'])
                                ->to($requestData['to'], $requestData['toName'])
                                ->bcc($requestData['bcc'], $requestData['bccName'])
                                ->subject($requestData['subject'])
                                ->send($requestData['body']);
                        } else {
                            //ReplyTo・TO
                            Mail::from($requestData['from'], $requestData['fromName'])
                                ->replyTo($requestData['replyTo'], $requestData['replyToName'])
                                ->to($requestData['to'], $requestData['toName'])
                                ->subject($requestData['subject'])
                                ->send($requestData['body']);
                        }
                    }
                } else {
                    if ($requestData['cc']) {
                        if ($requestData['bcc']) {
                            //ReplyTo・CC・BCC
                            Mail::from($requestData['from'], $requestData['fromName'])
                                ->replyTo($requestData['replyTo'], $requestData['replyToName'])
                                ->cc($requestData['cc'], $requestData['ccName'])
                                ->bcc($requestData['bcc'], $requestData['bccName'])
                                ->subject($requestData['subject'])
                                ->send($requestData['body']);
                        } else {
                            //ReplyTo・CC
                            Mail::from($requestData['from'], $requestData['fromName'])
                                ->replyTo($requestData['replyTo'], $requestData['replyToName'])
                                ->cc($requestData['cc'], $requestData['ccName'])
                                ->subject($requestData['subject'])
                                ->send($requestData['body']);
                        }
                    } else {
                        if ($requestData['bcc']) {
                            //ReplyTo・BCC
                            Mail::from($requestData['from'], $requestData['fromName'])
                                ->replyTo($requestData['replyTo'], $requestData['replyToName'])
                                ->bcc($requestData['bcc'], $requestData['bccName'])
                                ->subject($requestData['subject'])
                                ->send($requestData['body']);
                        } else {
                            //これはTO・CC・BCCが無いのでBadMethodCallExceptionになるパターン
                            Mail::from($requestData['from'], $requestData['fromName'])
                                ->replyTo($requestData['replyTo'], $requestData['replyToName'])
                                ->subject($requestData['subject'])
                                ->send($requestData['body']);
                        }
                    }
                }
            } else {
                if ($requestData['to']) {
                    if ($requestData['cc']) {
                        if ($requestData['bcc']) {
                            //TO・CC・BCC
                            Mail::from($requestData['from'], $requestData['fromName'])
                                ->to($requestData['to'], $requestData['toName'])
                                ->cc($requestData['cc'], $requestData['ccName'])
                                ->bcc($requestData['bcc'], $requestData['bccName'])
                                ->subject($requestData['subject'])
                                ->send($requestData['body']);
                        } else {
                            //TO・CC
                            Mail::from($requestData['from'], $requestData['fromName'])
                                ->to($requestData['to'], $requestData['toName'])
                                ->cc($requestData['cc'], $requestData['ccName'])
                                ->subject($requestData['subject'])
                                ->send($requestData['body']);
                        }
                    } else {
                        if ($requestData['bcc']) {
                            //TO・BCC
                            Mail::from($requestData['from'], $requestData['fromName'])
                                ->to($requestData['to'], $requestData['toName'])
                                ->bcc($requestData['bcc'], $requestData['bccName'])
                                ->subject($requestData['subject'])
                                ->send($requestData['body']);
                        } else {
                            //TO
                            Mail::from($requestData['from'], $requestData['fromName'])
                                ->to($requestData['to'], $requestData['toName'])
                                ->subject($requestData['subject'])
                                ->send($requestData['body']);
                        }
                    }
                } else {
                    if ($requestData['cc']) {
                        if ($requestData['bcc']) {
                            //CC・BCC
                            Mail::from($requestData['from'], $requestData['fromName'])
                                ->cc($requestData['cc'], $requestData['ccName'])
                                ->bcc($requestData['bcc'], $requestData['bccName'])
                                ->subject($requestData['subject'])
                                ->send($requestData['body']);
                        } else {
                            //CC
                            Mail::from($requestData['from'], $requestData['fromName'])
                                ->cc($requestData['cc'], $requestData['ccName'])
                                ->subject($requestData['subject'])
                                ->send($requestData['body']);
                        }
                    } else {
                        if ($requestData['bcc']) {
                            //BCC
                            Mail::from($requestData['from'], $requestData['fromName'])
                                ->bcc($requestData['bcc'], $requestData['bccName'])
                                ->subject($requestData['subject'])
                                ->send($requestData['body']);
                        } else {
                            //これはTO・CC・BCCが無いのでBadMethodCallExceptionになるパターン
                            Mail::from($requestData['from'], $requestData['fromName'])
                                ->subject($requestData['subject'])
                                ->send($requestData['body']);
                        }
                    }
                }
            }
            $this->logger->debug('MailTestController->getMailResult：メール送信：成功');
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = 'メール送信に成功しました';
        } catch (\BadMethodCallException $ex) {
            $this->logger->error('MailTestController->getMailResult：メール送信：失敗', $ex);
            $resultCode = CODE_UNEXPECTED_ERROR;
            $resultMessage = 'メール送信に失敗しました';
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }
}
