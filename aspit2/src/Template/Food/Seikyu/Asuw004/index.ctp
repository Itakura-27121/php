<?php
  $strJsonArrShubetsu = json_encode($arrShubetsu);
  $strJsonArrHakkoKigyoData = json_encode($arrHakkoKigyoData);
  $strJsonArrHakkoTempoData = json_encode($arrHakkoTempoData);
  $strJsonArrHakkoBumonData = json_encode($arrHakkoBumonData);
  $strJsonArrMyKigyoData = json_encode($arrMyKigyoData);
  $strJsonArrShoninRoute = json_encode($arrShoninRoute);
  $strJsonArrShoninFlowJoukenData = json_encode($arrShoninFlowJoukenData);
  $strJsonStrMyKigyoCd = json_encode($this->getAspitSession()->workComCode());
?>
<script type="text/javascript">
  jsArrShubetsu = <?= $strJsonArrShubetsu ?>;
  jsArrHakkoKigyoData = <?= $strJsonArrHakkoKigyoData ?>;
  jsArrHakkoTempoData = <?= $strJsonArrHakkoTempoData ?>;
  jsArrHakkoBumonData = <?= $strJsonArrHakkoBumonData ?>;
  jsArrMyKigyoData = <?= $strJsonArrMyKigyoData ?>;
  jsArrShoninRoute = <?= $strJsonArrShoninRoute ?>;
  jsArrShoninFlowJoukenData = <?= $strJsonArrShoninFlowJoukenData ?>;
  jsStrMyKigyoCd = <?= $strJsonStrMyKigyoCd ?>;
</script>
<?php
//画面毎のcss、jsはここで指定
$this->append('localCss', $this->Html->css('food/seikyu/width_rate.css',['timestamp' => 'force']));
$this->append('localCss', $this->Html->css('food/seikyu/asuw004.css',['timestamp' => 'force']));
$this->append('localScripts', $this->Html->script('food/seikyu/asuw004.js',['timestamp' => 'force']));
?>

<div class="main_inner">
  <div class="tabs">
    <div class="contents">
      <div class="contents_inner">
      <?php //相関エラー表示 ?>
      <?php if(!empty($arrErrorList['area'])): ?>
      <div class='error_area'>
        <ul>
          <li><?= h(implode('</li><li>', $arrErrorList['area'])) ?></li>
        </ul>
      </div>
      <?php elseif(!empty($arrSuccessList)): ?>
        <div class='success_area'>
          <ul>
            <li><?= implode('</li><li>', $arrSuccessList) ?></li>
          </ul>
        </div>
      <?php endif; ?>
      <?php ///相関エラー表示 ?>

      <?php //データが無い場合は、表示部中央赤文字「承認フロー設定データが有りません。承認ルート追加設定を行って下さい。」を表示 ?>
      <?php if(!count($arrShoninFlowJoukenData) && $blnShoninFlowJoukenData): ?>
      <div class="nodata">
        <div class="nodata-text">
          承認フロー設定データが有りません。<br>
          承認ルート追加設定を行って下さい。
        </div>
        <ul >
          <li>
            <a href="javascript:new_gotoAsuw005();" class="btn btn_green" id="btn_Create">承認ルート追加</a>
          </li>
        </ul>
      </div>
      <?php else: ?>

      <?= $this->AspitFood->formCreate('data_form', ['type' => 'post', 'id' => 'data_form', 'class' => 'data_form']); ?>
        <input type='hidden' name='strFormType' id='strFormType'>
        <input type="hidden" id="number_of_line" name="number_of_line">
        <div class='btn_area'>
          <ul>
            <li>
              <a href="javascript:add_row();" class="btn btn_green no_loading" id="btn_Add">行追加</a>
            </li>
            <li>
              <a href="javascript:delete_row();" class="btn btn_green no_loading" id="btn_Delete">行削除</a>
            </li>
            <li>
              <a href="javascript:insert_data();" class="btn btn_green" id="btn_Insert">登録</a>
            </li>
          </ul>
        </div>
        <div class='btn_area'>
          <ul>
            <li>
              <a href="javascript:add_gotoAsuw005();" class="btn btn_green" id="btn_Create">承認ルート追加</a>
            </li>
          </ul>
        </div>


        <div class='list_area'>
          <table id="shounin_table">
            <colgroup>
              <col class='w5'><!-- 選択 -->
              <col class='w7'><!-- 発行種別 -->
              <col class='w20'><!-- 企業名 -->
              <col class='w20'><!-- 店舗名 -->
              <col class='w10'><!-- 部門名 -->
              <col class='w20'><!-- 承認ルート名 -->
              <col class='w12'><!-- 承認ルート詳細 -->
              <col class='w5'><!-- 評価順 -->
            </colgroup>
            <thead>
              <tr>
                <th>選択</th>
                <th>発行種別<?= $this->AspitSeikyu->setHelpMessage($arrHelpMessageList, "1") ?></th>
                <th>企業名</th>
                <th>店舗名</th>
                <th>部門名</th>
                <th>承認ルート名</th>
                <th>承認ルート詳細</th>
                <th>評価順<?= $this->AspitSeikyu->setHelpMessage($arrHelpMessageList, "2") ?></th>
              </tr>
            </thead>
            <tbody>
            <?php $i = 0;?>
            <?php foreach ($arrShoninFlowJoukenData as $row): ?>
                <tr class='odd' id="<?= $i ?>">
                  <td>
                    <label class="checkbox_label checkrow">
                      <input class="checkbox_input" type="checkbox" id="checkbox<?= $i ?>">
                      <span class="checkbox_dummy_input"></span>
                    </label>
                  </td>
                  <td>
                    <div class="cp_ipselect cp_sl02">
                      <?= $this->Form->control('sel_Shubetsu' . $i, [
                        'type' => 'select',
                        'id' => 'sel_Shubetsu' . $i,
                        'class' => 'js-select',
                        'label' => false,
                        'options' => $arrShubetsu,
                        'value' => $row["発行種別"],
                        'onchange' => 'changeEventShubetsu(this.id)',
                      ]) ?>
                    </div>
                  </td>
                  <td>
                    <div class="cp_sl02">
                      <?= $this->Form->control('sel_Kigyo' . $i, [
                        'type' => 'select',
                        'id' => 'sel_Kigyo' . $i,
                        'class' => 'js-select js_kaisou1',
                        'label' => false,
                        'value' => $row["承認階層1CD"],
                        'onchange' => 'changeEventKigyo(this.id)',
                      ]) ?>
                    </div>
                  </td>
                  <td>
                    <div class="cp_sl02">
                      <?= $this->Form->control('sel_Tempo' . $i, [
                        'type' => 'select',
                        'id' => 'sel_Tempo' . $i,
                        'class' => 'js-select js_kaisou2',
                        'label' => false,
                        'onchange' => 'changeEventTempo(this.id)',
                      ]) ?>
                    </div>
                  </td>
                  <td>
                    <div class="cp_sl02">
                      <?= $this->Form->control('sel_Bumon' . $i, [
                        'type' => 'select',
                        'id' => 'sel_Bumon' . $i,
                        'class' => 'js-select js_kaisou3',
                        'label' => false,
                      ]) ?>
                    </div>
                  </td>
                  <td>
                    <div class="cp_sl02">
                      <?= $this->Form->control('sel_RouteName' . $i, [
                        'type' => 'select',
                        'id' => 'sel_RouteName' . $i,
                        'class' => 'js-select js_RouteName',
                        'label' => false,
                        'options' => $arrShoninRoute,
                        'value' => $row["承認ﾙｰﾄID"],
                        'onchange' => 'changeEventShouninRoute(this.id)',
                      ]) ?>
                    </div>
                  </td>
                  <td>
                    <a href="javascript:update_gotoAsuw005('<?= h($row['承認ﾙｰﾄID']);?>')" class="btn btn_white btn_detail" id="btn_shousai<?= $i ?>">詳細</a>
                  </td>
                  <td>
                    <div class='hyouka_btn_area'>
                      <ul>
                        <li>
                          <a href="javascript:up_hyouka(<?= $i ?>);" class="hyouka_btn btn_white no_loading" id="up_btn<?= $i ?>">↑</a>
                        </li>
                        <li>
                          <a href="javascript:down_hyouka(<?= $i ?>);" class="hyouka_btn btn_white no_loading" id="up_btn<?= $i ?>">↓</a>
                        </li>
                      </ul>
                    </div>
                    <input type="hidden" id="txt_Hyouka<?= $i ?>" value="<?= h($row['評価順']);?>">
                  </td>
                </tr>
                <?php $i++;?>
                <?php endforeach; ?>
            </tbody>
          </table>
          <table id="shounin_basic">
              <tr>
                <td>全ての条件に当てはまらない場合の承認ﾙｰﾄ</td>
                <td>
                  <div class="cp_sl02">
                      <?= $this->Form->control('sel_RouteNameBasic', [
                        'type' => 'select',
                        'id' => 'sel_RouteNameBasic',
                        'class' => 'js-select js_RouteNameBasic',
                        'label' => false,
                        'options' => $arrShoninRoute,
                        'value' => $strRouteBasic,
                        'onchange' => 'changeEventShouninRouteBasic()',
                      ]) ?>
                    </div>
                </td>
                <td>
                  <a href="javascript:update_gotoAsuw005('<?= $strRouteBasic ?>')" class="btn btn_white btn_detail" id="btn_shousaiBasic">詳細</a>
                </td>
              </tr>
          </table>
        </div>
        <?= $this->AspitFood->formEnd(); ?>
      </div>
    </div>
    <?php endif; ?>
  </div>
</div>
<?php // ページ遷移：ルート詳細画面 ?>
<?= $this->AspitFood->formCreate(NULL, ['id'  => 'gotoAsuw005Form', 'type' => 'post', 'target' => '_self', 'url' => $this->Url->build(['controller' => 'asuw005', 'prefix' => 'food/seikyu', '_base' => false])]); ?>
<?= $this->AspitFood->hidden('state', ['val' => '0']); ?>
<?= $this->AspitFood->hidden('routeid', ['val' => '0']); ?>
<?= $this->AspitFood->formEnd(); ?>
