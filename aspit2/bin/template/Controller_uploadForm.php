
    /**
     * {ActionName}。
     *
     * TODO: <iframe>内となるため、initializeForIFrame()の呼び出しが必要。
     *
     * URL:/ASPIT_BASE/food/{category}/{programId}/{methodName} で呼ばれる。
     */
    public function {methodName}()
    {
        $this->logger->operation('{ActionName}');
        //・iFrame専用の共通初期化処理を実施
        $this->initializeForIFrame();
    }
