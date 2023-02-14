<script>
  editData = <?= json_encode($pagingData->data) ?>;
</script>
<?php
//画面毎のcss、jsはここで指定
$this->append('localCss', $this->Html->css('food/seikyu/width_rate.css',['timestamp' => 'force']));
$this->append('localCss', $this->Html->css('food/seikyu/Asuw011.css',['timestamp' => 'force']));
$this->append('localScripts', $this->Html->script('food/seikyu/Asuw011.js',['timestamp' => 'force']));
?>
<div class="main_inner">
  <div class="tabs">
      <div class="contents">
        <div class="contents_inner">
          <?php //相関エラー表示 ?>
          <?php if(!empty($errorList['area'])): ?>
          <div class='error_area'>
            <ul>
              <li><?= h(implode('</li><li>', $errorList['area'])) ?></li>
            </ul>
          </div>
          <?php endif; ?>
          <?php ///相関エラー表示 ?>
          <?= $this->AspitFood->formCreate('search_form', ['type' => 'post', 'id' => 'search_form', 'class' => 'search_form']); ?>
            <input type="hidden" name="now_page" id="now_page" value="<?= h($pagingData->page) ?>">
            <div class='search_conditions_area'>
              <dl class="table_input">
                <dt>
                  レイアウト名称
                  <span class="must"></span>
                </dt>
                <dd class="item1 selbox_relative">
                  <div class="cp_ipselect cp_sl02 w50">
                    <select id="sel_LayoutName" name="sel_LayoutName" class='sel_LayoutName'>
                      <option value=''></option>
                      <?php foreach($layoutnameList as $key => $item): ?>
                      <option value="<?= h($key) ?>" <?php if($key == $searchParams['sel_LayoutName']) echo "selected" ?>><?= h($key) ?> <?= h($item) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <?php if(!empty($errorList['fields']['search']['sel_LayoutName'])): ?>
                  <span class="error_area_item"><?= implode('<br/>', $errorList['fields']['search']['sel_LayoutName']) ?></span>
                  <?php endif; ?>
                </dd>
                <dt>
                  発行日
                  <span class="must"></span>
                </dt>
                <dd class="item1">
                  <?= $this->Form->control('txt_HakkoDate_S', [
                    'type' => 'text',
                    'id' => 'txt_HakkoDate_S',
                    'class' => 'txt txt_calendar',
                    'label' => false,
                    'value' => (empty($searchParams['txt_HakkoDate_S'])? '': $searchParams['txt_HakkoDate_S']),
                    'maxlength' => 10,
                    'templates' => ['inputContainer' => '{{content}}'],
                  ]) ?>
                  <?php if(!empty($errorList['fields']['search']['txt_HakkoDate_S'])): ?>
                  <span class="error_area_item"><?= implode('<br/>', $errorList['fields']['search']['txt_HakkoDate_S']) ?></span>
                  <?php endif; ?>
                  ～
                  <?= $this->Form->control('txt_HakkoDate_E', [
                    'type' => 'text',
                    'id' => 'txt_HakkoDate_E',
                    'class' => 'txt txt_calendar',
                    'label' => false,
                    'value' => (empty($searchParams['txt_HakkoDate_E'])? '': $searchParams['txt_HakkoDate_E']),
                    'maxlength' => 10,
                    'templates' => ['inputContainer' => '{{content}}'],
                  ]) ?>
                  <?php if(!empty($errorList['fields']['search']['txt_HakkoDate_E'])): ?>
                  <span class="error_area_item"><?= implode('<br/>', $errorList['fields']['search']['txt_HakkoDate_E']) ?></span>
                  <?php endif; ?>
                </dd>
                <dt>
                  発行元コード
                  <span class="must"></span>
                </dt>
                <dd class="item1 selbox_relative">
                  <div class="w91">
                    <select id="sel_HakkoMoto" name="sel_HakkoMoto" class='js_hakkomoto'>
                      <option value='0' data-name=''>&nbsp;</option>
                      <?php foreach($hakkoumotoList as $key => $item): ?>
                      <option value="<?= h($key) ?>" data-name='<?= h($item) ?>' <?php if($key == $searchParams['sel_HakkoMoto']) echo "selected" ?>><?= h($key) ?> <?= h($item) ?></option>
                      <?php endforeach; ?>
                    </select>
                    <span class='select_label'></span>
                    <?php if(!empty($errorList['fields']['search']['sel_HakkoMoto'])): ?>
                    <span class="error_area_item"><?= implode('<br/>', $errorList['fields']['search']['sel_HakkoMoto']) ?></span>
                    <?php endif; ?>
                  </div>
                </dd>
              </dl>
            </div>

            <div class="btn_area">
              <ul>
                <li>
                  <a href="javascript:search_form_submit();" class="btn btn_green">ダウンロード</a>
                </li>
                <li>
                  <a href="javascript:void(0);" class="btn btn_green">戻る</a>
                </li>
              </ul>
            </div>

          <?= $this->AspitFood->formEnd(); ?>
          <div class="nop">&nbsp;</div>

          <div class="btn_area_commit">
            <ul>
              <li>
                <a href="javascript:void(0);" class="btn btn_green">会計連携</a>
              </li>
            </ul>
          </div>

        </div>
      </div>
  </div>
</div>
