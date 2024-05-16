
    /**
     * {ActionName}。
     *
     * URL:/ASPIT_BASE/food/{category}/{programId}/{methodName} で呼ばれる。
     */
    public function {methodName}()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('{ActionName}');
        $this->logger->debug('{ProgramId}Controller->{methodName}：{ActionName}' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        //TODO: リクエストデータにキーが来たり来なかったりすることがある場合は、デフォルト値を追加設定すると良い。
        $requestData = $this->request->getData() +
            [
                'batchId' => '',
            ];

        //・バッチ処理の問い合わせ結果を取得（resultCode、resultMessage、processingRate）
        //TODO: 以下の部分はワーク生成待ち合わせ処理のサンプルなので、業務要件に合わせて改めて実装すること
        $batchStatus = $this->selectBatchStatus($requestData['batchId']);
        $resultCode = $batchStatus['resultCode'];
        $resultMessage = $batchStatus['resultMessage'];
        $status = +$batchStatus['processingRate'];
        if ($status > 100 && empty($resultMessage)) {
            $resultMessage = $this->getMessage(CODE_COMMAND_ERROR);
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage', 'status'));
    }
