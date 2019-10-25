
    /**
     * {ActionName}。
     *
     * TODO: 帳票生成待ち合わせでは、'batchId' と 'fileName' が必須です。
     *
     * URL:/ASPIT_BASE/food/{category}/{programId}/{methodName} で呼ばれる。
     */
    public function {methodName}()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('待ち合わせ処理');
        $this->logger->debug('{ProgramId}Controller->{methodName}：{ActionName}' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        //TODO: リクエストデータにキーが来たり来なかったりすることがある場合は、デフォルト値を追加設定すると良い。
        $requestData = $this->request->getData();
        $requestData += [
            'batchId'  => '',
            'fileName' => '',
        ];
        $batchId = $requestData['batchId'];
        $fileName = $requestData['fileName'];

        //・バッチ処理の問い合わせ結果取得および、帳票ファイルの存在チェック
        $result = $this->selectBatchStatusAndCheckPdf($batchId, $fileName);

        //・JSON形式で結果返却
        $this->response->type('json');
        $this->set($result);
    }
