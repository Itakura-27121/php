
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
        $requestData = $this->request->getData();
        $dao = new {ProgramId}Dao($this);

        //・登録処理
        //TODO: 業務要件に応じて実装してください。
        try {
            //・トランザクションテーブルへの登録
            //TODO: transaction()内がトランザクション処理となり、正常時は自動的にコミットされます。AspitException時はロールバックされます。
            //TODO: transaction()に渡すfunction()に渡した引数は値渡しなので、結果がほしい場合はreturnしてください。
            $this->transaction(function () use ($dao, $requestData) {
                $updateDateTime = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);
                return $dao->insertRecord($requestData, $updateDateTime);
            }, $dao->getConnectionNo());

            $this->logger->debug('{ProgramId}Controller->{methodName}：{ActionName}成功');
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_INSERT_SUCCESSFUL);
        } catch (AspitException $e) {
            $this->logger->error('{ProgramId}Controller->{methodName}：{ActionName}エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->response->type('json');
        $this->set(compact('resultCode', 'resultMessage'));
    }
