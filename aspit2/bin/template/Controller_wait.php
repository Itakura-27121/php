
    /**
     * 待ち合わせ処理。
     *
     * URL:/ASPIT_BASE/food/{category}/{programId}/{methodName} で呼ばれる。
     */
    public function {methodName}()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('待ち合わせ処理');
        $this->logger->debug('{ProgramId}Controller->{methodName}：待ち合わせ処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: $this->request からの入力受け取りや {ProgramId}Dao からデータ取得など
        //TODO: 帳票待ち合わせ処理ならば、$this->selectBatchStatusAndCheckPdf($this->request->getData('batchId'), $this->request->getData('fileName'));
        $result = [
            'resultCode'    => CODE_SUCCESSFUL,
            'resultMessage' => '',
        ];

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set($result);
    }
