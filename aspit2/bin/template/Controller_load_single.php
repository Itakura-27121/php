
    /**
     * {ActionName}HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/{category}/{programId}/{methodName} で呼ばれる。
     */
    public function {methodName}()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('{ActionName}HTML読み込み処理');
        $this->logger->debug('{ProgramId}Controller->{methodName}：{ActionName}HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        $dao = new {ProgramId}Dao($this);

        try {
            //・設定リストの取得
            $settingList = $dao->selectSettingList();
            if ($settingList) {
                $resultCode = CODE_SUCCESSFUL;
            } else {
                $resultCode = CODE_NO_RECORD;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('{ProgramId}Controller->{methodName}：HTML読み込みデータ取得処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        //TODO: CTPファイルの処理に渡す値を指定
        $this->set(compact('resultCode', 'settingList'));
    }
