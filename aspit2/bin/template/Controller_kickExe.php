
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
                'protoName' => '',
            ];
        $dao = new {ProgramId}Dao($this);
        $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
        $batchId = '';
        
        //TODO: 以下の部分はワーク生成のサンプルなので、業務要件に合わせて改めて実装すること
        try {
            //・ワークに抽出条件を登録
            $this->logger->debug('{ProgramId}Controller->{methodName}：[W_バッチ連携抽出条件]へワークデータ登録');
            $dao->insertWConditionByCriteria($createDateTime, $requestData);

            //・ワーク生成用サンプルバッチを起動： SPL060/SPL060.exe 実行区分（1:検索実行） バッチ処理ID プレビューログID ワーク作成日時 AspitId
            $command = AspitPath::getPathOfBatchDotNet() . DS . 'SPL060' . DS . 'SPL060.exe 1 {batchId} 0 "' . $createDateTime . '" "' . $this->getAspitSession()->aspitId() . '"';
            $this->logger->debug('{ProgramId}Controller->{methodName}：バッチ起動：' . $command);
            $result = $this->requestBatchCommand($command);
            $batchId = $result['batchId'];
            if ($batchId === '') {
                $resultCode = $result['resultCode'];
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
            $resultMessage = $result['resultMessage'];
        } catch (AspitException $e) {
            $this->logger->error('{ProgramId}Controller->{methodName}：{ActionName}エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage', 'batchId', 'createDateTime'));
    }
