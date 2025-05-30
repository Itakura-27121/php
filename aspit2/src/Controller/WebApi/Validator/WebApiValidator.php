<?php

namespace App\Controller\WebApi\Validator;

use App\Common\Exception\AspitWebApiException;
use App\Common\Logger\AspitLogger;
use Exception;


/**
 * WebAPI用のリクエストデータ検査処理ユーティリティ。
 *
 * @category Validator
 * @version  Rev 25.4.25  V2A9-1036 「ASPIT」売上管理システム　データ出力用API公開の件（s-1325） by 吉村
 */
abstract class WebApiValidator
{
    /** @var string 検査対象の名前 */
    protected $name;
    /** @var callable|null カスタムバリデータ */
    protected $customValidator;

    /**
     * サブクラスで実装するリクエストデータ検査処理。
     *
     * @param array $requestData リクエストデータ
     * @return string 検査エラーメッセージ。正常時は空（''）を返却する。
     */
    public function validate(array $requestData): string
    {
        //値の取り出し
        $data = array_key_exists($this->name, $requestData) ? $requestData[$this->name] : '';

        if (is_array($data)) {
            $array = $data;
        } else {
            $array = [$data];
        }
        $validator = $this->customValidator;

        foreach ($array as $value) {
            $result = $this->validateValue($value);
            if ($result) {
                return $result;
            }
            if (is_callable($validator)) {
                //カスタムバリデータ
                try {
                    $result = $validator($value);
                    if ($result > '') {
                        return $result;
                    }
                } catch (Exception $e) {
                    return $e->getMessage();
                }
            }
        }
        return '';
    }

    /**
     * データ検査処理。
     *
     * @param string $value データ
     * @return string 検査エラーメッセージ。正常時は空（''）を返却する。
     */
    protected abstract function validateValue(string $value): string;

    /**
     * WebAPI向けの一括パラメータ検査の実行。
     *
     * 正常時は特に何も返却せず、検査エラー時にAspitWebApiExceptionをthrowする。
     *
     * @param array            $requestData リクエストデータ
     * @param array            $validators  検査内容リスト
     * @param AspitLogger|null $logger      ロガー
     * @param string           $logPrefix   デバッグログのプレフィックス
     * @throws AspitWebApiException パラメータ検査エラー時
     */
    public static function validateAll(array $requestData, array $validators, AspitLogger $logger = null, string $logPrefix = '')
    {
        $messages = [];
        foreach ($validators as $validator) {
            $message = $validator->validate($requestData);
            if (!empty($message)) {
                //検証エラー
                $messages[] = $message;
                if ($logger) {
                    $logger->debug($logPrefix . $message);
                }
            }
        }
        if (!empty($messages)) {
            throw new AspitWebApiException('Validation failed', $messages);
        }
    }
}
