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
 * @var array         $settingList
 * @version  Rev 2025.5.16 V2A9-1036 「ASPIT」売上管理システム　データ出力用API公開の件（s-1325） 新規作成 by 高柳
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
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
            <table id="criteriaTable_loadLayerInsert" class="criteria-table">
                <tbody>
                <tr>
                    <td class="criteria-cell-label">
                        <span>クライアント名称</span>
                        <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->text('clientName_loadLayerInsert', 50, ['id' => 'clientName_loadLayerInsert']); ?>
                        (全角50文字以内)
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        <span>利用者区分</span>
                        <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                    </td>
                    <td>
                        <?php
                        $userTypeList = [
                            UserType::HONBU => '企業',
                        ];
                        ?>
                        <?= $this->AspitFood->radio('userType_loadLayerInsert', $userTypeList, ['val' => UserType::HONBU]); ?>
                    </td>
                </tr>
                <tr>
                    <?php /*TODO ここはDBの値取得? MNT_API利用機能*/ ?>
                    <td class="criteria-cell-label">
                        <span>利用機能</span>
                        <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                    </td>
                    <td>
                        <label>
                            <?= $this->AspitFood->checkbox('useSales_loadLayerInsert', ["value" => "sales", "class" => "utilizationFeature"]); ?>
                            売上管理
                        </label>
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
                    <td id="result_clientName_loadLayerInsert"></td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        利用者区分
                    </td>
                    <td id="result_userType_loadLayerInsert"></td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        利用機能
                    </td>
                    <td id="result_utilizationFeature_loadLayerInsert"></td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        クライアントID
                    </td>
                    <td id="result_clientId_loadLayerInsert"></td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        クライアントシークレット
                    </td>
                    <td id="result_clientSecret_loadLayerInsert"></td>
                </tr>
                </tbody>
            </table>
            <div class="flexbox-center">
                <div class="text-button command-button" id="actionOpen_popupUserMaster_loadLayerInsert">
                    利用ユーザ設定
                </div>
            </div>
        </div>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadLayerInsert" value="<?= h($resultCode) ?>"/>
