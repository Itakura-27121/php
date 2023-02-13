<?php
//画面毎のcss、jsはここで指定
$this->append('localCss', $this->Html->css('food/seikyu/width_rate.css',['timestamp' => 'force']));
$this->append('localCss', $this->Html->css('food/seikyu/ashw007.css',['timestamp' => 'force']));
$this->append('localScripts', $this->Html->script('food/seikyu/ashw007.js',['timestamp' => 'force']));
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
                  
        <div class='btn_area'>
          <ul>
            <li>
              <a href="javascript:gotoAshw006();" class="btn btn_green" id="btn_Update">一覧に戻る</a>
            </li>
          </ul>
        </div>
        <?= $this->AspitFood->formCreate('data_form', ['type' => 'post', 'id' => 'data_form', 'class' => 'data_form']); ?>
        <input type='hidden' name='strFormType' id='strFormType' value='<?= empty($arrDataParams['strFormType'])? '': $arrDataParams['strFormType'] ?>'>
        <?php echo $this->AspitFood->hidden('state'); ?>
        <?php echo $this->AspitFood->hidden('routeid'); ?>
        <dl class="table_input shounin_flow_name">
          <dt>
            承認フロー名
            <span class="must"></span>
          </dt>
          <dd class="item1">
            <?= $this->Form->control('txt_ShouninFlowName', [
              'type' => 'text',
              'id' => 'txt_ShouninFlowName',
              'class' => 'txt w40',
              'label' => false,
              'value' => (empty($arrDataParams['txt_ShouninFlowName'])? '': $arrDataParams['txt_ShouninFlowName']),
              'pattern' => '^[0-9A-Za-z]+$',
            ]) 
            ?>
            <?php if(!empty($arrErrorList['fields']['insert']['txt_ShouninFlowName'])): ?>
              <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['insert']['txt_ShouninFlowName']) ?></span>
            <?php endif; ?>
          </dd>
        </dl>

        <dl class="table_input">
          <dt>
            承認者1
            <span class="must"></span>
          </dt>
          <dd class="item1">
            <div class="cp_sl02 w40">
              <?= $this->Form->control('sel_Shouninsha1', [
                'type' => 'select',
                'id' => 'sel_Shouninsha1',
                'class' => 'js-select js_Shouninsha1',
                'label' => false,
                'options' => $arrShouninsha,
                'value' => (empty($arrDataParams['sel_Shouninsha1'])? '': $arrDataParams['sel_Shouninsha1']),
              ]) ?>
            </div>
            <?php if(!empty($arrErrorList['fields']['insert']['sel_Shouninsha1'])): ?>
              <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['insert']['sel_Shouninsha1']) ?></span>
            <?php endif; ?>
          </dd>
        </dl>

        <dl class="table_input">
          <dt>
            承認者2
          </dt>
          <dd class="item1">
            <div class="cp_sl02 w40">
              <?= $this->Form->control('sel_Shouninsha2', [
                'type' => 'select',
                'id' => 'sel_Shouninsha2',
                'class' => 'js-select js_Shouninsha2',
                'label' => false,
                'options' => $arrShouninsha,
                'value' => (empty($arrDataParams['sel_Shouninsha2'])? '': $arrDataParams['sel_Shouninsha2']),
              ]) ?>
            </div>
            <?php if(!empty($arrErrorList['fields']['insert']['sel_Shouninsha2'])): ?>
              <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['insert']['sel_Shouninsha2']) ?></span>
            <?php endif; ?>
          </dd>
        </dl>

        <dl class="table_input">
          <dt>
            承認者3
          </dt>
          <dd class="item1">
            <div class="cp_sl02 w40">
              <?= $this->Form->control('sel_Shouninsha3', [
                'type' => 'select',
                'id' => 'sel_Shouninsha3',
                'class' => 'js-select js_Shouninsha3',
                'label' => false,
                'options' => $arrShouninsha,
                'value' => (empty($arrDataParams['sel_Shouninsha3'])? '': $arrDataParams['sel_Shouninsha3']),
              ]) ?>
            </div>
            <?php if(!empty($arrErrorList['fields']['insert']['sel_Shouninsha3'])): ?>
              <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['insert']['sel_Shouninsha3']) ?></span>
            <?php endif; ?>
          </dd>
        </dl>

        <dl class="table_input">
          <dt>
            承認者4
          </dt>
          <dd class="item1">
            <div class="cp_sl02 w40">
              <?= $this->Form->control('sel_Shouninsha4', [
                'type' => 'select',
                'id' => 'sel_Shouninsha4',
                'class' => 'js-select js_Shouninsha4',
                'label' => false,
                'options' => $arrShouninsha,
                'value' => (empty($arrDataParams['sel_Shouninsha4'])? '': $arrDataParams['sel_Shouninsha4']),
              ]) ?>
            </div>
            <?php if(!empty($arrErrorList['fields']['insert']['sel_Shouninsha4'])): ?>
              <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['insert']['sel_Shouninsha4']) ?></span>
            <?php endif; ?>
          </dd>
        </dl>

        <dl class="table_input">
          <dt>
            承認者5
          </dt>
          <dd class="item1">
            <div class="cp_sl02 w40">
              <?= $this->Form->control('sel_Shouninsha5', [
                'type' => 'select',
                'id' => 'sel_Shouninsha5',
                'class' => 'js-select js_Shouninsha5',
                'label' => false,
                'options' => $arrShouninsha,
                'value' => (empty($arrDataParams['sel_Shouninsha5'])? '': $arrDataParams['sel_Shouninsha5'])
              ]) ?>
            </div>
            <?php if(!empty($arrErrorList['fields']['insert']['sel_Shouninsha5'])): ?>
              <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['insert']['sel_Shouninsha5']) ?></span>
            <?php endif; ?>
          </dd>
        </dl>

        <div class='shounin_route_insert'>
          <ul>
            <li>
              <a href="javascript:create_data_set();" class="btn btn_green" id="btn_Submit">登録</a>
            </li>
          </ul>
        </div>
        <?= $this->AspitFood->formEnd(); ?>
      </div>
    </div>
  </div>
</div>



<?= $this->AspitFood->formCreate(NULL, ['id'  => 'gotoAshw006Form', 'type' => 'post', 'target' => '_self', 'url' => $this->Url->build(['controller' => 'ashw006', 'prefix' => 'food/seikyu', '_base' => false])]); ?>
<?= $this->AspitFood->formEnd(); ?>