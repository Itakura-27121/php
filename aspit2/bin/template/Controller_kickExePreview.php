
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
        $requestData = $this->request->getData();
        $requestData += [
            'protoName' => '',
        ];
        $dao = new {ProgramId}Dao($this);
        $shoriId = '';
        $batchId = '';

        //TODO: 業務要件に応じて実装してください。
        try {
            //・設定リストの取得
            $settingList = $dao->selectSettingList();

            //・トランザクション処理
            list($batchSqlId, $shoriId) = $this->transaction(function () use ($dao, $requestData, $settingList) {
                $createDateTime = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);

                //・ワークデータの登録SQLを[Z_バッチ実行SQL]に登録
                $batchSqlId = $dao->insertBatchSql_ForInsertWork($createDateTime, $requestData);
                //・プレビューログテーブルに保存
                $shoriId = $dao->insertPreviewLogTables($createDateTime, $requestData, $settingList, $this->getProgramId());

                return [$batchSqlId, $shoriId];
            }, $dao->getConnectionNo());

            //帳票出力形式の設定値取得
            list($formatPage, $formatDate, $formatTime) = $dao->selectConfigurePdfData();

            //・プレビュー用サンプルバッチを起動： SPL060/SPL060.exe 帳票出力モード 処理ID バッチSQLID 出力形式(ページ番号) 出力形式(出力日付) 出力形式(出力時間)
            $command = AspitPath::getPathOfBatchDotNet() . DS . 'SPL060' . DS . 'SPL060.exe 2 ' . $shoriId . ' ' . $batchSqlId . ' ' . $formatPage . ' ' . $formatDate . ' ' . $formatTime;
            $this->logger->debug('{ProgramId}Controller->{methodName}：バッチ起動：' . $command);
            $result = $this->requestBatchCommand($command);
            $batchId = $result['batchId'];
            if ($batchId === '') {
                $resultCode = $result['resultCode'];
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
            if ($resultCode !== CODE_SUCCESSFUL) {
                //・バッチエラー時、ログから削除
                $dao->deletePreviewLogTables($shoriId);
            }
        } catch (AspitException $e) {
            $this->logger->error('{ProgramId}Controller->{methodName}：{ActionName}エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・JSON形式で結果返却
        $this->response->type('json');
        $this->set(compact('resultCode', 'batchId', 'shoriId', 'requestData'));
    }
