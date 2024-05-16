
    /**
     * {ActionName}。
     *
     * TODO: このサンプルでは、サンプルバッチSPL060/SPL060.exe により帳票生成を行うようにリクエストします。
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
                'createDateTime' => '',
                'batchId'        => '',
            ];
        $dao = new {ProgramId}Dao($this);
        $shoriId = '';
        $batchId = '';

        //TODO: 業務要件に応じて実装してください。
        try {
            if ($requestData['createDateTime']) {
                //ワーク作成済：出力のみ
                $execKubun = '2';
            } else {
                //プレビュー：ワーク作成と出力
                $execKubun = '3';
                $requestData['createDateTime'] = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
            }

            //・トランザクション処理
            $shoriId = $this->transaction(function () use ($dao, $requestData) {
                //・ワークに抽出条件を登録
                //TODO: 抽出条件をワークに登録する代わりに、PHP側でワーク登録することも可能
                $this->logger->debug('{ProgramId}Controller->{methodName}：[W_抽出条件]へワークデータ登録');
                $dao->insertWConditionByCriteria($requestData['createDateTime'], $requestData, true);
                //・プレビューログテーブルに保存
                return $dao->insertPreviewLogTables($requestData['createDateTime'], $requestData, $this->getProgramId());
            }, $dao->getConnectionNo());

            //・プレビュー用サンプルバッチを起動： SPL060/SPL060.exe 実行区分（2:出力のみ、3:プレビュー） バッチ処理ID プレビューログID ワーク作成日時 AspitId
            $command = AspitPath::getPathOfBatchDotNet() . DS . 'SPL060' . DS . 'SPL060.exe ' . $execKubun . ' {batchId} ' . $shoriId . ' "' . $requestData['createDateTime'] . '" "' . $this->getAspitSession()->aspitId() . '"';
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
        $this->set(compact('resultCode', 'batchId', 'shoriId'));
    }
