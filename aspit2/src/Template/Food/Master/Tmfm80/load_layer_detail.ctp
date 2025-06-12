<?php
//インポート
use App\Common\Enum\UserType;
use App\View\AspitFoodView;

/**
 * 「APIクライアントマスタ」の詳細レイヤのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var string        $createDateTime
 * @var array         $clientDetail
 * @var array         $utilizationFeatures
 * @version  Rev 25.5.16 V2A9-1036 「ASPIT」売上管理システム　データ出力用API公開の件（s-1325） 新規作成 by 高柳
 */
?>

<div id="layerContainer_loadLayerDetail">
    <div class="flexbox-space-between">
        <div class="title-main">APIクライアントID 詳細</div>
        <div>
            <div id="actionCloseLayer_loadLayerDetail" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerDetail" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerDetail" class="notice-message"></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerDetail', 'type' => 'post']); ?>
        <div id="detailArea_loadLayerDetail">
            <div class="flexbox-space-between">
                <div id="actionResetCriteria_loadLayerDetail" class="reset-criteria-button text-button">
                    <?= $this->AspitFood->resetIcon(); ?>入力リセット
                </div>
            </div>
            <table id="criteriaTable_loadLayerDetail" class="criteria-table">
                <tbody>
                <tr>
                    <td class="criteria-cell-label">
                        <div class="requiredTextContainer">
                            <span>クライアント名称</span>
                            <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                        </div>
                    <td>
                        <?= $this->AspitFood->text('clientName', 50, ['id' => 'clientName_loadLayer', 'value' => $clientDetail['クライアント名称']]); ?>
                        (全角50文字以内)
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">利用者区分</td>
                    <td>
                        <?php
                        $userTypeList = [
                            UserType::HONBU => '企業',
                        ];
                        ?>
                        <?= $this->AspitFood->radio('userType', $userTypeList, ['val' => $clientDetail['利用者区分'], 'id' => 'userType_loadLayer']); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        <div class="requiredTextContainer">
                            <span>利用機能</span>
                            <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                        </div>
                    </td>
                    <td>
                        <?php foreach ($utilizationFeatures as $key => $row): ?>
                            <label>
                                <?= $this->AspitFood->checkbox('use' . ucfirst($row['利用機能']), ["value" => $row['利用機能'], "class" => "utilizationFeature_loadLayer", "checked" => $row['利用フラグ']]); ?>
                                <?= $row['機能名称'] ?>
                            </label>
                        <?php endforeach; ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">クライアントID</td>
                    <td>
                        <div class="copyTextContainer">
                            <span id="clientId_loadLayer"><?= h($clientDetail['クライアントID']) ?></span>
                            <span id="copyTextClientId" class="copyText text-button command-button display-none"
                                  data-client-id="<?= $clientDetail['クライアントID'] ?>">コピー</span>
                        </div>

                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">クライアントシークレット</td>
                    <td>
                        <div class="copyTextContainer">
                            <span id="clientSecret_loadLayer"><?= h($clientDetail['クライアントシークレット']) ?></span>
                            <span id="copyTextClientSecret" class="copyText text-button command-button display-none"
                                  data-client-secret="<?= $clientDetail['クライアントシークレット'] ?>">コピー</span>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">利用状況</td>
                    <td>
                        <span><?= h($clientDetail['利用停止フラグ'] == 0 ? "利用中" : "利用停止中") ?></span>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">APIコール最終日時</td>
                    <td>
                        <span><?= h($clientDetail['APIコール最終日時']) ?></span>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        <div>
                            クライアント利用ユーザ数
                            <span class="text-button command-button" id="actionOpen_popupUserMaster_loadLayer">利用ユーザ設定</span>
                        </div>
                    </td>
                    <td>
                        <span><?= h($clientDetail['クライアント利用ユーザ数']) ?></span>
                    </td>
                </tr>
                </tbody>
            </table>
            <div class="flexbox-space-between">
                <ul class="flexbox-flex-start">
                    <li class="text-button command-important command-button" id="actionUpdateClientSecret_loadLayerDetail"
                        data-client-id="<?= $clientDetail['クライアントID'] ?>">
                        クライアントシークレット<br>再生成
                    </li>
                </ul>
                <ul class="flexbox-flex-end">
                    <?php if ($clientDetail['利用停止フラグ'] == 0): ?>
                        <li class="text-button command-important command-button" id="actionUpdateStatus_suspend_loadLayerDetail"
                            data-client-id="<?= $clientDetail['クライアントID'] ?>">
                            利用停止
                        </li>
                    <?php endif; ?>
                    <?php if ($clientDetail['利用停止フラグ'] == 1): ?>
                        <li class="text-button command-important command-button" id="actionUpdateStatus_resume_loadLayerDetail"
                            data-client-id="<?= $clientDetail['クライアントID'] ?>">
                            利用再開
                        </li>
                        <li class="text-button command-important command-button" id="actionDelete_loadLayerDetail"
                            data-client-id="<?= $clientDetail['クライアントID'] ?>">
                            削除
                        </li>
                    <?php endif; ?>
                    <li class="text-button command-important command-button" id="actionUpdate_loadLayerDetail"
                        data-create-date-time="<?= $clientDetail['クライアントID'] ?>">
                        更新
                    </li>
                </ul>
            </div>
        </div>
        <input type="hidden" name="createDateTime" value="<?= h($createDateTime) ?>"/>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadLayerDetail" value="<?= h($resultCode) ?>"/>

<?php /*▼▼▼ Tmfm81遷移画面用フォーム ▼▼▼*/ ?>
<?= $this->AspitFood->formCreate(null, ['id' => 'tmfm81Form', 'type' => 'post', 'target' => 'windowTmfm81', 'url' => $this->Url->build(['controller' => 'tmfm81', '_base' => false])]); ?>
<input type="hidden" name="popup" value="1">
<input type="hidden" name="clientId" value="<?= $clientDetail['クライアントID'] ?>">
<?= $this->AspitFood->formEnd(); ?>
<?php /*▲▲▲ Tmfm81遷移画面用フォーム ▲▲▲*/ ?>
