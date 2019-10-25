
    /**
     * アップロード処理。
     *
     * URL:/ASPIT_BASE/food/{category}/{programId}/{methodName} で呼ばれる。
     */
    public function {methodName}()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('アップロード処理');
        $this->logger->debug('{ProgramId}Controller->{methodName}：アップロード処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: $this->request からの入力受け取りなど
        $resultCode = CODE_SUCCESSFUL;

        //・アップロードされたファイルに対する処理
        //TODO: 業務要件に応じて実装してください。
        //TODO: アップロードはまだテンプレートとして提供可能な実装パターンが確立していません。

        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（AspitFoodViewの指定・各種パスの初期化・業務基盤View変数の設定）
        parent::initializeForIFrame();

        //・画面固有View変数の初期化
        //TODO: {methodName}.ctpに渡す値を指定
        $this->set(compact('resultCode'));
    }
