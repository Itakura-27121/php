<?php
//インポート
use App\Common\Enum\UserType;
use App\View\AspitFoodView;


/**
 * 「APIクライアントマスタ」の新規登録レイヤのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var string        $userType
 * @var array         $dataList
 * @version  Rev 25.5.16 V2A9-1036 「ASPIT」売上管理システム　データ出力用API公開の件（s-1325） 新規作成 by 高柳
 */
?>

<div id="layerContainer_loadLayerInsert">
    <div class="flexbox-space-between">
        <div class="title-main">APIクライアントID発行</div>
        <div>
            <div id="actionCloseLayer_loadLayerInsert" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerInsert" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerInsert" class="notice-message"></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerInsert', 'type' => 'post']); ?>
        <div id="detailArea_loadLayerInsert">
            <div class="flexbox-space-between">
                <div id="actionResetCriteria_loadLayerInsert" class="reset-criteria-button text-button">
                    <?= $this->AspitFood->resetIcon(); ?>入力リセット
                </div>
            </div>
            <table id="criteriaTable_loadLayerInsert" class="criteria-table">
                <tbody>
                <tr>
                    <td class="criteria-cell-label">
                        <div class="requiredTextContainer">
                            <span>クライアント名称</span>
                            <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                        </div>
                    </td>
                    <td>
                        <?= $this->AspitFood->text('clientName', 50, ['id' => 'clientName_loadLayer']); ?>
                        (全角50文字以内)
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        <div class="requiredTextContainer">
                            <span>利用者区分</span>
                            <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                        </div>
                    </td>
                    <td>
                        <?php
                        $userTypeList = [
                            UserType::HONBU => '企業',
                        ];
                        ?>
                        <?= $this->AspitFood->radio('userType', $userTypeList, ['val' => $userType, 'id' => 'userType_loadLayer']); ?>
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
                        <?php foreach ($dataList as $key => $row): ?>
                            <label>
                                <?= $this->AspitFood->checkbox('use' . ucfirst($row['利用機能']), ["value" => $row['利用機能'], "class" => "utilizationFeature_loadLayer"]); ?>
                                <?= $row['機能名称'] ?>
                            </label>
                        <?php endforeach; ?>
                    </td>
                </tr>
                </tbody>
            </table>
            <div class="flexbox-flex-end">
                <div class="text-button command-important command-button" id="actionInsert_loadLayerInsert">
                    登録
                </div>
            </div>
        </div>
        <div id="result_detailArea_loadLayerInsert" class="display-none">
            <table id="criteriaTable_loadLayerInsert" class="criteria-table">
                <tbody>
                <tr>
                    <td class="criteria-cell-label">
                        クライアント名称
                    </td>
                    <td id="result_clientName_loadLayer"></td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        利用者区分
                    </td>
                    <td id="result_userType_loadLayer"></td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        利用機能
                    </td>
                    <td id="result_utilizationFeature_loadLayer"></td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        クライアントID
                    </td>
                    <td>
                        <div class="copyTextContainer">
                            <span id="result_clientId_loadLayer"></span>
                            <span id="copyTextClientId" class="copyText text-button command-button display-none"
                                  data-client-id="">コピー</span>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        クライアントシークレット
                    </td>
                    <td>
                        <div class="copyTextContainer">
                            <span id="result_clientSecret_loadLayer"></span>
                            <span id="copyTextClientSecret" class="copyText text-button command-button display-none"
                                  data-client-secret="">コピー</span>
                        </div>
                    </td>
                </tr>
                </tbody>
            </table>
            <div class="flexbox-center">
                <div class="text-button command-button" id="actionOpen_popupUserMaster_loadLayer">
                    利用ユーザ設定
                </div>
            </div>
        </div>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadLayerInsert" value="<?= h($resultCode) ?>"/>

<?php /*▼▼▼ Tmfm81遷移画面用フォーム ▼▼▼*/ ?>
<?= $this->AspitFood->formCreate(null, ['id' => 'tmfm81Form', 'type' => 'post', 'target' => 'windowTmfm81', 'url' => $this->Url->build(['controller' => 'tmfm81', '_base' => false])]); ?>
<input type="hidden" name="popup" value="1">
<input type="hidden" name="clientId" value="">
<?= $this->AspitFood->formEnd(); ?>
<?php /*▲▲▲ Tmfm81遷移画面用フォーム ▲▲▲*/ ?>
