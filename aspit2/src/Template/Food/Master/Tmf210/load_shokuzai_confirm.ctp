<?php
//インポート
use App\Common\Item\Food\Master\ShokuzaiRuleMaster;
use App\Common\Item\Food\Master\ShoriPhase;
use App\Controller\Food\Master\Item\Tmf210ShokuzaiData;
use App\View\AspitFoodView;

/**
 * 食材一覧の表示用（確認画面）
 *
 * ・Viewクラス
 * @var AspitFoodView      $this
 * ・BaseAspitFoodControllerで設定したView変数
 * @var string             $module
 * @var string             $tenpoKubun
 * @var string             $baseDate
 * @var bool               $isAspit
 * ・コントローラーで設定したView変数
 * @var int                $resultCode
 * @var string             $resultMessage
 * @var ShoriPhase         $shoriPhase
 * @var array              $requestData
 * @var Tmf210ShokuzaiData $shokuzai
 * @var array              $controlMaster
 * @var array              $shiiresakiMaster
 * @var ShokuzaiRuleMaster $shokuzaiRuleMaster
 * @var bool               $validateError
 * @var array              $errorDeliveryPatternList
 * @var array              $otherMaster
 *
 * @version  Rev 18.9.14  No.18_041  食材マスタ関連機能改修 新規作成（原案） by 吉村
 * @version  Rev 18.9.14  No.18_041  食材マスタ関連機能改修 新規作成 by 田原
 */
//colSpanを計算（単価ヘッダは3価まで表示した場合を考慮）
$colSpan = 1 + ($shokuzai->isUpdateMode() ? 1 : 0);
$colSpan_tankaHeader = $colSpan * (1 + ($shokuzai->getValue('tankaExistFlag_2') ? 1 : 0) + ($shokuzai->getValue('tankaExistFlag_3') ? 1 : 0));
?>
    <div class="criteria-none-tab flexbox-center <?= empty($errorDeliveryPatternList) ? 'display-none' : ''; ?>"
         id="errorDeliveryPatternList">
        <table id="errorDeliveryPatternTable" class="criteria-table">
            <tr>
                <td class="criteria-cell-label table-cell-center">店舗CD</td>
                <td class="criteria-cell-label table-cell-center">納品日</td>
                <td class="criteria-cell-label table-cell-center">配送パターンCD</td>
                <td class="criteria-cell-label table-cell-center">配送パターン名</td>
            </tr>
            <?php if (!empty($errorDeliveryPatternList)): ?>
                <?php foreach ($errorDeliveryPatternList as $value): ?>
                    <tr>
                        <td class="cell-criteria-field table-cell-right"><?= h($value['tenpoCode']); ?></td>
                        <td class="cell-criteria-field table-cell-center"><?= h($value['nouhinDate']); ?></td>
                        <td class="cell-criteria-field table-cell-right"><?= h($value['deliveryPatternCode']); ?></td>
                        <td class="cell-criteria-field table-cell-left"><?= h($value['deliveryPatternName']); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </table>
        <?php //ﾄﾗﾝｻﾞｸｼｮﾝ前のデータチェックのタイミングで発注データができている可能性があるので、情報の出力先を用意しておく?>
        <table id="errorDeliveryPatternBaseTable" class="display-none">
            <tr>
                <td class="cell-criteria-field table-cell-right"><?php // tenpoCode ?></td>
                <td class="cell-criteria-field table-cell-center"><?php // nouhinDate ?></td>
                <td class="cell-criteria-field table-cell-right"><?php // deliveryPatternCode ?></td>
                <td class="cell-criteria-field table-cell-left"><?php // deliveryPatternName ?></td>
            </tr>
        </table>
    </div>
<?php if ($shokuzai->existRejectReason()): ?>
    <div class="criteria-none-tab-area">
        <table id="rejectReasonTable" class="criteria-table">
            <tr>
                <?php //「最終承認却下理由」：ラベル ?>
                <td class="criteria-cell-label">
                    最終承認却下理由
                </td>
                <td class="cell-criteria-field">
                    <span><?= h($shokuzai->getValue('rejectReason')) ?></span>
                </td>
            </tr>
        </table>
    </div>
<?php endif; ?>
    <div class="criteria-none-tab">

        <?php if ($shokuzai->isUpdateMode()): ?>
            <div class="shokuzai-cell-information">
                <label class="cell_field shokuzai-cell-default"></label><span
                        class="cell_span">：&nbsp;&nbsp; 登録先企業での設定情報</span>
                <label class="cell_field shokuzai-cell-changed"></label><span
                        class="cell_span">：&nbsp;&nbsp; 企業と内容が異なる項目</span>
                <label class="cell_field shokuzai-cell-caution"></label><span
                        class="cell_span">：&nbsp;&nbsp; 企業と内容が異なる項目（注意項目）</span>
            </div>
        <?php endif; ?>

        <?= $this->AspitFood->formCreate(NULL, ['id' => 'inputForm', 'type' => 'post']); ?>
        <table id="criteriaTable" class="criteria-table confirm-table">
            <tr>
                <?php //「仕入先食材コード」 ?>
                <td class="criteria-cell-label">
                    仕入先食材コード
                </td>
                <td class="cell-criteria-field" colspan="<?= $colSpan; ?>">
                    <?= $this->AspitFood->hidden('shiiresakiShokuzaiCode', ['value' => $shokuzai->getValue('shiiresakiShokuzaiCode')]) ?>
                    <?= $this->AspitFood->hidden('shiiresakiShokuzaiCodeOriginal', ['value' => $shokuzai->getValue('shiiresakiShokuzaiCodeOriginal')]) ?>
                    <span><?= h($shokuzai->getValue('shiiresakiShokuzaiCode')) ?></span>
                </td>
            </tr>
            <tr>
                <?php //「登録先企業名称」 ?>
                <td class="criteria-cell-label">
                    登録先企業名称
                </td>
                <td class="cell-criteria-field" colspan="<?= $colSpan; ?>">
                    <?= $this->AspitFood->hidden('kigyoCode', ['value' => $shokuzai->getValue('kigyoCode')]) ?>
                    <?= $this->AspitFood->hidden('kigyoName', ['value' => $shokuzai->getValue('kigyoName')]) ?>
                    <span><?= h($shokuzai->getValue('kigyoName')) ?></span>
                </td>
            </tr>
            <tr>
                <?php //「企業食材コード」 ?>
                <td class="criteria-cell-label">
                    企業食材コード
                </td>
                <td class="cell-criteria-field" colspan="<?= $colSpan; ?>">
                    <span><?= h($shokuzai->getKigyoShokuzaiCodeLabel($shokuzaiRuleMaster, $shoriPhase)) ?></span>
                    <?= $this->AspitFood->hidden('kigyoShokuzaiCode', ['value' => $shokuzai->getValue('kigyoShokuzaiCode')]) ?>
                </td>
            </tr>
            <tr>
                <?php //「仕入先食材名称」 ?>
                <td class="criteria-cell-label">
                    仕入先食材名称
                </td>
                <td class="cell-criteria-field" colspan="<?= $colSpan; ?>">
                    <?= $this->AspitFood->hidden('shiiresakiShokuzaiName', ['value' => $shokuzai->getValue('shiiresakiShokuzaiName')]) ?>
                    <span><?= h($shokuzai->getValue('shiiresakiShokuzaiName')) ?></span>
                </td>
            </tr>
            <tr>
                <?php //「仕入先食材ｶﾅ名称」 ?>
                <td class="criteria-cell-label">
                    仕入先食材ｶﾅ名称
                </td>
                <td class="cell-criteria-field" colspan="<?= $colSpan; ?>">
                    <?= $this->AspitFood->hidden('shiiresakiShokuzaiKana', ['value' => $shokuzai->getValue('shiiresakiShokuzaiKana')]) ?>
                    <span><?= h($shokuzai->getValue('shiiresakiShokuzaiKana')) ?></span>
                </td>
            </tr>
            <tr>
                <?php //「企業食材名称」 ?>
                <td class="criteria-cell-label">
                    企業食材名称
                </td>
                <td class="cell-criteria-field shokuzai-cell-default" colspan="<?= $colSpan; ?>">
                    <?= $this->AspitFood->hidden('kigyoShokuzaiName', ['value' => $shokuzai->getValue('kigyoShokuzaiName')]) ?>
                    <span><?= h($shokuzai->getValue('kigyoShokuzaiName')) ?></span>
                </td>
            </tr>
            <tr>
                <?php //「企業食材ｶﾅ名称」 ?>
                <td class="criteria-cell-label">
                    企業食材ｶﾅ名称
                </td>
                <td class="cell-criteria-field shokuzai-cell-default" colspan="<?= $colSpan; ?>">
                    <?= $this->AspitFood->hidden('kigyoShokuzaiKana', ['value' => $shokuzai->getValue('kigyoShokuzaiKana')]) ?>
                    <span><?= h($shokuzai->getValue('kigyoShokuzaiKana')) ?></span>
                </td>
            </tr>
            <tr>
                <?php //「規格」 ?>
                <td class="criteria-cell-label">
                    規格
                </td>
                <td class="cell-criteria-field" colspan="<?= $colSpan; ?>">
                    <?= $this->AspitFood->hidden('kikaku', ['value' => $shokuzai->getValue('kikaku')]) ?>
                    <span><?= h($shokuzai->getValue('kikaku')) ?></span>
                </td>
            </tr>
            <tr>
                <?php //「規格ｶﾅ名称」 ?>
                <td class="criteria-cell-label">
                    規格ｶﾅ名称
                </td>
                <td class="cell-criteria-field" colspan="<?= $colSpan; ?>">
                    <?= $this->AspitFood->hidden('kikakuKana', ['value' => $shokuzai->getValue('kikakuKana')]) ?>
                    <span><?= h($shokuzai->getValue('kikakuKana')) ?></span>
                </td>
            </tr>
            <tr>
                <?php //「大分類」 ?>
                <td class="criteria-cell-label">
                    大分類
                </td>
                <td class="cell-criteria-field" colspan="<?= $colSpan; ?>">
                    <?= $this->AspitFood->hidden('daibunruiCode', ['value' => $shokuzai->getValue('daibunruiCode')]) ?>
                    <?= $this->AspitFood->hidden('daibunruiName', ['value' => $shokuzai->getValue('daibunruiName')]) ?>
                    <span><?= h($shokuzai->getValue('daibunruiName')) ?></span>
                </td>
            </tr>
            <tr class="chubunruiExistItem">
                <?php //「中分類」 ?>
                <td class="criteria-cell-label">
                    中分類
                </td>
                <td class="cell-criteria-field" colspan="<?= $colSpan; ?>">
                    <?= $this->AspitFood->hidden('chubunruiCode', ['value' => $shokuzai->getValue('chubunruiCode')]) ?>
                    <?= $this->AspitFood->hidden('chubunruiName', ['value' => $shokuzai->getValue('chubunruiName')]) ?>
                    <span><?= h($shokuzai->getValue('chubunruiName')) ?></span>
                </td>
            </tr>
            <tr>
                <?php //「取扱開始日」 ?>
                <td class="criteria-cell-label">
                    取扱開始日
                </td>
                <td class="cell-criteria-field <?= h($shokuzai->getTankaInfoClass('handlingDateStart')); ?>">
                    <?= $this->AspitFood->hidden('handlingDateStart', ['class' => 'width-full', 'value' => $shokuzai->getValue('handlingDateStart')]) ?>
                    <span><?= h($shokuzai->getDateValueFormatted('handlingDateStart')) ?></span>
                </td>
                <?php if ($shokuzai->isUpdateMode()): ?>
                    <td class="cell-criteria-field shokuzai-cell-default">
                        <?= $this->AspitFood->hidden('handlingDateStart_kigyo', ['class' => 'width-full', 'value' => $shokuzai->getValue('handlingDateStart_kigyo')]) ?>
                        <span><?= h($shokuzai->getDateValueFormatted('handlingDateStart_kigyo')) ?></span>
                    </td>
                <?php endif; ?>
            </tr>
            <tr>
                <?php //「取扱終了日」 ?>
                <td class="criteria-cell-label">
                    取扱終了日
                </td>
                <td class="cell-criteria-field <?= h($shokuzai->getTankaInfoClass('handlingDateEnd')); ?>">
                    <?= $this->AspitFood->hidden('handlingDateEnd', ['class' => 'width-full', 'value' => $shokuzai->getValue('handlingDateEnd')]) ?>
                    <span><?= h($shokuzai->getDateValueFormatted('handlingDateEnd')) ?></span>
                </td>
                <?php if ($shokuzai->isUpdateMode()): ?>
                    <td class="cell-criteria-field shokuzai-cell-default">
                        <?= $this->AspitFood->hidden('handlingDateEnd_kigyo', ['class' => 'width-full', 'value' => $shokuzai->getValue('handlingDateEnd_kigyo')]) ?>
                        <span><?= h($shokuzai->getDateValueFormatted('handlingDateEnd_kigyo')) ?></span>
                    </td>
                <?php endif; ?>
            </tr>
            <tr>
                <?php //「配送パターン」 ?>
                <td class="criteria-cell-label">
                    配送パターン
                </td>
                <td class="cell-criteria-field" colspan="<?= $colSpan; ?>">
                    <?= $this->AspitFood->hidden('deliveryPatternCode', ['value' => $shokuzai->getValue('deliveryPatternCode')]) ?>
                    <?= $this->AspitFood->hidden('deliveryPatternCodeOriginal', ['value' => $shokuzai->getValue('deliveryPatternCodeOriginal')]) ?>
                    <?= $this->AspitFood->hidden('deliveryPatternName', ['value' => $shokuzai->getValue('deliveryPatternName')]) ?>
                    <span><?= h($shokuzai->getValue('deliveryPatternName')) ?></span>
                </td>
            </tr>
            <tr class="optionalDeliveryPatternItem">
                <?php //「追加配送パターン」 ?>
                <td class="criteria-cell-label criteria-label-indent">
                    追加配送パターン
                </td>
                <td class="cell-criteria-field" colspan="<?= $colSpan; ?>">
                    <?= $this->AspitFood->hidden('optionalDeliveryPatternCodeList', ['value' => $shokuzai->getValue('optionalDeliveryPatternCodeList')]) ?>
                    <?= $this->AspitFood->hidden('optionalDeliveryPatternCodeListOriginal', ['value' => $shokuzai->getValue('optionalDeliveryPatternCodeListOriginal')]) ?>
                    <?= $this->AspitFood->hidden('optionalDeliveryPatternNameList', ['value' => $shokuzai->getValue('optionalDeliveryPatternNameList')]) ?>
                    <?= $this->AspitFood->hidden('optionalDeliveryPatternNameListOriginal', ['value' => $shokuzai->getValue('optionalDeliveryPatternNameListOriginal')]) ?>
                    <span><?= h($shokuzai->getValue('optionalDeliveryPatternNameList')) ?></span>
                </td>
            </tr>
            <tr>
                <?php //「温度帯」 ?>
                <td class="criteria-cell-label">
                    温度帯
                </td>
                <td class="cell-criteria-field" colspan="<?= $colSpan; ?>">
                    <?= $this->AspitFood->hidden('temperatureZone', ['value' => $shokuzai->getValue('temperatureZone')]) ?>
                    <span><?= h(Tmf210ShokuzaiData::getTemperatureZoneList()[$shokuzai->getValue('temperatureZone')]) ?></span>
                </td>
            </tr>
            <?php if ($shiiresakiMaster['FDB使用区分'] === "1"): ?>
                <tr>
                    <?php //「商品情報管理区分」 ?>
                    <td class="criteria-cell-label">
                        商品情報管理区分
                    </td>
                    <td class="cell-criteria-field" colspan="<?= $colSpan; ?>">
                        <?= $this->AspitFood->hidden('itemInfoKanriKubun', ['value' => $shokuzai->getValue('itemInfoKanriKubun')]) ?>
                        <?= $this->AspitFood->hidden('itemInfoKanriKubunOriginal', ['value' => $shokuzai->getValue('itemInfoKanriKubunOriginal')]) ?>
                        <span><?= h(Tmf210ShokuzaiData::getItemInfoKanriKubunList()[$shokuzai->getValue('itemInfoKanriKubun')]) ?></span>
                    </td>
                </tr>
                <tr>
                    <?php //「関連商品情報」 ?>
                    <td class="criteria-cell-label">
                        関連商品情報
                    </td>
                    <td class="cell-criteria-field" colspan="<?= $colSpan; ?>">
                        <?= $this->AspitFood->hidden('shohinInfo_shohinName', ['value' => $shokuzai->getValue('shohinInfo_shohinName')]) ?>
                        <?= $this->AspitFood->hidden('shohinInfo_shohinNameOriginal', ['value' => $shokuzai->getValue('shohinInfo_shohinNameOriginal')]) ?>
                        <?= $this->AspitFood->hidden('relatedItemInfo', ['value' => $shokuzai->getValue('relatedItemInfo')]) ?>
                        <?= $this->AspitFood->hidden('relatedItemInfoOriginal', ['value' => $shokuzai->getValue('relatedItemInfoOriginal')]) ?>
                        <?php if ($shokuzai->hasShohinInfoSetting()): ?>
                            <span><?= h($shokuzai->getValue('shohinInfo_shohinName')); ?></span>
                            <br>
                            <span><?= h(($shokuzai->getValue('relatedItemInfo') === "1") ? '全企業' : '企業毎'); ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endif; ?>
            <tr class="useShoninRouteItem">
                <?php //「承認ルート」 ?>
                <td class="criteria-cell-label">
                    承認ルート
                </td>
                <td class="cell-criteria-field" colspan="<?= $colSpan; ?>">
                    <?= $this->AspitFood->hidden('shokuzaiShoninRouteCode', ['value' => $shokuzai->getValue('shokuzaiShoninRouteCode')]) ?>
                    <?= $this->AspitFood->hidden('shokuzaiShoninRouteName', ['value' => $shokuzai->getValue('shokuzaiShoninRouteName')]) ?>
                    <span><?= h($shokuzai->getValue('shokuzaiShoninRouteName')) ?></span>
                </td>
            </tr>
        </table>

        <?php if ($shokuzai->isUpdateMode()): ?>
            <div class="shokuzai-cell-information">
                <label class="cell_field shokuzai-cell-default"></label><span
                        class="cell_span">：&nbsp;&nbsp; 登録先企業での設定情報</span>
                <label class="cell_field shokuzai-cell-changed"></label><span
                        class="cell_span">：&nbsp;&nbsp; 企業と内容が異なる項目</span>
                <label class="cell_field shokuzai-cell-caution"></label><span
                        class="cell_span">：&nbsp;&nbsp; 企業と内容が異なる項目（注意項目）</span>
            </div>
        <?php endif; ?>

        <table id="criteriaTankaTable" class="criteria-table confirm-table">
            <colgroup class="table-col-width load-shokuzai-confirm">
                <col>
                <col>
                <col>
                <col>
                <?php if ($shokuzai->isUpdateMode()): ?>
                    <col>
                    <col>
                    <col>
                <?php endif; ?>
            </colgroup>
            <tr id="tankaNHeaderTr" class="display-none">
                <td class="criteria-cell-label">単価の重複設定</td>
                <td class="criteria-cell-label table-cell-center" colspan="<?= $colSpan; ?>">
                    単価
                </td>
                <td class="criteria-cell-label table-cell-center useTankaNItem tankaNArea_2"
                    colspan="<?= $colSpan; ?>">単価２
                </td>
                <td class="criteria-cell-label table-cell-center useTankaNItem tankaNArea_3"
                    colspan="<?= $colSpan; ?>">単価３
                </td>
            </tr>
            <?php // 新規時は、単価設定→新単価設定 の順で表示する ?>
            <?php if (!$shokuzai->isUpdateMode()): ?>
                <tr>
                    <td class="criteria-cell-label table-cell-center"
                        colspan="<?= h($colSpan_tankaHeader + 1); ?>">単価設定
                    </td>
                </tr>
                <tr class="display-none newTankaArea">
                    <?php //「単価終了日」 ?>
                    <td class="criteria-cell-label">
                        単価終了日
                    </td>
                    <td class="cell-criteria-field date-format <?= h($shokuzai->getTankaInfoClass('newTankaBeginDate')); ?>">
                        <?php // １価 ?>
                        <span><?= h($shokuzai->getCurrentTankaEndDate($shokuzai->getDateValue('newTankaBeginDate'))) ?></span>
                    </td>
                    <td class="cell-criteria-field date-format useTankaNItem tankaNArea_2"><?php // ２価 ?></td>
                    <td class="cell-criteria-field date-format useTankaNItem tankaNArea_3"><?php // ３価 ?></td>
                </tr>
                <tr>
                    <?php //「本部単価」 ?>
                    <td class="criteria-cell-label">
                        本部単価
                    </td>
                    <td class="cell-criteria-field <?= h($shokuzai->getTankaInfoClass('honbuTanka')); ?>">
                        <?php // １価 ?>
                        <?= $this->AspitFood->hidden('honbuTanka', ['value' => $shokuzai->getValue('honbuTanka')]) ?>
                        <span><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('honbuTanka'), 2, true)); ?></span>
                    </td>
                    <td class="cell-criteria-field useTankaNItem tankaNArea_2 <?= h($shokuzai->getTankaInfoClass('honbuTanka_2')); ?>">
                        <?php // ２価 ?>
                        <?= $this->AspitFood->hidden('honbuTanka_2', ['value' => $shokuzai->getValue('honbuTanka_2')]) ?>
                        <span><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('honbuTanka_2'), 2, true)); ?></span>
                    </td>
                    <td class="cell-criteria-field useTankaNItem tankaNArea_3 <?= h($shokuzai->getTankaInfoClass('honbuTanka_3')); ?>">
                        <?php // ３価 ?>
                        <?= $this->AspitFood->hidden('honbuTanka_3', ['value' => $shokuzai->getValue('honbuTanka_3')]) ?>
                        <span><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('honbuTanka_3'), 2, true)); ?></span>
                    </td>
                </tr>
                <tr>
                    <?php //「店舗単価」 ?>
                    <td class="criteria-cell-label">
                        店舗単価
                    </td>
                    <td class="cell-criteria-field <?= h($shokuzai->getTankaInfoClass('tenpoTanka')); ?>">
                        <?php // １価 ?>
                        <?= $this->AspitFood->hidden('tenpoTanka', ['value' => $shokuzai->getValue('tenpoTanka')]) ?>
                        <span><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('tenpoTanka'), 2, true)); ?></span>
                        <span id="tenpoTankaLabel"></span>
                        <br>
                        <?= $this->AspitFood->hidden('tenpoTankaKubun', ['value' => $shokuzai->getValue('tenpoTankaKubun')]) ?>
                        <span>（<?= h(Tmf210ShokuzaiData::getTankaKubunList()[$shokuzai->getValue('tenpoTankaKubun')]) ?>
                            ）</span>
                    </td>
                    <td class="cell-criteria-field useTankaNItem tankaNArea_2 <?= h($shokuzai->getTankaInfoClass('tenpoTanka_2')); ?>">
                        <?php // ２価 ?>
                        <?= $this->AspitFood->hidden('tenpoTanka_2', ['value' => $shokuzai->getValue('tenpoTanka_2')]) ?>
                        <span><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('tenpoTanka_2'), 2, true)); ?></span>
                        <span id="tenpoTankaLabel_2"></span>
                        <br>
                        <?= $this->AspitFood->hidden('tenpoTankaKubun_2', ['value' => $shokuzai->getValue('tenpoTankaKubun_2')]) ?>
                        <span>（<?= h(Tmf210ShokuzaiData::getTankaKubunList()[$shokuzai->getValue('tenpoTankaKubun_2')]) ?>
                            ）</span>
                    </td>
                    <td class="cell-criteria-field useTankaNItem tankaNArea_3 <?= h($shokuzai->getTankaInfoClass('tenpoTanka_3')); ?>">
                        <?php // ３価 ?>
                        <?= $this->AspitFood->hidden('tenpoTanka_3', ['value' => $shokuzai->getValue('tenpoTanka_3')]) ?>
                        <span><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('tenpoTanka_3'), 2, true)); ?></span>
                        <span id="tenpoTankaLabel_3"></span>
                        <br>
                        <?= $this->AspitFood->hidden('tenpoTankaKubun_3', ['value' => $shokuzai->getValue('tenpoTankaKubun_3')]) ?>
                        <span>（<?= h(Tmf210ShokuzaiData::getTankaKubunList()[$shokuzai->getValue('tenpoTankaKubun_3')]) ?>
                            ）</span>
                    </td>
                </tr>
            <?php endif; ?>
            <tr class="newTankaArea">
                <td class="criteria-cell-label table-cell-center"
                    colspan="<?= h($colSpan_tankaHeader + 1); ?>">
                    新単価設定
                </td>
            </tr>
            <tr class="newTankaArea">
                <?php //「新単価開始日」 ?>
                <td class="criteria-cell-label">
                    新単価開始日
                </td>
                <td class="cell-criteria-field date-format <?= h($shokuzai->getTankaInfoClass('newTankaBeginDate')); ?>">
                    <?php // １価 ?>
                    <?= $this->AspitFood->hidden('newTankaBeginDate', ['value' => $shokuzai->getValue('newTankaBeginDate')]) ?>
                    <span id="newTankaBeginDateLabel"><?= h($shokuzai->getDateValueFormatted('newTankaBeginDate', 'より適用されます')) ?></span>
                </td>
                <?php if ($shokuzai->isUpdateMode()): ?>
                    <td class="cell-criteria-field date-format shokuzai-cell-default">
                        <?php // １価（企業情報） ?>
                        <?= $this->AspitFood->hidden('newTankaBeginDate_kigyo', ['value' => $shokuzai->getValue('newTankaBeginDate_kigyo')]) ?>
                        <span><?= h($shokuzai->getDateValueFormatted('newTankaBeginDate_kigyo', 'より適用されます')) ?></span>
                    </td>
                <?php endif; ?>
                <td class="cell-criteria-field date-format useTankaNItem tankaNArea_2"><?php // ２価 ?></td>
                <?php if ($shokuzai->isUpdateMode()): ?>
                    <td class="cell-criteria-field date-format useTankaNItem shokuzai-cell-default tankaNArea_2"><?php // ２価（企業情報） ?></td>
                <?php endif; ?>
                <td class="cell-criteria-field date-format useTankaNItem tankaNArea_3"><?php // ３価 ?></td>
                <?php if ($shokuzai->isUpdateMode()): ?>
                    <td class="cell-criteria-field date-format useTankaNItem shokuzai-cell-default tankaNArea_3"><?php // ３価（企業情報） ?></td>
                <?php endif; ?>
            </tr>
            <tr class="newTankaArea">
                <?php //「本部新単価」 ?>
                <td class="criteria-cell-label">
                    本部新単価
                </td>
                <td class="cell-criteria-field <?= h($shokuzai->getTankaInfoClass('newHonbuTanka')); ?>">
                    <?php // １価 ?>
                    <?= $this->AspitFood->hidden('newHonbuTanka', ['value' => $shokuzai->getValue('newHonbuTanka')]) ?>
                    <span><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('newHonbuTanka'), 2, true)); ?></span>
                </td>
                <?php if ($shokuzai->isUpdateMode()): ?>
                    <td class="cell-criteria-field shokuzai-cell-default">
                        <?php // １価（企業情報） ?>
                        <?= $this->AspitFood->hidden('newHonbuTanka_kigyo', ['value' => $shokuzai->getValue('newHonbuTanka_kigyo')]) ?>
                        <span><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('newHonbuTanka_kigyo'), 2, true)); ?></span>
                    </td>
                <?php endif; ?>
                <td class="cell-criteria-field useTankaNItem tankaNArea_2 <?= h($shokuzai->getTankaInfoClass('newHonbuTanka_2')); ?>">
                    <?php // ２価 ?>
                    <?= $this->AspitFood->hidden('newHonbuTanka_2', ['value' => $shokuzai->getValue('newHonbuTanka_2')]) ?>
                    <span><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('newHonbuTanka_2'), 2, true)); ?></span>
                </td>
                <?php if ($shokuzai->isUpdateMode()): ?>
                    <td class="cell-criteria-field useTankaNItem shokuzai-cell-default tankaNArea_2">
                        <?php // ２価（企業情報） ?>
                        <?= $this->AspitFood->hidden('newHonbuTanka_2_kigyo', ['value' => $shokuzai->getValue('newHonbuTanka_2_kigyo')]) ?>
                        <span><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('newHonbuTanka_2_kigyo'), 2, true)); ?></span>
                    </td>
                <?php endif; ?>
                <td class="cell-criteria-ld useTankaNItem tankaNArea_3 <?= h($shokuzai->getTankaInfoClass('newHonbuTanka_3')); ?>">
                    <?php // ３価 ?>
                    <?= $this->AspitFood->hidden('newHonbuTanka_3', ['value' => $shokuzai->getValue('newHonbuTanka_3')]) ?>
                    <span><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('newHonbuTanka_3'), 2, true)); ?></span>
                </td>
                <?php if ($shokuzai->isUpdateMode()): ?>
                    <td class="cell-criteria-field useTankaNItem shokuzai-cell-default tankaNArea_3">
                        <?php // ３価（企業情報） ?>
                        <?= $this->AspitFood->hidden('newHonbuTanka_3_kigyo', ['value' => $shokuzai->getValue('newHonbuTanka_3_kigyo')]) ?>
                        <span><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('newHonbuTanka_3_kigyo'), 2, true)); ?></span>
                    </td>
                <?php endif; ?>
            </tr>
            <tr class="newTankaArea">
                <?php //「店舗新単価」 ?>
                <td class="criteria-cell-label">
                    店舗新単価
                </td>
                <td class="cell-criteria-field  <?= h($shokuzai->getTankaInfoClass('newTenpoTanka')); ?>">
                    <?php // １価 ?>
                    <?= $this->AspitFood->hidden('newTenpoTanka', ['value' => $shokuzai->getValue('newTenpoTanka')]) ?>
                    <span><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('newTenpoTanka'), 2, true)); ?></span>
                    <span id="newTenpoTankaLabel"></span>
                    <br>
                    <?= $this->AspitFood->hidden('newTenpoTankaKubun', ['value' => $shokuzai->getValue('newTenpoTankaKubun')]) ?>
                    <span>（<?= h(Tmf210ShokuzaiData::getTankaKubunList()[$shokuzai->getValue('newTenpoTankaKubun')]) ?>
                        ）</span>
                </td>
                <?php if ($shokuzai->isUpdateMode()): ?>
                    <td class="cell-criteria-field shokuzai-cell-default">
                        <?php // １価（企業情報） ?>
                        <?= $this->AspitFood->hidden('newTenpoTanka_kigyo', ['value' => $shokuzai->getValue('newTenpoTanka_kigyo')]) ?>
                        <span><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('newTenpoTanka_kigyo'), 2, true)); ?></span>
                        <span id="newTenpoTankaLabel_kigyo"></span>
                        <br>
                        <?= $this->AspitFood->hidden('newTenpoTankaKubun_kigyo', ['value' => $shokuzai->getValue('newTenpoTankaKubun_kigyo')]) ?>
                        <span>（<?= h(Tmf210ShokuzaiData::getTankaKubunList()[$shokuzai->getValue('newTenpoTankaKubun_kigyo')]) ?>
                            ）</span>
                    </td>
                <?php endif; ?>
                <td class="cell-criteria-field useTankaNItem tankaNArea_2 <?= h($shokuzai->getTankaInfoClass('newTenpoTanka_2')); ?>">
                    <?php // ２価 ?>
                    <?= $this->AspitFood->hidden('newTenpoTanka_2', ['value' => $shokuzai->getValue('newTenpoTanka_2')]) ?>
                    <span><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('newTenpoTanka_2'), 2, true)); ?></span>
                    <span id="newTenpoTankaLabel_2"></span>
                    <br>
                    <?= $this->AspitFood->hidden('newTenpoTankaKubun_2', ['value' => $shokuzai->getValue('newTenpoTankaKubun_2')]) ?>
                    <span>（<?= h(Tmf210ShokuzaiData::getTankaKubunList()[$shokuzai->getValue('newTenpoTankaKubun_2')]) ?>
                        ）</span>
                </td>
                <?php if ($shokuzai->isUpdateMode()): ?>
                    <td class="cell-criteria-field useTankaNItem shokuzai-cell-default tankaNArea_2">
                        <?php // ２価（企業情報） ?>
                        <?= $this->AspitFood->hidden('newTenpoTanka_2_kigyo', ['value' => $shokuzai->getValue('newTenpoTanka_2_kigyo')]) ?>
                        <span><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('newTenpoTanka_2_kigyo'), 2, true)); ?></span>
                        <span id="newTenpoTankaLabel_2_kigyo"></span>
                        <br>
                        <?= $this->AspitFood->hidden('newTenpoTankaKubun_2_kigyo', ['value' => $shokuzai->getValue('newTenpoTankaKubun_2_kigyo')]) ?>
                        <span>（<?= h(Tmf210ShokuzaiData::getTankaKubunList()[$shokuzai->getValue('newTenpoTankaKubun_2_kigyo')]) ?>
                            ）</span>
                    </td>
                <?php endif; ?>
                <td class="cell-criteria-field useTankaNItem  tankaNArea_3 <?= h($shokuzai->getTankaInfoClass('newTenpoTanka_3')); ?>">
                    <?php // ３価 ?>
                    <?= $this->AspitFood->hidden('newTenpoTanka_3', ['value' => $shokuzai->getValue('newTenpoTanka_3')]) ?>
                    <span><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('newTenpoTanka_3'), 2, true)); ?></span>
                    <span id="newTenpoTankaLabel_3"></span>
                    <br>
                    <?= $this->AspitFood->hidden('newTenpoTankaKubun_3', ['value' => $shokuzai->getValue('newTenpoTankaKubun_3')]) ?>
                    <span>（<?= h(Tmf210ShokuzaiData::getTankaKubunList()[$shokuzai->getValue('newTenpoTankaKubun_3')]) ?>
                        ）</span>
                </td>
                <?php if ($shokuzai->isUpdateMode()): ?>
                    <td class="cell-criteria-field useTankaNItem shokuzai-cell-default tankaNArea_3">
                        <?php // ３価（企業情報） ?>
                        <?= $this->AspitFood->hidden('newTenpoTanka_3_kigyo', ['value' => $shokuzai->getValue('newTenpoTanka_3_kigyo')]) ?>
                        <span><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('newTenpoTanka_3_kigyo'), 2, true)); ?></span>
                        <span id="newTenpoTankaLabel_3_kigyo"></span>
                        <br>
                        <?= $this->AspitFood->hidden('newTenpoTankaKubun_3_kigyo', ['value' => $shokuzai->getValue('newTenpoTankaKubun_3_kigyo')]) ?>
                        <span>（<?= h(Tmf210ShokuzaiData::getTankaKubunList()[$shokuzai->getValue('newTenpoTankaKubun_3_kigyo')]) ?>
                            ）</span>
                    </td>
                <?php endif; ?>
            </tr>
            <?php // 更新時は、新単価設定→単価設定 の順で表示する ?>
            <?php if ($shokuzai->isUpdateMode()): ?>
                <tr>
                    <td class="criteria-cell-label table-cell-center"
                        colspan="<?= h($colSpan_tankaHeader + 1); ?>">
                        単価設定
                    </td>
                </tr>
                <tr class="display-none newTankaArea">
                    <?php //「単価終了日」 ?>
                    <td class="criteria-cell-label">
                        単価終了日
                    </td>
                    <td class="cell-criteria-field date-format <?= h($shokuzai->getTankaInfoClass('newTankaBeginDate')); ?>">
                        <?php // １価 ?>
                        <span><?= h($shokuzai->getCurrentTankaEndDate($shokuzai->getDateValue('newTankaBeginDate'))) ?></span>
                    </td>
                    <?php if ($shokuzai->isUpdateMode()): ?>
                        <td class="cell-criteria-field date-format shokuzai-cell-default">
                            <?php // １価（企業情報） ?>
                            <span><?= h($shokuzai->getCurrentTankaEndDate($shokuzai->getDateValue('newTankaBeginDate_kigyo'))) ?></span>
                        </td>
                    <?php endif; ?>
                    <td class="cell-criteria-field date-format useTankaNItem tankaNArea_2"><?php // ２価 ?></td>
                    <?php if ($shokuzai->isUpdateMode()): ?>
                        <td class="cell-criteria-field date-format useTankaNItem shokuzai-cell-default tankaNArea_2"><?php // ２価（企業情報） ?></td>
                    <?php endif; ?>
                    <td class="cell-criteria-field date-format useTankaNItem tankaNArea_3"><?php // ３価 ?></td>
                    <?php if ($shokuzai->isUpdateMode()): ?>
                        <td class="cell-criteria-field date-format useTankaNItem shokuzai-cell-default tankaNArea_3"><?php // ３価（企業情報） ?></td>
                    <?php endif; ?>
                </tr>
                <tr>
                    <?php //「本部単価」 ?>
                    <td class="criteria-cell-label">
                        本部単価
                    </td>
                    <td class="cell-criteria-field <?= h($shokuzai->getTankaInfoClass('honbuTanka')); ?>">
                        <?php // １価 ?>
                        <?= $this->AspitFood->hidden('honbuTanka', ['value' => $shokuzai->getValue('honbuTanka')]) ?>
                        <span><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('honbuTanka'), 2, true)); ?></span>
                    </td>
                    <?php if ($shokuzai->isUpdateMode()): ?>
                        <td class="cell-criteria-field shokuzai-cell-default">
                            <?php // １価（企業情報） ?>
                            <?= $this->AspitFood->hidden('honbuTanka_kigyo', ['value' => $shokuzai->getValue('honbuTanka_kigyo')]) ?>
                            <span><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('honbuTanka_kigyo'), 2, true)); ?></span>
                        </td>
                    <?php endif; ?>
                    <td class="cell-criteria-field useTankaNItem tankaNArea_2 <?= h($shokuzai->getTankaInfoClass('honbuTanka_2')); ?>">
                        <?php // ２価 ?>
                        <?= $this->AspitFood->hidden('honbuTanka_2', ['value' => $shokuzai->getValue('honbuTanka_2')]) ?>
                        <span><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('honbuTanka_2'), 2, true)); ?></span>
                    </td>
                    <?php if ($shokuzai->isUpdateMode()): ?>
                        <td class="cell-criteria-field useTankaNItem shokuzai-cell-default tankaNArea_2">
                            <?php // ２価（企業情報） ?>
                            <?= $this->AspitFood->hidden('honbuTanka_2_kigyo', ['value' => $shokuzai->getValue('honbuTanka_2_kigyo')]) ?>
                            <span><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('honbuTanka_2_kigyo'), 2, true)); ?></span>
                        </td>
                    <?php endif; ?>
                    <td class="cell-criteria-field useTankaNItem tankaNArea_3 <?= h($shokuzai->getTankaInfoClass('honbuTanka_3')); ?>">
                        <?php // ３価 ?>
                        <?= $this->AspitFood->hidden('honbuTanka_3', ['value' => $shokuzai->getValue('honbuTanka_3')]) ?>
                        <span><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('honbuTanka_3'), 2, true)); ?></span>
                    </td>
                    <?php if ($shokuzai->isUpdateMode()): ?>
                        <td class="cell-criteria-field useTankaNItem shokuzai-cell-default tankaNArea_3">
                            <?php // ３価（企業情報） ?>
                            <?= $this->AspitFood->hidden('honbuTanka_3_kigyo', ['value' => $shokuzai->getValue('honbuTanka_3_kigyo')]) ?>
                            <span><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('honbuTanka_3_kigyo'), 2, true)); ?></span>
                        </td>
                    <?php endif; ?>
                </tr>
                <tr>
                    <?php //「店舗単価」 ?>
                    <td class="criteria-cell-label">
                        店舗単価
                    </td>
                    <td class="cell-criteria-field <?= h($shokuzai->getTankaInfoClass('tenpoTanka')); ?>">
                        <?php // １価 ?>
                        <?= $this->AspitFood->hidden('tenpoTanka', ['value' => $shokuzai->getValue('tenpoTanka')]) ?>
                        <span><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('tenpoTanka'), 2, true)); ?></span>
                        <span id="tenpoTankaLabel"></span>
                        <br>
                        <?= $this->AspitFood->hidden('tenpoTankaKubun', ['value' => $shokuzai->getValue('tenpoTankaKubun')]) ?>
                        <span>（<?= h(Tmf210ShokuzaiData::getTankaKubunList()[$shokuzai->getValue('tenpoTankaKubun')]) ?>
                            ）</span>
                    </td>
                    <?php if ($shokuzai->isUpdateMode()): ?>
                        <td class="cell-criteria-field shokuzai-cell-default">
                            <?php // １価（企業情報） ?>
                            <?= $this->AspitFood->hidden('tenpoTanka_kigyo', ['value' => $shokuzai->getValue('tenpoTanka_kigyo')]) ?>
                            <span><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('tenpoTanka_kigyo'), 2, true)); ?></span>
                            <span id="tenpoTankaLabel_kigyo"></span>
                            <br>
                            <?= $this->AspitFood->hidden('tenpoTankaKubun_kigyo', ['value' => $shokuzai->getValue('tenpoTankaKubun_kigyo')]) ?>
                            <span>（<?= h(Tmf210ShokuzaiData::getTankaKubunList()[$shokuzai->getValue('tenpoTankaKubun_kigyo')]) ?>
                                ）</span>
                        </td>
                    <?php endif; ?>
                    <td class="cell-criteria-field useTankaNItem tankaNArea_2 <?= h($shokuzai->getTankaInfoClass('tenpoTanka_2')); ?>">
                        <?php // ２価 ?>
                        <?= $this->AspitFood->hidden('tenpoTanka_2', ['value' => $shokuzai->getValue('tenpoTanka_2')]) ?>
                        <span><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('tenpoTanka_2'), 2, true)); ?></span>
                        <span id="tenpoTankaLabel_2"></span>
                        <br>
                        <?= $this->AspitFood->hidden('tenpoTankaKubun_2', ['value' => $shokuzai->getValue('tenpoTankaKubun_2')]) ?>
                        <span>（<?= h(Tmf210ShokuzaiData::getTankaKubunList()[$shokuzai->getValue('tenpoTankaKubun_2')]) ?>
                            ）</span>
                    </td>
                    <?php if ($shokuzai->isUpdateMode()): ?>
                        <td class="cell-criteria-field useTankaNItem shokuzai-cell-default tankaNArea_2">
                            <?php // ２価（企業情報） ?>
                            <?= $this->AspitFood->hidden('tenpoTanka_2_kigyo', ['value' => $shokuzai->getValue('tenpoTanka_2_kigyo')]) ?>
                            <span><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('tenpoTanka_2_kigyo'), 2, true)); ?></span>
                            <span id="tenpoTankaLabel_2_kigyo"></span>
                            <br>
                            <?= $this->AspitFood->hidden('tenpoTankaKubun_2_kigyo', ['value' => $shokuzai->getValue('tenpoTankaKubun_2_kigyo')]) ?>
                            <span>（<?= h(Tmf210ShokuzaiData::getTankaKubunList()[$shokuzai->getValue('tenpoTankaKubun_2_kigyo')]) ?>
                                ）</span>
                        </td>
                    <?php endif; ?>
                    <td class="cell-criteria-field useTankaNItem tankaNArea_3 <?= h($shokuzai->getTankaInfoClass('tenpoTanka_3')); ?>">
                        <?php // ３価 ?>
                        <?= $this->AspitFood->hidden('tenpoTanka_3', ['value' => $shokuzai->getValue('tenpoTanka_3')]) ?>
                        <span><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('tenpoTanka_3'), 2, true)); ?></span>
                        <span id="tenpoTankaLabel_3"></span>
                        <br>
                        <?= $this->AspitFood->hidden('tenpoTankaKubun_3', ['value' => $shokuzai->getValue('tenpoTankaKubun_3')]) ?>
                        <span>（<?= h(Tmf210ShokuzaiData::getTankaKubunList()[$shokuzai->getValue('tenpoTankaKubun_3')]) ?>
                            ）</span>
                    </td>
                    <?php if ($shokuzai->isUpdateMode()): ?>
                        <td class="cell-criteria-field useTankaNItem shokuzai-cell-default tankaNArea_3">
                            <?php // ３価（企業情報） ?>
                            <?= $this->AspitFood->hidden('tenpoTanka_3_kigyo', ['value' => $shokuzai->getValue('tenpoTanka_3_kigyo')]) ?>
                            <span><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('tenpoTanka_3_kigyo'), 2, true)); ?></span>
                            <span id="tenpoTankaLabel_3_kigyo"></span>
                            <br>
                            <?= $this->AspitFood->hidden('tenpoTankaKubun_3_kigyo', ['value' => $shokuzai->getValue('tenpoTankaKubun_3_kigyo')]) ?>
                            <span>（<?= h(Tmf210ShokuzaiData::getTankaKubunList()[$shokuzai->getValue('tenpoTankaKubun_3_kigyo')]) ?>
                                ）</span>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endif; ?>
        </table>
        <table id="criteriaTankaOtherTable" class="criteria-table confirm-table">
            <colgroup class="table-col-width load-shokuzai-confirm">
                <col>
                <col>
                <col>
                <col>
                <?php if ($shokuzai->isUpdateMode()): ?>
                    <col>
                    <col>
                    <col>
                <?php endif; ?>
            </colgroup>
            <tr>
                <td class="criteria-cell-label table-cell-center"
                    colspan="<?= h($colSpan_tankaHeader + 1); ?>">その他情報
                </td>
            </tr>
            <tr>
                <?php //「発注単位」 ?>
                <td class="criteria-cell-label">
                    発注単位
                </td>
                <td class="cell-criteria-field <?= h($shokuzai->getTankaInfoClass('hacchuTani')); ?>">
                    <?php // １価 ?>
                    <?= $this->AspitFood->hidden('hacchuTani', ['value' => $shokuzai->getValue('hacchuTani')]) ?>
                    <?= $this->AspitFood->hidden('hacchuTaniName', ['value' => $shokuzai->getValue('hacchuTaniName')]) ?>
                    <span><?= h($shokuzai->getValue('hacchuTaniName')) ?></span>
                </td>
                <?php if ($shokuzai->isUpdateMode()): ?>
                    <td class="cell-criteria-field shokuzai-cell-default">
                        <?php // １価（企業情報） ?>
                        <?= $this->AspitFood->hidden('hacchuTani_kigyo', ['value' => $shokuzai->getValue('hacchuTani_kigyo')]) ?>
                        <?= $this->AspitFood->hidden('hacchuTaniName_kigyo', ['value' => $shokuzai->getValue('hacchuTaniName_kigyo')]) ?>
                        <span><?= h($shokuzai->getValue('hacchuTaniName_kigyo')) ?></span>
                    </td>
                <?php endif; ?>
                <td class="cell-criteria-field useTankaNItem tankaNArea_2 <?= h($shokuzai->getTankaInfoClass('hacchuTani_2')); ?>">
                    <?php // ２価 ?>
                    <?= $this->AspitFood->hidden('hacchuTani_2', ['value' => $shokuzai->getValue('hacchuTani_2')]) ?>
                    <?= $this->AspitFood->hidden('hacchuTaniName_2', ['value' => $shokuzai->getValue('hacchuTaniName_2')]) ?>
                    <span><?= h($shokuzai->getValue('hacchuTaniName_2')) ?></span>
                </td>
                <?php if ($shokuzai->isUpdateMode()): ?>
                    <td class="cell-criteria-field useTankaNItem shokuzai-cell-default tankaNArea_2">
                        <?php // ２価（企業情報） ?>
                        <?= $this->AspitFood->hidden('hacchuTani_2_kigyo', ['value' => $shokuzai->getValue('hacchuTani_2_kigyo')]) ?>
                        <?= $this->AspitFood->hidden('hacchuTaniName_2_kigyo', ['value' => $shokuzai->getValue('hacchuTaniName_2_kigyo')]) ?>
                        <span><?= h($shokuzai->getValue('hacchuTaniName_2_kigyo')) ?></span>
                    </td>
                <?php endif; ?>
                <td class="cell-criteria-field useTankaNItem tankaNArea_3  <?= h($shokuzai->getTankaInfoClass('hacchuTani_3')); ?>">
                    <?php // ３価 ?>
                    <?= $this->AspitFood->hidden('hacchuTani_3', ['value' => $shokuzai->getValue('hacchuTani_3')]) ?>
                    <?= $this->AspitFood->hidden('hacchuTaniName_3', ['value' => $shokuzai->getValue('hacchuTaniName_3')]) ?>
                    <span><?= h($shokuzai->getValue('hacchuTaniName_3')) ?></span>
                </td>
                <?php if ($shokuzai->isUpdateMode()): ?>
                    <td class="cell-criteria-field useTankaNItem shokuzai-cell-default tankaNArea_3">
                        <?php // ３価（企業情報） ?>
                        <?= $this->AspitFood->hidden('hacchuTani_3_kigyo', ['value' => $shokuzai->getValue('hacchuTani_3_kigyo')]) ?>
                        <?= $this->AspitFood->hidden('hacchuTaniName_3_kigyo', ['value' => $shokuzai->getValue('hacchuTaniName_3_kigyo')]) ?>
                        <span><?= h($shokuzai->getValue('hacchuTaniName_3_kigyo')) ?></span>
                    </td>
                <?php endif; ?>
            </tr>
            <tr>
                <?php //「発注入数」 ?>
                <td class="criteria-cell-label">
                    発注入数
                </td>
                <td class="cell-criteria-field <?= h($shokuzai->getTankaInfoClass('hacchuIrisu')); ?>">
                    <?php // １価 ?>
                    <?= $this->AspitFood->hidden('hacchuIrisu', ['value' => $shokuzai->getValue('hacchuIrisu')]) ?>
                    <span><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('hacchuIrisu'), 3, true)); ?></span>
                </td>
                <?php if ($shokuzai->isUpdateMode()): ?>
                    <td class="cell-criteria-field shokuzai-cell-default">
                        <?php // １価（企業情報） ?>
                        <?= $this->AspitFood->hidden('hacchuIrisu_kigyo', ['value' => $shokuzai->getValue('hacchuIrisu_kigyo')]) ?>
                        <span><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('hacchuIrisu_kigyo'), 3, true)); ?></span>
                    </td>
                <?php endif; ?>
                <td class="cell-criteria-field useTankaNItem tankaNArea_2 <?= h($shokuzai->getTankaInfoClass('hacchuIrisu_2')); ?>">
                    <?php // ２価 ?>
                    <?= $this->AspitFood->hidden('hacchuIrisu_2', ['value' => $shokuzai->getValue('hacchuIrisu_2')]) ?>
                    <span><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('hacchuIrisu_2'), 3, true)); ?></span>
                </td>
                <?php if ($shokuzai->isUpdateMode()): ?>
                    <td class="cell-criteria-field useTankaNItem shokuzai-cell-default tankaNArea_2">
                        <?php // ２価（企業情報） ?>
                        <?= $this->AspitFood->hidden('hacchuIrisu_2_kigyo', ['value' => $shokuzai->getValue('hacchuIrisu_2_kigyo')]) ?>
                        <span><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('hacchuIrisu_2_kigyo'), 3, true)); ?></span>
                    </td>
                <?php endif; ?>
                <td class="cell-criteria-field useTankaNItem tankaNArea_3 <?= h($shokuzai->getTankaInfoClass('hacchuIrisu_3')); ?>">
                    <?php // ３価 ?>
                    <?= $this->AspitFood->hidden('hacchuIrisu_3', ['value' => $shokuzai->getValue('hacchuIrisu_3')]) ?>
                    <span><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('hacchuIrisu_3'), 3, true)); ?></span>
                </td>
                <?php if ($shokuzai->isUpdateMode()): ?>
                    <td class="cell-criteria-field useTankaNItem shokuzai-cell-default tankaNArea_3">
                        <?php // ３価（企業情報） ?>
                        <?= $this->AspitFood->hidden('hacchuIrisu_3_kigyo', ['value' => $shokuzai->getValue('hacchuIrisu_3_kigyo')]) ?>
                        <span><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('hacchuIrisu_3_kigyo'), 3, true)); ?></span>
                    </td>
                <?php endif; ?>
            </tr>
            <tr class="hacchuControlExistItem">
                <?php //「備考」 ?>
                <td class="criteria-cell-label">
                    備考
                </td>
                <td class="cell-criteria-field field-memo <?= h($shokuzai->getTankaInfoClass('memo')); ?>">
                    <?php // １価 ?>
                    <?= $this->AspitFood->hidden('memo', ['value' => $shokuzai->getValue('memo')]) ?>
                    <?= $this->AspitFood->hidden('memoOriginal', ['value' => $shokuzai->getValue('memoOriginal')]) ?>
                    <span><?= lfToBr(h($shokuzai->getValue('memo'))) ?></span>
                </td>
                <?php if ($shokuzai->isUpdateMode()): ?>
                    <td class="cell-criteria-field field-memo shokuzai-cell-default">
                        <?php // １価（企業情報） ?>
                        <?= $this->AspitFood->hidden('memo_kigyo', ['value' => $shokuzai->getValue('memo_kigyo')]) ?>
                        <span><?= lfToBr(h($shokuzai->getValue('memo_kigyo'))) ?></span>
                    </td>
                <?php endif; ?>
                <td class="cell-criteria-field field-memo useTankaNItem tankaNArea_2 <?= h($shokuzai->getTankaInfoClass('memo_2')); ?>">
                    <?php // ２価 ?>
                    <?= $this->AspitFood->hidden('memo_2', ['value' => $shokuzai->getValue('memo_2')]) ?>
                    <?= $this->AspitFood->hidden('memoOriginal_2', ['value' => $shokuzai->getValue('memoOriginal_2')]) ?>
                    <span><?= lfToBr(h($shokuzai->getValue('memo_2'))) ?></span>
                </td>
                <?php if ($shokuzai->isUpdateMode()): ?>
                    <td class="cell-criteria-field field-memo useTankaNItem shokuzai-cell-default tankaNArea_2">
                        <?php // ２価（企業情報） ?>
                        <?= $this->AspitFood->hidden('memo_2_kigyo', ['value' => $shokuzai->getValue('memo_2_kigyo')]) ?>
                        <span><?= lfToBr(h($shokuzai->getValue('memo_2_kigyo'))) ?></span>
                    </td>
                <?php endif; ?>
                <td class="cell-criteria-field field-memo useTankaNItem tankaNArea_3 <?= h($shokuzai->getTankaInfoClass('memo_3')); ?>">
                    <?php // ３価 ?>
                    <?= $this->AspitFood->hidden('memo_3', ['value' => $shokuzai->getValue('memo_3')]) ?>
                    <?= $this->AspitFood->hidden('memoOriginal_3', ['value' => $shokuzai->getValue('memoOriginal_3')]) ?>
                    <span><?= lfToBr(h($shokuzai->getValue('memo_3'))) ?></span>
                </td>
                <?php if ($shokuzai->isUpdateMode()): ?>
                    <td class="cell-criteria-field field-memo useTankaNItem shokuzai-cell-default tankaNArea_3">
                        <?php // ３価（企業情報） ?>
                        <?= $this->AspitFood->hidden('memo_3_kigyo', ['value' => $shokuzai->getValue('memo_3_kigyo')]) ?>
                        <span><?= lfToBr(h($shokuzai->getValue('memo_3_kigyo'))) ?></span>
                    </td>
                <?php endif; ?>
            </tr>
            <tr>
                <?php //「単価単位（在庫単位）」 ?>
                <td class="criteria-cell-label">
                    単価単位（在庫単位）
                </td>
                <td class="cell-criteria-field <?= h($shokuzai->getTankaInfoClass('tankaTani')); ?>">
                    <?= $this->AspitFood->hidden('tankaTani', ['value' => $shokuzai->getValue('tankaTani')]) ?>
                    <?= $this->AspitFood->hidden('tankaTaniName', ['value' => $shokuzai->getValue('tankaTaniName')]) ?>
                    <span><?= h($shokuzai->getValue('tankaTaniName')) ?></span>
                </td>
                <?php if ($shokuzai->isUpdateMode()): ?>
                    <td class="cell-criteria-field shokuzai-cell-default">
                        <?php // 単価単位（企業情報） ?>
                        <?= $this->AspitFood->hidden('tankaTani_kigyo', ['value' => $shokuzai->getValue('tankaTani_kigyo')]) ?>
                        <?= $this->AspitFood->hidden('tankaTaniName_kigyo', ['value' => $shokuzai->getValue('tankaTaniName_kigyo')]) ?>
                        <span><?= h($shokuzai->getValue('tankaTaniName_kigyo')) ?></span>
                    </td>
                <?php endif; ?>
            </tr>
            <tr class="hacchuControlExistItem">
                <?php //「小数発注」 ?>
                <td class="criteria-cell-label">
                    小数発注
                </td>
                <td class="cell-criteria-field <?= h($shokuzai->getTankaInfoClass('decimalHacchu')); ?>">
                    <?= $this->AspitFood->hidden('decimalHacchu', ['value' => $shokuzai->getValue('decimalHacchu')]) ?>
                    <span><?= h(Tmf210ShokuzaiData::getDecimalHacchuList()[$shokuzai->getValue('decimalHacchu')]) ?></span>
                </td>
                <?php if ($shokuzai->isUpdateMode()): ?>
                    <td class="cell-criteria-field shokuzai-cell-default">
                        <?php // 小数発注 ?>
                        <?= $this->AspitFood->hidden('decimalHacchu_kigyo', ['value' => $shokuzai->getValue('decimalHacchu_kigyo')]) ?>
                        <span><?= h(Tmf210ShokuzaiData::getDecimalHacchuList()[$shokuzai->getValue('decimalHacchu_kigyo')]) ?></span>
                    </td>
                <?php endif; ?>
            </tr>
            <tr>
                <?php //「消費税率区分」 ?>
                <td class="criteria-cell-label">
                    消費税率区分
                </td>
                <td class="cell-criteria-field" colspan="<?= $colSpan; ?>">
                    <?= $this->AspitFood->hidden('taxRateKubun', ['value' => $shokuzai->getValue('taxRateKubun')]) ?>
                    <span><?= h(Tmf210ShokuzaiData::getTaxRateKubunList()[$shokuzai->getValue('taxRateKubun')]) ?></span>
                </td>
            </tr>
            <tr>
                <?php //「消費税区分」 ?>
                <td class="criteria-cell-label">
                    消費税区分
                </td>
                <td class="cell-criteria-field <?= h($shokuzai->getTankaInfoClass('taxKubun')); ?>">
                    <?= $this->AspitFood->hidden('taxKubun', ['value' => $shokuzai->getValue('taxKubun')]) ?>
                    <span><?= h(Tmf210ShokuzaiData::getTaxKubunList()[$shokuzai->getValue('taxKubun')]) ?></span>
                </td>
                <?php if ($shokuzai->isUpdateMode()): ?>
                    <td class="cell-criteria-field shokuzai-cell-default">
                        <?php // 消費税区分 ?>
                        <?= $this->AspitFood->hidden('taxKubun_kigyo', ['value' => $shokuzai->getValue('taxKubun_kigyo')]) ?>
                        <span><?= h(Tmf210ShokuzaiData::getTaxKubunList()[$shokuzai->getValue('taxKubun_kigyo')]) ?></span>
                    </td>
                <?php endif; ?>
            </tr>
            <?php if ($controlMaster['新消費税区分使用ﾌﾗｸﾞ'] === "1"): ?>
                <tr class="tr_newTaxKubunItem <?= $shokuzai->hasNewTaxKubun() ? '' : 'display-none'; ?>">
                    <?php //「新消費税区分開始日」 ?>
                    <td class="criteria-cell-label">
                        新消費税区分開始日
                    </td>
                    <td class="cell-criteria-field date-format <?= h($shokuzai->getTankaInfoClass('newTaxKubunBeginDate')); ?>">
                        <?= $this->AspitFood->hidden('newTaxKubunBeginDate', ['value' => $shokuzai->getValue('newTaxKubunBeginDate')]) ?>
                        <span><?= h($shokuzai->getDateValueFormatted('newTaxKubunBeginDate')) ?></span>
                    </td>
                    <?php if ($shokuzai->isUpdateMode()): ?>
                        <td class="cell-criteria-field shokuzai-cell-default">
                            <?php // 新消費税区分開始日 ?>
                            <?= $this->AspitFood->hidden('newTaxKubunBeginDate_kigyo', ['value' => $shokuzai->getValue('newTaxKubunBeginDate_kigyo')]) ?>
                            <span><?= h($shokuzai->getDateValueFormatted('newTaxKubunBeginDate_kigyo')) ?></span>
                        </td>
                    <?php endif; ?>
                </tr>
                <tr class="tr_newTaxKubunItem <?= $shokuzai->hasNewTaxKubun() ? '' : 'display-none'; ?>">
                    <?php //「新消費税区分」 ?>
                    <td class="criteria-cell-label">
                        新消費税区分
                    </td>
                    <td class="cell-criteria-field <?= h($shokuzai->getTankaInfoClass('newTaxKubun')); ?>">
                        <?= $this->AspitFood->hidden('newTaxKubun', ['value' => $shokuzai->getValue('newTaxKubun')]) ?>
                        <span><?= h(Tmf210ShokuzaiData::getTaxKubunList()[$shokuzai->getValue('newTaxKubun')]) ?></span>
                    </td>
                    <?php if ($shokuzai->isUpdateMode()): ?>
                        <td class="cell-criteria-field shokuzai-cell-default">
                            <?php // 新消費税区分 ?>
                            <?= $this->AspitFood->hidden('newTaxKubun_kigyo', ['value' => $shokuzai->getValue('newTaxKubun_kigyo')]) ?>
                            <span><?= h(Tmf210ShokuzaiData::getTaxKubunList()[$shokuzai->getValue('newTaxKubun_kigyo')]) ?></span>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endif; ?>
            <tr>
                <?php //「発注区分」 ?>
                <td class="criteria-cell-label">
                    発注区分
                </td>
                <td class="cell-criteria-field <?= h($shokuzai->getTankaInfoClass('hacchuKubun')); ?>">
                    <?= $this->AspitFood->hidden('hacchuKubun', ['value' => $shokuzai->getValue('hacchuKubun')]) ?>
                    <span><?= h(Tmf210ShokuzaiData::getHacchuKubunList()[$shokuzai->getValue('hacchuKubun')]) ?></span>
                </td>
                <?php if ($shokuzai->isUpdateMode()): ?>
                    <td class="cell-criteria-field shokuzai-cell-default">
                        <?php // 発注区分 ?>
                        <?= $this->AspitFood->hidden('hacchuKubun_kigyo', ['value' => $shokuzai->getValue('hacchuKubun_kigyo')]) ?>
                        <span><?= h(Tmf210ShokuzaiData::getHacchuKubunList()[$shokuzai->getValue('hacchuKubun_kigyo')]) ?></span>
                    </td>
                <?php endif; ?>
            </tr>
            <tr>
                <?php //「物流区分」 ?>
                <td class="criteria-cell-label">
                    物流区分
                </td>
                <td class="cell-criteria-field <?= h($shokuzai->getTankaInfoClass('butsuryuKubun')); ?>">
                    <?= $this->AspitFood->hidden('butsuryuKubun', ['value' => $shokuzai->getValue('butsuryuKubun')]) ?>
                    <span><?= h(Tmf210ShokuzaiData::getButsuryuKubunList()[$shokuzai->getValue('butsuryuKubun')]) ?></span>
                </td>
                <?php if ($shokuzai->isUpdateMode()): ?>
                    <td class="cell-criteria-field shokuzai-cell-default">
                        <?php // 物流区分 ?>
                        <?= $this->AspitFood->hidden('butsuryuKubun_kigyo', ['value' => $shokuzai->getValue('butsuryuKubun_kigyo')]) ?>
                        <span><?= h(Tmf210ShokuzaiData::getButsuryuKubunList()[$shokuzai->getValue('butsuryuKubun_kigyo')]) ?></span>
                    </td>
                <?php endif; ?>
            </tr>
            <tr>
                <?php //「諸口区分」 ?>
                <td class="criteria-cell-label">
                    諸口区分
                </td>
                <td class="cell-criteria-field" colspan="<?= $colSpan; ?>">
                    <?= $this->AspitFood->hidden('shokuchiKubun', ['value' => $shokuchiKubun = $shokuzai->getValue('shokuchiKubun')]) ?>
                    <span><?= h(Tmf210ShokuzaiData::getShokuchiKubunList()[$shokuzai->getValue('shokuchiKubun')]) ?></span>
                </td>
            </tr>
            <tr>
                <?php //「相場品区分」 ?>
                <td class="criteria-cell-label">
                    相場品区分
                </td>
                <td class="cell-criteria-field <?= h($shokuzai->getTankaInfoClass('soubahinKubun')); ?>">
                    <?= $this->AspitFood->hidden('soubahinKubun', ['value' => $shokuzai->getValue('soubahinKubun')]) ?>
                    <span><?= h(Tmf210ShokuzaiData::getSoubahinKubunList($shokuzai->getValue('shokuchiKubun'))[$shokuzai->getValue('soubahinKubun')]) ?></span>
                </td>
                <?php if ($shokuzai->isUpdateMode()): ?>
                    <td class="cell-criteria-field shokuzai-cell-default">
                        <?php // 相場品区分（企業） ?>
                        <?= $this->AspitFood->hidden('soubahinKubun_kigyo', ['value' => $shokuzai->getValue('soubahinKubun_kigyo')]) ?>
                        <span><?= h(Tmf210ShokuzaiData::getSoubahinKubunList($shokuzai->getValue('shokuchiKubun'))[$shokuzai->getValue('soubahinKubun_kigyo')]) ?></span>
                    </td>
                <?php endif; ?>
            </tr>
            <tr>
                <?php //「定貫／不定貫」 ?>
                <td class="criteria-cell-label">
                    定貫／不定貫
                </td>
                <td class="cell-criteria-field" colspan="<?= $colSpan; ?>">
                    <?= $this->AspitFood->hidden('futeikanTargetKubun', ['value' => $shokuzai->getValue('futeikanTargetKubun')]) ?>
                    <span><?= h(Tmf210ShokuzaiData::getFuteikanTargetKubunList()[$shokuzai->getValue('futeikanTargetKubun')]) ?></span>
                </td>
            </tr>
            <?php if ($controlMaster['伝票明細入力対象使用ﾌﾗｸﾞ'] === "1"): ?>
                <tr>
                    <?php //「伝票明細入力対象」 ?>
                    <td class="criteria-cell-label">
                        伝票明細入力対象
                    </td>
                    <td class="cell-criteria-field" colspan="<?= $colSpan; ?>">
                        <?= $this->AspitFood->hidden('denpyoMeisaiInputTargetKubun', ['value' => $shokuzai->getValue('denpyoMeisaiInputTargetKubun')]) ?>
                        <span><?= h(Tmf210ShokuzaiData::getDenpyoMeisaiInputTargetKubunList()[$shokuzai->getValue('denpyoMeisaiInputTargetKubun')]) ?></span>
                    </td>
                </tr>
            <?php endif; ?>
            <tr>
                <?php //「添付ファイル」 ?>
                <td class="criteria-cell-label">
                    添付ファイル
                </td>
                <td class="cell-criteria-field" colspan="<?= $colSpan; ?>">
                    <div><?= h($shokuzai->getValue('attachmentFileName1')); ?></div>
                    <?= $this->AspitFood->hidden('attachmentFileName1', ['value' => $shokuzai->getValue('attachmentFileName1')]) ?>
                    <div><?= h($shokuzai->getValue('attachmentFileName2')); ?></div>
                    <?= $this->AspitFood->hidden('attachmentFileName2', ['value' => $shokuzai->getValue('attachmentFileName2')]) ?>
                    <div><?= h($shokuzai->getValue('attachmentFileName3')); ?></div>
                    <?= $this->AspitFood->hidden('attachmentFileName3', ['value' => $shokuzai->getValue('attachmentFileName3')]) ?>
                </td>
            </tr>
        </table>

        <?php if ($shokuzai->isUpdateMode()): ?>
            <div class="shokuzai-cell-information">
                <label class="cell_field shokuzai-cell-default"></label><span
                        class="cell_span">：&nbsp;&nbsp; 登録先企業での設定情報</span>
                <label class="cell_field shokuzai-cell-changed"></label><span
                        class="cell_span">：&nbsp;&nbsp; 企業と内容が異なる項目</span>
                <label class="cell_field shokuzai-cell-caution"></label><span
                        class="cell_span">：&nbsp;&nbsp; 企業と内容が異なる項目（注意項目）</span>
            </div>
        <?php endif; ?>

        <?= $this->AspitFood->hidden('shokuzaiId', ['value' => $shokuzai->getShokuzaiId()]) ?>
        <?= $this->AspitFood->hidden('differenceType', ['value' => $shokuzai->getValue('differenceType')]); ?>
        <?= $this->AspitFood->hidden('shoriMode', ['value' => $requestData['shoriMode']]); ?>
        <?= $this->AspitFood->hidden('shoriPhase', ['value' => $shoriPhase->getShoriPhase()]); ?>
        <?= $this->AspitFood->hidden('shokuzaiRuleMaster', ['value' => $shokuzaiRuleMaster->getJsonEncoded()]); ?>
        <?= $this->AspitFood->hidden('deleteDate', ['value' => $shokuzai->getValue('deleteDate')]); ?>
        <?= $this->AspitFood->hidden('kigyoUpdateFlag', ['value' => $shokuzai->getValue('kigyoUpdateFlag')]); ?>
        <?= $this->AspitFood->hidden('minYear', ['val' => $requestData['minYear']]); ?>
        <?= $this->AspitFood->hidden('maxYear', ['val' => $requestData['maxYear']]); ?>
        <?= $this->AspitFood->hidden('baseDate', ['val' => $requestData['baseDate']]); ?>
        <?= $this->AspitFood->hidden('kigyoShokuzaiDeleteFlag', ['value' => $shokuzai->getValue('kigyoShokuzaiDeleteFlag')]); ?>
        <?= $this->AspitFood->hidden('rejectFlag', ['value' => $shokuzai->existRejectReason()]); ?>
        <?= $this->AspitFood->hidden('rejectReason', ['value' => $shokuzai->getValue('rejectReason')]) ?>
        <?= $this->AspitFood->hidden('shoninStatus', ['value' => $shokuzai->getValue('shoninStatus')]); ?>
        <?= $this->AspitFood->hidden('layerNewTankaBeginDate', ['value' => $shokuzai->getValue('layerNewTankaBeginDate')]); ?>
        <?= $this->AspitFood->hidden('prevTankaInfoFlag', ['value' => $shokuzai->getValue('prevTankaInfoFlag')]); ?>
        <?= $this->AspitFood->hidden('commandId'); ?>
        <?= $this->AspitFood->hidden('tankaExistFlag_2', ['value' => $shokuzai->getValue('tankaExistFlag_2')]) ?>
        <?= $this->AspitFood->hidden('tankaExistFlagOriginal_2', ['value' => $shokuzai->getValue('tankaExistFlagOriginal_2')]) ?>
        <?= $this->AspitFood->hidden('tankaDeleteNGFlag_2', ['value' => $shokuzai->getValue('tankaDeleteNGFlag_2')]) ?>
        <?= $this->AspitFood->hidden('tankaExistFlag_3', ['value' => $shokuzai->getValue('tankaExistFlag_3')]) ?>
        <?= $this->AspitFood->hidden('tankaExistFlagOriginal_3', ['value' => $shokuzai->getValue('tankaExistFlagOriginal_3')]) ?>
        <?= $this->AspitFood->hidden('tankaDeleteNGFlag_3', ['value' => $shokuzai->getValue('tankaDeleteNGFlag_3')]) ?>
        <?php // 食の安心情報 （FDB企業CDは画面表示時の情報を引き継ぐ）?>
        <?= $this->AspitFood->hidden('hidShohinName', ['value' => $shokuzai->getValue('shohinInfo_shohinName')]); ?>
        <?= $this->AspitFood->hidden('hidMakerCd', ['value' => $shokuzai->getValue('shohinInfo_makerCode')]); ?>
        <?= $this->AspitFood->hidden('hidMakerPCd', ['value' => $shokuzai->getValue('shohinInfo_makerPrivateCode')]); ?>
        <?= $this->AspitFood->hidden('hidCoShohin', ['value' => $shokuzai->getValue('shohinInfo_commonShohinCode')]); ?>
        <?= $this->AspitFood->hidden('hidFDBFLG', ['value' => $shokuzai->getValue('shohinInfo_FDBFLG')]); ?>
        <?= $this->AspitFood->hidden('hidITFCode', ['value' => $shokuzai->getValue('shohinInfo_ITFCode')]); ?>
        <?= $this->AspitFood->hidden('shohinInfo_kigyoCode', ['value' => $shokuzai->getValue('shohinInfo_kigyoCode')]); ?>
        <?php // 食の安心情報 （画面初期表示時情報・更新時に変更があったか否かの判断に利用）?>
        <?= $this->AspitFood->hidden('shohinInfo_makerCodeOriginal', ['value' => $shokuzai->getValue('shohinInfo_makerCodeOriginal')]); ?>
        <?= $this->AspitFood->hidden('shohinInfo_makerPrivateCodeOriginal', ['value' => $shokuzai->getValue('shohinInfo_makerPrivateCodeOriginal')]); ?>
        <?= $this->AspitFood->hidden('shohinInfo_commonShohinCodeOriginal', ['value' => $shokuzai->getValue('shohinInfo_commonShohinCodeOriginal')]); ?>
        <?= $this->AspitFood->hidden('shohinInfo_FDBFLGOriginal', ['value' => $shokuzai->getValue('shohinInfo_FDBFLGOriginal')]); ?>
        <?= $this->AspitFood->hidden('shohinInfo_ITFCodeOriginal', ['value' => $shokuzai->getValue('shohinInfo_ITFCodeOriginal')]); ?>
        <?php // 添付ファイル情報 ?>
        <?= $this->AspitFood->hidden('attachmentFile1', ['value' => $shokuzai->getValue('attachmentFile1')]) ?>
        <?= $this->AspitFood->hidden('attachmentFile2', ['value' => $shokuzai->getValue('attachmentFile2')]) ?>
        <?= $this->AspitFood->hidden('attachmentFile3', ['value' => $shokuzai->getValue('attachmentFile3')]) ?>
        <?= $this->AspitFood->hidden('attachmentFileName1', ['value' => $shokuzai->getValue('attachmentFileName1')]) ?>
        <?= $this->AspitFood->hidden('attachmentFileName2', ['value' => $shokuzai->getValue('attachmentFileName2')]) ?>
        <?= $this->AspitFood->hidden('attachmentFileName3', ['value' => $shokuzai->getValue('attachmentFileName3')]) ?>
        <?= $this->AspitFood->formEnd(); ?>
    </div>

<?= $this->AspitFood->hidden('otherMaster', ['value' => json_encode($otherMaster)]) ?>
<?= $this->AspitFood->hidden('resultCode', ['value' => $resultCode]) ?>
<?= $this->AspitFood->hidden('resultMessage', ['value' => $resultMessage]) ?>
<?= $this->AspitFood->hidden('validateError', ['value' => $validateError]) ?>