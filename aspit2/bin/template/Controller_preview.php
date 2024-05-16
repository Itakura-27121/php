
    /**
     * {ActionName}。
     *
     * TODO: このサンプルでは、共通関数requestPdf() により帳票生成をリクエストします。
     * TODO: 成功時は$result['resultCode'] === CODE_SUCCESSFULとなり、$result['fileName']に帳票ファイル名が格納されます。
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
        $dao = new {ProgramId}Dao($this);
        $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);

        //TODO: 業務要件に応じて実装してください。
        try {
            //・ワークデータを登録
            $dao->insertWorkForPdf($createDateTime);
            //・ワーク抽出ＳＱＬ構築と存在チェック
            $pdfSql = $dao->selectExistWorkAndGetPdfSql($createDateTime);
        } catch (AspitException $e) {
            $this->logger->error('{ProgramId}Controller->{methodName}：{ActionName}エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $batchId = '';
            $fileName = '';

            //・JSON形式で結果返却
            $this->set(compact('resultCode', 'resultMessage', 'batchId', 'fileName'));
            return;
        }
        //・帳票出力要求の送信－＞待ち合わせ用の処理IDの取得
        $result = $this->requestPdf('sample_2.xml', $pdfSql);

        //・JSON形式で結果返却
        $this->set($result);
    }
