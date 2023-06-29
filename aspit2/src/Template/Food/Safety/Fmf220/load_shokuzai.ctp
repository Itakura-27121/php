<?php
//インポート
use App\Common\Enum\Food\EnableFilter;
use App\View\AspitFoodView;

/**
 * 「仕入先自社管理食材マスタ」の確認画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $settingList
 * @var array         $requestData
 * @version  Rev 23.6.26  V2A9-98 食の安心情報サービス リニューアル 新規作成 by 村山
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
?>

<div class="criteria-none-tab">
    <table id="criteriaTable" class="criteria-table">
        <tr>
            <?php //「自社管理食材コード」 ?>
            <td class="criteria-cell-label">
                自社管理食材コード
            </td>
            <td class="cell-criteria-field">
                <?= $this->AspitFood->hidden('shokuzaiCode', ['value' => '']) ?>
                <span><?=h($requestData['shokuzaiCode']) ?></span>
            </td>
        </tr>
        <tr>
            <?php //「食材ｶﾅ名称」 ?>
            <td class="criteria-cell-label">
                食材ｶﾅ名称
            </td>
            <td class="cell-criteria-field">
                <?= $this->AspitFood->hidden('shokuzaiKana', ['value' => '']) ?>
                <span>ﾃｽﾄ</span>
            </td>
        </tr>
        <tr>
            <?php //「規格」 ?>
            <td class="criteria-cell-label">
                規格
            </td>
            <td class="cell-criteria-field">
                <?= $this->AspitFood->hidden('kikaku', ['value' => '']) ?>
                <span>500g</span>
            </td>
        </tr>
        <tr>
            <?php //「規格ｶﾅ名称」 ?>
            <td class="criteria-cell-label">
                規格ｶﾅ名称
            </td>
            <td class="cell-criteria-field">
                <?= $this->AspitFood->hidden('kikakuKana', ['value' => '']) ?>
                <span>500g</span>
            </td>
        </tr>
        <tr>
            <?php //「取扱開始日」 ?>
            <td class="criteria-cell-label">
                取扱開始日
            </td>
            <td class="cell-criteria-field">
                <?= $this->AspitFood->hidden('handlingDateStart', ['class' => 'width-full', 'value' => '']) ?>
                <span>2023年06月21日</span>
            </td>
        </tr>
        <tr>
            <?php //「取扱終了日」 ?>
            <td class="criteria-cell-label">
                取扱終了日
            </td>
            <td class="cell-criteria-field">
                <?= $this->AspitFood->hidden('handlingDateEnd', ['class' => 'width-full', 'value' => '']) ?>
                <span></span>
            </td>
        </tr>
        <tr>
            <?php //「温度帯」 ?>
            <td class="criteria-cell-label">
                温度帯
            </td>
            <td class="cell-criteria-field">
                <?= $this->AspitFood->hidden('temperatureZone', ['value' => '']) ?>
                <span>選択無し</span>
            </td>
        </tr>
        <tr>
            <?php //「商品情報管理区分」 ?>
            <td class="criteria-cell-label">
                商品情報管理区分
            </td>
            <td class="cell-criteria-field">
                <span>対象</span>
            </td>
        </tr>
        <tr>
            <?php //「関連商品情報」 ?>
            <td class="criteria-cell-label">
                関連商品情報
            </td>
            <td class="cell-criteria-field">

            </td>
        </tr>
        <tr>
            <?php //「JANコード」 ?>
            <td class="criteria-cell-label">
                JANコード
            </td>
            <td class="cell-criteria-field">
                <?= $this->AspitFood->hidden('JANCode', ['value' => '']) ?>
                <span></span>
            </td>
        </tr>
        <tr>
            <?php //「添付ファイル」 ?>
            <td class="criteria-cell-label">
                添付ファイル
            </td>
            <td class="cell-criteria-field">
            </td>
        </tr>
    </table>
</div>

<?= $this->AspitFood->hidden('shoriMode', ['value' => $requestData['shoriMode']]); ?>
<?= $this->AspitFood->hidden('shoriPhase', ['value' => $requestData['shoriPhase']]); ?>

<input type="hidden" id="resultCode_loadShokuzai" value="<?= h($resultCode) ?>"/>
