<?php
//インポート
use App\Common\Enum\Food\FcMode;
use App\View\AspitFoodView;

/**
 * 「APIユーザマスタ」の新規登録レイヤのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $dataList
 * @version  Rev 25.5.27  V2A9-1036 「ASPIT」売上管理システム　データ出力用API公開の件（s-1325） 新規作成 by 高柳
 */
?>

<div id="layerContainer_loadLayerInsert">
    <div class="flexbox-space-between">
        <div class="title-main">APIユーザID発行</div>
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
                        クライアント
                    </td>
                    <td>
                        <span><?= h($dataList['クライアント名称']) ?></span>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label-search" id="idKigyoSearch">
                        <div class="requiredTextContainer">
                            <span>企業名<?= $this->AspitFood->loupeIcon(); ?></span>
                            <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                        </div>
                    </td>
                    <td>
                        <?= $this->AspitFood->select('kigyoCode', [], ['class' => 'width-full']) ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        <span>企業種別</span>
                    </td>
                    <td>
                        <?php
                        $fcModeList = [
                            FcMode::NORMAL => '通常',
                            FcMode::FC_SEE => 'FCジー',
                            FcMode::FC_SER => 'FCザー',
                        ];
                        ?>
                        <?= $this->AspitFood->radio('fcMode', $fcModeList, ['val' => FcMode::NORMAL, 'id' => 'fcMode_loadLayer']); ?>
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
                        クライアント
                    </td>
                    <td id="result_clientName_loadLayer"></td>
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
                <tr>
                    <td class="criteria-cell-label">
                        企業名
                    </td>
                    <td id="result_kigyoName_loadLayer"></td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        企業種別
                    </td>
                    <td id="result_fcMode_loadLayer"></td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        ユーザID
                    </td>
                    <td>
                        <div class="copyTextContainer">
                            <span id="result_apiUserId_loadLayer"></span>
                            <span id="copyTextApiUserId" class="copyText text-button command-button display-none"
                                  data-api-user-id="">コピー</span>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        パスワード
                    </td>
                    <td>
                        <div class="copyTextContainer">
                            <span id="result_apiUserPassword_loadLayer"></span>
                            <span id="copyTextApiUserPassword" class="copyText text-button command-button display-none"
                                  data-api-user-password="">コピー</span>
                        </div>
                    </td>
                </tr>
                </tbody>
            </table>
        </div>
        <input type="hidden" name="clientId" value="<?= $dataList['クライアントID'] ?>">
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadLayerInsert" value="<?= h($resultCode) ?>"/>
