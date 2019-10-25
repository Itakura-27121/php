
    /**
     * {ActionName}。
     *
     * URL:/ASPIT_BASE/food/{category}/{programId}/{methodName} で呼ばれる。
     *
     * @return Response|null ダウンロードレスポンス
     */
    public function {methodName}()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('{ActionName}');
        $this->logger->debug('{ProgramId}Controller->{methodName}：{ActionName}' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        $requestData = $this->request->getData();
        $requestData += [
            'sourceType' => '',
            'shoriId'    => '',
        ];
        $sourceType = $requestData['sourceType'];
        $shoriId = $requestData['shoriId'];
        $dao = new {ProgramId}Dao($this);

        try {
            //・処理IDをもとにファイル名・保存先ファイルパスを取得
            switch ($sourceType) {
                case 'download':
                    list($fileName, $filePath) = $dao->selectDownloadFileInfo($shoriId, $this->getFCMode(), $this->getProgramId());
                    break;
                case 'upload':
                    list($fileName, $filePath) = $dao->selectUploadFileInfo($shoriId);
                    break;
                case 'uploadError':
                    list($fileName, $filePath) = $dao->selectUploadErrorFileInfo($shoriId);
                    break;
                default:
                    throw new AspitUnexpectedException();
            }

            $file = new File($filePath);
            if (!$file->exists()) {
                $this->logger->error('{ProgramId}Controller->{methodName}：ダウンロード失敗：ファイルが見つからないかアクセスできません：' . $filePath);
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            }

            //・ダウンロード処理（※ファイル名はRFC 3986 に基づき URL エンコード）
            //TODO: 詳しくは、https://book.cakephp.org/3.0/ja/controllers/request-response.html#cake-response-file を参照
            $response = $this->response->withFile($filePath, ['download' => true, 'name' => rawurlencode($fileName)]);
            // レスポンスオブジェクトを返すとコントローラーがビューの描画を中止します
            return $response;
        } catch (AspitException $e) {
            $this->logger->error('{ProgramId}Controller->{methodName}：ダウンロード失敗：', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            return null;
        } catch (Exception $e) {
            $this->logger->error('{ProgramId}Controller->{methodName}：ダウンロード失敗：' . strval($e));
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            return null;
        }
    }
