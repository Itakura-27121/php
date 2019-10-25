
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
        //TODO: $this->request からの入力受け取りなど
        $dao = new {ProgramId}Dao($this);
        $shoriId = '';
        $batchId = '';
        
        //画面から検索値を取得
        $requestData = $this->request->getData();
        
        try {
            //TODO: 以下の部分はサンプルなので、実処理に合わせて修正すること
            
            //トランザクション処理
            list($batchSqlId, $shoriId) = $this->transaction(function () use ($dao, $requestData) {
                $createDateTime = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);
                
                //ワークデータの登録SQLを[Z_バッチ実行SQL]に登録
                $batchSqlId = $dao->insertBatchSql_ForInsertWork($createDateTime, $requestData);
                //ダウンロードログテーブルに保存
                $shoriId = $dao->insertDownloadLogTables($createDateTime, $requestData, $this->getProgramId());
                
                return [$batchSqlId, $shoriId];
            }, $dao->getConnectionNo());
            
            //・ダミーバッチを起動： Dummy/Dummy.exe 処理ID バッチSQLID
            $command = AspitPath::getPathOfBatchDotNet() . DS . 'Dummy' . DS . 'Dummy.exe ' . $shoriId . ' ' . $batchSqlId;
            $this->logger->debug('{ProgramId}Controller->{methodName}：バッチ起動：' . $command);
            $result = $this->requestBatchCommand($command);
            $batchId = $result['batchId'];
            if ($batchId === '') {
                $resultCode = $result['resultCode'];
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
            if ($resultCode !== CODE_SUCCESSFUL) {
                //バッチエラー時、ログから削除
                $dao->deleteDownloadLogTables($shoriId);
            }
            
        } catch (AspitException $e) {
            $this->logger->error('{ProgramId}Controller->{methodName}：Exe起動処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'batchId', 'shoriId', 'requestData'));
    }
